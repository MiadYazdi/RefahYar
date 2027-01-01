<?php
/**
 * 🏆 نظرسنجی برگزاری دومین المپیاد بانوان — کارت و صفحه‌های پنل خدمات کارکنان — نسخه ۶.۱۶.۰
 *
 * مسیرها (داخل /panel/):
 *   ?oly=1              → مرحلهٔ ۱ (در صورت ثبت‌نشدن) یا نمایش فقط‌مشاهدهٔ پاسخ ثبت‌شده
 *   (POST) pz_oly_step=2 → مرحلهٔ ۲: عنوان «رفاه‌یار» + ۱۱ پرسش + کادر پیشنهادها
 *   (POST) pz_oly_save   → ذخیرهٔ نهایی (هر کد ملی فقط یک بار) و هدایت به ?oly=1&done=1
 *
 * @package RefahYar
 * @since   6.16.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۰) کمکی‌ها
 * ═══════════════════════════════════════════════════ */

function pz_oly_star_labels() {
	if ( function_exists( 'pz_oly_opt' ) ) {
		$raw   = (string) pz_oly_opt( 'pz_oly_star_labels', 'عالی / خوب / متوسط / ضعیف / خیلی ضعیف' );
		$parts = array_values( array_filter( array_map( 'trim', preg_split( '~\s*[/|،,]\s*~u', $raw ) ) ) );
		if ( count( $parts ) === 5 ) {
			return [ 1 => $parts[4], 2 => $parts[3], 3 => $parts[2], 4 => $parts[1], 5 => $parts[0] ];
		}
	}
	return [ 1 => 'خیلی ضعیف', 2 => 'ضعیف', 3 => 'متوسط', 4 => 'خوب', 5 => 'عالی' ];
}

/** استخراج نام استان کاربر از پروندهٔ پروفایل */
function pz_oly_user_prov( $reg ) {
	if ( ! $reg ) return '';
	$u = trim( (string) ( $reg->unit ?? '' ) );
	if ( $u !== '' ) return $u;
	$r = trim( (string) ( $reg->region ?? '' ) );
	return $r;
}

/** تبدیل تاریخ میلادی به شمسی (با استفاده از تابع موجود اماکن) */
function pz_oly_jalali( $dt ) {
	$d = substr( (string) $dt, 0, 10 );
	if ( function_exists( 'pz_fac_to_jalali' ) ) {
		return pz_fac_to_jalali( $d );
	}
	return $d;
}


/* ═══════════════════════════════════════════════════
 *  ۱) استایل و اسکریپت در صفحهٔ پنل
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_enqueue_scripts', function () {

	if ( ! get_query_var( 'pz_car' ) ) return;
	if ( ! pz_oly_enabled() ) return;

	/* استایل و اسکریپت پایهٔ نظرسنجی اماکن (.pzfac-yesno, .pz-sv-stars, .pzfac-row) */
	if ( ! wp_style_is( 'pz-fac', 'enqueued' ) ) {
		list( $fcu, $fcv ) = pz_asset( 'css/fac.css' );
		wp_enqueue_style( 'pz-fac', $fcu, [ 'pz-main' ], $fcv );
	}
	if ( ! wp_script_is( 'pz-fac', 'enqueued' ) ) {
		list( $fju, $fjv ) = pz_asset( 'js/fac.js' );
		wp_enqueue_script( 'pz-fac', $fju, [], $fjv, true );
	}

	/* استایل و اسکریپت مکمل المپیاد بانوان */
	list( $ocu, $ocv ) = pz_asset( 'css/oly.css' );
	wp_enqueue_style( 'pz-oly', $ocu, [ 'pz-fac' ], $ocv );

	list( $oju, $ojv ) = pz_asset( 'js/oly.js' );
	wp_enqueue_script( 'pz-oly', $oju, [ 'pz-fac' ], $ojv, true );
}, 27 );


/* ═══════════════════════════════════════════════════
 *  ۲) کارت در فهرست «خدمات من» (/panel/)
 * ═══════════════════════════════════════════════════ */

function pz_oly_panel_card( $reg ) {

	if ( ! pz_oly_enabled() ) return;

	$nid   = $reg ? (string) $reg->nid : '';
	$done  = $nid !== '' ? pz_oly_by_nid( $nid ) : null;
	if ( $done && (int) ( $done['survey_version'] ?? 1 ) < 2 ) $done = null;
	$gate  = ! function_exists( 'pz_gate_ok' ) || pz_gate_ok( $reg );
	$open  = $gate || (bool) $done;
	$title = pz_oly_opt( 'pz_oly_card_title', 'نظرسنجی برگزاری دومین المپیاد بانوان' );
	$desc  = pz_oly_opt( 'pz_oly_card_desc', 'ارزیابی کیفیت برگزاری، اسکان و پذیرایی دومین المپیاد ورزشی بانوان سازمان' );
	$b_no  = pz_oly_opt( 'pz_oly_badge_none', 'ثبت نشده' );
	$b_ok  = pz_oly_opt( 'pz_oly_badge_done', 'ثبت نهایی' );
	$btn_s = pz_oly_opt( 'pz_oly_btn_start', 'شروع' );
	$btn_v = pz_oly_opt( 'pz_oly_btn_view', 'مشاهده اطلاعات' );
	?>
	<div class="pzc-serv <?php echo $done ? 'is-done' : ''; ?><?php
		echo $open ? '' : ' is-closed'; ?> reveal">

		<span class="pzc-serv-ico"><?php
			echo pz_icon( $open ? 'trophy' : 'lock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
		?></span>

		<div class="pzc-serv-txt">
			<b><?php echo esc_html( $title ); ?><span class="pzc-state <?php
				echo esc_attr( $done ? 'done' : 'none' ); ?>"><?php
				echo esc_html( $done ? $b_ok : $b_no ); ?></span></b>

			<?php if ( $done ) :
				$jdate = pz_car_fa_num( pz_oly_jalali( $done['created_at'] ?? '' ) );
				$slbl  = pz_oly_sport_label( $done['sport_name'] ?? '', (int) ( $done['sport_group'] ?? 0 ) );
				?>
				<span class="pzc-ok">✓ ثبت نهایی شده در <?php
					echo esc_html( $jdate . ' — ' . ( $done['role_name'] ?? '' ) . ' · ' . $slbl ); ?></span>
			<?php elseif ( ! $gate && function_exists( 'pz_gate_reason' ) ) : ?>
				<span><?php echo esc_html( pz_gate_reason( $reg ) ); ?></span>
				<?php if ( function_exists( 'pz_gate_percent' ) ) : ?>
					<div class="pzc-bar sm"><i style="width:<?php echo (int) pz_gate_percent( $reg ); ?>%"></i></div>
				<?php endif; ?>
			<?php else : ?>
				<span><?php echo esc_html( $desc ); ?></span>
			<?php endif; ?>
		</div>

		<?php if ( $done ) : ?>
			<a class="pzc-btn sm ghost" href="<?php echo esc_url( add_query_arg( 'oly', '1',
				pz_car_page_url() ) ); ?>"><?php echo esc_html( $btn_v ); ?></a>
		<?php elseif ( ! $gate && function_exists( 'pz_gate_lock_html' ) ) : ?>
			<?php echo pz_gate_lock_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php else : ?>
			<a class="pzc-btn sm" href="<?php echo esc_url( add_query_arg( 'oly', '1',
				pz_car_page_url() ) ); ?>"><?php echo esc_html( $btn_s ); ?></a>
		<?php endif; ?>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۳) بررسی ورودی‌های مرحلهٔ ۱
 * ═══════════════════════════════════════════════════ */

function pz_oly_check_step1( $src, $reg = null ) {

	$errs   = [];
	$roles  = pz_oly_roles();
	$sports = pz_oly_sports();
	$groups = pz_oly_groups();

	$role_key  = sanitize_key( (string) ( $src['role'] ?? '' ) );
	$sport_key = sanitize_key( (string) ( $src['sport'] ?? '' ) );
	$group_num = absint( $src['sport_group'] ?? 0 );

	if ( ! isset( $roles[ $role_key ] ) ) {
		$errs[] = 'نقش خود در المپیاد را انتخاب کنید.';
	}
	if ( ! isset( $sports[ $sport_key ] ) ) {
		$errs[] = 'رشتهٔ ورزشی شرکت‌کننده را انتخاب کنید.';
	}
	if ( $sport_key === 'fitness' ) {
		if ( ! isset( $groups[ $group_num ] ) ) {
			$errs[] = 'برای رشتهٔ آمادگی جسمانی، انتخاب گروه (۱ تا ۶) الزامی است.';
		}
	} else {
		$group_num = 0;
	}

	$prov_name = pz_oly_user_prov( $reg );
	if ( $prov_name === '' && ! empty( $src['prov_name'] ) ) {
		$prov_name = sanitize_text_field( (string) $src['prov_name'] );
	}
	if ( $prov_name === '' ) {
		$prov_name = 'نامشخص';
	}

	return [
		[
			'role'        => $role_key,
			'role_name'   => $roles[ $role_key ] ?? '',
			'sport'       => $sport_key,
			'sport_name'  => $sports[ $sport_key ] ?? '',
			'sport_group' => $group_num,
			'prov_name'   => $prov_name,
		],
		$errs,
	];
}


/* ═══════════════════════════════════════════════════
 *  ۴) ذخیرهٔ نهایی — روی template_redirect
 * ═══════════════════════════════════════════════════ */

add_action( 'template_redirect', function () {

	if ( empty( $_POST['pz_oly_save'] ) ) return;
	if ( ! get_query_var( 'pz_car' ) ) return;

	if ( ! wp_verify_nonce( $_POST['pz_oly_nonce'] ?? '', 'pz_oly_save' ) ) {
		$GLOBALS['pz_oly_err'] = [ 'نشست شما منقضی شده است. دوباره تلاش کنید.' ];
		return;
	}

	if ( ! function_exists( 'pz_car_is_logged_in' ) || ! pz_car_is_logged_in() ) {
		$GLOBALS['pz_oly_err'] = [ 'برای ثبت ارزیابی باید وارد شوید.' ];
		return;
	}

	if ( ! pz_oly_enabled() ) {
		$GLOBALS['pz_oly_err'] = [ 'این نظرسنجی در حال حاضر بسته است.' ];
		return;
	}

	$nid = pz_car_current_nid();
	if ( ! pz_people_can_oly( $nid ) ) {
		$GLOBALS['pz_oly_err'] = [ 'دسترسی شما به این نظرسنجی فعال نیست.' ];
		return;
	}

	/* قفل تکمیل پروفایل (درس ۱۲۰: روی خود POST هم بررسی شود) */
	if ( function_exists( 'pz_gate_ok' ) && ! pz_gate_ok() ) {
		$GLOBALS['pz_oly_err'] = [ function_exists( 'pz_gate_deny_text' ) ? pz_gate_deny_text() : 'ابتدا پروفایل خود را کامل کنید.' ];
		return;
	}

	pz_oly_ready();

	/* هر نفر فقط یک پاسخ نهایی */
	$existing_oly_row = pz_oly_by_nid( $nid );
	if ( $existing_oly_row && (int) ( $existing_oly_row['survey_version'] ?? 1 ) >= 2 ) {
		wp_safe_redirect( add_query_arg( 'oly', '1', pz_car_page_url() ) );
		exit;
	}

	$reg = function_exists( 'pz_car_reg' ) ? pz_car_reg() : null;
	if ( ! $reg && function_exists( 'pz_people_virtual_reg' ) ) {
		$reg = pz_people_virtual_reg( $nid );
	}

	$raw_post = wp_unslash( $_POST );
	list( $d, $errs ) = pz_oly_check_step1( $raw_post, $reg );

	$survey_version = absint( $raw_post['survey_version'] ?? 1 );
	$qs  = $survey_version >= 2 ? pz_oly_questions_v2() : pz_oly_questions( $d['role'], $d['prov_name'] );
	$ans = [ 'q1' => 0, 'q2' => 0, 'q3' => 0, 'q4' => 0, 'q5' => 0, 'q6' => 0, 'q7' => 0, 'q8' => 0, 'q9' => 0, 'q10_att' => '', 'q10' => 0, 'q11' => '', ];

	if ( $survey_version >= 2 ) {
		$ans = [];
		for ( $i = 1; $i <= 9; $i++ ) {
			$key = 'q' . $i;
			$value = (int) ( function_exists( 'pz_fac_digits' ) ? pz_fac_digits( (string) ( $raw_post[ $key ] ?? '' ) ) : ( $raw_post[ $key ] ?? 0 ) );
			if ( $value < 1 || $value > 5 ) { $errs[] = 'برای پرسش ' . $i . ' یک امتیاز از ۱ تا ۵ انتخاب کنید.'; $value = 0; }
			$ans[ $key ] = $value;
		}
		$allowed = pz_oly_questions_v2()['q10'][2];
		$incoming = isset( $raw_post['q10_multi'] ) && is_array( $raw_post['q10_multi'] ) ? $raw_post['q10_multi'] : [];
		$picked = [];
		foreach ( $incoming as $item ) {
			$item = sanitize_text_field( (string) $item );
			if ( in_array( $item, $allowed, true ) && ! in_array( $item, $picked, true ) ) $picked[] = $item;
		}
		if ( count( $picked ) < 1 ) $errs[] = 'در پرسش ۱۰ دست‌کم یک گزینه انتخاب کنید.';
		if ( count( $picked ) > 2 ) $errs[] = 'در پرسش ۱۰ حداکثر دو گزینه می‌توانید انتخاب کنید.';
		$ans['q10_multi'] = wp_json_encode( array_slice( $picked, 0, 2 ), JSON_UNESCAPED_UNICODE );
		$ans['q10'] = 0; $ans['q10_att'] = '';
		$ans['q11'] = mb_substr( sanitize_textarea_field( (string) ( $raw_post['q11'] ?? '' ) ), 0, 1500 );
		$ans['q12'] = mb_substr( sanitize_textarea_field( (string) ( $raw_post['q12'] ?? '' ) ), 0, 1500 );
		$note = '';
		$q11_picked = $picked;
	} else {
	/* سؤال ۱: بله / خیر */
	$q1 = sanitize_text_field( (string) ( $raw_post['q1'] ?? '' ) );
	if ( ! in_array( $q1, [ 'بله', 'خیر' ], true ) ) {
		$errs[] = 'به پرسش ۱ (اطلاع‌رسانی استان) پاسخ دهید.';
	} else {
		$ans['q1'] = $q1;
	}

	/* سؤال‌های ۲ تا ۹: ستاره‌ای (۱ تا ۵) */
	foreach ( [ 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9' ] as $k ) {
		$v = (int) ( function_exists( 'pz_fac_digits' )
			? pz_fac_digits( (string) ( $raw_post[ $k ] ?? '' ) )
			: ( $raw_post[ $k ] ?? 0 ) );
		if ( $v < 1 || $v > 5 ) {
			$errs[] = 'به پرسش «' . $qs[ $k ][0] . '» از ۱ تا ۵ ستاره بدهید.';
			$v = 0;
		}
		$ans[ $k ] = $v;
	}

	/* سؤال ۱۰: برنامه‌های گردشگری (شرکت کردم / در این برنامه‌ها شرکت نکردم) */
	$q10_att = sanitize_text_field( (string) ( $raw_post['q10_att'] ?? '' ) );
	if ( ! in_array( $q10_att, [ 'شرکت کردم', 'در این برنامه‌ها شرکت نکردم' ], true ) ) {
		$errs[] = 'در پرسش ۱۰ مشخص کنید که در برنامه‌های گردشگری شرکت کرده‌اید یا خیر.';
	} else {
		$ans['q10_att'] = $q10_att;
		if ( $q10_att === 'شرکت کردم' ) {
			$v10 = (int) ( function_exists( 'pz_fac_digits' )
				? pz_fac_digits( (string) ( $raw_post['q10'] ?? '' ) )
				: ( $raw_post['q10'] ?? 0 ) );
			if ( $v10 < 1 || $v10 > 5 ) {
				$errs[] = 'امتیاز خود (۱ تا ۵ ستاره) به برنامه‌های گردشگری، تفریحی و اوقات فراغت را انتخاب کنید.';
				$v10 = 0;
			}
			$ans['q10'] = $v10;
		} else {
			$ans['q10'] = 0;
		}
	}

	/* سؤال ۱۱: چندانتخابی (حداقل ۱ مورد) */
	$q11_in      = isset( $raw_post['q11'] ) && is_array( $raw_post['q11'] ) ? $raw_post['q11'] : [];
	$q11_allowed = pz_oly_q11_options();
	$q11_picked  = [];
	foreach ( $q11_in as $item ) {
		$clean = sanitize_text_field( (string) $item );
		if ( in_array( $clean, $q11_allowed, true ) && ! in_array( $clean, $q11_picked, true ) ) {
			$q11_picked[] = $clean;
		}
	}
	if ( ! $q11_picked ) {
		$errs[] = 'در پرسش ۱۱ دست‌کم یک گزینه را انتخاب کنید.';
	} else {
		$ans['q11'] = implode( ' | ', $q11_picked );
	}

	$note = isset( $raw_post['note'] )
		? mb_substr( sanitize_textarea_field( (string) $raw_post['note'] ), 0, 1500 )
		: '';

	}

	if ( $errs ) {
		$GLOBALS['pz_oly_err']  = $errs;
		$GLOBALS['pz_oly_keep'] = array_merge( $d, $ans, [
			'q11_arr' => $q11_picked ?? [],
			'q10_multi' => $picked ?? [],
			'q12' => $ans['q12'] ?? '',
			'note'    => $note,
		] );
		return;
	}

	$name = $reg ? trim( $reg->first_name . ' ' . $reg->last_name ) : '';
	$mob  = $reg ? (string) $reg->mobile : '';
	$unit = $reg ? (string) $reg->unit   : '';
	if ( ( $name === '' || $unit === '' ) && function_exists( 'pz_people_get' ) ) {
		$p = pz_people_get( $nid );
		if ( $p ) {
			if ( $name === '' ) $name = trim( $p->first_name . ' ' . $p->last_name );
			if ( $mob  === '' ) $mob  = (string) $p->mobile;
			if ( $unit === '' ) $unit = (string) $p->unit;
		}
	}

	global $wpdb;
	$row = [
		'nid'         => $nid,
		'full_name'   => $name,
		'mobile'      => $mob,
		'unit'        => $unit,
		'prov_name'   => $d['prov_name'],
		'role_key'    => $d['role'],
		'role_name'   => $d['role_name'],
		'sport_key'   => $d['sport'],
		'sport_name'  => $d['sport_name'],
		'sport_group' => (int) $d['sport_group'],
		'v2_q1' => (int) $ans['q1'], 'v2_q2' => (int) $ans['q2'], 'v2_q3' => (int) $ans['q3'],
		'v2_q4' => (int) $ans['q4'], 'v2_q5' => (int) $ans['q5'], 'v2_q6' => (int) $ans['q6'],
		'v2_q7' => (int) $ans['q7'], 'v2_q8' => (int) $ans['q8'], 'v2_q9' => (int) $ans['q9'],
		'v2_q10_multi' => $ans['q10_multi'] ?? '',
		'v2_q11' => $ans['q11'], 'v2_q12' => $ans['q12'] ?? '',
		'survey_version' => $survey_version,
		'avg_score'   => $survey_version >= 2 ? pz_oly_avg_v2( $ans ) : pz_oly_avg( $ans ),
		'note'        => $note,
		'ip'          => function_exists( 'pz_car_ip' ) ? pz_car_ip() : '',
		'created_at'  => current_time( 'mysql' ),
	];

	if ( $existing_oly_row && (int) ( $existing_oly_row['survey_version'] ?? 1 ) < 2 ) {
		/* ستون‌های پاسخ قبلی و یادداشت قدیمی دست‌نخورده می‌مانند. */
		unset( $row['note'] );
		$wpdb->update( pz_oly_table( 'eval' ), $row, [ 'id' => (int) $existing_oly_row['id'] ] );
	} else {
		$wpdb->insert( pz_oly_table( 'eval' ), $row );
	}

	if ( function_exists( 'pz_car_log' ) ) {
		$slbl = pz_oly_sport_label( $d['sport_name'], (int) $d['sport_group'] );
		pz_car_log( 'oly_eval', sprintf(
			'نظرسنجی المپیاد بانوان ثبت شد (%s · %s · میانگین %s)',
			$d['role_name'], $slbl, number_format( (float) $row['avg_score'], 2 )
		), $nid );
	}

	wp_safe_redirect( add_query_arg( [ 'oly' => '1', 'done' => '1' ], pz_car_page_url() ) );
	exit;
}, 7 );


/* ═══════════════════════════════════════════════════
 *  ۵) نماهای مرحلهٔ ۱، مرحلهٔ ۲ و نمایش پاسخ ثبت‌شده
 * ═══════════════════════════════════════════════════ */

function pz_oly_view( $reg ) {

	pz_oly_ready();

	$nid  = $reg ? (string) $reg->nid : '';
	$done = $nid !== '' ? pz_oly_by_nid( $nid ) : null;
	if ( $done && (int) ( $done['survey_version'] ?? 1 ) < 2 ) $done = null;

	/* پاسخ جاری نسخهٔ مصوب → نمایش فقط‌مشاهدهٔ پاسخ ثبت‌شده */
	if ( $done ) {
		pz_oly_view_done( $reg, $done );
		return;
	}

	/* مرحلهٔ ۲ فقط با POST معتبر از مرحلهٔ ۱ */
	if ( ! empty( $_POST['pz_oly_step'] ) && (int) $_POST['pz_oly_step'] === 2
		&& wp_verify_nonce( $_POST['pz_oly_nonce'] ?? '', 'pz_oly_step1' ) ) {

		$raw = wp_unslash( $_POST );
		list( $d, $errs ) = pz_oly_check_step1( $raw, $reg );
		if ( $errs ) {
			pz_oly_view_step1( $reg, $errs, $raw );
		} else {
			pz_oly_view_step2( $reg, $d, [], [] );
		}
		return;
	}

	/* برگشت از ذخیرهٔ ناموفق مرحلهٔ ۲ → نمایش دوبارهٔ مرحلهٔ ۲ با خطاها */
	if ( ! empty( $GLOBALS['pz_oly_err'] ) ) {
		if ( ! empty( $GLOBALS['pz_oly_keep'] ) ) {
			$k = $GLOBALS['pz_oly_keep'];
			pz_oly_view_step2( $reg, $k, $GLOBALS['pz_oly_err'], $k );
		} else {
			pz_oly_view_step1( $reg, $GLOBALS['pz_oly_err'], [] );
		}
		return;
	}

	pz_oly_view_step1( $reg, [], [] );
}

function pz_oly_errors( $errs ) {
	if ( ! $errs ) return;
	echo '<div class="pzfac-err"><b>برای ادامه این موارد را کامل کنید:</b><ul style="margin:6px 0 0;padding-right:18px">';
	foreach ( (array) $errs as $e ) echo '<li>' . esc_html( $e ) . '</li>';
	echo '</ul></div>';
}

/**
 * مرحلهٔ ۱ از ۲ — هر ۳ بخش در یک صفحه (بالا: نام و استان · وسط: نقش · پایین: رشته و گروه)
 * با دکمهٔ «مرحله بعد»
 */
function pz_oly_view_step1( $reg, $errs = [], $old = [] ) {

	$name   = $reg ? trim( $reg->first_name . ' ' . $reg->last_name ) : '';
	$prov   = pz_oly_user_prov( $reg );
	$roles  = pz_oly_roles();
	$sports = pz_oly_sports();
	$groups = pz_oly_groups();

	$sel_role  = sanitize_key( (string) ( $old['role'] ?? '' ) );
	$sel_sport = sanitize_key( (string) ( $old['sport'] ?? '' ) );
	$sel_group = absint( $old['sport_group'] ?? 0 );
	$title     = pz_oly_opt( 'pz_oly_card_title', 'نظرسنجی برگزاری دومین المپیاد بانوان' );
	$s1_sub    = pz_oly_opt( 'pz_oly_step1_sub', 'مشخصات خود را بررسی کنید و نقش و رشتهٔ ورزشی شرکت‌کننده را انتخاب نمایید.' );
	$lbl_role  = pz_oly_opt( 'pz_oly_lbl_role', 'نقش شما در المپیاد' );
	$lbl_sport = pz_oly_opt( 'pz_oly_lbl_sport', 'رشتهٔ ورزشی شرکت‌کننده' );
	$lbl_group = pz_oly_opt( 'pz_oly_lbl_group', 'گروه آمادگی جسمانی' );
	$btn_next  = pz_oly_opt( 'pz_oly_btn_next', 'مرحله بعد' );
	?>
	<a class="pzc-crumb" href="<?php echo esc_url( pz_car_page_url() ); ?>">
		<?php echo pz_car_arrow( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به خدمات من</a>

	<section class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'trophy', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( $title ); ?> — مرحله ۱ از ۲</h2>
		<p class="pz-hr-sub"><?php echo esc_html( $s1_sub ); ?></p>

		<?php pz_oly_errors( $errs ); ?>

		<form method="post" class="pzfac-form pzoly-form" action="<?php
			echo esc_url( add_query_arg( 'oly', '1', pz_car_page_url() ) ); ?>">

			<?php wp_nonce_field( 'pz_oly_step1', 'pz_oly_nonce' ); ?>
			<input type="hidden" name="pz_oly_step" value="2">
			<input type="hidden" name="prov_name" value="<?php echo esc_attr( $prov ); ?>">

			<?php /* بخش بالا: نام و نام خانوادگی و استان */ ?>
			<div class="pzfac-sum">
				<span>نام و نام خانوادگی: <b><?php echo esc_html( $name ?: '—' ); ?></b></span>
				<span>استان: <b><?php echo esc_html( $prov ?: '—' ); ?></b></span>
			</div>

			<?php /* بخش وسط: نقش شخص (کشویی) */ ?>
			<div class="pzfac-row">
				<label class="pzfac-f">
					<span><?php echo esc_html( $lbl_role ); ?> <b>*</b></span>
					<select name="role" id="pzoly-role" required>
						<option value="">— انتخاب کنید —</option>
						<?php foreach ( $roles as $rk => $rl ) : ?>
							<option value="<?php echo esc_attr( $rk ); ?>"
								<?php selected( $sel_role, $rk ); ?>><?php
								echo esc_html( $rl ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>

			<?php /* بخش پایین: رشته‌های شرکت‌کننده (کشویی + گروه ۱ تا ۶ برای آمادگی جسمانی) */ ?>
			<div class="pzfac-row">
				<label class="pzfac-f">
					<span><?php echo esc_html( $lbl_sport ); ?> <b>*</b></span>
					<select name="sport" id="pzoly-sport" required>
						<option value="">— انتخاب کنید —</option>
						<?php foreach ( $sports as $sk => $sl ) : ?>
							<option value="<?php echo esc_attr( $sk ); ?>"
								<?php selected( $sel_sport, $sk ); ?>><?php
								echo esc_html( $sl ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>

				<label class="pzfac-f" id="pzoly-group-wrap"
				       style="<?php echo $sel_sport === 'fitness' ? '' : 'display:none'; ?>">
					<span><?php echo esc_html( $lbl_group ); ?> <b>*</b></span>
					<select name="sport_group" id="pzoly-group"
					        <?php echo $sel_sport === 'fitness' ? 'required' : 'disabled'; ?>>
						<option value="">— انتخاب گروه —</option>
						<?php foreach ( $groups as $gk => $gl ) : ?>
							<option value="<?php echo (int) $gk; ?>"
								<?php selected( $sel_group, (int) $gk ); ?>><?php
								echo esc_html( $gl ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>

			<button type="submit" class="pzc-btn big"><?php echo esc_html( $btn_next ); ?> <?php
				echo pz_car_arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</form>
	</section>
	<?php
}

/**
 * مرحلهٔ ۲ از ۲ — عنوان «رفاه‌یار» + ۱۱ پرسش (بله/خیر و ستاره‌ای دقیقاً مثل نظرسنجی اماکن)
 */
function pz_oly_view_step2( $reg, $d, $errs = [], $old = [] ) {

	$name        = $reg ? trim( $reg->first_name . ' ' . $reg->last_name ) : '';
	$labels      = pz_oly_star_labels();
	$qs          = pz_oly_questions_v2();
	$sport_label = pz_oly_sport_label( $d['sport_name'], (int) $d['sport_group'] );
	$step2_title = 'فرم نظرسنجی';
	$q10_picked  = isset( $old['q10_multi'] ) && is_array( $old['q10_multi'] ) ? $old['q10_multi'] : [];
	$sections    = pz_oly_v2_sections();
	?>
	<a class="pzc-crumb" href="<?php echo esc_url( add_query_arg( 'oly', '1', pz_car_page_url() ) ); ?>">
		<?php echo pz_car_arrow( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به مرحلهٔ ۱</a>

	<section class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'building', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( $step2_title ); ?></h2>

		<div class="pzfac-sum">
			<span>شرکت‌کننده: <b><?php echo esc_html( $name ?: '—' ); ?></b></span>
			<span>استان: <b><?php echo esc_html( $d['prov_name'] ); ?></b></span>
			<span>نقش: <b><?php echo esc_html( $d['role_name'] ); ?></b></span>
			<span>رشته: <b><?php echo esc_html( $sport_label ); ?></b></span>
		</div>

		<?php pz_oly_errors( $errs ); ?>

		<form method="post" class="pzfac-form pzoly-form" action="<?php
			echo esc_url( add_query_arg( 'oly', '1', pz_car_page_url() ) ); ?>">

			<?php wp_nonce_field( 'pz_oly_save', 'pz_oly_nonce' ); ?>
			<input type="hidden" name="pz_oly_save" value="1">
			<input type="hidden" name="survey_version" value="2">
			<input type="hidden" name="role" value="<?php echo esc_attr( $d['role'] ); ?>">
			<input type="hidden" name="sport" value="<?php echo esc_attr( $d['sport'] ); ?>">
			<input type="hidden" name="sport_group" value="<?php echo (int) $d['sport_group']; ?>">
			<input type="hidden" name="prov_name" value="<?php echo esc_attr( $d['prov_name'] ); ?>">

			<?php
			$i = 0;
			foreach ( $qs as $key => $q ) :
				$i++;
				$text = $q[0];
				$type = $q[1];
				$val  = $old[ $key ] ?? '';
				$done_cls = '';
				if ( $type === 'stars' && (int) $val >= 1 ) $done_cls = ' done';
				if ( $type === 'checks' && ! empty( $q10_picked ) ) $done_cls = ' done';
				if ( $type === 'text' && trim( (string) $val ) !== '' ) $done_cls = ' done';
				?>
				<?php if ( isset( $sections[ $i ] ) ) : ?><h3 class="pzoly-axis-title"><?php echo esc_html( $sections[ $i ] ); ?></h3><?php endif; ?>

				<div class="pz-hr-kpi<?php echo esc_attr( $done_cls ); ?>" data-q="<?php echo esc_attr( $key ); ?>">
					<div class="pz-hr-kbody"<?php echo $type === 'checks' ? ' style="flex:1 1 100%"' : ''; ?>>
						<div class="pz-hr-ktext">
							<i><?php echo esc_html( pz_car_fa_num( $i ) ); ?>.</i><?php
							echo esc_html( $text ); ?>
						</div>

						<?php if ( $type === 'checks' ) : ?>
							<div class="pzoly-checks" data-max-checks="2">
								<?php foreach ( (array) $q[2] as $opt ) : ?>
									<label>
										<input type="checkbox" name="q10_multi[]" value="<?php echo esc_attr( $opt ); ?>" <?php checked( in_array( $opt, $q10_picked, true ) ); ?>>
										<span><?php echo esc_html( $opt ); ?></span>
									</label>
								<?php endforeach; ?>
							</div><small class="pzoly-check-hint">حداکثر دو گزینه انتخاب کنید.</small>
						<?php elseif ( $type === 'text' ) : ?>
							<textarea class="pzoly-open-answer" name="<?php echo esc_attr( $key ); ?>" rows="3" maxlength="1500" placeholder="پاسخ شما (اختیاری)"><?php echo esc_textarea( (string) $val ); ?></textarea>
						<?php endif; ?>
					</div>

					<?php if ( $type === 'stars' ) : ?>

						<?php /* همان ساختار رادیویی ۵ ستارهٔ نظرسنجی اماکن (fac-page.php) */ ?>
						<div class="pz-sv-stars" role="radiogroup"
						     aria-label="<?php echo esc_attr( $text ); ?>">
							<?php for ( $s = 5; $s >= 1; $s-- ) :
								$id = 'pzoly_' . $key . '_' . $s; ?>
								<input class="pz-sv-radio" type="radio"
								       id="<?php echo esc_attr( $id ); ?>"
								       name="<?php echo esc_attr( $key ); ?>"
								       value="<?php echo (int) $s; ?>"
								       <?php checked( (int) $val, $s ); ?>
								       <?php echo $s === 5 ? 'required' : ''; ?>>
								<label class="pz-sv-star" for="<?php echo esc_attr( $id ); ?>"
								       data-val="<?php echo (int) $s; ?>"
								       data-label="<?php echo esc_attr( $labels[ $s ] ); ?>"
								       title="<?php echo esc_attr( $labels[ $s ] ); ?>">
									<svg viewBox="0 0 24 24" aria-hidden="true">
										<path d="M12 2.6l2.9 5.88 6.49.94-4.7 4.58 1.11 6.46L12 17.4l-5.8 3.06 1.1-6.46-4.69-4.58 6.49-.94L12 2.6z"/>
									</svg>
								</label>
							<?php endfor; ?>
							<span class="pz-sv-label<?php echo (int) $val ? ' is-on' : ''; ?>"
							      aria-live="polite"><?php
								echo (int) $val ? esc_html( $labels[ (int) $val ] ?? '' ) : '';
							?></span>
						</div>

					<?php elseif ( $type === 'yesno' ) : ?>

						<div class="pzfac-yesno">
							<label><input type="radio" name="<?php echo esc_attr( $key ); ?>"
							              value="بله" <?php checked( $val, 'بله' ); ?> required> بله</label>
							<label><input type="radio" name="<?php echo esc_attr( $key ); ?>"
							              value="خیر" <?php checked( $val, 'خیر' ); ?>> خیر</label>
						</div>

					<?php elseif ( $type === 'tourism' ) :
						$att_val   = (string) ( $old['q10_att'] ?? '' );
						$q10_val   = (int) ( $old['q10'] ?? 0 );
						$q10_y_lbl = pz_oly_opt( 'pz_oly_q10_yes_lbl', 'شرکت کردم' );
						$q10_n_lbl = pz_oly_opt( 'pz_oly_q10_no_lbl', 'شرکت نکردم' );
						$q10_s_lbl = pz_oly_opt( 'pz_oly_q10_sub_lbl', 'امتیاز شما به برنامه‌های گردشگری، تفریحی و اوقات فراغت:' );
						?>

						<div class="pzfac-yesno">
							<label><input type="radio" name="q10_att"
							              value="شرکت کردم" <?php checked( $att_val, 'شرکت کردم' ); ?> required> <?php echo esc_html( $q10_y_lbl ); ?></label>
							<label><input type="radio" name="q10_att"
							              value="در این برنامه‌ها شرکت نکردم" <?php checked( $att_val, 'در این برنامه‌ها شرکت نکردم' ); ?>> <?php echo esc_html( $q10_n_lbl ); ?></label>
						</div>

						<div class="pzoly-q10-sub" id="pzoly-q10-sub"
						     style="<?php echo $att_val === 'شرکت کردم' ? 'display:flex' : 'display:none'; ?>">
							<span><?php echo esc_html( $q10_s_lbl ); ?></span>
							<div class="pz-sv-stars" role="radiogroup"
							     aria-label="امتیاز برنامه‌های گردشگری">
								<?php for ( $s = 5; $s >= 1; $s-- ) :
									$id = 'pzoly_q10_' . $s; ?>
									<input class="pz-sv-radio" type="radio"
									       id="<?php echo esc_attr( $id ); ?>"
									       name="q10"
									       value="<?php echo (int) $s; ?>"
									       <?php checked( $q10_val, $s ); ?>>
									<label class="pz-sv-star" for="<?php echo esc_attr( $id ); ?>"
									       data-val="<?php echo (int) $s; ?>"
									       data-label="<?php echo esc_attr( $labels[ $s ] ); ?>"
									       title="<?php echo esc_attr( $labels[ $s ] ); ?>">
										<svg viewBox="0 0 24 24" aria-hidden="true">
											<path d="M12 2.6l2.9 5.88 6.49.94-4.7 4.58 1.11 6.46L12 17.4l-5.8 3.06 1.1-6.46-4.69-4.58 6.49-.94L12 2.6z"/>
										</svg>
									</label>
								<?php endfor; ?>
								<span class="pz-sv-label<?php echo $q10_val ? ' is-on' : ''; ?>"
								      aria-live="polite"><?php
									echo $q10_val ? esc_html( $labels[ $q10_val ] ?? '' ) : '';
								?></span>
							</div>
						</div>

					<?php endif; ?>
				</div>

			<?php endforeach; ?>


			<script>(function(){document.querySelectorAll('.pzoly-checks[data-max-checks]').forEach(function(group){var boxes=group.querySelectorAll('input[type=checkbox]'),max=Number(group.dataset.maxChecks||2);function sync(){var count=group.querySelectorAll('input:checked').length;boxes.forEach(function(box){box.disabled=!box.checked&&count>=max;});}boxes.forEach(function(box){box.addEventListener('change',sync);});sync();});})();</script>
			<button type="submit" class="pzc-btn big"><?php echo esc_html( pz_oly_opt( 'pz_oly_btn_submit', 'ثبت نهایی نظرسنجی' ) ); ?></button>
		</form>
	</section>
	<?php
}

/**
 * نمای فقط‌مشاهدهٔ ارزیابی ثبت‌شده (وقتی کاربر قبلاً پاسخ نهایی خود را ثبت کرده است)
 */
function pz_oly_view_done( $reg, $row ) {

	// phpcs:ignore WordPress.Security.NonceVerification
	$just_done   = ! empty( $_GET['done'] );
	$is_v2       = (int) ( $row['survey_version'] ?? 1 ) >= 2;
	$qs          = $is_v2 ? pz_oly_questions_v2() : pz_oly_questions( (string) ( $row['role_key'] ?? 'player' ), (string) ( $row['prov_name'] ?? '' ) );
	$labels      = pz_oly_star_labels();
	$sport_label = pz_oly_sport_label( (string) ( $row['sport_name'] ?? '' ), (int) ( $row['sport_group'] ?? 0 ) );
	$jdate       = pz_car_fa_num( pz_oly_jalali( $row['created_at'] ?? '' ) . ' — ' . mb_substr( (string) ( $row['created_at'] ?? '' ), 11, 5 ) );
	?>
	<a class="pzc-crumb" href="<?php echo esc_url( pz_car_page_url() ); ?>">
		<?php echo pz_car_arrow( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به خدمات من</a>

	<?php if ( $just_done ) : ?>
		<div class="pz-hr-alert ok anim">
			<?php echo pz_icon( 'check', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( pz_oly_opt( 'pz_oly_done_msg', 'از مشارکت ارزشمند شما سپاسگزاریم. پاسخ شما در نظرسنجی دومین المپیاد ورزشی بانوان با موفقیت ثبت نهایی شد.' ) ); ?>
		</div>
	<?php endif; ?>

	<section class="pz-hr-card reveal">
		<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
			<h2 style="margin:0"><?php echo pz_icon( 'trophy', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				پاسخ ثبت‌شدهٔ شما — دومین المپیاد ورزشی بانوان</h2>
		</div>

		<div class="pzfac-sum">
			<span>شرکت‌کننده: <b><?php echo esc_html( $row['full_name'] ?: '—' ); ?></b></span>
			<span>استان: <b><?php echo esc_html( $row['prov_name'] ?: '—' ); ?></b></span>
			<span>نقش: <b><?php echo esc_html( $row['role_name'] ?: '—' ); ?></b></span>
			<span>رشته: <b><?php echo esc_html( $sport_label ?: '—' ); ?></b></span>
			<span>میانگین امتیاز: <b><?php echo esc_html( pz_car_fa_num( number_format( (float) $row['avg_score'], 2 ) ) ); ?> از ۵</b></span>
			<span>زمان ثبت: <b><?php echo esc_html( $jdate ); ?></b></span>
		</div>

		<div class="pz-hr-rv-tw">
			<table class="pz-hr-rv-table">
				<thead>
					<tr>
						<th style="width:48px">#</th>
						<th>پرسش</th>
						<th style="width:220px">پاسخ ثبت‌شده</th>
					</tr>
				</thead>
				<tbody>
				<?php
				$i = 0;
				foreach ( $qs as $k => $q ) :
					$i++;
					$type = $q[1];
					?>
					<tr>
						<td><?php echo esc_html( pz_car_fa_num( $i ) ); ?></td>
						<td><?php echo esc_html( $q[0] ); ?></td>
						<td>
							<?php if ( $type === 'stars' ) :
								$v = (int) ( $row[ $is_v2 ? 'v2_' . $k : $k ] ?? 0 );
								?>
								<b><?php echo esc_html( pz_car_fa_num( $v ) . ' ★' ); ?></b>
								<?php if ( ! empty( $labels[ $v ] ) ) : ?>
									<span class="pz-hr-dim">(<?php echo esc_html( $labels[ $v ] ); ?>)</span>
								<?php endif; ?>
							<?php elseif ( $type === 'checks' ) :
								$choices = $is_v2 ? (array) json_decode( (string) ( $row['v2_q10_multi'] ?? '' ), true ) : array_filter( array_map( 'trim', explode( '|', (string) ( $row[ $k ] ?? '' ) ) ) ); ?>
								<b><?php echo esc_html( $choices ? implode( '، ', $choices ) : '—' ); ?></b>
							<?php elseif ( $type === 'text' ) : ?>
								<?php $text_key = $is_v2 ? 'v2_' . $k : $k; ?><b><?php echo esc_html( (string) ( $row[ $text_key ] ?? '—' ) ?: '—' ); ?></b>
							<?php elseif ( $type === 'tourism' ) :
								$att = (string) ( $row['q10_att'] ?? '' );
								$v10 = (int) ( $row['q10'] ?? 0 );
								?>
								<b><?php echo esc_html( $att ?: '—' ); ?></b>
								<?php if ( $att === 'شرکت کردم' && $v10 >= 1 ) : ?>
									— <b><?php echo esc_html( pz_car_fa_num( $v10 ) . ' ★' ); ?></b>
									<?php if ( ! empty( $labels[ $v10 ] ) ) : ?>
										<span class="pz-hr-dim">(<?php echo esc_html( $labels[ $v10 ] ); ?>)</span>
									<?php endif; ?>
								<?php endif; ?>
							<?php else : ?>
								<b><?php echo esc_html( (string) ( $row[ $k ] ?? '—' ) ); ?></b>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php if ( ! $is_v2 && trim( (string) ( $row['note'] ?? '' ) ) !== '' ) : ?>
					<tr>
						<td><?php echo esc_html( pz_car_fa_num( $i + 1 ) ); ?></td>
						<td>پیشنهادها و انتقادات</td>
						<td><?php echo esc_html( (string) $row['note'] ); ?></td>
					</tr>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
	</section>
	<?php
}
