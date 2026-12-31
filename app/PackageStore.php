<?php
/**
 * The public package, edited by staff.
 *
 * @package Pothik
 */

declare(strict_types=1);

namespace Pothik;

use Pothik\Admin\Screens;
use Pothik\Admin\Settings;

if (!defined('ABSPATH')) {
    exit;
}

final class PackageStore
{
    /** Fields with their own text in each language. */
    private const PROSE = [
        'agency', 'kicker', 'title', 'route', 'group_note',
        'makkah_hotel', 'makkah_similar',
        'madinah_hotel', 'madinah_similar',
        'food_note', 'docs', 'cancel', 'inclusions', 'exclusions', 'itinerary',
        'airline', 'baggage', 'faq',
    ];

    /** Pictures are media library ids, so they mean nothing on another site. */
    public const PICTURES = ['cover_id', 'makkah_photos', 'madinah_photos'];
    private const MAX_PHOTOS = 8;

    /** @var array<int, array<string, mixed>>|null */
    private static ?array $memo = null;

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'agency' => 'Hejazer Kafela',
            'phone' => '01711-000000',
            'whatsapp' => '8801711000000',
            'status' => 'draft',
            'kicker' => 'March group · from Dhaka',
            'title' => '7-day superior Umrah',
            'days' => 7,
            'departure' => '2027-03',
            'is_ramadan' => false,
            'nights_makkah' => 4,
            'nights_madinah' => 2,
            'route' => 'Jeddah first',
            'group_note' => 'Fixed group',
            'makkah_hotel' => 'Dar Al Tawhid Hotel',
            'makkah_similar' => 'or similar',
            'makkah_stars' => '5 star',
            'makkah_meters' => 180,
            'madinah_hotel' => 'Taiba Front Hotel',
            'madinah_similar' => 'or similar',
            'madinah_stars' => '4 star',
            'madinah_meters' => 250,
            'prices' => [
                'quad' => 145000,
                'triple' => 165000,
                'double' => 195000,
                'single' => 275000,
                'child_bed' => 110000,
                'child_nobed' => 85000,
                'infant' => 25000,
            ],
            'food_note' => 'Meals are outside this price.',
            'inclusions' => [
                'Dhaka–Jeddah–Dhaka airfare',
                'Umrah visa',
                'Makkah and Madinah hotels',
                'AC coach, Jeddah–Makkah–Madinah',
                'Ziyarah',
                'Bengali muallim',
                'Travel insurance',
            ],
            'exclusions' => [
                'Meals',
                'Personal expenses',
                'Extra baggage',
                'Passport fee',
            ],
            'itinerary' => [
                'Day 1 — Dhaka to Jeddah. Hotel in Makkah.',
                'Day 2 — Umrah. The rest of the time at the Haram.',
                'Day 3 — Makkah.',
                'Day 4 — Makkah. Afternoon transfer toward Madinah.',
                'Day 5 — Madinah. The Prophet\'s Mosque.',
                'Day 6 — Ziyarah.',
                'Day 7 — Madinah to Jeddah, Dhaka at night.',
            ],
            'docs' => 'Passport photo page, photo, meningitis certificate.',
            'cancel' => 'The deposit holds the seat. The cancellation rule is this sentence: after the deposit, a cancellation follows the agency\'s written terms.',
            'bn' => [
                'agency' => 'হেজাজের কাফেলা',
                'kicker' => 'মার্চ গ্রুপ · ঢাকা থেকে',
                'title' => '৭ দিন সুপিরিয়র উমরা',
                'route' => 'জেদ্দা আগে',
                'group_note' => 'ফিক্সড গ্রুপ',
                'makkah_hotel' => 'হোটেল দার আল তাওহিদ',
                'makkah_similar' => 'অথবা সমমান',
                'makkah_stars' => '৫ তারকা',
                'madinah_hotel' => 'হোটেল তাইবা ফ্রন্ট',
                'madinah_similar' => 'অথবা সমমান',
                'madinah_stars' => '৪ তারকা',
                'food_note' => 'খাবার এই দামের বাইরে।',
                'inclusions' => [
                    'ঢাকা–জেদ্দা–ঢাকা এয়ার টিকিট',
                    'উমরা ভিসা',
                    'মক্কা ও মদিনার হোটেল',
                    'এসি বাস, জেদ্দা–মক্কা–মদিনা',
                    'জিয়ারত',
                    'বাংলা মুয়াল্লিম',
                    'ট্রাভেল ইনস্যুরেন্স',
                ],
                'exclusions' => [
                    'খাবার',
                    'ব্যক্তিগত খরচ',
                    'অতিরিক্ত লাগেজ',
                    'পাসপোর্টের ফি',
                ],
                'itinerary' => [
                    '১ম দিন — ঢাকা থেকে জেদ্দা। মক্কায় হোটেল।',
                    '২য় দিন — উমরা। বাকি সময় হারামে।',
                    '৩য় দিন — মক্কা।',
                    '৪র্থ দিন — মক্কা। বিকেলে মদিনার পথে।',
                    '৫ম দিন — মদিনা। মসজিদে নববী।',
                    '৬ষ্ঠ দিন — জিয়ারত।',
                    '৭ম দিন — মদিনা থেকে জেদ্দা, রাতে ঢাকা।',
                ],
                'docs' => 'পাসপোর্টের ছবির পাতা, ছবি, মেনিনজাইটিসের সনদ।',
                'cancel' => 'ডিপোজিটে সিট ধরা হয়। বাতিলের নিয়ম এই বাক্যই: ডিপোজিটের পর বাতিল হলে এজেন্সির লিখিত শর্ত অনুযায়ী সমন্বয় হবে।',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        if (is_array(self::$memo)) {
            return self::$memo;
        }

        $stored = get_option('pothik_packages', null);
        if (!is_array($stored)) {
            $stored = self::from_legacy();
            update_option('pothik_packages', $stored, false);
        }

        $rows = [];
        foreach ($stored as $row) {
            if (is_array($row)) {
                $rows[] = self::ready($row);
            }
        }
        self::$memo = $rows;

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $id): ?array
    {
        $id = sanitize_key($id);
        foreach (self::all() as $row) {
            if (($row['id'] ?? '') === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function get(): array
    {
        $rows = self::all();
        if ($rows === []) {
            $blank = self::blank();
            $blank['id'] = 'sample';

            return $blank;
        }

        return $rows[0];
    }

    /**
     * Resolve office contact info for a package with fallback to Settings.
     *
     * @param array<string, mixed> $package
     * @return array<string, string>
     */
    public static function contact(array $package = []): array
    {
        $settings = Settings::get_all();
        $is_bn = I18n::is_bn();

        $pkg_phone = trim((string) ($package['phone'] ?? ''));
        $pkg_wa = trim((string) ($package['whatsapp'] ?? ''));

        $pkg_bn = is_array($package['bn'] ?? null) ? $package['bn'] : [];
        $pkg_agency_bn = trim((string) ($pkg_bn['agency'] ?? ''));
        $pkg_agency_en = trim((string) ($package['agency'] ?? ''));

        if ($is_bn) {
            $agency = $pkg_agency_bn !== ''
                ? $pkg_agency_bn
                : ($pkg_agency_en !== '' ? $pkg_agency_en : ($settings['agency_bn'] !== '' ? (string) $settings['agency_bn'] : (string) $settings['agency']));
        } else {
            $agency = $pkg_agency_en !== ''
                ? $pkg_agency_en
                : ($settings['agency'] !== '' ? (string) $settings['agency'] : (string) $settings['agency_bn']);
        }

        $phone = $pkg_phone !== '' ? $pkg_phone : (string) ($settings['phone'] ?? '');
        $whatsapp = $pkg_wa !== '' ? $pkg_wa : (string) ($settings['whatsapp'] ?? '');
        $license = (string) ($settings['license'] ?? '');
        $membership = (string) ($settings['membership'] ?? '');

        $logo_url = (string) ($settings['logo_url'] ?? '');
        if ($logo_url === '' && !empty($settings['logo_id'])) {
            $src = wp_get_attachment_image_src((int) $settings['logo_id'], 'full');
            if (is_array($src) && !empty($src[0])) {
                $logo_url = (string) $src[0];
            }
        }

        return [
            'agency' => $agency,
            'phone' => $phone,
            'phone_href' => Format::phone_href($phone),
            'whatsapp' => $whatsapp,
            'license' => $license,
            'membership' => $membership,
            'logo_url' => $logo_url,
        ];
    }

    /**
     * A new offer starts empty and as draft. Office phone and name fall back to Settings.
     *
     * @return array<string, mixed>
     */
    public static function blank(): array
    {
        $empty = [
            'agency' => '',
            'kicker' => '',
            'title' => '',
            'route' => '',
            'group_note' => '',
            'makkah_hotel' => '',
            'makkah_similar' => '',
            'makkah_stars' => '',
            'madinah_hotel' => '',
            'madinah_similar' => '',
            'madinah_stars' => '',
            'food_note' => '',
            'docs' => '',
            'cancel' => '',
            'inclusions' => [],
            'exclusions' => [],
            'itinerary' => [],
        ];

        return [
            'id' => self::fresh_id(),
            'status' => 'draft',
            'agency' => '',
            'phone' => '',
            'whatsapp' => '',
            'kicker' => '',
            'title' => '',
            'days' => 0,
            'departure' => '',
            'is_ramadan' => false,
            'nights_makkah' => 0,
            'nights_madinah' => 0,
            'route' => '',
            'group_note' => '',
            'makkah_hotel' => '',
            'makkah_similar' => '',
            'makkah_stars' => '',
            'makkah_meters' => 0,
            'madinah_hotel' => '',
            'madinah_similar' => '',
            'madinah_stars' => '',
            'madinah_meters' => 0,
            'prices' => [
                'quad' => 0,
                'triple' => 0,
                'double' => 0,
                'single' => 0,
                'child_bed' => 0,
                'child_nobed' => 0,
                'infant' => 0,
            ],
            'food_note' => '',
            'inclusions' => [],
            'exclusions' => [],
            'itinerary' => [],
            'docs' => '',
            'cancel' => '',
            'bn' => $empty,
        ];
    }

    public static function has_demo(): bool
    {
        foreach (self::all() as $row) {
            if (!empty($row['demo'])) {
                return true;
            }
        }

        return false;
    }

    public static function load_demo(): void
    {
        if (!self::has_demo()) {
            $sample = Country::localize_demo(self::defaults());
            $sample['id'] = self::find('sample') === null ? 'sample' : self::fresh_id();
            $sample['demo'] = true;
            $sample['status'] = 'published';
            self::change(static fn (array $rows): array => array_merge([$sample], $rows));
        }
    }

    public static function remove_demo(): void
    {
        self::change(static fn (array $rows): array => array_filter($rows, static fn (array $row): bool => empty($row['demo'])));
    }

    public static function handle_create(): void
    {
        if (!Access::can('packages', 'edit')) {
            wp_die(esc_html(I18n::t('You do not have permission to view this screen.')));
        }
        check_admin_referer('pothik_new_package');

        $row = self::blank();
        self::change(static function (array $rows) use ($row): array {
            $rows[] = $row;

            return $rows;
        });
        do_action('pothik_package_created', (string) $row['id'], $row);

        wp_safe_redirect(Admin\View::url('pothik-package', ['package' => (string) $row['id']]));
        exit;
    }

    public static function handle_save(): void
    {
        if (!Access::can('packages', 'edit')) {
            wp_die(esc_html(I18n::t('You do not have permission to view this screen.')));
        }
        check_admin_referer('pothik_save_package');

        $post = wp_unslash($_POST);
        $post = is_array($post) ? $post : [];
        $id = sanitize_key((string) ($post['package_id'] ?? ''));
        $seen = isset($post['rev']) && is_scalar($post['rev']) ? absint($post['rev']) : null;
        $result = self::save($id, self::from_post($post), $seen);
        if ($result === 'missing') {
            wp_safe_redirect(admin_url('admin.php?page=pothik-package'));
            exit;
        }

        wp_safe_redirect(Admin\View::url('pothik-package', ['package' => $id, $result === 'conflict' ? 'conflict' : 'updated' => 1]));
        exit;
    }

    /**
     * Save the editor form. $seen is the revision the form was opened with: when somebody else saved the
     * package in the meantime, nothing is overwritten and the typed values wait for this user in unsaved().
     *
     * @param array<string, mixed> $incoming
     * @return string saved, conflict or missing
     */
    public static function save(string $id, array $incoming, ?int $seen = null): string
    {
        $state = 'missing';
        $before = [];
        $after = [];
        self::change(static function (array $rows) use ($id, $incoming, $seen, &$state, &$before, &$after): ?array {
            foreach ($rows as $index => $row) {
                if (($row['id'] ?? '') !== $id) {
                    continue;
                }
                $before = $row;
                $after = self::merge_language($row, $incoming);
                $after['id'] = $id;
                self::keep_slug($after, $row, $rows);
                // A sample the office has edited is theirs now, so "Remove demo" leaves it alone.
                $after['demo'] = false;
                if ($seen !== null && $seen !== $row['rev']) {
                    $state = 'conflict';

                    return null;
                }
                $state = 'saved';
                $after['rev'] = $row['rev'] + 1;
                $rows[$index] = $after;

                return $rows;
            }

            return null;
        });

        if ($state === 'conflict') {
            set_transient(self::unsaved_key($id), $after, HOUR_IN_SECONDS);
        } elseif ($state === 'saved') {
            delete_transient(self::unsaved_key($id));
            do_action('pothik_package_saved', $id, $before, $after);
        }

        return $state;
    }

    /**
     * What this user typed when their save met a newer version, ready to be saved over it.
     *
     * @return array<string, mixed>|null
     */
    public static function unsaved(string $id): ?array
    {
        $current = self::find($id);
        $typed = get_transient(self::unsaved_key($id));
        if ($current === null || !is_array($typed)) {
            return null;
        }
        $typed['rev'] = $current['rev'];

        return self::ready($typed);
    }

    private static function unsaved_key(string $id): string
    {
        return 'pothik_unsaved_' . get_current_user_id() . '_' . $id;
    }

    public static function handle_delete(): void
    {
        if (!Access::can('packages', 'edit')) {
            wp_die(esc_html(I18n::t('You do not have permission to view this screen.')));
        }
        check_admin_referer('pothik_delete_package');

        $id = isset($_POST['package_id']) ? sanitize_key(wp_unslash((string) $_POST['package_id'])) : '';
        $done = self::delete($id);

        wp_safe_redirect(Admin\View::url('pothik-package', $done ? ['trashed' => 1] : []));
        exit;
    }

    public static function handle_copy(): void
    {
        if (!Access::can('packages', 'edit')) {
            wp_die(esc_html(I18n::t('You do not have permission to view this screen.')));
        }
        check_admin_referer('pothik_copy_package');

        $post = wp_unslash($_POST);
        $post = is_array($post) ? $post : [];
        $id = sanitize_key((string) ($post['package_id'] ?? ''));
        $copy = self::duplicate($id);
        if ($copy === null) {
            wp_safe_redirect(self::copy_back($post, ''));
            exit;
        }

        wp_safe_redirect(self::copy_back($post, (string) $copy['id']));
        exit;
    }

    public static function handle_toggle_status(): void
    {
        if (!Access::can('packages', 'edit')) {
            wp_die(esc_html(I18n::t('You do not have permission to view this screen.')));
        }
        check_admin_referer('pothik_toggle_package_status');

        $id = isset($_POST['package_id']) ? sanitize_key(wp_unslash((string) $_POST['package_id'])) : '';
        self::toggle_status($id);

        $back = isset($_POST['back']) ? sanitize_key(wp_unslash((string) $_POST['back'])) : 'pothik-package';
        wp_safe_redirect(admin_url('admin.php?page=' . $back . '&updated=1'));
        exit;
    }

    public static function ajax_toggle_status(): void
    {
        check_ajax_referer('pothik_admin', 'nonce');
        if (!Access::can('packages', 'edit')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        $id = isset($_POST['package_id']) ? sanitize_key(wp_unslash((string) $_POST['package_id'])) : '';
        $new_status = self::toggle_status($id);
        if ($new_status === '') {
            wp_send_json_error(['message' => 'Package not found'], 404);
        }

        wp_send_json_success([
            'id' => $id,
            'status' => $new_status,
            'live' => ($new_status === 'published'),
            'label' => I18n::t($new_status === 'published' ? 'Published' : 'Draft'),
        ]);
    }

    /**
     * Publish a draft or take a published package back to draft. Returns the new status, or '' without such a package.
     */
    public static function toggle_status(string $id): string
    {
        $old_status = '';
        $new_status = '';
        self::change(static function (array $rows) use ($id, &$old_status, &$new_status): ?array {
            foreach ($rows as $index => $row) {
                if (($row['id'] ?? '') === $id) {
                    $old_status = $row['status'];
                    $new_status = $old_status === 'published' ? 'draft' : 'published';
                    $rows[$index]['status'] = $new_status;
                    $rows[$index]['rev'] = $row['rev'] + 1;
                    self::keep_slug($rows[$index], $row, $rows);

                    return $rows;
                }
            }

            return null;
        });
        if ($new_status !== '') {
            do_action('pothik_package_status_changed', $id, $old_status, $new_status);
        }

        return $new_status;
    }

    public static function ajax_delete(): void
    {
        check_ajax_referer('pothik_admin', 'nonce');
        if (!Access::can('packages', 'edit')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        $id = isset($_POST['package_id']) ? sanitize_key(wp_unslash((string) $_POST['package_id'])) : '';
        if (!self::delete($id)) {
            wp_send_json_error(['message' => 'Package not deleted'], 404);
        }

        wp_send_json_success(['id' => $id]);
    }

    /**
     * Take a package out of the list and keep a copy in the trash. The demo package is not kept.
     */
    public static function delete(string $id): bool
    {
        $before = null;
        self::change(static function (array $rows) use ($id, &$before): ?array {
            foreach ($rows as $index => $row) {
                if (($row['id'] ?? '') !== $id) {
                    continue;
                }
                if (empty($row['demo']) && !Trash::put('package', $id, I18n::field($row, 'title'), $row)) {
                    return null;
                }
                $before = $row;
                unset($rows[$index]);

                return $rows;
            }

            return null;
        });
        if ($before === null) {
            return false;
        }
        do_action('pothik_package_deleted', $id, $before);

        return true;
    }

    /**
     * Put a deleted package back. Trash calls this.
     *
     * @param array<string, mixed> $row
     */
    public static function restore(array $row): bool
    {
        $row = self::ready($row);
        $done = false;
        self::change(static function (array $rows) use ($row, &$done): ?array {
            if (in_array($row['id'], array_column($rows, 'id'), true)) {
                return null;
            }
            $done = true;
            $row['slug'] = $row['slug'] === '' ? '' : self::free_slug($row['slug'], $row['id'], $rows);
            $rows[] = $row;

            return $rows;
        });

        return $done;
    }

    /**
     * Add packages from a backup. A package whose id is already here stays as it is.
     *
     * @param array<int, mixed> $incoming
     * @return array{added: int, skipped: int}
     */
    public static function import(array $incoming): array
    {
        $added = [];
        $skipped = 0;
        self::change(static function (array $rows) use ($incoming, &$added, &$skipped): array {
            $used = array_flip(array_column($rows, 'id'));
            foreach ($incoming as $raw) {
                $row = is_array($raw) ? self::clean($raw) : null;
                if ($row === null || isset($used[$row['id']])) {
                    $skipped++;
                    continue;
                }
                $used[$row['id']] = true;
                $row['slug'] = $row['slug'] === '' ? '' : self::free_slug($row['slug'], $row['id'], $rows);
                $added[] = $row;
                $rows[] = $row;
            }

            return $rows;
        });
        foreach ($added as $row) {
            do_action('pothik_package_created', (string) $row['id'], $row);
        }

        return ['added' => count($added), 'skipped' => $skipped];
    }

    /**
     * A package from a file, cleaned by the same rules as the editor form.
     *
     * @param array<string, mixed> $raw
     * @return array<string, mixed>|null
     */
    private static function clean(array $raw): ?array
    {
        $id = is_string($raw['id'] ?? null) ? substr(sanitize_key($raw['id']), 0, 50) : '';
        if ($id === '') {
            return null;
        }
        $form = static function (array $source): array {
            $post = array_filter($source, 'is_scalar');
            foreach (['inclusions', 'exclusions', 'itinerary'] as $key) {
                $post[$key] = implode("\n", array_filter(is_array($source[$key] ?? null) ? $source[$key] : [], 'is_scalar'));
            }
            foreach (is_array($source['prices'] ?? null) ? $source['prices'] : [] as $key => $price) {
                $post['price_' . $key] = is_scalar($price) ? (string) (int) $price : '';
            }

            return self::from_post($post);
        };
        $row = $form($raw);
        $bn = $form(is_array($raw['bn'] ?? null) ? $raw['bn'] : []);
        $row['bn'] = array_filter(
            array_intersect_key($bn, array_flip(self::PROSE)),
            static fn ($value): bool => $value !== '' && $value !== []
        );
        $row['id'] = $id;
        foreach (self::PICTURES as $key) {
            unset($row[$key]);
        }

        /**
         * A cleaned package from a backup, for add-ons that keep their own fields in it.
         *
         * @param array<string, mixed> $row
         * @param array<string, mixed> $raw As it is in the file. Clean anything taken from it.
         */
        return self::ready((array) apply_filters('pothik_import_package', $row, $raw));
    }

    public static function ajax_copy(): void
    {
        check_ajax_referer('pothik_admin', 'nonce');
        if (!Access::can('packages', 'edit')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        $id = isset($_POST['package_id']) ? sanitize_key(wp_unslash((string) $_POST['package_id'])) : '';
        $copy = self::duplicate($id);
        if ($copy === null) {
            wp_send_json_error(['message' => 'Package not found'], 404);
        }

        ob_start();
        Screens::package_card($copy);
        $card_html = ob_get_clean();

        wp_send_json_success([
            'id' => $copy['id'],
            'html' => $card_html,
        ]);
    }

    /**
     * The package at a web address: its present name, its id, or a name it had before.
     *
     * @return array<string, mixed>|null
     */
    public static function by_slug(string $slug): ?array
    {
        $old = null;
        foreach (self::all() as $row) {
            if ($slug !== '' && ($row['slug'] === $slug || $row['id'] === $slug)) {
                return $row;
            }
            if ($old === null && in_array($slug, $row['old_slugs'], true)) {
                $old = $row;
            }
        }

        return $old;
    }

    /**
     * Settle the address of a package that is being saved. It is made from the English name when the package is
     * first published and then stays, whatever happens to the name; an address that was typed replaces it.
     *
     * @param array<string, mixed>             $after
     * @param array<string, mixed>             $before
     * @param array<int, array<string, mixed>> $rows
     */
    private static function keep_slug(array &$after, array $before, array $rows): void
    {
        $slug = (string) ($after['slug'] ?? '');
        if ($slug === '') {
            $slug = (string) $before['slug'];
        }
        if ($slug === '' && $after['status'] === 'published') {
            $slug = self::slug((string) ($after['title'] ?? ''));
        }
        if ($slug !== '' && $slug !== $before['slug']) {
            $slug = self::free_slug($slug, (string) $after['id'], $rows);
        }
        $after['slug'] = $slug;
        $old = $before['old_slugs'];
        if ($before['slug'] !== '' && $before['slug'] !== $slug) {
            $old[] = $before['slug'];
        }
        $after['old_slugs'] = array_slice(array_values(array_diff($old, [$slug])), -10);
    }

    /**
     * Latin letters, digits and hyphens. A name in another script gives '', and the id is the address then.
     */
    private static function slug(string $text): string
    {
        $slug = sanitize_title($text);

        return str_contains($slug, '%') ? '' : trim(substr((string) preg_replace('/[^a-z0-9-]+/', '-', $slug), 0, 60), '-');
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private static function free_slug(string $slug, string $id, array $rows): string
    {
        $used = [];
        foreach ($rows as $row) {
            if ($row['id'] !== $id) {
                $used[$row['id']] = true;
                $used[$row['slug']] = true;
            }
        }
        $free = $slug;
        for ($i = 2; isset($used[$free]) || Front\PackagePage::page_at($free); $i++) {
            $free = $slug . '-' . $i;
        }

        return $free;
    }

    /**
     * A draft copy of a package, added to the list.
     *
     * @return array<string, mixed>|null
     */
    public static function duplicate(string $id): ?array
    {
        $copy = self::find($id);
        if ($copy === null) {
            return null;
        }
        $copy['id'] = self::fresh_id();
        $copy['status'] = 'draft';
        $copy['demo'] = false;
        $copy['rev'] = 0;
        $copy['slug'] = '';
        $copy['old_slugs'] = [];
        $copy['title'] = self::copied_title((string) ($copy['title'] ?? ''), ' copy');
        $bn = is_array($copy['bn'] ?? null) ? $copy['bn'] : [];
        if (isset($bn['title']) && is_string($bn['title'])) {
            $bn['title'] = self::copied_title($bn['title'], ' কপি');
        }
        $copy['bn'] = $bn;
        self::change(static function (array $rows) use ($copy): array {
            $rows[] = $copy;

            return $rows;
        });
        do_action('pothik_package_created', (string) $copy['id'], $copy);

        return $copy;
    }

    /**
     * English stays on the root fields. Bangla lives under bn.
     * In bn mode, only save keys that have non-empty values differing from English root.
     *
     * @param array<string, mixed> $current
     * @param array<string, mixed> $incoming
     * @return array<string, mixed>
     */
    private static function merge_language(array $current, array $incoming): array
    {
        $neutral = ['phone', 'whatsapp', 'days', 'nights_makkah', 'nights_madinah', 'makkah_meters', 'madinah_meters', 'makkah_stars', 'madinah_stars', 'prices', 'status', 'departure', 'is_ramadan',
            'type', 'flight_type', 'cover_id', 'makkah_photos', 'madinah_photos', 'makkah_map', 'madinah_map', 'slug'];

        if (I18n::lang() === 'bn') {
            $bn = is_array($current['bn'] ?? null) ? $current['bn'] : [];
            // One star rating for both languages.
            unset($bn['makkah_stars'], $bn['madinah_stars']);
            foreach (self::PROSE as $key) {
                if (in_array($key, ['inclusions', 'exclusions', 'itinerary'], true)) {
                    $submitted = (array) ($incoming[$key] ?? []);
                    $root = (array) ($current[$key] ?? []);
                    if (!empty($submitted) && $submitted !== $root) {
                        $bn[$key] = $submitted;
                    } else {
                        unset($bn[$key]);
                    }
                } else {
                    $submitted = trim((string) ($incoming[$key] ?? ''));
                    $root = trim((string) ($current[$key] ?? ''));
                    if ($submitted !== '' && $submitted !== $root) {
                        $bn[$key] = $submitted;
                    } else {
                        unset($bn[$key]);
                    }
                }
            }
            $current['bn'] = $bn;
            foreach ($neutral as $key) {
                if (isset($incoming[$key])) {
                    $current[$key] = $incoming[$key];
                }
            }

            return $current;
        }

        $bn = is_array($current['bn'] ?? null) ? $current['bn'] : [];
        unset($bn['makkah_stars'], $bn['madinah_stars']);
        $incoming['bn'] = $bn;

        // Keep values an add-on stored on the package.
        return array_merge($current, $incoming);
    }

    /**
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    private static function from_post(array $post): array
    {
        $base = self::defaults();
        $text = static function (string $key, int $limit) use ($post): string {
            $value = isset($post[$key]) ? sanitize_text_field((string) $post[$key]) : '';

            return mb_substr($value, 0, $limit);
        };
        $stars = static fn (string $key): string => in_array($text($key, 40), ['', '0'], true) ? '' : $text($key, 40);
        $number = static fn (string $key): int => isset($post[$key]) ? absint(Format::digits((string) $post[$key])) : 0;
        $lines = static function (string $key) use ($post): array {
            $raw = isset($post[$key]) ? sanitize_textarea_field((string) $post[$key]) : '';
            $rows = preg_split('/\r\n|\r|\n/', $raw) ?: [];
            $clean = [];
            foreach ($rows as $row) {
                $row = trim($row);
                if ($row !== '') {
                    $clean[] = mb_substr($row, 0, 180);
                }
            }

            return array_slice($clean, 0, 45);
        };

        $prices = [];
        foreach (array_keys($base['prices']) as $key) {
            $prices[$key] = isset($post['price_' . $key]) ? Format::amount((string) $post['price_' . $key]) : 0;
        }

        $status = isset($post['status']) && in_array($post['status'], ['draft', 'published'], true)
            ? (string) $post['status']
            : 'draft';
        $departure = isset($post['departure']) ? sanitize_text_field((string) $post['departure']) : '';
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $departure) !== 1) {
            $departure = '';
        }
        $photos = static fn (string $key): array => array_slice(
            array_values(array_unique(array_filter(array_map('absint', explode(',', $text($key, 200)))))),
            0,
            self::MAX_PHOTOS
        );
        $map = static fn (string $key): string => isset($post[$key]) ? mb_substr(esc_url_raw(trim((string) $post[$key]), ['https', 'http']), 0, 500) : '';

        return [
            'type' => $text('type', 10) === 'hajj' ? 'hajj' : 'umrah',
            'slug' => self::slug($text('slug', 120)),
            'cover_id' => $number('cover_id'),
            'makkah_photos' => $photos('makkah_photos'),
            'madinah_photos' => $photos('madinah_photos'),
            'makkah_map' => $map('makkah_map'),
            'madinah_map' => $map('madinah_map'),
            'flight_type' => in_array($text('flight_type', 10), ['direct', 'transit'], true) ? $text('flight_type', 10) : '',
            'airline' => $text('airline', 80),
            'baggage' => $text('baggage', 120),
            'faq' => mb_substr(isset($post['faq']) ? sanitize_textarea_field((string) $post['faq']) : '', 0, 5000),
            'status' => $status,
            'departure' => $departure,
            'is_ramadan' => !empty($post['is_ramadan']),
            'agency' => $text('agency', 80),
            'phone' => $text('phone', 40),
            'whatsapp' => $text('whatsapp', 20),
            'kicker' => $text('kicker', 80),
            'title' => $text('title', 120),
            'days' => $number('days'),
            'nights_makkah' => $number('nights_makkah'),
            'nights_madinah' => $number('nights_madinah'),
            'route' => $text('route', 80),
            'group_note' => $text('group_note', 80),
            'makkah_hotel' => $text('makkah_hotel', 120),
            'makkah_similar' => $text('makkah_similar', 40),
            'makkah_stars' => $stars('makkah_stars'),
            'makkah_meters' => $number('makkah_meters'),
            'madinah_hotel' => $text('madinah_hotel', 120),
            'madinah_similar' => $text('madinah_similar', 40),
            'madinah_stars' => $stars('madinah_stars'),
            'madinah_meters' => $number('madinah_meters'),
            'prices' => $prices,
            'food_note' => $text('food_note', 160),
            'inclusions' => $lines('inclusions'),
            'exclusions' => $lines('exclusions'),
            'itinerary' => $lines('itinerary'),
            'docs' => $text('docs', 200),
            'cancel' => mb_substr(isset($post['cancel']) ? sanitize_textarea_field((string) $post['cancel']) : '', 0, 400),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function from_legacy(): array
    {
        $stored = get_option('pothik_package', null);
        if (!is_array($stored) || $stored === []) {
            return [];
        }

        $row = array_replace_recursive(self::blank(), $stored);
        $row['id'] = 'sample';
        $row['status'] = 'draft';

        return [$row];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function ready(array $row): array
    {
        $id = sanitize_key((string) ($row['id'] ?? ''));
        $row['id'] = $id !== '' ? $id : 'sample';
        $row['status'] = in_array($row['status'] ?? '', ['draft', 'published'], true) ? $row['status'] : 'draft';
        $departure = (string) ($row['departure'] ?? '');
        $row['departure'] = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $departure) === 1 ? $departure : '';
        $row['is_ramadan'] = !empty($row['is_ramadan']);
        $row['demo'] = !empty($row['demo']);
        $row['rev'] = absint($row['rev'] ?? 0);
        $row['type'] = ($row['type'] ?? '') === 'hajj' ? 'hajj' : 'umrah';
        $row['flight_type'] = in_array($row['flight_type'] ?? '', ['direct', 'transit'], true) ? $row['flight_type'] : '';
        $row['cover_id'] = absint($row['cover_id'] ?? 0);
        foreach (['makkah_photos', 'madinah_photos'] as $key) {
            $row[$key] = array_values(array_filter(array_map('absint', is_array($row[$key] ?? null) ? $row[$key] : [])));
        }
        foreach (['airline', 'baggage', 'faq', 'makkah_map', 'madinah_map', 'slug'] as $key) {
            $row[$key] = is_string($row[$key] ?? null) ? $row[$key] : '';
        }
        $row['old_slugs'] = array_values(array_filter(is_array($row['old_slugs'] ?? null) ? $row['old_slugs'] : [], 'is_string'));
        $row['days'] = min(365, absint($row['days'] ?? 0));
        $row['nights_makkah'] = min(365, absint($row['nights_makkah'] ?? 0));
        $row['nights_madinah'] = min(365, absint($row['nights_madinah'] ?? 0));
        $row['makkah_meters'] = absint($row['makkah_meters'] ?? 0);
        $row['madinah_meters'] = absint($row['madinah_meters'] ?? 0);
        $prices = is_array($row['prices'] ?? null) ? $row['prices'] : [];
        $clean = [];
        foreach (['quad', 'triple', 'double', 'single', 'child_bed', 'child_nobed', 'infant'] as $key) {
            $clean[$key] = absint($prices[$key] ?? 0);
        }
        $row['prices'] = $clean;
        if (!is_array($row['bn'] ?? null)) {
            $row['bn'] = [];
        }
        foreach (['inclusions', 'exclusions', 'itinerary'] as $key) {
            $row[$key] = is_array($row[$key] ?? null) ? array_values($row[$key]) : [];
        }

        return $row;
    }

    private static function copied_title(string $title, string $suffix): string
    {
        $title = trim($title);
        if ($title === '' || str_ends_with($title, $suffix)) {
            return $title;
        }

        return mb_substr($title . $suffix, 0, 120);
    }

    /**
     * @param array<string, mixed> $post
     */
    private static function copy_back(array $post, string $id): string
    {
        $back = sanitize_key((string) ($post['back'] ?? ''));
        if ($id !== '' && $back === 'edit') {
            return Admin\View::url('pothik-package', ['package' => $id]);
        }
        if ($back === 'pothik') {
            return Admin\View::url('pothik', ['updated' => 1]);
        }

        return Admin\View::url('pothik-package', ['updated' => 1]);
    }

    private static function fresh_id(): string
    {
        $used = [];
        foreach (self::all() as $row) {
            $used[(string) ($row['id'] ?? '')] = true;
        }
        do {
            $id = strtolower(wp_generate_password(8, false, false));
            $id = preg_replace('/[^a-z0-9]/', '', $id) ?? '';
        } while ($id === '' || isset($used[$id]));

        return $id;
    }

    /**
     * Change the package list. All packages live in one option, so two people saving at the same moment would
     * each write the whole list and one change would be lost. A database lock makes them take turns, and the
     * list is read again inside the lock. The callback returns the new list, or null to leave it as it is.
     * Without lock support in the database the change still runs, on the freshly read list.
     *
     * @param callable(array<int, array<string, mixed>>): (array<int, array<string, mixed>>|null) $edit
     */
    private static function change(callable $edit): void
    {
        global $wpdb;
        $lock = 'pothik_' . md5(DB_NAME . $wpdb->prefix . 'packages');
        // phpcs:disable WordPress.DB.DirectDatabaseQuery -- a named lock, not a table query.
        $locked = (string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 10)', $lock)) === '1';
        try {
            self::$memo = null;
            wp_cache_delete('pothik_packages', 'options');
            wp_cache_delete('alloptions', 'options');
            $rows = $edit(self::all());
            if ($rows !== null) {
                update_option('pothik_packages', array_values($rows), false);
            }
        } finally {
            self::$memo = null;
            if ($locked) {
                $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
            }
        }
        // phpcs:enable WordPress.DB.DirectDatabaseQuery
    }
}
