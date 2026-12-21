<?php
/**
 * HiWaldorf trust-based ebook distribution.
 *
 * [hiwaldorf_ebook price="15" qr="https://example.org/payment.png" url="https://example.org/book.pdf"]
 * This is a reader's voluntary confirmation, not a payment verification or access-control system.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Accept only absolute HTTP(S) URLs supplied by the shortcode author. */
function hiwaldorf_ebook_http_url( $value ) {
    if ( ! is_string( $value ) ) {
        return '';
    }
    $value = trim( $value );
    if ( '' === $value || preg_match( '/[\x00-\x20\x7f]/', $value ) ) {
        return '';
    }
    $parts = wp_parse_url( $value );
    if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] )
        || ! in_array( strtolower( $parts['scheme'] ), array( 'https', 'http' ), true )
        || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
        return '';
    }
    return esc_url_raw( $value, array( 'http', 'https' ) );
}

/** Return markup; do not expose any payment API, cookies, or server-side transaction state. */
function hiwaldorf_ebook_shortcode( $atts = array() ) {
    $atts = shortcode_atts(
        array( 'price' => '', 'qr' => '', 'url' => '' ),
        $atts,
        'hiwaldorf_ebook'
    );

    $price = is_string( $atts['price'] ) ? trim( $atts['price'] ) : '';
    $qr    = hiwaldorf_ebook_http_url( $atts['qr'] );
    $url   = hiwaldorf_ebook_http_url( $atts['url'] );

    // Never solicit payment without a valid price, QR image URL and download URL.
    if ( ! preg_match( '/^\d{1,6}(?:\.\d{1,2})?$/D', $price )
        || (float) $price <= 0 || '' === $qr || '' === $url ) {
        return '<p class="hiwaldorf-ebook-unavailable">' . esc_html( '电子书获取信息暂未配置完整，请稍后再试。' ) . '</p>';
    }
    $amount = number_format( (float) $price, 2, '.', '' );

    ob_start();
    ?>
    <section class="hiwaldorf-ebook" aria-label="获取电子书">
        <div class="hiwaldorf-ebook-payment">
            <h3 class="hiwaldorf-ebook-heading">第一步：微信扫码付款</h3>
            <p class="hiwaldorf-ebook-price">¥<?php echo esc_html( $amount ); ?></p>
            <img class="hiwaldorf-ebook-qr" src="<?php echo esc_url( $qr, array( 'http', 'https' ) ); ?>" alt="微信付款二维码" loading="lazy" decoding="async">
            <p class="hiwaldorf-ebook-note">笔记内容本身免费，费用用于支持电子书的整理、插图重绘、排版与制作。</p>
            <p class="hiwaldorf-ebook-note">手机用户可保存二维码，再在微信中扫码。</p>
        </div>
        <div class="hiwaldorf-ebook-confirmation">
            <h3 class="hiwaldorf-ebook-heading">第二步：确认付款并下载</h3>
            <p class="hiwaldorf-ebook-note">付款完成后，请凭本心确认。感谢你的信任与支持。</p>
            <details class="hiwaldorf-ebook-details">
                <summary class="hiwaldorf-ebook-confirm">
                    <span class="hiwaldorf-ebook-closed-label">我已付款，获取电子书</span>
                    <span class="hiwaldorf-ebook-open-label">已自愿确认付款（收起）</span>
                </summary>
                <div class="hiwaldorf-ebook-download-panel">
                    <p>感谢你对 HiWaldorf 的支持！</p>
                    <a class="hiwaldorf-ebook-download" href="<?php echo esc_url( $url, array( 'http', 'https' ) ); ?>" target="_blank" rel="noopener noreferrer">下载电子书 PDF</a>
                </div>
            </details>
        </div>
    </section>
    <?php
    return ob_get_clean();
}
add_shortcode( 'hiwaldorf_ebook', 'hiwaldorf_ebook_shortcode' );
