<?php
/**
 * قالب صفحهٔ سامانه ثبت‌نام خودرو
 *
 * نسخه ۳.۱۵.۰ — با هدر و فوتر و فونت سایت
 *
 * خواستهٔ کارفرما: «هدر و فوتر سایت هم ثابت باشه و بشه
 * دید و کادر پروفایل واینا باشه» — دقیقاً مثل page-hr.php
 *
 * @package RefahYar
 * @since   3.15.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

get_header();

$logged = pz_car_is_logged_in();
$reg    = $logged ? pz_car_reg() : null;

/* 👥 ۵.۰.۰ — کسی که فقط اجازهٔ *ورود* دارد (در طرح خودرو نیست) هیچ ردیف
   ثبت‌نامی ندارد و قبلاً بعد از ورود دوباره صفحهٔ ورود را می‌دید.
   برایش یک پروندهٔ «مجازی» در حافظه می‌سازیم — هیچ چیزی در دیتابیس
   نوشته نمی‌شود و در آمار خودرو هم نمی‌آید. */
if ( $logged && ! $reg && function_exists( 'pz_people_virtual_reg' ) ) {
	$reg = pz_people_virtual_reg( pz_car_current_nid() );
}
$prog   = $reg ? pz_car_progress( $reg ) : null;
$on     = (bool) pz_car_opt( 'enabled', 1 );

/* کدام نما؟ */
$view = 'login';
if ( $logged && $reg ) {
	/* نسخه ۳.۱۷.۰ — سه نما: پروفایل · اطلاعات شخصی · فرم خودرو */
	/* 🔐 ۶.۱۰.۰ — قفل خدمات تا تکمیل پروفایل.
	 *
	 * خواستهٔ کارفرما: «اگر کسی اطلاعات پر کرد یعنی پروفایل تکمیل شده،
	 * بتونه وارد کارت‌ها بشه — چه اینایی که الان هست چه در آینده میاد».
	 *
	 * 🔴 درس ۱۲۰: بستن کارت کافی نیست؛ آدرس مستقیم (?fac=1 · ?reg=1) هم
	 * باید بسته شود، وگرنه با تایپ دستی آدرس باز می‌شد.
	 * هر کسی که پروفایلش ناقص است به صفحهٔ پروفایل می‌رود، نه به خدمت.
	 */
	$pz_gate = ! function_exists( 'pz_gate_ok' ) || pz_gate_ok( $reg );

		if ( isset( $_GET['profile'] ) ) {
			$view = 'myinfo';
		} elseif ( ! $pz_gate
		           && ( isset( $_GET['fac'] ) || isset( $_GET['oly'] ) || isset( $_GET['futsal'] ) || isset( $_GET['loan'] ) || isset( $_GET['reg'] )
		                || ! empty( $_POST['pz_fac_step'] ) || ! empty( $_POST['pz_oly_step'] ) || ! empty( $_POST['pz_futsal_step'] ) || ! empty( $_POST['pz_futsal_save'] ) ) ) {
			/* 🔒 پروفایل ناقص → همان صفحهٔ پروفایل با پیام راهنما */
			$view               = 'myinfo';
			$GLOBALS['pz_gate_hit'] = true;
		} elseif ( ( isset( $_GET['fac'] ) || ! empty( $_POST['pz_fac_step'] ) || ! empty( $GLOBALS['pz_fac_err'] ) )
		           && ( ! function_exists( 'pz_people_can_fac' ) || pz_people_can_fac( $reg->nid ) ) ) {
			/* 🏨 ۴.۰.۰ — نظرسنجی اماکن · ۵.۰.۰ فهرست مجاز جدا */
			$view = 'fac';
		} elseif ( ( isset( $_GET['oly'] ) || ! empty( $_POST['pz_oly_step'] ) || ! empty( $GLOBALS['pz_oly_err'] ) )
		           && function_exists( 'pz_people_can_oly' ) && pz_people_can_oly( $reg->nid ) ) {
			/* 🏆 ۶.۱۶.۰ — نظرسنجی برگزاری دومین المپیاد بانوان */
			$view = 'oly';
		} elseif ( ( isset( $_GET['futsal'] ) || ! empty( $_POST['pz_futsal_step'] ) || ! empty( $_POST['pz_futsal_save'] ) || ! empty( $GLOBALS['pz_futsal_err'] ) )
		           && function_exists( 'pz_people_can_futsal' ) && pz_people_can_futsal( $reg->nid ) ) {
			/* 🏆 نظرسنجی سومین دوره المپیاد فوتسال آقایان */
			$view = 'futsal';
		} elseif ( ( isset( $_GET['insconf'] ) || ! empty( $_POST['pz_insconf_save'] ) )
		           && function_exists( 'pz_insconf_current_can_participate' )
		           && pz_insconf_current_can_participate() ) {
			/* 🛡️ ۶.۱۹.۱۶ — مسیر ناشناس برای افراد خارج از فهرست مجاز */
			$view = 'insconf';
		} elseif ( isset( $_GET['loan'] )
		           && function_exists( 'pz_loan_can_see' ) && pz_loan_can_see( $reg->nid ) ) {
			/* 💳 ۶.۱۶.۷ — تسهیلات و وام رفاهی کارکنان */
			$view = 'loan';
		} elseif ( isset( $_GET['reg'] )
	           && ( ! function_exists( 'pz_people_can_car' ) || pz_people_can_car( $reg->nid ) ) ) {
		/* 🚗 ۳.۸۱.۰ — اگر ثبت‌نام خودرو بسته باشد:
		   کسی که هنوز چیزی ثبت نکرده، وارد فرم نمی‌شود؛
		   ولی کسی که پرونده دارد می‌تواند پروندهٔ خودش را ببیند. */
		$pz_open  = ! function_exists( 'pz_car_reg_open' ) || pz_car_reg_open();
		$pz_has   = $prog && ( (int) $prog['percent'] > 0 || $reg->status === 'done' );
		$view     = ( $pz_open || $pz_has ) ? 'form' : 'profile';
	} else {
		$view = 'profile';
	}
}
?>

<main class="page">
	<div class="container pz-hr-wrap pzc-wrap">

		<?php /* ══════════ سربرگ سامانه — مثل ارزیابی ══════════ */ ?>
		<div class="pz-hr-top reveal">
			<div>
				<h1><?php echo esc_html( pz_car_opt( 'title', 'سامانه خدمات کارکنان سازمان' ) ); ?></h1>
				<?php /* نسخه ۳.۲۴.۰ — سربرگ دربارهٔ پروفایل است.
				        وضعیت ثبت‌نام خودرو در کارت «خدمات من» پایین می‌آید. */ ?>
				<?php if ( $logged && $reg ) :
					$pp_top = function_exists( 'pz_car_profile_progress' )
						? pz_car_profile_progress( $reg ) : [ 'done' => true, 'percent' => 100 ];
					?>
					<p class="pz-hr-period" <?php if ($view === 'loan') echo 'hidden'; ?>>
						<?php if ( $view === 'loan' && function_exists( 'pz_loan_current_info' ) ) :
							$pz_l_top = pz_loan_current_info();
							?>
							تسهیلات و وام رفاهی کارکنان · <b><?php echo esc_html( $pz_l_top['subtitle'] ); ?></b>
						<?php elseif ( ! empty( $pp_top['done'] ) ) : ?>
							خوش آمدید
						<?php else : ?>
							پروفایل: <b><?php echo esc_html( pz_car_fa_num(
								$pp_top['percent'] ) ); ?>٪ تکمیل شده</b>
						<?php endif; ?>
					</p>
				<?php endif; ?>
			</div>

			<?php if ( $logged && $reg ) { pz_car_header_box( $reg ); } ?>
		</div>

		<?php if ( ! $on ) : ?>

			<div class="pz-hr-card pzc-closed reveal">
				<div class="pz-hr-icon"><?php echo pz_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<h2>سامانه موقتاً بسته است</h2>
				<p class="pzc-dim">در حال حاضر امکان ثبت‌نام وجود ندارد. لطفاً بعداً مراجعه کنید.</p>
			</div>

		<?php elseif ( $view === 'login' ) : ?>

			<?php pz_car_view_login(); ?>

		<?php elseif ( $view === 'profile' ) : ?>

			<?php pz_car_view_profile( $reg, $prog ); ?>

		<?php elseif ( $view === 'myinfo' ) : ?>

			<?php pz_car_view_myinfo( $reg ); ?>

			<?php elseif ( $view === 'fac' ) : ?>

				<?php
				/* 🏨 ۴.۰.۰ — نظرسنجی اماکن (دو مرحله + پیام پایانی) */
				if ( function_exists( 'pz_fac_view' ) ) {
					pz_fac_view( $reg );
				}
				?>

			<?php elseif ( $view === 'oly' ) : ?>

				<?php
				/* 🏆 ۶.۱۶.۰ — نظرسنجی برگزاری دومین المپیاد بانوان */
				if ( function_exists( 'pz_oly_view' ) ) {
					pz_oly_view( $reg );
				}
				?>

			<?php elseif ( $view === 'futsal' ) : ?>

				<?php if ( function_exists( 'pz_futsal_view' ) ) pz_futsal_view( $reg ); ?>

			<?php elseif ( $view === 'insconf' ) : ?>

				<?php if ( function_exists( 'pz_insconf_view' ) ) pz_insconf_view( $reg ); ?>

			<?php elseif ( $view === 'loan' ) : ?>

				<?php
				/* 💳 ۶.۱۶.۷ — تسهیلات و وام رفاهی کارکنان */
				if ( function_exists( 'pz_loan_panel_view' ) ) {
					pz_loan_panel_view( $reg );
				}
				?>

			<?php else : ?>

			<?php pz_car_view_form( $reg, $prog ); ?>

		<?php endif; ?>

	</div>
</main>

<?php
/* 🔴 نسخه ۳.۲۴.۰ — صدا زدن تکراری برداشته شد.
   هشدار از داخل pz_car_view_profile() رسم می‌شود، یعنی فقط
   در صفحهٔ نخست. اینجا هم بود → در فرم و صفحهٔ پروفایل هم
   ظاهر می‌شد و دو بار در صفحهٔ اول.

   خواستهٔ کارفرما: «قرار شد فقط تو بخش اصلی یعنی صفحه اصلی
   بیاد خطا نه جای دیگه» */

get_footer();
