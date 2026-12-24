<?php
/**
 * The design library. Designs are ordinary WordPress block patterns, so they also show in the
 * editor's own Patterns tab. Any pattern in one of the groups below appears in the library, which
 * is how an add-on adds more designs.
 *
 * @package Pothik
 */

declare(strict_types=1);

namespace Pothik\Blocks;

if (!defined('ABSPATH')) {
    exit;
}

final class Library
{
    /**
     * Pattern category => label, in the order the library shows them.
     *
     * @return array<string, string>
     */
    public static function groups(): array
    {
        return [
            'hejazer-kafela-pages' => Markup::tr('Full pages', 'পুরো পেজ'),
            'hejazer-kafela-hero' => Markup::tr('Top banners', 'উপরের ব্যানার'),
            'hejazer-kafela-packages' => Markup::tr('Packages', 'প্যাকেজ'),
            'hejazer-kafela-content' => Markup::tr('Information', 'তথ্য'),
            'hejazer-kafela-contact' => Markup::tr('Contact', 'যোগাযোগ'),
            'hejazer-kafela-frame' => Markup::tr('Header and footer', 'হেডার আর ফুটার'),
        ];
    }

    public static function init(): void
    {
        foreach (self::groups() as $slug => $label) {
            register_block_pattern_category($slug, ['label' => 'Hejazer Kafela: ' . $label]);
        }
        self::add_folder(POTHIK_DIR . 'patterns', 'hejazer-kafela');
        do_action('pothik_register_designs');
    }

    /**
     * Register every design file in a folder. Each file returns the arguments of register_block_pattern().
     */
    public static function add_folder(string $folder, string $namespace): void
    {
        $files = glob(trailingslashit($folder) . '*.php');
        foreach (is_array($files) ? $files : [] as $file) {
            $design = self::load($file);
            if (!is_array($design) || !isset($design['title'], $design['content'])) {
                continue;
            }
            register_block_pattern($namespace . '/' . basename($file, '.php'), $design + ['viewportWidth' => 1280]);
        }
    }

    /**
     * One design file, read in a scope of its own.
     */
    private static function load(string $file): mixed
    {
        return include $file;
    }

    /**
     * The blocks of a registered design, for building a page out of sections.
     */
    public static function content(string $name): string
    {
        $pattern = \WP_Block_Patterns_Registry::get_instance()->get_registered($name);

        return is_array($pattern) ? (string) ($pattern['content'] ?? '') : '';
    }
}
