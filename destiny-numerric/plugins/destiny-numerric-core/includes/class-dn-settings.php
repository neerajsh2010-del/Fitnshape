<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Central settings (one option row) + admin screen. Everything the owner needs is editable here without code. */
class DN_Settings {
	const OPT = 'dn_settings';

	public static function defaults(): array {
		return array(
			'brand'            => 'Destiny Numerric',
			'tagline'          => 'Decode Your Destiny. Discover Your Numbers. Transform Your Life.',
			'founder'          => 'Neeraj Kr Sharrma',
			'founder_title'    => 'Professional & Certified Numerologist',
			'founder_image'    => '',
			'whatsapp'         => '919212109360',
			'email'            => 'info@destinynumerric.com',
			'phone_display'    => '+91 9212109360',
			'city'             => 'Delhi',
			'years'            => '5+',
			'clients'          => '300+',
			'ga4_id'           => '',
			'social_links'     => '',
			'payment_mode'     => 'razorpay',
			'razorpay_key_id'  => '',
			'razorpay_secret'  => '',
			'razorpay_webhook' => '',
			'timezone'         => 'Asia/Kolkata',
			'weekdays'         => array( 1, 2, 3, 4, 5, 6 ),
			'start'            => '10:00',
			'end'              => '18:00',
			'duration'         => 45,
			'buffer'           => 15,
			'lead_hours'       => 12,
			'max_days'         => 60,
			'reminder_hours'   => 24,
			'notify_email'     => '',
			'paid_report_url'  => '',
			'interp_override'  => '',
		);
	}

	public static function all(): array {
		$saved = get_option( self::OPT, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/** Secrets may be defined in wp-config.php (recommended): DN_RAZORPAY_KEY_ID / DN_RAZORPAY_KEY_SECRET / DN_RAZORPAY_WEBHOOK_SECRET */
	public static function get( string $key ) {
		$map = array( 'razorpay_key_id' => 'DN_RAZORPAY_KEY_ID', 'razorpay_secret' => 'DN_RAZORPAY_KEY_SECRET', 'razorpay_webhook' => 'DN_RAZORPAY_WEBHOOK_SECRET' );
		if ( isset( $map[ $key ] ) && defined( $map[ $key ] ) && constant( $map[ $key ] ) ) { return constant( $map[ $key ] ); }
		$all = self::all();
		return $all[ $key ] ?? '';
	}

	public static function availability(): array {
		$a = self::all();
		return array( 'weekdays' => $a['weekdays'], 'start' => $a['start'], 'end' => $a['end'], 'duration' => $a['duration'], 'buffer' => $a['buffer'], 'lead_hours' => $a['lead_hours'], 'max_days' => $a['max_days'] );
	}

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_dn_run_setup', array( __CLASS__, 'handle_setup' ) );
	}

	public static function menu(): void {
		add_menu_page( 'Destiny Numerric', 'Destiny Numerric', 'manage_options', 'destiny-numerric', array( __CLASS__, 'render' ), 'dashicons-star-filled', 26 );
	}

	public static function register(): void {
		register_setting( 'dn_group', self::OPT, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ): array {
		$in  = is_array( $in ) ? $in : array();
		$old = self::all();
		$out = $old;
		$text = array( 'brand', 'tagline', 'founder', 'founder_title', 'phone_display', 'city', 'years', 'clients' );
		foreach ( $text as $k ) { if ( isset( $in[ $k ] ) ) { $out[ $k ] = sanitize_text_field( $in[ $k ] ); } }
		foreach ( array( 'founder_image', 'paid_report_url' ) as $k ) { if ( isset( $in[ $k ] ) ) { $out[ $k ] = esc_url_raw( $in[ $k ] ); } }
		foreach ( array( 'email', 'notify_email' ) as $k ) { if ( isset( $in[ $k ] ) ) { $out[ $k ] = sanitize_email( $in[ $k ] ); } }
		if ( isset( $in['whatsapp'] ) ) { $out['whatsapp'] = DN_Logic::wa_digits( $in['whatsapp'] ); }
		if ( isset( $in['ga4_id'] ) ) { $g = strtoupper( trim( $in['ga4_id'] ) ); $out['ga4_id'] = preg_match( '/^G-[A-Z0-9]{6,12}$/', $g ) ? $g : ''; }
		if ( isset( $in['social_links'] ) ) { $out['social_links'] = implode( "\n", array_filter( array_map( 'esc_url_raw', preg_split( '/\R/', (string) $in['social_links'] ) ) ) ); }
		$out['payment_mode'] = ( isset( $in['payment_mode'] ) && 'pay_later' === $in['payment_mode'] ) ? 'pay_later' : 'razorpay';
		foreach ( array( 'razorpay_key_id', 'razorpay_secret', 'razorpay_webhook' ) as $k ) {
			// Blank = keep existing secret (the form never prints secrets back).
			if ( isset( $in[ $k ] ) && '' !== trim( $in[ $k ] ) ) { $out[ $k ] = sanitize_text_field( trim( $in[ $k ] ) ); }
		}
		if ( isset( $in['timezone'] ) && in_array( $in['timezone'], timezone_identifiers_list(), true ) ) { $out['timezone'] = $in['timezone']; }
		$out['weekdays'] = isset( $in['weekdays'] ) ? array_values( array_intersect( array_map( 'intval', (array) $in['weekdays'] ), range( 1, 7 ) ) ) : ( isset( $in['_form'] ) ? array() : $old['weekdays'] );
		foreach ( array( 'start', 'end' ) as $k ) { if ( isset( $in[ $k ] ) && DN_Logic::valid_time( $in[ $k ] ) ) { $out[ $k ] = $in[ $k ]; } }
		foreach ( array( 'duration' => array( 15, 240 ), 'buffer' => array( 0, 120 ), 'lead_hours' => array( 0, 168 ), 'max_days' => array( 1, 365 ), 'reminder_hours' => array( 1, 72 ) ) as $k => $r ) {
			if ( isset( $in[ $k ] ) ) { $out[ $k ] = max( $r[0], min( $r[1], (int) $in[ $k ] ) ); }
		}
		if ( isset( $in['interp_override'] ) ) {
			$raw = trim( wp_unslash( (string) $in['interp_override'] ) );
			if ( '' === $raw ) { $out['interp_override'] = ''; }
			elseif ( is_array( json_decode( $raw, true ) ) ) { $out['interp_override'] = $raw; }
			else { add_settings_error( self::OPT, 'dn_json', 'Interpretation overrides were not valid JSON, so the previous value was kept.' ); }
		}
		return $out;
	}

	public static function handle_setup(): void {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Not allowed.' ); }
		check_admin_referer( 'dn_run_setup' );
		DN_Seeder::run( true );
		wp_safe_redirect( add_query_arg( array( 'page' => 'destiny-numerric', 'dn_setup' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private static function row( string $label, string $name, string $val, string $type = 'text', string $help = '' ): void {
		printf( '<tr><th scope="row"><label for="dn_%1$s">%2$s</label></th><td><input class="regular-text" id="dn_%1$s" type="%5$s" name="%3$s[%1$s]" value="%4$s" autocomplete="off">%6$s</td></tr>',
			esc_attr( $name ), esc_html( $label ), esc_attr( self::OPT ), esc_attr( $val ), esc_attr( $type ), $help ? '<p class="description">' . wp_kses_post( $help ) . '</p>' : '' );
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$s = self::all(); $o = self::OPT;
		echo '<div class="wrap"><h1>Destiny Numerric</h1>';
		settings_errors();
		if ( isset( $_GET['dn_setup'] ) ) { echo '<div class="notice notice-success"><p>Setup finished: any missing pages, menus, services and FAQs were created. Existing content was not changed.</p></div>'; }
		echo '<form method="post" action="options.php">'; settings_fields( 'dn_group' );
		echo '<input type="hidden" name="' . esc_attr( $o ) . '[_form]" value="1">';
		echo '<h2>Brand &amp; contact</h2><table class="form-table">';
		self::row( 'Brand name', 'brand', $s['brand'] ); self::row( 'Tagline', 'tagline', $s['tagline'] );
		self::row( 'Founder name', 'founder', $s['founder'] ); self::row( 'Founder title', 'founder_title', $s['founder_title'] );
		self::row( 'Founder photo URL', 'founder_image', $s['founder_image'], 'url', 'Upload the photo in Media Library (WebP recommended) and paste its URL. The homepage hides the photo until this is set.' );
		self::row( 'WhatsApp number', 'whatsapp', $s['whatsapp'], 'text', 'Country code + number, digits only (e.g. 919212109360).' );
		self::row( 'Phone (display)', 'phone_display', $s['phone_display'] ); self::row( 'Public email', 'email', $s['email'], 'email' );
		self::row( 'Booking notification email', 'notify_email', $s['notify_email'], 'email', 'Where new bookings and enquiries are sent. Blank = WordPress admin email.' );
		self::row( 'City', 'city', $s['city'] ); self::row( 'Years of experience', 'years', $s['years'] ); self::row( 'Clients served', 'clients', $s['clients'] );
		printf( '<tr><th scope="row"><label for="dn_social">Social profile URLs</label></th><td><textarea id="dn_social" class="large-text" rows="3" name="%s[social_links]">%s</textarea><p class="description">One per line. Used in Organization/Person schema.</p></td></tr>', esc_attr( $o ), esc_textarea( $s['social_links'] ) );
		echo '</table><h2>Analytics</h2><table class="form-table">';
		self::row( 'Google Analytics 4 ID', 'ga4_id', $s['ga4_id'], 'text', 'Format G-XXXXXXXXXX. Leave blank if you use Rank Math / Site Kit instead, to avoid double counting. Add a cookie-consent plugin if you serve EU visitors.' );
		echo '</table><h2>Payments (Razorpay)</h2><table class="form-table"><tr><th>Mode</th><td><select name="' . esc_attr( $o ) . '[payment_mode]">';
		printf( '<option value="razorpay"%s>Collect payment online (Razorpay)</option><option value="pay_later"%s>No online payment – confirm and pay via WhatsApp/UPI</option>', selected( $s['payment_mode'], 'razorpay', false ), selected( $s['payment_mode'], 'pay_later', false ) );
		echo '</select></td></tr>';
		self::row( 'Key ID', 'razorpay_key_id', defined( 'DN_RAZORPAY_KEY_ID' ) ? '' : $s['razorpay_key_id'], 'text', 'Starts with rzp_test_ or rzp_live_. Prefer defining DN_RAZORPAY_KEY_ID in wp-config.php.' );
		self::row( 'Key Secret', 'razorpay_secret', '', 'password', $s['razorpay_secret'] ? '✔ A secret is saved. Leave blank to keep it. Prefer DN_RAZORPAY_KEY_SECRET in wp-config.php.' : 'Not set yet.' );
		self::row( 'Webhook secret', 'razorpay_webhook', '', 'password', 'Webhook URL to add in the Razorpay dashboard (event: payment.captured): <code>' . esc_html( rest_url( 'dn/v1/razorpay-webhook' ) ) . '</code>' );
		echo '</table><h2>Availability &amp; reminders</h2><table class="form-table"><tr><th>Working days</th><td>';
		foreach ( array( 1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun' ) as $n => $l ) {
			printf( '<label style="margin-right:12px"><input type="checkbox" name="%s[weekdays][]" value="%d"%s> %s</label>', esc_attr( $o ), $n, checked( in_array( $n, (array) $s['weekdays'], true ), true, false ), esc_html( $l ) );
		}
		echo '</td></tr>';
		self::row( 'Start time (HH:MM)', 'start', $s['start'] ); self::row( 'End time (HH:MM)', 'end', $s['end'] );
		self::row( 'Session length (minutes)', 'duration', (string) $s['duration'], 'number' ); self::row( 'Buffer between sessions (minutes)', 'buffer', (string) $s['buffer'], 'number' );
		self::row( 'Minimum notice (hours)', 'lead_hours', (string) $s['lead_hours'], 'number' ); self::row( 'Bookable up to (days ahead)', 'max_days', (string) $s['max_days'], 'number' );
		self::row( 'Send reminder (hours before)', 'reminder_hours', (string) $s['reminder_hours'], 'number' ); self::row( 'Timezone', 'timezone', $s['timezone'], 'text', 'IANA name, e.g. Asia/Kolkata.' );
		echo '</table><h2>Calculator content</h2><table class="form-table">';
		self::row( 'Paid detailed report page URL', 'paid_report_url', $s['paid_report_url'], 'url', 'Optional. Shows a "Get Detailed Paid Report" button on results. Usually the booking page.' );
		printf( '<tr><th scope="row"><label for="dn_io">Interpretation overrides (JSON)</label></th><td><textarea id="dn_io" class="large-text code" rows="10" name="%s[interp_override]">%s</textarea><p class="description">Edit any traditional interpretation without code. Provide only the keys you want to change, e.g. <code>{"compound":{"19":"Your own text…"},"numbers":{"1":{"traits":"…"}}}</code>. Defaults are in <code>data/interpretations.json</code>.</p></td></tr>', esc_attr( $o ), esc_textarea( $s['interp_override'] ) );
		echo '</table>'; submit_button(); echo '</form><hr><h2>Site setup</h2><p>Creates any missing pages (all 29), menus, starter services and FAQs. It never overwrites existing content.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dn_run_setup">'; wp_nonce_field( 'dn_run_setup' );
		submit_button( 'Run / re-run site setup', 'secondary' ); echo '</form></div>';
	}
}
