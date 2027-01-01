<?php
/**
 * ⚽ سامانهٔ مستقل نظرسنجی سومین دوره المپیاد فوتسال آقایان.
 * فرم بدون انتخاب رشته است و نقش‌های آن بازیکن، مربی، سرپرست و عوامل اجرایی‌اند.
 * پرسش‌های نسخهٔ نخست موقت‌اند تا متن نهایی از سوی کاربر دریافت شود.
 *
 * @package RefahYar
 * @since   6.19.65
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** تنظیمات مستقل نظرسنجی فوتسال؛ مقادیر پیش‌فرض به‌سادگی بعداً قابل اصلاح‌اند. */
function pz_futsal_opt( $key, $default = '' ) {
	return get_option( $key, $default );
}


/** شمارهٔ ساختار جدول‌ها */
if ( ! defined( 'PZ_FUTSAL_DB_VERSION' ) ) define( 'PZ_FUTSAL_DB_VERSION', 2 );

/** مهلت نگهداری در سطل بازیافت (روز) */
if ( ! defined( 'PZ_FUTSAL_TRASH_DAYS' ) ) define( 'PZ_FUTSAL_TRASH_DAYS', 30 );


/* ═══════════════════════════════════════════════════
 *  ۱) نام جدول‌ها و بررسی وجود
 * ═══════════════════════════════════════════════════ */

/**
 * @param string $what eval | trash
 * @return string
 */
function pz_futsal_table( $what = 'eval' ) {
	global $wpdb;
	$map = [
		'eval'  => 'pz_futsal_eval',
		'trash' => 'pz_futsal_trash',
	];
	return $wpdb->prefix . ( $map[ $what ] ?? 'pz_futsal_eval' );
}

/** آیا جدول ساخته شده؟ */
function pz_futsal_table_exists( $what = 'eval', $fresh = false ) {
	global $wpdb;
	static $cache = [];
	if ( $fresh ) $cache = [];
	if ( isset( $cache[ $what ] ) ) return $cache[ $what ];
	$t = pz_futsal_table( $what );
	$cache[ $what ] = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) );
	return $cache[ $what ];
}


/* ═══════════════════════════════════════════════════
 *  ۲) ثبت سرویس در ماژول‌های مشترک (دسترسی‌ها و تنظیمات)
 * ═══════════════════════════════════════════════════ */

/**
 * ثبت کارت «المپیاد فوتسال آقایان» در فهرست سرویس‌های پنل (inc/people/access-core.php)
 * تا ستون تیک‌دار در «کارکنان و دسترسی‌ها» و «مدیریت کارکنان مجاز» خودکار ساخته شود.
 */
add_filter( 'pz_access_services', function ( $svc ) {
	$svc['futsal'] = [
		'label'       => 'المپیاد فوتسال آقایان',
		'table'       => 'pz_futsal_person',
		'all_option'  => 'pz_futsal_access_all',
		'all_default' => 0,
		'desc'        => 'کارت نظرسنجی برگزاری سومین دوره المپیاد فوتسال آقایان در پنل خدمات کارکنان',
	];
	return $svc;
} );

/** ثبت در منوی یکپارچهٔ «🔐 دسترسی‌ها» (inc/access-hub.php) */
add_filter( 'pz_access_map', function ( $map ) {
	$out = [];
	foreach ( $map as $k => $v ) {
		$out[ $k ] = $v;
		if ( $k === 'fac' ) {
			$out['futsal'] = [
				'title' => 'دسترسی نظرسنجی المپیاد فوتسال آقایان',
				'icon'  => '🏆',
				'desc'  => 'چه کسی کارت نظرسنجی المپیاد فوتسال آقایان را می‌بیند · حالت آزمایشی و فهرست مجاز',
				'page'  => 'admin.php?page=pz-people&tab=futsal',
				'count' => 'pz_access_count_futsal',
			];
		}
	}
	if ( ! isset( $out['futsal'] ) ) {
		$out['futsal'] = [
			'title' => 'دسترسی نظرسنجی المپیاد فوتسال آقایان',
			'icon'  => '🏆',
			'desc'  => 'چه کسی کارت نظرسنجی المپیاد فوتسال آقایان را می‌بیند · حالت آزمایشی و فهرست مجاز',
			'page'  => 'admin.php?page=pz-people&tab=futsal',
			'count' => 'pz_access_count_futsal',
		];
	}
	return $out;
} );

function pz_access_count_futsal() {
	if ( pz_futsal_beta_on() ) {
		$n = function_exists( 'pz_acc_count' ) ? (int) pz_acc_count( 'futsal' ) : 0;
		return $n > 0 ? $n : 'آزمایشی';
	}
	if ( function_exists( 'pz_acc_open_all' ) && pz_acc_open_all( 'futsal' ) ) return 'همه';
	return function_exists( 'pz_acc_count' ) ? (int) pz_acc_count( 'futsal' ) : null;
}

/* ═══════════════════════════════════════════════════
 *  ۳) ساخت جدول‌ها
 * ═══════════════════════════════════════════════════ */

function pz_futsal_install() {

	global $wpdb;
	if ( ! function_exists( 'dbDelta' ) ) {
		$up = ABSPATH . 'wp-admin/includes/upgrade.php';
		if ( is_string( ABSPATH ) && file_exists( $up ) ) require_once $up;
	}
	if ( ! function_exists( 'dbDelta' ) ) return;

	$c = $wpdb->get_charset_collate();

	/* ───── جدول ارزیابی‌ها (هر کد ملی یک پاسخ نهایی) ───── */
	$e = pz_futsal_table( 'eval' );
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
	$t = pz_futsal_table( 'trash' );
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

	update_option( 'pz_futsal_db_version', PZ_FUTSAL_DB_VERSION );
	pz_futsal_table_exists( 'eval', true );
	pz_futsal_table_exists( 'trash', true );

	/* 🧪 افزودن حساب آزمایشی آقای میعاد یزدی؛ مدیرعامل با نقش HR شناسایی می‌شود. */
	pz_futsal_seed_beta_people();
}

function pz_futsal_seed_beta_people() {
	if ( get_option( 'pz_futsal_seeded_beta' ) ) return;
	if ( ! function_exists( 'pz_acc_add' ) || ! function_exists( 'pz_acc_ready' ) ) return;
	pz_acc_ready();
	// فقط حساب آزمایشی محمد میعاد یزدی؛ مدیرعامل با نقش HR شناسایی می‌شود.
	pz_acc_add( 'futsal', '4480185471' );
	update_option( 'pz_futsal_seeded_beta', 1, false );
}

add_action( 'admin_init', function () {
	if ( (int) get_option( 'pz_futsal_db_version', 0 ) < PZ_FUTSAL_DB_VERSION ) {
		pz_futsal_install();
	}
}, 5 );

add_action( 'after_switch_theme', 'pz_futsal_install' );

function pz_futsal_ready() {
	if ( (int) get_option( 'pz_futsal_db_version', 0 ) < PZ_FUTSAL_DB_VERSION ) {
		pz_futsal_install();
		return pz_futsal_table_exists( 'eval', true );
	}
	if ( pz_futsal_table_exists( 'eval' ) && pz_futsal_table_exists( 'trash' ) ) {
		pz_futsal_seed_beta_people();
		return true;
	}
	pz_futsal_install();
	return pz_futsal_table_exists( 'eval', true );
}


/* ═══════════════════════════════════════════════════
 *  ۴) تنظیمات و کنترل دسترسی (حالت آزمایشی + فهرست مجاز)
 * ═══════════════════════════════════════════════════ */

/** آیا سامانهٔ نظرسنجی المپیاد روشن است؟ */
function pz_futsal_enabled() {
	return (bool) get_option( 'pz_futsal_enabled', 1 );
}

/** عنوان نظرسنجی */
function pz_futsal_title() {
	$t = trim( (string) get_option( 'pz_futsal_title', 'نظرسنجی برگزاری سومین دوره المپیاد فوتسال آقایان' ) );
	return $t !== '' ? $t : 'نظرسنجی برگزاری سومین دوره المپیاد فوتسال آقایان';
}

/**
 * آیا حالت آزمایشی روشن است؟
 * پیش‌فرض آزمایشی: فقط کد ملی آزمایشی و مدیرعامل؛ با خاموش کردن حالت آزمایشی،
 * دسترسی از فهرست مجاز مستقل فوتسال خوانده می‌شود.
 */
function pz_futsal_beta_on() {
	return (bool) get_option( 'pz_futsal_beta', 1 );
}

/** کد ملی‌های آزمایشی (پیش‌فرض شامل محمد میعاد یزدی) */
function pz_futsal_beta_nids() {
	$raw = (string) get_option( 'pz_futsal_beta_nids', '4480185471' );
	$digits = [ '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
		'٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9' ];
	$out = [ '4480185471' ];
	foreach ( preg_split( '/[,،؛;\s]+/u', $raw ) as $line ) {
		$n = preg_replace( '/\D/', '', strtr( (string) $line, $digits ) );
		if ( strlen( $n ) === 10 ) $out[] = $n;
	}
	return array_values( array_unique( $out ) );
}

/**
 * آیا این کد ملی اجازهٔ دیدن و پر کردن کارت «نظرسنجی المپیاد فوتسال آقایان» را دارد؟
 *
 * @param string $nid
 * @return bool
 */
function pz_people_can_futsal( $nid ) {
	if ( ! pz_futsal_enabled() ) return false;
	$digits = [ '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
		'٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9' ];
	$nid = preg_replace( '/\D/', '', strtr( (string) $nid, $digits ) );
	if ( strlen( $nid ) !== 10 ) return false;
	if ( function_exists( 'pz_hr_staff' ) ) {
		$staff = pz_hr_staff( $nid );
		if ( $staff && ( $staff['role'] ?? '' ) === 'ceo' ) return true;
	}
	if ( in_array( $nid, pz_futsal_beta_nids(), true ) ) return true;
	if ( pz_futsal_beta_on() ) return false;
	if ( function_exists( 'pz_acc_open_all' ) && pz_acc_open_all( 'futsal' ) ) return true;
	if ( function_exists( 'pz_acc_table_exists' ) && function_exists( 'pz_acc_ready' ) ) {
		pz_acc_ready();
		if ( pz_acc_table_exists( 'futsal' ) ) {
			global $wpdb;
			$table = pz_acc_table( 'futsal' );
			return (bool) $wpdb->get_var( $wpdb->prepare(
				"SELECT id FROM {$table} WHERE nid = %s AND active = 1", $nid
			) ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
	}
	return false;
}


/* ═══════════════════════════════════════════════════
 *  ۵) نقش‌ها · رشته‌های ورزشی · گروه‌ها · پرسش‌ها
 * ═══════════════════════════════════════════════════ */

/** نقش‌های مرحلهٔ ۱ (شامل عوامل اجرایی — نسخه ۶.۱۶.۵) */
function pz_futsal_roles() {
	$get = function ( $k, $def ) {
		return function_exists( 'pz_futsal_opt' ) ? (string) pz_futsal_opt( $k, $def ) : $def;
	};
	return [
		'player'     => $get( 'pz_futsal_role_player',     'بازیکن' ),
		'coach'      => $get( 'pz_futsal_role_coach',      'مربی' ),
		'supervisor' => $get( 'pz_futsal_role_supervisor', 'سرپرست' ),
		'staff'      => $get( 'pz_futsal_role_staff',      'عوامل اجرایی' ),
	];
}

/** رشته‌های ورزشی مرحلهٔ ۱ */
function pz_futsal_sports() {
	return [ 'futsal' => 'فوتسال' ];
}

/** در نسخهٔ آقایان رشته از پیش «فوتسال» است و گروه‌بندی ندارد. */
function pz_futsal_groups() {
	return [];
}

/** عنوان رشتهٔ ثابت برای گزارش و نمایش پاسخ */
function pz_futsal_sport_label( $sport_name = 'فوتسال', $group = 0 ) {
	return 'فوتسال';
}

/** گزینه‌های سؤال ۱۱ (عوامل مؤثر — چندانتخابی) */
function pz_futsal_q11_options() {
	$defs = [
		'برنامه‌ریزی و مدیریت اجرایی رفاه‌یار',
		'فراهم‌سازی امکانات موردنیاز برگزاری',
		'هماهنگی امور اسکان و پذیرایی',
		'همکاری و پشتیبانی واحدهای اجرایی و مناطق',
		'مشارکت و همراهی ورزشکاران',
	];
	if ( function_exists( 'pz_futsal_opt' ) ) {
		$raw   = (string) pz_futsal_opt( 'pz_futsal_q11_opts', implode( "\n", $defs ) );
		$lines = array_values( array_filter( array_map( 'trim', preg_split( '/[\r\n]+/', $raw ) ) ) );
		if ( $lines ) return $lines;
	}
	return $defs;
}

/**
 * فهرست ۱۱ پرسش نظرسنجی المپیاد فوتسال آقایان (منبع واحد حقیقت — درس ۷۲ و قانون ۱۱)
 *
 * @param string $role      player | coach | supervisor | staff
 * @param string $prov_name نام استان برای درج در سؤال ۱
 * @return array key => [ متن پرسش, نوع (yesno|stars|tourism|checks), گزینه‌ها ]
 */
function pz_futsal_questions( $role = 'player', $prov_name = '' ) {
	$prov_txt = trim( (string) $prov_name ) !== ''
		? 'استان «' . trim( (string) $prov_name ) . '»'
		: 'استان';

	$q11_opts = pz_futsal_q11_options();
	$get      = function ( $k, $def ) use ( $prov_txt ) {
		$txt = function_exists( 'pz_futsal_opt' ) ? (string) pz_futsal_opt( $k, $def ) : $def;
		return str_replace( '{prov}', $prov_txt, $txt );
	};

	if ( $role === 'supervisor' ) {
		return [
			'q1'  => [ $get( 'pz_futsal_qs_1',  'آیا اطلاع‌رسانی، ارسال بخشنامه‌ها و هماهنگی‌های پیش از اعزام برای تیم {prov} به‌موقع و شفاف انجام شد؟' ), 'yesno', [ 'بله', 'خیر' ] ],
			'q2'  => [ $get( 'pz_futsal_qs_2',  'کیفیت کلی برنامه‌ریزی و برگزاری سومین دوره المپیاد فوتسال آقایان سازمان را از دیدگاه سرپرستی تیم چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q3'  => [ $get( 'pz_futsal_qs_3',  'عملکرد ستاد اجرایی رفاه‌یار خدمات اول سازمان در پذیرش کاروان‌ها، پاسخ‌گویی به سرپرستان و مدیریت اجرایی مسابقات را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q4'  => [ $get( 'pz_futsal_qs_4',  'کیفیت فنی برگزاری مسابقات، داوری، سالن‌ها و رسیدگی به امور فنی تیم تحت سرپرستی خود را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q5'  => [ $get( 'pz_futsal_qs_5',  'کیفیت اماکن محل اسکان اختصاص‌یافته به اعضای تیم و کادر همراه را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q6'  => [ $get( 'pz_futsal_qs_6',  'امکانات رفاهی و اقامتی اماکن محل اسکان کاروان ورزشی را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q7'  => [ $get( 'pz_futsal_qs_7',  'وضعیت نظافت و بهداشت اماکن محل اسکان اعضای تیم را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q8'  => [ $get( 'pz_futsal_qs_8',  'کیفیت غذا، تنوع منو، زمان‌بندی توزیع و نحوه پذیرایی از کاروان ورزشی را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q9'  => [ $get( 'pz_futsal_qs_9',  'نظم، زمان‌بندی مسابقات، قرعه‌کشی، جلسات هماهنگی سرپرستان و ایاب‌وذهاب تیم‌ها را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
			'q10' => [ $get( 'pz_futsal_qs_10', 'برنامه‌های گردشگری، تفریحی و اوقات فراغت پیش‌بینی‌شده را چگونه ارزیابی می‌کنید؟' ), 'tourism', [ 'شرکت کردم', 'در این برنامه‌ها شرکت نکردم' ] ],
			'q11' => [ $get( 'pz_futsal_qs_11', 'به نظر شما به‌عنوان سرپرست تیم، کدام بخش‌ها نقش مؤثرتری در برگزاری موفق این المپیاد داشته‌اند؟' ), 'checks', $q11_opts ],
		];
	}

	return [
		'q1'  => [ $get( 'pz_futsal_qp_1',  'آیا اطلاع‌رسانی از طرف {prov} به‌موقع صورت گرفته است؟' ), 'yesno', [ 'بله', 'خیر' ] ],
		'q2'  => [ $get( 'pz_futsal_qp_2',  'کیفیت کلی برگزاری سومین دوره المپیاد فوتسال آقایان سازمان را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q3'  => [ $get( 'pz_futsal_qp_3',  'عملکرد رفاه‌یار خدمات اول سازمان در برنامه‌ریزی، مدیریت و اجرای مسابقات را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q4'  => [ $get( 'pz_futsal_qp_4',  'کیفیت برگزاری مسابقات از نظر فنی و نحوه اجرای رقابت‌ها را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q5'  => [ $get( 'pz_futsal_qp_5',  'کیفیت اماکن محل اسکان را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q6'  => [ $get( 'pz_futsal_qp_6',  'امکانات رفاهی و اقامتی اماکن محل اسکان را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q7'  => [ $get( 'pz_futsal_qp_7',  'وضعیت نظافت و بهداشت اماکن محل اسکان را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q8'  => [ $get( 'pz_futsal_qp_8',  'کیفیت غذا، تنوع منو و نحوه پذیرایی در طول برگزاری المپیاد را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q9'  => [ $get( 'pz_futsal_qp_9',  'نظم، زمان‌بندی و هماهنگی مسابقات را چگونه ارزیابی می‌کنید؟' ), 'stars', [] ],
		'q10' => [ $get( 'pz_futsal_qp_10', 'برنامه‌های گردشگری، تفریحی و اوقات فراغت پیش‌بینی‌شده در طول المپیاد را چگونه ارزیابی می‌کنید؟' ), 'tourism', [ 'شرکت کردم', 'در این برنامه‌ها شرکت نکردم' ] ],
		'q11' => [ $get( 'pz_futsal_qp_11', 'به نظر شما، کدام بخش‌ها نقش مؤثرتری در برگزاری موفق این المپیاد داشته‌اند؟' ), 'checks', $q11_opts ],
	];
}

/** پیش‌نویس موقت پرسش‌های نسخهٔ جاری؛ یک متن واحد برای همهٔ نقش‌ها. */
function pz_futsal_questions_v2() {
	return [
		'q1'  => [ 'کیفیت کلی برگزاری سومین دوره المپیاد فوتسال آقایان را چگونه ارزیابی می‌کنید؟', 'stars', [] ],
		'q2'  => [ 'عملکرد رفاه‌یار خدمات اول سازمان در هماهنگی، برنامه‌ریزی و مدیریت اجرایی مسابقات فوتسال در چه سطحی بود؟', 'stars', [] ],
		'q3'  => [ 'اطلاع‌رسانی، پاسخ‌گویی و برخورد عوامل اجرایی در طول مسابقات فوتسال را چگونه ارزیابی می‌کنید؟', 'stars', [] ],
		'q4'  => [ 'کیفیت فنی سالن، زمین و تجهیزات مورد استفاده برای مسابقات فوتسال را چگونه ارزیابی می‌کنید؟', 'stars', [] ],
		'q5'  => [ 'کیفیت داوری، زمان‌بندی و نحوهٔ اجرای مسابقات فوتسال را چگونه ارزیابی می‌کنید؟', 'stars', [] ],
		'q6'  => [ 'کیفیت محل اسکان (نظافت، بهداشت، آسایش و امکانات رفاهی) را چگونه ارزیابی می‌کنید؟', 'stars', [] ],
		'q7'  => [ 'کیفیت پذیرایی و توزیع وعده‌های غذایی در طول برگزاری مسابقات را چگونه ارزیابی می‌کنید؟', 'stars', [] ],
		'q8'  => [ 'نظم و کیفیت خدمات ایاب‌وذهاب میان محل اسکان و سالن‌های مسابقات فوتسال را چگونه ارزیابی می‌کنید؟', 'stars', [] ],
		'q9'  => [ 'نظم برنامه و هماهنگی مسابقات فوتسال با برنامه‌های جانبی المپیاد را چگونه ارزیابی می‌کنید؟', 'stars', [] ],
		'q10' => [ 'به نظر شما کدام بخش‌ها بیشترین نقش را در برگزاری موفق مسابقات فوتسال داشته‌اند؟ (حداکثر دو مورد)', 'checks', [
			'برنامه‌ریزی و مدیریت اجرایی رفاه‌یار خدمات اول سازمان',
			'کیفیت سالن، زمین و تجهیزات فوتسال',
			'کیفیت داوری و نظم اجرای مسابقات',
			'کیفیت اسکان، پذیرایی و پشتیبانی رفاهی',
			'مشارکت، اخلاق ورزشی و تلاش بازیکنان و کادر تیم‌ها',
		] ],
		'q11' => [ 'مهم‌ترین نقطهٔ قوت سومین دورهٔ المپیاد فوتسال آقایان از نظر شما چه بود؟', 'text', [] ],
		'q12' => [ 'چه پیشنهاد یا انتقادی برای بهتر شدن مسابقات فوتسال در دوره‌های آینده دارید؟', 'text', [] ],
	];
}

function pz_futsal_v2_sections() {
	/* بنا به درخواست، عنوان محور‌ها در فرم و گزارش نمایش داده نمی‌شود. */
	return [];
}

/** کلید پرسش‌های ستاره‌ای (q2 تا q9 همیشه + q10 در صورت شرکت کردن) */
function pz_futsal_star_keys() {
	return [ 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10' ];
}

/** میانگین امتیازهای پرسش‌های ۱ تا ۹ نسخهٔ جاری. */
function pz_futsal_avg_v2( $row ) {
	$sum = 0; $n = 0;
	for ( $i = 1; $i <= 9; $i++ ) {
		$value = (int) ( $row[ 'q' . $i ] ?? 0 );
		if ( $value >= 1 && $value <= 5 ) { $sum += $value; $n++; }
	}
	return $n ? round( $sum / $n, 2 ) : 0;
}

/** محاسبهٔ میانگین ستاره‌های یک ارزیابی */
function pz_futsal_avg( $row ) {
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
function pz_futsal_by_nid( $nid ) {
	global $wpdb;
	$nid = preg_replace( '/\D/', '', (string) $nid );
	if ( strlen( $nid ) !== 10 ) return null;
	if ( ! pz_futsal_table_exists( 'eval' ) ) return null;

	$te  = pz_futsal_table( 'eval' );
	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$te} WHERE nid = %s ORDER BY id DESC LIMIT 1", $nid
	), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL

	return is_array( $row ) ? $row : null;
}

/** شمار کل ارزیابی‌های ثبت‌شده */
function pz_futsal_counts() {
	global $wpdb;
	$eval  = 0;
	$trash = 0;
	if ( pz_futsal_table_exists( 'eval' ) ) {
		$te   = pz_futsal_table( 'eval' );
		$eval = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$te}" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
	if ( pz_futsal_table_exists( 'trash' ) ) {
		$tt    = pz_futsal_table( 'trash' );
		$trash = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tt} WHERE restored_at IS NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
	return [ 'eval' => $eval, 'trash' => $trash ];
}


/* ═══════════════════════════════════════════════════
 *  ۶) ♻️ سطل بازیافت ارزیابی‌ها (۳۰ روزه)
 * ═══════════════════════════════════════════════════ */

function pz_futsal_delete_eval( $id, $by = '' ) {
	global $wpdb;

	$id = (int) $id;
	if ( ! $id || ! pz_futsal_table_exists( 'eval' ) ) return [ false, 'ارزیابی پیدا نشد.' ];

	$te  = pz_futsal_table( 'eval' );
	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$te} WHERE id = %d", $id
	), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL

	if ( ! $row ) return [ false, 'این ارزیابی وجود ندارد.' ];

	pz_futsal_ready();

	$sport_lbl = pz_futsal_sport_label( (string) $row['sport_name'], (int) $row['sport_group'] );

	$wpdb->insert( pz_futsal_table( 'trash' ), [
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
		pz_car_log( 'futsal_delete', sprintf(
			'ارزیابی المپیاد «%s» (%s) حذف شد — ♻️ در سطل (تا %d روز)',
			$row['full_name'] ?: $row['nid'], $sport_lbl, PZ_FUTSAL_TRASH_DAYS
		), (string) $row['nid'] );
	}

	$fa_days = function_exists( 'pz_sv_fa_num' ) ? pz_sv_fa_num( PZ_FUTSAL_TRASH_DAYS ) : (string) PZ_FUTSAL_TRASH_DAYS;
	return [ true, sprintf( 'ارزیابی %s حذف شد و تا %s روز قابل برگرداندن است.',
		$row['full_name'] ?: $row['nid'], $fa_days ) ];
}

function pz_futsal_trash_restore( $id ) {
	global $wpdb;

	$id = (int) $id;
	if ( ! $id || ! pz_futsal_table_exists( 'trash' ) ) return [ false, 'سطل در دسترس نیست.' ];

	$tt  = pz_futsal_table( 'trash' );
	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$tt} WHERE id = %d", $id
	), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL

	if ( ! $row )                         return [ false, 'این مورد در سطل نیست.' ];
	if ( ! empty( $row['restored_at'] ) ) return [ false, 'این ارزیابی قبلاً برگردانده شده است.' ];

	$data = json_decode( (string) $row['row_json'], true );
	if ( ! is_array( $data ) ) return [ false, 'دادهٔ ذخیره‌شده خوانا نیست.' ];

	/* درس ۹۱ — بدون درج شناسهٔ قدیمی */
	unset( $data['id'] );
	$wpdb->insert( pz_futsal_table( 'eval' ), $data );

	if ( ! $wpdb->insert_id ) return [ false, 'برگرداندن ممکن نشد.' ];

	$wpdb->update( $tt, [ 'restored_at' => current_time( 'mysql' ) ], [ 'id' => $id ], [ '%s' ], [ '%d' ] );

	if ( function_exists( 'pz_car_log' ) ) {
		pz_car_log( 'futsal_restore', sprintf( 'ارزیابی المپیاد «%s» از سطل برگشت', $row['full_name'] ),
			(string) $row['nid'] );
	}

	return [ true, sprintf( 'ارزیابی %s برگردانده شد.', $row['full_name'] ?: $row['nid'] ) ];
}

function pz_futsal_trash_rows() {
	global $wpdb;
	if ( ! pz_futsal_table_exists( 'trash' ) ) return [];
	$tt = pz_futsal_table( 'trash' );
	return (array) $wpdb->get_results(
		"SELECT * FROM {$tt} ORDER BY id DESC LIMIT 200", ARRAY_A
	); // phpcs:ignore WordPress.DB.PreparedSQL
}

function pz_futsal_trash_count() {
	global $wpdb;
	if ( ! pz_futsal_table_exists( 'trash' ) ) return 0;
	$tt = pz_futsal_table( 'trash' );
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tt} WHERE restored_at IS NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL
}

function pz_futsal_trash_days_left( $deleted_at ) {
	$t = strtotime( (string) $deleted_at );
	if ( ! $t ) return 0;
	$left = PZ_FUTSAL_TRASH_DAYS - (int) floor( ( current_time( 'timestamp' ) - $t ) / DAY_IN_SECONDS );
	return max( 0, $left );
}

function pz_futsal_trash_purge() {
	global $wpdb;
	if ( ! pz_futsal_table_exists( 'trash' ) ) return;
	$tt  = pz_futsal_table( 'trash' );
	$cut = gmdate( 'Y-m-d H:i:s', time() - PZ_FUTSAL_TRASH_DAYS * DAY_IN_SECONDS );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$tt} WHERE deleted_at < %s", $cut ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}
add_action( 'admin_init', 'pz_futsal_trash_purge', 20 );
