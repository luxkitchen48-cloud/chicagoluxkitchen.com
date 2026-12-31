const {chromium}=require("playwright"),assert=require("node:assert/strict");
const base="http://127.0.0.1";
(async()=>{
const xml=await (await fetch(base+"/sitemap.xml")).text(),paths=[...xml.matchAll(/<loc>(.*?)<\/loc>/g)].map(x=>new URL(x[1]).pathname);
assert.equal(paths.length,15);
const browser=await chromium.launch({headless:true});
try{
for(const width of [360,390,768,1280]){
 const ctx=await browser.newContext({viewport:{width,height:900}});
 const page=await ctx.newPage();
 const errs=[];page.on("pageerror",e=>errs.push(e.message));
 for(const path of [...paths,"/privacy"]){
  errs.length=0;
  const r=await page.goto(base+path,{waitUntil:"load"});assert.equal(r.status(),200,path);
  const metrics=await page.evaluate(()=>({client:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth,h1:document.querySelector("h1")?.textContent?.trim(),broken:[...document.images].filter(i=>i.complete&&i.naturalWidth===0).map(i=>i.src),load:Math.round(performance.getEntriesByType("navigation")[0].loadEventEnd)}));
  assert.ok(metrics.h1,path);assert.ok(metrics.scroll<=metrics.client+1,JSON.stringify({width,path,...metrics}));assert.deepEqual(metrics.broken,[],path);assert.deepEqual(errs,[],path);console.log(width,path,metrics.load+"ms local");
 }
 await page.goto(base+"/services");
 for(const svc of ["Kitchen Cabinets","Kitchen Countertops","Complete Kitchen Redesign","Complete Bathroom Redesign"]){
  await page.goto(base+"/contact?service="+encodeURIComponent(svc)+"#project-enquiry");
  const checks=await page.locator('input[name="needs[]"]:checked').evaluateAll(nodes=>nodes.map(x=>x.value));assert.deepEqual(checks,[svc]);
  assert.ok(await page.locator("#privacy-consent").count());await page.locator('input[name="needs[]"]').first().isEnabled();
 }
 if(width<768){await page.goto(base+"/");const button=page.locator("#mobile-menu-toggle");await button.click();assert.equal(await button.getAttribute("aria-expanded"),"true");await button.click();assert.equal(await button.getAttribute("aria-expanded"),"false");}
 await ctx.close();
}
}finally{await browser.close()}
})().catch(e=>{console.error(e);process.exit(1)});
