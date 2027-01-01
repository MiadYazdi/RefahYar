<?php
/**
 * 🗑 حذف تکیِ مدارک — نسخه ۳.۷۰.۰
 *
 * متن کارفرما:
 *   «وقتی ویرایش داره بشه مدارک هم حذف کرد یعنی قابلیت حذف مدارک هم
 *    تکی تکی بزار، یعنی بغل دکمه چرخش برای عکس قابلیت حذف عکس هم بزار
 *    و تمام تنظیمات رو در پیشخوان وردپرس بخش خودرو برای ادمین سایت هم
 *    بزار و اینکه یادت باشه دسترسی خانم فلاح بسته باشه فقط بتونه ببینه»
 *
 * 🛟 نکتهٔ ایمنی مهم:
 *   فایل **پاک نمی‌شود**، بلکه به پوشهٔ «سطل» منتقل می‌شود:
 *       wp-content/uploads/pz-car/deleted/
 *   نام فایل با تاریخ و کد ملی ذخیره می‌شود، پس اگر اشتباهی حذف شد
 *   از cPanel قابل برگرداندن است. ردیف دیتابیس حذف می‌شود تا کارمند
 *   بتواند دوباره بارگذاری کند و شمارش مدارک درست بماند.
 *   پوشهٔ والد با .htaccess محافظت شده، پس سطل هم از بیرون قابل دیدن نیست.
 *
 * 🔒 دسترسی:
 *   · کارتابل HR  → فقط اگر pz_hr_car_can('delete') درست باشد
 *                    (یعنی «فقط مشاهده‌گر» مثل خانم فلاح هرگز)
 *   · پیشخوان     → فقط manage_options + nonce
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/**
 * پوشهٔ سطل مدارک حذف‌شده
 *
 * @return string مسیر کامل (بدون اسلش پایانی)
 */
function pz_car_doc_trash_dir() {

	$dir = pz_car_upload_dir() . '/deleted';

	if ( ! file_exists( $dir ) ) {
		wp_mkdir_p( $dir );
	}

	/* همان محافظت پوشهٔ اصلی — دوباره‌کاریِ عمدی برای اطمینان */
	$ht = $dir . '/.htaccess';
	if ( ! file_exists( $ht ) ) {
		@file_put_contents( $ht, "Order Deny,Allow\nDeny from all\n" );
	}
	$idx = $dir . '/index.html';
	if ( ! file_exists( $idx ) ) {
		@file_put_contents( $idx, '' );
	}

	return $dir;
}


/**
 * حذف یک مدرک از یک پرونده
 *
 * @param int    $reg_id شناسهٔ ثبت‌نام
 * @param string $slot   خانهٔ مدرک (SH1 · SH2 · KMR · KMP · FI)
 * @param string $by     چه کسی حذف کرد (فقط برای گزارش فعالیت)
 *
 * @return array [ ok, why, label, nid, moved ]
 */
function pz_car_doc_delete( $reg_id, $slot, $by = '' ) {

	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_files_cache_clear' ) )  pz_car_files_cache_clear();
	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();

	global $wpdb;

	$reg_id = (int) $reg_id;
	$slot   = strtoupper( sanitize_key( (string) $slot ) );
	$slots  = function_exists( 'pz_car_slots' ) ? pz_car_slots() : [];

	if ( ! isset( $slots[ $slot ] ) ) {
		return [ 'ok' => false, 'why' => 'slot', 'label' => '', 'nid' => '', 'moved' => '' ];
	}

	$label = $slots[ $slot ];

	if ( ! function_exists( 'pz_car_table_exists' ) || ! pz_car_table_exists( 'file' ) ) {
		return [ 'ok' => false, 'why' => 'notable', 'label' => $label, 'nid' => '', 'moved' => '' ];
	}

	$tf = pz_car_table( 'file' );
	$f  = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$tf} WHERE reg_id = %d AND slot = %s", $reg_id, $slot
	) );

	if ( ! $f ) {
		return [ 'ok' => false, 'why' => 'none', 'label' => $label, 'nid' => '', 'moved' => '' ];
	}

	/* کد ملی برای گزارش فعالیت */
	$nid = '';
	if ( pz_car_table_exists( 'reg' ) ) {
		$nid = (string) $wpdb->get_var( $wpdb->prepare(
			'SELECT nid FROM ' . pz_car_table( 'reg' ) . ' WHERE id = %d', $reg_id
		) );
	}

	$path  = pz_car_upload_dir() . '/' . basename( $f->file_path );
	$moved = '';

	if ( file_exists( $path ) ) {

		$trash = pz_car_doc_trash_dir();
		$name  = gmdate( 'Ymd-His' ) . '-' . ( $nid ?: $reg_id ) . '-' . $slot
			. '-' . basename( $f->file_path );
		$dest  = $trash . '/' . $name;

		/* اگر انتقال ممکن نشد، ردیف دیتابیس را هم دست نمی‌زنیم —
		   نباید پرونده‌ای بماند که فایلش هست ولی رکوردش نیست. */
		if ( @rename( $path, $dest ) ) {
			$moved = $name;
		} elseif ( @copy( $path, $dest ) ) {
			@unlink( $path );
			$moved = $name;
		} else {
			return [ 'ok' => false, 'why' => 'move', 'label' => $label, 'nid' => $nid, 'moved' => '' ];
		}
	}
	/* اگر فایل فیزیکی نبود (رکورد یتیم)، فقط رکورد پاک می‌شود */

	$wpdb->delete( $tf, [ 'id' => (int) $f->id ], [ '%d' ] );

	if ( function_exists( 'pz_car_log' ) ) {
		pz_car_log(
			'doc_delete',
			sprintf( '%s حذف شد%s%s', $label,
				$by ? ' — توسط ' . $by : '',
				$moved ? ' — سطل: ' . $moved : ' — فایل روی دیسک نبود' ),
			$nid
		);
	}

	return [ 'ok' => true, 'why' => '', 'label' => $label, 'nid' => $nid, 'moved' => $moved ];
}


/**
 * متن فارسی دلیل ناموفق بودن حذف
 */
function pz_car_doc_del_reason( $why ) {

	$map = [
		'slot'    => 'این نوع مدرک تعریف نشده است.',
		'notable' => 'جدول مدارک در دسترس نیست.',
		'none'    => 'برای این خانه مدرکی بارگذاری نشده بود.',
		'move'    => 'انتقال فایل به سطل ممکن نشد (دسترسی نوشتن روی پوشهٔ بارگذاری‌ها را بررسی کنید).',
		'nonce'   => 'نشانی منقضی شده. صفحه را تازه کنید.',
		'perm'    => 'شما اجازهٔ این کار را ندارید.',
	];

	return $map[ $why ] ?? 'حذف مدرک انجام نشد.';
}


/* ═══════════════════════════════════════════════════
 *  پیشخوان وردپرس — حذف و چرخاندن مدرک
 *
 *  خواستهٔ کارفرما: «تمام تنظیمات رو در پیشخوان وردپرس
 *  بخش خودرو برای ادمین سایت هم بزار».
 * ═══════════════════════════════════════════════════ */

/** بازگشت به صفحهٔ مدارک همان نفر در پیشخوان */
function pz_car_admin_docs_url( $reg_id, $args = [] ) {
	return add_query_arg( array_merge( [
		'page'    => 'pz-car',
		'pz_docs' => (int) $reg_id,
	], $args ), admin_url( 'admin.php' ) );
}

add_action( 'admin_post_pz_car_doc_del', function () {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.', 'خطا', [ 'response' => 403 ] );
	}

	$id   = absint( $_POST['id'] ?? 0 );
	$slot = strtoupper( sanitize_key( wp_unslash( $_POST['slot'] ?? '' ) ) );

	check_admin_referer( 'pz_car_doc_del_' . $id . $slot );

	$user = wp_get_current_user();
	$res  = pz_car_doc_delete( $id, $slot, 'مدیر وردپرس ' . ( $user->display_name ?: $user->user_login ) );

	wp_safe_redirect( pz_car_admin_docs_url( $id, [
		'pz_dd' => $res['ok'] ? 'ok' : $res['why'],
	] ) );
	exit;
} );

add_action( 'admin_post_pz_car_doc_rot', function () {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.', 'خطا', [ 'response' => 403 ] );
	}

	$id   = absint( $_GET['id'] ?? 0 );
	$slot = strtoupper( sanitize_key( wp_unslash( $_GET['slot'] ?? '' ) ) );
	$dir  = ( ( $_GET['dir'] ?? '' ) === 'l' ) ? 'l' : 'r';

	check_admin_referer( 'pz_car_doc_rot_' . $id . $slot );

	$out   = 'nofile';
	$files = pz_car_files( $id );

	if ( ! empty( $files[ $slot ] ) && function_exists( 'pz_car_img_rotate_file' ) ) {

		$row  = $files[ $slot ];
		$path = pz_car_upload_dir() . '/' . basename( $row->file_path );
		$res  = pz_car_img_rotate_file( $path, $row->mime, $dir );

		if ( $res['ok'] ) {
			clearstatcache( true, $path );
			global $wpdb;
			$wpdb->update( pz_car_table( 'file' ),
				[ 'size_kb' => (int) ceil( filesize( $path ) / 1024 ) ],
				[ 'id' => (int) $row->id ], [ '%d' ], [ '%d' ] );

			if ( function_exists( 'pz_car_log' ) ) {
				pz_car_log( 'rotate', $slot . ' را مدیر وردپرس چرخاند (' . $dir . ')', '' );
			}
			$out = 'ok';
		} else {
			$out = $res['why'];
		}
	}

	wp_safe_redirect( pz_car_admin_docs_url( $id, [ 'pz_dr' => $out ] ) );
	exit;
} );
