<?php
/**
 * مدیریت بخش‌های صفحه اصلی
 * امکان حذف، نمایش و جابه‌جایی هر بخش بدون کدنویسی
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * فهرست بخش‌های موجود
 */
function pz_sections_list() {
	return [
		'hero'     => [ 'label' => 'هیرو (بالای صفحه)', 'order' => 10 ],
		'services' => [ 'label' => 'کارت‌های خدمات',     'order' => 20 ],
		'tabs'     => [ 'label' => 'تب‌های طرح ویژه',    'order' => 30 ],
		'stats'    => [ 'label' => 'آمار و ارقام',       'order' => 40 ],
		'cta'      => [ 'label' => 'فراخوان عضویت',      'order' => 50 ],
		'posts'    => [ 'label' => 'آخرین اخبار',        'order' => 60 ],
		'custom'   => [ 'label' => 'بخش دلخواه (HTML)',  'order' => 70 ],
	];
}

/**
 * بخش‌های فعال، مرتب‌شده بر اساس ترتیب انتخابی کاربر
 */
function pz_active_sections() {
	$all    = pz_sections_list();
	$active = [];

	foreach ( $all as $key => $data ) {
		// پیش‌فرض: همه فعال به‌جز اخبار و دلخواه
		$default_on = ! in_array( $key, [ 'posts', 'custom' ], true );

		if ( ! get_theme_mod( "pz_sec_{$key}_on", $default_on ) ) {
			continue;
		}

		$active[ $key ] = (int) get_theme_mod( "pz_sec_{$key}_order", $data['order'] );
	}

	asort( $active );
	return array_keys( $active );
}

/**
 * ثبت کنترل‌های بخش‌ها در Customizer
 */
add_action( 'customize_register', function ( $wp ) {

	$wp->add_section( 'pz_layout', [
		'title'       => '🧩 چیدمان بخش‌ها',
		'panel'       => 'pz_panel',
		'priority'    => 1,
		'description' => 'هر بخش را می‌توانید خاموش کنید یا ترتیبش را عوض کنید. عدد کمتر = بالاتر.',
	] );

	foreach ( pz_sections_list() as $key => $data ) {

		$default_on = ! in_array( $key, [ 'posts', 'custom' ], true );

		/* نمایش / عدم نمایش */
		$wp->add_setting( "pz_sec_{$key}_on", [
			'default'           => $default_on,
			'sanitize_callback' => 'wp_validate_boolean',
		] );
		$wp->add_control( "pz_sec_{$key}_on", [
			'label'   => '👁 نمایش: ' . $data['label'],
			'section' => 'pz_layout',
			'type'    => 'checkbox',
		] );

		/* ترتیب */
		$wp->add_setting( "pz_sec_{$key}_order", [
			'default'           => $data['order'],
			'sanitize_callback' => 'absint',
		] );
		$wp->add_control( "pz_sec_{$key}_order", [
			'label'       => '↕ ترتیب: ' . $data['label'],
			'section'     => 'pz_layout',
			'type'        => 'number',
			'input_attrs' => [ 'min' => 1, 'max' => 99, 'step' => 1 ],
		] );
	}

	/* ═══════════ بخش دلخواه ═══════════ */
	$wp->add_section( 'pz_custom_sec', [
		'title'       => '✏️ بخش دلخواه',
		'panel'       => 'pz_panel',
		'description' => 'هر محتوای HTML یا شورت‌کد که بخواهید. برای فعال‌سازی، در «چیدمان بخش‌ها» تیکش را بزنید.',
	] );

	$wp->add_setting( 'pz_custom_title', [
		'default' => '', 'sanitize_callback' => 'sanitize_text_field',
	] );
	$wp->add_control( 'pz_custom_title', [
		'label' => 'تیتر بخش', 'section' => 'pz_custom_sec', 'type' => 'text',
	] );

	$wp->add_setting( 'pz_custom_sub', [
		'default' => '', 'sanitize_callback' => 'sanitize_text_field',
	] );
	$wp->add_control( 'pz_custom_sub', [
		'label' => 'زیرعنوان', 'section' => 'pz_custom_sec', 'type' => 'text',
	] );

	$wp->add_setting( 'pz_custom_html', [
		'default' => '', 'sanitize_callback' => 'wp_kses_post',
	] );
	$wp->add_control( 'pz_custom_html', [
		'label'       => 'محتوا (HTML یا شورت‌کد)',
		'section'     => 'pz_custom_sec',
		'type'        => 'textarea',
		'description' => 'مثال: [contact-form-7 id="123"]',
	] );

	/* ═══════════ بخش اخبار ═══════════ */
	$wp->add_section( 'pz_posts_sec', [
		'title' => '📰 بخش اخبار',
		'panel' => 'pz_panel',
	] );

	$wp->add_setting( 'pz_posts_title', [
		'default' => 'آخرین اخبار', 'sanitize_callback' => 'sanitize_text_field',
	] );
	$wp->add_control( 'pz_posts_title', [
		'label' => 'تیتر بخش', 'section' => 'pz_posts_sec', 'type' => 'text',
	] );

	$wp->add_setting( 'pz_posts_sub', [
		'default' => 'تازه‌ترین اطلاعیه‌ها و رویدادها', 'sanitize_callback' => 'sanitize_text_field',
	] );
	$wp->add_control( 'pz_posts_sub', [
		'label' => 'زیرعنوان', 'section' => 'pz_posts_sec', 'type' => 'text',
	] );

	$wp->add_setting( 'pz_posts_count', [
		'default' => 3, 'sanitize_callback' => 'absint',
	] );
	$wp->add_control( 'pz_posts_count', [
		'label'       => 'تعداد نمایش',
		'section'     => 'pz_posts_sec',
		'type'        => 'number',
		'input_attrs' => [ 'min' => 1, 'max' => 12 ],
	] );
}, 20 );
