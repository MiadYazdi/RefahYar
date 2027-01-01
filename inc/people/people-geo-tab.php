<?php
/**
 * 📍 استان و شهرستان — منبعِ رسمیِ استان/شهرستان (۳۱ استان · ۱۱۱۹ شهرستان از فایلِ کارفرما)
 *
 * ۶.۱۸.۷.۲۹ — از «نظرسنجی اماکن» جدا شد و زیرِ «👥 کارکنان سازمان» نشست.
 *
 * @package RefahYar
 * @since   6.18.7.29
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/**
 * پردازشِ فرمِ «ساختِ دیتابیس و وارد کردنِ دو فایل».
 * @return string پیامِ HTML.
 */
function pz_geo_admin_handle() {
	$msg = '';
	$use_bundle = isset( $_POST['pz_geo_install_bundled'] );
	if ( ! isset( $_POST['pz_geo_install'] ) && ! $use_bundle ) return $msg;
	check_admin_referer( 'pz_geo_install' );
	$pz_p = '';
	$pz_c = '';

	if ( $use_bundle ) {
		$dir = PZ_DIR . '/inc/car/geo-official-files';
		$fp = $dir . '/provinces.sql';
		$fc = $dir . '/cities.sql';
		if ( ! file_exists( $fp ) || ! file_exists( $fc ) ) {
			return '<div class="notice notice-error"><p>فایل‌های منبع داخل قالب پیدا نشدند؛ هیچ جدولی تغییر نکرد.</p></div>';
		}
		$pz_p = (string) file_get_contents( $fp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$pz_c = (string) file_get_contents( $fc ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	} else {
		foreach ( array( 'pz_geo_f_prov' => 'p', 'pz_geo_f_city' => 'c' ) as $field => $which ) {
			if ( empty( $_FILES[ $field ]['tmp_name'] ) || ! is_uploaded_file( $_FILES[ $field ]['tmp_name'] ) ) continue;
			$size = (int) ( $_FILES[ $field ]['size'] ?? 0 );
			$ext = strtolower( pathinfo( (string) ( $_FILES[ $field ]['name'] ?? '' ), PATHINFO_EXTENSION ) );
			if ( $size > 8 * MB_IN_BYTES ) {
				return '<div class="notice notice-error"><p>یکی از فایل‌ها بزرگ‌تر از ۸ مگابایت است؛ هیچ جدولی تغییر نکرد.</p></div>';
			}
			if ( ! in_array( $ext, array( 'sql', 'txt' ), true ) ) {
				return '<div class="notice notice-error"><p>فقط فایل <code>.sql</code> یا <code>.txt</code> پذیرفته می‌شود؛ هیچ جدولی تغییر نکرد.</p></div>';
			}
			$txt = (string) file_get_contents( $_FILES[ $field ]['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( 'p' === $which ) $pz_p = $txt; else $pz_c = $txt;
		}
	}

	if ( '' === trim( $pz_p ) || '' === trim( $pz_c ) ) {
		return '<div class="notice notice-error"><p>هر دو فایل لازم است: یکی استان‌ها و یکی شهرستان‌ها؛ هیچ جدولی تغییر نکرد.</p></div>';
	}
	if ( ! function_exists( 'pz_geo_install_from_files' ) ) {
		return '<div class="notice notice-error"><p>تابع نصب جدول‌های مرتبط بارگذاری نشده است.</p></div>';
	}

	$res = pz_geo_install_from_files( $pz_p, $pz_c, ! $use_bundle && ! empty( $_POST['pz_geo_permanent'] ) );
	if ( ! empty( $res['ok'] ) ) {
		$msg .= '<div class="notice notice-success is-dismissible"><p>✅ ' . esc_html( (string) $res['msg'] ) . '</p></div>';
	} else {
		$msg .= '<div class="notice notice-error"><p>❌ ' . esc_html( (string) $res['msg'] ) . '</p>';
		if ( ! empty( $res['error_lines'] ) ) {
			$msg .= '<ul style="margin:6px 1.2em">';
			foreach ( array_slice( (array) $res['error_lines'], 0, 8 ) as $ln ) $msg .= '<li>' . esc_html( (string) $ln ) . '</li>';
			$msg .= '</ul>';
		}
		$msg .= '</div>';
	}
	return $msg;
}


/**
 * برگهٔ «📍 استان و شهرستان» — دو فایل، یک دکمه، برای همیشه.
 */
function pz_geo_admin_panel() {
	echo pz_geo_admin_handle(); // phpcs:ignore WordPress.Security.EscapeOutput
?>
		<?php /* ═══════════════════════════════════════════════════════════════
		        ۶.۱۸.۷.۲۸ — «📍 استان و شهرستان»: ساده‌ترین راه.
		        دو فایل را انتخاب می‌کنی، یک دکمه می‌زنی، دیتابیس ساخته می‌شود و
		        همان دو فایل **برای همیشه** داخل قالب می‌مانند. هیچ تنظیمِ دیگری لازم نیست.
		        ═══════════════════════════════════════════════════════════════ */ ?>
		<div class="card" style="padding:16px 18px;margin:0 0 26px;max-width:900px">
			<h2 style="margin:0 0 6px;font-size:17px">📍 استان و شهرستان</h2>
			<?php
			$pz_ok_n   = 0;
			$pz_inst   = get_option( 'pz_geo_installed_at', '' );
			if ( function_exists( 'pz_geo_counts' ) ) {
				$pz_cc   = pz_geo_counts();
				$pz_ok_n = (int) $pz_cc['cities'];
			}
			?>
			<p style="margin:0 0 14px;font-size:13px;color:#50575e;line-height:1.9">
				دیتابیس الان: <b><?php echo esc_html( (string) ( function_exists( 'pz_geo_provinces' ) ? count( pz_geo_provinces() ) : 0 ) ); ?> استان</b>
				و <b><?php echo esc_html( (string) $pz_ok_n ); ?> شهرستان</b>
				<?php if ( $pz_inst ) : ?>
					— آخرین ساخت: <?php echo esc_html( ( function_exists( 'pz_fac_to_jalali' ) ? pz_fac_to_jalali( (string) $pz_inst ) : substr( (string) $pz_inst, 0, 10 ) ) ); ?>
				<?php endif; ?>
			</p>
			<div class="notice notice-warning inline"><p>
				نسخهٔ تازه، استان‌ها و شهرستان‌ها را در <b>دو جدول جداگانه</b> نگه می‌دارد و با شناسهٔ <code>province_id</code> به هم وصل می‌کند.
				جدول قدیمی <code>wp_pz_geo</code> حذف یا بازنویسی نمی‌شود. پیش از واردکردن، از کل دیتابیس Export بگیرید.
			</p></div>

			<form method="post" enctype="multipart/form-data">
				<?php wp_nonce_field( 'pz_geo_install' ); ?>
				<table class="form-table" style="margin:0">
					<tr>
						<th scope="row" style="width:190px"><label for="pz_geo_f_prov">۱) فایلِ استان‌ها</label></th>
						<td><input type="file" id="pz_geo_f_prov" name="pz_geo_f_prov" accept=".sql,.txt">
							<p class="description" style="margin:4px 0 0">همان فایلی که ستون‌هایش <code>id, name, …</code> است (مثل <code>provinces.sql</code>).</p></td>
					</tr>
					<tr>
						<th scope="row"><label for="pz_geo_f_city">۲) فایلِ شهرستان‌ها</label></th>
						<td><input type="file" id="pz_geo_f_city" name="pz_geo_f_city" accept=".sql,.txt">
							<p class="description" style="margin:4px 0 0">همان فایلی که ستون‌هایش <code>id, name, province_id, …</code> است (مثل <code>cities.sql</code>).</p></td>
					</tr>
					<tr>
						<th scope="row">برای همیشه</th>
						<td><label><input type="checkbox" name="pz_geo_permanent" value="1" checked>
							همین دو فایل داخل قالب ذخیره شوند (پیشنهادی — بعد از این هیچ فایلی لازم نیست)</label></td>
					</tr>
				</table>
				<p style="margin:14px 0 0;display:flex;gap:10px;flex-wrap:wrap">
					<button type="submit" name="pz_geo_install" value="1" class="button button-primary button-hero">
						📥 ساخت/به‌روزرسانی دو جدول از فایل‌های انتخابی
					</button>
					<button type="submit" name="pz_geo_install_bundled" value="1" class="button button-secondary button-hero">
						↔ اتصال از فایل‌های رسمیِ همراه قالب
					</button>
				</p>
			</form>

		</div>


<?php
}
