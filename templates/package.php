<?php
/**
 * Package page markup.
 *
 * @var array<string, mixed> $package
 * @var string $result
 * @var string $seat_line
 * @var bool $is_preview
 * @var bool $embedded
 *
 * @package Pothik
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

declare(strict_types=1);

use Pothik\I18n;

if (!defined('ABSPATH')) {
    exit;
}

include __DIR__ . '/package/data.php';
?>
<?php if (!empty($is_preview)) : ?>
    <div style="background:#fff3cd;color:#856404;padding:12px 20px;text-align:center;font-weight:600;border-bottom:1px solid #ffeeba;">
        <?php echo esc_html(I18n::t('Draft Preview — Not published to the public.')); ?>
    </div>
<?php endif; ?>
<article class="pk<?php echo empty($embedded) ? '' : ' is-embed'; ?>">
    <?php if (empty($embedded)) : ?>
    <header class="pk-bar" id="top">
        <a class="pk-brand" href="<?php echo esc_url($many ? $catalog_url : '#top'); ?>">
            <?php if ($contact['logo_url'] !== '') : ?>
                <img src="<?php echo esc_url($contact['logo_url']); ?>" alt="<?php echo esc_attr($contact['agency']); ?>">
                <small><?php echo esc_html($contact['agency']); ?></small>
            <?php else : ?>
                <span><?php echo esc_html($contact['agency'] !== '' ? $contact['agency'] : 'Hejazer Kafela'); ?></span>
            <?php endif; ?>
        </a>
        <div class="pk-bar-actions">
            <?php
            I18n::print_toggle();
            ?>
            <?php if ($share_href !== '') : ?>
                <a href="<?php echo esc_url($share_href); ?>" target="_blank" rel="noopener"><?php echo esc_html(I18n::t('Send this page')); ?></a>
            <?php endif; ?>
            <?php if ($phone_href !== '') : ?>
                <a href="<?php echo esc_url($phone_href); ?>"><?php echo esc_html($phone); ?></a>
            <?php endif; ?>
            <?php if ($wa_href !== '') : ?>
                <a class="pk-bar-wa" href="<?php echo esc_url($wa_href); ?>" target="_blank" rel="noopener"><?php echo esc_html(I18n::t('WhatsApp')); ?></a>
            <?php endif; ?>
        </div>
    </header>
    <?php endif; ?>

    <div class="pk-wrap">
        <?php include __DIR__ . '/package/cover.php'; ?>
        <header class="pk-hero">
            <div class="pk-hero-copy">
                <?php include __DIR__ . '/package/title.php'; ?>
                <?php include __DIR__ . '/package/hotels.php'; ?>
                <?php include __DIR__ . '/package/flight.php'; ?>
            </div>

            <?php include __DIR__ . '/package/prices.php'; ?>
        </header>

        <nav class="pk-page-nav" aria-label="<?php echo esc_attr(I18n::t('Sections')); ?>">
            <a href="#prices"><?php echo esc_html(I18n::t('Share prices')); ?></a>
            <a href="#days"><?php echo esc_html(I18n::t('Day by day')); ?></a>
            <a href="#included"><?php echo esc_html(I18n::t('Included')); ?></a>
            <?php if (\Pothik\Front\Catalog::questions($package) !== []) : ?>
                <a href="#questions"><?php echo esc_html(I18n::t('Questions and answers')); ?></a>
            <?php endif; ?>
            <a href="#inquiry"><?php echo esc_html(I18n::t('Inquiry')); ?></a>
        </nav>

        <section class="pk-split">
            <?php include __DIR__ . '/package/days.php'; ?>
            <?php include __DIR__ . '/package/included.php'; ?>
        </section>

        <?php include __DIR__ . '/package/faq.php'; ?>

        <?php include __DIR__ . '/package/inquiry.php'; ?>

        <?php include __DIR__ . '/package/terms.php'; ?>
    </div>
    <?php include __DIR__ . '/package/schema.php'; ?>
</article>
