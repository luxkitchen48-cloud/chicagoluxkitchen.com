<?php
declare(strict_types=1);
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
ini_set('session.use_strict_mode','1');
ini_set('session.use_only_cookies','1');
session_name('CLK_ADMIN');
session_set_cookie_params(['httponly'=>true,'secure'=>true,'samesite'=>'Strict','path'=>'/']);
session_start();
if (empty($_SESSION['authenticated']) || time()-(int)($_SESSION['last_activity']??0)>1800) { $_SESSION=[];session_destroy();header('Location: /admin/');exit; }
$_SESSION['last_activity']=time();
require __DIR__.'/recovery-lib.php';
$pages=recovery_pages();$root=dirname(__DIR__);$folder=dirname(__DIR__,2).'/private/page-backups';
$page=$_SERVER['REQUEST_METHOD']==='POST'?($_POST['page']??''):($_GET['page']??'');
if(!is_string($page)||!isset($pages[$page]))$page='';
$error='';$notice='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $csrf=$_POST['csrf']??null;
 if(!is_string($csrf)||!isset($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],$csrf)){http_response_code(403);exit('Request expired.');}
 try{
  $backup=$_POST['backup']??null;$version=$_POST['version']??null;
  if(!is_string($backup)||!is_string($version)||($_POST['confirm']??null)!=='yes')throw new RuntimeException('Choose a backup and confirm the restore.');
  recovery_restore($root,$folder,$page,$backup,$version);$notice='Page restored. The replaced version has also been backed up.';
 }catch(RuntimeException $e){$error=$e->getMessage();}catch(Throwable $e){error_log('Page restore failed');$error='Page could not be restored.';}
}
function e(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$version=$page!==''&&is_file($root.'/'.$page)&&!is_link($root.'/'.$page)?hash_file('sha256',$root.'/'.$page):false;
$backups=recovery_backups($folder,$page);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Restore page backup | Chicago Luxe</title><style>body{font:16px system-ui;background:#f5f3ee;color:#232820;margin:0}main{max-width:900px;margin:auto;padding:24px}form{padding:20px;border:1px solid #ddd;border-radius:8px;background:white}label{display:block;margin:16px 0}select{width:100%;padding:10px;font:inherit}button{padding:10px;background:#394632;color:white;border:0;border-radius:4px;font:inherit}.error{color:#8b302b}</style></head><body><main><p><a href="/admin/">Back to dashboard</a></p><h1>Restore an existing page backup</h1><p>Restoring replaces the public HTML page with an earlier private backup. Its present version is backed up before restoration. Images, databases, and executable files cannot be restored here.</p>
<?php if($error!==''):?><p class="error" role="alert"><?=e($error)?></p><?php endif;if($notice!==''):?><p role="status"><?=e($notice)?></p><?php endif;?>
<form method="get"><label>Page<select name="page" required><option value="">Choose a page</option><?php foreach($pages as $key=>$label):?><option value="<?=e($key)?>" <?=$page===$key?'selected':''?>><?=e($label)?></option><?php endforeach;?></select></label><button>Find backups</button></form>
<?php if($version!==false&&$backups):?><form method="post"><input type="hidden" name="csrf" value="<?=e((string)$_SESSION['csrf'])?>"><input type="hidden" name="page" value="<?=e($page)?>"><input type="hidden" name="version" value="<?=e($version)?>"><label>Backup (UTC)<select name="backup" required><option value="">Choose a private backup</option><?php foreach($backups as $b):?><option value="<?=e($b)?>"><?=e($b)?></option><?php endforeach;?></select></label><label><input type="checkbox" name="confirm" value="yes" required> I understand this changes the public page and will verify it afterward.</label><button>Restore selected page</button></form><?php elseif($page!==''):?><p>No restorable backups found for this page.</p><?php endif;?></main></body></html>
