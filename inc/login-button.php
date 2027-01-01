<?php
/**
 * دکمهٔ «ورود کارکنان» در نوار بالای سایت — نسخه ۳.۲۸.۰
 *
 * خواستهٔ کارفرما:
 *   «برای ورود کارکنان سازمان به پنل یه گزینه ورود به منوی اصلی
 *    اضافه کنیم، بعد از حالت روشن و تاریک باشه بهتره،
 *    یه چیز خیلی قشنگ و رسمی باشه»
 *
 * تصمیم‌های تأییدشدهٔ کارفرما:
 *   مقصد   : سامانه خدمات کارکنان  (/panel)
 *   هوشمند : اگر وارد شده باشد → «کارتابل من» + نقطهٔ سبز زنده
 *   ظاهر   : ترکیب هر سه پیشنهاد — قاب شیشه‌ای + حاشیهٔ فیروزه‌ای
 *            که با نزدیک شدن موس با گرادیانت برند پر می‌شود
 *   موبایل : در نوار بالا می‌ماند (کمی کوچک‌تر)
 *
 * 🔧 همه‌چیز از سفارشی‌ساز قابل تغییر است:
 *    نمایش/عدم نمایش · متن هر دو حالت · نشانی · نمایش روی موبایل
 *    (قانون کارفرما: «تنظیمات براش بزاری تا هرچیزی خواست بتونه تغییر بده»)
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══  🏛 ارم دایره‌ای رفاه‌یار در هدر — نسخه ۶.۱۸.۷.۴
	   خواستهٔ کارفرما: «همین ارم رفاه‌یار بیاد — اون بالا کل سایت، برش‌گرد،
	   بدون کادر». همه‌چیز قابل تغییر؛ با برداشتن تیک، لوگوی افقی قبلی برمی‌گردد. ═══ */

/**
 * نشانی مقصد دکمه
 *
 * اگر کارفرما در سفارشی‌ساز چیزی ننوشته باشد، خودکار
 * آدرس سامانهٔ خدمات کارکنان (/panel) استفاده می‌شود —
 * حتی اگر بعداً نشانی آن صفحه در تنظیمات خودرو عوض شود.
 */
function pz_loginbtn_url() {

	$custom = trim( (string) pz_get( 'pz_loginbtn_url', '' ) );
	if ( $custom !== '' ) {
		return esc_url_raw( $custom );
	}

	if ( function_exists( 'pz_car_page_url' ) ) {
		return pz_car_page_url();
	}

	return home_url( '/panel/' );
}

/**
 * آیا کارمند همین الان وارد سامانه است؟
 *
 * ⚡ عمداً از pz_car_is_logged_in() استفاده می‌شود نه pz_car_reg():
 * اولی فقط کوکی امضاشده را می‌خواند (بدون هیچ پرس‌وجوی دیتابیس)،
 * دومی یک SELECT به دیتابیس می‌زند. این دکمه در «هر صفحهٔ سایت»
 * چاپ می‌شود، پس نباید حتی یک پرس‌وجوی اضافه بسازد.
 */
function pz_loginbtn_is_in() {
	return function_exists( 'pz_car_is_logged_in' ) && pz_car_is_logged_in();
}


/* ═══════════════════════════════════════════════════
 *  ۲) چاپ دکمه
 * ═══════════════════════════════════════════════════ */

function pz_login_button() {

	/* خاموش شده؟
	 *
	 * 🔴 چرا pz_btn_on و نه pz_get؟
	 * pz_get وقتی مقدار false باشد فکر می‌کند «مقدار خراب است»
	 * و پیش‌فرض (true) را برمی‌گرداند — یعنی برداشتن تیک بی‌اثر
	 * می‌شد. pz_btn_on دقیقاً برای همین ساخته شده: اول می‌بیند
	 * کلید در دیتابیس هست یا نه، بعد تصمیم می‌گیرد.
	 */
	if ( ! pz_btn_on( 'pz_loginbtn_on' ) ) {
		return;
	}

	$in    = pz_loginbtn_is_in();
	$text  = $in
		? trim( (string) pz_get( 'pz_loginbtn_text_in', 'کارتابل من' ) )
		: trim( (string) pz_get( 'pz_loginbtn_text', 'ورود کارکنان' ) );
	$text  = $text !== '' ? $text : ( $in ? 'کارتابل من' : 'ورود کارکنان' );

	$cls   = 'pz-loginbtn' . ( $in ? ' is-in' : '' );
	if ( ! pz_btn_on( 'pz_loginbtn_mobile' ) ) {
		$cls .= ' pz-lb-nomob';   /* روی موبایل پنهان */
	}

	$aria  = $in
		? 'ورود به کارتابل من'
		: 'ورود کارکنان به سامانه خدمات';
	?>
	<a class="<?php echo esc_attr( $cls ); ?>"
	   href="<?php echo esc_url( pz_loginbtn_url() ); ?>"
	   aria-label="<?php echo esc_attr( $aria ); ?>"
	   title="<?php echo esc_attr( $aria ); ?>">

		<span class="pz-lb-ic" aria-hidden="true"><?php
			echo pz_icon( $in ? 'user' : 'lock', 13 ); // phpcs:ignore WordPress.Security.EscapeOutput
		?></span>

		<span class="pz-lb-tx"><?php echo esc_html( $text ); ?></span>

		<?php if ( $in ) : ?>
			<span class="pz-lb-dot" aria-hidden="true"></span>
		<?php endif; ?>
	</a>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۳) تنظیمات سفارشی‌ساز — داخل بخش «📌 هدر»
 *
 *  اولویت ۱۵ → بعد از customizer.php (اولویت پیش‌فرض ۱۰)
 *  که بخش pz_header را ساخته است.
 * ═══════════════════════════════════════════════════ */

add_action( 'customize_register', function ( $wp ) {

	/* بخش هدر نیست؟ بی‌صدا رد شو (ضد خطای مرگبار) */
	if ( ! $wp->get_section( 'pz_header' ) ) {
		return;
	}

	/* یادداشت راهنما */
	$wp->add_setting( 'pz_loginbtn_note', [
		'sanitize_callback' => '__return_null',
	] );
	$wp->add_control( new WP_Customize_Control( $wp, 'pz_loginbtn_note', [
		'section'     => 'pz_header',
		'type'        => 'hidden',
		'description' => '<hr style="margin:20px 0 12px">'
			. '<strong style="font-size:14px">🔑 دکمهٔ ورود کارکنان</strong><br>'
			. '<span style="color:#666">دکمه‌ای که کنار کلید شب/روز در نوار بالا دیده می‌شود</span>',
	] ) );

	$toggle = function ( $id, $label, $default, $desc = '' ) use ( $wp ) {
		$wp->add_setting( $id, [
			'default'           => pz_default( $id, $default ),
			'sanitize_callback' => 'wp_validate_boolean',
			'transport'         => 'refresh',
		] );
		$wp->add_control( $id, [
			'label'       => $label,
			'section'     => 'pz_header',
			'type'        => 'checkbox',
			'description' => $desc,
		] );
	};

	$text = function ( $id, $label, $default, $desc = '' ) use ( $wp ) {
		$wp->add_setting( $id, [
			'default'           => pz_default( $id, $default ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		] );
		$wp->add_control( $id, [
			'label'       => $label,
			'section'     => 'pz_header',
			'type'        => 'text',
			'description' => $desc,
		] );
	};

	$toggle( 'pz_loginbtn_on', 'نمایش دکمهٔ ورود', true,
		'اگر تیک را بردارید، دکمه از کل سایت حذف می‌شود.' );

	$text( 'pz_loginbtn_text', 'متن دکمه — قبل از ورود', 'ورود کارکنان' );

	$text( 'pz_loginbtn_text_in', 'متن دکمه — بعد از ورود', 'کارتابل من',
		'وقتی کارمند وارد سامانه شده باشد، این متن با نقطهٔ سبز نشان داده می‌شود.' );

	$text( 'pz_loginbtn_url', 'نشانی دکمه (اختیاری)', '',
		'خالی بگذارید تا خودکار به «سامانه خدمات کارکنان سازمان» برود. '
		. 'برای سامانه خدمات کارکنان رفاه‌یار بنویسید: /hr/' );

	$toggle( 'pz_loginbtn_mobile', 'نمایش روی موبایل', true,
		'اگر تیک را بردارید، دکمه فقط روی رایانه دیده می‌شود.' );

}, 15 );
