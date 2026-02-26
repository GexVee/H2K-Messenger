<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

function envConfig(?string $key = null, mixed $default = null): mixed
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = parse_ini_file(__DIR__ . '/../.env', false, INI_SCANNER_RAW) ?: [];
    }
    return $key === null ? $cfg : ($cfg[$key] ?? $default);
}

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function sanitize(string $value): string { return trim(strip_tags($value)); }

function userRole(int $userId): ?string
{
    $stmt = Database::getInstance()->prepare('SELECT role FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetchColumn() ?: null;
}

function isOwner(int $id): bool { return userRole($id) === 'owner'; }
function isAdmin(int $id): bool { return in_array(userRole($id), ['owner','admin'], true); }
function isModerator(int $id): bool { return in_array(userRole($id), ['owner','admin','moderator'], true); }
function isVIP(int $id): bool { return in_array(userRole($id), ['owner','admin','moderator','vip'], true); }
function isPremium(int $id): bool { return in_array(userRole($id), ['owner','admin','moderator','vip','premium'], true); }
function canCreateThread(int $id): bool { return isOwner($id); }
function canCreateGroup(int $id): bool { return isOwner($id); }
function canManageUsers(int $id): bool { return isAdmin($id); }
function canModerate(int $id): bool { return isModerator($id); }
function canBanUsers(int $id): bool { return isAdmin($id); }

function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken(?string $token): bool
{
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function uploadFile(array $file, string $subDir = 'uploads', array $allowed = ['jpg','jpeg','png','gif']): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) return null;
    $max = 100 * 1024 * 1024;
    if (($file['size'] ?? 0) > $max) return null;

    $base = rtrim($_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $subDir;
    if (!is_dir($base)) mkdir($base, 0755, true);
    $name = uniqid('h2k_', true) . '.' . $ext;
    $target = $base . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($file['tmp_name'], $target)) return null;
    return '/' . trim($subDir, '/') . '/' . $name;
}

function sendNotification(int $userId, string $type, string $content, string $link = ''): void
{
    $db = Database::getInstance();
    $stmt = $db->prepare('INSERT INTO notifications (user_id, type, content, link) VALUES (?,?,?,?)');
    $stmt->execute([$userId, $type, $content, $link]);

    $mailStmt = $db->prepare('SELECT email FROM users WHERE id = ?');
    $mailStmt->execute([$userId]);
    $email = $mailStmt->fetchColumn();
    if ($email) @mail((string)$email, 'H2K Notification', $content);
}

function logAudit(int $actionBy, string $actionType, ?int $targetUser, array $details = []): void
{
    $stmt = Database::getInstance()->prepare(
        'INSERT INTO audit_log (action_by, action_type, target_user, details, ip_address) VALUES (?,?,?,?,?)'
    );
    $stmt->execute([$actionBy, $actionType, $targetUser, json_encode($details), $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0']);
}

function isRestricted(int $userId, array $types = ['ban','suspend','mute','restrict']): bool
{
    $in = implode(',', array_fill(0, count($types), '?'));
    $params = array_merge([$userId], $types);
    $stmt = Database::getInstance()->prepare("SELECT COUNT(*) FROM user_restrictions WHERE user_id = ? AND restriction_type IN ($in) AND (expires_at IS NULL OR expires_at > NOW())");
    $stmt->execute($params);
    return (int)$stmt->fetchColumn() > 0;
}
