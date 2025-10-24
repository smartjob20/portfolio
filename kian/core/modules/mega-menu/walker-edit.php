<?php
namespace Kian\Core\Modules\Mega_Menu;

if (!defined('ABSPATH')) { exit; }

class Walker_Nav_Menu_Edit_Kian extends \Walker_Nav_Menu_Edit {
    protected function start_el(&$output, $item, $depth = 0, $args = [], $id = 0) {
        parent::start_el($output, $item, $depth, $args, $id);
        $item_id = (int) $item->ID;
        // Append fields via string replacement as WP core outputs HTML in parent
        $field  = '<p class="description description-wide kian-field">';
        $field .= '<label>' . esc_html__('Enable Mega Menu', 'kian') . '<br/>';
        $checked = get_post_meta($item_id, '_kian_enable_mega', true) === '1' ? 'checked' : '';
        $field .= '<input type="checkbox" name="kian_enable_mega['.$item_id.']" value="1" '.$checked.' />';
        $field .= '</label></p>';

        $templates = get_posts(['post_type' => 'kian_template', 'numberposts' => -1, 'meta_key' => '_kian_template_type', 'meta_value' => 'mega', 'post_status' => 'publish']);
        $current = (int) get_post_meta($item_id, '_kian_template_id', true);
        $field .= '<p class="description description-wide kian-field">';
        $field .= '<label>' . esc_html__('Mega Menu Template', 'kian') . '<br/>';
        $field .= '<select name="kian_template_id['.$item_id.']">';
        $field .= '<option value="0">' . esc_html__('— Select —', 'kian') . '</option>';
        foreach ($templates as $tpl) {
            $sel = selected($current, $tpl->ID, false);
            $field .= '<option value="'.$tpl->ID.'" '.$sel.'>'.esc_html($tpl->post_title).'</option>';
        }
        $field .= '</select></label></p>';

        $output .= $field;
    }
}
