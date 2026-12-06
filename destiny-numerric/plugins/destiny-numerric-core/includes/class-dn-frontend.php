<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Public side: assets, shortcodes, WhatsApp button, GA4, schema, breadcrumbs. */
class DN_Frontend {

	private static $needs_calc = false;
	private static $faq_schema = array();

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 5 );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ) );
		foreach ( array( 'calculator', 'services', 'testimonials', 'faq', 'breadcrumbs', 'newsletter', 'latest_posts', 'blog_search', 'hero', 'tools', 'founder', 'contact_details' ) as $sc ) {
			add_shortcode( 'dn_' . $sc, array( __CLASS__, 'sc_' . $sc ) );
		}
	}

	/* ---------- data ---------- */

	public static function interpretations(): array {
		$json = file_get_contents( DN_DIR . 'data/interpretations.json' );
		$data = $json ? json_decode( $json, true ) : array();
		$data = is_array( $data ) ? $data : array();
		$over = json_decode( (string) DN_Settings::get( 'interp_override' ), true );
		if ( is_array( $over ) ) { $data = array_replace_recursive( $data, $over ); }
		return $data;
	}

	public static function page_url( string $slug ): string {
		$p = get_page_by_path( $slug );
		return $p ? get_permalink( $p ) : home_url( '/' . $slug . '/' );
	}

	/* ---------- assets ---------- */

	public static function register_assets(): void {
		wp_register_style( 'dn', DN_URL . 'assets/css/dn.css', array(), DN_VERSION );
		wp_register_script( 'dn-engine', DN_URL . 'assets/js/dn-engine.js', array(), DN_VERSION, true );
		wp_register_script( 'dn-ui', DN_URL . 'assets/js/dn-ui.js', array( 'dn-engine' ), DN_VERSION, true );
		wp_register_script( 'dn-forms', DN_URL . 'assets/js/dn-forms.js', array(), DN_VERSION, true );
		wp_enqueue_style( 'dn' ); // small; used site-wide for sections/buttons
		wp_enqueue_script( 'dn-forms' );
		wp_localize_script( 'dn-forms', 'DN_FORMS', array(
			'rest'  => esc_url_raw( rest_url( 'dn/v1/' ) ),
			'nonce' => wp_create_nonce( 'wp_rest' ),
			'booking' => DN_Booking::public_config(),
		) );
	}

	private static function enqueue_calc(): void {
		if ( self::$needs_calc ) { return; }
		self::$needs_calc = true;
		wp_enqueue_script( 'dn-ui' );
		$s = DN_Settings::all();
		wp_add_inline_script( 'dn-engine', 'window.DN_CONFIG=' . wp_json_encode( array(
			'siteName'      => $s['brand'],
			'siteUrl'       => home_url( '/' ),
			'bookingUrl'    => self::page_url( 'book-a-consultation' ),
			'paidReportUrl' => $s['paid_report_url'],
			'interp'        => self::interpretations(),
		), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
	}

	/* ---------- head / footer ---------- */

	private static function seo_plugin_active(): bool {
		return defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) || defined( 'AIOSEO_VERSION' );
	}

	public static function head(): void {
		$ga = DN_Settings::get( 'ga4_id' );
		if ( $ga ) {
			printf( '<script async src="https://www.googletagmanager.com/gtag/js?id=%1$s"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("js",new Date());gtag("config","%1$s",{anonymize_ip:true});</script>' . "\n", esc_attr( $ga ) );
		}
		if ( self::seo_plugin_active() ) { return; } // Rank Math/Yoast emit Organization, Person, Article & breadcrumb schema.
		$s = DN_Settings::all(); $graph = array();
		$same = array_values( array_filter( preg_split( '/\R/', (string) $s['social_links'] ) ) );
		if ( is_front_page() ) {
			$graph[] = array_filter( array( '@type' => 'Organization', '@id' => home_url( '/#org' ), 'name' => $s['brand'], 'url' => home_url( '/' ), 'email' => $s['email'], 'telephone' => $s['phone_display'], 'sameAs' => $same ?: null ) );
			$graph[] = array_filter( array( '@type' => 'Person', '@id' => home_url( '/#founder' ), 'name' => $s['founder'], 'jobTitle' => $s['founder_title'], 'worksFor' => array( '@id' => home_url( '/#org' ) ), 'image' => $s['founder_image'] ?: null, 'sameAs' => $same ?: null ) );
			$graph[] = array( '@type' => 'WebSite', '@id' => home_url( '/#site' ), 'url' => home_url( '/' ), 'name' => $s['brand'], 'publisher' => array( '@id' => home_url( '/#org' ) ) );
		}
		if ( is_singular( 'post' ) ) {
			$p = get_post();
			$graph[] = array_filter( array( '@type' => 'Article', 'headline' => get_the_title( $p ), 'datePublished' => get_the_date( 'c', $p ), 'dateModified' => get_the_modified_date( 'c', $p ), 'author' => array( '@type' => 'Person', 'name' => get_the_author_meta( 'display_name', $p->post_author ) ), 'publisher' => array( '@id' => home_url( '/#org' ) ), 'image' => get_the_post_thumbnail_url( $p, 'large' ) ?: null, 'mainEntityOfPage' => get_permalink( $p ) ) );
		}
		$crumbs = self::crumbs();
		if ( count( $crumbs ) > 1 ) {
			$items = array(); foreach ( $crumbs as $i => $c ) { $items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1] ); }
			$graph[] = array( '@type' => 'BreadcrumbList', 'itemListElement' => $items );
		}
		if ( $graph ) { echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n"; }
	}

	public static function footer(): void {
		$wa = DN_Settings::get( 'whatsapp' );
		if ( $wa ) {
			$msg = rawurlencode( 'Hello Destiny Numerric, I would like to know more about a numerology consultation.' );
			printf( '<a class="dn-wa dn-noprint" href="%s" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3C9 3 3.4 8.6 3.4 15.5c0 2.4.7 4.7 1.9 6.6L3 29l7.1-2.2a12.500 12.500 0 0 0 5.900 1.500c6.900 0 12.600-5.600 12.600-12.500S22.900 3 16 3zm0 22.700c-1.900 0-3.700-.5-5.300-1.500l-.4-.2-4.200 1.300 1.400-4-.3-.4a10.200 10.200 0 0 1-1.600-5.400C5.600 9.900 10.300 5.300 16 5.300s10.400 4.600 10.400 10.200S21.700 25.700 16 25.700zm5.700-7.600c-.3-.2-1.800-.9-2.100-1s-.5-.2-.7.200-.8 1-.9 1.200-.3.200-.6.100a8.300 8.300 0 0 1-4.100-3.600c-.3-.5.300-.5.900-1.600.1-.2 0-.4 0-.5l-1-2.300c-.2-.6-.5-.5-.7-.5h-.6a1.200 1.200 0 0 0-.9.400 3.700 3.700 0 0 0-1.100 2.700c0 1.600 1.200 3.200 1.300 3.400s2.300 3.500 5.500 4.900c2 .8 2.800.9 3.800.7.600-.1 1.800-.7 2.100-1.500s.3-1.400.2-1.500-.3-.2-.6-.4z"/></svg></a>', esc_url( 'https://wa.me/' . $wa . '?text=' . $msg ) );
		}
		if ( self::$faq_schema ) {
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => self::$faq_schema ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>';
		}
	}

	/* ---------- breadcrumbs ---------- */

	private static function crumbs(): array {
		if ( is_front_page() ) { return array(); }
		$c = array( array( 'Home', home_url( '/' ) ) );
		if ( is_singular() ) {
			$p = get_post();
			if ( 'post' === $p->post_type ) { $c[] = array( 'Numerology Blog', self::page_url( 'blog' ) ); $cat = get_the_category( $p->ID ); if ( $cat ) { $c[] = array( $cat[0]->name, get_category_link( $cat[0] ) ); } }
			foreach ( array_reverse( get_post_ancestors( $p ) ) as $aid ) { $c[] = array( get_the_title( $aid ), get_permalink( $aid ) ); }
			$c[] = array( get_the_title( $p ), get_permalink( $p ) );
		} elseif ( is_category() || is_tag() ) { $c[] = array( 'Numerology Blog', self::page_url( 'blog' ) ); $c[] = array( single_term_title( '', false ), '' ); }
		elseif ( is_search() ) { $c[] = array( 'Search results', '' ); }
		elseif ( is_404() ) { $c[] = array( 'Page not found', '' ); }
		return $c;
	}

	public static function sc_breadcrumbs(): string {
		$c = self::crumbs(); if ( count( $c ) < 2 ) { return ''; }
		$out = '<nav class="dn-breadcrumbs" aria-label="Breadcrumb">';
		foreach ( $c as $i => $item ) {
			$last = $i === count( $c ) - 1;
			$out .= $last || ! $item[1] ? '<span aria-current="page">' . esc_html( $item[0] ) . '</span>' : '<a href="' . esc_url( $item[1] ) . '">' . esc_html( $item[0] ) . '</a><span aria-hidden="true">›</span>';
		}
		return $out . '</nav>';
	}

	/* ---------- shortcodes ---------- */

	public static function sc_calculator( $atts ): string {
		$a = shortcode_atts( array( 'module' => 'all' ), $atts, 'dn_calculator' );
		$m = in_array( $a['module'], array( 'all', 'driver', 'conductor', 'kua', 'name', 'loshu' ), true ) ? $a['module'] : 'all';
		self::enqueue_calc();
		return '<div class="dn-calc" data-dn-calculator data-module="' . esc_attr( $m ) . '"><noscript><p>The numerology calculators need JavaScript. Please enable it, or <a href="' . esc_url( self::page_url( 'book-a-consultation' ) ) . '">book a consultation</a>.</p></noscript></div>';
	}

	/** Optional section heading, only rendered when there is content (no empty sections on the page). */
	private static function wrap( string $heading, string $html ): string {
		return '' === $heading ? $html : '<section class="dn-section"><div class="dn-wrap"><h2 class="dn-title dn-center">' . esc_html( $heading ) . '</h2>' . $html . '</div></section>';
	}

	public static function sc_services( $atts ): string {
		$a = shortcode_atts( array( 'limit' => 12 ), $atts, 'dn_services' );
		$list = array_slice( DN_Content::services(), 0, max( 1, (int) $a['limit'] ) );
		if ( ! $list ) { return ''; }
		$book = self::page_url( 'book-a-consultation' );
		$out = '<div class="dn-grid-cards">';
		foreach ( $list as $s ) {
			$out .= '<article class="dn-card"><span class="dn-icon" aria-hidden="true">' . esc_html( $s['icon'] ?: '✦' ) . '</span><h3>' . esc_html( $s['title'] ) . '</h3><p>' . esc_html( $s['excerpt'] ) . '</p>'
				. ( ( $s['price'] ?? 0 ) > 0 ? '<p class="dn-price">₹' . esc_html( number_format_i18n( $s['price'] ) ) . '</p>' : '' )
				. '<a class="dn-btn dn-btn-gold" href="' . esc_url( add_query_arg( 'service', $s['slug'], $book ) ) . '">Book Now</a></article>';
		}
		return $out . '</div>';
	}

	public static function sc_testimonials( $atts ): string {
		$a = shortcode_atts( array( 'limit' => 6, 'heading' => '' ), $atts, 'dn_testimonials' );
		$q = get_posts( array( 'post_type' => 'dn_testimonial', 'post_status' => 'publish', 'numberposts' => max( 1, (int) $a['limit'] ), 'meta_key' => '_dn_consent', 'meta_value' => '1' ) );
		if ( ! $q ) { return ''; } // Nothing is shown until genuine, consented reviews exist.
		$out = '<div class="dn-grid-cards">';
		foreach ( $q as $t ) {
			$out .= '<figure class="dn-card dn-testimonial"><blockquote>' . wp_kses_post( wpautop( $t->post_content ) ) . '</blockquote><cite>' . esc_html( $t->post_title ) . ( get_post_meta( $t->ID, '_dn_role', true ) ? ' · ' . esc_html( get_post_meta( $t->ID, '_dn_role', true ) ) : '' ) . '</cite></figure>';
		}
		return self::wrap( $a['heading'], $out . '</div>' );
	}

	public static function sc_faq( $atts ): string {
		$a = shortcode_atts( array( 'limit' => 30, 'schema' => 'yes' ), $atts, 'dn_faq' );
		$q = get_posts( array( 'post_type' => 'dn_faq', 'post_status' => 'publish', 'numberposts' => max( 1, (int) $a['limit'] ), 'orderby' => 'menu_order', 'order' => 'ASC' ) );
		if ( ! $q ) { return ''; }
		$out = '<div class="dn-faq">';
		foreach ( $q as $f ) {
			$out .= '<details><summary>' . esc_html( $f->post_title ) . '</summary><div>' . wp_kses_post( wpautop( $f->post_content ) ) . '</div></details>';
			if ( 'yes' === $a['schema'] ) { self::$faq_schema[] = array( '@type' => 'Question', 'name' => wp_strip_all_tags( $f->post_title ), 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $f->post_content ) ) ); }
		}
		return $out . '</div>'; // schema matches visible content only, per Google's FAQ guidelines
	}

	public static function sc_newsletter(): string {
		return '<form class="dn-newsletter" data-dn-form="newsletter" novalidate><label class="screen-reader-text" for="dn-nl-email">Email</label><input id="dn-nl-email" type="email" name="email" placeholder="Your email address" required autocomplete="email"><input class="dn-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true"><input type="hidden" name="t" value="' . esc_attr( (string) time() ) . '"><button class="dn-btn dn-btn-gold" type="submit">Subscribe</button><p class="dn-hint" style="flex-basis:100%">By subscribing you agree to receive occasional numerology articles. Unsubscribe any time. See our <a href="' . esc_url( self::page_url( 'privacy-policy' ) ) . '">Privacy Policy</a>.</p><p class="dn-form-msg" role="status" style="flex-basis:100%"></p></form>';
	}

	public static function sc_latest_posts( $atts ): string {
		$a = shortcode_atts( array( 'count' => 3, 'heading' => '' ), $atts, 'dn_latest_posts' );
		$q = new WP_Query( array( 'posts_per_page' => max( 1, min( 12, (int) $a['count'] ) ), 'ignore_sticky_posts' => true, 'no_found_rows' => true ) );
		if ( ! $q->have_posts() ) { return ''; }
		$out = '<div class="dn-grid-cards">';
		while ( $q->have_posts() ) { $q->the_post();
			$cat = get_the_category();
			$out .= '<article class="dn-card">' . ( has_post_thumbnail() ? '<a href="' . esc_url( get_permalink() ) . '">' . get_the_post_thumbnail( null, 'medium_large', array( 'loading' => 'lazy' ) ) . '</a>' : '' )
				. ( $cat ? '<span class="dn-eyebrow">' . esc_html( $cat[0]->name ) . '</span>' : '' ) . '<h3><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></h3><p>' . esc_html( wp_trim_words( get_the_excerpt(), 22 ) ) . '</p><a class="dn-btn dn-btn-outline" href="' . esc_url( get_permalink() ) . '">Read more</a></article>';
		}
		wp_reset_postdata();
		return self::wrap( $a['heading'], $out . '</div>' );
	}

	public static function sc_blog_search(): string { return get_search_form( array( 'echo' => false ) ); }

	public static function sc_founder( $atts ): string {
		$img = DN_Settings::get( 'founder_image' ); $n = DN_Settings::get( 'founder' );
		return $img ? '<img src="' . esc_url( $img ) . '" alt="' . esc_attr( $n . ', ' . DN_Settings::get( 'founder_title' ) ) . '" width="420" height="520" loading="lazy" decoding="async">' : '';
	}

	public static function sc_contact_details(): string {
		$s = DN_Settings::all();
		return '<ul class="dn-list"><li>WhatsApp / Phone: <a href="' . esc_url( 'https://wa.me/' . $s['whatsapp'] ) . '">' . esc_html( $s['phone_display'] ) . '</a></li><li>Email: <a href="mailto:' . esc_attr( antispambot( $s['email'] ) ) . '">' . esc_html( antispambot( $s['email'] ) ) . '</a></li><li>Website: <a href="' . esc_url( home_url( '/' ) ) . '">www.destinynumerric.com</a></li></ul>';
	}

	public static function sc_tools(): string {
		$tools = array( array( 'Driver Number Calculator', 'driver-number', 'Your day of birth reveals your Driver Number.', '1' ), array( 'Conductor Number Calculator', 'conductor-number', 'Add every digit of your birth date.', '2' ), array( 'Kua Number Calculator', 'kua-number', 'Feng Shui Kua number & directions.', '3' ), array( 'Chaldean Name Number Calculator', 'name-numerology', 'Compound & root number of any name.', '4' ), array( 'Lo Shu Grid Calculator', 'lo-shu-grid-calculator', 'Present, missing and repeated numbers.', '5' ), array( 'Missing Numbers Analysis', 'missing-numbers-analysis', 'See which numbers your chart lacks.', '6' ) );
		$out = '<div class="dn-grid-cards">';
		foreach ( $tools as $t ) { $out .= '<a class="dn-card" style="text-decoration:none;color:inherit" href="' . esc_url( self::page_url( $t[1] ) ) . '"><span class="dn-icon" aria-hidden="true">' . esc_html( $t[3] ) . '</span><h3>' . esc_html( $t[0] ) . '</h3><p>' . esc_html( $t[2] ) . '</p><span class="dn-btn dn-btn-outline">Calculate – Free</span></a>'; }
		return $out . '</div>';
	}

	public static function sc_hero(): string {
		$s = DN_Settings::all();
		$img = DN_Settings::get( 'founder_image' );
		return '<section class="dn-hero"><div class="dn-wrap dn-hero-grid"><div><span class="dn-eyebrow">' . esc_html( $s['tagline'] ) . '</span>'
			. '<h1>Unlock the Power of Numbers. Discover Your Destiny.</h1><p>Explore the science and principles of Chaldean Numerology to understand your birth numbers, name vibrations and personal numerology profile.</p>'
			. '<p><a class="dn-btn dn-btn-gold" href="' . esc_url( self::page_url( 'numerology-calculator' ) ) . '">Calculate Your Numbers – FREE</a> <a class="dn-btn dn-btn-outline" href="' . esc_url( self::page_url( 'book-a-consultation' ) ) . '">Book Personal Consultation</a></p></div>'
			. ( $img ? '<div class="dn-hero-photo">' . self::sc_founder( array() ) . '</div>' : '' ) . '</div></section>';
	}
}
