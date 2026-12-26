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

    function tabControl(root, reverse) {
        const controls = Array.from(root.querySelectorAll('button:enabled, a[href]')).filter(el =>
            el.tabIndex >= 0 && el.getClientRects().length && getComputedStyle(el).visibility === 'visible');
        if (!controls.length) return root.focus({preventScroll:true});
        const current = controls.indexOf(document.activeElement);
        const next = current < 0 ? (reverse ? controls.length - 1 : 0) :
            (current + (reverse ? -1 : 1) + controls.length) % controls.length;
        controls[next].focus({preventScroll:true});
    }

    function bindKeyboard(viewer, root, count) {
        let ready = false, closing = false, pending = 0;
        function move(delta) {
            if (count > 1 && delta) viewer.goTo((viewer.getCurrentIndex() + delta + count) % count);
        }

        // PhotoSwipe only finishes setting up the neighbouring slides after the opening zoom.
        // Keep the net movement until that point, including when the zoom is disabled.
        viewer.listen('bindEvents',function () {
            ready = true;
            if (pending) queueMicrotask(function () {
                if (!closing) move(pending);
                pending = 0;
            });
        });
        viewer.listen('close',function () {
            closing = true;
            pending = 0;
        });
        // A slide change can hide the focused share link. Do not steal focus from another field.
        root.addEventListener('focusout',function (event) {
            if (event.relatedTarget) return;
            queueMicrotask(function () {
                if (!closing && document.activeElement === document.body && document.hasFocus()) {
                    root.focus({preventScroll:true});
                }
            });
        });
        root.addEventListener('keydown',function (event) {
            if (closing || event.defaultPrevented || event.isComposing || event.keyCode === 229 ||
                event.ctrlKey || event.altKey || event.metaKey || event.target.isContentEditable ||
                event.target.closest('input,textarea,select,[role="textbox"]')) return;
            const key = event.key && event.key !== 'Unidentified' ? event.key :
                ({9:'Tab',27:'Escape',37:'ArrowLeft',39:'ArrowRight'})[event.keyCode];
            if ((event.shiftKey && key !== 'Tab') || !['Tab','Escape','ArrowLeft','ArrowRight'].includes(key)) return;
            event.preventDefault();
            event.stopPropagation();
            if (key === 'Escape') {
                if (!ready) viewer.options.hideAnimationDuration = 0;
                viewer.close();
                return;
            }
            viewer.ui.showControls();
            viewer.ui.setIdle(false);
            if (key === 'Tab') return tabControl(root, event.shiftKey);
            const delta = key === 'ArrowLeft' ? -1 : 1;
            if (ready) move(delta);
            else pending = (pending + delta) % count;
        },true);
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
            // Handle keys only in this dialog, without PhotoSwipe's late document shortcuts.
            focus:false, arrowKeys:false, escKey:false,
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
        if (event.detail === 0) options.showAnimationDuration = 0; // Keyboard opens with controls ready.
        document.body.append(root);
        try {
            const viewer = new api.PhotoSwipe(root,api.PhotoSwipeUI_Default,slides,options);
            bindKeyboard(viewer,root,slides.length);
            viewer.listen('destroy',function () {
                root.remove();
                if (link.isConnected) link.focus({preventScroll:true});
            });
            viewer.init();
            root.focus({preventScroll:true});
            event.preventDefault();
        } catch (error) {
            root.remove(); // Keep the original media link as a fallback.
        }
    });
})();
