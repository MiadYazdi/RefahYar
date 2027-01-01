<?php
/**
 * 🎛 بخش مدیریت در سایت — نسخه ۳.۲۰.۰
 *
 * خواستهٔ کارفرما:
 *   «هم برای مدیر هم خانم ابروتن یه بخش بزار ارزیابی ·
 *    بعد همه کارکنان و زیر دسته ها و گزارش های مدیریتی
 *    ببر اونجا · و بالاش یه بخش اضافه کن بنویس دوره ها ·
 *    ابروتن باز کنه یا یزدی بعد خودش ببنده یا دوره رو
 *    عوض کنه · حتما نیازی به قسمت فناوری نباشه»
 *
 * یعنی: کارهایی که تا امروز فقط در پیشخوان وردپرس بود،
 * حالا در خود سایت هم انجام می‌شود — بدون نیاز به واحد IT.
 *
 * 🔴 هیچ جدول جدیدی ساخته نمی‌شود.
 *    همهٔ توابع از قبل وجود داشتند:
 *      pz_hr_create_period · pz_hr_open_period
 *      pz_hr_close_period  · pz_hr_delete_period
 *    اینجا فقط رابط کاربری سایت ساخته می‌شود.
 *
 * @package RefahYar
 * @since   3.20.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) چه کسی بخش مدیریت را می‌بیند؟
 * ═══════════════════════════════════════════════════ */

/**
 * دسترسی به بخش مدیریت سایت
 *
 * ⚠️ درس مهم (نسخه ۳.۲۰.۰):
 * ابتدا تابع تازه‌ای به نام pz_hr_can_manage نوشتم — ولی
 * تست تکرار نام، گرفتش: این تابع از نسخه ۲.۹.۰ در
 * hr-auth.php خط ۳۷۷ وجود داشت و اگر دوباره تعریف می‌شد،
 * کل سایت خطای fatal می‌داد.
 *
 * تابع موجود حتی بهتر است، چون تنظیم «ceo_can_manage» را
 * هم رعایت می‌کند — یعنی اگر کارفرما بخواهد اختیار
 * مدیرعامل را محدود کند، از سفارشی‌ساز می‌تواند.
 *
 * پس اینجا چیزی تعریف نمی‌کنیم و از همان استفاده می‌کنیم:
 *
 *   pz_hr_site_can_manage()  →  hr-auth.php:377
 *     ceo → بستگی به تنظیم ceo_can_manage
 *     hr  → همیشه بله
 *     بقیه → خیر
 *
 * این تابع کمکی فقط یک نگهبان اضافه دارد: مطمئن می‌شود
 * تابع اصلی واقعاً لود شده باشد.
 */
function pz_hr_site_can_manage() {
	/* 🔴 توجه: اینجا باید pz_hr_can_manage صدا زده شود، نه
	   خودِ این تابع. یک بار اشتباهی خودش را صدا زد و
	   بازگشت بی‌نهایت ساخت که کل سایت را قفل می‌کرد. */
	if ( ! function_exists( 'pz_hr_can_manage' ) ) return false;
	if ( ! function_exists( 'pz_hr_current' ) || ! pz_hr_current() ) return false;
	return (bool) pz_hr_can_manage();
}


/**
 * آیا این کاربر بخش «خرید خودرو» را ببیند؟ — نسخه ۳.۲۰.۱
 *
 * خواستهٔ کارفرما: «برای خانم ابروتن نمیخوام بخش خرید
 * خودرو بیاد»
 *
 * چرا نام یا کد ملی را در کد ننوشتم؟
 * چون اگر فردا شخص عوض شود یا سیاست تغییر کند، باید کد
 * دست بخورد. با تنظیم، شما خودتان از پیشخوان تصمیم
 * می‌گیرید — بدون نیاز به من یا واحد فناوری.
 *
 * مسیر تنظیم:
 *   پیشخوان ← ارزیابی عملکرد ← ⚙️ تنظیمات ← 🔑 دسترسی‌ها
 *     🚗 مدیرعامل کارت خرید خودرو را ببیند      (پیش‌فرض: روشن)
 *     🚗 منابع انسانی کارت خرید خودرو را ببیند  (پیش‌فرض: 🔴 خاموش)
 *
 * ⚠️ این تابع فقط «دیدن کارت» را کنترل می‌کند. نمای خودرو
 * (pz_hr_view_car) هم جداگانه همین را بررسی می‌کند تا کسی
 * با تایپ مستقیم نشانی وارد نشود.
 */
function pz_hr_can_see_car() {

	if ( ! function_exists( 'pz_hr_opt' ) || ! function_exists( 'pz_hr_current' ) ) return false;

	/* 🔴 باگ ۶۶ — نسخه ۳.۷۱.۰ — اعتراف و اصلاح
	 *
	 * کارفرما: «خانم فلاح بازم کارت خرید خودرو رو نمی‌بینه با اینکه
	 * کد ملیش رو وارد کردم».
	 *
	 * ایراد از کد خودم در ۳.۶۴.۰ بود: فهرست «فقط مشاهده‌گر» را طوری
	 * نوشتم که فقط **محدود می‌کرد** (ویرایش و حذف را می‌بست)، ولی
	 * هیچ‌وقت **اجازه نمی‌داد**. چون خط اول همین تابع می‌گفت
	 * «اگر مدیرِ سامانه نیستی، نه» — و خانم فلاح نقشش «کارمند» است.
	 * پس هر چقدر هم کد ملی‌اش را می‌نوشتید، به این خط نمی‌رسید.
	 *
	 * حالا بودن در آن فهرست، **خودش** مجوز دیدن است — بدون نیاز به
	 * تغییر نقش کارمند به منابع انسانی (که دسترسی‌های خطرناک دیگری
	 * هم به همراه می‌آورد).
	 */
	$me = pz_hr_current();
	if ( ! $me ) return false;

	if ( function_exists( 'pz_hr_car_readonly' ) && pz_hr_car_readonly() ) return true;

	if ( ! pz_hr_site_can_manage() ) return false;

	$role = $me['role'] ?? '';

	if ( $role === 'ceo' ) return (bool) pz_hr_opt( 'car_see_ceo' );
	if ( $role === 'hr' )  return (bool) pz_hr_opt( 'car_see_hr' );

	return false;
}


/**
 * 👁 آیا این کاربر فقط «مشاهده‌گر» سامانهٔ خودرو است؟ — نسخه ۳.۶۴.۰
 *
 * خواستهٔ کارفرما: «برای خانم فلاح فقط بتونه ببینه … ولی ویرایش و
 * فشرده و حذف و خروجی اکسل نداشته باشه».
 *
 * کد ملی این افراد در: ارزیابی ← تنظیمات ← 🔑 دسترسی‌ها ←
 * «فقط مشاهده‌گر سامانهٔ خودرو» نوشته می‌شود.
 *
 * @return bool
 */
function pz_hr_car_readonly() {

	if ( ! function_exists( 'pz_hr_opt' ) || ! function_exists( 'pz_hr_current' ) ) return false;

	$raw = (string) pz_hr_opt( 'car_viewers' );
	if ( trim( $raw ) === '' ) return false;

	/* ارقام فارسی/عربی هم پذیرفته شوند (کارفرما ممکن است فارسی تایپ کند) */
	$fa = [ '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
	        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9' ];

	$me  = pz_hr_current();
	$nid = preg_replace( '/\D/', '', strtr( (string) ( $me['nid'] ?? '' ), $fa ) );
	if ( $nid === '' ) return false;

	foreach ( preg_split( '/[\r\n,؛;]+/', $raw ) as $line ) {
		$one = preg_replace( '/\D/', '', strtr( (string) $line, $fa ) );
		if ( $one !== '' && $one === $nid ) return true;
	}

	return false;
}

/**
 * 🔑 اجازهٔ یک کار در سامانهٔ خودروِ کارتابل
 *
 * @param string $what view | docs | compare | excel | zip | edit | delete | rotate
 * @return bool
 */
function pz_hr_car_can( $what ) {

	if ( ! function_exists( 'pz_hr_can_see_car' ) || ! pz_hr_can_see_car() ) return false;

	/* کارهایی که فقط دیدن‌اند */
	if ( in_array( $what, [ 'view', 'docs', 'compare' ], true ) ) return true;

	/* 📤 ۳.۷۸.۰ — بارگذاری مدرک به‌جای کارمند: قاعدهٔ جداگانه دارد
	   (مدیرعامل با تنظیم، یا کد ملی‌های نام‌برده در تنظیمات) */
	if ( $what === 'upload' ) {
		return function_exists( 'pz_hr_car_upload_allowed' ) && pz_hr_car_upload_allowed();
	}

	/* بقیه برای مشاهده‌گر بسته است */
	return ! pz_hr_car_readonly();
}


/* ═══════════════════════════════════════════════════
 *  ۲) پردازش کارهای دوره — روی template_redirect
 *
 *  🔴 امنیت — چهار لایه:
 *    ۱ باید وارد شده باشد (pz_hr_current)
 *    ۲ باید نقش hr یا ceo داشته باشد
 *    ۳ nonce مخصوص همان کار
 *    ۴ برای کارهای خطرناک، تأیید دوم در مرورگر
 * ═══════════════════════════════════════════════════ */

add_action( 'template_redirect', function () {

	if ( empty( $_POST['pz_hr_pd_action'] ) ) return;

	$action = sanitize_key( wp_unslash( $_POST['pz_hr_pd_action'] ) );
	$nonce  = $_POST['pz_hr_pd_nonce'] ?? '';

	if ( ! wp_verify_nonce( $nonce, 'pz_hr_pd_' . $action ) ) {
		$GLOBALS['pz_hr_pd_msg'] = [ 'bad', 'نشست شما منقضی شده. صفحه را تازه کنید.' ];
		return;
	}

	/* 🔒 لایهٔ دسترسی — بعد از nonce، چون nonce ارزان‌تر است */
	if ( ! pz_hr_site_can_manage() ) {
		$GLOBALS['pz_hr_pd_msg'] = [ 'bad', 'شما اجازهٔ این کار را ندارید.' ];
		return;
	}

	$pid = isset( $_POST['pz_hr_pd_id'] ) ? (int) $_POST['pz_hr_pd_id'] : 0;
	$res = [ false, 'کار ناشناخته.' ];

	switch ( $action ) {

		case 'create':
			$y = (int) ( $_POST['pz_hr_pd_year'] ?? 0 );
			$h = (int) ( $_POST['pz_hr_pd_half'] ?? 1 );
			$res = pz_hr_create_period( $y, $h );
			break;

		case 'open':
			$res = pz_hr_open_period( $pid );
			break;

		case 'close':
			$res = pz_hr_close_period( $pid );
			break;

		case 'delete':
			/* تابع خودش جلوی حذف دورهٔ دارای ارزیابی را می‌گیرد */
			$res = pz_hr_delete_period( $pid );
			break;
	}

	$GLOBALS['pz_hr_pd_msg'] = [ $res[0] ? 'ok' : 'bad', $res[1] ];

	/* ردپا — چه کسی چه کرد */
	$me = pz_hr_current();
	if ( function_exists( 'pz_hr_log' ) && $res[0] ) {
		pz_hr_log(
			'site_period_' . $action,
			'periods',
			$pid,
			sprintf( '%s — از سایت توسط %s',
				$res[1],
				trim( ( $me['first_name'] ?? '' ) . ' ' . ( $me['last_name'] ?? '' ) )
			)
		);
	}
}, 6 );


/* ═══════════════════════════════════════════════════
 *  ۳) نوار دورهٔ فعال — بالای صفحهٔ اول
 * ═══════════════════════════════════════════════════ */

function pz_hr_period_bar() {

	if ( ! pz_hr_site_can_manage() ) return;

	$active = function_exists( 'pz_hr_active_period' ) ? pz_hr_active_period() : null;
	$url    = pz_hr_page_url();
	?>
	<div class="pz-hr-pdbar reveal">

		<div class="pz-hr-pdbar-main">
			<span class="lbl">دورهٔ فعال</span>
			<?php if ( $active ) : ?>
				<b class="val"><?php echo esc_html( $active['title'] ); ?></b>
				<span class="pz-hr-pill open">باز</span>
			<?php else : ?>
				<b class="val none">هیچ دوره‌ای باز نیست</b>
				<span class="pz-hr-pill closed">بسته</span>
			<?php endif; ?>
		</div>

		<div class="pz-hr-pdbar-act">
			<?php if ( $active ) : ?>
				<form method="post" class="pz-hr-inline"
				      onsubmit="return confirm('دورهٔ «<?php
				      	echo esc_js( $active['title'] ); ?>» بسته شود؟\n\nپس از بستن، هیچ‌کس نمی‌تواند ارزیابی ثبت کند.');">
					<?php wp_nonce_field( 'pz_hr_pd_close', 'pz_hr_pd_nonce' ); ?>
					<input type="hidden" name="pz_hr_pd_action" value="close">
					<input type="hidden" name="pz_hr_pd_id" value="<?php
						echo (int) $active['id']; ?>">
					<button type="submit" class="pz-hr-minibtn danger">بستن دوره</button>
				</form>
			<?php endif; ?>

			<a class="pz-hr-minibtn" href="<?php
				echo esc_url( add_query_arg( 'view', 'periods', $url ) ); ?>">مدیریت دوره‌ها</a>
		</div>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۴) دو کارت مدیریتی — ارزیابی و خودرو
 * ═══════════════════════════════════════════════════ */

function pz_hr_manage_cards( $section = 'all' ) {

	/* دسته‌بندی داشبورد؛ فراخوانی‌های قدیمی بدون آرگومان مثل قبل همهٔ کارت‌ها را می‌گیرند. */
	$section = in_array( $section, [ 'all', 'services', 'management' ], true ) ? $section : 'all';

	/* 👁 نسخه ۳.۷۱.۰ — «فقط مشاهده‌گر» هم باید وارد شود، ولی
	   فقط کارت خودرو را می‌بیند؛ کارت مدیریت ارزیابی برایش چاپ نمی‌شود. */
	$manage  = pz_hr_site_can_manage();
	$see_car = pz_hr_can_see_car();

	/* 🧪 ۶.۱۲.۰ — در حالت آزمایشی، کارت «ارزیابی عملکرد» برای افراد
	   غیرمجاز چاپ نمی‌شود؛ کارت خودرو سر جایش می‌ماند. */
	if ( function_exists( 'pz_hr_can_eval' ) && ! pz_hr_can_eval() ) {
		$manage = false;
	}

	$see_svc = $see_car || ( function_exists( 'pz_hr_can_see_svc' ) && pz_hr_can_see_svc() );
	if ( ! $manage && ! $see_car && ! $see_svc ) return;

	$url = pz_hr_page_url();

	/* شمارش سریع ثبت‌نام‌های خودرو — اگر سامانه نصب باشد
	   🔴 نسخه ۳.۲۰.۱ — فقط وقتی کارت دیده می‌شود.
	   بی‌دلیل دو پرس‌وجو به دیتابیس نزنیم. */
	/* 🐛 اصلاح ۳.۹۴.۰ — عدد کارت با عدد داخل فهرست یکی شد
	 *
	 * گزارش کارفرما: «اینجا برای خودرو همش یک نفر در حال تکمیل
	 * می‌آره … ولی داخلش همش می‌زنه صفر».
	 *
	 * 🔴 ریشه: این کارت مستقیم روی جدول ثبت‌نام COUNT می‌زد،
	 * ولی فهرست داخلی از «افراد مجاز» شروع می‌کند و ثبت‌نام را
	 * به آن‌ها می‌چسباند. پس ثبت‌نامی که کد ملی‌اش دیگر در فهرست
	 * افراد مجاز نیست (یا غیرفعال شده) در کارت شمرده می‌شد ولی
	 * در فهرست دیده نمی‌شد → ۱ در برابر ۰.
	 *
	 * درمان: هر دو از یک منبع بخوانند — pz_car_people_counts().
	 * و اگر ثبت‌نام بی‌صاحبی مانده باشد، جدا هشدار داده می‌شود
	 * تا پنهان نماند.
	 */
	$car_all   = 0;
	$car_done  = 0;
	$car_draft = 0;
	$car_orph  = 0;

	if ( $section !== 'management' && $see_car
	     && function_exists( 'pz_car_table_exists' ) && pz_car_table_exists( 'reg' ) ) {

		global $wpdb;

		if ( function_exists( 'pz_car_people_counts' ) ) {
			$c          = pz_car_people_counts();
			$car_done   = (int) ( $c['done']  ?? 0 );
			$car_draft  = (int) ( $c['draft'] ?? 0 );
			$car_all    = $car_done + $car_draft;
		}

		/* ثبت‌نام‌هایی که دیگر در فهرست افراد مجازِ فعال نیستند */
		$tb = pz_car_table( 'reg' );
		if ( pz_car_table_exists( 'person' ) ) {
			$tp       = pz_car_table( 'person' );
			$car_orph = (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM {$tb} r
				 WHERE NOT EXISTS (
				   SELECT 1 FROM {$tp} p WHERE p.nid = r.nid AND p.active = 1 )"
			);
		}
	}
	?>

	<?php /* ───── کارت ۱ — ارزیابی عملکرد ─────
	        👁 ۳.۷۱.۰ — فقط برای مدیرِ سامانه؛ مشاهده‌گرِ خودرو آن را نمی‌بیند */ ?>
	<?php if ( ( $section === 'all' || $section === 'management' ) && $manage ) : ?>
	<a class="pz-hr-repbanner reveal" href="<?php
		echo esc_url( add_query_arg( 'view', 'reports', $url ) ); ?>">
		<span class="ic"><?php echo pz_icon( 'list', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<span class="tx">
			<b>ارزیابی عملکرد</b>
			<em>همهٔ کارکنان · واحدها · گزارش‌های مدیریتی · تحلیل</em>
		</span>
		<span class="go">مشاهده</span>
	</a>
	<?php endif; ?>

	<?php /* 🚗 ۵.۸.۰ — کارت «خرید خودرو» از کارتابل به «سامانه خدمات کارکنان»
	        منتقل شد (خواستهٔ کارفرما). تابعش: pz_hr_car_card() پایین همین فایل. */ ?>
	<?php /* ───── کارت ۳ — نظرسنجی هتل کربلا · نسخه ۳.۲۱.۰ ─────
	        تابع خودش دسترسی را بررسی می‌کند. */ ?>
	<?php if ( ( $section === 'all' || $section === 'management' ) && function_exists( 'pz_hr_survey_card' ) ) : ?>
		<?php pz_hr_survey_card(); ?>
	<?php endif; ?>

	<?php /* 🏨 ۵.۸.۰ — کارت «نظرسنجی اماکن» هم به «سامانه خدمات کارکنان» منتقل شد. */ ?>

	<?php /* ───── کارت ۵ — سامانه خدمات کارکنان · نسخه ۵.۶.۰ ─────
	        🧰 برای هر کسی که دسترسی کارت خودرو دارد (تصمیم کارفرما). */ ?>
	<?php if ( ( $section === 'all' || $section === 'services' ) && function_exists( 'pz_hr_svc_card' ) ) : ?>
		<?php pz_hr_svc_card(); ?>
	<?php endif; ?>

	<?php /* ───── کارت ۶ — وضعیت سامانه · نسخه ۴.۵.۰ ─────
	        🩺 لایهٔ سوم مانیتورینگ. تابع خودش نقش ceo را بررسی می‌کند. */ ?>
	<?php if ( ( $section === 'all' || $section === 'management' ) && function_exists( 'pz_hr_health_card' ) ) : ?>
		<?php pz_hr_health_card(); ?>
	<?php endif; ?>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۵) صفحهٔ مدیریت دوره‌ها
 * ═══════════════════════════════════════════════════ */

function pz_hr_view_periods() {

	if ( ! pz_hr_site_can_manage() ) {
		?>
		<div class="pz-hr-card reveal">
			<div class="pz-hr-icon"><?php echo pz_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<h2>دسترسی ندارید</h2>
			<p class="pz-hr-sub">این بخش فقط برای واحد منابع انسانی و مدیرعامل است.</p>
		</div>
		<?php
		return;
	}

	$periods = function_exists( 'pz_hr_periods' ) ? pz_hr_periods() : [];
	$msg     = $GLOBALS['pz_hr_pd_msg'] ?? null;

	/* پیشنهاد سال و نیم‌سال بعدی — فقط پیشنهاد، تصمیم با مدیر */
	$sug_y = 1405;
	$sug_h = 1;
	if ( $periods ) {
		$last  = $periods[0];
		$sug_y = (int) $last['year_fa'];
		$sug_h = ( (int) $last['half'] === 1 ) ? 2 : 1;
		if ( $sug_h === 1 ) $sug_y++;
	}
	?>

	<?php echo pz_back_link( pz_hr_page_url(), 'بازگشت به کارتابل' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<?php if ( $msg ) : ?>
		<div class="pz-hr-flash <?php echo esc_attr( $msg[0] ); ?>">
			<?php echo esc_html( $msg[1] ); ?>
		</div>
	<?php endif; ?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'calendar', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> مدیریت دوره‌های ارزیابی</h2>
		<p class="pz-hr-sub">دوره را باز یا بسته کنید. وقتی دوره‌ای بسته باشد،
			هیچ‌کس نمی‌تواند ارزیابی ثبت کند.</p>

		<?php /* ───── ساخت دورهٔ جدید ───── */ ?>
		<div class="pz-hr-newpd">
			<b><?php echo pz_icon( 'plus', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> ساخت دورهٔ جدید</b>

			<form method="post" class="pz-hr-pdform"
			      onsubmit="return confirm('دورهٔ جدید ساخته و باز شود؟\n\nدورهٔ باز فعلی خودکار بسته می‌شود.');">
				<?php wp_nonce_field( 'pz_hr_pd_create', 'pz_hr_pd_nonce' ); ?>
				<input type="hidden" name="pz_hr_pd_action" value="create">

				<label>سال شمسی
					<input type="number" name="pz_hr_pd_year" min="1400" max="1450"
					       value="<?php echo (int) $sug_y; ?>" required>
				</label>

				<label>نیم‌سال
					<select name="pz_hr_pd_half">
						<option value="1" <?php selected( $sug_h, 1 ); ?>>اول — فروردین تا شهریور</option>
						<option value="2" <?php selected( $sug_h, 2 ); ?>>دوم — مهر تا اسفند</option>
					</select>
				</label>

				<button type="submit" class="pz-hr-btn sm">ساخت و باز کردن</button>
			</form>

			<p class="pz-hr-dim"><?php echo pz_icon( 'warn', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> فقط یک دوره می‌تواند همزمان باز باشد.
				با باز کردن دورهٔ جدید، دورهٔ باز فعلی خودکار بسته می‌شود.</p>
		</div>

		<?php /* ───── فهرست دوره‌ها ───── */ ?>
		<?php if ( ! $periods ) : ?>
			<div class="pz-hr-empty">
				<p>هنوز هیچ دوره‌ای ساخته نشده است.</p>
			</div>
		<?php else : ?>

			<div class="pz-hr-pdtable">
			<table>
				<thead><tr>
					<th>دوره</th>
					<th>وضعیت</th>
					<th>ارزیابی‌ها</th>
					<th>کارها</th>
				</tr></thead>
				<tbody>
				<?php foreach ( $periods as $p ) :
					$pid    = (int) $p['id'];
					$is_open = ( $p['status'] === 'open' );

					/* آمار دوره — برای تصمیم دربارهٔ حذف */
					$st    = function_exists( 'pz_hr_period_stats' )
						? pz_hr_period_stats( $pid ) : [];
					$n_ev  = (int) ( $st['evals'] ?? 0 );
					?>
					<tr>
						<td><b><?php echo esc_html( $p['title'] ); ?></b></td>

						<td>
							<span class="pz-hr-pill <?php echo $is_open ? 'open' : 'closed'; ?>">
								<?php echo $is_open ? 'باز' : 'بسته'; ?>
							</span>
						</td>

						<td><?php echo esc_html( (string) $n_ev ); ?></td>

						<td class="pz-hr-pdacts">
							<?php if ( $is_open ) : ?>
								<form method="post" class="pz-hr-inline"
								      onsubmit="return confirm('این دوره بسته شود؟\n\nپس از بستن، هیچ‌کس نمی‌تواند ارزیابی ثبت کند.');">
									<?php wp_nonce_field( 'pz_hr_pd_close', 'pz_hr_pd_nonce' ); ?>
									<input type="hidden" name="pz_hr_pd_action" value="close">
									<input type="hidden" name="pz_hr_pd_id" value="<?php echo (int) $pid; ?>">
									<button type="submit" class="pz-hr-minibtn danger">بستن</button>
								</form>
							<?php else : ?>
								<form method="post" class="pz-hr-inline"
								      onsubmit="return confirm('این دوره باز شود؟\n\nدورهٔ باز فعلی خودکار بسته می‌شود.');">
									<?php wp_nonce_field( 'pz_hr_pd_open', 'pz_hr_pd_nonce' ); ?>
									<input type="hidden" name="pz_hr_pd_action" value="open">
									<input type="hidden" name="pz_hr_pd_id" value="<?php echo (int) $pid; ?>">
									<button type="submit" class="pz-hr-minibtn">باز کردن</button>
								</form>
							<?php endif; ?>

							<?php /* 🔴 دکمهٔ حذف فقط وقتی دوره خالی است.
							        تابع pz_hr_delete_period هم خودش بررسی
							        می‌کند، ولی بهتر است دکمه‌ای که کار
							        نمی‌کند اصلاً نشان داده نشود. */ ?>
							<?php if ( $n_ev === 0 && ! $is_open ) : ?>
								<form method="post" class="pz-hr-inline"
								      onsubmit="return confirm('این دوره برای همیشه حذف شود؟\n\nاین کار برگشت ندارد.');">
									<?php wp_nonce_field( 'pz_hr_pd_delete', 'pz_hr_pd_nonce' ); ?>
									<input type="hidden" name="pz_hr_pd_action" value="delete">
									<input type="hidden" name="pz_hr_pd_id" value="<?php echo (int) $pid; ?>">
									<button type="submit" class="pz-hr-minibtn danger">حذف</button>
								</form>
							<?php elseif ( $n_ev > 0 ) : ?>
								<span class="pz-hr-dim sm">دارای ارزیابی — حذف نمی‌شود</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>

		<?php endif; ?>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۶) 👥 همهٔ کارکنان — نسخه ۳.۲۰.۱
 *
 *  🔄 این بخش از صفحهٔ اول (page-hr.php) به اینجا آمد.
 *
 *  خواستهٔ کارفرما: «این دو بخش هم ببر تو بخش ارزیابی
 *  اینجا نباشه صفحه اول شلوغ نشه»
 *
 *  حالا زبانهٔ پنجم داشبورد مدیریتی است:
 *    /hr/?view=reports&t=all
 *
 *  🔴 کد عیناً همان قبلی است — فقط جایش عوض شد.
 *  هیچ منطقی دست نخورد تا رفتار دقیقاً یکسان بماند.
 * ═══════════════════════════════════════════════════ */

function pz_hr_view_all_staff() {

	$me = function_exists( 'pz_hr_current' ) ? pz_hr_current() : null;
	if ( ! $me ) return;

	/* همان شرط قبلی — نقش و تنظیم hr_show_all */
	if ( ! in_array( $me['role'], [ 'hr', 'ceo' ], true ) ) return;

	/* 📋 نسخه ۳.۸۲.۰ — نمای تازه با جدول · جستجو · مرتب‌سازی ·
	   فیلتر واحد و سرپرست · آمار · نوار پیشرفت · صفحه‌بندی · اکسل.
	   خواستهٔ کارفرما: «قابلیت‌های فهرست خودرو را برای ارزیابی هم بیاور».
	   اگر به هر دلیلی فایل تازه نبود، کد قدیمی پایین اجرا می‌شود. */
	if ( function_exists( 'pz_hr_sl_render' ) ) {
		pz_hr_sl_render();
		return;
	}

	?>
	<?php /* ═══════════════════════════════════════
	        👥 همهٔ کارکنان — فقط ناظر و مدیرعامل
	        نسخه ۳.۰.۰ — خواستهٔ کارفرما
	        ═══════════════════════════════════════ */ ?>
	<?php
	$show_all = in_array( $me['role'], [ 'hr', 'ceo' ], true )
	         && pz_hr_opt( 'hr_show_all' );

	if ( $show_all ) :
		$q_s  = isset( $_GET['s'] )    ? sanitize_text_field( wp_unslash( $_GET['s'] ) )    : '';
		$q_u  = isset( $_GET['unit'] ) ? sanitize_text_field( wp_unslash( $_GET['unit'] ) ) : '';
		$q_st = isset( $_GET['st'] )   ? sanitize_text_field( wp_unslash( $_GET['st'] ) )   : '';

		$all   = pz_hr_all_visible_staff( [
			'search' => $q_s, 'unit' => $q_u, 'status' => $q_st,
		] );
		$units = pz_hr_visible_units();
		?>
		<div class="pz-hr-card reveal">
			<h2><?php echo pz_icon( 'users', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> همهٔ کارکنان</h2>
			<p class="pz-hr-sub">
				<?php echo esc_html( pz_sv_fa_num( count( $all ) ) ); ?> نفر
				<?php if ( $me['role'] === 'hr' ) : ?>
					<span style="font-size:12.5px;opacity:.75">
						· مدیرعامل در این فهرست نیست</span>
				<?php endif; ?>
			</p>

			<form method="get" class="pz-hr-filter">
				<?php /* 🐛 باگ ۴۵ — نسخه ۳.۲۰.۲
				        فرم GET همهٔ پارامترهای نشانی را بازنویسی می‌کند.
				        بدون این دو فیلد مخفی، بعد از جستجو کاربر به
				        کارتابل پرت می‌شد و فهرست گم می‌شد. */ ?>
				<input type="hidden" name="view" value="reports">
				<input type="hidden" name="t"    value="all">

				<input type="search" name="s" value="<?php echo esc_attr( $q_s ); ?>"
					placeholder="جستجوی نام، کد ملی یا پست…">

				<select name="unit">
					<option value="">— همهٔ واحدها —</option>
					<?php foreach ( $units as $u ) : ?>
						<option value="<?php echo esc_attr( $u ); ?>"
							<?php selected( $q_u, $u ); ?>>
							<?php echo esc_html( $u ); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<select name="st">
					<option value="">— هر وضعیتی —</option>
					<option value="pending" <?php selected( $q_st, 'pending' ); ?>>
						ناتمام</option>
					<option value="done" <?php selected( $q_st, 'done' ); ?>>
						کامل</option>
				</select>

				<button type="submit" class="pz-hr-btn ghost">جستجو</button>
				<?php if ( $q_s || $q_u || $q_st ) : ?>
					<?php /* 🐛 باگ ۴۵ — باید به همین زبانه برگردد،
					        نه به کارتابل */ ?>
					<a class="pz-hr-btn ghost" href="<?php echo esc_url( add_query_arg(
						[ 'view' => 'reports', 't' => 'all' ], pz_hr_page_url() ) ); ?>">پاک کردن</a>
				<?php endif; ?>
			</form>

			<?php if ( ! $all ) : ?>
				<p class="pz-hr-sub">کسی با این فیلتر پیدا نشد.</p>
			<?php else : ?>
				<div class="pz-hr-stafflist">
					<?php foreach ( $all as $p ) : ?>
						<div class="pz-hr-srow">
							<div class="pz-hr-sinfo">
								<div class="pz-hr-sname">
									<?php echo esc_html( $p['name'] ); ?>
									<?php if ( $p['role'] === 'manager' ) : ?>
										<span class="pz-hr-srole"><?php echo pz_icon( 'tie', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
									<?php elseif ( $p['role'] === 'hr' ) : ?>
										<span class="pz-hr-srole"><?php echo pz_icon( 'shield', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
									<?php endif; ?>
								</div>
								<div class="pz-hr-smeta">
									<?php echo esc_html( $p['post'] ); ?>
									<?php if ( $p['unit'] ) : ?>
										· <?php echo esc_html( $p['unit'] ); ?>
									<?php endif; ?>
								</div>
							</div>

							<div class="pz-hr-sbadges">
								<?php if ( $p['has_self'] ) : ?>
									<span class="pz-hr-badge" style="--c:<?php
										echo esc_attr( $p['self_st'] === 'none'
											? '#8a9aa4' : pz_hr_status_color( $p['self_st'] ) );
									?>"><?php echo pz_icon( 'hand', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php
										echo esc_html( $p['self_st'] === 'none'
											? 'نداده' : pz_hr_status_label( $p['self_st'] ) );
									?></span>
								<?php endif; ?>

								<?php if ( $p['has_mgr'] ) : ?>
									<span class="pz-hr-badge" style="--c:<?php
										echo esc_attr( $p['mgr_st'] === 'none'
											? '#8a9aa4' : pz_hr_status_color( $p['mgr_st'] ) );
									?>"><?php echo pz_icon( 'tie', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php
										echo esc_html( $p['mgr_st'] === 'none'
											? 'نداده' : pz_hr_status_label( $p['mgr_st'] ) );
									?></span>
								<?php endif; ?>
							</div>

							<div class="pz-hr-sact">
								<?php if ( $p['can_rate'] ) : ?>
									<a class="pz-hr-go" href="<?php
										echo esc_url( add_query_arg( [
											'rate' => $p['nid'],
											'kind' => 'manager',
										], pz_hr_page_url() ) );
									?>">نمره</a>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  🚗 کارت «خرید خودرو» — نسخه ۵.۸.۰
 *
 *  خواستهٔ کارفرما: «کارت‌های خودرو و نظرسنجی از کارتابل برداشته شوند و
 *  عیناً همان کارت داخل «سامانه خدمات کارکنان» بیاید».
 *  پس بدنه از کارتابل درآمد و شد یک تابع — بدون تغییر در ظاهر.
 * ═══════════════════════════════════════════════════ */
function pz_hr_car_card() {

	if ( ! pz_hr_can_see_car() ) return;

	global $wpdb;
	$url = pz_hr_page_url();

	$car_all = $car_done = $car_draft = $car_orph = 0;

	if ( function_exists( 'pz_car_table_exists' ) && pz_car_table_exists( 'reg' ) ) {

		if ( function_exists( 'pz_car_people_counts' ) ) {
			$c         = pz_car_people_counts();
			$car_done  = (int) ( $c['done']  ?? 0 );
			$car_draft = (int) ( $c['draft'] ?? 0 );
			$car_all   = $car_done + $car_draft;
		}

		$tb = pz_car_table( 'reg' );
		if ( pz_car_table_exists( 'person' ) ) {
			$tp       = pz_car_table( 'person' );
			$car_orph = (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM {$tb} r
				 WHERE NOT EXISTS (
				   SELECT 1 FROM {$tp} p WHERE p.nid = r.nid AND p.active = 1 )"
			);
		}
	}
	?>
	<?php /* ───── کارت ۲ — خرید خودرو ─────
	        🔴 نسخه ۳.۲۰.۱ — فقط برای کسی که تنظیمش روشن است.
	        خواستهٔ کارفرما: «برای خانم ابروتن نمیخوام بخش
	        خرید خودرو بیاد» → car_see_hr پیش‌فرض خاموش */ ?>

		<a class="pz-hr-repbanner car reveal" href="<?php
			echo esc_url( add_query_arg( 'view', 'car', $url ) ); ?>">
			<span class="ic"><?php echo pz_icon( 'car', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="tx">
				<b>خرید خودرو</b>
				<em><?php
					if ( $car_all ) {
						printf(
							'%s ثبت‌نام · %s نهایی · %s در حال تکمیل',
							esc_html( (string) $car_all ),
							esc_html( (string) $car_done ),
							esc_html( (string) $car_draft )
						);
						/* 🔴 ثبت‌نام بی‌صاحب: در فهرست دیده نمی‌شود، پس
						   اینجا صریح گفته می‌شود تا گم نشود. */
						if ( $car_orph ) {
							printf(
								' · ⚠️ %s ثبت‌نام بدون فرد مجازِ فعال',
								esc_html( (string) $car_orph )
							);
						}
					} else {
						echo 'هنوز کسی ثبت‌نام نکرده است';
					}
				?></em>
			</span>
			<span class="go">مشاهده</span>
		</a>
	<?php
}
