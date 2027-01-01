<?php
/**
 * 🏨 نظرسنجی اماکن — نمای کارتابل (فقط مدیرعامل) — نسخه ۴.۰.۰
 *
 * خواستهٔ کارفرما:
 *   «در کارتابل hr فقط آقای یزدی مدیرعامل می‌بیند و به این صورت باشد که
 *    مثل سامانهٔ خودرو با تمام قسمت‌ها و نوشته‌های متناسب با خودش و تمام
 *    tools های خودرو را داشته باشد: لیست · تعداد در صفحه · استان · جستجو ·
 *    دانلود فایل فشرده»
 *
 * مسیرها:
 *   /hr/?view=fac            فهرست ارزیابی‌ها
 *   /hr/?view=fac&fid=12     پروندهٔ یک ارزیابی (همهٔ پاسخ‌ها)
 *   /hr/?pzhrfac=xls|zip     خروجی اکسل و بستهٔ فشرده (با نشانهٔ امنیتی)
 *
 * @package RefahYar
 * @since   4.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) دسترسی — فقط مدیرعامل
 * ═══════════════════════════════════════════════════ */

/**
 * 🔒 خواستهٔ صریح کارفرما: «فقط آقای یزدی مدیرعامل می‌بیند».
 *    پس نقش ceo تنها کلید است — نه hr، نه سرپرست، نه مشاهده‌گر خودرو.
 */
function pz_hr_can_see_fac() {
	if ( ! function_exists( 'pz_hr_current' ) ) return false;
	$me = pz_hr_current();
	return (bool) ( $me && ( $me['role'] ?? '' ) === 'ceo' );
}


/* ═══════════════════════════════════════════════════
 *  ۲) خواندن ردیف‌ها (جستجو · فیلتر استان · مرتب‌سازی · صفحه‌بندی)
 * ═══════════════════════════════════════════════════ */

/** گزینه‌های «تعداد در صفحه» — مثل سامانهٔ خودرو */
function pz_hr_fac_per_choices() {
	return [ 10, 25, 50, 100, 200, 500 ];
}

/** مرتب‌سازی‌های مجاز → تکهٔ SQL (فهرست سفید) */
function pz_hr_fac_sorts() {
	return [
		'new'   => [ 'تازه‌ترین',          'created_at DESC' ],
		'old'   => [ 'قدیمی‌ترین',         'created_at ASC' ],
		'best'  => [ 'بیشترین امتیاز',     'avg_score DESC, created_at DESC' ],
		'worst' => [ 'کمترین امتیاز',      'avg_score ASC, created_at DESC' ],
		'place' => [ 'نام اقامتگاه',       'place_name ASC, created_at DESC' ],
		'prov'  => [ 'استان',              'prov_name ASC, place_name ASC' ],
		'in'    => [ 'تاریخ ورود',         'in_date DESC' ],
		/* 🔼 ۶.۴.۰ — کارفرما: «روی اسم و استان اینا نمیشه کلیک کرد».
		   برای اینکه همهٔ سرستون‌ها کلیک‌شدنی شوند، کلید مرتب‌سازی
		   هر ستون اینجا هم اضافه شد. */
		'out'   => [ 'تاریخ خروج',         'out_date DESC' ],
		'name'  => [ 'نام (الف تا ی)',     'full_name ASC, created_at DESC' ],
		'namez' => [ 'نام (ی تا الف)',     'full_name DESC, created_at DESC' ],
		'nid'   => [ 'کد ملی',             'nid ASC' ],
		'unit'  => [ 'محل خدمت',           'unit ASC, full_name ASC' ],
		'night' => [ 'بیشترین شب',         'nights DESC, created_at DESC' ],
		/* 🌐 ۶.۱۰.۰ — خواستهٔ کارفرما: «تو این جدول آی‌پی هم بزار که
		   بشه تشخیص داد» — برای ردیف‌هایی که نام ندارند. */
		'ip'    => [ 'آی‌پی',               'ip ASC, created_at DESC' ],
	];
}

/**
 * @param array $a [ q, prov, sort, per, pg ]
 * @return array [ rows, total, pages, pg, per ]
 */
function pz_hr_fac_query( $a ) {

	global $wpdb;

	if ( ! pz_fac_table_exists( 'eval' ) ) {
		return [ 'rows' => [], 'total' => 0, 'pages' => 1, 'pg' => 1, 'per' => 25 ];
	}

	$t     = pz_fac_table( 'eval' );
	$where = [ '1=1' ];
	$args  = [];

	$q = trim( (string) ( $a['q'] ?? '' ) );
	if ( $q !== '' ) {
		$like    = '%' . $wpdb->esc_like( $q ) . '%';
		/* 🌐 ۶.۱۰.۰ — آی‌پی هم جستجو شود (شناسایی ردیف‌های بی‌نام) */
		$where[] = '( full_name LIKE %s OR nid LIKE %s OR place_name LIKE %s'
		         . ' OR prov_name LIKE %s OR unit LIKE %s OR ip LIKE %s )';
		array_push( $args, $like, $like, $like, $like, $like, $like );
	}

	$prov = (int) ( $a['prov'] ?? 0 );
	if ( $prov ) {
		$where[] = 'prov_id = %d';
		$args[]  = $prov;
	}

	/* 🏨 ۵.۵.۰ — فیلتر اقامتگاه (فقط وقتی استان انتخاب شده معنی دارد) */
	$place = (int) ( $a['place'] ?? 0 );
	if ( $place ) {
		$where[] = 'place_id = %d';
		$args[]  = $place;
	}

	$w     = implode( ' AND ', $where );
	$sorts = pz_hr_fac_sorts();
	$skey  = isset( $sorts[ $a['sort'] ?? '' ] ) ? $a['sort'] : 'new';
	$order = $sorts[ $skey ][1];

	$sql_c = "SELECT COUNT(*) FROM {$t} WHERE {$w}";
	$total = (int) ( $args
		? $wpdb->get_var( $wpdb->prepare( $sql_c, $args ) )   // phpcs:ignore WordPress.DB.PreparedSQL
		: $wpdb->get_var( $sql_c ) );                         // phpcs:ignore WordPress.DB.PreparedSQL

	$per = (int) ( $a['per'] ?? 25 );
	if ( ! in_array( $per, pz_hr_fac_per_choices(), true ) ) $per = 25;

	$pages = max( 1, (int) ceil( $total / $per ) );
	$pg    = max( 1, min( (int) ( $a['pg'] ?? 1 ), $pages ) );
	$off   = ( $pg - 1 ) * $per;

	$sql_r = "SELECT * FROM {$t} WHERE {$w} ORDER BY {$order} LIMIT %d OFFSET %d";
	$rows  = (array) $wpdb->get_results(                      // phpcs:ignore WordPress.DB.PreparedSQL
		$wpdb->prepare( $sql_r, array_merge( $args, [ $per, $off ] ) ), ARRAY_A );

	return [ 'rows' => $rows, 'total' => $total, 'pages' => $pages, 'pg' => $pg, 'per' => $per ];
}

/** آمار کلی — برای کارت‌های بالای فهرست و کارت کارتابل */
function pz_hr_fac_stats( $f = [] ) {

	global $wpdb;
	$out = [ 'n' => 0, 'places' => 0, 'avg' => 0, 'people' => 0, 'filtered' => false ];

	if ( ! pz_fac_table_exists( 'eval' ) ) return $out;

	/* 🎯 ۵.۵.۰ — خواستهٔ کارفرما: «میانگین کل که به درد نمی‌خوره».
	   اگر استان یا اقامتگاه انتخاب شده باشد، آمار فقط برای همان حساب می‌شود. */
	$prov  = (int) ( $f['prov'] ?? 0 );
	$place = (int) ( $f['place'] ?? 0 );
	$where = '';
	$args  = [];

	/* 🎯 ۵.۸.۰ — خواستهٔ کارفرما: «تا وقتی اقامتگاه انتخاب نشده میانگین را نیاور؛
	   میانگین هر اقامتگاه جداست». پس فیلتر استان آمار را محدود می‌کند ولی
	   «میانگین» فقط با انتخاب اقامتگاه نشان داده می‌شود. */
	if ( $place ) {
		$where  = 'WHERE place_id = %d';
		$args[] = $place;
		$out['filtered'] = true;
	} elseif ( $prov ) {
		$where  = 'WHERE prov_id = %d';
		$args[] = $prov;
	}

	$t   = pz_fac_table( 'eval' );
	$sql = "SELECT COUNT(*) AS n, COUNT(DISTINCT place_id) AS places,
	               COUNT(DISTINCT nid) AS people, AVG(avg_score) AS avg
	          FROM {$t} {$where}";

	$r = $args                                                // phpcs:ignore WordPress.DB.PreparedSQL
		? $wpdb->get_row( $wpdb->prepare( $sql, $args ), ARRAY_A )
		: $wpdb->get_row( $sql, ARRAY_A );

	if ( $r ) {
		$out['n']      = (int) $r['n'];
		$out['places'] = (int) $r['places'];
		$out['people'] = (int) $r['people'];
		$out['avg']    = round( (float) $r['avg'], 2 );
	}
	return $out;
}

/**
 * اقامتگاه‌های یک استان که ارزیابی دارند — برای کشویی وابسته (۵.۵.۰)
 *
 * خواستهٔ کارفرما: «دو کادر یکی استان و یکی اماکن که طبق استان کار کند».
 */
function pz_hr_fac_places_used( $prov_id ) {

	global $wpdb;

	$prov_id = (int) $prov_id;
	if ( ! $prov_id || ! pz_fac_table_exists( 'eval' ) ) return [];

	$t = pz_fac_table( 'eval' );

	return (array) $wpdb->get_results( $wpdb->prepare(
		"SELECT place_id, place_name, COUNT(*) AS n, AVG(avg_score) AS avg
		   FROM {$t} WHERE prov_id = %d
		  GROUP BY place_id, place_name
		  ORDER BY place_name ASC", $prov_id ), ARRAY_A );   // phpcs:ignore WordPress.DB.PreparedSQL
}

/** استان‌هایی که ارزیابی دارند — برای کشویی فیلتر */
function pz_hr_fac_provs_used() {
	global $wpdb;
	if ( ! pz_fac_table_exists( 'eval' ) ) return [];
	$t = pz_fac_table( 'eval' );
	return (array) $wpdb->get_results(                        // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT prov_id, prov_name, COUNT(*) AS n FROM {$t}
		  GROUP BY prov_id, prov_name ORDER BY prov_name ASC", ARRAY_A );
}


/* ═══════════════════════════════════════════════════
 *  ۳) خروجی اکسل و بستهٔ فشرده
 * ═══════════════════════════════════════════════════ */

function pz_hr_fac_dl_url( $what, $args = [] ) {
	return add_query_arg( array_merge( [
		'pzhrfac' => $what,
		'k'       => wp_create_nonce( 'pz_hr_fac_dl_' . $what ),
	], $args ), pz_hr_page_url() );
}

add_action( 'template_redirect', function () {

	// phpcs:ignore WordPress.Security.NonceVerification
	$what = isset( $_GET['pzhrfac'] ) ? sanitize_key( wp_unslash( $_GET['pzhrfac'] ) ) : '';
	if ( $what === '' ) return;

	if ( ! wp_verify_nonce( $_GET['k'] ?? '', 'pz_hr_fac_dl_' . $what ) ) {
		wp_die( 'نشانهٔ امنیتی معتبر نیست.' );
	}
	if ( ! pz_hr_can_see_fac() ) {
		wp_die( 'دسترسی ندارید.' );
	}

	$rows = pz_hr_fac_query( [
		'q'    => sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ),
		'prov' => absint( $_GET['prov'] ?? 0 ),
		'sort' => sanitize_key( wp_unslash( $_GET['sort'] ?? 'new' ) ),
		'per'  => 500,
		'pg'   => 1,
	] )['rows'];

	if ( $what === 'xls' )  pz_hr_fac_xls( $rows );
	if ( $what === 'zip' )  pz_hr_fac_zip( $rows );
	exit;
}, 2 );

/** ستون‌های خروجی — یک جا تعریف می‌شود */
function pz_hr_fac_cols() {
	$q = pz_fac_questions();
	return [
		'row'        => 'ردیف',
		'full_name'  => 'نام و نام خانوادگی',
		'nid'        => 'کد ملی',
		'mobile'     => 'موبایل',
		'unit'       => 'محل خدمت',
		'prov_name'  => 'استان',
		'place_name' => 'اقامتگاه',
		'in_j'       => 'تاریخ ورود',
		'in_time'    => 'ساعت ورود',
		'out_j'      => 'تاریخ خروج',
		'out_time'   => 'ساعت خروج',
		'nights'     => 'شب',
		'ip'         => 'آی‌پی',
		'q1'         => '۱ ' . $q['q1'][0],
		'q2'         => '۲ ' . $q['q2'][0],
		'q3'         => '۳ ' . $q['q3'][0],
		'q4'         => '۴ ' . $q['q4'][0],
		'q5'         => '۵ ' . $q['q5'][0],
		'q6'         => '۶ ' . $q['q6'][0],
		'q7'         => '۷ ' . $q['q7'][0],
		'q8'         => '۸ ارزیابی کلی',
		'avg_score'  => 'میانگین ستاره‌ها',
		'note'       => 'توضیح',
		'created_j'  => 'زمان ثبت',
	];
}

/**
 * 🕵️ چه کسانی با این آی‌پی و نزدیک این زمان در سامانه فعال بوده‌اند؟
 *
 * برای ردیف‌های قدیمیِ بی‌نامِ نظرسنجی اماکن. از جدول گزارش فعالیت
 * (همان جایی که ورود/خروج و کارهای کاربران ثبت می‌شود) می‌خواند.
 *
 * @param  string $ip    آی‌پی ثبت‌شده در ردیف
 * @param  string $when  زمان ثبت (mysql datetime)
 * @param  int    $hours پنجرهٔ زمانی (پیش‌فرض ±۱۲ ساعت = ۲۴ ساعت)
 * @return array  [ [ nid, name, when ], … ]  حداکثر ۱۰ مورد
 */
function pz_hr_fac_whois( $ip, $when, $hours = 12 ) {

	global $wpdb;

	$ip = trim( (string) $ip );
	if ( $ip === '' || ! function_exists( 'pz_car_table_exists' ) ) return [];
	if ( ! pz_car_table_exists( 'log' ) ) return [];

	$t    = pz_car_table( 'log' );
	$from = gmdate( 'Y-m-d H:i:s', strtotime( $when ) - $hours * 3600 );
	$to   = gmdate( 'Y-m-d H:i:s', strtotime( $when ) + $hours * 3600 );

	$rows = (array) $wpdb->get_results( $wpdb->prepare(   // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT nid, MAX(created_at) AS t FROM {$t}
		 WHERE ip = %s AND nid <> '' AND created_at BETWEEN %s AND %s
		 GROUP BY nid ORDER BY t DESC LIMIT 10",
		$ip, $from, $to
	), ARRAY_A );

	$out = [];
	foreach ( $rows as $r ) {
		$name = '';
		if ( function_exists( 'pz_people_get' ) ) {
			$p = pz_people_get( $r['nid'] );
			if ( $p ) $name = trim( $p->first_name . ' ' . $p->last_name );
		}
		$out[] = [
			'nid'  => (string) $r['nid'],
			'name' => $name,
			'when' => function_exists( 'pz_fac_to_jalali' )
				? pz_fac_to_jalali( $r['t'] ) . ' — ' . mb_substr( (string) $r['t'], 11, 5 )
				: (string) $r['t'],
		];
	}
	return $out;
}


/** یک ردیف را برای خروجی آماده کن */
function pz_hr_fac_out_row( $r, $i ) {
	return [
		'row'        => $i,
		'full_name'  => $r['full_name'],
		'nid'        => $r['nid'],
		'mobile'     => $r['mobile'],
		'unit'       => $r['unit'],
		'prov_name'  => $r['prov_name'],
		'place_name' => $r['place_name'],
		'in_j'       => pz_fac_to_jalali( $r['in_date'] ),
		'in_time'    => $r['in_time'],
		'out_j'      => pz_fac_to_jalali( $r['out_date'] ),
		'out_time'   => $r['out_time'],
		'nights'     => $r['nights'],
		'ip'         => (string) ( $r['ip'] ?? '' ),   // 🌐 ۶.۱۰.۰
		'q1'         => $r['q1'], 'q2' => $r['q2'], 'q3' => $r['q3'], 'q4' => $r['q4'],
		'q5'         => $r['q5'], 'q6' => $r['q6'], 'q7' => $r['q7'], 'q8' => $r['q8'],
		'avg_score'  => number_format( (float) $r['avg_score'], 2 ),
		'note'       => (string) $r['note'],
		'created_j'  => pz_fac_to_jalali( $r['created_at'] ) . ' — ' . mb_substr( (string) $r['created_at'], 11, 5 ),
	];
}

/** خروجی اکسل (همان روش سامانهٔ خودرو: جدول HTML با پسوند xls) */
function pz_hr_fac_xls( $rows ) {

	nocache_headers();
	header( 'Content-Type: application/vnd.ms-excel; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="fac-eval-' . date( 'Y-m-d' ) . '.xls"' );

	echo "\xEF\xBB\xBF";
	$css = 'table{border-collapse:collapse;font-family:Tahoma;font-size:11pt}'
		. 'th{background:#1f6f5f;color:#fff;border:1px solid #14483d;padding:6px 8px;font-weight:bold}'
		. 'td{border:1px solid #cfd8d8;padding:5px 8px}'
		. '.num{mso-number-format:"\\@"}';

	echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="utf-8">';
	echo '<style>' . $css . '</style></head><body><table dir="rtl"><tr>';

	$cols = pz_hr_fac_cols();
	foreach ( $cols as $label ) echo '<th>' . esc_html( $label ) . '</th>';
	echo '</tr>';

	$i = 0;
	foreach ( $rows as $r ) {
		$i++;
		$out = pz_hr_fac_out_row( $r, $i );
		echo '<tr>';
		foreach ( $cols as $k => $label ) {
			$cls = in_array( $k, [ 'nid', 'mobile' ], true ) ? ' class="num"' : '';
			echo '<td' . $cls . '>' . esc_html( (string) $out[ $k ] ) . '</td>';
		}
		echo '</tr>';
	}
	echo '</table></body></html>';
}

/**
 * بستهٔ فشرده — اکسل + خلاصهٔ هر اقامتگاه + فایل CSV
 *
 * 🔴 سامانهٔ خودرو در زیپ «مدارک» می‌گذارد؛ اینجا مدرکی نیست،
 *    پس بسته شامل گزارش‌هاست: جدول کامل + میانگین هر اقامتگاه.
 */
function pz_hr_fac_zip( $rows ) {

	if ( ! class_exists( 'ZipArchive' ) ) {
		wp_die( 'روی این هاست امکان ساخت فایل فشرده نیست.' );
	}

	$cols = pz_hr_fac_cols();

	/* ۱ جدول کامل (CSV) */
	$csv = "\xEF\xBB\xBF" . implode( ',', array_map( function ( $c ) {
		return '"' . str_replace( '"', '""', $c ) . '"';
	}, $cols ) ) . "\r\n";

	$i = 0;
	$by_place = [];
	foreach ( $rows as $r ) {
		$i++;
		$out = pz_hr_fac_out_row( $r, $i );
		$csv .= implode( ',', array_map( function ( $v ) {
			return '"' . str_replace( '"', '""', (string) $v ) . '"';
		}, $out ) ) . "\r\n";

		$key = $r['place_name'] . '|' . $r['prov_name'];
		if ( ! isset( $by_place[ $key ] ) ) $by_place[ $key ] = [ 'n' => 0, 'sum' => 0 ];
		$by_place[ $key ]['n']++;
		$by_place[ $key ]['sum'] += (float) $r['avg_score'];
	}

	/* ۲ خلاصهٔ هر اقامتگاه */
	$sum = "\xEF\xBB\xBF\"اقامتگاه\",\"استان\",\"تعداد ارزیابی\",\"میانگین\"\r\n";
	foreach ( $by_place as $key => $v ) {
		list( $place, $prov ) = explode( '|', $key );
		$sum .= sprintf( "\"%s\",\"%s\",\"%d\",\"%s\"\r\n",
			str_replace( '"', '""', $place ), str_replace( '"', '""', $prov ),
			$v['n'], number_format( $v['sum'] / max( 1, $v['n'] ), 2 ) );
	}

	/* ۳ اکسل */
	ob_start();
	pz_hr_fac_xls_body( $rows, $cols );
	$xls = ob_get_clean();

	/* 🐛 آزمون زنده: wp_tempnam() در front-end تعریف نیست
	   (داخل wp-admin/includes/file.php است) — همان درسِ سامانهٔ خودرو. */
	if ( ! function_exists( 'wp_tempnam' ) ) {
		$inc = ABSPATH . 'wp-admin/includes/file.php';
		if ( file_exists( $inc ) ) require_once $inc;
	}
	$tmp = function_exists( 'wp_tempnam' )
		? wp_tempnam( 'pz-fac-' )
		: tempnam( get_temp_dir(), 'pz-fac-' );
	$zip = new ZipArchive();
	if ( $zip->open( $tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) {
		wp_die( 'ساخت فایل فشرده ممکن نشد.' );
	}
	$zip->addFromString( 'ارزیابی-امکان.xls', $xls );
	$zip->addFromString( 'ارزیابی-امکان.csv', $csv );
	$zip->addFromString( 'خلاصه-اقامتگاه‌ها.csv', $sum );
	$zip->addFromString( 'راهنما.txt',
		"بستهٔ گزارش «نظرسنجی اماکن» — شرکت رفاه‌یار\r\n"
		. 'تاریخ ساخت: ' . pz_fac_to_jalali( current_time( 'mysql' ) ) . "\r\n"
		. 'تعداد ردیف: ' . count( $rows ) . "\r\n\r\n"
		. "ارزیابی-امکان.xls      جدول کامل برای اکسل\r\n"
		. "ارزیابی-امکان.csv      همان جدول به شکل متنی\r\n"
		. "خلاصه-اقامتگاه‌ها.csv   میانگین امتیاز هر اقامتگاه\r\n" );
	$zip->close();

	nocache_headers();
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="fac-eval-' . date( 'Y-m-d' ) . '.zip"' );
	header( 'Content-Length: ' . filesize( $tmp ) );
	readfile( $tmp );
	@unlink( $tmp );
}

/** بدنهٔ اکسل بدون هدرهای HTTP (برای داخل زیپ) */
function pz_hr_fac_xls_body( $rows, $cols ) {
	echo "\xEF\xBB\xBF";
	echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="utf-8">';
	echo '<style>table{border-collapse:collapse;font-family:Tahoma;font-size:11pt}'
		. 'th{background:#1f6f5f;color:#fff;border:1px solid #14483d;padding:6px 8px}'
		. 'td{border:1px solid #cfd8d8;padding:5px 8px}</style></head><body><table dir="rtl"><tr>';
	foreach ( $cols as $label ) echo '<th>' . esc_html( $label ) . '</th>';
	echo '</tr>';
	$i = 0;
	foreach ( $rows as $r ) {
		$i++;
		$out = pz_hr_fac_out_row( $r, $i );
		echo '<tr>';
		foreach ( $cols as $k => $label ) echo '<td>' . esc_html( (string) $out[ $k ] ) . '</td>';
		echo '</tr>';
	}
	echo '</table></body></html>';
}


/* ═══════════════════════════════════════════════════
 *  ۳.۵) حذف و برگرداندن — نسخه ۴.۲.۰
 *
 *  خواستهٔ کارفرما: «قابلیت حذف داشته باشه، سطل بازیافت داشته باشه»
 *  🔒 چهار لایه: ورود · نقش ceo · nonce همان ردیف · تأیید مرورگر
 * ═══════════════════════════════════════════════════ */

add_action( 'template_redirect', function () {

	if ( empty( $_POST['pz_fac_del'] ) && empty( $_POST['pz_fac_undel'] ) ) return;

	$del = ! empty( $_POST['pz_fac_del'] );
	$id  = absint( $del ? $_POST['pz_fac_del'] : $_POST['pz_fac_undel'] );
	$act = $del ? 'del' : 'undel';

	if ( ! wp_verify_nonce( $_POST['pz_fac_nonce'] ?? '', 'pz_fac_' . $act . '_' . $id ) ) {
		$GLOBALS['pz_fac_msg'] = [ 'bad', 'نشست شما منقضی شده. صفحه را تازه کنید.' ];
		return;
	}

	if ( ! pz_hr_can_see_fac() ) {
		$GLOBALS['pz_fac_msg'] = [ 'bad', 'شما اجازهٔ این کار را ندارید.' ];
		return;
	}

	$me  = function_exists( 'pz_hr_current' ) ? pz_hr_current() : null;
	$who = $me ? trim( ( $me['first_name'] ?? '' ) . ' ' . ( $me['last_name'] ?? '' ) ) : '';

	list( $ok, $msg ) = $del
		? pz_fac_delete_eval( $id, $who )
		: pz_fac_trash_restore( $id );

	$GLOBALS['pz_fac_msg'] = [ $ok ? 'ok' : 'bad', $msg ];
}, 6 );


/* ➕ افزودن / حذف اقامتگاه — نسخه ۴.۴.۰ */
add_action( 'template_redirect', function () {

	if ( empty( $_POST['pz_fac_place_add'] ) && empty( $_POST['pz_fac_place_del'] ) ) return;

	$add = ! empty( $_POST['pz_fac_place_add'] );
	$key = $add ? 'pz_fac_place_add' : 'pz_fac_place_del';

	if ( ! wp_verify_nonce( $_POST['pz_fac_nonce'] ?? '', $key ) ) {
		$GLOBALS['pz_fac_msg'] = [ 'bad', 'نشست شما منقضی شده. صفحه را تازه کنید.' ];
		return;
	}
	if ( ! pz_hr_can_see_fac() ) {
		$GLOBALS['pz_fac_msg'] = [ 'bad', 'شما اجازهٔ این کار را ندارید.' ];
		return;
	}

	if ( $add ) {
		/* 🔴 ۴.۴.۰ — نام فیلدها عمداً pz_ دارد.
		   آزمون زنده: با فیلدِ ساده به اسم «name» وردپرس آن را
		   «نامک نوشته» می‌فهمید (public query var) و کل صفحه
		   ۴۰۴ می‌شد — داده ثبت می‌شد ولی کاربر صفحهٔ «پیدا نشد» می‌دید. */
		$r = pz_fac_add_place( [
			'prov'    => absint( $_POST['prov'] ?? 0 ),
			'name'    => sanitize_text_field( wp_unslash( $_POST['pz_name'] ?? '' ) ),
			'en_name' => sanitize_text_field( wp_unslash( $_POST['pz_en'] ?? '' ) ),
			'url'     => sanitize_text_field( wp_unslash( $_POST['pz_url'] ?? '' ) ),
		] );
		$GLOBALS['pz_fac_msg'] = [ $r[0] ? 'ok' : 'bad', $r[1] ];
		if ( ! $r[0] ) $GLOBALS['pz_fac_keep'] = wp_unslash( $_POST );
	} else {
		list( $ok, $msg ) = pz_fac_del_place( (int) $_POST['pz_fac_place_del'] );
		$GLOBALS['pz_fac_msg'] = [ $ok ? 'ok' : 'bad', $msg ];
	}
}, 6 );


/* ═══════════════════════════════════════════════════
 *  ۴) کارت کارتابل
 * ═══════════════════════════════════════════════════ */

function pz_hr_fac_card() {

	if ( ! pz_hr_can_see_fac() ) return;
	if ( function_exists( 'pz_fac_enabled' ) && ! pz_fac_enabled() ) return;

	$s = pz_hr_fac_stats();
	?>
	<a class="pz-hr-repbanner fac reveal" href="<?php
		echo esc_url( add_query_arg( 'view', 'fac', pz_hr_page_url() ) ); ?>">
		<span class="ic"><?php echo pz_icon( 'building', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<span class="tx">
			<b>نظرسنجی اماکن</b>
			<em><?php
				if ( $s['n'] ) {
					printf( '%s ارزیابی · %s اقامتگاه · میانگین %s از ۵',
						esc_html( pz_sv_fa_num( $s['n'] ) ),
						esc_html( pz_sv_fa_num( $s['places'] ) ),
						esc_html( pz_sv_fa_num( number_format( $s['avg'], 2 ) ) ) );
				} else {
					echo 'هنوز ارزیابی‌ای ثبت نشده است';
				}
			?></em>
		</span>
		<span class="go">مشاهده</span>
	</a>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۵) نمای فهرست
 * ═══════════════════════════════════════════════════ */

function pz_hr_view_fac() {

	if ( ! pz_hr_can_see_fac() ) {
		?>
		<div class="pz-hr-card reveal">
			<div class="pz-hr-icon"><?php echo pz_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<h2>دسترسی ندارید</h2>
			<p class="pz-hr-sub">گزارش «نظرسنجی اماکن» فقط برای مدیرعامل است.</p>
		</div>
		<?php
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification
	$fid = isset( $_GET['fid'] ) ? absint( $_GET['fid'] ) : 0;
	if ( $fid ) { pz_hr_view_fac_one( $fid ); return; }

	/* 🗂 ۴.۲.۰ — سه زبانه: ارزیابی‌ها · اماکن · سطل بازیافت */
	// phpcs:ignore WordPress.Security.NonceVerification
	$tab = isset( $_GET['t'] ) ? sanitize_key( wp_unslash( $_GET['t'] ) ) : 'list';
	if ( $tab === 'stats' )  { pz_hr_view_fac_stats();  return; }   // 📊 ۶.۱۱.۰
	if ( $tab === 'places' ) { pz_hr_view_fac_places(); return; }
	if ( $tab === 'trash' )  { pz_hr_view_fac_trash();  return; }

	// phpcs:ignore WordPress.Security.NonceVerification
	$g = wp_unslash( $_GET );
	$a = [
		'q'     => sanitize_text_field( $g['q'] ?? '' ),
		'prov'  => absint( $g['prov'] ?? 0 ),
		'place' => absint( $g['place'] ?? 0 ),
		'sort' => sanitize_key( $g['sort'] ?? 'new' ),
		'per'  => absint( $g['per'] ?? 25 ),
		'pg'   => absint( $g['pg'] ?? 1 ),
	];

	/* اگر استان عوض شد، اقامتگاهِ استان قبلی نباید بماند */
	if ( $a['place'] && $a['prov'] ) {
		$ok_place = false;
		foreach ( pz_hr_fac_places_used( $a['prov'] ) as $pp ) {
			if ( (int) $pp['place_id'] === $a['place'] ) { $ok_place = true; break; }
		}
		if ( ! $ok_place ) $a['place'] = 0;
	} elseif ( ! $a['prov'] ) {
		$a['place'] = 0;
	}

	$res    = pz_hr_fac_query( $a );
	$rows   = $res['rows'];
	$stats  = pz_hr_fac_stats( [ 'prov' => $a['prov'], 'place' => $a['place'] ] );
	$provs  = pz_hr_fac_provs_used();
	$places = $a['prov'] ? pz_hr_fac_places_used( $a['prov'] ) : [];
	$sorts = pz_hr_fac_sorts();
	$base  = add_query_arg( 'view', 'fac', pz_hr_page_url() );

	$keep = array_filter( [
		'q' => $a['q'], 'prov' => $a['prov'] ?: '', 'place' => $a['place'] ?: '',
		'sort' => $a['sort'] !== 'new' ? $a['sort'] : '',
		'per' => $a['per'] !== 25 ? $a['per'] : '',
	] );
	?>

	<?php /* 🔙 ۵.۹.۰ — این کارت داخل «سامانه خدمات کارکنان» است */ ?>
	<?php echo function_exists( 'pz_hr_svc_back_link' )
		? pz_hr_svc_back_link()
		: pz_back_link( pz_hr_page_url(), 'بازگشت به کارتابل' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'building', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> نظرسنجی اماکن</h2>
		<p class="pz-hr-sub">نظر کارکنان دربارهٔ اقامتگاه‌هایی که در آن‌ها اقامت داشته‌اند.</p>

		<?php pz_hr_fac_msg(); ?>
		<?php pz_hr_fac_tabs( 'list' ); ?>

		<?php /* ── کارت‌های آمار ──
		        🎯 ۵.۵.۰ — خواستهٔ کارفرما: «میانگین کل که به درد نمی‌خوره».
		        میانگین فقط وقتی نشان داده می‌شود که استان یا اقامتگاه انتخاب شده باشد؛
		        و همان‌وقت میانگینِ همان انتخاب است، نه کل کشور. */ ?>
		<div class="pzh-car-cards">
			<div class="pzh-car-card"><b><?php echo esc_html( pz_sv_fa_num( $stats['n'] ) ); ?></b>
				<span><?php echo ( $a['place'] || $a['prov'] ) ? 'ارزیابی این انتخاب' : 'کل ارزیابی‌ها'; ?></span></div>
			<div class="pzh-car-card ok"><b><?php echo esc_html( pz_sv_fa_num( $stats['places'] ) ); ?></b>
				<span>اقامتگاه ارزیابی‌شده</span></div>
			<div class="pzh-car-card wait"><b><?php echo esc_html( pz_sv_fa_num( $stats['people'] ) ); ?></b>
				<span>نفر شرکت‌کننده</span></div>

			<?php /* ✍️ ۵.۹.۰ — کارفرما: «تو قسمت میانگین نمیخواد متنو انقدر طولانی
			        بنویسی، همون بنویس میانگین اقامتگاه همین».
			        پس برچسب در هر دو حالت یک جمله کوتاه است. */ ?>
			<?php if ( $a['place'] && $stats['n'] ) : ?>
				<div class="pzh-car-card avg"><b><?php
					echo esc_html( pz_sv_fa_num( number_format( $stats['avg'], 2 ) ) ); ?></b>
					<span>میانگین اقامتگاه</span></div>
			<?php else : ?>
				<div class="pzh-car-card none"><b>—</b>
					<span>میانگین اقامتگاه</span></div>
			<?php endif; ?>

			<?php /* 🗺 ۶.۲.۰ — کارفرما: «کارت میانگین استان ثابت باشه،
			        نمی‌خوام فقط وقتی استان انتخاب شد بیاد».
			        پس کارت همیشه هست؛ تا استان انتخاب نشده «—» نشان می‌دهد. */ ?>
			<?php $pstat = $a['prov'] ? pz_hr_fac_stats( [ 'prov' => $a['prov'] ] ) : [ 'n' => 0, 'avg' => 0 ]; ?>
			<?php if ( $a['prov'] && $pstat['n'] ) : ?>
				<div class="pzh-car-card avg"><b><?php
					echo esc_html( pz_sv_fa_num( number_format( $pstat['avg'], 2 ) ) ); ?></b>
					<span>میانگین استان</span></div>
			<?php else : ?>
				<div class="pzh-car-card none"><b>—</b>
					<span>میانگین استان</span></div>
			<?php endif; ?>
		</div>

		<?php /* ── نوار جستجو و فیلتر — همان شکل سامانهٔ خودرو ── */ ?>
		<form class="pzh-sv-sort pzh-car-find" method="get" action="<?php echo esc_url( pz_hr_page_url() ); ?>">
			<input type="hidden" name="view" value="fac">

			<label class="pzh-sv-search">جستجو
				<input type="search" name="q" value="<?php echo esc_attr( $a['q'] ); ?>"
				       placeholder="نام · کد ملی · اقامتگاه · استان · محل خدمت" autocomplete="off">
			</label>

			<label>استان
				<select name="prov" onchange="this.form.submit()">
					<option value="">همهٔ استان‌ها</option>
					<?php foreach ( $provs as $p ) : ?>
						<option value="<?php echo (int) $p['prov_id']; ?>"
							<?php selected( $a['prov'], (int) $p['prov_id'] ); ?>><?php
							echo esc_html( $p['prov_name'] . ' (' . pz_sv_fa_num( $p['n'] ) . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<?php /* 🏨 ۵.۵.۰ — کشویی اقامتگاه، وابسته به استان */ ?>
			<label>اقامتگاه
				<select name="place" onchange="this.form.submit()"
					<?php echo $a['prov'] ? '' : 'disabled'; ?>>
					<option value=""><?php echo esc_html( $a['prov']
						? 'همهٔ اقامتگاه‌های این استان' : 'اول استان را انتخاب کنید' ); ?></option>
					<?php foreach ( $places as $pl ) : ?>
						<option value="<?php echo (int) $pl['place_id']; ?>"
							<?php selected( $a['place'], (int) $pl['place_id'] ); ?>><?php
							echo esc_html( $pl['place_name'] . ' (' . pz_sv_fa_num( $pl['n'] ) . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>مرتب‌سازی
				<select name="sort" onchange="this.form.submit()">
					<?php foreach ( $sorts as $k => $v ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"
							<?php selected( $a['sort'], $k ); ?>><?php echo esc_html( $v[0] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>تعداد در صفحه
				<select name="per" onchange="this.form.submit()">
					<?php foreach ( pz_hr_fac_per_choices() as $opt ) : ?>
						<option value="<?php echo (int) $opt; ?>"
							<?php selected( $res['per'], $opt ); ?>><?php
							echo esc_html( pz_sv_fa_num( $opt ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<button type="submit" class="pz-hr-minibtn"><?php
				echo pz_icon( 'search', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> جستجو</button>

			<?php if ( $a['q'] !== '' || $a['prov'] || $a['place'] ) : ?>
				<a class="pz-hr-minibtn" href="<?php echo esc_url( $base ); ?>">پاک کردن</a>
			<?php endif; ?>
		</form>

		<?php /* ── ابزارها ── */ ?>
		<div class="pzh-car-tools">
			<a class="pz-hr-minibtn" href="<?php echo esc_url( pz_hr_fac_dl_url( 'xls', $keep ) ); ?>"><?php
				echo pz_icon( 'chart', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> خروجی اکسل</a>

			<?php if ( class_exists( 'ZipArchive' ) ) : ?>
				<a class="pz-hr-minibtn" href="<?php echo esc_url( pz_hr_fac_dl_url( 'zip', $keep ) ); ?>"
				   title="اکسل + CSV + خلاصهٔ هر اقامتگاه"><?php
					echo pz_icon( 'archive', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> دانلود فشرده</a>
			<?php endif; ?>

			<?php /* 🗑 ۴.۴.۰ — دکمهٔ «تنظیمات و فهرست اماکن» برداشته شد (خواستهٔ کارفرما).
			        افزودن اقامتگاه حالا در زبانهٔ «اماکن» است. */ ?>
		</div>

		<?php if ( ! $rows ) : ?>
			<div class="pz-hr-rv-empty"><?php echo esc_html( $a['q'] !== '' || $a['prov'] || $a['place']
				? 'با این جستجو چیزی پیدا نشد.'
				: 'هنوز هیچ ارزیابی‌ای ثبت نشده است.' ); ?></div>
		<?php else : ?>

			<?php /* 📄 ۶.۲.۰ — کارفرما: «شماره صفحه هم بالا هم پایین».
			        همان‌طور که سامانهٔ خودرو دارد: نوار بالا و پایین جدول. */ ?>
			<?php $pz_pg = [
				'base'  => pz_hr_page_url(),
				'keep'  => array_merge( $keep, [ 'view' => 'fac' ] ),
				'pg'    => $res['pg'], 'pages' => $res['pages'],
				'total' => $res['total'], 'per' => $res['per'], 'unit' => 'ارزیابی',
			]; ?>
			<?php pz_hr_pager( $pz_pg ); ?>

			<div class="pzh-car-wrap">
			<?php /* 📏 ۵.۹.۰ — کلاس pzh-fac-list عرض ستون‌های مخصوص این جدول را می‌آورد
			        (قبلاً عرض‌های جدول خودرو روی آن می‌افتاد و «میانگین» پهن و
			        «ورود» بریده می‌شد — خواستهٔ کارفرما: «جدول را مثل بقیه کن») */ ?>
			<table class="pzh-car-table pzh-fac-tbl pzh-fac-list" data-rsz="fac-list">
				<thead><tr>
					<th style="width:46px">#</th>
					<?php
					$kp = array_merge( [ 'view' => 'fac' ], $keep );
					unset( $kp['sort'] );
					/* 🔼 ۶.۴.۰ — همهٔ ستون‌ها کلیک‌شدنی، مثل سامانهٔ خودرو */
					pz_hr_fac_th( 'نام و نام خانوادگی', 'name', $kp, $a['sort'], [ 'name', 'namez' ] );
					pz_hr_fac_th( 'کد ملی',   'nid',   $kp, $a['sort'] );
					pz_hr_fac_th( 'محل خدمت', 'unit',  $kp, $a['sort'] );
					pz_hr_fac_th( 'استان',    'prov',  $kp, $a['sort'] );
					pz_hr_fac_th( 'اقامتگاه', 'place', $kp, $a['sort'] );
					pz_hr_fac_th( 'ورود',     'in',    $kp, $a['sort'] );
					pz_hr_fac_th( 'خروج',     'out',   $kp, $a['sort'] );
					pz_hr_fac_th( 'شب',       'night', $kp, $a['sort'] );
					pz_hr_fac_th( 'آی‌پی',     'ip',    $kp, $a['sort'] );
					?>
					<?php pz_hr_fac_th( 'میانگین', 'best', $kp, $a['sort'], [ 'best', 'worst' ] ); ?>
					<th style="width:170px">کارها</th>
				</tr></thead>
				<tbody>
				<?php $i = ( $res['pg'] - 1 ) * $res['per'];
				foreach ( $rows as $r ) : $i++; ?>
					<tr>
						<td><?php echo esc_html( pz_sv_fa_num( $i ) ); ?></td>
						<td><b><?php echo esc_html( $r['full_name'] ?: '—' ); ?></b></td>
						<td dir="ltr" style="white-space:nowrap"><?php echo esc_html( $r['nid'] ); ?></td>
						<td><?php echo esc_html( $r['unit'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $r['prov_name'] ); ?></td>
						<td><?php echo esc_html( $r['place_name'] ); ?></td>
						<td style="white-space:nowrap"><?php
							echo esc_html( pz_sv_fa_num( pz_fac_to_jalali( $r['in_date'] ) ) ); ?></td>
						<td style="white-space:nowrap"><?php
							echo esc_html( pz_sv_fa_num( pz_fac_to_jalali( $r['out_date'] ) ) ); ?></td>
						<td><?php echo esc_html( pz_sv_fa_num( (int) $r['nights'] ) ); ?></td>
						<?php /* 🌐 ۶.۱۰.۰ — آی‌پی ثبت‌کننده. ارقام عمداً لاتین می‌مانند
						        تا قابل کپی و جستجو باشند. */ ?>
						<td dir="ltr" style="white-space:nowrap;font-size:12px"><?php
							echo esc_html( $r['ip'] !== '' ? $r['ip'] : '—' ); ?></td>
						<td class="pzh-fac-score"><?php echo pz_hr_fac_stars_html( (float) $r['avg_score'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
						<td>
							<a class="pz-hr-minibtn sm" href="<?php echo esc_url( add_query_arg(
								array_merge( $keep, [ 'view' => 'fac', 'fid' => (int) $r['id'] ] ),
								pz_hr_page_url() ) ); ?>">جزئیات</a>

							<?php /* 🗑 ۴.۲.۰ — حذف به سطل، نه برای همیشه */ ?>
							<form method="post" class="pz-hr-inline"
							      onsubmit="return confirm('<?php echo esc_js( sprintf(
							      	'ارزیابی «%s» حذف شود؟\n\n♻️ تا %d روز از سطل بازیافت قابل برگرداندن است.',
							      	$r['place_name'], PZ_FAC_TRASH_DAYS ) ); ?>');">
								<?php pz_nonce_field( 'pz_fac_del_' . (int) $r['id'], 'pz_fac_nonce' ); // 🆔 ۶.۵.۰ ?>
								<button type="submit" name="pz_fac_del" value="<?php echo (int) $r['id']; ?>"
								        class="pz-hr-minibtn sm danger">حذف</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>

			<?php pz_hr_pager( $pz_pg ); ?>

		<?php endif; ?>
	</div>
	<?php
}

/** ستاره‌های خلاصه در جدول */
function pz_hr_fac_stars_html( $avg ) {
	$full = (int) round( $avg );
	$out  = '<span class="pzh-facst" title="' . esc_attr( number_format( $avg, 2 ) ) . '">';
	for ( $i = 1; $i <= 5; $i++ ) {
		$out .= '<span style="color:' . ( $i <= $full ? '#ffc857' : '#44606c' ) . '">★</span>';
	}
	$out .= ' <b>' . esc_html( pz_sv_fa_num( number_format( $avg, 2 ) ) ) . '</b></span>';
	return $out;
}


/* ═══════════════════════════════════════════════════
 *  ۶) پروندهٔ یک ارزیابی
 * ═══════════════════════════════════════════════════ */

function pz_hr_view_fac_one( $id ) {

	global $wpdb;

	$back = add_query_arg( 'view', 'fac', pz_hr_page_url() );
	$row  = null;

	if ( pz_fac_table_exists( 'eval' ) ) {
		$t   = pz_fac_table( 'eval' );
		$row = $wpdb->get_row( $wpdb->prepare(      // phpcs:ignore WordPress.DB.PreparedSQL
			"SELECT * FROM {$t} WHERE id = %d", (int) $id ), ARRAY_A );
	}

	if ( ! $row ) {
		?>
		<a class="pz-hr-crumb" href="<?php echo esc_url( $back ); ?>">
			<?php echo pz_icon( 'list', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به فهرست ارزیابی‌ها</a>
		<div class="pz-hr-card reveal"><h2>پیدا نشد</h2>
			<p class="pz-hr-sub">این ارزیابی وجود ندارد.</p></div>
		<?php
		return;
	}

	$qs     = pz_fac_questions();
	$labels = function_exists( 'pz_fac_star_labels' ) ? pz_fac_star_labels() : [];
	?>
	<a class="pz-hr-crumb" href="<?php echo esc_url( $back ); ?>">
		<?php echo pz_icon( 'list', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به فهرست ارزیابی‌ها</a>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'building', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( $row['place_name'] ); ?></h2>
		<p class="pz-hr-sub">
			<?php echo esc_html( $row['prov_name'] ); ?> ·
			ثبت‌کننده: <b><?php echo esc_html( $row['full_name'] ?: 'نامشخص' ); ?></b>
			<?php if ( $row['nid'] ) : ?>(<?php echo esc_html( pz_sv_fa_num( $row['nid'] ) ); ?>)<?php endif; ?>
			<?php if ( $row['unit'] ) : ?> · <?php echo esc_html( $row['unit'] ); ?><?php endif; ?>
			<?php if ( ! empty( $row['ip'] ) ) : ?>
				· آی‌پی: <b dir="ltr"><?php echo esc_html( $row['ip'] ); ?></b>
			<?php endif; ?>
		</p>

		<?php /* 🕵️ ۶.۱۰.۰ — «چه کسی بود؟»
		 *
		 * کارفرما: «کسی نظرسنجی کرده اصلاً نمی‌دانیم کیه؟»
		 *
		 * برای ردیف‌های قدیمیِ بی‌نام، از روی **آی‌پی** و **زمان** در
		 * گزارش فعالیت می‌گردیم: چه کسانی با همان آی‌پی و نزدیک همان
		 * ساعت کاری در سامانه انجام داده‌اند.
		 *
		 * ⚠️ این یک حدسِ کمکی است، نه سند قطعی — اگر چند نفر پشت یک
		 *    اینترنت (NAT اداره) باشند، چند نام می‌آید. عمداً همین را
		 *    هم می‌نویسیم تا کسی اشتباه نتیجه نگیرد.
		 */ ?>
		<?php if ( empty( $row['nid'] ) && ! empty( $row['ip'] )
		           && function_exists( 'pz_hr_fac_whois' ) ) :
			$pz_who = pz_hr_fac_whois( $row['ip'], $row['created_at'] ); ?>
			<div class="pzc-warn" style="margin:14px 0">
				<?php echo pz_icon( 'warn', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<b>این ارزیابی بدون نام ثبت شده است.</b>
				<?php if ( $pz_who ) : ?>
					<br>با همین آی‌پی (<span dir="ltr"><?php echo esc_html( $row['ip'] ); ?></span>)
					در ۲۴ ساعت اطراف ثبت، این افراد در سامانه فعال بوده‌اند:
					<ul style="margin:6px 0 0;padding-inline-start:18px">
						<?php foreach ( $pz_who as $w ) : ?>
							<li><b><?php echo esc_html( $w['name'] ?: 'بدون نام در فهرست' ); ?></b>
								— کد ملی <span dir="ltr"><?php echo esc_html( $w['nid'] ); ?></span>
								· <?php echo esc_html( pz_sv_fa_num( $w['when'] ) ); ?></li>
						<?php endforeach; ?>
					</ul>
					<i style="display:block;margin-top:6px;font-size:12px">
						⚠️ حدس کمکی است، نه سند قطعی — چند نفر می‌توانند پشت یک اینترنت باشند.</i>
				<?php else : ?>
					<br>با این آی‌پی هیچ ورودی در گزارش فعالیت پیدا نشد.
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php /* 🗂 ۶.۱۱.۰ — «همه چی رو نشون بده» (خواستهٔ کارفرما)
		        شناسنامهٔ کامل ارزیابی: هر چیزی که در دیتابیس ذخیره شده،
		        بدون اینکه مجبور باشید اکسل بگیرید. */ ?>
		<h3 class="pzh-sv-h3">شناسنامهٔ این ارزیابی</h3>
		<div class="pz-hr-rv-tw">
		<table class="pz-hr-rv-table pzfac-id">
			<tbody>
			<?php
			$pz_rows = [
				'شمارهٔ ارزیابی'   => pz_sv_fa_num( (int) $row['id'] ),
				'نام و نام خانوادگی' => $row['full_name'] ?: 'نامشخص',
				'کد ملی'          => $row['nid'] ?: '—',
				'شمارهٔ همراه'     => $row['mobile'] ?: '—',
				'محل خدمت'        => $row['unit'] ?: '—',
				'استان'           => $row['prov_name'] ?: '—',
				'اقامتگاه'        => $row['place_name'] ?: '—',
				'تاریخ ورود'      => pz_sv_fa_num( pz_fac_to_jalali( $row['in_date'] ) . ' — ' . $row['in_time'] ),
				'تاریخ خروج'      => pz_sv_fa_num( pz_fac_to_jalali( $row['out_date'] ) . ' — ' . $row['out_time'] ),
				'مدت اقامت'       => pz_sv_fa_num( (int) $row['nights'] ) . ' شب',
				'میانگین ستاره‌ها' => pz_sv_fa_num( number_format( (float) $row['avg_score'], 2 ) ) . ' از ۵',
				'زمان ثبت'        => pz_sv_fa_num( pz_fac_to_jalali( $row['created_at'] )
				                      . ' — ' . mb_substr( (string) $row['created_at'], 11, 5 ) ),
				'آی‌پی ثبت‌کننده'  => $row['ip'] ?: '—',
			];
			foreach ( $pz_rows as $pz_k => $pz_v ) :
				$pz_ltr = in_array( $pz_k, [ 'کد ملی', 'شمارهٔ همراه', 'آی‌پی ثبت‌کننده' ], true );
				?>
				<tr>
					<td style="width:190px"><?php echo esc_html( $pz_k ); ?></td>
					<td<?php echo $pz_ltr ? ' dir="ltr" class="mono"' : ''; ?>><b><?php
						echo esc_html( (string) $pz_v ); ?></b></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>

		<?php /* 👤 ۶.۱۱.۰ — سابقهٔ همین فرد: آیا اقامتگاه‌های دیگر را هم ارزیابی کرده؟ */ ?>
		<?php
		$pz_hist = [];
		if ( ! empty( $row['nid'] ) && pz_fac_table_exists( 'eval' ) ) {
			$pz_te   = pz_fac_table( 'eval' );
			$pz_hist = (array) $wpdb->get_results( $wpdb->prepare(   // phpcs:ignore WordPress.DB.PreparedSQL
				"SELECT id, place_name, prov_name, avg_score, created_at
				   FROM {$pz_te} WHERE nid = %s AND id <> %d
			   ORDER BY created_at DESC LIMIT 20",
				(string) $row['nid'], (int) $row['id'] ), ARRAY_A );
		}
		?>
		<?php if ( $pz_hist ) : ?>
			<h3 class="pzh-sv-h3">ارزیابی‌های دیگر همین فرد
				(<?php echo esc_html( pz_sv_fa_num( count( $pz_hist ) ) ); ?>)</h3>
			<div class="pz-hr-rv-tw">
			<table class="pz-hr-rv-table">
				<thead><tr>
					<th style="width:46px">#</th>
					<th>اقامتگاه</th>
					<th style="width:120px">استان</th>
					<th style="width:120px">میانگین</th>
					<th style="width:130px">زمان ثبت</th>
					<th style="width:96px" class="no-print">کار</th>
				</tr></thead>
				<tbody>
				<?php foreach ( $pz_hist as $pz_i => $pz_h ) : ?>
					<tr>
						<td><?php echo esc_html( pz_sv_fa_num( $pz_i + 1 ) ); ?></td>
						<td><b><?php echo esc_html( $pz_h['place_name'] ); ?></b></td>
						<td><?php echo esc_html( $pz_h['prov_name'] ); ?></td>
						<td><?php echo pz_hr_fac_stars_html( (float) $pz_h['avg_score'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
						<td dir="ltr" class="mono"><?php
							echo esc_html( pz_fac_to_jalali( $pz_h['created_at'] ) ); ?></td>
						<td class="no-print">
							<a class="pz-hr-minibtn sm" href="<?php echo esc_url( add_query_arg(
								[ 'view' => 'fac', 'fid' => (int) $pz_h['id'] ],
								pz_hr_page_url() ) ); ?>">جزئیات</a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
		<?php endif; ?>

		<h3 class="pzh-sv-h3">پاسخ به پرسش‌ها</h3>

		<div class="pzfac-sum">
			<span>ورود: <b><?php echo esc_html( pz_sv_fa_num(
				pz_fac_to_jalali( $row['in_date'] ) . ' — ' . $row['in_time'] ) ); ?></b></span>
			<span>خروج: <b><?php echo esc_html( pz_sv_fa_num(
				pz_fac_to_jalali( $row['out_date'] ) . ' — ' . $row['out_time'] ) ); ?></b></span>
			<span>مدت: <b><?php echo esc_html( pz_sv_fa_num( (int) $row['nights'] ) ); ?> شب</b></span>
			<span>میانگین: <b><?php echo esc_html( pz_sv_fa_num(
				number_format( (float) $row['avg_score'], 2 ) ) ); ?> از ۵</b></span>
			<span>زمان ثبت: <b><?php echo esc_html( pz_sv_fa_num(
				pz_fac_to_jalali( $row['created_at'] ) . ' — ' . mb_substr( $row['created_at'], 11, 5 ) ) ); ?></b></span>
		</div>

		<div class="pz-hr-rv-tw">
		<table class="pz-hr-rv-table">
			<thead><tr><th style="width:52px">#</th><th>پرسش</th><th style="width:200px">پاسخ</th></tr></thead>
			<tbody>
			<?php $i = 0; foreach ( $qs as $k => $q ) : $i++;
				$v    = $row[ $k ];
				$text = ( $k === 'q8' )
					? 'در کل ارزیابی شما از مجموعه اقامتگاه «' . $row['place_name'] . '» چیست؟'
					: $q[0];
				?>
				<tr>
					<td><?php echo esc_html( pz_sv_fa_num( $i ) ); ?></td>
					<td><?php echo esc_html( $text ); ?></td>
					<td><?php
						if ( $q[1] === 'stars' ) {
							echo pz_hr_fac_stars_html( (float) $v ); // phpcs:ignore WordPress.Security.EscapeOutput
							if ( ! empty( $labels[ (int) $v ] ) ) {
								echo ' <span class="pz-hr-dim">' . esc_html( $labels[ (int) $v ] ) . '</span>';
							}
						} else {
							echo '<b>' . esc_html( $v !== '' ? $v : '—' ) . '</b>';
						}
					?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( trim( (string) $row['note'] ) !== '' ) : ?>
				<tr>
					<td><?php echo esc_html( pz_sv_fa_num( $i + 1 ) ); ?></td>
					<td>توضیح بیشتر</td>
					<td><?php echo esc_html( $row['note'] ); ?></td>
				</tr>
			<?php endif; ?>
			</tbody>
		</table>
		</div>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۷) زبانه‌ها · پیام · فهرست اماکن · سطل — نسخه ۴.۲.۰
 * ═══════════════════════════════════════════════════ */

/** پیام سبز/قرمز بالای صفحه */
function pz_hr_fac_msg() {
	if ( empty( $GLOBALS['pz_fac_msg'] ) ) return;
	list( $k, $m ) = $GLOBALS['pz_fac_msg'];
	printf( '<div class="pz-hr-alert %1$s anim">%2$s %3$s</div>',
		esc_attr( $k === 'ok' ? 'ok' : 'err' ),
		pz_icon( $k === 'ok' ? 'check' : 'warn', 15 ),   // phpcs:ignore WordPress.Security.EscapeOutput
		esc_html( $m ) );
}

/** نوار سه زبانه */
function pz_hr_fac_tabs( $on ) {

	$base = add_query_arg( 'view', 'fac', pz_hr_page_url() );
	$n_tr = function_exists( 'pz_fac_trash_count' ) ? pz_fac_trash_count() : 0;
	$st   = pz_hr_fac_stats();
	$np   = 0;
	if ( pz_fac_table_exists( 'place' ) ) {
		global $wpdb;
		$tl = pz_fac_table( 'place' );
		$np = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tl} WHERE active = 1" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	$tabs = [
		'list'   => [ 'ارزیابی‌ها', $st['n'], '' ],
		/* 📊 ۶.۱۱.۰ — «مثل هتل کربلا جزئیات بزار، کی چی زده» */
		'stats'  => [ '📊 آمار تفصیلی', $st['n'], 'stats' ],
		'places' => [ 'اماکن',      $np,      'places' ],
		'trash'  => [ '♻️ سطل بازیافت', $n_tr, 'trash' ],
	];
	?>
	<div class="pzh-car-tabs">
		<?php foreach ( $tabs as $k => $v ) :
			$url = $v[2] ? add_query_arg( 't', $v[2], $base ) : $base; ?>
			<a class="pzh-car-tab<?php echo $on === $k ? ' on' : ''; ?>"
			   href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $v[0] ); ?>
			   <span>(<?php echo esc_html( pz_sv_fa_num( (int) $v[1] ) ); ?>)</span></a>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * 📊 ماتریس «چه کسی به هر پرسش چه داد» — نسخه ۶.۱۱.۰
 *
 * خواستهٔ کارفرما (۵ مهر): «مثل هتل کربلا جزئیات بزار و همه چی رو نشون بده،
 * کی چی زده».
 *
 * خروجی برای هر پرسش:
 *   [ 'text' => متن پرسش, 'type' => stars|yesno|select, 'n' => تعداد پاسخ,
 *     'avg' => میانگین (فقط ستاره‌ای),
 *     'buckets' => [ مقدار => [ ردیف‌های افراد ] ] ]
 *
 * 🔴 گزینه‌های بی‌پاسخ هم با تعداد صفر می‌آیند تا جدول کامل باشد
 *    (مثل کربلا؛ وگرنه معلوم نمی‌شود کدام گزینه را کسی نزده).
 *
 * @param int $prov  فیلتر استان (۰ = همه)
 * @param int $place فیلتر اقامتگاه (۰ = همه)
 */
function pz_hr_fac_matrix( $prov = 0, $place = 0 ) {

	global $wpdb;

	$qs  = pz_fac_questions();
	$out = [];

	foreach ( $qs as $k => $q ) {
		$buckets = [];

		if ( $q[1] === 'stars' ) {
			for ( $s = 5; $s >= 1; $s-- ) $buckets[ (string) $s ] = [];
		} elseif ( $q[1] === 'yesno' ) {
			$buckets['بله'] = []; $buckets['خیر'] = [];
		} else {
			foreach ( (array) $q[2] as $opt ) $buckets[ $opt ] = [];
		}

		$out[ $k ] = [
			'text'    => $q[0],
			'type'    => $q[1],
			'n'       => 0,
			'sum'     => 0,
			'avg'     => 0,
			'buckets' => $buckets,
		];
	}

	if ( ! pz_fac_table_exists( 'eval' ) ) return $out;

	$t     = pz_fac_table( 'eval' );
	$where = [ '1=1' ];
	$args  = [];

	if ( $place ) { $where[] = 'place_id = %d'; $args[] = (int) $place; }
	elseif ( $prov ) { $where[] = 'prov_id = %d'; $args[] = (int) $prov; }

	$w   = implode( ' AND ', $where );
	$sql = "SELECT * FROM {$t} WHERE {$w} ORDER BY created_at DESC";

	$rows = (array) ( $args                                  // phpcs:ignore WordPress.DB.PreparedSQL
		? $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A )
		: $wpdb->get_results( $sql, ARRAY_A ) );

	foreach ( $rows as $r ) {

		$person = [
			'id'    => (int) $r['id'],
			'name'  => (string) $r['full_name'],
			'nid'   => (string) $r['nid'],
			'mobile'=> (string) $r['mobile'],
			'unit'  => (string) $r['unit'],
			'place' => (string) $r['place_name'],
			'prov'  => (string) $r['prov_name'],
			'ip'    => (string) ( $r['ip'] ?? '' ),
			'date'  => (string) $r['created_at'],
		];

		foreach ( $qs as $k => $q ) {

			$v = $r[ $k ] ?? '';

			if ( $q[1] === 'stars' ) {
				$v = (int) $v;
				if ( $v < 1 || $v > 5 ) continue;        // بی‌پاسخ
				$out[ $k ]['sum'] += $v;
				$key = (string) $v;
			} else {
				$v = trim( (string) $v );
				if ( $v === '' ) continue;
				$key = $v;
			}

			if ( ! isset( $out[ $k ]['buckets'][ $key ] ) ) {
				/* گزینه‌ای که در فهرست امروز نیست ولی در دیتابیس هست
				   (مثلاً گزینه‌ای که بعداً حذف شده) — گم نشود. */
				$out[ $k ]['buckets'][ $key ] = [];
			}

			$out[ $k ]['buckets'][ $key ][] = $person;
			$out[ $k ]['n']++;
		}
	}

	foreach ( $out as $k => $q ) {
		if ( $q['type'] === 'stars' && $q['n'] ) {
			$out[ $k ]['avg'] = round( $q['sum'] / $q['n'], 2 );
		}
	}

	return $out;
}


/**
 * 📊 نمای «آمار تفصیلی» نظرسنجی اماکن — نسخه ۶.۱۱.۰
 *
 * دقیقاً همان چیدمان نظرسنجی هتل کربلا: برای هر پرسش، شکست پاسخ‌ها با
 * تعداد · درصد · نمودار، و دکمهٔ «مشاهده» که **نام و مشخصات کسانی که
 * همان پاسخ را داده‌اند** باز می‌کند.
 */
function pz_hr_view_fac_stats() {

	// phpcs:ignore WordPress.Security.NonceVerification
	$g     = wp_unslash( $_GET );
	$prov  = (int) ( $g['prov'] ?? 0 );
	$place = (int) ( $g['place'] ?? 0 );

	$m      = pz_hr_fac_matrix( $prov, $place );
	$labels = function_exists( 'pz_fac_star_labels' ) ? pz_fac_star_labels() : [];
	$stats  = pz_hr_fac_stats( [ 'prov' => $prov, 'place' => $place ] );
	$base   = add_query_arg( [ 'view' => 'fac', 't' => 'stats' ], pz_hr_page_url() );
	?>

	<?php echo function_exists( 'pz_hr_svc_back_link' )
		? pz_hr_svc_back_link()
		: pz_back_link( pz_hr_page_url(), 'بازگشت به کارتابل' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'trend', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> آمار تفصیلی نظرسنجی اماکن</h2>
		<p class="pz-hr-sub">به هر پرسش چند نفر چه پاسخی داده‌اند — با نام و مشخصات هر نفر.</p>

		<?php pz_hr_fac_msg(); ?>
		<?php pz_hr_fac_tabs( 'stats' ); ?>

		<div class="pzh-car-cards">
			<div class="pzh-car-card"><b><?php echo esc_html( pz_sv_fa_num( $stats['n'] ) ); ?></b>
				<span><?php echo ( $place || $prov ) ? 'ارزیابی این انتخاب' : 'کل ارزیابی‌ها'; ?></span></div>
			<div class="pzh-car-card ok"><b><?php echo esc_html( pz_sv_fa_num( $stats['places'] ) ); ?></b>
				<span>اقامتگاه ارزیابی‌شده</span></div>
			<div class="pzh-car-card wait"><b><?php echo esc_html( pz_sv_fa_num( $stats['people'] ) ); ?></b>
				<span>نفر شرکت‌کننده</span></div>
			<div class="pzh-car-card <?php echo $place && $stats['n'] ? 'avg' : 'none'; ?>"><b><?php
				echo esc_html( $place && $stats['n']
					? pz_sv_fa_num( number_format( $stats['avg'], 2 ) ) : '—' ); ?></b>
				<span>میانگین اقامتگاه</span></div>
		</div>

		<?php /* ── فیلتر استان و اقامتگاه (مثل زبانهٔ ارزیابی‌ها) ── */ ?>
		<form class="pzh-sv-sort pzh-car-find no-print" method="get"
		      action="<?php echo esc_url( pz_hr_page_url() ); ?>">
			<input type="hidden" name="view" value="fac">
			<input type="hidden" name="t" value="stats">

			<?php /* 🔴 اصلاح ۶.۱۲.۱ — کلیدهای آرایه اینجا prov_id/prov_name و
			        place_id/place_name هستند، نه id/name. نسخهٔ ۶.۱۱.۰ اشتباه
			        نوشته بود و وردپرس «Undefined array key» را **داخل خود
			        کشویی** چاپ می‌کرد. حالا دقیقاً مثل زبانهٔ «ارزیابی‌ها». */ ?>
			<label>استان
				<select name="prov" onchange="this.form.submit()">
					<option value="">همهٔ استان‌ها</option>
					<?php foreach ( pz_hr_fac_provs_used() as $p ) : ?>
						<option value="<?php echo (int) $p['prov_id']; ?>"
							<?php selected( $prov, (int) $p['prov_id'] ); ?>><?php
							echo esc_html( $p['prov_name'] . ' (' . pz_sv_fa_num( $p['n'] ) . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>اقامتگاه
				<select name="place" onchange="this.form.submit()" <?php disabled( ! $prov ); ?>>
					<option value="">
						<?php echo $prov ? 'همهٔ اقامتگاه‌های این استان' : 'اول استان را انتخاب کنید'; ?></option>
					<?php foreach ( pz_hr_fac_places_used( $prov ) as $pl ) : ?>
						<option value="<?php echo (int) $pl['place_id']; ?>"
							<?php selected( $place, (int) $pl['place_id'] ); ?>><?php
							echo esc_html( $pl['place_name'] . ' (' . pz_sv_fa_num( $pl['n'] ) . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<?php if ( $prov || $place ) : ?>
				<a class="pz-hr-minibtn" href="<?php echo esc_url( $base ); ?>">پاک کردن فیلتر</a>
			<?php endif; ?>

			<button type="button" class="pz-hr-minibtn" id="pzhSvAll"
			        data-state="closed">باز کردن همهٔ جزئیات</button>
			<button type="button" class="pz-hr-minibtn" onclick="window.print()">🖨 چاپ</button>
		</form>

		<?php if ( ! $stats['n'] ) : ?>
			<p class="pz-hr-empty">هنوز هیچ ارزیابی‌ای با این فیلتر ثبت نشده است.</p>
		<?php else : ?>

			<?php $qn = 0; foreach ( $m as $qk => $q ) : $qn++;
				$cls = 'none';
				if ( $q['type'] === 'stars' ) {
					$cls = $q['avg'] >= 4 ? 'ok' : ( $q['avg'] >= 3 ? 'wait' : 'bad' );
				}
				?>
				<div class="pzh-sv-q">
					<div class="pzh-sv-q-h">
						<span class="pzh-sv-q-n"><?php echo esc_html( pz_sv_fa_num( $qn ) ); ?></span>
						<b><?php echo esc_html( $q['text'] ); ?></b>
						<span class="pzh-sv-q-avg <?php echo esc_attr( $cls ); ?>">
							<?php if ( $q['type'] === 'stars' ) : ?>
								<?php echo esc_html( pz_sv_fa_num( number_format( $q['avg'], 2 ) ) ); ?> ★
							<?php else : ?>
								<?php echo esc_html( pz_sv_fa_num( $q['n'] ) ); ?> پاسخ
							<?php endif; ?>
						</span>
					</div>

					<div class="pzh-sv-tbl">
					<table>
						<thead><tr>
							<th style="width:210px">پاسخ</th>
							<th style="width:80px">تعداد</th>
							<th style="width:90px">درصد</th>
							<th>نمودار</th>
							<th style="width:120px" class="no-print">جزئیات</th>
						</tr></thead>
						<tbody>
						<?php foreach ( $q['buckets'] as $val => $people ) :
							$c   = count( $people );
							$pct = $q['n'] ? (int) round( $c / $q['n'] * 100 ) : 0;
							$rid = 'pzfd-' . esc_attr( $qk ) . '-' . md5( (string) $val );
							$sv  = ( $q['type'] === 'stars' ) ? (int) $val : 0;
							?>
							<tr>
								<td>
									<?php if ( $q['type'] === 'stars' ) : ?>
										<b><?php echo esc_html( pz_sv_fa_num( $sv ) ); ?> ★</b>
										<?php if ( ! empty( $labels[ $sv ] ) ) : ?>
											<span class="pz-hr-dim sm"><?php
												echo esc_html( $labels[ $sv ] ); ?></span>
										<?php endif; ?>
									<?php else : ?>
										<b><?php echo esc_html( $val ); ?></b>
									<?php endif; ?>
								</td>
								<td><b><?php echo esc_html( pz_sv_fa_num( $c ) ); ?></b></td>
								<td><?php echo esc_html( pz_sv_fa_num( $pct ) ); ?>٪</td>
								<td>
									<div class="pzh-sv-meter s<?php echo esc_attr( (string) ( $sv ?: 3 ) ); ?>">
										<i style="width:<?php echo esc_attr( (string) $pct ); ?>%"></i>
									</div>
								</td>
								<td class="no-print">
									<?php if ( $c ) : ?>
										<button type="button" class="pz-hr-minibtn pzh-sv-toggle"
										        data-target="<?php echo esc_attr( $rid ); ?>"
										        aria-expanded="false"
										        aria-controls="<?php echo esc_attr( $rid ); ?>">
											مشاهده (<?php echo esc_html( (string) $c ); ?>)
										</button>
									<?php else : ?>
										<span class="pz-hr-dim">—</span>
									<?php endif; ?>
								</td>
							</tr>

							<?php if ( $c ) : ?>
								<tr id="<?php echo esc_attr( $rid ); ?>" class="pzh-sv-detail" hidden>
									<td colspan="5">
										<div class="pzh-sv-detail-h">
											<?php if ( $q['type'] === 'stars' ) : ?>
												افرادی که <b><?php echo esc_html( pz_sv_fa_num( $sv ) ); ?> ستاره</b>
												<?php if ( ! empty( $labels[ $sv ] ) ) : ?>
													(<?php echo esc_html( $labels[ $sv ] ); ?>)
												<?php endif; ?>
												داده‌اند
											<?php else : ?>
												افرادی که پاسخ <b><?php echo esc_html( $val ); ?></b> داده‌اند
											<?php endif; ?>
											— <?php echo esc_html( pz_sv_fa_num( $c ) ); ?> مورد
										</div>

										<div class="pzh-sv-tbl inner">
										<table>
											<thead><tr>
												<th style="width:42px">#</th>
												<th>نام و نام خانوادگی</th>
												<th style="width:115px">کد ملی</th>
												<th style="width:120px">شمارهٔ تماس</th>
												<th>اقامتگاه</th>
												<th style="width:120px">آی‌پی</th>
												<th style="width:120px">تاریخ ثبت</th>
												<th style="width:86px" class="no-print">پرونده</th>
											</tr></thead>
											<tbody>
											<?php foreach ( $people as $pi => $pp ) : ?>
												<tr>
													<td><?php echo esc_html( pz_sv_fa_num( $pi + 1 ) ); ?></td>
													<td><b><?php echo esc_html( $pp['name'] ?: 'نامشخص' ); ?></b>
														<?php if ( $pp['unit'] ) : ?>
															<span class="pz-hr-dim sm"><?php
																echo esc_html( $pp['unit'] ); ?></span>
														<?php endif; ?></td>
													<td dir="ltr" class="mono"><?php
														echo esc_html( $pp['nid'] ?: '—' ); ?></td>
													<td dir="ltr" class="mono"><?php
														echo esc_html( $pp['mobile'] ?: '—' ); ?></td>
													<td><?php echo esc_html( $pp['place'] ); ?>
														<span class="pz-hr-dim sm"><?php
															echo esc_html( $pp['prov'] ); ?></span></td>
													<td dir="ltr" class="mono" style="font-size:12px"><?php
														echo esc_html( $pp['ip'] ?: '—' ); ?></td>
													<td dir="ltr" class="mono"><?php
														echo esc_html( pz_fac_to_jalali( $pp['date'] ) ); ?></td>
													<td class="no-print">
														<a class="pz-hr-minibtn sm" href="<?php
															echo esc_url( add_query_arg(
																[ 'view' => 'fac', 'fid' => $pp['id'] ],
																pz_hr_page_url() ) ); ?>">جزئیات</a>
													</td>
												</tr>
											<?php endforeach; ?>
											</tbody>
										</table>
										</div>
									</td>
								</tr>
							<?php endif; ?>
						<?php endforeach; ?>
						</tbody>
					</table>
					</div>
				</div>
			<?php endforeach; ?>

		<?php endif; ?>
	</div>

	<?php /* باز و بستهٔ جزئیات — همان رفتار نظرسنجی کربلا (بدون جی‌کوئری) */ ?>
	<script>
	(function(){
		var btns = document.querySelectorAll('.pzh-sv-toggle');
		if (!btns.length) return;

		/* 🔴 نام عمداً با نسخهٔ نظرسنجی کربلا یکی نیست؛ نگهبان «تعریف
		   تکراری» (باگ ۴۴) دو تابع هم‌نام را — حتی جاوااسکریپت — خطا می‌گیرد. */
		function pzFacSetOpen(btn, open){
			var row = document.getElementById(btn.dataset.target);
			if (!row) return;
			row.hidden = !open;
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			btn.classList.toggle('on', open);
			var n = btn.textContent.replace(/[^\d]/g, '');
			btn.textContent = (open ? 'بستن' : 'مشاهده') + ' (' + n + ')';
		}

		btns.forEach(function(b){
			b.addEventListener('click', function(){
				pzFacSetOpen(b, b.getAttribute('aria-expanded') !== 'true');
			});
		});

		var all = document.getElementById('pzhSvAll');
		if (all) {
			all.addEventListener('click', function(){
				var open = all.dataset.state !== 'open';
				btns.forEach(function(b){ pzFacSetOpen(b, open); });
				all.dataset.state = open ? 'open' : 'closed';
				all.textContent = open ? 'بستن همهٔ جزئیات' : 'باز کردن همهٔ جزئیات';
			});
		}

		/* هنگام چاپ همه باز شوند */
		window.addEventListener('beforeprint', function(){
			btns.forEach(function(b){
				var r = document.getElementById(b.dataset.target);
				if (r) { r.dataset.wasHidden = r.hidden ? '1' : '0'; r.hidden = false; }
			});
		});
		window.addEventListener('afterprint', function(){
			btns.forEach(function(b){
				var r = document.getElementById(b.dataset.target);
				if (r && r.dataset.wasHidden === '1') r.hidden = true;
			});
		});
	})();
	</script>
	<?php
}


/**
 * 🗂 فهرست اماکن — همهٔ اقامتگاه‌ها، حتی آن‌ها که هنوز ارزیابی ندارند
 *
 * خواستهٔ کارفرما: «اماکن را لیست کن ولی خالی باشد؛ نمره میانگین،
 * تعداد، استان، اسم هتل و جزئیات داشته باشد.»
 */
function pz_hr_view_fac_places() {

	/* ➕ فرم افزودن */
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( ! empty( $_GET['add'] ) || ! empty( $GLOBALS['pz_fac_keep'] ) ) {
		pz_hr_view_fac_add();
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification
	$g = wp_unslash( $_GET );
	$a = [
		'q'    => sanitize_text_field( $g['q'] ?? '' ),
		'prov' => absint( $g['prov'] ?? 0 ),
		'sort' => sanitize_key( $g['sort'] ?? 'name' ),
		'per'  => absint( $g['per'] ?? 25 ),
		'pg'   => absint( $g['pg'] ?? 1 ),
	];

	$res   = pz_fac_places_stats( $a );
	$provs = function_exists( 'pz_fac_provinces' ) ? pz_fac_provinces() : [];
	$base  = add_query_arg( [ 'view' => 'fac', 't' => 'places' ], pz_hr_page_url() );

	$sorts = [
		'name'  => 'نام اقامتگاه',
		'prov'  => 'استان',
		'most'  => 'بیشترین ارزیابی',
		'best'  => 'بهترین میانگین',
		'worst' => 'ضعیف‌ترین میانگین',
	];

	$keep = array_filter( [
		'view' => 'fac', 't' => 'places',
		'q' => $a['q'], 'prov' => $a['prov'] ?: '',
		'sort' => $a['sort'] !== 'name' ? $a['sort'] : '',
		'per' => $a['per'] !== 25 ? $a['per'] : '',
	] );
	?>
	<?php /* 🔙 ۵.۹.۰ — زیرصفحه‌ها به فهرست نظرسنجی برمی‌گردند */ ?>
	<?php echo pz_back_link( add_query_arg( 'view', 'fac', pz_hr_page_url() ), 'بازگشت به نظرسنجی اماکن' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'building', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> اماکن</h2>
		<p class="pz-hr-sub">همهٔ اقامتگاه‌های فهرست — آن‌هایی که هنوز ارزیابی ندارند هم نشان داده می‌شوند.</p>

		<?php pz_hr_fac_msg(); ?>
		<?php pz_hr_fac_tabs( 'places' ); ?>

		<div class="pzh-car-tools">
			<a class="pz-hr-minibtn" href="<?php echo esc_url( add_query_arg(
				[ 'view' => 'fac', 't' => 'places', 'add' => '1' ], pz_hr_page_url() ) ); ?>"><?php
				echo pz_icon( 'plus', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
			?> افزودن اقامتگاه</a>
		</div>

		<form class="pzh-sv-sort pzh-car-find" method="get" action="<?php echo esc_url( pz_hr_page_url() ); ?>">
			<input type="hidden" name="view" value="fac">
			<input type="hidden" name="t" value="places">

			<label class="pzh-sv-search">جستجو
				<input type="search" name="q" value="<?php echo esc_attr( $a['q'] ); ?>"
				       placeholder="نام اقامتگاه · استان" autocomplete="off">
			</label>

			<label>استان
				<select name="prov" onchange="this.form.submit()">
					<option value="">همهٔ استان‌ها</option>
					<?php foreach ( $provs as $p ) : ?>
						<option value="<?php echo (int) $p['src_id']; ?>"
							<?php selected( $a['prov'], (int) $p['src_id'] ); ?>><?php
							echo esc_html( $p['name'] . ' (' . pz_sv_fa_num( (int) $p['n_places'] ) . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>مرتب‌سازی
				<select name="sort" onchange="this.form.submit()">
					<?php foreach ( $sorts as $k => $v ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"
							<?php selected( $a['sort'], $k ); ?>><?php echo esc_html( $v ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>تعداد در صفحه
				<select name="per" onchange="this.form.submit()">
					<?php foreach ( pz_hr_fac_per_choices() as $opt ) : ?>
						<option value="<?php echo (int) $opt; ?>"
							<?php selected( $res['per'], $opt ); ?>><?php
							echo esc_html( pz_sv_fa_num( $opt ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<button type="submit" class="pz-hr-minibtn"><?php
				echo pz_icon( 'search', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> جستجو</button>

			<?php if ( $a['q'] !== '' || $a['prov'] ) : ?>
				<a class="pz-hr-minibtn" href="<?php echo esc_url( $base ); ?>">پاک کردن</a>
			<?php endif; ?>
		</form>

		<?php if ( ! $res['rows'] ) : ?>
			<div class="pz-hr-rv-empty">فهرست اماکن خالی است — در پیشخوان دکمهٔ «به‌روزرسانی فهرست اماکن از ربات» را بزنید.</div>
		<?php else : ?>

			<?php /* 📄 ۶.۲.۰ — نوار صفحه‌بندی بالا و پایین جدول (مثل سامانهٔ خودرو) */ ?>
			<?php $pz_pg = [
				'base'  => pz_hr_page_url(),
				'keep'  => $keep,
				'pg'    => $res['pg'], 'pages' => $res['pages'],
				'total' => $res['total'], 'per' => $res['per'], 'unit' => 'اقامتگاه',
			]; ?>
			<?php pz_hr_pager( $pz_pg ); ?>

			<div class="pzh-car-wrap">
			<table class="pzh-car-table pzh-fac-tbl pzh-fac-places">
				<thead><tr>
					<th style="width:46px">#</th>
					<?php
					$kp = [ 'view' => 'fac', 't' => 'places' ];
					if ( $a['q'] !== '' )   $kp['q']    = $a['q'];
					if ( $a['prov'] )       $kp['prov'] = $a['prov'];
					if ( $a['per'] !== 25 ) $kp['per']  = $a['per'];
					pz_hr_fac_th( 'اسم اقامتگاه', 'name', $kp, $a['sort'] );
					pz_hr_fac_th( 'استان',        'prov', $kp, $a['sort'] );
					pz_hr_fac_th( 'تعداد ارزیابی', 'most', $kp, $a['sort'] );
					pz_hr_fac_th( 'نمرهٔ میانگین', 'best', $kp, $a['sort'], [ 'best', 'worst' ] );
					?>
					<th style="width:100px">کارها</th>
				</tr></thead>
				<tbody>
				<?php $i = ( $res['pg'] - 1 ) * $res['per'];
				foreach ( $res['rows'] as $r ) : $i++;
					$n   = (int) $r['n_eval'];
					$avg = (float) $r['avg_eval'];
					?>
					<tr>
						<td><?php echo esc_html( pz_sv_fa_num( $i ) ); ?></td>
						<td><b><?php echo esc_html( $r['name'] ); ?></b></td>
						<td><?php echo esc_html( $r['prov_name'] ?: '—' ); ?></td>
						<td><?php echo esc_html( pz_sv_fa_num( $n ) ); ?></td>
						<td class="pzh-fac-score"><?php
							echo $n
								? pz_hr_fac_stars_html( $avg )  // phpcs:ignore WordPress.Security.EscapeOutput
								: '<span class="pz-hr-dim">هنوز ارزیابی ندارد</span>';
						?></td>
						<td>
							<?php if ( $n ) : ?>
								<a class="pz-hr-minibtn sm" href="<?php echo esc_url( add_query_arg(
									[ 'view' => 'fac', 'q' => $r['name'] ], pz_hr_page_url() ) ); ?>">جزئیات</a>
							<?php elseif ( (int) $r['src_id'] < 0 ) : ?>
								<?php /* فقط اقامتگاه‌های دستیِ بدون ارزیابی قابل حذف‌اند */ ?>
								<form method="post" class="pz-hr-inline"
								      onsubmit="return confirm('<?php echo esc_js( sprintf(
								      	'اقامتگاه «%s» حذف شود؟', $r['name'] ) ); ?>');">
									<?php wp_nonce_field( 'pz_fac_place_del', 'pz_fac_nonce' ); ?>
									<button type="submit" name="pz_fac_place_del"
									        value="<?php echo (int) $r['src_id']; ?>"
									        class="pz-hr-minibtn sm danger">حذف</button>
								</form>
							<?php else : ?>
								<span class="pz-hr-dim">—</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>

			<?php pz_hr_pager( $pz_pg ); ?>

		<?php endif; ?>
	</div>
	<?php
}

/** ♻️ سطل بازیافت ارزیابی‌ها */
function pz_hr_view_fac_trash() {

	$rows = function_exists( 'pz_fac_trash_rows' ) ? pz_fac_trash_rows() : [];
	?>
	<?php /* 🔙 ۵.۹.۰ — زیرصفحه‌ها به فهرست نظرسنجی برمی‌گردند */ ?>
	<?php echo pz_back_link( add_query_arg( 'view', 'fac', pz_hr_page_url() ), 'بازگشت به نظرسنجی اماکن' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'clock', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> سطل بازیافت ارزیابی‌ها</h2>
		<p class="pz-hr-sub">ارزیابی‌های حذف‌شده تا
			<b><?php echo esc_html( pz_sv_fa_num( PZ_FAC_TRASH_DAYS ) ); ?> روز</b>
			اینجا می‌مانند و قابل برگرداندن‌اند.</p>

		<?php pz_hr_fac_msg(); ?>
		<?php pz_hr_fac_tabs( 'trash' ); ?>

		<?php if ( ! $rows ) : ?>
			<div class="pz-hr-rv-empty">سطل خالی است — چیزی حذف نشده.</div>
		<?php else : ?>
			<div class="pz-hr-rv-tw">
			<table class="pz-hr-rv-table">
				<thead><tr>
					<th style="width:160px">ثبت‌کننده</th>
					<th>اقامتگاه</th>
					<th style="width:120px">استان</th>
					<th style="width:150px">حذف توسط</th>
					<th style="width:140px">زمان حذف</th>
					<th style="width:110px">مهلت</th>
					<th style="width:130px">کار</th>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $r ) :
					$left = pz_fac_trash_days_left( $r['deleted_at'] );
					$done = ! empty( $r['restored_at'] ); ?>
					<tr>
						<td><b><?php echo esc_html( $r['full_name'] ?: $r['nid'] ); ?></b></td>
						<td><?php echo esc_html( $r['place_name'] ); ?></td>
						<td><?php echo esc_html( $r['prov_name'] ); ?></td>
						<td><?php echo esc_html( $r['deleted_by'] ?: '—' ); ?></td>
						<td style="white-space:nowrap"><?php echo esc_html( pz_sv_fa_num(
							pz_fac_to_jalali( $r['deleted_at'] ) . ' — ' . mb_substr( $r['deleted_at'], 11, 5 ) ) ); ?></td>
						<td><?php
							if ( $done ) {
								echo '<span class="pz-hr-rv-st appr">برگردانده شد</span>';
							} elseif ( $left > 0 ) {
								echo '<span class="pz-hr-rv-st sub">' . esc_html( pz_sv_fa_num( $left ) ) . ' روز</span>';
							} else {
								echo '<span class="pz-hr-rv-st ret">منقضی</span>';
							}
						?></td>
						<td>
							<?php if ( ! $done ) : ?>
								<form method="post" style="display:inline"
								      onsubmit="return confirm('<?php echo esc_js( sprintf(
								      	'ارزیابی «%s» برگردانده شود؟', $r['place_name'] ) ); ?>');">
									<?php wp_nonce_field( 'pz_fac_undel_' . (int) $r['id'], 'pz_fac_nonce' ); ?>
									<button type="submit" name="pz_fac_undel" value="<?php echo (int) $r['id']; ?>"
									        class="pz-hr-minibtn sm">♻️ برگرداندن</button>
								</form>
							<?php else : ?>
								<span class="pz-hr-dim">—</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/* ═══════════════════════════════════════════════════
 *  ۸) سرستون‌های قابل کلیک — نسخه ۴.۳.۰
 *
 *  خواستهٔ کارفرما: «بالای جدول وقتی روی استان و اسم اینا بزنه
 *  ترتیب و مرتب‌سازی بشه … دقیق مثل سامانهٔ خودرو».
 *  همان الگوی pz_hr_car_th() — یک تابع، همه‌جای این سامانه.
 * ═══════════════════════════════════════════════════ */

/**
 * @param string $label  عنوان ستون
 * @param string $key    کلید مرتب‌سازی (باید در فهرست سفید باشد)
 * @param array  $keep   پارامترهایی که باید حفظ شوند
 * @param string $cur    مرتب‌سازی فعلی
 * @param array  $pairs  کلیدهای «رفت و برگشتی» → [ asc => key, desc => key ]
 */
function pz_hr_fac_th( $label, $key, $keep, $cur, $pairs = [] ) {

	/* اگر همین ستون فعال است، دفعهٔ بعد جهت برعکس شود */
	$next = $key;
	if ( $pairs ) {
		$next = ( $cur === $pairs[0] ) ? $pairs[1] : $pairs[0];
	}

	$on  = $pairs ? in_array( $cur, $pairs, true ) : ( $cur === $key );
	$ar  = '';
	if ( $on ) {
		$ar = $pairs
			? ( $cur === $pairs[0] ? ' ▲' : ' ▼' )
			: ' ▲';
	}

	$url = add_query_arg( array_merge( $keep, [ 'sort' => $next ] ),
		remove_query_arg( 'pg', pz_hr_page_url() ) );

	printf(
		'<th class="pzh-th-sort%s"><a href="%s" title="%s">%s%s</a></th>',
		$on ? ' on' : '',
		esc_url( $url ),
		esc_attr( 'مرتب‌سازی بر اساس ' . $label ),
		esc_html( $label ),
		esc_html( $ar )
	);
}

/**
 * ➕ فرم افزودن اقامتگاه — نسخه ۴.۴.۰
 */
function pz_hr_view_fac_add() {

	$back  = add_query_arg( [ 'view' => 'fac', 't' => 'places' ], pz_hr_page_url() );
	$provs = function_exists( 'pz_fac_provinces' ) ? pz_fac_provinces() : [];

	/* اگر فهرست استان خالی بود (هیچ امکانی ندارد) باز هم همهٔ استان‌ها را بده */
	if ( ! $provs ) {
		global $wpdb;
		if ( pz_fac_table_exists( 'prov' ) ) {
			$tp    = pz_fac_table( 'prov' );
			$provs = (array) $wpdb->get_results(   // phpcs:ignore WordPress.DB.PreparedSQL
				"SELECT src_id, name, n_places FROM {$tp} ORDER BY name ASC", ARRAY_A );
		}
	}

	$old = $GLOBALS['pz_fac_keep'] ?? [];
	?>
	<a class="pz-hr-crumb" href="<?php echo esc_url( $back ); ?>">
		<?php echo pz_icon( 'list', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به فهرست اماکن</a>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'plus', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> افزودن اقامتگاه</h2>
		<p class="pz-hr-sub">
			اقامتگاهی که در فهرست ربات نیست را اینجا اضافه کنید.
			بعد از ثبت، همان لحظه در کشویی «نظرسنجی اماکن» پنل کارکنان دیده می‌شود.
		</p>

		<?php pz_hr_fac_msg(); ?>

		<?php if ( ! $provs ) : ?>
			<div class="pz-hr-rv-empty">فهرست استان‌ها خالی است — اول در پیشخوان «به‌روزرسانی فهرست اماکن از ربات» را بزنید.</div>
		<?php else : ?>

		<form method="post" class="pzfac-form">
			<?php wp_nonce_field( 'pz_fac_place_add', 'pz_fac_nonce' ); ?>
			<input type="hidden" name="pz_fac_place_add" value="1">

			<div class="pzfac-row">
				<label class="pzfac-f">
					<span>استان <b>*</b></span>
					<select name="prov" required>
						<option value="">— انتخاب کنید —</option>
						<?php foreach ( $provs as $p ) : ?>
							<option value="<?php echo (int) $p['src_id']; ?>"
								<?php selected( (int) ( $old['prov'] ?? 0 ), (int) $p['src_id'] ); ?>><?php
								echo esc_html( $p['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>

				<label class="pzfac-f">
					<span>نام اقامتگاه <b>*</b></span>
					<input type="text" name="pz_name" required maxlength="200"
					       placeholder="مثلاً: مهمانسرای شهید رجایی"
					       value="<?php echo esc_attr( $old['pz_name'] ?? '' ); ?>">
				</label>
			</div>

			<div class="pzfac-row">
				<label class="pzfac-f">
					<span>نام انگلیسی (اختیاری)</span>
					<input type="text" name="pz_en" maxlength="200" dir="ltr"
					       value="<?php echo esc_attr( $old['pz_en'] ?? '' ); ?>">
				</label>

				<label class="pzfac-f">
					<span>نشانی اینترنتی (اختیاری)</span>
					<input type="text" name="pz_url" maxlength="400" dir="ltr" placeholder="https://"
					       value="<?php echo esc_attr( $old['pz_url'] ?? '' ); ?>">
				</label>
			</div>

			<p class="pzfac-hint">
				شناسهٔ این اقامتگاه جدا از ربات نگه داشته می‌شود، پس «به‌روزرسانی فهرست از ربات»
				هیچ‌وقت آن را پاک یا بازنویسی نمی‌کند.
			</p>

			<button type="submit" class="pz-hr-btn">ثبت اقامتگاه</button>
		</form>

		<?php endif; ?>
	</div>
	<?php
}
