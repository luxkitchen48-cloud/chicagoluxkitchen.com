<?php
declare(strict_types=1);
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_name('CLK_ADMIN');
session_set_cookie_params(['httponly'=>true,'secure'=>true,'samesite'=>'Strict','path'=>'/']);session_start();
if(empty($_SESSION['authenticated'])||time()-(int)($_SESSION['last_activity']??0)>1800){$_SESSION=[];session_destroy();header('Location: /admin/');exit;}
$_SESSION['last_activity']=time();
function esc(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$root=realpath(dirname(__DIR__).'/images');$private=dirname(__DIR__,2).'/private';$allowed=[];
if($root!==false && is_dir($root)) {
 $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
 foreach($it as $item){
  if(!$item->isFile()||$item->isLink())continue;
  $real=$item->getRealPath();if(!$real||!str_starts_with($real,$root.DIRECTORY_SEPARATOR))continue;
  $relative=str_replace(DIRECTORY_SEPARATOR,'/',substr($real,strlen($root)+1));
  if(preg_match('~^[a-zA-Z0-9_./-]+\\.(png|jpe?g|webp)$~iD',$relative))$allowed[$relative]=$real;
 }
 ksort($allowed);
}
// Distinguish the images referenced by public HTML from retained source/rollback copies.
$activeImages=[];
foreach(glob(dirname(__DIR__).'/*.html')?:[] as $pageFile){
 $html=@file_get_contents($pageFile);
 if(!is_string($html))continue;
 foreach(array_keys($allowed) as $relative){
  if(str_contains($html,'images/'.$relative))$activeImages[$relative]=true;
 }
}
uksort($allowed,static function(string $a,string $b)use($activeImages):int{
 return ((int)isset($activeImages[$b])<=>(int)isset($activeImages[$a]))?:strcmp($a,$b);
});
$selected=$_SERVER['REQUEST_METHOD']==='POST'?($_POST['image']??''):($_GET['image']??'');
if(!is_string($selected)||!isset($allowed[$selected]))$selected='';
$error='';$notice='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $csrf=$_POST['csrf']??'';
 if(!is_string($csrf)||!isset($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],$csrf)){http_response_code(403);exit('Request expired. Reload and try again.');}
 try{
  $version=$_POST['version']??'';
  if($selected===''||!is_string($version)||!preg_match('/^[a-f0-9]{64}$/D',$version))throw new RuntimeException('Choose a valid image.');
  $file=$_FILES['replacement']??null;
  if(!is_array($file)||$file['error']!==UPLOAD_ERR_OK||$file['size']>8*1024*1024||!is_uploaded_file($file['tmp_name']))throw new RuntimeException('Choose a JPEG, PNG or WebP file under 8 MB.');
  $info=@getimagesize($file['tmp_name']);
  if(!$info||!in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)||$info[0]*$info[1]>12000000)throw new RuntimeException('Choose a JPEG, PNG or WebP image under 12 megapixels.');
  $source=@imagecreatefromstring((string)file_get_contents($file['tmp_name']));
  if(!$source)throw new RuntimeException('Could not read that image.');
  $w=imagesx($source);$h=imagesy($source);$ratio=min(1,2000/max($w,$h));$new=imagecreatetruecolor((int)max(1,$w*$ratio),(int)max(1,$h*$ratio));
  $ext=strtolower(pathinfo($selected,PATHINFO_EXTENSION));
  if($ext==='png'||$ext==='webp'){imagealphablending($new,false);imagesavealpha($new,true);$transparent=imagecolorallocatealpha($new,0,0,0,127);imagefill($new,0,0,$transparent);}else imagefill($new,0,0,imagecolorallocate($new,255,255,255));
  imagecopyresampled($new,$source,0,0,0,0,imagesx($new),imagesy($new),$w,$h);
  ob_start();$encoded=match($ext){'png'=>imagepng($new,null,6),'webp'=>imagewebp($new,null,82),default=>imagejpeg($new,null,82)};$data=ob_get_clean();
  imagedestroy($source);imagedestroy($new);
  if(!$encoded||!is_string($data)||$data==='')throw new RuntimeException('Could not prepare the image.');
  $folder=$private.'/image-backups';
  if(!is_dir($folder)&&!mkdir($folder,0700,true)&&!is_dir($folder))throw new RuntimeException('Backup folder unavailable.');
  $lock=fopen($folder.'/.editor.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Could not lock image storage.');
  $target=$allowed[$selected];
  if(is_link($target)||!is_file($target)||!hash_equals($version,(string)hash_file('sha256',$target))){flock($lock,LOCK_UN);fclose($lock);throw new RuntimeException('Image changed. Reload before replacing it.');}
  $backup=$folder.'/'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(6)).'-'.basename($target);
  if(!copy($target,$backup)||!hash_equals($version,(string)hash_file('sha256',$backup))||!chmod($backup,0600)){flock($lock,LOCK_UN);fclose($lock);throw new RuntimeException('Backup verification failed. Image was not changed.');}
  $manifest=json_encode(['version'=>1,'target'=>$selected,'backup'=>basename($backup),'sha256'=>$version,'created_at'=>gmdate(DATE_ATOM)],JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
  if(file_put_contents($backup.'.json',$manifest,LOCK_EX)!==strlen($manifest)||!chmod($backup.'.json',0600)){flock($lock,LOCK_UN);fclose($lock);throw new RuntimeException('Could not record the backup path and checksum. Image was not changed.');}
  $tmp=tempnam(dirname($target),'.image-');
  if(!$tmp||file_put_contents($tmp,$data,LOCK_EX)!==strlen($data)||!rename($tmp,$target)){if($tmp&&is_file($tmp))@unlink($tmp);flock($lock,LOCK_UN);fclose($lock);throw new RuntimeException('Could not save the image.');}
  chmod($target,0644);flock($lock,LOCK_UN);fclose($lock);
  $notice='Image replaced. A private backup was created. Visitors may see a cached image temporarily.';
 }catch(RuntimeException $e){$error=$e->getMessage();}catch(Throwable $e){error_log('Image editor failed');$error='Could not replace the image.';}
}
$version=$selected!==''?(string)hash_file('sha256',$allowed[$selected]):'';
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Edit website images</title><style>body{font:16px system-ui;background:#f5f3ee;color:#232820}main{max-width:800px;margin:auto;padding:24px}form{background:white;padding:20px;margin:16px 0;border:1px solid #ddd}label{display:block;margin:15px 0}select,input{box-sizing:border-box;width:100%;padding:10px;font:inherit}button{padding:10px;background:#394632;color:white;border:0;border-radius:4px;font:inherit}.error{color:#8b302b}img{display:block;max-width:100%;max-height:340px}</style></head><body><main><a href="/admin/">Back to dashboard</a><h1>Edit website images</h1><p>Choose an image marked “used on website” to update visible pages. Older artwork is retained for rollback. Images are resized and a private backup is saved. Use images you have permission to publish.</p><form method="get"><label>Image<select name="image" required><option value="">Choose an image</option><?php foreach($allowed as $key=>$path):?><option value="<?=esc($key)?>" <?=$selected===$key?'selected':''?>><?=esc($key)?><?=isset($activeImages[$key])?' (used on website)':' (retained source / not referenced)'?></option><?php endforeach;?></select></label><button>Open image</button></form><?php if($error!==''):?><p class="error" role="alert"><?=esc($error)?></p><?php endif;if($notice!==''):?><p role="status"><?=esc($notice)?></p><?php endif;?><?php if($selected!==''&&$version!==''):?><img src="/images/<?=esc($selected)?>?v=<?=esc($version)?>" alt="Current selected image"><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=esc((string)($_SESSION['csrf']??''))?>"><input type="hidden" name="image" value="<?=esc($selected)?>"><input type="hidden" name="version" value="<?=esc($version)?>"><label>Replacement image<input type="file" name="replacement" accept="image/jpeg,image/png,image/webp" required></label><button>Replace image</button></form><?php endif;?></main></body></html>
