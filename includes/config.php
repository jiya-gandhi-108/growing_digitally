<?php
// ── includes/config.php ──
// Edit these values to match your Hostinger database credentials.

define('DB_HOST', 'localhost');
define('DB_NAME', 'u754766400_gd_');   // your database name
define('DB_USER', 'u754766400_gd_user');                // your DB username
define('DB_PASS', 'J2i0y0a8');                    // your DB password
define('DB_CHARSET', 'utf8mb4');
define('ADMIN_EMAIL', 'admin@growingdigitally.in');  // ← change this

define('SITE_URL', 'https://growingdigitally.com/'); // no trailing slash
define('SITE_NAME', 'Growing Digitally');
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL', SITE_URL . '/assets/uploads/');

// Chatbot AI settings. Keep the API key on the server, never in browser JavaScript.
define('OPENAI_API_KEY', getenv('OPENAI_API_KEY') ?: '');
define('OPENAI_MODEL', getenv('OPENAI_MODEL') ?: 'gpt-4.1-mini');

// Session settings – must be set BEFORE session_start()
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Lax');

// Error display – set to 0 on production
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Timezone
date_default_timezone_set('Asia/Kolkata');
