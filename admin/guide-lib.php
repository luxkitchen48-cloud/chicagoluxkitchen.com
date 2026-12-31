<?php
declare(strict_types=1);
// Guide files are private, never executable. Only the fixed public template renders published records.
function guide_slug(string $slug): bool {
 return strlen($slug)<=60 && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)===1;
}
function guide_escape(string $value): string { return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function guide_read(string $folder,string $slug): ?array {
 if(!guide_slug($slug)||is_link($folder))return null;
 $file=$folder.'/'.$slug.'.json';
 if(!is_file($file)||is_link($file))return null;
 $raw=file_get_contents($file);
 if(!is_string($raw)||strlen($raw)>100000)return null;
 $row=json_decode($raw,true);
 if(!is_array($row)||($row['slug']??null)!==$slug||!in_array($row['status']??null,['draft','published','archived'],true))return null;
 foreach(['title','description','body'] as $key)if(!is_string($row[$key]??null))return null;
 $row['version']=hash('sha256',$raw);
 return $row;
}
function guide_list(string $folder,bool $publishedOnly): array {
 if(is_link($folder))return [];
 $rows=[];
 foreach(glob($folder.'/*.json')?:[] as $file){
  $row=guide_read($folder,basename($file,'.json'));
  if($row!==null&&(!$publishedOnly||$row['status']==='published'))$rows[]=$row;
 }
 usort($rows,static fn($a,$b)=>strcmp($a['slug'],$b['slug']));
 return $rows;
}
function guide_write(string $folder,string $slug,string $expected,string $action,array $fields): void {
 if(!guide_slug($slug))throw new RuntimeException('Use lowercase letters, numbers and single hyphens (up to 60 characters).');
 if(!in_array($action,['create','save','publish','archive','restore'],true))throw new RuntimeException('Invalid action.');
 if(is_link($folder)||(!is_dir($folder)&&!mkdir($folder,0700,true)&&!is_dir($folder)))throw new RuntimeException('Private guide storage unavailable.');
 $lockPath=$folder.'/.lock';
 if(is_link($lockPath))throw new RuntimeException('Private guide storage unavailable.');
 $lock=fopen($lockPath,'c');
 if(!$lock)throw new RuntimeException('Could not lock guide storage.');
 $tmp=null;
 try{
  if(!flock($lock,LOCK_EX))throw new RuntimeException('Could not lock guide storage.');
  $file=$folder.'/'.$slug.'.json';
  $old=guide_read($folder,$slug);
  if($action==='create'){
   if($old!==null||file_exists($file)||is_link($file)||$expected!=='')throw new RuntimeException('A guide already uses this URL.');
   $row=['slug'=>$slug,'status'=>'draft'];
  }else{
   if($old===null||!hash_equals($old['version'],$expected))throw new RuntimeException('The guide has changed or no longer exists. Reload before editing.');
   $row=$old;unset($row['version']);
  }
  if(in_array($action,['create','save','publish'],true)){
   if($row['status']==='archived')throw new RuntimeException('Restore this guide to a draft before editing.');
   foreach(['title'=>140,'description'=>300,'body'=>20000] as $key=>$limit){
    $value=$fields[$key]??null;
    if(!is_string($value)||!mb_check_encoding($value,'UTF-8')||mb_strlen($value)>$limit||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',$value)||trim($value)==='')throw new RuntimeException('Complete each field within the stated limits.');
    $row[$key]=trim($value);
   }
   if($action==='publish')$row['status']='published';
  }elseif($action==='archive'){
   if($row['status']==='archived')throw new RuntimeException('The guide is already archived.');
   $row['status']='archived';
  }elseif($action==='restore'){
   if($row['status']!=='archived')throw new RuntimeException('Only archived guides can be restored.');
   $row['status']='draft';
  }
  $row['updated_at']=gmdate(DATE_ATOM);
  // Unique revision even if two saves occur in a second.
  $row['revision']=bin2hex(random_bytes(16));
  $json=json_encode($row,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
  if($old!==null){
   $backup=$folder.'/'.$slug.'.'.gmdate('Ymd-His').'.'.bin2hex(random_bytes(6)).'.bak';
   $oldRaw=file_get_contents($file);
   if(!is_string($oldRaw)||file_put_contents($backup,$oldRaw,LOCK_EX)!==strlen($oldRaw)||!chmod($backup,0600))throw new RuntimeException('Could not create private backup. Nothing changed.');
  }
  $tmp=tempnam($folder,'.guide-');
  if(!is_string($tmp)||dirname($tmp)!==$folder||file_put_contents($tmp,$json,LOCK_EX)!==strlen($json)||!chmod($tmp,0600)||!rename($tmp,$file))throw new RuntimeException('Could not save the guide.');
  $tmp=null;
 }finally{
  if(is_string($tmp)&&is_file($tmp))@unlink($tmp);
  flock($lock,LOCK_UN);fclose($lock);
 }
}
