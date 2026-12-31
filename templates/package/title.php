<?php
/**
 * Package page: name, facts and seat line.
 *
 * @var array<string, mixed> $package
 *
 * @package Pothik
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are local to the function that includes this file.

declare(strict_types=1);

use Pothik\I18n;

if (!defined('ABSPATH')) {
    exit;
}
?>
<?php if ($many && $catalog_url !== '') : ?>
    <p class="pk-back"><a href="<?php echo esc_url($catalog_url); ?>"><?php echo esc_html(I18n::t('All packages')); ?></a></p>
<?php endif; ?>
<?php if (\Pothik\Front\Catalog::is_past($package)) : ?>
    <p class="pk-past"><?php echo esc_html(I18n::t('This group has departed. Ask the office about the next date.')); ?></p>
<?php endif; ?>
<p class="pk-eyebrow"><?php echo esc_html(I18n::field($package, 'kicker')); ?></p>
<h1><?php echo esc_html($page_title !== '' ? $page_title : I18n::t('Untitled package')); ?></h1>
<ul class="pk-facts">
    <?php foreach ($facts as $fact) : ?>
        <?php if ($fact !== '') : ?>
            <li><?php echo esc_html($fact); ?></li>
        <?php endif; ?>
    <?php endforeach; ?>
</ul>
<?php
$seat_filtered = apply_filters('pothik_seat_line', isset($seat_line) && is_string($seat_line) ? $seat_line : '', $package);
$seat_line = is_string($seat_filtered) ? $seat_filtered : '';
?>
<?php if ($seat_line !== '') : ?>
    <p class="pk-seats"><?php echo esc_html($seat_line); ?></p>
<?php endif; ?>
