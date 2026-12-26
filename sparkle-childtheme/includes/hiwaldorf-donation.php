<?php
/**
 * Annual Donor+ campaign: one settings record, shared by header and shortcode.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function hiwaldorf_donation_defaults() {
    return array(
        'enabled' => 1,
        'year' => 2027,
        'goal' => '30000',
        'raised' => '1700',
        'button' => '我愿支持',
    );
}

function hiwaldorf_donation_settings() {
    $saved = get_option( 'hiwaldorf_donation_campaign', array() );
    return array_merge( hiwaldorf_donation_defaults(), is_array( $saved ) ? $saved : array() );
}

/** Accept nonnegative RMB amounts, with at most two decimal places. */
function hiwaldorf_donation_valid_amount( $value ) {
    return is_scalar( $value ) && preg_match( '/^\d{1,9}(?:\.\d{1,2})?$/D', (string) $value );
}

function hiwaldorf_donation_sanitize( $input ) {
    $previous = hiwaldorf_donation_settings();
    if ( ! is_array( $input ) ) {
        return $previous;
    }
    $year = isset( $input['year'] ) && is_scalar( $input['year'] ) ? (string) $input['year'] : '';
    $goal = isset( $input['goal'] ) ? $input['goal'] : '';
    $raised = isset( $input['raised'] ) ? $input['raised'] : '';
    if ( ! preg_match( '/^20\d{2}$/D', $year )
        || ! hiwaldorf_donation_valid_amount( $goal ) || (float) $goal <= 0
        || ! hiwaldorf_donation_valid_amount( $raised ) ) {
        add_settings_error( 'hiwaldorf_donation_campaign', 'invalid_campaign', '请填写有效的年度、正数目标金额及非负捐赠金额（最多两位小数）。原设置已保留。' );
        return $previous;
    }
    $button = isset( $input['button'] ) && is_string( $input['button'] ) ? sanitize_text_field( $input['button'] ) : '';
    return array(
        'enabled' => empty( $input['enabled'] ) ? 0 : 1,
        'year' => (int) $year,
        'goal' => (string) $goal,
        'raised' => (string) $raised,
        'button' => $button !== '' ? $button : hiwaldorf_donation_defaults()['button'],
    );
}

function hiwaldorf_donation_amount_label( $amount ) {
    return rtrim( rtrim( number_format( (float) $amount, 2, '.', ',' ), '0' ), '.' );
}

function hiwaldorf_donation_progress( $settings ) {
    $raised = max( 0, (float) $settings['raised'] );
    $goal = (float) $settings['goal'];
    $percent = $goal > 0 ? $raised / $goal * 100 : 0;
    $complete = $goal > 0 && $raised >= $goal;
    $display = $complete ? round( $percent, 1 ) : min( 99.9, round( $percent, 1 ) );
    return array(
        'percent' => rtrim( rtrim( number_format( $display, 1, '.', ',' ), '0' ), '.' ) . '%',
        'width' => min( 100, $percent ),
        'complete' => $complete,
    );
}

function hiwaldorf_donation_register_settings() {
    register_setting( 'hiwaldorf_donation', 'hiwaldorf_donation_campaign', array(
        'type' => 'array',
        'sanitize_callback' => 'hiwaldorf_donation_sanitize',
        'default' => hiwaldorf_donation_defaults(),
    ) );
}
add_action( 'admin_init', 'hiwaldorf_donation_register_settings' );

function hiwaldorf_donation_admin_menu() {
    add_theme_page( '捐赠人+', '捐赠人+', 'manage_options', 'hiwaldorf-donation', 'hiwaldorf_donation_admin_page' );
}
add_action( 'admin_menu', 'hiwaldorf_donation_admin_menu' );

function hiwaldorf_donation_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    $settings = hiwaldorf_donation_settings();
    $progress = hiwaldorf_donation_progress( $settings );
    ?>
    <div class="wrap">
        <h1>捐赠人+</h1>
        <?php settings_errors(); ?>
        <p>年度捐赠进度条独立于「活动早知道」，可在所有公开页面的导航栏下方显示。</p>
        <form action="options.php" method="post">
            <?php settings_fields( 'hiwaldorf_donation' ); ?>
            <table class="form-table" role="presentation">
                <tr><th scope="row">全站进度条</th><td><label>
                    <input type="checkbox" name="hiwaldorf_donation_campaign[enabled]" value="1" <?php checked( $settings['enabled'], 1 ); ?>> 启用
                </label></td></tr>
                <tr><th scope="row"><label for="hiwaldorf-donation-year">年度</label></th><td>
                    <input id="hiwaldorf-donation-year" name="hiwaldorf_donation_campaign[year]" type="number" min="2000" max="2099" step="1" required value="<?php echo esc_attr( $settings['year'] ); ?>">
                </td></tr>
                <tr><th scope="row"><label for="hiwaldorf-donation-goal">目标金额（元）</label></th><td>
                    <input id="hiwaldorf-donation-goal" name="hiwaldorf_donation_campaign[goal]" type="number" min="0.01" max="999999999.99" step="0.01" required value="<?php echo esc_attr( $settings['goal'] ); ?>">
                </td></tr>
                <tr><th scope="row"><label for="hiwaldorf-donation-raised">已获捐赠（元）</label></th><td>
                    <input id="hiwaldorf-donation-raised" name="hiwaldorf_donation_campaign[raised]" type="number" min="0" max="999999999.99" step="0.01" required value="<?php echo esc_attr( $settings['raised'] ); ?>">
                    <p class="description">填写实际累计金额，而不是本次新增金额。当前进度：<?php echo esc_html( $progress['percent'] ); ?></p>
                </td></tr>
                <tr><th scope="row"><label for="hiwaldorf-donation-button">按钮文字</label></th><td>
                    <input id="hiwaldorf-donation-button" name="hiwaldorf_donation_campaign[button]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['button'] ); ?>">
                    <p class="description">跳转至 <a href="<?php echo esc_url( home_url( '/support' ) ); ?>">/support</a>。</p>
                </td></tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <p>在捐赠人+页面的本年度总额位置使用 <code>[hiwaldorf_donation_total]</code> 可同步已获捐赠金额。新年度开始前请先将历史年度的短代码替换为已封存的固定金额。</p>
        <p>使用整页缓存时，保存金额后请清理页面缓存。</p>
    </div>
    <?php
}

function hiwaldorf_donation_total_shortcode() {
    $settings = hiwaldorf_donation_settings();
    return esc_html( hiwaldorf_donation_amount_label( $settings['raised'] ) );
}
add_shortcode( 'hiwaldorf_donation_total', 'hiwaldorf_donation_total_shortcode' );

function hiwaldorf_donation_enqueue_style() {
    $settings = hiwaldorf_donation_settings();
    if ( empty( $settings['enabled'] ) ) { return; }
    $file = '/css/hiwaldorf-donation.css';
    $path = get_template_directory() . $file;
    wp_enqueue_style( 'hiwaldorf-donation', get_template_directory_uri() . $file, array( 'theme-default-style' ), (string) filemtime( $path ) );
}
add_action( 'wp_enqueue_scripts', 'hiwaldorf_donation_enqueue_style', 40 );

function hiwaldorf_donation_render() {
    $settings = hiwaldorf_donation_settings();
    if ( empty( $settings['enabled'] ) || (float) $settings['goal'] <= 0 ) { return; }
    $progress = hiwaldorf_donation_progress( $settings );
    $raised = hiwaldorf_donation_amount_label( $settings['raised'] );
    $goal = hiwaldorf_donation_amount_label( $settings['goal'] );
    $title = $settings['year'] . ' 捐赠人+';
    ?>
    <section class="hiwaldorf-donation hidden-print" aria-label="<?php echo esc_attr( $title ); ?>">
        <div class="container hiwaldorf-donation-inner">
            <span class="hiwaldorf-donation-title"><?php echo esc_html( $title ); ?></span>
            <div class="hiwaldorf-donation-meter">
                <div class="hiwaldorf-donation-values">
                    <span class="hiwaldorf-donation-amounts"><strong>¥<?php echo esc_html( $raised ); ?></strong> / ¥<?php echo esc_html( $goal ); ?></span>
                    <span class="hiwaldorf-donation-percent"><?php echo esc_html( $progress['percent'] ); ?><?php if ( $progress['complete'] ) { echo ' · 年度目标已达成'; } ?></span>
                </div>
                <div class="hiwaldorf-donation-track" role="progressbar" aria-label="年度捐赠进度" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( number_format( $progress['width'], 4, '.', '' ) ); ?>" aria-valuetext="<?php echo esc_attr( $raised . '元 / ' . $goal . '元，' . $progress['percent'] ); ?>">
                    <span class="hiwaldorf-donation-fill" style="width:<?php echo esc_attr( number_format( $progress['width'], 6, '.', '' ) ); ?>%"></span>
                </div>
            </div>
            <a class="hiwaldorf-donation-cta" href="<?php echo esc_url( home_url( '/support' ) ); ?>"><?php echo esc_html( $settings['button'] ); ?> <span aria-hidden="true">→</span></a>
        </div>
    </section>
    <?php
}
