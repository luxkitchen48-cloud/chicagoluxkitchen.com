<?php
declare(strict_types=1);
// Only the disposable GitHub Actions Apache webroot may be seeded.
if(PHP_SAPI!=='cli'||getenv('CMS_QA_FIXTURE')!=='1'||realpath(dirname(__DIR__))!=='/var/www/chicago-qa')exit(1);
require __DIR__.'/../admin/file-editor-lib.php';
$root=dirname(__DIR__);$private=dirname($root).'/private';
session_name('CLK_ADMIN');
session_id('cmsqasyntheticsession1234567890');
session_start();
$_SESSION=['authenticated'=>true,'last_activity'=>time(),'csrf'=>'synthetic-cms-qa-csrf-only'];
session_write_close();
$file=$root.'/blog.html';
$old=file_get_contents($file);
if(!is_string($old))throw new RuntimeException('Isolated blog fixture missing.');
save_editor_file($file,$private.'/page-backups',hash('sha256',$old),static fn(string $value):string=>str_ireplace('</body>','<!-- cms-qa-recovery-marker --></body>',$value));
