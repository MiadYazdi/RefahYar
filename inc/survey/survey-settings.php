<?php
/**
 * تنظیمات نظرسنجی — سؤال‌ها با برچسب اختصاصی
 *
 * هر سؤال مجموعهٔ برچسب مخصوص خودش را دارد
 * (مثلاً «خیلی راحت» برای سؤال رزرو، «حتماً» برای سؤال بازگشت)
 *
 * @package RefahYar
 * @since   1.9.3
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * تعداد حداکثر سؤال‌ها
 */
define( 'PZ_SV_MAX_Q', 10 );

/**
 * سؤال‌های پیش‌فرض همراه برچسب‌هایشان
 *
 * هر ردیف: [ متن سؤال, برچسب ۵ ستاره تا ۱ ستاره ]
 * ترتیب برچسب‌ها از بهترین (۵) به بدترین (۱)
 */
function pz_sv_default_questions() {
	return [
		1 => [
			'text'   => 'فرآیند رزرو هتل برای شما چقدر ساده و راحت بود؟',
			'labels' => [ 'خیلی راحت', 'راحت', 'متوسط', 'سخت', 'خیلی سخت' ],
		],
		2 => [
			'text'   => 'اطلاع‌رسانی و پاسخگویی تیم رزرو در زمان ثبت و پیگیری رزرو را چگونه ارزیابی می‌کنید؟',
			'labels' => [ 'خیلی خوب', 'خوب', 'متوسط', 'ضعیف', 'خیلی ضعیف' ],
		],
		3 => [
			'text'   => 'در مجموع از نحوه پذیرش و تحویل اتاق در زمان ورود چقدر رضایت داشتید؟',
			'labels' => [ 'خیلی زیاد', 'زیاد', 'متوسط', 'کم', 'خیلی کم' ],
		],
		4 => [
			'text'   => 'نظافت اتاق و فضاهای عمومی هتل را چگونه ارزیابی می‌کنید؟',
			'labels' => [ 'خیلی خوب', 'خوب', 'متوسط', 'ضعیف', 'خیلی ضعیف' ],
		],
		5 => [
			'text'   => 'کیفیت و خدمات صبحانه را چگونه ارزیابی می‌کنید؟',
			'labels' => [ 'خیلی خوب', 'خوب', 'متوسط', 'ضعیف', 'خیلی ضعیف' ],
		],
		6 => [
			'text'   => 'در مجموع، اگر مجدداً برای سفر اربعین به کربلا بیایید، این هتل را انتخاب می‌کنید؟',
			'labels' => [ 'حتماً', 'احتمالاً', 'مطمئن نیستم', 'احتمالاً نه', 'حتماً نه' ],
		],
		7  => [ 'text' => '', 'labels' => [ 'عالی', 'خوب', 'متوسط', 'بد', 'خیلی بد' ] ],
		8  => [ 'text' => '', 'labels' => [ 'عالی', 'خوب', 'متوسط', 'بد', 'خیلی بد' ] ],
		9  => [ 'text' => '', 'labels' => [ 'عالی', 'خوب', 'متوسط', 'بد', 'خیلی بد' ] ],
		10 => [ 'text' => '', 'labels' => [ 'عالی', 'خوب', 'متوسط', 'بد', 'خیلی بد' ] ],
	];
}

/**
 * برچسب پیش‌فرض عمومی (وقتی سؤال برچسب ندارد)
 */
function pz_sv_generic_labels() {
	return [ 5 => 'عالی', 4 => 'خوب', 3 => 'متوسط', 2 => 'بد', 1 => 'خیلی بد' ];
}

/* =========================================================
 * پیش‌فرض‌ها
 * ======================================================= */
function pz_sv_defaults() {
	$d = [
		'pz_sv_enable'      => 1,
		'pz_sv_hotel'       => 'هتل کربلا',
		'pz_sv_title'       => 'نظرسنجی رضایت مهمانان',
		'pz_sv_login_title' => 'ورود به نظرسنجی',
		'pz_sv_login_desc'  => 'برای ثبت نظر، شمارهٔ موبایل و کد ملی خود را وارد کنید.',
		'pz_sv_form_desc'   => 'لطفاً به هر مورد بین ۱ تا ۵ ستاره امتیاز دهید.',
		'pz_sv_thanks'      => 'با تشکر از شما! نظر شما با موفقیت ثبت شد.',
		'pz_sv_err_notfound'=> 'اطلاعات وارد شده در فهرست مهمانان یافت نشد.',
		'pz_sv_err_voted'   => 'شما قبلاً برای این هتل نظر ثبت کرده‌اید.',
	];

	foreach ( pz_sv_default_questions() as $i => $q ) {
		$d[ 'pz_sv_q' . $i ]     = $q['text'];
		$d[ 'pz_sv_q' . $i . '_lab' ] = implode( ' / ', $q['labels'] );
	}
	return $d;
}

/**
 * خواندن یک تنظیم
 */
function pz_sv_opt( $key ) {
	$d   = pz_sv_defaults();
	$def = isset( $d[ $key ] ) ? $d[ $key ] : '';
	return get_theme_mod( $key, $def );
}

/**
 * فهرست سؤال‌های فعال
 *
 * @return array  شمارهٔ سؤال => متن
 */
function pz_sv_questions() {
	$out = [];
	for ( $i = 1; $i <= PZ_SV_MAX_Q; $i++ ) {
		$t = trim( (string) pz_sv_opt( 'pz_sv_q' . $i ) );
		if ( '' !== $t ) {
			$out[ $i ] = $t;
		}
	}
	return $out;
}

/**
 * برچسب ستاره‌های یک سؤال
 *
 * @param int|null $qi شمارهٔ سؤال — اگر ندهید برچسب عمومی برمی‌گردد
 * @return array  [ 5 => '…', 4 => '…', 3 => '…', 2 => '…', 1 => '…' ]
 */
function pz_sv_star_labels( $qi = null ) {

	if ( null === $qi ) {
		return pz_sv_generic_labels();
	}

	$raw = trim( (string) pz_sv_opt( 'pz_sv_q' . (int) $qi . '_lab' ) );

	if ( '' === $raw ) {
		return pz_sv_generic_labels();
	}

	// جداکننده‌های پذیرفته‌شده: /  |  ،  ,
	$parts = preg_split( '~\s*[/|،,]\s*~u', $raw, -1, PREG_SPLIT_NO_EMPTY );
	$parts = array_values( array_filter( array_map( 'trim', (array) $parts ) ) );

	if ( count( $parts ) !== 5 ) {
		return pz_sv_generic_labels();
	}

	// ورودی از بهترین به بدترین → کلید ۵ تا ۱
	return [
		5 => $parts[0],
		4 => $parts[1],
		3 => $parts[2],
		2 => $parts[3],
		1 => $parts[4],
	];
}

/* =========================================================
 * پنل سفارشی‌ساز
 * ======================================================= */
add_action( 'customize_register', function ( $wp_customize ) {

	$wp_customize->add_panel( 'pz_sv_panel', [
		'title'    => '⭐ نظرسنجی هتل',
		'priority' => 205,
	] );

	/* ---------- بخش عمومی ---------- */
	$wp_customize->add_section( 'pz_sv_sec_general', [
		'title' => '⚙️ تنظیمات عمومی',
		'panel' => 'pz_sv_panel',
	] );

	$fields = [
		'pz_sv_enable'       => [ 'نمایش نظرسنجی', 'checkbox' ],
		'pz_sv_hotel'        => [ 'نام هتل', 'text' ],
		'pz_sv_title'        => [ 'عنوان صفحه', 'text' ],
		'pz_sv_login_title'  => [ 'عنوان مرحلهٔ ورود', 'text' ],
		'pz_sv_login_desc'   => [ 'توضیح مرحلهٔ ورود', 'textarea' ],
		'pz_sv_form_desc'    => [ 'توضیح بالای سؤال‌ها', 'textarea' ],
		'pz_sv_thanks'       => [ 'پیام تشکر', 'textarea' ],
		'pz_sv_err_notfound' => [ 'پیام: یافت نشد', 'text' ],
		'pz_sv_err_voted'    => [ 'پیام: قبلاً رأی داده', 'text' ],
	];

	$d = pz_sv_defaults();
	foreach ( $fields as $key => $cfg ) {
		list( $label, $type ) = $cfg;
		$wp_customize->add_setting( $key, [
			'default'           => $d[ $key ],
			'sanitize_callback' => ( 'checkbox' === $type )
				? function ( $v ) { return $v ? 1 : 0; }
				: ( 'textarea' === $type ? 'sanitize_textarea_field' : 'sanitize_text_field' ),
			'transport'         => 'refresh',
		] );
		$wp_customize->add_control( $key, [
			'label'   => $label,
			'section' => 'pz_sv_sec_general',
			'type'    => $type,
		] );
	}

	/* ---------- بخش سؤال‌ها ---------- */
	$wp_customize->add_section( 'pz_sv_sec_questions', [
		'title'       => '❓ سؤال‌های نظرسنجی',
		'panel'       => 'pz_sv_panel',
		'description' => 'هر سؤالی را که خالی بگذارید، در فرم نمایش داده نمی‌شود.<br>'
			. '<strong>برچسب‌ها</strong> را با <code>/</code> جدا کنید — '
			. 'از <strong>بهترین</strong> به <strong>بدترین</strong> (۵ ستاره تا ۱ ستاره).<br>'
			. 'اگر خالی بماند، برچسب پیش‌فرض «عالی / خوب / متوسط / بد / خیلی بد» استفاده می‌شود.',
	] );

	for ( $i = 1; $i <= PZ_SV_MAX_Q; $i++ ) {

		/* متن سؤال */
		$k = 'pz_sv_q' . $i;
		$wp_customize->add_setting( $k, [
			'default'           => $d[ $k ],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		] );
		$wp_customize->add_control( $k, [
			'label'   => '📝 سؤال ' . pz_sv_fa_num( $i ),
			'section' => 'pz_sv_sec_questions',
			'type'    => 'text',
		] );

		/* برچسب ستاره‌ها */
		$kl = 'pz_sv_q' . $i . '_lab';
		$wp_customize->add_setting( $kl, [
			'default'           => $d[ $kl ],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		] );
		$wp_customize->add_control( $kl, [
			'label'       => '⭐ برچسب‌های سؤال ' . pz_sv_fa_num( $i ),
			'section'     => 'pz_sv_sec_questions',
			'type'        => 'text',
			'description' => 'پنج مورد با <code>/</code> — از بهترین به بدترین',
		] );
	}
} );
