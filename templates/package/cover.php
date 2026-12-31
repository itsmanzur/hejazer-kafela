<?php
/**
 * Package page: the picture on top.
 *
 * @var array<string, mixed> $package
 *
 * @package Pothik
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are local to the function that includes this file.

declare(strict_types=1);

use Pothik\Front\PackagePage;

if (!defined('ABSPATH')) {
    exit;
}

$cover = PackagePage::photos($package, 'cover_id');
?>
<?php if ($cover !== []) : ?>
    <figure class="pk-cover"><?php echo wp_get_attachment_image($cover[0], 'full', false, ['loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 1120px) 100vw, 1120px']); ?></figure>
<?php endif; ?>
