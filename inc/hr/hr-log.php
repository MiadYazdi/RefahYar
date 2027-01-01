<?php
/**
 * سامانه ارزیابی عملکرد — گزارش فعالیت (کی چه کاری کرده)
 *
 * خواستهٔ کارفرما (نسخه ۲.۹.۰):
 *   «تنظیمات کی چیکار کرده چقدر داده»
 *
 * جدول wp_pz_hr_log از نسخه ۲.۰.۰ وجود دارد و پر می‌شود،
 * ولی تا حالا هیچ صفحه‌ای برای دیدنش نبود. این فایل آن را نشان می‌دهد.
 *
 * ⚠️ هیچ جدول جدیدی ساخته نمی‌شود — فقط خواندن.
 *
 * دو بخش:
 *   ۱ 📜 گزارش فعالیت  — چه کسی · چه کاری · کی · از کدام IP
 *   ۲ 📈 پیشرفت ارزیابی — چه کسی چند نفر را نمره داده و چقدر
 *
 * @package RefahYar
 * @since   2.9.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  منو
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_menu', function () {

	add_submenu_page( 'pz-hr', 'گزارش فعالیت', 'گزارش فعالیت',
		'manage_options', 'pz-hr-log', 'pz_hr_page_log' );

}, 13 );


/* ═══════════════════════════════════════════════════
 *  ترجمهٔ نام رویدادها به فارسی
 * ═══════════════════════════════════════════════════ */

/**
 * برچسب فارسی هر رویداد + رنگ
 *
 * @return array action => [ label, color, group ]
 */
function pz_hr_log_actions() {
	return [
		/* ورود و رمز */
		'login'          => [ '🔓 ورود به سامانه',        '#2271b1', 'auth' ],
		'logout'         => [ '🔒 خروج',                  '#8a9aa4', 'auth' ],
		'change_pass'    => [ '🔑 تغییر رمز خودش',        '#2271b1', 'auth' ],
		'reset_pass_nid' => [ '🔑 بازنشانی رمز یک نفر',   '#c9852b', 'auth' ],
		/* 🔑 ۶.۱۳.۰ — بازنشانی گروهی (خواستهٔ کارفرما) */
		'reset_pass_all' => [ '🔑 بازنشانی رمز همهٔ کارکنان', '#d14343', 'auth' ],
		'bulk_pass_nid'  => [ '🔑 ساخت رمز گروهی',        '#c9852b', 'auth' ],
		'reset_all_nid'  => [ '⚠️ بازنشانی رمز همه',      '#d63638', 'auth' ],

		/* ارزیابی */
		'submit_eval'    => [ '📝 ثبت ارزیابی',           '#2e9f8b', 'eval' ],
		'save_draft'     => [ '📄 ذخیرهٔ پیش‌نویس',        '#8a9aa4', 'eval' ],
		'approve'        => [ '✅ تأیید ارزیابی',          '#2e9f8b', 'eval' ],
		'approve_all'    => [ '✅ تأیید گروهی',            '#2e9f8b', 'eval' ],
		'return'         => [ '↩️ برگشت ارزیابی',          '#c9852b', 'eval' ],
		/* 🗑 ۳.۹۲.۰ */
		'delete_eval'    => [ '🗑 حذف ارزیابی',            '#b32d2e', 'eval' ],

		/* کارکنان */
		'add_staff'      => [ '➕ افزودن کارمند',          '#2271b1', 'staff' ],
		'edit_staff'     => [ '✏️ ویرایش کارمند',          '#2271b1', 'staff' ],
		'deactivate'     => [ '⏸ غیرفعال کردن',           '#c9852b', 'staff' ],
		'activate'       => [ '▶️ فعال کردن',              '#2e9f8b', 'staff' ],
		'delete_forever' => [ '🗑 حذف کامل کارمند',        '#d63638', 'staff' ],
		'reassign'       => [ '🔀 جابه‌جایی زیردستان',     '#c9852b', 'staff' ],
		'import'         => [ '📥 درون‌ریزی کارکنان',      '#2271b1', 'staff' ],
		'migrate_ceo'    => [ '👑 انتقال به نقش مدیرعامل', '#7c3aed', 'staff' ],

		/* فرم و شاخص */
		'create_form'    => [ '📋 ساخت فرم',              '#2271b1', 'form' ],
		'delete_form'    => [ '🗑 حذف فرم',               '#d63638', 'form' ],
		'import_jobs'    => [ '📥 درون‌ریزی شاخص‌ها',      '#2271b1', 'form' ],
		'import_kpi'     => [ '📥 درون‌ریزی شاخص',        '#2271b1', 'form' ],
		'clear_forms'    => [ '⚠️ پاک کردن همهٔ فرم‌ها',   '#d63638', 'form' ],

		/* دوره */
		'create_period'  => [ '🗓 ساخت دوره',             '#2271b1', 'period' ],
		'open_period'    => [ '🔓 باز کردن دوره',         '#2e9f8b', 'period' ],
		'close_period'   => [ '🔒 بستن دوره',             '#c9852b', 'period' ],
		'delete_period'  => [ '🗑 حذف دوره',              '#d63638', 'period' ],
		'wipe_evals'     => [ '🧹 پاک کردن ارزیابی‌های دوره', '#d63638', 'period' ],

		/* سیستم */
		'save_settings'            => [ '⚙️ ذخیرهٔ تنظیمات',            '#2271b1', 'sys' ],
		'save_settings_customizer' => [ '🎨 تنظیمات از سفارشی‌ساز',     '#2271b1', 'sys' ],
		'reset_settings'           => [ '↺ بازگردانی تنظیمات',         '#c9852b', 'sys' ],
		'create_page'              => [ '📄 ساخت برگه',                '#2271b1', 'sys' ],
		'migrate'                  => [ '🔧 به‌روزرسانی دیتابیس',       '#8a9aa4', 'sys' ],

		/* امنیت — نسخه ۳.۶.۰ */
		'blocked_login'     => [ '🚫 تلاش به wp-login.php مسدود شد', '#c9852b', 'auth' ],
		'block_author_scan' => [ '🚫 شمارش کاربر مسدود شد',          '#c9852b', 'auth' ],
		'wp_login_locked'   => [ '🔒 قفل پیشخوان (تلاش زیاد)',       '#d63638', 'auth' ],
		'unhide_login'      => [ '🔓 خاموش کردن پنهان‌سازی ورود',     '#d63638', 'sys' ],
	];
}


/**
 * برچسب و رنگ یک رویداد
 *
 * @param string $action
 * @return array [ label, color ]
 */
function pz_hr_log_label( $action ) {
	$map = pz_hr_log_actions();
	if ( isset( $map[ $action ] ) ) {
		return [ $map[ $action ][0], $map[ $action ][1] ];
	}
	return [ $action, '#8a9aa4' ];
}


/**
 * گروه‌های رویداد — برای فیلتر
 */
function pz_hr_log_groups() {
	return [
		''       => '— همهٔ رویدادها —',
		'eval'   => '📝 ارزیابی و تأیید',
		'staff'  => '👥 کارکنان',
		'form'   => '📋 فرم و شاخص',
		'period' => '🗓 دوره‌ها',
		'auth'   => '🔑 ورود و رمز',
		'sys'    => '⚙️ سیستم و تنظیمات',
	];
}


/* ═══════════════════════════════════════════════════
 *  خواندن گزارش
 * ═══════════════════════════════════════════════════ */

/**
 * فهرست رویدادها با فیلتر و صفحه‌بندی
 *
 * @param array $a فیلترها
 * @return array [ rows, total ]
 */
function pz_hr_log_list( $a = [] ) {
	global $wpdb;

	$a = wp_parse_args( $a, [
		'actor'  => '',
		'group'  => '',
		'action' => '',
		'from'   => '',
		'to'     => '',
		'page'   => 1,
		'per'    => 50,
	] );

	if ( ! pz_hr_table_exists( 'log' ) ) {
		return [ 'rows' => [], 'total' => 0 ];
	}

	$t     = pz_hr_table( 'log' );
	$where = [ '1=1' ];
	$args  = [];

	if ( $a['actor'] !== '' ) {
		$where[] = 'actor_nid = %s';
		$args[]  = pz_hr_digits( $a['actor'] );
	}

	if ( $a['action'] !== '' ) {
		$where[] = 'action = %s';
		$args[]  = $a['action'];
	}

	/* فیلتر گروهی — فهرست action های آن گروه */
	if ( $a['group'] !== '' && $a['action'] === '' ) {
		$acts = [];
		foreach ( pz_hr_log_actions() as $k => $v ) {
			if ( $v[2] === $a['group'] ) $acts[] = $k;
		}
		if ( $acts ) {
			$ph      = implode( ',', array_fill( 0, count( $acts ), '%s' ) );
			$where[] = "action IN ({$ph})";
			$args    = array_merge( $args, $acts );
		} else {
			$where[] = '1=0';   /* گروه خالی → هیچ نتیجه‌ای */
		}
	}

	if ( $a['from'] !== '' ) {
		$where[] = 'created_at >= %s';
		$args[]  = $a['from'] . ' 00:00:00';
	}

	if ( $a['to'] !== '' ) {
		$where[] = 'created_at <= %s';
		$args[]  = $a['to'] . ' 23:59:59';
	}

	$w = implode( ' AND ', $where );

	/* شمارش کل */
	$csql  = "SELECT COUNT(*) FROM {$t} WHERE {$w}";
	$total = (int) ( $args
		? $wpdb->get_var( $wpdb->prepare( $csql, $args ) )
		: $wpdb->get_var( $csql ) );

	/* صفحه‌بندی */
	$per    = max( 10, min( 500, (int) $a['per'] ) );
	$page   = max( 1, (int) $a['page'] );
	$offset = ( $page - 1 ) * $per;

	$sql  = "SELECT * FROM {$t} WHERE {$w} ORDER BY id DESC LIMIT %d OFFSET %d";
	$args2 = array_merge( $args, [ $per, $offset ] );
	$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args2 ), ARRAY_A );

	return [ 'rows' => (array) $rows, 'total' => $total ];
}


/**
 * کسانی که در گزارش رویداد دارند — برای فهرست کشویی
 *
 * @return array nid => نام
 */
function pz_hr_log_actors() {
	global $wpdb;

	if ( ! pz_hr_table_exists( 'log' ) || ! pz_hr_table_exists( 'staff' ) ) {
		return [];
	}

	$rows = $wpdb->get_results(
		"SELECT DISTINCT l.actor_nid, s.first_name, s.last_name
		 FROM " . pz_hr_table( 'log' ) . " l
		 LEFT JOIN " . pz_hr_table( 'staff' ) . " s ON s.nid = l.actor_nid
		 WHERE l.actor_nid <> ''
		 ORDER BY s.last_name, s.first_name", ARRAY_A
	);

	$out = [];
	foreach ( (array) $rows as $r ) {
		$name = trim( ( $r['first_name'] ?? '' ) . ' ' . ( $r['last_name'] ?? '' ) );
		$out[ $r['actor_nid'] ] = $name !== '' ? $name : $r['actor_nid'];
	}
	return $out;
}


/**
 * 📈 آمار پیشرفت ارزیابی — چه کسی چند نفر را نمره داده
 *
 * @param int $period_id
 * @return array
 */
function pz_hr_rater_progress( $period_id ) {
	global $wpdb;

	if ( ! pz_hr_table_exists( 'evals' ) || ! pz_hr_table_exists( 'staff' ) ) {
		return [];
	}

	$ev = pz_hr_table( 'evals' );
	$st = pz_hr_table( 'staff' );

	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT e.rater_nid,
		        s.first_name, s.last_name, s.role, s.unit,
		        COUNT(*)                                           AS total,
		        SUM( e.status = 'draft' )                          AS draft,
		        SUM( e.status = 'submitted' )                      AS submitted,
		        SUM( e.status = 'approved' )                       AS approved,
		        SUM( e.status = 'returned' )                       AS returned,
		        ROUND( AVG( NULLIF( e.percent, 0 ) ), 1 )          AS avg_pct,
		        MAX( e.updated_at )                                AS last_at
		   FROM {$ev} e
		   LEFT JOIN {$st} s ON s.nid = e.rater_nid
		  WHERE e.period_id = %d AND e.kind = 'manager'
		  GROUP BY e.rater_nid
		  ORDER BY total DESC",
		(int) $period_id
	), ARRAY_A );

	return (array) $rows;
}


/**
 * چند نفر باید نمره بدهند و چند نفر داده‌اند
 *
 * @param int $period_id
 * @return array
 */
function pz_hr_period_summary( $period_id ) {
	global $wpdb;

	$out = [
		'need_self'  => 0, 'done_self'  => 0,
		'need_mgr'   => 0, 'done_mgr'   => 0,
	];

	if ( ! pz_hr_table_exists( 'evals' ) || ! pz_hr_table_exists( 'staff' ) ) {
		return $out;
	}

	$ev = pz_hr_table( 'evals' );
	$st = pz_hr_table( 'staff' );

	$out['need_self'] = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$st} WHERE active=1 AND self_eval=1" );

	$out['need_mgr'] = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$st} WHERE active=1 AND mgr_eval=1 AND manager_nid <> ''" );

	$out['done_self'] = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(DISTINCT staff_nid) FROM {$ev}
		 WHERE period_id=%d AND kind='self' AND status <> 'draft'",
		(int) $period_id ) );

	$out['done_mgr'] = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(DISTINCT staff_nid) FROM {$ev}
		 WHERE period_id=%d AND kind='manager' AND status <> 'draft'",
		(int) $period_id ) );

	return $out;
}


/* ═══════════════════════════════════════════════════
 *  پاکسازی خودکار رویدادهای قدیمی
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_init', function () {

	/* روزی یک بار کافی است */
	if ( get_transient( 'pz_hr_log_cleaned' ) ) return;
	set_transient( 'pz_hr_log_cleaned', 1, DAY_IN_SECONDS );

	if ( ! function_exists( 'pz_hr_opt' ) || ! pz_hr_table_exists( 'log' ) ) return;

	$days = (int) pz_hr_opt( 'log_keep_days' );
	if ( $days < 30 ) $days = 365;

	global $wpdb;
	$wpdb->query( $wpdb->prepare(
		"DELETE FROM " . pz_hr_table( 'log' ) . "
		 WHERE created_at < DATE_SUB( NOW(), INTERVAL %d DAY )",
		$days
	) );
}, 99 );


/* ═══════════════════════════════════════════════════
 *  خروجی CSV
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_init', function () {

	if ( empty( $_GET['pz_hr_log_csv'] ) ) return;
	if ( ! current_user_can( 'manage_options' ) ) return;
	if ( ! isset( $_GET['_wpnonce'] ) ||
	     ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ),
	                        'pz_hr_log_csv' ) ) return;

	$list = pz_hr_log_list( [
		'actor'  => sanitize_text_field( wp_unslash( $_GET['actor']  ?? '' ) ),
		'group'  => sanitize_text_field( wp_unslash( $_GET['grp']    ?? '' ) ),
		'from'   => sanitize_text_field( wp_unslash( $_GET['from']   ?? '' ) ),
		'to'     => sanitize_text_field( wp_unslash( $_GET['to']     ?? '' ) ),
		'per'    => 5000,
		'page'   => 1,
	] );

	$names = pz_hr_log_actors();

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=hr-log-'
		. gmdate( 'Y-m-d' ) . '.csv' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );   /* BOM برای اکسل فارسی */

	fputcsv( $out, [ 'تاریخ', 'کد ملی', 'نام', 'رویداد', 'جزئیات', 'IP' ] );

	foreach ( $list['rows'] as $r ) {
		list( $lab ) = pz_hr_log_label( $r['action'] );
		fputcsv( $out, [
			$r['created_at'],
			$r['actor_nid'],
			$names[ $r['actor_nid'] ] ?? '',
			$lab,
			$r['detail'],
			$r['ip'],
		] );
	}

	fclose( $out );
	exit;
} );


/* ═══════════════════════════════════════════════════
 *  صفحه
 * ═══════════════════════════════════════════════════ */

function pz_hr_page_log() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	if ( ! pz_hr_table_exists( 'log' ) ) {
		echo '<div class="wrap"><h1>📜 گزارش فعالیت</h1>';
		echo '<div class="notice notice-error"><p>جدول گزارش ساخته نشده. '
			. 'به صفحهٔ <b>🚀 راه‌اندازی</b> بروید و «ساخت جدول‌ها» را بزنید.</p></div></div>';
		return;
	}

	$tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'log';

	$f = [
		'actor' => sanitize_text_field( wp_unslash( $_GET['actor'] ?? '' ) ),
		'group' => sanitize_text_field( wp_unslash( $_GET['grp']   ?? '' ) ),
		'from'  => sanitize_text_field( wp_unslash( $_GET['from']  ?? '' ) ),
		'to'    => sanitize_text_field( wp_unslash( $_GET['to']    ?? '' ) ),
		'page'  => max( 1, (int) ( $_GET['p'] ?? 1 ) ),
		'per'   => 50,
	];

	$base = admin_url( 'admin.php?page=pz-hr-log' );
	?>
	<div class="wrap">
		<h1>📜 گزارش فعالیت</h1>

		<h2 class="nav-tab-wrapper" style="margin-bottom:18px">
			<a href="<?php echo esc_url( $base ); ?>"
				class="nav-tab <?php echo $tab === 'log' ? 'nav-tab-active' : ''; ?>">
				📜 رویدادها</a>
			<a href="<?php echo esc_url( add_query_arg( 'tab', 'progress', $base ) ); ?>"
				class="nav-tab <?php echo $tab === 'progress' ? 'nav-tab-active' : ''; ?>">
				📈 پیشرفت ارزیابی</a>
		</h2>

		<?php if ( $tab === 'progress' ) :
			pz_hr_log_tab_progress();
		else :
			pz_hr_log_tab_events( $f, $base );
		endif; ?>
	</div>
	<?php
}


/**
 * تب ۱ — فهرست رویدادها
 */
function pz_hr_log_tab_events( $f, $base ) {

	$list   = pz_hr_log_list( $f );
	$names  = pz_hr_log_actors();
	$groups = pz_hr_log_groups();

	$pages  = max( 1, (int) ceil( $list['total'] / 50 ) );

	$csv_url = wp_nonce_url( add_query_arg( [
		'pz_hr_log_csv' => 1,
		'actor'         => $f['actor'],
		'grp'           => $f['group'],
		'from'          => $f['from'],
		'to'            => $f['to'],
	], admin_url( 'admin.php' ) ), 'pz_hr_log_csv' );
	?>

	<div class="card" style="max-width:900px;margin-bottom:18px">
		<h2 style="margin-top:0">🔎 فیلتر</h2>
		<form method="get">
			<input type="hidden" name="page" value="pz-hr-log">

			<label>شخص:
				<select name="actor">
					<option value="">— همه —</option>
					<?php foreach ( $names as $nid => $nm ) : ?>
						<option value="<?php echo esc_attr( $nid ); ?>"
							<?php selected( $f['actor'], $nid ); ?>>
							<?php echo esc_html( $nm ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</label>

			<label style="margin-inline-start:12px">نوع:
				<select name="grp">
					<?php foreach ( $groups as $gk => $gl ) : ?>
						<option value="<?php echo esc_attr( $gk ); ?>"
							<?php selected( $f['group'], $gk ); ?>>
							<?php echo esc_html( $gl ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</label>

			<label style="margin-inline-start:12px">از:
				<input type="date" name="from" value="<?php echo esc_attr( $f['from'] ); ?>">
			</label>

			<label style="margin-inline-start:8px">تا:
				<input type="date" name="to" value="<?php echo esc_attr( $f['to'] ); ?>">
			</label>

			<button class="button button-primary" style="margin-inline-start:12px">
				جستجو</button>
			<a class="button" href="<?php echo esc_url( $base ); ?>">پاک کردن</a>
		</form>
	</div>

	<p>
		<b><?php echo esc_html( pz_sv_fa_num( $list['total'] ) ); ?></b> رویداد
		<a class="button button-small" style="margin-inline-start:10px"
			href="<?php echo esc_url( $csv_url ); ?>">📥 خروجی اکسل (CSV)</a>
	</p>

	<table class="wp-list-table widefat fixed striped">
		<thead><tr>
			<th style="width:145px">تاریخ و ساعت</th>
			<th style="width:160px">چه کسی</th>
			<th style="width:200px">چه کاری</th>
			<th>جزئیات</th>
			<th style="width:120px">IP</th>
		</tr></thead>
		<tbody>
		<?php if ( ! $list['rows'] ) : ?>
			<tr><td colspan="5">رویدادی با این فیلتر پیدا نشد.</td></tr>
		<?php endif; ?>

		<?php foreach ( $list['rows'] as $r ) :
			list( $lab, $col ) = pz_hr_log_label( $r['action'] );
			$who = $names[ $r['actor_nid'] ] ?? '';
			?>
			<tr>
				<td style="font-size:12.5px;color:#666" dir="ltr">
					<?php echo esc_html( $r['created_at'] ); ?>
				</td>
				<td>
					<?php if ( $who ) : ?>
						<b><?php echo esc_html( $who ); ?></b><br>
						<span style="font-size:11.5px;color:#888" dir="ltr"><?php
							echo esc_html( $r['actor_nid'] );
						?></span>
					<?php elseif ( $r['actor_nid'] ) : ?>
						<span dir="ltr"><?php echo esc_html( $r['actor_nid'] ); ?></span>
					<?php else : ?>
						<span style="color:#888">سیستم</span>
					<?php endif; ?>
				</td>
				<td>
					<span style="color:<?php echo esc_attr( $col ); ?>;font-weight:600">
						<?php echo esc_html( $lab ); ?>
					</span>
				</td>
				<td style="font-size:12.5px;color:#555">
					<?php echo esc_html( mb_substr( (string) $r['detail'], 0, 160 ) ); ?>
				</td>
				<td style="font-size:11.5px;color:#888" dir="ltr">
					<?php echo esc_html( $r['ip'] ); ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<?php if ( $pages > 1 ) : ?>
		<p style="margin-top:14px">
			<?php for ( $i = 1; $i <= min( $pages, 30 ); $i++ ) :
				$u = add_query_arg( array_filter( [
					'page'  => 'pz-hr-log',
					'actor' => $f['actor'],
					'grp'   => $f['group'],
					'from'  => $f['from'],
					'to'    => $f['to'],
					'p'     => $i,
				] ), admin_url( 'admin.php' ) ); ?>
				<a class="button button-small<?php
					echo $i === $f['page'] ? ' button-primary' : ''; ?>"
					href="<?php echo esc_url( $u ); ?>"><?php
					echo esc_html( pz_sv_fa_num( $i ) );
				?></a>
			<?php endfor; ?>
		</p>
	<?php endif; ?>
	<?php
}


/**
 * تب ۲ — پیشرفت ارزیابی
 */
function pz_hr_log_tab_progress() {

	$period = function_exists( 'pz_hr_active_period' ) ? pz_hr_active_period() : null;

	if ( ! $period ) {
		echo '<div class="notice notice-warning inline"><p>'
			. 'هیچ دورهٔ بازی وجود ندارد. از صفحهٔ <b>🗓 دوره‌ها</b> یکی باز کنید.'
			. '</p></div>';
		return;
	}

	$sum   = pz_hr_period_summary( (int) $period['id'] );
	$raters = pz_hr_rater_progress( (int) $period['id'] );

	$pct = function ( $done, $need ) {
		return $need > 0 ? round( $done / $need * 100 ) : 0;
	};
	?>

	<div class="card" style="max-width:900px;margin-bottom:18px">
		<h2 style="margin-top:0">دورهٔ فعال: <?php
			echo esc_html( $period['title'] ); ?></h2>

		<table style="width:100%;font-size:14px">
			<tr>
				<td style="width:190px">📝 خودارزیابی</td>
				<td style="width:130px">
					<b><?php echo esc_html( pz_sv_fa_num( $sum['done_self'] ) ); ?></b>
					از
					<?php echo esc_html( pz_sv_fa_num( $sum['need_self'] ) ); ?> نفر
				</td>
				<td>
					<div style="background:#e8e8e8;border-radius:10px;height:18px;overflow:hidden">
						<div style="height:100%;background:#2e9f8b;width:<?php
							echo esc_attr( $pct( $sum['done_self'], $sum['need_self'] ) );
						?>%"></div>
					</div>
				</td>
				<td style="width:60px;text-align:center"><b><?php
					echo esc_html( pz_sv_fa_num( $pct( $sum['done_self'], $sum['need_self'] ) ) );
				?>٪</b></td>
			</tr>
			<tr>
				<td>👔 ارزیابی سرپرست</td>
				<td>
					<b><?php echo esc_html( pz_sv_fa_num( $sum['done_mgr'] ) ); ?></b>
					از
					<?php echo esc_html( pz_sv_fa_num( $sum['need_mgr'] ) ); ?> نفر
				</td>
				<td>
					<div style="background:#e8e8e8;border-radius:10px;height:18px;overflow:hidden">
						<div style="height:100%;background:#2271b1;width:<?php
							echo esc_attr( $pct( $sum['done_mgr'], $sum['need_mgr'] ) );
						?>%"></div>
					</div>
				</td>
				<td style="text-align:center"><b><?php
					echo esc_html( pz_sv_fa_num( $pct( $sum['done_mgr'], $sum['need_mgr'] ) ) );
				?>٪</b></td>
			</tr>
		</table>
	</div>

	<h2>👔 عملکرد هر ارزیاب (<?php
		echo esc_html( pz_sv_fa_num( count( $raters ) ) ); ?> نفر)</h2>

	<p class="description">
		چه کسی چند نفر را نمره داده، در چه وضعیتی، و میانگین نمره‌ای که داده چقدر بوده.
	</p>

	<table class="wp-list-table widefat fixed striped">
		<thead><tr>
			<th style="width:170px">ارزیاب</th>
			<th style="width:130px">واحد</th>
			<th style="width:70px">کل</th>
			<th style="width:85px">پیش‌نویس</th>
			<th style="width:95px">منتظر تأیید</th>
			<th style="width:85px">تأییدشده</th>
			<th style="width:80px">برگشتی</th>
			<th style="width:110px">میانگین نمره</th>
			<th style="width:145px">آخرین فعالیت</th>
		</tr></thead>
		<tbody>
		<?php if ( ! $raters ) : ?>
			<tr><td colspan="9">هنوز کسی در این دوره نمره نداده است.</td></tr>
		<?php endif; ?>

		<?php foreach ( $raters as $r ) :
			$nm = trim( ( $r['first_name'] ?? '' ) . ' ' . ( $r['last_name'] ?? '' ) );
			$avg = $r['avg_pct'] !== null ? (float) $r['avg_pct'] : 0;
			?>
			<tr>
				<td>
					<b><?php echo esc_html( $nm !== '' ? $nm : $r['rater_nid'] ); ?></b><br>
					<span style="font-size:11.5px;color:#888" dir="ltr"><?php
						echo esc_html( $r['rater_nid'] );
					?></span>
				</td>
				<td style="font-size:12.5px;color:#666"><?php
					echo esc_html( $r['unit'] ?? '' );
				?></td>
				<td><b><?php echo esc_html( pz_sv_fa_num( $r['total'] ) ); ?></b></td>
				<td><?php echo esc_html( pz_sv_fa_num( $r['draft'] ) ); ?></td>
				<td><?php echo esc_html( pz_sv_fa_num( $r['submitted'] ) ); ?></td>
				<td><?php echo esc_html( pz_sv_fa_num( $r['approved'] ) ); ?></td>
				<td><?php echo esc_html( pz_sv_fa_num( $r['returned'] ) ); ?></td>
				<td>
					<?php if ( $avg > 0 ) :
						$g = function_exists( 'pz_hr_grade' ) ? pz_hr_grade( $avg ) : null; ?>
						<b><?php echo esc_html( pz_sv_fa_num( $avg ) ); ?></b>
						<?php if ( $g ) : ?>
							<br><span style="font-size:11px;color:<?php
								echo esc_attr( $g['color'] ?? '#666' ); ?>"><?php
								echo esc_html( $g['label'] ?? '' );
							?></span>
						<?php endif; ?>
					<?php else : ?>
						<span style="color:#888">—</span>
					<?php endif; ?>
				</td>
				<td style="font-size:12px;color:#666" dir="ltr"><?php
					echo esc_html( $r['last_at'] );
				?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}
