<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Consultation booking: slots -> booking -> Razorpay order -> signature verification -> emails -> reminders.
 * Prices are ALWAYS read server-side from the Service post; the browser never supplies an amount.
 */
class DN_Booking {

	const HOLD_MINUTES = 20; // unpaid bookings hold a slot this long

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'dn_send_reminders', array( __CLASS__, 'send_reminders' ) );
		add_shortcode( 'dn_booking', array( __CLASS__, 'shortcode' ) );
		if ( ! wp_next_scheduled( 'dn_send_reminders' ) ) { wp_schedule_event( time() + 300, 'hourly', 'dn_send_reminders' ); }
	}

	public static function public_config(): array {
		$online = 'razorpay' === DN_Settings::get( 'payment_mode' ) && DN_Settings::get( 'razorpay_key_id' ) && DN_Settings::get( 'razorpay_secret' );
		return array( 'online' => (bool) $online, 'keyId' => $online ? DN_Settings::get( 'razorpay_key_id' ) : '', 'whatsapp' => DN_Settings::get( 'whatsapp' ), 'maxDays' => (int) DN_Settings::get( 'max_days' ), 'brand' => DN_Settings::get( 'brand' ) );
	}

	/* ---------- routes ---------- */

	public static function routes(): void {
		register_rest_route( 'dn/v1', '/slots', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'rest_slots' ),
			'args' => array( 'date' => array( 'required' => true, 'validate_callback' => function ( $v ) { return DN_Logic::valid_date( (string) $v ); } ) ) ) );
		register_rest_route( 'dn/v1', '/booking', array( 'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'rest_create' ) ) );
		register_rest_route( 'dn/v1', '/booking/verify', array( 'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'rest_verify' ) ) );
		register_rest_route( 'dn/v1', '/razorpay-webhook', array( 'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'rest_webhook' ) ) );
	}

	/* ---------- slots ---------- */

	private static function booked_times( string $date ): array {
		$cut = time() - self::HOLD_MINUTES * 60;
		$ids = get_posts( array( 'post_type' => 'dn_booking', 'post_status' => 'any', 'numberposts' => 100, 'fields' => 'ids', 'meta_key' => '_dn_date', 'meta_value' => $date ) );
		$out = array();
		foreach ( $ids as $id ) {
			$st = get_post_meta( $id, '_dn_status', true );
			if ( in_array( $st, array( 'cancelled', 'refunded' ), true ) ) { continue; }
			if ( 'pending' === $st && (int) get_post_meta( $id, '_dn_created', true ) < $cut ) { continue; }
			$out[] = (string) get_post_meta( $id, '_dn_time', true );
		}
		return $out;
	}

	public static function rest_slots( WP_REST_Request $r ) {
		$date = (string) $r->get_param( 'date' );
		$tz   = DN_Settings::get( 'timezone' ) ?: 'Asia/Kolkata';
		$res  = rest_ensure_response( array( 'date' => $date, 'slots' => DN_Logic::slots_for_date( $date, DN_Settings::availability(), self::booked_times( $date ), time(), $tz ) ) );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	/* ---------- helpers ---------- */

	private static function rate_limited( string $bucket, int $max, int $window ): bool {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'dn_rl_' . $bucket . '_' . substr( hash_hmac( 'sha256', $ip, wp_salt() ), 0, 20 ); // IP is hashed, never stored raw
		$n   = (int) get_transient( $key );
		if ( $n >= $max ) { return true; }
		set_transient( $key, $n + 1, $window );
		return false;
	}

	private static function err( string $msg, int $status = 400 ): WP_Error { return new WP_Error( 'dn_error', $msg, array( 'status' => $status ) ); }

	private static function find_service( string $key ): ?array {
		foreach ( DN_Content::services() as $s ) { if ( $s['slug'] === $key || (string) $s['id'] === $key ) { return $s; } }
		return null;
	}

	/* ---------- create ---------- */

	public static function rest_create( WP_REST_Request $r ) {
		$p = $r->get_json_params() ?: $r->get_body_params();
		if ( ! empty( $p['website'] ) ) { return self::err( 'Could not process the request.' ); }               // honeypot
		if ( isset( $p['t'] ) && ( time() - (int) $p['t'] ) < 3 ) { return self::err( 'Please try again.' ); }   // too fast = bot
		if ( self::rate_limited( 'book', 8, HOUR_IN_SECONDS ) ) { return self::err( 'Too many attempts. Please try again later or WhatsApp us.', 429 ); }

		$svc   = self::find_service( sanitize_text_field( (string) ( $p['service'] ?? '' ) ) );
		$date  = sanitize_text_field( (string) ( $p['date'] ?? '' ) );
		$time  = sanitize_text_field( (string) ( $p['time'] ?? '' ) );
		$name  = sanitize_text_field( (string) ( $p['name'] ?? '' ) );
		$email = sanitize_email( (string) ( $p['email'] ?? '' ) );
		$phone = DN_Logic::normalise_phone( sanitize_text_field( (string) ( $p['phone'] ?? '' ) ) );
		$notes = sanitize_textarea_field( (string) ( $p['notes'] ?? '' ) );
		$dob   = sanitize_text_field( (string) ( $p['dob'] ?? '' ) );
		if ( ! $svc ) { return self::err( 'Please choose a service.' ); }
		if ( '' === $name || mb_strlen( $name ) > 100 ) { return self::err( 'Please enter your name.' ); }
		if ( ! is_email( $email ) ) { return self::err( 'Please enter a valid email address.' ); }
		if ( ! DN_Logic::valid_phone( $phone ) ) { return self::err( 'Please enter a valid phone / WhatsApp number.' ); }
		if ( empty( $p['consent'] ) ) { return self::err( 'Please accept the Privacy Policy and Terms to continue.' ); }
		if ( $dob && ! preg_match( '/^\d{2}\/\d{2}\/\d{4}$/', $dob ) ) { $dob = ''; }
		$tz = DN_Settings::get( 'timezone' ) ?: 'Asia/Kolkata';
		$allowed = DN_Logic::slots_for_date( $date, DN_Settings::availability(), self::booked_times( $date ), time(), $tz );
		if ( ! in_array( $time, $allowed, true ) ) { return self::err( 'That slot is no longer available. Please choose another.', 409 ); }

		// Atomic lock: add_option() fails if the row exists.
		$lock = 'dn_lock_' . md5( $date . $time );
		if ( ! add_option( $lock, time(), '', 'no' ) ) {
			if ( (int) get_option( $lock ) < time() - 60 ) { update_option( $lock, time(), 'no' ); } else { return self::err( 'That slot was just taken. Please choose another.', 409 ); }
		}
		$appt = ( new DateTimeImmutable( $date . ' ' . $time . ':00', new DateTimeZone( $tz ) ) )->getTimestamp();
		$id   = wp_insert_post( array( 'post_type' => 'dn_booking', 'post_status' => 'publish', 'post_title' => $name . ' – ' . $svc['title'] . ' – ' . $date . ' ' . $time ), true );
		if ( is_wp_error( $id ) ) { delete_option( $lock ); return self::err( 'Could not save the booking.', 500 ); }
		$token = wp_generate_password( 32, false );
		foreach ( array( '_dn_service_id' => $svc['id'], '_dn_service_name' => $svc['title'], '_dn_date' => $date, '_dn_time' => $time, '_dn_ts' => $appt, '_dn_name' => $name, '_dn_email' => $email, '_dn_phone' => $phone, '_dn_notes' => $notes, '_dn_dob' => $dob, '_dn_amount_inr' => (int) $svc['price'], '_dn_token' => $token, '_dn_created' => time(), '_dn_consent' => 'yes' ) as $k => $v ) { update_post_meta( $id, $k, $v ); }

		$cfg = self::public_config();
		$free = ( 0 === $svc['price'] );
		if ( $free || null === $svc['price'] || ! $cfg['online'] ) {
			update_post_meta( $id, '_dn_status', $free ? 'confirmed' : 'pay_later' );
			delete_option( $lock );
			self::send_emails( $id );
			return rest_ensure_response( array( 'booking_id' => $id, 'mode' => 'offline', 'status' => get_post_meta( $id, '_dn_status', true ), 'message' => $free ? 'Your booking is confirmed.' : 'Your slot is reserved. We will contact you on WhatsApp to confirm and share payment details.' ) );
		}
		update_post_meta( $id, '_dn_status', 'pending' );
		$order = self::razorpay_order( DN_Logic::to_paise( (int) $svc['price'] ), 'dn_' . $id, array( 'booking_id' => (string) $id ) );
		if ( is_wp_error( $order ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'trash' ) ); delete_option( $lock );
			return self::err( 'Payment service is temporarily unavailable. Please try again or WhatsApp us.', 502 );
		}
		update_post_meta( $id, '_dn_order_id', $order['id'] );
		delete_option( $lock );
		return rest_ensure_response( array( 'booking_id' => $id, 'token' => $token, 'mode' => 'razorpay', 'order_id' => $order['id'], 'amount' => (int) $order['amount'], 'currency' => 'INR', 'key_id' => $cfg['keyId'], 'name' => $cfg['brand'], 'description' => $svc['title'], 'prefill' => array( 'name' => $name, 'email' => $email, 'contact' => $phone ) ) );
	}

	private static function razorpay_order( int $paise, string $receipt, array $notes ) {
		$resp = wp_remote_post( 'https://api.razorpay.com/v1/orders', array(
			'timeout' => 20,
			'headers' => array( 'Authorization' => 'Basic ' . base64_encode( DN_Settings::get( 'razorpay_key_id' ) . ':' . DN_Settings::get( 'razorpay_secret' ) ), 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( array( 'amount' => $paise, 'currency' => 'INR', 'receipt' => $receipt, 'notes' => $notes ) ),
		) );
		if ( is_wp_error( $resp ) ) { return $resp; }
		$body = json_decode( wp_remote_retrieve_body( $resp ), true );
		if ( 200 !== wp_remote_retrieve_response_code( $resp ) || empty( $body['id'] ) ) { return new WP_Error( 'dn_rzp', 'Razorpay order failed' ); }
		return $body;
	}

	/* ---------- verify / webhook ---------- */

	public static function rest_verify( WP_REST_Request $r ) {
		$p  = $r->get_json_params() ?: $r->get_body_params();
		$id = (int) ( $p['booking_id'] ?? 0 );
		if ( ! $id || 'dn_booking' !== get_post_type( $id ) ) { return self::err( 'Booking not found.', 404 ); }
		if ( ! hash_equals( (string) get_post_meta( $id, '_dn_token', true ), (string) ( $p['token'] ?? '' ) ) ) { return self::err( 'Not allowed.', 403 ); }
		$oid = sanitize_text_field( (string) ( $p['razorpay_order_id'] ?? '' ) ); $pid = sanitize_text_field( (string) ( $p['razorpay_payment_id'] ?? '' ) ); $sig = sanitize_text_field( (string) ( $p['razorpay_signature'] ?? '' ) );
		if ( $oid !== get_post_meta( $id, '_dn_order_id', true ) ) { return self::err( 'Order mismatch.', 400 ); }
		if ( ! DN_Logic::verify_payment_signature( $oid, $pid, $sig, (string) DN_Settings::get( 'razorpay_secret' ) ) ) { return self::err( 'Payment could not be verified. If money was debited, it will be matched automatically or contact us on WhatsApp.', 400 ); }
		self::mark_paid( $id, $pid );
		return rest_ensure_response( array( 'status' => 'paid', 'message' => 'Payment received. Your consultation is booked – a confirmation email is on its way.' ) );
	}

	public static function rest_webhook( WP_REST_Request $r ) {
		$raw = $r->get_body();
		$sig = (string) $r->get_header( 'x-razorpay-signature' );
		if ( ! DN_Logic::verify_webhook_signature( $raw, $sig, (string) DN_Settings::get( 'razorpay_webhook' ) ) ) { return new WP_REST_Response( array( 'ok' => false ), 400 ); }
		$ev = json_decode( $raw, true );
		if ( 'payment.captured' === ( $ev['event'] ?? '' ) ) {
			$pay = $ev['payload']['payment']['entity'] ?? array();
			$ids = get_posts( array( 'post_type' => 'dn_booking', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_dn_order_id', 'meta_value' => (string) ( $pay['order_id'] ?? '' ) ) );
			if ( $ids ) { self::mark_paid( (int) $ids[0], (string) ( $pay['id'] ?? '' ) ); }
		}
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	private static function mark_paid( int $id, string $payment_id ): void {
		if ( in_array( get_post_meta( $id, '_dn_status', true ), array( 'paid', 'confirmed', 'completed' ), true ) ) { return; } // idempotent
		update_post_meta( $id, '_dn_payment_id', $payment_id );
		update_post_meta( $id, '_dn_status', 'paid' );
		self::send_emails( $id );
	}

	/* ---------- emails & reminders ---------- */

	private static function details( int $id ): string {
		$g = function ( $k ) use ( $id ) { return (string) get_post_meta( $id, $k, true ); };
		return "Service: {$g('_dn_service_name')}\nDate: {$g('_dn_date')}\nTime: {$g('_dn_time')} (" . ( DN_Settings::get( 'timezone' ) ) . ")\nAmount: ₹{$g('_dn_amount_inr')}\nReference: DN-{$id}\n";
	}

	private static function send_emails( int $id ): void {
		$brand = DN_Settings::get( 'brand' ); $to = (string) get_post_meta( $id, '_dn_email', true ); $name = (string) get_post_meta( $id, '_dn_name', true );
		$st = (string) get_post_meta( $id, '_dn_status', true );
		$lead = 'pay_later' === $st ? "Your slot is reserved. We will contact you on WhatsApp to confirm and share payment details.\n\n" : "Your consultation is confirmed.\n\n";
		wp_mail( $to, "[$brand] Booking " . ( 'pay_later' === $st ? 'received' : 'confirmed' ) . " – DN-$id", "Dear $name,\n\n$lead" . self::details( $id ) . "\nNeed to reschedule? Reply to this email or WhatsApp +" . DN_Settings::get( 'whatsapp' ) . ".\n\nNumerology is a traditional belief system and is offered for guidance and self-reflection; it is not a substitute for professional medical, legal, financial or psychological advice.\n\n– $brand\n" . home_url( '/' ) );
		$admin = DN_Settings::get( 'notify_email' ) ?: get_option( 'admin_email' );
		wp_mail( $admin, "[$brand] New booking DN-$id ($st)", self::details( $id ) . "\nClient: $name\nEmail: $to\nPhone: " . get_post_meta( $id, '_dn_phone', true ) . "\nDOB: " . get_post_meta( $id, '_dn_dob', true ) . "\nNotes: " . get_post_meta( $id, '_dn_notes', true ) . "\n\nManage: " . admin_url( 'post.php?post=' . $id . '&action=edit' ) );
	}

	public static function send_reminders(): void {
		$hours = (int) DN_Settings::get( 'reminder_hours' ) ?: 24;
		$ids = get_posts( array( 'post_type' => 'dn_booking', 'post_status' => 'publish', 'numberposts' => 100, 'fields' => 'ids',
			'meta_query' => array( 'relation' => 'AND', array( 'key' => '_dn_ts', 'value' => array( time(), time() + $hours * 3600 ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' ), array( 'key' => '_dn_status', 'value' => array( 'paid', 'confirmed', 'pay_later' ), 'compare' => 'IN' ) ) ) );
		foreach ( $ids as $id ) {
			if ( ! DN_Logic::reminder_due( (int) get_post_meta( $id, '_dn_ts', true ), time(), $hours, (bool) get_post_meta( $id, '_dn_reminded', true ) ) ) { continue; }
			wp_mail( (string) get_post_meta( $id, '_dn_email', true ), '[' . DN_Settings::get( 'brand' ) . '] Reminder: your consultation – DN-' . $id, 'Dear ' . get_post_meta( $id, '_dn_name', true ) . ",\n\nThis is a friendly reminder of your upcoming consultation.\n\n" . self::details( $id ) . "\nWe will connect with you on WhatsApp / phone at the scheduled time.\n\n– " . DN_Settings::get( 'brand' ) );
			update_post_meta( $id, '_dn_reminded', gmdate( 'c' ) );
		}
	}

	/* ---------- form ---------- */

	public static function shortcode(): string {
		wp_enqueue_script( 'dn-forms' );
		$svcs = DN_Content::services();
		if ( ! $svcs ) { return '<p>Services will be available shortly. Please <a href="' . esc_url( 'https://wa.me/' . DN_Settings::get( 'whatsapp' ) ) . '">WhatsApp us</a>.</p>'; }
		$pre = isset( $_GET['service'] ) ? sanitize_title( wp_unslash( $_GET['service'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$o = '';
		foreach ( $svcs as $s ) { $o .= '<option value="' . esc_attr( $s['slug'] ) . '"' . selected( $pre, $s['slug'], false ) . '>' . esc_html( $s['title'] . ( null === $s['price'] ? '' : ( $s['price'] > 0 ? ' – ₹' . number_format_i18n( $s['price'] ) : ' – Free' ) ) ) . '</option>'; }
		return '<form class="dn-booking" data-dn-booking novalidate>'
			. '<fieldset><legend>1. Choose service</legend><div class="dn-field"><label for="dn-b-service">Service</label><select id="dn-b-service" name="service" required>' . $o . '</select></div></fieldset>'
			. '<fieldset><legend>2. Pick a date &amp; time</legend><div class="dn-field"><label for="dn-b-date">Date</label><input id="dn-b-date" type="date" name="date" required></div><div class="dn-slots" role="group" aria-label="Available time slots" data-slots><small class="dn-hint">Select a date to see available times (IST).</small></div><input type="hidden" name="time"></fieldset>'
			. '<fieldset><legend>3. Your details</legend>'
			. '<div class="dn-field"><label for="dn-b-name">Full name</label><input id="dn-b-name" type="text" name="name" required autocomplete="name" maxlength="100"></div>'
			. '<div class="dn-field"><label for="dn-b-email">Email</label><input id="dn-b-email" type="email" name="email" required autocomplete="email"></div>'
			. '<div class="dn-field"><label for="dn-b-phone">WhatsApp / phone</label><input id="dn-b-phone" type="tel" name="phone" required autocomplete="tel" placeholder="+91 …"></div>'
			. '<div class="dn-field"><label for="dn-b-dob">Date of birth (optional)</label><input id="dn-b-dob" type="text" name="dob" inputmode="numeric" placeholder="DD/MM/YYYY" maxlength="10"><small class="dn-hint">Only shared with your numerologist, to prepare for the session.</small></div>'
			. '<div class="dn-field"><label for="dn-b-notes">What would you like guidance on? (optional)</label><textarea id="dn-b-notes" name="notes" rows="3" maxlength="1000"></textarea></div>'
			. '<input class="dn-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true"><input type="hidden" name="t" value="' . esc_attr( (string) time() ) . '">'
			. '<label class="dn-check"><input type="checkbox" name="consent" value="1" required> I agree to the <a href="' . esc_url( DN_Frontend::page_url( 'privacy-policy' ) ) . '" target="_blank" rel="noopener">Privacy Policy</a>, <a href="' . esc_url( DN_Frontend::page_url( 'terms-and-conditions' ) ) . '" target="_blank" rel="noopener">Terms</a> and <a href="' . esc_url( DN_Frontend::page_url( 'refund-and-cancellation-policy' ) ) . '" target="_blank" rel="noopener">Refund Policy</a>.</label></fieldset>'
			. '<button class="dn-btn dn-btn-gold" type="submit">Book &amp; Continue</button><div class="dn-notice" role="status" data-msg hidden></div>'
			. '<p class="dn-hint">Numerology is a traditional belief system offered for guidance and self-reflection. It does not guarantee outcomes.</p></form>';
	}
}
