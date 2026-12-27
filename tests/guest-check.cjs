// Pass the JSON from tests/update-pages.php followed by the extracted plugin directory.
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const {chromium}=require('playwright');
const fixture=JSON.parse(fs.readFileSync(process.argv[2],'utf8'));
const dir=process.argv[3]||path.resolve(__dirname,'..');
const ver=fs.readFileSync(path.join(dir,'smartbeaver.php'),'utf8').match(/\* Version: (\d+\.\d+\.\d+)/)[1];
let origin;
const cases=['stale','missing','broken','login','keyboard','no-photo','good','external','double','single','blocked-enter'];
const makeRows=()=>cases.map((name,i)=>({...fixture.row,id:i+100,name,guest:{
 url:name==='external'?'https://other.invalid/post/':origin+'/'+name+'/',count:name==='double'?2:1}}));
const markup=(n=3)=>'<ul class="sb-folder-gallery sb-folder-lightbox">'+Array.from({length:n},(_,i)=>
 '<li><figure><a href="/p'+i+'.webp"><img alt="Test" width="70" data-full-width="1600" data-full-height="1000" src="/p'+i+'.webp"></a></figure></li>').join('')+'</ul>';
function html(which){
 const v=which==='stale'?'1.9.9':ver;
 return '<!doctype html><link rel="stylesheet" href="/folder-lightbox.'+ver+'.css"><body class="'+(which==='login'?'logged-in':'')+'">'+
 (which==='missing'?'Missing gallery':markup(which==='single'?1:3))+(which==='double'?markup(2):'')+
 '<script src="/folder-photoswipe.'+v+'.js"></script><script '+(which==='broken'?'type="pc-delayed-js" ':'')+'src="/folder-lightbox.'+v+'.js"></script>'+
 (which==='keyboard'?'<script>window.addEventListener("keydown",e=>e.stopImmediatePropagation(),true)</script>':'')+
 (which==='blocked-enter'?'<script>window.addEventListener("keydown",e=>{if(e.key==="Enter")e.preventDefault()},true)</script>':'')+'</body>';
}
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROME_BIN,headless:true});
 const server=require('node:http').createServer();
 try{
  const page=await browser.newPage({viewport:{width:360,height:720}});
  const errors=[],visits=[],leaks=[];
  page.setDefaultTimeout(4500);
  page.on('pageerror',e=>errors.push(e.message));
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
  origin='http://127.0.0.1:'+server.address().port;
  const rows=makeRows();
  await page.context().addCookies([{url:origin,name:'admin_test',value:'logged_in'}]);
  await page.route('https://other.invalid/**',r=>{leaks.push('external');return r.abort()});
  // Measure cookies at the server, not in an intercepted Playwright request.
  let adminCookie=false;
  server.on('request',async(req,res)=>{
   const url=new URL(req.url,origin),p=url.pathname;
   const reply=(body,type='text/html',status=200)=>{res.writeHead(status,{'Content-Type':type,'Cache-Control':'no-store'});res.end(body)};
   if(p==='/studio'){
    adminCookie=req.headers.cookie?.includes('admin_test');
    return reply('<!doctype html><meta charset="utf-8"><div id="smartbeaver-studio" lang="en">'+fixture.html+'</div><script>window.ajaxurl="/ajax"</script>');
   }
   if(p==='/favicon.ico')return reply('','text/plain',404);
   if(p==='/ajax'){
    let payload='';for await(const chunk of req)payload+=chunk;
    const mode=new URLSearchParams(payload).get('mode');
    const data=mode==='rows'?{end:1,rows}:mode==='start'?{...fixture.status.job,stage:'scan'}:mode==='tick'?fixture.status.job:fixture.status;
    return reply(JSON.stringify({success:true,data}),'application/json');
   }
   if(req.headers.cookie?.includes('admin_test'))leaks.push(p);
   if(req.headers['sec-fetch-dest']==='iframe'){
    visits.push(p+url.search);
    return reply(html(p.split('/')[1]));
   }
   if(/^\/folder-(lightbox|photoswipe)\.[0-9.]+\.(css|js)$/.test(p))return reply(fs.readFileSync(path.join(dir,p.slice(1).replace('1.9.9',ver))),p.endsWith('.js')?'text/javascript':'text/css');
   if(p.endsWith('.webp')){
    if(req.headers.referer?.includes('no-photo'))return reply('','text/plain',404);
    return reply(fs.readFileSync(path.join(dir,'sample-01.webp')),'image/webp');
   }
   return reply('','text/plain',404);
  });
  await page.goto(origin+'/studio');
  assert(adminCookie,'Browser is signed in to the dashboard');
  await page.addStyleTag({path:path.join(dir,'health.'+ver+'.css')});
  await page.addScriptTag({path:path.join(dir,'care.'+ver+'.js')});
  const start=page.locator('[data-care-start]');
  await page.getByText('Check again',{exact:true}).first().waitFor();
  assert.equal(visits.length,0,'Opening the dashboard does not contact the galleries');
  const toggle=page.locator('[data-guest-auto]');
  assert.equal(await toggle.count(),1,'Website check must offer a guest test');
  assert(await toggle.isChecked());
  await start.click();
  const panel=page.locator('[data-guest-panel]');
  await panel.locator('[data-guest-result]').nth(cases.length-1).waitFor({state:'attached',timeout:45000});
  const states=await panel.locator('[data-guest-result]').evaluateAll(list=>list.map(x=>x.dataset.guestResult));
  console.log('Guest results',states.join(','));
  assert.deepEqual(states,['stale','missing','open','login','keys','image','ok','unsafe','ok','ok','keys']);
  assert.deepEqual(leaks,[],'No account cookies or off-site requests');
  assert(!visits.some(url=>url.includes('?')||url.includes('webp')),'Canonical URLs only. A failed click cannot open the raw file');
  assert.equal(visits.filter(url=>url==='/good/').length,2,'A separate load for keyboard opening');
  assert.equal(await page.locator('iframe[credentialless]').count(),0,'Remove all guest frames');
  assert.deepEqual(errors,[]);
  console.log('PASS isolated visitor checks, stale files, missing gallery, delayed script, login, broken navigation, image errors, multiple and single images, cleanup');
  await toggle.uncheck();
  const before=visits.length;
  await start.click();
  await panel.locator('[data-guest-run]').waitFor();
  assert.equal(visits.length,before,'Automatic visitor test can be disabled');
  await panel.locator('[data-guest-run]').click();
  await panel.locator('[data-guest-stop]').click();
  await panel.locator('[data-guest-run]').waitFor();
  assert.equal(await page.locator('iframe[credentialless]').count(),0);
  console.log('PASS manual retry and cancellation');
 }finally{await browser.close();server.close()}
})().catch(err=>{console.error(err);process.exitCode=1});
