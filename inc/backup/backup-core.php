<?php
/**
 * 💾 پشتیبان‌گیری خودکار از کل دیتابیس وردپرس — نسخه ۶.۰.۰
 *
 * خواستهٔ کارفرما: «پشتیبان‌گیری؟ کل دیتابیس وردپرس.»
 *
 * نقشه (همان که تأیید شد):
 *   • هفتگی خودکار + دکمهٔ دستی
 *   • فایل .sql.gz در پوشهٔ قفل‌شده با .htaccess (از وب قابل دیدن نیست)
 *   • فقط ۸ نسخهٔ آخر می‌ماند؛ قدیمی‌ها خودکار پاک می‌شوند
 *   • نمایش در /hr/?view=status + هشدار قرمز اگر بیش از ۱۰ روز گذشته باشد
 *
 * 🔴 درس‌ها
 *   ۱۲۳ require ABSPATH . 'wp-admin/includes/...' شرطی باشد
 *   ۱۰۳ ساخت پوشه در مسیر front-end هم لازم است (init نه admin_init)
 *
 * @package RefahYar
 * @since   6.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'PZ_BK_KEEP',  8 );    // چند نسخه نگه داریم
define( 'PZ_BK_WARN',  10 );   // چند روز بی‌پشتیبان = هشدار قرمز
define( 'PZ_BK_HOOK',  'pz_bk_weekly' );


/* ═══════════════════════════════════════════════════
 *  ۱) پوشهٔ قفل‌شده
 * ═══════════════════════════════════════════════════ */

/** مسیر پوشهٔ پشتیبان‌ها (ساخته‌شده و قفل‌شده) */
function pz_bk_dir() {

	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'pz-backups';

	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}

	/* قفل وب — هم Apache قدیم، هم Apache ۲.۴ */
	$ht = $dir . '/.htaccess';
	if ( is_dir( $dir ) && ! file_exists( $ht ) ) {
		@file_put_contents( $ht,
			"Options -Indexes\n" .
			"<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n" .
			"<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n"
		);
	}
	$idx = $dir . '/index.html';
	if ( is_dir( $dir ) && ! file_exists( $idx ) ) {
		@file_put_contents( $idx, '<!-- سکوت طلاست -->' );
	}

	return $dir;
}

/** آیا پوشه واقعاً ساخته و قابل نوشتن است؟ */
function pz_bk_dir_ok() {
	$d = pz_bk_dir();
	return is_dir( $d ) && is_writable( $d );
}


/* ═══════════════════════════════════════════════════
 *  ۲) تنظیم‌ها
 * ═══════════════════════════════════════════════════ */

function pz_bk_on() {
	return (int) get_option( 'pz_bk_on', 1 ) === 1;
}

function pz_bk_set_on( $v ) {
	update_option( 'pz_bk_on', $v ? 1 : 0 );
	pz_bk_sync_cron();
}

/** آخرین اجرا: [ 'ts' => , 'file' => , 'size' => , 'ok' => , 'msg' => , 'by' => ] */
function pz_bk_last() {
	$d = get_option( 'pz_bk_last', [] );
	return is_array( $d ) ? $d : [];
}

/** چند روز از آخرین پشتیبان گذشته؟ (null یعنی هرگز) */
function pz_bk_age_days() {
	$l = pz_bk_last();
	if ( empty( $l['ts'] ) || empty( $l['ok'] ) ) return null;
	return (int) floor( ( time() - (int) $l['ts'] ) / DAY_IN_SECONDS );
}

/** وضعیت برای صفحهٔ سلامت: ok | warn | bad */
function pz_bk_state() {
	if ( ! pz_bk_on() )      return 'off';
	$age = pz_bk_age_days();
	if ( $age === null )     return 'bad';
	if ( $age > PZ_BK_WARN ) return 'bad';
	if ( $age > 7 )          return 'warn';
	return 'ok';
}


/* ═══════════════════════════════════════════════════
 *  ۳) فهرست فایل‌ها و نگه‌داری ۸ تای آخر
 * ═══════════════════════════════════════════════════ */

/** فهرست پشتیبان‌ها، تازه‌ترین اول */
function pz_bk_files() {

	$dir  = pz_bk_dir();
	$out  = [];
	$list = is_dir( $dir ) ? (array) glob( $dir . '/pz-db-*.sql.gz' ) : [];

	foreach ( $list as $f ) {
		if ( ! is_file( $f ) ) continue;
		$out[] = [
			'name' => basename( $f ),
			'path' => $f,
			'size' => (int) filesize( $f ),
			'ts'   => (int) filemtime( $f ),
		];
	}

	usort( $out, function ( $a, $b ) { return $b['ts'] <=> $a['ts']; } );

	return $out;
}

/** پاک کردن کهنه‌ها — فقط PZ_BK_KEEP تای آخر می‌ماند */
function pz_bk_prune( $keep = PZ_BK_KEEP ) {

	$files = pz_bk_files();
	$n     = 0;

	foreach ( array_slice( $files, max( 0, (int) $keep ) ) as $f ) {
		if ( @unlink( $f['path'] ) ) $n++;
	}

	return $n;
}

/** اندازهٔ خوانا */
function pz_bk_size_fa( $bytes ) {

	$bytes = (int) $bytes;
	$fa    = function ( $s ) {
		return function_exists( 'pz_sv_fa_num' ) ? pz_sv_fa_num( $s ) : $s;
	};

	if ( $bytes >= 1048576 ) return $fa( number_format( $bytes / 1048576, 1 ) ) . ' مگابایت';
	if ( $bytes >= 1024 )    return $fa( number_format( $bytes / 1024, 0 ) ) . ' کیلوبایت';
	return $fa( (string) $bytes ) . ' بایت';
}


/* ═══════════════════════════════════════════════════
 *  ۴) گرفتن پشتیبان
 * ═══════════════════════════════════════════════════ */

/**
 * نام فایل تازه (با رشتهٔ تصادفی تا کسی نشانی را حدس نزند)
 */
function pz_bk_new_name() {
	return 'pz-db-' . gmdate( 'Y-m-d-His', current_time( 'timestamp' ) )
		. '-' . wp_generate_password( 8, false, false ) . '.sql.gz';
}

/**
 * ساخت متن SQL از کل دیتابیس با $wpdb (بدون نیاز به mysqldump)
 *
 * @param  callable|null $write تابعی که هر تکه را می‌نویسد
 * @return array [ ok, rows, tables, msg ]
 */
function pz_bk_dump_sql( $write ) {

	global $wpdb;

	$tables = $wpdb->get_col( 'SHOW TABLES' );

	if ( ! $tables ) {
		return [ 'ok' => false, 'rows' => 0, 'tables' => 0,
		         'msg' => 'هیچ جدولی خوانده نشد (SHOW TABLES خالی بود).' ];
	}

	$rows_all = 0;

	$write( "-- پشتیبان دیتابیس وردپرس — قالب رفاه‌یار\n" );
	$write( '-- تاریخ: ' . gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) ) . "\n" );
	$write( '-- پایگاه: ' . DB_NAME . "\n" );
	$write( "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n" );

	foreach ( $tables as $t ) {

		$create = $wpdb->get_row( 'SHOW CREATE TABLE `' . str_replace( '`', '', $t ) . '`', ARRAY_N );

		$write( "\n-- ───── جدول $t ─────\n" );
		$write( "DROP TABLE IF EXISTS `$t`;\n" );
		if ( ! empty( $create[1] ) ) $write( $create[1] . ";\n" );

		$offset = 0;
		$step   = 500;

		while ( true ) {

			$rows = $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM `$t` LIMIT %d OFFSET %d", $step, $offset ),
				ARRAY_A
			);

			if ( ! $rows ) break;

			foreach ( $rows as $r ) {
				$vals = [];
				foreach ( $r as $v ) {
					if ( $v === null ) { $vals[] = 'NULL'; continue; }
					$vals[] = "'" . esc_sql( (string) $v ) . "'";
				}
				$write( "INSERT INTO `$t` VALUES (" . implode( ',', $vals ) . ");\n" );
				$rows_all++;
			}

			$offset += $step;
			if ( count( $rows ) < $step ) break;
		}
	}

	$write( "\nSET FOREIGN_KEY_CHECKS=1;\n-- پایان\n" );

	return [ 'ok' => true, 'rows' => $rows_all, 'tables' => count( $tables ), 'msg' => '' ];
}

/**
 * گرفتن یک پشتیبان کامل
 *
 * @param  string $by 'cron' یا 'dastī'
 * @return array  [ ok, msg, file, size ]
 */
function pz_bk_run( $by = 'cron' ) {

	if ( ! pz_bk_dir_ok() ) {
		$res = [ 'ok' => false, 'msg' => 'پوشهٔ پشتیبان ساخته نشد یا قابل نوشتن نیست.',
		         'file' => '', 'size' => 0 ];
		pz_bk_remember( $res, $by );
		return $res;
	}

	@set_time_limit( 300 );

	$name = pz_bk_new_name();
	$path = trailingslashit( pz_bk_dir() ) . $name;

	$gz = function_exists( 'gzopen' ) ? @gzopen( $path, 'wb9' ) : false;

	if ( ! $gz ) {
		$res = [ 'ok' => false, 'msg' => 'باز کردن فایل فشرده ممکن نشد (افزونهٔ zlib نیست؟).',
		         'file' => '', 'size' => 0 ];
		pz_bk_remember( $res, $by );
		return $res;
	}

	$dump = pz_bk_dump_sql( function ( $chunk ) use ( $gz ) { gzwrite( $gz, $chunk ); } );

	gzclose( $gz );

	if ( empty( $dump['ok'] ) ) {
		@unlink( $path );
		$res = [ 'ok' => false, 'msg' => $dump['msg'], 'file' => '', 'size' => 0 ];
		pz_bk_remember( $res, $by );
		return $res;
	}

	$size = (int) @filesize( $path );

	$res = [
		'ok'     => true,
		'msg'    => sprintf( '%d جدول · %d ردیف', (int) $dump['tables'], (int) $dump['rows'] ),
		'file'   => $name,
		'size'   => $size,
		'tables' => (int) $dump['tables'],
		'rows'   => (int) $dump['rows'],
	];

	pz_bk_remember( $res, $by );
	pz_bk_prune();

	return $res;
}

/** ثبت نتیجهٔ آخرین اجرا + دفترچهٔ ۱۰ اجرای اخیر */
function pz_bk_remember( $res, $by ) {

	$row = [
		'ts'   => time(),
		'ok'   => ! empty( $res['ok'] ) ? 1 : 0,
		'msg'  => (string) ( $res['msg'] ?? '' ),
		'file' => (string) ( $res['file'] ?? '' ),
		'size' => (int) ( $res['size'] ?? 0 ),
		'by'   => $by === 'manual' ? 'manual' : 'cron',
	];

	update_option( 'pz_bk_last', $row, false );

	$log = get_option( 'pz_bk_log', [] );
	if ( ! is_array( $log ) ) $log = [];
	array_unshift( $log, $row );
	update_option( 'pz_bk_log', array_slice( $log, 0, 10 ), false );
}


/* ═══════════════════════════════════════════════════
 *  ۵) زمان‌بندی هفتگی
 * ═══════════════════════════════════════════════════ */

function pz_bk_sync_cron() {

	$next = wp_next_scheduled( PZ_BK_HOOK );

	if ( pz_bk_on() ) {
		if ( ! $next ) wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', PZ_BK_HOOK );
	} elseif ( $next ) {
		wp_unschedule_event( $next, PZ_BK_HOOK );
	}
}

/* وردپرس به‌خودی‌خود بازهٔ «هفتگی» ندارد */
add_filter( 'cron_schedules', function ( $s ) {           // phpcs:ignore WordPress.WP.CronInterval
	if ( empty( $s['weekly'] ) ) {
		$s['weekly'] = [ 'interval' => WEEK_IN_SECONDS, 'display' => 'هفتگی' ];
	}
	return $s;
} );

add_action( PZ_BK_HOOK, function () { pz_bk_run( 'cron' ); } );

/* 🔴 درس ۱۰۳ — روی init (نه admin_init) تا در مسیر front-end هم برقرار شود */
add_action( 'init', function () {
	pz_bk_sync_cron();
}, 20 );
