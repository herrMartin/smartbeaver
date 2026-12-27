(() => {
    'use strict';

    const number = n => String(n).padStart(2, '0');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');

    function setup(root) {
        const find = selector => root.querySelector(selector);
        const stage = find('.bp-stage'), single = find('.bp-single'), index = find('.bp-index');
        const pairs = Array.from(root.querySelectorAll('.bp-pair'));
        const photos = Array.from(root.querySelectorAll('.bp-photo'));
        if (!pairs.length || photos.length < 2 * pairs.length - 1 || root.dataset.ready) return;
        const caption = find('.bp-caption'), overline = find('.bp-overline'), heading = find('.bp-title');
        const tools = find('.bp-tools'), toggle = find('.bp-text');
        const previous = find('.bp-prev'), next = find('.bp-next');
        const pairLabels = [previous, next].map(button => button.getAttribute('aria-label'));
        const overview = toggle.querySelector('span').textContent;
        const back = single.getAttribute('aria-label');
        const de = root.lang === 'de';
        const pairName = de ? 'Bildpaar' : 'Photo pair';
        const photoName = de ? 'Fotografie' : 'Photograph';
        const photoLabels = de ? ['Vorheriges Foto', 'Nächstes Foto'] : ['Previous photo', 'Next photo'];
        let current = 0, mode = 'pair', start = null;

        function title(text, italic) {
            const split = italic ? text.lastIndexOf(' ') : -1;
            if (split < 0) {
                heading.textContent = text;
                return;
            }
            const tail = document.createElement('em');
            tail.textContent = text.slice(split + 1);
            heading.replaceChildren(text.slice(0, split + 1), tail);
        }

        // Defer all thumbnail work until the visitor opens the overview.
        function buildIndex() {
            if (index.childElementCount) return;
            pairs.forEach((pair, i) => {
                const card = document.createElement('button');
                card.type = 'button';
                card.className = 'bp-card';
                card.setAttribute('aria-label', (pair.childElementCount === 1 ? photoName : pairName) + ' ' + (i + 1) + ' – ' + pair.dataset.title);
                const mini = document.createElement('span');
                mini.className = 'bp-mini';
                for (const link of pair.querySelectorAll('.bp-photo')) {
                    const frame = document.createElement('span');
                    for (const key of ['--sb-fx', '--sb-fy']) {
                        frame.style.setProperty(key, link.style.getPropertyValue(key));
                    }
                    const image = link.querySelector('img').cloneNode(false);
                    image.removeAttribute('id');
                    image.removeAttribute('fetchpriority');
                    image.loading = 'lazy';
                    image.sizes = 'auto, (max-width: 720px) 55vw, 17vw';
                    image.alt = '';
                    frame.append(image);
                    mini.append(frame);
                }
                const label = document.createElement('span'), id = document.createElement('span');
                label.className = 'bp-card-label';
                id.className = 'bp-id';
                id.textContent = number(i + 1);
                label.append(id, pair.dataset.title);
                card.append(mini, label);
                card.addEventListener('click', () => select(i * 2, 'pair', 1));
                index.append(card);
            });
        }

        function animate(parts, direction) {
            if (motion.matches || !stage.animate) return;
            parts.forEach((part, i) => part.animate([
                {opacity: .32, transform: 'translateX(' + direction * 12 + 'px)'},
                {opacity: 1, transform: 'none'}
            ], {duration: 380, delay: i * 42, easing: 'cubic-bezier(.17,.66,.23,1)', fill: 'backwards'}));
            heading.animate([{opacity: .3, transform: 'translateY(7px)'}, {opacity: 1, transform: 'none'}],
                {duration: 300, easing: 'ease-out'});
        }

        function select(position, view, direction) {
            const changedView = view !== mode;
            const moveFocus = changedView || stage.contains(document.activeElement);
            pairs[Math.floor(current / 2)].hidden = true;
            current = (position + photos.length) % photos.length;
            mode = view;
            const i = Math.floor(current / 2), pair = pairs[i], link = photos[current];
            const isPair = mode === 'pair', isPhoto = mode === 'single';
            pair.hidden = !isPair;
            single.hidden = !isPhoto;
            index.hidden = mode !== 'index';
            caption.dataset.view = mode;
            if (isPair) {
                overline.textContent = (pair.childElementCount === 1 ? photoName : pairName) + ' ' + number(i + 1) + ' / ' + number(pairs.length);
                title(pair.dataset.title, true);
            } else if (isPhoto) {
                const image = link.querySelector('img').cloneNode(false);
                image.removeAttribute('id');
                image.loading = 'eager';
                image.sizes = '100vw';
                image.src = link.href;
                image.draggable = false;
                single.replaceChildren(image);
                single.setAttribute('aria-label', image.alt + ' – ' + back);
                overline.textContent = photoName + ' ' + number(current + 1) + ' / ' + number(photos.length);
                title(link.dataset.name, false);
            } else {
                buildIndex();
                overline.textContent = overview;
                title(de ? 'Alle Bildpaare' : 'All pairs', true);
            }
            setTools();
            if (moveFocus) {
                const target = isPair ? link : isPhoto ? single : index.children[i];
                target.focus({preventScroll: true});
                const rect = target.getBoundingClientRect();
                if (rect.bottom < 48 || rect.top > window.innerHeight - 48) {
                    target.scrollIntoView({block: 'nearest', behavior: 'instant'});
                }
            }
            animate(isPair ? [...pair.querySelectorAll('.bp-photo')] : [isPhoto ? single : index], direction);
        }

        function setTools() {
            const isPair = mode === 'pair';
            tools.hidden = isPair && pairs.length === 1;
            toggle.querySelector('span').textContent = isPair ? overview : back;
            find('.bp-gridicon').toggleAttribute('hidden', !isPair);
            find('.bp-closeicon').toggleAttribute('hidden', isPair);
            [previous, next].forEach((button, i) => {
                button.hidden = mode === 'index' || photos.length === 1;
                button.setAttribute('aria-label', (isPair ? pairLabels : photoLabels)[i]);
            });
        }

        function step(direction) {
            if (mode === 'index' || (mode === 'pair' && pairs.length === 1)) return;
            const focused = photos.indexOf(document.activeElement);
            const from = mode === 'pair' && focused >= 0 ? focused : current;
            if (mode === 'pair') {
                const next = (Math.floor(from / 2) + direction + pairs.length) % pairs.length;
                select(Math.min(2 * next + from % 2, photos.length - 1), mode, direction);
            } else select(from + direction, mode, direction);
        }

        function changeView() {
            select(current, mode === 'pair' ? 'index' : 'pair', -1);
        }

        previous.addEventListener('click', () => step(-1));
        next.addEventListener('click', () => step(1));
        toggle.addEventListener('click', changeView);
        single.addEventListener('click', changeView);
        photos.forEach((link, i) => {
            link.setAttribute('role', 'button');
            link.draggable = false;
            link.querySelector('img').draggable = false;
            link.addEventListener('click', event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                select(i, 'single', 1);
            });
        });

        function onKey(event) {
            if (event.defaultPrevented || event.ctrlKey || event.altKey || event.metaKey || event.shiftKey) return;
            if (event.key === 'Escape' && mode !== 'pair') {
                event.preventDefault();
                changeView();
            } else if (event.key === ' ' && photos.includes(event.target)) {
                event.preventDefault();
                if (!event.repeat) event.target.click();
            } else if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
                const direction = event.key === 'ArrowRight' ? 1 : -1;
                if (mode === 'index') {
                    const i = Array.prototype.indexOf.call(index.children, event.target);
                    if (i < 0) return;
                    index.children[(i + direction + pairs.length) % pairs.length].focus();
                } else {
                    step(direction);
                }
                event.preventDefault();
            }
        }
        root.addEventListener('keydown', onKey);
        // Only a dedicated homepage can respond before a gallery control has focus.
        if (root.closest('[data-sb-home-pairs]') && root.querySelector('h1.bp-title')) {
            document.addEventListener('keydown', event => {
                if (event.target === document.body && root.isConnected && !root.closest('[hidden]')) onKey(event);
            });
        }
        stage.addEventListener('touchstart', event => {
            start = mode !== 'index' && event.touches.length === 1 ? event.touches[0] : null;
        }, {passive: true});
        stage.addEventListener('touchcancel', () => { start = null; }, {passive: true});
        stage.addEventListener('touchend', event => {
            const first = start, last = event.changedTouches[0];
            start = null;
            if (!first || !last || first.identifier !== last.identifier || event.touches.length) return;
            const dx = last.clientX - first.clientX, dy = last.clientY - first.clientY;
            if (Math.abs(dx) <= 40 || Math.abs(dx) <= Math.abs(dy) * 1.5) return;
            if (event.cancelable) event.preventDefault();
            step(dx < 0 ? 1 : -1);
        }, {passive: false});
        setTools();
        root.dataset.ready = '1';
    }

    document.querySelectorAll('.sb-pair-view').forEach(setup);
})();
