<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Safe output: always use e() when printing database text
function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Full web address for any file or page
function url($path = '') {
    return BASE_URL . ltrim($path, '/');
}

// Read a value from the settings table (loaded once, then cached)
function setting($pdo, $key, $default = '') {
    static $cache = null;
    if ($cache === null) {
        $cache = $pdo->query("SELECT setting_key, setting_value FROM settings")
                     ->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache[$key] ?? $default;
}

// Read a JSON link collection from settings without breaking the page on bad data.
function setting_links($pdo, $key) {
    $value = setting($pdo, $key);
    $links = json_decode($value, true);
    return is_array($links) ? array_values(array_filter($links, function ($link) {
        if (!is_array($link)) return false;
        $label = $link['label'] ?? $link['name'] ?? '';
        $url = $link['url'] ?? '';
        return is_string($label)
            && is_string($url)
            && trim($label) !== ''
            && preg_match('#^(https?://|mailto:|tel:|sms:)#i', trim($url));
    })) : [];
}

// Security token for forms (stops forged submissions)
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_check($token) {
    return !empty($_SESSION['csrf']) && is_string($token) && hash_equals($_SESSION['csrf'], $token);
}
// Link to a CSS/JS file that refreshes automatically when you edit it
function asset($path) {
    $file = __DIR__ . '/../' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return url($path) . '?v=' . $v;
}

// Clean project address: /project/convention-center
function project_url($slug) {
    return url('project/' . rawurlencode($slug));
}