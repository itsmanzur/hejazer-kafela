<?php
/**
 * Package page: structured data for search engines.
 *
 * @var array<string, mixed> $package
 *
 * @package Pothik
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are local to the function that includes this file.

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}
?>
<?php if ($schema !== []) : ?>
    <?php wp_print_inline_script_tag((string) wp_json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP), ['type' => 'application/ld+json']); ?>
<?php endif; ?>
