<?php
/**
 * Package page: own address, sharing tags, pictures, flight, questions, packages whose month is over.
 * Writes rows and removes them. Use a local site only.
 * Run: wp eval-file tests/package-page-wp-test.php --user=1
 */

use Pothik\Backup;
use Pothik\Front\Catalog;
use Pothik\Front\PackagePage;
use Pothik\Front\Share;
use Pothik\PackageStore;

if (!defined('ABSPATH')) {
    exit;
}

error_reporting(E_ALL);
$fail = 0;
$ok = static function (string $name, bool $cond, string $more = '') use (&$fail): void {
    echo ($cond ? 'ok   ' : 'FAIL ') . $name . ($cond ? '' : ' ' . $more) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
    if (!$cond) {
        $fail++;
    }
};
$options = ['pothik_packages', 'pothik_settings', 'pothik_page_id', 'pothik_old_page_ids', 'permalink_structure', 'show_on_front', 'page_on_front'];
$saved = [];
foreach ($options as $name) {
    $saved[$name] = get_option($name, null);
}
$user = get_current_user_id();
$made = [];
$page = static function (string $slug, int $parent = 0) use (&$made): int {
    return $made[] = (int) wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $slug, 'post_name' => $slug, 'post_parent' => $parent, 'post_content' => '[hejazer_kafela_package]']);
};
$main = $page('zz-packages');
update_option('pothik_page_id', $main, false);
update_option('show_on_front', 'posts');
$GLOBALS['wp_rewrite']->set_permalink_structure('/%postname%/');

$row = static fn (string $id, string $title, array $more = []): array => $more + ['id' => $id, 'title' => $title, 'status' => 'draft', 'prices' => ['quad' => 150000, 'triple' => 170000], 'days' => 14, 'makkah_hotel' => 'Hotel A', 'makkah_meters' => 180];
update_option('pothik_packages', [$row('zza', 'Ramadan Umrah 2027'), $row('zzb', 'Ramadan Umrah 2027'), $row('zzc', 'রমজান উমরা'), $row('zzd', 'Draft one')], false);
PackageStore::restore(['id' => 'zza']); // Clears the list kept in memory.
$base = trailingslashit((string) get_permalink($main));

// Address.
$ok('without a name the id is the address', PackagePage::url('zza') === $base . 'zza/', PackagePage::url('zza'));
foreach (['zza', 'zzb', 'zzc'] as $id) {
    PackageStore::toggle_status($id);
}
$ok('publishing makes the address from the English name', PackagePage::url('zza') === $base . 'ramadan-umrah-2027/', PackagePage::url('zza'));
$ok('two packages do not share an address', PackagePage::url('zzb') === $base . 'ramadan-umrah-2027-2/', PackagePage::url('zzb'));
$ok('a Bangla name keeps the id', PackagePage::url('zzc') === $base . 'zzc/', PackagePage::url('zzc'));
PackageStore::save('zza', ['title' => 'New name', 'slug' => '']);
$ok('a new name does not move the package', PackageStore::find('zza')['slug'] === 'ramadan-umrah-2027');
PackageStore::save('zza', ['slug' => 'early-bird']);
$ok('a typed address is used', PackagePage::url('zza') === $base . 'early-bird/');
$ok('the old address and the id still find it', PackageStore::by_slug('ramadan-umrah-2027')['id'] === 'zza' && PackageStore::by_slug('zza')['id'] === 'zza');
$page('busy', $main);
PackageStore::save('zzb', ['slug' => 'busy']);
$ok('a real page keeps its address', PackageStore::find('zzb')['slug'] === 'busy-2');
$copy = PackageStore::duplicate('zza');
$ok('a copy has no address yet', $copy['slug'] === '' && $copy['old_slugs'] === []);

$wp = $GLOBALS['wp'];
$go = static function (string $path) use ($wp): array {
    $wp->request = $path;

    return PackagePage::route(['pagename' => $path]);
};
$opened = ['page_id' => $main];
$ok('other addresses are left alone', $go('zz-packages') !== $opened && $go('zz-packages/none') !== $opened && $go('elsewhere/early-bird') !== $opened && $go('zz-packages/early-bird/x') !== $opened && $go('zz-packages/busy') !== $opened);
wp_set_current_user(0);
$ok('a visitor cannot open a draft', $go('zz-packages/zzd') !== $opened);
$ok('a visitor opens a package', $go('zz-packages/early-bird') === $opened && PackagePage::resolve('')['package']['id'] === 'zza');
$ok('WordPress does not redirect it away', PackagePage::keep_address('x') === false);
wp_set_current_user($user);

// Sharing.
$zza = PackageStore::find('zza');
$values = Share::values($zza);
$ok('the description has days, hotel and lowest price', str_contains($values['description'], '14') && str_contains($values['description'], 'Hotel A (180 m)') && str_contains($values['description'], Pothik\Format::money(150000)), $values['description']);
ob_start();
Share::tags(['title' => '"><script>x', 'status' => 'published'] + $zza);
$tags = (string) ob_get_clean();
$ok('sharing tags are escaped and carry the address', !str_contains($tags, '<script') && str_contains($tags, 'og:url" content="' . $base . 'early-bird/"'), $tags);
ob_start();
Share::tags(['status' => 'draft'] + $zza);
$ok('a draft has no sharing tags', ob_get_clean() === '');

// Pictures.
$photo = $made[] = (int) wp_insert_attachment(['post_mime_type' => 'image/png', 'post_title' => 'zz', 'post_status' => 'inherit'], 'zz.png');
$zza['makkah_photos'] = [$photo, 99999999, $main];
$ok('only pictures that exist are shown', PackagePage::photos($zza, 'makkah_photos') === [$photo] && Share::picture($zza) === $photo);
PackageStore::save('zza', ['cover_id' => $photo, 'makkah_photos' => [$photo]]);
$file = Backup::data();
$ok('pictures are not in the backup', !str_contains((string) wp_json_encode($file), 'makkah_photos'));

// Fields.
$clean = static function (array $raw): array {
    PackageStore::import([['id' => 'zzform'] + $raw]);
    $row = PackageStore::find('zzform');
    PackageStore::delete('zzform');

    return $row;
};
$got = $clean(['type' => 'hajj', 'flight_type' => 'x', 'airline' => '<b>Saudia</b>', 'makkah_map' => 'javascript:alert(1)', 'madinah_map' => 'https://maps.app.goo.gl/abc', 'cover_id' => 5, 'slug' => 'Early Bird!', 'faq' => "Q <i>1</i>\nA 1\nmore\n\nonly a question\n\nQ2\nA2"]);
$ok('fields are cleaned', $got['type'] === 'hajj' && $got['flight_type'] === '' && $got['airline'] === 'Saudia' && $got['makkah_map'] === '' && $got['madinah_map'] !== '' && $got['cover_id'] === 0, (string) wp_json_encode($got));
$ok('an imported address does not take a used one', $got['slug'] === 'early-bird-2', $got['slug']);
$ok('questions are read in pairs', Catalog::questions($got) === [['question' => 'Q 1', 'answer' => "A 1\nmore"], ['question' => 'Q2', 'answer' => 'A2']], (string) wp_json_encode(Catalog::questions($got)));

// Month over.
$now = new DateTimeImmutable('first day of this month', Pothik\Country::timezone());
$last = ['id' => 'l', 'departure' => $now->modify('-1 month')->format('Y-m')];
$this_month = ['id' => 't', 'departure' => $now->format('Y-m')];
$ok('last month is over, this month and no month are not', Catalog::is_past($last) && !Catalog::is_past($this_month) && !Catalog::is_past(['departure' => '']));
$settings = is_array($saved['pothik_settings']) ? $saved['pothik_settings'] : [];
update_option('pothik_settings', ['hide_past' => 0] + $settings, false);
$ok('they go last', array_column(Catalog::by_date([$last, $this_month]), 'id') === ['t', 'l']);
update_option('pothik_settings', ['hide_past' => 1] + $settings, false);
$ok('or away', array_column(Catalog::by_date([$last, $this_month]), 'id') === ['t']);

// Without own addresses.
update_option('show_on_front', 'page');
update_option('page_on_front', $main);
$ok('the front page keeps the older link', str_contains(PackagePage::url('zza'), '?package=zza'), PackagePage::url('zza'));
update_option('show_on_front', 'posts');
$GLOBALS['wp_rewrite']->set_permalink_structure('');
$ok('plain permalinks keep the older link', str_contains(PackagePage::url('zza'), 'package=zza'), PackagePage::url('zza'));

// Clean up.
foreach ($made as $id) {
    wp_delete_post($id, true);
}
foreach ($saved as $name => $value) {
    $value === null ? delete_option($name) : update_option($name, $value);
}
$GLOBALS['wp_rewrite']->init();
Pothik\Trash::purge((int) (Pothik\Trash::latest('package', 'zzform')['id'] ?? 0));
echo $fail === 0 ? "\nAll passed\n" : "\n" . (int) $fail . " failed\n";
exit($fail === 0 ? 0 : 1);
