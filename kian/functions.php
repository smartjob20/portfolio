<?php
/**
 * Kian Theme bootstrap
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// -----------------------------------------------------------------------------
// Constants
// -----------------------------------------------------------------------------
if (!defined('KIAN_VERSION')) {
    define('KIAN_VERSION', '1.0.0');
}
if (!defined('KIAN_THEME_DIR')) {
    define('KIAN_THEME_DIR', get_template_directory());
}
if (!defined('KIAN_THEME_URI')) {
    define('KIAN_THEME_URI', get_template_directory_uri());
}
if (!defined('KIAN_CORE_DIR')) {
    define('KIAN_CORE_DIR', KIAN_THEME_DIR . '/core');
}
if (!defined('KIAN_ASSETS_URI')) {
    define('KIAN_ASSETS_URI', KIAN_THEME_URI . '/assets');
}

// -----------------------------------------------------------------------------
// PHP version guard
// -----------------------------------------------------------------------------
if (version_compare(PHP_VERSION, '7.4', '<')) {
    add_action('admin_notices', static function () {
        echo '<div class="notice notice-error"><p>' . esc_html__('Kian requires PHP 7.4 or higher.', 'kian') . '</p></div>';
    });
    return;
}

// -----------------------------------------------------------------------------
// Composer autoload (vendor) - optional if installed
// -----------------------------------------------------------------------------
$composerAutoload = KIAN_THEME_DIR . '/vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
}

// -----------------------------------------------------------------------------
// Core helpers
// -----------------------------------------------------------------------------
require_once KIAN_CORE_DIR . '/helpers.php';

// -----------------------------------------------------------------------------
// Bootstrap core framework
// -----------------------------------------------------------------------------
try {
    \Kian\Core\Framework\Init::instance();
} catch (\Throwable $e) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('[Kian] Bootstrap error: ' . $e->getMessage());
    }
}
