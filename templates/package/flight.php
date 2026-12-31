<?php
/**
 * Package page: airline, kind of flight and baggage.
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

$flight = array_filter([
    'Airline' => I18n::field($package, 'airline'),
    'Flight' => ['direct' => I18n::t('Direct flight'), 'transit' => I18n::t('With transit')][$package['flight_type'] ?? ''] ?? '',
    'Baggage' => I18n::field($package, 'baggage'),
]);
?>
<?php if ($flight !== []) : ?>
    <dl class="pk-flight">
        <?php foreach ($flight as $flight_label => $flight_text) : ?>
            <div>
                <dt><?php echo esc_html(I18n::t($flight_label)); ?></dt>
                <dd><?php echo esc_html($flight_text); ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
<?php endif; ?>
