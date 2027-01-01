<?php
/* 🐛 کار ۱۳ — نسخه ۳.۳۰.۰ — تیک‌ها با pz_btn_on خوانده می‌شوند.
   با pz_get، مقدارِ false «خراب» تلقی می‌شد و پیش‌فرض (روشن)
   برمی‌گشت؛ یعنی برداشتن تیک در سفارشی‌ساز هیچ اثری نداشت. */
/**
 * ویجت تماس شناور — نسخه ۳.۹.۰
 *
 * جایگزین ساختهٔ خودمان برای ویجت شخص ثالث «ورتا».
 *
 * چرا خودمان نوشتیم؟
 *   ۱ بدون تبلیغ شرکت دیگر روی سایت زیرمجموعهٔ سازمان
 *   ۲ بدون وابستگی به افزونهٔ Code Snippets (ریسک امنیتی)
 *   ۳ فقط ۳ راه ارتباطی مورد نیاز، نه ۱۹ تا
 *   ۴ با رنگ برند خودمان و زیر پوشش تست‌های قالب
 *   ۵ صفر درخواست خارجی
 *
 * سه راه ارتباطی:
 *   📞 تلفن با داخلی   ✉️ ایمیل   💬 پیام آنلاین
 *
 * @package RefahYar
 * @since   3.9.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) جدول پیام‌ها — جدول کاملاً جدید
 *
 *  ⚠️ طبق خواستهٔ کارفرما: «خودش جدول جدید بسازه
 *     استفاده نکن از قبلی»
 *  هیچ‌کدام از ۷ جدول سامانهٔ ارزیابی یا ۳ جدول
 *  نظرسنجی دست نمی‌خورند.
 * ═══════════════════════════════════════════════════ */

/* نسخه ۳ — افزودن موضوع سؤال (نسخه ۳.۱۲.۰) */
define( 'PZ_MSG_DB_VERSION', 3 );

/**
 * چهار موضوع سؤال — نسخه ۳.۱۲.۰
 *
 * کارفرما دسته‌ها را تعیین کرد: مالی · منابع انسانی ·
 * فناوری · رفاهی. عنوان و توضیح رسمی نوشته شد و همه
 * در سفارشی‌ساز قابل تغییر است.
 *
 * @return array کلید => [ برچسب, توضیح, آیکون, رنگ ]
 */
function pz_msg_topics() {

	$list = [
		'finance' => [
			'label' => pz_get( 'pz_cw_tp1' ),
			'desc'  => pz_get( 'pz_cw_tp1d' ),
			'icon'  => '💳',
			'color' => '#2e7fb8',
		],
		'hr' => [
			'label' => pz_get( 'pz_cw_tp2' ),
			'desc'  => pz_get( 'pz_cw_tp2d' ),
			'icon'  => '👥',
			'color' => '#7b5cc4',
		],
		'it' => [
			'label' => pz_get( 'pz_cw_tp3' ),
			'desc'  => pz_get( 'pz_cw_tp3d' ),
			'icon'  => '🖥',
			'color' => '#2e9f8b',
		],
		'welfare' => [
			'label' => pz_get( 'pz_cw_tp4' ),
			'desc'  => pz_get( 'pz_cw_tp4d' ),
			'icon'  => '🎁',
			'color' => '#d1873a',
		],
	];

	/* اگر کاربر عنوان را پاک کرده باشد، آن دسته نمایش داده نمی‌شود */
	foreach ( $list as $k => $v ) {
		if ( trim( (string) $v['label'] ) === '' ) {
			unset( $list[ $k ] );
		}
	}

	return $list;
}

/**
 * برچسب یک موضوع — برای نمایش در پیشخوان
 */
function pz_msg_topic_label( $key ) {
	$all = pz_msg_topics();
	if ( isset( $all[ $key ] ) ) {
		return $all[ $key ]['icon'] . ' ' . $all[ $key ]['label'];
	}
	return '—';
}

/**
 * نام جدول پیام‌ها
 */
function pz_msg_table() {
	global $wpdb;
	return $wpdb->prefix . 'pz_msg';
}

/**
 * نام جدول گفتگو (پاسخ‌های رفت‌وبرگشتی)
 *
 * ⚠️ جدول کاملاً جدید — طبق خواستهٔ کارفرما هیچ جدول قبلی
 * استفاده نمی‌شود.
 */
function pz_msg_reply_table() {
	global $wpdb;
	return $wpdb->prefix . 'pz_msg_reply';
}

/**
 * آیا جدول ساخته شده؟
 */
function pz_msg_table_exists() {
	global $wpdb;
	$tb = pz_msg_table();
	return (bool) $wpdb->get_var(
		$wpdb->prepare( 'SHOW TABLES LIKE %s', $tb )
	);
}

/**
 * ساخت جدول
 */
function pz_msg_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$c  = $wpdb->get_charset_collate();
	$tb = pz_msg_table();

	/* ستون ticket در نسخه ۲ اضافه شد — کد پیگیری کاربر.
	   dbDelta خودش ستون جدید را به جدول موجود اضافه می‌کند
	   و دادهٔ قبلی را حفظ می‌کند. */
	$sql = "CREATE TABLE {$tb} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		ticket      VARCHAR(12)  NOT NULL DEFAULT '',
		topic       VARCHAR(20)  NOT NULL DEFAULT '',
		name        VARCHAR(80)  NOT NULL DEFAULT '',
		phone       VARCHAR(20)  NOT NULL DEFAULT '',
		email       VARCHAR(120) NOT NULL DEFAULT '',
		body        TEXT         NOT NULL,
		reply       TEXT         NULL,
		status      VARCHAR(12)  NOT NULL DEFAULT 'new',
		page_url    VARCHAR(255) NOT NULL DEFAULT '',
		user_ip     VARCHAR(45)  NOT NULL DEFAULT '',
		replied_by  BIGINT UNSIGNED NULL,
		replied_at  DATETIME     NULL,
		last_at     DATETIME     NULL,
		created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY uniq_ticket (ticket),
		KEY idx_status  (status),
		KEY idx_topic   (topic),
		KEY idx_created (created_at)
	) {$c};";

	dbDelta( $sql );

	/* ───── جدول گفتگو ─────
	   هر سطر یک پیام است: از کاربر یا از پشتیبانی. */
	$rt = pz_msg_reply_table();

	$sql2 = "CREATE TABLE {$rt} (
		id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		msg_id     BIGINT UNSIGNED NOT NULL,
		sender     VARCHAR(10)  NOT NULL DEFAULT 'staff',
		body       TEXT         NOT NULL,
		author_id  BIGINT UNSIGNED NULL,
		seen_user  TINYINT(1)   NOT NULL DEFAULT 0,
		created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY idx_msg (msg_id),
		KEY idx_time (created_at)
	) {$c};";

	dbDelta( $sql2 );

	/* پیام‌های قدیمی که کد پیگیری ندارند را کددار می‌کنیم */
	pz_msg_backfill_tickets();

	update_option( 'pz_msg_db_version', PZ_MSG_DB_VERSION );
}

/**
 * ساخت کد پیگیری یکتا
 *
 * قالب: PZ-XXXX  — چهار نویسه از الفبای بدون ابهام.
 * حروف I O و ارقام 0 1 حذف شده‌اند تا کاربر هنگام
 * تایپ اشتباه نکند.
 */
function pz_msg_new_ticket() {
	global $wpdb;

	$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // ۳۲ نویسه
	$tb       = pz_msg_table();

	for ( $try = 0; $try < 25; $try++ ) {

		$code = '';
		for ( $i = 0; $i < 4; $i++ ) {
			$code .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
		}
		$ticket = 'PZ-' . $code;

		$exists = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$tb} WHERE ticket = %s", $ticket )
		);

		if ( ! $exists ) {
			return $ticket;
		}
	}

	/* اگر ۲۵ بار تکراری شد (تقریباً غیرممکن) کد بلندتر */
	return 'PZ-' . strtoupper( substr( md5( uniqid( '', true ) ), 0, 6 ) );
}

/**
 * دادن کد پیگیری به پیام‌های قدیمی
 */
function pz_msg_backfill_tickets() {
	global $wpdb;
	$tb = pz_msg_table();

	$rows = $wpdb->get_col( "SELECT id FROM {$tb} WHERE ticket = '' OR ticket IS NULL LIMIT 500" );
	if ( ! $rows ) return;

	foreach ( $rows as $id ) {
		$wpdb->update( $tb, [ 'ticket' => pz_msg_new_ticket() ], [ 'id' => (int) $id ], [ '%s' ], [ '%d' ] );
	}
}

/* ساخت خودکار جدول هنگام نیاز */
add_action( 'admin_init', function () {
	if ( (int) get_option( 'pz_msg_db_version', 0 ) < PZ_MSG_DB_VERSION ) {
		pz_msg_install();
	}
}, 5 );

add_action( 'after_switch_theme', 'pz_msg_install' );


/* ═══════════════════════════════════════════════════
 *  ۱ب) مهاجرت یک‌باره — خاموش کردن کارت پشتیبانی سامانه
 *
 *  🐛 مشکلی که تست گرفت:
 *  تغییر پیش‌فرض support_show از ۱ به ۰ در hr-settings.php
 *  روی سایتی که قبلاً نصب شده **اثر ندارد** — چون
 *  pz_hr_opt() خط ۴۹۱ می‌گوید: اگر کلید در دیتابیس ذخیره
 *  شده باشد، پیش‌فرض نادیده گرفته می‌شود.
 *
 *  پس باید یک‌بار مقدار ذخیره‌شده را هم عوض کنیم.
 *
 *  ⚠️ فقط یک‌بار اجرا می‌شود و علامت می‌گذارد. اگر کاربر
 *  بعداً خودش دوباره روشن کند، ما دیگر دست نمی‌زنیم.
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_init', function () {

	if ( get_option( 'pz_cw_hr_card_migrated' ) ) return;

	$s = get_option( 'pz_hr_settings', [] );

	if ( is_array( $s ) && array_key_exists( 'support_show', $s ) ) {
		$s['support_show'] = 0;
		update_option( 'pz_hr_settings', $s );
	}

	update_option( 'pz_cw_hr_card_migrated', 1 );
}, 6 );


/* ═══════════════════════════════════════════════════
 *  ۱ج) مهاجرت موقعیت ویجت — باگ ۳۷
 *
 *  اگر نسخهٔ ۳.۹.۰ یا ۳.۹.۱ نصب شده و کاربر یک‌بار
 *  سفارشی‌ساز را ذخیره کرده باشد، مقدار 'top' در
 *  theme_mod ثبت شده و پیش‌فرض جدید bottom کار نمی‌کند.
 *
 *  این مهاجرت فقط یک‌بار اجرا می‌شود.
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_init', function () {

	if ( get_option( 'pz_cw_pos_migrated' ) ) return;

	/* فقط اگر مقدار قدیمی top ذخیره شده باشد */
	if ( get_theme_mod( 'pz_cw_pos', '' ) === 'top' ) {
		set_theme_mod( 'pz_cw_pos', 'bottom' );
	}

	update_option( 'pz_cw_pos_migrated', 1 );
}, 7 );


/* ═══════════════════════════════════════════════════
 *  ۱د) مهاجرت شمارهٔ داخلی — نسخه ۳.۹.۴
 *
 *  خواستهٔ کارفرما: «شماره داخلی رو بردار از سایت».
 *
 *  ⚠️ درس باگ ۳۴ و ۳۷:
 *  تغییر پیش‌فرض در defaults.php روی سایتی که قبلاً نصب شده
 *  و یک‌بار سفارشی‌ساز را ذخیره کرده، **اثری ندارد** — چون
 *  مقدار ۱۷۲ در theme_mod ذخیره شده و اولویت دارد.
 *
 *  پس مقدار ذخیره‌شده را هم یک‌بار پاک می‌کنیم.
 *  اگر بعداً خودتان عددی بنویسید، دیگر دست نمی‌زنیم.
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_init', function () {

	if ( get_option( 'pz_cw_ext_migrated' ) ) return;

	$saved = get_theme_mod( 'pz_cw_ext', '__none__' );

	/* فقط اگر همان مقدار قدیمی ۱۷۲ ذخیره شده باشد */
	if ( in_array( $saved, [ '۱۷۲', '172' ], true ) ) {
		set_theme_mod( 'pz_cw_ext', '' );
	}

	update_option( 'pz_cw_ext_migrated', 1 );
}, 8 );


/* ═══════════════════════════════════════════════════
 *  ۱ز) مهاجرت متن دسته‌ها — نسخه ۳.۱۲.۱
 *
 *  خواستهٔ کارفرما: «اقساط، تسهیلات» و «تور و سفر» از
 *  توضیح دسته‌ها حذف شود.
 *
 *  ⚠️ درس باگ ۳۴ و ۳۷: اگر کاربر یک‌بار سفارشی‌ساز را
 *  ذخیره کرده باشد، متن قدیمی در theme_mod مانده و
 *  پیش‌فرض جدید نادیده گرفته می‌شود.
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_init', function () {

	if ( get_option( 'pz_cw_tpdesc_migrated' ) ) return;

	$map = [
		'pz_cw_tp1d' => [
			'old' => 'اقساط، تسهیلات، صورت‌حساب و پرداخت‌ها',
			'new' => 'صورت‌حساب و پرداخت‌ها',
		],
		'pz_cw_tp4d' => [
			'old' => 'تور و سفر، بیمه تکمیلی، اقامتگاه و ورزش',
			'new' => 'بیمه تکمیلی، اقامتگاه و ورزش',
		],
	];

	foreach ( $map as $key => $m ) {
		/* فقط اگر دقیقاً همان متن قدیمی ذخیره شده باشد.
		   اگر کاربر خودش چیز دیگری نوشته، دست نمی‌زنیم. */
		if ( get_theme_mod( $key, '' ) === $m['old'] ) {
			set_theme_mod( $key, $m['new'] );
		}
	}

	update_option( 'pz_cw_tpdesc_migrated', 1 );
}, 9 );


/* ═══════════════════════════════════════════════════
 *  ۲) شمارش پیام‌های خوانده‌نشده
 * ═══════════════════════════════════════════════════ */

function pz_msg_unread_count() {
	global $wpdb;
	if ( ! pz_msg_table_exists() ) return 0;

	$tb = pz_msg_table();
	return (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$tb} WHERE status = 'new'"
	);
}


/* ═══════════════════════════════════════════════════
 *  ۳) دریافت پیام از کاربر — AJAX
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_msg_send',        'pz_msg_receive' );
add_action( 'wp_ajax_nopriv_pz_msg_send', 'pz_msg_receive' );

function pz_msg_receive() {

	/* ── محافظت ۱: کلید امنیتی ── */
	if ( ! check_ajax_referer( 'pz_msg', 'nonce', false ) ) {
		wp_send_json_error( [ 'msg' => 'صفحه را تازه کنید و دوباره تلاش کنید.' ], 403 );
	}

	/* ── محافظت ۲: ویجت باید روشن باشد ── */
	if ( ! pz_btn_on( 'pz_cw_on' ) || ! pz_btn_on( 'pz_cw_chat_on' ) ) {
		wp_send_json_error( [ 'msg' => 'ارسال پیام موقتاً غیرفعال است.' ], 403 );
	}

	/* ── محافظت ۳: محدودیت ارسال (ضد اسپم) ──
	   هر IP در بازهٔ تعیین‌شده فقط یک پیام. */
	$ip  = pz_msg_ip();
	$key = 'pz_msg_lock_' . md5( $ip );
	$wait = (int) pz_get( 'pz_cw_throttle', 60 );

	if ( $wait > 0 && get_transient( $key ) ) {
		wp_send_json_error( [
			'msg' => sprintf( 'لطفاً %d ثانیه صبر کنید و دوباره بفرستید.', $wait ),
		], 429 );
	}

	/* ── خواندن و پاک‌سازی ورودی ── */
	$name  = sanitize_text_field( wp_unslash( $_POST['name']  ?? '' ) );
	$phone = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
	$email = sanitize_email(      wp_unslash( $_POST['email'] ?? '' ) );
	$body  = sanitize_textarea_field( wp_unslash( $_POST['body'] ?? '' ) );
	$topic = sanitize_key( wp_unslash( $_POST['topic'] ?? '' ) );

	/* ── محافظت ۴: تلهٔ ربات (honeypot) ──
	   فیلد مخفی که فقط ربات‌ها پرش می‌کنند. */
	$trap = sanitize_text_field( wp_unslash( $_POST['website'] ?? '' ) );
	if ( $trap !== '' ) {
		/* وانمود می‌کنیم موفق بود تا ربات دوباره تلاش نکند */
		wp_send_json_success( [ 'msg' => 'پیام شما ثبت شد.' ] );
	}

	/* ── اعتبارسنجی ── */
	$name = trim( $name );
	$body = trim( $body );

	if ( mb_strlen( $name, 'UTF-8' ) < 2 ) {
		wp_send_json_error( [ 'msg' => 'نام خود را بنویسید.', 'field' => 'name' ] );
	}
	if ( mb_strlen( $body, 'UTF-8' ) < 5 ) {
		wp_send_json_error( [ 'msg' => 'پیام شما خیلی کوتاه است.', 'field' => 'body' ] );
	}
	if ( mb_strlen( $body, 'UTF-8' ) > 2000 ) {
		wp_send_json_error( [ 'msg' => 'پیام حداکثر ۲۰۰۰ حرف باشد.', 'field' => 'body' ] );
	}

	/* راه تماس: حداقل یکی از تلفن یا ایمیل */
	$phone = pz_msg_fa_digits( $phone );
	$phone = preg_replace( '/[^0-9+]/', '', $phone );

	if ( $phone === '' && $email === '' ) {
		wp_send_json_error( [
			'msg'   => 'تلفن یا ایمیل بنویسید تا بتوانیم جواب دهیم.',
			'field' => 'phone',
		] );
	}
	if ( $email !== '' && ! is_email( $email ) ) {
		wp_send_json_error( [ 'msg' => 'ایمیل درست نیست.', 'field' => 'email' ] );
	}

	/* ── موضوع سؤال — نسخه ۳.۱۲.۰ ──
	   فقط یکی از دسته‌های تعریف‌شده پذیرفته می‌شود. */
	$topics = pz_msg_topics();
	if ( $topics && ! isset( $topics[ $topic ] ) ) {
		wp_send_json_error( [
			'msg'   => 'لطفاً موضوع سؤال خود را انتخاب کنید.',
			'field' => 'topic',
		] );
	}

	/* ── ذخیره ── */
	global $wpdb;

	if ( ! pz_msg_table_exists() ) {
		pz_msg_install();
	}

	$ticket = pz_msg_new_ticket();
	$now    = current_time( 'mysql' );

	$ok = $wpdb->insert(
		pz_msg_table(),
		[
			'ticket'     => $ticket,
			'topic'      => $topic,
			'name'       => mb_substr( $name, 0, 80, 'UTF-8' ),
			'phone'      => mb_substr( $phone, 0, 20, 'UTF-8' ),
			'email'      => mb_substr( $email, 0, 120, 'UTF-8' ),
			'body'       => $body,
			'status'     => 'new',
			'page_url'   => esc_url_raw( wp_unslash( $_POST['page'] ?? '' ) ),
			'user_ip'    => $ip,
			'last_at'    => $now,
			'created_at' => $now,
		],
		[ '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
	);

	if ( ! $ok ) {
		wp_send_json_error( [ 'msg' => 'ثبت نشد. لطفاً تلفنی تماس بگیرید.' ], 500 );
	}

	if ( $wait > 0 ) {
		set_transient( $key, 1, $wait );
	}

	/* نشست را باز کن تا کاربر بدون کد بتواند برگردد — نسخه ۳.۱۱.۰ */
	if ( pz_btn_on( 'pz_cw_sess_on' ) ) {
		pz_msg_make_session( (int) $wpdb->insert_id, $ticket );
	}

	wp_send_json_success( [
		'msg'    => pz_get( 'pz_cw_thanks' ),
		'ticket' => $ticket,
	] );
}


/* ═══════════════════════════════════════════════════
 *  ۳ب) پیگیری پیام با کد — نسخه ۳.۱۰.۰
 *
 *  کاربر کد پیگیری را وارد می‌کند و گفتگو را می‌بیند.
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_msg_track',        'pz_msg_track' );
add_action( 'wp_ajax_nopriv_pz_msg_track', 'pz_msg_track' );

function pz_msg_track() {

	if ( ! check_ajax_referer( 'pz_msg', 'nonce', false ) ) {
		wp_send_json_error( [ 'msg' => 'صفحه را تازه کنید.' ], 403 );
	}
	if ( ! pz_btn_on( 'pz_cw_on' ) || ! pz_btn_on( 'pz_cw_chat_on' ) ) {
		wp_send_json_error( [ 'msg' => 'پیگیری موقتاً غیرفعال است.' ], 403 );
	}

	/* ── ضد حدس زدن کد ──
	   هر IP در ۱۰ دقیقه حداکثر ۱۵ بار می‌تواند کد امتحان کند. */
	$ip   = pz_msg_ip();
	$gkey = 'pz_msg_try_' . md5( $ip );
	$tries = (int) get_transient( $gkey );

	if ( $tries >= 15 ) {
		wp_send_json_error( [
			'msg' => 'تلاش زیاد. ۱۰ دقیقه بعد دوباره امتحان کنید.',
		], 429 );
	}

	$code = pz_msg_clean_ticket( wp_unslash( $_POST['ticket'] ?? '' ) );

	if ( strlen( $code ) < 6 ) {
		set_transient( $gkey, $tries + 1, 10 * MINUTE_IN_SECONDS );
		wp_send_json_error( [ 'msg' => 'کد پیگیری درست نیست.' ] );
	}

	global $wpdb;
	$tb = pz_msg_table();

	$row = $wpdb->get_row(
		$wpdb->prepare( "SELECT * FROM {$tb} WHERE ticket = %s", $code )
	);

	if ( ! $row ) {
		set_transient( $gkey, $tries + 1, 10 * MINUTE_IN_SECONDS );
		wp_send_json_error( [ 'msg' => 'پیامی با این کد پیدا نشد. کد را دوباره بررسی کنید.' ] );
	}

	/* کد درست بود — شمارندهٔ تلاش پاک می‌شود */
	delete_transient( $gkey );

	/* نشست تازه باز می‌شود تا دفعهٔ بعد کد نخواهد — نسخه ۳.۱۱.۰ */
	if ( pz_btn_on( 'pz_cw_sess_on' ) ) {
		pz_msg_make_session( (int) $row->id, $row->ticket );
	}

	wp_send_json_success( pz_msg_thread_data( $row ) );
}

/**
 * پاک‌سازی و یکدست کردن کد پیگیری
 *
 * کاربر ممکن است با حروف کوچک، بدون خط تیره، یا با
 * ارقام فارسی بنویسد — همه را می‌پذیریم.
 */
function pz_msg_clean_ticket( $raw ) {
	$s = pz_msg_fa_digits( (string) $raw );
	$s = strtoupper( trim( $s ) );
	$s = preg_replace( '/[^A-Z0-9]/', '', $s );

	if ( $s === '' ) return '';

	/* اگر کاربر PZ را ننوشته، اضافه می‌کنیم */
	if ( strpos( $s, 'PZ' ) !== 0 ) {
		$s = 'PZ' . $s;
	}

	return 'PZ-' . substr( $s, 2 );
}

/**
 * دادهٔ کامل یک گفتگو برای نمایش به کاربر
 */
function pz_msg_thread_data( $row ) {
	global $wpdb;

	$rt = pz_msg_reply_table();

	$replies = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT sender, body, created_at FROM {$rt}
			 WHERE msg_id = %d ORDER BY created_at ASC, id ASC",
			$row->id
		)
	);

	$thread = [];

	/* اولین پیام همیشه از کاربر است */
	$thread[] = [
		'who'  => 'user',
		'body' => $row->body,
		'time' => pz_msg_fa_time( $row->created_at ),
	];

	foreach ( (array) $replies as $r ) {
		$thread[] = [
			'who'  => $r->sender === 'user' ? 'user' : 'staff',
			'body' => $r->body,
			'time' => pz_msg_fa_time( $r->created_at ),
		];
	}

	/* پاسخ‌های پشتیبانی را خوانده‌شده علامت می‌زنیم */
	$wpdb->update( $rt, [ 'seen_user' => 1 ],
		[ 'msg_id' => $row->id, 'sender' => 'staff' ], [ '%d' ], [ '%d', '%s' ] );

	$labels = [
		'new'  => [ 'در انتظار بررسی', 'wait' ],
		'read' => [ 'در حال بررسی',    'wait' ],
		'done' => [ 'پاسخ داده شد',    'done' ],
	];
	$st = $labels[ $row->status ] ?? [ 'در انتظار بررسی', 'wait' ];

	return [
		'ticket'      => $row->ticket,
		'name'        => $row->name,
		'topic'       => ! empty( $row->topic ) ? pz_msg_topic_label( $row->topic ) : '',
		'status'      => $st[0],
		'status_kind' => $st[1],
		'thread'      => $thread,
		'can_reply'   => true,
	];
}

/**
 * زمان خوانا با ارقام فارسی
 */
function pz_msg_fa_time( $mysql ) {
	if ( ! $mysql ) return '';
	$ts = strtotime( $mysql );
	if ( ! $ts ) return '';
	return date_i18n( 'Y/m/d — H:i', $ts );
}


/* ═══════════════════════════════════════════════════
 *  ۳ج) پاسخ کاربر در ادامهٔ گفتگو
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_msg_user_reply',        'pz_msg_user_reply' );
add_action( 'wp_ajax_nopriv_pz_msg_user_reply', 'pz_msg_user_reply' );

function pz_msg_user_reply() {

	if ( ! check_ajax_referer( 'pz_msg', 'nonce', false ) ) {
		wp_send_json_error( [ 'msg' => 'صفحه را تازه کنید.' ], 403 );
	}
	if ( ! pz_btn_on( 'pz_cw_on' ) || ! pz_btn_on( 'pz_cw_chat_on' ) ) {
		wp_send_json_error( [ 'msg' => 'ارسال موقتاً غیرفعال است.' ], 403 );
	}

	/* محدودیت ارسال */
	$ip   = pz_msg_ip();
	$rkey = 'pz_msg_rlock_' . md5( $ip );
	$wait = (int) pz_get( 'pz_cw_throttle' );

	if ( $wait > 0 && get_transient( $rkey ) ) {
		wp_send_json_error( [
			'msg' => sprintf( 'لطفاً %d ثانیه صبر کنید.', $wait ),
		], 429 );
	}

	$body = trim( sanitize_textarea_field( wp_unslash( $_POST['body'] ?? '' ) ) );

	if ( mb_strlen( $body, 'UTF-8' ) < 2 ) {
		wp_send_json_error( [ 'msg' => 'پیام خالی است.' ] );
	}
	if ( mb_strlen( $body, 'UTF-8' ) > 2000 ) {
		wp_send_json_error( [ 'msg' => 'پیام حداکثر ۲۰۰۰ حرف باشد.' ] );
	}

	global $wpdb;
	$tb = pz_msg_table();

	/* نسخه ۳.۱۱.۰ — اول نشست، بعد کد پیگیری.
	   نشست امن‌تر است چون امضاشده و به IP گره خورده. */
	$row    = null;
	$msg_id = pz_btn_on( 'pz_cw_sess_on' ) ? pz_msg_read_session() : 0;

	if ( $msg_id ) {
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$tb} WHERE id = %d", $msg_id )
		);
	}

	/* نشست نبود → با کد پیگیری */
	if ( ! $row ) {
		$code = pz_msg_clean_ticket( wp_unslash( $_POST['ticket'] ?? '' ) );
		if ( strlen( $code ) >= 6 ) {
			$row = $wpdb->get_row(
				$wpdb->prepare( "SELECT * FROM {$tb} WHERE ticket = %s", $code )
			);
		}
	}

	if ( ! $row ) {
		wp_send_json_error( [
			'msg'     => 'نشست شما منقضی شده است. لطفاً کد پیگیری را وارد کنید.',
			'expired' => 1,
		], 404 );
	}

	/* سقف تعداد پیام در یک گفتگو — جلوگیری از سوءاستفاده */
	$rt    = pz_msg_reply_table();
	$count = (int) $wpdb->get_var(
		$wpdb->prepare( "SELECT COUNT(*) FROM {$rt} WHERE msg_id = %d", $row->id )
	);

	if ( $count >= 60 ) {
		wp_send_json_error( [
			'msg' => 'این گفتگو طولانی شده است. لطفاً تلفنی تماس بگیرید.',
		] );
	}

	$now = current_time( 'mysql' );

	$wpdb->insert( $rt, [
		'msg_id'     => $row->id,
		'sender'     => 'user',
		'body'       => $body,
		'seen_user'  => 1,
		'created_at' => $now,
	], [ '%d', '%s', '%s', '%d', '%s' ] );

	/* پیام جدید کاربر → دوباره نیازمند بررسی */
	$wpdb->update( $tb,
		[ 'status' => 'new', 'last_at' => $now ],
		[ 'id' => $row->id ], [ '%s', '%s' ], [ '%d' ] );

	if ( $wait > 0 ) {
		set_transient( $rkey, 1, $wait );
	}

	/* تمدید نشست با هر پیام */
	if ( pz_btn_on( 'pz_cw_sess_on' ) ) {
		pz_msg_make_session( (int) $row->id, $row->ticket );
	}

	$row->status = 'new';
	wp_send_json_success( pz_msg_thread_data( $row ) );
}


/* ═══════════════════════════════════════════════════
 *  ۳و) پایان دادن به نشست (خروج از گفتگو)
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_msg_exit',        'pz_msg_exit' );
add_action( 'wp_ajax_nopriv_pz_msg_exit', 'pz_msg_exit' );

function pz_msg_exit() {
	if ( ! check_ajax_referer( 'pz_msg', 'nonce', false ) ) {
		wp_send_json_error( [ 'msg' => 'صفحه را تازه کنید.' ], 403 );
	}
	pz_msg_clear_session();
	wp_send_json_success( [ 'msg' => 'از این گفتگو خارج شدید.' ] );
}

/* ═══════════════════════════════════════════════════
 *  ۳د) نشست گفتگو — نسخه ۳.۱۱.۰
 *
 *  خواستهٔ کارفرما: «بر اساس سشن و آی‌پی باشد، دیگر
 *  نخواهد کد وارد کند، ولی بعد از مثلاً ۱ ساعت سشن
 *  بمیرد و دوباره با کد پیگیری ادامه دهد.»
 *
 *  ⚠️ نکتهٔ امنیتی مهم:
 *  IP به‌تنهایی کافی **نیست**. کاربران این سایت کارکنان
 *  سازمان‌اند و در یک ساختمان همه با یک IP بیرون می‌روند.
 *  اگر فقط IP ملاک بود، کارمند ب گفتگوی کارمند الف را
 *  می‌دید.
 *
 *  پس:
 *    کوکی امضاشده (HMAC) = هویت اصلی — هر مرورگر جدا
 *    IP                   = بررسی اضافه — اگر عوض شد،
 *                           نشست باطل می‌شود (ضد دزدی کوکی)
 * ═══════════════════════════════════════════════════ */

define( 'PZ_MSG_COOKIE', 'pz_msg_sess' );

/**
 * مدت زندهٔ نشست بر حسب ثانیه
 */
function pz_msg_session_ttl() {
	$min = (int) pz_get( 'pz_cw_sess_min' );
	if ( $min < 1 )    $min = 60;
	if ( $min > 10080 ) $min = 10080;   // حداکثر ۷ روز
	return $min * MINUTE_IN_SECONDS;
}

/**
 * امضای امن یک رشته با کلید مخفی وردپرس
 *
 * از wp_hash استفاده می‌کنیم که کلید یکتای هر سایت را
 * به کار می‌برد — پس امضا روی سایت دیگر معتبر نیست.
 */
function pz_msg_sign( $payload ) {
	return hash_hmac( 'sha256', $payload, wp_hash( 'pz_msg_sess', 'auth' ) );
}

/**
 * ساخت توکن نشست برای یک گفتگو
 *
 * قالب:  msgId . expire . ipHash . signature
 */
function pz_msg_make_session( $msg_id, $ticket ) {

	$exp     = time() + pz_msg_session_ttl();
	$ip_hash = substr( md5( pz_msg_ip() ), 0, 10 );

	$payload = $msg_id . '|' . $exp . '|' . $ip_hash . '|' . $ticket;
	$token   = $payload . '|' . pz_msg_sign( $payload );

	setcookie(
		PZ_MSG_COOKIE,
		$token,
		[
			'expires'  => $exp,
			'path'     => COOKIEPATH ?: '/',
			'domain'   => COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => true,      // جاوااسکریپت نمی‌تواند بخواند
			'samesite' => 'Lax',     // محافظت CSRF
		]
	);

	$_COOKIE[ PZ_MSG_COOKIE ] = $token;   // در همین درخواست هم کار کند

	return $token;
}

/**
 * خواندن و اعتبارسنجی نشست
 *
 * @return int شناسهٔ پیام یا ۰ اگر نشست معتبر نبود
 */
function pz_msg_read_session() {

	$raw = $_COOKIE[ PZ_MSG_COOKIE ] ?? '';
	if ( ! $raw || ! is_string( $raw ) ) return 0;

	$parts = explode( '|', $raw );
	if ( count( $parts ) !== 5 ) return 0;

	list( $msg_id, $exp, $ip_hash, $ticket, $sig ) = $parts;

	/* ۱ امضا باید درست باشد — جلوی دستکاری کوکی */
	$payload = $msg_id . '|' . $exp . '|' . $ip_hash . '|' . $ticket;
	if ( ! hash_equals( pz_msg_sign( $payload ), (string) $sig ) ) {
		return 0;
	}

	/* ۲ منقضی نشده باشد */
	if ( (int) $exp < time() ) {
		return 0;
	}

	/* ۳ IP عوض نشده باشد — ضد دزدی کوکی */
	if ( $ip_hash !== substr( md5( pz_msg_ip() ), 0, 10 ) ) {
		return 0;
	}

	return (int) $msg_id;
}

/**
 * پاک کردن نشست
 */
function pz_msg_clear_session() {
	setcookie( PZ_MSG_COOKIE, '', [
		'expires'  => time() - 3600,
		'path'     => COOKIEPATH ?: '/',
		'domain'   => COOKIE_DOMAIN,
		'secure'   => is_ssl(),
		'httponly' => true,
		'samesite' => 'Lax',
	] );
	unset( $_COOKIE[ PZ_MSG_COOKIE ] );
}


/* ═══════════════════════════════════════════════════
 *  ۳ه) ادامهٔ خودکار گفتگو با نشست
 *
 *  اگر کاربر نشست معتبر دارد، بدون وارد کردن کد
 *  مستقیم گفتگویش را می‌بیند.
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_ajax_pz_msg_resume',        'pz_msg_resume' );
add_action( 'wp_ajax_nopriv_pz_msg_resume', 'pz_msg_resume' );

function pz_msg_resume() {

	if ( ! check_ajax_referer( 'pz_msg', 'nonce', false ) ) {
		wp_send_json_error( [ 'msg' => 'صفحه را تازه کنید.' ], 403 );
	}
	if ( ! pz_btn_on( 'pz_cw_on' ) || ! pz_btn_on( 'pz_cw_chat_on' ) ) {
		wp_send_json_error( [ 'msg' => 'غیرفعال است.' ], 403 );
	}
	if ( ! pz_btn_on( 'pz_cw_sess_on' ) ) {
		wp_send_json_error( [ 'msg' => 'نشست غیرفعال است.', 'no_session' => 1 ] );
	}

	$msg_id = pz_msg_read_session();

	if ( ! $msg_id ) {
		wp_send_json_error( [
			'msg'        => '',
			'no_session' => 1,
		] );
	}

	global $wpdb;
	$tb  = pz_msg_table();
	$row = $wpdb->get_row(
		$wpdb->prepare( "SELECT * FROM {$tb} WHERE id = %d", $msg_id )
	);

	/* پیام حذف شده — نشست را پاک کن */
	if ( ! $row ) {
		pz_msg_clear_session();
		wp_send_json_error( [ 'msg' => '', 'no_session' => 1 ] );
	}

	/* تمدید نشست با هر بازدید */
	pz_msg_make_session( $row->id, $row->ticket );

	wp_send_json_success( pz_msg_thread_data( $row ) );
}


/**
 * IP کاربر — با در نظر گرفتن پراکسی، ولی با احتیاط
 */
function pz_msg_ip() {
	$ip = $_SERVER['REMOTE_ADDR'] ?? '';
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/**
 * تبدیل رقم فارسی و عربی به انگلیسی
 */
function pz_msg_fa_digits( $text ) {
	return strtr( (string) $text, [
		'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
		'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
		'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
		'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
	] );
}


/* ═══════════════════════════════════════════════════
 *  ۴) آیا ویجت نمایش داده شود؟
 * ═══════════════════════════════════════════════════ */

function pz_cw_visible() {

	if ( ! pz_btn_on( 'pz_cw_on' ) ) return false;
	if ( is_admin() || is_feed() )      return false;

	/* در صفحهٔ سامانهٔ ارزیابی — طبق انتخاب کاربر */
	if ( ! pz_get( 'pz_cw_on_hr', true ) && pz_cw_is_hr_page() ) {
		return false;
	}

	/* حداقل یک راه ارتباطی باید روشن باشد */
	$any = pz_btn_on( 'pz_cw_phone_on' )
		|| pz_btn_on( 'pz_cw_email_on' )
		|| pz_btn_on( 'pz_cw_chat_on' );

	return (bool) $any;
}

/**
 * آیا در صفحهٔ سامانهٔ ارزیابی هستیم؟
 */
function pz_cw_is_hr_page() {
	if ( ! is_page() ) return false;
	$tpl = get_page_template_slug();
	return $tpl === 'page-hr.php';
}


/* ═══════════════════════════════════════════════════
 *  ۵) خروجی ویجت در فوتر سایت
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_footer', 'pz_cw_render', 30 );

function pz_cw_render() {

	if ( ! pz_cw_visible() ) return;

	$phone_on = pz_btn_on( 'pz_cw_phone_on' );
	$email_on = pz_btn_on( 'pz_cw_email_on' );
	$chat_on  = pz_btn_on( 'pz_cw_chat_on' );

	$phone = trim( (string) pz_get( 'pz_cw_phone' ) );
	$ext   = trim( (string) pz_get( 'pz_cw_ext' ) );
	$email = trim( (string) pz_get( 'pz_cw_email' ) );

	/* شمارهٔ قابل شماره‌گیری — بدون فاصله و خط تیره */
	$tel = preg_replace( '/[^0-9+]/', '', pz_msg_fa_digits( $phone ) );

	/* 🐛 باگ ۳۷ — نسخه ۳.۹.۲
	   اینجا پیش‌فرض 'top' را دستی نوشته بودم. پارامتر دوم pz_get
	   پیش‌فرضِ defaults.php را **کاملاً دور می‌زند**، پس وقتی در
	   defaults.php مقدار را به bottom تغییر دادم، هیچ اثری نداشت
	   و ویجت همچنان بالا می‌ماند.

	   درس: پیش‌فرض فقط و فقط در defaults.php. اینجا پارامتر دوم
	   نمی‌دهیم تا pz_get خودش از رجیستری بخواند. */
	$side = pz_get( 'pz_cw_side' ) === 'left'   ? 'left'   : 'right';
	$pos  = pz_get( 'pz_cw_pos' )  === 'bottom' ? 'bottom' : 'top';
	?>
	<div class="pz-cw pz-cw--<?php echo esc_attr( $side ); ?> pz-cw--<?php echo esc_attr( $pos ); ?>"
	     id="pzCw" dir="rtl">

		<button type="button" class="pz-cw-btn" id="pzCwBtn"
		        aria-expanded="false" aria-controls="pzCwPanel"
		        aria-label="<?php esc_attr_e( 'راه‌های ارتباط با ما', 'refahyar' ); ?>">
			<span class="pz-cw-ico" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
				     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
					<path d="M4 13v-1a8 8 0 0 1 16 0v5c0 3-3 4-7 4"/>
					<rect x="2" y="11" width="4" height="7" rx="2"/>
					<rect x="18" y="11" width="4" height="7" rx="2"/>
					<path d="M10 21h3"/>
				</svg>
			</span>
			<span class="pz-cw-x" aria-hidden="true">×</span>
		</button>

		<div class="pz-cw-panel" id="pzCwPanel" hidden>

			<div class="pz-cw-head">
				<b><?php echo esc_html( pz_get( 'pz_cw_title' ) ); ?></b>
				<span><?php echo esc_html( pz_get( 'pz_cw_sub' ) ); ?></span>
				<?php if ( $h = trim( (string) pz_get( 'pz_cw_hours' ) ) ) : ?>
					<small><i aria-hidden="true"></i><?php echo esc_html( $h ); ?></small>
				<?php endif; ?>
			</div>

			<?php /* نوار «گفتگوی باز» — نسخه ۳.۱۱.۰
			        اگر نشست فعال باشد، جاوااسکریپت نشانش می‌دهد */ ?>
			<?php if ( $chat_on && pz_btn_on( 'pz_cw_sess_on' ) ) : ?>
				<button type="button" class="pz-cw-resume" id="pzCwResume" hidden>
					<span class="pz-cw-rdot" aria-hidden="true"></span>
					<span class="pz-cw-rtxt">
						<b><?php esc_html_e( 'ادامهٔ گفتگوی شما', 'refahyar' ); ?></b>
						<span id="pzCwResumeSub"></span>
					</span>
					<span class="pz-cw-rarrow" aria-hidden="true">←</span>
				</button>
			<?php endif; ?>

			<div class="pz-cw-list">

				<?php if ( $phone_on && $tel ) : ?>
					<a class="pz-cw-item" href="tel:<?php echo esc_attr( $tel ); ?>">
						<span class="pz-cw-i" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
							     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
								<path d="m7 3 3 5-2 2a14 14 0 0 0 6 6l2-2 5 3-1 3C11 23 1 13 4 4Z"/>
							</svg>
						</span>
						<span class="pz-cw-t">
							<b><?php esc_html_e( 'تماس تلفنی', 'refahyar' ); ?></b>
							<span dir="ltr"><?php
								echo esc_html( $phone );
								if ( $ext ) {
									/* translators: %s شمارهٔ داخلی */
									echo ' — ' . esc_html( sprintf( 'داخلی %s', $ext ) );
								}
							?></span>
						</span>
					</a>
				<?php endif; ?>

				<?php if ( $email_on && is_email( $email ) ) : ?>
					<a class="pz-cw-item" href="mailto:<?php echo esc_attr( $email ); ?>">
						<span class="pz-cw-i" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
							     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
								<rect x="3" y="5" width="18" height="14" rx="3"/>
								<path d="m4 7 8 6 8-6"/>
							</svg>
						</span>
						<span class="pz-cw-t">
							<b><?php esc_html_e( 'ایمیل', 'refahyar' ); ?></b>
							<span dir="ltr"><?php echo esc_html( $email ); ?></span>
						</span>
					</a>
				<?php endif; ?>

				<?php if ( $chat_on ) : ?>
					<button type="button" class="pz-cw-item pz-cw-open-chat" id="pzCwChatBtn">
						<span class="pz-cw-i" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
							     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
								<path d="M5 4h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H9l-5 3v-3H3V6a2 2 0 0 1 2-2Z"/>
								<path d="M7 9h10M7 13h6"/>
							</svg>
						</span>
						<span class="pz-cw-t">
							<b><?php echo esc_html( pz_get( 'pz_cw_chat_label' ) ); ?></b>
							<span><?php echo esc_html( pz_get( 'pz_cw_chat_desc' ) ); ?></span>
						</span>
					</button>

					<?php /* گزینهٔ چهارم — پیگیری پیام قبلی · نسخه ۳.۱۰.۰ */ ?>
					<button type="button" class="pz-cw-item pz-cw-track" id="pzCwTrackBtn">
						<span class="pz-cw-i" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
							     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
								<circle cx="11" cy="11" r="7"/><path d="m20 20-4.5-4.5"/>
							</svg>
						</span>
						<span class="pz-cw-t">
							<b><?php echo esc_html( pz_get( 'pz_cw_track_label' ) ); ?></b>
							<span><?php echo esc_html( pz_get( 'pz_cw_track_desc' ) ); ?></span>
						</span>
					</button>
				<?php endif; ?>

			</div>

			<?php if ( $chat_on ) : ?>
			<form class="pz-cw-form" id="pzCwForm" hidden novalidate>

				<?php /* سربرگ فرم — بازگشت فقط اینجاست، نه بیرون */ ?>
				<div class="pz-cw-fhead">
					<button type="button" class="pz-cw-back" id="pzCwBack">
						<span aria-hidden="true">→</span>
						<span id="pzCwBackTxt"><?php esc_html_e( 'بازگشت', 'refahyar' ); ?></span>
					</button>
					<span class="pz-cw-stepno" id="pzCwStepNo">۱ از ۳</span>
				</div>

				<?php /* نوار پیشرفت */ ?>
				<div class="pz-cw-bar" role="progressbar" aria-valuemin="1"
				     aria-valuemax="2" aria-valuenow="1" aria-label="مرحله">
					<i id="pzCwBarFill"></i>
				</div>

				<?php /* ───── مرحله ۱ — نام و راه تماس ───── */ ?>
				<div class="pz-cw-step" id="pzCwStep1">
					<p class="pz-cw-steptitle"><?php esc_html_e( 'چطور با شما تماس بگیریم؟', 'refahyar' ); ?></p>

					<label for="pzCwName"><?php esc_html_e( 'نام و نام خانوادگی', 'refahyar' ); ?> <b>*</b></label>
					<input type="text" id="pzCwName" name="name" maxlength="80" autocomplete="name">

					<label for="pzCwPhone"><?php esc_html_e( 'شماره تماس', 'refahyar' ); ?></label>
					<input type="tel" id="pzCwPhone" name="phone" maxlength="20" dir="ltr" autocomplete="tel"
					       inputmode="tel" placeholder="09121234567">

					<label for="pzCwEmail"><?php esc_html_e( 'ایمیل', 'refahyar' ); ?></label>
					<input type="email" id="pzCwEmail" name="email" maxlength="120" dir="ltr"
					       autocomplete="email" placeholder="name@example.com">

					<p class="pz-cw-hint"><?php
						esc_html_e( 'حداقل یکی از تلفن یا ایمیل را بنویسید تا بتوانیم پاسخ دهیم.', 'refahyar' );
					?></p>

					<button type="button" class="pz-cw-send" id="pzCwNext">
						<?php esc_html_e( 'مرحله بعد ←', 'refahyar' ); ?>
					</button>
				</div>

				<?php /* ───── مرحله ۲ — موضوع سؤال · نسخه ۳.۱۲.۰ ───── */ ?>
				<div class="pz-cw-step" id="pzCwStepT" hidden>
					<p class="pz-cw-steptitle"><?php
						echo esc_html( pz_get( 'pz_cw_topic_title' ) );
					?></p>
					<p class="pz-cw-hint" style="margin:0 0 4px"><?php
						echo esc_html( pz_get( 'pz_cw_topic_sub' ) );
					?></p>

					<div class="pz-cw-topics" role="radiogroup"
					     aria-label="<?php esc_attr_e( 'موضوع سؤال', 'refahyar' ); ?>">
						<?php foreach ( pz_msg_topics() as $key => $t ) : ?>
							<button type="button" class="pz-cw-topic" role="radio"
							        aria-checked="false"
							        data-topic="<?php echo esc_attr( $key ); ?>"
							        style="--tc:<?php echo esc_attr( $t['color'] ); ?>">
								<span class="pz-cw-tico" aria-hidden="true"><?php
									echo esc_html( $t['icon'] ); ?></span>
								<span class="pz-cw-ttxt">
									<b><?php echo esc_html( $t['label'] ); ?></b>
									<span><?php echo esc_html( $t['desc'] ); ?></span>
								</span>
								<span class="pz-cw-tcheck" aria-hidden="true">✓</span>
							</button>
						<?php endforeach; ?>
					</div>

					<button type="button" class="pz-cw-send" id="pzCwNext2">
						<?php esc_html_e( 'مرحله بعد ←', 'refahyar' ); ?>
					</button>
				</div>

				<?php /* ───── مرحله ۳ — متن پیام ───── */ ?>
				<div class="pz-cw-step" id="pzCwStep2" hidden>
					<p class="pz-cw-steptitle"><?php esc_html_e( 'پیام شما', 'refahyar' ); ?></p>

					<div class="pz-cw-who" id="pzCwWho"></div>

					<label for="pzCwBody"><?php esc_html_e( 'چه کمکی از ما برمی‌آید؟', 'refahyar' ); ?> <b>*</b></label>
					<textarea id="pzCwBody" name="body" rows="5" maxlength="2000"
					          placeholder="<?php esc_attr_e( 'سؤال یا درخواست خود را بنویسید…', 'refahyar' ); ?>"></textarea>
					<span class="pz-cw-count"><i id="pzCwCount">0</i> / ۲۰۰۰</span>

					<button type="submit" class="pz-cw-send" id="pzCwSend">
						<?php esc_html_e( 'ارسال پیام', 'refahyar' ); ?>
					</button>
				</div>

				<?php /* ───── مرحله ۳ — تشکر + کد پیگیری ───── */ ?>
				<div class="pz-cw-step pz-cw-done" id="pzCwStep3" hidden>
					<span class="pz-cw-check" aria-hidden="true">✓</span>
					<b id="pzCwDoneTitle"><?php esc_html_e( 'پیام شما رسید', 'refahyar' ); ?></b>
					<p id="pzCwDoneMsg"></p>

					<?php /* کد پیگیری — مهم‌ترین بخش · نسخه ۳.۱۰.۰ */ ?>
					<div class="pz-cw-ticket">
						<span class="pz-cw-tl"><?php esc_html_e( 'کد پیگیری شما', 'refahyar' ); ?></span>
						<div class="pz-cw-trow">
							<b id="pzCwTicket" dir="ltr">—</b>
							<button type="button" class="pz-cw-copy" id="pzCwCopy"
							        aria-label="<?php esc_attr_e( 'کپی کد', 'refahyar' ); ?>">
								<?php esc_html_e( 'کپی', 'refahyar' ); ?>
							</button>
						</div>
						<span class="pz-cw-tnote"><?php
							esc_html_e( 'این کد را نگه دارید. با آن می‌توانید پاسخ ما را ببینید و گفتگو را ادامه دهید.', 'refahyar' );
						?></span>
					</div>

					<button type="button" class="pz-cw-seeit" id="pzCwSeeIt">
						<?php esc_html_e( 'دیدن گفتگو', 'refahyar' ); ?>
					</button>
					<button type="button" class="pz-cw-again" id="pzCwAgain">
						<?php esc_html_e( 'بازگشت به راه‌های ارتباطی', 'refahyar' ); ?>
					</button>
				</div>

				<?php /* تلهٔ ربات — کاربر واقعی این را نمی‌بیند */ ?>
				<div class="pz-cw-trap" aria-hidden="true">
					<label for="pzCwSite">وب‌سایت</label>
					<input type="text" id="pzCwSite" name="website" tabindex="-1" autocomplete="off">
				</div>

				<p class="pz-cw-note" id="pzCwNote" role="status" aria-live="polite"></p>
			</form>

			<?php /* ═══ نمای پیگیری و گفتگو — نسخه ۳.۱۰.۰ ═══ */ ?>
			<div class="pz-cw-track-view" id="pzCwTrackView" hidden>

				<div class="pz-cw-fhead">
					<button type="button" class="pz-cw-back" id="pzCwTBack">
						<span aria-hidden="true">→</span>
						<span><?php esc_html_e( 'بازگشت', 'refahyar' ); ?></span>
					</button>
					<span class="pz-cw-stepno" id="pzCwTStatus" hidden></span>
				</div>

				<?php /* گام ۱ — وارد کردن کد */ ?>
				<div id="pzCwTForm">
					<p class="pz-cw-steptitle"><?php esc_html_e( 'پیگیری پیام', 'refahyar' ); ?></p>
					<label for="pzCwTCode"><?php esc_html_e( 'کد پیگیری', 'refahyar' ); ?></label>
					<?php /* نسخه ۳.۱۱.۰ — placeholder نمونه حذف شد تا
					        کاربر آن را با کد واقعی خودش اشتباه نگیرد */ ?>
					<input type="text" id="pzCwTCode" dir="ltr" maxlength="12"
					       autocomplete="off" spellcheck="false">
					<p class="pz-cw-hint"><?php
						esc_html_e( 'کدی که هنگام ارسال پیام دریافت کردید.', 'refahyar' );
					?></p>
					<button type="button" class="pz-cw-send" id="pzCwTGo">
						<?php esc_html_e( 'دیدن گفتگو', 'refahyar' ); ?>
					</button>
					<p class="pz-cw-note" id="pzCwTNote" role="status" aria-live="polite"></p>
				</div>

				<?php /* گام ۲ — گفتگو */ ?>
				<div id="pzCwThread" hidden>
					<div class="pz-cw-tinfo">
						<b id="pzCwTTicket" dir="ltr">—</b>
						<span id="pzCwTName"></span>
						<button type="button" class="pz-cw-exit" id="pzCwExit"
						        title="<?php esc_attr_e( 'خروج از این گفتگو', 'refahyar' ); ?>">
							<?php esc_html_e( 'خروج', 'refahyar' ); ?>
						</button>
					</div>

					<div class="pz-cw-msgs" id="pzCwMsgs" role="log" aria-live="polite"></div>

					<div class="pz-cw-reply">
						<label for="pzCwRBody" class="pz-cw-sronly"><?php
							esc_html_e( 'ادامهٔ گفتگو', 'refahyar' ); ?></label>
						<textarea id="pzCwRBody" rows="2" maxlength="2000"
						          placeholder="<?php esc_attr_e( 'پاسخ یا سؤال بعدی…', 'refahyar' ); ?>"></textarea>
						<button type="button" class="pz-cw-rsend" id="pzCwRSend"
						        aria-label="<?php esc_attr_e( 'ارسال', 'refahyar' ); ?>">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
							     stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
								<path d="M20 4 3 11l7 3 3 7Z"/>
							</svg>
						</button>
					</div>
					<p class="pz-cw-note" id="pzCwRNote" role="status" aria-live="polite"></p>
				</div>

			</div>
			<?php endif; ?>

		</div>
	</div>

	<script>
	(function(){
		'use strict';
		var root = document.getElementById('pzCw');
		if (!root) return;

		var btn   = document.getElementById('pzCwBtn'),
		    panel = document.getElementById('pzCwPanel'),
		    form  = document.getElementById('pzCwForm'),
		    list  = root.querySelector('.pz-cw-list'),
		    head  = root.querySelector('.pz-cw-head'),
		    chatB = document.getElementById('pzCwChatBtn'),
		    back  = document.getElementById('pzCwBack'),
		    note  = document.getElementById('pzCwNote');

		/* ── باز و بسته کردن کل ویجت ── */
		function open(on){
			panel.hidden = !on;
			btn.setAttribute('aria-expanded', String(on));
			btn.setAttribute('aria-label', on ? 'بستن' : 'راه‌های ارتباط با ما');
			root.classList.toggle('is-open', on);
			if (!on) showForm(false);
		}
		btn.addEventListener('click', function(){ open(panel.hidden); });

		/* ── جابه‌جایی بین فهرست و فرم ── */
		function showForm(on){
			if (!form) return;
			form.hidden = !on;
			if (list) list.hidden = on;
			if (head) head.hidden = on;
			if (on) { goStep(1); }
		}
		if (chatB) chatB.addEventListener('click', function(){ showForm(true); });

		/* بستن با Escape */
		document.addEventListener('keydown', function(e){
			if (e.key === 'Escape' && !panel.hidden) { open(false); btn.focus(); }
		});
		/* بستن با کلیک بیرون */
		document.addEventListener('click', function(e){
			if (!panel.hidden && !root.contains(e.target)) open(false);
		});

		if (!form) return;

		/* ═══ منطق مرحله‌ای — سه مرحله از نسخه ۳.۱۲.۰ ═══
		   ۱ نام و راه تماس  ←  ۲ موضوع سؤال  ←  ۳ متن پیام  →  ✓ تشکر */
		var s1 = document.getElementById('pzCwStep1'),
		    sT = document.getElementById('pzCwStepT'),
		    s2 = document.getElementById('pzCwStep2'),
		    s3 = document.getElementById('pzCwStep3'),
		    stepNo  = document.getElementById('pzCwStepNo'),
		    barFill = document.getElementById('pzCwBarFill'),
		    bar     = form.querySelector('.pz-cw-bar'),
		    backTxt = document.getElementById('pzCwBackTxt'),
		    fName  = document.getElementById('pzCwName'),
		    fPhone = document.getElementById('pzCwPhone'),
		    fEmail = document.getElementById('pzCwEmail'),
		    fBody  = document.getElementById('pzCwBody'),
		    nextB  = document.getElementById('pzCwNext'),
		    nextB2 = document.getElementById('pzCwNext2'),
		    sendB  = document.getElementById('pzCwSend'),
		    again  = document.getElementById('pzCwAgain'),
		    who    = document.getElementById('pzCwWho'),
		    count  = document.getElementById('pzCwCount'),
		    topicBtns = form.querySelectorAll('.pz-cw-topic');

		var step = 1;
		var pickedTopic = '';
		var FA = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
		function fa(n){ return String(n).replace(/\d/g, function(d){ return FA[d]; }); }

		/* مرحله‌ها: 1 = نام · 2 = موضوع · 3 = پیام · 4 = تشکر */
		function goStep(n){
			step = n;
			s1.hidden = n !== 1;
			if (sT) sT.hidden = n !== 2;
			s2.hidden = n !== 3;
			s3.hidden = n !== 4;
			if (bar) bar.hidden = n === 4;
			if (stepNo) {
				stepNo.hidden = n === 4;
				stepNo.textContent = fa(n) + ' از ۳';
			}
			if (barFill) barFill.style.width = (n === 1 ? 33 : n === 2 ? 66 : 100) + '%';
			if (bar) bar.setAttribute('aria-valuenow', String(n));
			/* متن دکمهٔ بازگشت با مرحله عوض می‌شود */
			if (backTxt) backTxt.textContent = (n > 1) ? 'مرحله قبل' : 'بازگشت';
			if (back) back.hidden = (n === 4);
			note.className = 'pz-cw-note';
			note.textContent = '';
			/* تمرکز روی اولین فیلد هر مرحله */
			setTimeout(function(){
				if (n === 1 && fName) fName.focus();
				if (n === 3 && fBody) fBody.focus();
			}, 60);
		}

		/* دکمهٔ بازگشت — یک مرحله عقب، یا خروج از فرم */
		if (back) back.addEventListener('click', function(){
			if (step > 1) { goStep(step - 1); }
			else { showForm(false); }
		});

		function bad(msg, field){
			note.className = 'pz-cw-note bad';
			note.textContent = msg;
			if (field) { field.focus(); field.classList.add('has-err'); }
		}
		[fName, fPhone, fEmail, fBody].forEach(function(f){
			if (f) f.addEventListener('input', function(){ f.classList.remove('has-err'); });
		});

		/* ── مرحله ۱ → ۲ ── */
		if (nextB) nextB.addEventListener('click', function(){
			var name  = (fName.value  || '').trim(),
			    phone = (fPhone.value || '').trim(),
			    email = (fEmail.value || '').trim();

			if (name.length < 2) { bad('نام خود را بنویسید.', fName); return; }
			if (!phone && !email) {
				bad('شماره تماس یا ایمیل بنویسید تا بتوانیم پاسخ دهیم.', fPhone);
				return;
			}
			if (email && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) {
				bad('ایمیل درست نیست.', fEmail); return;
			}
			if (phone) {
				var p = phone.replace(/[۰-۹]/g, function(d){ return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); })
				             .replace(/[^0-9+]/g, '');
				if (p.length < 8) { bad('شماره تماس کوتاه است.', fPhone); return; }
			}

			goStep(2);
		});

		/* ── مرحله ۲: انتخاب موضوع · نسخه ۳.۱۲.۰ ── */
		Array.prototype.forEach.call(topicBtns, function(b){
			b.addEventListener('click', function(){
				Array.prototype.forEach.call(topicBtns, function(o){
					o.classList.remove('is-on');
					o.setAttribute('aria-checked', 'false');
				});
				b.classList.add('is-on');
				b.setAttribute('aria-checked', 'true');
				pickedTopic = b.getAttribute('data-topic') || '';
				note.className = 'pz-cw-note';
				note.textContent = '';
			});
			/* انتخاب با صفحه‌کلید */
			b.addEventListener('keydown', function(e){
				if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); b.click(); }
			});
		});

		/* ── مرحله ۲ → ۳ ── */
		if (nextB2) nextB2.addEventListener('click', function(){
			if (!pickedTopic) {
				note.className = 'pz-cw-note bad';
				note.textContent = 'لطفاً یکی از موضوع‌ها را انتخاب کنید.';
				return;
			}

			/* خلاصهٔ مرحله ۱ و ۲ در مرحله ۳ نشان داده شود */
			if (who) {
				who.textContent = '';
				var b = document.createElement('b');
				b.textContent = (fName.value || '').trim();
				who.appendChild(b);

				var sp = document.createElement('span');
				sp.dir = 'ltr';
				sp.textContent = (fPhone.value || '').trim() || (fEmail.value || '').trim();
				who.appendChild(sp);

				var sel = form.querySelector('.pz-cw-topic.is-on');
				if (sel) {
					var tp = document.createElement('i');
					tp.className = 'pz-cw-wtopic';
					var lbl = sel.querySelector('.pz-cw-ttxt b');
					tp.textContent = (sel.querySelector('.pz-cw-tico') || {}).textContent
						+ ' ' + (lbl ? lbl.textContent : '');
					who.appendChild(tp);
				}
			}
			goStep(3);
		});

		/* شمارندهٔ حروف */
		if (fBody && count) {
			fBody.addEventListener('input', function(){
				count.textContent = fa(fBody.value.length);
			});
		}

		/* ── ارسال نهایی — مرحله ۳ ── */
		form.addEventListener('submit', function(e){
			e.preventDefault();
			if (step !== 3) return;

			var body = (fBody.value || '').trim();
			if (body.length < 5) { bad('پیام شما خیلی کوتاه است.', fBody); return; }

			note.className = 'pz-cw-note';
			note.textContent = '';

			var data = new FormData();
			data.append('action', 'pz_msg_send');
			data.append('nonce', '<?php echo esc_js( wp_create_nonce( 'pz_msg' ) ); ?>');
			data.append('name',    fName.value);
			data.append('phone',   fPhone.value);
			data.append('email',   fEmail.value);
			data.append('body',    fBody.value);
			data.append('topic',   pickedTopic);
			data.append('website', document.getElementById('pzCwSite').value);
			data.append('page',    location.href);

			sendB.disabled = true;
			sendB.textContent = 'در حال ارسال…';

			fetch('<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>', {
				method: 'POST',
				body: data,
				credentials: 'same-origin'
			})
			.then(function(r){ return r.json(); })
			.then(function(res){
				sendB.disabled = false;
				sendB.textContent = 'ارسال پیام';
				var d = res.data || {};
				if (res.success) {
					var dm = document.getElementById('pzCwDoneMsg');
					if (dm) dm.textContent = d.msg || 'در اولین فرصت پاسخ می‌دهیم.';
					/* کد پیگیری — نسخه ۳.۱۰.۰ */
					var tk = document.getElementById('pzCwTicket');
					if (tk && d.ticket) {
						tk.textContent = d.ticket;
						try { localStorage.setItem('pz-cw-ticket', d.ticket); } catch(err){}
					}
					/* مرحله ۴ = صفحهٔ تشکر (نسخه ۳.۱۲.۰ — سه مرحله شد) */
					goStep(4);
					form.reset();
					pickedTopic = '';
					Array.prototype.forEach.call(topicBtns, function(o){
						o.classList.remove('is-on');
						o.setAttribute('aria-checked', 'false');
					});
					if (count) count.textContent = '۰';
				} else {
					note.className = 'pz-cw-note bad';
					note.textContent = d.msg || 'ارسال نشد. دوباره تلاش کنید.';
					if (d.field === 'name' || d.field === 'phone' || d.field === 'email') {
						goStep(1);
						setTimeout(function(){
							var f = document.getElementById(
								'pzCw' + d.field.charAt(0).toUpperCase() + d.field.slice(1));
							if (f) { f.focus(); f.classList.add('has-err'); }
							note.className = 'pz-cw-note bad';
							note.textContent = d.msg;
						}, 80);
					} else if (d.field === 'topic') {
						goStep(2);
						setTimeout(function(){
							note.className = 'pz-cw-note bad';
							note.textContent = d.msg;
						}, 80);
					}
				}
			})
			.catch(function(){
				sendB.disabled = false;
				sendB.textContent = 'ارسال پیام';
				note.className = 'pz-cw-note bad';
				note.textContent = 'ارتباط برقرار نشد. لطفاً تلفنی تماس بگیرید.';
			});
		});

		/* بازگشت از صفحهٔ تشکر */
		if (again) again.addEventListener('click', function(){ showForm(false); });

		/* ═══════════════════════════════════════════
		   پیگیری و گفتگو — نسخه ۳.۱۰.۰
		   ═══════════════════════════════════════════ */
		var tView  = document.getElementById('pzCwTrackView'),
		    tBtn   = document.getElementById('pzCwTrackBtn'),
		    tBack  = document.getElementById('pzCwTBack'),
		    tForm  = document.getElementById('pzCwTForm'),
		    tCode  = document.getElementById('pzCwTCode'),
		    tGo    = document.getElementById('pzCwTGo'),
		    tNote  = document.getElementById('pzCwTNote'),
		    thread = document.getElementById('pzCwThread'),
		    tTick  = document.getElementById('pzCwTTicket'),
		    tName  = document.getElementById('pzCwTName'),
		    tStat  = document.getElementById('pzCwTStatus'),
		    msgs   = document.getElementById('pzCwMsgs'),
		    rBody  = document.getElementById('pzCwRBody'),
		    rSend  = document.getElementById('pzCwRSend'),
		    rNote  = document.getElementById('pzCwRNote'),
		    ticketEl = document.getElementById('pzCwTicket'),
		    copyB  = document.getElementById('pzCwCopy'),
		    seeIt  = document.getElementById('pzCwSeeIt');

		if (!tView) return;

		var AJAX  = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>',
		    NONCE = '<?php echo esc_js( wp_create_nonce( 'pz_msg' ) ); ?>',
		    KEY   = 'pz-cw-ticket',
		    current = '';

		/* نمایش نمای پیگیری */
		function showTrack(on){
			tView.hidden = !on;
			if (list) list.hidden = on;
			if (head) head.hidden = on;
			if (form) form.hidden = true;
			if (on) {
				/* اگر قبلاً کدی داشته، خودکار پر می‌شود */
				var saved = '';
				try { saved = localStorage.getItem(KEY) || ''; } catch(e){}
				if (saved && tCode && !tCode.value) tCode.value = saved;
				setTimeout(function(){ if (tCode) tCode.focus(); }, 60);
			} else {
				if (thread) thread.hidden = true;
				if (tForm)  tForm.hidden  = false;
				if (tStat)  tStat.hidden  = true;
			}
		}
		if (tBtn)  tBtn.addEventListener('click',  function(){ showTrack(true); });
		if (tBack) tBack.addEventListener('click', function(){
			if (thread && !thread.hidden) {
				thread.hidden = true; tForm.hidden = false;
				if (tStat) tStat.hidden = true;
			} else {
				showTrack(false);
			}
		});

		/* ساخت حباب‌های گفتگو — با createElement، بدون innerHTML */
		function paint(d){
			current = d.ticket || '';
			try { localStorage.setItem(KEY, current); } catch(e){}

			if (tTick) tTick.textContent = d.ticket || '';
			if (tName) {
				var bits = [];
				if (d.name)  bits.push(d.name);
				if (d.topic) bits.push(d.topic);
				tName.textContent = bits.length ? ('— ' + bits.join(' · ')) : '';
			}
			if (tStat) {
				tStat.hidden = false;
				tStat.textContent = d.status || '';
				tStat.className = 'pz-cw-stepno ' + (d.status_kind === 'done' ? 'is-done' : 'is-wait');
			}

			msgs.textContent = '';
			(d.thread || []).forEach(function(m){
				var row = document.createElement('div');
				row.className = 'pz-cw-msg is-' + (m.who === 'staff' ? 'staff' : 'user');

				var who = document.createElement('span');
				who.className = 'pz-cw-mwho';
				who.textContent = (m.who === 'staff') ? 'پشتیبانی' : 'شما';
				row.appendChild(who);

				var txt = document.createElement('p');
				txt.className = 'pz-cw-mtxt';
				txt.textContent = m.body || '';
				row.appendChild(txt);

				var tm = document.createElement('span');
				tm.className = 'pz-cw-mtime';
				tm.textContent = m.time || '';
				row.appendChild(tm);

				msgs.appendChild(row);
			});

			tForm.hidden  = true;
			thread.hidden = false;
			setTimeout(function(){ msgs.scrollTop = msgs.scrollHeight; }, 40);
		}

		function ask(action, extra, onOk, onErr, btn, busyTxt){
			var data = new FormData();
			data.append('action', action);
			data.append('nonce', NONCE);
			Object.keys(extra).forEach(function(k){ data.append(k, extra[k]); });

			var old = btn ? btn.textContent : '';
			if (btn) { btn.disabled = true; if (busyTxt) btn.textContent = busyTxt; }

			fetch(AJAX, { method:'POST', body:data, credentials:'same-origin' })
				.then(function(r){ return r.json(); })
				.then(function(res){
					if (btn) { btn.disabled = false; if (busyTxt) btn.textContent = old; }
					if (res.success) onOk(res.data || {});
					else onErr((res.data || {}).msg || 'انجام نشد.');
				})
				.catch(function(){
					if (btn) { btn.disabled = false; if (busyTxt) btn.textContent = old; }
					onErr('ارتباط برقرار نشد. لطفاً تلفنی تماس بگیرید.');
				});
		}

		/* جستجوی کد */
		function lookup(code){
			tNote.className = 'pz-cw-note';
			tNote.textContent = '';
			ask('pz_msg_track', { ticket: code }, paint, function(m){
				tNote.className = 'pz-cw-note bad';
				tNote.textContent = m;
			}, tGo, 'در حال بررسی…');
		}
		if (tGo) tGo.addEventListener('click', function(){
			var c = (tCode.value || '').trim();
			if (c.length < 4) {
				tNote.className = 'pz-cw-note bad';
				tNote.textContent = 'کد پیگیری را وارد کنید.';
				tCode.focus();
				return;
			}
			lookup(c);
		});
		if (tCode) tCode.addEventListener('keydown', function(e){
			if (e.key === 'Enter') { e.preventDefault(); tGo.click(); }
		});

		/* ارسال پاسخ کاربر در ادامهٔ گفتگو */
		function sendReply(){
			var b = (rBody.value || '').trim();
			if (b.length < 2) { rBody.focus(); return; }
			rNote.className = 'pz-cw-note';
			rNote.textContent = '';
			ask('pz_msg_user_reply', { ticket: current, body: b }, function(d){
				rBody.value = '';
				paint(d);
			}, function(m){
				rNote.className = 'pz-cw-note bad';
				rNote.textContent = m;
			}, rSend, null);
		}
		if (rSend) rSend.addEventListener('click', sendReply);
		if (rBody) rBody.addEventListener('keydown', function(e){
			/* Ctrl+Enter یا Cmd+Enter → ارسال */
			if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); sendReply(); }
		});

		/* کپی کد پیگیری */
		if (copyB) copyB.addEventListener('click', function(){
			var t = ticketEl ? ticketEl.textContent : '';
			if (!t || t === '—') return;
			function done(){
				var o = copyB.textContent;
				copyB.textContent = 'کپی شد ✓';
				setTimeout(function(){ copyB.textContent = o; }, 1800);
			}
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(t).then(done).catch(function(){});
			} else {
				var ta = document.createElement('textarea');
				ta.value = t; ta.style.position = 'fixed'; ta.style.opacity = '0';
				document.body.appendChild(ta); ta.select();
				try { document.execCommand('copy'); done(); } catch(err){}
				document.body.removeChild(ta);
			}
		});

		/* از صفحهٔ تشکر مستقیم به گفتگو */
		if (seeIt) seeIt.addEventListener('click', function(){
			var t = ticketEl ? ticketEl.textContent : '';
			showForm(false);
			showTrack(true);
			if (t && t !== '—') { tCode.value = t; lookup(t); }
		});

		/* ═══════════════════════════════════════════
		   نشست — ادامهٔ خودکار گفتگو · نسخه ۳.۱۱.۰
		   ═══════════════════════════════════════════ */
		var resumeBtn = document.getElementById('pzCwResume'),
		    resumeSub = document.getElementById('pzCwResumeSub'),
		    exitBtn   = document.getElementById('pzCwExit'),
		    hasSession = false;

		/* رفتن مستقیم به گفتگو بدون کد */
		function resume(silent){
			var data = new FormData();
			data.append('action', 'pz_msg_resume');
			data.append('nonce', NONCE);

			return fetch(AJAX, { method:'POST', body:data, credentials:'same-origin' })
				.then(function(r){ return r.json(); })
				.then(function(res){
					if (res.success) {
						hasSession = true;
						if (resumeBtn) {
							resumeBtn.hidden = false;
							if (resumeSub) {
								var d = res.data || {};
								resumeSub.textContent = (d.status || '') +
									(d.ticket ? ' · ' + d.ticket : '');
							}
						}
						if (!silent) {
							showTrack(true);
							paint(res.data || {});
						}
						return true;
					}
					hasSession = false;
					if (resumeBtn) resumeBtn.hidden = true;
					return false;
				})
				.catch(function(){ return false; });
		}

		/* وقتی ویجت باز شد، وجود نشست را بی‌صدا بررسی کن */
		var checked = false;
		btn.addEventListener('click', function(){
			if (!panel.hidden && !checked) {
				checked = true;
				resume(true);
			}
		});

		/* کلیک روی نوار «ادامهٔ گفتگوی شما» */
		if (resumeBtn) resumeBtn.addEventListener('click', function(){
			showTrack(true);
			tNote.className = 'pz-cw-note';
			tNote.textContent = 'در حال باز کردن گفتگو…';
			resume(false).then(function(ok){
				tNote.textContent = '';
				if (!ok) {
					tNote.className = 'pz-cw-note bad';
					tNote.textContent = 'نشست شما تمام شده. کد پیگیری را وارد کنید.';
				}
			});
		});

		/* وقتی وارد نمای پیگیری شد و نشست دارد، مستقیم گفتگو را باز کن */
		var origShowTrack = showTrack;
		showTrack = function(on){
			origShowTrack(on);
			if (on && hasSession && thread.hidden) {
				resume(false);
			}
		};
		if (tBtn) {
			tBtn.addEventListener('click', function(){
				if (hasSession) resume(false);
			});
		}

		/* خروج از گفتگو */
		if (exitBtn) exitBtn.addEventListener('click', function(){
			if (!window.confirm('از این گفتگو خارج می‌شوید؟ برای بازگشت به کد پیگیری نیاز دارید.')) return;
			var data = new FormData();
			data.append('action', 'pz_msg_exit');
			data.append('nonce', NONCE);
			fetch(AJAX, { method:'POST', body:data, credentials:'same-origin' })
				.then(function(){
					hasSession = false;
					current = '';
					try { localStorage.removeItem(KEY); } catch(e){}
					if (resumeBtn) resumeBtn.hidden = true;
					if (tCode) tCode.value = '';
					thread.hidden = true;
					tForm.hidden = false;
					if (tStat) tStat.hidden = true;
					showTrack(false);
				})
				.catch(function(){});
		});

		/* اگر نشست وسط کار منقضی شد، کاربر را به فرم کد برگردان */
		var origPaintErr = null;
		if (rSend) {
			rSend.addEventListener('click', function(){
				/* پس از ۸۰۰ میلی‌ثانیه اگر خطای انقضا بود، برگرد */
				setTimeout(function(){
					if (rNote && rNote.textContent.indexOf('منقضی') > -1) {
						thread.hidden = true;
						tForm.hidden  = false;
						if (tStat) tStat.hidden = true;
						hasSession = false;
						if (resumeBtn) resumeBtn.hidden = true;
						tNote.className = 'pz-cw-note bad';
						tNote.textContent = 'نشست تمام شد. کد پیگیری را وارد کنید.';
						var saved = '';
						try { saved = localStorage.getItem(KEY) || ''; } catch(e){}
						if (saved) tCode.value = saved;
					}
				}, 800);
			});
		}
	})();
	</script>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۶) استایل ویجت
 * ═══════════════════════════════════════════════════ */

add_action( 'wp_enqueue_scripts', function () {

	if ( ! pz_cw_visible() ) return;

	$css = pz_cw_css();
	if ( $css ) {
		wp_add_inline_style( 'pz-main', $css );
	}
}, 20 );

function pz_cw_css() {

	$size = (int) pz_get( 'pz_cw_size', 54 );
	$gapx = (int) pz_get( 'pz_cw_gap_x', 22 );
	$gapy = (int) pz_get( 'pz_cw_gap_y', 18 );
	$w    = (int) pz_get( 'pz_cw_width', 290 );

	return '
	/* 🐛 باگ ۳۸ — نسخه ۳.۹.۳
	   فرم با صفت hidden ساخته می‌شد ولی .pz-cw-form{display:flex}
	   بر آن غلبه می‌کرد و فرم **همیشه** دیده می‌شد.
	   این قاعده باید اول از همه بیاید. */
	.pz-cw [hidden]{display:none!important}

	.pz-cw{position:fixed;z-index:60;
	  --cw-size:' . $size . 'px;--cw-w:' . $w . 'px}
	/* 🐛 باگ ۳۶ — نسخه ۳.۹.۱
	   قبلاً از inset-inline-end/start استفاده کرده بودم که در
	   سایت راست‌چین **برعکس** می‌شود: inline-end یعنی چپ.
	   یعنی کلاس «right» من کاربر را به چپ می‌برد!
	   حالا left و right صریح تا هیچ ابهامی نماند. */
	.pz-cw--right{right:' . $gapx . 'px;left:auto}
	.pz-cw--left{left:' . $gapx . 'px;right:auto}
	/* حالت بالا — زیر هدر می‌نشیند تا روی منو نیفتد */
	.pz-cw--top{top:calc(var(--hdr-top-h,70px) + var(--hdr-sub-h,46px) + ' . $gapy . 'px);bottom:auto}
	.pz-cw--bottom{bottom:' . $gapy . 'px;top:auto}

	.pz-cw-btn{width:var(--cw-size);height:var(--cw-size);border-radius:50%;
	  border:0;cursor:pointer;display:grid;place-items:center;
	  background:linear-gradient(135deg,var(--brand),var(--brand-3));
	  color:#eafff9;box-shadow:0 8px 24px color-mix(in srgb,var(--brand) 42%,transparent);
	  transition:transform .28s,box-shadow .28s}
	.pz-cw-btn:hover{transform:scale(1.07)}
	.pz-cw-btn:focus-visible{outline:3px solid var(--brand-2);outline-offset:3px}
	.pz-cw-ico svg{width:26px;height:26px;display:block}
	.pz-cw-x{display:none;font-size:30px;line-height:1;font-weight:300}
	.pz-cw.is-open .pz-cw-ico{display:none}
	.pz-cw.is-open .pz-cw-x{display:block}

	.pz-cw-panel{width:min(var(--cw-w),calc(100vw - 32px));margin-top:12px;
	  background:var(--surface);color:var(--ink);border:1px solid var(--line);
	  border-radius:18px;box-shadow:var(--shadow-lg);overflow:hidden;
	  animation:pzCwIn .26s ease both}

	/* حالت پایین — کادر باید **بالای** دکمه باز شود، نه زیر آن،
	   وگرنه از پایین صفحه بیرون می‌زند. نسخه ۳.۹.۱ */
	.pz-cw{display:flex;flex-direction:column}
	.pz-cw--bottom .pz-cw-panel{margin-top:0;margin-bottom:12px;order:-1;
	  animation:pzCwUp .26s ease both}
	/* 🔧 نسخه ۳.۹.۳ — خواستهٔ کارفرما: دکمهٔ بستن سمت راست کادر.
	   در حالت راست، دکمه به لبهٔ راست می‌چسبد (margin-left:auto)
	   و در حالت چپ برعکس. از left/right صریح استفاده می‌کنیم
	   چون margin-inline در راست‌چین برعکس می‌شود — درس باگ ۳۶. */
	.pz-cw--right .pz-cw-btn{margin-left:auto;margin-right:0}
	.pz-cw--left  .pz-cw-btn{margin-right:auto;margin-left:0}
	/* ارتفاع کادر از صفحه بیرون نزند */
	.pz-cw--bottom .pz-cw-panel{max-height:calc(100vh - var(--cw-size) - 70px);overflow-y:auto}
	.pz-cw--top    .pz-cw-panel{max-height:calc(100vh - var(--cw-size) - 190px);overflow-y:auto}

	@keyframes pzCwIn{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:none}}
	@keyframes pzCwUp{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}

	.pz-cw-head{padding:16px 18px 14px;border-bottom:1px solid var(--line)}
	.pz-cw-head b{display:block;font-size:15px}
	.pz-cw-head>span{display:block;font-size:12.5px;color:var(--muted);margin-top:3px;line-height:1.9}
	.pz-cw-head small{display:flex;align-items:center;gap:7px;margin-top:9px;
	  font-size:12px;color:var(--muted)}
	.pz-cw-head i{width:7px;height:7px;border-radius:50%;background:#16ad76;
	  box-shadow:0 0 0 3px rgba(22,173,118,.18);flex:0 0 auto}

	.pz-cw-list{padding:10px;display:flex;flex-direction:column;gap:7px}
	.pz-cw-item{display:flex;align-items:center;gap:12px;width:100%;
	  padding:11px 12px;border-radius:13px;border:1px solid transparent;
	  background:transparent;color:var(--ink);cursor:pointer;text-align:right;
	  font:inherit;transition:background .2s,border-color .2s}
	.pz-cw-item:hover{background:color-mix(in srgb,var(--brand) 9%,transparent);
	  border-color:color-mix(in srgb,var(--brand) 26%,transparent)}
	.pz-cw-item:focus-visible{outline:2px solid var(--brand);outline-offset:2px}
	.pz-cw-i{width:40px;height:40px;border-radius:12px;flex:0 0 auto;display:grid;
	  place-items:center;background:color-mix(in srgb,var(--brand) 14%,transparent);
	  color:var(--brand)}
	html[data-theme="dark"] .pz-cw-i{color:var(--brand-2)}
	.pz-cw-i svg{width:21px;height:21px;display:block}
	.pz-cw-t{min-width:0;flex:1}
	.pz-cw-t b{display:block;font-size:13.5px}
	.pz-cw-t>span{display:block;font-size:12px;color:var(--muted);margin-top:2px;
	  overflow:hidden;text-overflow:ellipsis;white-space:nowrap}

	/* ═══ فرم مرحله‌ای — نسخه ۳.۹.۳ ═══ */
	.pz-cw-form{padding:13px 16px 16px;display:flex;flex-direction:column}

	/* سربرگ فرم: بازگشت + شمارهٔ مرحله */
	.pz-cw-fhead{display:flex;align-items:center;justify-content:space-between;
	  gap:10px;margin-bottom:9px}
	.pz-cw-back{background:transparent;border:0;cursor:pointer;color:var(--brand);
	  font:inherit;font-size:12.5px;padding:3px 7px;border-radius:8px;
	  display:inline-flex;align-items:center;gap:5px;transition:background .2s}
	.pz-cw-back:hover{background:color-mix(in srgb,var(--brand) 12%,transparent)}
	html[data-theme="dark"] .pz-cw-back{color:var(--brand-2)}
	.pz-cw-stepno{font-size:11.5px;color:var(--muted);
	  background:color-mix(in srgb,var(--brand) 10%,transparent);
	  padding:3px 10px;border-radius:20px}

	/* نوار پیشرفت */
	.pz-cw-bar{height:4px;border-radius:4px;overflow:hidden;margin-bottom:13px;
	  background:color-mix(in srgb,var(--ink) 11%,transparent)}
	.pz-cw-bar i{display:block;height:100%;width:50%;border-radius:4px;
	  background:linear-gradient(90deg,var(--brand),var(--brand-2));
	  transition:width .32s cubic-bezier(.3,.8,.3,1)}

	/* هر مرحله */
	.pz-cw-step{display:flex;flex-direction:column;animation:pzCwStep .24s ease both}
	@keyframes pzCwStep{from{opacity:0;transform:translateX(-10px)}to{opacity:1;transform:none}}
	.pz-cw-steptitle{margin:0 0 4px;font-size:13.5px;font-weight:700;color:var(--ink)}

	/* خلاصهٔ مرحله‌های قبل */
	.pz-cw-who{display:flex;align-items:center;gap:9px;flex-wrap:wrap;
	  margin:6px 0 10px;padding:8px 11px;border-radius:10px;font-size:12px;
	  background:color-mix(in srgb,var(--brand) 9%,transparent)}
	.pz-cw-who b{font-size:12.5px}
	.pz-cw-who span{color:var(--muted)}
	.pz-cw-wtopic{font-style:normal;font-size:11.5px;padding:2px 9px;border-radius:20px;
	  background:color-mix(in srgb,var(--brand) 18%,transparent);color:var(--ink)}

	/* ═══ انتخاب موضوع — نسخه ۳.۱۲.۰ ═══ */
	.pz-cw-topics{display:flex;flex-direction:column;gap:7px;margin:10px 0 2px}
	.pz-cw-topic{display:flex;align-items:center;gap:11px;width:100%;
	  padding:10px 12px;border-radius:12px;cursor:pointer;text-align:right;
	  font:inherit;color:var(--ink);background:transparent;
	  border:1.5px solid var(--line);transition:border-color .2s,background .2s}
	.pz-cw-topic:hover{border-color:color-mix(in srgb,var(--tc) 55%,transparent);
	  background:color-mix(in srgb,var(--tc) 8%,transparent)}
	.pz-cw-topic:focus-visible{outline:2px solid var(--tc);outline-offset:2px}
	.pz-cw-topic.is-on{border-color:var(--tc);
	  background:color-mix(in srgb,var(--tc) 14%,transparent)}
	.pz-cw-tico{width:34px;height:34px;border-radius:10px;flex:0 0 auto;display:grid;
	  place-items:center;font-size:17px;
	  background:color-mix(in srgb,var(--tc) 20%,transparent)}
	.pz-cw-ttxt{flex:1;min-width:0}
	.pz-cw-ttxt b{display:block;font-size:13px}
	.pz-cw-ttxt span{display:block;font-size:11px;color:var(--muted);margin-top:1px;
	  line-height:1.7}
	.pz-cw-tcheck{width:20px;height:20px;border-radius:50%;flex:0 0 auto;display:grid;
	  place-items:center;font-size:12px;color:#fff;background:var(--tc);
	  opacity:0;transform:scale(.5);transition:opacity .18s,transform .18s}
	.pz-cw-topic.is-on .pz-cw-tcheck{opacity:1;transform:scale(1)}

	.pz-cw-form label{font-size:12px;color:var(--muted);margin-top:9px;margin-bottom:4px}
	.pz-cw-form label b{color:#e0564f;font-weight:400}
	html[data-theme="dark"] .pz-cw-form label b{color:#ff8f8f}
	.pz-cw-form input,.pz-cw-form textarea{width:100%;padding:9px 11px;font:inherit;
	  font-size:13px;border:1px solid var(--line);border-radius:10px;
	  background:var(--bg);color:var(--ink);resize:vertical;transition:border-color .2s}
	.pz-cw-form input:focus,.pz-cw-form textarea:focus{outline:2px solid var(--brand);
	  outline-offset:1px;border-color:transparent}
	.pz-cw-form input.has-err,.pz-cw-form textarea.has-err{border-color:#e0564f}
	.pz-cw-form ::placeholder{color:var(--muted);opacity:.65}

	.pz-cw-hint{margin:9px 0 0;font-size:11.5px;color:var(--muted);line-height:1.85}
	.pz-cw-count{align-self:flex-start;margin-top:5px;font-size:11px;color:var(--muted)}

	.pz-cw-send{margin-top:14px;padding:11px;border:0;border-radius:12px;cursor:pointer;
	  font:inherit;font-weight:700;font-size:13.5px;color:#eafff9;
	  background:linear-gradient(135deg,var(--brand),var(--brand-3));transition:filter .2s}
	.pz-cw-send:hover{filter:brightness(1.08)}
	.pz-cw-send:disabled{opacity:.6;cursor:default}

	/* مرحله ۳ — تشکر */
	.pz-cw-done{align-items:center;text-align:center;padding:14px 4px 6px}
	.pz-cw-check{width:52px;height:52px;border-radius:50%;display:grid;place-items:center;
	  font-size:26px;color:#fff;margin-bottom:13px;
	  background:linear-gradient(135deg,#16ad76,#0f7a54);
	  animation:pzCwPop .4s cubic-bezier(.2,1.5,.4,1) both}
	@keyframes pzCwPop{from{transform:scale(.4);opacity:0}to{transform:scale(1);opacity:1}}
	.pz-cw-done b{font-size:15px}
	.pz-cw-done p{margin:7px 0 0;font-size:12.5px;color:var(--muted);line-height:1.95}
	.pz-cw-again{margin-top:16px;background:transparent;cursor:pointer;font:inherit;
	  font-size:12.5px;color:var(--brand);border:1px solid var(--line);
	  border-radius:10px;padding:8px 15px;transition:background .2s}
	.pz-cw-again:hover{background:color-mix(in srgb,var(--brand) 10%,transparent)}
	html[data-theme="dark"] .pz-cw-again{color:var(--brand-2)}

	.pz-cw-note{margin:10px 0 0;font-size:12.5px;line-height:1.9;min-height:1px}
	.pz-cw-note.ok{color:#16ad76}
	.pz-cw-note.bad{color:#e0564f}
	html[data-theme="dark"] .pz-cw-note.bad{color:#ff8f8f}

	/* ═══ کد پیگیری و گفتگو — نسخه ۳.۱۰.۰ ═══ */
	.pz-cw-ticket{width:100%;margin:16px 0 4px;padding:13px 14px;border-radius:13px;
	  text-align:center;border:1px dashed color-mix(in srgb,var(--brand) 45%,transparent);
	  background:color-mix(in srgb,var(--brand) 8%,transparent)}
	.pz-cw-tl{display:block;font-size:11.5px;color:var(--muted)}
	.pz-cw-trow{display:flex;align-items:center;justify-content:center;gap:9px;margin:7px 0 6px}
	.pz-cw-trow b{font-size:21px;font-weight:800;letter-spacing:2.5px;color:var(--brand)}
	html[data-theme="dark"] .pz-cw-trow b{color:var(--brand-2)}
	.pz-cw-copy{background:transparent;border:1px solid var(--line);border-radius:8px;
	  cursor:pointer;font:inherit;font-size:11.5px;padding:4px 10px;color:var(--ink-2);
	  transition:background .2s;white-space:nowrap}
	.pz-cw-copy:hover{background:color-mix(in srgb,var(--brand) 12%,transparent)}
	.pz-cw-tnote{display:block;font-size:11px;color:var(--muted);line-height:1.85}
	.pz-cw-seeit{margin-top:13px;padding:10px 18px;border:0;border-radius:11px;cursor:pointer;
	  font:inherit;font-weight:700;font-size:13px;color:#eafff9;
	  background:linear-gradient(135deg,var(--brand),var(--brand-3))}
	.pz-cw-seeit:hover{filter:brightness(1.08)}

	/* نمای پیگیری */
	.pz-cw-track-view{padding:13px 16px 16px;display:flex;flex-direction:column}
	.pz-cw-track-view label{font-size:12px;color:var(--muted);margin-bottom:4px;display:block}
	.pz-cw-track-view input{width:100%;padding:11px;font:inherit;font-size:16px;
	  font-weight:700;letter-spacing:2.5px;text-align:center;text-transform:uppercase;
	  border:1px solid var(--line);border-radius:10px;background:var(--bg);color:var(--ink)}
	.pz-cw-track-view input:focus{outline:2px solid var(--brand);outline-offset:1px;
	  border-color:transparent}
	.pz-cw-stepno.is-wait{background:rgba(215,154,43,.16);color:#c98a1f}
	.pz-cw-stepno.is-done{background:rgba(22,173,118,.16);color:#0f7a54}
	html[data-theme="dark"] .pz-cw-stepno.is-wait{color:#f5bf63}
	html[data-theme="dark"] .pz-cw-stepno.is-done{color:#6fdfae}

	.pz-cw-tinfo{display:flex;align-items:center;gap:8px;flex-wrap:wrap;
	  padding-bottom:9px;margin-bottom:9px;border-bottom:1px solid var(--line)}
	.pz-cw-tinfo b{font-size:14px;letter-spacing:1.5px;color:var(--brand)}
	html[data-theme="dark"] .pz-cw-tinfo b{color:var(--brand-2)}
	.pz-cw-tinfo span{font-size:12px;color:var(--muted)}

	/* حباب‌های گفتگو */
	.pz-cw-msgs{display:flex;flex-direction:column;gap:9px;max-height:260px;
	  overflow-y:auto;padding:2px 2px 4px;scrollbar-width:thin}
	.pz-cw-msg{max-width:88%;padding:9px 12px;border-radius:14px;
	  animation:pzCwMsg .22s ease both}
	@keyframes pzCwMsg{from{opacity:0;transform:translateY(5px)}to{opacity:1;transform:none}}
	.pz-cw-msg.is-user{align-self:flex-start;border-bottom-right-radius:5px;
	  background:color-mix(in srgb,var(--ink) 8%,transparent)}
	.pz-cw-msg.is-staff{align-self:flex-end;border-bottom-left-radius:5px;
	  background:color-mix(in srgb,var(--brand) 15%,transparent);
	  border:1px solid color-mix(in srgb,var(--brand) 28%,transparent)}
	.pz-cw-mwho{display:block;font-size:10.5px;font-weight:700;color:var(--muted);
	  margin-bottom:3px}
	.pz-cw-msg.is-staff .pz-cw-mwho{color:var(--brand)}
	html[data-theme="dark"] .pz-cw-msg.is-staff .pz-cw-mwho{color:var(--brand-2)}
	.pz-cw-mtxt{margin:0;font-size:12.8px;line-height:1.95;white-space:pre-wrap;
	  overflow-wrap:anywhere}
	.pz-cw-mtime{display:block;margin-top:4px;font-size:10px;color:var(--muted);opacity:.8}

	/* کادر پاسخ کاربر */
	.pz-cw-reply{display:flex;gap:7px;align-items:flex-end;margin-top:11px;
	  padding-top:11px;border-top:1px solid var(--line)}
	.pz-cw-reply textarea{flex:1;min-width:0;padding:9px 11px;font:inherit;font-size:12.5px;
	  border:1px solid var(--line);border-radius:11px;background:var(--bg);
	  color:var(--ink);resize:none;max-height:110px}
	.pz-cw-reply textarea:focus{outline:2px solid var(--brand);outline-offset:1px;
	  border-color:transparent}
	.pz-cw-rsend{width:40px;height:40px;flex:0 0 auto;border:0;border-radius:11px;
	  cursor:pointer;display:grid;place-items:center;color:#eafff9;
	  background:linear-gradient(135deg,var(--brand),var(--brand-3));transition:filter .2s}
	.pz-cw-rsend:hover{filter:brightness(1.1)}
	.pz-cw-rsend:disabled{opacity:.55;cursor:default}
	.pz-cw-rsend svg{width:19px;height:19px;transform:scaleX(-1)}

	.pz-cw-sronly{position:absolute;width:1px;height:1px;overflow:hidden;
	  clip:rect(0 0 0 0);white-space:nowrap}

	/* ═══ نوار ادامهٔ گفتگو — نسخه ۳.۱۱.۰ ═══ */
	.pz-cw-resume{display:flex;align-items:center;gap:10px;width:calc(100% - 20px);
	  margin:10px 10px 0;padding:11px 13px;border-radius:13px;cursor:pointer;
	  font:inherit;text-align:right;color:var(--ink);
	  background:color-mix(in srgb,var(--brand) 13%,transparent);
	  border:1px solid color-mix(in srgb,var(--brand) 38%,transparent);
	  transition:background .2s;animation:pzCwMsg .25s ease both}
	.pz-cw-resume:hover{background:color-mix(in srgb,var(--brand) 20%,transparent)}
	.pz-cw-rdot{width:9px;height:9px;border-radius:50%;flex:0 0 auto;background:#16ad76;
	  box-shadow:0 0 0 4px rgba(22,173,118,.18);animation:pzCwPulse 2.2s ease-in-out infinite}
	@keyframes pzCwPulse{0%,100%{opacity:1}50%{opacity:.45}}
	.pz-cw-rtxt{flex:1;min-width:0}
	.pz-cw-rtxt b{display:block;font-size:13px}
	.pz-cw-rtxt span{display:block;font-size:11px;color:var(--muted);margin-top:2px;
	  overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
	.pz-cw-rarrow{color:var(--brand);font-size:16px;flex:0 0 auto}
	html[data-theme="dark"] .pz-cw-rarrow{color:var(--brand-2)}

	/* دکمهٔ خروج از گفتگو */
	.pz-cw-exit{margin-right:auto;margin-left:0;background:transparent;cursor:pointer;
	  font:inherit;font-size:11px;color:var(--muted);border:1px solid var(--line);
	  border-radius:7px;padding:3px 9px;transition:color .2s,border-color .2s}
	.pz-cw-exit:hover{color:#e0564f;border-color:#e0564f}

	/* تلهٔ ربات — از چشم و صفحه‌خوان پنهان ولی برای ربات قابل دیدن */
	.pz-cw-trap{position:absolute;width:1px;height:1px;overflow:hidden;
	  clip:rect(0 0 0 0);white-space:nowrap}

	@media(max-width:600px){
	  .pz-cw{--cw-size:48px}
	  /* نسخه ۳.۹.۱ — left/right صریح مثل دسکتاپ */
	  .pz-cw--right{right:14px;left:auto}
	  .pz-cw--left{left:14px;right:auto}
	  .pz-cw-panel{width:min(var(--cw-w),calc(100vw - 28px))}
	}
	@media(prefers-reduced-motion:reduce){
	  .pz-cw *{animation:none!important;transition:none!important}
	}
	@media print{.pz-cw{display:none!important}}
	';
}


/* ═══════════════════════════════════════════════════
 *  ۷) تنظیمات در سفارشی‌ساز
 * ═══════════════════════════════════════════════════ */

add_action( 'customize_register', function ( $wp ) {

	$wp->add_section( 'pz_contact_widget', [
		'title'       => '💬 ویجت تماس شناور',
		'priority'    => 20,
		'description' => 'دکمهٔ گرد گوشهٔ صفحه با راه‌های ارتباطی. همه‌چیز قابل تغییر است.',
	] );

	$S = 'pz_contact_widget';

	/* ── روشن/خاموش ── */
	$checks = [
		'pz_cw_on'       => [ 'نمایش ویجت', 'خاموش کردن این گزینه، ویجت را از کل سایت برمی‌دارد.' ],
		'pz_cw_on_hr'    => [ 'نمایش در سامانه خدمات کارکنان رفاه‌یار', 'اگر خاموش کنید، در صفحهٔ /hr/ دیده نمی‌شود.' ],
		'pz_cw_phone_on' => [ '📞 نمایش تماس تلفنی', '' ],
		'pz_cw_email_on' => [ '✉️ نمایش ایمیل', '' ],
		'pz_cw_chat_on'  => [ '💬 نمایش فرم پیام آنلاین', 'پیام‌ها در پیشخوان ← 💬 پیام‌ها دیده می‌شوند.' ],
		/* نسخه ۳.۱۱.۰ */
		'pz_cw_sess_on'  => [ '🔓 ادامهٔ خودکار گفتگو', 'کاربر تا پایان مدت نشست بدون کد پیگیری گفتگویش را می‌بیند. اگر خاموش شود، هر بار باید کد بزند.' ],
	];
	foreach ( $checks as $k => $m ) {
		$wp->add_setting( $k, [
			'default'           => pz_default( $k ),
			'sanitize_callback' => 'wp_validate_boolean',
		] );
		$wp->add_control( $k, [
			'label'       => $m[0],
			'description' => $m[1],
			'section'     => $S,
			'type'        => 'checkbox',
		] );
	}

	/* ── متن‌ها ── */
	$texts = [
		'pz_cw_title'      => [ 'عنوان بالای ویجت', 'text' ],
		'pz_cw_sub'        => [ 'توضیح کوتاه', 'text' ],
		'pz_cw_hours'      => [ 'ساعت کاری', 'text' ],
		'pz_cw_phone'      => [ 'شمارهٔ تلفن', 'text' ],
		'pz_cw_ext'        => [ 'شمارهٔ داخلی', 'text' ],
		'pz_cw_email'      => [ 'آدرس ایمیل', 'email' ],
		'pz_cw_chat_label' => [ 'عنوان دکمهٔ پیام', 'text' ],
		'pz_cw_chat_desc'  => [ 'توضیح دکمهٔ پیام', 'text' ],
		'pz_cw_thanks'     => [ 'پیام تشکر پس از ارسال', 'textarea' ],
		/* نسخه ۳.۱۰.۰ — پیگیری */
		'pz_cw_track_label' => [ 'عنوان دکمهٔ پیگیری', 'text' ],
		'pz_cw_track_desc'  => [ 'توضیح دکمهٔ پیگیری', 'text' ],
		/* نسخه ۳.۱۲.۰ — موضوع سؤال */
		'pz_cw_topic_title' => [ '— عنوان مرحلهٔ موضوع', 'text' ],
		'pz_cw_topic_sub'   => [ '— راهنمای مرحلهٔ موضوع', 'text' ],
		'pz_cw_tp1'  => [ 'موضوع ۱ — عنوان', 'text' ],
		'pz_cw_tp1d' => [ 'موضوع ۱ — توضیح', 'text' ],
		'pz_cw_tp2'  => [ 'موضوع ۲ — عنوان', 'text' ],
		'pz_cw_tp2d' => [ 'موضوع ۲ — توضیح', 'text' ],
		'pz_cw_tp3'  => [ 'موضوع ۳ — عنوان', 'text' ],
		'pz_cw_tp3d' => [ 'موضوع ۳ — توضیح', 'text' ],
		'pz_cw_tp4'  => [ 'موضوع ۴ — عنوان', 'text' ],
		'pz_cw_tp4d' => [ 'موضوع ۴ — توضیح', 'text' ],
	];
	foreach ( $texts as $k => $m ) {
		$wp->add_setting( $k, [
			'default'           => pz_default( $k ),
			'sanitize_callback' => $m[1] === 'email' ? 'sanitize_email' : 'sanitize_text_field',
		] );
		$wp->add_control( $k, [
			'label'   => $m[0],
			'section' => $S,
			'type'    => $m[1] === 'email' ? 'text' : $m[1],
		] );
	}

	/* ── موقعیت ── */
	$wp->add_setting( 'pz_cw_side', [
		'default'           => pz_default( 'pz_cw_side' ),
		'sanitize_callback' => 'sanitize_text_field',
	] );
	$wp->add_control( 'pz_cw_side', [
		'label'   => 'سمت صفحه',
		'section' => $S,
		'type'    => 'select',
		'choices' => [ 'right' => 'راست', 'left' => 'چپ' ],
	] );

	$wp->add_setting( 'pz_cw_pos', [
		'default'           => pz_default( 'pz_cw_pos' ),
		'sanitize_callback' => 'sanitize_text_field',
	] );
	$wp->add_control( 'pz_cw_pos', [
		'label'       => 'بالا یا پایین',
		'description' => 'در حالت «بالا» خودکار زیر هدر می‌نشیند تا روی منو نیفتد.',
		'section'     => $S,
		'type'        => 'select',
		'choices'     => [ 'top' => 'بالا', 'bottom' => 'پایین' ],
	] );

	/* ── اندازه‌ها ── */
	$nums = [
		'pz_cw_size'     => [ 'اندازهٔ دکمه (px)', 40, 80 ],
		'pz_cw_width'    => [ 'عرض کادر (px)', 220, 400 ],
		'pz_cw_gap_x'    => [ 'فاصله از کنار (px)', 0, 120 ],
		'pz_cw_gap_y'    => [ 'فاصله عمودی (px)', 0, 200 ],
		'pz_cw_throttle' => [ 'فاصلهٔ مجاز بین دو پیام (ثانیه)', 0, 600 ],
		/* نسخه ۳.۱۱.۰ — مدت نشست */
		'pz_cw_sess_min' => [ 'مدت ادامهٔ خودکار گفتگو (دقیقه)', 1, 10080 ],
	];
	foreach ( $nums as $k => $m ) {
		$wp->add_setting( $k, [
			'default'           => pz_default( $k ),
			'sanitize_callback' => 'absint',
		] );
		$wp->add_control( $k, [
			'label'       => $m[0],
			'section'     => $S,
			'type'        => 'number',
			'input_attrs' => [ 'min' => $m[1], 'max' => $m[2], 'step' => 1 ],
		] );
	}
} );
