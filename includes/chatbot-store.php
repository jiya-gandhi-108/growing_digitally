<?php

function ensure_chatbot_tables(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS chatbot_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_token VARCHAR(64) NOT NULL UNIQUE,
            visitor_name VARCHAR(150) DEFAULT NULL,
            email VARCHAR(200) DEFAULT NULL,
            phone VARCHAR(30) DEFAULT NULL,
            company_name VARCHAR(200) DEFAULT NULL,
            services_needed VARCHAR(255) DEFAULT NULL,
            budget VARCHAR(100) DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            status ENUM('new','reviewed','qualified','closed','spam') NOT NULL DEFAULT 'new',
            ip_address VARCHAR(50) DEFAULT NULL,
            user_agent VARCHAR(255) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS chatbot_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_id INT NOT NULL,
            sender ENUM('visitor','bot','admin') NOT NULL,
            message TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX(session_id),
            CONSTRAINT fk_chatbot_messages_session
              FOREIGN KEY (session_id) REFERENCES chatbot_sessions(id)
              ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS chatbot_context (
            id INT AUTO_INCREMENT PRIMARY KEY,
            type ENUM('faq','article','pdf','note') NOT NULL DEFAULT 'faq',
            title VARCHAR(255) NOT NULL,
            keywords VARCHAR(255) DEFAULT NULL,
            content MEDIUMTEXT NOT NULL,
            file_path VARCHAR(255) DEFAULT NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX(status),
            INDEX(type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function get_or_create_chatbot_session(PDO $pdo): array {
    ensure_chatbot_tables($pdo);

    $token = $_COOKIE['gd_chatbot_session'] ?? '';
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        $token = bin2hex(random_bytes(32));
        setcookie('gd_chatbot_session', $token, time() + 60 * 60 * 24 * 90, '/', '', false, true);
    }

    $stmt = $pdo->prepare("SELECT * FROM chatbot_sessions WHERE session_token=?");
    $stmt->execute([$token]);
    $session = $stmt->fetch();

    if (!$session) {
        $pdo->prepare("INSERT INTO chatbot_sessions(session_token,ip_address,user_agent) VALUES(?,?,?)")
            ->execute([
                $token,
                $_SERVER['REMOTE_ADDR'] ?? '',
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            ]);
        $stmt->execute([$token]);
        $session = $stmt->fetch();
    }

    return $session;
}

function save_chatbot_message(PDO $pdo, int $session_id, string $sender, string $message): void {
    $message = trim($message);
    if ($message === '') return;
    $pdo->prepare("INSERT INTO chatbot_messages(session_id,sender,message) VALUES(?,?,?)")
        ->execute([$session_id, $sender, substr($message, 0, 5000)]);
}

function update_chatbot_lead_details(PDO $pdo, int $session_id, string $message): void {
    $details = extract_chatbot_lead_details($message);
    if (!$details) return;

    $allowed = ['visitor_name','email','phone','company_name','services_needed','budget','notes'];
    $sets = [];
    $vals = [];
    foreach ($allowed as $field) {
        if (!empty($details[$field])) {
            $sets[] = "$field = COALESCE(NULLIF($field,''), ?)";
            $vals[] = $details[$field];
        }
    }
    if (!$sets) return;

    $sets[] = "updated_at = NOW()";
    $vals[] = $session_id;
    $pdo->prepare("UPDATE chatbot_sessions SET " . implode(',', $sets) . " WHERE id=?")->execute($vals);
}

function extract_chatbot_lead_details(string $message): array {
    $details = [];
    $text = trim($message);
    $lower = strtolower($text);

    if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $m)) {
        $details['email'] = $m[0];
    }

    if (preg_match('/(?:\+?91[\s-]?)?[6-9]\d{9}\b/', preg_replace('/[^\d+]/', '', $text), $m)) {
        $details['phone'] = $m[0];
    }

    if (preg_match('/(?:company|business|brand|agency|firm|startup)\s*(?:name)?\s*(?:is|:|-)\s*([a-z0-9 &.,\-]{2,80})/i', $text, $m)) {
        $details['company_name'] = clean_chatbot_value($m[1]);
    }

    if (preg_match('/(?:my name is|i am|i\'m|name is)\s+([a-z .]{2,60})/i', $text, $m)) {
        $details['visitor_name'] = clean_chatbot_value($m[1]);
    }

    $service_keywords = [
        'website' => 'Website Design & Development',
        'web design' => 'Website Design & Development',
        'landing page' => 'Landing Page',
        'seo' => 'SEO & Content Marketing',
        'social media' => 'Social Media Marketing',
        'instagram' => 'Social Media Marketing',
        'facebook' => 'Social Media Marketing',
        'google ads' => 'Paid Advertising',
        'meta ads' => 'Paid Advertising',
        'ads' => 'Paid Advertising',
        'ecommerce' => 'E-Commerce',
        'e-commerce' => 'E-Commerce',
        'shopify' => 'E-Commerce',
        'branding' => 'Brand Strategy & Identity',
        'logo' => 'Brand Strategy & Identity',
    ];
    $matched_services = [];
    foreach ($service_keywords as $keyword => $label) {
        if (strpos($lower, $keyword) !== false) $matched_services[$label] = true;
    }
    if ($matched_services) {
        $details['services_needed'] = implode(', ', array_keys($matched_services));
    }

    if (preg_match('/(?:budget|around|approx|approximately|rs\.?|inr|₹)\s*[:\-]?\s*(₹?\s?[0-9,.]+(?:\s*(?:k|lac|lakh|cr|crore))?)/i', $text, $m)) {
        $details['budget'] = clean_chatbot_value($m[1]);
    }

    if (strlen($text) > 20) {
        $details['notes'] = $text;
    }

    return $details;
}

function clean_chatbot_value(string $value): string {
    return trim(substr(preg_replace('/\s+/', ' ', strip_tags($value)), 0, 200), " \t\n\r\0\x0B.,");
}

function get_matching_chatbot_context(PDO $pdo, string $message, int $limit = 3): array {
    ensure_chatbot_tables($pdo);

    $rows = $pdo->query("SELECT * FROM chatbot_context WHERE status='active' ORDER BY updated_at DESC LIMIT 200")->fetchAll();
    $message_l = strtolower($message);
    $matches = [];

    foreach ($rows as $row) {
        $score = 0;
        $haystack = strtolower(($row['title'] ?? '') . ' ' . ($row['keywords'] ?? ''));
        foreach (preg_split('/[,;\n]+/', (string)$row['keywords']) as $kw) {
            $kw = trim(strtolower($kw));
            if ($kw !== '' && strpos($message_l, $kw) !== false) $score += 5;
        }
        foreach (preg_split('/\s+/', $message_l) as $word) {
            if (strlen($word) > 3 && strpos($haystack, $word) !== false) $score++;
        }
        if ($score > 0) $matches[] = ['score' => $score, 'row' => $row];
    }

    usort($matches, fn($a, $b) => $b['score'] <=> $a['score']);
    return array_map(fn($m) => $m['row'], array_slice($matches, 0, $limit));
}
