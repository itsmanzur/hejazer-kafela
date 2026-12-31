<?php
/**
 * Packages and settings in one file, to keep safe or to move to another site.
 * Inquiries and receipts are personal data and are never in the file.
 *
 * @package Pothik
 */

declare(strict_types=1);

namespace Pothik;

use Pothik\Admin\Settings;

if (!defined('ABSPATH')) {
    exit;
}

final class Backup
{
    private const FORMAT = 'hejazer-kafela-backup';
    private const VERSION = 1;
    private const MAX_BYTES = 5 * MB_IN_BYTES;
    private const MAX_PACKAGES = 500;

    /** Settings that belong to one site: its own media library, and the choice to wipe data. */
    private const LOCAL_SETTINGS = ['logo_id', 'logo_url', 'delete_on_uninstall'];

    /**
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        $settings = get_option('pothik_settings', []);

        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'plugin' => POTHIK_VERSION,
            'created' => gmdate('c'),
            'packages' => array_map(
                static fn (array $row): array => array_diff_key($row, array_flip(PackageStore::PICTURES)),
                array_values(array_filter(PackageStore::all(), static fn (array $row): bool => empty($row['demo'])))
            ),
            'settings' => array_diff_key(is_array($settings) ? $settings : [], array_flip(self::LOCAL_SETTINGS)),
        ];
    }

    public static function handle_export(): void
    {
        check_admin_referer('pothik_backup');
        if (!Access::can('settings', 'edit') || !Access::can('packages', 'view')) {
            Access::deny();
        }
        $json = wp_json_encode(self::data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        nocache_headers();
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="hejazer-kafela-' . gmdate('Y-m-d') . '.json"');
        echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a JSON file download, not a page.
        exit;
    }

    /**
     * Read a backup. Packages that this site already has are left alone, and every value goes through
     * the same cleaning as the package form and the settings form.
     *
     * @return array{added: int, skipped: int}|null Null when this is not a backup file.
     */
    public static function import(string $json, bool $with_settings): ?array
    {
        $data = json_decode($json, true, 32);
        if (!is_array($data) || ($data['format'] ?? '') !== self::FORMAT || (int) ($data['version'] ?? 0) > self::VERSION || !is_array($data['packages'] ?? null)) {
            return null;
        }
        $result = PackageStore::import(array_slice($data['packages'], 0, self::MAX_PACKAGES));

        if ($with_settings && is_array($data['settings'] ?? null)) {
            $before = get_option('pothik_settings', []);
            $before = is_array($before) ? $before : [];
            $incoming = array_diff_key(array_filter($data['settings'], 'is_scalar'), array_flip(self::LOCAL_SETTINGS));
            $after = Settings::sanitize(array_merge($before, $incoming));
            update_option('pothik_settings', $after, false);
            Country::flush();
            do_action('pothik_settings_saved', $before, $after);
        }

        return $result;
    }

    public static function handle_import(): void
    {
        check_admin_referer('pothik_backup');
        if (!Access::can('settings', 'edit') || !Access::can('packages', 'edit')) {
            Access::deny();
        }

        $flash = ['backup_bad' => 1];
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- a server path, checked with is_uploaded_file().
        $path = isset($_FILES['backup']['tmp_name']) && is_string($_FILES['backup']['tmp_name']) ? $_FILES['backup']['tmp_name'] : '';
        if ($path !== '' && is_uploaded_file($path) && (int) filesize($path) <= self::MAX_BYTES) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local upload.
            $result = self::import((string) file_get_contents($path), !empty($_POST['with_settings']));
            if ($result !== null) {
                $flash = ['backup_added' => $result['added'] + 1, 'backup_skipped' => $result['skipped'] + 1];
            }
        }

        wp_safe_redirect(Admin\View::url('pothik-settings', $flash) . '#data');
        exit;
    }
}
