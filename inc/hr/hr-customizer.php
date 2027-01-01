<?php
/**
 * سامانه ارزیابی عملکرد — پنل سفارشی‌ساز
 *
 * ⚠️ روش امن — هیچ کد موجودی تغییر نمی‌کند:
 *
 *  · این فایل نقشهٔ تنظیمات را در زمان اجرا از pz_hr_settings_map()
 *    می‌خواند، پس اگر فردا تنظیم جدیدی اضافه شود، خودکار اینجا
 *    هم ظاهر می‌شود — نیازی به دست زدن به این فایل نیست.
 *
 *  · ذخیره‌سازی در همان option قدیمی `pz_hr_settings` انجام می‌شود
 *    (با type=option و کلید آرایه‌ای)، نه در theme_mod.
 *    پس pz_hr_opt() بدون هیچ تغییری کار می‌کند و صفحهٔ
 *    ⚙️ تنظیمات پیشخوان هم سر جایش می‌ماند.
 *    → هر دو جا یک داده را می‌خوانند و می‌نویسند.
 *
 *  · گروه‌ها از pz_hr_setting_groups() می‌آیند — همان ۶ گروه پیشخوان.
 *
 * @package RefahYar
 * @since   2.8.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/**
 * نام option که تنظیمات در آن ذخیره می‌شود
 *
 * دقیقاً همان چیزی که hr-settings.php استفاده می‌کند.
 */
const PZ_HR_OPT_NAME = 'pz_hr_settings';


/**
 * ترتیب و شمارهٔ اولویت هر گروه در سفارشی‌ساز
 *
 * @return array group_key => priority
 */
function pz_hr_customizer_order() {
	return [
		'text'     => 10,
		'notes'    => 20,
		'rules'    => 30,
		'score'    => 40,
		'grades'   => 50,
		'access'   => 55,   /* 🔑 دسترسی‌ها — نسخه ۲.۹.۰ */
		'security' => 60,   /* 🔐 ورود کارکنان */

		/* 🛡 امنیت وردپرس — نسخه ۳.۲۱.۱
		 *
		 * ⚠️ تصحیح یک باور غلط: کامنت قبلی می‌گفت این گروه
		 * «عمداً اینجا نیست» تا در سفارشی‌ساز نیاید. اشتباه بود —
		 * این آرایه فقط *ترتیب نمایش* را تعیین می‌کند. گروهی که
		 * اینجا نباشد اولویت ۹۹ می‌گیرد و آخر فهرست می‌آید، ولی
		 * همچنان نمایش داده می‌شود (چون حلقهٔ ساخت بخش‌ها روی
		 * $groups است نه $order).
		 *
		 * پس عملاً همیشه در سفارشی‌ساز بود — فقط ته پنل ارزیابی،
		 * جایی که به آن ربط نداشت.
		 *
		 * حالا صریح اعلام می‌کنیم و panels.php آن را به پنل
		 * مستقل «🛡 امنیت سایت» منتقل می‌کند. */
		'site_security' => 70,
	];
}


/**
 * پاکسازی یک مقدار بر اساس نوعش
 *
 * از همان قواعد pz_hr_save_settings() پیروی می‌کند تا داده‌ای
 * که از سفارشی‌ساز می‌آید با داده‌ای که از پیشخوان می‌آید یکسان باشد.
 *
 * @param mixed  $value مقدار خام
 * @param string $key   کلید تنظیم
 * @return mixed
 */
function pz_hr_customizer_sanitize( $value, $key ) {
	$map = pz_hr_settings_map();

	if ( ! isset( $map[ $key ] ) ) {
		return '';
	}

	$cfg = $map[ $key ];

	switch ( $cfg['type'] ) {

		case 'bool':
			return $value ? 1 : 0;

		case 'int':
			$v   = (int) $value;
			$min = isset( $cfg['min'] ) ? (int) $cfg['min'] : 0;
			$max = isset( $cfg['max'] ) ? (int) $cfg['max'] : 100;
			return max( $min, min( $max, $v ) );

		case 'select':
			$choices = isset( $cfg['choices'] ) ? (array) $cfg['choices'] : [];
			return array_key_exists( (string) $value, $choices )
				? (string) $value
				: $cfg['default'];

		case 'textarea':
			return mb_substr( sanitize_textarea_field( (string) $value ), 0, 1000 );

		default:
			return mb_substr( sanitize_text_field( (string) $value ), 0, 200 );
	}
}


/**
 * نوع کنترل وردپرس متناظر با نوع تنظیم ما
 *
 * @param string $type
 * @return string
 */
function pz_hr_customizer_control_type( $type ) {
	switch ( $type ) {
		case 'bool':     return 'checkbox';
		case 'int':      return 'number';
		case 'select':   return 'select';
		case 'textarea': return 'textarea';
		default:         return 'text';
	}
}


/* =========================================================
 * ساخت پنل، بخش‌ها و کنترل‌ها
 *
 * priority 20 → بعد از panels.php (که 5 است) اجرا می‌شود،
 * پس با دسته‌بندی پنل‌ها تداخل ندارد.
 * ======================================================= */
add_action( 'customize_register', function ( $wp ) {

	/* توابع لازم موجودند؟ (محافظ — اگر فایل تنظیمات لود نشده بود) */
	if ( ! function_exists( 'pz_hr_settings_map' ) ||
	     ! function_exists( 'pz_hr_setting_groups' ) ) {
		return;
	}

	$map    = pz_hr_settings_map();
	$groups = pz_hr_setting_groups();
	$order  = pz_hr_customizer_order();

	/* ---------- پنل اصلی ---------- */
	$wp->add_panel( 'pz_p_hr', [
		'title'       => '📊 سامانه خدمات کارکنان رفاه‌یار',
		'priority'    => 35,   /* بعد از نظرسنجی (30)، قبل از ظاهر عمومی (40) */
		'description' =>
			'متن‌ها، سؤال‌ها و قواعد سامانه خدمات کارکنان رفاه‌یار.<br>'
			. 'این تنظیمات <strong>دقیقاً همان‌هایی</strong> هستند که در '
			. 'پیشخوان ← 📊 سامانه خدمات کارکنان رفاه‌یار ← ⚙️ تنظیمات وجود دارند — '
			. 'از هر کدام که راحت‌ترید استفاده کنید، نتیجه یکی است.',
	] );

	/* ---------- یک بخش برای هر گروه ---------- */
	foreach ( $groups as $gkey => $ginfo ) {

		$wp->add_section( 'pz_hr_sec_' . $gkey, [
			'title'       => $ginfo['title'],
			'panel'       => 'pz_p_hr',
			'priority'    => $order[ $gkey ] ?? 99,
			'description' => $ginfo['desc'] ?? '',
		] );
	}

	/* ---------- کنترل‌ها ---------- */
	$prio = [];

	foreach ( $map as $key => $cfg ) {

		$gkey = $cfg['group'] ?? 'text';

		/* اگر گروه ناشناخته بود، رد شو — بدون خطا */
		if ( ! isset( $groups[ $gkey ] ) ) {
			continue;
		}

		$section = 'pz_hr_sec_' . $gkey;

		/* شمارهٔ ترتیب داخل هر بخش — به ترتیب تعریف در نقشه */
		$prio[ $gkey ] = ( $prio[ $gkey ] ?? 0 ) + 10;

		/*
		 * شناسهٔ آرایه‌ای: وردپرس خودش این را در option
		 * `pz_hr_settings` به‌صورت کلید آرایه ذخیره می‌کند
		 * و بقیهٔ کلیدها را دست نمی‌زند.
		 */
		$sid = PZ_HR_OPT_NAME . '[' . $key . ']';

		$wp->add_setting( $sid, [
			'type'              => 'option',
			'default'           => $cfg['default'],
			'capability'        => 'manage_options',
			'transport'         => 'refresh',
			'sanitize_callback' => function ( $value ) use ( $key ) {
				return pz_hr_customizer_sanitize( $value, $key );
			},
		] );

		/* ---- ساخت آرگومان‌های کنترل ---- */
		$args = [
			'label'    => $cfg['label'],
			'section'  => $section,
			'type'     => pz_hr_customizer_control_type( $cfg['type'] ),
			'priority' => $prio[ $gkey ],
			'settings' => $sid,
		];

		/* توضیح کمکی */
		if ( ! empty( $cfg['hint'] ) ) {
			$args['description'] = $cfg['hint'];
		}

		/* گزینه‌های select */
		if ( $cfg['type'] === 'select' && ! empty( $cfg['choices'] ) ) {
			$args['choices'] = $cfg['choices'];
		}

		/* حد پایین و بالای عدد */
		if ( $cfg['type'] === 'int' ) {
			$args['input_attrs'] = [
				'min'  => $cfg['min'] ?? 0,
				'max'  => $cfg['max'] ?? 100,
				'step' => 1,
			];
		}

		$wp->add_control( $key . '_ctl', $args );
	}

}, 20 );


/* =========================================================
 * پاک کردن حافظهٔ موقت بعد از ذخیره در سفارشی‌ساز
 *
 * pz_hr_opt() مقدارها را در static cache نگه می‌دارد.
 * اگر در همان درخواست ذخیره شود، مقدار قدیمی می‌ماند.
 * این هوک باعث می‌شود درخواست بعدی تازه بخواند.
 * ======================================================= */
add_action( 'customize_save_after', function () {

	/* پاک کردن کش آبجکت وردپرس برای این option */
	wp_cache_delete( PZ_HR_OPT_NAME, 'options' );

	if ( function_exists( 'pz_hr_log' ) ) {
		pz_hr_log( 'save_settings_customizer', 'settings', 0, 'از سفارشی‌ساز' );
	}
} );

/* نوار راهنمای صفحهٔ تنظیمات در نسخه ۲.۹.۰ به خواستهٔ
   کارفرما حذف شد: «دکمه تنظیمات در بخش ارزیابی عملکرد بره نمیخواد باشه» */
