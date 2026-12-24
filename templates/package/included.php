<?php
/**
 * Package page: what the price includes.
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
<div class="pk-lists">
    <div id="included">
        <h2><?php echo esc_html(I18n::t('Included')); ?></h2>
        <ul>
            <?php foreach (I18n::lines($package, 'inclusions') as $item) : ?>
                <li><?php echo esc_html($item); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div>
        <h2><?php echo esc_html(I18n::t('Not included')); ?></h2>
        <ul>
            <?php foreach (I18n::lines($package, 'exclusions') as $item) : ?>
                <li><?php echo esc_html($item); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
