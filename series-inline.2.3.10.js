(() => {
    'use strict';
    // The existing public viewer endpoint checks menu membership and publishing
    // status again at request time. Never use an authenticated request here.
    window.smartbeaverInlineSeries = function (root, dialog, shots, showLocal) {
        const options = JSON.parse(root.dataset.options || '{}');
        if (String(options.series_loop) !== '1' || !Array.isArray(options.viewer_series) || !options.viewer_url) return;
        const ids = [0, ...new Set(options.viewer_series.filter(id => Number.isSafeInteger(id) && id > 0))];
        if (ids.length < 2) return;
        let endpoint;
        try { endpoint = new URL(options.viewer_url, location.href); } catch { return; }
        if (endpoint.origin !== location.origin) return;
        const image = dialog.querySelector('img'), label = dialog.querySelector('output');
        const number = n => String(n).padStart(2, '0');
        let group = null, position = 0, current = 0, pending = null;

        function reset() {
            pending?.abort();
            pending = null;
            group = null;
            position = current = 0;
            dialog.removeAttribute('aria-busy');
        }
        dialog.addEventListener('close', () => { if (!dialog.open) reset(); });

        function display(index) {
            current = index;
            if (!group) return showLocal(index);
            const photo = group.photos[current];
            image.onerror = null;
            image.alt = photo.alt || '';
            image.src = photo.source;
            const count = number(index + 1) + ' / ' + number(group.photos.length);
            label.textContent = [count, photo.caption || group.title].filter(Boolean).join('   ·   ');
            label.scrollTop = 0;
        }

        function usable(photo) {
            if (typeof photo?.source !== 'string' || !photo.source.trim()) return false;
            try { return ['http:', 'https:'].includes(new URL(photo.source, location.href).protocol); }
            catch { return false; }
        }

        async function move(command) {
            if (!dialog.open || pending) return;
            const length = group ? group.photos.length : shots.length;
            if (command === 'Home') return display(0);
            if (command === 'End') return display(length - 1);
            const direction = command === 'ArrowRight' ? 1 : command === 'ArrowLeft' ? -1 : command;
            if (direction !== 1 && direction !== -1) return;
            const target = current + direction;
            if (target >= 0 && target < length) return display(target);

            // Fetch only when the visitor deliberately crosses a series boundary.
            const controller = new AbortController();
            pending = controller;
            let fallback = false;
            const timeout = setTimeout(() => controller.abort(), 10000);
            dialog.setAttribute('aria-busy', 'true');
            try {
                for (let n = 1; n < ids.length; n++) {
                    const next = (position + n * direction + ids.length) % ids.length;
                    let result = null;
                    if (next !== 0) {
                        const url = new URL(endpoint);
                        url.searchParams.set('series', ids[next]);
                        const response = await fetch(url, {
                            signal: controller.signal, credentials: 'omit', redirect: 'error', cache: 'no-store',
                        });
                        if (controller.signal.aborted || !dialog.open) break;
                        if (response.status === 404) continue;
                        if (!response.ok) break;
                        result = await response.json();
                        if (!Array.isArray(result?.photos)) break;
                        result.photos = result.photos.filter(usable);
                        if (!result.photos.length) continue;
                    }
                    if (controller.signal.aborted || !dialog.open) break;
                    position = next;
                    group = result;
                    display(direction > 0 ? 0 : (group ? group.photos.length : shots.length) - 1);
                    return;
                }
            } catch {
                // A failed request should never block the local gallery.
            } finally {
                clearTimeout(timeout);
                if (pending === controller) {
                    fallback = dialog.open;
                    pending = null;
                    dialog.removeAttribute('aria-busy');
                }
            }
            if (fallback) display(direction > 0 ? 0 : length - 1);
        }

        return { open(index) { reset(); display(index); }, move };
    };
})();
