(function () {
    'use strict';

    document.querySelectorAll('.sb-mcp-copy').forEach(function (control) {
        const button = control.querySelector('[data-copy-url]');
        const field = control.querySelector('input');
        const status = control.querySelector('[role="status"]');

        button.hidden = false;
        button.addEventListener('click', async function () {
            try {
                await navigator.clipboard.writeText(field.value);
                status.textContent = button.dataset.copied;
            } catch {
                field.focus();
                field.select();
                status.textContent = button.dataset.manual;
            }
        });
    });
})();
