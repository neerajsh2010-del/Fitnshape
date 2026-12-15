<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0a1b4a">
<script>document.documentElement.classList.add('js')</script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php esc_html_e('Skip to content','ksp'); ?></a>
<div class="progress" id="progress"></div>
<header class="site-header" id="hdr">
<div class="wrap hdr">
	<a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php bloginfo('name'); ?>">
		<?php if (has_custom_logo()) the_custom_logo(); else echo 'K.<span>Siddhartha</span>'; ?>
	</a>
	<button class="menu-btn" id="menuBtn" aria-label="Menu" aria-expanded="false"><i></i><i></i><i></i></button>
	<nav class="nav" aria-label="Primary">
		<?php wp_nav_menu(['theme_location'=>'primary','container'=>false,'fallback_cb'=>'ksp_menu_fallback','depth'=>1]); ?>
	</nav>
</div>
</header>
<main id="main">
