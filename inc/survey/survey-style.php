<?php
/**
 * ظاهر صفحهٔ نظرسنجی — رنگ، اندازه، فاصله
 *
 * همان الگوی `inc/about-style.php` — با تکنیک sentinel
 * تا کاربر بتواند با خالی کردن فیلد به پیش‌فرض برگردد.
 *
 * @package RefahYar
 * @since   1.9.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * فهرست تنظیمات ظاهری
 *
 * key => [ برچسب, پیش‌فرض, نوع, توضیح ]
 * نوع: color | number | text
 */
function pz_sv_style_map() {
	return [

		/* ---------- کارت ---------- */
		'g_card' => [ '── کارت اصلی ──', '', 'group', '' ],
		'pz_svs_card_radius'  => [ 'گردی گوشهٔ کارت', '24', 'number', 'پیکسل — پیش‌فرض ۲۴' ],
		'pz_svs_card_pad'     => [ 'فاصلهٔ داخلی کارت', '36', 'number', 'پیکسل — پیش‌فرض ۳۶' ],
		'pz_svs_card_width'   => [ 'حداکثر عرض کارت', '820', 'number', 'پیکسل — پیش‌فرض ۸۲۰' ],
		'pz_svs_card_bg'      => [ 'رنگ پس‌زمینهٔ کارت', '', 'color', 'خالی = رنگ پیش‌فرض قالب' ],
		'pz_svs_card_border'  => [ 'رنگ حاشیهٔ کارت', '', 'color', 'خالی = رنگ پیش‌فرض قالب' ],

		/* ---------- ستاره ---------- */
		'g_star' => [ '── ستاره‌ها ──', '', 'group', '' ],
		'pz_svs_star_size'    => [ 'اندازهٔ ستاره', '29', 'number', 'پیکسل — پیش‌فرض ۲۹' ],
		'pz_svs_star_on'      => [ 'رنگ ستارهٔ انتخاب‌شده', '#f5a623', 'color', 'پیش‌فرض طلایی' ],
		'pz_svs_star_hover'   => [ 'رنگ ستاره هنگام حرکت موس', '#ffc043', 'color', 'پیش‌فرض طلایی روشن' ],
		'pz_svs_star_gap'     => [ 'فاصلهٔ بین ستاره‌ها', '4', 'number', 'پیکسل — پیش‌فرض ۴' ],

		/* ---------- سؤال ---------- */
		'g_q' => [ '── سؤال‌ها ──', '', 'group', '' ],
		'pz_svs_q_size'       => [ 'اندازهٔ متن سؤال', '15.5', 'text', 'پیکسل — پیش‌فرض ۱۵.۵' ],
		'pz_svs_q_gap'        => [ 'فاصلهٔ عمودی سؤال‌ها', '18', 'number', 'پیکسل — پیش‌فرض ۱۸' ],
		'pz_svs_q_line'       => [ 'رنگ خط جداکننده', '', 'color', 'خالی = رنگ پیش‌فرض' ],
		'pz_svs_qnum_bg'      => [ 'رنگ دایرهٔ شمارهٔ سؤال', '', 'color', 'خالی = رنگ برند' ],

		/* ---------- مرحله‌نما ---------- */
		'g_steps' => [ '── نوار مرحله ──', '', 'group', '' ],
		'pz_svs_dot_size'     => [ 'اندازهٔ دایرهٔ مرحله', '38', 'number', 'پیکسل — پیش‌فرض ۳۸' ],
		'pz_svs_steps_show'   => [ 'نمایش نوار مرحله', '1', 'checkbox', '' ],

		/* ---------- دکمه ---------- */
		'g_btn' => [ '── دکمه‌ها ──', '', 'group', '' ],
		'pz_svs_btn_h'        => [ 'ارتفاع دکمه', '54', 'number', 'پیکسل — پیش‌فرض ۵۴' ],
		'pz_svs_btn_radius'   => [ 'گردی گوشهٔ دکمه', '14', 'number', 'پیکسل — پیش‌فرض ۱۴' ],
		'pz_svs_btn_size'     => [ 'اندازهٔ متن دکمه', '16.5', 'text', 'پیکسل — پیش‌فرض ۱۶.۵' ],

		/* ---------- سربرگ صفحه ---------- */
		'g_hero' => [ '── سربرگ صفحه ──', '', 'group', '' ],
		'pz_svs_hero_pad'     => [ 'ارتفاع سربرگ', '54', 'number', 'پیکسل — پیش‌فرض ۵۴' ],
		'pz_svs_hero_title'   => [ 'اندازهٔ عنوان سربرگ', '31', 'number', 'پیکسل — پیش‌فرض ۳۱' ],
	];
}

/* =========================================================
 * خواندن یک تنظیم ظاهری
 * ======================================================= */
function pz_svs( $key ) {
	$map = pz_sv_style_map();
	$def = isset( $map[ $key ] ) ? $map[ $key ][1] : '';
	$val = get_theme_mod( $key, '__unset__' );

	if ( '__unset__' === $val ) {
		return $def;
	}
	$val = trim( (string) $val );
	return ( '' === $val ) ? $def : $val;
}

/* =========================================================
 * ثبت در سفارشی‌ساز
 * ======================================================= */
add_action( 'customize_register', function ( $wp ) {

	$wp->add_section( 'pz_sv_style', [
		'title'       => '🎨 ظاهر نظرسنجی',
		'panel'       => 'pz_sv_panel',   // بعداً panels.php جابه‌جا می‌کند
		'priority'    => 30,
		'description' => 'برای بازگشت به مقدار پیش‌فرض، فیلد را کاملاً خالی کنید.',
	] );

	foreach ( pz_sv_style_map() as $key => $cfg ) {
		list( $label, $default, $type, $desc ) = $cfg;

		/* عنوان گروه */
		if ( 'group' === $type ) {
			$wp->add_setting( $key, [
				'default'           => '',
				'sanitize_callback' => '__return_empty_string',
			] );
			$wp->add_control( new WP_Customize_Control( $wp, $key, [
				'label'       => $label,
				'section'     => 'pz_sv_style',
				'type'        => 'hidden',
				'description' => '<strong style="display:block;margin:14px 0 4px;font-size:13px;'
					. 'color:#2e9f8b">' . esc_html( $label ) . '</strong>',
			] ) );
			continue;
		}

		$sanitize = 'sanitize_text_field';
		if ( 'color' === $type )    $sanitize = 'sanitize_hex_color';
		if ( 'checkbox' === $type ) $sanitize = function ( $v ) { return $v ? 1 : 0; };

		$wp->add_setting( $key, [
			'default'           => $default,
			'sanitize_callback' => $sanitize,
			'transport'         => 'refresh',
		] );

		if ( 'color' === $type ) {
			$wp->add_control( new WP_Customize_Color_Control( $wp, $key, [
				'label'       => $label,
				'section'     => 'pz_sv_style',
				'description' => $desc,
			] ) );
		} else {
			$wp->add_control( $key, [
				'label'       => $label,
				'section'     => 'pz_sv_style',
				'type'        => ( 'number' === $type ) ? 'number' : ( 'checkbox' === $type ? 'checkbox' : 'text' ),
				'description' => $desc,
			] );
		}
	}
} );

/* =========================================================
 * تولید CSS پویا — فقط در صفحهٔ نظرسنجی
 * ======================================================= */
add_action( 'wp_head', function () {

	if ( ! is_page_template( 'page-survey.php' ) ) {
		return;
	}

	$css = '';

	/* --- کارت --- */
	$css .= '.pz-sv-wrap{max-width:' . (int) pz_svs( 'pz_svs_card_width' ) . 'px}';
	$css .= '.pz-sv-card{'
		. 'border-radius:' . (int) pz_svs( 'pz_svs_card_radius' ) . 'px;'
		. 'padding:' . (int) pz_svs( 'pz_svs_card_pad' ) . 'px ' . max( 16, (int) pz_svs( 'pz_svs_card_pad' ) - 4 ) . 'px;';
	if ( $c = pz_svs( 'pz_svs_card_bg' ) )     $css .= 'background:' . esc_attr( $c ) . ';';
	if ( $c = pz_svs( 'pz_svs_card_border' ) ) $css .= 'border-color:' . esc_attr( $c ) . ';';
	$css .= '}';

	/* --- ستاره --- */
	$ss = (int) pz_svs( 'pz_svs_star_size' );
	$css .= '.pz-sv-star svg{width:' . $ss . 'px;height:' . $ss . 'px}';
	$css .= '.pz-sv-stars{gap:' . (int) pz_svs( 'pz_svs_star_gap' ) . 'px}';

	$on = pz_svs( 'pz_svs_star_on' );
	if ( $on ) {
		$css .= '.pz-sv-radio:checked ~ .pz-sv-star svg,'
			. '.pz-sv-radio:checked + .pz-sv-star svg{fill:' . esc_attr( $on ) . ';stroke:' . esc_attr( $on ) . '}';
	}
	$hv = pz_svs( 'pz_svs_star_hover' );
	if ( $hv ) {
		$css .= '.pz-sv-star:hover svg,.pz-sv-star:hover ~ .pz-sv-star svg{'
			. 'fill:' . esc_attr( $hv ) . ' !important;stroke:' . esc_attr( $hv ) . ' !important}';
	}

	/* --- سؤال --- */
	$css .= '.pz-sv-qtext{font-size:' . esc_attr( pz_svs( 'pz_svs_q_size' ) ) . 'px}';
	$qg = (int) pz_svs( 'pz_svs_q_gap' );
	$css .= '.pz-sv-q{padding-block:' . $qg . 'px}';
	if ( $c = pz_svs( 'pz_svs_q_line' ) )  $css .= '.pz-sv-q{border-bottom-color:' . esc_attr( $c ) . '}';
	if ( $c = pz_svs( 'pz_svs_qnum_bg' ) ) $css .= '.pz-sv-qnum{background:' . esc_attr( $c ) . '22;color:' . esc_attr( $c ) . '}';

	/* --- مرحله‌نما --- */
	$ds = (int) pz_svs( 'pz_svs_dot_size' );
	$css .= '.pz-sv-dot{width:' . $ds . 'px;height:' . $ds . 'px}';
	$css .= '.pz-sv-step::before{top:' . (int) ( $ds / 2 ) . 'px}';
	if ( ! pz_svs( 'pz_svs_steps_show' ) ) {
		$css .= '.pz-sv-steps{display:none}';
	}

	/* --- دکمه --- */
	$css .= '.pz-sv-btn{'
		. 'height:' . (int) pz_svs( 'pz_svs_btn_h' ) . 'px;'
		. 'border-radius:' . (int) pz_svs( 'pz_svs_btn_radius' ) . 'px;'
		. 'font-size:' . esc_attr( pz_svs( 'pz_svs_btn_size' ) ) . 'px}';
	$css .= '.pz-sv-result-actions .pz-sv-btn{height:' . (int) pz_svs( 'pz_svs_btn_h' ) . 'px}';

	/* --- سربرگ --- */
	$css .= '.pz-sv-page .page-hero{padding-block:' . (int) pz_svs( 'pz_svs_hero_pad' ) . 'px}';
	$css .= '.pz-sv-page .page-hero h1{font-size:' . (int) pz_svs( 'pz_svs_hero_title' ) . 'px}';

	if ( $css ) {
		echo "\n<style id=\"pz-survey-style\">" . $css . "</style>\n"; // phpcs:ignore
	}
}, 99 );
