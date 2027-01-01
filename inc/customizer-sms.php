<?php
/**
 * 📨 آینهٔ تنظیمات پیامک نظرسنجی در سفارشی‌سازی — نسخه ۳.۵۲.۰
 *
 * خواستهٔ کارفرما:
 *   «هرچی داخل قسمت تنظیمات رفاه‌یار هست، تو قسمت سفارشی‌سازی هم باشه»
 *
 * تنها بخشی که هیچ آینه‌ای در سفارشی‌سازی نداشت همین بود:
 *   پیشخوان ← ⭐ نظرسنجی هتل ← 📨 تنظیمات پیامک
 *
 * 🔴 روش ذخیره‌سازی: شناسهٔ آرایه‌ای  pz_sv_sms_cfg[key]
 *    وردپرس خودش مقدار را داخل همان option آرایه‌ای می‌نویسد و
 *    بقیهٔ کلیدها را دست نمی‌زند — پس هیچ همگام‌سازی دستی لازم نیست
 *    و دو جای تنظیمات هرگز از هم جدا نمی‌شوند (درس باگ ۳۴).
 *
 * @package RefahYar
 * @since   3.52.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/**
 * نقشهٔ تنظیمات پیامک برای سفارشی‌سازی
 *
 * [ برچسب, نوع, توضیح, بخش ]
 */
function pz_sv_sms_customizer_map() {
	return [

		/* ───── روشن/خاموش و سرویس ───── */
		'enabled'  => [ 'ارسال پیامک فعال باشد', 'checkbox',
			'اگر خاموش باشد، کد ورود پیامک نمی‌شود.', 'pz_sv_sec_sms' ],
		'driver'   => [ 'سرویس پیامک', 'select',
			'سامانه پیامک نمونه سرویس فعلی است.', 'pz_sv_sec_sms',
			[ 'examplesms' => 'سامانه پیامک نمونه', 'custom' => 'سرویس دلخواه (URL)' ] ],
		'test_mode'=> [ 'حالت آزمایشی', 'checkbox',
			'پیامک واقعی ارسال نمی‌شود؛ فقط در گزارش ثبت می‌گردد.', 'pz_sv_sec_sms' ],

		/* ───── سامانه پیامک نمونه ───── */
		'k_user'   => [ 'نام کاربری سامانه پیامک نمونه', 'text', '', 'pz_sv_sec_sms_k' ],
		'k_pass'   => [ 'رمز عبور سامانه پیامک نمونه', 'password',
			'⚠️ اطلاعات حساس — فقط مدیر سایت آن را می‌بیند.', 'pz_sv_sec_sms_k' ],
		'k_from'   => [ 'شمارهٔ فرستنده', 'text', 'همان شماره‌ای که در پنل سامانه پیامک نمونه دارید.', 'pz_sv_sec_sms_k' ],
		'k_type'   => [ 'نوع پیامک', 'number', 'طبق پنل سامانه پیامک نمونه — معمولاً ۱.', 'pz_sv_sec_sms_k' ],
		'k_url'    => [ 'نشانی وب‌سرویس', 'text', 'اگر مطمئن نیستید دست نزنید.', 'pz_sv_sec_sms_k' ],

		/* ───── سرویس دلخواه ───── */
		'method'   => [ 'روش درخواست', 'select', '', 'pz_sv_sec_sms_c',
			[ 'GET' => 'GET', 'POST' => 'POST' ] ],
		'url'      => [ 'نشانی (URL)', 'text', 'می‌توانید از {to} و {text} استفاده کنید.', 'pz_sv_sec_sms_c' ],
		'body'     => [ 'بدنهٔ درخواست', 'textarea', 'برای POST — JSON یا key=value.', 'pz_sv_sec_sms_c' ],
		'headers'  => [ 'سرایندها (Headers)', 'textarea', 'هر سراند در یک خط: Name: Value', 'pz_sv_sec_sms_c' ],
		'from'     => [ 'شمارهٔ فرستنده', 'text', '', 'pz_sv_sec_sms_c' ],
		'ok_match' => [ 'نشانهٔ موفقیت در پاسخ', 'text',
			'اگر این متن در پاسخ سرویس بود، ارسال موفق حساب می‌شود.', 'pz_sv_sec_sms_c' ],

		/* ───── متن و کد ───── */
		'template' => [ 'متن پیامک', 'textarea', '{code} جای کد یکبارمصرف قرار می‌گیرد.', 'pz_sv_sec_sms_t' ],
		'code_len' => [ 'تعداد رقم کد', 'number', 'بین ۴ تا ۸.', 'pz_sv_sec_sms_t' ],
		'ttl'      => [ 'مدت اعتبار کد (ثانیه)', 'number', 'بین ۳۰ تا ۹۰۰ — پیش‌فرض ۱۲۰.', 'pz_sv_sec_sms_t' ],
		'max_try'  => [ 'حداکثر تلاش اشتباه', 'number', 'بین ۱ تا ۲۰ — پیش‌فرض ۵.', 'pz_sv_sec_sms_t' ],
		'resend'   => [ 'فاصلهٔ ارسال دوباره (ثانیه)', 'number', 'بین ۳۰ تا ۶۰۰ — پیش‌فرض ۹۰.', 'pz_sv_sec_sms_t' ],
	];
}

/**
 * بخش‌های تنظیمات پیامک
 */
function pz_sv_sms_customizer_sections() {
	return [
		'pz_sv_sec_sms'   => [ '📨 پیامک — روشن/خاموش', 40,
			'همان تنظیمات پیشخوان ← ⭐ نظرسنجی هتل ← 📨 تنظیمات پیامک. '
			. 'هر جا تغییر دهید، در دیگری هم اعمال می‌شود.' ],
		'pz_sv_sec_sms_k' => [ '🔑 حساب سامانه پیامک نمونه', 50,
			'اطلاعات ورود سرویس پیامک.' ],
		'pz_sv_sec_sms_c' => [ '🔧 سرویس دلخواه', 60,
			'فقط وقتی لازم است که سرویس پیامک را عوض کنید.' ],
		'pz_sv_sec_sms_t' => [ '✉️ متن و کد یکبارمصرف', 70,
			'متن پیامک، طول کد، اعتبار و تعداد تلاش.' ],
	];
}

/**
 * حد مجاز عددها — همان قواعد صفحهٔ پیشخوان
 */
function pz_sv_sms_customizer_range( $key ) {
	$r = [
		'code_len' => [ 4, 8 ],
		'ttl'      => [ 30, 900 ],
		'max_try'  => [ 1, 20 ],
		'resend'   => [ 30, 600 ],
		'k_type'   => [ 0, 99 ],
	];
	return $r[ $key ] ?? null;
}

/**
 * پاک‌سازی مقدار
 */
function pz_sv_sms_customizer_sanitize( $value, $key, $type ) {

	if ( $type === 'checkbox' ) return empty( $value ) ? 0 : 1;

	if ( $type === 'number' ) {
		$v = absint( $value );
		$r = pz_sv_sms_customizer_range( $key );
		return $r ? max( $r[0], min( $r[1], $v ) ) : $v;
	}

	if ( $type === 'select' ) {
		$map     = pz_sv_sms_customizer_map();
		$choices = $map[ $key ][4] ?? [];
		return array_key_exists( $value, $choices ) ? $value : (string) array_key_first( $choices );
	}

	if ( $type === 'textarea' ) return sanitize_textarea_field( $value );

	return sanitize_text_field( $value );
}


/* ═══════════════════════════════════════════════════
 *  ثبت در سفارشی‌سازی
 *
 *  priority 20 → پنل ⭐ نظرسنجی (pz_sv_panel) در
 *  survey-settings.php با اولویت پیش‌فرض ۱۰ ساخته شده است.
 * ═══════════════════════════════════════════════════ */

add_action( 'customize_register', function ( $wp ) {

	if ( ! function_exists( 'pz_sv_sms_defaults' ) ) return;

	/* اگر پنل نظرسنجی به هر دلیلی نبود، بخش‌ها بدون پنل ساخته شوند
	   (بهتر از خطا دادن) */
	$panel = $wp->get_panel( 'pz_sv_panel' ) ? 'pz_sv_panel' : '';

	foreach ( pz_sv_sms_customizer_sections() as $sid => $sec ) {
		$wp->add_section( $sid, [
			'title'       => $sec[0],
			'priority'    => $sec[1],
			'panel'       => $panel,
			'description' => $sec[2],
		] );
	}

	$def  = pz_sv_sms_defaults();
	$prio = [];

	foreach ( pz_sv_sms_customizer_map() as $key => $m ) {

		$sid     = 'pz_sv_sms_cfg[' . $key . ']';
		$type    = $m[1];
		$section = $m[3];

		$prio[ $section ] = ( $prio[ $section ] ?? 0 ) + 10;

		$wp->add_setting( $sid, [
			'type'              => 'option',
			'default'           => $def[ $key ] ?? '',
			'capability'        => 'manage_options',
			'transport'         => 'refresh',
			'sanitize_callback' => function ( $value ) use ( $key, $type ) {
				return pz_sv_sms_customizer_sanitize( $value, $key, $type );
			},
		] );

		$args = [
			'label'       => $m[0],
			'description' => $m[2],
			'section'     => $section,
			'type'        => $type,
			'priority'    => $prio[ $section ],
			'settings'    => $sid,
		];

		if ( $type === 'select' && ! empty( $m[4] ) ) {
			$args['choices'] = $m[4];
		}

		if ( $type === 'number' ) {
			$r = pz_sv_sms_customizer_range( $key );
			if ( $r ) $args['input_attrs'] = [ 'min' => $r[0], 'max' => $r[1], 'step' => 1 ];
		}

		$wp->add_control( $sid, $args );
	}

}, 20 );
