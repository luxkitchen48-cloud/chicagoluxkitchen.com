<?php
declare(strict_types=1);
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('CLK_SETUP');
session_set_cookie_params(['httponly'=>true, 'secure'=>true, 'samesite'=>'Strict', 'path'=>'/admin/']);
session_start();
$private = dirname(__DIR__, 2) . '/private';
$target = $private . '/admin-auth.php';
if (is_file($target)) { http_response_code(410); exit('Account setup is complete.'); }
$oldFile = $private . '/staging-admin-auth.php';
$dbFile = $private . '/hostinger-db.php';
if (!is_file($oldFile) || !is_file($dbFile)) { http_response_code(503); exit('Account setup is unavailable.'); }
$old = require $oldFile; $db = require $dbFile;
if (!is_array($old) || !is_string($old['password_hash'] ?? null) || !is_array($db)) { http_response_code(503); exit('Account setup is unavailable.'); }
try {
    $pdo = new PDO('mysql:host='.$db['host'].';dbname='.$db['database'].';charset=utf8mb4', $db['username'], $db['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false]);
} catch (Throwable $e) { http_response_code(503); exit('Account setup is unavailable.'); }
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $csrf = $_POST['csrf'] ?? '';
    if (!is_string($csrf) || !hash_equals($_SESSION['csrf'], $csrf)) { http_response_code(403); exit('Request expired.'); }
    $origin = parse_url((string)($_SERVER['HTTP_ORIGIN'] ?? ''), PHP_URL_HOST);
    if (!$origin || strtolower((string)$origin) !== strtolower((string)($_SERVER['HTTP_HOST'] ?? ''))) { http_response_code(403); exit('Origin rejected.'); }
    $key = hash_hmac('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), $old['password_hash']);
    $q = $pdo->prepare('SELECT COUNT(*) FROM dashboard_login_failures WHERE attempt_key=? AND attempted_at > NOW() - INTERVAL 15 MINUTE');
    $q->execute([$key]);
    if ((int)$q->fetchColumn() >= 5) { http_response_code(429); $error='Too many attempts. Try again later.'; }
    else {
        $previous = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!is_string($previous) || !password_verify($previous, $old['password_hash'])) {
            $pdo->prepare('INSERT INTO dashboard_login_failures (attempt_key) VALUES (?)')->execute([$key]);
            $error='The current test dashboard password is incorrect.';
        } elseif (!is_string($new) || !is_string($confirm) || strlen($new)<16 || strlen($new)>200 || !hash_equals($new,$confirm) || hash_equals($new,$previous)) {
            $error='Choose a different password of 16–200 characters and enter it twice.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $content = "<?php\nreturn ['email'=>'luxkitchen48@gmail.com','password_hash'=>".var_export($hash,true)."];\n";
            $handle = @fopen($target,'x');
            if (!$handle) { $error='Could not create the production account.'; }
            else {
                @chmod($target,0600);
                $ok = fwrite($handle,$content) === strlen($content);
                fclose($handle);
                if (!$ok) { @unlink($target); $error='Could not create the production account.'; }
                else { $_SESSION=[]; session_destroy(); header('Location: /admin/'); exit; }
            }
        }
    }
}
function esc(string $value): string { return htmlspecialchars($value, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Set up production dashboard</title><style>body{font:16px system-ui,sans-serif;background:#f5f3ee;color:#232820}main{max-width:500px;margin:40px auto;padding:24px;background:white}label{display:block;margin:16px 0}input{box-sizing:border-box;width:100%;padding:10px;font:inherit}button{padding:11px;background:#394632;color:white;border:0;font:inherit}.error{color:#8b302b}</style></head><body><main><h1>Set up production dashboard</h1><p>Use your current test dashboard password to choose a new, unique production password for luxkitchen48@gmail.com.</p><?php if($error!==''):?><p class="error" role="alert"><?=esc($error)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>"><label>Current test dashboard password<input name="current_password" type="password" required autocomplete="current-password"></label><label>New production password<input name="new_password" type="password" minlength="16" maxlength="200" required autocomplete="new-password"></label><label>Confirm new password<input name="confirm_password" type="password" minlength="16" maxlength="200" required autocomplete="new-password"></label><button>Set production password</button></form></main></body></html>
