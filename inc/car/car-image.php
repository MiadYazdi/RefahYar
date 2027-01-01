<?php
/**
 * 🖼 موتور تصویر سامانهٔ خودرو — نسخه ۳.۴۴.۰
 *
 * خواستهٔ کارفرما:
 *   «تو قسمت بارگذاری مدارک میتونی یکاری کنی خود سایت وقتی ثبت کردن
 *    مدارک اگر نمیشه خوند یعنی برعکس بود عکس … موقع نشون دادن یا زیپ
 *    شدن و اکسل اینا درست نشون بده … همه چی هم در نظر بگیر»
 *
 * سه لایه:
 *
 *   ۱) خودکار هنگام بارگذاری — برچسب چرخش گوشی (EXIF Orientation)
 *      خوانده و تصویر **واقعاً** چرخانده می‌شود. چرا واقعاً؟ چون اگر
 *      فقط با CSS بچرخانیم، داخل فایل زیپ و در هر بیننده‌ای (ویندوز،
 *      ورد، پرینت) باز هم کج است. با چرخاندن واقعی، همه‌جا درست است.
 *
 *   ۲) دستی — دکمهٔ ↺ ↻ هم برای خود کارمند و هم برای مدیر. برای
 *      عکس‌هایی که اصلاً برچسب EXIF ندارند (اسکن، اسکرین‌شات، عکسی که
 *      کج گرفته شده) هیچ راه خودکار مطمئنی وجود ندارد؛ یک ضربه روی
 *      دکمه مسئله را حل می‌کند.
 *
 *   ۳) محافظ — اگر هاست GD نداشت یا عکس آن‌قدر بزرگ بود که حافظه
 *      نمی‌رسید، هیچ‌چیز خراب نمی‌شود: فایل اصلی دست‌نخورده می‌ماند و
 *      دلیلش در گزارش فعالیت ثبت می‌شود.
 *
 * ⚠️ فایل اصلی بازنویسی می‌شود (نسخهٔ اضافه نگه نمی‌داریم چون ۳۲۹ نفر ×
 *    ۵ مدرک = چند گیگابایت). چرخش برگشت‌پذیر است: سه بار ↻ = یک بار ↺.
 *
 * @package RefahYar
 * @since   3.44.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) تنظیمات — هیچ عددی سخت‌نوشته نیست
 * ═══════════════════════════════════════════════════ */

/** چرخاندن خودکار بر پایهٔ EXIF هنگام بارگذاری */
function pz_car_img_auto_on() {
	return (int) pz_car_opt( 'img_autorotate', 1 ) === 1;
}

/** بزرگ‌ترین ضلع مجاز (۰ = کوچک نکن) */
function pz_car_img_max_px() {
	$v = (int) pz_car_opt( 'img_max_px', 2500 );
	if ( $v <= 0 ) return 0;
	return max( 800, min( 6000, $v ) );
}

/** کیفیت ذخیرهٔ JPEG/WEBP */
function pz_car_img_quality() {
	return max( 60, min( 100, (int) pz_car_opt( 'img_quality', 88 ) ) );
}


/* ═══════════════════════════════════════════════════
 *  ۲) توان هاست — برای صفحهٔ تنظیمات و تصمیم‌گیری
 * ═══════════════════════════════════════════════════ */

function pz_car_img_support() {

	$gd = function_exists( 'imagecreatetruecolor' )
	   && function_exists( 'imagerotate' )
	   && function_exists( 'imagecopyresampled' );

	return [
		'gd'      => $gd,
		'gd_ver'  => function_exists( 'gd_info' ) ? ( gd_info()['GD Version'] ?? '' ) : '',
		'exif'    => function_exists( 'exif_read_data' ),
		'jpeg'    => function_exists( 'imagecreatefromjpeg' ),
		'png'     => function_exists( 'imagecreatefrompng' ),
		'webp'    => function_exists( 'imagecreatefromwebp' ),
		'flip'    => function_exists( 'imageflip' ),
		'memory'  => (string) ini_get( 'memory_limit' ),
	];
}

/** آیا این mime را می‌توانیم دست بزنیم؟ */
function pz_car_img_can_handle( $mime ) {
	$s = pz_car_img_support();
	if ( ! $s['gd'] ) return false;

	switch ( $mime ) {
		case 'image/jpeg': return $s['jpeg'];
		case 'image/png':  return $s['png'];
		case 'image/webp': return $s['webp'];
	}
	return false;   /* PDF و بقیه: دست نمی‌زنیم */
}

/** تبدیل 128M به بایت */
function pz_car_img_bytes( $val ) {
	$val  = trim( (string) $val );
	if ( $val === '' ) return 0;
	if ( $val === '-1' ) return -1;                    /* بی‌نهایت */
	$unit = strtolower( substr( $val, -1 ) );
	$num  = (float) $val;
	if ( $unit === 'g' ) $num *= 1024 * 1024 * 1024;
	elseif ( $unit === 'm' ) $num *= 1024 * 1024;
	elseif ( $unit === 'k' ) $num *= 1024;
	return (int) $num;
}

/**
 * آیا حافظه برای باز کردن این تصویر کافی است؟
 *
 * GD هر پیکسل را ۴ بایت در حافظه می‌گیرد و هنگام چرخاندن یک نسخهٔ
 * دوم هم می‌سازد. ضریب ۲٫۶ + ۱۰ مگابایت ذخیرهٔ احتیاطی.
 */
function pz_car_img_mem_ok( $w, $h ) {

	if ( function_exists( 'wp_raise_memory_limit' ) ) {
		wp_raise_memory_limit( 'image' );
	}

	$limit = pz_car_img_bytes( ini_get( 'memory_limit' ) );
	if ( $limit <= 0 ) return true;                    /* بی‌نهایت */

	$need = ( (float) $w * (float) $h * 4 * 2.6 ) + ( 10 * 1024 * 1024 );
	$free = $limit - memory_get_usage( true );

	return $need < $free;
}


/* ═══════════════════════════════════════════════════
 *  ۳) باز و بسته کردن فایل
 * ═══════════════════════════════════════════════════ */

function pz_car_img_load( $path, $mime ) {
	switch ( $mime ) {
		case 'image/jpeg': return @imagecreatefromjpeg( $path );
		case 'image/png':  return @imagecreatefrompng( $path );
		case 'image/webp': return @imagecreatefromwebp( $path );
	}
	return false;
}

function pz_car_img_save( $img, $path, $mime ) {
	$q = pz_car_img_quality();
	switch ( $mime ) {
		case 'image/jpeg': return @imagejpeg( $img, $path, $q );
		case 'image/png':  return @imagepng( $img, $path, 6 );
		case 'image/webp': return @imagewebp( $img, $path, $q );
	}
	return false;
}

/** شفافیت PNG/WEBP نباید سیاه شود */
function pz_car_img_keep_alpha( $img, $mime ) {
	if ( $mime === 'image/png' || $mime === 'image/webp' ) {
		imagealphablending( $img, false );
		imagesavealpha( $img, true );
	}
}

/** رنگ پس‌زمینهٔ گوشه‌ها هنگام چرخش */
function pz_car_img_bg( $img, $mime ) {
	if ( $mime === 'image/png' || $mime === 'image/webp' ) {
		return imagecolorallocatealpha( $img, 0, 0, 0, 127 );   /* شفاف */
	}
	return imagecolorallocate( $img, 255, 255, 255 );           /* سفید */
}


/* ═══════════════════════════════════════════════════
 *  ۴) چرخش بر پایهٔ برچسب EXIF گوشی
 * ═══════════════════════════════════════════════════ */

/**
 * برچسب چرخش عکس را می‌خواند (۱ تا ۸)
 * ۱ یعنی «درست است» · ۰ یعنی «نمی‌دانم»
 */
function pz_car_img_exif_orientation( $path, $mime ) {

	if ( $mime !== 'image/jpeg' ) return 0;
	if ( ! function_exists( 'exif_read_data' ) ) return 0;

	$d = @exif_read_data( $path );
	if ( ! $d || empty( $d['Orientation'] ) ) return 0;

	$o = (int) $d['Orientation'];
	return ( $o >= 1 && $o <= 8 ) ? $o : 0;
}

/**
 * برچسب EXIF را روی خودِ پیکسل‌ها اعمال می‌کند
 *
 * جدول استاندارد EXIF:
 *   ۲ آینه افقی · ۳ ۱۸۰ درجه · ۴ آینه عمودی
 *   ۵ آینه + ۹۰ · ۶ ۹۰ درجه ساعتگرد
 *   ۷ آینه + ۲۷۰ · ۸ ۲۷۰ درجه ساعتگرد
 *
 * ⚠️ imagerotate پادساعتگرد می‌چرخاند، پس علامت‌ها وارونه است.
 */
function pz_car_img_apply_exif( $img, $orient, $mime ) {

	$bg   = pz_car_img_bg( $img, $mime );
	$flip = function_exists( 'imageflip' );

	switch ( $orient ) {
		case 2:
			if ( $flip ) imageflip( $img, IMG_FLIP_HORIZONTAL );
			break;
		case 3:
			$img = imagerotate( $img, 180, $bg );
			break;
		case 4:
			if ( $flip ) imageflip( $img, IMG_FLIP_VERTICAL );
			break;
		case 5:
			if ( $flip ) imageflip( $img, IMG_FLIP_HORIZONTAL );
			$img = imagerotate( $img, -90, $bg );
			break;
		case 6:
			$img = imagerotate( $img, -90, $bg );
			break;
		case 7:
			if ( $flip ) imageflip( $img, IMG_FLIP_HORIZONTAL );
			$img = imagerotate( $img, 90, $bg );
			break;
		case 8:
			$img = imagerotate( $img, 90, $bg );
			break;
	}

	pz_car_img_keep_alpha( $img, $mime );
	return $img;
}


/* ═══════════════════════════════════════════════════
 *  ۵) کوچک کردن عکس‌های غول‌پیکر
 *
 *  عکس ۱۲ مگاپیکسلی گوشی ≈ ۴ تا ۶ مگابایت. برای خواندن
 *  شناسنامه و کارت ملی ضلع ۲۵۰۰ پیکسل کاملاً کافی است و
 *  زیپ ۳۲۹ نفر را از چند گیگ به چند صد مگ می‌رساند.
 * ═══════════════════════════════════════════════════ */

function pz_car_img_shrink( $img, $mime, $max ) {

	if ( $max <= 0 ) return $img;

	$w = imagesx( $img );
	$h = imagesy( $img );
	if ( $w <= $max && $h <= $max ) return $img;

	$ratio = min( $max / $w, $max / $h );
	$nw    = max( 1, (int) round( $w * $ratio ) );
	$nh    = max( 1, (int) round( $h * $ratio ) );

	$dst = imagecreatetruecolor( $nw, $nh );
	pz_car_img_keep_alpha( $dst, $mime );

	if ( $mime === 'image/png' || $mime === 'image/webp' ) {
		imagefill( $dst, 0, 0, imagecolorallocatealpha( $dst, 0, 0, 0, 127 ) );
	}

	imagecopyresampled( $dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h );
	imagedestroy( $img );

	return $dst;
}


/* ═══════════════════════════════════════════════════
 *  ۶) دو کار اصلی
 * ═══════════════════════════════════════════════════ */

/**
 * هنگام بارگذاری: برچسب چرخش را اعمال کن و اگر لازم بود کوچک کن
 *
 * @return array [ 'changed' => bool, 'why' => string ]
 */
function pz_car_img_autofix( $path, $mime ) {

	$out = [ 'changed' => false, 'why' => '' ];

	if ( ! pz_car_img_can_handle( $mime ) ) {
		$out['why'] = 'no-gd';
		return $out;
	}
	if ( ! file_exists( $path ) ) {
		$out['why'] = 'no-file';
		return $out;
	}

	$dim = @getimagesize( $path );
	if ( ! $dim ) {
		$out['why'] = 'bad-image';
		return $out;
	}

	$orient = pz_car_img_auto_on() ? pz_car_img_exif_orientation( $path, $mime ) : 0;
	$max    = pz_car_img_max_px();
	$big    = ( $max > 0 && ( $dim[0] > $max || $dim[1] > $max ) );

	/* نه چرخش لازم است نه کوچک کردن → دست نزن (بدون افت کیفیت) */
	if ( $orient <= 1 && ! $big ) {
		$out['why'] = 'ok';
		return $out;
	}

	if ( ! pz_car_img_mem_ok( $dim[0], $dim[1] ) ) {
		$out['why'] = 'low-memory';
		if ( function_exists( 'pz_car_log' ) ) {
			pz_car_log( 'img', 'حافظه برای اصلاح تصویر کافی نبود: ' . basename( $path ), '' );
		}
		return $out;
	}

	$img = pz_car_img_load( $path, $mime );
	if ( ! $img ) {
		$out['why'] = 'load-failed';
		return $out;
	}

	if ( $orient > 1 ) $img = pz_car_img_apply_exif( $img, $orient, $mime );
	if ( $big )        $img = pz_car_img_shrink( $img, $mime, $max );

	$ok = pz_car_img_save( $img, $path, $mime );
	imagedestroy( $img );

	$out['changed'] = (bool) $ok;
	$out['why']     = $ok ? ( $orient > 1 ? 'exif' : 'shrink' ) : 'save-failed';

	clearstatcache( true, $path );
	return $out;
}

/**
 * چرخش دستی — ۹۰ درجه به چپ یا راست
 *
 * @param string $dir  'l' چپ (پادساعتگرد) · 'r' راست (ساعتگرد)
 * @return array [ 'ok' => bool, 'why' => string ]
 */
function pz_car_img_rotate_file( $path, $mime, $dir = 'r' ) {

	$out = [ 'ok' => false, 'why' => '' ];

	if ( ! pz_car_img_can_handle( $mime ) ) { $out['why'] = 'no-gd';   return $out; }
	if ( ! file_exists( $path ) )           { $out['why'] = 'no-file'; return $out; }

	$dim = @getimagesize( $path );
	if ( ! $dim )                           { $out['why'] = 'bad-image'; return $out; }
	if ( ! pz_car_img_mem_ok( $dim[0], $dim[1] ) ) { $out['why'] = 'low-memory'; return $out; }

	$img = pz_car_img_load( $path, $mime );
	if ( ! $img ) { $out['why'] = 'load-failed'; return $out; }

	/* imagerotate پادساعتگرد است: راست = -۹۰ */
	$angle = ( $dir === 'l' ) ? 90 : -90;
	$rot   = imagerotate( $img, $angle, pz_car_img_bg( $img, $mime ) );

	if ( ! $rot ) {
		imagedestroy( $img );
		$out['why'] = 'rotate-failed';
		return $out;
	}

	imagedestroy( $img );
	pz_car_img_keep_alpha( $rot, $mime );

	$ok = pz_car_img_save( $rot, $path, $mime );
	imagedestroy( $rot );

	clearstatcache( true, $path );

	$out['ok']  = (bool) $ok;
	$out['why'] = $ok ? 'done' : 'save-failed';
	return $out;
}

/**
 * پیام فارسی برای هر دلیل — یک‌جا تا همه‌جا یکسان باشد
 */
function pz_car_img_reason_text( $why ) {
	$map = [
		'no-gd'         => 'این هاست امکان چرخاندن تصویر را ندارد (افزونهٔ GD نصب نیست). با تیم فناوری تماس بگیرید.',
		'no-file'       => 'فایل روی سرور پیدا نشد.',
		'bad-image'     => 'این فایل تصویر نیست (احتمالاً PDF است). PDF را با خودِ نمایشگر بچرخانید.',
		'low-memory'    => 'عکس خیلی بزرگ است و حافظهٔ سرور کفاف نداد. عکس را با کیفیت کمتر دوباره بگیرید.',
		'load-failed'   => 'باز کردن تصویر ممکن نشد.',
		'rotate-failed' => 'چرخاندن تصویر ممکن نشد.',
		'save-failed'   => 'ذخیرهٔ تصویر ممکن نشد (اجازهٔ نوشتن در پوشه).',
	];
	return $map[ $why ] ?? 'چرخاندن تصویر ممکن نشد.';
}

/**
 * آیا این ردیف فایل، تصویرِ قابل چرخاندن است؟
 */
function pz_car_img_is_rotatable( $file_row ) {
	if ( ! $file_row || empty( $file_row->mime ) ) return false;
	return pz_car_img_can_handle( $file_row->mime );
}
