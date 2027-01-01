<?php
/**
 * 🏨 سامانهٔ «نظرسنجی اماکن» — هستهٔ داده — نسخه ۴.۰.۰
 *
 * خواستهٔ کارفرما (۱۱ مهر ۱۴۰۵):
 *   «داخل پنل سامانه خدمات کارکنان یک کارت جدید: نظرسنجی اماکن.
 *    اول انتخاب استان، بعد امکانِ همان استان (هر دو کشویی)،
 *    بعد تاریخ و ساعت ورود و خروج به شمسی، بعد صفحهٔ سؤال‌ها.»
 *
 * ┌─ داده‌ها از کجا می‌آیند؟ ────────────────────────────────┐
 * │ روی همان هاست، دیتابیس جداگانه‌ای برای ربات هست:          │
 * │   refahyar_demo.provinces  → ۳۱ استان                    │
 * │   refahyar_demo.hotels     → ۲۷۴ امکان (province_id)     │
 * │                                                          │
 * │ 🔴 خواستهٔ صریح کارفرما: «کل دیتابیس‌ها جدا باشه، یکی      │
 * │    اکسپورت گرفتم خراب نشه». پس:                           │
 * │      · از دیتابیس ربات فقط **خوانده** می‌شود (SELECT)     │
 * │      · هیچ‌وقت چیزی در آن نوشته/حذف نمی‌شود               │
 * │      · یک کپی در جدول‌های خودمان نگه می‌داریم (گزینهٔ «الف»)│
 * │      · اگر ربات خاموش شود، سامانه همچنان کار می‌کند       │
 * └──────────────────────────────────────────────────────────┘
 *
 * @package RefahYar
 * @since   4.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** شمارهٔ ساختار جدول‌ها — با هر تغییر ساختار یکی بالا می‌رود */
define( 'PZ_FAC_DB_VERSION', 3 );

/** نام پیش‌فرض جدول‌های مبدأ (دیتابیس ربات) */
define( 'PZ_FAC_SRC_PROV',  'refahyar_demo.provinces' );
define( 'PZ_FAC_SRC_PLACE', 'refahyar_demo.hotels' );


/* ═══════════════════════════════════════════════════
 *  ۱) نام جدول‌های خودمان
 * ═══════════════════════════════════════════════════ */

/**
 * @param string $what prov | place | eval
 */
function pz_fac_table( $what ) {
	global $wpdb;
	$map = [
		'prov'  => 'pz_fac_prov',
		'place' => 'pz_fac_place',
		'eval'  => 'pz_fac_eval',
		'trash' => 'pz_fac_trash',   /* ♻️ ۴.۲.۰ — سطل بازیافت ارزیابی‌ها */
	];
	return $wpdb->prefix . ( $map[ $what ] ?? 'pz_fac_eval' );
}

/** آیا جدول ساخته شده؟ (با حافظهٔ موقتِ قابل تازه‌سازی — درس ۸۰) */
function pz_fac_table_exists( $what, $fresh = false ) {
	global $wpdb;
	static $cache = [];
	if ( $fresh ) $cache = [];
	if ( isset( $cache[ $what ] ) ) return $cache[ $what ];
	$t = pz_fac_table( $what );
	$cache[ $what ] = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) );
	return $cache[ $what ];
}


/* ═══════════════════════════════════════════════════
 *  ۲) ساخت جدول‌ها
 * ═══════════════════════════════════════════════════ */

function pz_fac_install() {

	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();

	/* ───── استان‌ها (کپی) ───── */
	$p = pz_fac_table( 'prov' );
	dbDelta( "CREATE TABLE {$p} (
		id        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		src_id    INT          NOT NULL,
		name      VARCHAR(190) NOT NULL DEFAULT '',
		en_name   VARCHAR(190) NOT NULL DEFAULT '',
		n_places  INT          NOT NULL DEFAULT 0,
		PRIMARY KEY (id),
		UNIQUE KEY uniq_src (src_id),
		KEY idx_name (name)
	) {$c};" );

	/* ───── اماکن (کپی) ───── */
	$l = pz_fac_table( 'place' );
	dbDelta( "CREATE TABLE {$l} (
		id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		src_id     INT          NOT NULL,
		name       VARCHAR(255) NOT NULL DEFAULT '',
		en_name    VARCHAR(255) NOT NULL DEFAULT '',
		prov_id    INT          NOT NULL DEFAULT 0,
		prov_name  VARCHAR(190) NOT NULL DEFAULT '',
		city_id    INT          NOT NULL DEFAULT 0,
		url        VARCHAR(500) NOT NULL DEFAULT '',
		active     TINYINT(1)   NOT NULL DEFAULT 1,
		manual     TINYINT(1)   NOT NULL DEFAULT 0,
		synced_at  DATETIME     NULL,
		PRIMARY KEY (id),
		UNIQUE KEY uniq_src (src_id),
		KEY idx_prov (prov_id),
		KEY idx_active (active)
	) {$c};" );

	/* ───── ارزیابی‌ها ─────
	   هر اقامت یک ردیف (خواستهٔ کارفرما: «هر بار اقامت، یک ارزیابی تازه») */
	$e = pz_fac_table( 'eval' );
	dbDelta( "CREATE TABLE {$e} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		nid         VARCHAR(10)  NOT NULL DEFAULT '',
		full_name   VARCHAR(160) NOT NULL DEFAULT '',
		mobile      VARCHAR(15)  NOT NULL DEFAULT '',
		unit        VARCHAR(160) NOT NULL DEFAULT '',
		prov_id     INT          NOT NULL DEFAULT 0,
		prov_name   VARCHAR(190) NOT NULL DEFAULT '',
		place_id    INT          NOT NULL DEFAULT 0,
		place_name  VARCHAR(255) NOT NULL DEFAULT '',
		in_date     DATE         NULL,
		out_date    DATE         NULL,
		in_time     VARCHAR(5)   NOT NULL DEFAULT '',
		out_time    VARCHAR(5)   NOT NULL DEFAULT '',
		nights      INT          NOT NULL DEFAULT 0,
		q1          TINYINT      NOT NULL DEFAULT 0,
		q2          TINYINT      NOT NULL DEFAULT 0,
		q3          TINYINT      NOT NULL DEFAULT 0,
		q4          TINYINT      NOT NULL DEFAULT 0,
		q5          TINYINT      NOT NULL DEFAULT 0,
		q6          VARCHAR(10)  NOT NULL DEFAULT '',
		q7          VARCHAR(60)  NOT NULL DEFAULT '',
		q8          TINYINT      NOT NULL DEFAULT 0,
		avg_score   DECIMAL(3,2) NOT NULL DEFAULT 0,
		note        TEXT         NULL,
		ip          VARCHAR(45)  NOT NULL DEFAULT '',
		created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY idx_nid (nid),
		KEY idx_place (place_id),
		KEY idx_prov (prov_id),
		KEY idx_time (created_at)
	) {$c};" );

	/* ───── ♻️ سطل بازیافت — نسخه ۴.۲.۰ ─────
	   همان درس سامانهٔ خودرو: حذف هیچ‌وقت نباید فاجعه باشد. */
	$t = pz_fac_table( 'trash' );
	dbDelta( "CREATE TABLE {$t} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		eval_id     BIGINT UNSIGNED NOT NULL DEFAULT 0,
		nid         VARCHAR(10)  NOT NULL DEFAULT '',
		full_name   VARCHAR(160) NOT NULL DEFAULT '',
		place_name  VARCHAR(255) NOT NULL DEFAULT '',
		prov_name   VARCHAR(190) NOT NULL DEFAULT '',
		row_json    LONGTEXT     NULL,
		deleted_by  VARCHAR(160) NOT NULL DEFAULT '',
		deleted_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		restored_at DATETIME     NULL,
		PRIMARY KEY (id),
		KEY idx_time (deleted_at)
	) {$c};" );

	update_option( 'pz_fac_db_version', PZ_FAC_DB_VERSION );
	pz_fac_table_exists( 'eval', true );
}

add_action( 'admin_init', function () {
	if ( (int) get_option( 'pz_fac_db_version', 0 ) < PZ_FAC_DB_VERSION ) {
		pz_fac_install();
	}
}, 5 );

add_action( 'after_switch_theme', 'pz_fac_install' );

/**
 * اگر جدول‌ها نبودند یا ساختارشان کهنه بود، همان لحظه بساز
 *
 * 🐛 ۴.۴.۰ — آزمون زنده: ستون تازهٔ `manual` فقط وقتی ساخته می‌شد که
 * مدیر به پیشخوان سر بزند (admin_init). اگر مدیرعامل مستقیم از کارتابل
 * «افزودن اقامتگاه» را می‌زد، درج بی‌صدا شکست می‌خورد.
 * حالا شمارهٔ ساختار هم همین‌جا بررسی می‌شود.
 */
function pz_fac_ready() {

	if ( (int) get_option( 'pz_fac_db_version', 0 ) < PZ_FAC_DB_VERSION ) {
		pz_fac_install();
		return pz_fac_table_exists( 'eval', true );
	}

	if ( pz_fac_table_exists( 'eval' ) && pz_fac_table_exists( 'place' ) ) return true;
	pz_fac_install();
	return pz_fac_table_exists( 'eval', true );
}


/* ═══════════════════════════════════════════════════
 *  ۳) خواندن از دیتابیس ربات (فقط SELECT)
 * ═══════════════════════════════════════════════════ */

/**
 * نام جدول مبدأ — از تنظیمات، با بررسی سخت‌گیرانه
 *
 * 🔒 چون این نام مستقیم داخل SQL می‌نشیند (نمی‌شود prepare کرد)،
 *    فقط حروف، رقم، زیرخط و یک نقطه مجاز است. هر چیز دیگر = رد.
 *
 * @param  string $which prov | place
 * @return string '' یعنی نامعتبر
 */
function pz_fac_src( $which ) {

	$def  = ( $which === 'prov' ) ? PZ_FAC_SRC_PROV : PZ_FAC_SRC_PLACE;
	$name = (string) get_option( 'pz_fac_src_' . $which, $def );
	$name = trim( $name );

	if ( ! preg_match( '/^[A-Za-z0-9_]+(\.[A-Za-z0-9_]+)?$/', $name ) ) return '';

	/* نام را به شکل `db`.`table` می‌نویسیم تا با نام‌های عددی هم کار کند */
	$parts = explode( '.', $name );
	return '`' . implode( '`.`', $parts ) . '`';
}

/**
 * ♻️ هم‌گام‌سازی: استان‌ها و اماکن را از ربات بخوان و در جدول خودمان بنویس
 *
 * 🔴 در دیتابیس ربات هیچ نوشتنی انجام نمی‌شود.
 *
 * @return array [ ok, msg, prov, place ]
 */
function pz_fac_sync() {

	global $wpdb;

	pz_fac_ready();

	$src_p = pz_fac_src( 'prov' );
	$src_l = pz_fac_src( 'place' );

	if ( ! $src_p || ! $src_l ) {
		return [ 'ok' => false, 'msg' => 'نام جدول‌های مبدأ در تنظیمات درست نیست.', 'prov' => 0, 'place' => 0 ];
	}

	$hide = $wpdb->hide_errors();

	/* ── استان‌ها ── */
	$provs = $wpdb->get_results( "SELECT id, name, en_name FROM {$src_p}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL

	if ( $wpdb->last_error ) {
		$err = $wpdb->last_error;
		$wpdb->show_errors( $hide );
		return [
			'ok'    => false,
			'prov'  => 0,
			'place' => 0,
			'msg'   => 'دیتابیس ربات خوانده نشد: ' . $err
			         . ' — در سی‌پنل بخش MySQL Databases، کاربرِ دیتابیس وردپرس را به دیتابیس ربات هم اضافه کنید (دسترسی خواندن کافی است).',
		];
	}

	/* ── اماکن ── */
	$places = $wpdb->get_results(
		"SELECT id, name, en_name, province_id, city_id, url FROM {$src_l}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL

	if ( $wpdb->last_error ) {
		$err = $wpdb->last_error;
		$wpdb->show_errors( $hide );
		return [ 'ok' => false, 'msg' => 'جدول اماکن خوانده نشد: ' . $err, 'prov' => 0, 'place' => 0 ];
	}

	$wpdb->show_errors( $hide );

	$tp = pz_fac_table( 'prov' );
	$tl = pz_fac_table( 'place' );

	/* نام استان‌ها برای چسباندن به هر امکان */
	$pname = [];
	$n_p = 0;
	foreach ( (array) $provs as $p ) {
		$sid = (int) $p['id'];
		$pname[ $sid ] = (string) $p['name'];
		/* 🔴 عمداً از «INSERT … ON DUPLICATE KEY» استفاده نشد:
		   آن دستور مخصوص MySQL است و روی هر محیطی قابل آزمون نیست.
		   این روش ساده‌تر است و همه‌جا یک‌جور کار می‌کند. */
		$row = [ 'name' => (string) $p['name'], 'en_name' => (string) ( $p['en_name'] ?? '' ) ];
		$has = $wpdb->get_var( $wpdb->prepare(    // phpcs:ignore WordPress.DB.PreparedSQL
			"SELECT id FROM {$tp} WHERE src_id = %d", $sid ) );
		if ( $has ) {
			$wpdb->update( $tp, $row, [ 'id' => (int) $has ] );
		} else {
			$wpdb->insert( $tp, array_merge( [ 'src_id' => $sid ], $row ) );
		}
		$n_p++;
	}

	$now  = current_time( 'mysql' );
	$n_l  = 0;
	$cnt  = [];

	foreach ( (array) $places as $l ) {
		$sid  = (int) $l['id'];
		$prov = (int) ( $l['province_id'] ?? 0 );
		$row = [
			'name'      => (string) $l['name'],
			'en_name'   => (string) ( $l['en_name'] ?? '' ),
			'prov_id'   => $prov,
			'prov_name' => (string) ( $pname[ $prov ] ?? '' ),
			'city_id'   => (int) ( $l['city_id'] ?? 0 ),
			'url'       => (string) ( $l['url'] ?? '' ),
			'synced_at' => $now,
		];
		$has = $wpdb->get_var( $wpdb->prepare(    // phpcs:ignore WordPress.DB.PreparedSQL
			"SELECT id FROM {$tl} WHERE src_id = %d", $sid ) );
		if ( $has ) {
			$wpdb->update( $tl, $row, [ 'id' => (int) $has ] );
		} else {
			$wpdb->insert( $tl, array_merge( [ 'src_id' => $sid, 'active' => 1 ], $row ) );
		}
		$cnt[ $prov ] = ( $cnt[ $prov ] ?? 0 ) + 1;
		$n_l++;
	}

	/* شمار اماکن هر استان */
	foreach ( $cnt as $pid => $n ) {
		$wpdb->query( $wpdb->prepare(      // phpcs:ignore WordPress.DB.PreparedSQL
			"UPDATE {$tp} SET n_places = %d WHERE src_id = %d", (int) $n, (int) $pid ) );
	}

	update_option( 'pz_fac_synced_at', $now );

	return [
		'ok'    => true,
		'prov'  => $n_p,
		'place' => $n_l,
		'msg'   => sprintf( '%d استان و %d امکان به‌روز شد.', $n_p, $n_l ),
	];
}


/* ═══════════════════════════════════════════════════
 *  ۴) خواندن برای کشویی‌ها
 * ═══════════════════════════════════════════════════ */

/**
 * استان‌هایی که دست‌کم یک امکان دارند
 *
 * @return array [ [src_id, name, n_places], … ]
 */
function pz_fac_provinces() {
	global $wpdb;
	if ( ! pz_fac_table_exists( 'prov' ) ) return [];
	$tp = pz_fac_table( 'prov' );
	return (array) $wpdb->get_results(
		"SELECT src_id, name, n_places FROM {$tp}
		  WHERE n_places > 0 ORDER BY name ASC", ARRAY_A );
}

/**
 * اماکن یک استان
 *
 * @param  int $prov_id
 * @return array
 */
function pz_fac_places( $prov_id ) {
	global $wpdb;
	if ( ! pz_fac_table_exists( 'place' ) ) return [];
	$tl = pz_fac_table( 'place' );
	return (array) $wpdb->get_results( $wpdb->prepare(    // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT src_id, name, prov_id, prov_name, url FROM {$tl}
		  WHERE prov_id = %d AND active = 1 ORDER BY name ASC", (int) $prov_id ), ARRAY_A );
}

/** یک امکان با شناسهٔ مبدأ */
function pz_fac_place( $src_id ) {
	global $wpdb;
	if ( ! pz_fac_table_exists( 'place' ) ) return null;
	$tl = pz_fac_table( 'place' );
	return $wpdb->get_row( $wpdb->prepare(                // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT * FROM {$tl} WHERE src_id = %d", (int) $src_id ), ARRAY_A );
}

/** شمار کپی‌شده‌ها — برای نمایش در تنظیمات */
function pz_fac_counts() {
	global $wpdb;
	$out = [ 'prov' => 0, 'place' => 0, 'eval' => 0 ];
	foreach ( $out as $k => $v ) {
		if ( pz_fac_table_exists( $k ) ) {
			$t = pz_fac_table( $k );
			$out[ $k ] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
	}
	return $out;
}


/* ═══════════════════════════════════════════════════
 *  ۵) پرسش‌نامه — یک جا تعریف می‌شود، همه‌جا از همین خوانده می‌شود
 *     (درس ۷۲: دو جا که یک چیز نشان می‌دهند باید از یک تابع بخوانند)
 * ═══════════════════════════════════════════════════ */

/**
 * @return array key => [ متن, نوع, گزینه‌ها ]
 *   نوع: stars | yesno | select
 */
function pz_fac_questions() {
	return [
		'q1' => [ 'میزان رضایت و سهولت برای رزرو مجموعه', 'stars', [] ],
		'q2' => [ 'عملکرد و نحوهٔ پذیرش محل اقامت (حسن رفتار)', 'stars', [] ],
		'q3' => [ 'وسایل و اقلام به تعداد در اختیار گذاشته شد؟ (صابون، شامپو و …)', 'stars', [] ],
		'q4' => [ 'وضعیت نظافت اتاق و محل اقامت', 'stars', [] ],
		'q5' => [ 'وضعیت نظافت کلی محل اقامت', 'stars', [] ],
		'q6' => [ 'نحوهٔ دریافت هزینه طبق ابلاغیه صورت گرفته است؟', 'yesno', [] ],
		'q7' => [ 'نحوهٔ دریافت هزینهٔ اقامت', 'select', [
			'دستگاه پوز',
			'کارت به کارت رفاه‌یار',
			'نقدی',
			'کارت به کارت پذیرش‌گر',
			'واریز فیش',
		] ],
		'q8' => [ 'در کل ارزیابی شما از مجموعه اقامتگاه چیست؟', 'stars', [] ],   // ۵.۴.۰ — نام اقامتگاه در فرم جای‌گذاری می‌شود
	];
}

/** کلید پرسش‌های ستاره‌ای (برای میانگین) */
function pz_fac_star_keys() {
	$out = [];
	foreach ( pz_fac_questions() as $k => $q ) {
		if ( $q[1] === 'stars' ) $out[] = $k;
	}
	return $out;
}

/** میانگین ستاره‌ها */
function pz_fac_avg( $row ) {
	$sum = 0; $n = 0;
	foreach ( pz_fac_star_keys() as $k ) {
		$v = (int) ( $row[ $k ] ?? 0 );
		if ( $v > 0 ) { $sum += $v; $n++; }
	}
	return $n ? round( $sum / $n, 2 ) : 0;
}


/* ═══════════════════════════════════════════════════
 *  ۶) ♻️ سطل بازیافت ارزیابی‌ها — نسخه ۴.۲.۰
 *
 *  خواستهٔ کارفرما: «قابلیت حذف داشته باشه، سطل بازیافت داشته باشه»
 *  همان الگوی آزموده‌شدهٔ سامانهٔ خودرو:
 *    حذف = انداختن در سطل (با عکس کامل JSON) · برگرداندن تا ۳۰ روز
 * ═══════════════════════════════════════════════════ */

define( 'PZ_FAC_TRASH_DAYS', 30 );

/**
 * حذف یک ارزیابی → اول در سطل
 *
 * @return array [ ok, msg ]
 */
function pz_fac_delete_eval( $id, $by = '' ) {

	global $wpdb;

	$id = (int) $id;
	if ( ! $id || ! pz_fac_table_exists( 'eval' ) ) return [ false, 'ارزیابی پیدا نشد.' ];

	$te  = pz_fac_table( 'eval' );
	$row = $wpdb->get_row( $wpdb->prepare(      // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT * FROM {$te} WHERE id = %d", $id ), ARRAY_A );

	if ( ! $row ) return [ false, 'این ارزیابی وجود ندارد.' ];

	pz_fac_ready();

	$wpdb->insert( pz_fac_table( 'trash' ), [
		'eval_id'    => $id,
		'nid'        => (string) $row['nid'],
		'full_name'  => (string) $row['full_name'],
		'place_name' => (string) $row['place_name'],
		'prov_name'  => (string) $row['prov_name'],
		'row_json'   => wp_json_encode( $row ),
		'deleted_by' => mb_substr( (string) $by, 0, 160 ),
		'deleted_at' => current_time( 'mysql' ),
	] );

	$wpdb->delete( $te, [ 'id' => $id ], [ '%d' ] );

	if ( function_exists( 'pz_car_log' ) ) {
		pz_car_log( 'fac_delete', sprintf( 'ارزیابی «%s» حذف شد — ♻️ در سطل (تا %d روز)',
			$row['place_name'], PZ_FAC_TRASH_DAYS ), (string) $row['nid'] );
	}

	return [ true, sprintf( 'ارزیابی %s حذف شد و تا %s روز قابل برگرداندن است.',
		$row['full_name'] ?: $row['nid'], pz_sv_fa_num( PZ_FAC_TRASH_DAYS ) ) ];
}

/** برگرداندن از سطل */
function pz_fac_trash_restore( $id ) {

	global $wpdb;

	$id = (int) $id;
	if ( ! $id || ! pz_fac_table_exists( 'trash' ) ) return [ false, 'سطل در دسترس نیست.' ];

	$tt  = pz_fac_table( 'trash' );
	$row = $wpdb->get_row( $wpdb->prepare(      // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT * FROM {$tt} WHERE id = %d", $id ), ARRAY_A );

	if ( ! $row )                         return [ false, 'این مورد در سطل نیست.' ];
	if ( ! empty( $row['restored_at'] ) ) return [ false, 'این ارزیابی قبلاً برگردانده شده است.' ];

	$data = json_decode( (string) $row['row_json'], true );
	if ( ! is_array( $data ) ) return [ false, 'دادهٔ ذخیره‌شده خوانا نیست.' ];

	/* شناسهٔ قدیمی را نمی‌نویسیم تا با ردیف‌های تازه تداخل نکند (درس ۹۱) */
	unset( $data['id'] );
	$wpdb->insert( pz_fac_table( 'eval' ), $data );

	if ( ! $wpdb->insert_id ) return [ false, 'برگرداندن ممکن نشد.' ];

	$wpdb->update( $tt, [ 'restored_at' => current_time( 'mysql' ) ], [ 'id' => $id ], [ '%s' ], [ '%d' ] );

	if ( function_exists( 'pz_car_log' ) ) {
		pz_car_log( 'fac_restore', sprintf( 'ارزیابی «%s» از سطل برگشت', $row['place_name'] ),
			(string) $row['nid'] );
	}

	return [ true, sprintf( 'ارزیابی %s برگردانده شد.', $row['full_name'] ?: $row['nid'] ) ];
}

/** ردیف‌های سطل */
function pz_fac_trash_rows() {
	global $wpdb;
	if ( ! pz_fac_table_exists( 'trash' ) ) return [];
	$tt = pz_fac_table( 'trash' );
	return (array) $wpdb->get_results(          // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT * FROM {$tt} ORDER BY id DESC LIMIT 200", ARRAY_A );
}

/** چند مورد قابل برگرداندن است؟ */
function pz_fac_trash_count() {
	global $wpdb;
	if ( ! pz_fac_table_exists( 'trash' ) ) return 0;
	$tt = pz_fac_table( 'trash' );
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tt} WHERE restored_at IS NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/** چند روز مهلت مانده؟ */
function pz_fac_trash_days_left( $deleted_at ) {
	$t = strtotime( (string) $deleted_at );
	if ( ! $t ) return 0;
	return max( 0, PZ_FAC_TRASH_DAYS - (int) floor( ( time() - $t ) / DAY_IN_SECONDS ) );
}

/** پاک‌سازی کهنه‌ها — روزی یک‌بار */
function pz_fac_trash_purge() {
	global $wpdb;
	if ( ! pz_fac_table_exists( 'trash' ) ) return 0;
	$tt  = pz_fac_table( 'trash' );
	$old = gmdate( 'Y-m-d H:i:s', time() - ( PZ_FAC_TRASH_DAYS * DAY_IN_SECONDS ) );
	return (int) $wpdb->query( $wpdb->prepare(  // phpcs:ignore WordPress.DB.PreparedSQL
		"DELETE FROM {$tt} WHERE deleted_at < %s", $old ) );
}

add_action( 'init', function () {
	if ( ! is_admin() ) return;
	if ( get_transient( 'pz_fac_trash_purged' ) ) return;
	set_transient( 'pz_fac_trash_purged', 1, DAY_IN_SECONDS );
	pz_fac_trash_purge();
}, 99 );


/* ═══════════════════════════════════════════════════
 *  ۷) آمار هر امکان — برای فهرست اماکن در کارتابل
 * ═══════════════════════════════════════════════════ */

/**
 * همهٔ اماکن + شمار ارزیابی و میانگین هر کدام
 *
 * 🔴 اماکنی که هنوز ارزیابی ندارند هم می‌آیند (خواستهٔ کارفرما:
 *    «لیست را بیاور ولی خالی باشد»).
 *
 * @param array $a [ q, prov, sort, per, pg ]
 */
function pz_fac_places_stats( $a = [] ) {

	global $wpdb;

	if ( ! pz_fac_table_exists( 'place' ) ) {
		return [ 'rows' => [], 'total' => 0, 'pages' => 1, 'pg' => 1, 'per' => 25 ];
	}

	$tl = pz_fac_table( 'place' );
	$te = pz_fac_table( 'eval' );
	$has_eval = pz_fac_table_exists( 'eval' );

	$where = [ 'l.active = 1' ];
	$args  = [];

	$q = trim( (string) ( $a['q'] ?? '' ) );
	if ( $q !== '' ) {
		$like    = '%' . $wpdb->esc_like( $q ) . '%';
		$where[] = '( l.name LIKE %s OR l.prov_name LIKE %s )';
		array_push( $args, $like, $like );
	}

	$prov = (int) ( $a['prov'] ?? 0 );
	if ( $prov ) { $where[] = 'l.prov_id = %d'; $args[] = $prov; }

	$w = implode( ' AND ', $where );

	$sql_c = "SELECT COUNT(*) FROM {$tl} l WHERE {$w}";
	$total = (int) ( $args
		? $wpdb->get_var( $wpdb->prepare( $sql_c, $args ) )   // phpcs:ignore WordPress.DB.PreparedSQL
		: $wpdb->get_var( $sql_c ) );                         // phpcs:ignore WordPress.DB.PreparedSQL

	$per   = (int) ( $a['per'] ?? 25 );
	if ( $per < 10 || $per > 500 ) $per = 25;
	$pages = max( 1, (int) ceil( $total / $per ) );
	$pg    = max( 1, min( (int) ( $a['pg'] ?? 1 ), $pages ) );
	$off   = ( $pg - 1 ) * $per;

	$sorts = [
		'name'  => 'l.name ASC',
		'prov'  => 'l.prov_name ASC, l.name ASC',
		'most'  => 'n_eval DESC, l.name ASC',
		'best'  => 'avg_eval DESC, n_eval DESC',
		'worst' => 'avg_eval ASC, n_eval DESC',
	];
	$skey  = isset( $sorts[ $a['sort'] ?? '' ] ) ? $a['sort'] : 'name';
	$order = $sorts[ $skey ];

	$cols = $has_eval
		? "( SELECT COUNT(*) FROM {$te} e WHERE e.place_id = l.src_id ) AS n_eval,
		   ( SELECT AVG(e.avg_score) FROM {$te} e WHERE e.place_id = l.src_id ) AS avg_eval"
		: '0 AS n_eval, 0 AS avg_eval';

	$sql = "SELECT l.src_id, l.name, l.prov_id, l.prov_name, {$cols}
	          FROM {$tl} l WHERE {$w} ORDER BY {$order} LIMIT %d OFFSET %d";

	$rows = (array) $wpdb->get_results(          // phpcs:ignore WordPress.DB.PreparedSQL
		$wpdb->prepare( $sql, array_merge( $args, [ $per, $off ] ) ), ARRAY_A );

	return [ 'rows' => $rows, 'total' => $total, 'pages' => $pages, 'pg' => $pg, 'per' => $per ];
}


/* ═══════════════════════════════════════════════════
 *  ۸) ➕ افزودن اقامتگاه با دست — نسخه ۴.۴.۰
 *
 *  خواستهٔ کارفرما: «یک دکمهٔ افزودن هتل برای مدیر بگذار؛
 *  استان را بزند و اطلاعات لازم را بگیرد و وارد لیست کند.»
 *
 *  🔴 شناسهٔ این‌ها **منفی** است تا هیچ‌وقت با شناسه‌های ربات
 *     تداخل نکند؛ پس هم‌گام‌سازی بعدی رویشان نمی‌نویسد و
 *     پاکشان هم نمی‌کند.
 * ═══════════════════════════════════════════════════ */

/**
 * @param  array $in [ prov, name, en_name, url ]
 * @return array [ ok, msg, src_id ]
 */
function pz_fac_add_place( $in ) {

	global $wpdb;
	pz_fac_ready();

	$prov = (int) ( $in['prov'] ?? 0 );
	$name = trim( (string) ( $in['name'] ?? '' ) );
	$en   = trim( (string) ( $in['en_name'] ?? '' ) );
	$url  = trim( (string) ( $in['url'] ?? '' ) );

	if ( ! $name )            return [ false, 'نام اقامتگاه را بنویسید.', 0 ];
	if ( mb_strlen( $name ) > 200 ) return [ false, 'نام اقامتگاه خیلی بلند است.', 0 ];
	if ( ! $prov )            return [ false, 'استان را انتخاب کنید.', 0 ];

	/* استان باید واقعاً در فهرست باشد */
	$tp    = pz_fac_table( 'prov' );
	$pname = $wpdb->get_var( $wpdb->prepare(      // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT name FROM {$tp} WHERE src_id = %d", $prov ) );
	if ( ! $pname ) return [ false, 'این استان در فهرست نیست.', 0 ];

	if ( $url !== '' ) {
		$url = esc_url_raw( $url );
		if ( ! $url ) return [ false, 'نشانی اینترنتی درست نیست.', 0 ];
	}

	$tl = pz_fac_table( 'place' );

	/* نام تکراری در همان استان؟ */
	$dup = (int) $wpdb->get_var( $wpdb->prepare(  // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT COUNT(*) FROM {$tl} WHERE prov_id = %d AND name = %s", $prov, $name ) );
	if ( $dup ) return [ false, 'این اقامتگاه از قبل در همین استان هست.', 0 ];

	/* شناسهٔ منفی تازه */
	$min = (int) $wpdb->get_var( "SELECT MIN(src_id) FROM {$tl}" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$sid = ( $min < 0 ) ? ( $min - 1 ) : -1;

	$wpdb->insert( $tl, [
		'src_id'    => $sid,
		'name'      => $name,
		'en_name'   => mb_substr( $en, 0, 200 ),
		'prov_id'   => $prov,
		'prov_name' => (string) $pname,
		'city_id'   => 0,
		'url'       => $url,
		'active'    => 1,
		'manual'    => 1,
		'synced_at' => current_time( 'mysql' ),
	] );

	if ( ! $wpdb->insert_id ) return [ false, 'ثبت نشد؛ دوباره تلاش کنید.', 0 ];

	/* شمار اماکن استان به‌روز شود */
	$n = (int) $wpdb->get_var( $wpdb->prepare(    // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT COUNT(*) FROM {$tl} WHERE prov_id = %d AND active = 1", $prov ) );
	$wpdb->update( $tp, [ 'n_places' => $n ], [ 'src_id' => $prov ] );

	if ( function_exists( 'pz_car_log' ) ) {
		pz_car_log( 'fac_place_add', sprintf( 'اقامتگاه «%s» (%s) با دست اضافه شد', $name, $pname ) );
	}

	return [ true, sprintf( 'اقامتگاه «%s» به فهرست استان %s اضافه شد.', $name, $pname ), $sid ];
}

/** حذف اقامتگاهِ دستی (فقط همان‌ها — اماکن ربات دست نمی‌خورند) */
function pz_fac_del_place( $src_id ) {

	global $wpdb;
	$sid = (int) $src_id;
	if ( $sid >= 0 ) return [ false, 'فقط اقامتگاه‌هایی که با دست اضافه شده‌اند حذف می‌شوند.' ];

	$tl  = pz_fac_table( 'place' );
	$row = $wpdb->get_row( $wpdb->prepare(        // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT * FROM {$tl} WHERE src_id = %d", $sid ), ARRAY_A );
	if ( ! $row ) return [ false, 'پیدا نشد.' ];

	/* اگر ارزیابی دارد، حذف نمی‌شود */
	if ( pz_fac_table_exists( 'eval' ) ) {
		$te = pz_fac_table( 'eval' );
		$n  = (int) $wpdb->get_var( $wpdb->prepare(   // phpcs:ignore WordPress.DB.PreparedSQL
			"SELECT COUNT(*) FROM {$te} WHERE place_id = %d", $sid ) );
		if ( $n ) return [ false, 'این اقامتگاه ارزیابی دارد و حذف نمی‌شود.' ];
	}

	$wpdb->delete( $tl, [ 'src_id' => $sid ], [ '%d' ] );

	if ( function_exists( 'pz_car_log' ) ) {
		pz_car_log( 'fac_place_del', sprintf( 'اقامتگاه دستی «%s» حذف شد', $row['name'] ) );
	}
	return [ true, sprintf( 'اقامتگاه «%s» حذف شد.', $row['name'] ) ];
}
