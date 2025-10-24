<?php
namespace Kian\Core\Framework;

use Kian\Core\Admin\AdminMenu;

if (!defined('ABSPATH')) {
    exit;
}

class Init
{
    private static ?Init $instance = null;

    private AssetLoader $assetLoader;
    private ModuleManager $moduleManager;
    private ThemeBuilderEngine $themeBuilderEngine;

    public static function instance(): Init
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        $this->assetLoader = new AssetLoader();
        $this->moduleManager = new ModuleManager();
        $this->themeBuilderEngine = new ThemeBuilderEngine();

        add_action('after_setup_theme', [$this, 'on_after_setup_theme']);
        add_action('init', [$this, 'on_init']);

        // Admin panel bootstrap
        if (is_admin()) {
            // Instantiate Admin Menu (registers menu + REST)
            new AdminMenu();
        }
    }

    public function on_after_setup_theme(): void
    {
        add_theme_support('title-tag');
        add_theme_support('post-thumbnails');
        add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
        add_theme_support('woocommerce');

        register_nav_menus([
            'primary' => __('Primary Menu', 'kian'),
            'mobile' => __('Mobile Menu', 'kian'),
            'footer' => __('Footer Menu', 'kian'),
        ]);
    }

    public function on_init(): void
    {
        $this->moduleManager->load_active_modules();
    }
}
