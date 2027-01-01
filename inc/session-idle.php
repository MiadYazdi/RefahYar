<?php
/**
 * ⏳ نگهبان نشستِ بی‌کار — نسخه ۳.۲۹.۰
 *
 * خواستهٔ کارفرما:
 *   «برای امنیت سایت خودرو و hr نشست زمان‌دار بزار، مثلا اگر
 *    ۵ دقیقه کار نکرد بره بیرون دوباره لاگین کنه»
 *
 * تصمیم‌های تأییدشدهٔ کارفرما:
 *   ۱ «کار کردن» = تایپ · کلیک · حرکت موس · اسکرول (نه فقط باز کردن صفحه)
 *     → کارمندی که دارد یادداشت ارزیابی می‌نویسد پرت نمی‌شود بیرون
 *   ۲ مدت جداگانه برای هر سامانه (پیش‌فرض: ارزیابی ۱۰ دقیقه · خودرو ۵ دقیقه)
 *   ۳ بدون هشدار — بی‌صدا خارج و پیام «نشست منقضی شد» در صفحهٔ ورود
 *   ۴ سقف مطلق نشست (ساعت) سر جایش می‌ماند
 *
 * معماری — دو لایه که همدیگر را پوشش می‌دهند:
 *
 *   لایهٔ سرور (حاکم)  : زمان آخرین فعالیت داخل کوکیِ امضاشده است.
 *                        هر درخواست به سامانه آن را تازه می‌کند.
 *                        اگر فاصله از حد بگذرد، کوکی دیگر معتبر نیست —
 *                        حتی اگر جاوااسکریپت خاموش باشد.
 *
 *   لایهٔ مرورگر (راحتی): یک تایمر سبک. تا وقتی کاربر تایپ یا کلیک
 *                        می‌کند، هر ۶۰ ثانیه یک «ضربان» می‌فرستد.
 *                        اگر دست از کار بکشد، دقیقاً سر وقت خودش
 *                        به صفحهٔ ورود می‌رود — نه اینکه منتظر
 *                        کلیک بعدی بماند.
 *
 * @package RefahYar
 * @since   3.29.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) این درخواست روی کدام سامانه است؟
 * ═══════════════════════════════════════════════════ */

/**
 * صفحهٔ سامانهٔ ارزیابی عملکرد — تشخیص چندلایه
 *
 * 🔴 نسخه ۳.۳۸.۰ — حفرهٔ واقعی که پیدا شد:
 *
 * قبلاً فقط is_page_template( 'page-hr.php' ) بررسی می‌شد.
 * ولی وردپرس دو راه دارد که این فایل را نشان دهد:
 *   ۱ برگه‌ای که الگویش صریحاً page-hr.php باشد  → تشخیص می‌داد
 *   ۲ برگه‌ای که نامکش «hr» باشد (قاعدهٔ نام‌گذاری) → تشخیص نمی‌داد!
 *
 * در حالت دوم، نگهبان نشست، هدرهای ضدکش و تایمر بی‌کاری
 * هیچ‌کدام اجرا نمی‌شدند و سامانهٔ ارزیابی عملاً بدون
 * خروج خودکار می‌ماند — درست همان چیزی که کارفرما گزارش داد.
 *
 * حالا سه نشانه بررسی می‌شود؛ هر کدام کافی است.
 */
function pz_idle_on_hr() {

	if ( ! function_exists( 'pz_hr_idle_ttl' ) ) return false;

	/* ۱ الگوی صریح */
	if ( is_page_template( 'page-hr.php' ) ) return true;

	if ( ! is_page() ) return false;

	/* ۲ شناسهٔ برگه‌ای که خودِ سامانه ثبت کرده */
	$id = (int) get_option( 'pz_hr_page_id', 0 );
	if ( $id && is_page( $id ) ) return true;

	/* ۳ نامک برگه — قاعدهٔ نام‌گذاری وردپرس */
	$slug = get_post_field( 'post_name', get_queried_object_id() );
	if ( in_array( (string) $slug, [ 'hr', 'hr-system', 'evaluation' ], true ) ) return true;

	/* ۴ 🔐 نسخه ۳.۴۸.۰ — لایهٔ چهارم: مقایسهٔ مسیر با نشانی رسمی سامانه
	 *
	 * چرا؟ اگر کارفرما روزی نامک برگه را عوض کند (مثلاً «karkonan»)
	 * و شناسهٔ برگه هم در تنظیمات ذخیره نشده باشد، سه لایهٔ بالا
	 * شکست می‌خوردند و آن‌وقت **قانون بی‌کاری اصلاً اجرا نمی‌شد**؛
	 * یعنی نشست هیچ‌وقت بسته نمی‌شد. این لایه آن سوراخ را می‌بندد. */
	if ( function_exists( 'pz_hr_page_url' ) ) {
		$want = trim( (string) wp_parse_url( pz_hr_page_url(), PHP_URL_PATH ), '/' );
		$here = trim( (string) wp_parse_url(
			(string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );

		if ( $want !== '' && $want === $here ) return true;
	}

	return false;
}

/** صفحهٔ سامانهٔ خدمات کارکنان (خودرو) */
function pz_idle_on_car() {
	return function_exists( 'pz_car_idle_ttl' ) && (bool) get_query_var( 'pz_car' );
}


/* ═══════════════════════════════════════════════════
 *  ۲) نگهبان صفحه — قبل از چاپ هر خروجی
 *
 *  اولویت ۱ روی template_redirect: پرسمان تمام شده
 *  (پس می‌دانیم کدام صفحه‌ایم) ولی هنوز چیزی چاپ نشده،
 *  پس هم setcookie کار می‌کند هم wp_safe_redirect.
 * ═══════════════════════════════════════════════════ */

add_action( 'template_redirect', 'pz_idle_guard', 1 );

function pz_idle_guard() {

	/* ═══ 🔴 نسخه ۳.۳۷.۰ — جلوگیری از «دکمهٔ برگشت» ═══
	 *
	 * متن کارفرما: «وقتی دکمه برگشت میزنه هنوز کار میکنه و
	 * برمیگرده به صفحه پنل یا خودرو … نشست‌ها حتی وقتی سیستم
	 * رو خاموش روشن کرد درست نشده».
	 *
	 * ریشه: صفحهٔ پنل هیچ هدر ضدکش نداشت. مرورگر نسخهٔ قبلی را
	 * از حافظهٔ خودش نشان می‌داد و اصلاً به سرور نمی‌آمد — پس
	 * نه نشست بررسی می‌شد، نه خروج اثر داشت. با خاموش/روشن هم
	 * حافظهٔ مرورگر پاک نمی‌شود، برای همین باز کار می‌کرد.
	 *
	 * no-store یعنی «اصلاً ذخیره نکن»؛ حتی دکمهٔ برگشت هم
	 * مجبور می‌شود دوباره از سرور بپرسد.
	 */
	if ( pz_idle_on_hr() || pz_idle_on_car() ) {
		nocache_headers();
		header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );
	}

	/* ── سامانه ارزیابی ── */
	if ( pz_idle_on_hr() ) {

		if ( pz_hr_idle_expired() ) {
			pz_hr_logout();
			pz_idle_wipe_client();                    /* ۳.۴۸.۰ */
			wp_safe_redirect( add_query_arg( 'expired', '1', pz_hr_page_url() ) );
			exit;
		}
		pz_hr_touch();
		return;
	}

	/* ── سامانه خدمات کارکنان ── */
	if ( pz_idle_on_car() ) {

		if ( pz_car_idle_expired() ) {
			pz_car_logout();
			pz_idle_wipe_client();                    /* ۳.۴۸.۰ */
			wp_safe_redirect( add_query_arg( 'expired', '1', pz_car_page_url() ) );
			exit;
		}
		pz_car_touch();
	}
}

/**
 * 🧹 پاک کردن حافظهٔ مرورگر هنگام پایان نشست — نسخه ۳.۴۸.۰
 *
 * بدون این، دکمهٔ «برگشت» می‌توانست تصویر ذخیره‌شدهٔ صفحهٔ قبلی را
 * نشان دهد. با این هدر، مرورگر نسخه‌های ذخیره‌شدهٔ این سایت را
 * دور می‌ریزد و مجبور می‌شود دوباره از سرور بپرسد.
 */
function pz_idle_wipe_client() {
	if ( headers_sent() ) return;
	header( 'Clear-Site-Data: "cache"', false );
	header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private' );
}


/* ═══════════════════════════════════════════════════
 *  ۳) درخواست‌های AJAX هم «فعالیت» هستند
 *
 *  ذخیرهٔ فرم، بارگذاری مدرک، دریافت کد — همه از
 *  admin-ajax.php می‌آیند و نباید نشست را منقضی بگذارند.
 * ═══════════════════════════════════════════════════ */

add_action( 'init', 'pz_idle_ajax_touch', 5 );

function pz_idle_ajax_touch() {

	if ( ! wp_doing_ajax() ) return;

	$action = isset( $_REQUEST['action'] ) ? sanitize_key( $_REQUEST['action'] ) : '';
	if ( $action === '' ) return;

	if ( strpos( $action, 'pz_hr_' ) === 0 && function_exists( 'pz_hr_touch' ) ) {
		pz_hr_touch();
	} elseif ( strpos( $action, 'pz_car_' ) === 0 && function_exists( 'pz_car_touch' ) ) {
		pz_car_touch();
	}
}


/* ═══════════════════════════════════════════════════
 *  ۴) ضربان — فقط تمدید نشست، هیچ کار دیگری
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_idle_ping',        'pz_idle_ping' );
add_action( 'wp_ajax_nopriv_pz_idle_ping', 'pz_idle_ping' );

function pz_idle_ping() {

	/* نشانهٔ امنیتی — جلوی تمدید نشست از سایت غریبه را می‌گیرد */
	if ( ! check_ajax_referer( 'pz_idle', 'n', false ) ) {
		wp_send_json_error( [ 'ok' => 0 ], 403 );
	}

	$sys = isset( $_POST['sys'] ) ? sanitize_key( $_POST['sys'] ) : '';
	$ok  = false;

	if ( $sys === 'hr' && function_exists( 'pz_hr_touch' ) ) {
		$ok = pz_hr_touch();
	} elseif ( $sys === 'car' && function_exists( 'pz_car_touch' ) ) {
		$ok = pz_car_touch();
	}

	/* ok=0 یعنی نشست دیگر معتبر نیست → مرورگر خودش می‌رود صفحهٔ ورود */
	wp_send_json_success( [ 'ok' => $ok ? 1 : 0 ] );
}


/* ═══════════════════════════════════════════════════
 *  ۵) تایمر مرورگر
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_footer', 'pz_idle_script', 99 );

function pz_idle_script() {

	$sys = '';
	if ( pz_idle_on_hr() ) {
		$sys  = 'hr';
		$idle = pz_hr_idle_ttl();
		$in   = function_exists( 'pz_hr_logged_in' ) && pz_hr_logged_in();
		$out  = add_query_arg( 'expired', '1', pz_hr_page_url() );
	} elseif ( pz_idle_on_car() ) {
		$sys  = 'car';
		$idle = pz_car_idle_ttl();
		$in   = function_exists( 'pz_car_is_logged_in' ) && pz_car_is_logged_in();
		$out  = add_query_arg( 'expired', '1', pz_car_page_url() );
	}

	if ( $sys === '' ) return;   /* روی صفحهٔ سامانه نیستیم */

	/* 🔴 نسخه ۳.۳۷.۰ — نگهبان دکمهٔ برگشت، مستقل از همه‌چیز
	 *
	 * حتی اگر کاربر وارد نشده باشد یا خروج خودکار خاموش باشد،
	 * باز هم نباید نسخهٔ کهنهٔ صفحه از حافظهٔ مرورگر برگردد. */
	?>
<script id="pz-bfcache">
window.addEventListener('pageshow', function (e) {
	var nav = window.performance && performance.getEntriesByType
		? performance.getEntriesByType('navigation')[0] : null;
	if (e.persisted || (nav && nav.type === 'back_forward')) location.reload();
});

/* 🧽 نسخه ۳.۴۸.۰ — پیام «نشست شما به اتمام رسید» فقط یک بار
 *
 * متن کارفرما: «وقتی طرف رفرش میکنه دیگه نمیخواد که این پیام باشه».
 *
 * پیام از روی نشانهٔ expired=1 در نوار نشانی چاپ می‌شود؛ تا وقتی
 * آن نشانه در نشانی بماند، هر F5 دوباره پیام را می‌آورد.
 * اینجا بلافاصله بعد از باز شدن صفحه، نشانه را از نوار نشانی
 * برمی‌داریم (بدون بارگذاری دوباره). پیامِ همین بار سرِ جایش
 * می‌ماند، ولی با رفرش دیگر نمی‌آید.
 */
(function () {
	if (!window.history || !history.replaceState) return;
	if (location.search.indexOf('expired=') === -1) return;

	var clean = location.href
		.replace(/([?&])expired=1(&|$)/, function (m, a, b) { return b ? a : ''; })
		.replace(/[?&]$/, '');

	try { history.replaceState(null, document.title, clean); } catch (e) {}
})();
</script>
	<?php

	/* تایمر بی‌کاری فقط وقتی وارد شده و قابلیت روشن است */
	if ( empty( $in ) || empty( $idle ) ) return;

	/* ضربان: یک‌چهارم زمان بی‌کاری، حداکثر ۶۰ ثانیه.
	   با ۵ دقیقه → هر ۶۰ ثانیه · با ۲ دقیقه → هر ۳۰ ثانیه */
	$ping = max( 15, min( 60, (int) floor( $idle / 4 ) ) );
	?>
<script id="pz-idle">
(function(){
	var IDLE  = <?php echo (int) $idle; ?> * 1000,
	    PING  = <?php echo (int) $ping; ?> * 1000,
	    URL   = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,
	    SYS   = <?php echo wp_json_encode( $sys ); ?>,
	    NONCE = <?php echo wp_json_encode( wp_create_nonce( 'pz_idle' ) ); ?>,
	    OUT   = <?php echo wp_json_encode( $out ); ?>;

	var last = Date.now(), sent = 0, gone = false;

	function bye(){
		if (gone) return;
		gone = true;
		location.href = OUT;
	}

	function ping(){
		sent = Date.now();
		try {
			var x = new XMLHttpRequest();
			x.open('POST', URL, true);
			x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
			x.onload = function(){
				/* سرور می‌گوید نشست دیگر معتبر نیست */
				if (x.status === 403) bye();
			};
			x.send('action=pz_idle_ping&sys=' + encodeURIComponent(SYS) +
			       '&n=' + encodeURIComponent(NONCE));
		} catch (e) {}
	}

	/* هر نشانهٔ زنده بودن کاربر */
	function mark(){
		last = Date.now();
		if (last - sent > PING) ping();
	}

	['mousemove','mousedown','keydown','touchstart','scroll','input','change','focus']
		.forEach(function(ev){
			document.addEventListener(ev, mark, {passive:true, capture:true});
		});

	/* هر ۵ ثانیه بررسی کن که آیا سکوت طولانی شده */
	setInterval(function(){
		if (Date.now() - last >= IDLE) bye();
	}, 5000);

	/* 🔴 نسخه ۳.۳۷.۰ — دکمهٔ برگشت مرورگر
	 *
	 * مرورگرها صفحه را در حافظه‌ای به نام bfcache نگه می‌دارند.
	 * با «برگشت»، همان صفحهٔ زنده برمی‌گردد — بدون هیچ درخواستی
	 * به سرور. پس کاربری که خارج شده بود، دوباره داخل پنل
	 * می‌دید. اینجا تشخیص می‌دهیم صفحه از حافظه آمده و
	 * مجبورش می‌کنیم از سرور تازه بگیرد.
	 */
	window.addEventListener('pageshow', function(e){
		if (e.persisted || (window.performance &&
			performance.getEntriesByType('navigation')[0] &&
			performance.getEntriesByType('navigation')[0].type === 'back_forward')) {
			location.reload();
		}
	});

	/* برگشتن به تب بعد از مدت طولانی */
	document.addEventListener('visibilitychange', function(){
		if (!document.hidden && Date.now() - last >= IDLE) bye();
	});
})();
</script>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  🩺 صفحهٔ تشخیص نشست — نسخه ۳.۳۸.۰
 *
 *  نشانی:  /hr/?pzsess=1   یا   /panel/?pzsess=1
 *
 *  چرا؟ تا کارفرما بدون دانش فنی، با یک نگاه ببیند
 *  خروج خودکار روی این صفحه فعال است یا نه و چقدر
 *  از نشستش مانده. برای آزمایش شب راه‌اندازی.
 * ═══════════════════════════════════════════════════ */

add_action( 'template_redirect', 'pz_idle_status_page', 3 );

function pz_idle_status_page() {

	if ( empty( $_GET['pzsess'] ) ) return; // phpcs:ignore WordPress.Security.NonceVerification

	$hr  = pz_idle_on_hr();
	$car = pz_idle_on_car();
	if ( ! $hr && ! $car ) return;

	/* فقط کسی که وارد شده — غریبه چیزی نبیند */
	$in = $hr
		? ( function_exists( 'pz_hr_logged_in' ) && pz_hr_logged_in() )
		: ( function_exists( 'pz_car_is_logged_in' ) && pz_car_is_logged_in() );

	if ( ! $in ) {
		wp_die( 'برای دیدن وضعیت نشست، اول وارد شوید.', 'وضعیت نشست', [ 'response' => 403 ] );
	}

	$sys   = $hr ? 'سامانه خدمات کارکنان رفاه‌یار' : 'سامانه خدمات کارکنان سازمان';
	$idle  = $hr ? pz_hr_idle_ttl() : pz_car_idle_ttl();
	$parts = $hr
		? pz_hr_token_parts( $_COOKIE[ PZ_HR_COOKIE ] ?? '' )
		: pz_car_token_parts( $_COOKIE[ PZ_CAR_COOKIE ] ?? '' );

	$now   = time();
	$last  = $parts ? (int) $parts[2] : 0;
	$exp   = $parts ? (int) $parts[1] : 0;
	$quiet = $last ? $now - $last : 0;
	$left  = $idle ? max( 0, $idle - $quiet ) : 0;

	$mm = function ( $sec ) {
		$m = floor( $sec / 60 ); $s = $sec % 60;
		return pz_fa_num( sprintf( '%d:%02d', $m, $s ) );
	};

	nocache_headers();
	header( 'Content-Type: text/html; charset=UTF-8' );
	?>
<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>وضعیت نشست</title><style>
body{margin:0;padding:26px 16px;background:#0e1a1f;color:#dbe7ea;font-family:Tahoma;font-size:15px;line-height:2}
.w{max-width:640px;margin:0 auto}
h1{font-size:21px;color:#41d18f;text-align:center;margin:0 0 4px}
.s{text-align:center;color:#8fa6ad;font-size:13px;margin-bottom:20px}
.big{font-size:40px;font-weight:700;text-align:center;color:#41d18f;letter-spacing:1px;direction:ltr}
.card{background:#132329;border:1px solid #1e3339;border-radius:14px;padding:18px 20px;margin:12px 0}
table{width:100%;border-collapse:collapse;font-size:14px}
td,th{border:1px solid #1e3339;padding:9px 11px;text-align:right}
th{background:#16292f;color:#8fe3bd;width:45%}
.ok{color:#41d18f}.no{color:#e0564f}.dim{color:#8fa6ad;font-size:13px}
a{color:#51d8c0}
</style></head><body><div class="w">
<h1>🩺 وضعیت نشست شما</h1>
<div class="s"><?php echo esc_html( $sys ); ?></div>

<div class="card">
	<div class="big" id="cd"><?php echo esc_html( $idle ? $mm( $left ) : '∞' ); ?></div>
	<div class="s" style="margin:0">
		<?php echo $idle ? 'تا خروج خودکار (اگر دست به چیزی نزنید)' : 'خروج خودکار خاموش است'; ?>
	</div>
</div>

<div class="card"><table>
	<tr><th>خروج خودکار</th><td class="<?php echo $idle ? 'ok' : 'no'; ?>"><?php
		echo $idle ? 'فعال — ' . esc_html( pz_fa_num( (int) ( $idle / 60 ) ) ) . ' دقیقه' : 'خاموش';
	?></td></tr>
	<tr><th>نگهبان روی این صفحه</th><td class="ok">فعال ✅</td></tr>
	<tr><th>آخرین فعالیت شما</th><td><?php echo esc_html( $mm( $quiet ) ); ?> پیش</td></tr>
	<tr><th>سقف کل نشست</th><td><?php
		echo $exp ? esc_html( $mm( max( 0, $exp - $now ) ) ) . ' دیگر' : '—'; ?></td></tr>
	<tr><th>ساختار کوکی</th><td class="<?php echo ( $parts && substr_count(
		(string) ( $hr ? ( $_COOKIE[ PZ_HR_COOKIE ] ?? '' ) : ( $_COOKIE[ PZ_CAR_COOKIE ] ?? '' ) ),
		'|' ) === 3 ) ? 'ok' : 'no'; ?>"><?php
		echo ( $parts && substr_count( (string) ( $hr ? ( $_COOKIE[ PZ_HR_COOKIE ] ?? '' )
			: ( $_COOKIE[ PZ_CAR_COOKIE ] ?? '' ) ), '|' ) === 3 )
			? 'نسخهٔ جدید ✅' : 'نسخهٔ قدیمی — با اولین فعالیت ارتقا می‌یابد'; ?></td></tr>
	<tr><th>ذخیره در حافظهٔ مرورگر</th><td class="ok">ممنوع (no-store) ✅</td></tr>
	<tr><th>نسخهٔ قالب روی سایت</th><td class="ok"><b><?php
		echo esc_html( defined( 'PZ_VERSION' ) ? PZ_VERSION : '—' ); ?></b></td></tr>
</table></div>

<div class="card dim">
	<b style="color:#e6aa3c">آزمایش:</b> این صفحه را باز بگذارید و <b>دست به هیچ‌چیز نزنید</b>.
	شمارنده باید پایین بیاید. وقتی به صفر رسید، صفحهٔ سامانه را باز کنید —
	باید صفحهٔ ورود با پیام «نشست شما به اتمام رسید» بیاید.
	<p><a href="<?php echo esc_url( $hr ? pz_hr_page_url() : pz_car_page_url() ); ?>">→ بازگشت به سامانه</a></p>
</div>
</div>
<script>
(function(){
	var left = <?php echo (int) $left; ?>;
	var el = document.getElementById('cd');
	if (!left) return;
	setInterval(function(){
		left--;
		if (left < 0) { el.textContent = '0:00'; return; }
		var m = Math.floor(left/60), s = left%60;
		el.textContent = m + ':' + (s<10?'0':'') + s;
	}, 1000);
})();
</script>
</body></html>
	<?php
	exit;
}


/* ═══════════════════════════════════════════════════
 *  ۶) پیام «نشست بسته شد» در صفحهٔ ورود
 * ═══════════════════════════════════════════════════ */

/**
 * آیا همین حالا به‌خاطر بی‌کاری بیرون افتاده؟
 */
function pz_idle_was_expired() {
	return ! empty( $_GET['expired'] ); // phpcs:ignore WordPress.Security.NonceVerification
}

/**
 * متن پیام «نشست تمام شد»
 *
 * 🔴 نسخه ۳.۲۹.۱ — متن به خواستهٔ کارفرما عوض شد.
 *
 * متن اصلی کارفرما:
 *   «پیام بعد از بیرون انداختن رو بنویس: نشست شما به اتمام
 *    رسید لطفا دوباره وارد شوید»
 *
 * پس اشارهٔ قبلی به «چند دقیقه بی‌کاری» برداشته شد و یک
 * جملهٔ کوتاه و یکسان در هر دو سامانه چاپ می‌شود.
 *
 * پارامتر $minutes عمداً حذف نشد تا فراخوانی‌های موجود در
 * page-hr.php و car-page.php نشکنند؛ فقط دیگر استفاده نمی‌شود.
 *
 * @param int $minutes  (بلااستفاده — فقط برای سازگاری)
 * @return string
 */
function pz_idle_expired_text( $minutes = 0 ) {
	unset( $minutes );   // دیگر در متن نمی‌آید — خواستهٔ کارفرما
	return 'نشست شما به اتمام رسید. لطفاً دوباره وارد شوید.';
}
