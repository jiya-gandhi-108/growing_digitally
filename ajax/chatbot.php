<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/chatbot-store.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'reply' => 'Invalid request method.']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    echo json_encode(['success' => false, 'reply' => 'Invalid request.']);
    exit;
}

if (!verify_csrf((string)($payload['csrf_token'] ?? ''))) {
    echo json_encode(['success' => false, 'reply' => 'Please refresh the page and try again.']);
    exit;
}

$message = trim(strip_tags((string)($payload['message'] ?? '')));
$message = substr($message, 0, 800);

if ($message === '') {
    echo json_encode(['success' => false, 'reply' => 'Please type a message first.']);
    exit;
}

$session = get_or_create_chatbot_session($pdo);
save_chatbot_message($pdo, (int)$session['id'], 'visitor', $message);
update_chatbot_lead_details($pdo, (int)$session['id'], $message);

$site_name = get_setting($pdo, 'site_name', 'Growing Digitally');
$contact_email = get_setting($pdo, 'contact_email', 'hello@growingdigitally.in');
$contact_phone = get_setting($pdo, 'contact_phone', '+91 99999 99999');
$footer_about = get_setting($pdo, 'footer_about', 'A full-service digital marketing agency helping Indian brands grow smarter and faster.');

$services = $pdo->query("SELECT title, description FROM services WHERE status='active' ORDER BY sort_order LIMIT 12")->fetchAll();
$service_lines = array_map(
    fn($s) => '- ' . $s['title'] . ': ' . $s['description'],
    $services ?: []
);

$pricing_rows = $pdo->query("SELECT title, price_monthly, description FROM pricing_plans WHERE status='active' ORDER BY sort_order LIMIT 6")->fetchAll();
$pricing_lines = array_map(
    fn($p) => '- ' . $p['title'] . ': Rs. ' . $p['price_monthly'] . '/month. ' . $p['description'],
    $pricing_rows ?: []
);
$matched_context = get_matching_chatbot_context($pdo, $message, 4);
$context_lines = array_map(
    fn($c) => '- ' . $c['title'] . ': ' . substr(trim($c['content']), 0, 1200),
    $matched_context ?: []
);

$system_prompt = "You are the website chatbot for {$site_name}, a digital growth agency in India. "
    . "Be warm, concise, and sales-helpful without sounding pushy. Answer only from the agency context below. "
    . "If a visitor asks for exact commitments, legal/financial advice, or anything outside the context, ask them to book a free audit or contact the team. "
    . "Always try to move qualified visitors toward sharing their name, phone/email, business type, service needed, budget, and preferred call time.\n\n"
    . "Agency summary: {$footer_about}\n"
    . "Location: New Delhi / Delhi NCR, India.\n"
    . "Contact email: {$contact_email}\n"
    . "Contact phone: {$contact_phone}\n"
    . "Website contact page: " . SITE_URL . "/contact.php\n\n"
    . "Services:\n" . implode("\n", $service_lines) . "\n\n"
    . "Pricing:\n" . implode("\n", $pricing_lines) . "\n\n"
    . "Extra chatbot context:\n" . implode("\n", $context_lines);

if (defined('OPENAI_API_KEY') && OPENAI_API_KEY) {
    $reply = ask_openai($system_prompt, $message);
    if ($reply) {
        save_chatbot_message($pdo, (int)$session['id'], 'bot', $reply);
        echo json_encode(['success' => true, 'reply' => $reply]);
        exit;
    }
}

$reply = fallback_reply($pdo, $message, $site_name, $contact_email, $contact_phone);
save_chatbot_message($pdo, (int)$session['id'], 'bot', $reply);
echo json_encode(['success' => true, 'reply' => $reply]);
exit;

function ask_openai(string $system_prompt, string $message): ?string {
    if (!function_exists('curl_init')) {
        return null;
    }

    $body = [
        'model' => defined('OPENAI_MODEL') ? OPENAI_MODEL : 'gpt-4.1-mini',
        'input' => [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user', 'content' => $message],
        ],
        'max_output_tokens' => 350,
    ];

    $ch = curl_init('https://api.openai.com/v1/responses');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . OPENAI_API_KEY,
        ],
        CURLOPT_POSTFIELDS => json_encode($body),
        CURLOPT_TIMEOUT => 20,
    ]);

    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!$raw || $status < 200 || $status >= 300) {
        return null;
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return null;
    }

    if (!empty($data['output_text'])) {
        return trim((string)$data['output_text']);
    }

    $parts = [];
    foreach (($data['output'] ?? []) as $item) {
        foreach (($item['content'] ?? []) as $content) {
            if (($content['type'] ?? '') === 'output_text' && !empty($content['text'])) {
                $parts[] = $content['text'];
            }
        }
    }

    return $parts ? trim(implode("\n", $parts)) : null;
}

function fallback_reply(PDO $pdo, string $message, string $site_name, string $email, string $phone): string {
    $m = strtolower($message);
    $context = get_matching_chatbot_context($pdo, $message, 2);

    if ($context) {
        $best = $context[0];
        return trim($best['content']) . "\n\nWould you like to share your name, phone number, company name, and the service you need so our team can guide you?";
    }

    if (has_any_keyword($m, ['hi', 'hello', 'hey', 'namaste', 'start'])) {
        return "Hi! Welcome to {$site_name}. We help businesses grow with websites, SEO, social media, paid ads, branding, and e-commerce. Tell me what you need help with, or share your business name and goal.";
    }

    if (has_any_keyword($m, ['price', 'cost', 'package', 'packages', 'plan', 'plans', 'charges', 'budget', 'rate'])) {
        return "Our starter website and marketing packages begin from around Rs. 15,000, growth plans from around Rs. 35,000/month, and scale plans from around Rs. 75,000/month. Final pricing depends on scope, platforms, ad budget, and content volume. Please share your business type, service needed, and budget range.";
    }

    if (has_any_keyword($m, ['service', 'services', 'what do you do', 'offer', 'agency'])) {
        return "{$site_name} offers website design and development, social media marketing, Google and Meta ads, SEO and content marketing, e-commerce setup, branding, and digital growth strategy. Which one are you interested in?";
    }

    if (has_any_keyword($m, ['website', 'web design', 'web development', 'landing page', 'site', 'wordpress', 'shopify'])) {
        return "We build responsive, conversion-focused websites and landing pages. We can help with design, development, speed optimization, forms, WhatsApp buttons, payment/booking flows, and basic SEO setup. Please share your business type, number of pages, and whether you need e-commerce or booking features.";
    }

    if (has_any_keyword($m, ['seo', 'ranking', 'rank', 'google ranking', 'organic', 'traffic', 'local seo', 'gmb', 'google business'])) {
        return "Our SEO work can include technical SEO, on-page optimization, keyword planning, content, Google Search Console setup, local SEO, and Google Business Profile optimization. Share your website URL, target city, and main keywords so our team can guide you.";
    }

    if (has_any_keyword($m, ['social', 'instagram', 'facebook', 'reels', 'posts', 'content', 'creative', 'caption'])) {
        return "For social media, we help with monthly strategy, post designs, reels/shorts ideas, captions, scheduling, and performance reporting. Please share your Instagram/Facebook handle, industry, and how many posts or reels you want per month.";
    }

    if (has_any_keyword($m, ['ads', 'google ads', 'meta ads', 'facebook ads', 'instagram ads', 'ppc', 'lead generation', 'leads', 'campaign'])) {
        return "We manage paid campaigns on Google, Meta, and other platforms. We can help with campaign setup, targeting, creatives, tracking, optimization, and reporting. Share your product/service, target city, monthly ad budget, and whether your goal is leads, calls, or sales.";
    }

    if (has_any_keyword($m, ['ecommerce', 'e-commerce', 'online store', 'shop', 'woocommerce', 'payment gateway', 'catalogue'])) {
        return "We can build and optimize e-commerce stores on platforms like Shopify or WooCommerce, including product catalogue setup, payment gateway, cart recovery, and conversion improvements. Please share your product category and approximate number of products.";
    }

    if (has_any_keyword($m, ['branding', 'logo', 'brand identity', 'brand', 'brochure', 'profile', 'design'])) {
        return "Our branding support includes brand positioning, logo direction, visual identity, brand guidelines, social media kits, and marketing collateral. Tell us whether you are launching a new brand or refreshing an existing one.";
    }

    if (has_any_keyword($m, ['timeline', 'time', 'how long', 'duration', 'delivery', 'deadline'])) {
        return "Typical timelines depend on scope. A landing page may take around 5-10 working days, a business website around 2-4 weeks, and ongoing marketing starts after strategy and setup. Share your requirement and deadline so we can estimate better.";
    }

    if (has_any_keyword($m, ['location', 'delhi', 'ncr', 'india', 'near me', 'office'])) {
        return "{$site_name} is based in New Delhi / Delhi NCR and works with businesses across India. We can coordinate online through calls, WhatsApp, and email.";
    }

    if (has_any_keyword($m, ['audit', 'free audit', 'strategy call', 'consultation', 'meeting'])) {
        return "Yes, you can request a free digital audit or strategy call. Please share your name, phone number, business name, website/social link, and preferred call time.";
    }

    if (has_any_keyword($m, ['contact', 'call', 'whatsapp', 'phone', 'email', 'talk', 'speak'])) {
        return "You can reach {$site_name} at {$phone} or {$email}. For a faster response, share your name, phone number, business name, service needed, and preferred call time.";
    }

    if (has_any_keyword($m, ['portfolio', 'work', 'case study', 'clients', 'result', 'results', 'examples'])) {
        return "We can share relevant work samples or case studies based on your industry and service need. Please tell us your business category and whether you want website, SEO, ads, social media, or branding examples.";
    }

    if (has_any_keyword($m, ['support', 'maintenance', 'update', 'changes', 'after launch'])) {
        return "Post-launch support and maintenance can be included depending on the package. We can help with website updates, bug fixes, reporting, content changes, and campaign optimization. Share what kind of ongoing support you need.";
    }

    if (has_any_keyword($m, ['payment', 'advance', 'refund', 'invoice', 'gst'])) {
        return "Payment terms depend on the project or monthly plan. The team can share the exact invoice, GST, and payment schedule after understanding your scope. Please share your service requirement and company details.";
    }

    return "Thanks for reaching out. To help you properly, please share: 1) your business type, 2) website or social link, 3) service needed, 4) budget range, and 5) preferred call time. The {$site_name} team can then guide you on the next step.";
}

function has_any_keyword(string $message, array $keywords): bool {
    foreach ($keywords as $keyword) {
        if (strpos($message, $keyword) !== false) {
            return true;
        }
    }
    return false;
}
