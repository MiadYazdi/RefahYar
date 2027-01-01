<?php
/**
 * Template Name: سامانه خدمات کارکنان رفاه‌یار
 *
 * صفحهٔ کارکنان — ورود · کارتابل · خودارزیابی · نتیجه
 *
 * ستاره‌ها عیناً مثل نظرسنجی هتل کربلا (خواستهٔ کارفرما)
 *
 * @package RefahYar
 * @since   2.3.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* 🔐 نسخه ۳.۴۸.۰ — نگهبان دوم، مستقل از تشخیص صفحه
 *
 * متن کارفرما: «hr نشستش رو درستش کن، هنوز درست نشده، کامل درست کن،
 * این مهمه، امنیتش مهمه».
 *
 * نگهبان اصلی روی قلاب template_redirect است و اول باید «تشخیص دهد»
 * که ما روی صفحهٔ سامانه هستیم. اگر روزی آن تشخیص شکست بخورد (نامک
 * عوض شود، افزونه‌ای قلاب را جابه‌جا کند، صفحه از راه دیگری رندر
 * شود) قانون بی‌کاری اجرا نمی‌شد.
 *
 * اینجا — داخل خودِ قالب صفحه — دیگر هیچ تشخیصی لازم نیست: اگر این
 * پرونده اجرا شود یعنی قطعاً روی صفحهٔ سامانهٔ ارزیابی هستیم.
 * پس همین‌جا هم بی‌کاری را می‌سنجیم. دو قفل روی یک در.
 */
if ( function_exists( 'pz_hr_idle_expired' ) && pz_hr_idle_expired() ) {

	pz_hr_logout();

	if ( ! headers_sent() ) {
		if ( function_exists( 'pz_idle_wipe_client' ) ) pz_idle_wipe_client();
		wp_safe_redirect( add_query_arg( 'expired', '1', pz_hr_page_url() ) );
		exit;
	}
	/* اگر هدرها رفته بودند، دست‌کم محتوای محرمانه چاپ نمی‌شود */
	$_COOKIE[ PZ_HR_COOKIE ] = '';
}

/* 🚫 صفحهٔ سامانه هرگز نباید در حافظهٔ مرورگر بماند */
if ( ! headers_sent() ) {
	nocache_headers();
	header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private' );
}

get_header();

$me     = pz_hr_current();
$err    = pz_hr_error();
$notice = pz_hr_notice();
$period = pz_hr_active_period();

/* کدام نما نشان داده شود؟ */
$view = 'login';

if ( $me ) {
	$view = 'dash';

	/* 🧪 ۶.۱۲.۰ — حالت آزمایشی ارزیابی عملکرد.
	   🔴 درس ۱۲۰: فقط پنهان‌کردن کارت کافی نیست؛ آدرس مستقیم
	   (?rate=… · ?result=… · ?view=reports · ?view=periods) هم باید بسته شود. */
	$pz_eval_ok = ! function_exists( 'pz_hr_can_eval' ) || pz_hr_can_eval();

	if ( (int) $me['must_change'] === 1 && pz_hr_opt( 'force_change' ) ) {
		$view = 'chpass';
	} elseif ( isset( $_GET['rate'] ) && $pz_eval_ok ) {
		$view = 'rate';
	} elseif ( isset( $_GET['result'] ) && $pz_eval_ok ) {
		$view = 'result';
	} elseif ( isset( $_GET['view'] ) ) {

		$v = sanitize_key( wp_unslash( $_GET['view'] ) );

		/* 📊 داشبورد مدیریتی — نسخه ۳.۵.۰
		   فقط منابع انسانی و مدیرعامل · بررسی نهایی داخل خود تابع */
		if ( $v === 'reports' && $pz_eval_ok ) {
			$view = 'reports';
		}

		/* ═══ نسخه ۳.۲۰.۰ — دو نمای مدیریتی تازه ═══
		   هر دو تابع خودشان دسترسی را دوباره بررسی می‌کنند،
		   پس رسیدن به اینجا به معنی اجازه داشتن نیست. */
		elseif ( $v === 'periods' && $pz_eval_ok && function_exists( 'pz_hr_view_periods' ) ) {
			$view = 'periods';
		}
		elseif ( $v === 'car' && function_exists( 'pz_hr_view_car' ) ) {
			$view = 'car';
		}
		/* ⭐ نظرسنجی هتل کربلا — نسخه ۳.۲۱.۰ */
		elseif ( $v === 'fac' && function_exists( 'pz_hr_view_fac' ) ) {
			/* 🏨 ۴.۰.۰ — نظرسنجی اماکن (فقط مدیرعامل) */
			$view = 'fac';
		}
		elseif ( $v === 'oly' && function_exists( 'pz_hr_view_oly' ) ) {
			/* 🏆 ۶.۱۶.۰ — نظرسنجی برگزاری دومین المپیاد بانوان (فقط مدیرعامل) */
			$view = 'oly';
		}
		elseif ( $v === 'futsal' && function_exists( 'pz_hr_view_futsal' ) ) {
			/* ⚽ گزارش نظرسنجی سومین دوره المپیاد فوتسال آقایان (فقط مدیرعامل) */
			$view = 'futsal';
		}
		elseif ( $v === 'insconf' && function_exists( 'pz_hr_insconf_view' ) ) {
			/* 🛡️ ۶.۱۹.۱۶ — گزارش اختصاصی همایش بیمه؛ مجوز داخل تابع کنترل می‌شود. */
			$view = 'insconf';
		}
		/* 📰 مدیریت خبرها — دسترسی انحصاری بر اساس کد ملی در خود نما و handler */
		elseif ( $v === 'news' && function_exists( 'pz_hr_news_view' ) ) {
			$view = 'news';
		}
		elseif ( $v === 'survey' && function_exists( 'pz_hr_view_survey' ) ) {
			$view = 'survey';
		}
		/* 🩺 ۴.۵.۰ — وضعیت سامانه (فقط مدیرعامل) */
		elseif ( $v === 'status' && function_exists( 'pz_hr_view_health' ) ) {
			$view = 'status';
		}
		/* 🧰 ۵.۶.۰ — سامانه خدمات کارکنان */
		elseif ( $v === 'svc' && function_exists( 'pz_hr_view_svc' ) ) {
			$view = 'svc';
		}
	}
}
?>

<?php
/* 📐 نسخه ۳.۵۶.۰ — خواستهٔ کارفرما:
   «تو این صفحه که اطلاعات کاربر نمایش میده، عرض کادر را تا جایی که
    کادر کامل نمایش می‌دهد کامل باز کن»

   جدول خرید خودرو ۱۰ ستون دارد و در قاب ۹۰۰ پیکسلی خفه می‌شد.
   فقط همین نما پهن می‌شود؛ بقیهٔ صفحه‌های کارتابل دست‌نخورده‌اند. */
/* 📋 نسخه ۳.۸۲.۰ — زبانهٔ «همهٔ کارکنان» هم جدول چندستونی دارد،
   پس دقیقاً مثل فهرست خودرو پهن می‌شود. بقیهٔ زبانه‌های
   گزارش‌ها (خلاصه · واحدها · افراد · تحلیل) دست‌نخورده‌اند. */
// phpcs:ignore WordPress.Security.NonceVerification
$pz_tab  = isset( $_GET['t'] ) ? sanitize_key( wp_unslash( $_GET['t'] ) ) : '';
$pz_wide = ( $view === 'car' || $view === 'fac' || $view === 'oly' || $view === 'futsal' || $view === 'insconf' || $view === 'svc' || ( $view === 'reports' && $pz_tab === 'all' ) )
	? ' pz-hr-wide' : '';
?>
<main class="page">
	<?php /* 📏 ۶.۱۳.۰ — در صفحهٔ ورود، پیام‌ها هم‌عرض کارت ورود می‌شوند */ ?>
	<div class="container pz-hr-wrap<?php echo esc_attr( $pz_wide );
		echo $view === 'login' ? ' is-login' : ''; ?>">

		<?php /* ══════════ هدر سامانه ══════════ */ ?>
		<div class="pz-hr-top reveal">
			<div>
				<h1><?php echo esc_html( pz_hr_opt( 'title' ) ); ?></h1>
				<?php /* 📅 ۶.۱۵.۰ — خط دوره به وضعیت سامانه گره خورد:
				        دوره بسته شود یا سامانه فعال نباشد → اصلاً چاپ نمی‌شود.
				        (خواستهٔ کارفرما: «وقتی فعال میشه این بیاد، فعال نیست نیاد») */ ?>
				<?php $pz_show_period = function_exists( 'pz_hr_period_visible' )
					? pz_hr_period_visible( $period )
					: (bool) $period; ?>
				<?php if ( $view === 'svc' && $pz_tab === 'loan' && function_exists( 'pz_loan_current_info' ) ) :
					/* عنوان وام داخل کادر مدیریت نمایش داده می‌شود. */ ?>
				<?php elseif ( $pz_show_period ) : ?>
					<p class="pz-hr-period">
						دورهٔ فعال: <b><?php echo esc_html( $period['title'] ); ?></b>
					</p>
				<?php endif; ?>
			</div>

			<?php if ( $me ) : ?>
				<div class="pz-hr-user">
					<div class="pz-hr-avatar"><?php
						echo esc_html( mb_substr( $me['first_name'], 0, 1 ) );
					?></div>
					<div class="pz-hr-uinfo">
						<b><?php echo esc_html( pz_hr_name( $me ) ); ?></b>
						<span><?php echo esc_html( pz_hr_role_label( $me['role'] ) ); ?></span>
					</div>
					<?php /* 🚪 نسخه ۳.۶۷.۰ — پیوند امن به‌جای فرم POST
					        دلیل: در گوشی، مرورگر گاهی فرم قبلی (ورود) را
					        دوباره می‌فرستاد و کاربر خارج نمی‌شد (?ok=1). */ ?>
					<a class="pz-hr-logout" rel="nofollow"
					   href="<?php echo esc_url( pz_hr_logout_url() ); ?>">خروج</a>
				</div>
			<?php endif; ?>
		</div>

		<?php /* ⏱ ۶.۱۳.۰ — خواستهٔ کارفرما: «تایم‌دار باشه، بعد از ۵ ثانیه بره».
		        data-life = ثانیه؛ اسکریپت پایین همین فایل محوش می‌کند. */ ?>
		<?php if ( $err && $view !== 'login' ) : ?>
			<div class="pz-hr-alert err anim pz-hr-flash" data-life="5" role="alert"><?php
				echo pz_icon( 'warn', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
			?> <?php echo esc_html( $err ); ?></div>
		<?php endif; ?>

		<?php /* 🚪 ۳.۶۷.۰ — تأیید دیدنیِ خروج */ ?>
		<?php // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! empty( $_GET['bye'] ) && ! $me && $view !== 'login' ) : ?>
			<div class="pz-hr-alert ok anim pz-hr-flash" data-life="5" role="status"><?php
				echo pz_icon( 'check', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				با موفقیت از سامانه خارج شدید.</div>
		<?php endif; ?>

		<?php if ( $notice && $view !== 'login' ) : ?>
			<div class="pz-hr-alert ok anim pz-hr-flash" data-life="5" role="status"><?php
				echo pz_icon( 'check', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
			?> <?php echo esc_html( $notice ); ?></div>
		<?php endif; ?>

		<?php /* 🚪 نسخه ۳.۷۱.۰ — کارتِ «تأیید خروج»
		        وقتی نشانهٔ امنیتیِ داخل صفحه کهنه شده باشد (برگهٔ روزها
		        باز روی گوشی یا صفحهٔ کش‌شده)، به‌جای اینکه دکمهٔ خروج
		        بی‌صدا هیچ کاری نکند، این کارت با نشانهٔ **تازه** می‌آید.
		        دکمهٔ دوم بدون نشانه کار می‌کند و آخرین حلقهٔ نجات است. */ ?>
		<?php if ( ! empty( $GLOBALS['pz_hr_logout_ask'] ) && ( $me || $view !== 'login' ) ) : ?>
			<?php if ( $me ) : ?>
				<div class="pz-hr-card pz-hr-byecard reveal">
					<h2><?php echo pz_icon( 'lock', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> خروج از سامانه</h2>
					<p class="pz-hr-sub">صفحه‌ای که باز بود قدیمی شده بود. برای خروج، دکمهٔ زیر را بزنید.</p>
					<p>
						<a class="pz-hr-btn" rel="nofollow"
						   href="<?php echo esc_url( pz_hr_logout_url() ); ?>">خروج از سامانه</a>
					</p>
					<form method="post" class="pz-hr-byeform">
						<button type="submit" name="pz_hr_logout_force" value="1"
						        class="pz-hr-minibtn">اگر باز هم نشد، اینجا را بزنید</button>
					</form>
				</div>
			<?php else : ?>
				<div class="pz-hr-alert ok anim"><?php echo pz_icon( 'check', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					شما از سامانه خارج شده‌اید.</div>
			<?php endif; ?>
		<?php endif; ?>


		<?php /* ══════════════════════════════════════
		        ۱) ورود
		        ══════════════════════════════════════ */ ?>
		<?php if ( $view === 'login' ) : ?>

			<div class="pz-hr-card pz-hr-login reveal">

				<?php /* 🎨 نسخه ۶.۱۸.۷.۳ — خواستهٔ کارفرما:
				         «اون تصویر از پنل رو بیار جای این قفله بزار»
				        همان pz_brand_head صفحهٔ /panel/ — تصویر برند
				        به‌جای آیکون قفل. */ ?>
				<?php if ( function_exists( 'pz_brand_head' ) ) : ?>
					<?php pz_brand_head( 96 ); ?>
				<?php else : ?>
					<div class="pz-hr-icon"><?php echo pz_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<?php endif; ?>


				<h2><?php echo esc_html( pz_hr_opt( 'login_title' ) ); ?></h2>
				<p class="pz-hr-sub"><?php
					echo esc_html( pz_hr_opt( 'login_desc' ) );
				?></p>

				<?php /* همهٔ پیام‌های مرتبط با ورود/خروج در خود کارت و پس از متن راهنما و پیش از فرم کد ملی می‌آیند؛
				         پیش از رسیدن کاربر به فیلد کد ملی. */ ?>
				<?php if ( $err ) : ?>
					<div class="pz-hr-alert err anim pz-hr-flash" data-life="5" role="alert"><?php
						echo pz_icon( 'warn', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
					?> <?php echo esc_html( $err ); ?></div>
				<?php endif; ?>
				<?php // phpcs:ignore WordPress.Security.NonceVerification
				if ( ! empty( $_GET['bye'] ) && ! $me ) : ?>
					<div class="pz-hr-alert ok anim pz-hr-flash" data-life="5" role="status"><?php
						echo pz_icon( 'check', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						با موفقیت از سامانه خارج شدید.</div>
				<?php endif; ?>
				<?php if ( $notice ) : ?>
					<div class="pz-hr-alert ok anim pz-hr-flash" data-life="5" role="status"><?php
						echo pz_icon( 'check', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
					?> <?php echo esc_html( $notice ); ?></div>
				<?php endif; ?>
				<?php if ( ! empty( $GLOBALS['pz_hr_logout_ask'] ) && ! $me ) : ?>
					<div class="pz-hr-alert ok anim" role="status"><?php echo pz_icon( 'check', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						شما از سامانه خارج شده‌اید.</div>
				<?php endif; ?>
				<?php if ( function_exists( 'pz_idle_was_expired' ) && pz_idle_was_expired() ) : ?>
					<div class="pzh-exp">
						<?php echo pz_icon( 'clock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php echo esc_html( pz_idle_expired_text(
							function_exists( 'pz_hr_opt' ) ? (int) pz_hr_opt( 'idle_minutes' ) : 0 ) ); ?>
					</div>
				<?php endif; ?>

				<form method="post" class="pz-hr-form" autocomplete="off">
					<?php wp_nonce_field( 'pz_hr_login', 'pz_hr_nonce' ); ?>
					<input type="hidden" name="pz_hr_action" value="login">

					<label class="pz-hr-field">
						<span>کد ملی</span>
						<input type="text" name="pz_hr_nid" inputmode="numeric"
							maxlength="10" required dir="ltr"
							placeholder="۱۰ رقم بدون خط تیره">
					</label>

					<label class="pz-hr-field">
						<span>رمز عبور</span>
						<input type="password" name="pz_hr_pass" required dir="ltr">
					</label>

					<button type="submit" class="pz-hr-btn">ورود به سامانه</button>
				</form>

				<p class="pz-hr-help"><?php
					echo esc_html( pz_hr_opt( 'login_help' ) );
				?></p>
			</div>

			<?php /* 📞 کارت پشتیبانی — نسخه ۳.۷.۰ */ ?>
			<?php if ( function_exists( 'pz_hr_support_card' ) ) pz_hr_support_card(); ?>


		<?php /* ══════════════════════════════════════
		        ۲) تغییر رمز اجباری
		        ══════════════════════════════════════ */ ?>
		<?php elseif ( $view === 'chpass' ) : ?>

			<div class="pz-hr-card reveal">
				<div class="pz-hr-icon"><?php echo pz_icon( 'key' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<h2>رمز خود را عوض کنید</h2>
				<p class="pz-hr-sub">
					رمز فعلی شما <b>کد ملی</b> است و کد ملی عمومی محسوب می‌شود.
					برای امنیت حساب خود، لطفاً یک رمز شخصی انتخاب کنید.
				</p>
				<p class="pz-hr-sub" style="font-size:13px">
					<?php echo pz_icon( 'warn', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					رمز جدید نمی‌تواند کد ملی شما باشد.
				</p>

				<form method="post" class="pz-hr-form" autocomplete="off">
					<?php wp_nonce_field( 'pz_hr_chpass', 'pz_hr_nonce' ); ?>
					<input type="hidden" name="pz_hr_action" value="chpass">

					<label class="pz-hr-field">
						<span>رمز جدید <small>(حداقل <?php
							echo esc_html( pz_sv_fa_num( pz_hr_opt( 'min_pass_len' ) ) );
						?> نویسه)</small></span>
						<input type="password" name="pz_hr_new1" required
							minlength="<?php echo esc_attr( pz_hr_opt( 'min_pass_len' ) ); ?>" dir="ltr">
					</label>

					<label class="pz-hr-field">
						<span>تکرار رمز جدید</span>
						<input type="password" name="pz_hr_new2" required
							minlength="<?php echo esc_attr( pz_hr_opt( 'min_pass_len' ) ); ?>" dir="ltr">
					</label>

					<button type="submit" class="pz-hr-btn">ذخیرهٔ رمز جدید</button>
				</form>
			</div>


		<?php /* ══════════════════════════════════════
		        ۳) کارتابل
		        ══════════════════════════════════════ */ ?>
		<?php elseif ( $view === 'dash' ) : ?>

			<?php
			$tasks = pz_hr_my_tasks();
			$stats = pz_hr_statuses();
			$pz_task_status_counts = [ 'none' => 0, 'draft' => 0, 'submitted' => 0, 'returned' => 0, 'approved' => 0 ];
			$pz_task_status_labels = [ 'none' => 'شروع نشده', 'draft' => 'پیش‌نویس', 'submitted' => 'در انتظار تأیید', 'returned' => 'نیازمند بازبینی', 'approved' => 'تکمیل‌شده' ];
			foreach ( (array) $tasks as $pz_task_item ) {
				$pz_task_status = (string) ( $pz_task_item['status'] ?? 'none' );
				if ( ! isset( $pz_task_status_counts[ $pz_task_status ] ) ) $pz_task_status_counts[ $pz_task_status ] = 0;
				$pz_task_status_counts[ $pz_task_status ]++;
			}
			?>

				<?php /* ══════ بخش مدیریت — نسخه ۳.۲۰.۰ ══════
				        خواستهٔ کارفرما: «صفحه رو مرتب کنیم · یه بخش
				        اضافه کن به اسم ارزیابی · همه اینارو ببر تو
				        اون بخش · و یه کادر دیگه کادر خرید خودرو ·
				        و بالاش یه بخش دوره ها»

				        فقط خانم آبرونتن (hr) و آقای یزدی (ceo)
				        این سه تا را می‌بینند. سرپرست‌ها و کارکنان
				        هیچ‌کدام را نمی‌بینند. */ ?>
				<?php
				/* 👁 نسخه ۳.۷۱.۰ — «فقط مشاهده‌گر سامانهٔ خودرو» (خانم فلاح)
				   نقشش «کارمند» است، پس این دروازه او را بیرون نگه می‌داشت و
				   کارت خرید خودرو هرگز چاپ نمی‌شد. حالا او هم وارد می‌شود،
				   ولی داخلش فقط کارت خودرو را می‌بیند. */
				$pz_manage  = function_exists( 'pz_hr_site_can_manage' ) && pz_hr_site_can_manage();
				$pz_see_car = function_exists( 'pz_hr_can_see_car' ) && pz_hr_can_see_car();
				$pz_see_svc = function_exists('pz_hr_can_see_svc') && pz_hr_can_see_svc();

				/* 🧪 ۶.۱۲.۰ — در حالت آزمایشی، هر چیزِ مربوط به ارزیابی
				   برای افراد غیرمجاز اصلاً چاپ نمی‌شود (نه کارت، نه پیام —
				   تصمیم خود کارفرما). خودرو و بقیهٔ خدمات دست‌نخورده‌اند. */
				$pz_eval_ok = ! function_exists( 'pz_hr_can_eval' ) || pz_hr_can_eval();
				$pz_manage  = $pz_manage && $pz_eval_ok;
				$pz_dash_has_work     = (bool) $pz_eval_ok;
				$pz_dash_has_tools    = (bool) ( $pz_manage || $pz_see_car || $pz_see_svc );
				$pz_dash_has_services = (bool) ( $pz_see_car || $pz_see_svc );
				$pz_dash_has_site     = ( $pz_dash_has_tools && function_exists( 'pz_hr_news_allowed' ) && pz_hr_news_allowed() );
				$pz_dash_can_survey   = function_exists( 'pz_hr_can_see_survey' ) && pz_hr_can_see_survey();
				$pz_dash_can_health   = function_exists( 'pz_hr_can_see_health' ) && pz_hr_can_see_health();
				$pz_dash_has_management = (bool) ( $pz_manage || $pz_dash_has_site || ( $pz_dash_has_tools && ( $pz_dash_can_survey || $pz_dash_can_health ) ) );
				$pz_dash_default      = $pz_dash_has_work ? 'work' : ( $pz_dash_has_services ? 'services' : 'management' );
				$pz_dash_requested    = isset( $_GET['dash_section'] ) ? sanitize_key( wp_unslash( $_GET['dash_section'] ) ) : '';
				if ( $pz_dash_requested === 'work' && $pz_dash_has_work ) $pz_dash_default = 'work';
				if ( $pz_dash_requested === 'services' && $pz_dash_has_services ) $pz_dash_default = 'services';
				if ( $pz_dash_requested === 'management' && $pz_dash_has_management ) $pz_dash_default = 'management';
				?>

				<div class="pz-hr-dashboard" data-pz-dashboard data-pz-default="<?php echo esc_attr( $pz_dash_default ); ?>">
					<div class="pz-hr-dash-switcher">
						<div class="pz-hr-dash-current"><strong>داشبورد کارکنان</strong></div>
						<button type="button" class="pz-hr-dash-menu-btn" data-pz-drawer-open aria-label="باز کردن منوی بخش‌ها" aria-haspopup="dialog" aria-expanded="false"><span class="pz-hr-hamb" aria-hidden="true"><i></i><i></i><i></i></span></button>
					</div>
					<div class="pz-hr-dash-scrim" data-pz-drawer-close></div>
					<aside class="pz-hr-dash-drawer" role="dialog" aria-modal="true" aria-label="بخش‌های سامانه" aria-hidden="true" inert>
						<div class="pz-hr-drawer-head"><div><b>بخش‌های سامانه</b></div><button type="button" class="pz-hr-drawer-close" data-pz-drawer-close aria-label="بستن فهرست">&times;</button></div>
						<nav class="pz-hr-drawer-nav" aria-label="انتخاب بخش">
							<?php if ( $pz_dash_has_work ) : ?><button type="button" class="pz-hr-drawer-item" data-pz-dash-select="work"><span class="pz-hr-drawer-ico"><?php echo pz_icon( 'list', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span class="pz-hr-drawer-label">وظایف من</span><span class="pz-hr-drawer-count"><?php echo esc_html( pz_sv_fa_num( count( $tasks ) ) ); ?></span></button><?php endif; ?>
							<?php if ( $pz_dash_has_services ) : ?><button type="button" class="pz-hr-drawer-item" data-pz-dash-select="services"><span class="pz-hr-drawer-ico"><?php echo pz_icon( 'inbox', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span class="pz-hr-drawer-label">خدمات و دسترسی‌های کارکنان</span></button><?php endif; ?>
							<?php if ( $pz_dash_has_management ) : ?><button type="button" class="pz-hr-drawer-item" data-pz-dash-select="management"><span class="pz-hr-drawer-ico"><?php echo pz_icon( 'edit', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span class="pz-hr-drawer-label">مدیریت سایت</span></button><?php endif; ?>
						</nav>
					</aside>
					<div class="pz-hr-dash-panels">
						<?php if ( $pz_dash_has_services ) : ?>
							<section class="pz-hr-dash-panel" data-pz-dashboard-panel="services"<?php echo $pz_dash_default === 'services' ? '' : ' hidden'; ?>>
								<div class="pz-hr-dash-panel-body">
									<div class="pz-hr-card pz-hr-category-card">
										<div class="pz-hr-work-intro"><h2>خدمات و دسترسی‌های کارکنان</h2><p>سامانه‌ها و ابزارهای در دسترس شما</p></div>
										<?php pz_hr_manage_cards( 'services' ); ?>
									</div>
								</div>
							</section>
						<?php endif; ?>
						<?php if ( $pz_dash_has_management ) : ?>
							<section class="pz-hr-dash-panel" data-pz-dashboard-panel="management"<?php echo $pz_dash_default === 'management' ? '' : ' hidden'; ?>>
								<div class="pz-hr-dash-panel-body">
									<div class="pz-hr-card pz-hr-category-card">
										<div class="pz-hr-work-intro"><h2>مدیریت سایت</h2><p>مدیریت دوره‌ها، ابزارهای سازمانی و محتوای سایت</p></div>
										<?php if ( $pz_manage ) pz_hr_period_bar(); ?>
										<?php pz_hr_manage_cards( 'management' ); ?>
										<?php if ( $pz_dash_has_site ) : ?>
											<a class="pz-hr-news-entry" href="<?php echo esc_url( pz_hr_news_url() ); ?>" aria-label="ورود به مدیریت خبرهای سایت"><span class="pz-hr-news-icon"><?php echo pz_icon( 'edit', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span class="pz-hr-news-entry-copy"><b>مدیریت خبرهای سایت</b><small>ثبت و انتشار خبر، ویرایش مطالب منتشرشده و مدیریت آرشیو</small></span><span class="pz-hr-news-entry-action">ورود به مدیریت خبرها</span></a>
										<?php endif; ?>
									</div>
								</div>
							</section>
						<?php endif; ?>
						<?php if ( $pz_dash_has_work ) : ?>
							<section class="pz-hr-dash-panel" data-pz-dashboard-panel="work"<?php echo $pz_dash_default === 'work' ? '' : ' hidden'; ?>>
								<div class="pz-hr-dash-panel-body">

			<?php if ( ! $period ) : ?>
				<div class="pz-hr-card reveal">
					<div class="pz-hr-icon"><?php echo pz_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<h2>دورهٔ ارزیابی باز نیست</h2>
					<p class="pz-hr-sub"><?php
						echo esc_html( pz_hr_opt( 'closed_msg' ) );
					?></p>
				</div>
			<?php else : ?>


				<?php if ( $pz_eval_ok ) : ?>

				<div class="pz-hr-card pz-hr-work-card reveal">
					<div class="pz-hr-work-intro"><h2>وظایف من</h2><p>وضعیت کارهای ارزیابی و پیگیری‌های شما</p></div>
					<h2 class="pz-hr-work-title"><?php echo esc_html( pz_hr_opt( 'dash_title' ) ); ?></h2>
					<p class="pz-hr-sub">
						<?php if ( $tasks ) : ?>
							<?php echo esc_html( pz_sv_fa_num( count( $tasks ) ) ); ?>
							مورد در این دوره برای شما ثبت شده است.
						<?php else : ?>
							در این دوره کاری برای شما تعریف نشده است.
						<?php endif; ?>
					</p>

					<?php if ( $tasks ) : ?>
						<div class="pz-hr-task-toolbar">
							<div class="pz-hr-task-filters" role="group" aria-label="فیلتر وضعیت کارها">
								<button type="button" class="pz-hr-task-filter is-active" data-pz-task-filter="all" aria-pressed="true">همه <span><?php echo esc_html( pz_sv_fa_num( count( $tasks ) ) ); ?></span></button>
								<?php foreach ( $pz_task_status_labels as $pz_status_key => $pz_status_label ) : if ( empty( $pz_task_status_counts[ $pz_status_key ] ) ) continue; ?>
									<button type="button" class="pz-hr-task-filter" data-pz-task-filter="<?php echo esc_attr( $pz_status_key ); ?>" aria-pressed="false"><?php echo esc_html( $pz_status_label ); ?> <span><?php echo esc_html( pz_sv_fa_num( $pz_task_status_counts[ $pz_status_key ] ) ); ?></span></button>
								<?php endforeach; ?>
							</div>
							<div class="pz-hr-task-list-meta" data-pz-task-summary aria-live="polite"></div>
						</div>
						<div class="pz-hr-tasks" data-pz-task-list>
							<?php $pz_task_index = 0; foreach ( $tasks as $t ) :
								$task_index = $pz_task_index++;
								$is_self = $t['kind'] === 'self';
								$st      = $t['status'];
								$locked  = ( $st === 'approved' );
								$color   = $st === 'none'
									? '#8a9aa4'
									: pz_hr_status_color( $st );
								/* 🔴 باگ ۴۸ — نسخه ۳.۲۶.۰
								   قبلاً آیکون (کد SVG) داخل همین رشته بود و
								   پایین‌تر با esc_html چاپ می‌شد؛ نتیجه این شد
								   که کد خام SVG به‌جای تصویر روی صفحه دیده شود.
								   حالا آیکون و متن از هم جدا شده‌اند:
								   آیکون خام چاپ می‌شود، متن همچنان esc_html. */
								$label   = $st === 'none'
									? 'شروع نشده'
									: pz_hr_status_label( $st );
								?>
								<div class="pz-hr-task" data-pz-task-row data-pz-task-status="<?php echo esc_attr( $st ); ?>"<?php echo $task_index >= 5 ? ' hidden' : ''; ?>>
									<div class="pz-hr-tinfo">
										<div class="pz-hr-tname">
											<?php echo $is_self ? pz_icon( 'hand', 15 ) : pz_icon( 'tie', 15 ); ?>
											<?php echo esc_html( $t['name'] ); ?>
										</div>
										<?php if ( ! $is_self ) : ?>
											<div class="pz-hr-tmeta">
												<?php echo esc_html( $t['post'] ); ?>
												<?php if ( $t['unit'] ) : ?>
													· <?php echo esc_html( $t['unit'] ); ?>
												<?php endif; ?>
											</div>
										<?php endif; ?>
									</div>

									<span class="pz-hr-badge"
										style="--c:<?php echo esc_attr( $color ); ?>">
										<?php /* 🎨 کار ۱۱ — آیکون هر وضعیت، جدا از متن */ ?>
										<?php echo pz_icon( $st === 'none'
											? 'denied'
											: pz_hr_status_icon( $st ), 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
										<?php echo esc_html( $label ); ?>
									</span>

									<?php /* 🔄 ۳.۹۲.۰ — خواستهٔ کارفرما: «اینجا دوتا مشاهده
									        هست؛ اونی که داخل کارت هست بقل قفل رو بردار».
									        دکمهٔ مشاهده فقط در کارت «نتیجهٔ من» می‌ماند. */ ?>
									<?php if ( $locked ) : ?>
										<span class="pz-hr-lock"><?php echo pz_icon( 'lock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> قفل</span>
									<?php else : ?>
										<a class="pz-hr-go" href="<?php
											echo esc_url( add_query_arg( [
												'rate' => $t['nid'],
												'kind' => $t['kind'],
											], pz_hr_page_url() ) );
										?>">
											<?php echo $st === 'none' ? 'شروع' : 'ادامه'; ?>
										</a>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
						<div class="pz-hr-task-more-wrap"><button type="button" class="pz-hr-task-more" data-pz-task-more aria-expanded="false"<?php echo count( $tasks ) <= 5 ? ' hidden' : ''; ?>>بیشتر</button></div>
					<?php endif; ?>
				</div>

				<?php /* ═══════════════════════════════════════
			        🔄 نسخه ۳.۲۰.۱ — بخش «👥 همهٔ کارکنان» از اینجا
			        به صفحهٔ «📋 ارزیابی عملکرد» منتقل شد.

			        خواستهٔ کارفرما: «این دو بخش هم ببر تو بخش
			        ارزیابی اینجا نباشه صفحه اول شلوغ نشه»

			        حالا در: /hr/?view=reports&t=all
			        تابع: pz_hr_view_all_staff() در inc/hr/hr-manage.php
			        ═══════════════════════════════════════ */ ?>

				<?php /* نتیجهٔ من */ ?>
				<?php $mine = pz_hr_results_for( $me['nid'] ); ?>
				<?php if ( $mine ) : ?>
					<div class="pz-hr-card reveal">
						<?php /* 👁 ۳.۹۱.۰ — خواستهٔ کارفرما: «قسمتی که نوار داره،
						        مشاهده جزئیات هم دکمه داشته باشه؛ فقط قابل دیدن
						        باشه برای طرف». */ ?>
						<div class="pz-hr-res-head">
							<h2><?php echo esc_html( pz_hr_opt( 'result_title' ) ); ?></h2>
							<?php if ( function_exists( 'pz_hr_can_see_result' )
								&& pz_hr_can_see_result( $me['nid'] ) ) : ?>
								<a class="pz-hr-minibtn" href="<?php echo esc_url( add_query_arg(
									[ 'result' => $me['nid'] ], pz_hr_page_url() ) ); ?>"><?php
									echo pz_icon( 'list', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput
								?> مشاهدهٔ جزئیات</a>
							<?php endif; ?>
						</div>
						<?php foreach ( $mine as $r ) : ?>
							<div class="pz-hr-res">
								<div class="pz-hr-rhead">
									<b><?php
										echo esc_html( ( $r['kind'] === 'self' || pz_hr_opt( 'show_rater_name' ) )
											? $r['rater_name'] : 'نظر سرپرست' );
									?></b>
									<?php if ( $r['rater_post'] && $r['kind'] !== 'self' ) : ?>
										<small><?php echo esc_html( $r['rater_post'] ); ?></small>
									<?php endif; ?>
								</div>
								<div class="pz-hr-rbar">
									<div class="pz-hr-rfill"
										style="width:<?php echo esc_attr( $r['percent'] ); ?>%;
										background:<?php echo esc_attr( $r['grade']['color'] ); ?>"></div>
									<?php if ( pz_hr_opt( 'show_percent' ) ) : ?>
										<span><?php echo esc_html(
											pz_sv_fa_num( number_format( $r['percent'], 1 ) )
										); ?>٪</span>
									<?php endif; ?>
								</div>
								<?php if ( pz_hr_opt( 'show_grade' ) ) : ?>
									<div class="pz-hr-grade"
										style="--g:<?php echo esc_attr( $r['grade']['color'] ); ?>">
										<?php echo esc_html( $r['grade']['label'] ); ?>
									</div>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

			<?php endif; ?>


			<?php endif; /* پایان بلوک ارزیابی برای افراد مجاز */ ?>
							</div>
							</section>
						<?php endif; ?>
					</div>
				</div>
				<script>
				(function(){
					var root=document.querySelector('[data-pz-dashboard]');if(!root)return;
					var drawer=root.querySelector('.pz-hr-dash-drawer'),scrim=root.querySelector('.pz-hr-dash-scrim'),opener=root.querySelector('[data-pz-drawer-open]');
					/* انتقال لایهٔ کشویی به body تا از stacking context هدر/محتوا/فوتر بیرون بیاید. */
					if(drawer&&scrim){document.body.appendChild(scrim);document.body.appendChild(drawer);}
					var panels=Array.prototype.slice.call(root.querySelectorAll('[data-pz-dashboard-panel]')),pageWrap=root.closest('.pz-hr-wrap');
					var oldBody='',oldHtml='';
					function close(){drawer.classList.remove('is-open');scrim.classList.remove('is-open');drawer.setAttribute('aria-hidden','true');drawer.setAttribute('inert','');opener.setAttribute('aria-expanded','false');document.body.style.overflow=oldBody;document.documentElement.style.overflow=oldHtml;if(opener)opener.focus();}
					function open(){oldBody=document.body.style.overflow;oldHtml=document.documentElement.style.overflow;drawer.removeAttribute('inert');drawer.setAttribute('aria-hidden','false');drawer.classList.add('is-open');scrim.classList.add('is-open');opener.setAttribute('aria-expanded','true');document.body.style.overflow='hidden';document.documentElement.style.overflow='hidden';var x=drawer.querySelector('.pz-hr-drawer-close');if(x)x.focus();}
					function syncPeriod(panel){if(pageWrap)pageWrap.classList.toggle('pz-hr-period-in-panel',!!(panel&&panel.matches('[data-pz-dashboard-panel="management"]')&&panel.querySelector('.pz-hr-pdbar')));}
					function select(id){var selected=null;panels.forEach(function(panel){var on=panel.getAttribute('data-pz-dashboard-panel')===id;panel.hidden=!on;if(on)selected=panel;});syncPeriod(selected);drawer.querySelectorAll('[data-pz-dash-select]').forEach(function(button){var on=button.getAttribute('data-pz-dash-select')===id;button.classList.toggle('is-active',on);button.setAttribute('aria-current',on?'page':'false');});close();}
					opener.addEventListener('click',open);scrim.addEventListener('click',close);drawer.querySelectorAll('.pz-hr-drawer-close').forEach(function(button){button.addEventListener('click',close);});drawer.querySelectorAll('[data-pz-dash-select]').forEach(function(button){button.addEventListener('click',function(){select(button.getAttribute('data-pz-dash-select'));});});document.addEventListener('keydown',function(event){if(event.key==='Escape'&&drawer.classList.contains('is-open'))close();});
					var active=panels.find(function(panel){return !panel.hidden;});if(active){syncPeriod(active);var id=active.getAttribute('data-pz-dashboard-panel');drawer.querySelectorAll('[data-pz-dash-select]').forEach(function(button){var on=button.getAttribute('data-pz-dash-select')===id;button.classList.toggle('is-active',on);button.setAttribute('aria-current',on?'page':'false');});}
					var taskRows=Array.prototype.slice.call(root.querySelectorAll('[data-pz-task-row]'));
					var taskFilters=Array.prototype.slice.call(root.querySelectorAll('[data-pz-task-filter]'));
					var taskMore=root.querySelector('[data-pz-task-more]'),taskSummary=root.querySelector('[data-pz-task-summary]');
					var taskStatus='all',taskLimit=5;
					function updateTasks(){var matching=taskRows.filter(function(row){return taskStatus==='all'||row.getAttribute('data-pz-task-status')===taskStatus;});taskRows.forEach(function(row){var match=taskStatus==='all'||row.getAttribute('data-pz-task-status')===taskStatus;var index=matching.indexOf(row);row.hidden=!match||index>=taskLimit;});var shown=Math.min(taskLimit,matching.length);if(taskSummary)taskSummary.textContent='نمایش '+shown+' مورد از '+matching.length+' مورد';if(taskMore){var expanded=taskLimit>5;taskMore.hidden=matching.length<=5;taskMore.textContent=expanded?'کمتر':'بیشتر';taskMore.setAttribute('aria-expanded',expanded?'true':'false');}}
					taskFilters.forEach(function(button){button.addEventListener('click',function(){taskStatus=button.getAttribute('data-pz-task-filter');taskLimit=5;taskFilters.forEach(function(item){var on=item===button;item.classList.toggle('is-active',on);item.setAttribute('aria-pressed',on?'true':'false');});updateTasks();});});
					if(taskMore)taskMore.addEventListener('click',function(){taskLimit=taskLimit>5?5:taskRows.length;updateTasks();});
					if(taskRows.length)updateTasks();
				})();
				</script>

		<?php /* ══════════════════════════════════════
		        ۴) 📊 داشبورد مدیریتی — نسخه ۳.۵.۰
		        فقط منابع انسانی و مدیرعامل
		        ══════════════════════════════════════ */ ?>
		<?php elseif ( $view === 'reports' ) : ?>

			<?php
			if ( function_exists( 'pz_hr_render_dashboard' ) ) {
				pz_hr_render_dashboard();
			}
			?>

		<?php /* ══════════════════════════════════════
		        🗓 مدیریت دوره‌ها — نسخه ۳.۲۰.۰
		        خواستهٔ کارفرما: «ابروتن باز کنه یا یزدی
		        بعد خودش ببنده یا دوره رو عوض کنه»
		        ══════════════════════════════════════ */ ?>
		<?php elseif ( $view === 'periods' ) : ?>

			<?php pz_hr_view_periods(); ?>

		<?php /* ══════════════════════════════════════
		        🚗 ثبت‌نام‌های خودرو — نسخه ۳.۲۰.۰
		        خواستهٔ کارفرما: «یه کادر دیگه اضافه کن
		        کادر خرید خودرو»
		        ══════════════════════════════════════ */ ?>
		<?php elseif ( $view === 'car' ) : ?>

			<?php pz_hr_view_car(); ?>

		<?php /* ══════════════════════════════════════
		        ⭐ نظرسنجی هتل کربلا — نسخه ۳.۲۱.۰
		        خواستهٔ کارفرما: «یک کادر ایجاد کن به اسم
		        نظرسنجی هتل کربلا و اینارو داخل اون بزار»
		        ══════════════════════════════════════ */ ?>
		<?php elseif ( $view === 'fac' ) : ?>

			<?php /* 🏨 ۴.۰.۰ — نظرسنجی اماکن */ ?>
			<?php pz_hr_view_fac(); ?>

		<?php elseif ( $view === 'oly' ) : ?>

			<?php /* 🏆 ۶.۱۶.۰ — نظرسنجی برگزاری دومین المپیاد بانوان */ ?>
			<?php pz_hr_view_oly(); ?>

		<?php elseif ( $view === 'futsal' ) : ?>

			<?php pz_hr_view_futsal(); ?>

		<?php elseif ( $view === 'insconf' ) : ?>

			<?php pz_hr_insconf_view(); ?>

		<?php elseif ( $view === 'survey' ) : ?>

			<?php pz_hr_view_survey(); ?>

		<?php elseif ( $view === 'status' ) : ?>

			<?php /* 🩺 ۴.۵.۰ — وضعیت سامانه */ ?>
			<?php pz_hr_view_health(); ?>

		<?php elseif ( $view === 'news' ) : ?>

			<?php pz_hr_news_view(); ?>

		<?php elseif ( $view === 'svc' ) : ?>

			<?php /* 🧰 ۵.۶.۰ — سامانه خدمات کارکنان */ ?>
			<?php pz_hr_view_svc(); ?>

		<?php /* ══════════════════════════════════════
		        ۵) صفحهٔ ارزیابی — ستاره‌ها
		        ══════════════════════════════════════ */ ?>
		<?php /* ══════════════════════════════════════
		        👁 نسخه ۳.۹۰.۰ — مشاهدهٔ کامل کارنامه
		        خواستهٔ کارفرما: «خانم ابروتن و آقای یزدی بتونن
		        ببینن همش رو … چی نوشته، چی زده».
		        🔴 این نما از قبل در $view ست می‌شد ولی هیچ‌وقت
		        چاپ نمی‌شد — یعنی /hr/?result=… صفحهٔ خالی بود.
		        ══════════════════════════════════════ */ ?>
		<?php elseif ( $view === 'result' ) : ?>

			<?php
			if ( function_exists( 'pz_hr_view_result' ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification
				pz_hr_view_result( wp_unslash( $_GET['result'] ?? '' ) );
			}
			?>

		<?php elseif ( $view === 'rate' ) : ?>

			<?php
			$target = pz_hr_digits( $_GET['rate'] ?? '' );
			if ( $target ) $target = str_pad( $target, 10, '0', STR_PAD_LEFT );

			$kind = ( ( $_GET['kind'] ?? '' ) === 'self' ) ? 'self' : 'manager';
			$can  = pz_hr_can_rate( $target, $kind );
			?>

			<?php /* 🔙 ۳.۹۸.۰ — بالا = بازگشت به فهرست · پایین = بازگشت به کارتابل */ ?>
			<?php if ( function_exists( 'pz_hr_top_crumb' ) ) pz_hr_top_crumb(); ?>

			<?php /* 🔴 ۳.۹۰.۰ — اول از همه: دوره باز است؟
			        پیش از این، فرم کامل باز می‌شد، کاربر همه را پر
			        می‌کرد و تازه سر «ثبت نهایی» می‌فهمید دوره بسته
			        است. ضمناً پایین‌تر از $period['id'] استفاده
			        می‌شد که با دورهٔ بسته هشدار PHP می‌داد. */ ?>
			<?php if ( ! $period ) : ?>
				<div class="pz-hr-card reveal">
					<div class="pz-hr-icon"><?php echo pz_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<h2>دورهٔ ارزیابی باز نیست</h2>
					<p class="pz-hr-sub"><?php echo esc_html( pz_hr_opt( 'closed_msg' ) ); ?></p>
					<a class="pz-hr-btn" href="<?php echo esc_url(
						function_exists( 'pz_hr_back_url' ) ? pz_hr_back_url() : pz_hr_page_url() ); ?>">
						بازگشت
					</a>
				</div>

			<?php elseif ( ! $can ) : ?>
				<div class="pz-hr-card reveal">
					<div class="pz-hr-icon"><?php echo pz_icon( 'denied' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<h2>دسترسی ندارید</h2>
					<p class="pz-hr-sub">
						شما اجازهٔ ارزیابی این شخص را ندارید.
					</p>
					<a class="pz-hr-btn" href="<?php echo esc_url( pz_hr_page_url() ); ?>">
						بازگشت به کارتابل
					</a>
				</div>

			<?php else :
				$staff = pz_hr_staff( $target );
				$form  = pz_hr_form_for_kind( $staff, $kind );
				$prev  = pz_hr_get_eval( $target, $kind, $me['nid'] );
				$post_scores = pz_hr_posted_scores();
				?>

				<?php if ( ! $form || ! pz_hr_kpis( $form['id'] ) ) : ?>
					<div class="pz-hr-card reveal">
						<div class="pz-hr-icon"><?php echo pz_icon( 'list' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
						<h2>فرم آماده نیست</h2>
						<p class="pz-hr-sub">
							هنوز شاخص‌های ارزیابی وارد نشده‌اند.
							با واحد منابع انسانی تماس بگیرید.
						</p>
						<a class="pz-hr-btn" href="<?php echo esc_url( pz_hr_page_url() ); ?>">
							بازگشت
						</a>
					</div>

				<?php else :
					$groups = pz_hr_kpis_grouped( $form['id'] );
					$total  = count( pz_hr_kpis( $form['id'] ) );
					?>

					<div class="pz-hr-card pz-hr-rate reveal">
						<div class="pz-hr-rhead2">
							<h2>
								<?php echo $kind === 'self'
									? pz_icon( 'hand', 15 ) . ' خودارزیابی'
									: pz_icon( 'tie', 15 ) . ' ارزیابی ' . esc_html( pz_hr_name( $staff ) ); ?>
							</h2>
							<p class="pz-hr-sub">
								<?php echo esc_html( $staff['post'] ); ?>
								<?php if ( $staff['unit'] ) : ?>
									· <?php echo esc_html( $staff['unit'] ); ?>
								<?php endif; ?>
							</p>
						</div>

						<?php /* 🔴 سوگیری لنگر */ ?>
						<?php if ( $kind === 'manager' ) :
							$see = pz_hr_can_see_self_eval( $target, $period['id'] ); ?>
							<div class="pz-hr-hint <?php echo $see ? 'open' : ''; ?>">
								<?php if ( $see ) : ?>
									<?php echo pz_icon( 'eye', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> شما ارزیابی خود را ثبت کرده‌اید،
									پس خودارزیابی این همکار قابل مشاهده است.
								<?php else : ?>
									<?php echo pz_icon( 'lock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> خودارزیابی این همکار <b>بعد از ثبت نظر شما</b>
									نمایش داده می‌شود — تا نظرتان مستقل بماند.
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<form method="post" class="pz-hr-rateform" id="pzHrForm">
							<?php wp_nonce_field( 'pz_hr_rate', 'pz_hr_nonce' ); ?>
							<input type="hidden" name="pz_hr_action" value="rate">
							<input type="hidden" name="pz_hr_target"
								value="<?php echo esc_attr( $target ); ?>">
							<input type="hidden" name="pz_hr_kind"
								value="<?php echo esc_attr( $kind ); ?>">
							<?php /* 🔙 ۳.۹۵.۰ — بعد از ثبت، به همان فهرستی
							        برگرد که از آن آمده‌ایم (نه صفحهٔ اول) */ ?>
							<input type="hidden" name="pz_hr_back_q"
								value="<?php echo esc_attr( isset( $_GET['back'] )
									? sanitize_text_field( wp_unslash( $_GET['back'] ) ) : '' ); ?>">

							<?php foreach ( $groups as $gname => $items ) : ?>
								<div class="pz-hr-group">
									<div class="pz-hr-gtitle"><?php echo pz_icon( 'folder', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php
										echo esc_html( $gname );
									?></div>

									<?php foreach ( $items as $k ) :
										$kid    = (int) $k['id'];
										$labels = pz_hr_kpi_labels( $k );
										$maxs   = (int) $k['max_stars'] ?: 5;

										$cur = 0;
										if ( isset( $post_scores[ $kid ] ) ) {
											$cur = (int) $post_scores[ $kid ];
										} elseif ( $prev && isset( $prev['scores'][ $kid ] ) ) {
											$cur = (int) $prev['scores'][ $kid ]['stars'];
										}
										?>
										<div class="pz-hr-kpi" data-kpi="<?php echo esc_attr( $kid ); ?>">
											<?php /* ستون راست — نسخه ۲.۹.۱
											       متن و توضیح با هم، تا ستاره‌ها
											       در همان خط سمت چپ بنشینند */ ?>
											<div class="pz-hr-kbody">
												<div class="pz-hr-ktext">
													<?php echo esc_html( $k['short_title'] ); ?>
													<?php if ( pz_hr_opt( 'show_weight' ) && (float) $k['weight'] != 1 ) : ?>
														<span class="pz-hr-w">وزن <?php
															echo esc_html( pz_sv_fa_num(
																rtrim( rtrim( number_format( (float) $k['weight'], 1 ), '0' ), '.' )
															) );
														?></span>
													<?php endif; ?>
												</div>

												<?php if ( $k['descr'] ) : ?>
													<div class="pz-hr-kdesc"><?php
														echo esc_html( $k['descr'] );
													?></div>
												<?php endif; ?>
											</div>

											<?php /* ⭐ ستاره‌ها — عیناً مثل هتل کربلا */ ?>
											<div class="pz-sv-stars" role="radiogroup"
												aria-label="<?php echo esc_attr( $k['short_title'] ); ?>">
												<?php for ( $s = $maxs; $s >= 1; $s-- ) :
													$rid = 'k' . $kid . '_s' . $s; ?>
													<input class="pz-sv-radio" type="radio"
														id="<?php echo esc_attr( $rid ); ?>"
														name="kpi_<?php echo esc_attr( $kid ); ?>"
														value="<?php echo esc_attr( $s ); ?>"
														<?php checked( $cur, $s ); ?>>
													<label class="pz-sv-star"
														for="<?php echo esc_attr( $rid ); ?>"
														title="<?php echo esc_attr( $labels[ $s ] ?? '' ); ?>"
														data-label="<?php echo esc_attr( $labels[ $s ] ?? '' ); ?>">
														<svg viewBox="0 0 24 24" aria-hidden="true">
															<path d="M12 2.6l2.9 5.88 6.49.94-4.7 4.58 1.11 6.46L12 17.4l-5.8 3.06 1.1-6.46-4.69-4.58 6.49-.94L12 2.6z"/>
														</svg>
														<span class="screen-reader-text"><?php
															echo esc_html( $labels[ $s ] ?? '' );
														?></span>
													</label>
												<?php endfor; ?>
												<span class="pz-sv-label" aria-live="polite"></span>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endforeach; ?>

							<?php /* یادداشت‌ها */ ?>
							<?php
							/* تعداد و متن کادرها از تنظیمات — نسخه ۲.۵.۰ */
							$nc  = (int) pz_hr_opt( 'notes_count' );
							$sfx = $kind === 'self' ? '_self' : '_mgr';
							$req = pz_hr_opt( 'notes_required' ) ? ' required' : '';

							/* 🔴 باگ ۴۸ — نسخه ۳.۲۶.۰
							   اینجا فقط *نام* آیکون نگهداری می‌شود، نه کد SVG.
							   کد SVG موقع چاپ ساخته می‌شود؛ این‌طور هیچ‌وقت
							   داخل esc_html نمی‌افتد و قانون امنیتیِ
							   «هیچ متغیری خام چاپ نشود» هم نمی‌شکند. */
							$boxes = [
								[ 'strong', 'q_strengths' . $sfx, 'pz_hr_strengths',  $prev['strengths'] ?? '' ],
								[ 'trend',  'q_improve'   . $sfx, 'pz_hr_improvements', $prev['improvements'] ?? '' ],
								[ 'bulb',   'q_suggest'   . $sfx, 'pz_hr_suggestion', $prev['suggestion'] ?? '' ],
							];
							?>
							<?php if ( $nc > 0 ) : ?>
								<div class="pz-hr-notes<?php echo $nc === 3 ? ' pz-hr-notes3' : ''; ?>">
									<?php for ( $bi = 0; $bi < min( $nc, 3 ); $bi++ ) :
										list( $icon, $okey, $name, $val ) = $boxes[ $bi ]; ?>
										<label class="pz-hr-field">
											<?php /* 🔴 باگ ۴۸ — آیکون جدا از متن؛ متن esc_html می‌شود */ ?>
											<span><?php echo pz_icon( $icon, 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
												<?php echo esc_html( pz_hr_opt( $okey ) ); ?></span>
											<textarea name="<?php echo esc_attr( $name ); ?>" rows="3"
												maxlength="1000"<?php echo esc_attr( $req ); ?>><?php
												echo esc_textarea( $val );
											?></textarea>
										</label>
									<?php endfor; ?>
								</div>
							<?php endif; ?>

							<?php /* 🔔 ۳.۹۰.۰ — خواستهٔ کارفرما «هیچ اتفاقی نمی‌افتد»
							        ریشه: نوار خطا فقط بالای صفحه بود و روی فرم بلند
							        هیچ‌وقت دیده نمی‌شد (اندازه‌گیری: بایت ۳۶٬۱۳۳ از ۲۴۴٬۱۱۸).
							        حالا دقیقاً کنار دکمهٔ ثبت نهایی هم تکرار می‌شود. */ ?>
							<?php if ( $err ) : ?>
								<div class="pz-hr-alert err anim" id="pzHrFormErr">
									<?php echo pz_icon( 'warn', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									<?php echo esc_html( $err ); ?>
								</div>
							<?php endif; ?>

							<div class="pz-hr-actions">
								<div class="pz-hr-progress">
									<span class="pz-hr-done">۰</span> از
									<span class="pz-hr-total"><?php
										echo esc_html( pz_sv_fa_num( $total ) );
									?></span>
									شاخص نمره گرفت
								</div>

								<div class="pz-hr-btns">
									<?php if ( pz_hr_opt( 'allow_draft' ) ) : ?>
										<button type="submit" name="pz_hr_draft" value="1"
											class="pz-hr-btn ghost">ذخیرهٔ پیش‌نویس</button>
									<?php endif; ?>
									<button type="submit" class="pz-hr-btn">ثبت نهایی</button>
								</div>
							</div>
						</form>
					</div>

				<?php endif; ?>
			<?php endif; ?>

		<?php endif; ?>

		<?php /* 📞 کارت پشتیبانی در کارتابل و فرم ارزیابی — نسخه ۳.۷.۰
		        در صفحهٔ ورود جداگانه بالاتر آمده است */ ?>
		<?php if ( $me && in_array( $view, [ 'dash', 'rate' ], true )
		        && function_exists( 'pz_hr_support_card' ) ) : ?>
			<?php pz_hr_support_card(); ?>
		<?php endif; ?>

		<?php if ( $me && $view !== 'dash' && $view !== 'chpass'
			&& ! ( $view === 'news' && function_exists( 'pz_hr_news_allowed' ) && pz_hr_news_allowed() ) ) : ?>
			<?php if ( $view === 'svc' ) : ?><style>.pz-hr-back.pz-hr-back-svc{width:100%;max-width:1400px;box-sizing:border-box;margin-inline:auto}</style><?php endif; ?>
			<p class="pz-hr-back<?php echo $view === 'svc' ? ' pz-hr-back-svc' : ''; ?>">
				<?php /* 🔙 نسخه ۳.۴۷.۰ — نویسهٔ متنی «→» با فلش SVG رسمی جایگزین شد */ ?>
				<?php /* 🔙 ۳.۹۵.۰ — به همان فهرستی که از آن آمده‌ایم */ ?>
				<?php /* 🔙 ۳.۹۸.۰ — قاعدهٔ کارفرما: بالا = فهرست · پایین = کارتابل
				        («الان نمی‌توانم به کارتابل برگردم» — هر دو به فهرست می‌رفتند) */ ?>
				<?php echo pz_back_link( pz_hr_page_url(), 'بازگشت به کارتابل' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</p>
		<?php endif; ?>

		<?php /* 🚫 ۳.۹۹.۰ — خطِ شمارهٔ نسخه پای کارتابل (از ۳.۷۱.۰) برداشته شد.
		        خواستهٔ کارفرما: «اینو حذف کن نمی‌خوام معلوم باشه».
		        دیدن نسخه برای مدیر: پیشخوان وردپرس ← نمایش ← پوسته‌ها */ ?>

	</div>

		

	</main>

<?php /* ⏱ پیام‌های گذرا — نسخه ۶.۱۳.۰
 *
 * خواستهٔ کارفرما (۶ مهر): «این پیام هم اندازهٔ کادر ورود باشه، و
 * تایم‌دار باشه بعد از ۵ ثانیه بره؛ و هر دفعه رفرش می‌کنم هنوز پیام هست».
 *
 * دو کار:
 *  ۱ هر پیام با کلاس pz-hr-flash بعد از data-life ثانیه نرم محو می‌شود.
 *  ۲ 🔴 نشانی صفحه از پارامترهای یک‌بارمصرف (bye · ok · pw · rst · …)
 *    پاک می‌شود؛ پس با رفرش یا بازگشت، پیام دوباره نمی‌آید.
 *    از replaceState استفاده می‌کنیم تا صفحه دوباره بار نشود.
 */ ?>
<script id="pz-hr-flash">
(function () {

	/* ۱ — محو شدن */
	var items = document.querySelectorAll('.pz-hr-flash');
	Array.prototype.forEach.call(items, function (el) {
		var sec = parseInt(el.getAttribute('data-life'), 10);
		if (!sec || sec < 1) sec = 5;
		setTimeout(function () {
			el.classList.add('fade');
			setTimeout(function () {
				if (el.parentNode) el.parentNode.removeChild(el);
			}, 500);
		}, sec * 1000);
	});

	/* ۲ — پاک کردن پارامترهای یک‌بارمصرف از نشانی */
	if (!window.history || !history.replaceState || !window.URL) return;

	var ONCE = ['bye', 'ok', 'pw', 'rst', 'rstall', 'del', 'saved', 'pzok'];
	var url  = new URL(window.location.href);
	var hit  = false;

	ONCE.forEach(function (k) {
		if (url.searchParams.has(k)) { url.searchParams.delete(k); hit = true; }
	});

	if (hit) {
		history.replaceState(null, '', url.pathname + (url.search || '') + url.hash);
	}
})();
</script>

<?php get_footer(); ?>
