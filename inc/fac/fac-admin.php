<?php
/**
 * 🏨 نظرسنجی اماکن — صفحهٔ پیشخوان — نسخه ۴.۰.۰
 *
 *  پیشخوان وردپرس ← «نظرسنجی اماکن»
 *    · دکمهٔ «به‌روزرسانی فهرست اماکن از ربات»
 *    · روشن/خاموش کردن سامانه
 *    · نام جدول‌های مبدأ (اگر روزی عوض شد)
 *    · فهرست اماکن کپی‌شده
 *
 * 🔴 یادآوری همیشگی: از دیتابیس ربات فقط خوانده می‌شود.
 *
 * @package RefahYar
 * @since   4.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


add_action( 'admin_menu', function () {

	add_menu_page(
		'نظرسنجی اماکن', 'نظرسنجی اماکن', 'manage_options',
		'pz-fac', 'pz_fac_admin_page', 'dashicons-building', 27
	);
}, 11 );


/** ذخیرهٔ تنظیمات و اجرای هم‌گام‌سازی */
function pz_fac_admin_handle() {

	$msg = '';

	/* ── ذخیرهٔ تنظیمات ── */
	if ( isset( $_POST['pz_fac_save_opt'] ) ) {
		check_admin_referer( 'pz_fac_opt' );

		update_option( 'pz_fac_enabled', empty( $_POST['pz_fac_enabled'] ) ? 0 : 1 );

		$msg .= '<div class="notice notice-success is-dismissible"><p>✅ تنظیمات ذخیره شد.</p></div>';
	}

	/* ── هم‌گام‌سازی ── */
	if ( isset( $_POST['pz_fac_sync'] ) ) {
		check_admin_referer( 'pz_fac_sync' );
		$r = pz_fac_sync();
		$msg .= $r['ok']
			? '<div class="notice notice-success is-dismissible"><p>♻️ ' . esc_html( $r['msg'] ) . '</p></div>'
			: '<div class="notice notice-error"><p>❌ ' . esc_html( $r['msg'] ) . '</p></div>';
	}

	return $msg;
}


function pz_fac_admin_page() {

	if ( ! current_user_can( 'manage_options' ) ) return;

	$msg = pz_fac_admin_handle();

	pz_fac_ready();

	$c      = pz_fac_counts();
	$synced = get_option( 'pz_fac_synced_at', '' );
	$provs  = pz_fac_provinces();
	?>
	<div class="wrap" dir="rtl">
		<h1>🏨 نظرسنجی اماکن</h1>

		<?php echo $msg; // phpcs:ignore WordPress.Security.EscapeOutput ?>

		<div class="notice notice-info" style="padding:12px 16px">
			<p style="margin:0">
				<b>چطور کار می‌کند؟</b> فهرست استان‌ها و اماکن از دیتابیس ربات
				<u>فقط خوانده</u> می‌شود و یک کپی اینجا نگه داشته می‌شود.
				هیچ‌وقت چیزی در دیتابیس ربات نوشته یا پاک نمی‌شود، پس اکسپورت شما سالم می‌ماند.
			</p>
		</div>

		<div style="display:flex;gap:14px;flex-wrap:wrap;margin:18px 0">
			<div class="card" style="padding:14px 18px;min-width:150px">
				<h2 style="margin:0;font-size:26px"><?php echo esc_html( (string) $c['prov'] ); ?></h2>
				<p style="margin:4px 0 0">استان کپی‌شده</p>
			</div>
			<div class="card" style="padding:14px 18px;min-width:150px">
				<h2 style="margin:0;font-size:26px"><?php echo esc_html( (string) $c['place'] ); ?></h2>
				<p style="margin:4px 0 0">امکان کپی‌شده</p>
			</div>
			<div class="card" style="padding:14px 18px;min-width:150px">
				<h2 style="margin:0;font-size:26px"><?php echo esc_html( (string) $c['eval'] ); ?></h2>
				<p style="margin:4px 0 0">ارزیابی ثبت‌شده</p>
			</div>
		</div>

		<form method="post" style="margin-bottom:26px">
			<?php wp_nonce_field( 'pz_fac_sync' ); ?>
			<button type="submit" name="pz_fac_sync" value="1" class="button button-primary button-hero">
				♻️ به‌روزرسانی فهرست اماکن از ربات
			</button>
			<?php if ( $synced ) : ?>
				<span style="margin-inline-start:12px;color:#666">
					آخرین به‌روزرسانی: <?php echo esc_html( pz_fac_to_jalali( $synced ) . ' — '
						. mb_substr( $synced, 11, 5 ) ); ?>
				</span>
			<?php endif; ?>
		</form>

		<h2>تنظیمات</h2>
		<form method="post">
			<?php wp_nonce_field( 'pz_fac_opt' ); ?>
			<table class="form-table">
				<tr>
					<th scope="row">سامانه روشن باشد؟</th>
					<td><label><input type="checkbox" name="pz_fac_enabled" value="1"
						<?php checked( pz_fac_enabled() ); ?>> کارت «نظرسنجی اماکن» در پنل کارکنان دیده شود</label></td>
				</tr>
			</table>
			<p><button type="submit" name="pz_fac_save_opt" value="1" class="button button-primary">ذخیرهٔ تنظیمات</button></p>
		</form>

		<h2>اماکن کپی‌شده</h2>
		<?php if ( ! $provs ) : ?>
			<p>هنوز چیزی کپی نشده. دکمهٔ «به‌روزرسانی فهرست اماکن از ربات» را بزنید.</p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:760px">
				<thead><tr><th>استان</th><th style="width:120px">تعداد امکان</th></tr></thead>
				<tbody>
				<?php foreach ( $provs as $p ) : ?>
					<tr>
						<td><?php echo esc_html( $p['name'] ); ?></td>
						<td><?php echo esc_html( (string) $p['n_places'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<h2 style="margin-top:28px">اگر پیام «دسترسی نداری» دیدید</h2>
		<ol style="max-width:760px;line-height:2">
			<li>سی‌پنل ← <b>MySQL Databases</b></li>
			<li>پایین صفحه، بخش <b>Add User To Database</b></li>
			<li>کاربرِ دیتابیس وردپرس را انتخاب کنید و دیتابیس ربات را</li>
			<li>در صفحهٔ بعد فقط <b>SELECT</b> را تیک بزنید (خواندن کافی است) و ذخیره کنید</li>
			<li>برگردید و دکمهٔ «به‌روزرسانی» را دوباره بزنید</li>
		</ol>
	</div>
	<?php
}
