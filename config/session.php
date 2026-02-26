<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

ini_set('memory_limit', envConfig('MEMORY_LIMIT', '256M'));
ini_set('upload_max_filesize', envConfig('MAX_UPLOAD_SIZE', '100M'));
ini_set('post_max_size', envConfig('MAX_UPLOAD_SIZE', '100M'));
ini_set('max_execution_time', (string) envConfig('MAX_EXECUTION_TIME', '300'));
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../error.log');

$sessionName = envConfig('SESSION_NAME', 'h2k_session');
session_name($sessionName);
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function currentUserId(): ?int { return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null; }

function requireLogin(): void
{
    if (!currentUserId()) redirect('/login.php');
}

function loginUser(int $userId, bool $remember = false): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['owner_id'] = isOwner($userId) ? $userId : ($_SESSION['owner_id'] ?? null);

    $token = bin2hex(random_bytes(32));
    $stmt = Database::getInstance()->prepare('INSERT INTO sessions (user_id, session_token, device_name, ip_address, last_activity, expires_at) VALUES (?,?,?,?,NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY))');
    $stmt->execute([$userId, $token, $_SERVER['HTTP_USER_AGENT'] ?? 'unknown', $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0']);

    if ($remember) {
        setcookie('remember_token', $token, [
            'expires' => time() + 60 * 60 * 24 * 30,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
}

function logoutUser(): void
{
    if ($uid = currentUserId()) {
        $stmt = Database::getInstance()->prepare('UPDATE users SET last_seen = NOW(), is_online = 0 WHERE id = ?');
        $stmt->execute([$uid]);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool)$params['secure'], (bool)$params['httponly']);
    }
    setcookie('remember_token', '', time() - 3600, '/');
    session_destroy();
}

function touchPresence(): void
{
    if ($uid = currentUserId()) {
        $stmt = Database::getInstance()->prepare('UPDATE users SET last_seen = NOW(), is_online = 1 WHERE id = ?');
        $stmt->execute([$uid]);
    }
}

touchPresence();
