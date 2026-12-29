<?php
declare(strict_types=1);
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
if (($_SERVER['REMOTE_USER']??'')!=='syedfasih') {http_response_code(403);exit('Protected access required.');}
ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_name('CLK_STAGE_SETUP');
session_set_cookie_params(['httponly'=>true,'secure'=>true,'samesite'=>'Strict','path'=>'/preview/']);session_start();
$_SESSION['csrf']??=bin2hex(random_bytes(32));
$file=dirname(__DIR__,3).'/private/staging-admin-auth.php';
$error='';
if(is_file($file)){http_response_code(410);exit('Test account has already been configured.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
 $csrf=$_POST['csrf']??'';
 if(!is_string($csrf)||!hash_equals($_SESSION['csrf'],$csrf)){http_response_code(403);exit('Request expired.');}
 $p=$_POST['password']??'';$confirm=$_POST['confirm']??'';
 if(!is_string($p)||!is_string($confirm)||strlen($p)<16||strlen($p)>200||!hash_equals($p,$confirm)){$error='Passwords must match and contain at least 16 characters.';}
 else{
  $hash=password_hash($p,PASSWORD_DEFAULT);
  $content="<?php\nreturn ['email'=>'luxkitchen48@gmail.com','password_hash'=>".var_export($hash,true)."];\n";
  $h=@fopen($file,'x');
  if(!$h){$error='Could not create the test account.';}
  else {chmod($file,0600);$ok=fwrite($h,$content)===strlen($content);fclose($h);if(!$ok){@unlink($file);$error='Could not create the test account.';}else{$_SESSION=[];session_destroy();header('Location: /preview/admin/');exit;}}
 }
}
function esc(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Set up private test account</title><style>body{font:16px system-ui;background:#f5f3ee;color:#232820}main{max-width:500px;margin:40px auto;padding:24px;background:white}label{display:block;margin:16px 0}input{box-sizing:border-box;width:100%;padding:10px;font:inherit}button{padding:10px;background:#394632;color:white;border:0;font:inherit}.error{color:#8b302b}</style></head><body><main><h1>Private test account</h1><p>Set a unique test password for luxkitchen48@gmail.com. This is separate from your Google password and production dashboard account.</p><?php if($error!==''):?><p class="error" role="alert"><?=esc($error)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>"><label>Test password<input name="password" type="password" minlength="16" maxlength="200" required autocomplete="new-password"></label><label>Confirm test password<input name="confirm" type="password" minlength="16" maxlength="200" required autocomplete="new-password"></label><button>Create test account</button></form></main></body></html>
