<?php
/**
 * Editor blocks. Each one is drawn on the server from the office's own packages and settings.
 *
 * @package Pothik
 */

declare(strict_types=1);

namespace Pothik\Blocks;

use Pothik\Format;
use Pothik\Front\PackagePage;
use Pothik\I18n;
use Pothik\PackageStore;

if (!defined('ABSPATH')) {
    exit;
}

final class Blocks
{
    public const CANVAS = 'hejazer-kafela-canvas';

    public static function register(): void
    {
        add_action('init', [self::class, 'init']);
        add_filter('block_categories_all', [self::class, 'category']);
        add_action('enqueue_block_editor_assets', [self::class, 'editor_assets']);
        add_filter('theme_page_templates', [self::class, 'page_template']);
        // After the package page, which runs at 1000.
        add_filter('template_include', [self::class, 'canvas'], 1001);
    }

    public static function init(): void
    {
        PackagePage::register_assets();
        wp_register_style('hejazer-kafela-blocks', POTHIK_URL . 'assets/css/blocks.css', [], self::version('assets/css/blocks.css'));
        wp_register_style('hejazer-kafela-editor', POTHIK_URL . 'assets/css/editor.css', [], self::version('assets/css/editor.css'));
        wp_register_script(
            'hejazer-kafela-blocks',
            POTHIK_URL . 'assets/js/blocks.js',
            ['wp-blocks', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-element', 'wp-plugins', 'wp-server-side-render'],
            self::version('assets/js/blocks.js'),
            true
        );

        $common = [
            'api_version' => 3,
            'category' => 'hejazer-kafela',
            'editor_script_handles' => ['hejazer-kafela-blocks'],
        ];
        register_block_type('hejazer-kafela/catalog', $common + [
            'title' => I18n::t('Umrah packages'),
            'description' => Markup::tr('Your published packages as cards.', 'আপনার প্রকাশিত প্যাকেজগুলো কার্ড আকারে।'),
            'attributes' => [
                'finder' => ['type' => 'boolean', 'default' => true],
                'hero' => ['type' => 'boolean', 'default' => false],
                'columns' => ['type' => 'integer', 'default' => 3],
                'limit' => ['type' => 'integer', 'default' => 0],
            ],
            'supports' => ['align' => ['wide', 'full'], 'html' => false, 'anchor' => true, 'spacing' => ['margin' => true, 'padding' => true]],
            'style_handles' => ['pothik-public', 'pothik-catalog', 'hejazer-kafela-blocks'],
            'render_callback' => [self::class, 'render_catalog'],
        ]);
        register_block_type('hejazer-kafela/package', $common + [
            'title' => Markup::tr('Package details', 'প্যাকেজের বিস্তারিত'),
            'description' => Markup::tr('One package with hotels, prices and the inquiry form.', 'হোটেল, দাম আর ইনকোয়ারি ফর্মসহ একটা প্যাকেজ।'),
            'attributes' => [
                'packageId' => ['type' => 'string', 'default' => ''],
                'heading' => ['type' => 'string', 'default' => ''],
            ],
            'provides_context' => ['hejazer-kafela/packageId' => 'packageId'],
            'supports' => ['align' => ['wide', 'full'], 'html' => false, 'multiple' => false, 'spacing' => ['margin' => true]],
            'style_handles' => ['pothik-public', 'pothik-catalog', 'hejazer-kafela-blocks'],
            'skip_inner_blocks' => true,
            'render_callback' => [self::class, 'render_package'],
        ]);
        register_block_type('hejazer-kafela/package-part', $common + [
            'title' => Markup::tr('Part of a package', 'প্যাকেজের একটা অংশ'),
            'description' => Markup::tr('Hotels, prices, day list or inquiry form on their own.', 'হোটেল, দাম, দিনের তালিকা বা ইনকোয়ারি ফর্ম আলাদাভাবে।'),
            'attributes' => [
                'part' => ['type' => 'string', 'default' => 'prices', 'enum' => array_keys(self::parts())],
                'packageId' => ['type' => 'string', 'default' => ''],
            ],
            'uses_context' => ['hejazer-kafela/packageId'],
            'supports' => ['align' => ['wide', 'full'], 'html' => false, 'spacing' => ['margin' => true]],
            'style_handles' => ['pothik-public', 'hejazer-kafela-blocks'],
            'render_callback' => [self::class, 'render_part'],
        ]);
        register_block_type('hejazer-kafela/office', $common + [
            'title' => Markup::tr('Office contact', 'অফিসের যোগাযোগ'),
            'description' => Markup::tr('Name, phone, WhatsApp and licence from Settings.', 'Settings থেকে নাম, ফোন, WhatsApp আর লাইসেন্স।'),
            'attributes' => [
                'show' => ['type' => 'string', 'default' => 'buttons', 'enum' => ['buttons', 'details', 'brand', 'licence']],
                'justify' => ['type' => 'string', 'default' => 'left', 'enum' => ['left', 'center', 'right']],
            ],
            'supports' => [
                'html' => false,
                'color' => ['background' => false, 'text' => true],
                'typography' => ['fontSize' => true],
                'spacing' => ['margin' => true],
            ],
            'style_handles' => ['hejazer-kafela-blocks'],
            'render_callback' => [self::class, 'render_office'],
        ]);

        Library::init();
    }

    /**
     * @return array<string, string>
     */
    public static function parts(): array
    {
        return [
            'title' => Markup::tr('Package name and facts', 'প্যাকেজের নাম আর মূল তথ্য'),
            'cover' => Markup::tr('Package cover picture', 'প্যাকেজের কভার ছবি'),
            'hotels' => Markup::tr('Package hotels', 'প্যাকেজের হোটেল'),
            'flight' => Markup::tr('Package flight', 'প্যাকেজের ফ্লাইট'),
            'prices' => Markup::tr('Package prices', 'প্যাকেজের দাম'),
            'days' => Markup::tr('Package day by day', 'প্যাকেজের প্রতিদিনের সূচি'),
            'included' => Markup::tr('What the package includes', 'প্যাকেজে যা যা আছে'),
            'faq' => Markup::tr('Package questions and answers', 'প্যাকেজের প্রশ্নোত্তর'),
            'inquiry' => Markup::tr('Package inquiry form', 'প্যাকেজের ইনকোয়ারি ফর্ম'),
            'terms' => Markup::tr('Package payment rules', 'প্যাকেজের টাকা আর বাতিলের নিয়ম'),
        ];
    }

    private static function version(string $file): string
    {
        $path = POTHIK_DIR . $file;

        return is_readable($path) ? (string) filemtime($path) : POTHIK_VERSION;
    }

    /**
     * @param array<int, array<string, mixed>> $categories
     * @return array<int, array<string, mixed>>
     */
    public static function category(array $categories): array
    {
        array_unshift($categories, ['slug' => 'hejazer-kafela', 'title' => 'Hejazer Kafela']);

        return $categories;
    }

    public static function editor_assets(): void
    {
        $packages = [];
        foreach (PackageStore::all() as $package) {
            if (($package['status'] ?? 'draft') !== 'published') {
                continue;
            }
            $title = I18n::field($package, 'title');
            $packages[] = [
                'value' => (string) ($package['id'] ?? ''),
                'label' => $title !== '' ? $title : I18n::t('Untitled package'),
            ];
        }
        wp_enqueue_style('hejazer-kafela-editor');
        wp_localize_script('hejazer-kafela-blocks', 'hejazerKafelaBlocks', [
            'packages' => $packages,
            'groups' => Library::groups(),
            'parts' => self::parts(),
            'i18n' => [
                'catalog' => I18n::t('Umrah packages'),
                'finder' => Markup::tr('Show search and filters', 'খোঁজা আর ফিল্টার দেখান'),
                'finderHelp' => Markup::tr('Shows when three or more packages are published.', 'তিনটা বা বেশি প্যাকেজ প্রকাশিত থাকলে দেখা যাবে।'),
                'hero' => Markup::tr('Show the top banner and booking steps', 'উপরের ব্যানার আর বুকিংয়ের ধাপ দেখান'),
                'columns' => Markup::tr('Columns', 'কলাম'),
                'limit' => Markup::tr('How many packages (0 = all)', 'কয়টা প্যাকেজ (০ = সব)'),
                'package' => Markup::tr('Package', 'প্যাকেজ'),
                'fromLink' => Markup::tr('The one the visitor opened', 'ভিজিটর যেটা খুলেছেন'),
                'part' => Markup::tr('Part', 'অংশ'),
                'ownLayout' => Markup::tr('Arrange the parts myself', 'অংশগুলো নিজে সাজাব'),
                'listHeading' => Markup::tr('Heading over the packages', 'প্যাকেজগুলোর উপরের শিরোনাম'),
                'listHeadingHelp' => Markup::tr('Shown until a visitor opens a package. Leave empty for the usual heading.', 'কেউ একটা প্যাকেজ খোলার আগে দেখা যায়। খালি রাখলে সাধারণ শিরোনাম আসবে।'),
                'ownLayoutHelp' => Markup::tr('Turns the package page into separate blocks you can move, remove or add to.', 'প্যাকেজের পেজ আলাদা আলাদা ব্লকে ভাগ হবে, যা সরানো, বাদ দেওয়া বা নতুন কিছু যোগ করা যায়।'),
                'noPackage' => Markup::tr('Publish a package to see it here.', 'এখানে দেখতে হলে একটা প্যাকেজ প্রকাশ করুন।'),
                'show' => Markup::tr('What to show', 'কী দেখাবে'),
                'buttons' => Markup::tr('WhatsApp and call buttons', 'WhatsApp আর কলের বোতাম'),
                'details' => Markup::tr('Phone, WhatsApp and licence', 'ফোন, WhatsApp আর লাইসেন্স'),
                'brand' => Markup::tr('Logo or agency name', 'লোগো বা এজেন্সির নাম'),
                'licence' => Markup::tr('Licence and membership', 'লাইসেন্স আর সদস্যপদ'),
                'position' => Markup::tr('Position', 'অবস্থান'),
                'left' => Markup::tr('Left', 'বামে'),
                'center' => Markup::tr('Centre', 'মাঝে'),
                'right' => Markup::tr('Right', 'ডানে'),
                'settings' => I18n::t('Settings'),
                'library' => Markup::tr('Hejazer designs', 'হেজাজের ডিজাইন'),
                'search' => Markup::tr('Search designs', 'ডিজাইন খুঁজুন'),
                'all' => Markup::tr('All designs', 'সব ডিজাইন'),
                'insert' => Markup::tr('Insert', 'বসান'),
                'none' => Markup::tr('No design matches.', 'কোনো ডিজাইন মেলেনি।'),
                'inserted' => Markup::tr('Design added.', 'ডিজাইন বসানো হয়েছে।'),
                'emptyOffice' => Markup::tr('Add a phone or WhatsApp number in Hejazer Kafela → Settings.', 'Hejazer Kafela → Settings-এ ফোন বা WhatsApp নম্বর দিন।'),
                'emptyLicence' => Markup::tr('Your licence number shows here. Add it in Hejazer Kafela → Settings.', 'এখানে আপনার লাইসেন্স নম্বর আসবে। Hejazer Kafela → Settings-এ সেটা দিন।'),
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $attrs
     */
    public static function render_catalog(array $attrs): string
    {
        $html = PackagePage::catalog_shortcode([
            'hero' => empty($attrs['hero']) ? 'no' : 'yes',
            'finder' => empty($attrs['finder']) ? 'no' : 'yes',
            'columns' => (string) (int) ($attrs['columns'] ?? 3),
            'limit' => (string) (int) ($attrs['limit'] ?? 0),
        ]);

        return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
    }

    /**
     * @param array<string, mixed> $attrs
     */
    public static function render_package(array $attrs, string $content, \WP_Block $block): string
    {
        $id = sanitize_key((string) ($attrs['packageId'] ?? ''));
        $package = PackagePage::shown($id, false);
        if ($package === null || count($block->inner_blocks) === 0) {
            return '<div ' . get_block_wrapper_attributes() . '>' . PackagePage::embed($id, sanitize_text_field((string) ($attrs['heading'] ?? ''))) . '</div>';
        }
        // The user's own arrangement of the parts. Rendered here, so nothing runs for the list of packages.
        $html = '';
        foreach ($block->inner_blocks as $inner) {
            $html .= $inner->render();
        }

        return '<div ' . get_block_wrapper_attributes() . '>' . $html . PackagePage::part('schema', $package) . '</div>';
    }

    /**
     * @param array<string, mixed> $attrs
     */
    public static function render_part(array $attrs, string $content, \WP_Block $block): string
    {
        $id = sanitize_key((string) ($attrs['packageId'] ?? ''));
        if ($id === '') {
            $id = sanitize_key((string) ($block->context['hejazer-kafela/packageId'] ?? ''));
        }
        $package = PackagePage::shown($id, wp_is_serving_rest_request() && current_user_can('edit_posts'));
        $html = $package === null ? '' : PackagePage::part((string) ($attrs['part'] ?? 'prices'), $package);

        return $html === '' ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
    }

    /**
     * @param array<string, mixed> $attrs
     */
    public static function render_office(array $attrs): string
    {
        $contact = PackageStore::contact([]);
        $wa = Format::whatsapp_href($contact['whatsapp'], I18n::t('I want to ask about Umrah.'));
        $licence = array_values(array_filter([
            $contact['license'] !== '' ? sprintf(I18n::t('Hajj & Umrah licence %s'), $contact['license']) : '',
            $contact['membership'],
        ]));
        $show = (string) ($attrs['show'] ?? 'buttons');
        $html = '';
        if ($show === 'brand') {
            $html = $contact['logo_url'] !== ''
                ? '<img src="' . esc_url($contact['logo_url']) . '" alt="' . esc_attr($contact['agency']) . '">'
                : '<strong>' . esc_html($contact['agency']) . '</strong>';
            $html = '<a class="hk-office-brand" href="' . esc_url(home_url('/')) . '">' . $html . '</a>';
        } elseif ($show === 'licence') {
            $html = $licence === [] ? '' : '<span>' . esc_html(implode(' · ', $licence)) . '</span>';
        } elseif ($show === 'details') {
            if ($contact['phone_href'] !== '') {
                $html .= '<a href="' . esc_url($contact['phone_href']) . '">' . esc_html($contact['phone']) . '</a>';
            }
            if ($wa !== '') {
                $html .= '<a href="' . esc_url($wa) . '" target="_blank" rel="noopener">' . esc_html(I18n::t('Ask on WhatsApp')) . '</a>';
            }
            foreach ($licence as $line) {
                $html .= '<span>' . esc_html($line) . '</span>';
            }
        } else {
            if ($wa !== '') {
                $html .= '<a class="hk-office-btn is-wa" href="' . esc_url($wa) . '" target="_blank" rel="noopener">' . esc_html(I18n::t('Ask on WhatsApp')) . '</a>';
            }
            if ($contact['phone_href'] !== '') {
                $html .= '<a class="hk-office-btn is-call" href="' . esc_url($contact['phone_href']) . '">' . esc_html($contact['phone']) . '</a>';
            }
        }
        if ($html === '') {
            return '';
        }
        $justify = in_array($attrs['justify'] ?? 'left', ['left', 'center', 'right'], true) ? (string) $attrs['justify'] : 'left';

        return '<div ' . get_block_wrapper_attributes(['class' => 'hk-office is-' . sanitize_html_class($show) . ' is-at-' . $justify]) . '>' . $html . '</div>';
    }

    /**
     * A page template with nothing of the theme around the content, for designs with their own header and footer.
     *
     * @param array<string, string> $templates
     * @return array<string, string>
     */
    public static function page_template(array $templates): array
    {
        $templates[self::CANVAS] = Markup::tr('Hejazer Kafela: full page', 'Hejazer Kafela: পুরো পেজ');

        return $templates;
    }

    public static function canvas(string $template): string
    {
        if (!is_page() || get_page_template_slug((int) get_queried_object_id()) !== self::CANVAS) {
            return $template;
        }
        if ($template === POTHIK_DIR . 'templates/front.php') {
            return $template;
        }

        return POTHIK_DIR . 'templates/canvas.php';
    }
}
