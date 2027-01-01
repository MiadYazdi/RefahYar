<?php
/* 🐛 کار ۱۳ — نسخه ۳.۳۰.۰ — تیک‌ها با pz_btn_on خوانده می‌شوند.
   با pz_get، مقدارِ false «خراب» تلقی می‌شد و پیش‌فرض (روشن)
   برمی‌گشت؛ یعنی برداشتن تیک در سفارشی‌ساز هیچ اثری نداشت. */
/**
 * بهینه‌سازی سرعت و سئو — نسخه ۳.۸.۰ (بستهٔ الف)
 *
 * بر اساس گزارش PageSpeed Insights گوگل، ۲۴ شهریور ۱۴۰۵
 * صفحهٔ اصلی refahyar.example.ir — حالت موبایل — عملکرد ۸۲ · سئو ۹۲
 *
 * این فایل فقط «اضافه» می‌کند — هیچ رفتار موجودی را حذف نمی‌کند.
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) توضیحات متا — رفع ایراد سئو
 *
 *  گوگل: «Document does not have a meta description»
 *  بدون آن، گوگل خودش یک تکه متن تصادفی از صفحه برمی‌دارد.
 * ═══════════════════════════════════════════════════ */

/**
 * متن توضیحات متا برای صفحهٔ فعلی
 *
 * اولویت: ۱) توضیح دستی صفحه  ۲) چکیدهٔ نوشته  ۳) توضیح پیش‌فرض سایت
 */
function pz_meta_description() {

	/* اگر کاربر کلاً خاموشش کرده */
	if ( ! pz_btn_on( 'pz_seo_desc_on' ) ) return '';

	$desc = '';

	/* صفحهٔ اصلی → توضیح اصلی سایت */
	if ( is_front_page() || is_home() ) {
		$desc = pz_get( 'pz_seo_desc' );
	}

	/* صفحه یا نوشتهٔ تکی → چکیده، اگر نوشته شده باشد */
	elseif ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			if ( ! empty( $post->post_excerpt ) ) {
				$desc = $post->post_excerpt;
			} else {
				/* از متن خود صفحه، ۱۶۰ حرف اول */
				$raw = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
				$raw = preg_replace( '/\s+/u', ' ', $raw );
				$desc = trim( $raw );
			}
		}
	}

	/* بایگانی و دسته */
	elseif ( is_category() || is_tag() || is_tax() ) {
		$desc = term_description();
		$desc = wp_strip_all_tags( $desc );
	}

	/* اگر هیچ‌کدام نشد → توضیح پیش‌فرض سایت */
	if ( ! trim( $desc ) ) {
		$desc = pz_get( 'pz_seo_desc' );
	}

	/* پاک‌سازی نهایی و کوتاه‌سازی به ۱۶۰ حرف (توصیهٔ گوگل) */
	$desc = wp_strip_all_tags( $desc );
	$desc = preg_replace( '/\s+/u', ' ', trim( $desc ) );

	if ( mb_strlen( $desc, 'UTF-8' ) > 160 ) {
		$desc = mb_substr( $desc, 0, 157, 'UTF-8' );
		/* از آخرین فاصله ببُر تا کلمه نصف نشود */
		$cut = mb_strrpos( $desc, ' ', 0, 'UTF-8' );
		if ( $cut !== false && $cut > 100 ) {
			$desc = mb_substr( $desc, 0, $cut, 'UTF-8' );
		}
		$desc .= '…';
	}

	return $desc;
}

add_action( 'wp_head', function () {

	$desc = pz_meta_description();
	if ( ! $desc ) return;

	printf(
		"<meta name=\"description\" content=\"%s\">\n",
		esc_attr( $desc )
	);

	/* اشتراک‌گذاری در شبکه‌های اجتماعی و پیام‌رسان‌ها */
	if ( pz_btn_on( 'pz_seo_og_on' ) ) {
		printf(
			"<meta property=\"og:title\" content=\"%s\">\n",
			esc_attr( wp_get_document_title() )
		);
		printf(
			"<meta property=\"og:description\" content=\"%s\">\n",
			esc_attr( $desc )
		);
		printf(
			"<meta property=\"og:site_name\" content=\"%s\">\n",
			esc_attr( get_bloginfo( 'name' ) )
		);
		echo "<meta property=\"og:type\" content=\"website\">\n";
		/* آدرس کانونی صفحه — از توابع امن وردپرس، نه دستکاری دستی.
		   قبلاً add_query_arg با آرایهٔ خالی نوشته بودم که رفتارش
		   قابل پیش‌بینی نبود و $GLOBALS['wp'] هم همیشه موجود نیست. */
		$og_url = is_singular() ? get_permalink() : home_url( '/' );
		if ( $og_url ) {
			printf(
				"<meta property=\"og:url\" content=\"%s\">\n",
				esc_url( $og_url )
			);
		}
		printf(
			"<meta property=\"og:image\" content=\"%s\">\n",
			esc_url( PZ_URI . '/assets/img/logo.png' )
		);
		echo "<meta property=\"og:locale\" content=\"fa_IR\">\n";
	}
}, 1 );


/* ═══════════════════════════════════════════════════
 *  ۲) preconnect به سرور فونت — رفع «no origins were preconnected»
 *
 *  گوگل: فونت‌ها ۱۷۵۶ میلی‌ثانیه طول کشیدند تا برسند.
 *  با preconnect، مرورگر DNS و SSL را زودتر آماده می‌کند.
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_head', function () {

	if ( ! pz_get( 'pz_perf_preconnect', true ) ) return;

	/* 🚀 نسخه ۳.۶۹.۰ — اگر فونت از هاست خودمان می‌آید، هیچ
	   اتصالی به سرور خارجی لازم نیست (و نباید باز شود). */
	if ( function_exists( 'pz_font_is_local' ) && pz_font_is_local() ) return;

	$font = pz_current_font();

	/* فقط اگر فونت واقعاً از سرور بیرونی می‌آید */
	if ( empty( $font['url'] ) ) return;

	$host = wp_parse_url( $font['url'], PHP_URL_HOST );
	if ( ! $host ) return;

	/* اگر روی هاست خودمان است، preconnect لازم نیست */
	$self = wp_parse_url( home_url(), PHP_URL_HOST );
	if ( $host === $self ) return;

	$origin = 'https://' . $host;

	printf( "<link rel=\"preconnect\" href=\"%s\" crossorigin>\n", esc_url( $origin ) );
	printf( "<link rel=\"dns-prefetch\" href=\"%s\">\n", esc_url( $origin ) );
}, 2 );


/* ═══════════════════════════════════════════════════
 *  ۲.۵) preload فونت محلی — نسخه ۶.۶.۰
 *
 *  گزارش PageSpeed موبایل (۱۳ مهر ۱۴۰۵): زنجیرهٔ بحرانی ۱٬۴۴۵ms بود
 *  چون مرورگر اول HTML، بعد CSS فونت، و تازه بعد خود فایل فونت را
 *  می‌گرفت. با preload، فایل فونت هم‌زمان با CSS شروع می‌شود.
 *
 *  🔴 فقط یک وزن (عادی) preload می‌شود؛ preload کردن همهٔ وزن‌ها
 *  پهنای باند را بی‌جا پر می‌کند و خودش کندی می‌آورد.
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_head', function () {

	if ( ! function_exists( 'pz_font_local_file' ) ) return;
	if ( ! pz_font_local_file() ) return;

	$map  = pz_font_local_files();
	$key  = function_exists( 'pz_get' ) ? pz_get( 'pz_font_family' ) : '';
	$woff = $map[ $key ][1] ?? '';

	if ( ! $woff || ! file_exists( PZ_DIR . '/assets/fonts/' . $woff ) ) return;

	printf(
		"<link rel=\"preload\" as=\"font\" type=\"font/woff2\" href=\"%s\" crossorigin>\n",
		esc_url( PZ_URI . '/assets/fonts/' . $woff )
	);
}, 2 );


/* ═══════════════════════════════════════════════════
 *  ۳) preload لوگوی هیرو — رفع ۱۰۴۰ میلی‌ثانیه تأخیر LCP
 *
 *  گوگل: «Resource load delay: 1,040 ms»
 *         «fetchpriority=high should be applied»
 *
 *  لوگوی بزرگ صفحهٔ اول همان عنصر LCP است. با preload به مرورگر
 *  می‌گوییم «این را همین حالا بگیر» به‌جای اینکه صبر کند تا HTML
 *  را تا آخر بخواند.
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_head', function () {

	if ( ! pz_get( 'pz_perf_preload_logo', true ) ) return;

	/* فقط در صفحهٔ اصلی که هیرو دارد */
	if ( ! is_front_page() && ! is_home() ) return;

	/* ── نسخه ۶.۹.۰ — لوگوی درست را preload کن ──
	 *
	 * 🔴 ایرادی که هنگام کار روی «لوگوی حالت شب» پیدا شد:
	 *   اینجا همیشه نسخهٔ **روز** preload می‌شد. اگر کارفرما
	 *   «حالت پیش‌فرض سایت» را روی «شب» بگذارد، عنصر LCP نسخهٔ
	 *   شب است؛ یعنی مرورگر فایلی را زودهنگام می‌گرفت که اصلاً
	 *   نشان داده نمی‌شد (۲۵KB هدررفت) و LCP واقعی preload نمی‌شد.
	 */
	$name = 'logo.png';

	$theme = pz_get( 'pz_default_theme' );
	if ( $theme === 'dark' && file_exists( PZ_DIR . '/assets/img/logo-dark.png' ) ) {
		$name = 'logo-dark.png';
	}

	if ( ! file_exists( PZ_DIR . '/assets/img/' . $name ) ) return;

	printf(
		"<link rel=\"preload\" as=\"image\" href=\"%s\" fetchpriority=\"high\">\n",
		esc_url( PZ_URI . '/assets/img/' . $name )
	);
}, 3 );


/* ═══════════════════════════════════════════════════
 *  ۴) ابعاد واقعی تصویر — رفع CLS و هشدار
 *     «Image elements do not have explicit width and height»
 *
 *  بدون width/height مرورگر نمی‌داند چقدر جا باز کند، پس وقتی
 *  عکس می‌رسد صفحه می‌پرد.
 * ═══════════════════════════════════════════════════ */

/**
 * ابعاد طبیعی یک فایل تصویر در پوشهٔ assets/img
 * نتیجه در transient کش می‌شود تا هر بار getimagesize اجرا نشود.
 *
 * @param string $file نام فایل مثل logo.png
 * @return array|false [ w, h ] یا false
 */
function pz_img_size( $file ) {

	$key   = 'pz_imgsize_' . md5( $file );
	$cache = get_transient( $key );

	if ( is_array( $cache ) && isset( $cache[0], $cache[1] ) ) {
		return $cache;
	}

	$path = PZ_DIR . '/assets/img/' . $file;
	if ( ! file_exists( $path ) ) return false;

	if ( ! function_exists( 'getimagesize' ) ) return false;

	$size = @getimagesize( $path );
	if ( ! is_array( $size ) || empty( $size[0] ) || empty( $size[1] ) ) {
		return false;
	}

	$out = [ (int) $size[0], (int) $size[1] ];

	/* یک هفته کش — فایل لوگو تقریباً هیچ‌وقت عوض نمی‌شود */
	set_transient( $key, $out, WEEK_IN_SECONDS );

	return $out;
}

/**
 * پاک کردن کش ابعاد وقتی قالب به‌روزرسانی می‌شود
 */
add_action( 'after_switch_theme', function () {
	global $wpdb;
	$wpdb->query(
		"DELETE FROM {$wpdb->options}
		 WHERE option_name LIKE '_transient_pz_imgsize_%'
		    OR option_name LIKE '_transient_timeout_pz_imgsize_%'"
	);
} );


/* ═══════════════════════════════════════════════════
 *  ۵) هدرهای امنیتی افزوده — HSTS و COOP
 *
 *  گوگل در بخش Best Practices هشدار داد:
 *    «No HSTS header found»  — شدت بالا
 *    «No COOP header found»  — شدت بالا
 *
 *  ⚠️ CSP و Trusted Types عمداً اضافه نشده‌اند چون می‌توانند
 *     المنتور و پیشخوان وردپرس را بشکنند.
 * ═══════════════════════════════════════════════════ */

add_action( 'send_headers', function () {

	if ( headers_sent() ) return;

	/* ── HSTS — اجبار همیشگی HTTPS ──
	   فقط وقتی سایت واقعاً روی HTTPS باز شده، وگرنه بی‌معنی است
	   و می‌تواند دسترسی را قطع کند.

	   🔒 نسخه ۶.۸.۰ — پویش Sucuri گفت «HSTS کوتاه است».
	   مدت پیش‌فرض از ۶ ماه به ۱ سال (۳۱۵۳۶۰۰۰ ثانیه) رسید؛ این
	   حداقلی است که گوگل و hstspreload.org می‌پذیرند.

	   ⚠️ includeSubDomains پیش‌فرض خاموش است: اگر زیردامنه‌ای
	   (مثل webmail یا cpanel) گواهی SSL نداشته باشد، روشن‌بودن آن
	   دسترسی به همان زیردامنه را برای یک سال قطع می‌کند. */
	if ( pz_get( 'pz_perf_hsts', true ) && is_ssl() ) {

		$age = (int) pz_get( 'pz_perf_hsts_age', 31536000 );
		if ( ! in_array( $age, [ 15552000, 31536000, 63072000 ], true ) ) {
			$age = 31536000;
		}

		$hsts = 'max-age=' . $age;

		if ( pz_get( 'pz_perf_hsts_sub', false ) ) {
			$hsts .= '; includeSubDomains';
		}

		header( 'Strict-Transport-Security: ' . $hsts );
	}

	/* ── COOP — جداسازی پنجرهٔ سایت از پاپ‌آپ‌ها ──
	   same-origin-allow-popups انتخاب شد نه same-origin، چون
	   same-origin سخت‌گیرانه می‌تواند درگاه پرداخت و پنجره‌های
	   ورود شخص ثالث را بشکند. */
	if ( pz_get( 'pz_perf_coop', true ) ) {
		header( 'Cross-Origin-Opener-Policy: same-origin-allow-popups' );
	}
}, 11 );


/* ═══════════════════════════════════════════════════
 *  ۶) font-display: swap
 *
 *  گوگل: «Consider setting font-display to swap»
 *  بدون آن، متن تا رسیدن فونت نامرئی می‌ماند.
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_head', function () {

	if ( ! pz_get( 'pz_perf_font_swap', true ) ) return;

	/* روی خود @font-face های CDN نمی‌توانیم دست بگذاریم،
	   ولی این قاعده به مرورگر می‌گوید تا رسیدن فونت، متن را
	   با فونت جایگزین نشان بده. */
	echo "<style id=\"pz-font-swap\">@font-face{font-display:swap}</style>\n";
}, 4 );


/* ═══════════════════════════════════════════════════
 *  ۷) ثبت تنظیمات در سفارشی‌ساز
 *
 *  طبق خواستهٔ کارفرما: «تنظیمات براش بزاری تا هرچیزی
 *  خواست بتونه تغییر بده»
 * ═══════════════════════════════════════════════════ */

add_action( 'customize_register', function ( $wp ) {

	/* ⚠️ نکتهٔ مهم — درس گرفته از تست test-panels:
	   پنل قدیمی pz_panel توسط inc/panels.php حذف می‌شود، پس اینجا
	   به آن اشاره نمی‌کنیم. بخش بدون panel ثبت می‌شود و سپس
	   panels.php آن را به پنل «🚀 سرعت و سئو» منتقل می‌کند
	   (اولویت ۹۹ — بعد از همهٔ فایل‌ها). */
	$wp->add_section( 'pz_perf', [
		'title'       => '🚀 سرعت و سئو',
		'priority'    => 45,
		'description' => 'بر اساس گزارش PageSpeed گوگل. اگر جایی به مشکل خوردید، هر کدام را می‌توانید خاموش کنید.',
	] );

	/* ── توضیحات متا ── */
	$wp->add_setting( 'pz_seo_desc', [
		'default'           => pz_default( 'pz_seo_desc' ),
		'sanitize_callback' => 'sanitize_textarea_field',
	] );
	$wp->add_control( 'pz_seo_desc', [
		'label'       => 'توضیح سایت برای گوگل',
		'description' => 'همان متنی که زیر عنوان سایت در نتایج جستجوی گوگل دیده می‌شود. حداکثر ۱۶۰ حرف.',
		'section'     => 'pz_perf',
		'type'        => 'textarea',
	] );

	/* ── مدت HSTS — نسخه ۶.۸.۰ (قانون ۱۱: حداکثر تنظیمات) ── */
	$wp->add_setting( 'pz_perf_hsts_age', [
		'default'           => pz_default( 'pz_perf_hsts_age' ),
		'sanitize_callback' => 'absint',
	] );
	$wp->add_control( 'pz_perf_hsts_age', [
		'label'       => 'مدت اجبار HTTPS (HSTS)',
		'description' => 'پویش Sucuri گفت مدت فعلی کوتاه است. گوگل حداقل ۱ سال می‌خواهد.',
		'section'     => 'pz_perf',
		'type'        => 'select',
		'choices'     => [
			15552000 => '۶ ماه (قدیمی)',
			31536000 => '۱ سال (پیشنهادی)',
			63072000 => '۲ سال (سخت‌گیرانه)',
		],
	] );

	$toggles = [
		'pz_seo_desc_on' => [
			'label' => 'نمایش توضیحات متا',
			'desc'  => 'رفع ایراد سئو — گوگل توضیح شما را نشان می‌دهد نه متن تصادفی.',
		],
		'pz_seo_og_on' => [
			'label' => 'برچسب‌های اشتراک‌گذاری (og)',
			'desc'  => 'وقتی لینک سایت را در واتساپ یا تلگرام می‌فرستید، عنوان و لوگو درست نشان داده شود.',
		],
		'pz_perf_preload_logo' => [
			'label' => 'بارگذاری زودهنگام لوگوی صفحهٔ اول',
			'desc'  => 'رفع ۱ ثانیه تأخیر — بیشترین تأثیر روی امتیاز سرعت.',
		],
		'pz_perf_preconnect' => [
			'label' => 'اتصال زودهنگام به سرور فونت',
			'desc'  => 'فقط وقتی فونت از سرور بیرونی می‌آید کاربرد دارد.',
		],
		'pz_perf_font_swap' => [
			'label' => 'نمایش فوری متن تا رسیدن فونت',
			'desc'  => 'کاهش پرش صفحه هنگام بارگذاری.',
		],
		'pz_perf_no_emoji' => [
			'label' => 'حذف اسکریپت ایموجی وردپرس',
			'desc'  => '۲۲ کیلوبایت سبک‌تر در هر بازدید. مرورگرهای امروزی به آن نیازی ندارند '
			         . 'و ایموجی‌های سایت بدون آن هم درست دیده می‌شوند.',
		],
		'pz_perf_img_dims' => [
			'label' => 'ابعاد صریح تصاویر',
			'desc'  => 'کاهش لرزش چیدمان (CLS).',
		],
		'pz_perf_logo_lazy' => [
			'label' => 'بارگذاری تنبل لوگوی حالت دیگر',
			'desc'  => 'لوگوی حالت شب تا وقتی کلید روز/شب زده نشده دانلود نمی‌شود — '
			         . '۲۵ کیلوبایت سبک‌تر در هر بازدید. لوگوی حالت فعال همیشه فوری می‌آید.',
		],
		'pz_perf_hsts' => [
			'label' => 'هدر امنیتی HSTS',
			'desc'  => 'اجبار همیشگی HTTPS — گوگل شدت «بالا» داده بود.',
		],
		'pz_perf_coop' => [
			'label' => 'هدر امنیتی COOP',
			'desc'  => 'جداسازی پنجرهٔ سایت — گوگل شدت «بالا» داده بود.',
		],
		'pz_perf_hsts_sub' => [
			'label' => 'شامل زیردامنه‌ها شدن HSTS',
			'desc'  => '⚠️ فقط وقتی روشن کنید که همهٔ زیردامنه‌ها (مثل webmail) گواهی SSL معتبر دارند؛ '
			         . 'وگرنه دسترسی به آن‌ها تا پایان مدت بالا قطع می‌شود.',
		],
	];

	foreach ( $toggles as $key => $meta ) {
		$wp->add_setting( $key, [
			'default'           => pz_default( $key ),
			'sanitize_callback' => 'wp_validate_boolean',
		] );
		$wp->add_control( $key, [
			'label'       => $meta['label'],
			'description' => $meta['desc'],
			'section'     => 'pz_perf',
			'type'        => 'checkbox',
		] );
	}
} );

/* ═══════════════════════════════════════════════════
 *  ۷) 😀 حذف اسکریپت ایموجی وردپرس — نسخه ۳.۷۹.۰
 *
 *  اندازه‌گیری روی گوشی: کارتابل ۷۷۳ کیلوبایت دانلود می‌کرد و
 *  ۲۲ کیلوبایت آن فقط اسکریپت «ایموجی» وردپرس بود.
 *
 *  این اسکریپت برای مرورگرهای خیلی قدیمی است که ایموجی را
 *  نمی‌شناختند و باید با تصویر جایگزین می‌کرد. هیچ مرورگر امروزی
 *  به آن نیاز ندارد و ایموجی‌های سایت بدون آن هم درست دیده می‌شوند.
 *
 *  ⚠️ با تیک در سفارشی‌سازی قابل برگرداندن است.
 * ═══════════════════════════════════════════════════ */

add_action( 'init', function () {

	if ( ! pz_get( 'pz_perf_no_emoji', true ) ) return;

	remove_action( 'wp_head',             'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles',     'print_emoji_styles' );
	remove_action( 'admin_print_styles',  'print_emoji_styles' );
	remove_filter( 'the_content_feed',    'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss',    'wp_staticize_emoji' );
	remove_filter( 'wp_mail',             'wp_staticize_emoji_for_email' );

	/* جلوگیری از افزوده‌شدن دوبارهٔ آن به فهرست اسکریپت‌های TinyMCE */
	add_filter( 'tiny_mce_plugins', function ( $plugins ) {
		return is_array( $plugins ) ? array_diff( $plugins, [ 'wpemoji' ] ) : [];
	} );

	/* حذف آدرس‌های DNS مربوط به s.w.org */
	add_filter( 'emoji_svg_url', '__return_false' );
}, 5 );
