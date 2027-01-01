<?php
/**
 * 💾 صفحهٔ پیشخوان پشتیبان‌گیری — نسخه ۶.۰.۰
 *
 * منو: تنظیمات رفاه‌یار ← 💾 پشتیبان دیتابیس
 *
 * @package RefahYar
 * @since   6.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


add_action( 'admin_menu', function () {
	add_submenu_page( 'pz-settings', 'پشتیبان دیتابیس', 'پشتیبان دیتابیس',
		'manage_options', 'pz-backup', 'pz_bk_admin_page' );
}, 20 );


/* ═══════════════════════════════════════════════════
 *  دانلود فایل (پوشه از وب بسته است، پس از اینجا)
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_post_pz_bk_dl', function () {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	/* 🔴 درس ۱۳۰ — sanitize_file_name() پسوند دوگانه را خراب می‌کند:
	   «pz-db-….sql.gz» → «pz-db-….sql_.gz». نتیجه: هم نام فایل غلط
	   می‌شد هم nonce نمی‌خواند («این پیوند منقضی شده»).
	   پس خودمان با یک الگوی سخت پاک‌سازی می‌کنیم. */
	$name = isset( $_GET['f'] ) ? (string) wp_unslash( $_GET['f'] ) : '';
	$name = preg_replace( '/[^A-Za-z0-9._\-]/', '', $name );
	check_admin_referer( 'pz_bk_dl_' . $name );

	$path = trailingslashit( pz_bk_dir() ) . $name;

	/* 🔒 فقط فایل‌های خودِ پوشه و فقط با الگوی خودمان */
	if ( ! preg_match( '/^pz-db-[\w\-]+\.sql\.gz$/', $name )
	     || ! is_file( $path ) ) {
		wp_die( 'فایل پیدا نشد.' );
	}

	nocache_headers();
	header( 'Content-Type: application/gzip' );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
} );


/* ═══════════════════════════════════════════════════
 *  صفحه
 * ═══════════════════════════════════════════════════ */

function pz_bk_admin_page() {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	$msg = ''; $bad = false;

	/* ── کارها ── */
	if ( ! empty( $_POST['pz_bk_act'] ) && check_admin_referer( 'pz_bk' ) ) {

		$act = sanitize_key( wp_unslash( $_POST['pz_bk_act'] ) );

		if ( $act === 'now' ) {
			$r   = pz_bk_run( 'manual' );
			$msg = $r['ok']
				? 'پشتیبان گرفته شد: ' . $r['file'] . ' (' . pz_bk_size_fa( $r['size'] ) . ' · ' . $r['msg'] . ')'
				: 'پشتیبان گرفته نشد: ' . $r['msg'];
			$bad = ! $r['ok'];
		}

		if ( $act === 'toggle' ) {
			/* 🔴 درس ۱۱۷ — چک‌باکس خاموش POST نمی‌شود */
			pz_bk_set_on( ! empty( $_POST['pz_bk_on'] ) );
			$msg = pz_bk_on()
				? 'پشتیبان‌گیری خودکار هفتگی روشن شد.'
				: 'پشتیبان‌گیری خودکار خاموش شد.';
		}

		if ( $act === 'del' ) {
			/* 🔴 درس ۱۳۰ — همان نکتهٔ .sql.gz */
			$f = preg_replace( '/[^A-Za-z0-9._\-]/', '',
				(string) wp_unslash( $_POST['pz_bk_file'] ?? '' ) );
			$p = trailingslashit( pz_bk_dir() ) . $f;
			if ( preg_match( '/^pz-db-[\w\-]+\.sql\.gz$/', $f ) && is_file( $p ) && @unlink( $p ) ) {
				$msg = 'فایل پشتیبان حذف شد.';
			} else {
				$msg = 'فایل پیدا نشد.'; $bad = true;
			}
		}
	}

	$files = pz_bk_files();
	$last  = pz_bk_last();
	$next  = wp_next_scheduled( PZ_BK_HOOK );
	$state = pz_bk_state();
	$age   = pz_bk_age_days();
	$fa    = function ( $s ) { return function_exists( 'pz_sv_fa_num' ) ? pz_sv_fa_num( $s ) : $s; };
	?>
	<div class="wrap pz-car-wrap" dir="rtl">
		<h1>💾 پشتیبان دیتابیس</h1>

		<?php if ( $msg ) : ?>
			<div class="notice <?php echo $bad ? 'notice-error' : 'notice-success'; ?> is-dismissible">
				<p><?php echo esc_html( $msg ); ?></p></div>
		<?php endif; ?>

		<?php if ( $state === 'bad' ) : ?>
			<div class="notice notice-error"><p>
				<b>🔴 پشتیبان تازه ندارید.</b>
				<?php echo $age === null
					? 'تا امروز هیچ پشتیبانی گرفته نشده است.'
					: esc_html( $fa( (string) $age ) . ' روز از آخرین پشتیبان گذشته است.' ); ?>
				یک‌بار دکمهٔ «همین حالا پشتیبان بگیر» را بزنید.
			</p></div>
		<?php endif; ?>

		<div class="pz-car-panel">
			<h3 style="margin-top:0">وضعیت</h3>
			<table class="widefat striped" style="max-width:760px">
				<tr><td style="width:200px"><b>پشتیبان‌گیری خودکار</b></td>
					<td><?php echo pz_bk_on() ? '🟢 روشن (هفتگی)' : '⚪ خاموش'; ?></td></tr>
				<tr><td><b>اجرای بعدی</b></td>
					<td><?php echo $next
						? esc_html( $fa( wp_date( 'Y/m/d — H:i', $next ) ) )
						: '—'; ?></td></tr>
				<tr><td><b>آخرین پشتیبان</b></td>
					<td><?php
						if ( empty( $last['ts'] ) ) {
							echo '—';
						} else {
							echo esc_html( $fa( wp_date( 'Y/m/d — H:i', (int) $last['ts'] ) ) );
							echo empty( $last['ok'] ) ? ' — <b style="color:#d63638">ناموفق</b>' : ' ✅';
							if ( ! empty( $last['msg'] ) ) echo ' <span class="description">(' . esc_html( $last['msg'] ) . ')</span>';
						}
						?></td></tr>
				<tr><td><b>شمار نسخه‌های نگه‌داشته</b></td>
					<td><?php echo esc_html( $fa( (string) count( $files ) ) . ' از ' . $fa( (string) PZ_BK_KEEP ) ); ?></td></tr>
				<tr><td><b>پوشه</b></td>
					<td><code dir="ltr"><?php echo esc_html( pz_bk_dir() ); ?></code>
						<?php echo pz_bk_dir_ok()
							? ' <span class="description">✅ قفل‌شده با .htaccess</span>'
							: ' <b style="color:#d63638">قابل نوشتن نیست!</b>'; ?></td></tr>
			</table>
		</div>

		<div class="pz-car-panel">
			<h3 style="margin-top:0">کارها</h3>

			<form method="post" style="display:inline-block;margin-left:10px">
				<?php wp_nonce_field( 'pz_bk' ); ?>
				<input type="hidden" name="pz_bk_act" value="now">
				<button class="button button-primary">💾 همین حالا پشتیبان بگیر</button>
			</form>

			<form method="post" style="display:inline-block">
				<?php wp_nonce_field( 'pz_bk' ); ?>
				<input type="hidden" name="pz_bk_act" value="toggle">
				<input type="hidden" name="pz_bk_on" value="0">
				<label><input type="checkbox" name="pz_bk_on" value="1"
					<?php checked( pz_bk_on() ); ?> onchange="this.form.submit()">
					پشتیبان‌گیری خودکار هفتگی</label>
			</form>

			<p class="description">
				هر پشتیبان، <b>کل دیتابیس وردپرس</b> است (همهٔ جدول‌ها: نوشته‌ها، کاربران،
				کارکنان، خودرو، ارزیابی، نظرسنجی‌ها و تنظیم‌ها) به‌صورت فایل فشردهٔ
				<code dir="ltr">.sql.gz</code>.
				<br>فقط <b><?php echo esc_html( $fa( (string) PZ_BK_KEEP ) ); ?> نسخهٔ آخر</b>
				نگه داشته می‌شود تا فضای هاست پر نشود.
			</p>
		</div>

		<div class="pz-car-panel">
			<h3 style="margin-top:0">فایل‌ها</h3>

			<?php if ( ! $files ) : ?>
				<p>هنوز پشتیبانی گرفته نشده است.</p>
			<?php else : ?>
				<table class="widefat striped">
					<thead><tr>
						<th style="width:40px">#</th>
						<th>نام فایل</th>
						<th style="width:170px">تاریخ</th>
						<th style="width:120px">حجم</th>
						<th style="width:190px">کارها</th>
					</tr></thead>
					<tbody>
					<?php $i = 0; foreach ( $files as $f ) : $i++; ?>
						<tr>
							<td><?php echo esc_html( $fa( (string) $i ) ); ?></td>
							<td><code dir="ltr"><?php echo esc_html( $f['name'] ); ?></code></td>
							<td><?php echo esc_html( $fa( wp_date( 'Y/m/d — H:i', $f['ts'] ) ) ); ?></td>
							<td><?php echo esc_html( pz_bk_size_fa( $f['size'] ) ); ?></td>
							<td>
								<a class="button" href="<?php echo esc_url( wp_nonce_url(
									admin_url( 'admin-post.php?action=pz_bk_dl&f=' . rawurlencode( $f['name'] ) ),
									'pz_bk_dl_' . $f['name'] ) ); ?>">⬇️ دانلود</a>
								<form method="post" style="display:inline"
									onsubmit="return confirm('این فایل پشتیبان حذف شود؟')">
									<?php wp_nonce_field( 'pz_bk' ); ?>
									<input type="hidden" name="pz_bk_act" value="del">
									<input type="hidden" name="pz_bk_file" value="<?php echo esc_attr( $f['name'] ); ?>">
									<button class="button">حذف</button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
