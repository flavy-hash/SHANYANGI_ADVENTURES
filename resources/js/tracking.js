/*
 | Click events for Google Tag Manager (see App\Support\Tracking for the full list).
 | One listener on the page recognises links by what they do, so every WhatsApp, email,
 | phone and booking button is counted wherever it appears, including ones added later.
 | Nothing personal is sent: only the kind of click, where it was and the button text.
 */

const push = (data) => {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push(data);
};

// Where on the page the click happened, from the nearest known area.
const AREAS = [
    ['.tm-whatsapp-float', 'floating_button'],
    ['.tm-bottom-nav', 'mobile_bar'],
    ['#mobileMenu', 'mobile_menu'],
    ['.tm-header', 'header'],
    ['.tm-booking-card', 'package_booking'],
    ['.tm-cta-band', 'cta_band'],
    ['.tm-footer', 'footer'],
    ['[data-chat], .tm-chat', 'chat'],
];

const areaOf = (el) => {
    for (const [selector, name] of AREAS) {
        if (el.closest(selector)) return name;
    }
    return 'content';
};

const textOf = (el) => (el.getAttribute('aria-label') || el.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 100);

const packageOf = (el) => el.closest('[data-track-package]')?.dataset.trackPackage || undefined;

// What a clicked element is, or null when it isn't tracked.
const classify = (el) => {
    if (el.matches('[data-track="booking"], [data-dialog-open="instant-quote"]')) return 'booking_click';

    if (el.tagName !== 'A') return null;
    const href = el.getAttribute('href') || '';

    if (/^mailto:/i.test(href)) return 'email_click';
    if (/^tel:/i.test(href)) return 'phone_click';
    if (/(^whatsapp:|\/\/(wa\.me|api\.whatsapp\.com|chat\.whatsapp\.com)\b)/i.test(href)) return 'whatsapp_click';

    try {
        const url = new URL(href, window.location.href);
        // Links to the trip request form: "Send a Request", "Book This Adventure", "Enquire" …
        if (url.origin === window.location.origin && url.pathname.replace(/\/$/, '') === '/contact-us' && url.hash === '#request') {
            return 'booking_click';
        }
    } catch {
        // not a URL: ignore
    }

    return null;
};

document.addEventListener('click', (e) => {
    const el = e.target instanceof Element ? e.target.closest('a[href], button, [data-track]') : null;
    if (!el) return;

    const event = classify(el);
    if (!event) return;

    push({
        event,
        link_location: areaOf(el),
        link_text: textOf(el) || undefined,
        link_url: el.tagName === 'A' && !/^(mailto|tel):/i.test(el.getAttribute('href')) ? el.href.split('?')[0] : undefined,
        package_name: packageOf(el),
        page_path: window.location.pathname,
    });
}, { capture: true });
