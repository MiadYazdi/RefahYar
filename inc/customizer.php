<?php
/**
 * تنظیمات سفارشی‌سازی قالب رفاه‌یار
 * همه متن‌های سایت از اینجا قابل ویرایش است
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'customize_register', function ( $wp ) {

	/* ═══════════════════════════════════════════
	 * پنل اصلی
	 * ═══════════════════════════════════════════ */
	$wp->add_panel( 'pz_panel', [
		'title'       => '🍃 تنظیمات رفاه‌یار',
		'description' => 'همه متن‌ها و رنگ‌های سایت را از اینجا تغییر دهید',
		'priority'    => 1,
	] );

	/* ---------- کمکی ---------- */
	$add = function ( $id, $label, $default = '', $section = '', $type = 'text', $desc = '' ) use ( $wp ) {
		$default = pz_default( $id, $default );
		$wp->add_setting( $id, [
			'default'           => $default,
			'sanitize_callback' => $type === 'textarea' ? 'wp_kses_post' : 'sanitize_text_field',
			'transport'         => 'refresh',
		] );
		$wp->add_control( $id, [
			'label'       => $label,
			'section'     => $section,
			'type'        => $type,
			'description' => $desc,
		] );
	};

		/* تیک روشن/خاموش — نسخه ۱.۴.۱ */
		$add_toggle = function ( $id, $label, $section, $default = true, $desc = '' ) use ( $wp ) {
			$default = pz_default( $id, $default );
			$wp->add_setting( $id, [
				'default'           => $default,
				'sanitize_callback' => 'wp_validate_boolean',
				'transport'         => 'refresh',
			] );
			$wp->add_control( $id, [
				'label'       => $label,
				'section'     => $section,
				'type'        => 'checkbox',
				'description' => $desc,
			] );
		};

		$add_color = function ( $id, $label, $default, $section ) use ( $wp ) {
		$default = pz_default( $id, $default );
		$wp->add_setting( $id, [
			'default'           => $default,
			'sanitize_callback' => 'sanitize_hex_color',
		] );
		$wp->add_control( new WP_Customize_Color_Control( $wp, $id, [
			'label'   => $label,
			'section' => $section,
		] ) );
	};

	/* ═══════════════════════════════════════════
	 * ۱) رنگ برند
	 * ═══════════════════════════════════════════ */
	$wp->add_section( 'pz_colors', [
		'title' => '🎨 رنگ برند',
		'panel' => 'pz_panel',
	] );

	$add_color( 'pz_brand',   'زمردی اصلی',              '#0e7f6b', 'pz_colors' );
	$add_color( 'pz_brand2',  'زمردی روشن',              '#11cead', 'pz_colors' );
	$add_color( 'pz_brand3',  'زمردی تیره',              '#0a5f50', 'pz_colors' );
	$add_color( 'pz_glow',    'نعنایی درخشان (نور شب)',  '#3bffdc', 'pz_colors' );
	$add_color( 'pz_inkdark', 'سبز تیره لوگو',           '#1a3337', 'pz_colors' );

	$wp->add_setting( 'pz_default_theme', [
		'default' => 'dark', 'sanitize_callback' => 'sanitize_text_field',
	] );
	$wp->add_control( 'pz_default_theme', [
		'label'   => 'حالت پیش‌فرض سایت',
		'section' => 'pz_colors',
		'type'    => 'select',
		'choices' => [ 'light' => 'روز', 'dark' => 'شب' ],
	] );

	/* ═══════════════════════════════════════════
	 * ۲) هدر
	 * ═══════════════════════════════════════════ */
	$wp->add_section( 'pz_header', [
		'title' => '📌 هدر',
		'panel' => 'pz_panel',
	] );

	$add( 'pz_phone', 'شماره تماس (نوار پایین)', '۰۲۱-۰۰۰۰۰۰۰۰', 'pz_header' );

	/* ═══════════════════════════════════════════
	 * ۳) بخش هیرو
	 * ═══════════════════════════════════════════ */
	$wp->add_section( 'pz_hero', [
		'title' => '🏠 بخش هیرو (بالای صفحه اصلی)',
		'panel' => 'pz_panel',
	] );

	$add( 'pz_hero_eyebrow', 'متن بالای تیتر', 'خدمات رفاهی ویژه خانواده بزرگ سازمان', 'pz_hero' );
	$add( 'pz_hero_title',   'تیتر اصلی',      'رفاه‌یار', 'pz_hero' );
	$add( 'pz_hero_tagline', 'شعار',           'رفاه شما، مأموریت ماست…', 'pz_hero' );
	$add( 'pz_hero_desc',    'توضیحات',
		'ارائه‌دهنده خدمات متنوع رفاهی شامل خرید اقساطی، تورهای گردشگری، بیمه تکمیلی، اقامتگاه و تسهیلات مالی برای کارکنان، بازنشستگان و خانواده‌های محترم سازمان.',
		'pz_hero', 'textarea' );
	$add_toggle( 'pz_hero_btn_on', '✅ نمایش دکمه', 'pz_hero', true,
		'تیک را بردارید تا دکمه از سایت حذف شود. متن دکمه حفظ می‌شود.' );
	$add( 'pz_hero_btn',     'متن دکمه',       'مشاهده خدمات', 'pz_hero' );
	$add( 'pz_hero_btn_url', 'لینک دکمه',      '#services', 'pz_hero' );
	pz_icon_control( $wp, 'pz_hero_btn', '🔘 آیکون داخل دایرهٔ دکمه', 'pz_hero', '◎' );

	/* ═══════════════════════════════════════════
	 * ۴) بخش خدمات
	 * ═══════════════════════════════════════════ */
	$wp->add_section( 'pz_services', [
		'title' => '⭐ بخش خدمات (۶ کارت)',
		'panel' => 'pz_panel',
	] );

	$add( 'pz_srv_title', 'تیتر بخش',    'خدمات ما', 'pz_services' );
	$add( 'pz_srv_sub',   'زیرعنوان',    'مجموعه‌ای کامل از خدمات رفاهی با شرایط ویژه', 'pz_services' );

	$wp->add_setting( 'pz_srv_count', [ 'default' => 6, 'sanitize_callback' => 'absint' ] );
	$wp->add_control( 'pz_srv_count', [
		'label'       => 'تعداد کارت‌ها',
		'section'     => 'pz_services',
		'type'        => 'number',
		'input_attrs' => [ 'min' => 0, 'max' => 9 ],
		'description' => 'برای حذف یک کارت، عنوانش را خالی بگذارید',
	] );

	$defaults = [
		[ '💳', 'خرید اقساطی',      'خرید کالای دیجیتال، لوازم خانگی و سایر اقلام با اقساط بلندمدت.' ],
		[ '✈️', 'تور و سفر',        'تورهای داخلی و خارجی، سفرهای زیارتی با تخفیف ویژه اعضا.' ],
		[ '🛡', 'بیمه تکمیلی',      'پوشش کامل درمانی برای شما و خانواده با شبکه گسترده مراکز.' ],
		[ '🏨', 'اقامتگاه',         'رزرو مهمانسراها و ویلاهای سازمانی در سراسر کشور.' ],
		[ '🛒', 'فروشگاه رفاهی',    'خرید کالاهای اساسی با قیمت مناسب و پرداخت اقساطی.' ],
		[ '💰', 'تسهیلات و وام',    'وام‌های قرض‌الحسنه با کمترین کارمزد و بازپرداخت آسان.' ],
	];

	for ( $i = 1; $i <= 9; $i++ ) {
		$d = $defaults[ $i - 1 ] ?? [ '◎', '', '' ];
		$add( "pz_srv{$i}_icon",  "کارت $i — آیکون",  $d[0], 'pz_services' );
		$add( "pz_srv{$i}_title", "کارت $i — عنوان",  $d[1], 'pz_services' );
		$add( "pz_srv{$i}_desc",  "کارت $i — توضیح",  $d[2], 'pz_services', 'textarea' );
	}

	/* ═══════════════════════════════════════════
	 * ۵) تب‌ها
	 * ═══════════════════════════════════════════ */
	$wp->add_section( 'pz_tabs', [
		'title' => '📑 بخش تب‌ها',
		'panel' => 'pz_panel',
	] );

	$add( 'pz_tabs_title', 'تیتر بخش',  'طرح‌های ویژه', 'pz_tabs' );
	$add( 'pz_tabs_sub',   'زیرعنوان',  'برنامه‌های متنوع متناسب با نیاز شما', 'pz_tabs' );

	$tab_defaults = [
		[ 'خرید اقساطی', 'خرید اقساطی کالا',
		  'با طرح خرید اقساطی رفاه‌یار، می‌توانید کالاهای مورد نیاز خود را بدون پرداخت نقدی تهیه کنید و هزینه آن را در اقساط ماهانه پرداخت نمایید.' ],
		[ 'تور و سفر', 'تورهای گردشگری',
		  'تورهای داخلی و خارجی با کیفیت بالا و قیمت ویژه اعضا. از سفرهای زیارتی تا تورهای تفریحی داخلی و خارجی.' ],
		[ 'بیمه تکمیلی', 'بیمه درمان تکمیلی',
		  'پوشش کامل هزینه‌های درمانی شما و خانواده با گسترده‌ترین شبکه بیمارستان‌ها و مراکز درمانی طرف قرارداد.' ],
		[ 'اقامتگاه', 'مهمانسرا و اقامتگاه',
		  'رزرو مهمانسراهای سازمانی و ویلاهای تفریحی در شهرهای مختلف کشور با نرخ ترجیحی و امکانات کامل.' ],
	];

	$card_defaults = [
		[ [ '◎', 'بدون بهره', 'اقساط بدون سود و کارمزد اضافی.' ],
		  [ '✓', 'بازپرداخت بلندمدت', 'امکان تقسیط تا ۲۴ ماه.' ],
		  [ '★', 'تنوع کالا', 'از لوازم خانگی تا دیجیتال و طلا.' ] ],
		[ [ '◎', 'مقاصد متنوع', 'بیش از ۳۰ مقصد داخلی و خارجی.' ],
		  [ '✓', 'تخفیف ویژه', 'تا ۳۰٪ تخفیف نسبت به نرخ عمومی.' ],
		  [ '★', 'تور خانوادگی', 'امکان همراهی خانواده.' ] ],
		[ [ '◎', 'شبکه گسترده', 'بیش از ۵۰۰ مرکز درمانی.' ],
		  [ '✓', 'دندانپزشکی', 'پوشش خدمات دندانپزشکی.' ],
		  [ '★', 'عینک و سمعک', 'جبران هزینه لوازم پزشکی.' ] ],
		[ [ '◎', 'اقامت راحت', 'اتاق‌های مجهز با امکانات کامل.' ],
		  [ '✓', 'سراسر کشور', 'مهمانسرا در بیش از ۲۰ استان.' ],
		  [ '★', 'نرخ ویژه', 'تعرفه ترجیحی برای اعضا.' ] ],
	];

	$step_defaults = [
		[ [ 'ثبت درخواست', 'فرم درخواست را در سامانه تکمیل کنید.' ],
		  [ 'بررسی و تایید', 'درخواست ظرف ۴۸ ساعت بررسی می‌شود.' ],
		  [ 'تحویل کالا', 'پس از تایید، کالا ارسال می‌گردد.' ] ],
		[ [ 'انتخاب تور', 'از لیست تورهای فعال انتخاب کنید.' ],
		  [ 'رزرو و پرداخت', 'با پرداخت اقساطی یا نقدی رزرو کنید.' ],
		  [ 'دریافت بلیط', 'مدارک سفر برای شما ارسال می‌شود.' ] ],
		[ [ 'ثبت‌نام', 'فرم عضویت را تکمیل و ارسال کنید.' ],
		  [ 'صدور بیمه‌نامه', 'کارت بیمه شما صادر می‌شود.' ],
		  [ 'استفاده از خدمات', 'به مراکز طرف قرارداد مراجعه کنید.' ] ],
		[ [ 'انتخاب مقصد', 'شهر و تاریخ اقامت را مشخص کنید.' ],
		  [ 'رزرو آنلاین', 'از طریق سامانه رزرو کنید.' ],
		  [ 'تحویل اتاق', 'با کارت شناسایی مراجعه فرمایید.' ] ],
	];

	for ( $t = 1; $t <= 6; $t++ ) {
		$td = $tab_defaults[ $t - 1 ] ?? [ '', '', '' ];
		$add( "pz_tab{$t}_name",  "تب $t — نام تب",     $td[0], 'pz_tabs' );
		$add( "pz_tab{$t}_title", "تب $t — تیتر",       $td[1], 'pz_tabs' );
		$add( "pz_tab{$t}_desc",  "تب $t — توضیح",      $td[2], 'pz_tabs', 'textarea' );

		for ( $c = 1; $c <= 4; $c++ ) {
			$cd = $card_defaults[ $t - 1 ][ $c - 1 ] ?? [ '◎', '', '' ];
			$add( "pz_tab{$t}_c{$c}_icon",  "تب $t / کارت $c — آیکون", $cd[0], 'pz_tabs' );
			$add( "pz_tab{$t}_c{$c}_title", "تب $t / کارت $c — عنوان", $cd[1], 'pz_tabs' );
			$add( "pz_tab{$t}_c{$c}_desc",  "تب $t / کارت $c — توضیح", $cd[2], 'pz_tabs' );
		}
		for ( $s = 1; $s <= 4; $s++ ) {
			$sd = $step_defaults[ $t - 1 ][ $s - 1 ] ?? [ '', '' ];
			$add( "pz_tab{$t}_s{$s}_title", "تب $t / مرحله $s — عنوان", $sd[0], 'pz_tabs' );
			$add( "pz_tab{$t}_s{$s}_desc",  "تب $t / مرحله $s — توضیح", $sd[1], 'pz_tabs' );
		}
		$add_toggle( "pz_tab{$t}_btn_on", "تب $t — ✅ نمایش دکمه", 'pz_tabs', true,
			'تیک را بردارید تا دکمه این تب حذف شود.' );
		$add( "pz_tab{$t}_btn",     "تب $t — متن دکمه", 'اطلاعات بیشتر', 'pz_tabs' );
		$add( "pz_tab{$t}_btn_url", "تب $t — لینک دکمه", '#', 'pz_tabs' );
		pz_icon_control( $wp, "pz_tab{$t}_btn", "تب $t — 🔘 آیکون دکمه", 'pz_tabs', '←' );
	}

	/* ═══════════════════════════════════════════
	 * ۶) آمار
	 * ═══════════════════════════════════════════ */
	$wp->add_section( 'pz_stats', [
		'title' => '📊 بخش آمار',
		'panel' => 'pz_panel',
	] );

	$stat_defaults = [
		[ '🏆', '+۵۰,۰۰۰', 'عضو فعال' ],
		[ '🤝', '+۲۰۰',    'شرکت طرف قرارداد' ],
		[ '⭐', '+۱۵',     'سال تجربه' ],
		[ '🎧', '۲۴/۷',    'پشتیبانی' ],
	];
	$add( 'pz_stats_title', 'تیتر بخش (اختیاری)', '', 'pz_stats' );

	for ( $i = 1; $i <= 6; $i++ ) {
		$d = $stat_defaults[ $i - 1 ] ?? [ '★', '', '' ];
		$add( "pz_stat{$i}_icon",  "آمار $i — آیکون", $d[0], 'pz_stats' );
		$add( "pz_stat{$i}_num",   "آمار $i — عدد",   $d[1], 'pz_stats' );
		$add( "pz_stat{$i}_label", "آمار $i — برچسب", $d[2], 'pz_stats' );
	}

	/* ═══════════════════════════════════════════
	 * ۷) فراخوان
	 * ═══════════════════════════════════════════ */
	$wp->add_section( 'pz_cta', [
		'title' => '📣 بخش فراخوان',
		'panel' => 'pz_panel',
	] );

	$add( 'pz_cta_title', 'تیتر',      'همین حالا عضو شوید', 'pz_cta' );
	$add( 'pz_cta_desc',  'توضیح',     'برای استفاده از تمام خدمات رفاهی، در سامانه ثبت‌نام کنید', 'pz_cta' );
	$add_toggle( 'pz_cta_btn_on', '✅ نمایش دکمه', 'pz_cta', true,
		'تیک را بردارید تا دکمه از سایت حذف شود. متن دکمه حفظ می‌شود.' );
	$add( 'pz_cta_btn',   'متن دکمه',  'ثبت‌نام رایگان', 'pz_cta' );
	$add( 'pz_cta_url',   'لینک دکمه', '#', 'pz_cta' );
	pz_icon_control( $wp, 'pz_cta_btn', '🔘 آیکون داخل دایرهٔ دکمه', 'pz_cta', '↗' );

	/* ═══════════════════════════════════════════
	 * ۸) فوتر
	 * ═══════════════════════════════════════════ */
	$wp->add_section( 'pz_footer', [
		'title' => '🦶 فوتر',
		'panel' => 'pz_panel',
	] );

	$add( 'pz_foot_title', 'تیتر کادر معرفی', 'خدمات رفاهی، ساده و در دسترس', 'pz_footer' );
	$add( 'pz_foot_desc',  'متن معرفی',
		'شرکت رفاه‌یار با هدف ارتقای سطح رفاه کارکنان و خانواده‌های محترم سازمان، مجموعه‌ای از خدمات متنوع شامل خرید اقساطی، تورهای گردشگری، بیمه تکمیلی، اقامتگاه و تسهیلات مالی را در اختیار اعضا قرار می‌دهد.',
		'pz_footer', 'textarea' );

	$add( 'pz_foot_phone',   'تلفن',        '۰۲۱-۰۰۰۰۰۰۰۰', 'pz_footer' );
	$add( 'pz_foot_email',   'ایمیل',       'info@refahyar.example.ir', 'pz_footer' );
	$add( 'pz_foot_address', 'آدرس',        'تهران، دفتر مرکزی رفاه‌یار (نمونه)', 'pz_footer' );
	$add( 'pz_foot_hours',   'ساعات کاری',  'شنبه تا چهارشنبه، ۸ تا ۱۶', 'pz_footer' );

	$add( 'pz_foot_col2', 'عنوان ستون ۲', 'خدمات ما', 'pz_footer' );
	$add( 'pz_foot_col3', 'عنوان ستون ۳', 'دسترسی سریع', 'pz_footer' );
	$add( 'pz_foot_col4', 'عنوان ستون ۴', 'درباره شرکت', 'pz_footer' );

	$add( 'pz_copyright', 'متن کپی‌رایت',
		'کلیه حقوق مادی و معنوی این وب‌سایت متعلق به رفاه‌یار می‌باشد.',
		'pz_footer', 'textarea' );

	/* شبکه‌های اجتماعی */
	$socials = [
		'telegram'  => [ 'تلگرام', '✈' ],
		'instagram' => [ 'اینستاگرام', '◎' ],
		'linkedin'  => [ 'لینکدین', 'in' ],
		'aparat'    => [ 'آپارات', '▶' ],
	];
	foreach ( $socials as $key => $s ) {
		$add( "pz_social_$key", "لینک {$s[0]}", '', 'pz_footer', 'url',
			'خالی بگذارید تا نمایش داده نشود' );
	}

	/* ═══════════════════════════════════════════
	 * ۹) نور پس‌زمینه
	 * ═══════════════════════════════════════════ */
	$wp->add_section( 'pz_aurora', [
		'title' => '✨ نور متحرک پس‌زمینه',
		'panel' => 'pz_panel',
	] );

	$wp->add_setting( 'pz_aurora_on', [ 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ] );
	$wp->add_control( 'pz_aurora_on', [
		'label' => 'نمایش نور متحرک', 'section' => 'pz_aurora', 'type' => 'checkbox',
	] );

	/* 🎬 نسخه ۳.۳۲.۰ — اجبار انیمیشن
	 *
	 * چرا لازم شد؟ مرورگرها یک تنظیم سیستمی دارند به نام
	 * «کاهش حرکت» (prefers-reduced-motion). اگر کاربر آن را
	 * روشن کرده باشد، سایت — طبق استاندارد — همهٔ انیمیشن‌ها
	 * را خاموش می‌کند؛ از جمله سُر خوردن کارت‌های «طرح‌های ویژه».
	 *
	 * کارفرما این انیمیشن را می‌خواهد. پس این تیک اضافه شد:
	 * با روشن کردنش، انیمیشن‌های خودِ قالب حتی با آن تنظیم هم
	 * اجرا می‌شوند.
	 *
	 * 🔴 نسخه ۳.۳۳.۰ — پیش‌فرض «روشن» شد. خواستهٔ صریح کارفرما:
	 * «انیمیشن از بالا به پایین باید بیاید». اگر روزی خواست به
	 * تنظیم سیستم احترام بگذارد، تیک را برمی‌دارد.
	 */
	$wp->add_setting( 'pz_anim_force', [
		'default'           => pz_default( 'pz_anim_force', true ),
		'sanitize_callback' => 'wp_validate_boolean',
		'transport'         => 'refresh',
	] );
	$wp->add_control( 'pz_anim_force', [
		'label'       => '🎬 انیمیشن‌ها همیشه اجرا شوند',
		'section'     => 'pz_aurora',
		'type'        => 'checkbox',
		'description' => 'اگر در ویندوز یا لینوکس تنظیم «کاهش حرکت» روشن باشد، '
			. 'سایت انیمیشن نشان نمی‌دهد. با این تیک، انیمیشن‌های سایت '
			. 'حتی در آن حالت هم اجرا می‌شوند.',
	] );

	/* ═══════════════════════════════════════════
	 * ۱۰) صفحه «درباره ما» — نسخه ۱.۵.۰
	 * ═══════════════════════════════════════════ */
	$wp->add_section( 'pz_about', [
		'title'       => '📖 صفحه درباره ما',
		'panel'       => 'pz_panel',
		'description' => 'برای دیدن این تنظیمات، ابتدا برگه‌ای بسازید و قالب آن را «درباره ما» انتخاب کنید.',
	] );

	/* --- سربرگ صفحه --- */
	$add_toggle( 'pz_ab_hero_on', '━━━ ☑ نمایش سربرگ صفحه', 'pz_about', true,
		'نوار رنگی بالای صفحه با عنوان بزرگ' );
	$add( 'pz_ab_hero_title', 'سربرگ — عنوان',    'درباره ما', 'pz_about' );
	$add( 'pz_ab_hero_sub',   'سربرگ — زیرعنوان', 'متولی امکانات رفاهی و ورزشی سازمان', 'pz_about' );

	/* --- بخش معرفی --- */
	$add_toggle( 'pz_ab_intro_on', '━━━ ☑ نمایش بخش معرفی', 'pz_about', true );
	$add( 'pz_ab_intro_title', 'معرفی — عنوان', 'ما که هستیم؟', 'pz_about' );
	$add( 'pz_ab_intro_p1', 'معرفی — پاراگراف ۱', '', 'pz_about', 'textarea' );
	$add( 'pz_ab_intro_p2', 'معرفی — پاراگراف ۲', '', 'pz_about', 'textarea' );

	/* --- خط زمانی --- */
	$add_toggle( 'pz_ab_tl_on', '━━━ ☑ نمایش خط زمانی', 'pz_about', true,
		'کارت سال با اسکرول همراه می‌شود' );
	$add( 'pz_ab_tl_title', 'خط زمانی — عنوان',    'داستان ما', 'pz_about' );
	$add( 'pz_ab_tl_sub',   'خط زمانی — زیرعنوان', 'مسیری که از سال ۱۴۰۲ آغاز شد', 'pz_about' );

	$wp->add_setting( 'pz_ab_tl_count', [
		'default'           => pz_default( 'pz_ab_tl_count', 4 ),
		'sanitize_callback' => 'absint',
	] );
	$wp->add_control( 'pz_ab_tl_count', [
		'label'       => 'خط زمانی — تعداد مرحله',
		'section'     => 'pz_about',
		'type'        => 'number',
		'input_attrs' => [ 'min' => 1, 'max' => 8, 'step' => 1 ],
		'description' => 'بین ۱ تا ۸ مرحله',
	] );

	for ( $t = 1; $t <= 8; $t++ ) {
		$add( "pz_ab_tl{$t}_year",  "مرحله $t — سال",   '', 'pz_about' );
		$add( "pz_ab_tl{$t}_title", "مرحله $t — عنوان", '', 'pz_about' );
		for ( $l = 1; $l <= 6; $l++ ) {
			$add( "pz_ab_tl{$t}_l{$l}", "مرحله $t — سطر $l", '', 'pz_about', 'text',
				$l === 1 ? 'سطر خالی نمایش داده نمی‌شود' : '' );
		}
	}
	/* --- آمار --- */
	$add_toggle( 'pz_ab_stats_on', '━━━ ☑ نمایش آمار', 'pz_about', true,
		'چهار کارت عددی' );
	$add( 'pz_ab_stats_title', 'آمار — عنوان',    'یک نگاه به ما', 'pz_about' );
	$add( 'pz_ab_stats_sub',   'آمار — زیرعنوان', '', 'pz_about' );
	for ( $i = 1; $i <= 4; $i++ ) {
		$add( "pz_ab_stat{$i}_icon",  "آمار $i — آیکون",  '', 'pz_about' );
		$add( "pz_ab_stat{$i}_num",   "آمار $i — عدد",    '', 'pz_about' );
		$add( "pz_ab_stat{$i}_label", "آمار $i — برچسب",  '', 'pz_about' );
	}

	/* --- مأموریت و چشم‌انداز --- */
	$add_toggle( 'pz_ab_mv_on', '━━━ ☑ نمایش مأموریت و چشم‌انداز', 'pz_about', true );
	$add( 'pz_ab_mv_title', 'مأموریت — عنوان بخش', 'مأموریت و چشم‌انداز', 'pz_about' );
	$add( 'pz_ab_mv_sub',   'مأموریت — زیرعنوان',  '', 'pz_about' );
	$add( 'pz_ab_m_icon',   'کارت مأموریت — آیکون', '🎯', 'pz_about' );
	$add( 'pz_ab_m_title',  'کارت مأموریت — عنوان', 'مأموریت ما', 'pz_about' );
	$add( 'pz_ab_m_text',   'کارت مأموریت — متن',   '', 'pz_about', 'textarea' );
	$add( 'pz_ab_v_icon',   'کارت چشم‌انداز — آیکون', '🔭', 'pz_about' );
	$add( 'pz_ab_v_title',  'کارت چشم‌انداز — عنوان', 'چشم‌انداز ما', 'pz_about' );
	$add( 'pz_ab_v_text',   'کارت چشم‌انداز — متن',   '', 'pz_about', 'textarea' );

	/* --- ارزش‌ها --- */
	$add_toggle( 'pz_ab_val_on', '━━━ ☑ نمایش ارزش‌ها', 'pz_about', true );
	$add( 'pz_ab_val_title', 'ارزش‌ها — عنوان',    'ارزش‌های ما', 'pz_about' );
	$add( 'pz_ab_val_sub',   'ارزش‌ها — زیرعنوان', '', 'pz_about' );
	for ( $i = 1; $i <= 4; $i++ ) {
		$add( "pz_ab_val{$i}_icon",  "ارزش $i — آیکون", '', 'pz_about' );
		$add( "pz_ab_val{$i}_title", "ارزش $i — عنوان", '', 'pz_about' );
		$add( "pz_ab_val{$i}_text",  "ارزش $i — متن",   '', 'pz_about', 'textarea' );
	}

	/* --- دعوت به اقدام --- */
	$add_toggle( 'pz_ab_cta_on', '━━━ ☑ نمایش دعوت به اقدام', 'pz_about', true );
	$add( 'pz_ab_cta_title', 'دعوت — عنوان',    'خدمات ما را ببینید', 'pz_about' );
	$add( 'pz_ab_cta_text',  'دعوت — متن',      '', 'pz_about' );
	$add( 'pz_ab_cta_btn',   'دعوت — متن دکمه', 'مشاهده خدمات', 'pz_about' );
	$add( 'pz_ab_cta_url',   'دعوت — لینک دکمه', '/#services', 'pz_about',
		'text', 'مثال: <code>/#services</code> یا آدرس کامل' );
	pz_icon_control( $wp, 'pz_ab_cta_btn', 'دعوت — 🔘 آیکون دکمه', 'pz_about', '↗' );
	/* ═══════════════════════════════════════════
	 * ۱۱) اسلایدشو صفحه درباره ما — نسخه ۱.۵.۳
	 * ═══════════════════════════════════════════ */
	$wp->add_section( 'pz_ab_slider', [
		'title'       => '🎞 اسلایدشو درباره ما',
		'panel'       => 'pz_panel',
		'description' => 'اسلایدهای بالای صفحه «درباره ما». اسلاید بدون عنوان و بدون تصویر نمایش داده نمی‌شود.',
		'priority'    => 12,
	] );

	$add_toggle( 'pz_ab_sl_on', '━━━ ☑ نمایش اسلایدشو', 'pz_ab_slider', true );

	$wp->add_setting( 'pz_ab_sl_delay', [
		'default'           => pz_default( 'pz_ab_sl_delay', 5 ),
		'sanitize_callback' => 'absint',
	] );
	$wp->add_control( 'pz_ab_sl_delay', [
		'label'       => 'زمان هر اسلاید (ثانیه)',
		'section'     => 'pz_ab_slider',
		'type'        => 'number',
		'input_attrs' => [ 'min' => 2, 'max' => 20, 'step' => 1 ],
	] );

	$wp->add_setting( 'pz_ab_sl_height', [
		'default'           => pz_default( 'pz_ab_sl_height', 340 ),
		'sanitize_callback' => 'absint',
	] );
	$wp->add_control( 'pz_ab_sl_height', [
		'label'       => 'ارتفاع اسلایدشو (پیکسل)',
		'section'     => 'pz_ab_slider',
		'type'        => 'number',
		'input_attrs' => [ 'min' => 180, 'max' => 700, 'step' => 10 ],
	] );

	$add_toggle( 'pz_ab_sl_dots',   '☑ نمایش نقطه‌های پایین', 'pz_ab_slider', true );
	$add_toggle( 'pz_ab_sl_arrows', '☑ نمایش فلش‌های کناری',  'pz_ab_slider', true );
	$add_toggle( 'pz_ab_sl_full',   '🖥 حالت تمام‌صفحه', 'pz_ab_slider', false,
		'اسلایدشو کل ارتفاع نمایشگر را می‌گیرد — مثل دیجی‌کالا. ارتفاع بالا نادیده گرفته می‌شود.' );
	$add_toggle( 'pz_ab_sl_hint',   '⌄ فلش دعوت به اسکرول', 'pz_ab_slider', true,
		'فقط در حالت تمام‌صفحه' );

	$wp->add_setting( 'pz_ab_sl_veil', [
		'default'           => pz_default( 'pz_ab_sl_veil', 68 ),
		'sanitize_callback' => 'absint',
	] );
	$wp->add_control( 'pz_ab_sl_veil', [
		'label'       => 'شفافیت پرده روی تصویر (٪)',
		'section'     => 'pz_ab_slider',
		'type'        => 'range',
		'input_attrs' => [ 'min' => 0, 'max' => 100, 'step' => 2 ],
		'description' => 'عدد بیشتر = رنگ برند پررنگ‌تر روی تصویر',
	] );

	$wp->add_setting( 'pz_ab_sl_title_size', [
		'default'           => pz_default( 'pz_ab_sl_title_size', 0 ),
		'sanitize_callback' => 'absint',
	] );
	$wp->add_control( 'pz_ab_sl_title_size', [
		'label'       => 'اندازه عنوان (پیکسل)',
		'section'     => 'pz_ab_slider',
		'type'        => 'number',
		'input_attrs' => [ 'min' => 0, 'max' => 80, 'step' => 1 ],
		'description' => '۰ = خودکار بر اساس عرض صفحه',
	] );

	$wp->add_setting( 'pz_ab_sl_sub_size', [
		'default'           => pz_default( 'pz_ab_sl_sub_size', 0 ),
		'sanitize_callback' => 'absint',
	] );
	$wp->add_control( 'pz_ab_sl_sub_size', [
		'label'       => 'اندازه زیرعنوان (پیکسل)',
		'section'     => 'pz_ab_slider',
		'type'        => 'number',
		'input_attrs' => [ 'min' => 0, 'max' => 40, 'step' => 1 ],
		'description' => '۰ = خودکار',
	] );

	for ( $i = 1; $i <= 5; $i++ ) {
		$add( "pz_ab_sl{$i}_title", "اسلاید $i — عنوان",    '', 'pz_ab_slider' );
		$add( "pz_ab_sl{$i}_sub",   "اسلاید $i — زیرعنوان", '', 'pz_ab_slider' );
		$add( "pz_ab_sl{$i}_btn",   "اسلاید $i — متن دکمه", '', 'pz_ab_slider',
			'text', 'خالی = بدون دکمه' );
		$add( "pz_ab_sl{$i}_url",   "اسلاید $i — لینک دکمه", '', 'pz_ab_slider' );
		pz_icon_control( $wp, "pz_ab_sl{$i}_btn", "اسلاید $i — 🔘 آیکون دکمه", 'pz_ab_slider', '←' );

		$wp->add_setting( "pz_ab_sl{$i}_img", [
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		] );
		$wp->add_control( new WP_Customize_Image_Control( $wp, "pz_ab_sl{$i}_img", [
			'label'       => "اسلاید $i — تصویر پس‌زمینه",
			'section'     => 'pz_ab_slider',
			'description' => 'اختیاری — بدون تصویر، رنگ برند نمایش داده می‌شود',
		] ) );

		/* ویدیو */
		$wp->add_setting( "pz_ab_sl{$i}_video", [
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		] );
		$wp->add_control( new WP_Customize_Media_Control( $wp, "pz_ab_sl{$i}_video", [
			'label'       => "اسلاید $i — ویدیو پس‌زمینه",
			'section'     => 'pz_ab_slider',
			'mime_type'   => 'video',
			'description' => 'ویدیو بدون صدا و تکرارشونده پخش می‌شود. تصویر بالا poster آن می‌شود.',
		] ) );

		/* رنگ اختصاصی */
		$add_color( "pz_ab_sl{$i}_c1",  "اسلاید $i — رنگ ۱",     '', 'pz_ab_slider' );
		$add_color( "pz_ab_sl{$i}_c2",  "اسلاید $i — رنگ ۲",     '', 'pz_ab_slider' );
		$add_color( "pz_ab_sl{$i}_ink", "اسلاید $i — رنگ متن",   '', 'pz_ab_slider' );

		$wp->add_setting( "pz_ab_sl{$i}_align", [
			'default'           => 'center',
			'sanitize_callback' => 'sanitize_text_field',
		] );
		$wp->add_control( "pz_ab_sl{$i}_align", [
			'label'   => "اسلاید $i — تراز متن",
			'section' => 'pz_ab_slider',
			'type'    => 'select',
			'choices' => [
				'center' => 'وسط',
				'right'  => 'راست',
				'left'   => 'چپ',
			],
		] );
	}

	/* ═══════════════════════════════════════════
	 * ۱۲) ظاهر خط زمانی — نسخه ۱.۵.۴
	 * ═══════════════════════════════════════════ */
	$wp->add_section( 'pz_tl_style', [
		'title'       => '📐 ظاهر خط زمانی',
		'panel'       => 'pz_panel',
		'description' => 'اندازه، رنگ و فاصله کارت‌های بخش «داستان ما»',
		'priority'    => 13,
	] );

	$tl_nums = [
		[ 'pz_tl_gap',      'فاصله بین مراحل (پیکسل)', 0, 160, 40,
		  'فاصله عمودی بین ردیف‌های خط زمانی' ],
		[ 'pz_tl_radius',   'گردی گوشه‌ها (پیکسل)', 0, 40, 18, '' ],
		[ 'pz_tl_badge_w',  'عرض کارت سال (پیکسل)', 160, 460, 280, '' ],
		[ 'pz_tl_yr_size',  'اندازه متن سال', 12, 40, 19, '' ],
		[ 'pz_tl_ttl_size', 'اندازه عنوان مرحله', 11, 30, 15, '' ],
		[ 'pz_tl_badge_y',  'فاصله کارت سال از بالا', 0, 200, 46,
		  'کارت سال چقدر پایین‌تر بیاید تا با وسط کادر توضیحات هم‌تراز شود' ],
	];
	foreach ( $tl_nums as $t ) {
		list( $id, $label, $min, $max, $def, $desc ) = $t;
		$wp->add_setting( $id, [
			'default'           => pz_default( $id, $def ),
			'sanitize_callback' => 'absint',
		] );
		$wp->add_control( $id, [
			'label'       => $label,
			'section'     => 'pz_tl_style',
			'type'        => 'number',
			'input_attrs' => [ 'min' => $min, 'max' => $max, 'step' => 1 ],
			'description' => $desc,
		] );
	}

	$add_color( 'pz_tl_badge_bg',  'کارت سال — رنگ ۱',    '', 'pz_tl_style' );
	$add_color( 'pz_tl_badge_bg2', 'کارت سال — رنگ ۲',    '', 'pz_tl_style' );
	$add_color( 'pz_tl_badge_ink', 'کارت سال — رنگ متن',  '', 'pz_tl_style' );
	$add_color( 'pz_tl_dot_c',     'رنگ نقطه و خط',       '', 'pz_tl_style' );
	$add_color( 'pz_tl_body_bg',   'کارت محتوا — پس‌زمینه', '', 'pz_tl_style' );
} );
