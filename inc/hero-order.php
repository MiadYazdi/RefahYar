<?php
/**
 * چیدمان اجزای بخش هیرو
 *
 * تا نسخه ۱.۹.۵ ترتیب اجزای هیرو در فایل قالب ثابت بود:
 *   متن بالای تیتر → تیتر → شعار → توضیحات → دکمه
 *
 * کارفرما می‌خواهد دکمه را بالای متن ببرد. به‌جای جابه‌جا کردن
 * دستی در کد (که دفعهٔ بعد باز باید کد عوض شود)، همان الگوی
 * «🧩 چیدمان بخش‌ها» (inc/sections.php) را اینجا هم پیاده می‌کنیم:
 * هر جزء یک عدد ترتیب می‌گیرد — عدد کمتر = بالاتر.
 *
 * @package RefahYar
 * @since   1.9.6
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * اجزای بخش هیرو با ترتیب پیش‌فرض
 *
 * ترتیب پیش‌فرض دقیقاً همان چیزی است که الان روی سایت است،
 * تا به‌روزرسانی ظاهر سایت را عوض نکند.
 *
 * @return array
 */
function pz_hero_parts() {
	return [
		'eyebrow' => [ 'label' => 'متن بالای تیتر', 'order' => 10 ],
		'title'   => [ 'label' => 'تیتر اصلی',      'order' => 20 ],
		'tagline' => [ 'label' => 'شعار',           'order' => 30 ],
		'desc'    => [ 'label' => 'توضیحات',        'order' => 40 ],
		'btn'     => [ 'label' => 'دکمه',           'order' => 50 ],
	];
}

/**
 * اجزای هیرو مرتب‌شده بر اساس انتخاب کاربر
 *
 * @return string[]  کلیدها به ترتیب نمایش
 */
function pz_hero_order() {
	$sorted = [];

	foreach ( pz_hero_parts() as $key => $data ) {
		$sorted[ $key ] = (int) get_theme_mod(
			"pz_hero_{$key}_order",
			$data['order']
		);
	}

	asort( $sorted );
	return array_keys( $sorted );
}

/**
 * ثبت کنترل‌های ترتیب در سفارشی‌ساز
 *
 * priority 12 → بعد از customizer.php (که بخش pz_hero را می‌سازد)
 */
add_action( 'customize_register', function ( $wp ) {

	if ( ! $wp->get_section( 'pz_hero' ) ) {
		return;   // بخش وجود ندارد → بی‌صدا رد شو
	}

	/* راهنما */
	$wp->add_setting( 'pz_hero_order_note', [
		'sanitize_callback' => '__return_empty_string',
	] );
	$wp->add_control( new WP_Customize_Control( $wp, 'pz_hero_order_note', [
		'section'     => 'pz_hero',
		'type'        => 'hidden',
		'priority'    => 200,
		'description' => '<hr style="margin:20px 0 12px">'
		               . '<strong style="font-size:14px">🔀 ترتیب نمایش اجزا</strong><br>'
		               . '<span style="color:#666">عدد کمتر = بالاتر.<br>'
		               . 'مثال: اگر می‌خواهید دکمه بالای همه باشد، '
		               . 'عدد دکمه را <b>۵</b> بگذارید.</span>',
	] ) );

	$priority = 201;

	foreach ( pz_hero_parts() as $key => $data ) {

		$wp->add_setting( "pz_hero_{$key}_order", [
			'default'           => $data['order'],
			'sanitize_callback' => 'absint',
			'transport'         => 'refresh',
		] );

		$wp->add_control( "pz_hero_{$key}_order", [
			'label'       => '🔀 ترتیب: ' . $data['label'],
			'section'     => 'pz_hero',
			'type'        => 'number',
			'priority'    => $priority++,
			'input_attrs' => [ 'min' => 1, 'max' => 99, 'step' => 1 ],
		] );
	}

}, 12 );
