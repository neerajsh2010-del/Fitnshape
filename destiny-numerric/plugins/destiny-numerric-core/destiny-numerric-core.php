<?php
/**
 * Plugin Name:       Destiny Numerric Core
 * Description:       Chaldean numerology calculators (Driver, Conductor, Kua, Name, Lo Shu), consultation booking with Razorpay, services, testimonials, FAQs, leads, SEO schema, WhatsApp button and one-click site setup for destinynumerric.com.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Destiny Numerric
 * Text Domain:       destiny-numerric
 * License:           GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'DN_VERSION', '1.0.0' );
define( 'DN_FILE', __FILE__ );
define( 'DN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DN_URL', plugin_dir_url( __FILE__ ) );

require_once DN_DIR . 'includes/class-dn-logic.php';
require_once DN_DIR . 'includes/class-dn-settings.php';
require_once DN_DIR . 'includes/class-dn-content.php';
require_once DN_DIR . 'includes/class-dn-frontend.php';
require_once DN_DIR . 'includes/class-dn-booking.php';
require_once DN_DIR . 'includes/class-dn-forms.php';
require_once DN_DIR . 'includes/class-dn-seeder.php';

add_action( 'plugins_loaded', function () {
	DN_Settings::init();
	DN_Content::init();
	DN_Frontend::init();
	DN_Booking::init();
	DN_Forms::init();
	DN_Seeder::init();
} );

register_activation_hook( __FILE__, function () {
	DN_Content::register_types();
	DN_Seeder::run( false );
	if ( ! wp_next_scheduled( 'dn_send_reminders' ) ) {
		wp_schedule_event( time() + 300, 'hourly', 'dn_send_reminders' );
	}
	flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'dn_send_reminders' );
	flush_rewrite_rules();
} );
