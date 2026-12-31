<?php

namespace App\Support;

use App\Models\Package;
use App\Models\SiteSetting;
use Throwable;

/**
 * Google Tag Manager and the dataLayer events the website sends to it.
 *
 * The container ID is set in the admin (Pages → Site settings → Marketing & tracking), or
 * GOOGLE_TAG_MANAGER_ID in .env until it is saved there. GA4 and every other tag are managed
 * inside Tag Manager, so the website itself loads nothing but the container.
 *
 * Events (all pushed to window.dataLayer):
 *   inquiry_submit   a trip request or instant quote was sent successfully (server, after the redirect)
 *   view_package     a safari package page was opened (server)
 *   whatsapp_click   a WhatsApp link was clicked (resources/js/tracking.js)
 *   email_click      a mailto: link was clicked
 *   phone_click      a tel: link was clicked
 *   booking_click    "Book This Adventure", "Send a Request", "Get an Instant Quote" and the like
 * No names, emails or phone numbers are ever sent (Google's policies forbid personal data).
 */
class Tracking
{
    public const KEY = 'tracking';

    /** Format of a Tag Manager container ID, e.g. GTM-ABC1234. */
    public const GTM_PATTERN = '/^GTM-[A-Z0-9]{4,12}$/i';

    protected const FLASH = 'tracking_events';

    public static function gtmId(): ?string
    {
        try {
            $saved = SiteSetting::raw(self::KEY);
        } catch (Throwable) {
            $saved = null; // no database yet: fall back to .env
        }

        $id = is_array($saved) && array_key_exists('gtm_id', $saved)
            ? $saved['gtm_id']
            : config('seo.gtm_id');

        $id = strtoupper(trim((string) $id));

        return preg_match(self::GTM_PATTERN, $id) ? $id : null;
    }

    /** Value saved in the admin (null = never saved, .env is used). */
    public static function saved(): ?string
    {
        $saved = SiteSetting::raw(self::KEY);

        return is_array($saved) ? ($saved['gtm_id'] ?? null) : null;
    }

    /**
     * Queue an event for the next page the visitor sees (used before a redirect).
     */
    public static function flash(string $event, array $params = []): void
    {
        session()->flash(self::FLASH, [
            ...(array) session(self::FLASH, []),
            ['event' => $event, ...array_filter($params, fn ($v) => $v !== null && $v !== '')],
        ]);
    }

    /** Events queued by flash() for this page. */
    public static function flashed(): array
    {
        return array_values((array) session(self::FLASH, []));
    }

    public static function packageView(Package $package): array
    {
        $price = (float) $package->price;

        return array_filter([
            'event' => 'view_package',
            'package_id' => $package->id,
            'package_name' => $package->title,
            'package_category' => $package->category,
            'duration_days' => max((int) $package->days, count($package->itinerary ?? [])) ?: null,
            'price' => $price > 0 ? $price : null,
            'currency' => $price > 0 ? config('seo.currency', 'USD') : null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** One dataLayer.push(...) statement, safe inside a <script> tag. */
    public static function push(array $data): string
    {
        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PRESERVE_ZERO_FRACTION);

        return 'window.dataLayer.push('.$json.');';
    }
}
