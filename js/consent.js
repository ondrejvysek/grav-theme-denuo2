// Optional cookies: necessary cookies are always used; optional ones (today Google Analytics 4)
// run only after the visitor allows them. Google Consent Mode v2 defaults (everything denied) are
// set inline in <head>; gtag.js is not downloaded until consent. The choice lasts 12 months.
(() => {
    const configElement = document.getElementById('d2-privacy');
    if (!configElement) return;

    let config;
    try {
        config = JSON.parse(configElement.textContent);
    } catch {
        return;
    }

    const KEY = 'denuo-consent';
    const MAX_AGE = 365 * 24 * 60 * 60 * 1000;
    const banner = document.getElementById('d2-consent');
    let started = false;
    let opener = null; // the footer link that reopened the banner, to return focus to it

    const readChoice = () => {
        try {
            const stored = JSON.parse(localStorage.getItem(KEY));
            if (stored && typeof stored.optional === 'boolean' && Date.now() - stored.ts < MAX_AGE) return stored;
        } catch {
            // Storage blocked or unreadable: ask again on this visit.
        }
        return null;
    };

    const saveChoice = optional => {
        try {
            localStorage.setItem(KEY, JSON.stringify({v: 2, optional, ts: Date.now()}));
        } catch {
            // Without storage the choice lasts for this page view only.
        }
    };

    const startOptional = () => {
        if (!config.ga4 || started || typeof window.gtag !== 'function') return;
        started = true;
        window.gtag('consent', 'update', {analytics_storage: 'granted'});
        const script = document.createElement('script');
        script.async = true;
        script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(config.ga4);
        document.head.append(script);
        window.gtag('js', new Date());
        window.gtag('config', config.ga4);
    };

    const removeOptionalCookies = () => {
        const host = location.hostname;
        const domains = ['', host, '.' + host.replace(/^www\./, '')];
        document.cookie.split(';')
            .map(cookie => cookie.trim().split('=')[0])
            .filter(name => /^_ga/.test(name))
            .forEach(name => domains.forEach(domain => {
                document.cookie = name + '=; Max-Age=0; path=/' + (domain ? '; domain=' + domain : '');
            }));
    };

    const showBanner = from => {
        if (!banner) return;
        opener = from || null;
        banner.hidden = false;
        if (opener) banner.querySelector('[data-consent]')?.focus();
    };

    const choice = readChoice();
    if (!config.banner) {
        startOptional(); // consent is handled elsewhere (banner turned off in the theme settings)
    } else if (choice) {
        if (choice.optional) startOptional();
    } else {
        showBanner(false);
    }

    banner?.addEventListener('click', event => {
        const button = event.target.closest('[data-consent]');
        if (!button) return;
        const accepted = button.dataset.consent === 'accept';
        saveChoice(accepted);
        banner.hidden = true;
        if (accepted) {
            startOptional();
        } else {
            window.gtag?.('consent', 'update', {analytics_storage: 'denied'});
            removeOptionalCookies();
            // gtag.js cannot be unloaded; a reload leaves the page without it.
            if (started) location.reload();
        }
        // Back to the footer link only if the banner was opened from it; after the first-visit
        // banner, focusing the footer would scroll the page to its end.
        opener?.focus();
        opener = null;
    });

    document.addEventListener('click', event => {
        const link = event.target.closest('[data-consent-open]');
        if (link) showBanner(link);
    });
})();
