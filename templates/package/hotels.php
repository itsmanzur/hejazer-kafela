<?php
/**
 * Package page: hotels in Makkah and Madinah.
 *
 * @var array<string, mixed> $package
 *
 * @package Pothik
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are local to the function that includes this file.

declare(strict_types=1);

use Pothik\Front\Catalog;
use Pothik\I18n;

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="pk-hotels">
    <?php
    $hotels = [
        ['Makkah', 'makkah_hotel', 'makkah_similar', 'makkah_stars', 'makkah_meters', 'the Haram'],
        ['Madinah', 'madinah_hotel', 'madinah_similar', 'madinah_stars', 'madinah_meters', 'the Prophet\'s Mosque'],
    ];
    foreach ($hotels as $hotel) :
        $hotel_name = I18n::field($package, $hotel[1]);
        if (trim($hotel_name) === '') {
            continue;
        }
        $meters = (int) ($package[$hotel[4]] ?? 0);
        // The editor saves the rating as a number; older packages have a text such as "5 star".
        $stars = I18n::field($package, $hotel[3]);
        if ($stars === '' || is_numeric($stars)) {
            $stars = str_repeat('★', Catalog::hotel_stars($package, $hotel[3]));
        }
        $hotel_line = implode(' · ', array_filter([I18n::field($package, $hotel[2]), $stars]));
        ?>
        <section>
            <p><?php echo esc_html(I18n::t($hotel[0])); ?></p>
            <h2><?php echo esc_html($hotel_name); ?></h2>
            <?php if ($hotel_line !== '') : ?>
                <span><?php echo esc_html($hotel_line); ?></span>
            <?php endif; ?>
            <?php if ($meters > 0) : ?>
                <strong><?php echo esc_html((string) $meters); ?> m</strong>
                <em><?php echo esc_html(sprintf(I18n::t('Walking from %s'), I18n::t($hotel[5]))); ?></em>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
