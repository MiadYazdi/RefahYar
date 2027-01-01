<?php
/**
 * صفحهٔ تنظیمات پیامک در پیشخوان
 *
 * @package RefahYar
 * @since   1.7.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* 🚚 ۶.۰.۰ — خواستهٔ کارفرما: «تنظیمات پیامک چه ربطی به هتل کربلا داره؟»
   درست هم می‌گوید: همین درگاه، پیامکِ ورود به سامانهٔ خدمات کارکنان و
   کد خرید خودرو را هم می‌فرستد. پس از زیرمنوی «نظرسنجی هتل کربلا»
   برداشته شد و زیر «کارکنان سازمان» (سامانهٔ خدمات کارکنان) نشست.
   🔴 اسلاگ عوض نشد (pz-survey-sms) تا هیچ پیوند و نشانکی نشکند. */
add_action( 'admin_menu', function () {
	add_submenu_page( 'pz-people', 'تنظیمات پیامک', 'تنظیمات پیامک',
		'manage_options', 'pz-survey-sms', 'pz_sv_page_sms' );
}, 20 );

function pz_sv_page_sms() {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	$msg = '';
	$cfg = pz_sv_sms_cfg();

	/* ---------- ذخیره ---------- */
	if ( isset( $_POST['pz_sv_sms_save'] ) && check_admin_referer( 'pz_sv_sms' ) ) {

		// رمز: اگر خالی بود، مقدار قبلی حفظ شود
		$pass = wp_unslash( $_POST['k_pass'] ?? '' );
		if ( '' === trim( $pass ) ) {
			$pass = $cfg['k_pass'];
		}

		$new = [
			'enabled'   => empty( $_POST['enabled'] ) ? 0 : 1,
			'driver'    => ( ( $_POST['driver'] ?? 'examplesms' ) === 'custom' ) ? 'custom' : 'examplesms',

			'k_url'     => esc_url_raw( trim( wp_unslash( $_POST['k_url'] ?? '' ) ) ) ?: PZ_SV_EXAMPLESMS_URL,
			'k_user'    => sanitize_text_field( wp_unslash( $_POST['k_user'] ?? '' ) ),
			'k_pass'    => $pass,
			'k_from'    => sanitize_text_field( wp_unslash( $_POST['k_from'] ?? '' ) ),
			'k_type'    => (int) ( $_POST['k_type'] ?? 1 ),

			'method'    => in_array( $_POST['method'] ?? 'GET', [ 'GET','POST','JSON' ], true ) ? $_POST['method'] : 'GET',
			'url'       => esc_url_raw( trim( wp_unslash( $_POST['url'] ?? '' ) ) ),
			'body'      => trim( wp_unslash( $_POST['body'] ?? '' ) ),
			'headers'   => sanitize_textarea_field( wp_unslash( $_POST['headers'] ?? '' ) ),
			'from'      => sanitize_text_field( wp_unslash( $_POST['from'] ?? '' ) ),
			'ok_match'  => sanitize_text_field( wp_unslash( $_POST['ok_match'] ?? '' ) ),

			'template'  => sanitize_textarea_field( wp_unslash( $_POST['template'] ?? '' ) ),
			'code_len'  => max( 4, min( 8,   (int) ( $_POST['code_len'] ?? 5 ) ) ),
			'ttl'       => max( 60, min( 900, (int) ( $_POST['ttl'] ?? 120 ) ) ),
			'max_try'   => max( 3, min( 10,  (int) ( $_POST['max_try'] ?? 5 ) ) ),
			'resend'    => max( 30, min( 600, (int) ( $_POST['resend'] ?? 90 ) ) ),
			'test_mode' => empty( $_POST['test_mode'] ) ? 0 : 1,
		];
		update_option( 'pz_sv_sms_cfg', $new, false );
		pz_sv_install_otp_table();
		$cfg = pz_sv_sms_cfg();
		$msg = '<div class="notice notice-success"><p>✅ تنظیمات ذخیره شد.</p></div>';
	}

	/* ---------- تست ارسال ---------- */
	if ( isset( $_POST['pz_sv_sms_test'] ) && check_admin_referer( 'pz_sv_sms' ) ) {
		$to = pz_sv_valid_mobile( wp_unslash( $_POST['test_to'] ?? '' ) );
		if ( ! $to ) {
			$msg = '<div class="notice notice-error"><p>شمارهٔ آزمایشی معتبر نیست.</p></div>';
		} else {
			$code = pz_sv_make_code();
			$res  = pz_sv_send_sms( $to, $code, true );   // true = آزمایش، حتی اگر غیرفعال باشد
			if ( is_wp_error( $res ) ) {
				$msg = '<div class="notice notice-error"><p>❌ ' . esc_html( $res->get_error_message() ) . '</p></div>';
			} else {
				$msg = '<div class="notice notice-success"><p>✅ پیامک آزمایشی ارسال شد. کد: <strong>'
					. esc_html( $code ) . '</strong></p></div>';
			}
		}
	}

	/* ---------- بررسی اعتبار ---------- */
	if ( isset( $_POST['pz_sv_credit'] ) && check_admin_referer( 'pz_sv_sms' ) ) {
		$c = pz_sv_examplesms_credit();
		if ( is_wp_error( $c ) ) {
			$msg = '<div class="notice notice-error"><p>❌ ' . esc_html( $c->get_error_message() ) . '</p></div>';
		} else {
			$msg = '<div class="notice notice-success"><p>✅ اتصال برقرار است. اعتبار پنل: <strong>'
				. esc_html( pz_sv_fa_num( $c ) ) . '</strong></p></div>';
		}
	}

	$log   = get_option( 'pz_sv_sms_log', [] );
	$is_k  = ( 'examplesms' === $cfg['driver'] );
	?>
	<div class="wrap">
		<h1>📱 تنظیمات پیامک</h1>
		<?php echo $msg; // phpcs:ignore ?>

		<?php if ( empty( $cfg['enabled'] ) ) : ?>
			<div class="notice notice-warning"><p>
				⚠️ سرویس پیامک <strong>خاموش</strong> است. در این حالت کاربر پس از وارد کردن
				موبایل و کد ملی، <strong>بدون کد تأیید</strong> وارد نظرسنجی می‌شود.
			</p></div>
		<?php endif; ?>

		<?php /* 🛡 ۳.۸۰.۰ — تاریخچهٔ روشن/خاموش شدن
		        کارفرما پرسید «چرا پیامک غیرفعال شده؟» و هیچ ردی نبود.
		        از این به بعد هر تغییر با زمان و نام کاربر ثبت می‌شود. */ ?>
		<?php if ( function_exists( 'pz_sv_sms_toggle_log' ) ) :
			$pz_log = pz_sv_sms_toggle_log(); ?>
			<?php if ( $pz_log ) : ?>
				<div class="card" style="max-width:900px;margin-bottom:16px">
					<h2 style="margin-top:0">🕓 تاریخچهٔ روشن و خاموش شدن پیامک</h2>
					<table class="widefat striped" style="max-width:860px">
						<thead><tr>
							<th style="width:150px">زمان</th>
							<th style="width:90px">شد</th>
							<th>توسط</th>
							<th>از کجا</th>
						</tr></thead>
						<tbody>
						<?php foreach ( array_slice( $pz_log, 0, 8 ) as $pz_r ) : ?>
							<tr>
								<td><?php echo esc_html( $pz_r['at'] ); ?></td>
								<td><strong style="color:<?php echo $pz_r['to'] === 'روشن' ? '#2e9f8b' : '#d63638'; ?>">
									<?php echo esc_html( $pz_r['to'] ); ?></strong></td>
								<td><?php echo esc_html( $pz_r['who'] ); ?></td>
								<td><?php echo esc_html( $pz_r['from'] ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<p style="color:#666;font-size:12.5px;margin-bottom:0">
						۲۰ تغییر آخر نگه داشته می‌شود. از نسخهٔ ۳.۸۰.۰ ثبت شروع شده است.
					</p>
				</div>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( ! empty( $cfg['test_mode'] ) ) : ?>
			<div class="notice notice-error"><p>
				🔴 <strong>حالت تست روشن است</strong> — کد تأیید روی صفحه به کاربر نشان داده می‌شود.
				قبل از استفادهٔ واقعی حتماً خاموشش کنید.
			</p></div>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'pz_sv_sms' ); ?>

			<h2>وضعیت</h2>
			<table class="form-table">
				<tr>
					<th>فعال‌سازی</th>
					<td><label><input type="checkbox" name="enabled" value="1" <?php checked( $cfg['enabled'], 1 ); ?>>
						ارسال کد تأیید پیامکی فعال باشد</label></td>
				</tr>
				<tr>
					<th>حالت تست</th>
					<td><label><input type="checkbox" name="test_mode" value="1" <?php checked( $cfg['test_mode'], 1 ); ?>>
						کد روی صفحه نمایش داده شود</label>
						<p class="description" style="color:#b32d2e">🔴 فقط برای آزمایش.</p></td>
				</tr>
				<tr>
					<th>سامانهٔ پیامک</th>
					<td>
						<label style="margin-inline-end:22px">
							<input type="radio" name="driver" value="examplesms" <?php checked( $is_k ); ?>
								onclick="pzDrv('examplesms')"> سامانه پیامک نمونه (SOAP) — سامانهٔ رفاه‌یار</label>
						<label>
							<input type="radio" name="driver" value="custom" <?php checked( ! $is_k ); ?>
								onclick="pzDrv('custom')"> سفارشی (HTTP)</label>
					</td>
				</tr>
			</table>

			<!-- ═════════ سامانه پیامک نمونه ═════════ -->
			<div id="pz-k" style="<?php echo $is_k ? '' : 'display:none'; ?>">
				<h2>🔗 اتصال به سامانه پیامک نمونه</h2>
				<table class="form-table">
					<tr>
						<th>آدرس وب‌سرویس</th>
						<td><input type="text" name="k_url" value="<?php echo esc_attr( $cfg['k_url'] ); ?>"
								class="large-text" dir="ltr">
							<p class="description">پیش‌فرض: <code dir="ltr"><?php echo esc_html( PZ_SV_EXAMPLESMS_URL ); ?></code></p></td>
					</tr>
					<tr>
						<th>نام کاربری <span style="color:#b32d2e">*</span></th>
						<td><input type="text" name="k_user" value="<?php echo esc_attr( $cfg['k_user'] ); ?>"
								class="regular-text" dir="ltr" autocomplete="off"></td>
					</tr>
					<tr>
						<th>رمز عبور <span style="color:#b32d2e">*</span></th>
						<td><input type="password" name="k_pass" value="" class="regular-text" dir="ltr"
								autocomplete="new-password"
								placeholder="<?php echo $cfg['k_pass'] ? 'ذخیره شده — برای تغییر بنویسید' : 'رمز عبور'; ?>">
							<p class="description">
								<?php echo $cfg['k_pass']
									? '✅ رمز ذخیره شده است. خالی بگذارید تا تغییر نکند.'
									: '⚠️ هنوز رمزی ذخیره نشده است.'; ?>
							</p></td>
					</tr>
					<tr>
						<th>شمارهٔ فرستنده <span style="color:#b32d2e">*</span></th>
						<td><input type="text" name="k_from" value="<?php echo esc_attr( $cfg['k_from'] ); ?>"
								class="regular-text" dir="ltr" placeholder="مثلاً 3000...">
							<p class="description">همان خطی که در پنل سامانه پیامک نمونه دارید.</p></td>
					</tr>
					<tr>
						<th>نوع پیامک</th>
						<td><input type="number" name="k_type" value="<?php echo esc_attr( $cfg['k_type'] ); ?>"
								min="0" max="9" style="width:80px">
							<p class="description">مقدار <code>type</code> در وب‌سرویس. پیش‌فرض <code>1</code>؛
								اگر ارسال نشد، <code>0</code> را امتحان کنید.</p></td>
					</tr>
					<tr>
						<th>آزمایش اتصال</th>
						<td><button class="button" name="pz_sv_credit" value="1">📊 بررسی اتصال و اعتبار پنل</button>
							<p class="description">بدون ارسال پیامک، فقط نام کاربری و رمز را می‌سنجد.</p></td>
					</tr>
				</table>
			</div>

			<!-- ═════════ سفارشی ═════════ -->
			<div id="pz-c" style="<?php echo $is_k ? 'display:none' : ''; ?>">
				<h2>🔧 اتصال سفارشی</h2>
				<table class="form-table">
					<tr>
						<th>روش</th>
						<td><select name="method">
							<?php foreach ( [ 'GET' => 'GET', 'POST' => 'POST فرم', 'JSON' => 'POST JSON' ] as $k => $v ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $cfg['method'], $k ); ?>>
									<?php echo esc_html( $v ); ?></option>
							<?php endforeach; ?>
						</select></td>
					</tr>
					<tr>
						<th>آدرس</th>
						<td><input type="text" name="url" value="<?php echo esc_attr( $cfg['url'] ); ?>"
								class="large-text" dir="ltr" placeholder="https://api.example.com/send?to={to}&text={text|url}">
							<p class="description">جای‌نگهدارها: <code>{to}</code> <code>{code}</code>
								<code>{text}</code> <code>{from}</code> — برای url-encode: <code>{text|url}</code></p></td>
					</tr>
					<tr>
						<th>بدنه</th>
						<td><textarea name="body" rows="4" class="large-text code" dir="ltr"><?php echo esc_textarea( $cfg['body'] ); ?></textarea></td>
					</tr>
					<tr>
						<th>هدرها</th>
						<td><textarea name="headers" rows="3" class="large-text code" dir="ltr"
								placeholder="Authorization: Bearer xxx"><?php echo esc_textarea( $cfg['headers'] ); ?></textarea></td>
					</tr>
					<tr>
						<th>فرستنده</th>
						<td><input type="text" name="from" value="<?php echo esc_attr( $cfg['from'] ); ?>" dir="ltr"></td>
					</tr>
					<tr>
						<th>نشانهٔ موفقیت</th>
						<td><input type="text" name="ok_match" value="<?php echo esc_attr( $cfg['ok_match'] ); ?>"
								class="regular-text" dir="ltr"></td>
					</tr>
				</table>
			</div>

			<h2>✉️ متن و رفتار</h2>
			<table class="form-table">
				<tr>
					<th>متن پیامک</th>
					<td><textarea name="template" rows="3" class="large-text"><?php echo esc_textarea( $cfg['template'] ); ?></textarea>
						<p class="description">حتماً <code>{code}</code> را در متن بگذارید.</p></td>
				</tr>
				<tr><th>طول کد</th>
					<td><input type="number" name="code_len" min="4" max="8" value="<?php echo esc_attr( $cfg['code_len'] ); ?>" style="width:80px"> رقم</td></tr>
				<tr><th>اعتبار کد</th>
					<td><input type="number" name="ttl" min="60" max="900" step="30" value="<?php echo esc_attr( $cfg['ttl'] ); ?>" style="width:90px"> ثانیه</td></tr>
				<tr><th>حداکثر تلاش</th>
					<td><input type="number" name="max_try" min="3" max="10" value="<?php echo esc_attr( $cfg['max_try'] ); ?>" style="width:80px"> بار</td></tr>
				<tr><th>فاصلهٔ ارسال مجدد</th>
					<td><input type="number" name="resend" min="30" max="600" step="10" value="<?php echo esc_attr( $cfg['resend'] ); ?>" style="width:90px"> ثانیه</td></tr>
			</table>

			<p><button class="button button-primary button-large" name="pz_sv_sms_save" value="1">ذخیرهٔ تنظیمات</button></p>

			<hr>
			<h2>🧪 آزمایش ارسال واقعی</h2>
			<p>
				<input type="text" name="test_to" placeholder="09123456789" dir="ltr" style="width:180px">
				<button class="button" name="pz_sv_sms_test" value="1">ارسال پیامک آزمایشی</button>
			</p>
			<p class="description">⚠️ این یک پیامک واقعی می‌فرستد و از اعتبار پنل کم می‌کند.</p>
		</form>

		<hr>
		<h2>📋 گزارش ۳۰ رویداد آخر</h2>
		<?php if ( ! $log ) : ?>
			<p>هنوز گزارشی ثبت نشده است.</p>
		<?php else : ?>
			<table class="widefat striped">
				<thead><tr><th style="width:160px">زمان</th><th>پیام</th></tr></thead>
				<tbody>
				<?php foreach ( $log as $l ) : ?>
					<tr>
						<td><?php echo esc_html( $l['t'] ?? '' ); ?></td>
						<td style="font-size:12.5px"><?php echo esc_html( $l['m'] ?? '' ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<hr>
		<h2>📖 کدهای خطای سامانه پیامک نمونه</h2>
		<table class="widefat striped" style="max-width:620px">
			<thead><tr><th style="width:80px">کد</th><th>معنی</th></tr></thead>
			<tbody>
			<?php foreach ( [ 0,1,3,4,5,6,21,22,23,24,25,27,28,29,1000,2000 ] as $c ) : ?>
				<tr>
					<td><strong><?php echo esc_html( $c ); ?></strong></td>
					<td><?php echo esc_html( pz_sv_examplesms_status( $c ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<script>
	function pzDrv(v){
		var k=document.getElementById('pz-k'), c=document.getElementById('pz-c');
		if(!k||!c) return;
		k.style.display = (v==='examplesms') ? '' : 'none';
		c.style.display = (v==='examplesms') ? 'none' : '';
	}
	</script>
	<?php
}

/* =========================================================
 * یادآور: پیامک هنوز تست نشده
 * ======================================================= */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) return;

	$scr = get_current_screen();
	if ( ! $scr || false === strpos( $scr->id, 'pz-survey' ) ) return;

	if ( get_option( 'pz_sv_sms_tested' ) ) return;

	$cfg = pz_sv_sms_cfg();
	$url = admin_url( 'admin.php?page=pz-survey-sms' );
	?>
	<div class="notice notice-warning">
		<p><strong>📱 یادآوری: سامانهٔ پیامک هنوز آزمایش نشده است</strong></p>
		<p>
			پیش از استفادهٔ واقعی، این سه کار را انجام دهید:
		</p>
		<ol style="margin:0 0 10px 22px">
			<li>در <a href="<?php echo esc_url( $url ); ?>">📱 تنظیمات پیامک</a>
				نام کاربری، رمز و شمارهٔ فرستندهٔ سامانه پیامک نمونه را وارد کنید</li>
			<li>دکمهٔ <strong>«📊 بررسی اتصال و اعتبار پنل»</strong> را بزنید — باید عدد اعتبار نشان دهد</li>
			<li>دکمهٔ <strong>«ارسال پیامک آزمایشی»</strong> را به شمارهٔ خودتان بزنید</li>
		</ol>
		<?php if ( empty( $cfg['k_user'] ) || empty( $cfg['k_from'] ) ) : ?>
			<p style="color:#b32d2e">
				⚠️ هنوز <?php echo empty( $cfg['k_user'] ) ? 'نام کاربری' : 'شمارهٔ فرستنده'; ?> وارد نشده است.
			</p>
		<?php endif; ?>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( $url ); ?>">رفتن به تنظیمات پیامک</a>
			<a class="button" href="<?php echo esc_url( wp_nonce_url(
				admin_url( 'admin.php?page=pz-survey-sms&pz_sv_tested=1' ), 'pz_sv_tested' ) ); ?>">
				آزمایش کردم، دیگر نشان نده</a>
		</p>
	</div>
	<?php
} );

/* ثبت اینکه آزمایش انجام شده */
add_action( 'admin_init', function () {
	if ( ! isset( $_GET['pz_sv_tested'] ) ) return;
	if ( ! current_user_can( 'manage_options' ) ) return;
	check_admin_referer( 'pz_sv_tested' );
	update_option( 'pz_sv_sms_tested', 1, false );
	wp_safe_redirect( admin_url( 'admin.php?page=pz-survey-sms' ) );
	exit;
} );
