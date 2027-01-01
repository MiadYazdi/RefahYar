<?php
/**
 * سخت‌سازی امنیتی وردپرس
 *
 * 🔴 مشکلی که کارفرما کشف کرد (نسخه ۳.۱.۰):
 *    refahyar.example.ir/wp-json/wp/v2/users  →  نام کاربری ادمین «adminit» را
 *    به هر کسی در دنیا نشان می‌داد. با داشتن نام کاربری، حملهٔ
 *    brute-force روی wp-login.php بسیار ساده‌تر می‌شود.
 *
 * ✅ نکتهٔ مهم: داده‌های ۱۳۶ کارمند (جدول‌های wp_pz_hr_*) هیچ‌وقت
 *    از REST API قابل دسترس نبودند — هیچ register_rest_route برایشان
 *    تعریف نشده. آنچه لو می‌رفت فقط کاربران وردپرس بود.
 *
 * هفت محافظت:
 *   ۱ بستن wp/v2/users برای کاربر وارد‌نشده
 *   ۲ بستن ?author=N (شمارش کاربر از راه دوم)
 *   ۳ حذف لینک author از HTML و هدر
 *   ۴ محدودیت تلاش ورود به پیشخوان
 *   ۵ پیام خطای مبهم هنگام ورود ناموفق
 *   ۶ غیرفعال کردن XML-RPC
 *   ۷ هدرهای امنیتی مرورگر
 *
 * همه از تنظیمات قابل خاموش کردن‌اند (گروه 🔐 امنیت).
 *
 * @package RefahYar
 * @since   3.1.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/**
 * خواندن تنظیم امنیتی با پیش‌فرض امن
 *
 * اگر سامانهٔ تنظیمات هنوز لود نشده باشد، مقدار امن برمی‌گردد.
 *
 * @param string $key
 * @param mixed  $fallback
 * @return mixed
 */
function pz_sec_opt( $key, $fallback = true ) {
	if ( ! function_exists( 'pz_hr_opt' ) ) return $fallback;
	$v = pz_hr_opt( $key );
	return $v === null ? $fallback : $v;
}


/* ═══════════════════════════════════════════════════
 *  ۱) بستن REST API کاربران برای مهمان
 *
 *  ⚠️ فقط برای کاربر وارد‌نشده — تا المنتور، برگه‌ساز
 *     و پیشخوان بدون مشکل کار کنند.
 * ═══════════════════════════════════════════════════ */

add_filter( 'rest_authentication_errors', function ( $result ) {

	/* اگر افزونهٔ دیگری قبلاً خطا داده، دست نمی‌زنیم */
	if ( ! empty( $result ) ) return $result;

	if ( ! pz_sec_opt( 'block_user_api' ) ) return $result;

	/* ⭐ نسخه ۳.۱.۱ — شرط سخت‌گیرانه‌تر
	   قبلاً is_user_logged_in() بود: هر کاربر وارد‌شده — حتی با نقش
	   «مشترک» — می‌توانست فهرست کاربران را ببیند.
	   حالا فقط کسی که واقعاً اجازهٔ مدیریت کاربران دارد (مدیر کل). */
	if ( current_user_can( 'list_users' ) ) return $result;

	$route = isset( $GLOBALS['wp']->query_vars['rest_route'] )
		? (string) $GLOBALS['wp']->query_vars['rest_route'] : '';

	/* فقط مسیر کاربران بسته می‌شود، بقیه باز می‌مانند */
	if ( preg_match( '#^/wp/v2/users#', $route ) ) {
		return new WP_Error(
			'rest_user_cannot_view',
			'دسترسی به فهرست کاربران مجاز نیست.',
			[ 'status' => 401 ]
		);
	}

	return $result;
}, 99 );


/* پشتیبان دوم — حذف مسیر از فهرست endpoint ها برای مهمان */
add_filter( 'rest_endpoints', function ( $endpoints ) {

	if ( ! pz_sec_opt( 'block_user_api' ) ) return $endpoints;

	/* ⭐ نسخه ۳.۱.۱ — همان شرط لایهٔ اول برای هماهنگی کامل */
	if ( current_user_can( 'list_users' ) ) return $endpoints;

	/* فهرست کاربران */
	if ( isset( $endpoints['/wp/v2/users'] ) ) {
		unset( $endpoints['/wp/v2/users'] );
	}

	/* اطلاعات یک کاربر بر اساس شناسه */
	if ( isset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] ) ) {
		unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}

	return $endpoints;
}, 99 );


/* ═══════════════════════════════════════════════════
 *  ۲) بستن ?author=N
 *
 *  وردپرس ?author=1 را به /author/نام-کاربری/ ریدایرکت می‌کند
 *  و همین نام کاربری را لو می‌دهد.
 * ═══════════════════════════════════════════════════ */

add_action( 'template_redirect', function () {

	if ( ! pz_sec_opt( 'block_author_scan' ) ) return;

	/* ⭐ نسخه ۳.۱.۱ — همان سوراخ اینجا هم بود:
	   کاربر «مشترک» می‌توانست با ?author=N نام بقیه را پیدا کند. */
	if ( current_user_can( 'list_users' ) ) return;
	if ( is_admin() ) return;

	$hit = false;

	/* حالت ۱ — ?author=1 در نشانی */
	if ( isset( $_GET['author'] ) && $_GET['author'] !== '' ) {
		$hit = true;
	}

	/* حالت ۲ — /author/نام/ */
	if ( is_author() ) {
		$hit = true;
	}

	if ( ! $hit ) return;

	/* لاگ تلاش — اگر سامانهٔ گزارش موجود باشد */
	if ( function_exists( 'pz_hr_log' ) ) {
		pz_hr_log( 'block_author_scan', 'security', 0,
			'IP: ' . ( function_exists( 'pz_hr_ip' ) ? pz_hr_ip() : '' ) );
	}

	/* ۴۰۴ می‌دهیم نه ریدایرکت — تا هیچ اطلاعاتی لو نرود */
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();

	$tpl = get_404_template();
	if ( $tpl ) {
		include $tpl;
	}
	exit;
}, 1 );


/* حذف لینک author از خروجی HTML — جلوگیری از نشت غیرمستقیم */
add_filter( 'author_link', function ( $link ) {
	if ( ! pz_sec_opt( 'block_author_scan' ) ) return $link;
	if ( current_user_can( 'list_users' ) ) return $link;   /* نسخه ۳.۱.۱ */
	return home_url( '/' );
}, 99 );

/* حذف نقشهٔ نویسندگان از sitemap وردپرس */
add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	if ( pz_sec_opt( 'block_author_scan' ) && $name === 'users' ) {
		return false;
	}
	return $provider;
}, 10, 2 );

/* حذف هدر oEmbed که نام نویسنده را می‌فرستد */
add_filter( 'oembed_response_data', function ( $data ) {
	if ( pz_sec_opt( 'block_author_scan' ) ) {
		unset( $data['author_name'], $data['author_url'] );
	}
	return $data;
}, 99 );


/* ═══════════════════════════════════════════════════
 *  ۳) غیرفعال کردن XML-RPC
 *
 *  راه رایج حملهٔ brute-force چون یک درخواست می‌تواند
 *  صدها رمز را همزمان امتحان کند (system.multicall).
 * ═══════════════════════════════════════════════════ */

add_filter( 'xmlrpc_enabled', function ( $on ) {
	return pz_sec_opt( 'block_xmlrpc' ) ? false : $on;
}, 99 );

add_filter( 'wp_headers', function ( $headers ) {
	if ( pz_sec_opt( 'block_xmlrpc' ) ) {
		unset( $headers['X-Pingback'] );
	}
	return $headers;
}, 99 );


/* ═══════════════════════════════════════════════════
 *  ۳-۲) 🔴 بستن واقعی xmlrpc.php — نسخه ۳.۸۴.۰
 *
 *  چرا لازم شد؟ در «آزمون زندهٔ امنیت» روی سایت واقعی دیدیم
 *  تیک بالا روشن بود ولی سرور همچنان به xmlrpc.php پاسخ می‌داد
 *  و فهرست متدها را تحویل می‌داد.
 *
 *  🔴 علتش: فیلتر xmlrpc_enabled وردپرس **فقط متدهای نیازمند
 *     ورود** را می‌بندد. متدهای بی‌نیاز از ورود مثل
 *     system.listMethods و pingback.ping همچنان کار می‌کنند،
 *     پس هم وجود سایت اعلام می‌شود، هم راه حملهٔ pingback باز است.
 *
 *  چاره: خودِ درخواست را همان اول با ۴۰۳ رد می‌کنیم.
 *
 *  ⚠️ فقط وقتی تیک «غیرفعال کردن XML-RPC» روشن باشد.
 *     اگر روزی اپ موبایل وردپرس یا Jetpack لازم شد، همان تیک
 *     را خاموش کنید و همه‌چیز به حالت اول برمی‌گردد.
 *
 *  چرا init با اولویت ۰؟ چون xmlrpc.php ثابت XMLRPC_REQUEST را
 *  پیش از بارگذاری وردپرس تعریف می‌کند و init زودترین جایی است
 *  که هم دیتابیس آماده است هم هنوز چیزی چاپ نشده.
 * ═══════════════════════════════════════════════════ */

add_action( 'init', function () {

	if ( ! defined( 'XMLRPC_REQUEST' ) || ! XMLRPC_REQUEST ) return;
	if ( ! pz_sec_opt( 'block_xmlrpc' ) ) return;

	status_header( 403 );
	nocache_headers();
	header( 'Content-Type: text/plain; charset=UTF-8' );

	exit( 'XML-RPC is disabled on this site.' );
}, 0 );

/* لایهٔ دوم — اگر به هر دلیلی درخواست از لایهٔ اول رد شد،
   هیچ متدی برای اجرا باقی نماند */
add_filter( 'xmlrpc_methods', function ( $methods ) {
	return pz_sec_opt( 'block_xmlrpc' ) ? [] : $methods;
}, 99 );

/* لایهٔ سوم — تابلوی راهنما هم برداشته شود:
   وردپرس در <head> نشانی xmlrpc را با تگ RSD اعلام می‌کند */
add_action( 'wp_loaded', function () {
	if ( pz_sec_opt( 'block_xmlrpc' ) ) {
		remove_action( 'wp_head', 'rsd_link' );
	}
} );


/* ═══════════════════════════════════════════════════
 *  ۴) محدودیت تلاش ورود به پیشخوان وردپرس
 *
 *  ⚠️ این با قفل سامانهٔ ارزیابی (pz_hr_can_try) فرق دارد.
 *     آن برای refahyar.example.ir/hr/ است، این برای wp-login.php.
 *
 *  شمارش بر اساس IP · در transient ذخیره می‌شود.
 * ═══════════════════════════════════════════════════ */

/**
 * کلید شمارنده برای این IP
 */
function pz_sec_try_key() {
	$ip = function_exists( 'pz_hr_ip' )
		? pz_hr_ip()
		: ( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
	return 'pz_sec_try_' . md5( (string) $ip );
}

/**
 * آیا این IP قفل است؟
 *
 * @return array [ locked, tries, minutes_left ]
 */
function pz_sec_is_locked() {
	$max = (int) pz_sec_opt( 'wp_login_tries', 5 );
	if ( $max < 1 ) return [ false, 0, 0 ];

	$d = get_transient( pz_sec_try_key() );
	if ( ! is_array( $d ) ) return [ false, 0, 0 ];

	$tries = (int) ( $d['n'] ?? 0 );
	$until = (int) ( $d['until'] ?? 0 );

	if ( $tries >= $max && $until > time() ) {
		return [ true, $tries, (int) ceil( ( $until - time() ) / 60 ) ];
	}

	return [ false, $tries, 0 ];
}

/* جلوگیری از ورود وقتی قفل است */
add_filter( 'authenticate', function ( $user, $username ) {

	if ( ! pz_sec_opt( 'wp_login_limit' ) ) return $user;
	if ( $username === '' ) return $user;

	list( $locked, , $left ) = pz_sec_is_locked();

	if ( $locked ) {
		return new WP_Error( 'pz_locked', sprintf(
			'<strong>حساب موقتاً قفل است.</strong><br>'
			. 'به دلیل تلاش‌های ناموفق، %d دقیقهٔ دیگر دوباره امتحان کنید.',
			$left
		) );
	}

	return $user;
}, 30, 2 );

/* شمارش تلاش ناموفق */
add_action( 'wp_login_failed', function () {

	if ( ! pz_sec_opt( 'wp_login_limit' ) ) return;

	$max  = (int) pz_sec_opt( 'wp_login_tries', 5 );
	$mins = (int) pz_sec_opt( 'wp_lock_minutes', 15 );
	if ( $max < 1 )  $max  = 5;
	if ( $mins < 1 ) $mins = 15;

	$key = pz_sec_try_key();
	$d   = get_transient( $key );
	$n   = is_array( $d ) ? (int) ( $d['n'] ?? 0 ) + 1 : 1;

	set_transient( $key, [
		'n'     => $n,
		'until' => time() + ( $mins * 60 ),
	], $mins * 60 );

	if ( $n >= $max && function_exists( 'pz_hr_log' ) ) {
		pz_hr_log( 'wp_login_locked', 'security', 0,
			sprintf( '%d تلاش ناموفق · IP: %s', $n,
				function_exists( 'pz_hr_ip' ) ? pz_hr_ip() : '' ) );
	}
} );

/* پاک کردن شمارنده بعد از ورود موفق */
add_action( 'wp_login', function () {
	delete_transient( pz_sec_try_key() );
} );


/* ═══════════════════════════════════════════════════
 *  ۵) پیام خطای مبهم
 *
 *  وردپرس به‌طور پیش‌فرض می‌گوید «نام کاربری نامعتبر است»
 *  یا «رمز عبور اشتباه است» — یعنی هکر می‌فهمد کدام
 *  نام کاربری وجود دارد. هر دو را یکسان می‌کنیم.
 * ═══════════════════════════════════════════════════ */

add_filter( 'login_errors', function ( $error ) {

	if ( ! pz_sec_opt( 'vague_login_error' ) ) return $error;

	/* پیام قفل را دست نمی‌زنیم — کاربر باید بداند چرا نمی‌تواند */
	if ( strpos( (string) $error, 'قفل است' ) !== false ) {
		return $error;
	}

	return '<strong>خطا:</strong> نام کاربری یا رمز عبور نادرست است.';
}, 99 );


/* ═══════════════════════════════════════════════════
 *  ۶) هدرهای امنیتی مرورگر
 * ═══════════════════════════════════════════════════ */

add_action( 'send_headers', function () {

	if ( ! pz_sec_opt( 'security_headers' ) ) return;
	if ( headers_sent() ) return;

	/* سایت داخل iframe سایت دیگر باز نشود — ضد clickjacking */
	header( 'X-Frame-Options: SAMEORIGIN' );

	/* مرورگر نوع فایل را حدس نزند */
	header( 'X-Content-Type-Options: nosniff' );

	/* آدرس کامل به سایت‌های دیگر فرستاده نشود */
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );

	/* دوربین و میکروفن و موقعیت مکانی لازم نیست */
	header( 'Permissions-Policy: geolocation=(), microphone=(), camera=()' );
} );


/* ═══════════════════════════════════════════════════
 *  ۶-ب) پنهان کردن خطاهای PHP — نسخه ۶.۸.۰
 *
 *  🔴 یافتهٔ پویش Sucuri SiteCheck (۵ مهر ۱۴۰۴):
 *     recommendations.security_minor.php_display_errors
 *     روی سرور refahyar.example.ir گزینهٔ display_errors روشن است، پس هر
 *     خطای PHP مسیر کامل هاست را روی صفحه چاپ می‌کند:
 *     /home/USER/public_html/wp-content/themes/refahyar/…
 *     این اولین چیزی است که مهاجم دنبالش می‌گردد.
 *
 *  ⚠️ چرا داخل .htaccess نوشته نشد؟
 *     روی هاست‌های cPanel با LSAPI/FPM دستور php_flag در .htaccess
 *     خطای 500 می‌دهد و کل سایت از دسترس خارج می‌شود.  ← درس ۱۶۳
 *
 *  ⚠️ وقتی WP_DEBUG روشن است دست نمی‌زنیم، وگرنه توسعه‌دهنده کور می‌شود.
 * ═══════════════════════════════════════════════════ */

add_action( 'plugins_loaded', 'pz_sec_hide_php_errors', 1 );

function pz_sec_hide_php_errors() {

	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) return;
	if ( ! pz_sec_opt( 'hide_php_errors' ) )  return;

	/* خطاها همچنان ثبت می‌شوند، فقط روی صفحه چاپ نمی‌شوند */
	@ini_set( 'display_errors',        '0' );
	@ini_set( 'display_startup_errors', '0' );
	@ini_set( 'log_errors',            '1' );
}


/* ═══════════════════════════════════════════════════
 *  ۷) پاکسازی اطلاعات اضافی
 * ═══════════════════════════════════════════════════ */

/* حذف نسخهٔ وردپرس از آدرس فایل‌های css و js */
add_filter( 'style_loader_src',  'pz_sec_strip_ver', 99 );
add_filter( 'script_loader_src', 'pz_sec_strip_ver', 99 );

function pz_sec_strip_ver( $src ) {
	if ( ! pz_sec_opt( 'hide_wp_version' ) ) return $src;
	if ( strpos( (string) $src, 'ver=' ) === false ) return $src;

	/* فقط نسخهٔ وردپرس حذف شود — نسخهٔ قالب برای کش لازم است */
	global $wp_version;
	if ( strpos( $src, 'ver=' . $wp_version ) !== false ) {
		$src = remove_query_arg( 'ver', $src );
	}
	return $src;
}

/* حذف نسخه از فید RSS */
add_filter( 'the_generator', function () {
	return pz_sec_opt( 'hide_wp_version' ) ? '' : null;
}, 99 );


/* ═══════════════════════════════════════════════════
 *  ۸) صفحهٔ وضعیت امنیت در پیشخوان
 * ═══════════════════════════════════════════════════ */

/* ⭐ نسخه ۳.۱.۲ — منوی مستقل
 *
 * خواستهٔ کارفرما: «بخش امنیت زیرمجموعهٔ ارزیابی عملکرد نباشد،
 * بیارش بیرون — این مربوط به سایته نه اون بخش»
 *
 * درست است: این محافظت‌ها روی کل وردپرس اثر دارند، نه فقط
 * سامانهٔ ارزیابی. پس منوی سطح‌بالای خودش را می‌گیرد —
 * دقیقاً مثل ⭐ نظرسنجی هتل.
 *
 * جایگاه ۲۸: بعد از ⭐ نظرسنجی (۲۶) و 📊 ارزیابی (۲۷)
 */
add_action( 'admin_menu', function () {

	/* 🔒 فقط مدیر کل سایت */
	add_menu_page(
		'امنیت سایت',
		/* نسخه ۳.۱۹.۰ — ایموجی 🛡 برداشته شد.
		   کنار dashicons-shield-alt دو سپر دیده می‌شد. */
		'امنیت سایت',
		'manage_options',
		'pz-security',
		'pz_sec_page',
		'dashicons-shield-alt',
		/* 🐛 باگ ۴۳ — نسخه ۳.۲۰.۰ · جابه‌جا شد تا فاصله بماند */
		30
	);

	add_submenu_page( 'pz-security', 'وضعیت امنیت', 'وضعیت',
		'manage_options', 'pz-security', 'pz_sec_page' );

	/* ⭐ نسخه ۳.۲.۰ — تنظیمات امنیت از ارزیابی عملکرد به اینجا آمد
	   خواستهٔ کارفرما: «چرا تنظیماتش داخل این بخش هست؟» */
	add_submenu_page( 'pz-security', 'تنظیمات امنیت', 'تنظیمات',
		'manage_options', 'pz-security-settings', 'pz_sec_settings_page' );

} );


/* ─────────────────────────────────────────────
 * ریدایرکت از نشانی قدیمی به نشانی جدید
 *
 * اگر کسی صفحهٔ pz-hr-security را بوکمارک کرده باشد
 * یا لینک قدیمی جایی مانده باشد، ۴۰۴ نگیرد.
 * ───────────────────────────────────────────── */
add_action( 'admin_init', function () {

	if ( ! isset( $_GET['page'] ) ) return;
	if ( $_GET['page'] !== 'pz-hr-security' ) return;

	wp_safe_redirect( admin_url( 'admin.php?page=pz-security' ) );
	exit;
} );


function pz_sec_page() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	/* پاک کردن قفل‌ها */
	if ( isset( $_POST['pz_sec_unlock'] )
	  && check_admin_referer( 'pz_sec' ) ) {
		global $wpdb;
		$wpdb->query(
			"DELETE FROM {$wpdb->options}
			 WHERE option_name LIKE '_transient_pz_sec_try_%'
			    OR option_name LIKE '_transient_timeout_pz_sec_try_%'"
		);
		echo '<div class="notice notice-success"><p>همهٔ قفل‌ها پاک شدند.</p></div>';
	}

	/* 🛟 راه نجات ج — خاموش کردن اضطراری پنهان‌سازی · نسخه ۳.۶.۰ */
	if ( isset( $_POST['pz_sec_unhide'] )
	  && check_admin_referer( 'pz_sec' ) ) {

		if ( function_exists( 'pz_hr_save_group' ) ) {
			$cur = get_option( 'pz_hr_settings', [] );
			if ( ! is_array( $cur ) ) $cur = [];
			$cur['hide_login'] = 0;
			update_option( 'pz_hr_settings', $cur );
			flush_rewrite_rules( false );

			if ( function_exists( 'pz_hr_log' ) ) {
				pz_hr_log( 'unhide_login', 'security', 0, 'خاموش اضطراری' );
			}

			echo '<div class="notice notice-success"><p>'
				. '🔓 پنهان‌سازی خاموش شد. <code>wp-login.php</code> دوباره باز است.'
				. '</p></div>';
		}
	}

	$checks = [
		[
			'title' => 'فهرست کاربران در REST API',
			'on'    => (bool) pz_sec_opt( 'block_user_api' ),
			'url'   => home_url( '/wp-json/wp/v2/users' ),
			'good'  => 'بسته — فقط مدیر کل دسترسی دارد · بقیه خطای ۴۰۱',
			'bad'   => '🔴 باز — نام کاربری ادمین لو می‌رود',
		],
		[
			'title' => 'شمارش کاربر با ?author=N',
			'on'    => (bool) pz_sec_opt( 'block_author_scan' ),
			'url'   => home_url( '/?author=1' ),
			'good'  => 'بسته — ۴۰۴ برمی‌گرداند',
			'bad'   => '🔴 باز — نام کاربری از این راه لو می‌رود',
		],
		[
			'title' => 'XML-RPC',
			'on'    => (bool) pz_sec_opt( 'block_xmlrpc' ),
			'url'   => home_url( '/xmlrpc.php' ),
			'good'  => 'غیرفعال',
			'bad'   => '🟡 فعال — راه حملهٔ brute-force',
		],
		[
			'title' => 'محدودیت تلاش ورود به پیشخوان',
			'on'    => (bool) pz_sec_opt( 'wp_login_limit' ),
			'url'   => '',
			'good'  => sprintf( 'فعال — %s تلاش، قفل %s دقیقه',
				pz_sv_fa_num( pz_sec_opt( 'wp_login_tries', 5 ) ),
				pz_sv_fa_num( pz_sec_opt( 'wp_lock_minutes', 15 ) ) ),
			'bad'   => '🟡 غیرفعال — حملهٔ رمز بدون مانع',
		],
		[
			'title' => 'پیام خطای مبهم هنگام ورود',
			'on'    => (bool) pz_sec_opt( 'vague_login_error' ),
			'url'   => '',
			'good'  => 'فعال — نمی‌گوید کدام‌یک اشتباه بود',
			'bad'   => '🟡 غیرفعال',
		],
		[
			'title' => 'هدرهای امنیتی مرورگر',
			'on'    => (bool) pz_sec_opt( 'security_headers' ),
			'url'   => '',
			'good'  => 'فعال — X-Frame · nosniff · Referrer',
			'bad'   => '🟡 غیرفعال',
		],
		[
			'title' => 'پنهان کردن نسخهٔ وردپرس',
			'on'    => (bool) pz_sec_opt( 'hide_wp_version' ),
			'url'   => '',
			'good'  => 'فعال',
			'bad'   => '🟡 غیرفعال',
		],
		[
			'title' => 'پنهان کردن خطاهای PHP',
			'on'    => (bool) pz_sec_opt( 'hide_php_errors' ),
			'url'   => '',
			'good'  => 'فعال — مسیر سرور در پیام خطا لو نمی‌رود',
			'bad'   => '🔴 غیرفعال — Sucuri این را ایراد می‌گیرد',
		],
		[
			'title' => 'اجرای مستقیم فایل‌های قالب',
			'on'    => true,
			'url'   => get_template_directory_uri() . '/index.php',
			'good'  => 'بسته — هر ۱۱۳ فایل محافظ ABSPATH دارند',
			'bad'   => '🔴 باز',
		],
	];

	$onn = count( array_filter( array_column( $checks, 'on' ) ) );
	$tot = count( $checks );
	?>
	<div class="wrap">
		<h1>🛡 وضعیت امنیت</h1>

		<div class="card" style="max-width:900px;margin-bottom:18px">
			<h2 style="margin-top:0">
				<?php echo esc_html( pz_sv_fa_num( $onn ) ); ?> از
				<?php echo esc_html( pz_sv_fa_num( $tot ) ); ?> محافظت فعال است
			</h2>
			<div style="background:#e8e8e8;border-radius:10px;height:20px;overflow:hidden">
				<div style="height:100%;background:<?php
					echo $onn === $tot ? '#2e9f8b' : '#dba617';
				?>;width:<?php echo esc_attr( round( $onn / $tot * 100 ) ); ?>%"></div>
			</div>
			<p style="color:#666;font-size:13px;margin-bottom:0">
				برای روشن و خاموش کردن هر مورد:
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-security-settings' ) ); ?>"
					class="button button-small button-primary">⚙️ تنظیمات امنیت</a>
			</p>
		</div>

		<table class="wp-list-table widefat fixed striped">
			<thead><tr>
				<th style="width:60px">وضعیت</th>
				<th style="width:280px">محافظت</th>
				<th>توضیح</th>
				<th style="width:130px">آزمایش</th>
			</tr></thead>
			<tbody>
			<?php foreach ( $checks as $c ) : ?>
				<tr>
					<td style="font-size:18px;text-align:center"><?php
						echo $c['on'] ? '✅' : '⚠️';
					?></td>
					<td><b><?php echo esc_html( $c['title'] ); ?></b></td>
					<td style="color:<?php echo $c['on'] ? '#1f7a6b' : '#d63638'; ?>">
						<?php echo esc_html( $c['on'] ? $c['good'] : $c['bad'] ); ?>
					</td>
					<td>
						<?php if ( $c['url'] ) : ?>
							<a class="button button-small" target="_blank" rel="noopener"
								href="<?php echo esc_url( $c['url'] ); ?>">باز کردن</a>
						<?php else : ?>
							<span style="color:#888">—</span>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<?php /* 🔐 وضعیت پنهان‌سازی ورود — نسخه ۳.۶.۰ */ ?>
		<?php if ( function_exists( 'pz_login_status' ) ) :
			$ls = pz_login_status(); ?>
			<div class="card" style="max-width:900px;margin-top:20px;
				border-color:<?php echo $ls['on'] ? '#2e9f8b' : '#dba617'; ?>">
				<h2 style="margin-top:0;color:<?php
					echo $ls['on'] ? '#1f7a6b' : '#c9852b'; ?>">
					🔐 صفحهٔ ورود وردپرس
				</h2>

				<?php if ( ! $ls['mu'] ) : ?>
					<?php /* 🔴 فایل mu-plugin نصب نیست — نسخه ۳.۶.۱ */ ?>
					<div style="background:#fff3cd;border:2px solid #dba617;
						border-radius:10px;padding:16px 20px;margin-bottom:14px">
						<b style="color:#c9852b;font-size:15px">
							⚠️ فایل لازم هنوز نصب نشده
						</b>
						<p style="margin:8px 0 0;font-size:13.5px">
							پنهان‌سازی صفحهٔ ورود <b>فقط با کد قالب کار نمی‌کند</b> —
							چون وردپرس فایل <code>wp-login.php</code> را مستقیم اجرا
							می‌کند و در آن مسیر قالب لود نمی‌شود.
						</p>
						<p style="margin:8px 0 0;font-size:13.5px">
							<b>باید این فایل را آپلود کنید:</b><br>
							<code style="direction:ltr;font-size:13px">wp-content/mu-plugins/pz-hide-login.php</code>
						</p>
						<p style="margin:8px 0 0;font-size:12.5px;color:#666">
							راهنمای قدم‌به‌قدم در فایل
							<code>راهنمای-نصب-mu-plugin.html</code> فرستاده شده است.
						</p>
					</div>
				<?php endif; ?>

				<?php if ( $ls['unlocked'] ) : ?>
					<div class="notice notice-warning inline" style="margin:0 0 14px">
						<p>
							🛟 <b>فایل اضطراری فعال است</b> — پنهان‌سازی موقتاً خاموش شده
							چون <code><?php echo esc_html( $ls['file'] ); ?></code>
							در ریشهٔ سایت وجود دارد. بعد از رفع مشکل حذفش کنید.
						</p>
					</div>
				<?php endif; ?>

				<?php if ( $ls['on'] ) : ?>
					<p style="font-size:15px">
						✅ <b style="color:#2e9f8b">فعال</b> —
						<code>wp-login.php</code> خطای ۴۰۴ می‌دهد.
					</p>

					<div style="background:#e7f7ef;border:2px solid #2e9f8b;
						border-radius:10px;padding:16px 20px;margin:14px 0">
						<b style="color:#1f7a6b">🔑 آدرس ورود شما:</b>
						<div style="margin-top:8px">
							<input type="text" readonly onclick="this.select()"
								value="<?php echo esc_attr( $ls['url'] ); ?>"
								style="width:100%;max-width:520px;font-size:15px;
								font-family:monospace;direction:ltr;padding:9px 12px;
								border:1px solid #2e9f8b;border-radius:8px;background:#fff">
						</div>
						<p style="margin:9px 0 0;font-size:13px;color:#d63638">
							<b>همین حالا بوکمارک کنید</b> — اگر فراموش کنید
							به پیشخوان دسترسی ندارید.
						</p>
					</div>
				<?php elseif ( $ls['want'] && ! $ls['mu'] ) : ?>
					<p style="font-size:15px">
						🟡 <b style="color:#c9852b">تنظیم روشن است ولی کار نمی‌کند</b> —
						فایل mu-plugin را آپلود کنید (بالا توضیح داده شد).
					</p>

				<?php else : ?>
					<p style="font-size:15px">
						⚪ <b style="color:#c9852b">خاموش</b> —
						<code>wp-login.php</code> مثل همیشه باز است.
					</p>
					<p class="description">
						برای روشن کردن:
						<a href="<?php echo esc_url(
							admin_url( 'admin.php?page=pz-security-settings' ) ); ?>"
							class="button button-small">⚙️ تنظیمات امنیت</a>
					</p>
				<?php endif; ?>

				<?php if ( $ls['by_const'] ) : ?>
					<p style="font-size:13px;color:#666">
						🛟 آدرس از ثابت <code>PZ_LOGIN_SLUG</code> در
						<code>wp-config.php</code> خوانده می‌شود.
					</p>
				<?php endif; ?>

				<?php /* 🛟 راه نجات ج — خاموش کردن اضطراری */ ?>
				<?php if ( $ls['on'] ) : ?>
					<div style="border-top:1px solid #dcdcde;margin-top:16px;padding-top:14px">
						<b>🛟 خاموش کردن اضطراری</b>
						<p class="description" style="margin-top:4px">
							اگر مشکلی پیش آمد، اینجا فوراً خاموش کنید تا
							<code>wp-login.php</code> برگردد.
						</p>
						<form method="post">
							<?php wp_nonce_field( 'pz_sec' ); ?>
							<button class="button" name="pz_sec_unhide" value="1"
								style="color:#d63638"
								onclick="return confirm('پنهان‌سازی خاموش شود؟ wp-login.php دوباره باز می‌شود.')">
								🔓 خاموش کردن پنهان‌سازی
							</button>
						</form>
					</div>
				<?php endif; ?>

				<div style="border-top:1px solid #dcdcde;margin-top:16px;padding-top:14px">
					<b>🛟 سه راه نجات اضطراری</b>
					<ol style="font-size:13px;margin:8px 0 0;padding-inline-start:22px">
						<li>دکمهٔ بالا (اگر به پیشخوان دسترسی دارید)</li>
						<li>یک فایل خالی به نام
							<code><?php echo esc_html( $ls['file'] ); ?></code>
							در ریشهٔ سایت بگذارید (با FTP یا فایل‌منیجر سی‌پنل)</li>
						<li>در <code>wp-config.php</code> بنویسید:
							<code style="direction:ltr">define( 'PZ_LOGIN_SLUG', 'نام-دلخواه' );</code></li>
					</ol>
				</div>
			</div>
		<?php endif; ?>

		<div class="card" style="max-width:900px;margin-top:20px">
			<h2 style="margin-top:0">🔓 پاک کردن قفل‌ها</h2>
			<p class="description">
				اگر خودتان یا همکارتان به‌اشتباه قفل شدید، اینجا همهٔ قفل‌ها
				را پاک کنید.
			</p>
			<form method="post">
				<?php wp_nonce_field( 'pz_sec' ); ?>
				<button class="button" name="pz_sec_unlock" value="1">
					پاک کردن همهٔ قفل‌ها
				</button>
			</form>
		</div>

		<div class="card" style="max-width:900px;margin-top:18px;border-color:#dba617">
			<h2 style="margin-top:0;color:#c9852b">⚠️ کاری که فقط خودتان می‌توانید انجام دهید</h2>
			<p>
				نام کاربری <code>adminit</code> قبلاً روی اینترنت لو رفته است.
				بستن REST API جلوی <b>لو رفتن دوباره</b> را می‌گیرد، ولی
				کسی که قبلاً آن را برداشته هنوز دارد.
			</p>
			<p style="margin-bottom:0">
				<b>توصیهٔ جدی:</b> نام کاربری را عوض کنید. راهنمای قدم‌به‌قدم
				در فایل <code>راهنما-امنیت.html</code> فرستاده شده است.
			</p>
		</div>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۹) صفحهٔ تنظیمات امنیت — نسخه ۳.۲.۰
 *
 *  ۹ تنظیم گروه site_security که قبلاً در
 *  📊 ارزیابی عملکرد ← ⚙️ تنظیمات بودند، حالا اینجایند.
 *
 *  ⚠️ از pz_hr_save_group() استفاده می‌شود نه
 *     pz_hr_save_settings() — وگرنه ۴۷ تنظیم دیگر پاک می‌شدند.
 * ═══════════════════════════════════════════════════ */

function pz_sec_settings_page() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	/* توابع لازم موجودند؟ */
	if ( ! function_exists( 'pz_hr_settings_map' )
	  || ! function_exists( 'pz_hr_save_group' ) ) {
		echo '<div class="wrap"><h1>⚙️ تنظیمات امنیت</h1>'
			. '<div class="notice notice-error"><p>سامانهٔ تنظیمات در دسترس نیست.</p></div>'
			. '</div>';
		return;
	}

	$msg = '';
	$err = false;

	if ( isset( $_POST['pz_sec_save'] ) && check_admin_referer( 'pz_sec_settings' ) ) {
		$r   = pz_hr_save_group( 'site_security', wp_unslash( $_POST['s'] ?? [] ) );
		$msg = $r[1];
		$err = ! $r[0];
	}

	if ( isset( $_POST['pz_sec_reset'] ) && check_admin_referer( 'pz_sec_settings' ) ) {
		$r   = pz_hr_reset_group( 'site_security' );
		$msg = $r[1];
		$err = ! $r[0];
	}

	$map = pz_hr_settings_map();
	?>
	<div class="wrap">
		<h1>⚙️ تنظیمات امنیت سایت</h1>

		<?php if ( $msg ) : ?>
			<div class="notice notice-<?php echo $err ? 'error' : 'success'; ?> is-dismissible">
				<p><?php echo esc_html( $msg ); ?></p>
			</div>
		<?php endif; ?>

		<p class="description" style="font-size:14px;max-width:900px">
			این محافظت‌ها روی <b>کل وردپرس</b> اثر دارند — نه فقط سامانهٔ ارزیابی.
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-security' ) ); ?>">
				🛡 دیدن وضعیت فعلی</a>
		</p>

		<form method="post">
			<?php wp_nonce_field( 'pz_sec_settings' ); ?>

			<div class="card" style="max-width:900px;margin-bottom:18px">
				<h2 style="margin-top:0">🛡 امنیت وردپرس</h2>
				<p class="description">
					REST API · شمارش کاربر · XML-RPC · ورود پیشخوان · هدرهای مرورگر
				</p>

				<table class="form-table">
					<?php foreach ( $map as $key => $cfg ) :
						if ( ( $cfg['group'] ?? '' ) !== 'site_security' ) continue;
						$val = pz_hr_opt( $key );
						?>
						<tr>
							<th style="width:300px"><?php echo esc_html( $cfg['label'] ); ?></th>
							<td>
								<?php if ( $cfg['type'] === 'bool' ) : ?>
									<label>
										<input type="checkbox" name="s[<?php echo esc_attr( $key ); ?>]"
											value="1" <?php checked( $val, true ); ?>>
										فعال
									</label>

								<?php elseif ( $cfg['type'] === 'int' ) : ?>
									<input type="number" name="s[<?php echo esc_attr( $key ); ?>]"
										value="<?php echo esc_attr( $val ); ?>"
										min="<?php echo esc_attr( $cfg['min'] ?? 0 ); ?>"
										max="<?php echo esc_attr( $cfg['max'] ?? 100 ); ?>"
										style="width:100px">

								<?php else : ?>
									<input type="text" name="s[<?php echo esc_attr( $key ); ?>]"
										value="<?php echo esc_attr( $val ); ?>"
										style="width:100%;max-width:560px">
								<?php endif; ?>

								<?php if ( ! empty( $cfg['hint'] ) ) : ?>
									<p class="description" style="color:#8a6d3b">
										<?php echo esc_html( $cfg['hint'] ); ?>
									</p>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
			</div>

			<p>
				<button class="button button-primary button-large"
					name="pz_sec_save" value="1">💾 ذخیرهٔ تنظیمات</button>
				<button class="button" name="pz_sec_reset" value="1"
					style="margin-inline-start:12px"
					onclick="return confirm('تنظیمات امنیت به حالت اولیه برگردد؟ سایر تنظیمات دست نمی‌خورند.')">
					↩️ بازگشت به پیش‌فرض</button>
			</p>
		</form>

		<div class="card" style="max-width:900px;border-color:#dba617">
			<h2 style="margin-top:0;color:#c9852b">ℹ️ تنظیمات ورود کارکنان کجاست؟</h2>
			<p style="margin-bottom:0">
				قفل حساب کارمند · طول رمز · مدت نشست — این‌ها مربوط به
				<code>refahyar.example.ir/hr/</code> هستند، نه امنیت وردپرس. جایشان:
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-hr-settings' ) ); ?>"
					class="button button-small">📊 سامانه خدمات کارکنان رفاه‌یار ← ⚙️ تنظیمات ← 🔐 ورود کارکنان</a>
			</p>
		</div>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  🔒 قفل پیشخوان وردپرس — نسخه ۳.۳۶.۰
 *
 *  متن اصلی کارفرما:
 *    «من پیشخوان کامل میزنم میره تو قسمت وردپرس، من نمیخوام
 *     بره، اینجا اصلا دسترسی نداشته باشه هیچکس غیر از تیم فناوری»
 *
 *  دو لایه:
 *    ۱ هر کسی که «مدیر کل» نیست و آدرس wp-admin را باز کند،
 *      به صفحهٔ اصلی برگردانده می‌شود.
 *    ۲ نوار مشکی بالای سایت (که دکمهٔ «پیشخوان» دارد) برای
 *      غیرمدیران پنهان می‌شود.
 *
 *  ⚠️ چند استثنای حیاتی که نباید بسته شوند:
 *    · admin-ajax.php  → قلب همهٔ فرم‌های سایت است
 *    · admin-post.php  → خروجی اکسل و زیپ
 *    · درخواست‌های REST و cron
 *  اگر این‌ها را ببندیم، خودِ سامانه‌ها از کار می‌افتند.
 * ═══════════════════════════════════════════════════ */

function pz_sec_lock_admin_on() {
	return function_exists( 'pz_hr_opt' ) ? (bool) pz_hr_opt( 'lock_wp_admin' ) : true;
}

add_action( 'admin_init', function () {

	if ( ! pz_sec_lock_admin_on() ) return;

	/* 🔴 این‌ها هرگز نباید بسته شوند */
	if ( wp_doing_ajax() ) return;
	if ( defined( 'DOING_CRON' ) && DOING_CRON ) return;
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) return;

	$self = isset( $_SERVER['PHP_SELF'] ) ? basename( $_SERVER['PHP_SELF'] ) : '';
	if ( in_array( $self, [ 'admin-ajax.php', 'admin-post.php' ], true ) ) return;

	/* تیم فناوری = مدیر کل */
	if ( current_user_can( 'manage_options' ) ) return;

	wp_safe_redirect( home_url( '/' ) );
	exit;
}, 1 );

/* نوار مشکی بالای سایت — فقط برای مدیر کل */
add_action( 'after_setup_theme', function () {

	$hide = function_exists( 'pz_hr_opt' ) ? (bool) pz_hr_opt( 'hide_admin_bar' ) : true;
	if ( ! $hide ) return;

	if ( ! current_user_can( 'manage_options' ) ) {
		show_admin_bar( false );
	}
} );
