<?php
/**
 * 🏆 نظرسنجی برگزاری دومین المپیاد بانوان — نمای کارتابل (فقط مدیرعامل) — نسخه ۶.۱۶.۰
 *
 * مسیرها:
 *   /hr/?view=oly              زبانهٔ «ارزیابی‌ها» (جدول ۱۰ ویژگی + فیلتر + اکسل + زیپ)
 *   /hr/?view=oly&t=stats      زبانهٔ «📊 آمار تفصیلی» (ماتریس سؤال‌به‌سؤال + مشاهدهٔ افراد)
 *   /hr/?view=oly&t=trash      زبانهٔ «♻️ سطل بازیافت» (۳۰ روزه)
 *   /hr/?view=oly&oid=12       پروندهٔ کامل یک ارزیابی (شناسنامهٔ ۱۳ ردیفه + پاسخ‌ها)
 *   /hr/?pzhroly=xls|zip       خروجی اکسل و بستهٔ فشرده
 *
 * @package RefahYar
 * @since   6.16.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) دسترسی — فقط مدیرعامل (ceo)
 * ═══════════════════════════════════════════════════ */

function pz_hr_can_see_oly() {
	if ( ! function_exists( 'pz_hr_current' ) ) return false;
	$me = pz_hr_current();
	return (bool) ( $me && ( $me['role'] ?? '' ) === 'ceo' );
}


/* ═══════════════════════════════════════════════════
 *  ۲) خواندن ردیف‌ها · آمار · فیلترها
 * ═══════════════════════════════════════════════════ */

function pz_hr_oly_per_choices() {
	return [ 10, 25, 50, 100, 200, 500 ];
}

function pz_hr_oly_sorts() {
	return [
		'new'   => [ 'تازه‌ترین',       'created_at DESC' ],
		'old'   => [ 'قدیمی‌ترین',      'created_at ASC' ],
		'best'  => [ 'بیشترین امتیاز',  'avg_score DESC, created_at DESC' ],
		'worst' => [ 'کمترین امتیاز',   'avg_score ASC, created_at DESC' ],
		'name'  => [ 'نام (الف تا ی)',  'full_name ASC, created_at DESC' ],
		'namez' => [ 'نام (ی تا الف)',  'full_name DESC, created_at DESC' ],
		'nid'   => [ 'کد ملی',          'nid ASC' ],
		'prov'  => [ 'استان',           'prov_name ASC, full_name ASC' ],
		'role'  => [ 'نقش',             'role_name ASC, full_name ASC' ],
		'sport' => [ 'رشتهٔ ورزشی',     'sport_name ASC, sport_group ASC' ],
		'q1'    => [ 'اطلاع‌رسانی',     'q1 ASC, created_at DESC' ],
		'ip'    => [ 'آی‌پی',            'ip ASC, created_at DESC' ],
	];
}

/**
 * @param array $a [ q, prov, role, sport, group, sort, per, pg ]
 * @return array [ rows, total, pages, pg, per ]
 */
function pz_hr_oly_query( $a = [] ) {

	global $wpdb;

	if ( ! pz_oly_table_exists( 'eval' ) ) {
		return [ 'rows' => [], 'total' => 0, 'pages' => 1, 'pg' => 1, 'per' => 25 ];
	}

	$t     = pz_oly_table( 'eval' );
	$where = [ '1=1' ];
	$args  = [];

	$q = trim( (string) ( $a['q'] ?? '' ) );
	if ( $q !== '' ) {
		$like    = '%' . $wpdb->esc_like( $q ) . '%';
		$where[] = '( full_name LIKE %s OR nid LIKE %s OR prov_name LIKE %s'
		         . ' OR role_name LIKE %s OR sport_name LIKE %s OR ip LIKE %s )';
		array_push( $args, $like, $like, $like, $like, $like, $like );
	}

	$prov = trim( (string) ( $a['prov'] ?? '' ) );
	if ( $prov !== '' ) {
		$where[] = 'prov_name = %s';
		$args[]  = $prov;
	}

	$role = sanitize_key( (string) ( $a['role'] ?? '' ) );
	if ( $role !== '' ) {
		$where[] = 'role_key = %s';
		$args[]  = $role;
	}

	$sport = sanitize_key( (string) ( $a['sport'] ?? '' ) );
	if ( $sport !== '' ) {
		$where[] = 'sport_key = %s';
		$args[]  = $sport;
	}

	$group = absint( $a['group'] ?? 0 );
	if ( $group >= 1 && $group <= 6 ) {
		$where[] = 'sport_group = %d';
		$args[]  = $group;
	}

	$w     = implode( ' AND ', $where );
	$sorts = pz_hr_oly_sorts();
	$skey  = isset( $sorts[ $a['sort'] ?? '' ] ) ? $a['sort'] : 'new';
	$order = $sorts[ $skey ][1];

	$sql_c = "SELECT COUNT(*) FROM {$t} WHERE {$w}";
	$total = (int) ( $args
		? $wpdb->get_var( $wpdb->prepare( $sql_c, $args ) ) // phpcs:ignore WordPress.DB.PreparedSQL
		: $wpdb->get_var( $sql_c ) );                       // phpcs:ignore WordPress.DB.PreparedSQL

	$per = (int) ( $a['per'] ?? 25 );
	if ( ! in_array( $per, pz_hr_oly_per_choices(), true ) ) $per = 25;

	$pages = max( 1, (int) ceil( $total / $per ) );
	$pg    = max( 1, min( (int) ( $a['pg'] ?? 1 ), $pages ) );
	$off   = ( $pg - 1 ) * $per;

	$sql_r = "SELECT * FROM {$t} WHERE {$w} ORDER BY {$order} LIMIT %d OFFSET %d";
	$rows  = (array) $wpdb->get_results(
		$wpdb->prepare( $sql_r, array_merge( $args, [ $per, $off ] ) ), ARRAY_A
	); // phpcs:ignore WordPress.DB.PreparedSQL

	return [ 'rows' => $rows, 'total' => $total, 'pages' => $pages, 'pg' => $pg, 'per' => $per ];
}

/** آمار کلی و فیلترشده */
function pz_hr_oly_stats( $f = [] ) {

	global $wpdb;
	$out = [ 'n' => 0, 'sports' => 0, 'provs' => 0, 'avg' => 0 ];

	if ( ! pz_oly_table_exists( 'eval' ) ) return $out;

	$where = [ 'survey_version = 2' ];
	$args  = [];

	if ( ! empty( $f['prov'] ) ) {
		$where[] = 'prov_name = %s';
		$args[]  = (string) $f['prov'];
	}
	if ( ! empty( $f['role'] ) ) {
		$where[] = 'role_key = %s';
		$args[]  = sanitize_key( (string) $f['role'] );
	}
	if ( ! empty( $f['sport'] ) ) {
		$where[] = 'sport_key = %s';
		$args[]  = sanitize_key( (string) $f['sport'] );
	}
	if ( ! empty( $f['group'] ) ) {
		$where[] = 'sport_group = %d';
		$args[]  = absint( $f['group'] );
	}

	$t   = pz_oly_table( 'eval' );
	$w   = implode( ' AND ', $where );
	$sql = "SELECT COUNT(*) AS n, COUNT(DISTINCT sport_key) AS sports,
	               COUNT(DISTINCT prov_name) AS provs, AVG(avg_score) AS avg
	          FROM {$t} WHERE {$w}";

	$r = $args
		? $wpdb->get_row( $wpdb->prepare( $sql, $args ), ARRAY_A ) // phpcs:ignore WordPress.DB.PreparedSQL
		: $wpdb->get_row( $sql, ARRAY_A );                         // phpcs:ignore WordPress.DB.PreparedSQL

	if ( $r ) {
		$out['n']      = (int) $r['n'];
		$out['sports'] = (int) $r['sports'];
		$out['provs']  = (int) $r['provs'];
		$out['avg']    = round( (float) $r['avg'], 2 );
	}
	return $out;
}

/** استان‌هایی که ارزیابی ثبت کرده‌اند */
function pz_hr_oly_provs_used() {
	global $wpdb;
	if ( ! pz_oly_table_exists( 'eval' ) ) return [];
	$t = pz_oly_table( 'eval' );
	return (array) $wpdb->get_results(
		"SELECT prov_name, COUNT(*) AS n FROM {$t}
		  WHERE prov_name <> ''
		  GROUP BY prov_name ORDER BY prov_name ASC", ARRAY_A
	); // phpcs:ignore WordPress.DB.PreparedSQL
}


/* ═══════════════════════════════════════════════════
 *  ۳) خروجی اکسل و بستهٔ فشرده
 * ═══════════════════════════════════════════════════ */

function pz_hr_oly_dl_url( $what, $args = [] ) {
	return add_query_arg( array_merge( [
		'pzhroly' => $what,
		'k'       => wp_create_nonce( 'pz_hr_oly_dl_' . $what ),
	], $args ), pz_hr_page_url() );
}

add_action( 'template_redirect', function () {

	// phpcs:ignore WordPress.Security.NonceVerification
	$what = isset( $_GET['pzhroly'] ) ? sanitize_key( wp_unslash( $_GET['pzhroly'] ) ) : '';
	if ( $what === '' ) return;

	if ( ! wp_verify_nonce( $_GET['k'] ?? '', 'pz_hr_oly_dl_' . $what ) ) {
		wp_die( 'نشانهٔ امنیتی معتبر نیست.' );
	}
	if ( ! pz_hr_can_see_oly() && ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	$rows = pz_hr_oly_query( [
		'q'     => sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ),
		'prov'  => sanitize_text_field( wp_unslash( $_GET['prov'] ?? '' ) ),
		'role'  => sanitize_key( wp_unslash( $_GET['role'] ?? '' ) ),
		'sport' => sanitize_key( wp_unslash( $_GET['sport'] ?? '' ) ),
		'group' => absint( $_GET['group'] ?? 0 ),
		'sort'  => sanitize_key( wp_unslash( $_GET['sort'] ?? 'new' ) ),
		'per'   => 500,
		'pg'    => 1,
	] )['rows'];

	if ( $what === 'xls' ) pz_hr_oly_xls( $rows );
	if ( $what === 'zip' ) pz_hr_oly_zip( $rows );
	exit;
}, 2 );

function pz_hr_oly_cols() {
	$q = pz_oly_questions();
	return [
		'row'         => 'ردیف',
		'full_name'   => 'نام و نام خانوادگی',
		'nid'         => 'کد ملی',
		'mobile'      => 'موبایل',
		'prov_name'   => 'استان',
		'role_name'   => 'نقش در المپیاد',
		'sport_label' => 'رشته و گروه',
		'ip'          => 'آی‌پی',
		'survey_version' => 'نسخه پرسش‌نامه',
		'v2_q1' => '۱ کیفیت کلی برگزاری', 'v2_q2' => '۲ مدیریت اجرایی', 'v2_q3' => '۳ اطلاع‌رسانی و پاسخگویی',
		'v2_q4' => '۴ امکانات ورزشی', 'v2_q5' => '۵ داوری و زمان‌بندی', 'v2_q6' => '۶ اسکان', 'v2_q7' => '۷ پذیرایی',
		'v2_q8' => '۸ ایاب‌وذهاب', 'v2_q9' => '۹ برنامه‌های جانبی', 'v2_q10_multi' => '۱۰ ارکان مؤثر',
		'v2_q11' => '۱۱ نقاط قوت', 'v2_q12' => '۱۲ پیشنهادها و انتقادات',
		'q1'          => '۱ اطلاع‌رسانی استان',
		'q2'          => '۲ کیفیت کلی برگزاری',
		'q3'          => '۳ عملکرد رفاه‌یار',
		'q4'          => '۴ کیفیت فنی مسابقات',
		'q5'          => '۵ کیفیت اماکن اسکان',
		'q6'          => '۶ امکانات رفاهی اسکان',
		'q7'          => '۷ نظافت و بهداشت اسکان',
		'q8'          => '۸ کیفیت غذا و پذیرایی',
		'q9'          => '۹ نظم و زمان‌بندی',
		'q10_att'     => '۱۰ شرکت در گردشگری',
		'q10'         => '۱۰ امتیاز گردشگری',
		'q11'         => '۱۱ بخش‌های مؤثر',
		'avg_score'   => 'میانگین ستاره‌ها',
		'note'        => 'پیشنهادها و انتقادات',
		'created_j'   => 'زمان ثبت',
	];
}

function pz_hr_oly_out_row( $r, $i ) {
	return [
		'row'         => $i,
		'full_name'   => $r['full_name'],
		'nid'         => $r['nid'],
		'mobile'      => $r['mobile'],
		'prov_name'   => $r['prov_name'],
		'role_name'   => $r['role_name'],
		'sport_label' => pz_oly_sport_label( $r['sport_name'], (int) $r['sport_group'] ),
		'ip'          => (string) ( $r['ip'] ?? '' ),
		'survey_version' => (int) ( $r['survey_version'] ?? 1 ),
		'v2_q1' => $r['v2_q1'] ?? '', 'v2_q2' => $r['v2_q2'] ?? '', 'v2_q3' => $r['v2_q3'] ?? '',
		'v2_q4' => $r['v2_q4'] ?? '', 'v2_q5' => $r['v2_q5'] ?? '', 'v2_q6' => $r['v2_q6'] ?? '', 'v2_q7' => $r['v2_q7'] ?? '',
		'v2_q8' => $r['v2_q8'] ?? '', 'v2_q9' => $r['v2_q9'] ?? '', 'v2_q10_multi' => implode( '، ', (array) json_decode( (string) ( $r['v2_q10_multi'] ?? '' ), true ) ),
		'v2_q11' => $r['v2_q11'] ?? '', 'v2_q12' => $r['v2_q12'] ?? '',
		'q1'          => $r['q1'],
		'q2'          => $r['q2'],
		'q3'          => $r['q3'],
		'q4'          => $r['q4'],
		'q5'          => $r['q5'],
		'q6'          => $r['q6'],
		'q7'          => $r['q7'],
		'q8'          => $r['q8'],
		'q9'          => $r['q9'],
		'q10_att'     => $r['q10_att'],
		'q10'         => ( (int) $r['q10'] > 0 ) ? $r['q10'] : '—',
		'q11'         => (string) $r['q11'],
		'avg_score'   => number_format( (float) $r['avg_score'], 2 ),
		'note'        => (string) $r['note'],
		'created_j'   => pz_oly_jalali( $r['created_at'] ) . ' — ' . mb_substr( (string) $r['created_at'], 11, 5 ),
	];
}

function pz_hr_oly_xls( $rows ) {
	nocache_headers();
	header( 'Content-Type: application/vnd.ms-excel; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="olympiad-eval-' . gmdate( 'Y-m-d' ) . '.xls"' );
	pz_hr_oly_xls_body( $rows, pz_hr_oly_cols() );
}

function pz_hr_oly_xls_body( $rows, $cols ) {
	echo "\xEF\xBB\xBF";
	$css = 'table{border-collapse:collapse;font-family:Tahoma;font-size:11pt}'
		. 'th{background:#1f6f5f;color:#fff;border:1px solid #14483d;padding:6px 8px;font-weight:bold}'
		. 'td{border:1px solid #cfd8d8;padding:5px 8px}'
		. '.num{mso-number-format:"\\@"}';

	echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="utf-8">';
	echo '<style>' . $css . '</style></head><body><table dir="rtl"><tr>';
	foreach ( $cols as $label ) echo '<th>' . esc_html( $label ) . '</th>';
	echo '</tr>';

	$i = 0;
	foreach ( $rows as $r ) {
		$i++;
		$out = pz_hr_oly_out_row( $r, $i );
		echo '<tr>';
		foreach ( $cols as $k => $label ) {
			$cls = in_array( $k, [ 'nid', 'mobile' ], true ) ? ' class="num"' : '';
			echo '<td' . $cls . '>' . esc_html( (string) $out[ $k ] ) . '</td>';
		}
		echo '</tr>';
	}
	echo '</table></body></html>';
}

function pz_hr_oly_zip( $rows ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		wp_die( 'روی این هاست امکان ساخت فایل فشرده نیست.' );
	}

	$cols = pz_hr_oly_cols();
	$csv  = "\xEF\xBB\xBF" . implode( ',', array_map( function ( $c ) {
		return '"' . str_replace( '"', '""', $c ) . '"';
	}, $cols ) ) . "\r\n";

	$i        = 0;
	$by_sport = [];
	foreach ( $rows as $r ) {
		$i++;
		$out  = pz_hr_oly_out_row( $r, $i );
		$csv .= implode( ',', array_map( function ( $v ) {
			return '"' . str_replace( '"', '""', (string) $v ) . '"';
		}, $out ) ) . "\r\n";

		$sk = $out['sport_label'];
		if ( ! isset( $by_sport[ $sk ] ) ) $by_sport[ $sk ] = [ 'n' => 0, 'sum' => 0 ];
		$by_sport[ $sk ]['n']++;
		$by_sport[ $sk ]['sum'] += (float) $r['avg_score'];
	}

	$sum = "\xEF\xBB\xBF\"رشته و گروه\",\"تعداد ارزیابی\",\"میانگین\"\r\n";
	foreach ( $by_sport as $sk => $v ) {
		$sum .= sprintf( "\"%s\",\"%d\",\"%s\"\r\n",
			str_replace( '"', '""', $sk ),
			$v['n'],
			number_format( $v['sum'] / max( 1, $v['n'] ), 2 )
		);
	}

	ob_start();
	pz_hr_oly_xls_body( $rows, $cols );
	$xls = ob_get_clean();

	if ( ! function_exists( 'wp_tempnam' ) ) {
		$inc = ABSPATH . 'wp-admin/includes/file.php';
		if ( file_exists( $inc ) ) require_once $inc;
	}
	$tmp = function_exists( 'wp_tempnam' )
		? wp_tempnam( 'pz-oly-' )
		: tempnam( get_temp_dir(), 'pz-oly-' );

	$zip = new ZipArchive();
	if ( $zip->open( $tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) {
		wp_die( 'ساخت فایل فشرده ممکن نشد.' );
	}
	$zip->addFromString( 'ارزیابی-المپیاد-بانوان.xls', $xls );
	$zip->addFromString( 'ارزیابی-المپیاد-بانوان.csv', $csv );
	$zip->addFromString( 'خلاصه-رشته‌ها.csv', $sum );
	$zip->close();

	nocache_headers();
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="olympiad-eval-' . gmdate( 'Y-m-d' ) . '.zip"' );
	header( 'Content-Length: ' . filesize( $tmp ) );
	readfile( $tmp );
	@unlink( $tmp );
}


/* ═══════════════════════════════════════════════════
 *  ۳.۵) حذف و برگرداندن در کارتابل
 * ═══════════════════════════════════════════════════ */

add_action( 'template_redirect', function () {

	if ( empty( $_POST['pz_oly_del'] ) && empty( $_POST['pz_oly_undel'] ) ) return;

	$del = ! empty( $_POST['pz_oly_del'] );
	$id  = absint( $del ? $_POST['pz_oly_del'] : $_POST['pz_oly_undel'] );
	$act = $del ? 'del' : 'undel';

	if ( ! wp_verify_nonce( $_POST['pz_oly_nonce'] ?? '', 'pz_oly_' . $act . '_' . $id ) ) {
		$GLOBALS['pz_oly_msg'] = [ 'bad', 'نشست شما منقضی شده. صفحه را تازه کنید.' ];
		return;
	}

	if ( ! pz_hr_can_see_oly() ) {
		$GLOBALS['pz_oly_msg'] = [ 'bad', 'شما اجازهٔ این کار را ندارید.' ];
		return;
	}

	$me  = function_exists( 'pz_hr_current' ) ? pz_hr_current() : null;
	$who = $me ? trim( ( $me['first_name'] ?? '' ) . ' ' . ( $me['last_name'] ?? '' ) ) : '';

	list( $ok, $msg ) = $del
		? pz_oly_delete_eval( $id, $who )
		: pz_oly_trash_restore( $id );

	$GLOBALS['pz_oly_msg'] = [ $ok ? 'ok' : 'bad', $msg ];
}, 6 );


/* ═══════════════════════════════════════════════════
 *  ۴) کارت در «سامانه خدمات کارکنان» (/hr/?view=svc)
 * ═══════════════════════════════════════════════════ */

function pz_hr_oly_card() {

	if ( ! pz_hr_can_see_oly() ) return;

	$s   = pz_hr_oly_stats();
	$url = add_query_arg( 'view', 'oly', pz_hr_page_url() );
	$ttl = function_exists( 'pz_oly_opt' ) ? pz_oly_opt( 'pz_oly_hr_title', 'نظرسنجی برگزاری دومین المپیاد بانوان' ) : 'نظرسنجی برگزاری دومین المپیاد بانوان';
	?>
	<a class="pz-hr-repbanner reveal" href="<?php echo esc_url( $url ); ?>">
		<span class="ic"><?php echo pz_icon( 'trophy', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<span class="tx">
			<b><?php echo esc_html( $ttl ); ?></b>
			<em><?php
				if ( $s['n'] ) {
					printf(
						'%s ارزیابی ثبت‌شده · میانگین %s از ۵ · فهرست · آمار تفصیلی · خروجی اکسل',
						esc_html( pz_sv_fa_num( $s['n'] ) ),
						esc_html( pz_sv_fa_num( number_format( (float) $s['avg'], 2 ) ) )
					);
				} else {
					echo 'هنوز ارزیابی‌ای ثبت نشده · مشاهدهٔ فهرست و آمار تفصیلی';
				}
			?></em>
		</span>
		<span class="go">مشاهده</span>
	</a>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۵) سرستون کلیک‌شدنی · زبانه‌ها · پیام
 * ═══════════════════════════════════════════════════ */

function pz_hr_oly_th( $label, $col, $keep, $cur, $pair = null ) {
	$pair = $pair ?: [ $col, $col ];
	$on   = in_array( $cur, $pair, true );
	$next = ( $cur === $pair[0] && isset( $pair[1] ) ) ? $pair[1] : $pair[0];
	$ar   = $on ? ( $cur === $pair[0] ? ' ▲' : ' ▼' ) : '';
	$url  = add_query_arg( array_merge( $keep, [ 'sort' => $next ] ), pz_hr_page_url() );

	printf(
		'<th class="pzh-th-sort%s"><a href="%s" title="%s">%s%s</a></th>',
		$on ? ' on' : '',
		esc_url( $url ),
		esc_attr( 'مرتب‌سازی بر اساس ' . $label ),
		esc_html( $label ),
		esc_html( $ar )
	);
}

function pz_hr_oly_msg() {
	if ( empty( $GLOBALS['pz_oly_msg'] ) ) return;
	list( $k, $m ) = $GLOBALS['pz_oly_msg'];
	printf( '<div class="pz-hr-alert %1$s anim">%2$s %3$s</div>',
		esc_attr( $k === 'ok' ? 'ok' : 'err' ),
		pz_icon( $k === 'ok' ? 'check' : 'warn', 15 ), // phpcs:ignore WordPress.Security.EscapeOutput
		esc_html( $m )
	);
}

function pz_hr_oly_tabs( $on ) {
	$base = add_query_arg( 'view', 'oly', pz_hr_page_url() );
	$n_tr = function_exists( 'pz_oly_trash_count' ) ? pz_oly_trash_count() : 0;
	$st   = pz_hr_oly_stats();

	$tabs = [
		'list'  => [ 'ارزیابی‌ها',      $st['n'], '' ],
		'stats' => [ '📊 آمار تفصیلی', $st['n'], 'stats' ],
		'trash' => [ '♻️ سطل بازیافت', $n_tr,    'trash' ],
	];
	?>
	<div class="pzh-car-tabs">
		<?php foreach ( $tabs as $k => $v ) :
			$url = $v[2] ? add_query_arg( 't', $v[2], $base ) : $base; ?>
			<a class="pzh-car-tab<?php echo $on === $k ? ' on' : ''; ?>"
			   href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $v[0] ); ?>
			   <span>(<?php echo esc_html( pz_sv_fa_num( (int) $v[1] ) ); ?>)</span></a>
		<?php endforeach; ?>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۶) نمای اصلی کارتابل (/hr/?view=oly)
 * ═══════════════════════════════════════════════════ */

function pz_hr_view_oly() {

	if ( ! pz_hr_can_see_oly() ) {
		?>
		<div class="pz-hr-card reveal">
			<div class="pz-hr-icon"><?php echo pz_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<h2>دسترسی ندارید</h2>
			<p class="pz-hr-sub">این بخش فقط برای مدیرعامل قابل مشاهده است.</p>
		</div>
		<?php
		return;
	}

	pz_oly_ready();

	/* اطمینان از بارگذاری استایل ستون‌ها در کارتابل */
	if ( ! wp_style_is( 'pz-oly', 'enqueued' ) ) {
		list( $ocu, $ocv ) = pz_asset( 'css/oly.css' );
		wp_enqueue_style( 'pz-oly', $ocu, [ 'pz-hr' ], $ocv );
	}

	// phpcs:ignore WordPress.Security.NonceVerification
	$one = isset( $_GET['oid'] ) ? absint( $_GET['oid'] ) : 0;
	if ( $one ) {
		pz_hr_view_oly_one( $one );
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification
	$tab = isset( $_GET['t'] ) ? sanitize_key( wp_unslash( $_GET['t'] ) ) : 'list';
	if ( $tab === 'stats' ) {
		pz_hr_view_oly_stats();
		return;
	}
	if ( $tab === 'trash' ) {
		pz_hr_view_oly_trash();
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification
	$g = wp_unslash( $_GET );
	$sport_in = sanitize_key( $g['sport'] ?? '' );
	$a = [
		'q'     => sanitize_text_field( $g['q'] ?? '' ),
		'prov'  => sanitize_text_field( $g['prov'] ?? '' ),
		'role'  => sanitize_key( $g['role'] ?? '' ),
		'sport' => $sport_in,
		'group' => $sport_in === 'fitness' ? absint( $g['group'] ?? 0 ) : 0,
		'sort'  => sanitize_key( $g['sort'] ?? 'new' ),
		'per'   => absint( $g['per'] ?? 25 ),
		'pg'    => absint( $g['pg'] ?? 1 ),
	];

	$res   = pz_hr_oly_query( $a );
	$rows  = $res['rows'];
	$stats = pz_hr_oly_stats( $a );
	$pstat = $a['prov'] !== '' ? pz_hr_oly_stats( [ 'prov' => $a['prov'] ] ) : null;
	$provs = pz_hr_oly_provs_used();
	$sorts = pz_hr_oly_sorts();
	$roles = pz_oly_roles();
	$sports= pz_oly_sports();
	$groups= pz_oly_groups();

	$base = add_query_arg( 'view', 'oly', pz_hr_page_url() );
	$keep = array_filter( [
		'q'     => $a['q'],
		'prov'  => $a['prov'],
		'role'  => $a['role'],
		'sport' => $a['sport'],
		'group' => $a['group'] ?: '',
		'sort'  => $a['sort'] !== 'new' ? $a['sort'] : '',
		'per'   => $res['per'] !== 25 ? $res['per'] : '',
	] );
	$filtered = ( $a['q'] !== '' || $a['prov'] !== '' || $a['role'] !== '' || $a['sport'] !== '' || $a['group'] );
	$hr_title = function_exists( 'pz_oly_opt' ) ? pz_oly_opt( 'pz_oly_hr_title', 'نظرسنجی برگزاری دومین المپیاد بانوان' ) : 'نظرسنجی برگزاری دومین المپیاد بانوان';
	$hr_sub   = function_exists( 'pz_oly_opt' ) ? pz_oly_opt( 'pz_oly_hr_sub', 'نظر شرکت‌کنندگان، مربیان، سرپرستان و عوامل اجرایی دربارهٔ کیفیت برگزاری، اسکان و پذیرایی دومین المپیاد ورزشی بانوان.' ) : 'نظر شرکت‌کنندگان، مربیان، سرپرستان و عوامل اجرایی دربارهٔ کیفیت برگزاری، اسکان و پذیرایی دومین المپیاد ورزشی بانوان.';
	?>

	<?php echo function_exists( 'pz_hr_svc_back_link' )
		? pz_hr_svc_back_link()
		: pz_back_link( pz_hr_page_url(), 'بازگشت به کارتابل' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'trophy', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( $hr_title ); ?></h2>
		<p class="pz-hr-sub"><?php echo esc_html( $hr_sub ); ?></p>

		<?php pz_hr_oly_msg(); ?>
		<?php pz_hr_oly_tabs( 'list' ); ?>

		<?php /* ── کارت‌های خلاصه ── */ ?>
		<div class="pzh-car-cards">
			<div class="pzh-car-card"><b><?php echo esc_html( pz_sv_fa_num( $stats['n'] ) ); ?></b>
				<span><?php echo $filtered ? 'ارزیابی این انتخاب' : 'کل ارزیابی‌ها'; ?></span></div>
			<div class="pzh-car-card ok"><b><?php echo esc_html( pz_sv_fa_num( $stats['sports'] ) ); ?></b>
				<span>رشتهٔ ورزشی</span></div>
			<div class="pzh-car-card wait"><b><?php echo esc_html( pz_sv_fa_num( $stats['provs'] ) ); ?></b>
				<span>استان شرکت‌کننده</span></div>
			<div class="pzh-car-card <?php echo $stats['n'] ? 'avg' : 'none'; ?>"><b><?php
				echo esc_html( $stats['n'] ? pz_sv_fa_num( number_format( $stats['avg'], 2 ) ) : '—' ); ?></b>
				<span>میانگین کل (از ۵)</span></div>
			<div class="pzh-car-card <?php echo $pstat && $pstat['n'] ? 'avg' : 'none'; ?>"><b><?php
				echo esc_html( $pstat && $pstat['n'] ? pz_sv_fa_num( number_format( $pstat['avg'], 2 ) ) : '—' ); ?></b>
				<span>میانگین استان</span></div>
		</div>

		<?php /* ── نوار فیلتر و جستجو ── */ ?>
		<form class="pzh-sv-sort pzh-car-find" method="get" action="<?php echo esc_url( pz_hr_page_url() ); ?>">
			<input type="hidden" name="view" value="oly">

			<label class="pzh-sv-search">جستجو
				<input type="search" name="q" value="<?php echo esc_attr( $a['q'] ); ?>"
				       placeholder="نام · کد ملی · استان · رشته · آی‌پی" autocomplete="off">
			</label>

			<label>استان
				<select name="prov" onchange="this.form.submit()">
					<option value="">همهٔ استان‌ها</option>
					<?php foreach ( $provs as $p ) : ?>
						<option value="<?php echo esc_attr( $p['prov_name'] ); ?>"
							<?php selected( $a['prov'], $p['prov_name'] ); ?>><?php
							echo esc_html( $p['prov_name'] . ' (' . pz_sv_fa_num( $p['n'] ) . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>نقش
				<select name="role" onchange="this.form.submit()">
					<option value="">همهٔ نقش‌ها</option>
					<?php foreach ( $roles as $rk => $rl ) : ?>
						<option value="<?php echo esc_attr( $rk ); ?>"
							<?php selected( $a['role'], $rk ); ?>><?php echo esc_html( $rl ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>رشته
				<select name="sport" onchange="var g=this.form.elements['group'];if(g){if(this.value!=='fitness'){g.value='';g.disabled=true;}else{g.disabled=false;}}this.form.submit()">
					<option value="">همهٔ رشته‌ها</option>
					<?php foreach ( $sports as $sk => $sl ) : ?>
						<option value="<?php echo esc_attr( $sk ); ?>"
							<?php selected( $a['sport'], $sk ); ?>><?php echo esc_html( $sl ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label id="pzh-oly-group-wrap" style="<?php echo $a['sport'] === 'fitness' ? '' : 'display:none'; ?>">گروه آمادگی جسمانی
				<select name="group" onchange="this.form.submit()" <?php echo $a['sport'] === 'fitness' ? '' : 'disabled'; ?>>
					<option value="">همهٔ گروه‌ها</option>
					<?php foreach ( $groups as $gk => $gl ) : ?>
						<option value="<?php echo (int) $gk; ?>"
							<?php selected( $a['group'], (int) $gk ); ?>><?php echo esc_html( $gl ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>مرتب‌سازی
				<select name="sort" onchange="this.form.submit()">
					<?php foreach ( $sorts as $k => $v ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"
							<?php selected( $a['sort'], $k ); ?>><?php echo esc_html( $v[0] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>تعداد در صفحه
				<select name="per" onchange="this.form.submit()">
					<?php foreach ( pz_hr_oly_per_choices() as $opt ) : ?>
						<option value="<?php echo (int) $opt; ?>"
							<?php selected( $res['per'], $opt ); ?>><?php
							echo esc_html( pz_sv_fa_num( $opt ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<button type="submit" class="pz-hr-minibtn"><?php
				echo pz_icon( 'search', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> جستجو</button>

			<?php if ( $filtered ) : ?>
				<a class="pz-hr-minibtn" href="<?php echo esc_url( $base ); ?>">پاک کردن</a>
			<?php endif; ?>
		</form>

		<?php /* ── ابزارها ── */ ?>
		<div class="pzh-car-tools">
			<a class="pz-hr-minibtn" href="<?php echo esc_url( pz_hr_oly_dl_url( 'xls', $keep ) ); ?>"><?php
				echo pz_icon( 'chart', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> خروجی اکسل</a>

			<?php if ( class_exists( 'ZipArchive' ) ) : ?>
				<a class="pz-hr-minibtn" href="<?php echo esc_url( pz_hr_oly_dl_url( 'zip', $keep ) ); ?>"
				   title="اکسل + CSV + خلاصهٔ هر رشته"><?php
					echo pz_icon( 'archive', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> دانلود فشرده</a>
			<?php endif; ?>
		</div>

		<?php if ( ! $rows ) : ?>
			<div class="pz-hr-rv-empty"><?php echo esc_html( $filtered
				? 'با این جستجو چیزی پیدا نشد.'
				: 'هنوز هیچ ارزیابی‌ای ثبت نشده است.' ); ?></div>
		<?php else : ?>

			<?php $pz_pg = [
				'base'  => pz_hr_page_url(),
				'keep'  => array_merge( $keep, [ 'view' => 'oly' ] ),
				'pg'    => $res['pg'], 'pages' => $res['pages'],
				'total' => $res['total'], 'per' => $res['per'], 'unit' => 'ارزیابی',
			]; ?>
			<?php pz_hr_pager( $pz_pg ); ?>

			<div class="pzh-car-wrap">
			<table class="pzh-car-table pzh-fac-tbl pzh-oly-list" data-rsz="oly-list">
				<thead><tr>
					<th style="width:46px">#</th>
					<?php
					$kp = array_merge( [ 'view' => 'oly' ], $keep );
					unset( $kp['sort'] );
					pz_hr_oly_th( 'نام و نام خانوادگی', 'name',  $kp, $a['sort'], [ 'name', 'namez' ] );
					pz_hr_oly_th( 'کد ملی',             'nid',   $kp, $a['sort'] );
					pz_hr_oly_th( 'استان',              'prov',  $kp, $a['sort'] );
					pz_hr_oly_th( 'نقش',                'role',  $kp, $a['sort'] );
					pz_hr_oly_th( 'رشته و گروه',         'sport', $kp, $a['sort'] );
					pz_hr_oly_th( 'اطلاع‌رسانی',         'q1',    $kp, $a['sort'] );
					pz_hr_oly_th( 'آی‌پی',               'ip',    $kp, $a['sort'] );
					pz_hr_oly_th( 'میانگین',            'best',  $kp, $a['sort'], [ 'best', 'worst' ] );
					?>
					<th style="width:150px">کارها</th>
				</tr></thead>
				<tbody>
				<?php $i = ( $res['pg'] - 1 ) * $res['per'];
				foreach ( $rows as $r ) :
					$i++;
					$slbl = pz_oly_sport_label( $r['sport_name'], (int) $r['sport_group'] );
					?>
					<tr>
						<td><?php echo esc_html( pz_sv_fa_num( $i ) ); ?></td>
						<td><b><?php echo esc_html( $r['full_name'] ?: '—' ); ?></b></td>
						<td dir="ltr" style="white-space:nowrap"><?php echo esc_html( $r['nid'] ); ?></td>
						<td><?php echo esc_html( $r['prov_name'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $r['role_name'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $slbl ); ?></td>
						<td><?php echo esc_html( $r['q1'] ?: '—' ); ?></td>
						<td dir="ltr" style="white-space:nowrap;font-size:12px"><?php
							echo esc_html( $r['ip'] !== '' ? $r['ip'] : '—' ); ?></td>
						<td class="pzh-fac-score"><?php echo function_exists( 'pz_hr_fac_stars_html' )
							? pz_hr_fac_stars_html( (float) $r['avg_score'] )
							: esc_html( pz_sv_fa_num( number_format( (float) $r['avg_score'], 2 ) ) . ' ★' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
						<td>
							<a class="pz-hr-minibtn sm" href="<?php echo esc_url( add_query_arg(
								array_merge( $keep, [ 'view' => 'oly', 'oid' => (int) $r['id'] ] ),
								pz_hr_page_url() ) ); ?>">جزئیات</a>

							<form method="post" class="pz-hr-inline"
							      onsubmit="return confirm('<?php echo esc_js( sprintf(
							      	'ارزیابی «%s» حذف شود؟\n\n♻️ تا %d روز از سطل بازیافت قابل برگرداندن است.',
							      	$r['full_name'] ?: $r['nid'], PZ_OLY_TRASH_DAYS ) ); ?>');">
								<?php pz_nonce_field( 'pz_oly_del_' . (int) $r['id'], 'pz_oly_nonce' ); ?>
								<button type="submit" name="pz_oly_del" value="<?php echo (int) $r['id']; ?>"
								        class="pz-hr-minibtn sm danger">حذف</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>

			<?php pz_hr_pager( $pz_pg ); ?>

		<?php endif; ?>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۷) پروندهٔ یک ارزیابی (?view=oly&oid=ID)
 * ═══════════════════════════════════════════════════ */

function pz_hr_view_oly_one( $id ) {

	global $wpdb;

	$back = add_query_arg( 'view', 'oly', pz_hr_page_url() );
	$row  = null;

	if ( pz_oly_table_exists( 'eval' ) ) {
		$t   = pz_oly_table( 'eval' );
		$row = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$t} WHERE id = %d", (int) $id
		), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	if ( ! $row ) {
		?>
		<a class="pz-hr-crumb" href="<?php echo esc_url( $back ); ?>">
			<?php echo pz_icon( 'list', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به فهرست ارزیابی‌ها</a>
		<div class="pz-hr-card reveal"><h2>پیدا نشد</h2>
			<p class="pz-hr-sub">این ارزیابی وجود ندارد.</p></div>
		<?php
		return;
	}

	$is_v2  = (int) ( $row['survey_version'] ?? 1 ) >= 2;
	$qs     = $is_v2 ? pz_oly_questions_v2() : pz_oly_questions( (string) ( $row['role_key'] ?? 'player' ), (string) ( $row['prov_name'] ?? '' ) );
	$labels = pz_oly_star_labels();
	$slbl   = pz_oly_sport_label( $row['sport_name'], (int) $row['sport_group'] );
	?>
	<a class="pz-hr-crumb" href="<?php echo esc_url( $back ); ?>">
		<?php echo pz_icon( 'list', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به فهرست ارزیابی‌ها</a>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'trophy', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( $row['full_name'] ?: 'ارزیابی المپیاد بانوان' ); ?></h2>
		<p class="pz-hr-sub">
			استان: <b><?php echo esc_html( $row['prov_name'] ?: '—' ); ?></b> ·
			نقش: <b><?php echo esc_html( $row['role_name'] ?: '—' ); ?></b> ·
			رشته: <b><?php echo esc_html( $slbl ); ?></b>
			<?php if ( ! empty( $row['ip'] ) ) : ?>
				· آی‌پی: <b dir="ltr"><?php echo esc_html( $row['ip'] ); ?></b>
			<?php endif; ?>
		</p>

		<h3 class="pzh-sv-h3">شناسنامهٔ این ارزیابی</h3>
		<div class="pz-hr-rv-tw">
		<table class="pz-hr-rv-table pzfac-id">
			<tbody>
			<?php
			$pz_rows = [
				'شمارهٔ ارزیابی'     => pz_sv_fa_num( (int) $row['id'] ),
				'نام و نام خانوادگی' => $row['full_name'] ?: 'نامشخص',
				'کد ملی'            => $row['nid'] ?: '—',
				'شمارهٔ همراه'       => $row['mobile'] ?: '—',
				'محل خدمت'          => $row['unit'] ?: '—',
				'استان'             => $row['prov_name'] ?: '—',
				'نقش در المپیاد'     => $row['role_name'] ?: '—',
				'رشتهٔ ورزشی'        => $row['sport_name'] ?: '—',
				'گروه آمادگی جسمانی' => (int) $row['sport_group'] ? 'گروه ' . pz_sv_fa_num( (int) $row['sport_group'] ) : '—',
				'میانگین امتیاز'    => pz_sv_fa_num( number_format( (float) $row['avg_score'], 2 ) ) . ' از ۵',
				'زمان ثبت'          => pz_sv_fa_num( pz_oly_jalali( $row['created_at'] ) . ' — ' . mb_substr( (string) $row['created_at'], 11, 5 ) ),
				'آی‌پی ثبت‌کننده'    => $row['ip'] ?: '—',
			];
			foreach ( $pz_rows as $pz_k => $pz_v ) :
				$pz_ltr = in_array( $pz_k, [ 'کد ملی', 'شمارهٔ همراه', 'آی‌پی ثبت‌کننده' ], true );
				?>
				<tr>
					<td style="width:190px"><?php echo esc_html( $pz_k ); ?></td>
					<td<?php echo $pz_ltr ? ' dir="ltr" class="mono"' : ''; ?>><b><?php
						echo esc_html( (string) $pz_v ); ?></b></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>

		<h3 class="pzh-sv-h3">پاسخ به پرسش‌ها</h3>
		<div class="pz-hr-rv-tw">
		<table class="pz-hr-rv-table">
			<thead><tr><th style="width:52px">#</th><th>پرسش</th><th style="width:220px">پاسخ</th></tr></thead>
			<tbody>
			<?php $i = 0; foreach ( $qs as $k => $q ) : $i++;
				$type = $q[1];
				?>
				<tr>
					<td><?php echo esc_html( pz_sv_fa_num( $i ) ); ?></td>
					<td><?php echo esc_html( $q[0] ); ?></td>
					<td><?php
						if ( $type === 'stars' ) {
							$v = (int) ( $row[ $is_v2 ? 'v2_' . $k : $k ] ?? 0 );
							echo function_exists( 'pz_hr_fac_stars_html' )
								? pz_hr_fac_stars_html( (float) $v ) // phpcs:ignore WordPress.Security.EscapeOutput
								: '<b>' . esc_html( pz_sv_fa_num( $v ) . ' ★' ) . '</b>';
							if ( ! empty( $labels[ $v ] ) ) {
								echo ' <span class="pz-hr-dim">' . esc_html( $labels[ $v ] ) . '</span>';
							}
						} elseif ( $type === 'checks' && $is_v2 ) {
							$choices = (array) json_decode( (string) ( $row['v2_q10_multi'] ?? '' ), true );
							echo '<b>' . esc_html( $choices ? implode( '، ', $choices ) : '—' ) . '</b>';
						} elseif ( $type === 'text' && $is_v2 ) {
							echo nl2br( esc_html( (string) ( $row[ 'v2_' . $k ] ?? '' ) ?: '—' ) );
						} elseif ( $type === 'tourism' ) {
							$att = (string) ( $row['q10_att'] ?? '' );
							$v10 = (int) ( $row['q10'] ?? 0 );
							echo '<b>' . esc_html( $att ?: '—' ) . '</b>';
							if ( $att === 'شرکت کردم' && $v10 >= 1 ) {
								echo '<br>';
								echo function_exists( 'pz_hr_fac_stars_html' )
									? pz_hr_fac_stars_html( (float) $v10 ) // phpcs:ignore WordPress.Security.EscapeOutput
									: '<b>' . esc_html( pz_sv_fa_num( $v10 ) . ' ★' ) . '</b>';
							}
						} else {
							echo '<b>' . esc_html( (string) ( $row[ $k ] !== '' ? $row[ $k ] : '—' ) ) . '</b>';
						}
					?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $is_v2 && trim( (string) $row['note'] ) !== '' ) : ?>
				<tr>
					<td><?php echo esc_html( pz_sv_fa_num( $i + 1 ) ); ?></td>
					<td>پیشنهادها و انتقادات</td>
					<td><?php echo esc_html( $row['note'] ); ?></td>
				</tr>
			<?php endif; ?>
			</tbody>
		</table>
		</div>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۸) 📊 آمار تفصیلی (?view=oly&t=stats) — دقیقاً مثل نظرسنجی اماکن
 * ═══════════════════════════════════════════════════ */

function pz_hr_oly_matrix( $f = [] ) {

	global $wpdb;

	$qs  = pz_oly_questions_v2();
	$out = [];

	foreach ( $qs as $k => $q ) {
		$buckets = [];
		$type    = $q[1];

		if ( $type === 'stars' ) {
			for ( $s = 5; $s >= 1; $s-- ) $buckets[ (string) $s ] = [];
		} elseif ( $type === 'yesno' ) {
			$buckets['بله'] = [];
			$buckets['خیر'] = [];
		} elseif ( $type === 'tourism' ) {
			for ( $s = 5; $s >= 1; $s-- ) $buckets[ (string) $s ] = [];
			$buckets['در این برنامه‌ها شرکت نکردم'] = [];
		} elseif ( $type === 'checks' ) {
			foreach ( (array) $q[2] as $opt ) $buckets[ $opt ] = [];
		} elseif ( $type === 'text' ) {
			$buckets['پاسخ متنی'] = [];
		}

		$out[ $k ] = [
			'text'    => $q[0],
			'type'    => $type,
			'n'       => 0,
			'n_star'  => 0,
			'sum'     => 0,
			'avg'     => 0,
			'buckets' => $buckets,
		];
	}

	if ( ! pz_oly_table_exists( 'eval' ) ) return $out;

	$t     = pz_oly_table( 'eval' );
	$where = [ 'survey_version = 2' ];
	$args  = [];

	if ( ! empty( $f['prov'] ) ) {
		$where[] = 'prov_name = %s';
		$args[]  = (string) $f['prov'];
	}
	if ( ! empty( $f['role'] ) ) {
		$where[] = 'role_key = %s';
		$args[]  = sanitize_key( (string) $f['role'] );
	}
	if ( ! empty( $f['sport'] ) ) {
		$where[] = 'sport_key = %s';
		$args[]  = sanitize_key( (string) $f['sport'] );
	}
	if ( ! empty( $f['group'] ) ) {
		$where[] = 'sport_group = %d';
		$args[]  = absint( $f['group'] );
	}

	$w    = implode( ' AND ', $where );
	$sql  = "SELECT * FROM {$t} WHERE {$w} ORDER BY created_at DESC";
	$rows = (array) ( $args
		? $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A ) // phpcs:ignore WordPress.DB.PreparedSQL
		: $wpdb->get_results( $sql, ARRAY_A ) );                       // phpcs:ignore WordPress.DB.PreparedSQL

	foreach ( $rows as $r ) {
		if ( (int) ( $r['survey_version'] ?? 1 ) < 2 ) continue;

		$person = [
			'id'    => (int) $r['id'],
			'name'  => (string) $r['full_name'],
			'nid'   => (string) $r['nid'],
			'mobile'=> (string) $r['mobile'],
			'prov'  => (string) $r['prov_name'],
			'role'  => (string) $r['role_name'],
			'sport' => pz_oly_sport_label( $r['sport_name'], (int) $r['sport_group'] ),
			'ip'    => (string) ( $r['ip'] ?? '' ),
			'date'  => (string) $r['created_at'],
		];

		foreach ( $qs as $k => $q ) {
			$type = $q[1];

			if ( $type === 'stars' ) {
				$v = (int) ( $r[ 'v2_' . $k ] ?? 0 );
				if ( $v < 1 || $v > 5 ) continue;
				$out[ $k ]['sum']    += $v;
				$out[ $k ]['n_star'] += 1;
				$out[ $k ]['n']      += 1;
				$out[ $k ]['buckets'][ (string) $v ][] = $person;

			} elseif ( $type === 'yesno' ) {
				$v = trim( (string) ( $r[ $k ] ?? '' ) );
				if ( $v === '' ) continue;
				if ( ! isset( $out[ $k ]['buckets'][ $v ] ) ) $out[ $k ]['buckets'][ $v ] = [];
				$out[ $k ]['buckets'][ $v ][] = $person;
				$out[ $k ]['n']++;

			} elseif ( $type === 'tourism' ) {
				$att = trim( (string) ( $r['q10_att'] ?? '' ) );
				$v10 = (int) ( $r['q10'] ?? 0 );
				if ( $att === 'شرکت کردم' && $v10 >= 1 && $v10 <= 5 ) {
					$out[ $k ]['sum']    += $v10;
					$out[ $k ]['n_star'] += 1;
					$out[ $k ]['n']      += 1;
					$out[ $k ]['buckets'][ (string) $v10 ][] = $person;
				} elseif ( $att !== '' ) {
					$out[ $k ]['n'] += 1;
					$out[ $k ]['buckets']['در این برنامه‌ها شرکت نکردم'][] = $person;
				}

			} elseif ( $type === 'checks' ) {
				$raw = (array) json_decode( (string) ( $r['v2_q10_multi'] ?? '' ), true );
				if ( ! $raw ) continue;
				$parts = $raw;
				$out[ $k ]['n']++;
				foreach ( $parts as $pt ) {
					if ( $pt === '' ) continue;
					if ( ! isset( $out[ $k ]['buckets'][ $pt ] ) ) {
						$out[ $k ]['buckets'][ $pt ] = [];
					}
					$out[ $k ]['buckets'][ $pt ][] = $person;
				}
			}
			elseif ( $type === 'text' ) {
				$value = trim( (string) ( $r[ 'v2_' . $k ] ?? '' ) );
				if ( $value === '' ) continue;
				$out[ $k ]['n']++;
				$out[ $k ]['buckets']['پاسخ متنی'][] = $person;
			}
		}
	}

	foreach ( $out as $k => $q ) {
		if ( in_array( $q['type'], [ 'stars', 'tourism' ], true ) && $q['n_star'] ) {
			$out[ $k ]['avg'] = round( $q['sum'] / $q['n_star'], 2 );
		}
	}

	return $out;
}

function pz_hr_view_oly_stats() {

	// phpcs:ignore WordPress.Security.NonceVerification
	$g = wp_unslash( $_GET );
	$sp_f = sanitize_key( $g['sport'] ?? '' );
	$f = [
		'prov'  => sanitize_text_field( $g['prov'] ?? '' ),
		'role'  => sanitize_key( $g['role'] ?? '' ),
		'sport' => $sp_f,
		'group' => $sp_f === 'fitness' ? absint( $g['group'] ?? 0 ) : 0,
	];

	$m      = pz_hr_oly_matrix( $f );
	$labels = pz_oly_star_labels();
	$stats  = pz_hr_oly_stats( $f );
	$provs  = pz_hr_oly_provs_used();
	$roles  = pz_oly_roles();
	$sports = pz_oly_sports();
	$groups = pz_oly_groups();
	$base   = add_query_arg( [ 'view' => 'oly', 't' => 'stats' ], pz_hr_page_url() );
	$filtered = ( $f['prov'] !== '' || $f['role'] !== '' || $f['sport'] !== '' || $f['group'] );
	?>

	<?php echo function_exists( 'pz_hr_svc_back_link' )
		? pz_hr_svc_back_link()
		: pz_back_link( pz_hr_page_url(), 'بازگشت به کارتابل' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'trend', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			آمار تفصیلی نظرسنجی دومین المپیاد بانوان</h2>
		<p class="pz-hr-sub">آمار بر اساس پرسش‌نامهٔ جاری است؛ پاسخ‌های نسخهٔ قدیمی حفظ شده‌اند و در فهرست ارزیابی‌ها قابل مشاهده‌اند.</p>

		<?php pz_hr_oly_msg(); ?>
		<?php pz_hr_oly_tabs( 'stats' ); ?>

		<div class="pzh-car-cards">
			<div class="pzh-car-card"><b><?php echo esc_html( pz_sv_fa_num( $stats['n'] ) ); ?></b>
				<span><?php echo $filtered ? 'ارزیابی این انتخاب' : 'کل ارزیابی‌ها'; ?></span></div>
			<div class="pzh-car-card ok"><b><?php echo esc_html( pz_sv_fa_num( $stats['sports'] ) ); ?></b>
				<span>رشتهٔ ورزشی</span></div>
			<div class="pzh-car-card wait"><b><?php echo esc_html( pz_sv_fa_num( $stats['provs'] ) ); ?></b>
				<span>استان شرکت‌کننده</span></div>
			<div class="pzh-car-card <?php echo $stats['n'] ? 'avg' : 'none'; ?>"><b><?php
				echo esc_html( $stats['n'] ? pz_sv_fa_num( number_format( $stats['avg'], 2 ) ) : '—' ); ?></b>
				<span>میانگین امتیاز (از ۵)</span></div>
		</div>

		<form class="pzh-sv-sort pzh-car-find no-print" method="get"
		      action="<?php echo esc_url( pz_hr_page_url() ); ?>">
			<input type="hidden" name="view" value="oly">
			<input type="hidden" name="t" value="stats">

			<label>استان
				<select name="prov" onchange="this.form.submit()">
					<option value="">همهٔ استان‌ها</option>
					<?php foreach ( $provs as $p ) : ?>
						<option value="<?php echo esc_attr( $p['prov_name'] ); ?>"
							<?php selected( $f['prov'], $p['prov_name'] ); ?>><?php
							echo esc_html( $p['prov_name'] . ' (' . pz_sv_fa_num( $p['n'] ) . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>نقش
				<select name="role" onchange="this.form.submit()">
					<option value="">همهٔ نقش‌ها</option>
					<?php foreach ( $roles as $rk => $rl ) : ?>
						<option value="<?php echo esc_attr( $rk ); ?>"
							<?php selected( $f['role'], $rk ); ?>><?php echo esc_html( $rl ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>رشته
				<select name="sport" onchange="var g=this.form.elements['group'];if(g){if(this.value!=='fitness'){g.value='';g.disabled=true;}else{g.disabled=false;}}this.form.submit()">
					<option value="">همهٔ رشته‌ها</option>
					<?php foreach ( $sports as $sk => $sl ) : ?>
						<option value="<?php echo esc_attr( $sk ); ?>"
							<?php selected( $f['sport'], $sk ); ?>><?php echo esc_html( $sl ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label id="pzh-oly-stats-group-wrap" style="<?php echo $f['sport'] === 'fitness' ? '' : 'display:none'; ?>">گروه آمادگی جسمانی
				<select name="group" onchange="this.form.submit()" <?php echo $f['sport'] === 'fitness' ? '' : 'disabled'; ?>>
					<option value="">همهٔ گروه‌ها</option>
					<?php foreach ( $groups as $gk => $gl ) : ?>
						<option value="<?php echo (int) $gk; ?>"
							<?php selected( $f['group'], (int) $gk ); ?>><?php echo esc_html( $gl ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<?php if ( $filtered ) : ?>
				<a class="pz-hr-minibtn" href="<?php echo esc_url( $base ); ?>">پاک کردن فیلتر</a>
			<?php endif; ?>

			<button type="button" class="pz-hr-minibtn" id="pzhOlyAll"
			        data-state="closed">باز کردن همهٔ جزئیات</button>
			<button type="button" class="pz-hr-minibtn" onclick="window.print()">🖨 چاپ</button>
		</form>

		<?php if ( ! $stats['n'] ) : ?>
			<p class="pz-hr-empty">هنوز هیچ ارزیابی‌ای با این فیلتر ثبت نشده است.</p>
		<?php else : ?>

			<?php $qn = 0; $axis_titles = pz_oly_v2_sections(); foreach ( $m as $qk => $q ) : $qn++; if ( isset( $axis_titles[ $qn ] ) ) echo '<h3 class="pzi-section-title">' . esc_html( $axis_titles[ $qn ] ) . '</h3>'; ?>
			<?php $is_star_q = in_array( $q['type'], [ 'stars', 'tourism' ], true );
				$cls = 'none';
				if ( $is_star_q && $q['n_star'] ) {
					$cls = $q['avg'] >= 4 ? 'ok' : ( $q['avg'] >= 3 ? 'wait' : 'bad' );
				}
				?>
				<div class="pzh-sv-q">
					<div class="pzh-sv-q-h">
						<span class="pzh-sv-q-n"><?php echo esc_html( pz_sv_fa_num( $qn ) ); ?></span>
						<b><?php echo esc_html( $q['text'] ); ?></b>
						<span class="pzh-sv-q-avg <?php echo esc_attr( $cls ); ?>">
							<?php if ( $is_star_q && $q['n_star'] ) : ?>
								<?php echo esc_html( pz_sv_fa_num( number_format( $q['avg'], 2 ) ) ); ?> ★
							<?php else : ?>
								<?php echo esc_html( pz_sv_fa_num( $q['n'] ) ); ?> پاسخ
							<?php endif; ?>
						</span>
					</div>

					<div class="pzh-sv-tbl">
					<table>
						<thead><tr>
							<th style="width:240px">پاسخ</th>
							<th style="width:80px">تعداد</th>
							<th style="width:90px">درصد</th>
							<th>نمودار</th>
							<th style="width:120px" class="no-print">جزئیات</th>
						</tr></thead>
						<tbody>
						<?php foreach ( $q['buckets'] as $val => $people ) :
							$c   = count( $people );
							$pct = $q['n'] ? (int) round( $c / $q['n'] * 100 ) : 0;
							$rid = 'pzod-' . esc_attr( $qk ) . '-' . md5( (string) $val );
							$sv  = ( is_numeric( $val ) && (int) $val >= 1 && (int) $val <= 5 ) ? (int) $val : 0;
							?>
							<tr>
								<td>
									<?php if ( $sv ) : ?>
										<b><?php echo esc_html( pz_sv_fa_num( $sv ) ); ?> ★</b>
										<?php if ( ! empty( $labels[ $sv ] ) ) : ?>
											<span class="pz-hr-dim sm"><?php echo esc_html( $labels[ $sv ] ); ?></span>
										<?php endif; ?>
									<?php else : ?>
										<b><?php echo esc_html( $val ); ?></b>
									<?php endif; ?>
								</td>
								<td><b><?php echo esc_html( pz_sv_fa_num( $c ) ); ?></b></td>
								<td><?php echo esc_html( pz_sv_fa_num( $pct ) ); ?>٪</td>
								<td>
									<div class="pzh-sv-meter s<?php echo esc_attr( (string) ( $sv ?: 3 ) ); ?>">
										<i style="width:<?php echo esc_attr( (string) $pct ); ?>%"></i>
									</div>
								</td>
								<td class="no-print">
									<?php if ( $c ) : ?>
										<button type="button" class="pz-hr-minibtn pzh-sv-toggle"
										        data-target="<?php echo esc_attr( $rid ); ?>"
										        aria-expanded="false"
										        aria-controls="<?php echo esc_attr( $rid ); ?>">
											مشاهده (<?php echo esc_html( (string) $c ); ?>)
										</button>
									<?php else : ?>
										<span class="pz-hr-dim">—</span>
									<?php endif; ?>
								</td>
							</tr>

							<?php if ( $c ) : ?>
								<tr id="<?php echo esc_attr( $rid ); ?>" class="pzh-sv-detail" hidden>
									<td colspan="5">
										<div class="pzh-sv-detail-h">
											<?php if ( $sv ) : ?>
												افرادی که <b><?php echo esc_html( pz_sv_fa_num( $sv ) ); ?> ستاره</b>
												<?php if ( ! empty( $labels[ $sv ] ) ) : ?>
													(<?php echo esc_html( $labels[ $sv ] ); ?>)
												<?php endif; ?>
												داده‌اند
											<?php else : ?>
												افرادی که گزینهٔ <b><?php echo esc_html( $val ); ?></b> را انتخاب کرده‌اند
											<?php endif; ?>
											— <?php echo esc_html( pz_sv_fa_num( $c ) ); ?> نفر
										</div>

										<div class="pzh-sv-tbl inner">
										<table>
											<thead><tr>
												<th style="width:42px">#</th>
												<th>نام و نام خانوادگی</th>
												<th style="width:115px">کد ملی</th>
												<th style="width:120px">شمارهٔ تماس</th>
												<th>استان · نقش · رشته</th>
												<th style="width:120px">آی‌پی</th>
												<th style="width:115px">تاریخ ثبت</th>
												<th style="width:86px" class="no-print">پرونده</th>
											</tr></thead>
											<tbody>
											<?php foreach ( $people as $pi => $pp ) : ?>
												<tr>
													<td><?php echo esc_html( pz_sv_fa_num( $pi + 1 ) ); ?></td>
													<td><b><?php echo esc_html( $pp['name'] ?: 'نامشخص' ); ?></b></td>
													<td dir="ltr" class="mono"><?php echo esc_html( $pp['nid'] ?: '—' ); ?></td>
													<td dir="ltr" class="mono"><?php echo esc_html( $pp['mobile'] ?: '—' ); ?></td>
													<td><?php echo esc_html( $pp['prov'] . ' · ' . $pp['role'] . ' · ' . $pp['sport'] ); ?></td>
													<td dir="ltr" class="mono" style="font-size:12px"><?php echo esc_html( $pp['ip'] ?: '—' ); ?></td>
													<td dir="ltr" class="mono"><?php echo esc_html( pz_oly_jalali( $pp['date'] ) ); ?></td>
													<td class="no-print">
														<a class="pz-hr-minibtn sm" href="<?php
															echo esc_url( add_query_arg(
																[ 'view' => 'oly', 'oid' => $pp['id'] ],
																pz_hr_page_url() ) ); ?>">جزئیات</a>
													</td>
												</tr>
											<?php endforeach; ?>
											</tbody>
										</table>
										</div>
									</td>
								</tr>
							<?php endif; ?>
						<?php endforeach; ?>
						</tbody>
					</table>
					</div>
				</div>
			<?php endforeach; ?>

		<?php endif; ?>
	</div>

	<script>
	(function(){
		var btns = document.querySelectorAll('.pzh-sv-toggle');
		if (!btns.length) return;

		function pzOlySetOpen(btn, open){
			var row = document.getElementById(btn.dataset.target);
			if (!row) return;
			row.hidden = !open;
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			btn.classList.toggle('on', open);
			var n = btn.textContent.replace(/[^\d]/g, '');
			btn.textContent = (open ? 'بستن' : 'مشاهده') + ' (' + n + ')';
		}

		btns.forEach(function(b){
			b.addEventListener('click', function(){
				pzOlySetOpen(b, b.getAttribute('aria-expanded') !== 'true');
			});
		});

		var all = document.getElementById('pzhOlyAll');
		if (all) {
			all.addEventListener('click', function(){
				var open = all.dataset.state !== 'open';
				btns.forEach(function(b){ pzOlySetOpen(b, open); });
				all.dataset.state = open ? 'open' : 'closed';
				all.textContent = open ? 'بستن همهٔ جزئیات' : 'باز کردن همهٔ جزئیات';
			});
		}
	})();
	</script>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۹) ♻️ سطل بازیافت (?view=oly&t=trash)
 * ═══════════════════════════════════════════════════ */

function pz_hr_view_oly_trash() {

	$rows = function_exists( 'pz_oly_trash_rows' ) ? pz_oly_trash_rows() : [];
	?>
	<?php echo pz_back_link( add_query_arg( 'view', 'oly', pz_hr_page_url() ), 'بازگشت به نظرسنجی المپیاد بانوان' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'clock', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			سطل بازیافت ارزیابی‌های المپیاد بانوان</h2>
		<p class="pz-hr-sub">ارزیابی‌های حذف‌شده تا
			<b><?php echo esc_html( pz_sv_fa_num( PZ_OLY_TRASH_DAYS ) ); ?> روز</b>
			اینجا می‌مانند و قابل برگرداندن‌اند.</p>

		<?php pz_hr_oly_msg(); ?>
		<?php pz_hr_oly_tabs( 'trash' ); ?>

		<?php if ( ! $rows ) : ?>
			<div class="pz-hr-rv-empty">سطل خالی است — چیزی حذف نشده.</div>
		<?php else : ?>
			<div class="pz-hr-rv-tw">
			<table class="pz-hr-rv-table">
				<thead><tr>
					<th style="width:46px">#</th>
					<th>نام و نام خانوادگی</th>
					<th>رشته و گروه</th>
					<th>استان</th>
					<th>حذف‌کننده</th>
					<th>زمان حذف</th>
					<th>وضعیت</th>
					<th style="width:120px">کار</th>
				</tr></thead>
				<tbody>
				<?php $i = 0; foreach ( $rows as $r ) : $i++;
					$left = pz_oly_trash_days_left( $r['deleted_at'] );
					$done = ! empty( $r['restored_at'] );
					?>
					<tr>
						<td><?php echo esc_html( pz_sv_fa_num( $i ) ); ?></td>
						<td><b><?php echo esc_html( $r['full_name'] ?: $r['nid'] ); ?></b></td>
						<td><?php echo esc_html( $r['sport_name'] ); ?></td>
						<td><?php echo esc_html( $r['prov_name'] ); ?></td>
						<td><?php echo esc_html( $r['deleted_by'] ?: '—' ); ?></td>
						<td><?php echo esc_html( pz_sv_fa_num( pz_oly_jalali( $r['deleted_at'] ) ) ); ?></td>
						<td><?php echo esc_html( $done
							? '✔ برگردانده شده'
							: pz_sv_fa_num( $left ) . ' روز مانده' ); ?></td>
						<td>
							<?php if ( ! $done ) : ?>
								<form method="post" class="pz-hr-inline">
									<?php pz_nonce_field( 'pz_oly_undel_' . (int) $r['id'], 'pz_oly_nonce' ); ?>
									<button type="submit" name="pz_oly_undel"
									        value="<?php echo (int) $r['id']; ?>"
									        class="pz-hr-minibtn sm">برگرداندن</button>
								</form>
							<?php else : ?>
								<span class="pz-hr-dim">—</span>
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
