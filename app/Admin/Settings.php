<?php
/**
 * Settings and maintenance screen.
 *
 * @package Pothik
 */

declare(strict_types=1);

namespace Pothik\Admin;

use Pothik\Front\PackagePage;
use Pothik\I18n;

if (!defined('ABSPATH')) {
    exit;
}

final class Settings
{
    /**
     * Alias for get_all() for convenience and backwards-compatibility.
     *
     * @return array<string, mixed>
     */
    public static function get(): array
    {
        return self::get_all();
    }

    /**
     * Whitelist and return all settings merged with defaults.
     *
     * @return array<string, mixed>
     */
    public static function get_all(): array
    {
        $defaults = [
            'agency' => 'Hejazer Kafela',
            'agency_bn' => 'হেজাজের কাফেলা',
            'phone' => '',
            'whatsapp' => '',
            'license' => '',
            'membership' => '',
            'logo_id' => 0,
            'logo_url' => '',
            'notification_emails' => (string) get_option('admin_email', ''),
            'country_code' => (string) \Pothik\Country::get('dial'),
            'country' => '',
            'currency' => '',
            'symbol' => '',
            'symbol_after' => '',
            'thousands_sep' => '',
            'grouping' => '',
            'channels' => '',
            'city' => '',
            'rate_limit' => 5,
            'keep_months' => 0,
            'hide_past' => 0,
            'delete_on_uninstall' => false,
        ];

        $saved = get_option('pothik_settings', []);
        if (!is_array($saved)) {
            return $defaults;
        }

        $all = array_merge($defaults, $saved);
        // Older versions filled these in as an example, and saving the form stored them. They are nobody's
        // office, so visitors must not be sent there.
        if ($all['phone'] === '01711-000000') {
            $all['phone'] = '';
        }
        if ($all['whatsapp'] === '8801711000000') {
            $all['whatsapp'] = '';
        }

        return $all;
    }

    /**
     * Register settings in WordPress settings API.
     */
    public static function register_settings(): void
    {
        register_setting('pothik_settings_group', 'pothik_settings', [
            'type' => 'array',
            'sanitize_callback' => [self::class, 'sanitize'],
            'default' => self::get_all(),
        ]);
    }

    /**
     * Sanitize settings fields with whitelisted keys.
     *
     * @param mixed $input
     * @return array<string, mixed>
     */
    public static function sanitize(mixed $input): array
    {
        if (!is_array($input)) {
            return [];
        }

        $clean = [];

        // Agency details
        $clean['agency'] = isset($input['agency']) ? sanitize_text_field((string) $input['agency']) : '';
        $clean['agency_bn'] = isset($input['agency_bn']) ? sanitize_text_field((string) $input['agency_bn']) : '';
        $clean['phone'] = isset($input['phone']) ? sanitize_text_field((string) $input['phone']) : '';
        $clean['whatsapp'] = isset($input['whatsapp']) ? sanitize_text_field((string) $input['whatsapp']) : '';
        $clean['license'] = isset($input['license']) ? sanitize_text_field((string) $input['license']) : '';
        $clean['membership'] = isset($input['membership']) ? sanitize_text_field((string) $input['membership']) : '';

        // Country and money. An empty value means "use the country preset".
        $country = isset($input['country']) ? strtoupper(sanitize_key((string) $input['country'])) : '';
        $clean['country'] = isset(\Pothik\Country::presets()[$country]) ? $country : '';
        $currency = isset($input['currency']) ? strtoupper((string) preg_replace('/[^A-Za-z]/', '', (string) $input['currency'])) : '';
        $clean['currency'] = strlen($currency) === 3 ? $currency : '';
        $clean['symbol'] = isset($input['symbol']) ? mb_substr(sanitize_text_field((string) $input['symbol']), 0, 6) : '';
        $after = isset($input['symbol_after']) ? (string) $input['symbol_after'] : '';
        $clean['symbol_after'] = in_array($after, ['0', '1'], true) ? $after : '';
        $sep = isset($input['thousands_sep']) ? (string) $input['thousands_sep'] : '';
        $clean['thousands_sep'] = in_array($sep, [',', '.', ' ', "'"], true) ? $sep : '';
        $grouping = isset($input['grouping']) ? sanitize_key((string) $input['grouping']) : '';
        $clean['grouping'] = in_array($grouping, ['lakh', 'intl'], true) ? $grouping : '';
        $clean['channels'] = isset($input['channels']) ? mb_substr(sanitize_text_field((string) $input['channels']), 0, 200) : '';
        $clean['city'] = isset($input['city']) ? mb_substr(sanitize_text_field((string) $input['city']), 0, 60) : '';

        // Logo
        $clean['logo_id'] = isset($input['logo_id']) ? absint($input['logo_id']) : 0;
        $clean['logo_url'] = isset($input['logo_url']) ? esc_url_raw((string) $input['logo_url']) : '';

        // Notification emails
        $raw_emails = isset($input['notification_emails']) ? sanitize_text_field((string) $input['notification_emails']) : '';
        $emails = array_filter(
            array_map('trim', explode(',', str_replace(["\r", "\n", ';'], ',', $raw_emails))),
            static fn (string $e): bool => (bool) is_email($e)
        );
        $clean['notification_emails'] = implode(', ', $emails);

        // Country code
        $preset_cc = (string) (\Pothik\Country::presets()[$clean['country'] !== '' ? $clean['country'] : \Pothik\Country::code()]['dial'] ?? '');
        $cc = isset($input['country_code']) ? (string) preg_replace('/\D+/', '', (string) $input['country_code']) : $preset_cc;
        $clean['country_code'] = ($cc !== '' && strlen($cc) <= 5) ? $cc : $preset_cc;

        // Rate limit
        $limit = isset($input['rate_limit']) ? absint($input['rate_limit']) : 5;
        $clean['rate_limit'] = ($limit > 0 && $limit <= 100) ? $limit : 5;

        $clean['hide_past'] = !empty($input['hide_past']) ? 1 : 0;

        // How long inquiries are kept, in months. 0 keeps them.
        $keep = isset($input['keep_months']) ? absint($input['keep_months']) : 0;
        $clean['keep_months'] = in_array($keep, \Pothik\Privacy::KEEP_MONTHS, true) ? $keep : 0;

        // Delete on uninstall
        $clean['delete_on_uninstall'] = !empty($input['delete_on_uninstall']);

        return $clean;
    }

    public static function render(): void
    {
        if (!\Pothik\Access::can('settings', 'view')) {
            \Pothik\Access::deny();
        }
        $settings = self::get_all();

        $page_id = (int) get_option('pothik_page_id');
        $page_exists = $page_id > 0 && get_post_status($page_id) !== false;
        $page_status = $page_exists ? (string) get_post_status($page_id) : 'missing';
        $page_url = $page_exists ? PackagePage::url() : '';
        $packages = \Pothik\PackageStore::all();

        Chrome::open('Settings', 'Agency details, notifications, the public page and plugin data.');
        Chrome::saved();

        if (View::arg('recreated') !== '') {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(I18n::t('Package page has been recreated.')) . '</p></div>';
        }

        echo '<section class="screen" data-screen="settings">';
        echo '<div class="st pk-st">';

        // Left Navigation
        echo '<nav class="st-nav pk-st-nav" id="stNav">';
        echo '<button type="button" class="on" data-p="agency"><span class="kpi-ico"><svg class="i"><use href="#i-home"/></svg></span><span>' . esc_html(I18n::t('Agency')) . '<small>' . esc_html(I18n::t('Name, phone, logo')) . '</small></span></button>';
        echo '<button type="button" data-p="notify"><span class="kpi-ico"><svg class="i"><use href="#i-mail"/></svg></span><span>' . esc_html(I18n::t('Notifications')) . '<small>' . esc_html(I18n::t('Email & spam guard')) . '</small></span></button>';
        echo '<button type="button" data-p="page"><span class="kpi-ico"><svg class="i"><use href="#i-globe"/></svg></span><span>' . esc_html(I18n::t('Public page')) . '<small>' . esc_html(I18n::t('Page & shortcodes')) . '</small></span></button>';
        echo '<button type="button" data-p="data"><span class="kpi-ico"><svg class="i"><use href="#i-db"/></svg></span><span>' . esc_html(I18n::t('Data')) . '<small>' . esc_html(I18n::t('Demo & uninstall')) . '</small></span></button>';
        echo '</nav>';

        // Right Panes
        echo '<div>';

        // MAIN FORM wrapping Agency, Notifications, and Data
        echo '<form id="stForm" class="pk-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '" data-pk-dirty>';
        echo '<input type="hidden" name="action" value="pothik_save_settings">';
        wp_nonce_field('pothik_save_settings');

        // Pane 1: Agency
        echo '<div class="st-pane pk-st-pane" data-pane="agency">';
        echo '<div class="card pk-card">';
        echo '<div class="card-head pk-card-head"><h3>' . esc_html(I18n::t('Agency details')) . '</h3><span class="sub">' . esc_html(I18n::t('Used on packages, receipts and the WhatsApp button')) . '</span></div>';
        echo '<div class="card-pad pk-card-pad">';
        echo '<div class="fgrid pk-fgrid">';
        echo '<label class="field pk-field"><span>' . esc_html(I18n::t('Agency name · English')) . '</span><input name="agency" value="' . esc_attr((string) $settings['agency']) . '" placeholder="Hejazer Kafela"></label>';
        echo '<label class="field pk-field"><span>' . esc_html(I18n::t('Agency name · বাংলা')) . '</span><input name="agency_bn" value="' . esc_attr((string) $settings['agency_bn']) . '" placeholder="পথিক উমরা"></label>';
        echo '<label class="field pk-field"><span>' . esc_html(I18n::t('Office phone')) . '</span><input name="phone" value="' . esc_attr((string) $settings['phone']) . '" placeholder="01711-000000"></label>';
        echo '<label class="field pk-field"><span>' . esc_html(I18n::t('WhatsApp')) . ' <em>' . esc_html(I18n::t('with country code')) . '</em></span><div class="affix pk-affix"><i>+</i><input name="whatsapp" value="' . esc_attr((string) $settings['whatsapp']) . '" placeholder="8801711000000"></div></label>';
        echo '<label class="field pk-field span pk-span"><span>' . esc_html(I18n::t('Hajj / Umrah license number')) . '</span><input name="license" value="' . esc_attr((string) $settings['license']) . '" placeholder="e.g. HL-1234"></label>';
        echo '<label class="field pk-field span pk-span"><span>' . esc_html(I18n::t('Association membership')) . ' <em>' . esc_html(I18n::t('Optional')) . '</em></span><input name="membership" value="' . esc_attr((string) $settings['membership']) . '" placeholder="' . esc_attr(I18n::t('e.g. HAAB 0123 · ATAB 4567')) . '"></label>';
        echo '</div>'; // .fgrid

        // Logo Dropzone Card
        $logo_url = (string) $settings['logo_url'];
        $has_logo = !empty($logo_url);
        echo '<div class="field pk-field logo-field"><span>' . esc_html(I18n::t('Logo')) . '</span></div>';
        echo '<input type="hidden" name="logo_id" id="logoIdInput" value="' . esc_attr((string) $settings['logo_id']) . '">';
        echo '<input type="hidden" name="logo_url" id="logoUrlInput" value="' . esc_url($logo_url) . '">';

        echo '<div class="drop pk-drop" id="drop">';
        echo '<div class="logo-prev pk-logo-prev">';
        if ($has_logo) {
            echo '<img id="pk-logo-preview" src="' . esc_url($logo_url) . '" alt="Logo">';
            echo '<svg class="i lg" id="pk-logo-fallback" hidden><use href="#i-pin"/></svg>';
        } else {
            echo '<svg class="i lg" id="pk-logo-fallback"><use href="#i-pin"/></svg>';
            echo '<img id="pk-logo-preview" src="" alt="Logo" hidden>';
        }
        echo '</div>'; // .logo-prev
        echo '<div class="drop-meta"><b>' . esc_html(I18n::t('Drop your logo here or click to choose')) . '</b><div class="sub">' . esc_html(I18n::t('PNG or SVG, square works best. Opens the Media Library.')) . '</div></div>';
        echo '<svg class="i lg drop-ico"><use href="#i-upload"/></svg>';
        echo '</div>'; // #drop

        echo '<button type="button" class="btn pk-btn-ghost btn-ghost btn-sm btn-remove-logo" id="removeLogoBtn"' . ($has_logo ? '' : ' hidden') . '>' . esc_html(I18n::t('Remove logo')) . '</button>';
        echo '</div>'; // .card-pad
        echo '</div>'; // .card
        self::render_money($settings);
        echo '</div>'; // Pane 1

        // Pane 2: Notifications
        echo '<div class="st-pane pk-st-pane" data-pane="notify" hidden>';
        echo '<div class="card pk-card">';
        echo '<div class="card-head pk-card-head"><h3>' . esc_html(I18n::t('New inquiry email')) . '</h3><button type="button" class="btn pk-btn pk-btn-ghost btn-ghost btn-sm" id="testEmailBtn"><svg class="i sm"><use href="#i-mail"/></svg>' . esc_html(I18n::t('Send test')) . '</button></div>';
        echo '<div class="card-pad pk-card-pad">';
        echo '<div class="field pk-field"><span>' . esc_html(I18n::t('Send to')) . '</span>';
        echo '<div class="tags pk-tags" data-tags="mail"><input placeholder="' . esc_attr(I18n::t('Add email and press Enter')) . '"></div>';
        echo '<input type="hidden" name="notification_emails" id="notificationEmailsInput" value="' . esc_attr((string) $settings['notification_emails']) . '">';
        echo '</div>'; // .field
        echo '</div>'; // .card-pad

        echo '<div class="set-row pk-set-row">';
        echo '<div><b>' . esc_html(I18n::t('Default country code')) . '</b><span class="sub">' . esc_html(\Pothik\Country::is_bd() ? I18n::t('Used when a pilgrim types 017… without +880') : sprintf(I18n::t('Used when a pilgrim types a number without +%s'), (string) \Pothik\Country::get('dial'))) . '</span></div>';
        echo '<div class="affix pk-affix set-row-affix"><i>+</i><input name="country_code" class="input" value="' . esc_attr((string) $settings['country_code']) . '"></div>';
        echo '</div>'; // .set-row

        echo '<div class="set-row pk-set-row">';
        echo '<div><b>' . esc_html(I18n::t('Spam guard')) . '</b><span class="sub">' . esc_html(I18n::t('Max inquiries from one IP per hour')) . '</span></div>';
        echo '<div class="range-row pk-range-row">';
        echo '<input type="range" min="1" max="30" value="' . esc_attr((string) $settings['rate_limit']) . '" id="rl">';
        echo '<input type="hidden" name="rate_limit" id="rateLimitInput" value="' . esc_attr((string) $settings['rate_limit']) . '">';
        echo '<output id="rlo">' . esc_html((string) $settings['rate_limit']) . '</output>';
        echo '</div>';
        echo '</div>'; // .set-row

        echo '</div>'; // .card
        echo '</div>'; // Pane 2

        // Pane 4: Data (Inside the form for delete_on_uninstall toggle)
        echo '<div class="st-pane pk-st-pane" data-pane="data" hidden>';
        echo '<div class="card pk-card">';
        echo '<div class="set-row pk-set-row">';
        echo '<div><b>' . esc_html(I18n::t('Demo data')) . '</b><span class="sub">' . esc_html(I18n::t('Sample packages, inquiries and a receipt for trying things out')) . '</span></div>';
        $has_demo = \Pothik\PackageStore::has_demo() || \Pothik\InquiryRepository::has_demo() || \Pothik\ReceiptStore::has_demo();
        if ($has_demo) {
            echo '<button type="submit" form="demoRemoveForm" class="btn pk-btn pk-btn-ghost btn-ghost btn-sm btn-clay"><svg class="i sm"><use href="#i-trash"/></svg>' . esc_html(I18n::t('Remove demo')) . '</button>';
        } else {
            echo '<button type="submit" form="demoLoadForm" class="btn pk-btn pk-btn-ghost btn-ghost btn-sm"><svg class="i sm"><use href="#i-flask"/></svg>' . esc_html(I18n::t('Load demo')) . '</button>';
        }
        echo '</div>';
        echo '</div>'; // card demo

        echo '<div class="card pk-card">';
        echo '<div class="set-row pk-set-row">';
        echo '<div><b>' . esc_html(I18n::t('Delete old inquiries')) . '</b><span class="sub">' . esc_html(I18n::t('Checked once a day. Old inquiries are deleted for good and do not go to the trash.')) . '</span></div>';
        echo '<select name="keep_months" class="pk-pkg-select" aria-label="' . esc_attr(I18n::t('Delete old inquiries')) . '">';
        foreach (\Pothik\Privacy::KEEP_MONTHS as $months) {
            echo '<option value="' . esc_attr((string) $months) . '"' . selected((int) $settings['keep_months'], $months, false) . '>' . esc_html($months === 0 ? I18n::t('Never') : sprintf(I18n::t('After %d months'), $months)) . '</option>';
        }
        echo '</select>';
        echo '</div>';
        echo '<div class="set-row pk-set-row">';
        echo '<div><b>' . esc_html(I18n::t('Packages whose month is over')) . '</b><span class="sub">' . esc_html(I18n::t('On the packages page. The package link itself keeps working.')) . '</span></div>';
        echo '<select name="hide_past" class="pk-pkg-select" aria-label="' . esc_attr(I18n::t('Packages whose month is over')) . '">';
        echo '<option value="0"' . selected(empty($settings['hide_past']), true, false) . '>' . esc_html(I18n::t('Show last, marked "Departed"')) . '</option>';
        echo '<option value="1"' . selected(empty($settings['hide_past']), false, false) . '>' . esc_html(I18n::t('Hide')) . '</option>';
        echo '</select>';
        echo '</div>';
        echo '</div>'; // card keep

        echo '<div class="card pk-card danger-card pk-danger-card">';
        echo '<div class="set-row pk-set-row">';
        echo '<div><b>' . esc_html(I18n::t('Delete everything on uninstall')) . '</b><span class="sub">' . esc_html(I18n::t('Inquiries, packages, receipt and settings are removed for good when the plugin is deleted.')) . '</span></div>';
        echo '<label class="switch pk-switch"><input type="checkbox" name="delete_on_uninstall" value="1"' . checked(!empty($settings['delete_on_uninstall']), true, false) . '><span></span></label>';
        echo '</div>';
        echo '</div>'; // card danger

        do_action('pothik_settings_data');

        echo '</div>'; // Pane 4 (Data)

        // Sticky save bar
        echo '<div class="savebar pk-savebar" id="stSave">';
        echo '<span class="dot"></span><span>' . esc_html(I18n::t('Unsaved settings')) . '</span>';
        echo '<button type="submit" class="btn pk-btn pk-btn-gold btn-gold btn-sm">' . esc_html(I18n::t('Save settings')) . '</button>';
        echo '</div>';

        echo '</form>'; // #stForm

        self::render_data_tools();

        // Pane 3: Public Page Setup (Outside #stForm to allow recreate form submit)
        echo '<div class="st-pane pk-st-pane" data-pane="page" hidden>';
        echo '<div class="card pk-card">';

        // Row 1: Status
        echo '<div class="set-row pk-set-row">';
        echo '<div><b>' . esc_html(I18n::t('Package page')) . '</b><span class="sub">' . esc_html($page_exists ? $page_url : I18n::t('Page missing or not assigned')) . '</span></div>';
        echo '<span class="status-dot pk-pill ' . ($page_status === 'publish' ? 'live' : 'draft') . '">' . esc_html(strtoupper($page_status)) . '</span>';
        echo '</div>';

        // Row 1b: another page of the site can take the package links.
        $choices = PackagePage::choices();
        if (array_diff_key($choices, [$page_id => true]) !== []) {
            echo '<div class="set-row pk-set-row">';
            echo '<div><b>' . esc_html(I18n::t('Package links open on')) . '</b><span class="sub">' . esc_html(I18n::t('Any published page with the "Package details" block or the package shortcode')) . '</span></div>';
            echo '<form class="pkg-code-wrap" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            wp_nonce_field('pothik_choose_page');
            echo '<input type="hidden" name="action" value="pothik_choose_page">';
            echo '<select name="page_id" class="pk-pkg-select" aria-label="' . esc_attr(I18n::t('Package links open on')) . '">';
            if (!isset($choices[$page_id])) {
                echo '<option value="">' . esc_html(I18n::t('Choose a page')) . '</option>';
            }
            foreach ($choices as $choice_id => $choice_title) {
                echo '<option value="' . esc_attr((string) $choice_id) . '" ' . selected($choice_id, $page_id, false) . '>' . esc_html($choice_title) . '</option>';
            }
            echo '</select> ';
            echo '<button type="submit" class="btn pk-btn pk-btn-ghost btn-ghost btn-sm">' . esc_html(I18n::t('Save')) . '</button>';
            echo '</form>';
            echo '</div>';
        }

        // Row 2: All packages shortcode
        echo '<div class="set-row pk-set-row">';
        echo '<div><b>' . esc_html(I18n::t('Show every package')) . '</b><span class="sub">' . esc_html(I18n::t('Paste on any page or block')) . '</span></div>';
        echo '<div class="code pk-code"><code>[hejazer_kafela_catalog]</code><button type="button" class="icon-btn pk-icon-btn" data-pk-copy="[hejazer_kafela_catalog]"><svg class="i sm"><use href="#i-copy"/></svg></button></div>';
        echo '</div>';

        // Row 3: Single package shortcode selector
        $first_pkg_id = !empty($packages[0]['id']) ? (string) $packages[0]['id'] : 'pkg_sample';
        echo '<div class="set-row pk-set-row">';
        echo '<div><b>' . esc_html(I18n::t('One package')) . '</b><span class="sub">' . esc_html(I18n::t('Pick a package to get its code')) . '</span></div>';
        echo '<div class="pkg-code-wrap">';
        if (!empty($packages)) {
            echo '<select id="pkgCodeSelect" class="pk-pkg-select">';
            foreach ($packages as $pkg) {
                echo '<option value="' . esc_attr((string) $pkg['id']) . '">' . esc_html(I18n::field($pkg, 'title')) . '</option>';
            }
            echo '</select>';
        }
        echo '<div class="code pk-code"><code id="singlePkgCode">[hejazer_kafela_package id="' . esc_attr($first_pkg_id) . '"]</code><button type="button" class="icon-btn pk-icon-btn" id="copySinglePkgCode" data-pk-copy="[hejazer_kafela_package id=&quot;' . esc_attr($first_pkg_id) . '&quot;]"><svg class="i sm"><use href="#i-copy"/></svg></button></div>';
        echo '</div>';
        echo '</div>';

        // Row 4: Recreate page
        echo '<div class="set-row pk-set-row">';
        echo '<div><b>' . esc_html(I18n::t('Page missing or broken?')) . '</b><span class="sub">' . esc_html(I18n::t('Creates the page again with the shortcode')) . '</span></div>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('pothik_recreate_page');
        echo '<input type="hidden" name="action" value="pothik_recreate_page">';
        echo '<button type="submit" class="btn pk-btn pk-btn-ghost btn-ghost btn-sm">' . esc_html(I18n::t('Recreate page')) . '</button>';
        echo '</form>';
        echo '</div>';

        echo '</div>'; // .card
        echo '</div>'; // Pane 3

        echo '</div>'; // right column container
        echo '</div>'; // .st

        // Hidden standalone demo forms
        echo '<form id="demoLoadForm" method="post" action="' . esc_url(admin_url('admin-post.php')) . '" hidden>';
        wp_nonce_field('pothik_demo_data');
        echo '<input type="hidden" name="action" value="pothik_load_demo">';
        echo '</form>';

        echo '<form id="demoRemoveForm" method="post" action="' . esc_url(admin_url('admin-post.php')) . '" hidden>';
        wp_nonce_field('pothik_demo_data');
        echo '<input type="hidden" name="action" value="pothik_remove_demo">';
        echo '</form>';

        echo '</section>'; // .screen

        Chrome::close();
    }

    /**
     * Backup and personal data. Second part of the Data pane, outside the settings form because each has its own form.
     */
    private static function render_data_tools(): void
    {
        if (!\Pothik\Access::can('settings', 'edit')) {
            return;
        }
        $post_url = admin_url('admin-post.php');
        echo '<div class="st-pane pk-st-pane pk-data-tools" data-pane="data" hidden>';

        if (\Pothik\Access::can('packages', 'edit')) {
            echo '<div class="card pk-card">';
            echo '<div class="set-row pk-set-row">';
            echo '<div><b>' . esc_html(I18n::t('Download a backup')) . '</b><span class="sub">' . esc_html(I18n::t('All packages and settings in one file. Inquiries, receipts and pictures are not in it.')) . '</span></div>';
            echo '<form method="post" action="' . esc_url($post_url) . '">';
            wp_nonce_field('pothik_backup');
            echo '<input type="hidden" name="action" value="pothik_export_backup">';
            echo '<button type="submit" class="btn pk-btn pk-btn-ghost btn-ghost btn-sm"><svg class="i sm"><use href="#i-down"/></svg>' . esc_html(I18n::t('Download')) . '</button>';
            echo '</form></div>';

            echo '<div class="set-row pk-set-row">';
            echo '<div><b>' . esc_html(I18n::t('Bring in a backup')) . '</b><span class="sub">' . esc_html(I18n::t('Adds the packages this site does not have. Packages already here are not changed.')) . '</span></div>';
            echo '<form class="pk-tool-form" method="post" enctype="multipart/form-data" action="' . esc_url($post_url) . '">';
            wp_nonce_field('pothik_backup');
            echo '<input type="hidden" name="action" value="pothik_import_backup">';
            echo '<input type="file" name="backup" accept=".json,application/json" required aria-label="' . esc_attr(I18n::t('Backup file')) . '">';
            echo '<label class="pk-tool-check"><input type="checkbox" name="with_settings" value="1"> ' . esc_html(I18n::t('Replace the settings too')) . '</label>';
            echo '<button type="submit" class="btn pk-btn pk-btn-ghost btn-ghost btn-sm"><svg class="i sm"><use href="#i-upload"/></svg>' . esc_html(I18n::t('Bring in')) . '</button>';
            echo '</form></div>';
            echo '</div>';
        }

        if (\Pothik\Access::can('inquiries', 'edit')) {
            echo '<div class="card pk-card">';
            echo '<div class="set-row pk-set-row">';
            echo '<div><b>' . esc_html(I18n::t('One person\'s data')) . '</b><span class="sub">' . esc_html(I18n::t('When someone asks what you keep about them, or asks you to delete it. Finds their inquiries by phone number, also in the trash. Receipts hold no phone number.')) . '</span></div>';
            echo '<form class="pk-tool-form" method="post" action="' . esc_url($post_url) . '">';
            wp_nonce_field('pothik_person_data');
            echo '<input type="hidden" name="action" value="pothik_person_data">';
            echo '<input type="tel" name="phone" class="input" required placeholder="' . esc_attr(I18n::t('Full phone number')) . '" aria-label="' . esc_attr(I18n::t('Full phone number')) . '">';
            echo '<span class="pk-tool-actions">';
            echo '<button type="submit" name="op" value="export" class="btn pk-btn pk-btn-ghost btn-ghost btn-sm">' . esc_html(I18n::t('Download')) . '</button>';
            echo '<button type="submit" name="op" value="erase" class="btn pk-btn pk-btn-ghost btn-ghost btn-sm btn-clay" data-pk-confirm="' . esc_attr(I18n::t('Delete every inquiry of this number for good? It cannot be brought back.')) . '">' . esc_html(I18n::t('Delete')) . '</button>';
            echo '</span></form></div>';
            echo '</div>';
        }

        echo '</div>';
    }

    /**
     * Country & money card. Every field left empty follows the country preset, shown as the placeholder.
     *
     * @param array<string, mixed> $settings
     */
    private static function render_money(array $settings): void
    {
        $code = \Pothik\Country::code();
        $preset = \Pothik\Country::presets()[$code];
        $saved = (string) ($settings['country'] ?? '');
        $sep_names = [',' => '1,000', '.' => '1.000', ' ' => '1 000', "'" => "1'000"];

        echo '<div class="card pk-card mt-14">';
        echo '<div class="card-head pk-card-head"><h3>' . esc_html(I18n::t('Country & money')) . '</h3><span class="sub">' . esc_html(I18n::t('Leave a field empty to use the country default')) . '</span></div>';
        echo '<div class="card-pad pk-card-pad"><div class="fgrid pk-fgrid">';

        echo '<label class="field pk-field span pk-span"><span>' . esc_html(I18n::t('Country')) . '</span><select name="country">';
        foreach (\Pothik\Country::presets() as $key => $row) {
            $selected = ($saved !== '' ? $saved : $code) === $key;
            echo '<option value="' . esc_attr($key) . '"' . selected($selected, true, false) . '>' . esc_html(I18n::t((string) $row['name'])) . '</option>';
        }
        echo '</select></label>';

        echo '<label class="field pk-field"><span>' . esc_html(I18n::t('Currency code')) . '</span><input name="currency" maxlength="3" value="' . esc_attr((string) $settings['currency']) . '" placeholder="' . esc_attr((string) $preset['currency']) . '"></label>';
        echo '<label class="field pk-field"><span>' . esc_html(I18n::t('Currency symbol')) . '</span><input name="symbol" maxlength="6" value="' . esc_attr((string) $settings['symbol']) . '" placeholder="' . esc_attr(trim((string) $preset['symbol'])) . '"></label>';

        $after = (string) $settings['symbol_after'];
        echo '<label class="field pk-field"><span>' . esc_html(I18n::t('Symbol position')) . '</span><select name="symbol_after">';
        echo '<option value=""' . selected($after, '', false) . '>' . esc_html(I18n::t('Country default')) . '</option>';
        echo '<option value="0"' . selected($after, '0', false) . '>' . esc_html(I18n::t('Before the amount')) . '</option>';
        echo '<option value="1"' . selected($after, '1', false) . '>' . esc_html(I18n::t('After the amount')) . '</option>';
        echo '</select></label>';

        $sep = (string) $settings['thousands_sep'];
        echo '<label class="field pk-field"><span>' . esc_html(I18n::t('Thousands separator')) . '</span><select name="thousands_sep">';
        echo '<option value=""' . selected($sep, '', false) . '>' . esc_html(I18n::t('Country default')) . '</option>';
        foreach ($sep_names as $value => $label) {
            echo '<option value="' . esc_attr($value) . '"' . selected($sep, $value, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select></label>';

        $grouping = (string) $settings['grouping'];
        echo '<label class="field pk-field"><span>' . esc_html(I18n::t('Number grouping')) . '</span><select name="grouping">';
        echo '<option value=""' . selected($grouping, '', false) . '>' . esc_html(I18n::t('Country default')) . '</option>';
        echo '<option value="lakh"' . selected($grouping, 'lakh', false) . '>' . esc_html(I18n::t('Lakh and crore (1,45,000)')) . '</option>';
        echo '<option value="intl"' . selected($grouping, 'intl', false) . '>' . esc_html(I18n::t('Thousand and million (145,000)')) . '</option>';
        echo '</select></label>';

        echo '<label class="field pk-field"><span>' . esc_html(I18n::t('Departure city')) . '</span><input name="city" value="' . esc_attr((string) $settings['city']) . '" placeholder="' . esc_attr((string) $preset['city']) . '"></label>';

        $preset_channels = [];
        foreach ((array) $preset['channels'] as $key) {
            $preset_channels[] = \Pothik\Country::channel_label((string) $key);
        }
        echo '<label class="field pk-field span pk-span"><span>' . esc_html(I18n::t('Payment channels')) . ' <em>' . esc_html(I18n::t('comma separated, up to 8')) . '</em></span><input name="channels" value="' . esc_attr((string) $settings['channels']) . '" placeholder="' . esc_attr(implode(', ', $preset_channels)) . '"></label>';

        echo '</div></div></div>';
    }

    public static function ajax_test_email(): void
    {
        if (!check_ajax_referer('pothik_admin', 'nonce', false)) {
            wp_send_json_error(['message' => 'Invalid nonce'], 403);
        }
        if (!\Pothik\Access::can('settings', 'edit')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        $settings = self::get_all();
        $email = (string) ($settings['notification_emails'] ?: get_option('admin_email'));

        $subject = sprintf(I18n::t('[Hejazer Kafela] Test Notification (%s)'), wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES));
        $message = I18n::t("Assalamu alaikum,\n\nThis is a test notification from your Hejazer Kafela plugin.\nWhen a pilgrim submits an inquiry on your site, you will receive an alert like this.\n\n— Hejazer Kafela Desk");

        $sent = wp_mail($email, $subject, $message);
        if ($sent) {
            wp_send_json_success(['message' => sprintf(I18n::t('Test email sent to %s'), $email)]);
        } else {
            wp_send_json_error(['message' => I18n::t('wp_mail() returned false. Check your mail configuration.')]);
        }
    }

    public static function handle_save(): void
    {
        if (!\Pothik\Access::can('settings', 'edit')) {
            wp_die(esc_html(I18n::t('You do not have permission to view this screen.')));
        }
        check_admin_referer('pothik_save_settings');

        $post = wp_unslash($_POST);
        $post = is_array($post) ? $post : [];

        $before = get_option('pothik_settings', []);
        if (!is_array($before)) {
            $before = [];
        }
        $sanitized = self::sanitize($post);
        $old_country = \Pothik\Country::code();
        $new_country = $sanitized['country'] !== '' ? $sanitized['country'] : $old_country;
        if ($new_country !== $old_country && (string) ($before['country_code'] ?? '') === $sanitized['country_code']) {
            $sanitized['country_code'] = (string) (\Pothik\Country::presets()[$new_country]['dial'] ?? $sanitized['country_code']);
        }
        update_option('pothik_settings', $sanitized, false);
        \Pothik\Country::flush();
        do_action('pothik_settings_saved', $before, $sanitized);

        wp_safe_redirect(View::url('pothik-settings', ['updated' => 1]));
        exit;
    }
}
