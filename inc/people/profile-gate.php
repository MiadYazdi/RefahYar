<?php
/**
 * 🔐 قفل خدمات تا تکمیل پروفایل — نسخه ۶.۱۰.۰
 *
 * چرا ساخته شد؟
 *   در جدول «نظرسنجی اماکن» دو ردیف بدون نام و بدون کد ملی ثبت شده بود و
 *   معلوم نبود چه کسی پاسخ داده. علت: کاربری که فقط *وارد* شده ولی پروفایلش
 *   را پر نکرده، نام و مشخصاتی ندارد که در ردیف ذخیره شود.
 *
 * خواستهٔ کارفرما (۵ مهر):
 *   «اگر کسی اطلاعات پر کرد یعنی پروفایل تکمیل شده، بتونه وارد کارت‌ها بشه —
 *    چه اینایی که الان هست چه در آینده میاد»
 *   و انتخابش: کارت دیده شود ولی **قفل** باشد + راهنمای رفتن به پروفایل.
 *
 * 🔴 یک جا تعریف می‌شود تا هر کارت تازه‌ای که در آینده اضافه شود، خودکار
 *    همین قفل را داشته باشد (قانون ۱۴ — هر تنظیم فقط یک جا).
 *
 * ⚠️ صفحهٔ خودِ پروفایل هرگز قفل نمی‌شود، وگرنه کاربر در بن‌بست می‌افتد.
 *
 * @package RefahYar
 * @since   6.10.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/**
 * آیا قفل روشن است؟ (ارزیابی ← تنظیمات ← 🔑 دسترسی‌ها)
 */
function pz_gate_on() {
	if ( ! function_exists( 'pz_hr_opt' ) ) return true;
	$v = pz_hr_opt( 'gate_profile' );
	return $v === null ? true : (bool) $v;
}


/**
 * پروندهٔ کاربر جاری (واقعی یا مجازیِ فهرست کارکنان)
 */
function pz_gate_reg( $reg = null ) {
	if ( $reg ) return $reg;

	if ( function_exists( 'pz_car_reg' ) ) {
		$reg = pz_car_reg();
	}
	if ( ! $reg && function_exists( 'pz_people_virtual_reg' ) && function_exists( 'pz_car_current_nid' ) ) {
		$nid = pz_car_current_nid();
		if ( $nid ) $reg = pz_people_virtual_reg( $nid );
	}
	return $reg ?: null;
}


/**
 * فیلدهای ناقص پروفایل — همان ۶ فیلد تأییدشدهٔ کارفرما
 *
 * @return array فهرست برچسب‌های فارسیِ ناقص (خالی = پروفایل کامل)
 */
function pz_gate_missing( $reg = null ) {
	if ( ! function_exists( 'pz_car_profile_progress' ) ) return [];

	$reg = pz_gate_reg( $reg );
	if ( ! $reg ) return [ 'پروفایل' ];

	$pp = pz_car_profile_progress( $reg );
	return ! empty( $pp['missing'] ) ? (array) $pp['missing'] : [];
}


/**
 * آیا اجازهٔ ورود به کارت‌های خدمات را دارد؟
 *
 * 🔴 هر کارت تازه فقط همین یک تابع را صدا می‌زند.
 */
function pz_gate_ok( $reg = null ) {
	if ( ! pz_gate_on() ) return true;              // قفل خاموش است
	return pz_gate_missing( $reg ) === [];
}


/**
 * درصد تکمیل — برای نوار پیشرفت کارت قفل
 */
function pz_gate_percent( $reg = null ) {
	if ( ! function_exists( 'pz_car_profile_progress' ) ) return 100;
	$reg = pz_gate_reg( $reg );
	if ( ! $reg ) return 0;
	$pp = pz_car_profile_progress( $reg );
	return (int) ( $pp['percent'] ?? 0 );
}


/**
 * پیام کوتاه «چرا قفل است» — داخل کارت قفل‌شده
 */
function pz_gate_reason( $reg = null ) {
	$miss = pz_gate_missing( $reg );
	if ( ! $miss ) return '';

	return sprintf(
		'برای باز شدن، پروفایل خود را کامل کنید — %s مورد باقی مانده: %s',
		function_exists( 'pz_car_fa_num' ) ? pz_car_fa_num( count( $miss ) ) : count( $miss ),
		implode( ' · ', $miss )
	);
}


/**
 * نشان «🔒 نیازمند تکمیل پروفایل» + دکمهٔ رفتن به پروفایل
 *
 * @param bool $with_btn دکمه هم چاپ شود؟
 */
function pz_gate_lock_html( $with_btn = true ) {
	$url = function_exists( 'pz_car_page_url' )
		? add_query_arg( 'profile', '1', pz_car_page_url() )
		: '#';

	$out = '<span class="pzc-serv-lock">'
		. ( function_exists( 'pz_icon' ) ? pz_icon( 'lock', 14 ) : '🔒' )
		. ' نیازمند تکمیل پروفایل</span>';

	if ( $with_btn ) {
		$out .= sprintf(
			'<a class="pzc-btn sm ghost" href="%s">تکمیل پروفایل</a>',
			esc_url( $url )
		);
	}
	return $out;
}


/**
 * پیام بالای صفحهٔ پروفایل، وقتی کاربر از یک کارت قفل به اینجا فرستاده شد
 */
function pz_gate_redirect_notice() {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( empty( $GLOBALS['pz_gate_hit'] ) && empty( $_GET['gate'] ) ) return;

	$miss = pz_gate_missing();
	if ( ! $miss ) return;

	printf(
		'<div class="pzc-warn">%s <b>برای ورود به خدمات، اول پروفایل را کامل کنید.</b><br>%s</div>',
		function_exists( 'pz_icon' ) ? pz_icon( 'lock', 15 ) : '🔒',
		esc_html( 'باقی‌مانده: ' . implode( ' · ', $miss ) )
	);
}


/**
 * پاسخ خطای یکدست برای درخواست‌های مستقیم (POST یا آدرس دستی)
 *
 * 🔴 درس ۱۲۰: گیت‌کردن کارت کافی نیست — آدرس مستقیم و POST دستی
 *    هم باید بسته شود.
 */
function pz_gate_deny_text() {
	return 'برای استفاده از این بخش، اول پروفایل خود را کامل کنید.';
}
