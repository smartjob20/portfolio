<?php
if (!defined('ABSPATH')) { exit; }
get_header();
?>
<main id="primary" class="site-main">
    <?php while (have_posts()) : the_post(); ?>
        <?php get_template_part('template-parts/page/content', 'page'); ?>
        <?php if (comments_open() || get_comments_number()) : comments_template(); endif; ?>
    <?php endwhile; ?>
</main>
<?php get_footer();
