<?php
// ── includes/auth.php ──
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// ── CSRF ──────────────────────────────────────────────────
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

// ── SESSION AUTH ──────────────────────────────────────────
function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

function current_user(): ?array {
    if (!is_logged_in()) return null;
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, name, email, role, avatar FROM users WHERE id = ? AND status = 'active'");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function current_role(): string {
    return $_SESSION['user_role'] ?? '';
}

function require_login(string $redirect = '/login.php'): void {
    if (!is_logged_in()) {
        header('Location: ' . SITE_URL . $redirect);
        exit;
    }
}

function require_admin(string $redirect = SITE_URL . '/admin/login.php'): void {
    require_login('/admin/login.php');
    if (!in_array(current_role(), ['admin', 'team'])) {
        header('Location: ' . $redirect);
        exit;
    }
}

// ── LOGIN / LOGOUT ─────────────────────────────────────────
function login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_email']= $user['email'];
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p["path"], $p["domain"], $p["secure"], $p["httponly"]
        );
    }
    session_destroy();
}

// ── REMEMBER ME ───────────────────────────────────────────
function set_remember_cookie(PDO $pdo, int $user_id): void {
    $token = bin2hex(random_bytes(32));
    $stmt  = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
    $stmt->execute([$token, $user_id]);
    setcookie('remember_me', $user_id . ':' . $token, time() + 60 * 60 * 24 * 30, '/', '', false, true);
}

function check_remember_cookie(PDO $pdo): void {
    if (is_logged_in()) return;
    if (empty($_COOKIE['remember_me'])) return;
    [$uid, $token] = explode(':', $_COOKIE['remember_me'], 2);
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND remember_token = ? AND status = 'active'");
    $stmt->execute([(int)$uid, $token]);
    $user = $stmt->fetch();
    if ($user) login_user($user);
}

// ── SANITIZE ──────────────────────────────────────────────
function sanitize(string $v): string {
    return htmlspecialchars(strip_tags(trim($v)), ENT_QUOTES, 'UTF-8');
}

// ── SEND EMAIL (basic PHP mail / SMTP via ini) ────────────
function send_email(string $to, string $subject, string $body, PDO $pdo): bool {
    $from      = get_setting($pdo, 'smtp_from', 'hello@growingdigitally.in');
    $from_name = get_setting($pdo, 'smtp_from_name', 'Growing Digitally');
    $headers   = "From: $from_name <$from>\r\nContent-Type: text/html; charset=UTF-8\r\nMIME-Version: 1.0";
    return @mail($to, $subject, $body, $headers);
}
