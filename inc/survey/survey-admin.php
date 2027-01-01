<?php
/**
 * پیشخوان نظرسنجی — اعضا · نتایج · خروجی اکسل
 *
 * @package RefahYar
 * @since   1.7.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* =========================================================
 * ۱) منو
 * ======================================================= */
add_action( 'admin_menu', function () {
	/* 🔒 فقط مدیر کل سایت — نه ویرایشگر، نه نویسنده.
	   manage_options در وردپرس تک‌سایتی فقط به نقش «مدیر کل» داده می‌شود. */
	add_menu_page(
		/* نسخه ۳.۱۹.۰ — ایموجی ⭐ برداشته شد.
		   کنار آیکون SVG (dashicons-star-filled) دو ستاره
		   پشت هم دیده می‌شد. حالا فقط آیکون SVG می‌ماند —
		   یکدست با منوهای «خودرو» و «پیام‌ها». */
		'نظرسنجی هتل', 'نظرسنجی هتل',
		'manage_options', 'pz-survey',
		'pz_sv_page_results', 'dashicons-star-filled', 26
	);
	add_submenu_page( 'pz-survey', 'نتایج نظرسنجی', 'نتایج',
		'manage_options', 'pz-survey', 'pz_sv_page_results' );
	add_submenu_page( 'pz-survey', 'مهمانان مجاز', 'مهمانان مجاز',
		'manage_options', 'pz-survey-members', 'pz_sv_page_members' );
} );

/* =========================================================
 * ۲) صفحهٔ نتایج
 * ======================================================= */
function pz_sv_page_results() {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	global $wpdb;
	$t         = pz_sv_table_answers();
	$questions = pz_sv_questions();

	$labels_map = pz_sv_star_labels();
	$msg = '';

	/* ---- حذف یک نظر ---- */
	if ( isset( $_GET['delv'] ) && check_admin_referer( 'pz_sv_delv_' . (int) $_GET['delv'] ) ) {
		$wpdb->delete( $t, [ 'id' => (int) $_GET['delv'] ], [ '%d' ] );
		$msg = '<div class="notice notice-success is-dismissible"><p>✅ نظر حذف شد.</p></div>';
	}

	/* ---- حذف همهٔ نظرات ---- */
	if ( isset( $_POST['pz_sv_clear_all'] ) && check_admin_referer( 'pz_sv_clear_all' ) ) {
		$n = (int) $wpdb->query( "DELETE FROM {$t}" );
		$msg = '<div class="notice notice-success is-dismissible"><p>✅ '
			. pz_sv_fa_num( $n ) . ' نظر حذف شد.</p></div>';
	}

	/* ---- ویرایش نظر ---- */
	if ( isset( $_POST['pz_sv_editv'] ) && check_admin_referer( 'pz_sv_editv' ) ) {
		$vid   = (int) $_POST['v_id'];
		$name  = sanitize_text_field( wp_unslash( $_POST['v_name'] ?? '' ) );
		$scores = [];
		foreach ( array_keys( $questions ) as $qk ) {
			$val = isset( $_POST[ 'v_s' . $qk ] ) ? (int) $_POST[ 'v_s' . $qk ] : 0;
			$scores[ $qk ] = max( 0, min( 5, $val ) );
		}
		$valid = array_filter( $scores );
		$avg   = $valid ? round( array_sum( $valid ) / count( $valid ), 2 ) : 0;

		$wpdb->update( $t, [
			'full_name' => $name,
			'scores'    => wp_json_encode( $scores, JSON_UNESCAPED_UNICODE ),
			'avg_score' => $avg,
		], [ 'id' => $vid ], [ '%s','%s','%f' ], [ '%d' ] );

		$msg = '<div class="notice notice-success is-dismissible"><p>✅ نظر ویرایش شد.</p></div>';
	}

	$rows  = $wpdb->get_results( "SELECT * FROM {$t} ORDER BY created_at DESC LIMIT 500" );
	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" );
	$avg   = (float) $wpdb->get_var( "SELECT AVG(avg_score) FROM {$t}" );

	// میانگین هر سؤال
	$qavg = [];
	foreach ( array_keys( $questions ) as $qi ) $qavg[ $qi ] = [ 'sum' => 0, 'n' => 0 ];
	$all = $wpdb->get_col( "SELECT scores FROM {$t}" );
	foreach ( $all as $json ) {
		$s = json_decode( $json, true );
		if ( ! is_array( $s ) ) continue;
		foreach ( $s as $qi => $v ) {
			if ( isset( $qavg[ $qi ] ) && $v > 0 ) {
				$qavg[ $qi ]['sum'] += (int) $v;
				$qavg[ $qi ]['n']++;
			}
		}
	}
	?>
	<div class="wrap">
		<h1>📊 نتایج نظرسنجی — <?php echo esc_html( pz_sv_opt( 'pz_sv_hotel' ) ); ?></h1>
		<?php echo $msg; // phpcs:ignore ?>

		<div style="display:flex;gap:16px;flex-wrap:wrap;margin:22px 0">
			<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:18px 26px;min-width:170px">
				<div style="color:#666;font-size:13px">تعداد نظرها</div>
				<div style="font-size:30px;font-weight:700;color:#2e9f8b"><?php echo esc_html( pz_sv_fa_num( $total ) ); ?></div>
			</div>
			<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:18px 26px;min-width:170px">
				<div style="color:#666;font-size:13px">میانگین کل</div>
				<div style="font-size:30px;font-weight:700;color:#f5a623">
					<?php echo esc_html( pz_sv_fa_num( number_format( $avg, 2 ) ) ); ?> <span style="font-size:17px">★</span>
				</div>
			</div>
			<div style="display:flex;align-items:center">
				<a class="button button-primary" href="<?php
					echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=pz_sv_export' ), 'pz_sv_export' ) );
				?>">📥 خروجی اکسل (CSV)</a>
			</div>
		</div>

		<h2>میانگین هر سؤال</h2>
		<table class="widefat striped" style="max-width:760px">
			<thead><tr><th style="width:44px">#</th><th>سؤال</th><th style="width:120px">میانگین</th><th style="width:90px">تعداد</th></tr></thead>
			<tbody>
			<?php $n = 0; foreach ( $questions as $qi => $text ) : $n++;
				$d = $qavg[ $qi ];
				$m = $d['n'] ? round( $d['sum'] / $d['n'], 2 ) : 0; ?>
				<tr>
					<td><?php echo esc_html( pz_sv_fa_num( $n ) ); ?></td>
					<td><?php echo esc_html( $text ); ?></td>
					<td>
						<strong style="color:<?php echo esc_attr( $m >= 4 ? '#2e9f8b' : ( $m >= 3 ? '#f5a623' : '#c0392b' ) ); ?>">
							<?php echo esc_html( pz_sv_fa_num( number_format( $m, 2 ) ) ); ?>
						</strong> ★
					</td>
					<td><?php echo esc_html( pz_sv_fa_num( $d['n'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<?php
		/* گزارش خطاهای ثبت — تا مدیر بداند چه کسی موفق نشده */
		$log  = get_option( 'pz_sv_sms_log', [] );
		$fails = [];
		if ( is_array( $log ) ) {
			foreach ( $log as $l ) {
				if ( isset( $l['m'] ) && false !== strpos( $l['m'], 'خطای ثبت نظر' ) ) {
					$fails[] = $l;
				}
			}
		}
		if ( $fails ) : ?>
			<div class="notice notice-error" style="margin-top:26px">
				<p><strong>⚠️ <?php echo esc_html( pz_sv_fa_num( count( $fails ) ) ); ?> مورد ثبت ناموفق</strong></p>
				<table class="widefat" style="margin:10px 0">
					<thead><tr><th style="width:160px">زمان</th><th>جزئیات</th></tr></thead>
					<tbody>
					<?php foreach ( array_slice( $fails, 0, 10 ) as $l ) : ?>
						<tr>
							<td><?php echo esc_html( $l['t'] ?? '' ); ?></td>
							<td style="font-size:12.5px"><?php echo esc_html( $l['m'] ?? '' ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>

		<h2 style="margin-top:34px">📋 فهرست نظرها</h2>
		<p style="color:#666">برای دیدن امتیاز تک‌تک سؤال‌ها، روی «مشاهدهٔ جزئیات» کلیک کنید.</p>

		<?php if ( ! $rows ) : ?>
			<p>هنوز نظری ثبت نشده است.</p>
		<?php else : ?>
			<table class="widefat striped">
				<thead><tr>
					<th style="width:60px">وضعیت</th>
					<th style="width:135px">تاریخ ثبت</th>
					<th>نام و نام خانوادگی</th>
					<th style="width:130px">شمارهٔ تماس</th>
					<th style="width:130px">کد ملی</th>
					<th style="width:110px">میانگین</th>
					<th style="width:210px">عملیات</th>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $r ) :
					$sc = json_decode( $r->scores, true );
					$rid = 'pzd' . (int) $r->id; ?>

					<tr>
						<td style="text-align:center">
							<span title="ثبت موفق" style="display:inline-block;width:26px;height:26px;
								line-height:23px;border-radius:50%;background:rgba(46,159,139,.14);
								border:2px solid #2e9f8b;color:#2e9f8b;font-weight:700">✓</span>
						</td>
						<td><?php echo esc_html( pz_sv_fa_num( mysql2date( 'Y/m/d H:i', $r->created_at ) ) ); ?></td>
						<td><strong><?php echo esc_html( $r->full_name ?: '—' ); ?></strong></td>
						<td dir="ltr" style="font-family:monospace;font-size:13.5px">
							<?php echo esc_html( $r->mobile ); ?></td>
						<td dir="ltr" style="font-family:monospace;font-size:13.5px">
							<?php echo esc_html( $r->nid ); ?></td>
						<td>
							<strong style="color:<?php
								echo esc_attr( $r->avg_score >= 4 ? '#2e9f8b' : ( $r->avg_score >= 3 ? '#f5a623' : '#c0392b' ) );
							?>;font-size:15px"><?php echo esc_html( pz_sv_fa_num( number_format( $r->avg_score, 2 ) ) ); ?></strong>
							<span style="color:#f5a623">★</span>
						</td>
						<td>
							<button type="button" class="button button-small"
								onclick="var e=document.getElementById('<?php echo esc_attr( $rid ); ?>');
								         e.style.display = (e.style.display==='table-row'?'none':'table-row');">
								👁 جزئیات
							</button>
							<button type="button" class="button button-small"
								onclick="var e=document.getElementById('ed<?php echo esc_attr( (int) $r->id ); ?>');
								         e.style.display = (e.style.display==='table-row'?'none':'table-row');">
								✏️ ویرایش
							</button>
							<a class="button button-small" style="color:#b32d2e"
								onclick="return confirm('این نظر برای همیشه حذف شود؟')"
								href="<?php echo esc_url( wp_nonce_url(
									admin_url( 'admin.php?page=pz-survey&delv=' . (int) $r->id ),
									'pz_sv_delv_' . (int) $r->id ) ); ?>">🗑</a>
						</td>
					</tr>

					<tr id="<?php echo esc_attr( $rid ); ?>" style="display:none;background:#f8fbfb">
						<td colspan="7" style="padding:18px 24px">
							<table class="widefat" style="max-width:720px;background:#fff">
								<thead><tr>
									<th style="width:44px">#</th>
									<th>سؤال</th>
									<th style="width:170px">امتیاز</th>
								</tr></thead>
								<tbody>
								<?php $qi2 = 0; foreach ( $questions as $qkey => $qtext ) : $qi2++;
									$v = isset( $sc[ $qkey ] ) ? (int) $sc[ $qkey ] : 0; ?>
									<tr>
										<td><?php echo esc_html( pz_sv_fa_num( $qi2 ) ); ?></td>
										<td><?php echo esc_html( $qtext ); ?></td>
										<td>
											<span style="color:#f5a623;font-size:16px;letter-spacing:2px">
												<?php echo esc_html( str_repeat( '★', $v ) . str_repeat( '☆', 5 - $v ) ); ?>
											</span>
											<span style="color:#666;font-size:12.5px;margin-inline-start:8px">
												<?php $lm = pz_sv_star_labels( $qkey ); echo esc_html( $lm[ $v ] ?? '—' ); ?>
											</span>
										</td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>

							<p style="margin:14px 0 0;color:#666;font-size:12.5px">
								🏨 <?php echo esc_html( $r->hotel ); ?>
								<?php if ( $r->ip ) : ?>
									· 🌐 <?php echo esc_html( $r->ip ); ?>
								<?php endif; ?>
							</p>
						</td>
					</tr>

					<?php /* ---- فرم ویرایش ---- */ ?>
					<tr id="ed<?php echo esc_attr( (int) $r->id ); ?>" style="display:none;background:#fffbf0">
						<td colspan="7" style="padding:18px 24px">
							<form method="post">
								<?php wp_nonce_field( 'pz_sv_editv' ); ?>
								<input type="hidden" name="v_id" value="<?php echo esc_attr( (int) $r->id ); ?>">

								<p>
									<label><strong>نام و نام خانوادگی:</strong>
										<input type="text" name="v_name"
											value="<?php echo esc_attr( $r->full_name ); ?>"
											style="width:280px;margin-inline-start:8px"></label>
								</p>

								<table class="widefat" style="max-width:640px;background:#fff">
									<thead><tr><th style="width:44px">#</th><th>سؤال</th><th style="width:130px">امتیاز</th></tr></thead>
									<tbody>
									<?php $qe = 0; foreach ( $questions as $qk => $qt ) : $qe++;
										$cv = isset( $sc[ $qk ] ) ? (int) $sc[ $qk ] : 0; ?>
										<tr>
											<td><?php echo esc_html( pz_sv_fa_num( $qe ) ); ?></td>
											<td style="font-size:13px"><?php echo esc_html( $qt ); ?></td>
											<td>
												<select name="v_s<?php echo esc_attr( $qk ); ?>">
													<option value="0" <?php selected( $cv, 0 ); ?>>— بدون پاسخ</option>
													<?php for ( $sv = 1; $sv <= 5; $sv++ ) : ?>
														<option value="<?php echo esc_attr( $sv ); ?>" <?php selected( $cv, $sv ); ?>>
															<?php $le = pz_sv_star_labels( $qk ); echo esc_html( pz_sv_fa_num( $sv ) . ' ★ ' . ( $le[ $sv ] ?? '' ) ); ?>
														</option>
													<?php endfor; ?>
												</select>
											</td>
										</tr>
									<?php endforeach; ?>
									</tbody>
								</table>

								<p style="margin-top:12px">
									<button class="button button-primary" name="pz_sv_editv" value="1">💾 ذخیرهٔ تغییرات</button>
									<span style="color:#666;font-size:12.5px;margin-inline-start:10px">
										میانگین خودکار دوباره محاسبه می‌شود.</span>
								</p>
							</form>
						</td>
					</tr>

				<?php endforeach; ?>
				</tbody>
			</table>

			<p style="margin-top:14px;color:#666">
				نمایش <strong><?php echo esc_html( pz_sv_fa_num( count( $rows ) ) ); ?></strong> مورد آخر.
				برای دریافت همهٔ داده‌ها از دکمهٔ «خروجی اکسل» استفاده کنید.
			</p>

			<form method="post" style="margin-top:26px;padding-top:18px;border-top:1px solid #dcdcde"
				onsubmit="return confirm('⚠️ همهٔ نظرها برای همیشه حذف می‌شوند. مطمئن هستید؟')">
				<?php wp_nonce_field( 'pz_sv_clear_all' ); ?>
				<button class="button" style="color:#b32d2e;border-color:#b32d2e"
					name="pz_sv_clear_all" value="1">🗑 حذف همهٔ نظرها</button>
				<span style="color:#666;font-size:12.5px;margin-inline-start:10px">
					برای پاک کردن داده‌های آزمایشی</span>
			</form>
		<?php endif; ?>

	</div>
	<?php
}

/* =========================================================
 * ۳) صفحهٔ مهمانان مجاز
 * ======================================================= */
function pz_sv_page_members() {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	global $wpdb;
	$t   = pz_sv_table_members();
	$msg = '';

	/* ---- درون‌ریزی ---- */
	if ( isset( $_POST['pz_sv_import'] )
		&& check_admin_referer( 'pz_sv_import' ) ) {

		$raw = '';
		if ( ! empty( $_FILES['pz_sv_file']['tmp_name'] ) && is_uploaded_file( $_FILES['pz_sv_file']['tmp_name'] ) ) {
			$raw = file_get_contents( $_FILES['pz_sv_file']['tmp_name'] );
		} elseif ( ! empty( $_POST['pz_sv_paste'] ) ) {
			$raw = wp_unslash( $_POST['pz_sv_paste'] );
		}

		if ( '' === trim( (string) $raw ) ) {
			$msg = '<div class="notice notice-error"><p>فایلی انتخاب نشد و متنی هم وارد نشده بود.</p></div>';
		} else {
			$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
			$lines = preg_split( '/\r\n|\r|\n/', $raw );
			$ok = 0; $dup = 0; $bad = 0;

			foreach ( $lines as $line ) {
				$line = trim( $line );
				if ( '' === $line ) continue;

				$c = str_getcsv( $line );
				if ( count( $c ) < 2 ) { $bad++; continue; }

				$mobile = pz_sv_valid_mobile( $c[0] );
				$nid    = pz_sv_valid_nid( $c[1] );

				// شاید ستون‌ها جابه‌جا باشند
				if ( ! $mobile || ! $nid ) {
					$m2 = pz_sv_valid_mobile( $c[1] );
					$n2 = pz_sv_valid_nid( $c[0] );
					if ( $m2 && $n2 ) { $mobile = $m2; $nid = $n2; }
				}

				if ( ! $mobile || ! $nid ) { $bad++; continue; }

				$name = isset( $c[2] ) ? sanitize_text_field( $c[2] ) : '';

				$exists = $wpdb->get_var( $wpdb->prepare(
					"SELECT id FROM {$t} WHERE mobile=%s AND nid=%s LIMIT 1", $mobile, $nid ) );
				if ( $exists ) { $dup++; continue; }

				$wpdb->insert( $t, [
					'mobile'     => $mobile,
					'nid'        => $nid,
					'full_name'  => $name,
					'created_at' => current_time( 'mysql' ),
				], [ '%s','%s','%s','%s' ] );
				$ok++;
			}

			$msg = '<div class="notice notice-success"><p>✅ افزوده شد: <strong>' . pz_sv_fa_num( $ok )
				. '</strong> · تکراری: <strong>' . pz_sv_fa_num( $dup )
				. '</strong> · نامعتبر: <strong>' . pz_sv_fa_num( $bad ) . '</strong></p></div>';
		}
	}

	/* ---- افزودن دستی ---- */
	if ( isset( $_POST['pz_sv_add'] ) && check_admin_referer( 'pz_sv_add' ) ) {
		$mobile = pz_sv_valid_mobile( wp_unslash( $_POST['m_mobile'] ?? '' ) );
		$nid    = pz_sv_valid_nid( wp_unslash( $_POST['m_nid'] ?? '' ) );
		$name   = sanitize_text_field( wp_unslash( $_POST['m_name'] ?? '' ) );

		if ( ! $mobile )      $msg = '<div class="notice notice-error"><p>شمارهٔ موبایل معتبر نیست.</p></div>';
		elseif ( ! $nid )     $msg = '<div class="notice notice-error"><p>کد ملی معتبر نیست.</p></div>';
		else {
			$exists = $wpdb->get_var( $wpdb->prepare(
				"SELECT id FROM {$t} WHERE mobile=%s AND nid=%s LIMIT 1", $mobile, $nid ) );
			if ( $exists ) $msg = '<div class="notice notice-warning"><p>این فرد قبلاً ثبت شده است.</p></div>';
			else {
				$wpdb->insert( $t, [
					'mobile'=>$mobile,'nid'=>$nid,'full_name'=>$name,'created_at'=>current_time('mysql'),
				], [ '%s','%s','%s','%s' ] );
				$msg = '<div class="notice notice-success"><p>✅ افزوده شد.</p></div>';
			}
		}
	}

	/* ---- ویرایش عضو ---- */
	if ( isset( $_POST['pz_sv_editm'] ) && check_admin_referer( 'pz_sv_editm' ) ) {
		$mid    = (int) $_POST['m_id'];
		$mobile = pz_sv_valid_mobile( wp_unslash( $_POST['e_mobile'] ?? '' ) );
		$nid    = pz_sv_valid_nid( wp_unslash( $_POST['e_nid'] ?? '' ) );
		$name   = sanitize_text_field( wp_unslash( $_POST['e_name'] ?? '' ) );

		if ( ! $mobile ) {
			$msg = '<div class="notice notice-error"><p>شمارهٔ موبایل معتبر نیست.</p></div>';
		} elseif ( ! $nid ) {
			$msg = '<div class="notice notice-error"><p>کد ملی معتبر نیست.</p></div>';
		} else {
			$dup = $wpdb->get_var( $wpdb->prepare(
				"SELECT id FROM {$t} WHERE mobile=%s AND nid=%s AND id<>%d LIMIT 1",
				$mobile, $nid, $mid ) );
			if ( $dup ) {
				$msg = '<div class="notice notice-warning"><p>فرد دیگری با همین موبایل و کد ملی ثبت شده است.</p></div>';
			} else {
				$wpdb->update( $t, [
					'mobile'    => $mobile,
					'nid'       => $nid,
					'full_name' => $name,
				], [ 'id' => $mid ], [ '%s','%s','%s' ], [ '%d' ] );
				$msg = '<div class="notice notice-success is-dismissible"><p>✅ اطلاعات ویرایش شد.</p></div>';
			}
		}
	}

	/* ---- حذف همهٔ اعضا ---- */
	if ( isset( $_POST['pz_sv_clear_members'] ) && check_admin_referer( 'pz_sv_clear_members' ) ) {
		$n = (int) $wpdb->query( "DELETE FROM {$t}" );
		$msg = '<div class="notice notice-success is-dismissible"><p>✅ '
			. pz_sv_fa_num( $n ) . ' نفر حذف شدند.</p></div>';
	}

	/* ---- حذف ---- */
	if ( isset( $_GET['del'] ) && check_admin_referer( 'pz_sv_del_' . (int) $_GET['del'] ) ) {
		$wpdb->delete( $t, [ 'id' => (int) $_GET['del'] ], [ '%d' ] );
		$msg = '<div class="notice notice-success"><p>حذف شد.</p></div>';
	}

	$search = isset( $_GET['s'] ) ? pz_sv_digits( wp_unslash( $_GET['s'] ) ) : '';
	if ( $search ) {
		$like = '%' . $wpdb->esc_like( $search ) . '%';
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$t} WHERE mobile LIKE %s OR nid LIKE %s ORDER BY id DESC LIMIT 300", $like, $like ) );
	} else {
		$rows = $wpdb->get_results( "SELECT * FROM {$t} ORDER BY id DESC LIMIT 300" );
	}
	$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" );
	?>
	<div class="wrap">
		<h1>👥 مهمانان مجاز</h1>
		<?php echo $msg; // phpcs:ignore ?>

		<p>تعداد کل: <strong><?php echo esc_html( pz_sv_fa_num( $count ) ); ?></strong> نفر</p>

		<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:20px;margin:20px 0;max-width:780px">
			<h2 style="margin-top:0">📥 درون‌ریزی گروهی</h2>
			<p style="color:#666">
				هر خط یک نفر — ترتیب ستون‌ها:
				<code>موبایل , کد ملی , نام (اختیاری)</code><br>
				نمونه: <code>09123456789,0012345678,علی رضایی</code>
			</p>
			<form method="post" enctype="multipart/form-data">
				<?php wp_nonce_field( 'pz_sv_import' ); ?>
				<p><input type="file" name="pz_sv_file" accept=".csv,.txt"></p>
				<p style="color:#666">— یا مستقیم بچسبانید —</p>
				<p><textarea name="pz_sv_paste" rows="6" style="width:100%;direction:ltr;font-family:monospace"
					placeholder="09123456789,0012345678,علی رضایی"></textarea></p>
				<p><button class="button button-primary" name="pz_sv_import" value="1">درون‌ریزی</button></p>
			</form>
		</div>

		<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:20px;margin:20px 0;max-width:780px">
			<h2 style="margin-top:0">➕ افزودن یک نفر</h2>
			<form method="post">
				<?php wp_nonce_field( 'pz_sv_add' ); ?>
				<p>
					<input type="text" name="m_mobile" placeholder="موبایل" dir="ltr" style="width:170px">
					<input type="text" name="m_nid" placeholder="کد ملی" dir="ltr" style="width:170px">
					<input type="text" name="m_name" placeholder="نام و نام خانوادگی" style="width:240px">
					<button class="button" name="pz_sv_add" value="1">افزودن</button>
				</p>
			</form>
		</div>

		<form method="get" style="margin:16px 0">
			<input type="hidden" name="page" value="pz-survey-members">
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>"
				placeholder="جستجوی موبایل یا کد ملی" dir="ltr">
			<button class="button">جستجو</button>
		</form>

		<table class="widefat striped">
			<thead><tr>
				<th style="width:60px">#</th>
				<th style="width:140px">موبایل</th>
				<th style="width:140px">کد ملی</th>
				<th>نام و نام خانوادگی</th>
				<th style="width:130px">تاریخ افزودن</th>
				<th style="width:160px">عملیات</th>
			</tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="6">موردی یافت نشد.</td></tr>
			<?php else : foreach ( $rows as $r ) : ?>
				<tr>
					<td><?php echo esc_html( pz_sv_fa_num( $r->id ) ); ?></td>
					<td dir="ltr"><?php echo esc_html( pz_sv_fa_num( $r->mobile ) ); ?></td>
					<td dir="ltr"><?php echo esc_html( pz_sv_fa_num( $r->nid ) ); ?></td>
					<td><?php echo esc_html( $r->full_name ?: '—' ); ?></td>
					<td><?php echo esc_html( pz_sv_fa_num( mysql2date( 'Y/m/d', $r->created_at ) ) ); ?></td>
					<td>
						<button type="button" class="button button-small"
							onclick="var e=document.getElementById('em<?php echo esc_attr( (int) $r->id ); ?>');
								e.style.display=(e.style.display==='table-row'?'none':'table-row');">
							✏️ ویرایش
						</button>
						<a class="button button-small" style="color:#b32d2e"
							onclick="return confirm('این فرد حذف شود؟')"
							href="<?php echo esc_url( wp_nonce_url(
								admin_url( 'admin.php?page=pz-survey-members&del=' . $r->id ),
								'pz_sv_del_' . $r->id ) ); ?>">🗑</a>
					</td>
				</tr>

				<tr id="em<?php echo esc_attr( (int) $r->id ); ?>" style="display:none;background:#fffbf0">
					<td colspan="6" style="padding:16px 22px">
						<form method="post">
							<?php wp_nonce_field( 'pz_sv_editm' ); ?>
							<input type="hidden" name="m_id" value="<?php echo esc_attr( (int) $r->id ); ?>">
							<label>موبایل
								<input type="text" name="e_mobile" dir="ltr" style="width:160px"
									value="<?php echo esc_attr( $r->mobile ); ?>"></label>
							<label style="margin-inline-start:14px">کد ملی
								<input type="text" name="e_nid" dir="ltr" style="width:160px"
									value="<?php echo esc_attr( $r->nid ); ?>"></label>
							<label style="margin-inline-start:14px">نام
								<input type="text" name="e_name" style="width:230px"
									value="<?php echo esc_attr( $r->full_name ); ?>"></label>
							<button class="button button-primary" name="pz_sv_editm" value="1"
								style="margin-inline-start:10px">💾 ذخیره</button>
						</form>
					</td>
				</tr>

			<?php endforeach; endif; ?>
			</tbody>
		</table>

		<form method="post" style="margin-top:26px;padding-top:18px;border-top:1px solid #dcdcde"
			onsubmit="return confirm('⚠️ همهٔ مهمانان مجاز حذف می‌شوند. مطمئن هستید؟')">
			<?php wp_nonce_field( 'pz_sv_clear_members' ); ?>
			<button class="button" style="color:#b32d2e;border-color:#b32d2e"
				name="pz_sv_clear_members" value="1">🗑 حذف همهٔ مهمانان</button>
			<span style="color:#666;font-size:12.5px;margin-inline-start:10px">
				برای پاک کردن لیست آزمایشی</span>
		</form>
	</div>
	<?php
}

/* =========================================================
 * ۴) خروجی CSV
 * ======================================================= */
add_action( 'admin_post_pz_sv_export', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );
	check_admin_referer( 'pz_sv_export' );

	global $wpdb;
	$rows      = $wpdb->get_results( 'SELECT * FROM ' . pz_sv_table_answers() . ' ORDER BY created_at DESC' );
	$questions = pz_sv_questions();

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=nazarsanji-' . date( 'Ymd-Hi' ) . '.csv' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // BOM برای اکسل فارسی

	$head = [ 'تاریخ', 'نام و نام خانوادگی', 'موبایل', 'کد ملی', 'هتل', 'میانگین' ];
	foreach ( $questions as $text ) $head[] = $text;
	fputcsv( $out, $head );

	foreach ( $rows as $r ) {
		$s = json_decode( $r->scores, true );
		$line = [
			mysql2date( 'Y/m/d H:i', $r->created_at ),
			$r->full_name,
			$r->mobile,
			$r->nid,
			$r->hotel,
			number_format( $r->avg_score, 2 ),
		];
		foreach ( array_keys( $questions ) as $qi ) {
			$line[] = isset( $s[ $qi ] ) ? $s[ $qi ] : '';
		}
		fputcsv( $out, $line );
	}
	fclose( $out );
	exit;
} );
