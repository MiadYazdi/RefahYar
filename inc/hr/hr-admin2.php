<?php
/**
 * صفحه‌های پیشخوان — بخش دوم
 *
 * ⚙️ تنظیمات · 📋 شاخص‌ها و فرم‌ها · ✅ تأیید ارزیابی‌ها
 *
 * @package RefahYar
 * @since   2.5.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * ثبت زیرمنوها
 *
 * priority 12 → بعد از hr-admin.php (که منوی والد را می‌سازد)
 * درس باگ ۲۱: زیرمنو هرگز قبل از والد ثبت نشود
 */
add_action( 'admin_menu', function () {

	add_submenu_page( 'pz-hr', 'شاخص‌ها و فرم‌ها', 'شاخص‌ها',
		'manage_options', 'pz-hr-kpi', 'pz_hr_page_kpi' );

	add_submenu_page( 'pz-hr', 'تأیید ارزیابی‌ها', 'تأیید ارزیابی‌ها',
		'manage_options', 'pz-hr-approve', 'pz_hr_page_approve' );

	add_submenu_page( 'pz-hr', 'تنظیمات', 'تنظیمات',
		'manage_options', 'pz-hr-settings', 'pz_hr_page_settings' );

}, 12 );


/* ═══════════════════════════════════════════════════
 *  ⚙️ صفحهٔ تنظیمات
 * ═══════════════════════════════════════════════════ */

function pz_hr_page_settings() {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	if ( isset( $_POST['pz_hr_settings_save'] ) && check_admin_referer( 'pz_hr_settings' ) ) {
		$r = pz_hr_save_settings( wp_unslash( $_POST['s'] ?? [] ) );
		pz_hr_admin_notice( $r[1], $r[0] ? 'success' : 'error' );
	}

	if ( isset( $_POST['pz_hr_settings_reset'] ) && check_admin_referer( 'pz_hr_settings' ) ) {
		$r = pz_hr_reset_settings();
		pz_hr_admin_notice( $r[1] );
	}

	$map    = pz_hr_settings_map();
	$groups = pz_hr_setting_groups();
	?>
	<div class="wrap">
		<h1>⚙️ تنظیمات سامانه خدمات کارکنان رفاه‌یار</h1>
		<p class="description" style="font-size:14px;max-width:900px">
			هر چیزی که ممکن است روزی عوض شود، اینجا قابل تغییر است —
			بدون نیاز به کدنویسی.
		</p>

		<form method="post">
			<?php wp_nonce_field( 'pz_hr_settings' ); ?>

			<?php /* 🔴 ۶.۱۳.۰ — این فرم گروه «🛡 امنیت وردپرس» را چاپ نمی‌کند،
			        پس باید صریح بگوید کدام گروه‌ها را می‌فرستد؛ وگرنه ذخیره،
			        تنظیمات امنیت را صفر می‌کرد (گزارش کارفرما). */ ?>
			<?php $pz_sent = array_values( array_diff(
				array_keys( $groups ), [ 'site_security' ] ) ); ?>
			<input type="hidden" name="s[_groups]"
			       value="<?php echo esc_attr( implode( ',', $pz_sent ) ); ?>">

			<?php foreach ( $groups as $gk => $g ) :
				/* ⭐ نسخه ۳.۲.۰ — تنظیمات امنیت وردپرس اینجا نیست
				   جایش: 🛡 امنیت سایت ← ⚙️ تنظیمات
				   خواستهٔ کارفرما: «چرا تنظیماتش داخل این بخش هست؟» */
				if ( $gk === 'site_security' ) continue;
				?>
				<div class="card" style="max-width:900px;margin-bottom:18px">
					<h2 style="margin-top:0"><?php echo esc_html( $g['title'] ); ?></h2>
					<p class="description"><?php echo esc_html( $g['desc'] ); ?></p>

					<table class="form-table">
						<?php foreach ( $map as $key => $cfg ) :
							if ( $cfg['group'] !== $gk ) continue;
							$val = pz_hr_opt( $key );
							?>
							<tr>
								<th style="width:280px"><?php echo esc_html( $cfg['label'] ); ?></th>
								<td>
									<?php if ( $cfg['type'] === 'bool' ) : ?>
										<label>
											<input type="checkbox" name="s[<?php echo esc_attr( $key ); ?>]"
												value="1" <?php checked( $val, true ); ?>>
											فعال
										</label>

									<?php elseif ( $cfg['type'] === 'select' ) : ?>
										<select name="s[<?php echo esc_attr( $key ); ?>]">
											<?php foreach ( $cfg['choices'] as $ck => $cv ) : ?>
												<option value="<?php echo esc_attr( $ck ); ?>"
													<?php selected( (string) $val, (string) $ck ); ?>>
													<?php echo esc_html( $cv ); ?>
												</option>
											<?php endforeach; ?>
										</select>

									<?php elseif ( $cfg['type'] === 'int' ) : ?>
										<input type="number" name="s[<?php echo esc_attr( $key ); ?>]"
											value="<?php echo esc_attr( $val ); ?>"
											min="<?php echo esc_attr( $cfg['min'] ?? 0 ); ?>"
											max="<?php echo esc_attr( $cfg['max'] ?? 100 ); ?>"
											style="width:100px">

									<?php elseif ( $cfg['type'] === 'textarea' ) : ?>
										<textarea name="s[<?php echo esc_attr( $key ); ?>]"
											rows="3" style="width:100%;max-width:560px"><?php
											echo esc_textarea( $val );
										?></textarea>

									<?php else : ?>
										<input type="text" name="s[<?php echo esc_attr( $key ); ?>]"
											value="<?php echo esc_attr( $val ); ?>"
											style="width:100%;max-width:560px">
									<?php endif; ?>

									<?php if ( ! empty( $cfg['hint'] ) ) : ?>
										<p class="description" style="color:#8a6d3b">
											<?php echo esc_html( $cfg['hint'] ); ?>
										</p>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
				</div>
			<?php endforeach; ?>

			<p>
				<button class="button button-primary button-large"
					name="pz_hr_settings_save" value="1">💾 ذخیرهٔ تنظیمات</button>
				<button class="button" name="pz_hr_settings_reset" value="1"
					style="margin-inline-start:12px"
					onclick="return confirm('همهٔ تنظیمات به حالت اولیه برگردد؟')">
					↩️ بازگشت به پیش‌فرض</button>
			</p>
		</form>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  📋 صفحهٔ شاخص‌ها و فرم‌ها
 * ═══════════════════════════════════════════════════ */

function pz_hr_page_kpi() {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	global $wpdb;

	if ( isset( $_POST['pz_hr_kpi_do'] ) && check_admin_referer( 'pz_hr_kpi' ) ) {

		$do = sanitize_text_field( wp_unslash( $_POST['pz_hr_kpi_do'] ) );

		/* ---------- درون‌ریزی هوشمند ---------- */
		if ( $do === 'import' ) {

			/* 📎 نسخه ۳.۵۰.۰ — فایل هم پذیرفته می‌شود */
			$src = pz_hr_read_import_source( 'pz_hr_csv', 'pz_hr_file' );

			/* ⚠️ بدون return — این کد داخل تابعِ چاپ صفحه است */
			if ( $src['error'] !== '' ) {

				pz_hr_admin_notice( '⚠️ ' . $src['error'], 'error' );

			} else {

				pz_hr_admin_notice( $src['from'] === 'file'
					? '📎 از روی فایل خوانده شد.'
					: '📋 از روی متن چسبانده‌شده خوانده شد.' );

				$replace = ! empty( $_POST['pz_hr_replace'] );
				$rep     = pz_hr_import_jobs( $src['text'], $replace );

				pz_hr_admin_notice( sprintf(
					'جداکننده: %s · فرم ساخته/به‌روز: %d · شاخص: %d · رد: %d',
					$rep['delimiter'], $rep['forms'], $rep['kpis'], $rep['skipped']
				), $rep['errors'] ? 'warning' : 'success' );

				foreach ( array_slice( $rep['errors'], 0, 10 ) as $e ) {
					pz_hr_admin_notice( $e, 'error' );
				}
			}
		}

		if ( $do === 'del_form' ) {
			$id = (int) ( $_POST['pz_hr_form_id'] ?? 0 );
			$wpdb->delete( pz_hr_table( 'kpi' ),   [ 'form_id' => $id ] );
			$wpdb->delete( pz_hr_table( 'forms' ), [ 'id' => $id ] );
			pz_hr_log( 'delete_form', 'forms', $id );
			pz_hr_admin_notice( 'فرم و شاخص‌هایش حذف شد.' );
		}

		if ( $do === 'clear_all' ) {
			if ( trim( (string) ( $_POST['pz_hr_confirm'] ?? '' ) ) === 'حذف همه' ) {
				$wpdb->query( 'TRUNCATE ' . pz_hr_table( 'kpi' ) );
				$wpdb->query( 'TRUNCATE ' . pz_hr_table( 'forms' ) );
				pz_hr_log( 'clear_forms', 'forms', 0 );
				pz_hr_admin_notice( 'همهٔ فرم‌ها و شاخص‌ها پاک شدند.' );
			} else {
				pz_hr_admin_notice( 'برای پاک کردن همه باید عبارت «حذف همه» را تایپ کنید.', 'error' );
			}
		}
	}

	$forms = pz_hr_forms( false );
	$view  = isset( $_GET['form'] ) ? (int) $_GET['form'] : 0;
	?>
	<div class="wrap">
		<h1>📋 شاخص‌ها و فرم‌های ارزیابی</h1>

		<?php if ( $view && ( $f = pz_hr_form( $view ) ) ) : ?>
			<?php /* ---------- نمایش شاخص‌های یک فرم ---------- */ ?>
			<h2><?php echo esc_html( $f['title'] ); ?></h2>
			<p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-hr-kpi' ) ); ?>"
					class="button">→ بازگشت</a>
			</p>
			<?php $kpis = pz_hr_kpis( $view, false ); ?>
			<p><b><?php echo esc_html( count( $kpis ) ); ?></b> شاخص ·
				جمع وزن: <b><?php echo esc_html( pz_hr_total_weight( $view ) ); ?></b></p>

			<table class="wp-list-table widefat fixed striped">
				<thead><tr>
					<th style="width:40px">#</th>
					<th style="width:220px">شاخص</th>
					<th>نحوهٔ سنجش</th>
					<th style="width:70px">وزن</th>
					<th style="width:200px">برچسب ستاره‌ها</th>
				</tr></thead>
				<tbody>
				<?php $i = 0; foreach ( $kpis as $k ) : $i++;
					$lab = pz_hr_kpi_labels( $k ); ?>
					<tr>
						<td><?php echo esc_html( $i ); ?></td>
						<td><b><?php echo esc_html( $k['title'] ); ?></b></td>
						<td style="font-size:12px;color:#666"><?php
							echo esc_html( $k['descr'] );
						?></td>
						<td><?php echo esc_html(
							rtrim( rtrim( number_format( (float) $k['weight'], 1 ), '0' ), '.' )
						); ?></td>
						<td style="font-size:11.5px;color:#666"><?php
							echo esc_html( implode( ' · ', array_reverse( $lab ) ) );
						?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

		<?php else : ?>

			<?php /* ---------- درون‌ریزی ---------- */ ?>
			<div class="card" style="max-width:900px;margin-bottom:18px">
				<h2 style="margin-top:0">📥 درون‌ریزی شاخص‌ها</h2>
				<p class="description">
					محتوای فایل CSV را اینجا بچسبانید. جداکننده خودکار تشخیص
					داده می‌شود (کاما، Tab، سمی‌کالن).
				</p>
				<p class="description">
					<b>ستون‌های لازم:</b> <code>شغل</code> · <code>نوع فرم</code> ·
					<code>شاخص</code><br>
					<b>اختیاری:</b> <code>دسته</code> · <code>توضیح</code> ·
					<code>وزن</code> · <code>حداکثر ستاره</code> ·
					<code>برچسب ۵</code> تا <code>برچسب ۱</code><br>
					<b>نوع فرم:</b> «ارزیابی سرپرست» یا «خودارزیابی»
				</p>

				<?php /* 📎 نسخه ۳.۵۰.۰ — انتخاب فایل اضافه شد */ ?>
				<form method="post" enctype="multipart/form-data">
					<?php wp_nonce_field( 'pz_hr_kpi' ); ?>

					<p style="background:#f0f6fc;border:1px solid #c5d9ed;border-radius:8px;padding:10px 12px">
						<b>📎 راه آسان:</b> فایل CSV شاخص‌ها را همین‌جا انتخاب کنید<br>
						<input type="file" name="pz_hr_file" accept=".csv,.txt,text/csv,text/plain"
							style="margin-top:6px">
						<span class="description" style="display:block;margin-top:6px">
							فایل <b>CSV UTF-8</b> — اگر ویندوزی ذخیره شده باشد هم خودکار تبدیل می‌شود.
						</span>
					</p>

					<p style="color:#666;margin:10px 0 4px">— یا متن را بچسبانید —</p>
					<textarea name="pz_hr_csv" rows="10"
						style="width:100%;font-family:monospace;font-size:12px"
						placeholder="شغل,نوع فرم,دسته,شاخص,توضیح,وزن,حداکثر ستاره,برچسب ۵,..."></textarea>
					<p>
						<label>
							<input type="checkbox" name="pz_hr_replace" value="1">
							شاخص‌های قبلی همین فرم‌ها پاک شوند
						</label>
					</p>
					<p><button class="button button-primary" name="pz_hr_kpi_do" value="import">
						درون‌ریزی
					</button></p>
				</form>
			</div>

			<?php /* ---------- فهرست فرم‌ها ---------- */ ?>
			<h2>فرم‌های موجود (<?php echo esc_html( count( $forms ) ); ?>)</h2>

			<?php if ( ! $forms ) : ?>
				<div class="notice notice-warning inline"><p>
					هنوز هیچ فرمی ساخته نشده. فایل شاخص‌ها را درون‌ریزی کنید.
				</p></div>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead><tr>
						<th>عنوان فرم</th>
						<th style="width:150px">شغل</th>
						<th style="width:120px">نوع</th>
						<th style="width:70px">شاخص</th>
						<th style="width:80px">جمع وزن</th>
						<th style="width:160px">اقدام</th>
					</tr></thead>
					<tbody>
					<?php foreach ( $forms as $f ) :
						$n  = count( pz_hr_kpis( $f['id'], false ) );
						$w  = pz_hr_total_weight( $f['id'] );
						$is_self = strpos( $f['title'], 'خودارزیابی' ) !== false;
						?>
						<tr>
							<td><b><?php echo esc_html( $f['title'] ); ?></b></td>
							<td><?php echo esc_html( $f['match_post'] ?: '—' ); ?></td>
							<td><?php echo $is_self ? '🙋 خودارزیابی' : '👔 سرپرست'; ?></td>
							<td style="text-align:center"><?php echo esc_html( $n ); ?></td>
							<td style="text-align:center">
								<?php
								$okw = ( ! $is_self && abs( $w - 100 ) < 0.01 ) || $is_self;
								printf( '<span style="color:%s">%s</span>',
									$okw ? '#2e9f8b' : '#d63638',
									esc_html( rtrim( rtrim( number_format( $w, 1 ), '0' ), '.' ) ) );
								?>
							</td>
							<td>
								<a class="button button-small" href="<?php
									echo esc_url( admin_url( 'admin.php?page=pz-hr-kpi&form=' . $f['id'] ) );
								?>">مشاهده</a>
								<form method="post" style="display:inline">
									<?php wp_nonce_field( 'pz_hr_kpi' ); ?>
									<input type="hidden" name="pz_hr_form_id"
										value="<?php echo esc_attr( $f['id'] ); ?>">
									<button class="button button-small" name="pz_hr_kpi_do" value="del_form"
										onclick="return confirm('این فرم و همهٔ شاخص‌هایش حذف شود؟')">
										حذف</button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>

				<div class="card" style="max-width:900px;margin-top:22px;border-color:#d63638">
					<h2 style="margin-top:0;color:#d63638">🗑 پاک کردن همه</h2>
					<p class="description">
						همهٔ فرم‌ها و شاخص‌ها پاک می‌شوند. ارزیابی‌های ثبت‌شده
						دست‌نخورده می‌مانند ولی به فرمی وصل نخواهند بود.
					</p>
					<form method="post">
						<?php wp_nonce_field( 'pz_hr_kpi' ); ?>
						<input type="text" name="pz_hr_confirm" placeholder="حذف همه"
							style="width:150px">
						<button class="button" name="pz_hr_kpi_do" value="clear_all"
							onclick="return confirm('مطمئنید؟ برگشت‌پذیر نیست.')">
							حذف همه</button>
					</form>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ✅ صفحهٔ تأیید ارزیابی‌ها
 * ═══════════════════════════════════════════════════ */

function pz_hr_page_approve() {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	global $wpdb;

	if ( isset( $_POST['pz_hr_ap'] ) && check_admin_referer( 'pz_hr_approve' ) ) {

		$do = sanitize_text_field( wp_unslash( $_POST['pz_hr_ap'] ) );
		$id = (int) ( $_POST['pz_hr_eval_id'] ?? 0 );
		$ev = pz_hr_table( 'evals' );

		if ( $do === 'approve' && $id ) {
			$wpdb->update( $ev, [
				'status'      => 'approved',
				'approved_at' => current_time( 'mysql' ),
				'hr_note'     => mb_substr( sanitize_textarea_field(
					wp_unslash( $_POST['pz_hr_note'] ?? '' ) ), 0, 1000 ),
			], [ 'id' => $id ] );
			pz_hr_log( 'approve', 'evals', $id );
			pz_hr_admin_notice( 'ارزیابی تأیید شد.' );
		}

		if ( $do === 'return' && $id ) {
			$wpdb->update( $ev, [
				'status'  => 'returned',
				'hr_note' => mb_substr( sanitize_textarea_field(
					wp_unslash( $_POST['pz_hr_note'] ?? '' ) ), 0, 1000 ),
			], [ 'id' => $id ] );
			pz_hr_log( 'return', 'evals', $id );
			pz_hr_admin_notice( 'برای اصلاح برگشت داده شد.' );
		}

		/* 🗑 ۳.۹۲.۰ — حذف یک ارزیابی از پیشخوان
		   خواستهٔ کارفرما: «قابلیت حذف هم بزار تو پنل». */
		if ( $do === 'delete' && $id ) {
			$row = $wpdb->get_row( $wpdb->prepare(
				"SELECT staff_nid, kind FROM {$ev} WHERE id = %d", $id ), ARRAY_A );

			if ( $row ) {
				$wpdb->delete( pz_hr_table( 'scores' ), [ 'eval_id' => $id ], [ '%d' ] );
				$wpdb->delete( $ev, [ 'id' => $id ], [ '%d' ] );
				pz_hr_log( 'delete_eval', 'evals', $id, sprintf(
					'از پیشخوان — %s %s',
					$row['kind'] === 'self' ? 'خودارزیابی' : 'ارزیابی سرپرست',
					$row['staff_nid'] ) );
				pz_hr_admin_notice( 'ارزیابی حذف شد. آن شخص می‌تواند دوباره ثبت کند.' );
			} else {
				pz_hr_admin_notice( 'این ارزیابی پیدا نشد.' );
			}
		}

		if ( $do === 'approve_all' ) {
			$p = pz_hr_active_period();
			if ( $p ) {
				$n = $wpdb->query( $wpdb->prepare(
					"UPDATE {$ev} SET status='approved', approved_at=%s
					 WHERE period_id=%d AND status='submitted'",
					current_time( 'mysql' ), $p['id']
				) );
				pz_hr_log( 'approve_all', 'evals', 0, (string) $n );
				pz_hr_admin_notice( sprintf( '%d ارزیابی تأیید شد.', (int) $n ) );
			}
		}
	}

	$period = pz_hr_active_period();
	$filter = sanitize_text_field( wp_unslash( $_GET['st'] ?? 'submitted' ) );
	?>
	<div class="wrap">
		<h1>✅ تأیید ارزیابی‌ها</h1>

		<?php if ( ! $period ) : ?>
			<div class="notice notice-warning"><p>
				دورهٔ فعالی وجود ندارد. از صفحهٔ «راه‌اندازی» یک دوره باز کنید.
			</p></div>
			</div><?php return;
		endif; ?>

		<p>دورهٔ فعال: <b><?php echo esc_html( $period['title'] ); ?></b></p>

		<?php
		$ev = pz_hr_table( 'evals' );
		$counts = [];
		foreach ( [ 'draft', 'submitted', 'approved', 'returned' ] as $s ) {
			$counts[ $s ] = (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT COUNT(*) FROM {$ev} WHERE period_id=%d AND status=%s",
				$period['id'], $s ) );
		}
		?>

		<ul class="subsubsub">
			<?php foreach ( pz_hr_statuses() as $sk => $sv ) : ?>
				<li>
					<a href="<?php echo esc_url( admin_url(
						'admin.php?page=pz-hr-approve&st=' . $sk ) ); ?>"
						class="<?php echo $filter === $sk ? 'current' : ''; ?>">
						<?php echo esc_html( $sv['label'] ); ?>
						<span class="count">(<?php echo esc_html( $counts[ $sk ] ); ?>)</span>
					</a> |
				</li>
			<?php endforeach; ?>
		</ul>
		<div style="clear:both"></div>

		<?php if ( $filter === 'submitted' && $counts['submitted'] ) : ?>
			<form method="post" style="margin:14px 0">
				<?php wp_nonce_field( 'pz_hr_approve' ); ?>
				<button class="button" name="pz_hr_ap" value="approve_all"
					onclick="return confirm('همهٔ <?php echo esc_attr( $counts['submitted'] ); ?> ارزیابی تأیید شود؟')">
					✅ تأیید همه (<?php echo esc_html( $counts['submitted'] ); ?>)
				</button>
			</form>
		<?php endif; ?>

		<?php
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$ev} WHERE period_id=%d AND status=%s
			 ORDER BY submitted_at DESC, id DESC LIMIT 200",
			$period['id'], $filter
		), ARRAY_A );
		?>

		<table class="wp-list-table widefat fixed striped">
			<thead><tr>
				<th style="width:150px">کارمند</th>
				<th style="width:110px">نوع</th>
				<th style="width:150px">ارزیاب</th>
				<th style="width:80px">امتیاز</th>
				<th style="width:100px">سطح</th>
				<th>یادداشت</th>
				<th style="width:200px">اقدام</th>
			</tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="7">موردی در این وضعیت نیست.</td></tr>
			<?php endif; ?>

			<?php foreach ( $rows as $r ) :
				$staff = pz_hr_staff( $r['staff_nid'] );
				$rater = pz_hr_staff( $r['rater_nid'] );
				$g     = pz_hr_grade( $r['percent'] );
				?>
				<tr>
					<td><b><?php echo esc_html( pz_hr_name( $staff ) ); ?></b>
						<br><span style="font-size:11.5px;color:#666"><?php
							echo esc_html( $staff['post'] ?? '' );
						?></span></td>
					<td><?php echo $r['kind'] === 'self' ? '🙋 خودارزیابی' : '👔 سرپرست'; ?></td>
					<td style="font-size:12.5px"><?php
						echo esc_html( $r['kind'] === 'self' ? '—' : pz_hr_name( $rater ) );
					?></td>
					<td style="text-align:center"><b><?php
						echo esc_html( number_format( (float) $r['percent'], 1 ) );
					?></b></td>
					<td style="text-align:center">
						<span style="color:<?php echo esc_attr( $g['color'] ); ?>;font-weight:bold">
							<?php echo esc_html( $g['label'] ); ?>
						</span>
					</td>
					<td style="font-size:11.5px;color:#666">
						<?php echo esc_html( mb_substr( (string) $r['strengths'], 0, 60 ) ); ?>
					</td>
					<td>
						<form method="post" style="display:inline">
							<?php wp_nonce_field( 'pz_hr_approve' ); ?>
							<input type="hidden" name="pz_hr_eval_id"
								value="<?php echo esc_attr( $r['id'] ); ?>">

							<?php if ( $r['status'] !== 'approved' ) : ?>
								<button class="button button-small button-primary"
									name="pz_hr_ap" value="approve">تأیید</button>
								<button class="button button-small" name="pz_hr_ap" value="return"
									onclick="return confirm('برای اصلاح برگشت داده شود؟')">
									برگشت</button>
							<?php else : ?>
								<span style="color:#2e9f8b">✅ تأییدشده</span>
								<button class="button button-small" name="pz_hr_ap" value="return"
									onclick="return confirm('برای اصلاح برگشت داده شود؟')">
									برگشت</button>
							<?php endif; ?>

							<?php /* 🗑 ۳.۹۲.۰ — حذف همین یک ارزیابی */ ?>
							<button class="button button-small" name="pz_hr_ap" value="delete"
								style="color:#b32d2e;border-color:#b32d2e"
								onclick="return confirm('<?php echo esc_js( sprintf(
									'%s «%s» برای همیشه پاک شود؟\n\nفقط همین یک ارزیابی حذف می‌شود.',
									$r['kind'] === 'self' ? 'خودارزیابی' : 'ارزیابی سرپرست',
									pz_hr_name( $staff ) ) ); ?>')">🗑 حذف</button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
