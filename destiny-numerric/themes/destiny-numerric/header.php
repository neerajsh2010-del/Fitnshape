<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main">Skip to content</a>
<header class="site-header">
	<div class="inner">
		<?php echo dn_logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<button class="nav-toggle" aria-controls="site-nav" aria-expanded="false">Menu</button>
		<nav id="site-nav" class="main-nav" aria-label="Primary">
			<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'fallback_cb' => false, 'depth' => 2 ) ); ?>
		</nav>
	</div>
</header>
<main id="main" class="site-main">
