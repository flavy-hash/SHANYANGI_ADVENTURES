{{-- Cookie banner (resources/js/consent.js). Shown until the visitor chooses; the choice is kept
     in the "tm_consent" cookie and sent to Google Consent Mode. Reopened by [data-cookie-settings]. --}}
<section class="tm-consent" role="dialog" aria-labelledby="tm-consent-title" aria-describedby="tm-consent-text" hidden data-consent>
    <div class="tm-consent-body">
        <h2 id="tm-consent-title" class="tm-consent-title">Cookies on our website</h2>
        <p id="tm-consent-text" class="tm-consent-text">
            We use essential cookies to make the site work. With your permission we also use Google Analytics and marketing cookies
            to see how visitors use the site and which adverts bring enquiries. We never share your name or contact details with Google.
            <a href="{{ route('legal.privacy') }}#cookies-and-similar-technology">Privacy Policy</a>
        </p>

        <div class="tm-consent-options" hidden data-consent-options>
            <label class="tm-consent-option">
                <input type="checkbox" checked disabled>
                <span><strong>Essential</strong> Needed for the site and forms to work. Always on.</span>
            </label>
            <label class="tm-consent-option">
                <input type="checkbox" data-consent-analytics>
                <span><strong>Analytics</strong> Google Analytics: which pages and tours are popular.</span>
            </label>
            <label class="tm-consent-option">
                <input type="checkbox" data-consent-marketing>
                <span><strong>Marketing</strong> Google Ads: whether our adverts lead to enquiries.</span>
            </label>
        </div>
    </div>

    <div class="tm-consent-actions">
        <button type="button" class="tm-consent-btn tm-consent-btn-ghost" data-consent-customise>Customise</button>
        <button type="button" class="tm-consent-btn tm-consent-btn-ghost" data-consent-save hidden>Save choices</button>
        <button type="button" class="tm-consent-btn tm-consent-btn-outline" data-consent-reject>Reject all</button>
        <button type="button" class="tm-consent-btn tm-consent-btn-primary" data-consent-accept>Accept all</button>
    </div>
</section>
