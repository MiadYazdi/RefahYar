<?php
/**
 * 👁 مشاهدهٔ کامل یک ارزیابی — نسخه ۳.۹۰.۰
 *
 * خواستهٔ کارفرما:
 *   «خانم ابروتن و آقای یزدی بتونن ببینن همش رو، یعنی مشاهده هم
 *    داشته باشه؛ چی نوشته، چی زده»
 *
 * 🔴 چرا این فایل تازه ساخته شد؟
 *   در قالب، نمای `result` تعریف شده بود (`$view = 'result'`) ولی
 *   **هیچ شاخه‌ای برای چاپش وجود نداشت** — یعنی نشانی
 *   `/hr/?result=کدملی` یک صفحهٔ خالی می‌داد. اینجا همان نما
 *   ساخته می‌شود.
 *
 * چه چیزی نشان می‌دهد؟
 *   · خودارزیابی و ارزیابی هر سرپرست، هر کدام جدا
 *   · **تک‌تک شاخص‌ها با ستاره‌ای که زده شده** و برچسبش
 *   · هر سه کادر تشریحی، عیناً همان‌طور که نوشته شده
 *   · درصد · نمره · رتبه · وضعیت · تاریخ ثبت و تأیید
 *   · مقایسهٔ شاخص‌به‌شاخصِ خود کارمند با سرپرست
 *
 * 🔒 دسترسی — هیچ قانون تازه‌ای ساخته نشد:
 *   همان `pz_hr_can_view()` و `pz_hr_can_see_rater_eval()` موجود
 *   به‌کار می‌روند، پس قاعدهٔ «سوگیری لنگر» و محافظت مدیرعامل
 *   دقیقاً مثل بقیهٔ سامانه رعایت می‌شود.
 *
 * @package RefahYar
 * @since   3.90.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۰) 🔙 نسخه ۳.۹۵.۰ — بازگشت به همان صفحه‌ای که بودیم
 *
 *  خواستهٔ کارفرما:
 *    «دکمه بازگشت به کارتابل برمی‌گرده صفحه اصلی؛ اینو درست کن
 *     برگرده صفحه‌ای که بوده … وقتی هم ارزیابی حذف شد برمیگرده
 *     صفحه اول، اینجوری نباشه، همون صفحه رفرش بشه همونجا باشه»
 *
 *  🔒 چرا نمی‌شود هر نشانی‌ای را قبول کرد؟
 *    اگر `back` را خام بپذیریم، کسی می‌تواند لینکی بسازد که کاربر
 *    را به سایت دیگری پرت کند (Open Redirect). پس فقط **رشتهٔ
 *    پرس‌وجو** پذیرفته می‌شود و آن هم با فهرست سفیدِ کلیدها
 *    بازسازی می‌گردد؛ یعنی مقصد همیشه خودِ صفحهٔ سامانه است.
 * ═══════════════════════════════════════════════════ */

/** کلیدهای مجاز در نشانی بازگشت */
function pz_hr_back_keys() {
	return [ 'view', 't', 'c', 'st', 'pg', 'q', 'sort', 'dir',
	         'unit', 'mgr', 'per', 'rate', 'kind', 'result' ];
}

/**
 * رشتهٔ پرس‌وجوی صفحهٔ فعلی — برای گذاشتن در پیوندها
 *
 * @return string مثل: view=reports&t=all&st=done
 */
function pz_hr_here_query() {
	$out = [];
	foreach ( pz_hr_back_keys() as $k ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET[ $k ] ) ) {
			$v = sanitize_text_field( wp_unslash( $_GET[ $k ] ) );
			if ( $v !== '' ) $out[ $k ] = $v;
		}
	}
	return http_build_query( $out );
}

/**
 * نشانی امنِ بازگشت
 *
 * ترتیب: پارامتر back → ارجاع‌دهندهٔ هم‌دامنه → کارتابل
 *
 * @param  string $raw رشتهٔ پرس‌وجوی خام (از GET یا POST)
 * @return string
 */
function pz_hr_back_url( $raw = '' ) {

	$base = pz_hr_page_url();

	if ( $raw === '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		$raw = (string) ( $_REQUEST['back'] ?? $_REQUEST['pz_hr_back_q'] ?? '' );
	}

	$raw = wp_unslash( $raw );

	if ( $raw !== '' ) {
		$q = [];
		parse_str( (string) $raw, $q );

		$keep = [];
		foreach ( pz_hr_back_keys() as $k ) {
			if ( isset( $q[ $k ] ) && is_scalar( $q[ $k ] ) ) {
				$v = sanitize_text_field( (string) $q[ $k ] );
				if ( $v !== '' ) $keep[ $k ] = $v;
			}
		}

		if ( $keep ) return add_query_arg( $keep, $base );
	}

	/* ارجاع‌دهنده — فقط اگر از خودِ همین سایت باشد */
	$ref = wp_get_referer();
	if ( $ref && strpos( $ref, home_url() ) === 0 ) {
		return $ref;
	}

	return $base;
}


/* ═══════════════════════════════════════════════════
 *  ۱) دسترسی
 * ═══════════════════════════════════════════════════ */

/**
 * آیا کاربر فعلی اجازهٔ دیدن کارنامهٔ این شخص را دارد؟
 *
 * @param  string $nid
 * @return bool
 */
function pz_hr_can_see_result( $nid ) {

	$me = pz_hr_current();
	if ( ! $me ) return false;

	$nid = pz_hr_digits( $nid );
	if ( strlen( $nid ) !== 10 ) return false;

	/* همان قانون دیدن که در کل سامانه هست */
	return pz_hr_can_view( $nid );
}


/**
 * 🗑 نسخه ۳.۹۲.۰ — آیا کاربر فعلی اجازهٔ حذف ارزیابی دارد؟
 *
 * خواستهٔ کارفرما:
 *   «قابلیت حذف هم بزار … در پنل خانم ابروتن و آقای یزدی …
 *    فقط هرکدوم جدا: خودارزیابی طرف جدا، ارزیابی بالادستی جدا،
 *    اگرم دوتا سرپرست بود هم جدا بزار هرکدوم»
 *
 * 🔒 فقط منابع انسانی (hr) و مدیرعامل (ceo). سرپرست‌ها حق حذف
 * ندارند — حتی ارزیابی خودشان. محافظت پروندهٔ مدیرعامل هم
 * مثل بقیهٔ سامانه برقرار است.
 *
 * @param  string $staff_nid کد ملیِ صاحب پرونده
 * @return bool
 */
function pz_hr_can_delete_eval( $staff_nid ) {

	$me = pz_hr_current();
	if ( ! $me ) return false;

	$role = $me['role'] ?? '';
	if ( ! in_array( $role, [ 'hr', 'ceo' ], true ) ) return false;

	/* 🛡 ناظر پروندهٔ مدیرعامل را حذف نمی‌کند */
	if ( $role === 'hr' && function_exists( 'pz_hr_is_protected' )
		&& pz_hr_is_protected( pz_hr_digits( $staff_nid ) ) ) {
		return false;
	}

	return true;
}

/**
 * 🗑 حذف یک ارزیابی (و نمره‌های همان یکی)
 *
 * 🔴 فقط همین یک ردیف پاک می‌شود — خودارزیابی، ارزیابی سرپرست اول
 * و ارزیابی سرپرست دوم هر کدام ردیف جدا دارند، پس حذف یکی به
 * بقیه کاری ندارد. (کلید یکتا: period + staff + kind + rater)
 *
 * @param  int $eval_id
 * @return array [ ok(bool), msg(string) ]
 */
function pz_hr_delete_eval( $eval_id ) {

	global $wpdb;

	$eval_id = (int) $eval_id;
	if ( ! $eval_id ) return [ false, 'شناسهٔ ارزیابی درست نیست.' ];

	$ev  = pz_hr_table( 'evals' );
	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$ev} WHERE id = %d", $eval_id
	), ARRAY_A );

	if ( ! $row ) return [ false, 'این ارزیابی پیدا نشد.' ];

	if ( ! pz_hr_can_delete_eval( $row['staff_nid'] ) ) {
		return [ false, 'شما اجازهٔ حذف ارزیابی را ندارید.' ];
	}

	/* ♻️ ۶.۳.۰ — قانون ۱۲: پیش از پاک کردن، یک عکس کامل در سطل بازیافت
	   می‌ماند (۳۰ روز قابل برگرداندن). اگر سطل در دسترس نبود، کار مثل
	   قبل ادامه پیدا می‌کند تا هیچ‌چیز نشکند. */
	if ( function_exists( 'pz_hr_eval_to_trash' ) ) {
		pz_hr_eval_to_trash( $row );
	}

	/* ۱) نمره‌های همین ارزیابی */
	$n = (int) $wpdb->delete( pz_hr_table( 'scores' ), [ 'eval_id' => $eval_id ], [ '%d' ] );

	/* ۲) خود ردیف */
	$wpdb->delete( $ev, [ 'id' => $eval_id ], [ '%d' ] );

	/* ۳) ردپا — چه کسی، چه چیزی را پاک کرد */
	$me = pz_hr_current();
	pz_hr_log( 'delete_eval', 'evals', $eval_id, sprintf(
		'%s حذف کرد — %s %s (%s٪ · %d نمره)',
		$me['nid'] ?? '?',
		$row['kind'] === 'self' ? 'خودارزیابی' : 'ارزیابی سرپرست',
		$row['staff_nid'],
		round( (float) $row['percent'] ),
		$n
	) );

	return [ true, sprintf(
		'%s پاک شد. آن شخص می‌تواند دوباره ثبت کند.',
		$row['kind'] === 'self' ? 'خودارزیابی' : 'ارزیابی سرپرست'
	) ];
}


/* ═══════════════════════════════════════════════════
 *  ۲) دادهٔ کامل یک ارزیابی (با نمرهٔ تک‌تک شاخص‌ها)
 * ═══════════════════════════════════════════════════ */

/**
 * همهٔ ارزیابی‌های یک نفر در یک دوره، همراه با نمرهٔ هر شاخص
 *
 * بر خلاف pz_hr_results_for() که فقط خلاصه می‌دهد، اینجا
 * نمرهٔ تک‌تک شاخص‌ها هم می‌آید تا بشود «چی زده» را دید.
 *
 * @param  string $nid
 * @param  int    $period_id
 * @return array
 */
function pz_hr_result_rows( $nid, $period_id = 0 ) {

	global $wpdb;

	$nid = pz_hr_digits( $nid );
	if ( ! $period_id ) {
		$p = pz_hr_active_period();
		if ( ! $p ) return [];
		$period_id = (int) $p['id'];
	}

	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT * FROM " . pz_hr_table( 'evals' ) . "
		 WHERE period_id = %d AND staff_nid = %s
		 ORDER BY kind DESC, id",
		$period_id, $nid
	), ARRAY_A );

	$out = [];

	foreach ( (array) $rows as $r ) {

		/* 🔴 همان فیلتر دسترسیِ همیشگی — سوگیری لنگر اینجا هم هست */
		if ( ! pz_hr_can_see_rater_eval( $r['rater_nid'], $nid ) ) {
			continue;
		}

		$sc = $wpdb->get_results( $wpdb->prepare(
			"SELECT kpi_id, stars, note FROM " . pz_hr_table( 'scores' ) . "
			 WHERE eval_id = %d", (int) $r['id']
		), ARRAY_A );

		$scores = [];
		foreach ( (array) $sc as $s ) {
			$scores[ (int) $s['kpi_id'] ] = (int) $s['stars'];
		}

		$rater      = pz_hr_staff( $r['rater_nid'] );
		$r['scores']     = $scores;
		$r['rater_name'] = $r['kind'] === 'self'
			? 'خودارزیابی'
			: ( $rater ? pz_hr_name( $rater ) : $r['rater_nid'] );
		$r['rater_post'] = $rater['post'] ?? '';

		$out[] = $r;
	}

	return $out;
}


/* ═══════════════════════════════════════════════════
 *  ۳) ابزارهای کوچک نمایش
 * ═══════════════════════════════════════════════════ */

/** برچسب فارسی وضعیت */
function pz_hr_status_fa( $st ) {
	$map = [
		'draft'     => 'پیش‌نویس',
		'submitted' => 'ثبت شده',
		'approved'  => 'تأیید نهایی',
		'returned'  => 'برگشت خورده',
	];
	return $map[ $st ] ?? $st;
}

/** کلاس رنگ وضعیت */
function pz_hr_status_cls( $st ) {
	$map = [
		'draft'     => 'draft',
		'submitted' => 'sub',
		'approved'  => 'appr',
		'returned'  => 'ret',
	];
	return $map[ $st ] ?? '';
}

/** تاریخ کوتاه و خوانا */
function pz_hr_when( $mysql ) {
	$t = strtotime( (string) $mysql );
	if ( ! $t ) return '—';
	return date_i18n( 'Y/m/d — H:i', $t );
}

/**
 * ستاره‌های یک نمره به‌صورت دیدنی
 *
 * @param int $stars
 * @param int $max
 */
function pz_hr_stars_html( $stars, $max = 5 ) {
	$stars = max( 0, (int) $stars );
	$max   = max( 1, (int) $max );
	$out   = '<span class="pz-hr-rv-stars" title="'
		. esc_attr( $stars . ' از ' . $max ) . '">';
	for ( $i = 1; $i <= $max; $i++ ) {
		$out .= '<i class="' . ( $i <= $stars ? 'on' : '' ) . '">★</i>';
	}
	$out .= '</span>';
	return $out;
}


/* ═══════════════════════════════════════════════════
 *  ۴) خودِ نما
 * ═══════════════════════════════════════════════════ */

/**
 * چاپ کارنامهٔ کامل یک نفر
 *
 * @param string $nid
 */
function pz_hr_view_result( $nid ) {

	$nid = pz_hr_digits( $nid );
	if ( $nid ) $nid = str_pad( $nid, 10, '0', STR_PAD_LEFT );

	$staff = $nid ? pz_hr_staff( $nid ) : null;
	/* 🔙 ۳.۹۵.۰ — به همان‌جایی که از آن آمده‌ایم */
	$back  = pz_hr_back_url();
	$is_home = ( $back === pz_hr_page_url() );

	/* ── دسترسی ── */
	if ( ! $staff || ! pz_hr_can_see_result( $nid ) ) {
		?>
		<div class="pz-hr-card reveal">
			<div class="pz-hr-icon"><?php echo pz_icon( 'denied' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<h2>دسترسی ندارید</h2>
			<p class="pz-hr-sub">شما اجازهٔ دیدن کارنامهٔ این شخص را ندارید.</p>
			<a class="pz-hr-btn" href="<?php echo esc_url( $back ); ?>">بازگشت</a>
		</div>
		<?php
		return;
	}

	$period = pz_hr_active_period();
	$rows   = pz_hr_result_rows( $nid );

	/* 🔴 نسخه ۳.۹۰.۰ — شاخص‌ها از فرمِ *خودِ همان ارزیابی* خوانده
	 * می‌شوند، نه از یک فرم ثابت.
	 *
	 * چرا؟ چون «خودارزیابی — فلان سمت» و «ارزیابی سرپرست — فلان سمت»
	 * دو فرم جدا با شناسهٔ شاخصِ جدا هستند. اگر یک فهرست مشترک بگیریم،
	 * نمره‌ها به شاخص نمی‌چسبند و همهٔ ستاره‌ها خالی نشان داده می‌شوند.
	 * (این را در آزمون زنده دیدم: صفر ستارهٔ روشن.)
	 *
	 * پس: اگر همهٔ ارزیابی‌ها روی یک فرم باشند → یک جدولِ مقایسه‌ای.
	 *     اگر فرم‌ها فرق کنند → برای هر ارزیابی یک جدول جدا.
	 */
	$form_ids = [];
	foreach ( $rows as $r ) $form_ids[ (int) $r['form_id'] ] = 1;
	$one_form = ( count( $form_ids ) === 1 );

	/* برای ستون‌های جدول: خودارزیابی و ارزیابی‌های سرپرست */
	$self = null;
	$mgrs = [];
	foreach ( $rows as $r ) {
		if ( $r['kind'] === 'self' ) $self = $r;
		else                         $mgrs[] = $r;
	}
	?>

	<a class="pz-hr-crumb" href="<?php echo esc_url( $back ); ?>">
		<?php echo pz_icon( 'list', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php echo esc_html( $is_home ? 'بازگشت به کارتابل' : 'بازگشت به فهرست' ); ?></a>

	<div class="pz-hr-card pz-hr-rv reveal">

		<div class="pz-hr-rv-head">
			<div>
				<h2><?php echo pz_icon( 'user', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					کارنامهٔ <?php echo esc_html( pz_hr_name( $staff ) ); ?></h2>
				<p class="pz-hr-sub">
					<?php echo esc_html( $staff['post'] ); ?>
					<?php if ( $staff['unit'] ) : ?> · <?php echo esc_html( $staff['unit'] ); ?><?php endif; ?>
					<?php if ( $period ) : ?> · <?php echo esc_html( $period['title'] ); ?><?php endif; ?>
				</p>
			</div>
			<span class="pz-hr-rv-nid" dir="ltr"><?php echo esc_html( $nid ); ?></span>
		</div>

		<?php if ( ! $rows ) : ?>
			<div class="pz-hr-rv-empty">
				<?php echo pz_icon( 'clock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				هنوز هیچ ارزیابی‌ای برای این همکار در این دوره ثبت نشده است.
			</div>
			<?php
			echo '</div>';
			return;
		endif;
		?>

		<?php /* ══════ کارت‌های خلاصه ══════ */ ?>
		<div class="pz-hr-rv-cards">
			<?php foreach ( $rows as $r ) : ?>
				<div class="pz-hr-rv-card">
					<b><?php echo esc_html( $r['rater_name'] ); ?></b>
					<?php if ( $r['kind'] !== 'self' && $r['rater_post'] ) : ?>
						<small><?php echo esc_html( $r['rater_post'] ); ?></small>
					<?php endif; ?>
					<div class="pz-hr-rv-pc"><?php
						echo esc_html( pz_sv_fa_num( round( (float) $r['percent'] ) ) ); ?>٪</div>
					<div class="pz-hr-rv-meta">
						<span class="pz-hr-rv-st <?php echo esc_attr( pz_hr_status_cls( $r['status'] ) ); ?>"><?php
							echo esc_html( pz_hr_status_fa( $r['status'] ) ); ?></span>
						<?php /* 🐛 ۳.۹۰.۰ — pz_hr_grade() یک **آرایه** برمی‌گرداند
						        (label + color). در آزمون زنده کلمهٔ «Array» روی
						        کارت چاپ می‌شد. حالا فقط برچسبش با رنگ خودش. */ ?>
						<?php
						$pz_g = function_exists( 'pz_hr_grade' )
							? pz_hr_grade( $r['percent'] ) : null;
						if ( is_array( $pz_g ) && ! empty( $pz_g['label'] ) ) : ?>
							<span class="pz-hr-rv-gr" style="color:<?php
								echo esc_attr( $pz_g['color'] ?? 'inherit' ); ?>"><?php
								echo esc_html( $pz_g['label'] ); ?></span>
						<?php elseif ( is_string( $pz_g ) && $pz_g !== '' ) : ?>
							<span class="pz-hr-rv-gr"><?php echo esc_html( $pz_g ); ?></span>
						<?php endif; ?>
					</div>
					<div class="pz-hr-rv-when">
						ثبت: <?php echo esc_html( pz_hr_when( $r['submitted_at'] ?? '' ) ); ?>
					</div>

					<?php /* 🗑 ۳.۹۲.۰ — حذف همین یک ارزیابی
					        خواستهٔ کارفرما: «هرکدوم جدا؛ خودارزیابی طرف جدا،
					        ارزیابی بالادستی جدا، اگرم دوتا سرپرست بود هم جدا».
					        هر کارت دکمهٔ خودش را دارد، پس بقیه دست نمی‌خورند. */ ?>
					<?php if ( pz_hr_can_delete_eval( $nid ) ) : ?>
						<form method="post" class="pz-hr-rv-del"
						      onsubmit="return confirm('<?php
						      	echo esc_js( sprintf(
						      		'«%s» برای %s پاک شود؟\n\n♻️ تا ۳۰ روز از سطل بازیافت قابل برگرداندن است و فقط همین یک ارزیابی حذف می‌شود.',
						      		$r['rater_name'], pz_hr_name( $staff ) ) );
						      ?>');">
							<?php pz_nonce_field( 'pz_hr_del_eval', 'pz_hr_nonce' ); // 🆔 ۶.۵.۰ ?>
							<input type="hidden" name="pz_hr_action" value="del_eval">
							<input type="hidden" name="pz_hr_eval_id" value="<?php echo (int) $r['id']; ?>">
							<input type="hidden" name="pz_hr_back" value="<?php echo esc_attr( $nid ); ?>">
							<input type="hidden" name="pz_hr_back_q"
							       value="<?php echo esc_attr( pz_hr_here_query() ); ?>">
							<button type="submit" class="pz-hr-minibtn danger">🗑 حذف این ارزیابی</button>
						</form>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<?php /* ══════ جدول شاخص‌به‌شاخص ══════ */ ?>
		<h3 class="pz-hr-rv-h">⭐ نمرهٔ هر شاخص — چه کسی چه داد</h3>

		<?php if ( $one_form ) :
			/* همه روی یک فرم → یک جدول با ستون مقایسه */
			$fid    = (int) array_key_first( $form_ids );
			$groups = pz_hr_kpis_grouped( $fid );
			$cols   = 1 + ( $self ? 1 : 0 ) + count( $mgrs ) + ( $self && $mgrs ? 1 : 0 );
			?>
			<div class="pz-hr-rv-tw">
			<table class="pz-hr-rv-table" data-rsz="eval-list">
				<thead>
					<tr>
						<th>شاخص</th>
						<?php if ( $self ) : ?><th>خودارزیابی</th><?php endif; ?>
						<?php foreach ( $mgrs as $m ) : ?>
							<th><?php echo esc_html( $m['rater_name'] ); ?></th>
						<?php endforeach; ?>
						<?php if ( $self && $mgrs ) : ?><th>اختلاف</th><?php endif; ?>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $groups as $gname => $items ) : ?>
					<tr class="pz-hr-rv-grp">
						<td colspan="<?php echo (int) $cols; ?>">
							<?php echo pz_icon( 'folder', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php echo esc_html( $gname ); ?>
						</td>
					</tr>
					<?php foreach ( $items as $k ) :
						$kid  = (int) $k['id'];
						$maxs = (int) $k['max_stars'] ?: 5;
						$sv   = $self ? (int) ( $self['scores'][ $kid ] ?? 0 ) : 0;
						$mv   = $mgrs ? (int) ( $mgrs[0]['scores'][ $kid ] ?? 0 ) : 0;
						$diff = ( $self && $mgrs && $sv && $mv ) ? $sv - $mv : null;
						?>
						<tr>
							<td class="pz-hr-rv-t"><?php echo esc_html( $k['short_title'] ); ?></td>

							<?php if ( $self ) : ?>
								<td><?php echo pz_hr_stars_html( $sv, $maxs ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
							<?php endif; ?>

							<?php foreach ( $mgrs as $m ) :
								$v = (int) ( $m['scores'][ $kid ] ?? 0 ); ?>
								<td><?php echo pz_hr_stars_html( $v, $maxs ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
							<?php endforeach; ?>

							<?php if ( $self && $mgrs ) : ?>
								<td class="pz-hr-rv-d">
									<?php if ( $diff === null ) : ?>
										—
									<?php elseif ( $diff === 0 ) : ?>
										<span class="same">برابر</span>
									<?php elseif ( $diff > 0 ) : ?>
										<span class="up">+<?php echo esc_html( pz_sv_fa_num( $diff ) ); ?></span>
									<?php else : ?>
										<span class="down"><?php echo esc_html( pz_sv_fa_num( $diff ) ); ?></span>
									<?php endif; ?>
								</td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>

		<?php else :
			/* فرم‌ها فرق دارند → برای هر ارزیابی جدول جدا */
			foreach ( $rows as $r ) :
				$groups = pz_hr_kpis_grouped( (int) $r['form_id'] );
				if ( ! $groups ) continue;
				?>
				<h4 class="pz-hr-rv-sub"><?php echo esc_html( $r['rater_name'] ); ?></h4>
				<div class="pz-hr-rv-tw">
				<table class="pz-hr-rv-table">
					<thead><tr><th>شاخص</th><th>نمره</th></tr></thead>
					<tbody>
					<?php foreach ( $groups as $gname => $items ) : ?>
						<tr class="pz-hr-rv-grp"><td colspan="2">
							<?php echo pz_icon( 'folder', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php echo esc_html( $gname ); ?>
						</td></tr>
						<?php foreach ( $items as $k ) :
							$kid  = (int) $k['id'];
							$maxs = (int) $k['max_stars'] ?: 5; ?>
							<tr>
								<td class="pz-hr-rv-t"><?php echo esc_html( $k['short_title'] ); ?></td>
								<td><?php echo pz_hr_stars_html(
									(int) ( $r['scores'][ $kid ] ?? 0 ), $maxs ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endforeach; ?>
					</tbody>
				</table>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>

		<?php /* ══════ متن‌های نوشته‌شده ══════ */ ?>
		<h3 class="pz-hr-rv-h">📝 آنچه نوشته شده</h3>

		<?php
		$labels = [
			'strengths'    => [ 'strong', pz_hr_opt( 'q_strengths_mgr' ) ?: 'نقاط قوت' ],
			'improvements' => [ 'trend',  pz_hr_opt( 'q_improve_mgr' )   ?: 'زمینه‌های بهبود' ],
			'suggestion'   => [ 'bulb',   pz_hr_opt( 'q_suggest_mgr' )   ?: 'پیشنهاد' ],
			'rater_note'   => [ 'doc',    'یادداشت ارزیاب' ],
		];
		?>

		<?php foreach ( $rows as $r ) : ?>
			<div class="pz-hr-rv-notes">
				<div class="pz-hr-rv-nh">
					<b><?php echo esc_html( $r['rater_name'] ); ?></b>
					<span class="pz-hr-rv-st <?php echo esc_attr( pz_hr_status_cls( $r['status'] ) ); ?>"><?php
						echo esc_html( pz_hr_status_fa( $r['status'] ) ); ?></span>
				</div>

				<?php
				$any = false;
				foreach ( $labels as $key => $lb ) :
					$txt = trim( (string) ( $r[ $key ] ?? '' ) );
					if ( $txt === '' ) continue;
					$any = true;
					?>
					<div class="pz-hr-rv-note">
						<span><?php echo pz_icon( $lb[0], 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php echo esc_html( $lb[1] ); ?></span>
						<p><?php echo nl2br( esc_html( $txt ) ); ?></p>
					</div>
				<?php endforeach; ?>

				<?php if ( ! $any ) : ?>
					<div class="pz-hr-rv-note empty">چیزی نوشته نشده است.</div>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

	</div>
	<?php
}
