<?php
/**
 * 🚗 سامانه ثبت‌نام خودرو — هسته
 *
 * جدول‌ها، فهرست‌های پایه و توابع مشترک.
 *
 * ⚠️ طبق خواستهٔ همیشگی کارفرما: جدول‌های جدید ساخته
 * می‌شوند و هیچ جدول قبلی (۷ جدول ارزیابی · ۳ جدول
 * نظرسنجی · ۲ جدول پیام) دست نمی‌خورد.
 *
 * @package RefahYar
 * @since   3.13.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'PZ_CAR_DB_VERSION', 1 );
define( 'PZ_CAR_COOKIE', 'pz_car_sess' );


/* ═══════════════════════════════════════════════════
 *  ۱) نام جدول‌ها
 * ═══════════════════════════════════════════════════ */

function pz_car_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'pz_car_' . $name;
}

/**
 * آیا این جدول در دیتابیس ساخته شده؟
 *
 * 🚀 نسخه ۳.۷۵.۰ — حافظهٔ موقت یک‌درخواستی
 *
 * اندازه‌گیری روی وردپرس واقعی: صفحهٔ فهرست خودرو **۱۲۰۴ بار**
 * دستور `SHOW TABLES LIKE ...` می‌فرستاد — فقط برای اینکه بپرسد
 * «جدول مدارک هست؟». پاسخ در طول یک درخواست هرگز عوض نمی‌شود.
 *
 * حافظه فقط تا پایان همین درخواست زنده است. بعد از ساخت جدول‌ها
 * (pz_car_install) با pz_car_tables_cache_clear() پاک می‌شود.
 */
function pz_car_table_exists( $name ) {
	global $wpdb;

	$cache = &pz_car_tables_cache();
	$key   = (string) $name;

	if ( isset( $cache[ $key ] ) ) return $cache[ $key ];

	$tb  = pz_car_table( $name );
	$has = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tb ) );

	$cache[ $key ] = $has;
	return $has;
}

/** خودِ حافظه (با ارجاع) — نسخه ۳.۷۵.۰ */
function &pz_car_tables_cache() {
	static $cache = [];
	return $cache;
}

/** پاک کردن حافظه — بعد از ساخت یا حذف جدول‌ها */
function pz_car_tables_cache_clear() {
	$cache = &pz_car_tables_cache();
	$cache = [];
}


/* ═══════════════════════════════════════════════════
 *  ۲) ساخت جدول‌ها
 * ═══════════════════════════════════════════════════ */

function pz_car_install() {
	global $wpdb;

	/* 🚀 ۳.۷۵.۰ — بعد از ساخت جدول‌ها، پاسخِ «جدول هست؟» عوض می‌شود */
	pz_car_tables_cache_clear();
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$c   = $wpdb->get_charset_collate();
	$sql = [];

	/* ───── ۱ افراد مجاز ─────
	   فعلاً از ۱۳۶ نفر سامانهٔ ارزیابی پر می‌شود.
	   بعداً فهرست کل سازمان جایگزین می‌شود.
	   قابل ویرایش در پیشخوان. */
	$p = pz_car_table( 'person' );
	$sql[] = "CREATE TABLE {$p} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		nid         VARCHAR(10)  NOT NULL,
		first_name  VARCHAR(60)  NOT NULL DEFAULT '',
		last_name   VARCHAR(80)  NOT NULL DEFAULT '',
		mobile      VARCHAR(15)  NOT NULL DEFAULT '',
		emp_code    VARCHAR(20)  NOT NULL DEFAULT '',
		unit        VARCHAR(160) NOT NULL DEFAULT '',
		region      VARCHAR(160) NOT NULL DEFAULT '',
		active      TINYINT(1)   NOT NULL DEFAULT 1,
		created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY uniq_nid (nid),
		KEY idx_mobile (mobile),
		KEY idx_active (active)
	) {$c};";

	/* ───── ۲ ثبت‌نام‌ها ───── */
	$r = pz_car_table( 'reg' );
	$sql[] = "CREATE TABLE {$r} (
		id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		nid           VARCHAR(10)  NOT NULL,
		first_name    VARCHAR(60)  NOT NULL DEFAULT '',
		last_name     VARCHAR(80)  NOT NULL DEFAULT '',
		mobile        VARCHAR(15)  NOT NULL DEFAULT '',
		shenas_no     VARCHAR(20)  NOT NULL DEFAULT '',
		shenas_serial VARCHAR(30)  NOT NULL DEFAULT '',
		unit          VARCHAR(160) NOT NULL DEFAULT '',
		region        VARCHAR(160) NOT NULL DEFAULT '',
		address       TEXT         NULL,
		postcode      VARCHAR(10)  NOT NULL DEFAULT '',
		agency_name   VARCHAR(160) NOT NULL DEFAULT '',
		agency_code   VARCHAR(40)  NOT NULL DEFAULT '',
		car_model     VARCHAR(120) NOT NULL DEFAULT '',
		car_color     VARCHAR(60)  NOT NULL DEFAULT '',
		tel_code      VARCHAR(6)   NOT NULL DEFAULT '',
		tel_no        VARCHAR(12)  NOT NULL DEFAULT '',
		bank_name     VARCHAR(80)  NOT NULL DEFAULT '',
		sheba         VARCHAR(26)  NOT NULL DEFAULT '',
		note          TEXT         NULL,
		amount        BIGINT UNSIGNED NOT NULL DEFAULT 0,
		step          TINYINT UNSIGNED NOT NULL DEFAULT 1,
		status        VARCHAR(12)  NOT NULL DEFAULT 'draft',
		submitted_at  DATETIME     NULL,
		updated_at    DATETIME     NULL,
		created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY uniq_nid (nid),
		KEY idx_status (status),
		KEY idx_step (step)
	) {$c};";

	/* ───── ۳ مدارک ───── */
	$f = pz_car_table( 'file' );
	$sql[] = "CREATE TABLE {$f} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		reg_id      BIGINT UNSIGNED NOT NULL,
		slot        VARCHAR(8)   NOT NULL,
		file_name   VARCHAR(190) NOT NULL DEFAULT '',
		file_path   VARCHAR(255) NOT NULL DEFAULT '',
		mime        VARCHAR(60)  NOT NULL DEFAULT '',
		size_kb     INT UNSIGNED NOT NULL DEFAULT 0,
		uploaded_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY uniq_slot (reg_id, slot),
		KEY idx_reg (reg_id)
	) {$c};";

	/* ───── ۴ گزارش فعالیت ───── */
	$l = pz_car_table( 'log' );
	$sql[] = "CREATE TABLE {$l} (
		id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		nid        VARCHAR(10)  NOT NULL DEFAULT '',
		event      VARCHAR(40)  NOT NULL DEFAULT '',
		detail     VARCHAR(255) NOT NULL DEFAULT '',
		ip         VARCHAR(45)  NOT NULL DEFAULT '',
		created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY idx_nid (nid),
		KEY idx_time (created_at)
	) {$c};";

	foreach ( $sql as $q ) {
		dbDelta( $q );
	}

	update_option( 'pz_car_db_version', PZ_CAR_DB_VERSION );
}

add_action( 'admin_init', function () {
	if ( (int) get_option( 'pz_car_db_version', 0 ) < PZ_CAR_DB_VERSION ) {
		pz_car_install();
	}
}, 4 );

add_action( 'after_switch_theme', 'pz_car_install' );


/* ═══════════════════════════════════════════════════
 *  ۳) پر کردن اولیه از سامانهٔ ارزیابی
 *
 *  خواستهٔ کارفرما: «فعلا از این استفاده کن برای تست
 *  تا اونو بگیرم — قابل ویرایش باشه»
 * ═══════════════════════════════════════════════════ */

function pz_car_seed_from_hr() {
	global $wpdb;

	if ( ! pz_car_table_exists( 'person' ) ) return 0;
	if ( ! function_exists( 'pz_hr_table' ) )  return 0;

	$src = pz_hr_table( 'staff' );
	$dst = pz_car_table( 'person' );

	/* اگر جدول کارکنان نیست، کاری نکن */
	$has = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $src ) );
	if ( ! $has ) return 0;

	$rows = $wpdb->get_results(
		"SELECT nid, first_name, last_name, mobile, emp_code, unit
		 FROM {$src} WHERE active = 1"
	);

	$n = 0;
	foreach ( (array) $rows as $s ) {
		/* اگر از قبل هست، رد شو — دادهٔ ویرایش‌شده را خراب نکن */
		$exists = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$dst} WHERE nid = %s", $s->nid )
		);
		if ( $exists ) continue;

		$wpdb->insert( $dst, [
			'nid'        => $s->nid,
			'first_name' => $s->first_name,
			'last_name'  => $s->last_name,
			'mobile'     => $s->mobile,
			'emp_code'   => $s->emp_code,
			'unit'       => $s->unit,
			'active'     => 1,
		], [ '%s', '%s', '%s', '%s', '%s', '%s', '%d' ] );
		$n++;
	}

	return $n;
}


/* ═══════════════════════════════════════════════════
 *  ۴) فهرست‌های قابل تنظیم
 *
 *  همه در پیشخوان قابل ویرایش‌اند — کارفرما بعداً
 *  فهرست واقعی را وارد می‌کند.
 * ═══════════════════════════════════════════════════ */

function pz_car_opt( $key, $default = '' ) {
	$all = get_option( 'pz_car_settings', [] );
	if ( ! is_array( $all ) ) $all = [];
	$val = array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	if ( $key === 'title' && ( $val === 'سامانه خدمات کارکنان' || $val === '' ) ) {
		return 'سامانه خدمات کارکنان سازمان';
	}
	return $val;
}

if ( function_exists( 'add_filter' ) ) {
	add_filter( 'option_pz_car_settings', function ( $opt ) {
		if ( is_array( $opt ) && isset( $opt['title'] ) && $opt['title'] === 'سامانه خدمات کارکنان' ) {
			$opt['title'] = 'سامانه خدمات کارکنان سازمان';
		}
		return $opt;
	} );
}

function pz_car_set_opt( $key, $value ) {
	$all = get_option( 'pz_car_settings', [] );
	if ( ! is_array( $all ) ) $all = [];
	$all[ $key ] = $value;
	update_option( 'pz_car_settings', $all );
}

/**
 * تبدیل متن چندخطی به آرایه
 */
function pz_car_lines( $key, $fallback = [] ) {
	$raw = (string) pz_car_opt( $key, '' );
	if ( trim( $raw ) === '' ) return $fallback;

	$out = [];
	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$line = trim( $line );
		if ( $line !== '' ) $out[] = $line;
	}
	return $out ?: $fallback;
}

/** فهرست خودروها */
function pz_car_models() {
	return pz_car_lines( 'models', [] );
}

/** فهرست رنگ‌ها */
function pz_car_colors() {
	return pz_car_lines( 'colors', [
		'سفید', 'مشکی', 'نقره‌ای', 'خاکستری', 'آبی', 'قرمز',
	] );
}

/** فهرست بانک‌ها */
function pz_car_banks() {
	return pz_car_lines( 'banks', [
		'بانک ملی ایران',
		'بانک ملت',
		'بانک صادرات ایران',
		'بانک تجارت',
		'بانک سپه',
		'بانک کشاورزی',
		'بانک مسکن',
		'بانک رفاه کارگران',
		'بانک پاسارگاد',
		'بانک پارسیان',
		'بانک سامان',
		'بانک اقتصاد نوین',
		'بانک شهر',
		'بانک آینده',
		'بانک قرض‌الحسنه مهر ایران',
		'پست بانک ایران',
	] );
}

/** فهرست محل خدمت (استان/معاونت) */
function pz_car_units() {
	/* 6.18.7.16 — بانک مرکزی منبع یکتاست؛ کادر تنظیمات فقط fallback (اتحاد،
	   نوع‌نویسی‌های کثیف قدیمی را زنده نگه می‌داشت — گزارش کارفرما ۴ دسامبر). */
	if ( function_exists( 'pz_geo_provinces' ) && function_exists( 'pz_geo_ready' ) && pz_geo_ready() ) {
		$g = array_values( array_filter( array_map( 'trim', (array) pz_geo_provinces() ) ) );
		if ( $g ) {
			return function_exists( 'pz_lines_merge' ) ? pz_lines_merge( $g ) : $g;
		}
	}
	$u = pz_car_lines( 'units', [] );
	/* 6.18.7.9 — ادغام نوع‌نویسی موازی استان در فهرست محل خدمت (منطق در region-merge.php) */
	return function_exists( 'pz_lines_merge' ) ? pz_lines_merge( $u ) : $u;
}

/** فهرست شهرستان — قالب: استان|شهرستان */
/**
 * فهرست شهرستان‌ها — ۶.۱۸.۷.۱۷: استان‌به‌استان از بانک مرکزی، با پرکردنِ
 * شکافِ همان استان از متن تنظیمات.
 * ۷.۱۶ «همه‌یا‌هیچ» بود: به‌محض اینکه بانک یک شهر داشت، متن تنظیمات برای همهٔ
 * استان‌ها کنار رفت و کشوییِ استان‌های پوشش‌ندیده خالی شد (گزارش کارفرما).
 * ردیف‌های «استان|نامِ یک استانِ دیگر» پیش از پرکردن با pz_geo_sanitize_pairs
 * پالایش می‌شوند، پس کثیفیِ قدیمی (البرز|تهران) دیگر راهی به فهرست ندارد.
 */
function pz_car_regions() {
	$map = array();
	$geo  = array();
	if ( function_exists( 'pz_geo_lists' ) && function_exists( 'pz_geo_ready' ) && pz_geo_ready() ) {
		foreach ( (array) pz_geo_lists() as $gp => $gc ) {
			$gp = trim( (string) $gp );
			$gc = array_values( array_unique( array_filter( array_map( 'trim', (array) $gc ) ) ) );
			if ( '' === $gp || ! $gc ) {
				continue;
			}
			$map[ $gp ] = $gc;
			$geo[ function_exists( 'pz_region_canon' ) ? pz_region_canon( $gp ) : $gp ] = 1;
		}
	}

	$pairs = array();
	$lines = pz_car_lines( 'regions', [] );
	if ( function_exists( 'pz_geo_sanitize_pairs' ) ) {
		$known = array_keys( $map );
		if ( function_exists( 'pz_region_official_provinces' ) ) {
			$known = array_merge( $known, (array) pz_region_official_provinces() );
		}
		if ( function_exists( 'pz_geo_provinces' ) && function_exists( 'pz_geo_ready' ) && pz_geo_ready() ) {
			$known = array_merge( $known, (array) pz_geo_provinces() );
		}
		$chk   = pz_geo_sanitize_pairs( $lines, $known );
		$pairs = (array) $chk[0];
	} else {
		foreach ( $lines as $line ) {
			$p = array_map( 'trim', explode( '|', (string) $line ) );
			if ( 2 === count( $p ) && '' !== $p[0] && '' !== $p[1] ) {
				$pairs[] = $p;
			}
		}
	}

	$filled = array();
	foreach ( $pairs as $p ) {
		$ck = function_exists( 'pz_region_canon' ) ? pz_region_canon( $p[0] ) : $p[0];
		if ( isset( $geo[ $ck ] ) ) {
			continue; /* بانک مرکزی برای این استان حرف دارد */
		}
		$map[ $p[0] ][] = $p[1];
		$filled[ $p[0] ] = isset( $filled[ $p[0] ] ) ? $filled[ $p[0] ] + 1 : 1;
	}

	$out = function_exists( 'pz_regions_merge' ) ? pz_regions_merge( $map ) : $map;

	$GLOBALS['pz_car_regions_stats'] = array(
		'geo'    => count( $geo ),
		'filled' => $filled,
		'total'  => is_array( $out ) ? count( $out ) : 0,
	);
	return $out;
}

/** گزارش پوشش فهرست شهرستان‌ها: چند استان از بانک، کدام‌ها از متن تنظیمات */
function pz_car_regions_stats() {
	if ( ! isset( $GLOBALS['pz_car_regions_stats'] ) ) {
		pz_car_regions();
	}
	return (array) $GLOBALS['pz_car_regions_stats'];
}

/** مبلغ پیش‌فرض به تومان */
function pz_car_amount() {
	$v = (int) pz_car_opt( 'amount', 50000000 );
	return $v > 0 ? $v : 50000000;
}

/** چهار خانهٔ مدارک + رسید */
function pz_car_slots() {
	return [
		'SH1' => 'صفحهٔ اول شناسنامه',
		'SH2' => 'صفحهٔ دوم شناسنامه',
		'KMR' => 'روی کارت ملی',
		'KMP' => 'پشت کارت ملی',
		'FI'  => 'رسید واریزی',
	];
}


/* ═══════════════════════════════════════════════════
 *  ۵) اعتبارسنجی شماره شبا
 *
 *  خواستهٔ کارفرما تأیید شد: «کلا ۲۶ نویسه درست میگی
 *  رقم کنترلی هم درست میگی»
 *
 *  سه لایه:
 *    ۱ باید IR + ۲۴ رقم باشد (جمعاً ۲۶ نویسه)
 *    ۲ فقط رقم بعد از IR
 *    ۳ رقم کنترلی mod-97 — این غلط تایپی را می‌گیرد
 * ═══════════════════════════════════════════════════ */

function pz_car_clean_sheba( $raw ) {
	$s = pz_car_fa_digits( (string) $raw );
	$s = strtoupper( $s );
	$s = preg_replace( '/[^A-Z0-9]/', '', $s );

	/* اگر کاربر IR ننوشته، اضافه می‌کنیم */
	if ( $s !== '' && strpos( $s, 'IR' ) !== 0 && ctype_digit( $s ) ) {
		$s = 'IR' . $s;
	}

	return $s;
}

/**
 * @return true|string  true اگر درست باشد، وگرنه متن خطا
 */
function pz_car_check_sheba( $raw ) {

	$s = pz_car_clean_sheba( $raw );

	if ( $s === '' ) {
		return 'شماره شبا را وارد کنید.';
	}
	if ( strpos( $s, 'IR' ) !== 0 ) {
		return 'شماره شبا باید با IR شروع شود.';
	}
	if ( strlen( $s ) !== 26 ) {
		return sprintf(
			'شماره شبا باید دقیقاً ۲۶ نویسه باشد (IR و ۲۴ رقم). شما %s نویسه وارد کردید.',
			pz_car_fa_num( strlen( $s ) )
		);
	}
	if ( ! ctype_digit( substr( $s, 2 ) ) ) {
		return 'بعد از IR فقط رقم مجاز است.';
	}

	/* ── رقم کنترلی mod-97 (استاندارد IBAN) ──
	   چهار نویسهٔ اول به آخر منتقل می‌شود،
	   حروف به عدد تبدیل می‌شوند (I=18 · R=27)،
	   باقی‌ماندهٔ تقسیم بر ۹۷ باید ۱ باشد. */
	$re = substr( $s, 4 ) . substr( $s, 0, 4 );
	$num = '';
	for ( $i = 0; $i < strlen( $re ); $i++ ) {
		$ch = $re[ $i ];
		$num .= ctype_alpha( $ch ) ? ( ord( $ch ) - 55 ) : $ch;
	}

	/* تقسیم تکه‌تکه چون عدد از حد PHP بزرگ‌تر است */
	$rem = 0;
	for ( $i = 0; $i < strlen( $num ); $i++ ) {
		$rem = ( $rem * 10 + (int) $num[ $i ] ) % 97;
	}

	if ( $rem !== 1 ) {
		return 'شماره شبا معتبر نیست. لطفاً دوباره بررسی کنید — احتمالاً یک رقم اشتباه تایپ شده است.';
	}

	return true;
}


/* ═══════════════════════════════════════════════════
 *  ۶) ابزارهای کمکی
 * ═══════════════════════════════════════════════════ */

/** تبدیل رقم فارسی و عربی به انگلیسی */
function pz_car_fa_digits( $text ) {
	return strtr( (string) $text, [
		'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
		'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
		'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
		'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
	] );
}

/**
 * آیکون فلش SVG — نسخه ۳.۱۹.۰
 *
 * خواستهٔ کارفرما: «svg هم خیلی بده درست ترش کن»
 * → فلش‌های متنی ← و → با آیکون SVG تمیز جایگزین شدند.
 *
 * چرا SVG درون‌خطی و نه فایل جدا؟ چون پیش‌نمایش داخل
 * برنامه به شبکه دسترسی ندارد و فایل بیرونی لود نمی‌شود.
 *
 * $dir : 'back' = فلش به راست (بازگشت در RTL)
 *        'next' = فلش به چپ  (ادامه در RTL)
 *
 * ⚠️ درس باگ ۳۶: در RTL جهت‌ها برعکس‌اند. اینجا جهت را
 * سخت‌نوشته می‌کنیم تا هیچ ابهامی نماند.
 */
function pz_car_arrow( $dir = 'next' ) {
	$d = ( $dir === 'back' )
		? 'M14 5l7 7-7 7M21 12H3'    /* نوکِ راست */
		: 'M10 5l-7 7 7 7M3 12h18';  /* نوکِ چپ  */

	return '<svg class="pzc-ar" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'
		. '<path d="' . $d . '"/></svg>';
}

/**
 * نمایش عدد — نسخه ۳.۱۹.۰
 *
 * 🔴 تغییر رفتار: این تابع دیگر عدد را فارسی نمی‌کند.
 *
 * خواستهٔ کارفرما: «اعداد هم انگلیسی کن اینجوری بهتره»
 *
 * چرا نام تابع عوض نشد؟ چون ۳۷ جا صدا زده می‌شود. اگر
 * نامش را عوض می‌کردم ۳۷ نقطه باید دست می‌خورد و ریسک
 * خطای تایپی بالا می‌رفت. با برگرداندن رفتار از داخل،
 * فقط همین یک نقطه تغییر کرد و همه‌جا یکدست شد.
 *
 * برعکس هم کار می‌کند: اگر ورودی از قبل رقم فارسی
 * داشته باشد (مثل داده‌ای که کاربر وارد کرده)، آن را
 * هم به لاتین برمی‌گرداند.
 */
function pz_car_fa_num( $n ) {
	return strtr( (string) $n, [
		'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
		'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
		'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
		'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
	] );
}

/** جداکنندهٔ هزارگان — رقم لاتین · نسخه ۳.۱۹.۰ */
function pz_car_money( $n ) {
	return number_format( (int) $n );
}

/** IP کاربر */
function pz_car_ip() {
	$ip = $_SERVER['REMOTE_ADDR'] ?? '';
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/** اعتبارسنجی کد ملی ایران */
function pz_car_check_nid( $raw ) {
	$nid = preg_replace( '/\D/', '', pz_car_fa_digits( $raw ) );

	if ( strlen( $nid ) !== 10 )        return false;
	if ( preg_match( '/^(\d)\1{9}$/', $nid ) ) return false;  // همه یک رقم

	$sum = 0;
	for ( $i = 0; $i < 9; $i++ ) {
		$sum += (int) $nid[ $i ] * ( 10 - $i );
	}
	$r = $sum % 11;
	$c = (int) $nid[9];

	return ( $r < 2 ) ? ( $c === $r ) : ( $c === 11 - $r );
}

/** اعتبارسنجی موبایل */
function pz_car_clean_mobile( $raw ) {
	$m = preg_replace( '/\D/', '', pz_car_fa_digits( $raw ) );

	if ( strpos( $m, '98' ) === 0 && strlen( $m ) === 12 ) {
		$m = '0' . substr( $m, 2 );
	}
	if ( strlen( $m ) === 10 && strpos( $m, '9' ) === 0 ) {
		$m = '0' . $m;
	}

	return ( strlen( $m ) === 11 && strpos( $m, '09' ) === 0 ) ? $m : '';
}


/* ═══════════════════════════════════════════════════
 *  ۷) گزارش فعالیت
 * ═══════════════════════════════════════════════════ */

function pz_car_log( $event, $detail = '', $nid = '' ) {
	global $wpdb;
	if ( ! pz_car_table_exists( 'log' ) ) return;

	$wpdb->insert( pz_car_table( 'log' ), [
		'nid'        => mb_substr( (string) $nid, 0, 10, 'UTF-8' ),
		'event'      => mb_substr( (string) $event, 0, 40, 'UTF-8' ),
		'detail'     => mb_substr( (string) $detail, 0, 255, 'UTF-8' ),
		'ip'         => pz_car_ip(),
		'created_at' => current_time( 'mysql' ),
	], [ '%s', '%s', '%s', '%s', '%s' ] );
}


/* ═══════════════════════════════════════════════════
 *  ۸) پوشهٔ امن مدارک
 *
 *  🔴 مدارک هویتی نباید از اینترنت قابل دسترس باشند.
 *  پوشه با .htaccess محافظت می‌شود و فایل‌ها فقط از
 *  طریق کد و با بررسی دسترسی نمایش داده می‌شوند.
 * ═══════════════════════════════════════════════════ */

function pz_car_upload_dir() {
	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'pz-car';

	if ( ! file_exists( $dir ) ) {
		wp_mkdir_p( $dir );
	}

	/* جلوگیری از دسترسی مستقیم */
	$ht = $dir . '/.htaccess';
	if ( ! file_exists( $ht ) ) {
		file_put_contents( $ht,
			"Order Deny,Allow\nDeny from all\n"
			. "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n"
		);
	}

	$idx = $dir . '/index.php';
	if ( ! file_exists( $idx ) ) {
		file_put_contents( $idx, "<?php\n// Silence is golden.\n" );
	}

	return $dir;
}

/* ═══════════════════════════════════════════════════
 *  🚗 وضعیت «ثبت‌نام خودرو» — نسخه ۳.۸۱.۰
 *
 *  جدا از `enabled` (که کل سامانه را می‌بندد).
 *  پیش‌فرض: باز — تا با نصب این نسخه چیزی عوض نشود.
 * ═══════════════════════════════════════════════════ */

/** آیا ثبت‌نام خرید خودرو باز است؟ */
function pz_car_reg_open() {
	return (bool) pz_car_opt( 'reg_open', 1 );
}

/** متنی که هنگام بسته بودن ثبت‌نام نشان داده می‌شود */
function pz_car_reg_closed_msg() {
	$m = trim( (string) pz_car_opt( 'reg_closed_msg', '' ) );
	return $m !== '' ? $m : 'ثبت‌نام خرید خودرو در حال حاضر بسته است.';
}
