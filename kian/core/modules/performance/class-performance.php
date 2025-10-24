<?php
namespace Kian\Core\Modules\Performance;

if (!defined('ABSPATH')) {
    exit;
}

class Performance
{
    public function __construct()
    {
        // Emoji removal
        add_action('init', [$this, 'remove_wp_emoji']);
        // Defer scripts
        add_filter('script_loader_tag', [$this, 'defer_scripts'], 10, 3);
        // Lazy load images
        add_filter('the_content', [$this, 'lazy_load_images'], 99);
        // Minify HTML
        add_action('template_redirect', function () {
            ob_start([$this, 'minify_html']);
        });
        add_action('shutdown', function () {
            if (ob_get_level() > 0) {
                @ob_end_flush();
            }
        }, 0);
        // Fonts optimization
        add_action('wp_enqueue_scripts', [$this, 'optimize_fonts'], 20);
    }

    public function minify_html(string $html): string
    {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            return $html; // avoid breaking debug
        }
        $search = [
            '/<!--[\s\S]*?-->/', // comments
            '/>\s+</',           // whitespace between tags
            '/\s{2,}/',          // multiple whitespace
        ];
        $replace = [
            '',
            '><',
            ' ',
        ];
        return preg_replace($search, $replace, $html) ?? $html;
    }

    public function remove_wp_emoji(): void
    {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('admin_print_scripts', 'print_emoji_detection_script');
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('admin_print_styles', 'print_emoji_styles');
        remove_filter('the_content_feed', 'wp_staticize_emoji');
        remove_filter('comment_text_rss', 'wp_staticize_emoji');
        remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
        add_filter('emoji_svg_url', '__return_false');
    }

    public function defer_scripts(string $tag, string $handle, string $src): string
    {
        if (is_admin()) {
            return $tag;
        }
        // Keep jquery core safe
        if (in_array($handle, ['jquery', 'jquery-core', 'jquery-migrate'], true)) {
            return $tag;
        }
        if (false === strpos($tag, ' defer')) {
            $tag = str_replace('<script ', '<script defer ', $tag);
        }
        return $tag;
    }

    public function lazy_load_images(string $content): string
    {
        if (is_admin()) {
            return $content;
        }
        // Replace <img src=...> with data-src and add loading="lazy"
        $content = preg_replace_callback('/<img\b([^>]+?)>/', function ($matches) {
            $attr = $matches[1];
            // Move src to data-src if not already
            $attr = preg_replace('/\sloading=\"[^\"]*\"/i', '', $attr); // remove existing loading
            if (preg_match('/\sdata-src=\"/i', $attr) === 0) {
                $attr = preg_replace('/\ssrc=\"([^\"]*)\"/i', ' data-src="$1"', $attr);
            }
            if (preg_match('/\sclass=\"([^\"]*)\"/i', $attr)) {
                $attr = preg_replace('/\sclass=\"([^\"]*)\"/i', ' class="$1 lazyload"', $attr);
            } else {
                $attr .= ' class="lazyload"';
            }
            $attr .= ' loading="lazy"';
            return '<img' . $attr . '>';
        }, $content);
        return $content ?? '';
    }

    public function optimize_fonts(): void
    {
        $font = function_exists('kian_get_option') ? kian_get_option('typography.font_family', '') : '';
        if (!empty($font)) {
            // self-hosted WOFF2 assumed at assets/fonts/{font}.woff2
            $font_file = trailingslashit(get_template_directory()) . 'assets/fonts/' . sanitize_file_name($font) . '.woff2';
            $font_uri  = trailingslashit(get_template_directory_uri()) . 'assets/fonts/' . sanitize_file_name($font) . '.woff2';
            if (file_exists($font_file)) {
                $css = "@font-face{font-family:'" . esc_attr($font) . "';src:url('" . esc_url($font_uri) . "') format('woff2');font-weight:normal;font-style:normal;font-display:swap;}body{font-family:'" . esc_attr($font) . "',sans-serif;}";
                wp_register_style('kian-font-inline', false, [], null);
                wp_enqueue_style('kian-font-inline');
                wp_add_inline_style('kian-font-inline', $css);
            }
        }
    }
}
