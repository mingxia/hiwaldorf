<?php
/**
 * With the HiWaldorf theme active:
 * wp eval-file scripts/hiwaldorf-ebook-smoke.php
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function hiwaldorf_ebook_smoke_assert( $condition, $message ) {
    if ( ! $condition ) {
        throw new RuntimeException( $message );
    }
}

hiwaldorf_ebook_smoke_assert( shortcode_exists( 'hiwaldorf_ebook' ), 'Shortcode not registered.' );
$example = '[hiwaldorf_ebook price="15" qr="https://example.org/qr.png" url="https://example.org/book.pdf?x=1&y=2"]';
$html = do_shortcode( $example );
hiwaldorf_ebook_smoke_assert( false !== strpos( $html, '¥15.00' ), 'Amount missing.' );
$dom = new DOMDocument();
$dom->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING );
$xpath = new DOMXPath( $dom );
hiwaldorf_ebook_smoke_assert( 1 === $xpath->query( '//section[@class="hiwaldorf-ebook"]' )->length, 'Component missing.' );
hiwaldorf_ebook_smoke_assert( 1 === $xpath->query( '//img[@src="https://example.org/qr.png"]' )->length, 'QR missing.' );
hiwaldorf_ebook_smoke_assert( 1 === $xpath->query( '//details[not(@open)]/summary' )->length, 'Confirmation must be collapsed initially.' );
hiwaldorf_ebook_smoke_assert( 1 === $xpath->query( '//details[not(@open)]//a[@href="https://example.org/book.pdf?x=1&y=2"]' )->length, 'Download must remain within confirmation; escaped URL must round-trip.' );

$second = '[hiwaldorf_ebook price="12.5" qr="https://example.org/second.png" url="https://example.org/second.pdf"]';
$both = do_shortcode( $example . "\n" . $second );
hiwaldorf_ebook_smoke_assert( 2 === substr_count( $both, '<details class="hiwaldorf-ebook-details">' ), 'Multiple independently collapsed components failed.' );
hiwaldorf_ebook_smoke_assert( false !== strpos( $both, '¥12.50' ), 'Decimal amount formatting failed.' );

foreach ( array(
    '[hiwaldorf_ebook]',
    '[hiwaldorf_ebook price="15" qr="https://example.org/qr.png"]',
    '[hiwaldorf_ebook price="abc" qr="https://example.org/qr.png" url="https://example.org/book.pdf"]',
    '[hiwaldorf_ebook price="0" qr="https://example.org/qr.png" url="https://example.org/book.pdf"]',
    '[hiwaldorf_ebook price="15" qr="javascript:alert(1)" url="https://example.org/book.pdf"]',
    '[hiwaldorf_ebook price="15" qr="https://example.org/qr.png" url="//example.org/book.pdf"]',
    '[hiwaldorf_ebook price="15" qr="https://example.org/qr.png" url="javascript:alert(1)"]',
    '[hiwaldorf_ebook price="15" qr="https://example.org/qr.png" url="https://user:pass@example.org/book.pdf"]',
) as $invalid ) {
    $result = do_shortcode( $invalid );
    hiwaldorf_ebook_smoke_assert( false !== strpos( $result, 'hiwaldorf-ebook-unavailable' ), 'Invalid configuration did not fail safely.' );
    hiwaldorf_ebook_smoke_assert( false === strpos( $result, '<img' ) && false === strpos( $result, '<details' ) && false === strpos( $result, '<a ' ), 'Invalid configuration exposed payment or download controls.' );
}
echo "HiWaldorf ebook shortcode smoke checks passed.\n";
