<?php
/**
 * Page content only, without the theme's header and footer.
 *
 * @package Pothik
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

// Rendered before the head, so styles of the blocks on the page are printed in it.
the_post();
// Classic themes get an extra wrapper inside each group, and their own widths on it. The designs bring their widths.
remove_filter('render_block_core/group', 'wp_restore_group_inner_container', 10);
if (!wp_theme_has_theme_json()) {
    // Without this, WordPress leaves out the gaps between blocks on a classic theme.
    add_theme_support('appearance-tools');
    wp_clean_theme_json_cache();
}
$pothik_content = apply_filters('the_content', get_the_content()); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
// Themes that color every plain button leave alone those that say they have their own colors.
$pothik_tags = new WP_HTML_Tag_Processor($pothik_content);
while ($pothik_tags->next_tag('button')) {
    $pothik_tags->add_class('has-background');
    $pothik_tags->add_class('has-text-color');
}
$pothik_content = $pothik_tags->get_updated_html();
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class('hk-canvas'); ?>>
<?php wp_body_open(); ?>
<main class="hk-canvas-main is-layout-constrained">
<?php echo $pothik_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Post content after the_content, as the_content() prints it. ?>
</main>
<?php wp_footer(); ?>
</body>
</html>
