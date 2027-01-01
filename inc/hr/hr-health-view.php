<?php
/**
 * 🩺 صفحهٔ وضعیت سامانه در کارتابل — نسخه ۴.۵.۰
 *
 * مسیر: /hr/?view=status      (فقط مدیرعامل)
 *       /hr/?view=status&run=1  بررسی دوبارهٔ همین لحظه
 *
 * خواستهٔ کارفرما (۱۲ مهر ۱۴۰۵):
 *   «کارت‌های سبز/زرد/قرمز: فضای دیسک · حجم دیتابیس · تعداد ردیف هر سامانه ·
 *    روزهای مانده تا انقضای SSL · خطاهای PHP · آدرس نبض»
 *
 * @package RefahYar
 * @since   4.5.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) دسترسی — مثل «نظرسنجی اماکن» فقط مدیرعامل
 * ═══════════════════════════════════════════════════ */

function pz_hr_can_see_health() {
	if ( ! function_exists( 'pz_hr_current' ) ) return false;
	if ( function_exists( 'pz_hr_opt' ) && ! pz_hr_opt( 'health_see_ceo' ) ) return false;
	$me = pz_hr_current();
	return (bool) ( $me && ( $me['role'] ?? '' ) === 'ceo' );
}


/* ═══════════════════════════════════════════════════
 *  ۲) کمک‌کننده‌های نمایش
 * ═══════════════════════════════════════════════════ */

/** رنگ و نشان هر حالت */
function pz_hr_health_face( $state ) {
	$map = [
		'ok'   => [ '●', 'سالم',      '#2e9e5b' ],
		'warn' => [ '●', 'هشدار',     '#e8930c' ],
		'bad'  => [ '●', 'مشکل جدی',  '#d93025' ],
		'off'  => [ '○', 'بررسی نشد', '#8a98a8' ],
	];
	return $map[ $state ] ?? $map['off'];
}

/** زمان شمسی خوانا */
function pz_hr_health_when( $ts ) {

	if ( ! $ts ) return '—';

	$ts += (int) ( get_option( 'gmt_offset', 0 ) * HOUR_IN_SECONDS );

	$d = gmdate( 'Y-m-d', $ts );
	$t = gmdate( 'H:i', $ts );

	$fa = function_exists( 'pz_fac_to_jalali' ) ? pz_fac_to_jalali( $d ) : $d;
	$fa = function_exists( 'pz_fac_digits' ) ? pz_fac_digits( $fa ) : $fa;
	$t  = function_exists( 'pz_fac_digits' ) ? pz_fac_digits( $t ) : $t;

	return $fa . ' · ساعت ' . $t;
}


/* ═══════════════════════════════════════════════════
 *  ۳) کارت کارتابل
 * ═══════════════════════════════════════════════════ */

function pz_hr_health_card() {

	if ( ! pz_hr_can_see_health() ) return;

	$snap  = pz_health_last( 6 * HOUR_IN_SECONDS );
	$state = $snap['state'] ?? 'off';
	$face  = pz_hr_health_face( $state );

	$bad = 0; $warn = 0;
	foreach ( ( $snap['items'] ?? [] ) as $i ) {
		if ( ( $i['state'] ?? '' ) === 'bad' )  $bad++;
		if ( ( $i['state'] ?? '' ) === 'warn' ) $warn++;
	}
	?>
	<a class="pz-hr-repbanner health reveal" href="<?php
		echo esc_url( add_query_arg( 'view', 'status', pz_hr_page_url() ) ); ?>">
		<span class="ic"><?php echo pz_icon( 'shield', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<span class="tx">
			<b>وضعیت سامانه</b>
			<em><?php
				if ( $bad ) {
					printf( '🔴 %s مورد نیاز رسیدگی فوری', esc_html( pz_health_fa( $bad ) ) );
				} elseif ( $warn ) {
					printf( '🟡 %s هشدار', esc_html( pz_health_fa( $warn ) ) );
				} else {
					echo 'همه‌چیز سالم است · آخرین بررسی: '
						. esc_html( pz_hr_health_when( $snap['t'] ?? 0 ) );
				}
			?></em>
		</span>
		<span class="go" style="background:<?php echo esc_attr( $face[2] ); ?>">
			<?php echo esc_html( $face[1] ); ?>
		</span>
	</a>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۴) صفحهٔ وضعیت
 * ═══════════════════════════════════════════════════ */

function pz_hr_view_health() {

	if ( ! pz_hr_can_see_health() ) {
		?>
		<div class="pz-hr-card reveal">
			<div class="pz-hr-icon"><?php echo pz_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<h2>دسترسی ندارید</h2>
			<p class="pz-hr-sub">صفحهٔ «وضعیت سامانه» فقط برای مدیرعامل است.</p>
		</div>
		<?php
		return;
	}

	/* بررسی دوباره — فقط با نشانهٔ امنیتی */
	// phpcs:ignore WordPress.Security.NonceVerification
	$run = isset( $_GET['run'] ) && $_GET['run'] === '1';
	if ( $run && check_admin_referer( 'pz_health_run' ) ) {
		pz_health_ssl_days( true );   // گواهی را هم تازه می‌کند
		$snap = pz_health_run();
	} else {
		$snap = pz_health_last( HOUR_IN_SECONDS );
	}

	$items  = $snap['items']  ?? [];
	$counts = $snap['counts'] ?? [];
	$state  = $snap['state']  ?? 'off';
	$face   = pz_hr_health_face( $state );
	$url    = pz_hr_page_url();

	/* 🔙 قاعدهٔ ناوبری ۳.۹۸.۰ — «بالا = بازگشت به فهرست · پایین = کارتابل».
	   این صفحه فهرستِ بالادستی ندارد، و خودِ page-hr.php پایین صفحه دکمهٔ
	   «بازگشت به کارتابل» می‌گذارد؛ پس دکمهٔ بالا حذف شد تا دو دکمهٔ
	   یک‌شکل و تکراری نداشته باشیم (آزمون زنده نشان داد تکراری است). */
	?>

	<div class="pz-hr-card reveal pzhh-wrap">

		<div class="pzhh-top">
			<div>
				<h2 style="margin:0">وضعیت سامانه</h2>
				<p class="pz-hr-sub" style="margin:4px 0 0">
					آخرین بررسی: <?php echo esc_html( pz_hr_health_when( $snap['t'] ?? 0 ) ); ?>
				</p>
			</div>
			<span class="pzhh-badge" style="--c:<?php echo esc_attr( $face[2] ); ?>">
				<?php echo esc_html( $face[1] ); ?>
			</span>
		</div>

		<div class="pzhh-grid">
			<?php foreach ( $items as $i ) :
				$f = pz_hr_health_face( $i['state'] ); ?>
				<div class="pzhh-item" style="--c:<?php echo esc_attr( $f[2] ); ?>">
					<span class="pzhh-dot"><?php echo esc_html( $f[0] ); ?></span>
					<span class="pzhh-tx">
						<b><?php echo esc_html( $i['label'] ); ?></b>
						<?php /* 🐛 ۴.۵.۰ — نشانهٔ RLM: متن‌هایی که با عدد لاتین
						        شروع می‌شوند (۱۸.۷ گیگابایت …) در قاب راست‌به‌چپ
						        جابه‌جا نمایش داده می‌شدند. */ ?>
						<em><?php echo esc_html( "\u{200F}" . $i['text'] ); ?></em>
					</span>
				</div>
			<?php endforeach; ?>
		</div>

		<?php /* 💾 ۶.۰.۰ — وضعیت پشتیبان دیتابیس، همین‌جا جلوی چشم.
		        کارفرما: «پشتیبان‌گیری؟ کل دیتابیس وردپرس.» */ ?>
		<?php if ( function_exists( 'pz_bk_state' ) ) :
			$bk_st  = pz_bk_state();
			$bk_lst = pz_bk_last();
			$bk_age = pz_bk_age_days();
			$bk_f   = [
				'ok'   => [ '🟢', '#2e9e5b' ],
				'warn' => [ '🟡', '#d8a419' ],
				'bad'  => [ '🔴', '#d93025' ],
				'off'  => [ '⚪', '#8a9aa3' ],
			][ $bk_st ];
			$bk_tx = 'خاموش است';
			if ( $bk_st !== 'off' ) {
				$bk_tx = $bk_age === null
					? 'هنوز هیچ پشتیبانی گرفته نشده'
					: ( $bk_age === 0 ? 'امروز گرفته شد'
						: pz_health_fa( $bk_age ) . ' روز پیش' );
				if ( ! empty( $bk_lst['size'] ) ) {
					$bk_tx .= ' · ' . pz_bk_size_fa( (int) $bk_lst['size'] );
				}
			}
			?>
			<h3 class="pzhh-h3">پشتیبان دیتابیس</h3>
			<div class="pzhh-grid">
				<div class="pzhh-item" style="--c:<?php echo esc_attr( $bk_f[1] ); ?>">
					<span class="pzhh-dot"><?php echo esc_html( $bk_f[0] ); ?></span>
					<span class="pzhh-tx">
						<b>آخرین پشتیبان کل دیتابیس</b>
						<em><?php echo esc_html( "\u{200F}" . $bk_tx ); ?></em>
					</span>
				</div>
			</div>
			<?php if ( $bk_st === 'bad' ) : ?>
				<p class="pz-hr-sub pzhh-warn" dir="rtl">
					🔴 بیش از <?php echo esc_html( pz_health_fa( PZ_BK_WARN ) ); ?> روز
					پشتیبان تازه گرفته نشده — در پیشخوان:
					<b>تنظیمات رفاه‌یار ← 💾 پشتیبان دیتابیس</b>
				</p>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( $counts ) : ?>
			<h3 class="pzhh-h3">شمار داده‌های هر سامانه</h3>
			<div class="pzhh-counts">
				<?php foreach ( $counts as $label => $n ) : ?>
					<div class="pzhh-cnt">
						<b><?php echo esc_html( pz_health_fa( $n ) ); ?></b>
						<em><?php echo esc_html( $label ); ?></em>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! function_exists( 'pz_hr_opt' ) || pz_hr_opt( 'health_show_url' ) ) : ?>
		<h3 class="pzhh-h3">آدرس نبض بیرونی</h3>
		<?php /* 🐛 ۴.۵.۰ — dir صریح: بندی که با واژهٔ لاتین (HetrixTools)
		        وسطش می‌آید، بدون این صفت خط‌هایش جابه‌جا دیده می‌شد. */ ?>
		<p class="pz-hr-sub" dir="rtl" style="margin-top:0">
			این نشانی را در HetrixTools به‌عنوان یک دیده‌بان تازه بگذارید.
			اگر دیتابیس بخوابد یا جدولی گم شود، همان لحظه در تلگرام خبر می‌دهد.
		</p>
		<?php /* ♿ ۶.۵.۰ — این کادر برچسب نداشت و ابزارهای دسترس‌پذیری
		        (WAVE · axe) آن را ایراد می‌گرفتند. */ ?>
		<input class="pzhh-url" type="text" readonly onclick="this.select()"
			aria-label="نشانی نبض سلامت برای مانیتورینگ" title="نشانی نبض سلامت"
			value="<?php echo esc_attr( pz_health_url() ); ?>">

		<p class="pz-hr-sub pzhh-warn" dir="rtl">کلمهٔ کلیدی (Keyword) در HetrixTools:</p>
		<div class="pzhh-kw" dir="ltr">PZ-HEALTH OK</div>
		<p class="pz-hr-sub pzhh-warn">
			⚠️ این نشانی کلید مخفی دارد — جایی عمومی منتشرش نکنید.
			<?php
			$ping = (int) get_option( 'pz_health_ping', 0 );
			if ( $ping ) {
				echo ' آخرین بازدید نبض: ' . esc_html( pz_hr_health_when( $ping ) );
			} else {
				echo ' هنوز هیچ‌کس این نشانی را صدا نزده است.';
			}
			?>
		</p>
		<?php endif; ?>

		<div class="pzhh-btns">
			<a class="pz-hr-minibtn" href="<?php
				echo esc_url( wp_nonce_url(
					add_query_arg( [ 'view' => 'status', 'run' => '1' ], $url ),
					'pz_health_run' ) ); ?>">🔄 بررسی دوباره همین حالا</a>
		</div>

	</div>

	<?php
	/* قاعدهٔ ناوبری ۳.۹۸.۰ — «پایین = بازگشت به کارتابل» را خودِ
	   page-hr.php برای همهٔ نماها به‌جز dash و chpass می‌گذارد،
	   پس اینجا چیزی اضافه نمی‌کنیم (وگرنه دو دکمه می‌شود). */
}
