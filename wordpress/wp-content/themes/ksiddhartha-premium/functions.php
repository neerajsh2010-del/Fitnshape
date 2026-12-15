<?php
if (!defined('ABSPATH')) exit;

require_once get_template_directory() . '/inc/seo.php';

function ksp_setup() {
	load_theme_textdomain('ksp', get_template_directory() . '/languages');
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('automatic-feed-links');
	add_theme_support('html5', ['search-form','comment-form','comment-list','gallery','caption','style','script']);
	add_theme_support('responsive-embeds');
	add_theme_support('wp-block-styles');
	add_theme_support('custom-logo', ['height'=>60,'width'=>240,'flex-width'=>true,'flex-height'=>true]);
	add_image_size('ksp-card', 800, 500, true);
	register_nav_menus(['primary'=>__('Primary Menu','ksp'),'footer'=>__('Footer Menu','ksp')]);
}
add_action('after_setup_theme', 'ksp_setup');

function ksp_assets() {
	wp_enqueue_style('ksp-style', get_stylesheet_uri(), [], wp_get_theme()->get('Version'));
	wp_enqueue_script('ksp-main', get_template_directory_uri() . '/assets/js/main.js', [], wp_get_theme()->get('Version'), true);
	if (is_singular() && comments_open() && get_option('thread_comments')) wp_enqueue_script('comment-reply');
}
add_action('wp_enqueue_scripts', 'ksp_assets');

function ksp_url($slug) { $p = get_page_by_path($slug); return $p ? get_permalink($p) : home_url('/' . $slug . '/'); }
function ksp_img($f) { return esc_url(get_template_directory_uri() . '/assets/img/' . $f); }

/* Customizer: social links, contact, hero text */
function ksp_customize($c) {
	$c->add_section('ksp', ['title'=>__('Site Details','ksp'),'priority'=>30]);
	$fields = [
		'ksp_email'=>['Contact email',''], 'ksp_twitter'=>['X / Twitter URL','https://twitter.com/K_Siddhartha_'],
		'ksp_facebook'=>['Facebook URL','https://facebook.com/mentor.ksiddhartha'],'ksp_instagram'=>['Instagram URL','https://instagram.com/k._siddhartha/'],
		'ksp_linkedin'=>['LinkedIn URL','https://linkedin.com/in/ksiddhartha1/'],'ksp_youtube'=>['YouTube URL','https://youtube.com/channel/UCc66aoKVfirr3nt2Fp4ydxQ'],
		'ksp_newsletter'=>['Newsletter form action URL (optional)',''],'ksp_desc'=>['Default meta description (max 160 chars)',''],
	];
	foreach ($fields as $id=>$f) {
		$c->add_setting($id, ['default'=>$f[1],'sanitize_callback'=>$id==='ksp_email'?'sanitize_email':($id==='ksp_desc'?'sanitize_text_field':'esc_url_raw')]);
		$c->add_control($id, ['label'=>$f[0],'section'=>'ksp','type'=>'text']);
	}
}
add_action('customize_register', 'ksp_customize');

function ksp_reading_time($id = null) {
	return max(1, (int) ceil(str_word_count(wp_strip_all_tags(get_post_field('post_content', $id))) / 220));
}

/* Posts per page on blog, nicer excerpts */
add_filter('excerpt_length', fn() => 28);
add_filter('excerpt_more', fn() => '…');

/* Menu fallback */
function ksp_menu_fallback() {
	$items = ['About'=>'#about','Books'=>'#books','Philosophy'=>'#philosophy','Journal'=>get_permalink(get_option('page_for_posts')) ?: home_url('/blog/'),'Contact'=>'#contact'];
	echo '<ul>';
	foreach ($items as $l=>$u) echo '<li><a href="' . esc_url(strpos($u,'#')===0 ? home_url('/') . $u : $u) . '">' . esc_html($l) . '</a></li>';
	echo '<li class="cta"><a href="' . esc_url(home_url('/#contact')) . '">Invite as Advisor</a></li></ul>';
}

/* On activation: create pages, set static front page + blog page, create menu */
function ksp_activate() {
	if (get_option('ksp_seeded')) return;
	foreach ([1] as $p) { if (get_post($p) && get_post($p)->post_name === 'hello-world') wp_delete_post($p, true); }
	if (($sp = get_page_by_path('sample-page'))) wp_delete_post($sp->ID, true);
	$home = wp_insert_post(['post_title'=>'Home','post_type'=>'page','post_status'=>'publish']);
	$blog = wp_insert_post(['post_title'=>'Journal','post_name'=>'blog','post_type'=>'page','post_status'=>'publish']);
	$about_body = '<h2>Strategic thinker, earth scientist and author</h2><p>K Siddhartha is a strategic thinker, geostrategist, knowledge and perception management consultant, thought-leadership trainer and advisor to several international and state governments. He is a distinguished earth scientist and educationist, mentor of 1600+ civil servants, film personalities, entrepreneurs and policy makers, and author of 50 books and 116 research articles.</p><p>As a mentor he has guided 1600+ students into the IAS, IFS, IPS, IRS and other civil services, with over 20 years of experience in mentoring for earth sciences. His books span cosmology, geology, meteorology, oceanography, environmental sciences, human geography, international relations and history.</p><p>As an international speaker he has addressed seminars in Frankfurt, London and Bucharest on palaeogeography, neocolonialism, branding India, hazard perception, advertisement trends and thought leadership. As an academician, he is pursuing research in the palaeogeographic reconstruction of the whole world.</p>';
	$about = wp_insert_post(['post_title'=>'About','post_type'=>'page','post_status'=>'publish','post_content'=>$about_body]); update_post_meta($about, '_wp_page_template', 'page-about.php');
	$contact = wp_insert_post(['post_title'=>'Contact','post_type'=>'page','post_status'=>'publish']); update_post_meta($contact, '_wp_page_template', 'page-contact.php');
	update_option('show_on_front', 'page');
	update_option('page_on_front', $home);
	update_option('page_for_posts', $blog);
	$mk = function ($title, $tpl, $body = '') {
		$id = wp_insert_post(['post_title'=>$title,'post_type'=>'page','post_status'=>'publish','post_content'=>$body]);
		update_post_meta($id, '_wp_page_template', $tpl); return $id;
	};
	$books = $mk('Books', 'page-books.php'); $mentor = $mk('Mentorship', 'page-mentorship.php'); $media = $mk('Media', 'page-media.php'); $mk('Videos', 'page-videos.php'); $mk('Photo Gallery', 'page-gallery.php'); $mk('Creative Arts', 'page-creative.php'); $mk('Projects', 'page-projects.php');
	$menu = wp_create_nav_menu('Primary');
	$add = fn($t, $id) => wp_update_nav_menu_item($menu, 0, ['menu-item-title'=>$t,'menu-item-object'=>'page','menu-item-object-id'=>$id,'menu-item-type'=>'post_type','menu-item-status'=>'publish']);
	$add('About', $about);
	$add('Books', $books); $add('Mentorship', $mentor); $add('Media', $media); $add('Journal', $blog);
	wp_update_nav_menu_item($menu, 0, ['menu-item-title'=>'Invite as Advisor','menu-item-object'=>'page','menu-item-object-id'=>$contact,'menu-item-type'=>'post_type','menu-item-classes'=>'cta','menu-item-status'=>'publish']);
	$loc = get_theme_mod('nav_menu_locations', []); $loc['primary'] = $menu; set_theme_mod('nav_menu_locations', $loc);
	update_option('ksp_seeded', 1);
}
add_action('after_switch_theme', 'ksp_activate');

/* Contact form (no plugin needed) */
function ksp_handle_contact() {
	if (!isset($_POST['ksp_nonce']) || !wp_verify_nonce($_POST['ksp_nonce'], 'ksp_contact') || !empty($_POST['website'])) wp_die('Invalid request');
	$name = sanitize_text_field($_POST['name'] ?? ''); $email = sanitize_email($_POST['email'] ?? ''); $msg = sanitize_textarea_field($_POST['message'] ?? '');
	$to = get_theme_mod('ksp_email') ?: get_option('admin_email');
	$ok = $name && is_email($email) && $msg && wp_mail($to, "New enquiry from $name", $msg . "\n\n$name <$email>", ['Reply-To: ' . $email]);
	wp_safe_redirect(add_query_arg('sent', $ok ? '1' : '0', wp_get_referer() ?: home_url('/')) . '#contact'); exit;
}
add_action('admin_post_nopriv_ksp_contact', 'ksp_handle_contact');
add_action('admin_post_ksp_contact', 'ksp_handle_contact');

/* Blog: category filter, search only posts */
add_action('pre_get_posts', function ($q) {
	if (!is_admin() && $q->is_main_query() && $q->is_search()) $q->set('post_type', 'post');
});


/* Attach bundled, pre-optimised WebP featured images to imported posts (matched by post slug) */
function ksp_attach_images() {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$dir = get_template_directory() . '/assets/img/posts/'; $up = wp_upload_dir(); $n = 0;
	foreach (glob($dir . '*.webp') ?: [] as $file) {
		$slug = basename($file, '.webp');
		$q = get_posts(['name'=>$slug,'post_type'=>'post','post_status'=>'any','numberposts'=>1]);
		if (!$q || has_post_thumbnail($q[0]->ID)) continue;
		$dest = wp_unique_filename($up['path'], $slug . '.webp');
		if (!wp_mkdir_p($up['path']) || !copy($file, $up['path'] . '/' . $dest)) continue;
		$aid = wp_insert_attachment(['post_mime_type'=>'image/webp','post_title'=>$q[0]->post_title,'post_status'=>'inherit'], $up['path'] . '/' . $dest, $q[0]->ID);
		if (is_wp_error($aid) || !$aid) continue;
		update_post_meta($aid, '_wp_attachment_image_alt', $q[0]->post_title);
		wp_update_attachment_metadata($aid, wp_generate_attachment_metadata($aid, $up['path'] . '/' . $dest));
		set_post_thumbnail($q[0]->ID, $aid); $n++;
	}
	return $n;
}
add_action('admin_menu', function () {
	add_management_page('Attach article images', 'Attach article images', 'manage_options', 'ksp-images', function () {
		echo '<div class="wrap"><h1>Attach article images</h1>';
		if (isset($_POST['ksp_run']) && check_admin_referer('ksp_images')) echo '<div class="notice notice-success"><p>Attached optimised WebP images to ' . (int) ksp_attach_images() . ' articles.</p></div>';
		echo '<p>After importing the articles, click below to give each one its optimised WebP featured image (about 30 KB each).</p><form method="post">'; wp_nonce_field('ksp_images'); echo '<p><button class="button button-primary" name="ksp_run" value="1">Attach images now</button></p></form></div>';
	});
});
