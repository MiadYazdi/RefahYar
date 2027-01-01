<?php
/**
 * پردازش فرم‌های سامانه ارزیابی
 *
 * ورود · خروج · تغییر رمز · ثبت ارزیابی
 *
 * ⚠️ همهٔ ورودی‌ها اینجا پاک‌سازی می‌شوند. هیچ فایل قالبی
 *    مستقیم به $_POST دست نمی‌زند.
 *
 * @package RefahYar
 * @since   2.3.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * وضعیت صفحه — نتیجهٔ پردازش
 *
 * قالب این را می‌خواند و تصمیم می‌گیرد چه نشان دهد.
 */
function pz_hr_state() {
	static $state = null;

	if ( $state !== null ) return $state;

	$state = [
		'step'    => 'login',   // login · password · dashboard · rate · done
		'error'   => '',
		'notice'  => '',
		'scores'  => [],
		'target'  => '',        // کد ملی کسی که ارزیابی می‌شود
		'kind'    => '',        // self · manager
	];

	return $state;
}

/**
 * تنظیم وضعیت
 */
function pz_hr_set_state( $key, $value ) {
	$s = pz_hr_state();
	$s[ $key ] = $value;

	/* چون static است، با ارجاع کار نمی‌کند — دوباره می‌نویسیم */
	$GLOBALS['pz_hr_state_override'][ $key ] = $value;
}

/**
 * پردازش اصلی — روی template_redirect اجرا می‌شود
 *
 * چرا template_redirect؟ چون قبل از خروجی HTML است و
 * می‌توانیم wp_safe_redirect بزنیم بدون خطای headers already sent.
 */
function pz_hr_handle() {

	if ( ! isset( $_POST['pz_hr_action'] ) ) return;

	$action = sanitize_text_field( wp_unslash( $_POST['pz_hr_action'] ) );
	$nonce  = $_POST['pz_hr_nonce'] ?? '';

	/* 🚪 نسخه ۳.۷۱.۰ — خروج هرگز نباید شکست بخورد
	 *
	 * کارفرما: «تو گوشی دکمه خروج می‌زنم، هیچ اتفاقی نمی‌افته».
	 * ریشه: نشانهٔ امنیتی (nonce) وردپرس بعد از ۱۲ تا ۲۴ ساعت منقضی
	 * می‌شود. روی گوشی، برگهٔ سامانه روزها باز می‌ماند — پس نشانهٔ
	 * داخل صفحه کهنه است و همین شرط، خروج را رد می‌کرد.
	 * روی کامپیوتر چون صفحه بیشتر تازه می‌شود، کمتر پیش می‌آمد.
	 *
	 * حالا به‌جای پیام خطا، کارتِ «تأیید خروج» با نشانهٔ تازه نشان
	 * داده می‌شود؛ یعنی کاربر هیچ‌وقت گیر نمی‌افتد. */
	if ( ! wp_verify_nonce( $nonce, 'pz_hr_' . $action ) ) {

		if ( $action === 'logout' ) {
			$GLOBALS['pz_hr_logout_ask'] = true;
			return;
		}

		/* 🛟 نسخه ۳.۹۰.۰ — کار کاربر نباید از بین برود
		 *
		 * تا پیش از این، با منقضی شدن نشانهٔ امنیتی تابع فوراً
		 * برمی‌گشت و `pz_hr_scores` ست نمی‌شد؛ یعنی فرم دوباره از
		 * روی پیش‌نویس قدیمی پر می‌شد و همهٔ ستاره‌هایی که کاربر
		 * زده بود می‌پرید. (همین باگ در ۳.۷۱.۰ روی دکمهٔ «خروج» بود.)
		 *
		 * حالا نمره‌های همین ارسال نگه داشته می‌شوند تا کاربر فقط
		 * یک‌بار دیگر دکمه را بزند. */
		if ( $action === 'rate' ) {
			$keep = [];
			foreach ( $_POST as $k => $v ) {
				if ( strpos( $k, 'kpi_' ) === 0 ) {
					$keep[ (int) substr( $k, 4 ) ] = (int) $v;
				}
			}
			if ( $keep ) $GLOBALS['pz_hr_scores'] = $keep;

			$GLOBALS['pz_hr_error'] = 'نشست شما منقضی شده بود — '
				. 'نمره‌هایی که زده بودید حفظ شد. یک‌بار دیگر «ثبت نهایی» را بزنید.';
			return;
		}

		$GLOBALS['pz_hr_error'] = 'نشست شما منقضی شده. لطفاً صفحه را تازه کنید.';
		return;
	}

	/* 🧪 ۶.۱۲.۰ — حالت آزمایشی ارزیابی عملکرد.
	   🔴 درس ۱۲۰: پنهان‌کردن دکمه کافی نیست؛ با POST دستی هم می‌شد
	   ارزیابی ثبت یا حذف کرد. ورود · خروج · تغییر رمز باز می‌مانند. */
	if ( in_array( $action, [ 'rate', 'del_eval' ], true )
	     && function_exists( 'pz_hr_can_eval' ) && ! pz_hr_can_eval() ) {
		$GLOBALS['pz_hr_error'] = pz_hr_eval_beta_deny();
		return;
	}

	switch ( $action ) {
		case 'login':     pz_hr_do_login();     break;
		case 'logout':    pz_hr_do_logout();    break;
		case 'chpass':    pz_hr_do_chpass();    break;
		case 'rate':      pz_hr_do_rate();      break;
		/* 🗑 ۳.۹۲.۰ — حذف یک ارزیابی (فقط hr و ceo) */
		case 'del_eval':  pz_hr_do_del_eval();  break;
		/* 🔑 ۳.۹۴.۰ — بازنشانی رمز یک نفر روی کد ملی */
		case 'rst_pass':  pz_hr_do_reset_pass(); break;
		/* 🔑 ۶.۱۳.۰ — بازنشانی رمز همهٔ کارکنان (خواستهٔ کارفرما) */
		case 'rst_all':   pz_hr_do_reset_all();  break;
	}
}
add_action( 'template_redirect', 'pz_hr_handle', 5 );

/**
 * ورود
 */
function pz_hr_do_login() {

	/* محدودیت تلاش */
	if ( ! pz_hr_can_try() ) {
		$m = pz_hr_lock_minutes();
		$GLOBALS['pz_hr_error'] = sprintf(
			'به دلیل تلاش‌های ناموفق، ورود موقتاً بسته است. %s دقیقهٔ دیگر تلاش کنید.',
			pz_sv_fa_num( $m )
		);
		return;
	}

	$nid  = pz_hr_digits( wp_unslash( $_POST['pz_hr_nid'] ?? '' ) );
	$pass = (string) ( $_POST['pz_hr_pass'] ?? '' );

	if ( $nid === '' || $pass === '' ) {
		$GLOBALS['pz_hr_error'] = 'کد ملی و رمز عبور را وارد کنید.';
		return;
	}

	$nid   = str_pad( $nid, 10, '0', STR_PAD_LEFT );
	$staff = pz_hr_staff( $nid );

	/* ⚠️ پیام خطا عمداً یکسان است — تا معلوم نشود کدام کد ملی
	   در سامانه هست و کدام نیست (جلوگیری از شمارش کاربران) */
	$fail = 'کد ملی یا رمز عبور نادرست است.';

	if ( ! $staff ) {
		pz_hr_bad_try( $nid );   /* ۳.۷۷.۰ — کد ملی ثبت شود تا در «قفل‌های ورود» دیده شود */
		$GLOBALS['pz_hr_error'] = $fail;
		return;
	}

	if ( (int) $staff['active'] !== 1 ) {
		pz_hr_bad_try( $nid );   /* ۳.۷۷.۰ — کد ملی ثبت شود تا در «قفل‌های ورود» دیده شود */
		$GLOBALS['pz_hr_error'] = 'حساب شما غیرفعال است. با واحد منابع انسانی تماس بگیرید.';
		return;
	}

	if ( $staff['pass_hash'] === '' ) {
		$GLOBALS['pz_hr_error'] = 'برای شما هنوز رمز عبور ساخته نشده. '
			. 'با واحد منابع انسانی تماس بگیرید.';
		return;
	}

	if ( ! pz_hr_check_pass( $pass, $staff['pass_hash'] ) ) {
		pz_hr_bad_try( $nid );   /* ۳.۷۷.۰ — کد ملی ثبت شود تا در «قفل‌های ورود» دیده شود */
		$GLOBALS['pz_hr_error'] = $fail;
		return;
	}

	pz_hr_clear_try();
	pz_hr_login( $nid );

	/* بعد از ورود موفق redirect می‌زنیم تا رفرش صفحه
	   فرم را دوباره نفرستد */
	wp_safe_redirect( add_query_arg( 'ok', '1', pz_hr_page_url() ) );
	exit;
}

/**
 * خروج
 */
function pz_hr_do_logout() {
	pz_hr_logout();
	/* 🚪 ۳.۶۷.۰ — نشانی خروج از نشانی ورود جدا شد (?bye=1)
	   تا هم پیام «خارج شدید» نشان دهیم، هم اگر روزی باز مشکلی بود
	   از روی نشانی بفهمیم کدام مسیر اجرا شده است. */
	wp_safe_redirect( add_query_arg( 'bye', '1', pz_hr_page_url() ) );
	exit;
}

/**
 * 🚪 خروج با پیوند امن (GET) — نسخه ۳.۶۷.۰
 *
 * چرا؟ متن کارفرما: «دکمه رو میزنم، میخوره آدرس refahyar.example.ir/hr/?ok=1
 * میاره ولی نمیره بیرون». نشانی ?ok=1 یعنی مرورگرِ گوشی به‌جای
 * «خروج»، فرم **ورود** را دوباره فرستاده بود (رفتار شناخته‌شدهٔ
 * ارسال دوبارهٔ فرم POST در مرورگرهای موبایل).
 *
 * با پیوند GET دیگر هیچ فرمی در کار نیست که دوباره ارسال شود.
 */
function pz_hr_logout_url() {
	return wp_nonce_url(
		add_query_arg( 'pz_hr_logout', '1', pz_hr_page_url() ),
		'pz_hr_logout_link',
		'pz_hr_key'
	);
}

add_action( 'template_redirect', function () {

	if ( empty( $_GET['pz_hr_logout'] ) ) return;

	if ( wp_verify_nonce( $_GET['pz_hr_key'] ?? '', 'pz_hr_logout_link' ) ) {
		pz_hr_logout();
		wp_safe_redirect( add_query_arg( 'bye', '1', pz_hr_page_url() ) );
		exit;
	}

	/* 🔴 نسخه ۳.۷۱.۰ — اعتراف و اصلاح
	 *
	 * اینجا قبلاً فقط نوشته بودم `return;  // بی‌صدا رد شود`.
	 * یعنی اگر نشانهٔ امنیتی کهنه بود (برگهٔ باز روی گوشی · صفحهٔ
	 * کش‌شده)، دکمهٔ خروج **هیچ کاری نمی‌کرد و هیچ پیامی هم نمی‌داد** —
	 * دقیقاً همان «می‌زنم، هیچ اتفاقی نمی‌افته» کارفرما.
	 *
	 * درس: هیچ کنش کاربر نباید بی‌صدا شکست بخورد. */
	$GLOBALS['pz_hr_logout_ask'] = true;
}, 4 );

/**
 * 🚪 خروج اضطراری — نسخه ۳.۷۱.۰
 *
 * فقط از روی کارتِ «تأیید خروج» و فقط با POST (پس نه پیش‌واکشی مرورگر
 * آن را صدا می‌زند و نه با دکمهٔ بازگشت دوباره ارسال می‌شود، چون بعدش
 * بازگردانی به ?bye=1 انجام می‌شود).
 *
 * چرا بدون نشانهٔ امنیتی؟ چون این آخرین حلقهٔ نجات است: اگر سامانهٔ
 * نشانه‌ها به هر دلیلی کار نکند، کاربر باید بتواند خارج شود.
 * بدترین سوءاستفادهٔ ممکن این است که کسی کاربر را «خارج» کند —
 * که زیانی ندارد و از گیر افتادن کاربر بسیار کم‌خطرتر است.
 */
add_action( 'template_redirect', function () {

	if ( empty( $_POST['pz_hr_logout_force'] ) ) return;

	pz_hr_logout();
	wp_safe_redirect( add_query_arg( 'bye', '1', pz_hr_page_url() ) );
	exit;
}, 3 );

/**
 * تغییر رمز
 */
function pz_hr_do_chpass() {
	$me = pz_hr_current();
	if ( ! $me ) {
		$GLOBALS['pz_hr_error'] = 'ابتدا وارد شوید.';
		return;
	}

	$old = (string) ( $_POST['pz_hr_old'] ?? '' );
	$p1  = (string) ( $_POST['pz_hr_new1'] ?? '' );
	$p2  = (string) ( $_POST['pz_hr_new2'] ?? '' );

	/* اگر اجبار به تغییر دارد، رمز قبلی را نمی‌پرسیم
	   (چون همان رمزی است که منابع انسانی داده) */
	if ( (int) $me['must_change'] !== 1 ) {
		if ( ! pz_hr_check_pass( $old, $me['pass_hash'] ) ) {
			$GLOBALS['pz_hr_error'] = 'رمز فعلی نادرست است.';
			return;
		}
	}

	$min = (int) pz_hr_opt( 'min_pass_len' );
	if ( mb_strlen( $p1 ) < $min ) {
		$GLOBALS['pz_hr_error'] = sprintf(
			'رمز جدید حداقل %s نویسه باشد.', pz_sv_fa_num( $min ) );
		return;
	}

	if ( $p1 !== $p2 ) {
		$GLOBALS['pz_hr_error'] = 'دو رمز جدید یکسان نیستند.';
		return;
	}

	/* رمز جدید نباید همان قبلی باشد */
	if ( pz_hr_check_pass( $p1, $me['pass_hash'] ) ) {
		$GLOBALS['pz_hr_error'] = 'رمز جدید با رمز فعلی یکی است.';
		return;
	}

	/* ⭐ نسخه ۲.۷.۰ — رمز جدید نباید کد ملی باشد
	   چون رمز اولیه کد ملی است و کد ملی عمومی است، اگر کاربر
	   دوباره همان را بگذارد امنیتی به دست نمی‌آید. */
	if ( $p1 === (string) $me['nid'] ) {
		$GLOBALS['pz_hr_error'] =
			'رمز جدید نمی‌تواند کد ملی شما باشد — کد ملی عمومی است. رمز دیگری انتخاب کنید.';
		return;
	}

	global $wpdb;
	$wpdb->update( pz_hr_table( 'staff' ), [
		'pass_hash'   => pz_hr_hash( $p1 ),
		'must_change' => 0,
	], [ 'nid' => $me['nid'] ] );

	/* 🚀 ۳.۷۳.۰ — حافظهٔ موقت کارکنان تازه شود */
	if ( function_exists( 'pz_hr_staff_cache_clear' ) ) pz_hr_staff_cache_clear();

	pz_hr_log( 'change_pass', 'staff', 0, $me['nid'] );

	wp_safe_redirect( add_query_arg( 'pw', '1', pz_hr_page_url() ) );
	exit;
}

/**
 * ثبت ارزیابی
 */
function pz_hr_do_rate() {
	$me = pz_hr_current();
	if ( ! $me ) {
		$GLOBALS['pz_hr_error'] = 'ابتدا وارد شوید.';
		return;
	}

	$target = pz_hr_digits( wp_unslash( $_POST['pz_hr_target'] ?? '' ) );
	$kind   = ( ( $_POST['pz_hr_kind'] ?? '' ) === 'self' ) ? 'self' : 'manager';
	$draft  = ! empty( $_POST['pz_hr_draft'] );

	if ( $target ) $target = str_pad( $target, 10, '0', STR_PAD_LEFT );

	/* 🔴 مهم‌ترین بررسی امنیتی */
	if ( ! pz_hr_can_rate( $target, $kind ) ) {
		$GLOBALS['pz_hr_error'] = 'شما اجازهٔ ثبت این ارزیابی را ندارید.';
		return;
	}

	$period = pz_hr_active_period();
	if ( ! $period ) {
		$GLOBALS['pz_hr_error'] = 'در حال حاضر دورهٔ ارزیابی بازی وجود ندارد.';
		return;
	}

	$staff = pz_hr_staff( $target );
	$form  = pz_hr_form_for_kind( $staff, $kind );

	if ( ! $form ) {
		$GLOBALS['pz_hr_error'] = 'فرم ارزیابی مناسبی برای این شخص تعریف نشده.';
		return;
	}

	$kpis = pz_hr_kpis( $form['id'] );
	if ( ! $kpis ) {
		$GLOBALS['pz_hr_error'] = 'این فرم هنوز شاخصی ندارد. '
			. 'با واحد منابع انسانی تماس بگیرید.';
		return;
	}

	/* ---------- جمع‌آوری نمره‌ها ---------- */
	$scores  = [];
	$missing = 0;

	foreach ( $kpis as $k ) {
		$v = (int) ( $_POST[ 'kpi_' . $k['id'] ] ?? 0 );
		$max = (int) $k['max_stars'] ?: 5;

		if ( $v < 1 || $v > $max ) {
			$missing++;
			continue;
		}
		$scores[ $k['id'] ] = $v;
	}

	/* پیش‌نویس می‌تواند ناقص باشد، ثبت نهایی نه */
	/* پیش‌نویس خاموش شده؟ */
	if ( $draft && ! pz_hr_opt( 'allow_draft' ) ) $draft = false;

	/* کادرهای تشریحی اجباری */
	if ( ! $draft && pz_hr_opt( 'notes_required' ) ) {
		$nc = (int) pz_hr_opt( 'notes_count' );
		$fields = [ 'pz_hr_strengths', 'pz_hr_improvements', 'pz_hr_suggestion' ];
		for ( $bi = 0; $bi < min( $nc, 3 ); $bi++ ) {
			if ( trim( (string) ( $_POST[ $fields[ $bi ] ] ?? '' ) ) === '' ) {
				$GLOBALS['pz_hr_error'] = 'پر کردن کادرهای تشریحی الزامی است.';
				$GLOBALS['pz_hr_scores'] = $scores;
				return;
			}
		}
	}

	if ( ! $draft && $missing > 0 ) {
		$GLOBALS['pz_hr_error'] = sprintf(
			'به %s شاخص هنوز نمره نداده‌اید.',
			pz_sv_fa_num( $missing )
		);
		$GLOBALS['pz_hr_scores'] = $scores;
		return;
	}

	$calc = pz_hr_calc_score( $scores, $form['id'] );

	/* ✅ نسخه ۳.۹۱.۰ — تأیید درجا
	 *
	 * خواستهٔ کارفرما:
	 *   «چرا تو پنل باید تایید بشه؟ اینجوری هردفعه باید برم من تایید
	 *    کنم. نه اینجوری نزار، نمیخواد تایید بشه، درجا تایید بشه.»
	 *
	 * با روشن بودن این کلید (پیش‌فرض روشن)، «ثبت نهایی» مستقیم
	 * وضعیت `approved` می‌گیرد؛ یعنی:
	 *   · دیگر کسی لازم نیست در پیشخوان تأیید کند
	 *   · ارزیابی همان لحظه **قفل** می‌شود (خواستهٔ «قفل بشه»)
	 *   · کارمند هم بلافاصله نتیجه را می‌بیند، چون تنظیم
	 *     `staff_sees_after` پیش‌فرض روی «بعد از تأیید» است
	 *
	 * 🔴 راه برگشت: اگر لازم شد ارزیابی اصلاح شود، ناظر از
	 * «تأیید ارزیابی‌ها» دکمهٔ «برگشت برای اصلاح» را می‌زند.
	 */
	$auto_ok = (bool) pz_hr_opt( 'auto_approve' );

	$row = [
		'period_id'    => (int) $period['id'],
		'staff_nid'    => $target,
		'rater_nid'    => $me['nid'],
		'kind'         => $kind,
		'form_id'      => (int) $form['id'],
		'status'       => $draft ? 'draft' : ( $auto_ok ? 'approved' : 'submitted' ),
		'total_score'  => $calc['total'],
		'max_score'    => $calc['max'],
		'percent'      => $calc['percent'],
		'strengths'    => mb_substr( sanitize_textarea_field(
			wp_unslash( $_POST['pz_hr_strengths'] ?? '' ) ), 0, 1000 ),
		'improvements' => mb_substr( sanitize_textarea_field(
			wp_unslash( $_POST['pz_hr_improvements'] ?? '' ) ), 0, 1000 ),
		'rater_note'   => mb_substr( sanitize_textarea_field(
			wp_unslash( $_POST['pz_hr_note'] ?? '' ) ), 0, 1000 ),
		/* کادر سوم — تصمیم کارفرما: «اگر سند سه تا گفته، سه تاش کن» */
		'suggestion'   => mb_substr( sanitize_textarea_field(
			wp_unslash( $_POST['pz_hr_suggestion'] ?? '' ) ), 0, 1000 ),
		'updated_at'   => current_time( 'mysql' ),
	];

	if ( ! $draft ) {
		$row['submitted_at'] = current_time( 'mysql' );
		/* تأیید درجا → تاریخ تأیید هم همین لحظه */
		if ( $auto_ok ) $row['approved_at'] = current_time( 'mysql' );
	}

	global $wpdb;
	$evals = pz_hr_table( 'evals' );

	/* آیا قبلاً ثبت شده؟ */
	$exists = $wpdb->get_row( $wpdb->prepare(
		"SELECT id, status FROM {$evals}
		 WHERE period_id = %d AND staff_nid = %s AND kind = %s AND rater_nid = %s",
		$period['id'], $target, $kind, $me['nid']
	), ARRAY_A );

	if ( $exists ) {
		/* ارزیابی تأییدشده قفل است */
		if ( $exists['status'] === 'approved' ) {
			$GLOBALS['pz_hr_error'] = 'این ارزیابی تأیید نهایی شده و قابل تغییر نیست.';
			return;
		}

		/* ویرایش بعد از ثبت — طبق تنظیمات */
		if ( $exists['status'] === 'submitted' && ! pz_hr_opt( 'edit_after_submit' ) ) {
			$GLOBALS['pz_hr_error'] = 'این ارزیابی ثبت شده و ویرایش آن مجاز نیست.';
			return;
		}
		$wpdb->update( $evals, $row, [ 'id' => $exists['id'] ] );
		$eval_id = (int) $exists['id'];
	} else {
		$row['created_at'] = current_time( 'mysql' );
		$wpdb->insert( $evals, $row );
		$eval_id = (int) $wpdb->insert_id;
	}

	/* ---------- نمرهٔ هر شاخص ---------- */
	if ( $eval_id ) {
		$st = pz_hr_table( 'scores' );
		$wpdb->delete( $st, [ 'eval_id' => $eval_id ] );

		foreach ( $scores as $kpi_id => $stars ) {
			$wpdb->insert( $st, [
				'eval_id' => $eval_id,
				'kpi_id'  => (int) $kpi_id,
				'stars'   => (int) $stars,
				/* 🧹 ۳.۹۰.۰ — این ستون از فرمی خوانده می‌شد که هرگز
				   وجود نداشت (`name="note_*"` صفر مورد). خالی ذخیره
				   می‌شود تا ساختار جدول دست‌نخورده بماند. */
				'note'    => '',
			] );
		}
	}

	pz_hr_log(
		$draft ? 'save_draft' : 'submit_eval',
		'evals', $eval_id,
		sprintf( '%s → %s (%s%%)', $me['nid'], $target, $calc['percent'] )
	);

	/* 🔙 ۳.۹۵.۰ — اگر از فهرستی آمده بود، به همان فهرست برگردد */
	$back_q = (string) ( $_POST['pz_hr_back_q'] ?? '' );
	$dest   = ( $back_q !== '' && function_exists( 'pz_hr_back_url' ) )
		? pz_hr_back_url( $back_q )
		: pz_hr_page_url();

	wp_safe_redirect( add_query_arg(
		[ 'saved' => $draft ? 'draft' : 'done' ], $dest
	) );
	exit;
}

/**
 * نشانی صفحهٔ سامانه
 *
 * اگر برگه‌ای با الگوی page-hr.php ساخته شده باشد، همان.
 * وگرنه صفحهٔ اصلی.
 */
function pz_hr_page_url() {
	$id = (int) get_option( 'pz_hr_page_id', 0 );

	if ( $id && get_post_status( $id ) === 'publish' ) {
		return get_permalink( $id );
	}

	return home_url( '/hr/' );
}

/**
 * پیام خطای فعلی
 */
function pz_hr_error() {
	return $GLOBALS['pz_hr_error'] ?? '';
}

/**
 * نمره‌های نیمه‌کاره (وقتی خطا خورده)
 */
function pz_hr_posted_scores() {
	return $GLOBALS['pz_hr_scores'] ?? [];
}

/**
 * پیام موفقیت از پارامتر آدرس
 */
function pz_hr_notice() {
	if ( isset( $_GET['pw'] ) )    return 'رمز عبور با موفقیت تغییر کرد.';
	/* 🗑 ۳.۹۲.۰ */
	if ( isset( $_GET['del'] ) ) return 'ارزیابی حذف شد. حالا می‌شود دوباره ثبتش کرد.';
	/* 🔑 ۳.۹۴.۰ */
	if ( isset( $_GET['rst'] ) ) {
		return sprintf(
			'رمز بازنشانی شد. آن همکار با کد ملی %s وارد می‌شود و در همان ورود اول رمز تازه می‌سازد.',
			esc_html( pz_hr_digits( wp_unslash( $_GET['rst'] ) ) )
		);
	}
	/* 🔑 ۶.۱۳.۰ — بازنشانی گروهی */
	if ( isset( $_GET['rstall'] ) ) {
		return sprintf(
			'🔑 رمز %s نفر روی کد ملی خودشان بازنشانی شد. '
			. 'هر کس با کد ملی وارد می‌شود و در همان ورود اول رمز تازه می‌سازد. '
			. '(رمز خودتان عوض نشد.)',
			esc_html( pz_sv_fa_num( (int) $_GET['rstall'] ) )
		);
	}
	if ( isset( $_GET['saved'] ) ) {
		return $_GET['saved'] === 'draft'
			? 'پیش‌نویس ذخیره شد. هر وقت خواستید ادامه دهید.'
			: 'ارزیابی ثبت شد و برای تأیید ارسال گردید.';
	}
	return '';
}

/**
 * کارهای در انتظار کاربر فعلی
 *
 * @return array [ [ nid, name, kind, status, unit, post ] ]
 */
function pz_hr_my_tasks() {
	$me = pz_hr_current();
	if ( ! $me ) return [];

	$period = pz_hr_active_period();
	if ( ! $period ) return [];

	global $wpdb;
	$tasks = [];

	/* 🚀 ═══════════ بهینه‌سازی نسخه ۳.۷۳.۰ ═══════════
	 *
	 * متن کارفرما: «HR در گوشی اصلاً باز نمی‌شود» (در حالت ناشناس
	 * سالم بود — یعنی فقط بعد از ورود).
	 *
	 * اندازه‌گیری روی وردپرس واقعی با ۱۳۶ کارمند:
	 *   کارتابل مدیر = ۲۹۵ پرس‌وجو به دیتابیس
	 *   ۱۳۵ تا از pz_hr_can_rate → pz_hr_staff (ردیف‌هایی که همین
	 *   پایین یک‌جا خوانده شده‌اند!) و ۱۳۶ تا از همین حلقه.
	 *
	 * روی هاست اشتراکی، ۲۷۰ رفت‌وبرگشت پشت‌سرهم = چند ثانیه تا چند
	 * ده ثانیه. کامپیوتر صبر می‌کرد، مرورگر گوشی تسلیم می‌شد.
	 *
	 * دو اصلاح، بدون هیچ تغییر رفتاری:
	 *   ۱ ردیف‌های کارکنان که همین‌جا خوانده می‌شوند، در حافظهٔ
	 *     یک‌درخواستی گذاشته می‌شوند تا دوباره پرسیده نشوند.
	 *   ۲ وضعیت همهٔ ارزیابی‌ها با **یک** پرس‌وجو خوانده می‌شود.
	 * ═══════════════════════════════════════════════ */

	$visible = pz_hr_visible_staff( $me['nid'] );

	/* ۱ — پر کردن حافظه با همان ردیف‌هایی که همین الان خواندیم */
	if ( function_exists( 'pz_hr_staff_cache_put' ) ) {
		pz_hr_staff_cache_put( $me['nid'], $me );
		foreach ( $visible as $s ) {
			if ( ! empty( $s['nid'] ) ) pz_hr_staff_cache_put( $s['nid'], $s );
		}
	}

	/* ۲ — وضعیت همهٔ ارزیابی‌های این دوره که «من» ارزیابشان هستم،
	       با یک پرس‌وجو. کلید: kind + کد ملی کارمند. */
	$ev = [];
	$rows_ev = $wpdb->get_results( $wpdb->prepare(
		"SELECT staff_nid, kind, status FROM " . pz_hr_table( 'evals' ) . "
		 WHERE period_id = %d AND rater_nid = %s
		 ORDER BY id ASC",
		$period['id'], $me['nid']
	), ARRAY_A );

	foreach ( (array) $rows_ev as $r ) {
		/* آخرین وضعیت هر ترکیب، مثل رفتار قبلی (ORDER BY id) */
		$ev[ $r['kind'] . '|' . $r['staff_nid'] ] = $r['status'];
	}

	/* ---------- خودارزیابی ---------- */
	if ( pz_hr_has_self( $me ) ) {
		$st = $ev[ 'self|' . $me['nid'] ] ?? null;

		$tasks[] = [
			'nid'    => $me['nid'],
			'name'   => 'خودارزیابی',
			'kind'   => 'self',
			'status' => $st ?: 'none',
			'unit'   => $me['unit'],
			'post'   => $me['post'],
		];
	}

	/* ---------- ارزیابی زیرمجموعه ---------- */
	foreach ( $visible as $s ) {

		if ( ! pz_hr_can_rate( $s['nid'], 'manager' ) ) continue;

		$st = $ev[ 'manager|' . $s['nid'] ] ?? null;

		$tasks[] = [
			'nid'    => $s['nid'],
			'name'   => pz_hr_name( $s ),
			'kind'   => 'manager',
			'status' => $st ?: 'none',
			'unit'   => $s['unit'],
			'post'   => $s['post'],
		];
	}

	return $tasks;
}


/**
 * 👥 فهرست همهٔ کارکنانی که کاربر فعلی مجاز است ببیند
 *
 * خواستهٔ کارفرما (نسخه ۳.۰.۰):
 *   «خانم آبرونتن همه را به‌جز مدیرعامل در کارتابل خودش ببیند»
 *
 * 🔴 باگی که رفع شد: تابع pz_hr_can_view() در نسخه ۲.۹.۰ نوشته شد
 *    ولی هیچ‌جا صدا زده نمی‌شد — کد مرده بود. حالا اینجا واقعاً
 *    استفاده می‌شود و محافظت مدیرعامل عملاً اعمال می‌گردد.
 *
 * فقط برای نقش‌های hr و ceo کار می‌کند؛ بقیه آرایهٔ خالی می‌گیرند.
 *
 * @since 3.0.0
 * @param array $a فیلترها: search · unit · status
 * @return array
 */
function pz_hr_all_visible_staff( $a = [] ) {
	global $wpdb;

	$me = pz_hr_current();
	if ( ! $me ) return [];

	/* فقط ناظر و مدیرعامل فهرست کامل می‌بینند */
	if ( ! in_array( $me['role'], [ 'hr', 'ceo' ], true ) ) {
		return [];
	}

	$a = wp_parse_args( $a, [
		'search' => '',
		'unit'   => '',
		'status' => '',
	] );

	$period = pz_hr_active_period();
	$pid    = $period ? (int) $period['id'] : 0;

	$st    = pz_hr_table( 'staff' );
	$where = [ 'active = 1' ];
	$args  = [];

	if ( $a['search'] !== '' ) {
		$like    = '%' . $wpdb->esc_like( $a['search'] ) . '%';
		$where[] = '( first_name LIKE %s OR last_name LIKE %s'
		         . ' OR nid LIKE %s OR post LIKE %s )';
		array_push( $args, $like, $like, $like, $like );
	}

	if ( $a['unit'] !== '' ) {
		$where[] = 'unit = %s';
		$args[]  = $a['unit'];
	}

	$sql = "SELECT * FROM {$st} WHERE " . implode( ' AND ', $where )
	     . ' ORDER BY unit, last_name, first_name';

	$rows = $args
		? $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A )
		: $wpdb->get_results( $sql, ARRAY_A );

	$out = [];

	foreach ( (array) $rows as $s ) {

		/* 🔑 اینجاست که محافظت مدیرعامل واقعاً اعمال می‌شود */
		if ( ! pz_hr_can_view( $s['nid'] ) ) {
			continue;
		}

		/* وضعیت ارزیابی این نفر در دورهٔ فعال */
		$self_st = 'none';
		$mgr_st  = 'none';

		if ( $pid ) {
			$rows2 = $wpdb->get_results( $wpdb->prepare(
				"SELECT kind, status FROM " . pz_hr_table( 'evals' ) . "
				 WHERE period_id = %d AND staff_nid = %s",
				$pid, $s['nid']
			), ARRAY_A );

			foreach ( (array) $rows2 as $r2 ) {
				if ( $r2['kind'] === 'self' ) {
					$self_st = $r2['status'];
				} elseif ( $mgr_st === 'none' || $r2['status'] === 'approved' ) {
					$mgr_st = $r2['status'];
				}
			}
		}

		/* فیلتر وضعیت
		 *
		 * 🔴 اصلاح ۳.۹۰.۰ — «پیش‌نویس» دیگر تکمیل‌شده نیست.
		 * تا پیش از این شرط فقط `!== 'none'` بود، پس کسی که فقط
		 * پیش‌نویس ذخیره کرده بود در آمار «ارزیابی کامل» شمرده
		 * می‌شد و درصدهای کارتابل خوش‌بینانه بودند. */
		$self_ok = pz_hr_eval_counts_done( $self_st );
		$mgr_ok  = pz_hr_eval_counts_done( $mgr_st );

		if ( $a['status'] === 'done' ) {
			$ok = ( ! pz_hr_has_self( $s ) || $self_ok )
			   && ( ! pz_hr_has_mgr( $s )  || $mgr_ok );
			if ( ! $ok ) continue;
		} elseif ( $a['status'] === 'pending' ) {
			$pend = ( pz_hr_has_self( $s ) && ! $self_ok )
			     || ( pz_hr_has_mgr( $s )  && ! $mgr_ok );
			if ( ! $pend ) continue;
		}

		$m1 = $s['manager_nid'] ? pz_hr_staff( $s['manager_nid'] ) : null;

		$out[] = [
			'nid'       => $s['nid'],
			'name'      => pz_hr_name( $s ),
			'post'      => $s['post'],
			'unit'      => $s['unit'],
			'role'      => $s['role'],
			'manager'   => $m1 ? pz_hr_name( $m1 ) : '—',
			'has_self'  => pz_hr_has_self( $s ),
			'has_mgr'   => pz_hr_has_mgr( $s ),
			'self_st'   => $self_st,
			'mgr_st'    => $mgr_st,
			'can_rate'  => pz_hr_can_rate( $s['nid'], 'manager' ),
		];
	}

	return $out;
}


/**
 * فهرست واحدهایی که کاربر فعلی می‌بیند — برای فیلتر کشویی
 *
 * @since 3.0.0
 */
function pz_hr_visible_units() {
	global $wpdb;

	$me = pz_hr_current();
	if ( ! $me || ! in_array( $me['role'], [ 'hr', 'ceo' ], true ) ) {
		return [];
	}

	$rows = $wpdb->get_col(
		"SELECT DISTINCT unit FROM " . pz_hr_table( 'staff' ) . "
		 WHERE active = 1 AND unit <> '' ORDER BY unit"
	);

	return (array) $rows;
}


/**
 * ارزیابی موجود — برای پر کردن فرم
 */
function pz_hr_get_eval( $staff_nid, $kind, $rater_nid, $period_id = 0 ) {
	global $wpdb;

	if ( ! $period_id ) {
		$p = pz_hr_active_period();
		if ( ! $p ) return null;
		$period_id = (int) $p['id'];
	}

	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM " . pz_hr_table( 'evals' ) . "
		 WHERE period_id = %d AND staff_nid = %s AND kind = %s AND rater_nid = %s",
		$period_id, $staff_nid, $kind, $rater_nid
	), ARRAY_A );

	if ( ! $row ) return null;

	$row['scores'] = [];
	$sc = $wpdb->get_results( $wpdb->prepare(
		"SELECT kpi_id, stars, note FROM " . pz_hr_table( 'scores' ) . "
		 WHERE eval_id = %d", $row['id']
	), ARRAY_A );

	foreach ( (array) $sc as $s ) {
		$row['scores'][ (int) $s['kpi_id'] ] = [
			'stars' => (int) $s['stars'],
			'note'  => $s['note'],
		];
	}

	return $row;
}

/**
 * 🗑 نسخه ۳.۹۲.۰ — اجرای حذف ارزیابی
 *
 * نشانهٔ امنیتی بالاتر در pz_hr_handle() بررسی شده است.
 * اجازهٔ نقش هم داخل pz_hr_delete_eval() دوباره سنجیده می‌شود
 * (دو لایه، چون حذف برگشت‌ناپذیر است).
 */
function pz_hr_do_del_eval() {

	if ( ! function_exists( 'pz_hr_delete_eval' ) ) {
		$GLOBALS['pz_hr_error'] = 'امکان حذف در دسترس نیست.';
		return;
	}

	$id   = (int) ( $_POST['pz_hr_eval_id'] ?? 0 );
	$back = pz_hr_digits( wp_unslash( $_POST['pz_hr_back'] ?? '' ) );

	list( $ok, $msg ) = pz_hr_delete_eval( $id );

	if ( ! $ok ) {
		$GLOBALS['pz_hr_error'] = $msg;
		return;
	}

	/* 🔙 ۳.۹۵.۰ — به همان صفحه‌ای برگرد که کاربر در آن بود
	 *
	 * خواستهٔ کارفرما: «وقتی ارزیابی حذف شد برمیگرده صفحه اول،
	 * اینجوری نباشه، همون صفحه رفرش بشه همونجا باشه».
	 *
	 * ترتیب: رشتهٔ بازگشتِ همراه فرم → صفحهٔ کارنامهٔ همان نفر →
	 * ارجاع‌دهنده → کارتابل. (همه داخل pz_hr_back_url سنجیده می‌شوند
	 * تا کسی نتواند کاربر را به بیرون پرت کند.)
	 */
	$raw = (string) ( $_POST['pz_hr_back_q'] ?? '' );

	if ( $raw === '' && $back ) {
		$raw = 'result=' . $back;   /* از خودِ صفحهٔ کارنامه آمده */
	}

	$url = function_exists( 'pz_hr_back_url' )
		? pz_hr_back_url( $raw )
		: pz_hr_page_url();

	wp_safe_redirect( add_query_arg( 'del', '1', $url ) );
	exit;
}

/**
 * 🔑 نسخه ۳.۹۴.۰ — بازنشانی رمز یک کارمند روی کد ملی خودش
 *
 * خواستهٔ کارفرما:
 *   «قابلیت حذف رمز همه رو هم بزار، مثل اینکه به مشکل خورده
 *    باز نمیشن برای سامانه hr»
 *
 * 🔴 چرا «حذف رمز» نه، «بازنشانی روی کد ملی»؟
 *   چون اگر رمز را خالی کنیم، آن شخص **اصلاً نمی‌تواند وارد شود**
 *   و باید منتظر کار دستی بماند. ولی با گذاشتن کد ملی به‌عنوان رمز،
 *   خودش بلافاصله وارد می‌شود و سامانه در همان ورود اول از او
 *   رمز تازه می‌خواهد (must_change = 1). همان روشی که از نسخه
 *   ۲.۷.۰ در پیشخوان هست — اینجا فقط در دسترس‌تر شد.
 *
 * 🔒 فقط منابع انسانی و مدیرعامل. ناظر نمی‌تواند رمز مدیرعامل را
 *    بازنشانی کند.
 */
/**
 * 🔑 بازنشانی رمز **همهٔ** کارکنان — نسخه ۶.۱۳.۰
 *
 * خواستهٔ کارفرما (۶ مهر): «قابلیت ریست کردن همهٔ رمزها رو بزار».
 *
 * رفتار دقیقاً مثل بازنشانی تکی: رمز هر کس روی **کد ملی خودش** می‌رود
 * و در ورود بعدی مجبور است رمز تازه بسازد (must_change).
 *
 * 🛡 محافظت‌ها:
 *   · فقط مدیرعامل و منابع انسانی (مثل بازنشانی تکی)
 *   · ناظر منابع انسانی به پروندهٔ محافظت‌شده (مدیرعامل) دست نمی‌زند
 *   · 🔴 رمز **خودِ کسی که دکمه را می‌زند** عوض نمی‌شود، وگرنه همان
 *     لحظه از سامانه پرت می‌شد و دیگر نمی‌توانست کاری کند
 *   · فقط کارکنان فعال
 *   · همه چیز در گزارش فعالیت ثبت می‌شود (چند نفر · چه کسی)
 */
function pz_hr_do_reset_all() {

	global $wpdb;

	$me = pz_hr_current();
	if ( ! $me || ! in_array( $me['role'] ?? '', [ 'hr', 'ceo' ], true ) ) {
		$GLOBALS['pz_hr_error'] = 'شما اجازهٔ بازنشانی رمز را ندارید.';
		return;
	}

	/* ⏳ ۶.۱۳.۰ — ساخت هر هش امن حدود ۰٫۱ ثانیه طول می‌کشد؛ برای ۳۳۰ نفر
	   یعنی نزدیک نیم دقیقه. بدون این دو خط، اجرا وسط کار قطع می‌شد و
	   فقط بخشی از رمزها عوض می‌شد (در آزمون واقعی دیده شد: ۱۰ از ۱۳۶). */
	@set_time_limit( 600 );
	ignore_user_abort( true );

	$st   = pz_hr_table( 'staff' );
	$rows = (array) $wpdb->get_results(                       // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT id, nid FROM {$st} WHERE active = 1", ARRAY_A );

	$n = 0;
	$skipped = 0;

	foreach ( $rows as $row ) {

		$nid = (string) $row['nid'];

		/* خودِ کاربر — وگرنه همین حالا بیرون می‌افتد */
		if ( $nid === (string) $me['nid'] ) { $skipped++; continue; }

		/* پروندهٔ محافظت‌شده برای ناظر منابع انسانی */
		if ( ( $me['role'] ?? '' ) === 'hr'
		     && function_exists( 'pz_hr_is_protected' ) && pz_hr_is_protected( $nid ) ) {
			$skipped++;
			continue;
		}

		$wpdb->update( $st, [
			'pass_hash'   => pz_hr_hash( $nid ),
			'must_change' => 1,
		], [ 'id' => (int) $row['id'] ] );

		$n++;
	}

	if ( function_exists( 'pz_hr_staff_cache_clear' ) ) pz_hr_staff_cache_clear();

	pz_hr_log( 'reset_pass_all', 'staff', 0, sprintf(
		'%s رمز %d نفر را روی کد ملی بازنشانی کرد (%d مورد رد شد)',
		$me['nid'], $n, $skipped
	) );

	/* همان صفحه، با پیام — دقیقاً مثل بازنشانی تکی */
	$url = function_exists( 'pz_hr_back_url' )
		? pz_hr_back_url( (string) ( $_POST['pz_hr_back_q'] ?? '' ) )
		: ( wp_get_referer() ?: pz_hr_page_url() );

	wp_safe_redirect( add_query_arg( [ 'rstall' => $n ], $url ) );
	exit;
}


function pz_hr_do_reset_pass() {

	global $wpdb;

	$me = pz_hr_current();
	if ( ! $me || ! in_array( $me['role'] ?? '', [ 'hr', 'ceo' ], true ) ) {
		$GLOBALS['pz_hr_error'] = 'شما اجازهٔ بازنشانی رمز را ندارید.';
		return;
	}

	$nid = pz_hr_digits( wp_unslash( $_POST['pz_hr_nid'] ?? '' ) );
	if ( strlen( $nid ) !== 10 ) {
		$GLOBALS['pz_hr_error'] = 'کد ملی درست نیست.';
		return;
	}

	/* 🛡 ناظر به پروندهٔ مدیرعامل دست نمی‌زند */
	if ( ( $me['role'] ?? '' ) === 'hr'
		&& function_exists( 'pz_hr_is_protected' ) && pz_hr_is_protected( $nid ) ) {
		$GLOBALS['pz_hr_error'] = 'این پرونده محافظت‌شده است.';
		return;
	}

	$st  = pz_hr_table( 'staff' );
	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT id, nid, first_name, last_name FROM {$st} WHERE nid = %s", $nid
	), ARRAY_A );

	if ( ! $row ) {
		$GLOBALS['pz_hr_error'] = 'این کارمند پیدا نشد.';
		return;
	}

	$wpdb->update( $st, [
		'pass_hash'   => pz_hr_hash( (string) $row['nid'] ),
		'must_change' => 1,
	], [ 'id' => (int) $row['id'] ] );

	if ( function_exists( 'pz_hr_staff_cache_clear' ) ) pz_hr_staff_cache_clear();

	pz_hr_log( 'reset_pass_nid', 'staff', (int) $row['id'], sprintf(
		'%s رمز %s را روی کد ملی بازنشانی کرد',
		$me['nid'], $row['nid']
	) );

	/* 🔙 ۳.۹۵.۰ — همان صفحه، نه صفحهٔ اول */
	$url = function_exists( 'pz_hr_back_url' )
		? pz_hr_back_url( (string) ( $_POST['pz_hr_back_q'] ?? '' ) )
		: ( wp_get_referer() ?: pz_hr_page_url() );

	wp_safe_redirect( add_query_arg( [ 'rst' => $row['nid'] ], $url ) );
	exit;
}

/**
 * 🔴 نسخه ۳.۹۰.۰ — آیا این وضعیت یعنی «ارزیابی انجام شد»؟
 *
 * یک منبع واحد برای کارتابل و فهرست کارکنان، تا دو جا دو جور
 * حساب نکنند. پیش‌نویس هنوز کار نیمه‌تمام است.
 *
 * @param  string $st draft | submitted | approved | returned | none
 * @return bool
 */
function pz_hr_eval_counts_done( $st ) {
	return in_array( (string) $st, [ 'submitted', 'approved' ], true );
}

/**
 * نتیجهٔ نهایی یک کارمند — همهٔ ارزیابی‌ها با نام ارزیاب
 *
 * خواستهٔ کارفرما: «با اسم مدیر که بدونن کی چی رای داده»
 */
function pz_hr_results_for( $staff_nid, $period_id = 0 ) {
	global $wpdb;

	if ( ! $period_id ) {
		$p = pz_hr_active_period();
		if ( ! $p ) return [];
		$period_id = (int) $p['id'];
	}

	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT * FROM " . pz_hr_table( 'evals' ) . "
		 WHERE period_id = %d AND staff_nid = %s
		 ORDER BY kind DESC, id",
		$period_id, $staff_nid
	), ARRAY_A );

	$out = [];
	foreach ( (array) $rows as $r ) {

		/* 🔴 فیلتر دسترسی */
		if ( ! pz_hr_can_see_rater_eval( $r['rater_nid'], $staff_nid ) ) {
			continue;
		}

		$rater = pz_hr_staff( $r['rater_nid'] );

		$out[] = [
			'kind'       => $r['kind'],
			'rater_name' => $r['kind'] === 'self'
				? 'خودارزیابی'
				: pz_hr_name( $rater ),
			'rater_post' => $rater['post'] ?? '',
			'percent'    => (float) $r['percent'],
			'status'     => $r['status'],
			'strengths'  => $r['strengths'],
			'improve'    => $r['improvements'],
			'note'       => $r['rater_note'],
			'suggestion' => $r['suggestion'] ?? '',
			'grade'      => pz_hr_grade( $r['percent'] ),
			'id'         => (int) $r['id'],
		];
	}

	return $out;
}
