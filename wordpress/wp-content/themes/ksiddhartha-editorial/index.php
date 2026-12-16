<?php get_header(); ?>
<section class="s"><div class="wrap"><?php if (have_posts()) : ?><div class="grid g3"><?php while (have_posts()) : the_post(); get_template_part('template-parts/card'); endwhile; ?></div><nav class="pagination"><?php echo paginate_links(); ?></nav><?php else: ?><p>Nothing here yet.</p><?php endif; ?></div></section>
<?php get_footer();
