<?php
/**
 * 🚗 سامانه خودرو — پیشخوان
 *
 * منوی مستقل با سه زیرمنو:
 *   📋 گزارش خرید خودرو  — فهرست، اکسل، زیپ، پرینت
 *   👥 افراد مجاز        — ویرایش فهرست
 *   ⚙️ تنظیمات           — خودرو، رنگ، بانک، مبلغ
 *
 * @package RefahYar
 * @since   3.13.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) منو
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_menu', function () {

	add_menu_page(
		'سامانه خودرو',
		'خودرو',
		'manage_options',
		'pz-car',
		'pz_car_admin_report',
		'dashicons-car',
		/* 🐛 باگ ۴۳ — نسخه ۳.۲۰.۰
		   قبلاً ۲۶ بود؛ همان جایگاه ⭐ نظرسنجی.
		   وردپرس منوها را با کلید «جایگاه» در آرایهٔ $menu
		   نگه می‌دارد — جایگاه تکراری یعنی یکی روی دیگری
		   می‌افتد و کاربر منو را نمی‌بیند.
		   حالا: نظرسنجی ۲۶ · خودرو ۲۷ · پیام‌ها ۲۸ ·
		         ارزیابی ۲۹ · امنیت ۳۰ */
		27
	);

	add_submenu_page( 'pz-car', 'گزارش خرید خودرو', 'گزارش خرید خودرو',
		'manage_options', 'pz-car', 'pz_car_admin_report' );

	add_submenu_page( 'pz-car', 'افراد مجاز', 'افراد مجاز',
		'manage_options', 'pz-car-people', 'pz_car_admin_people' );

	add_submenu_page( 'pz-car', 'تنظیمات', 'تنظیمات',
		'manage_options', 'pz-car-settings', 'pz_car_admin_settings' );
}, 26 );


/* ═══════════════════════════════════════════════════
 *  ۲) دادهٔ گزارش
 * ═══════════════════════════════════════════════════ */

function pz_car_report_rows( $status = 'all' ) {
	global $wpdb;

	if ( ! pz_car_table_exists( 'reg' ) ) return [];

	$tb    = pz_car_table( 'reg' );
	$where = '';

	if ( $status === 'done' ) {
		$where = "WHERE status = 'done'";
	} elseif ( $status === 'draft' ) {
		$where = "WHERE status = 'draft'";
	}

	return (array) $wpdb->get_results(
		"SELECT * FROM {$tb} {$where} ORDER BY updated_at DESC, id DESC"
	);
}

/* ═══════════════════════════════════════════════════
 *  👥 همهٔ افراد مجاز + وضعیت ثبت‌نامشان — نسخه ۳.۳۷.۰
 *
 *  🔴 متن کارفرما:
 *    «الان این لیست که وارد شده رو برای مدیر نمایش داده نمیشه.
 *     ۳۰۰ نفر وارد شدن، برای مدیر نمایش نمیده. درسته وارد سایت
 *     نشدن ولی نمایش بده کی تکمیل شده، کی تکمیل نشده، چی مونده»
 *
 *  🔴 ریشهٔ باگ:
 *    pz_car_report_rows فقط جدول «ثبت‌نام» (reg) را می‌خواند.
 *    ردیف reg تازه وقتی ساخته می‌شود که شخص وارد سامانه شود.
 *    پس ۳۲۹ نفری که مدیر وارد کرده بود (جدول person) اصلاً
 *    دیده نمی‌شدند — مدیر فکر می‌کرد داده‌ای وارد نشده.
 *
 *  ✅ این تابع هر دو جدول را کنار هم می‌گذارد:
 *    · همهٔ افراد مجاز (person)
 *    · اگر ثبت‌نامی دارند، اطلاعاتش (reg)
 *    · وضعیت: نیامده / در حال تکمیل / ثبت نهایی
 *    · درصد پیشرفت و «چه چیزی مانده»
 *
 *  @param string $status all | done | draft | none
 *  @return array ردیف‌های آمادهٔ نمایش
 * ═══════════════════════════════════════════════════ */

/**
 * 📄 تعداد نفر در هر صفحهٔ فهرست — نسخه ۳.۴۲.۰
 *
 * خواستهٔ کارفرما: «هر صفحه ۵۰ نفر باشن».
 * طبق قانون «هیچ مقدار سخت‌نوشته‌ای نباشد» این عدد از
 * تنظیمات می‌آید: خودرو ← تنظیمات ← فهرست و گزارش.
 */
function pz_car_rows_per_page() {
	return max( 10, min( 500, (int) pz_car_opt( 'rows_per_page', 50 ) ) );
}

function pz_car_people_rows( $status = 'all' ) {

	global $wpdb;

	if ( ! pz_car_table_exists( 'person' ) ) return [];

	/* 🚀 نسخه ۳.۷۵.۰ — حافظهٔ موقت یک‌درخواستی
	 *
	 * این تابع در یک بار باز شدن صفحهٔ فهرست خودرو **دو بار کامل**
	 * اجرا می‌شد: یک بار برای خودِ جدول و یک بار از دل
	 * pz_car_people_counts() برای کارت‌های آمار. یعنی همهٔ
	 * پرس‌وجوها دو برابر می‌شد.
	 */
	$cache = &pz_car_people_cache();
	$key   = (string) $status;
	if ( isset( $cache[ $key ] ) ) return $cache[ $key ];

	$tp = pz_car_table( 'person' );

	$people = (array) $wpdb->get_results(
		"SELECT * FROM {$tp} WHERE active = 1 ORDER BY id ASC"
	);

	/* ثبت‌نام‌ها را یک‌جا می‌گیریم و با کد ملی نگاشت می‌کنیم —
	   ۳۲۹ کوئری جدا نزنیم. */
	$regs = [];
	if ( pz_car_table_exists( 'reg' ) ) {
		$tr = pz_car_table( 'reg' );
		foreach ( (array) $wpdb->get_results( "SELECT * FROM {$tr}" ) as $r ) {
			$regs[ $r->nid ] = $r;
		}
	}

	/* 🚀 ۳.۷۵.۰ — مدارکِ همهٔ ثبت‌نام‌ها با **یک** پرس‌وجو
	   (قبلاً برای هر نفر جداگانه پرسیده می‌شد → ۱۲۰۴ پرس‌وجو) */
	if ( $regs && function_exists( 'pz_car_files_preload' ) ) {
		pz_car_files_preload( wp_list_pluck( array_values( $regs ), 'id' ) );
	}

	$out = [];
	foreach ( $people as $p ) {

		$reg = $regs[ $p->nid ] ?? null;

		if ( $reg ) {
			$row   = clone $reg;
			$state = ( $reg->status === 'done' ) ? 'done' : 'draft';
			$prog  = function_exists( 'pz_car_progress' ) ? pz_car_progress( $reg ) : null;
			$row->_percent = (int) ( $prog['percent'] ?? 0 );
			$row->_missing = (array) ( $prog['missing'] ?? [] );
			$row->_docs    = count( pz_car_files( $reg->id ) );
		} else {
			/* هنوز وارد سامانه نشده — از روی فهرست مجاز می‌سازیم */
			$row = (object) [
				'id'            => 0,
				'nid'           => $p->nid,
				'first_name'    => $p->first_name,
				'last_name'     => $p->last_name,
				'mobile'        => $p->mobile,
				'unit'          => $p->unit,
				'region'        => $p->region,
				'car_model'     => '', 'car_color' => '', 'bank_name' => '',
				'sheba'         => '', 'address'   => '', 'postcode'  => '',
				'shenas_no'     => '', 'shenas_serial' => '',
				'agency_name'   => '', 'agency_code'   => '',
				'tel_code'      => '', 'tel_no'    => '', 'amount' => 0, 'note' => '',
				'status'        => 'none',
				'submitted_at'  => '', 'updated_at' => '', 'created_at' => '',
			];
			$state = 'none';
			$row->_percent = 0;
			$row->_missing = [ 'هنوز وارد سامانه نشده' ];
			$row->_docs    = 0;
		}

		/* نام از فهرست مجاز، اگر خودش هنوز پر نکرده */
		if ( trim( (string) $row->first_name ) === '' ) $row->first_name = $p->first_name;
		if ( trim( (string) $row->last_name )  === '' ) $row->last_name  = $p->last_name;
		if ( trim( (string) $row->mobile )     === '' ) $row->mobile     = $p->mobile;
		if ( trim( (string) $row->unit )       === '' ) $row->unit       = $p->unit;
		if ( trim( (string) $row->region )     === '' ) $row->region     = $p->region;

		$row->_state     = $state;
		$row->_person_id = (int) $p->id;
		$row->_emp_code  = $p->emp_code;

		if ( $status === 'all' || $status === $state ) {
			$out[] = $row;
		}
	}

	$cache[ $key ] = $out;
	return $out;
}

/** خودِ حافظهٔ فهرست افراد (با ارجاع) — نسخه ۳.۷۵.۰ */
function &pz_car_people_cache() {
	static $cache = [];
	return $cache;
}

/**
 * پاک کردن حافظهٔ فهرست افراد — بعد از هر تغییر در افراد یا ثبت‌نام‌ها
 *
 * 🔴 بدون این، ممکن است در همان درخواست فهرست قدیمی دیده شود.
 */
function pz_car_people_cache_clear() {
	$cache = &pz_car_people_cache();
	$cache = [];
}

/**
 * شمارش سه‌گانه برای کارت‌های آمار
 *
 * @return array [ all, done, draft, none ]
 */
function pz_car_people_counts() {

	$rows = pz_car_people_rows( 'all' );
	$c    = [ 'all' => count( $rows ), 'done' => 0, 'draft' => 0, 'none' => 0 ];

	foreach ( $rows as $r ) {
		$c[ $r->_state ] = ( $c[ $r->_state ] ?? 0 ) + 1;
	}
	return $c;
}


/**
 * ستون‌های گزارش — یک جا تعریف شده تا اکسل و جدول یکسان بمانند
 */
function pz_car_report_cols() {
	return [
		'row'           => 'ردیف',
		'first_name'    => 'نام',
		'last_name'     => 'نام خانوادگی',
		'nid'           => 'کد ملی',
		'mobile'        => 'موبایل',
		'shenas_no'     => 'شماره شناسنامه',
		'shenas_serial' => 'سریال شناسنامه',
		'unit'          => 'محل خدمت',
		'region'        => 'شهرستان / منطقه',
		'address'       => 'آدرس',
		'postcode'      => 'کد پستی',
		'agency_name'   => 'نام نمایندگی',
		'agency_code'   => 'کد نمایندگی',
		'car_model'     => 'خودرو',
		'car_color'     => 'رنگ',
		'tel'           => 'تلفن منزل',
		'bank_name'     => 'بانک',
		'sheba'         => 'شماره شبا',
		'amount'        => 'مبلغ (تومان)',
		'note'          => 'توضیحات',
		'SH1'           => 'شناسنامه ۱',
		'SH2'           => 'شناسنامه ۲',
		'KMR'           => 'کارت ملی رو',
		'KMP'           => 'کارت ملی پشت',
		'FI'            => 'رسید واریزی',
		'status'        => 'وضعیت',
		'submitted_at'  => 'تاریخ ثبت',
	];
}

/**
 * یک ردیف آماده برای نمایش یا اکسل
 *
 * @param bool $tick اگر true، ستون مدارک ✓ یا ✗ می‌شود
 */
function pz_car_row_data( $r, $i, $tick = true ) {

	$files = pz_car_files( $r->id );

	$tel = '';
	if ( $r->tel_code || $r->tel_no ) {
		$tel = trim( $r->tel_code . '-' . $r->tel_no, '-' );
	}

	$labels = [
		'draft' => 'در حال تکمیل',
		'done'  => 'ثبت نهایی',
	];

	$out = [
		'row'           => $i,
		'first_name'    => $r->first_name,
		'last_name'     => $r->last_name,
		'nid'           => $r->nid,
		'mobile'        => $r->mobile,
		'shenas_no'     => $r->shenas_no,
		'shenas_serial' => $r->shenas_serial,
		'unit'          => $r->unit,
		'region'        => $r->region,
		'address'       => (string) $r->address,
		'postcode'      => $r->postcode,
		'agency_name'   => $r->agency_name,
		'agency_code'   => $r->agency_code,
		'car_model'     => $r->car_model,
		'car_color'     => $r->car_color,
		'tel'           => $tel,
		'bank_name'     => $r->bank_name,
		'sheba'         => $r->sheba,
		'amount'        => $r->amount ? number_format( (int) $r->amount ) : '',
		'note'          => (string) $r->note,
		'status'        => $labels[ $r->status ] ?? $r->status,
		'submitted_at'  => $r->submitted_at ?: '',
	];

	/* ستون مدارک — خواستهٔ کارفرما:
	   «اگر عکس هارو وارد کرده تیک سبز بخوره اگر
	    وارد نکرده ضربدر بخوره» */
	foreach ( array_keys( pz_car_slots() ) as $slot ) {
		$out[ $slot ] = ! empty( $files[ $slot ] ) ? ( $tick ? '✔' : 'دارد' )
		                                           : ( $tick ? '✘' : 'ندارد' );
	}

	return $out;
}


/* ═══════════════════════════════════════════════════
 *  ۲.۵) حذف ثبت‌نام — نسخه ۳.۱۹.۰
 *
 *  خواستهٔ کارفرما: «دکمه حذف هم بزار … تو بخش مدیر»
 *
 *  🔴 این عملیات برگشت‌ناپذیر است. سه لایه محافظت:
 *    ۱ فقط manage_options
 *    ۲ nonce مخصوص همان ردیف — لینک یکی برای دیگری کار نمی‌کند
 *    ۳ تأیید جاوااسکریپتی در مرورگر
 *
 *  چه چیزی پاک می‌شود؟
 *    · ردیف wp_pz_car_reg
 *    · همهٔ ردیف‌های wp_pz_car_file آن شخص
 *    · فایل‌های فیزیکی روی هاست (uploads/pz-car/)
 *
 *  چه چیزی می‌ماند؟
 *    · wp_pz_car_person  — فهرست افراد مجاز دست‌نخورده
 *      (شخص می‌تواند دوباره وارد شود و از نو ثبت‌نام کند)
 *    · wp_pz_car_log     — ردپای کار برای پیگیری
 * ═══════════════════════════════════════════════════ */

/**
 * پاک کردن کامل یک ثبت‌نام
 *
 * @return array [ 'ok' => bool, 'files' => int, 'nid' => string ]
 */
function pz_car_delete_reg( $reg_id ) {

	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_files_cache_clear' ) )  pz_car_files_cache_clear();
	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();
	global $wpdb;

	$reg_id = absint( $reg_id );
	if ( ! $reg_id || ! pz_car_table_exists( 'reg' ) ) {
		return [ 'ok' => false, 'files' => 0, 'nid' => '', 'trash' => 0 ];
	}

	$tb  = pz_car_table( 'reg' );
	$reg = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tb} WHERE id = %d", $reg_id ) );

	if ( ! $reg ) {
		return [ 'ok' => false, 'files' => 0, 'nid' => '', 'trash' => 0 ];
	}

	/* ── ۱) مدارک ──
	 *
	 * ♻️ نسخه ۳.۹۶.۰ — دیگر فایل‌ها نابود نمی‌شوند
	 *
	 * خواستهٔ کارفرما: «حذف اشتباهی دیگر فاجعه نباشد».
	 * پیش از هر کاری یک عکس کامل از پرونده و مدارکش در سطل
	 * ذخیره می‌شود و فایل‌های فیزیکی به پوشهٔ سطل **منتقل**
	 * می‌شوند (نه unlink). تا ۳۰ روز قابل برگرداندن است.
	 */
	$n_files = 0;
	$rows    = [];

	if ( pz_car_table_exists( 'file' ) ) {
		$tf   = pz_car_table( 'file' );
		$rows = (array) $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$tf} WHERE reg_id = %d", $reg_id
		) );
		$n_files = count( $rows );
	}

	/* ♻️ عکس کامل + انتقال فایل‌ها به سطل */
	$trash_id = 0;
	if ( function_exists( 'pz_car_trash_put' ) ) {
		$who = '';
		if ( function_exists( 'pz_hr_current' ) ) {
			$me  = pz_hr_current();
			$who = $me ? trim( ( $me['first_name'] ?? '' ) . ' ' . ( $me['last_name'] ?? '' ) ) : '';
		}
		$trash_id = pz_car_trash_put( $reg, $rows, $who );
	}

	/* اگر سطل کار نکرد، مثل قبل فایل‌ها پاک می‌شوند تا
	   پروندهٔ یتیم روی دیسک نماند. */
	if ( ! $trash_id ) {
		$dir = pz_car_upload_dir();
		foreach ( $rows as $f ) {
			/* basename تا از پرش به پوشهٔ بالاتر جلوگیری شود */
			$p = $dir . '/' . basename( (string) $f->file_path );
			if ( file_exists( $p ) ) {
				@unlink( $p );
			}
		}
	}

	if ( pz_car_table_exists( 'file' ) ) {
		$wpdb->delete( pz_car_table( 'file' ), [ 'reg_id' => $reg_id ], [ '%d' ] );
	}

	/* ── ۲) خود ردیف ── */
	$wpdb->delete( $tb, [ 'id' => $reg_id ], [ '%d' ] );

	/* ── ۳) ردپا ── */
	/* 🔖 نسخه ۳.۹۷.۰ — نشان «#T12»
	   تا «گزارش فعالیت» بتواند بدون حدس، همین رویداد را به ردیف
	   سطل وصل کند و کنارش دکمهٔ «برگرداندن» بگذارد. */
	pz_car_log(
		'admin_delete',
		sprintf( 'ثبت‌نام حذف شد — %d فایل%s', $n_files,
			$trash_id ? ' — ♻️ در سطل (قابل برگرداندن تا ' . PZ_CAR_TRASH_DAYS . ' روز) #T' . $trash_id : '' ),
		(string) $reg->nid
	);

	return [ 'ok' => true, 'files' => $n_files, 'nid' => (string) $reg->nid,
	         'trash' => (int) $trash_id ];
}


/* ═══════════════════════════════════════════════════
 *  ۳) صفحهٔ گزارش
 * ═══════════════════════════════════════════════════ */

function pz_car_admin_report() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	$msg = '';

	/* ── حذف یک ثبت‌نام — نسخه ۳.۱۹.۰ ── */
	if ( isset( $_GET['pz_del'] ) ) {
		$del_id = absint( $_GET['pz_del'] );
		check_admin_referer( 'pz_car_del_' . $del_id );

		$r = pz_car_delete_reg( $del_id );

		$msg = $r['ok']
			? '<div class="notice notice-success is-dismissible"><p>✅ ثبت‌نام کد ملی <code>'
				. esc_html( $r['nid'] ) . '</code> حذف شد — '
				. esc_html( (string) $r['files'] ) . ' فایل'
				. ( ! empty( $r['trash'] ) ? ' به ♻️ سطل بازیافت رفت (قابل برگرداندن تا '
					. esc_html( (string) PZ_CAR_TRASH_DAYS ) . ' روز).' : ' پاک شد.' )
				. '</p></div>'
			: '<div class="notice notice-error is-dismissible"><p>❌ ردیف پیدا نشد.</p></div>';
	}

	/* ── پاک‌سازی همهٔ ثبت‌نام‌ها — نسخه ۳.۱۹.۰ ──
	   خواستهٔ کارفرما: دکمهٔ حذف همه برای پاک کردن
	   ردیف‌های آزمایشی پیش از راه‌اندازی واقعی.
	   🔴 باید عبارت «حذف همه» تایپ شود. */
	if ( isset( $_POST['pz_car_clear_all'] ) ) {
		check_admin_referer( 'pz_car_clear_all' );

		$typed = trim( sanitize_text_field( wp_unslash( $_POST['pz_car_confirm'] ?? '' ) ) );

		if ( $typed !== 'حذف همه' ) {
			$msg = '<div class="notice notice-error is-dismissible"><p>❌ '
				. 'برای پاک‌سازی باید دقیقاً عبارت «حذف همه» را بنویسید. هیچ‌چیز حذف نشد.</p></div>';
		} else {
			global $wpdb;
			$tb   = pz_car_table( 'reg' );
			$ids  = (array) $wpdb->get_col( "SELECT id FROM {$tb}" );
			$n_r  = 0;
			$n_f  = 0;
			foreach ( $ids as $rid ) {
				$r = pz_car_delete_reg( $rid );
				if ( $r['ok'] ) { $n_r++; $n_f += $r['files']; }
			}
			$msg = '<div class="notice notice-success is-dismissible"><p>🧹 '
				. esc_html( (string) $n_r ) . ' ثبت‌نام و '
				. esc_html( (string) $n_f ) . ' فایل حذف شد.</p></div>';
		}
	}

	$status = sanitize_key( $_GET['st'] ?? 'all' );
	$rows   = pz_car_report_rows( $status );
	$cols   = pz_car_report_cols();

	global $wpdb;
	$tb = pz_car_table( 'reg' );
	$c_all   = pz_car_table_exists( 'reg' ) ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tb}" ) : 0;
	$c_done  = pz_car_table_exists( 'reg' ) ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tb} WHERE status='done'" ) : 0;
	$c_draft = $c_all - $c_done;
	?>
	<div class="wrap pz-car-wrap" dir="rtl">
		<h1>📋 گزارش خرید خودرو</h1>

		<?php echo $msg; // phpcs:ignore WordPress.Security.EscapeOutput — همهٔ اجزا با esc_html ساخته شده‌اند ?>

		<?php if ( ! pz_car_table_exists( 'reg' ) ) : ?>
			<div class="notice notice-error"><p>جدول‌ها ساخته نشده‌اند. صفحه را تازه کنید.</p></div>
			</div><?php return; endif; ?>

		<div class="pz-car-cards">
			<div class="pz-car-card"><b><?php echo esc_html( pz_car_fa_num( $c_all ) ); ?></b><span>کل</span></div>
			<div class="pz-car-card ok"><b><?php echo esc_html( pz_car_fa_num( $c_done ) ); ?></b><span>ثبت نهایی</span></div>
			<div class="pz-car-card wait"><b><?php echo esc_html( pz_car_fa_num( $c_draft ) ); ?></b><span>در حال تکمیل</span></div>
		</div>

		<ul class="subsubsub">
			<?php
			$tabs = [ 'all' => 'همه', 'done' => 'ثبت نهایی', 'draft' => 'در حال تکمیل' ];
			$cnt  = [ 'all' => $c_all, 'done' => $c_done, 'draft' => $c_draft ];
			$last = array_key_last( $tabs );
			foreach ( $tabs as $k => $t ) :
				$u = admin_url( 'admin.php?page=pz-car' . ( $k === 'all' ? '' : '&st=' . $k ) ); ?>
				<li><a href="<?php echo esc_url( $u ); ?>"
					class="<?php echo $status === $k ? 'current' : ''; ?>">
					<?php echo esc_html( $t ); ?>
					<span class="count">(<?php echo esc_html( pz_car_fa_num( $cnt[ $k ] ) ); ?>)</span>
				</a><?php echo $k !== $last ? ' |' : ''; ?></li>
			<?php endforeach; ?>
		</ul>

		<?php /* 🗜 نوار ابزار — بازطراحی نسخه ۳.۳۵.۰
		        سه ایراد رفع شد:
		          ۱ معلوم نبود ZipArchive روی هاست فعال است یا نه
		          ۲ با ۳۲۹ نفر، یک زیپ غول‌پیکر → تایم‌اوت سرور
		          ۳ تیک و ضربدر در اکسل بی‌رنگ بود */ ?>
		<?php
		$zip_ok  = class_exists( 'ZipArchive' );
		$n_rows  = count( $rows );
		$n_files = 0;
		foreach ( $rows as $rr ) { $n_files += count( pz_car_files( $rr->id ) ); }
		$chunk   = 50;   /* هر بسته چند نفر */
		?>
		<div class="pz-car-tools">
			<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url(
				admin_url( 'admin-post.php?action=pz_car_xls&st=' . $status ), 'pz_car_xls' ) ); ?>">
				خروجی اکسل (رنگی)</a>

			<a class="button" href="<?php echo esc_url( wp_nonce_url(
				admin_url( 'admin-post.php?action=pz_car_excel&st=' . $status ), 'pz_car_excel' ) ); ?>">
				خروجی CSV</a>

			<?php if ( $zip_ok && $n_rows ) : ?>
				<?php if ( $n_rows <= $chunk ) : ?>
					<a class="button" href="<?php echo esc_url( wp_nonce_url(
						admin_url( 'admin-post.php?action=pz_car_zip_all&st=' . $status ), 'pz_car_zip_all' ) ); ?>">
						دانلود فشردهٔ همه (<?php echo esc_html( pz_car_fa_num( $n_rows ) ); ?> نفر)</a>
				<?php else : ?>
					<span class="pz-zip-group">
						<b>دانلود فشردهٔ دسته‌ای:</b>
						<?php for ( $from = 1; $from <= $n_rows; $from += $chunk ) :
							$to = min( $from + $chunk - 1, $n_rows ); ?>
							<a class="button" href="<?php echo esc_url( wp_nonce_url(
								admin_url( 'admin-post.php?action=pz_car_zip_all&st=' . $status
									. '&from=' . $from . '&to=' . $to ), 'pz_car_zip_all' ) ); ?>"><?php
								echo esc_html( pz_car_fa_num( $from ) . '–' . pz_car_fa_num( $to ) );
							?></a>
						<?php endfor; ?>
					</span>
				<?php endif; ?>
			<?php elseif ( ! $zip_ok ) : ?>
				<span class="pz-zip-off">⚠ ZipArchive روی این هاست فعال نیست —
					دانلود فایل فشرده کار نمی‌کند. با پشتیبانی میزبان تماس بگیرید.</span>
			<?php endif; ?>

			<?php /* 🖨 نسخه ۳.۵۳.۰ — کلید جداگانهٔ همین دکمه در سفارشی‌سازی */ ?>
			<?php if ( function_exists( 'pz_print_btn_on' ) && pz_print_btn_on( 'car_report' ) ) : ?>
				<button type="button" class="button" onclick="window.print()">پرینت</button>
			<?php endif; ?>

			<span class="pz-zip-info">
				<?php echo esc_html( pz_car_fa_num( $n_rows ) ); ?> نفر ·
				<?php echo esc_html( pz_car_fa_num( $n_files ) ); ?> فایل ·
				ZipArchive: <b style="color:<?php echo $zip_ok ? '#2e9f8b' : '#d14343'; ?>"><?php
					echo $zip_ok ? 'فعال' : 'غیرفعال'; ?></b>
			</span>
		</div>

		<?php if ( ! $rows ) : ?>
			<div class="pz-car-empty">
				<p style="font-size:40px;margin:0">🚗</p>
				<p><b>هنوز کسی ثبت‌نام نکرده است.</b></p>
			</div>
		<?php else : ?>
			<div class="pz-car-tablewrap">
			<table class="widefat striped pz-car-table">
				<thead><tr>
					<?php foreach ( $cols as $k => $label ) : ?>
						<th><?php echo esc_html( $label ); ?></th>
					<?php endforeach; ?>
					<th class="no-print">مستندات</th>
					<th class="no-print">فشرده</th>
					<th class="no-print">حذف</th>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $i => $r ) :
					$d     = pz_car_row_data( $r, $i + 1 );
					$files = pz_car_files( $r->id );
					?>
					<tr>
						<?php foreach ( $cols as $k => $_ ) :
							$v = $d[ $k ] ?? '';
							$cls = '';
							if ( in_array( $k, array_keys( pz_car_slots() ), true ) ) {
								$cls = ( $v === '✔' ) ? 'tick-ok' : 'tick-no';
							}
							?>
							<td class="<?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $v ); ?></td>
						<?php endforeach; ?>

						<td class="no-print">
							<?php if ( $files ) : ?>
								<a class="button button-small" target="_blank" rel="noopener"
								   href="<?php echo esc_url( admin_url(
										'admin.php?page=pz-car&pz_docs=' . (int) $r->id ) ); ?>">
									📄 مشاهده</a>
							<?php else : ?>
								<span class="pz-car-dim">—</span>
							<?php endif; ?>
						</td>

						<td class="no-print">
							<?php if ( $files ) : ?>
								<a class="button button-small" href="<?php echo esc_url( wp_nonce_url(
									admin_url( 'admin-post.php?action=pz_car_zip_one&id=' . (int) $r->id ),
									'pz_car_zip_one_' . $r->id ) ); ?>">🗜</a>
							<?php else : ?>
								<span class="pz-car-dim">—</span>
							<?php endif; ?>
						</td>

						<?php /* ── دکمهٔ حذف — نسخه ۳.۱۹.۰ ──
						        خواستهٔ کارفرما: «دکمه حذف هم بزار … تو بخش مدیر»
						        nonce مخصوص همین ردیف + تأیید مرورگر */ ?>
						<td class="no-print">
							<a class="button button-small pz-car-del"
							   href="<?php echo esc_url( wp_nonce_url(
							   	admin_url( 'admin.php?page=pz-car&st=' . $status
							   		. '&pz_del=' . (int) $r->id ),
							   	'pz_car_del_' . $r->id ) ); ?>"
							   data-name="<?php echo esc_attr( trim(
							   	$r->first_name . ' ' . $r->last_name ) ?: $r->nid ); ?>"
							   data-files="<?php echo (int) count( $files ); ?>"
							   title="حذف کامل این ثبت‌نام">🗑</a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>

			<?php /* ── پاک‌سازی همه — نسخه ۳.۱۹.۰ ──
			        برای زدودن ردیف‌های آزمایشی پیش از
			        راه‌اندازی واقعی سامانه. */ ?>
			<div class="pz-car-danger no-print">
				<h2>🧹 پاک‌سازی کامل</h2>
				<p>همهٔ <b><?php echo esc_html( (string) $c_all ); ?></b> ثبت‌نام
					به‌همراه مدارکشان حذف می‌شوند.
					<b>♻️ همه به سطل بازیافت می‌روند و تا
					<?php echo (int) PZ_CAR_TRASH_DAYS; ?> روز قابل برگرداندن‌اند</b>
					(کارتابل ← خودرو ← گزارش فعالیت).</p>
				<p class="pz-car-dim">فهرست «افراد مجاز» دست‌نخورده می‌ماند —
					هر کس می‌تواند دوباره وارد شود و از نو ثبت‌نام کند.</p>

				<form method="post" onsubmit="return confirm('آخرین هشدار — همهٔ ثبت‌نام‌ها و مدارک پاک می‌شوند. ادامه؟');">
					<?php wp_nonce_field( 'pz_car_clear_all' ); ?>
					<label>برای تأیید بنویسید: <code>حذف همه</code>
						<input type="text" name="pz_car_confirm" required
						       autocomplete="off" placeholder="حذف همه">
					</label>
					<button type="submit" name="pz_car_clear_all" value="1"
					        class="button pz-car-btn-danger">🗑 حذف همهٔ ثبت‌نام‌ها</button>
				</form>
			</div>
		<?php endif; ?>
	</div>

	<?php /* تأیید حذف تکی — نسخه ۳.۱۹.۰ */ ?>
	<script>
	document.addEventListener('click', function (e) {
		var a = e.target.closest('.pz-car-del');
		if (!a) return;
		var n = a.dataset.name || 'این شخص';
		var f = parseInt(a.dataset.files || '0', 10);
		/* 🛟 ۳.۹۷.۰ — دیگر «برگشت ندارد» نیست؛ به سطل می‌رود */
		var m = 'ثبت‌نام «' + n + '» حذف شود؟';
		if (f > 0) { m += '\n' + f + ' مدرک بارگذاری‌شده هم همراهش به سطل می‌رود.'; }
		m += '\n\n♻️ تا <?php echo (int) PZ_CAR_TRASH_DAYS; ?> روز قابل برگرداندن است.';
		if (!confirm(m)) { e.preventDefault(); }
	});
	</script>

	<?php pz_car_admin_css(); ?>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۴) نمایش مدارک یک نفر
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_init', function () {

	if ( empty( $_GET['pz_docs'] ) ) return;
	if ( ( $_GET['page'] ?? '' ) !== 'pz-car' ) return;
	if ( ! current_user_can( 'manage_options' ) ) return;

	$id = absint( $_GET['pz_docs'] );
	pz_car_render_docs( $id );
	exit;
} );

function pz_car_render_docs( $reg_id ) {
	global $wpdb;

	$tb  = pz_car_table( 'reg' );
	$reg = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tb} WHERE id = %d", $reg_id ) );

	if ( ! $reg ) wp_die( 'یافت نشد.' );

	$files = pz_car_files( $reg_id );
	$slots = pz_car_slots();
	$name  = trim( $reg->first_name . ' ' . $reg->last_name );
	?>
	<!DOCTYPE html>
	<html lang="fa" dir="rtl"><head><meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>مستندات — <?php echo esc_html( $name ); ?></title>
	<style>
	body{margin:0;font-family:Tahoma,sans-serif;background:#f0f0f1;color:#1d2327;line-height:1.9}
	.w{max-width:1000px;margin:0 auto;padding:24px 18px 60px}
	h1{font-size:20px;margin:0 0 4px}
	.m{color:#646970;font-size:13px;margin-bottom:20px}
	.g{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:15px}
	.c{background:#fff;border:1px solid #dcdcde;border-radius:11px;overflow:hidden}
	.c h3{margin:0;padding:10px 13px;font-size:13.5px;background:#f6f7f7;border-bottom:1px solid #dcdcde}
	.c a{display:block;padding:11px;text-align:center}
	.c img{max-width:100%;height:auto;border-radius:6px;display:block;margin:0 auto}
	.c .no{padding:34px 11px;text-align:center;color:#b32d2e;font-size:13px}
	.b{display:inline-block;margin-bottom:16px;padding:7px 15px;background:#2271b1;color:#fff;
	   border-radius:7px;text-decoration:none;font-size:13px}
	/* 🗑 نسخه ۳.۷۰.۰ — نوار ابزار هر مدرک */
	.t{display:flex;flex-wrap:wrap;gap:6px;justify-content:center;padding:0 11px 12px}
	.t a,.t button{display:inline-flex;align-items:center;justify-content:center;min-height:32px;
	   padding:4px 11px;border:1px solid #c3c4c7;background:#f6f7f7;color:#1d2327;border-radius:6px;
	   font-size:12.5px;font-family:inherit;text-decoration:none;cursor:pointer}
	.t a:hover,.t button:hover{background:#eef0f1}
	.t button.d{color:#b32d2e;border-color:#e6b3b3}
	.t button.d:hover{background:#fbeaea}
	.t form{margin:0;display:inline}
	.f{margin:0 0 16px;padding:10px 14px;border-radius:9px;font-size:13.5px}
	.f.ok{background:#edfaef;border:1px solid #9ad2a6;color:#14532d}
	.f.er{background:#fbeaea;border:1px solid #e6b3b3;color:#8a1f1f}
	</style></head><body><div class="w">
	<a class="b" href="<?php echo esc_url( admin_url( 'admin.php?page=pz-car' ) ); ?>">→ بازگشت به گزارش</a>

	<?php /* 🗑 نسخه ۳.۷۰.۰ — نتیجهٔ حذف یا چرخاندن */
	$dd = isset( $_GET['pz_dd'] ) ? sanitize_key( wp_unslash( $_GET['pz_dd'] ) ) : '';
	$dr = isset( $_GET['pz_dr'] ) ? sanitize_key( wp_unslash( $_GET['pz_dr'] ) ) : '';
	if ( $dd === 'ok' ) : ?>
		<div class="f ok">✔ مدرک حذف شد. فایل در پوشهٔ <code>uploads/pz-car/deleted/</code> نگهداری می‌شود.</div>
	<?php elseif ( $dd !== '' ) : ?>
		<div class="f er">✘ <?php echo esc_html( function_exists( 'pz_car_doc_del_reason' )
			? pz_car_doc_del_reason( $dd ) : 'حذف انجام نشد.' ); ?></div>
	<?php endif; ?>
	<?php if ( $dr === 'ok' ) : ?>
		<div class="f ok">✔ تصویر چرخانده شد.</div>
	<?php elseif ( $dr !== '' ) : ?>
		<div class="f er">✘ چرخاندن تصویر ممکن نشد<?php echo $dr === 'nofile' ? ' (فایلی نبود)' : ''; ?>.</div>
	<?php endif; ?>
	<h1><?php echo esc_html( $name ); ?></h1>
	<div class="m">کد ملی <?php echo esc_html( pz_car_fa_num( $reg->nid ) ); ?>
		· موبایل <?php echo esc_html( pz_car_fa_num( $reg->mobile ) ); ?></div>
	<div class="g">
	<?php foreach ( $slots as $slot => $label ) : ?>
		<div class="c">
			<h3><?php echo esc_html( $label ); ?> <span style="color:#646970;font-size:11px">(<?php
				echo esc_html( $slot ); ?>)</span></h3>
			<?php if ( ! empty( $files[ $slot ] ) ) :
				$url = admin_url( 'admin-post.php?action=pz_car_img&id=' . (int) $files[ $slot ]->id
					. '&_wpnonce=' . wp_create_nonce( 'pz_car_img_' . $files[ $slot ]->id ) ); ?>
				<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">
					<img src="<?php echo esc_url( $url ); ?>" alt="<?php echo esc_attr( $label ); ?>" loading="lazy">
				</a>

				<?php /* 🗑🔄 نسخه ۳.۷۰.۰ — همان کارهای کارتابل، اینجا هم
				        خواستهٔ کارفرما: «تمام تنظیمات رو در پیشخوان وردپرس
				        بخش خودرو برای ادمین سایت هم بزار». */ ?>
				<div class="t">
					<?php if ( ! function_exists( 'pz_car_img_is_rotatable' )
					        || pz_car_img_is_rotatable( $files[ $slot ] ) ) : ?>
						<a title="چرخش به چپ" href="<?php echo esc_url( wp_nonce_url(
							admin_url( 'admin-post.php?action=pz_car_doc_rot&id=' . (int) $reg_id
								. '&slot=' . rawurlencode( $slot ) . '&dir=l' ),
							'pz_car_doc_rot_' . (int) $reg_id . $slot ) ); ?>">↺ چپ</a>
						<a title="چرخش به راست" href="<?php echo esc_url( wp_nonce_url(
							admin_url( 'admin-post.php?action=pz_car_doc_rot&id=' . (int) $reg_id
								. '&slot=' . rawurlencode( $slot ) . '&dir=r' ),
							'pz_car_doc_rot_' . (int) $reg_id . $slot ) ); ?>">↻ راست</a>
					<?php endif; ?>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
					      onsubmit="return confirm('مدرک «<?php echo esc_js( $label ); ?>» حذف شود؟\n\nفایل به پوشهٔ deleted منتقل می‌شود و قابل برگرداندن است.\nکارمند می‌تواند دوباره بارگذاری کند.');">
						<input type="hidden" name="action" value="pz_car_doc_del">
						<input type="hidden" name="id" value="<?php echo (int) $reg_id; ?>">
						<input type="hidden" name="slot" value="<?php echo esc_attr( $slot ); ?>">
						<?php wp_nonce_field( 'pz_car_doc_del_' . (int) $reg_id . $slot ); ?>
						<button type="submit" class="d">🗑 حذف</button>
					</form>
				</div>
			<?php else : ?>
				<div class="no">✘ بارگذاری نشده</div>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
	</div></div></body></html>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۵) نمایش امن تصویر
 *
 *  🔴 فایل‌ها در پوشهٔ محافظت‌شده‌اند و فقط از این
 *  مسیر با بررسی دسترسی نمایش داده می‌شوند.
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_post_pz_car_img', function () {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'pz_car_img_' . $id );

	global $wpdb;
	$tb = pz_car_table( 'file' );
	$f  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tb} WHERE id = %d", $id ) );

	if ( ! $f ) wp_die( 'یافت نشد.' );

	$path = pz_car_upload_dir() . '/' . basename( $f->file_path );
	if ( ! file_exists( $path ) ) wp_die( 'فایل موجود نیست.' );

	header( 'Content-Type: ' . ( $f->mime ?: 'application/octet-stream' ) );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Content-Disposition: inline; filename="' . basename( $f->file_name ) . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $path );
	exit;
} );


/* ═══════════════════════════════════════════════════
 *  ۶) خروجی اکسل
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_post_pz_car_excel', function () {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );
	check_admin_referer( 'pz_car_excel' );

	$rows = pz_car_report_rows( sanitize_key( $_GET['st'] ?? 'all' ) );
	$cols = pz_car_report_cols();

	$file = 'car-report-' . date( 'Y-m-d' ) . '.csv';

	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="' . $file . '"' );

	$out = fopen( 'php://output', 'w' );

	/* BOM تا اکسل فارسی را درست بخواند */
	fwrite( $out, "\xEF\xBB\xBF" );

	fputcsv( $out, array_values( $cols ) );

	foreach ( $rows as $i => $r ) {
		$d    = pz_car_row_data( $r, $from + $i );
		$line = [];
		foreach ( array_keys( $cols ) as $k ) {
			$line[] = $d[ $k ] ?? '';
		}
		fputcsv( $out, $line );
	}

	fclose( $out );
	exit;
} );


/* ═══════════════════════════════════════════════════
 *  ۷) دانلود زیپ — یک نفر
 * ═══════════════════════════════════════════════════ */

/* ═══════════════════════════════════════════════════
 *  📊 خروجی اکسل رنگی — نسخه ۳.۳۵.۰
 *
 *  خواستهٔ کارفرما: «خروجی اکسل برای عکس‌ها یه ستون بزار که
 *  اگر عکس‌ها رو وارد کرده تیک سبز بخوره، اگر وارد نکرده
 *  ضربدر بخوره»
 *
 *  CSV رنگ ندارد. پس فایل .xls می‌سازیم که در واقع جدول HTML
 *  است؛ اکسل و لیبره‌آفیس هر دو بازش می‌کنند و رنگ را نشان
 *  می‌دهند. هیچ کتابخانهٔ اضافه‌ای لازم نیست.
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_post_pz_car_xls', 'pz_car_export_xls' );

function pz_car_export_xls() {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );
	check_admin_referer( 'pz_car_xls' );

	/* 🔴 نسخه ۳.۳۷.۰ — همهٔ افراد مجاز، نه فقط ثبت‌نام‌کرده‌ها */
	$rows = pz_car_people_rows( sanitize_key( $_GET['st'] ?? 'all' ) );
	$cols = pz_car_report_cols();
	$cols['_state']   = 'وضعیت کلی';
	$cols['_missing'] = 'چه چیزی مانده';
	$docs = array_keys( pz_car_slots() );
	$name = 'car-report-' . date( 'Y-m-d' ) . '.xls';
	$state_txt = [ 'done' => 'ثبت نهایی', 'draft' => 'در حال تکمیل',
	               'none' => 'هنوز وارد سامانه نشده' ];

	header( 'Content-Type: application/vnd.ms-excel; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	header( 'Pragma: no-cache' );

	echo "\xEF\xBB\xBF";

	$css = 'table{border-collapse:collapse;font-family:Tahoma;font-size:11pt}'
		. 'th{background:#1f6f5f;color:#fff;border:1px solid #14483d;padding:6px 8px;font-weight:bold}'
		. 'td{border:1px solid #cfd8d8;padding:5px 8px}'
		. '.ok{background:#e4f7ee;color:#127a52;font-weight:bold;text-align:center;font-size:14pt}'
		. '.no{background:#fdeaea;color:#c62828;font-weight:bold;text-align:center;font-size:14pt}'
		. '.num{mso-number-format:"\\@"}'
		. '.done{background:#eef7f4}';

	echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="utf-8">';
	echo '<style>' . $css . '</style></head><body><table dir="rtl"><tr>';

	foreach ( $cols as $label ) {
		echo '<th>' . esc_html( $label ) . '</th>';
	}
	echo '</tr>';

	foreach ( $rows as $i => $r ) {

		$fresh = ( (int) ( $r->id ?? 0 ) === 0 );
		$state = $r->_state ?? ( $r->status === 'done' ? 'done' : 'draft' );
		$d     = $fresh ? [] : pz_car_row_data( $r, $i + 1, false );

		$d['row']        = $i + 1;
		$d['first_name'] = $r->first_name;
		$d['last_name']  = $r->last_name;
		$d['nid']        = $r->nid;
		$d['mobile']     = $r->mobile;
		$d['unit']       = $r->unit;
		$d['region']     = $r->region;
		$d['_state']     = $state_txt[ $state ] ?? '';
		$d['_missing']   = $fresh ? 'هنوز وارد سامانه نشده'
			: implode( ' · ', (array) ( $r->_missing ?? [] ) );

		echo '<tr class="' . ( $state === 'done' ? 'done' : '' ) . '">';

		foreach ( $cols as $k => $label ) {

			$v = (string) ( $d[ $k ] ?? '' );

			if ( $fresh && in_array( $k, $docs, true ) ) {
				echo '<td class="no">✘</td>';
				continue;
			}

			/* ستون مدارک → تیک سبز یا ضربدر قرمز */
			if ( in_array( $k, $docs, true ) ) {
				$has = ( $v === 'دارد' );
				echo '<td class="' . ( $has ? 'ok' : 'no' ) . '">' . ( $has ? '✔' : '✘' ) . '</td>';
				continue;
			}

			/* شماره‌هایی که صفر اولشان نباید بپرد → متنی بمانند */
			$cls = in_array( $k, [ 'nid', 'mobile', 'sheba', 'postcode', 'tel',
			                       'shenas_no', 'agency_code' ], true ) ? 'num' : '';

			echo '<td class="' . esc_attr( $cls ) . '">' . esc_html( $v ) . '</td>';
		}
		echo '</tr>';
	}

	echo '</table><p style="font-family:Tahoma;font-size:9pt;color:#666">';
	echo 'سامانه خدمات کارکنان — رفاه‌یار · ';
	echo esc_html( pz_car_fa_num( count( $rows ) ) ) . ' ردیف · ';
	echo esc_html( date_i18n( 'Y/m/d H:i' ) );
	echo '</p></body></html>';
	exit;
}


add_action( 'admin_post_pz_car_zip_one', function () {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'pz_car_zip_one_' . $id );

	if ( ! class_exists( 'ZipArchive' ) ) {
		wp_die( 'افزونهٔ ZipArchive روی سرور فعال نیست. با میزبان تماس بگیرید.' );
	}

	global $wpdb;
	$tb  = pz_car_table( 'reg' );
	$reg = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tb} WHERE id = %d", $id ) );

	if ( ! $reg ) wp_die( 'یافت نشد.' );

	$tmp = wp_tempnam( 'pz-car-' );
	$zip = new ZipArchive();

	if ( $zip->open( $tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) {
		wp_die( 'ساخت فایل فشرده ممکن نشد.' );
	}

	pz_car_zip_person( $zip, $reg, '' );
	$zip->close();

	$name = pz_car_safe_name( $reg ) . '.zip';

	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	header( 'Content-Length: ' . filesize( $tmp ) );
	readfile( $tmp );
	@unlink( $tmp );
	exit;
} );


/* ═══════════════════════════════════════════════════
 *  ۸) دانلود زیپ — همه
 *
 *  خواستهٔ کارفرما: «دانلود زیپ کل افراد به همراه
 *  مستندات هم بزار»
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_post_pz_car_zip_all', function () {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );
	check_admin_referer( 'pz_car_zip_all' );

	if ( ! class_exists( 'ZipArchive' ) ) {
		wp_die( 'افزونهٔ ZipArchive روی سرور فعال نیست. با میزبان تماس بگیرید.' );
	}

	$rows = pz_car_report_rows( sanitize_key( $_GET['st'] ?? 'all' ) );
	if ( ! $rows ) wp_die( 'موردی برای دانلود نیست.' );

	/* 🗜 نسخه ۳.۳۵.۰ — دانلود دسته‌ای
	   با ۳۲۹ نفر × ۵ مدرک، یک زیپِ یک‌جا به تایم‌اوت و کمبود
	   حافظه می‌خورد. حالا می‌شود ۵۰ نفر ۵۰ نفر گرفت. */
	$total = count( $rows );
	$from  = max( 1, absint( $_GET['from'] ?? 1 ) );
	$to    = absint( $_GET['to'] ?? 0 );
	$to    = $to > 0 ? min( $to, $total ) : $total;
	$part  = ( $from > 1 || $to < $total );

	if ( $part ) {
		$rows = array_slice( $rows, $from - 1, $to - $from + 1 );
		if ( ! $rows ) wp_die( 'محدودهٔ انتخابی خالی است.' );
	}

	@set_time_limit( 600 );
	@ini_set( 'memory_limit', '512M' );

	$tmp = wp_tempnam( 'pz-car-all-' );
	$zip = new ZipArchive();

	if ( $zip->open( $tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) {
		wp_die( 'ساخت فایل فشرده ممکن نشد.' );
	}

	/* فهرست کلی داخل زیپ */
	$cols = pz_car_report_cols();
	$csv  = "\xEF\xBB\xBF" . implode( ',', array_map( 'pz_car_csv_cell', array_values( $cols ) ) ) . "\r\n";

	foreach ( $rows as $i => $r ) {
		$d    = pz_car_row_data( $r, $i + 1 );
		$line = [];
		foreach ( array_keys( $cols ) as $k ) {
			$line[] = pz_car_csv_cell( $d[ $k ] ?? '' );
		}
		$csv .= implode( ',', $line ) . "\r\n";

		/* هر نفر یک پوشه با نام خودش */
		pz_car_zip_person( $zip, $r, pz_car_safe_name( $r ) . '/' );
	}

	$zip->addFromString( 'فهرست-کامل.csv', $csv );
	$zip->close();

	$name = $part
		? 'car-' . $from . '-' . $to . '-' . date( 'Y-m-d' ) . '.zip'
		: 'car-all-' . date( 'Y-m-d' ) . '.zip';

	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	header( 'Content-Length: ' . filesize( $tmp ) );
	readfile( $tmp );
	@unlink( $tmp );
	exit;
} );

/**
 * افزودن مدارک و اطلاعات یک نفر به زیپ
 */
function pz_car_zip_person( $zip, $reg, $prefix = '' ) {

	$files = pz_car_files( $reg->id );
	$slots = pz_car_slots();
	$dir   = pz_car_upload_dir();

	foreach ( $slots as $slot => $label ) {
		if ( empty( $files[ $slot ] ) ) continue;

		$path = $dir . '/' . basename( $files[ $slot ]->file_path );
		if ( ! file_exists( $path ) ) continue;

		$ext = pathinfo( $path, PATHINFO_EXTENSION );
		$zip->addFile( $path, $prefix . $slot . '.' . $ext );
	}

	/* برگهٔ اطلاعات متنی */
	$txt = '';
	foreach ( pz_car_report_cols() as $k => $label ) {
		if ( $k === 'row' ) continue;
		$d = pz_car_row_data( $reg, 0, false );
		$txt .= $label . ': ' . ( $d[ $k ] ?? '' ) . "\r\n";
	}

	$zip->addFromString( $prefix . 'اطلاعات.txt', "\xEF\xBB\xBF" . $txt );
}

/**
 * نام امن برای پوشه و فایل زیپ
 */
function pz_car_safe_name( $reg ) {
	$n = trim( $reg->first_name . '-' . $reg->last_name );
	$n = str_replace( [ ' ', '/', '\\', ':', '*', '?', '"', '<', '>', '|' ], '-', $n );
	$n = trim( $n, '-' );
	return $n !== '' ? $n . '-' . $reg->nid : 'user-' . $reg->nid;
}

function pz_car_csv_cell( $v ) {
	$v = (string) $v;
	if ( strpbrk( $v, ",\"\r\n" ) !== false ) {
		return '"' . str_replace( '"', '""', $v ) . '"';
	}
	return $v;
}


/* ═══════════════════════════════════════════════════
 *  ۹) استایل پیشخوان
 * ═══════════════════════════════════════════════════ */

function pz_car_admin_css() {
	?>
	<style>
	.pz-car-wrap{max-width:100%}
	.pz-car-cards{display:flex;gap:13px;flex-wrap:wrap;margin:16px 0}
	.pz-car-card{background:#fff;border:1px solid #dcdcde;border-radius:11px;
	  padding:14px 22px;text-align:center;min-width:110px}
	.pz-car-card b{display:block;font-size:24px;color:#2271b1}
	.pz-car-card span{font-size:12px;color:#646970}
	.pz-car-card.ok b{color:#0f7a54}
	.pz-car-card.wait b{color:#c98a1f}
	.pz-car-tools{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0;clear:both}
	.pz-car-tools{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:14px 0}
	.pz-zip-group{display:inline-flex;flex-wrap:wrap;gap:6px;align-items:center;
	  background:#f6f7f7;border:1px solid #dcdcde;border-radius:8px;padding:6px 10px}
	.pz-zip-group b{font-size:12px;color:#50575e;margin-left:4px}
	.pz-zip-group .button{padding:0 8px;min-height:26px;line-height:24px;font-size:12px}
	.pz-zip-info{font-size:12px;color:#646970;margin-inline-start:auto}
	.pz-zip-off{background:#fcf0f1;border:1px solid #d63638;border-radius:8px;
	  padding:6px 12px;font-size:12.5px;color:#d63638}
	@media print{.pz-car-tools{display:none}}

	.pz-car-empty{background:#fff;border:1px solid #dcdcde;border-radius:12px;
	  padding:44px 20px;text-align:center;margin-top:20px}
	.pz-car-tablewrap{overflow-x:auto;background:#fff;border-radius:10px;
	  border:1px solid #dcdcde;margin-top:12px}
	.pz-car-table{border:0;min-width:1400px;font-size:12.5px}
	.pz-car-table th{white-space:nowrap;font-size:12px}
	.pz-car-table td{vertical-align:middle;max-width:220px;overflow:hidden;
	  text-overflow:ellipsis;white-space:nowrap}
	.pz-car-table .tick-ok{color:#0f7a54;font-size:16px;text-align:center;font-weight:700}
	.pz-car-table .tick-no{color:#b32d2e;font-size:16px;text-align:center}
	.pz-car-dim{color:#a7aaad}

	/* ── دکمهٔ حذف تکی — نسخه ۳.۱۹.۰ ── */
	.pz-car-del{color:#b32d2e!important;border-color:#d6a5a5!important;
	  text-align:center;min-width:34px}
	.pz-car-del:hover{background:#fbeaea!important;border-color:#b32d2e!important;
	  color:#8a1f20!important}

	/* ── کادر پاک‌سازی همه ── */
	.pz-car-danger{margin-top:26px;background:#fff;border:1px solid #e0b4b4;
	  border-inline-start:4px solid #b32d2e;border-radius:11px;padding:18px 22px}
	.pz-car-danger h2{margin:0 0 9px;font-size:16px;color:#b32d2e}
	.pz-car-danger p{margin:0 0 9px;font-size:13px;line-height:1.9}
	.pz-car-danger form{display:flex;align-items:center;gap:11px;
	  flex-wrap:wrap;margin-top:13px}
	.pz-car-danger label{font-size:13px}
	.pz-car-danger input[type=text]{margin-inline-start:7px;width:150px}
	.pz-car-btn-danger{color:#b32d2e!important;border-color:#b32d2e!important}
	.pz-car-btn-danger:hover{background:#b32d2e!important;color:#fff!important}

	@media print{
	  .no-print,#adminmenumain,#wpadminbar,#wpfooter,.pz-car-tools,.subsubsub,
	  .pz-car-danger{display:none!important}
	  .pz-car-table{min-width:0;font-size:10px}
	  #wpcontent{margin:0!important;padding:0!important}
	}
	</style>
	<?php
}
