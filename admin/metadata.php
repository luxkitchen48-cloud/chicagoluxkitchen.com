<?php
declare(strict_types=1);
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_name('CLK_ADMIN');
session_set_cookie_params(['httponly'=>true,'secure'=>true,'samesite'=>'Strict','path'=>'/']);session_start();
if (empty($_SESSION['authenticated']) || time()-(int)($_SESSION['last_activity']??0)>1800) {$_SESSION=[];session_destroy();header('Location: /admin/');exit;}
$_SESSION['last_activity']=time();require __DIR__.'/metadata-lib.php';
function esc(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$pages=['chicago_cabinet_co._homepage.html'=>'Home','services.html'=>'Services','chicago_cabinet_co._projects.html'=>'Design Inspiration','chicago_cabinet_co._contact.html'=>'Contact','blog.html'=>'Blog','chicago_cabinet_co._about_us.html'=>'About Us','chicago_cabinet_co._our_process.html'=>'Our Process','chicago_cabinet_co._service_areas.html'=>'Service Areas','chicago_cabinet_co._frequently_asked_questions.html'=>'FAQs','chicago_cabinet_co._cabinet_solutions.html'=>'Cabinet Solutions','chicago_cabinet_co._custom_kitchen_cabinets.html'=>'Custom Kitchen Cabinets','chicago_cabinet_co._styles_finishes.html'=>'Styles and Finishes', 'kitchen-countertops.html'=>'Kitchen Countertops','kitchen-remodeling.html'=>'Complete Kitchen Redesign','bathroom-remodeling.html'=>'Complete Bathroom Redesign'];
$selected=$_SERVER['REQUEST_METHOD']==='POST'?($_POST['page']??''):($_GET['page']??'');
if (!is_string($selected)||!isset($pages[$selected]))$selected='';
$root=dirname(__DIR__);$private=dirname(__DIR__,2).'/private';$error='';$notice='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 $csrf=$_POST['csrf']??'';
 if (!is_string($csrf)||!isset($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],$csrf)){http_response_code(403);exit('Request expired. Reload and try again.');}
 try{
  $version=$_POST['version']??'';$title=$_POST['title']??'';$desc=$_POST['description']??'';
  if($selected===''||!is_string($version)||!is_string($title)||!is_string($desc))throw new RuntimeException('Invalid page data.');
  $file=$root.'/'.$selected;if(!is_file($file)||is_link($file))throw new RuntimeException('Page unavailable.');
  $h=fopen($file,'r+');if(!$h||!flock($h,LOCK_EX))throw new RuntimeException('Could not lock the page.');
  $original=stream_get_contents($h);
  if(!is_string($original)||!hash_equals(hash('sha256',$original),$version)){flock($h,LOCK_UN);fclose($h);throw new RuntimeException('The page changed since you opened it. Reload before editing.');}
  $updated=replace_metadata($original,$title,$desc);
  $folder=$private.'/page-backups';
  if((!is_dir($folder)&&!mkdir($folder,0700,true)&&!is_dir($folder))||file_put_contents($folder.'/'.$selected.'.'.gmdate('Ymd-His').'.'.bin2hex(random_bytes(4)).'.bak',$original,LOCK_EX)===false){flock($h,LOCK_UN);fclose($h);throw new RuntimeException('Backup failed. Nothing was saved.');}
  rewind($h);if(fwrite($h,$updated)!==strlen($updated)||!ftruncate($h,strlen($updated))){flock($h,LOCK_UN);fclose($h);throw new RuntimeException('Save was incomplete. Restore the private backup.');}
  fflush($h);flock($h,LOCK_UN);fclose($h);$notice='Search title and description saved. A private backup was created.';
 }catch(RuntimeException $e){$error=$e->getMessage();}catch(Throwable $e){error_log('Metadata editor failed');$error='Could not save changes.';}
}
$title='';$desc='';$version='';
if($selected!==''){$html=@file_get_contents($root.'/'.$selected);if(!is_string($html))$error='Page unavailable.';else{$version=hash('sha256',$html);if(preg_match('~<title\\b[^>]*>(.*?)</title\\s*>~is',$html,$m))$title=html_entity_decode($m[1],ENT_QUOTES|ENT_HTML5,'UTF-8');if(preg_match('~<meta\\b(?=[^>]*\\bname=["\x27]description["\x27])[^>]*\\bcontent=(["\x27])([^"\x27]*)\\1~i',$html,$m))$desc=html_entity_decode($m[2],ENT_QUOTES|ENT_HTML5,'UTF-8');}}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Edit search metadata</title><style>body{font:16px system-ui;background:#f5f3ee;color:#232820}main{max-width:800px;margin:auto;padding:24px}form{background:white;padding:20px;margin:16px 0;border:1px solid #ddd}label{display:block;margin:15px 0}input,textarea,select{box-sizing:border-box;width:100%;padding:10px;font:inherit}button{padding:10px;background:#394632;color:white;border:0;border-radius:4px;font:inherit}.error{color:#8b302b}</style></head><body><main><a href="/admin/">Back to dashboard</a><h1>Edit search metadata</h1><p>Update the page title and description used by search engines. Sharing previews have separate settings.</p><form method="get"><label>Page<select name="page" required><option value="">Choose a page</option><?php foreach($pages as $key=>$label):?><option value="<?=esc($key)?>" <?=$selected===$key?'selected':''?>><?=esc($label)?></option><?php endforeach;?></select></label><button>Open page</button></form><?php if($error!==''):?><p class="error" role="alert"><?=esc($error)?></p><?php endif;if($notice!==''):?><p role="status"><?=esc($notice)?></p><?php endif;?><?php if($selected!==''&&$version!==''):?><form method="post"><input type="hidden" name="csrf" value="<?=esc((string)($_SESSION['csrf']??''))?>"><input type="hidden" name="page" value="<?=esc($selected)?>"><input type="hidden" name="version" value="<?=esc($version)?>"><label>Search title<input name="title" maxlength="160" required value="<?=esc($title)?>"></label><label>Search description<textarea name="description" maxlength="320" required><?=esc($desc)?></textarea></label><button>Save search details</button></form><?php endif;?></main></body></html>
