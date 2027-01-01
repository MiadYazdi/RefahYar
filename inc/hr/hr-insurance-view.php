<?php
/**
 * نظرسنجی همایش بیمه — گزارش HR در الگوی نظرسنجی اماکن و المپیاد.
 * دسترسی خواندن پاسخ‌ها فقط برای مدیرعامل.
 *
 * @package RefahYar
 * @since   6.19.19
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function pz_hr_can_see_insconf() {
	$me = function_exists( 'pz_hr_current' ) ? pz_hr_current() : null;
	return (bool) ( $me && (string) ( $me['role'] ?? '' ) === 'ceo' );
}

/** نمایش همهٔ رقم‌های گزارش بیمه با ارقام لاتین، مستقل از تنظیم فارسی سایت. */
function pz_hr_insconf_en_num( $number ) {
	return strtr( (string) $number, [
		'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
		'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
		'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
		'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
	] );
}

/** میانگین را با همان پنج ستارهٔ جدول المپیاد نشان می‌دهد؛ رقم‌ها لاتین می‌مانند. */
function pz_hr_insconf_stars_html( $average ) {
	$average = (float) $average;
	$full = max( 0, min( 5, (int) round( $average ) ) );
	$out = '<span class="pzh-facst" title="' . esc_attr( number_format( $average, 2 ) ) . '">';
	for ( $i = 1; $i <= 5; $i++ ) {
		$out .= '<span style="color:' . ( $i <= $full ? '#ffc857' : '#44606c' ) . '">★</span>';
	}
	$out .= ' <b>' . esc_html( pz_hr_insconf_en_num( number_format( $average, 2 ) ) ) . '</b></span>';
	return $out;
}

/** کارت درون «سامانه خدمات کارکنان»، پایین کارت‌های اماکن و المپیاد. */
function pz_hr_insconf_card() {
	if ( ! pz_hr_can_see_insconf() ) return;
	global $wpdb;
	$count = 0;
	if ( function_exists( 'pz_insconf_table_exists' ) && pz_insconf_table_exists() ) {
		$count = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . pz_insconf_table() ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
	$url = add_query_arg( 'view', 'insconf', pz_hr_page_url() );
	?>
	<a class="pz-hr-repbanner insconf reveal" href="<?php echo esc_url( $url ); ?>">
		<span class="ic"><?php echo pz_icon( 'star', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<span class="tx"><b>نظرسنجی همایش بیمه</b>
			<em><?php echo esc_html( pz_hr_insconf_en_num( $count ) ); ?> پاسخ ثبت‌شده · ارزیابی‌ها · آمار تفصیلی</em></span>
		<span class="go">مشاهده</span>
	</a>
	<?php
}

function pz_hr_insconf_load_rows() {
	global $wpdb;
	if ( ! function_exists( 'pz_insconf_table_exists' ) || ! pz_insconf_table_exists() ) return [];
	return (array) $wpdb->get_results( 'SELECT * FROM ' . pz_insconf_table() . ' ORDER BY created_at DESC, id DESC', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
}

function pz_hr_insconf_report_url( $args = [] ) {
	return add_query_arg( array_merge( [ 'view' => 'insconf' ], $args ), pz_hr_page_url() );
}

/** Secure, reversible response deletion and restoration. */
add_action( 'template_redirect', function () {
	$delete = ! empty( $_POST['pz_insconf_delete'] );
	$restore = ! empty( $_POST['pz_insconf_restore'] );
	if ( ! $delete && ! $restore ) return;
	$id = absint( $delete ? $_POST['pz_insconf_delete'] : $_POST['pz_insconf_restore'] );
	$action = $delete ? 'delete' : 'restore';
	$nonce_action = 'pz_insconf_' . $action . '_' . $id;
	$code = 'error';
	if ( ! wp_verify_nonce( $_POST['pz_insconf_nonce'] ?? '', $nonce_action ) ) {
		$code = 'bad-nonce';
	} elseif ( ! pz_hr_can_see_insconf() ) {
		$code = 'forbidden';
	} else {
		$me = function_exists( 'pz_hr_current' ) ? pz_hr_current() : null;
		$who = $me ? trim( ( $me['first_name'] ?? '' ) . ' ' . ( $me['last_name'] ?? '' ) ) : '';
		$result = $delete ? pz_insconf_delete_eval( $id, $who ) : pz_insconf_trash_restore( $id );
		if ( ! empty( $result[0] ) ) $code = $delete ? 'trashed' : 'restored';
		elseif ( ! $delete && ! empty( $result[1] ) && strpos( $result[1], 'پاسخ تازه‌ای' ) !== false ) $code = 'restore-conflict';
	}
	wp_safe_redirect( pz_hr_insconf_report_url( [ 't' => $delete ? 'list' : 'trash', 'insconf_msg' => $code ] ) );
	exit;
}, 6 );

function pz_hr_insconf_notice() {
	// phpcs:ignore WordPress.Security.NonceVerification
	$code = isset( $_GET['insconf_msg'] ) ? sanitize_key( wp_unslash( $_GET['insconf_msg'] ) ) : '';
	$messages = [
		'trashed' => [ 'ok', 'پاسخ به سطل بازیافت منتقل شد و قابل بازگردانی است.' ],
		'restored' => [ 'ok', 'پاسخ از سطل بازیافت بازگردانده شد.' ],
		'bad-nonce' => [ 'err', 'نشست منقضی شده است؛ صفحه را تازه کنید و دوباره تلاش کنید.' ],
		'forbidden' => [ 'err', 'شما اجازهٔ انجام این کار را ندارید.' ],
		'restore-conflict' => [ 'err', 'برای این کد ملی پاسخ تازه‌ای ثبت شده؛ ابتدا آن را بررسی کنید.' ],
		'error' => [ 'err', 'این عملیات انجام نشد؛ پاسخی از دست نرفته است.' ],
	];
	if ( empty( $messages[ $code ] ) ) return;
	$class = $messages[ $code ][0] === 'ok' ? 'ok' : 'err';
	?><div class="pz-hr-alert <?php echo esc_attr( $class ); ?> pzi-insconf-alert"><?php echo esc_html( $messages[ $code ][1] ); ?></div><?php
}

function pz_hr_insconf_tabs( $on, $total ) {
	$tabs = [
		'list'  => [ 'ارزیابی‌ها', $total, '' ],
		'stats' => [ '📊 آمار تفصیلی', $total, 'stats' ],
		'trash' => [ '♻️ سطل بازیافت', pz_insconf_trash_count(), 'trash' ],
	];
	?>
	<div class="pzh-car-tabs">
		<?php foreach ( $tabs as $key => $tab ) :
			$url = pz_hr_insconf_report_url( [ 't' => $tab[2] ? $tab[2] : 'list' ] ); ?>
			<a class="pzh-car-tab<?php echo $on === $key ? ' on' : ''; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $tab[0] ); ?>
				<span>(<?php echo esc_html( pz_hr_insconf_en_num( (int) $tab[1] ) ); ?>)</span></a>
		<?php endforeach; ?>
	</div>
	<?php
}

/** Response rows normalized for the same question/bucket layout used by fac and oly. */
function pz_hr_insconf_matrix( $rows ) {
	$questions = pz_insconf_questions();
	$matrix = [];
	for ( $i = 1; $i <= 17; $i++ ) {
		$matrix[ $i ] = [ 'text' => $questions[ $i ]['text'], 'type' => 'stars', 'n' => 0, 'sum' => 0, 'avg' => 0, 'buckets' => [] ];
		for ( $score = 5; $score >= 1; $score-- ) $matrix[ $i ]['buckets'][ (string) $score ] = [];
	}
	$matrix[20] = [ 'text' => $questions[20]['text'], 'type' => 'yesno', 'n' => 0, 'sum' => 0, 'avg' => 0, 'buckets' => [ 'بلی' => [], 'خیر' => [], 'تاحدودی' => [] ] ];
	foreach ( $rows as $row ) {
		$is_current = (int) ( $row['survey_version'] ?? 1 ) >= 2;
		$person = [ 'id' => (int) ( $row['id'] ?? 0 ), 'name' => (string) ( $row['full_name'] ?? '' ), 'province' => (string) ( $row['province'] ?? '' ), 'position' => (string) ( $row['position'] ?? '' ), 'date' => (string) ( $row['created_at'] ?? '' ) ];
		for ( $i = 1; $i <= 17; $i++ ) {
			/* نسخهٔ قبلی فقط ۱۵ امتیاز عددی داشت؛ دو پرسش امتیازی جدید، بدون دادهٔ قدیمی می‌مانند. */
			if ( ! $is_current && $i > 15 ) continue;
			$value = (int) ( $row[ ( $is_current ? 'v2_q' : 'q' ) . $i ] ?? 0 );
			if ( $value < 1 || $value > 5 ) continue;
			$matrix[ $i ]['buckets'][ (string) $value ][] = $person;
			$matrix[ $i ]['n']++; $matrix[ $i ]['sum'] += $value;
		}
		/* پرسش تداوم همایش از v2_q20 و ستون تاریخی q18 خوانده می‌شود. */
		$value = (int) ( $row[ $is_current ? 'v2_q20' : 'q18' ] ?? 0 );
		$key = [ 1 => 'بلی', 2 => 'خیر', 3 => 'تاحدودی' ][ $value ] ?? '';
		if ( $key !== '' ) { $matrix[20]['buckets'][ $key ][] = $person; $matrix[20]['n']++; }
	}
	for ( $i = 1; $i <= 17; $i++ ) if ( $matrix[ $i ]['n'] ) $matrix[ $i ]['avg'] = round( $matrix[ $i ]['sum'] / $matrix[ $i ]['n'], 2 );
	return $matrix;
}

/** Render one response distribution with the native HR survey table and expansion styles. */
function pz_hr_insconf_render_question( $number, $question, $buckets, $total, $type, $labels ) {
	$answered = 0;
	foreach ( $buckets as $people ) $answered += count( $people );
	$sum = 0;
	if ( $type === 'stars' ) {
		foreach ( $buckets as $value => $people ) $sum += (int) $value * count( $people );
	}
	$avg = $type === 'stars' && $answered ? round( $sum / $answered, 2 ) : 0;
	$state = $type !== 'stars' ? 'none' : ( $avg >= 4 ? 'good' : ( $avg >= 3 ? 'mid' : 'bad' ) );
	?>
	<div class="pzh-sv-q">
		<div class="pzh-sv-q-h">
			<span class="pzh-sv-q-n"><?php echo esc_html( pz_hr_insconf_en_num( $number ) ); ?></span>
			<b><?php echo esc_html( $question ); ?></b>
			<span class="pzh-sv-q-avg <?php echo esc_attr( $state ); ?>">
				<?php echo $type === 'stars' && $answered ? esc_html( pz_hr_insconf_en_num( number_format( $avg, 2 ) ) . ' ★' ) : esc_html( pz_hr_insconf_en_num( $answered ) . ' پاسخ' ); ?>
			</span>
		</div>
		<div class="pzh-sv-tbl"><table>
			<thead><tr><th style="width:210px">پاسخ</th><th style="width:80px">تعداد</th><th style="width:90px">درصد</th><th>نمودار</th><th style="width:120px" class="no-print">جزئیات</th></tr></thead>
			<tbody>
			<?php foreach ( $buckets as $value => $people ) :
				$count = count( $people );
				$pct = $answered ? (int) round( $count * 100 / $answered ) : 0;
				$score = $type === 'stars' ? (int) $value : 0;
				$label = $type === 'stars' ? ( $labels[ $score ] ?? '' ) : $value;
				$rid = 'pziq-' . (int) $number . '-' . substr( md5( (string) $value ), 0, 10 ); ?>
				<tr>
					<td><b><?php echo esc_html( $type === 'stars' ? pz_hr_insconf_en_num( $score ) . ' ★' : $label ); ?></b>
						<?php if ( $type === 'stars' && $label !== '' ) : ?><span class="pz-hr-dim sm"><?php echo esc_html( $label ); ?></span><?php endif; ?></td>
					<td><b><?php echo esc_html( pz_hr_insconf_en_num( $count ) ); ?></b></td>
					<td><?php echo esc_html( pz_hr_insconf_en_num( $pct ) ); ?>٪</td>
					<td><div class="pzh-sv-meter s<?php echo esc_attr( (string) ( $score ?: 3 ) ); ?>"><i style="width:<?php echo esc_attr( (string) $pct ); ?>%"></i></div></td>
					<td class="no-print">
						<?php if ( $count ) : ?><button type="button" class="pz-hr-minibtn sm pzi-insconf-toggle" data-target="<?php echo esc_attr( $rid ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $rid ); ?>">مشاهده (<?php echo esc_html( pz_hr_insconf_en_num( $count ) ); ?>)</button>
						<?php else : ?><span class="pz-hr-dim">—</span><?php endif; ?>
					</td>
				</tr>
				<?php if ( $count ) : ?><tr id="<?php echo esc_attr( $rid ); ?>" class="pzh-sv-detail" hidden><td colspan="5">
					<div class="pzh-sv-detail-h">افرادی که پاسخ <b><?php echo esc_html( $type === 'stars' ? pz_hr_insconf_en_num( $score ) . ' ستاره · ' . $label : $label ); ?></b> داده‌اند — <?php echo esc_html( pz_hr_insconf_en_num( $count ) ); ?> مورد</div>
					<div class="pzh-sv-tbl inner"><table><thead><tr><th style="width:42px">#</th><th>نام و نام خانوادگی</th><th>استان</th><th>سمت</th><th style="width:150px">تاریخ ثبت</th></tr></thead><tbody>
					<?php foreach ( $people as $index => $person ) : ?><tr>
						<td><?php echo esc_html( pz_hr_insconf_en_num( $index + 1 ) ); ?></td>
						<td><b><?php echo esc_html( $person['name'] ?: 'نامشخص' ); ?></b></td>
						<td><?php echo esc_html( $person['province'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $person['position'] ?: '—' ); ?></td>
						<td dir="ltr" class="mono"><?php echo esc_html( $person['date'] ?: '—' ); ?></td>
					</tr><?php endforeach; ?>
					</tbody></table></div>
				</td></tr><?php endif; ?>
			<?php endforeach; ?>
			</tbody>
		</table></div>
	</div>
	<?php
}

function pz_hr_insconf_trash_view() {
	$rows = pz_insconf_trash_rows();
	?>
	<p class="pz-hr-sub">پاسخ‌های این فهرست از ارزیابی‌ها کنار گذاشته شده‌اند و تا زمان بازگردانی در سطل باقی می‌مانند.</p>
	<?php if ( ! pz_insconf_trash_table_exists() ) : ?>
		<p class="pz-hr-empty">سطل بازیافت هنوز آماده نیست؛ نسخهٔ پایگاه‌دادهٔ نظرسنجی باید ارتقا پیدا کند.</p>
	<?php elseif ( ! $rows ) : ?>
		<p class="pz-hr-empty">سطل بازیافت خالی است.</p>
	<?php else : ?>
		<div class="pzh-sv-tbl"><table><thead><tr><th style="width:42px">#</th><th>نام و نام خانوادگی</th><th>استان</th><th>سمت</th><th>زمان انتقال</th><th>انتقال‌دهنده</th><th class="no-print">کار</th></tr></thead><tbody>
		<?php foreach ( $rows as $index => $row ) :
			$original = json_decode( (string) ( $row['row_json'] ?? '' ), true );
			$original = is_array( $original ) ? $original : [];
			$deleted_at = (string) ( $row['deleted_at'] ?? '' );
			$deleted_date = function_exists( 'pz_oly_jalali' ) ? pz_oly_jalali( $deleted_at ) : substr( $deleted_at, 0, 10 );
			?>
			<tr>
				<td><?php echo esc_html( pz_hr_insconf_en_num( $index + 1 ) ); ?></td>
				<td><b><?php echo esc_html( $row['full_name'] ?: ( $row['nid'] ?? 'نامشخص' ) ); ?></b></td>
				<td><?php echo esc_html( $original['province'] ?? '—' ); ?></td>
				<td><?php echo esc_html( $row['position'] ?: '—' ); ?></td>
				<td dir="ltr" class="mono"><?php echo esc_html( pz_hr_insconf_en_num( $deleted_date . ( strlen( $deleted_at ) >= 16 ? ' — ' . substr( $deleted_at, 11, 5 ) : '' ) ) ); ?></td>
				<td><?php echo esc_html( $row['deleted_by'] ?: '—' ); ?></td>
				<td class="no-print"><form method="post" class="pz-hr-inline">
					<?php wp_nonce_field( 'pz_insconf_restore_' . (int) $row['id'], 'pz_insconf_nonce' ); ?>
					<button type="submit" name="pz_insconf_restore" value="<?php echo (int) $row['id']; ?>" class="pz-hr-minibtn sm" onclick="return confirm('این پاسخ بازگردانده شود؟');">بازگرداندن</button>
				</form></td>
			</tr>
		<?php endforeach; ?>
		</tbody></table></div>
	<?php endif;
}

function pz_hr_insconf_view() {
	if ( ! pz_hr_can_see_insconf() ) {
		?><div class="pz-hr-card reveal"><div class="pz-hr-icon"><?php echo pz_icon( 'lock', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div><h2>دسترسی ندارید</h2><p class="pz-hr-sub">این بخش برای نقش فعلی در دسترس نیست.</p></div><?php
		return;
	}
	$all_rows = pz_hr_insconf_load_rows();
	$total = count( $all_rows );
	$questions = pz_insconf_questions();
	$labels = pz_insconf_star_labels();
	// phpcs:ignore WordPress.Security.NonceVerification
	$tab = isset( $_GET['t'] ) ? sanitize_key( wp_unslash( $_GET['t'] ) ) : 'list';
	$tab = in_array( $tab, [ 'stats', 'list', 'responses', 'trash' ], true ) ? $tab : 'stats';
	$tab = $tab === 'responses' ? 'list' : $tab;
	$province = isset( $_GET['province'] ) ? sanitize_text_field( wp_unslash( $_GET['province'] ) ) : '';
	$rows = $province === '' ? $all_rows : array_values( array_filter( $all_rows, static function ( $row ) use ( $province ) {
		return (string) ( $row['province'] ?? '' ) === $province;
	} ) );
	$filtered = $province !== '';
	$matrix = pz_hr_insconf_matrix( $rows );
	$people_count = count( array_unique( array_filter( array_map( static function ( $row ) { return (string) ( $row['nid'] ?? '' ); }, $rows ) ) ) );
	$province_count = count( array_unique( array_filter( array_map( static function ( $row ) { return trim( (string) ( $row['province'] ?? '' ) ); }, $rows ) ) ) );
	$sum = 0; $rated = 0;
	for ( $i = 1; $i <= 17; $i++ ) { $sum += $matrix[ $i ]['sum']; $rated += $matrix[ $i ]['n']; }
	$average = $rated ? round( $sum / $rated, 2 ) : 0;
	$base = pz_hr_insconf_report_url( [ 't' => 'stats' ] );
	$back = function_exists( 'pz_hr_can_see_svc' ) && pz_hr_can_see_svc() && function_exists( 'pz_hr_svc_back_link' )
		? pz_hr_svc_back_link()
		: pz_back_link( pz_hr_page_url(), 'بازگشت به کارتابل' );
	?>
	<?php echo $back; // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<div class="pz-hr-card reveal pzi-hr-report">
		<h2><?php echo pz_icon( $tab === 'trash' ? 'list' : 'trend', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( $tab === 'stats' ? 'آمار تفصیلی همایش بیمه' : ( $tab === 'trash' ? 'سطل بازیافت نظرسنجی همایش بیمه' : 'ارزیابی‌های همایش بیمه' ) ); ?></h2>
		<p class="pz-hr-sub">آمار پاسخ‌های ثبت‌شده در نسخه‌های مختلف، در یک گزارش و بر اساس پرسش‌های متناظر نمایش داده می‌شود.</p>
		<?php pz_hr_insconf_tabs( $tab, $total ); ?>
		<?php pz_hr_insconf_notice(); ?>
		<?php if ( $tab === 'stats' ) : ?>
			<div class="pzh-car-cards">
				<div class="pzh-car-card"><b><?php echo esc_html( pz_hr_insconf_en_num( count( $rows ) ) ); ?></b><span><?php echo $filtered ? 'پاسخ ثبت‌شده در این استان' : 'پاسخ ثبت‌شده'; ?></span></div>
				<div class="pzh-car-card ok"><b><?php echo esc_html( pz_hr_insconf_en_num( $province_count ) ); ?></b><span>استان شرکت‌کننده</span></div>
				<div class="pzh-car-card wait"><b><?php echo esc_html( pz_hr_insconf_en_num( $people_count ) ); ?></b><span>نفر شرکت‌کننده</span></div>
				<div class="pzh-car-card <?php echo $rated ? 'avg' : 'none'; ?>"><b><?php echo esc_html( $rated ? pz_hr_insconf_en_num( number_format( $average, 2 ) ) : '—' ); ?></b><span>میانگین امتیاز (از <?php echo esc_html( pz_hr_insconf_en_num( 5 ) ); ?>)</span></div>
			</div>
			<form class="pzh-sv-sort pzh-car-find no-print" method="get" action="<?php echo esc_url( pz_hr_page_url() ); ?>">
				<input type="hidden" name="view" value="insconf"><input type="hidden" name="t" value="stats">
				<label>استان<select name="province" onchange="this.form.submit()"><option value="">همهٔ استان‌ها</option>
					<?php $provinces = []; foreach ( $all_rows as $row ) { $p = trim( (string) ( $row['province'] ?? '' ) ); if ( $p !== '' ) $provinces[ $p ] = ( $provinces[ $p ] ?? 0 ) + 1; } ksort( $provinces ); foreach ( $provinces as $name => $count ) : ?>
					<option value="<?php echo esc_attr( $name ); ?>" <?php selected( $province, $name ); ?>><?php echo esc_html( $name . ' (' . pz_hr_insconf_en_num( $count ) . ')' ); ?></option>
					<?php endforeach; ?>
				</select></label>
				<?php if ( $filtered ) : ?><a class="pz-hr-minibtn" href="<?php echo esc_url( $base ); ?>">پاک کردن فیلتر</a><?php endif; ?>
				<button type="button" class="pz-hr-minibtn" id="pziInsconfAll" data-state="closed">باز کردن همهٔ جزئیات</button>
				<button type="button" class="pz-hr-minibtn" onclick="window.print()">🖨 چاپ</button>
			</form>
			<?php if ( ! $rows ) : ?><p class="pz-hr-empty">هنوز پاسخی برای نمایش ثبت نشده است.</p>
			<?php else : ?>
				<?php $sections = pz_insconf_question_sections(); $subsections = pz_insconf_question_subsections(); for ( $i = 1; $i <= 17; $i++ ) : if ( isset( $sections[ $i ] ) ) echo '<h3 class="pzi-section-title">' . esc_html( $sections[ $i ] ) . '</h3>'; if ( isset( $subsections[ $i ] ) ) echo '<h4 class="pzi-subsection-title">' . esc_html( $subsections[ $i ] ) . '</h4>'; pz_hr_insconf_render_question( $i, $questions[ $i ]['text'], $matrix[ $i ]['buckets'], $matrix[ $i ]['n'], 'stars', $labels ); endfor; ?>
				<?php pz_hr_insconf_render_question( 18, $questions[20]['text'], $matrix[20]['buckets'], $matrix[20]['n'], 'yesno', [] ); ?>
				<div class="pzh-sv-q pzi-hr-open-counts"><div class="pzh-sv-q-h"><span class="pzh-sv-q-n"><?php echo esc_html( pz_hr_insconf_en_num( 21 ) ); ?></span><b>پاسخ‌های تشریحی</b></div>
					<div class="pzh-sv-tbl"><table><thead><tr><th style="width:70px">شماره</th><th>پرسش تشریحی</th><th style="width:150px">پاسخ متنی</th></tr></thead><tbody>
					<?php foreach ( [ 18 => 19, 19 => 20, 21 => 21 ] as $q => $display_number ) : $answered = 0; foreach ( $rows as $row ) { $is_current = (int) ( $row['survey_version'] ?? 1 ) >= 2; $legacy_key = [ 18 => 16, 19 => 17, 21 => 19 ][ $q ]; $answer_key = $is_current ? 'v2_q' . $q : 'q' . $legacy_key; if ( trim( (string) ( $row[ $answer_key ] ?? '' ) ) !== '' ) $answered++; } ?>
					<tr><td><?php echo esc_html( pz_hr_insconf_en_num( $display_number ) ); ?></td><td><?php echo esc_html( $questions[ $q ]['text'] ); ?></td><td><?php echo esc_html( pz_hr_insconf_en_num( $answered ) ); ?> پاسخ</td></tr>
					<?php endforeach; ?>
					</tbody></table></div><p class="pz-hr-sub">متن کامل پاسخ‌های تشریحی در زبانهٔ «ارزیابی‌ها» قابل مشاهده است.</p>
				</div>
			<?php endif; ?>
		<?php elseif ( $tab === 'trash' ) : ?>
			<?php pz_hr_insconf_trash_view(); ?>
		<?php else : ?>
			<?php
			// phpcs:ignore WordPress.Security.NonceVerification
			$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
			$filtered_rows = array_values( array_filter( $all_rows, static function ( $row ) use ( $q, $province ) {
				if ( $province !== '' && (string) ( $row['province'] ?? '' ) !== $province ) return false;
				if ( $q === '' ) return true;
				foreach ( [ 'full_name', 'nid', 'province', 'position', 'ip', 'q16', 'q17', 'q19', 'v2_q18', 'v2_q19', 'v2_q21' ] as $key ) if ( stripos( (string) ( $row[ $key ] ?? '' ), $q ) !== false ) return true;
				return false;
			} ) );
			$per = absint( $_GET['per'] ?? 20 );
			if ( ! in_array( $per, [ 20, 50, 100 ], true ) ) $per = 20;
			$pages = max( 1, (int) ceil( count( $filtered_rows ) / $per ) );
			$pg = max( 1, min( absint( $_GET['pg'] ?? 1 ), $pages ) );
			$shown = array_slice( $filtered_rows, ( $pg - 1 ) * $per, $per );
			$list_people_count = count( array_unique( array_filter( array_map( static function ( $row ) { return (string) ( $row['nid'] ?? '' ); }, $filtered_rows ) ) ) );
			$list_provinces = [];
			foreach ( $filtered_rows as $row ) { $p = trim( (string) ( $row['province'] ?? '' ) ); if ( $p !== '' ) $list_provinces[ $p ] = true; }
			$list_province_count = count( $list_provinces );
			$list_rating_sum = 0; $list_rating_count = 0;
			foreach ( $filtered_rows as $row ) {
				$is_current = (int) ( $row['survey_version'] ?? 1 ) >= 2;
				for ( $score_i = 1; $score_i <= ( $is_current ? 17 : 15 ); $score_i++ ) {
					$score_value = (int) ( $row[ ( $is_current ? 'v2_q' : 'q' ) . $score_i ] ?? 0 );
					if ( $score_value >= 1 && $score_value <= 5 ) { $list_rating_sum += $score_value; $list_rating_count++; }
				}
			}
			$list_average = $list_rating_count ? round( $list_rating_sum / $list_rating_count, 2 ) : null;
			$province_options = [];
			foreach ( $all_rows as $row ) { $p = trim( (string) ( $row['province'] ?? '' ) ); if ( $p !== '' ) $province_options[ $p ] = ( $province_options[ $p ] ?? 0 ) + 1; }
			ksort( $province_options );
			?>
			<div class="pzh-car-cards">
				<div class="pzh-car-card"><b><?php echo esc_html( pz_hr_insconf_en_num( count( $filtered_rows ) ) ); ?></b><span><?php echo ( $q !== '' || $province !== '' ) ? 'ارزیابی این انتخاب' : 'کل ارزیابی‌ها'; ?></span></div>
				<div class="pzh-car-card ok"><b><?php echo esc_html( pz_hr_insconf_en_num( $list_people_count ) ); ?></b><span>شرکت‌کننده</span></div>
				<div class="pzh-car-card wait"><b><?php echo esc_html( pz_hr_insconf_en_num( $list_province_count ) ); ?></b><span>استان شرکت‌کننده</span></div>
				<div class="pzh-car-card <?php echo $list_rating_count ? 'avg' : 'none'; ?>"><b><?php echo esc_html( null !== $list_average ? pz_hr_insconf_en_num( number_format( $list_average, 2 ) ) : '—' ); ?></b><span>میانگین کل (از 5)</span></div>
				<div class="pzh-car-card <?php echo $province !== '' && null !== $list_average ? 'avg' : 'none'; ?>"><b><?php echo esc_html( $province !== '' && null !== $list_average ? pz_hr_insconf_en_num( number_format( $list_average, 2 ) ) : '—' ); ?></b><span>میانگین استان</span></div>
			</div>
			<form class="pzh-sv-sort pzh-car-find no-print" method="get" action="<?php echo esc_url( pz_hr_page_url() ); ?>">
				<input type="hidden" name="view" value="insconf"><input type="hidden" name="t" value="list">
				<label>جستجو<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>" placeholder="نام، کد ملی، استان، سمت، IP یا متن پاسخ"></label>
				<label>استان<select name="province" onchange="this.form.submit()"><option value="">همهٔ استان‌ها</option><?php foreach ( $province_options as $name => $count ) : ?><option value="<?php echo esc_attr( $name ); ?>" <?php selected( $province, $name ); ?>><?php echo esc_html( $name . ' (' . pz_hr_insconf_en_num( $count ) . ')' ); ?></option><?php endforeach; ?></select></label>
				<label>تعداد در صفحه<select name="per" onchange="this.form.submit()"><?php foreach ( [ 20, 50, 100 ] as $choice ) : ?><option value="<?php echo (int) $choice; ?>" <?php selected( $per, $choice ); ?>><?php echo esc_html( pz_hr_insconf_en_num( $choice ) ); ?></option><?php endforeach; ?></select></label>
				<button class="pz-hr-minibtn" type="submit">جستجو</button>
				<button type="button" class="pz-hr-minibtn" onclick="window.print()">🖨 چاپ</button>
			</form>
			<?php if ( ! $shown ) : ?><p class="pz-hr-empty">پاسخی برای نمایش پیدا نشد.</p>
			<?php else : ?>
				<div class="pzh-sv-tbl"><table><thead><tr><th style="width:42px">#</th><th>نام و نام خانوادگی</th><th>کد ملی</th><th>استان</th><th>سمت</th><th>تاریخ ثبت</th><th>میانگین</th><th>IP</th><th class="no-print">کارها</th></tr></thead><tbody>
				<?php foreach ( $shown as $index => $row ) : $rid = 'pzir-' . (int) $row['id']; $row_current = (int) ( $row['survey_version'] ?? 1 ) >= 2; $row_sum = 0; $row_count = 0; for ( $score_i = 1; $score_i <= ( $row_current ? 17 : 15 ); $score_i++ ) { $score_value = (int) ( $row[ ( $row_current ? 'v2_q' : 'q' ) . $score_i ] ?? 0 ); if ( $score_value >= 1 && $score_value <= 5 ) { $row_sum += $score_value; $row_count++; } } $row_avg = $row_count ? round( $row_sum / $row_count, 2 ) : null; ?>
				<tr><td><?php echo esc_html( pz_hr_insconf_en_num( ( $pg - 1 ) * $per + $index + 1 ) ); ?></td><td><b><?php echo esc_html( $row['full_name'] ?: 'نامشخص' ); ?></b></td><td dir="ltr" class="mono"><?php echo esc_html( $row['nid'] ?? '—' ); ?></td><td><?php echo esc_html( $row['province'] ?: '—' ); ?></td><td><?php echo esc_html( $row['position'] ?: '—' ); ?></td><td dir="ltr" class="mono"><?php echo esc_html( $row['created_at'] ?? '—' ); ?></td><td><?php if ( null === $row_avg ) : ?>—<?php else : ?><?php echo pz_hr_insconf_stars_html( $row_avg ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php endif; ?></td><td dir="ltr" class="mono"><?php echo esc_html( ! empty( $row['ip'] ) ? $row['ip'] : '—' ); ?></td><td class="no-print"><div class="pzi-insconf-actions"><button type="button" class="pz-hr-minibtn sm pzi-insconf-action-btn pzi-insconf-toggle" data-target="<?php echo esc_attr( $rid ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $rid ); ?>">جزئیات</button><form method="post" onsubmit="return confirm('این پاسخ به سطل بازیافت منتقل شود؟');"><?php wp_nonce_field( 'pz_insconf_delete_' . (int) $row['id'], 'pz_insconf_nonce' ); ?><button type="submit" name="pz_insconf_delete" value="<?php echo (int) $row['id']; ?>" class="pz-hr-minibtn sm danger pzi-insconf-action-btn pzi-insconf-delete">حذف</button></form></div></td></tr>
				<tr id="<?php echo esc_attr( $rid ); ?>" class="pzh-sv-detail" hidden><td colspan="9"><div class="pzh-sv-detail-h">پاسخ‌های ثبت‌شده</div><div class="pzh-sv-tbl inner"><table><thead><tr><th>پرسش</th><th>پاسخ</th></tr></thead><tbody>
					<?php $is_v2 = (int) ( $row['survey_version'] ?? 1 ) >= 2; $detail_qs = $is_v2 ? $questions : pz_insconf_legacy_questions(); $rating_count = $is_v2 ? 17 : 15; for ( $i = 1; $i <= $rating_count; $i++ ) : $value = (int) ( $row[ ( $is_v2 ? 'v2_q' : 'q' ) . $i ] ?? 0 ); ?><tr><td><?php echo esc_html( pz_hr_insconf_en_num( $i ) . '. ' . $detail_qs[ $i ]['text'] ); ?></td><td><?php echo esc_html( $value ? ( $labels[ $value ] ?? '' ) . ' (' . pz_hr_insconf_en_num( $value ) . ' از ' . pz_hr_insconf_en_num( 5 ) . ')' : '—' ); ?></td></tr><?php endfor; ?>
					<?php if ( $is_v2 ) : ?>
						<tr><td><?php echo esc_html( pz_hr_insconf_en_num( 18 ) . '. ' . $questions[20]['text'] ); ?></td><td><?php echo esc_html( [ 1 => 'بلی', 2 => 'خیر', 3 => 'تاحدودی' ][ (int) ( $row['v2_q20'] ?? 0 ) ] ?? '—' ); ?></td></tr>
						<?php foreach ( [ 18 => 19, 19 => 20, 21 => 21 ] as $i => $display_number ) : ?><tr><td><?php echo esc_html( pz_hr_insconf_en_num( $display_number ) . '. ' . $questions[ $i ]['text'] ); ?></td><td><?php echo nl2br( esc_html( $row[ 'v2_q' . $i ] ?? '' ) ); ?></td></tr><?php endforeach; ?>
					<?php else : ?>
						<tr><td><?php echo esc_html( pz_hr_insconf_en_num( 16 ) . '. ' . $detail_qs[18]['text'] ); ?></td><td><?php echo esc_html( (int) ( $row['q18'] ?? 0 ) === 1 ? 'بله' : ( (int) ( $row['q18'] ?? 0 ) === 2 ? 'خیر' : '—' ) ); ?></td></tr>
						<?php foreach ( [ 16 => 17, 17 => 18, 19 => 19 ] as $key => $display ) : ?><tr><td><?php echo esc_html( pz_hr_insconf_en_num( $display ) . '. ' . $detail_qs[ $key ]['text'] ); ?></td><td><?php echo nl2br( esc_html( $row[ 'q' . $key ] ?? '' ) ); ?></td></tr><?php endforeach; ?>
					<?php endif; ?>
				</tbody></table></div></td></tr>
				<?php endforeach; ?></tbody></table></div>
				<?php if ( $pages > 1 ) : ?><nav class="pzh-sv-pager" aria-label="صفحه‌بندی پاسخ‌ها"><?php for ( $i = 1; $i <= $pages; $i++ ) : ?><a class="pzh-sv-pg<?php echo $i === $pg ? ' on' : ''; ?>" href="<?php echo esc_url( pz_hr_insconf_report_url( [ 't' => 'list', 'q' => $q, 'province' => $province, 'per' => $per, 'pg' => $i ] ) ); ?>"><?php echo esc_html( pz_hr_insconf_en_num( $i ) ); ?></a><?php endfor; ?></nav><?php endif; ?>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<script>
	(function(){
		var buttons=document.querySelectorAll('.pzi-insconf-toggle');
		function setOpen(button,open){var row=document.getElementById(button.getAttribute('data-target'));if(!row)return;row.hidden=!open;button.setAttribute('aria-expanded',open?'true':'false');button.classList.toggle('on',open);}
		buttons.forEach(function(button){button.addEventListener('click',function(){setOpen(button,button.getAttribute('aria-expanded')!=='true');});});
		var all=document.getElementById('pziInsconfAll');if(all){all.addEventListener('click',function(){var open=all.dataset.state!=='open';buttons.forEach(function(button){setOpen(button,open);});all.dataset.state=open?'open':'closed';all.textContent=open?'بستن همهٔ جزئیات':'باز کردن همهٔ جزئیات';});}
		window.addEventListener('beforeprint',function(){buttons.forEach(function(button){var row=document.getElementById(button.getAttribute('data-target'));if(row)row.hidden=false;});});
	})();
	</script>
	<?php
}
