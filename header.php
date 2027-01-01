<?php
/**
 * سربرگ قالب رفاه‌یار
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // 🔒 جلوگیری از اجرای مستقیم فایل — نسخه ۶.۸.۰
}

?>
<!DOCTYPE html>
<?php /* 🎬 نسخه ۳.۳۲.۰ — data-anim="force" یعنی کارفرما خواسته
        انیمیشن‌ها حتی با تنظیم «کاهش حرکت» سیستم اجرا شوند. */ ?>
<?php
/* 🌓 نسخه ۶.۸.۲ — پوستهٔ پیش‌فرض از تنظیم خوانده می‌شود، نه مقدار ثابت.
 *
 * 🔴 ایرادی که در کد صفحهٔ سایت زنده دیده شد:
 *   اینجا همیشه data-theme="dark" چاپ می‌شد، ولی تنظیم کارفرما
 *   (سفارشی‌سازی ← رنگ‌ها ← حالت پیش‌فرض سایت) روی «روز» بود.
 *   اسکریپت داخل <head> بلافاصله آن را درست می‌کرد، پس کاربر عادی
 *   چیزی نمی‌دید — اما:
 *     · کسی که جاوااسکریپت خاموش دارد، سایت را برخلاف تنظیم، تیره می‌دید
 *     · خزندهٔ گوگل و ابزارهای اسکرین‌شات هم همان نسخهٔ تیره را می‌گرفتند
 *
 * ⚠️ فقط دو مقدار مجاز است؛ هر چیز دیگری به dark برمی‌گردد تا
 *    صفت HTML با مقدار بی‌معنی پر نشود.
 */
$pz_theme = function_exists( 'pz_get' ) ? pz_get( 'pz_default_theme' ) : 'dark';
if ( ! in_array( $pz_theme, [ 'light', 'dark' ], true ) ) {
	$pz_theme = 'dark';
}
?>
<html <?php language_attributes(); ?> data-theme="<?php echo esc_attr( $pz_theme ); ?>"
      data-anim="<?php echo pz_btn_on( 'pz_anim_force' ) ? 'force' : 'auto'; ?>">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="profile" href="https://gmpg.org/xfn/11">
<?php wp_head(); ?>
<?php /* 🛟 نگهبان استایل — نسخه ۳.۷۷.۰
 *
 * متن کارفرما: «بعضی اوقات رفرش می‌کنم این‌جوری می‌شه» (صفحهٔ بی‌قالب).
 *
 * چرا پیش می‌آید؟ گاهی فایل CSS از هاست نمی‌رسد (شلوغی سرور · قطع
 * لحظه‌ای شبکه · فایروال هاست). آن وقت مرورگر صفحه را **بدون هیچ
 * قالبی** نشان می‌دهد — متن لخت و عکس‌های بزرگ.
 *
 * این نگهبان بعد از بارگذاری چک می‌کند که استایل واقعاً اعمال شده
 * یا نه؛ اگر نشده بود، **یک بار** خودش دوباره می‌گیردش.
 *
 * چطور تشخیص می‌دهد؟ یک عنصر نامرئی می‌سازد که فقط main.css به آن
 * شکل می‌دهد. اگر شکل نگرفته باشد، یعنی CSS نیامده است.
 *
 * ⚠️ فقط یک بار تلاش می‌کند (حلقهٔ بی‌پایان نسازد) و اگر باز هم
 * نشد، هیچ کاری نمی‌کند — بدتر از این نمی‌شود.
 */ ?>
<script id="pz-css-guard">
(function () {
	if ( ! window.getComputedStyle || ! document.head ) return;

	var LINK = document.querySelector( 'link#pz-main-css' ) ||
	           document.querySelector( 'link[href*="css/main.css"]' );
	if ( ! LINK ) return;

	var tried = false;

	function styledOk() {
		var probe = document.createElement( 'div' );
		probe.className = 'pz-css-probe';
		/* 🔴 اینجا هیچ سبک درون‌خطیِ position نمی‌گذاریم!
		   اولین بار نوشته بودم position:absolute و چون سبک درون‌خطی
		   بر قاعدهٔ CSS غالب است، نگهبان **همیشه** فکر می‌کرد استایل
		   نیامده و بی‌جهت دوباره می‌گرفت. (آزمون مرورگر همین را نشان داد.) */
		probe.style.cssText = 'left:-9999px;top:-9999px;width:0;height:0;overflow:hidden';
		document.body.appendChild( probe );
		var ok = getComputedStyle( probe ).position === 'fixed';
		probe.parentNode.removeChild( probe );
		return ok;
	}

	function rescue() {
		if ( tried ) return;
		tried = true;

		var fresh = document.createElement( 'link' );
		fresh.rel  = 'stylesheet';
		fresh.href = LINK.getAttribute( 'href' ).split( '?' )[0] + '?pzfix=' + Date.now();
		document.head.appendChild( fresh );
	}

	function check() {
		if ( ! document.body ) return;
		if ( ! styledOk() ) rescue();
	}

	if ( document.readyState === 'complete' ) {
		check();
	} else {
		window.addEventListener( 'load', check );
	}
	/* اگر load دیر بیاید، ۳ ثانیه بعد هم یک بار چک می‌کنیم */
	setTimeout( check, 3000 );
})();
</script>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php /* 🐛 کار ۱۳ — نسخه ۳.۳۰.۰
        قبلاً pz_get بود. برای تیک‌ها غلط است: وقتی کارفرما تیک را
        برمی‌دارد مقدار false ذخیره می‌شود، ولی pz_get آن را «مقدار
        خراب» می‌فهمد و پیش‌فرض (روشن) را برمی‌گرداند — یعنی خاموش
        کردن هاله بی‌اثر بود. pz_btn_on دقیقاً برای همین ساخته شده. */ ?>
<?php if ( pz_btn_on( 'pz_aurora_on' ) ) : ?>
<div class="aurora" aria-hidden="true">
	<div class="orbit o1"><span class="glow"></span></div>
	<div class="orbit o2"><span class="glow"></span></div>
	<div class="orbit o3"><span class="glow"></span></div>
</div>
<?php endif; ?>

<header class="site-header" id="hdr">

	<div class="hdr-top">

		<?php /* ستون یک — نسخه ۳.۲۸.۰
		        خواستهٔ کارفرما: دکمهٔ ورود «بعد از حالت روشن و تاریک» باشد.
		        پس کلید شب/روز و دکمهٔ ورود کنار هم در یک قاب می‌نشینند. */ ?>
		<div class="hdr-left">
			<button class="theme-toggle" id="themeBtn" aria-label="<?php esc_attr_e( 'تغییر حالت شب و روز', 'refahyar' ); ?>">
				<span class="ic moon"><?php echo esc_html( pz_hf_icon( 'hdr_moon' ) ); ?></span>
				<span class="ic sun"><?php echo esc_html( pz_hf_icon( 'hdr_sun' ) ); ?></span>
				<span class="knob"></span>
			</button>

			<?php if ( function_exists( 'pz_login_button' ) ) pz_login_button(); ?>
		</div>

		<nav class="hdr-nav" aria-label="<?php esc_attr_e( 'منوی اصلی', 'refahyar' ); ?>">
			<?php pz_nav( 'primary' ); ?>
		</nav>

		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<?php pz_logo( 'horizontal', 46 ); ?>
		</a>
	</div>

	<div class="hdr-sub">
		<nav aria-label="<?php esc_attr_e( 'منوی فرعی', 'refahyar' ); ?>" style="display:contents">
			<?php pz_nav( 'secondary' ); ?>
		</nav>
		<?php if ( $phone = pz_get( 'pz_phone' ) ) : ?>
			<span class="phone"><?php echo pz_phone_icon_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span><?php echo esc_html( $phone ); ?></span></span>
		<?php endif; ?>
	</div>

</header>
