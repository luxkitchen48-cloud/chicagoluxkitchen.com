<?php
declare(strict_types=1);
require_once __DIR__.'/file-editor-lib.php';
function recovery_pages():array {
$pages=[
 'chicago_cabinet_co._homepage.html'=>'Home',
 'services.html'=>'Services',
 'chicago_cabinet_co._projects.html'=>'Design Inspiration',
 'chicago_cabinet_co._contact.html'=>'Contact',
 'blog.html'=>'Blog',
 'chicago_cabinet_co._about_us.html'=>'About Us',
 'chicago_cabinet_co._our_process.html'=>'Our Process',
 'chicago_cabinet_co._service_areas.html'=>'Service Areas',
 'chicago_cabinet_co._frequently_asked_questions.html'=>'FAQs',
 'chicago_cabinet_co._cabinet_solutions.html'=>'Cabinet Solutions',
 'chicago_cabinet_co._custom_kitchen_cabinets.html'=>'Custom Kitchen Cabinets',
 'chicago_cabinet_co._styles_finishes.html'=>'Styles and Finishes', 'kitchen-countertops.html'=>'Kitchen Countertops','kitchen-remodeling.html'=>'Complete Kitchen Redesign','bathroom-remodeling.html'=>'Complete Bathroom Redesign', 'privacy.html'=>'Privacy Notice'
];
 return $pages;
}
function recovery_backups(string $folder,string $page): array {
 if(!isset(recovery_pages()[$page])||is_link($folder))return [];
 $result=[];
 foreach(glob($folder.'/'.$page.'.*.bak')?:[] as $file){
  $name=basename($file);
  if(!is_link($file)&&is_file($file)&&preg_match('/^'.preg_quote($page,'/').'\.[0-9]{8}-[0-9]{6}\.[a-f0-9]{12}\.bak$/D',$name))$result[]=$name;
 }
 rsort($result);return $result;
}
function recovery_restore(string $root,string $folder,string $page,string $backup,string $expected):void{
 if(!in_array($backup,recovery_backups($folder,$page),true))throw new RuntimeException('Choose a valid backup for this page.');
 save_editor_file($root.'/'.$page,$folder,$expected,static function(string $old)use($folder,$backup):string{
  $path=$folder.'/'.$backup;
  if(!is_file($path)||is_link($path))throw new RuntimeException('Backup is unavailable.');
  $content=file_get_contents($path);
  if(!is_string($content)||!preg_match('/<!doctype\s+html/i',$content)||!preg_match('/<\/html>\s*$/i',$content))throw new RuntimeException('Backup is not a complete HTML page.');
  return $content;
 });
}
