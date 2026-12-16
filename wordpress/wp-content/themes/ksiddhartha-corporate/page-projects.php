<?php
/* Template Name: Projects */
get_header();
$projects = json_decode(file_get_contents(get_template_directory() . '/data/projects.json'), true) ?: [];
?>
<div class="page-hero"><div class="wrap"><?php ksp_crumbs(); ?><span class="eyebrow">Research &amp; Initiatives</span><h1>Projects</h1><p>Long-term initiatives in knowledge mapping, palaeogeography and education.</p></div></div>
<section class="s"><div class="wrap">
<?php foreach ($projects as $n => $p): ?>
	<article class="entry" style="max-width:860px;padding-bottom:70px" id="<?php echo esc_attr(sanitize_title($p['title'])); ?>">
		<span class="eyebrow">Project <?php echo $n + 1; ?></span><h2 style="margin-top:0"><?php echo esc_html($p['title']); ?></h2>
		<?php foreach ($p['blocks'] as $b) echo $b[0] === 'h' ? '<h3>' . esc_html($b[1]) . '</h3>' : '<p>' . esc_html($b[1]) . '</p>'; ?>
	</article>
<?php endforeach; ?>
	<p style="text-align:center"><a class="btn dark" href="<?php echo esc_url(home_url('/#contact')); ?>">Collaborate on a project</a></p>
</div></section>
<?php get_footer();
