<article <?php post_class('card post-card rv'); ?>>
	<a class="thumb" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr(get_the_title()); ?>">
		<?php if (has_post_thumbnail()) the_post_thumbnail('ksp-card', ['loading'=>'lazy','alt'=>the_title_attribute(['echo'=>false])]); else echo '<span class="ph" aria-hidden="true"><b>KS</b><i>' . esc_html(($cc = get_the_category()) ? $cc[0]->name : 'Journal') . '</i></span>'; ?>
	</a>
	<div class="pad">
		<?php $c = get_the_category(); if ($c) echo '<span class="cat">' . esc_html($c[0]->name) . '</span>'; ?>
		<h2 class="h3" style="margin:0"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<p style="margin:0;color:var(--muted);font-size:.95rem"><?php echo esc_html(wp_trim_words(get_the_excerpt(), 24)); ?></p>
		<div class="meta" style="margin-top:auto"><span><?php echo get_the_date(); ?></span><span><?php echo ksp_reading_time(); ?> min read</span></div>
	</div>
</article>
