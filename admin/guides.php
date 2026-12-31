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
require __DIR__.'/guide-lib.php';
$folder=dirname(__DIR__,2).'/private/cms-guides';
$error='';$notice='';
$slug=$_SERVER['REQUEST_METHOD']==='POST'?($_POST['slug']??''):($_GET['slug']??'');
if(!is_string($slug)||!guide_slug($slug))$slug='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $csrf=$_POST['csrf']??null;
 if(!is_string($csrf)||!isset($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],$csrf)){http_response_code(403);exit('Request expired.');}
 try{
  $action=$_POST['action']??null;$version=$_POST['version']??null;
  if(!is_string($action)||!is_string($version))throw new RuntimeException('Invalid request.');
  if(in_array($action,['publish','archive','restore'],true)&&($_POST['confirm']??'')!=='yes')throw new RuntimeException('Confirm this change before continuing.');
  $row=guide_read($folder,$slug);
  if($action==='save'&&($row['status']??'')==='published'&&($_POST['confirm']??'')!=='yes')throw new RuntimeException('Confirm that your changes will be public.');
  guide_write($folder,$slug,$version,$action,$_POST);
  $notice='Guide saved. Previous versions remain private.';
 }catch(RuntimeException $e){$error=$e->getMessage();}
 catch(Throwable $e){error_log('Guide manager request failed');$error='The guide could not be saved.';}
}
$row=guide_read($folder,$slug);$rows=guide_list($folder,false);
$csrf=guide_escape((string)($_SESSION['csrf']??''));
function e(string $s):string{return guide_escape($s);}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Guide manager | Chicago Luxe</title><style>body{font:16px system-ui;color:#232820;background:#f5f3ee;margin:0}main{max-width:900px;margin:auto;padding:24px}form{background:white;padding:20px;border-radius:8px;border:1px solid #ddd}label{display:block;margin:15px 0}input:not([type=checkbox]),textarea{box-sizing:border-box;width:100%;padding:10px;font:inherit}button{padding:12px;margin:5px;background:#394632;color:white;border:0;border-radius:4px;font:inherit}textarea{min-height:100px}.error{color:#8b302b}</style></head><body><main>
<p><a href="/admin/">Back to dashboard</a></p><h1>Guide manager</h1>
<p>Manage educational pages under /guides/ only. Core website routes are protected. New pages are private drafts; publishing makes the text public. Archiving removes a guide from public view; restoring creates a draft.</p>
<?php if($error!==''):?><p class="error" role="alert"><?=e($error)?></p><?php endif;if($notice!==''):?><p role="status"><?=e($notice)?></p><?php endif;?>
<ul><?php foreach($rows as $item):?><li><a href="/admin/guides.php?slug=<?=e($item['slug'])?>"><?=e($item['title'])?></a> (<?=e($item['status'])?>)<?php if($item['status']==='published'):?> · <a href="/guides/<?=e($item['slug'])?>">Public guide</a><?php endif;?></li><?php endforeach;?></ul>
<p><a href="/admin/guides.php">Create new guide</a></p>
<form method="post"><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="version" value="<?=e($row['version']??'')?>">
<?php if($row!==null):?><input type="hidden" name="slug" value="<?=e($row['slug'])?>"><h2><?=e($row['title'])?> (<?=e($row['status'])?>)</h2><?php else:?><h2>New draft</h2><label>URL slug<input name="slug" required pattern="[a-z0-9]+(-[a-z0-9]+)*" maxlength="60" value="<?=e($slug)?>"></label><?php endif;?>
<?php if(($row['status']??'')!=='archived'):?>
<label>Title<input name="title" required maxlength="140" value="<?=e($row['title']??'')?>"></label><label>Search description<textarea name="description" required maxlength="300"><?=e($row['description']??'')?></textarea></label><label>Article (plain text; blank lines separate paragraphs)<textarea name="body" required maxlength="20000" rows="12"><?=e($row['body']??'')?></textarea></label>
<?php endif;?>
<?php if($row===null):?><button name="action" value="create">Create private draft</button>
<?php else:?><label><input type="checkbox" name="confirm" value="yes"> Confirm public visibility or archive/restore change</label>
<?php if($row['status']==='archived'):?><button name="action" value="restore">Restore to private draft</button>
<?php else:?><button name="action" value="save"><?=$row['status']==='published'?'Save public changes':'Save draft'?></button><?php if($row['status']==='draft'):?><button name="action" value="publish">Publish guide</button><?php endif;?><button name="action" value="archive" formnovalidate>Archive guide</button><?php endif;endif;?>
</form></main></body></html>
