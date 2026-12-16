<?php get_header(); $cur = get_queried_object_id(); ?>
<div class="page-hero"><div class="wrap"><?php ksp_crumbs(); ?><span class="eyebrow">The Journal</span><h1>Blogs &amp; Articles</h1><p>Essays and analysis on geopolitics, earth science, governance and India’s future.</p></div></div>
<section class="s"><div class="wrap">
	<div class="filters">
		<div class="chips">
			<a class="on" href="<?php echo esc_url(get_permalink(get_option('page_for_posts'))); ?>">All</a>
			<?php foreach (get_categories(['hide_empty'=>true,'number'=>10]) as $c) echo '<a href="'.esc_url(get_category_link($c)).'">'.esc_html($c->name).'</a>'; ?>
		</div>
		<?php get_search_form(); ?>
	</div>
	<?php if (have_posts()) :
		if (!is_paged()) { the_post(); ?>
		<article <?php post_class('card feat post-card rv'); ?>>
			<a class="thumb" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr(get_the_title()); ?>"><?php if (has_post_thumbnail()) the_post_thumbnail('large'); else echo '<span class="ph" aria-hidden="true"><b>KS</b><i>Journal</i></span>'; ?></a>
			<div class="pad"><span class="cat">Featured</span><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
			<p style="color:var(--muted)"><?php echo esc_html(wp_trim_words(get_the_excerpt(), 38)); ?></p>
			<div class="meta"><span><?php echo get_the_date(); ?></span><span><?php echo ksp_reading_time(); ?> min read</span></div>
			<p><a class="btn dark" href="<?php the_permalink(); ?>">Read article</a></p></div>
		</article>
		<?php } ?>
		<div class="grid g3"><?php while (have_posts()) : the_post(); get_template_part('template-parts/card'); endwhile; ?></div>
		<nav class="pagination"><?php echo paginate_links(['prev_text'=>'←','next_text'=>'→']); ?></nav>
	<?php else: ?><p>No articles yet. Publish your first post from Posts → Add New.</p><?php endif; ?>
</div></section>
<?php get_footer();
