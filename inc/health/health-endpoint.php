<?php
/**
 * 🩺 آدرس نبض — نسخه ۴.۵.۰
 *
 *   https://refahyar.example.ir/?pz_health=کلید-مخفی
 *
 * خروجی متن ساده است و HetrixTools با Keyword «PZ-HEALTH OK» آن را می‌پاید:
 *
 *   PZ-HEALTH OK
 *   site: refahyar.example.ir
 *   db: ok
 *   tables: ok (9)
 *   disk: ok (42%)
 *
 * اگر دیتابیس بخوابد یا جدولی گم شود، خط اول می‌شود «PZ-HEALTH FAIL»
 * و کد پاسخ ۵۰۳ — یعنی تلگرام همان لحظه خبر می‌دهد، حتی اگر صفحهٔ
 * اصلی سایت سالم بالا بیاید.
 *
 * 🔴 چرا نام «pz_health»؟ درس ۱۰۲: هرگز از name/order/s/page/author
 *    استفاده نکن — آن‌ها public query var وردپرس‌اند و صفحه را ۴۰۴ می‌کنند.
 *
 * @package RefahYar
 * @since   4.5.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/** کلیدِ درخواست با کلیدِ ذخیره‌شده یکی است؟ (مقایسهٔ هم‌زمان‌ثابت) */
function pz_health_key_ok( $given ) {

	$given = is_string( $given ) ? trim( $given ) : '';
	if ( strlen( $given ) < 16 ) return false;

	$real = pz_health_key();

	return function_exists( 'hash_equals' )
		? hash_equals( $real, $given )
		: ( $real === $given );
}


/** متن خروجی نبض */
function pz_health_body( $items ) {

	$state = pz_health_worst( $items );
	$host  = wp_parse_url( home_url(), PHP_URL_HOST );

	$map = [
		'db'     => 'db',
		'tables' => 'tables',
		'disk'   => 'disk',
	];

	$out   = [];
	$out[] = ( $state === 'bad' ) ? 'PZ-HEALTH FAIL' : 'PZ-HEALTH OK';
	$out[] = 'site: ' . $host;
	$out[] = 'time: ' . gmdate( 'Y-m-d H:i:s' ) . ' UTC';

	foreach ( $items as $i ) {
		$k = $map[ $i['key'] ] ?? $i['key'];
		$n = ( $i['num'] === null ) ? '' : ' (' . $i['num'] . ')';
		$out[] = $k . ': ' . $i['state'] . $n;
	}

	/* نام جدول گم‌شده را لو نمی‌دهیم، فقط تعدادش را */
	return implode( "\n", $out ) . "\n";
}


/**
 * پاسخ‌گویی به درخواست نبض.
 *
 * روی init می‌نشیند تا قبل از هر پرس‌وجوی سنگینِ قالب تمام شود.
 */
function pz_health_maybe_respond() {

	// phpcs:ignore WordPress.Security.NonceVerification -- فقط خواندنی و با کلید مخفی
	$given = isset( $_GET['pz_health'] ) ? sanitize_text_field( wp_unslash( $_GET['pz_health'] ) ) : '';

	if ( $given === '' ) return;

	/* کلید غلط؟ هیچ نشانه‌ای نمی‌دهیم — سایت عادی نمایش داده می‌شود */
	if ( ! pz_health_key_ok( $given ) ) return;

	$items = pz_health_quick();
	$state = pz_health_worst( $items );

	/* یادداشت آخرین بازدید نبض — حداکثر هر ۵ دقیقه یک نوشتن */
	$seen = (int) get_option( 'pz_health_ping', 0 );
	if ( time() - $seen > 300 ) update_option( 'pz_health_ping', time(), false );

	nocache_headers();
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	status_header( $state === 'bad' ? 503 : 200 );

	echo pz_health_body( $items ); // phpcs:ignore WordPress.Security.EscapeOutput

	exit;
}

add_action( 'init', 'pz_health_maybe_respond', 1 );
