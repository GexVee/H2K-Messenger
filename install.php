<?php
require_once __DIR__ . '/config/functions.php';
$errors=[]; if(version_compare(PHP_VERSION,'8.0','<'))$errors[]='PHP 8.0+ required';
foreach(['pdo','pdo_mysql','mbstring','json','openssl'] as $ext){if(!extension_loaded($ext))$errors[]='Missing '.$ext;}
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{$db=Database::getInstance();$db->exec(file_get_contents(__DIR__.'/database.sql'));$stmt=$db->prepare("INSERT INTO users(username,email,password,role) VALUES(?,?,?,'owner')");$stmt->execute([sanitize($_POST['username']),sanitize($_POST['email']),password_hash($_POST['password'],PASSWORD_DEFAULT)]);@mkdir(__DIR__.'/public_html/uploads',0755,true);echo 'Install complete. DELETE install.php';exit;}catch(Throwable $e){$errors[]='Install failed';error_log($e->getMessage());}
}
?><!doctype html><html><body><h1>Install H2K</h1><?php foreach($errors as $e): ?><p><?= htmlspecialchars($e) ?></p><?php endforeach; ?><form method='post'><input name='username' required><input name='email' type='email' required><input name='password' type='password' required><button>Install</button></form></body></html>