<?php
/**
 * Package page: payment rules and the agency line.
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
<?php if (I18n::field($package, 'cancel') !== '') : ?>
    <footer class="pk-cancel">
        <h2><?php echo esc_html(I18n::t('Payment and cancellation')); ?></h2>
        <p><?php echo esc_html(I18n::field($package, 'cancel')); ?></p>
    </footer>
<?php endif; ?>

<?php if ($agency_line !== []) : ?>
    <p class="pk-agency">
        <b><?php echo esc_html($contact['agency'] !== '' ? $contact['agency'] : 'Hejazer Kafela'); ?></b>
        · <?php echo esc_html(implode(' · ', $agency_line)); ?>
    </p>
<?php endif; ?>
