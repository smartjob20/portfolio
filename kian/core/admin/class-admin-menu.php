<?php
namespace Kian\Core\Admin;

if (!defined('ABSPATH')) {
    exit;
}

class AdminMenu
{
    private string $page_hook = '';

    public function __construct()
    {
        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('rest_api_init', [$this, 'register_rest_routes']);
    }

    public function register_menu(): void
    {
        $this->page_hook = add_menu_page(
            __('Kian Theme', 'kian'),
            __('قالب Kian', 'kian'),
            'manage_options',
            'kian-theme',
            [$this, 'render_app_root'],
            'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="currentColor" d="M12 2l9 4v6c0 5-4 9-9 10C7 21 3 17 3 12V6l9-4zm0 2.2L5 6.8V12c0 4 3 7.3 7 7.93 4-.63 7-3.93 7-7.93V6.8l-7-2.6z"/></svg>'),
            58
        );
    }

    public function render_app_root(): void
    {
        echo '<div class="wrap"><div id="kian-admin-app"></div></div>';
    }

    public function enqueue_assets(string $hook_suffix): void
    {
        if ($hook_suffix !== $this->page_hook) {
            return;
        }
        $build_dir = trailingslashit(get_template_directory()) . 'core/admin/panel-react/build/';
        $build_uri = trailingslashit(get_template_directory_uri()) . 'core/admin/panel-react/build/';

        // Expecting typical CRA/Vite build artifacts: manifest or asset files
        $css_file = $build_dir . 'assets/index.css';
        $js_file = $build_dir . 'assets/index.js';

        if (file_exists($css_file)) {
            wp_enqueue_style('kian-admin', $build_uri . 'assets/index.css', [], filemtime($css_file));
        }

        if (file_exists($js_file)) {
            wp_enqueue_script('kian-admin', $build_uri . 'assets/index.js', ['wp-element', 'wp-api-fetch'], filemtime($js_file), true);
        }

        wp_localize_script('kian-admin', 'KianAdmin', [
            'root' => esc_url_raw(rest_url('kian/v1/')),
            'nonce' => wp_create_nonce('wp_rest'),
            'is_rtl' => function_exists('is_rtl') ? is_rtl() : false,
        ]);
    }

    public function register_rest_routes(): void
    {
        register_rest_route('kian/v1', '/settings', [
            [
                'methods' => 'GET',
                'permission_callback' => [$this, 'can_manage'],
                'callback' => function () {
                    return rest_ensure_response([
                        'settings' => get_option('kian_settings', []),
                        'modules' => get_option('kian_modules', []),
                    ]);
                },
            ],
            [
                'methods' => 'POST',
                'permission_callback' => [$this, 'can_manage'],
                'callback' => function (\WP_REST_Request $request) {
                    $nonce = $request->get_header('X-WP-Nonce');
                    if (!wp_verify_nonce($nonce, 'wp_rest')) {
                        return new \WP_Error('kian_nonce_invalid', __('Invalid nonce', 'kian'), ['status' => 403]);
                    }
                    $data = $request->get_json_params();
                    $settings = isset($data['settings']) && is_array($data['settings']) ? $data['settings'] : [];
                    $modules = isset($data['modules']) && is_array($data['modules']) ? $data['modules'] : [];

                    if (!empty($settings)) {
                        update_option('kian_settings', $settings);
                    }
                    if (!empty($modules)) {
                        // Normalize booleans
                        $modules = array_map(static fn($v) => (bool) $v, $modules);
                        update_option('kian_modules', $modules);
                    }
                    return rest_ensure_response(['success' => true]);
                },
            ],
        ]);
    }

    public function can_manage(): bool
    {
        return current_user_can('manage_options');
    }
}
