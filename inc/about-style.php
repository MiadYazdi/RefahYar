<?php
/**
 * تنظیمات ظاهری صفحه «درباره ما»
 *
 * رنگ · اندازه فونت · فاصله · گردی — برای هر بخش جداگانه
 * همه به‌صورت متغیر CSS خروجی می‌گیرند تا قالب دست‌نخورده بماند.
 *
 * @package RefahYar
 * @since   1.5.6
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * فهرست تنظیمات ظاهری
 *
 * هر ردیف: [ کلید, برچسب, نوع, پیش‌فرض, حداقل, حداکثر, متغیر CSS, واحد ]
 */
function pz_about_style_fields() {
	return [

		/* ───── عنوان بخش‌ها (sec-head) ───── */
		'head' => [
			'label'  => '📌 عنوان بخش‌ها',
			'fields' => [
				[ 'pz_abs_h2_size',   'اندازه عنوان',        'num', 30, 16, 60, '--pz-abs-h2-size',   'px' ],
				[ 'pz_abs_h2_color',  'رنگ عنوان',           'col', '', 0, 0,  '--pz-abs-h2-color',  '' ],
				[ 'pz_abs_sub_size',  'اندازه زیرعنوان',     'num', 16, 11, 28, '--pz-abs-sub-size',  'px' ],
				[ 'pz_abs_sub_color', 'رنگ زیرعنوان',        'col', '', 0, 0,  '--pz-abs-sub-color', '' ],
				[ 'pz_abs_gap',       'فاصله زیر عنوان',     'num', 54, 10, 120, '--pz-abs-gap',      'px' ],
			],
		],

		/* ───── فاصله بین بخش‌ها ───── */
		'space' => [
			'label'  => '↕ فاصله‌ها',
			'fields' => [
				[ 'pz_abs_sec_pad', 'فاصله عمودی هر بخش', 'num', 70, 10, 200, '--pz-abs-sec-pad', 'px' ],
				[ 'pz_abs_radius',  'گردی گوشه کارت‌ها',   'num', 24, 0,  50,  '--pz-abs-radius',  'px' ],
			],
		],

		/* ───── بخش معرفی ───── */
		'intro' => [
			'label'  => '📝 بخش معرفی',
			'fields' => [
				[ 'pz_abs_intro_size',  'اندازه متن',      'num', 15, 11, 26, '--pz-abs-intro-size',  'px' ],
				[ 'pz_abs_intro_lh',    'فاصله خطوط ×۱۰',  'num', 25, 14, 40, '--pz-abs-intro-lh',    '' ],
				[ 'pz_abs_intro_color', 'رنگ متن',         'col', '', 0, 0,  '--pz-abs-intro-color', '' ],
				[ 'pz_abs_intro_bg',    'رنگ پس‌زمینه',    'col', '', 0, 0,  '--pz-abs-intro-bg',    '' ],
			],
		],

		/* ───── آمار ───── */
		'stats' => [
			'label'  => '📊 کارت‌های آمار',
			'fields' => [
				[ 'pz_abs_stat_num_size', 'اندازه عدد',       'num', 26, 14, 60, '--pz-abs-stat-num',   'px' ],
				[ 'pz_abs_stat_lbl_size', 'اندازه برچسب',     'num', 14, 10, 24, '--pz-abs-stat-lbl',   'px' ],
				[ 'pz_abs_stat_num_c',    'رنگ عدد',          'col', '', 0, 0,  '--pz-abs-stat-num-c', '' ],
				[ 'pz_abs_stat_bg',       'رنگ پس‌زمینه کارت', 'col', '', 0, 0,  '--pz-abs-stat-bg',    '' ],
				[ 'pz_abs_stat_ico_bg',   'رنگ پشت آیکون',    'col', '', 0, 0,  '--pz-abs-stat-ico-bg','' ],
			],
		],

		/* ───── مأموریت و چشم‌انداز ───── */
		'mv' => [
			'label'  => '🎯 مأموریت و چشم‌انداز',
			'fields' => [
				[ 'pz_abs_mv_title_size', 'اندازه عنوان کارت', 'num', 20, 13, 34, '--pz-abs-mv-title', 'px' ],
				[ 'pz_abs_mv_text_size',  'اندازه متن',        'num', 15, 11, 24, '--pz-abs-mv-text',  'px' ],
				[ 'pz_abs_mv_bg',         'رنگ پس‌زمینه',      'col', '', 0, 0,  '--pz-abs-mv-bg',    '' ],
				[ 'pz_abs_mv_ico_bg',     'رنگ پشت آیکون',     'col', '', 0, 0,  '--pz-abs-mv-ico',   '' ],
			],
		],

		/* ───── ارزش‌ها ───── */
		'val' => [
			'label'  => '💎 کارت‌های ارزش',
			'fields' => [
				[ 'pz_abs_val_title_size', 'اندازه عنوان', 'num', 19, 12, 32, '--pz-abs-val-title', 'px' ],
				[ 'pz_abs_val_text_size',  'اندازه متن',   'num', 14, 10, 22, '--pz-abs-val-text',  'px' ],
				[ 'pz_abs_val_bg',         'رنگ پس‌زمینه', 'col', '', 0, 0,  '--pz-abs-val-bg',    '' ],
			],
		],

		/* ───── دعوت به اقدام ───── */
		'cta' => [
			'label'  => '📣 کادر دعوت',
			'fields' => [
				[ 'pz_abs_cta_title_size', 'اندازه عنوان', 'num', 28, 16, 48, '--pz-abs-cta-title', 'px' ],
				[ 'pz_abs_cta_text_size',  'اندازه متن',   'num', 15, 11, 24, '--pz-abs-cta-text',  'px' ],
				[ 'pz_abs_cta_bg',         'رنگ ۱',        'col', '', 0, 0,  '--pz-abs-cta-bg',    '' ],
				[ 'pz_abs_cta_bg2',        'رنگ ۲',        'col', '', 0, 0,  '--pz-abs-cta-bg2',   '' ],
				[ 'pz_abs_cta_ink',        'رنگ متن',      'col', '', 0, 0,  '--pz-abs-cta-ink',   '' ],
			],
		],
	];
}

/**
 * تولید CSS از تنظیمات
 */
function pz_about_style_css() {
	$out = '';

	foreach ( pz_about_style_fields() as $group ) {
		foreach ( $group['fields'] as $f ) {
			list( $id, $label, $type, $def, $min, $max, $var, $unit ) = $f;

			if ( $type === 'col' ) {
				$v = get_theme_mod( $id, '' );
				if ( $v ) $out .= $var . ':' . esc_attr( $v ) . ';';
			} else {
				$v = (int) get_theme_mod( $id, 0 );
				/* فقط اگر کاربر عوض کرده باشد */
				if ( $v > 0 && $v !== (int) $def ) {
					$val = ( $unit === '' ) ? ( $v / 10 ) : $v . $unit;
					$out .= $var . ':' . $val . ';';
				}
			}
		}
	}

	return $out ? ':root{' . $out . '}' : '';
}

/**
 * ثبت کنترل‌ها
 */
add_action( 'customize_register', function ( $wp ) {

	$wp->add_section( 'pz_about_style', [
		'title'       => '🎨 ظاهر صفحه درباره ما',
		'panel'       => 'pz_panel',
		'description' => 'رنگ، اندازه فونت و فاصله‌های هر بخش. مقدار خالی = استفاده از رنگ برند.',
		'priority'    => 14,
	] );

	foreach ( pz_about_style_fields() as $key => $group ) {

		/* عنوان گروه به‌صورت یک کنترل خوانا */
		$wp->add_setting( "pz_abs_hd_{$key}", [
			'default'           => '',
			'sanitize_callback' => '__return_empty_string',
		] );
		$wp->add_control( "pz_abs_hd_{$key}", [
			'label'   => '━━━ ' . $group['label'],
			'section' => 'pz_about_style',
			'type'    => 'hidden',
		] );

		foreach ( $group['fields'] as $f ) {
			list( $id, $label, $type, $def, $min, $max, $var, $unit ) = $f;

			if ( $type === 'col' ) {
				$wp->add_setting( $id, [
					'default'           => '',
					'sanitize_callback' => 'sanitize_hex_color',
					'transport'         => 'refresh',
				] );
				$wp->add_control( new WP_Customize_Color_Control( $wp, $id, [
					'label'   => $group['label'] . ' — ' . $label,
					'section' => 'pz_about_style',
				] ) );
			} else {
				$wp->add_setting( $id, [
					'default'           => $def,
					'sanitize_callback' => 'absint',
					'transport'         => 'refresh',
				] );
				$wp->add_control( $id, [
					'label'       => $group['label'] . ' — ' . $label,
					'section'     => 'pz_about_style',
					'type'        => 'number',
					'input_attrs' => [ 'min' => $min, 'max' => $max, 'step' => 1 ],
				] );
			}
		}
	}
} );
