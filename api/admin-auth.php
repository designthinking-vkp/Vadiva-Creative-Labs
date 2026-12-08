<?php
/**
 * Vadiva Creative Labs - Shared Admin Authentication Helper
 * Provides stateless HMAC-SHA256 Bearer tokens and bcrypt password persistence
 * stored in api/admin_auth.json (gitignored).
 */

require_once __DIR__ . '/config.php';

if (!defined('VADIVA_ADMIN_AUTH_FILE')) {
    define('VADIVA_ADMIN_AUTH_FILE', __DIR__ . '/admin_auth.json');
}

function vadivaBase64UrlEncode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function vadivaBase64UrlDecode($data) {
    $pad = strlen($data) % 4;
    if ($pad) {
        $data .= str_repeat('=', 4 - $pad);
    }
    return base64_decode(strtr($data, '-_', '+/'));
}

function vadivaGetAdminAuthStore() {
    if (file_exists(VADIVA_ADMIN_AUTH_FILE)) {
        $decoded = json_decode(@file_get_contents(VADIVA_ADMIN_AUTH_FILE), true);
        if (is_array($decoded) && !empty($decoded['passwordHash'])) {
            return $decoded;
        }
    }

    // Default seeded credentials on first run (admin / VadivaAdmin@2026)
    $defaultStore = array(
        'username' => 'admin',
        'email' => PROTOSPARK_ADMIN_USERNAME,
        'passwordHash' => password_hash('VadivaAdmin@2026', PASSWORD_BCRYPT),
        'updatedAt' => date('c')
    );
    @file_put_contents(VADIVA_ADMIN_AUTH_FILE, json_encode($defaultStore, JSON_PRETTY_PRINT), LOCK_EX);
    return $defaultStore;
}

function vadivaVerifyAdminLogin($username, $password) {
    $store = vadivaGetAdminAuthStore();
    $u = strtolower(trim((string)$username));
    $validUsers = array_filter(array(
        strtolower(trim($store['username'] ?? 'admin')),
        strtolower(trim($store['email'] ?? '')),
        'admin'
    ));

    if (!in_array($u, $validUsers, true)) {
        return false;
    }

    if (password_verify((string)$password, $store['passwordHash'])) {
        return true;
    }

    // Allow fallback to PROTOSPARK_ADMIN_USERNAME + Admin@123 if unchanged
    if ($u === strtolower(PROTOSPARK_ADMIN_USERNAME) && $password === 'Admin@123' && empty($store['passwordChanged'])) {
        return true;
    }

    return false;
}

function vadivaIssueAdminToken($username, $ttlSeconds = 86400) {
    $now = time();
    $payload = array(
        'sub' => $username,
        'role' => 'admin',
        'iat' => $now,
        'exp' => $now + $ttlSeconds
    );
    $encoded = vadivaBase64UrlEncode(json_encode($payload));
    $sig = vadivaBase64UrlEncode(hash_hmac('sha256', $encoded, PROTOSPARK_ADMIN_SECRET, true));
    return array(
        'token' => $encoded . '.' . $sig,
        'expiresAt' => date('c', $now + $ttlSeconds)
    );
}

function vadivaGetBearerToken() {
    $headers = function_exists('getallheaders') ? getallheaders() : array();
    $auth = $headers['Authorization'] ?? $headers['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+(.+)$/i', $auth, $matches)) {
        return trim($matches[1]);
    }
    if (!empty($_POST['token'])) {
        return trim($_POST['token']);
    }
    if (!empty($_GET['token'])) {
        return trim($_GET['token']);
    }
    return '';
}

function vadivaVerifyAdminToken($token = null) {
    $tok = $token ?? vadivaGetBearerToken();
    if (empty($tok) || strpos($tok, '.') === false) {
        return null;
    }
    list($encoded, $sig) = explode('.', $tok, 2);
    $expected = vadivaBase64UrlEncode(hash_hmac('sha256', $encoded, PROTOSPARK_ADMIN_SECRET, true));
    if (!hash_equals($expected, $sig)) {
        return null;
    }
    $payload = json_decode(vadivaBase64UrlDecode($encoded), true);
    if (!is_array($payload) || empty($payload['exp']) || time() > (int)$payload['exp']) {
        return null;
    }
    return $payload;
}

function vadivaRequireAdminAuth() {
    $payload = vadivaVerifyAdminToken();
    if (!$payload) {
        http_response_code(401);
        echo json_encode(array('success' => false, 'error' => 'Unauthorized. Please log in to the Admin Panel.'));
        exit;
    }
    return $payload;
}
