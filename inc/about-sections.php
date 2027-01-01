<?php
/**
 * چیدمان بخش‌های صفحه «درباره ما»
 *
 * کارفرما می‌تواند هر بخش را خاموش کند یا ترتیبش را عوض کند —
 * دقیقاً مثل «چیدمان بخش‌ها» در صفحه اصلی.
 *
 * @package RefahYar
 * @since   1.5.3
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * فهرست بخش‌های صفحه درباره ما
 */
function pz_about_sections_list() {
	return [
		'slider'   => [ 'label' => 'اسلایدشو (بالای صفحه)', 'order' => 10 ],
		'intro'    => [ 'label' => 'بخش معرفی',             'order' => 20 ],
		'timeline' => [ 'label' => 'خط زمانی (داستان ما)',  'order' => 30 ],
		'stats'    => [ 'label' => 'آمار',                  'order' => 40 ],
		'mission'  => [ 'label' => 'مأموریت و چشم‌انداز',    'order' => 50 ],
		'values'   => [ 'label' => 'ارزش‌های ما',            'order' => 60 ],
		'cta'      => [ 'label' => 'دعوت به اقدام',         'order' => 70 ],
	];
}

/**
 * بخش‌های فعال، مرتب‌شده بر اساس ترتیب انتخابی کاربر
 */
function pz_about_active_sections() {
	$all    = pz_about_sections_list();
	$active = [];

	foreach ( $all as $key => $data ) {
		if ( ! get_theme_mod( "pz_absec_{$key}_on", true ) ) {
			continue;
		}
		$active[ $key ] = (int) get_theme_mod( "pz_absec_{$key}_order", $data['order'] );
	}

	asort( $active );
	return array_keys( $active );
}

/**
 * ثبت کنترل‌های چیدمان در Customizer
 */
add_action( 'customize_register', function ( $wp ) {

	$wp->add_section( 'pz_about_layout', [
		'title'       => '🧩 چیدمان صفحه درباره ما',
		'panel'       => 'pz_panel',
		'description' => 'هر بخش را می‌توانید خاموش کنید یا ترتیبش را عوض کنید. عدد کوچک‌تر = بالاتر.',
		'priority'    => 11,
	] );

	foreach ( pz_about_sections_list() as $key => $data ) {

		/* تیک نمایش */
		$wp->add_setting( "pz_absec_{$key}_on", [
			'default'           => true,
			'sanitize_callback' => 'wp_validate_boolean',
			'transport'         => 'refresh',
		] );
		$wp->add_control( "pz_absec_{$key}_on", [
			'label'   => '☑ ' . $data['label'],
			'section' => 'pz_about_layout',
			'type'    => 'checkbox',
		] );

		/* ترتیب */
		$wp->add_setting( "pz_absec_{$key}_order", [
			'default'           => $data['order'],
			'sanitize_callback' => 'absint',
			'transport'         => 'refresh',
		] );
		$wp->add_control( "pz_absec_{$key}_order", [
			'label'       => '↕ ترتیب ' . $data['label'],
			'section'     => 'pz_about_layout',
			'type'        => 'number',
			'input_attrs' => [ 'min' => 1, 'max' => 99, 'step' => 1 ],
		] );
	}
} );
