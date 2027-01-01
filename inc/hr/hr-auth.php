<?php
/**
 * ورود و کنترل دسترسی سامانه ارزیابی
 *
 * ⚠️ حساس‌ترین فایل پروژه.
 *    این سامانه دادهٔ ارزیابی افراد را نگه می‌دارد. اگر سطح
 *    دسترسی درست کار نکند، یک کارمند نمرهٔ بقیه را می‌بیند —
 *    بدترین اتفاق ممکن.
 *
 * روش ورود: کد ملی + رمز عبور
 *    چرا پیامک نه؟ ۱۳۱ نفر × چند بار ورود در هر دوره =
 *    هزینهٔ پیامک زیاد، بدون سود امنیتی قابل توجه.
 *    رمز اولیه را منابع انسانی می‌دهد و کاربر مجبور است عوض کند.
 *
 * @package RefahYar
 * @since   2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* نام کوکی و طول اعتبار نشست */
define( 'PZ_HR_COOKIE', 'pz_hr_session' );

/**
 * مدت اعتبار نشست — از تنظیمات (نسخه ۲.۵.۰)
 */
function pz_hr_ttl() {
	$h = function_exists( 'pz_hr_opt' ) ? (int) pz_hr_opt( 'session_hours' ) : 8;
	return max( 1, min( 72, $h ) ) * HOUR_IN_SECONDS;
}

/**
 * ⏳ مدت «بی‌کاری» مجاز — نسخه ۳.۲۹.۰
 *
 * خواستهٔ کارفرما:
 *   «برای امنیت سایت خودرو و hr نشست زمان‌دار بزار، مثلا اگر
 *    ۵ دقیقه کار نکرد بره بیرون دوباره لاگین کنه»
 *
 * تفاوت با pz_hr_ttl():
 *   pz_hr_ttl      = سقف مطلق نشست (از لحظهٔ ورود) — کارفرما گفت بماند
 *   pz_hr_idle_ttl = سکوت مجاز (از آخرین فعالیت)
 *
 * صفر یعنی خاموش.
 */
function pz_hr_idle_ttl() {
	$m = function_exists( 'pz_hr_opt' ) ? (int) pz_hr_opt( 'idle_minutes' ) : 15;
	if ( $m <= 0 ) return 0;
	return min( 240, max( 1, $m ) ) * MINUTE_IN_SECONDS;
}


/* ═══════════════════════════════════════════════════
 *  رمز عبور
 * ═══════════════════════════════════════════════════ */

/**
 * ساخت هش رمز
 *
 * از wp_hash_password استفاده می‌کنیم (bcrypt/phpass) نه md5.
 */
function pz_hr_hash( $plain ) {
	return wp_hash_password( $plain );
}

/**
 * بررسی رمز
 */
function pz_hr_check_pass( $plain, $hash ) {
	if ( ! $hash ) return false;
	return wp_check_password( $plain, $hash );
}

/**
 * ساخت رمز اولیهٔ تصادفی
 *
 * ۸ نویسه از حروف و ارقام بدون کاراکترهای گیج‌کننده
 * (0/O و 1/l/I حذف شده‌اند تا کاربر اشتباه تایپ نکند)
 */
function pz_hr_random_pass( $len = 8 ) {
	$chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
	$max   = strlen( $chars ) - 1;
	$out   = '';
	for ( $i = 0; $i < $len; $i++ ) {
		$out .= $chars[ random_int( 0, $max ) ];
	}
	return $out;
}


/* ═══════════════════════════════════════════════════
 *  نشست
 * ═══════════════════════════════════════════════════ */

/**
 * 🔐 زمان انقضای کوکی — نسخه ۳.۴۶.۰
 *
 * متن کارفرما:
 *   «من سیستم خاموش روشن کردم، برگشت زدم و بازم صفحه HR باز
 *    بود … مثل سامانه خودرو درستش کن و زمان ۱۵ دقیقه بزار،
 *    بعد از این زمان قابلیت بازگشت نداشته باشه، لاگین دوباره
 *    بخواد … امنیتش مهمه»
 *
 * چرا قبلاً باز می‌ماند؟ کوکی «ماندگار» بود: تاریخ انقضا
 * داشت (پیش‌فرض ۸ ساعت) و روی دیسک ذخیره می‌شد. با خاموش و
 * روشن کردن سیستم هم پاک نمی‌شد.
 *
 * حالا پیش‌فرض «کوکی نشست» است (expires = 0): فقط در حافظهٔ
 * مرورگر می‌ماند و با بسته شدن کامل مرورگر از بین می‌رود.
 * سقف مطلق نشست همچنان **داخل امضای توکن** است، پس حتی اگر
 * کسی کوکی را دستکاری کند، سرور قبول نمی‌کند.
 *
 * @return int  0 = کوکی نشست (تا بسته شدن مرورگر)
 */
function pz_hr_cookie_expires( $abs_exp ) {

	$browser_only = function_exists( 'pz_hr_opt' )
		? (int) pz_hr_opt( 'session_browser' ) === 1
		: true;

	return $browser_only ? 0 : (int) $abs_exp;
}

/**
 * ساخت توکن امضاشده
 *
 * ساختار: nid|expire|signature
 * امضا با wp_salt سرور — قابل جعل نیست چون کاربر salt را ندارد.
 */
function pz_hr_make_token( $nid, $exp = 0, $last = 0 ) {
	/* 🔴 نسخه ۳.۲۹.۰ — ساختار توکن: nid|expire|last|signature
	   «last» = زمان آخرین فعالیت. داخل امضا است، پس قابل جعل نیست.
	   اگر $exp داده شود، سقف مطلق نشست حفظ می‌شود (تمدید نمی‌شود). */
	$exp  = $exp  ?: ( time() + pz_hr_ttl() );
	$last = $last ?: time();
	$data = $nid . '|' . $exp . '|' . $last;
	$sig  = hash_hmac( 'sha256', $data, wp_salt( 'auth' ) );
	return $data . '|' . $sig;
}

/**
 * باز کردن توکن — بدون بررسی بی‌کاری
 *
 * فقط امضا و سقف مطلق را می‌سنجد.
 *
 * @return array|false [ nid, exp, last ]
 */
function pz_hr_token_parts( $token ) {
	$p = explode( '|', (string) $token );

	/* توکن قدیمی (سه‌تکه) — نسخه‌های پیش از ۳.۲۹.۰
	   کاربرانی که همین الان وارد‌ند بیرون نیفتند؛
	   «last» را همین حالا حساب می‌کنیم و در اولین لمس
	   توکن به نسخهٔ جدید ارتقا می‌یابد. */
	if ( count( $p ) === 3 ) {
		list( $nid, $exp, $sig ) = $p;
		$expect = hash_hmac( 'sha256', $nid . '|' . $exp, wp_salt( 'auth' ) );
		if ( ! hash_equals( $expect, $sig ) )  return false;
		if ( (int) $exp < time() )             return false;
		return [ $nid, (int) $exp, time() ];
	}

	if ( count( $p ) !== 4 ) return false;

	list( $nid, $exp, $last, $sig ) = $p;

	$expect = hash_hmac( 'sha256', $nid . '|' . $exp . '|' . $last, wp_salt( 'auth' ) );
	if ( ! hash_equals( $expect, $sig ) ) return false;

	/* سقف مطلق نشست */
	if ( (int) $exp < time() ) return false;

	return [ $nid, (int) $exp, (int) $last ];
}

/**
 * آیا نشست به دلیل بی‌کاری بسته شده است؟
 *
 * فقط کوکی را می‌خواند — بدون هیچ پرس‌وجوی دیتابیس.
 */
function pz_hr_idle_expired() {
	$idle = pz_hr_idle_ttl();
	if ( ! $idle ) return false;

	$parts = pz_hr_token_parts( $_COOKIE[ PZ_HR_COOKIE ] ?? '' );
	if ( ! $parts ) return false;          // اصلاً نشستی نیست

	return ( time() - $parts[2] ) > $idle;
}

/**
 * 🔄 ثبت فعالیت — کوکی را با زمان تازه دوباره می‌نویسد
 *
 * برای اینکه در هر درخواست یک Set-Cookie اضافه نفرستیم،
 * فقط وقتی می‌نویسد که از آخرین ثبت ۶۰ ثانیه گذشته باشد.
 */
function pz_hr_touch() {
	if ( headers_sent() ) return false;

	$parts = pz_hr_token_parts( $_COOKIE[ PZ_HR_COOKIE ] ?? '' );
	if ( ! $parts ) return false;

	list( $nid, $exp, $last ) = $parts;

	$idle = pz_hr_idle_ttl();
	if ( $idle && ( time() - $last ) > $idle ) return false;   // منقضی — تمدید نکن

	/* 🔴 باگ ۵۰ (با شبیه‌سازی پیدا شد) — توکن قدیمیِ سه‌تکه
	   «زمان فعالیت» ندارد، پس هر بار «همین حالا» خوانده می‌شد و
	   قانون بی‌کاری هرگز رویش اعمال نمی‌شد. باید فوراً — و بدون
	   توجه به قانون ۶۰ ثانیه — به ساختار جدید ارتقا یابد. */
	$legacy = ( substr_count( (string) ( $_COOKIE[ PZ_HR_COOKIE ] ?? '' ), '|' ) === 2 );

	if ( ! $legacy && ( time() - $last ) < 60 ) return true;   // تازه است

	$token = pz_hr_make_token( $nid, $exp, time() );

	setcookie( PZ_HR_COOKIE, $token, [
		'expires'  => pz_hr_cookie_expires( $exp ),   /* ۳.۴۶.۰ */
		'path'     => COOKIEPATH ?: '/',
		'domain'   => COOKIE_DOMAIN,
		'secure'   => is_ssl(),
		'httponly' => true,
		'samesite' => 'Lax',
	] );

	$_COOKIE[ PZ_HR_COOKIE ] = $token;
	return true;
}

/**
 * اعتبارسنجی توکن
 *
 * @return string|false کد ملی یا false
 */
function pz_hr_read_token( $token ) {
	$parts = pz_hr_token_parts( $token );
	if ( ! $parts ) return false;

	list( $nid, $exp, $last ) = $parts;

	/* 🔴 نسخه ۳.۲۹.۰ — بی‌کاری بیش از حد مجاز = نشست بسته */
	$idle = pz_hr_idle_ttl();
	if ( $idle && ( time() - $last ) > $idle ) return false;

	/* 🚪 نسخه ۳.۶۷.۰ — ابطال سمت سرور
	 *
	 * متن کارفرما: «دکمه رو میزنم … ولی نمیره بیرون».
	 * تا حالا خروج فقط کوکی را پاک می‌کرد؛ اگر مرورگر گوشی یا
	 * لایهٔ کش، کوکی قدیمی را دوباره می‌فرستاد، کاربر همچنان
	 * وارد به نظر می‌رسید. حالا لحظهٔ خروج روی **سرور** ثبت
	 * می‌شود و هر نشانهٔ قدیمی‌تر از آن، هرچه باشد، نامعتبر است. */
	$kill = pz_hr_kill_time( $nid );
	if ( $kill && $last < $kill ) return false;

	return $nid;
}

/**
 * 🚪 لحظهٔ آخرین خروجِ ثبت‌شده برای یک کد ملی — نسخه ۳.۶۷.۰
 */
function pz_hr_kill_time( $nid ) {
	$all = get_option( 'pz_hr_kill', [] );
	if ( ! is_array( $all ) ) return 0;
	return (int) ( $all[ $nid ] ?? 0 );
}

/**
 * 🚪 بستن همهٔ نشست‌های این کد ملی روی سرور
 */
function pz_hr_kill_sessions( $nid ) {

	$nid = preg_replace( '/\D/', '', (string) $nid );
	if ( $nid === '' ) return;

	$all = get_option( 'pz_hr_kill', [] );
	if ( ! is_array( $all ) ) $all = [];

	$all[ $nid ] = time() + 1;   /* +۱ تا نشانهٔ همین ثانیه هم رد شود */

	/* فهرست را کوچک نگه می‌داریم — موارد قدیمی‌تر از ۳۰ روز لازم نیستند */
	$old = time() - 30 * DAY_IN_SECONDS;
	foreach ( $all as $k => $t ) {
		if ( (int) $t < $old ) unset( $all[ $k ] );
	}

	update_option( 'pz_hr_kill', $all, false );
}

/**
 * ورود — کوکی می‌گذارد
 */
function pz_hr_login( $nid ) {
	$token = pz_hr_make_token( $nid );

	setcookie(
		PZ_HR_COOKIE,
		$token,
		[
			/* ۳.۴۶.۰ — پیش‌فرض: کوکی نشست (با بستن مرورگر تمام می‌شود) */
			'expires'  => pz_hr_cookie_expires( time() + pz_hr_ttl() ),
			'path'     => COOKIEPATH ?: '/',
			'domain'   => COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => true,          // جاوااسکریپت نمی‌تواند بخواند
			'samesite' => 'Lax',         // محافظت CSRF
		]
	);

	$_COOKIE[ PZ_HR_COOKIE ] = $token;   // در همین درخواست هم کار کند

	global $wpdb;
	$wpdb->update(
		pz_hr_table( 'staff' ),
		[ 'last_login' => current_time( 'mysql' ) ],
		[ 'nid' => $nid ]
	);

	pz_hr_log( 'login', 'staff', 0, $nid );
}

/**
 * خروج
 */
function pz_hr_logout() {

	/* 🚪 ۳.۶۷.۰ — اول نشست را روی سرور باطل کن، بعد کوکی را پاک کن */
	$me = pz_hr_current();
	if ( ! empty( $me['nid'] ) ) {
		pz_hr_kill_sessions( $me['nid'] );
	}

	pz_hr_log( 'logout' );

	/* 🔐 نسخه ۳.۴۶.۰ — به مرورگر می‌گوییم نسخه‌های ذخیره‌شدهٔ این
	   سایت را دور بریزد. بدون این، دکمهٔ «برگشت» می‌توانست
	   تصویر صفحهٔ قبلی را از حافظهٔ خودش نشان دهد. */
	if ( ! headers_sent() ) {
		header( 'Clear-Site-Data: "cache"', false );
		header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private' );
	}

	/* 🚪 ۳.۶۷.۰ — کوکی را با همهٔ مسیرهای ممکن پاک می‌کنیم.
	   اگر روزی کوکی با مسیر دیگری ساخته شده باشد (مثلاً بعد از
	   تغییر پیوند یکتا)، همان نسخهٔ جامانده هم برداشته می‌شود. */
	$paths = array_unique( array_filter( [ COOKIEPATH ?: '/', SITECOOKIEPATH ?: '/', '/' ] ) );

	foreach ( $paths as $path ) {
		setcookie( PZ_HR_COOKIE, '', [
			'expires'  => time() - 3600,
			'path'     => $path,
			'domain'   => COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		] );
		/* یک بار هم بدون دامنه — بعضی میزبان‌ها کوکی را بدون دامنه ساخته‌اند */
		setcookie( PZ_HR_COOKIE, '', [
			'expires'  => time() - 3600,
			'path'     => $path,
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		] );
	}

	unset( $_COOKIE[ PZ_HR_COOKIE ] );
}

/**
 * کاربر فعلی
 *
 * نتیجه در حافظه نگه داشته می‌شود تا در یک درخواست
 * چند بار به دیتابیس نزنیم.
 *
 * @return array|null
 */
function pz_hr_current() {
	static $cache = false;

	if ( $cache !== false ) return $cache;

	$token = $_COOKIE[ PZ_HR_COOKIE ] ?? '';
	if ( ! $token ) return $cache = null;

	$nid = pz_hr_read_token( $token );
	if ( ! $nid ) return $cache = null;

	$staff = pz_hr_staff( $nid );

	/* غیرفعال شده؟ نشست بی‌اعتبار است */
	if ( ! $staff || (int) $staff['active'] !== 1 ) {
		return $cache = null;
	}

	return $cache = $staff;
}

/**
 * آیا وارد شده؟
 */
function pz_hr_logged_in() {
	return pz_hr_current() !== null;
}


/* ═══════════════════════════════════════════════════
 *  کنترل دسترسی — قلب امنیت
 * ═══════════════════════════════════════════════════ */

/**
 * نقش کاربر فعلی
 */
function pz_hr_role() {
	$me = pz_hr_current();
	return $me ? $me['role'] : '';
}

function pz_hr_is_hr()      { return pz_hr_role() === 'hr'; }
function pz_hr_is_manager() { return pz_hr_role() === 'manager'; }

/**
 * 👑 آیا کاربر فعلی مدیرعامل است؟
 *
 * @since 2.9.0
 */
function pz_hr_is_ceo() { return pz_hr_role() === 'ceo'; }

/**
 * آیا اختیارات ناظر دارد؟ (منابع انسانی یا مدیرعامل)
 *
 * @since 2.9.0
 */
function pz_hr_is_super() {
	return in_array( pz_hr_role(), [ 'hr', 'ceo' ], true );
}

/**
 * 🔒 آیا این شخص از دید منابع انسانی پنهان است؟
 *
 * خواستهٔ کارفرما (نسخه ۲.۹.۰):
 *   «منابع انسانی فقط خانم آبرونتن بتونن تمام افراد بجز مدیرعامل
 *    رو ببینن و مدیرعامل همرو ببینن»
 *
 * قابل خاموش کردن از تنظیمات (کلید ceo_hidden).
 *
 * @since 2.9.0
 * @param string|array $target کد ملی یا ردیف کارمند
 * @return bool
 */
function pz_hr_is_protected( $target ) {

	/* اگر کارفرما این قاعده را خاموش کرده باشد */
	if ( function_exists( 'pz_hr_opt' ) && ! pz_hr_opt( 'ceo_hidden' ) ) {
		return false;
	}

	if ( ! is_array( $target ) ) {
		$target = pz_hr_staff( $target );
	}

	return $target && ( $target['role'] ?? '' ) === 'ceo';
}

/**
 * آیا کاربر فعلی می‌تواند پروندهٔ این شخص را ببیند؟
 *
 * قواعد (تصمیم کارفرما):
 *   · خودش            → همیشه بله
 *   · ناظر/منابع انسانی → همه را می‌بیند
 *   · سرپرست          → فقط زیرمجموعهٔ مستقیم خودش
 *   · کارمند          → فقط خودش
 *
 * @param string $target_nid کد ملی شخص هدف
 */
function pz_hr_can_view( $target_nid ) {
	$me = pz_hr_current();
	if ( ! $me ) return false;

	$target_nid = pz_hr_digits( $target_nid );
	if ( ! $target_nid ) return false;

	/* خودش */
	if ( $me['nid'] === $target_nid ) return true;

	/* 👑 مدیرعامل همه را بدون استثنا می‌بیند — نسخه ۲.۹.۰ */
	if ( $me['role'] === 'ceo' ) return true;

	/* 🛡 ناظر / منابع انسانی همه را می‌بیند — به‌جز مدیرعامل
	   خواستهٔ کارفرما نسخه ۲.۹.۰ */
	if ( $me['role'] === 'hr' ) {
		return ! pz_hr_is_protected( $target_nid );
	}

	/* سرپرست — زیرمجموعهٔ مستقیم
	   ✅ نسخه ۲.۰.۲ : هر دو سرپرست (اول و دوم) می‌بینند
	      خواستهٔ کارفرما: «هردو انها بتونن نمره هارو ببیند» */
	if ( $me['role'] === 'manager' ) {
		return pz_hr_is_supervisor_of( $me['nid'], $target_nid );
	}

	return false;
}

/**
 * آیا کاربر فعلی می‌تواند این شخص را ارزیابی کند؟
 *
 * ⚠️ متفاوت با can_view — دیدن ≠ نمره دادن
 *
 * @param string $target_nid
 * @param string $kind self | manager
 */
function pz_hr_can_rate( $target_nid, $kind = 'manager' ) {
	$me = pz_hr_current();
	if ( ! $me ) return false;

	$target_nid = pz_hr_digits( $target_nid );
	$t = pz_hr_staff( $target_nid );

	if ( ! $t || (int) $t['active'] !== 1 ) {
		return false;
	}

	/* ─────────────────────────────────────────────
	   خودارزیابی — فقط خودِ شخص، و فقط اگر تیکش روشن باشد

	   تصمیم کارفرما: سرپرست‌ها و ناظر خودارزیابی ندارند.
	   ───────────────────────────────────────────── */
	if ( $kind === 'self' ) {
		return $me['nid'] === $target_nid && pz_hr_has_self( $t );
	}

	/* ─────────────────────────────────────────────
	   ارزیابی سرپرست — فقط سرپرست مستقیم

	   ⚠️ ناظر هم اگر سرپرست مستقیم نباشد نمره نمی‌دهد.
	      ناظر تأیید می‌کند، نمره نمی‌دهد.

	   ✅ سرپرست‌ها هم توسط مدیر بالادستی خودشان ارزیابی
	      می‌شوند (تصمیم کارفرما: گزینهٔ الف)
	   ───────────────────────────────────────────── */
	if ( $kind === 'manager' ) {
		/* ✅ نسخه ۲.۰.۳ : هر دو سرپرست نمره می‌دهند
		   خواستهٔ کارفرما: «بشه هردو نظر بدن و نظرشون ثبت بشه»
		   هر ارزیاب ردیف جداگانهٔ خودش را دارد. */
		if ( ! pz_hr_has_mgr( $t ) || $me['nid'] === $target_nid ) {
			return false;
		}

		/* سرپرست مستقیم (اول یا دوم) */
		if ( pz_hr_is_rater_of( $me['nid'], $t ) ) {
			return true;
		}

		/* 🔑 نسخه ۳.۰.۰ — ناظر و مدیرعامل به همه نمره می‌دهند
		   خواستهٔ کارفرما: «بتواند نمره هم بدهد»
		   ⚠️ ناظر نمی‌تواند به مدیرعامل نمره بدهد (محافظت‌شده) */
		if ( $me['role'] === 'ceo' ) {
			return true;
		}

		if ( $me['role'] === 'hr' && pz_hr_opt( 'hr_can_rate_all' ) ) {
			return ! pz_hr_is_protected( $t );
		}

		return false;
	}

	return false;
}

/**
 * آیا می‌تواند تأیید/برگشت بدهد؟ — ناظر و مدیرعامل
 *
 * نسخه ۲.۹.۰ — مدیرعامل هم اضافه شد (تصمیم کارفرما: بالاترین سطح)
 */
function pz_hr_can_approve() {
	if ( pz_hr_is_ceo() ) {
		return ! function_exists( 'pz_hr_opt' ) || (bool) pz_hr_opt( 'ceo_can_approve' );
	}
	return pz_hr_is_hr();
}

/**
 * آیا می‌تواند فرم، شاخص و دوره را مدیریت کند؟ — ناظر و مدیرعامل
 *
 * نسخه ۲.۹.۰
 */
function pz_hr_can_manage() {
	if ( pz_hr_is_ceo() ) {
		return ! function_exists( 'pz_hr_opt' ) || (bool) pz_hr_opt( 'ceo_can_manage' );
	}
	return pz_hr_is_hr();
}

/**
 * آیا می‌تواند گزارش فعالیت (کی چه کاری کرده) را ببیند؟
 *
 * @since 2.9.0
 */
function pz_hr_can_see_log() {
	if ( function_exists( 'pz_hr_opt' ) && pz_hr_opt( 'log_ceo_only' ) ) {
		return pz_hr_is_ceo();
	}
	return pz_hr_is_super();
}

/**
 * 🔴 قانون سوگیری لنگر (تصمیم کارفرما)
 *
 * سرپرست خودارزیابی کارمند را فقط «بعد» از ثبت نمرهٔ خودش
 * می‌بیند. اگر قبل ببیند، ناخودآگاه تحت تأثیر قرار می‌گیرد.
 *
 * ناظر همیشه هر دو را می‌بیند (باید مقایسه کند).
 *
 * @param string $staff_nid کارمند
 * @param int    $period_id دوره
 */
function pz_hr_can_see_self_eval( $staff_nid, $period_id ) {
	$me = pz_hr_current();
	if ( ! $me ) return false;

	$staff_nid = pz_hr_digits( $staff_nid );

	/* اگر این شخص اصلاً خودارزیابی ندارد، چیزی برای دیدن نیست
	   (سرپرست‌ها و ناظر — تصمیم کارفرما) */
	if ( ! pz_hr_has_self( $staff_nid ) ) return false;

	/* خودِ کارمند همیشه خودارزیابی‌اش را می‌بیند */
	if ( $me['nid'] === $staff_nid ) return true;

	/* 👑 مدیرعامل همیشه می‌بیند — نسخه ۲.۹.۰ */
	if ( $me['role'] === 'ceo' ) return true;

	/* 🛡 ناظر همیشه می‌بیند — به‌جز پروندهٔ مدیرعامل */
	if ( $me['role'] === 'hr' ) {
		return ! pz_hr_is_protected( $staff_nid );
	}

	/* اگر کارفرما این قاعده را خاموش کرده باشد، همه می‌بینند */
	if ( function_exists( 'pz_hr_opt' ) && ! pz_hr_opt( 'anchor_bias' ) ) {
		return true;
	}

	/* سرپرست: فقط اگر ارزیابی «خودش» را ثبت کرده باشد
	   ⚠️ هر سرپرست جداگانه سنجیده می‌شود */
	if ( $me['role'] === 'manager' ) {
		global $wpdb;

		$mine = $wpdb->get_var( $wpdb->prepare(
			"SELECT status FROM " . pz_hr_table( 'evals' ) . "
			 WHERE period_id = %d AND staff_nid = %s AND kind = 'manager'
			   AND rater_nid = %s
			 LIMIT 1",
			$period_id, $staff_nid, $me['nid']
		) );

		/* پیش‌نویس کافی نیست — باید واقعاً ثبت شده باشد */
		return in_array( $mine, [ 'submitted', 'approved', 'returned' ], true );
	}

	return false;
}

/**
 * 🔴 آیا این سرپرست می‌تواند نظر سرپرست دیگر را ببیند؟
 *
 * خواستهٔ کارفرما (نسخه ۲.۰.۳):
 *   «فقط دوتاشون نظر بدن ولی برای همو نبینن»
 *
 * دو سرپرست باید مستقل نظر بدهند. اگر نظر هم را ببینند،
 * ارزیابی دوم تحت تأثیر اولی قرار می‌گیرد و دو نظر مستقل
 * بی‌معنی می‌شود.
 *
 * فقط ناظر و مدیر بالادستی هر دو را با هم می‌بینند.
 *
 * @param string $rater_nid ارزیابی که نظرش را می‌خواهیم ببینیم
 * @param string $staff_nid کارمند
 * @return bool
 */
function pz_hr_can_see_rater_eval( $rater_nid, $staff_nid ) {
	$me = pz_hr_current();
	if ( ! $me ) return false;

	$rater_nid = pz_hr_digits( $rater_nid );
	$staff_nid = pz_hr_digits( $staff_nid );

	/* 👑 مدیرعامل همه را می‌بیند — نسخه ۲.۹.۰ */
	if ( $me['role'] === 'ceo' ) return true;

	/* 🛡 ناظر همه را می‌بیند — به‌جز پروندهٔ مدیرعامل */
	if ( $me['role'] === 'hr' ) {
		return ! pz_hr_is_protected( $staff_nid );
	}

	/* ارزیاب نظر خودش را می‌بیند */
	if ( $me['nid'] === $rater_nid ) return true;

	/* 🔴 کارمند هر دو نظر را با نام ارزیاب می‌بیند
	      خواستهٔ کارفرما: «با اسم مدیر که بدونن کی چی رای داده»
	      ولی فقط بعد از تأیید نهایی ناظر */
	if ( $me['nid'] === $staff_nid ) {

		$when = function_exists( 'pz_hr_opt' )
			? pz_hr_opt( 'staff_sees_after' ) : 'approved';

		if ( $when === 'never' ) return false;

		global $wpdb;

		$st = $wpdb->get_var( $wpdb->prepare(
			"SELECT status FROM " . pz_hr_table( 'evals' ) . "
			 WHERE staff_nid = %s AND rater_nid = %s AND kind = 'manager'
			 ORDER BY id DESC LIMIT 1",
			$staff_nid, $rater_nid
		) );

		if ( $when === 'submitted' ) {
			return in_array( $st, [ 'submitted', 'approved', 'returned' ], true );
		}

		return $st === 'approved';
	}

	/* مدیر بالادستیِ ارزیاب — «بعد مدیر بالادستیشون نگاه میکنه» */
	$rater = pz_hr_staff( $rater_nid );
	if ( $rater && pz_hr_is_supervisor_of( $me['nid'], $rater ) ) {
		return true;
	}

	/* سرپرست دیگرِ همان کارمند — طبق تنظیمات */
	if ( function_exists( 'pz_hr_opt' ) && ! pz_hr_opt( 'peers_hidden' ) ) {
		$t = pz_hr_staff( $staff_nid );
		if ( $t && pz_hr_is_supervisor_of( $me['nid'], $t ) ) return true;
	}

	return false;
}

/**
 * توقف با پیام خطا اگر دسترسی نداشت
 */
function pz_hr_require( $condition, $message = 'شما به این بخش دسترسی ندارید.' ) {
	if ( ! $condition ) {
		wp_die(
			esc_html( $message ),
			'دسترسی غیرمجاز',
			[ 'response' => 403, 'back_link' => true ]
		);
	}
}


/* ═══════════════════════════════════════════════════
 *  محدودیت تلاش ورود — جلوگیری از حدس رمز
 * ═══════════════════════════════════════════════════ */

/**
 * کلید محدودیت بر اساس IP
 */
function pz_hr_throttle_key() {
	return 'pz_hr_try_' . md5( pz_hr_ip() );
}

/**
 * آیا اجازهٔ تلاش دارد؟
 *
 * ۵ تلاش ناموفق در ۱۵ دقیقه
 */
function pz_hr_can_try() {
	$max = function_exists( 'pz_hr_opt' ) ? (int) pz_hr_opt( 'login_tries' ) : 5;
	$n   = (int) get_transient( pz_hr_throttle_key() );
	return $n < max( 3, $max );
}

/**
 * ثبت تلاش ناموفق
 *
 * 🔒 نسخه ۳.۷۷.۰ — کنار شمارنده، «شناسنامهٔ تلاش» هم ذخیره می‌شود
 *
 * متن کارفرما: «می‌خوام تو یه بخش نشون بدی که کی قفل شده و نمی‌تونه
 * وارد بشه؛ شاید بعضی‌ها رو باید سریع از لیست ۱۰ دقیقه انتظار خارج کنم».
 *
 * تا امروز فقط یک عدد ذخیره می‌شد (تعداد تلاش برای هر IP) — یعنی
 * اصلاً معلوم نبود **چه کسی** پشت آن IP است. حالا کنارش کد ملی‌های
 * تلاش‌شده، نام (اگر در سامانه باشد)، نشانی IP و زمان هم نگه داشته
 * می‌شود تا در پیشخوان «قفل‌های ورود» دیده شود.
 *
 * ⚠️ این اطلاعات خودکار با پایان قفل پاک می‌شوند (همان عمر transient).
 *
 * @param string $nid کد ملی‌ای که تلاش شده (اختیاری)
 */
function pz_hr_bad_try( $nid = '' ) {
	$k = pz_hr_throttle_key();
	$n = (int) get_transient( $k );
	$m = function_exists( 'pz_hr_opt' ) ? (int) pz_hr_opt( 'lock_minutes' ) : 15;
	$m = max( 1, $m );

	set_transient( $k, $n + 1, $m * MINUTE_IN_SECONDS );

	/* ── شناسنامهٔ تلاش ── */
	$ik   = pz_hr_tryinfo_key();
	$info = get_transient( $ik );
	if ( ! is_array( $info ) ) {
		$info = [ 'ip' => pz_hr_ip(), 'tries' => 0, 'nids' => [], 'first' => time() ];
	}

	$info['tries'] = $n + 1;
	$info['last']  = time();
	$info['ip']    = pz_hr_ip();

	$nid = function_exists( 'pz_hr_digits' ) ? pz_hr_digits( $nid ) : '';
	if ( $nid !== '' ) {
		$name = '';
		if ( function_exists( 'pz_hr_staff' ) ) {
			$s = pz_hr_staff( $nid );
			if ( $s ) $name = trim( ( $s['first_name'] ?? '' ) . ' ' . ( $s['last_name'] ?? '' ) );
		}
		/* هر کد ملی یک بار؛ آخرین‌ها بالاتر */
		$info['nids'][ $nid ] = [
			'name'  => $name,
			'known' => ( $name !== '' ),
			'at'    => time(),
			'n'     => (int) ( $info['nids'][ $nid ]['n'] ?? 0 ) + 1,
		];
		/* سقف ۱۰ کد ملی برای هر IP تا داده بی‌جهت بزرگ نشود */
		if ( count( $info['nids'] ) > 10 ) {
			$info['nids'] = array_slice( $info['nids'], -10, null, true );
		}
	}

	set_transient( $ik, $info, $m * MINUTE_IN_SECONDS );
}

/** کلید «شناسنامهٔ تلاش» — نسخه ۳.۷۷.۰ */
function pz_hr_tryinfo_key( $ip = '' ) {
	$ip = $ip ?: pz_hr_ip();
	return 'pz_hr_tryinfo_' . md5( $ip );
}

/**
 * پاک کردن شمارنده بعد از ورود موفق
 */
function pz_hr_clear_try() {
	delete_transient( pz_hr_throttle_key() );
	delete_transient( pz_hr_tryinfo_key() );
}

/**
 * دقیقهٔ باقی‌مانده تا رفع قفل
 */
function pz_hr_lock_minutes() {
	global $wpdb;
	$k = '_transient_timeout_' . pz_hr_throttle_key();
	$t = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $k
	) );
	if ( ! $t ) return 0;
	return max( 1, (int) ceil( ( $t - time() ) / 60 ) );
}
