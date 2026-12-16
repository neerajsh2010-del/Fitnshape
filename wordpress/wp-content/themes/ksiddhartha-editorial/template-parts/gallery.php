<?php /* expects $imgs, $base */ ?>
<section class="s"><div class="wrap">
	<div class="gallery">
	<?php foreach ($imgs as $i): ?>
		<a href="<?php echo esc_url($base . $i['f']); ?>" class="gi" data-cap="<?php echo esc_attr($i['cap']); ?>">
			<img src="<?php echo esc_url($base . $i['f']); ?>" width="<?php echo (int) $i['w']; ?>" height="<?php echo (int) $i['h']; ?>" alt="<?php echo esc_attr($i['cap']); ?>" loading="lazy" decoding="async">
		</a>
	<?php endforeach; ?>
	</div>
</div></section>
<div class="lb" id="lb" hidden role="dialog" aria-modal="true" aria-label="Image viewer"><button class="lbx" type="button" aria-label="Close">×</button><button class="lbp" type="button" aria-label="Previous">‹</button><figure><img alt="" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw=="><figcaption></figcaption></figure><button class="lbn" type="button" aria-label="Next">›</button></div>
