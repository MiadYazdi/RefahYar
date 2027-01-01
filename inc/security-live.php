<?php
/**
 * ═══════════════════════════════════════════════════════════════
 *  🔬 آزمون زندهٔ امنیت — نسخه ۳.۸۳.۰
 * ═══════════════════════════════════════════════════════════════
 *
 *  چرا این فایل ساخته شد؟
 *
 *  صفحهٔ «وضعیت امنیت» موجود، **تنظیم** را نشان می‌دهد نه **واقعیت**:
 *  اگر تیک «بستن فهرست کاربران» روشن باشد می‌نویسد «بسته است».
 *  ولی در پویش واقعی سایت دیدیم که نشانی
 *  ‎/wp-json/wp/v2/users‎ نام کاربری مدیر را به همه نشان می‌داد،
 *  در حالی که صفحهٔ وضعیت ادعا می‌کرد همه‌چیز امن است.
 *
 *  🔴 قانون ۵ پروژه: «تست واقعی، نه ادعا».
 *  پس این صفحه واقعاً درخواست HTTP می‌زند و **پاسخ واقعی سرور** را
 *  نشان می‌دهد — دقیقاً همان چیزی که یک مهاجم می‌بیند.
 *
 *  چه چیزهایی را زنده می‌آزماید؟
 *    ۱ فهرست کاربران در REST  (آیا نام کاربری لو می‌رود؟)
 *    ۲ ‎?author=1‎              (راه دوم لو رفتن نام)
 *    ۳ xmlrpc.php             (آیا واقعاً پاسخ می‌دهد؟)
 *    ۴ readme.html            (اعلام می‌کند وردپرس است)
 *    ۵ wp-login.php           (باز است یا پنهان؟)
 *    ۶ فهرست‌شدن پوشهٔ بارگذاری‌ها
 *
 *  و دو دکمهٔ اصلاح که از دست خودِ وردپرس برمی‌آید:
 *    · حذف فایل نجات اضطراری ‎pz-unlock-login.txt‎ (اگر جا مانده باشد
 *      پنهان‌سازی ورود را برای همیشه خاموش نگه می‌دارد)
 *    · حذف ‎readme.html‎ و ‎license.txt‎
 *
 *  🔒 هیچ‌چیز خودکار انجام نمی‌شود؛ هر کاری دکمهٔ جدا + nonce دارد.
 *
 * @package RefahYar
 * @since   3.83.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) ابزارهای کوچک
 * ═══════════════════════════════════════════════════ */

/** آیا فایل نجات اضطراری روی هاست مانده است؟ */
function pz_secl_unlock_file_exists() {
	$name = defined( 'PZ_LOGIN_UNLOCK_FILE' ) ? PZ_LOGIN_UNLOCK_FILE : 'pz-unlock-login.txt';
	return file_exists( ABSPATH . $name );
}

/** نام فایل نجات اضطراری */
function pz_secl_unlock_file_name() {
	return defined( 'PZ_LOGIN_UNLOCK_FILE' ) ? PZ_LOGIN_UNLOCK_FILE : 'pz-unlock-login.txt';
}

/** فایل‌های اضافی که وجودشان اطلاعات لو می‌دهد */
function pz_secl_junk_files() {
	return [ 'readme.html', 'license.txt' ];
}


/* ═══════════════════════════════════════════════════
 *  ۲) 🔴 هشدار همیشگی وقتی فایل نجات جا مانده
 *
 *  این مهم‌ترین بخش این نسخه است: در سایت واقعی همین فایل
 *  باعث شده بود wp-login.php کاملاً باز بماند، بدون اینکه
 *  هیچ‌کس بفهمد.
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_notices', function () {

	if ( ! current_user_can( 'manage_options' ) ) return;
	if ( ! pz_secl_unlock_file_exists() ) return;

	$url = wp_nonce_url(
		admin_url( 'admin.php?page=pz-security-live&pz_secl=del_unlock' ),
		'pz_secl_del_unlock'
	);
	?>
	<div class="notice notice-error" style="border-right-width:5px">
		<p style="font-size:14px;margin:10px 0">
			🔴 <b>فایل نجات اضطراری روی سایت مانده است:</b>
			<code><?php echo esc_html( pz_secl_unlock_file_name() ); ?></code>
		</p>
		<p style="margin:0 0 10px">
			تا وقتی این فایل هست، <b>پنهان‌سازی صفحهٔ ورود کار نمی‌کند</b> و
			<code>wp-login.php</code> برای همه باز است — حتی اگر تیکش روشن باشد.
			<a href="<?php echo esc_url( $url ); ?>" class="button button-primary">
				همین حالا پاکش کن</a>
		</p>
	</div>
	<?php
} );


/* ═══════════════════════════════════════════════════
 *  ۳) منو — زیر همان منوی 🛡 امنیت سایت
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_menu', function () {
	add_submenu_page(
		'pz-security',
		'آزمون زندهٔ امنیت',
		'آزمون واقعی',
		'manage_options',
		'pz-security-live',
		'pz_secl_page'
	);
}, 11 );


/* ═══════════════════════════════════════════════════
 *  ۴) آزمون‌ها — هرکدام یک درخواست واقعی HTTP
 * ═══════════════════════════════════════════════════ */

/**
 * یک درخواست بی‌نام‌ونشان به خودِ سایت
 *
 * ⚠️ روی بعضی هاست‌ها «درخواست به خود» (loopback) بسته است؛
 *    در آن حالت خطا برمی‌گردد و صادقانه همان را می‌نویسیم.
 */
function pz_secl_get( $path, $args = [] ) {
	$args = wp_parse_args( $args, [
		'timeout'     => 12,
		'sslverify'   => false,
		'redirection' => 0,
		'headers'     => [ 'User-Agent' => 'RefahYarSecurityTest/1.0' ],
	] );
	return wp_remote_get( home_url( $path ), $args );
}

/**
 * اجرای همهٔ آزمون‌ها
 *
 * @return array فهرست [ عنوان, وضعیت(ok|bad|warn|unknown), توضیح, نشانی ]
 */
function pz_secl_run_tests() {

	$out = [];

	/* ── ۱) فهرست کاربران در REST ── */
	$r   = pz_secl_get( '/wp-json/wp/v2/users' );
	$row = [ 'title' => 'فهرست کاربران در REST API', 'url' => home_url( '/wp-json/wp/v2/users' ) ];

	if ( is_wp_error( $r ) ) {
		$row['state'] = 'unknown';
		$row['desc']  = 'آزمون انجام نشد: ' . $r->get_error_message();
	} else {
		$code = (int) wp_remote_retrieve_response_code( $r );
		$body = (string) wp_remote_retrieve_body( $r );
		$j    = json_decode( $body, true );

		$names = [];
		if ( is_array( $j ) ) {
			foreach ( $j as $u ) {
				if ( isset( $u['slug'] ) ) $names[] = $u['slug'];
			}
		}

		if ( $names ) {
			$row['state'] = 'bad';
			$row['desc']  = 'باز است — نام کاربری لو می‌رود: <code>'
				. esc_html( implode( '، ', array_slice( $names, 0, 5 ) ) ) . '</code>';
		} else {
			$row['state'] = 'ok';
			$row['desc']  = 'بسته است (کد پاسخ ' . $code . ') — هیچ نام کاربری بیرون نیامد.';
		}
	}
	$out[] = $row;

	/* ── ۲) ?author=1 ── */
	$r   = pz_secl_get( '/?author=1' );
	$row = [ 'title' => 'شمارش کاربر با ?author=1', 'url' => home_url( '/?author=1' ) ];

	if ( is_wp_error( $r ) ) {
		$row['state'] = 'unknown';
		$row['desc']  = 'آزمون انجام نشد: ' . $r->get_error_message();
	} else {
		$code = (int) wp_remote_retrieve_response_code( $r );
		$loc  = (string) wp_remote_retrieve_header( $r, 'location' );

		if ( $code === 404 ) {
			$row['state'] = 'ok';
			$row['desc']  = 'بسته است — سرور ۴۰۴ می‌دهد.';
		} elseif ( $loc && preg_match( '#/author/([^/]+)#', $loc, $m ) ) {
			$row['state'] = 'bad';
			$row['desc']  = 'باز است — به <code>' . esc_html( urldecode( $m[1] ) )
				. '</code> منتقل می‌شود و نام کاربری لو می‌رود.';
		} else {
			$row['state'] = 'warn';
			$row['desc']  = 'کد پاسخ ' . $code . ' — نه ۴۰۴ داد نه نام کاربری لو رفت.';
		}
	}
	$out[] = $row;

	/* ── ۳) XML-RPC ── */
	$r = wp_remote_post( home_url( '/xmlrpc.php' ), [
		'timeout'   => 12,
		'sslverify' => false,
		'headers'   => [ 'Content-Type' => 'text/xml' ],
		'body'      => '<?xml version="1.0"?><methodCall>'
			. '<methodName>system.listMethods</methodName><params></params></methodCall>',
	] );
	$row = [ 'title' => 'XML-RPC', 'url' => home_url( '/xmlrpc.php' ) ];

	if ( is_wp_error( $r ) ) {
		$row['state'] = 'unknown';
		$row['desc']  = 'آزمون انجام نشد: ' . $r->get_error_message();
	} else {
		$body = (string) wp_remote_retrieve_body( $r );
		$code = (int) wp_remote_retrieve_response_code( $r );

		/* ۳.۸۴.۰ — وقتی درخواست همان اول رد شود (۴۰۳/۴۰۴/۴۰۵)
		   یعنی درب واقعاً بسته است، نه فقط متدهایش */
		if ( in_array( $code, [ 403, 404, 405, 410 ], true ) ) {
			$row['state'] = 'ok';
			$row['desc']  = 'کاملاً بسته است — سرور با کد ' . $code . ' درخواست را رد کرد.';
		} elseif ( stripos( $body, 'wp.getUsersBlogs' ) !== false ) {
			$row['state'] = 'bad';
			$row['desc']  = 'فعال است — سرور فهرست متدها را داد (راه حملهٔ رمز).';
		} elseif ( stripos( $body, 'faultCode' ) !== false || stripos( $body, 'disabled' ) !== false ) {
			$row['state'] = 'ok';
			$row['desc']  = 'غیرفعال است — سرور درخواست را رد کرد.';
		} else {
			$row['state'] = 'warn';
			$row['desc']  = 'پاسخ نامشخص (کد ' . $code . ').';
		}
	}
	$out[] = $row;

	/* ── ۴) readme.html ── */
	$r   = pz_secl_get( '/readme.html' );
	$row = [ 'title' => 'فایل readme.html', 'url' => home_url( '/readme.html' ) ];

	if ( is_wp_error( $r ) ) {
		$row['state'] = 'unknown';
		$row['desc']  = 'آزمون انجام نشد: ' . $r->get_error_message();
	} else {
		$code = (int) wp_remote_retrieve_response_code( $r );
		if ( $code === 200 ) {
			$row['state'] = 'warn';
			$row['desc']  = 'باز است — به همه اعلام می‌کند سایت وردپرسی است. '
				. 'با دکمهٔ پایین می‌شود پاکش کرد.';
		} else {
			$row['state'] = 'ok';
			$row['desc']  = 'در دسترس نیست (کد ' . $code . ').';
		}
	}
	$out[] = $row;

	/* ── ۵) wp-login.php ── */
	$r   = pz_secl_get( '/wp-login.php' );
	$row = [ 'title' => 'صفحهٔ ورود استاندارد wp-login.php', 'url' => home_url( '/wp-login.php' ) ];

	if ( is_wp_error( $r ) ) {
		$row['state'] = 'unknown';
		$row['desc']  = 'آزمون انجام نشد: ' . $r->get_error_message();
	} else {
		$code = (int) wp_remote_retrieve_response_code( $r );
		$body = (string) wp_remote_retrieve_body( $r );
		$form = ( stripos( $body, 'name="log"' ) !== false || stripos( $body, 'user_login' ) !== false );

		if ( $code === 404 || ! $form ) {
			$row['state'] = 'ok';
			$row['desc']  = 'پنهان است (کد ' . $code . ') — فرم ورودی دیده نشد.';
		} else {
			$row['state'] = 'bad';
			$row['desc']  = 'کاملاً باز است — هر کسی فرم ورود را می‌بیند و می‌تواند رمز امتحان کند.';
			if ( pz_secl_unlock_file_exists() ) {
				$row['desc'] .= '<br><b>علتش پیدا شد: فایل <code>'
					. esc_html( pz_secl_unlock_file_name() ) . '</code> روی هاست مانده است.</b>';
			}
		}
	}
	$out[] = $row;

	/* ── ۶) فهرست‌شدن پوشهٔ بارگذاری‌ها ── */
	$up  = wp_upload_dir();
	$url = trailingslashit( $up['baseurl'] );
	$r   = wp_remote_get( $url, [ 'timeout' => 12, 'sslverify' => false, 'redirection' => 0 ] );
	$row = [ 'title' => 'فهرست‌شدن پوشهٔ بارگذاری‌ها', 'url' => $url ];

	if ( is_wp_error( $r ) ) {
		$row['state'] = 'unknown';
		$row['desc']  = 'آزمون انجام نشد: ' . $r->get_error_message();
	} else {
		$code = (int) wp_remote_retrieve_response_code( $r );
		$body = (string) wp_remote_retrieve_body( $r );
		if ( $code === 200 && stripos( $body, 'Index of' ) !== false ) {
			$row['state'] = 'bad';
			$row['desc']  = 'باز است — فهرست فایل‌های آپلودشده برای همه دیده می‌شود.';
		} else {
			$row['state'] = 'ok';
			$row['desc']  = 'بسته است (کد ' . $code . ').';
		}
	}
	$out[] = $row;

	return $out;
}


/* ═══════════════════════════════════════════════════
 *  ۵) صفحهٔ آزمون
 * ═══════════════════════════════════════════════════ */

function pz_secl_page() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	$msg = '';

	/* ── کارِ درخواستی: حذف فایل نجات اضطراری ── */
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( ( $_GET['pz_secl'] ?? '' ) === 'del_unlock' ) {
		check_admin_referer( 'pz_secl_del_unlock' );

		$f = ABSPATH . pz_secl_unlock_file_name();
		if ( file_exists( $f ) && @unlink( $f ) ) {
			$msg = '<div class="notice notice-success"><p>✅ فایل نجات اضطراری پاک شد. '
				. 'حالا اگر تیک «پنهان کردن صفحهٔ ورود» روشن باشد، واقعاً کار می‌کند.</p></div>';
			if ( function_exists( 'pz_hr_log' ) ) {
				pz_hr_log( 'del_unlock_file', 'security', 0, pz_secl_unlock_file_name() );
			}
		} else {
			$msg = '<div class="notice notice-error"><p>❌ نشد پاکش کنم. '
				. 'از File Manager هاست فایل <code>' . esc_html( pz_secl_unlock_file_name() )
				. '</code> را دستی پاک کنید.</p></div>';
		}
	}

	/* ── کارِ درخواستی: حذف readme و license ── */
	if ( isset( $_POST['pz_secl_del_junk'] ) && check_admin_referer( 'pz_secl_junk' ) ) {
		$done = []; $fail = [];
		foreach ( pz_secl_junk_files() as $f ) {
			$p = ABSPATH . $f;
			if ( ! file_exists( $p ) ) continue;
			if ( @unlink( $p ) ) $done[] = $f; else $fail[] = $f;
		}
		if ( $done ) {
			$msg .= '<div class="notice notice-success"><p>✅ پاک شد: <code>'
				. esc_html( implode( '، ', $done ) ) . '</code></p></div>';
			if ( function_exists( 'pz_hr_log' ) ) {
				pz_hr_log( 'del_junk_files', 'security', 0, implode( ',', $done ) );
			}
		}
		if ( $fail ) {
			$msg .= '<div class="notice notice-error"><p>❌ این‌ها پاک نشدند (دسترسی فایل): <code>'
				. esc_html( implode( '، ', $fail ) ) . '</code></p></div>';
		}
		if ( ! $done && ! $fail ) {
			$msg .= '<div class="notice notice-info"><p>این فایل‌ها از قبل وجود نداشتند.</p></div>';
		}
	}

	/* ── اجرای آزمون فقط وقتی دکمه زده شود ── */
	$tests = null;
	if ( isset( $_POST['pz_secl_run'] ) && check_admin_referer( 'pz_secl_run_n' ) ) {
		$tests = pz_secl_run_tests();
	}

	$color = [ 'ok' => '#2e9f8b', 'bad' => '#d63638', 'warn' => '#dba617', 'unknown' => '#787c82' ];
	$label = [ 'ok' => 'امن', 'bad' => 'باز و خطرناک', 'warn' => 'بهتر است بسته شود', 'unknown' => 'نامشخص' ];
	?>
	<div class="wrap">
		<h1>🔬 آزمون زندهٔ امنیت</h1>
		<?php echo wp_kses_post( $msg ); ?>

		<div class="card" style="max-width:900px">
			<p style="font-size:14px;margin-top:0">
				این صفحه <b>ادعا</b> نمی‌کند؛ واقعاً از بیرون به سایت خودتان درخواست می‌زند
				و همان چیزی را نشان می‌دهد که <b>یک مهاجم می‌بیند</b>.
			</p>
			<p style="color:#666;font-size:13px">
				صفحهٔ «وضعیت» فقط می‌گوید تیک‌ها روشن‌اند یا نه. اینجا معلوم می‌شود
				آن تیک‌ها <b>واقعاً کار می‌کنند یا نه</b>.
			</p>
			<form method="post">
				<?php wp_nonce_field( 'pz_secl_run_n' ); ?>
				<button class="button button-primary button-hero" name="pz_secl_run" value="1">
					🔬 آزمون را همین حالا اجرا کن
				</button>
				<span style="color:#666;font-size:12.5px">— حدود ۵ تا ۱۵ ثانیه طول می‌کشد</span>
			</form>
		</div>

		<?php if ( pz_secl_unlock_file_exists() ) : ?>
			<div class="card" style="max-width:900px;border-right:5px solid #d63638">
				<h2 style="margin-top:0;color:#d63638">🔴 فایل نجات اضطراری روی هاست مانده</h2>
				<p>فایل <code><?php echo esc_html( pz_secl_unlock_file_name() ); ?></code>
					در ریشهٔ سایت هست. تا وقتی این فایل باشد،
					<b>پنهان‌سازی صفحهٔ ورود هرگز کار نمی‌کند</b>.</p>
				<p><a class="button button-primary" href="<?php echo esc_url( wp_nonce_url(
					admin_url( 'admin.php?page=pz-security-live&pz_secl=del_unlock' ),
					'pz_secl_del_unlock' ) ); ?>">پاک کردن این فایل</a></p>
			</div>
		<?php endif; ?>

		<?php if ( is_array( $tests ) ) : ?>
			<?php
			$bad  = count( array_filter( $tests, function ( $t ) { return $t['state'] === 'bad'; } ) );
			$warn = count( array_filter( $tests, function ( $t ) { return $t['state'] === 'warn'; } ) );
			?>
			<div class="card" style="max-width:900px">
				<h2 style="margin-top:0">
					<?php if ( $bad ) : ?>
						🔴 <?php echo esc_html( pz_sv_fa_num( $bad ) ); ?> در واقعاً باز است
					<?php elseif ( $warn ) : ?>
						🟡 چیز خطرناکی باز نیست، ولی <?php echo esc_html( pz_sv_fa_num( $warn ) ); ?>
						مورد بهتر است بسته شود
					<?php else : ?>
						✅ همهٔ درها بسته‌اند
					<?php endif; ?>
				</h2>

				<table class="widefat striped" style="margin-top:10px">
					<thead><tr>
						<th style="width:240px">آزمون</th>
						<th style="width:130px">نتیجهٔ واقعی</th>
						<th>توضیح</th>
					</tr></thead>
					<tbody>
					<?php foreach ( $tests as $t ) : ?>
						<tr>
							<td><b><?php echo esc_html( $t['title'] ); ?></b>
								<?php if ( ! empty( $t['url'] ) ) : ?>
									<br><a href="<?php echo esc_url( $t['url'] ); ?>" target="_blank"
										rel="noopener" style="font-size:11.5px;direction:ltr;display:inline-block"
										><?php echo esc_html( $t['url'] ); ?></a>
								<?php endif; ?>
							</td>
							<td><span style="display:inline-block;padding:3px 10px;border-radius:8px;
								color:#fff;font-weight:700;font-size:12px;background:<?php
								echo esc_attr( $color[ $t['state'] ] ); ?>"><?php
								echo esc_html( $label[ $t['state'] ] ); ?></span></td>
							<td><?php echo wp_kses_post( $t['desc'] ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>

				<p style="color:#666;font-size:12.5px">
					برای روشن/خاموش کردن هر محافظت:
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-security-settings' ) ); ?>">
						🛡 امنیت سایت ← تنظیمات</a>
				</p>
			</div>
		<?php endif; ?>

		<?php
		$junk = array_values( array_filter( pz_secl_junk_files(), function ( $f ) {
			return file_exists( ABSPATH . $f );
		} ) );
		?>
		<?php if ( $junk ) : ?>
			<div class="card" style="max-width:900px">
				<h2 style="margin-top:0">🧹 فایل‌های اضافی وردپرس</h2>
				<p>این فایل‌ها هیچ کاری برای سایت نمی‌کنند و فقط اعلام می‌کنند
					سایت وردپرسی است و چه نسخه‌ای دارد:
					<code><?php echo esc_html( implode( '، ', $junk ) ); ?></code></p>
				<p style="color:#666;font-size:12.5px">
					⚠️ با هر به‌روزرسانی وردپرس دوباره ساخته می‌شوند؛ اشکالی ندارد، دوباره پاکشان کنید.</p>
				<form method="post">
					<?php wp_nonce_field( 'pz_secl_junk' ); ?>
					<button class="button" name="pz_secl_del_junk" value="1"
						onclick="return confirm('این فایل‌ها پاک شوند؟ هیچ اثری روی کار سایت ندارد.')">
						پاک کردن این فایل‌ها</button>
				</form>
			</div>
		<?php endif; ?>

		<div class="card" style="max-width:900px">
			<h2 style="margin-top:0">✍️ ویرایشگر فایل پیشخوان</h2>
			<?php if ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ) : ?>
				<p style="color:#2e9f8b;font-weight:700">✅ بسته است.</p>
			<?php else : ?>
				<p>🟡 باز است. یعنی اگر رمز مدیر لو برود، مهاجم می‌تواند مستقیم از داخل
					پیشخوان کد PHP اجرا کند.</p>
				<p>برای بستنش تیک <b>«بستن ویرایشگر فایل پیشخوان»</b> را در
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-security-settings' ) ); ?>">
					تنظیمات امنیت</a> روشن کنید.</p>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
