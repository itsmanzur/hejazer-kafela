<?php
/**
 * Package page: day by day.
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
<div id="days">
    <h2><?php echo esc_html(I18n::t('Day by day')); ?></h2>
    <ol class="pk-days">
        <?php foreach (I18n::lines($package, 'itinerary') as $day) : ?>
            <li><?php echo esc_html($day); ?></li>
        <?php endforeach; ?>
    </ol>
</div>
