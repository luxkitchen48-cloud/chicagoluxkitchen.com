<?php
declare(strict_types=1);
require __DIR__.'/../admin/guide-lib.php';
require __DIR__.'/../admin/recovery-lib.php';
function check(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function rejected(callable $fn):void{
 try{$fn();}catch(RuntimeException $e){return;}
 throw new LogicException('Unsafe request accepted.');
}
$root=sys_get_temp_dir().'/chicago-cms-'.bin2hex(random_bytes(8));mkdir($root,0700);
$folder=$root.'/guides';
try{
 $fields=['title'=>'Cabinet guide','description'=>'A planning guide','body'=>'<script>alert("x")</script>'];
 guide_write($folder,'cabinet-guide','','create',$fields);
 $draft=guide_read($folder,'cabinet-guide');
 check($draft['status']==='draft'&&!guide_list($folder,true),'Draft became public');
 check(guide_escape($draft['body'])==='&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;','Text did not escape');
 rejected(fn()=>guide_write($folder,'../admin','','create',$fields));
 rejected(fn()=>guide_write($folder,'cabinet-guide','','create',$fields));
 guide_write($folder,'cabinet-guide',$draft['version'],'publish',$fields);
 $published=guide_read($folder,'cabinet-guide');
 check($published['status']==='published'&&count(guide_list($folder,true))===1,'Publication failed');
 rejected(fn()=>guide_write($folder,'cabinet-guide',$draft['version'],'archive',[]));
 guide_write($folder,'cabinet-guide',$published['version'],'archive',[]);
 $archived=guide_read($folder,'cabinet-guide');
 check(!guide_list($folder,true),'Archived page stayed public');
 rejected(fn()=>guide_write($folder,'cabinet-guide',$archived['version'],'publish',$fields));
 guide_write($folder,'cabinet-guide',$archived['version'],'restore',[]);
 check(guide_read($folder,'cabinet-guide')['status']==='draft'&&!guide_list($folder,true),'Restore made guide public');
 check(count(glob($folder.'/*.bak'))===3,'Missing exact private backup history');
 $page='blog.html';$old='<!doctype html><html><body>Original guide</body></html>';
 $new='<!doctype html><html><body>Edited guide</body></html>';
 file_put_contents($root.'/'.$page,$old);
 $backups=$root.'/page-backups';
 save_editor_file($root.'/'.$page,$backups,hash('sha256',$old),fn()=> $new);
 $versions=recovery_backups($backups,$page);
 check(count($versions)===1,'Backup list failed');
 rejected(fn()=>recovery_restore($root,$backups,'not-allowed.html',$versions[0],hash('sha256',$new)));
 rejected(fn()=>recovery_restore($root,$backups,$page,'../'.$versions[0],hash('sha256',$new)));
 rejected(fn()=>recovery_restore($root,$backups,$page,$versions[0],hash('sha256',$old)));
 recovery_restore($root,$backups,$page,$versions[0],hash('sha256',$new));
 check(file_get_contents($root.'/'.$page)===$old&&count(recovery_backups($backups,$page))===2,'Restore was not atomic and backed up');
 echo "Guide lifecycle, safe text, stale version, path restrictions and backup restore passed.\n";
}finally{
 foreach([$folder,$root.'/page-backups'] as $dir){
  foreach(glob($dir.'/*')?:[] as $file)@unlink($file);
  @unlink($dir.'/.lock');@unlink($dir.'/.editor.lock');@rmdir($dir);
 }
 @unlink($root.'/blog.html');@rmdir($root);
}
