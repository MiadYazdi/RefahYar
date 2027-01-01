<?php
/**
 * 📤 بارگذاری مدرک به‌جای کارمند — نسخه ۳.۷۸.۰
 *
 * متن کارفرما: «بارگذاری مدرک به‌جای کارمند، اینو بزار در کارتابل
 * آقای یزدی فقط».
 *
 * چه کسی؟ با دو تنظیم کنترل می‌شود (نه با نوشتن نام در کد):
 *   ارزیابی ← تنظیمات ← 🔑 دسترسی‌ها ←
 *     · «مدیرعامل بتواند به‌جای کارمند مدرک بارگذاری کند»  (پیش‌فرض روشن)
 *     · «افراد دیگری که اجازهٔ بارگذاری دارند» (کد ملی، هر خط یک نفر)
 *   «فقط مشاهده‌گر»ها (مثل خانم فلاح) هرگز اجازه ندارند.
 *
 * 🛟 دو تصمیم ایمنی که خودم گرفتم (و هر دو قابل برگشت‌اند):
 *   ۱ هر پنج خانهٔ مدرک پشتیبانی می‌شود.
 *   ۲ اگر کارمند قبلاً مدرکی گذاشته باشد، مدیر می‌تواند جایگزین کند؛
 *     ولی فایل قبلی **پاک نمی‌شود** — به پوشهٔ deleted منتقل می‌شود
 *     تا اگر اشتباه شد، برگردانده شود. قبلش هم تأیید مرورگر می‌آید.
 *
 * اعتبارسنجی دقیقاً همان فرم خود کارمند است: حجم (از تنظیمات) ·
 * نوع واقعی فایل · سالم بودن تصویر · چرخش خودکار EXIF.
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/**
 * آیا کاربر فعلیِ کارتابل اجازهٔ بارگذاری مدرک دارد؟
 *
 * @return bool
 */
function pz_hr_car_upload_allowed() {

	if ( ! function_exists( 'pz_hr_current' ) || ! function_exists( 'pz_hr_opt' ) ) return false;

	$me = pz_hr_current();
	if ( ! $me ) return false;

	/* باید اصلاً سامانهٔ خودرو را ببیند */
	if ( ! function_exists( 'pz_hr_can_see_car' ) || ! pz_hr_can_see_car() ) return false;

	/* 👁 مشاهده‌گر هرگز */
	if ( function_exists( 'pz_hr_car_readonly' ) && pz_hr_car_readonly() ) return false;

	/* مدیرعامل، اگر تنظیمش روشن باشد */
	if ( ( $me['role'] ?? '' ) === 'ceo' && pz_hr_opt( 'car_up_ceo' ) ) return true;

	/* افراد نام‌برده در تنظیمات */
	$raw = (string) pz_hr_opt( 'car_uploaders' );
	if ( trim( $raw ) === '' ) return false;

	$fa  = [ '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
	         '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9' ];
	$nid = preg_replace( '/\D/', '', strtr( (string) ( $me['nid'] ?? '' ), $fa ) );
	if ( $nid === '' ) return false;

	foreach ( preg_split( '/[\r\n,؛;]+/', $raw ) as $line ) {
		$one = preg_replace( '/\D/', '', strtr( (string) $line, $fa ) );
		if ( $one !== '' && $one === $nid ) return true;
	}

	return false;
}


/**
 * بارگذاری یک مدرک برای یک پرونده — توسط مدیر
 *
 * @param int    $reg_id شناسهٔ ثبت‌نام
 * @param string $slot   خانهٔ مدرک
 * @param array  $file   یک عضو از $_FILES
 * @param string $by     نام کسی که بارگذاری می‌کند (برای گزارش)
 *
 * @return array [ ok, why, label, replaced ]
 */
function pz_car_admin_upload_doc( $reg_id, $slot, $file, $by = '' ) {

	global $wpdb;

	$reg_id = (int) $reg_id;
	$slot   = strtoupper( sanitize_key( (string) $slot ) );
	$slots  = function_exists( 'pz_car_slots' ) ? pz_car_slots() : [];

	$out = [ 'ok' => false, 'why' => '', 'label' => $slots[ $slot ] ?? '', 'replaced' => false ];

	if ( ! isset( $slots[ $slot ] ) )  { $out['why'] = 'slot';    return $out; }
	if ( ! pz_car_table_exists( 'file' ) ) { $out['why'] = 'notable'; return $out; }

	/* پرونده باید واقعاً وجود داشته باشد */
	$reg = $wpdb->get_row( $wpdb->prepare(
		'SELECT * FROM ' . pz_car_table( 'reg' ) . ' WHERE id = %d', $reg_id
	) );
	if ( ! $reg ) { $out['why'] = 'noreg'; return $out; }

	/* ── فایل ── */
	if ( empty( $file ) || empty( $file['tmp_name'] ) ) { $out['why'] = 'nofile'; return $out; }
	if ( ! empty( $file['error'] ) )                    { $out['why'] = 'uperr';  return $out; }

	/* در آزمون، is_uploaded_file معنی ندارد */
	if ( ! defined( 'PZ_CAR_UPLOAD_TEST' ) && ! is_uploaded_file( $file['tmp_name'] ) ) {
		$out['why'] = 'notup'; return $out;
	}

	/* ── حجم — از همان تنظیمات فرم کارمند ── */
	$max_kb  = ( $slot === 'FI' )
		? (int) pz_car_opt( 'max_fi_kb', 1024 )
		: (int) pz_car_opt( 'max_doc_kb', 2048 );
	$size_kb = (int) ceil( (int) $file['size'] / 1024 );

	if ( $size_kb > $max_kb ) {
		$out['why'] = 'big';
		$out['max'] = $max_kb;
		$out['kb']  = $size_kb;
		return $out;
	}

	/* ── نوع واقعی فایل ── */
	$allowed = [
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
		'image/webp' => 'webp',
		'application/pdf' => 'pdf',
	];

	$info = function_exists( 'wp_check_filetype_and_ext' )
		? wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] ) : [];
	$mime = $info['type'] ?? '';

	if ( ! $mime && function_exists( 'finfo_open' ) ) {
		$fi = finfo_open( FILEINFO_MIME_TYPE );
		if ( $fi ) { $mime = finfo_file( $fi, $file['tmp_name'] ); finfo_close( $fi ); }
	}

	if ( ! isset( $allowed[ $mime ] ) ) { $out['why'] = 'type'; return $out; }

	if ( strpos( $mime, 'image/' ) === 0 && ! @getimagesize( $file['tmp_name'] ) ) {
		$out['why'] = 'broken'; return $out;
	}

	/* ── ذخیره ── */
	$ext   = $allowed[ $mime ];
	$dir   = pz_car_upload_dir();
	$rand  = function_exists( 'wp_generate_password' )
		? wp_generate_password( 8, false, false ) : substr( md5( (string) mt_rand() ), 0, 8 );
	$fname = sprintf( '%d-%s-%s.%s', $reg_id, $slot, $rand, $ext );
	$dest  = $dir . '/' . $fname;

	$moved = defined( 'PZ_CAR_UPLOAD_TEST' )
		? @copy( $file['tmp_name'], $dest )
		: @move_uploaded_file( $file['tmp_name'], $dest );

	if ( ! $moved ) { $out['why'] = 'save'; return $out; }

	@chmod( $dest, 0644 );

	/* چرخش خودکار و کوچک‌سازی — مثل فرم کارمند */
	if ( strpos( $mime, 'image/' ) === 0 && function_exists( 'pz_car_img_autofix' ) ) {
		$fix = pz_car_img_autofix( $dest, $mime );
		if ( ! empty( $fix['changed'] ) ) {
			clearstatcache( true, $dest );
			$size_kb = (int) ceil( filesize( $dest ) / 1024 );
		}
	}

	/* ── ردیف قبلی: جایگزینی با نگه‌داشتن فایل قدیمی در سطل ── */
	$tb  = pz_car_table( 'file' );
	$old = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$tb} WHERE reg_id = %d AND slot = %s", $reg_id, $slot
	) );

	$row = [
		'file_name'   => $slot . '.' . $ext,
		'file_path'   => $fname,
		'mime'        => $mime,
		'size_kb'     => $size_kb,
		'uploaded_at' => current_time( 'mysql' ),
	];

	if ( $old ) {

		/* 🛟 فایل قبلی نابود نمی‌شود — به سطل می‌رود */
		$oldp = $dir . '/' . basename( $old->file_path );
		if ( file_exists( $oldp ) && function_exists( 'pz_car_doc_trash_dir' ) ) {
			$trash = pz_car_doc_trash_dir();
			$name  = gmdate( 'Ymd-His' ) . '-' . ( $reg->nid ?: $reg_id ) . '-' . $slot
				. '-جایگزین-' . basename( $old->file_path );
			if ( ! @rename( $oldp, $trash . '/' . $name ) ) {
				if ( @copy( $oldp, $trash . '/' . $name ) ) @unlink( $oldp );
			}
		}

		$wpdb->update( $tb, $row, [ 'id' => (int) $old->id ],
			[ '%s','%s','%s','%d','%s' ], [ '%d' ] );

		$out['replaced'] = true;

	} else {
		$wpdb->insert( $tb, array_merge( [ 'reg_id' => $reg_id, 'slot' => $slot ], $row ),
			[ '%d','%s','%s','%s','%s','%d','%s' ] );
	}

	/* حافظهٔ موقت تازه شود */
	if ( function_exists( 'pz_car_files_cache_clear' ) )  pz_car_files_cache_clear();
	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();

	if ( function_exists( 'pz_car_log' ) ) {
		pz_car_log( 'upload_admin',
			sprintf( '%s %s%s', $out['label'],
				$out['replaced'] ? 'جایگزین شد' : 'بارگذاری شد',
				$by ? ' — توسط ' . $by : '' ),
			$reg->nid );
	}

	$out['ok'] = true;
	return $out;
}


/**
 * متن فارسی دلیل ناموفق بودن بارگذاری
 */
function pz_car_admin_upload_reason( $r ) {

	$why = is_array( $r ) ? ( $r['why'] ?? '' ) : (string) $r;

	switch ( $why ) {
		case 'slot':    return 'این نوع مدرک تعریف نشده است.';
		case 'notable': return 'جدول مدارک در دسترس نیست.';
		case 'noreg':   return 'این پرونده پیدا نشد.';
		case 'nofile':  return 'فایلی انتخاب نشد.';
		case 'uperr':   return 'خطا در بارگذاری. دوباره تلاش کنید.';
		case 'notup':   return 'فایل معتبر نیست.';
		case 'type':    return 'فقط تصویر (JPG · PNG · WEBP) یا PDF مجاز است.';
		case 'broken':  return 'فایل تصویر سالم نیست.';
		case 'save':    return 'ذخیرهٔ فایل ممکن نشد (دسترسی نوشتن روی پوشهٔ بارگذاری‌ها را بررسی کنید).';
		case 'perm':    return 'شما اجازهٔ بارگذاری مدرک ندارید.';
		case 'nonce':   return 'نشانی منقضی شده. صفحه را تازه کنید.';
		case 'big':
			$kb  = is_array( $r ) ? (int) ( $r['kb'] ?? 0 )  : 0;
			$max = is_array( $r ) ? (int) ( $r['max'] ?? 0 ) : 0;
			return sprintf(
				'حجم فایل %s کیلوبایت است؛ حداکثر مجاز %s کیلوبایت (حدود %s مگابایت).',
				$kb, $max, round( $max / 1024, 1 )
			);
	}

	return 'بارگذاری انجام نشد.';
}
