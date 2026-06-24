<?php
// ajax/contact-form.php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success'=>false,'message'=>'Invalid method']); exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success'=>false,'message'=>'Security token mismatch. Please refresh and try again.']); exit;
}

$first   = sanitize($_POST['first_name'] ?? '');
$last    = sanitize($_POST['last_name']  ?? '');
$email   = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$phone   = sanitize($_POST['phone']   ?? '');
$company = sanitize($_POST['company'] ?? '');
$service = sanitize($_POST['service'] ?? '');
$budget  = sanitize($_POST['budget']  ?? '');
$message = sanitize($_POST['message'] ?? '');

if (!$first) { echo json_encode(['success'=>false,'message'=>'First name is required.']); exit; }
if (!$email) { echo json_encode(['success'=>false,'message'=>'A valid email is required.']); exit; }

$stmt = $pdo->prepare(
    "INSERT INTO contact_leads(first_name,last_name,email,phone,company,service,budget,message,ip_address)
     VALUES(?,?,?,?,?,?,?,?,?)"
);
$stmt->execute([$first,$last,$email,$phone,$company,$service,$budget,$message,$_SERVER['REMOTE_ADDR']]);

// Primary: ADMIN_EMAIL in config.php  |  Fallback: contact_email setting in DB
$notify_to = defined('ADMIN_EMAIL') && ADMIN_EMAIL
    ? ADMIN_EMAIL
    : get_setting($pdo, 'contact_email', 'hello@growingdigitally.in');

$subject = "New Lead: $first $last" . ($service ? " — $service" : '');
$body    = "<h2>New Lead from Website</h2>
<p><strong>Name:</strong> $first $last</p>
<p><strong>Email:</strong> <a href='mailto:$email'>$email</a></p>
<p><strong>Phone:</strong> $phone</p>
<p><strong>Company:</strong> $company</p>
<p><strong>Service:</strong> $service</p>
<p><strong>Budget:</strong> $budget</p>
<p><strong>Message:</strong><br>".nl2br(htmlspecialchars($message))."</p>
<p><a href='".SITE_URL."/admin/index.php'>View in Dashboard →</a></p>";

send_email($notify_to, $subject, $body, $pdo);

echo json_encode(['success'=>true,'message'=>'Message sent successfully.']);
