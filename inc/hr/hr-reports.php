<?php
/**
 * سامانه ارزیابی عملکرد — صفحهٔ گزارش در پیشخوان وردپرس
 *
 * ⚠️ توابع خواندن داده در hr-report-data.php هستند تا
 *    داشبورد پنل کارکنان هم بتواند از آن‌ها استفاده کند.
 *
 * @package RefahYar
 * @since   3.4.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  منو
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_menu', function () {

	add_submenu_page( 'pz-hr', 'گزارش‌های مدیریتی', 'گزارش‌ها',
		'manage_options', 'pz-hr-reports', 'pz_hr_page_reports' );

}, 12 );


/* ═══════════════════════════════════════════════════
 *  خروجی اکسل
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_init', function () {

	if ( empty( $_GET['pz_hr_rep_csv'] ) ) return;
	if ( ! current_user_can( 'manage_options' ) ) return;
	if ( ! isset( $_GET['_wpnonce'] ) ||
	     ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ),
	                        'pz_hr_rep_csv' ) ) return;

	$period = pz_hr_active_period();
	if ( ! $period ) return;

	$rows = pz_hr_report_rows( (int) $period['id'], [
		'unit'  => sanitize_text_field( wp_unslash( $_GET['unit']  ?? '' ) ),
		'grade' => sanitize_text_field( wp_unslash( $_GET['grade'] ?? '' ) ),
	] );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=hr-report-'
		. gmdate( 'Y-m-d' ) . '.csv' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );

	fputcsv( $out, [
		'کد ملی', 'نام', 'واحد', 'پست', 'نقش',
		'نمرهٔ سرپرست', 'وضعیت سرپرست', 'ارزیاب',
		'خودارزیابی', 'اختلاف', 'سطح عملکرد',
	] );

	foreach ( $rows as $r ) {
		fputcsv( $out, [
			$r['nid'],
			$r['name'],
			$r['unit'],
			$r['post'],
			pz_hr_role_label( $r['role'] ),
			$r['mgr_pct']  !== null ? $r['mgr_pct']  : '',
			$r['mgr_st']   ? pz_hr_status_label( $r['mgr_st'] ) : 'ثبت نشده',
			$r['rater'],
			$r['self_pct'] !== null ? $r['self_pct'] : '',
			$r['gap']      !== null ? $r['gap']      : '',
			$r['grade']['label'] ?? '',
		] );
	}

	fclose( $out );
	exit;
} );


/* ═══════════════════════════════════════════════════
 *  صفحه
 * ═══════════════════════════════════════════════════ */

function pz_hr_page_reports() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	if ( ! pz_hr_table_exists( 'evals' ) ) {
		echo '<div class="wrap"><h1>📊 گزارش‌های مدیریتی</h1>'
			. '<div class="notice notice-error"><p>جدول‌های سامانه ساخته نشده‌اند. '
			. 'به صفحهٔ <b>🚀 راه‌اندازی</b> بروید.</p></div></div>';
		return;
	}

	$periods = pz_hr_periods();
	$pid     = isset( $_GET['pid'] ) ? (int) $_GET['pid'] : 0;

	if ( ! $pid ) {
		$act = pz_hr_active_period();
		$pid = $act ? (int) $act['id'] : ( $periods ? (int) $periods[0]['id'] : 0 );
	}

	if ( ! $pid ) {
		echo '<div class="wrap"><h1>📊 گزارش‌های مدیریتی</h1>'
			. '<div class="notice notice-warning"><p>هیچ دوره‌ای وجود ندارد. '
			. 'از صفحهٔ <b>🗓 دوره‌ها</b> یکی بسازید.</p></div></div>';
		return;
	}

	$tab   = isset( $_GET['tab'] )   ? sanitize_text_field( wp_unslash( $_GET['tab'] ) )   : 'sum';
	$unit  = isset( $_GET['unit'] )  ? sanitize_text_field( wp_unslash( $_GET['unit'] ) )  : '';
	$grade = isset( $_GET['grade'] ) ? sanitize_text_field( wp_unslash( $_GET['grade'] ) ) : '';
	$sort  = isset( $_GET['sort'] )  ? sanitize_text_field( wp_unslash( $_GET['sort'] ) )  : 'percent';

	$rows = pz_hr_report_rows( $pid, [
		'unit' => $unit, 'grade' => $grade, 'sort' => $sort,
	] );

	$sum   = pz_hr_report_summary( $rows );
	$base  = admin_url( 'admin.php?page=pz-hr-reports' );
	$purl  = add_query_arg( 'pid', $pid, $base );

	$cur = null;
	foreach ( $periods as $p ) {
		if ( (int) $p['id'] === $pid ) { $cur = $p; break; }
	}
	?>
	<div class="wrap pz-rep">
		<h1>📊 گزارش‌های مدیریتی و آماری</h1>
		<p class="description" style="font-size:13.5px;max-width:900px">
			بند ۶ و ۷ نامهٔ ۵۰۰/۰۵/۱۷۶۹ — نتایج ارزیابی · تحلیل واحدها ·
			نقاط قوت و بهبود · آمار تصمیم‌های منابع انسانی
		</p>

		<?php /* ---------- انتخاب دوره ---------- */ ?>
		<div class="card" style="max-width:900px;margin-bottom:16px">
			<form method="get" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
				<input type="hidden" name="page" value="pz-hr-reports">
				<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
				<label><b>دوره:</b>
					<select name="pid" onchange="this.form.submit()">
						<?php foreach ( $periods as $p ) : ?>
							<option value="<?php echo esc_attr( $p['id'] ); ?>"
								<?php selected( $pid, (int) $p['id'] ); ?>>
								<?php echo esc_html( $p['title'] ); ?>
								<?php echo $p['status'] === 'open' ? ' 🟢' : ''; ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>

				<span style="color:#666;font-size:13px">
					<?php echo esc_html( pz_sv_fa_num( $sum['total'] ) ); ?> نفر ·
					<?php echo esc_html( pz_sv_fa_num( $sum['rated'] ) ); ?> ارزیابی‌شده
				</span>

				<span style="margin-inline-start:auto">
					<?php if ( function_exists( 'pz_print_btn_on' ) && pz_print_btn_on( 'hr_report' ) ) : /* 🖨 ۳.۵۳.۰ */ ?>
						<a class="button" href="#" onclick="window.print();return false">🖨 پرینت</a>
					<?php endif; ?>
					<a class="button button-primary" href="<?php
						echo esc_url( wp_nonce_url( add_query_arg( [
							'pz_hr_rep_csv' => 1,
							'unit'          => $unit,
							'grade'         => $grade,
						], admin_url( 'admin.php' ) ), 'pz_hr_rep_csv' ) );
					?>">📥 خروجی اکسل</a>
				</span>
			</form>
		</div>

		<?php /* ---------- زبانه‌ها ---------- */ ?>
		<h2 class="nav-tab-wrapper" style="margin-bottom:18px">
			<?php
			$tabs = [
				'sum'   => '📊 خلاصه',
				'units' => '🏢 واحدها',
				'staff' => '👥 افراد',
				'notes' => '💡 تحلیل متنی',
			];
			foreach ( $tabs as $tk => $tl ) :
				$u = add_query_arg( [ 'tab' => $tk, 'pid' => $pid ], $base );
				?>
				<a href="<?php echo esc_url( $u ); ?>"
					class="nav-tab <?php echo $tab === $tk ? 'nav-tab-active' : ''; ?>">
					<?php echo esc_html( $tl ); ?></a>
			<?php endforeach; ?>
		</h2>

		<?php if ( ! $sum['rated'] ) : ?>
			<div class="notice notice-info inline" style="max-width:900px">
				<p><b>هنوز ارزیابی‌ای ثبت نشده.</b>
				گزارش‌ها به‌محض اینکه کارکنان و سرپرست‌ها نمره بدهند پر می‌شوند.</p>
			</div>
		<?php endif; ?>

		<?php
		if ( $tab === 'units' )      pz_hr_rep_tab_units( $rows, $sum );
		elseif ( $tab === 'staff' )  pz_hr_rep_tab_staff( $rows, $sum, $pid, $unit, $grade, $sort, $base );
		elseif ( $tab === 'notes' )  pz_hr_rep_tab_notes( $pid );
		else                         pz_hr_rep_tab_sum( $rows, $sum, $cur );
		?>
	</div>

	<style>
	.pz-rep .pz-kpi{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));
	  gap:14px;max-width:900px;margin-bottom:20px}
	.pz-rep .pz-kbox{background:#fff;border:1px solid #dcdcde;border-radius:10px;
	  padding:16px 18px;text-align:center}
	.pz-rep .pz-kbox b{display:block;font-size:26px;line-height:1.4;color:#1f7a6b}
	.pz-rep .pz-kbox span{font-size:12.5px;color:#666}
	.pz-rep .pz-bar{background:#eceff1;border-radius:8px;height:22px;overflow:hidden;position:relative}
	.pz-rep .pz-bar i{display:block;height:100%;border-radius:8px}
	.pz-rep .pz-bar em{position:absolute;inset-inline-start:8px;top:0;line-height:22px;
	  font-style:normal;font-size:11.5px;font-weight:700;color:#1d2327}
	.pz-rep .pz-legend{display:flex;gap:14px;flex-wrap:wrap;font-size:12.5px;margin:8px 0}
	.pz-rep .pz-legend i{display:inline-block;width:12px;height:12px;border-radius:3px;
	  margin-inline-end:5px;vertical-align:-1px}
	@media print{
	  .nav-tab-wrapper,#adminmenumain,#wpadminbar,#wpfooter,.pz-rep form,
	  .notice,.pz-rep .button{display:none !important}
	  #wpcontent{margin-inline-start:0 !important;padding:0 !important}
	  .pz-rep .card,.pz-rep table{box-shadow:none !important;border:1px solid #999 !important}
	  body{background:#fff}
	}
	</style>
	<?php
}


/* ───────── زبانه ۱ — خلاصه ───────── */
function pz_hr_rep_tab_sum( $rows, $sum, $cur ) {

	$grades = function_exists( 'pz_hr_grades' ) ? pz_hr_grades() : [];
	$pct = function ( $n, $t ) { return $t > 0 ? round( $n / $t * 100 ) : 0; };
	?>

	<div class="pz-kpi">
		<div class="pz-kbox">
			<b><?php echo esc_html( pz_sv_fa_num( $sum['total'] ) ); ?></b>
			<span>کل کارکنان</span>
		</div>
		<div class="pz-kbox">
			<b><?php echo esc_html( pz_sv_fa_num( $sum['rated'] ) ); ?></b>
			<span>ارزیابی‌شده</span>
		</div>
		<div class="pz-kbox">
			<b style="color:<?php
				echo esc_attr( $sum['avg'] >= 70 ? '#2e9f8b' : '#c9852b' ); ?>">
				<?php echo esc_html( pz_sv_fa_num( $sum['avg'] ) ); ?></b>
			<span>میانگین سازمان</span>
		</div>
		<div class="pz-kbox">
			<b style="color:#2e9f8b"><?php
				echo esc_html( $sum['max'] !== null ? pz_sv_fa_num( $sum['max'] ) : '—' );
			?></b>
			<span>بالاترین</span>
		</div>
		<div class="pz-kbox">
			<b style="color:#d63638"><?php
				echo esc_html( $sum['min'] !== null ? pz_sv_fa_num( $sum['min'] ) : '—' );
			?></b>
			<span>پایین‌ترین</span>
		</div>
	</div>

	<?php /* پیشرفت */ ?>
	<div class="card" style="max-width:900px;margin-bottom:18px">
		<h2 style="margin-top:0">📈 پیشرفت ارزیابی</h2>
		<table style="width:100%;font-size:13.5px">
			<?php
			$prog = [
				[ '✅ تأییدشده',    $sum['approved'], '#2e9f8b' ],
				[ '⏳ منتظر تأیید', $sum['pending'],  '#c9852b' ],
				[ '⭕ ثبت نشده',    $sum['none'],     '#8a9aa4' ],
			];
			foreach ( $prog as $p ) : ?>
				<tr>
					<td style="width:130px"><?php echo esc_html( $p[0] ); ?></td>
					<td style="width:110px">
						<b><?php echo esc_html( pz_sv_fa_num( $p[1] ) ); ?></b> نفر
					</td>
					<td>
						<div class="pz-bar">
							<i style="width:<?php echo esc_attr( $pct( $p[1], $sum['total'] ) );
								?>%;background:<?php echo esc_attr( $p[2] ); ?>"></i>
							<em><?php echo esc_html( pz_sv_fa_num( $pct( $p[1], $sum['total'] ) ) ); ?>٪</em>
						</div>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
	</div>

	<?php /* توزیع سطوح */ ?>
	<div class="card" style="max-width:900px;margin-bottom:18px">
		<h2 style="margin-top:0">🎯 توزیع سطوح عملکرد</h2>

		<?php if ( ! $sum['grades'] ) : ?>
			<p class="description">هنوز داده‌ای نیست.</p>
		<?php else : ?>
			<table style="width:100%;font-size:13.5px">
				<?php foreach ( $grades as $g ) :
					$n = $sum['grades'][ $g['label'] ] ?? 0;
					?>
					<tr>
						<td style="width:130px">
							<span style="display:inline-block;width:11px;height:11px;border-radius:3px;
								background:<?php echo esc_attr( $g['color'] ); ?>;
								margin-inline-end:6px"></span>
							<?php echo esc_html( $g['label'] ); ?>
						</td>
						<td style="width:110px">
							<b><?php echo esc_html( pz_sv_fa_num( $n ) ); ?></b> نفر
						</td>
						<td>
							<div class="pz-bar">
								<i style="width:<?php echo esc_attr( $pct( $n, $sum['rated'] ) );
									?>%;background:<?php echo esc_attr( $g['color'] ); ?>"></i>
								<em><?php echo esc_html( pz_sv_fa_num( $pct( $n, $sum['rated'] ) ) ); ?>٪</em>
							</div>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>

			<p class="description" style="margin-bottom:0">
				مرزهای این سطوح از <b>⚙️ تنظیمات ← 📊 سطوح تفسیر</b> قابل تغییر است.
			</p>
		<?php endif; ?>
	</div>

	<?php /* بند ۷ — تصمیم‌های منابع انسانی */ ?>
	<div class="card" style="max-width:900px">
		<h2 style="margin-top:0">🎓 بند ۷ — پیشنهاد برای تصمیم‌های منابع انسانی</h2>
		<p class="description">
			بر اساس نمرهٔ ارزیابی سرپرست · فقط پیشنهاد است، تصمیم با مدیریت
		</p>

		<?php
		$g1 = function_exists( 'pz_hr_opt' ) ? (int) pz_hr_opt( 'grade_1' ) : 90;
		$g4 = function_exists( 'pz_hr_opt' ) ? (int) pz_hr_opt( 'grade_4' ) : 60;

		$cat = [
			'promo' => [ 'title' => '🏆 نامزد ارتقا و تشویق',
				'desc' => 'نمرهٔ ' . pz_sv_fa_num( $g1 ) . ' و بالاتر',
				'color' => '#2e9f8b', 'list' => [] ],
			'succ'  => [ 'title' => '🎯 نامزد جانشین‌پروری',
				'desc' => 'نمرهٔ بالا و پست سرپرستی/کارشناسی',
				'color' => '#2271b1', 'list' => [] ],
			'train' => [ 'title' => '📚 نیازمند آموزش',
				'desc' => 'نمرهٔ کمتر از ' . pz_sv_fa_num( $g4 ),
				'color' => '#d63638', 'list' => [] ],
			'gap'   => [ 'title' => '⚠️ اختلاف زیاد خودارزیابی و سرپرست',
				'desc' => 'بیش از ۲۰ نمره — نیاز به گفت‌وگو',
				'color' => '#c9852b', 'list' => [] ],
		];

		foreach ( $rows as $r ) {
			if ( $r['main'] === null ) continue;

			if ( $r['main'] >= $g1 ) {
				$cat['promo']['list'][] = $r;
				if ( in_array( $r['role'], [ 'manager' ], true )
				  || mb_strpos( (string) $r['post'], 'کارشناس' ) !== false ) {
					$cat['succ']['list'][] = $r;
				}
			}

			if ( $r['main'] < $g4 ) {
				$cat['train']['list'][] = $r;
			}

			if ( $r['gap'] !== null && abs( $r['gap'] ) > 20 ) {
				$cat['gap']['list'][] = $r;
			}
		}
		?>

		<?php foreach ( $cat as $c ) : ?>
			<div style="border-inline-start:4px solid <?php echo esc_attr( $c['color'] ); ?>;
				background:#fafbfc;padding:12px 16px;border-radius:0 8px 8px 0;margin-bottom:12px">
				<b style="color:<?php echo esc_attr( $c['color'] ); ?>">
					<?php echo esc_html( $c['title'] ); ?>
					(<?php echo esc_html( pz_sv_fa_num( count( $c['list'] ) ) ); ?>)
				</b>
				<span style="font-size:12px;color:#888">
					· <?php echo esc_html( $c['desc'] ); ?></span>

				<?php if ( $c['list'] ) : ?>
					<div style="margin-top:7px;font-size:13px;line-height:2">
						<?php
						$out = [];
						foreach ( array_slice( $c['list'], 0, 25 ) as $p ) {
							$out[] = esc_html( $p['name'] ) . ' <span style="color:#888">('
								. esc_html( pz_sv_fa_num( $p['main'] ) ) . ')</span>';
						}
						echo wp_kses_post( implode( ' · ', $out ) );
						if ( count( $c['list'] ) > 25 ) {
							echo ' <span style="color:#888">… و '
								. esc_html( pz_sv_fa_num( count( $c['list'] ) - 25 ) )
								. ' نفر دیگر</span>';
						}
						?>
					</div>
				<?php else : ?>
					<div style="margin-top:5px;font-size:12.5px;color:#888">کسی در این دسته نیست.</div>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}


/* ───────── زبانه ۲ — واحدها ───────── */
function pz_hr_rep_tab_units( $rows, $sum ) {

	$units = pz_hr_report_units( $rows );
	?>
	<div class="card" style="max-width:900px;margin-bottom:18px">
		<h2 style="margin-top:0">🏢 مقایسهٔ واحدها — بند ۶</h2>
		<p class="description">
			میانگین نمرهٔ هر واحد · مرتب‌شده از بالاترین
			<?php if ( $sum['avg'] ) : ?>
				· میانگین کل سازمان: <b><?php
					echo esc_html( pz_sv_fa_num( $sum['avg'] ) ); ?></b>
			<?php endif; ?>
		</p>

		<?php if ( ! $units ) : ?>
			<p class="description">داده‌ای نیست.</p>
		<?php else : ?>
			<table style="width:100%;font-size:13.5px">
				<?php foreach ( $units as $u ) :
					if ( ! $u['rated'] ) continue;
					$g = pz_hr_grade( $u['avg'] );
					$above = $sum['avg'] && $u['avg'] >= $sum['avg'];
					?>
					<tr>
						<td style="width:210px;padding:6px 0">
							<b><?php echo esc_html( $u['unit'] ); ?></b><br>
							<span style="font-size:11.5px;color:#888">
								<?php echo esc_html( pz_sv_fa_num( $u['rated'] ) ); ?> از
								<?php echo esc_html( pz_sv_fa_num( $u['total'] ) ); ?> نفر
							</span>
						</td>
						<td style="width:75px">
							<b style="font-size:16px;color:<?php echo esc_attr( $g['color'] ); ?>">
								<?php echo esc_html( pz_sv_fa_num( $u['avg'] ) ); ?></b>
						</td>
						<td>
							<div class="pz-bar" style="height:26px">
								<i style="width:<?php echo esc_attr( min( 100, $u['avg'] ) );
									?>%;background:<?php echo esc_attr( $g['color'] ); ?>"></i>
								<em style="line-height:26px"><?php
									echo esc_html( $g['label'] );
									echo $above ? ' ▲' : ' ▼';
								?></em>
							</div>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
		<?php endif; ?>
	</div>

	<?php if ( $units ) : ?>
		<table class="wp-list-table widefat fixed striped" style="max-width:900px">
			<thead><tr>
				<th style="width:190px">واحد</th>
				<th style="width:70px">نفرات</th>
				<th style="width:80px">میانگین</th>
				<th style="width:95px">سطح</th>
				<th>بهترین</th>
				<th>ضعیف‌ترین</th>
			</tr></thead>
			<tbody>
			<?php foreach ( $units as $u ) :
				if ( ! $u['rated'] ) continue;
				$g = pz_hr_grade( $u['avg'] ); ?>
				<tr>
					<td><b><?php echo esc_html( $u['unit'] ); ?></b></td>
					<td><?php echo esc_html( pz_sv_fa_num( $u['rated'] ) ); ?></td>
					<td><b><?php echo esc_html( pz_sv_fa_num( $u['avg'] ) ); ?></b></td>
					<td><span style="color:<?php echo esc_attr( $g['color'] ); ?>;font-weight:700">
						<?php echo esc_html( $g['label'] ); ?></span></td>
					<td style="font-size:12.5px">
						<?php echo esc_html( $u['top'] ); ?>
						<span style="color:#888">(<?php
							echo esc_html( pz_sv_fa_num( $u['max'] ) ); ?>)</span>
					</td>
					<td style="font-size:12.5px">
						<?php echo esc_html( $u['low'] ); ?>
						<span style="color:#888">(<?php
							echo esc_html( pz_sv_fa_num( $u['min'] ) ); ?>)</span>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<?php
}


/* ───────── زبانه ۳ — افراد ───────── */
function pz_hr_rep_tab_staff( $rows, $sum, $pid, $unit, $grade, $sort, $base ) {

	$units  = function_exists( 'pz_hr_units' ) ? pz_hr_units() : [];
	$grades = function_exists( 'pz_hr_grades' ) ? pz_hr_grades() : [];
	?>
	<div class="card" style="max-width:900px;margin-bottom:16px">
		<form method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
			<input type="hidden" name="page" value="pz-hr-reports">
			<input type="hidden" name="tab"  value="staff">
			<input type="hidden" name="pid"  value="<?php echo esc_attr( $pid ); ?>">

			<select name="unit">
				<option value="">— همهٔ واحدها —</option>
				<?php foreach ( $units as $u ) : ?>
					<option value="<?php echo esc_attr( $u ); ?>"
						<?php selected( $unit, $u ); ?>><?php echo esc_html( $u ); ?></option>
				<?php endforeach; ?>
			</select>

			<select name="grade">
				<option value="">— همهٔ سطوح —</option>
				<?php foreach ( $grades as $g ) : ?>
					<option value="<?php echo esc_attr( $g['label'] ); ?>"
						<?php selected( $grade, $g['label'] ); ?>>
						<?php echo esc_html( $g['label'] ); ?></option>
				<?php endforeach; ?>
			</select>

			<select name="sort">
				<option value="percent" <?php selected( $sort, 'percent' ); ?>>
					مرتب: بیشترین نمره</option>
				<option value="gap" <?php selected( $sort, 'gap' ); ?>>
					مرتب: بیشترین اختلاف</option>
				<option value="unit" <?php selected( $sort, 'unit' ); ?>>
					مرتب: واحد</option>
			</select>

			<button class="button">اعمال</button>
			<?php if ( $unit || $grade ) : ?>
				<a class="button" href="<?php
					echo esc_url( add_query_arg( [ 'tab' => 'staff', 'pid' => $pid ], $base ) );
				?>">پاک کردن</a>
			<?php endif; ?>
		</form>
	</div>

	<p><b><?php echo esc_html( pz_sv_fa_num( count( $rows ) ) ); ?></b> نفر</p>

	<table class="wp-list-table widefat fixed striped">
		<thead><tr>
			<th style="width:150px">نام</th>
			<th style="width:130px">واحد</th>
			<th>پست</th>
			<th style="width:85px">سرپرست</th>
			<th style="width:85px">خودارزیابی</th>
			<th style="width:75px">اختلاف</th>
			<th style="width:100px">سطح</th>
		</tr></thead>
		<tbody>
		<?php if ( ! $rows ) : ?>
			<tr><td colspan="7">کسی با این فیلتر پیدا نشد.</td></tr>
		<?php endif; ?>

		<?php foreach ( $rows as $r ) : ?>
			<tr>
				<td>
					<b><?php echo esc_html( $r['name'] ); ?></b><br>
					<span style="font-size:11px;color:#888" dir="ltr"><?php
						echo esc_html( $r['nid'] ); ?></span>
				</td>
				<td style="font-size:12.5px"><?php echo esc_html( $r['unit'] ); ?></td>
				<td style="font-size:12.5px;color:#666"><?php echo esc_html( $r['post'] ); ?></td>
				<td>
					<?php if ( $r['mgr_pct'] !== null ) : ?>
						<b><?php echo esc_html( pz_sv_fa_num( $r['mgr_pct'] ) ); ?></b>
					<?php else : ?>
						<span style="color:#aaa">—</span>
					<?php endif; ?>
				</td>
				<td>
					<?php if ( $r['self_pct'] !== null ) : ?>
						<?php echo esc_html( pz_sv_fa_num( $r['self_pct'] ) ); ?>
					<?php else : ?>
						<span style="color:#aaa">—</span>
					<?php endif; ?>
				</td>
				<td>
					<?php if ( $r['gap'] !== null ) :
						$big = abs( $r['gap'] ) > 20; ?>
						<span style="color:<?php echo $big ? '#d63638' : '#666';
							?>;font-weight:<?php echo $big ? '700' : '400'; ?>">
							<?php echo esc_html( ( $r['gap'] > 0 ? '+' : '' )
								. pz_sv_fa_num( $r['gap'] ) ); ?>
						</span>
					<?php else : ?>
						<span style="color:#aaa">—</span>
					<?php endif; ?>
				</td>
				<td>
					<?php if ( $r['grade'] ) : ?>
						<span style="color:<?php echo esc_attr( $r['grade']['color'] );
							?>;font-weight:700;font-size:12.5px">
							<?php echo esc_html( $r['grade']['label'] ); ?></span>
					<?php else : ?>
						<span style="color:#aaa;font-size:12px">ثبت نشده</span>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<p class="description" style="margin-top:12px">
		<b>اختلاف</b> = خودارزیابی منهای نمرهٔ سرپرست.
		عدد مثبت بزرگ یعنی کارمند خودش را بالاتر دیده — جای گفت‌وگو دارد.
	</p>
	<?php
}


/* ───────── زبانه ۴ — تحلیل متنی ───────── */
function pz_hr_rep_tab_notes( $pid ) {

	$blocks = [
		[ 'key' => 'strengths',    'kind' => 'manager',
		  'title' => '💪 نقاط قوت — از نگاه سرپرست', 'color' => '#2e9f8b' ],
		[ 'key' => 'improvements', 'kind' => 'manager',
		  'title' => '📈 زمینه‌های بهبود — از نگاه سرپرست', 'color' => '#c9852b' ],
		[ 'key' => 'strengths',    'kind' => 'self',
		  'title' => '🙋 نقاط قوت — از نگاه خود کارکنان', 'color' => '#2271b1' ],
		[ 'key' => 'suggestion',   'kind' => 'self',
		  'title' => '💡 پیشنهادهای کارکنان', 'color' => '#7c3aed' ],
	];
	?>
	<p class="description" style="max-width:900px">
		بند ۶ نامه — «نقاط قوت و زمینه‌های بهبود». متن‌هایی که در کادرهای
		تشریحی فرم نوشته شده‌اند، مرتب‌شده از بالاترین نمره.
	</p>

	<?php foreach ( $blocks as $b ) :
		$notes = pz_hr_report_notes( $pid, $b['key'], $b['kind'] );
		?>
		<div class="card" style="max-width:900px;margin-bottom:18px;
			border-inline-start:4px solid <?php echo esc_attr( $b['color'] ); ?>">
			<h2 style="margin-top:0;color:<?php echo esc_attr( $b['color'] ); ?>">
				<?php echo esc_html( $b['title'] ); ?>
				<span style="font-size:13px;color:#888;font-weight:normal">
					(<?php echo esc_html( pz_sv_fa_num( count( $notes ) ) ); ?>)</span>
			</h2>

			<?php if ( ! $notes ) : ?>
				<p class="description">هنوز چیزی نوشته نشده.</p>
			<?php else : ?>
				<div style="max-height:420px;overflow-y:auto">
					<?php foreach ( array_slice( $notes, 0, 60 ) as $n ) : ?>
						<div style="border-bottom:1px solid #f0f0f1;padding:9px 0">
							<div style="font-size:12.5px;color:#666">
								<b style="color:#1d2327"><?php echo esc_html( $n['name'] ); ?></b>
								<?php if ( $n['unit'] ) : ?>
									· <?php echo esc_html( $n['unit'] ); ?>
								<?php endif; ?>
								<span style="color:#888">
									· <?php echo esc_html( pz_sv_fa_num( $n['pct'] ) ); ?></span>
							</div>
							<div style="font-size:13.5px;line-height:1.9;margin-top:3px">
								<?php echo esc_html( $n['txt'] ); ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<?php if ( count( $notes ) > 60 ) : ?>
					<p class="description" style="margin-bottom:0">
						۶۰ مورد اول نمایش داده شد. برای دیدن همه از خروجی اکسل استفاده کنید.
					</p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
	<?php
}
