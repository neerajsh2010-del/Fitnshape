<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Graceful fallback if the Destiny Numerric Core plugin is inactive (keeps the site from fatalling).
if ( ! class_exists( 'DN_Settings' ) ) {
	class DN_Settings { public static function get( $k ) { $d = array( 'brand' => 'Destiny Numerric', 'tagline' => '', 'whatsapp' => '919212109360', 'phone_display' => '+91 9212109360', 'email' => 'info@destinynumerric.com', 'founder' => 'Neeraj Kr Sharrma', 'founder_title' => 'Professional & Certified Numerologist' ); return $d[ $k ] ?? ''; } }
	class DN_Frontend { public static function page_url( $s ) { return home_url( '/' . $s . '/' ); } }
	add_action( 'admin_notices', function () { echo '<div class="notice notice-error"><p>Please activate the <strong>Destiny Numerric Core</strong> plugin.</p></div>'; } );
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 300, 'flex-width' => true ) );
	add_image_size( 'dn-card', 640, 400, true );
	register_nav_menus( array( 'primary' => 'Primary Menu', 'footer' => 'Footer Menu' ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'dn-theme', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
	wp_add_inline_script( 'dn-forms', "document.addEventListener('DOMContentLoaded',function(){var b=document.querySelector('.nav-toggle'),n=document.getElementById('site-nav');if(!b||!n)return;b.addEventListener('click',function(){var o=n.classList.toggle('is-open');b.setAttribute('aria-expanded',o)})});" );
} );

/** Security hardening that is safe on any host. */
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'the_generator', '__return_empty_string' );
add_action( 'send_headers', function () {
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
} );
add_filter( 'rest_endpoints', function ( $e ) { // do not expose the user list to anonymous visitors (username enumeration)
	if ( ! is_user_logged_in() ) { unset( $e['/wp/v2/users'], $e['/wp/v2/users/(?P<id>[\d]+)'] ); }
	return $e;
} );
add_action( 'template_redirect', function () { if ( is_author() ) { wp_safe_redirect( home_url( '/' ), 301 ); exit; } } );

function dn_reading_time( $post = null ): int {
	return max( 1, (int) ceil( str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $post ) ) ) / 200 ) );
}

function dn_logo(): string {
	if ( has_custom_logo() ) { return get_custom_logo(); }
	return '<a class="site-logo" href="' . esc_url( home_url( '/' ) ) . '" aria-label="' . esc_attr( get_bloginfo( 'name' ) ) . ' home"><img src="' . esc_url( get_theme_file_uri( 'assets/logo.png' ) ) . '" alt="Destiny Numerric logo" width="230" height="46" decoding="async"></a>';
}
