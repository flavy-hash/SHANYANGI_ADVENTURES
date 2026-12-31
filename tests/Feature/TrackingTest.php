<?php

namespace Tests\Feature;

use App\Filament\Pages\EditSiteSettings;
use App\Models\Package;
use App\Models\User;
use App\Support\Tracking;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ContentSeeder::class);
        Mail::fake();
    }

    protected function inquiry(array $overrides = []): array
    {
        return [
            'name' => 'Jane Traveller',
            'email' => 'jane@example.com',
            'phone' => '+44 7700 900000',
            'trip' => 'Machame Route',
            'travel_date' => now()->addMonths(3)->toDateString(),
            'adults' => 2,
            'children' => 1,
            ...$overrides,
        ];
    }

    public function test_tag_manager_loads_only_when_a_container_is_set(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('window.dataLayer = window.dataLayer || [];', false)
            ->assertDontSee('googletagmanager.com', false);

        config(['seo.gtm_id' => 'GTM-ABC1234']);

        $this->get('/')->assertOk()
            ->assertSee("'dataLayer','GTM-ABC1234'", false)
            ->assertSee('https://www.googletagmanager.com/ns.html?id=GTM-ABC1234', false)
            // GA4 runs inside Tag Manager: no direct gtag.js on the site.
            ->assertDontSee('googletagmanager.com/gtag/js', false);
    }

    public function test_invalid_container_ids_are_ignored(): void
    {
        config(['seo.gtm_id' => 'G-4Y87GM87']);
        $this->assertNull(Tracking::gtmId());

        config(['seo.gtm_id' => "GTM-1'</script>"]);
        $this->assertNull(Tracking::gtmId());
        $this->get('/')->assertDontSee('googletagmanager.com', false);
    }

    public function test_container_id_is_managed_in_site_settings(): void
    {
        config(['seo.gtm_id' => 'GTM-FROMENV']);
        $this->actingAs(User::factory()->create());

        Livewire::test(EditSiteSettings::class)
            ->assertSchemaStateSet(['tracking.gtm_id' => 'GTM-FROMENV'])
            ->fillForm(['tracking' => ['gtm_id' => 'G-4Y87GM87']])
            ->call('save')
            ->assertHasFormErrors(['tracking.gtm_id']);

        Livewire::test(EditSiteSettings::class)
            ->fillForm(['tracking' => ['gtm_id' => ' gtm-52vfg ']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('GTM-52VFG', Tracking::gtmId());

        // Not on the admin panel itself.
        $this->get(EditSiteSettings::getUrl())->assertOk()->assertDontSee('googletagmanager.com/gtm.js', false);

        auth()->logout();
        $this->get('/')->assertSee("'dataLayer','GTM-52VFG'", false);

        // Emptying the field switches tracking off, even with an ID in .env.
        $this->actingAs(User::factory()->create());
        Livewire::test(EditSiteSettings::class)
            ->fillForm(['tracking' => ['gtm_id' => '']])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertNull(Tracking::gtmId());
    }

    public function test_successful_trip_request_is_pushed_once_without_personal_details(): void
    {
        $this->followingRedirects()
            ->post('/contact-us', $this->inquiry())
            ->assertOk()
            ->assertSee('"event":"inquiry_submit"', false)
            ->assertSee('"form_name":"trip_request"', false)
            ->assertSee('"trip_name":"Machame Route"', false)
            ->assertSee('"travellers":3', false)
            ->assertDontSee('jane@example.com', false)
            ->assertDontSee('+44 7700 900000', false);

        // Only on the page right after sending.
        $this->get('/contact-us')->assertDontSee('inquiry_submit', false);
    }

    public function test_failed_or_spam_requests_are_not_counted(): void
    {
        $this->followingRedirects()->post('/contact-us', $this->inquiry(['email' => 'not-an-email']))
            ->assertDontSee('inquiry_submit', false);

        $this->followingRedirects()->post('/contact-us', $this->inquiry(['website' => 'http://spam.example']))
            ->assertDontSee('inquiry_submit', false);
    }

    public function test_instant_quote_is_pushed_with_its_value(): void
    {
        $package = Package::query()->published()->where('price', '>', 0)->whereNull('price_tiers')->firstOrFail();

        $this->followingRedirects()
            ->post(route('quotes.store', $package->slug), [
                'name' => 'Jane', 'email' => 'jane@example.com', 'travel_date' => now()->addMonths(2)->toDateString(), 'adults' => 2,
            ])
            ->assertOk()
            ->assertSee('"form_name":"instant_quote"', false)
            ->assertSee('"package_id":'.$package->id, false)
            ->assertSee('"value":'.json_encode((float) $package->price * 2), false)
            ->assertSee('"currency":"USD"', false);
    }

    public function test_package_page_pushes_a_package_view(): void
    {
        $package = Package::query()->published()->where('price', '>', 0)->firstOrFail();

        $this->get(route('safaris.show', $package->slug))
            ->assertOk()
            ->assertSee('"event":"view_package"', false)
            ->assertSee('"package_id":'.$package->id, false)
            ->assertSee(json_encode($package->title, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), false)
            ->assertSee('data-track-package=', false);

        $this->get('/safaris')->assertDontSee('view_package', false);
    }

    public function test_cookie_banner_and_consent_mode_come_with_tag_manager(): void
    {
        $this->get('/')
            ->assertDontSee('data-consent', false)
            ->assertDontSee('Cookie settings')
            ->assertDontSee("gtag('consent'", false);

        config(['seo.gtm_id' => 'GTM-52VFGRTC']);

        $html = $this->get('/')->assertOk()
            ->assertSee('Cookies on our website')
            ->assertSee('data-consent-accept', false)
            ->assertSee('data-consent-reject', false)
            ->assertSee('data-cookie-settings', false)
            ->assertSee('Cookie settings')
            ->getContent();

        // Consent defaults are set before Tag Manager loads, with optional storage denied.
        $defaults = strpos($html, "gtag('consent', 'default'");
        $this->assertNotFalse($defaults);
        $this->assertLessThan(strpos($html, 'googletagmanager.com/gtm.js'), $defaults);
        $this->assertStringContainsString("analytics_storage: 'denied'", $html);
        $this->assertStringContainsString("ad_user_data: 'denied'", $html);
    }

    public function test_privacy_policy_explains_the_analytics_cookies(): void
    {
        $this->get(route('legal.privacy'))
            ->assertOk()
            ->assertSee('Google Analytics')
            ->assertSee('Cookie settings')
            ->assertDontSee('We do not use advertising or tracking cookies');
    }

    public function test_live_container_is_the_default(): void
    {
        $this->assertStringContainsString("env('GOOGLE_TAG_MANAGER_ID', 'GTM-52VFGRTC')", file_get_contents(config_path('seo.php')));
        $this->assertMatchesRegularExpression(Tracking::GTM_PATTERN, 'GTM-52VFGRTC');
    }
}
