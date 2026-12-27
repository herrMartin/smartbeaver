// Pass CLEAN_FIXTURE output from tests/cleanup.php and the unpacked plugin directory.
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const {chromium}=require('playwright');
const {html,german,preview}=JSON.parse(fs.readFileSync(process.argv[2],'utf8'));
const dir=process.argv[3]||path.resolve(__dirname,'..');
const ver=fs.readFileSync(path.join(dir,'smartbeaver.php'),'utf8').match(/\* Version: (\d+\.\d+\.\d+)/)[1];
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROME_BIN,headless:true});
 try{
  for(const lang of ['de','en']){
   const page=await browser.newPage({viewport:{width:lang==='de'?1040:360,height:940}});
   const errors=[],calls=[];
   page.on('pageerror',err=>errors.push(err.message));
   page.setDefaultTimeout(4500);
   let state={stage:'idle'};
   await page.route('https://studio.test/**',r=>{
    if(r.request().method()==='GET')return r.fulfill({contentType:'text/html',body:'<!doctype html><meta charset="utf-8"><div id="smartbeaver-studio" lang="'+lang+'">'+(lang==='de'?german:html)+'</div><script>window.ajaxurl="/ajax"</script>'});
    const p=Object.fromEntries(new URLSearchParams(r.request().postData()));
    calls.push(p);
    if(p.mode==='scan')state={...preview,stage:'scan',checked:0,groups:[]};
    if(p.mode==='tick')state=preview;
    if(p.mode==='quarantine'||p.mode==='delete')state={...preview,mode:p.mode,stage:'done',ok:2,bytes:preview.groups['old-hero'].bytes};
    if(p.mode==='vault')state={...preview,source:'vault',groups:{held:preview.groups['old-hero'],ready:preview.groups.tiny},date:'20.01.2027'};
    return r.fulfill({json:{success:true,data:state}});
   });
   await page.goto('https://studio.test/#cleanup');
   for(const name of ['admin','cleanup'])if(fs.existsSync(path.join(dir,name+'.'+ver+'.css')))await page.addStyleTag({path:path.join(dir,name+'.'+ver+'.css')});
   const js=path.join(dir,'cleanup.'+ver+'.js');
   if(fs.existsSync(js))await page.addScriptTag({path:js});
   const root=page.locator('#sb-cleanup');
   const btn=key=>root.locator('[data-clean="'+key+'"]');
   await root.locator('[data-clean="scan"]:enabled').waitFor();
   await btn('scan').click();
   await btn('quarantine').waitFor();
   assert(await btn('delete').isDisabled(),'No destructive action before selection');
   const all=root.locator('[data-clean-all]');
   await all.check();
   assert.equal(await root.locator('[data-size]:checked').count(),3);
   await all.uncheck();
   await root.locator('[data-size="old-hero"]').check();
   assert(await btn('quarantine').isEnabled());
   assert(!(await root.innerText()).match(/\b1 (copies|Kopien)\b/),'Use singular for individual copies');
   assert(await root.evaluate(el=>el.scrollWidth<=el.clientWidth+1),'No horizontal overflow');
   if(process.env.CLEAN_SHOTS)await root.screenshot({path:path.join(process.env.CLEAN_SHOTS,'check-'+lang+'.png')});
   await btn('delete').click();
   assert(await btn('confirm').isDisabled(),'Irreversible action requires separate consent');
   await btn('cancel').click();
   assert(!calls.some(x=>x.mode==='delete'),'Cancel sends no mutation');
   await btn('quarantine').click();
   await btn('confirm').click();
   await page.waitForFunction(()=>!document.querySelector('[data-clean="quarantine"]'));
   const request=calls.find(x=>x.mode==='quarantine');
   assert.deepEqual(JSON.parse(request.keys),['old-hero']);
   assert.equal(request.days,'30');
   assert(!calls.some(x=>x.action!=='smartbeaver_sb_cleanup'));
   await btn('vault').click();
   await btn('purge').waitFor();
   await root.locator('[data-size="held"]').check();
   assert(await btn('purge').isDisabled()&&await btn('restore').isEnabled());
   await root.locator('[data-size="held"]').uncheck();
   await root.locator('[data-size="ready"]').check();
   assert(await btn('purge').isEnabled());
   assert.deepEqual(errors,[]);
   await page.close();
   console.log('PASS',lang,'scan, select, cancel, quarantine, protect, layout');
  }
 }finally{await browser.close()}
})().catch(err=>{console.error(err);process.exitCode=1});
