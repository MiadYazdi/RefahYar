<?php
/**
 * هستهٔ نظرسنجی هتل کربلا
 * ساخت جدول‌ها · توابع پایه · اعتبارسنجی
 *
 * @package RefahYar
 * @since   1.7.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'PZ_SV_DB_VER', '1.1.0' );

/* =========================================================
 * ۱) نام جدول‌ها
 * ======================================================= */
function pz_sv_table_members() {
	global $wpdb;
	return $wpdb->prefix . 'pz_sv_members';
}
function pz_sv_table_answers() {
	global $wpdb;
	return $wpdb->prefix . 'pz_sv_answers';
}

/* =========================================================
 * ۲) ساخت جدول‌ها
 * ======================================================= */
function pz_sv_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$charset = $wpdb->get_charset_collate();
	$members = pz_sv_table_members();
	$answers = pz_sv_table_answers();

	// جدول اعضای مجاز
	$sql1 = "CREATE TABLE {$members} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		mobile VARCHAR(11) NOT NULL,
		nid VARCHAR(10) NOT NULL,
		full_name VARCHAR(120) DEFAULT '',
		note VARCHAR(190) DEFAULT '',
		created_at DATETIME NOT NULL,
		PRIMARY KEY (id),
		UNIQUE KEY uniq_person (mobile, nid),
		KEY idx_mobile (mobile),
		KEY idx_nid (nid)
	) {$charset};";

	// جدول پاسخ‌ها
	$sql2 = "CREATE TABLE {$answers} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		member_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		mobile VARCHAR(11) NOT NULL,
		nid VARCHAR(10) NOT NULL,
		full_name VARCHAR(120) DEFAULT '',
		hotel VARCHAR(120) NOT NULL DEFAULT '',
		scores LONGTEXT NOT NULL,
		avg_score DECIMAL(3,2) NOT NULL DEFAULT 0,
		ip VARCHAR(45) DEFAULT '',
		created_at DATETIME NOT NULL,
		PRIMARY KEY (id),
		UNIQUE KEY uniq_vote (mobile, nid, hotel),
		KEY idx_created (created_at)
	) {$charset};";

	dbDelta( $sql1 );
	dbDelta( $sql2 );

	// جدول کد یکبارمصرف (در survey-sms.php تعریف شده)
	if ( function_exists( 'pz_sv_install_otp_table' ) ) {
		pz_sv_install_otp_table();
	}

	update_option( 'pz_sv_db_ver', PZ_SV_DB_VER );
}

/**
 * بررسی در هر بارگذاری — اگر جدول نبود ساخته شود
 */
function pz_sv_maybe_install() {
	if ( get_option( 'pz_sv_db_ver' ) !== PZ_SV_DB_VER ) {
		pz_sv_install_tables();
	}
}
add_action( 'after_setup_theme', 'pz_sv_maybe_install' );

/* =========================================================
 * ۳) ابزارهای کمکی
 * ======================================================= */

/**
 * تبدیل ارقام فارسی/عربی به لاتین + حذف نویسه‌های غیرعدد
 */
function pz_sv_digits( $str ) {
	$fa = [ '۰','۱','۲','۳','۴','۵','۶','۷','۸','۹' ];
	$ar = [ '٠','١','٢','٣','٤','٥','٦','٧','٨','٩' ];
	$en = [ '0','1','2','3','4','5','6','7','8','9' ];
	$str = str_replace( $fa, $en, (string) $str );
	$str = str_replace( $ar, $en, $str );
	return preg_replace( '/\D/', '', $str );
}

/**
 * نمایش عدد — نسخه ۳.۱۹.۰
 *
 * 🔴 تغییر رفتار: دیگر فارسی نمی‌کند، لاتین می‌کند.
 * خواستهٔ کارفرما: «اعداد هم انگلیسی کن اینجوری بهتره»
 *
 * ۱۵۱ نقطه این تابع را صدا می‌زنند (نظرسنجی + ارزیابی).
 * تغییر از داخل تابع یعنی هر ۱۵۱ نقطه یکدست عوض شد
 * بدون اینکه حتی یکی از آن‌ها دست بخورد.
 */
function pz_sv_fa_num( $str ) {
	$fa = [ '۰','۱','۲','۳','۴','۵','۶','۷','۸','۹' ];
	$ar = [ '٠','١','٢','٣','٤','٥','٦','٧','٨','٩' ];
	$en = [ '0','1','2','3','4','5','6','7','8','9' ];
	$s  = str_replace( $fa, $en, (string) $str );
	return str_replace( $ar, $en, $s );
}

/**
 * اعتبارسنجی شمارهٔ موبایل ایران
 */
function pz_sv_valid_mobile( $m ) {
	$m = pz_sv_digits( $m );
	// 0098… (۱۴ نویسه) · 98… (۱۲) · 9… (۱۰)  →  0…
	if ( strlen( $m ) === 14 && substr( $m, 0, 4 ) === '0098' ) $m = '0' . substr( $m, 4 );
	if ( strlen( $m ) === 13 && substr( $m, 0, 4 ) === '0098' ) $m = '0' . substr( $m, 4 );
	if ( strlen( $m ) === 12 && substr( $m, 0, 2 ) === '98' )   $m = '0' . substr( $m, 2 );
	if ( strlen( $m ) === 10 && substr( $m, 0, 1 ) === '9' )    $m = '0' . $m;
	if ( strlen( $m ) !== 11 )              return false;
	if ( substr( $m, 0, 2 ) !== '09' )      return false;
	return $m;
}

/**
 * اعتبارسنجی کد ملی — الگوریتم رسمی رقم کنترل (پیمانه ۱۱)
 */
function pz_sv_valid_nid( $n ) {
	$n = pz_sv_digits( $n );
	$len = strlen( $n );
	if ( $len < 8 || $len > 10 ) return false;
	$n = str_pad( $n, 10, '0', STR_PAD_LEFT );

	// کدهای تک‌رقمی تکراری معتبر نیستند
	if ( preg_match( '/^(\d)\1{9}$/', $n ) ) return false;

	$sum = 0;
	for ( $i = 0; $i < 9; $i++ ) {
		$sum += (int) $n[ $i ] * ( 10 - $i );
	}
	$rem   = $sum % 11;
	$check = (int) $n[9];

	$ok = ( $rem < 2 ) ? ( $check === $rem ) : ( $check === 11 - $rem );
	return $ok ? $n : false;
}

/**
 * IP کاربر
 */
function pz_sv_ip() {
	$keys = [ 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' ];
	foreach ( $keys as $k ) {
		if ( ! empty( $_SERVER[ $k ] ) ) {
			$ip = explode( ',', $_SERVER[ $k ] )[0];
			$ip = trim( $ip );
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) return $ip;
		}
	}
	return '';
}

/* =========================================================
 * ۴) جستجوی عضو
 * ======================================================= */

/**
 * آیا این موبایل + کد ملی در لیست اعضا هست؟
 *
 * @return object|false رکورد عضو یا false
 */
function pz_sv_find_member( $mobile, $nid ) {
	global $wpdb;
	$t = pz_sv_table_members();
	return $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$t} WHERE mobile = %s AND nid = %s LIMIT 1",
		$mobile, $nid
	) );
}

/**
 * آیا این شخص قبلاً برای این هتل رأی داده؟
 */
function pz_sv_already_voted( $mobile, $nid, $hotel ) {
	global $wpdb;
	$t = pz_sv_table_answers();
	$id = $wpdb->get_var( $wpdb->prepare(
		"SELECT id FROM {$t} WHERE mobile = %s AND nid = %s AND hotel = %s LIMIT 1",
		$mobile, $nid, $hotel
	) );
	return $id ? (int) $id : false;
}

/* =========================================================
 * ۵) محدودیت تلاش ناموفق (ضد حملهٔ حدس)
 * ======================================================= */
function pz_sv_attempt_key() {
	return 'pz_sv_try_' . md5( pz_sv_ip() );
}

function pz_sv_attempts_left() {
	$max  = 5;
	$used = (int) get_transient( pz_sv_attempt_key() );
	return max( 0, $max - $used );
}

function pz_sv_add_attempt() {
	$k    = pz_sv_attempt_key();
	$used = (int) get_transient( $k );
	set_transient( $k, $used + 1, 15 * MINUTE_IN_SECONDS );
}

function pz_sv_clear_attempts() {
	delete_transient( pz_sv_attempt_key() );
}

/* =========================================================
 * ۶) نشست (session) بدون PHP session — با کوکی امضاشده
 * ======================================================= */
function pz_sv_make_token( $mobile, $nid ) {
	$data = $mobile . '|' . $nid . '|' . ( time() + 2 * HOUR_IN_SECONDS );
	return base64_encode( $data . '|' . wp_hash( $data ) );
}

function pz_sv_read_token( $token ) {
	$raw = base64_decode( $token, true );
	if ( ! $raw ) return false;
	$p = explode( '|', $raw );
	if ( count( $p ) !== 4 ) return false;
	list( $mobile, $nid, $exp, $sig ) = $p;
	if ( ! hash_equals( wp_hash( "{$mobile}|{$nid}|{$exp}" ), $sig ) ) return false;
	if ( time() > (int) $exp ) return false;
	return [ 'mobile' => $mobile, 'nid' => $nid ];
}

/* =========================================================
 * ۷) 🔒 محافظت از داده‌ها
 *
 * جدول‌های نظرسنجی جدول اختصاصی‌اند (نه نوع‌محتوای وردپرس)،
 * پس به‌صورت پیش‌فرض در هیچ جای عمومی دیده نمی‌شوند:
 *   ❌ در REST API نیستند
 *   ❌ در جستجوی سایت نیستند
 *   ❌ نقشهٔ سایت شاملشان نمی‌شود
 *   ❌ آدرس مستقیمی برایشان وجود ندارد
 *
 * تنها راه دسترسی، صفحهٔ پیشخوان با مجوز manage_options است.
 * این لایه فقط برای اطمینان مضاعف است.
 * ======================================================= */

/**
 * جلوگیری از دسترسی مستقیم به فایل‌های نظرسنجی
 */
add_action( 'init', function () {
	if ( ! isset( $_GET['pz_sv_export_raw'] ) ) {
		return;
	}
	if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.', 'خطای دسترسی', [ 'response' => 403 ] );
	}
} );
