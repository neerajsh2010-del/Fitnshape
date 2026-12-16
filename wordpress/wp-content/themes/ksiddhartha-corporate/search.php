<?php get_header(); ?>
<div class="page-hero"><div class="wrap"><?php ksp_crumbs(); ?><span class="eyebrow">Search</span><h1>Results for “<?php echo esc_html(get_search_query()); ?>”</h1></div></div>
<section class="s"><div class="wrap">
<?php if (have_posts()) : ?><div class="grid g3"><?php while (have_posts()) : the_post(); get_template_part('template-parts/card'); endwhile; ?></div><nav class="pagination"><?php echo paginate_links(); ?></nav>
<?php else: ?><p>Nothing found. Try another keyword.</p><?php get_search_form(); endif; ?>
</div></section>
<?php get_footer();
