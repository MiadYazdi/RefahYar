<?php
/**
 * 🔐 ماژول «افراد مجاز هر کارت» — نسخه ۵.۱.۰
 *
 * خواستهٔ کارفرما (۱۲ مهر ۱۴۰۵):
 *   «می‌خواهم توی ماژولم افراد مجاز داشته باشم، ولی افراد مجازم از توی لیست
 *    کاربران سازمان تعیین بشه. یعنی من اکسل وارد می‌کنم، بره ببینه توی لیست
 *    کاربران سازمان هست، دسترسی اون کارت رو بهش بده — و این رو برای همهٔ
 *    کارت‌های به‌وجودآمده و خواهد‌آمد ایجاد کن.»
 *
 * ایدهٔ معماری:
 *   یک ماژول، چند سامانه. هر «کارت» یک سرویس است با **جدول جدای خودش**.
 *   ثبت سرویس تازه = یک ردیف در فیلتر `pz_access_services` و تمام؛
 *   جدول، صفحهٔ مدیریت، درون‌ریزی اکسل و بررسی دسترسی خودکار ساخته می‌شوند.
 *
 * 🔴 قانون طلایی: هیچ‌کس نمی‌تواند مجاز شود مگر اینکه از قبل در
 *    «فهرست کارکنان سازمان» (wp_pz_people) باشد.
 *
 * @package RefahYar
 * @since   5.1.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! defined( 'PZ_ACC_DB_VERSION' ) ) define( 'PZ_ACC_DB_VERSION', 1 );


/* ═══════════════════════════════════════════════════
 *  ۱) فهرست سرویس‌ها (کارت‌ها)
 * ═══════════════════════════════════════════════════ */

/**
 * هر کارت پنل یک سرویس است.
 *
 * برای افزودن کارت تازه در آینده فقط این را در functions بنویس:
 *
 *   add_filter( 'pz_access_services', function ( $s ) {
 *       $s['tour'] = [ 'label' => 'تور و سفر', 'table' => 'pz_acc_tour',
 *                      'all_option' => 'pz_tour_access_all' ];
 *       return $s;
 *   } );
 *
 * و تمام: جدول، زبانهٔ مدیریت، درون‌ریزی اکسل و تابع بررسی آماده‌اند.
 */
function pz_acc_services() {

	$svc = [
		'fac' => [
			'label'      => 'نظرسنجی اماکن',
			'table'      => 'pz_fac_person',          // جدول جدای خودش
			'all_option' => 'pz_fac_access_all',      // کلید «همه مجازند»
			'all_default'=> 1,
			'desc'       => 'کارت ارزیابی اقامتگاه در پنل خدمات کارکنان',
		],
		'car' => [
			'label'      => 'خرید خودرو',
			'table'      => 'pz_car_person',          // جدول قدیمی و پراستفادهٔ خودرو
			'all_option' => '',                        // هیچ‌وقت «همه» نمی‌شود
			'all_default'=> 0,
			'legacy'     => true,                      // ستون‌های بیشتری دارد
			'desc'       => 'کارت خرید خودرو — همان فهرست «افراد مجاز» سامانهٔ خودرو',
		],
	];

	return apply_filters( 'pz_access_services', $svc );
}

/** یک سرویس را بگیر */
function pz_acc_service( $svc ) {
	$all = pz_acc_services();
	return $all[ $svc ] ?? null;
}

/** نام کامل جدول یک سرویس */
function pz_acc_table( $svc ) {
	global $wpdb;
	$s = pz_acc_service( $svc );
	if ( ! $s ) return '';
	return $wpdb->prefix . $s['table'];
}

/** جدول هست؟ */
function pz_acc_table_exists( $svc ) {
	global $wpdb;
	$tb = pz_acc_table( $svc );
	if ( ! $tb ) return false;
	return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tb ) ) === $tb;
}

/**
 * جدول هر سرویس تازه خودکار ساخته می‌شود.
 *
 * سرویس‌های قدیمی (legacy) دست‌نخورده می‌مانند — جدولشان از قبل هست.
 */
function pz_acc_ready() {

	static $done = false;
	if ( $done ) return;
	$done = true;

	global $wpdb;
	/* 🛡 ۵.۱.۰ — به‌جای require خام: اگر dbDelta نبود و فایلش هم نبود،
	   بی‌صدا رد می‌شویم (در محیط آزمون و CLI خطای مرگبار نمی‌دهیم). */
	if ( ! function_exists( 'dbDelta' ) ) {
		$up = ABSPATH . 'wp-admin/includes/upgrade.php';
		if ( is_string( ABSPATH ) && file_exists( $up ) ) require_once $up;
	}
	if ( ! function_exists( 'dbDelta' ) ) return;
	$c = $wpdb->get_charset_collate();

	foreach ( pz_acc_services() as $key => $s ) {

		if ( ! empty( $s['legacy'] ) ) continue;       // جدول خودش را دارد
		if ( pz_acc_table_exists( $key ) )  continue;

		$tb = pz_acc_table( $key );

		dbDelta( "CREATE TABLE {$tb} (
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
	}

	update_option( 'pz_acc_db_version', PZ_ACC_DB_VERSION );
}

add_action( 'init', 'pz_acc_ready', 6 );


/* ═══════════════════════════════════════════════════
 *  ۲) بررسی دسترسی
 * ═══════════════════════════════════════════════════ */

/** کلید «همهٔ واردشدگان مجازند» برای این سرویس روشن است؟ */
function pz_acc_open_all( $svc ) {
 if($svc==='loan' && function_exists('pz_lr_live') && pz_lr_live())return false;
	$s = pz_acc_service( $svc );
	if ( ! $s || empty( $s['all_option'] ) ) return false;
	return (bool) get_option( $s['all_option'], $s['all_default'] ?? 0 );
}

/**
 * آیا این کد ملی به کارت این سرویس دسترسی دارد؟
 *
 * 🔴 دو شرط: ۱ در فهرست کارکنان سازمان باشد  ۲ در فهرست همین سرویس (یا کلید «همه»)
 */
function pz_acc_can( $svc, $nid ) {
 if($svc==='loan' && function_exists('pz_lr_live') && pz_lr_live())return pz_lr_allowed($nid);

	global $wpdb;

	$nid = preg_replace( '/\D/', '', (string) $nid );
	if ( strlen( $nid ) !== 10 ) return false;

	if ( pz_acc_open_all( $svc ) ) return true;

	pz_acc_ready();
	if ( ! pz_acc_table_exists( $svc ) ) return false;

	$tb = pz_acc_table( $svc );

	return (bool) $wpdb->get_var( $wpdb->prepare(
		"SELECT id FROM {$tb} WHERE nid = %s AND active = 1", $nid ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/** شمار افراد مجاز یک سرویس */
function pz_acc_count( $svc ) {
 if($svc==='loan' && function_exists('pz_lr_live') && pz_lr_live())return count(pz_lr_effective_rows('',PHP_INT_MAX));
	global $wpdb;
	pz_acc_ready();
	if ( ! pz_acc_table_exists( $svc ) ) return 0;
	$tb = pz_acc_table( $svc );
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tb} WHERE active = 1" ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/** ردیف‌های یک سرویس (با جستجو) */
function pz_acc_rows( $svc, $q = '', $limit = 300 ) {
 if($svc==='loan' && function_exists('pz_lr_live') && pz_lr_live())return pz_lr_effective_rows($q,$limit);

	global $wpdb;
	pz_acc_ready();
	if ( ! pz_acc_table_exists( $svc ) ) return [];

	$tb = pz_acc_table( $svc );
	$q  = trim( (string) $q );

	if ( $q !== '' ) {
		$like = '%' . $wpdb->esc_like( $q ) . '%';
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$tb}
			 WHERE nid LIKE %s OR first_name LIKE %s OR last_name LIKE %s OR mobile LIKE %s
			 ORDER BY last_name ASC LIMIT %d",
			$like, $like, $like, $like, (int) $limit ) );          // phpcs:ignore WordPress.DB.PreparedSQL
	}

	return $wpdb->get_results( $wpdb->prepare(
		"SELECT * FROM {$tb} ORDER BY last_name ASC LIMIT %d", (int) $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}


/* ═══════════════════════════════════════════════════
 *  ۳) افزودن و برداشتن
 * ═══════════════════════════════════════════════════ */

/**
 * افزودن یک کد ملی به فهرست مجاز یک سرویس.
 *
 * 🔴 فقط اگر در «فهرست کارکنان سازمان» باشد.
 *
 * @return array [ ok, code, msg ]  code: added | dup | notfound | invalid
 */
function pz_acc_add( $svc, $nid ) {
 if($svc==='loan' && function_exists('pz_lr_live') && pz_lr_live())return pz_lr_existing_grant($nid);

	global $wpdb;

	$s = pz_acc_service( $svc );
	if ( ! $s ) return [ 'ok' => false, 'code' => 'invalid', 'msg' => 'سرویس ناشناخته.' ];

	$nid = ( $svc === 'insconf' && function_exists( 'pz_insconf_clean_nid' ) )
		? pz_insconf_clean_nid( $nid ) : pz_acc_clean_nid( $nid );

	if ( strlen( $nid ) !== 10 ) {
		return [ 'ok' => false, 'code' => 'invalid', 'msg' => 'کد ملی باید ۱۰ رقم باشد.' ];
	}

	/* ⭐ قانون طلایی — باید در فهرست کارکنان سازمان باشد */
	$p = function_exists( 'pz_people_get' ) ? pz_people_get( $nid ) : null;

	if ( ! $p ) {
		return [
			'ok'   => false,
			'code' => 'notfound',
			'msg'  => 'این کد ملی در فهرست کارکنان سازمان نیست — اول آنجا اضافه‌اش کنید.',
		];
	}

	pz_acc_ready();
	$tb = pz_acc_table( $svc );

	if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tb} WHERE nid = %s", $nid ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL
		return [ 'ok' => false, 'code' => 'dup', 'msg' => 'از قبل در فهرست این کارت هست.' ];
	}

	/* نام و مشخصات از فهرست مرجع برداشته می‌شود، نه از فایل کاربر */
	$row = [
		'nid'        => $nid,
		'first_name' => $p->first_name,
		'last_name'  => $p->last_name,
		'mobile'     => $p->mobile,
		'unit'       => $p->unit,
		'active'     => 1,
		'created_at' => current_time( 'mysql' ),
	];
	$fmt = [ '%s','%s','%s','%s','%s','%d','%s' ];

	/* جدول قدیمی خودرو ستون‌های بیشتری دارد */
	if ( ! empty( $s['legacy'] ) ) {
		$row['emp_code'] = $p->emp_code ?? '';
		$row['region']   = $p->region ?? '';
		$fmt[] = '%s';
		$fmt[] = '%s';
	}

	$wpdb->insert( $tb, $row, $fmt );

	return [ 'ok' => true, 'code' => 'added', 'msg' => 'اضافه شد.' ];
}

/** برداشتن از فهرست مجاز یک سرویس */
function pz_acc_remove( $svc, $id ) {
 if($svc==='loan' && function_exists('pz_lr_live') && pz_lr_live())return pz_lr_existing_revoke($id);
	global $wpdb;
	pz_acc_ready();
	if ( ! pz_acc_table_exists( $svc ) ) return false;
	$row=$wpdb->get_row($wpdb->prepare("SELECT nid FROM ".pz_acc_table($svc)." WHERE id=%d",(int)$id),ARRAY_A);
	if(!$row)return false;
	$nid=preg_replace('/\D/','',(string)($row['nid']??''));
	/* حساب‌های اصلی از حذف در همه کارت‌های HR محافظت می‌شوند (همان حساب‌های محافظت‌شده وام). */
	if($nid && function_exists('pz_lm_protected') && pz_lm_protected($nid))return false;
	return (bool) $wpdb->delete( pz_acc_table( $svc ), [ 'id' => (int) $id ], [ '%d' ] );
}

/** پاک کردن کل فهرست یک سرویس — برای حفظ سوابق و حساب‌های اصلی، در همه کارت‌های HR ممنوع است. */
function pz_acc_clear( $svc ) {
 return 0;
}


/* ═══════════════════════════════════════════════════
 *  ۴) خواندن فایل (اکسل / CSV)
 * ═══════════════════════════════════════════════════ */

/** ارقام فارسی/عربی → انگلیسی و فقط رقم‌ها */
function pz_acc_clean_nid( $raw ) {

	$s = (string) $raw;

	$s = strtr( $s, [
		'۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
		'٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
	] );

	$s = preg_replace( '/\D/', '', $s );

	/* کد ملی‌هایی که صفر اولشان در اکسل افتاده (۹ رقم) */
	if ( strlen( $s ) === 9 && empty($GLOBALS['pz_lr_strict_import']) ) $s = '0' . $s;

	return $s;
}

/**
 * استخراج کد ملی‌ها از متن CSV
 *
 * ستون «کد ملی» را پیدا می‌کند؛ اگر سرستون نبود، هر ستونی که عددِ
 * ۱۰ رقمی دارد به‌کار می‌رود.
 */
function pz_acc_parse_csv( $raw ) {

	if ( strncmp( $raw, "\xEF\xBB\xBF", 3 ) === 0 ) $raw = substr( $raw, 3 );

	$out = [];
	$fh  = fopen( 'php://temp', 'r+' );
	fwrite( $fh, $raw );
	rewind( $fh );

	$col  = -1;
	$head = fgetcsv( $fh, 0, ',', '"', '' );

	if ( $head ) {
		foreach ( $head as $i => $h ) {
			$h = trim( str_replace( [ "\xEF\xBB\xBF", 'ي', 'ك' ], [ '', 'ی', 'ک' ], (string) $h ) );
			if ( $h === 'کد ملی' || $h === 'کدملی' || strtolower( $h ) === 'nid'
			     || strtolower( $h ) === 'code_melli' ) { $col = $i; break; }
		}

		/* سرستون نداشت → خودِ همین سطر هم داده است */
		if ( $col === -1 ) {
			foreach ( $head as $cell ) {
				$n = pz_acc_clean_nid( $cell );
				if ( strlen( $n ) === 10 ) { $out[] = $n; break; }
			}
		}
	}

	while ( ( $r = fgetcsv( $fh, 0, ',', '"', '' ) ) !== false ) {

		if ( $col >= 0 ) {
			if ( ! isset( $r[ $col ] ) ) continue;
			$n = pz_acc_clean_nid( $r[ $col ] );
			if ( strlen( $n ) === 10 ) $out[] = $n;
			continue;
		}

		foreach ( $r as $cell ) {
			$n = pz_acc_clean_nid( $cell );
			if ( strlen( $n ) === 10 ) { $out[] = $n; break; }
		}
	}

	fclose( $fh );

	return $out;
}

/**
 * 📥 ۶.۱۶.۲ — یکدست‌سازی عنوان ستون برای تشخیص سرستون‌های فارسی/انگلیسی
 */
function pz_acc_norm_col( $s ) {
	$s = str_replace( [ "\xEF\xBB\xBF", "\xE2\x80\x8C", 'ي', 'ك', 'ة', '_', '-', '/' ],
		[ '', ' ', 'ی', 'ک', 'ه', ' ', ' ', ' ' ], (string) $s );
	$s = preg_replace( '/\s+/u', ' ', trim( $s ) );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $s, 'UTF-8' ) : strtolower( $s );
}

/**
 * 📥 ۶.۱۶.۲ — پاک‌سازی شماره موبایل برای درون‌ریزی دسته‌جمعی
 */
function pz_acc_clean_mob( $raw ) {
	if ( function_exists( 'pz_car_clean_mobile' ) ) {
		$m = pz_car_clean_mobile( $raw );
		if ( $m ) return $m;
	}
	$s = strtr( (string) $raw, [
		'۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
		'٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
	] );
	$s = preg_replace( '/\D/', '', $s );
	if ( strlen( $s ) === 10 && $s[0] === '9' ) $s = '0' . $s;
	if ( strlen( $s ) === 12 && substr( $s, 0, 2 ) === '98' ) $s = '0' . substr( $s, 2 );
	return $s;
}

/**
 * 📥 ۶.۱۶.۲ — تشخیص ستون‌های فایل اکسل / CSV کارکنان
 *
 * ترتیب بررسی مهم است: «نام و نام خانوادگی» و «نام خانوادگی» باید قبل از «نام»
 * سنجیده شوند تا ستون «نام خانوادگی» به‌اشتباه «نام» شناخته نشود.
 */
function pz_acc_map_headers( $head ) {
	$defs = [
		'nid'        => [ 'کد ملی', 'کدملی', 'شماره ملی', 'nid', 'code melli', 'national id' ],
		'full_name'  => [ 'نام و نام خانوادگی', 'نام کامل', 'full name', 'fullname' ],
		'last_name'  => [ 'نام خانوادگی', 'نامخانوادگی', 'شهرت', 'فامیلی', 'last name', 'lastname', 'lname' ],
		'first_name' => [ 'نام', 'first name', 'firstname', 'fname' ],
		'mobile'     => [ 'شماره تماس', 'شمارهتماس', 'شماره همراه', 'تلفن همراه', 'موبایل', 'شماره موبایل', 'همراه', 'تلفن', 'mobile', 'phone' ],
		'emp_code'   => [ 'کد پرسنلی', 'کدپرسنلی', 'شماره پرسنلی', 'کد کارمندی', 'emp code', 'personnel code' ],
		'unit'       => [ 'محل خدمت', 'محلخدمت', 'واحد سازمانی', 'واحد', 'اداره', 'معاونت', 'unit', 'department' ],
		'region'     => [ 'استان منطقه', 'نام استان', 'شهرستان منطقه', 'استان', 'منطقه', 'شهرستان', 'شهر', 'region', 'province' ],
		'position'   => [ 'سمت', 'عنوان شغلی', 'عنوان سمت', 'شغل', 'position', 'job title' ],
	];
	$map = [];
	foreach ( [ 'exact', 'loose' ] as $pass ) {
		foreach ( (array) $head as $i => $h ) {
			$hn = pz_acc_norm_col( $h );
			if ( $hn === '' || in_array( $i, $map, true ) ) continue;
			foreach ( $defs as $key => $aliases ) {
				if ( isset( $map[ $key ] ) ) continue;
				foreach ( $aliases as $al ) {
					$an  = pz_acc_norm_col( $al );
					$hit = ( $pass === 'exact' )
						? ( $hn === $an )
						: ( $key !== 'first_name' && ( function_exists( 'mb_strpos' )
							? mb_strpos( $hn, $an ) !== false
							: strpos( $hn, $an ) !== false ) );
					if ( $hit ) { $map[ $key ] = $i; break 2; }
				}
			}
		}
	}
	return $map;
}

/**
 * 📥 ۶.۱۶.۲ — تبدیل یک سطر از جدول به آرایهٔ مشخصات کارمند
 */
function pz_acc_row_from_cells( $r, $map ) {
	$d = [
		'nid'        => '',
		'first_name' => '',
		'last_name'  => '',
		'mobile'     => '',
		'emp_code'   => '',
		'unit'       => '',
		'region'     => '',
		'position'   => '',
	];
	if ( isset( $map['nid'] ) ) {
		$d['nid'] = pz_acc_clean_nid( $r[ $map['nid'] ] ?? '' );
		foreach ( [ 'first_name', 'last_name', 'emp_code', 'unit', 'region', 'position' ] as $k ) {
			if ( isset( $map[ $k ] ) ) {
				$d[ $k ] = trim( (string) ( $r[ $map[ $k ] ] ?? '' ) );
			}
		}
		if ( isset( $map['full_name'] ) && $d['first_name'] === '' && $d['last_name'] === '' ) {
			$fn = preg_replace( '/\s+/u', ' ', trim( (string) ( $r[ $map['full_name'] ] ?? '' ) ) );
			if ( $fn !== '' ) {
				$p = explode( ' ', $fn, 2 );
				$d['first_name'] = $p[0];
				$d['last_name']  = $p[1] ?? '';
			}
		}
		if ( isset( $map['mobile'] ) ) {
			$d['mobile'] = pz_acc_clean_mob( $r[ $map['mobile'] ] ?? '' );
		}
		return $d;
	}

	/* اگر سرستون نداشت، کد ملی ۱۰ رقمی و موبایل ۱۱ رقمی را از سلول‌ها پیدا کن */
	foreach ( (array) $r as $cell ) {
		$m = pz_acc_clean_mob( $cell );
		if ( $d['mobile'] === '' && strlen( $m ) === 11 && substr( $m, 0, 2 ) === '09' ) {
			$d['mobile'] = $m;
			continue;
		}
		$n = pz_acc_clean_nid( $cell );
		if ( $d['nid'] === '' && strlen( $n ) === 10 ) {
			$d['nid'] = $n;
		}
	}
	return $d;
}

/**
 * 📥 ۶.۱۶.۲ — خواندن ردیف‌های کامل کارمند از CSV (نام · نام خانوادگی · کد ملی · موبایل · ...)
 */
function pz_acc_parse_csv_rows( $raw ) {
	if ( strncmp( $raw, "\xEF\xBB\xBF", 3 ) === 0 ) $raw = substr( $raw, 3 );
	$delim = ',';
	foreach ( preg_split( '/\r\n|\n|\r/', (string) $raw ) as $candidate ) {
		if ( trim( $candidate ) === '' ) continue;
		$best = [ ',' => substr_count( $candidate, ',' ), ';' => substr_count( $candidate, ';' ), "\t" => substr_count( $candidate, "\t" ) ];
		arsort( $best );
		$top = key( $best );
		if ( $best[ $top ] > 0 ) $delim = $top;
		break;
	}

	$fh = fopen( 'php://temp', 'r+' );
	fwrite( $fh, $raw );
	rewind( $fh );

	$rows = [];
	$head = false;
	while ( ( $candidate = fgetcsv( $fh, 0, $delim, '"', '' ) ) !== false ) {
		$non_empty = false;
		foreach ( (array) $candidate as $cell ) {
			if ( trim( (string) $cell ) !== '' ) { $non_empty = true; break; }
		}
		if ( $non_empty ) { $head = $candidate; break; }
	}
	if ( ! $head ) { fclose( $fh ); return []; }

	$map = pz_acc_map_headers( $head );
	if ( ! isset( $map['nid'] ) ) {
		$first_row = pz_acc_row_from_cells( $head, [] );
		if ( $first_row['nid'] !== '' ) $rows[] = $first_row;
	}

	while ( ( $r = fgetcsv( $fh, 0, $delim, '"', '' ) ) !== false ) {
		$non_empty = false;
		foreach ( $r as $c ) { if ( trim( (string) $c ) !== '' ) { $non_empty = true; break; } }
		if ( ! $non_empty ) continue;
		$rows[] = pz_acc_row_from_cells( $r, $map );
	}
	fclose( $fh );
	return $rows;
}

/**
 * خواندن فایل اکسل (xlsx) بدون هیچ کتابخانهٔ بیرونی
 *
 * xlsx در واقع یک zip است: sharedStrings.xml + sheet1.xml
 */
function pz_acc_zip_read( $path, $want ) {

	/* ۱ اگر افزونهٔ zip سرور روشن است، همان ساده‌تر است */
	if ( class_exists( 'ZipArchive' ) ) {
		$z = new ZipArchive();
		if ( $z->open( $path ) !== true ) return null;
		$out = $z->getFromName( $want );
		$z->close();
		return $out === false ? null : $out;
	}

	/* ۲ 🛡 اگر روشن نبود، خودمان zip را می‌خوانیم تا کارفرما
	   مجبور نشود از هاست چیزی بخواهد. */
	$raw = @file_get_contents( $path );
	if ( ! $raw ) return null;

	/* پایان فهرست مرکزی */
	$eocd = strrpos( $raw, "PK\x05\x06" );
	if ( $eocd === false ) return null;

	$n   = unpack( 'v', substr( $raw, $eocd + 10, 2 ) )[1];   // تعداد فایل‌ها
	$off = unpack( 'V', substr( $raw, $eocd + 16, 4 ) )[1];   // شروع فهرست

	for ( $i = 0; $i < $n; $i++ ) {

		if ( substr( $raw, $off, 4 ) !== "PK\x01\x02" ) return null;

		$method  = unpack( 'v', substr( $raw, $off + 10, 2 ) )[1];
		$csize   = unpack( 'V', substr( $raw, $off + 20, 4 ) )[1];
		$nlen    = unpack( 'v', substr( $raw, $off + 28, 2 ) )[1];
		$elen    = unpack( 'v', substr( $raw, $off + 30, 2 ) )[1];
		$clen    = unpack( 'v', substr( $raw, $off + 32, 2 ) )[1];
		$lho     = unpack( 'V', substr( $raw, $off + 42, 4 ) )[1];
		$name    = substr( $raw, $off + 46, $nlen );

		if ( $name === $want ) {

			$lnlen = unpack( 'v', substr( $raw, $lho + 26, 2 ) )[1];
			$lelen = unpack( 'v', substr( $raw, $lho + 28, 2 ) )[1];
			$data  = substr( $raw, $lho + 30 + $lnlen + $lelen, $csize );

			if ( $method === 0 ) return $data;                 // بدون فشرده‌سازی
			if ( $method === 8 ) return @gzinflate( $data );   // deflate
			return null;
		}

		$off += 46 + $nlen + $elen + $clen;
	}

	return null;
}

function pz_acc_parse_xlsx( $path ) {

	/* رشته‌های مشترک */
	$shared = [];
	$ss     = pz_acc_zip_read( $path, 'xl/sharedStrings.xml' );

	if ( $ss ) {
		if ( preg_match_all( '/<si>(.*?)<\/si>/s', $ss, $m ) ) {
			foreach ( $m[1] as $si ) {
				$txt = '';
				if ( preg_match_all( '/<t[^>]*>(.*?)<\/t>/s', $si, $tm ) ) {
					$txt = implode( '', $tm[1] );
				}
				$shared[] = html_entity_decode( $txt, ENT_QUOTES, 'UTF-8' );
			}
		}
	}

	/* برگهٔ اول */
	$sheet = pz_acc_zip_read( $path, 'xl/worksheets/sheet1.xml' );

	if ( ! $sheet ) return null;

	$out = [];

	/* 🐛 ۵.۱.۰ — ترتیب صفت‌های <c> ثابت نیست؛ اول خود تگ را می‌گیریم
	   بعد صفت t را جدا می‌خوانیم (الگوی یک‌تکه هیچ‌وقت t را نمی‌گرفت). */
	if ( preg_match_all( '/<c\b([^>]*)>(.*?)<\/c>/s', $sheet, $cells, PREG_SET_ORDER ) ) {
		foreach ( $cells as $c ) {
			$attr = $c[1] ?? '';
			$body = $c[2] ?? '';
			$type = preg_match( '/\bt="([^"]+)"/', $attr, $tm ) ? $tm[1] : '';
			$val  = '';

			if ( preg_match( '/<v>(.*?)<\/v>/s', $body, $vm ) ) $val = $vm[1];
			if ( $type === 's' ) $val = $shared[ (int) $val ] ?? '';
			if ( ( $type === 'inlineStr' || $type === 'str' )
			     && preg_match( '/<t[^>]*>(.*?)<\/t>/s', $body, $im ) ) $val = $im[1];
			$val = html_entity_decode( (string) $val, ENT_QUOTES, 'UTF-8' );

			$n = pz_acc_clean_nid( $val );
			if ( strlen( $n ) === 10 ) $out[] = $n;
		}
	}

	return $out;
}

/**
 * 📥 ۶.۱۶.۲ — تبدیل حروف ستون اکسل (A, B, ..., AA) به اندیس صفرپایه
 */
function pz_acc_xlsx_col_idx( $ref ) {
	if ( ! preg_match( '/^([A-Z]+)/i', (string) $ref, $m ) ) return -1;
	$letters = strtoupper( $m[1] );
	$idx     = 0;
	$len     = strlen( $letters );
	for ( $i = 0; $i < $len; $i++ ) {
		$idx = $idx * 26 + ( ord( $letters[ $i ] ) - 64 );
	}
	return $idx - 1;
}

/**
 * 📥 ۶.۱۶.۲ — خواندن ردیف‌های کامل کارمند از اکسل (xlsx) با همهٔ ستون‌ها
 */
function pz_acc_parse_xlsx_rows( $path ) {

	$shared = [];
	$ss     = pz_acc_zip_read( $path, 'xl/sharedStrings.xml' );
	if ( $ss && preg_match_all( '/<si>(.*?)<\/si>/s', $ss, $m ) ) {
		foreach ( $m[1] as $si ) {
			$txt = '';
			if ( preg_match_all( '/<t[^>]*>(.*?)<\/t>/s', $si, $tm ) ) {
				$txt = implode( '', $tm[1] );
			}
			$shared[] = html_entity_decode( $txt, ENT_QUOTES, 'UTF-8' );
		}
	}

	$sheet = pz_acc_zip_read( $path, 'xl/worksheets/sheet1.xml' );
	if ( ! $sheet ) return null;

	$raw_rows = [];
	if ( preg_match_all( '/<row\b[^>]*>(.*?)<\/row>/s', $sheet, $rm ) ) {
		foreach ( $rm[1] as $rxml ) {
			$cells = [];
			$seq   = 0;
			if ( preg_match_all( '/<c\b([^>]*)>(.*?)<\/c>/s', $rxml, $cm, PREG_SET_ORDER ) ) {
				foreach ( $cm as $c ) {
					$attr = $c[1] ?? '';
					$body = $c[2] ?? '';
					$type = preg_match( '/\bt="([^"]+)"/', $attr, $tm ) ? $tm[1] : '';
					$ref  = preg_match( '/\br="([^"]+)"/', $attr, $rf ) ? $rf[1] : '';
					$val  = '';

					if ( preg_match( '/<v>(.*?)<\/v>/s', $body, $vm ) ) $val = $vm[1];
					if ( $type === 's' ) $val = $shared[ (int) $val ] ?? '';
					if ( ( $type === 'inlineStr' || $type === 'str' )
					     && preg_match( '/<t[^>]*>(.*?)<\/t>/s', $body, $im ) ) $val = $im[1];
					$val = html_entity_decode( (string) $val, ENT_QUOTES, 'UTF-8' );

					$cidx = pz_acc_xlsx_col_idx( $ref );
					if ( $cidx < 0 ) $cidx = $seq;
					$cells[ $cidx ] = $val;
					$seq = $cidx + 1;
				}
			}
			if ( $cells ) $raw_rows[] = $cells;
		}
	}

	if ( ! $raw_rows ) {
		$nids = pz_acc_parse_xlsx( $path );
		if ( ! is_array( $nids ) ) return null;
		$out = [];
		foreach ( $nids as $n ) {
			$out[] = [ 'nid' => $n, 'first_name' => '', 'last_name' => '', 'mobile' => '', 'emp_code' => '', 'unit' => '', 'region' => '' ];
		}
		return $out;
	}

	$head = array_shift( $raw_rows );
	$map  = pz_acc_map_headers( $head );
	$rows = [];

	if ( ! isset( $map['nid'] ) ) {
		$first = pz_acc_row_from_cells( $head, [] );
		if ( $first['nid'] !== '' ) $rows[] = $first;
	}
	foreach ( $raw_rows as $r ) {
		$rows[] = pz_acc_row_from_cells( $r, $map );
	}
	return $rows;
}

/**
 * 📥 ۶.۱۶.۲ — خواندن ردیف‌های کامل از فایل بارگذاری‌شده (xlsx / csv / txt)
 */
function pz_acc_parse_file_rows( $file ) {

	if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return [ 'ok' => false, 'msg' => 'فایلی بارگذاری نشد.', 'rows' => [] ];
	}

	$name = strtolower( (string) ( $file['name'] ?? '' ) );

	if ( substr( $name, -5 ) === '.xlsx' ) {
		$rows = pz_acc_parse_xlsx_rows( $file['tmp_name'] );
		if ( $rows === null ) {
			return [
				'ok'   => false,
				'msg'  => 'خواندن فایل اکسل روی این سرور ممکن نشد. در اکسل: File → Save As → CSV UTF-8 و همان را بدهید.',
				'rows' => [],
			];
		}
		return [ 'ok' => true, 'msg' => '', 'rows' => $rows ];
	}

	if ( substr( $name, -4 ) === '.xls' ) {
		return [
			'ok'   => false,
			'msg'  => 'قالب قدیمی xls پشتیبانی نمی‌شود. در اکسل با «CSV UTF-8» ذخیره کنید.',
			'rows' => [],
		];
	}

	$raw  = file_get_contents( $file['tmp_name'] );
	$rows = pz_acc_parse_csv_rows( $raw );
	return [ 'ok' => true, 'msg' => '', 'rows' => $rows ];
}


/* ═══════════════════════════════════════════════════
 *  ۵) درون‌ریزی با گزارش کامل
 * ═══════════════════════════════════════════════════ */

/**
 * فهرست کد ملی‌ها را به سرویس اضافه می‌کند و گزارش می‌دهد.
 *
 * @param string $svc
 * @param array  $nids
 * @param bool   $replace  اول فهرست فعلی پاک شود؟
 *
 * @return array added · dup · notfound · invalid · total + نمونهٔ کد ملی‌های ناموفق
 */
function pz_acc_import_nids( $svc, $nids, $replace = false ) {

	$rep = [
		'total'    => 0,
		'added'    => 0,
		'dup'      => 0,
		'notfound' => 0,
		'invalid'  => 0,
		'bad_list' => [],   // کسانی که در فهرست کارکنان نبودند
		'cleared'  => 0,
	];

	if ($replace) { $rep['invalid']=count((array)$nids);$rep['total']=$rep['invalid'];return $rep; }
	if ( $replace ) $rep['cleared'] = pz_acc_clear( $svc );

	$seen = [];

	foreach ( (array) $nids as $raw ) {

		$nid = ( $svc === 'insconf' && function_exists( 'pz_insconf_clean_nid' ) )
			? pz_insconf_clean_nid( $raw )
			: ( $svc === 'loan' && function_exists( 'pz_lr_clean' ) ? pz_lr_clean( $raw ) : pz_acc_clean_nid( $raw ) );
		$rep['total']++;

		if ( strlen( $nid ) !== 10 ) { $rep['invalid']++; continue; }
		if ( isset( $seen[ $nid ] ) ) { $rep['dup']++; continue; }
		$seen[ $nid ] = 1;

		$r = pz_acc_add( $svc, $nid );

		if ( $r['ok'] ) { $rep['added']++; continue; }

		if ( $r['code'] === 'dup' )      { $rep['dup']++; continue; }
		if ( $r['code'] === 'notfound' ) {
			$rep['notfound']++;
			if ( count( $rep['bad_list'] ) < 50 ) $rep['bad_list'][] = $nid;
			continue;
		}
		$rep['invalid']++;
	}

	return $rep;
}

/**
 * درون‌ریزی از فایل بارگذاری‌شده
 *
 * @return array [ ok, msg, report ]
 */
function pz_acc_import_file( $svc, $file, $replace = false, $auto_people = false ) {
 if(!in_array($svc,['loan','insconf'],true))return pz_acc_import_file_legacy($svc,$file,$replace,$auto_people);
 if ( $svc === 'insconf' ) $auto_people = true; // فهرست CSV همایش، حساب عادی ورود کارکنان را هم آماده می‌کند؛ نه HR و نه سرویس دیگر.
 /* وام و همایش بیمه: شناسهٔ ۹ رقمی را با صفر کامل نکن؛ خطای فهرست نباید به شخص دیگری منتهی شود. */
 $old=$GLOBALS['pz_lr_strict_import']??false;$GLOBALS['pz_lr_strict_import']=true;
 try{return pz_acc_import_file_legacy($svc,$file,$replace,$auto_people);}
 finally{$GLOBALS['pz_lr_strict_import']=$old;}
}
function pz_acc_import_file_legacy( $svc, $file, $replace = false, $auto_people = false ) {
 if($replace)return ['ok'=>false,'msg'=>'جایگزینی کامل فهرست برای حفظ سوابق و حساب‌های اصلی ممنوع است؛ از افزودن یا برداشتن فردی استفاده کنید.','report'=>null];

	if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return [ 'ok' => false, 'msg' => 'فایلی بارگذاری نشد.', 'report' => null ];
	}

	$name = strtolower( (string) ( $file['name'] ?? '' ) );
	$nids = null;
	$prep = null;
	$parsed_rows = [];

	/* فایل کامل را برای همگام‌سازی مشخصات کارت می‌خوانیم؛ تیک «افزودن خودکار» فقط
	   تعیین می‌کند ردیف‌ها وارد فهرست عمومی کارکنان هم بشوند یا نه. */
	if ( function_exists( 'pz_acc_parse_file_rows' ) ) {
		$parsed = pz_acc_parse_file_rows( $file );
		if ( ! $parsed['ok'] ) {
			return [ 'ok' => false, 'msg' => $parsed['msg'], 'report' => null ];
		}
		if ( ! empty( $parsed['rows'] ) ) {
			$parsed_rows = $parsed['rows'];
			if ( $auto_people && function_exists( 'pz_people_import_rows' ) ) {
				$prep = ( $svc === 'insconf' && function_exists( 'pz_insconf_import_missing_people_rows' ) )
					? pz_insconf_import_missing_people_rows( $parsed_rows )
					: pz_people_import_rows( $parsed_rows, false );
			}
			$nids = [];
			foreach ( $parsed_rows as $pr ) {
				if ( ! empty( $pr['nid'] ) ) $nids[] = $pr['nid'];
			}
		}
	}

	if ( $nids === null ) {
		if ( substr( $name, -5 ) === '.xlsx' ) {

			$nids = pz_acc_parse_xlsx( $file['tmp_name'] );

			if ( $nids === null ) {
				return [
					'ok'  => false,
					'msg' => 'خواندن فایل اکسل روی این سرور ممکن نشد. '
					       . 'در اکسل: File → Save As → CSV UTF-8 و همان را بدهید.',
					'report' => null,
				];
			}

		} elseif ( substr( $name, -4 ) === '.xls' ) {

			return [
				'ok'  => false,
				'msg' => 'قالب قدیمی xls پشتیبانی نمی‌شود. در اکسل با «CSV UTF-8» ذخیره کنید.',
				'report' => null,
			];

		} else {
			$raw  = file_get_contents( $file['tmp_name'] );
			$nids = pz_acc_parse_csv( $raw );
		}
	}

	if ( ! $nids ) {
		return [
			'ok'  => false,
			'msg' => 'هیچ کد ملی ۱۰ رقمی در فایل پیدا نشد. '
			       . 'ستونی به نام «کد ملی» بگذارید.',
			'report' => null,
		];
	}

	$rep = pz_acc_import_nids( $svc, $nids, $replace );
	$rep['people_added'] = (int) ( $prep['added'] ?? 0 );
	$rep['people_mobile_updated'] = (int) ( $prep['mobile_updated'] ?? 0 );
	$rep['dup_list']     = $prep['dup_list'] ?? [];
	$rep['warn_nid']     = $prep['warn_nid'] ?? [];

	if ( $svc === 'insconf' && $parsed_rows && function_exists( 'pz_insconf_sync_import_profile_rows' ) ) {
		pz_insconf_sync_import_profile_rows( $parsed_rows );
	}
	/* فهرست‌های قدیمی ممکن است فقط کد ملی داشته باشند؛ هنگام ورود CSV کامل،
	   مشخصات همان افراد مجاز را نیز روی جدول همین سرویس تازه می‌کنیم. */
	$rep['service_profile_updated'] = $parsed_rows
		? pz_acc_sync_service_profiles( $svc, $parsed_rows )
		: 0;

	return [ 'ok' => true, 'msg' => 'درون‌ریزی انجام شد.', 'report' => $rep ];
}

/**
 * همگام‌سازی مشخصات CSV در جدول مجاز همان سرویس؛ عضویت افراد را حذف/اضافه نمی‌کند.
 * ردیف‌های بدون نام عمداً نام را خالی می‌گذارند، اما موبایل معتبر را ثبت می‌کنند.
 */
function pz_acc_sync_service_profiles( $svc, $rows ) {
	global $wpdb;
	if ( ! pz_acc_service( $svc ) || ! pz_acc_table_exists( $svc ) ) return 0;

	$table = pz_acc_table( $svc );
	$seen  = [];
	$count = 0;
	foreach ( (array) $rows as $row ) {
		if ( ! is_array( $row ) ) continue;
		$nid = ( $svc === 'insconf' && function_exists( 'pz_insconf_clean_nid' ) )
			? pz_insconf_clean_nid( $row['nid'] ?? '' )
			: pz_acc_clean_nid( $row['nid'] ?? '' );
		if ( strlen( $nid ) !== 10 || isset( $seen[ $nid ] ) ) continue;
		$seen[ $nid ] = true;

		$mobile = function_exists( 'pz_acc_clean_mob' )
			? pz_acc_clean_mob( $row['mobile'] ?? '' )
			: preg_replace( '/\\D/', '', (string) ( $row['mobile'] ?? '' ) );
		if ( $mobile === '' ) continue;

		$existing_id = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM {$table} WHERE nid = %s AND active = 1 LIMIT 1", $nid
		) ); // phpcs:ignore WordPress.DB.PreparedSQL
		if ( ! $existing_id ) continue;

		$data = [
			'first_name' => sanitize_text_field( (string) ( $row['first_name'] ?? '' ) ),
			'last_name'  => sanitize_text_field( (string) ( $row['last_name'] ?? '' ) ),
			'mobile'     => $mobile,
		];
		$changed = $wpdb->update( $table, $data, [ 'id' => (int) $existing_id ], [ '%s', '%s', '%s' ], [ '%d' ] );
		if ( $changed !== false && $changed > 0 ) $count++;
	}
	return $count;
}


/* ═══════════════════════════════════════════════════
 *  ۶) پل با کد قدیمی
 * ═══════════════════════════════════════════════════ */

/* توابع نسخهٔ ۵.۰.۰ حالا از همین ماژول می‌خوانند */
if ( ! function_exists( 'pz_people_can_fac_acc' ) ) {
	function pz_people_can_fac_acc( $nid ) {
		return pz_acc_can( 'fac', $nid );
	}
}

/**
 * همهٔ کد ملی‌های فعالِ «فهرست کارکنان سازمان»
 *
 * برای دکمهٔ «افزودن همهٔ کارکنان به این کارت» — نسخه ۵.۳.۰
 */
function pz_acc_all_staff_nids() {

	global $wpdb;

	if ( ! function_exists( 'pz_people_table' ) ) return [];

	$tb = pz_people_table( 'people' );
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tb ) ) !== $tb ) return [];

	return (array) $wpdb->get_col( "SELECT nid FROM {$tb} WHERE active = 1" ); // phpcs:ignore WordPress.DB.PreparedSQL
}
