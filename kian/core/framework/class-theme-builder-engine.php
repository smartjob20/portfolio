<?php
namespace Kian\Core\Framework;

if (!defined('ABSPATH')) {
    exit;
}

class ThemeBuilderEngine
{
    public function __construct()
    {
        // Override header/footer rendering via hooks
        add_action('kian_do_header', [$this, 'render_header']);
        add_action('kian_do_footer', [$this, 'render_footer']);

        // Override templates when applicable
        add_filter('template_include', [$this, 'maybe_override_template'], 99);

        // Register CPT and meta
        add_action('init', [$this, 'register_cpt']);
        add_action('add_meta_boxes', [$this, 'register_meta_boxes']);
        add_action('save_post_kian_template', [$this, 'save_template_meta']);
    }

    public function register_cpt(): void
    {
        $labels = [
            'name' => __('Kian Templates', 'kian'),
            'singular_name' => __('Kian Template', 'kian'),
            'add_new' => __('Add New', 'kian'),
            'add_new_item' => __('Add New Template', 'kian'),
            'edit_item' => __('Edit Template', 'kian'),
            'new_item' => __('New Template', 'kian'),
            'view_item' => __('View Template', 'kian'),
            'search_items' => __('Search Templates', 'kian'),
            'not_found' => __('No templates found', 'kian'),
        ];
        register_post_type('kian_template', [
            'labels' => $labels,
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'supports' => ['title', 'editor', 'revisions'],
            'capability_type' => 'post',
            'map_meta_cap' => true,
            'menu_position' => 25,
            'menu_icon' => 'dashicons-layout',
        ]);
    }

    public function register_meta_boxes(): void
    {
        add_meta_box('kian_template_settings', __('Template Settings', 'kian'), [$this, 'render_meta_box'], 'kian_template', 'normal', 'high');
    }

    public function render_meta_box(\WP_Post $post): void
    {
        wp_nonce_field('kian_template_save', 'kian_template_nonce');
        $template_type = get_post_meta($post->ID, '_kian_template_type', true);
        $display_conditions = get_post_meta($post->ID, '_kian_display_conditions', true);
        if (!is_array($display_conditions)) {
            $display_conditions = [];
        }
        echo '<p><label><strong>' . esc_html__('Template Type', 'kian') . '</strong></label></p>';
        echo '<select name="kian_template_type" style="min-width:220px">';
        $types = [
            'header' => __('Header', 'kian'),
            'footer' => __('Footer', 'kian'),
            'single' => __('Single Post', 'kian'),
            'archive' => __('Archive', 'kian'),
            '404' => __('404', 'kian'),
        ];
        foreach ($types as $key => $label) {
            printf('<option value="%s" %s>%s</option>', esc_attr($key), selected($template_type, $key, false), esc_html($label));
        }
        echo '</select>';

        echo '<hr><p><strong>' . esc_html__('Display Conditions', 'kian') . '</strong></p>';
        echo '<p class="description">' . esc_html__('Simple repeater: each row as JSON, e.g., {"include":true,"scope":"entire_site"}', 'kian') . '</p>';
        echo '<textarea name="kian_display_conditions" rows="6" style="width:100%;">' . esc_textarea(wp_json_encode($display_conditions)) . '</textarea>';
    }

    public function save_template_meta(int $post_id): void
    {
        if (!isset($_POST['kian_template_nonce']) || !wp_verify_nonce($_POST['kian_template_nonce'], 'kian_template_save')) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        $type = isset($_POST['kian_template_type']) ? sanitize_text_field(wp_unslash($_POST['kian_template_type'])) : '';
        update_post_meta($post_id, '_kian_template_type', $type);

        $conditions_raw = isset($_POST['kian_display_conditions']) ? wp_unslash($_POST['kian_display_conditions']) : '[]';
        $decoded = json_decode($conditions_raw, true);
        if (!is_array($decoded)) {
            $decoded = [];
        }
        update_post_meta($post_id, '_kian_display_conditions', $decoded);
    }

    public function render_header(): void
    {
        $template = $this->find_matching_template('header');
        if ($template) {
            echo $this->render_template_content($template);
            return;
        }
        // Fallback to default header
        get_template_part('template-parts/header/default');
    }

    public function render_footer(): void
    {
        $template = $this->find_matching_template('footer');
        if ($template) {
            echo $this->render_template_content($template);
            return;
        }
        // Fallback to default footer
        get_template_part('template-parts/footer/default');
    }

    public function maybe_override_template(string $template): string
    {
        if (is_singular('post')) {
            $tpl = $this->find_matching_template('single');
            if ($tpl) {
                // Render inside standard single.php; don't override PHP file path
                add_filter('the_content', function ($content) use ($tpl) {
                    return $this->render_template_content($tpl);
                }, 0);
            }
        } elseif (is_archive()) {
            $tpl = $this->find_matching_template('archive');
            if ($tpl) {
                add_action('loop_start', function () use ($tpl) {
                    echo $this->render_template_content($tpl);
                }, 0);
                return $template; // keep same file
            }
        } elseif (is_404()) {
            $tpl = $this->find_matching_template('404');
            if ($tpl) {
                // Swap to a minimal blank template if exists; otherwise filter content
                add_filter('the_content', function () use ($tpl) {
                    return $this->render_template_content($tpl);
                }, 0);
            }
        }
        return $template;
    }

    protected function find_matching_template(string $type): ?\WP_Post
    {
        $args = [
            'post_type' => 'kian_template',
            'posts_per_page' => 1,
            'meta_key' => '_kian_template_type',
            'meta_value' => $type,
            'post_status' => 'publish',
        ];
        $q = new \WP_Query($args);
        if ($q->have_posts()) {
            return $q->posts[0];
        }
        return null;
    }

    protected function render_template_content(\WP_Post $post): string
    {
        // If Elementor or Gutenberg is used, content is already stored; we simply output post content filtered.
        setup_postdata($post);
        $content = apply_filters('the_content', $post->post_content);
        wp_reset_postdata();
        return $content;
    }
}
