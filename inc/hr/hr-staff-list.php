<?php
/**
 * ═══════════════════════════════════════════════════════════════
 *  📋 فهرست «همهٔ کارکنان» با ابزارهای کامل — نسخه ۳.۸۲.۰
 * ═══════════════════════════════════════════════════════════════
 *
 *  خواستهٔ کارفرما:
 *    «قابلیت‌های اینو که سرچ و ترتیب و مرتب‌سازی و اینا رو داره و
 *     جدولش می‌تونی از جدید به قدیم و از قدیم به جدید کنی رو
 *     براساس نیازهای کارت ارزیابی هم اضافه کنی؟ هم برای مدیرعامل
 *     هم برای ناظر … اون تنظیمات کارت خودرو، در حال تکمیل و
 *     نوار آپدیت و تعداد کل و اکسل، اینا رو همش برای ارزیابی درست کن
 *     و متناسب با خودش و داده‌ها تنظیم کن، و اینکه به‌جای خودرو
 *     لیست کشویی از سرپرست استفاده کن».
 *
 *  یعنی همان نوار ابزار فهرست خودرو (/hr/?view=car) ولی با دادهٔ
 *  ارزیابی، در زبانهٔ «همهٔ کارکنان» (/hr/?view=reports&t=all).
 *
 *  🔴 دو تصمیم کارفرما در همین دور:
 *    ۱) دکمهٔ «فشرده» اینجا **نباشد** (در ارزیابی مدرکی وجود ندارد
 *       که زیپ شود) — فقط خروجی اکسل.
 *    ۲) فهرست به‌صورت **جدول** باشد تا سرستون‌ها قابل کلیک شوند.
 *
 *  🔒 دامنهٔ کار: فقط همین یک زبانه. به فرم ارزیابی، نمره‌دهی،
 *     دسترسی‌ها، سامانهٔ خودرو و نظرسنجی هیچ دستی زده نشده است.
 *
 *  ⚡ سرعت: نسخهٔ قبلی برای هر نفر یک پرس‌وجوی جدا می‌زد
 *     (۱۳۶ نفر = ۱۳۶+ پرس‌وجو). اینجا کل کار با ۲ پرس‌وجو انجام
 *     می‌شود و ردیف کارکنان در حافظهٔ pz_hr_staff() هم نشانده
 *     می‌شود تا can_view/can_rate هیچ پرس‌وجوی تازه‌ای نزنند.
 *
 *  همهٔ کلاس‌های ظاهری عمداً همان کلاس‌های فهرست خودرو هستند
 *  (pzh-car-cards · pzh-car-tabs · pzh-car-table · pzh-pager …)
 *  تا ظاهر دقیقاً یکسان باشد و حتی یک خط CSS تازه لازم نشود.
 *
 * @package RefahYar
 * @since   3.82.0
 */

defined( 'ABSPATH' ) || exit;


/* ═══════════════════════════════════════════════════
 *  ۱) دروازه
 * ═══════════════════════════════════════════════════ */

/**
 * آیا کاربر فعلی این فهرست را می‌بیند؟
 * همان شرط قبلی: نقش ناظر یا مدیرعامل + تنظیم hr_show_all
 */
function pz_hr_sl_can() {

	$me = function_exists( 'pz_hr_current' ) ? pz_hr_current() : null;
	if ( ! $me ) return false;

	if ( ! in_array( $me['role'], [ 'hr', 'ceo' ], true ) ) return false;

	return function_exists( 'pz_hr_opt' ) ? (bool) pz_hr_opt( 'hr_show_all' ) : true;
}


/* ═══════════════════════════════════════════════════
 *  ۲) داده — دو پرس‌وجو برای کل فهرست
 * ═══════════════════════════════════════════════════ */

/**
 * ردیف‌های کامل فهرست (بدون هیچ فیلتری)
 *
 * هر ردیف یک آرایه است:
 *   nid · first · last · name · post · unit · role · emp_code · mobile
 *   mgr_nid · mgr · mgr2_nid · mgr2
 *   has_self · has_mgr · self_st · mgr_st · self_pct · mgr_pct · pct
 *   need · got · state (done|half|none|na) · date · can_rate
 *
 * @return array
 */
function pz_hr_sl_rows() {

	static $cache = null;
	if ( $cache !== null ) return $cache;

	global $wpdb;

	$me = function_exists( 'pz_hr_current' ) ? pz_hr_current() : null;
	if ( ! $me || ! function_exists( 'pz_hr_table' ) ) return $cache = [];
	if ( ! pz_hr_table_exists( 'staff' ) )               return $cache = [];

	/* ── پرس‌وجوی ۱: همهٔ کارکنان فعال ── */
	$raw = $wpdb->get_results(
		'SELECT * FROM ' . pz_hr_table( 'staff' ) . '
		  WHERE active = 1
		  ORDER BY unit, last_name, first_name',
		ARRAY_A
	);

	$by = [];
	foreach ( (array) $raw as $s ) {
		$by[ $s['nid'] ] = $s;
		/* 🚀 نشاندن در حافظهٔ ۳.۷۳.۰ — از این به بعد pz_hr_staff()
		   برای این کدهای ملی به دیتابیس نمی‌رود */
		if ( function_exists( 'pz_hr_staff_cache_put' ) ) {
			pz_hr_staff_cache_put( $s['nid'], $s );
		}
	}

	/* ── پرس‌وجوی ۲: همهٔ ارزیابی‌های دورهٔ فعال، یکجا ── */
	$period = function_exists( 'pz_hr_active_period' ) ? pz_hr_active_period() : null;
	$pid    = $period ? (int) $period['id'] : 0;
	$ev     = [];

	if ( $pid && pz_hr_table_exists( 'evals' ) ) {

		$evr = $wpdb->get_results( $wpdb->prepare(
			/* 🗑 ۳.۹۳.۰ — شناسه هم لازم است تا دکمهٔ حذفِ هر ارزیابی
			   بداند کدام ردیف را پاک کند. */
			'SELECT id, staff_nid, kind, status, percent,
			        submitted_at, updated_at, created_at
			   FROM ' . pz_hr_table( 'evals' ) . '
			  WHERE period_id = %d',
			$pid
		), ARRAY_A );

		foreach ( (array) $evr as $e ) {

			$k = ( $e['kind'] === 'self' ) ? 'self' : 'mgr';

			/* همان قاعدهٔ قبلی: اگر چند ارزیاب باشند، «تأییدشده»
			   ارجحیت دارد؛ وگرنه اولی می‌ماند. */
			$cur = $ev[ $e['staff_nid'] ][ $k ] ?? null;

			if ( ! $cur || $e['status'] === 'approved' ) {
				$ev[ $e['staff_nid'] ][ $k ] = $e;
			}
		}
	}

	$out = [];

	foreach ( (array) $raw as $s ) {

		/* 🔑 محافظت مدیرعامل — دقیقاً مثل نسخهٔ قبلی */
		if ( function_exists( 'pz_hr_can_view' ) && ! pz_hr_can_view( $s['nid'] ) ) {
			continue;
		}

		$se = $ev[ $s['nid'] ]['self'] ?? null;
		$mg = $ev[ $s['nid'] ]['mgr']  ?? null;

		$has_self = function_exists( 'pz_hr_has_self' ) ? pz_hr_has_self( $s ) : false;
		$has_mgr  = function_exists( 'pz_hr_has_mgr' )  ? pz_hr_has_mgr( $s )  : false;

		$self_st = $se ? (string) $se['status'] : 'none';
		$mgr_st  = $mg ? (string) $mg['status'] : 'none';

		/* 🔴 اصلاح ۳.۹۰.۰ — «پیش‌نویس» دیگر تکمیل‌شده شمرده نمی‌شود.
		   از همان تابع مشترکِ کارتابل استفاده می‌شود تا دو جا دو
		   جور حساب نکنند. */
		$self_done = function_exists( 'pz_hr_eval_counts_done' )
			? pz_hr_eval_counts_done( $self_st ) : ( $self_st !== 'none' );
		$mgr_done  = function_exists( 'pz_hr_eval_counts_done' )
			? pz_hr_eval_counts_done( $mgr_st )  : ( $mgr_st !== 'none' );

		$need = (int) $has_self + (int) $has_mgr;
		$got  = ( $has_self && $self_done ? 1 : 0 )
		      + ( $has_mgr  && $mgr_done  ? 1 : 0 );

		/* وضعیت کلی:
		   na   = اصلاً ارزیابی‌ای برایش تعریف نشده
		   none = هیچ‌کدام از ارزیابی‌های لازم ثبت نشده
		   half = بخشی ثبت شده
		   done = همهٔ ارزیابی‌های لازم ثبت شده */
		if ( $need === 0 ) {
			$state = 'na';
		} elseif ( $got === 0 ) {
			$state = 'none';
		} elseif ( $got >= $need ) {
			$state = 'done';
		} else {
			$state = 'half';
		}

		/* آخرین تغییر — تازه‌ترین تاریخ بین دو ارزیابی */
		$date = '';
		foreach ( [ $mg, $se ] as $e ) {
			if ( ! $e ) continue;
			foreach ( [ 'submitted_at', 'updated_at', 'created_at' ] as $f ) {
				$v = (string) ( $e[ $f ] ?? '' );
				if ( $v !== '' && $v !== '0000-00-00 00:00:00' && $v > $date ) $date = $v;
			}
		}

		$m1 = ( $s['manager_nid']  !== '' ) ? ( $by[ $s['manager_nid'] ]  ?? null ) : null;
		$m2 = ( ( $s['manager2_nid'] ?? '' ) !== '' ) ? ( $by[ $s['manager2_nid'] ] ?? null ) : null;

		$mgr_pct  = ( $mg && $mg['percent'] !== null ) ? (float) $mg['percent']  : null;
		$self_pct = ( $se && $se['percent'] !== null ) ? (float) $se['percent'] : null;

		$out[] = [
			'nid'      => (string) $s['nid'],
			'first'    => (string) $s['first_name'],
			'last'     => (string) $s['last_name'],
			'name'     => function_exists( 'pz_hr_name' )
			              ? pz_hr_name( $s )
			              : trim( $s['first_name'] . ' ' . $s['last_name'] ),
			'post'     => (string) $s['post'],
			'unit'     => (string) $s['unit'],
			'role'     => (string) $s['role'],
			'emp_code' => (string) ( $s['emp_code'] ?? '' ),
			'mobile'   => (string) ( $s['mobile'] ?? '' ),
			'mgr_nid'  => (string) $s['manager_nid'],
			'mgr'      => $m1 ? pz_hr_name( $m1 ) : '',
			'mgr2_nid' => (string) ( $s['manager2_nid'] ?? '' ),
			'mgr2'     => $m2 ? pz_hr_name( $m2 ) : '',
			'has_self' => (bool) $has_self,
			'has_mgr'  => (bool) $has_mgr,
			'self_st'  => $self_st,
			'mgr_st'   => $mgr_st,
			/* 🗑 ۳.۹۳.۰ — شناسهٔ هر ارزیابی برای دکمهٔ حذف */
			'self_id'  => $se ? (int) $se['id'] : 0,
			'mgr_id'   => $mg ? (int) $mg['id'] : 0,
			'self_pct' => $self_pct,
			'mgr_pct'  => $mgr_pct,
			/* نمرهٔ ملاک = ارزیابی سرپرست (تصمیم کارفرما، مثل گزارش‌ها) */
			'pct'      => $mgr_pct,
			'need'     => $need,
			'got'      => $got,
			'state'    => $state,
			'date'     => $date,
			'can_rate' => function_exists( 'pz_hr_can_rate' )
			              ? pz_hr_can_rate( $s['nid'], 'manager' ) : false,
		];
	}

	return $cache = $out;
}


/** شمارش هر دسته */
function pz_hr_sl_counts( $rows ) {

	$c = [ 'all' => 0, 'done' => 0, 'half' => 0, 'none' => 0, 'na' => 0 ];

	foreach ( (array) $rows as $r ) {
		$c['all']++;
		$k = $r['state'] ?? 'none';
		if ( isset( $c[ $k ] ) ) $c[ $k ]++;
	}

	return $c;
}


/* ═══════════════════════════════════════════════════
 *  ۳) پارامترهای نشانی و فیلترها
 * ═══════════════════════════════════════════════════ */

/** دستهٔ انتخاب‌شده */
function pz_hr_sl_status() {

	// phpcs:ignore WordPress.Security.NonceVerification
	$s = isset( $_GET['st'] ) ? sanitize_key( wp_unslash( $_GET['st'] ) ) : 'all';

	/* سازگاری با نشانی‌های قدیمی: pending یعنی «کامل نشده» */
	if ( $s === 'pending' ) return 'pending';

	return in_array( $s, [ 'all', 'done', 'half', 'none', 'na' ], true ) ? $s : 'all';
}

/** فیلتر دسته */
function pz_hr_sl_filter_status( $rows, $st ) {

	if ( $st === 'all' ) return $rows;

	$out = [];

	foreach ( (array) $rows as $r ) {

		$s = $r['state'] ?? 'none';

		if ( $st === 'pending' ) {
			if ( $s === 'half' || $s === 'none' ) $out[] = $r;
			continue;
		}

		if ( $s === $st ) $out[] = $r;
	}

	return $out;
}

/** عبارت جستجو */
function pz_hr_sl_q() {
	// phpcs:ignore WordPress.Security.NonceVerification
	$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	return mb_substr( $q, 0, 80 );
}

/**
 * فیلتر جستجو — هر واژه جداگانه، روی چند ستون
 * ⚠️ از همان یکدست‌ساز فهرست خودرو استفاده می‌شود
 *    (ی/ي · ک/ك · ارقام فارسی) تا نتیجه یکسان باشد.
 */
function pz_hr_sl_filter_rows( $rows, $q ) {

	$q = function_exists( 'pz_hr_car_norm' ) ? pz_hr_car_norm( $q ) : trim( $q );
	if ( $q === '' ) return $rows;

	$words = preg_split( '/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY );
	if ( ! $words ) return $rows;

	$fields = [ 'first', 'last', 'nid', 'post', 'unit', 'mgr', 'mgr2', 'emp_code', 'mobile' ];
	$out    = [];

	foreach ( (array) $rows as $r ) {

		$parts = [];
		foreach ( $fields as $f ) {
			if ( isset( $r[ $f ] ) ) $parts[] = (string) $r[ $f ];
		}

		$hay = implode( ' ', $parts );
		$hay = function_exists( 'pz_hr_car_norm' ) ? pz_hr_car_norm( $hay ) : $hay;

		$ok = true;
		foreach ( $words as $w ) {
			if ( mb_strpos( $hay, $w ) === false ) { $ok = false; break; }
		}

		if ( $ok ) $out[] = $r;
	}

	return $out;
}

/** واحد انتخاب‌شده */
function pz_hr_sl_unit() {
	// phpcs:ignore WordPress.Security.NonceVerification
	$v = isset( $_GET['unit'] ) ? sanitize_text_field( wp_unslash( $_GET['unit'] ) ) : '';
	return mb_substr( trim( $v ), 0, 120 );
}

/** فهرست واحدها از خودِ داده (بدون پرس‌وجوی تازه) */
function pz_hr_sl_unit_list( $rows ) {

	$out = [];

	foreach ( (array) $rows as $r ) {
		$u = trim( (string) $r['unit'] );
		if ( $u === '' ) continue;
		$out[ $u ] = ( $out[ $u ] ?? 0 ) + 1;
	}

	uksort( $out, function ( $a, $b ) {
		return function_exists( 'pz_hr_car_fa_key' )
			? strcmp( pz_hr_car_fa_key( $a ), pz_hr_car_fa_key( $b ) )
			: strcmp( $a, $b );
	} );

	return $out;
}

/** فیلتر واحد */
function pz_hr_sl_filter_unit( $rows, $unit ) {

	if ( $unit === '' ) return $rows;

	$want = function_exists( 'pz_hr_car_norm' ) ? pz_hr_car_norm( $unit ) : $unit;
	$out  = [];

	foreach ( (array) $rows as $r ) {
		$u = trim( (string) $r['unit'] );
		if ( $u === '' ) continue;
		$k = function_exists( 'pz_hr_car_norm' ) ? pz_hr_car_norm( $u ) : $u;
		if ( $k === $want ) $out[] = $r;
	}

	return $out;
}

/**
 * 👔 فهرست سرپرست‌ها — جای «فقط این خودرو»
 *
 * خواستهٔ کارفرما: «به‌جای خودرو لیست کشویی از سرپرست استفاده کن».
 * نام‌ها از خودِ داده درمی‌آیند، نه از جدول جدا.
 *
 * @return array [ نام سرپرست => تعداد نفرات ] + کلید ویژهٔ __none
 */
function pz_hr_sl_mgr_list( $rows ) {

	$out  = [];
	$none = 0;

	foreach ( (array) $rows as $r ) {
		$m = trim( (string) $r['mgr'] );
		if ( $m === '' ) { $none++; continue; }
		$out[ $m ] = ( $out[ $m ] ?? 0 ) + 1;
	}

	uksort( $out, function ( $a, $b ) {
		return function_exists( 'pz_hr_car_fa_key' )
			? strcmp( pz_hr_car_fa_key( $a ), pz_hr_car_fa_key( $b ) )
			: strcmp( $a, $b );
	} );

	if ( $none ) $out['__none'] = $none;

	return $out;
}

/** سرپرست انتخاب‌شده */
function pz_hr_sl_mgr_pick() {
	// phpcs:ignore WordPress.Security.NonceVerification
	$v = isset( $_GET['mgr'] ) ? sanitize_text_field( wp_unslash( $_GET['mgr'] ) ) : '';
	return mb_substr( trim( $v ), 0, 120 );
}

/** فیلتر سرپرست */
function pz_hr_sl_filter_mgr( $rows, $pick ) {

	if ( $pick === '' ) return $rows;

	$want = function_exists( 'pz_hr_car_norm' ) ? pz_hr_car_norm( $pick ) : $pick;
	$out  = [];

	foreach ( (array) $rows as $r ) {

		$m = trim( (string) $r['mgr'] );

		if ( $pick === '__none' ) {
			if ( $m === '' ) $out[] = $r;
			continue;
		}

		if ( $m === '' ) continue;
		$k = function_exists( 'pz_hr_car_norm' ) ? pz_hr_car_norm( $m ) : $m;
		if ( $k === $want ) $out[] = $r;
	}

	return $out;
}


/* ═══════════════════════════════════════════════════
 *  ۴) تعداد در صفحه
 * ═══════════════════════════════════════════════════ */

function pz_hr_sl_per_choices() {
	return [ 25, 50, 100, 200, 500 ];
}

function pz_hr_sl_per_page() {

	$def = 50;

	// phpcs:ignore WordPress.Security.NonceVerification
	if ( ! isset( $_GET['per'] ) ) return $def;

	// phpcs:ignore WordPress.Security.NonceVerification
	$per = absint( wp_unslash( $_GET['per'] ) );
	if ( $per < 10 )  $per = 10;
	if ( $per > 500 ) $per = 500;

	return $per;
}


/* ═══════════════════════════════════════════════════
 *  ۵) ↕ مرتب‌سازی
 * ═══════════════════════════════════════════════════ */

/** ستون‌های قابل مرتب‌سازی — کلید => [ برچسب, جهت پیش‌فرض, نوع ] */
function pz_hr_sl_sort_fields() {
	return [
		'row'   => [ 'ترتیب فهرست (پیش‌فرض)',   'asc',  'row'   ],
		'name'  => [ 'نام',                      'asc',  'text'  ],
		'lname' => [ 'نام خانوادگی',             'asc',  'text'  ],
		'nid'   => [ 'کد ملی',                   'asc',  'num'   ],
		'unit'  => [ 'واحد',                     'asc',  'text'  ],
		'post'  => [ 'پست سازمانی',              'asc',  'text'  ],
		'mgr'   => [ 'سرپرست',                   'asc',  'text'  ],
		'self'  => [ 'وضعیت خودارزیابی',         'desc', 'state' ],
		'mgrst' => [ 'وضعیت ارزیابی سرپرست',     'desc', 'state' ],
		'pct'   => [ 'درصد نمره',                'desc', 'num'   ],
		'state' => [ 'وضعیت کلی',                'desc', 'state' ],
		'date'  => [ 'آخرین تغییر',              'desc', 'date'  ],
	];
}

/** برچسب دو گزینهٔ «ترتیب» متناسب با ستون */
function pz_hr_sl_dir_labels( $key ) {

	$f    = pz_hr_sl_sort_fields();
	$type = $f[ $key ][2] ?? 'text';

	$map = [
		'text'  => [ 'asc' => 'الف → ی',           'desc' => 'ی → الف' ],
		'num'   => [ 'asc' => 'کم → زیاد',         'desc' => 'زیاد → کم' ],
		'date'  => [ 'asc' => 'قدیم → جدید',       'desc' => 'جدید → قدیم' ],
		'state' => [ 'asc' => 'نداده → تأییدشده',  'desc' => 'تأییدشده → نداده' ],
		'row'   => [ 'asc' => 'از اول فهرست',      'desc' => 'از آخر فهرست' ],
	];

	return $map[ $type ] ?? $map['text'];
}

function pz_hr_sl_sort_key() {
	// phpcs:ignore WordPress.Security.NonceVerification
	$k = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : 'row';
	return isset( pz_hr_sl_sort_fields()[ $k ] ) ? $k : 'row';
}

function pz_hr_sl_sort_dir( $key = null ) {

	$key = $key ?: pz_hr_sl_sort_key();

	// phpcs:ignore WordPress.Security.NonceVerification
	$d = isset( $_GET['dir'] ) ? sanitize_key( wp_unslash( $_GET['dir'] ) ) : '';
	if ( $d === 'asc' || $d === 'desc' ) return $d;

	$f = pz_hr_sl_sort_fields();
	return $f[ $key ][1] ?? 'asc';
}

/** رتبهٔ وضعیت یک ارزیابی برای مرتب‌سازی */
function pz_hr_sl_st_rank( $st ) {
	$map = [
		'none'      => 1,
		'draft'     => 2,
		'returned'  => 3,
		'submitted' => 4,
		'approved'  => 5,
	];
	return $map[ $st ] ?? 1;
}

/**
 * مقدار قابل مقایسهٔ یک ردیف
 *
 * @return array [ خالی؟ , مقدار رشته‌ای ]
 */
function pz_hr_sl_sort_value( $r, $key ) {

	$fa = function ( $v ) {
		return function_exists( 'pz_hr_car_fa_key' ) ? pz_hr_car_fa_key( $v ) : $v;
	};

	switch ( $key ) {

		case 'name':
			$v = trim( $r['first'] . ' ' . $r['last'] );
			return [ $v === '', $fa( $v ) ];

		case 'lname':
			$v = trim( $r['last'] . ' ' . $r['first'] );
			return [ trim( $r['last'] ) === '', $fa( $v ) ];

		case 'unit':
			$v = trim( $r['unit'] );
			return [ $v === '', $fa( $v ) ];

		case 'post':
			$v = trim( $r['post'] );
			return [ $v === '', $fa( $v ) ];

		case 'mgr':
			$v = trim( $r['mgr'] );
			return [ $v === '', $fa( $v ) ];

		case 'nid':
			$v = function_exists( 'pz_hr_car_norm' ) ? pz_hr_car_norm( $r['nid'] ) : $r['nid'];
			return [ $v === '', $v ];

		case 'self':
			return [ ! $r['has_self'], sprintf( '%02d', pz_hr_sl_st_rank( $r['self_st'] ) ) ];

		case 'mgrst':
			return [ ! $r['has_mgr'], sprintf( '%02d', pz_hr_sl_st_rank( $r['mgr_st'] ) ) ];

		case 'pct':
			$p = $r['pct'];
			return [ $p === null, sprintf( '%07.2f', (float) $p ) ];

		case 'state':
			$map = [ 'na' => '0', 'none' => '1', 'half' => '2', 'done' => '3' ];
			return [ false, $map[ $r['state'] ] ?? '1' ];

		case 'date':
			$v = (string) $r['date'];
			return [ $v === '', $v ];
	}

	return [ false, '' ];
}

/**
 * مرتب‌سازی — خالی‌ها همیشه آخر، و پایدار
 * (همان دو قاعدهٔ فهرست خودرو)
 */
function pz_hr_sl_sort_rows( $rows, $key, $dir ) {

	if ( $key === 'row' && $dir === 'asc' ) return $rows;

	$idx  = 0;
	$pack = [];

	foreach ( (array) $rows as $r ) {
		$sv     = pz_hr_sl_sort_value( $r, $key );
		$pack[] = [ 'i' => $idx++, 'empty' => (bool) $sv[0], 'v' => (string) $sv[1], 'r' => $r ];
	}

	$desc = ( $dir === 'desc' );

	usort( $pack, function ( $a, $b ) use ( $desc, $key ) {

		if ( $a['empty'] !== $b['empty'] ) return $a['empty'] ? 1 : -1;

		$c = ( $key === 'row' ) ? ( $a['i'] <=> $b['i'] ) : strcmp( $a['v'], $b['v'] );

		if ( $c === 0 ) return $a['i'] <=> $b['i'];

		return $desc ? -$c : $c;
	} );

	$out = [];
	foreach ( $pack as $p ) $out[] = $p['r'];

	return $out;
}

/** نشانی سرستون قابل کلیک */
function pz_hr_sl_sort_url( $base, $key, $cur_key, $cur_dir ) {

	$f   = pz_hr_sl_sort_fields();
	$def = $f[ $key ][1] ?? 'asc';

	$dir = ( $key === $cur_key )
		? ( $cur_dir === 'asc' ? 'desc' : 'asc' )
		: $def;

	return add_query_arg( [ 'sort' => $key, 'dir' => $dir ], remove_query_arg( 'pg', $base ) );
}

/** چاپ یک سرستون قابل کلیک */
function pz_hr_sl_th( $label, $key, $base, $cur_key, $cur_dir ) {

	$on  = ( $key === $cur_key );
	$ar  = $on ? ( $cur_dir === 'asc' ? ' ▲' : ' ▼' ) : '';
	$cls = 'pzh-th-sort' . ( $on ? ' on' : '' );

	printf(
		'<th class="%s"><a href="%s" title="%s">%s%s</a></th>',
		esc_attr( $cls ),
		esc_url( pz_hr_sl_sort_url( $base, $key, $cur_key, $cur_dir ) ),
		esc_attr( 'مرتب‌سازی بر اساس ' . $label ),
		esc_html( $label ),
		esc_html( $ar )
	);
}

/** ورودی‌های مخفیِ لازم برای فرم GET (پارامترهای خودِ صفحه) */
function pz_hr_sl_url_hidden( $url ) {

	$out   = '';
	$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
	if ( $query === '' ) return $out;

	$args = [];
	wp_parse_str( $query, $args );

	$skip = [ 'view', 't', 'st', 'q', 'per', 'pg', 'sort', 'dir', 'unit', 'mgr', 'rate', 'kind' ];

	foreach ( $args as $k => $v ) {
		if ( in_array( $k, $skip, true ) ) continue;
		$out .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="'
		     . esc_attr( is_scalar( $v ) ? $v : '' ) . '">';
	}

	return $out;
}


/* ═══════════════════════════════════════════════════
 *  ۶) برچسب‌ها
 * ═══════════════════════════════════════════════════ */

/** برچسب وضعیت کلی */
function pz_hr_sl_state_label( $s ) {
	$map = [
		'done' => 'ارزیابی کامل',
		'half' => 'در حال تکمیل',
		'none' => 'شروع نشده',
		'na'   => 'ارزیابی ندارد',
	];
	return $map[ $s ] ?? $s;
}

/** رنگ وضعیت کلی */
function pz_hr_sl_state_color( $s ) {
	$map = [
		'done' => '#2e9f8b',
		'half' => '#c9852b',
		'none' => '#d14343',
		'na'   => '#8a9aa4',
	];
	return $map[ $s ] ?? '#8a9aa4';
}

/** متن «چه مانده؟» */
function pz_hr_sl_missing( $r ) {

	if ( $r['state'] === 'na' )   return 'برای این نفر ارزیابی تعریف نشده';
	if ( $r['state'] === 'done' ) return '—';

	$m = [];
	/* ۳.۹۰.۰ — پیش‌نویس هنوز «مانده» است */
	$sd = function_exists( 'pz_hr_eval_counts_done' )
		? pz_hr_eval_counts_done( $r['self_st'] ) : ( $r['self_st'] !== 'none' );
	$md = function_exists( 'pz_hr_eval_counts_done' )
		? pz_hr_eval_counts_done( $r['mgr_st'] )  : ( $r['mgr_st'] !== 'none' );

	if ( $r['has_self'] && ! $sd ) $m[] = 'خودارزیابی'
		. ( $r['self_st'] === 'draft' ? ' (پیش‌نویس)' : '' );
	if ( $r['has_mgr']  && ! $md ) $m[] = 'ارزیابی سرپرست'
		. ( $r['mgr_st'] === 'draft' ? ' (پیش‌نویس)' : '' );

	return $m ? implode( ' · ', $m ) : '—';
}


/* ═══════════════════════════════════════════════════
 *  ۷) 📊 خروجی اکسل
 *
 *  دقیقاً همان فیلتری که روی صفحه است (دسته · جستجو ·
 *  واحد · سرپرست · ترتیب) در فایل هم اعمال می‌شود.
 * ═══════════════════════════════════════════════════ */

/** نشانی دانلود اکسل */
function pz_hr_sl_xls_url( $args = [] ) {

	return add_query_arg( array_merge( [
		'pzhrstaff' => 'xls',
		'k'         => wp_create_nonce( 'pz_hr_sl_xls' ),
	], $args ), pz_hr_page_url() );
}

add_action( 'template_redirect', 'pz_hr_sl_dispatch', 2 );

function pz_hr_sl_dispatch() {

	// phpcs:ignore WordPress.Security.NonceVerification
	$what = isset( $_GET['pzhrstaff'] ) ? sanitize_key( wp_unslash( $_GET['pzhrstaff'] ) ) : '';
	if ( $what === '' ) return;

	/* فقط روی صفحهٔ سامانهٔ ارزیابی */
	if ( ! function_exists( 'pz_idle_on_hr' ) || ! pz_idle_on_hr() ) return;

	/* 🔒 همان دروازهٔ خودِ فهرست — نه دسترسی وردپرس */
	if ( ! pz_hr_sl_can() ) {
		wp_die( 'دسترسی ندارید.', 'خطا', [ 'response' => 403 ] );
	}

	// phpcs:ignore WordPress.Security.NonceVerification
	$key = isset( $_GET['k'] ) ? sanitize_text_field( wp_unslash( $_GET['k'] ) ) : '';

	if ( $what === 'xls' ) {
		if ( ! wp_verify_nonce( $key, 'pz_hr_sl_xls' ) ) {
			wp_die( 'نشانی منقضی شده. صفحه را تازه کنید.', 'خطا', [ 'response' => 403 ] );
		}
		pz_hr_sl_send_xls();
	}
}

/** ساخت و فرستادن فایل اکسل */
function pz_hr_sl_send_xls() {

	$rows = pz_hr_sl_rows();

	$rows = pz_hr_sl_filter_status( $rows, pz_hr_sl_status() );
	$rows = pz_hr_sl_filter_unit(   $rows, pz_hr_sl_unit() );

	$q = pz_hr_sl_q();
	if ( $q !== '' ) $rows = pz_hr_sl_filter_rows( $rows, $q );

	$rows = pz_hr_sl_filter_mgr( $rows, pz_hr_sl_mgr_pick() );

	$sk   = pz_hr_sl_sort_key();
	$rows = pz_hr_sl_sort_rows( $rows, $sk, pz_hr_sl_sort_dir( $sk ) );

	$period = function_exists( 'pz_hr_active_period' ) ? pz_hr_active_period() : null;

	nocache_headers();
	header( 'Content-Type: application/vnd.ms-excel; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="hr-staff-' . gmdate( 'Y-m-d' ) . '.xls"' );

	echo "\xEF\xBB\xBF";

	$css = 'table{border-collapse:collapse;font-family:Tahoma;font-size:11pt}'
		. 'th{background:#1f6f5f;color:#fff;border:1px solid #14483d;padding:6px 8px;font-weight:bold}'
		. 'td{border:1px solid #cfd8d8;padding:5px 8px}'
		. '.num{mso-number-format:"\\@"}'
		. '.ok{background:#e4f7ee;color:#127a52;font-weight:bold}'
		. '.half{background:#fff6e5;color:#9a6410;font-weight:bold}'
		. '.no{background:#fdeaea;color:#c62828;font-weight:bold}';

	echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="utf-8">';
	echo '<style>' . $css . '</style></head><body>';

	echo '<p style="font-family:Tahoma;font-size:12pt"><b>گزارش ارزیابی عملکرد</b> — '
		. esc_html( $period['title'] ?? 'بدون دورهٔ فعال' ) . ' — '
		. esc_html( date_i18n( 'Y/m/d H:i' ) ) . '</p>';

	echo '<table dir="rtl"><tr>';

	$cols = [
		'ردیف', 'نام و نام خانوادگی', 'کد ملی', 'کد پرسنلی', 'موبایل',
		'واحد', 'پست سازمانی', 'سرپرست',
		'خودارزیابی', 'ارزیابی سرپرست', 'درصد نمره', 'سطح',
		'وضعیت کلی', 'چه مانده؟', 'آخرین تغییر',
	];

	foreach ( $cols as $c ) echo '<th>' . esc_html( $c ) . '</th>';
	echo '</tr>';

	$i = 0;

	foreach ( $rows as $r ) {

		$i++;

		$cls = [ 'done' => 'ok', 'half' => 'half', 'none' => 'no', 'na' => '' ];

		$self_txt = ! $r['has_self'] ? 'ندارد'
			: ( $r['self_st'] === 'none' ? 'نداده' : pz_hr_status_label( $r['self_st'] ) );

		$mgr_txt = ! $r['has_mgr'] ? 'ندارد'
			: ( $r['mgr_st'] === 'none' ? 'نداده' : pz_hr_status_label( $r['mgr_st'] ) );

		$grade = ( $r['pct'] !== null && function_exists( 'pz_hr_grade' ) )
			? ( pz_hr_grade( $r['pct'] )['label'] ?? '' ) : '';

		echo '<tr>';
		echo '<td>' . esc_html( $i ) . '</td>';
		echo '<td>' . esc_html( $r['name'] ) . '</td>';
		echo '<td class="num">' . esc_html( $r['nid'] ) . '</td>';
		echo '<td class="num">' . esc_html( $r['emp_code'] ) . '</td>';
		echo '<td class="num">' . esc_html( $r['mobile'] ) . '</td>';
		echo '<td>' . esc_html( $r['unit'] ) . '</td>';
		echo '<td>' . esc_html( $r['post'] ) . '</td>';
		echo '<td>' . esc_html( $r['mgr'] !== '' ? $r['mgr'] : '—' ) . '</td>';
		echo '<td>' . esc_html( $self_txt ) . '</td>';
		echo '<td>' . esc_html( $mgr_txt ) . '</td>';
		echo '<td>' . esc_html( $r['pct'] !== null ? round( $r['pct'], 1 ) : '' ) . '</td>';
		echo '<td>' . esc_html( $grade ) . '</td>';
		echo '<td class="' . esc_attr( $cls[ $r['state'] ] ?? '' ) . '">'
			. esc_html( pz_hr_sl_state_label( $r['state'] ) ) . '</td>';
		echo '<td>' . esc_html( pz_hr_sl_missing( $r ) ) . '</td>';
		echo '<td>' . esc_html( $r['date'] !== ''
			? date_i18n( 'Y/m/d H:i', strtotime( $r['date'] ) ) : '' ) . '</td>';
		echo '</tr>';
	}

	echo '</table></body></html>';
	exit;
}


/* ═══════════════════════════════════════════════════
 *  ۸) نمای اصلی
 * ═══════════════════════════════════════════════════ */

function pz_hr_sl_render() {

	if ( ! pz_hr_sl_can() ) return;

	/* ♻️ ۶.۳.۰ — سطل بازیافت ارزیابی‌ها (قانون ۱۲) */
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( ( $_GET['ev'] ?? '' ) === 'trash' && function_exists( 'pz_hr_eval_trash_view' ) ) {
		pz_hr_eval_trash_view();
		return;
	}

	$me = pz_hr_current();

	$all_rows = pz_hr_sl_rows();
	$cnt      = pz_hr_sl_counts( $all_rows );

	$status = pz_hr_sl_status();
	$rows   = pz_hr_sl_filter_status( $all_rows, $status );

	/* واحدها از کل داده ساخته می‌شوند تا همیشه همه در کشویی باشند */
	$units = pz_hr_sl_unit_list( $all_rows );
	$unit  = pz_hr_sl_unit();
	if ( $unit !== '' ) $rows = pz_hr_sl_filter_unit( $rows, $unit );

	$q         = pz_hr_sl_q();
	$found_all = count( $rows );
	if ( $q !== '' ) $rows = pz_hr_sl_filter_rows( $rows, $q );

	/* 👔 فهرست سرپرست‌ها از همین داده (قبل از فیلتر سرپرست) */
	$mgrs     = pz_hr_sl_mgr_list( $rows );
	$mgr_pick = pz_hr_sl_mgr_pick();
	if ( $mgr_pick !== '' ) $rows = pz_hr_sl_filter_mgr( $rows, $mgr_pick );

	$base = add_query_arg( [ 'view' => 'reports', 't' => 'all' ], pz_hr_page_url() );

	/* نشانی پایه‌ای که فیلترها را حفظ می‌کند */
	$keep = [];
	if ( $q !== '' )             $keep['q']    = $q;
	if ( $unit !== '' )          $keep['unit'] = $unit;
	if ( $mgr_pick !== '' )      $keep['mgr']  = $mgr_pick;
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['per'] ) ) $keep['per']  = pz_hr_sl_per_page();

	$sort_k = pz_hr_sl_sort_key();
	$sort_d = pz_hr_sl_sort_dir( $sort_k );

	// phpcs:ignore WordPress.Security.NonceVerification
	if ( $sort_k !== 'row' || isset( $_GET['dir'] ) ) {
		$keep['sort'] = $sort_k;
		$keep['dir']  = $sort_d;
	}

	$rows = pz_hr_sl_sort_rows( $rows, $sort_k, $sort_d );

	$base_k = $keep ? add_query_arg( $keep, $base ) : $base;
	$base_s = ( $status === 'all' ) ? $base_k : add_query_arg( 'st', $status, $base_k );

	/* صفحه‌بندی */
	$per   = pz_hr_sl_per_page();
	$total = count( $rows );
	$pages = max( 1, (int) ceil( $total / $per ) );

	// phpcs:ignore WordPress.Security.NonceVerification
	$pg = isset( $_GET['pg'] ) ? absint( wp_unslash( $_GET['pg'] ) ) : 1;
	if ( $pg < 1 )      $pg = 1;
	if ( $pg > $pages ) $pg = $pages;

	$offset    = ( $pg - 1 ) * $per;
	$page_rows = array_slice( $rows, $offset, $per, true );
	$from      = $total ? $offset + 1 : 0;
	$to        = $offset + count( $page_rows );

	$c_all  = (int) $cnt['all'];
	$c_done = (int) $cnt['done'];
	$c_half = (int) $cnt['half'];
	$c_none = (int) $cnt['none'];
	$c_na   = (int) $cnt['na'];

	/* درصد پیشرفت — بر پایهٔ کسانی که اصلاً ارزیابی دارند */
	$base_cnt = $c_all - $c_na;
	$pc       = $base_cnt > 0 ? (int) round( $c_done / $base_cnt * 100 ) : 0;
	?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'users', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> همهٔ کارکنان</h2>

		<p class="pz-hr-sub">
			<?php echo esc_html( pz_sv_fa_num( $c_all ) ); ?> نفر
			<?php if ( $me['role'] === 'hr' ) : ?>
				<span style="font-size:12.5px;opacity:.75">· مدیرعامل در این فهرست نیست</span>
			<?php endif; ?>
		</p>

		<?php /* ───── کارت‌های آمار ───── */ ?>
		<div class="pzh-car-cards">
			<div class="pzh-car-card">
				<b><?php echo esc_html( pz_sv_fa_num( $c_all ) ); ?></b>
				<span>کل کارکنان</span>
			</div>
			<div class="pzh-car-card ok">
				<b><?php echo esc_html( pz_sv_fa_num( $c_done ) ); ?></b>
				<span>ارزیابی کامل</span>
			</div>
			<div class="pzh-car-card wait">
				<b><?php echo esc_html( pz_sv_fa_num( $c_half ) ); ?></b>
				<span>در حال تکمیل</span>
			</div>
			<div class="pzh-car-card none">
				<b><?php echo esc_html( pz_sv_fa_num( $c_none ) ); ?></b>
				<span>شروع نشده</span>
			</div>
		</div>

		<?php /* نوار پیشرفت */ ?>
		<div class="pzh-car-progress">
			<div class="pzh-car-bar"><i style="width:<?php echo (int) $pc; ?>%"></i></div>
			<span><?php echo esc_html( pz_sv_fa_num( $pc ) ); ?>٪ از کارکنان ارزیابی کامل دارند</span>
		</div>

		<?php /* ───── دسته‌ها ───── */ ?>
		<div class="pzh-car-tabs">
			<?php
			$tabs = [
				'all'  => [ 'همه',          $c_all  ],
				'done' => [ 'ارزیابی کامل', $c_done ],
				'half' => [ 'در حال تکمیل', $c_half ],
				'none' => [ 'شروع نشده',    $c_none ],
			];
			if ( $c_na ) $tabs['na'] = [ 'ارزیابی ندارد', $c_na ];

			foreach ( $tabs as $k => $t ) :
				$u = ( $k === 'all' ) ? $base_k : add_query_arg( 'st', $k, $base_k );
				?>
				<a class="pzh-car-tab<?php echo esc_attr( $status === $k ? ' on' : '' ); ?>"
				   href="<?php echo esc_url( $u ); ?>">
					<?php echo esc_html( $t[0] ); ?>
					<span>(<?php echo esc_html( pz_sv_fa_num( $t[1] ) ); ?>)</span>
				</a>
			<?php endforeach; ?>

			<?php /* ♻️ ۶.۳.۰ — سطل بازیافت ارزیابی‌ها (قانون ۱۲) */ ?>
			<?php if ( function_exists( 'pz_hr_eval_trash_count' ) ) : ?>
				<a class="pzh-car-tab" href="<?php echo esc_url( pz_hr_eval_trash_url() ); ?>">
					♻️ سطل بازیافت
					<span>(<?php echo esc_html( pz_sv_fa_num( pz_hr_eval_trash_count() ) ); ?>)</span>
				</a>
			<?php endif; ?>
		</div>

		<?php /* ───── نوار ابزار ───── */ ?>
		<form class="pzh-sv-sort pzh-car-find" method="get"
		      action="<?php echo esc_url( pz_hr_page_url() ); ?>">

			<?php echo pz_hr_sl_url_hidden( pz_hr_page_url() ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<input type="hidden" name="view" value="reports">
			<input type="hidden" name="t"    value="all">
			<?php if ( $status !== 'all' ) : ?>
				<input type="hidden" name="st" value="<?php echo esc_attr( $status ); ?>">
			<?php endif; ?>

			<label class="pzh-sv-search">جستجو
				<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>"
				       placeholder="نام · کد ملی · پست · واحد · سرپرست"
				       autocomplete="off">
			</label>

			<label>تعداد در صفحه
				<select name="per" onchange="this.form.submit()">
					<?php foreach ( pz_hr_sl_per_choices() as $opt ) : ?>
						<option value="<?php echo (int) $opt; ?>"
							<?php selected( $per, $opt ); ?>><?php
							echo esc_html( pz_sv_fa_num( $opt ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>مرتب‌سازی بر اساس
				<select name="sort" onchange="this.form.submit()">
					<?php foreach ( pz_hr_sl_sort_fields() as $sk => $sf ) : ?>
						<option value="<?php echo esc_attr( $sk ); ?>"
							<?php selected( $sort_k, $sk ); ?>><?php
							echo esc_html( $sf[0] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<?php $dir_lbl = pz_hr_sl_dir_labels( $sort_k ); ?>
			<label>ترتیب
				<select name="dir" onchange="this.form.submit()">
					<option value="asc"  <?php selected( $sort_d, 'asc' ); ?>><?php
						echo esc_html( $dir_lbl['asc'] ); ?></option>
					<option value="desc" <?php selected( $sort_d, 'desc' ); ?>><?php
						echo esc_html( $dir_lbl['desc'] ); ?></option>
				</select>
			</label>

			<label>واحد
				<select name="unit" onchange="this.form.submit()">
					<option value="">همهٔ واحدها</option>
					<?php foreach ( $units as $u => $n ) : ?>
						<option value="<?php echo esc_attr( $u ); ?>"
							<?php selected( $unit, $u ); ?>><?php
							echo esc_html( $u . ' (' . pz_sv_fa_num( $n ) . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<?php /* 👔 جای «فقط این خودرو» — خواستهٔ کارفرما */ ?>
			<label>فقط این سرپرست
				<select name="mgr" onchange="this.form.submit()">
					<option value="">همهٔ سرپرست‌ها</option>
					<?php foreach ( $mgrs as $m => $n ) :
						$txt = ( $m === '__none' ) ? 'بدون سرپرست' : $m; ?>
						<option value="<?php echo esc_attr( $m ); ?>"
							<?php selected( $mgr_pick, $m ); ?>><?php
							echo esc_html( $txt . ' (' . pz_sv_fa_num( $n ) . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<button type="submit" class="pz-hr-minibtn"><?php
				echo pz_icon( 'search', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
			?> جستجو</button>

			<?php if ( $q !== '' || $unit !== '' || $mgr_pick !== '' ) : ?>
				<a class="pz-hr-minibtn" href="<?php echo esc_url(
					$status === 'all' ? $base : add_query_arg( 'st', $status, $base )
				); ?>">پاک کردن فیلترها</a>
			<?php endif; ?>
		</form>

		<?php if ( $q !== '' ) : ?>
			<p class="pzh-car-findmsg">نتیجهٔ جستجوی
				«<b><?php echo esc_html( $q ); ?></b>»:
				<b><?php echo esc_html( pz_sv_fa_num( count( $rows ) ) ); ?></b> نفر
				از <?php echo esc_html( pz_sv_fa_num( $found_all ) ); ?> نفرِ این دسته.</p>
		<?php endif; ?>

		<?php if ( $mgr_pick !== '' ) : ?>
			<p class="pzh-car-findmsg pzh-car-carmsg">
				فیلتر سرپرست:
				<b><?php echo esc_html( $mgr_pick === '__none' ? 'بدون سرپرست' : $mgr_pick ); ?></b>
				— <b><?php echo esc_html( pz_sv_fa_num( count( $rows ) ) ); ?></b> نفر
				<a class="pz-hr-minibtn sm" href="<?php echo esc_url( remove_query_arg( 'mgr',
					$status === 'all' ? $base_k : add_query_arg( 'st', $status, $base_k ) ) ); ?>">نمایش همه</a>
			</p>
		<?php endif; ?>

		<?php /* ───── ابزارها ───── */ ?>
		<div class="pzh-car-tools">
			<?php
			$xls_args = [ 'st' => $status ];
			if ( $q !== '' )        $xls_args['q']    = $q;
			if ( $unit !== '' )     $xls_args['unit'] = $unit;
			if ( $mgr_pick !== '' ) $xls_args['mgr']  = $mgr_pick;
			$xls_args['sort'] = $sort_k;
			$xls_args['dir']  = $sort_d;
			?>
			<a class="pz-hr-minibtn" href="<?php echo esc_url( pz_hr_sl_xls_url( $xls_args ) ); ?>"><?php
				echo pz_icon( 'chart', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
			?> خروجی اکسل</a>

			<?php /* 🔑 ۶.۱۳.۰ — بازنشانی رمز همهٔ کارکنان (خواستهٔ کارفرما).
			        فقط مدیرعامل و منابع انسانی · با تأیید دوباره · رمز خودِ
			        کاربر دست نمی‌خورد تا از سامانه بیرون نیفتد. */ ?>
			<?php $pz_me_all = function_exists( 'pz_hr_current' ) ? pz_hr_current() : null; ?>
			<?php if ( $pz_me_all && in_array( $pz_me_all['role'] ?? '', [ 'hr', 'ceo' ], true ) ) : ?>
				<form method="post" style="display:inline"
				      onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'در حال انجام…'; return true;"
				      data-confirm="1">
					<?php pz_nonce_field( 'pz_hr_rst_all', 'pz_hr_nonce' ); ?>
					<input type="hidden" name="pz_hr_action" value="rst_all">
					<input type="hidden" name="pz_hr_back_q" value="<?php echo esc_attr( $pz_bq ?? '' ); ?>">
					<button type="submit" class="pz-hr-minibtn danger"
					        onclick="return confirm('🔑 رمز همهٔ کارکنان فعال روی کد ملی خودشان بازنشانی شود؟\n\n· هر کس با کد ملی وارد می‌شود و در ورود اول رمز تازه می‌سازد.\n· رمز خودِ شما عوض نمی‌شود.\n\n⏳ برای چند صد نفر تا یک دقیقه طول می‌کشد — صفحه را نبندید.\n\nاین کار برگشت‌پذیر نیست.');"
					        title="رمز همهٔ کارکنان روی کد ملی برمی‌گردد">🔑 بازنشانی رمز همه</button>
				</form>
			<?php endif; ?>
		</div>

		<?php /* ───── جدول ───── */ ?>
		<?php if ( ! $rows ) : ?>
			<div class="pz-hr-empty">
				<?php if ( $q !== '' || $unit !== '' || $mgr_pick !== '' ) : ?>
					<p>کسی با این فیلتر پیدا نشد.</p>
					<p><a class="pz-hr-minibtn" href="<?php echo esc_url(
						$status === 'all' ? $base : add_query_arg( 'st', $status, $base )
					); ?>">نمایش همه</a></p>
				<?php else : ?>
					<p>در این دسته کسی نیست.</p>
				<?php endif; ?>
			</div>
		<?php else : ?>

			<?php pz_hr_car_pager( $base_k, $status, $pg, $pages, $total, $from, $to ); ?>

			<div class="pzh-car-wrap">
			<table class="pzh-car-table pzh-sl-table" data-rsz="eval-staff">
				<thead><tr>
					<th>#</th>
					<?php pz_hr_sl_th( 'نام و نام خانوادگی', 'name',  $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_sl_th( 'کد ملی',             'nid',   $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_sl_th( 'واحد',               'unit',  $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_sl_th( 'پست سازمانی',        'post',  $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_sl_th( 'سرپرست',             'mgr',   $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_sl_th( 'خودارزیابی',         'self',  $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_sl_th( 'ارزیابی سرپرست',     'mgrst', $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_sl_th( 'نمره',               'pct',   $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_sl_th( 'وضعیت',              'state', $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_sl_th( 'آخرین تغییر',        'date',  $base_s, $sort_k, $sort_d ); ?>
					<th>کارها</th>
				</tr></thead>
				<tbody>
				<?php foreach ( $page_rows as $i => $r ) : ?>
					<tr>
						<td><?php echo esc_html( pz_sv_fa_num( $i + 1 ) ); ?></td>

						<td><b><?php echo esc_html( $r['name'] ); ?></b>
							<?php if ( $r['role'] === 'manager' ) : ?>
								<span class="pz-hr-srole" title="سرپرست"><?php
									echo pz_icon( 'tie', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput
								?></span>
							<?php elseif ( $r['role'] === 'hr' ) : ?>
								<span class="pz-hr-srole" title="ناظر"><?php
									echo pz_icon( 'shield', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput
								?></span>
							<?php elseif ( $r['role'] === 'ceo' ) : ?>
								<span class="pz-hr-srole" title="مدیرعامل"><?php
									echo pz_icon( 'crown', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput
								?></span>
							<?php endif; ?>
						</td>

						<td><?php echo esc_html( pz_sv_fa_num( $r['nid'] ) ); ?></td>
						<td><?php echo esc_html( $r['unit'] !== '' ? $r['unit'] : '—' ); ?></td>
						<td><?php echo esc_html( $r['post'] !== '' ? $r['post'] : '—' ); ?></td>
						<td><?php echo esc_html( $r['mgr'] !== '' ? $r['mgr'] : '—' ); ?></td>

						<td><?php if ( ! $r['has_self'] ) : ?>
								<?php /* 🐛 ۳.۸۲.۱ — کارفرما: «بعضی‌ها کادر ندارد، اگر دقت کنی نیست».
								        «ندارد» متن ساده بود و «نداده» کادر داشت؛ حالا هر دو کادر
								        دارند و فرقشان با خط‌چین بودن قاب است، نه با نبودن قاب. */ ?>
								<span class="pz-hr-badge na" style="--c:#8a9aa4"
								      title="برای این نفر خودارزیابی تعریف نشده">ندارد</span>
							<?php else : ?>
								<span class="pz-hr-badge" style="--c:<?php
									echo esc_attr( $r['self_st'] === 'none'
										? '#8a9aa4' : pz_hr_status_color( $r['self_st'] ) ); ?>"><?php
									echo esc_html( $r['self_st'] === 'none'
										? 'نداده' : pz_hr_status_label( $r['self_st'] ) ); ?></span>
							<?php endif; ?>
						</td>

						<td><?php if ( ! $r['has_mgr'] ) : ?>
								<span class="pz-hr-badge na" style="--c:#8a9aa4"
								      title="برای این نفر ارزیابی سرپرست تعریف نشده">ندارد</span>
							<?php else : ?>
								<span class="pz-hr-badge" style="--c:<?php
									echo esc_attr( $r['mgr_st'] === 'none'
										? '#8a9aa4' : pz_hr_status_color( $r['mgr_st'] ) ); ?>"><?php
									echo esc_html( $r['mgr_st'] === 'none'
										? 'نداده' : pz_hr_status_label( $r['mgr_st'] ) ); ?></span>
							<?php endif; ?>
						</td>

						<td><?php
							if ( $r['pct'] === null ) {
								echo '<span class="pz-hr-dim">—</span>';
							} else {
								$g = function_exists( 'pz_hr_grade' ) ? pz_hr_grade( $r['pct'] ) : null;
								echo '<b>' . esc_html( pz_sv_fa_num( round( $r['pct'], 1 ) ) ) . '٪</b>';
								if ( $g ) {
									echo '<br><span class="pz-hr-dim" style="font-size:11.5px">'
										. esc_html( $g['label'] ) . '</span>';
								}
							}
						?></td>

						<td><span class="pz-hr-badge" style="--c:<?php
								echo esc_attr( pz_hr_sl_state_color( $r['state'] ) ); ?>"><?php
								echo esc_html( pz_hr_sl_state_label( $r['state'] ) ); ?></span>
							<?php if ( $r['state'] === 'half' || $r['state'] === 'none' ) : ?>
								<br><span class="pz-hr-dim" style="font-size:11.5px"><?php
									echo esc_html( pz_hr_sl_missing( $r ) ); ?></span>
							<?php endif; ?>
						</td>

						<td><?php echo esc_html( $r['date'] !== ''
							? pz_sv_fa_num( date_i18n( 'Y/m/d', strtotime( $r['date'] ) ) ) : '—' ); ?></td>

						<?php /* 🔙 ۳.۹۵.۰ — نشانی همین صفحه همراه هر پیوند/فرم
						        می‌رود تا بعد از کار، به همین‌جا برگردیم. */ ?>
						<?php $pz_bq = function_exists( 'pz_hr_here_query' )
							? pz_hr_here_query() : ''; ?>
						<td class="pz-hr-sl-acts">
							<?php /* 👁 ۳.۹۰.۰ — دکمهٔ مشاهدهٔ کارنامه
							        خواستهٔ کارفرما: «مشاهده هم داشته باشه،
							        چی نوشته چی زده» */ ?>
							<?php if ( function_exists( 'pz_hr_can_see_result' )
								&& pz_hr_can_see_result( $r['nid'] ) ) : ?>
								<a class="pz-hr-minibtn sm" href="<?php echo esc_url( add_query_arg(
									[ 'result' => $r['nid'], 'back' => rawurlencode( $pz_bq ) ],
									pz_hr_page_url() ) ); ?>"
								   title="دیدن نمره‌ها و متن‌های نوشته‌شده">مشاهده</a>
							<?php endif; ?>

							<?php if ( $r['can_rate'] ) : ?>
								<a class="pz-hr-minibtn sm" href="<?php echo esc_url( add_query_arg( [
									'rate' => $r['nid'],
									'kind' => 'manager',
									'back' => rawurlencode( $pz_bq ),
								], pz_hr_page_url() ) ); ?>">نمره</a>
							<?php endif; ?>

							<?php /* 🗑 ۳.۹۳.۰ — خواستهٔ کارفرما: «من در اینجا دکمه حذف
							        نمیبینم؛ اینجا رو هم درست کن».
							        هر ارزیابی دکمهٔ خودش را دارد — خودارزیابی جدا،
							        ارزیابی سرپرست جدا. اگر کسی دو سرپرست داشته باشد،
							        برای حذفِ جداگانهٔ هر کدام، دکمهٔ «مشاهده» → کارنامه. */ ?>
							<?php if ( function_exists( 'pz_hr_can_delete_eval' )
								&& pz_hr_can_delete_eval( $r['nid'] ) ) : ?>

								<?php foreach ( [
									[ 'self_id', 'خودارزیابی',      '🗑 خود' ],
									[ 'mgr_id',  'ارزیابی سرپرست', '🗑 سرپرست' ],
								] as $d ) :
									if ( empty( $r[ $d[0] ] ) ) continue; ?>
									<form method="post" style="display:inline"
									      onsubmit="return confirm('<?php
									      	echo esc_js( sprintf( '%s «%s» پاک شود؟\n\n♻️ تا ۳۰ روز از سطل بازیافت قابل برگرداندن است.',
									      		$d[1], $r['name'] ) ); ?>');">
										<?php pz_nonce_field( 'pz_hr_del_eval', 'pz_hr_nonce' ); // 🆔 ۶.۵.۰ ?>
										<input type="hidden" name="pz_hr_action" value="del_eval">
										<input type="hidden" name="pz_hr_eval_id"
										       value="<?php echo (int) $r[ $d[0] ]; ?>">
										<input type="hidden" name="pz_hr_back_q"
										       value="<?php echo esc_attr( $pz_bq ); ?>">
										<button type="submit" class="pz-hr-minibtn sm danger"
										        title="<?php echo esc_attr( $d[1] ); ?>"><?php
											echo esc_html( $d[2] ); ?></button>
									</form>
								<?php endforeach; ?>
							<?php endif; ?>

							<?php /* 🔑 ۳.۹۴.۰ — بازنشانی رمز همین نفر
							        خواستهٔ کارفرما: «باز نمیشن برای سامانه hr».
							        رمز روی کد ملی برمی‌گردد و در ورود اول
							        خودش رمز تازه می‌سازد. */ ?>
							<?php $pz_me = function_exists( 'pz_hr_current' ) ? pz_hr_current() : null; ?>
							<?php if ( $pz_me && in_array( $pz_me['role'] ?? '', [ 'hr', 'ceo' ], true ) ) : ?>
								<form method="post" style="display:inline"
								      onsubmit="return confirm('<?php
								      	echo esc_js( sprintf(
								      		'رمز «%s» روی کد ملی خودش بازنشانی شود؟\n\nبا همان کد ملی وارد می‌شود و در ورود اول رمز تازه می‌سازد.',
								      		$r['name'] ) ); ?>');">
									<?php pz_nonce_field( 'pz_hr_rst_pass', 'pz_hr_nonce' ); // 🆔 ۶.۵.۰ ?>
									<input type="hidden" name="pz_hr_action" value="rst_pass">
									<input type="hidden" name="pz_hr_nid"
									       value="<?php echo esc_attr( $r['nid'] ); ?>">
									<input type="hidden" name="pz_hr_back_q"
									       value="<?php echo esc_attr( $pz_bq ); ?>">
									<button type="submit" class="pz-hr-minibtn sm"
									        title="بازنشانی رمز روی کد ملی">🔑 رمز</button>
								</form>
							<?php endif; ?>

							<?php if ( ! $r['can_rate']
								&& ! ( function_exists( 'pz_hr_can_see_result' )
									&& pz_hr_can_see_result( $r['nid'] ) ) ) : ?>
								<span class="pz-hr-dim">—</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>

			<?php pz_hr_car_pager( $base_k, $status, $pg, $pages, $total, $from, $to ); ?>

		<?php endif; ?>
	</div>
	<?php
}
