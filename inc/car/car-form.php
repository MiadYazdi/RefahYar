<?php
/**
 * 🚗 سامانه خودرو — پردازش فرم و بارگذاری مدارک
 *
 * پنج مرحله:
 *   ۱ اطلاعات شخصی
 *   ۲ خودرو درخواستی
 *   ۳ بارگذاری مدارک
 *   ۴ پرداخت
 *   ۵ بازبینی نهایی
 *
 * @package RefahYar
 * @since   3.14.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) ذخیرهٔ مرحله ۱ — اطلاعات شخصی
 *
 *  ⚠️ کد ملی و موبایل عمداً خوانده نمی‌شوند.
 *  خواستهٔ کارفرما: «فقط کدملی و شماره تماس قابل
 *  ویرایش نباشه و ثابت باشه»
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_car_save1',        'pz_car_save_step1' );
add_action( 'wp_ajax_nopriv_pz_car_save1', 'pz_car_save_step1' );

function pz_car_save_step1() {

	/* 🔐 ۶.۱۰.۰ — قفل پروفایل (درس ۱۲۰: POST دستی هم بسته شود).
	   ⚠️ عمداً فقط روی فرم خودرو؛ خودِ ذخیرهٔ پروفایل هرگز بسته نمی‌شود
	   وگرنه کاربر در بن‌بست می‌افتد. */
	if ( function_exists( 'pz_gate_ok' ) && ! pz_gate_ok() ) {
		pz_car_err( pz_gate_deny_text() );
	}


	$reg = pz_car_guard();

	$f = function ( $k, $max = 160 ) {
		return mb_substr( sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) ), 0, $max, 'UTF-8' );
	};

	$shenas_no  = preg_replace( '/\D/', '', pz_car_fa_digits( $f( 'shenas_no', 20 ) ) );
	$serial     = $f( 'shenas_serial', 30 );
	$unit       = function_exists( 'pz_region_canon' ) ? pz_region_canon( $f( 'unit' ) ) : $f( 'unit' );
	$region     = function_exists( 'pz_region_canon' ) ? pz_region_canon( $f( 'region' ) ) : $f( 'region' );
	$address    = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['address'] ?? '' ) ), 0, 600, 'UTF-8' );
	$postcode   = preg_replace( '/\D/', '', pz_car_fa_digits( $f( 'postcode', 12 ) ) );
	$ag_name    = $f( 'agency_name' );
	$ag_code    = $f( 'agency_code', 40 );

	/* ── اعتبارسنجی ── */
	if ( $shenas_no === '' ) {
		pz_car_err( 'شماره شناسنامه را وارد کنید.', 'shenas_no' );
	}
	if ( trim( $serial ) === '' ) {
		pz_car_err( 'سریال شناسنامه را وارد کنید.', 'shenas_serial' );
	}
	if ( trim( $unit ) === '' ) {
		pz_car_err( 'محل خدمت را انتخاب کنید.', 'unit' );
	}
	if ( trim( $region ) === '' ) {
		pz_car_err( 'شهرستان یا منطقه را وارد کنید.', 'region' );
	}
	if ( mb_strlen( trim( $address ), 'UTF-8' ) < 10 ) {
		pz_car_err( 'آدرس را کامل‌تر بنویسید.', 'address' );
	}
	if ( strlen( $postcode ) !== 10 ) {
		pz_car_err( 'کد پستی باید دقیقاً 10 رقم باشد.', 'postcode' );
	}

	$data = [
		'shenas_no'     => $shenas_no,
		'shenas_serial' => $serial,
		'unit'          => $unit,
		'region'        => $region,
		'address'       => $address,
		'postcode'      => $postcode,
		'agency_name'   => $ag_name,
		'agency_code'   => $ag_code,
		'step'          => max( 2, (int) $reg->step ),
		'updated_at'    => current_time( 'mysql' ),
	];

	/* ── ذخیرهٔ امن — نسخه ۳.۱۷.۰ ──
	   🔴 نام و نام خانوادگی اینجا **اصلاً** پذیرفته نمی‌شوند.
	   جای آن‌ها صفحهٔ پروفایل است (pz_car_save_profile).

	   این جداسازی خواستهٔ کارفرما بود: «دوتاش رو جدا کن»
	   و هم‌زمان حفرهٔ امنیتی را می‌بندد — چون این مسیر
	   دیگر هیچ راهی برای نوشتن نام ندارد. */
	pz_car_update_reg( $reg->id, $data );

	pz_car_log( 'step1', 'اطلاعات خودرو — مرحله ۱ ذخیره شد', $reg->nid );
	wp_send_json_success( [ 'msg' => 'ذخیره شد.', 'next' => 2 ] );
}


/* ═══════════════════════════════════════════════════
 *  ۲) ذخیرهٔ مرحله ۲ — خودرو درخواستی
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_car_save2',        'pz_car_save_step2' );
add_action( 'wp_ajax_nopriv_pz_car_save2', 'pz_car_save_step2' );

function pz_car_save_step2() {

	/* 🔐 ۶.۱۰.۰ — قفل پروفایل (درس ۱۲۰: POST دستی هم بسته شود).
	   ⚠️ عمداً فقط روی فرم خودرو؛ خودِ ذخیرهٔ پروفایل هرگز بسته نمی‌شود
	   وگرنه کاربر در بن‌بست می‌افتد. */
	if ( function_exists( 'pz_gate_ok' ) && ! pz_gate_ok() ) {
		pz_car_err( pz_gate_deny_text() );
	}


	$reg = pz_car_guard();

	$model = sanitize_text_field( wp_unslash( $_POST['car_model'] ?? '' ) );
	$color = sanitize_text_field( wp_unslash( $_POST['car_color'] ?? '' ) );
	$bank  = sanitize_text_field( wp_unslash( $_POST['bank_name'] ?? '' ) );
	$tcode = preg_replace( '/\D/', '', pz_car_fa_digits( $_POST['tel_code'] ?? '' ) );
	$tno   = preg_replace( '/\D/', '', pz_car_fa_digits( $_POST['tel_no'] ?? '' ) );
	$sheba = pz_car_clean_sheba( wp_unslash( $_POST['sheba'] ?? '' ) );
	$note  = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ), 0, 1000, 'UTF-8' );

	/* ── خودرو باید از فهرست باشد ── */
	$models = pz_car_models();
	if ( $models && ! in_array( $model, $models, true ) ) {
		pz_car_err( 'خودرو را از فهرست انتخاب کنید.', 'car_model' );
	}
	if ( ! $models && trim( $model ) === '' ) {
		pz_car_err( 'خودرو درخواستی را وارد کنید.', 'car_model' );
	}

	$colors = pz_car_colors();
	if ( $colors && ! in_array( $color, $colors, true ) ) {
		pz_car_err( 'رنگ را از فهرست انتخاب کنید.', 'car_color' );
	}

	$banks = pz_car_banks();
	if ( $banks && ! in_array( $bank, $banks, true ) ) {
		pz_car_err( 'بانک را از فهرست انتخاب کنید.', 'bank_name' );
	}

	/* ── تلفن منزل ── */
	if ( $tcode === '' || $tno === '' ) {
		pz_car_err( 'کد استان و شمارهٔ تلفن منزل را وارد کنید.', 'tel_no' );
	}
	if ( strlen( $tcode ) < 2 || strlen( $tcode ) > 5 ) {
		pz_car_err( 'کد استان درست نیست. مثال: 021', 'tel_code' );
	}
	if ( strlen( $tno ) < 6 || strlen( $tno ) > 11 ) {
		pz_car_err( 'شمارهٔ تلفن منزل درست نیست.', 'tel_no' );
	}

	/* ── شماره شبا — با رقم کنترلی ── */
	$chk = pz_car_check_sheba( $sheba );
	if ( $chk !== true ) {
		pz_car_err( $chk, 'sheba' );
	}

	pz_car_update_reg( $reg->id, [
		'car_model' => $model,
		'car_color' => $color,
		'tel_code'  => $tcode,
		'tel_no'    => $tno,
		'bank_name' => $bank,
		'sheba'     => $sheba,
		'note'      => $note,
		'step'      => max( 3, (int) $reg->step ),
	] );

	pz_car_log( 'step2', 'خودرو درخواستی ذخیره شد', $reg->nid );
	wp_send_json_success( [ 'msg' => 'ذخیره شد.', 'next' => 3 ] );
}


/* ═══════════════════════════════════════════════════
 *  ۳) بارگذاری مدرک
 *
 *  🔴 امنیت فایل — چند لایه:
 *    ۱ فقط خانه‌های تعریف‌شده (SH1 · SH2 · KMR · KMP · FI)
 *    ۲ فقط تصویر و PDF
 *    ۳ بررسی محتوای واقعی فایل نه فقط پسوند
 *    ۴ محدودیت حجم
 *    ۵ نام فایل بازسازی می‌شود — نام کاربر استفاده نمی‌شود
 *    ۶ ذخیره در پوشهٔ مسدودشده
 * ═══════════════════════════════════════════════════ */

/* ═══════════════════════════════════════════════════
 *  🔄 چرخاندن مدرک توسط خود کارمند — نسخه ۳.۴۴.۰
 *
 *  خواستهٔ کارفرما: دکمهٔ چرخش «هر دو جا» باشد (کارمند و مدیر).
 *  فایل **واقعاً** چرخانده می‌شود، پس نمایش سایت، زیپ مدیر و هر
 *  نمایشگر دیگری همگی یک چیز می‌بینند.
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_car_rotate',        'pz_car_rotate' );
add_action( 'wp_ajax_nopriv_pz_car_rotate', 'pz_car_rotate' );

function pz_car_rotate() {

	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_files_cache_clear' ) )  pz_car_files_cache_clear();

	$reg  = pz_car_guard();                       /* نشست + قفل ثبت نهایی */
	$slot = strtoupper( sanitize_key( $_POST['slot'] ?? '' ) );
	$dir  = ( ( $_POST['dir'] ?? '' ) === 'l' ) ? 'l' : 'r';

	$slots = pz_car_slots();
	if ( ! isset( $slots[ $slot ] ) ) {
		pz_car_err( 'نوع مدرک نامعتبر است.' );
	}

	$files = pz_car_files( $reg->id );
	if ( empty( $files[ $slot ] ) ) {
		pz_car_err( 'این مدرک هنوز بارگذاری نشده است.' );
	}

	$row  = $files[ $slot ];
	$path = pz_car_upload_dir() . '/' . basename( $row->file_path );

	if ( ! function_exists( 'pz_car_img_rotate_file' ) ) {
		pz_car_err( 'امکان چرخاندن تصویر روی این هاست نیست.' );
	}

	$res = pz_car_img_rotate_file( $path, $row->mime, $dir );

	if ( ! $res['ok'] ) {
		pz_car_err( pz_car_img_reason_text( $res['why'] ) );
	}

	/* حجم تازه ثبت شود */
	clearstatcache( true, $path );
	global $wpdb;
	$wpdb->update( pz_car_table( 'file' ),
		[ 'size_kb' => (int) ceil( filesize( $path ) / 1024 ) ],
		[ 'id' => (int) $row->id ], [ '%d' ], [ '%d' ] );

	pz_car_log( 'rotate', $slot . ' چرخانده شد (' . $dir . ')', $reg->nid );

	wp_send_json_success( [
		'msg'  => 'چرخانده شد.',
		'slot' => $slot,
		/* نشانی تازه با مهر زمانی تا مرورگر نسخهٔ کش‌شده را نشان ندهد */
		'url'  => pz_car_user_file_url( $reg->id, $slot ),
	] );
}


add_action( 'wp_ajax_pz_car_upload',        'pz_car_upload' );
add_action( 'wp_ajax_nopriv_pz_car_upload', 'pz_car_upload' );

function pz_car_upload() {

	/* 🔐 ۶.۱۰.۰ — قفل پروفایل (درس ۱۲۰: POST دستی هم بسته شود).
	   ⚠️ عمداً فقط روی فرم خودرو؛ خودِ ذخیرهٔ پروفایل هرگز بسته نمی‌شود
	   وگرنه کاربر در بن‌بست می‌افتد. */
	if ( function_exists( 'pz_gate_ok' ) && ! pz_gate_ok() ) {
		pz_car_err( pz_gate_deny_text() );
	}


	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_files_cache_clear' ) )  pz_car_files_cache_clear();
	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();

	$reg  = pz_car_guard();
	$slot = strtoupper( sanitize_key( $_POST['slot'] ?? '' ) );

	$slots = pz_car_slots();
	if ( ! isset( $slots[ $slot ] ) ) {
		pz_car_err( 'نوع مدرک نامعتبر است.' );
	}

	if ( empty( $_FILES['file']['tmp_name'] ) ) {
		pz_car_err( 'فایلی انتخاب نشد.' );
	}

	$file = $_FILES['file'];

	if ( ! is_uploaded_file( $file['tmp_name'] ) ) {
		pz_car_err( 'فایل معتبر نیست.' );
	}
	if ( ! empty( $file['error'] ) ) {
		pz_car_err( 'خطا در بارگذاری. دوباره تلاش کنید.' );
	}

	/* ── حجم ── */
	$max_kb = ( $slot === 'FI' )
		? (int) pz_car_opt( 'max_fi_kb', 1024 )
		: (int) pz_car_opt( 'max_doc_kb', 2048 );

	$size_kb = (int) ceil( $file['size'] / 1024 );

	if ( $size_kb > $max_kb ) {
		pz_car_err( sprintf(
			'حجم فایل %s کیلوبایت است. حداکثر مجاز %s کیلوبایت (حدود %s مگابایت).',
			pz_car_fa_num( $size_kb ),
			pz_car_fa_num( $max_kb ),
			pz_car_fa_num( round( $max_kb / 1024, 1 ) )
		) );
	}

	/* ── نوع واقعی فایل ── */
	$allowed = [
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
		'image/webp' => 'webp',
		'application/pdf' => 'pdf',
	];

	$info = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
	$mime = $info['type'] ?: '';

	/* اگر وردپرس تشخیص نداد، خودمان بررسی می‌کنیم */
	if ( ! $mime && function_exists( 'finfo_open' ) ) {
		$fi = finfo_open( FILEINFO_MIME_TYPE );
		if ( $fi ) {
			$mime = finfo_file( $fi, $file['tmp_name'] );
			finfo_close( $fi );
		}
	}

	if ( ! isset( $allowed[ $mime ] ) ) {
		pz_car_err( 'فقط تصویر (JPG · PNG · WEBP) یا PDF مجاز است.' );
	}

	/* تصویر باید واقعاً تصویر باشد */
	if ( strpos( $mime, 'image/' ) === 0 ) {
		$dim = @getimagesize( $file['tmp_name'] );
		if ( ! $dim ) {
			pz_car_err( 'فایل تصویر سالم نیست.' );
		}
	}

	$ext = $allowed[ $mime ];
	$dir = pz_car_upload_dir();

	/* ── نام فایل: بازسازی کامل، بدون ورودی کاربر ── */
	$fname = sprintf( '%d-%s-%s.%s', $reg->id, $slot, wp_generate_password( 8, false, false ), $ext );
	$dest  = $dir . '/' . $fname;

	if ( ! @move_uploaded_file( $file['tmp_name'], $dest ) ) {
		pz_car_err( 'ذخیرهٔ فایل ممکن نشد. با پشتیبانی تماس بگیرید.' );
	}

	@chmod( $dest, 0644 );

	/* 🖼 نسخه ۳.۴۴.۰ — اصلاح خودکار تصویر
	 *
	 * خواستهٔ کارفرما: «اگر نمیشه خوند یعنی برعکس بود عکس … موقع
	 * نشون دادن یا زیپ شدن … درست نشون بده».
	 *
	 * گوشی‌ها عکس را همیشه افقی ذخیره می‌کنند و فقط یک برچسب
	 * (EXIF Orientation) می‌گذارند که «این را ۹۰ درجه بچرخان».
	 * بعضی بیننده‌ها این برچسب را می‌خوانند و بعضی نه — برای همین
	 * عکس در سایت درست دیده می‌شد ولی داخل زیپ کج بود (یا برعکس).
	 * اینجا برچسب را روی خودِ پیکسل‌ها اعمال می‌کنیم تا **همه‌جا**
	 * یکسان و درست باشد. ضمناً عکس‌های غول‌پیکر کوچک می‌شوند. */
	if ( strpos( $mime, 'image/' ) === 0 && function_exists( 'pz_car_img_autofix' ) ) {
		$fix = pz_car_img_autofix( $dest, $mime );
		if ( $fix['changed'] ) {
			clearstatcache( true, $dest );
			$size_kb = (int) ceil( filesize( $dest ) / 1024 );
		}
	}

	global $wpdb;
	$tb  = pz_car_table( 'file' );
	$old = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$tb} WHERE reg_id = %d AND slot = %s", $reg->id, $slot
	) );

	/* فایل قبلی همین خانه پاک می‌شود */
	if ( $old ) {
		$p = $dir . '/' . basename( $old->file_path );
		if ( file_exists( $p ) ) @unlink( $p );

		$wpdb->update( $tb, [
			'file_name'   => $slot . '.' . $ext,
			'file_path'   => $fname,
			'mime'        => $mime,
			'size_kb'     => $size_kb,
			'uploaded_at' => current_time( 'mysql' ),
		], [ 'id' => $old->id ],
		[ '%s','%s','%s','%d','%s' ], [ '%d' ] );
	} else {
		$wpdb->insert( $tb, [
			'reg_id'      => $reg->id,
			'slot'        => $slot,
			'file_name'   => $slot . '.' . $ext,
			'file_path'   => $fname,
			'mime'        => $mime,
			'size_kb'     => $size_kb,
			'uploaded_at' => current_time( 'mysql' ),
		], [ '%d','%s','%s','%s','%s','%d','%s' ] );
	}

	pz_car_log( 'upload', $slot . ' بارگذاری شد', $reg->nid );

	wp_send_json_success( [
		'msg'   => 'بارگذاری شد.',
		'slot'  => $slot,
		'size'  => pz_car_fa_num( $size_kb ) . ' کیلوبایت',
		'thumb' => pz_car_user_file_url( $reg->id, $slot ),
	] );
}

/**
 * آدرس امن تصویر برای خود کاربر
 */
function pz_car_user_file_url( $reg_id, $slot ) {
	return add_query_arg( [
		'pz_car_file' => $slot,
		'_wpnonce'    => wp_create_nonce( 'pz_car_file_' . $reg_id . $slot ),
		't'           => time(),
	], pz_car_page_url() );
}

/**
 * نمایش مدرک به خود کاربر — فقط مال خودش
 */
add_action( 'template_redirect', function () {

	if ( empty( $_GET['pz_car_file'] ) ) return;

	$reg = pz_car_reg();
	if ( ! $reg ) { status_header( 403 ); exit; }

	$slot = strtoupper( sanitize_key( $_GET['pz_car_file'] ) );
	if ( ! isset( pz_car_slots()[ $slot ] ) ) { status_header( 404 ); exit; }

	if ( ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'pz_car_file_' . $reg->id . $slot ) ) {
		status_header( 403 ); exit;
	}

	$files = pz_car_files( $reg->id );
	if ( empty( $files[ $slot ] ) ) { status_header( 404 ); exit; }

	$f    = $files[ $slot ];
	$path = pz_car_upload_dir() . '/' . basename( $f->file_path );

	if ( ! file_exists( $path ) ) { status_header( 404 ); exit; }

	nocache_headers();
	header( 'Content-Type: ' . $f->mime );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Content-Disposition: inline; filename="' . $f->file_name . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $path );
	exit;
}, 1 );


/* ═══════════════════════════════════════════════════
 *  ۴) حذف مدرک
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_car_del_file',        'pz_car_del_file' );
add_action( 'wp_ajax_nopriv_pz_car_del_file', 'pz_car_del_file' );

function pz_car_del_file() {

	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_files_cache_clear' ) )  pz_car_files_cache_clear();
	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();

	$reg  = pz_car_guard();
	$slot = strtoupper( sanitize_key( $_POST['slot'] ?? '' ) );

	if ( ! isset( pz_car_slots()[ $slot ] ) ) {
		pz_car_err( 'نوع مدرک نامعتبر است.' );
	}

	global $wpdb;
	$tb = pz_car_table( 'file' );
	$f  = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$tb} WHERE reg_id = %d AND slot = %s", $reg->id, $slot
	) );

	if ( $f ) {
		$p = pz_car_upload_dir() . '/' . basename( $f->file_path );
		if ( file_exists( $p ) ) @unlink( $p );
		$wpdb->delete( $tb, [ 'id' => $f->id ], [ '%d' ] );
		pz_car_log( 'del_file', $slot . ' حذف شد', $reg->nid );
	}

	wp_send_json_success( [ 'msg' => 'حذف شد.', 'slot' => $slot ] );
}


/* ═══════════════════════════════════════════════════
 *  ۵) ذخیرهٔ مرحله ۴ — مبلغ
 *
 *  خواستهٔ کارفرما: «مبلغ پیش فرض ۵۰ میلیون تومان
 *  هست قابل تغییر هست خود شخص میتونه وارد کنه»
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_car_save4',        'pz_car_save_step4' );
add_action( 'wp_ajax_nopriv_pz_car_save4', 'pz_car_save_step4' );

function pz_car_save_step4() {

	$reg    = pz_car_guard();
	$amount = (int) preg_replace( '/\D/', '', pz_car_fa_digits( $_POST['amount'] ?? '' ) );

	if ( $amount < 1000 ) {
		pz_car_err( 'مبلغ را درست وارد کنید.', 'amount' );
	}
	if ( $amount > 99000000000 ) {
		pz_car_err( 'مبلغ بیش از حد بزرگ است.', 'amount' );
	}

	/* رسید باید بارگذاری شده باشد */
	$files = pz_car_files( $reg->id );
	if ( empty( $files['FI'] ) ) {
		pz_car_err( 'ابتدا رسید واریزی را بارگذاری کنید.', 'FI' );
	}

	pz_car_update_reg( $reg->id, [
		'amount' => $amount,
		'step'   => max( 5, (int) $reg->step ),
	] );

	pz_car_log( 'step4', 'مبلغ ثبت شد', $reg->nid );
	wp_send_json_success( [ 'msg' => 'ذخیره شد.', 'next' => 5 ] );
}


/* ═══════════════════════════════════════════════════
 *  ۶) ثبت نهایی
 *
 *  خواستهٔ کارفرما: «حتما اینا باشه که همش الزامی هست
 *  پر بشه یدونش خالی باشه نذاره بره صفحه بعد»
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_car_submit',        'pz_car_submit' );
add_action( 'wp_ajax_nopriv_pz_car_submit', 'pz_car_submit' );

function pz_car_submit() {

	$reg  = pz_car_guard();
	$prog = pz_car_progress( $reg );

	if ( ! $prog['done'] ) {
		wp_send_json_error( [
			'msg'     => 'برای ثبت نهایی باید همهٔ موارد تکمیل شود.',
			'missing' => $prog['missing'],
		] );
	}

	pz_car_update_reg( $reg->id, [
		'status'       => 'done',
		'submitted_at' => current_time( 'mysql' ),
	] );

	pz_car_log( 'submit', 'ثبت نهایی شد', $reg->nid );

	wp_send_json_success( [
		'msg' => pz_car_opt( 'msg_done',
			'ثبت‌نام شما با موفقیت انجام شد. نتیجه پس از بررسی اعلام می‌شود.' ),
	] );
}


/* ═══════════════════════════════════════════════════
 *  ۷) بازگشت به حالت ویرایش
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_car_reopen',        'pz_car_reopen' );
add_action( 'wp_ajax_nopriv_pz_car_reopen', 'pz_car_reopen' );

function pz_car_reopen() {

	$reg = pz_car_guard( false );

	/* اگر مدیر قفل کرده باشد، کاربر نمی‌تواند باز کند */
	if ( pz_car_opt( 'lock_after_submit', 0 ) && $reg->status === 'done' ) {
		pz_car_err( 'ثبت‌نام شما نهایی شده و قابل ویرایش نیست. با پشتیبانی تماس بگیرید.' );
	}

	pz_car_update_reg( $reg->id, [ 'status' => 'draft' ] );

	pz_car_log( 'reopen', 'برای ویرایش باز شد', $reg->nid );
	wp_send_json_success( [ 'msg' => 'حالا می‌توانید ویرایش کنید.' ] );
}


/* ═══════════════════════════════════════════════════
 *  ۸) نگهبان مشترک همهٔ درخواست‌ها
 * ═══════════════════════════════════════════════════ */

/**
 * بررسی nonce · فعال بودن · ورود · قفل نبودن
 *
 * @param bool $block_done اگر true، ثبت نهایی‌شده اجازهٔ تغییر ندارد
 * @return object ردیف ثبت‌نام
 */
function pz_car_guard( $block_done = true, $need_reg_open = true ) {

	if ( ! check_ajax_referer( 'pz_car', 'nonce', false ) ) {
		wp_send_json_error( [ 'msg' => 'صفحه را تازه کنید و دوباره تلاش کنید.' ], 403 );
	}
	if ( ! pz_car_opt( 'enabled', 1 ) ) {
		wp_send_json_error( [ 'msg' => 'سامانه موقتاً غیرفعال است.' ], 403 );
	}

	/* 🚗 نسخه ۳.۸۱.۰ — بستن فقط ثبت‌نام خودرو
	 *
	 * خواستهٔ کارفرما: «نمی‌خوام کل سامانه رو ببندم، فقط بخش کارت
	 * خودرو رو غیرفعال کنم؛ پنل و پروفایل رو بتونه ببینه».
	 *
	 * پس این نگهبان فقط جلوی کارهای *خرید خودرو* را می‌گیرد
	 * (مرحله‌ها · مدرک · ثبت نهایی · بازگشایی) و کارهای پروفایل
	 * را آزاد می‌گذارد ($need_reg_open = false).
	 *
	 * 🔴 این بررسی سمت سرور است؛ پنهان کردن دکمه به‌تنهایی امنیت نیست. */
	if ( $need_reg_open && function_exists( 'pz_car_reg_open' ) && ! pz_car_reg_open() ) {
		wp_send_json_error( [
			'msg'        => pz_car_reg_closed_msg(),
			'reg_closed' => 1,
		], 403 );
	}
	if ( ! pz_car_is_logged_in() ) {
		wp_send_json_error( [ 'msg' => 'نشست شما تمام شده. دوباره وارد شوید.', 'login' => 1 ], 401 );
	}

	$reg = pz_car_reg();
	if ( ! $reg ) {

		/* 👥 ۶.۱۶.۴ — در صفحهٔ پروفایل ($need_reg_open = false)، کاربری که فقط
		   در فهرست کارکنان سازمان یا المپیاد است (و پروندهٔ خودرو ندارد) هم باید
		   بتواند اطلاعات شخصی خود را تکمیل و ذخیره کند تا قفل پروفایل باز شود. */
		if ( ! $need_reg_open && function_exists( 'pz_people_virtual_reg' )
		     && function_exists( 'pz_car_current_nid' ) ) {
			$vreg = pz_people_virtual_reg( pz_car_current_nid() );
			if ( $vreg ) return $vreg;
		}

		/* 👥 ۵.۳.۱ — کسی که فقط اجازهٔ *ورود* دارد (در طرح خودرو نیست)
		   پروندهٔ خودرو ندارد. پیام «دوباره وارد شوید» برای او دروغ بود
		   (درس ۸۳: نرم‌افزار نباید دروغ بگوید). */
		if ( function_exists( 'pz_people_get' ) && function_exists( 'pz_car_current_nid' )
		     && pz_people_get( pz_car_current_nid() ) ) {
			wp_send_json_error( [
				'msg' => 'اطلاعات شما از فهرست کارکنان سازمان می‌آید و از این صفحه '
				       . 'قابل ویرایش نیست. برای اصلاح با واحد منابع انسانی تماس بگیرید.',
			], 403 );
		}

		wp_send_json_error( [ 'msg' => 'اطلاعات شما یافت نشد. دوباره وارد شوید.', 'login' => 1 ], 404 );
	}

	if ( $block_done && $reg->status === 'done' ) {
		wp_send_json_error( [
			'msg'  => 'ثبت‌نام شما نهایی شده است. برای تغییر، دکمهٔ ویرایش را بزنید.',
			'done' => 1,
		] );
	}

	return $reg;
}

/**
 * خطای یکدست
 */
function pz_car_err( $msg, $field = '' ) {
	wp_send_json_error( [ 'msg' => $msg, 'field' => $field ] );
}


/* ═══════════════════════════════════════════════════
 *  ۹) 🔴 نگهبان ستون‌های ثابت — نسخه ۳.۱۷.۰
 *
 *  خواستهٔ کارفرما:
 *  «اگر کسی اطلاعاتش که ثابت هست رو تغییر بده و پایین
 *   ثبت رو بزنه … تغییر میکنه · این لایه امنیتش رو درست
 *   کن · کسی بلد باشه راحت تغییرش میده به اسم یکی دیگه»
 *
 *  این تابع آخرین سد است: هر آرایه‌ای که به جدول reg
 *  می‌رود، از اینجا رد می‌شود و ستون‌های هویتی حذف
 *  می‌شوند — حتی اگر جای دیگری از کد اشتباهی آن‌ها را
 *  اضافه کرده باشد.
 *
 *  ⚠️ فلسفه: به‌جای اینکه به «یادم باشد ننویسم» تکیه کنم،
 *  سیستم را طوری می‌سازم که **نتواند** بنویسد.
 * ═══════════════════════════════════════════════════ */

/**
 * ستون‌هایی که کاربر هرگز نباید تغییرشان دهد
 */
function pz_car_locked_columns() {
	return [ 'id', 'nid', 'mobile', 'first_name', 'last_name', 'created_at' ];
}

/**
 * پاک‌سازی آرایهٔ به‌روزرسانی از ستون‌های قفل
 *
 * @param array $data  آرایهٔ ستون => مقدار
 * @param array $allow ستون‌هایی که استثنائاً مجازند
 *                     (فقط برای ثبت نام اولیهٔ فرد بی‌نام)
 * @return array آرایهٔ امن
 */
function pz_car_safe_update( array $data, array $allow = [] ) {

	$locked = array_diff( pz_car_locked_columns(), $allow );
	$clean  = [];

	foreach ( $data as $col => $val ) {
		if ( in_array( $col, $locked, true ) ) {
			/* تلاش برای تغییر ستون قفل — ثبت می‌شود */
			pz_car_log( 'blocked', 'تلاش برای تغییر ستون ' . $col,
				pz_car_current_nid() );
			continue;
		}
		$clean[ $col ] = $val;
	}

	return $clean;
}

/**
 * ساخت آرایهٔ قالب (%s / %d) متناسب با داده
 *
 * چون ستون‌ها ممکن است حذف شوند، قالب باید پویا ساخته
 * شود وگرنه $wpdb مقادیر را اشتباه جفت می‌کند.
 */
function pz_car_formats( array $data ) {
	$int = [ 'step', 'amount', 'id', 'reg_id', 'size_kb', 'active', 'seen_user' ];
	$out = [];

	foreach ( array_keys( $data ) as $col ) {
		$out[] = in_array( $col, $int, true ) ? '%d' : '%s';
	}
	return $out;
}

/**
 * به‌روزرسانی امن جدول ثبت‌نام
 *
 * تنها راه مجاز نوشتن در جدول reg از سمت کاربر.
 */
function pz_car_update_reg( $reg_id, array $data, array $allow = [] ) {

	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();
	global $wpdb;

	$data = pz_car_safe_update( $data, $allow );
	if ( ! $data ) return false;

	/* زمان به‌روزرسانی همیشه خودکار */
	$data['updated_at'] = current_time( 'mysql' );

	return $wpdb->update(
		pz_car_table( 'reg' ),
		$data,
		[ 'id' => (int) $reg_id ],
		pz_car_formats( $data ),
		[ '%d' ]
	);
}


/* ═══════════════════════════════════════════════════
 *  ۱۰) صفحهٔ پروفایل — ویرایش اطلاعات شخصی
 *
 *  خواستهٔ کارفرما:
 *  «یه صفحه برای بخش پروفایل طرف هم کنار خروج بزار که
 *   طرف بره اطلاعاتش رو تکمیل کنه نه اطلاعات خودرو ·
 *   دوتاش رو جدا کن»
 *
 *  🔴 این تنها جایی است که نام پذیرفته می‌شود — و آن هم
 *  فقط یک‌بار. بعد از ثبت، قفل می‌شود.
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_car_save_profile',        'pz_car_save_profile' );
add_action( 'wp_ajax_nopriv_pz_car_save_profile', 'pz_car_save_profile' );

function pz_car_save_profile() {

	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();

	/* 🚗 ۳.۸۱.۰ — پروفایل حتی وقتی ثبت‌نام خودرو بسته است هم ویرایش می‌شود */
	$reg = pz_car_guard( false, false );

	$fn = mb_substr( sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) ),
		0, 60, 'UTF-8' );
	$ln = mb_substr( sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) ),
		0, 80, 'UTF-8' );

	$fn = trim( preg_replace( '/\s+/u', ' ', $fn ) );
	$ln = trim( preg_replace( '/\s+/u', ' ', $ln ) );

	$data  = [];
	$allow = [];

	/* ── نام ──
	   🔴 فقط اگر هنوز ثبت نشده باشد. بعد از یک‌بار ثبت،
	   هیچ‌کس — حتی با DevTools — نمی‌تواند عوضش کند. */
	if ( trim( (string) $reg->first_name ) === '' ) {

		if ( mb_strlen( $fn, 'UTF-8' ) < 2 ) {
			pz_car_err( 'نام خود را وارد کنید (حداقل ۲ حرف).', 'first_name' );
		}
		if ( ! pz_car_valid_name( $fn ) ) {
			pz_car_err( 'نام فقط می‌تواند شامل حروف فارسی و فاصله باشد.', 'first_name' );
		}
		$data['first_name'] = $fn;
		$allow[] = 'first_name';

	} elseif ( $fn !== '' && $fn !== $reg->first_name ) {
		/* تلاش برای تغییر نام ثبت‌شده */
		pz_car_log( 'blocked', 'تلاش برای تغییر نام به: ' . $fn, $reg->nid );
		pz_car_err( 'نام شما قبلاً ثبت شده و قابل تغییر نیست. برای اصلاح با پشتیبانی تماس بگیرید.',
			'first_name' );
	}

	if ( trim( (string) $reg->last_name ) === '' ) {

		if ( mb_strlen( $ln, 'UTF-8' ) < 2 ) {
			pz_car_err( 'نام خانوادگی خود را وارد کنید (حداقل ۲ حرف).', 'last_name' );
		}
		if ( ! pz_car_valid_name( $ln ) ) {
			pz_car_err( 'نام خانوادگی فقط می‌تواند شامل حروف فارسی و فاصله باشد.', 'last_name' );
		}
		$data['last_name'] = $ln;
		$allow[] = 'last_name';

	} elseif ( $ln !== '' && $ln !== $reg->last_name ) {
		pz_car_log( 'blocked', 'تلاش برای تغییر نام خانوادگی به: ' . $ln, $reg->nid );
		pz_car_err( 'نام خانوادگی شما قبلاً ثبت شده و قابل تغییر نیست.', 'last_name' );
	}

	/* ── اطلاعات شخصی — نسخه ۳.۱۸.۰ ──
	   خواستهٔ کارفرما: این ۵ مورد هم به پروفایل اضافه شود.
	   برخلاف نام، این‌ها همیشه قابل ویرایش‌اند. */
	$g = function ( $k, $max = 160 ) {
		return mb_substr( sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) ),
			0, $max, 'UTF-8' );
	};

	$shenas_no = preg_replace( '/\D/', '', pz_car_fa_digits( $g( 'shenas_no', 20 ) ) );
	$serial    = trim( $g( 'shenas_serial', 30 ) );
	$unit      = function_exists( 'pz_region_canon' ) ? pz_region_canon( trim( $g( 'unit' ) ) ) : trim( $g( 'unit' ) );
	$region    = function_exists( 'pz_region_canon' ) ? pz_region_canon( trim( $g( 'region' ) ) ) : trim( $g( 'region' ) );
	$postcode  = preg_replace( '/\D/', '', pz_car_fa_digits( $g( 'postcode', 12 ) ) );
	$address   = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['address'] ?? '' ) ),
		0, 600, 'UTF-8' );

	/* 🔴 نسخه ۳.۲۴.۰ — دو فیلد ضروری پروفایل
	   خواستهٔ کارفرما: «شهرستان/منطقه هم جزو ضروری‌ها در پروفایل بزار»
	   محل خدمت هم با تأیید کارفرما اضافه شد.

	   ⚠️ فقط وقتی خطا می‌دهیم که کاربر عمداً خالی فرستاده باشد و
	   قبلاً هم خالی بوده. اگر فیلد در فرم نبود (نسخهٔ قدیمی مرورگر
	   یا کش)، مقدار قبلی دست نمی‌خورد. */
	if ( isset( $_POST['unit'] ) && $unit === '' ) {
		pz_car_err( 'محل خدمت را انتخاب کنید.', 'unit' );
	}
	if ( isset( $_POST['region'] ) && $region === '' ) {
		pz_car_err( 'شهرستان یا منطقه را وارد کنید.', 'region' );
	}

	if ( $postcode !== '' && strlen( $postcode ) !== 10 ) {
		pz_car_err( 'کد پستی باید دقیقاً 10 رقم باشد.', 'postcode' );
	}

	$data['shenas_no']     = $shenas_no;
	$data['shenas_serial'] = $serial;
	$data['postcode']      = $postcode;
	$data['address']       = trim( $address );

	/* این دو فقط وقتی نوشته می‌شوند که واقعاً فرستاده شده باشند */
	if ( isset( $_POST['unit'] ) )   $data['unit']   = $unit;
	if ( isset( $_POST['region'] ) ) $data['region'] = $region;

	if ( ! $data ) {
		wp_send_json_success( [ 'msg' => 'تغییری برای ذخیره نبود.' ] );
	}

	/* 🔴 allow فقط برای همین دو ستون و فقط در این حالت */
	if ( ! empty( $reg->id ) ) {
		pz_car_update_reg( $reg->id, $data, $allow );
	} elseif ( ! empty( $reg->nid ) && function_exists( 'update_option' ) ) {
		update_option( 'pz_pmeta_' . $reg->nid, [
			'shenas_no'     => $data['shenas_no']     ?? '',
			'shenas_serial' => $data['shenas_serial'] ?? '',
			'postcode'      => $data['postcode']      ?? '',
			'address'       => $data['address']       ?? '',
		], false );
	}

	/* در فهرست مجاز فقط نام و محل خدمت ثبت می‌شود — نه بقیهٔ اطلاعات */
	$person_data = array_intersect_key( $data,
		array_flip( [ 'first_name', 'last_name', 'unit', 'region' ] ) );

	if ( $person_data ) {
		global $wpdb;
		if ( ! empty( $reg->id ) ) {
			$wpdb->update(
				pz_car_table( 'person' ),
				$person_data,
				[ 'nid' => $reg->nid ],
				pz_car_formats( $person_data ),
				[ '%s' ]
			);
		}
		if ( function_exists( 'pz_people_table' ) && function_exists( 'pz_people_table_exists' )
		     && pz_people_table_exists( 'people' ) ) {
			$wpdb->update(
				pz_people_table( 'people' ),
				$person_data,
				[ 'nid' => $reg->nid ],
				pz_car_formats( $person_data ),
				[ '%s' ]
			);
		}
		if ( function_exists( 'pz_acc_services' ) && function_exists( 'pz_acc_table_exists' ) ) {
			$svc_data = array_intersect_key( $person_data, array_flip( [ 'first_name', 'last_name', 'unit' ] ) );
			if ( $svc_data ) {
				foreach ( pz_acc_services() as $sk => $sv ) {
					if ( ! empty( $sv['legacy'] ) || ! pz_acc_table_exists( $sk ) ) continue;
					$wpdb->update(
						pz_acc_table( $sk ),
						$svc_data,
						[ 'nid' => $reg->nid ],
						pz_car_formats( $svc_data ),
						[ '%s' ]
					);
				}
			}
		}
	}

	pz_car_log( 'profile', 'اطلاعات شخصی ثبت شد', $reg->nid );

	wp_send_json_success( [
		'msg'    => 'اطلاعات شما ثبت شد.',
		'reload' => 1,
	] );
}

/**
 * اعتبارسنجی نام — فقط حروف فارسی و فاصله
 *
 * جلوی ثبت رقم، نویسهٔ خاص و کد را می‌گیرد.
 */
function pz_car_valid_name( $s ) {
	return (bool) preg_match( '/^[\x{0600}-\x{06FF}\x{FB8A}\x{067E}\x{0686}\x{06AF}\s\x{200C}]+$/u', $s );
}
