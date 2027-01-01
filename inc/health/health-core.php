<?php
/**
 * 🩺 نبض سلامت سامانه — هسته — نسخه ۴.۵.۰
 *
 * خواستهٔ کارفرما (۱۲ مهر ۱۴۰۵ · لایهٔ سوم مانیتورینگ):
 *   «یک آدرس نبض که HetrixTools بپاید + صفحهٔ وضعیت در کارتابل
 *    + یک زنگ ساعتی که خودش بررسی کند»
 *
 * این فایل فقط «می‌سنجد» — هیچ چیزی را تغییر نمی‌دهد و هیچ داده‌ای
 * حذف یا بازنویسی نمی‌کند. همهٔ پرس‌وجوها فقط خواندنی‌اند.
 *
 * @package RefahYar
 * @since   4.5.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** شمارهٔ ساختار دادهٔ نبض (برای تغییرهای بعدی) */
if ( ! defined( 'PZ_HEALTH_VERSION' ) ) define( 'PZ_HEALTH_VERSION', '1.0.0' );


/* ═══════════════════════════════════════════════════
 *  ۱) کلید مخفی و نشانی نبض
 * ═══════════════════════════════════════════════════ */

/**
 * کلید مخفیِ آدرس نبض.
 *
 * 🔴 چرا کلید؟ چون خروجی نبض می‌گوید کدام جدول گم شده و چقدر
 *    دیسک مانده — این اطلاعات نباید در دسترس همه باشد.
 */
function pz_health_key() {

	$k = (string) get_option( 'pz_health_key', '' );

	if ( strlen( $k ) < 16 ) {
		$k = function_exists( 'wp_generate_password' )
			? wp_generate_password( 24, false, false )
			: substr( md5( uniqid( 'pzh', true ) ), 0, 24 );
		update_option( 'pz_health_key', $k, false );
	}

	return $k;
}

/** نشانی کامل نبض برای HetrixTools */
function pz_health_url() {
	return add_query_arg( 'pz_health', pz_health_key(), home_url( '/' ) );
}

/** آستانه‌های هشدار (قابل تغییر با فیلتر) */
function pz_health_limits() {
	return apply_filters( 'pz_health_limits', [
		'disk_warn' => 15,   // درصد فضای آزاد — کمتر از این: زرد
		'disk_bad'  => 7,    // کمتر از این: قرمز
		'ssl_warn'  => 30,   // روز مانده تا انقضای گواهی
		'ssl_bad'   => 10,
		'err_warn'  => 1,    // خطای مرگبار در ۲۴ ساعت گذشته
		'err_bad'   => 20,
	] );
}


/* ═══════════════════════════════════════════════════
 *  ۲) ابزار کوچک ساخت نتیجه
 * ═══════════════════════════════════════════════════ */

/**
 * یک آیتم نتیجه می‌سازد.
 *
 * @param string $key   شناسه
 * @param string $label عنوان فارسی
 * @param string $state ok | warn | bad | off
 * @param string $text  متن کوتاه فارسی
 * @param mixed  $num   عدد خام (برای نمودار یا مقایسه)
 */
function pz_health_item( $key, $label, $state, $text, $num = null ) {
	return [
		'key'   => $key,
		'label' => $label,
		'state' => in_array( $state, [ 'ok', 'warn', 'bad', 'off' ], true ) ? $state : 'off',
		'text'  => $text,
		'num'   => $num,
	];
}

/** بدترین حالت میان چند آیتم */
function pz_health_worst( $items ) {
	$worst = 'ok';
	foreach ( $items as $i ) {
		$s = $i['state'] ?? 'ok';
		if ( $s === 'bad' ) return 'bad';
		if ( $s === 'warn' ) $worst = 'warn';
	}
	return $worst;
}

/** تبدیل بایت به متن خوانا */
function pz_health_size( $bytes ) {
	$bytes = (float) $bytes;
	$u     = [ 'بایت', 'کیلوبایت', 'مگابایت', 'گیگابایت', 'ترابایت' ];
	$i     = 0;
	while ( $bytes >= 1024 && $i < 4 ) { $bytes /= 1024; $i++; }
	$n = ( $i === 0 ) ? (string) (int) $bytes : number_format( $bytes, 1 );
	return $n . ' ' . $u[ $i ];
}


/* ═══════════════════════════════════════════════════
 *  ۳) بررسی‌ها — هر کدام یک آیتم برمی‌گرداند
 * ═══════════════════════════════════════════════════ */

/** ۱) اتصال دیتابیس */
function pz_health_check_db() {

	global $wpdb;

	$ok = false;
	if ( isset( $wpdb ) && is_object( $wpdb ) ) {
		$v  = $wpdb->get_var( 'SELECT 1' );
		$ok = ( (string) $v === '1' );
	}

	return $ok
		? pz_health_item( 'db', 'اتصال دیتابیس', 'ok', 'سالم است' )
		: pz_health_item( 'db', 'اتصال دیتابیس', 'bad', '🔴 پاسخ نمی‌دهد' );
}


/**
 * فهرست جدول‌هایی که چهار سامانه بدون آن‌ها کار نمی‌کنند.
 *
 * نام‌ها را از خودِ ماژول‌ها می‌گیریم تا اگر پیشوند عوض شد،
 * اینجا هم خودبه‌خود درست بماند.
 */
function pz_health_required_tables() {

	global $wpdb;
	$t = [];

	if ( function_exists( 'pz_hr_table' ) ) {
		$t['سامانه خدمات کارکنان رفاه‌یار — کارکنان'] = pz_hr_table( 'staff' );
		/* 🐛 ۴.۵.۰ — آزمون زندهٔ وردپرس گرفت: نام جدول نمره‌ها
		   «evals» است نه «eval». با نام غلط، نبض هر دقیقه
		   «جدول گم شده» می‌داد و تلگرام آژیر دروغین می‌فرستاد. */
		$t['سامانه خدمات کارکنان رفاه‌یار — نمره‌ها'] = pz_hr_table( 'evals' );
	}
	if ( function_exists( 'pz_car_table' ) ) {
		$t['خودرو — افراد مجاز'] = pz_car_table( 'person' );
		$t['خودرو — ثبت‌نام‌ها']  = pz_car_table( 'reg' );
	}
	if ( function_exists( 'pz_sv_table_members' ) ) {
		$t['نظرسنجی کربلا — مهمانان'] = pz_sv_table_members();
	}
	if ( function_exists( 'pz_sv_table_answers' ) ) {
		$t['نظرسنجی کربلا — پاسخ‌ها'] = pz_sv_table_answers();
	}
	if ( function_exists( 'pz_fac_table' ) ) {
		$t['نظرسنجی اماکن — اماکن']    = pz_fac_table( 'place' );
		$t['نظرسنجی اماکن — ارزیابی‌ها'] = pz_fac_table( 'eval' );
	}

	return $t;
}


/** ۲) وجود جدول‌های کلیدی */
function pz_health_check_tables() {

	global $wpdb;

	$need = pz_health_required_tables();
	if ( ! $need ) {
		return pz_health_item( 'tables', 'جدول‌های سامانه‌ها', 'off', 'سامانه‌ای بارگذاری نشده' );
	}

	$miss = [];
	foreach ( $need as $label => $tb ) {
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tb ) );
		if ( (string) $found !== (string) $tb ) $miss[] = $label;
	}

	$n   = count( $need );
	$bad = count( $miss );

	if ( ! $bad ) {
		return pz_health_item( 'tables', 'جدول‌های سامانه‌ها', 'ok',
			sprintf( 'هر %s جدول سر جایشان است', pz_health_fa( $n ) ), $n );
	}

	return pz_health_item( 'tables', 'جدول‌های سامانه‌ها', 'bad',
		'🔴 گم شده: ' . implode( ' · ', $miss ), $n - $bad );
}


/** ۳) فضای دیسک */
function pz_health_check_disk() {

	if ( ! function_exists( 'disk_free_space' ) || ! function_exists( 'disk_total_space' ) ) {
		return pz_health_item( 'disk', 'فضای دیسک', 'off', 'سرور اجازهٔ اندازه‌گیری نمی‌دهد' );
	}

	$free  = @disk_free_space( ABSPATH );
	$total = @disk_total_space( ABSPATH );

	if ( ! $free || ! $total ) {
		return pz_health_item( 'disk', 'فضای دیسک', 'off', 'سرور اجازهٔ اندازه‌گیری نمی‌دهد' );
	}

	$pct = (int) round( $free / $total * 100 );
	$lim = pz_health_limits();

	$state = 'ok';
	if ( $pct < $lim['disk_bad'] )       $state = 'bad';
	elseif ( $pct < $lim['disk_warn'] )  $state = 'warn';

	return pz_health_item( 'disk', 'فضای دیسک', $state,
		/* 🐛 ۴.۵.۰ — به‌جای «٪» از واژهٔ «درصد» استفاده شد؛ در قاب
		   راست‌به‌چپ، نشانهٔ درصد بعد از عدد لاتین جابه‌جا دیده می‌شد. */
		sprintf( '%s آزاد از %s — %s درصد آزاد',
			pz_health_size( $free ), pz_health_size( $total ), pz_health_fa( $pct ) ),
		$pct );
}


/** ۴) حجم دیتابیس */
function pz_health_check_dbsize() {

	global $wpdb;

	$bytes = null;

	/* information_schema فقط روی MySQL هست؛ اگر نبود بی‌صدا رد می‌شویم */
	$like = $wpdb->esc_like( $wpdb->prefix ) . '%';
	$sum  = $wpdb->get_var( $wpdb->prepare(
		'SELECT SUM(data_length + index_length) FROM information_schema.TABLES
		 WHERE table_schema = DATABASE() AND table_name LIKE %s', $like ) );

	if ( $sum !== null && $sum !== '' ) $bytes = (float) $sum;

	/* 🐛 ۴.۵.۰ — آزمون زنده: روی موتورهایی که information_schema ندارند
	   پاسخ صفر برمی‌گردد و «0 بایت» گمراه‌کننده است → همان «اندازه‌گیری نشد». */
	if ( $bytes !== null && $bytes <= 0 ) $bytes = null;

	if ( $bytes === null ) {
		return pz_health_item( 'dbsize', 'حجم دیتابیس', 'off', 'اندازه‌گیری ممکن نشد' );
	}

	return pz_health_item( 'dbsize', 'حجم دیتابیس', 'ok', pz_health_size( $bytes ), $bytes );
}


/** ۵) روزهای مانده تا انقضای گواهی SSL (با حافظهٔ ۱۲ ساعته) */
function pz_health_ssl_days( $fresh = false ) {

	$cache = get_option( 'pz_health_ssl', [] );
	if ( ! $fresh && is_array( $cache ) && isset( $cache['t'], $cache['days'] )
	     && ( time() - (int) $cache['t'] ) < 12 * HOUR_IN_SECONDS ) {
		return $cache['days'];
	}

	$days = null;
	$host = wp_parse_url( home_url(), PHP_URL_HOST );

	if ( $host && function_exists( 'stream_context_create' )
	     && function_exists( 'openssl_x509_parse' ) ) {

		$ctx = stream_context_create( [ 'ssl' => [
			'capture_peer_cert' => true,
			'verify_peer'       => false,
			'verify_peer_name'  => false,
		] ] );

		$fp = @stream_socket_client(
			'ssl://' . $host . ':443', $errno, $errstr, 8,
			STREAM_CLIENT_CONNECT, $ctx );

		if ( $fp ) {
			$p = stream_context_get_params( $fp );
			if ( ! empty( $p['options']['ssl']['peer_certificate'] ) ) {
				$c = openssl_x509_parse( $p['options']['ssl']['peer_certificate'] );
				if ( ! empty( $c['validTo_time_t'] ) ) {
					$days = (int) floor( ( (int) $c['validTo_time_t'] - time() ) / DAY_IN_SECONDS );
				}
			}
			fclose( $fp );
		}
	}

	update_option( 'pz_health_ssl', [ 't' => time(), 'days' => $days ], false );
	return $days;
}


/** ۶) آیتم گواهی SSL */
function pz_health_check_ssl() {

	$days = pz_health_ssl_days();

	if ( $days === null ) {
		return pz_health_item( 'ssl', 'گواهی SSL', 'off', 'بررسی از داخل سرور ممکن نشد' );
	}

	$lim   = pz_health_limits();
	$state = 'ok';
	if ( $days <= $lim['ssl_bad'] )       $state = 'bad';
	elseif ( $days <= $lim['ssl_warn'] )  $state = 'warn';

	$txt = ( $days < 0 )
		? '🔴 منقضی شده است'
		: sprintf( '%s روز تا انقضا', pz_health_fa( $days ) );

	return pz_health_item( 'ssl', 'گواهی SSL', $state, $txt, $days );
}


/** مسیر فایل خطاها */
function pz_health_log_path() {
	if ( defined( 'WP_DEBUG_LOG' ) && is_string( WP_DEBUG_LOG ) && WP_DEBUG_LOG !== '' ) {
		return WP_DEBUG_LOG;
	}
	return defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR . '/debug.log' : '';
}


/** ۷) خطاهای مرگبار ۲۴ ساعت گذشته */
function pz_health_check_errors() {

	$path = pz_health_log_path();

	if ( ! $path || ! @is_readable( $path ) ) {
		return pz_health_item( 'errors', 'خطاهای PHP', 'off', 'فایل گزارش خطا روشن نیست' );
	}

	$size = (int) @filesize( $path );
	$fp   = @fopen( $path, 'rb' );
	if ( ! $fp ) {
		return pz_health_item( 'errors', 'خطاهای PHP', 'off', 'فایل گزارش خطا خوانده نشد' );
	}

	/* فقط ۲۵۶ کیلوبایت آخر را می‌خوانیم تا روی فایل بزرگ هم سبک بماند */
	$chunk = 262144;
	if ( $size > $chunk ) fseek( $fp, -$chunk, SEEK_END );
	$tail = (string) fread( $fp, $chunk );
	fclose( $fp );

	$fatal = 0;
	$since = time() - DAY_IN_SECONDS;

	foreach ( explode( "\n", $tail ) as $line ) {
		if ( stripos( $line, 'PHP Fatal' ) === false
		     && stripos( $line, 'Fatal error' ) === false ) continue;

		/* قالب وردپرس: [04-Oct-2026 07:12:33 UTC] */
		if ( preg_match( '/^\[([^\]]+)\]/', $line, $m ) ) {
			$t = strtotime( $m[1] );
			if ( $t && $t < $since ) continue;
		}
		$fatal++;
	}

	$lim   = pz_health_limits();
	$state = 'ok';
	if ( $fatal >= $lim['err_bad'] )       $state = 'bad';
	elseif ( $fatal >= $lim['err_warn'] )  $state = 'warn';

	$txt = $fatal
		? sprintf( '%s خطای مرگبار در 24 ساعت گذشته', pz_health_fa( $fatal ) )
		: 'در 24 ساعت گذشته خطای مرگبار نبوده';

	return pz_health_item( 'errors', 'خطاهای PHP', $state, $txt, $fatal );
}


/** ۸) پوشهٔ بارگذاری قابل نوشتن است؟ */
function pz_health_check_uploads() {

	if ( ! function_exists( 'wp_upload_dir' ) ) {
		return pz_health_item( 'uploads', 'پوشهٔ بارگذاری', 'off', 'بررسی ممکن نشد' );
	}

	$u = wp_upload_dir();

	if ( ! empty( $u['error'] ) ) {
		return pz_health_item( 'uploads', 'پوشهٔ بارگذاری', 'bad', '🔴 ' . $u['error'] );
	}

	$dir = $u['basedir'] ?? '';
	if ( $dir && @is_writable( $dir ) ) {
		return pz_health_item( 'uploads', 'پوشهٔ بارگذاری', 'ok', 'قابل نوشتن است' );
	}

	return pz_health_item( 'uploads', 'پوشهٔ بارگذاری', 'bad',
		'🔴 قابل نوشتن نیست — بارگذاری مدارک کار نمی‌کند' );
}


/** ۹) زنگ ساعتی وردپرس */
function pz_health_check_cron() {

	if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
		return pz_health_item( 'cron', 'زنگ خودکار', 'warn',
			'زنگ وردپرس خاموش است (DISABLE_WP_CRON)' );
	}

	$next = function_exists( 'wp_next_scheduled' ) ? wp_next_scheduled( 'pz_health_cron' ) : 0;

	if ( ! $next ) {
		return pz_health_item( 'cron', 'زنگ خودکار', 'warn', 'هنوز زمان‌بندی نشده' );
	}

	$min = max( 0, (int) round( ( $next - time() ) / 60 ) );

	return pz_health_item( 'cron', 'زنگ خودکار', 'ok',
		sprintf( 'بررسی بعدی تا %s دقیقهٔ دیگر', pz_health_fa( $min ) ), $min );
}


/** ۱۰) شمار ردیف‌های چهار سامانه (فقط برای نمایش — هیچ‌وقت قرمز نمی‌شود) */
function pz_health_counts() {

	global $wpdb;
	$out = [];

	$map = [
		'کارکنان (رفاه‌یار)' => function_exists( 'pz_hr_table' )  ? pz_hr_table( 'staff' )  : '',
		'ثبت‌نام خودرو'      => function_exists( 'pz_car_table' ) ? pz_car_table( 'reg' )   : '',
		'نظر هتل کربلا'      => function_exists( 'pz_sv_table_answers' ) ? pz_sv_table_answers() : '',
		'اقامتگاه‌ها'         => function_exists( 'pz_fac_table' ) ? pz_fac_table( 'place' ) : '',
		'نظرسنجی اماکن'      => function_exists( 'pz_fac_table' ) ? pz_fac_table( 'eval' )  : '',
	];

	foreach ( $map as $label => $tb ) {
		if ( ! $tb ) continue;
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tb ) );
		if ( (string) $found !== (string) $tb ) continue;
		$out[ $label ] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$tb}`" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	return $out;
}


/* ═══════════════════════════════════════════════════
 *  ۴) اجرای کامل و ذخیرهٔ نتیجه
 * ═══════════════════════════════════════════════════ */

/**
 * بررسی سبک — همانی که آدرس نبض هر دقیقه اجرا می‌کند.
 * هیچ کار شبکه‌ای و هیچ پرس‌وجوی سنگینی ندارد.
 */
function pz_health_quick() {
	return [
		pz_health_check_db(),
		pz_health_check_tables(),
		pz_health_check_disk(),
	];
}

/** بررسی کامل — برای صفحهٔ وضعیت و زنگ ساعتی */
function pz_health_full() {
	return [
		pz_health_check_db(),
		pz_health_check_tables(),
		pz_health_check_disk(),
		pz_health_check_dbsize(),
		pz_health_check_ssl(),
		pz_health_check_errors(),
		pz_health_check_uploads(),
		pz_health_check_cron(),
	];
}

/**
 * اجرا + ذخیرهٔ عکس آخرین وضعیت.
 *
 * 🔴 فقط در option ذخیره می‌شود؛ هیچ جدولی ساخته یا دست‌کاری نمی‌شود.
 */
function pz_health_run() {

	$items = pz_health_full();

	$snap = [
		'v'      => PZ_HEALTH_VERSION,
		't'      => time(),
		'state'  => pz_health_worst( $items ),
		'items'  => $items,
		'counts' => pz_health_counts(),
	];

	update_option( 'pz_health_last', $snap, false );

	return $snap;
}

/** آخرین عکس وضعیت (اگر نبود، همین حالا می‌گیرد) */
function pz_health_last( $max_age = 3600 ) {

	$s = get_option( 'pz_health_last', [] );

	if ( ! is_array( $s ) || empty( $s['t'] )
	     || ( time() - (int) $s['t'] ) > (int) $max_age ) {
		$s = pz_health_run();
	}

	return $s;
}


/* ═══════════════════════════════════════════════════
 *  ۵) زنگ ساعتی
 * ═══════════════════════════════════════════════════ */

add_action( 'pz_health_cron', 'pz_health_run' );

add_action( 'init', function () {

	if ( ! function_exists( 'wp_next_scheduled' ) ) return;

	if ( ! wp_next_scheduled( 'pz_health_cron' ) ) {
		wp_schedule_event( time() + 300, 'hourly', 'pz_health_cron' );
	}
}, 20 );


/* ═══════════════════════════════════════════════════
 *  ۶) عدد فارسی (اگر کمک‌کنندهٔ سامانه نبود، خودمان)
 * ═══════════════════════════════════════════════════ */

/**
 * 🐛 ۴.۵.۰ — یکدست با بقیهٔ سامانه.
 *
 * نام pz_sv_fa_num گول‌زننده است: آن تابع ارقام فارسی/عربی را به
 * لاتین تبدیل می‌کند، نه برعکس. کل قالب (کارت خودرو · نظرسنجی اماکن ·
 * کارنامه) ارقام را لاتین نشان می‌دهد؛ پس اینجا هم همان کار را می‌کنیم
 * وگرنه فقط همین یک صفحه با بقیهٔ سایت فرق می‌کرد.
 */
function pz_health_fa( $n ) {
	if ( function_exists( 'pz_sv_fa_num' ) ) return pz_sv_fa_num( (string) $n );
	return strtr( (string) $n, [
		'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
		'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
	] );
}
