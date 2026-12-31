<?php
/**
 * One A4 page of a package, to print, to save as PDF or to hand over in the office.
 *
 * @package Pothik
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- The variables stay in this file, which ends the request.

declare(strict_types=1);

use Pothik\Format;
use Pothik\Front\Catalog;
use Pothik\Front\PackagePage;
use Pothik\Front\Share;
use Pothik\I18n;

if (!defined('ABSPATH')) {
    exit;
}

$package = PackagePage::resolve('')['package'] ?? [];
include __DIR__ . '/package/data.php';

$picture = Share::picture($package);
$included = I18n::lines($package, 'inclusions');
$more = max(0, count($included) - 12);
$flight = implode(' · ', array_filter([
    I18n::field($package, 'airline'),
    ['direct' => I18n::t('Direct flight'), 'transit' => I18n::t('With transit')][$package['flight_type'] ?? ''] ?? '',
    I18n::field($package, 'baggage'),
]));
$depart = Catalog::depart_label($package);
$style = 'assets/css/flyer.css';
nocache_headers();
?><!DOCTYPE html>
<html lang="<?php echo esc_attr(I18n::lang() === 'bn' ? 'bn' : 'en'); ?>">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?php echo esc_html($page_title); ?></title>
    <?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- a bare print page without wp_head(). ?>
    <link rel="stylesheet" href="<?php echo esc_url(add_query_arg('ver', (string) filemtime(POTHIK_DIR . $style), POTHIK_URL . $style)); ?>">
</head>
<body>
<p class="bar"><button type="button" id="print"><?php echo esc_html(I18n::t('Print or save as PDF')); ?></button></p>
<main class="sheet">
    <header>
        <?php if ($contact['logo_url'] !== '') : ?>
            <img src="<?php echo esc_url($contact['logo_url']); ?>" alt="">
        <?php endif; ?>
        <strong><?php echo esc_html($contact['agency']); ?></strong>
        <?php if ($depart !== '') : ?>
            <span><?php echo esc_html($depart); ?></span>
        <?php endif; ?>
    </header>
    <?php if ($picture > 0) : ?>
        <?php echo wp_get_attachment_image($picture, 'large', false, ['class' => 'photo', 'alt' => '', 'loading' => 'eager']); ?>
    <?php endif; ?>
    <h1><?php echo esc_html($page_title !== '' ? $page_title : I18n::t('Untitled package')); ?></h1>
    <p class="facts"><?php echo esc_html(implode(' · ', $facts)); ?></p>
    <?php if ($flight !== '') : ?>
        <p class="facts"><?php echo esc_html($flight); ?></p>
    <?php endif; ?>
    <div class="columns">
        <section>
            <h2><?php echo esc_html(I18n::t('Hotels')); ?></h2>
            <?php foreach (['makkah' => 'Makkah', 'madinah' => 'Madinah'] as $key => $city) : ?>
                <?php $hotel_name = I18n::field($package, $key . '_hotel'); ?>
                <?php if ($hotel_name !== '') : ?>
                    <p>
                        <small><?php echo esc_html(I18n::t($city)); ?></small>
                        <b><?php echo esc_html($hotel_name); ?></b>
                        <?php echo esc_html(implode(' · ', array_filter([
                            I18n::field($package, $key . '_similar'),
                            str_repeat('★', Catalog::hotel_stars($package, $key . '_stars')),
                            (int) $package[$key . '_meters'] > 0 ? $package[$key . '_meters'] . ' m' : '',
                        ]))); ?>
                    </p>
                <?php endif; ?>
            <?php endforeach; ?>
        </section>
        <section>
            <h2><?php echo esc_html(I18n::t('Share prices')); ?></h2>
            <table>
                <?php foreach ($price_rows as $key => $meta) : ?>
                    <?php if ($price_map[$key] > 0) : ?>
                        <tr><th><?php echo esc_html(I18n::t($meta[0])); ?></th><td><?php echo esc_html(Format::money($price_map[$key])); ?></td></tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </table>
            <?php if (array_filter($price_map) === []) : ?>
                <p><?php echo esc_html(I18n::t('Contact the office')); ?></p>
            <?php endif; ?>
        </section>
    </div>
    <?php if ($included !== []) : ?>
        <section>
            <h2><?php echo esc_html(I18n::t('Included')); ?></h2>
            <ul>
                <?php foreach (array_slice($included, 0, 12) as $line) : ?>
                    <li><?php echo esc_html($line); ?></li>
                <?php endforeach; ?>
                <?php if ($more > 0) : ?>
                    <li><?php echo esc_html(sprintf(I18n::t('+%d more'), $more)); ?></li>
                <?php endif; ?>
            </ul>
        </section>
    <?php endif; ?>
    <footer>
        <b><?php echo esc_html(implode(' · ', array_unique(array_filter([$phone, $contact['whatsapp'] !== '' ? 'WhatsApp ' . $contact['whatsapp'] : ''])))); ?></b>
        <span><?php echo esc_html(implode(' · ', $agency_line)); ?></span>
        <?php if (($package['status'] ?? '') === 'published' && PackagePage::is_open()) : ?>
            <span class="link"><?php echo esc_html((string) preg_replace('#^https?://#', '', rawurldecode($page_url))); ?></span>
        <?php endif; ?>
    </footer>
</main>
<?php wp_print_inline_script_tag("document.getElementById('print').addEventListener('click', function () { window.print(); });"); ?>
</body>
</html>
