<?php
/**
 * آیکون‌های هدر و فوتر
 *
 * تا نسخه ۱.۹.۵ این ۱۲ آیکون داخل header.php و footer.php ثابت بودند
 * و کارفرما بدون کدنویسی نمی‌توانست عوضشان کند:
 *
 *   هدر  : 🌙 ☀️ (کلید شب/روز)
 *   تلفن هدر و فوتر از SVG یکپارچهٔ قالب بارگذاری می‌شود.
 *   فوتر : ✉ 📍 🕐 (راه‌های ارتباطی)
 *          ▶ in ✈ ◎ (آپارات، لینکدین، تلگرام، اینستاگرام)
 *          ↑ (دکمهٔ بازگشت به بالا)
 *
 * حالا همه از سفارشی‌ساز انتخاب می‌شوند — با همان تابع مشترک
 * pz_icon_control() که برای دکمه‌ها ساخته شد، پس حالت
 * «✏️ آیکون دلخواه» هم رایگان به دست می‌آید.
 *
 * ⚠️ پیش‌فرض هر آیکون دقیقاً همان چیزی است که الان روی سایت است،
 *    تا به‌روزرسانی ظاهر سایت را عوض نکند.
 *
 * @package RefahYar
 * @since   1.9.6
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** آیکون SVG تلفن سایت، مشترک بین هدر و فوتر. */
function pz_phone_icon_markup() {
	$relative = '/assets/images/phone-call.svg';
	$path     = PZ_DIR . $relative;
	$version  = file_exists( $path ) ? (string) filemtime( $path ) : PZ_VERSION;
	$src      = add_query_arg( 'ver', $version, PZ_URI . $relative );
	return '<img class="pz-phone-svg" src="' . esc_url( $src ) . '" width="16" height="16" alt="" aria-hidden="true" decoding="async">';
}

/**
 * نقشهٔ ۱۰ آیکون هدر و فوتر
 *
 * key => [ برچسب فارسی, آیکون پیش‌فرض, بخش سفارشی‌ساز ]
 *
 * @return array
 */
function pz_hf_icons() {
	return [

		/* ---------- هدر ---------- */
		'hdr_moon'  => [ '🌙 کلید شب/روز — نشان شب',  '🌙', 'pz_header' ],
		'hdr_sun'   => [ '☀️ کلید شب/روز — نشان روز', '☀️', 'pz_header' ],
		/* ---------- فوتر — راه‌های ارتباطی ---------- */
		'ft_email'   => [ '✉ آیکون ایمیل',      '✉',  'pz_footer' ],
		'ft_address' => [ '📍 آیکون آدرس',      '📍', 'pz_footer' ],
		'ft_hours'   => [ '🕐 آیکون ساعات کاری', '🕐', 'pz_footer' ],

		/* ---------- فوتر — شبکه‌های اجتماعی ---------- */
		'so_telegram'  => [ '✈ آیکون تلگرام',    '✈',  'pz_footer' ],
		'so_instagram' => [ '◎ آیکون اینستاگرام', '◎',  'pz_footer' ],
		'so_linkedin'  => [ 'in آیکون لینکدین',   'in', 'pz_footer' ],
		'so_aparat'    => [ '▶ آیکون آپارات',     '▶',  'pz_footer' ],

		/* ---------- دکمهٔ شناور ---------- */
		'totop' => [ '↑ دکمهٔ بازگشت به بالا', '↑', 'pz_footer' ],
	];
}

/**
 * خواندن یک آیکون هدر/فوتر
 *
 * از همان pz_btn_icon() استفاده می‌کند، پس حالت «آیکون دلخواه»
 * و همهٔ محافظ‌ها (کادر خالی، طول، امنیت) خودکار اعمال می‌شوند.
 *
 * @param string $key  کلید کوتاه   مثلاً ft_phone
 * @return string
 */
function pz_hf_icon( $key ) {
	$map = pz_hf_icons();

	/* کلید ناشناخته → رشتهٔ خالی، نه خطا */
	if ( ! isset( $map[ $key ] ) ) {
		return '';
	}

	$fallback = $map[ $key ][1];

	/* اگر فایل آیکون‌ها نبود، همان پیش‌فرض */
	if ( ! function_exists( 'pz_btn_icon' ) ) {
		return $fallback;
	}

	return pz_btn_icon( 'pz_hf_' . $key, $fallback );
}

/**
 * ثبت ۱۰ کنترل در سفارشی‌ساز
 *
 * priority 14 → بعد از customizer.php (بخش‌های pz_header و
 * pz_footer را می‌سازد) و بعد از button-icons.php
 */
add_action( 'customize_register', function ( $wp ) {

	if ( ! function_exists( 'pz_icon_control' ) ) {
		return;   // فایل آیکون‌ها نیست → بی‌صدا رد شو
	}

	$notes = [
		'pz_header' => '<hr style="margin:20px 0 12px">'
		             . '<strong style="font-size:14px">🔘 آیکون‌های هدر</strong><br>'
		             . '<span style="color:#666">آیکون‌های نوار بالای سایت</span>',
		'pz_footer' => '<hr style="margin:20px 0 12px">'
		             . '<strong style="font-size:14px">🔘 آیکون‌های فوتر</strong><br>'
		             . '<span style="color:#666">آیکون کنار تلفن، ایمیل، آدرس، '
		             . 'ساعت کاری، شبکه‌های اجتماعی و دکمهٔ بازگشت به بالا</span>',
	];

	$done = [];
	$prio = 300;

	foreach ( pz_hf_icons() as $key => $data ) {

		list( $label, $default, $section ) = $data;

		if ( ! $wp->get_section( $section ) ) {
			continue;   // بخش وجود ندارد → رد شو
		}

		/* عنوان جداکننده — یک‌بار در هر بخش */
		if ( ! isset( $done[ $section ] ) ) {
			$done[ $section ] = true;

			$wp->add_setting( "pz_hf_note_{$section}", [
				'sanitize_callback' => '__return_empty_string',
			] );
			$wp->add_control( new WP_Customize_Control( $wp, "pz_hf_note_{$section}", [
				'section'     => $section,
				'type'        => 'hidden',
				'priority'    => $prio++,
				'description' => $notes[ $section ] ?? '',
			] ) );
		}

		pz_icon_control( $wp, 'pz_hf_' . $key, $label, $section, $default );
	}

}, 14 );
