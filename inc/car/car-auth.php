<?php
/**
 * 🚗 سامانه خودرو — ورود با کد ملی و پیامک
 *
 * مسیر ورود:
 *   ۱ کاربر کد ملی + موبایل می‌دهد
 *   ۲ در جدول افراد مجاز جستجو می‌شود
 *   ۳ اگر نبود → رد
 *   ۴ اگر بود → پیامک کد تأیید
 *   ۵ کد را وارد می‌کند → نشست باز می‌شود
 *
 * ⚠️ نکتهٔ امنیتی کارفرما (تأییدشده):
 * حتی اگر کسی رمز پیامک را داشته باشد، بدون بودن در
 * فهرست افراد مجاز نمی‌تواند وارد شود. فهرست، دروازهٔ
 * اصلی است نه پیامک.
 *
 * @package RefahYar
 * @since   3.13.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) نشست
 * ═══════════════════════════════════════════════════ */

function pz_car_session_ttl() {
	$h = (int) pz_car_opt( 'session_hours', 4 );
	if ( $h < 1 )  $h = 4;
	if ( $h > 72 ) $h = 72;
	return $h * HOUR_IN_SECONDS;
}

/**
 * ⏳ مدت «بی‌کاری» مجاز — نسخه ۳.۲۹.۰
 *
 * خواستهٔ کارفرما: «اگر ۵ دقیقه کار نکرد بره بیرون».
 * جدا از session_hours است که سقف مطلق نشست را می‌سازد.
 * صفر یعنی خاموش.
 */
function pz_car_idle_ttl() {
	$m = (int) pz_car_opt( 'session_idle', 5 );
	if ( $m <= 0 ) return 0;
	return min( 240, max( 1, $m ) ) * MINUTE_IN_SECONDS;
}

function pz_car_sign( $payload ) {
	return hash_hmac( 'sha256', $payload, wp_hash( 'pz_car_sess', 'auth' ) );
}

function pz_car_login( $nid ) {
	/* 🔴 نسخه ۳.۲۹.۰ — ساختار توکن: nid|expire|last|signature
	   «last» = آخرین فعالیت؛ داخل امضا است پس قابل جعل نیست. */
	$exp     = time() + pz_car_session_ttl();
	$payload = $nid . '|' . $exp . '|' . time();
	$token   = $payload . '|' . pz_car_sign( $payload );

	setcookie( PZ_CAR_COOKIE, $token, [
		'expires'  => $exp,
		'path'     => COOKIEPATH ?: '/',
		'domain'   => COOKIE_DOMAIN,
		'secure'   => is_ssl(),
		'httponly' => true,
		'samesite' => 'Lax',
	] );

	$_COOKIE[ PZ_CAR_COOKIE ] = $token;
	pz_car_log( 'login', 'ورود موفق', $nid );
}

function pz_car_logout() {
	$nid = pz_car_current_nid();

	setcookie( PZ_CAR_COOKIE, '', [
		'expires'  => time() - 3600,
		'path'     => COOKIEPATH ?: '/',
		'domain'   => COOKIE_DOMAIN,
		'secure'   => is_ssl(),
		'httponly' => true,
		'samesite' => 'Lax',
	] );

	unset( $_COOKIE[ PZ_CAR_COOKIE ] );
	if ( $nid ) pz_car_log( 'logout', 'خروج', $nid );
}

/**
 * کد ملی کاربر واردشده یا رشتهٔ خالی
 */
function pz_car_current_nid() {
	static $cache = null;
	if ( $cache !== null ) return $cache;

	$cache = '';

	$parts = pz_car_token_parts( $_COOKIE[ PZ_CAR_COOKIE ] ?? '' );
	if ( ! $parts ) return '';

	list( $nid, $exp, $last ) = $parts;

	/* 🔴 نسخه ۳.۲۹.۰ — بی‌کاری بیش از حد = نشست بسته */
	$idle = pz_car_idle_ttl();
	if ( $idle && ( time() - $last ) > $idle ) return '';

	$cache = preg_replace( '/\D/', '', $nid );
	return $cache;
}

/**
 * باز کردن توکن — فقط امضا و سقف مطلق
 *
 * توکن‌های سه‌تکهٔ قدیمی هم پذیرفته می‌شوند تا کاربرانی که
 * همین الان وارد‌ند بیرون نیفتند؛ در اولین لمس ارتقا می‌یابند.
 *
 * @return array|false [ nid, exp, last ]
 */
function pz_car_token_parts( $raw ) {
	if ( ! $raw || ! is_string( $raw ) ) return false;

	$p = explode( '|', $raw );

	if ( count( $p ) === 3 ) {
		list( $nid, $exp, $sig ) = $p;
		if ( ! hash_equals( pz_car_sign( $nid . '|' . $exp ), (string) $sig ) ) return false;
		if ( (int) $exp < time() ) return false;
		return [ $nid, (int) $exp, time() ];
	}

	if ( count( $p ) !== 4 ) return false;

	list( $nid, $exp, $last, $sig ) = $p;

	if ( ! hash_equals( pz_car_sign( $nid . '|' . $exp . '|' . $last ), (string) $sig ) ) return false;
	if ( (int) $exp < time() ) return false;

	return [ $nid, (int) $exp, (int) $last ];
}

/**
 * آیا نشست به دلیل بی‌کاری بسته شده؟ — فقط از روی کوکی
 */
function pz_car_idle_expired() {
	$idle = pz_car_idle_ttl();
	if ( ! $idle ) return false;

	$parts = pz_car_token_parts( $_COOKIE[ PZ_CAR_COOKIE ] ?? '' );
	if ( ! $parts ) return false;

	return ( time() - $parts[2] ) > $idle;
}

/**
 * 🔄 ثبت فعالیت — حداکثر هر ۶۰ ثانیه یک بار کوکی را تازه می‌کند
 */
function pz_car_touch() {
	if ( headers_sent() ) return false;

	$parts = pz_car_token_parts( $_COOKIE[ PZ_CAR_COOKIE ] ?? '' );
	if ( ! $parts ) return false;

	list( $nid, $exp, $last ) = $parts;

	$idle = pz_car_idle_ttl();
	if ( $idle && ( time() - $last ) > $idle ) return false;

	/* 🔴 باگ ۵۰ — توکن قدیمیِ سه‌تکه باید فوراً ارتقا یابد،
	   وگرنه «زمان فعالیت» همیشه تازه خوانده می‌شود و کاربران
	   واردشدهٔ فعلی از قانون بی‌کاری معاف می‌مانند. */
	$legacy = ( substr_count( (string) ( $_COOKIE[ PZ_CAR_COOKIE ] ?? '' ), '|' ) === 2 );

	if ( ! $legacy && ( time() - $last ) < 60 ) return true;

	$payload = $nid . '|' . $exp . '|' . time();
	$token   = $payload . '|' . pz_car_sign( $payload );

	setcookie( PZ_CAR_COOKIE, $token, [
		'expires'  => $exp,
		'path'     => COOKIEPATH ?: '/',
		'domain'   => COOKIE_DOMAIN,
		'secure'   => is_ssl(),
		'httponly' => true,
		'samesite' => 'Lax',
	] );

	$_COOKIE[ PZ_CAR_COOKIE ] = $token;
	return true;
}

function pz_car_is_logged_in() {
	return pz_car_current_nid() !== '';
}

/**
 * ردیف فرد مجاز
 */
function pz_car_person( $nid = '' ) {
	global $wpdb;

	$nid = $nid ?: pz_car_current_nid();
	if ( ! $nid ) return null;
	if ( ! pz_car_table_exists( 'person' ) ) return null;

	$tb = pz_car_table( 'person' );
	return $wpdb->get_row(
		$wpdb->prepare( "SELECT * FROM {$tb} WHERE nid = %s AND active = 1", $nid )
	);
}


/* ═══════════════════════════════════════════════════
 *  ۲) گام یک — بررسی و ارسال پیامک
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_car_send_code',        'pz_car_send_code' );
add_action( 'wp_ajax_nopriv_pz_car_send_code', 'pz_car_send_code' );

function pz_car_send_code() {

	if ( ! check_ajax_referer( 'pz_car', 'nonce', false ) ) {
		wp_send_json_error( [ 'msg' => 'صفحه را تازه کنید و دوباره تلاش کنید.' ], 403 );
	}
	if ( ! pz_car_opt( 'enabled', 1 ) ) {
		wp_send_json_error( [ 'msg' => 'سامانه موقتاً غیرفعال است.' ], 403 );
	}

	$nid    = preg_replace( '/\D/', '', pz_car_fa_digits( wp_unslash( $_POST['nid'] ?? '' ) ) );
	$mobile = pz_car_clean_mobile( wp_unslash( $_POST['mobile'] ?? '' ) );

	/* ── محدودیت تلاش — ضد حملهٔ فهرست‌برداری ── */
	$ip   = pz_car_ip();
	$gkey = 'pz_car_try_' . md5( $ip );
	$tries = (int) get_transient( $gkey );

	if ( $tries >= 10 ) {
		wp_send_json_error( [
			'msg' => 'تلاش بیش از حد. ۱۵ دقیقه بعد دوباره امتحان کنید.',
		], 429 );
	}

	if ( strlen( $nid ) !== 10 ) {
		set_transient( $gkey, $tries + 1, 15 * MINUTE_IN_SECONDS );
		wp_send_json_error( [ 'msg' => 'کد ملی باید ۱۰ رقم باشد.', 'field' => 'nid' ] );
	}
	if ( ! pz_car_check_nid( $nid ) ) {
		set_transient( $gkey, $tries + 1, 15 * MINUTE_IN_SECONDS );
		wp_send_json_error( [ 'msg' => 'کد ملی معتبر نیست.', 'field' => 'nid' ] );
	}
	if ( ! $mobile ) {
		wp_send_json_error( [ 'msg' => 'شماره موبایل درست نیست. مثال: ۰۹۱۲۱۲۳۴۵۶۷', 'field' => 'mobile' ] );
	}

	/* ── جستجو در فهرست مجازِ ورود ──
	   🔑 ۵.۰.۰ — کلید ورود دیگر «فهرست خودرو» نیست؛ فهرست جدای
	   «کارکنان سازمان» (wp_pz_people) است. خواستهٔ کارفرما:
	   «افراد به سامانه اضافه کنم، به خودرو اضافه می‌شود — جدا کن». */
	global $wpdb;

	$row = function_exists( 'pz_login_person' ) ? pz_login_person( $nid ) : null;

	if ( ! $row && ! function_exists( 'pz_login_person' ) && ! pz_car_table_exists( 'person' ) ) {
		wp_send_json_error( [ 'msg' => 'سامانه هنوز راه‌اندازی نشده است.' ], 500 );
	}

	if ( ! $row ) {
		set_transient( $gkey, $tries + 1, 15 * MINUTE_IN_SECONDS );
		pz_car_log( 'deny', 'کد ملی در فهرست نبود', $nid );
		wp_send_json_error( [
			/* ۳.۵۷.۰ — متن پیش‌فرض از یک منبع واحد */
			'msg' => pz_car_opt( 'msg_not_allowed',
				function_exists( 'pz_car_msg_not_allowed_default' )
					? pz_car_msg_not_allowed_default()
					: 'کد ملی شما در فهرست مجاز این طرح نیست. در صورت اشتباه با پشتیبانی تماس بگیرید.' ),
		] );
	}

	/* ── موبایل باید با ثبت‌شده یکی باشد ── */
	$saved = pz_car_clean_mobile( $row->mobile );

	if ( $saved && $saved !== $mobile ) {
		set_transient( $gkey, $tries + 1, 15 * MINUTE_IN_SECONDS );
		pz_car_log( 'deny', 'موبایل با فهرست نخواند', $nid );
		wp_send_json_error( [
			'msg'   => 'شماره موبایل با اطلاعات ثبت‌شده مطابقت ندارد.',
			'field' => 'mobile',
		] );
	}

	/* اگر در فهرست موبایل نبود، همین را ثبت می‌کنیم */
	if ( ! $saved ) {
		if ( function_exists( 'pz_login_touch_mobile' ) ) {
			pz_login_touch_mobile( $row, $mobile );
		} elseif ( pz_car_table_exists( 'person' ) ) {
			$wpdb->update( pz_car_table( 'person' ), [ 'mobile' => $mobile ],
				[ 'id' => $row->id ], [ '%s' ], [ '%d' ] );
		}
	}

	/* ═══════════════════════════════════════════════
	 * 🧪 نسخه ۳.۸۵.۰ — ورود با «کد ثابت» برای یک کد ملی مشخص
	 *
	 * خواستهٔ کارفرما:
	 *   «یکاری کن محمد میعاد یزدی با یه کد ثابت وارد سامانه بشه
	 *    و هی کد نفرسته، چون من طراحم می‌خوام وارد بشم هی کد
	 *    بگیرم که اعتبار حساب تموم میشه»
	 *
	 * چطور کار می‌کند؟
	 *   دو تنظیم تازه در «خودرو ← تنظیمات»: کد ملی + کد ثابت.
	 *   اگر هر دو پر باشند و کد ملیِ واردشده دقیقاً همان باشد،
	 *   به‌جای ساختن کد تصادفی و پیامک کردنش، همان کد ثابت در
	 *   جدول OTP ذخیره می‌شود. بقیهٔ مسیر (مرحلهٔ تأیید) دست‌نخورده
	 *   می‌ماند، پس هیچ راه میان‌بری به سامانه باز نمی‌شود.
	 *
	 * 🔴 نکته‌های ایمنی — عمداً این‌طور نوشته شده:
	 *   · پیش‌فرض **خالی** است؛ تا مدیر پرش نکند هیچ اثری ندارد
	 *   · همهٔ نگهبان‌های بالا (کد ملی معتبر · در فهرست مجاز بودن ·
	 *     خواندنِ موبایل با فهرست · سقف ۱۰ تلاش) قبلاً اجرا شده‌اند
	 *   · هر بار در «گزارش فعالیت» با برچسب dev_code ثبت می‌شود
	 *   · فاصلهٔ ۲ دقیقه‌ای عمداً ست نمی‌شود تا طراح پشت‌سر‌هم وارد شود
	 * ═══════════════════════════════════════════════ */
	$dev_code = pz_car_dev_code_for( $nid );

	if ( $dev_code !== '' ) {
		pz_car_store_code( $nid, $mobile, $dev_code );
		pz_car_log( 'dev_code', 'ورود با کد ثابت — پیامکی ارسال نشد', $nid );

		wp_send_json_success( [
			'msg'    => 'کد ثابت برای این کد ملی فعال است — پیامکی ارسال نشد. همان کد همیشگی را وارد کنید.',
			'masked' => pz_car_mask_mobile( $mobile ),
			'left'   => 0,
			'dev'    => 1,
		] );
	}

	/* ── فاصلهٔ بین دو پیامک ──
	 *
	 * 🐛 باگ ۵۶ — نسخه ۳.۴۱.۰
	 * قبلاً فقط جملهٔ «کد قبلی هنوز معتبر است. کمی صبر کنید.»
	 * برگردانده می‌شد و کاربر در مرحلهٔ اول گیر می‌افتاد: کد را
	 * روی گوشی داشت ولی هیچ کادری برای وارد کردنش نبود و هرچه
	 * دکمه را می‌زد همان جمله تکرار می‌شد (گزارش واقعی کارفرما).
	 *
	 * حالا همراه پیام، **شمارهٔ ماسک‌شده** و **ثانیه‌های باقی‌مانده**
	 * هم می‌رود تا مرورگر بتواند کاربر را مستقیم ببرد به کادر کد.
	 */
	$wkey  = 'pz_car_wait_' . md5( $nid );
	$until = (int) get_transient( $wkey );

	if ( $until ) {
		/* مقدارِ قدیمی «۱» بود؛ برای سازگاری اگر مهر زمانی نبود
		   کل فاصله را باقی‌مانده حساب می‌کنیم. */
		$left = $until > 1000000000 ? max( 1, $until - time() ) : pz_car_resend_wait();

		wp_send_json_error( [
			'msg'    => 'کدی که قبلاً برایتان پیامک شد هنوز معتبر است — همان را وارد کنید.',
			'wait'   => 1,
			'left'   => $left,
			'masked' => pz_car_mask_mobile( $mobile ),
		], 429 );
	}

	/* ── ساخت و ارسال کد ── */
	$code = pz_car_make_code();

	pz_car_store_code( $nid, $mobile, $code );

	$text = pz_car_opt( 'sms_text', 'کد ورود شما به سامانه ثبت‌نام خودرو: {code}' );
	$text = str_replace( [ '{code}', '{name}' ],
		[ $code, $row->first_name . ' ' . $row->last_name ], $text );

	$sent = false;
	if ( function_exists( 'pz_sv_send_examplesms' ) ) {
		$res  = pz_sv_send_examplesms( $mobile, $text );
		$sent = ! is_wp_error( $res );

		if ( ! $sent ) {
			pz_car_log( 'sms_fail', $res->get_error_message(), $nid );
		}
	}

	if ( ! $sent ) {
		wp_send_json_error( [
			'msg' => 'ارسال پیامک ناموفق بود. لطفاً بعداً تلاش کنید یا با پشتیبانی تماس بگیرید.',
		], 500 );
	}

	/* نسخه ۳.۴۱.۰ — به‌جای عدد ۱، مهر زمانیِ پایان فاصله ذخیره
	   می‌شود تا بتوانیم «چند ثانیه مانده» را دقیق بگوییم. */
	$wait = pz_car_resend_wait();
	set_transient( $wkey, time() + $wait, $wait );
	pz_car_log( 'sms', 'کد ارسال شد', $nid );

	wp_send_json_success( [
		'msg'    => 'کد تأیید به شمارهٔ شما پیامک شد.',
		'masked' => pz_car_mask_mobile( $mobile ),
		'left'   => $wait,
	] );
}

/**
 * ذخیرهٔ کد — از جدول OTP نظرسنجی استفاده می‌کنیم
 * چون ساختارش دقیقاً همین کار را می‌کند.
 */
function pz_car_store_code( $nid, $mobile, $code ) {
	global $wpdb;

	if ( ! function_exists( 'pz_sv_table_otp' ) ) return;

	if ( function_exists( 'pz_sv_install_otp_table' ) ) {
		$t   = pz_sv_table_otp();
		$has = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) );
		if ( ! $has ) pz_sv_install_otp_table();
	}

	$now = current_time( 'mysql' );

	/* نسخه ۳.۴۱.۰ — اعتبار کد هیچ‌وقت کوتاه‌تر از فاصلهٔ ارسال
	   دوباره نباشد، وگرنه کاربر در بن‌بست می‌افتد: کدش منقضی شده
	   ولی اجازهٔ گرفتن کد تازه هم ندارد. */
	$ttl = max( 3 * MINUTE_IN_SECONDS, pz_car_resend_wait() + MINUTE_IN_SECONDS );
	$exp = date( 'Y-m-d H:i:s', strtotime( $now ) + $ttl );

	/* کدهای قبلی همین فرد باطل می‌شوند */
	$wpdb->update( pz_sv_table_otp(), [ 'used' => 1 ],
		[ 'nid' => $nid, 'used' => 0 ], [ '%d' ], [ '%s', '%d' ] );

	$wpdb->insert( pz_sv_table_otp(), [
		'mobile'     => $mobile,
		'nid'        => $nid,
		'code_hash'  => pz_car_hash_code( $code ),
		'tries'      => 0,
		'sent_at'    => $now,
		'expires_at' => $exp,
		'used'       => 0,
		'ip'         => pz_car_ip(),
	], [ '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%s' ] );
}

function pz_car_hash_code( $code ) {
	return hash_hmac( 'sha256', (string) $code, wp_salt( 'auth' ) );
}

/**
 * 🔢 تعداد رقم کد پیامکی — نسخه ۳.۴۱.۰  (باگ ۵۷)
 *
 * چه بود؟ سرور کد **۵ رقمی** می‌ساخت (wp_rand(10000,99999)) ولی
 * جاوااسکریپت منتظر **۶ رقم** بود تا خودکار وارد شود. یعنی
 * خواستهٔ کارفرما («کد را بزند، بدون اینتر برود داخل») هیچ‌وقت
 * کار نمی‌کرد و کاربر فکر می‌کرد سامانه خراب است.
 *
 * حالا عدد سخت‌نوشته نیست: یک تنظیم است (مثل سامانهٔ نظرسنجی)
 * و مرورگر هم همین عدد را از سرور می‌گیرد. هر وقت کارفرما آن
 * را عوض کند، هر دو طرف با هم عوض می‌شوند.
 */
function pz_car_code_len() {
	return max( 4, min( 8, (int) pz_car_opt( 'code_len', 5 ) ) );
}

/**
 * 🧪 نسخه ۳.۸۶.۰ — کد ثابتِ ورود برای یک یا چند نفر
 *
 * خواستهٔ تازهٔ کارفرما:
 *   «قابلیت بدون پیامک وارد شدن رو یجوری بزار، من اگر خواستم
 *    چند نفر از تیم بتونن وارد بشن»
 *
 * پس تنظیم `dev_nid` دیگر یک کد ملی نیست؛ یک **فهرست** است.
 * هر خط (یا جدا شده با کاما) می‌تواند دو شکل داشته باشد:
 *
 *   4480185471            → کد مشترک (تنظیم `dev_code`) را می‌گیرد
 *   0061255890:24680      → کد اختصاصی خودش را می‌گیرد
 *
 * 🔴 اگر فهرست خالی باشد، یا فردی کد نداشته باشد (نه اختصاصی
 * نه مشترک)، تابع رشتهٔ خالی برمی‌گرداند یعنی «خاموش» — و مسیر
 * عادی پیامک طی می‌شود.
 *
 * @param  string $nid کد ملیِ پاک‌شده (۱۰ رقم)
 * @return string کد ثابت، یا رشتهٔ خالی اگر خاموش باشد
 */
function pz_car_dev_code_for( $nid ) {

	$raw = trim( pz_car_fa_digits( (string) pz_car_opt( 'dev_nid', '' ) ) );
	if ( $raw === '' ) return '';

	$shared = preg_replace( '/\D/', '',
		pz_car_fa_digits( (string) pz_car_opt( 'dev_code', '' ) ) );

	$nid = preg_replace( '/\D/', '', (string) $nid );
	if ( $nid === '' ) return '';

	/* جداکننده: خط تازه · کاما (لاتین و فارسی) · نقطه‌ویرگول · فاصله */
	$items = preg_split( '/[\r\n,،;؛\s]+/u', $raw, -1, PREG_SPLIT_NO_EMPTY );

	foreach ( (array) $items as $item ) {

		$code = $shared;

		/* شکل «کدملی:کد» */
		if ( strpos( $item, ':' ) !== false ) {
			list( $item, $own ) = explode( ':', $item, 2 );
			$code = preg_replace( '/\D/', '', $own );
		}

		$item = preg_replace( '/\D/', '', $item );
		if ( $item === '' ) continue;

		/* 🔴 مقایسهٔ سخت‌گیرانه — نه شباهت، نه پیشوند */
		if ( $item !== $nid ) continue;

		/* پیدا شد ولی کدی ندارد → خاموش */
		return $code === '' ? '' : $code;
	}

	return '';
}

/**
 * 🧪 ۳.۸۶.۰ — چند نفر الان بدون پیامک وارد می‌شوند؟ (برای نمایش در تنظیمات)
 *
 * @return int
 */
function pz_car_dev_count() {
	$raw = trim( pz_car_fa_digits( (string) pz_car_opt( 'dev_nid', '' ) ) );
	if ( $raw === '' ) return 0;

	$n = 0;
	foreach ( (array) preg_split( '/[\r\n,،;؛\s]+/u', $raw, -1, PREG_SPLIT_NO_EMPTY ) as $item ) {
		$only = preg_replace( '/\D/', '', strpos( $item, ':' ) !== false
			? substr( $item, 0, strpos( $item, ':' ) ) : $item );
		if ( $only !== '' && pz_car_dev_code_for( $only ) !== '' ) $n++;
	}
	return $n;
}

/**
 * ساخت کد با طول تنظیم‌شده
 */
function pz_car_make_code() {
	$len = pz_car_code_len();
	$min = (int) str_pad( '1', $len, '0' );   /* 5 رقم → 10000 */
	$max = (int) str_pad( '9', $len, '9' );   /* 5 رقم → 99999 */
	return (string) wp_rand( $min, $max );
}

/**
 * ⏱ فاصلهٔ مجاز تا ارسال دوبارهٔ پیامک (ثانیه) — قابل تنظیم
 */
function pz_car_resend_wait() {
	return max( 30, min( 600, (int) pz_car_opt( 'resend_wait', 120 ) ) );
}

function pz_car_mask_mobile( $m ) {
	if ( strlen( $m ) !== 11 ) return '';
	return pz_car_fa_num( substr( $m, 0, 4 ) . '***' . substr( $m, -3 ) );
}


/* ═══════════════════════════════════════════════════
 *  ۳) گام دو — بررسی کد
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_car_verify',        'pz_car_verify' );
add_action( 'wp_ajax_nopriv_pz_car_verify', 'pz_car_verify' );

function pz_car_verify() {

	if ( ! check_ajax_referer( 'pz_car', 'nonce', false ) ) {
		wp_send_json_error( [ 'msg' => 'صفحه را تازه کنید.' ], 403 );
	}

	$nid    = preg_replace( '/\D/', '', pz_car_fa_digits( wp_unslash( $_POST['nid'] ?? '' ) ) );
	$code   = preg_replace( '/\D/', '', pz_car_fa_digits( wp_unslash( $_POST['code'] ?? '' ) ) );
	$mobile = pz_car_clean_mobile( wp_unslash( $_POST['mobile'] ?? '' ) );

	if ( strlen( $nid ) !== 10 || $code === '' ) {
		wp_send_json_error( [ 'msg' => 'کد تأیید را وارد کنید.' ] );
	}

	global $wpdb;

	if ( ! function_exists( 'pz_sv_table_otp' ) ) {
		wp_send_json_error( [ 'msg' => 'سامانهٔ تأیید در دسترس نیست.' ], 500 );
	}

	/* 🔴 لایهٔ امنیتی نسخه ۳.۱۸.۰ — باگ ۴۱
	   قبلاً کد فقط با nid مقایسه می‌شد. حالا **هم کد ملی و
	   هم موبایل** باید با همان چیزی بخوانند که کد برایش
	   فرستاده شده. این جلوی هر نوع جابه‌جایی را می‌گیرد. */
	$t   = pz_sv_table_otp();
	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$t} WHERE nid = %s AND used = 0
		 ORDER BY id DESC LIMIT 1", $nid
	) );

	/* موبایل ارسالی باید با موبایلی که کد به آن رفته یکی باشد */
	if ( $row && $mobile && $row->mobile !== $mobile ) {
		pz_car_log( 'blocked', 'موبایل با مرحلهٔ اول نخواند', $nid );
		wp_send_json_error( [
			'msg'     => 'اطلاعات با مرحلهٔ قبل مطابقت ندارد. از ابتدا شروع کنید.',
			'expired' => 1,
		], 403 );
	}

	if ( ! $row ) {
		wp_send_json_error( [ 'msg' => 'کدی برای شما ثبت نشده. دوباره درخواست کنید.' ] );
	}

	if ( strtotime( $row->expires_at ) < time() ) {
		wp_send_json_error( [ 'msg' => 'کد منقضی شده است. دوباره درخواست کنید.', 'expired' => 1 ] );
	}

	if ( (int) $row->tries >= 5 ) {
		$wpdb->update( $t, [ 'used' => 1 ], [ 'id' => $row->id ], [ '%d' ], [ '%d' ] );
		wp_send_json_error( [ 'msg' => 'تلاش زیاد. کد جدید درخواست کنید.', 'expired' => 1 ] );
	}

	if ( ! hash_equals( $row->code_hash, pz_car_hash_code( $code ) ) ) {
		$wpdb->update( $t, [ 'tries' => (int) $row->tries + 1 ],
			[ 'id' => $row->id ], [ '%d' ], [ '%d' ] );
		pz_car_log( 'code_bad', 'کد اشتباه', $nid );

		$left = 5 - ( (int) $row->tries + 1 );
		wp_send_json_error( [
			'msg' => $left > 0
				? sprintf( 'کد اشتباه است. %s تلاش دیگر دارید.', pz_car_fa_num( $left ) )
				: 'کد اشتباه است.',
		] );
	}

	/* ── کد درست ──
	   🔴 لایهٔ آخر: قبل از ساخت نشست، دوباره از فهرست مجاز
	   بررسی می‌شود. اگر بین مرحلهٔ اول و دوم، فرد از فهرست
	   حذف یا غیرفعال شده باشد، اجازهٔ ورود ندارد. */
	/* 🔑 ۵.۰.۰ — فهرست ورود، نه فهرست خودرو */
	$person = function_exists( 'pz_login_person' ) ? pz_login_person( $nid ) : pz_car_person( $nid );

	if ( ! $person ) {
		pz_car_log( 'blocked', 'در فهرست مجاز نبود هنگام تأیید', $nid );
		wp_send_json_error( [
			'msg' => 'دسترسی شما به این سامانه وجود ندارد.',
		], 403 );
	}

	/* موبایل ثبت‌شده باید با موبایل کد یکی باشد */
	$saved = pz_car_clean_mobile( $person->mobile );
	if ( $saved && $row->mobile && $saved !== $row->mobile ) {
		pz_car_log( 'blocked', 'موبایل فهرست با کد نخواند', $nid );
		wp_send_json_error( [
			'msg'     => 'اطلاعات شما تغییر کرده است. دوباره از ابتدا وارد شوید.',
			'expired' => 1,
		], 403 );
	}

	$wpdb->update( $t, [ 'used' => 1 ], [ 'id' => $row->id ], [ '%d' ], [ '%d' ] );
	delete_transient( 'pz_car_try_' . md5( pz_car_ip() ) );

	pz_car_login( $nid );
	pz_car_ensure_reg( $nid );

	wp_send_json_success( [ 'msg' => 'خوش آمدید.', 'redirect' => pz_car_page_url() ] );
}

/**
 * اگر ردیف ثبت‌نام نیست، بساز و از فهرست مجاز پر کن
 */
function pz_car_ensure_reg( $nid ) {

	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();
	global $wpdb;

	if ( ! pz_car_table_exists( 'reg' ) ) return null;

	$tb  = pz_car_table( 'reg' );
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tb} WHERE nid = %s", $nid ) );

	if ( $row ) return $row;

	$p = pz_car_person( $nid );
	if ( ! $p ) return null;

	$wpdb->insert( $tb, [
		'nid'        => $nid,
		'first_name' => $p->first_name,
		'last_name'  => $p->last_name,
		'mobile'     => $p->mobile,
		'unit'       => $p->unit,
		'region'     => $p->region,
		'amount'     => pz_car_amount(),
		'step'       => 1,
		'status'     => 'draft',
		'created_at' => current_time( 'mysql' ),
	], [ '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s' ] );

	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tb} WHERE nid = %s", $nid ) );
}

/**
 * ردیف ثبت‌نام کاربر فعلی
 */
function pz_car_reg( $nid = '' ) {
	global $wpdb;

	$nid = $nid ?: pz_car_current_nid();
	if ( ! $nid || ! pz_car_table_exists( 'reg' ) ) return null;

	$tb = pz_car_table( 'reg' );
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tb} WHERE nid = %s", $nid ) );
}


/* ═══════════════════════════════════════════════════
 *  ۴) خروج
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_car_logout',        'pz_car_do_logout' );
add_action( 'wp_ajax_nopriv_pz_car_logout', 'pz_car_do_logout' );

function pz_car_do_logout() {
	if ( ! check_ajax_referer( 'pz_car', 'nonce', false ) ) {
		wp_send_json_error( [ 'msg' => 'صفحه را تازه کنید.' ], 403 );
	}
	pz_car_logout();
	wp_send_json_success( [ 'redirect' => pz_car_page_url() ] );
}


/* ═══════════════════════════════════════════════════
 *  ۵) آدرس صفحه
 * ═══════════════════════════════════════════════════ */

function pz_car_page_url() {
	$slug = pz_car_opt( 'slug', 'panel' );
	return home_url( '/' . trim( $slug, '/' ) . '/' );
}


/* ═══════════════════════════════════════════════════
 *  ۶) درصد تکمیل اطلاعات
 *
 *  برای نوار هشدار گوشهٔ راست صفحه
 * ═══════════════════════════════════════════════════ */

/**
 * بالاترین مرحلهٔ باز — نسخه ۳.۱۹.۰ (باگ ۴۲)
 *
 * چرا این تابع لازم شد؟
 *
 * ستون `step` فقط در سه نقطه جلو می‌رود:
 *   save1 → ۲ · save2 → ۳ · save4 → ۵
 * مرحله ۳ (بارگذاری مدارک) هیچ‌وقت `step` را جلو نمی‌برد،
 * چون هر مدرک جداگانه و بی‌درنگ ذخیره می‌شود.
 *
 * پس اگر کاربر هر ۴ مدرک را بگذارد و مرورگر را ببندد،
 * فردا `step` هنوز ۳ است و مرحله ۴ بی‌دلیل قفل می‌ماند.
 *
 * این تابع به‌جای اعتماد به `step`، خودِ واقعیت را
 * می‌سنجد — دقیقاً همان چیزی که در جدول هست.
 *
 * @return int بین ۱ تا ۵
 */
function pz_car_unlocked_step( $reg ) {

	if ( ! $reg ) return 1;

	/* ثبت نهایی شده — همه‌جا آزاد */
	if ( ( $reg->status ?? '' ) === 'done' ) return 5;

	$n = max( 1, min( 5, (int) $reg->step ) );

	/* ── مرحله ۱ کامل است؟ ── */
	$step1 = [ 'shenas_no', 'shenas_serial', 'unit', 'region', 'address', 'postcode' ];
	foreach ( $step1 as $k ) {
		if ( trim( (string) ( $reg->$k ?? '' ) ) === '' ) return 1;
	}
	$n = max( $n, 2 );

	/* ── مرحله ۲ کامل است؟ ── */
	$step2 = [ 'car_model', 'car_color', 'tel_code', 'tel_no', 'bank_name', 'sheba' ];
	foreach ( $step2 as $k ) {
		if ( trim( (string) ( $reg->$k ?? '' ) ) === '' ) return 2;
	}
	$n = max( $n, 3 );

	/* ── مرحله ۳ — هر ۴ مدرک هویتی موجود است؟ ──
	   رسید واریزی (FI) اینجا نیست؛ مال مرحله ۴ است. */
	$files = pz_car_files( $reg->id );
	foreach ( [ 'SH1', 'SH2', 'KMR', 'KMP' ] as $slot ) {
		if ( empty( $files[ $slot ] ) ) return 3;
	}
	$n = max( $n, 4 );

	/* ── مرحله ۴ — مبلغ و رسید ── */
	if ( (int) ( $reg->amount ?? 0 ) <= 0 ) return 4;
	if ( empty( $files['FI'] ) ) return 4;

	return 5;
}


/**
 * آیا پروفایل شخصی کامل است؟ — نسخه ۳.۲۴.۰
 *
 * 🔴 چرا این تابع جدا ساخته شد؟
 *
 * قبلاً فقط pz_car_progress() وجود داشت که «کامل بودن» را با
 * ۱۰ فیلد خودرو + ۵ مدرک می‌سنجید. هشدار صفحهٔ اول هم از آن
 * استفاده می‌کرد — نتیجه: کاربری که پروفایلش کامل بود ولی
 * هنوز خودرو ثبت نکرده، باز هم پیام «اطلاعات شما کامل نمی‌باشد»
 * می‌گرفت.
 *
 * خواستهٔ کارفرما:
 *   «اگر پروفایل طرف نام، نام خانوادگی، کد ملی و شماره همراه
 *    داخل پروفایل بود، اطلاعاتش تکمیله، نیازی به خطا نیست.
 *    قسمت خرید کاملاً جداست … شهرستان/منطقه هم جزو ضروری‌ها
 *    در پروفایل بزار»
 *
 * پس «پروفایل» و «ثبت‌نام خودرو» دو چیز جدا شدند:
 *   پروفایل → این تابع        (۶ فیلد شخصی)
 *   خودرو   → pz_car_progress (۱۰ فیلد + ۵ مدرک)
 *
 * @param object|null $reg
 * @return array [ 'percent', 'missing', 'done' ]
 */
function pz_car_profile_progress( $reg = null ) {

	$reg = $reg ?: pz_car_reg();
	if ( ! $reg ) {
		return [ 'percent' => 0, 'missing' => [], 'done' => false ];
	}

	/* ۶ فیلد ضروری پروفایل — تأییدشدهٔ کارفرما */
	$need = [
		'first_name' => 'نام',
		'last_name'  => 'نام خانوادگی',
		'nid'        => 'کد ملی',
		'mobile'     => 'شماره همراه',
		'unit'       => 'محل خدمت',
		'region'     => 'شهرستان / منطقه',
	];

	$missing = [];
	foreach ( $need as $k => $label ) {
		if ( trim( (string) ( $reg->$k ?? '' ) ) === '' ) {
			$missing[] = $label;
		}
	}

	$total = count( $need );
	$ok    = $total - count( $missing );

	return [
		'percent' => $total ? (int) round( $ok / $total * 100 ) : 0,
		'missing' => $missing,
		'done'    => empty( $missing ),
	];
}


function pz_car_progress( $reg = null ) {
	$reg = $reg ?: pz_car_reg();
	if ( ! $reg ) return [ 'percent' => 0, 'missing' => [], 'done' => false ];

	$need = [
		'shenas_no'     => 'شماره شناسنامه',
		'shenas_serial' => 'سریال شناسنامه',
		'unit'          => 'محل خدمت',
		'region'        => 'شهرستان / منطقه',
		'address'       => 'آدرس',
		'postcode'      => 'کد پستی',
		'car_model'     => 'خودرو درخواستی',
		'car_color'     => 'رنگ',
		'bank_name'     => 'بانک واریزی',
		'sheba'         => 'شماره شبا',
	];

	$missing = [];
	foreach ( $need as $k => $label ) {
		if ( trim( (string) ( $reg->$k ?? '' ) ) === '' ) {
			$missing[] = $label;
		}
	}

	/* مدارک */
	$files = pz_car_files( $reg->id );
	foreach ( pz_car_slots() as $slot => $label ) {
		if ( empty( $files[ $slot ] ) ) {
			$missing[] = $label;
		}
	}

	$total = count( $need ) + count( pz_car_slots() );
	$ok    = $total - count( $missing );

	return [
		'percent' => $total ? (int) round( $ok / $total * 100 ) : 0,
		'missing' => $missing,
		'done'    => empty( $missing ),
	];
}

/**
 * مدارک یک ثبت‌نام — کلید = slot
 *
 * 🚀 نسخه ۳.۷۵.۰ — حافظهٔ موقت + بارگذاری دسته‌ای
 *
 * اندازه‌گیری روی وردپرس واقعی: صفحهٔ فهرست خودرو این تابع را
 * **۱۲۰۴ بار** صدا می‌زد (برای هر نفر، چند بار). روی هاست اشتراکی
 * همین یعنی چند ثانیه معطلی و روی گوشی «صفحه باز نمی‌شود».
 *
 * حالا اگر قبلاً با pz_car_files_preload() یک‌جا خوانده شده باشند،
 * دیگر هیچ پرس‌وجویی زده نمی‌شود. حافظه فقط تا پایان همین درخواست
 * زنده است و با هر تغییر در مدارک پاک می‌شود.
 */
function pz_car_files( $reg_id ) {
	global $wpdb;

	$reg_id = (int) $reg_id;
	if ( ! $reg_id || ! pz_car_table_exists( 'file' ) ) return [];

	$cache = &pz_car_files_cache();
	if ( isset( $cache[ $reg_id ] ) ) return $cache[ $reg_id ];

	$tb   = pz_car_table( 'file' );
	$rows = $wpdb->get_results(
		$wpdb->prepare( "SELECT * FROM {$tb} WHERE reg_id = %d", $reg_id )
	);

	$out = [];
	foreach ( (array) $rows as $r ) {
		$out[ $r->slot ] = $r;
	}

	$cache[ $reg_id ] = $out;
	return $out;
}

/** خودِ حافظهٔ مدارک (با ارجاع) — نسخه ۳.۷۵.۰ */
function &pz_car_files_cache() {
	static $cache = [];
	return $cache;
}

/**
 * 🚀 بارگذاری دسته‌ای مدارک — نسخه ۳.۷۵.۰
 *
 * به‌جای «یک پرس‌وجو برای هر نفر»، همهٔ مدارکِ چند صد نفر با
 * **یک** پرس‌وجو خوانده و در حافظه ریخته می‌شود.
 *
 * @param int[] $reg_ids شناسه‌های ثبت‌نام
 */
function pz_car_files_preload( $reg_ids ) {
	global $wpdb;

	if ( ! pz_car_table_exists( 'file' ) ) return;

	$cache = &pz_car_files_cache();

	/* فقط آن‌هایی که هنوز در حافظه نیستند */
	$need = [];
	foreach ( (array) $reg_ids as $id ) {
		$id = (int) $id;
		if ( $id > 0 && ! isset( $cache[ $id ] ) ) $need[ $id ] = true;
	}

	if ( ! $need ) return;

	$ids = array_keys( $need );

	/* همه را از اول خالی می‌گذاریم تا اگر کسی مدرکی نداشت،
	   دوباره از دیتابیس پرسیده نشود. */
	foreach ( $ids as $id ) $cache[ $id ] = [];

	$tb   = pz_car_table( 'file' );
	$ph   = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
	$rows = $wpdb->get_results(
		$wpdb->prepare( "SELECT * FROM {$tb} WHERE reg_id IN ({$ph})", $ids )
	);

	foreach ( (array) $rows as $r ) {
		$cache[ (int) $r->reg_id ][ $r->slot ] = $r;
	}
}

/**
 * پاک کردن حافظهٔ مدارک — بعد از هر تغییر (بارگذاری · حذف · چرخش)
 *
 * 🔴 اگر این فراموش شود، ممکن است در همان درخواست فهرست قدیمی
 * مدارک دیده شود. برای همین در همهٔ نقاط تغییر صدا زده می‌شود.
 */
function pz_car_files_cache_clear( $reg_id = 0 ) {
	$cache  = &pz_car_files_cache();
	$reg_id = (int) $reg_id;

	if ( $reg_id && isset( $cache[ $reg_id ] ) ) {
		unset( $cache[ $reg_id ] );
		return;
	}

	$cache = [];
}
