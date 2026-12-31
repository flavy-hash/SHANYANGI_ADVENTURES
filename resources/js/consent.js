/*
 | Cookie banner + Google Consent Mode v2 (resources/views/partials/cookie-consent.blade.php).
 | The page head sets everything optional to "denied" and re-applies a saved choice before
 | Tag Manager loads; this file shows the banner and stores new choices.
 |
 | Cookie "tm_consent": "a1m0" = analytics yes, marketing no. Kept for 180 days.
 */

const COOKIE = 'tm_consent';
const MAX_AGE = 60 * 60 * 24 * 180;

const banner = document.querySelector('[data-consent]');

// Google's own gtag(): consent commands must be pushed as an Arguments object.
function gtag() {
    window.dataLayer = window.dataLayer || [];
    // eslint-disable-next-line prefer-rest-params
    window.dataLayer.push(arguments);
}

const saved = () => {
    const match = document.cookie.match(/(?:^|;\s*)tm_consent=a([01])m([01])/);
    return match ? { analytics: match[1] === '1', marketing: match[2] === '1' } : null;
};

const store = ({ analytics, marketing }) => {
    const secure = window.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = `${COOKIE}=a${analytics ? 1 : 0}m${marketing ? 1 : 0}; Max-Age=${MAX_AGE}; Path=/; SameSite=Lax${secure}`;

    const state = (on) => (on ? 'granted' : 'denied');
    gtag('consent', 'update', {
        analytics_storage: state(analytics),
        ad_storage: state(marketing),
        ad_user_data: state(marketing),
        ad_personalization: state(marketing),
    });

    window.dataLayer.push({
        event: 'consent_update',
        analytics_consent: state(analytics),
        marketing_consent: state(marketing),
    });
};

if (banner) {
    const options = banner.querySelector('[data-consent-options]');
    const analyticsBox = banner.querySelector('[data-consent-analytics]');
    const marketingBox = banner.querySelector('[data-consent-marketing]');
    const customise = banner.querySelector('[data-consent-customise]');
    const save = banner.querySelector('[data-consent-save]');

    const showOptions = (show) => {
        options.hidden = !show;
        save.hidden = !show;
        customise.hidden = show;
    };

    const open = (withOptions = false) => {
        const current = saved();
        analyticsBox.checked = current?.analytics ?? false;
        marketingBox.checked = current?.marketing ?? false;
        showOptions(withOptions);
        banner.hidden = false;
        document.body.classList.add('tm-consent-open');
    };

    const close = (choice) => {
        store(choice);
        banner.hidden = true;
        document.body.classList.remove('tm-consent-open');
    };

    banner.querySelector('[data-consent-accept]').addEventListener('click', () => close({ analytics: true, marketing: true }));
    banner.querySelector('[data-consent-reject]').addEventListener('click', () => close({ analytics: false, marketing: false }));
    customise.addEventListener('click', () => showOptions(true));
    save.addEventListener('click', () => close({ analytics: analyticsBox.checked, marketing: marketingBox.checked }));

    // "Cookie settings" link in the footer.
    document.addEventListener('click', (e) => {
        const trigger = e.target instanceof Element ? e.target.closest('[data-cookie-settings]') : null;
        if (!trigger) return;
        e.preventDefault();
        open(true);
    });

    if (!saved()) open();
}
