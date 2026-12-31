<?php
/**
 * Deleted packages, inquiries and receipts, kept for 30 days so that a wrong click can be undone.
 * A deleted item leaves its own list or table at once; only a copy lives here.
 *
 * @package Pothik
 */

declare(strict_types=1);

namespace Pothik;

if (!defined('ABSPATH')) {
    exit;
}
// Own table, table name is a fixed prefix + constant; every value goes through $wpdb->prepare()/insert()/delete().
// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB

final class Trash
{
    public const DAYS = 30;
    public const PER_PAGE = 20;

    /** Kind of item to the area of Access that owns it and the screen that lists it. */
    public const KINDS = [
        'package' => ['area' => 'packages', 'page' => 'pothik-package'],
        'inquiry' => ['area' => 'inquiries', 'page' => 'pothik-inquiries'],
        'receipt' => ['area' => 'receipt', 'page' => 'pothik-receipt'],
    ];

    public static function table_name(): string
    {
        global $wpdb;

        return $wpdb->prefix . 'pothik_trash';
    }

    public static function init_table(): void
    {
        global $wpdb;
        $table = self::table_name();
        $charset_collate = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        dbDelta("CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            kind varchar(20) NOT NULL DEFAULT '',
            item_id varchar(50) NOT NULL DEFAULT '',
            title varchar(160) NOT NULL DEFAULT '',
            data longtext NOT NULL,
            deleted_by bigint(20) unsigned NOT NULL DEFAULT 0,
            deleted_gmt datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY kind_item (kind,item_id),
            KEY deleted_gmt (deleted_gmt)
        ) {$charset_collate};");
    }

    /**
     * Keep a copy of an item. Callers delete the item only when this returns true.
     *
     * @param array<string, mixed> $row
     */
    public static function put(string $kind, string $item_id, string $title, array $row): bool
    {
        if (!isset(self::KINDS[$kind])) {
            return false;
        }
        /**
         * Let add-ons keep their own data with the item. They get it back in pothik_item_restored.
         *
         * @param array<string, mixed> $row
         * @param string               $kind    package, inquiry or receipt.
         * @param string               $item_id
         */
        $row = (array) apply_filters('pothik_trash_row', $row, $kind, $item_id);
        $data = wp_json_encode($row);
        if (!is_string($data)) {
            return false;
        }
        global $wpdb;

        return (bool) $wpdb->insert(
            self::table_name(),
            [
                'kind' => $kind,
                'item_id' => $item_id,
                'title' => mb_substr($title, 0, 160),
                'data' => $data,
                'deleted_by' => get_current_user_id(),
                'deleted_gmt' => gmdate('Y-m-d H:i:s'),
            ],
            ['%s', '%s', '%s', '%s', '%d', '%s']
        );
    }

    /**
     * @return array{id: int, kind: string, item_id: string, title: string, row: array<string, mixed>, deleted_gmt: string}|null
     */
    public static function find(int $id): ?array
    {
        global $wpdb;
        $table = self::table_name();
        $raw = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id), ARRAY_A);

        return is_array($raw) ? self::shape($raw) : null;
    }

    /**
     * The newest copy of one deleted item.
     *
     * @return array{id: int, kind: string, item_id: string, title: string, row: array<string, mixed>, deleted_gmt: string}|null
     */
    public static function latest(string $kind, string $item_id): ?array
    {
        global $wpdb;
        $table = self::table_name();
        $raw = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$table} WHERE kind = %s AND item_id = %s ORDER BY id DESC LIMIT 1", $kind, $item_id),
            ARRAY_A
        );

        return is_array($raw) ? self::shape($raw) : null;
    }

    public static function count(string $kind): int
    {
        global $wpdb;
        $table = self::table_name();

        return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM {$table} WHERE kind = %s", $kind));
    }

    /**
     * Newest first. A page below 1 returns everything.
     *
     * @return array<int, array{id: int, kind: string, item_id: string, title: string, row: array<string, mixed>, deleted_gmt: string}>
     */
    public static function items(string $kind, int $page = 0): array
    {
        global $wpdb;
        $table = self::table_name();
        $rows = $page < 1
            ? $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} WHERE kind = %s ORDER BY id DESC", $kind), ARRAY_A)
            : $wpdb->get_results(
                $wpdb->prepare("SELECT * FROM {$table} WHERE kind = %s ORDER BY id DESC LIMIT %d OFFSET %d", $kind, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
                ARRAY_A
            );

        return is_array($rows) ? array_map([self::class, 'shape'], $rows) : [];
    }

    /**
     * Put an item back where it was. The copy stays in the trash when that fails.
     */
    public static function restore(int $id): bool
    {
        $item = self::find($id);
        if ($item === null || $item['row'] === []) {
            return false;
        }
        $done = match ($item['kind']) {
            'package' => PackageStore::restore($item['row']),
            'inquiry' => InquiryRepository::restore($item['row']),
            'receipt' => ReceiptStore::restore($item['row']),
            default => false,
        };
        if (!$done) {
            return false;
        }
        self::purge($id);
        do_action('pothik_item_restored', $item['kind'], $item['item_id'], $item['row']);

        return true;
    }

    /**
     * Delete one copy for good.
     */
    public static function purge(int $id): void
    {
        global $wpdb;
        $wpdb->delete(self::table_name(), ['id' => $id], ['%d']);
    }

    public static function purge_kind(string $kind): void
    {
        global $wpdb;
        $wpdb->delete(self::table_name(), ['kind' => $kind], ['%s']);
    }

    public static function purge_old(): void
    {
        global $wpdb;
        $table = self::table_name();
        $limit = gmdate('Y-m-d H:i:s', time() - self::DAYS * DAY_IN_SECONDS);
        $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE deleted_gmt < %s", $limit));
    }

    /**
     * Restore, delete for good, or empty: the buttons of the trash screens.
     */
    public static function handle(): void
    {
        check_admin_referer('pothik_trash');
        $kind = isset($_POST['kind']) ? sanitize_key(wp_unslash((string) $_POST['kind'])) : '';
        if (!isset(self::KINDS[$kind]) || !Access::can(self::KINDS[$kind]['area'], 'edit')) {
            Access::deny();
        }
        $op = isset($_POST['op']) ? sanitize_key(wp_unslash((string) $_POST['op'])) : '';
        $id = isset($_POST['trash_id']) ? absint(wp_unslash($_POST['trash_id'])) : 0;

        $flash = [];
        if ($op === 'empty') {
            self::purge_kind($kind);
            $flash = ['purged' => 1];
        } else {
            // The id must belong to the kind this user was checked for.
            $item = self::find($id);
            if ($item !== null && $item['kind'] === $kind) {
                if ($op === 'restore') {
                    $flash = self::restore($id) ? ['restored' => 1] : ['restore_failed' => 1];
                } elseif ($op === 'purge') {
                    self::purge($id);
                    $flash = ['purged' => 1];
                }
            }
        }

        wp_safe_redirect(Admin\View::url(self::KINDS[$kind]['page'], ['view' => 'trash'] + $flash));
        exit;
    }

    /**
     * "Undo" in the message after a package was deleted.
     */
    public static function ajax_undo(): void
    {
        check_ajax_referer('pothik_admin', 'nonce');
        if (!Access::can('packages', 'edit')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }
        $item = self::latest('package', isset($_POST['package_id']) ? sanitize_key(wp_unslash((string) $_POST['package_id'])) : '');
        if ($item === null || !self::restore($item['id'])) {
            wp_send_json_error(['message' => I18n::t('This could not be restored.')], 404);
        }
        wp_send_json_success(['id' => $item['item_id']]);
    }

    /**
     * @param array<string, mixed> $raw
     * @return array{id: int, kind: string, item_id: string, title: string, row: array<string, mixed>, deleted_gmt: string}
     */
    private static function shape(array $raw): array
    {
        $row = json_decode((string) ($raw['data'] ?? ''), true);

        return [
            'id' => (int) ($raw['id'] ?? 0),
            'kind' => (string) ($raw['kind'] ?? ''),
            'item_id' => (string) ($raw['item_id'] ?? ''),
            'title' => (string) ($raw['title'] ?? ''),
            'row' => is_array($row) ? $row : [],
            'deleted_gmt' => (string) ($raw['deleted_gmt'] ?? ''),
        ];
    }
}
