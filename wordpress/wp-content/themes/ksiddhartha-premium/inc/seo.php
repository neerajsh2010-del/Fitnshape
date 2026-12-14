<?php
/* SEO: meta, Open Graph, Twitter cards, canonical, JSON-LD, robots, performance hints. No plugin required. */
if (!defined('ABSPATH')) exit;

function ksp_site_desc() {
	return 'K Siddhartha — strategic thinker, geostrategist, earth scientist and author of 50 books. Advisor to governments and mentor of 1600+ civil servants.';
}
function ksp_meta_desc() {
	$d = '';
	if (is_singular()) {
		$d = get_post_meta(get_the_ID(), '_ksp_desc', true) ?: (has_excerpt() ? get_the_excerpt() : wp_trim_words(wp_strip_all_tags(strip_shortcodes(get_post_field('post_content')), true), 30, '…'));
	} elseif (is_category() || is_tag()) { $d = wp_strip_all_tags(term_description()); }
	elseif (is_home() && !is_front_page()) { $d = 'Essays, articles and analysis by K Siddhartha on geopolitics, earth science, governance and the future of India.'; }
	if (!$d) $d = get_theme_mod('ksp_desc') ?: ksp_site_desc();
	return mb_substr(trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($d))), 0, 160);
}
function ksp_og_image() {
	if (is_singular() && has_post_thumbnail()) { $i = wp_get_attachment_image_src(get_post_thumbnail_id(), 'large'); if ($i) return $i[0]; }
	return get_template_directory_uri() . '/assets/img/og-image.jpg';
}

add_filter('document_title_separator', fn() => '|');
add_filter('document_title_parts', function ($p) {
	if (is_front_page()) { $p['title'] = 'K Siddhartha – Strategic Thinker, Geostrategist & Author'; unset($p['tagline']); }
	return $p;
});

add_action('wp_head', function () {
	$desc = esc_attr(ksp_meta_desc()); $img = esc_url(ksp_og_image());
	$url = is_singular() ? get_permalink() : (is_front_page() ? home_url('/') : (is_home() ? get_permalink(get_option('page_for_posts')) : (is_category() ? get_category_link(get_queried_object_id()) : '')));
	$title = wp_get_document_title();
	echo '<meta name="description" content="' . $desc . '">' . "\n";
	if ($url) echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n";
	echo '<meta property="og:locale" content="en_US"><meta property="og:site_name" content="K Siddhartha">';
	echo '<meta property="og:type" content="' . (is_singular('post') ? 'article' : 'website') . '">';
	echo '<meta property="og:title" content="' . esc_attr($title) . '"><meta property="og:description" content="' . $desc . '"><meta property="og:image" content="' . $img . '">';
	if ($url) echo '<meta property="og:url" content="' . esc_url($url) . '">';
	if (is_singular('post')) echo '<meta property="article:published_time" content="' . esc_attr(get_the_date('c')) . '"><meta property="article:modified_time" content="' . esc_attr(get_the_modified_date('c')) . '">';
	echo '<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="' . esc_attr($title) . '"><meta name="twitter:description" content="' . $desc . '"><meta name="twitter:image" content="' . $img . '">';
	if (is_search() || is_404() || is_paged()) echo '<meta name="robots" content="noindex,follow">';
	else echo '<meta name="robots" content="index,follow,max-image-preview:large,max-snippet:-1">';
	if (!has_site_icon()) { $b = get_template_directory_uri() . '/assets/img/'; echo '<link rel="icon" href="' . esc_url($b . 'favicon.ico') . '" sizes="any"><link rel="icon" type="image/png" sizes="192x192" href="' . esc_url($b . 'icon-192.png') . '"><link rel="apple-touch-icon" href="' . esc_url($b . 'icon-180.png') . '">' . "\n"; }
	echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
	if (is_front_page()) echo '<link rel="preload" as="image" type="image/webp" href="' . esc_url(get_template_directory_uri() . '/assets/img/hero-310.webp') . '" fetchpriority="high">' . "\n";
}, 1);

/* JSON-LD structured data */
add_action('wp_head', function () {
	$home = home_url('/'); $sameAs = array_values(array_filter(array_map(fn($k) => get_theme_mod($k), ['ksp_twitter','ksp_facebook','ksp_instagram','ksp_linkedin','ksp_youtube'])));
	$person = ['@type'=>'Person','@id'=>$home . '#person','name'=>'K Siddhartha','url'=>$home,'image'=>get_template_directory_uri() . '/assets/img/hero-310.webp',
		'jobTitle'=>'Strategic Thinker, Geostrategist, Earth Scientist and Author','description'=>ksp_site_desc(),'sameAs'=>$sameAs,
		'knowsAbout'=>['Geopolitics','Earth Science','Geography','International Relations','Disaster Management','Civil Services mentoring']];
	$graph = [$person, ['@type'=>'WebSite','@id'=>$home . '#website','url'=>$home,'name'=>'K Siddhartha','inLanguage'=>'en','publisher'=>['@id'=>$home . '#person'],
		'potentialAction'=>['@type'=>'SearchAction','target'=>$home . '?s={search_term_string}','query-input'=>'required name=search_term_string']]];
	if (is_singular('post')) {
		$graph[] = ['@type'=>'Article','headline'=>get_the_title(),'datePublished'=>get_the_date('c'),'dateModified'=>get_the_modified_date('c'),'mainEntityOfPage'=>get_permalink(),
			'image'=>[ksp_og_image()],'author'=>['@id'=>$home . '#person'],'publisher'=>['@id'=>$home . '#person'],'description'=>ksp_meta_desc(),'wordCount'=>str_word_count(wp_strip_all_tags(get_the_content()))];
		$graph[] = ['@type'=>'BreadcrumbList','itemListElement'=>[
			['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>$home],
			['@type'=>'ListItem','position'=>2,'name'=>'Journal','item'=>get_permalink(get_option('page_for_posts')) ?: $home],
			['@type'=>'ListItem','position'=>3,'name'=>get_the_title(),'item'=>get_permalink()]]];
	}
	echo '<script type="application/ld+json">' . wp_json_encode(['@context'=>'https://schema.org','@graph'=>$graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}, 2);

/* robots.txt additions + core sitemap is enabled by WordPress (/wp-sitemap.xml) */
add_filter('robots_txt', function ($o) { return $o . "\nSitemap: " . home_url('/wp-sitemap.xml') . "\n"; });

/* Per-post meta description box */
add_action('add_meta_boxes', function () {
	add_meta_box('ksp_seo', 'SEO description', function ($p) {
		wp_nonce_field('ksp_seo', 'ksp_seo_n');
		echo '<textarea name="ksp_desc" rows="3" style="width:100%" maxlength="160" placeholder="Up to 160 characters (defaults to excerpt)">' . esc_textarea(get_post_meta($p->ID, '_ksp_desc', true)) . '</textarea>';
	}, ['post','page'], 'normal');
});
add_action('save_post', function ($id) {
	if (!isset($_POST['ksp_seo_n']) || !wp_verify_nonce($_POST['ksp_seo_n'], 'ksp_seo') || !current_user_can('edit_post', $id)) return;
	update_post_meta($id, '_ksp_desc', sanitize_text_field($_POST['ksp_desc'] ?? ''));
});

/* Performance: strip emoji/embed bloat, defer theme script, long-lived caching hints are server-side */
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wp_shortlink_wp_head');
add_filter('script_loader_tag', function ($t, $h) { return $h === 'ksp-main' ? str_replace(' src', ' defer src', $t) : $t; }, 10, 2);

/* Content images: always have dimensions, lazy-load, async decode, descriptive alt fallback */
add_filter('wp_get_attachment_image_attributes', function ($a, $att) {
	if (empty($a['alt'])) $a['alt'] = get_the_title($att->post_parent ?: $att->ID);
	$a['decoding'] = 'async'; return $a;
}, 10, 2);
add_filter('the_content', function ($c) {
	return preg_replace_callback('/<img\b(?![^>]*\bloading=)([^>]*)>/i', fn($m) => '<img loading="lazy" decoding="async"' . $m[1] . '>', $c);
}, 20);

/* Image optimisation on upload: convert JPEG/PNG to WebP (when the server supports it) and compress */
add_filter('image_editor_output_format', function ($m) { $m['image/jpeg'] = 'image/webp'; $m['image/png'] = 'image/webp'; return $m; });
add_filter('wp_editor_set_quality', fn($q, $mime) => 80, 10, 2);
add_filter('wp_get_attachment_image_attributes', function ($a) { if (is_singular('post') && !empty($a['class']) && strpos($a['class'], 'wp-post-image') !== false && !did_action('ksp_lcp')) { do_action('ksp_lcp'); $a['loading'] = 'eager'; $a['fetchpriority'] = 'high'; } return $a; }, 20);
