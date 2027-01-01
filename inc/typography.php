<?php
/**
 * تنظیمات تایپوگرافی و استایل دکمه‌ها
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * فونت‌های موجود
 */
function pz_fonts() {
	return [
		'vazirmatn' => [
			'label' => 'وزیرمتن (پیش‌فرض)',
			'stack' => "Vazirmatn, system-ui, sans-serif",
			'url'   => 'https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css',
		],
		'shabnam' => [
			'label' => 'شبنم',
			'stack' => "Shabnam, system-ui, sans-serif",
			'url'   => 'https://cdn.jsdelivr.net/gh/rastikerdar/shabnam-font@v5.0.1/dist/font-face.css',
		],
		'samim' => [
			'label' => 'صمیم',
			'stack' => "Samim, system-ui, sans-serif",
			'url'   => 'https://cdn.jsdelivr.net/gh/rastikerdar/samim-font@v4.0.5/dist/font-face.css',
		],
		'sahel' => [
			'label' => 'ساحل',
			'stack' => "Sahel, system-ui, sans-serif",
			'url'   => 'https://cdn.jsdelivr.net/gh/rastikerdar/sahel-font@v3.4.0/dist/font-face.css',
		],
		'estedad' => [
			'label' => 'استعداد',
			'stack' => "Estedad, system-ui, sans-serif",
			'url'   => 'https://cdn.jsdelivr.net/gh/aminabedi68/Estedad@v9.1.0/dist/font-face.css',
		],
		'system' => [
			'label' => 'فونت سیستم (سریع‌ترین)',
			'stack' => "system-ui, -apple-system, 'Segoe UI', Tahoma, sans-serif",
			'url'   => '',
		],
		'custom' => [
			'label' => 'فونت دلخواه',
			'stack' => '',
			'url'   => '',
		],
	];
}

/**
 * آیا فونت باید از هاست خودمان بارگذاری شود؟ — نسخه ۳.۶۹.۰
 *
 * متن کارفرما: «سرعت سایت کم شده».
 * فونت وزیرمتن از cdn.jsdelivr.net (سرور خارجی) می‌آمد و چون
 * فایل CSS در <head> «مسدودکنندهٔ نمایش» است، مرورگر تا رسیدنِ
 * آن هیچ چیزی نشان نمی‌دهد. روی اینترنت موبایل ایران این آدرس
 * اغلب کند یا در دسترس نیست.
 *
 * حالا فایل‌ها کنار خود قالب هستند. این تیک در سفارشی‌سازی
 * («📝 فونت و اندازه متن») همیشه در اختیار کارفرماست؛ اگر
 * خاموش شود دقیقاً رفتار قبلی (CDN) برمی‌گردد.
 *
 * فقط برای وزیرمتن معنی دارد — بقیهٔ فونت‌ها فایل محلی ندارند.
 */
function pz_font_local_on() {
	return (bool) pz_btn_on( 'pz_font_local' );
}

/**
 * آیا فونتِ فعلی از فایل محلی خوانده می‌شود؟
 */
function pz_font_is_local() {
	return (bool) pz_font_local_file();
}

/**
 * 🚀 ۶.۶.۰ — فهرست فونت‌هایی که فایلشان داخل خود قالب هست.
 *
 * چرا تغییر کرد؟ گزارش PageSpeed موبایل سایت زنده نشان داد فونت
 * «ساحل» هنوز از cdn.jsdelivr.net می‌آمد (۱۴۴KB · زنجیرهٔ بحرانی
 * ۱۴۴۵ms · مسدودکنندهٔ نمایش). پیش از این فقط وزیرمتن محلی بود و
 * بقیه به CDN می‌افتادند. حالا هر فونتی که فایلش هست، محلی می‌آید.
 *
 * @return string نام فایل CSS محلی یا '' اگر نبود
 */
function pz_font_local_files() {
	return [
		'vazirmatn' => [ 'fonts-local.css', 'Vazirmatn-Regular.woff2' ],
		'sahel'     => [ 'fonts-sahel.css', 'Sahel.woff2' ],
	];
}

/**
 * فایل CSS محلیِ فونتِ انتخاب‌شده (اگر هم تیک روشن باشد و هم فایل‌ها باشند)
 */
function pz_font_local_file() {

	if ( ! pz_font_local_on() ) return '';

	$key = pz_get( 'pz_font_family' );
	$map = pz_font_local_files();

	if ( empty( $map[ $key ] ) ) return '';

	list( $css, $woff ) = $map[ $key ];

	if ( file_exists( PZ_DIR . '/assets/css/' . $css )
	     && file_exists( PZ_DIR . '/assets/fonts/' . $woff ) ) {
		return $css;
	}

	return '';
}

/**
 * فونت انتخاب‌شده
 */
function pz_current_font() {
	$key   = pz_get( 'pz_font_family' );
	$fonts = pz_fonts();

	if ( $key === 'custom' ) {
		$name = trim( pz_get( 'pz_font_custom' ) );
		return [
			'stack' => $name ? "'{$name}', system-ui, sans-serif" : "system-ui, sans-serif",
			'url'   => '',
		];
	}

	return $fonts[ $key ] ?? $fonts['vazirmatn'];
}

/**
 * CSS پویا برای تایپوگرافی و دکمه‌ها
 */
function pz_typography_css() {
	$font = pz_current_font();

	$base   = (float) pz_get( 'pz_font_base' );
	$h1     = (float) pz_get( 'pz_font_h1' );
	$h2     = (float) pz_get( 'pz_font_h2' );
	$h3     = (float) pz_get( 'pz_font_h3' );
	$lh     = (float) pz_get( 'pz_line_height' );
	$weight = (int)   pz_get( 'pz_heading_weight' );

	$bh     = (float) pz_get( 'pz_btn_height' );
	$bf     = (float) pz_get( 'pz_btn_font' );
	$br     = (float) pz_get( 'pz_btn_radius' );
	$bb     = (float) pz_get( 'pz_btn_border' );
	$dot    = pz_get( 'pz_btn_dot' );

	$css = sprintf(
		'body,input,button,textarea,select,.btn{font-family:%s}',
		$font['stack']
	);

	$css .= sprintf(
		'body{font-size:%spx;line-height:%s}',
		$base, $lh
	);

	/* تیترها با clamp تا در موبایل خودکار کوچک شوند */
	$css .= sprintf(
		'.hero h1{font-size:clamp(%spx,5vw,%spx);font-weight:%d}',
		round( $h1 * 0.62 ), $h1, $weight
	);
	$css .= sprintf(
		'.sec-head h2,.lead h2,.cta-box h2{font-size:clamp(%spx,3vw,%spx);font-weight:%d}',
		round( $h2 * 0.72 ), $h2, $weight
	);
	$css .= sprintf(
		'.srv-card h3,.card h3,.price-card h3{font-size:%spx}',
		$h3
	);

	/* دکمه‌ها */
	$css .= sprintf(
		'.btn{height:%spx;font-size:%spx;border-radius:%spx;border-width:%spx}',
		$bh, $bf, $br, $bb
	);
	$css .= sprintf(
		'.btn .dot{width:%spx;height:%spx;border-width:%spx}',
		round( $bh * 0.6 ), round( $bh * 0.6 ), $bb
	);
	$css .= sprintf(
		'.btn-sm{height:%spx;font-size:%spx}',
		round( $bh * 0.8 ), round( $bf * 0.9 )
	);
	$css .= sprintf(
		'.btn-lg{height:%spx;font-size:%spx}',
		round( $bh * 1.18 ), round( $bf * 1.1 )
	);

	if ( ! $dot ) {
		$css .= '.btn .dot{display:none}.btn{padding-inline:26px}';
	}

	return $css;
}

/**
 * بارگذاری فونت انتخابی
 */
add_action( 'wp_enqueue_scripts', function () {

	/* 🚀 ۳.۶۹.۰ + ۶.۶.۰ — فونت از هاست خودمان، بدون سرور خارجی */
	$local = pz_font_local_file();

	if ( $local ) {
		list( $fu, $fv ) = pz_asset( 'css/' . $local );   // 🗜 ۶.۶.۰
		wp_enqueue_style( 'pz-font', $fu, [], $fv );

		/* 🔤 نسخه ۶.۸.۳ — وزن نیمه‌ضخیم (SemiBold 600) اختیاری شد.
		 *
		 *  چرا پیش‌فرض خاموش است؟ گزارش GTmetrix نشان داد فونت‌ها
		 *  ۱۰۸ از ۲۳۲ کیلوبایت صفحه بودند. این وزن به‌تنهایی ۲۷ کیلوبایت
		 *  است و نبودنش با چشم تقریباً دیده نمی‌شود (مرورگر ۷۰۰ را
		 *  جایش می‌گذارد).
		 *
		 *  ⚠️ فایل فونت پاک نشده؛ با یک تیک برمی‌گردد. */
		if ( pz_get( 'pz_font_semibold', false ) && $local === 'fonts-sahel.css' ) {
			$f = PZ_DIR . '/assets/fonts/Sahel-SemiBold.woff2';
			if ( file_exists( $f ) ) {
				wp_add_inline_style( 'pz-font', sprintf(
					"@font-face{font-family:Sahel;src:url('%s') format('woff2');"
					. "font-weight:600;font-style:normal;font-display:swap}",
					esc_url( PZ_URI . '/assets/fonts/Sahel-SemiBold.woff2' )
				) );
			}
		}
		return;
	}

	$font = pz_current_font();

	if ( ! empty( $font['url'] ) ) {
		wp_enqueue_style( 'pz-font', $font['url'], [], null );
	}
}, 5 );


/**
 * ثبت کنترل‌های Customizer
 */
add_action( 'customize_register', function ( $wp ) {

	/* ═══════════ تایپوگرافی ═══════════ */
	$wp->add_section( 'pz_typography', [
		'title'    => '📝 فونت و اندازه متن',
		'panel'    => 'pz_panel',
		'priority' => 12,
	] );

	$choices = [];
	foreach ( pz_fonts() as $k => $f ) {
		$choices[ $k ] = $f['label'];
	}

	$wp->add_setting( 'pz_font_family', [
		'default'           => pz_default( 'pz_font_family' ),
		'sanitize_callback' => 'sanitize_text_field',
	] );
	$wp->add_control( 'pz_font_family', [
		'label'   => 'فونت سایت',
		'section' => 'pz_typography',
		'type'    => 'select',
		'choices' => $choices,
	] );

	/* 🚀 نسخه ۳.۶۹.۰ — فونت از هاست خودمان */
	$wp->add_setting( 'pz_font_local', [
		'default'           => pz_default( 'pz_font_local', true ),
		'sanitize_callback' => 'wp_validate_boolean',
	] );
	$wp->add_control( 'pz_font_local', [
		'label'       => 'فونت از هاست خودمان بارگذاری شود (سریع‌تر)',
		'description' => 'وزیرمتن از داخل refahyar.example.ir خوانده می‌شود، نه از سرور خارجی. '
			. 'اگر این تیک را بردارید دوباره از cdn.jsdelivr.net گرفته می‌شود و سایت کند خواهد شد.',
		'section'     => 'pz_typography',
		'type'        => 'checkbox',
	] );

	/* 🔤 نسخه ۶.۸.۳ — برگرداندن وزن نیمه‌ضخیم (قانون ۱۱) */
	$wp->add_setting( 'pz_font_semibold', [
		'default'           => pz_default( 'pz_font_semibold', false ),
		'sanitize_callback' => 'wp_validate_boolean',
	] );
	$wp->add_control( 'pz_font_semibold', [
		'label'       => 'بارگذاری وزن نیمه‌ضخیم فونت (SemiBold)',
		'description' => 'پیش‌فرض خاموش است تا ۲۷ کیلوبایت از حجم صفحه کم شود. '
			. 'با خاموش بودن، آن ۳۰ جایی که نیمه‌ضخیم بودند با وزن ضخیم کشیده می‌شوند '
			. 'و تفاوتش با چشم تقریباً دیده نمی‌شود. اگر دوست داشتید دقیقاً مثل قبل شود، '
			. 'این تیک را بزنید.',
		'section'     => 'pz_typography',
		'type'        => 'checkbox',
	] );

	$wp->add_setting( 'pz_font_custom', [
		'default'           => '',
		'sanitize_callback' => 'sanitize_text_field',
	] );
	$wp->add_control( 'pz_font_custom', [
		'label'       => 'نام فونت دلخواه',
		'section'     => 'pz_typography',
		'type'        => 'text',
		'description' => 'فقط وقتی «فونت دلخواه» انتخاب شده. فونت باید روی سیستم بازدیدکننده نصب باشد.',
	] );

	$sliders = [
		'pz_font_base'      => [ 'اندازه متن پایه',    12, 22,  1,   'px' ],
		'pz_font_h1'        => [ 'اندازه تیتر اصلی',   28, 64,  1,   'px' ],
		'pz_font_h2'        => [ 'اندازه تیتر بخش‌ها', 20, 48,  1,   'px' ],
		'pz_font_h3'        => [ 'اندازه تیتر کارت‌ها',14, 30,  1,   'px' ],
		'pz_line_height'    => [ 'ارتفاع خط',         1.4, 3, 0.1,  '' ],
		'pz_heading_weight' => [ 'ضخامت تیترها',      400, 900, 100, '' ],
	];

	foreach ( $sliders as $id => $cfg ) {
		list( $label, $min, $max, $step, $unit ) = $cfg;

		$wp->add_setting( $id, [
			'default'           => pz_default( $id ),
			'sanitize_callback' => function ( $v ) { return is_numeric( $v ) ? $v : ''; },
		] );
		$wp->add_control( $id, [
			'label'       => $label,
			'section'     => 'pz_typography',
			'type'        => 'number',
			'input_attrs' => [ 'min' => $min, 'max' => $max, 'step' => $step ],
			'description' => $unit ? "بر حسب {$unit}" : '',
		] );
	}


	/* ═══════════ استایل دکمه‌ها ═══════════ */
	$wp->add_section( 'pz_button_style', [
		'title'       => '🎛 استایل دکمه‌ها',
		'panel'       => 'pz_panel',
		'priority'    => 44,
		'description' => 'این تنظیمات روی همه دکمه‌های سایت اعمال می‌شود.',
	] );

	$btn_sliders = [
		'pz_btn_height' => [ 'ارتفاع دکمه',  40, 76,  1, 'px' ],
		'pz_btn_font'   => [ 'اندازه متن',   12, 22, .5, 'px' ],
		'pz_btn_radius' => [ 'گردی گوشه',     0, 999, 1, 'px — عدد بزرگ = کاملاً گرد' ],
		'pz_btn_border' => [ 'ضخامت حاشیه',   0,  5,  1, 'px' ],
	];

	foreach ( $btn_sliders as $id => $cfg ) {
		list( $label, $min, $max, $step, $unit ) = $cfg;

		$wp->add_setting( $id, [
			'default'           => pz_default( $id ),
			'sanitize_callback' => function ( $v ) { return is_numeric( $v ) ? $v : ''; },
		] );
		$wp->add_control( $id, [
			'label'       => $label,
			'section'     => 'pz_button_style',
			'type'        => 'number',
			'input_attrs' => [ 'min' => $min, 'max' => $max, 'step' => $step ],
			'description' => $unit,
		] );
	}

	$wp->add_setting( 'pz_btn_dot', [
		'default'           => true,
		'sanitize_callback' => 'wp_validate_boolean',
	] );
	$wp->add_control( 'pz_btn_dot', [
		'label'       => 'نمایش دایره آیکون',
		'section'     => 'pz_button_style',
		'type'        => 'checkbox',
		'description' => 'خاموش کردن → دکمه ساده بدون دایره',
	] );

}, 15 );
