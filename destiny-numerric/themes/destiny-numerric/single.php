<?php get_header();
while ( have_posts() ) : the_post(); $cats = get_the_category(); ?>
<?php echo do_shortcode( '[dn_breadcrumbs]' ); // phpcs:ignore ?>
<article <?php post_class( 'entry' ); ?>>
	<?php if ( $cats ) : ?><span class="dn-eyebrow"><a href="<?php echo esc_url( get_category_link( $cats[0] ) ); ?>" style="text-decoration:none;color:inherit"><?php echo esc_html( $cats[0]->name ); ?></a></span><?php endif; ?>
	<h1 class="dn-title"><?php the_title(); ?></h1>
	<p class="entry-meta">By <?php the_author(); ?> · <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time> · <?php echo esc_html( dn_reading_time() ); ?> min read</p>
	<?php if ( has_post_thumbnail() ) { the_post_thumbnail( 'large', array( 'class' => 'entry-thumb', 'fetchpriority' => 'high' ) ); } ?>
	<?php the_content(); ?>
	<p class="dn-hint"><em>Numerology is a traditional belief system and is not scientifically proven. This article is for education and self-reflection.</em></p>
</article>
<aside class="share" aria-label="Share this article"><strong>Share:</strong>
	<?php $u = rawurlencode( get_permalink() ); $t = rawurlencode( get_the_title() ); ?>
	<a rel="noopener" target="_blank" href="<?php echo esc_url( 'https://wa.me/?text=' . $t . '%20' . $u ); ?>">WhatsApp</a>
	<a rel="noopener" target="_blank" href="<?php echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . $u ); ?>">Facebook</a>
	<a rel="noopener" target="_blank" href="<?php echo esc_url( 'https://twitter.com/intent/tweet?url=' . $u . '&text=' . $t ); ?>">X</a>
	<a rel="noopener" target="_blank" href="<?php echo esc_url( 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u ); ?>">LinkedIn</a>
</aside>
<aside class="author-box"><h2 style="font-size:1.2rem">About the author</h2>
	<p><strong><?php echo esc_html( DN_Settings::get( 'founder' ) ); ?></strong> — <?php echo esc_html( DN_Settings::get( 'founder_title' ) ); ?>. <a href="<?php echo esc_url( DN_Frontend::page_url( 'about-neeraj-kr-sharrma' ) ); ?>">Read more</a>.</p></aside>
<?php
	$rel = $cats ? new WP_Query( array( 'category__in' => array( $cats[0]->term_id ), 'post__not_in' => array( get_the_ID() ), 'posts_per_page' => 3, 'no_found_rows' => true, 'ignore_sticky_posts' => true ) ) : null;
	if ( $rel && $rel->have_posts() ) : ?>
<aside class="related"><h2 style="font-size:1.2rem">Related articles</h2><ul>
	<?php while ( $rel->have_posts() ) : $rel->the_post(); ?><li><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></li><?php endwhile; wp_reset_postdata(); ?>
</ul></aside>
<?php endif; ?>
<section class="dn-section dn-bg-forest dn-center"><div class="dn-wrap"><h2 class="dn-title" style="color:#e6d29b">Curious about your own numbers?</h2><p><a class="dn-btn dn-btn-gold" href="<?php echo esc_url( DN_Frontend::page_url( 'numerology-calculator' ) ); ?>">Calculate Free</a> <a class="dn-btn dn-btn-outline" href="<?php echo esc_url( DN_Frontend::page_url( 'book-a-consultation' ) ); ?>">Book a Consultation</a></p></div></section>
<?php endwhile;
get_footer();
