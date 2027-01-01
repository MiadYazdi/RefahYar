<?php
/**
 * پنهان کردن صفحهٔ ورود وردپرس
 *
 * خواستهٔ کارفرما (نسخه ۳.۶.۰):
 *   «صفحه ورود و لاگین وردپرس نمایش داده نشه»
 *
 * ┌──────────────────────────────────────────────────┐
 * │  🔴 خطرناک‌ترین بخش کل پروژه                      │
 * │                                                   │
 * │  اگر آدرس مخفی فراموش شود:                        │
 * │    ❌ نه پیشخوان · ❌ نه بازیابی رمز              │
 * │                                                   │
 * │  پس سه راه نجات اضطراری گذاشته شده — پایین ببینید│
 * └──────────────────────────────────────────────────┘
 *
 * چطور کار می‌کند:
 *   ۱ درخواست به /wp-login.php  →  ۴۰۴ واقعی
 *   ۲ درخواست به /ptz-login     →  صفحهٔ ورود اصلی
 *   ۳ /wp-admin بدون نشست       →  ۴۰۴ (نه ریدایرکت که لو بدهد)
 *
 * 🛟 سه راه نجات:
 *   الف) ثابت در wp-config.php:
 *        define( 'PZ_LOGIN_SLUG', 'نام-دلخواه' );
 *   ب)  فایل اضطراری: یک فایل خالی به نام
 *        pz-unlock-login.txt در ریشهٔ سایت بگذارید
 *        → پنهان‌سازی موقتاً خاموش می‌شود
 *   ج)  دکمهٔ خاموش‌کردن در 🛡 امنیت سایت
 *
 * ✅ چیزهایی که نمی‌شکنند:
 *   · المنتور و admin-ajax
 *   · REST API
 *   · سامانهٔ ارزیابی refahyar.example.ir/hr/
 *   · کرون وردپرس
 *
 * @package RefahYar
 * @since   3.6.1
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/**
 * نام فایل اضطراری در ریشهٔ سایت
 */
const PZ_LOGIN_UNLOCK_FILE = 'pz-unlock-login.txt';


/**
 * آدرس مخفی ورود
 *
 * اولویت: ثابت wp-config → تنظیمات → پیش‌فرض
 *
 * @since 3.6.0
 * @return string
 */
function pz_login_slug() {

	/* 🛟 راه نجات الف — ثابت در wp-config.php */
	if ( defined( 'PZ_LOGIN_SLUG' ) && PZ_LOGIN_SLUG ) {
		return sanitize_title( PZ_LOGIN_SLUG );
	}

	$s = function_exists( 'pz_hr_opt' ) ? pz_hr_opt( 'login_slug' ) : '';
	$s = sanitize_title( (string) $s );

	return $s !== '' ? $s : 'ptz-login';
}


/**
 * آیا فایل اضطراری وجود دارد؟
 *
 * 🛟 راه نجات ب — کافی است فایلی به این نام در ریشهٔ سایت
 *    بگذارید تا پنهان‌سازی موقتاً خاموش شود.
 *
 * @since 3.6.0
 * @return bool
 */
function pz_login_unlocked() {
	static $hit = null;
	if ( $hit !== null ) return $hit;

	$hit = file_exists( ABSPATH . PZ_LOGIN_UNLOCK_FILE );
	return $hit;
}


/**
 * آیا پنهان‌سازی فعال است؟
 *
 * @since 3.6.0
 * @return bool
 */
function pz_login_hidden() {

	/* تنظیم خاموش باشد */
	if ( ! function_exists( 'pz_hr_opt' ) ) return false;
	if ( ! pz_hr_opt( 'hide_login' ) )      return false;

	/* 🛟 فایل اضطراری */
	if ( pz_login_unlocked() ) return false;

	/* در محیط خط فرمان (WP-CLI) دخالت نکن */
	if ( defined( 'WP_CLI' ) && WP_CLI ) return false;

	return true;
}


/**
 * نشانی کامل ورود مخفی
 *
 * @since 3.6.0
 */
function pz_login_url( $scheme = 'login' ) {
	return home_url( '/' . pz_login_slug() . '/', $scheme );
}


/**
 * مسیر درخواست فعلی (بدون پارامتر)
 *
 * @since 3.6.0
 */
function pz_login_request_path() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	$uri = wp_parse_url( $uri, PHP_URL_PATH );
	$uri = trim( (string) $uri, '/' );

	/* اگر وردپرس در زیرپوشه است، آن را حذف کن */
	$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	if ( $home !== '' && strpos( $uri, $home ) === 0 ) {
		$uri = trim( substr( $uri, strlen( $home ) ), '/' );
	}

	return $uri;
}


/**
 * آیا این درخواست باید آزاد بماند؟
 *
 * ⚠️ خیلی مهم — اگر این‌ها بسته شوند، المنتور و
 *    افزونه‌ها و کرون می‌شکنند.
 *
 * @since 3.6.0
 */
function pz_login_is_allowed_request() {

	$path = pz_login_request_path();

	/* مسیرهایی که هرگز نباید مسدود شوند */
	$safe = [
		'wp-admin/admin-ajax.php',   /* المنتور · افزونه‌ها */
		'wp-admin/admin-post.php',
		'wp-cron.php',
		'wp-json',                   /* REST API */
		'xmlrpc.php',                /* جداگانه مدیریت می‌شود */
	];

	foreach ( $safe as $s ) {
		if ( $path === $s || strpos( $path, $s . '/' ) === 0 ) {
			return true;
		}
	}

	/* درخواست ایجکس */
	if ( defined( 'DOING_AJAX' ) && DOING_AJAX )   return true;
	if ( defined( 'DOING_CRON' ) && DOING_CRON )   return true;
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) return true;

	return false;
}


/* ═══════════════════════════════════════════════════
 *  ۱) ثبت آدرس مخفی
 * ═══════════════════════════════════════════════════ */

add_action( 'init', function () {

	if ( ! pz_login_hidden() ) return;

	add_rewrite_rule(
		'^' . pz_login_slug() . '/?$',
		'wp-login.php',
		'top'
	);
}, 1 );


/* اگر آدرس عوض شد، قواعد بازنویسی تازه شوند */
add_action( 'update_option_pz_hr_settings', function ( $old, $new ) {

	$a = is_array( $old ) ? ( $old['login_slug'] ?? '' ) : '';
	$b = is_array( $new ) ? ( $new['login_slug'] ?? '' ) : '';

	$c = is_array( $old ) ? ( $old['hide_login'] ?? '' ) : '';
	$d = is_array( $new ) ? ( $new['hide_login'] ?? '' ) : '';

	if ( $a !== $b || $c !== $d ) {
		flush_rewrite_rules( false );
	}
}, 10, 2 );

/* هنگام فعال شدن قالب */
add_action( 'after_switch_theme', function () {
	flush_rewrite_rules( false );
} );


/* ═══════════════════════════════════════════════════
 *  ۲) 🐛 چرا مسدود کردن اینجا نیست؟ — نسخه ۳.۶.۱
 *
 *  تلاش اول در نسخه ۳.۶.۰ شکست خورد. علتش:
 *
 *    وردپرس فایل wp-login.php را **مستقیم** اجرا می‌کند.
 *    در آن مسیر، قالب (این فایل) اصلاً لود نمی‌شود —
 *    پس هر کدی که اینجا بنویسیم اجرا نمی‌شود.
 *
 *  راه درست: فایل mu-plugin که قبل از همه‌چیز اجرا می‌شود.
 *
 *    wp-content/mu-plugins/pz-hide-login.php
 *
 *  آن فایل کار مسدود کردن را انجام می‌دهد. این فایل فقط
 *  تنظیمات، نمایش وضعیت و راه‌های نجات را مدیریت می‌کند.
 *
 *  تابع pz_login_mu_active() بررسی می‌کند آن فایل نصب هست یا نه
 *  و اگر نبود در پیشخوان هشدار می‌دهد.
 * ═══════════════════════════════════════════════════ */

/**
 * آیا فایل mu-plugin نصب است؟
 *
 * @since 3.6.1
 * @return bool
 */
function pz_login_mu_active() {
	return function_exists( 'pz_mu_login_hidden' );
}

/**
 * مسیر کامل جایی که فایل mu-plugin باید باشد
 *
 * @since 3.6.1
 */
function pz_login_mu_path() {
	return WPMU_PLUGIN_DIR . '/pz-hide-login.php';
}


/* ═══════════════════════════════════════════════════
 *  ۳) اصلاح نشانی‌ها در خروجی
 *
 *  همهٔ لینک‌هایی که وردپرس به wp-login.php می‌سازد
 *  باید به آدرس مخفی تبدیل شوند — وگرنه ایمیل بازیابی
 *  رمز و لینک خروج کار نمی‌کنند.
 * ═══════════════════════════════════════════════════ */

/**
 * جایگزینی wp-login.php با آدرس مخفی در یک نشانی
 */
function pz_login_fix_url( $url ) {
	if ( ! pz_login_hidden() ) return $url;
	if ( strpos( (string) $url, 'wp-login.php' ) === false ) return $url;

	return str_replace(
		'wp-login.php',
		pz_login_slug() . '/',
		(string) $url
	);
}

add_filter( 'site_url', function ( $url, $path, $scheme ) {
	if ( strpos( (string) $path, 'wp-login.php' ) === false ) return $url;
	return pz_login_fix_url( $url );
}, 10, 3 );

add_filter( 'network_site_url', function ( $url, $path ) {
	if ( strpos( (string) $path, 'wp-login.php' ) === false ) return $url;
	return pz_login_fix_url( $url );
}, 10, 2 );

add_filter( 'wp_redirect', 'pz_login_fix_url', 10, 1 );
add_filter( 'logout_url',        'pz_login_fix_url', 10, 1 );
add_filter( 'login_url',         'pz_login_fix_url', 10, 1 );
add_filter( 'lostpassword_url',  'pz_login_fix_url', 10, 1 );
add_filter( 'register_url',      'pz_login_fix_url', 10, 1 );

/* ایمیل بازیابی رمز */
add_filter( 'retrieve_password_message', function ( $msg ) {
	return pz_login_fix_url( $msg );
}, 10, 1 );


/* ═══════════════════════════════════════════════════
 *  ۴) هشدار در پیشخوان
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_notices', function () {

	if ( ! current_user_can( 'manage_options' ) ) return;

	/* هشدار فایل اضطراری */
	if ( pz_login_unlocked() && function_exists( 'pz_hr_opt' )
	  && pz_hr_opt( 'hide_login' ) ) {
		?>
		<div class="notice notice-warning">
			<p>
				🛟 <b>فایل اضطراری فعال است.</b>
				پنهان‌سازی صفحهٔ ورود موقتاً خاموش شده چون فایل
				<code><?php echo esc_html( PZ_LOGIN_UNLOCK_FILE ); ?></code>
				در ریشهٔ سایت وجود دارد.
				<br>بعد از رفع مشکل، آن فایل را حذف کنید تا محافظت برگردد.
			</p>
		</div>
		<?php
	}

	/* یادآوری آدرس بعد از روشن کردن */
	$screen = get_current_screen();
	if ( $screen && strpos( (string) $screen->id, 'pz-security' ) !== false
	  && pz_login_hidden() ) {
		?>
		<div class="notice notice-success">
			<p>
				🔐 <b>آدرس ورود شما:</b>
				<code style="font-size:14px"><?php
					echo esc_html( pz_login_url() );
				?></code>
				<br><b style="color:#d63638">همین حالا بوکمارک کنید.</b>
			</p>
		</div>
		<?php
	}
} );


/* ═══════════════════════════════════════════════════
 *  ۵) اطلاعات برای صفحهٔ امنیت
 * ═══════════════════════════════════════════════════ */

/**
 * وضعیت پنهان‌سازی — برای نمایش در 🛡 امنیت سایت
 *
 * @since 3.6.0
 * @return array
 */
function pz_login_status() {
	return [
		'mu'       => pz_login_mu_active(),
		'mu_path'  => defined( 'WPMU_PLUGIN_DIR' ) ? pz_login_mu_path() : '',
		'on'       => pz_login_hidden() && pz_login_mu_active(),
		'want'     => pz_login_hidden(),
		'slug'     => pz_login_slug(),
		'url'      => pz_login_url(),
		'unlocked' => pz_login_unlocked(),
		'by_const' => defined( 'PZ_LOGIN_SLUG' ) && PZ_LOGIN_SLUG,
		'file'     => PZ_LOGIN_UNLOCK_FILE,
	];
}
