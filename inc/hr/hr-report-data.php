<?php
/**
 * ⚠️ نسخه ۳.۵.۰ — این فایل از hr-reports.php جدا شد چون
 *    باید در صفحهٔ عمومی refahyar.example.ir/hr/ هم در دسترس باشد،
 *    نه فقط در پیشخوان وردپرس.
 *
 * سامانه ارزیابی عملکرد — دادهٔ گزارش‌ها (مشترک)
 *
 * بند ۶ نامهٔ ۵۰۰/۰۵/۱۷۶۹:
 *   «قابلیت تهیه گزارش‌های مدیریتی شامل نتایج ارزیابی، نقاط قوت،
 *    زمینه‌های بهبود و تحلیل عملکرد واحدها»
 *
 * بند ۷ نامه:
 *   «امکان استخراج گزارش‌های آماری جهت استفاده در تصمیمات منابع
 *    انسانی شامل آموزش، ارتقا، جانشینی، تشویق و برنامه‌ریزی نیروی انسانی»
 *
 * ⚠️ فقط خواندن — هیچ داده‌ای نوشته یا پاک نمی‌شود.
 *
 * دسترسی (تصمیم کارفرما):
 *   · مدیرعامل      → همهٔ سازمان بدون استثنا
 *   · منابع انسانی  → همهٔ سازمان به‌جز مدیرعامل
 *   · سرپرست        → فقط زیرمجموعهٔ مستقیم خودش
 *   · کارمند        → دسترسی ندارد
 *
 * چهار زبانه:
 *   ۱ 📊 خلاصه      — آمار کلی · توزیع سطوح · پیشرفت
 *   ۲ 🏢 واحدها     — رتبه‌بندی و مقایسهٔ واحدها
 *   ۳ 👥 افراد      — فهرست کامل با فیلتر و مرتب‌سازی
 *   ۴ 💡 تحلیل      — نقاط قوت · زمینه‌های بهبود · پیشنهادها
 *
 * @package RefahYar
 * @since   3.5.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  دسترسی
 * ═══════════════════════════════════════════════════ */

/**
 * کد ملی کسانی که کاربر فعلی مجاز است در گزارش ببیند
 *
 * ⚠️ در پیشخوان وردپرس، کاربر سامانهٔ ارزیابی وارد نشده است.
 *    پس مدیر وردپرس (manage_options) همهٔ سازمان را می‌بیند،
 *    ولی محافظت مدیرعامل همچنان اعمال می‌شود اگر تنظیمش روشن باشد.
 *
 * @since 3.4.0
 * @param string $force_nid برای تست — کد ملی مشاهده‌گر
 * @return array|null  null = همه · آرایه = فقط این کدهای ملی
 */
function pz_hr_report_scope( $force_nid = '' ) {

	/* اگر کاربر سامانه وارد باشد (صفحهٔ عمومی) */
	$me = function_exists( 'pz_hr_current' ) ? pz_hr_current() : null;

	if ( $force_nid !== '' && function_exists( 'pz_hr_staff' ) ) {
		$me = pz_hr_staff( $force_nid );
	}

	/* مدیر وردپرس بدون نشست سامانه → همه */
	if ( ! $me ) {
		return null;
	}

	$role = $me['role'] ?? 'staff';

	/* 👑 مدیرعامل — همه بدون استثنا */
	if ( $role === 'ceo' ) {
		return null;
	}

	/* 🛡 منابع انسانی — همه به‌جز مدیرعامل */
	if ( $role === 'hr' ) {
		return null;   /* فیلتر مدیرعامل جداگانه اعمال می‌شود */
	}

	/* 👔 سرپرست — فقط زیرمجموعهٔ مستقیم + خودش */
	if ( $role === 'manager' ) {
		$out = [ $me['nid'] ];
		if ( function_exists( 'pz_hr_visible_staff' ) ) {
			foreach ( pz_hr_visible_staff( $me['nid'] ) as $s ) {
				$out[] = $s['nid'];
			}
		}
		return array_values( array_unique( $out ) );
	}

	/* کارمند — فقط خودش */
	return [ $me['nid'] ];
}


/**
 * آیا مدیرعامل باید از گزارش حذف شود؟
 *
 * @since 3.4.0
 */
function pz_hr_report_hide_ceo() {

	$me = function_exists( 'pz_hr_current' ) ? pz_hr_current() : null;

	/* مدیرعامل خودش همه را می‌بیند */
	if ( $me && ( $me['role'] ?? '' ) === 'ceo' ) {
		return false;
	}

	/* بقیه — طبق تنظیم */
	return function_exists( 'pz_hr_opt' ) && (bool) pz_hr_opt( 'ceo_hidden' );
}


/* ═══════════════════════════════════════════════════
 *  خواندن داده
 * ═══════════════════════════════════════════════════ */

/**
 * ردیف‌های گزارش — یک ردیف برای هر کارمند
 *
 * @since 3.4.0
 * @param int   $pid دوره
 * @param array $a   فیلترها: unit · grade · kind
 * @return array
 */
function pz_hr_report_rows( $pid, $a = [] ) {
	global $wpdb;

	$a = wp_parse_args( $a, [
		'unit'  => '',
		'grade' => '',
		'kind'  => 'manager',   /* manager | self | both */
		'sort'  => 'percent',
	] );

	if ( ! pz_hr_table_exists( 'evals' ) || ! pz_hr_table_exists( 'staff' ) ) {
		return [];
	}

	$pid   = (int) $pid;
	$ev    = pz_hr_table( 'evals' );
	$st    = pz_hr_table( 'staff' );
	$scope = pz_hr_report_scope();

	/* شرط‌های کارمند */
	$where = [ 's.active = 1' ];
	$args  = [];

	if ( $a['unit'] !== '' ) {
		$where[] = 's.unit = %s';
		$args[]  = $a['unit'];
	}

	if ( is_array( $scope ) ) {
		if ( ! $scope ) return [];
		$ph      = implode( ',', array_fill( 0, count( $scope ), '%s' ) );
		$where[] = "s.nid IN ({$ph})";
		$args    = array_merge( $args, $scope );
	}

	if ( pz_hr_report_hide_ceo() ) {
		$where[] = "s.role <> 'ceo'";
	}

	$w = implode( ' AND ', $where );

	$sql = "SELECT s.nid, s.first_name, s.last_name, s.unit, s.post,
	               s.role, s.manager_nid,
	               MAX( CASE WHEN e.kind = 'manager' THEN e.percent END )     AS mgr_pct,
	               MAX( CASE WHEN e.kind = 'manager' THEN e.status  END )     AS mgr_st,
	               MAX( CASE WHEN e.kind = 'manager' THEN e.rater_nid END )   AS mgr_rater,
	               MAX( CASE WHEN e.kind = 'self'    THEN e.percent END )     AS self_pct,
	               MAX( CASE WHEN e.kind = 'self'    THEN e.status  END )     AS self_st
	          FROM {$st} s
	          LEFT JOIN {$ev} e
	                 ON e.staff_nid = s.nid AND e.period_id = %d
	         WHERE {$w}
	         GROUP BY s.nid
	         ORDER BY s.unit, s.last_name";

	$all  = array_merge( [ $pid ], $args );
	$rows = $wpdb->get_results( $wpdb->prepare( $sql, $all ), ARRAY_A );

	$out = [];

	foreach ( (array) $rows as $r ) {

		$mgr  = $r['mgr_pct']  !== null ? (float) $r['mgr_pct']  : null;
		$self = $r['self_pct'] !== null ? (float) $r['self_pct'] : null;

		/* نمرهٔ ملاک = ارزیابی سرپرست (تصمیم کارفرما) */
		$main = $mgr;

		/* فیلتر سطح */
		if ( $a['grade'] !== '' ) {
			if ( $main === null ) continue;
			$g = pz_hr_grade( $main );
			if ( ( $g['label'] ?? '' ) !== $a['grade'] ) continue;
		}

		$rater = $r['mgr_rater'] ? pz_hr_staff( $r['mgr_rater'] ) : null;

		$out[] = [
			'nid'       => $r['nid'],
			'name'      => trim( $r['first_name'] . ' ' . $r['last_name'] ),
			'unit'      => $r['unit'],
			'post'      => $r['post'],
			'role'      => $r['role'],
			'mgr_pct'   => $mgr,
			'mgr_st'    => $r['mgr_st'],
			'self_pct'  => $self,
			'self_st'   => $r['self_st'],
			'main'      => $main,
			'grade'     => $main !== null ? pz_hr_grade( $main ) : null,
			'gap'       => ( $mgr !== null && $self !== null )
			               ? round( $self - $mgr, 1 ) : null,
			'rater'     => $rater ? pz_hr_name( $rater ) : '—',
		];
	}

	/* مرتب‌سازی */
	if ( $a['sort'] === 'percent' ) {
		usort( $out, function ( $x, $y ) {
			return ( $y['main'] ?? -1 ) <=> ( $x['main'] ?? -1 );
		} );
	} elseif ( $a['sort'] === 'gap' ) {
		usort( $out, function ( $x, $y ) {
			return abs( $y['gap'] ?? 0 ) <=> abs( $x['gap'] ?? 0 );
		} );
	}

	return $out;
}


/**
 * آمار خلاصه از ردیف‌ها
 *
 * @since 3.4.0
 */
function pz_hr_report_summary( $rows ) {

	$out = [
		'total'    => count( $rows ),
		'rated'    => 0,
		'approved' => 0,
		'pending'  => 0,
		'none'     => 0,
		'avg'      => 0,
		'max'      => null,
		'min'      => null,
		'grades'   => [],
	];

	$sum = 0;

	foreach ( $rows as $r ) {

		if ( $r['main'] === null ) {
			$out['none']++;
			continue;
		}

		$out['rated']++;
		$sum += $r['main'];

		if ( $r['mgr_st'] === 'approved' )  $out['approved']++;
		if ( $r['mgr_st'] === 'submitted' ) $out['pending']++;

		if ( $out['max'] === null || $r['main'] > $out['max'] ) $out['max'] = $r['main'];
		if ( $out['min'] === null || $r['main'] < $out['min'] ) $out['min'] = $r['main'];

		$lbl = $r['grade']['label'] ?? '—';
		$out['grades'][ $lbl ] = ( $out['grades'][ $lbl ] ?? 0 ) + 1;
	}

	if ( $out['rated'] ) {
		$out['avg'] = round( $sum / $out['rated'], 1 );
	}

	return $out;
}


/**
 * آمار به تفکیک واحد — بند ۶ «تحلیل عملکرد واحدها»
 *
 * @since 3.4.0
 */
function pz_hr_report_units( $rows ) {

	$u = [];

	foreach ( $rows as $r ) {
		$k = $r['unit'] !== '' ? $r['unit'] : '— بدون واحد —';

		if ( ! isset( $u[ $k ] ) ) {
			$u[ $k ] = [
				'unit' => $k, 'total' => 0, 'rated' => 0,
				'sum' => 0, 'avg' => 0, 'max' => null, 'min' => null,
				'top' => '', 'low' => '',
			];
		}

		$u[ $k ]['total']++;

		if ( $r['main'] === null ) continue;

		$u[ $k ]['rated']++;
		$u[ $k ]['sum'] += $r['main'];

		if ( $u[ $k ]['max'] === null || $r['main'] > $u[ $k ]['max'] ) {
			$u[ $k ]['max'] = $r['main'];
			$u[ $k ]['top'] = $r['name'];
		}
		if ( $u[ $k ]['min'] === null || $r['main'] < $u[ $k ]['min'] ) {
			$u[ $k ]['min'] = $r['main'];
			$u[ $k ]['low'] = $r['name'];
		}
	}

	foreach ( $u as $k => $v ) {
		$u[ $k ]['avg'] = $v['rated'] ? round( $v['sum'] / $v['rated'], 1 ) : 0;
	}

	uasort( $u, function ( $x, $y ) {
		return $y['avg'] <=> $x['avg'];
	} );

	return array_values( $u );
}


/**
 * متن‌های تشریحی — بند ۶ «نقاط قوت و زمینه‌های بهبود»
 *
 * @since 3.4.0
 * @param int    $pid
 * @param string $field strengths | improvements | suggestion
 * @param string $kind  self | manager
 * @return array
 */
function pz_hr_report_notes( $pid, $field, $kind = 'manager' ) {
	global $wpdb;

	$allow = [ 'strengths', 'improvements', 'suggestion', 'rater_note' ];
	if ( ! in_array( $field, $allow, true ) ) return [];
	if ( ! pz_hr_table_exists( 'evals' ) ) return [];

	$ev    = pz_hr_table( 'evals' );
	$st    = pz_hr_table( 'staff' );
	$scope = pz_hr_report_scope();

	$where = [ 'e.period_id = %d', "e.kind = %s",
	           "e.{$field} <> ''", "e.{$field} IS NOT NULL" ];
	$args  = [ (int) $pid, $kind ];

	if ( is_array( $scope ) ) {
		if ( ! $scope ) return [];
		$ph      = implode( ',', array_fill( 0, count( $scope ), '%s' ) );
		$where[] = "e.staff_nid IN ({$ph})";
		$args    = array_merge( $args, $scope );
	}

	if ( pz_hr_report_hide_ceo() ) {
		$where[] = "s.role <> 'ceo'";
	}

	$w = implode( ' AND ', $where );

	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT e.staff_nid, e.{$field} AS txt, e.percent,
		        s.first_name, s.last_name, s.unit, s.post
		   FROM {$ev} e
		   LEFT JOIN {$st} s ON s.nid = e.staff_nid
		  WHERE {$w}
		  ORDER BY e.percent DESC
		  LIMIT 300", $args
	), ARRAY_A );

	$out = [];
	foreach ( (array) $rows as $r ) {
		$out[] = [
			'nid'  => $r['staff_nid'],
			'name' => trim( ( $r['first_name'] ?? '' ) . ' ' . ( $r['last_name'] ?? '' ) ),
			'unit' => $r['unit'] ?? '',
			'post' => $r['post'] ?? '',
			'pct'  => (float) $r['percent'],
			'txt'  => (string) $r['txt'],
		];
	}
	return $out;
}
