<?php
declare(strict_types=1);
require __DIR__.'/admin/guide-lib.php';
header('Cache-Control: no-store');
header('Content-Type: text/html; charset=UTF-8');
$path=parse_url($_SERVER['REQUEST_URI']??'/guides',PHP_URL_PATH);
$folder=dirname(__DIR__).'/private/cms-guides';
$row=null;$rows=[];
if($path==='/guides')$rows=guide_list($folder,true);
elseif(is_string($path)&&preg_match('~^/guides/([a-z0-9]+(?:-[a-z0-9]+)*)$~D',$path,$m)){
 $candidate=guide_read($folder,$m[1]);
 if(($candidate['status']??null)==='published')$row=$candidate;
}
$missing=$path!=='/guides'&&$row===null;
if($missing){http_response_code(404);header('X-Robots-Tag: noindex');}
elseif($row===null&&!$rows)header('X-Robots-Tag: noindex, follow');
$title=$missing?'Guide not found':($row['title']??'Kitchen and bathroom planning guides');
$description=$row['description']??'Practical planning guides from Chicago Luxe Kitchens and Baths.';
function e(string $s):string{return guide_escape($s);}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($title)?> | Chicago Luxe Kitchens and Baths</title><meta name="description" content="<?=e($description)?>"><?php if(!$missing):?><link rel="canonical" href="https://chicagoluxekitchensandbaths.com<?=e($path)?>"><?php endif;?><style>body{margin:0;font:17px/1.7 system-ui;color:#26231f;background:#faf8f3}header,footer{background:#26231f;color:#fff;padding:22px}header a,footer a{color:inherit}main{max-width:800px;margin:auto;padding:28px}h1{font:clamp(30px,6vw,48px)/1.2 Georgia,serif;overflow-wrap:anywhere}a{color:#63501d}nav{display:flex;flex-wrap:wrap;gap:18px}article{overflow-wrap:anywhere}article p{white-space:pre-line}ul{padding-left:25px}</style></head><body><header><a href="/">Chicago Luxe Kitchens and Baths</a><nav aria-label="Main navigation"><a href="/services">Services</a><a href="/blog">Blog</a><a href="/contact">Free estimate</a></nav></header><main>
<h1><?=e($title)?></h1>
<?php if($missing):?><p>This guide is unavailable. <a href="/guides">Browse available guides</a>.</p>
<?php elseif($row!==null):?><p><a href="/guides">All guides</a></p><article><?php foreach(preg_split('/\R\s*\R/u',$row['body'])?:[] as $p):?><p><?=e($p)?></p><?php endforeach;?></article><p><a href="/contact">Request a free estimate</a>.</p>
<?php elseif(!$rows):?><p>No guides have been published yet. See our <a href="/blog">blog</a> or <a href="/services">services</a>.</p>
<?php else:?><ul><?php foreach($rows as $item):?><li><a href="/guides/<?=e($item['slug'])?>"><?=e($item['title'])?></a><p><?=e($item['description'])?></p></li><?php endforeach;?></ul><?php endif;?>
</main><footer><a href="tel:+13316002536">(331) 600-2536</a> · Chicago and surrounding areas</footer></body></html>
