<?php
/**
 * سیستم دکمه‌های دلخواه
 *
 * امکان افزودن، حذف و تنظیم دکمه در هر بخش صفحه اصلی
 * بدون نیاز به کدنویسی.
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * جایگاه‌های ممکن برای دکمه
 */
function pz_button_slots() {
	return [
		'hero'     => 'زیر متن هیرو',
		'services' => 'زیر کارت‌های خدمات',
		'tabs'     => 'زیر بخش تب‌ها',
		'stats'    => 'زیر بخش آمار',
		'cta'      => 'داخل کادر فراخوان',
		'about'    => 'انتهای صفحه درباره ما',
		'footer'   => 'بالای فوتر',
	];
}

/**
 * حداکثر تعداد دکمه دلخواه
 */
function pz_button_max() {
	return 6;
}

/**
 * آیکون یک دکمهٔ دلخواه
 *
 * اگر کاربر «آیکون دلخواه» را انتخاب کرده باشد، متن کادر دستی خوانده می‌شود.
 *
 * @since 1.9.4
 */
function pz_cbtn_icon( $i ) {
	/* از نسخه ۱.۹.۵ همان تابع مشترک استفاده می‌شود تا منطق
	   «آیکون دلخواه» فقط در یک جا نگهداری شود. */
	return pz_btn_icon( "pz_cbtn{$i}", '←' );
}

/**
 * دریافت دکمه‌های یک جایگاه
 */
function pz_buttons_for( $slot ) {
	$out = [];

	for ( $i = 1; $i <= pz_button_max(); $i++ ) {

		if ( get_theme_mod( "pz_cbtn{$i}_slot", '' ) !== $slot ) {
			continue;
		}

		$text = get_theme_mod( "pz_cbtn{$i}_text", '' );
		if ( ! $text ) {
			continue;
		}

		$out[] = [
			'text'  => $text,
			'url'   => get_theme_mod( "pz_cbtn{$i}_url", '#' ),
			'style' => get_theme_mod( "pz_cbtn{$i}_style", 'filled' ),
			'icon'  => pz_cbtn_icon( $i ),
			'size'  => get_theme_mod( "pz_cbtn{$i}_size", 'md' ),
			'align' => get_theme_mod( "pz_cbtn{$i}_align", 'right' ),
			'blank' => get_theme_mod( "pz_cbtn{$i}_blank", false ),
		];
	}

	return $out;
}

/**
 * نمایش دکمه‌های یک جایگاه
 */
function pz_render_buttons( $slot ) {
	$buttons = pz_buttons_for( $slot );
	if ( ! $buttons ) {
		return;
	}

	$align = $buttons[0]['align'];

	printf(
		'<div class="pz-btn-group" style="text-align:%s">',
		esc_attr( $align )
	);

	foreach ( $buttons as $b ) {
		$cls = 'btn';
		if ( $b['style'] === 'filled' ) $cls .= ' filled';
		if ( $b['style'] === 'ghost' )  $cls .= ' ghost';
		if ( $b['size'] === 'sm' )      $cls .= ' btn-sm';
		if ( $b['size'] === 'lg' )      $cls .= ' btn-lg';

		/* اموجی نمی‌چرخد — نسخه ۱.۹.۴ */
		$dot_cls = pz_icon_is_arrow( $b['icon'] ) ? 'dot' : 'dot dot-em';

		printf(
			'<a href="%s"%s class="%s"><span class="%s">%s</span><span class="label">%s</span></a>',
			esc_url( $b['url'] ),
			$b['blank'] ? ' target="_blank" rel="noopener"' : '',
			esc_attr( $cls ),
			esc_attr( $dot_cls ),
			esc_html( $b['icon'] ),
			esc_html( $b['text'] )
		);
	}

	echo '</div>';
}

/**
 * ثبت کنترل‌های Customizer
 */
add_action( 'customize_register', function ( $wp ) {

	$wp->add_section( 'pz_custom_buttons', [
		'title'       => '🔘 دکمه‌های دلخواه',
		'panel'       => 'pz_panel',
		'priority'    => 45,
		'description' => 'تا ' . pz_button_max() . ' دکمه در هر جای صفحه اصلی. '
		               . 'برای حذف یک دکمه، متن آن را خالی بگذارید.',
	] );

	$slots = [ '' => '— نمایش داده نشود —' ] + pz_button_slots();

	for ( $i = 1; $i <= pz_button_max(); $i++ ) {

		/* عنوان جداکننده */
		$wp->add_setting( "pz_cbtn{$i}_head", [
			'sanitize_callback' => '__return_empty_string',
		] );
		$wp->add_control( new WP_Customize_Control( $wp, "pz_cbtn{$i}_head", [
			'section'     => 'pz_custom_buttons',
			'type'        => 'hidden',
			'description' => "<hr style='margin:18px 0 10px'><strong style='font-size:14px'>دکمه شماره {$i}</strong>",
		] ) );

		/* متن */
		$wp->add_setting( "pz_cbtn{$i}_text", [
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		] );
		$wp->add_control( "pz_cbtn{$i}_text", [
			'label'   => 'متن دکمه',
			'section' => 'pz_custom_buttons',
			'type'    => 'text',
		] );

		/* لینک */
		$wp->add_setting( "pz_cbtn{$i}_url", [
			'default'           => '#',
			'sanitize_callback' => 'sanitize_text_field',
		] );
		$wp->add_control( "pz_cbtn{$i}_url", [
			'label'       => 'لینک',
			'section'     => 'pz_custom_buttons',
			'type'        => 'text',
			'description' => 'مثال: <code>/about</code> یا <code>#services</code>',
		] );

		/* جایگاه */
		$wp->add_setting( "pz_cbtn{$i}_slot", [
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		] );
		$wp->add_control( "pz_cbtn{$i}_slot", [
			'label'   => 'کجا نمایش داده شود',
			'section' => 'pz_custom_buttons',
			'type'    => 'select',
			'choices' => $slots,
		] );

		/* استایل */
		$wp->add_setting( "pz_cbtn{$i}_style", [
			'default'           => 'filled',
			'sanitize_callback' => 'sanitize_text_field',
		] );
		$wp->add_control( "pz_cbtn{$i}_style", [
			'label'   => 'استایل',
			'section' => 'pz_custom_buttons',
			'type'    => 'select',
			'choices' => [
				'filled'  => 'پر',
				'outline' => 'خطی',
				'ghost'   => 'محو',
			],
		] );

		/* اندازه */
		$wp->add_setting( "pz_cbtn{$i}_size", [
			'default'           => 'md',
			'sanitize_callback' => 'sanitize_text_field',
		] );
		$wp->add_control( "pz_cbtn{$i}_size", [
			'label'   => 'اندازه',
			'section' => 'pz_custom_buttons',
			'type'    => 'select',
			'choices' => [
				'sm' => 'کوچک',
				'md' => 'متوسط',
				'lg' => 'بزرگ',
			],
		] );

		/* آیکون — نسخه ۱.۹.۵ : همان تابع مشترک بقیهٔ دکمه‌ها
		   (منوی کشویی + کادر دلخواه با active_callback) */
		pz_icon_control( $wp, "pz_cbtn{$i}", '🔘 آیکون دایره', 'pz_custom_buttons', '←' );

		/* چیدمان */
		$wp->add_setting( "pz_cbtn{$i}_align", [
			'default'           => 'right',
			'sanitize_callback' => 'sanitize_text_field',
		] );
		$wp->add_control( "pz_cbtn{$i}_align", [
			'label'   => 'چیدمان',
			'section' => 'pz_custom_buttons',
			'type'    => 'select',
			'choices' => [
				'right'  => 'راست',
				'center' => 'وسط',
				'left'   => 'چپ',
			],
		] );

		/* تب جدید */
		$wp->add_setting( "pz_cbtn{$i}_blank", [
			'default'           => false,
			'sanitize_callback' => 'wp_validate_boolean',
		] );
		$wp->add_control( "pz_cbtn{$i}_blank", [
			'label'   => 'باز شدن در تب جدید',
			'section' => 'pz_custom_buttons',
			'type'    => 'checkbox',
		] );
	}
} , 25 );
