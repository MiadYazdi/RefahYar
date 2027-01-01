<?php
/**
 * 🗑♻️ سطل بازیافت ثبت‌نام خودرو — نسخه ۳.۹۶.۰
 *
 * خواستهٔ کارفرما:
 *   «حذف اشتباهی دیگر فاجعه نباشد» — پس از این، حذف یک ثبت‌نام
 *   مثل انداختن در سطل زباله است، نه آتش زدن.
 *
 * ┌─ پیش از این چه می‌شد؟ ──────────────────────────────┐
 * │ دکمهٔ «حذف» → ردیف پرونده DELETE · ردیف مدارک DELETE  │
 * │               · فایل‌های عکس unlink (نابود)           │
 * │ نتیجه: هیچ راهی برای برگرداندن نبود.                 │
 * └──────────────────────────────────────────────────────┘
 *
 * ┌─ حالا چه می‌شود؟ ───────────────────────────────────┐
 * │ ۱ یک «عکس کامل» از پرونده و فهرست مدارکش به‌صورت     │
 * │   JSON در جدول سطل ذخیره می‌شود                      │
 * │ ۲ فایل‌های عکس **پاک نمی‌شوند**؛ به پوشهٔ سطل          │
 * │   (uploads/pz-car/deleted) منتقل می‌شوند              │
 * │ ۳ تا ۳۰ روز دکمهٔ «برگرداندن» کنارش هست               │
 * │ ۴ بعد از ۳۰ روز خودکار و برای همیشه پاک می‌شود        │
 * └──────────────────────────────────────────────────────┘
 *
 * 🔒 جدول سطل همان مدارک حساس را نگه می‌دارد، پس:
 *   · فقط کسی که اجازهٔ حذف دارد، سطل را می‌بیند
 *   · پوشهٔ سطل با .htaccess از اینترنت بسته است
 *
 * @package RefahYar
 * @since   3.96.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** چند روز نگه داشته شود */
define( 'PZ_CAR_TRASH_DAYS', 30 );


/* ═══════════════════════════════════════════════════
 *  ۱) جدول سطل
 * ═══════════════════════════════════════════════════ */

/** نام جدول */
function pz_car_trash_table() {
	global $wpdb;
	return $wpdb->prefix . 'pz_car_trash';
}

/**
 * آیا جدول ساخته شده؟
 *
 * 🐛 نسخه ۳.۹۶.۰ — پاسخ در حافظهٔ موقت می‌ماند تا در یک درخواست
 * ده‌بار از دیتابیس نپرسیم. ولی اگر وسط همان درخواست جدول ساخته
 * شود، پاسخِ کهنه («نیست») می‌ماند و بقیهٔ کارها خراب می‌شود —
 * در آزمون زنده همین اتفاق افتاد: جدول ساخته شد ولی شمارنده صفر
 * ماند. پس بعد از ساخت، حافظه پاک می‌شود.
 */
function pz_car_trash_table_exists( $fresh = false ) {
	global $wpdb;
	static $yes = null;
	if ( $fresh ) $yes = null;
	if ( $yes !== null ) return $yes;
	$t   = pz_car_trash_table();
	$yes = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) );
	return $yes;
}

/**
 * ساخت جدول — با همان روش بقیهٔ سامانه (dbDelta)
 *
 * 🔴 چرا جدول جدا و نه ستون در جدول اصلی؟
 *   چون ردیفِ حذف‌شده نباید در هیچ پرس‌وجوی دیگری دیده شود.
 *   اگر «علامت حذف» می‌گذاشتیم، باید همهٔ ۴۰ پرس‌وجوی موجود
 *   را عوض می‌کردیم و یک فراموشی = نشت داده.
 */
function pz_car_trash_install() {

	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$t = pz_car_trash_table();
	$c = $wpdb->get_charset_collate();

	dbDelta( "CREATE TABLE {$t} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		nid         VARCHAR(10)  NOT NULL DEFAULT '',
		full_name   VARCHAR(160) NOT NULL DEFAULT '',
		reg_json    LONGTEXT     NULL,
		files_json  LONGTEXT     NULL,
		n_files     INT          NOT NULL DEFAULT 0,
		deleted_by  VARCHAR(160) NOT NULL DEFAULT '',
		deleted_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		restored_at DATETIME     NULL,
		PRIMARY KEY (id),
		KEY idx_nid (nid),
		KEY idx_time (deleted_at)
	) {$c};" );
}

/** اگر جدول نبود، بساز (یک‌بار در هر درخواست) */
function pz_car_trash_ready() {
	if ( pz_car_trash_table_exists() ) return true;
	pz_car_trash_install();
	/* حافظهٔ «جدول هست؟» را تازه کن، وگرنه تا پایان همین درخواست
	   همه فکر می‌کنند جدول نیست. */
	return pz_car_trash_table_exists( true );
}


/* ═══════════════════════════════════════════════════
 *  ۲) انداختن در سطل (پیش از حذف)
 * ═══════════════════════════════════════════════════ */

/**
 * عکس کامل پرونده را بگیر و فایل‌هایش را به سطل ببر
 *
 * این تابع **پیش از** پاک شدن ردیف‌ها صدا زده می‌شود.
 *
 * @param  object $reg   ردیف پرونده
 * @param  array  $files ردیف‌های مدارک
 * @param  string $by    چه کسی حذف می‌کند
 * @return int شناسهٔ ردیف سطل (۰ یعنی نشد)
 */
function pz_car_trash_put( $reg, $files, $by = '' ) {

	global $wpdb;

	if ( ! $reg || ! pz_car_trash_ready() ) return 0;

	$trash_dir = function_exists( 'pz_car_doc_trash_dir' )
		? pz_car_doc_trash_dir() : '';
	$up_dir    = pz_car_upload_dir();

	$saved = [];
	$stamp = gmdate( 'Ymd-His' );

	foreach ( (array) $files as $f ) {

		$row = (array) $f;
		$src = $up_dir . '/' . basename( (string) ( $row['file_path'] ?? '' ) );

		$row['_trash_name'] = '';

		if ( $trash_dir && ( $row['file_path'] ?? '' ) !== '' && file_exists( $src ) ) {

			$name = $stamp . '-reg' . (int) $reg->id . '-'
				. basename( (string) $row['file_path'] );
			$dest = $trash_dir . '/' . $name;

			/* 🔴 فایل پاک نمی‌شود، فقط جابه‌جا می‌شود */
			if ( @rename( $src, $dest ) ) {
				$row['_trash_name'] = $name;
			} elseif ( @copy( $src, $dest ) ) {
				@unlink( $src );
				$row['_trash_name'] = $name;
			}
		}

		$saved[] = $row;
	}

	$wpdb->insert( pz_car_trash_table(), [
		'nid'        => (string) $reg->nid,
		'full_name'  => trim( (string) $reg->first_name . ' ' . (string) $reg->last_name ),
		'reg_json'   => wp_json_encode( (array) $reg ),
		'files_json' => wp_json_encode( $saved ),
		'n_files'    => count( $saved ),
		'deleted_by' => mb_substr( (string) $by, 0, 160 ),
		'deleted_at' => current_time( 'mysql' ),
	], [ '%s', '%s', '%s', '%s', '%d', '%s', '%s' ] );

	return (int) $wpdb->insert_id;
}


/* ═══════════════════════════════════════════════════
 *  ۳) برگرداندن
 * ═══════════════════════════════════════════════════ */

/**
 * برگرداندن یک پرونده از سطل
 *
 * @param  int $id شناسهٔ ردیف سطل
 * @return array [ ok(bool), msg(string) ]
 */
function pz_car_trash_restore( $id ) {

	global $wpdb;

	$id = (int) $id;
	if ( ! $id || ! pz_car_trash_table_exists() ) {
		return [ false, 'سطل در دسترس نیست.' ];
	}

	$t   = pz_car_trash_table();
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ), ARRAY_A );

	if ( ! $row )                       return [ false, 'این مورد در سطل نیست.' ];
	if ( ! empty( $row['restored_at'] ) ) return [ false, 'این پرونده قبلاً برگردانده شده است.' ];

	$reg = json_decode( (string) $row['reg_json'], true );
	if ( ! is_array( $reg ) || empty( $reg['nid'] ) ) {
		return [ false, 'دادهٔ ذخیره‌شده خوانا نیست.' ];
	}

	$tr = pz_car_table( 'reg' );

	/* 🔴 اگر همان شخص دوباره ثبت‌نام کرده، روی کار تازه‌اش نمی‌نویسیم */
	$busy = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$tr} WHERE nid = %s", $reg['nid']
	) );
	if ( $busy ) {
		return [ false, 'این شخص الان پروندهٔ فعال دارد؛ اول آن را حذف کنید بعد برگردانید.' ];
	}

	/* ── ۱) خود پرونده ── */
	$old_id = (int) ( $reg['id'] ?? 0 );
	unset( $reg['id'] );
	$wpdb->insert( $tr, $reg );
	$new_id = (int) $wpdb->insert_id;

	if ( ! $new_id ) return [ false, 'برگرداندن پرونده ممکن نشد.' ];

	/* ── ۲) مدارک ── */
	$files = json_decode( (string) $row['files_json'], true );
	$back  = 0;

	$trash_dir = function_exists( 'pz_car_doc_trash_dir' ) ? pz_car_doc_trash_dir() : '';
	$up_dir    = pz_car_upload_dir();
	$tf        = pz_car_table( 'file' );

	foreach ( (array) $files as $f ) {

		$name = (string) ( $f['_trash_name'] ?? '' );
		unset( $f['_trash_name'], $f['id'] );
		$f['reg_id'] = $new_id;

		/* فایل فیزیکی از سطل برگردد سر جایش */
		if ( $name && $trash_dir ) {
			$src  = $trash_dir . '/' . $name;
			$dest = $up_dir . '/' . basename( (string) ( $f['file_path'] ?? '' ) );
			if ( file_exists( $src ) ) {
				if ( @rename( $src, $dest ) || @copy( $src, $dest ) ) $back++;
			}
		}

		$wpdb->insert( $tf, $f );
	}

	$wpdb->update( $t, [ 'restored_at' => current_time( 'mysql' ) ], [ 'id' => $id ], [ '%s' ], [ '%d' ] );

	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();
	if ( function_exists( 'pz_car_files_cache_clear' ) )  pz_car_files_cache_clear();

	pz_car_log( 'restore', sprintf(
		'پرونده از سطل برگشت — %d مدرک (پروندهٔ قبلی #%d)', $back, $old_id
	), (string) $reg['nid'] );

	return [ true, sprintf(
		'پروندهٔ %s برگردانده شد — %s مدرک.',
		$row['full_name'] ?: $reg['nid'],
		pz_car_fa_num( $back )
	) ];
}


/* ═══════════════════════════════════════════════════
 *  ۴) پاک‌سازی خودکار بعد از ۳۰ روز
 * ═══════════════════════════════════════════════════ */

/**
 * موارد کهنه را برای همیشه پاک کن
 *
 * یک‌بار در روز اجرا می‌شود (نه در هر درخواست).
 *
 * @return int چند مورد پاک شد
 */
function pz_car_trash_purge() {

	global $wpdb;

	if ( ! pz_car_trash_table_exists() ) return 0;

	$t   = pz_car_trash_table();
	$old = gmdate( 'Y-m-d H:i:s', time() - ( PZ_CAR_TRASH_DAYS * DAY_IN_SECONDS ) );

	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT id, files_json FROM {$t} WHERE deleted_at < %s", $old
	), ARRAY_A );

	if ( ! $rows ) return 0;

	$trash_dir = function_exists( 'pz_car_doc_trash_dir' ) ? pz_car_doc_trash_dir() : '';

	foreach ( $rows as $r ) {
		foreach ( (array) json_decode( (string) $r['files_json'], true ) as $f ) {
			$name = (string) ( $f['_trash_name'] ?? '' );
			if ( $name && $trash_dir && file_exists( $trash_dir . '/' . $name ) ) {
				@unlink( $trash_dir . '/' . $name );
			}
		}
		$wpdb->delete( $t, [ 'id' => (int) $r['id'] ], [ '%d' ] );
	}

	pz_car_log( 'trash_purge', sprintf(
		'%d مورد کهنه‌تر از %d روز برای همیشه پاک شد', count( $rows ), PZ_CAR_TRASH_DAYS
	) );

	return count( $rows );
}

/* روزی یک‌بار */
add_action( 'init', function () {
	if ( ! is_admin() ) return;
	if ( get_transient( 'pz_car_trash_purged' ) ) return;
	set_transient( 'pz_car_trash_purged', 1, DAY_IN_SECONDS );
	pz_car_trash_purge();
}, 99 );


/* ═══════════════════════════════════════════════════
 *  ۵) خواندن فهرست سطل
 * ═══════════════════════════════════════════════════ */

/**
 * موارد قابل برگرداندن
 *
 * @return array
 */
function pz_car_trash_rows() {

	global $wpdb;
	if ( ! pz_car_trash_table_exists() ) return [];

	$t = pz_car_trash_table();
	return (array) $wpdb->get_results(
		"SELECT id, nid, full_name, n_files, deleted_by, deleted_at, restored_at
		   FROM {$t}
		  ORDER BY id DESC
		  LIMIT 200", ARRAY_A
	);
}

/** چند مورد هنوز قابل برگرداندن است؟ */
function pz_car_trash_count() {
	global $wpdb;
	if ( ! pz_car_trash_table_exists() ) return 0;
	$t = pz_car_trash_table();
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE restored_at IS NULL" );
}

/** چند روز از این مورد گذشته؟ */
function pz_car_trash_days_left( $deleted_at ) {
	$t = strtotime( (string) $deleted_at );
	if ( ! $t ) return 0;
	$left = PZ_CAR_TRASH_DAYS - (int) floor( ( time() - $t ) / DAY_IN_SECONDS );
	return max( 0, $left );
}
