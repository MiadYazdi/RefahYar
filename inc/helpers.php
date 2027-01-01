<?php
/**
 * توابع کمکی قالب رفاه‌یار
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * نمایش لوگو — اگر کاربر لوگو آپلود کرده باشد از آن، وگرنه لوگوی پیش‌فرض
 *
 * @param string $variant  horizontal | full | mark
 * @param int    $height   ارتفاع بر حسب پیکسل
 */
function pz_logo( $variant = 'horizontal', $height = 46 ) {
	$custom = get_theme_mod( 'custom_logo' );

	/* لوگوی سفارشی کاربر — همان تصویر در هر دو حالت */
	if ( $custom && $variant === 'horizontal' ) {
		printf(
			'<img src="%s" alt="%s" style="height:%dpx;width:auto;display:block">',
			esc_url( wp_get_attachment_image_url( $custom, 'full' ) ),
			esc_attr( get_bloginfo( 'name' ) ),
			absint( $height )
		);
		return;
	}

	$map = [
		'horizontal' => 'logo-horizontal.png',
		'full'       => 'logo.png',
		'mark'       => 'logo-mark.png',
	];
	$file = $map[ $variant ] ?? $map['horizontal'];
	$src  = PZ_URI . '/assets/img/' . $file;

	/* نسخه شب — فقط برای لوگوهایی که متن «رفاه‌یار» دارند */
	$dark_file = str_replace( '.png', '-dark.png', $file );
	$has_dark  = file_exists( PZ_DIR . '/assets/img/' . $dark_file );

	$alt = esc_attr( get_bloginfo( 'name' ) );

	/* ارتفاع را با متغیر CSS می‌دهیم، نه display
	   تا قواعد نمایش/عدم‌نمایش بتوانند کار کنند */
	$style = sprintf( '--pz-logo-h:%dpx', absint( $height ) );

	/* ── نسخه ۳.۸.۰ — ابعاد صریح برای کاهش لرزش صفحه (CLS) ──
	   گوگل هشدار داده بود: «Image elements do not have explicit
	   width and height». بدون این، مرورگر نمی‌داند چقدر جا باز کند
	   و وقتی عکس می‌رسد کل صفحه می‌پرد.

	   ابعاد را از خود فایل می‌خوانیم (کش‌شده) — هیچ عددی حدس نمی‌زنیم. */
	$dims = '';
	if ( function_exists( 'pz_img_size' ) && pz_get( 'pz_perf_img_dims', true ) ) {
		$size = pz_img_size( $file );
		if ( $size ) {
			$dims = sprintf( ' width="%d" height="%d"', $size[0], $size[1] );
		}
	}

	/* ── نسخه ۳.۸.۰ — اولویت بارگذاری ──
	   لوگوی بزرگ صفحهٔ اول (variant = full) همان عنصر LCP است.
	   گوگل: «fetchpriority=high should be applied»
	   ۱۰۴۰ میلی‌ثانیه تأخیر فقط به همین دلیل بود.

	   🔴 نسخه ۶.۸.۱ — ایراد W3C Validator روی سایت زنده:
	       «Duplicate attribute fetchpriority» (خط ۵۲۳ صفحهٔ اول و
	        خط ۱۰۷۳ صفحهٔ /panel/)

	   علت: افزونهٔ **المنتور** ویژگی «Optimized Image Loading» دارد
	   (پیشخوان ← المنتور ← تنظیمات ← Performance) که با بافر خروجی،
	   خودش `fetchpriority="high"` را درست بعد از `<img` می‌چسباند.
	   نتیجه، تگی بود که دو بار این ویژگی را داشت:
	       <img fetchpriority="high" class="pz-logo" … fetchpriority="high">

	   چاره: دیگر خودمان روی تگ تصویر نمی‌نویسیم. اولویت بالای LCP
	   از راه استانداردِ خودِ گوگل تأمین می‌شود:
	       <link rel="preload" as="image" … fetchpriority="high">
	   که در inc/perf.php با همین شرط ساخته می‌شود — پس هیچ افتی در
	   سرعت رخ نمی‌دهد و HTML هم معتبر می‌ماند.  ← درس ۱۶۶ */
	$prio = ' decoding="async"';

	/* ── نسخه ۶.۹.۰ — لوگوی حالتِ دیده‌نشده تنبل بارگذاری شود ──
	 *
	 * GTmetrix: «Defer offscreen images — 25.5KB».
	 *
	 * وقتی هر دو لوگو (روز و شب) در HTML هستند، مرورگر **هر دو** را
	 * دانلود می‌کند، در حالی‌که یکی از آن‌ها با قاعدهٔ
	 *     img.pz-logo-dark{display:none !important}
	 * اصلاً دیده نمی‌شود.
	 *
	 * چاره: روی لوگوی حالتِ غیرفعال `loading="lazy"` می‌گذاریم.
	 * عنصری که display:none است هیچ‌وقت وارد دید نمی‌شود، پس مرورگر
	 * آن را دانلود نمی‌کند. به‌محض اینکه کاربر کلید روز/شب را بزند و
	 * عنصر نمایان شود، مرورگر همان لحظه فایل را می‌گیرد.
	 *
	 * 🔴 روی لوگوی حالتِ **فعال** هرگز lazy نمی‌گذاریم — آن عنصر LCP
	 *    صفحهٔ اول است و تنبل‌کردنش امتیاز سرعت را خراب می‌کند.
	 *
	 * کدام حالت فعال است؟ همان چیزی که header.php در data-theme
	 * می‌نویسد (نسخه ۶.۸.۲) — پس سرور و مرورگر یک چیز می‌فهمند.
	 */
	$active_theme = function_exists( 'pz_get' ) ? pz_get( 'pz_default_theme' ) : 'dark';
	if ( ! in_array( $active_theme, [ 'light', 'dark' ], true ) ) {
		$active_theme = 'dark';
	}
	$lazy_on   = ! function_exists( 'pz_get' ) || pz_get( 'pz_perf_logo_lazy', true );
	$lazy_attr = ' loading="lazy"';

	if ( $has_dark ) {
		printf(
			'<img class="pz-logo pz-logo-light" src="%s" alt="%s" style="%s"%s%s%s>',
			esc_url( $src ), $alt, esc_attr( $style ), $dims, $prio,
			( $lazy_on && $active_theme === 'dark' ) ? $lazy_attr : ''
		);
		printf(
			'<img class="pz-logo pz-logo-dark" src="%s" alt="%s" style="%s"%s%s%s>',
			esc_url( PZ_URI . '/assets/img/' . $dark_file ), $alt, esc_attr( $style ), $dims, $prio,
			( $lazy_on && $active_theme === 'light' ) ? $lazy_attr : ''
		);
	} else {
		printf(
			'<img class="pz-logo" src="%s" alt="%s" style="%s"%s%s>',
			esc_url( $src ), $alt, esc_attr( $style ), $dims, $prio
		);
	}
}

/**
 * دکمه با دایره جداشونده
 */
function pz_button( $text, $url = '#', $style = 'filled', $icon = '←' ) {
	$cls = 'btn';
	if ( $style === 'filled' ) $cls .= ' filled';
	if ( $style === 'ghost' )  $cls .= ' ghost';

	/* آیکون‌های تصویری (اموجی) نباید هنگام هاور بچرخند —
	   فقط فلش‌ها چرخش ۱۳۵ درجه می‌گیرند. نسخه ۱.۹.۴ */
	$dot_cls = 'dot';
	if ( function_exists( 'pz_icon_is_arrow' ) && ! pz_icon_is_arrow( $icon ) ) {
		$dot_cls .= ' dot-em';
	}

	printf(
		'<a href="%s" class="%s"><span class="%s">%s</span><span class="label">%s</span></a>',
		esc_url( $url ), esc_attr( $cls ), esc_attr( $dot_cls ),
		esc_html( $icon ), esc_html( $text )
	);
}

/**
 * دریافت مقدار از Customizer با پیش‌فرض
 */
function pz_get( $key, $default = null ) {
	if ( $default === null ) {
		$default = pz_default( $key, '' );
	}

	/* ══ 🔴 رفع باگ — نسخه ۶.۹.۰ ══════════════════════════
	 *
	 * باگ: **تیک‌های خاموش‌شده دوباره روشن می‌شدند.**
	 *
	 * هر تنظیم تیکی که پیش‌فرضش «روشن» است (مثل «حذف اسکریپت ایموجی»،
	 * «بارگذاری زودهنگام لوگو»، «هدر HSTS» و …) در سفارشی‌سازی با
	 * sanitize_callback = wp_validate_boolean ذخیره می‌شود، یعنی وقتی
	 * تیک را برمی‌داشتید مقدار **بولیِ false** در دیتابیس می‌نشست.
	 *
	 * ولی منطق «بازیابی مقدار خراب» پایین، false را با «خالی/خراب»
	 * یکی می‌گرفت و پیش‌فرض (true) را برمی‌گرداند. نتیجه:
	 *     کارفرما تیک را برمی‌داشت → ذخیره می‌شد → ولی هیچ اثری نداشت.
	 *
	 * اندازه‌گیری روی وردپرس واقعی (wp eval):
	 *     set_theme_mod('pz_perf_hsts', false);
	 *     pz_get('pz_perf_hsts', true)   →  true   ❌
	 *
	 * چاره: تنظیم‌های بولی اصلاً وارد منطق بازیابی نشوند. برای آن‌ها
	 * فقط دو حالت معنی دارد: «در دیتابیس نیست → پیش‌فرض» یا
	 * «هست → همان مقدار». رشته‌ها (عنوان، متن، رنگ) مثل قبل کار می‌کنند.
	 */
	if ( is_bool( $default ) ) {
		$raw = get_theme_mod( $key, '__pz_unset__' );

		if ( $raw === '__pz_unset__' ) {
			return $default;          // هرگز ذخیره نشده
		}

		return function_exists( 'wp_validate_boolean' )
			? (bool) wp_validate_boolean( $raw )
			: (bool) $raw;
	}

	$value = get_theme_mod( $key, $default );

	/* تشخیص «حذف عمدی» از «مقدار خراب»:

	   get_theme_mod با پیش‌فرض دلخواه صدا می‌زنیم. اگر کلید اصلاً در
	   دیتابیس نباشد، وردپرس همان نگهبان را برمی‌گرداند.

	   - نگهبان برگشت  → کلید ذخیره نشده → پیش‌فرض رجیستری
	   - رشته خالی      → کاربر عمداً پاک کرده → همان خالی
	*/
	if ( $value === '' || $value === null || $value === false ) {

		$sentinel  = '__pz_unset__';
		$raw       = get_theme_mod( $key, $sentinel );
		$is_stored = ( $raw !== $sentinel );

		/* کلید در دیتابیس نیست → مقدار پیش‌فرض */
		if ( ! $is_stored ) {
			return $default;
		}

		/* ذخیره شده و خالی است */
		if ( pz_is_deletable( $key ) ) {
			return '';   // حذف عمدی کاربر
		}

		if ( $default !== '' ) {
			return $default;   // مقدار خراب → بازیابی
		}
	}

	return $value;
}

/**
 * نمایش منو یا پیام راهنما اگر منو تنظیم نشده
 */
function pz_nav( $location, $extra_class = '' ) {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu( [
			'theme_location' => $location,
			'container'      => false,
			'menu_class'     => trim( 'pz-menu ' . $extra_class ),
			'depth'          => 2,
			'fallback_cb'    => false,
		] );
	} elseif ( current_user_can( 'edit_theme_options' ) ) {
		printf(
			'<a href="%s" style="color:#c00;font-size:13px">⚠ منوی «%s» تنظیم نشده</a>',
			esc_url( admin_url( 'nav-menus.php' ) ),
			esc_html( $location )
		);
	}
}

/**
 * یکدست‌سازی ارقام برای نمایش — نسخه ۳.۱۹.۰
 *
 * 🔴 تغییر رفتار: قبلاً لاتین را فارسی می‌کرد، حالا
 * برعکس — هر رقم فارسی یا عربی را لاتین می‌کند.
 *
 * خواستهٔ کارفرما: «اعداد هم انگلیسی کن اینجوری بهتره»
 */
function pz_fa_num( $str ) {
	$fa = [ '۰','۱','۲','۳','۴','۵','۶','۷','۸','۹' ];
	$ar = [ '٠','١','٢','٣','٤','٥','٦','٧','٨','٩' ];
	$en = [ '0','1','2','3','4','5','6','7','8','9' ];
	$s  = str_replace( $fa, $en, (string) $str );
	return str_replace( $ar, $en, $s );
}

/**
 * آیا این فیلد عمداً قابل خالی کردن است؟
 *
 * کاربر با خالی کردن «عنوان» یک کارت، تب یا آمار، آن را حذف می‌کند.
 * پس برای این فیلدها نباید پیش‌فرض را برگردانیم.
 */
function pz_is_deletable( $key ) {
	$patterns = [
		'/^pz_srv\d+_title$/',           // عنوان کارت خدمات
		'/^pz_tab\d+_name$/',            // نام تب
		'/^pz_tab\d+_c\d+_title$/',      // عنوان کارت داخل تب
		'/^pz_tab\d+_s\d+_title$/',      // عنوان مرحله
		'/^pz_stat\d+_num$/',            // عدد آمار
		'/^pz_social_/',                  // شبکه‌های اجتماعی
		'/^pz_custom_/',                  // بخش دلخواه
		/* نسخه ۳.۹.۴ — فیلدهای اختیاری ویجت تماس.
		   بدون این، اگر کاربر شمارهٔ داخلی یا ساعت کاری را
		   در سفارشی‌ساز پاک کند و پیش‌فرضی وجود داشته باشد،
		   سیستم فکر می‌کند «مقدار خراب است» و برش می‌گرداند. */
		'/^pz_cw_ext$/',                  // شمارهٔ داخلی — اختیاری
		'/^pz_cw_hours$/',                // ساعت کاری — اختیاری
		/* نسخه ۳.۱۲.۱ — توضیح دسته‌های موضوع.
		   کارفرما ممکن است بخواهد یک توضیح را کاملاً بردارد
		   و فقط عنوان دسته بماند. */
		'/^pz_cw_tp[1-4]d$/',             // توضیح موضوع — اختیاری
	];

	foreach ( $patterns as $p ) {
		if ( preg_match( $p, $key ) ) {
			return true;
		}
	}
	return false;
}

/**
 * آیا این دکمه باید نمایش داده شود؟
 *
 * نسخه ۱.۴.۱ — تیک «نمایش دکمه» در سفارشی‌ساز
 *
 * منطق:
 *   ۱. اگر تیک برداشته شده باشد  → دکمه نمایش داده نمی‌شود (حتی اگر متن داشته باشد)
 *   ۲. اگر تیک زده باشد و متن خالی باشد → باز هم نمایش داده نمی‌شود
 *   ۳. فقط وقتی تیک زده + متن موجود → دکمه نمایش داده می‌شود
 *
 * چرا تیک بهتر از پاک‌کردن متن است؟
 *   با پاک‌کردن متن، تشخیص «حذف عمدی» از «مقدار خراب» ممکن نیست.
 *   تیک یک سیگنال صریح است و ابهامی ندارد.
 *   ضمناً متن دکمه حفظ می‌شود و هر وقت خواستید دوباره تیک را بزنید.
 *
 * @param string $on_key  کلید تیک   مثلاً pz_hero_btn_on
 * @return bool
 */
function pz_btn_on( $on_key ) {
	$sentinel = '__pz_unset__';
	$raw      = get_theme_mod( $on_key, $sentinel );

	/* کلید در دیتابیس نیست → پیش‌فرض رجیستری (معمولاً روشن) */
	if ( $raw === $sentinel ) {
		return (bool) pz_default( $on_key, true );
	}

	return (bool) $raw;
}

/* ═══════════════════════════════════════════════════
 *  🎨 آیکون‌های رسمی صفحات کاربری — نسخه ۳.۲۲.۰
 *
 *  خواستهٔ کارفرما: «این قشنگ نیست برای یه سایت رسمی»
 *
 *  ایموجی‌های بزرگ (🚗 🔒 🔐 ⏳ 🚫) با آیکون SVG خطی
 *  جایگزین شدند. چرا SVG درون‌خطی و نه فایل جدا؟
 *    · پیش‌نمایش داخل برنامه به شبکه دسترسی ندارد
 *    · یک درخواست HTTP کمتر
 *    · با currentColor رنگ را از پوسته می‌گیرد
 *      پس در حالت روز و شب خودکار درست است
 * ═══════════════════════════════════════════════════ */

/**
 * آیکون خطی رسمی
 *
 * @param string $name  lock · shield · key · clock · denied · list · car · star
 * @param int    $size  اندازه به پیکسل
 * @return string HTML آمادهٔ چاپ
 */
function pz_icon( $name, $size = 44 ) {

	$paths = [
		/* قفل — ورود و دسترسی */
		'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/>'
		        . '<path d="M8 11V7a4 4 0 0 1 8 0v4"/>'
		        . '<circle cx="12" cy="16" r="1.2" fill="currentColor" stroke="none"/>',

		/* سپر — امنیت */
		'shield' => '<path d="M12 3l7 3v5c0 4.4-2.9 8.4-7 10-4.1-1.6-7-5.6-7-10V6l7-3z"/>'
		          . '<path d="M9.2 12.2l2 2 3.6-3.8"/>',

		/* کلید — تغییر رمز */
		'key' => '<circle cx="8" cy="12" r="3.4"/>'
		       . '<path d="M11.4 12H20M17.5 12v3M20 12v2.4"/>',

		/* ساعت — انتظار */
		'clock' => '<circle cx="12" cy="12" r="8.4"/>'
		         . '<path d="M12 7.4V12l3 1.8"/>',

		/* ممنوع — دسترسی نداری */
		'denied' => '<circle cx="12" cy="12" r="8.4"/><path d="M6.1 6.1l11.8 11.8"/>',

		/* فهرست — گزارش */
		'list' => '<path d="M8 6h12M8 12h12M8 18h12"/>'
		        . '<circle cx="4.3" cy="6" r="1.1" fill="currentColor" stroke="none"/>'
		        . '<circle cx="4.3" cy="12" r="1.1" fill="currentColor" stroke="none"/>'
		        . '<circle cx="4.3" cy="18" r="1.1" fill="currentColor" stroke="none"/>',

		/* خودرو — خطی و رسمی */
		'car' => '<path d="M4.5 16.5v2a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-2"/>'
		       . '<path d="M22.5 16.5v2a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-2"/>'
		       . '<path d="M2 16.5h20v-3.2l-1.6-4.1A2 2 0 0 0 18.5 8h-13a2 2 0 0 0-1.9 1.2L2 13.3z"/>'
		       . '<circle cx="6.5" cy="16.5" r="0" /><path d="M5 12.6h14"/>',

		/* ستاره — نظرسنجی */
		'star' => '<path d="M12 3.6l2.6 5.3 5.8.85-4.2 4.1 1 5.75L12 16.9l-5.2 2.7 1-5.75-4.2-4.1 5.8-.85z"/>',

		/* نمودار ستونی — نتایج */
		'chart' => '<path d="M4 20h16"/><rect x="5.5" y="12" width="3.4" height="6" rx=".8"/>'
		         . '<rect x="10.3" y="7.5" width="3.4" height="10.5" rx=".8"/>'
		         . '<rect x="15.1" y="10" width="3.4" height="8" rx=".8"/>',

		/* نمودار خطی صعودی — آمار تفصیلی */
		'trend' => '<path d="M4 20h16"/><path d="M5 15.5l4-4.2 3.2 3 5.2-6"/>'
		         . '<path d="M14 8.3h3.6v3.5"/>',

		/* کاربران — کارکنان */
		'users' => '<circle cx="9" cy="8.4" r="3.1"/>'
		         . '<path d="M3.6 19.4a5.6 5.6 0 0 1 10.8 0"/>'
		         . '<path d="M16.2 6a3.1 3.1 0 0 1 0 5.9"/>'
		         . '<path d="M17.6 14.4a5.6 5.6 0 0 1 2.9 5"/>',

		/* تقویم — دوره‌ها */
		'calendar' => '<rect x="3.6" y="5.4" width="16.8" height="15" rx="2"/>'
		            . '<path d="M3.6 10h16.8M8.4 3.6v3.4M15.6 3.6v3.4"/>',

		/* ═══════════════════════════════════════════════════
		 *  🔴 باگ ۴۹ — نسخه ۳.۲۷.۰
		 *
		 *  در نسخه‌های ۳.۲۲ تا ۳.۲۶ کد در ۳۷ جا pz_icon() را با
		 *  نام‌هایی صدا می‌زد که در این فهرست نبودند. چون خط
		 *  $paths[ $name ] ?? $paths['lock'] است، همهٔ آن‌ها
		 *  بی‌سر و صدا «قفل» نشان داده می‌شدند — نه خطا، نه هشدار.
		 *
		 *  ۲۵ آیکون زیر همان‌هایی هستند که کم بودند. همه با همان
		 *  سبک: قاب ۲۴×۲۴ · فقط خط (stroke) · بدون پُرکردن · هم‌وزن.
		 * ═══════════════════════════════════════════════════ */

		/* تیک — تأیید و تکمیل */
		'check' => '<path d="M4.8 12.6l4.6 4.6L19.2 7.4"/>',

		/* هشدار — مثلث تعجب */
		'warn' => '<path d="M12 4.2 2.9 19.4h18.2z"/>'
		        . '<path d="M12 9.9v4.3"/>'
		        . '<circle cx="12" cy="16.9" r="1.05" fill="currentColor" stroke="none"/>',

		/* اطلاع — دایرهٔ i */
		'info' => '<circle cx="12" cy="12" r="8.4"/>'
		        . '<path d="M12 11.3v4.9"/>'
		        . '<circle cx="12" cy="8.1" r="1.05" fill="currentColor" stroke="none"/>',

		/* کاربر — یک نفر */
		'user' => '<circle cx="12" cy="8.2" r="3.6"/>'
		        . '<path d="M5.4 19.6a6.6 6.6 0 0 1 13.2 0"/>',

		/* ساختمان — واحد و محل خدمت */
		'building' => '<rect x="5" y="3.6" width="14" height="16.8" rx="1.6"/>'
		            . '<path d="M8.8 7.6h2M13.2 7.6h2M8.8 11.4h2M13.2 11.4h2"/>'
		            . '<path d="M10.3 20.4v-4.1h3.4v4.1"/>',

		/* هدف — جانشین‌پروری */
		'target' => '<circle cx="12" cy="12" r="8.4"/><circle cx="12" cy="12" r="4.6"/>'
		          . '<circle cx="12" cy="12" r="1.2" fill="currentColor" stroke="none"/>',

		/* لامپ — پیشنهاد و تحلیل */
		'bulb' => '<path d="M8.8 14.6a5.4 5.4 0 1 1 6.4 0v2.3H8.8z"/>'
		        . '<path d="M9.9 19.9h4.2"/>',

		/* جام — ارتقا و تشویق */
		'trophy' => '<path d="M7.8 4.2h8.4v4.4a4.2 4.2 0 0 1-8.4 0z"/>'
		          . '<path d="M7.8 5.6H5.2v1.5a3 3 0 0 0 2.7 3"/>'
		          . '<path d="M16.2 5.6h2.6v1.5a3 3 0 0 1-2.7 3"/>'
		          . '<path d="M12 12.9v3.1"/><path d="M9.6 19.8h4.8"/>'
		          . '<path d="M10.3 16h3.4v3.8h-3.4z"/>',

		/* تاج — مدیرعامل */
		'crown' => '<path d="M4.4 18.2h15.2"/>'
		         . '<path d="M4.4 8.2l3.6 3.3L12 5.6l4 5.9 3.6-3.3-1.5 7.1H5.9z"/>',

		/* دانلود — خروجی گرفتن */
		'download' => '<path d="M12 4.2v10.3"/><path d="M8.1 10.8 12 14.7l3.9-3.9"/>'
		            . '<path d="M4.8 19.4h14.4"/>',

		/* چاپگر — پرینت */
		'print' => '<path d="M7.4 9.2V4.4h9.2v4.8"/>'
		         . '<rect x="3.9" y="9.2" width="16.2" height="7" rx="1.6"/>'
		         . '<path d="M7.4 13.4h9.2v6.2H7.4z"/>'
		         . '<circle cx="17.1" cy="11.8" r=".9" fill="currentColor" stroke="none"/>',

		/* سند — فایل Word و گزارش */
		'doc' => '<path d="M13.4 3.6H7.2A1.8 1.8 0 0 0 5.4 5.4v13.2a1.8 1.8 0 0 0 1.8 1.8h9.6a1.8 1.8 0 0 0 1.8-1.8V8.4z"/>'
		       . '<path d="M13.4 3.6V8.4h5.2"/><path d="M8.6 13h6.8M8.6 16.3h4.8"/>',

		/* بایگانی — زیپ و آرشیو */
		'archive' => '<rect x="3.4" y="4.4" width="17.2" height="4.3" rx="1.2"/>'
		           . '<path d="M5.3 8.7v9a1.8 1.8 0 0 0 1.8 1.8h9.8a1.8 1.8 0 0 0 1.8-1.8v-9"/>'
		           . '<path d="M10.1 12.6h3.8"/>',

		/* افزودن */
		'plus' => '<path d="M12 5.2v13.6M5.2 12h13.6"/>',

		/* ویرایش — مداد */
		'edit' => '<path d="M16.4 4.5 19.5 7.6"/>'
		        . '<path d="M14.6 6.3 5.4 15.5l-.9 4 4-.9 9.2-9.2z"/>',

		/* چشم — مشاهده */
		'eye' => '<path d="M2.7 12S6.2 6.5 12 6.5 21.3 12 21.3 12 17.8 17.5 12 17.5 2.7 12 2.7 12z"/>'
		       . '<circle cx="12" cy="12" r="2.8"/>',

		/* صندوق ورودی — پیام‌ها */
		'inbox' => '<path d="M5.6 5.4h12.8l2 8.1v3.9a1.8 1.8 0 0 1-1.8 1.8H5.4a1.8 1.8 0 0 1-1.8-1.8v-3.9z"/>'
		         . '<path d="M3.6 13.5h4.2l1.4 2.6h5.6l1.4-2.6h4.2"/>',

		/* کلاه فارغ‌التحصیلی — آموزش */
		'grad' => '<path d="M12 5 2.9 9.3 12 13.7l9.1-4.4z"/>'
		        . '<path d="M6.6 11.4v4.3c0 1.6 2.4 2.9 5.4 2.9s5.4-1.3 5.4-2.9v-4.3"/>'
		        . '<path d="M20.4 10.1v4.6"/>',

		/* اسکناس — مبلغ و پرداخت */
		'money' => '<rect x="2.8" y="6.5" width="18.4" height="11" rx="1.8"/>'
		         . '<circle cx="12" cy="12" r="2.6"/><path d="M6.2 9.8v4.4M17.8 9.8v4.4"/>',

		/* رسید — فیش واریزی */
		'receipt' => '<path d="M6.2 3.6h11.6v17.1l-2.3-1.6-2.3 1.6-2.3-1.6-2.4 1.6-2.3-1.6z"/>'
		           . '<path d="M9.1 8.5h5.8M9.1 12.2h5.8"/>',

		/* تصویر — عکس مدارک */
		'image' => '<rect x="3.4" y="4.8" width="17.2" height="14.4" rx="2"/>'
		         . '<circle cx="8.7" cy="10" r="1.6"/>'
		         . '<path d="M4.6 17.3l4.8-4.5 3.4 3.1 2.8-2.3 4 3.7"/>',

		/* پوشه — گروه و دسته */
		'folder' => '<path d="M3.5 7a1.8 1.8 0 0 1 1.8-1.8h3.5l2 2.6h7.9A1.8 1.8 0 0 1 20.5 9.6v8.2a1.8 1.8 0 0 1-1.8 1.8H5.3a1.8 1.8 0 0 1-1.8-1.8z"/>',

		/* دست — خودارزیابی */
		'hand' => '<path d="M9.1 11.4V5.7a1.4 1.4 0 0 1 2.8 0v5.2"/>'
		        . '<path d="M11.9 10.9V4.9a1.4 1.4 0 0 1 2.8 0v6"/>'
		        . '<path d="M14.7 11.1V7a1.4 1.4 0 0 1 2.8 0v7.2a6 6 0 0 1-6 6h-.5a5 5 0 0 1-4.3-2.5l-2.5-4.2a1.4 1.4 0 0 1 2.2-1.7l2.7 2.4"/>',

		/* کراوات — ارزیابی سرپرست */
		'tie' => '<path d="M9.4 3.6h5.2l1.2 2.6-1.2 1.7H9.4L8.2 6.2z"/>'
		       . '<path d="M10.4 7.9 8.7 14.4 12 20.4l3.3-6-1.7-6.5"/>',

		/* دمبل — نقاط قوت */
		'strong' => '<path d="M4 9.4v5.2M7 7.3v9.4M17 7.3v9.4M20 9.4v5.2"/>'
		          . '<path d="M7 12h10"/>',

		/* ذره‌بین — جستجو (نسخه ۳.۵۱.۰)
		   فقط یک کلید تازه اضافه شد؛ هیچ آیکون موجودی عوض نشده. */
		'search' => '<circle cx="10.8" cy="10.8" r="6.4"/>'
		          . '<path d="M15.5 15.5 20.4 20.4"/>',
	];

	$d = $paths[ $name ] ?? $paths['lock'];
	$s = absint( $size );

	return sprintf(
		'<svg class="pz-ico" width="%1$d" height="%1$d" viewBox="0 0 24 24" '
		. 'fill="none" stroke="currentColor" stroke-width="1.6" '
		. 'stroke-linecap="round" stroke-linejoin="round" '
		. 'aria-hidden="true" focusable="false">%2$s</svg>',
		$s, $d
	);
}

/**
 * سربرگ رسمی صفحه — فقط ارم شرکت
 *
 * خواستهٔ کارفرما (نسخه ۳.۲۲.۱):
 *   «فقط ارم شرکت باشه، نمیخواد نوشته رفاه‌یار یا چیز دیگه
 *    باشه، فقط ارم شرکت و در وسط باشه بزرگتر از این»
 *
 * چرا 'mark' و نه 'horizontal'؟
 *   horizontal = ارم + نوشتهٔ «رفاه‌یار»
 *   mark       = فقط ارم  ← این را می‌خواهیم
 *
 * ⚠️ عمداً از pz_logo() استفاده نمی‌کنیم، چون آن تابع اگر
 * کاربر «لوگوی سفارشی» وردپرس را تنظیم کرده باشد، آن را
 * برمی‌گرداند — که معمولاً افقی و دارای متن است. اینجا
 * همیشه باید ارم خالص باشد.
 */
function pz_brand_head( $size = 92 ) {

	$file = PZ_DIR . '/assets/img/logo-mark.png';
	if ( ! file_exists( $file ) ) {
		return;
	}

	printf(
		'<div class="pz-brand-head">'
		. '<img src="%1$s" alt="%2$s" width="%3$d" height="%3$d" '
		. 'decoding="async" fetchpriority="high">'
		. '</div>',
		esc_url( PZ_URI . '/assets/img/logo-mark.png' ),
		esc_attr( get_bloginfo( 'name' ) ),
		absint( $size )
	);
}


/* ═══════════════════════════════════════════════════════════
 *  ⬅️ دکمهٔ «بازگشت» — یکدست در کل سایت · نسخه ۳.۴۷.۰
 *
 *  متن کارفرما:
 *    «این فلش‌های برگشت رو درست کن، فکر کنم یه جای دیگه سایت
 *     درست کرده بودی. این معلوم نیست و قشنگ نیست، یه SVG قشنگ
 *     و رسمی بیار · دکمهٔ بازگشت به فهرست خودرو چرا کادرش نیست؟»
 *
 *  چه بود؟ سه شکل مختلف در سایت:
 *    ۱ کارتابل  : کادردار ولی با نویسهٔ متنی «←» (ریز و بی‌قواره)
 *    ۲ مدارک    : لینک لخت با نویسهٔ «→» و بدون کادر
 *    ۳ خودرو    : کادردار با SVG درست (.pzc-crumb) ← همان که
 *                 کارفرما می‌گوید «یه جای دیگه درست کرده بودی»
 *
 *  حالا همه از همین دو تابع می‌آیند.
 * ═══════════════════════════════════════════════════════════ */

/**
 * فلش SVG — نازک، رسمی، هم‌رنگ متن
 *
 * در سایت راست‌چین، «بازگشت» یعنی فلش رو به **راست**.
 *
 * @param string $dir back = راست · next = چپ
 */
function pz_arrow_svg( $dir = 'back' ) {

	$d = ( $dir === 'back' )
		? 'M14 5l7 7-7 7M21 12H3'     /* نوک به راست */
		: 'M10 5l-7 7 7 7M3 12h18';   /* نوک به چپ  */

	return '<svg class="pz-ar" viewBox="0 0 24 24" width="16" height="16" '
		. 'aria-hidden="true" focusable="false"><path d="' . $d . '"/></svg>';
}

/**
 * دکمهٔ کادردار «بازگشت»
 *
 * @param string $url   مقصد
 * @param string $text  متن دکمه
 * @param array  $args  class => کلاس اضافه · dir => back|next
 */
function pz_back_link( $url, $text, $args = [] ) {

	$cls = trim( 'pz-back ' . ( $args['class'] ?? '' ) );
	$dir = ( $args['dir'] ?? 'back' ) === 'next' ? 'next' : 'back';

	return sprintf(
		'<a class="%1$s" href="%2$s">%3$s<span>%4$s</span></a>',
		esc_attr( $cls ),
		esc_url( $url ),
		pz_arrow_svg( $dir ),   // phpcs:ignore WordPress.Security.EscapeOutput
		esc_html( $text )
	);
}

/**
 * 🔒 نشانهٔ امنیتی بدون «شناسهٔ HTML» — نسخه ۶.۵.۰
 *
 * چرا؟ wp_nonce_field() همیشه id هم می‌گذارد. وقتی در یک فهرست
 * ۲۵ ردیف هر کدام یک فرم حذف دارند، ۲۵ عنصر با id یکسان ساخته می‌شود؛
 * این در استاندارد HTML خطاست و ابزارهای بررسی سایت (W3C · WAVE)
 * آن را می‌گیرند. امنیت دقیقاً همان است، فقط id حذف شده.
 *
 * @param string $action نام کنش
 * @param string $name   نام فیلد
 */
function pz_nonce_field( $action, $name = '_wpnonce' ) {
	printf(
		'<input type="hidden" name="%1$s" value="%2$s">',
		esc_attr( $name ),
		esc_attr( wp_create_nonce( $action ) )
	);
}

/**
 * 🗜 نشانی فایل ظاهری — نسخهٔ فشرده اگر موجود و تازه باشد — ۶.۶.۰
 *
 * گزارش PageSpeed خواسته بود CSS و JS مینی‌فای شوند (~۸KB روی صفحهٔ اصلی).
 * فایل‌های .min با tools/minify.py ساخته می‌شوند.
 *
 * 🔴 شرط «تازه بودن»: اگر فایل اصلی بعد از .min ویرایش شده باشد،
 *    نسخهٔ اصلی بار می‌شود — وگرنه تغییرهای تازه دیده نمی‌شد.
 *
 * @param  string $rel مسیر نسبی مثل 'css/main.css'
 * @return array [ url, ver ]
 */
function pz_asset( $rel ) {

	$src = PZ_DIR . '/assets/' . $rel;
	$min = preg_replace( '/\.(css|js)$/', '.min.$1', $src );
	$mrel = preg_replace( '/\.(css|js)$/', '.min.$1', $rel );

	/* 🔴 ۶.۱۸.۷.۳۱ — چرا این نسخه از دستم در رفته بود
	 *
	 * قاعدهٔ قبلی: «اگر نسخهٔ فشرده تازه‌تر از اصل بود، فشرده را بده».
	 * نتیجه: `pz-select.min.js` (و بقیهٔ .min) از قبل در قالب بود و
	 * زمانِ فایلش «تازه‌تر یا مساوی» می‌ماند، پس هر اصلاحی در فایلِ اصل
	 * **هرگز به مرورگر نمی‌رسید**. کارفرما درست می‌گفت: «چرا انقدر خرابش
	 * می‌کنی».
	 *
	 * حالا قاعده برعکس است و امن: **همیشه فایلِ اصل** (اگر باشد) داده
	 * می‌شود؛ نسخهٔ فشرده فقط وقتی که اصل وجود نداشته باشد. فایل‌های
	 * فشرده هم با `pz-build-assets.php` از اصل ساخته می‌شوند، نه دستی.
	 * ضمناً نسخهٔ کش با PZ_VERSION می‌آید تا با هر به‌روزرسانی پوسته
	 * مرورگر مجبور به گرفتنِ فایلِ تازه شود. */
	if ( ! file_exists( $src ) && file_exists( $min ) ) {
		return [ PZ_URI . '/assets/' . $mrel, PZ_VERSION . '.' . filemtime( $min ) ];
	}

	return [
		PZ_URI . '/assets/' . $rel,
		PZ_VERSION . '.' . ( file_exists( $src ) ? filemtime( $src ) : '' ),
	];
}
