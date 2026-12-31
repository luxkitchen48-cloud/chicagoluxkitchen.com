const assert=require('node:assert/strict'),http=require('node:http');
const csrf='synthetic-cms-qa-csrf-only',cookie='CLK_ADMIN=cmsqasyntheticsession1234567890',slug='cms-qa-private-guide';
function request(path,fields,authenticated=true){
 return new Promise((resolve,reject)=>{
  const body=fields===undefined?undefined:new URLSearchParams(fields).toString();
  const headers={Host:'chicagoluxekitchensandbaths.com',...(authenticated?{Cookie:cookie}:{})};
  if(body){headers['Content-Type']='application/x-www-form-urlencoded';headers['Content-Length']=Buffer.byteLength(body);}
  const req=http.request('http://127.0.0.1'+path,{method:body?'POST':'GET',headers},res=>{
   const chunks=[];res.on('data',c=>chunks.push(c));res.on('end',()=>resolve({code:res.statusCode,headers:res.headers,html:Buffer.concat(chunks).toString('utf8')}));
  });req.on('error',reject);req.end(body);
 });
}
const admin='/admin/guides.php',recovery='/admin/recovery.php',guide='/guides/'+slug;
const fields={slug,title:'Synthetic planning guide',description:'Isolated tests only',body:'Plain text <script>alert(1)</script>'};
const version=html=>{const m=html.match(/name="version" value="([a-f0-9]{64})"/);assert.ok(m,'Missing fresh version token');return m[1]};
(async()=>{
 const anon=await request(admin,undefined,false);assert.equal(anon.code,302);
 const forbidden=await request(admin,{...fields,action:'create',version:'',csrf:'wrong'});assert.equal(forbidden.code,403);
 let response=await request(admin,{...fields,action:'create',version:'',csrf});
 assert.equal(response.code,200);assert.match(response.html,/Guide saved/);
 let v=version(response.html);assert.doesNotMatch((await request("/sitemap.xml",undefined,false)).html,new RegExp("/guides/"+slug));
 assert.equal((await request(guide,undefined,false)).code,404);
 response=await request(admin,{...fields,action:'publish',version:v,csrf});
 assert.match(response.html,/Confirm this change/);assert.equal((await request(guide,undefined,false)).code,404);
 response=await request(admin,{...fields,action:'publish',version:v,csrf,confirm:'yes'});
 assert.match(response.html,/Guide saved/);const publishedVersion=version(response.html);
 let publicGuide=await request(guide,undefined,false);
 assert.equal(publicGuide.code,200);assert.match(publicGuide.html,/&lt;script&gt;alert\(1\)&lt;\/script&gt;/);assert.doesNotMatch(publicGuide.html,/<script>\s*alert\(1\)\s*<\/script>/i);
 assert.match((await request('/guides',undefined,false)).html,/Synthetic planning guide/);assert.match((await request("/sitemap.xml",undefined,false)).html,new RegExp("/guides/"+slug));
 response=await request(admin,{slug,action:'archive',version:v,csrf,confirm:'yes'});assert.match(response.html,/changed or no longer exists/);
 response=await request(admin,{slug,action:'archive',version:publishedVersion,csrf,confirm:'yes'});assert.match(response.html,/Guide saved/);
 assert.equal((await request(guide,undefined,false)).code,404);assert.doesNotMatch((await request("/sitemap.xml",undefined,false)).html,new RegExp("/guides/"+slug));
 response=await request(admin,{slug,action:'restore',version:version(response.html),csrf,confirm:'yes'});assert.match(response.html,/Guide saved/);assert.equal((await request(guide,undefined,false)).code,404);
 const blogBefore=await request('/blog',undefined,false);assert.match(blogBefore.html,/cms-qa-recovery-marker/);
 response=await request(recovery+'?page=blog.html');const backup=response.html.match(/value="(blog\.html\.[0-9]{8}-[0-9]{6}\.[a-f0-9]{12}\.bak)"/);
 assert.ok(backup,'Missing isolated backup');v=version(response.html);
 response=await request(recovery,{page:'blog.html',backup:backup[1],version:v,csrf:'wrong',confirm:'yes'});assert.equal(response.code,403);
 response=await request(recovery,{page:'blog.html',backup:backup[1],version:v,csrf,confirm:'yes'});
 assert.match(response.html,/Page restored/);assert.doesNotMatch((await request('/blog',undefined,false)).html,/cms-qa-recovery-marker/);
 console.log('Authenticated guide lifecycle, CSRF, public visibility, escaped content and HTML backup restore passed.');
})().catch(e=>{console.error(e);process.exit(1)});
