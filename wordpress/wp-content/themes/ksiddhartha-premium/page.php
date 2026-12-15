<?php get_header(); while (have_posts()) : the_post(); ?>
<div class="page-hero"><div class="wrap"><?php ksp_crumbs(); ?><h1><?php the_title(); ?></h1></div></div>
<section class="s"><div class="entry" style="padding-top:0"><?php the_content(); ?></div></section>
<?php endwhile; get_footer();
