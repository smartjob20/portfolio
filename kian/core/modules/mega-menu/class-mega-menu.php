<?php
namespace Kian\Core\Modules\Mega_Menu;

if (!defined('ABSPATH')) {
    exit;
}

class Mega_Menu
{
    public function __construct()
    {
        // Add custom fields to nav menu items
        add_filter('wp_edit_nav_menu_walker', [$this, 'override_walker'], 10, 2);
        add_action('wp_update_nav_menu_item', [$this, 'save_menu_item_fields'], 10, 3);
        add_filter('wp_setup_nav_menu_item', [$this, 'setup_item']);

        // Front-end assets
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);

        // Render support via walker
        add_filter('wp_nav_menu_args', [$this, 'use_walker']);
    }

    public function override_walker($walker, $menu_id)
    {
        require_once __DIR__ . '/walker-edit.php';
        return 'Kian\\Core\\Modules\\Mega_Menu\\Walker_Nav_Menu_Edit_Kian';
    }

    public function setup_item($item)
    {
        $item->kian_enable_mega = get_post_meta($item->ID, '_kian_enable_mega', true);
        $item->kian_template_id = get_post_meta($item->ID, '_kian_template_id', true);
        return $item;
    }

    public function save_menu_item_fields($menu_id, $menu_item_db_id, $args)
    {
        $enable = isset($_POST['kian_enable_mega'][$menu_item_db_id]) ? '1' : '0';
        update_post_meta($menu_item_db_id, '_kian_enable_mega', $enable);
        $tpl = isset($_POST['kian_template_id'][$menu_item_db_id]) ? (int) $_POST['kian_template_id'][$menu_item_db_id] : 0;
        update_post_meta($menu_item_db_id, '_kian_template_id', $tpl);
    }

    public function use_walker(array $args): array
    {
        require_once __DIR__ . '/walker-front.php';
        $args['walker'] = new Walker_Nav_Menu_Kian();
        $args['container'] = false;
        $args['menu_class'] = isset($args['menu_class']) ? $args['menu_class'] . ' kian-menu' : 'kian-menu';
        return $args;
    }

    public function enqueue_assets(): void
    {
        $css = '.kian-menu{position:relative}.kian-mega{position:absolute;left:0;right:0;display:none;background:#fff;box-shadow:0 10px 30px rgba(0,0,0,.08);padding:20px;z-index:1000}.kian-menu > li:hover > .kian-mega{display:block}';
        wp_register_style('kian-mega-menu', false, [], null);
        wp_enqueue_style('kian-mega-menu');
        wp_add_inline_style('kian-mega-menu', $css);

        $js = "document.addEventListener('DOMContentLoaded',function(){var items=document.querySelectorAll('.kian-menu > li');items.forEach(function(li){li.addEventListener('mouseenter',function(){var m=li.querySelector('.kian-mega');if(m){m.style.display='block';}});li.addEventListener('mouseleave',function(){var m=li.querySelector('.kian-mega');if(m){m.style.display='none';}});});});";
        wp_add_inline_script('kian-main', $js, 'after');
    }
}
