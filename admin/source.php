<?php
declare(strict_types=1);
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_name('CLK_STAGE');
session_set_cookie_params(['httponly'=>true,'secure'=>true,'samesite'=>'Strict','path'=>'/']);session_start();
if(empty($_SESSION['authenticated'])||time()-(int)($_SESSION['last_activity']??0)>1800){$_SESSION=[];session_destroy();header('Location: /preview/admin/');exit;}
$_SESSION['last_activity']=time();
function esc(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$files=['chicago_cabinet_co._homepage.html'=>'Home','services.html'=>'Services','chicago_cabinet_co._projects.html'=>'Design Inspiration','chicago_cabinet_co._contact.html'=>'Contact','blog.html'=>'Blog','chicago_cabinet_co._about_us.html'=>'About Us','chicago_cabinet_co._our_process.html'=>'Our Process','chicago_cabinet_co._service_areas.html'=>'Service Areas','chicago_cabinet_co._frequently_asked_questions.html'=>'FAQs','chicago_cabinet_co._cabinet_solutions.html'=>'Cabinet Solutions','chicago_cabinet_co._custom_kitchen_cabinets.html'=>'Custom Kitchen Cabinets','chicago_cabinet_co._styles_finishes.html'=>'Styles and Finishes','site-enhancements.css'=>'Shared interaction styles','site-enhancements.js'=>'Shared interaction scripts'];
$selected=$_SERVER['REQUEST_METHOD']==='POST'?($_POST['file']??''):($_GET['file']??'');if(!is_string($selected)||!isset($files[$selected]))$selected='';
$root=dirname(__DIR__);$private=dirname(__DIR__,3).'/private';$error='';$notice='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $csrf=$_POST['csrf']??'';
 if(!is_string($csrf)||!isset($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],$csrf)){http_response_code(403);exit('Request expired. Reload and try again.');}
 try{
  $version=$_POST['version']??'';$source=$_POST['source']??'';
  if($selected===''||!is_string($version)||!is_string($source)||$source===''||strlen($source)>300000||str_contains($source,chr(0)))throw new RuntimeException('Invalid file data.');
  $file=$root.'/'.$selected;if(!is_file($file)||is_link($file))throw new RuntimeException('File unavailable.');
  $h=fopen($file,'r+');if(!$h||!flock($h,LOCK_EX))throw new RuntimeException('Could not lock the file.');
  $original=stream_get_contents($h);
  if(!is_string($original)||!hash_equals(hash('sha256',$original),$version)){flock($h,LOCK_UN);fclose($h);throw new RuntimeException('The file changed since you opened it. Reload before editing.');}
  if(str_ends_with($selected,'.html')&&(!preg_match('/<!doctype\\s+html/i',$source)||!preg_match('/<\\/html\\s*>/i',$source)))throw new RuntimeException('The page must contain a complete HTML document.');
  $folder=$private.'/staging-page-backups';
  if((!is_dir($folder)&&!mkdir($folder,0700,true)&&!is_dir($folder))||file_put_contents($folder.'/'.$selected.'.'.gmdate('Ymd-His').'.'.bin2hex(random_bytes(4)).'.bak',$original,LOCK_EX)===false){flock($h,LOCK_UN);fclose($h);throw new RuntimeException('Backup failed. Nothing was saved.');}
  rewind($h);if(fwrite($h,$source)!==strlen($source)||!ftruncate($h,strlen($source))){flock($h,LOCK_UN);fclose($h);throw new RuntimeException('Save was incomplete. Restore the private backup.');}
  fflush($h);flock($h,LOCK_UN);fclose($h);$notice='File saved. A private backup was created.';
 }catch(RuntimeException $e){$error=$e->getMessage();}catch(Throwable $e){error_log('Source editor failed');$error='Could not save changes.';}
}
$content='';$version='';
if($selected!==''){$read=@file_get_contents($root.'/'.$selected);if(!is_string($read))$error='File unavailable.';else{$content=$read;$version=hash('sha256',$read);}}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Advanced website editor</title><style>body{font:16px system-ui;background:#f5f3ee;color:#232820}main{max-width:1100px;margin:auto;padding:24px}form{background:white;padding:20px;margin:16px 0;border:1px solid #ddd}label{display:block;margin:15px 0}textarea,select{box-sizing:border-box;width:100%;padding:10px;font:inherit}textarea{min-height:60vh;font-family:monospace;white-space:pre}button{padding:10px;background:#394632;color:white;border:0;border-radius:4px;font:inherit}.error{color:#8b302b}</style></head><body><main><a href="/preview/admin/">Back to dashboard</a><h1>Advanced website editor</h1><p>This code editor can change navigation, styled content and page layout. It requires HTML, CSS or JavaScript knowledge; mistakes can break the site. Saving changes the website immediately and creates a private backup.</p><form method="get"><label>File<select name="file" required><option value="">Choose a file</option><?php foreach($files as $key=>$label):?><option value="<?=esc($key)?>" <?=$selected===$key?'selected':''?>><?=esc($label)?></option><?php endforeach;?></select></label><button>Open file</button></form><?php if($error!==''):?><p class="error" role="alert"><?=esc($error)?></p><?php endif;if($notice!==''):?><p role="status"><?=esc($notice)?></p><?php endif;?><?php if($selected!==''&&$version!==''):?><form method="post"><input type="hidden" name="csrf" value="<?=esc((string)($_SESSION['csrf']??''))?>"><input type="hidden" name="file" value="<?=esc($selected)?>"><input type="hidden" name="version" value="<?=esc($version)?>"><label>File content<textarea name="source" required spellcheck="false"><?=esc($content)?></textarea></label><button>Save file</button></form><?php endif;?></main></body></html>
