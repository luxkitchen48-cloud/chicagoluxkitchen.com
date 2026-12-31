<?php
declare(strict_types=1);

// All page editors share one private lock. The final rename is atomic on the same filesystem.
function save_editor_file(string $file,string $folder,string $expected,callable $transform): void {
 if(!preg_match('/^[a-f0-9]{64}$/D',$expected))throw new RuntimeException('Invalid file version.');
 if(!is_dir($folder)&&!mkdir($folder,0700,true)&&!is_dir($folder))throw new RuntimeException('Backup storage unavailable. Nothing was saved.');
 $lock=fopen($folder.'/.editor.lock','c');
 if(!$lock)throw new RuntimeException('Could not lock page storage.');
 $tmp=null;
 try{
  if(!flock($lock,LOCK_EX))throw new RuntimeException('Could not lock page storage.');
  if(!is_file($file)||is_link($file))throw new RuntimeException('File unavailable.');
  $original=file_get_contents($file);
  if(!is_string($original)||!hash_equals(hash('sha256',$original),$expected))throw new RuntimeException('The file changed since you opened it. Reload before editing.');
  $updated=$transform($original);
  if(!is_string($updated)||$updated==='')throw new RuntimeException('Invalid updated file.');
  if($updated===$original)return;
  $backup=$folder.'/'.basename($file).'.'.gmdate('Ymd-His').'.'.bin2hex(random_bytes(6)).'.bak';
  if(file_put_contents($backup,$original,LOCK_EX)!==strlen($original)||!chmod($backup,0600))throw new RuntimeException('Could not create a complete private backup. Nothing was saved.');
  $tmp=tempnam(dirname($file),'.page-');
  if(!is_string($tmp)||dirname($tmp)!==dirname($file))throw new RuntimeException('Could not prepare the updated file. Nothing was saved.');
  if(file_put_contents($tmp,$updated,LOCK_EX)!==strlen($updated))throw new RuntimeException('The updated file could not be prepared. Nothing was saved.');
  $mode=fileperms($file);
  if($mode===false||!chmod($tmp,$mode&0777)||!rename($tmp,$file))throw new RuntimeException('The updated file could not be saved. The previous file is unchanged.');
  $tmp=null;
 }finally{
  if(is_string($tmp)&&is_file($tmp))@unlink($tmp);
  flock($lock,LOCK_UN);fclose($lock);
 }
}
