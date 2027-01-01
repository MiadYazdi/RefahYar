<?php
/**
 * 🖨 کلید جداگانه برای هر دکمهٔ چاپ — نسخه ۳.۵۳.۰
 *
 * خواستهٔ کارفرما (اصلاحیهٔ نسخه ۳.۵۲.۰):
 *   «نه منظورم اینجوری نبود، هرکدوم سرجای خودش تو بخش خودش
 *    که اگر خواستم تکی حذف کنم نه همرو باهم»
 *
 * پس به‌جای یک کلید سراسری، **پنج کلید مستقل** داریم و هر کلید
 * داخل همان پنلی است که دکمه‌اش آنجاست:
 *
 *   ┌ 🚗 سامانه خودرو  → 🖨 دکمهٔ چاپ پنل کارمند (/panel)
 *   │                   → 🖨 دکمهٔ پرینت گزارش خرید خودرو (پیشخوان)
 *   ├ 📊 ارزیابی عملکرد → 🖨 دکمهٔ پرینت کارتابل
 *   │                   → 🖨 دکمهٔ پرینت گزارش‌های مدیریتی (پیشخوان)
 *   └ ⭐ نظرسنجی هتل    → 🖨 دکمهٔ پرینت کارتابل نظرسنجی
 *
 * 🔴 مهم: فقط خودِ دکمه پنهان می‌شود. چاپ مرورگر (Ctrl+P) و
 *    شیوه‌نامهٔ چاپ دست‌نخورده می‌مانند، پس برگرداندنش یک تیک است.
 *
 * ↩️ سازگاری با نسخه ۳.۵۲.۰: اگر کسی آن کلید سراسری (pz_print_btn)
 *    را خاموش کرده باشد، هر پنج کلید هم خاموش شروع می‌شوند.
 *
 * @package RefahYar
 * @since   3.52.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/**
 * نقشهٔ پنج دکمهٔ چاپ
 *
 * کلید => [ برچسب, بخش اصلی, توضیح ]
 *
 * «بخش اصلی» همان بخشی است که آن دکمه به آن مربوط است؛
 * اگر به هر دلیلی وجود نداشته باشد، کلید در بخش پشتیبان
 * «🖨 دکمه‌های چاپ» نشان داده می‌شود تا هرگز گم نشود.
 */
function pz_print_map() {
	return [

		/* ───── 🚗 سامانه خودرو ───── */
		'panel' => [
			'label'   => '🖨 دکمهٔ «چاپ / ذخیرهٔ PDF» در پنل کارمند',
			'section' => 'pz_car_sec',
			'desc'    => 'مرحلهٔ آخر ثبت‌نام در refahyar.example.ir/panel — کارمند خلاصهٔ اطلاعاتش را چاپ می‌کند.',
		],
		'car_report' => [
			'label'   => '🖨 دکمهٔ «پرینت» در گزارش خرید خودرو',
			'section' => 'pz_car_sec',
			'desc'    => 'پیشخوان ← 🚗 خودرو ← گزارش خرید خودرو.',
		],

		/* ───── 📊 ارزیابی عملکرد ───── */
		'hr_dash' => [
			'label'   => '🖨 دکمهٔ «پرینت» در کارتابل ارزیابی',
			'section' => 'pz_hr_sec_access',
			'desc'    => 'بالای کارتابل refahyar.example.ir/hr — سرپرست‌ها و کارکنان آن را می‌بینند.',
		],
		'hr_report' => [
			'label'   => '🖨 دکمهٔ «پرینت» در گزارش‌های مدیریتی',
			'section' => 'pz_hr_sec_access',
			'desc'    => 'پیشخوان ← 📊 سامانه خدمات کارکنان رفاه‌یار ← گزارش‌ها.',
		],

		/* ───── ⭐ نظرسنجی هتل ───── */
		'survey' => [
			'label'   => '🖨 دکمهٔ «پرینت» در کارتابل نظرسنجی',
			'section' => 'pz_sv_sec_general',
			'desc'    => 'نوار ابزار نتایج نظرسنجی در کارتابل.',
		],
	];
}


/**
 * آیا این دکمهٔ چاپ نمایش داده شود؟
 *
 * @param string $which یکی از کلیدهای pz_print_map()
 * @return bool
 */
function pz_print_btn_on( $which = '' ) {

	$map = pz_print_map();

	/* کلید ناشناس → محافظه‌کارانه: نمایش بده (چیزی پنهان نشود) */
	if ( $which === '' || ! isset( $map[ $which ] ) ) return true;

	$v = get_theme_mod( 'pz_print_' . $which, null );

	if ( $v !== null ) return (bool) wp_validate_boolean( $v );

	/* هرگز ذخیره نشده → پیش‌فرض */
	return pz_print_default();
}


/**
 * پیش‌فرض همهٔ کلیدها
 *
 * روشن است، مگر اینکه کاربر در نسخه ۳.۵۲.۰ کلید سراسری را
 * خاموش کرده باشد — آن انتخاب محترم شمرده می‌شود.
 */
function pz_print_default() {

	$legacy = get_theme_mod( 'pz_print_btn', null );

	if ( $legacy !== null && ! wp_validate_boolean( $legacy ) ) return false;

	return function_exists( 'pz_default' )
		? (bool) pz_default( 'pz_print_btn', true )
		: true;
}


/* ═══════════════════════════════════════════════════
 *  ثبت در سفارشی‌سازی
 *
 *  priority 25 → بعد از:
 *    ۱۰ survey-settings (بخش pz_sv_sec_general)
 *    ۱۰ car-settings   (بخش pz_car_sec)
 *    ۲۰ hr-customizer  (بخش‌های pz_hr_sec_*)
 *  پس همهٔ بخش‌های مقصد ساخته شده‌اند.
 * ═══════════════════════════════════════════════════ */

add_action( 'customize_register', function ( $wp ) {

	$map      = pz_print_map();
	$fallback = false;   /* بخش پشتیبان فقط در صورت نیاز ساخته می‌شود */

	$prio = [];

	foreach ( $map as $key => $cfg ) {

		$section = $cfg['section'];

		/* اگر بخش مقصد نبود، بخش پشتیبان بساز */
		if ( ! $wp->get_section( $section ) ) {

			if ( ! $fallback ) {
				$wp->add_section( 'pz_print_sec', [
					'title'       => '🖨 دکمه‌های چاپ',
					'priority'    => 75,
					'description' => 'هر دکمهٔ چاپ را جداگانه می‌توانید بردارید یا بگذارید.',
				] );
				$fallback = true;
			}

			$section = 'pz_print_sec';
		}

		$prio[ $section ] = ( $prio[ $section ] ?? 0 ) + 5;

		$wp->add_setting( 'pz_print_' . $key, [
			'default'           => pz_print_default(),
			'sanitize_callback' => 'wp_validate_boolean',
			'transport'         => 'refresh',
			'capability'        => 'edit_theme_options',
		] );

		$wp->add_control( 'pz_print_' . $key, [
			'label'       => $cfg['label'],
			'section'     => $section,
			'type'        => 'checkbox',
			'priority'    => 900 + $prio[ $section ],   /* همیشه ته همان بخش */
			'description' => $cfg['desc']
				. '<br><small>تیک را بردارید تا این دکمه حذف شود. '
				. 'چاپ با Ctrl+P همچنان کار می‌کند.</small>',
		] );
	}

}, 25 );
