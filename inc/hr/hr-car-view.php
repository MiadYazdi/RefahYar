<?php
/**
 * 🚗 نمای ثبت‌نام‌های خودرو در سایت — نسخه ۳.۲۰.۰
 *
 * خواستهٔ کارفرما:
 *   «یه کادر دیگه اضافه کن کادر خرید خودرو … همه رو نشون بده
 *    و چیزایی که گفتیم»
 *   و در پاسخ به سؤال دسترسی: «همه‌چیز — مثل پیشخوان»
 *
 * یعنی خانم آبرونتن و آقای یزدی بدون رفتن به پیشخوان
 * وردپرس، ثبت‌نام‌ها را ببینند · اکسل بگیرند · زیپ مدارک
 * بگیرند · و در صورت لزوم حذف کنند.
 *
 * 🔴 هیچ تابع دیتابیسی اینجا نوشته نشد.
 *    همه از سامانهٔ خودرو قرض گرفته شده‌اند:
 *      pz_car_report_rows · pz_car_report_cols
 *      pz_car_row_data    · pz_car_files
 *      pz_car_delete_reg  (نسخه ۳.۱۹.۰)
 *    پس اگر منطق آنجا عوض شود، اینجا هم خودکار عوض می‌شود —
 *    دو نسخهٔ جدا از یک منطق نداریم.
 *
 * @package RefahYar
 * @since   3.20.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) آیا سامانهٔ خودرو در دسترس است؟
 * ═══════════════════════════════════════════════════ */

function pz_hr_car_ready() {
	return function_exists( 'pz_car_table_exists' )
	    && function_exists( 'pz_car_report_rows' )
	    && pz_car_table_exists( 'reg' );
}


/* ═══════════════════════════════════════════════════
 *  ۲) حذف ثبت‌نام از سایت
 *
 *  🔴 چهار لایه — همان الگوی پیشخوان:
 *    ۱ وارد شده باشد
 *    ۲ نقش hr یا ceo
 *    ۳ nonce مخصوص همان ردیف
 *    ۴ تأیید در مرورگر
 * ═══════════════════════════════════════════════════ */

add_action( 'template_redirect', function () {

	if ( empty( $_POST['pz_hr_car_del'] ) ) return;

	$rid   = (int) $_POST['pz_hr_car_del'];
	$nonce = $_POST['pz_hr_car_nonce'] ?? '';

	if ( ! wp_verify_nonce( $nonce, 'pz_hr_car_del_' . $rid ) ) {
		$GLOBALS['pz_hr_car_msg'] = [ 'bad', 'نشست شما منقضی شده. صفحه را تازه کنید.' ];
		return;
	}

	/* 🔒 نسخه ۳.۲۰.۱ — همان دسترسی نما، اینجا هم بررسی می‌شود
	   👁 نسخه ۳.۶۴.۰ — مشاهده‌گر حق حذف ندارد */
	$can_del = function_exists( 'pz_hr_car_can' )
		? pz_hr_car_can( 'delete' )
		: ( function_exists( 'pz_hr_can_see_car' ) && pz_hr_can_see_car() );

	if ( ! $can_del ) {
		$GLOBALS['pz_hr_car_msg'] = [ 'bad', 'شما اجازهٔ این کار را ندارید.' ];
		return;
	}

	if ( ! function_exists( 'pz_car_delete_reg' ) ) {
		$GLOBALS['pz_hr_car_msg'] = [ 'bad', 'سامانهٔ خودرو در دسترس نیست.' ];
		return;
	}

	$r = pz_car_delete_reg( $rid );

	if ( $r['ok'] ) {
		$me = pz_hr_current();

		/* 🔖 ۳.۹۷.۰ — نشان «#T12» تا «گزارش فعالیت» همین رویداد را به
		   ردیف سطل وصل کند و کنارش دکمهٔ «برگرداندن» بگذارد. */
		$pz_tid = (int) ( $r['trash'] ?? 0 );

		if ( function_exists( 'pz_car_log' ) ) {
			pz_car_log( 'site_delete',
				sprintf( 'حذف از سایت توسط %s — %d فایل%s',
					trim( ( $me['first_name'] ?? '' ) . ' ' . ( $me['last_name'] ?? '' ) ),
					(int) $r['files'],
					$pz_tid ? ' — ♻️ در سطل #T' . $pz_tid : '' ),
				$r['nid'] );
		}

		/* 🛟 ۳.۹۷.۰ — پیام دیگر نمی‌گوید «پاک شد»؛ چون پاک نمی‌شود. */
		$GLOBALS['pz_hr_car_msg'] = [ 'ok', $pz_tid
			? sprintf( 'ثبت‌نام کد ملی %s حذف شد — %d فایل به سطل بازیافت رفت و تا %s روز قابل برگرداندن است.',
				$r['nid'], (int) $r['files'], pz_car_fa_num( PZ_CAR_TRASH_DAYS ) )
			: sprintf( 'ثبت‌نام کد ملی %s حذف شد — %d فایل پاک شد.',
				$r['nid'], (int) $r['files'] ) ];
	} else {
		$GLOBALS['pz_hr_car_msg'] = [ 'bad', 'ردیف پیدا نشد.' ];
	}
}, 6 );


/* ═══════════════════════════════════════════════════
 *  ۲.۲) 🗑 حذف تکیِ یک مدرک — نسخه ۳.۷۰.۰
 *
 *  همان چهار لایهٔ حذف ثبت‌نام:
 *    ۱ وارد شده باشد   ۲ نقش hr یا ceo (و نه «فقط مشاهده»)
 *    ۳ nonce مخصوص همان نفر و همان مدرک
 *    ۴ تأیید در مرورگر
 *
 *  🛟 فایل نابود نمی‌شود؛ به pz-car/deleted/ منتقل می‌شود.
 * ═══════════════════════════════════════════════════ */

add_action( 'template_redirect', function () {

	if ( empty( $_POST['pz_hr_docdel_slot'] ) ) return;

	$rid  = isset( $_POST['pz_hr_docdel_id'] ) ? absint( $_POST['pz_hr_docdel_id'] ) : 0;
	$slot = strtoupper( sanitize_key( wp_unslash( $_POST['pz_hr_docdel_slot'] ) ) );

	if ( ! wp_verify_nonce( $_POST['pz_hr_docdel_nonce'] ?? '', 'pz_hr_car_docdel_' . $rid . $slot ) ) {
		$GLOBALS['pz_hr_car_msg'] = [ 'bad', 'نشست شما منقضی شده. صفحه را تازه کنید.' ];
		return;
	}

	/* 👁 مشاهده‌گر (خانم فلاح) حق حذف ندارد — نگهبان سمت سرور */
	$can = function_exists( 'pz_hr_car_can' )
		? pz_hr_car_can( 'delete' )
		: ( function_exists( 'pz_hr_can_see_car' ) && pz_hr_can_see_car() );

	if ( ! $can ) {
		$GLOBALS['pz_hr_car_msg'] = [ 'bad', 'دسترسی شما «فقط مشاهده» است؛ اجازهٔ حذف مدرک را ندارید.' ];
		return;
	}

	if ( ! function_exists( 'pz_car_doc_delete' ) ) {
		$GLOBALS['pz_hr_car_msg'] = [ 'bad', 'سامانهٔ خودرو در دسترس نیست.' ];
		return;
	}

	$me  = function_exists( 'pz_hr_current' ) ? pz_hr_current() : [];
	$who = trim( ( $me['first_name'] ?? '' ) . ' ' . ( $me['last_name'] ?? '' ) );
	$res = pz_car_doc_delete( $rid, $slot, $who ?: 'کارتابل' );

	$GLOBALS['pz_hr_car_msg'] = $res['ok']
		? [ 'ok', sprintf( 'مدرک «%s» حذف شد. کارمند می‌تواند دوباره بارگذاری کند.', $res['label'] ) ]
		: [ 'bad', pz_car_doc_del_reason( $res['why'] ) ];
}, 6 );


/* ═══════════════════════════════════════════════════
 *  ۲.۳) 📤 بارگذاری مدرک به‌جای کارمند — نسخه ۳.۷۸.۰
 *
 *  کارفرما: «بارگذاری مدرک به‌جای کارمند، اینو بزار در کارتابل
 *  آقای یزدی فقط».
 *
 *  چهار لایه مثل بقیهٔ کارهای حساس:
 *    ۱ وارد شده باشد   ۲ اجازهٔ 'upload' داشته باشد (تنظیمات)
 *    ۳ nonce مخصوص همان نفر و همان خانه
 *    ۴ اگر مدرکی از قبل هست، تأیید در مرورگر
 * ═══════════════════════════════════════════════════ */

add_action( 'template_redirect', function () {

	if ( empty( $_POST['pz_hr_upfile_slot'] ) ) return;

	$rid  = isset( $_POST['pz_hr_upfile_id'] ) ? absint( $_POST['pz_hr_upfile_id'] ) : 0;
	$slot = strtoupper( sanitize_key( wp_unslash( $_POST['pz_hr_upfile_slot'] ) ) );

	if ( ! wp_verify_nonce( $_POST['pz_hr_upfile_nonce'] ?? '', 'pz_hr_car_upfile_' . $rid . $slot ) ) {
		$GLOBALS['pz_hr_car_msg'] = [ 'bad', 'نشست شما منقضی شده. صفحه را تازه کنید.' ];
		return;
	}

	$can = function_exists( 'pz_hr_car_can' ) ? pz_hr_car_can( 'upload' ) : false;
	if ( ! $can ) {
		$GLOBALS['pz_hr_car_msg'] = [ 'bad', 'شما اجازهٔ بارگذاری مدرک ندارید.' ];
		return;
	}

	if ( ! function_exists( 'pz_car_admin_upload_doc' ) ) {
		$GLOBALS['pz_hr_car_msg'] = [ 'bad', 'سامانهٔ خودرو در دسترس نیست.' ];
		return;
	}

	$me  = function_exists( 'pz_hr_current' ) ? pz_hr_current() : [];
	$who = trim( ( $me['first_name'] ?? '' ) . ' ' . ( $me['last_name'] ?? '' ) );

	$res = pz_car_admin_upload_doc( $rid, $slot, $_FILES['pz_hr_upfile'] ?? [], $who ?: 'کارتابل' );

	$GLOBALS['pz_hr_car_msg'] = $res['ok']
		? [ 'ok', sprintf( 'مدرک «%s» %s.', $res['label'],
			$res['replaced'] ? 'جایگزین شد — فایل قبلی در سطل نگه داشته شد' : 'بارگذاری شد' ) ]
		: [ 'bad', pz_car_admin_upload_reason( $res ) ];
}, 6 );


/* ═══════════════════════════════════════════════════
 *  ۲.۵) 🔍 جستجو و «تعداد در صفحه» — نسخه ۳.۵۱.۰
 *
 *  خواستهٔ کارفرما:
 *    «داخل پنل hr تو قسمت خرید خودرو قابلیت جستجو هم بزار
 *     که بتونه سرچ کنه … و تعداد در صفحه داشته باشه یعنی اگر
 *     خواست بکنه ۱۰۰ در صفحه … حداکثر هم ۵۰۰ تا در صفحه
 *     و فقط hr رو اینکار بکن»
 *
 *  🔒 دامنهٔ کار: فقط کارتابل سایت (/hr/?view=car).
 *     هیچ چیزی در سامانهٔ خودروِ کارمندان (/panel) و
 *     هیچ فیلدی از فرم خرید خودرو دست نخورده است.
 * ═══════════════════════════════════════════════════ */

/**
 * یکسان‌سازی متن برای جستجو
 *
 * چرا لازم است؟ چون کاربر ممکن است «۰۹۱۲» فارسی بنویسد یا
 * «علي» با «ي» عربی، یا «نیم‌فاصله» داشته باشد. بدون این کار
 * جستجوی «علی» شخصِ «علي» را پیدا نمی‌کند.
 */
function pz_hr_car_norm( $s ) {

	$s = (string) $s;

	$s = strtr( $s, [
		'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
		'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
		'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
		'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
		'ي' => 'ی', 'ك' => 'ک', 'ۀ' => 'ه', 'ة' => 'ه',
		'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ؤ' => 'و',
	] );

	/* نیم‌فاصله · خط تیره · زیرخط → فاصلهٔ ساده */
	$s = str_replace( [ "\xE2\x80\x8C", "\xE2\x80\x8F", "\xE2\x80\x8E", '-', '_', '‌' ], ' ', $s );

	$s = preg_replace( '/\s+/u', ' ', $s );
	$s = trim( (string) $s );

	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $s, 'UTF-8' ) : strtolower( $s );
}

/**
 * عبارت جستجوی فعلی (از نشانی صفحه)
 */
function pz_hr_car_search_q() {
	// phpcs:ignore WordPress.Security.NonceVerification
	$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	return mb_substr( $q, 0, 80 );
}

/**
 * فیلتر کردن ردیف‌ها با عبارت جستجو
 *
 * · هر واژه جداگانه بررسی می‌شود؛ «احمدی شهرکرد» یعنی هر دو باشند.
 * · ستون‌های جستجو: نام · نام خانوادگی · کد ملی · موبایل ·
 *   محل خدمت · شهرستان · خودرو · رنگ · بانک · کد پرسنلی.
 * · کلیدهای آرایه دست‌نخورده برمی‌گردند؛ تصمیم دربارهٔ شماره‌گذاری
 *   با فراخوانی‌کننده است.
 */
function pz_hr_car_filter_rows( $rows, $q ) {

	$q = pz_hr_car_norm( $q );
	if ( $q === '' ) return $rows;

	$words = preg_split( '/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY );
	if ( ! $words ) return $rows;

	$fields = [ 'first_name', 'last_name', 'nid', 'mobile', 'unit', 'region',
	            'car_model', 'car_color', 'bank_name', 'emp_code' ];

	$out = [];

	foreach ( (array) $rows as $k => $r ) {

		$parts = [];
		foreach ( $fields as $f ) {
			if ( is_object( $r ) && isset( $r->$f ) ) {
				$parts[] = (string) $r->$f;
			} elseif ( is_array( $r ) && isset( $r[ $f ] ) ) {
				$parts[] = (string) $r[ $f ];
			}
		}

		$hay = pz_hr_car_norm( implode( ' ', $parts ) );

		$ok = true;
		foreach ( $words as $w ) {
			if ( mb_strpos( $hay, $w ) === false ) { $ok = false; break; }
		}

		if ( $ok ) $out[ $k ] = $r;
	}

	return $out;
}

/**
 * گزینه‌های «تعداد در صفحه» — سقف ۵۰۰ (خواستهٔ کارفرما)
 */
function pz_hr_car_per_choices() {

	$list = [ 25, 50, 100, 200, 500 ];

	$def = function_exists( 'pz_car_rows_per_page' ) ? (int) pz_car_rows_per_page() : 50;
	if ( $def >= 10 && $def <= 500 && ! in_array( $def, $list, true ) ) {
		$list[] = $def;
	}

	sort( $list );
	return $list;
}

/**
 * تعداد ردیف در هر صفحه
 *
 * پیش‌فرض از تنظیمات پیشخوان (خودرو ← تنظیمات ← فهرست) می‌آید،
 * ولی مدیرِ کارتابل می‌تواند همان‌جا در صفحه عوضش کند.
 * کف ۱۰ · سقف ۵۰۰.
 */
function pz_hr_car_per_page() {

	$def = function_exists( 'pz_car_rows_per_page' ) ? (int) pz_car_rows_per_page() : 50;
	if ( $def < 10 )  $def = 10;
	if ( $def > 500 ) $def = 500;

	// phpcs:ignore WordPress.Security.NonceVerification
	if ( ! isset( $_GET['per'] ) ) return $def;

	// phpcs:ignore WordPress.Security.NonceVerification
	$per = absint( wp_unslash( $_GET['per'] ) );
	if ( $per < 10 )  $per = 10;
	if ( $per > 500 ) $per = 500;

	return $per;
}

/**
 * ورودی‌های مخفیِ لازم برای فرم GET
 *
 * اگر نشانی صفحهٔ کارتابل خودش پارامتر داشته باشد
 * (مثلاً ?page_id=۱۲ وقتی پیوند یکتا ساده است)، فرم GET
 * آن را پاک می‌کند. پس همه را به‌صورت hidden برمی‌گردانیم.
 */
/* ═══════════════════════════════════════════════════
 *  ۲.۷) ↕ مرتب‌سازی فهرست — نسخه ۳.۷۰.۰
 *
 *  متن کارفرما: «در اینجا ترتیب و انتخاب هم داشته باشه مثلا
 *  مرتب کردن براساس تاریخ ثبت یا نوع خودرو یا درصد تکمیل هرچی
 *  داره و اینکه جدید و قدیم هم داشته باشه».
 *
 *  همان الگوی جستجو: روی همان فهرستِ آماده انجام می‌شود، پس
 *  هیچ پرس‌وجوی تازه‌ای به دیتابیس نمی‌خورد.
 * ═══════════════════════════════════════════════════ */

/**
 * ستون‌هایی که می‌شود بر اساسشان مرتب کرد
 *
 * کلید => [ برچسب, جهت پیش‌فرض, نوع ]
 *
 * «نوع» تعیین می‌کند برچسب کشویی «ترتیب» چه باشد — خواستهٔ کارفرما
 * در ۳.۷۲.۰: «هرکدام جدا باشه؛ جدید به قدیم، الف به ی، قدیم اینا جدا باشه».
 */
function pz_hr_car_sort_fields() {
	return [
		'row'     => [ 'ترتیب فهرست (پیش‌فرض)', 'asc',  'row'   ],
		'name'    => [ 'نام',                    'asc',  'text'  ],
		'lname'   => [ 'نام خانوادگی',           'asc',  'text'  ],
		'nid'     => [ 'کد ملی',                 'asc',  'num'   ],
		'mobile'  => [ 'موبایل',                 'asc',  'num'   ],
		'unit'    => [ 'محل خدمت',               'asc',  'text'  ],
		'car'     => [ 'نوع خودرو',              'asc',  'text'  ],
		'docs'    => [ 'تعداد مدارک',            'desc', 'num'   ],
		'percent' => [ 'درصد تکمیل',             'desc', 'num'   ],
		'state'   => [ 'وضعیت',                  'desc', 'state' ],
		'date'    => [ 'تاریخ ثبت',              'desc', 'date'  ],
	];
}

/**
 * برچسب دو گزینهٔ «ترتیب» برای ستون انتخاب‌شده — نسخه ۳.۷۲.۰
 *
 * قبلاً یک متن سرجمع بود («صعودی — الف→ی · کم→زیاد · قدیم→جدید»)
 * که هم طولانی بود، هم کادر را به‌هم می‌ریخت، هم گیج‌کننده بود.
 * حالا برای هر ستون فقط همان چیزی نوشته می‌شود که معنی دارد.
 *
 * @return array [ asc => برچسب, desc => برچسب ]
 */
function pz_hr_car_dir_labels( $key ) {

	$f    = pz_hr_car_sort_fields();
	$type = $f[ $key ][2] ?? 'text';

	$map = [
		'text'  => [ 'asc' => 'الف → ی',                'desc' => 'ی → الف' ],
		'num'   => [ 'asc' => 'کم → زیاد',              'desc' => 'زیاد → کم' ],
		'date'  => [ 'asc' => 'قدیم → جدید',            'desc' => 'جدید → قدیم' ],
		'state' => [ 'asc' => 'شروع نکرده → ثبت نهایی', 'desc' => 'ثبت نهایی → شروع نکرده' ],
		'row'   => [ 'asc' => 'از اول فهرست',           'desc' => 'از آخر فهرست' ],
	];

	return $map[ $type ] ?? $map['text'];
}

/**
 * 🚗 فهرست خودروهای موجود در همین داده — نسخه ۳.۷۲.۰
 *
 * خواستهٔ کارفرما: «بغلش یه کادر بیاد، انتخاب انواع خودرو تو لیست رو
 * نشون بده؛ مثلاً فقط خودروهای دنا یا رانا — هرچی تو لیست هست».
 *
 * نام‌ها از خودِ داده درمی‌آیند، نه از فهرست تنظیمات — پس اگر کسی
 * خودرویی داشته باشد که دیگر در تنظیمات نیست، باز هم پیدا می‌شود.
 *
 * @return array [ نام خودرو => تعداد ]  + کلید ویژهٔ __none
 */
function pz_hr_car_model_list( $rows ) {

	$out  = [];
	$none = 0;

	foreach ( $rows as $r ) {
		$m = trim( (string) ( $r->car_model ?? '' ) );
		if ( $m === '' ) { $none++; continue; }
		$out[ $m ] = ( $out[ $m ] ?? 0 ) + 1;
	}

	uksort( $out, function ( $a, $b ) {
		return strcmp( pz_hr_car_fa_key( $a ), pz_hr_car_fa_key( $b ) );
	} );

	if ( $none ) $out['__none'] = $none;

	return $out;
}

/** خودروی انتخاب‌شده برای فیلتر (از نشانی) */
function pz_hr_car_model_filter() {
	// phpcs:ignore WordPress.Security.NonceVerification
	$v = isset( $_GET['car'] ) ? sanitize_text_field( wp_unslash( $_GET['car'] ) ) : '';
	return mb_substr( trim( $v ), 0, 120 );
}

/**
 * فیلتر کردن ردیف‌ها بر اساس نوع خودرو
 *
 * ⚠️ مقایسه با pz_hr_car_norm انجام می‌شود تا «ی/ي» و «ک/ك» و
 * فاصلهٔ اضافه باعث نشوند خودرویی پیدا نشود.
 */
function pz_hr_car_filter_model( $rows, $model ) {

	if ( $model === '' ) return $rows;

	$want = pz_hr_car_norm( $model );
	$out  = [];

	foreach ( $rows as $r ) {
		$m = trim( (string) ( $r->car_model ?? '' ) );

		if ( $model === '__none' ) {
			if ( $m === '' ) $out[] = $r;
			continue;
		}

		if ( $m !== '' && pz_hr_car_norm( $m ) === $want ) $out[] = $r;
	}

	return $out;
}


/** ستون مرتب‌سازی فعلی */
function pz_hr_car_sort_key() {
	// phpcs:ignore WordPress.Security.NonceVerification
	$k = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : 'row';
	return isset( pz_hr_car_sort_fields()[ $k ] ) ? $k : 'row';
}

/** جهت مرتب‌سازی فعلی — اگر داده نشده، پیش‌فرضِ همان ستون */
function pz_hr_car_sort_dir( $key = null ) {

	$key = $key ?: pz_hr_car_sort_key();

	// phpcs:ignore WordPress.Security.NonceVerification
	$d = isset( $_GET['dir'] ) ? sanitize_key( wp_unslash( $_GET['dir'] ) ) : '';

	if ( $d === 'asc' || $d === 'desc' ) return $d;

	$f = pz_hr_car_sort_fields();
	return $f[ $key ][1] ?? 'asc';
}

/**
 * کلید الفبایی فارسی
 *
 * 🔴 چرا لازم است؟ مرتب‌سازی معمولی رشته‌ها بر پایهٔ کد یونیکد است و
 * در آن «پ»(067E) بعد از «ی»(06CC) نمی‌آید ولی «گ»(06AF) و «ک»(06A9)
 * جای غلط می‌نشینند و ترتیب الفبای فارسی به‌هم می‌ریزد.
 * اینجا هر حرف به شمارهٔ واقعی‌اش در الفبای فارسی تبدیل می‌شود.
 */
function pz_hr_car_fa_key( $s ) {

	$s = pz_hr_car_norm( $s );           /* یکدست‌سازی ی/ک/آ و ارقام */

	$alpha = [
		'ا','ب','پ','ت','ث','ج','چ','ح','خ','د','ذ','ر','ز','ژ','س','ش',
		'ص','ض','ط','ظ','ع','غ','ف','ق','ک','گ','ل','م','ن','و','ه','ی',
	];

	$order = [];
	foreach ( $alpha as $i => $ch ) {
		$order[ $ch ] = sprintf( '%02d', $i + 10 );   /* از ۱۰ شروع، جا برای فاصله */
	}
	$order[' '] = '05';                               /* فاصله همیشه جلوتر */

	$out = '';
	$len = mb_strlen( $s, 'UTF-8' );

	for ( $i = 0; $i < $len; $i++ ) {
		$ch = mb_substr( $s, $i, 1, 'UTF-8' );
		if ( isset( $order[ $ch ] ) ) {
			$out .= $order[ $ch ];
		} elseif ( preg_match( '/[0-9]/', $ch ) ) {
			$out .= '0' . $ch;                        /* ارقام قبل از حروف */
		} else {
			$out .= '99';                             /* هر چیز دیگر، آخر */
		}
	}

	return $out;
}

/**
 * مقدار قابل مقایسهٔ یک ردیف برای یک ستون
 *
 * @return array [ خالی؟ , مقدار ]
 */
function pz_hr_car_sort_value( $r, $key ) {

	switch ( $key ) {

		case 'name':
			$v = trim( (string) $r->first_name . ' ' . (string) $r->last_name );
			return [ $v === '', pz_hr_car_fa_key( $v ) ];

		case 'lname':
			$v = trim( (string) $r->last_name . ' ' . (string) $r->first_name );
			return [ trim( (string) $r->last_name ) === '', pz_hr_car_fa_key( $v ) ];

		case 'unit':
			$v = trim( (string) $r->unit );
			return [ $v === '', pz_hr_car_fa_key( $v ) ];

		case 'car':
			$v = trim( (string) $r->car_model );
			return [ $v === '', pz_hr_car_fa_key( $v ) ];

		case 'nid':
			$v = pz_hr_car_norm( $r->nid );
			return [ $v === '', $v ];

		case 'mobile':
			$v = pz_hr_car_norm( $r->mobile );
			return [ $v === '', $v ];

		case 'docs':
			return [ false, sprintf( '%03d', (int) ( $r->_docs ?? 0 ) ) ];

		case 'percent':
			return [ false, sprintf( '%03d', (int) ( $r->_percent ?? 0 ) ) ];

		case 'state':
			$map = [ 'none' => '1', 'draft' => '2', 'done' => '3' ];
			return [ false, $map[ $r->_state ?? 'none' ] ?? '1' ];

		case 'date':
			/* تاریخ ثبت نهایی، وگرنه آخرین تغییر، وگرنه شروع پرونده */
			$v = '';
			foreach ( [ 'submitted_at', 'updated_at', 'created_at' ] as $f ) {
				if ( ! empty( $r->$f ) ) { $v = (string) $r->$f; break; }
			}
			return [ $v === '', $v ];
	}

	return [ false, '' ];
}

/**
 * مرتب‌سازی ردیف‌ها
 *
 * ⚠️ دو قاعدهٔ مهم:
 *   ۱ ردیف‌های «خالی» (مثلاً کسی که هنوز خودرو انتخاب نکرده یا
 *     تاریخی ندارد) همیشه **آخر** می‌مانند، در هر دو جهت — وگرنه
 *     در حالت صعودی صفحهٔ اول پر می‌شد از خط تیره.
 *   ۲ مرتب‌سازی **پایدار** است: اگر دو نفر مقدار یکسان داشتند،
 *     ترتیب اصلی فهرست بین آن‌ها حفظ می‌شود.
 */
function pz_hr_car_sort_rows( $rows, $key, $dir ) {

	if ( $key === 'row' && $dir === 'asc' ) return $rows;

	$idx  = 0;
	$pack = [];

	foreach ( $rows as $r ) {
		$sv     = pz_hr_car_sort_value( $r, $key );
		$pack[] = [ 'i' => $idx++, 'empty' => (bool) $sv[0], 'v' => (string) $sv[1], 'r' => $r ];
	}

	$desc = ( $dir === 'desc' );

	usort( $pack, function ( $a, $b ) use ( $desc, $key ) {

		/* خالی‌ها همیشه ته صف */
		if ( $a['empty'] !== $b['empty'] ) return $a['empty'] ? 1 : -1;

		if ( $key === 'row' ) {
			$c = $a['i'] <=> $b['i'];
		} else {
			$c = strcmp( $a['v'], $b['v'] );
		}

		if ( $c === 0 ) return $a['i'] <=> $b['i'];   /* پایداری */

		return $desc ? -$c : $c;
	} );

	$out = [];
	foreach ( $pack as $p ) $out[] = $p['r'];

	return $out;
}

/**
 * نشانی سرستون‌های قابل کلیک
 *
 * اگر همان ستون دوباره کلیک شود، جهت برعکس می‌شود.
 */
function pz_hr_car_sort_url( $base, $key, $cur_key, $cur_dir ) {

	$f   = pz_hr_car_sort_fields();
	$def = $f[ $key ][1] ?? 'asc';

	$dir = ( $key === $cur_key )
		? ( $cur_dir === 'asc' ? 'desc' : 'asc' )
		: $def;

	return add_query_arg( [ 'sort' => $key, 'dir' => $dir ], remove_query_arg( 'pg', $base ) );
}

/**
 * چاپ یک سرستون قابل کلیک
 */
function pz_hr_car_th( $label, $key, $base, $cur_key, $cur_dir ) {

	$on  = ( $key === $cur_key );
	$ar  = $on ? ( $cur_dir === 'asc' ? ' ▲' : ' ▼' ) : '';
	$cls = 'pzh-th-sort' . ( $on ? ' on' : '' );

	printf(
		'<th class="%s"><a href="%s" title="%s">%s%s</a></th>',
		esc_attr( $cls ),
		esc_url( pz_hr_car_sort_url( $base, $key, $cur_key, $cur_dir ) ),
		esc_attr( 'مرتب‌سازی بر اساس ' . $label ),
		esc_html( $label ),
		esc_html( $ar )
	);
}


function pz_hr_car_url_hidden( $url ) {

	$out   = '';
	$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
	if ( $query === '' ) return $out;

	$args = [];
	wp_parse_str( $query, $args );

	foreach ( $args as $k => $v ) {
		/* ۳.۷۰.۰ — sort و dir هم فیلد واقعی فرم‌اند، نه مخفی
		   ۳.۷۲.۰ — car (فیلتر خودرو) هم همین‌طور */
		if ( in_array( $k, [ 'view', 'st', 'q', 'per', 'pg', 'sort', 'dir', 'car' ], true ) ) continue;
		$out .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="'
		     . esc_attr( is_scalar( $v ) ? $v : '' ) . '">';
	}

	return $out;
}


/* ═══════════════════════════════════════════════════
 *  ۳) نمای فهرست ثبت‌نام‌ها
 * ═══════════════════════════════════════════════════ */

function pz_hr_view_car() {

	/* 📎 نسخه ۳.۳۶.۰ — نمای مدارک یک نفر، داخل خودِ سایت */
	$docs_id = isset( $_GET['docs'] ) ? absint( $_GET['docs'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $docs_id ) {
		pz_hr_view_car_docs( $docs_id );
		return;
	}

	/* ♻️ نسخه ۳.۹۶.۰ — سطل بازیافت ثبت‌نام‌های حذف‌شده */
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( ! empty( $_GET['trash'] ) && function_exists( 'pz_hr_view_car_trash' ) ) {
		pz_hr_view_car_trash();
		return;
	}

	/* 📜 نسخه ۳.۹۷.۰ — گزارش فعالیت خودرو (با دکمهٔ برگرداندن کنار هر حذف) */
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( ! empty( $_GET['log'] ) && function_exists( 'pz_hr_view_car_log' ) ) {
		pz_hr_view_car_log();
		return;
	}

	/* 🆚 نسخه ۳.۶۳.۰ — مقایسه اطلاعات سایت با فایل */
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( ! empty( $_GET['cmp'] ) || ! empty( $_POST['pz_hr_cmp'] ) ) {
		pz_hr_view_compare();
		return;
	}

	/* ✏️ نسخه ۳.۵۹.۰ — ویرایش کامل پرونده داخل کارتابل
	   خواستهٔ کارفرما: «بتونم این صفحه رو ویرایش کنم … همه‌چی رو تغییر بدم» */
	$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $edit_id || ! empty( $_POST['pz_car_edit_save'] ) ) {
		/* 👁 ۳.۶۴.۰ — نگهبان سمت سرور، نه فقط پنهان کردن دکمه */
		if ( function_exists( 'pz_hr_car_can' ) && ! pz_hr_car_can( 'edit' ) ) {
			echo '<div class="pz-hr-card reveal"><h2>اجازهٔ ویرایش ندارید</h2>'
				. '<p class="pz-hr-sub">دسترسی شما «فقط مشاهده» است.</p></div>';
			return;
		}
		pz_hr_view_car_edit( $edit_id );
		return;
	}


	/* 🔒 نسخه ۳.۲۰.۱ — دسترسی جداگانه برای سامانهٔ خودرو.
	   فقط «مدیر بودن» کافی نیست؛ تنظیم car_see_* هم باید
	   روشن باشد. پس اگر کسی نشانی را حدس بزند هم رد می‌شود. */
	if ( ! function_exists( 'pz_hr_can_see_car' ) || ! pz_hr_can_see_car() ) {
		?>
		<div class="pz-hr-card reveal">
			<div class="pz-hr-icon"><?php echo pz_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<h2>دسترسی ندارید</h2>
			<p class="pz-hr-sub">سامانهٔ خرید خودرو در دسترس شما نیست.</p>
			<?php echo pz_back_link( pz_hr_page_url(), 'بازگشت به کارتابل' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<?php
		return;
	}

	?>
	<?php /* 🔙 ۵.۹.۰ — این کارت حالا داخل «سامانه خدمات کارکنان» است،
	        پس دکمهٔ بالا هم به همان‌جا برمی‌گردد (نه کارتابل). */ ?>
	<?php echo function_exists( 'pz_hr_svc_back_link' )
		? pz_hr_svc_back_link()
		: pz_back_link( pz_hr_page_url(), 'بازگشت به کارتابل' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php

	if ( ! pz_hr_car_ready() ) {
		?>
		<div class="pz-hr-card reveal">
			<div class="pz-hr-icon"><?php echo pz_icon( 'car' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<h2>سامانهٔ خودرو هنوز آماده نیست</h2>
			<p class="pz-hr-sub">جدول‌ها ساخته نشده‌اند. یک بار صفحهٔ
				<code>/panel</code> را باز کنید تا خودکار ساخته شوند.</p>
		</div>
		<?php
		return;
	}

	$msg    = $GLOBALS['pz_hr_car_msg'] ?? null;
	$status = isset( $_GET['st'] ) ? sanitize_key( wp_unslash( $_GET['st'] ) ) : 'all';
	if ( ! in_array( $status, [ 'all', 'done', 'draft', 'none' ], true ) ) {
		$status = 'all';
	}

	/* 🔴 نسخه ۳.۳۷.۰ — منبع داده عوض شد
	 *
	 * قبلاً فقط جدول ثبت‌نام خوانده می‌شد، پس کسانی که هنوز
	 * وارد سامانه نشده بودند اصلاً دیده نمی‌شدند. مدیر فکر
	 * می‌کرد ۳۲۹ نفری که وارد کرده «گم شده‌اند».
	 *
	 * حالا همهٔ افراد مجاز نمایش داده می‌شوند و جلوی هرکدام
	 * نوشته می‌شود کجای کار است و چه چیزی مانده. */
	$rows = pz_car_people_rows( $status );
	$cnt  = pz_car_people_counts();

	/* 🔍 نسخه ۳.۵۱.۰ — جستجو
	 *
	 * فیلتر روی همان فهرستِ آماده انجام می‌شود (نه کوئری تازه)،
	 * پس هیچ بار اضافه‌ای به دیتابیس نمی‌خورد و منطق وضعیت‌ها
	 * دقیقاً همان است. کلیدها را با array_values بازنویسی می‌کنیم
	 * تا شمارهٔ ردیف در نتیجهٔ جستجو از ۱ شروع شود. */
	$q         = pz_hr_car_search_q();
	$found_all = count( $rows );

	if ( $q !== '' ) {
		$rows = array_values( pz_hr_car_filter_rows( $rows, $q ) );
	}

	/* 🚗 نسخه ۳.۷۲.۰ — فهرست خودروها از همین داده ساخته می‌شود
	   (قبل از فیلتر، تا همهٔ گزینه‌ها همیشه در کشویی بمانند) */
	$car_models = pz_hr_car_model_list( $rows );
	$car_pick   = pz_hr_car_model_filter();

	if ( $car_pick !== '' ) {
		$rows = array_values( pz_hr_car_filter_model( $rows, $car_pick ) );
	}

	$c_all   = (int) $cnt['all'];
	$c_done  = (int) $cnt['done'];
	$c_draft = (int) $cnt['draft'];
	$c_none  = (int) $cnt['none'];

	$base = add_query_arg( 'view', 'car', pz_hr_page_url() );

	/* نشانی پایه‌ای که جستجو و تعداد در صفحه را حفظ می‌کند —
	   زبانه‌ها و صفحه‌بندی همه از همین می‌سازند (۳.۵۱.۰) */
	$keep = [];
	if ( $q !== '' )            $keep['q']   = $q;
	if ( isset( $_GET['per'] ) ) $keep['per'] = pz_hr_car_per_page(); // phpcs:ignore WordPress.Security.NonceVerification

	/* 🚗 ۳.۷۲.۰ — فیلتر خودرو هم مثل جستجو در نشانی می‌ماند */
	if ( $car_pick !== '' ) $keep['car'] = $car_pick;

	/* ↕ نسخه ۳.۷۰.۰ — مرتب‌سازی هم مثل جستجو در نشانی می‌ماند،
	   پس با عوض کردن زبانه یا صفحه از بین نمی‌رود. */
	$sort_k = pz_hr_car_sort_key();
	$sort_d = pz_hr_car_sort_dir( $sort_k );

	if ( $sort_k !== 'row' || isset( $_GET['dir'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$keep['sort'] = $sort_k;
		$keep['dir']  = $sort_d;
	}

	$rows = pz_hr_car_sort_rows( $rows, $sort_k, $sort_d );

	$base_k = $keep ? add_query_arg( $keep, $base ) : $base;

	/* نشانی پایه برای سرستون‌ها — زبانهٔ فعلی هم باید حفظ شود */
	$base_s = ( $status === 'all' ) ? $base_k : add_query_arg( 'st', $status, $base_k );

	/* 📄 صفحه‌بندی — نسخه ۳.۴۲.۰
	 *
	 * خواستهٔ کارفرما: «این بخش رو میتونی صفحه بندی کنی مثلا
	 * هر صفحه ۵۰ نفر باشن بعد بره صفحه بعدی».
	 *
	 * چرا در PHP بریده می‌شود و نه در SQL؟ چون pz_car_people_rows()
	 * فهرست مجاز و ثبت‌نام‌ها را با هم می‌آمیزد و وضعیت هرکس را
	 * همان‌جا حساب می‌کند؛ شمارش و فیلتر باید روی کل انجام شود.
	 * برای ۳۲۹ (و حتی چند هزار) ردیف این کار سبک است و یک
	 * پرس‌وجوی اضافه هم به دیتابیس نمی‌زند.
	 *
	 * ⚠️ کلیدها نگه داشته می‌شوند (array_slice با true) تا شمارهٔ
	 * ردیف در صفحهٔ دوم از ۵۱ ادامه پیدا کند، نه اینکه دوباره
	 * از ۱ شروع شود.
	 */
	/* ۳.۵۱.۰ — تعداد در صفحه حالا در خودِ کارتابل قابل تغییر است
	   (۲۵ · ۵۰ · ۱۰۰ · ۲۰۰ · ۵۰۰) با سقف ۵۰۰ */
	$per   = pz_hr_car_per_page();
	$total = count( $rows );
	$pages = max( 1, (int) ceil( $total / $per ) );

	$pg = isset( $_GET['pg'] ) ? absint( $_GET['pg'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $pg < 1 )      $pg = 1;
	if ( $pg > $pages ) $pg = $pages;

	$offset    = ( $pg - 1 ) * $per;
	$page_rows = array_slice( $rows, $offset, $per, true );
	$from      = $total ? $offset + 1 : 0;
	$to        = $offset + count( $page_rows );
	?>

	<?php if ( $msg ) : ?>
		<div class="pz-hr-flash <?php echo esc_attr( $msg[0] ); ?>">
			<?php echo esc_html( $msg[1] ); ?>
		</div>
	<?php endif; ?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'car', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> ثبت‌نام‌های خرید خودرو</h2>

		<?php /* ───── سه کارت آمار ───── */ ?>
		<div class="pzh-car-cards">
			<div class="pzh-car-card">
				<b><?php echo esc_html( pz_sv_fa_num( $c_all ) ); ?></b>
				<span>کل افراد مجاز</span>
			</div>
			<div class="pzh-car-card ok">
				<b><?php echo esc_html( pz_sv_fa_num( $c_done ) ); ?></b>
				<span>ثبت نهایی</span>
			</div>
			<div class="pzh-car-card wait">
				<b><?php echo esc_html( pz_sv_fa_num( $c_draft ) ); ?></b>
				<span>در حال تکمیل</span>
			</div>
			<div class="pzh-car-card none">
				<b><?php echo esc_html( pz_sv_fa_num( $c_none ) ); ?></b>
				<span>هنوز شروع نکرده</span>
			</div>
		</div>

		<?php /* نوار پیشرفت کلی — یک نگاه کافی است */ ?>
		<?php $pc = $c_all ? round( $c_done / $c_all * 100 ) : 0; ?>
		<div class="pzh-car-progress">
			<div class="pzh-car-bar"><i style="width:<?php echo (int) $pc; ?>%"></i></div>
			<span><?php echo esc_html( pz_sv_fa_num( $pc ) ); ?>٪ از افراد ثبت نهایی کرده‌اند</span>
		</div>

		<?php /* ───── فیلتر ───── */ ?>
		<div class="pzh-car-tabs">
			<?php
			$tabs = [
				'all'   => [ 'همه',            $c_all   ],
				'done'  => [ 'ثبت نهایی',      $c_done  ],
				'draft' => [ 'در حال تکمیل',   $c_draft ],
				'none'  => [ 'هنوز شروع نکرده', $c_none  ],
			];
			foreach ( $tabs as $k => $t ) :
				/* ۳.۵۱.۰ — جستجو و تعداد در صفحه با تغییر زبانه از بین نمی‌روند */
				$u = ( $k === 'all' ) ? $base_k : add_query_arg( 'st', $k, $base_k );
				?>
				<a class="pzh-car-tab<?php echo $status === $k ? ' on' : ''; ?>"
				   href="<?php echo esc_url( $u ); ?>">
					<?php echo esc_html( $t[0] ); ?>
					<span>(<?php echo esc_html( pz_sv_fa_num( $t[1] ) ); ?>)</span>
				</a>
			<?php endforeach; ?>
		</div>

		<?php /* ───── 🔍 جستجو و تعداد در صفحه — نسخه ۳.۵۱.۰ ─────
		        خواستهٔ کارفرما: «قابلیت جستجو هم بزار که بتونه سرچ کنه»
		        و «بتونه تعداد در صفحه رو افزایش بده … حداکثر ۵۰۰». */ ?>
		<form class="pzh-sv-sort pzh-car-find" method="get"
		      action="<?php echo esc_url( pz_hr_page_url() ); ?>">

			<?php echo pz_hr_car_url_hidden( pz_hr_page_url() ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<input type="hidden" name="view" value="car">
			<?php if ( $status !== 'all' ) : ?>
				<input type="hidden" name="st" value="<?php echo esc_attr( $status ); ?>">
			<?php endif; ?>

			<label class="pzh-sv-search">جستجو
				<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>"
				       placeholder="نام · کد ملی · موبایل · محل خدمت · خودرو"
				       autocomplete="off">
			</label>

			<label>تعداد در صفحه
				<select name="per" onchange="this.form.submit()">
					<?php foreach ( pz_hr_car_per_choices() as $opt ) : ?>
						<option value="<?php echo (int) $opt; ?>"
							<?php selected( $per, $opt ); ?>><?php
							echo esc_html( pz_sv_fa_num( $opt ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<?php /* ───── ↕ مرتب‌سازی — نسخه ۳.۷۰.۰ ─────
			        خواستهٔ کارفرما: «ترتیب و انتخاب هم داشته باشه … تاریخ ثبت
			        یا نوع خودرو یا درصد تکمیل … جدید و قدیم هم داشته باشه».
			        سرستون‌های جدول هم قابل کلیک‌اند. */ ?>
			<label>مرتب‌سازی بر اساس
				<select name="sort" onchange="this.form.submit()">
					<?php foreach ( pz_hr_car_sort_fields() as $sk => $sf ) : ?>
						<option value="<?php echo esc_attr( $sk ); ?>"
							<?php selected( $sort_k, $sk ); ?>><?php
							echo esc_html( $sf[0] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<?php /* ۳.۷۲.۰ — برچسب‌ها با ستون عوض می‌شوند:
			        تاریخ → «جدید → قدیم» · نام → «الف → ی» · عدد → «کم → زیاد» */ ?>
			<?php $dir_lbl = pz_hr_car_dir_labels( $sort_k ); ?>
			<label>ترتیب
				<select name="dir" onchange="this.form.submit()">
					<option value="asc"  <?php selected( $sort_d, 'asc' ); ?>><?php
						echo esc_html( $dir_lbl['asc'] ); ?></option>
					<option value="desc" <?php selected( $sort_d, 'desc' ); ?>><?php
						echo esc_html( $dir_lbl['desc'] ); ?></option>
				</select>
			</label>

			<?php /* 🚗 ۳.۷۲.۰ — فیلتر نوع خودرو
			        خواستهٔ کارفرما: «انتخاب انواع خودرو تو لیست رو نشون بده،
			        مثلاً فقط خودروهای دنا یا رانا».
			        ⚠️ عمداً همیشه دیده می‌شود (نه فقط وقتی مرتب‌سازی روی خودرو
			        است) تا هیچ‌وقت فیلترِ روشنِ نامرئی نداشته باشیم. */ ?>
			<label>فقط این خودرو
				<select name="car" onchange="this.form.submit()">
					<option value="">همهٔ خودروها</option>
					<?php foreach ( $car_models as $m => $n ) :
						$is_none = ( $m === '__none' );
						$txt     = $is_none ? 'بدون خودرو' : $m;
						?>
						<option value="<?php echo esc_attr( $m ); ?>"
							<?php selected( $car_pick, $m ); ?>><?php
							echo esc_html( $txt . ' (' . pz_sv_fa_num( $n ) . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<button type="submit" class="pz-hr-minibtn"><?php
				echo pz_icon( 'search', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
			?> جستجو</button>

			<?php if ( $q !== '' ) : ?>
				<a class="pz-hr-minibtn" href="<?php echo esc_url(
					$status === 'all' ? $base : add_query_arg( 'st', $status, $base )
				); ?>">پاک کردن جستجو</a>
			<?php endif; ?>
		</form>

		<?php if ( $q !== '' ) : ?>
			<p class="pzh-car-findmsg">نتیجهٔ جستجوی
				«<b><?php echo esc_html( $q ); ?></b>»:
				<b><?php echo esc_html( pz_sv_fa_num( count( $rows ) ) ); ?></b> نفر
				از <?php echo esc_html( pz_sv_fa_num( $found_all ) ); ?> نفرِ این دسته.</p>
		<?php endif; ?>

		<?php /* 🚗 ۳.۷۲.۰ — وقتی فیلتر خودرو روشن است، حتماً دیده شود
		        (هیچ فیلتر پنهانی نباید وجود داشته باشد) */ ?>
		<?php if ( $car_pick !== '' ) : ?>
			<p class="pzh-car-findmsg pzh-car-carmsg">
				فیلتر خودرو:
				<b><?php echo esc_html( $car_pick === '__none' ? 'بدون خودرو' : $car_pick ); ?></b>
				— <b><?php echo esc_html( pz_sv_fa_num( count( $rows ) ) ); ?></b> نفر
				<a class="pz-hr-minibtn sm" href="<?php echo esc_url( remove_query_arg( 'car',
					$status === 'all' ? $base_k : add_query_arg( 'st', $status, $base_k ) ) ); ?>">نمایش همه</a>
			</p>
		<?php endif; ?>

		<?php /* ───── ابزارها — اکسل و زیپ همه ─────
		        این‌ها به admin-post.php می‌روند که همان مسیر
		        پیشخوان است. چون کاربر سایت لزوماً کاربر وردپرس
		        نیست، برایشان لینک فقط وقتی نشان داده می‌شود که
		        کاربر وردپرس هم وارد باشد. */ ?>
		<?php /* 🔒 نسخه ۳.۳۶.۰ — همه‌چیز داخل خودِ سایت
		        خواستهٔ کارفرما: «اصلاً نمیخوام بره تو وردپرس».
		        قبلاً این دکمه‌ها به wp-admin می‌رفتند و فقط برای
		        کسی کار می‌کردند که با حساب وردپرس هم وارد باشد.
		        حالا با همان نشست کد ملی کار می‌کنند. */ ?>
		<?php
		$zip_ok  = class_exists( 'ZipArchive' );
		$n_rows  = count( $rows );
		/* نسخه ۳.۴۲.۰ — دستهٔ زیپ دقیقاً هم‌اندازهٔ صفحه شد تا
		   دکمهٔ «۱–۵۰» همان کسانی باشند که در صفحهٔ ۱ می‌بینید. */
		/* ۳.۵۱.۰ — اگر مدیر «۵۰۰ در صفحه» را انتخاب کند، زیپِ ۵۰۰ نفر
		   روی هاست اشتراکی می‌برد/وقفه می‌دهد؛ پس دستهٔ زیپ سقف ۱۰۰ دارد. */
		$chunk   = max( 10, min( (int) $per, 100 ) );
		?>
		<div class="pzh-car-tools">
			<?php /* 🆚 ۳.۶۳.۰ — مقایسه با فایل */ ?>
			<a class="pz-hr-minibtn" href="<?php echo esc_url( add_query_arg(
				[ 'view' => 'car', 'cmp' => 1 ], pz_hr_page_url() ) ); ?>"><?php
				echo pz_icon( 'chart', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
			?> مقایسه اطلاعات</a>

			<?php /* ♻️ ۳.۹۶.۰ — دکمهٔ سطل بازیافت (فقط برای کسی که اجازهٔ حذف دارد) */ ?>
			<?php if ( function_exists( 'pz_hr_car_can_trash' ) && pz_hr_car_can_trash()
				&& function_exists( 'pz_car_trash_count' ) ) :
				$pz_tn = pz_car_trash_count(); ?>
				<a class="pz-hr-minibtn" href="<?php echo esc_url( add_query_arg(
					[ 'view' => 'car', 'trash' => '1' ], pz_hr_page_url() ) ); ?>"
				   title="پرونده‌های حذف‌شده — قابل برگرداندن تا <?php
					echo esc_attr( PZ_CAR_TRASH_DAYS ); ?> روز"><?php
					echo pz_icon( 'clock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
				?> سطل بازیافت<?php
					if ( $pz_tn ) echo ' (' . esc_html( pz_car_fa_num( $pz_tn ) ) . ')';
				?></a>
			<?php endif; ?>

			<?php /* 📜 ۳.۹۷.۰ — گزارش فعالیت (همان چیزی که تا امروز فقط در
			        phpMyAdmin دیده می‌شد) */ ?>
			<a class="pz-hr-minibtn" href="<?php echo esc_url( add_query_arg(
				[ 'view' => 'car', 'log' => '1' ], pz_hr_page_url() ) ); ?>"
			   title="چه کسی · چه کاری · چه زمانی — با دکمهٔ برگرداندن کنار هر حذف"><?php
				echo pz_icon( 'doc', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
			?> گزارش فعالیت</a>

			<?php /* 👁 ۳.۶۴.۰ — مشاهده‌گر خروجی اکسل ندارد */ ?>
			<?php if ( ! function_exists( 'pz_hr_car_can' ) || pz_hr_car_can( 'excel' ) ) : ?>
			<a class="pz-hr-minibtn" href="<?php echo esc_url(
				pz_hr_car_dl_url( 'xls', $q !== '' ? [ 'st' => $status, 'q' => $q ] : [ 'st' => $status ] ) ); ?>"><?php
				echo pz_icon( 'chart', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
			?> خروجی اکسل</a>
			<?php endif; ?>

			<?php /* 👁 مشاهده‌گر فایل فشرده هم ندارد */ ?>
			<?php if ( ( ! function_exists( 'pz_hr_car_can' ) || pz_hr_car_can( 'zip' ) )
				&& $zip_ok && $n_rows ) : ?>
				<?php if ( $n_rows <= $chunk ) : ?>
					<a class="pz-hr-minibtn" href="<?php echo esc_url(
						pz_hr_car_dl_url( 'zipall', $q !== '' ? [ 'st' => $status, 'q' => $q ] : [ 'st' => $status ] ) ); ?>"><?php
						echo pz_icon( 'archive', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
					?> فشردهٔ همه</a>
				<?php else : ?>
					<span class="pzh-zip-group">
						<?php echo pz_icon( 'archive', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<b>فشردهٔ دسته‌ای:</b>
						<?php for ( $zf = 1; $zf <= $n_rows; $zf += $chunk ) :
							$zt = min( $zf + $chunk - 1, $n_rows ); ?>
							<a class="pz-hr-minibtn sm" href="<?php echo esc_url(
								pz_hr_car_dl_url( 'zipall', $q !== ''
									? [ 'st' => $status, 'q' => $q, 'from' => $zf, 'to' => $zt ]
									: [ 'st' => $status, 'from' => $zf, 'to' => $zt ] ) ); ?>"><?php
								echo esc_html( pz_sv_fa_num( $zf ) . '–' . pz_sv_fa_num( $zt ) );
							?></a>
						<?php endfor; ?>
					</span>
				<?php endif; ?>
			<?php elseif ( ! $zip_ok && ( ! function_exists( 'pz_hr_car_can' ) || pz_hr_car_can( 'zip' ) ) ) : ?>
				<span class="pz-hr-dim"><?php echo pz_icon( 'warn', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					قابلیت فایل فشرده روی هاست فعال نیست</span>
			<?php endif; ?>
		</div>

		<?php /* ───── جدول ───── */ ?>
		<?php if ( ! $rows ) : ?>
			<div class="pz-hr-empty">
				<?php if ( $q !== '' ) : ?>
					<p>هیچ‌کس با جستجوی «<b><?php echo esc_html( $q ); ?></b>» پیدا نشد.</p>
					<p><a class="pz-hr-minibtn" href="<?php echo esc_url(
						$status === 'all' ? $base : add_query_arg( 'st', $status, $base )
					); ?>">نمایش همه</a></p>
				<?php else : ?>
					<p>در این دسته کسی نیست.</p>
				<?php endif; ?>
			</div>
		<?php else : ?>

			<?php pz_hr_car_pager( $base_k, $status, $pg, $pages, $total, $from, $to ); ?>

			<div class="pzh-car-wrap">
			<table class="pzh-car-table" data-rsz="car-list">
				<?php /* ↕ نسخه ۳.۷۰.۰ — هر سرستون یک بار کلیک = صعودی،
				        بار دوم = نزولی. ستون فعال با ▲/▼ مشخص است. */ ?>
				<thead><tr>
					<th>#</th>
					<?php pz_hr_car_th( 'نام و نام خانوادگی', 'name',    $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_car_th( 'کد ملی',            'nid',     $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_car_th( 'موبایل',            'mobile',  $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_car_th( 'محل خدمت',          'unit',    $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_car_th( 'خودرو',             'car',     $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_car_th( 'مدارک',             'docs',    $base_s, $sort_k, $sort_d ); ?>
					<?php pz_hr_car_th( 'وضعیت',             'state',   $base_s, $sort_k, $sort_d ); ?>
					<th>چه مانده؟</th>
					<th>کارها</th>
				</tr></thead>
				<tbody>
				<?php
				$slots = pz_car_slots();
				/* نسخه ۳.۴۲.۰ — فقط ردیف‌های همین صفحه؛ $i کلید
				   اصلی است پس شماره‌ها پشت سر هم می‌مانند. */
				foreach ( $page_rows as $i => $r ) :
					/* 🔴 نسخه ۳.۳۷.۰ — کسانی که هنوز وارد نشده‌اند
					   id = 0 دارند و ردیف ثبت‌نام ندارند. */
					$fresh = ( (int) $r->id === 0 );
					$d     = $fresh ? [] : pz_car_row_data( $r, $i + 1 );
					$files = $fresh ? [] : pz_car_files( $r->id );
					$n_ok  = 0;
					foreach ( array_keys( $slots ) as $s ) {
						if ( ! empty( $files[ $s ] ) ) $n_ok++;
					}
					$n_all = count( $slots );
					$full  = ( $n_ok === $n_all );
					?>
					<tr>
						<td><?php echo esc_html( (string) ( $i + 1 ) ); ?></td>

						<td><b><?php echo esc_html( trim(
							$r->first_name . ' ' . $r->last_name ) ?: '—' ); ?></b></td>

						<td dir="ltr"><?php echo esc_html( $r->nid ); ?></td>
						<td dir="ltr"><?php echo esc_html( $r->mobile ); ?></td>
						<td><?php echo esc_html( $r->unit ?: '—' ); ?></td>
						<td><?php echo esc_html( $r->car_model ?: '—' ); ?></td>

						<?php /* شمارش مدارک — خواستهٔ کارفرما:
						        «اگر عکس هارو وارد کرده تیک سبز بخوره
						         اگر … وارد نکرده ضربدر بخوره» */ ?>
						<td class="pzh-docs <?php echo $full ? 'ok' : 'no'; ?>">
							<?php echo esc_html( $n_ok . ' / ' . $n_all ); ?>
							<?php echo $full ? '✔' : '✘'; ?>
						</td>

						<?php /* وضعیت سه‌حالته — نسخه ۳.۳۷.۰ · کلاس در ۳.۷۴.۰ اضافه شد
						        تا ستون تنگ نشود و درصد با «…» بریده نشود */ ?>
						<td class="pzh-st">
							<?php
							$st_map = [
								'done'  => [ 'open',   'ثبت نهایی' ],
								'draft' => [ 'closed', 'در حال تکمیل' ],
								'none'  => [ 'none',   'شروع نکرده' ],
							];
							list( $st_cls, $st_txt ) = $st_map[ $r->_state ] ?? [ 'closed', '—' ];
							?>
							<span class="pz-hr-pill <?php echo esc_attr( $st_cls ); ?>">
								<?php echo esc_html( $st_txt ); ?>
							</span>
							<?php if ( $r->_state === 'draft' ) : ?>
								<span class="pzh-pct"><?php
									echo esc_html( pz_sv_fa_num( (int) $r->_percent ) ); ?>٪</span>
							<?php endif; ?>
						</td>

						<?php /* 🔴 «چه مانده؟» — خواستهٔ کارفرما:
						        «نمایش بده کی تکمیل شده، کی تکمیل نشده، چی مونده» */ ?>
						<td class="pzh-miss">
							<?php if ( $r->_state === 'done' ) : ?>
								<span class="pzh-miss-ok"><?php
									echo pz_icon( 'check', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput
								?> چیزی نمانده</span>
							<?php elseif ( $r->_state === 'none' ) : ?>
								<span class="pzh-miss-none">هنوز وارد سامانه نشده</span>
							<?php else :
								$ms = (array) $r->_missing;
								$sh = array_slice( $ms, 0, 3 );
								?>
								<span class="pzh-miss-list" title="<?php
									echo esc_attr( implode( ' · ', $ms ) ); ?>">
									<?php echo esc_html( implode( ' · ', $sh ) ); ?>
									<?php if ( count( $ms ) > 3 ) : ?>
										<b>+<?php echo esc_html( pz_sv_fa_num( count( $ms ) - 3 ) ); ?></b>
									<?php endif; ?>
								</span>
							<?php endif; ?>
						</td>

						<td class="pzh-car-acts">
							<?php /* 🔒 نسخه ۳.۳۶.۰ — داخل سایت، نه وردپرس
							        نسخه ۳.۳۷.۰ — برای کسی که هنوز نیامده،
							        دکمهٔ مدارک و زیپ و حذف معنی ندارد. */ ?>
							<?php if ( $fresh ) : ?>
								<span class="pz-hr-dim">—</span>
							<?php else : ?>
							<a class="pz-hr-minibtn" href="<?php echo esc_url( add_query_arg(
								[ 'view' => 'car', 'docs' => (int) $r->id ],
								pz_hr_page_url() ) ); ?>">مدارک</a>

							<?php /* ✏️ ۳.۵۹.۰ — ویرایش · ۳.۶۴.۰ برای مشاهده‌گر پنهان است */ ?>
							<?php if ( ! function_exists( 'pz_hr_car_can' ) || pz_hr_car_can( 'edit' ) ) : ?>
								<a class="pz-hr-minibtn" href="<?php echo esc_url( add_query_arg(
									[ 'view' => 'car', 'edit' => (int) $r->id ],
									pz_hr_page_url() ) ); ?>">ویرایش</a>
							<?php endif; ?>

							<?php if ( $files && class_exists( 'ZipArchive' )
								&& ( ! function_exists( 'pz_hr_car_can' ) || pz_hr_car_can( 'zip' ) ) ) : ?>
								<a class="pz-hr-minibtn" href="<?php echo esc_url(
									pz_hr_car_dl_url( 'zipone', [ 'id' => (int) $r->id ] ) ); ?>">فشرده</a>
							<?php endif; ?>

							<?php /* 👁 ۳.۶۴.۰ — حذف برای مشاهده‌گر بسته است */ ?>
							<?php if ( ! function_exists( 'pz_hr_car_can' ) || pz_hr_car_can( 'delete' ) ) : ?>
							<?php /* 🛟 ۳.۹۷.۰ — متن هشدار راست شد: از ۳.۹۶ به بعد
							        حذف «برگشت‌ناپذیر» نیست؛ پرونده به سطل می‌رود. */ ?>
							<form method="post" class="pz-hr-inline"
							      onsubmit="return confirm('ثبت‌نام «<?php
							      	echo esc_js( trim( $r->first_name . ' ' . $r->last_name ) ?: $r->nid );
							      ?>» حذف شود؟<?php
							      	echo $n_ok ? '\n' . (int) $n_ok . ' مدرک هم همراهش به سطل می‌رود.' : '';
							      ?>\n\n♻️ تا <?php echo (int) PZ_CAR_TRASH_DAYS; ?> روز از «گزارش فعالیت» قابل برگرداندن است.');">
								<?php pz_nonce_field( 'pz_hr_car_del_' . $r->id, 'pz_hr_car_nonce' ); // 🆔 ۶.۵.۰ بدون id تکراری ?>
								<button type="submit" name="pz_hr_car_del"
								        value="<?php echo (int) $r->id; ?>"
								        class="pz-hr-minibtn danger">حذف</button>
							</form>
							<?php endif; /* اجازهٔ حذف */ ?>
							<?php endif; /* fresh */ ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>

			<?php pz_hr_car_pager( $base_k, $status, $pg, $pages, $total, $from, $to ); ?>

			<p class="pz-hr-dim">برای دیدن همهٔ ستون‌ها (آدرس · شبا · مبلغ · رسید)
				از خروجی اکسل استفاده کنید.</p>

		<?php endif; ?>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  📄 نوار صفحه‌بندی — نسخه ۳.۴۲.۰
 *
 *  خواستهٔ کارفرما: «هر صفحه ۵۰ نفر باشن بعد بره صفحه بعدی».
 *
 *  دو بار چاپ می‌شود (بالا و پایین جدول) تا مدیر بعد از
 *  دیدن ۵۰ ردیف مجبور نباشد تا بالا اسکرول کند.
 *
 *  · وضعیت فیلتر (st) همیشه حفظ می‌شود.
 *  · اگر صفحه‌ها زیاد شد، شماره‌های دور با «…» جمع می‌شوند
 *    تا نوار بلند و به‌هم‌ریخته نشود (مهم برای گوشی).
 *  · اگر فقط یک صفحه باشد، هیچ چیزی چاپ نمی‌شود.
 * ═══════════════════════════════════════════════════ */

function pz_hr_car_pager( $base, $status, $pg, $pages, $total, $from, $to ) {

	if ( $pages < 2 ) return;

	/* نشانی هر صفحه — فیلتر دست‌نخورده می‌ماند */
	$url = function ( $n ) use ( $base, $status ) {
		$a = [];
		if ( $status !== 'all' ) $a['st'] = $status;
		if ( $n > 1 )            $a['pg'] = $n;
		return $a ? add_query_arg( $a, $base ) : $base;
	};

	/* کدام شماره‌ها نشان داده شوند: ۱ · آخر · دو تا دور خودش */
	$show = [ 1, $pages, $pg, $pg - 1, $pg + 1, $pg - 2, $pg + 2 ];
	$show = array_filter( array_unique( $show ), function ( $n ) use ( $pages ) {
		return $n >= 1 && $n <= $pages;
	} );
	sort( $show );
	?>
	<div class="pzh-pager">

		<span class="pzh-pager-info">نمایش
			<b><?php echo esc_html( pz_sv_fa_num( $from ) ); ?></b> تا
			<b><?php echo esc_html( pz_sv_fa_num( $to ) ); ?></b> از
			<b><?php echo esc_html( pz_sv_fa_num( $total ) ); ?></b> نفر
			<i>(صفحهٔ <?php echo esc_html( pz_sv_fa_num( $pg ) ); ?> از
			<?php echo esc_html( pz_sv_fa_num( $pages ) ); ?>)</i>
		</span>

		<span class="pzh-pager-btns">

			<?php if ( $pg > 1 ) : ?>
				<a class="pzh-pg nav" href="<?php echo esc_url( $url( $pg - 1 ) ); ?>"
				   rel="prev">‹ قبلی</a>
			<?php else : ?>
				<span class="pzh-pg nav off">‹ قبلی</span>
			<?php endif; ?>

			<?php
			$last = 0;
			foreach ( $show as $n ) :
				if ( $last && $n > $last + 1 ) : ?>
					<span class="pzh-pg gap">…</span>
				<?php endif;
				$last = $n;
				if ( $n === $pg ) : ?>
					<span class="pzh-pg on" aria-current="page"><?php
						echo esc_html( pz_sv_fa_num( $n ) ); ?></span>
				<?php else : ?>
					<a class="pzh-pg" href="<?php echo esc_url( $url( $n ) ); ?>"><?php
						echo esc_html( pz_sv_fa_num( $n ) ); ?></a>
				<?php endif;
			endforeach;
			?>

			<?php if ( $pg < $pages ) : ?>
				<a class="pzh-pg nav" href="<?php echo esc_url( $url( $pg + 1 ) ); ?>"
				   rel="next">بعدی ›</a>
			<?php else : ?>
				<span class="pzh-pg nav off">بعدی ›</span>
			<?php endif; ?>

		</span>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  🆚 مقایسه اطلاعات سایت با فایل — نسخه ۳.۶۳.۰
 *
 *  خواستهٔ کارفرما: «تو سایت اینو هم برای مدیر اضافه کن که فایلو
 *  وارد کنه و سایت با فایل مقایسه بشه خودش ببینه — بنویس مقایسه اطلاعات»
 *
 *  همان موتور پیشخوان (inc/car/car-audit.php) اینجا هم استفاده می‌شود؛
 *  فقط نمایشش با ظاهر کارتابل است.
 *
 *  🔒 اینجا فقط **دیدن** است. اصلاح گروهی (تیک‌زدن) عمداً نیامده تا
 *     اشتباهی چیزی عوض نشود؛ برای هر نفر دکمهٔ «ویرایش» هست.
 * ═══════════════════════════════════════════════════ */

function pz_hr_view_compare() {

	$base = add_query_arg( 'view', 'car', pz_hr_page_url() );

	echo pz_back_link( $base, 'بازگشت به فهرست خرید خودرو' ); // phpcs:ignore WordPress.Security.EscapeOutput

	if ( ! function_exists( 'pz_car_audit_rows' ) ) {
		echo '<div class="pz-hr-card reveal"><p>ابزار مقایسه در دسترس نیست.</p></div>';
		return;
	}

	$file = [ 'map' => [], 'cols' => [], 'has_car' => false, 'error' => '', 'rows' => 0 ];
	$msg  = '';

	if ( ! empty( $_POST['pz_hr_cmp'] ) ) {
		if ( ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'pz_hr_cmp' ) ) {
			$msg = 'نشست شما منقضی شده. صفحه را تازه کنید.';
		} else {
			$file = pz_car_audit_read_file( 'pz_hr_cmp_file' );
			$msg  = $file['error'] !== ''
				? '⚠️ ' . $file['error']
				: sprintf( 'فایل خوانده شد: %s ردیف.', pz_sv_fa_num( $file['rows'] ) );
		}
	}

	$list = function_exists( 'pz_car_models' ) ? pz_car_models() : [];
	$rows = pz_car_audit_rows();

	$n_car = $n_fld = 0;
	$items = [];

	foreach ( $rows as $r ) {

		$frow    = $file['map'][ $r->nid ] ?? null;
		$fileval = is_array( $frow ) ? ( $frow['car_model'] ?? null ) : null;

		$mism = ( $fileval !== null && $fileval !== ''
			&& pz_car_audit_norm( $fileval ) !== pz_car_audit_norm( $r->car_model ) );
		if ( $mism ) $n_car++;

		$fdiff = pz_car_audit_diff_fields( $r, $frow );
		if ( $fdiff ) $n_fld++;

		$items[] = [ 'r' => $r, 'file' => $fileval, 'mism' => $mism, 'fdiff' => $fdiff ];
	}
	?>
	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'chart', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			مقایسه اطلاعات سایت با فایل</h2>

		<?php if ( $msg ) : ?>
			<div class="pz-hr-flash ok"><?php echo esc_html( $msg ); ?></div>
		<?php endif; ?>

		<p class="pz-hr-dim">فایل اکسل/CSV خودتان را بدهید تا کنار اطلاعات هر نفر در سایت،
			همان اطلاعات در فایل شما نشان داده شود و اختلاف‌ها مشخص شوند.
			هر فایلی که ستون <b>کد ملی</b> داشته باشد کار می‌کند.</p>

		<form method="post" enctype="multipart/form-data" class="pzh-cmp-form">
			<?php wp_nonce_field( 'pz_hr_cmp' ); ?>
			<input type="hidden" name="pz_hr_cmp" value="1">
			<input type="file" name="pz_hr_cmp_file" accept=".csv,text/csv">
			<button type="submit" class="pz-hr-btn">مقایسه کن</button>
		</form>

		<?php if ( $file['rows'] ) : ?>
			<div class="pzh-cmp-sum">
				<span>ستون‌های خوانده‌شده:
					<b><?php
						$lbls = [];
						foreach ( (array) $file['cols'] as $ck ) {
							$lbls[] = pz_car_audit_file_cols()[ $ck ][0] ?? $ck;
						}
						echo esc_html( implode( ' · ', $lbls ) );
					?></b></span>
				<?php if ( $file['has_car'] ) : ?>
					<span>اختلاف خودرو: <b class="bad"><?php
						echo esc_html( pz_sv_fa_num( $n_car ) ); ?></b> نفر</span>
				<?php endif; ?>
				<span>اختلاف بقیهٔ اطلاعات: <b class="bad"><?php
					echo esc_html( pz_sv_fa_num( $n_fld ) ); ?></b> نفر</span>
				<label class="pzh-cmp-only">
					<input type="checkbox" id="pzhCmpOnly" onchange="pzhCmpFilter()">
					فقط موارد متفاوت
				</label>
			</div>
		<?php endif; ?>

		<div class="pzh-car-wrap">
		<table class="pzh-car-table pzh-cmp-tbl">
			<thead><tr>
				<th>نام و کد ملی</th>
				<th>وضعیت</th>
				<th class="c-site">🖥 در سایت</th>
				<th class="c-file">📄 در فایل شما</th>
				<th class="c-diff">🆚 اختلاف‌ها</th>
				<th>کارها</th>
			</tr></thead>
			<tbody>
			<?php foreach ( $items as $it ) :
				$r   = $it['r'];
				$has = ( $it['mism'] || $it['fdiff'] );
				?>
				<tr class="<?php echo $has ? 'pzh-cmp-diff' : 'pzh-cmp-same'; ?>">
					<td><b><?php echo esc_html( $r->_name ); ?></b>
						<span class="pzh-cmp-nid" dir="ltr"><?php echo esc_html( $r->nid ); ?></span></td>
					<td><?php echo esc_html( $r->status === 'done' ? 'ثبت نهایی' : 'در حال تکمیل' ); ?></td>
					<td class="c-site"><?php echo esc_html( $r->car_model !== '' ? $r->car_model : '—' ); ?></td>
					<td class="c-file"><?php
						if ( ! $file['rows'] )            echo '<span class="pz-hr-dim">فایلی نداده‌اید</span>';
						elseif ( $it['file'] === null )   echo '<span class="pz-hr-dim">در فایل نیست</span>';
						elseif ( $it['file'] === '' )     echo '<span class="pz-hr-dim">خالی</span>';
						else {
							echo esc_html( $it['file'] );
							if ( $it['mism'] ) echo ' <b class="bad">≠</b>';
						}
					?></td>
					<td class="c-diff"><?php
						if ( ! $it['fdiff'] ) {
							echo '<span class="pz-hr-dim">—</span>';
						} else {
							foreach ( $it['fdiff'] as $d ) {
								printf( '<div class="pzh-fd"><b>%s</b> <i>%s</i> ≠ <u>%s</u></div>',
									esc_html( $d['label'] ), esc_html( $d['site'] ), esc_html( $d['file'] ) );
							}
						}
					?></td>
					<td><?php if ( ! function_exists( 'pz_hr_car_can' ) || pz_hr_car_can( 'edit' ) ) : ?>
						<a class="pz-hr-minibtn" href="<?php echo esc_url( add_query_arg(
							[ 'view' => 'car', 'edit' => (int) $r->id ], pz_hr_page_url() ) ); ?>">ویرایش</a>
					<?php else : ?><span class="pz-hr-dim">—</span><?php endif; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
	</div>

	<script>
	function pzhCmpFilter() {
		var only = document.getElementById( 'pzhCmpOnly' ).checked;
		document.querySelectorAll( '.pzh-cmp-tbl tbody tr' ).forEach( function ( tr ) {
			tr.style.display = ( only && tr.classList.contains( 'pzh-cmp-same' ) ) ? 'none' : '';
		} );
	}
	</script>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ✏️ ویرایش کامل پروندهٔ یک نفر در کارتابل — نسخه ۳.۵۹.۰
 *
 *  همان فرمِ پیشخوان است (inc/car/car-edit.php) تا دو نسخهٔ
 *  جدا از یک منطق نداشته باشیم. دسترسی: همان قاعدهٔ کارتابل.
 * ═══════════════════════════════════════════════════ */

function pz_hr_view_car_edit( $reg_id ) {

	$base = add_query_arg( 'view', 'car', pz_hr_page_url() );

	if ( ! function_exists( 'pz_car_edit_get' ) ) {
		echo '<div class="pz-hr-card reveal"><p>بخش ویرایش در دسترس نیست.</p></div>';
		return;
	}

	$msg = '';

	/* ── ذخیره ── */
	if ( ! empty( $_POST['pz_car_edit_save'] ) ) {

		$reg_id = absint( $_POST['pz_car_edit_id'] ?? 0 );

		if ( ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'pz_car_edit_' . $reg_id ) ) {
			$msg = 'نشست شما منقضی شده. صفحه را تازه کنید.';
		} else {
			list( , $msg ) = pz_car_edit_save( $reg_id, wp_unslash( $_POST ) );
		}
	}

	$row = pz_car_edit_get( $reg_id );

	echo pz_back_link( $base, 'بازگشت به فهرست خرید خودرو' ); // phpcs:ignore WordPress.Security.EscapeOutput

	if ( ! $row ) {
		echo '<div class="pz-hr-card reveal"><h2>پرونده پیدا نشد</h2></div>';
		return;
	}
	?>
	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'edit', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			ویرایش پروندهٔ خرید خودرو</h2>

		<?php if ( $msg ) : ?>
			<div class="pz-hr-flash ok"><?php echo esc_html( $msg ); ?></div>
		<?php endif; ?>

		<p class="pz-hr-dim">همهٔ اطلاعات این پرونده — مثل مرحلهٔ آخر ثبت‌نام خودِ کارمند —
			اینجا قابل دیدن و اصلاح است. هر تغییر در «گزارش فعالیت» ثبت می‌شود.</p>

		<?php
		pz_car_edit_form( $row, [
			'ctx'      => 'site',
			'nonce'    => 'pz_car_edit_' . (int) $row->id,
			'back_url' => $base,
		] );
		?>

		<p style="margin-top:14px">
			<a class="pz-hr-minibtn" href="<?php echo esc_url( add_query_arg(
				[ 'view' => 'car', 'docs' => (int) $row->id ], pz_hr_page_url() ) ); ?>">
				دیدن مدارک این نفر</a>
		</p>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  📎 نمای مدارک یک نفر — نسخه ۳.۳۶.۰
 *
 *  قبلاً دکمهٔ «مدارک» به پیشخوان وردپرس می‌رفت.
 *  خواستهٔ کارفرما: «اصلاً نمیخوام بره تو وردپرس».
 *  حالا همین‌جا در کارتابل باز می‌شود.
 * ═══════════════════════════════════════════════════ */

function pz_hr_view_car_docs( $reg_id ) {

	if ( ! function_exists( 'pz_hr_can_see_car' ) || ! pz_hr_can_see_car() ) {
		echo '<div class="pz-hr-alert err">دسترسی ندارید.</div>';
		return;
	}

	global $wpdb;
	$reg = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM " . pz_car_table( 'reg' ) . " WHERE id = %d", $reg_id ) );

	if ( ! $reg ) {
		echo '<div class="pz-hr-alert err">این ثبت‌نام پیدا نشد.</div>';
		return;
	}

	$files = pz_car_files( $reg->id );
	$slots = pz_car_slots();
	$name  = trim( $reg->first_name . ' ' . $reg->last_name ) ?: $reg->nid;
	$back  = add_query_arg( 'view', 'car', pz_hr_page_url() );
	?>
	<?php /* 🔙 نسخه ۳.۴۷.۰ — قبلاً لینک لخت با نویسهٔ «→» بود؛
	        کارفرما: «چرا کادرش نیست؟ معلوم نیست اصلاً». */ ?>
	<?php echo pz_back_link( $back, 'بازگشت به فهرست خودرو' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<?php /* 🗑 نسخه ۳.۷۰.۰ — نتیجهٔ حذف تکیِ مدرک */
	$dmsg = $GLOBALS['pz_hr_car_msg'] ?? null;
	if ( $dmsg ) : ?>
		<div class="pz-hr-flash <?php echo esc_attr( $dmsg[0] === 'ok' ? 'ok' : 'err' ); ?>">
			<?php echo esc_html( $dmsg[1] ); ?>
		</div>
	<?php endif; ?>

	<?php /* 🔄 نسخه ۳.۴۴.۰ — نتیجهٔ چرخاندن مدرک */
	$rot = isset( $_GET['rot'] ) ? sanitize_key( wp_unslash( $_GET['rot'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $rot === 'ok' ) : ?>
		<div class="pz-hr-flash ok">تصویر چرخانده شد. همین تصویر در فایل فشرده و خروجی‌ها هم درست است.</div>
	<?php elseif ( $rot !== '' ) : ?>
		<div class="pz-hr-flash err"><?php echo esc_html(
			function_exists( 'pz_car_img_reason_text' )
				? pz_car_img_reason_text( str_replace( '_', '-', $rot ) )
				: 'چرخاندن تصویر ممکن نشد.' ); ?></div>
	<?php endif; ?>

	<section class="pz-hr-card">
		<h2><?php echo pz_icon( 'image', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			مدارک <?php echo esc_html( $name ); ?></h2>

		<p class="pz-hr-sub">
			کد ملی <?php echo esc_html( pz_sv_fa_num( $reg->nid ) ); ?>
			<?php if ( $reg->car_model ) : ?>
				· <?php echo esc_html( $reg->car_model ); ?>
			<?php endif; ?>
			· <?php echo esc_html( pz_sv_fa_num( count( $files ) ) ); ?> از
			<?php echo esc_html( pz_sv_fa_num( count( $slots ) ) ); ?> مدرک
		</p>

		<?php /* 👁 ۳.۶۴.۰ — مشاهده‌گر فایل فشرده ندارد */ ?>
		<?php if ( class_exists( 'ZipArchive' ) && $files
			&& ( ! function_exists( 'pz_hr_car_can' ) || pz_hr_car_can( 'zip' ) ) ) : ?>
			<p><a class="pz-hr-minibtn" href="<?php echo esc_url(
				pz_hr_car_dl_url( 'zipone', [ 'id' => (int) $reg->id ] ) ); ?>"><?php
				echo pz_icon( 'archive', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput
			?> دانلود فشردهٔ همهٔ مدارک این نفر</a></p>
		<?php endif; ?>

		<div class="pzh-doc-grid">
			<?php foreach ( $slots as $slot => $label ) :
				$has = ! empty( $files[ $slot ] );
				$url = $has ? pz_hr_car_doc_url( $reg->id, $slot ) : '';
				$ext = $has ? strtolower( pathinfo( $files[ $slot ]->file_path, PATHINFO_EXTENSION ) ) : '';
				$pdf = ( $ext === 'pdf' );
				?>
				<div class="pzh-doc <?php echo $has ? 'has' : 'miss'; ?>">
					<b><?php echo esc_html( $label ); ?></b>

					<?php if ( ! $has ) : ?>
						<span class="pzh-doc-no"><?php
							echo pz_icon( 'denied', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput
						?><br>بارگذاری نشده</span>

					<?php elseif ( $pdf ) : ?>
						<a class="pzh-doc-pdf" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php
							echo pz_icon( 'doc', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput
						?><br>باز کردن PDF</a>

					<?php else : ?>
						<?php /* 🛟 نسخه ۳.۳۸.۱ — اگر تصویر باز نشد، به‌جای
						        آیکون شکسته یک پیام روشن نشان بده. */ ?>
						<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">
							<img src="<?php echo esc_url( $url ); ?>"
							     alt="<?php echo esc_attr( $label ); ?>" loading="lazy"
							     onerror="this.style.display='none';
							              var s=document.createElement('span');
							              s.className='pzh-doc-err';
							              s.textContent='تصویر باز نشد — روی همین کادر بزنید تا در برگهٔ تازه باز شود';
							              this.parentNode.appendChild(s);">
						</a>

						<?php /* 🔄 نسخه ۳.۴۴.۰ — چرخاندن تصویرِ کج
						        خواستهٔ کارفرما: «اگر برعکس بود … درست نشون بده».
						        فایل واقعاً می‌چرخد، پس زیپ هم درست می‌شود. */ ?>
						<?php if ( function_exists( 'pz_car_img_is_rotatable' )
						        && pz_car_img_is_rotatable( $files[ $slot ] )
						        && ( ! function_exists( 'pz_hr_car_can' ) || pz_hr_car_can( 'rotate' ) ) ) : ?>
							<span class="pzh-doc-rot">
								<a class="pz-hr-minibtn sm" title="چرخش به چپ"
								   href="<?php echo esc_url( pz_hr_car_rot_url( $reg->id, $slot, 'l' ) ); ?>">↺</a>
								<a class="pz-hr-minibtn sm" title="چرخش به راست"
								   href="<?php echo esc_url( pz_hr_car_rot_url( $reg->id, $slot, 'r' ) ); ?>">↻</a>
							</span>
						<?php endif; ?>
					<?php endif; ?>

					<?php /* 🗑 نسخه ۳.۷۰.۰ — حذف تکیِ همین مدرک
					        خواستهٔ کارفرما: «بغل دکمه چرخش برای عکس قابلیت
					        حذف عکس هم بزار».
					        👁 برای «فقط مشاهده‌گر» (خانم فلاح) اصلاً چاپ
					        نمی‌شود و نگهبان سمت سرور هم جلویش را می‌گیرد.
					        🛟 فایل به سطل منتقل می‌شود، نابود نمی‌شود. */ ?>
					<?php /* 📤 نسخه ۳.۷۸.۰ — بارگذاری/جایگزینی به‌جای کارمند
					        فقط برای کسی که در تنظیمات اجازه دارد (پیش‌فرض: مدیرعامل). */ ?>
					<?php if ( function_exists( 'pz_hr_car_can' ) && pz_hr_car_can( 'upload' ) ) : ?>
						<form method="post" enctype="multipart/form-data" class="pzh-doc-up"
						      <?php if ( $has ) : ?>onsubmit="return confirm('مدرک «<?php echo esc_js( $label ); ?>» با فایل تازه جایگزین شود؟\n\nفایل قبلی پاک نمی‌شود و در سطل می‌ماند.');"<?php endif; ?>>
							<?php wp_nonce_field( 'pz_hr_car_upfile_' . $reg->id . $slot, 'pz_hr_upfile_nonce' ); ?>
							<input type="hidden" name="pz_hr_upfile_id" value="<?php echo (int) $reg->id; ?>">
							<input type="hidden" name="pz_hr_upfile_slot" value="<?php echo esc_attr( $slot ); ?>">
							<label class="pz-hr-minibtn sm pzh-up-pick">
								<?php echo $has ? '📤 جایگزینی' : '📤 بارگذاری'; ?>
								<input type="file" name="pz_hr_upfile"
								       accept="image/jpeg,image/png,image/webp,application/pdf"
								       onchange="this.form.querySelector('.pzh-up-go').hidden=!this.files.length;
								                 var n=this.form.querySelector('.pzh-up-name');
								                 if(n) n.textContent=this.files.length?this.files[0].name:'';">
							</label>
							<span class="pzh-up-name"></span>
							<button type="submit" class="pz-hr-minibtn sm pzh-up-go" hidden>ارسال</button>
						</form>
					<?php endif; ?>

					<?php if ( $has
					        && ( ! function_exists( 'pz_hr_car_can' ) || pz_hr_car_can( 'delete' ) ) ) : ?>
						<form method="post" class="pzh-doc-del"
						      onsubmit="return confirm('مدرک «<?php echo esc_js( $label ); ?>» حذف شود؟\n\nکارمند می‌تواند دوباره بارگذاری کند.\nفایل به سطل منتقل می‌شود و قابل برگرداندن است.');">
							<?php wp_nonce_field( 'pz_hr_car_docdel_' . $reg->id . $slot, 'pz_hr_docdel_nonce' ); ?>
							<input type="hidden" name="pz_hr_docdel_id" value="<?php echo (int) $reg->id; ?>">
							<button type="submit" name="pz_hr_docdel_slot"
							        value="<?php echo esc_attr( $slot ); ?>"
							        class="pz-hr-minibtn sm danger"
							        title="حذف این مدرک">🗑 حذف</button>
						</form>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ♻️ نسخه ۳.۹۶.۰ — سطل بازیافت ثبت‌نام خودرو
 *
 *  خواستهٔ کارفرما: «حذف اشتباهی دیگر فاجعه نباشد».
 *
 *  🔒 همان کسی که اجازهٔ حذف دارد، سطل را می‌بیند —
 *     چون داخلش همان مدارک حساس است.
 * ═══════════════════════════════════════════════════ */

/** آیا کاربر فعلی اجازهٔ دیدن/برگرداندن سطل را دارد؟ */
function pz_hr_car_can_trash() {
	if ( function_exists( 'pz_hr_car_can' ) ) return (bool) pz_hr_car_can( 'delete' );
	return function_exists( 'pz_hr_can_see_car' ) && pz_hr_can_see_car();
}

/* برگرداندن — روی template_redirect تا بتوانیم redirect بزنیم */
add_action( 'template_redirect', function () {

	if ( empty( $_POST['pz_car_restore'] ) ) return;

	$id = absint( $_POST['pz_car_restore'] );

	if ( ! wp_verify_nonce( $_POST['pz_hr_trash_nonce'] ?? '', 'pz_car_restore_' . $id ) ) {
		$GLOBALS['pz_hr_car_msg'] = [ 'bad', 'نشست شما منقضی شده. صفحه را تازه کنید.' ];
		return;
	}

	if ( ! pz_hr_car_can_trash() ) {
		$GLOBALS['pz_hr_car_msg'] = [ 'bad', 'شما اجازهٔ این کار را ندارید.' ];
		return;
	}

	if ( ! function_exists( 'pz_car_trash_restore' ) ) {
		$GLOBALS['pz_hr_car_msg'] = [ 'bad', 'سطل در دسترس نیست.' ];
		return;
	}

	list( $ok, $msg ) = pz_car_trash_restore( $id );
	$GLOBALS['pz_hr_car_msg'] = [ $ok ? 'ok' : 'bad', $msg ];
}, 6 );

/**
 * نمای سطل
 */
function pz_hr_view_car_trash() {

	$base = add_query_arg( 'view', 'car', pz_hr_page_url() );

	if ( ! pz_hr_car_can_trash() ) {
		?>
		<div class="pz-hr-card reveal">
			<div class="pz-hr-icon"><?php echo pz_icon( 'denied' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<h2>دسترسی ندارید</h2>
			<a class="pz-hr-btn" href="<?php echo esc_url( $base ); ?>">بازگشت</a>
		</div>
		<?php
		return;
	}

	$rows = function_exists( 'pz_car_trash_rows' ) ? pz_car_trash_rows() : [];
	?>

	<a class="pz-hr-crumb" href="<?php echo esc_url( $base ); ?>">
		<?php echo pz_icon( 'list', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به فهرست خودرو</a>

	<?php if ( ! empty( $GLOBALS['pz_hr_car_msg'] ) ) :
		list( $k, $m ) = $GLOBALS['pz_hr_car_msg']; ?>
		<div class="pz-hr-alert <?php echo esc_attr( $k === 'ok' ? 'ok' : 'err' ); ?> anim">
			<?php echo pz_icon( $k === 'ok' ? 'check' : 'warn', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( $m ); ?>
		</div>
	<?php endif; ?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'clock', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> سطل بازیافت ثبت‌نام خودرو</h2>
		<p class="pz-hr-sub">
			پرونده‌های حذف‌شده تا <b><?php echo esc_html( pz_car_fa_num( PZ_CAR_TRASH_DAYS ) ); ?> روز</b>
			اینجا می‌مانند و قابل برگرداندن‌اند — همراه همهٔ مدارکشان.
			بعد از آن برای همیشه پاک می‌شوند.
		</p>

		<?php if ( ! $rows ) : ?>
			<div class="pz-hr-rv-empty">سطل خالی است — چیزی حذف نشده.</div>
		<?php else : ?>
			<div class="pz-hr-rv-tw">
			<table class="pz-hr-rv-table">
				<thead><tr>
					<th>نام و نام خانوادگی</th>
					<th style="width:110px">کد ملی</th>
					<th style="width:70px">مدارک</th>
					<th style="width:150px">حذف توسط</th>
					<th style="width:140px">زمان حذف</th>
					<th style="width:110px">مهلت</th>
					<th style="width:120px">کار</th>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $r ) :
					$left = pz_car_trash_days_left( $r['deleted_at'] );
					$done = ! empty( $r['restored_at'] );
					?>
					<tr>
						<td><b><?php echo esc_html( $r['full_name'] ?: '—' ); ?></b></td>
						<td dir="ltr"><?php echo esc_html( $r['nid'] ); ?></td>
						<td><?php echo esc_html( pz_car_fa_num( (int) $r['n_files'] ) ); ?></td>
						<td><?php echo esc_html( $r['deleted_by'] ?: '—' ); ?></td>
						<td><?php echo esc_html( pz_car_fa_num(
							date_i18n( 'Y/m/d — H:i', strtotime( $r['deleted_at'] ) ) ) ); ?></td>
						<td><?php
							if ( $done ) {
								echo '<span class="pz-hr-rv-st appr">برگردانده شد</span>';
							} elseif ( $left > 0 ) {
								echo '<span class="pz-hr-rv-st sub">'
									. esc_html( pz_car_fa_num( $left ) ) . ' روز</span>';
							} else {
								echo '<span class="pz-hr-rv-st ret">منقضی</span>';
							}
						?></td>
						<td>
							<?php if ( ! $done ) : ?>
								<form method="post" style="display:inline"
								      onsubmit="return confirm('<?php
								      	echo esc_js( sprintf(
								      		'پروندهٔ «%s» با همهٔ مدارکش برگردانده شود؟',
								      		$r['full_name'] ?: $r['nid'] ) ); ?>');">
									<?php wp_nonce_field( 'pz_car_restore_' . (int) $r['id'], 'pz_hr_trash_nonce' ); ?>
									<input type="hidden" name="pz_car_restore" value="<?php echo (int) $r['id']; ?>">
									<button type="submit" class="pz-hr-minibtn sm">♻️ برگرداندن</button>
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
