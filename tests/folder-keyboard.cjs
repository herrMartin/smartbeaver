// Run with Node + Playwright, optionally passing an extracted smartbeaver/ directory.
// Only local files are served. Keep the real PhotoSwipe animation and history enabled.
const {chromium}=require('playwright');
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const dir=process.argv[2] || path.resolve(__dirname,'..');
const version=fs.readFileSync(path.join(dir,'smartbeaver.php'),'utf8').match(/\* Version: (\d+\.\d+\.\d+)/)[1];
const asset=(name,ext)=>path.join(dir,name+'.'+version+'.'+ext);
const html='<body class="admin-bar"><div id="wpadminbar" style="position:fixed;inset:0 0 auto;height:32px;z-index:99999;background:black"></div>'+
    '<input aria-label="Search"><ul class="sb-folder-gallery sb-folder-lightbox">'+[1,2,3].map(i=>
    '<li><figure><a href="/sample-0'+i+'.webp"><img width="80" data-full-width="1600" data-full-height="1000" alt="Photo '+i+'" src="/sample-0'+i+'.webp"></a></figure></li>').join('')+
    '</ul><button>Outside</button></body>';

async function fixture(browser,options) {
    const page=await browser.newPage(options);
    const errors=[];
    page.on('pageerror',e=>errors.push(e.message));
    page.setDefaultTimeout(3000);
    await page.route('**/*',r=>{
        const file=new URL(r.request().url()).pathname;
        if(file==='/')return r.fulfill({contentType:'text/html',body:html});
        if(/^\/sample-0[123]\.webp$/.test(file))return r.fulfill({path:path.join(dir,file.slice(1))});
        return r.abort();
    });
    await page.goto('https://smartbeaver.test/');
    await page.addStyleTag({path:asset('folder-lightbox','css')});
    await page.addScriptTag({path:asset('folder-photoswipe','js')});
    await page.addScriptTag({path:asset('folder-lightbox','js')});
    const link=page.locator('figure a').first(),box=page.locator('.sb-swipe');
    const key=k=>page.keyboard.press(k);
    const ready=()=>page.locator('.sb-swipe.smartbeaver-ready').waitFor();
    const slide=async n=>{
        assert.equal(await box.locator('.pswp__counter').innerText(),n+' / 3');
        await page.waitForFunction(i=>Array.from(document.querySelectorAll('.sb-swipe .pswp__img:not(.pswp__img--placeholder)')).some(img=>{
            const b=img.getBoundingClientRect();
            return img.src.endsWith('/sample-0'+i+'.webp') && img.naturalWidth>0 && b.left<innerWidth/2 && b.right>innerWidth/2;
        }),n);
    };
    const closed=async()=>{
        await box.waitFor({state:'detached'});
        assert(await link.evaluate(el=>document.activeElement===el),'focus must return to the opener');
    };
    return {page,errors,link,box,key,ready,slide,closed};
}

const cases=[
    ['first arrows during mouse opening',async({link,key,ready,slide})=>{
        await link.click();
        await key('ArrowRight');await key('ArrowRight');await key('ArrowLeft');
        await ready();await slide(2);
    }],
    ['Escape cancels an opening with pending arrows',async({link,key,closed,ready,slide})=>{
        await link.click();await key('ArrowRight');await key('Escape');
        await closed();
        await key('Enter');await ready();await slide(1);
        await key('ArrowLeft');await slide(3);
        await key('Escape');await closed();
    }],
    ['keyboard opening and fast consecutive changes',async({link,key,ready,slide,closed})=>{
        await link.press('Enter');await key('ArrowLeft');await ready();await slide(3);
        await key('ArrowRight');await key('ArrowRight');await key('ArrowLeft');await slide(1);
        await key('Escape');await closed();
    }],
    ['Tab and Shift+Tab stay on visible controls above the WordPress toolbar',async({link,key,ready,page,box,closed})=>{
        await link.press('Enter');await ready();
        await key('Shift+Tab');
        assert(await box.evaluate(el=>el.contains(document.activeElement)),'reverse Tab left the viewer');
        await key('Tab');
        const close=box.locator('.pswp__button--close');
        assert(await close.evaluate(e=>{
            const r=e.getBoundingClientRect();
            return document.activeElement===e && document.elementFromPoint(r.left+r.width/2,r.top+r.height/2)===e;
        }),'close button must be focused and unobstructed');
        for(let i=0;i<9;i++){
            await key('Tab');
            assert(await page.evaluate(()=>!!document.activeElement.closest('.sb-swipe') && !!document.activeElement.getClientRects().length));
        }
        await key('Escape');await closed();
    }],
    ['switch from a toolbar action back to keys',async({link,key,ready,slide,box,closed})=>{
        await link.click();await ready();
        await box.locator('.pswp__button--smartbeaver-share').click();
        await box.locator('.pswp__smartbeaver-links a').first().focus();
        await key('ArrowRight');await slide(2);
        await box.locator('.pswp__smartbeaver-links').waitFor({state:'hidden'});
        await key('ArrowRight');await slide(3);
        await key('Escape');await closed();
    }],
    ['switch from zoom to keys',async({link,key,ready,slide,box,closed})=>{
        await link.click();await ready();await slide(1);
        await box.locator('.pswp__button--zoom').click();
        await key('ArrowRight');await slide(2);
        await key('Escape');await closed();
    }],
    ['another document shortcut cannot swallow or duplicate viewer keys',async({page,link,key,ready,slide,closed})=>{
        await page.evaluate(()=>{
            document.addEventListener('keydown',e=>{
                if(e.key==='ArrowRight'||e.key==='Escape'){
                    e.stopImmediatePropagation();
                    document.querySelector('button').textContent=e.key;
                }
            });
        });
        await link.press('Enter');await ready();
        await key('ArrowRight');await slide(2);
        await key('Escape');await closed();
        assert.equal(await page.locator('button').textContent(),'Outside');
        await key('ArrowRight');
        assert.equal(await page.locator('button').textContent(),'ArrowRight');
    }],
    ['ignore modified keys, composition and unrelated fields, accept key without keyCode',async({link,key,ready,slide,page,box})=>{
        await link.press('Enter');await ready();
        await key('Shift+ArrowLeft');await key('Control+ArrowRight');
        await box.evaluate(el=>{
            el.dispatchEvent(new KeyboardEvent('keydown',{key:'ArrowRight',keyCode:39,isComposing:true,bubbles:true}));
            const canceled=new KeyboardEvent('keydown',{key:'ArrowRight',keyCode:39,bubbles:true,cancelable:true});
            canceled.preventDefault();el.dispatchEvent(canceled);
        });
        await slide(1);
        await page.locator('input').focus();await key('ArrowLeft');await key('Escape');
        await slide(1);
        await box.focus();
        await box.evaluate(el=>el.dispatchEvent(new KeyboardEvent('keydown',{key:'ArrowRight',bubbles:true,cancelable:true})));
        await slide(2);
    }]
];

(async()=>{
    const browser=await chromium.launch({executablePath:process.env.CHROME_BIN,headless:true});
    let failures=0;
    try {
        for(const [width,motion] of [[1280,'no-preference'],[390,'no-preference'],[390,'reduce']]){
            for(const [name,run] of cases){
                const f=await fixture(browser,{viewport:{width,height:840},reducedMotion:motion,hasTouch:width===390});
                try{
                    await run(f);
                    assert.deepEqual(f.errors,[]);
                    console.log('PASS',width,motion,name);
                }catch(e){
                    failures++;
                    console.error('FAIL',width,motion,name,e.message.slice(0,180),f.errors);
                }finally{await f.page.close()}
            }
        }
    }finally{await browser.close()}
    if(failures)throw Error(failures+' failed keyboard checks for '+version);
})().catch(err=>{console.error(err.message);process.exitCode=1;});
