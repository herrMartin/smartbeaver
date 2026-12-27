(function () {
    const panel = document.getElementById('sb-analytics');
    if (!panel) return;
    const { provider, id, url, host, key } = panel.dataset;
    const preference = 'smartbeaver-analytics-' + key;
    const dialog = panel.querySelector('dialog');
    const trigger = panel.querySelector('[data-analytics-open]');
    let active = false;
    let allowed = false;

    function saved() {
        try {
            const value = JSON.parse(localStorage.getItem(preference));
            return value?.allow === true && value.until > Date.now();
        } catch {
            return false;
        }
    }

    function remember(allow) {
        try {
            localStorage.setItem(preference, JSON.stringify({ allow, until: Date.now() + 180 * 86400000 }));
        } catch {
            // This page can still honor the choice when storage is disabled.
        }
    }

    function load() {
        if (active) return;
        const script = document.createElement('script');
        script.async = true;
        if (provider === 'umami') {
            script.src = url;
            script.dataset.websiteId = id;
            if (host) script.dataset.hostUrl = host;
        } else if (provider === 'matomo') {
            const queue = window._paq = window._paq || [];
            queue.push(['setTrackerUrl', url + 'matomo.php'], ['setSiteId', id],
                ['disableCookies'], ['forgetUserOptOut'], ['trackPageView'], ['enableLinkTracking']);
            script.src = url + 'matomo.js';
        } else if (provider === 'ga4') {
            const queue = window.dataLayer = window.dataLayer || [];
            window['ga-disable-' + id] = false;
            const tag = window.gtag || function () { queue.push(arguments); };
            window.gtag = tag;
            tag('consent', 'default', {
                analytics_storage: 'granted', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied',
            });
            tag('js', new Date());
            tag('config', id, { allow_google_signals: false, allow_ad_personalization_signals: false });
            script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
        } else {
            return;
        }
        active = true;
        document.head.append(script);
    }

    function update(allow) {
        allowed = allow;
        if (allow) {
            load();
        } else if (active) {
            if (provider === 'ga4') {
                window['ga-disable-' + id] = true;
                window.gtag?.('consent', 'update', { analytics_storage: 'denied' });
            }
            if (provider === 'matomo') window._paq?.push(['optUserOut']);
            // A reload removes tracking code and listeners already running on this document.
            location.reload();
        }
    }

    panel.hidden = false;
    trigger.addEventListener('click', () => {
        dialog.returnValue = '';
        dialog.showModal();
    });
    dialog.addEventListener('close', () => {
        if (!['yes', 'no'].includes(dialog.returnValue)) return;
        const allow = dialog.returnValue === 'yes';
        remember(allow);
        update(allow);
    });
    window.addEventListener('storage', event => {
        if ((event.key === preference || event.key === null) && allowed !== saved()) update(saved());
    });
    update(saved());
})();
