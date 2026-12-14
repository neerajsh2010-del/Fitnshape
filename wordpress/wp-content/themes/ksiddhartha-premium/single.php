<?php get_header(); while (have_posts()) : the_post(); $c = get_the_category(); ?>
<article>
	<header class="single-head">
		<nav class="crumbs" aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a> › <a href="<?php echo esc_url(get_permalink(get_option('page_for_posts')) ?: home_url('/blog/')); ?>">Journal</a></nav>
		<?php if ($c) echo '<a class="cat" href="'.esc_url(get_category_link($c[0])).'">'.esc_html($c[0]->name).'</a>'; ?>
		<h1 style="margin-top:12px"><?php the_title(); ?></h1>
		<div class="meta"><span>By <?php the_author(); ?></span><span><?php echo get_the_date(); ?></span><span><?php echo ksp_reading_time(); ?> min read</span></div>
	</header>
	<?php if (has_post_thumbnail()) echo '<div class="single-img">' . get_the_post_thumbnail(null, 'large') . '</div>'; ?>
	<div class="entry"><?php the_content(); wp_link_pages(); ?></div>
	<div class="share"><strong>Share:</strong>
		<a target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?url=<?php echo urlencode(get_permalink()); ?>&text=<?php echo urlencode(get_the_title()); ?>">X</a>
		<a target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo urlencode(get_permalink()); ?>">LinkedIn</a>
		<a target="_blank" rel="noopener" href="https://wa.me/?text=<?php echo urlencode(get_the_title() . ' ' . get_permalink()); ?>">WhatsApp</a>
		<button id="copyLink" type="button">Copy link</button>
	</div>
	<div class="author"><img src="<?php echo ksp_img('hero-310.webp'); ?>" alt="K Siddhartha" width="84" height="84" loading="lazy"><div><strong style="font-family:var(--serif);font-size:1.2rem">K Siddhartha</strong><p style="margin:4px 0 0;color:var(--muted);font-size:.95rem">Strategic thinker, earth scientist and author of 50 books.</p></div></div>
</article>
<?php $rel = new WP_Query(['posts_per_page'=>3,'post__not_in'=>[get_the_ID()],'category__in'=>wp_get_post_categories(get_the_ID()),'ignore_sticky_posts'=>1]);
if ($rel->have_posts()) : ?><section class="s" style="background:#fff"><div class="wrap"><h2 style="text-align:center;margin-bottom:40px">Keep reading</h2><div class="grid g3"><?php while ($rel->have_posts()) : $rel->the_post(); get_template_part('template-parts/card'); endwhile; wp_reset_postdata(); ?></div></div></section><?php endif;
if (comments_open() || get_comments_number()) comments_template();
endwhile; get_footer();
