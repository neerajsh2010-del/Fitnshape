<?php get_header(); ?>
<section class="dn-section dn-bg-ivory"><div class="dn-wrap dn-center">
	<?php echo do_shortcode( '[dn_breadcrumbs]' ); // phpcs:ignore ?>
	<h1 class="dn-title"><?php echo is_search() ? 'Search results for “' . esc_html( get_search_query() ) . '”' : ( is_category() ? esc_html( single_cat_title( '', false ) ) : 'Numerology Blog' ); ?></h1>
	<?php get_search_form(); ?>
	<p><?php wp_list_categories( array( 'title_li' => '', 'style' => 'none', 'separator' => ' · ', 'show_count' => false, 'hide_empty' => true ) ); ?></p>
</div></section>
<div class="post-grid">
<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
	<article <?php post_class( 'dn-card' ); ?>>
		<?php if ( has_post_thumbnail() ) : ?><a href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'dn-card', array( 'loading' => 'lazy' ) ); ?></a><?php endif; ?>
		<?php $c = get_the_category(); if ( $c ) : ?><span class="dn-eyebrow"><?php echo esc_html( $c[0]->name ); ?></span><?php endif; ?>
		<h2 style="font-size:1.3rem"><a href="<?php the_permalink(); ?>" style="text-decoration:none"><?php the_title(); ?></a></h2>
		<p class="entry-meta"><?php echo esc_html( get_the_date() ); ?> · <?php echo esc_html( dn_reading_time() ); ?> min read</p>
		<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
		<a class="dn-btn dn-btn-outline" href="<?php the_permalink(); ?>">Read more</a>
	</article>
<?php endwhile; else : ?>
	<p class="dn-center" style="grid-column:1/-1">No articles found yet. Try the <a href="<?php echo esc_url( DN_Frontend::page_url( 'numerology-calculator' ) ); ?>">free calculators</a>.</p>
<?php endif; ?>
</div>
<div class="pagination"><?php the_posts_pagination(); ?></div>
<?php get_footer();
