<?php
namespace Kian\Core\Integrations;

if (!defined('ABSPATH')) { exit; }

class Elementor
{
    public function __construct()
    {
        add_action('elementor/widgets/register', [$this, 'register_widgets']);
        add_action('elementor/dynamic_tags/register', [$this, 'register_dynamic_tags']);
    }

    public function register_widgets($widgets_manager): void
    {
        // Placeholder widgets registration. Real widgets would be separate classes/files.
        require_once __DIR__ . '/widgets/class-kian-sample-widget.php';
        $widgets_manager->register(new \Kian\Core\Integrations\Widgets\Kian_Sample_Widget());
    }

    public function register_dynamic_tags($dynamic_tags): void
    {
        require_once __DIR__ . '/tags/class-kian-author-name-tag.php';
        $dynamic_tags->register_tag('\\Kian\\Core\\Integrations\\Tags\\Kian_Author_Name_Tag');
    }
}
