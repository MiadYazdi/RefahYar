<?php
/**
 * ⭐ نظرسنجی هتل کربلا در کارتابل — نسخه ۳.۲۱.۰
 *
 * خواستهٔ کارفرما:
 *   «در کارتابل همین hr مدیرعامل نتایج نظرسنجی هتل کربلا،
 *    فهرست نظرها و آمار تفصیلی برای مدیر بیاد در کارتابلش ·
 *    یک کادر ایجاد کن به اسم نظرسنجی هتل کربلا و اینارو داخل
 *    اون بزار مرتب · وقتی وارد شد دوباره دوتا کارت ببینه یکی
 *    آمار تفصیلی یکی نتایج · هردو قابلیت پرینت اکسل و زیپ
 *    داشته باشه و قابلیت مرتب‌سازی هم داشته باشه … و میانگین
 *    هر سؤال هم نمایش بده ولی مرتب و تمیز و رسمی باشه»
 *
 * 🔴 دربارهٔ «زیپ» — تصمیم مشترک با کارفرما:
 * سامانهٔ نظرسنجی هیچ فایلی روی هاست ندارد (برخلاف سامانهٔ
 * خودرو که مدارک اسکن‌شده دارد). زیپِ یک CSV هیچ سودی ندارد.
 * پس به‌جایش «خروجی Word» گذاشته شد — گزارش رسمی با سربرگ،
 * آمادهٔ چاپ و امضا. کارفرما تأیید کرد.
 *
 * 🔴 هیچ جدول جدیدی ساخته نمی‌شود.
 *    همهٔ داده از wp_pz_sv_answers خوانده می‌شود.
 *
 * @package RefahYar
 * @since   3.21.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) دسترسی
 * ═══════════════════════════════════════════════════ */

/**
 * آیا این کاربر کارت نظرسنجی را ببیند؟
 *
 * مثل pz_hr_can_see_car — با تنظیم کنترل می‌شود نه با
 * نام یا کد ملی سخت‌نوشته در کد.
 *
 * مسیر تنظیم:
 *   سفارشی‌سازی ← 📊 ارزیابی عملکرد ← 🔑 دسترسی‌ها
 *     ⭐ مدیرعامل کارت نظرسنجی را ببیند       (پیش‌فرض روشن)
 *     ⭐ منابع انسانی کارت نظرسنجی را ببیند   (پیش‌فرض خاموش)
 */
function pz_hr_can_see_survey() {

	if ( ! function_exists( 'pz_hr_site_can_manage' ) || ! pz_hr_site_can_manage() ) {
		return false;
	}

	$me   = pz_hr_current();
	$role = $me['role'] ?? '';

	if ( ! function_exists( 'pz_hr_opt' ) ) return false;

	if ( $role === 'ceo' ) return (bool) pz_hr_opt( 'survey_see_ceo' );
	if ( $role === 'hr' )  return (bool) pz_hr_opt( 'survey_see_hr' );

	return false;
}

/** آیا جدول نظرسنجی آماده است؟ */
function pz_hr_survey_ready() {
	global $wpdb;
	if ( ! function_exists( 'pz_sv_table_answers' ) ) return false;
	$t = pz_sv_table_answers();
	return (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) );
}


/* ═══════════════════════════════════════════════════
 *  ۲) خواندن و مرتب‌سازی داده
 *
 *  🔴 امنیت: نام ستون هرگز مستقیم از کاربر گرفته نمی‌شود.
 *  فهرست سفید داریم — هر چیز دیگری به پیش‌فرض برمی‌گردد.
 *  این جلوی تزریق SQL را می‌گیرد.
 * ═══════════════════════════════════════════════════ */

/**
 * ستون‌های مجاز برای مرتب‌سازی
 *
 * خواستهٔ کارفرما: «یه بخش کشویی باشه بزنه روش نوشته باشه
 * براساس مثلا امتیاز براساس اسم براساس تاریخ بر اساس شماره
 * تماس یا کدملی»
 */
/** چند نظر در هر صفحه — خواستهٔ کارفرما: ۵۰ نفر */
function pz_hr_survey_per_page() {
	return (int) apply_filters( 'pz_hr_survey_per_page', 50 );
}

/** گزینه‌های «تعداد در صفحه» — ۶.۳.۰ (یکسان با سامانهٔ خودرو) */
function pz_hr_survey_per_choices() {
	return [ 25, 50, 100, 200 ];
}

function pz_hr_survey_sort_map() {
	return [
		'date'   => [ 'created_at', 'تاریخ',        'جدیدترین', 'قدیمی‌ترین' ],
		'score'  => [ 'avg_score',  'امتیاز',       'بیشترین',  'کمترین'     ],
		'name'   => [ 'full_name',  'نام',          'الف تا ی', 'ی تا الف'   ],
		'mobile' => [ 'mobile',     'شماره تماس',   'صعودی',    'نزولی'      ],
		'nid'    => [ 'nid',        'کد ملی',       'صعودی',    'نزولی'      ],
	];
}

/** سرستون مرتب‌سازیِ سمت‌سرور برای فهرست نظرات (همهٔ صفحات، نه فقط صفحهٔ جاری). */
function pz_hr_survey_sort_th( $label, $key, $a, $url ) {
	$on = ( $a['sort'] === $key );
	$dir = $on
		? ( $a['dir'] === 'asc' ? 'desc' : 'asc' )
		: ( in_array( $key, [ 'date', 'score' ], true ) ? 'desc' : 'asc' );
	$arrow = $on ? ( $a['dir'] === 'asc' ? ' ▲' : ' ▼' ) : ' ↕';
	$args = [
		'view'    => 'survey',
		'sv'      => 'results',
		'sv_sort' => $key,
		'sv_dir'  => $dir,
		'sv_q'    => $a['q'],
		'sv_p'    => 1,
	];
	if ( ! empty( $a['per'] ) ) $args['sv_per'] = $a['per'];
	$args['sv_all'] = ! empty( $a['all'] ) ? 1 : 0;
	$href = add_query_arg( $args, $url );
	printf(
		'<th class="pzh-th-sort%s"%s><a href="%s" title="%s">%s<span class="pzh-sv-sort-arrow" aria-hidden="true">%s</span></a></th>',
		$on ? ' on' : '',
		$on ? ' aria-sort="' . esc_attr( $a['dir'] === 'asc' ? 'ascending' : 'descending' ) . '"' : '',
		esc_url( $href ),
		esc_attr( 'مرتب‌سازی بر اساس ' . $label ),
		esc_html( $label ),
		esc_html( $arrow )
	);
}

/**
 * خواندن نظرها با مرتب‌سازی و جستجو
 *
 * @param string $sort  کلید از pz_hr_survey_sort_map
 * @param string $dir   'desc' یا 'asc'
 * @param string $q     عبارت جستجو
 * @return array
 */
function pz_hr_survey_rows( $sort = 'date', $dir = 'desc', $q = '' ) {
	global $wpdb;

	if ( ! pz_hr_survey_ready() ) return [];

	$map = pz_hr_survey_sort_map();

	/* 🔒 فهرست سفید — نام ستون هرگز از ورودی کاربر نمی‌آید */
	$col = isset( $map[ $sort ] ) ? $map[ $sort ][0] : 'created_at';
	$ord = ( strtolower( $dir ) === 'asc' ) ? 'ASC' : 'DESC';

	$t     = pz_sv_table_answers();
	$where = '';
	$args  = [];

	if ( $q !== '' ) {
		$like  = '%' . $wpdb->esc_like( $q ) . '%';
		$where = 'WHERE full_name LIKE %s OR mobile LIKE %s OR nid LIKE %s';
		$args  = [ $like, $like, $like ];
	}

	/* ترتیب دوم روی id تا نتیجه پایدار بماند
	   (اگر دو ردیف مقدار یکسان داشته باشند) */
	$sql = "SELECT * FROM {$t} {$where} ORDER BY {$col} {$ord}, id {$ord}";

	if ( $args ) {
		return (array) $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
	}
	return (array) $wpdb->get_results( $sql );
}

/**
 * میانگین هر سؤال + آمار کلی
 *
 * خواستهٔ کارفرما: «میانگین هر سوال هم نمایش بده»
 *
 * @return array [ 'total', 'avg', 'q' => [ qi => ['avg','n','text'] ] ]
 */
function pz_hr_survey_summary() {
	global $wpdb;

	$out = [ 'total' => 0, 'avg' => 0.0, 'q' => [] ];

	if ( ! pz_hr_survey_ready() || ! function_exists( 'pz_sv_questions' ) ) {
		return $out;
	}

	$t         = pz_sv_table_answers();
	$questions = pz_sv_questions();

	$out['total'] = (int)   $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" );
	$out['avg']   = (float) $wpdb->get_var( "SELECT AVG(avg_score) FROM {$t}" );

	/* جمع و شمارش هر سؤال از ستون JSON */
	$acc = [];
	foreach ( array_keys( $questions ) as $qi ) {
		$acc[ $qi ] = [ 'sum' => 0, 'n' => 0 ];
	}

	foreach ( (array) $wpdb->get_col( "SELECT scores FROM {$t}" ) as $json ) {
		$s = json_decode( (string) $json, true );
		if ( ! is_array( $s ) ) continue;
		foreach ( $s as $qi => $v ) {
			$v = (int) $v;
			if ( isset( $acc[ $qi ] ) && $v > 0 ) {
				$acc[ $qi ]['sum'] += $v;
				$acc[ $qi ]['n']++;
			}
		}
	}

	foreach ( $questions as $qi => $text ) {
		$n = $acc[ $qi ]['n'];
		$out['q'][ $qi ] = [
			'text' => $text,
			'n'    => $n,
			'avg'  => $n ? round( $acc[ $qi ]['sum'] / $n, 2 ) : 0.0,
		];
	}

	return $out;
}

/**
 * ماتریس آمار تفصیلی — چند نفر به هر سؤال چه امتیازی دادند
 *
 * 🔄 نسخه ۳.۲۲.۰ — حالا مشخصات کامل هر نفر را نگه می‌دارد.
 *
 * خواستهٔ کارفرما: «تو قسمت آمار تفصیلی تو پیشخوان جزئیات
 * داشت میتونست ببینه، الان اینجا جزئیات نداره»
 *
 * قبلاً فقط رشتهٔ نام بود. حالا مثل پیشخوان چهار ستون دارد:
 * نام · شمارهٔ تماس · کد ملی · تاریخ
 *
 * @return array [ qi => [ stars => [ ['name','mobile','nid','date'] ] ] ]
 */
function pz_hr_survey_matrix() {
	global $wpdb;

	$matrix = [];

	if ( ! pz_hr_survey_ready() || ! function_exists( 'pz_sv_questions' ) ) {
		return $matrix;
	}

	$questions = pz_sv_questions();
	foreach ( array_keys( $questions ) as $qi ) {
		for ( $s = 1; $s <= 5; $s++ ) {
			$matrix[ $qi ][ $s ] = [];
		}
	}

	$t    = pz_sv_table_answers();
	$rows = (array) $wpdb->get_results(
		"SELECT full_name, mobile, nid, scores, created_at
		 FROM {$t} ORDER BY created_at DESC" );

	foreach ( $rows as $r ) {
		$s = json_decode( (string) $r->scores, true );
		if ( ! is_array( $s ) ) continue;

		$person = [
			'name'   => trim( (string) $r->full_name ) ?: '—',
			'mobile' => (string) $r->mobile,
			'nid'    => (string) $r->nid,
			'date'   => (string) $r->created_at,
		];

		foreach ( $s as $qi => $v ) {
			$v = (int) $v;
			if ( isset( $matrix[ $qi ][ $v ] ) ) {
				$matrix[ $qi ][ $v ][] = $person;
			}
		}
	}

	return $matrix;
}


/**
 * نام‌های یک خانهٔ ماتریس — برای خروجی اکسل و Word
 *
 * چون ساختار ماتریس از رشته به آرایه تغییر کرد، این تابع
 * کمکی نام‌ها را بیرون می‌کشد تا کد خروجی‌ها ساده بماند.
 */
function pz_hr_survey_names( $people ) {
	return array_map(
		function ( $p ) {
			return is_array( $p ) ? ( $p['name'] ?? '—' ) : (string) $p;
		},
		(array) $people
	);
}


/* ═══════════════════════════════════════════════════
 *  ۳) پارامترهای نشانی — یک جا خوانده می‌شوند
 * ═══════════════════════════════════════════════════ */

function pz_hr_survey_args() {
	$map = pz_hr_survey_sort_map();

	$sort = isset( $_GET['sv_sort'] ) ? sanitize_key( wp_unslash( $_GET['sv_sort'] ) ) : 'date';
	if ( ! isset( $map[ $sort ] ) ) $sort = 'date';

	$dir = isset( $_GET['sv_dir'] ) ? sanitize_key( wp_unslash( $_GET['sv_dir'] ) ) : 'desc';
	if ( ! in_array( $dir, [ 'asc', 'desc' ], true ) ) $dir = 'desc';

	$q = isset( $_GET['sv_q'] )
		? mb_substr( sanitize_text_field( wp_unslash( $_GET['sv_q'] ) ), 0, 60, 'UTF-8' )
		: '';

	/* صفحه‌بندی — نسخه ۳.۲۳.۱
	   sv_all=1 یعنی «همه در یک صفحه» (برای پرینت و Word) */
	$page = isset( $_GET['sv_p'] ) ? max( 1, (int) $_GET['sv_p'] ) : 1;
	$all  = ! empty( $_GET['sv_all'] );

	/* 📏 ۶.۳.۰ — «تعداد در صفحه» مثل بقیهٔ فهرست‌ها (قانون ۱۲) */
	$per = isset( $_GET['sv_per'] ) ? (int) $_GET['sv_per'] : 0;
	if ( ! in_array( $per, pz_hr_survey_per_choices(), true ) ) $per = 0;

	return [ 'sort' => $sort, 'dir' => $dir, 'q' => $q,
	         'page' => $page, 'all' => $all, 'per' => $per ];
}


/* ═══════════════════════════════════════════════════
 *  ۴) کارت نظرسنجی در صفحهٔ اول کارتابل
 * ═══════════════════════════════════════════════════ */

function pz_hr_survey_card() {

	if ( ! pz_hr_can_see_survey() ) return;

	$sum = pz_hr_survey_summary();
	$url = pz_hr_page_url();
	?>
	<a class="pz-hr-repbanner survey reveal" href="<?php
		echo esc_url( add_query_arg( 'view', 'survey', $url ) ); ?>">
		<span class="ic"><?php echo pz_icon( 'star', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<span class="tx">
			<b><?php echo esc_html( function_exists( 'pz_sv_opt' )
				? ( pz_sv_opt( 'pz_sv_hotel' ) ?: 'نظرسنجی هتل کربلا' )
				: 'نظرسنجی هتل کربلا' ); ?></b>
			<em><?php
				if ( $sum['total'] ) {
					printf(
						'%s نظر ثبت‌شده · میانگین %s از 5 · %s سؤال',
						esc_html( (string) $sum['total'] ),
						esc_html( number_format( $sum['avg'], 2 ) ),
						esc_html( (string) count( $sum['q'] ) )
					);
				} else {
					echo 'هنوز نظری ثبت نشده است';
				}
			?></em>
		</span>
		<span class="go">مشاهده</span>
	</a>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۵) نمای اصلی — دو کارت
 * ═══════════════════════════════════════════════════ */

function pz_hr_view_survey() {

	if ( ! pz_hr_can_see_survey() ) {
		pz_hr_survey_denied();
		return;
	}

	/* کدام زیربخش؟ */
	$sub = isset( $_GET['sv'] ) ? sanitize_key( wp_unslash( $_GET['sv'] ) ) : '';

	if ( $sub === 'results' ) { pz_hr_survey_results(); return; }
	if ( $sub === 'stats' )   { pz_hr_survey_stats();   return; }

	/* ── صفحهٔ دو کارت ── */
	$sum   = pz_hr_survey_summary();
	$url   = pz_hr_page_url();
	$hotel = function_exists( 'pz_sv_opt' )
		? ( pz_sv_opt( 'pz_sv_hotel' ) ?: 'هتل کربلا' ) : 'هتل کربلا';
	?>
	<?php echo pz_back_link( $url, 'بازگشت به کارتابل' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'star', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> نظرسنجی <?php echo esc_html( $hotel ); ?></h2>
		<p class="pz-hr-sub">گزارش رضایت مهمانان — دو نما در دسترس شماست.</p>

		<?php /* ───── سه کارت آمار ───── */ ?>
		<div class="pzh-sv-cards">
			<div class="pzh-sv-card">
				<b><?php echo esc_html( (string) $sum['total'] ); ?></b>
				<span>نظر ثبت‌شده</span>
			</div>
			<div class="pzh-sv-card ok">
				<b><?php echo esc_html( number_format( $sum['avg'], 2 ) ); ?></b>
				<span>میانگین کل (از 5)</span>
			</div>
			<div class="pzh-sv-card blue">
				<b><?php echo esc_html( (string) count( $sum['q'] ) ); ?></b>
				<span>سؤال</span>
			</div>
		</div>

		<?php if ( ! $sum['total'] ) : ?>
			<div class="pz-hr-empty">
				<p>هنوز هیچ نظری ثبت نشده است.</p>
			</div>
		<?php else : ?>

			<?php /* ───── دو کارت اصلی ───── */ ?>
			<div class="pzh-sv-two">

				<a class="pzh-sv-box" href="<?php echo esc_url( add_query_arg(
					[ 'view' => 'survey', 'sv' => 'results' ], $url ) ); ?>">
					<span class="ic"><?php echo pz_icon( 'chart', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<b>نتایج نظرسنجی</b>
					<em>فهرست کامل نظرها · مرتب‌سازی · جستجو ·
						میانگین هر سؤال</em>
					<span class="go">مشاهده</span>
				</a>

				<a class="pzh-sv-box blue" href="<?php echo esc_url( add_query_arg(
					[ 'view' => 'survey', 'sv' => 'stats' ], $url ) ); ?>">
					<span class="ic"><?php echo pz_icon( 'trend', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<b>آمار تفصیلی</b>
					<em>برای هر سؤال، چند نفر چه امتیازی دادند ·
						با نام افراد</em>
					<span class="go">مشاهده</span>
				</a>

			</div>
		<?php endif; ?>
	</div>
	<?php
}


/** پیام رد دسترسی — یک جا تعریف شد تا تکرار نشود */
function pz_hr_survey_denied() {
	?>
	<div class="pz-hr-card reveal">
		<div class="pz-hr-icon"><?php echo pz_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<h2>دسترسی ندارید</h2>
		<p class="pz-hr-sub">نظرسنجی هتل در دسترس شما نیست.</p>
		<?php echo pz_back_link( pz_hr_page_url(), 'بازگشت به کارتابل' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۶) نوار ابزار مشترک — مرتب‌سازی · جستجو · خروجی
 * ═══════════════════════════════════════════════════ */

/**
 * @param string $which 'results' یا 'stats'
 * @param array  $a     خروجی pz_hr_survey_args()
 */
function pz_hr_survey_toolbar( $which, $a ) {

	$map = pz_hr_survey_sort_map();
	$url = pz_hr_page_url();

	/* نشانی خروجی‌ها — nonce دارند */
	$ex = function ( $fmt ) use ( $which, $a ) {
		/* 🔴 خروجی همیشه کل داده را می‌دهد، نه فقط صفحهٔ جاری —
		   وگرنه مدیر فکر می‌کند همه را گرفته ولی ۵۰ تا گرفته. */
		return wp_nonce_url( add_query_arg( [
			'action'  => 'pz_hr_sv_export',
			'what'    => $which,
			'fmt'     => $fmt,
			'sv_sort' => $a['sort'],
			'sv_dir'  => $a['dir'],
			'sv_q'    => $a['q'],
			'sv_all'  => 1,
		], admin_url( 'admin-post.php' ) ), 'pz_hr_sv_export' );
	};
	?>
	<div class="pzh-sv-bar no-print">

		<?php /* ── مرتب‌سازی — فقط در نتایج معنی دارد ── */ ?>
		<?php if ( $which === 'results' ) : ?>
			<form method="get" class="pzh-sv-sort">
				<input type="hidden" name="view" value="survey">
				<input type="hidden" name="sv"   value="results">
				<?php /* با هر جستجو/مرتب‌سازی به صفحهٔ ۱ برگرد */ ?>
				<input type="hidden" name="sv_p"  value="1">

				<label>مرتب بر اساس
					<select name="sv_sort" onchange="this.form.submit()">
						<?php foreach ( $map as $k => $m ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"
								<?php selected( $a['sort'], $k ); ?>>
								<?php echo esc_html( $m[1] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>

				<label>ترتیب
					<select name="sv_dir" onchange="this.form.submit()">
						<option value="desc" <?php selected( $a['dir'], 'desc' ); ?>>
							<?php echo esc_html( $map[ $a['sort'] ][2] ); ?>
						</option>
						<option value="asc" <?php selected( $a['dir'], 'asc' ); ?>>
							<?php echo esc_html( $map[ $a['sort'] ][3] ); ?>
						</option>
					</select>
				</label>

				<label class="pzh-sv-search">
					<input type="search" name="sv_q" value="<?php echo esc_attr( $a['q'] ); ?>"
					       placeholder="جستجوی نام، موبایل یا کد ملی…">
				</label>

				<?php /* 📏 ۶.۳.۰ — «تعداد در صفحه» مثل بقیهٔ فهرست‌ها (قانون ۱۲) */ ?>
				<label>تعداد در صفحه
					<select name="sv_per" onchange="this.form.submit()">
						<?php $pz_per_now = $a['per'] ?: pz_hr_survey_per_page();
						foreach ( pz_hr_survey_per_choices() as $opt ) : ?>
							<option value="<?php echo (int) $opt; ?>"
								<?php selected( $pz_per_now, $opt ); ?>><?php
								echo esc_html( pz_sv_fa_num( $opt ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>

				<button type="submit" class="pz-hr-minibtn">جستجو</button>

				<?php if ( $a['q'] !== '' || $a['sort'] !== 'date' || $a['dir'] !== 'desc' ) : ?>
					<a class="pz-hr-minibtn" href="<?php echo esc_url( add_query_arg(
						[ 'view' => 'survey', 'sv' => 'results' ], $url ) ); ?>">پاک کردن</a>
				<?php endif; ?>
			</form>
		<?php endif; ?>

		<?php /* ── خروجی‌ها ── */ ?>
		<div class="pzh-sv-out">
			<a class="pz-hr-minibtn" href="<?php echo esc_url( $ex( 'csv' ) ); ?>"><?php echo pz_icon( 'chart', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> اکسل</a>
			<a class="pz-hr-minibtn" href="<?php echo esc_url( $ex( 'doc' ) ); ?>"><?php echo pz_icon( 'doc', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Word</a>
			<?php if ( function_exists( 'pz_print_btn_on' ) && pz_print_btn_on( 'survey' ) ) : /* 🖨 ۳.۵۳.۰ */ ?>
				<button type="button" class="pz-hr-minibtn"
				        onclick="window.print()"><?php echo pz_icon( 'print', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> پرینت</button>
			<?php endif; ?>
		</div>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۷) نمای «نتایج نظرسنجی»
 * ═══════════════════════════════════════════════════ */

function pz_hr_survey_results() {

	if ( ! pz_hr_can_see_survey() ) { pz_hr_survey_denied(); return; }

	$a   = pz_hr_survey_args();
	$all = pz_hr_survey_rows( $a['sort'], $a['dir'], $a['q'] );
	$sum = pz_hr_survey_summary();
	$url = pz_hr_page_url();

	/* ── صفحه‌بندی — نسخه ۳.۲۳.۱ ──
	   خواستهٔ کارفرما: ۵۰ نفر در هر صفحه.
	   دلیل فنی هم دارد: کارت ۱۲۵ ردیفی ≈ ۶۲۰۰ پیکسل بود که
	   باگ ۴۷ را می‌ساخت. با ۵۰ ردیف ≈ ۲۶۰۰ پیکسل می‌شود. */
	$total   = count( $all );
	$per     = $a['per'] ?: pz_hr_survey_per_page();
	$pages   = max( 1, (int) ceil( $total / $per ) );
	$cur     = min( $a['page'], $pages );
	$show_all = $a['all'];

	$rows   = $show_all ? $all : array_slice( $all, ( $cur - 1 ) * $per, $per );
	$offset = $show_all ? 0 : ( $cur - 1 ) * $per;
	?>
	<?php echo pz_back_link( add_query_arg( 'view', 'survey', $url ),
		'بازگشت به نظرسنجی', [ 'class' => 'no-print' ] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="pz-hr-card reveal pzh-sv-wrap">

		<div class="pzh-sv-head">
			<h2><?php echo pz_icon( 'chart', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> نتایج نظرسنجی</h2>
			<span class="pzh-sv-date">تاریخ گزارش:
				<?php echo esc_html( date_i18n( 'Y/m/d — H:i' ) ); ?></span>
		</div>

		<?php /* ───── 📊 ۶.۳.۰ کارت‌های آمار — مثل سامانهٔ خودرو (قانون ۱۲) ───── */ ?>
		<?php
		$sv_best = [ 'name' => '—', 'avg' => 0 ];
		$sv_wrst = [ 'name' => '—', 'avg' => 6 ];
		foreach ( $sum['q'] as $qq ) {
			if ( empty( $qq['n'] ) ) continue;
			if ( $qq['avg'] > $sv_best['avg'] ) $sv_best = [ 'name' => $qq['text'] ?? '—', 'avg' => $qq['avg'] ];
			if ( $qq['avg'] < $sv_wrst['avg'] ) $sv_wrst = [ 'name' => $qq['text'] ?? '—', 'avg' => $qq['avg'] ];
		}
		if ( $sv_wrst['avg'] > 5 ) $sv_wrst = [ 'name' => '—', 'avg' => 0 ];
		?>
		<div class="pzh-car-cards no-print">
			<div class="pzh-car-card"><b><?php echo esc_html( pz_sv_fa_num( (int) $sum['total'] ) ); ?></b>
				<span>کل پاسخ‌ها</span></div>
			<div class="pzh-car-card ok"><b><?php
				echo esc_html( pz_sv_fa_num( number_format( (float) $sum['avg'], 2 ) ) ); ?></b>
				<span>میانگین کل از ۵</span></div>
			<div class="pzh-car-card wait"><b><?php
				echo esc_html( pz_sv_fa_num( count( $sum['q'] ) ) ); ?></b>
				<span>شمار پرسش‌ها</span></div>
			<div class="pzh-car-card avg"><b><?php
				echo esc_html( pz_sv_fa_num( number_format( (float) $sv_best['avg'], 2 ) ) ); ?></b>
				<span>بهترین پرسش</span></div>
			<div class="pzh-car-card none"><b><?php
				echo esc_html( pz_sv_fa_num( number_format( (float) $sv_wrst['avg'], 2 ) ) ); ?></b>
				<span>ضعیف‌ترین پرسش</span></div>
		</div>

		<?php /* ───── 🗂 ۶.۳.۰ زبانه‌ها — مثل بقیهٔ فهرست‌ها ───── */ ?>
		<div class="pzh-car-tabs no-print">
			<a class="pzh-car-tab on" href="<?php echo esc_url( add_query_arg(
				[ 'view' => 'survey', 'sv' => 'results' ], $url ) ); ?>">فهرست پاسخ‌ها
				<span>(<?php echo esc_html( pz_sv_fa_num( $total ) ); ?>)</span></a>
			<a class="pzh-car-tab" href="<?php echo esc_url( add_query_arg(
				'view', 'survey', $url ) ); ?>">خلاصهٔ نظرسنجی</a>
		</div>

		<?php pz_hr_survey_toolbar( 'results', $a ); ?>

		<?php /* ───── میانگین هر سؤال ───── */ ?>
		<h3 class="pzh-sv-h3">میانگین هر سؤال</h3>
		<div class="pzh-sv-tbl">
		<table>
			<thead><tr>
				<th style="width:42px">#</th>
				<th>سؤال</th>
				<th style="width:150px">میانگین</th>
				<th style="width:90px">پاسخ</th>
			</tr></thead>
			<tbody>
			<?php $n = 0; foreach ( $sum['q'] as $qi => $q ) : $n++;
				$pct = $q['avg'] > 0 ? ( $q['avg'] / 5 * 100 ) : 0;
				$cls = $q['avg'] >= 4 ? 'good' : ( $q['avg'] >= 3 ? 'mid' : 'bad' );
				?>
				<tr>
					<td><?php echo esc_html( (string) $n ); ?></td>
					<td><?php echo esc_html( $q['text'] ); ?></td>
					<td>
						<div class="pzh-sv-meter <?php echo esc_attr( $cls ); ?>">
							<i style="width:<?php echo esc_attr( (string) round( $pct ) ); ?>%"></i>
						</div>
						<b class="pzh-sv-num <?php echo esc_attr( $cls ); ?>">
							<?php echo esc_html( number_format( $q['avg'], 2 ) ); ?></b>
					</td>
					<td><?php echo esc_html( (string) $q['n'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>

		<?php /* ───── فهرست نظرها ───── */ ?>
		<h3 class="pzh-sv-h3">
			فهرست نظرها
			<span class="pzh-sv-count"><?php
				if ( $show_all || $pages === 1 ) {
					printf( '%s مورد', esc_html( (string) $total ) );
				} else {
					printf( 'نمایش %s تا %s از %s مورد',
						esc_html( (string) ( $offset + 1 ) ),
						esc_html( (string) ( $offset + count( $rows ) ) ),
						esc_html( (string) $total ) );
				}
			?></span>
		</h3>

		<?php if ( ! $rows ) : ?>
			<div class="pz-hr-empty"><p>موردی پیدا نشد.</p></div>
		<?php else : ?>
			<?php /* 📄 ۶.۲.۰ — کارفرما: «شماره صفحه هم بالا هم پایین».
			        همان نوار، بدون دوباره‌نویسی، در یک تابع بی‌نام بسته شد
			        و دو بار (بالای جدول و پایین جدول) چاپ می‌شود. */ ?>
			<?php $pz_sv_pager = function () use ( $url, $a, $pages, $cur, $per, $total, $show_all ) { ?>
			<?php if ( $pages > 1 ) : ?>
				<?php
				/* پیوند هر صفحه — همهٔ پارامترهای فعلی حفظ می‌شوند */
				$lnk = function ( $args ) use ( $url, $a ) {
					return esc_url( add_query_arg( array_merge( [
						'view'    => 'survey',
						'sv'      => 'results',
						'sv_sort' => $a['sort'],
						'sv_dir'  => $a['dir'],
						'sv_q'    => $a['q'],
					], $args ), $url ) );
				};
				?>
				<div class="pzh-sv-pager no-print">

					<?php if ( $show_all ) : ?>
						<a class="pz-hr-minibtn" href="<?php echo $lnk( [ 'sv_p' => 1 ] ); ?>">
							صفحه‌بندی (<?php echo esc_html( (string) $per ); ?> تایی)</a>
						<span class="pz-hr-dim sm">همهٔ
							<?php echo esc_html( (string) $total ); ?> مورد نمایش داده شده</span>

					<?php else : ?>
						<?php if ( $cur > 1 ) : ?>
							<a class="pz-hr-minibtn" href="<?php
								echo $lnk( [ 'sv_p' => $cur - 1 ] ); ?>">قبلی</a>
						<?php endif; ?>

						<?php
						/* حداکثر ۷ شماره نشان بده تا نوار شلوغ نشود */
						$from = max( 1, $cur - 3 );
						$to   = min( $pages, $from + 6 );
						$from = max( 1, $to - 6 );

						if ( $from > 1 ) : ?>
							<a class="pzh-sv-pg" href="<?php echo $lnk( [ 'sv_p' => 1 ] ); ?>"><?php
							echo esc_html( pz_sv_fa_num( 1 ) ); ?></a>
							<span class="pzh-sv-gap">…</span>
						<?php endif; ?>

						<?php for ( $i = $from; $i <= $to; $i++ ) : ?>
							<?php if ( $i === $cur ) : ?>
								<span class="pzh-sv-pg on"><?php echo esc_html( pz_sv_fa_num( $i ) ); ?></span>
							<?php else : ?>
								<a class="pzh-sv-pg" href="<?php echo $lnk( [ 'sv_p' => $i ] ); ?>"><?php
									echo esc_html( pz_sv_fa_num( $i ) ); ?></a>
							<?php endif; ?>
						<?php endfor; ?>

						<?php if ( $to < $pages ) : ?>
							<span class="pzh-sv-gap">…</span>
							<a class="pzh-sv-pg" href="<?php echo $lnk( [ 'sv_p' => $pages ] ); ?>"><?php
								echo esc_html( pz_sv_fa_num( $pages ) ); ?></a>
						<?php endif; ?>

						<?php if ( $cur < $pages ) : ?>
							<a class="pz-hr-minibtn" href="<?php
								echo $lnk( [ 'sv_p' => $cur + 1 ] ); ?>">بعدی</a>
						<?php endif; ?>

						<?php /* برای پرینت و مرور یکجا */ ?>
						<a class="pz-hr-minibtn" href="<?php
							echo $lnk( [ 'sv_all' => 1 ] ); ?>">همه در یک صفحه</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<?php }; ?>

			<?php $pz_sv_pager(); ?>

			<div class="pzh-sv-tbl">
			<table class="pzh-sv-list" data-rsz="karbala-list">
				<thead><tr>
					<th style="width:42px">#</th>
					<?php pz_hr_survey_sort_th( 'نام و نام خانوادگی', 'name', $a, $url ); ?>
					<?php pz_hr_survey_sort_th( 'موبایل', 'mobile', $a, $url ); ?>
					<?php pz_hr_survey_sort_th( 'کد ملی', 'nid', $a, $url ); ?>
					<?php pz_hr_survey_sort_th( 'میانگین', 'score', $a, $url ); ?>
					<?php pz_hr_survey_sort_th( 'تاریخ', 'date', $a, $url ); ?>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $i => $r ) :
					$av  = (float) $r->avg_score;
					$cls = $av >= 4 ? 'good' : ( $av >= 3 ? 'mid' : 'bad' );
					?>
					<tr>
						<td><?php echo esc_html( (string) ( $offset + $i + 1 ) ); ?></td>
						<td><b><?php echo esc_html( $r->full_name ?: '—' ); ?></b></td>
						<td dir="ltr" class="pzh-sv-mobile"><?php echo esc_html( $r->mobile ); ?></td>
						<td dir="ltr" class="pzh-sv-nid"><?php echo esc_html( $r->nid ); ?></td>
						<td><b class="pzh-sv-num <?php echo esc_attr( $cls ); ?>">
							<?php echo esc_html( number_format( $av, 2 ) ); ?></b></td>
						<td dir="ltr"><?php echo esc_html(
							date_i18n( 'Y/m/d H:i', strtotime( $r->created_at ) ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
			<?php /* ───── نوار صفحه‌بندی — نسخه ۳.۲۳.۱ ───── */ ?>
			<?php $pz_sv_pager(); ?>

		<?php endif; ?>

		<p class="pzh-sv-foot">رفاه‌یار ·
			گزارش نظرسنجی · محرمانه</p>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۸) نمای «آمار تفصیلی»
 * ═══════════════════════════════════════════════════ */

function pz_hr_survey_stats() {

	if ( ! pz_hr_can_see_survey() ) { pz_hr_survey_denied(); return; }

	$a      = pz_hr_survey_args();
	$sum    = pz_hr_survey_summary();
	$matrix = pz_hr_survey_matrix();
	$url    = pz_hr_page_url();
	?>
	<?php echo pz_back_link( add_query_arg( 'view', 'survey', $url ),
		'بازگشت به نظرسنجی', [ 'class' => 'no-print' ] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="pz-hr-card reveal pzh-sv-wrap">

		<div class="pzh-sv-head">
			<h2><?php echo pz_icon( 'trend', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> آمار تفصیلی</h2>
			<span class="pzh-sv-date">تاریخ گزارش:
				<?php echo esc_html( date_i18n( 'Y/m/d — H:i' ) ); ?></span>
		</div>

		<?php pz_hr_survey_toolbar( 'stats', $a ); ?>

		<div class="pzh-sv-note">
			<p class="pz-hr-dim">برای هر سؤال، تعداد افرادی که هر امتیاز را
				داده‌اند. با دکمهٔ «مشاهده» نام و مشخصات افراد دیده می‌شود.
				مجموع شرکت‌کنندگان:
				<b><?php echo esc_html( (string) $sum['total'] ); ?></b> نفر.</p>

			<?php if ( $sum['total'] ) : ?>
				<button type="button" class="pz-hr-minibtn no-print"
				        id="pzhSvAll" data-state="closed">باز کردن همهٔ جزئیات</button>
			<?php endif; ?>
		</div>

		<?php if ( ! $sum['total'] ) : ?>
			<div class="pz-hr-empty"><p>هنوز نظری ثبت نشده است.</p></div>
		<?php else : ?>

			<?php $qn = 0; foreach ( $sum['q'] as $qi => $q ) : $qn++;
				$labels = function_exists( 'pz_sv_star_labels' )
					? pz_sv_star_labels( $qi ) : [];
				$cls = $q['avg'] >= 4 ? 'good' : ( $q['avg'] >= 3 ? 'mid' : 'bad' );
				?>
				<div class="pzh-sv-q">
					<div class="pzh-sv-q-h">
						<span class="pzh-sv-q-n"><?php echo esc_html( (string) $qn ); ?></span>
						<b><?php echo esc_html( $q['text'] ); ?></b>
						<span class="pzh-sv-q-avg <?php echo esc_attr( $cls ); ?>">
							<?php echo esc_html( number_format( $q['avg'], 2 ) ); ?> ★
						</span>
					</div>

					<div class="pzh-sv-tbl">
					<table>
						<thead><tr>
							<th style="width:165px">امتیاز</th>
							<th style="width:80px">تعداد</th>
							<th style="width:90px">درصد</th>
							<th>نمودار</th>
							<th style="width:120px" class="no-print">جزئیات</th>
						</tr></thead>
						<tbody>
						<?php for ( $s = 5; $s >= 1; $s-- ) :
							$people = $matrix[ $qi ][ $s ] ?? [];
							$c      = count( $people );
							$pct    = $q['n'] ? round( $c / $q['n'] * 100 ) : 0;
							$rid    = 'pzhd-' . (int) $qi . '-' . (int) $s;
							?>
							<tr>
								<td>
									<b><?php echo esc_html( (string) $s ); ?> ★</b>
									<?php if ( ! empty( $labels[ $s ] ) ) : ?>
										<span class="pz-hr-dim sm"><?php
											echo esc_html( $labels[ $s ] ); ?></span>
									<?php endif; ?>
								</td>
								<td><b><?php echo esc_html( (string) $c ); ?></b></td>
								<td><?php echo esc_html( (string) $pct ); ?>٪</td>
								<td>
									<div class="pzh-sv-meter s<?php echo esc_attr( (string) $s ); ?>">
										<i style="width:<?php echo esc_attr( (string) $pct ); ?>%"></i>
									</div>
								</td>

								<?php /* 🔄 نسخه ۳.۲۲.۰ — دکمهٔ جزئیات
								        خواستهٔ کارفرما: «تو پیشخوان جزئیات داشت
								        … الان اینجا جزئیات نداره اینم اضافه کن» */ ?>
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

							<?php /* ردیف جزئیات — پیش‌فرض بسته، در پرینت باز */ ?>
							<?php if ( $c ) : ?>
								<tr id="<?php echo esc_attr( $rid ); ?>"
								    class="pzh-sv-detail" hidden>
									<td colspan="5">
										<div class="pzh-sv-detail-h">
											افرادی که <b><?php echo esc_html( (string) $s ); ?> ستاره</b>
											<?php if ( ! empty( $labels[ $s ] ) ) : ?>
												(<?php echo esc_html( $labels[ $s ] ); ?>)
											<?php endif; ?>
											داده‌اند — <?php echo esc_html( (string) $c ); ?> نفر
										</div>

										<div class="pzh-sv-tbl inner">
										<table class="pzh-sv-people">
											<thead><tr>
												<th style="width:6%">#</th>
												<th style="width:30%">نام و نام خانوادگی</th>
												<th class="pzh-sv-mobile" style="width:22%">شمارهٔ تماس</th>
												<th class="pzh-sv-nid" style="width:22%">کد ملی</th>
												<th class="pzh-sv-date-col" style="width:20%">تاریخ</th>
											</tr></thead>
											<tbody>
											<?php foreach ( $people as $k => $p ) : ?>
												<tr>
													<td><?php echo esc_html( (string) ( $k + 1 ) ); ?></td>
													<td><b><?php echo esc_html( $p['name'] ?? '—' ); ?></b></td>
													<td dir="ltr" class="mono pzh-sv-mobile"><?php
														echo esc_html( $p['mobile'] ?? '' ); ?></td>
													<td dir="ltr" class="mono pzh-sv-nid"><?php
														echo esc_html( $p['nid'] ?? '' ); ?></td>
													<td dir="ltr" class="mono pzh-sv-date-col"><?php
														echo esc_html( ! empty( $p['date'] )
															? date_i18n( 'Y/m/d', strtotime( $p['date'] ) )
															: '—' ); ?></td>
												</tr>
											<?php endforeach; ?>
											</tbody>
										</table>
										</div>
									</td>
								</tr>
							<?php endif; ?>
						<?php endfor; ?>
						</tbody>
					</table>
					</div>
				</div>
			<?php endforeach; ?>

		<?php endif; ?>

		<p class="pzh-sv-foot">رفاه‌یار ·
			آمار تفصیلی نظرسنجی · محرمانه</p>
	</div>

	<?php /* باز و بستهٔ جزئیات — نسخه ۳.۲۲.۰
	        بدون وابستگی به جی‌کوئری تا در هر حالتی کار کند. */ ?>
	<script>
	(function(){
		var btns = document.querySelectorAll('.pzh-sv-toggle');
		if (!btns.length) return;

		function setOpen(btn, open){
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
				setOpen(b, b.getAttribute('aria-expanded') !== 'true');
			});
		});

		/* دکمهٔ «باز کردن همه» */
		var all = document.getElementById('pzhSvAll');
		if (all) {
			all.addEventListener('click', function(){
				var open = all.dataset.state !== 'open';
				btns.forEach(function(b){ setOpen(b, open); });
				all.dataset.state = open ? 'open' : 'closed';
				all.textContent = open ? 'بستن همهٔ جزئیات' : 'باز کردن همهٔ جزئیات';
			});
		}

		/* هنگام چاپ، همهٔ جزئیات باز شوند — خواستهٔ کارفرما */
		window.addEventListener('beforeprint', function(){
			btns.forEach(function(b){
				var r = document.getElementById(b.dataset.target);
				if (r) { r.dataset.wasHidden = r.hidden ? '1' : '0'; r.hidden = false; }
			});
		});
		window.addEventListener('afterprint', function(){
			btns.forEach(function(b){
				var r = document.getElementById(b.dataset.target);
				if (r && r.dataset.wasHidden === '1') r.hidden = true;
			});
		});
	})();
	</script>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۹) خروجی اکسل و Word
 *
 *  🔴 امنیت — سه لایه:
 *    ۱ nonce
 *    ۲ بررسی نقش و تنظیم دسترسی
 *    ۳ نام فایل ساخته می‌شود، از ورودی نمی‌آید
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_post_pz_hr_sv_export', 'pz_hr_survey_export' );

function pz_hr_survey_export() {

	check_admin_referer( 'pz_hr_sv_export' );

	if ( ! pz_hr_can_see_survey() && ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	$what = isset( $_GET['what'] ) ? sanitize_key( wp_unslash( $_GET['what'] ) ) : 'results';
	$fmt  = isset( $_GET['fmt'] )  ? sanitize_key( wp_unslash( $_GET['fmt'] ) )  : 'csv';

	if ( ! in_array( $what, [ 'results', 'stats' ], true ) ) $what = 'results';
	if ( ! in_array( $fmt,  [ 'csv', 'doc' ],       true ) ) $fmt  = 'csv';

	$a = pz_hr_survey_args();

	if ( $fmt === 'doc' ) {
		pz_hr_survey_export_doc( $what, $a );
	} else {
		pz_hr_survey_export_csv( $what, $a );
	}
	exit;
}


/** خروجی CSV — با BOM تا اکسل فارسی را درست بخواند */
function pz_hr_survey_export_csv( $what, $a ) {

	$name = ( $what === 'stats' ? 'amar-tafsili-' : 'natayej-' ) . date( 'Ymd-Hi' );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=' . $name . '.csv' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );   /* BOM — بدون این، فارسی در اکسل خراب می‌شود */

	$sum = pz_hr_survey_summary();

	if ( $what === 'stats' ) {

		fputcsv( $out, [ 'شماره سؤال', 'متن سؤال', 'امتیاز', 'برچسب',
		                 'تعداد', 'درصد', 'نام افراد' ] );

		$matrix = pz_hr_survey_matrix();
		$qn     = 0;

		foreach ( $sum['q'] as $qi => $q ) {
			$qn++;
			$labels = function_exists( 'pz_sv_star_labels' ) ? pz_sv_star_labels( $qi ) : [];

			for ( $s = 5; $s >= 1; $s-- ) {
				$people = $matrix[ $qi ][ $s ] ?? [];
				$c      = count( $people );
				$pct    = $q['n'] ? round( $c / $q['n'] * 100 ) : 0;

				fputcsv( $out, [
					$qn,
					$q['text'],
					$s,
					$labels[ $s ] ?? '',
					$c,
					$pct . '%',
					implode( '، ', pz_hr_survey_names( $people ) ),
				] );
			}
		}

	} else {

		$head = [ 'ردیف', 'نام و نام خانوادگی', 'موبایل', 'کد ملی', 'میانگین' ];
		foreach ( $sum['q'] as $q ) $head[] = $q['text'];
		$head[] = 'تاریخ';
		fputcsv( $out, $head );

		$rows = pz_hr_survey_rows( $a['sort'], $a['dir'], $a['q'] );

		foreach ( $rows as $i => $r ) {
			$scores = json_decode( (string) $r->scores, true );
			$line   = [
				$i + 1,
				$r->full_name,
				$r->mobile,
				$r->nid,
				number_format( (float) $r->avg_score, 2 ),
			];
			foreach ( array_keys( $sum['q'] ) as $qi ) {
				$line[] = isset( $scores[ $qi ] ) ? (int) $scores[ $qi ] : '';
			}
			$line[] = date_i18n( 'Y/m/d H:i', strtotime( $r->created_at ) );
			fputcsv( $out, $line );
		}
	}

	fclose( $out );
}


/**
 * خروجی Word — گزارش رسمی
 *
 * چرا HTML با پسوند .doc و نه فایل واقعی docx؟
 * چون ساخت docx نیاز به کتابخانهٔ بیرونی دارد که روی هاست
 * نصب نیست. Word فایل HTML را بی‌عیب باز می‌کند و کاربر
 * می‌تواند ویرایش، چاپ و امضا کند — همان چیزی که لازم است.
 */
function pz_hr_survey_export_doc( $what, $a ) {

	$sum   = pz_hr_survey_summary();
	$hotel = function_exists( 'pz_sv_opt' )
		? ( pz_sv_opt( 'pz_sv_hotel' ) ?: 'هتل کربلا' ) : 'هتل کربلا';

	$title = ( $what === 'stats' ) ? 'آمار تفصیلی نظرسنجی' : 'نتایج نظرسنجی';
	$name  = ( $what === 'stats' ? 'amar-tafsili-' : 'natayej-' ) . date( 'Ymd-Hi' );

	nocache_headers();
	header( 'Content-Type: application/msword; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=' . $name . '.doc' );

	echo "\xEF\xBB\xBF";
	?>
<html xmlns:w="urn:schemas-microsoft-com:office:word"><head>
<meta charset="utf-8">
<style>
 @page{size:A4;margin:2cm}
 body{font-family:Tahoma,Arial;direction:rtl;font-size:11pt;line-height:1.7}
 .hdr{text-align:center;border-bottom:2pt solid #2e9f8b;padding-bottom:10pt;
      margin-bottom:16pt}
 .hdr h1{font-size:16pt;color:#1d6b5c;margin:0 0 4pt}
 .hdr .co{font-size:10pt;color:#555}
 .meta{background:#f2f8f7;border:1pt solid #cfe3df;padding:8pt 12pt;
       margin-bottom:14pt;font-size:10pt}
 h2{font-size:13pt;color:#1d6b5c;border-bottom:1pt solid #cfe3df;
    padding-bottom:4pt;margin:16pt 0 8pt}
 table{width:100%;border-collapse:collapse;font-size:10pt;margin-bottom:12pt}
 th{background:#e8f3f1;border:1pt solid #9dc7bf;padding:6pt;text-align:right;
    font-size:9.5pt}
 td{border:1pt solid #cfe3df;padding:5pt 6pt;text-align:right}
 .num{font-weight:bold}
 .good{color:#1d6b5c}.mid{color:#a8730f}.bad{color:#a32a24}
 .qt{margin:14pt 0 5pt;font-size:11pt;color:#1d6b5c}
 .dt{margin:9pt 0 3pt;font-size:9.5pt;color:#555}
 .mini{font-size:8.5pt;margin-bottom:9pt}
 .mini td{padding:3pt 5pt}
 .mini th{padding:4pt 5pt;font-size:8.5pt}
 .sign{margin-top:36pt;font-size:10pt}
 .sign td{border:0;padding-top:28pt}
 .foot{margin-top:20pt;padding-top:8pt;border-top:1pt solid #cfe3df;
       font-size:8.5pt;color:#777;text-align:center}
</style></head><body>

<div class="hdr">
  <h1><?php echo esc_html( $title . ' — ' . $hotel ); ?></h1>
  <div class="co">شرکت رفاه‌یار</div>
</div>

<div class="meta">
  <b>تاریخ گزارش:</b> <?php echo esc_html( date_i18n( 'Y/m/d — H:i' ) ); ?> &nbsp;·&nbsp;
  <b>تعداد شرکت‌کنندگان:</b> <?php echo esc_html( (string) $sum['total'] ); ?> نفر &nbsp;·&nbsp;
  <b>میانگین کل:</b> <?php echo esc_html( number_format( $sum['avg'], 2 ) ); ?> از 5
</div>

<h2>میانگین هر سؤال</h2>
<table>
  <tr><th style="width:8%">#</th><th>سؤال</th>
      <th style="width:16%">میانگین</th><th style="width:14%">پاسخ</th></tr>
  <?php $n = 0; foreach ( $sum['q'] as $q ) : $n++;
    $cls = $q['avg'] >= 4 ? 'good' : ( $q['avg'] >= 3 ? 'mid' : 'bad' ); ?>
  <tr>
    <td><?php echo esc_html( (string) $n ); ?></td>
    <td><?php echo esc_html( $q['text'] ); ?></td>
    <td class="num <?php echo esc_attr( $cls ); ?>">
        <?php echo esc_html( number_format( $q['avg'], 2 ) ); ?></td>
    <td><?php echo esc_html( (string) $q['n'] ); ?></td>
  </tr>
  <?php endforeach; ?>
</table>

<?php if ( $what === 'stats' ) :
  $matrix = pz_hr_survey_matrix(); $qn = 0; ?>

  <h2>آمار تفصیلی هر سؤال</h2>
  <?php foreach ( $sum['q'] as $qi => $q ) : $qn++;
    $labels = function_exists( 'pz_sv_star_labels' ) ? pz_sv_star_labels( $qi ) : []; ?>

    <p class="qt"><b><?php echo esc_html( $qn . ') ' . $q['text'] ); ?></b>
      &nbsp;—&nbsp; میانگین <?php echo esc_html( number_format( $q['avg'], 2 ) ); ?></p>

    <table>
      <tr><th style="width:34%">امتیاز</th><th style="width:16%">تعداد</th>
          <th style="width:16%">درصد</th><th>نمودار</th></tr>
      <?php for ( $s = 5; $s >= 1; $s-- ) :
        $people = $matrix[ $qi ][ $s ] ?? [];
        $c = count( $people );
        $pct = $q['n'] ? round( $c / $q['n'] * 100 ) : 0; ?>
      <tr>
        <td><?php echo esc_html( $s . ' ★ ' . ( $labels[ $s ] ?? '' ) ); ?></td>
        <td class="num"><?php echo esc_html( (string) $c ); ?></td>
        <td><?php echo esc_html( $pct . '٪' ); ?></td>
        <td><?php /* نوار متنی — Word نوار CSS را درست نشان نمی‌دهد */
          echo esc_html( str_repeat( '█', (int) round( $pct / 5 ) ) ); ?></td>
      </tr>
      <?php endfor; ?>
    </table>

    <?php /* 🔄 نسخه ۳.۲۲.۰ — جدول جزئیات با مشخصات کامل
            خواستهٔ کارفرما: جزئیات در نسخهٔ چاپی هم باشد */ ?>
    <?php for ( $s = 5; $s >= 1; $s-- ) :
      $people = $matrix[ $qi ][ $s ] ?? [];
      if ( ! $people ) continue; ?>
      <p class="dt">افرادی که <b><?php echo esc_html( (string) $s ); ?> ستاره</b>
        <?php if ( ! empty( $labels[ $s ] ) ) : ?>
          (<?php echo esc_html( $labels[ $s ] ); ?>)
        <?php endif; ?>
        داده‌اند — <?php echo esc_html( (string) count( $people ) ); ?> نفر</p>
      <table class="mini">
        <tr><th style="width:7%">#</th><th>نام و نام خانوادگی</th>
            <th style="width:18%">شمارهٔ تماس</th><th style="width:17%">کد ملی</th>
            <th style="width:16%">تاریخ</th></tr>
        <?php foreach ( $people as $k => $p ) : ?>
        <tr>
          <td><?php echo esc_html( (string) ( $k + 1 ) ); ?></td>
          <td><?php echo esc_html( $p['name'] ?? '—' ); ?></td>
          <td><?php echo esc_html( $p['mobile'] ?? '' ); ?></td>
          <td><?php echo esc_html( $p['nid'] ?? '' ); ?></td>
          <td><?php echo esc_html( ! empty( $p['date'] )
              ? date_i18n( 'Y/m/d', strtotime( $p['date'] ) ) : '—' ); ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
    <?php endfor; ?>

  <?php endforeach; ?>

<?php else :
  $rows = pz_hr_survey_rows( $a['sort'], $a['dir'], $a['q'] ); ?>

  <h2>فهرست نظرها (<?php echo esc_html( (string) count( $rows ) ); ?> مورد)</h2>
  <table>
    <tr><th style="width:6%">#</th><th>نام و نام خانوادگی</th>
        <th style="width:15%">موبایل</th><th style="width:14%">کد ملی</th>
        <th style="width:12%">میانگین</th><th style="width:17%">تاریخ</th></tr>
    <?php foreach ( $rows as $i => $r ) :
      $av = (float) $r->avg_score;
      $cls = $av >= 4 ? 'good' : ( $av >= 3 ? 'mid' : 'bad' ); ?>
    <tr>
      <td><?php echo esc_html( (string) ( $i + 1 ) ); ?></td>
      <td><?php echo esc_html( $r->full_name ?: '—' ); ?></td>
      <td><?php echo esc_html( $r->mobile ); ?></td>
      <td><?php echo esc_html( $r->nid ); ?></td>
      <td class="num <?php echo esc_attr( $cls ); ?>">
          <?php echo esc_html( number_format( $av, 2 ) ); ?></td>
      <td><?php echo esc_html( date_i18n( 'Y/m/d H:i', strtotime( $r->created_at ) ) ); ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>

<table class="sign">
  <tr>
    <td style="width:50%">تهیه‌کننده: ....................................</td>
    <td style="width:50%">تأیید مدیریت: ....................................</td>
  </tr>
</table>

<div class="foot">
  این گزارش به‌صورت خودکار از سامانهٔ نظرسنجی رفاه‌یار تولید شده است ·
  محرمانه
</div>

</body></html>
	<?php
}
