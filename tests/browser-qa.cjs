const {chromium}=require("playwright"),assert=require("node:assert/strict"),fs=require("node:fs");
fs.mkdirSync("tests/screenshots",{recursive:true});
const base="http://127.0.0.1";

const approvedHomepageDestinations=["/","/about","/bathroom-remodeling","/blog","/cabinet-styles-finishes","/contact","/contact#project-enquiry","/custom-kitchen-cabinets","/faq","/kitchen-cabinets","/kitchen-cabinets#semi-custom-cabinets","/kitchen-cabinets#stock-cabinets","/kitchen-countertops","/kitchen-remodeling","/our-process","/privacy","/projects","/service-areas","/services"];
const approvedHomepageImages=["/images/inspiration/homepage-chicago-remodeling-hero.webp","/images/inspiration/tailored-wood-kitchen-layout.webp","/images/inspiration/light-quartz-kitchen-countertop.webp","/images/inspiration/white-contemporary-island-kitchen.webp","/images/inspiration/bathroom-oak-vanity-shower.webp","/images/inspiration/stock-white-galley-cabinets.webp","/images/inspiration/custom-cabinets-pantry-hero.webp"];
async function qaApprovedHomepage(page,width){
 const main=page.locator("main.homepage-main");
 assert.equal(await main.count(),1,"homepage main");
 assert.equal(await page.locator("h1").count(),1);
 assert.equal(await main.locator("h1").innerText(),"Kitchen & Bathroom Remodeling in Chicago and Nearby Suburbs");
 assert.equal(await page.title(),"Kitchen & Bathroom Remodeling in Chicago | Chicago Luxe Kitchens and Baths");
 assert.equal(await page.locator('meta[name="description"]').count(),1);
 assert.equal(await page.locator('meta[name="description"]').getAttribute("content"),"Kitchen cabinets, countertops, complete kitchen and bathroom remodeling in Chicago and nearby suburbs. Based in Glendale Heights. Free estimates.");
 assert.equal(await page.locator('link[rel="canonical"]').getAttribute("href"),"https://chicagoluxekitchensandbaths.com/");
 assert.equal(await page.locator('meta[name="robots"]').getAttribute("content"),"index, follow, max-image-preview:large");
 assert.equal(await page.locator('meta[property="og:image"]').getAttribute("content"),"https://chicagoluxekitchensandbaths.com"+approvedHomepageImages[0]);
 assert.equal(await main.locator(".hero-photo figcaption").innerText(),"Design inspiration • Illustrative concept, not a completed customer project.");
 const cards=main.locator(".service-card");
 assert.equal(await cards.count(),4);
 assert.deepEqual(await cards.locator("h3").allTextContents(),["Kitchen Cabinets","Kitchen Countertops","Complete Kitchen Remodeling","Complete Bathroom Remodeling"]);
 assert.deepEqual(await cards.locator("a").evaluateAll(xs=>xs.map(x=>x.getAttribute("href"))),["/kitchen-cabinets","/kitchen-countertops","/kitchen-remodeling","/bathroom-remodeling"]);
 const boxes=await cards.evaluateAll(xs=>xs.map(x=>{const r=x.getBoundingClientRect();return {w:r.width,h:r.height}}));
 assert.ok(boxes.every(x=>Math.abs(x.w-boxes[0].w)<2&&Math.abs(x.h-boxes[0].h)<2),width+" four equal cards "+JSON.stringify(boxes));
 assert.equal(await main.locator(".hero-copy .btn-primary").getAttribute("href"),"/contact#project-enquiry");
 assert.equal(await main.locator(".hero-copy .btn-outline").getAttribute("href"),"/services");
 assert.equal(await main.locator(".final .btn-primary").getAttribute("href"),"/contact#project-enquiry");
 assert.equal(await main.locator(".final .btn-outline").getAttribute("href"),"tel:+13316002536");
 assert.equal(await page.locator(".luxe-mobile-actions").isVisible(),width<768,"mobile quick contact visibility");
 assert.equal(await page.locator(".luxe-mobile-actions a").last().getAttribute("href"),"/contact#project-enquiry");
 assert.deepEqual(await page.locator("a[href^='/']").evaluateAll(xs=>[...new Set(xs.map(x=>x.getAttribute("href")))].sort()),approvedHomepageDestinations);
 const graph=JSON.parse(await page.locator('script[type="application/ld+json"]').textContent())["@graph"];
 assert.ok(graph.some(x=>x["@id"]==="https://chicagoluxekitchensandbaths.com/#business"&&x.name==="Chicago Luxe Kitchens and Baths"&&x.telephone==="+1-331-600-2536"));
 const faqs=graph.find(x=>x["@type"]==="FAQPage").mainEntity.map(q=>({name:q.name,answer:q.acceptedAnswer.text}));
 assert.deepEqual(faqs,await main.locator("details.question").evaluateAll(xs=>xs.map(d=>({name:d.querySelector("summary").textContent.trim(),answer:d.querySelector("p").textContent.trim()}))));
 assert.equal(faqs.length,5);
 const images=main.locator("img");
 assert.deepEqual(await images.evaluateAll(xs=>xs.map(x=>x.getAttribute("src"))),approvedHomepageImages);
 const hero=images.first();
 assert.equal(await hero.getAttribute("fetchpriority"),"high");
 assert.notEqual(await hero.getAttribute("loading"),"lazy");
 assert.ok(fs.statSync("."+approvedHomepageImages[0]).size<=200*1024,"optimized approved hero size");
 let imageBytes=0;
 for(let i=0;i<approvedHomepageImages.length;i++){
  const item=images.nth(i);imageBytes+=fs.statSync("."+approvedHomepageImages[i]).size;
  if(i>0)assert.equal(await item.getAttribute("loading"),"lazy","lazy below-fold content image");
  await item.scrollIntoViewIfNeeded();await item.evaluate(x=>x.decode());
  assert.ok(await item.evaluate(x=>x.complete&&x.naturalWidth===Number(x.getAttribute("width"))&&x.naturalHeight===Number(x.getAttribute("height"))&&x.alt.trim().length>0),"loaded image dimensions, alt "+approvedHomepageImages[i]);
 }
 assert.ok(imageBytes<700*1024,"homepage content images under 700 KiB");
 if(width===360){
  for(const destination of approvedHomepageDestinations){
   const [path,fragment]=destination.split("#");
   const res=await page.request.get(base+path,{maxRedirects:0});assert.equal(res.status(),200,"homepage destination "+destination);
   if(fragment)assert.ok((await res.text()).includes('id="'+fragment+'"'),"home destination anchor "+destination);
  }
  const xml=await (await page.request.get(base+"/sitemap.xml")).text();
  const entry=[...xml.matchAll(/<url>[\s\S]*?<\/url>/g)].map(x=>x[0]).find(x=>x.includes("<loc>https://chicagoluxekitchensandbaths.com/</loc>"));
  assert.deepEqual([...entry.matchAll(/<image:loc>(.*?)<\/image:loc>/g)].map(x=>new URL(x[1]).pathname),approvedHomepageImages,"homepage sitemap image inventory");
 }
 // Exercise native FAQ keyboard control and return to the exact initial state.
 const question=main.locator("details.question").nth(1);
 const summary=question.locator("summary");
 assert.equal(await question.evaluate(x=>x.open),false);
 await summary.focus();await summary.press("Enter");
 assert.equal(await question.evaluate(x=>x.open),true,"FAQ keyboard expands");
 await summary.press("Enter");assert.equal(await question.evaluate(x=>x.open),false,"FAQ keyboard collapses");
 await summary.evaluate(x=>x.blur());
 await page.evaluate(()=>window.scrollTo(0,0));await page.waitForTimeout(120);
 assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1),true,"homepage width after lazy assets");
 if([390,1440].includes(width))await page.screenshot({path:"tests/screenshots/homepage-full-"+width+".png",fullPage:true});
 console.log("APPROVED HOME",width,"cards:",boxes,"content image bytes:",imageBytes,"18 external-to-home canonical links + Home verified");
}

const approvedServicesImages=["/images/inspiration/tailored-wood-kitchen-layout.webp","/images/inspiration/light-quartz-kitchen-countertop.webp","/images/inspiration/white-contemporary-island-kitchen.webp","/images/inspiration/bathroom-oak-vanity-shower.webp"];
const approvedServicesNames=["Kitchen Cabinets","Kitchen Countertops","Complete Kitchen Remodeling","Complete Bathroom Remodeling"];
const approvedServiceValues=["Kitchen Cabinets","Kitchen Countertops","Complete Kitchen Redesign","Complete Bathroom Redesign"];
const approvedServicePaths=["/kitchen-cabinets","/kitchen-countertops","/kitchen-remodeling","/bathroom-remodeling"];
const approvedServiceAnchors=["cabinets","countertops","kitchen-redesign","bathroom-redesign"];
async function qaApprovedServices(page,width){
 const main=page.locator("main.services-main");
 assert.equal(await main.count(),1);
 assert.equal(await page.locator("h1").count(),1);
 assert.equal(await main.locator("h1").innerText(),"Kitchen & Bathroom Remodeling Services in Chicago and Nearby Suburbs");
 assert.equal(await page.title(),"Kitchen & Bathroom Services in Chicago | Chicago Luxe Kitchens and Baths");
 assert.equal(await page.locator('meta[name="description"]').getAttribute("content"),"Compare kitchen cabinets, countertops, complete kitchen and bathroom remodeling in Chicago and nearby suburbs. Based in Glendale Heights. Free estimates.");
 assert.equal(await page.locator('link[rel="canonical"]').getAttribute("href"),"https://chicagoluxekitchensandbaths.com/services");
 assert.equal(await page.locator('meta[name="robots"]').getAttribute("content"),"index, follow, max-image-preview:large");
 assert.ok((await main.locator(".intro-copy .lead").innerText()).includes("all of Chicago and surrounding suburbs within about a one-hour drive of Chicago"));
 assert.equal(await main.locator(".image-note").innerText(),"Images are design inspiration and do not depict completed customer projects.");
 const cards=main.locator(".service-card");
 assert.equal(await cards.count(),4);
 assert.deepEqual(await cards.locator("h3").allTextContents(),approvedServicesNames);
 assert.deepEqual(await cards.evaluateAll(xs=>xs.map(x=>x.id)),approvedServiceAnchors);
 assert.deepEqual(await cards.locator("a.btn-outline").evaluateAll(xs=>xs.map(x=>x.getAttribute("href"))),approvedServicePaths);
 assert.deepEqual(await cards.locator("a.btn-primary").evaluateAll(xs=>xs.map(x=>x.getAttribute("href"))),approvedServiceValues.map(x=>"/contact?service="+encodeURIComponent(x)+"#project-enquiry"));
 const boxes=await cards.evaluateAll(xs=>xs.map(x=>{const r=x.getBoundingClientRect();return {w:r.width,h:r.height}}));
 assert.ok(boxes.every(x=>Math.abs(x.w-boxes[0].w)<2&&Math.abs(x.h-boxes[0].h)<2),width+" four equal cards "+JSON.stringify(boxes));
 assert.equal(await main.locator(".intro-panel .btn-primary").getAttribute("href"),"/contact#project-enquiry");
 assert.equal(await main.locator(".intro-panel .btn-outline").getAttribute("href"),"#service-options");
 assert.equal(await main.locator(".final .btn-primary").getAttribute("href"),"/contact#project-enquiry");
 assert.equal(await main.locator(".final .btn-outline").getAttribute("href"),"tel:+13316002536");
 assert.equal(await page.locator(".luxe-mobile-actions").isVisible(),width<768,"mobile quick contact visibility");
 assert.equal(await page.locator(".luxe-mobile-actions a").last().getAttribute("href"),"/contact#project-enquiry");
 const graph=JSON.parse(await page.locator('script[type="application/ld+json"]').textContent())["@graph"];
 assert.ok(graph.some(x=>x["@id"]==="https://chicagoluxekitchensandbaths.com/#business"&&x.name==="Chicago Luxe Kitchens and Baths"&&x.telephone==="+1-331-600-2536"));
 const faqs=graph.find(x=>x["@type"]==="FAQPage").mainEntity.map(q=>({name:q.name,answer:q.acceptedAnswer.text}));
 assert.deepEqual(faqs,await main.locator("details.question").evaluateAll(xs=>xs.map(d=>({name:d.querySelector("summary").textContent.trim(),answer:d.querySelector("p").textContent.trim()}))));
 assert.equal(faqs.length,5);assert.ok(faqs[4].answer.includes("all of Chicago and surrounding suburbs within about a one-hour drive of Chicago"));
 const images=main.locator("img");
 assert.deepEqual(await images.evaluateAll(xs=>xs.map(x=>x.getAttribute("src"))),approvedServicesImages);
 let imageBytes=0;
 for(let i=0;i<approvedServicesImages.length;i++){
  const item=images.nth(i);imageBytes+=fs.statSync("."+approvedServicesImages[i]).size;
  assert.equal(await item.getAttribute("loading"),"lazy");
  await item.scrollIntoViewIfNeeded();await item.evaluate(x=>x.decode());
  assert.ok(await item.evaluate(x=>x.complete&&x.naturalWidth===Number(x.getAttribute("width"))&&x.naturalHeight===Number(x.getAttribute("height"))&&x.alt.trim().length>0),"loaded image dimensions, alt "+approvedServicesImages[i]);
 }
 assert.ok(imageBytes<300*1024,"four services images under 300 KiB");
 const links=await page.locator('a[href^="/"],a[href^="#"]').evaluateAll(xs=>[...new Set(xs.map(x=>x.getAttribute("href")))]);
 if(width===360){
  for(const destination of links){
   const [path,fragment]=destination.split("#");
   if(!path){assert.equal(await page.locator('[id="'+fragment+'"]').count(),1,"local anchor "+fragment);continue}
   const res=await page.request.get(base+path,{maxRedirects:0});assert.equal(res.status(),200,"services destination "+destination);
   if(fragment)assert.ok((await res.text()).includes('id="'+fragment+'"'),"destination anchor "+destination);
  }
  const xml=await (await page.request.get(base+"/sitemap.xml")).text();
  const entry=[...xml.matchAll(/<url>[\s\S]*?<\/url>/g)].map(x=>x[0]).find(x=>x.includes("<loc>https://chicagoluxekitchensandbaths.com/services</loc>"));
  assert.deepEqual([...entry.matchAll(/<image:loc>(.*?)<\/image:loc>/g)].map(x=>new URL(x[1]).pathname),approvedServicesImages,"services-only sitemap images");
 }
 const question=main.locator("details.question").nth(1),summary=question.locator("summary");
 assert.equal(await question.evaluate(x=>x.open),false);
 await summary.focus();await summary.press("Enter");
 assert.equal(await question.evaluate(x=>x.open),true,"FAQ keyboard expands");
 await summary.press("Enter");assert.equal(await question.evaluate(x=>x.open),false,"FAQ keyboard collapses");await summary.evaluate(x=>x.blur());
 await page.evaluate(()=>window.scrollTo(0,0));await page.waitForTimeout(120);
 assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1),"services width after lazy assets");
 if([390,1440].includes(width))await page.screenshot({path:"tests/screenshots/services-full-"+width+".png",fullPage:true});
 await page.screenshot({path:"tests/screenshots/"+width+"-services.png"});
 for(let i=0;i<4;i++){
  await main.locator(".service-card").nth(i).locator(".btn-primary").click();
  await page.waitForURL("**/contact?service="+encodeURIComponent(approvedServiceValues[i])+"#project-enquiry");
  assert.deepEqual(await page.locator('input[name="needs[]"]:checked').evaluateAll(xs=>xs.map(x=>x.value)),[approvedServiceValues[i]],"services clicked estimate preselection");
  await page.goto(base+"/services",{waitUntil:"load"});
 }
 if(width<1024){
  const button=page.locator("#mobile-menu-toggle");await button.focus();await button.press("Enter");
  assert.equal(await button.getAttribute("aria-expanded"),"true");
  assert.ok(await page.locator("#mobile-nav").isVisible());
  if(width===390)await page.screenshot({path:"tests/screenshots/390-services-open-menu.png"});
  await button.press("Space");assert.equal(await button.getAttribute("aria-expanded"),"false");
 }
 console.log("APPROVED SERVICES",width,"cards:",boxes,"content image bytes:",imageBytes,"four estimate link clicks passed");
}

const approvedCabinetImages=["/images/cabinet_solutions/image_1.webp","/images/inspiration/stock-white-galley-cabinets.webp","/images/inspiration/semi-custom-olive-pantry.webp","/images/inspiration/tailored-natural-wood-island.webp","/images/inspiration/white-and-olive-peninsula.webp","/images/inspiration/natural-oak-u-shaped-kitchen.webp","/images/cabinet_solutions/image_5.webp","/images/cabinet_solutions/image_6.webp","/images/cabinet_solutions/image_7.webp","/images/cabinet_solutions/image_8.webp","/images/cabinet_solutions/image_9.webp","/images/cabinet_solutions/image_10.webp","/images/cabinet_solutions/image_11.webp","/images/cabinet_solutions/image_12.webp"];
const cabinetEstimate="/contact?service=Kitchen%20Cabinets#project-enquiry";
async function qaApprovedCabinets(page,width){
 const main=page.locator("main.cabinet-main");
 assert.equal(await main.count(),1);
 assert.equal(await page.locator("h1").count(),1);
 assert.equal(await main.locator("h1").innerText(),"Kitchen Cabinets in Chicago and Nearby Suburbs");
 assert.equal(await page.title(),"Kitchen Cabinets in Chicago | Chicago Luxe Kitchens and Baths");
 assert.equal(await page.locator('meta[name="description"]').getAttribute("content"),"Compare stock, semi-custom and custom kitchen cabinets, styles and storage for Chicago-area homes. Free estimates with project ZIP and dimensions.");
 assert.equal(await page.locator('link[rel="canonical"]').getAttribute("href"),"https://chicagoluxekitchensandbaths.com/kitchen-cabinets");
 assert.equal(await page.locator('meta[name="robots"]').getAttribute("content"),"index, follow, max-image-preview:large");
 assert.equal(await page.locator('meta[property="og:image"]').getAttribute("content"),"https://chicagoluxekitchensandbaths.com"+approvedCabinetImages[0]);
 assert.ok((await main.locator(".intro-copy .sub").innerText()).includes("all of Chicago and surrounding suburbs within about a one-hour drive of Chicago"));
 assert.equal(await main.locator(".hero-photo figcaption").innerText(),"Design inspiration • Illustrative concept, not a completed customer project.");
 for(const id of ["top","cabinet-options","stock-cabinets","semi-custom-cabinets","custom-cabinets","comparison-table","solutions-faq"])assert.equal(await page.locator("#"+id).count(),1,"cabinet anchor "+id);
 const cards=main.locator(".options-grid .service-card");
 assert.equal(await cards.count(),3);
 assert.deepEqual(await cards.locator("h3").allTextContents(),["Stock Cabinets","Semi-Custom Cabinets","Custom Cabinets"]);
 const boxes=await cards.evaluateAll(xs=>xs.map(x=>{const r=x.getBoundingClientRect();return {w:r.width,h:r.height}}));
 assert.ok(boxes.every(x=>Math.abs(x.w-boxes[0].w)<2),width+" options equal widths");
 if(width>=768)assert.ok(boxes.every(x=>Math.abs(x.h-boxes[0].h)<2),width+" options equal desktop row heights");
 assert.deepEqual(await cards.locator("a").evaluateAll(xs=>xs.map(x=>x.getAttribute("href"))),["#comparison-table","#comparison-table","/custom-kitchen-cabinets"]);
 const table=main.locator(".compare-scroll");
 assert.equal(await table.locator("table tbody tr").count(),4);
 await table.scrollIntoViewIfNeeded();await table.focus();
 assert.ok(await table.evaluate(x=>document.activeElement===x),"comparison keyboard focus");
 if(width<768){
  assert.ok(await table.evaluate(x=>x.scrollWidth>x.clientWidth),"comparison scrolls locally on mobile");
  await table.press("ArrowRight");await page.waitForTimeout(180);
  assert.ok(await table.evaluate(x=>x.scrollLeft>0),"keyboard comparison scroll");
  await table.evaluate(x=>{x.scrollLeft=0;x.blur()});
 }
 assert.equal(await main.locator(".hero-grid .btn-primary").getAttribute("href"),cabinetEstimate);
 assert.equal(await main.locator(".hero-grid .btn-outline").getAttribute("href"),"#cabinet-options");
 assert.equal(await main.locator(".final .btn-primary").getAttribute("href"),cabinetEstimate);
 assert.equal(await main.locator(".final .btn-outline").getAttribute("href"),"tel:+13316002536");
 assert.equal(await page.locator(".luxe-mobile-actions").isVisible(),width<768,"mobile quick contact visibility");
 assert.equal(await page.locator(".luxe-mobile-actions a").last().getAttribute("href"),"/contact#project-enquiry");
 const graph=JSON.parse(await page.locator('script[type="application/ld+json"]').textContent())["@graph"];
 assert.ok(graph.some(x=>x["@id"]==="https://chicagoluxekitchensandbaths.com/#business"&&x.name==="Chicago Luxe Kitchens and Baths"&&x.telephone==="+1-331-600-2536"));
 assert.ok(graph.some(x=>x["@type"]==="Service"&&x.name==="Kitchen Cabinets"&&x.url==="https://chicagoluxekitchensandbaths.com/kitchen-cabinets"));
 const faqs=graph.find(x=>x["@type"]==="FAQPage").mainEntity.map(q=>({name:q.name,answer:q.acceptedAnswer.text}));
 assert.deepEqual(faqs,await main.locator("details.question").evaluateAll(xs=>xs.map(d=>({name:d.querySelector("summary").textContent.trim(),answer:d.querySelector("p").textContent.trim()}))));
 assert.equal(faqs.length,8);assert.ok(faqs[7].answer.includes("all of Chicago and surrounding suburbs within about a one-hour drive of Chicago"));
 const images=main.locator("img");
 assert.deepEqual(await images.evaluateAll(xs=>xs.map(x=>x.getAttribute("src"))),approvedCabinetImages);
 assert.equal(await images.first().getAttribute("fetchpriority"),"high");
 assert.notEqual(await images.first().getAttribute("loading"),"lazy");
 let imageBytes=0;
 for(let i=0;i<approvedCabinetImages.length;i++){
  const item=images.nth(i);imageBytes+=fs.statSync("."+approvedCabinetImages[i]).size;
  if(i>0)assert.equal(await item.getAttribute("loading"),"lazy");
  await item.scrollIntoViewIfNeeded();await item.evaluate(x=>x.decode());
  assert.ok(await item.evaluate(x=>x.complete&&x.naturalWidth===Number(x.getAttribute("width"))&&x.naturalHeight===Number(x.getAttribute("height"))&&x.alt.trim().length>0),"loaded image dimensions alt "+approvedCabinetImages[i]);
 }
 assert.ok(imageBytes<850*1024,"optimized cabinet content photos under 850 KiB");
 if(width===360){
  const links=await page.locator('a[href^="/"],a[href^="#"]').evaluateAll(xs=>[...new Set(xs.map(x=>x.getAttribute("href")))]);
  for(const destination of links){
   const [path,fragment]=destination.split("#");
   if(!path){assert.equal(await page.locator('[id="'+fragment+'"]').count(),1,"local anchor "+fragment);continue}
   const res=await page.request.get(base+path,{maxRedirects:0});assert.equal(res.status(),200,"cabinet destination "+destination);
   if(fragment)assert.ok((await res.text()).includes('id="'+fragment+'"'),"destination anchor "+destination);
  }
  const xml=await (await page.request.get(base+"/sitemap.xml")).text();
  const entry=[...xml.matchAll(/<url>[\s\S]*?<\/url>/g)].map(x=>x[0]).find(x=>x.includes("<loc>https://chicagoluxekitchensandbaths.com/kitchen-cabinets</loc>"));
  assert.deepEqual([...entry.matchAll(/<image:loc>(.*?)<\/image:loc>/g)].map(x=>new URL(x[1]).pathname),approvedCabinetImages,"cabinet sitemap images");
 }
 const question=main.locator("details.question").nth(1),summary=question.locator("summary");
 assert.equal(await question.evaluate(x=>x.open),false);
 await summary.focus();await summary.press("Enter");
 assert.equal(await question.evaluate(x=>x.open),true,"FAQ keyboard expands");
 await summary.press("Enter");assert.equal(await question.evaluate(x=>x.open),false,"FAQ keyboard collapses");await summary.evaluate(x=>x.blur());
 await page.evaluate(()=>window.scrollTo(0,0));await page.waitForTimeout(120);
 assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1),"cabinet width after lazy assets");
 if([390,1440].includes(width))await page.screenshot({path:"tests/screenshots/cabinets-full-"+width+".png",fullPage:true});
 await page.screenshot({path:"tests/screenshots/"+width+"-cabinets.png"});
 const estimates=main.locator('a[href="'+cabinetEstimate+'"]');
 assert.equal(await estimates.count(),3);
 for(let i=0;i<3;i++){
  await estimates.nth(i).click();
  await page.waitForURL("**"+cabinetEstimate);
  assert.deepEqual(await page.locator('input[name="needs[]"]:checked').evaluateAll(xs=>xs.map(x=>x.value)),["Kitchen Cabinets"],"cabinet estimate preselection");
  await page.goto(base+"/kitchen-cabinets",{waitUntil:"load"});
 }
 if(width<1024){
  const button=page.locator("#mobile-menu-toggle");await button.focus();await button.press("Enter");
  assert.equal(await button.getAttribute("aria-expanded"),"true");assert.ok(await page.locator("#mobile-nav").isVisible());
  if(width===390)await page.screenshot({path:"tests/screenshots/390-cabinets-open-menu.png"});
  await button.press("Space");assert.equal(await button.getAttribute("aria-expanded"),"false");
 }
 console.log("APPROVED CABINETS",width,"option cards:",boxes,"content image bytes:",imageBytes,"three estimate link clicks passed");
}


// Check the actual page content (not only filenames in sitemap) for cross-service photo duplication.
// Branding lives outside <main> and is intentionally excluded. Re-evaluated whenever another service page changes.
async function qaServicePhotoUniqueness(page){
 const seenPath=new Map(),seenHash=new Map(),crypto=require("node:crypto");
 for(const path of ["/kitchen-cabinets","/kitchen-countertops","/kitchen-remodeling","/bathroom-remodeling"]){
  const response=await page.request.get(base+path,{maxRedirects:0});assert.equal(response.status(),200);
  const photos=await page.evaluate(html=>{const doc=new DOMParser().parseFromString(html,"text/html");return [...doc.querySelectorAll("main img")].map(x=>x.getAttribute("src"))},await response.text());
  for(const src of photos){
   const p=new URL(src,base+"/").pathname;
   if(p.startsWith("/images/brand/"))continue;
   const hash=crypto.createHash("sha256").update(fs.readFileSync("."+p)).digest("hex");
   assert.ok(!seenPath.has(p),"duplicate service photo path "+p+" on "+path+" and "+seenPath.get(p));
   assert.ok(!seenHash.has(hash),"duplicate service photo bytes "+p+" on "+path+" and "+seenHash.get(hash));
   seenPath.set(p,path);seenHash.set(hash,path+" "+p);
  }
 }
 console.log("FOUR-SERVICE UNIQUE PHOTO SHA-256",seenPath.size,"unique public content image paths and byte hashes");
}
const approvedCountertopImages=["/images/inspiration/light-quartz-kitchen-countertop.webp","/images/inspiration/maple-quartz-counter-detail.webp","/images/inspiration/maple-granite-counter-edge.webp","/images/inspiration/pale-marble-counter-window.webp","/images/inspiration/white-shaker-granite.webp","/images/inspiration/olive-white-quartz-island.webp","/images/inspiration/walnut-granite-island-detail.webp","/images/inspiration/maple-kitchen-sink-area.webp"];
const approvedCountertopHashes=["1be2d498aca3a164a060f461a52a361798e04d3aad5030589a254ab54b609424","2ef4906e18c8ec50b12a3b890d6bc4583425dbc87af907efde520cf41bd19c35","f7573352f94ca79ba3623277fd9bf41ef0b2ae438298ce4d4036dc3bd6682f76","002324869409948edcdb42e49c753b73211258e59749635ce168b7c7a6877ead","281a05c3d38d0ae61930ad04d75acd237db3c388acb23a7b54d12d5db29a1c1f","506baaf46b06eadf3d77369cd10bb9de0da3c177ffc11729f2803311cbc611ff","96c06ea36640c32f99560bb79c90f21a7dcd5abbc979e481ae735130af082d8f","304e29827a0568bcc7adf5c2689bc4d60f48eb9bbe9979e653b41e2bf7ffda11"];
const countertopEstimate="/contact?service=Kitchen%20Countertops#project-enquiry";
async function qaApprovedCountertops(page,width){
 const main=page.locator("main.countertop-main");
 assert.equal(await main.count(),1);
 assert.equal(await page.locator("h1").count(),1);
 assert.equal(await main.locator("h1").innerText(),"Kitchen Countertops in Chicago and Nearby Suburbs");
 assert.equal(await page.title(),"Kitchen Countertops in Chicago | Chicago Luxe Kitchens and Baths");
 assert.equal(await page.locator('meta[name="description"]').getAttribute("content"),"Compare quartz, granite and marble countertop options, care, edges and project costs for Chicago-area kitchens. Request a free estimate.");
 assert.equal(await page.locator('link[rel="canonical"]').getAttribute("href"),"https://chicagoluxekitchensandbaths.com/kitchen-countertops");
 assert.equal(await page.locator('meta[name="robots"]').getAttribute("content"),"index, follow, max-image-preview:large");
 assert.equal(await page.locator('meta[property="og:image"]').getAttribute("content"),"https://chicagoluxekitchensandbaths.com"+approvedCountertopImages[0]);
 assert.equal(await page.locator('meta[name="twitter:image"]').getAttribute("content"),"https://chicagoluxekitchensandbaths.com"+approvedCountertopImages[0]);
 assert.equal(await page.locator('meta[name="twitter:card"]').getAttribute("content"),"summary_large_image");
 assert.ok((await main.locator(".intro-copy .sub").innerText()).includes("all of Chicago and surrounding suburbs within about a one-hour drive of Chicago"));
 assert.equal(await main.locator(".hero-photo figcaption").innerText(),"Design inspiration • Illustrative concept, not a completed customer project.");
 for(const id of ["top","surface-options","quartz","granite","marble","surface-comparison","countertops-faq"])assert.equal(await page.locator("#"+id).count(),1,"countertop anchor "+id);
 const cards=main.locator(".options-grid .service-card");
 assert.equal(await cards.count(),3);
 assert.deepEqual(await cards.locator("h3").allTextContents(),["Quartz Countertops","Granite Countertops","Marble Countertops"]);
 const boxes=await cards.evaluateAll(xs=>xs.map(x=>{const r=x.getBoundingClientRect();return {w:r.width,h:r.height}}));
 assert.ok(boxes.every(x=>Math.abs(x.w-boxes[0].w)<2),width+" options equal widths");
 if(width>=768)assert.ok(boxes.every(x=>Math.abs(x.h-boxes[0].h)<2),width+" options equal desktop row heights");
 assert.deepEqual(await cards.locator("a").evaluateAll(xs=>xs.map(x=>x.getAttribute("href"))),["#surface-comparison","#surface-comparison","#surface-comparison"]);
 const table=main.locator(".compare-scroll");
 assert.equal(await table.locator("table tbody tr").count(),4);
 await table.scrollIntoViewIfNeeded();await table.focus();
 assert.ok(await table.evaluate(x=>document.activeElement===x),"comparison keyboard focus");
 if(width<768){
  assert.ok(await table.evaluate(x=>x.scrollWidth>x.clientWidth),"comparison scrolls locally on mobile");
  await table.press("ArrowRight");await page.waitForTimeout(180);
  assert.ok(await table.evaluate(x=>x.scrollLeft>0),"keyboard comparison scroll");
  await table.evaluate(x=>{x.scrollLeft=0;x.blur()});
 }
 assert.equal(await main.locator(".hero-grid .btn-primary").getAttribute("href"),countertopEstimate);
 assert.equal(await main.locator(".hero-grid .btn-outline").getAttribute("href"),"#surface-options");
 if(width>=1280){const ctas=await main.locator(".hero-grid .actions .btn").evaluateAll(xs=>xs.map(x=>({top:x.getBoundingClientRect().top,right:x.getBoundingClientRect().right})));assert.ok(Math.abs(ctas[0].top-ctas[1].top)<1,"approved wide desktop CTA row");assert.ok(await main.locator(".hero-grid .actions").evaluate(x=>x.scrollWidth<=x.clientWidth+1),"desktop CTA row fits");}
 assert.equal(await main.locator(".final .btn-primary").getAttribute("href"),countertopEstimate);
 assert.equal(await main.locator(".final .btn-outline").getAttribute("href"),"tel:+13316002536");
 assert.equal(await page.locator(".luxe-mobile-actions").isVisible(),width<768,"mobile quick contact visibility");
 assert.equal(await page.locator(".luxe-mobile-actions a").last().getAttribute("href"),"/contact#project-enquiry");
 const graph=JSON.parse(await page.locator('script[type="application/ld+json"]').textContent())["@graph"];
 assert.ok(graph.some(x=>x["@id"]==="https://chicagoluxekitchensandbaths.com/#business"&&x.name==="Chicago Luxe Kitchens and Baths"&&x.telephone==="+1-331-600-2536"));
 assert.ok(graph.some(x=>x["@type"]==="Service"&&x.name==="Kitchen Countertops"&&x.url==="https://chicagoluxekitchensandbaths.com/kitchen-countertops"));
 const faqs=graph.find(x=>x["@type"]==="FAQPage").mainEntity.map(q=>({name:q.name,answer:q.acceptedAnswer.text}));
 assert.deepEqual(faqs,await main.locator("details.question").evaluateAll(xs=>xs.map(d=>({name:d.querySelector("summary").textContent.trim(),answer:d.querySelector("p").textContent.trim()}))));
 assert.equal(faqs.length,8);assert.ok(faqs[7].answer.includes("all of Chicago and surrounding suburbs within about a one-hour drive of Chicago"));
 const images=main.locator("img");
 assert.deepEqual(await images.evaluateAll(xs=>xs.map(x=>x.getAttribute("src"))),approvedCountertopImages);
 assert.equal(await images.first().getAttribute("fetchpriority"),"high");
 assert.notEqual(await images.first().getAttribute("loading"),"lazy");
 let imageBytes=0;const crypto=require("node:crypto");
 for(let i=0;i<approvedCountertopImages.length;i++){
  const item=images.nth(i);const bytes=fs.readFileSync("."+approvedCountertopImages[i]);imageBytes+=bytes.length;
  assert.equal(crypto.createHash("sha256").update(bytes).digest("hex"),approvedCountertopHashes[i],"approved countertop image bytes");
  if(i>0)assert.equal(await item.getAttribute("loading"),"lazy");
  await item.scrollIntoViewIfNeeded();await item.evaluate(x=>x.decode());
  assert.ok(await item.evaluate(x=>x.complete&&x.naturalWidth===Number(x.getAttribute("width"))&&x.naturalHeight===Number(x.getAttribute("height"))&&x.alt.trim().length>0),"loaded image dimensions alt "+approvedCountertopImages[i]);
 }
 assert.ok(imageBytes<950*1024,"optimized countertop content photos under 950 KiB");
 if(width===360){
  await qaServicePhotoUniqueness(page);
  const links=await page.locator('a[href^="/"],a[href^="#"]').evaluateAll(xs=>[...new Set(xs.map(x=>x.getAttribute("href")))]);
  for(const destination of links){
   const [path,fragment]=destination.split("#");
   if(!path){assert.equal(await page.locator('[id="'+fragment+'"]').count(),1,"local anchor "+fragment);continue}
   const res=await page.request.get(base+path,{maxRedirects:0});assert.equal(res.status(),200,"countertop destination "+destination);
   if(fragment)assert.ok((await res.text()).includes('id="'+fragment+'"'),"destination anchor "+destination);
  }
  const xml=await (await page.request.get(base+"/sitemap.xml")).text();
  const entry=[...xml.matchAll(/<url>[\s\S]*?<\/url>/g)].map(x=>x[0]).find(x=>x.includes("<loc>https://chicagoluxekitchensandbaths.com/kitchen-countertops</loc>"));
  assert.deepEqual([...entry.matchAll(/<image:loc>(.*?)<\/image:loc>/g)].map(x=>new URL(x[1]).pathname),approvedCountertopImages,"countertop sitemap images");
 }
 const question=main.locator("details.question").nth(1),summary=question.locator("summary");
 assert.equal(await question.evaluate(x=>x.open),false);
 await summary.focus();await summary.press("Enter");
 assert.equal(await question.evaluate(x=>x.open),true,"FAQ keyboard expands");
 await summary.press("Enter");assert.equal(await question.evaluate(x=>x.open),false,"FAQ keyboard collapses");await summary.evaluate(x=>x.blur());
 await page.evaluate(()=>window.scrollTo(0,0));await page.waitForTimeout(120);
 assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1),"countertop width after lazy assets");
 if([390,1440].includes(width))await page.screenshot({path:"tests/screenshots/countertops-full-"+width+".png",fullPage:true});
 await page.screenshot({path:"tests/screenshots/"+width+"-countertops.png"});
 const estimates=main.locator('a[href="'+countertopEstimate+'"]');
 assert.equal(await estimates.count(),3);
 for(let i=0;i<3;i++){
  await estimates.nth(i).click();
  await page.waitForURL("**"+countertopEstimate);
  assert.deepEqual(await page.locator('input[name="needs[]"]:checked').evaluateAll(xs=>xs.map(x=>x.value)),["Kitchen Countertops"],"countertop estimate preselection");
  await page.goto(base+"/kitchen-countertops",{waitUntil:"load"});
 }
 if(width<1024){
  const button=page.locator("#mobile-menu-toggle");await button.focus();await button.press("Enter");
  assert.equal(await button.getAttribute("aria-expanded"),"true");assert.ok(await page.locator("#mobile-nav").isVisible());
  if(width===390)await page.screenshot({path:"tests/screenshots/390-countertops-open-menu.png"});
  await button.press("Space");assert.equal(await button.getAttribute("aria-expanded"),"false");
 }
 console.log("APPROVED COUNTERTOPS",width,"option cards:",boxes,"content image bytes:",imageBytes,"three estimate link clicks passed");
}

const approvedRemodelImages=["/images/inspiration/warm-gray-and-walnut-kitchen.webp","/images/inspiration/warm-walnut-peninsula.webp","/images/inspiration/white-and-oak-two-tone-kitchen.webp","/images/inspiration/ivory-range-backsplash.webp","/images/inspiration/minimal-white-slab-kitchen.webp","/images/inspiration/white-contemporary-island-kitchen.webp","/images/inspiration/kitchen-plan-table-overhead.webp","/images/inspiration/natural-oak-walnut-material-samples.webp"];
const approvedRemodelHashes=["4a69ea08df0643f350650f586e51c0f939457156c32b95fec0e8198e70ed3195","91292a058ae2d6a874cb4af1d10a6c8944a9bfc12cf06fc0ce7ad307405817a7","6e9b3a6a24ef17301dc14c76870ef9b9879679fe2a0a3e0cf46f3a9a22ddb79e","0ac29b7b9dfe26db8fb7838534398a71cfb5e90dd35e9a3879db3b2e4d92e6df","04f2b07d89e33646e63c84725aed4022bd6f8005b9a39034d596aa768a57c59a","b0bd452da41180812f54ba9b633edf9a86699b1e1768ba33f214d55072c5fa1c","8c741c876ad1d84eb2a181d03a5b0ef50aa350ce0dff6b00c6cccef7ab206a1a","8356325e03c1536f8b8c867e88aa72db561cc9d2c0dac6631fdbf25b4ffc60b0"];
const remodelEstimate="/contact?service=Complete%20Kitchen%20Redesign#project-enquiry";
async function qaApprovedRemodel(page,width){
 const main=page.locator("main.remodel-main");
 assert.equal(await main.count(),1);
 assert.equal(await page.locator("h1").count(),1);
 assert.equal(await main.locator("h1").innerText(),"Complete Kitchen Remodeling in Chicago and Nearby Suburbs");
 assert.equal(await page.title(),"Kitchen Remodeling in Chicago | Chicago Luxe Kitchens and Baths");
 assert.equal(await page.locator('meta[name="description"]').getAttribute("content"),"Plan a complete kitchen remodel around layout, cabinetry, countertops, storage and practical finishes for Chicago-area homes. Request a free estimate.");
 assert.equal(await page.locator('link[rel="canonical"]').getAttribute("href"),"https://chicagoluxekitchensandbaths.com/kitchen-remodeling");
 assert.equal(await page.locator('meta[name="robots"]').getAttribute("content"),"index, follow, max-image-preview:large");
 assert.equal(await page.locator('meta[property="og:image"]').getAttribute("content"),"https://chicagoluxekitchensandbaths.com"+approvedRemodelImages[0]);
 assert.equal(await page.locator('meta[name="twitter:image"]').getAttribute("content"),"https://chicagoluxekitchensandbaths.com"+approvedRemodelImages[0]);
 assert.equal(await page.locator('meta[name="twitter:card"]').getAttribute("content"),"summary_large_image");
 assert.ok((await main.locator(".intro-copy .sub").innerText()).includes("all of Chicago and surrounding suburbs within about a one-hour drive of Chicago"));
 assert.equal(await main.locator(".hero-photo figcaption").innerText(),"Design inspiration • Illustrative concept, not a completed customer project.");
 for(const id of ["top","remodel-options","layout-storage","cabinets-countertops","surfaces-fixtures","scope-comparison","layout-examples","planning-scope","kitchen-remodeling-faq"])assert.equal(await page.locator("#"+id).count(),1,"remodel anchor "+id);
 const cards=main.locator(".options-grid .service-card");
 assert.equal(await cards.count(),3);
 assert.deepEqual(await cards.locator("h3").allTextContents(),["Layout & Storage","Cabinets & Countertops","Surfaces & Finishing Details"]);
 const boxes=await cards.evaluateAll(xs=>xs.map(x=>{const r=x.getBoundingClientRect();return {w:r.width,h:r.height}}));
 assert.ok(boxes.every(x=>Math.abs(x.w-boxes[0].w)<2),width+" options equal widths");
 if(width>=768)assert.ok(boxes.every(x=>Math.abs(x.h-boxes[0].h)<2),width+" options equal desktop row heights");
 assert.deepEqual(await cards.locator("a").evaluateAll(xs=>xs.map(x=>x.getAttribute("href"))),["#layout-examples","/kitchen-cabinets","#planning-scope"]);
 const comparison=main.locator("#scope-comparison .choice");
 assert.equal(await comparison.count(),2);
 assert.deepEqual(await comparison.locator("h3").allTextContents(),["Improve selected features.","Plan the whole room."]);
 assert.deepEqual(await comparison.locator("a").evaluateAll(xs=>xs.map(x=>x.getAttribute("href"))),["/kitchen-cabinets","/kitchen-countertops",remodelEstimate]);
 assert.equal(await main.locator(".hero-grid .btn-primary").getAttribute("href"),remodelEstimate);
 assert.equal(await main.locator(".hero-grid .btn-outline").getAttribute("href"),"#remodel-options");
 if(width>=1280){const ctas=await main.locator(".hero-grid .actions .btn").evaluateAll(xs=>xs.map(x=>({top:x.getBoundingClientRect().top,right:x.getBoundingClientRect().right})));assert.ok(Math.abs(ctas[0].top-ctas[1].top)<1,"approved wide desktop CTA row");assert.ok(await main.locator(".hero-grid .actions").evaluate(x=>x.scrollWidth<=x.clientWidth+1),"desktop CTA row fits");}
 assert.equal(await main.locator(".final .btn-primary").getAttribute("href"),remodelEstimate);
 assert.equal(await main.locator(".final .btn-outline").getAttribute("href"),"tel:+13316002536");
 assert.equal(await page.locator(".luxe-mobile-actions").isVisible(),width<768,"mobile quick contact visibility");
 assert.equal(await page.locator(".luxe-mobile-actions a").last().getAttribute("href"),"/contact#project-enquiry");
 const graph=JSON.parse(await page.locator('script[type="application/ld+json"]').textContent())["@graph"];
 assert.ok(graph.some(x=>x["@id"]==="https://chicagoluxekitchensandbaths.com/#business"&&x.name==="Chicago Luxe Kitchens and Baths"&&x.telephone==="+1-331-600-2536"));
 assert.ok(graph.some(x=>x["@type"]==="Service"&&x.name==="Complete Kitchen Redesign"&&x.url==="https://chicagoluxekitchensandbaths.com/kitchen-remodeling"));
 const faqs=graph.find(x=>x["@type"]==="FAQPage").mainEntity.map(q=>({name:q.name,answer:q.acceptedAnswer.text}));
 assert.deepEqual(faqs,await main.locator("details.question").evaluateAll(xs=>xs.map(d=>({name:d.querySelector("summary").textContent.trim(),answer:d.querySelector("p").textContent.trim()}))));
 assert.equal(faqs.length,8);assert.ok(faqs[7].answer.includes("all of Chicago and surrounding suburbs within about a one-hour drive of Chicago"));
 const images=main.locator("img");
 assert.deepEqual(await images.evaluateAll(xs=>xs.map(x=>x.getAttribute("src"))),approvedRemodelImages);
 assert.equal(await images.first().getAttribute("fetchpriority"),"high");
 assert.notEqual(await images.first().getAttribute("loading"),"lazy");
 let imageBytes=0;const crypto=require("node:crypto");
 for(let i=0;i<approvedRemodelImages.length;i++){
  const item=images.nth(i);const bytes=fs.readFileSync("."+approvedRemodelImages[i]);imageBytes+=bytes.length;
  assert.equal(crypto.createHash("sha256").update(bytes).digest("hex"),approvedRemodelHashes[i],"approved remodel image bytes");
  if(i>0)assert.equal(await item.getAttribute("loading"),"lazy");
  await item.scrollIntoViewIfNeeded();await item.evaluate(x=>x.decode());
  assert.ok(await item.evaluate(x=>x.complete&&x.naturalWidth===Number(x.getAttribute("width"))&&x.naturalHeight===Number(x.getAttribute("height"))&&x.alt.trim().length>0),"loaded image dimensions alt "+approvedRemodelImages[i]);
 }
 assert.ok(imageBytes<450*1024,"optimized remodel content photos under 450 KiB");
 if(width===360){
  const links=await page.locator('a[href^="/"],a[href^="#"]').evaluateAll(xs=>[...new Set(xs.map(x=>x.getAttribute("href")))]);
  for(const destination of links){
   const [path,fragment]=destination.split("#");
   if(!path){assert.equal(await page.locator('[id="'+fragment+'"]').count(),1,"local anchor "+fragment);continue}
   const res=await page.request.get(base+path,{maxRedirects:0});assert.equal(res.status(),200,"remodel destination "+destination);
   if(fragment)assert.ok((await res.text()).includes('id="'+fragment+'"'),"destination anchor "+destination);
  }
  const xml=await (await page.request.get(base+"/sitemap.xml")).text();
  const entry=[...xml.matchAll(/<url>[\s\S]*?<\/url>/g)].map(x=>x[0]).find(x=>x.includes("<loc>https://chicagoluxekitchensandbaths.com/kitchen-remodeling</loc>"));
  assert.deepEqual([...entry.matchAll(/<image:loc>(.*?)<\/image:loc>/g)].map(x=>new URL(x[1]).pathname),approvedRemodelImages,"remodel sitemap images");
 }
 const question=main.locator("details.question").nth(1),summary=question.locator("summary");
 assert.equal(await question.evaluate(x=>x.open),false);
 await summary.focus();await summary.press("Enter");
 assert.equal(await question.evaluate(x=>x.open),true,"FAQ keyboard expands");
 await summary.press("Enter");assert.equal(await question.evaluate(x=>x.open),false,"FAQ keyboard collapses");await summary.evaluate(x=>x.blur());
 await page.evaluate(()=>window.scrollTo(0,0));await page.waitForTimeout(120);
 assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1),"remodel width after lazy assets");
 if([390,1440].includes(width))await page.screenshot({path:"tests/screenshots/remodel-full-"+width+".png",fullPage:true});
 await page.screenshot({path:"tests/screenshots/"+width+"-remodel.png"});
 const estimates=main.locator('a[href="'+remodelEstimate+'"]');
 assert.equal(await estimates.count(),4);
 for(let i=0;i<4;i++){
  await estimates.nth(i).click();
  await page.waitForURL("**"+remodelEstimate);
  assert.deepEqual(await page.locator('input[name="needs[]"]:checked').evaluateAll(xs=>xs.map(x=>x.value)),["Complete Kitchen Redesign"],"remodel estimate preselection");
  await page.goto(base+"/kitchen-remodeling",{waitUntil:"load"});
 }
 if(width<1024){
  const button=page.locator("#mobile-menu-toggle");await button.focus();await button.press("Enter");
  assert.equal(await button.getAttribute("aria-expanded"),"true");assert.ok(await page.locator("#mobile-nav").isVisible());
  if(width===390)await page.screenshot({path:"tests/screenshots/390-remodel-open-menu.png"});
  await button.press("Space");assert.equal(await button.getAttribute("aria-expanded"),"false");
 }
 console.log("APPROVED KITCHEN REMODEL",width,"option cards:",boxes,"content image bytes:",imageBytes,"four estimate link clicks passed");
}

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
  if(path==="/")await qaApprovedHomepage(page,width);
  if(path==="/services")await qaApprovedServices(page,width);
  if(path==="/kitchen-cabinets")await qaApprovedCabinets(page,width);
  if(path==="/kitchen-countertops")await qaApprovedCountertops(page,width);
  if(path==="/kitchen-remodeling")await qaApprovedRemodel(page,width);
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
