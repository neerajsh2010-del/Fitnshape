<?php
/* Template Name: Media */
get_header();
$tv = ['Aaj Tak','Doordarshan','India TV','India Today','Lok Sabha TV','News 24','News X','Rajya Sabha / Sansad TV','ZEE TV'];
$press = ['The Tribune','Firstpost','The Sunday Guardian','Deccan Business News','News Outlook','Amar Ujala','EURO The Global Post','Dailyhunt'];
$yt = get_theme_mod('ksp_youtube', 'https://youtube.com/channel/UCc66aoKVfirr3nt2Fp4ydxQ');
?>
<div class="page-hero"><div class="wrap"><?php ksp_crumbs(); ?><span class="eyebrow">In the Media</span><h1>Voice of analysis</h1><p>A regular analyst on national television and a contributor to leading publications on geopolitics, earth science and policy.</p></div></div>
<section class="s"><div class="wrap">
	<div class="s-head rv"><span class="eyebrow">Television</span><h2>Appearances</h2></div>
	<div class="grid g3"><?php foreach ($tv as $t) echo '<div class="card service rv"><div class="ico">📺</div><h3 style="margin:0">' . esc_html($t) . '</h3></div>'; ?></div>
</div></section>
<section class="s" style="background:#fff"><div class="wrap">
	<div class="s-head c rv"><span class="eyebrow">Press</span><h2>Published &amp; quoted in</h2></div>
	<div class="media-logos rv"><?php foreach ($press as $p) echo '<span>' . esc_html($p) . '</span>'; ?></div>
	<p style="text-align:center;margin-top:40px"><a class="btn dark" href="<?php echo esc_url(get_permalink(get_option('page_for_posts')) ?: home_url('/blog/')); ?>">Read the articles</a> <a class="btn" href="<?php echo esc_url(ksp_url('videos')); ?>">Watch videos</a> <a class="btn dark" href="<?php echo esc_url(ksp_url('photo-gallery')); ?>">Photo gallery</a> <a class="btn" href="<?php echo esc_url(ksp_url('creative-arts')); ?>">Creative arts</a> <a class="btn" href="<?php echo esc_url($yt); ?>" target="_blank" rel="noopener">YouTube channel</a></p>
</div></section>
<?php get_footer();
