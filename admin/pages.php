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
require __DIR__.'/page-text-lib.php';require __DIR__.'/file-editor-lib.php';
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
function esc(string $s): string { return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
$selected=$_SERVER['REQUEST_METHOD']==='POST'?($_POST['page']??''):($_GET['page']??'');
if (!is_string($selected) || !isset($pages[$selected])) $selected='';
$root=dirname(__DIR__);$private=dirname(__DIR__,2).'/private';$error='';$notice='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 $csrf=$_POST['csrf']??'';
 if (!is_string($csrf) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'],$csrf)) {http_response_code(403);exit('Request expired. Reload and try again.');}
 try {
  if ($selected==='') throw new RuntimeException('Choose a valid page.');
  $values=$_POST['text']??null;$expected=$_POST['version']??'';
  if (!is_array($values) || !is_string($expected) || !preg_match('/^[a-f0-9]{64}$/D',$expected)) throw new RuntimeException('Invalid page data.');
  $file=$root.'/'.$selected;
  save_editor_file($file,$private.'/page-backups',$expected,static fn(string $original):string=>apply_editable_blocks($original,$values));
  $notice='Text saved. The previous version was backed up.';
 } catch (RuntimeException $e) {$error=$e->getMessage();}
   catch (Throwable $e) {error_log('Page editor failed');$error='The page could not be saved.';}
}
$blocks=[];$version='';
if ($selected!=='') {
 $content=@file_get_contents($root.'/'.$selected);
 if (!is_string($content)) $error='This page is unavailable.';
 else { $version=hash('sha256',$content);$blocks=editable_blocks($content); }
}
$csrf=esc((string)($_SESSION['csrf']??''));
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Edit page text | Chicago Luxe Kitchens and Baths</title><style>
body{font:16px system-ui,sans-serif;color:#232820;background:#f5f3ee;margin:0}main{max-width:900px;margin:auto;padding:24px}h1{font-family:Georgia,serif}form{background:white;padding:20px;border:1px solid #dedbd3;border-radius:8px;margin:16px 0}label{display:block;margin:16px 0}textarea,select{box-sizing:border-box;width:100%;padding:10px;border:1px solid #777;border-radius:4px;font:inherit}textarea{min-height:90px}button{padding:11px 17px;background:#394632;color:white;border:0;border-radius:4px;font:inherit;cursor:pointer}.error{color:#8b302b}
</style></head><body><main><p><a href="/admin/">Back to dashboard</a></p><h1>Edit page text</h1><p>Edit text in headings, paragraphs, links, buttons and simple styled spans. Links, images and page layout require separate changes. Saving updates the website page and creates a private backup. If you change business facts, service descriptions or FAQ answers, review corresponding search metadata and structured data as well.</p>
<form method="get"><label>Page<select name="page" required><option value="">Choose a page</option><?php foreach($pages as $key=>$label):?><option value="<?=esc($key)?>" <?=$selected===$key?'selected':''?>><?=esc($label)?></option><?php endforeach;?></select></label><button>Open page</button></form>
<?php if($error!==''):?><p class="error" role="alert"><?=esc($error)?></p><?php endif;if($notice!==''):?><p role="status"><?=esc($notice)?></p><?php endif;?>
<?php if($selected!=='' && $version!==''):?><form method="post"><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="page" value="<?=esc($selected)?>"><input type="hidden" name="version" value="<?=esc($version)?>"><h2><?=esc($pages[$selected])?></h2><?php foreach($blocks as $i=>$value):?><label>Text <?=((int)$i)+1?><textarea name="text[]" maxlength="3000" required><?=esc($value)?></textarea></label><?php endforeach;?><button>Save page text</button></form><?php endif;?></main></body></html>
