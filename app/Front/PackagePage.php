<?php
/**
 * Public package page and shortcodes.
 *
 * @package Pothik
 */

declare(strict_types=1);

namespace Pothik\Front;

use Pothik\I18n;
use Pothik\InquiryStore;
use Pothik\PackageStore;

if (!defined('ABSPATH')) {
    exit;
}

final class PackagePage
{
    /** @var array{hero: bool, finder: bool, columns: int, limit: int} */
    private static array $catalog_opts = [
        'hero' => true,
        'finder' => true,
        'columns' => 3,
        'limit' => 0,
    ];

    private static bool $catalog_css = false;

    /** The package named by the address of this request. */
    private static string $routed_id = '';

    private static bool $script_ready = false;

    private static bool $embedded = false;

    public static function url(string $id = ''): string
    {
        $page_id = (int) get_option('pothik_page_id');
        if ($page_id < 1) {
            return '';
        }
        $url = get_permalink($page_id);
        if (!is_string($url) || $url === '') {
            return '';
        }
        $id = sanitize_key($id);
        if ($id === '') {
            return $url;
        }

        $package = self::own_addresses($url) ? PackageStore::find($id) : null;
        if ($package !== null) {
            return user_trailingslashit(trailingslashit($url) . ($package['slug'] !== '' ? $package['slug'] : $package['id']));
        }

        return add_query_arg('package', $id, $url);
    }

    /**
     * Whether packages have an address of their own under the package page: /umrah-package/ramadan-umrah/.
     * With plain permalinks, or with the package page as the front page, links keep the ?package= form.
     */
    public static function own_addresses(string $url = ''): bool
    {
        $page_id = (int) get_option('pothik_page_id');
        $url = $url !== '' ? $url : self::url();

        return $url !== '' && self::is_open() && (string) get_option('permalink_structure') !== '' && !str_contains($url, '?')
            && !(get_option('show_on_front') === 'page' && (int) get_option('page_on_front') === $page_id);
    }

    /**
     * Whether a real page already has this address under the package page.
     */
    public static function page_at(string $slug): bool
    {
        $page_id = (int) get_option('pothik_page_id');

        return $page_id > 0 && get_page_by_path(get_page_uri($page_id) . '/' . $slug) instanceof \WP_Post;
    }

    /**
     * Open a package at its own address. Works on the parsed request, so there are no rewrite rules to keep up to date.
     * A real page at that address goes first. The older ?package= links work as before.
     *
     * @param array<string, mixed> $vars
     * @return array<string, mixed>
     */
    public static function route(array $vars): array
    {
        global $wp;
        if (is_admin() || !$wp instanceof \WP || !self::own_addresses()) {
            return $vars;
        }
        $page_id = (int) get_option('pothik_page_id');
        $path = trim(rawurldecode((string) $wp->request), '/');
        $base = rawurldecode((string) get_page_uri($page_id)) . '/';
        if (!str_starts_with($path, $base)) {
            return $vars;
        }
        $slug = substr($path, strlen($base));
        if (preg_match('/^[a-z0-9-]+$/', $slug) !== 1 || self::page_at($slug)) {
            return $vars;
        }
        $package = PackageStore::by_slug($slug);
        if ($package === null || ($package['status'] !== 'published' && !\Pothik\Access::can('packages', 'view'))) {
            return $vars;
        }
        self::$routed_id = (string) $package['id'];

        return ['page_id' => $page_id];
    }

    /**
     * WordPress would send a package address to the page under it.
     */
    public static function keep_address(mixed $url): mixed
    {
        return self::$routed_id !== '' ? false : $url;
    }

    /**
     * One address per package for search engines, whichever link the visitor used.
     */
    public static function canonical(mixed $url, mixed $post): mixed
    {
        if (!$post instanceof \WP_Post || $post->ID !== (int) get_option('pothik_page_id') || !is_page($post->ID)) {
            return $url;
        }
        $package = self::resolve('')['package'];

        return $package !== null && $package['status'] === 'published' ? self::url((string) $package['id']) : $url;
    }

    /**
     * Pictures of a package that are still in the media library.
     *
     * @param array<string, mixed> $package
     * @return array<int, int>
     */
    public static function photos(array $package, string $key): array
    {
        $ids = $key === 'cover_id' ? [(int) ($package['cover_id'] ?? 0)] : (array) ($package[$key] ?? []);

        return array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0 && wp_attachment_is_image($id)));
    }

    /**
     * Whether visitors can open the page that package links go to.
     */
    public static function is_open(): bool
    {
        $page_id = (int) get_option('pothik_page_id');

        return $page_id > 0 && get_post_status($page_id) === 'publish';
    }

    /**
     * Whether a page shows the package named in the link (?package=...), so package links can go to it.
     * A block or shortcode with a package of its own always shows that one, so it does not count.
     */
    public static function follows_link(string $content): bool
    {
        if (preg_match_all('/<!-- wp:hejazer-kafela\/package (\{.*?\} )?\/?-->/s', $content, $blocks) > 0) {
            foreach ($blocks[1] as $attrs) {
                if (!str_contains($attrs, '"packageId":"') || str_contains($attrs, '"packageId":""')) {
                    return true;
                }
            }
        }

        if (preg_match_all('/' . get_shortcode_regex(['hejazer_kafela_package', 'pothik_package', 'hejazer_kafela', 'pothik']) . '/', $content, $codes, PREG_SET_ORDER) > 0) {
            foreach ($codes as $code) {
                $atts = shortcode_parse_atts($code[3]);
                if (!is_array($atts) || ($atts['id'] ?? '') === '') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Published pages that package links can go to.
     *
     * @return array<int, string> page id => title
     */
    public static function choices(): array
    {
        $choices = [];
        foreach (get_posts(['post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC']) as $page) {
            if (self::follows_link($page->post_content)) {
                $choices[$page->ID] = $page->post_title !== '' ? $page->post_title : '#' . $page->ID;
            }
        }

        return $choices;
    }

    /**
     * A page with the package block goes live while the plugin's own page is still a draft:
     * package links go to it, since visitors cannot open the draft. Runs for saves in the block editor only,
     * so an add-on that publishes pages itself keeps its own choice.
     */
    public static function adopt(\WP_Post $post): void
    {
        if ($post->post_status !== 'publish' || self::is_open() || !self::follows_link($post->post_content)) {
            return;
        }
        update_option('pothik_page_id', $post->ID, false);
    }

    /**
     * Remember pages that package links went to before. Buttons in a design keep the address they were inserted with.
     */
    public static function remember(mixed $old, mixed $new): void
    {
        $ids = array_diff(array_map('intval', (array) get_option('pothik_old_page_ids', [])), [(int) $new]);
        if ((int) $old > 0 && (int) $old !== (int) $new) {
            $ids[] = (int) $old;
        }
        update_option('pothik_old_page_ids', array_slice(array_values(array_unique($ids)), -10), false);
    }

    /**
     * An old package page that visitors cannot open sends them to the current one.
     */
    public static function forward(): void
    {
        $page_id = is_404() ? (int) get_query_var('page_id') : 0;
        if ($page_id < 1 || !self::is_open() || !in_array($page_id, array_map('intval', (array) get_option('pothik_old_page_ids', [])), true)) {
            return;
        }
        wp_safe_redirect(self::url(self::requested_id()));
        exit;
    }

    /**
     * @param string $template
     */
    public static function template(string $template): string
    {
        $page_id = (int) get_option('pothik_page_id');
        if ($page_id > 0 && is_page($page_id)) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a public link that only picks the print layout.
            if (isset($_GET['flyer']) && self::resolve('')['package'] !== null) {
                return POTHIK_DIR . 'templates/flyer.php';
            }
            add_filter('pre_get_document_title', [self::class, 'document_title'], 20);
            add_action('wp_head', [self::class, 'head_meta'], 1);
            // Built with the editor blocks: the page keeps the theme's (or its own) header and footer.
            if (self::has_blocks($page_id)) {
                return $template;
            }
            $view = self::resolve('');
            self::enqueue(($view['type'] ?? '') === 'catalog');
            self::strip_foreign_assets();
            add_action('wp_print_styles', [self::class, 'strip_foreign_assets'], 0);
            add_action('wp_print_scripts', [self::class, 'strip_foreign_assets'], 0);
            add_action('wp_print_footer_scripts', [self::class, 'strip_foreign_assets'], 0);
            remove_action('wp_head', 'print_emoji_detection_script', 7);
            remove_action('wp_print_styles', 'print_emoji_styles');
            remove_action('wp_head', 'wp_resource_hints', 2);

            return POTHIK_DIR . 'templates/front.php';
        }

        return $template;
    }

    private static function has_blocks(int $page_id): bool
    {
        $post = get_post($page_id);

        return $post instanceof \WP_Post && str_contains($post->post_content, '<!-- wp:hejazer-kafela/');
    }

    /**
     * The package for a block: no top bar of its own, because the page around it has one.
     * Without an id it follows the package link (?package=...) and falls back to the package cards.
     * The heading stands over the package cards; without one, the catalog's own heading is used.
     */
    public static function embed(string $id, string $heading = ''): string
    {
        $view = self::resolve($id);
        if ($view['type'] === 'catalog') {
            return '<h1 class="hk-packages-title">' . esc_html($heading !== '' ? $heading : Catalog::heading_plain()) . '</h1>' . self::catalog_shortcode([]);
        }
        self::enqueue();
        self::$embedded = true;
        ob_start();
        self::render($id);
        self::$embedded = false;

        return (string) ob_get_clean();
    }

    /**
     * The package a block shows: its own id, else the one in the link. In the editor, where there is no link,
     * the first published package stands in as an example.
     *
     * @return array<string, mixed>|null
     */
    public static function shown(string $id, bool $example): ?array
    {
        $package = self::resolve($id)['package'];
        if ($package === null && $example) {
            foreach (PackageStore::all() as $row) {
                if (($row['status'] ?? 'draft') === 'published') {
                    return $row;
                }
            }
        }

        return $package;
    }

    /**
     * One part of the package page on its own.
     *
     * @param array<string, mixed> $package
     */
    public static function part(string $part, array $package): string
    {
        if (!in_array($part, ['title', 'cover', 'hotels', 'flight', 'prices', 'days', 'included', 'faq', 'inquiry', 'terms', 'schema'], true)) {
            return '';
        }
        self::enqueue();
        $result = InquiryStore::result();
        ob_start();
        include POTHIK_DIR . 'templates/package/data.php';
        include POTHIK_DIR . 'templates/package/' . $part . '.php';
        $html = trim((string) ob_get_clean());

        return $part === 'schema' || $html === '' ? $html : '<div class="pk is-embed">' . $html . '</div>';
    }

    /**
     * Register frontend shortcodes.
     */
    public static function register_shortcodes(): void
    {
        add_shortcode('pothik_package', [self::class, 'package_shortcode']);
        add_shortcode('pothik_catalog', [self::class, 'catalog_shortcode']);
        add_shortcode('hejazer_kafela_package', [self::class, 'package_shortcode']);
        add_shortcode('hejazer_kafela_catalog', [self::class, 'catalog_shortcode']);
        add_shortcode('hejazer_kafela', [self::class, 'shortcode']);
        add_shortcode('pothik', [self::class, 'shortcode']);
    }

    /**
     * Legacy shortcode callback.
     */
    public static function shortcode(): string
    {
        return self::package_shortcode();
    }

    /**
     * [pothik_package id="..."] shortcode.
     *
     * @param array<string, mixed>|string $atts
     */
    public static function package_shortcode(array|string $atts = []): string
    {
        $atts = shortcode_atts(['id' => ''], (array) $atts, 'pothik_package');
        self::enqueue();
        ob_start();
        self::render(sanitize_key((string) $atts['id']));

        return (string) ob_get_clean();
    }

    /**
     * [pothik_catalog] shortcode.
     */
    /**
     * @param array<string, mixed>|string $atts
     */
    public static function catalog_shortcode(array|string $atts = []): string
    {
        $atts = shortcode_atts(
            [
                'hero' => 'no',
                'finder' => 'yes',
                'columns' => '3',
                'limit' => '0',
            ],
            (array) $atts,
            'pothik_catalog'
        );
        self::$catalog_opts = [
            'hero' => (string) $atts['hero'] !== 'no',
            'finder' => (string) $atts['finder'] !== 'no',
            'columns' => (string) $atts['columns'] === '2' ? 2 : 3,
            'limit' => max(0, (int) $atts['limit']),
        ];
        self::enqueue(true);
        ob_start();
        self::render_catalog();
        self::$catalog_opts = [
            'hero' => true,
            'finder' => true,
            'columns' => 3,
            'limit' => 0,
        ];

        return (string) ob_get_clean();
    }

    /**
     * Known by handle from init on, so blocks can name them. Registering twice does nothing.
     */
    public static function register_assets(): void
    {
        $version = static function (string $file): string {
            return is_readable(POTHIK_DIR . $file) ? (string) filemtime(POTHIK_DIR . $file) : POTHIK_VERSION;
        };
        wp_register_style('pothik-public', POTHIK_URL . 'assets/css/public.css', [], $version('assets/css/public.css'));
        wp_register_style('pothik-catalog', POTHIK_URL . 'assets/css/catalog.css', ['pothik-public'], $version('assets/css/catalog.css'));
        wp_register_script('pothik-public', POTHIK_URL . 'assets/js/public.js', [], $version('assets/js/public.js'), [
            'in_footer' => true,
            'strategy' => 'defer',
        ]);
    }

    public static function enqueue(bool $catalog = false): void
    {
        self::register_assets();
        wp_enqueue_style('pothik-public');
        if ($catalog || self::$catalog_css) {
            wp_enqueue_style('pothik-catalog');
            self::$catalog_css = true;
        }
        wp_enqueue_script('pothik-public');
        if (self::$script_ready) {
            return;
        }
        self::$script_ready = true;
        wp_localize_script('pothik-public', 'pothikPublic', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'money' => \Pothik\Country::js(),
            'i18n' => [
                'one' => I18n::t('%d package'),
                'many' => I18n::t('%d packages'),
                'any' => I18n::t('Any'),
                'upTo' => I18n::t('up to %s'),
                'pick' => I18n::t('Pick 2–3'),
                'compareN' => I18n::t('Compare %d'),
                'toast' => I18n::t('You can compare up to 3 packages.'),
                'daysLabel' => I18n::t('Days'),
                'daysWord' => I18n::t('days'),
                'makkahHotel' => I18n::t('Makkah hotel'),
                'madinahHotel' => I18n::t('Madinah hotel'),
                'haram' => I18n::t('To the Haram'),
                'mosque' => I18n::t('To the Prophet\'s Mosque'),
                'quad' => I18n::t('Quad price'),
                'triple' => I18n::t('Triple price'),
                'details' => I18n::t('Details'),
                'contact' => I18n::t('Contact the office'),
                'ramadanNow' => I18n::t('Ramadan Mubarak'),
                'hajjNow' => I18n::t('Hajj days'),
            ],
        ]);
    }

    public static function strip_foreign_assets(): void
    {
        $keep = ['pothik-public', 'pothik-catalog'];
        if (is_admin_bar_showing()) {
            $keep[] = 'admin-bar';
            $keep[] = 'dashicons';
            $keep[] = 'hoverintent-js';
        }
        foreach (['wp_styles', 'wp_scripts'] as $global) {
            $queue = $GLOBALS[$global] ?? null;
            if (!$queue instanceof \WP_Dependencies) {
                continue;
            }
            foreach ((array) $queue->queue as $handle) {
                if (!in_array($handle, $keep, true)) {
                    $queue->dequeue((string) $handle);
                }
            }
        }
    }

    public static function maybe_enqueue(): void
    {
        if (!is_singular()) {
            return;
        }
        $post = get_post();
        if (!$post instanceof \WP_Post) {
            return;
        }
        $content = (string) $post->post_content;
        $catalog = has_shortcode($content, 'pothik_catalog') || has_shortcode($content, 'hejazer_kafela_catalog');
        if ($catalog || has_shortcode($content, 'pothik_package') || has_shortcode($content, 'pothik') || has_shortcode($content, 'hejazer_kafela_package') || has_shortcode($content, 'hejazer_kafela')) {
            self::enqueue($catalog);
        }
    }

    public static function seo_plugin(): bool
    {
        return defined('WPSEO_VERSION')
            || defined('RANK_MATH_VERSION')
            || defined('SEOPRESS_VERSION')
            || class_exists('WPSEO_Frontend')
            || class_exists('RankMath');
    }

    public static function document_title(string $title): string
    {
        $page_id = (int) get_option('pothik_page_id');
        if ($page_id < 1 || !is_page($page_id) || self::seo_plugin()) {
            return $title;
        }
        $view = self::resolve('');
        $contact = PackageStore::contact(is_array($view['package'] ?? null) ? $view['package'] : []);
        $agency = $contact['agency'] !== '' ? $contact['agency'] : 'Hejazer Kafela';
        if (($view['type'] ?? '') === 'package' && is_array($view['package'] ?? null)) {
            $name = I18n::field($view['package'], 'title');
            if ($name === '') {
                $name = I18n::t('Packages');
            }

            return $name . ' — ' . $agency;
        }

        return Catalog::heading_plain() . ' — ' . $agency;
    }

    public static function head_meta(): void
    {
        $page_id = (int) get_option('pothik_page_id');
        if ($page_id < 1 || !is_page($page_id) || self::seo_plugin()) {
            return;
        }
        $view = self::resolve('');
        if ($view['package'] !== null) {
            Share::tags($view['package']);
            return;
        }
        $contact = PackageStore::contact([]);
        $lead = I18n::t('Compare days, hotels and walking distance to the Haram. Pick a room share and send an inquiry — the office replies on WhatsApp.');
        $title = Catalog::heading_plain() . ' — ' . ($contact['agency'] !== '' ? $contact['agency'] : 'Hejazer Kafela');
        $url = self::url();
        echo '<meta name="description" content="' . esc_attr($lead) . '">' . "\n";
        echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
        echo '<meta property="og:description" content="' . esc_attr($lead) . '">' . "\n";
        echo '<meta property="og:type" content="website">' . "\n";
        if ($url !== '') {
            echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";
        }
        if ($contact['logo_url'] !== '') {
            echo '<meta property="og:image" content="' . esc_url($contact['logo_url']) . '">' . "\n";
        }
    }

    /**
     * The package id in a public package link (?package=abc). These links are shared with visitors
     * (WhatsApp, Facebook), so they cannot carry a nonce. The value only picks which published package
     * to show; nothing is saved or changed, drafts stay visible only to users who can view packages.
     */
    private static function requested_id(): string
    {
        if (self::$routed_id !== '') {
            return self::$routed_id;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public, read-only link parameter; see above.
        return isset($_GET['package']) ? sanitize_key(wp_unslash((string) $_GET['package'])) : '';
    }

    public static function render(string $force_id = ''): void
    {
        $all = PackageStore::all();
        $is_admin = \Pothik\Access::can('packages', 'view');
        $published = array_values(array_filter($all, static fn (array $p): bool => ($p['status'] ?? 'draft') === 'published'));

        $requested = $force_id !== '' ? $force_id : self::requested_id();

        $package = null;
        $is_preview = false;

        if ($requested !== '') {
            $found = PackageStore::find($requested);
            if ($found !== null) {
                if (($found['status'] ?? 'draft') === 'published') {
                    $package = $found;
                } elseif ($is_admin) {
                    $package = $found;
                    $is_preview = true;
                }
            }
        } elseif (count($published) === 1) {
            $package = $published[0];
        } elseif (count($all) === 1 && $is_admin) {
            $package = $all[0];
            if (($package['status'] ?? 'draft') !== 'published') {
                $is_preview = true;
            }
        }

        if ($package === null) {
            self::$catalog_opts = [
                'hero' => true,
                'finder' => true,
                'columns' => 3,
                'limit' => 0,
            ];
            self::enqueue(true);
            self::render_catalog();

            return;
        }

        $packages = $published;
        $result = InquiryStore::result();
        $line = apply_filters('pothik_seat_line', '', $package);
        $seat_line = is_string($line) ? $line : '';

        $embedded = self::$embedded;

        include POTHIK_DIR . 'templates/package.php';
    }

    public static function render_catalog(): void
    {
        $all = PackageStore::all();
        $is_admin = \Pothik\Access::can('packages', 'view');
        $published = array_values(array_filter(
            $all,
            static fn (array $row): bool => ($row['status'] ?? 'draft') === 'published'
        ));
        $packages = Catalog::by_date($is_admin ? $all : $published);
        if (self::$catalog_opts['limit'] > 0) {
            $packages = array_slice($packages, 0, self::$catalog_opts['limit']);
        }
        $catalog_opts = self::$catalog_opts;
        $show_finder = self::$catalog_opts['finder'] && count($published) >= 3;
        $budget = Catalog::budget($packages);

        include POTHIK_DIR . 'templates/catalog.php';
    }

    /**
     * @return array<string, mixed>
     */
    public static function resolve(string $force_id = ''): array
    {
        $all = PackageStore::all();
        $is_admin = \Pothik\Access::can('packages', 'view');
        $published = array_values(array_filter(
            $all,
            static fn (array $row): bool => ($row['status'] ?? 'draft') === 'published'
        ));
        $requested = $force_id !== '' ? $force_id : self::requested_id();
        $package = null;
        if ($requested !== '') {
            $found = PackageStore::find($requested);
            if ($found !== null && (($found['status'] ?? 'draft') === 'published' || $is_admin)) {
                $package = $found;
            }
        } elseif (count($published) === 1) {
            $package = $published[0];
        } elseif (count($all) === 1 && $is_admin) {
            $package = $all[0];
        }

        return [
            'type' => $package === null ? 'catalog' : 'package',
            'package' => $package,
        ];
    }
}
