<?php
/**
 * Pure business logic – no WordPress functions, so it is unit-testable from the CLI
 * (see tests/logic.test.php).
 */
if ( ! defined( 'ABSPATH' ) && PHP_SAPI !== 'cli' ) { exit; }

class DN_Logic {

	/** Rupees (float|string) -> integer paise for Razorpay. Avoids float drift. */
	public static function to_paise( $rupees ): int {
		return (int) round( ( (float) $rupees ) * 100 );
	}

	/** Razorpay checkout signature: HMAC-SHA256( order_id|payment_id, key_secret ). */
	public static function verify_payment_signature( string $order_id, string $payment_id, string $signature, string $secret ): bool {
		if ( '' === $order_id || '' === $payment_id || '' === $signature || '' === $secret ) { return false; }
		return hash_equals( hash_hmac( 'sha256', $order_id . '|' . $payment_id, $secret ), $signature );
	}

	/** Razorpay webhook signature: HMAC-SHA256( raw body, webhook secret ). */
	public static function verify_webhook_signature( string $raw_body, string $signature, string $secret ): bool {
		if ( '' === $raw_body || '' === $signature || '' === $secret ) { return false; }
		return hash_equals( hash_hmac( 'sha256', $raw_body, $secret ), $signature );
	}

	/** Strict YYYY-MM-DD. */
	public static function valid_date( string $d ): bool {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m ) ) { return false; }
		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
	}

	public static function valid_time( string $t ): bool {
		return (bool) preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $t );
	}

	/** E.164-ish: optional +, 10–15 digits (spaces, dashes, brackets tolerated on input). */
	public static function normalise_phone( string $p ): string {
		$p = preg_replace( '/[^\d+]/', '', $p );
		if ( strpos( $p, '+' ) > 0 ) { $p = str_replace( '+', '', $p ); }
		return $p;
	}
	public static function valid_phone( string $p ): bool {
		return (bool) preg_match( '/^\+?\d{10,15}$/', self::normalise_phone( $p ) );
	}

	/**
	 * Generate bookable start times for one date.
	 *
	 * @param string $date     YYYY-MM-DD (in $tz)
	 * @param array  $cfg      weekdays (ISO 1=Mon..7=Sun), start 'HH:MM', end 'HH:MM', duration (min), buffer (min), lead_hours, max_days
	 * @param array  $booked   list of 'HH:MM' already taken on that date
	 * @param int    $now_ts   current unix time
	 * @param string $tz       IANA timezone
	 * @return string[]        'HH:MM' list
	 */
	public static function slots_for_date( string $date, array $cfg, array $booked, int $now_ts, string $tz = 'Asia/Kolkata' ): array {
		if ( ! self::valid_date( $date ) ) { return array(); }
		$zone  = new DateTimeZone( $tz );
		$day   = new DateTimeImmutable( $date . ' 00:00:00', $zone );
		$now   = ( new DateTimeImmutable( '@' . $now_ts ) )->setTimezone( $zone );
		$wd    = array_map( 'intval', (array) ( $cfg['weekdays'] ?? array( 1, 2, 3, 4, 5, 6 ) ) );
		if ( ! in_array( (int) $day->format( 'N' ), $wd, true ) ) { return array(); }

		$start = (string) ( $cfg['start'] ?? '10:00' );
		$end   = (string) ( $cfg['end'] ?? '18:00' );
		if ( ! self::valid_time( $start ) || ! self::valid_time( $end ) ) { return array(); }
		$dur  = max( 15, (int) ( $cfg['duration'] ?? 45 ) );
		$buf  = max( 0, (int) ( $cfg['buffer'] ?? 15 ) );
		$lead = max( 0, (int) ( $cfg['lead_hours'] ?? 12 ) );
		$max  = max( 1, (int) ( $cfg['max_days'] ?? 60 ) );

		$earliest = $now->modify( '+' . $lead . ' hours' );
		$latest   = $now->setTime( 23, 59, 59 )->modify( '+' . $max . ' days' );
		$cursor   = new DateTimeImmutable( $date . ' ' . $start . ':00', $zone );
		$close    = new DateTimeImmutable( $date . ' ' . $end . ':00', $zone );
		$out      = array();
		while ( $cursor->modify( '+' . $dur . ' minutes' ) <= $close ) {
			$hm = $cursor->format( 'H:i' );
			if ( $cursor >= $earliest && $cursor <= $latest && ! in_array( $hm, $booked, true ) ) { $out[] = $hm; }
			$cursor = $cursor->modify( '+' . ( $dur + $buf ) . ' minutes' );
		}
		return $out;
	}

	/** Should a reminder be sent now? (once, within $hours_before of the appointment, not after it) */
	public static function reminder_due( int $appt_ts, int $now_ts, int $hours_before, bool $already_sent ): bool {
		if ( $already_sent ) { return false; }
		return $appt_ts > $now_ts && ( $appt_ts - $now_ts ) <= $hours_before * 3600;
	}

	/** Sanitise a WhatsApp number to wa.me digits only (country code included, no +). */
	public static function wa_digits( string $n ): string {
		return preg_replace( '/\D/', '', $n );
	}
}
