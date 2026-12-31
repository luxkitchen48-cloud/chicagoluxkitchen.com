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
$article=$row===null?null:['@context'=>'https://schema.org','@type'=>'Article','headline'=>$row['title'],'description'=>$row['description'],'mainEntityOfPage'=>'https://chicagoluxekitchensandbaths.com'.$path,'dateModified'=>$row['updated_at']??null,'publisher'=>['@type'=>'Organization','name'=>'Chicago Luxe Kitchens and Baths','url'=>'https://chicagoluxekitchensandbaths.com/']];
?><!doctype html><html lang="en"><head><link rel="icon" type="image/png" sizes="48x48" href="/images/brand/favicon-48.png"><link rel="icon" type="image/png" sizes="192x192" href="/images/brand/favicon-192.png"><link rel="apple-touch-icon" sizes="180x180" href="/images/brand/apple-touch-icon.png"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($title)?> | Chicago Luxe Kitchens and Baths</title><meta name="description" content="<?=e($description)?>"><?php if(!$missing):?><link rel="canonical" href="https://chicagoluxekitchensandbaths.com<?=e($path)?>"><?php endif;?><?php if($article!==null):?><script type="application/ld+json"><?=json_encode($article,JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_SLASHES)?></script><?php endif;?><link rel="stylesheet" href="/site-enhancements.css?v=bd085cca5a78"><link rel="stylesheet" href="/compiled-tailwind.css?v=1b3d999abb9e"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined"><style>[hidden]{display:none!important}.guide-content{max-width:900px;margin:auto;padding:clamp(20px,4vw,50px);font-size:17px;line-height:1.7;overflow-wrap:anywhere}.guide-content h1{font:clamp(30px,6vw,48px)/1.2 Georgia,serif;margin-bottom:20px}.guide-content a{color:#57451d;text-decoration:underline}.guide-content p{margin-block:12px}.guide-content article p{white-space:pre-line}.guide-content ul{padding-left:25px;list-style:disc}.guide-content li{margin:14px 0}.material-symbols-outlined{font-family:Material Symbols Outlined;font-weight:normal;font-style:normal;display:inline-block;line-height:1;white-space:nowrap;direction:ltr;font-feature-settings:ligatures;-webkit-font-feature-settings:ligatures;-webkit-font-smoothing:antialiased}@media (max-width:767px) {
  body { padding-bottom: calc(68px + env(safe-area-inset-bottom)); }
  .luxe-mobile-actions { display:flex !important; position:fixed; z-index:45; left:0; right:0; bottom:0; padding:8px 12px calc(8px + env(safe-area-inset-bottom)); gap:8px; background:#fff; box-shadow:0 -2px 12px rgba(0,0,0,.12); }
  .luxe-mobile-actions a { min-height:48px; flex:1; display:flex; align-items:center; justify-content:center; border:1px solid #40503a; color:#243021; background:#fff; font:600 14px system-ui,sans-serif; text-decoration:none; border-radius:3px; }
  .luxe-mobile-actions a:last-child { background:#40503a; color:#fff; }
}
.luxe-mobile-actions { display:none; }</style></head><body class="bg-surface text-on-surface font-body antialiased"><div class="bg-surface-topbar border-b border-outline-subtle" role="region" aria-label="Business contact information">
      <div class="max-w-[1240px] mx-auto px-gutter-md lg:px-page-margin py-gutter-xs flex items-center justify-between gap-gutter-md">
        <div class="flex items-center gap-gutter-xs text-on-surface-muted">
          <span class="material-symbols-outlined text-body-md" aria-hidden="true">location_on</span>
          <span class="font-body text-body-sm" data-design-text-token="body-sm">Chicago, IL</span>
        </div>
        <a href="tel:+13316002536" class="flex items-center gap-gutter-xs text-on-surface-muted hover:text-on-surface transition-colors duration-state-change">
          <span class="material-symbols-outlined text-body-md" aria-hidden="true">call</span>
          <span class="font-body text-body-sm tabular-nums" data-design-text-token="body-sm">(331) 600-2536</span>
        </a>
      </div>
    </div>

    <!-- Main Navigation Header -->
    <header class="bg-surface-card border-b border-outline-subtle sticky top-0 z-30">
      <div class="max-w-[1240px] mx-auto px-gutter-md lg:px-page-margin py-gutter-md flex items-center justify-between gap-gutter-md luxe-header-row">
        <!-- Brand Wordmark -->
        <a href="/" class="flex flex-col min-w-0 luxe-brand">
          <img class="luxe-logo-horizontal" src="/images/brand/chicago-luxe-horizontal.webp" width="660" height="440" alt="Chicago Luxe Kitchens and Baths" decoding="async">
          <img class="luxe-logo-badge" src="/images/brand/chicago-luxe-badge.webp" width="288" height="288" alt="" decoding="async">
          <span class="font-headline text-headline-sm text-on-surface leading-tight luxe-brand-name" data-design-text-token="headline-sm"><span class="luxe-brand-name-row">Chicago Luxe</span>
          <span class="luxe-brand-name-row">Kitchens and Baths</span></span>
          <span class="font-label text-label-sm uppercase tracking-normal sm:tracking-wider text-on-surface-muted luxe-service-line" data-design-text-token="label-sm"><span class="luxe-service-row">KITCHEN CABINETS | COUNTERTOPS</span>
          <span class="luxe-service-row">KITCHEN REMODELING | BATHROOM REMODELING</span></span>
        </a>

        <!-- Desktop Navigation Links -->
        <nav aria-label="Primary" class="hidden lg:flex items-center gap-3 xl:gap-5 shrink-0">
        <a href="/" class="font-body text-body-sm xl:text-body-md hover:text-on-surface whitespace-nowrap text-on-surface-muted" data-design-text-token="body-md">Home</a>
        <a href="/services" class="font-body text-body-sm xl:text-body-md hover:text-on-surface transition-colors duration-state-change whitespace-nowrap text-on-surface-muted" data-design-text-token="body-md">Our Services</a>
        <a href="/projects" class="font-body text-body-sm xl:text-body-md hover:text-on-surface transition-colors duration-state-change whitespace-nowrap text-on-surface-muted" data-design-text-token="body-md">Design Inspiration</a>
        <a href="/our-process" class="font-body text-body-sm xl:text-body-md hover:text-on-surface transition-colors duration-state-change whitespace-nowrap text-on-surface-muted" data-design-text-token="body-md">Our Process</a>
        <a href="/about" class="font-body text-body-sm xl:text-body-md hover:text-on-surface transition-colors duration-state-change whitespace-nowrap text-on-surface-muted" data-design-text-token="body-md">About Us</a>
        <a href="/service-areas" class="font-body text-body-sm xl:text-body-md hover:text-on-surface transition-colors duration-state-change whitespace-nowrap text-on-surface-muted" data-design-text-token="body-md">Service Areas</a>
        <a href="/faq" class="font-body text-body-sm xl:text-body-md hover:text-on-surface transition-colors duration-state-change whitespace-nowrap text-on-surface-muted" data-design-text-token="body-md">FAQs</a>
        <a href="/blog" class="font-body text-body-sm xl:text-body-md hover:text-on-surface transition-colors duration-state-change whitespace-nowrap text-on-surface-muted" aria-current="location">Blog</a>
        <a href="/contact" class="font-body text-body-sm xl:text-body-md hover:text-on-surface transition-colors duration-state-change whitespace-nowrap text-on-surface-muted" data-design-text-token="body-md">Contact</a>
      </nav>

        <!-- Header CTA & Mobile Menu Toggle -->
        <div class="flex items-center gap-gutter-sm shrink-0 luxe-header-actions">
          <!-- COMPONENT: button-primary -->
          <a href="/contact#project-enquiry" data-component-id="button-primary" data-component-type="button" data-component-variant="primary" class="hidden sm:inline-flex items-center justify-center gap-gutter-sm bg-primary text-on-primary px-gutter-md py-gutter-sm rounded-xs font-label text-label-lg uppercase tracking-wider hover:bg-primary-dark transition-colors duration-state-change whitespace-nowrap">
            <span data-design-text-token="label-lg">REQUEST A QUOTE</span>
          </a>

          <!-- COMPONENT: button-icon -->
          <button id="mobile-menu-toggle" data-component-id="button-icon" data-component-type="button" data-component-variant="icon" type="button" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="mobile-nav" class="lg:hidden inline-flex items-center justify-center w-10 h-10 text-on-surface border border-outline-subtle rounded-xs hover:bg-surface-beige transition-colors duration-state-change">
            <span class="material-symbols-outlined" aria-hidden="true">menu</span>
          </button>
        </div>
      </div>

      <!-- Mobile Navigation Drawer -->
      <nav id="mobile-nav" aria-label="Mobile" hidden class="lg:hidden border-t border-outline-subtle bg-surface-card px-gutter-md py-gutter-md flex flex-col gap-gutter-sm">
        <a href="/" class="font-body text-body-md py-gutter-xs text-on-surface-muted">Home</a>
        <a href="/services" class="font-body text-body-md py-gutter-xs text-on-surface-muted">Our Services</a>
        <a href="/projects" class="font-body text-body-md py-gutter-xs text-on-surface-muted">Design Inspiration</a>
        <a href="/our-process" class="font-body text-body-md py-gutter-xs text-on-surface-muted">Our Process</a>
        <a href="/about" class="font-body text-body-md py-gutter-xs text-on-surface-muted">About Us</a>
        <a href="/service-areas" class="font-body text-body-md py-gutter-xs text-on-surface-muted">Service Areas</a>
        <a href="/faq" class="font-body text-body-md py-gutter-xs text-on-surface-muted">FAQs</a>
        <a href="/blog" class="font-body text-body-md py-gutter-xs text-on-surface-muted" aria-current="location">Blog</a>
        <a href="/contact" class="font-body text-body-md py-gutter-xs text-on-surface-muted">Contact</a>
        <a href="/contact#project-enquiry" class="mt-gutter-sm inline-flex items-center justify-center bg-primary text-on-primary px-gutter-md py-gutter-sm rounded-xs font-label text-label-lg uppercase tracking-wider">REQUEST A QUOTE</a>
      </nav>
    </header><main class="guide-content" id="top">
<h1><?=e($title)?></h1>
<?php if($missing):?><p>This guide is unavailable. <a href="/guides">Browse available guides</a>.</p>
<?php elseif($row!==null):?><p><a href="/guides">All guides</a></p><article><?php foreach(preg_split('/\R\s*\R/u',$row['body'])?:[] as $p):?><p><?=e($p)?></p><?php endforeach;?></article><p><a href="/contact">Request a free estimate</a>.</p>
<?php elseif(!$rows):?><p>No guides have been published yet. See our <a href="/blog">blog</a> or <a href="/services">services</a>.</p>
<?php else:?><ul><?php foreach($rows as $item):?><li><a href="/guides/<?=e($item['slug'])?>"><?=e($item['title'])?></a><p><?=e($item['description'])?></p></li><?php endforeach;?></ul><?php endif;?>
<section aria-labelledby="related-services"><h2 id="related-services" class="font-headline text-headline-md">Explore our four services</h2><ul><li><a href="/kitchen-cabinets">Kitchen cabinets</a></li><li><a href="/kitchen-countertops">Kitchen countertops</a></li><li><a href="/kitchen-remodeling">Complete kitchen remodeling</a></li><li><a href="/bathroom-remodeling">Complete bathroom remodeling</a></li></ul></section></main><footer class="bg-footer-bg text-on-footer py-section-md">
      <div class="max-w-[1240px] mx-auto px-gutter-md lg:px-page-margin grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-gutter-xl">
        <!-- Column 1: Brand -->
        <div class="lg:col-span-4 flex flex-col gap-gutter-xs">
          <img class="luxe-footer-logo" src="/images/brand/chicago-luxe-badge.webp" width="288" height="288" alt="" loading="lazy" decoding="async">
          <span class="font-headline text-headline-sm text-on-footer" data-design-text-token="headline-sm">Chicago Luxe Kitchens and Baths</span>
          <span class="font-label text-label-sm uppercase text-on-footer-muted" data-design-text-token="label-sm">KITCHEN CABINETS | COUNTERTOPS | KITCHEN REMODELING | BATHROOM REMODELING</span>
        </div>

        <!-- Column 2: Quick Links -->
        <div class="lg:col-span-3 flex flex-col gap-gutter-sm">
          <h3 class="font-body text-body-md font-semibold text-on-footer" data-design-text-token="body-md">Quick Links</h3>
          <ul class="flex flex-col gap-gutter-xs">
            <li><a href="/" class="font-body text-body-sm text-on-footer-muted hover:text-on-footer transition-colors duration-state-change" data-design-text-token="body-sm">Home</a></li>
            <li><a href="/services" class="font-body text-body-sm text-on-footer-muted hover:text-on-footer transition-colors duration-state-change" data-design-text-token="body-sm">Services</a></li>
            <li><a href="/blog" class="font-body text-body-sm text-on-footer-muted hover:text-on-footer transition-colors duration-state-change" data-design-text-token="body-sm">Blog</a></li>
            <li><a href="/projects" class="font-body text-body-sm text-on-footer-muted hover:text-on-footer transition-colors duration-state-change" data-design-text-token="body-sm">Design Inspiration</a></li>
          </ul>
        </div>

        <!-- Column 3: Our Company -->
        <div class="lg:col-span-2 flex flex-col gap-gutter-sm">
          <h3 class="font-body text-body-md font-semibold text-on-footer" data-design-text-token="body-md">Our Company</h3>
          <ul class="flex flex-col gap-gutter-xs">
            <li><a href="/our-process" class="font-body text-body-sm text-on-footer-muted hover:text-on-footer transition-colors duration-state-change" data-design-text-token="body-sm">Our Process</a></li>
            <li><a href="/about" class="font-body text-body-sm text-on-footer-muted hover:text-on-footer transition-colors duration-state-change" data-design-text-token="body-sm">About Us</a></li>
            <li><a href="/service-areas" class="font-body text-body-sm text-on-footer-muted hover:text-on-footer transition-colors duration-state-change" data-design-text-token="body-sm">Service Areas</a></li>
            <li><a href="/faq" class="font-body text-body-sm text-on-footer-muted hover:text-on-footer transition-colors duration-state-change" data-design-text-token="body-sm">FAQs</a></li>
            <li><a href="/contact" class="font-body text-body-sm text-on-footer-muted hover:text-on-footer transition-colors duration-state-change" data-design-text-token="body-sm">Contact</a></li>
          </ul>
        </div>

        <!-- Column 4: Get In Touch (with subtle vertical divider on desktop) -->
        <div class="lg:col-span-3 lg:border-l lg:border-on-footer-muted/20 lg:pl-gutter-xl flex flex-col gap-gutter-sm">
          <h3 class="font-body text-body-md font-semibold text-on-footer" data-design-text-token="body-md">Get In Touch</h3>
          <ul class="flex flex-col gap-gutter-sm">
            <li><a href="https://www.instagram.com/chicago_luxe_kitchens_baths/" style="overflow-wrap:anywhere" class="font-body text-body-sm text-on-footer-muted hover:text-on-footer transition-colors duration-state-change">Instagram: @chicago_luxe_kitchens_baths</a></li>
            <li><a href="mailto:info@chicagoluxekitchensandbaths.com" class="flex items-start gap-gutter-xs font-body text-body-sm text-on-footer-muted hover:text-on-footer transition-colors duration-state-change"><span class="material-symbols-outlined text-body-md shrink-0" aria-hidden="true">mail</span><span class="min-w-0 break-words" style="overflow-wrap:anywhere">info@chicagoluxekitchensandbaths.com</span></a></li>
            <li>
              <a href="tel:+13316002536" class="flex items-center gap-gutter-xs font-body text-body-sm text-on-footer-muted hover:text-on-footer transition-colors duration-state-change tabular-nums">
                <span class="material-symbols-outlined text-body-md" aria-hidden="true">call</span>
                <span data-design-text-token="body-sm">(331) 600-2536</span>
              </a>
            </li>
            <li class="flex items-center gap-gutter-xs font-body text-body-sm text-on-footer-muted">
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">location_on</span>
              <span data-design-text-token="body-sm">Chicago, IL</span>
            </li>
          </ul>
        </div>
      </div>
    <div class="max-w-[1240px] mx-auto px-gutter-md lg:px-page-margin"><p class="font-body text-body-sm text-on-footer-muted"><a href="/privacy" class="underline hover:text-on-footer">Privacy Notice</a></p></div></footer><div class="luxe-mobile-actions" role="navigation" aria-label="Quick contact"><a href="tel:+13316002536">Call (331) 600-2536</a><a href="/contact#project-enquiry">Free Estimate</a></div><script>(function(){var b=document.getElementById('mobile-menu-toggle'),n=document.getElementById('mobile-nav');if(!b||!n)return;b.addEventListener('click',function(){var open=b.getAttribute('aria-expanded')==='true';b.setAttribute('aria-expanded',String(!open));n.hidden=open;});document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!n.hidden){n.hidden=true;b.setAttribute('aria-expanded','false');b.focus();}});})();</script><script defer src="/site-enhancements.js?v=850b20909aa3"></script></body></html>
