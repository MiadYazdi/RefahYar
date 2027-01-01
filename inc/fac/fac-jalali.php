<?php
/**
 * 📅 تقویم شمسی — نسخه ۴.۰.۰
 *
 * چرا از صفر نوشته شد؟
 *   قالب تا امروز هیچ تقویمی نداشت؛ هر جا تاریخ لازم بود، از
 *   date_i18n وردپرس استفاده می‌شد که فقط «نمایش» را فارسی می‌کند.
 *   سامانهٔ «نظرسنجی اماکن» باید تاریخ ورود و خروج را از کاربر
 *   **بگیرد**، آن هم با تقویم شمسی. پس به تبدیل دوطرفه نیاز داریم:
 *     شمسی → میلادی  (برای ذخیره در ستون DATE و مرتب‌سازی)
 *     میلادی → شمسی  (برای نمایش)
 *
 * 🔴 هیچ کتابخانهٔ بیرونی و هیچ CDN — همه‌چیز داخل قالب، چون
 *    هاست ممکن است به اینترنت دسترسی نداشته باشد.
 *
 * الگوریتم: همان روش شناخته‌شدهٔ jdf (بر پایهٔ شمارش روزها از مبدأ)
 * که برای سال‌های ۱۱۷۸ تا ۱۶۳۳ شمسی دقیق است.
 *
 * @package RefahYar
 * @since   4.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) تبدیل‌ها
 * ═══════════════════════════════════════════════════ */

/**
 * میلادی → شمسی
 *
 * @param  int $gy سال میلادی
 * @param  int $gm ماه
 * @param  int $gd روز
 * @return array [ سال, ماه, روز ] شمسی
 */
function pz_fac_g2j( $gy, $gm, $gd ) {

	$g_d_m = [ 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 ];

	$gy2 = ( $gm > 2 ) ? ( $gy + 1 ) : $gy;

	$days = 355666 + ( 365 * $gy ) + ( (int) ( ( $gy2 + 3 ) / 4 ) )
	      - ( (int) ( ( $gy2 + 99 ) / 100 ) ) + ( (int) ( ( $gy2 + 399 ) / 400 ) )
	      + $gd + $g_d_m[ $gm - 1 ];

	$jy   = -1595 + ( 33 * ( (int) ( $days / 12053 ) ) );
	$days %= 12053;

	$jy   += 4 * ( (int) ( $days / 1461 ) );
	$days %= 1461;

	if ( $days > 365 ) {
		$jy   += (int) ( ( $days - 1 ) / 365 );
		$days  = ( $days - 1 ) % 365;
	}

	if ( $days < 186 ) {
		$jm = 1 + (int) ( $days / 31 );
		$jd = 1 + ( $days % 31 );
	} else {
		$jm = 7 + (int) ( ( $days - 186 ) / 30 );
		$jd = 1 + ( ( $days - 186 ) % 30 );
	}

	return [ $jy, $jm, $jd ];
}

/**
 * شمسی → میلادی
 *
 * @param  int $jy سال شمسی
 * @param  int $jm ماه
 * @param  int $jd روز
 * @return array [ سال, ماه, روز ] میلادی
 */
function pz_fac_j2g( $jy, $jm, $jd ) {

	$jy += 1595;

	$days = -355668 + ( 365 * $jy ) + ( ( (int) ( $jy / 33 ) ) * 8 )
	      + ( (int) ( ( ( $jy % 33 ) + 3 ) / 4 ) ) + $jd
	      + ( ( $jm < 7 ) ? ( ( $jm - 1 ) * 31 ) : ( ( ( $jm - 7 ) * 30 ) + 186 ) );

	$gy    = 400 * ( (int) ( $days / 146097 ) );
	$days %= 146097;

	if ( $days > 36524 ) {
		$gy   += 100 * ( (int) ( --$days / 36524 ) );
		$days %= 36524;
		if ( $days >= 365 ) $days++;
	}

	$gy   += 4 * ( (int) ( $days / 1461 ) );
	$days %= 1461;

	if ( $days > 365 ) {
		$gy   += (int) ( ( $days - 1 ) / 365 );
		$days  = ( $days - 1 ) % 365;
	}

	$gd = $days + 1;

	$sal_a = [ 0, 31,
		( ( $gy % 4 === 0 && $gy % 100 !== 0 ) || ( $gy % 400 === 0 ) ) ? 29 : 28,
		31, 30, 31, 30, 31, 31, 30, 31, 30, 31 ];

	$gm = 0;
	while ( $gm < 13 && $gd > $sal_a[ $gm ] ) {
		$gd -= $sal_a[ $gm ];
		$gm++;
	}

	return [ $gy, $gm, $gd ];
}


/* ═══════════════════════════════════════════════════
 *  ۲) ابزارهای روزمره
 * ═══════════════════════════════════════════════════ */

/** آیا سال شمسی کبیسه است؟ */
function pz_fac_j_leap( $jy ) {
	$a = ( ( ( $jy + 2346 ) % 2820 ) % 128 );
	/* روش ساده و آزموده: اگر اسفند ۳۰ روز داشته باشد، کبیسه است */
	list( $gy, $gm, $gd ) = pz_fac_j2g( $jy, 12, 30 );
	list( $y2, $m2, $d2 ) = pz_fac_g2j( $gy, $gm, $gd );
	unset( $a );
	return ( $y2 === (int) $jy && $m2 === 12 && $d2 === 30 );
}

/** چند روز دارد این ماه شمسی؟ */
function pz_fac_j_days_in_month( $jy, $jm ) {
	$jm = (int) $jm;
	if ( $jm <= 6 )  return 31;
	if ( $jm <= 11 ) return 30;
	return pz_fac_j_leap( $jy ) ? 30 : 29;
}

/** نام ماه‌های شمسی */
function pz_fac_j_months() {
	return [ 1 => 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
	         'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' ];
}

/** نام روزهای هفته — از شنبه */
function pz_fac_j_weekdays() {
	return [ 'ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج' ];
}

/**
 * تاریخ میلادی (Y-m-d) → رشتهٔ شمسی (۱۴۰۵/۰۷/۱۱)
 *
 * @param  string $ymd
 * @param  string $sep
 * @return string
 */
function pz_fac_to_jalali( $ymd, $sep = '/' ) {
	if ( ! $ymd || $ymd === '0000-00-00' ) return '';
	$t = strtotime( $ymd );
	if ( ! $t ) return '';
	list( $jy, $jm, $jd ) = pz_fac_g2j( (int) gmdate( 'Y', $t ), (int) gmdate( 'n', $t ), (int) gmdate( 'j', $t ) );
	return sprintf( '%04d%s%02d%s%02d', $jy, $sep, $jm, $sep, $jd );
}

/**
 * رشتهٔ شمسی (۱۴۰۵/۰۷/۱۱ یا 1405-7-11) → تاریخ میلادی Y-m-d
 *
 * ارقام فارسی و عربی هم پذیرفته می‌شود.
 *
 * @param  string $str
 * @return string '' اگر نامعتبر بود
 */
function pz_fac_from_jalali( $str ) {

	$str = pz_fac_digits( (string) $str );
	if ( ! preg_match( '/^(\d{4})\D(\d{1,2})\D(\d{1,2})$/', trim( $str ), $m ) ) {
		return '';
	}

	$jy = (int) $m[1];
	$jm = (int) $m[2];
	$jd = (int) $m[3];

	if ( $jy < 1300 || $jy > 1500 ) return '';
	if ( $jm < 1 || $jm > 12 )      return '';
	if ( $jd < 1 || $jd > pz_fac_j_days_in_month( $jy, $jm ) ) return '';

	list( $gy, $gm, $gd ) = pz_fac_j2g( $jy, $jm, $jd );
	return sprintf( '%04d-%02d-%02d', $gy, $gm, $gd );
}

/** ارقام فارسی/عربی → لاتین */
function pz_fac_digits( $s ) {
	return strtr( (string) $s, [
		'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
		'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
		'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
		'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
	] );
}

/**
 * ساعت ورودی کاربر → HH:MM معتبر
 *
 * @param  string $str
 * @return string '' اگر نامعتبر بود
 */
function pz_fac_time( $str ) {
	$s = pz_fac_digits( (string) $str );
	if ( ! preg_match( '/^(\d{1,2})\D(\d{1,2})$/', trim( $s ), $m ) ) return '';
	$h = (int) $m[1];
	$i = (int) $m[2];
	if ( $h > 23 || $i > 59 ) return '';
	return sprintf( '%02d:%02d', $h, $i );
}

/** امروز به شمسی */
function pz_fac_today_jalali() {
	$t = function_exists( 'current_time' ) ? current_time( 'timestamp' ) : time(); // phpcs:ignore
	list( $jy, $jm, $jd ) = pz_fac_g2j( (int) gmdate( 'Y', $t ), (int) gmdate( 'n', $t ), (int) gmdate( 'j', $t ) );
	return [ $jy, $jm, $jd ];
}

/**
 * روز هفتهٔ اول ماه شمسی (۰ = شنبه … ۶ = جمعه)
 *
 * برای چیدن جدول تقویم لازم است.
 */
function pz_fac_j_first_weekday( $jy, $jm ) {
	list( $gy, $gm, $gd ) = pz_fac_j2g( $jy, $jm, 1 );
	$w = (int) gmdate( 'w', gmmktime( 12, 0, 0, $gm, $gd, $gy ) ); // ۰ یکشنبه
	return ( $w + 1 ) % 7;                                        // ۰ شنبه
}
