<?php
/* Template Name: Gallery */
get_header();
$imgs = json_decode(file_get_contents(get_template_directory() . '/data/gallery.json'), true) ?: [];
$base = get_template_directory_uri() . '/assets/img/gallery/';
?>
<div class="page-hero"><div class="wrap"><span class="eyebrow">Moments</span><h1>Photo Gallery</h1><p>With dignitaries, diplomats, students and institutions around the world.</p></div></div>
<section class="s"><div class="wrap">
	<div class="gallery">
	<?php foreach ($imgs as $i): ?>
		<a href="<?php echo esc_url($base . $i['f']); ?>" class="gi" data-cap="<?php echo esc_attr($i['cap']); ?>">
			<img src="<?php echo esc_url($base . $i['f']); ?>" width="<?php echo (int) $i['w']; ?>" height="<?php echo (int) $i['h']; ?>" alt="<?php echo esc_attr($i['cap']); ?>" loading="lazy" decoding="async">
		</a>
	<?php endforeach; ?>
	</div>
</div></section>
<div class="lb" id="lb" hidden role="dialog" aria-modal="true" aria-label="Image viewer"><button class="lbx" type="button" aria-label="Close">×</button><button class="lbp" type="button" aria-label="Previous">‹</button><figure><img alt=""><figcaption></figcaption></figure><button class="lbn" type="button" aria-label="Next">›</button></div>
<?php get_footer();
