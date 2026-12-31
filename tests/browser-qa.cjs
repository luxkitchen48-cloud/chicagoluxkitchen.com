const {chromium}=require("playwright"),assert=require("node:assert/strict"),fs=require("node:fs");
fs.mkdirSync("tests/screenshots",{recursive:true});
const base="http://127.0.0.1";
(async()=>{
const xml=await (await fetch(base+"/sitemap.xml")).text(),paths=[...xml.matchAll(/<loc>(.*?)<\/loc>/g)].map(x=>new URL(x[1]).pathname);
assert.equal(paths.length,15);
const browser=await chromium.launch({headless:true});
try{
for(const width of [360,390,768,1280]){
 const ctx=await browser.newContext({viewport:{width,height:900},isMobile:width<768,hasTouch:width<768,deviceScaleFactor:1,reducedMotion:"reduce"});
 await ctx.addInitScript(()=>{window.__qa={lcp:0,cls:0};try{new PerformanceObserver(l=>{for(const x of l.getEntries())window.__qa.lcp=x.startTime}).observe({type:"largest-contentful-paint",buffered:true});new PerformanceObserver(l=>{for(const x of l.getEntries())if(!x.hadRecentInput)window.__qa.cls+=x.value}).observe({type:"layout-shift",buffered:true});}catch{}});
 const page=await ctx.newPage();
 const errs=[];page.on("pageerror",e=>errs.push(e.message));
 for(const path of [...paths,"/privacy"]){
  errs.length=0;
  const r=await page.goto(base+path,{waitUntil:"load"});assert.equal(r.status(),200,path);
  await page.waitForTimeout(120);
  const metrics=await page.evaluate(()=>({lcp:Math.round(window.__qa.lcp),cls:Math.round(window.__qa.cls*1000)/1000,client:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth,h1:document.querySelector("h1")?.textContent?.trim(),broken:[...document.images].filter(i=>i.complete&&i.naturalWidth===0).map(i=>i.src),load:Math.round(performance.getEntriesByType("navigation")[0].loadEventEnd)}));
  assert.ok(metrics.h1,path);assert.ok(metrics.scroll<=metrics.client+1,JSON.stringify({width,path,...metrics}));assert.deepEqual(metrics.broken,[],path);assert.deepEqual(errs,[],path);console.log(width,path,metrics.load+"ms local","LCP",metrics.lcp,"CLS",metrics.cls);
  if([390,1280].includes(width)&&["/","/kitchen-cabinets","/kitchen-countertops","/kitchen-remodeling","/bathroom-remodeling","/projects","/contact"].includes(path)){await page.screenshot({path:"tests/screenshots/"+width+"-"+(path==="/"?"home":path.slice(1))+".png"});}
 }
 await page.goto(base+"/services");
 for(const svc of ["Kitchen Cabinets","Kitchen Countertops","Complete Kitchen Redesign","Complete Bathroom Redesign"]){
  await page.goto(base+"/contact?service="+encodeURIComponent(svc)+"#project-enquiry");
  const checks=await page.locator('input[name="needs[]"]:checked').evaluateAll(nodes=>nodes.map(x=>x.value));assert.deepEqual(checks,[svc]);
  assert.ok(await page.locator("#privacy-consent").count());assert.ok(await page.locator('input[name="needs[]"]').first().isEnabled());
 }
 if(width<768){await page.goto(base+"/");const button=page.locator("#mobile-menu-toggle");await button.focus();await button.press("Enter");assert.equal(await button.getAttribute("aria-expanded"),"true");await button.press("Space");assert.equal(await button.getAttribute("aria-expanded"),"false");}
 await ctx.close();
}
}finally{await browser.close()}
})().catch(e=>{console.error(e);process.exit(1)});
