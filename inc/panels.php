<?php
/**
 * دسته‌بندی پنل سفارشی‌ساز
 *
 * قبلاً همهٔ ۲۲ بخش زیر یک پنل «🍃 تنظیمات رفاه‌یار» بودند و شلوغ شده بود.
 * حالا به ۵ پنل موضوعی تقسیم می‌شوند.
 *
 * ⚠️ روش امن: هیچ فایل موجودی تغییر نمی‌کند.
 *    این فایل بعد از همه اجرا می‌شود (priority 99) و فقط
 *    ویژگی `panel` بخش‌های ازپیش‌ساخته را عوض می‌کند.
 *    اگر بخشی پیدا نشد، نادیده گرفته می‌شود (بدون خطا).
 *
 * @package RefahYar
 * @since   1.9.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * نقشهٔ دسته‌بندی
 *
 * @return array  panel_id => [ title, priority, description, sections[] ]
 */
function pz_panel_map() {
	return [

		'pz_p_home' => [
			'title'       => '🏠 صفحه اصلی',
			'priority'    => 10,
			'description' => 'همهٔ بخش‌های صفحهٔ نخست سایت',
			'sections'    => [
				'pz_layout'      => 10,
				'pz_hero'        => 20,
				'pz_services'    => 30,
				'pz_tabs'        => 40,
				'pz_stats'       => 50,
				'pz_cta'         => 60,
				'pz_posts_sec'   => 70,
				'pz_custom_sec'  => 80,
			],
		],

		'pz_p_about' => [
			'title'       => '📖 صفحه درباره ما',
			'priority'    => 20,
			'description' => 'محتوا، چیدمان و ظاهر صفحهٔ درباره ما',
			'sections'    => [
				'pz_about_layout' => 10,
				'pz_about'        => 20,
				'pz_ab_slider'    => 30,
				'pz_tl_style'     => 40,
				'pz_about_style'  => 50,
			],
		],

		'pz_p_survey' => [
			'title'       => '⭐ نظرسنجی هتل کربلا',
			'priority'    => 30,
			'description' => 'متن‌ها، سؤال‌ها و ظاهر صفحهٔ نظرسنجی',
			'sections'    => [
				'pz_sv_sec_general'   => 10,
				'pz_sv_sec_questions' => 20,
				'pz_sv_style'         => 30,
				/* 📨 نسخه ۳.۵۲.۰ — آینهٔ تنظیمات پیامک نظرسنجی */
				'pz_sv_sec_sms'       => 40,
				'pz_sv_sec_sms_k'     => 50,
				'pz_sv_sec_sms_c'     => 60,
				'pz_sv_sec_sms_t'     => 70,
			],
		],

		'pz_p_style' => [
			'title'       => '🎨 ظاهر عمومی سایت',
			'priority'    => 40,
			'description' => 'رنگ، فونت و دکمه‌ها — روی همهٔ صفحات اثر می‌گذارد',
			'sections'    => [
				/* 🖨 نسخه ۳.۵۳.۰ — بخش پشتیبانِ کلیدهای چاپ.
				   در حالت عادی ساخته نمی‌شود، چون هر کلید داخل
				   پنل خودش (خودرو · ارزیابی · نظرسنجی) می‌نشیند؛
				   این ردیف فقط برای حالت اضطراری است. */
				'pz_print_sec'      => 5,
				'pz_colors'         => 10,
				'pz_colors_light'   => 20,
				'pz_colors_dark'    => 30,
				'pz_typography'     => 40,
				'pz_button_style'   => 50,
				'pz_custom_buttons' => 60,
				'pz_aurora'         => 70,
			],
		],

		'pz_p_frame' => [
			'title'       => '📌 هدر و فوتر',
			'priority'    => 50,
			'description' => 'نوار بالا و پایین سایت — در همهٔ صفحات دیده می‌شوند',
			'sections'    => [
				'pz_header'         => 10,
				'pz_footer'         => 20,
				/* ویجت تماس شناور — نسخه ۳.۹.۰ ·
				   اینجا گذاشته شد چون مثل هدر و فوتر
				   در همهٔ صفحات دیده می‌شود */
				'pz_contact_widget' => 30,
			],
		],

		/* نسخه ۳.۸.۰ — بستهٔ بهینه‌سازی بر اساس گزارش PageSpeed گوگل */
		'pz_p_perf' => [
			'title'       => '🚀 سرعت و سئو',
			'priority'    => 60,
			'description' => 'توضیح سایت برای گوگل و تنظیمات سرعت — هر کدام قابل خاموش کردن است',
			'sections'    => [
				'pz_perf' => 10,
			],
		],

		/* نسخه ۳.۱۴.۰ — سامانه ثبت‌نام خودرو */
		'pz_p_car' => [
			'title'       => '🚗 سامانه خودرو',
			'priority'    => 37,   /* کنار ارزیابی (35) — هر دو سامانهٔ کارکنان‌اند */
			'description' => 'فهرست خودروها، رنگ‌ها، بانک‌ها و مبلغ — آینهٔ تنظیمات پیشخوان',
			'sections'    => [
				'pz_car_sec'       => 10,
				/* 🚗 نسخه ۳.۵۲.۰ — چهار بخش تازه (۹ تنظیم که فقط در پیشخوان بودند) */
				'pz_car_sec_lists' => 20,
				'pz_car_sec_sms'   => 30,
				'pz_car_sec_img'   => 40,
				'pz_car_sec_adv'   => 50,
			],
		],

		/* 🛡 امنیت سایت — نسخه ۳.۲۱.۱
		 *
		 * خواستهٔ کارفرما: «بخش‌هایی که بهم مربوط نیستن رو بیار
		 * بیرون، الان بعضی بخش‌ها باهم قاطی شدن»
		 *
		 * تنظیمات امنیت وردپرس (REST API · XML-RPC · شمارش کاربر ·
		 * پنهان کردن نسخه) داخل پنل «📊 ارزیابی عملکرد» بودند —
		 * با اینکه هیچ ربطی به ارزیابی کارکنان ندارند.
		 *
		 * حالا پنل مستقل خودشان را دارند. مقادیر ذخیره‌شده
		 * دست‌نخورده می‌مانند — فقط جای نمایش عوض شد. */
		'pz_p_security' => [
			'title'       => '🛡 امنیت سایت',
			'priority'    => 80,
			'description' => 'محافظت از کل وردپرس — بستن REST API، XML-RPC، '
				. 'شمارش کاربر و پنهان کردن نسخه.<br>'
				. 'همان تنظیمات پیشخوان ← 🛡 امنیت سایت ← ⚙️ تنظیمات. '
				. 'هر جا تغییر دهید، در دیگری هم اعمال می‌شود.',
			'sections'    => [
				'pz_hr_sec_site_security' => 10,
			],
		],
	];
}

/* =========================================================
 * ۱) ساخت پنل‌های جدید
 * ======================================================= */
add_action( 'customize_register', function ( $wp ) {
	foreach ( pz_panel_map() as $pid => $cfg ) {
		$wp->add_panel( $pid, [
			'title'       => $cfg['title'],
			'description' => $cfg['description'],
			'priority'    => $cfg['priority'],
		] );
	}
}, 5 );

/* =========================================================
 * ۲) جابه‌جایی بخش‌ها به پنل درست
 *
 * priority 99 → بعد از همهٔ فایل‌های دیگر اجرا می‌شود،
 * پس همهٔ بخش‌ها ساخته شده‌اند.
 * ======================================================= */
add_action( 'customize_register', function ( $wp ) {

	foreach ( pz_panel_map() as $pid => $cfg ) {
		foreach ( $cfg['sections'] as $sid => $prio ) {

			$section = $wp->get_section( $sid );

			// اگر بخش وجود نداشت، رد شو (بدون خطا)
			if ( ! $section ) {
				continue;
			}

			$section->panel    = $pid;
			$section->priority = $prio;
		}
	}

	/* ---------------------------------------------------
	 * پنل‌های قدیمی که حالا خالی شده‌اند حذف می‌شوند
	 * ------------------------------------------------- */
	foreach ( [ 'pz_panel', 'pz_sv_panel' ] as $old ) {
		$panel = $wp->get_panel( $old );
		if ( ! $panel ) {
			continue;
		}

		// آیا بخشی هنوز داخلش مانده؟
		$still_used = false;
		foreach ( $wp->sections() as $sec ) {
			if ( isset( $sec->panel ) && $sec->panel === $old ) {
				$still_used = true;
				break;
			}
		}

		// فقط اگر کاملاً خالی است حذف کن
		if ( ! $still_used ) {
			$wp->remove_panel( $old );
		}
	}

}, 99 );
