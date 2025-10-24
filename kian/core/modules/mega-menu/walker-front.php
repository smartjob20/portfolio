<?php
namespace Kian\Core\Modules\Mega_Menu;

if (!defined('ABSPATH')) { exit; }

class Walker_Nav_Menu_Kian extends \Walker_Nav_Menu {
    public function start_el(&$output, $item, $depth = 0, $args = [], $id = 0) {
        $classes = empty($item->classes) ? [] : (array) $item->classes;
        $classes[] = 'menu-item-' . $item->ID;
        $class_names = join(' ', array_map('sanitize_html_class', $classes));

        $atts = ' class="' . esc_attr($class_names) . '"';
        $atts .= '><a href="' . esc_url($item->url) . '">'.esc_html($item->title).'</a';

        $output .= '<li' . $atts . '>';

        $enableMega = get_post_meta($item->ID, '_kian_enable_mega', true) === '1';
        $tpl = (int) get_post_meta($item->ID, '_kian_template_id', true);
        if ($enableMega && $tpl) {
            $content = get_post_field('post_content', $tpl);
            $content = apply_filters('the_content', $content);
            $output .= '<div class="kian-mega">' . $content . '</div>';
        }
    }

    public function end_el(&$output, $item, $depth = 0, $args = []) {
        $output .= '</li>';
    }
}
