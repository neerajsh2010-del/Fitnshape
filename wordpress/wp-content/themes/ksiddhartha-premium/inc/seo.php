<?php
/* SEO: meta, Open Graph, Twitter cards, canonical, JSON-LD, robots, performance hints. No plugin required. */
if (!defined('ABSPATH')) exit;

/* If a dedicated SEO plugin is active, let it own meta tags and schema to avoid duplicates */
function ksp_seo_plugin_active() { return defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION'); }

/* Per-template SEO titles and descriptions */
function ksp_template_seo() {
	$t = is_page() ? get_page_template_slug() : '';
	if (is_home() && !is_front_page()) $t = 'journal';
	$m = [
	 'page-about.php'=>['About K Siddhartha – Earth Scientist & Author','Biography of K Siddhartha: strategic thinker, earth scientist and author of 50 books. Mentor of 1600+ civil servants and speaker in Frankfurt, London and Bucharest.'],
	 'page-books.php'=>['Books by K Siddhartha – Geography, Geopolitics & UPSC','Browse 41 books by K Siddhartha on geography, geopolitics, environment, disaster management and civil services preparation, in English and Hindi.'],
	 'page-media.php'=>['K Siddhartha in the Media – TV & Press','TV appearances and published articles by K Siddhartha across Aaj Tak, Doordarshan, India Today, Sansad TV, The Tribune, Firstpost and more.'],
	 'page-mentorship.php'=>['UPSC Civil Services Mentor – K Siddhartha','Geography, International Relations, Prelims, Mains and Essay strategy from K Siddhartha, mentor of 1600+ IAS, IFS, IPS and IRS officers.'],
	 'page-projects.php'=>['Projects – Knowledge Mapping & Career Security','Long-term initiatives by K Siddhartha: Knowledge Mapping of the World and the Career Security Programme for colleges and universities.'],
	 'page-videos.php'=>['Videos – Lectures, TV Discussions & Testimonials','Watch lectures, television discussions, testimonials and civil services guidance sessions by K Siddhartha.'],
	 'page-gallery.php'=>['Photo Gallery – K Siddhartha with Dignitaries','Photographs of K Siddhartha with dignitaries, diplomats, students and institutions around the world.'],
	 'page-creative.php'=>['Creative Arts by K Siddhartha','Artworks and creative expression by K Siddhartha, earth scientist, strategist and author.'],
	 'page-contact.php'=>['Contact K Siddhartha – Invite as Advisor or Speaker','Invite K Siddhartha as advisor, keynote speaker or mentor for policy, geopolitics, education and thought-leadership engagements.'],
	 'journal'=>['Journal – Geopolitics, Earth Science & India','Essays and analysis by K Siddhartha on geopolitics, earth science, governance, technology and the future of India.'],
	];
	return $m[$t] ?? null;
}

function ksp_faq() {
	return [
	 ['Who is K Siddhartha?','K Siddhartha is a strategic thinker, geostrategist, earth scientist and knowledge and perception management consultant. He advises international and state governments, has mentored 1600+ civil servants and is the author of 50 books and 116 research articles.'],
	 ['What books has K Siddhartha written?','He has written 50 books on geography, geology, meteorology, oceanography, environment, human geography, international relations and history, including Geopolitics: Decoding Intents, Lies, Narratives and Futures, Managing Himalayan Disasters, Nation, State, Territory and Geopolitics and Goa – Shaping India\'s New Brand.'],
	 ['Does K Siddhartha mentor UPSC civil services aspirants?','Yes. He has over 20 years of experience and has guided 1600+ students into the IAS, IFS, IPS, IRS and other civil services, with strategy for Prelims, Mains and Essay and coaching in Geography and International Relations.'],
	 ['Where has K Siddhartha spoken internationally?','He has lectured at seminars in Frankfurt, London and Bucharest, and in 2019 delivered a speech at the Geneva chapter of Crans Montana on the branding of Africa.'],
	 ['How can I invite K Siddhartha as a speaker or advisor?','Use the contact form on this website to describe your event or requirement. His talks on international affairs, geopolitics, education, environment and brand management are customised to each audience.'],
	];
}

function ksp_site_desc() {
	return 'K Siddhartha — strategic thinker, geostrategist, earth scientist and author of 50 books. Advisor to governments and mentor of 1600+ civil servants.';
}
function ksp_meta_desc() {
	$d = '';
	if (($tm = ksp_template_seo())) return $tm[1];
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
	if (($tm = ksp_template_seo())) { $p['title'] = $tm[0]; }
	if (is_singular('post') && !empty($p['title']) && mb_strlen($p['title']) > 52) { $t = mb_substr($p['title'], 0, 52); $p['title'] = rtrim(mb_substr($t, 0, (int) mb_strrpos($t, ' ')) ?: $t, ' |–-,') . '…'; }
	if (is_front_page()) { $p['title'] = 'K Siddhartha – Geopolitics Expert, Earth Scientist & Author'; unset($p['tagline'], $p['site']); }
	return $p;
});

add_action('wp_head', function () {
	if (ksp_seo_plugin_active()) return;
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
	$fb = get_template_directory_uri() . '/assets/fonts/'; echo '<link rel="preload" href="' . esc_url($fb . 'Inter.woff2') . '" as="font" type="font/woff2" crossorigin><link rel="preload" href="' . esc_url($fb . 'Playfair.woff2') . '" as="font" type="font/woff2" crossorigin>' . "\n";
	if (is_front_page()) echo '<link rel="preload" as="image" type="image/webp" href="' . esc_url(get_template_directory_uri() . '/assets/img/hero-840.webp') . '" fetchpriority="high">' . "\n";
}, 1);

/* JSON-LD structured data */
add_action('wp_head', function () {
	if (ksp_seo_plugin_active()) return;
	$home = home_url('/'); $sameAs = array_values(array_filter(array_map(fn($k) => get_theme_mod($k), ['ksp_twitter','ksp_facebook','ksp_instagram','ksp_linkedin','ksp_youtube'])));
	$person = ['@type'=>'Person','@id'=>$home . '#person','name'=>'K Siddhartha','url'=>$home,'image'=>get_template_directory_uri() . '/assets/img/hero-840.webp',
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
	$crumbs = ksp_crumb_items();
	if (count($crumbs) > 1 && !is_singular('post')) { $li = []; foreach ($crumbs as $i => $c) $li[] = ['@type'=>'ListItem','position'=>$i + 1,'name'=>$c[0],'item'=>$c[1]]; $graph[] = ['@type'=>'BreadcrumbList','itemListElement'=>$li]; }
	$t = is_page() ? get_page_template_slug() : '';
	if ($t === 'page-about.php') $graph[] = ['@type'=>'AboutPage','url'=>get_permalink(),'name'=>'About K Siddhartha','about'=>['@id'=>$home . '#person']];
	if ($t === 'page-contact.php') $graph[] = ['@type'=>'ContactPage','url'=>get_permalink(),'name'=>'Contact K Siddhartha'];
	if (is_home() && !is_front_page()) $graph[] = ['@type'=>'Blog','url'=>get_permalink(get_option('page_for_posts')),'name'=>'K Siddhartha Journal','publisher'=>['@id'=>$home . '#person']];
	if ($t === 'page-books.php') {
		$bk = json_decode(@file_get_contents(get_template_directory() . '/data/books.json'), true) ?: []; $it = [];
		foreach ($bk as $i => $b) $it[] = ['@type'=>'ListItem','position'=>$i + 1,'item'=>['@type'=>'Book','name'=>$b['title'],'author'=>['@id'=>$home . '#person'],'url'=>$b['link'],'image'=>get_template_directory_uri() . '/assets/img/books/' . $b['img'],'genre'=>$b['cat'],'inLanguage'=>preg_match('/\p{Devanagari}/u', $b['title']) ? 'hi' : 'en']];
		$graph[] = ['@type'=>'ItemList','name'=>'Books by K Siddhartha','numberOfItems'=>count($it),'itemListElement'=>$it];
	}
	if (is_front_page()) { $q = []; foreach (ksp_faq() as $f) $q[] = ['@type'=>'Question','name'=>$f[0],'acceptedAnswer'=>['@type'=>'Answer','text'=>$f[1]]]; $graph[] = ['@type'=>'FAQPage','mainEntity'=>$q]; }
	echo '<script type="application/ld+json">' . wp_json_encode(['@context'=>'https://schema.org','@graph'=>$graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}, 2);

/* robots.txt additions + core sitemap is enabled by WordPress (/wp-sitemap.xml) */
/* (WordPress core already appends the Sitemap line to robots.txt) */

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
	return preg_replace_callback('/<img\b(?![^>]*\bloading=)([^>]*)>/i', fn($m) => '<img loading="lazy"' . (stripos($m[1], 'decoding=') === false ? ' decoding="async"' : '') . $m[1] . '>', $c);
}, 20);

/* Image optimisation on upload: convert JPEG/PNG to WebP (when the server supports it) and compress */
add_filter('image_editor_output_format', function ($m) { $m['image/jpeg'] = 'image/webp'; $m['image/png'] = 'image/webp'; return $m; });
add_filter('wp_editor_set_quality', fn($q, $mime) => 80, 10, 2);
add_filter('wp_get_attachment_image_attributes', function ($a) { if (is_singular('post') && !empty($a['class']) && strpos($a['class'], 'wp-post-image') !== false && !did_action('ksp_lcp')) { do_action('ksp_lcp'); $a['loading'] = 'eager'; $a['fetchpriority'] = 'high'; if (!empty($a['sizes'])) $a['sizes'] = preg_replace('/^auto,\s*/', '', $a['sizes']); } return $a; }, 20);


/* Breadcrumbs (visible + used by schema) */
function ksp_crumb_items() {
	$home = home_url('/'); $c = [['Home', $home]];
	$blog = get_option('page_for_posts') ? get_permalink(get_option('page_for_posts')) : home_url('/blog/');
	if (is_front_page()) return $c;
	if (is_singular('post')) { $c[] = ['Journal', $blog]; $c[] = [get_the_title(), get_permalink()]; }
	elseif (is_home()) $c[] = ['Journal', $blog];
	elseif (is_category() || is_tag()) { $c[] = ['Journal', $blog]; $c[] = [single_term_title('', false), '']; }
	elseif (is_page()) $c[] = [get_the_title(), get_permalink()];
	elseif (is_search()) $c[] = ['Search', ''];
	return $c;
}
function ksp_crumbs() {
	$c = ksp_crumb_items(); if (count($c) < 2) return;
	echo '<nav class="crumbs" aria-label="Breadcrumb"><ol>';
	foreach ($c as $i => $x) echo '<li>' . ($i < count($c) - 1 && $x[1] ? '<a href="' . esc_url($x[1]) . '">' . esc_html($x[0]) . '</a>' : '<span aria-current="page">' . esc_html($x[0]) . '</span>') . '</li>';
	echo '</ol></nav>';
}

/* rel=prev/next on paginated archives */
add_action('wp_head', function () {
	if (ksp_seo_plugin_active() || !(is_home() || is_archive())) return;
	global $paged; $p = max(1, (int) $paged);
	if ($p > 1) echo '<link rel="prev" href="' . esc_url(get_pagenum_link($p - 1)) . '">';
	if ($p < $GLOBALS['wp_query']->max_num_pages) echo '<link rel="next" href="' . esc_url(get_pagenum_link($p + 1)) . '">';
}, 3);

/* Mark Devanagari text with lang="hi" for search engines and screen readers */
function ksp_lang($s) { return preg_match('/\p{Devanagari}/u', $s) ? ' lang="hi"' : ''; }
