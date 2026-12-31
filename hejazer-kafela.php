<?php
/**
 * Plugin Name:       Hejazer Kafela – Umrah & Hajj Package Manager
 * Plugin URI:        https://thereadscope.com/products/hejazer-kafela/
 * Description:       Create Umrah and Hajj package landing pages, collect pilgrim inquiries with WhatsApp integration, and print payment receipts.
 * Version:           1.2.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            itsmanzur
 * Author URI:        https://thereadscope.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hejazer-kafela
 *
 * @package Pothik
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('POTHIK_VERSION', '1.2.0');
define('POTHIK_FILE', __FILE__);
define('POTHIK_DIR', plugin_dir_path(__FILE__));
define('POTHIK_URL', plugin_dir_url(__FILE__));
define('POTHIK_UI_VERSION', '1');

spl_autoload_register(static function (string $class): void {
    $prefix = 'Pothik\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = POTHIK_DIR . 'app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_readable($file)) {
        require_once $file;
    }
});

register_activation_hook(POTHIK_FILE, ['Pothik\\Plugin', 'activate']);
register_deactivation_hook(POTHIK_FILE, ['Pothik\\Plugin', 'deactivate']);

add_action('plugins_loaded', static function (): void {
    Pothik\Plugin::boot();
    do_action('pothik_loaded');
}, 10);
