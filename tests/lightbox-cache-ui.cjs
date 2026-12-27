// Pass a JSON fixture with the HTML and three sb_care_status() responses from an
// isolated WordPress scan, repair and rollback, then the extracted plugin directory.
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const {chromium}=require('playwright');
const fixture=JSON.parse(fs.readFileSync(process.argv[2],'utf8'));
const dir=process.argv[3]||path.resolve(__dirname,'..');
const ver=fs.readFileSync(path.join(dir,'smartbeaver.php'),'utf8').match(/\* Version: (\d+\.\d+\.\d+)/)[1];
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROME_BIN,headless:true});
 try {
  for(const lang of ['de','en']){
   const page=await browser.newPage({viewport:{width:360,height:720}});
   page.setDefaultTimeout(3200);
   let state='initial',accept=false;
   const errors=[],calls=[];
   page.on('pageerror',err=>errors.push(err.message));
   page.on('dialog',d=>accept?d.accept():d.dismiss());
   await page.route('**/*',async r=>{
    if(r.request().url()!=='https://studio.test/ajax')return r.abort();
    const req=Object.fromEntries(new URLSearchParams(r.request().postData()));
    if(req.mode==='status')return r.fulfill({json:{success:true,data:fixture[state]}});
    calls.push(req);
    if(req.mode==='lightbox_auto'&&req.confirm===req.mode&&req.nonce)
     return r.fulfill({json:{success:true,data:{enabled:req.enabled==='1'}}});
    const key=req.kind==='fix'?'ticket':'undo';
    const current=fixture[state].job;
    if(req.action!=='smartbeaver_sb_care'||req.mode!=='lightbox'||req.confirm!=='lightbox'||!req.nonce||
       current.run!==req.run||req.ticket!==current.system.lightbox[key])return r.fulfill({json:{success:false,data:'changed'}});
    state=req.kind==='fix'?'fixed':'undo';
    return r.fulfill({json:{success:true,data:fixture[state].job}});
   });
   await page.setContent('<style>body{margin:8px}*{box-sizing:border-box}</style><div id="smartbeaver-studio" lang="'+lang+'">'+fixture.html+'</div><script>window.ajaxurl="https://studio.test/ajax"</script>');
   await page.addStyleTag({path:path.join(dir,'health.'+ver+'.css')});
   await page.addScriptTag({path:path.join(dir,'care.'+ver+'.js')});
   const box=page.locator('[data-lightbox-cache]');
   await box.getByText('Powered Cache',{exact:false}).first().waitFor();
   const fix=box.getByRole('button',{name:lang==='de'?'Ausnahmen automatisch eintragen':'Add missing exclusions'});
   await fix.click();
   assert.equal(calls.length,0);
   accept=true;await fix.click();
   const undo=box.getByRole('button',{name:lang==='de'?'Letzte Einträge zurücknehmen':'Undo last additions'});
   await undo.waitFor();
   assert.equal(await fix.count(),0);
   await box.locator('summary').click();
   assert(await box.evaluate(el=>el.scrollWidth<=el.clientWidth+1),'360px layout');
   await undo.click();await fix.waitFor();
   assert.deepEqual(calls.map(x=>x.kind),['fix','undo']);
   const auto=page.locator('[data-lightbox-auto]');
   accept=false;await auto.click();assert.equal(await auto.isChecked(),false);
   accept=true;await auto.check();
   await page.waitForFunction(()=>!document.querySelector('[data-lightbox-auto]').disabled);
   await auto.uncheck();
   await page.waitForFunction(()=>!document.querySelector('[data-lightbox-auto]').disabled);
   assert.deepEqual(calls.slice(2).map(x=>[x.mode,x.enabled]),[['lightbox_auto','1'],['lightbox_auto','0']]);
   assert.deepEqual(errors,[]);
   console.log('PASS '+lang+' · 360px, cancel, save, refresh and undo');
   await page.close();
  }
 }finally{await browser.close()}
})().catch(err=>{console.error(err.message);process.exitCode=1});
