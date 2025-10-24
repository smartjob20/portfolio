<?php
if (!defined('ABSPATH')) { exit; }
?>
<header class="site-header">
    <div class="container">
        <div class="branding">
            <a href="<?php echo esc_url(home_url('/')); ?>" rel="home"><?php bloginfo('name'); ?></a>
        </div>
        <nav class="primary-nav" aria-label="<?php esc_attr_e('Primary Menu', 'kian'); ?>">
            <?php wp_nav_menu(['theme_location' => 'primary']); ?>
        </nav>
    </div>
</header>
