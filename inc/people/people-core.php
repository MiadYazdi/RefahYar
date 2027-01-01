<?php
/**
 * 👥 فهرست کارکنان سازمان — هستهٔ ورود به پنل — نسخه ۵.۰.۰
 *
 * خواستهٔ کارفرما (۱۲ مهر ۱۴۰۵):
 *   «دیتابیس خودرو و سامانهٔ کل سازمان را جدا کن. من می‌خواهم افراد را به
 *    سامانه اضافه کنم، به خودرو اضافه می‌شود. هر کارتی اینجا می‌آید دیتابیس
 *    جدا: سامانهٔ خودرو · سامانهٔ ارزیابی · سامانهٔ ورود کارکنان سازمان — هر سه جدا»
 *
 * معماری تازه:
 *   wp_pz_people      ← چه کسی می‌تواند وارد /panel/ شود        (این فایل)
 *   wp_pz_car_person  ← چه کسی کارت «خرید خودرو» را می‌بیند     (بدون تغییر)
 *   wp_pz_fac_person  ← چه کسی کارت «نظرسنجی اماکن» را می‌بیند  (این فایل)
 *
 * 🔴 هیچ دادهٔ موجودی حذف نمی‌شود. هنگام ارتقا، فهرست فعلیِ خودرو
 *    یک‌بار در جدول تازه کپی می‌شود تا هیچ‌کس دسترسی‌اش را از دست ندهد.
 *
 * @package RefahYar
 * @since   5.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! defined( 'PZ_PEOPLE_DB_VERSION' ) ) define( 'PZ_PEOPLE_DB_VERSION', 3 );
if ( ! defined( 'PZ_PEOPLE_TRASH_DAYS' ) ) define( 'PZ_PEOPLE_TRASH_DAYS', 30 );


/* ═══════════════════════════════════════════════════
 *  ۱) جدول‌ها
 * ═══════════════════════════════════════════════════ */

/**
 * نام جدول‌ها
 *
 * @param string $what people | fac
 */
function pz_people_table( $what = 'people' ) {
	global $wpdb;
	$map = [
		'people' => 'pz_people',        // فهرست ورود کارکنان سازمان
		'fac'    => 'pz_fac_person',    // فهرست مجاز نظرسنجی اماکن
		'trash'  => 'pz_people_trash',  // ♻️ سطل بازیافت کارکنان — ۵.۶.۰
	];
	return $wpdb->prefix . ( $map[ $what ] ?? $map['people'] );
}

/** جدول هست؟ */
function pz_people_table_exists( $what = 'people' ) {
	global $wpdb;
	$tb = pz_people_table( $what );
	return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tb ) ) === $tb;
}

/** ساخت جدول‌ها */
function pz_people_install() {

	global $wpdb;
	/* 🛡 ۵.۱.۰ — به‌جای require خام: اگر dbDelta نبود و فایلش هم نبود،
	   بی‌صدا رد می‌شویم (در محیط آزمون و CLI خطای مرگبار نمی‌دهیم). */
	if ( ! function_exists( 'dbDelta' ) ) {
		$up = ABSPATH . 'wp-admin/includes/upgrade.php';
		if ( is_string( ABSPATH ) && file_exists( $up ) ) require_once $up;
	}
	if ( ! function_exists( 'dbDelta' ) ) return;

	$c  = $wpdb->get_charset_collate();
	$tp = pz_people_table( 'people' );
	$tf = pz_people_table( 'fac' );

	dbDelta( "CREATE TABLE {$tp} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		nid         VARCHAR(10)  NOT NULL,
		first_name  VARCHAR(60)  NOT NULL DEFAULT '',
		last_name   VARCHAR(80)  NOT NULL DEFAULT '',
		mobile      VARCHAR(15)  NOT NULL DEFAULT '',
		emp_code    VARCHAR(20)  NOT NULL DEFAULT '',
		unit        VARCHAR(160) NOT NULL DEFAULT '',
		region      VARCHAR(160) NOT NULL DEFAULT '',
		active      TINYINT(1)   NOT NULL DEFAULT 1,
		note        VARCHAR(190) NOT NULL DEFAULT '',
		created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY uniq_nid (nid),
		KEY idx_mobile (mobile),
		KEY idx_active (active)
	) {$c};" );

	dbDelta( "CREATE TABLE {$tf} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		nid         VARCHAR(10)  NOT NULL,
		first_name  VARCHAR(60)  NOT NULL DEFAULT '',
		last_name   VARCHAR(80)  NOT NULL DEFAULT '',
		mobile      VARCHAR(15)  NOT NULL DEFAULT '',
		unit        VARCHAR(160) NOT NULL DEFAULT '',
		active      TINYINT(1)   NOT NULL DEFAULT 1,
		created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY uniq_nid (nid),
		KEY idx_active (active)
	) {$c};" );

	/* ♻️ ۵.۶.۰ — سطل بازیافت: حذف کارمند باید قابل برگشت باشد (درس ۹۱) */
	$tt = pz_people_table( 'trash' );
	dbDelta( "CREATE TABLE {$tt} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		nid         VARCHAR(10)  NOT NULL,
		full_name   VARCHAR(160) NOT NULL DEFAULT '',
		row_json    LONGTEXT     NULL,
		deleted_by  VARCHAR(80)  NOT NULL DEFAULT '',
		deleted_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY idx_nid (nid),
		KEY idx_time (deleted_at)
	) {$c};" );

	update_option( 'pz_people_db_version', PZ_PEOPLE_DB_VERSION );
}

/**
 * آماده‌سازی — هم در پیشخوان و هم در خودِ سایت
 *
 * درس ۱۰۳: ساختار تازه باید در مسیر front-end هم ساخته شود،
 * نه فقط وقتی مدیر به پیشخوان سر می‌زند.
 */
function pz_people_ready() {

	static $done = false;
	if ( $done ) return true;

	$ver = (int) get_option( 'pz_people_db_version', 0 );

	if ( $ver < PZ_PEOPLE_DB_VERSION || ! pz_people_table_exists( 'people' ) ) {
		pz_people_install();
		pz_people_seed_from_car();
	}

	$done = true;
	return true;
}


/* ═══════════════════════════════════════════════════
 *  ۲) انتقال امن — یک‌بار از فهرست خودرو کپی می‌شود
 * ═══════════════════════════════════════════════════ */

/**
 * 🔴 مهم‌ترین بخش ارتقا:
 *    قبل از این نسخه، «فهرست مجاز خودرو» همزمان کلید ورود هم بود.
 *    پس اگر فهرست تازه خالی بماند، هیچ‌کس نمی‌تواند وارد شود.
 *    این تابع همهٔ آن افراد را یک‌بار کپی می‌کند (هیچ چیزی پاک نمی‌شود).
 *
 * @return int تعداد ردیف‌های کپی‌شده
 */
function pz_people_seed_from_car() {

	global $wpdb;

	if ( get_option( 'pz_people_seeded' ) ) return 0;
	if ( ! function_exists( 'pz_car_table' ) ) return 0;
	if ( ! pz_people_table_exists( 'people' ) ) return 0;

	$src = pz_car_table( 'person' );
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $src ) ) !== $src ) return 0;

	$dst  = pz_people_table( 'people' );
	$rows = $wpdb->get_results( "SELECT * FROM `{$src}`" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$n    = 0;

	foreach ( $rows as $r ) {

		$exists = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM {$dst} WHERE nid = %s", $r->nid ) );
		if ( $exists ) continue;

		$wpdb->insert( $dst, [
			'nid'        => $r->nid,
			'first_name' => $r->first_name,
			'last_name'  => $r->last_name,
			'mobile'     => $r->mobile,
			'emp_code'   => $r->emp_code ?? '',
			'unit'       => $r->unit ?? '',
			'region'     => $r->region ?? '',
			'active'     => (int) ( $r->active ?? 1 ),
			'note'       => 'کپی از فهرست خودرو هنگام ارتقا به ۵.۰.۰',
			'created_at' => $r->created_at ?? current_time( 'mysql' ),
		], [ '%s','%s','%s','%s','%s','%s','%s','%d','%s','%s' ] );

		$n++;
	}

	update_option( 'pz_people_seeded', current_time( 'mysql' ), false );
	update_option( 'pz_people_seed_count', $n, false );

	return $n;
}


/* ═══════════════════════════════════════════════════
 *  ۳) خواندن
 * ═══════════════════════════════════════════════════ */

/** ردیف یک نفر از فهرست ورود (فقط فعال‌ها) */
function pz_people_get( $nid ) {

	global $wpdb;

	$nid = preg_replace( '/\D/', '', (string) $nid );
	if ( strlen( $nid ) !== 10 ) return null;

	pz_people_ready();
	if ( ! pz_people_table_exists( 'people' ) ) return null;

	$tb = pz_people_table( 'people' );
	return $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$tb} WHERE nid = %s AND active = 1", $nid ) );
}

/** تعداد کل و فعال */
function pz_people_counts() {

	global $wpdb;
	pz_people_ready();

	if ( ! pz_people_table_exists( 'people' ) ) return [ 'all' => 0, 'active' => 0 ];

	$tb = pz_people_table( 'people' );
	return [
		'all'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tb}" ),          // phpcs:ignore WordPress.DB.PreparedSQL
		'active' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tb} WHERE active = 1" ), // phpcs:ignore WordPress.DB.PreparedSQL
	];
}

/**
 * ردیف‌ها با جستجو و صفحه‌بندی
 *
 * @param array $a q · per · pg
 */
function pz_people_rows( $a = [] ) {

	global $wpdb;
	pz_people_ready();

	$q   = sanitize_text_field( $a['q'] ?? '' );
	$per = max( 10, min( 500, (int) ( $a['per'] ?? 50 ) ) );
	$pg  = max( 1, (int) ( $a['pg'] ?? 1 ) );
	$tb  = pz_people_table( 'people' );

	$parts = [];
	$args  = [];

	if ( $q !== '' ) {
		$like    = '%' . $wpdb->esc_like( $q ) . '%';
		$parts[] = '(nid LIKE %s OR first_name LIKE %s OR last_name LIKE %s OR mobile LIKE %s OR unit LIKE %s OR region LIKE %s)';
		$args    = array_merge( $args, [ $like, $like, $like, $like, $like, $like ] );
	}

	/* 🗺 ۵.۶.۰ — فیلتر استان/منطقه */
	$region = sanitize_text_field( $a['region'] ?? '' );
	if ( $region !== '' ) {
		$parts[] = 'region = %s';
		$args[]  = $region;
	}

	/* ↕ ۵.۶.۰ — مرتب‌سازی (فهرست سفید) */
	$sorts = pz_people_sorts();
	$skey  = isset( $sorts[ $a['sort'] ?? '' ] ) ? $a['sort'] : 'name';
	$order = $sorts[ $skey ][1];

	$where = $parts ? implode( ' AND ', $parts ) : '1=1';

	$total = (int) $wpdb->get_var( $args
		? $wpdb->prepare( "SELECT COUNT(*) FROM {$tb} WHERE {$where}", $args ) // phpcs:ignore WordPress.DB.PreparedSQL
		: "SELECT COUNT(*) FROM {$tb}" );                                      // phpcs:ignore WordPress.DB.PreparedSQL

	$off  = ( $pg - 1 ) * $per;
	$sql  = "SELECT * FROM {$tb} WHERE {$where} ORDER BY {$order} LIMIT %d OFFSET %d";
	$rows = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $args, [ $per, $off ] ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL

	return [
		'rows'  => $rows,
		'total' => $total,
		'pages' => max( 1, (int) ceil( $total / $per ) ),
		'per'   => $per,
		'pg'    => $pg,
		'sort'  => $skey,
	];
}


/* ═══════════════════════════════════════════════════
 *  ۴) نوشتن
 * ═══════════════════════════════════════════════════ */

/**
 * افزودن یک نفر به فهرست ورود
 *
 * @return array [ ok => bool, msg => string ]
 */
function pz_people_add( $d ) {

	global $wpdb;
	pz_people_ready();

	$nid = preg_replace( '/\D/', '',
		function_exists( 'pz_car_fa_digits' ) ? pz_car_fa_digits( $d['nid'] ?? '' ) : ( $d['nid'] ?? '' ) );

	if ( strlen( $nid ) !== 10 ) {
		return [ 'ok' => false, 'msg' => 'کد ملی باید ۱۰ رقم باشد.' ];
	}
	$warn_chk = ( function_exists( 'pz_car_check_nid' ) && ! pz_car_check_nid( $nid ) );

	$tb = pz_people_table( 'people' );

	if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tb} WHERE nid = %s", $nid ) ) ) {
		return [ 'ok' => false, 'msg' => 'این کد ملی از قبل در فهرست ورود هست.' ];
	}

	$mobile = function_exists( 'pz_car_clean_mobile' )
		? pz_car_clean_mobile( $d['mobile'] ?? '' )
		: preg_replace( '/\D/', '', (string) ( $d['mobile'] ?? '' ) );

	if ( ! $mobile ) {
		return [ 'ok' => false, 'msg' => 'شمارهٔ موبایل درست نیست. مثال: 09121234567' ];
	}

	$wpdb->insert( $tb, [
		'nid'        => $nid,
		'first_name' => sanitize_text_field( $d['first_name'] ?? '' ),
		'last_name'  => sanitize_text_field( $d['last_name'] ?? '' ),
		'mobile'     => $mobile,
		'emp_code'   => sanitize_text_field( $d['emp_code'] ?? '' ),
		'unit'       => sanitize_text_field( $d['unit'] ?? '' ),
		'region'     => sanitize_text_field( $d['region'] ?? '' ),
		'active'     => 1,
		'created_at' => current_time( 'mysql' ),
	], [ '%s','%s','%s','%s','%s','%s','%s','%d','%s' ] );

	$msg = 'به فهرست ورود اضافه شد.';
	if ( $warn_chk ) {
		$msg .= ' ⚠️ رقم کنترلی این کد ملی استاندارد نیست؛ اگر از درستی‌اش مطمئنید مشکلی ندارد.';
	}

	return [ 'ok' => true, 'msg' => $msg ];
}

/** ویرایش یک ردیف */
function pz_people_update( $id, $d ) {

	global $wpdb;
	pz_people_ready();

	$id = (int) $id;
	if ( ! $id ) return false;

	$tb  = pz_people_table( 'people' );
	$old = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tb} WHERE id = %d", $id ) );
	if ( ! $old ) return false;

	$set = [];
	if ( isset( $d['nid'] ) ) {
		$nid = preg_replace( '/\D/', '',
			function_exists( 'pz_car_fa_digits' ) ? pz_car_fa_digits( $d['nid'] ) : $d['nid'] );
		if ( strlen( $nid ) === 10 && $nid !== $old->nid ) {
			$dup = $wpdb->get_var( $wpdb->prepare(
				"SELECT id FROM {$tb} WHERE nid = %s AND id <> %d", $nid, $id ) );
			if ( ! $dup ) {
				$set['nid'] = $nid;
			}
		}
	}
	foreach ( [ 'first_name', 'last_name', 'emp_code', 'unit', 'region' ] as $k ) {
		if ( isset( $d[ $k ] ) ) $set[ $k ] = sanitize_text_field( $d[ $k ] );
	}
	if ( isset( $d['mobile'] ) ) {
		$mob = function_exists( 'pz_car_clean_mobile' )
			? pz_car_clean_mobile( $d['mobile'] ) : preg_replace( '/\D/', '', $d['mobile'] );
		if ( $mob !== '' ) $set['mobile'] = $mob;
	}
	if ( isset( $d['active'] ) ) $set['active'] = (int) ! empty( $d['active'] );

	if ( ! $set ) return false;

	$ok = ( false !== $wpdb->update( $tb, $set, [ 'id' => $id ] ) );

	/* 🔗 ۶.۱۶.۷ — همگام‌سازی اطلاعات ویرایش‌شده با فهرست خودرو، پرونده خودرو و سایر کارت‌ها */
	$target_nid = $old->nid;
	$sync_common = [];
	foreach ( [ 'first_name', 'last_name', 'mobile', 'unit' ] as $ck ) {
		if ( isset( $set[ $ck ] ) ) $sync_common[ $ck ] = $set[ $ck ];
	}
	if ( isset( $set['nid'] ) ) $sync_common['nid'] = $set['nid'];

	if ( function_exists( 'pz_car_table_exists' ) && pz_car_table_exists( 'person' ) ) {
		$car_set = $sync_common;
		if ( isset( $set['emp_code'] ) ) $car_set['emp_code'] = $set['emp_code'];
		if ( isset( $set['region'] ) )   $car_set['region']   = $set['region'];
		if ( $car_set ) {
			$wpdb->update( pz_car_table( 'person' ), $car_set, [ 'nid' => $target_nid ] );
		}
	}
	if ( function_exists( 'pz_car_table_exists' ) && pz_car_table_exists( 'reg' ) ) {
		$reg_set = $sync_common;
		if ( isset( $set['emp_code'] ) ) $reg_set['emp_code'] = $set['emp_code'];
		if ( isset( $set['region'] ) )   $reg_set['region']   = $set['region'];
		if ( $reg_set ) {
			$wpdb->update( pz_car_table( 'reg' ), $reg_set, [ 'nid' => $target_nid ] );
		}
	}
	if ( function_exists( 'pz_acc_services' ) && $sync_common ) {
		foreach ( array_keys( pz_acc_services() ) as $sk ) {
			if ( $sk === 'car' ) continue;
			$stb = pz_acc_table( $sk );
			if ( $stb && $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $stb ) ) === $stb ) {
				$wpdb->update( $stb, $sync_common, [ 'nid' => $target_nid ] );
			}
		}
	}

	return $ok;
}

/** حذف از فهرست ورود */
function pz_people_delete( $id ) {
	global $wpdb;
	pz_people_ready();
	return (bool) $wpdb->delete( pz_people_table( 'people' ), [ 'id' => (int) $id ], [ '%d' ] );
}


/* ═══════════════════════════════════════════════════
 *  ۵) دسترسی هر سامانه
 * ═══════════════════════════════════════════════════ */

/**
 * آیا این کد ملی مجاز به دیدن کارت «خرید خودرو» است؟
 * (منبع حقیقت همان جدول قدیمی wp_pz_car_person است — دست‌نخورده)
 */
function pz_people_can_car( $nid ) {
	if ( ! function_exists( 'pz_car_person' ) ) return false;
	$nid = preg_replace( '/\D/', '', (string) $nid );
	return (bool) pz_car_person( $nid );
}

/** کارت «نظرسنجی اماکن» برای همه باز است؟ */
function pz_people_fac_open_all() {
	return (bool) get_option( 'pz_fac_access_all', 1 );
}

/**
 * آیا این کد ملی مجاز به دیدن کارت «نظرسنجی اماکن» است؟
 *
 * پیش‌فرض: همهٔ کسانی که وارد پنل می‌شوند مجازند (کلید pz_fac_access_all).
 * اگر کارفرما کلید را خاموش کند، فقط فهرست wp_pz_fac_person.
 */
function pz_people_can_fac( $nid ) {

	/* 🔗 ۵.۱.۰ — حالا ماژول عمومیِ «افراد مجاز هر کارت» پاسخ می‌دهد.
	   این تابع فقط برای سازگاری با کدهای قبلی مانده است. */
	if ( function_exists( 'pz_acc_can' ) ) return pz_acc_can( 'fac', $nid );

	if ( pz_people_fac_open_all() ) return true;

	global $wpdb;
	pz_people_ready();

	$nid = preg_replace( '/\D/', '', (string) $nid );
	if ( strlen( $nid ) !== 10 ) return false;
	if ( ! pz_people_table_exists( 'fac' ) ) return false;

	$tb = pz_people_table( 'fac' );
	return (bool) $wpdb->get_var( $wpdb->prepare(
		"SELECT id FROM {$tb} WHERE nid = %s AND active = 1", $nid ) );
}

/** افزودن به فهرست مجاز نظرسنجی اماکن */
function pz_people_fac_add( $nid, $extra = [] ) {

	global $wpdb;
	pz_people_ready();

	$nid = preg_replace( '/\D/', '', (string) $nid );
	if ( strlen( $nid ) !== 10 ) return [ 'ok' => false, 'msg' => 'کد ملی باید ۱۰ رقم باشد.' ];

	$tb = pz_people_table( 'fac' );
	if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tb} WHERE nid = %s", $nid ) ) ) {
		return [ 'ok' => false, 'msg' => 'این کد ملی از قبل در فهرست نظرسنجی اماکن هست.' ];
	}

	/* اگر در فهرست ورود بود، نامش را از همان‌جا برمی‌داریم */
	$p = pz_people_get( $nid );

	$wpdb->insert( $tb, [
		'nid'        => $nid,
		'first_name' => sanitize_text_field( $extra['first_name'] ?? ( $p->first_name ?? '' ) ),
		'last_name'  => sanitize_text_field( $extra['last_name']  ?? ( $p->last_name  ?? '' ) ),
		'mobile'     => sanitize_text_field( $extra['mobile']     ?? ( $p->mobile     ?? '' ) ),
		'unit'       => sanitize_text_field( $extra['unit']       ?? ( $p->unit       ?? '' ) ),
		'active'     => 1,
		'created_at' => current_time( 'mysql' ),
	], [ '%s','%s','%s','%s','%s','%d','%s' ] );

	return [ 'ok' => true, 'msg' => 'به فهرست نظرسنجی اماکن اضافه شد.' ];
}

/** حذف از فهرست مجاز نظرسنجی اماکن */
function pz_people_fac_delete( $id ) {
	global $wpdb;
	pz_people_ready();
	return (bool) $wpdb->delete( pz_people_table( 'fac' ), [ 'id' => (int) $id ], [ '%d' ] );
}

/** ردیف‌های فهرست نظرسنجی اماکن */
function pz_people_fac_rows( $limit = 300 ) {
	global $wpdb;
	pz_people_ready();
	if ( ! pz_people_table_exists( 'fac' ) ) return [];
	$tb = pz_people_table( 'fac' );
	return $wpdb->get_results( $wpdb->prepare(
		"SELECT * FROM {$tb} ORDER BY last_name ASC LIMIT %d", (int) $limit ) );
}


/* ═══════════════════════════════════════════════════
 *  ۶) پروندهٔ مجازی برای کسی که فقط اجازهٔ ورود دارد
 * ═══════════════════════════════════════════════════ */

/**
 * 🔴 چرا لازم است؟
 *    کل صفحهٔ پنل با ردیف «ثبت‌نام خودرو» ($reg) ساخته شده بود.
 *    حالا کسی هست که وارد می‌شود ولی اصلاً در طرح خودرو نیست و
 *    هیچ ردیف ثبت‌نامی ندارد. بدون این، چنین کاربری بعد از ورود
 *    دوباره صفحهٔ ورود را می‌دید.
 *
 *    اینجا یک شیء هم‌شکلِ ردیف ثبت‌نام می‌سازیم (فقط در حافظه،
 *    هیچ چیزی در دیتابیس نوشته نمی‌شود) تا پروفایل و بقیهٔ کارت‌ها
 *    عادی کار کنند.
 */
function pz_people_virtual_reg( $nid ) {

	$p = pz_people_get( $nid );
	if ( ! $p ) return null;

	$o = new stdClass();

	$meta = function_exists( 'get_option' ) ? get_option( 'pz_pmeta_' . $p->nid, [] ) : [];
	if ( ! is_array( $meta ) ) $meta = [];

	$o->id            = 0;          // 🔴 صفر یعنی «پروندهٔ خودرو ندارد»
	$o->nid           = $p->nid;
	$o->first_name    = $p->first_name;
	$o->last_name     = $p->last_name;
	$o->mobile        = $p->mobile;
	$o->unit          = $p->unit;
	$o->region        = $p->region;
	$o->shenas_no     = (string) ( $meta['shenas_no']     ?? '' );
	$o->shenas_serial = (string) ( $meta['shenas_serial'] ?? '' );
	$o->address       = (string) ( $meta['address']       ?? '' );
	$o->postcode      = (string) ( $meta['postcode']      ?? '' );
	$o->agency_name   = '';
	$o->agency_code   = '';
	$o->car_model     = '';
	$o->car_color     = '';
	$o->tel_code      = '';
	$o->tel_no        = '';
	$o->bank_name     = '';
	$o->sheba         = '';
	$o->note          = '';
	$o->amount        = 0;
	$o->step          = 1;
	$o->status        = 'draft';
	$o->submitted_at  = null;
	$o->updated_at    = null;
	$o->created_at    = $p->created_at;
	$o->pz_virtual    = true;       // نشانهٔ «این پرونده واقعی نیست»

	return $o;
}

/** این شیء پروندهٔ واقعی خودرو است یا مجازی؟ */
function pz_people_is_virtual( $reg ) {
	return ! $reg || ! empty( $reg->pz_virtual ) || (int) ( $reg->id ?? 0 ) === 0;
}


/* ═══════════════════════════════════════════════════
 *  ۷) آماده‌سازی خودکار
 * ═══════════════════════════════════════════════════ */

add_action( 'init', 'pz_people_ready', 5 );


/* ═══════════════════════════════════════════════════
 *  ۸) کلید ورود به پنل
 * ═══════════════════════════════════════════════════ */

/**
 * ردیفی که اجازهٔ ورود به /panel/ را می‌دهد.
 *
 * ۱ اول فهرست تازهٔ کارکنان سازمان
 * ۲ 🛡 اگر آن جدول هنوز خالی/ناموجود بود، مثل قبل از فهرست خودرو
 *   (تا در هیچ لحظه‌ای از ارتقا، کسی پشت در نماند)
 */
function pz_login_person( $nid ) {

	$p = pz_people_get( $nid );
	if ( $p ) return $p;

	$c = pz_people_counts();
	if ( (int) $c['all'] === 0 && function_exists( 'pz_car_person' ) ) {
		return pz_car_person( $nid );
	}

	return null;
}

/** اگر موبایل در فهرست نبود، همان شماره‌ای که وارد کرده ثبت شود */
function pz_login_touch_mobile( $row, $mobile ) {

	global $wpdb;

	if ( ! $row || ! $mobile ) return;

	$tb = pz_people_table( 'people' );
	$in = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tb} WHERE nid = %s", $row->nid ) );

	if ( $in ) {
		$wpdb->update( $tb, [ 'mobile' => $mobile ], [ 'id' => (int) $in ], [ '%s' ], [ '%d' ] );
		return;
	}

	/* حالت پشتیبان: ردیف از فهرست خودرو آمده بود */
	if ( function_exists( 'pz_car_table' ) ) {
		$wpdb->update( pz_car_table( 'person' ), [ 'mobile' => $mobile ],
			[ 'id' => (int) $row->id ], [ '%s' ], [ '%d' ] );
	}
}


/* ═══════════════════════════════════════════════════
 *  ۹) مرتب‌سازی · استان‌ها · سطل بازیافت — نسخه ۵.۶.۰
 * ═══════════════════════════════════════════════════ */

/** مرتب‌سازی‌های مجاز (فهرست سفید — جلوی تزریق SQL) */
function pz_people_sorts() {
	return [
		'name'    => [ 'نام خانوادگی (الف تا ی)', "CASE WHEN TRIM(CONCAT(COALESCE(first_name,''),' ',COALESCE(last_name,''))) = '' THEN 1 ELSE 0 END ASC, last_name ASC, first_name ASC" ],
		'namez'   => [ 'نام خانوادگی (ی تا الف)', "CASE WHEN TRIM(CONCAT(COALESCE(first_name,''),' ',COALESCE(last_name,''))) = '' THEN 1 ELSE 0 END ASC, last_name DESC, first_name DESC" ],
		'new'     => [ 'تازه‌ترین افزوده‌شده',     'created_at DESC, id DESC' ],
		'old'     => [ 'قدیمی‌ترین',               'created_at ASC, id ASC' ],
		'nid'     => [ 'کد ملی (صعودی)',           'nid ASC' ],
		'nidz'    => [ 'کد ملی (نزولی)',           'nid DESC' ],
		'mobile'  => [ 'موبایل (صعودی)',           'mobile ASC, last_name ASC' ],
		'mobilez' => [ 'موبایل (نزولی)',           'mobile DESC, last_name ASC' ],
		'emp'     => [ 'کد پرسنلی (صعودی)',        'emp_code ASC, last_name ASC' ],
		'empz'    => [ 'کد پرسنلی (نزولی)',        'emp_code DESC, last_name ASC' ],
		'unit'    => [ 'محل خدمت (الف تا ی)',      'unit ASC, last_name ASC' ],
		'unitz'   => [ 'محل خدمت (ی تا الف)',      'unit DESC, last_name ASC' ],
		'reg'     => [ 'استان / منطقه (الف تا ی)', 'region ASC, last_name ASC' ],
		'regz'    => [ 'استان / منطقه (ی تا الف)', 'region DESC, last_name ASC' ],
		'active'  => [ 'فعال‌ها در ابتدا',         'active DESC, last_name ASC' ],
		'inactive'=> [ 'غیرفعال‌ها در ابتدا',      'active ASC, last_name ASC' ],
	];
}

/** استان‌های موجود در فهرست — برای کشویی فیلتر */
function pz_people_regions() {

	global $wpdb;
	pz_people_ready();

	if ( ! pz_people_table_exists( 'people' ) ) return [];

	$tb = pz_people_table( 'people' );

	return (array) $wpdb->get_results(                       // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT region, COUNT(*) AS n FROM {$tb}
		  WHERE region <> '' GROUP BY region ORDER BY region ASC", ARRAY_A );
}

/**
 * حذف نرم — ردیف به سطل بازیافت می‌رود (درس ۹۱: حذف باید برگشت‌پذیر باشد)
 */
function pz_people_trash( $id, $by = '' ) {

	global $wpdb;
	pz_people_ready();

	$id  = (int) $id;
	$tb  = pz_people_table( 'people' );
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tb} WHERE id = %d", $id ), ARRAY_A );

	if ( ! $row ) return false;

	$wpdb->insert( pz_people_table( 'trash' ), [
		'nid'        => $row['nid'],
		'full_name'  => trim( $row['first_name'] . ' ' . $row['last_name'] ),
		'row_json'   => wp_json_encode( $row ),
		'deleted_by' => sanitize_text_field( $by ),
		'deleted_at' => current_time( 'mysql' ),
	], [ '%s', '%s', '%s', '%s', '%s' ] );

	$wpdb->delete( $tb, [ 'id' => $id ], [ '%d' ] );

	return true;
}

/** ردیف‌های سطل بازیافت */
function pz_people_trash_rows( $limit = 200 ) {
	global $wpdb;
	pz_people_ready();
	if ( ! pz_people_table_exists( 'trash' ) ) return [];
	$tt = pz_people_table( 'trash' );
	return (array) $wpdb->get_results( $wpdb->prepare(
		"SELECT * FROM {$tt} ORDER BY deleted_at DESC LIMIT %d", (int) $limit ) );
}

/** شمار سطل بازیافت */
function pz_people_trash_count() {
	global $wpdb;
	pz_people_ready();
	if ( ! pz_people_table_exists( 'trash' ) ) return 0;
	$tt = pz_people_table( 'trash' );
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tt}" ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/** روزهای باقی‌ماندهٔ یک ردیف تا پاک‌سازی خودکار */
function pz_people_trash_days_left( $deleted_at ) {
	$t = strtotime( (string) $deleted_at );
	if ( ! $t ) return PZ_PEOPLE_TRASH_DAYS;
	$gone = (int) floor( ( current_time( 'timestamp' ) - $t ) / DAY_IN_SECONDS );
	return max( 0, PZ_PEOPLE_TRASH_DAYS - $gone );
}

/**
 * برگرداندن از سطل بازیافت
 *
 * 🔴 درس ۹۱: شناسهٔ قدیمی دوباره درج نمی‌شود — ردیف تازه می‌سازیم.
 */
function pz_people_restore( $id ) {

	global $wpdb;
	pz_people_ready();

	$tt  = pz_people_table( 'trash' );
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tt} WHERE id = %d", (int) $id ) );

	if ( ! $row ) return [ 'ok' => false, 'msg' => 'ردیف پیدا نشد.' ];

	$d = json_decode( (string) $row->row_json, true );
	if ( ! is_array( $d ) ) return [ 'ok' => false, 'msg' => 'دادهٔ این ردیف خوانده نشد.' ];

	unset( $d['id'] );

	$tb = pz_people_table( 'people' );
	if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tb} WHERE nid = %s", $d['nid'] ) ) ) {
		return [ 'ok' => false, 'msg' => 'این کد ملی دوباره در فهرست هست؛ نیازی به برگرداندن نیست.' ];
	}

	$wpdb->insert( $tb, $d );
	$wpdb->delete( $tt, [ 'id' => (int) $id ], [ '%d' ] );

	return [ 'ok' => true, 'msg' => 'به فهرست کارکنان برگردانده شد.' ];
}

/** پاک‌سازی خودکار ردیف‌های کهنه‌تر از ۳۰ روز */
function pz_people_trash_purge() {
	global $wpdb;
	if ( ! pz_people_table_exists( 'trash' ) ) return 0;
	$tt = pz_people_table( 'trash' );
	return (int) $wpdb->query( $wpdb->prepare(
		"DELETE FROM {$tt} WHERE deleted_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
		PZ_PEOPLE_TRASH_DAYS ) );
}


/* ═══════════════════════════════════════════════════
 *  ۱۰) 📥 درون‌ریزی دسته‌جمعی کارکنان از اکسل / CSV — نسخه ۶.۱۶.۲
 * ═══════════════════════════════════════════════════ */

/**
 * درون‌ریزی آرایه‌ای از ردیف‌های کارمند به جدول wp_pz_people
 * و در صورت انتخاب، اعطای همزمان دسترسی به کارت‌های خواسته‌شده.
 *
 * @param array $rows      ردیف‌های خروجی pz_acc_parse_file_rows()
 * @param bool  $replace   آیا ابتدا جدول پاک شود؟
 * @param array $also_svcs کلید کارت‌هایی که همزمان دسترسی بگیرند (مثلاً ['oly'])
 * @return array گزارش کامل درون‌ریزی
 */
function pz_people_import_rows( $rows, $replace = false, $also_svcs = [] ) {

	global $wpdb;
	pz_people_ready();

	$tb  = pz_people_table( 'people' );
	$rep = [
		'total'     => 0,
		'added'     => 0,
		'updated'   => 0,
		'dup'       => 0,
		'file_dup'  => 0,
		'invalid'   => 0,
		'cleared'   => 0,
		'dup_list'  => [],
		'warn_nid'  => [],
		'svc_added' => [],
	];

	if ( $replace && pz_people_table_exists( 'people' ) ) {
		$rep['cleared'] = (int) $wpdb->query( "DELETE FROM {$tb}" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	$svcs = [];
	if ( is_array( $also_svcs ) && function_exists( 'pz_acc_service' ) ) {
		foreach ( $also_svcs as $sk ) {
			$sk = sanitize_key( (string) $sk );
			if ( $sk && pz_acc_service( $sk ) ) {
				$svcs[] = $sk;
				$rep['svc_added'][ $sk ] = 0;
			}
		}
	}

	$seen = [];

	foreach ( (array) $rows as $d ) {

		if ( ! is_array( $d ) ) {
			$d = [ 'nid' => (string) $d ];
		}

		$nid = function_exists( 'pz_acc_clean_nid' )
			? pz_acc_clean_nid( $d['nid'] ?? '' )
			: preg_replace( '/\D/', '', (string) ( $d['nid'] ?? '' ) );

		$rep['total']++;

		if ( strlen( $nid ) !== 10 ) {
			$rep['invalid']++;
			continue;
		}

		$fn = sanitize_text_field( $d['first_name'] ?? '' );
		$ln = sanitize_text_field( $d['last_name']  ?? '' );
		$nm = trim( $fn . ' ' . $ln );

		if ( isset( $seen[ $nid ] ) ) {
			$rep['file_dup']++;
			$rep['dup']++;
			if ( count( $rep['dup_list'] ) < 50 ) {
				$rep['dup_list'][] = $nid . ( $nm !== '' ? ' (' . $nm . ')' : '' );
			}
			continue;
		}
		$seen[ $nid ] = 1;

		if ( function_exists( 'pz_car_check_nid' ) && ! pz_car_check_nid( $nid ) ) {
			if ( count( $rep['warn_nid'] ) < 50 ) {
				$rep['warn_nid'][] = $nid . ( $nm !== '' ? ' (' . $nm . ')' : '' );
			}
		}

		$mob = function_exists( 'pz_acc_clean_mob' )
			? pz_acc_clean_mob( $d['mobile'] ?? '' )
			: preg_replace( '/\D/', '', (string) ( $d['mobile'] ?? '' ) );
		$emp = sanitize_text_field( $d['emp_code'] ?? '' );
		$unt = sanitize_text_field( $d['unit']     ?? '' );
		$reg = sanitize_text_field( $d['region']   ?? '' );

		$ex = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tb} WHERE nid = %s", $nid ) );

		if ( $ex ) {
			$rep['dup']++;
			$upd = [];
			if ( (string) $ex->first_name === '' && $fn !== '' )  $upd['first_name'] = $fn;
			if ( (string) $ex->last_name  === '' && $ln !== '' )  $upd['last_name']  = $ln;
			if ( (string) $ex->mobile     === '' && $mob !== '' ) $upd['mobile']     = $mob;
			if ( (string) $ex->emp_code   === '' && $emp !== '' ) $upd['emp_code']   = $emp;
			if ( (string) $ex->unit       === '' && $unt !== '' ) $upd['unit']       = $unt;
			if ( (string) $ex->region     === '' && $reg !== '' ) $upd['region']     = $reg;
			if ( (int) $ex->active === 0 )                        $upd['active']     = 1;
			if ( $upd ) {
				$wpdb->update( $tb, $upd, [ 'id' => (int) $ex->id ] );
				$rep['updated']++;
			}
		} else {
			$wpdb->insert( $tb, [
				'nid'        => $nid,
				'first_name' => $fn,
				'last_name'  => $ln,
				'mobile'     => $mob,
				'emp_code'   => $emp,
				'unit'       => $unt,
				'region'     => $reg,
				'active'     => 1,
				'note'       => 'درون‌ریزی دسته‌جمعی',
				'created_at' => current_time( 'mysql' ),
			], [ '%s','%s','%s','%s','%s','%s','%s','%d','%s','%s' ] );
			$rep['added']++;
		}

		if ( $svcs && function_exists( 'pz_acc_add' ) ) {
			foreach ( $svcs as $sk ) {
				$sr = pz_acc_add( $sk, $nid );
				if ( ! empty( $sr['ok'] ) ) {
					$rep['svc_added'][ $sk ]++;
				}
			}
		}
	}

	return $rep;
}

/**
 * درون‌ریزی فایل اکسل / CSV مستقیم به فهرست کارکنان سازمان
 *
 * @param array $file      $_FILES['pz_file']
 * @param bool  $replace   آیا ابتدا جدول پاک شود؟
 * @param array $also_svcs کلید کارت‌هایی که همزمان دسترسی بگیرند
 * @return array [ ok => bool, msg => string, report => array|null ]
 */
function pz_people_import_file( $file, $replace = false, $also_svcs = [] ) {

	if ( ! function_exists( 'pz_acc_parse_file_rows' ) ) {
		return [ 'ok' => false, 'msg' => 'ماژول خواندن فایل در دسترس نیست.', 'report' => null ];
	}

	$parsed = pz_acc_parse_file_rows( $file );
	if ( ! $parsed['ok'] ) {
		return [ 'ok' => false, 'msg' => $parsed['msg'], 'report' => null ];
	}

	if ( empty( $parsed['rows'] ) ) {
		return [
			'ok'     => false,
			'msg'    => 'هیچ ردیف معتبری در فایل پیدا نشد. ستون «کد ملی» را بررسی کنید.',
			'report' => null,
		];
	}

	$rep = pz_people_import_rows( $parsed['rows'], $replace, $also_svcs );
	if ( $rep['added'] === 0 && $rep['dup'] === 0 ) {
		return [
			'ok'     => false,
			'msg'    => 'هیچ کد ملی ۱۰ رقمی در فایل پیدا نشد. ستونی به نام «کد ملی» بگذارید.',
			'report' => null,
		];
	}

	return [ 'ok' => true, 'msg' => 'درون‌ریزی کارکنان انجام شد.', 'report' => $rep ];
}
