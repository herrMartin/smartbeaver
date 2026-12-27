// SmartBeaver folder galleries. Keep regular image links when a viewer cannot open.
(function () {
    'use strict';
    const selector = 'ul.sb-folder-gallery.sb-folder-lightbox';
    const de = document.documentElement.lang.toLowerCase().startsWith('de');
    function slide(link) {
        const img = link.querySelector('img');
        if (!img || !/^https?:$/.test(link.protocol)) return null;
        const width = Number(img.dataset.fullWidth), height = Number(img.dataset.fullHeight);
        if (!Number.isSafeInteger(width) || !Number.isSafeInteger(height) || width < 1 || height < 1) return null;
        const caption = link.parentElement.querySelector('figcaption')?.textContent.trim() || '';
        return {src:link.href, msrc:img.currentSrc || img.src, width, height, alt:img.alt, caption, element:link};
    }
    // Only the open dialog owns these shortcuts. Queue input during the opening
    // animation, before PhotoSwipe has created the two neighbouring slides.
    function keyboard(viewer, count) {
        let ready = false, closing = false, pending = 0, dismiss = false;
        const move = delta => {
            if (count > 1 && delta) viewer.goTo((viewer.currIndex + delta + count) % count);
        };
        viewer.on('bindEvents', () => {
            ready = true;
            viewer.element.classList.add('smartbeaver-ready');
            if (dismiss) queueMicrotask(() => viewer.close());
            else move(pending);
            pending = 0;
        });
        viewer.on('close', () => { closing = true; });
        viewer.on('afterInit', () => {
            const root = viewer.element;
            root.addEventListener('keydown', event => {
                if (closing || event.defaultPrevented || event.isComposing || event.keyCode === 229 ||
                    event.ctrlKey || event.altKey || event.metaKey || event.target.isContentEditable ||
                    event.target.closest('input,textarea,select,[role="textbox"]')) return;
                const key = event.key && event.key !== 'Unidentified' ? event.key :
                    ({9:'Tab',27:'Escape',37:'ArrowLeft',39:'ArrowRight'})[event.keyCode];
                if ((event.shiftKey && key !== 'Tab') || !['Tab','Escape','ArrowLeft','ArrowRight'].includes(key)) return;
                event.preventDefault();
                event.stopPropagation();
                if (key === 'Escape') {
                    if (ready) viewer.close();
                    else { dismiss = true; viewer.options.hideAnimationDuration = 0; }
                    return;
                }
                root.classList.add('pswp--ui-visible');
                if (key === 'Tab') {
                    const buttons = Array.from(root.querySelectorAll('button:enabled, a[href]')).filter(el =>
                        el.tabIndex >= 0 && el.getClientRects().length && getComputedStyle(el).visibility === 'visible');
                    if (!buttons.length) return root.focus({preventScroll:true});
                    const first = buttons.findIndex(el=>el.classList.contains('pswp__button--close'));
                    if (first > 0) buttons.unshift(...buttons.splice(first,1));
                    const active = buttons.indexOf(document.activeElement);
                    const step = event.shiftKey ? -1 : 1;
                    const next = active < 0 ? (event.shiftKey ? buttons.length - 1 : 0) :
                        (active + step + buttons.length) % buttons.length;
                    buttons[next].focus({preventScroll:true});
                    return;
                }
                const delta = key === 'ArrowLeft' ? -1 : 1;
                if (ready) move(delta);
                else pending = (pending + delta) % count;
            }, true);
        });
    }

    function controls(viewer) {
        const ui = viewer.ui;
        const shareLabel = de ? 'Teilen' : 'Share';
        let menu;
        ui.registerElement({
            name:'smartbeaver-caption', appendTo:'root', order:8,
            onInit(el) {
                el.setAttribute('aria-live','polite');
                viewer.on('change', () => {
                    const {alt,caption} = viewer.currSlide.data;
                    el.textContent = [alt,caption !== alt && caption].filter(Boolean).join('\n');
                    el.hidden = !el.textContent;
                });
            }
        });
        ui.registerElement({
            name:'smartbeaver-links', order:9, appendTo:'root',
            onInit(el) {
                menu = el;
                el.hidden = true;
                el.setAttribute('role','group');
                el.setAttribute('aria-label',shareLabel);
                viewer.on('change', () => {
                    if (el.contains(document.activeElement)) viewer.element.focus({preventScroll:true});
                    el.hidden = true;
                    const {src,caption,alt} = viewer.currSlide.data;
                    const title = encodeURIComponent(caption || alt || document.title);
                    const page = encodeURIComponent(location.href);
                    el.replaceChildren();
                    const targets = [
                        ['Facebook','https://www.facebook.com/sharer/sharer.php?u='+page],
                        ['X / Twitter','https://twitter.com/intent/tweet?text='+title+'&url='+page],
                        ['Pinterest','https://www.pinterest.com/pin/create/button/?url='+page+'&media='+encodeURIComponent(src)+'&description='+title],
                        [de ? 'Bild herunterladen' : 'Download image',src]
                    ];
                    for (const [label,url] of targets) {
                        const a = document.createElement('a');
                        a.textContent = label;
                        a.href = url;
                        a.rel = 'noopener noreferrer';
                        if (url === src) a.download = '';
                        else a.target = '_blank';
                        el.append(a);
                    }
                });
            }
        });
        ui.registerElement({
            name:'smartbeaver-share', title:shareLabel, html:'↗', order:10, isButton:true,
            onInit(el) {
                const update = () => el.setAttribute('aria-expanded', String(!menu.hidden));
                viewer.on('change',update);
                el.addEventListener('click', () => {
                    menu.hidden = !menu.hidden;
                    update();
                    if (!menu.hidden) menu.querySelector('a')?.focus();
                });
            }
        });
        if (document.fullscreenEnabled) ui.registerElement({
            name:'smartbeaver-fullscreen', title:de ? 'Vollbild umschalten' : 'Toggle fullscreen',
            html:'⛶', order:11, isButton:true,
            onClick() {
                const action = document.fullscreenElement ? document.exitFullscreen() : viewer.element.requestFullscreen();
                action?.catch(() => {});
            }
        });
    }
    document.addEventListener('click',function(event) {
        if (event.defaultPrevented || event.button || event.ctrlKey || event.shiftKey || event.altKey || event.metaKey) return;
        const link = event.target.closest?.('a[href]');
        const list = link?.closest(selector);
        const api = window.smartbeaverFolderViewer;
        if (!list || !api?.PhotoSwipe || document.querySelector('.sb-swipe')) return;
        const links = Array.from(list.querySelectorAll(':scope > li > figure > a[href]'));
        const index = links.indexOf(link);
        const slides = links.map(slide);
        if (index < 0 || !slides.every(Boolean)) return;
        const viewer = new api.PhotoSwipe({
            index, dataSource:slides, mainClass:'sb-swipe', trapFocus:false, returnFocus:false,
            escKey:false, arrowKeys:false, loop:true, bgOpacity:0.96,
            showHideAnimationType:(!event.detail || matchMedia('(prefers-reduced-motion: reduce)').matches) ? 'none' : 'zoom',
            closeTitle:de ? 'Schließen (Esc)' : 'Close (Esc)',
            zoomTitle:de ? 'Zoom umschalten' : 'Toggle zoom',
            arrowPrevTitle:de ? 'Zurück' : 'Previous', arrowNextTitle:de ? 'Weiter' : 'Next',
            errorMsg:de ? 'Bild konnte nicht geladen werden.' : 'Image could not be loaded.'
        });
        keyboard(viewer,slides.length);
        viewer.on('uiRegister',()=>controls(viewer));
        viewer.on('afterInit',()=>{
            viewer.element.setAttribute('aria-label',de ? 'Bildergalerie' : 'Image gallery');
            viewer.element.setAttribute('aria-modal','true');
            viewer.element.focus({preventScroll:true});
        });
        viewer.on('destroy',()=>{
            if (link.isConnected) link.focus({preventScroll:true});
        });
        try {
            if (viewer.init()) event.preventDefault();
        } catch {
            viewer.element?.remove();
        }
    });
})();
