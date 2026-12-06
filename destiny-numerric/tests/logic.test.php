<?php
// Run: php tests/logic.test.php   (no WordPress required)
require __DIR__ . '/../plugins/destiny-numerric-core/includes/class-dn-logic.php';

$pass = 0; $fail = 0;
function ok( $cond, $msg ) { global $pass, $fail; if ( $cond ) { $pass++; } else { $fail++; echo "FAIL: $msg\n"; } }
function same( $a, $b, $msg ) { ok( $a === $b, $msg . ' (got ' . var_export( $a, true ) . ', expected ' . var_export( $b, true ) . ')' ); }

// paise
same( DN_Logic::to_paise( 1500 ), 150000, 'paise 1500' );
same( DN_Logic::to_paise( '999.99' ), 99999, 'paise 999.99 no float drift' );
same( DN_Logic::to_paise( 0.29 ), 29, 'paise 0.29' );
same( DN_Logic::to_paise( 19.9 ), 1990, 'paise 19.9' );

// signature (vector computed independently with hash_hmac)
$secret = 'test_secret';
$sig = hash_hmac( 'sha256', 'order_ABC|pay_XYZ', $secret );
ok( DN_Logic::verify_payment_signature( 'order_ABC', 'pay_XYZ', $sig, $secret ), 'valid signature accepted' );
ok( ! DN_Logic::verify_payment_signature( 'order_ABC', 'pay_XYZ', $sig, 'other' ), 'wrong secret rejected' );
ok( ! DN_Logic::verify_payment_signature( 'order_ABC', 'pay_TAMPER', $sig, $secret ), 'tampered payment id rejected' );
ok( ! DN_Logic::verify_payment_signature( 'order_ABC', 'pay_XYZ', '', $secret ), 'empty signature rejected' );
ok( ! DN_Logic::verify_payment_signature( 'order_ABC', 'pay_XYZ', $sig, '' ), 'empty secret rejected' );
ok( DN_Logic::verify_webhook_signature( '{"a":1}', hash_hmac( 'sha256', '{"a":1}', 'wh' ), 'wh' ), 'webhook valid' );
ok( ! DN_Logic::verify_webhook_signature( '{"a":2}', hash_hmac( 'sha256', '{"a":1}', 'wh' ), 'wh' ), 'webhook tampered' );

// validators
ok( DN_Logic::valid_date( '2024-02-29' ), 'leap day valid' );
ok( ! DN_Logic::valid_date( '2023-02-29' ), 'non-leap invalid' );
ok( ! DN_Logic::valid_date( '2024-13-01' ), 'month 13 invalid' );
ok( ! DN_Logic::valid_date( '24-1-1' ), 'bad format invalid' );
ok( DN_Logic::valid_time( '09:30' ) && ! DN_Logic::valid_time( '24:00' ) && ! DN_Logic::valid_time( '9:30' ), 'time validation' );
ok( DN_Logic::valid_phone( '+91 92121 09360' ), 'phone with spaces' );
ok( DN_Logic::valid_phone( '9212109360' ), 'plain 10 digit' );
ok( ! DN_Logic::valid_phone( '12345' ), 'short phone rejected' );
ok( ! DN_Logic::valid_phone( 'abcdefghij' ), 'letters rejected' );
same( DN_Logic::wa_digits( '+91 9212109360' ), '919212109360', 'wa digits' );

// slots: Mon-Sat 10:00-13:00, 45 min + 15 buffer  => 10:00 11:00 12:00
$cfg  = array( 'weekdays' => array( 1, 2, 3, 4, 5, 6 ), 'start' => '10:00', 'end' => '13:00', 'duration' => 45, 'buffer' => 15, 'lead_hours' => 12, 'max_days' => 60 );
$now  = ( new DateTimeImmutable( '2030-03-04 09:00:00', new DateTimeZone( 'Asia/Kolkata' ) ) )->getTimestamp(); // Monday
same( DN_Logic::slots_for_date( '2030-03-06', $cfg, array(), $now ), array( '10:00', '11:00', '12:00' ), 'Wednesday slots' );
same( DN_Logic::slots_for_date( '2030-03-06', $cfg, array( '11:00' ), $now ), array( '10:00', '12:00' ), 'booked slot removed' );
same( DN_Logic::slots_for_date( '2030-03-10', $cfg, array(), $now ), array(), 'Sunday closed' );
same( DN_Logic::slots_for_date( '2030-03-04', $cfg, array(), $now ), array(), 'same-day within 12h lead time blocked' );
same( DN_Logic::slots_for_date( '2030-03-05', $cfg, array(), $now ), array( '10:00', '11:00', '12:00' ), 'next day after lead time (10:00 is 25h away)' );
same( DN_Logic::slots_for_date( '2030-03-03', $cfg, array(), $now ), array(), 'past date empty' );
same( DN_Logic::slots_for_date( '2030-12-01', $cfg, array(), $now ), array(), 'beyond max_days empty' );
same( DN_Logic::slots_for_date( 'nonsense', $cfg, array(), $now ), array(), 'invalid date empty' );
$cfg2 = $cfg; $cfg2['end'] = '10:30';
same( DN_Logic::slots_for_date( '2030-03-06', $cfg2, array(), $now ), array(), 'window shorter than duration' );
$cfg3 = $cfg; $cfg3['end'] = '10:45';
same( DN_Logic::slots_for_date( '2030-03-06', $cfg3, array(), $now ), array( '10:00' ), 'exact fit' );
$cfg4 = $cfg; $cfg4['weekdays'] = array( 7 );
same( DN_Logic::slots_for_date( '2030-03-10', $cfg4, array(), $now ), array( '10:00', '11:00', '12:00' ), 'Sunday-only config' );

// reminders
$appt = 1000000;
ok( DN_Logic::reminder_due( $appt, $appt - 3600 * 23, 24, false ), 'within 24h due' );
ok( ! DN_Logic::reminder_due( $appt, $appt - 3600 * 25, 24, false ), 'too early' );
ok( ! DN_Logic::reminder_due( $appt, $appt - 3600 * 23, 24, true ), 'already sent' );
ok( ! DN_Logic::reminder_due( $appt, $appt + 10, 24, false ), 'past appointment' );

echo "\nPHP logic tests: $pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
