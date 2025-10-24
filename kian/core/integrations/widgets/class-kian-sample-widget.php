<?php
namespace Kian\Core\Integrations\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

if (!defined('ABSPATH')) { exit; }

class Kian_Sample_Widget extends Widget_Base
{
    public function get_name() { return 'kian_sample_widget'; }
    public function get_title() { return __('Kian Sample Widget', 'kian'); }
    public function get_icon() { return 'eicon-star'; }
    public function get_categories() { return ['general']; }

    protected function register_controls() {
        $this->start_controls_section('content', ['label' => __('Content', 'kian')]);
        $this->add_control('text', [
            'label' => __('Text', 'kian'),
            'type' => Controls_Manager::TEXT,
            'default' => __('Hello Kian', 'kian'),
        ]);
        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        echo '<div class="kian-sample-widget">' . esc_html($settings['text']) . '</div>';
    }
}
