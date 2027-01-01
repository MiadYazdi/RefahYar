<?php
/**
 * سیستم رنگ کامل
 *
 * همه رنگ‌های سایت در حالت روز و شب، جداگانه قابل تنظیم.
 * شامل دکمه بازنشانی و هشدار کنتراست.
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * نقشه کامل رنگ‌ها
 *
 * ساختار: کلید متغیر CSS => [ برچسب, پیش‌فرض روز, پیش‌فرض شب, گروه ]
 */
function pz_color_map() {
	return [

		/* ---------- پس‌زمینه ---------- */
		'bg' => [
			'label'   => 'پس‌زمینه صفحه',
			'light'   => '#f2f7f8',
			'dark'    => '#0a1e28',
			'group'   => 'bg',
		],
		'surface' => [
			'label'   => 'پس‌زمینه کارت‌ها',
			'light'   => '#ffffff',
			'dark'    => '#123040',
			'group'   => 'bg',
		],
		'surface-2' => [
			'label'   => 'پس‌زمینه ثانویه',
			'light'   => '#e6f0f2',
			'dark'    => '#1a4155',
			'group'   => 'bg',
			'desc'    => 'آیکون‌ها، دکمه شب/روز، هاور',
		],

		/* ---------- متن ---------- */
		'ink' => [
			'label'   => 'رنگ تیترها',
			'light'   => '#0d3547',
			'dark'    => '#e9f5f3',
			'group'   => 'text',
			'contrast'=> 'bg',
		],
		'ink-2' => [
			'label'   => 'رنگ متن اصلی',
			/* ♿ ۶.۶.۰ — Lighthouse: کنتراست کم‌تر از ۴٫۵. کمی تیره‌تر شد. */
			'light'   => '#2b4e60',
			'dark'    => '#b4cfd6',
			'group'   => 'text',
			'contrast'=> 'bg',
		],
		'muted' => [
			'label'   => 'رنگ متن کمرنگ',
			/* ♿ ۶.۶.۰ — کپی‌رایت · شمارهٔ تماس · متن‌های معرفی زیر ۴٫۵ بودند */
			'light'   => '#3f6472',
			'dark'    => '#8fb2bd',
			'group'   => 'text',
			'contrast'=> 'surface',
		],

		/* ---------- هدر ---------- */
		'hdr-bg' => [
			'label'   => 'پس‌زمینه نوار بالا',
			'light'   => 'rgba(255,255,255,.86)',
			'dark'    => 'rgba(10,30,40,.80)',
			'group'   => 'header',
			'alpha'   => true,
			'desc'    => 'شفافیت را نگه دارید تا افکت شیشه‌ای کار کند',
		],
		'nav-bg' => [
			'label'   => 'پس‌زمینه نوار پایین',
			'light'   => '#135c7d',
			'dark'    => '#0d2836',
			'group'   => 'header',
		],
		'nav-ink' => [
			'label'   => 'متن نوار پایین',
			'light'   => '#e8f4f6',
			'dark'    => '#e8f4f6',
			'group'   => 'header',
			'contrast'=> 'nav-bg',
		],

		/* ---------- حاشیه ---------- */
		'line' => [
			'label'   => 'رنگ حاشیه‌ها',
			'light'   => 'rgba(19,92,125,.28)',
			'dark'    => 'rgba(255,255,255,.10)',
			'group'   => 'border',
			'alpha'   => true,
		],

		/* ---------- نور پس‌زمینه ---------- */
		'a1' => [
			'label'   => 'نور ۱',
			'light'   => '#2e9f8b',
			'dark'    => '#51d8c0',
			'group'   => 'aurora',
		],
		'a2' => [
			'label'   => 'نور ۲',
			'light'   => '#51d8c0',
			'dark'    => '#76f0da',
			'group'   => 'aurora',
		],
		'a3' => [
			'label'   => 'نور ۳',
			'light'   => '#135c7d',
			'dark'    => '#2e9f8b',
			'group'   => 'aurora',
		],
	];
}

/**
 * گروه‌بندی برای نمایش در پنل
 */
function pz_color_groups() {
	return [
		'bg'      => '🎨 پس‌زمینه‌ها',
		'text'    => '✍️ متن‌ها',
		'header'  => '📌 هدر',
		'border'  => '▫️ حاشیه',
		'aurora'  => '✨ نور پس‌زمینه',
	];
}

/**
 * دریافت مقدار یک رنگ
 */
function pz_color( $key, $mode ) {
	$map = pz_color_map();
	if ( ! isset( $map[ $key ] ) ) return '';

	$default = $map[ $key ][ $mode ];
	$stored  = get_theme_mod( "pz_c_{$mode}_{$key}", null );

	if ( $stored === null || $stored === '' ) {
		return $default;
	}
	if ( $key === 'line' && $mode === 'light' && $stored === 'rgba(19,92,125,.12)' ) {
		return $default;
	}
	return $stored;
}

/**
 * تولید CSS رنگ‌ها
 */
function pz_colors_css() {
	$map = pz_color_map();

	$light = '';
	$dark  = '';

	foreach ( $map as $key => $cfg ) {
		$light .= sprintf( '--%s:%s;', $key, pz_color( $key, 'light' ) );
		$dark  .= sprintf( '--%s:%s;', $key, pz_color( $key, 'dark' ) );
	}

	/* سایه‌ها از رنگ برند مشتق می‌شوند */
	$brand = pz_get( 'pz_brand' );
	$rgb   = pz_hex_to_rgb( $brand );
	if ( $rgb ) {
		$light .= sprintf(
			'--shadow:0 10px 30px rgba(%d,%d,%d,.10);--shadow-lg:0 22px 55px rgba(%d,%d,%d,.18);',
			$rgb[0], $rgb[1], $rgb[2], $rgb[0], $rgb[1], $rgb[2]
		);
	}

	return sprintf(
		'html[data-theme="light"]{%s} html[data-theme="dark"]{%s}',
		$light, $dark
	);
}

/**
 * تبدیل hex به rgb
 */
function pz_hex_to_rgb( $hex ) {
	$hex = ltrim( trim( (string) $hex ), '#' );
	if ( strlen( $hex ) === 3 ) {
		$hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
	}
	if ( strlen( $hex ) !== 6 ) return null;
	return [
		hexdec( substr( $hex, 0, 2 ) ),
		hexdec( substr( $hex, 2, 2 ) ),
		hexdec( substr( $hex, 4, 2 ) ),
	];
}

/**
 * محاسبه نسبت کنتراست (WCAG)
 */
function pz_contrast_ratio( $c1, $c2 ) {
	$l1 = pz_relative_luminance( $c1 );
	$l2 = pz_relative_luminance( $c2 );
	if ( $l1 === null || $l2 === null ) return null;

	$light = max( $l1, $l2 );
	$dark  = min( $l1, $l2 );
	return round( ( $light + 0.05 ) / ( $dark + 0.05 ), 2 );
}

/**
 * روشنایی نسبی
 */
function pz_relative_luminance( $color ) {
	$rgb = pz_hex_to_rgb( $color );
	if ( ! $rgb ) return null;

	$vals = [];
	foreach ( $rgb as $c ) {
		$c = $c / 255;
		$vals[] = ( $c <= 0.03928 ) ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
	}
	return 0.2126 * $vals[0] + 0.7152 * $vals[1] + 0.0722 * $vals[2];
}

/**
 * پاک‌سازی مقدار رنگ — hex یا rgba
 */
function pz_sanitize_color( $value ) {
	$value = trim( (string) $value );

	if ( $value === '' ) return '';

	/* hex */
	if ( preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value ) ) {
		return $value;
	}

	/* rgba / rgb */
	if ( preg_match( '/^rgba?\(\s*[\d.]+\s*,\s*[\d.]+\s*,\s*[\d.]+\s*(,\s*[\d.]+\s*)?\)$/', $value ) ) {
		return $value;
	}

	return '';
}


/* ═══════════════════════════════════════════════════════
   ثبت کنترل‌ها در Customizer
   ═══════════════════════════════════════════════════════ */

add_action( 'customize_register', function ( $wp ) {

	$map    = pz_color_map();
	$groups = pz_color_groups();

	foreach ( [ 'light' => '☀️ رنگ‌های حالت روز', 'dark' => '🌙 رنگ‌های حالت شب' ] as $mode => $title ) {

		$section = "pz_colors_{$mode}";

		$wp->add_section( $section, [
			'title'       => $title,
			'panel'       => 'pz_panel',
			'priority'    => $mode === 'light' ? 20 : 21,
			'description' => 'برای بازگشت به رنگ پیش‌فرض، فیلد را کاملاً خالی کنید.',
		] );

		$current_group = '';

		foreach ( $map as $key => $cfg ) {

			/* عنوان گروه */
			if ( $cfg['group'] !== $current_group ) {
				$current_group = $cfg['group'];

				$wp->add_setting( "pz_ch_{$mode}_{$current_group}", [
					'sanitize_callback' => '__return_empty_string',
				] );
				$wp->add_control( new WP_Customize_Control( $wp, "pz_ch_{$mode}_{$current_group}", [
					'section'     => $section,
					'type'        => 'hidden',
					'description' => sprintf(
						'<hr style="margin:20px 0 12px"><strong style="font-size:14px">%s</strong>',
						esc_html( $groups[ $current_group ] )
					),
				] ) );
			}

			$id = "pz_c_{$mode}_{$key}";

			$wp->add_setting( $id, [
				'default'           => $cfg[ $mode ],
				'sanitize_callback' => 'pz_sanitize_color',
				'transport'         => 'refresh',
			] );

			$desc = $cfg['desc'] ?? '';

			/* فیلدهایی که شفافیت دارند → کادر متن، بقیه → انتخابگر رنگ */
			if ( ! empty( $cfg['alpha'] ) ) {
				$wp->add_control( $id, [
					'label'       => $cfg['label'],
					'section'     => $section,
					'type'        => 'text',
					'description' => $desc . '<br><small>مثال: <code>rgba(255,255,255,.86)</code></small>',
				] );
			} else {
				$wp->add_control( new WP_Customize_Color_Control( $wp, $id, [
					'label'       => $cfg['label'],
					'section'     => $section,
					'description' => $desc,
				] ) );
			}
		}

		/* دکمه بازنشانی */
		$wp->add_setting( "pz_reset_{$mode}", [
			'default'           => false,
			'sanitize_callback' => 'wp_validate_boolean',
		] );
		$wp->add_control( "pz_reset_{$mode}", [
			'label'       => '🔄 بازگشت به رنگ‌های پیش‌فرض',
			'section'     => $section,
			'type'        => 'checkbox',
			'description' => '<strong style="color:#c00">تیک بزنید و «انتشار» را بزنید.</strong><br>'
			               . 'همه رنگ‌های این حالت به مقدار اولیه برمی‌گردند.',
			'priority'    => 999,
		] );
	}

}, 18 );


/**
 * اجرای بازنشانی
 */
add_action( 'customize_save_after', function ( $manager ) {

	foreach ( [ 'light', 'dark' ] as $mode ) {

		if ( ! get_theme_mod( "pz_reset_{$mode}", false ) ) {
			continue;
		}

		foreach ( array_keys( pz_color_map() ) as $key ) {
			remove_theme_mod( "pz_c_{$mode}_{$key}" );
		}

		remove_theme_mod( "pz_reset_{$mode}" );
	}
} );


/**
 * هشدار کنتراست در پیشخوان
 */
add_action( 'admin_notices', function () {

	if ( ! current_user_can( 'edit_theme_options' ) ) return;

	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, [ 'dashboard', 'themes' ], true ) ) return;

	$map      = pz_color_map();
	$problems = [];

	foreach ( [ 'light' => 'روز', 'dark' => 'شب' ] as $mode => $label ) {
		foreach ( $map as $key => $cfg ) {

			if ( empty( $cfg['contrast'] ) ) continue;

			$fg = pz_color( $key, $mode );
			$bg = pz_color( $cfg['contrast'], $mode );

			$ratio = pz_contrast_ratio( $fg, $bg );
			if ( $ratio === null ) continue;

			if ( $ratio < 4.5 ) {
				$problems[] = sprintf(
					'حالت %s — «%s» روی «%s»: نسبت %s (حداقل ۴.۵ لازم است)',
					$label,
					$cfg['label'],
					$map[ $cfg['contrast'] ]['label'],
					number_format( $ratio, 1 )
				);
			}
		}
	}

	if ( ! $problems ) return;

	echo '<div class="notice notice-warning is-dismissible"><p><strong>⚠️ هشدار خوانایی رنگ‌ها</strong></p><ul style="margin-inline-start:20px;list-style:disc">';
	foreach ( $problems as $p ) {
		echo '<li>' . esc_html( $p ) . '</li>';
	}
	echo '</ul><p>برای اصلاح: <a href="' . esc_url( admin_url( 'customize.php' ) ) . '">سفارشی‌سازی ← تنظیمات رفاه‌یار</a></p></div>';
} );
