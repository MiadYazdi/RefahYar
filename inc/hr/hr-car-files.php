<?php
/**
 * 📎 مدارک و خروجی‌های خودرو — داخل خودِ سایت — نسخه ۳.۳۶.۰
 *
 * متن اصلی کارفرما:
 *   «من پیشخوان کامل میزنم میره تو قسمت وردپرس، من نمیخوام بره …
 *    مدارک هم میزنم بازم میره تو وردپرس … اصلا نمیخوام بره تو وردپرس»
 *
 * 🔴 ایراد طراحی قبلی:
 *   کارتابل مدیر (سمت سایت) با کد ملی وارد می‌شود، نه با حساب
 *   وردپرس. ولی دکمه‌های «مدارک» · «زیپ» · «اکسل» به wp-admin
 *   می‌رفتند. یعنی یا کار نمی‌کردند، یا مدیر را به پیشخوان
 *   وردپرس پرت می‌کردند.
 *
 * ✅ راه‌حل: همان کارها با نشست خودِ سامانه (کد ملی) و روی
 *   آدرس خودِ سایت انجام می‌شوند. پای وردپرس وسط نیست.
 *
 * مسیرها — همه روی صفحهٔ /hr :
 *   ?view=car&docs=ID              نمایش مدارک یک نفر
 *   ?pzhrcar=file&id=ID&slot=SH1   خودِ فایل
 *   ?pzhrcar=xls                   خروجی اکسل رنگی
 *   ?pzhrcar=zipone&id=ID          زیپ یک نفر
 *   ?pzhrcar=zipall&from=1&to=50   زیپ دسته‌ای
 *
 * دسترسی: فقط pz_hr_can_see_car()  (مدیرعامل/منابع انسانی
 * طبق تنظیمات) — هر بار جداگانه بررسی می‌شود.
 *
 * @package RefahYar
 * @since   3.36.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) نشانی‌ها
 * ═══════════════════════════════════════════════════ */

function pz_hr_car_url( $args = [] ) {
	$base = function_exists( 'pz_hr_page_url' ) ? pz_hr_page_url() : home_url( '/hr/' );
	return add_query_arg( $args, $base );
}

/** نشانی نمایش یک مدرک */
function pz_hr_car_doc_url( $reg_id, $slot ) {
	return pz_hr_car_url( [
		'pzhrcar' => 'file',
		'id'      => (int) $reg_id,
		'slot'    => $slot,
		'k'       => wp_create_nonce( 'pz_hr_car_file_' . $reg_id . $slot ),
	] );
}

/** نشانی چرخاندن یک مدرک — نسخه ۳.۴۴.۰ */
function pz_hr_car_rot_url( $reg_id, $slot, $dir ) {
	return pz_hr_car_url( [
		'pzhrcar' => 'rotate',
		'id'      => (int) $reg_id,
		'slot'    => $slot,
		'dir'     => ( $dir === 'l' ? 'l' : 'r' ),
		'docs'    => (int) $reg_id,          /* بعد از چرخش همین‌جا بماند */
		'view'    => 'car',
		'k'       => wp_create_nonce( 'pz_hr_car_rot_' . $reg_id . $slot ),
	] );
}

/** نشانی خروجی‌ها */
function pz_hr_car_dl_url( $what, $args = [] ) {
	return pz_hr_car_url( array_merge( [
		'pzhrcar' => $what,
		'k'       => wp_create_nonce( 'pz_hr_car_dl_' . $what ),
	], $args ) );
}


/* ═══════════════════════════════════════════════════
 *  ۲) نگهبان — قبل از هر خروجی
 * ═══════════════════════════════════════════════════ */

add_action( 'template_redirect', 'pz_hr_car_dispatch', 2 );

function pz_hr_car_dispatch() {

	$what = isset( $_GET['pzhrcar'] ) ? sanitize_key( $_GET['pzhrcar'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $what === '' ) return;

	/* فقط روی صفحهٔ سامانهٔ ارزیابی — تشخیص سه‌لایه (۳.۳۸.۰) */
	if ( ! function_exists( 'pz_idle_on_hr' ) || ! pz_idle_on_hr() ) return;

	/* 🔒 دسترسی — همان قاعدهٔ کارتابل، نه وردپرس */
	if ( ! function_exists( 'pz_hr_can_see_car' ) || ! pz_hr_can_see_car() ) {
		wp_die( 'دسترسی ندارید.', 'خطا', [ 'response' => 403 ] );
	}

	/* 👁 نسخه ۳.۶۴.۰ — دسترسی «فقط مشاهده»
	 *
	 * دیدن مدارک آزاد است (file)، ولی خروجی اکسل · فایل فشرده ·
	 * چرخاندن تصویر برای مشاهده‌گر بسته است. این نگهبانِ سمت سرور
	 * است؛ پنهان کردن دکمه به‌تنهایی امنیت نیست. */
	if ( function_exists( 'pz_hr_car_can' ) ) {

		$need = [
			'xls'     => 'excel',
			'zipone'  => 'zip',
			'zipall'  => 'zip',
			'rotate'  => 'rotate',
		];

		if ( isset( $need[ $what ] ) && ! pz_hr_car_can( $need[ $what ] ) ) {
			wp_die( 'دسترسی شما «فقط مشاهده» است؛ اجازهٔ این کار را ندارید.',
				'دسترسی محدود', [ 'response' => 403 ] );
		}
	}

	$key = isset( $_GET['k'] ) ? sanitize_text_field( wp_unslash( $_GET['k'] ) ) : '';
	$id  = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;

	switch ( $what ) {

		case 'file':
			/* 🔴 باگ ۵۳ — نسخه ۳.۳۸.۱
			 *
			 * قبلاً این خط بود:
			 *   $slot = sanitize_key( strtoupper( $_GET['slot'] ) );
			 *
			 * تابع sanitize_key() حروف را **کوچک** می‌کند. پس
			 * SH2 تبدیل می‌شد به sh2، در حالی که نشانهٔ امنیتی
			 * با SH2 ساخته شده بود → همیشه «نشانی منقضی شده».
			 * نتیجه: هیچ مدرکی برای مدیر باز نمی‌شد و عکس‌ها
			 * هم خراب نشان داده می‌شدند.
			 *
			 * ترتیب درست: اول پاک‌سازی، بعد بزرگ کردن حروف.
			 * ضمناً فقط خانه‌های تعریف‌شده پذیرفته می‌شوند.
			 */
			$slot  = isset( $_GET['slot'] )
				? strtoupper( sanitize_key( wp_unslash( $_GET['slot'] ) ) ) : '';
			$valid = array_keys( pz_car_slots() );

			if ( ! in_array( $slot, $valid, true ) ) {
				wp_die( 'این مدرک تعریف نشده است.', 'خطا', [ 'response' => 400 ] );
			}

			if ( ! wp_verify_nonce( $key, 'pz_hr_car_file_' . $id . $slot ) ) {
				wp_die( 'نشانی منقضی شده. صفحه را تازه کنید.', 'خطا', [ 'response' => 403 ] );
			}
			pz_hr_car_send_file( $id, $slot );
			break;

		case 'rotate':
			/* 🔄 نسخه ۳.۴۴.۰ — چرخاندن مدرک توسط مدیر، بدون وردپرس */
			$slot  = isset( $_GET['slot'] )
				? strtoupper( sanitize_key( wp_unslash( $_GET['slot'] ) ) ) : '';
			$valid = array_keys( pz_car_slots() );

			if ( ! in_array( $slot, $valid, true ) ) {
				wp_die( 'این مدرک تعریف نشده است.', 'خطا', [ 'response' => 400 ] );
			}
			if ( ! wp_verify_nonce( $key, 'pz_hr_car_rot_' . $id . $slot ) ) {
				wp_die( 'نشانی منقضی شده. صفحه را تازه کنید.', 'خطا', [ 'response' => 403 ] );
			}

			$dir = ( ( $_GET['dir'] ?? '' ) === 'l' ) ? 'l' : 'r';
			pz_hr_car_rotate_doc( $id, $slot, $dir );
			break;

		case 'xls':
			if ( ! wp_verify_nonce( $key, 'pz_hr_car_dl_xls' ) ) wp_die( 'نشانی منقضی شده.' );
			pz_hr_car_send_xls();
			break;

		case 'zipone':
			if ( ! wp_verify_nonce( $key, 'pz_hr_car_dl_zipone' ) ) wp_die( 'نشانی منقضی شده.' );
			pz_hr_car_send_zip( $id );
			break;

		case 'zipall':
			if ( ! wp_verify_nonce( $key, 'pz_hr_car_dl_zipall' ) ) wp_die( 'نشانی منقضی شده.' );
			pz_hr_car_send_zip( 0 );
			break;
	}
}


/* ═══════════════════════════════════════════════════
 *  🔄 چرخاندن مدرک توسط مدیر — نسخه ۳.۴۴.۰
 *
 *  فایل واقعاً چرخانده می‌شود، پس زیپ و هر نمایشگر دیگری
 *  هم همان تصویر درست را می‌بیند. بعد از کار، به همان
 *  صفحهٔ مدارک برمی‌گردیم با یک پیام.
 * ═══════════════════════════════════════════════════ */

function pz_hr_car_rotate_doc( $reg_id, $slot, $dir ) {

	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_files_cache_clear' ) )  pz_car_files_cache_clear();

	$files = pz_car_files( $reg_id );
	$back  = pz_hr_car_url( [ 'view' => 'car', 'docs' => (int) $reg_id ] );

	if ( empty( $files[ $slot ] ) ) {
		wp_safe_redirect( add_query_arg( 'rot', 'none', $back ) );
		exit;
	}

	$row  = $files[ $slot ];
	$path = pz_car_upload_dir() . '/' . basename( $row->file_path );

	if ( ! function_exists( 'pz_car_img_rotate_file' ) ) {
		wp_safe_redirect( add_query_arg( 'rot', 'no-gd', $back ) );
		exit;
	}

	$res = pz_car_img_rotate_file( $path, $row->mime, $dir );

	if ( $res['ok'] ) {
		clearstatcache( true, $path );
		global $wpdb;
		$wpdb->update( pz_car_table( 'file' ),
			[ 'size_kb' => (int) ceil( filesize( $path ) / 1024 ) ],
			[ 'id' => (int) $row->id ], [ '%d' ], [ '%d' ] );

		if ( function_exists( 'pz_car_log' ) ) {
			pz_car_log( 'rotate', $slot . ' را مدیر چرخاند (' . $dir . ')', '' );
		}
	}

	wp_safe_redirect( add_query_arg( 'rot', $res['ok'] ? 'ok' : $res['why'], $back ) );
	exit;
}


/* ═══════════════════════════════════════════════════
 *  ۳) نمایش یک مدرک
 * ═══════════════════════════════════════════════════ */

function pz_hr_car_send_file( $reg_id, $slot ) {

	$files = pz_car_files( $reg_id );

	if ( empty( $files[ $slot ] ) ) {
		wp_die( 'این مدرک بارگذاری نشده است.', 'یافت نشد', [ 'response' => 404 ] );
	}

	$dir  = pz_car_upload_dir();
	$path = $dir . '/' . basename( $files[ $slot ]->file_path );

	if ( ! file_exists( $path ) ) {
		wp_die( 'فایل روی سرور پیدا نشد.', 'یافت نشد', [ 'response' => 404 ] );
	}

	$ext  = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
	$type = [
		'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
		'gif' => 'image/gif',  'webp' => 'image/webp', 'pdf' => 'application/pdf',
	][ $ext ] ?? 'application/octet-stream';

	nocache_headers();
	/* نسخه ۳.۴۴.۰ — بعد از چرخاندن، مرورگر نباید نسخهٔ قدیمی را
	   از کش بیاورد؛ ETag بر پایهٔ زمان و حجم فایل می‌سازیم. */
	header( 'Cache-Control: no-store, must-revalidate, max-age=0' );
	header( 'ETag: "' . md5( $path . filemtime( $path ) . filesize( $path ) ) . '"' );
	header( 'Content-Type: ' . $type );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Content-Disposition: inline; filename="' . $slot . '.' . $ext . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $path );
	exit;
}


/* ═══════════════════════════════════════════════════
 *  ۴) خروجی اکسل رنگی — همان تابع پیشخوان، بدون وردپرس
 * ═══════════════════════════════════════════════════ */

function pz_hr_car_send_xls() {

	if ( ! function_exists( 'pz_car_report_rows' ) ) wp_die( 'بخش خودرو در دسترس نیست.' );

	$status = isset( $_GET['st'] ) ? sanitize_key( $_GET['st'] ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification

	/* 🔴 نسخه ۳.۳۷.۰ — همهٔ افراد مجاز، نه فقط ثبت‌نام‌کرده‌ها.
	   خواستهٔ کارفرما: «نمایش بده کی تکمیل شده، کی تکمیل نشده،
	   چی مونده». پس دو ستون هم به انتهای اکسل اضافه می‌شود. */
	$rows = function_exists( 'pz_car_people_rows' )
		? pz_car_people_rows( $status )
		: pz_car_report_rows( $status );

	/* 🔍 نسخه ۳.۵۱.۰ — اگر مدیر در کارتابل جستجو کرده باشد،
	   اکسل هم دقیقاً همان نتیجه را می‌دهد، نه کل فهرست را.
	   بدون پارامتر q رفتار مثل قبل است (هیچ تغییری). */
	$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $q !== '' && function_exists( 'pz_hr_car_filter_rows' ) ) {
		$rows = array_values( pz_hr_car_filter_rows( $rows, $q ) );
	}

	$cols = pz_car_report_cols();
	$cols['_state']   = 'وضعیت کلی';
	$cols['_missing'] = 'چه چیزی مانده';
	$docs = array_keys( pz_car_slots() );

	$state_txt = [
		'done'  => 'ثبت نهایی',
		'draft' => 'در حال تکمیل',
		'none'  => 'هنوز وارد سامانه نشده',
	];

	nocache_headers();
	header( 'Content-Type: application/vnd.ms-excel; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="car-report-' . date( 'Y-m-d' ) . '.xls"' );

	echo "\xEF\xBB\xBF";

	$css = 'table{border-collapse:collapse;font-family:Tahoma;font-size:11pt}'
		. 'th{background:#1f6f5f;color:#fff;border:1px solid #14483d;padding:6px 8px;font-weight:bold}'
		. 'td{border:1px solid #cfd8d8;padding:5px 8px}'
		. '.ok{background:#e4f7ee;color:#127a52;font-weight:bold;text-align:center;font-size:14pt}'
		. '.no{background:#fdeaea;color:#c62828;font-weight:bold;text-align:center;font-size:14pt}'
		. '.num{mso-number-format:"\\@"}'
		. '.done{background:#eef7f4}';

	echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="utf-8">';
	echo '<style>' . $css . '</style></head><body><table dir="rtl"><tr>';

	foreach ( $cols as $label ) echo '<th>' . esc_html( $label ) . '</th>';
	echo '</tr>';

	foreach ( $rows as $i => $r ) {

		$fresh = ( (int) ( $r->id ?? 0 ) === 0 );
		$state = $r->_state ?? ( $r->status === 'done' ? 'done' : 'draft' );

		/* برای کسی که هنوز نیامده، ردیف ثبت‌نام وجود ندارد */
		$d = $fresh ? [] : pz_car_row_data( $r, $i + 1, false );

		$d['row']        = $i + 1;
		$d['first_name'] = $r->first_name;
		$d['last_name']  = $r->last_name;
		$d['nid']        = $r->nid;
		$d['mobile']     = $r->mobile;
		$d['unit']       = $r->unit;
		$d['region']     = $r->region;
		$d['_state']     = $state_txt[ $state ] ?? '';
		$d['_missing']   = $fresh ? 'هنوز وارد سامانه نشده'
			: implode( ' · ', (array) ( $r->_missing ?? [] ) );

		echo '<tr class="' . ( $state === 'done' ? 'done' : '' ) . '">';

		foreach ( $cols as $k => $label ) {
			$v = (string) ( $d[ $k ] ?? '' );

			/* افراد نیامده: ستون مدارک همیشه ✘ */
			if ( $fresh && in_array( $k, $docs, true ) ) {
				echo '<td class="no">✘</td>';
				continue;
			}
			if ( in_array( $k, $docs, true ) ) {
				$has = ( $v === 'دارد' );
				echo '<td class="' . ( $has ? 'ok' : 'no' ) . '">' . ( $has ? '✔' : '✘' ) . '</td>';
				continue;
			}
			$cls = in_array( $k, [ 'nid', 'mobile', 'sheba', 'postcode', 'tel',
			                       'shenas_no', 'agency_code' ], true ) ? 'num' : '';
			echo '<td class="' . esc_attr( $cls ) . '">' . esc_html( $v ) . '</td>';
		}
		echo '</tr>';
	}

	echo '</table><p style="font-family:Tahoma;font-size:9pt;color:#666">';
	echo 'سامانه خدمات کارکنان — رفاه‌یار · ';
	echo esc_html( pz_car_fa_num( count( $rows ) ) ) . ' ردیف · ';
	echo esc_html( date_i18n( 'Y/m/d H:i' ) );
	echo '</p></body></html>';
	exit;
}


/* ═══════════════════════════════════════════════════
 *  ۵) زیپ — یک نفر یا دسته‌ای
 * ═══════════════════════════════════════════════════ */

function pz_hr_car_send_zip( $reg_id = 0 ) {

	if ( ! class_exists( 'ZipArchive' ) ) {
		wp_die( 'قابلیت فایل فشرده روی این هاست فعال نیست. با تیم فناوری تماس بگیرید.' );
	}

	global $wpdb;
	$tb = pz_car_table( 'reg' );

	if ( $reg_id ) {
		$rows = array_filter( [ $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$tb} WHERE id = %d", $reg_id ) ) ] );
		$from = 1;
	} else {
		$status = isset( $_GET['st'] ) ? sanitize_key( $_GET['st'] ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification
		$rows   = pz_car_report_rows( $status );

		/* 🔍 نسخه ۳.۵۱.۰ — همان جستجوی کارتابل روی زیپ دسته‌ای */
		$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $q !== '' && function_exists( 'pz_hr_car_filter_rows' ) ) {
			$rows = array_values( pz_hr_car_filter_rows( $rows, $q ) );
		}

		$total  = count( $rows );
		$from   = max( 1, absint( $_GET['from'] ?? 1 ) );   // phpcs:ignore WordPress.Security.NonceVerification
		$to     = absint( $_GET['to'] ?? 0 );               // phpcs:ignore WordPress.Security.NonceVerification
		$to     = $to > 0 ? min( $to, $total ) : $total;
		if ( $from > 1 || $to < $total ) {
			$rows = array_slice( $rows, $from - 1, $to - $from + 1 );
		}
	}

	if ( ! $rows ) wp_die( 'موردی برای دانلود نیست.' );

	@set_time_limit( 600 );
	@ini_set( 'memory_limit', '512M' );

	/* 🔴 باگ ۵۲ — نسخه ۳.۳۷.۱
	 *
	 * خطای مرگبار روی سایت:
	 *   Call to undefined function wp_tempnam()
	 *
	 * چرا؟ wp_tempnam() داخل wp-admin/includes/file.php تعریف
	 * شده و آن فایل فقط در پیشخوان وردپرس بارگذاری می‌شود.
	 * تا وقتی زیپ از مسیر admin-post.php می‌رفت مشکلی نبود؛
	 * ولی در نسخه ۳.۳۶.۰ آن را به خودِ سایت آوردیم و اینجا
	 * دیگر آن فایل بارگذاری نشده است.
	 *
	 * دو لایه: اول فایل را می‌آوریم، اگر باز هم نبود از
	 * tempnam خودِ PHP استفاده می‌کنیم.
	 */
	if ( ! function_exists( 'wp_tempnam' ) ) {
		$inc = ABSPATH . 'wp-admin/includes/file.php';
		if ( file_exists( $inc ) ) require_once $inc;
	}

	$tmp = function_exists( 'wp_tempnam' )
		? wp_tempnam( 'pz-hrcar-' )
		: tempnam( get_temp_dir(), 'pz-hrcar-' );

	if ( ! $tmp ) wp_die( 'ساخت فایل موقت ممکن نشد. با تیم فناوری تماس بگیرید.' );

	$zip = new ZipArchive();

	if ( $zip->open( $tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) {
		wp_die( 'ساخت فایل فشرده ممکن نشد.' );
	}

	if ( $reg_id ) {
		$one = reset( $rows );
		pz_car_zip_person( $zip, $one, '' );
		$name = pz_car_safe_name( $one ) . '.zip';
	} else {
		$cols = pz_car_report_cols();
		$csv  = "\xEF\xBB\xBF" . implode( ',',
			array_map( 'pz_car_csv_cell', array_values( $cols ) ) ) . "\r\n";

		foreach ( $rows as $i => $r ) {
			$d    = pz_car_row_data( $r, $from + $i );
			$line = [];
			foreach ( array_keys( $cols ) as $k ) $line[] = pz_car_csv_cell( $d[ $k ] ?? '' );
			$csv .= implode( ',', $line ) . "\r\n";
			pz_car_zip_person( $zip, $r, pz_car_safe_name( $r ) . '/' );
		}

		$zip->addFromString( 'فهرست-کامل.csv', $csv );
		$name = 'car-' . $from . '-' . ( $from + count( $rows ) - 1 ) . '.zip';
	}

	$zip->close();

	nocache_headers();
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	header( 'Content-Length: ' . filesize( $tmp ) );
	readfile( $tmp );
	@unlink( $tmp );
	exit;
}
