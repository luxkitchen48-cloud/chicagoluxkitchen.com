const {chromium}=require("playwright"),assert=require("node:assert/strict"),fs=require("node:fs");
fs.mkdirSync("tests/screenshots",{recursive:true});
const base="http://127.0.0.1";
(async()=>{
const xml=await (await fetch(base+"/sitemap.xml")).text(),paths=[...xml.matchAll(/<loc>(.*?)<\/loc>/g)].map(x=>new URL(x[1]).pathname);
assert.equal(paths.length,15);
const browser=await chromium.launch({headless:true});
try{
for(const width of [360,390,768,1024,1280,1440,1920]){
 const ctx=await browser.newContext({viewport:{width,height:900},isMobile:width<768,hasTouch:width<768,deviceScaleFactor:1,reducedMotion:"reduce"});
 await ctx.addInitScript(()=>{window.__qa={lcp:0,cls:0};try{new PerformanceObserver(l=>{for(const x of l.getEntries())window.__qa.lcp=x.startTime}).observe({type:"largest-contentful-paint",buffered:true});new PerformanceObserver(l=>{for(const x of l.getEntries())if(!x.hadRecentInput)window.__qa.cls+=x.value}).observe({type:"layout-shift",buffered:true});}catch{}});
 const page=await ctx.newPage();
 const errs=[];page.on("pageerror",e=>errs.push(e.message));
 for(const path of [...paths,"/privacy","/guides"]){
  errs.length=0;
  const r=await page.goto(base+path,{waitUntil:"load"});assert.equal(r.status(),200,path);
  await page.waitForTimeout(120);
  const metrics=await page.evaluate(()=>({lcp:Math.round(window.__qa.lcp),cls:Math.round(window.__qa.cls*1000)/1000,client:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth,h1:document.querySelector("h1")?.textContent?.trim(),broken:[...document.images].filter(i=>i.complete&&i.naturalWidth===0).map(i=>i.src),load:Math.round(performance.getEntriesByType("navigation")[0].loadEventEnd)}));
  assert.equal(await page.locator('link[rel="icon"][sizes="48x48"]').getAttribute("href"),"/images/brand/favicon-circle-48.png",path+" favicon");
  const logo=page.locator(width>=1024?".luxe-logo-horizontal":".luxe-logo-badge");
  assert.ok(await logo.isVisible(),width+" "+path+" logo");
  assert.ok(await logo.evaluate(i=>i.complete&&i.naturalWidth>0),path+" brand loaded");
  const logoSize=await logo.boundingBox();
  assert.ok(logoSize&&Math.abs(logoSize.width-(width>=1024?180:48))<1,path+" compact logo dimensions");
  if(width>=1280)assert.ok(await page.locator("header .luxe-header-row").evaluate(h=>h.getBoundingClientRect().height<=116),width+" "+path+" compact desktop header");

  if(width>=1024)assert.ok(await page.evaluate(()=>{const brand=document.querySelector(".luxe-brand").getBoundingClientRect(),nav=document.querySelector('nav[aria-label="Primary"]').getBoundingClientRect();return nav.left>=brand.right-1&&Math.abs((nav.top+nav.bottom)/2-(brand.top+brand.bottom)/2)<brand.height}),width+" "+path+" links sit right of brand");
  assert.equal(await page.locator(".luxe-footer-logo").getAttribute("src"),"/images/brand/chicago-luxe-badge.webp",path+" footer badge unchanged");


  assert.ok(await page.locator(".luxe-footer-logo").count(),path+" footer brand");
  assert.equal(await page.locator("header .luxe-service-line").count(),0,path+" header service tagline removed");
  const footer=await page.locator("footer").innerText();
  for(const label of ["KITCHEN CABINETS","COUNTERTOPS","KITCHEN REMODELING","BATHROOM REMODELING"])assert.ok(footer.includes(label),path+" footer retains "+label);
  const brandRows=page.locator(".luxe-brand-name-row");
  assert.deepEqual(await brandRows.allTextContents(),["Chicago Luxe","Kitchens and Baths"],path+" two-line brand");
  if(width<1024)assert.ok(await brandRows.evaluateAll(rows=>rows.every(row=>row.scrollWidth<=row.clientWidth+1)&&rows[1].getBoundingClientRect().top>rows[0].getBoundingClientRect().top),width+" "+path+" name rows fit");
  const desired=["/","/services","/projects","/our-process","/about","/service-areas","/faq","/blog","/contact"];
  assert.deepEqual(await page.locator('nav[aria-label="Primary"] > a').evaluateAll(x=>x.map(a=>a.getAttribute("href"))),desired,path+" desktop nav order");
  assert.deepEqual(await page.locator("#mobile-nav > a").evaluateAll(x=>x.map(a=>a.getAttribute("href"))),[...desired,"/contact#project-enquiry"],path+" mobile nav order");
  const servicePaths=["/kitchen-cabinets","/custom-kitchen-cabinets","/cabinet-styles-finishes","/kitchen-countertops","/kitchen-remodeling","/bathroom-remodeling"];
  const active=path==="/privacy"?null:servicePaths.includes(path)?"/services":path==="/guides"?"/blog":path;
  const kind=servicePaths.includes(path)||path==="/guides"?"location":"page";
  for(const nav of ['nav[aria-label="Primary"]','#mobile-nav']){
    const marker=page.locator(nav+' > a[aria-current]');
    assert.equal(await marker.count(),active?1:0,width+" "+path+" active nav count");
    if(active){assert.equal(await marker.getAttribute("href"),active,path+" active nav link");assert.equal(await marker.getAttribute("aria-current"),kind,path+" active nav semantics");}
  }
  if(active&&width>=1024){const style=await page.locator('nav[aria-label="Primary"] > a[aria-current]').evaluate(a=>({dec:getComputedStyle(a).textDecorationLine,weight:Number(getComputedStyle(a).fontWeight)}));assert.ok(style.dec.includes("underline")&&style.weight>=600,path+" visible active nav");}
  if(width>=1024){assert.ok(await page.locator('nav[aria-label="Primary"]').isVisible(),path+" desktop nav");assert.ok(!(await page.locator("#mobile-menu-toggle").isVisible()),path+" desktop menu toggle");}
  else{assert.ok(await page.locator("#mobile-menu-toggle").isVisible(),path+" mobile menu toggle");assert.ok(!(await page.locator("#mobile-nav").isVisible()),path+" menu starts closed");}
  assert.ok(metrics.h1,path);assert.ok(metrics.scroll<=metrics.client+1,JSON.stringify({width,path,...metrics}));assert.deepEqual(metrics.broken,[],path);assert.deepEqual(errs,[],path);console.log(width,path,metrics.load+"ms local","LCP",metrics.lcp,"CLS",metrics.cls);
  if([390,1024,1280,1440].includes(width)&&["/","/kitchen-cabinets","/kitchen-countertops","/kitchen-remodeling","/bathroom-remodeling","/projects","/contact"].includes(path)){await page.screenshot({path:"tests/screenshots/"+width+"-"+(path==="/"?"home":path.slice(1))+".png"});}
 }
 await page.goto(base+"/services");
 for(const svc of ["Kitchen Cabinets","Kitchen Countertops","Complete Kitchen Redesign","Complete Bathroom Redesign"]){
  await page.goto(base+"/contact?service="+encodeURIComponent(svc)+"#project-enquiry");
  const checks=await page.locator('input[name="needs[]"]:checked').evaluateAll(nodes=>nodes.map(x=>x.value));assert.deepEqual(checks,[svc]);
  assert.ok(await page.locator("#privacy-consent").count());assert.ok(await page.locator('input[name="needs[]"]').first().isEnabled());
 }
 if(width<1024){await page.goto(base+"/");const button=page.locator("#mobile-menu-toggle");await button.focus();await button.press("Enter");assert.equal(await button.getAttribute("aria-expanded"),"true");if(width===390)await page.screenshot({path:"tests/screenshots/390-open-menu.png"});await button.press("Space");assert.equal(await button.getAttribute("aria-expanded"),"false");}
 await ctx.close();
}
}finally{await browser.close()}
})().catch(e=>{console.error(e);process.exit(1)});
