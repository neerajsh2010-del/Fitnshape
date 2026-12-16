<?php
/* Template Name: Creative Arts */
get_header();
$imgs = json_decode(file_get_contents(get_template_directory() . '/data/creative.json'), true) ?: [];
$base = get_template_directory_uri() . '/assets/img/creative/';
?>
<div class="page-hero"><div class="wrap"><?php ksp_crumbs(); ?><span class="eyebrow">Beyond the books</span><h1>Creative Arts</h1><p>Artworks and creative expression by K Siddhartha.</p></div></div>
<?php include get_template_directory() . '/template-parts/gallery.php'; ?>
<?php get_footer();
