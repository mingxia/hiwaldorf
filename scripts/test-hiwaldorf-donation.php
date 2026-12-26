<?php
// Standalone campaign tests; no live WordPress or database needed.
define( 'ABSPATH', __DIR__ );
function add_action( ...$args ) {}
function add_shortcode( ...$args ) {}
function get_option( $name, $default ) { return $GLOBALS['campaign'] ?? $default; }
function add_settings_error( ...$args ) { $GLOBALS['errors'][] = $args; }
function sanitize_text_field( $text ) { return trim( strip_tags( $text ) ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_url( $text ) { return esc_html( $text ); }
function home_url( $path ) { return 'https://hiwaldorf.com' . $path; }

require __DIR__ . '/../sparkle-childtheme/includes/hiwaldorf-donation.php';

function expect( $condition, $message ) {
    if ( ! $condition ) { throw new RuntimeException( $message ); }
}
$defaults = hiwaldorf_donation_settings();
expect( $defaults['year'] === 2027 && $defaults['enabled'] === 1, 'Initial year and status' );
$p = hiwaldorf_donation_progress( $defaults );
expect( $p['percent'] === '5.7%' && abs( $p['width'] - 5.6666667 ) < 0.00001, 'Initial progress' );
expect( hiwaldorf_donation_total_shortcode() === '1,700', 'Shared shortcode' );
expect( hiwaldorf_donation_amount_label( '1700.50' ) === '1,700.5', 'Decimal display' );
foreach ( array( '-1', '1e4', '12.345', 'NaN', array() ) as $invalid ) {
    expect( !hiwaldorf_donation_valid_amount( $invalid ), 'Invalid amount' );
}
expect( hiwaldorf_donation_sanitize( array_merge( $defaults, array( 'goal' => '0' ) ) ) === $defaults, 'Zero goal rejected' );
expect( hiwaldorf_donation_sanitize( array_merge( $defaults, array( 'raised' => '-1' ) ) ) === $defaults, 'Negative raised rejected' );
expect( hiwaldorf_donation_sanitize( array_merge( $defaults, array( 'year' => 'x' ) ) ) === $defaults, 'Invalid year rejected' );

$GLOBALS['campaign'] = hiwaldorf_donation_sanitize( array( 'year' => '2027', 'goal' => '30000', 'raised' => '0', 'button' => '<b>支持</b>' ) );
expect( $GLOBALS['campaign']['enabled'] === 0 && $GLOBALS['campaign']['button'] === '支持', 'Disabled and sanitized' );
expect( hiwaldorf_donation_progress( $GLOBALS['campaign'] )['percent'] === '0%', 'Zero progress' );
ob_start(); hiwaldorf_donation_render(); $html = ob_get_clean();
expect( $html === '', 'Disabled bar must not render' );
expect( hiwaldorf_donation_total_shortcode() === '0', 'Shortcode independent of bar toggle' );
$GLOBALS['campaign'] = array_merge( $defaults, array( 'raised' => '29999.99' ) );
expect( hiwaldorf_donation_progress( $GLOBALS['campaign'] )['percent'] === '99.9%', 'Not prematurely complete' );
$GLOBALS['campaign'] = array_merge( $defaults, array( 'raised' => '30000' ) );
expect( hiwaldorf_donation_progress( $GLOBALS['campaign'] )['complete'], 'Exact goal' );
$GLOBALS['campaign'] = array_merge( $defaults, array( 'raised' => '33000' ) );
$p = hiwaldorf_donation_progress( $GLOBALS['campaign'] );
expect( $p['width'] === 100 && $p['percent'] === '110%' && $p['complete'], 'Over goal visual cap and true percentage' );
ob_start(); hiwaldorf_donation_render(); $html = ob_get_clean();
expect( strpos( $html, '年度目标已达成' ) !== false && strpos( $html, 'https://hiwaldorf.com/support' ) !== false, 'Completion and support link' );
unset( $GLOBALS['campaign'] );
ob_start(); hiwaldorf_donation_render(); $html = ob_get_clean();
expect( strpos( $html, '5.7%' ) !== false && strpos( $html, 'width:5.666667%' ) !== false && strpos( $html, '¥1,700' ) !== false, 'Default bar output' );
echo "Donor+ campaign tests passed.\n";
