<?php
/**
 * صفحهٔ آمار تفصیلی — تعداد رأی هر ستاره برای هر سؤال
 *
 * نمایش: چند نفر به سؤال ۱ یک ستاره دادند، چند نفر دو ستاره و…
 * با دکمهٔ «جزئیات» که نام افراد را نشان می‌دهد.
 *
 * @package RefahYar
 * @since   1.8.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function () {
	add_submenu_page(
		'pz-survey', 'آمار تفصیلی', 'آمار تفصیلی',
		'manage_options', 'pz-survey-stats', 'pz_sv_page_stats'
	);
}, 15 );

function pz_sv_page_stats() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	global $wpdb;
	$t         = pz_sv_table_answers();
	$questions = pz_sv_questions();

	$rows  = $wpdb->get_results( "SELECT id, full_name, mobile, nid, scores, created_at FROM {$t} ORDER BY created_at DESC" );
	$total = count( $rows );

	/* --------------------------------------------------------
	 * ساخت جدول تجمیعی
	 * matrix[شمارهٔ سؤال][امتیاز] = آرایهٔ افراد
	 * ------------------------------------------------------ */
	$matrix = [];
	foreach ( array_keys( $questions ) as $qi ) {
		$matrix[ $qi ] = [ 1 => [], 2 => [], 3 => [], 4 => [], 5 => [] ];
	}

	foreach ( $rows as $r ) {
		$sc = json_decode( $r->scores, true );
		if ( ! is_array( $sc ) ) continue;
		foreach ( $sc as $qi => $v ) {
			$v = (int) $v;
			if ( isset( $matrix[ $qi ][ $v ] ) ) {
				$matrix[ $qi ][ $v ][] = [
					'name'   => $r->full_name ?: '—',
					'mobile' => $r->mobile,
					'nid'    => $r->nid,
					'date'   => $r->created_at,
				];
			}
		}
	}
	?>
	<div class="wrap">
		<h1>📈 آمار تفصیلی نظرسنجی</h1>
		<p style="color:#666">
			برای هر سؤال، تعداد افرادی که هر امتیاز را داده‌اند.
			با کلیک روی «جزئیات» نام افراد نمایش داده می‌شود.
		</p>

		<?php if ( ! $total ) : ?>
			<div class="notice notice-info"><p>هنوز نظری ثبت نشده است.</p></div>
			</div>
			<?php return; ?>
		<?php endif; ?>

		<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;
			padding:16px 22px;margin:20px 0;display:inline-block">
			<span style="color:#666">تعداد کل شرکت‌کنندگان: </span>
			<strong style="font-size:24px;color:#2e9f8b">
				<?php echo esc_html( pz_sv_fa_num( $total ) ); ?>
			</strong>
			<span style="color:#666"> نفر</span>
		</div>

		<?php $qn = 0; foreach ( $questions as $qi => $qtext ) : $qn++;
			$labels = pz_sv_star_labels( $qi );
			$counts = [];
			$answered = 0;
			for ( $s = 5; $s >= 1; $s-- ) {
				$counts[ $s ] = count( $matrix[ $qi ][ $s ] );
				$answered += $counts[ $s ];
			}
			$sum = 0;
			foreach ( $counts as $s => $c ) $sum += $s * $c;
			$avg = $answered ? round( $sum / $answered, 2 ) : 0;
			?>

			<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;
				padding:20px 24px;margin-bottom:22px">

				<h2 style="margin:0 0 4px;font-size:17px">
					<span style="display:inline-block;width:28px;height:28px;line-height:26px;
						text-align:center;border-radius:50%;background:rgba(46,159,139,.14);
						color:#2e9f8b;font-size:13px;margin-inline-end:8px">
						<?php echo esc_html( pz_sv_fa_num( $qn ) ); ?>
					</span>
					<?php echo esc_html( $qtext ); ?>
				</h2>
				<p style="margin:0 0 14px;color:#666;font-size:13px">
					میانگین:
					<strong style="color:<?php echo esc_attr( $avg >= 4 ? '#2e9f8b' : ( $avg >= 3 ? '#f5a623' : '#c0392b' ) ); ?>">
						<?php echo esc_html( pz_sv_fa_num( number_format( $avg, 2 ) ) ); ?>
					</strong> ★
					· پاسخ‌دهنده: <strong><?php echo esc_html( pz_sv_fa_num( $answered ) ); ?></strong> نفر
				</p>

				<table class="widefat striped" style="max-width:780px">
					<thead><tr>
						<th style="width:150px">امتیاز</th>
						<th style="width:120px">تعداد</th>
						<th style="width:220px">نمودار</th>
						<th style="width:130px">جزئیات</th>
					</tr></thead>
					<tbody>
					<?php for ( $s = 5; $s >= 1; $s-- ) :
						$c   = $counts[ $s ];
						$rid = 'q' . $qi . 's' . $s;
						$bar = $answered ? (int) round( $c * 100 / $answered ) : 0;
						?>
						<tr>
							<td>
								<span style="color:#f5a623;letter-spacing:1px">
									<?php echo esc_html( str_repeat( '★', $s ) . str_repeat( '☆', 5 - $s ) ); ?>
								</span>
								<span style="color:#555;font-size:12.5px;margin-inline-start:6px">
									<?php echo esc_html( $labels[ $s ] ); ?>
								</span>
							</td>
							<td>
								<strong style="font-size:17px;color:<?php echo esc_attr( $c ? '#2e9f8b' : '#999' ); ?>">
									<?php echo esc_html( pz_sv_fa_num( $c ) ); ?>
								</strong>
								<span style="color:#777;font-size:12.5px"> نفر</span>
							</td>
							<td>
								<div style="background:#eef2f3;border-radius:6px;height:16px;overflow:hidden">
									<div style="height:100%;width:<?php echo esc_attr( $bar ); ?>%;
										background:linear-gradient(90deg,#2e9f8b,#51d8c0)"></div>
								</div>
							</td>
							<td>
								<?php if ( $c ) : ?>
									<button type="button" class="button button-small"
										onclick="var e=document.getElementById('<?php echo esc_attr( $rid ); ?>');
											e.style.display=(e.style.display==='table-row'?'none':'table-row');">
										جزئیات (<?php echo esc_html( pz_sv_fa_num( $c ) ); ?>)
									</button>
								<?php else : ?>
									<span style="color:#aaa">—</span>
								<?php endif; ?>
							</td>
						</tr>

						<?php if ( $c ) : ?>
							<tr id="<?php echo esc_attr( $rid ); ?>" style="display:none;background:#f8fbfb">
								<td colspan="4" style="padding:14px 20px">
									<strong style="display:block;margin-bottom:10px">
										افرادی که <?php echo esc_html( pz_sv_fa_num( $s ) ); ?> ستاره
										(<?php echo esc_html( $labels[ $s ] ); ?>) داده‌اند:
									</strong>
									<table class="widefat" style="max-width:640px;background:#fff">
										<thead><tr>
											<th style="width:44px">#</th>
											<th>نام و نام خانوادگی</th>
											<th style="width:135px">شمارهٔ تماس</th>
											<th style="width:135px">کد ملی</th>
											<th style="width:110px">تاریخ</th>
										</tr></thead>
										<tbody>
										<?php $k = 0; foreach ( $matrix[ $qi ][ $s ] as $p ) : $k++; ?>
											<tr>
												<td><?php echo esc_html( pz_sv_fa_num( $k ) ); ?></td>
												<td><strong><?php echo esc_html( $p['name'] ); ?></strong></td>
												<td dir="ltr" style="font-family:monospace;font-size:13px">
													<?php echo esc_html( $p['mobile'] ); ?></td>
												<td dir="ltr" style="font-family:monospace;font-size:13px">
													<?php echo esc_html( $p['nid'] ); ?></td>
												<td><?php echo esc_html( pz_sv_fa_num( mysql2date( 'Y/m/d', $p['date'] ) ) ); ?></td>
											</tr>
										<?php endforeach; ?>
										</tbody>
									</table>
								</td>
							</tr>
						<?php endif; ?>

					<?php endfor; ?>
					</tbody>
				</table>
			</div>

		<?php endforeach; ?>

		<p>
			<a class="button button-primary" href="<?php
				echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=pz_sv_export_stats' ), 'pz_sv_export_stats' ) );
			?>">📥 خروجی اکسل آمار تفصیلی</a>
		</p>
	</div>
	<?php
}

/* =========================================================
 * خروجی CSV آمار تفصیلی
 * ======================================================= */
add_action( 'admin_post_pz_sv_export_stats', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );
	check_admin_referer( 'pz_sv_export_stats' );

	global $wpdb;
	$rows      = $wpdb->get_results( 'SELECT full_name, mobile, nid, scores, created_at FROM ' . pz_sv_table_answers() );
	$questions = pz_sv_questions();

	$matrix = [];
	foreach ( array_keys( $questions ) as $qi ) {
		$matrix[ $qi ] = [ 1 => [], 2 => [], 3 => [], 4 => [], 5 => [] ];
	}
	foreach ( $rows as $r ) {
		$sc = json_decode( $r->scores, true );
		if ( ! is_array( $sc ) ) continue;
		foreach ( $sc as $qi => $v ) {
			$v = (int) $v;
			if ( isset( $matrix[ $qi ][ $v ] ) ) {
				$matrix[ $qi ][ $v ][] = $r;
			}
		}
	}

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=amar-tafsili-' . date( 'Ymd-Hi' ) . '.csv' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );

	fputcsv( $out, [ 'شماره سؤال', 'متن سؤال', 'امتیاز', 'برچسب', 'تعداد', 'نام افراد' ] );

	$qn = 0;
	foreach ( $questions as $qi => $qtext ) {
		$qn++;
		$labels = pz_sv_star_labels( $qi );
		for ( $s = 5; $s >= 1; $s-- ) {
			$people = $matrix[ $qi ][ $s ];
			$names  = [];
			foreach ( $people as $p ) {
				$names[] = ( $p->full_name ?: '—' ) . ' (' . $p->mobile . ')';
			}
			fputcsv( $out, [
				$qn, $qtext, $s, $labels[ $s ], count( $people ), implode( ' | ', $names ),
			] );
		}
	}
	fclose( $out );
	exit;
} );
