<?php
/**
 * 📜 گزارش فعالیت خرید خودرو — داخل کارتابل — نسخه ۳.۹۷.۰
 *
 * خواستهٔ کارفرما (پیام ۳ مهر):
 *   «پیش از حذف، یک عکس کامل از ردیف (JSON) در گزارش فعالیت ذخیره شود
 *    و دکمهٔ «برگرداندن» تا ۳۰ روز کنار همان رویداد در گزارش فعالیت باشد.»
 *
 * ┌─ پیش از این چه بود؟ ───────────────────────────────────┐
 * │ جدول wp_pz_car_log از همان روز اول پر می‌شد، ولی        │
 * │ **هیچ صفحه‌ای در سایت نشانش نمی‌داد**. تنها راه دیدنش    │
 * │ phpMyAdmin بود (همان عکسی که کارفرما فرستاد).          │
 * └────────────────────────────────────────────────────────┘
 *
 * ┌─ حالا چه هست؟ ─────────────────────────────────────────┐
 * │ /hr/?view=car&log=1                                     │
 * │  · هر رویداد با برچسب فارسی و رنگ                       │
 * │  · نام و نام خانوادگی کنار کد ملی (از فهرست افراد مجاز) │
 * │  · جستجو + فیلتر گروهی + صفحه‌بندی                       │
 * │  · کنار هر «حذف ثبت‌نام» دو دکمه:                        │
 * │      👁 دیدن عکس ذخیره‌شده (JSON)                        │
 * │      ♻️ برگرداندن  (تا ۳۰ روز)                           │
 * └────────────────────────────────────────────────────────┘
 *
 * 🔒 دسترسی:
 *   · دیدن گزارش      → هرکس کارتابل خودرو را می‌بیند
 *   · عکس ذخیره‌شده   → فقط کسی که اجازهٔ حذف دارد (داده‌های حساس)
 *   · دکمهٔ برگرداندن → فقط کسی که اجازهٔ حذف دارد
 *
 * @package RefahYar
 * @since   3.97.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** چند ردیف در هر صفحهٔ گزارش */
define( 'PZ_CAR_LOG_PER', 60 );


/* ═══════════════════════════════════════════════════
 *  ۱) دسترسی
 * ═══════════════════════════════════════════════════ */

/** آیا کاربر فعلی گزارش فعالیت خودرو را می‌بیند؟ */
function pz_hr_car_log_can() {
	return function_exists( 'pz_hr_can_see_car' ) && pz_hr_can_see_car();
}

/**
 * آیا اجازهٔ کارهای خطرناک (دیدن عکس ذخیره‌شده و برگرداندن) را دارد؟
 *
 * 🔴 همان قاعدهٔ سطل — چون عکس ذخیره‌شده همان اطلاعات حساس
 *    (شبا، کد پستی، شناسنامه) را دارد.
 */
function pz_hr_car_log_can_restore() {
	return function_exists( 'pz_hr_car_can_trash' ) && pz_hr_car_can_trash();
}


/* ═══════════════════════════════════════════════════
 *  ۲) ترجمهٔ رویدادها به فارسی
 * ═══════════════════════════════════════════════════ */

/**
 * برچسب فارسی و رنگ هر رویداد
 *
 * @return array event => [ برچسب, کلاس رنگ ]
 *   کلاس‌ها همان‌هایی‌اند که در hr.css هست: appr (سبز) · sub (آبی) ·
 *   ret (قرمز) · wait (خاکستری)
 */
function pz_hr_car_log_events() {
	return [
		/* ── ورود و احراز هویت ── */
		'login'       => [ 'ورود موفق',            'appr' ],
		'logout'      => [ 'خروج',                 'wait' ],
		'sms'         => [ 'ارسال کد پیامکی',      'sub'  ],
		'sms_fail'    => [ 'پیامک نرفت',           'ret'  ],
		'dev_code'    => [ 'ورود با کد ثابت',      'sub'  ],
		'code_bad'    => [ 'کد اشتباه',            'ret'  ],
		'deny'        => [ 'اجازهٔ ورود نداشت',     'ret'  ],
		'blocked'     => [ 'جلوی کار گرفته شد',    'ret'  ],

		/* ── پر کردن فرم ── */
		'step1'       => [ 'مرحله ۱ — خودرو فعلی', 'sub'  ],
		'step2'       => [ 'مرحله ۲ — خودرو تازه', 'sub'  ],
		'step4'       => [ 'مرحله ۴ — مبلغ',       'sub'  ],
		'profile'     => [ 'اطلاعات شخصی',         'sub'  ],
		'submit'      => [ 'ثبت نهایی',            'appr' ],
		'reopen'      => [ 'باز شد برای ویرایش',   'wait' ],

		/* ── مدارک ── */
		'upload'      => [ 'بارگذاری مدرک',        'sub'  ],
		'upload_admin'=> [ 'بارگذاری توسط مدیر',   'sub'  ],
		'del_file'    => [ 'حذف مدرک (خود فرد)',   'ret'  ],
		'doc_delete'  => [ 'حذف مدرک (مدیر)',      'ret'  ],
		'rotate'      => [ 'چرخاندن تصویر',        'wait' ],
		'img'         => [ 'هشدار تصویر',          'wait' ],

		/* ── کارهای مدیر ── */
		'admin_edit'  => [ 'ویرایش پرونده',        'sub'  ],
		'person_edit' => [ 'ویرایش فرد مجاز',      'sub'  ],
		'nid_change'  => [ 'تغییر کد ملی',         'ret'  ],
		'car_fix'     => [ 'اصلاح نام خودرو',      'sub'  ],
		'car_undo'    => [ 'بازگرداندن نام خودرو', 'wait' ],

		/* ── حذف و بازیافت ── */
		'admin_delete'=> [ 'حذف ثبت‌نام',           'ret'  ],
		'site_delete' => [ 'حذف از کارتابل سایت',  'ret'  ],
		'restore'     => [ 'برگرداندن از سطل',     'appr' ],
		'trash_purge' => [ 'پاک‌سازی سطل',          'wait' ],
	];
}

/** برچسب یک رویداد (اگر ناشناس بود، خودِ نامش) */
function pz_hr_car_log_label( $event ) {
	$all = pz_hr_car_log_events();
	return $all[ $event ][0] ?? $event;
}

/** کلاس رنگ یک رویداد */
function pz_hr_car_log_class( $event ) {
	$all = pz_hr_car_log_events();
	return $all[ $event ][1] ?? 'wait';
}

/**
 * گروه‌های فیلتر بالای جدول
 *
 * @return array key => [ برچسب, [ رویدادها ] ]  (آرایهٔ خالی = همه)
 */
function pz_hr_car_log_groups() {
	return [
		'all'  => [ 'همه',          [] ],
		'del'  => [ 'حذف و بازیافت', [ 'admin_delete', 'site_delete', 'doc_delete', 'del_file', 'restore', 'trash_purge' ] ],
		'edit' => [ 'ویرایش',        [ 'admin_edit', 'person_edit', 'nid_change', 'car_fix', 'car_undo' ] ],
		'file' => [ 'مدارک',         [ 'upload', 'upload_admin', 'rotate', 'img' ] ],
		'form' => [ 'ثبت‌نام',        [ 'step1', 'step2', 'step4', 'profile', 'submit', 'reopen' ] ],
		'auth' => [ 'ورود و پیامک',  [ 'login', 'logout', 'sms', 'sms_fail', 'dev_code', 'code_bad', 'deny', 'blocked' ] ],
	];
}


/* ═══════════════════════════════════════════════════
 *  ۳) خواندن از دیتابیس
 * ═══════════════════════════════════════════════════ */

/**
 * ردیف‌های گزارش + شمار کل
 *
 * 🔴 چرا LEFT JOIN با فهرست افراد مجاز؟
 *   چون جدول گزارش فقط کد ملی دارد. کارفرما در phpMyAdmin
 *   هم مجبور بود همین JOIN را دستی بنویسد.
 *
 * @param  string $g  گروه فیلتر
 * @param  string $q  جستجو (کد ملی · نام · متن رویداد)
 * @param  int    $pg صفحه
 * @return array [ rows, total, pages, pg ]
 */
function pz_hr_car_log_sorts() {
	return [
		'date'   => 'l.created_at',
		'event'  => 'l.event',
		'name'   => 'full_name',
		'nid'    => 'l.nid',
		'detail' => 'l.detail',
		'ip'     => 'l.ip',
	];
}

/** سرستون مرتب‌سازیِ سمت‌سرور برای گزارش فعالیت (با حفظ گروه و جستجو). */
function pz_hr_car_log_sort_th( $label, $key, $g, $q, $sort, $dir ) {
	$on = $sort === $key;
	$next_dir = $on ? ( $dir === 'asc' ? 'desc' : 'asc' )
		: ( $key === 'date' ? 'desc' : 'asc' );
	$arrow = $on ? ( $dir === 'asc' ? ' ▲' : ' ▼' ) : ' ↕';
	$href = pz_hr_car_log_url( [
		'lg' => $g, 'lq' => $q, 'lsort' => $key, 'ldir' => $next_dir, 'lp' => 1,
	] );
	printf(
		'<th class="pzh-th-sort%s"%s><a href="%s" title="%s">%s%s</a></th>',
		$on ? ' on' : '',
		$on ? ' aria-sort="' . esc_attr( $dir === 'asc' ? 'ascending' : 'descending' ) . '"' : '',
		esc_url( $href ),
		esc_attr( 'مرتب‌سازی بر اساس ' . $label ),
		esc_html( $label ),
		esc_html( $arrow )
	);
}

function pz_hr_car_log_query( $g = 'all', $q = '', $pg = 1, $sort = 'date', $dir = 'desc' ) {

	global $wpdb;

	if ( ! function_exists( 'pz_car_table_exists' ) || ! pz_car_table_exists( 'log' ) ) {
		return [ 'rows' => [], 'total' => 0, 'pages' => 1, 'pg' => 1, 'per' => PZ_CAR_LOG_PER, 'sort' => 'date', 'dir' => 'desc' ];
	}

	$tl = pz_car_table( 'log' );
	$tp = pz_car_table_exists( 'person' ) ? pz_car_table( 'person' ) : '';

	$where = [ '1=1' ];
	$args  = [];

	/* فیلتر گروه */
	$groups = pz_hr_car_log_groups();
	$evts   = $groups[ $g ][1] ?? [];
	if ( $evts ) {
		$ph      = implode( ',', array_fill( 0, count( $evts ), '%s' ) );
		$where[] = "l.event IN ({$ph})";
		$args    = array_merge( $args, $evts );
	}

	/* جستجو */
	$q = trim( (string) $q );
	if ( $q !== '' ) {
		$like = '%' . $wpdb->esc_like( $q ) . '%';
		if ( $tp ) {
			$where[] = '( l.nid LIKE %s OR l.detail LIKE %s OR p.first_name LIKE %s OR p.last_name LIKE %s )';
			array_push( $args, $like, $like, $like, $like );
		} else {
			$where[] = '( l.nid LIKE %s OR l.detail LIKE %s )';
			array_push( $args, $like, $like );
		}
	}

	$join = $tp ? "LEFT JOIN {$tp} p ON p.nid = l.nid" : '';
	$cols = $tp
		? "l.*, TRIM(CONCAT(IFNULL(p.first_name,''),' ',IFNULL(p.last_name,''))) AS full_name, p.unit AS unit"
		: "l.*, '' AS full_name, '' AS unit";

	$w = implode( ' AND ', $where );

	$sorts = pz_hr_car_log_sorts();
	$sort  = isset( $sorts[ $sort ] ) ? $sort : 'date';
	$dir   = strtolower( (string) $dir ) === 'asc' ? 'asc' : 'desc';
	$order = $sorts[ $sort ];
	$ord   = strtoupper( $dir );

	/* شمار کل */
	$sql_c = "SELECT COUNT(*) FROM {$tl} l {$join} WHERE {$w}";
	$total = (int) ( $args
		? $wpdb->get_var( $wpdb->prepare( $sql_c, $args ) )  // phpcs:ignore WordPress.DB.PreparedSQL
		: $wpdb->get_var( $sql_c ) );                        // phpcs:ignore WordPress.DB.PreparedSQL

	$per   = PZ_CAR_LOG_PER;
	$pages = max( 1, (int) ceil( $total / $per ) );
	$pg    = max( 1, min( (int) $pg, $pages ) );
	$off   = ( $pg - 1 ) * $per;

	$sql_r = "SELECT {$cols} FROM {$tl} l {$join} WHERE {$w} ORDER BY {$order} {$ord}, l.id {$ord} LIMIT %d OFFSET %d";
	$rows  = (array) $wpdb->get_results(                       // phpcs:ignore WordPress.DB.PreparedSQL
		$wpdb->prepare( $sql_r, array_merge( $args, [ $per, $off ] ) ), ARRAY_A );

	/* 📄 ۶.۱.۰ — per برمی‌گردد تا نوار صفحه‌بندی مشترک «نمایش ۱ تا ۵۰ از …» را درست بنویسد */
	return [ 'rows' => $rows, 'total' => $total, 'pages' => $pages, 'pg' => $pg, 'per' => $per, 'sort' => $sort, 'dir' => $dir ];
}

/**
 * برای ردیف‌های حذف، ردیف سطلِ متناظر را پیدا کن
 *
 * دو راه، به ترتیب اعتماد:
 *   ۱ نشان «#T12» که از نسخه ۳.۹۷.۰ داخل متن رویداد نوشته می‌شود
 *   ۲ (برای رویدادهای قدیمی‌تر) همان کد ملی + اختلاف زمان کمتر از ۵ ثانیه
 *
 * @param  array $rows ردیف‌های گزارش
 * @return array log_id => ردیف سطل
 */
function pz_hr_car_log_trash_map( $rows ) {

	global $wpdb;

	if ( ! function_exists( 'pz_car_trash_table_exists' ) || ! pz_car_trash_table_exists() ) {
		return [];
	}

	$del_evts = [ 'admin_delete', 'site_delete' ];
	$nids     = [];
	foreach ( $rows as $r ) {
		if ( in_array( $r['event'], $del_evts, true ) && $r['nid'] !== '' ) {
			$nids[ $r['nid'] ] = 1;
		}
	}
	if ( ! $nids ) return [];

	$t    = pz_car_trash_table();
	$ph   = implode( ',', array_fill( 0, count( $nids ), '%s' ) );
	$tr   = (array) $wpdb->get_results( $wpdb->prepare(   // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT id, nid, full_name, n_files, deleted_at, restored_at
		   FROM {$t} WHERE nid IN ({$ph})", array_keys( $nids ) ), ARRAY_A );

	if ( ! $tr ) return [];

	$by_id = [];
	foreach ( $tr as $x ) $by_id[ (int) $x['id'] ] = $x;

	$map = [];
	foreach ( $rows as $r ) {

		if ( ! in_array( $r['event'], $del_evts, true ) ) continue;

		/* ۱ نشان مستقیم */
		if ( preg_match( '/#T(\d+)/', (string) $r['detail'], $m )
			&& isset( $by_id[ (int) $m[1] ] ) ) {
			$map[ (int) $r['id'] ] = $by_id[ (int) $m[1] ];
			continue;
		}

		/* ۲ حدس بر پایهٔ کد ملی و زمان */
		$lt = strtotime( (string) $r['created_at'] );
		foreach ( $tr as $x ) {
			if ( $x['nid'] !== $r['nid'] ) continue;
			if ( abs( strtotime( (string) $x['deleted_at'] ) - $lt ) <= 5 ) {
				$map[ (int) $r['id'] ] = $x;
				break;
			}
		}
	}

	return $map;
}


/* ═══════════════════════════════════════════════════
 *  ۴) عکس ذخیره‌شده (JSON) به زبان آدمیزاد
 * ═══════════════════════════════════════════════════ */

/**
 * ردیف سطل را به جدول «برچسب → مقدار» تبدیل کن
 *
 * @param  array $row ردیف جدول سطل
 * @return array [ fields => [label=>value], files => [...], raw => string ]
 */
function pz_hr_car_log_snapshot( $row ) {

	$reg = json_decode( (string) ( $row['reg_json'] ?? '' ), true );
	$fls = json_decode( (string) ( $row['files_json'] ?? '' ), true );

	$labels = function_exists( 'pz_car_edit_fields' ) ? pz_car_edit_fields() : [];

	/* چند ستونی که در فرم ویرایش نیستند ولی در عکس هستند */
	$extra = [
		'id'           => 'شمارهٔ پرونده',
		'nid'          => 'کد ملی',
		'step'         => 'مرحله',
		'submitted_at' => 'زمان ثبت نهایی',
		'updated_at'   => 'آخرین تغییر',
		'created_at'   => 'زمان ساخت',
	];

	$out = [];
	foreach ( (array) $reg as $k => $v ) {
		$label = $extra[ $k ] ?? ( $labels[ $k ][0] ?? $k );
		if ( is_array( $v ) ) $v = wp_json_encode( $v );
		$out[ $label ] = (string) $v;
	}

	$files = [];
	foreach ( (array) $fls as $f ) {
		$files[] = [
			'slot'  => (string) ( $f['slot'] ?? '' ),
			'name'  => (string) ( $f['file_name'] ?? '' ),
			'kb'    => (int) ( $f['size_kb'] ?? 0 ),
			'trash' => (string) ( $f['_trash_name'] ?? '' ),
		];
	}

	return [
		'fields' => $out,
		'files'  => $files,
		'raw'    => (string) ( $row['reg_json'] ?? '' ),
	];
}


/* ═══════════════════════════════════════════════════
 *  ۵) نشانی‌ها
 * ═══════════════════════════════════════════════════ */

/**
 * نشانی صفحهٔ گزارش با پارامترهای دلخواه
 *
 * 🔴 درس ۷۶: add_query_arg مقدارها را urlencode نمی‌کند،
 *    پس جستجو را خودمان rawurlencode می‌کنیم.
 */
function pz_hr_car_log_url( $args = [] ) {

	$base = add_query_arg( [ 'view' => 'car', 'log' => '1' ], pz_hr_page_url() );

	$clean = [];
	foreach ( $args as $k => $v ) {
		if ( $v === '' || $v === null ) continue;
		$clean[ $k ] = rawurlencode( (string) $v );
	}

	return $clean ? add_query_arg( $clean, $base ) : $base;
}


/* ═══════════════════════════════════════════════════
 *  ۶) نما
 * ═══════════════════════════════════════════════════ */

/** صفحهٔ گزارش فعالیت خودرو */
function pz_hr_view_car_log() {

	$back = add_query_arg( 'view', 'car', pz_hr_page_url() );

	if ( ! pz_hr_car_log_can() ) {
		?>
		<div class="pz-hr-card reveal">
			<div class="pz-hr-icon"><?php echo pz_icon( 'denied' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<h2>دسترسی ندارید</h2>
			<a class="pz-hr-btn" href="<?php echo esc_url( $back ); ?>">بازگشت</a>
		</div>
		<?php
		return;
	}

	/* 👁 نمای عکس ذخیره‌شده */
	// phpcs:ignore WordPress.Security.NonceVerification
	$snap = isset( $_GET['snap'] ) ? absint( $_GET['snap'] ) : 0;
	if ( $snap ) {
		pz_hr_view_car_snap( $snap );
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification
	$g = isset( $_GET['lg'] ) ? sanitize_key( wp_unslash( $_GET['lg'] ) ) : 'all';
	// phpcs:ignore WordPress.Security.NonceVerification
	$q = isset( $_GET['lq'] ) ? sanitize_text_field( wp_unslash( $_GET['lq'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification
	$pg = isset( $_GET['lp'] ) ? absint( $_GET['lp'] ) : 1;
	// phpcs:ignore WordPress.Security.NonceVerification
	$sort = isset( $_GET['lsort'] ) ? sanitize_key( wp_unslash( $_GET['lsort'] ) ) : 'date';
	// phpcs:ignore WordPress.Security.NonceVerification
	$dir = isset( $_GET['ldir'] ) ? sanitize_key( wp_unslash( $_GET['ldir'] ) ) : 'desc';

	$groups = pz_hr_car_log_groups();
	if ( ! isset( $groups[ $g ] ) ) $g = 'all';

	$res   = pz_hr_car_log_query( $g, $q, $pg, $sort, $dir );
	$rows  = $res['rows'];
	$trash = pz_hr_car_log_trash_map( $rows );
	$can_r = pz_hr_car_log_can_restore();
	?>

	<a class="pz-hr-crumb" href="<?php echo esc_url( $back ); ?>">
		<?php echo pz_icon( 'list', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به فهرست خودرو</a>

	<?php if ( ! empty( $GLOBALS['pz_hr_car_msg'] ) ) :
		list( $k, $m ) = $GLOBALS['pz_hr_car_msg']; ?>
		<div class="pz-hr-alert <?php echo esc_attr( $k === 'ok' ? 'ok' : 'err' ); ?> anim">
			<?php echo pz_icon( $k === 'ok' ? 'check' : 'warn', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( $m ); ?>
		</div>
	<?php endif; ?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'doc', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> گزارش فعالیت خرید خودرو</h2>
		<p class="pz-hr-sub">
			هر کاری که در سامانهٔ خودرو انجام شده اینجا ثبت است —
			چه کسی، چه کاری، چه زمانی، از کدام IP.
			کنار هر «حذف ثبت‌نام» می‌توانید عکس ذخیره‌شدهٔ همان پرونده را ببینید
			و تا <b><?php echo esc_html( pz_car_fa_num( PZ_CAR_TRASH_DAYS ) ); ?> روز</b> برش گردانید.
		</p>

		<?php /* ── نوار فیلتر و جستجو ── */ ?>
		<div class="pzh-car-tabs pzh-log-tabs">
			<?php foreach ( $groups as $gk => $gv ) : ?>
				<a class="pzh-car-tab<?php echo $g === $gk ? ' on' : ''; ?>"
				   href="<?php echo esc_url( pz_hr_car_log_url( [ 'lg' => $gk, 'lq' => $q, 'lsort' => $res['sort'], 'ldir' => $res['dir'] ] ) ); ?>"><?php
					echo esc_html( $gv[0] ); ?></a>
			<?php endforeach; ?>
		</div>

		<?php /* فرم جستجو — همان شکل و کلاس‌های جستجوی فهرست خودرو (۳.۵۱.۰) */ ?>
		<form class="pzh-sv-sort pzh-car-find pzh-log-find" method="get"
		      action="<?php echo esc_url( pz_hr_page_url() ); ?>">
			<?php echo pz_hr_car_url_hidden( pz_hr_page_url() ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<input type="hidden" name="view" value="car">
			<input type="hidden" name="log"  value="1">
			<input type="hidden" name="lg"   value="<?php echo esc_attr( $g ); ?>">
			<input type="hidden" name="lsort" value="<?php echo esc_attr( $res['sort'] ); ?>">
			<input type="hidden" name="ldir"  value="<?php echo esc_attr( $res['dir'] ); ?>">

			<label class="pzh-sv-search">جستجو
				<input type="search" name="lq" value="<?php echo esc_attr( $q ); ?>"
				       placeholder="کد ملی · نام · متن رویداد" autocomplete="off">
			</label>

			<button type="submit" class="pz-hr-minibtn"><?php
				echo pz_icon( 'search', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
			?> جستجو</button>

			<?php if ( $q !== '' ) : ?>
				<a class="pz-hr-minibtn" href="<?php echo esc_url( pz_hr_car_log_url( [ 'lg' => $g, 'lsort' => $res['sort'], 'ldir' => $res['dir'] ] ) ); ?>">پاک کردن</a>
			<?php endif; ?>
		</form>

		<?php if ( ! $rows ) : ?>
			<div class="pz-hr-rv-empty">رویدادی پیدا نشد.</div>
		<?php else : ?>
			<?php /* 📄 ۶.۲.۰ — نوار صفحه‌بندی بالا و پایین جدول (مثل سامانهٔ خودرو) */ ?>
			<?php $pz_pg = [
				'base'  => pz_hr_car_log_url( [ 'lg' => $g, 'lq' => $q, 'lsort' => $res['sort'], 'ldir' => $res['dir'] ] ),
				'keep'  => [],
				'key'   => 'lp',
				'pg'    => $res['pg'], 'pages' => $res['pages'],
				'total' => $res['total'], 'per' => $res['per'], 'unit' => 'رویداد',
			]; ?>
			<?php pz_hr_pager( $pz_pg ); ?>

			<div class="pz-hr-rv-tw">
			<table class="pz-hr-rv-table pz-hr-log-list">
				<thead><tr>
					<?php pz_hr_car_log_sort_th( 'زمان', 'date', $g, $q, $res['sort'], $res['dir'] ); ?>
					<?php pz_hr_car_log_sort_th( 'رویداد', 'event', $g, $q, $res['sort'], $res['dir'] ); ?>
					<?php pz_hr_car_log_sort_th( 'نام و نام خانوادگی', 'name', $g, $q, $res['sort'], $res['dir'] ); ?>
					<?php pz_hr_car_log_sort_th( 'کد ملی', 'nid', $g, $q, $res['sort'], $res['dir'] ); ?>
					<?php pz_hr_car_log_sort_th( 'توضیح', 'detail', $g, $q, $res['sort'], $res['dir'] ); ?>
					<?php pz_hr_car_log_sort_th( 'IP', 'ip', $g, $q, $res['sort'], $res['dir'] ); ?>
					<th style="width:190px">کار</th>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $r ) :
					$tr   = $trash[ (int) $r['id'] ] ?? null;
					$left = $tr ? pz_car_trash_days_left( $tr['deleted_at'] ) : 0;
					$done = $tr && ! empty( $tr['restored_at'] );
					?>
					<tr>
						<td style="white-space:nowrap"><?php echo esc_html( pz_car_fa_num(
							date_i18n( 'Y/m/d — H:i:s', strtotime( $r['created_at'] ) ) ) ); ?></td>
						<td><span class="pz-hr-rv-st <?php echo esc_attr( pz_hr_car_log_class( $r['event'] ) ); ?>"><?php
							echo esc_html( pz_hr_car_log_label( $r['event'] ) ); ?></span></td>
						<td><?php echo esc_html( $r['full_name'] !== '' ? $r['full_name'] : '—' ); ?></td>
						<td dir="ltr" style="white-space:nowrap"><?php
							echo esc_html( $r['nid'] !== '' ? $r['nid'] : '—' ); ?></td>
						<td><?php echo esc_html( preg_replace( '/\s*#T\d+\s*/', ' ', (string) $r['detail'] ) ); ?></td>
						<td dir="ltr" class="pz-hr-dim"><?php echo esc_html( $r['ip'] ); ?></td>
						<td>
							<?php if ( $tr && $can_r ) : ?>

								<a class="pz-hr-minibtn sm"
								   href="<?php echo esc_url( pz_hr_car_log_url( [
									   'snap' => (int) $tr['id'], 'lg' => $g, 'lq' => $q, 'lp' => $res['pg'],
								   ] ) ); ?>">👁 عکس پرونده</a>

								<?php if ( $done ) : ?>
									<span class="pz-hr-rv-st appr">برگردانده شد</span>
								<?php elseif ( $left > 0 ) : ?>
									<form method="post" style="display:inline"
									      onsubmit="return confirm('<?php echo esc_js( sprintf(
									      	'پروندهٔ «%s» با همهٔ مدارکش برگردانده شود؟',
									      	$tr['full_name'] ?: $tr['nid'] ) ); ?>');">
										<?php wp_nonce_field( 'pz_car_restore_' . (int) $tr['id'], 'pz_hr_trash_nonce' ); ?>
										<input type="hidden" name="pz_car_restore" value="<?php echo (int) $tr['id']; ?>">
										<button type="submit" class="pz-hr-minibtn sm">♻️ برگرداندن
											(<?php echo esc_html( pz_car_fa_num( $left ) ); ?> روز)</button>
									</form>
								<?php else : ?>
									<span class="pz-hr-rv-st ret">مهلت تمام شد</span>
								<?php endif; ?>

							<?php elseif ( in_array( $r['event'], [ 'admin_delete', 'site_delete' ], true ) ) : ?>
								<span class="pz-hr-dim" title="این حذف پیش از راه‌اندازی سطل بازیافت انجام شده">—</span>
							<?php else : ?>
								<span class="pz-hr-dim">—</span>
							<?php endif; ?>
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

/**
 * نمای «عکس ذخیره‌شده» یک پروندهٔ حذف‌شده
 *
 * @param int $id شناسهٔ ردیف سطل
 */
function pz_hr_view_car_snap( $id ) {

	global $wpdb;

	$back = pz_hr_car_log_url();

	if ( ! pz_hr_car_log_can_restore() ) {
		?>
		<div class="pz-hr-card reveal">
			<div class="pz-hr-icon"><?php echo pz_icon( 'denied' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<h2>دسترسی ندارید</h2>
			<p class="pz-hr-sub">دیدن اطلاعات پرونده‌های حذف‌شده فقط برای مدیرانی است که اجازهٔ حذف دارند.</p>
			<a class="pz-hr-btn" href="<?php echo esc_url( $back ); ?>">بازگشت</a>
		</div>
		<?php
		return;
	}

	$row = null;
	if ( function_exists( 'pz_car_trash_table_exists' ) && pz_car_trash_table_exists() ) {
		$t   = pz_car_trash_table();
		$row = $wpdb->get_row( $wpdb->prepare(   // phpcs:ignore WordPress.DB.PreparedSQL
			"SELECT * FROM {$t} WHERE id = %d", (int) $id ), ARRAY_A );
	}

	if ( ! $row ) {
		?>
		<a class="pz-hr-crumb" href="<?php echo esc_url( $back ); ?>">
			<?php echo pz_icon( 'list', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به گزارش فعالیت</a>
		<div class="pz-hr-card reveal">
			<h2>پیدا نشد</h2>
			<p class="pz-hr-sub">این مورد در سطل نیست — شاید مهلت ۳۰ روزه‌اش تمام شده باشد.</p>
		</div>
		<?php
		return;
	}

	$snap = pz_hr_car_log_snapshot( $row );
	$left = pz_car_trash_days_left( $row['deleted_at'] );
	$done = ! empty( $row['restored_at'] );
	?>

	<a class="pz-hr-crumb" href="<?php echo esc_url( $back ); ?>">
		<?php echo pz_icon( 'list', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به گزارش فعالیت</a>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'eye', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			عکس ذخیره‌شدهٔ پرونده — <?php echo esc_html( $row['full_name'] ?: $row['nid'] ); ?></h2>
		<p class="pz-hr-sub">
			این همان اطلاعاتی است که <b>پیش از حذف</b> کامل ذخیره شد.
			حذف توسط <b><?php echo esc_html( $row['deleted_by'] ?: '—' ); ?></b> در
			<?php echo esc_html( pz_car_fa_num( date_i18n( 'Y/m/d — H:i', strtotime( $row['deleted_at'] ) ) ) ); ?>
			·
			<?php if ( $done ) : ?>
				<span class="pz-hr-rv-st appr">برگردانده شده</span>
			<?php elseif ( $left > 0 ) : ?>
				<span class="pz-hr-rv-st sub">تا <?php echo esc_html( pz_car_fa_num( $left ) ); ?> روز قابل برگرداندن</span>
			<?php else : ?>
				<span class="pz-hr-rv-st ret">مهلت تمام شد</span>
			<?php endif; ?>
		</p>

		<?php if ( ! $done && $left > 0 ) : ?>
			<form method="post" style="margin:0 0 14px"
			      onsubmit="return confirm('<?php echo esc_js( sprintf(
			      	'پروندهٔ «%s» با همهٔ مدارکش برگردانده شود؟',
			      	$row['full_name'] ?: $row['nid'] ) ); ?>');">
				<?php wp_nonce_field( 'pz_car_restore_' . (int) $row['id'], 'pz_hr_trash_nonce' ); ?>
				<input type="hidden" name="pz_car_restore" value="<?php echo (int) $row['id']; ?>">
				<button type="submit" class="pz-hr-btn">♻️ برگرداندن این پرونده</button>
			</form>
		<?php endif; ?>

		<div class="pz-hr-rv-tw">
		<table class="pz-hr-rv-table">
			<thead><tr><th style="width:200px">عنوان</th><th>مقدار</th></tr></thead>
			<tbody>
			<?php foreach ( $snap['fields'] as $label => $val ) : ?>
				<tr>
					<td><b><?php echo esc_html( $label ); ?></b></td>
					<td><?php echo esc_html( $val !== '' ? $val : '—' ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>

		<h3 style="margin-top:18px">مدارک (<?php echo esc_html( pz_car_fa_num( count( $snap['files'] ) ) ); ?>)</h3>
		<?php if ( ! $snap['files'] ) : ?>
			<div class="pz-hr-rv-empty">این پرونده مدرکی نداشت.</div>
		<?php else : ?>
			<div class="pz-hr-rv-tw">
			<table class="pz-hr-rv-table">
				<thead><tr>
					<th style="width:90px">جایگاه</th>
					<th>نام فایل</th>
					<th style="width:100px">حجم</th>
					<th style="width:110px">در سطل</th>
				</tr></thead>
				<tbody>
				<?php foreach ( $snap['files'] as $f ) : ?>
					<tr>
						<td dir="ltr"><?php echo esc_html( $f['slot'] ); ?></td>
						<td dir="ltr"><?php echo esc_html( $f['name'] ); ?></td>
						<td><?php echo esc_html( pz_car_fa_num( $f['kb'] ) ); ?> کیلوبایت</td>
						<td><?php echo $f['trash'] !== ''
							? '<span class="pz-hr-rv-st appr">هست</span>'
							: '<span class="pz-hr-rv-st ret">نیست</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
		<?php endif; ?>

		<details style="margin-top:16px">
			<summary style="cursor:pointer">دیدن متن خام JSON (برای کارشناس فنی)</summary>
			<pre dir="ltr" style="white-space:pre-wrap;word-break:break-all;background:#0b1220;color:#d6e2ff;
			     padding:12px;border-radius:10px;font-size:12px;overflow:auto;max-height:320px"><?php
				echo esc_html( $snap['raw'] ); ?></pre>
		</details>
	</div>
	<?php
}
