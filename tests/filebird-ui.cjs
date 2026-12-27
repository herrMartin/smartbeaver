// Pass a fixture containing the English sb_fb_panel() output, ajaxurl and localized data.
const {chromium}=require('playwright');
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.CHROME_BIN,headless:true});
    try {
        const p=await browser.newPage({viewport:{width:360,height:800}});
        p.setDefaultTimeout(3500);
        const dir=process.argv[3] || path.resolve(__dirname,'..');
        const version=fs.readFileSync(path.join(dir,'smartbeaver.php'),'utf8').match(/\* Version: (\d+\.\d+\.\d+)/)[1];
        const file='filebird-migration.'+version+'.js';
        const errors=[],saved=new Set();
        let confirm=false,blocked=true,fail=true,extra=false;
        p.on('dialog',d=>confirm?d.accept():d.dismiss());
        p.on('pageerror',e=>errors.push(e.message));
        await p.route('**/*',route=>{
            const req=route.request(),url=new URL(req.url());
            if(url.pathname==='/')return route.fulfill({contentType:'text/html',body:fs.readFileSync(process.argv[2],'utf8')});
            if(url.pathname!=='/ajax')return route.abort();
            const input=new URLSearchParams(req.postData()),mode=input.get('mode'),id=Number(input.get('id'));
            assert.equal(input.get('action'),'smartbeaver_sb_fb_gallery');
            assert(input.get('nonce'));
            const send=data=>route.fulfill({json:{success:true,data}});
            if(mode==='scan')return send(id?{ids:[3],more:false}:{ids:[1,2],more:true});
            if(mode==='external')return send({found:extra});
            if(mode==='apply'){
                if(id===1&&fail)return route.abort();
                assert.equal(input.get('token'),'go'+id);
                saved.add(id);
            }
            if(mode==='restore'){assert.equal(input.get('token'),'undo'+id);saved.delete(id)}
            return send({id,restored:mode==='restore',title:'Example '+id+' <svg onload="throw 1">',count:1,images:4,
                state:id===2&&blocked?'review':saved.has(id)?'converted':'ready',token:(saved.has(id)?'undo':'go')+id});
        });
        await p.goto('http://127.0.0.1:19843/');
        if(file)await p.addScriptTag({path:path.join(dir,file)});
        const scan=p.locator('[data-fb-scan]'),apply=p.locator('[data-fb-apply]');
        const status=p.locator('[role=status]');
        await scan.click();
        await apply.waitFor();
        await apply.click();
        assert.equal(saved.size,0);
        confirm=true;
        await apply.click();
        await p.getByText('Restore original',{exact:true}).waitFor();
        assert.deepEqual([...saved],[3]);
        assert.match(await status.innerText(),/Keep FileBird/);
        fail=blocked=false;
        extra=true;
        await scan.click();
        await apply.click();
        await p.waitForFunction(()=>document.querySelectorAll('[data-fb-list] button').length===3 && document.querySelector('[data-fb-apply]').hidden && !document.querySelector('[data-fb-scan]').disabled);
        assert.equal(saved.size,3);
        assert.match(await status.innerText(),/Keep FileBird/);
        extra=false;
        await scan.click();
        await p.getByText(/No outstanding/).waitFor();
        assert.equal(await p.locator('svg').count(),0);
        assert(await p.locator('#sb-fb').evaluate(el=>el.scrollWidth<=el.clientWidth+1));
        await p.getByText('Restore original',{exact:true}).first().click();
        await apply.waitFor();
        assert.equal(saved.size,2);
        assert.deepEqual(errors,[]);
        console.log('PASS 360px, paging, confirmation, network interruption, continuation, external dependency, rescan, restore');
    } finally {await browser.close()}
})().catch(err=>{console.error(err);process.exitCode=1});
