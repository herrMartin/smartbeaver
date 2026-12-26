// Offline integration test. Serve the release assets and local samples only.
const {chromium}=require('playwright');
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const dir=process.argv[2] || path.resolve(__dirname,'..');
function asset(name,ext){
    const found=fs.readdirSync(dir).find(f=>new RegExp('^'+name+'\\.\\d+\\.\\d+\\.\\d+\\.'+ext+'$').test(f));
    assert(found,'Missing '+name+'.'+ext);
    return fs.readFileSync(path.join(dir,found),'utf8');
}
const css=asset('folder-lightbox','css'),lib=asset('folder-photoswipe','js'),js=asset('folder-lightbox','js');
const gallery=(n,lit)=>'<ul class="sb-folder-gallery '+(lit?'sb-folder-lightbox':'')+'">'+[1,2,3].map(i=>
    '<li><figure><a href="/sample-0'+i+'.webp"><img width="80" data-full-width="2000" data-full-height="1400" alt="Photo '+n+i+' &lt;em&gt; &amp;" src="/sample-0'+i+'.webp"></a><figcaption>Caption '+i+'</figcaption></figure></li>').join('')+'</ul>';
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.CHROME_BIN,headless:true});
    try{
        for(const width of [1280,390]){
            const p=await browser.newPage({viewport:{width,height:840},hasTouch:width===390});
            const errors=[];
            p.setDefaultTimeout(5000);
            p.on('pageerror',err=>errors.push(err.message));
            await p.route('**/*',r=>{
                const name=new URL(r.request().url()).pathname.slice(1);
                if(/^sample-0[1-3]\.webp$/.test(name))return r.fulfill({path:path.join(dir,name)});
                return r.abort();
            });
            await p.setContent('<base href="https://test.invalid/"><style>'+css+'</style><div class="pswp">Other viewer</div>'+gallery('A',false)+gallery('B',true)+gallery('C',true));
            await p.addScriptTag({content:'window.PhotoSwipe="other";'+lib});
            await p.addScriptTag({content:js});
            assert.equal(await p.evaluate(()=>window.PhotoSwipe),'other');
            assert(await p.locator('.pswp').isVisible());
            assert.equal(await p.locator('ul:first-of-type a').first().getAttribute('href'),'/sample-01.webp');
            const trigger=p.locator('ul:last-of-type a').nth(1);
            await trigger.focus();
            await trigger.press('Enter');
            const box=p.locator('.sb-swipe.pswp--open');
            await box.waitFor();
            const check=async i=>{
                await box.locator('.pswp__counter').getByText(i+' / 3').waitFor();
                const caption=box.locator('.pswp__caption:not(.pswp__caption--fake)');
                assert((await caption.textContent()).includes('Photo C'+i+' <em> &'));
                assert((await caption.textContent()).includes('Caption '+i));
                assert.equal(await caption.locator('em').count(),0);
            };
            await check(2);
            await box.locator('.pswp__ui:not(.pswp__ui--hidden)').waitFor({state:'attached'});
            await p.waitForFunction(()=>document.querySelector('.sb-swipe .pswp__bg')?.style.opacity==='1' && !document.querySelector('.sb-swipe.pswp--animate_opacity'));
            await box.locator('.pswp__img:not(.pswp__img--placeholder)').first().waitFor();
            if(width===390){
                const client=await p.context().newCDPSession(p);
                const touch=(type,x)=>client.send('Input.dispatchTouchEvent',{type,touchPoints:x?[{x,y:400}]:[]});
                await touch('touchStart',340);
                for(const x of [300,250,180,120,40])await touch('touchMove',x);
                await touch('touchEnd');
            }else{
                await box.locator('.pswp__button--arrow--right').click();
            }
            await check(3);
            await p.keyboard.press('ArrowLeft');
            await check(2);
            await p.keyboard.press('Escape');
            await box.waitFor({state:'detached'});
            assert(await trigger.evaluate(e=>document.activeElement===e));
            assert.deepEqual(errors,[]);
            await p.close();
            console.log('PASS local PhotoSwipe, gallery scope, plain-text captions, navigation, focus and close at '+width+'px');
        }
    }finally{await browser.close();}
})().catch(err=>{console.error(err);process.exitCode=1;});
