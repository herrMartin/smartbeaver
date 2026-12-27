// Browser checks using the edit-media.php fixture. All requests stay local.
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const {chromium}=require('playwright');
const fixture=JSON.parse(fs.readFileSync(process.argv[2],'utf8'));
const dir=process.argv[3]||path.resolve(__dirname,'..');
const ver=fs.readFileSync(path.join(dir,'smartbeaver.php'),'utf8').match(/\* Version: (\d+\.\d+\.\d+)/)[1];
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROME_BIN,headless:true});
 try {
  for(const [width,height,lang] of [[1280,800,'de'],[360,720,'en']]){
   const page=await browser.newPage({viewport:{width,height},hasTouch:width<500});
   const errors=[],calls=[];
   let prepared=0;
   page.on('pageerror',e=>errors.push(e.message));
   page.setDefaultTimeout(4000);
   await page.route('**/*',r=>{
    if(r.request().url().endsWith('sample.png'))return r.fulfill({contentType:'image/png',body:Buffer.from(fixture.png,'base64')});
    if(r.request().url().endsWith('/ajax')){
     const data=Object.fromEntries(new URLSearchParams(r.request().postData()));
     if(data.action==='smartbeaver_sb_prepare_photo'){
      prepared++;
      const current=prepared>1;
      return r.fulfill({json:{success:true,data:{width:current?400:800,height:current?400:600,filename:'sample.png',
       url:'https://test.test/sample.png',mime:current?'image/avif':'image/png',types:current?['avif','webp']:['png','webp','avif'],
       filesize:'7 KB',stamp:current?'new':'open',optimizers:{direct:['FlyingPress']},original:{name:'unscaled.png',url:'https://test.test/unscaled.png'}}}});
     }
     calls.push(data);
     if(!data.stable)return r.fulfill({status:409,json:{success:false,data:{retry:'stable'}}});
     return r.fulfill({json:{success:true,data:{width:400,height:400,sizes:4,url:'https://test.test/done.avif',mime:'image/avif',filename:'done.avif',
      original:width>500?{name:'surviving.avif',url:'https://test.test/surviving.avif'}:null,resumed:true,left:0,types:['avif','webp'],filesize:'2 KB',stamp:'new'}}});
    }
    return r.abort();
   });
   await page.setContent('<!doctype html><body class="wp-admin wp-core-ui"><form><input id="imgedit-open-btn-'+fixture.id+'" type="button" value="Edit Image">'+fixture.form.replace('lang="en"','lang="'+lang+'"')+'<div class="attachment-alt-text"><input id="attachment_alt"></div></form></body>');
   await page.evaluate(()=>document.body.insertAdjacentHTML('beforeend','<div class="misc-pub-original-image"><a href="old.png"><strong>old.png</strong></a></div>'));
   if(process.env.WP_CSS){
    for(const file of ['dashicons','buttons','common','forms','edit','media']){
     const css=path.join(process.env.WP_CSS,'wp-admin/css',file+'.css');
     if(fs.existsSync(css))await page.addStyleTag({path:css});
    }
    await page.addStyleTag({path:path.join(process.env.WP_CSS,'wp-includes/css/dashicons.css')});
    await page.addStyleTag({content:'@font-face {font-family:dashicons;src:url(data:font/woff;base64,'+fs.readFileSync(path.join(process.env.WP_CSS,'wp-includes/fonts/dashicons.woff')).toString('base64')+');}'});
   }
   await page.addStyleTag({path:path.join(dir,'attachment-tools.'+ver+'.css')});
   await page.evaluate(()=>window.ajaxurl='https://test.test/ajax');
   await page.addScriptTag({path:path.join(dir,'attachment-tools.'+ver+'.js')});
   const el=s=>page.locator(s);
   const ratio=n=>el('.sb-ratios').getByText(n,{exact:true});
   const box=el('.sb-crop-area'),result=el('[data-result]');
   await el('.sb-photo-launch').click();
   await page.waitForFunction(()=>document.querySelector('dialog img')?.naturalWidth===800);
   assert.match(await el('[data-support]').textContent(),/FlyingPress/);
   if(width<500)await ratio('1:1').tap();else await ratio('1:1').click();
   assert.equal(await result.textContent(),'600 × 600 px');
   await box.focus();
   await page.keyboard.press('Shift+ArrowLeft');
   assert.equal(await el('[data-key="0"]').inputValue(),'90');
   await el('[data-undo]').click();
   assert.equal(await el('[data-key="0"]').inputValue(),'100');
   await el('[data-redo]').click();
   const handle=await el('[data-edge="se"]').boundingBox();
   await page.mouse.move(handle.x+16,handle.y+16);
   await page.mouse.down();await page.mouse.move(handle.x-20,handle.y-20,{steps:5});await page.mouse.up();
   assert.ok(Number(await el('[data-key="2"]').inputValue())<600);
   await el('[data-key="2"]').fill('400');await page.keyboard.press('Enter');
   assert.equal(await result.textContent(),'400 × 400 px');
   await el('.sb-formats').getByText('AVIF').click();
   assert.ok(await page.evaluate(()=>[document.querySelector('dialog'),document.querySelector('aside'),document.querySelector('footer')].every(e=>e.scrollWidth<=e.clientWidth+1)));
   if(process.env.SHOTS)await page.screenshot({path:process.env.SHOTS+'-'+width+'.png'});
   page.once('dialog',d=>d.dismiss());
   await el('[data-apply]').click();
   assert.equal(calls.length,0);
   page.once('dialog',d=>d.accept());
   await el('[data-apply]').click();
   await el('dialog').waitFor({state:'hidden'});
   assert.equal(calls[0].format,'avif');assert.equal(calls[0].confirm,'replace');
   assert.equal(calls[0].action,'smartbeaver_sb_replace_photo');
   assert.deepEqual(JSON.parse(calls[0].crop),[90,0,400,400]);
   assert.deepEqual(calls[1],{...calls[0],stable:'stable'});
   assert.equal(calls[0].stamp,'open');
   if(width>500){
    assert.equal(await el('.misc-pub-original-image a').getAttribute('href'),'https://test.test/surviving.avif');
    assert.equal(await el('.misc-pub-original-image strong').textContent(),'surviving.avif');
   }else assert.equal(await el('.misc-pub-original-image a').count(),0);
   assert.ok((await el('[data-photo-status]').textContent()).includes('400 × 400'));
   await el('.sb-photo-launch').click();
   assert.equal(await result.textContent(),'400 × 400 px');
   assert.equal(await el('.sb-formats [aria-pressed=true]').textContent(),'AVIF');
   await page.keyboard.press('Escape');
   assert.equal(calls.length,2);
   assert.deepEqual(errors,[]);
   console.log('PASS',width,lang,'ratio + keyboard + drag + numbers + cancel + replace');
   await page.close();
  }
 } finally {await browser.close()}
})().catch(err=>{console.error(err);process.exitCode=1});
