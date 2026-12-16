<?php
/* Contact + newsletter: stored in WordPress admin (never lost), emailed to the site owner, spam-protected without nonces (works with page caching). */
if (!defined('ABSPATH')) exit;

add_action('init', function () {
	register_post_type('ksp_enquiry', ['labels'=>['name'=>'Enquiries','singular_name'=>'Enquiry','menu_name'=>'Enquiries','all_items'=>'All enquiries','not_found'=>'No enquiries yet'],
		'public'=>false,'show_ui'=>true,'menu_position'=>26,'menu_icon'=>'dashicons-email-alt','supports'=>['title','editor'],'capability_type'=>'post','capabilities'=>['create_posts'=>'do_not_allow'],'map_meta_cap'=>true]);
	register_post_type('ksp_subscriber', ['labels'=>['name'=>'Subscribers','singular_name'=>'Subscriber','menu_name'=>'Subscribers','not_found'=>'No subscribers yet'],
		'public'=>false,'show_ui'=>true,'menu_position'=>27,'menu_icon'=>'dashicons-groups','supports'=>['title'],'capability_type'=>'post','capabilities'=>['create_posts'=>'do_not_allow'],'map_meta_cap'=>true]);
});

function ksp_form_token() { $t = time(); return $t . '.' . hash_hmac('sha256', (string) $t, wp_salt('auth')); }
function ksp_token_ok($tok) {
	if (!is_string($tok) || strpos($tok, '.') === false) return false;
	list($t, $sig) = explode('.', $tok, 2);
	if (!ctype_digit($t) || !hash_equals(hash_hmac('sha256', $t, wp_salt('auth')), $sig)) return false;
	$age = time() - (int) $t; return $age >= 3 && $age <= 60 * DAY_IN_SECONDS;
}
function ksp_form_fields($action) {
	echo '<input type="hidden" name="action" value="' . esc_attr($action) . '"><input type="hidden" name="ksp_t" value="' . esc_attr(ksp_form_token()) . '">';
	echo '<input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0">';
}
function ksp_back($anchor, $args) {
	$to = wp_get_referer() ?: home_url('/');
	$to = remove_query_arg(['sent','subscribed','why'], $to);
	wp_safe_redirect(add_query_arg($args, $to) . $anchor); exit;
}
function ksp_rate_limited($key, $max) {
	$k = 'ksp_rl_' . $key . '_' . md5(($_SERVER['REMOTE_ADDR'] ?? '') . wp_salt()); $n = (int) get_transient($k);
	if ($n >= $max) return true; set_transient($k, $n + 1, HOUR_IN_SECONDS); return false;
}

function ksp_handle_contact() {
	if (!empty($_POST['website']) || !ksp_token_ok($_POST['ksp_t'] ?? '')) ksp_back('#contact', ['sent'=>'0','why'=>'spam']);
	$name = sanitize_text_field(wp_unslash($_POST['name'] ?? '')); $email = sanitize_email(wp_unslash($_POST['email'] ?? '')); $msg = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
	if (mb_strlen($name) < 2) ksp_back('#contact', ['sent'=>'0','why'=>'name']);
	if (!is_email($email)) ksp_back('#contact', ['sent'=>'0','why'=>'email']);
	if (mb_strlen($msg) < 10) ksp_back('#contact', ['sent'=>'0','why'=>'message']);
	if (ksp_rate_limited('c', 5)) ksp_back('#contact', ['sent'=>'0','why'=>'rate']);
	$id = wp_insert_post(['post_type'=>'ksp_enquiry','post_status'=>'publish','post_title'=>$name . ' – ' . wp_trim_words($msg, 6, '…'),'post_content'=>$msg]);
	if ($id) { update_post_meta($id, '_ksp_email', $email); update_post_meta($id, '_ksp_name', $name); }
	$to = sanitize_email(get_theme_mod('ksp_email')) ?: get_option('admin_email');
	$sent = wp_mail($to, 'New website enquiry from ' . $name, "Name: $name\nEmail: $email\n\n$msg\n\n— Sent from " . home_url('/'), ['Reply-To: ' . $name . ' <' . $email . '>']);
	if ($id) update_post_meta($id, '_ksp_mailed', $sent ? '1' : '0');
	ksp_back('#contact', ['sent'=>'1']);
}
add_action('admin_post_nopriv_ksp_contact', 'ksp_handle_contact'); add_action('admin_post_ksp_contact', 'ksp_handle_contact');

function ksp_handle_subscribe() {
	if (!empty($_POST['website']) || !ksp_token_ok($_POST['ksp_t'] ?? '')) ksp_back('#newsletter', ['subscribed'=>'0']);
	$email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
	if (!is_email($email)) ksp_back('#newsletter', ['subscribed'=>'0']);
	if (ksp_rate_limited('s', 8)) ksp_back('#newsletter', ['subscribed'=>'0']);
	$exists = get_posts(['post_type'=>'ksp_subscriber','post_status'=>'any','title'=>$email,'numberposts'=>1,'fields'=>'ids']);
	if (!$exists) {
		wp_insert_post(['post_type'=>'ksp_subscriber','post_status'=>'publish','post_title'=>$email]);
		wp_mail(sanitize_email(get_theme_mod('ksp_email')) ?: get_option('admin_email'), 'New newsletter subscriber', $email . ' subscribed on ' . home_url('/'));
	}
	ksp_back('#newsletter', ['subscribed'=>'1']);
}
add_action('admin_post_nopriv_ksp_subscribe', 'ksp_handle_subscribe'); add_action('admin_post_ksp_subscribe', 'ksp_handle_subscribe');

/* Admin: columns + CSV export */
add_filter('manage_ksp_enquiry_posts_columns', fn($c) => ['cb'=>$c['cb'],'title'=>'Enquiry','email'=>'Email','mail'=>'Emailed','date'=>'Date']);
add_action('manage_ksp_enquiry_posts_custom_column', function ($col, $id) {
	if ($col === 'email') { $e = get_post_meta($id, '_ksp_email', true); echo '<a href="mailto:' . esc_attr($e) . '">' . esc_html($e) . '</a>'; }
	if ($col === 'mail') echo get_post_meta($id, '_ksp_mailed', true) === '1' ? '✔' : '✖ (saved here)';
}, 10, 2);
add_action('admin_menu', function () {
	add_submenu_page('edit.php?post_type=ksp_subscriber', 'Export subscribers', 'Export CSV', 'manage_options', 'ksp-export', function () {
		echo '<div class="wrap"><h1>Export subscribers</h1><p><a class="button button-primary" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=ksp_export'), 'ksp_export')) . '">Download CSV</a></p></div>';
	});
});
add_action('admin_post_ksp_export', function () {
	if (!current_user_can('manage_options') || !wp_verify_nonce($_GET['_wpnonce'] ?? '', 'ksp_export')) wp_die('Not allowed');
	header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename=subscribers.csv');
	$o = fopen('php://output', 'w'); fputcsv($o, ['email', 'date']);
	foreach (get_posts(['post_type'=>'ksp_subscriber','post_status'=>'any','numberposts'=>-1]) as $p) fputcsv($o, [$p->post_title, $p->post_date]);
	exit;
});

/* Front-end messages */
function ksp_form_notice($which) {
	$why = ['name'=>'Please enter your name.','email'=>'Please enter a valid email address.','message'=>'Please write a message of at least 10 characters.','rate'=>'Too many attempts — please try again later.','spam'=>'Please wait a moment and try again.'];
	if ($which === 'contact' && isset($_GET['sent'])) {
		$ok = $_GET['sent'] === '1';
		echo '<p role="status" class="notice ' . ($ok ? 'ok' : 'err') . '">' . esc_html($ok ? 'Thank you — your message has been sent. We will reply soon.' : ($why[sanitize_key($_GET['why'] ?? '')] ?? 'Sorry, something went wrong. Please try again.')) . '</p>';
	}
	if ($which === 'news' && isset($_GET['subscribed'])) echo '<p role="status" class="notice ' . ($_GET['subscribed'] === '1' ? 'ok' : 'err') . '">' . ($_GET['subscribed'] === '1' ? 'You are subscribed — thank you!' : 'Please enter a valid email and try again.') . '</p>';
}
