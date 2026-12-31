const assert=require("node:assert/strict"),http=require("node:http");
const base="http://127.0.0.1",host="chicagoluxekitchensandbaths.com";
const legacy={
 "/index.html":"/","/chicago_cabinet_co._homepage.html":"/","/chicago_cabinet_co._cabinet_solutions.html":"/kitchen-cabinets",
 "/chicago_cabinet_co._custom_kitchen_cabinets.html":"/custom-kitchen-cabinets","/chicago_cabinet_co._styles_finishes.html":"/cabinet-styles-finishes",
 "/chicago_cabinet_co._projects.html":"/projects","/chicago_cabinet_co._our_process.html":"/our-process",
 "/chicago_cabinet_co._about_us.html":"/about","/chicago_cabinet_co._service_areas.html":"/service-areas",
 "/chicago_cabinet_co._frequently_asked_questions.html":"/faq","/chicago_cabinet_co._contact.html":"/contact",
 "/services.html":"/services","/blog.html":"/blog","/kitchen-countertops.html":"/kitchen-countertops",
 "/kitchen-remodeling.html":"/kitchen-remodeling","/bathroom-remodeling.html":"/bathroom-remodeling","/privacy.html":"/privacy"};
function get(path,options={}) {
 return new Promise((resolve,reject)=>{
  const req=http.request(base+path,{method:options.method||"GET",headers:{Host:host,...options.headers}},res=>{
   const chunks=[];res.on("data",c=>chunks.push(c));res.on("end",()=>resolve({status:res.statusCode,headers:{get:k=>res.headers[k.toLowerCase()]||null},text:async()=>Buffer.concat(chunks).toString("utf8")}));
  });req.on("error",reject);req.end(options.body||undefined);
 });
}
(async()=>{
 const urls=[...new Set(Object.values(legacy))];
 for(const path of urls){const r=await get(path);assert.equal(r.status,200,path);const html=await r.text();assert.match(html,new RegExp('rel="canonical" href="https://'+host.replaceAll('.','\\.')+path.replaceAll('/','\\/')+'"'));console.log('canonical',path,r.status);}
 for(const [path,dest] of Object.entries(legacy)){const r=await get(path+"?qa=1");assert.equal(r.status,301,path);assert.equal(r.headers.get("location"),"https://"+host+dest+"?qa=1",path);}
 const w=await get("/services?qa=1",{headers:{Host:"www."+host}});assert.equal(w.status,301);assert.equal(w.headers.get("location"),"https://"+host+"/services?qa=1");
 for(const path of urls.filter(x=>x!=="/")){const r=await get(path+"/");assert.equal(r.status,301,path);assert.equal(r.headers.get("location"),"https://"+host+path);}
 for(const path of ["/admin/images.php","/admin/inquiries.php","/admin/metadata.php","/admin/pages.php","/admin/source.php","/admin/guides.php","/admin/recovery.php"]){const r=await get(path);assert.equal(r.status,302,path);assert.equal(r.headers.get("location"),"/admin/");assert.match(r.headers.get("x-robots-tag")||"",/noindex/);}
 for(const path of ["/admin/page-text-lib.php","/admin/metadata-lib.php","/admin/file-editor-lib.php","/admin/guide-lib.php","/admin/recovery-lib.php","/hostinger-setup/schema.sql","/.git/HEAD","/.github/workflows/website-qa.yml","/tests/http-qa.cjs"]){const r=await get(path);assert.equal(r.status,403,path);}
 const guides=await get("/guides");assert.equal(guides.status,200);assert.match(guides.headers.get("x-robots-tag")||"",/noindex/);assert.equal((await get("/guides/private-guide-qa")).status,404);assert.equal((await get("/guides.php")).status,301);assert.equal((await get("/sitemap.php")).status,301);
 const sitemap=await get("/sitemap.xml");assert.equal(sitemap.status,200);assert.equal((await sitemap.text()).match(/<loc>/g).length,15);
 const robots=await get("/robots.txt");assert.equal(robots.status,200);assert.match(await robots.text(),/Sitemap: https:\/\/chicagoluxekitchensandbaths\.com\/sitemap.xml/);
 assert.equal((await get("/api/submit.php")).status,405);const missing=await get("/this-page-does-not-exist-qa");assert.equal(missing.status,404);assert.match(await missing.text(),/Chicago Luxe Kitchens and Baths/);const ai=await get("/llms.txt");assert.equal(ai.status,200);assert.match(await ai.text(),/Kitchen cabinets/);
 const bad=await get("/api/submit.php",{method:"POST",headers:{Host:host,Origin:"http://"+host,"Content-Type":"application/x-www-form-urlencoded"},body:"consent=no"});
 assert.equal(bad.status,422);console.log("HTTP route, protection and form validation tests passed.");
})().catch(e=>{console.error(e);process.exit(1)});
