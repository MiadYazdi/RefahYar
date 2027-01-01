<?php
/**
 * قالب رفاه‌یار — توابع اصلی
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'PZ_VERSION', '1.0.0' );
define( 'PZ_DIR', get_template_directory() );
define( 'PZ_URI', get_template_directory_uri() );

/* =========================================================
 * ۱) پشتیبانی‌های قالب
 * ======================================================= */
add_action( 'after_setup_theme', function () {

	load_theme_textdomain( 'refahyar', PZ_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', [
		'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script',
	] );
	add_theme_support( 'custom-logo', [
		'height'      => 46,
		'width'       => 200,
		'flex-height' => true,
		'flex-width'  => true,
	] );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );

	register_nav_menus( [
		'primary'   => __( 'منوی اصلی (نوار بالا)', 'refahyar' ),
		'secondary' => __( 'منوی فرعی (نوار پایین)', 'refahyar' ),
		'footer_1'  => __( 'فوتر — ستون ۲', 'refahyar' ),
		'footer_2'  => __( 'فوتر — ستون ۳', 'refahyar' ),
		'footer_3'  => __( 'فوتر — ستون ۴', 'refahyar' ),
	] );
} );

/* =========================================================
 * ۲) بارگذاری استایل و اسکریپت
 * ======================================================= */
add_action( 'wp_enqueue_scripts', function () {

	// فونت از inc/typography.php بارگذاری می‌شود

	// استایل اصلی — نسخه بر اساس زمان تغییر فایل تا کش مرورگر خودکار پاک شود
	$css_path = PZ_DIR . '/assets/css/main.css';
	$css_ver  = file_exists( $css_path ) ? filemtime( $css_path ) : PZ_VERSION;
	list( $u, $v ) = pz_asset( 'css/main.css' );   // 🗜 ۶.۶.۰ نسخهٔ فشرده اگر هست
	wp_enqueue_style( 'pz-main', $u, [], $v );

	/* style.css قالب (برای شناسایی وردپرس)
	   🚫 ۳.۹۹.۰ — به‌جای شمارهٔ نسخه، زمان فایل (ضد کش + نسخه لو نرود).
	   🚀 ۶.۷.۰ — اگر خیلی کوچک باشد (کمتر از ۴KB)، به‌جای یک «درخواست
	      مسدودکنندهٔ نمایش» جدا (۷۸۰ms در گزارش PageSpeed) محتوایش را
	      همان‌جا داخل صفحه می‌چسبانیم. */
	$sty_path = get_stylesheet_directory() . '/style.css';

	if ( file_exists( $sty_path ) && filesize( $sty_path ) < 4096 ) {
		wp_add_inline_style( 'pz-main', (string) file_get_contents( $sty_path ) );
	} else {
		wp_enqueue_style( 'pz-style', get_stylesheet_uri(), [ 'pz-main' ],
			file_exists( $sty_path ) ? filemtime( $sty_path ) : null );
	}

	// اسکریپت اصلی — همان منطق نسخه پویا
	$js_path = PZ_DIR . '/assets/js/main.js';
	$js_ver  = file_exists( $js_path ) ? filemtime( $js_path ) : PZ_VERSION;
	list( $u, $v ) = pz_asset( 'js/main.js' );
	wp_enqueue_script( 'pz-main', $u, [], $v, true );

	// تزریق رنگ‌ها و تایپوگرافی سفارشی
	$css = pz_dynamic_css();
	if ( function_exists( 'pz_colors_css' ) ) {
		$css .= pz_colors_css();
	}
	if ( function_exists( 'pz_typography_css' ) ) {
		$css .= pz_typography_css();
	}
	if ( $css ) {
		wp_add_inline_style( 'pz-main', $css );
	}
} );

/* =========================================================
 * ۳) رنگ‌های پویا از Customizer
 * ======================================================= */
function pz_dynamic_css() {
	$brand   = pz_get( 'pz_brand' );
	$brand2  = pz_get( 'pz_brand2' );
	$brand3  = pz_get( 'pz_brand3' );
	$glow    = pz_get( 'pz_glow' );
	$inkdark = pz_get( 'pz_inkdark' );

	$css = sprintf(
		':root{--brand:%s;--brand-2:%s;--brand-3:%s;--brand-glow:%s;--ink-dark:%s;}',
		esc_attr( $brand ), esc_attr( $brand2 ), esc_attr( $brand3 ),
		esc_attr( $glow ), esc_attr( $inkdark )
	);

	/* متغیرهای ظاهری خط زمانی — نسخه ۱.۵.۴
	   فقط مقادیری که کاربر عوض کرده خروجی می‌گیرند */
	$tl = '';
	$px = [
		'pz_tl_radius'   => '--pz-tl-radius',
		'pz_tl_badge_w'  => '--pz-tl-badge-w',
		'pz_tl_yr_size'  => '--pz-tl-yr-size',
		'pz_tl_ttl_size' => '--pz-tl-ttl-size',
		'pz_tl_badge_y'  => '--pz-tl-badge-y',
		'pz_tl_gap'      => '--pz-tl-gap',
	];
	foreach ( $px as $key => $var ) {
		$v = (int) pz_get( $key, 0 );
		if ( $v > 0 ) {
			$tl .= $var . ':' . $v . 'px;';
		}
	}

	$colors = [
		'pz_tl_badge_bg'  => '--pz-tl-badge-bg',
		'pz_tl_badge_bg2' => '--pz-tl-badge-bg2',
		'pz_tl_badge_ink' => '--pz-tl-badge-ink',
		'pz_tl_dot_c'     => '--pz-tl-dot-c',
		'pz_tl_body_bg'   => '--pz-tl-body-bg',
	];
	foreach ( $colors as $key => $var ) {
		$v = pz_get( $key, '' );
		if ( $v ) $tl .= $var . ':' . esc_attr( $v ) . ';';
	}

	if ( $tl ) $css .= ':root{' . $tl . '}';

	/* متغیرهای ظاهری صفحه درباره ما — نسخه ۱.۵.۶ */
	if ( function_exists( 'pz_about_style_css' ) ) {
		$css .= pz_about_style_css();
	}

	return $css;
}

/* =========================================================
 * ۴) اسکریپت حالت شب/روز قبل از رندر (بدون پرش رنگ)
 * ======================================================= */
add_action( 'wp_head', function () {
	$default = pz_get( 'pz_default_theme' );
	?>
	<script>(function(){var d=document.documentElement,s=null;
	try{s=localStorage.getItem('pz-theme')}catch(e){}
	d.setAttribute('data-theme', s || '<?php echo esc_js( $default ); ?>');})();</script>
	<?php
}, 1 );

/* =========================================================
 * ۵) کلاس‌های body
 * ======================================================= */
add_filter( 'body_class', function ( $classes ) {
	if ( is_front_page() ) $classes[] = 'pz-front';
	return $classes;
} );

/* =========================================================
 * ۶) فایل‌های کمکی
 * ======================================================= */
require_once PZ_DIR . '/inc/defaults.php';
require_once PZ_DIR . '/inc/helpers.php';
require_once PZ_DIR . '/inc/sections.php';
require_once PZ_DIR . '/inc/about-sections.php';
require_once PZ_DIR . '/inc/about-style.php';
require_once PZ_DIR . '/inc/colors.php';
require_once PZ_DIR . '/inc/typography.php';
require_once PZ_DIR . '/inc/button-icons.php';
require_once PZ_DIR . '/inc/hf-icons.php';
/* 🔑 دکمهٔ ورود کارکنان در نوار بالا — نسخه ۳.۲۸.۰
   بعد از customizer.php اجرا می‌شود چون تنظیماتش را با
   اولویت ۱۵ به بخش «📌 هدر» اضافه می‌کند. */
require_once PZ_DIR . '/inc/login-button.php';
require_once PZ_DIR . '/inc/hero-order.php';
require_once PZ_DIR . '/inc/buttons.php';
require_once PZ_DIR . '/inc/customizer.php';
require_once PZ_DIR . '/inc/panels.php';
require_once PZ_DIR . '/inc/admin-dark.php';    // 🌙 حالت شب پیشخوان — ۳.۶۲.۰
require_once PZ_DIR . '/inc/print-toggle.php';   // 🖨 کلید دکمه‌های چاپ — نسخه ۳.۵۲.۰

/* --- سرعت و سئو (نسخه ۳.۸.۰) ---
   ⚠️ ترتیب مهم است: perf.php از pz_current_font() در typography.php
   و pz_get() در helpers.php استفاده می‌کند، پس باید بعد از آن‌ها
   بارگذاری شود. درس گرفته از باگ ۳۰ (Fatal error نسخه ۳.۵.۱). */
require_once PZ_DIR . '/inc/perf.php';

/* --- ویجت تماس شناور (نسخه ۳.۹.۰) ---
   جایگزین ساختهٔ خودمان به‌جای ویجت شخص ثالث.
   بدون تبلیغ · بدون Code Snippets · صفر درخواست خارجی. */
require_once PZ_DIR . '/inc/contact-widget.php';
if ( is_admin() ) {
	require_once PZ_DIR . '/inc/contact-admin.php';
}

/* --- 🚗 سامانه ثبت‌نام خودرو (نسخه ۳.۱۳.۰) ---
   گام ۱: جدول‌ها · ورود با پیامک · پروفایل · گزارش
   ⚠️ ترتیب: car-core باید اول باشد چون بقیه به
   توابعش وابسته‌اند — درس باگ ۳۰ (Fatal error ۳.۵.۱). */
require_once PZ_DIR . '/inc/car/car-core.php';
require_once PZ_DIR . '/inc/car/region-merge.php'; // 6.18.7.8 — یکپارچه‌سازی نوع‌نویسی استان
require_once PZ_DIR . '/inc/car/geo-official-data.php'; // 6.18.7.27 — منبعِ رسمی: ۳۱ استان و ۱۱۱۹ شهرستان (از فایلِ کارفرما)
require_once PZ_DIR . '/inc/car/geo-master.php';    // 6.18.7.13 — بانک مرکزی استان/شهر (روی همین منبع)

/* ۶.۱۸.۷.۲۷ — بانک استان/شهرستان از منبعِ رسمی ساخته می‌شود.
   یک‌بار بعد از نصب (نسخهٔ داده عوض شده) و یک‌بار هم اگر مدیر بخواهد از دکمهٔ
   «🔗 هم‌گام‌سازی»؛ در هر بازدید اجرا نمی‌شود (گیرهٔ نسخهٔ داده در option). */
add_action( 'after_switch_theme', function () {
	if ( function_exists( 'pz_geo_seed_official' ) ) {
		pz_geo_seed_official();
	}
} );
add_action( 'admin_init', function () {
	if ( ! is_admin() || ! function_exists( 'pz_geo_seed_official' ) ) {
		return;
	}
	/* فقط اگر نسخهٔ داده با بانک یکی نیست — یک کوئری سبک، نه بازسازیِ هر بار */
	if ( (string) get_option( 'pz_geo_data_ver', '' ) !== ( defined( 'PZ_GEO_DATA_VER' ) ? PZ_GEO_DATA_VER : '' ) ) {
		pz_geo_seed_official();
	}
}, 5 );
/* 🗂 ۶.۱۸.۷.۳۲ — نقطهٔ پایانیِ خواندنِ شهرستان‌های یک استان.
 *
 * چرا: کشوی «شهرستان» در پروفایل و فرم، فهرستش را از یک شیءِ جاوااسکریپتی
 * می‌گرفت؛ اگر همان شیء نرسیده یا ناقص باشد، کاربر «فهرست نیامده» می‌بیند.
 * این نقطهٔ پایانی همان فهرست را مستقیم از بانک می‌دهد (JSON) تا کشو هیچ‌وقت
 * بی‌گزینه نماند. فقط خواندن است و به نشست کاری ندارد.
 */
if ( ! function_exists( 'pz_car_counties_json' ) ) {
	function pz_car_counties_json() {
		$u    = isset( $_GET['pz_counties'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['pz_counties'] ) ) : '';
		$map  = function_exists( 'pz_car_regions' ) ? (array) pz_car_regions() : array();
		$list = ( '' !== $u && isset( $map[ $u ] ) ) ? array_values( (array) $map[ $u ] ) : array();
		wp_send_json_success( array( 'unit' => $u, 'counties' => $list ) );
	}
	add_action( 'wp_ajax_pz_car_counties',        'pz_car_counties_json' );
	add_action( 'wp_ajax_nopriv_pz_car_counties', 'pz_car_counties_json' );
}

require_once PZ_DIR . '/inc/car/car-bot-sync.php';  // 6.18.7.12 — استان/شهر از دیتابیس ربات
require_once PZ_DIR . '/inc/car/car-image.php';   // 🖼 چرخش و اصلاح تصویر — نسخه ۳.۴۴.۰
require_once PZ_DIR . '/inc/car/car-auth.php';
require_once PZ_DIR . '/inc/car/car-form.php';
require_once PZ_DIR . '/inc/car/car-assets.php';
require_once PZ_DIR . '/inc/car/car-page.php';
/* 🐛 باگ ۴۶ — نسخه ۳.۲۱.۱
 *
 * car-settings.php قبلاً داخل if ( is_admin() ) بود و پنل
 * «🚗 سامانه خودرو» در سفارشی‌ساز اصلاً دیده نمی‌شد.
 *
 * چرا؟ سفارشی‌ساز یک قاب پیش‌نمایش دارد که صفحهٔ واقعی سایت
 * را نشان می‌دهد. داخل آن قاب is_admin() نادرست برمی‌گردد،
 * پس فایل لود نمی‌شد، بخش pz_car_sec ساخته نمی‌شد، و وردپرس
 * پنلِ خالی را پنهان می‌کرد.
 *
 * ⚠️ دقیقاً همین درس در نسخه ۲.۸.۰ برای hr-customizer.php
 * گرفته شده بود (کامنت خط ۲۲۸) — من برای خودرو رعایت نکردم.
 *
 * چرا خطرناک نیست؟ این فایل فقط تعریف تابع و ثبت قلاب
 * customize_register و admin_menu دارد. هر دو قلاب در صفحهٔ
 * عادی سایت اجرا نمی‌شوند. */
/* 👥 فهرست‌های جدا — نسخه ۵.۰.۰
   خواستهٔ کارفرما: «سامانهٔ خودرو · سامانهٔ ارزیابی · سامانهٔ ورود کارکنان
   سازمان — هر سه جدا». جدول ورود (wp_pz_people) و جدول مجاز نظرسنجی اماکن
   (wp_pz_fac_person) اینجا ساخته و مدیریت می‌شوند.
   🔴 بیرون از is_admin است چون کلید ورود به /panel/ هم همین‌جاست. */
require_once PZ_DIR . '/inc/people/people-core.php';
require_once PZ_DIR . '/inc/people/access-core.php';    // 🔐 ۵.۱.۰ — افراد مجاز هر کارت
require_once PZ_DIR . '/inc/people/profile-gate.php';   // 🔐 ۶.۱۰.۰ — قفل خدمات تا تکمیل پروفایل

require_once PZ_DIR . '/inc/car/car-settings.php';
require_once PZ_DIR . '/inc/car/car-edit.php';      // ✏️ ویرایش کامل پرونده — ۳.۵۹.۰
/* 🔍 موتور مقایسه — در سایت هم لازم است (کارتابل ← مقایسه اطلاعات).
   صفحهٔ پیشخوانش داخل قلاب admin_menu است، پس در سایت ساخته نمی‌شود. */
require_once PZ_DIR . '/inc/car/car-audit.php';     // 🔍 بررسی/مقایسه — ۳.۶۳.۰
/* 🗑 حذف تکیِ مدارک — ۳.۷۰.۰
   در سایت هم لازم است (کارتابل ← مدارک ← حذف) و هم در پیشخوان
   (قلاب‌های admin_post خودشان فقط در پیشخوان اجرا می‌شوند). */
require_once PZ_DIR . '/inc/car/car-docdel.php';    // 🗑 حذف تکی مدرک — ۳.۷۰.۰
require_once PZ_DIR . '/inc/car/car-upload-admin.php'; // 📤 بارگذاری به‌جای کارمند — ۳.۷۸.۰

if ( is_admin() ) {
	require_once PZ_DIR . '/inc/car/car-admin.php';
	require_once PZ_DIR . '/inc/people/people-admin.php';   // 👥 ۵.۰.۰ — صفحهٔ کارکنان و دسترسی‌ها
	require_once PZ_DIR . '/inc/people/people-geo-tab.php'; // 📍 ۶.۱۸.۷.۲۹ — استان و شهرستان (از نظرسنجی اماکن جدا شد)
	require_once PZ_DIR . '/inc/settings-hub.php';          // ⚙️ ۵.۷.۰ — صفحهٔ مادر تنظیمات
	require_once PZ_DIR . '/inc/backup/backup-admin.php';   // 💾 ۶.۰.۰ — صفحهٔ پشتیبان دیتابیس
	require_once PZ_DIR . '/inc/access-hub.php';           // 🔐 ۶.۱.۰ — «دسترسی‌ها» یک‌جا
}

/* --- نظرسنجی هتل (نسخه ۱.۷.۰) --- */
require_once PZ_DIR . '/inc/survey/survey-core.php';
require_once PZ_DIR . '/inc/survey/survey-settings.php';
require_once PZ_DIR . '/inc/survey/survey-style.php';
require_once PZ_DIR . '/inc/survey/survey-sms.php';
require_once PZ_DIR . '/inc/customizer-sms.php';   // 📨 آینهٔ تنظیمات پیامک — نسخه ۳.۵۲.۰
require_once PZ_DIR . '/inc/survey/survey-handler.php';
if ( is_admin() ) {
	require_once PZ_DIR . '/inc/survey/survey-setup.php';
	require_once PZ_DIR . '/inc/survey/survey-admin.php';
	require_once PZ_DIR . '/inc/survey/survey-stats.php';
	require_once PZ_DIR . '/inc/survey/survey-sms-admin.php';
	require_once PZ_DIR . '/inc/survey/survey-sms-guard.php';  // 🛡 نگهبان پیامک — ۳.۸۰.۰
}

/* ═══════════════════════════════════════════
 * سامانه ارزیابی عملکرد کارکنان — نسخه ۲.۰.۰
 * نامهٔ ۵۰۰/۰۵/۱۷۶۹ · مدیر اداری و منابع انسانی
 * ═══════════════════════════════════════════ */
require_once PZ_DIR . '/inc/hr/hr-core.php';
require_once PZ_DIR . '/inc/hr/hr-auth.php';
require_once PZ_DIR . '/inc/hr/hr-eval-beta.php';  // 🧪 ۶.۱۲.۰ — حالت آزمایشی ارزیابی
require_once PZ_DIR . '/inc/hr/hr-settings.php';
require_once PZ_DIR . '/inc/hr/hr-kpi.php';
require_once PZ_DIR . '/inc/hr/hr-handler.php';

/* دادهٔ گزارش‌ها و داشبورد مدیریتی — نسخه ۳.۵.۰
   بیرون از is_admin() چون در صفحهٔ عمومی refahyar.example.ir/hr/
   هم لازم است (فقط منابع انسانی و مدیرعامل می‌بینند). */
require_once PZ_DIR . '/inc/hr/hr-report-data.php';
require_once PZ_DIR . '/inc/hr/hr-dashboard.php';

/* پنل سفارشی‌ساز ارزیابی — نسخه ۲.۸.۰
   بیرون از is_admin() است چون customize_register در قاب
   پیش‌نمایش هم اجرا می‌شود و آنجا is_admin() نادرست است. */
require_once PZ_DIR . '/inc/hr/hr-customizer.php';

/* ═══ بخش مدیریت در سایت — نسخه ۳.۲۰.۰ ═══
 *
 * خواستهٔ کارفرما: «حتما نیازی به قسمت فناوری نباشه که
 * داخل سایت انجام بده این تنظیماتو»
 *
 * 🔴 نکتهٔ حیاتی که تست test-loadorder گرفت:
 *
 * توابعی که این دو فایل لازم دارند —
 *   pz_hr_open_period · pz_hr_close_period · pz_hr_delete_period
 *   pz_hr_period_stats · pz_hr_create_period
 *   pz_car_delete_reg · pz_car_report_rows · pz_car_row_data
 * — همگی داخل فایل‌هایی بودند که فقط در is_admin() لود
 * می‌شدند. بدون آن‌ها صفحهٔ /hr خطای fatal می‌داد.
 *
 * پس این سه فایل از بلوک is_admin بیرون آمدند و حالا
 * همیشه لود می‌شوند.
 *
 * چرا خطرناک نیست؟
 *   · منوهای پیشخوان روی قلاب admin_menu ثبت می‌شوند که
 *     در صفحهٔ سایت اصلاً اجرا نمی‌شود
 *   · هر کار حساس با current_user_can و check_admin_referer
 *     محافظت می‌شود — صرفِ لود شدن، دسترسی نمی‌دهد
 *   · فقط تعریف تابع است؛ هیچ پرس‌وجویی اجرا نمی‌شود
 *
 * ⚠️ ترتیب مهم است: این‌ها باید *قبل از* hr-manage.php و
 * hr-car-view.php بیایند، چون آن دو از این توابع استفاده می‌کنند. */
require_once PZ_DIR . '/inc/hr/hr-periods.php';    // create/open/close/delete/stats
require_once PZ_DIR . '/inc/car/car-admin.php';    // delete_reg · report_rows · row_data

require_once PZ_DIR . '/inc/hr/hr-manage.php';     // نوار دوره + دو کارت + صفحهٔ دوره‌ها
require_once PZ_DIR . '/inc/hr/hr-car-view.php';   // فهرست ثبت‌نام خودرو در سایت
require_once PZ_DIR . '/inc/hr/hr-car-files.php';  // 🔒 مدارک و خروجی‌ها بدون وردپرس — ۳.۳۶.۰
require_once PZ_DIR . '/inc/hr/hr-staff-list.php'; // 📋 فهرست همهٔ کارکنان با ابزارها — ۳.۸۲.۰
require_once PZ_DIR . '/inc/hr/hr-eval-view.php';  // 👁 مشاهدهٔ کامل کارنامه — ۳.۹۰.۰
require_once PZ_DIR . '/inc/car/car-trash.php';   // ♻️ سطل بازیافت ثبت‌نام — ۳.۹۶.۰
require_once PZ_DIR . '/inc/hr/hr-car-log.php';   // 📜 گزارش فعالیت خودرو در کارتابل — ۳.۹۷.۰

/* 🏨 سامانهٔ «نظرسنجی اماکن» — نسخه ۴.۰.۰
   کارت تازه در پنل خدمات کارکنان: استان ← امکان ← تاریخ و ساعت شمسی ← ۸ پرسش */
require_once PZ_DIR . '/inc/fac/fac-jalali.php';  // تقویم شمسی (تبدیل دوطرفه)
require_once PZ_DIR . '/inc/news/news-core.php';   // 📰 اخبار تصویری با جدول اختصاصی
if ( is_admin() ) require_once PZ_DIR . '/inc/news/news-admin.php';
require_once PZ_DIR . '/inc/fac/fac-core.php';    // جدول‌ها · هم‌گام‌سازی با ربات · پرسش‌ها
require_once PZ_DIR . '/inc/fac/fac-page.php';    // کارت و دو صفحهٔ پنل
require_once PZ_DIR . '/inc/fac/fac-admin.php';   // صفحهٔ پیشخوان + دکمهٔ هم‌گام‌سازی
require_once PZ_DIR . '/inc/hr/hr-fac-view.php';  // کارتابل مدیرعامل + اکسل + فشرده

/* 🏆 سامانهٔ «نظرسنجی برگزاری دومین المپیاد بانوان» — نسخه ۶.۱۶.۰ */
require_once PZ_DIR . '/inc/oly/oly-settings.php'; // تنظیمات کامل + پنل سفارشی‌سازی — ۶.۱۶.۵
require_once PZ_DIR . '/inc/oly/oly-core.php';     // جدول‌ها · دسترسی · پرسش‌ها · سطل بازیافت
require_once PZ_DIR . '/inc/oly/oly-page.php';     // کارت پنل · دو مرحله · نمایش پاسخ ثبت‌شده

/* ⚽ نظرسنجی مستقل سومین دوره المپیاد فوتسال آقایان — جدول/دسترسی، فرم پنل و گزارش HR */
require_once PZ_DIR . '/inc/futsal/futsal-core.php';
require_once PZ_DIR . '/inc/futsal/futsal-page.php';

/* 🛡️ نظرسنجی همایش بیمه — جدول و دسترسی مستقل؛ فقط فهرست مصوب و استثنای مدیرعامل */
require_once PZ_DIR . '/inc/insurance/insurance-core.php';
require_once PZ_DIR . '/inc/insurance/insurance-page.php';
require_once PZ_DIR . '/inc/oly/oly-admin.php';    // صفحهٔ پیشخوان وردپرس
require_once PZ_DIR . '/inc/hr/hr-oly-view.php';   // کارتابل مدیرعامل + آمار تفصیلی + اکسل + فشرده
require_once PZ_DIR . '/inc/futsal/hr-futsal-view.php'; // گزارش مستقل المپیاد فوتسال آقایان، ویژهٔ مدیرعامل

/* سامانهٔ «تسهیلات و وام رفاهی کارکنان» — نسخه ۶.۱۷.۰
   چهار جدول مستقل دیتابیس (user خواندنی · useredite ویرایش‌شده · کارشناسان و سهمیه استان‌ها · پرونده‌های وام) */
require_once PZ_DIR . '/inc/loan/loan-core.php';   // ۴ جدول دیتابیس · سهمیه استانی · قوانین ۱ بار وام / ۲ بار ضامن
require_once PZ_DIR . '/inc/loan/loan-view.php';   // نمای ۳ مرحله‌ای پنل و کارتابل + فرم چاپی A4 تعهد و کسر از حقوق
require_once PZ_DIR . '/inc/loan/loan-admin.php';  // منوی پیشخوان وام رفاهی (page=pz-loan)

require_once PZ_DIR . '/inc/hr/hr-survey-view.php'; // نظرسنجی کربلا در کارتابل — ۳.۲۱.۰
require_once PZ_DIR . '/inc/hr/hr-eval-trash.php'; // ♻️ ۶.۳.۰ — سطل بازیافت ارزیابی‌ها
require_once PZ_DIR . '/inc/hr/hr-svc-view.php';   // 🧰 ۵.۶.۰ — سامانه خدمات کارکنان در کارتابل
require_once PZ_DIR . '/inc/hr/hr-insurance-view.php'; // 🛡️ گزارش محرمانهٔ همایش بیمه برای HR/مدیرعامل
require_once PZ_DIR . '/inc/hr/hr-news.php'; // 📰 مدیریت اخبار فقط برای حساب مجاز HR


/* 🩺 نبض سلامت و صفحهٔ وضعیت — نسخه ۴.۵.۰
   لایهٔ سوم مانیتورینگ: آدرس نبض برای HetrixTools + کارت و صفحهٔ وضعیت
   در کارتابل (فقط مدیرعامل) + زنگ ساعتی. هیچ داده‌ای را تغییر نمی‌دهد. */
/* 💾 پشتیبان‌گیری خودکار کل دیتابیس — نسخه ۶.۰.۰
   هسته بیرون از is_admin است تا زمان‌بند هفتگی (wp-cron) که روی
   خودِ سایت اجرا می‌شود هم آن را ببیند — همان درس باگ ۴۶. */
require_once PZ_DIR . '/inc/backup/backup-core.php';

require_once PZ_DIR . '/inc/health/health-core.php';      // سنجه‌ها · زنگ ساعتی
require_once PZ_DIR . '/inc/health/health-endpoint.php';  // ?pz_health=کلید
require_once PZ_DIR . '/inc/hr/hr-health-view.php';       // کارت و صفحهٔ وضعیت

/* ⏳ نگهبان نشست بی‌کار (خودرو و ارزیابی) — نسخه ۳.۲۹.۰
 *
 * 🔴 عمداً *قبل* از بلوک is_admin و بیرون از آن —
 * درست همان درسی که از باگ ۴۶ گرفتیم: این فایل باید روی
 * خودِ سایت اجرا شود، نه فقط در پیشخوان. اگر داخل بلوک
 * پایین بیفتد، خروج خودکار هرگز کار نمی‌کند.
 *
 * بعد از car-auth.php و hr-auth.php می‌آید؛ خودش هم با
 * function_exists بررسی می‌کند که توابع لازم موجود باشند.
 */
require_once PZ_DIR . '/inc/session-idle.php';

/* 🔖 نشانگر نسخه در صفحات سایت — نسخه ۳.۴۰.۰
   برای اینکه همیشه بشود فهمید کدام نسخه واقعاً اجرا می‌شود.

   🚫 نسخه ۳.۹۹.۰ — خواستهٔ کارفرما: «نمی‌خوام معلوم باشه».
   حالا این نشانگر فقط وقتی چاپ می‌شود که مدیر وردپرس وارد شده باشد؛
   برای بازدیدکننده، کارمند و موتور جستجو هیچ ردی از شمارهٔ نسخه نیست. */
add_action( 'wp_head', function () {
	if ( ! ( is_user_logged_in() && current_user_can( 'manage_options' ) ) ) return;
	echo '<meta name="pz-theme-version" content="' . esc_attr( PZ_VERSION ) . '">' . "\n";
}, 1 );

/* 🔴 hr-admin.php عمداً اینجا نیست.
   آن فایل به توابع hr-staff-crud وابسته است و اگر در سایت
   لود شود، وابستگی می‌شکند. تابع pz_hr_create_period که
   لازمش داشتیم، به hr-periods.php منتقل شد. */
if ( is_admin() ) {
	require_once PZ_DIR . '/inc/hr/hr-import.php';
	require_once PZ_DIR . '/inc/hr/hr-staff-crud.php';
	require_once PZ_DIR . '/inc/hr/hr-admin.php';
	require_once PZ_DIR . '/inc/hr/hr-admin2.php';
	require_once PZ_DIR . '/inc/hr/hr-reports.php';
	require_once PZ_DIR . '/inc/hr/hr-log.php';
	require_once PZ_DIR . '/inc/hr/hr-locks.php';   // 🔒 قفل‌های ورود — ۳.۷۷.۰
}

/* 🎨 ۶.۱۸.۷.۳۰ — کشوی مشترک در «نظرسنجی اماکن» و «نظرسنجی»
 *
 * خواستهٔ کارفرما (با اسکرین): «این چیه چرا همجا میاد اینو درست کن» —
 * یعنی در صفحهٔ اماکن، کشوی **بومیِ مرورگر** باز می‌شد چون pz-select
 * هرگز در آن صفحه بار نمی‌شد (شرطِ enqueue فقط hr و car را می‌پذیرفت).
 * حالا همان کشوی مشترک، دقیقاً همان ظاهرِ بقیهٔ سایت، اینجا هم هست.
 * ⚠️ عمداً **جدا** نوشته شد تا شرطِ اصلیِ hr/car دست‌نخورده بماند. */
add_action( 'wp_enqueue_scripts', function () {
	$is_fac = (bool) get_query_var( 'pz_car' ) && function_exists( 'pz_fac_enabled' ) && pz_fac_enabled();
	$is_sv  = is_page_template( 'page-survey.php' );
	if ( ! $is_fac && ! $is_sv ) {
		return;
	}
	list( $pz_a616_u, $pz_a616_v ) = pz_asset( 'css/pz-select.css' );
	wp_enqueue_style( 'pz-select', $pz_a616_u, [ 'pz-main' ], $pz_a616_v );
	list( $pz_a752_u, $pz_a752_v ) = pz_asset( 'js/pz-select.js' );
	wp_enqueue_script( 'pz-select', $pz_a752_u, [], $pz_a752_v, true );
}, 22 );

/* بارگذاری CSS و JS نظرسنجی — فقط در صفحهٔ نظرسنجی */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_page_template( 'page-survey.php' ) ) {
		return;
	}
	$css = PZ_DIR . '/assets/css/survey.css';
	$js  = PZ_DIR . '/assets/js/survey.js';
	list( $pz_a734_u, $pz_a734_v ) = pz_asset( 'css/survey.css' );
	wp_enqueue_style( 'pz-survey', $pz_a734_u, [ 'pz-main' ], $pz_a734_v );
	list( $pz_a165_u, $pz_a165_v ) = pz_asset( 'js/survey.js' );
	wp_enqueue_script( 'pz-survey', $pz_a165_u, [], $pz_a165_v, true );
}, 20 );

/* بارگذاری CSS و JS سامانه ارزیابی — فقط در همان صفحه
   ⚠️ survey.css هم لازم است چون ستاره‌ها از آنجا می‌آیند
      (خواستهٔ کارفرما: «دقیقا مثل همون باشه») */
add_action( 'wp_enqueue_scripts', function () {

	$is_hr  = is_page_template( 'page-hr.php' );
	/* 🐛 باگ ۴۰ — نسخه ۳.۱۶.۰
	   صفحهٔ خودرو هم از کلاس‌های pz-hr-card و pz-hr-user
	   استفاده می‌کند، ولی این شرط فقط page-hr.php را
	   می‌پذیرفت. نتیجه: کارت پروفایل بدون استایل می‌ماند. */
	$is_car = (bool) get_query_var( 'pz_car' );

	if ( ! $is_hr && ! $is_car ) {
		return;
	}

	$sv_css = PZ_DIR . '/assets/css/survey.css';
	$hr_css = PZ_DIR . '/assets/css/hr.css';
	$hr_js  = PZ_DIR . '/assets/js/hr.js';

	list( $pz_a734_u, $pz_a734_v ) = pz_asset( 'css/survey.css' );
	wp_enqueue_style( 'pz-survey', $pz_a734_u, [ 'pz-main' ], $pz_a734_v );

	list( $pz_a94_u, $pz_a94_v ) = pz_asset( 'css/hr.css' );
	wp_enqueue_style( 'pz-hr', $pz_a94_u, [ 'pz-survey' ], $pz_a94_v );

	/* 🎨 کشویی سفارشی مشترک — نسخه ۳.۴۵.۰
	 *
	 * خواستهٔ کارفرما: «تمام کشویی های سایت رو … مثل پنل خودرو بزن».
	 * تا دیروز این ظاهر فقط در سامانهٔ خودرو بود. حالا هم در
	 * سامانهٔ خودرو و هم در کارتابل مدیر بار می‌شود، پس هر
	 * کشویی تازه‌ای هم خودکار همین شکل را می‌گیرد. */
	$sel_css = PZ_DIR . '/assets/css/pz-select.css';
	$sel_js  = PZ_DIR . '/assets/js/pz-select.js';

	list( $pz_a616_u, $pz_a616_v ) = pz_asset( 'css/pz-select.css' );
	wp_enqueue_style( 'pz-select', $pz_a616_u, [ 'pz-main' ], $pz_a616_v );

	list( $pz_a752_u, $pz_a752_v ) = pz_asset( 'js/pz-select.js' );
	wp_enqueue_script( 'pz-select', $pz_a752_u, [], $pz_a752_v, true );

	/* 🖨 چاپ بدون هدررفت کاغذ — نسخه ۳.۴۶.۰
	 *
	 * خواستهٔ کارفرما: «پرینتش رو یک صفحه — الان فقط یه متن
	 * کوچیک رفته صفحه دوم الکی شده».
	 * CSS فضاهای بی‌مصرف را حذف می‌کند و JS اگر لازم شد کمی
	 * (حداکثر ۲۰٪) کوچک می‌کند تا یک صفحهٔ کامل صرفه‌جویی شود. */
	$prn_css = PZ_DIR . '/assets/css/pz-print.css';
	$prn_js  = PZ_DIR . '/assets/js/pz-print.js';

	list( $pz_a169_u, $pz_a169_v ) = pz_asset( 'css/pz-print.css' );
	wp_enqueue_style( 'pz-print', $pz_a169_u, [ 'pz-hr' ], $pz_a169_v );

	list( $pz_a838_u, $pz_a838_v ) = pz_asset( 'js/pz-print.js' );
	wp_enqueue_script( 'pz-print', $pz_a838_u, [], $pz_a838_v, true );

	/* 📏 ۶.۰.۰ — کوچک/بزرگ کردن ستون‌های فهرست‌ها با کشیدن
	 *
	 * خواستهٔ کارفرما: «قابلیت کوچیک و بزرگ کردن هر ستون برای تمام
	 * لیست‌ها: خرید خودرو، ارزیابی، نظرسنجی اماکن، هتل کربلا».
	 * عرض‌ها در همان مرورگر ذخیره می‌شوند؛ روی سرور چیزی نوشته نمی‌شود. */
	$rsz_js = PZ_DIR . '/assets/js/pz-colresize.js';

	list( $pz_a12_u, $pz_a12_v ) = pz_asset( 'js/pz-colresize.js' );
	wp_enqueue_script( 'pz-colresize', $pz_a12_u, [], $pz_a12_v, true );

	/* اسکریپت ستاره‌ها فقط برای سامانهٔ ارزیابی لازم است */
	if ( $is_hr ) {
		list( $pz_a374_u, $pz_a374_v ) = pz_asset( 'js/hr.js' );
	wp_enqueue_script( 'pz-hr', $pz_a374_u, [], $pz_a374_v, true );
	}
}, 20 );

/* =========================================================
 * ۷) پاکسازی هدر وردپرس
 * ======================================================= */
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );

/* لینک REST API که به شمارش کاربر کمک می‌کند — نسخه ۳.۱.۰ */
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );

/* =========================================================
 * ۷.۱) سخت‌سازی امنیتی — نسخه ۳.۱.۰
 *
 * 🔴 کشف کارفرما: wp-json/wp/v2/users نام کاربری ادمین را
 *    به هر کسی در دنیا نشان می‌داد.
 *
 * بعد از hr-settings لود می‌شود چون از pz_hr_opt() استفاده می‌کند.
 * ======================================================= */
require_once PZ_DIR . '/inc/security.php';

/* 🔬 آزمون زندهٔ امنیت — نسخه ۳.۸۳.۰
   صفحهٔ «وضعیت» فقط تیک‌ها را نشان می‌دهد؛ این یکی واقعاً درخواست
   HTTP می‌زند و می‌گوید مهاجم چه می‌بیند. فقط در پیشخوان لازم است. */
if ( is_admin() ) {
	require_once PZ_DIR . '/inc/security-live.php';
}

/* ✍️ بستن ویرایشگر فایل پیشخوان — نسخه ۳.۸۳.۰
   پیش‌فرض **خاموش** است تا چیزی از دست کارفرما در نرود؛ با تیک
   «no_file_edit» در تنظیمات امنیت روشن می‌شود.
   ⚠️ باید اینجا (قبل از بارگذاری پیشخوان) تعریف شود تا اثر کند. */
if ( ! defined( 'DISALLOW_FILE_EDIT' )
	&& function_exists( 'pz_hr_opt' ) && pz_hr_opt( 'no_file_edit' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

/* 🔐 پنهان کردن صفحهٔ ورود — نسخه ۳.۶.۰
   باید خیلی زود لود شود چون روی plugins_loaded و init کار می‌کند.
   پیش‌فرض خاموش است — کارفرما باید آگاهانه روشنش کند. */
require_once PZ_DIR . '/inc/hide-login.php';

/* =========================================================
 * ۸) طول خلاصه نوشته
 * ======================================================= */
add_filter( 'excerpt_length', function () { return 24; } );
add_filter( 'excerpt_more',   function () { return ' …'; } );

// Access-only patch on the user-supplied baseline; no table/layout assets.
require_once PZ_DIR . '/inc/loan/approved-roster.php';
add_action('wp_enqueue_scripts',function(){
 if(is_page_template('page-hr.php'))wp_enqueue_style('pz-service-card-colors',PZ_URI.'/assets/css/service-card-colors.css',['pz-hr'],PZ_VERSION);
},99);
