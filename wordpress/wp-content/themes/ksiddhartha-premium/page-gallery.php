<?php
/* Template Name: Gallery */
get_header();
$imgs = json_decode(file_get_contents(get_template_directory() . '/data/gallery.json'), true) ?: [];
$base = get_template_directory_uri() . '/assets/img/gallery/';
?>
<div class="page-hero"><div class="wrap"><?php ksp_crumbs(); ?><span class="eyebrow">Moments</span><h1>Photo Gallery</h1><p>With dignitaries, diplomats, students and institutions around the world.</p></div></div>
<?php include get_template_directory() . '/template-parts/gallery.php'; ?>
<?php get_footer();
