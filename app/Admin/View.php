<?php
/**
 * Links between admin screens that carry view parameters (which package, which page of a list,
 * which filter). Every such link carries a nonce, and a parameter is only read back after that
 * nonce verifies for a signed-in plugin user. A link without a valid nonce shows the default view.
 *
 * @package Pothik
 */

declare(strict_types=1);

namespace Pothik\Admin;

use Pothik\Access;

if (!defined('ABSPATH')) {
    exit;
}

final class View
{
    public const ACTION = 'pothik_view';
    public const FIELD = '_pkv';

    /**
     * Admin URL for a plugin screen. Empty values are left out; any remaining argument adds the view nonce.
     *
     * @param array<string, scalar|null> $args
     */
    public static function url(string $page, array $args = []): string
    {
        $query = ['page' => $page];
        foreach ($args as $key => $value) {
            if ($value === null || $value === '' || $value === false) {
                continue;
            }
            $query[$key] = rawurlencode((string) $value);
        }
        if (count($query) > 1) {
            $query[self::FIELD] = wp_create_nonce(self::ACTION);
        }

        return add_query_arg($query, admin_url('admin.php'));
    }

    public static function nonce(): string
    {
        return wp_create_nonce(self::ACTION);
    }

    /**
     * A view parameter from the current admin URL, sanitized as text.
     * Returns '' when the user has no plugin access, the nonce is missing or does not verify, or the key is absent.
     */
    public static function arg(string $key): string
    {
        if (!Access::any()) {
            return '';
        }

        $nonce = isset($_GET[self::FIELD]) ? sanitize_text_field(wp_unslash((string) $_GET[self::FIELD])) : '';
        if (!wp_verify_nonce($nonce, self::ACTION)) {
            return '';
        }

        if (!isset($_GET[$key]) || !is_scalar($_GET[$key])) {
            return '';
        }

        return sanitize_text_field(wp_unslash((string) $_GET[$key]));
    }

    /**
     * The plugin screen being shown, as WordPress resolved it from the menu ('' outside plugin screens).
     */
    public static function page(): string
    {
        global $plugin_page;

        return is_string($plugin_page) ? sanitize_key($plugin_page) : '';
    }
}
