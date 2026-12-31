const {chromium}=require("playwright"),fs=require("node:fs");
const base="http://127.0.0.1";
(async()=>{
const xml=await (await fetch(base+"/sitemap.xml")).text(),paths=[...xml.matchAll(/<loc>(.*?)<\/loc>/g)].map(x=>new URL(x[1]).pathname);
const browser=await chromium.launch({headless:true});let audit=[];
try{
for(const width of [390,1280]){
 const ctx=await browser.newContext({viewport:{width,height:900},isMobile:width<768,hasTouch:width<768,reducedMotion:"reduce"});
 const page=await ctx.newPage();
 for(const path of [...paths,"/privacy","/guides"]){
  await page.goto(base+path,{waitUntil:"load"});await page.addScriptTag({path:require.resolve("axe-core")});
  const result=await page.evaluate(async()=>window.axe.run(document,{runOnly:{type:"tag",values:["wcag2a","wcag2aa","wcag21a","wcag21aa","best-practice"]}}));
  const violations=result.violations.map(x=>({id:x.id,impact:x.impact,help:x.help,nodes:x.nodes.map(n=>({target:n.target,summary:n.failureSummary}))}));
  audit.push({width,path,violations});console.log("ACCESSIBILITY",width,path,JSON.stringify(violations.map(v=>({id:v.id,impact:v.impact,count:v.nodes.length}))));
 }
 await ctx.close();
}
}finally{await browser.close();fs.writeFileSync("tests/accessibility-report.json",JSON.stringify(audit,null,2));}
const severe=audit.flatMap(a=>a.violations.filter(v=>["critical","serious"].includes(v.impact)).map(v=>({path:a.path,width:a.width,id:v.id,targets:v.nodes.slice(0,5).map(n=>n.target)})));
if(severe.length){console.error("Serious/critical issues:",JSON.stringify(severe));process.exitCode=1;}else console.log("No serious or critical automated accessibility findings.");
})().catch(e=>{console.error(e);process.exit(1)});
