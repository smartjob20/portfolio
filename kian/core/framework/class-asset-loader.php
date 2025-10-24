<?php
namespace Kian\Core\Framework;

if (!defined('ABSPATH')) {
    exit;
}

class AssetLoader
{
    public function __construct()
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_styles']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
    }

    public function enqueue_styles(): void
    {
        $style_handle = 'kian-main';
        $style_uri = trailingslashit(KIAN_ASSETS_URI) . 'css/main.min.css';
        wp_enqueue_style($style_handle, $style_uri, [], KIAN_VERSION);
    }

    public function enqueue_scripts(): void
    {
        $script_handle = 'kian-main';
        $script_uri = trailingslashit(KIAN_ASSETS_URI) . 'js/main.min.js';
        wp_enqueue_script($script_handle, $script_uri, [], KIAN_VERSION, true);

        wp_localize_script($script_handle, 'KianData', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('kian_nonce'),
            'is_rtl' => function_exists('is_rtl') ? is_rtl() : false,
        ]);
    }
}
