<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Contact / enquiry / newsletter forms -> stored as leads + emailed to the owner. Spam: honeypot, timing, rate limit. */
class DN_Forms {

	public static function init(): void {
		add_action( 'rest_api_init', function () {
			register_rest_route( 'dn/v1', '/lead', array( 'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'rest_lead' ) ) );
		} );
		add_shortcode( 'dn_contact_form', array( __CLASS__, 'shortcode' ) );
	}

	public static function rest_lead( WP_REST_Request $r ) {
		$p = $r->get_json_params() ?: $r->get_body_params();
		$bad = function ( $m, $c = 400 ) { return new WP_Error( 'dn_error', $m, array( 'status' => $c ) ); };
		if ( ! empty( $p['website'] ) ) { return rest_ensure_response( array( 'message' => 'Thank you!' ) ); } // silently drop bots
		if ( isset( $p['t'] ) && ( time() - (int) $p['t'] ) < 3 ) { return $bad( 'Please try again.' ); }
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'dn_rl_lead_' . substr( hash_hmac( 'sha256', $ip, wp_salt() ), 0, 20 );
		$n = (int) get_transient( $key ); if ( $n >= 6 ) { return $bad( 'Too many submissions. Please try again later.', 429 ); } set_transient( $key, $n + 1, HOUR_IN_SECONDS );

		$kind  = in_array( $p['kind'] ?? '', array( 'contact', 'enquiry', 'newsletter' ), true ) ? $p['kind'] : 'contact';
		$email = sanitize_email( (string) ( $p['email'] ?? '' ) );
		$name  = sanitize_text_field( (string) ( $p['name'] ?? '' ) );
		$phone = DN_Logic::normalise_phone( sanitize_text_field( (string) ( $p['phone'] ?? '' ) ) );
		$msg   = sanitize_textarea_field( (string) ( $p['message'] ?? '' ) );
		if ( ! is_email( $email ) ) { return $bad( 'Please enter a valid email address.' ); }
		if ( 'newsletter' !== $kind ) {
			if ( '' === $name ) { return $bad( 'Please enter your name.' ); }
			if ( $phone && ! DN_Logic::valid_phone( $phone ) ) { return $bad( 'Please enter a valid phone number.' ); }
			if ( 'contact' === $kind && '' === $msg ) { return $bad( 'Please write a short message.' ); }
			if ( empty( $p['consent'] ) ) { return $bad( 'Please accept the Privacy Policy to continue.' ); }
		}
		$id = wp_insert_post( array( 'post_type' => 'dn_lead', 'post_status' => 'publish', 'post_title' => ucfirst( $kind ) . ': ' . ( $name ?: $email ) ), true );
		if ( is_wp_error( $id ) ) { return $bad( 'Could not save your request.', 500 ); }
		foreach ( array( '_dn_kind' => $kind, '_dn_name' => $name, '_dn_email' => $email, '_dn_phone' => $phone, '_dn_message' => $msg, '_dn_interest' => sanitize_text_field( (string) ( $p['interest'] ?? '' ) ), '_dn_consent' => gmdate( 'c' ) ) as $k => $v ) { update_post_meta( $id, $k, $v ); }
		$brand = DN_Settings::get( 'brand' );
		wp_mail( DN_Settings::get( 'notify_email' ) ?: get_option( 'admin_email' ), "[$brand] New $kind", "Type: $kind\nName: $name\nEmail: $email\nPhone: $phone\nInterest: " . get_post_meta( $id, '_dn_interest', true ) . "\n\n$msg\n\nView: " . admin_url( 'post.php?post=' . $id . '&action=edit' ) );
		if ( 'newsletter' !== $kind ) {
			wp_mail( $email, "[$brand] We received your message", "Dear " . ( $name ?: 'friend' ) . ",\n\nThank you for contacting $brand. We will reply within one working day.\n\n– $brand\n" . home_url( '/' ) );
		}
		return rest_ensure_response( array( 'message' => 'newsletter' === $kind ? 'Thank you for subscribing!' : 'Thank you! We will get back to you within one working day.' ) );
	}

	public static function shortcode( $atts ): string {
		$a = shortcode_atts( array( 'kind' => 'contact' ), $atts, 'dn_contact_form' );
		$kind = 'enquiry' === $a['kind'] ? 'enquiry' : 'contact';
		wp_enqueue_script( 'dn-forms' );
		$opts = '';
		foreach ( DN_Content::services() as $s ) { $opts .= '<option>' . esc_html( $s['title'] ) . '</option>'; }
		return '<form class="dn-booking" data-dn-form="' . esc_attr( $kind ) . '" novalidate>'
			. '<div class="dn-field"><label for="dn-c-name">Your name</label><input id="dn-c-name" type="text" name="name" required autocomplete="name" maxlength="100"></div>'
			. '<div class="dn-field"><label for="dn-c-email">Email</label><input id="dn-c-email" type="email" name="email" required autocomplete="email"></div>'
			. '<div class="dn-field"><label for="dn-c-phone">Phone / WhatsApp (optional)</label><input id="dn-c-phone" type="tel" name="phone" autocomplete="tel"></div>'
			. ( 'enquiry' === $kind && $opts ? '<div class="dn-field"><label for="dn-c-int">I am interested in</label><select id="dn-c-int" name="interest">' . $opts . '</select></div>' : '' )
			. '<div class="dn-field"><label for="dn-c-msg">' . ( 'enquiry' === $kind ? 'Tell us briefly what you would like to explore' : 'Message' ) . '</label><textarea id="dn-c-msg" name="message" rows="5" maxlength="2000"' . ( 'contact' === $kind ? ' required' : '' ) . '></textarea></div>'
			. '<input class="dn-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true"><input type="hidden" name="t" value="' . esc_attr( (string) time() ) . '">'
			. '<label class="dn-check"><input type="checkbox" name="consent" value="1" required> I agree to the <a href="' . esc_url( DN_Frontend::page_url( 'privacy-policy' ) ) . '" target="_blank" rel="noopener">Privacy Policy</a>.</label>'
			. '<button class="dn-btn dn-btn-gold" type="submit">' . ( 'enquiry' === $kind ? 'Request Personalised Consultation' : 'Send Message' ) . '</button><p class="dn-form-msg dn-notice" role="status" hidden></p></form>';
	}
}
