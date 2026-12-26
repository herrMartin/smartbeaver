(()=>{
    'use strict';
    document.addEventListener('click',event=>{
        if(event.defaultPrevented||event.button!==0||event.metaKey||event.ctrlKey||event.shiftKey||event.altKey)return;
        const link=event.target.closest?.('a.sb-video-start');
        const box=link?.closest('.sb-video-preview');
        const frame=box?.querySelector('template')?.content.querySelector('iframe');
        if(!frame)return;
        const url=new URL(frame.getAttribute('src'),document.baseURI);
        if(url.protocol!=='https:'||!['youtube.com','www.youtube.com','youtube-nocookie.com','www.youtube-nocookie.com','player.vimeo.com'].includes(url.hostname))return;
        event.preventDefault();
        url.searchParams.set('autoplay','1');
        frame.setAttribute('src',url.href);
        box.replaceChildren(frame);
        frame.focus({preventScroll:true});
    });
})();
