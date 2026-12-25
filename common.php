<?php
require_once __DIR__.'/config.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
	ini_set('session.use_strict_mode', '1');
	ini_set('session.use_only_cookies', '1');
	session_set_cookie_params([
		'lifetime' => 0,
		'path' => '/',
		'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
		'httponly' => true,
		'samesite' => 'Lax',
	]);
	session_start();
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
function require_login(){ if(empty($_SESSION['user'])){header('Location: login.php');exit;} }
function user_can_access_page(string $page): bool {
 if (($_SESSION['user']['role'] ?? '') === 'super_admin') return true;
 $profile=$_SESSION['user']['access_profile'] ?? 'all';
 if ($profile === 'dashboard_reports') return in_array($page, ['dashboard', 'reports'], true);
 return $profile === 'all';
}
function require_page_access(string $page): void {
 require_login();
 $query=db()->prepare('SELECT role,campus_id,access_profile,is_active FROM app_users WHERE id=?');
 $query->execute([(int)($_SESSION['user']['id'] ?? 0)]);
 $user=$query->fetch();
 if (!$user || !(int)$user['is_active']) {
  $_SESSION=[];
  header('Location: login.php');
  exit;
 }
 $_SESSION['user']['role']=$user['role'];
 $_SESSION['user']['campus_id']=$user['campus_id'];
 $_SESSION['user']['access_profile']=$user['access_profile'];
 if (!user_can_access_page($page)) { http_response_code(403); exit('Access denied.'); }
}
function require_super_admin(): void {
 require_login();
 $query=db()->prepare('SELECT role,is_active FROM app_users WHERE id=?');
 $query->execute([(int)($_SESSION['user']['id'] ?? 0)]);
 $user=$query->fetch();
 if (!$user || !(int)$user['is_active']) {
  $_SESSION=[];
  header('Location: login.php');
  exit;
 }
 $_SESSION['user']['role']=$user['role'];
 if ($user['role'] !== 'super_admin') { http_response_code(403); exit('Administrator access required.'); }
}
function require_student_manager(): void {
 require_login();
 $role=$_SESSION['user']['role']??'';
 if (!in_array($role,['super_admin','campus_admin'],true)) { http_response_code(403); exit('Read-only access.'); }
 if ($role==='campus_admin' && (int)($_SESSION['user']['campus_id']??0)<1) { http_response_code(403); exit('Campus assignment required.'); }
}
function is_campus_admin(): bool { return ($_SESSION['user']['role']??'')==='campus_admin'; }
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function csrf_token(): string {
 if (empty($_SESSION['_csrf_token'])) $_SESSION['_csrf_token']=bin2hex(random_bytes(32));
 return $_SESSION['_csrf_token'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="'.h(csrf_token()).'">'; }
function verify_csrf(): void {
 $token=$_POST['_csrf']??'';
 if (!is_string($token) || !hash_equals(csrf_token(),$token)) {
  http_response_code(403);
  exit('Invalid request token. Reload the page and try again.');
 }
}
function page_header($t){
 $admin=($_SESSION['user']['role']??'')==='super_admin';
 echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#c51f2b"><title>'.h($t).'</title><link rel="icon" href="favicon_io/favicon.ico" sizes="any"><link rel="icon" type="image/png" sizes="32x32" href="favicon_io/favicon-32x32.png"><link rel="icon" type="image/png" sizes="16x16" href="favicon_io/favicon-16x16.png"><link rel="apple-touch-icon" href="favicon_io/apple-touch-icon.png"><link rel="manifest" href="favicon_io/site.webmanifest"><link rel="stylesheet" href="style.css"><script src="https://cdn.jsdelivr.net/npm/chart.js"></script></head><body><header><a class="brand" href="index.php"><img src="favicon_io/android-chrome-192x192.png" alt="SFCMS logo"><span><strong>SFCMS</strong><small>Student Food Consumption</small></span></a><nav>';
 if(user_can_access_page('dashboard')) echo '<a href="index.php">Dashboard</a>';
 if(user_can_access_page('students')) echo '<a href="students.php">Students</a>';
 if(user_can_access_page('reports')) echo '<a href="reports.php">Reports</a>';
 if($admin){echo '<a href="campuses.php">Campuses</a><a href="settings.php">Meal Timings</a><a href="device_mapping.php">Device Mapping</a><a href="essl.php">eSSL Integration</a><a href="sync.php">Sync</a><a href="users.php">User Management</a>';}
 if(user_can_access_page('account')) echo '<a href="account.php">Account</a>';
 echo '<a href="logout.php">Logout</a></nav></header><main><h1>'.h($t).'</h1>';
}
function page_footer(){echo '</main><footer>SFCMS Version 3 · XAMPP development build</footer></body></html>';}
