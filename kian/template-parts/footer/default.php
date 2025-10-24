<?php
if (!defined('ABSPATH')) { exit; }
?>
<footer class="site-footer">
    <div class="container">
        <p>&copy; <?php echo esc_html(date_i18n('Y')); ?> <?php bloginfo('name'); ?></p>
        <nav class="footer-nav" aria-label="<?php esc_attr_e('Footer Menu', 'kian'); ?>">
            <?php wp_nav_menu(['theme_location' => 'footer']); ?>
        </nav>
    </div>
</footer>
