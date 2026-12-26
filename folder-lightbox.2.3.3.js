// PhotoSwipe 4 default UI. Build a separate dialog per opening so an existing viewer stays untouched.
(function () {
    'use strict';
    const selector = 'ul.sb-folder-gallery.sb-folder-lightbox';
    const de = document.documentElement.lang.toLowerCase().startsWith('de');
    function dialog() {
        const root = document.createElement('div');
        root.className = 'pswp sb-swipe';
        root.tabIndex = -1;
        root.setAttribute('role','dialog');
        root.setAttribute('aria-modal','true');
        root.setAttribute('aria-label',de ? 'Bildergalerie' : 'Image gallery');
        const button = (kind,german,english) =>
            '<button type="button" class="pswp__button pswp__button--'+kind+'" title="'+(de ? german : english)+'"></button>';
        root.innerHTML = '<div class="pswp__bg"></div><div class="pswp__scroll-wrap">' +
            '<div class="pswp__container">' + '<div class="pswp__item"></div>'.repeat(3) + '</div>' +
            '<div class="pswp__ui pswp__ui--hidden"><div class="pswp__top-bar">' +
            '<div class="pswp__counter" aria-live="polite"></div>' +
            button('close','Schließen (Esc)','Close (Esc)') + button('share','Teilen','Share') +
            button('fs','Vollbild umschalten','Toggle fullscreen') + button('zoom','Zoom umschalten','Zoom in/out') +
            '<div class="pswp__preloader"><div class="pswp__preloader__icn"><div class="pswp__preloader__cut">' +
            '<div class="pswp__preloader__donut"></div></div></div></div></div>' +
            '<div class="pswp__share-modal pswp__share-modal--hidden pswp__single-tap"><div class="pswp__share-tooltip"></div></div>' +
            button('arrow--left','Zurück (Pfeil links)','Previous (arrow left)') +
            button('arrow--right','Weiter (Pfeil rechts)','Next (arrow right)') +
            '<div class="pswp__caption"><div class="pswp__caption__center"></div></div></div></div>';
        return root;
    }

    function slide(link) {
        const img = link.querySelector('img');
        if (!img || !/^https?:$/.test(link.protocol)) return null;
        const w = Number(img.dataset.fullWidth), h = Number(img.dataset.fullHeight);
        if (!Number.isSafeInteger(w) || !Number.isSafeInteger(h) || w < 1 || h < 1) return null;
        const caption = link.parentElement.querySelector('figcaption')?.textContent.trim() || '';
        return {src:link.href, msrc:img.currentSrc || img.src, w, h, thumb:img, caption, title:img.alt || caption};
    }

    document.addEventListener('click',function (event) {
        if (event.defaultPrevented || event.button || event.ctrlKey || event.shiftKey || event.altKey || event.metaKey) return;
        const link = event.target.closest?.('a[href]');
        const list = link?.closest(selector);
        const api = window.sbFolderViewer;
        if (!list || !api?.PhotoSwipe || !api.PhotoSwipeUI_Default || document.querySelector('.sb-swipe')) return;
        const links = Array.from(list.querySelectorAll(':scope > li > figure > a[href]'));
        const index = links.indexOf(link);
        if (index < 0) return;
        const slides = links.map(slide);
        if (slides.some(item => !item)) return; // Normal media links still work on edited or incomplete galleries.
        const root = dialog();
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const options = {
            index,
            galleryUID: Array.from(document.querySelectorAll(selector)).indexOf(list)+1,
            getThumbBoundsFn(i) {
                const r = slides[i].thumb.getBoundingClientRect();
                return {x:r.left, y:r.top+window.scrollY, w:r.width};
            },
            addCaptionHTMLFn(item, el) {
                const center = el.firstElementChild;
                center.textContent = item.thumb.alt;
                if (item.caption) {
                    const caption = document.createElement('div');
                    caption.textContent = item.caption;
                    center.append(caption);
                }
                return !!item.title;
            },
            errorMsg:'<div class="pswp__error-msg">'+(de ? 'Bild konnte nicht geladen werden.' : 'Image could not be loaded.')+'</div>',
            shareButtons:[
                {id:'facebook',label:'Facebook',url:'https://www.facebook.com/sharer/sharer.php?u={{url}}'},
                {id:'twitter',label:'X / Twitter',url:'https://twitter.com/intent/tweet?text={{text}}&url={{url}}'},
                {id:'pinterest',label:'Pinterest',url:'https://www.pinterest.com/pin/create/button/?url={{url}}&media={{image_url}}&description={{text}}'},
                {id:'download',label:de ? 'Bild herunterladen' : 'Download image',url:'{{raw_image_url}}',download:true}
            ]
        };
        if (reduced) options.showAnimationDuration = options.hideAnimationDuration = 0;
        document.body.append(root);
        try {
            const viewer = new api.PhotoSwipe(root,api.PhotoSwipeUI_Default,slides,options);
            viewer.listen('destroy',function () {
                root.remove();
                if (link.isConnected) link.focus({preventScroll:true});
            });
            viewer.init();
            event.preventDefault();
        } catch (error) {
            root.remove(); // Keep the original media link as a fallback.
        }
    });
})();
