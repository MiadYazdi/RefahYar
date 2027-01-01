<?php
/**
 * نظرسنجی همایش بیمه — هستهٔ دسترسی و ذخیره‌سازی مستقل
 *
 * این ماژول فقط به فهرست مجاز خودش و جدول پاسخ‌های خودش وابسته است.
 * افراد غیرفهرست‌نشده هیچ کارت یا پیام مربوط به این نظرسنجی نمی‌بینند.
 *
 * @package RefahYar
 * @since   6.19.16
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! defined( 'PZ_INSCONF_DB_VERSION' ) ) define( 'PZ_INSCONF_DB_VERSION', 5 );
if ( ! defined( 'PZ_INSCONF_TRASH_DAYS' ) ) define( 'PZ_INSCONF_TRASH_DAYS', 30 );

/** ثبت فهرست مجاز در «کارکنان و دسترسی‌ها»؛ برای این سرویس هیچ حالت «همه» وجود ندارد. */
add_filter( 'pz_access_services', function ( $services ) {
	$services['insconf'] = [
		'label'       => 'همایش بیمه',
		'table'       => 'pz_insconf_person',
		'all_option'  => '',
		'all_default' => 0,
		'desc'        => 'فهرست مستقل همایش بیمه؛ ورود CSV حساب عادی کارکنانِ افراد فایل را نیز آماده می‌کند، نه حساب HR یا دسترسی سرویس‌های دیگر',
	];
	return $services;
} );

add_filter( 'pz_access_map', function ( $map ) {
	$map['insconf'] = [
		'title' => 'دسترسی نظرسنجی همایش بیمه',
		'icon'  => '🛡️',
		'desc'  => 'فهرست مجاز اختصاصی؛ افراد خارج از فهرست کارت یا پیام این نظرسنجی را نمی‌بینند.',
		'page'  => 'admin.php?page=pz-people&tab=insconf',
		'count' => 'pz_access_count_insconf',
	];
	return $map;
} );

function pz_access_count_insconf() {
	return function_exists( 'pz_acc_count' ) ? (int) pz_acc_count( 'insconf' ) : 0;
}

add_filter( 'pz_settings_map', function ( $map ) {
	$map['insconf'] = [
		'title' => '🛡️ نظرسنجی همایش بیمه',
		'desc'  => 'فهرست افراد مجاز و آمار اختصاصی همایش بیمه',
		'items' => [
			[ 'مدیریت فهرست مجاز', 'admin.php?page=pz-people&tab=insconf' ],
		],
	];
	return $map;
} );

/** نام جدول پاسخ‌ها در دیتابیس جاری WordPress. */
function pz_insconf_table() {
	global $wpdb;
	return $wpdb->prefix . 'pz_insconf_eval';
}

function pz_insconf_trash_table() {
	global $wpdb;
	return $wpdb->prefix . 'pz_insconf_trash';
}

function pz_insconf_trash_table_exists( $fresh = false ) {
	global $wpdb;
	static $exists = null;
	if ( $fresh ) $exists = null;
	if ( $exists !== null ) return $exists;
	$table = pz_insconf_trash_table();
	$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table;
	return $exists;
}

function pz_insconf_table_exists( $fresh = false ) {
	global $wpdb;
	static $exists = null;
	if ( $fresh ) $exists = null;
	if ( $exists !== null ) return $exists;
	$table  = pz_insconf_table();
	$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table;
	return $exists;
}

/** ستون‌های مشخصات تکمیلی فقط روی جدول مجازهای همین رویداد نگهداری می‌شوند. */
function pz_insconf_ensure_access_profile_columns() {
	global $wpdb;
	if ( ! function_exists( 'pz_acc_ready' ) || ! function_exists( 'pz_acc_table' ) ) return false;
	pz_acc_ready();
	$table = pz_acc_table( 'insconf' );
	if ( ! $table || $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) return false;
	$columns = (array) $wpdb->get_col( "SHOW COLUMNS FROM `{$table}`", 0 ); // phpcs:ignore WordPress.DB.PreparedSQL
	foreach ( [ 'province', 'position' ] as $column ) {
		if ( ! in_array( $column, $columns, true ) ) {
			$wpdb->query( "ALTER TABLE `{$table}` ADD COLUMN `{$column}` VARCHAR(190) NOT NULL DEFAULT ''" ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
	}
	return true;
}

/** ساخت/ارتقای فقط جدول‌های اختصاصی همین نظرسنجی؛ هیچ جدول عمومی دیگری تغییر نمی‌کند. */
function pz_insconf_install() {
	global $wpdb;
	if ( ! function_exists( 'dbDelta' ) ) {
		$upgrade = ABSPATH . 'wp-admin/includes/upgrade.php';
		if ( is_string( ABSPATH ) && file_exists( $upgrade ) ) require_once $upgrade;
	}
	if ( ! function_exists( 'dbDelta' ) ) return false;

	$table = pz_insconf_table();
	$charset = $wpdb->get_charset_collate();
	$rating_cols = '';
	for ( $i = 1; $i <= 15; $i++ ) {
		$rating_cols .= "\n\t\tq{$i} TINYINT UNSIGNED NOT NULL DEFAULT 0,";
	}

	$sql = "CREATE TABLE {$table} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		nid VARCHAR(10) NOT NULL,
		full_name VARCHAR(160) NOT NULL DEFAULT '',
		province VARCHAR(190) NOT NULL DEFAULT '',
		position VARCHAR(190) NOT NULL DEFAULT '',
		ip VARCHAR(45) NOT NULL DEFAULT '',{$rating_cols}
		q16 TEXT NULL,
		q17 TEXT NULL,
		q18 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		q19 TEXT NULL,
		survey_version TINYINT UNSIGNED NOT NULL DEFAULT 1,
		v2_q1 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q2 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q3 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q4 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q5 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q6 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q7 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q8 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q9 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q10 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q11 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q12 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q13 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q14 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q15 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q16 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q17 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q18 TEXT NULL,
		v2_q19 TEXT NULL,
		v2_q20 TINYINT UNSIGNED NOT NULL DEFAULT 0,
		v2_q21 TEXT NULL,
		created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		UNIQUE KEY uniq_nid (nid),
		KEY idx_created (created_at),
		KEY idx_province (province)
	) {$charset};";
	dbDelta( $sql );

	$trash_table = pz_insconf_trash_table();
	$trash_sql = "CREATE TABLE {$trash_table} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		eval_id BIGINT UNSIGNED NOT NULL,
		nid VARCHAR(10) NOT NULL,
		full_name VARCHAR(160) NOT NULL DEFAULT '',
		position VARCHAR(190) NOT NULL DEFAULT '',
		deleted_by VARCHAR(160) NOT NULL DEFAULT '',
		row_json LONGTEXT NOT NULL,
		deleted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		restored_at DATETIME NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY idx_eval (eval_id),
		KEY idx_nid (nid),
		KEY idx_deleted (deleted_at)
	) {$charset};";
	dbDelta( $trash_sql );
	pz_insconf_trash_table_exists( true );
	pz_insconf_ensure_access_profile_columns();
	update_option( 'pz_insconf_db_version', PZ_INSCONF_DB_VERSION, false );
	pz_insconf_table_exists( true );
	return pz_insconf_table_exists();
}

function pz_insconf_maybe_install() {
	if ( (int) get_option( 'pz_insconf_db_version', 0 ) < PZ_INSCONF_DB_VERSION
		|| ! pz_insconf_table_exists() ) {
		pz_insconf_install();
	}
}
add_action( 'init', 'pz_insconf_maybe_install', 7 );

/** فقط ارقام لاتین و شناسهٔ ده‌رقمی پذیرفته می‌شود. */
function pz_insconf_clean_nid( $nid ) {
	$nid = strtr( (string) $nid, [
		'۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
		'٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
	] );
	$nid = preg_replace( '/\D/', '', $nid );
	return strlen( $nid ) === 10 ? $nid : '';
}

/**
 * کنترل شرکت‌کننده: حساب ورود عادی فعال + عضویت در فهرست مستقل همین همایش.
 * مدیرعامل، به‌عنوان استثنای مصرح، فقط برای همین نظرسنجی مجاز است.
 */
function pz_insconf_can_participate( $nid ) {
	$nid = pz_insconf_clean_nid( $nid );
	if ( $nid === '' ) return false;

	/* استثنای مدیرعامل برای همین نظرسنجی حفظ می‌شود؛ حساب HR برای کارکنان عادی لازم نیست. */
	$staff = function_exists( 'pz_hr_staff' ) ? pz_hr_staff( $nid ) : null;
	if ( $staff && (int) ( $staff['active'] ?? 0 ) === 1 && ( $staff['role'] ?? '' ) === 'ceo' ) return true;

	/* تنها شرط مجوز رویداد: ورود عادی فعال + عضویت در فهرست اختصاصی همایش. */
	$person = function_exists( 'pz_people_get' ) ? pz_people_get( $nid ) : null;
	if ( ! $person || (int) ( $person->active ?? 0 ) !== 1 ) return false;
	return function_exists( 'pz_acc_can' ) && pz_acc_can( 'insconf', $nid );
}

/** مشخصات فرم از حساب‌های موجود خوانده می‌شود؛ از کاربر برای ورود دوبارهٔ هویت سؤال نمی‌شود. */
function pz_insconf_identity( $nid ) {
	global $wpdb;
	$nid = pz_insconf_clean_nid( $nid );
	$staff = function_exists( 'pz_hr_staff' ) ? pz_hr_staff( $nid ) : null;
	$person = function_exists( 'pz_people_get' ) ? pz_people_get( $nid ) : null;
	$access = null;
	if ( function_exists( 'pz_acc_table' ) && function_exists( 'pz_acc_table_exists' ) && pz_acc_table_exists( 'insconf' ) ) {
		$access = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . pz_acc_table( 'insconf' ) . ' WHERE nid = %s AND active = 1 LIMIT 1', $nid ) );
	}

	$first = trim( (string) ( $staff['first_name'] ?? '' ) );
	$last  = trim( (string) ( $staff['last_name'] ?? '' ) );
	if ( $first === '' ) $first = trim( (string) ( $person->first_name ?? $access->first_name ?? '' ) );
	if ( $last === '' ) $last = trim( (string) ( $person->last_name ?? $access->last_name ?? '' ) );

	$province = trim( (string) ( $access->province ?? '' ) );
	if ( $province === '' ) $province = trim( (string) ( $person->region ?? '' ) );
	if ( $province === '' ) $province = trim( (string) ( $person->unit ?? $access->unit ?? '' ) );
	$position = trim( (string) ( $staff['post'] ?? '' ) );
	if ( $position === '' ) $position = trim( (string) ( $access->position ?? '' ) );

	return [
		'nid'       => $nid,
		'full_name' => trim( $first . ' ' . $last ),
		'province'  => $province,
		'position'  => $position,
	];
}

/** متن و نوع پاسخ سؤال‌های مصوب؛ نوع پاسخ حدس‌زده یا قابل تغییر از تنظیمات عمومی نیست. */
function pz_insconf_questions() {
	return [
		1  => [ 'text' => 'کیفیت کلی برگزاری همایش (برنامه‌ریزی، پیوستگی و اجرای کلی)', 'type' => 'rating' ],
		2  => [ 'text' => 'نظم، انضباط و مدیریت اجرایی همایش', 'type' => 'rating' ],
		3  => [ 'text' => 'اطلاع‌رسانی و هماهنگی‌های پیش از همایش و ثبت‌نام', 'type' => 'rating' ],
		4  => [ 'text' => 'مدیریت زمان و رعایت دقیق برنامه زمان‌بندی', 'type' => 'rating' ],
		5  => [ 'text' => 'کیفیت سالن همایش، امکانات فیزیکی و پذیرایی', 'type' => 'rating' ],
		6  => [ 'text' => 'کیفیت مکان استقرار و اسکان مهمانان (در صورت اقامت چندروزه)', 'type' => 'rating' ],
		7  => [ 'text' => 'میزان انطباق اهداف اعلام‌شده با دستاوردهای واقعی همایش', 'type' => 'rating' ],
		8  => [ 'text' => 'کیفیت محتوا و میزان کاربردی بودن مطالب ارائه‌شده', 'type' => 'rating' ],
		9  => [ 'text' => 'ارزیابی محتوای کلاس آموزشی اول در روز دوم همایش', 'type' => 'rating' ],
		10 => [ 'text' => 'ارزیابی محتوای کلاس آموزشی دوم در روز دوم همایش (با تدریس دکتر شریفی)', 'type' => 'rating' ],
		11 => [ 'text' => 'میزان مفید و دربردارنده بودن مطالب ارائه‌شده درخصوص سامانه و نرم‌افزار جدید رفاه‌یار', 'type' => 'rating' ],
		12 => [ 'text' => 'میزان مطلوبیت سخنرانی و ارائه مطالب مدیرعامل محترم شرکت سازمان', 'type' => 'rating' ],
		13 => [ 'text' => 'میزان رضایت از پاسخگویی به سوالات و ابهامات شرکت‌کنندگان (اداره کل سرمایه انسانی)', 'type' => 'rating' ],
		14 => [ 'text' => 'میزان مطلوبیت سخنرانی، ارائه‌ها و عملکرد اجرایی رفاه‌یار در همایش', 'type' => 'rating' ],
		15 => [ 'text' => 'میزان رضایت از پاسخگویی رفاه‌یار به سوالات و ابهامات شرکت‌کنندگان', 'type' => 'rating' ],
		16 => [ 'text' => 'میزان مطلوبیت سخنرانی و ارائه مطالب مدیران شرکت بیمه آسیا (مدیرعامل و معاونین مربوطه)', 'type' => 'rating' ],
		17 => [ 'text' => 'میزان رضایت از پاسخگویی شرکت بیمه آسیا به سوالات و ابهامات شرکت‌کنندگان', 'type' => 'rating' ],
		18 => [ 'text' => 'مهم‌ترین نقاط قوت این همایش از نظر شما چه بود؟', 'type' => 'text' ],
		19 => [ 'text' => 'چه مواردی نیازمند اصلاح، بهبود یا رفع نقص در دوره‌های آتی است؟', 'type' => 'text' ],
		20 => [ 'text' => 'آیا موافق تداوم برگزاری همایش‌های مشابه در آینده هستید؟', 'type' => 'yesno' ],
		21 => [ 'text' => 'پیشنهادهای مشخص شما برای برگزاری بهتر همایش‌های آتی چیست؟', 'type' => 'text' ],
	];
}

/** نام‌های تاریخی فقط برای نمایش درست پاسخ‌های ثبت‌شده با فرم قبلی. */
function pz_insconf_legacy_questions() {
	return [
		1=>['text'=>'کیفیت کلی برگزاری همایش','type'=>'rating'],2=>['text'=>'نظم و مدیریت اجرای همایش','type'=>'rating'],
		3=>['text'=>'کیفیت سالن و امکانات پذیرایی','type'=>'rating'],4=>['text'=>'محتوای ارائه شده و میزان کاربردی بودن مطالب','type'=>'rating'],
		5=>['text'=>'کیفیت سخنرانی و ارائه مطالب مدیران شرکت سازمان','type'=>'rating'],6=>['text'=>'کیفیت سخنرانی و ارائه مطالب مدیران رفاه‌یار خدمات اول سازمان','type'=>'rating'],
		7=>['text'=>'کیفیت سخنرانی و ارائه مطالب مدیران شرکت بیمه آسیا','type'=>'rating'],8=>['text'=>'اطلاع رسانی و هماهنگی پیش از همایش','type'=>'rating'],
		9=>['text'=>'مدیریت زمان و رعایت برنامه زمانبندی','type'=>'rating'],10=>['text'=>'کیفیت مکان استقرار میهمانان','type'=>'rating'],
		11=>['text'=>'پاسخگویی به سئوالات و ابهامات شرکت کنندگان از سوی شرکت سازمان','type'=>'rating'],12=>['text'=>'پاسخگویی به سئوالات و ابهامات شرکت کنندگان از سوی رفاه‌یار خدمات اول سازمان','type'=>'rating'],
		13=>['text'=>'پاسخگویی به سئوالات و ابهامات شرکت کنندگان از سوی شرکت بیمه آسیا','type'=>'rating'],14=>['text'=>'میزان تحقق اهداف همایش','type'=>'rating'],15=>['text'=>'عملکرد رفاه‌یار خدمات اول سازمان در اجرای همایش','type'=>'rating'],
		16=>['text'=>'از نظر شما نقطه قوت همایش چه بود؟','type'=>'text'],17=>['text'=>'چه مواردی نیازمند اصلاح و بهبود است؟','type'=>'text'],18=>['text'=>'آیا موافق تداوم برگزاری همایش های مشابه هستید؟','type'=>'yesno'],19=>['text'=>'پیشنهاد شما برای برگزاری بهترهمایش های آتی چیست؟','type'=>'text'],
	];
}

function pz_insconf_question_sections() {
	/* عنوان بخش‌ها بنا به درخواست از فرم و گزارش حذف شده‌اند. */
	return [];
}

function pz_insconf_question_subsections() {
	return [];
}

/**
 * فقط برای همایش بیمه: حساب عادی افراد تازهٔ CSV را می‌سازد و موبایل معتبرِ افراد موجود را به‌روز می‌کند.
 * ردیف بدون موبایل/با موبایل نامعتبر، موبایل موجود را دست‌نخورده می‌گذارد؛ هیچ فهرست یا سرویس دیگری تغییر نمی‌کند.
 */
function pz_insconf_import_missing_people_rows( $rows ) {
	global $wpdb;
	$report = [ 'added' => 0, 'mobile_updated' => 0 ];
	if ( ! function_exists( 'pz_people_table' ) || ! function_exists( 'pz_people_import_rows' ) ) return $report;
	$mobile_updated = 0;
	if ( function_exists( 'pz_people_ready' ) ) pz_people_ready();
	$table = pz_people_table( 'people' );
	$missing = [];
	$seen = [];
	foreach ( (array) $rows as $row ) {
		if ( ! is_array( $row ) ) continue;
		$nid = pz_insconf_clean_nid( $row['nid'] ?? '' );
		if ( $nid === '' || isset( $seen[ $nid ] ) ) continue;
		$seen[ $nid ] = true;
		$person = $wpdb->get_row( $wpdb->prepare( "SELECT id, mobile FROM {$table} WHERE nid = %s LIMIT 1", $nid ) );
		if ( ! $person ) {
			$missing[] = $row;
			continue;
		}
		$mobile = function_exists( 'pz_acc_clean_mob' )
			? pz_acc_clean_mob( $row['mobile'] ?? '' )
			: preg_replace( '/[^0-9]/', '', (string) ( $row['mobile'] ?? '' ) );
		/* فقط شمارهٔ موبایل ایرانی ۱۱ رقمیِ نرمال‌شده؛ ورودی خالی/ناقص هرگز جایگزین نمی‌شود. */
		if ( ! preg_match( '/^09[0-9]{9}$/', (string) $mobile ) || (string) $person->mobile === (string) $mobile ) continue;
		$updated = $wpdb->update( $table, [ 'mobile' => $mobile ], [ 'id' => (int) $person->id ], [ '%s' ], [ '%d' ] );
		if ( false !== $updated && (int) $updated > 0 ) $mobile_updated++;
	}
	if ( $missing ) {
		$report = pz_people_import_rows( $missing, false );
		if ( ! is_array( $report ) ) $report = [ 'added' => 0 ];
	}
	$report['mobile_updated'] = $mobile_updated;
	return $report;
}

function pz_insconf_sync_import_profile_rows( $rows ) {
	global $wpdb;
	if ( ! function_exists( 'pz_acc_table' ) || ! pz_insconf_ensure_access_profile_columns() ) return;
	$table = pz_acc_table( 'insconf' );
	foreach ( (array) $rows as $row ) {
		if ( ! is_array( $row ) ) continue;
		$nid = pz_insconf_clean_nid( $row['nid'] ?? '' );
		if ( $nid === '' ) continue;
		$values = [];
		$province = sanitize_text_field( $row['region'] ?? '' );
		$position = sanitize_text_field( $row['position'] ?? '' );
		$mobile = function_exists( 'pz_acc_clean_mob' )
			? pz_acc_clean_mob( $row['mobile'] ?? '' )
			: preg_replace( '/[^0-9]/', '', (string) ( $row['mobile'] ?? '' ) );
		if ( $province !== '' ) $values['province'] = $province;
		if ( $position !== '' ) $values['position'] = $position;
		/* موبایل هم فقط با شمارهٔ کامل و معتبر جایگزین می‌شود؛ مقدار خالی/ناقص بی‌اثر است. */
		if ( preg_match( '/^09[0-9]{9}$/', (string) $mobile ) ) $values['mobile'] = $mobile;
		if ( $values ) {
			$wpdb->update( $table, $values, [ 'nid' => $nid ], array_fill( 0, count( $values ), '%s' ), [ '%s' ] );
		}
	}
}

function pz_insconf_star_labels() {
	return [ 1 => 'خیلی ضعیف', 2 => 'ضعیف', 3 => 'متوسط', 4 => 'خوب', 5 => 'عالی' ];
}

/** آیا کاربر اکنون در پنل کارمند وارد شده و اجازهٔ دسترسی دارد؟ */
function pz_insconf_current_can_participate() {
	if ( ! function_exists( 'pz_car_is_logged_in' ) || ! pz_car_is_logged_in()
		|| ! function_exists( 'pz_car_current_nid' ) ) return false;
	$nid = pz_insconf_clean_nid( pz_car_current_nid() );
	if ( $nid === '' ) return false;
	return pz_insconf_can_participate( $nid );
}

/** آیا این شناسه پاسخ نهایی ثبت کرده است؟ */
function pz_insconf_has_answered( $nid ) {
	global $wpdb;
	$nid = pz_insconf_clean_nid( $nid );
	if ( $nid === '' || ! pz_insconf_table_exists() ) return false;
	$table = pz_insconf_table();
	$version = $wpdb->get_var( $wpdb->prepare( "SELECT survey_version FROM {$table} WHERE nid = %s LIMIT 1", $nid ) );
	return (int) $version >= 2;
}

/** پاسخ نسخهٔ جاری برای نمایش فقط‌خواندنی به صاحب همان حساب. */
function pz_insconf_saved_answer( $nid ) {
	global $wpdb;
	$nid = pz_insconf_clean_nid( $nid );
	if ( $nid === '' || ! pz_insconf_table_exists() ) return [];
	$table = pz_insconf_table();
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE nid = %s LIMIT 1", $nid ), ARRAY_A );
	return is_array( $row ) ? $row : [];
}

/** انتقال پاسخ از جدول فعال به سطل؛ نسخهٔ کامل برای امکان بازیابی نگهداری می‌شود. */
function pz_insconf_delete_eval( $id, $by = '' ) {
	global $wpdb;
	$id = absint( $id );
	if ( ! $id || ! pz_insconf_table_exists() ) return [ false, 'پاسخ پیدا نشد.' ];
	if ( ! pz_insconf_trash_table_exists() ) return [ false, 'سطل بازیافت در دسترس نیست؛ پایگاه‌داده را به‌روزرسانی کنید.' ];
	$eval_table = pz_insconf_table();
	$trash_table = pz_insconf_trash_table();
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$eval_table} WHERE id = %d LIMIT 1", $id ), ARRAY_A );
	if ( ! is_array( $row ) ) return [ false, 'این پاسخ وجود ندارد یا قبلاً حذف شده است.' ];
	$row_json = function_exists( 'wp_json_encode' ) ? wp_json_encode( $row ) : json_encode( $row );
	if ( ! is_string( $row_json ) || $row_json === '' ) return [ false, 'ذخیرهٔ نسخهٔ پشتیبان پاسخ انجام نشد.' ];
	$inserted = $wpdb->insert( $trash_table, [
		'eval_id' => $id,
		'nid' => (string) ( $row['nid'] ?? '' ),
		'full_name' => (string) ( $row['full_name'] ?? '' ),
		'position' => (string) ( $row['position'] ?? '' ),
		'deleted_by' => function_exists( 'mb_substr' ) ? mb_substr( sanitize_text_field( $by ), 0, 160 ) : substr( sanitize_text_field( $by ), 0, 160 ),
		'row_json' => $row_json,
		'deleted_at' => current_time( 'mysql' ),
	] );
	if ( false === $inserted ) return [ false, 'پاسخ به سطل منتقل نشد؛ چیزی حذف نشده است.' ];
	$trash_id = (int) $wpdb->insert_id;
	$deleted = $wpdb->delete( $eval_table, [ 'id' => $id ], [ '%d' ] );
	if ( 1 !== (int) $deleted ) {
		if ( $trash_id ) $wpdb->delete( $trash_table, [ 'id' => $trash_id ], [ '%d' ] );
		return [ false, 'انتقال پاسخ کامل نشد؛ رکورد فعال حفظ شد.' ];
	}
	return [ true, 'پاسخ به سطل بازیافت منتقل شد و قابل بازگردانی است.' ];
}

function pz_insconf_trash_restore( $id ) {
	global $wpdb;
	$id = absint( $id );
	if ( ! $id || ! pz_insconf_trash_table_exists() || ! pz_insconf_table_exists() ) return [ false, 'سطل بازیافت در دسترس نیست.' ];
	$trash_table = pz_insconf_trash_table();
	$eval_table = pz_insconf_table();
	$trash_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$trash_table} WHERE id = %d LIMIT 1", $id ), ARRAY_A );
	if ( ! is_array( $trash_row ) || ! empty( $trash_row['restored_at'] ) ) return [ false, 'این پاسخ در سطل پیدا نشد.' ];
	$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$eval_table} WHERE nid = %s LIMIT 1", (string) $trash_row['nid'] ) );
	if ( $exists ) return [ false, 'برای این کد ملی پاسخ تازه‌ای ثبت شده؛ ابتدا آن پاسخ را بررسی کنید.' ];
	$data = json_decode( (string) ( $trash_row['row_json'] ?? '' ), true );
	if ( ! is_array( $data ) ) return [ false, 'نسخهٔ ذخیره‌شدهٔ پاسخ خوانا نیست.' ];
	unset( $data['id'] );
	$inserted = $wpdb->insert( $eval_table, $data );
	if ( false === $inserted ) return [ false, 'بازگردانی پاسخ انجام نشد.' ];
	$restored = $wpdb->update( $trash_table, [ 'restored_at' => current_time( 'mysql' ) ], [ 'id' => $id ], [ '%s' ], [ '%d' ] );
	if ( false === $restored ) {
		if ( $wpdb->insert_id ) $wpdb->delete( $eval_table, [ 'id' => (int) $wpdb->insert_id ], [ '%d' ] );
		return [ false, 'ثبت وضعیت بازگردانی ناموفق بود؛ پاسخ در سطل باقی ماند.' ];
	}
	return [ true, 'پاسخ از سطل بازیافت بازگردانده شد.' ];
}

function pz_insconf_trash_rows() {
	global $wpdb;
	if ( ! pz_insconf_trash_table_exists() ) return [];
	$table = pz_insconf_trash_table();
	return (array) $wpdb->get_results( "SELECT * FROM {$table} WHERE restored_at IS NULL ORDER BY deleted_at DESC, id DESC LIMIT 200", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
}

function pz_insconf_trash_count() {
	global $wpdb;
	if ( ! pz_insconf_trash_table_exists() ) return 0;
	$table = pz_insconf_trash_table();
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE restored_at IS NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/** ذخیرهٔ پاسخ؛ یک رکورد نهایی برای هر شناسه، بدون بازنویسی پاسخ قبلی. */
function pz_insconf_insert_answer( $identity, $answers ) {
	global $wpdb;
	if ( ! pz_insconf_table_exists() ) return false;
	$data = [
		'nid'       => $identity['nid'],
		'full_name' => $identity['full_name'],
		'province'  => $identity['province'],
		'position'  => $identity['position'],
		'ip'        => function_exists( 'pz_car_ip' ) ? pz_car_ip() : '',
	];
	$formats = [ '%s', '%s', '%s', '%s', '%s' ];
	$data['survey_version'] = 2; $formats[] = '%d';
	for ( $i = 1; $i <= 17; $i++ ) {
		$data[ 'v2_q' . $i ] = (int) $answers[ 'q' . $i ];
		$formats[] = '%d';
	}
	foreach ( [ 'v2_q18', 'v2_q19', 'v2_q21' ] as $key ) { $data[ $key ] = $answers[ $key ]; $formats[] = '%s'; }
	$data['v2_q20'] = (int) $answers['q20']; $formats[] = '%d';
	/* Historical q1..q19 columns are kept untouched for old records. */
	$data['created_at'] = current_time( 'mysql' ); $formats[] = '%s';
	$table = pz_insconf_table();
	$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE nid = %s LIMIT 1", $identity['nid'] ) );
	if ( $existing ) {
		$update = array_diff_key( $data, array_flip( [ 'nid', 'full_name', 'province', 'position', 'created_at' ] ) );
		$update_formats = array_slice( $formats, 4, count( $formats ) - 5 );
		$result = $wpdb->update( $table, $update, [ 'id' => (int) $existing ], $update_formats, [ '%d' ] );
		return false !== $result;
	}
	$result = $wpdb->insert( $table, $data, $formats );
	return $result === 1;
}

/** پردازش نهایی پیش از رندر قالب؛ هیچ ارسال فرم از مرورگر مستقیماً به جدول نمی‌رسد. */
function pz_insconf_handle_submit() {
	if ( empty( $_POST['pz_insconf_save'] ) ) return;
	$nid = function_exists( 'pz_car_current_nid' ) ? pz_insconf_clean_nid( pz_car_current_nid() ) : '';
	if ( $nid === '' || ! pz_insconf_current_can_participate() ) return;
	if ( ! wp_verify_nonce( $_POST['pz_insconf_nonce'] ?? '', 'pz_insconf_save' ) ) {
		$GLOBALS['pz_insconf_error'] = 'فرم منقضی شده است؛ صفحه را تازه کنید و دوباره تلاش کنید.';
		return;
	}
	if ( pz_insconf_has_answered( $nid ) ) {
		wp_safe_redirect( add_query_arg( [ 'insconf' => '1', 'done' => '1' ], pz_car_page_url() ) );
		exit;
	}

	$raw = wp_unslash( $_POST );
	$answers = [];
	$errors = [];
	for ( $i = 1; $i <= 17; $i++ ) {
		$key = 'q' . $i;
		$value = isset( $raw[ 'v2_' . $key ] ) ? absint( $raw[ 'v2_' . $key ] ) : 0;
		if ( $value < 1 || $value > 5 ) $errors[] = 'برای هر ۱۷ مورد ارزیابی، یک امتیاز از ۱ تا ۵ انتخاب کنید.';
		$answers[ $key ] = $value;
		$answers[ 'v2_' . $key ] = $value;
	}
	foreach ( [ 18, 19, 21 ] as $i ) {
		$key = 'v2_q' . $i;
		$answers[ $key ] = sanitize_textarea_field( (string) ( $raw[ $key ] ?? '' ) );
		if ( function_exists( 'mb_substr' ) ) $answers[ $key ] = mb_substr( $answers[ $key ], 0, 2000, 'UTF-8' );
		else $answers[ $key ] = substr( $answers[ $key ], 0, 6000 );
	}
	$q20 = absint( $raw['v2_q20'] ?? 0 );
	if ( ! in_array( $q20, [ 1, 2, 3 ], true ) ) $errors[] = 'برای پرسش تداوم همایش، یکی از گزینه‌های بلی، خیر یا تاحدودی را انتخاب کنید.';
	$answers['q20'] = $q20;


	if ( $errors ) {
		$GLOBALS['pz_insconf_error'] = implode( ' ', array_unique( $errors ) );
		$GLOBALS['pz_insconf_old'] = $answers;
		return;
	}

	$identity = pz_insconf_identity( $nid );
	if ( $identity['full_name'] === '' ) {
		$GLOBALS['pz_insconf_error'] = 'مشخصات حساب شما برای ثبت پاسخ کامل نیست.';
		$GLOBALS['pz_insconf_old'] = $answers;
		return;
	}
	if ( ! pz_insconf_insert_answer( $identity, $answers ) ) {
		/* UNIQUE(nid) سد نهایی جلوگیری از ثبت دو پاسخ است. */
		$GLOBALS['pz_insconf_error'] = pz_insconf_has_answered( $nid )
			? 'پاسخ شما قبلاً ثبت شده است.' : 'ذخیرهٔ پاسخ انجام نشد؛ لطفاً یک بار دیگر تلاش کنید.';
		return;
	}
	wp_safe_redirect( add_query_arg( [ 'insconf' => '1', 'done' => '1' ], pz_car_page_url() ) );
	exit;
}
add_action( 'init', 'pz_insconf_handle_submit', 30 );
