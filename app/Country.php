<?php
/**
 * Country presets: currency, number grouping, payment channels, dialling code and departure city.
 *
 * A site picks a country in Settings. Every value comes from that country's preset unless the
 * office typed its own value in Settings. Sites that used the plugin before presets existed stay
 * on Bangladesh, so nothing they see changes.
 *
 * @package Pothik
 */

declare(strict_types=1);

namespace Pothik;

if (!defined('ABSPATH')) {
    exit;
}

final class Country
{
    public const FALLBACK = 'OTHER';

    /**
     * Payment channels the plugin knows by key: label, badge letter and CSS colour.
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    private const CHANNELS = [
        'bkash' => ['bKash', 'b', 'var(--bkash)'],
        'nagad' => ['Nagad', 'N', 'var(--nagad)'],
        'rocket' => ['Rocket', 'R', 'var(--rocket)'],
        'bank' => ['Bank', "🏦", 'var(--bank)'],
        'cash' => ['Cash', '', 'var(--cash)'],
        'jazzcash' => ['JazzCash', 'J', '#c8102e'],
        'easypaisa' => ['Easypaisa', 'E', '#3bb54a'],
        'upi' => ['UPI', 'U', '#5f259f'],
        'card' => ['Card', 'C', '#334155'],
        'qris' => ['QRIS', 'Q', '#d1232a'],
        'duitnow' => ['DuitNow', 'D', '#e4007f'],
        'zelle' => ['Zelle', 'Z', '#6d1ed4'],
    ];

    /**
     * @var array<string, array<string, mixed>>|null
     */
    private static ?array $presets = null;

    /** @var array<string, mixed>|null */
    private static ?array $current = null;

    /**
     * Every preset, keyed by ISO country code. Add or change presets with `pothik_country_presets`.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function presets(): array
    {
        if (self::$presets !== null) {
            return self::$presets;
        }

        $presets = [
            'BD' => [
                'demo_rate' => 1,
                'name' => 'Bangladesh',
                'currency' => 'BDT',
                'currency_name' => 'Bangladeshi taka',
                'symbol' => '৳',
                'symbol_after' => false,
                'thousands_sep' => ',',
                'grouping' => 'lakh',
                'word_en' => 'taka',
                'word_bn' => 'টাকা',
                'dial' => '880',
                'local_prefix' => '017',
                'phone_sample' => '01711-000000',
                'channels' => ['bkash', 'nagad', 'rocket', 'bank', 'cash'],
                'city' => 'Dhaka',
                'timezone' => 'Asia/Dhaka',
                'zones' => ['Asia/Dhaka'],
            ],
            'PK' => [
                'demo_rate' => 2.3,
                'name' => 'Pakistan',
                'currency' => 'PKR',
                'currency_name' => 'Pakistani rupees',
                'symbol' => 'Rs ',
                'symbol_after' => false,
                'thousands_sep' => ',',
                'grouping' => 'intl',
                'word_en' => 'rupees',
                'word_bn' => 'রুপি',
                'dial' => '92',
                'local_prefix' => '03',
                'phone_sample' => '0300-0000000',
                'channels' => ['jazzcash', 'easypaisa', 'bank', 'cash'],
                'city' => 'Karachi',
                'timezone' => 'Asia/Karachi',
                'zones' => ['Asia/Karachi'],
            ],
            'IN' => [
                'demo_rate' => 0.7,
                'name' => 'India',
                'currency' => 'INR',
                'currency_name' => 'Indian rupees',
                'symbol' => '₹',
                'symbol_after' => false,
                'thousands_sep' => ',',
                'grouping' => 'lakh',
                'word_en' => 'rupees',
                'word_bn' => 'রুপি',
                'dial' => '91',
                'local_prefix' => '0',
                'phone_sample' => '098765-43210',
                'channels' => ['upi', 'bank', 'card', 'cash'],
                'city' => 'Mumbai',
                'timezone' => 'Asia/Kolkata',
                'zones' => ['Asia/Kolkata', 'Asia/Calcutta'],
            ],
            'ID' => [
                'demo_rate' => 135,
                'name' => 'Indonesia',
                'currency' => 'IDR',
                'currency_name' => 'Indonesian rupiah',
                'symbol' => 'Rp ',
                'symbol_after' => false,
                'thousands_sep' => '.',
                'grouping' => 'intl',
                'word_en' => 'rupiah',
                'word_bn' => 'রুপিয়া',
                'dial' => '62',
                'local_prefix' => '08',
                'phone_sample' => '0812-0000-0000',
                'channels' => ['bank', 'qris', 'cash'],
                'city' => 'Jakarta',
                'timezone' => 'Asia/Jakarta',
                'zones' => ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura', 'Asia/Pontianak'],
            ],
            'MY' => [
                'demo_rate' => 0.039,
                'name' => 'Malaysia',
                'currency' => 'MYR',
                'currency_name' => 'Malaysian ringgit',
                'symbol' => 'RM',
                'symbol_after' => false,
                'thousands_sep' => ',',
                'grouping' => 'intl',
                'word_en' => 'ringgit',
                'word_bn' => 'রিঙ্গিত',
                'dial' => '60',
                'local_prefix' => '01',
                'phone_sample' => '012-000 0000',
                'channels' => ['bank', 'duitnow', 'card', 'cash'],
                'city' => 'Kuala Lumpur',
                'timezone' => 'Asia/Kuala_Lumpur',
                'zones' => ['Asia/Kuala_Lumpur', 'Asia/Kuching'],
            ],
            'GB' => [
                'demo_rate' => 0.0066,
                'name' => 'United Kingdom',
                'currency' => 'GBP',
                'currency_name' => 'pounds sterling',
                'symbol' => '£',
                'symbol_after' => false,
                'thousands_sep' => ',',
                'grouping' => 'intl',
                'word_en' => 'pounds',
                'word_bn' => 'পাউন্ড',
                'dial' => '44',
                'local_prefix' => '07',
                'phone_sample' => '07700 900000',
                'channels' => ['bank', 'card', 'cash'],
                'city' => 'London',
                'timezone' => 'Europe/London',
                'zones' => ['Europe/London'],
            ],
            'US' => [
                'demo_rate' => 0.0083,
                'name' => 'United States',
                'currency' => 'USD',
                'currency_name' => 'US dollars',
                'symbol' => '$',
                'symbol_after' => false,
                'thousands_sep' => ',',
                'grouping' => 'intl',
                'word_en' => 'dollars',
                'word_bn' => 'ডলার',
                'dial' => '1',
                'local_prefix' => '',
                'phone_sample' => '(555) 010-0000',
                'channels' => ['bank', 'card', 'zelle', 'cash'],
                'city' => 'New York',
                'timezone' => 'America/New_York',
                'zones' => ['America/New_York', 'America/Chicago', 'America/Denver', 'America/Los_Angeles', 'America/Phoenix', 'America/Detroit', 'America/Anchorage'],
            ],
            self::FALLBACK => [
                'demo_rate' => 0.0083,
                'name' => 'Other',
                'currency' => 'USD',
                'currency_name' => 'US dollars',
                'symbol' => '$',
                'symbol_after' => false,
                'thousands_sep' => ',',
                'grouping' => 'intl',
                'word_en' => 'dollars',
                'word_bn' => 'ডলার',
                'dial' => '',
                'local_prefix' => '',
                'phone_sample' => '',
                'channels' => ['bank', 'card', 'cash'],
                'city' => '',
                'timezone' => '',
                'zones' => [],
            ],
        ];

        $filtered = apply_filters('pothik_country_presets', $presets);
        self::$presets = is_array($filtered) && isset($filtered[self::FALLBACK]) ? $filtered : $presets;

        return self::$presets;
    }

    /**
     * Country code of this site: the one saved in Settings, else the one decided at upgrade or install.
     */
    public static function code(): string
    {
        $settings = get_option('pothik_settings', []);
        $code = is_array($settings) ? strtoupper((string) ($settings['country'] ?? '')) : '';
        if ($code === '') {
            $code = strtoupper((string) get_option('pothik_country', ''));
        }
        if ($code === '') {
            $code = self::ensure();
        }

        return isset(self::presets()[$code]) ? $code : self::FALLBACK;
    }

    /**
     * Decide the country once and store it. Sites that already used the plugin are Bangladesh;
     * a new install is guessed from the site timezone.
     */
    public static function ensure(): string
    {
        $stored = strtoupper((string) get_option('pothik_country', ''));
        if ($stored !== '') {
            return $stored;
        }
        $code = self::is_existing_site() ? 'BD' : self::guess();
        update_option('pothik_country', $code, false);

        return $code;
    }

    private static function is_existing_site(): bool
    {
        return get_option('pothik_settings', null) !== null
            || get_option('pothik_packages', null) !== null
            || get_option('pothik_package', null) !== null
            || get_option('pothik_page_id', null) !== null;
    }

    public static function guess(): string
    {
        $zone = (string) get_option('timezone_string', '');
        if ($zone !== '') {
            foreach (self::presets() as $code => $preset) {
                if (in_array($zone, (array) ($preset['zones'] ?? []), true)) {
                    return $code;
                }
            }
        }

        return self::FALLBACK;
    }

    public static function is_bd(): bool
    {
        return self::code() === 'BD';
    }

    /**
     * Preset of this site with the office's own Settings values on top.
     *
     * @return array<string, mixed>
     */
    public static function current(): array
    {
        if (self::$current !== null) {
            return self::$current;
        }
        $code = self::code();
        $preset = self::presets()[$code];
        $settings = get_option('pothik_settings', []);
        $settings = is_array($settings) ? $settings : [];

        foreach (['currency', 'symbol', 'thousands_sep', 'grouping', 'city'] as $key) {
            $own = isset($settings[$key]) ? (string) $settings[$key] : '';
            if ($own !== '') {
                $preset[$key] = $own;
            }
        }
        if (isset($settings['symbol_after']) && $settings['symbol_after'] !== '') {
            $preset['symbol_after'] = (bool) $settings['symbol_after'];
        }
        $own_channels = isset($settings['channels']) ? self::parse_channels((string) $settings['channels']) : [];
        if ($own_channels !== []) {
            $preset['channels'] = $own_channels;
        }
        $preset['code'] = $code;
        $preset['currency'] = strtoupper((string) $preset['currency']);
        $preset['grouping'] = $preset['grouping'] === 'lakh' ? 'lakh' : 'intl';

        self::$current = $preset;

        return $preset;
    }

    /**
     * Forget the cached values, after Settings are saved.
     */
    public static function flush(): void
    {
        self::$current = null;
    }

    public static function get(string $key): mixed
    {
        return self::current()[$key] ?? null;
    }

    /**
     * Turn "bKash, Bank, My wallet" (commas or lines) into channel keys.
     *
     * @return array<int, string>
     */
    public static function parse_channels(string $raw): array
    {
        $keys = [];
        foreach (preg_split('/[\r\n,]+/', $raw) ?: [] as $label) {
            $label = trim($label);
            if ($label === '') {
                continue;
            }
            $key = self::key_for_label($label);
            if ($key !== '' && !in_array($key, $keys, true)) {
                $keys[] = $key;
            }
        }

        return array_slice($keys, 0, 8);
    }

    private static function key_for_label(string $label): string
    {
        $plain = strtolower(preg_replace('/[^a-z0-9]+/i', '', $label) ?? '');
        foreach (self::CHANNELS as $key => $meta) {
            if ($plain === $key || $plain === strtolower(preg_replace('/[^a-z0-9]+/i', '', $meta[0]) ?? '')) {
                return $key;
            }
        }

        return 'x-' . substr(sanitize_title($label), 0, 24) . '|' . $label;
    }

    /**
     * Channels offered on a receipt: key => [label, badge letter, colour].
     *
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function channels(): array
    {
        $out = [];
        foreach ((array) self::get('channels') as $key) {
            [$id, $meta] = self::channel_meta((string) $key);
            $out[$id] = $meta;
        }

        return $out;
    }

    /**
     * @return array{0: string, 1: array{0: string, 1: string, 2: string}}
     */
    private static function channel_meta(string $key): array
    {
        if (str_starts_with($key, 'x-')) {
            $parts = explode('|', $key, 2);
            $label = $parts[1] ?? substr($parts[0], 2);
            $id = substr(sanitize_key($parts[0]), 0, 26);

            return [$id, [$label, strtoupper(mb_substr($label, 0, 1)), 'var(--bank)']];
        }
        $meta = self::CHANNELS[$key] ?? [ucfirst($key), strtoupper(substr($key, 0, 1)), 'var(--bank)'];
        if ($key === 'cash') {
            $meta[1] = trim((string) self::get('symbol')) ?: '$';
        }

        return [$key, $meta];
    }

    /**
     * Label for a channel stored on a receipt, also one the site no longer offers.
     */
    public static function channel_label(string $key): string
    {
        $key = I18n::canonical('channel', $key);
        if (in_array($key, ['bkash', 'nagad', 'rocket', 'bank', 'cash'], true)) {
            return I18n::choice('channel', $key);
        }
        $offered = self::channels();
        if (isset($offered[$key])) {
            return I18n::t($offered[$key][0]);
        }

        return isset(self::CHANNELS[$key]) ? I18n::t(self::CHANNELS[$key][0]) : ucfirst(str_replace(['x-', '-'], ['', ' '], $key));
    }

    /**
     * The first channel offered, used for a new receipt.
     */
    public static function default_channel(): string
    {
        $keys = array_keys(self::channels());

        return (string) ($keys[0] ?? 'cash');
    }

    /**
     * Every channel key a receipt may hold: the ones offered now plus every built-in key.
     *
     * @return array<int, string>
     */
    public static function channel_keys(): array
    {
        return array_values(array_unique(array_merge(array_keys(self::channels()), array_keys(self::CHANNELS))));
    }

    /**
     * Demo rows are written for Bangladesh. Elsewhere, swap the city, phone numbers, channel and
     * prices so the demo looks like the site's own country.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function localize_demo(array $row): array
    {
        if (self::is_bd()) {
            return $row;
        }
        $city = (string) self::get('city');
        $rate = (float) (self::presets()[self::code()]['demo_rate'] ?? 1);
        $round = static function (int $amount) use ($rate): int {
            $value = $amount * $rate;
            if ($value <= 0) {
                return 0;
            }
            $step = 10 ** max(0, (int) floor(log10($value)) - 1);

            return (int) (round($value / $step) * $step);
        };
        $walk = static function ($value, $key) use (&$walk, $city, $round) {
            if (is_array($value)) {
                $out = [];
                foreach ($value as $k => $v) {
                    $out[$k] = $key === 'prices' && is_numeric($v) ? $round((int) $v) : $walk($v, $k);
                }

                return $out;
            }
            if (!is_string($value)) {
                return $value;
            }
            if (in_array($key, ['phone', 'whatsapp'], true)) {
                return (string) self::get('phone_sample');
            }
            if ($key === 'amount' && is_numeric($value)) {
                return (string) $round((int) $value);
            }
            if ($key === 'channel') {
                return self::default_channel();
            }

            return str_replace(['Dhaka', 'ঢাকা'], $city !== '' ? $city : 'your city', $value);
        };

        return $walk($row, '');
    }

    /**
     * Values the browser needs to format money the same way PHP does.
     *
     * @return array<string, mixed>
     */
    public static function js(): array
    {
        $c = self::current();

        return [
            'symbol' => (string) $c['symbol'],
            'after' => (bool) $c['symbol_after'],
            'sep' => (string) $c['thousands_sep'],
            'group' => (string) $c['grouping'],
            'currency' => (string) $c['currency'],
            'wordEn' => (string) $c['word_en'],
            'wordBn' => (string) $c['word_bn'],
            'city' => (string) $c['city'],
            'channels' => array_map(static fn (array $m): string => $m[0], self::channels()),
        ];
    }

    /**
     * Timezone for dates shown to pilgrims: the preset's zone for Bangladesh, else the site's own.
     */
    public static function timezone(): \DateTimeZone
    {
        $zone = (string) self::get('timezone');
        if (self::is_bd() && $zone !== '') {
            return new \DateTimeZone($zone);
        }

        return wp_timezone();
    }
}
