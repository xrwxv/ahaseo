<?php
/**
 * Plugin Name: AHASEO
 * Plugin URI: https://github.com/benx32/ahaseo
 * Description: All-in-One SEO Plugin untuk WordPress. Ultra-lightweight alternative to RankMath & Yoast.
 * Version: 1.0.0
 * Author: AHA Digital
 * Author URI: https://ahadigital.id
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ahaseo
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) exit;

define('AHASEO_VERSION', '1.0.0');
define('AHASEO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AHASEO_PLUGIN_URL', plugin_dir_url(__FILE__));

// Autoloader
spl_autoload_register(function ($class) {
    $prefix = 'AHA_SEO_';
    if (strpos($class, $prefix) !== 0) return;

    $file = AHASEO_PLUGIN_DIR . 'includes/' . str_replace('_', '-', strtolower(substr($class, strlen($prefix)))) . '.php';
    if (file_exists($file)) require_once $file;
});

// Core activation
register_activation_hook(__FILE__, ['AHA_SEO_Activator', 'activate']);
register_deactivation_hook(__FILE__, ['AHA_SEO_Deactivator', 'deactivate']);

// Initialize
add_action('plugins_loaded', function() {
    AHA_SEO_Core::init();
    AHA_SEO_Admin::init();
    AHA_SEO_Metabox::init();
    AHA_SEO_Schema::init();
    AHA_SEO_Redirect::init();
    AHA_SEO_Sitemap::init();
    AHA_SEO_Analytics::init();
    AHA_SEO_Link_Builder::init();
    AHA_SEO_Local_SEO::init();
    AHA_SEO_GSC::init();
});
