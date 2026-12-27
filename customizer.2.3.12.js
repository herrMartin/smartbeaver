(function () {
    const studio = document.querySelector('#smartbeaver-studio[data-customizer]');
    if (studio) {
        const notify = () => window.parent.postMessage({ type: 'smartbeaver-design-saved' }, location.origin);
        studio.addEventListener('sb-settings-saved', notify);
        studio.addEventListener('submit', event => {
            const form = event.target;
            if (form.target || !form.elements.namedItem('action')?.value.startsWith('smartbeaver_ps_')) return;
            if (form.elements.namedItem('smartbeaver_sb_customizer')) return;
            const field = document.createElement('input');
            field.type = 'hidden';
            field.name = 'smartbeaver_sb_customizer';
            field.value = '1';
            form.append(field);
        });
        const url = new URL(location.href);
        if (url.searchParams.has('smartbeaver_sb_customizer_saved')) {
            url.searchParams.delete('smartbeaver_sb_customizer_saved');
            history.replaceState(null, '', url);
            notify();
        }
        return;
    }

    wp.customize.control('smartbeaver_design_controls', control => control.deferred.embedded.done(() => {
        const section = wp.customize.section('smartbeaver_design');
        if (!section) return;
        const frame = control.container.find('#sb-customizer-studio')[0];
        const toggle = control.container.find('.sb-customizer-width')[0];
        const overlay = document.querySelector('.wp-full-overlay');
        if (!frame || !toggle || !overlay) return;

        function width(expanded) {
            overlay.classList.toggle('sb-customizer-wide', expanded);
            toggle.setAttribute('aria-pressed', String(expanded));
        }
        toggle.addEventListener('click', () => width(toggle.getAttribute('aria-pressed') !== 'true'));
        section.expanded.bind(expanded => {
            if (!expanded) width(false);
        });
        window.addEventListener('message', event => {
            if (event.origin === location.origin && event.source === frame.contentWindow && event.data?.type === 'smartbeaver-design-saved') {
                wp.customize.previewer.refresh();
            }
        });
    }));
})();
