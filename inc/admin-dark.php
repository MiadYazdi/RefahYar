<?php
/**
 * 🌙 حالت شب پیشخوان وردپرس — نسخه ۳.۶۲.۰
 *
 * خواستهٔ کارفرما:
 *   «میخوام وردپرسم مشکی بشه، چشمام داره اذیت میشه»
 *   و در پاسخ به پرسش: «حالت شب کامل برای پیشخوان را بساز» (بدون افزونه)
 *
 * چطور کار می‌کند؟
 *   · یک کلید 🌙 / ☀️ کنار نام کاربر، بالای پیشخوان
 *   · با یک کلیک، بدون بارگذاری دوبارهٔ صفحه، همه‌جا تیره می‌شود
 *   · انتخاب هر کاربر در user_meta خودش ذخیره می‌شود؛
 *     پس اگر شما تیره بگذارید، پیشخوان آقای یزدی روشن می‌ماند
 *   · اگر جاوااسکریپت کار نکند، همان کلید یک پیوند امن با nonce است
 *
 * 🔒 هیچ افزونه‌ای لازم نیست و هیچ فایل هستهٔ وردپرس دست نمی‌خورد —
 *    فقط یک شیوه‌نامهٔ CSS روی پیشخوان می‌نشیند.
 *
 * @package RefahYar
 * @since   3.62.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'PZ_DARK_META', 'pz_admin_dark' );


/* ═══════════════════════════════════════════════════
 *  ۱) وضعیت کاربر
 * ═══════════════════════════════════════════════════ */

/**
 * آیا حالت شب برای این کاربر روشن است؟
 *
 * @param int $user_id صفر = کاربر فعلی
 * @return bool
 */
function pz_admin_dark_on( $user_id = 0 ) {

	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	if ( ! $user_id ) return false;

	return (string) get_user_meta( $user_id, PZ_DARK_META, true ) === '1';
}

/**
 * ذخیرهٔ انتخاب کاربر
 */
function pz_admin_dark_set( $on, $user_id = 0 ) {

	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	if ( ! $user_id ) return false;

	if ( $on ) {
		update_user_meta( $user_id, PZ_DARK_META, '1' );
	} else {
		delete_user_meta( $user_id, PZ_DARK_META );
	}

	return true;
}


/* ═══════════════════════════════════════════════════
 *  ۲) کلاس روی <body> پیشخوان
 * ═══════════════════════════════════════════════════ */

add_filter( 'admin_body_class', function ( $classes ) {
	if ( pz_admin_dark_on() ) {
		$classes .= ' pz-dark-admin';
	}
	return $classes;
} );


/* ═══════════════════════════════════════════════════
 *  ۳) شیوه‌نامه و اسکریپت
 *
 *  ⚠️ شیوه‌نامه همیشه بارگذاری می‌شود (نه فقط وقتی تیره است)
 *     تا کلید بتواند بدون بارگذاری دوبارهٔ صفحه کار کند.
 *     همهٔ قاعده‌ها زیر body.pz-dark-admin هستند، پس در حالت
 *     روشن هیچ اثری ندارند.
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_enqueue_scripts', function () {

	if ( ! is_user_logged_in() ) return;

	$css = get_template_directory() . '/assets/css/admin-dark.css';

	wp_enqueue_style(
		'pz-admin-dark',
		get_template_directory_uri() . '/assets/css/admin-dark.css',
		[],
		file_exists( $css ) ? filemtime( $css ) : PZ_VERSION
	);

	wp_add_inline_script( 'jquery-core', pz_admin_dark_js(), 'after' );
}, 99 );

/**
 * جاوااسکریپت کلید — کوچک و بدون وابستگی
 */
function pz_admin_dark_js() {

	$nonce = wp_create_nonce( 'pz_admin_dark' );
	$ajax  = admin_url( 'admin-ajax.php' );

	return <<<JS
( function () {
	function pzDarkToggle( e ) {
		if ( e ) e.preventDefault();
		var on = ! document.body.classList.contains( 'pz-dark-admin' );
		document.body.classList.toggle( 'pz-dark-admin', on );
		pzDarkLabel( on );
		var f = new FormData();
		f.append( 'action', 'pz_admin_dark' );
		f.append( 'on', on ? '1' : '0' );
		f.append( '_wpnonce', '{$nonce}' );
		fetch( '{$ajax}', { method: 'POST', body: f, credentials: 'same-origin' } );
	}
	function pzDarkLabel( on ) {
		var a = document.querySelector( '#wp-admin-bar-pz-dark-toggle a' );
		if ( a ) a.innerHTML = on ? '☀️ حالت روز' : '🌙 حالت شب';
	}
	document.addEventListener( 'DOMContentLoaded', function () {
		var a = document.querySelector( '#wp-admin-bar-pz-dark-toggle a' );
		if ( a ) a.addEventListener( 'click', pzDarkToggle );
		pzDarkLabel( document.body.classList.contains( 'pz-dark-admin' ) );
	} );
} )();
JS;
}


/* ═══════════════════════════════════════════════════
 *  ۴) کلید در نوار بالای پیشخوان
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_bar_menu', function ( $bar ) {

	if ( ! is_user_logged_in() || ! is_admin() ) return;

	$on = pz_admin_dark_on();

	$bar->add_node( [
		'id'    => 'pz-dark-toggle',
		'title' => $on ? '☀️ حالت روز' : '🌙 حالت شب',
		/* اگر جاوااسکریپت نبود، همین پیوند کار را انجام می‌دهد */
		'href'  => wp_nonce_url(
			add_query_arg( 'pz_dark', $on ? '0' : '1' ),
			'pz_admin_dark'
		),
		'meta'  => [
			'title' => 'تیره / روشن کردن پیشخوان — فقط برای حساب خودتان',
		],
	] );
}, 900 );

/* راه بدون جاوااسکریپت */
add_action( 'admin_init', function () {

	if ( ! isset( $_GET['pz_dark'] ) ) return;
	if ( ! is_user_logged_in() ) return;

	if ( ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'pz_admin_dark' ) ) return;

	pz_admin_dark_set( $_GET['pz_dark'] === '1' );

	wp_safe_redirect( remove_query_arg( [ 'pz_dark', '_wpnonce' ] ) );
	exit;
} );

/* ذخیره با AJAX */
add_action( 'wp_ajax_pz_admin_dark', function () {

	check_ajax_referer( 'pz_admin_dark' );

	pz_admin_dark_set( ( $_POST['on'] ?? '' ) === '1' );

	wp_send_json_success( [ 'dark' => pz_admin_dark_on() ? 1 : 0 ] );
} );


/* ═══════════════════════════════════════════════════
 *  ۵) گزینه در صفحهٔ نمایهٔ کاربر
 *     (برای کسی که نوار بالا را نمی‌بیند)
 * ═══════════════════════════════════════════════════ */

add_action( 'show_user_profile', 'pz_admin_dark_profile_field' );
add_action( 'edit_user_profile', 'pz_admin_dark_profile_field' );

function pz_admin_dark_profile_field( $user ) {
	?>
	<h2>🌙 حالت شب پیشخوان</h2>
	<table class="form-table"><tr>
		<th><label for="pz_admin_dark">پیشخوان تیره</label></th>
		<td>
			<label>
				<input type="checkbox" name="pz_admin_dark" id="pz_admin_dark" value="1"
					<?php checked( pz_admin_dark_on( $user->ID ) ); ?>>
				پیشخوان برای من تیره باشد (چشم‌نوازتر در شب)
			</label>
			<p class="description">این تنظیم فقط روی حساب خودتان اثر دارد.
				می‌توانید از کلید 🌙 بالای صفحه هم همین کار را بکنید.</p>
		</td>
	</tr></table>
	<?php
}

add_action( 'personal_options_update', 'pz_admin_dark_profile_save' );
add_action( 'edit_user_profile_update', 'pz_admin_dark_profile_save' );

function pz_admin_dark_profile_save( $user_id ) {
	if ( ! current_user_can( 'edit_user', $user_id ) ) return;
	pz_admin_dark_set( ! empty( $_POST['pz_admin_dark'] ), $user_id );
}
