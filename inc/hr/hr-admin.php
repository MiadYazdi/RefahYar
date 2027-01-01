<?php
/**
 * پیشخوان سامانه ارزیابی عملکرد
 *
 * منوی اصلی + راه‌اندازی + مدیریت کارکنان
 *
 * @package RefahYar
 * @since   2.3.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * ثبت منو
 *
 * priority 10 → قبل از زیرمنوها
 * (درس باگ ۲۱: زیرمنو نباید قبل از والد ثبت شود)
 */
add_action( 'admin_menu', function () {

	add_menu_page(
		'سامانه خدمات کارکنان رفاه‌یار',
		'سامانه خدمات کارکنان رفاه‌یار',
		'manage_options',
		'pz-hr',
		'pz_hr_page_setup',
		'dashicons-chart-bar',
		/* 🐛 باگ ۴۳ — نسخه ۳.۲۰.۰ · قبلاً ۲۷ (تداخل با پیام‌ها) */
		29
	);

	add_submenu_page( 'pz-hr', 'راه‌اندازی', 'راه‌اندازی',
		'manage_options', 'pz-hr', 'pz_hr_page_setup' );

	add_submenu_page( 'pz-hr', 'کارکنان', 'کارکنان',
		'manage_options', 'pz-hr-staff', 'pz_hr_page_staff' );

}, 10 );

/**
 * پیام‌های صفحه
 *
 * 🔴 باگ ۴۴ — نسخه ۳.۲۰.۱
 *
 * چه شد؟ در نسخه ۳.۲۰.۰ فایل hr-periods.php از بلوک
 * is_admin بیرون آمد و حالا **زودتر** از این فایل لود
 * می‌شود. آنجا هم همین تابع با نگهبان ساخته می‌شد.
 * نتیجه: این تعریفِ بدون‌نگهبان، خطای
 * «Cannot redeclare pz_hr_admin_notice» می‌داد و
 * کل پیشخوان سفید می‌شد.
 *
 * چرا تست نگرفت؟ الگوی جستجوی تکرارِ نام، `^function`
 * بود — یعنی تابعی که از ابتدای خط شروع شود. تابع داخل
 * `if ( ! function_exists(...) )` یک tab تورفتگی دارد و
 * از چشم تست افتاد. الگو اصلاح شد.
 *
 * حالا هر دو تعریف نگهبان دارند، پس ترتیب بارگذاری
 * هرچه باشد، خطا نمی‌دهد.
 */
if ( ! function_exists( 'pz_hr_admin_notice' ) ) {
	function pz_hr_admin_notice( $msg, $type = 'success' ) {
		printf(
			'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
			esc_attr( $type ), esc_html( $msg )
		);
	}
}


/* ═══════════════════════════════════════════════════
 *  صفحهٔ راه‌اندازی
 * ═══════════════════════════════════════════════════ */

function pz_hr_page_setup() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	global $wpdb;

	/* ---------- اقدامات ---------- */
	if ( isset( $_POST['pz_hr_setup'] ) && check_admin_referer( 'pz_hr_setup' ) ) {

		$do = sanitize_text_field( wp_unslash( $_POST['pz_hr_setup'] ) );

		if ( $do === 'tables' ) {
			delete_option( 'pz_hr_db_version' );   // اجبار به ساخت دوباره
			pz_hr_install();

			$e = get_option( 'pz_hr_install_errors', [] );
			$e
				? pz_hr_admin_notice( '⚠️ بعضی جدول‌ها ساخته نشدند: '
					. implode( ' | ', (array) $e ), 'error' )
				: pz_hr_admin_notice( '✅ هر ۷ جدول با موفقیت ساخته شد.' );
		}

		/* 🔧 ترمیم — نسخه ۲.۵.۱ */
		if ( $do === 'repair' ) {
			foreach ( [ 'forms', 'kpi', 'periods', 'evals', 'scores', 'log' ] as $rt ) {
				$tb = pz_hr_table( $rt );
				$ex = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tb ) );

				/* جدول ناقص یا خالیِ بی‌فایده حذف شود */
				if ( $ex !== $tb ) continue;
				if ( in_array( $rt, [ 'forms', 'kpi' ], true ) ) {
					$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tb}" );
					/* kpi با form_id=0 یعنی داده معیوب */
					if ( $rt === 'kpi' && $n ) {
						$bad = (int) $wpdb->get_var(
							"SELECT COUNT(*) FROM {$tb} WHERE form_id = 0" );
						if ( $bad === $n ) $wpdb->query( "DROP TABLE {$tb}" );
					}
				}
			}

			delete_option( 'pz_hr_db_version' );
			pz_hr_install();

			$e = get_option( 'pz_hr_install_errors', [] );
			$e
				? pz_hr_admin_notice( '⚠️ هنوز مشکل هست: '
					. implode( ' | ', (array) $e ), 'error' )
				: pz_hr_admin_notice( '✅ ترمیم انجام شد. حالا شاخص‌ها را دوباره درون‌ریزی کنید.' );
		}

		if ( $do === 'page' ) {
			$id = pz_hr_create_page();
			$id
				? pz_hr_admin_notice( 'برگهٔ سامانه ساخته شد.' )
				: pz_hr_admin_notice( 'ساخت برگه ناموفق بود.', 'error' );
		}

		if ( $do === 'import' ) {

			/* 📎 نسخه ۳.۵۰.۰ — حالا فایل هم پذیرفته می‌شود، نه فقط متن
			   (خواستهٔ فوری کارفرما: «نمی‌تونم فایل درون‌ریزی کنم، هیچی») */
			$src = pz_hr_read_import_source( 'pz_hr_csv', 'pz_hr_file' );

			/* ⚠️ اینجا نباید return بزنیم — این کد داخل تابعی است که
			   خودِ صفحه را هم چاپ می‌کند؛ return یعنی صفحهٔ سفید. */
			if ( $src['error'] !== '' ) {

				pz_hr_admin_notice( '⚠️ ' . $src['error'], 'error' );

			} else {

				pz_hr_admin_notice( $src['from'] === 'file'
					? '📎 از روی فایل خوانده شد.'
					: '📋 از روی متن چسبانده‌شده خوانده شد.' );

				$rep = pz_hr_import( $src['text'], false );

				pz_hr_admin_notice( sprintf(
					'جداکننده: %s · افزوده: %d · به‌روز: %d · رد: %d',
					$rep['delimiter'], $rep['added'], $rep['updated'], $rep['skipped']
				), $rep['errors'] ? 'warning' : 'success' );

				foreach ( array_slice( $rep['errors'], 0, 10 ) as $e ) {
					pz_hr_admin_notice( $e, 'error' );
				}
			}
		}

		if ( $do === 'period' ) {
			$y = (int) ( $_POST['pz_hr_year'] ?? 0 );
			$h = (int) ( $_POST['pz_hr_half'] ?? 1 );
			$r = pz_hr_create_period( $y, $h );
			pz_hr_admin_notice( $r[1], $r[0] ? 'success' : 'error' );
		}

		if ( $do === 'passwords' ) {
			$list = pz_hr_make_all_passwords();
			set_transient( 'pz_hr_last_pass', $list, HOUR_IN_SECONDS );
			pz_hr_admin_notice( sprintf(
				'برای %d نفر رمز ساخته شد — رمز هر نفر همان کد ملی خودش است.',
				count( $list ) ) );
		}

		/* ⭐ نسخه ۲.۷.۰ — بازنشانی رمز همه روی کد ملی */
		if ( $do === 'reset_all_nid' ) {
			$r = pz_hr_reset_all_to_nid(
				sanitize_text_field( wp_unslash( $_POST['pz_hr_confirm'] ?? '' ) ) );
			pz_hr_admin_notice( $r[1], $r[0] ? 'success' : 'error' );
		}
	}

	/* ---------- وضعیت ---------- */
	$has_tables = ( $wpdb->get_var( "SHOW TABLES LIKE '" . pz_hr_table( 'staff' ) . "'" )
	                === pz_hr_table( 'staff' ) );

	$n_staff = $has_tables
		? (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . pz_hr_table( 'staff' ) . " WHERE active=1" )
		: 0;

	$page_id  = (int) get_option( 'pz_hr_page_id', 0 );
	$has_page = $page_id && get_post_status( $page_id ) === 'publish';

	$forms  = $has_tables ? pz_hr_forms() : [];
	$ready  = $has_tables ? pz_hr_system_ready() : [ false, 'جدول‌ها ساخته نشده‌اند.' ];
	$period = $has_tables ? pz_hr_active_period() : null;
	$health = ( $has_tables && $n_staff ) ? pz_hr_health() : [];

	/* 🐛 باگ ۲۶ — بررسی واقعی همهٔ ۷ جدول، نه فقط staff */
	$need_tables = [ 'staff', 'periods', 'forms', 'kpi', 'evals', 'scores', 'log' ];
	$missing_t   = [];
	foreach ( $need_tables as $nt ) {
		$tb = pz_hr_table( $nt );
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tb ) ) !== $tb ) {
			$missing_t[] = $tb;
		}
	}
	$all_tables = empty( $missing_t );

	$steps = [
		[ 'ساخت جدول‌های دیتابیس', $all_tables ],
		[ 'ساخت برگهٔ سامانه', $has_page ],
		[ 'ورود اطلاعات کارکنان', $n_staff > 0 ],
		[ 'تعریف شاخص‌های ارزیابی', $ready[0] ],
		[ 'باز کردن دورهٔ ارزیابی', (bool) $period ],
	];
	$done = count( array_filter( array_column( $steps, 1 ) ) );
	?>
	<div class="wrap">
		<h1>🚀 راه‌اندازی سامانه خدمات کارکنان رفاه‌یار</h1>

		<div style="background:#fff;border:1px solid #ccd0d4;border-radius:8px;
			padding:20px;margin:20px 0;max-width:900px">

			<h2 style="margin-top:0">وضعیت — <?php
				echo esc_html( $done . ' از ' . count( $steps ) );
			?> مرحله</h2>

			<div style="background:#eee;border-radius:6px;height:10px;overflow:hidden;margin:14px 0">
				<div style="height:100%;width:<?php
					echo esc_attr( round( $done / count( $steps ) * 100 ) );
				?>%;background:#2e9f8b"></div>
			</div>

			<ol style="line-height:2.2;font-size:14px">
				<?php foreach ( $steps as $s ) : ?>
					<li><?php echo $s[1] ? '✅' : '⬜'; ?>
						<?php echo esc_html( $s[0] ); ?></li>
				<?php endforeach; ?>
			</ol>
		</div>

		<?php if ( $missing_t ) : ?>
			<div class="notice notice-error" style="max-width:900px">
				<p><b>🔴 این جدول‌ها ساخته نشده‌اند:</b></p>
				<ul style="list-style:disc;margin-inline-start:22px">
					<?php foreach ( $missing_t as $mt ) : ?>
						<li><code><?php echo esc_html( $mt ); ?></code></li>
					<?php endforeach; ?>
				</ul>
				<p>روی دکمهٔ <b>«ساخت جدول‌ها»</b> بزنید. اگر باز هم نساخت،
				   پیام خطای پایین را برای پشتیبانی بفرستید.</p>
				<?php $errs = get_option( 'pz_hr_install_errors', [] ); ?>
				<?php if ( $errs ) : ?>
					<pre style="background:#fff;padding:10px;overflow:auto;direction:ltr;
						text-align:left;font-size:12px"><?php
						echo esc_html( implode( "\n", (array) $errs ) );
					?></pre>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php /* هشدارهای سلامت داده */ ?>
		<?php if ( $health ) : ?>
			<div style="max-width:900px;margin-bottom:20px">
				<h2>🩺 بررسی سلامت داده</h2>
				<?php foreach ( $health as $h ) :
					$c = $h['level'] === 'error' ? '#d63638'
					   : ( $h['level'] === 'warn' ? '#dba617' : '#72aee6' ); ?>
					<div style="background:#fff;border-inline-start:4px solid <?php
						echo esc_attr( $c ); ?>;padding:12px 16px;margin-bottom:8px;
						border-radius:0 6px 6px 0">
						<b><?php echo esc_html( $h['title'] ); ?></b><br>
						<span style="color:#666;font-size:13px"><?php
							echo esc_html( $h['hint'] );
						?></span>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php /* گام ۱ */ ?>
		<div class="card" style="max-width:900px;margin-bottom:16px">
			<h2>۱) جدول‌های دیتابیس</h2>
			<p>هفت جدول لازم سامانه ساخته می‌شود. اجرای چندباره بی‌خطر است
			   و داده‌ای پاک نمی‌شود.</p>
			<form method="post">
				<?php wp_nonce_field( 'pz_hr_setup' ); ?>
				<button class="button button-primary" name="pz_hr_setup" value="tables">
					<?php echo $has_tables ? 'به‌روزرسانی جدول‌ها' : 'ساخت جدول‌ها'; ?>
				</button>
			</form>
		</div>

		<?php if ( $missing_t ) : ?>
			<div class="card" style="max-width:900px;margin-bottom:16px;border-color:#d63638">
				<h2 style="color:#d63638">🔧 ترمیم جدول‌های ناقص</h2>
				<p>اگر «ساخت جدول‌ها» کار نکرد، این دکمه جدول‌های
				   <b>ناقص</b> را حذف و از نو می‌سازد.</p>
				<p style="color:#666;font-size:13px">
					⚠️ فقط جدول‌هایی که ساخته نشده‌اند دست می‌خورند.
					اطلاعات کارکنان و ارزیابی‌ها <b>پاک نمی‌شود</b>.
				</p>
				<form method="post">
					<?php wp_nonce_field( 'pz_hr_setup' ); ?>
					<button class="button" name="pz_hr_setup" value="repair"
						onclick="return confirm('جدول‌های ناقص دوباره ساخته شوند؟')">
						🔧 ترمیم
					</button>
				</form>
			</div>
		<?php endif; ?>

		<?php /* گام ۲ */ ?>
		<div class="card" style="max-width:900px;margin-bottom:16px">
			<h2>۲) برگهٔ سامانه</h2>
			<?php if ( $has_page ) : ?>
				<p>✅ ساخته شده:
					<a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>"
						target="_blank"><?php
						echo esc_html( get_permalink( $page_id ) );
					?></a>
				</p>
			<?php else : ?>
				<p>برگه‌ای با الگوی «سامانه خدمات کارکنان رفاه‌یار» ساخته می‌شود
				   تا کارکنان از آن وارد شوند.</p>
				<form method="post">
					<?php wp_nonce_field( 'pz_hr_setup' ); ?>
					<button class="button button-primary" name="pz_hr_setup" value="page">
						ساخت خودکار برگه
					</button>
				</form>
			<?php endif; ?>
		</div>

		<?php /* گام ۳ */ ?>
		<div class="card" style="max-width:900px;margin-bottom:16px">
			<h2>۳) اطلاعات کارکنان</h2>
			<p>در حال حاضر <b><?php echo esc_html( $n_staff ); ?></b> نفر فعال ثبت شده‌اند.</p>
			<p style="color:#666;font-size:13px">
				محتوای فایل CSV را اینجا بچسبانید. جداکننده (کاما، Tab، سمی‌کالن)
				خودکار تشخیص داده می‌شود.<br>
				ستون‌های لازم: <code>کد ملی</code> · <code>نام</code> ·
				<code>نام خانوادگی</code><br>
				اختیاری: <code>کد پرسنلی</code> · <code>تلفن همراه</code> ·
				<code>محل خدمت</code> · <code>پست</code> ·
				<code>کد ملی سرپرست ۱</code> · <code>کد ملی سرپرست ۲</code> ·
				<code>نقش</code>
			</p>
			<?php /* 📎 نسخه ۳.۵۰.۰ — انتخاب فایل اضافه شد */ ?>
			<form method="post" enctype="multipart/form-data">
				<?php wp_nonce_field( 'pz_hr_setup' ); ?>

				<p style="background:#f0f6fc;border:1px solid #c5d9ed;border-radius:8px;padding:10px 12px">
					<b>📎 راه آسان:</b> فایل CSV را همین‌جا انتخاب کنید<br>
					<input type="file" name="pz_hr_file" accept=".csv,.txt,text/csv,text/plain"
						style="margin-top:6px">
					<span class="description" style="display:block;margin-top:6px">
						فایل باید <b>CSV UTF-8</b> باشد. در اکسل: «ذخیره به‌صورت» → CSV UTF-8
						(اگر ویندوزی ذخیره شده باشد هم خودکار تبدیل می‌شود).
					</span>
				</p>

				<p style="color:#666;margin:10px 0 4px">— یا اگر خواستید، متن را بچسبانید —</p>
				<textarea name="pz_hr_csv" rows="8" style="width:100%;font-family:monospace"
					placeholder="کد ملی,نام,نام خانوادگی,..."></textarea>

				<p><button class="button button-primary" name="pz_hr_setup" value="import">
					درون‌ریزی
				</button></p>
			</form>
		</div>

		<?php /* گام ۴ */ ?>
		<div class="card" style="max-width:900px;margin-bottom:16px">
			<h2>۴) شاخص‌های ارزیابی</h2>
			<?php if ( $ready[0] ) : ?>
				<p>✅ شاخص‌ها تعریف شده‌اند.
					<?php echo esc_html( count( $forms ) ); ?> فرم موجود است.</p>
			<?php else : ?>
				<p style="color:#d63638">⚠️ <?php echo esc_html( $ready[1] ); ?></p>
				<p style="color:#666;font-size:13px">
					⏸ منتظر دریافت لیست شاخص‌ها از واحد منابع انسانی.
					صفحهٔ درون‌ریزی شاخص‌ها در به‌روزرسانی بعدی اضافه می‌شود.
				</p>
			<?php endif; ?>
		</div>

		<?php /* گام ۵ */ ?>
		<div class="card" style="max-width:900px;margin-bottom:16px">
			<h2>۵) دورهٔ ارزیابی</h2>
			<?php if ( $period ) : ?>
				<p>✅ دورهٔ فعال: <b><?php echo esc_html( $period['title'] ); ?></b></p>
			<?php else : ?>
				<p>دوره‌ها هر ۶ ماه یک بار است.</p>
				<form method="post">
					<?php wp_nonce_field( 'pz_hr_setup' ); ?>
					<label>سال:
						<input type="number" name="pz_hr_year" value="1405"
							min="1400" max="1450" style="width:90px">
					</label>
					<label style="margin-inline-start:14px">نیم‌سال:
						<select name="pz_hr_half">
							<option value="1">اول (فروردین تا شهریور)</option>
							<option value="2">دوم (مهر تا اسفند)</option>
						</select>
					</label>
					<button class="button button-primary" name="pz_hr_setup" value="period"
						style="margin-inline-start:14px">باز کردن دوره</button>
				</form>
			<?php endif; ?>
		</div>

		<?php /* رمزها — نسخه ۲.۷.۰ */ ?>
		<div class="card" style="max-width:900px">
			<h2>🔑 رمز عبور کارکنان</h2>

			<div style="background:#e7f7ef;border-inline-start:4px solid #2e9f8b;
				padding:12px 16px;border-radius:0 8px 8px 0;margin-bottom:16px">
				<b>رمز اولیهٔ هر کارمند = کد ملی خودش</b><br>
				<span style="color:#555;font-size:13px">
					نیازی به پخش کردن فهرست رمز نیست. هر کس با کد ملی خودش
					وارد می‌شود و سامانه بلافاصله از او می‌خواهد رمز شخصی بگذارد.
				</span>
			</div>

			<?php
			$no_pass = $has_tables ? (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM " . pz_hr_table( 'staff' ) . "
				 WHERE active=1 AND pass_hash=''" ) : 0;

			$n_active = $has_tables ? (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM " . pz_hr_table( 'staff' ) . "
				 WHERE active=1" ) : 0;
			?>

			<p><b><?php echo esc_html( pz_sv_fa_num( $no_pass ) ); ?></b> نفر هنوز رمز ندارند.</p>

			<?php if ( $no_pass ) : ?>
				<form method="post">
					<?php wp_nonce_field( 'pz_hr_setup' ); ?>
					<button class="button button-primary" name="pz_hr_setup" value="passwords">
						🔑 ساخت رمز (کد ملی) برای <?php
							echo esc_html( pz_sv_fa_num( $no_pass ) );
						?> نفر بدون رمز
					</button>
				</form>
				<p style="color:#666;font-size:12.5px">
					کسانی که از قبل رمز دارند دست نمی‌خورند.
				</p>
			<?php else : ?>
				<p style="color:#2e9f8b">✅ همه رمز دارند.</p>
			<?php endif; ?>

			<?php /* بازنشانی همه — خطرناک */ ?>
			<?php if ( $n_active ) : ?>
				<div style="border:1px solid #d63638;border-radius:8px;
					padding:14px 18px;margin-top:20px;background:#fff8f8">
					<h3 style="margin:0 0 8px;color:#d63638">
						⚠️ بازنشانی رمز همهٔ <?php
							echo esc_html( pz_sv_fa_num( $n_active ) );
						?> نفر روی کد ملی
					</h3>
					<p style="font-size:13px;color:#555;margin-top:0">
						رمز <b>همه</b> — حتی کسانی که خودشان رمز شخصی گذاشته‌اند —
						به کد ملی برمی‌گردد و همه در ورود بعدی باید دوباره رمز بسازند.<br>
						<b>فقط وقتی استفاده کنید که واقعاً لازم است.</b>
					</p>
					<form method="post">
						<?php wp_nonce_field( 'pz_hr_setup' ); ?>
						<input type="text" name="pz_hr_confirm" style="width:180px"
							placeholder="بازنشانی همه">
						<button class="button" name="pz_hr_setup" value="reset_all_nid"
							style="color:#d63638"
							onclick="return confirm('مطمئنید؟ رمز همهٔ کارکنان به کد ملی برمی‌گردد.')">
							بازنشانی همه
						</button>
					</form>
					<p style="color:#666;font-size:12px;margin-bottom:0">
						برای اجرا باید عبارت <code>بازنشانی همه</code> را دقیقاً تایپ کنید.
					</p>
				</div>
			<?php endif; ?>

			<?php $last = get_transient( 'pz_hr_last_pass' ); ?>
			<?php if ( $last ) : ?>
				<div style="background:#fff3cd;border:1px solid #dba617;
					border-radius:6px;padding:14px;margin-top:16px">
					<b>فهرست کسانی که رمزشان تنظیم شد
					   (رمز = کد ملی · فقط یک ساعت نگه داشته می‌شود)</b>
					<textarea rows="10" style="width:100%;font-family:monospace;margin-top:10px"
						onclick="this.select()"><?php
						foreach ( $last as $nid => $d ) {
							echo esc_textarea( $nid . ' | ' . $d['name'] . ' | ' . $d['pass'] . "\n" );
						}
					?></textarea>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * ساخت برگهٔ سامانه
 */
function pz_hr_create_page() {
	$old = (int) get_option( 'pz_hr_page_id', 0 );
	if ( $old && get_post_status( $old ) === 'publish' ) return $old;

	$id = wp_insert_post( [
		'post_title'   => 'سامانه خدمات کارکنان رفاه‌یار',
		'post_name'    => 'hr',
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_content' => '',
	] );

	if ( is_wp_error( $id ) || ! $id ) return 0;

	update_post_meta( $id, '_wp_page_template', 'page-hr.php' );
	update_option( 'pz_hr_page_id', $id );
	pz_hr_log( 'create_page', 'page', $id );

	return (int) $id;
}

/* 🔄 نسخه ۳.۲۰.۰ — تابع pz_hr_create_period به
   inc/hr/hr-periods.php منتقل شد.

   چرا؟ چون صفحهٔ «مدیریت دوره‌ها» در سایت به آن نیاز
   دارد، ولی این فایل (hr-admin) به توابع hr-staff-crud
   وابسته است که فقط در پیشخوان لود می‌شوند.
   جای منطقی این تابع هم از اول کنار بقیهٔ توابع دوره بود. */


/* ═══════════════════════════════════════════════════
 *  صفحهٔ کارکنان
 * ═══════════════════════════════════════════════════ */

function pz_hr_page_staff() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	/* ---------- اقدامات ---------- */
	if ( isset( $_POST['pz_hr_do'] ) && check_admin_referer( 'pz_hr_staff' ) ) {

		$do = sanitize_text_field( wp_unslash( $_POST['pz_hr_do'] ) );
		$id = (int) ( $_POST['pz_hr_id'] ?? 0 );

		if ( $do === 'save' ) {
			$r = pz_hr_save_staff( wp_unslash( $_POST['s'] ?? [] ), $id );
			pz_hr_admin_notice( $r[1], $r[0] ? 'success' : 'error' );
		}

		if ( $do === 'off' ) {
			$r = pz_hr_deactivate( $id );
			pz_hr_admin_notice( $r[1], $r[0] ? 'success' : 'error' );
		}

		if ( $do === 'on' ) {
			$r = pz_hr_activate( $id );
			pz_hr_admin_notice( $r[1] );
		}

		if ( $do === 'del' ) {
			$r = pz_hr_delete_forever( $id,
				sanitize_text_field( wp_unslash( $_POST['pz_hr_confirm'] ?? '' ) ) );
			pz_hr_admin_notice( $r[1], $r[0] ? 'success' : 'error' );
		}

		if ( $do === 'pass' ) {
			$r = pz_hr_make_password( $id );
			$r[0]
				? pz_hr_admin_notice(
					'✅ رمز روی کد ملی تنظیم شد: ' . $r[2]
					. ' — کارمند با همین وارد می‌شود و باید رمز عوض کند.' )
				: pz_hr_admin_notice( $r[1], 'error' );
		}

		/* 🔑 ۶.۱۴.۰ — بازنشانی رمز همهٔ کارکنان از پیشخوان.
		   کارفرما: «چیزی اضافه نشده که، چجوری رمز رو ریست کنم؟»
		   دکمه را در ۶.۱۳.۰ فقط در فهرست سامانه (refahyar.example.ir/hr/) گذاشته
		   بودم؛ ولی کارفرما از همین صفحهٔ پیشخوان کار می‌کند. */
		if ( $do === 'pass_all' ) {
			$r = pz_hr_make_password_all();
			pz_hr_admin_notice( $r[1], $r[0] ? 'success' : 'error' );
		}

		if ( $do === 'move' ) {
			$r = pz_hr_reassign(
				sanitize_text_field( wp_unslash( $_POST['pz_hr_from'] ?? '' ) ),
				sanitize_text_field( wp_unslash( $_POST['pz_hr_to'] ?? '' ) )
			);
			pz_hr_admin_notice( $r[1], $r[0] ? 'success' : 'error' );
		}
	}

	$search = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
	$unit   = sanitize_text_field( wp_unslash( $_GET['unit'] ?? '' ) );
	$active = isset( $_GET['inactive'] ) ? 0 : 1;
	$paged  = max( 1, (int) ( $_GET['paged'] ?? 1 ) );

	$list = pz_hr_list_staff( [
		'search'   => $search,
		'unit'     => $unit,
		'active'   => $active,
		'page'     => $paged,
		'per_page' => 40,
	] );

	$edit = null;
	if ( isset( $_GET['edit'] ) ) {
		global $wpdb;
		$edit = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM " . pz_hr_table( 'staff' ) . " WHERE id = %d",
			(int) $_GET['edit']
		), ARRAY_A );
	}
	?>
	<div class="wrap">
		<h1>👥 کارکنان
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-hr-staff&edit=0' ) ); ?>"
				class="page-title-action">افزودن</a>
		</h1>

		<?php /* 🔑 ۶.۱۴.۰ — بازنشانی رمز همهٔ کارکنان فعال.
		        رمز هر کس روی کد ملی خودش می‌رود و در ورود اول مجبور است
		        رمز تازه بسازد. ⏳ برای چند صد نفر تا یک دقیقه طول می‌کشد. */ ?>
		<?php if ( ! isset( $_GET['edit'] ) ) : ?>
			<form method="post" style="margin:10px 0 18px">
				<?php wp_nonce_field( 'pz_hr_staff' ); ?>
				<button class="button" name="pz_hr_do" value="pass_all"
				        onclick="return confirm('🔑 رمز همهٔ کارکنان فعال روی کد ملی خودشان بازنشانی شود؟\n\n· هر کس با کد ملی وارد می‌شود و در ورود اول رمز تازه می‌سازد.\n\n⏳ برای چند صد نفر تا یک دقیقه طول می‌کشد — صفحه را نبندید.\n\nاین کار برگشت‌پذیر نیست.');"
				        style="color:#b32d2e;border-color:#b32d2e">🔑 بازنشانی رمز همهٔ کارکنان</button>
				<span class="description" style="margin-inline-start:8px">
					رمز هر کس = کد ملی خودش · در ورود اول باید عوضش کند
				</span>
			</form>
		<?php endif; ?>

		<?php /* ---------- فرم افزودن/ویرایش ---------- */ ?>
		<?php if ( isset( $_GET['edit'] ) ) : ?>
			<div class="card" style="max-width:900px;margin-bottom:20px">
				<h2><?php echo $edit ? 'ویرایش' : 'افزودن کارمند'; ?></h2>
				<form method="post">
					<?php wp_nonce_field( 'pz_hr_staff' ); ?>
					<input type="hidden" name="pz_hr_do" value="save">
					<input type="hidden" name="pz_hr_id"
						value="<?php echo esc_attr( $edit['id'] ?? 0 ); ?>">

					<table class="form-table">
						<tr><th>کد ملی *</th><td>
							<input name="s[nid]" required maxlength="10" dir="ltr"
								value="<?php echo esc_attr( $edit['nid'] ?? '' ); ?>">
						</td></tr>
						<tr><th>نام *</th><td>
							<input name="s[first_name]" required
								value="<?php echo esc_attr( $edit['first_name'] ?? '' ); ?>">
						</td></tr>
						<tr><th>نام خانوادگی *</th><td>
							<input name="s[last_name]" required
								value="<?php echo esc_attr( $edit['last_name'] ?? '' ); ?>">
						</td></tr>
						<tr><th>کد پرسنلی</th><td>
							<input name="s[emp_code]" dir="ltr"
								value="<?php echo esc_attr( $edit['emp_code'] ?? '' ); ?>">
						</td></tr>
						<tr><th>موبایل</th><td>
							<input name="s[mobile]" dir="ltr"
								value="<?php echo esc_attr( $edit['mobile'] ?? '' ); ?>">
						</td></tr>
						<tr><th>واحد</th><td>
							<input name="s[unit]" list="pzUnits"
								value="<?php echo esc_attr( $edit['unit'] ?? '' ); ?>">
							<datalist id="pzUnits">
								<?php foreach ( pz_hr_units() as $u ) : ?>
									<option value="<?php echo esc_attr( $u ); ?>">
								<?php endforeach; ?>
							</datalist>
						</td></tr>
						<tr><th>پست سازمانی</th><td>
							<input name="s[post]" style="width:340px"
								value="<?php echo esc_attr( $edit['post'] ?? '' ); ?>">
						</td></tr>
						<tr><th>کد ملی سرپرست ۱</th><td>
							<input name="s[manager_nid]" dir="ltr" maxlength="10"
								value="<?php echo esc_attr( $edit['manager_nid'] ?? '' ); ?>">
							<p class="description">نمره می‌دهد و پرونده را می‌بیند</p>
						</td></tr>
						<tr><th>کد ملی سرپرست ۲</th><td>
							<input name="s[manager2_nid]" dir="ltr" maxlength="10"
								value="<?php echo esc_attr( $edit['manager2_nid'] ?? '' ); ?>">
							<p class="description">او هم نمره می‌دهد — ولی نظر یکدیگر را نمی‌بینند</p>
						</td></tr>
						<tr><th>نقش</th><td>
							<select name="s[role]">
								<?php foreach ( pz_hr_roles() as $k => $v ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>"
										<?php selected( $edit['role'] ?? 'staff', $k ); ?>>
										<?php echo esc_html( $v ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td></tr>
						<tr><th>ارزیابی</th><td>
							<label><input type="checkbox" name="s[self_eval]" value="1"
								<?php checked( $edit['self_eval'] ?? 1, 1 ); ?>>
								خودارزیابی داشته باشد</label><br>
							<label><input type="checkbox" name="s[mgr_eval]" value="1"
								<?php checked( $edit['mgr_eval'] ?? 1, 1 ); ?>>
								ارزیابی سرپرست داشته باشد</label>
						</td></tr>
					</table>

					<p>
						<button class="button button-primary">ذخیره</button>
						<a class="button" href="<?php
							echo esc_url( admin_url( 'admin.php?page=pz-hr-staff' ) );
						?>">انصراف</a>
					</p>
				</form>
			</div>
		<?php endif; ?>

		<?php /* ---------- جستجو ---------- */ ?>
		<form method="get" style="margin-bottom:14px">
			<input type="hidden" name="page" value="pz-hr-staff">
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>"
				placeholder="نام، کد ملی، موبایل…">
			<select name="unit">
				<option value="">— همهٔ واحدها —</option>
				<?php foreach ( pz_hr_units() as $u ) : ?>
					<option value="<?php echo esc_attr( $u ); ?>"
						<?php selected( $unit, $u ); ?>><?php echo esc_html( $u ); ?></option>
				<?php endforeach; ?>
			</select>
			<label style="margin-inline-start:10px">
				<input type="checkbox" name="inactive" value="1"
					<?php checked( $active, 0 ); ?>> فقط غیرفعال‌ها
			</label>
			<button class="button">جستجو</button>
		</form>

		<p><b><?php echo esc_html( $list['total'] ); ?></b> نفر</p>

		<table class="wp-list-table widefat fixed striped">
			<thead><tr>
				<th style="width:130px">نام</th>
				<th style="width:95px">کد ملی</th>
				<th>پست / واحد</th>
				<th style="width:110px">نقش</th>
				<th style="width:120px">سرپرست</th>
				<th style="width:60px">نمره</th>
				<th style="width:210px">اقدام</th>
			</tr></thead>
			<tbody>
			<?php if ( ! $list['rows'] ) : ?>
				<tr><td colspan="7">موردی پیدا نشد.</td></tr>
			<?php endif; ?>

			<?php foreach ( $list['rows'] as $r ) :
				$m1 = $r['manager_nid'] ? pz_hr_staff( $r['manager_nid'] ) : null;
				$m2 = $r['manager2_nid'] ? pz_hr_staff( $r['manager2_nid'] ) : null;
				/* 👑 نسخه ۲.۹.۰ — ردیف مدیرعامل نشانه‌گذاری و محافظت می‌شود */
				$is_ceo = ( $r['role'] ?? '' ) === 'ceo'
				        && ( ! function_exists( 'pz_hr_opt' ) || pz_hr_opt( 'ceo_hidden_admin' ) );
				?>
				<tr<?php echo $is_ceo
					? ' style="background:#f3ebff;border-inline-start:4px solid #7c3aed"' : ''; ?>>
					<td>
						<b><?php echo esc_html( pz_hr_name( $r ) ); ?></b>
						<?php if ( $is_ceo ) : ?>
							<br><span style="font-size:11px;color:#7c3aed;font-weight:700"
								title="این ردیف محافظت‌شده است">👑 محافظت‌شده</span>
						<?php endif; ?>
					</td>
					<td dir="ltr"><?php echo esc_html( $r['nid'] ); ?></td>
					<td><?php echo esc_html( $r['post'] ); ?>
						<br><span style="color:#666;font-size:12px"><?php
							echo esc_html( $r['unit'] );
						?></span></td>
					<td><?php echo esc_html( pz_hr_role_label( $r['role'] ) ); ?></td>
					<td style="font-size:12px">
						<?php echo $m1 ? esc_html( pz_hr_name( $m1 ) ) : '—'; ?>
						<?php if ( $m2 ) : ?>
							<br><?php echo esc_html( pz_hr_name( $m2 ) ); ?>
						<?php endif; ?>
					</td>
					<td style="text-align:center"><?php
						echo esc_html( pz_hr_eval_count( $r ) );
					?></td>
					<td>
						<a class="button button-small" href="<?php
							echo esc_url( admin_url( 'admin.php?page=pz-hr-staff&edit=' . $r['id'] ) );
						?>">ویرایش</a>

						<form method="post" style="display:inline">
							<?php wp_nonce_field( 'pz_hr_staff' ); ?>
							<input type="hidden" name="pz_hr_id" value="<?php echo esc_attr( $r['id'] ); ?>">
							<?php if ( $is_ceo ) : ?>
								<?php /* 👑 مدیرعامل غیرفعال نمی‌شود — نسخه ۲.۹.۰ */ ?>
								<button class="button button-small" disabled
									title="مدیرعامل محافظت‌شده است">غیرفعال</button>
							<?php elseif ( (int) $r['active'] === 1 ) : ?>
								<button class="button button-small" name="pz_hr_do" value="off"
									onclick="return confirm('غیرفعال شود؟ سوابقش حفظ می‌شود.')">
									غیرفعال</button>
							<?php else : ?>
								<button class="button button-small" name="pz_hr_do" value="on">
									فعال</button>
							<?php endif; ?>
							<button class="button button-small" name="pz_hr_do" value="pass"
								onclick="return confirm('رمز جدید ساخته شود؟')">رمز</button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<?php if ( $list['pages'] > 1 ) : ?>
			<div class="tablenav"><div class="tablenav-pages">
				<?php echo paginate_links( [
					'base'    => add_query_arg( 'paged', '%#%' ),
					'format'  => '',
					'current' => $paged,
					'total'   => $list['pages'],
				] ); ?>
			</div></div>
		<?php endif; ?>

		<?php /* جابه‌جایی گروهی */ ?>
		<div class="card" style="max-width:900px;margin-top:24px">
			<h2>🔀 جابه‌جایی گروهی سرپرست</h2>
			<p style="color:#666;font-size:13px">
				وقتی سرپرستی می‌رود، همهٔ زیرمجموعه‌اش را یکجا منتقل کنید.
			</p>
			<form method="post">
				<?php wp_nonce_field( 'pz_hr_staff' ); ?>
				<input type="hidden" name="pz_hr_do" value="move">
				<label>از کد ملی:
					<input name="pz_hr_from" dir="ltr" maxlength="10" required>
				</label>
				<label style="margin-inline-start:12px">به کد ملی:
					<input name="pz_hr_to" dir="ltr" maxlength="10">
				</label>
				<button class="button" style="margin-inline-start:12px"
					onclick="return confirm('مطمئنید؟')">انتقال</button>
			</form>
		</div>
	</div>
	<?php
}
