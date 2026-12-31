<?php
/**
 * Data safety: two saves at once, the trash, one person's data, old inquiries, backup.
 * Writes rows and removes them. Use a local site only.
 * Run: wp eval-file tests/data-wp-test.php --user=1
 */

use Pothik\Backup;
use Pothik\InquiryRepository;
use Pothik\PackageStore;
use Pothik\Privacy;
use Pothik\ReceiptStore;
use Pothik\Trash;

if (!defined('ABSPATH')) {
    exit;
}

error_reporting(E_ALL);
global $wpdb;
$fail = 0;
$ok = static function (string $name, bool $cond, string $more = '') use (&$fail): void {
    echo ($cond ? 'ok   ' : 'FAIL ') . $name . ($cond ? '' : ' ' . $more) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
    if (!$cond) {
        $fail++;
    }
};

InquiryRepository::maybe_migrate();
$saved = [];
foreach (['pothik_packages', 'pothik_settings'] as $name) {
    $saved[$name] = get_option($name, null);
}
$inquiries = InquiryRepository::table_name();
$trash = Trash::table_name();
$old_rows = [
    $inquiries => (int) $wpdb->get_var("SELECT MAX(id) FROM {$inquiries}"), // phpcs:ignore WordPress.DB
    $trash => (int) $wpdb->get_var("SELECT MAX(id) FROM {$trash}"), // phpcs:ignore WordPress.DB
];
$events = [];
foreach (['pothik_package_deleted', 'pothik_inquiry_deleted', 'pothik_receipt_deleted', 'pothik_item_restored', 'pothik_package_saved'] as $hook) {
    add_action($hook, static function () use (&$events, $hook): void {
        $events[] = $hook;
    });
}

$package = static fn (string $id, array $more = []): array => $more + [
    'id' => $id, 'title' => 'Test ' . $id, 'status' => 'published', 'phone' => '+8801711000000',
    'inclusions' => ['Visa', 'Hotel'], 'prices' => ['quad' => 100000], 'bn' => ['title' => 'টেস্ট ' . $id, 'inclusions' => ['ভিসা']],
];
update_option('pothik_packages', [$package('zz-a'), $package('zz-b')], false);
PackageStore::restore(['id' => 'zz-a']); // Clears the list kept in memory.

// Two saves at once.
$ok('packages from before have revision 0', PackageStore::find('zz-a')['rev'] === 0);
$wpdb->update($wpdb->options, ['option_value' => serialize([$package('zz-a'), $package('zz-b'), $package('zz-c')])], ['option_name' => 'pothik_packages']); // phpcs:ignore
PackageStore::save('zz-a', ['title' => 'Mine'], 0);
$ok('a package added by somebody else meanwhile is kept', PackageStore::find('zz-c') !== null);
$ok('the save itself worked', PackageStore::find('zz-a')['rev'] === 1 && in_array('pothik_package_saved', $events, true));
$title = wp_json_encode(PackageStore::find('zz-a'));
$events = [];
$ok('a form opened before that save is a conflict', PackageStore::save('zz-a', ['title' => 'Theirs', 'days' => 9], 0) === 'conflict');
$ok('a conflict writes nothing and announces nothing', wp_json_encode(PackageStore::find('zz-a')) === $title && $events === []);
$typed = PackageStore::unsaved('zz-a');
$ok('what was typed is kept', ($typed['days'] ?? 0) === 9 && $typed['rev'] === 1);
$ok('saving again goes through', PackageStore::save('zz-a', ['days' => 9], $typed['rev']) === 'saved' && PackageStore::find('zz-a')['days'] === 9);
$ok('nothing is left waiting', PackageStore::unsaved('zz-a') === null);
$ok('a form without a revision still saves', PackageStore::save('zz-a', ['days' => 10]) === 'saved');
$ok('a missing package is reported', PackageStore::save('zz-none', ['days' => 1]) === 'missing');

// Trash: package.
$before = PackageStore::find('zz-b');
$events = [];
$ok('package deleted', PackageStore::delete('zz-b') && PackageStore::find('zz-b') === null && $events === ['pothik_package_deleted']);
$item = Trash::latest('package', 'zz-b');
$ok('package is in the trash', $item !== null);
$ok('package restored as it was', Trash::restore($item['id']) && PackageStore::find('zz-b') == $before);
$ok('its copy left the trash', Trash::latest('package', 'zz-b') === null);
Trash::put('package', 'zz-b', 'x', $before);
$ok('restore refuses when the package exists', !Trash::restore(Trash::latest('package', 'zz-b')['id']));
$ok('deleting twice is refused', PackageStore::delete('zz-a') && !PackageStore::delete('zz-a'));

// Trash: inquiry and receipt.
$inquiry = static function (string $phone, string $created = '', string $uuid = '') use ($wpdb, $inquiries): string {
    $uuid = $uuid !== '' ? $uuid : wp_generate_uuid4();
    $wpdb->insert($inquiries, ['uuid' => $uuid, 'created_gmt' => $created !== '' ? $created : gmdate('Y-m-d H:i:s'), 'name' => "O'Test \\ রহিম", 'phone' => $phone, 'note' => "line\nটেস্ট", 'package_id' => 'zz-b']); // phpcs:ignore

    return $uuid;
};
$read = static fn (string $uuid): ?array => $wpdb->get_row($wpdb->prepare("SELECT * FROM {$inquiries} WHERE uuid = %s", $uuid), ARRAY_A); // phpcs:ignore
$one = $inquiry('01799-123456');
$before = $read($one);
$ok('inquiry deleted into the trash', InquiryRepository::delete_by_id($one) && $read($one) === null && Trash::latest('inquiry', $one) !== null);
$ok('inquiry restored as it was', Trash::restore(Trash::latest('inquiry', $one)['id']) && $read($one) == $before);

$receipts = ReceiptStore::table_name();
$wpdb->insert($receipts, ['created_gmt' => '2026-01-02 03:04:05', 'name' => 'ZZ', 'amount' => 5000, 'channel' => 'bkash', 'trx' => 'T1', 'pay_date' => '2026-01-02', 'note' => 'n', 'demo' => 0]); // phpcs:ignore
$rid = (int) $wpdb->insert_id;
$before = ReceiptStore::find($rid);
$ok('receipt deleted into the trash', ReceiptStore::delete($rid) && ReceiptStore::find($rid) === null);
$ok('receipt restored under its number', Trash::restore(Trash::latest('receipt', (string) $rid)['id']) && ReceiptStore::find($rid) == $before);
$wpdb->delete($receipts, ['id' => $rid]); // phpcs:ignore

// One person's data.
foreach ([
    ['01799123456', '+880 1799-123456', true], ['০১৭৯৯১২৩৪৫৬', '8801799123456', true], ['008801799123456', '01799123456', true],
    ['01799123456', '01799123457', false], ['123456', '01799123456', false], ['', '', false],
] as [$a, $b, $same]) {
    $ok("same phone: {$a} / {$b}", Privacy::same_phone($a, $b) === $same);
}
$two = $inquiry('+8801799123456');
$other = $inquiry('01799000000');
InquiryRepository::delete_by_id($two);
$found = Privacy::find('০১৭৯৯-১২৩৪৫৬');
$ok('found in the list and in the trash', count($found['rows']) === 2 && count($found['trash']) === 1, wp_json_encode($found));
$ok('a short number finds nobody', Privacy::erase('1234') === 0);
$ok('erased for good', Privacy::erase('01799123456') === 2 && $read($one) === null && Trash::latest('inquiry', $two) === null && Trash::latest('inquiry', $one) === null);
$ok('other people are left alone', $read($other) !== null);

// Old inquiries. Real rows on this site are protected by the filter.
$old = $inquiry('01799000001', gmdate('Y-m-d H:i:s', time() - 400 * DAY_IN_SECONDS));
$held = $inquiry('01799000002', gmdate('Y-m-d H:i:s', time() - 400 * DAY_IN_SECONDS));
add_filter('pothik_inquiry_expires', static fn (bool $expire, array $row): bool => $row['id'] === $old, 10, 2);
$settings = is_array($saved['pothik_settings']) ? $saved['pothik_settings'] : [];
update_option('pothik_settings', ['keep_months' => 0] + $settings, false);
$ok('nothing expires unless the office asks', Privacy::expire_inquiries() === 0 && $read($old) !== null);
update_option('pothik_settings', ['keep_months' => 12] + $settings, false);
$ok('old inquiries expire', Privacy::expire_inquiries() === 1 && $read($old) === null && $read($held) !== null && $read($other) !== null);
$ok('an unknown period is not accepted', Pothik\Admin\Settings::sanitize(['keep_months' => '1'])['keep_months'] === 0);

$wpdb->insert($trash, ['kind' => 'inquiry', 'item_id' => 'zz-old', 'data' => '{}', 'deleted_gmt' => gmdate('Y-m-d H:i:s', time() - 31 * DAY_IN_SECONDS)]); // phpcs:ignore
$wpdb->insert($trash, ['kind' => 'inquiry', 'item_id' => 'zz-new', 'data' => '{}', 'deleted_gmt' => gmdate('Y-m-d H:i:s', time() - 29 * DAY_IN_SECONDS)]); // phpcs:ignore
Trash::purge_old();
$ok('the trash is emptied after 30 days', Trash::latest('inquiry', 'zz-old') === null && Trash::latest('inquiry', 'zz-new') !== null);
$ok('the daily job is planned', wp_next_scheduled(Privacy::CRON) !== false);

// Backup.
$json = (string) wp_json_encode(Backup::data());
$ok('no inquiry in the backup', !str_contains($json, '01799000000'));
$before = PackageStore::find('zz-b');
$ok('nothing is added twice', Backup::import($json, false) === ['added' => 0, 'skipped' => count(json_decode($json, true)['packages'])]);
update_option('pothik_packages', [], false);
PackageStore::restore(['id' => 'zz-keep']);
$result = Backup::import($json, false);
$back = PackageStore::find('zz-b');
$ok('packages come back', $result['added'] > 0 && $back !== null);
foreach (['title', 'phone', 'inclusions', 'prices', 'status', 'bn'] as $key) {
    $ok("backup keeps {$key}", $back[$key] == $before[$key], wp_json_encode([$back[$key], $before[$key]]));
}
$bad = $package('zz-bad', ['title' => '<script>alert(1)</script>Bad', 'days' => ['x'], 'evil' => 'x', 'bn' => ['title' => '<img src=x onerror=1>খ', 'inclusions' => [['x']]]]);
Backup::import((string) wp_json_encode(['format' => 'hejazer-kafela-backup', 'version' => 1, 'packages' => [$bad, 'x', ['id' => ['x']], []], 'settings' => ['delete_on_uninstall' => 1, 'keep_months' => 24, 'logo_id' => 77]]), true);
$row = PackageStore::find('zz-bad');
$ok('a harmful file is cleaned', $row !== null && !str_contains((string) wp_json_encode($row), '<') && !isset($row['evil']), (string) wp_json_encode($row));
$now = Pothik\Admin\Settings::get_all();
$ok('settings come in only as allowed', (int) $now['keep_months'] === 24 && empty($now['delete_on_uninstall']) === empty($settings['delete_on_uninstall']) && (int) $now['logo_id'] !== 77);
foreach (['', 'x', '[]', '{"format":"other","packages":[]}', '{"format":"hejazer-kafela-backup","version":99,"packages":[]}'] as $text) {
    $ok('not a backup: ' . $text, Backup::import($text, true) === null);
}

// Clean up.
foreach ($saved as $name => $value) {
    $value === null ? delete_option($name) : update_option($name, $value, false);
}
foreach ($old_rows as $table => $last) {
    $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE id > %d", $last)); // phpcs:ignore WordPress.DB
}
echo $fail === 0 ? "\nAll passed\n" : "\n" . (int) $fail . " failed\n";
exit($fail === 0 ? 0 : 1);
