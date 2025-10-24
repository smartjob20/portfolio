<?php
namespace Kian\Core\Integrations\Tags;

use Elementor\Core\DynamicTags\Tag as TagBase;

if (!defined('ABSPATH')) { exit; }

class Kian_Author_Name_Tag extends TagBase
{
    public function get_name() { return 'kian-author-name'; }
    public function get_title() { return __('Kian Author Name', 'kian'); }
    public function get_group() { return 'kian'; }
    public function get_categories() { return [ \Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY ]; }

    protected function register_controls() {}

    public function render() {
        echo esc_html(get_the_author_meta('display_name')); 
    }
}
