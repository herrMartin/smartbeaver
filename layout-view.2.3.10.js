(() => {
    'use strict';
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const behavior = () => motion.matches ? 'instant' : 'smooth';
    const px = n => n + 'px';
    const number = n => String(n).padStart(2, '0');

    function place(shot, left, top, width, height, angle = 0) {
        Object.assign(shot.style, {
            left: px(left), top: px(top), width: px(width), height: px(height),
            transform: angle ? 'rotate(' + angle + 'deg)' : 'none',
        });
    }

    // Fit the entire vertical extent of the rotated homepage prints inside the
    // block. On a narrow screen keep a wider board and allow native panning.
    function table(frames, shots, ratios, width, height, options) {
        const board = Math.max(width, height * 1.65);
        const pad = Math.max(8, height * .035);
        let left = Infinity, top = Infinity, right = -Infinity, bottom = -Infinity;
        const boxes = shots.map((shot, i) => {
            const base = frames.tableFrame(i, options.scale / 100, options.gap / 100, options.tilt);
            const frame = frames.fitTableFrame(base, ratios[i], board, height);
            const w = frame.w * board / 100, h = frame.h * height / 100;
            const x = frame.x * board / 100 + w / 2, y = frame.y * height / 100 + h / 2;
            const rad = frame.r * Math.PI / 180;
            const sin = Math.abs(Math.sin(rad)), cos = Math.cos(rad);
            const dx = (w * cos + h * sin) / 2, dy = (w * sin + h * cos) / 2;
            left = Math.min(left, x - dx);
            right = Math.max(right, x + dx);
            top = Math.min(top, y - dy);
            bottom = Math.max(bottom, y + dy);
            return { x, y, w, h, angle: frame.r };
        });
        const scale = Math.min((height - 2 * pad) / (bottom - top),
            shots.length < 4 ? (width - 2 * pad) / (right - left) : 1);
        const start = Math.max(pad, (width - scale * (right - left)) / 2);
        const inset = (height - scale * (bottom - top)) / 2;
        boxes.forEach(({ x, y, w, h, angle }, i) => place(shots[i],
            start + (x - left - w / 2) * scale, inset + (y - top - h / 2) * scale,
            w * scale, h * scale, angle));
        return start + (right - left) * scale + pad;
    }

    function spread(frames, track, shots, layout, width, height, options) {
        track.querySelector('.hs-string')?.remove();
        const boxes = frames.spread(layout, options.scale / 100, options.gap / 100, options.tilt, options.sag,
            shot => Number(shot.dataset.ratio) || 0, track, shots);
        // Center short selections without detaching the clips from the curve.
        const margin = Math.max(16, width * .04);
        let end = 0;
        for (const { x, w, h, angle } of boxes) {
            const rad = angle * Math.PI / 180;
            end = Math.max(end, x + (w + w * Math.cos(rad) + h * Math.abs(Math.sin(rad))) / 2);
        }
        const shift = (width - end - margin) / 2;
        if (shift > 0) {
            boxes.forEach(({ x, w, h, angle }, i) => {
                shots[i].style.left = px(x + shift);
                if (layout !== 'line') return;
                const rad = angle * Math.PI / 180;
                const pin = x + shift + (w + h * Math.sin(rad)) / 2;
                const t = pin / Math.max(width, 1.35 * height);
                shots[i].style.top = px(Math.max(36, height * .175) + 4 * t * (1 - t) * height * options.sag / 100 - h * (1 - Math.cos(rad)) / 2);
            });
        }
        return end + margin;
    }

    function exhibition(track, shots, ratios, width, height, options, stops) {
        const labelled = options.legend !== 'off';
        const margin = width * .075, gap = Math.min(width * .18, options.space);
        const room = height * .84 - (labelled ? 42 : 0);
        const mat = Math.min(options.mat, width * .047, room * .09);
        const boxes = ratios.map(ratio => {
            const factor = Math.min(1, Math.pow(.78 / ratio, .38));
            const h = Math.min(height * options.print / 100 * factor, room - 2 * mat,
                (width - 2 * margin - 2 * mat) / ratio);
            return { width: h * ratio + 2 * mat, height: h + 2 * mat };
        });
        const length = boxes.reduce((n, box) => n + box.width + gap, -gap);
        let x = Math.max(margin, (width - length) / 2);
        track.style.setProperty('--sbl-mat', px(mat));
        shots.forEach((shot, i) => {
            const box = boxes[i];
            stops.push(x - margin);
            place(shot, x, height * .08 + (room - box.height) / 2, box.width, box.height);
            x += box.width + gap;
            if (!labelled || shot.querySelector('.sbl-plate')) return;
            const label = document.createElement('span');
            label.className = 'sbl-plate';
            label.setAttribute('aria-hidden', 'true');
            label.textContent = number(i + 1);
            if (options.legend === 'caption' && shot.dataset.label) {
                const caption = document.createElement('span');
                caption.textContent = shot.dataset.label;
                label.append(caption);
            }
            shot.append(label);
        });
        return x - gap + margin;
    }

    function clean(frames, track, shots, ratios, width, height, horizontal, options) {
        const columns = Math.max(1, options.rows);
        const cells = layout => layout.forEach((box, i) => place(shots[i], box.left, box.top, box.width, box.height));
        if (horizontal) {
            const rows = Math.max(1, Math.min(options.clean_max_rows, Math.floor(height / 145)));
            const uniform = ratios.every(ratio => ratio === ratios[0]) ? ratios[0] : 1;
            cells(options.clean_right_layout === 'masonry'
                ? frames.cleanHorizontalMasonry(height, rows, ratios)
                : frames.cleanHorizontalGrid(height, rows, shots.length, uniform));
        } else if (options.clean_down_layout === 'masonry') {
            const layout = frames.cleanVerticalMasonry(width, 0, columns, ratios);
            cells(layout.frames);
            track.style.height = px(layout.height);
        } else {
            const { rows } = frames.cleanGridLayout(width, 0, columns, ratios.map(ratio => 1 / ratio));
            let top = 0, index = 0;
            for (const count of rows) {
                let tallest = 0;
                for (let column = 0; column < count; column++, index++) {
                    const left = Math.round(column * width / count);
                    const w = Math.round((column + 1) * width / count) - left;
                    const h = Math.max(1, Math.round(w / ratios[index]));
                    place(shots[index], left, top, w, h);
                    tallest = Math.max(tallest, h);
                }
                top += tallest;
            }
            track.style.height = px(top);
        }
    }

    // Like a Studio series, balance columns in reading order, or crop a square grid.
    // The block's available width stands in for the viewport in device previews.
    function series(track, shots, ratios, width, device, options) {
        const mobile = device === 'phone', stem = mobile ? 'phone_' : 'wide_';
        const key = mobile ? 'mobile' : device === 'tablet' ? 'tablet' : 'desktop';
        const count = Math.max(1, Math.min(8, Math.floor(Number(options['cols_' + key]) || 1)));
        const size = side => Math.max(0, Number(options[stem + side]) || 0)
            * (options[stem + 'unit'] === 'vw' ? width / 100 : 1);
        const left = Math.min(width * .34, size('left')), right = Math.min(width * .34, size('right'));
        const gap = Math.min(width * .12, (width - left - right) / count, size('x'));
        track.style.setProperty('--sbl-inset', [size('top'), right, size('bottom'), left].map(px).join(' '));
        track.style.setProperty('--sbl-columns', String(count));
        track.style.setProperty('--sbl-x-gap', px(gap));
        track.style.setProperty('--sbl-y-gap', px(size('y')));
        shots.forEach((shot, i) => {
            shot.style.aspectRatio = options.series_layout === 'grid' ? '1' : String(ratios[i]);
        });
    }

    // Keyboard and gesture handlers belong to the open dialog only. Native
    // anchors remain usable without scripting and for opening a separate tab.
    function lightbox(root, shots) {
        const dialog = root.querySelector('.sbl-lightbox');
        if (!dialog?.showModal) return;
        const image = dialog.querySelector('img'), label = dialog.querySelector('output');
        let current = 0, start;
        const series = window.smartbeaverInlineSeries?.(root, dialog, shots, show);
        function show(index) {
            current = (index + shots.length) % shots.length;
            const shot = shots[current], thumbnail = shot.querySelector('img');
            image.alt = thumbnail.alt;
            image.onerror = () => {
                image.onerror = null;
                image.src = thumbnail.currentSrc || thumbnail.src;
            };
            image.src = shot.href;
            const count = shots.length > 1 ? number(current + 1) + ' / ' + number(shots.length) : '';
            label.textContent = [count, shot.dataset.label].filter(Boolean).join('   ·   ');
            label.scrollTop = 0;
        }
        shots.forEach((shot, i) => {
            shot.setAttribute('aria-haspopup', 'dialog');
            shot.addEventListener('click', event => {
                if (event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                dialog.showModal();
                event.preventDefault();
                if (series) series.open(i);
                else show(i);
            });
        });
        dialog.querySelector('[data-dismiss]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', event => {
            if (event.target === dialog) dialog.close();
        });
        dialog.querySelectorAll('[data-step]').forEach(button => button.addEventListener('click',
            () => series ? series.move(Number(button.dataset.step)) : show(current + Number(button.dataset.step))));
        dialog.addEventListener('close', () => {
            if (dialog.open) return;
            start = null;
            image.onerror = null;
            image.removeAttribute('src');
        });
        dialog.addEventListener('keydown', event => {
            if (event.altKey || event.metaKey || event.ctrlKey) return;
            const positions = { ArrowRight: current + 1, ArrowLeft: current - 1, Home: 0, End: shots.length - 1 };
            if (event.key === 'Escape') event.stopPropagation();
            if (!Object.hasOwn(positions, event.key)) return;
            event.preventDefault();
            event.stopPropagation();
            if (series) series.move(event.key);
            else show(positions[event.key]);
        });
        dialog.addEventListener('wheel', event => {
            if (!event.ctrlKey && event.target !== label) event.preventDefault();
        }, { passive: false });
        image.addEventListener('touchstart', event => {
            start = event.touches.length === 1 ? event.touches[0] : null;
        }, { passive: true });
        image.addEventListener('touchcancel', () => { start = null; });
        image.addEventListener('touchend', event => {
            const from = start, end = event.changedTouches[0];
            start = null;
            if (!from || !end || end.identifier !== from.identifier || event.touches.length || window.visualViewport?.scale > 1) return;
            const dx = end.clientX - from.clientX, dy = end.clientY - from.clientY;
            if (Math.abs(dx) >= 42 && Math.abs(dx) > Math.abs(dy) * 1.5) {
                if (series) series.move(-Math.sign(dx));
                else show(current - Math.sign(dx));
            }
        }, { passive: true });
    }

    function mount(root) {
        if (!root.dataset.options || root.classList.contains('mpactive')) return;
        const track = root.querySelector('.sbl-track'), controls = root.querySelector('.sbl-controls');
        const shots = [...track.querySelectorAll('.sbl-photo')];
        if (!shots.length) return;
        lightbox(root, shots);
        const frames = window.smartBeaverFrames;
        if (!frames) return;
        const primary = root.dataset.sblLayout, options = JSON.parse(root.dataset.options);
        const switcher = root.querySelector('.sbl-switch');
        const selectable = switcher && primary !== options.secondary &&
            ['clean','table','line','offset','exhibition'].includes(options.secondary);
        const buttons = selectable ? [...switcher.querySelectorAll('[data-sbl-view]')] : [];
        const formats = shots.map(shot => shot.dataset.ratio);
        let layout = primary, horizontal, isSeries;
        let initialPosition = track.scrollLeft / Math.max(1, track.scrollWidth - track.clientWidth);
        const prev = controls.querySelector('[data-pan="-1"]'), next = controls.querySelector('[data-pan="1"]');
        let lastWidth = 0, lastHeight = 0, pending = 0, limit = 0;
        const stops = [];
        function choose(name) {
            layout = name;
            isSeries = layout === 'clean' && options.mode === 'series';
            horizontal = !isSeries && (layout !== 'clean' || options.clean_scroll === 'right');
            root.dataset.sblLayout = layout;
            root.dataset.sblAxis = horizontal ? 'horizontal' : 'vertical';
            delete root.dataset.sblClip;
            delete root.dataset.sblWall;
            delete root.dataset.sblEdge;
            delete root.dataset.sblSeries;
            if (isSeries) root.dataset.sblSeries = options.series_layout === 'grid' ? 'grid' : 'masonry';
            if (layout === 'line') root.dataset.sblClip = options.clip;
            if (layout === 'exhibition') {
                root.dataset.sblWall = options.wall;
                root.dataset.sblEdge = options.edge;
            }
            track.querySelector('.hs-string')?.remove();
            track.style.removeProperty('height');
            track.scrollLeft = 0;
            lastWidth = lastHeight = limit = 0;
            shots.forEach((shot, i) => {
                shot.querySelector('.sbl-plate')?.remove();
                for (const prop of ['width','height','transform','left','top','aspect-ratio']) shot.style.removeProperty(prop);
                if (layout === 'clean' && options.clean_photo_format === 'original') delete shot.dataset.ratio;
                else if (formats[i]) shot.dataset.ratio = formats[i];
            });
            buttons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.sblView === layout)));
        }
        choose(primary);
        if (selectable) {
            switcher.hidden = false;
            buttons.forEach(button => button.addEventListener('click', () => {
                const name = button.dataset.sblView;
                if (name === layout || ![primary,options.secondary].includes(name)) return;
                choose(name);
                arrange();
            }));
        }
        function position() {
            const left = track.scrollLeft;
            prev.disabled = left <= 1;
            next.disabled = left >= limit - 1;
            controls.style.setProperty('--sbl-progress', String(limit ? Math.max(0, Math.min(1, left / limit)) : 0));
        }
        function pan(direction) {
            const left = track.scrollLeft;
            const stop = direction > 0 ? stops.find(x => x > left + 2) : stops.slice().reverse().find(x => x < left - 2);
            track.scrollTo({ left: stop ?? left + direction * track.clientWidth * .85, behavior: behavior() });
        }
        function arrange() {
            pending = 0;
            const width = track.clientWidth, height = track.clientHeight;
            if (!width || (horizontal && !height) || (width === lastWidth && (!horizontal || height === lastHeight))) return;
            lastWidth = width;
            lastHeight = height;
            const fraction = limit ? track.scrollLeft / limit : initialPosition;
            initialPosition = 0;
            const ratios = shots.map(frames.photoRatio);
            stops.length = 0;
            let end = width;
            const device = width <= 700 ? 'phone' : width <= 1024 ? 'tablet' : '';
            const adaptive = device && ['table','offset'].includes(layout) && ['table','offset'].includes(options[device]);
            const view = adaptive ? options[device] : layout;
            const local = adaptive ? { ...options, scale: Number(device==='phone'?options.mobile:options.tabletwidth) * 3 / Number(device==='phone'?options.density:options.tabletdensity),
                gap: Number(options[device+'gap']), tilt: Number(options[device+'tilt']) } : options;
            root.dataset.sblLayout = view;
            if (isSeries) series(track, shots, ratios, width, device, local);
            else if (view === 'clean') clean(frames, track, shots, ratios, width, height, horizontal, local);
            else if (view === 'table') end = table(frames, shots, ratios, width, height, local);
            else if (view === 'exhibition') end = exhibition(track, shots, ratios, width, height, local, stops);
            else end = spread(frames, track, shots, view, width, height, local);
            track.style.setProperty('--sbl-end', px(Math.max(0, Math.ceil(end) - 1)));
            limit = horizontal ? track.scrollWidth - track.clientWidth : 0;
            controls.hidden = limit < 2;
            if (horizontal) track.scrollLeft = fraction * limit;
            position();
        }
        function schedule() {
            if (!pending) pending = requestAnimationFrame(arrange);
        }
        prev.addEventListener('click', () => pan(-1));
        next.addEventListener('click', () => pan(1));
        track.addEventListener('scroll', position, { passive: true });
        track.addEventListener('keydown', event => {
            if (event.metaKey || event.ctrlKey || event.altKey) return;
            const index = shots.indexOf(event.target);
            const direction = event.key === 'ArrowLeft' ? -1 : event.key === 'ArrowRight' ? 1 : 0;
            if (!direction && event.key !== 'Home' && event.key !== 'End') return;
            if (index < 0) return;
            event.preventDefault();
            const target = direction ? index + direction : event.key === 'Home' ? 0 : shots.length - 1;
            shots[target]?.focus();
        });
        shots.forEach(shot => {
            const img = shot.querySelector('img');
            if (!img.complete && (!img.getAttribute('width') || !img.getAttribute('height'))) {
                img.addEventListener('load', () => { lastWidth = 0; schedule(); }, { once: true });
            }
        });
        arrange();
        if ('ResizeObserver' in window) new ResizeObserver(schedule).observe(track);
        else window.addEventListener('resize', schedule, { passive: true });
    }

    document.querySelectorAll('.sb-photo-layout[data-sbl-layout]').forEach(mount);
})();
