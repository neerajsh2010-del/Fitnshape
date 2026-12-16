<?php
/* Template Name: Videos */
get_header();
$groups = json_decode(file_get_contents(get_template_directory() . '/data/videos.json'), true) ?: [];
?>
<div class="page-hero"><div class="wrap"><?php ksp_crumbs(); ?><span class="eyebrow">Watch</span><h1>Videos</h1><p>Lectures, television discussions, testimonials and civil services guidance sessions.</p></div></div>
<section class="s"><div class="wrap">
<?php foreach ($groups as $gi => $g): $per = 9; ?>
	<div class="vgroup" style="margin-bottom:70px">
		<div class="s-head"><span class="eyebrow"><?php echo count($g['ids']); ?> videos</span><h2 style="margin:0"><?php echo esc_html($g['title']); ?></h2></div>
		<div class="grid g3">
		<?php foreach ($g['ids'] as $i => $id): ?>
			<div class="vid card<?php echo $i >= $per ? ' more' : ''; ?>" <?php echo $i >= $per ? 'hidden' : ''; ?>>
				<button type="button" class="vbtn" data-id="<?php echo esc_attr($id); ?>" aria-label="Play video <?php echo ($i + 1) . ' – ' . esc_attr($g['title']); ?>">
					<img src="https://i.ytimg.com/vi/<?php echo esc_attr($id); ?>/hqdefault.jpg" alt="" width="480" height="360" loading="lazy" decoding="async"><span class="play" aria-hidden="true">▶</span>
				</button>
			</div>
		<?php endforeach; ?>
		</div>
		<?php if (count($g['ids']) > $per) echo '<p style="text-align:center;margin-top:30px"><button class="btn dark vmore" type="button">Show all ' . count($g['ids']) . ' videos</button></p>'; ?>
	</div>
<?php endforeach; ?>
</div></section>
<?php get_footer();
