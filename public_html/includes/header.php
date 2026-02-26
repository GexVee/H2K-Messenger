<?php require_once __DIR__ . '/../../config/session.php'; ?>
<!doctype html><html lang='en'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'>
<title><?= e(envConfig('SITE_NAME','H2K Forum')) ?></title><meta name='csrf-token' content='<?= e(generateCsrfToken()) ?>'>
<link rel='stylesheet' href='/assets/css/style.css'></head><body><header class='topbar'><a class='logo' href='/'>H2K</a><nav>
<a href='/threads.php'>Threads</a><a href='/groups.php'>Groups</a><a href='/messages.php'>Messages</a>
<?php if ($uid=currentUserId()): ?><a href='/profile.php?id=<?= $uid ?>'>Profile</a><a href='/logout.php'>Logout</a><?php else: ?><a href='/login.php'>Login</a><?php endif; ?>
</nav><button id='darkToggle'>🌓</button></header><main class='layout'>