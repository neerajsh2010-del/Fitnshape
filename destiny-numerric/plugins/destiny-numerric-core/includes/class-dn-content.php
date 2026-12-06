<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Custom post types + meta boxes + admin dashboards (services, testimonials, FAQs, bookings, leads). */
class DN_Content {

	const STATUSES = array( 'pending' => 'Awaiting payment', 'paid' => 'Paid', 'pay_later' => 'Pay later (confirm via WhatsApp)', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded' );

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_types' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'manage_dn_booking_posts_columns', array( __CLASS__, 'booking_cols' ) );
		add_action( 'manage_dn_booking_posts_custom_column', array( __CLASS__, 'booking_col' ), 10, 2 );
		add_filter( 'manage_dn_service_posts_columns', function ( $c ) { return array( 'cb' => $c['cb'], 'title' => 'Service', 'dn_price' => 'Price (₹)', 'date' => 'Date' ); } );
		add_action( 'manage_dn_service_posts_custom_column', function ( $col, $id ) { if ( 'dn_price' === $col ) { echo esc_html( get_post_meta( $id, '_dn_price', true ) ); } }, 10, 2 );
		add_filter( 'manage_dn_lead_posts_columns', function ( $c ) { return array( 'cb' => $c['cb'], 'title' => 'Lead', 'dn_kind' => 'Type', 'dn_contact' => 'Contact', 'date' => 'Date' ); } );
		add_action( 'manage_dn_lead_posts_custom_column', function ( $col, $id ) {
			if ( 'dn_kind' === $col ) { echo esc_html( get_post_meta( $id, '_dn_kind', true ) ); }
			if ( 'dn_contact' === $col ) { echo esc_html( get_post_meta( $id, '_dn_email', true ) . ' ' . get_post_meta( $id, '_dn_phone', true ) ); }
		}, 10, 2 );
	}

	public static function register_types(): void {
		$common = array( 'public' => false, 'show_ui' => true, 'show_in_menu' => 'destiny-numerric', 'show_in_rest' => false, 'has_archive' => false, 'capability_type' => 'post', 'map_meta_cap' => true );
		register_post_type( 'dn_service', array_merge( $common, array( 'labels' => array( 'name' => 'Services', 'singular_name' => 'Service', 'add_new_item' => 'Add Service', 'menu_name' => 'Services & Prices' ), 'supports' => array( 'title', 'editor', 'excerpt', 'page-attributes' ) ) ) );
		register_post_type( 'dn_testimonial', array_merge( $common, array( 'labels' => array( 'name' => 'Testimonials', 'singular_name' => 'Testimonial', 'add_new_item' => 'Add Testimonial' ), 'supports' => array( 'title', 'editor', 'thumbnail' ) ) ) );
		register_post_type( 'dn_faq', array_merge( $common, array( 'labels' => array( 'name' => 'FAQs', 'singular_name' => 'FAQ', 'add_new_item' => 'Add FAQ' ), 'supports' => array( 'title', 'editor', 'page-attributes' ) ) ) );
		$private = array( 'public' => false, 'show_ui' => true, 'show_in_menu' => 'destiny-numerric', 'supports' => array( 'title' ), 'capability_type' => 'post', 'map_meta_cap' => true, 'show_in_rest' => false );
		register_post_type( 'dn_booking', array_merge( $private, array( 'labels' => array( 'name' => 'Bookings', 'singular_name' => 'Booking', 'menu_name' => 'Bookings' ), 'capabilities' => array( 'create_posts' => 'do_not_allow' ) ) ) );
		register_post_type( 'dn_lead', array_merge( $private, array( 'labels' => array( 'name' => 'Leads & Enquiries', 'singular_name' => 'Lead' ), 'capabilities' => array( 'create_posts' => 'do_not_allow' ) ) ) );
	}

	public static function meta_boxes(): void {
		add_meta_box( 'dn_service', 'Service details', array( __CLASS__, 'box_service' ), 'dn_service', 'side' );
		add_meta_box( 'dn_testi', 'Testimonial details', array( __CLASS__, 'box_testimonial' ), 'dn_testimonial', 'side' );
		add_meta_box( 'dn_booking', 'Booking details', array( __CLASS__, 'box_booking' ), 'dn_booking', 'normal' );
		add_meta_box( 'dn_lead', 'Lead details', array( __CLASS__, 'box_lead' ), 'dn_lead', 'normal' );
	}

	public static function box_service( $post ): void {
		wp_nonce_field( 'dn_save_meta', 'dn_meta_nonce' );
		printf( '<p><label>Price (₹, inclusive of taxes) &ndash; leave blank for "price on request", 0 = free<br><input type="number" min="0" step="1" name="dn_price" value="%s" style="width:100%%"></label></p>', esc_attr( get_post_meta( $post->ID, '_dn_price', true ) ) );
		printf( '<p><label>Short icon text / emoji<br><input type="text" name="dn_icon" maxlength="4" value="%s" style="width:100%%"></label></p>', esc_attr( get_post_meta( $post->ID, '_dn_icon', true ) ) );
		echo '<p class="description">Title = service name, Excerpt = short description shown on cards, Menu order = display order.</p>';
	}

	public static function box_testimonial( $post ): void {
		wp_nonce_field( 'dn_save_meta', 'dn_meta_nonce' );
		printf( '<p><label>Client name &amp; city<br><input type="text" name="dn_role" value="%s" style="width:100%%"></label></p>', esc_attr( get_post_meta( $post->ID, '_dn_role', true ) ) );
		printf( '<p><label><input type="checkbox" name="dn_consent" value="1"%s> I confirm this is a genuine review and the client agreed to its publication.</label></p>', checked( get_post_meta( $post->ID, '_dn_consent', true ), '1', false ) );
		echo '<p class="description">Only testimonials with this box ticked are shown on the website.</p>';
	}

	public static function box_booking( $post ): void {
		wp_nonce_field( 'dn_save_meta', 'dn_meta_nonce' );
		$m = function ( $k ) use ( $post ) { return get_post_meta( $post->ID, $k, true ); };
		$wa = DN_Logic::wa_digits( (string) $m( '_dn_phone' ) );
		echo '<table class="widefat striped"><tbody>';
		foreach ( array( 'Service' => '_dn_service_name', 'Date' => '_dn_date', 'Time' => '_dn_time', 'Name' => '_dn_name', 'Email' => '_dn_email', 'Phone' => '_dn_phone', 'Notes' => '_dn_notes', 'Amount (₹)' => '_dn_amount_inr', 'Razorpay order' => '_dn_order_id', 'Razorpay payment' => '_dn_payment_id', 'Reminder sent' => '_dn_reminded' ) as $l => $k ) {
			printf( '<tr><th style="width:170px">%s</th><td>%s</td></tr>', esc_html( $l ), esc_html( (string) $m( $k ) ) );
		}
		echo '</tbody></table>';
		if ( $wa ) { printf( '<p><a class="button" target="_blank" rel="noopener" href="%s">Message on WhatsApp</a></p>', esc_url( 'https://wa.me/' . $wa ) ); }
		echo '<p><label><strong>Status</strong> <select name="dn_status">';
		foreach ( self::STATUSES as $k => $l ) { printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $m( '_dn_status' ), $k, false ), esc_html( $l ) ); }
		echo '</select></label></p><p class="description">Changing status to "Confirmed" does not email the client automatically; use the WhatsApp button or email them.</p>';
	}

	public static function box_lead( $post ): void {
		echo '<table class="widefat striped"><tbody>';
		foreach ( array( 'Type' => '_dn_kind', 'Name' => '_dn_name', 'Email' => '_dn_email', 'Phone' => '_dn_phone', 'Interest' => '_dn_interest', 'Message' => '_dn_message', 'Consent given' => '_dn_consent' ) as $l => $k ) {
			printf( '<tr><th style="width:170px">%s</th><td>%s</td></tr>', esc_html( $l ), esc_html( (string) get_post_meta( $post->ID, $k, true ) ) );
		}
		echo '</tbody></table>';
	}

	public static function save( int $post_id, $post ): void {
		if ( ! isset( $_POST['dn_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dn_meta_nonce'] ) ), 'dn_save_meta' ) ) { return; }
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
		if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }
		switch ( $post->post_type ) {
			case 'dn_service':
				update_post_meta( $post_id, '_dn_price', ( isset( $_POST['dn_price'] ) && '' !== trim( (string) $_POST['dn_price'] ) ) ? (string) max( 0, (int) $_POST['dn_price'] ) : '' );
				update_post_meta( $post_id, '_dn_icon', isset( $_POST['dn_icon'] ) ? sanitize_text_field( wp_unslash( $_POST['dn_icon'] ) ) : '' );
				break;
			case 'dn_testimonial':
				update_post_meta( $post_id, '_dn_role', isset( $_POST['dn_role'] ) ? sanitize_text_field( wp_unslash( $_POST['dn_role'] ) ) : '' );
				update_post_meta( $post_id, '_dn_consent', ! empty( $_POST['dn_consent'] ) ? '1' : '0' );
				break;
			case 'dn_booking':
				$st = isset( $_POST['dn_status'] ) ? sanitize_key( wp_unslash( $_POST['dn_status'] ) ) : '';
				if ( isset( self::STATUSES[ $st ] ) ) { update_post_meta( $post_id, '_dn_status', $st ); }
				break;
		}
	}

	public static function booking_cols( $c ): array {
		return array( 'cb' => $c['cb'], 'title' => 'Booking', 'dn_service' => 'Service', 'dn_when' => 'Appointment', 'dn_contact' => 'Client', 'dn_status' => 'Status', 'date' => 'Created' );
	}
	public static function booking_col( $col, $id ): void {
		switch ( $col ) {
			case 'dn_service': echo esc_html( get_post_meta( $id, '_dn_service_name', true ) ); break;
			case 'dn_when': echo esc_html( get_post_meta( $id, '_dn_date', true ) . ' ' . get_post_meta( $id, '_dn_time', true ) ); break;
			case 'dn_contact': echo esc_html( get_post_meta( $id, '_dn_name', true ) . ' · ' . get_post_meta( $id, '_dn_phone', true ) ); break;
			case 'dn_status': $s = get_post_meta( $id, '_dn_status', true ); echo esc_html( self::STATUSES[ $s ] ?? $s ); break;
		}
	}

	/** Published services (ordered), with price. */
	public static function services(): array {
		$q = get_posts( array( 'post_type' => 'dn_service', 'post_status' => 'publish', 'numberposts' => 50, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
		return array_map( function ( $p ) {
			return array( 'id' => $p->ID, 'slug' => $p->post_name, 'title' => $p->post_title, 'excerpt' => $p->post_excerpt ?: wp_trim_words( $p->post_content, 28 ), 'price' => '' === (string) get_post_meta( $p->ID, '_dn_price', true ) ? null : (int) get_post_meta( $p->ID, '_dn_price', true ), 'icon' => (string) get_post_meta( $p->ID, '_dn_icon', true ) );
		}, $q );
	}
}
