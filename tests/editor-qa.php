<?php
declare(strict_types=1);
require __DIR__.'/../admin/file-editor-lib.php';
require __DIR__.'/../admin/page-text-lib.php';
require __DIR__.'/../admin/metadata-lib.php';
$root=sys_get_temp_dir().'/chicago-editor-test-'.bin2hex(random_bytes(8));
mkdir($root,0700,true);
$file=$root.'/page.html';
$folder=$root.'/private';
$old='<!doctype html><html><head><title>Old title</title><meta name="description" content="Old description"></head><body><h1>Old text</h1></body></html>';
file_put_contents($file,$old);
$expected=hash('sha256',$old);
function check(bool $q,string $m):void{if(!$q)throw new RuntimeException($m);}
try{
 save_editor_file($file,$folder,$expected,static fn(string $src):string=>replace_metadata($src,'New title','New description'));
 $current=file_get_contents($file);
 check(str_contains($current,'New title'),'Metadata did not update');
 $backups=glob($folder.'/*.bak');
 check(count($backups)===1&&file_get_contents($backups[0])===$old,'Private exact backup missing');
 try{save_editor_file($file,$folder,$expected,static fn(string $src):string=>'wrong');throw new LogicException('Stale edit was accepted');}
 catch(RuntimeException $e){check(str_contains($e->getMessage(),'changed'),'Incorrect stale edit rejection');}
 check(file_get_contents($file)===$current,'Stale edit changed the file');
 $next=hash('sha256',$current);
 save_editor_file($file,$folder,$next,static fn(string $src):string=>$src);
 check(count(glob($folder.'/*.bak'))===1,'Unchanged content created extra backup');
 // Simulate restoring the original from private backup without touching real website.
 save_editor_file($file,$folder,$next,static fn(string $src):string=>file_get_contents($backups[0]));
 check(file_get_contents($file)===$old,'Isolated restore mismatch');
 echo "Atomic save, backup, concurrency and restore tests passed.\n";
}finally{
 foreach(glob($folder.'/*')?:[] as $p)@unlink($p);
 @unlink($folder.'/.editor.lock');@rmdir($folder);@unlink($file);@rmdir($root);
}
