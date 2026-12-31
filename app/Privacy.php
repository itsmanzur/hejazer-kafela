<?php
/**
 * What the office keeps about a person, found by phone number, and how long inquiries are kept.
 * WordPress's own export and erase tools look people up by email, which inquiries do not have.
 *
 * @package Pothik
 */

declare(strict_types=1);

namespace Pothik;

use Pothik\Admin\Settings;

if (!defined('ABSPATH')) {
    exit;
}
// Own table, table name is a fixed prefix + constant; every value goes through $wpdb->prepare().
// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB

final class Privacy
{
    public const CRON = 'pothik_daily';
    public const KEEP_MONTHS = [0, 6, 12, 24, 36];
    private const BATCH = 200;
    private const MIN_DIGITS = 8;

    public static function register(): void
    {
        add_action('init', [self::class, 'schedule']);
        add_action(self::CRON, [self::class, 'daily']);
        add_action('admin_post_pothik_person_data', [self::class, 'handle_person']);
    }

    public static function schedule(): void
    {
        if (!wp_next_scheduled(self::CRON)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::CRON);
        }
    }

    public static function daily(): void
    {
        Trash::purge_old();
        self::expire_inquiries();
    }

    /**
     * Delete inquiries older than the office chose to keep them. Does nothing unless a period is set.
     */
    public static function expire_inquiries(): int
    {
        $months = (int) (Settings::get_all()['keep_months'] ?? 0);
        if ($months < 1) {
            return 0;
        }
        global $wpdb;
        $table = InquiryRepository::table_name();
        $limit = gmdate('Y-m-d H:i:s', (int) strtotime('-' . $months . ' months'));
        $last = 0;
        $deleted = 0;
        do {
            $rows = $wpdb->get_results(
                $wpdb->prepare("SELECT * FROM {$table} WHERE created_gmt < %s AND id > %d ORDER BY id ASC LIMIT %d", $limit, $last, self::BATCH)
            );
            $rows = is_array($rows) ? $rows : [];
            foreach ($rows as $row) {
                $last = (int) $row->id;
                /**
                 * Whether an old inquiry may be deleted, for add-ons that still need it.
                 *
                 * @param bool                 $expire
                 * @param array<string, mixed> $row
                 */
                if (!apply_filters('pothik_inquiry_expires', true, InquiryRepository::format_row($row))) {
                    continue;
                }
                if (InquiryRepository::erase((string) ($row->uuid !== '' ? $row->uuid : $row->id))) {
                    $deleted++;
                }
            }
        } while (count($rows) === self::BATCH);

        return $deleted;
    }

    /**
     * The same number however it was typed: 01711-000000, +880 1711 000000 or in Bangla digits.
     */
    public static function same_phone(string $a, string $b): bool
    {
        $a = ltrim((string) preg_replace('/\D+/', '', Format::digits($a)), '0');
        $b = ltrim((string) preg_replace('/\D+/', '', Format::digits($b)), '0');
        if (min(strlen($a), strlen($b)) < self::MIN_DIGITS) {
            return false;
        }

        return strlen($a) >= strlen($b) ? str_ends_with($a, $b) : str_ends_with($b, $a);
    }

    /**
     * Inquiries of one phone or WhatsApp number, in the list and in the trash.
     *
     * @return array{rows: array<int, object>, trash: array<int, int>}
     */
    public static function find(string $phone): array
    {
        global $wpdb;
        $table = InquiryRepository::table_name();
        $rows = [];
        $last = 0;
        do {
            $batch = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} WHERE id > %d ORDER BY id ASC LIMIT %d", $last, self::BATCH));
            $batch = is_array($batch) ? $batch : [];
            foreach ($batch as $row) {
                $last = (int) $row->id;
                if (self::same_phone((string) $row->phone, $phone) || self::same_phone((string) $row->whatsapp, $phone)) {
                    $rows[] = $row;
                }
            }
        } while (count($batch) === self::BATCH);

        $trash = [];
        foreach (Trash::items('inquiry') as $item) {
            if (self::same_phone((string) ($item['row']['phone'] ?? ''), $phone) || self::same_phone((string) ($item['row']['whatsapp'] ?? ''), $phone)) {
                $rows[] = (object) $item['row'];
                $trash[] = $item['id'];
            }
        }

        return ['rows' => $rows, 'trash' => $trash];
    }

    /**
     * Delete every inquiry of one number for good. Returns how many there were.
     */
    public static function erase(string $phone): int
    {
        $found = self::find($phone);
        foreach ($found['trash'] as $id) {
            $item = Trash::find($id);
            Trash::purge($id);
            if ($item !== null) {
                // Announced again, so that an add-on drops anything it still keeps about this inquiry.
                do_action('pothik_inquiry_deleted', $item['item_id'], $item['row']);
            }
        }
        $live = array_slice($found['rows'], 0, count($found['rows']) - count($found['trash']));
        $done = count($found['trash']);
        foreach ($live as $row) {
            if (InquiryRepository::erase((string) ($row->uuid !== '' ? $row->uuid : $row->id))) {
                $done++;
            }
        }

        return $done;
    }

    public static function handle_person(): void
    {
        check_admin_referer('pothik_person_data');
        $op = isset($_POST['op']) ? sanitize_key(wp_unslash((string) $_POST['op'])) : '';
        if (!Access::can('settings', 'edit') || !Access::can('inquiries', $op === 'erase' ? 'edit' : 'view')) {
            Access::deny();
        }
        $phone = isset($_POST['phone']) ? sanitize_text_field(wp_unslash((string) $_POST['phone'])) : '';

        $flash = ['person_none' => 1];
        if ($op === 'export') {
            $rows = self::find($phone)['rows'];
            if ($rows !== []) {
                InquiryRepository::send_csv($rows);
            }
        } elseif ($op === 'erase' && self::erase($phone) > 0) {
            $flash = ['person_erased' => 1];
        }

        wp_safe_redirect(Admin\View::url('pothik-settings', $flash) . '#data');
        exit;
    }
}
