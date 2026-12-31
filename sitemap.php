<?php
declare(strict_types=1);
require __DIR__.'/admin/guide-lib.php';
header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: no-store');
$xml=file_get_contents(__DIR__.'/sitemap.xml');
if(!is_string($xml)||substr_count($xml,'</urlset>')!==1){http_response_code(503);exit;}
$folder=dirname(__DIR__).'/private/cms-guides';
$published=guide_list($folder,true);
if($published){
 $extra='';$latest='';
 foreach($published as $row){
  if(!guide_slug($row['slug']))continue;
  $mod=substr((string)($row['updated_at']??''),0,10);
  $last=preg_match('/^\d{4}-\d{2}-\d{2}$/D',$mod)?'<lastmod>'.$mod.'</lastmod>':'';
  if($last&&$mod>$latest)$latest=$mod;
  $extra.="\n  <url><loc>https://chicagoluxekitchensandbaths.com/guides/".guide_escape($row['slug'])."</loc>".$last."</url>";
 }
 if($extra!==''){
  $indexdate=$latest!==''?'<lastmod>'.$latest.'</lastmod>':'';
  $extra="\n  <url><loc>https://chicagoluxekitchensandbaths.com/guides</loc>".$indexdate."</url>".$extra;
  $xml=str_replace('</urlset>',$extra."\n</urlset>",$xml);
 }
}
echo $xml;
