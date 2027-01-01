<?php
/**
 * 🏨 نظرسنجی اماکن — کارت و صفحه‌های پنل خدمات کارکنان — نسخه ۴.۰.۰
 *
 * مسیرها (همه داخل همان /panel/):
 *   ?fac=1              → مرحلهٔ ۱: استان · امکان · تاریخ و ساعت ورود/خروج
 *   (POST) pz_fac_step=2 → مرحلهٔ ۲: ۸ پرسش
 *   (POST) pz_fac_save   → ذخیره و برگشت به ?fac=done&id=…
 *
 * 🔒 همان ورود پنل (کد ملی + موبایل + کد پیامکی) لازم است —
 *    خواستهٔ کارفرما: «پنل ثابته با کدملی و شماره همراه بعد کد پیامکی».
 *
 * @package RefahYar
 * @since   4.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۰) روشن/خاموش
 * ═══════════════════════════════════════════════════ */

function pz_fac_enabled() {
	return (bool) get_option( 'pz_fac_enabled', 1 );
}

/** برچسب ستاره‌ها */
function pz_fac_star_labels() {
	return [ 1 => 'خیلی ضعیف', 2 => 'ضعیف', 3 => 'متوسط', 4 => 'خوب', 5 => 'عالی' ];
}


/* ═══════════════════════════════════════════════════
 *  ۱) استایل و اسکریپت — فقط در همین صفحه
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_enqueue_scripts', function () {

	if ( ! get_query_var( 'pz_car' ) ) return;
	if ( ! pz_fac_enabled() ) return;

	$css = PZ_DIR . '/assets/css/fac.css';
	$js  = PZ_DIR . '/assets/js/fac.js';

	/* 🗜 ۶.۶.۰ — نسخهٔ فشرده اگر موجود و تازه باشد */
	list( $cu, $cv ) = pz_asset( 'css/fac.css' );
	wp_enqueue_style( 'pz-fac', $cu, [ 'pz-main' ], $cv );

	list( $ju, $jv ) = pz_asset( 'js/fac.js' );
	wp_enqueue_script( 'pz-fac', $ju, [], $jv, true );

	/* فهرست اماکن هر استان — یک‌جا به مرورگر داده می‌شود (۲۷۴ ردیف، سبک است) */
	$map = [];
	foreach ( pz_fac_provinces() as $p ) {
		$rows = [];
		foreach ( pz_fac_places( (int) $p['src_id'] ) as $l ) {
			$rows[] = [ (int) $l['src_id'], $l['name'] ];
		}
		$map[ (int) $p['src_id'] ] = $rows;
	}

	wp_add_inline_script( 'pz-fac', 'window.PZFAC=' . wp_json_encode( [
		'places' => $map,
		'labels' => pz_fac_star_labels(),
	] ) . ';', 'before' );
}, 26 );


/* ═══════════════════════════════════════════════════
 *  ۲) کارت در فهرست «خدمات من»
 * ═══════════════════════════════════════════════════ */

/**
 * چند ارزیابی ثبت کرده؟
 */
function pz_fac_my_count( $nid ) {
	global $wpdb;
	if ( ! $nid || ! pz_fac_table_exists( 'eval' ) ) return 0;
	$t = pz_fac_table( 'eval' );
	return (int) $wpdb->get_var( $wpdb->prepare(   // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT COUNT(*) FROM {$t} WHERE nid = %s", $nid ) );
}

/**
 * کارت «نظرسنجی اماکن» — هم‌شکل کارت خودرو
 */
function pz_fac_panel_card( $reg ) {

	if ( ! pz_fac_enabled() ) return;

	$n     = pz_fac_my_count( $reg ? $reg->nid : '' );
	$ready = (bool) pz_fac_provinces();

	/* 🔐 ۶.۱۰.۰ — قفل تا تکمیل پروفایل.
	   بدون این، کسی که پروفایلش خالی است ارزیابی ثبت می‌کرد و ردیف
	   «بی‌نام» در جدول می‌نشست (ایرادی که کارفرما ۵ مهر دید). */
	$gate = ! function_exists( 'pz_gate_ok' ) || pz_gate_ok( $reg );
	$open = $ready && $gate;
	?>
	<div class="pzc-serv <?php echo $n ? 'is-done' : ''; ?><?php
		echo $open ? '' : ' is-closed'; ?> reveal">

		<span class="pzc-serv-ico"><?php
			echo pz_icon( $open ? 'building' : 'lock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
		?></span>

		<div class="pzc-serv-txt">
			<b>نظرسنجی اماکن<span class="pzc-state <?php
				echo esc_attr( $n ? 'done' : 'none' ); ?>"><?php
				echo esc_html( $n
					? pz_car_fa_num( $n ) . ' ارزیابی ثبت‌شده'
					: 'ثبت نشده' ); ?></span></b>
			<span><?php echo esc_html( $ready
				? 'اقامتگاهی که در آن اقامت داشته‌اید را ارزیابی کنید — هر اقامت یک ارزیابی تازه.'
				: 'فهرست اماکن هنوز آماده نشده است.' ); ?></span>
		</div>

		<?php if ( ! $gate ) : ?>
			<?php echo pz_gate_lock_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php elseif ( $ready ) : ?>
			<a class="pzc-btn sm" href="<?php echo esc_url( add_query_arg( 'fac', '1',
				pz_car_page_url() ) ); ?>"><?php echo $n ? 'ارزیابی تازه' : 'شروع'; ?></a>
		<?php endif; ?>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۳) بررسی ورودی‌های مرحلهٔ ۱
 * ═══════════════════════════════════════════════════ */

/**
 * @param  array $src معمولاً $_POST
 * @return array [ data, errors ]
 */
function pz_fac_check_step1( $src ) {

	$errs = [];

	$prov_id  = isset( $src['prov'] ) ? absint( $src['prov'] ) : 0;
	$place_id = isset( $src['place'] ) ? absint( $src['place'] ) : 0;

	$place = $place_id ? pz_fac_place( $place_id ) : null;

	if ( ! $prov_id )  $errs[] = 'استان را انتخاب کنید.';
	if ( ! $place )    $errs[] = 'امکان (اقامتگاه) را انتخاب کنید.';
	elseif ( $prov_id && (int) $place['prov_id'] !== $prov_id ) {
		/* 🔒 کسی نتواند با دست‌کاری فرم، امکانِ استان دیگری را بفرستد */
		$errs[] = 'این اقامتگاه برای استان انتخاب‌شده نیست.';
	}

	$in_j  = pz_fac_digits( (string) ( $src['in_date'] ?? '' ) );
	$out_j = pz_fac_digits( (string) ( $src['out_date'] ?? '' ) );
	$in_g  = pz_fac_from_jalali( $in_j );
	$out_g = pz_fac_from_jalali( $out_j );

	if ( ! $in_g )  $errs[] = 'تاریخ ورود درست نیست.';
	if ( ! $out_g ) $errs[] = 'تاریخ خروج درست نیست.';
	if ( $in_g && $out_g && strtotime( $out_g ) < strtotime( $in_g ) ) {
		$errs[] = 'تاریخ خروج نمی‌تواند پیش از تاریخ ورود باشد.';
	}

	$in_t  = pz_fac_time( (string) ( $src['in_time'] ?? '' ) );
	$out_t = pz_fac_time( (string) ( $src['out_time'] ?? '' ) );
	if ( ! $in_t )  $errs[] = 'ساعت ورود درست نیست.';
	if ( ! $out_t ) $errs[] = 'ساعت خروج درست نیست.';

	$nights = ( $in_g && $out_g )
		? (int) round( ( strtotime( $out_g ) - strtotime( $in_g ) ) / DAY_IN_SECONDS ) : 0;

	return [
		[
			'prov'       => $prov_id,
			'prov_name'  => $place ? $place['prov_name'] : '',
			'place'      => $place_id,
			'place_name' => $place ? $place['name'] : '',
			'in_date'    => $in_g,
			'out_date'   => $out_g,
			'in_date_j'  => $in_g ? pz_fac_to_jalali( $in_g ) : $in_j,
			'out_date_j' => $out_g ? pz_fac_to_jalali( $out_g ) : $out_j,
			'in_time'    => $in_t,
			'out_time'   => $out_t,
			'nights'     => $nights,
		],
		$errs,
	];
}


/* ═══════════════════════════════════════════════════
 *  ۴) ذخیرهٔ نهایی — روی template_redirect تا بتوانیم redirect بزنیم
 * ═══════════════════════════════════════════════════ */

add_action( 'template_redirect', function () {

	if ( empty( $_POST['pz_fac_save'] ) ) return;
	if ( ! get_query_var( 'pz_car' ) ) return;

	if ( ! wp_verify_nonce( $_POST['pz_fac_nonce'] ?? '', 'pz_fac_save' ) ) {
		$GLOBALS['pz_fac_err'] = [ 'نشست شما منقضی شده. دوباره تلاش کنید.' ];
		return;
	}

	if ( ! function_exists( 'pz_car_is_logged_in' ) || ! pz_car_is_logged_in() ) {
		$GLOBALS['pz_fac_err'] = [ 'برای ثبت ارزیابی باید وارد شوید.' ];
		return;
	}

	if ( ! pz_fac_enabled() ) {
		$GLOBALS['pz_fac_err'] = [ 'این بخش در حال حاضر بسته است.' ];
		return;
	}

	/* 👥 ۵.۰.۰ — فهرست مجاز جدا برای نظرسنجی اماکن.
	   بدون این بررسی، کسی که کارت را نمی‌بیند می‌توانست با POST دستی ثبت کند. */
	if ( function_exists( 'pz_people_can_fac' )
	     && ! pz_people_can_fac( pz_car_current_nid() ) ) {
		$GLOBALS['pz_fac_err'] = [ 'دسترسی شما به این بخش وجود ندارد.' ];
		return;
	}

	/* 🔐 ۶.۱۰.۰ — قفل پروفایل، روی خودِ ثبت هم.
	   🔴 درس ۱۲۰: قفل‌کردن کارت کافی نیست؛ با POST دستی می‌شد دور زد. */
	if ( function_exists( 'pz_gate_ok' ) && ! pz_gate_ok() ) {
		$GLOBALS['pz_fac_err'] = [ pz_gate_deny_text() ];
		return;
	}

	global $wpdb;
	pz_fac_ready();

	list( $d, $errs ) = pz_fac_check_step1( wp_unslash( $_POST ) );

	/* ── پرسش‌ها ── */
	$ans = [];
	foreach ( pz_fac_questions() as $k => $q ) {
		$raw = isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';

		if ( $q[1] === 'stars' ) {
			$v = (int) pz_fac_digits( $raw );
			if ( $v < 1 || $v > 5 ) { $errs[] = 'به پرسش «' . $q[0] . '» ستاره بدهید.'; $v = 0; }
			$ans[ $k ] = $v;

		} elseif ( $q[1] === 'yesno' ) {
			if ( ! in_array( $raw, [ 'بله', 'خیر' ], true ) ) {
				$errs[] = 'به پرسش «' . $q[0] . '» پاسخ دهید.';
				$raw = '';
			}
			$ans[ $k ] = $raw;

		} else { /* select */
			if ( ! in_array( $raw, $q[2], true ) ) {
				$errs[] = 'گزینهٔ «' . $q[0] . '» را انتخاب کنید.';
				$raw = '';
			}
			$ans[ $k ] = $raw;
		}
	}

	if ( $errs ) {
		$GLOBALS['pz_fac_err']  = $errs;
		$GLOBALS['pz_fac_keep'] = array_merge( $d, $ans );
		return;
	}

	/* ── 🔴 رفع باگ «ارزیابیِ بی‌نام» — نسخه ۶.۱۰.۰ ──
	 *
	 * کارفرما (۵ مهر): «کسی نظرسنجی کرده، اصلاً نمی‌دانیم کیه؟»
	 *
	 * علت: فقط pz_car_reg() خوانده می‌شد. کسی که وارد شده ولی پروندهٔ
	 * خودرو ندارد، null می‌گرفت و نام **و حتی کد ملی** خالی ذخیره می‌شد —
	 * در حالی‌که کد ملی‌اش از همان لحظهٔ ورود در کوکی نشست معلوم است.
	 *
	 * حالا سه لایه:
	 *   ۱) پروندهٔ خودرو (کامل‌ترین)
	 *   ۲) فهرست کارکنان سازمان (wp_pz_people) — برای کسی که فقط اجازهٔ ورود دارد
	 *   ۳) دست‌کم کد ملیِ نشست — هیچ ردیفی دیگر کاملاً بی‌هویت ثبت نمی‌شود
	 */
	$me   = pz_car_reg();
	$nid  = $me ? (string) $me->nid : (string) pz_car_current_nid();
	$name = $me ? trim( $me->first_name . ' ' . $me->last_name ) : '';
	$mob  = $me ? (string) $me->mobile : '';
	$unit = $me ? (string) $me->unit : '';

	if ( ( $name === '' || $mob === '' || $unit === '' ) && $nid !== ''
	     && function_exists( 'pz_people_get' ) ) {
		$pp = pz_people_get( $nid );
		if ( $pp ) {
			if ( $name === '' ) $name = trim( $pp->first_name . ' ' . $pp->last_name );
			if ( $mob  === '' ) $mob  = (string) $pp->mobile;
			if ( $unit === '' ) $unit = (string) $pp->unit;
		}
	}

	$row = array_merge( [
		'nid'        => $nid,
		'full_name'  => $name,
		'mobile'     => $mob,
		'unit'       => $unit,
		'prov_id'    => (int) $d['prov'],
		'prov_name'  => (string) $d['prov_name'],
		'place_id'   => (int) $d['place'],
		'place_name' => (string) $d['place_name'],
		'in_date'    => $d['in_date'],
		'out_date'   => $d['out_date'],
		'in_time'    => $d['in_time'],
		'out_time'   => $d['out_time'],
		'nights'     => (int) $d['nights'],
		'ip'         => function_exists( 'pz_car_ip' ) ? pz_car_ip() : '',
		'created_at' => current_time( 'mysql' ),
	], $ans );

	$row['avg_score'] = pz_fac_avg( $ans );
	$row['note']      = isset( $_POST['note'] )
		? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ) ), 0, 1000 ) : '';

	$wpdb->insert( pz_fac_table( 'eval' ), $row );
	$id = (int) $wpdb->insert_id;

	if ( function_exists( 'pz_car_log' ) ) {
		pz_car_log( 'fac_eval', sprintf( 'نظرسنجی اماکن «%s» ثبت شد (میانگین %s)',
			$d['place_name'], number_format( (float) $row['avg_score'], 2 ) ),
			(string) $row['nid'] );
	}

	wp_safe_redirect( add_query_arg( [ 'fac' => 'done', 'id' => $id ], pz_car_page_url() ) );
	exit;
}, 7 );


/* ═══════════════════════════════════════════════════
 *  ۵) نماها
 * ═══════════════════════════════════════════════════ */

/** کدام نما؟ (از داخل page-car.php صدا زده می‌شود) */
function pz_fac_view( $reg ) {

	// phpcs:ignore WordPress.Security.NonceVerification
	$what = sanitize_text_field( wp_unslash( $_GET['fac'] ?? '' ) );

	if ( $what === 'done' ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		pz_fac_view_done( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 );
		return;
	}

	/* مرحلهٔ ۲ فقط با POST معتبر */
	if ( ! empty( $_POST['pz_fac_step'] ) && (int) $_POST['pz_fac_step'] === 2
		&& wp_verify_nonce( $_POST['pz_fac_nonce'] ?? '', 'pz_fac_step1' ) ) {

		list( $d, $errs ) = pz_fac_check_step1( wp_unslash( $_POST ) );
		if ( $errs ) {
			pz_fac_view_step1( $reg, $errs, wp_unslash( $_POST ) );
		} else {
			pz_fac_view_step2( $reg, $d, [] );
		}
		return;
	}

	/* برگشت از ذخیرهٔ ناموفق → همان مرحلهٔ ۲ با خطاها */
	if ( ! empty( $GLOBALS['pz_fac_err'] ) ) {
		if ( ! empty( $GLOBALS['pz_fac_keep'] ) ) {
			$k = $GLOBALS['pz_fac_keep'];
			pz_fac_view_step2( $reg, $k, $GLOBALS['pz_fac_err'], $k );
		} else {
			/* 🐛 آزمون زنده: با نشانهٔ امنیتیِ منقضی، کاربر بی‌هیچ پیامی
			   به مرحلهٔ ۱ برمی‌گشت و نمی‌فهمید چرا ثبت نشد. */
			pz_fac_view_step1( $reg, $GLOBALS['pz_fac_err'], [] );
		}
		return;
	}

	pz_fac_view_step1( $reg, [], [] );
}

/** نوار خطا */
function pz_fac_errors( $errs ) {
	if ( ! $errs ) return;
	echo '<div class="pzfac-err"><b>برای ادامه این موارد را درست کنید:</b><ul style="margin:6px 0 0;padding-right:18px">';
	foreach ( (array) $errs as $e ) echo '<li>' . esc_html( $e ) . '</li>';
	echo '</ul></div>';
}

/** مرحلهٔ ۱ */
function pz_fac_view_step1( $reg, $errs = [], $old = [] ) {

	$provs = pz_fac_provinces();
	$prov  = isset( $old['prov'] ) ? absint( $old['prov'] ) : 0;
	$place = isset( $old['place'] ) ? absint( $old['place'] ) : 0;
	?>
	<a class="pzc-crumb" href="<?php echo esc_url( pz_car_page_url() ); ?>">
		<?php echo pz_car_arrow( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به خدمات من</a>

	<section class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'building', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> نظرسنجی اماکن — مرحله ۱ از ۲</h2>
		<p class="pz-hr-sub">اقامتگاهی که در آن اقامت داشته‌اید را انتخاب کنید و تاریخ و ساعت ورود و خروج را بنویسید.</p>

		<?php pz_fac_errors( $errs ); ?>

		<?php if ( ! $provs ) : ?>
			<div class="pzfac-err">فهرست اماکن هنوز آماده نشده است. با واحد پشتیبانی تماس بگیرید.</div>
		<?php else : ?>

		<form method="post" class="pzfac-form" action="<?php
			echo esc_url( add_query_arg( 'fac', '1', pz_car_page_url() ) ); ?>">

			<?php wp_nonce_field( 'pz_fac_step1', 'pz_fac_nonce' ); ?>
			<input type="hidden" name="pz_fac_step" value="2">

			<div class="pzfac-row">
				<label class="pzfac-f">
					<span>استان <b>*</b></span>
					<select name="prov" id="pzfac-prov" required>
						<option value="">— انتخاب کنید —</option>
						<?php foreach ( $provs as $p ) : ?>
							<option value="<?php echo (int) $p['src_id']; ?>"
								<?php selected( $prov, (int) $p['src_id'] ); ?>><?php
								echo esc_html( $p['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>

				<label class="pzfac-f">
					<span>امکان (اقامتگاه) <b>*</b></span>
					<select name="place" id="pzfac-place" required
					        data-sel="<?php echo (int) $place; ?>" disabled>
						<option value="">اول استان را انتخاب کنید</option>
					</select>
				</label>
			</div>

			<div class="pzfac-row">
				<label class="pzfac-f">
					<span>تاریخ ورود <b>*</b></span>
					<input type="text" name="in_date" data-pzfac="date" readonly required
					       placeholder="۱۴۰۵/۰۷/۰۱"
					       value="<?php echo esc_attr( $old['in_date'] ?? '' ); ?>">
				</label>
				<label class="pzfac-f">
					<span>ساعت ورود <b>*</b></span>
					<input type="text" name="in_time" data-pzfac="time" readonly required
					       placeholder="۱۴:۰۰"
					       value="<?php echo esc_attr( $old['in_time'] ?? '' ); ?>">
				</label>
				<label class="pzfac-f">
					<span>تاریخ خروج <b>*</b></span>
					<input type="text" name="out_date" data-pzfac="date" readonly required
					       placeholder="۱۴۰۵/۰۷/۰۳"
					       value="<?php echo esc_attr( $old['out_date'] ?? '' ); ?>">
				</label>
				<label class="pzfac-f">
					<span>ساعت خروج <b>*</b></span>
					<input type="text" name="out_time" data-pzfac="time" readonly required
					       placeholder="۱۲:۰۰"
					       value="<?php echo esc_attr( $old['out_time'] ?? '' ); ?>">
				</label>
			</div>

			<p class="pzfac-hint">روی کادر تاریخ یا ساعت بزنید تا تقویم و ساعت باز شود — تاریخ‌ها شمسی است.</p>

			<button type="submit" class="pzc-btn big">ادامه <?php
				echo pz_car_arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</form>

		<?php endif; ?>
	</section>
	<?php
}

/** مرحلهٔ ۲ — پرسش‌ها */
function pz_fac_view_step2( $reg, $d, $errs = [], $old = [] ) {

	$labels = pz_fac_star_labels();
	?>
	<a class="pzc-crumb" href="<?php echo esc_url( add_query_arg( 'fac', '1', pz_car_page_url() ) ); ?>">
		<?php echo pz_car_arrow( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به مرحلهٔ ۱</a>

	<section class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'star', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> نظرسنجی اماکن — مرحله ۲ از ۲</h2>

		<div class="pzfac-sum">
			<span>اقامتگاه: <b><?php echo esc_html( $d['place_name'] ); ?></b></span>
			<span>استان: <b><?php echo esc_html( $d['prov_name'] ); ?></b></span>
			<span>ورود: <b><?php echo esc_html( pz_car_fa_num( $d['in_date_j'] . ' — ' . $d['in_time'] ) ); ?></b></span>
			<span>خروج: <b><?php echo esc_html( pz_car_fa_num( $d['out_date_j'] . ' — ' . $d['out_time'] ) ); ?></b></span>
			<?php if ( (int) $d['nights'] > 0 ) : ?>
				<span>مدت: <b><?php echo esc_html( pz_car_fa_num( (int) $d['nights'] ) ); ?> شب</b></span>
			<?php endif; ?>
		</div>

		<?php pz_fac_errors( $errs ); ?>

		<form method="post" class="pzfac-form" action="<?php echo esc_url( pz_car_page_url() ); ?>">

			<?php wp_nonce_field( 'pz_fac_save', 'pz_fac_nonce' ); ?>
			<input type="hidden" name="pz_fac_save" value="1">
			<?php foreach ( [ 'prov', 'place', 'in_date_j', 'out_date_j', 'in_time', 'out_time' ] as $k ) :
				$n = ( $k === 'in_date_j' ) ? 'in_date' : ( ( $k === 'out_date_j' ) ? 'out_date' : $k ); ?>
				<input type="hidden" name="<?php echo esc_attr( $n ); ?>"
				       value="<?php echo esc_attr( $d[ $k ] ); ?>">
			<?php endforeach; ?>

			<?php
			$i = 0;
			foreach ( pz_fac_questions() as $key => $q ) :
				$i++;
				$text = $q[0];

				/* پرسش ۸: نام اقامتگاه داخل متن بیاید (خواستهٔ کارفرما) */
				if ( $key === 'q8' ) {
					/* ۵.۴.۰ — خواستهٔ کارفرما: «رفاه‌یار» برداشته شد،
					   خودِ اقامتگاه ارزیابی می‌شود. */
					$text = 'در کل ارزیابی شما از مجموعه اقامتگاه «'
					      . $d['place_name'] . '» چیست؟';
				}

				$val = $old[ $key ] ?? '';
				?>
				<?php /* 🎨 ۴.۱.۰ — خواستهٔ کارفرما: «به این صورت باشه»
				        چیدمان عیناً مثل سامانهٔ ارزیابی عملکرد و نظرسنجی کربلا:
				        متن پرسش سمت راست · ستاره‌ها سمت چپ · برچسب کنارشان.
				        همان کلاس‌ها (pz-hr-kpi · pz-sv-stars) تا یک شکل باشند. */ ?>
				<div class="pz-hr-kpi<?php echo $val !== '' ? ' done' : ''; ?>">

					<div class="pz-hr-kbody">
						<div class="pz-hr-ktext"><i><?php
							echo esc_html( pz_car_fa_num( $i ) ); ?>.</i><?php echo esc_html( $text ); ?></div>
					</div>

					<?php if ( $q[1] === 'stars' ) : ?>
						<div class="pz-sv-stars" role="radiogroup"
						     aria-label="<?php echo esc_attr( $text ); ?>">
							<?php for ( $s = 5; $s >= 1; $s-- ) :
								$rid = 'fac_' . $key . '_s' . $s; ?>
								<input class="pz-sv-radio" type="radio"
								       id="<?php echo esc_attr( $rid ); ?>"
								       name="<?php echo esc_attr( $key ); ?>"
								       value="<?php echo (int) $s; ?>"
								       <?php checked( (int) $val, $s ); ?>>
								<label class="pz-sv-star" for="<?php echo esc_attr( $rid ); ?>"
								       title="<?php echo esc_attr( $labels[ $s ] ); ?>"
								       data-label="<?php echo esc_attr( $labels[ $s ] ); ?>">
									<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.6l2.9 5.88 6.49.94-4.7 4.58 1.11 6.46L12 17.4l-5.8 3.06 1.1-6.46-4.69-4.58 6.49-.94L12 2.6z"/></svg>
									<span class="screen-reader-text"><?php
										echo esc_html( $labels[ $s ] ); ?></span>
								</label>
							<?php endfor; ?>
							<span class="pz-sv-label<?php echo $val !== '' ? ' is-on' : ''; ?>" aria-live="polite"><?php
								echo esc_html( $val !== '' ? ( $labels[ (int) $val ] ?? '' ) : '' ); ?></span>
						</div>

					<?php elseif ( $q[1] === 'yesno' ) : ?>
						<div class="pzfac-yesno">
							<?php foreach ( [ 'بله', 'خیر' ] as $opt ) : ?>
								<label><input type="radio" name="<?php echo esc_attr( $key ); ?>"
								       value="<?php echo esc_attr( $opt ); ?>"
								       <?php checked( $val, $opt ); ?>> <?php echo esc_html( $opt ); ?></label>
							<?php endforeach; ?>
						</div>

					<?php else : ?>
						<div class="pzfac-ans">
							<select name="<?php echo esc_attr( $key ); ?>" required>
								<option value="">— انتخاب کنید —</option>
								<?php foreach ( $q[2] as $opt ) : ?>
									<option value="<?php echo esc_attr( $opt ); ?>"
										<?php selected( $val, $opt ); ?>><?php echo esc_html( $opt ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>

			<div class="pzfac-q">
				<p><i><?php echo esc_html( pz_car_fa_num( $i + 1 ) ); ?>.</i>توضیح بیشتر (اختیاری)</p>
				<label class="pzfac-f">
					<textarea name="note" rows="3" maxlength="1000"
					          placeholder="اگر نکته‌ای هست بنویسید…"><?php
						echo esc_textarea( $old['note'] ?? '' ); ?></textarea>
				</label>
			</div>


			<button type="submit" class="pzc-btn big">ثبت ارزیابی</button>
		</form>
	</section>
	<?php
}

/** پیام پایانی */
function pz_fac_view_done( $id ) {

	global $wpdb;
	$row = null;
	if ( $id && pz_fac_table_exists( 'eval' ) ) {
		$t   = pz_fac_table( 'eval' );
		$row = $wpdb->get_row( $wpdb->prepare(   // phpcs:ignore WordPress.DB.PreparedSQL
			"SELECT * FROM {$t} WHERE id = %d", $id ), ARRAY_A );
	}
	?>
	<section class="pz-hr-card reveal" style="text-align:center">
		<div class="pz-hr-icon"><?php echo pz_icon( 'check', 44 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<h2>ارزیابی شما ثبت شد</h2>
		<?php if ( $row ) : ?>
			<p class="pz-hr-sub">
				اقامتگاه <b><?php echo esc_html( $row['place_name'] ); ?></b>
				(<?php echo esc_html( $row['prov_name'] ); ?>) —
				میانگین امتیاز شما
				<b><?php echo esc_html( pz_car_fa_num( number_format( (float) $row['avg_score'], 2 ) ) ); ?></b>
				از <?php echo esc_html( pz_car_fa_num( 5 ) ); ?>
			</p>
		<?php endif; ?>
		<p class="pz-hr-sub">از وقتی که گذاشتید سپاسگزاریم. نظر شما به بهبود خدمات کمک می‌کند.</p>

		<div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:14px">
			<a class="pzc-btn" href="<?php echo esc_url( add_query_arg( 'fac', '1', pz_car_page_url() ) ); ?>">ارزیابی اقامتگاه دیگر</a>
			<a class="pzc-btn ghost" href="<?php echo esc_url( pz_car_page_url() ); ?>">بازگشت به خدمات من</a>
		</div>
	</section>
	<?php
}
