<?php
namespace Kian\Core\Modules\White_Label;

if (!defined('ABSPATH')) { exit; }

class White_Label
{
    public function __construct()
    {
        add_filter('admin_bar_menu', [$this, 'rename_admin_bar'], 999);
        add_filter('login_headerurl', [$this, 'login_logo_url']);
        add_filter('login_headertext', [$this, 'login_logo_title']);
        add_action('login_enqueue_scripts', [$this, 'login_logo_style']);
        add_action('admin_menu', [$this, 'maybe_hide_kian_menu'], 999);
        add_filter('wp_title', [$this, 'filter_theme_name'], 99);
    }

    protected function settings(): array
    {
        $settings = function_exists('kian_get_option') ? kian_get_option('white_label', []) : [];
        if (!is_array($settings)) { $settings = []; }
        return $settings;
    }

    public function rename_admin_bar($wp_admin_bar): void
    {
        $s = $this->settings();
        if (!empty($s['admin_bar_title'])) {
            $node = $wp_admin_bar->get_node('site-name');
            if ($node) {
                $node->title = esc_html($s['admin_bar_title']);
                $wp_admin_bar->add_node($node);
            }
        }
    }

    public function login_logo_url(): string
    {
        $s = $this->settings();
        return !empty($s['login_url']) ? esc_url($s['login_url']) : home_url('/');
    }

    public function login_logo_title(): string
    {
        $s = $this->settings();
        return !empty($s['login_title']) ? esc_html($s['login_title']) : get_bloginfo('name');
    }

    public function login_logo_style(): void
    {
        $s = $this->settings();
        if (!empty($s['login_logo'])) {
            echo '<style>.login h1 a{background-image:url(' . esc_url($s['login_logo']) . ')!important;background-size:contain!important;width:100%!important}</style>';
        }
    }

    public function maybe_hide_kian_menu(): void
    {
        $s = $this->settings();
        $roles_to_hide = isset($s['hide_menu_for_roles']) && is_array($s['hide_menu_for_roles']) ? $s['hide_menu_for_roles'] : [];
        if (is_array($roles_to_hide) && !empty($roles_to_hide)) {
            $user = wp_get_current_user();
            if ($user && array_intersect($roles_to_hide, (array) $user->roles)) {
                remove_menu_page('kian-theme');
            }
        }
    }

    public function filter_theme_name($title): string
    {
        $s = $this->settings();
        if (!empty($s['theme_name'])) {
            $title = str_replace('Kian', esc_html($s['theme_name']), (string) $title);
        }
        return (string) $title;
    }
}
