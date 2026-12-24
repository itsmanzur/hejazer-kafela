<?php
/**
 * Builds core block markup for the design library, so every design is made of plain WordPress blocks.
 *
 * @package Pothik
 */

declare(strict_types=1);

namespace Pothik\Blocks;

use Pothik\I18n;

if (!defined('ABSPATH')) {
    exit;
}

final class Markup
{
    /**
     * The text in the language the user works in.
     */
    public static function tr(string $en, string $bn): string
    {
        return I18n::is_bn() ? $bn : $en;
    }

    /**
     * @param array<string, mixed> $attrs
     */
    private static function wrap(string $name, array $attrs, string $html): string
    {
        return get_comment_delimited_block_content('core/' . $name, $attrs, $html) . "\n";
    }

    /**
     * @param array<string, mixed> $attrs
     */
    public static function dynamic(string $name, array $attrs = []): string
    {
        return get_comment_delimited_block_content($name, $attrs, '') . "\n";
    }

    /**
     * A block of another plugin, or one of ours, around ready-made markup.
     *
     * @param array<string, mixed> $attrs
     */
    public static function wrap_block(string $name, array $attrs, string $html): string
    {
        return get_comment_delimited_block_content($name, $attrs, $html) . "\n";
    }

    /**
     * Class and style attributes in the form the block editor saves them.
     *
     * @param array<int, string> $classes
     * @param array<string, mixed> $style
     */
    private static function props(array $classes, array $style, string $extra_css = ''): string
    {
        $made = $style === [] ? [] : wp_style_engine_get_styles($style);
        $color = is_array($style['color'] ?? null) ? $style['color'] : [];
        if (isset($color['text'])) {
            $classes[] = 'has-text-color';
        }
        if (isset($color['background']) || isset($color['gradient'])) {
            $classes[] = 'has-background';
        }
        if (isset($style['border']['color'])) {
            $classes[] = 'has-border-color';
        }
        $css = rtrim((string) ($made['css'] ?? ''), ';');
        if ($extra_css !== '') {
            $css = $css === '' ? $extra_css : $css . ';' . $extra_css;
        }
        $out = '';
        $classes = array_values(array_unique(array_filter($classes)));
        if ($classes !== []) {
            $out .= ' class="' . esc_attr(implode(' ', $classes)) . '"';
        }
        if ($css !== '') {
            $out .= ' style="' . esc_attr($css) . '"';
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $style
     * @param array<string, mixed> $attrs align, layout, tagName, className, metadata
     */
    public static function group(string $inner, array $style = [], array $attrs = []): string
    {
        $tag = (string) ($attrs['tagName'] ?? 'div');
        $classes = ['wp-block-group'];
        if (isset($attrs['align'])) {
            $classes[] = 'align' . $attrs['align'];
        }
        if (isset($attrs['className'])) {
            $classes[] = (string) $attrs['className'];
        }
        $all = $attrs;
        if ($style !== []) {
            $all['style'] = $style;
        }
        $all['layout'] = $attrs['layout'] ?? ['type' => 'default'];

        return self::wrap('group', $all, '<' . $tag . self::props($classes, $style) . '>' . $inner . '</' . $tag . '>');
    }

    /**
     * A full-width band with its content held to one width.
     *
     * @param array<string, mixed> $color
     */
    public static function band(string $inner, array $color, string $name, string $width = '1140px', string $pad = '88px'): string
    {
        return self::group($inner, [
            'color' => $color,
            'spacing' => [
                'padding' => ['top' => $pad, 'right' => '24px', 'bottom' => $pad, 'left' => '24px'],
                'margin' => ['top' => '0', 'bottom' => '0'],
            ],
        ], [
            'align' => 'full',
            'metadata' => ['name' => $name],
            'layout' => ['type' => 'constrained', 'contentSize' => $width, 'wideSize' => $width],
        ]);
    }

    /**
     * @param array<string, mixed> $style
     */
    public static function heading(string $text, int $level, array $style = [], string $align = ''): string
    {
        $attrs = [];
        $classes = ['wp-block-heading'];
        if ($align !== '') {
            $attrs['textAlign'] = $align;
            $classes[] = 'has-text-align-' . $align;
        }
        if ($level !== 2) {
            $attrs['level'] = $level;
        }
        if ($style !== []) {
            $attrs['style'] = $style;
        }

        return self::wrap('heading', $attrs, '<h' . $level . self::props($classes, $style) . '>' . esc_html($text) . '</h' . $level . '>');
    }

    /**
     * @param array<string, mixed> $style
     */
    public static function text(string $text, array $style = [], string $align = ''): string
    {
        $attrs = [];
        $classes = [];
        if ($align !== '') {
            $attrs['align'] = $align;
            $classes[] = 'has-text-align-' . $align;
        }
        if ($style !== []) {
            $attrs['style'] = $style;
        }

        return self::wrap('paragraph', $attrs, '<p' . self::props($classes, $style) . '>' . esc_html($text) . '</p>');
    }

    /**
     * @param array<int, array{0: string, 1: string, 2: array<string, mixed>}> $buttons text, url, style
     */
    public static function buttons(array $buttons, string $justify = 'left'): string
    {
        $inner = '';
        foreach ($buttons as [$text, $url, $style]) {
            $link = self::props(['wp-block-button__link'], $style);
            // The editor puts wp-element-button last.
            $link = str_replace('wp-block-button__link', 'wp-block-button__link wp-element-button', $link);
            $href = $url === '' ? '' : ' href="' . esc_url($url) . '"';
            $inner .= self::wrap('button', ['style' => $style], '<div class="wp-block-button"><a' . $link . $href . '>' . esc_html($text) . '</a></div>');
        }

        return self::wrap('buttons', ['layout' => ['type' => 'flex', 'justifyContent' => $justify]], '<div class="wp-block-buttons">' . $inner . '</div>');
    }

    /**
     * @param array<int, array{0: string, 1?: string}> $columns inner markup, width
     */
    public static function columns(array $columns, string $gap = '24px', string $valign = '', string $top = ''): string
    {
        $inner = '';
        foreach ($columns as $column) {
            $attrs = [];
            $classes = ['wp-block-column'];
            $css = '';
            if ($valign !== '') {
                $attrs['verticalAlignment'] = $valign;
                $classes[] = 'is-vertically-aligned-' . $valign;
            }
            if (($column[1] ?? '') !== '') {
                $attrs['width'] = $column[1];
                $css = 'flex-basis:' . $column[1];
            }
            $inner .= self::wrap('column', $attrs, '<div' . self::props($classes, [], $css) . '>' . $column[0] . '</div>');
        }
        $spacing = ['blockGap' => ['top' => $gap, 'left' => $gap]];
        $style = [];
        if ($top !== '') {
            $spacing['margin'] = ['top' => $top];
            $style = ['spacing' => ['margin' => ['top' => $top]]];
        }
        $attrs = ['style' => ['spacing' => $spacing]];
        $classes = ['wp-block-columns'];
        if ($valign !== '') {
            $attrs = ['verticalAlignment' => $valign] + $attrs;
            $classes[] = 'are-vertically-aligned-' . $valign;
        }

        return self::wrap('columns', $attrs, '<div' . self::props($classes, $style) . '>' . $inner . '</div>');
    }

    public static function image(string $url, string $alt = '', string $align = ''): string
    {
        $attrs = ['sizeSlug' => 'full', 'linkDestination' => 'none'];
        $classes = ['wp-block-image'];
        if ($align !== '') {
            $attrs = ['align' => $align] + $attrs;
            $classes[] = 'align' . $align;
        }
        $classes[] = 'size-full';
        $style = ['spacing' => ['margin' => ['top' => '0', 'bottom' => '0']]];
        $attrs['style'] = $style;

        return self::wrap('image', $attrs, '<figure' . self::props($classes, $style) . '><img src="' . esc_url($url) . '" alt="' . esc_attr($alt) . '"/></figure>');
    }

    /**
     * One question that opens on click.
     *
     * @param array<string, mixed> $style
     */
    public static function question(string $question, string $answer, array $style): string
    {
        return self::wrap('details', ['style' => $style], '<details' . self::props(['wp-block-details'], $style) . '><summary>' . esc_html($question) . '</summary>' . self::text($answer) . '</details>');
    }
}
