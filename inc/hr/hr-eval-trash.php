<?php
/**
 * ♻️ سطل بازیافت ارزیابی‌ها — نسخه ۶.۳.۰
 *
 * قانون ۱۲ کارفرما: «هر جا داده پاک می‌شود، حذف نرم + سطل بازیافت».
 *
 * تا این نسخه، حذف یک ارزیابی **برگشت‌ناپذیر** بود:
 *   pz_hr_delete_eval() ردیف evals و نمره‌های scores را برای همیشه پاک می‌کرد.
 * حالا پیش از پاک کردن، یک عکس کامل (ردیف + همهٔ نمره‌هایش) در
 * جدول سطل ذخیره می‌شود و تا PZ_HR_EVAL_TRASH_DAYS روز قابل برگرداندن است.
 *
 * 🔴 درس ۱۰۳ — ساخت جدول روی init انجام می‌شود (نه admin_init) تا در
 *    مسیر کارتابل که بیرون از پیشخوان است هم موجود باشد.
 *
 * @package RefahYar
 * @since   6.3.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'PZ_HR_EVAL_TRASH_DAYS', 30 );


/* ═══════════════════════════════════════════════════
 *  ۱) جدول
 * ═══════════════════════════════════════════════════ */

function pz_hr_eval_trash_table() {
	global $wpdb;
	return $wpdb->prefix . 'pz_hr_evals_trash';
}

function pz_hr_eval_trash_ready() {

	global $wpdb;
	static $done = null;
	if ( $done !== null ) return $done;

	$t = pz_hr_eval_trash_table();

	if ( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) === $t ) {
		$done = true;
		return true;
	}

	/* 🔴 درس ۱۲۳ — require شرطی */
	if ( ! function_exists( 'dbDelta' ) ) {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	}

	$cs = $wpdb->get_charset_collate();

	dbDelta( "CREATE TABLE {$t} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		eval_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		staff_nid VARCHAR(20) NOT NULL DEFAULT '',
		staff_name VARCHAR(160) NOT NULL DEFAULT '',
		rater_name VARCHAR(160) NOT NULL DEFAULT '',
		kind VARCHAR(20) NOT NULL DEFAULT '',
		percent DECIMAL(6,2) NOT NULL DEFAULT 0,
		payload LONGTEXT NULL,
		deleted_by VARCHAR(160) NOT NULL DEFAULT '',
		deleted_at DATETIME NULL,
		restored_at DATETIME NULL,
		PRIMARY KEY (id),
		KEY staff_nid (staff_nid),
		KEY deleted_at (deleted_at)
	) {$cs};" );

	$done = (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) === $t;
	return $done;
}

add_action( 'init', function () {
	if ( function_exists( 'pz_hr_table' ) ) pz_hr_eval_trash_ready();
}, 21 );


/* ═══════════════════════════════════════════════════
 *  ۲) انداختن در سطل (پیش از حذف واقعی)
 * ═══════════════════════════════════════════════════ */

/**
 * عکس کامل یک ارزیابی را در سطل نگه می‌دارد.
 *
 * @param  array $row ردیف جدول evals
 * @return bool
 */
function pz_hr_eval_to_trash( $row ) {

	global $wpdb;

	if ( empty( $row['id'] ) || ! pz_hr_eval_trash_ready() ) return false;

	$scores = (array) $wpdb->get_results( $wpdb->prepare(
		'SELECT * FROM ' . pz_hr_table( 'scores' ) . ' WHERE eval_id = %d',
		(int) $row['id']
	), ARRAY_A );

	$me  = function_exists( 'pz_hr_current' ) ? pz_hr_current() : null;
	$by  = $me ? trim( ( $me['full_name'] ?? '' ) . ' ' . ( $me['nid'] ?? '' ) ) : '';

	/* 🔴 درس ۱۰۸ — نام تابع را حدس نزن: تابع واقعی pz_hr_staff() است
	   و pz_hr_name() نام کامل را می‌سازد (در آزمون زنده «—» می‌دیدیم). */
	$staff_name = '';
	if ( function_exists( 'pz_hr_staff' ) ) {
		$st = pz_hr_staff( $row['staff_nid'] ?? '' );
		if ( $st ) {
			$staff_name = function_exists( 'pz_hr_name' )
				? (string) pz_hr_name( $st )
				: trim( ( $st['first_name'] ?? '' ) . ' ' . ( $st['last_name'] ?? '' ) );
		}
	}

	return (bool) $wpdb->insert( pz_hr_eval_trash_table(), [
		'eval_id'    => (int) $row['id'],
		'staff_nid'  => (string) ( $row['staff_nid'] ?? '' ),
		'staff_name' => $staff_name,
		'rater_name' => (string) ( $row['rater_name'] ?? '' ),
		'kind'       => (string) ( $row['kind'] ?? '' ),
		'percent'    => (float) ( $row['percent'] ?? 0 ),
		'payload'    => wp_json_encode( [ 'eval' => $row, 'scores' => $scores ] ),
		'deleted_by' => $by,
		'deleted_at' => current_time( 'mysql' ),
	] );
}


/* ═══════════════════════════════════════════════════
 *  ۳) خواندن · برگرداندن · پاک‌سازی خودکار
 * ═══════════════════════════════════════════════════ */

function pz_hr_eval_trash_rows( $limit = 200 ) {

	global $wpdb;
	if ( ! pz_hr_eval_trash_ready() ) return [];

	pz_hr_eval_trash_purge();

	return (array) $wpdb->get_results( $wpdb->prepare(
		'SELECT * FROM ' . pz_hr_eval_trash_table() . ' ORDER BY id DESC LIMIT %d',
		(int) $limit
	), ARRAY_A );
}

function pz_hr_eval_trash_count() {
	global $wpdb;
	if ( ! pz_hr_eval_trash_ready() ) return 0;
	return (int) $wpdb->get_var(
		'SELECT COUNT(*) FROM ' . pz_hr_eval_trash_table() . ' WHERE restored_at IS NULL' );
}

/** چند روز تا نابود شدن مانده است؟ */
function pz_hr_eval_trash_days_left( $deleted_at ) {
	$t = strtotime( (string) $deleted_at );
	if ( ! $t ) return 0;
	$gone = $t + PZ_HR_EVAL_TRASH_DAYS * DAY_IN_SECONDS;
	return max( 0, (int) ceil( ( $gone - current_time( 'timestamp' ) ) / DAY_IN_SECONDS ) );
}

/** نابود کردن ردیف‌های کهنه‌تر از ۳۰ روز */
function pz_hr_eval_trash_purge() {
	global $wpdb;
	if ( ! pz_hr_eval_trash_ready() ) return 0;
	return (int) $wpdb->query( $wpdb->prepare(
		'DELETE FROM ' . pz_hr_eval_trash_table() . ' WHERE deleted_at < %s',
		gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - PZ_HR_EVAL_TRASH_DAYS * DAY_IN_SECONDS )
	) );
}

/**
 * برگرداندن یک ارزیابی از سطل (ردیف + همهٔ نمره‌هایش)
 *
 * @return array [ ok(bool), msg(string) ]
 */
function pz_hr_eval_restore( $trash_id ) {

	global $wpdb;

	$trash_id = (int) $trash_id;
	if ( ! $trash_id || ! pz_hr_eval_trash_ready() ) {
		return [ 'ok' => false, 'msg' => 'سطل در دسترس نیست.' ];
	}

	$t   = pz_hr_eval_trash_table();
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $trash_id ), ARRAY_A );

	if ( ! $row ) return [ 'ok' => false, 'msg' => 'این ردیف در سطل پیدا نشد.' ];
	if ( ! empty( $row['restored_at'] ) ) {
		return [ 'ok' => false, 'msg' => 'این ارزیابی قبلاً برگردانده شده است.' ];
	}

	/* 🔒 همان اجازه‌ای که برای حذف لازم بود */
	if ( function_exists( 'pz_hr_can_delete_eval' )
	     && ! pz_hr_can_delete_eval( $row['staff_nid'] ) ) {
		return [ 'ok' => false, 'msg' => 'شما اجازهٔ برگرداندن این ارزیابی را ندارید.' ];
	}

	$data = json_decode( (string) $row['payload'], true );
	if ( ! is_array( $data ) || empty( $data['eval'] ) ) {
		return [ 'ok' => false, 'msg' => 'اطلاعات این ردیف سالم نیست.' ];
	}

	$ev   = pz_hr_table( 'evals' );
	$eval = (array) $data['eval'];
	$old  = (int) ( $eval['id'] ?? 0 );
	unset( $eval['id'] );

	/* اگر همان ارزیابی دوباره ثبت شده باشد، دست به آن نمی‌زنیم */
	$dup = $wpdb->get_var( $wpdb->prepare(
		"SELECT id FROM {$ev} WHERE period_id = %d AND staff_nid = %s AND kind = %s AND rater_nid = %s",
		(int) ( $eval['period_id'] ?? 0 ), (string) ( $eval['staff_nid'] ?? '' ),
		(string) ( $eval['kind'] ?? '' ), (string) ( $eval['rater_nid'] ?? '' )
	) );

	if ( $dup ) {
		return [ 'ok' => false,
		         'msg' => 'همین ارزیابی دوباره ثبت شده است؛ برای جلوگیری از دوتایی‌شدن برگردانده نشد.' ];
	}

	if ( ! $wpdb->insert( $ev, $eval ) ) {
		return [ 'ok' => false, 'msg' => 'برگرداندن ردیف ارزیابی انجام نشد.' ];
	}

	$new_id = (int) $wpdb->insert_id;
	$n      = 0;

	foreach ( (array) ( $data['scores'] ?? [] ) as $sc ) {
		unset( $sc['id'] );
		$sc['eval_id'] = $new_id;
		if ( $wpdb->insert( pz_hr_table( 'scores' ), $sc ) ) $n++;
	}

	$wpdb->update( $t, [ 'restored_at' => current_time( 'mysql' ) ], [ 'id' => $trash_id ] );

	if ( function_exists( 'pz_hr_log' ) ) {
		pz_hr_log( 'restore_eval', 'evals', $new_id, sprintf(
			'ارزیابی %s از سطل برگردانده شد (%d نمره · شناسهٔ قبلی %d)',
			$row['staff_nid'], $n, $old ) );
	}

	return [ 'ok' => true, 'msg' => sprintf(
		'ارزیابی برگردانده شد — %s نمره بازگشت.',
		function_exists( 'pz_sv_fa_num' ) ? pz_sv_fa_num( $n ) : $n ) ];
}


/* ═══════════════════════════════════════════════════
 *  ۴) نمای سطل در کارتابل — /hr/?view=reports&t=all&ev=trash
 * ═══════════════════════════════════════════════════ */

/** نشانی سطل */
function pz_hr_eval_trash_url() {
	return add_query_arg(
		[ 'view' => 'reports', 't' => 'all', 'ev' => 'trash' ],
		pz_hr_page_url()
	);
}

/** نشانی بازگشت به فهرست کارکنان */
function pz_hr_eval_list_url() {
	return add_query_arg( [ 'view' => 'reports', 't' => 'all' ], pz_hr_page_url() );
}

function pz_hr_eval_trash_view() {

	/* 🔒 همان اجازهٔ فهرست کارکنان */
	if ( function_exists( 'pz_hr_sl_can' ) && ! pz_hr_sl_can() ) return;

	$msg = '';
	$bad = false;

	/* ── برگرداندن ── */
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( ! empty( $_GET['pz_ev_res'] ) ) {
		$id = absint( $_GET['pz_ev_res'] );
		if ( wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'pz_ev_res_' . $id ) ) {
			$r   = pz_hr_eval_restore( $id );
			$msg = $r['msg'];
			$bad = ! $r['ok'];
		} else {
			$msg = 'نشست شما منقضی شده. صفحه را تازه کنید.';
			$bad = true;
		}
	}

	$rows = pz_hr_eval_trash_rows();
	$fa   = function ( $v ) { return function_exists( 'pz_sv_fa_num' ) ? pz_sv_fa_num( $v ) : $v; };
	?>
	<?php echo pz_back_link( pz_hr_eval_list_url(), 'بازگشت به فهرست کارکنان' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'clock', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			سطل بازیافت ارزیابی‌ها</h2>
		<p class="pz-hr-sub">ارزیابی‌های حذف‌شده تا
			<b><?php echo esc_html( $fa( PZ_HR_EVAL_TRASH_DAYS ) ); ?> روز</b>
			اینجا می‌مانند و با همهٔ نمره‌هایشان قابل برگرداندن‌اند.</p>

		<?php if ( $msg ) : ?>
			<div class="pz-hr-flash <?php echo $bad ? 'bad' : 'ok'; ?>"><?php echo esc_html( $msg ); ?></div>
		<?php endif; ?>

		<div class="pzh-car-tabs">
			<a class="pzh-car-tab" href="<?php echo esc_url( pz_hr_eval_list_url() ); ?>">فهرست کارکنان</a>
			<a class="pzh-car-tab on" href="<?php echo esc_url( pz_hr_eval_trash_url() ); ?>">♻️ سطل بازیافت
				<span>(<?php echo esc_html( $fa( count( $rows ) ) ); ?>)</span></a>
		</div>

		<?php if ( ! $rows ) : ?>
			<div class="pz-hr-rv-empty">سطل خالی است — ارزیابی‌ای حذف نشده.</div>
		<?php else : ?>
			<div class="pzh-car-wrap">
			<table class="pzh-car-table pzh-fac-tbl pzh-evt-tbl" data-rsz="eval-trash" data-pzh-local-sort>
				<thead><tr>
					<th>#</th>
					<th>کارمند</th>
					<th>کد ملی</th>
					<th>ارزیابی‌کننده</th>
					<th>نوع</th>
					<th>درصد</th>
					<th>حذف توسط</th>
					<th>زمان حذف</th>
					<th>مهلت</th>
					<th>کارها</th>
				</tr></thead>
				<tbody>
				<?php $i = 0; foreach ( $rows as $r ) : $i++;
					$left = pz_hr_eval_trash_days_left( $r['deleted_at'] );
					$done = ! empty( $r['restored_at'] ); ?>
					<tr>
						<td><?php echo esc_html( $fa( $i ) ); ?></td>
						<td><b><?php echo esc_html( $r['staff_name'] ?: '—' ); ?></b></td>
						<td dir="ltr"><?php echo esc_html( $r['staff_nid'] ); ?></td>
						<td><?php echo esc_html( $r['rater_name'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $r['kind'] === 'self' ? 'خودارزیابی' : 'سرپرست' ); ?></td>
						<td><?php echo esc_html( $fa( round( (float) $r['percent'] ) ) ); ?>٪</td>
						<td><?php echo esc_html( $r['deleted_by'] ?: '—' ); ?></td>
						<td style="white-space:nowrap"><?php
							echo esc_html( $fa( wp_date( 'Y/m/d — H:i', strtotime( (string) $r['deleted_at'] ) ) ) ); ?></td>
						<td><?php
							if ( $done )      echo '<span class="pz-hr-rv-st appr">برگردانده شد</span>';
							elseif ( $left )  echo esc_html( $fa( $left ) ) . ' روز';
							else              echo '<span class="pz-hr-rv-st ret">منقضی</span>';
							?></td>
						<td class="pzh-car-acts">
							<?php if ( ! $done ) : ?>
								<a class="pz-hr-minibtn sm" href="<?php echo esc_url( wp_nonce_url(
									add_query_arg( 'pz_ev_res', (int) $r['id'], pz_hr_eval_trash_url() ),
									'pz_ev_res_' . (int) $r['id'] ) ); ?>"
									onclick="return confirm('این ارزیابی با همهٔ نمره‌هایش برگردانده شود؟')">برگرداندن</a>
							<?php else : ?>
								<span class="pz-hr-dim sm">—</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
