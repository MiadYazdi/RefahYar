<?php
/**
 * 🛡 نگهبان سرویس پیامک — نسخه ۳.۸۰.۰
 *
 * متن کارفرما: «الان پیامک سایت هم غیرفعال شده، درستش کن سریع».
 *
 * 🔎 بررسی شد: کد سامانهٔ پیامک در نسخه‌های ۳.۷۵ تا ۳.۷۹ **حتی یک بایت**
 * هم عوض نشده (md5 یکسان) و مسیر سفارشی‌سازی هم روی وردپرس واقعی آزموده
 * شد: ذخیرهٔ یک تنظیم، بقیه را پاک نمی‌کند. یعنی فقط تیک «فعال» خاموش
 * شده بود — ولی معلوم نبود **کی** و **از کجا**.
 *
 * این فایل سه کار می‌کند تا دیگر بی‌صدا اتفاق نیفتد:
 *
 *   ۱ 📝 هر روشن/خاموش شدن پیامک ثبت می‌شود (زمان · کاربر · از کجا)
 *   ۲ 🔴 اگر خاموش باشد، در **همهٔ** صفحه‌های پیشخوان هشدار قرمز می‌آید
 *       (قبلاً فقط در صفحه‌های نظرسنجی دیده می‌شد)
 *   ۳ ⚡ دکمهٔ «همین حالا روشن کن» روی همان هشدار — یک کلیک
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'PZ_SV_SMS_LOG', 'pz_sv_sms_toggle_log' );


/* ═══════════════════════════════════════════════════
 *  ۱) ثبت هر تغییرِ روشن/خاموش
 *
 *  به option وصل می‌شود، نه به فرم — پس هر مسیری که مقدار را
 *  عوض کند (صفحهٔ تنظیمات · سفارشی‌سازی · افزونه · کد) ثبت می‌شود.
 * ═══════════════════════════════════════════════════ */

add_action( 'update_option_pz_sv_sms_cfg', 'pz_sv_sms_log_toggle', 10, 2 );
add_action( 'add_option_pz_sv_sms_cfg', function ( $name, $value ) {
	pz_sv_sms_log_toggle( [], $value );
}, 10, 2 );

function pz_sv_sms_log_toggle( $old, $new ) {

	$o = (int) ( is_array( $old ) ? ( $old['enabled'] ?? 0 ) : 0 );
	$n = (int) ( is_array( $new ) ? ( $new['enabled'] ?? 0 ) : 0 );

	if ( $o === $n ) return;                    /* فقط وقتی واقعاً عوض شد */

	$who = 'نامعلوم';
	if ( function_exists( 'wp_get_current_user' ) ) {
		$u = wp_get_current_user();
		if ( $u && $u->ID ) $who = $u->display_name ?: $u->user_login;
	}

	/* از کجا عوض شد؟ */
	$from = 'کد یا افزونه';
	if ( ! empty( $_POST['pz_sv_sms_save'] ) ) {                  // phpcs:ignore
		$from = 'صفحهٔ تنظیمات پیامک';
	} elseif ( ! empty( $_POST['pz_sv_sms_quick_on'] ) ) {        // phpcs:ignore
		$from = 'دکمهٔ «همین حالا روشن کن»';
	} elseif ( ! empty( $_POST['customized'] ) || ! empty( $_REQUEST['customize_changeset_uuid'] ) ) { // phpcs:ignore
		$from = 'سفارشی‌سازی';
	} elseif ( defined( 'WP_CLI' ) && WP_CLI ) {
		$from = 'خط فرمان';
	}

	$log   = get_option( PZ_SV_SMS_LOG, [] );
	$log   = is_array( $log ) ? $log : [];
	$log[] = [
		'at'   => current_time( 'mysql' ),
		'who'  => $who,
		'from' => $from,
		'to'   => $n ? 'روشن' : 'خاموش',
		'ip'   => function_exists( 'pz_car_ip' ) ? pz_car_ip() : '',
	];

	/* فقط ۲۰ مورد آخر نگه داشته می‌شود */
	if ( count( $log ) > 20 ) $log = array_slice( $log, -20 );

	update_option( PZ_SV_SMS_LOG, $log, false );
}

/** تاریخچهٔ روشن/خاموش شدن پیامک — تازه‌ترین اول */
function pz_sv_sms_toggle_log() {
	$log = get_option( PZ_SV_SMS_LOG, [] );
	$log = is_array( $log ) ? $log : [];
	return array_reverse( $log );
}


/* ═══════════════════════════════════════════════════
 *  ۲) هشدار در همهٔ صفحه‌های پیشخوان + دکمهٔ روشن کردن
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_init', function () {

	if ( empty( $_POST['pz_sv_sms_quick_on'] ) ) return;
	if ( ! current_user_can( 'manage_options' ) ) return;

	check_admin_referer( 'pz_sv_sms_quick_on' );

	$cfg = pz_sv_sms_cfg();
	$cfg['enabled'] = 1;
	update_option( 'pz_sv_sms_cfg', $cfg, false );

	wp_safe_redirect( add_query_arg( 'pz_sms_on', '1',
		wp_get_referer() ?: admin_url( 'admin.php?page=pz-survey-sms' ) ) );
	exit;
} );

add_action( 'admin_notices', function () {

	if ( ! current_user_can( 'manage_options' ) ) return;
	if ( ! function_exists( 'pz_sv_sms_cfg' ) ) return;

	/* پیام موفقیت بعد از روشن کردن */
	if ( ! empty( $_GET['pz_sms_on'] ) ) {   // phpcs:ignore
		echo '<div class="notice notice-success is-dismissible"><p>'
			. '✅ سرویس پیامک <strong>روشن شد</strong>. '
			. 'یک پیامک آزمایشی بفرستید تا مطمئن شوید.</p></div>';
	}

	$cfg = pz_sv_sms_cfg();
	if ( ! empty( $cfg['enabled'] ) ) return;          /* روشن است — هشدار لازم نیست */

	/* در خود صفحهٔ تنظیمات پیامک، هشدار مفصل‌تری از قبل هست */
	$scr = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $scr && strpos( (string) $scr->id, 'pz-survey-sms' ) !== false ) return;

	$log  = pz_sv_sms_toggle_log();
	$last = $log[0] ?? null;
	$url  = admin_url( 'admin.php?page=pz-survey-sms' );
	?>
	<div class="notice notice-error" style="border-right-width:5px">
		<p style="font-size:14px;margin-bottom:6px">
			<strong>🔴 سرویس پیامک خاموش است</strong> —
			کاربران نظرسنجی <u>بدون کد تأیید</u> وارد می‌شوند و کد ورود برایشان پیامک نمی‌شود.
		</p>

		<?php if ( $last ) : ?>
			<p style="margin:4px 0;color:#646970;font-size:13px">
				آخرین تغییر: <strong><?php echo esc_html( $last['to'] ); ?></strong>
				· <?php echo esc_html( $last['at'] ); ?>
				· توسط <strong><?php echo esc_html( $last['who'] ); ?></strong>
				· از «<?php echo esc_html( $last['from'] ); ?>»
			</p>
		<?php endif; ?>

		<p>
			<form method="post" style="display:inline">
				<?php wp_nonce_field( 'pz_sv_sms_quick_on' ); ?>
				<button type="submit" name="pz_sv_sms_quick_on" value="1" class="button button-primary">
					⚡ همین حالا روشن کن
				</button>
			</form>
			<a class="button" href="<?php echo esc_url( $url ); ?>">📱 رفتن به تنظیمات پیامک</a>
		</p>
	</div>
	<?php
} );
