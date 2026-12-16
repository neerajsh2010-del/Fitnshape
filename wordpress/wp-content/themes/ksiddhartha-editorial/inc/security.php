<?php
/* Basic security headers (sent by PHP; a host/Cloudflare rule can also add HSTS & CSP). */
if (!defined('ABSPATH')) exit;
add_action('send_headers', function () {
	if (is_admin()) return;
	header('X-Content-Type-Options: nosniff');
	header('X-Frame-Options: SAMEORIGIN');
	header('Referrer-Policy: strict-origin-when-cross-origin');
	header('Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=()');
	if (is_ssl()) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
});
remove_action('wp_head', 'wp_generator');
add_filter('xmlrpc_enabled', '__return_false');
add_filter('the_generator', '__return_empty_string');
