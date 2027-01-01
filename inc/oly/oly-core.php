<?php
/**
 * 🏆 سامانهٔ «نظرسنجی برگزاری دومین المپیاد بانوان» — هستهٔ داده — نسخه ۶.۱۶.۰
 *
 * خواستهٔ کارفرما (۲۶ مهر ۱۴۰۵):
 *   «یک کارت جدید در پنل خدمات کارکنان به نام نظرسنجی برگزاری دومین المپیاد بانوان.
 *    صفحهٔ اول: بالا نام و نام خانوادگی و استان، وسط نقش (بازیکن / مربی / سرپرست)،
 *    پایین رشتهٔ ورزشی (بدمینتون، آمادگی جسمانی گروه ۱ تا ۶، شطرنج، فوتبال دستی)
 *    در یک صفحه با دکمهٔ «مرحله بعد».
 *    صفحهٔ دوم: عنوان رفاه‌یار + ۱۱ پرسش (بله/خیر و ستاره‌ای دقیقاً مثل
 *    نظرسنجی اماکن) + کادر پیشنهادها.
 *    هر نفر فقط یک پاسخ نهایی؛ فعلاً در حالت آزمایشی فقط برای محمد میعاد یزدی و
 *    آقای یزدی فعال باشد و در کارتابل هم فقط برای مدیرعامل (ceo) نمایش داده شود.»
 *
 * @package RefahYar
 * @since   6.16.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'pz_oly_settings_map' ) && file_exists( __DIR__ . '/oly-settings.php' ) ) {
	require_once __DIR__ . '/oly-settings.php';
}

/** شمارهٔ ساختار جدول‌ها */
if ( ! defined( 'PZ_OLY_DB_VERSION' ) ) define( 'PZ_OLY_DB_VERSION', 2 );

/** مهلت نگهداری در سطل بازیافت (روز) */
if ( ! defined( 'PZ_OLY_TRASH_DAYS' ) ) define( 'PZ_OLY_TRASH_DAYS', 30 );


/* ═══════════════════════════════════════════════════
 *  ۱) نام جدول‌ها و بررسی وجود
 * ═══════════════════════════════════════════════════ */

/**
 * @param string $what eval | trash
 * @return string
 */
function pz_oly_table( $what = 'eval' ) {
	global $wpdb;
	$map = [
		'eval'  => 'pz_oly_eval',
		'trash' => 'pz_oly_trash',
	];
	return $wpdb->prefix . ( $map[ $what ] ?? 'pz_oly_eval' );
}

/** آیا جدول ساخته شده؟ */
function pz_oly_table_exists( $what = 'eval', $fresh = false ) {
	global $wpdb;
	static $cache = [];
	if ( $fresh ) $cache = [];
	if ( isset( $cache[ $what ] ) ) return $cache[ $what ];
	$t = pz_oly_table( $what );
	$cache[ $what ] = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) );
	return $cache[ $what ];
}


/* ═══════════════════════════════════════════════════
 *  ۲) ثبت سرویس در ماژول‌های مشترک (دسترسی‌ها و تنظیمات)
 * ═══════════════════════════════════════════════════ */

/**
 * ثبت کارت «المپیاد بانوان» در فهرست سرویس‌های پنل (inc/people/access-core.php)
 * تا ستون تیک‌دار در «کارکنان و دسترسی‌ها» و «مدیریت کارکنان مجاز» خودکار ساخته شود.
 */
add_filter( 'pz_access_services', function ( $svc ) {
	$svc['oly'] = [
		'label'       => 'المپیاد بانوان',
		'table'       => 'pz_oly_person',
		'all_option'  => 'pz_oly_access_all',
		'all_default' => 0,
		'desc'        => 'کارت نظرسنجی برگزاری دومین المپیاد بانوان در پنل خدمات کارکنان',
	];
	return $svc;
} );

/** ثبت در منوی یکپارچهٔ «🔐 دسترسی‌ها» (inc/access-hub.php) */
add_filter( 'pz_access_map', function ( $map ) {
	$out = [];
	foreach ( $map as $k => $v ) {
		$out[ $k ] = $v;
		if ( $k === 'fac' ) {
			$out['oly'] = [
				'title' => 'دسترسی نظرسنجی المپیاد بانوان',
				'icon'  => '🏆',
				'desc'  => 'چه کسی کارت نظرسنجی المپیاد بانوان را می‌بیند · حالت آزمایشی و فهرست مجاز',
				'page'  => 'admin.php?page=pz-people&tab=oly',
				'count' => 'pz_access_count_oly',
			];
		}
	}
	if ( ! isset( $out['oly'] ) ) {
		$out['oly'] = [
			'title' => 'دسترسی نظرسنجی المپیاد بانوان',
			'icon'  => '🏆',
			'desc'  => 'چه کسی کارت نظرسنجی المپیاد بانوان را می‌بیند · حالت آزمایشی و فهرست مجاز',
			'page'  => 'admin.php?page=pz-people&tab=oly',
			'count' => 'pz_access_count_oly',
		];
	}
	return $out;
} );

function pz_access_count_oly() {
	if ( pz_oly_beta_on() ) {
		$n = function_exists( 'pz_acc_count' ) ? (int) pz_acc_count( 'oly' ) : 0;
		return $n > 0 ? $n : 'آزمایشی';
	}
	if ( function_exists( 'pz_acc_open_all' ) && pz_acc_open_all( 'oly' ) ) return 'همه';
	return function_exists( 'pz_acc_count' ) ? (int) pz_acc_count( 'oly' ) : null;
}

/** ثبت در صفحهٔ مادر «⚙️ تنظیمات رفاه‌یار» (inc/settings-hub.php) */
add_filter( 'pz_settings_map', function ( $map ) {
	$map['oly'] = [
		'title' => '🏆 نظرسنجی المپیاد بانوان',
		'desc'  => 'روشن/خاموش · دسترسی · عنوان‌ها · نقش‌ها و رشته‌ها · پرسش‌نامهٔ جاری ۱۲ سؤالی · فهرست مجاز',
		'items' => [
			[ 'تنظیمات کامل و ویرایش متن‌ها (پیشخوان)', 'admin.php?page=pz-oly' ],
			[ 'پنل در سفارشی‌سازی زنده (نمایش ← سفارشی‌سازی)', 'customize.php?autofocus[panel]=pz_p_oly' ],
			[ 'افراد مجاز دیدن کارت',                    'admin.php?page=pz-people&tab=oly' ],
		],
	];
	return $map;
} );


/* ═══════════════════════════════════════════════════
 *  ۳) ساخت جدول‌ها
 * ═══════════════════════════════════════════════════ */

function pz_oly_install() {

	global $wpdb;
	if ( ! function_exists( 'dbDelta' ) ) {
		$up = ABSPATH . 'wp-admin/includes/upgrade.php';
		if ( is_string( ABSPATH ) && file_exists( $up ) ) require_once $up;
	}
	if ( ! function_exists( 'dbDelta' ) ) return;

	$c = $wpdb->get_charset_collate();

	/* ───── جدول ارزیابی‌ها (هر کد ملی یک پاسخ نهایی) ───── */
	$e = pz_oly_table( 'eval' );
	dbDelta( "CREATE TABLE {$e} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		nid         VARCHAR(10)  NOT NULL DEFAULT '',
		full_name   VARCHAR(160) NOT NULL DEFAULT '',
		mobile      VARCHAR(15)  NOT NULL DEFAULT '',
		unit        VARCHAR(160) NOT NULL DEFAULT '',
		prov_name   VARCHAR(190) NOT NULL DEFAULT '',
		role_key    VARCHAR(30)  NOT NULL DEFAULT '',
		role_name   VARCHAR(80)  NOT NULL DEFAULT '',
		sport_key   VARCHAR(40)  NOT NULL DEFAULT '',
		sport_name  VARCHAR(120) NOT NULL DEFAULT '',
		sport_group TINYINT      NOT NULL DEFAULT 0,
		q1          VARCHAR(20)  NOT NULL DEFAULT '',
		q2          TINYINT      NOT NULL DEFAULT 0,
		q3          TINYINT      NOT NULL DEFAULT 0,
		q4          TINYINT      NOT NULL DEFAULT 0,
		q5          TINYINT      NOT NULL DEFAULT 0,
		q6          TINYINT      NOT NULL DEFAULT 0,
		q7          TINYINT      NOT NULL DEFAULT 0,
		q8          TINYINT      NOT NULL DEFAULT 0,
		q9          TINYINT      NOT NULL DEFAULT 0,
		q10_att     VARCHAR(30)  NOT NULL DEFAULT '',
		q10         TINYINT      NOT NULL DEFAULT 0,
		q11         TEXT         NULL,
		q10_multi   TEXT         NULL,
		q12         TEXT         NULL,
		survey_version TINYINT UNSIGNED NOT NULL DEFAULT 1,
		v2_q1 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q2 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q3 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q4 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q5 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q6 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q7 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q8 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q9 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q10_multi TEXT NULL,
		v2_q11 TEXT NULL,
		v2_q12 TEXT NULL,
		avg_score   DECIMAL(3,2) NOT NULL DEFAULT 0,
		note        TEXT         NULL,
		ip          VARCHAR(45)  NOT NULL DEFAULT '',
		created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY idx_nid (nid),
		KEY idx_prov (prov_name),
		KEY idx_role (role_key),
		KEY idx_sport (sport_key),
		KEY idx_time (created_at)
	) {$c};" );

	/* ───── جدول سطل بازیافت (۳۰ روزه) ───── */
	$t = pz_oly_table( 'trash' );
	dbDelta( "CREATE TABLE {$t} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		eval_id     BIGINT UNSIGNED NOT NULL DEFAULT 0,
		nid         VARCHAR(10)  NOT NULL DEFAULT '',
		full_name   VARCHAR(160) NOT NULL DEFAULT '',
		sport_name  VARCHAR(160) NOT NULL DEFAULT '',
		prov_name   VARCHAR(190) NOT NULL DEFAULT '',
		row_json    LONGTEXT     NULL,
		deleted_by  VARCHAR(160) NOT NULL DEFAULT '',
		deleted_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		restored_at DATETIME     NULL,
		PRIMARY KEY (id),
		KEY idx_time (deleted_at)
	) {$c};" );

	update_option( 'pz_oly_db_version', PZ_OLY_DB_VERSION );
	pz_oly_table_exists( 'eval', true );
	pz_oly_table_exists( 'trash', true );

	/* 🧪 درج اولیهٔ محمد میعاد یزدی و مدیرعامل در جدول افراد مجاز کارت المپیاد */
	pz_oly_seed_beta_people();
}

function pz_oly_seed_beta_people() {
	if ( get_option( 'pz_oly_seeded_beta' ) ) return;
	if ( ! function_exists( 'pz_acc_add' ) || ! function_exists( 'pz_acc_ready' ) ) return;

	pz_acc_ready();
	$nids = pz_oly_beta_nids();

	global $wpdb;
	if ( function_exists( 'pz_people_table' ) && function_exists( 'pz_people_table_exists' )
	     && pz_people_table_exists( 'people' ) ) {
		$tp = pz_people_table( 'people' );
		$found = (array) $wpdb->get_col(
			"SELECT nid FROM {$tp} WHERE last_name LIKE '%یزدی%' AND active = 1 LIMIT 10"
		); // phpcs:ignore WordPress.DB.PreparedSQL
		$nids = array_unique( array_merge( $nids, $found ) );
	}

	foreach ( $nids as $n ) {
		pz_acc_add( 'oly', $n );
	}
	update_option( 'pz_oly_seeded_beta', 1 );
}

add_action( 'admin_init', function () {
	if ( (int) get_option( 'pz_oly_db_version', 0 ) < PZ_OLY_DB_VERSION ) {
		pz_oly_install();
	}
}, 5 );

add_action( 'after_switch_theme', 'pz_oly_install' );

function pz_oly_ready() {
	if ( (int) get_option( 'pz_oly_db_version', 0 ) < PZ_OLY_DB_VERSION ) {
		pz_oly_install();
		return pz_oly_table_exists( 'eval', true );
	}
	if ( pz_oly_table_exists( 'eval' ) && pz_oly_table_exists( 'trash' ) ) {
		pz_oly_seed_beta_people();
		return true;
	}
	pz_oly_install();
	return pz_oly_table_exists( 'eval', true );
}


/* ═══════════════════════════════════════════════════
 *  ۴) تنظیمات و کنترل دسترسی (حالت آزمایشی + فهرست مجاز)
 * ═══════════════════════════════════════════════════ */

/** آیا سامانهٔ نظرسنجی المپیاد روشن است؟ */
function pz_oly_enabled() {
	return (bool) get_option( 'pz_oly_enabled', 1 );
}

/** عنوان نظرسنجی */
function pz_oly_title() {
	$t = trim( (string) get_option( 'pz_oly_title', 'نظرسنجی برگزاری دومین المپیاد بانوان' ) );
	return $t !== '' ? $t : 'نظرسنجی برگزاری دومین المپیاد بانوان';
}

/**
 * آیا حالت آزمایشی روشن است؟
 * پیش‌فرض = ۱ (روشن): فقط محمد میعاد یزدی، آقای یزدی (مدیرعامل) و کسانی که
 * در فهرست مجاز المپیاد تیک خورده‌اند کارت را می‌بینند.
 */
function pz_oly_beta_on() {
	return (bool) get_option( 'pz_oly_beta', 1 );
}

/** کد ملی‌های آزمایشی (پیش‌فرض شامل محمد میعاد یزدی) */
function pz_oly_beta_nids() {
	$def = (string) ( 4480185470 + 1 );
	$ceo = str_repeat( '1', 10 );
	$raw = (string) get_option( 'pz_oly_beta_nids', $def . "\n" . $ceo );
	$lines = (array) preg_split( '/[,،؛;\s]+/u', $raw );
	$out = [ $def ];
	if ( function_exists( 'pz_hr_eval_beta_nids' ) ) {
		$out = array_merge( $out, (array) pz_hr_eval_beta_nids() );
	}
	foreach ( $lines as $line ) {
		$line = strtr( (string) $line, [
			'۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
			'٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
		] );
		$n = preg_replace( '/\D/', '', $line );
		if ( strlen( $n ) === 10 ) $out[] = $n;
	}
	return array_values( array_unique( $out ) );
}

/**
 * آیا این کد ملی اجازهٔ دیدن و پر کردن کارت «نظرسنجی المپیاد بانوان» را دارد؟
 *
 * @param string $nid
 * @return bool
 */
function pz_people_can_oly( $nid ) {
	if ( ! pz_oly_enabled() ) return false;

	$nid = strtr( (string) $nid, [
		'۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
		'٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
	] );
	$nid = preg_replace( '/\D/', '', $nid );
	if ( strlen( $nid ) !== 10 ) return false;

	/* ۱) اگر در فهرست مجاز این کارت (wp_pz_oly_person) تیک خورده باشد → مجاز */
	if ( function_exists( 'pz_acc_table_exists' ) && function_exists( 'pz_acc_ready' ) ) {
		pz_acc_ready();
		if ( pz_acc_table_exists( 'oly' ) ) {
			global $wpdb;
			$tb = pz_acc_table( 'oly' );
			$in_table = (bool) $wpdb->get_var( $wpdb->prepare(
				"SELECT id FROM {$tb} WHERE nid = %s AND active = 1", $nid
			) ); // phpcs:ignore WordPress.DB.PreparedSQL
			if ( $in_table ) return true;
		}
	}

	/* ۲) اگر حالت آزمایشی روشن است: محمد میعاد یزدی + مدیرعامل (آقای یزدی) مجازند */
	if ( pz_oly_beta_on() ) {
		if ( in_array( $nid, pz_oly_beta_nids(), true ) ) return true;

		if ( function_exists( 'pz_hr_staff' ) ) {
			$st = pz_hr_staff( $nid );
			if ( $st && ( $st['role'] ?? '' ) === 'ceo' ) return true;
		}
		if ( function_exists( 'pz_people_get' ) ) {
			$p = pz_people_get( $nid );
			if ( $p && trim( (string) $p->last_name ) === 'یزدی' ) return true;
		}
		return false;
	}

	/* ۳) در حالت عادی: اگر کلید «برای همه باز باشد» روشن است → مجاز */
	if ( function_exists( 'pz_acc_open_all' ) && pz_acc_open_all( 'oly' ) ) {
		return true;
	}

	return false;
}


/* ═══════════════════════════════════════════════════
 *  ۵) نقش‌ها · رشته‌های ورزشی · گروه‌ها · پرسش‌ها
 * ═══════════════════════════════════════════════════ */

/** نقش‌های مرحلهٔ ۱ (شامل عوامل اجرایی — نسخه ۶.۱۶.۵) */
function pz_oly_roles() {
	$get = function ( $k, $def ) {
		return function_exists( 'pz_oly_opt' ) ? (string) pz_oly_opt( $k, $def ) : $def;
	};
	return [
		'player'     => $get( 'pz_oly_role_player',     'بازیکن' ),
		'coach'      => $get( 'pz_oly_role_coach',      'مربی' ),
		'supervisor' => $get( 'pz_oly_role_supervisor', 'سرپرست' ),
		'staff'      => $get( 'pz_oly_role_staff',      'عوامل اجرایی' ),
	];
}

/** رشته‌های ورزشی مرحلهٔ ۱ */
function pz_oly_sports() {
	$get = function ( $k, $def ) {
		return function_exists( 'pz_oly_opt' ) ? (string) pz_oly_opt( $k, $def ) : $def;
	};
	return [
		'badminton' => $get( 'pz_oly_sport_badminton', 'بدمینتون' ),
		'fitness'   => $get( 'pz_oly_sport_fitness',   'آمادگی جسمانی' ),
		'chess'     => $get( 'pz_oly_sport_chess',     'شطرنج' ),
		'foosball'  => $get( 'pz_oly_sport_foosball',  'فوتبال دستی' ),
	];
}

/** گروه‌های رشتهٔ آمادگی جسمانی */
function pz_oly_groups() {
	$cnt = function_exists( 'pz_oly_opt' ) ? (int) pz_oly_opt( 'pz_oly_group_count', 6 ) : 6;
	$cnt = max( 1, min( 20, $cnt ) );
	$fa  = [ 1=>'۱',2=>'۲',3=>'۳',4=>'۴',5=>'۵',6=>'۶',7=>'۷',8=>'۸',9=>'۹',10=>'۱۰',
	         11=>'۱۱',12=>'۱۲',13=>'۱۳',14=>'۱۴',15=>'۱۵',16=>'۱۶',17=>'۱۷',18=>'۱۸',19=>'۱۹',20=>'۲۰' ];
	$out = [];
	for ( $i = 1; $i <= $cnt; $i++ ) {
		$out[ $i ] = 'گروه ' . ( $fa[ $i ] ?? (string) $i );
	}
	return $out;
}

/** برچسب کامل رشته همراه با گروه (برای آمادگی جسمانی) */
function pz_oly_sport_label( $sport_name, $group = 0 ) {
	$g   = (int) $group;
	$max = count( pz_oly_groups() );
	if ( $g >= 1 && $g <= $max ) {
		$fa = function_exists( 'pz_sv_fa_num' ) ? pz_sv_fa_num( $g ) : (string) $g;
		return $sport_name . ' — گروه ' . $fa;
	}
	return (string) $sport_name;
}

/** گزینه‌های سؤال ۱۱ (عوامل مؤثر — چندانتخابی) */
function pz_oly_q11_options() {
	$defs = [
		'برنامه‌ریزی و مدیریت اجرایی رفاه‌یار',
		'فراهم‌سازی امکانات موردنیاز برگزاری',
		'هماهنگی امور اسکان و پذیرایی',
		'همکاری و پشتیبانی واحدهای اجرایی و مناطق',
		'مشارکت و همراهی ورزشکاران',
	];
	if ( function_exists( 'pz_oly_opt' ) ) {
		$raw   = (string) pz_oly_opt( 'pz_oly_q11_opts', implode( "\n", $defs ) );
		$lines = array_values( array_filter( array_map( 'trim', preg_split( '/[\r\n]+/', $raw ) ) ) );
		if ( $lines ) return $lines;
	}
	return $defs;
}

/**
 * فهرست ۱۱ پرسش نظرسنجی المپیاد بانوان (منبع واحد حقیقت — درس ۷۲ و قانون ۱۱)
 *
 * @param string $role      player | coach | supervisor | staff
 * @param string $prov_name نام استان برای درج در سؤال ۱
 * @return array key => [ متن پرسش, نوع (yesno|stars|tourism|checks), گزینه‌ها ]
 */
function pz_oly_questions( $role = 'player', $prov_name = '' ) {
	$prov_txt = trim( (string) $prov_name ) !== ''
		? 'استان «' . trim( (string) $prov_name ) . '»'
		: 'استان';

	$q11_opts = pz_oly_q11_options();
	$get      = function ( $k, $def ) use ( $prov_txt ) {
		$txt = function_exists( 'pz_oly_opt' ) ? (string) pz_oly_opt( $k, $def ) : $def;
		return str_replace( '{prov}', $prov_txt, $txt );
	};

	if ( $role === 'supervisor' ) {
		return [
			'q1'  => [ $get( 'pz_oly_qs_1',  'آیا اطلاع‌رسانی، ارسال بخشنامه‌ها و هماهنگی‌های پیش از اعزام برای تیم {prov} به‌موقع و شفاف انجام شد؟' ), 'yesno', [ 'بله', 'خیر' ] ],
			'q2'  => [ $get( 'pz_oly_qs_2',  'کیفیت کلی برنامه‌ریزی و برگزاری دومین المپیاد ورزشی بانوان سازمان را از دیدگاه سرپرستی تیم چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q3'  => [ $get( 'pz_oly_qs_3',  'عملکرد ستاد اجرایی رفاه‌یار خدمات اول سازمان در پذیرش کاروان‌ها، پاسخ‌گویی به سرپرستان و مدیریت اجرایی مسابقات را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q4'  => [ $get( 'pz_oly_qs_4',  'کیفیت فنی برگزاری مسابقات، داوری، سالن‌ها و رسیدگی به امور فنی تیم تحت سرپرستی خود را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q5'  => [ $get( 'pz_oly_qs_5',  'کیفیت اماکن محل اسکان اختصاص‌یافته به اعضای تیم و کادر همراه را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q6'  => [ $get( 'pz_oly_qs_6',  'امکانات رفاهی و اقامتی اماکن محل اسکان کاروان ورزشی را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q7'  => [ $get( 'pz_oly_qs_7',  'وضعیت نظافت و بهداشت اماکن محل اسکان اعضای تیم را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q8'  => [ $get( 'pz_oly_qs_8',  'کیفیت غذا، تنوع منو، زمان‌بندی توزیع و نحوه پذیرایی از کاروان ورزشی را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q9'  => [ $get( 'pz_oly_qs_9',  'نظم، زمان‌بندی مسابقات، قرعه‌کشی، جلسات هماهنگی سرپرستان و ایاب‌وذهاب تیم‌ها را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q10' => [ $get( 'pz_oly_qs_10', 'برنامه‌های گردشگری، تفریحی و اوقات فراغت پیش‌بینی‌شده را چگونه ارزیابی می‌کنید؟' ), 'tourism', [ 'شرکت کردم', 'در این برنامه‌ها شرکت نکردم' ] ],
			'q11' => [ $get( 'pz_oly_qs_11', 'به نظر شما به‌عنوان سرپرست تیم، کدام بخش‌ها نقش مؤثرتری در برگزاری موفق این المپیاد داشته‌اند؟' ), 'checks', $q11_opts ],
		];
	}

	return [
		'q1'  => [ $get( 'pz_oly_qp_1',  'آیا اطلاع‌رسانی از طرف {prov} به‌موقع صورت گرفته است؟' ), 'yesno', [ 'بله', 'خیر' ] ],
		'q2'  => [ $get( 'pz_oly_qp_2',  'کیفیت کلی برگزاری دومین المپیاد ورزشی بانوان سازمان را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q3'  => [ $get( 'pz_oly_qp_3',  'عملکرد رفاه‌یار خدمات اول سازمان در برنامه‌ریزی، مدیریت و اجرای مسابقات را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q4'  => [ $get( 'pz_oly_qp_4',  'کیفیت برگزاری مسابقات از نظر فنی و نحوه اجرای رقابت‌ها را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q5'  => [ $get( 'pz_oly_qp_5',  'کیفیت اماکن محل اسکان را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q6'  => [ $get( 'pz_oly_qp_6',  'امکانات رفاهی و اقامتی اماکن محل اسکان را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q7'  => [ $get( 'pz_oly_qp_7',  'وضعیت نظافت و بهداشت اماکن محل اسکان را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q8'  => [ $get( 'pz_oly_qp_8',  'کیفیت غذا، تنوع منو و نحوه پذیرایی در طول برگزاری المپیاد را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q9'  => [ $get( 'pz_oly_qp_9',  'نظم، زمان‌بندی و هماهنگی مسابقات را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q10' => [ $get( 'pz_oly_qp_10', 'برنامه‌های گردشگری، تفریحی و اوقات فراغت پیش‌بینی‌شده در طول المپیاد را چگونه ارزیابی می‌کنید؟' ), 'tourism', [ 'شرکت کردم', 'در این برنامه‌ها شرکت نکردم' ] ],
		'q11' => [ $get( 'pz_oly_qp_11', 'به نظر شما، کدام بخش‌ها نقش مؤثرتری در برگزاری موفق این المپیاد داشته‌اند؟' ), 'checks', $q11_opts ],
	];
}

/** پرسش‌های نسخهٔ جاری مصوب المپیاد؛ یک متن واحد برای همهٔ نقش‌ها. */
function pz_oly_questions_v2() {
	return [
		'q1'  => [ 'کیفیت کلی برگزاری دومین دوره المپیاد ورزشی بانوان را چگونه ارزیابی می‌کنید؟', 'stars', [] ],
		'q2'  => [ 'عملکرد رفاه‌یار خدمات اول سازمان در هماهنگی، برنامه‌ریزی و مدیریت اجرایی رویداد در چه سطحی بود؟', 'stars', [] ],
		'q3'  => [ 'اطلاع‌رسانی، پاسخگویی و حسن برخورد کادر اجرایی در طول المپیاد را چگونه ارزیابی می‌کنید؟', 'stars', [] ],
		'q4'  => [ 'کیفیت فنی سالن‌ها، زمین‌ها و تجهیزات ورزشی مسابقات در شهر تبریز را چگونه ارزیابی می‌کنید؟', 'stars', [] ],
		'q5'  => [ 'کیفیت داوری، زمان‌بندی و نحوه اجرای رقابت‌ها در رشته‌های ورزشی چگونه بود؟', 'stars', [] ],
		'q6'  => [ 'کیفیت محل اسکان (شامل نظافت، بهداشت، آسایش و امکانات رفاهی اتاق‌ها) را چگونه ارزیابی می‌کنید؟', 'stars', [] ],
		'q7'  => [ 'کیفیت پذیرایی (تنوع، نحوه توزیع وعده‌های غذایی و پذیرایی در سالن) را چگونه ارزیابی می‌کنید؟', 'stars', [] ],
		'q8'  => [ 'نظم و کیفیت خدمات ایاب‌وذهاب (بین هتل، سالن‌های مسابقات و برنامه‌های جانبی) چگونه بود؟', 'stars', [] ],
		'q9'  => [ 'برنامه‌های گردشگری، تفریحی و اوقات فراغت پیش‌بینی‌شده در شهر تبریز را چگونه ارزیابی می‌کنید؟', 'stars', [] ],
		'q10' => [ 'به نظر شما، کدام بخش‌ها بیشترین نقش را در برگزاری موفق این المپیاد داشته‌اند؟ (حداکثر دو مورد)', 'checks', [
			'برنامه‌ریزی و مدیریت اجرایی رفاه‌یار خدمات اول سازمان',
			'استاندارد و کیفیت امکانات ورزشی و اسکان',
			'کیفیت خدمات پذیرایی و پشتیبانی رفاهی',
			'همکاری و پشتیبانی واحدهای اجرایی و مناطق سازمانی',
			'شور و نشاط، مشارکت و اخلاق ورزشی بانوان ورزشکار',
		] ],
		'q11' => [ 'مهم‌ترین نقاط قوت این دوره از المپیاد از نظر شما چه بود؟', 'text', [] ],
		'q12' => [ 'پیشنهادها و انتقادات شما برای رفع نواقص و بهبود کیفیت المپیادهای ورزشی در دوره‌های آینده:', 'text', [] ],
	];
}

function pz_oly_v2_sections() {
	/* بنا به درخواست، عنوان محور‌ها در فرم و گزارش نمایش داده نمی‌شود. */
	return [];
}

/** کلید پرسش‌های ستاره‌ای (q2 تا q9 همیشه + q10 در صورت شرکت کردن) */
function pz_oly_star_keys() {
	return [ 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10' ];
}

/** میانگین امتیازهای پرسش‌های ۱ تا ۹ نسخهٔ جاری. */
function pz_oly_avg_v2( $row ) {
	$sum = 0; $n = 0;
	for ( $i = 1; $i <= 9; $i++ ) {
		$value = (int) ( $row[ 'q' . $i ] ?? 0 );
		if ( $value >= 1 && $value <= 5 ) { $sum += $value; $n++; }
	}
	return $n ? round( $sum / $n, 2 ) : 0;
}

/** محاسبهٔ میانگین ستاره‌های یک ارزیابی */
function pz_oly_avg( $row ) {
	$sum = 0;
	$n   = 0;
	foreach ( [ 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9' ] as $k ) {
		$v = (int) ( $row[ $k ] ?? 0 );
		if ( $v >= 1 && $v <= 5 ) {
			$sum += $v;
			$n++;
		}
	}
	if ( ( $row['q10_att'] ?? '' ) === 'شرکت کردم' ) {
		$v10 = (int) ( $row['q10'] ?? 0 );
		if ( $v10 >= 1 && $v10 <= 5 ) {
			$sum += $v10;
			$n++;
		}
	}
	return $n ? round( $sum / $n, 2 ) : 0;
}

/**
 * آیا این کد ملی قبلاً ارزیابی المپیاد را ثبت کرده است؟
 *
 * @param string $nid
 * @return array|null ردیف ثبت‌شده یا null
 */
function pz_oly_by_nid( $nid ) {
	global $wpdb;
	$nid = preg_replace( '/\D/', '', (string) $nid );
	if ( strlen( $nid ) !== 10 ) return null;
	if ( ! pz_oly_table_exists( 'eval' ) ) return null;

	$te  = pz_oly_table( 'eval' );
	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$te} WHERE nid = %s ORDER BY id DESC LIMIT 1", $nid
	), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL

	return is_array( $row ) ? $row : null;
}

/** شمار کل ارزیابی‌های ثبت‌شده */
function pz_oly_counts() {
	global $wpdb;
	$eval  = 0;
	$trash = 0;
	if ( pz_oly_table_exists( 'eval' ) ) {
		$te   = pz_oly_table( 'eval' );
		$eval = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$te}" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
	if ( pz_oly_table_exists( 'trash' ) ) {
		$tt    = pz_oly_table( 'trash' );
		$trash = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tt} WHERE restored_at IS NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
	return [ 'eval' => $eval, 'trash' => $trash ];
}


/* ═══════════════════════════════════════════════════
 *  ۶) ♻️ سطل بازیافت ارزیابی‌ها (۳۰ روزه)
 * ═══════════════════════════════════════════════════ */

function pz_oly_delete_eval( $id, $by = '' ) {
	global $wpdb;

	$id = (int) $id;
	if ( ! $id || ! pz_oly_table_exists( 'eval' ) ) return [ false, 'ارزیابی پیدا نشد.' ];

	$te  = pz_oly_table( 'eval' );
	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$te} WHERE id = %d", $id
	), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL

	if ( ! $row ) return [ false, 'این ارزیابی وجود ندارد.' ];

	pz_oly_ready();

	$sport_lbl = pz_oly_sport_label( (string) $row['sport_name'], (int) $row['sport_group'] );

	$wpdb->insert( pz_oly_table( 'trash' ), [
		'eval_id'    => $id,
		'nid'        => (string) $row['nid'],
		'full_name'  => (string) $row['full_name'],
		'sport_name' => $sport_lbl,
		'prov_name'  => (string) $row['prov_name'],
		'row_json'   => wp_json_encode( $row ),
		'deleted_by' => mb_substr( (string) $by, 0, 160 ),
		'deleted_at' => current_time( 'mysql' ),
	] );

	$wpdb->delete( $te, [ 'id' => $id ], [ '%d' ] );

	if ( function_exists( 'pz_car_log' ) ) {
		pz_car_log( 'oly_delete', sprintf(
			'ارزیابی المپیاد «%s» (%s) حذف شد — ♻️ در سطل (تا %d روز)',
			$row['full_name'] ?: $row['nid'], $sport_lbl, PZ_OLY_TRASH_DAYS
		), (string) $row['nid'] );
	}

	$fa_days = function_exists( 'pz_sv_fa_num' ) ? pz_sv_fa_num( PZ_OLY_TRASH_DAYS ) : (string) PZ_OLY_TRASH_DAYS;
	return [ true, sprintf( 'ارزیابی %s حذف شد و تا %s روز قابل برگرداندن است.',
		$row['full_name'] ?: $row['nid'], $fa_days ) ];
}

function pz_oly_trash_restore( $id ) {
	global $wpdb;

	$id = (int) $id;
	if ( ! $id || ! pz_oly_table_exists( 'trash' ) ) return [ false, 'سطل در دسترس نیست.' ];

	$tt  = pz_oly_table( 'trash' );
	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$tt} WHERE id = %d", $id
	), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL

	if ( ! $row )                         return [ false, 'این مورد در سطل نیست.' ];
	if ( ! empty( $row['restored_at'] ) ) return [ false, 'این ارزیابی قبلاً برگردانده شده است.' ];

	$data = json_decode( (string) $row['row_json'], true );
	if ( ! is_array( $data ) ) return [ false, 'دادهٔ ذخیره‌شده خوانا نیست.' ];

	/* درس ۹۱ — بدون درج شناسهٔ قدیمی */
	unset( $data['id'] );
	$wpdb->insert( pz_oly_table( 'eval' ), $data );

	if ( ! $wpdb->insert_id ) return [ false, 'برگرداندن ممکن نشد.' ];

	$wpdb->update( $tt, [ 'restored_at' => current_time( 'mysql' ) ], [ 'id' => $id ], [ '%s' ], [ '%d' ] );

	if ( function_exists( 'pz_car_log' ) ) {
		pz_car_log( 'oly_restore', sprintf( 'ارزیابی المپیاد «%s» از سطل برگشت', $row['full_name'] ),
			(string) $row['nid'] );
	}

	return [ true, sprintf( 'ارزیابی %s برگردانده شد.', $row['full_name'] ?: $row['nid'] ) ];
}

function pz_oly_trash_rows() {
	global $wpdb;
	if ( ! pz_oly_table_exists( 'trash' ) ) return [];
	$tt = pz_oly_table( 'trash' );
	return (array) $wpdb->get_results(
		"SELECT * FROM {$tt} ORDER BY id DESC LIMIT 200", ARRAY_A
	); // phpcs:ignore WordPress.DB.PreparedSQL
}

function pz_oly_trash_count() {
	global $wpdb;
	if ( ! pz_oly_table_exists( 'trash' ) ) return 0;
	$tt = pz_oly_table( 'trash' );
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tt} WHERE restored_at IS NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL
}

function pz_oly_trash_days_left( $deleted_at ) {
	$t = strtotime( (string) $deleted_at );
	if ( ! $t ) return 0;
	$left = PZ_OLY_TRASH_DAYS - (int) floor( ( current_time( 'timestamp' ) - $t ) / DAY_IN_SECONDS );
	return max( 0, $left );
}

function pz_oly_trash_purge() {
	global $wpdb;
	if ( ! pz_oly_table_exists( 'trash' ) ) return;
	$tt  = pz_oly_table( 'trash' );
	$cut = gmdate( 'Y-m-d H:i:s', time() - PZ_OLY_TRASH_DAYS * DAY_IN_SECONDS );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$tt} WHERE deleted_at < %s", $cut ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}
add_action( 'admin_init', 'pz_oly_trash_purge', 20 );
