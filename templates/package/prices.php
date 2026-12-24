<?php
/**
 * Package page: share prices.
 *
 * @var array<string, mixed> $package
 *
 * @package Pothik
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are local to the function that includes this file.

declare(strict_types=1);

use Pothik\Format;
use Pothik\I18n;

if (!defined('ABSPATH')) {
    exit;
}
?>
<aside class="pk-price" id="prices" aria-label="<?php echo esc_attr(I18n::t('Share prices')); ?>" data-pk-prices="<?php echo esc_attr((string) wp_json_encode($price_map)); ?>" data-adults-word="<?php echo esc_attr(I18n::t('Adults')); ?>" data-child-word="<?php echo esc_attr(I18n::t('Children')); ?>" data-infant-word="<?php echo esc_attr(I18n::t('Infants')); ?>" data-seat-note="<?php echo esc_attr(I18n::t('Published share prices. This does not hold a seat.')); ?>" data-office-note="<?php echo esc_attr(I18n::t('Children and infants are priced at the office.')); ?>">
    <p><?php echo esc_html(I18n::t('Share prices')); ?></p>
    <table>
        <tbody>
        <?php foreach ($price_rows as $key => $meta) : ?>
            <?php
            $amount = (int) ($prices[$key] ?? 0);
            if ($amount <= 0 && $key !== 'quad') {
                continue;
            }
            $row_class = [];
            if ($key === 'quad') {
                $row_class[] = 'is-lead';
            }
            if (isset($pickable[$key])) {
                $row_class[] = 'is-pick';
            }
            $price_text = $amount > 0 ? Format::money($amount) : I18n::t('Contact the office');
            ?>
            <tr data-share="<?php echo esc_attr($key); ?>"<?php echo $row_class !== [] ? ' class="' . esc_attr(implode(' ', $row_class)) . '"' : ''; ?><?php echo isset($pickable[$key]) ? ' tabindex="0" role="button" aria-pressed="' . ($key === 'quad' ? 'true' : 'false') . '"' : ''; ?>>
                <th>
                    <?php echo esc_html(I18n::t($meta[0])); ?>
                    <small><?php echo esc_html(I18n::t($meta[1])); ?></small>
                </th>
                <td><?php echo esc_html($price_text); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php
    $quad_amount = (int) ($prices['quad'] ?? 0);
    $quad_line = $quad_amount > 0 ? Format::money($quad_amount) : I18n::t('Contact the office');
    ?>
    <p class="pk-estimate">
        <strong data-pk-estimate-line><?php echo esc_html('1 ' . I18n::t('Adults') . ' · ' . I18n::choice('share', 'quad') . ' · ' . $quad_line); ?></strong>
        <span data-pk-estimate-extra><?php echo esc_html(I18n::t('Published share prices. This does not hold a seat.')); ?></span>
    </p>
    <?php if (I18n::field($package, 'food_note') !== '') : ?>
        <p class="pk-food"><?php echo esc_html(I18n::field($package, 'food_note')); ?></p>
    <?php endif; ?>
    <a class="pk-btn" href="#inquiry"><?php echo esc_html(I18n::t('Send an inquiry')); ?></a>
</aside>
