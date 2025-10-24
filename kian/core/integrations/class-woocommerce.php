<?php
namespace Kian\Core\Integrations;

if (!defined('ABSPATH')) { exit; }

class WooCommerce
{
    public function __construct()
    {
        if (!class_exists('WooCommerce')) { return; }

        // Enqueue styles conditionally
        add_action('wp_enqueue_scripts', [$this, 'enqueue_wc_assets']);

        // Wrap shop templates
        add_action('after_setup_theme', [$this, 'override_templates']);

        // AJAX add to cart
        add_action('wp_ajax_kian_add_to_cart', [$this, 'ajax_add_to_cart']);
        add_action('wp_ajax_nopriv_kian_add_to_cart', [$this, 'ajax_add_to_cart']);

        // AJAX search
        add_action('wp_ajax_kian_search_products', [$this, 'ajax_search_products']);
        add_action('wp_ajax_nopriv_kian_search_products', [$this, 'ajax_search_products']);
    }

    public function enqueue_wc_assets(): void
    {
        if (!function_exists('is_woocommerce')) { return; }
        if (!is_woocommerce() && !is_cart() && !is_checkout() && !is_product_category()) { return; }
        $css = '.kian-wc{direction:' . (is_rtl() ? 'rtl' : 'ltr') . ';}.kian-wc .price{font-weight:700}';
        wp_register_style('kian-woocommerce', false, [], null);
        wp_enqueue_style('kian-woocommerce');
        wp_add_inline_style('kian-woocommerce', $css);

        $js = "(function(){document.addEventListener('click',function(e){var t=e.target.closest('[data-kian-add-to-cart]');if(!t)return;e.preventDefault();var id=t.getAttribute('data-product-id');var q=t.getAttribute('data-qty')||1;var fd=new FormData();fd.append('action','kian_add_to_cart');fd.append('product_id',id);fd.append('quantity',q);fetch(KianData.ajax_url,{method:'POST',credentials:'same-origin',body:fd}).then(r=>r.json()).then(function(res){document.dispatchEvent(new CustomEvent('kian:cart:updated',{detail:res}));});});})();";
        wp_add_inline_script('kian-main', $js, 'after');
    }

    public function override_templates(): void
    {
        // Remove some default actions to prepare our wrappers
        remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
        remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);

        add_action('woocommerce_before_main_content', function () {
            echo '<div class="kian-wc container">';
        }, 10);

        add_action('woocommerce_after_main_content', function () {
            echo '</div>';
        }, 10);
    }

    public function ajax_add_to_cart(): void
    {
        if (!class_exists('WC_Cart')) {
            wp_send_json_error(['message' => __('WooCommerce not available', 'kian')]);
        }
        $product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
        $quantity = isset($_POST['quantity']) ? (int) $_POST['quantity'] : 1;
        $added = WC()->cart->add_to_cart($product_id, $quantity);
        if ($added) {
            wc_clear_notices();
            ob_start();
            woocommerce_mini_cart();
            $mini = ob_get_clean();
            wp_send_json_success([
                'cart_hash' => WC()->cart->get_cart_hash(),
                'fragments' => apply_filters('woocommerce_add_to_cart_fragments', [
                    'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini . '</div>',
                ]),
            ]);
        } else {
            wp_send_json_error(['message' => __('Could not add to cart', 'kian')]);
        }
    }

    public function ajax_search_products(): void
    {
        $term = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
        $args = [
            'post_type' => 'product',
            's' => $term,
            'posts_per_page' => 10,
            'post_status' => 'publish',
        ];
        $q = new \WP_Query($args);
        $results = [];
        foreach ($q->posts as $p) {
            $results[] = [
                'id' => $p->ID,
                'title' => get_the_title($p),
                'url' => get_permalink($p),
                'price_html' => function_exists('wc_get_price_to_display') ? wc_price(wc_get_price_to_display(wc_get_product($p->ID))) : '',
            ];
        }
        wp_send_json_success(['results' => $results]);
    }
}
