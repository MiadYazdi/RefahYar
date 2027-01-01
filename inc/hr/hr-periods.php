<?php
/**
 * سامانه ارزیابی عملکرد — مدیریت دوره‌های ارزیابی
 *
 * ⚠️ هیچ جدول جدیدی ساخته نمی‌شود. همان جدول wp_pz_hr_periods
 *    که از نسخه ۲.۰.۰ وجود دارد استفاده می‌شود.
 *    برای هر دورهٔ جدید فقط یک ردیف تازه اضافه می‌شود و
 *    ارزیابی‌های دوره‌های قبلی با period_id خودشان دست‌نخورده می‌مانند.
 *
 * قابلیت‌ها:
 *  · فهرست همهٔ دوره‌ها با آمار ارزیابی هر کدام
 *  · ساخت دورهٔ جدید (سال شمسی + نیم‌سال)
 *  · بستن دوره (دیگر کسی نمی‌تواند نمره بدهد)
 *  · باز کردن دوباره
 *  · فعال کردن یک دورهٔ بسته
 *  · حذف دورهٔ خالی (فقط اگر هیچ ارزیابی نداشته باشد)
 *
 * @package RefahYar
 * @since   2.6.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* 🛡 نگهبان نسخه ۳.۲۰.۰
   این فایل حالا در سایت هم لود می‌شود (برای صفحهٔ مدیریت
   دوره‌ها). ولی pz_hr_admin_notice در hr-admin.php تعریف
   شده که فقط در پیشخوان می‌آید.

   صفحهٔ پیشخوانِ همین فایل از آن استفاده می‌کند، پس اگر
   موجود نبود اینجا می‌سازیمش تا هیچ‌وقت خطای
   «undefined function» نگیریم. */
if ( ! function_exists( 'pz_hr_admin_notice' ) ) {
	function pz_hr_admin_notice( $msg, $type = 'success' ) {
		if ( ! is_admin() ) return;   /* در سایت پیام دیگری نشان داده می‌شود */
		printf(
			'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
			esc_attr( $type ), esc_html( $msg )
		);
	}
}



/* ═══════════════════════════════════════════════════
 *  منو
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_menu', function () {

	add_submenu_page( 'pz-hr', 'دوره‌های ارزیابی', 'دوره‌ها',
		'manage_options', 'pz-hr-periods', 'pz_hr_page_periods' );

}, 11 );


/* ═══════════════════════════════════════════════════
 *  توابع کمکی
 * ═══════════════════════════════════════════════════ */

/* 🐛 نسخه ۳.۵.۱ — pz_hr_table_exists() به hr-core.php منتقل شد
   چون داشبورد صفحهٔ عمومی هم به آن نیاز دارد. */



/**
 * آمار یک دوره
 *
 * @param int $pid شناسهٔ دوره
 * @return array
 */
function pz_hr_period_stats( $pid ) {
	global $wpdb;

	$ev  = pz_hr_table( 'evals' );
	$pid = (int) $pid;

	$out = [
		'total'     => 0,
		'draft'     => 0,
		'submitted' => 0,
		'approved'  => 0,
		'returned'  => 0,
	];

	if ( ! pz_hr_table_exists( 'evals' ) ) {
		return $out;
	}

	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT status, COUNT(*) AS n FROM {$ev}
		 WHERE period_id = %d GROUP BY status", $pid
	), ARRAY_A );

	foreach ( (array) $rows as $r ) {
		$s = (string) $r['status'];
		$n = (int) $r['n'];
		$out['total'] += $n;
		if ( isset( $out[ $s ] ) ) {
			$out[ $s ] = $n;
		}
	}

	return $out;
}


/**
 * بستن یک دوره
 *
 * @param int $pid
 * @return array [bool, string]
 */
function pz_hr_close_period( $pid ) {
	global $wpdb;

	$pid = (int) $pid;
	$t   = pz_hr_table( 'periods' );

	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$t} WHERE id = %d", $pid ), ARRAY_A );

	if ( ! $row ) {
		return [ false, 'دوره پیدا نشد.' ];
	}

	if ( $row['status'] === 'closed' ) {
		return [ false, 'این دوره از قبل بسته است.' ];
	}

	$wpdb->update( $t, [ 'status' => 'closed' ], [ 'id' => $pid ] );
	pz_hr_log( 'close_period', 'periods', $pid, $row['title'] );

	return [ true, 'دوره بسته شد: ' . $row['title'] ];
}


/* 🔄 نسخه ۳.۲۰.۰ — از hr-admin.php به اینجا آمد،
   چون صفحهٔ «مدیریت دوره‌ها» در سایت به آن نیاز دارد
   و hr-admin فقط در پیشخوان لود می‌شود. */
/**
 * ساخت دورهٔ ارزیابی
 */
function pz_hr_create_period( $year, $half ) {
	global $wpdb;

	$year = (int) $year;
	$half = ( (int) $half === 2 ) ? 2 : 1;

	if ( $year < 1400 || $year > 1450 ) {
		return [ false, 'سال نامعتبر است.' ];
	}

	$t = pz_hr_table( 'periods' );

	$dup = $wpdb->get_var( $wpdb->prepare(
		"SELECT id FROM {$t} WHERE year_fa = %d AND half = %d", $year, $half
	) );
	if ( $dup ) {
		$wpdb->update( $t, [ 'status' => 'open' ], [ 'id' => $dup ] );
		return [ true, 'این دوره از قبل بود و دوباره باز شد.' ];
	}

	/* دورهٔ باز قبلی بسته شود — فقط یک دوره همزمان باز */
	$wpdb->update( $t, [ 'status' => 'closed' ], [ 'status' => 'open' ] );

	$title = sprintf( 'ارزیابی %s — %s',
		pz_sv_fa_num( $year ), pz_hr_half_label( $half ) );

	$wpdb->insert( $t, [
		'title'      => $title,
		'year_fa'    => $year,
		'half'       => $half,
		'status'     => 'open',
		'created_at' => current_time( 'mysql' ),
	] );

	pz_hr_log( 'create_period', 'periods', (int) $wpdb->insert_id, $title );

	return [ true, 'دوره باز شد: ' . $title ];
}


/**
 * باز کردن یک دوره — دورهٔ باز قبلی خودکار بسته می‌شود
 *
 * @param int $pid
 * @return array [bool, string]
 */
function pz_hr_open_period( $pid ) {
	global $wpdb;

	$pid = (int) $pid;
	$t   = pz_hr_table( 'periods' );

	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$t} WHERE id = %d", $pid ), ARRAY_A );

	if ( ! $row ) {
		return [ false, 'دوره پیدا نشد.' ];
	}

	if ( $row['status'] === 'open' ) {
		return [ false, 'این دوره از قبل باز است.' ];
	}

	/* فقط یک دوره همزمان باز باشد */
	$wpdb->update( $t, [ 'status' => 'closed' ], [ 'status' => 'open' ] );
	$wpdb->update( $t, [ 'status' => 'open' ],   [ 'id' => $pid ] );

	pz_hr_log( 'open_period', 'periods', $pid, $row['title'] );

	return [ true, 'دوره باز شد: ' . $row['title'] ];
}


/**
 * حذف یک دوره — فقط اگر هیچ ارزیابی نداشته باشد
 *
 * @param int $pid
 * @return array [bool, string]
 */
function pz_hr_delete_period( $pid ) {
	global $wpdb;

	$pid = (int) $pid;
	$t   = pz_hr_table( 'periods' );

	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$t} WHERE id = %d", $pid ), ARRAY_A );

	if ( ! $row ) {
		return [ false, 'دوره پیدا نشد.' ];
	}

	$st = pz_hr_period_stats( $pid );

	if ( $st['total'] > 0 ) {
		return [ false, sprintf(
			'حذف نشد — این دوره %s ارزیابی ثبت‌شده دارد. برای حفظ سوابق حذف نمی‌شود. اگر نمی‌خواهید استفاده شود آن را «ببندید».',
			pz_sv_fa_num( $st['total'] )
		) ];
	}

	$wpdb->delete( $t, [ 'id' => $pid ] );
	pz_hr_log( 'delete_period', 'periods', $pid, $row['title'] );

	return [ true, 'دورهٔ خالی حذف شد: ' . $row['title'] ];
}


/**
 * 🧹 پاک کردن همهٔ ارزیابی‌های یک دوره — نسخه ۳.۳.۰
 *
 * خواستهٔ کارفرما بعد از تست موفق:
 *   «این تستی که انجام دادم رو هم پاک کن»
 *
 * ⚠️ غیرقابل بازگشت — با تأیید دومرحله‌ای محافظت می‌شود.
 *
 * چه چیزی پاک می‌شود:
 *   ✅ ردیف‌های wp_pz_hr_evals آن دوره
 *   ✅ ردیف‌های wp_pz_hr_scores مربوط به آن‌ها (نمرهٔ هر شاخص)
 *
 * چه چیزی دست نمی‌خورد:
 *   ✅ کارکنان · رمزها · فرم‌ها · شاخص‌ها · خود دوره · تنظیمات
 *
 * @param int    $pid     شناسهٔ دوره
 * @param string $confirm عبارت تأیید
 * @return array [ ok, message, count ]
 */
function pz_hr_wipe_period_evals( $pid, $confirm = '' ) {
	global $wpdb;

	if ( trim( (string) $confirm ) !== 'پاک کن' ) {
		return [ false, 'برای پاک کردن باید عبارت «پاک کن» را دقیقاً تایپ کنید.', 0 ];
	}

	$pid = (int) $pid;
	$t   = pz_hr_table( 'periods' );

	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$t} WHERE id = %d", $pid ), ARRAY_A );

	if ( ! $row ) {
		return [ false, 'دوره پیدا نشد.', 0 ];
	}

	if ( ! pz_hr_table_exists( 'evals' ) || ! pz_hr_table_exists( 'scores' ) ) {
		return [ false, 'جدول‌های ارزیابی ساخته نشده‌اند.', 0 ];
	}

	$ev = pz_hr_table( 'evals' );
	$sc = pz_hr_table( 'scores' );

	/* شناسهٔ ارزیابی‌های این دوره */
	$ids = $wpdb->get_col( $wpdb->prepare(
		"SELECT id FROM {$ev} WHERE period_id = %d", $pid ) );

	$n = count( (array) $ids );

	if ( ! $n ) {
		return [ false, 'این دوره هیچ ارزیابی‌ای ندارد — چیزی برای پاک کردن نیست.', 0 ];
	}

	/* ۱) نمرهٔ تک‌تک شاخص‌ها — اول این، چون به eval_id وابسته است */
	$ph = implode( ',', array_fill( 0, $n, '%d' ) );
	$wpdb->query( $wpdb->prepare(
		"DELETE FROM {$sc} WHERE eval_id IN ({$ph})", $ids ) );

	$n_sc = (int) $wpdb->rows_affected;

	/* ۲) خود ارزیابی‌ها */
	$wpdb->query( $wpdb->prepare(
		"DELETE FROM {$ev} WHERE period_id = %d", $pid ) );

	$n_ev = (int) $wpdb->rows_affected;

	pz_hr_log( 'wipe_evals', 'periods', $pid, sprintf(
		'%s · %d ارزیابی و %d نمرهٔ شاخص پاک شد',
		$row['title'], $n_ev, $n_sc
	) );

	return [ true, sprintf(
		'✅ %s ارزیابی و %s نمرهٔ شاخص پاک شد. کارکنان، فرم‌ها و رمزها دست نخوردند.',
		pz_sv_fa_num( $n_ev ), pz_sv_fa_num( $n_sc )
	), $n_ev ];
}


/* ═══════════════════════════════════════════════════
 *  صفحه
 * ═══════════════════════════════════════════════════ */

function pz_hr_page_periods() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	if ( ! pz_hr_table_exists( 'periods' ) ) {
		echo '<div class="wrap"><h1>🗓 دوره‌های ارزیابی</h1>';
		echo '<div class="notice notice-error"><p>جدول <code>'
			. esc_html( pz_hr_table( 'periods' ) )
			. '</code> ساخته نشده. اول به صفحهٔ <b>🚀 راه‌اندازی</b> بروید'
			. ' و «ساخت جدول‌ها» را بزنید.</p></div></div>';
		return;
	}

	/* ---------- اقدامات ---------- */
	if ( isset( $_POST['pz_hr_pd'] ) && check_admin_referer( 'pz_hr_periods' ) ) {

		$do  = sanitize_text_field( wp_unslash( $_POST['pz_hr_pd'] ) );
		$pid = (int) ( $_POST['pz_hr_pid'] ?? 0 );

		if ( $do === 'create' ) {
			$y = (int) ( $_POST['pz_hr_year'] ?? 0 );
			$h = (int) ( $_POST['pz_hr_half'] ?? 1 );
			$r = pz_hr_create_period( $y, $h );
			pz_hr_admin_notice( $r[1], $r[0] ? 'success' : 'error' );
		}

		if ( $do === 'close' ) {
			$r = pz_hr_close_period( $pid );
			pz_hr_admin_notice( $r[1], $r[0] ? 'success' : 'error' );
		}

		if ( $do === 'open' ) {
			$r = pz_hr_open_period( $pid );
			pz_hr_admin_notice( $r[1], $r[0] ? 'success' : 'error' );
		}

		/* 🧹 پاک کردن ارزیابی‌های آزمایشی — نسخه ۳.۳.۰ */
		if ( $do === 'wipe' ) {
			$r = pz_hr_wipe_period_evals( $pid,
				sanitize_text_field( wp_unslash( $_POST['pz_hr_confirm'] ?? '' ) ) );
			pz_hr_admin_notice( $r[1], $r[0] ? 'success' : 'error' );
		}

		if ( $do === 'delete' ) {
			$r = pz_hr_delete_period( $pid );
			pz_hr_admin_notice( $r[1], $r[0] ? 'success' : 'error' );
		}
	}

	$periods = pz_hr_periods();
	$active  = pz_hr_active_period();

	/* پیشنهاد سال و نیم‌سال بعدی — فقط پیشنهاد، تصمیم با مدیر */
	$sug_y = 1405;
	$sug_h = 1;
	if ( $periods ) {
		$last  = $periods[0];
		$sug_y = (int) $last['year_fa'];
		$sug_h = (int) $last['half'] === 1 ? 2 : 1;
		if ( $sug_h === 1 ) $sug_y++;
	}
	?>
	<div class="wrap">
		<h1>🗓 دوره‌های ارزیابی</h1>

		<?php /* نسخه ۲.۷.۱ — قبلاً notice وردپرس بود که از بقیهٔ کادرها
		         پهن‌تر و بزرگ‌تر می‌شد. حالا دقیقاً هم‌اندازهٔ بقیه. */ ?>
		<div class="card" style="max-width:900px;margin-bottom:18px;
			border-inline-start:4px solid #72aee6">
			<p style="margin-top:0;font-size:13px">
				<b>هر دوره کاملاً جداست.</b> وقتی دورهٔ جدید می‌سازید هیچ داده‌ای
				پاک نمی‌شود و <b>دیتابیس جدیدی لازم نیست</b> — ارزیابی‌های دوره‌های
				قبلی سر جایشان می‌مانند و همیشه قابل مشاهده‌اند.
			</p>
			<p style="color:#666;font-size:13px;margin-bottom:0">
				فقط <b>یک دوره</b> می‌تواند همزمان باز باشد. وقتی دورهٔ جدید را باز
				می‌کنید، دورهٔ قبلی خودکار بسته می‌شود.
			</p>
		</div>

		<?php /* ---------- دورهٔ فعال ---------- */ ?>
		<div class="card" style="max-width:900px;margin-bottom:18px">
			<h2 style="margin-top:0">وضعیت فعلی</h2>
			<?php if ( $active ) : ?>
				<p style="font-size:15px">
					🟢 دورهٔ باز:
					<b style="color:#2e9f8b"><?php echo esc_html( $active['title'] ); ?></b>
				</p>
				<?php $ast = pz_hr_period_stats( (int) $active['id'] ); ?>
				<p style="color:#666;font-size:13px">
					<?php echo esc_html( pz_sv_fa_num( $ast['total'] ) ); ?> ارزیابی ثبت شده ·
					<?php echo esc_html( pz_sv_fa_num( $ast['draft'] ) ); ?> پیش‌نویس ·
					<?php echo esc_html( pz_sv_fa_num( $ast['submitted'] ) ); ?> منتظر تأیید ·
					<?php echo esc_html( pz_sv_fa_num( $ast['approved'] ) ); ?> تأییدشده
				</p>
			<?php else : ?>
				<p style="color:#d63638;font-size:15px">
					🔴 هیچ دورهٔ بازی وجود ندارد — کارکنان نمی‌توانند نمره بدهند.
				</p>
			<?php endif; ?>
		</div>

		<?php /* ---------- ساخت دورهٔ جدید ---------- */ ?>
		<div class="card" style="max-width:900px;margin-bottom:18px">
			<h2 style="margin-top:0">➕ ساخت دورهٔ جدید</h2>
			<p class="description">
				دوره‌ها هر ۶ ماه یک بار است. سال شمسی و نیم‌سال را انتخاب کنید.
			</p>
			<form method="post">
				<?php wp_nonce_field( 'pz_hr_periods' ); ?>
				<label>سال شمسی:
					<input type="number" name="pz_hr_year"
						value="<?php echo esc_attr( $sug_y ); ?>"
						min="1400" max="1450" style="width:100px">
				</label>
				<label style="margin-inline-start:16px">نیم‌سال:
					<select name="pz_hr_half">
						<option value="1" <?php selected( $sug_h, 1 ); ?>>
							اول (فروردین تا شهریور)</option>
						<option value="2" <?php selected( $sug_h, 2 ); ?>>
							دوم (مهر تا اسفند)</option>
					</select>
				</label>
				<button class="button button-primary" name="pz_hr_pd" value="create"
					style="margin-inline-start:16px"
					onclick="return confirm('دورهٔ جدید ساخته شود؟ دورهٔ باز فعلی بسته می‌شود.')">
					ساخت و باز کردن
				</button>
			</form>
			<p style="color:#666;font-size:12.5px;margin-bottom:0">
				پیشنهاد بر اساس آخرین دوره پر شده — می‌توانید تغییر دهید.
			</p>
		</div>

		<?php /* ---------- فهرست دوره‌ها ---------- */ ?>
		<h2>همهٔ دوره‌ها (<?php echo esc_html( pz_sv_fa_num( count( $periods ) ) ); ?>)</h2>

		<?php if ( ! $periods ) : ?>
			<div class="notice notice-warning inline"><p>
				هنوز هیچ دوره‌ای ساخته نشده. از کادر بالا اولین دوره را بسازید.
			</p></div>
		<?php else : ?>
			<?php /* نسخه ۲.۷.۱ — بدون max-width تا مثل بقیهٔ جدول‌های
			         سامانه (کارکنان · فرم‌ها · تأیید) تمام عرض بگیرد */ ?>
			<table class="wp-list-table widefat fixed striped">
				<thead><tr>
					<th style="width:230px">عنوان دوره</th>
					<th style="width:90px">وضعیت</th>
					<th style="width:75px">کل</th>
					<th style="width:85px">پیش‌نویس</th>
					<th style="width:95px">منتظر تأیید</th>
					<th style="width:90px">تأییدشده</th>
					<th style="width:120px">تاریخ ساخت</th>
					<th>اقدام</th>
				</tr></thead>
				<tbody>
				<?php foreach ( $periods as $p ) :
					$pid  = (int) $p['id'];
					$st   = pz_hr_period_stats( $pid );
					$open = $p['status'] === 'open'; ?>
					<tr<?php echo $open ? ' style="background:#e7f7ef"' : ''; ?>>
						<td><b><?php echo esc_html( $p['title'] ); ?></b></td>
						<td>
							<?php if ( $open ) : ?>
								<span style="color:#2e9f8b;font-weight:700">🟢 باز</span>
							<?php else : ?>
								<span style="color:#888">⚪ بسته</span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( pz_sv_fa_num( $st['total'] ) ); ?></td>
						<td><?php echo esc_html( pz_sv_fa_num( $st['draft'] ) ); ?></td>
						<td><?php echo esc_html( pz_sv_fa_num( $st['submitted'] ) ); ?></td>
						<td><?php echo esc_html( pz_sv_fa_num( $st['approved'] ) ); ?></td>
						<td style="font-size:12px;color:#666"><?php
							echo esc_html( mysql2date( 'Y/m/d', $p['created_at'] ) );
						?></td>
						<td>
							<form method="post" style="display:inline">
								<?php wp_nonce_field( 'pz_hr_periods' ); ?>
								<input type="hidden" name="pz_hr_pid"
									value="<?php echo esc_attr( $pid ); ?>">
								<?php if ( $open ) : ?>
									<button class="button button-small" name="pz_hr_pd" value="close"
										onclick="return confirm('این دوره بسته شود؟ بعد از بستن کسی نمی‌تواند نمره بدهد. داده‌ها محفوظ می‌ماند.')">
										🔒 بستن
									</button>
								<?php else : ?>
									<button class="button button-small button-primary"
										name="pz_hr_pd" value="open"
										onclick="return confirm('این دوره باز شود؟ دورهٔ باز فعلی بسته می‌شود.')">
										🔓 باز کردن
									</button>
								<?php endif; ?>

								<?php if ( $st['total'] === 0 ) : ?>
									<button class="button button-small" name="pz_hr_pd" value="delete"
										style="color:#d63638"
										onclick="return confirm('این دورهٔ خالی حذف شود؟')">
										🗑
									</button>
								<?php endif; ?>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<?php /* ---------- 🧹 پاک کردن ارزیابی‌های آزمایشی — نسخه ۳.۳.۰ ---------- */ ?>
		<?php if ( $active ) :
			$ast2 = pz_hr_period_stats( (int) $active['id'] );
			?>
			<div class="card" style="max-width:900px;margin-top:22px;border-color:#d63638">
				<h2 style="margin-top:0;color:#d63638">🧹 پاک کردن ارزیابی‌های دورهٔ فعال</h2>

				<p>
					دورهٔ <b><?php echo esc_html( $active['title'] ); ?></b> در حال حاضر
					<b><?php echo esc_html( pz_sv_fa_num( $ast2['total'] ) ); ?></b>
					ارزیابی ثبت‌شده دارد.
				</p>

				<div style="background:#e7f7ef;border-inline-start:4px solid #2e9f8b;
					padding:12px 16px;border-radius:0 8px 8px 0;margin-bottom:14px">
					<b>✅ چه چیزی دست نمی‌خورد:</b><br>
					<span style="font-size:13px;color:#555">
						کارکنان · رمزهای عبور · فرم‌ها و شاخص‌ها · خود دوره · تنظیمات
					</span>
				</div>

				<div style="background:#fff8f8;border-inline-start:4px solid #d63638;
					padding:12px 16px;border-radius:0 8px 8px 0;margin-bottom:14px">
					<b>🔴 چه چیزی پاک می‌شود:</b><br>
					<span style="font-size:13px;color:#555">
						همهٔ نمره‌ها و نظرات ثبت‌شده در این دوره —
						<b>غیرقابل بازگشت</b>
					</span>
				</div>

				<p class="description">
					کاربرد: بعد از تست آزمایشی، برای اینکه دوره تمیز شروع شود.
				</p>

				<form method="post">
					<?php wp_nonce_field( 'pz_hr_periods' ); ?>
					<input type="hidden" name="pz_hr_pid"
						value="<?php echo esc_attr( (int) $active['id'] ); ?>">
					<input type="text" name="pz_hr_confirm" style="width:180px"
						placeholder="پاک کن" autocomplete="off">
					<button class="button" name="pz_hr_pd" value="wipe"
						style="color:#d63638"
						onclick="return confirm('مطمئنید؟ همهٔ ارزیابی‌های این دوره برای همیشه پاک می‌شوند.')">
						🧹 پاک کردن ارزیابی‌ها
					</button>
				</form>

				<p style="color:#666;font-size:12px;margin-bottom:0">
					برای اجرا باید عبارت <code>پاک کن</code> را دقیقاً تایپ کنید.
				</p>
			</div>
		<?php endif; ?>

		<?php /* ---------- راهنما ---------- */ ?>
		<div class="card" style="max-width:900px;margin-top:22px">
			<h2 style="margin-top:0">❓ سؤال‌های رایج</h2>

			<p><b>برای دورهٔ جدید باید دیتابیس جدید بسازم؟</b><br>
			<span style="color:#666">خیر. همان ۷ جدول برای همیشه کافی است.
			فقط یک ردیف در جدول دوره‌ها اضافه می‌شود.</span></p>

			<p><b>ارزیابی‌های دورهٔ قبل چه می‌شود؟</b><br>
			<span style="color:#666">دست‌نخورده می‌مانند و همیشه در صفحهٔ
			«✅ تأیید ارزیابی‌ها» و پروندهٔ هر کارمند قابل دیدن‌اند.</span></p>

			<p><b>کارمند جدید استخدام شد یا کسی رفت؟</b><br>
			<span style="color:#666">از صفحهٔ <b>👥 کارکنان</b> اضافه یا غیرفعال
			کنید. نیازی به دست زدن به دوره‌ها نیست.</span></p>

			<p><b>شاخص‌ها برای دورهٔ جدید عوض شده؟</b><br>
			<span style="color:#666">از صفحهٔ <b>📋 شاخص‌ها</b> فایل تازه را
			درون‌ریزی کنید. نمره‌های ثبت‌شدهٔ دوره‌های قبل تغییر نمی‌کنند.</span></p>

			<p style="margin-bottom:0"><b>چرا دورهٔ پرشده حذف نمی‌شود؟</b><br>
			<span style="color:#666">برای جلوگیری از پاک شدن ناخواستهٔ سوابق.
			به‌جایش آن را «ببندید».</span></p>
		</div>
	</div>
	<?php
}
