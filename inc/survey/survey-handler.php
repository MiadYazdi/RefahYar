<?php
/**
 * پردازش فرم نظرسنجی — سه مرحله
 *   ۱) ورود   : موبایل + کد ملی  → ارسال پیامک
 *   ۲) تأیید  : کد یکبارمصرف
 *   ۳) نظرسنجی: ۱۰ سؤال ستاره‌ای
 *
 * @package RefahYar
 * @since   1.7.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * وضعیت جاری صفحه
 * step: login | otp | form | done
 */
function &pz_sv_state() {
	static $state = null;
	if ( null === $state ) {
		$state = [
			'step'      => 'login',
			'error'     => '',
			'notice'    => '',
			'member'    => null,
			'mobile'    => '',
			'nid'       => '',
			'scores'    => [],
			'test_code' => '',
			'resend_in' => 0,
			'saved'     => null,   // true=موفق · false=ناموفق · null=هنوز
			'err_detail'=> '',
		];
	}
	return $state;
}

/**
 * توکن نیم‌بند مرحلهٔ تأیید (هنوز وارد نشده)
 */
function pz_sv_pending_token( $mobile, $nid ) {
	$data = 'pending|' . $mobile . '|' . $nid . '|' . ( time() + 30 * MINUTE_IN_SECONDS );
	return base64_encode( $data . '|' . wp_hash( $data ) );
}

function pz_sv_read_pending( $token ) {
	$raw = base64_decode( $token, true );
	if ( ! $raw ) return false;
	$p = explode( '|', $raw );
	if ( count( $p ) !== 5 || 'pending' !== $p[0] ) return false;
	list( $tag, $mobile, $nid, $exp, $sig ) = $p;
	if ( ! hash_equals( wp_hash( "{$tag}|{$mobile}|{$nid}|{$exp}" ), $sig ) ) return false;
	if ( time() > (int) $exp ) return false;
	return [ 'mobile' => $mobile, 'nid' => $nid ];
}

/* =========================================================
 * پردازش اصلی
 * ======================================================= */
function pz_sv_handle_request() {

	if ( is_admin() ) return;

	if ( empty( $_POST['pz_sv_action'] ) ) {
		pz_sv_restore_session();
		return;
	}

	$state  = &pz_sv_state();
	$action = sanitize_key( wp_unslash( $_POST['pz_sv_action'] ) );
	$hotel  = pz_sv_opt( 'pz_sv_hotel' );
	$sms_on = (bool) pz_sv_sms_cfg( 'enabled' );

	/* -----------------------------------------------------
	 * مرحلهٔ ۱ — ورود
	 * --------------------------------------------------- */
	if ( 'login' === $action ) {

		if ( ! isset( $_POST['pz_sv_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pz_sv_nonce'] ) ), 'pz_sv_login' ) ) {
			$state['error'] = 'درخواست نامعتبر است. لطفاً صفحه را تازه کنید.';
			return;
		}

		if ( ! empty( $_POST['pz_sv_website'] ) ) {
			$state['error'] = 'درخواست نامعتبر است.';
			return;
		}

		if ( pz_sv_attempts_left() <= 0 ) {
			$state['error'] = 'تعداد تلاش‌های ناموفق زیاد بود. لطفاً ۱۵ دقیقهٔ دیگر دوباره تلاش کنید.';
			return;
		}

		$mobile_raw = isset( $_POST['pz_sv_mobile'] ) ? wp_unslash( $_POST['pz_sv_mobile'] ) : '';
		$nid_raw    = isset( $_POST['pz_sv_nid'] )    ? wp_unslash( $_POST['pz_sv_nid'] )    : '';

		$mobile = pz_sv_valid_mobile( $mobile_raw );
		$nid    = pz_sv_valid_nid( $nid_raw );

		$state['mobile'] = pz_sv_digits( $mobile_raw );
		$state['nid']    = pz_sv_digits( $nid_raw );

		if ( ! $mobile ) {
			$state['error'] = 'شمارهٔ موبایل معتبر نیست. نمونهٔ درست: ۰۹۱۲۳۴۵۶۷۸۹';
			return;
		}
		if ( ! $nid ) {
			$state['error'] = 'کد ملی معتبر نیست. لطفاً ۱۰ رقم را درست وارد کنید.';
			return;
		}

		$member = pz_sv_find_member( $mobile, $nid );

		if ( ! $member ) {
			pz_sv_add_attempt();
			$left = pz_sv_attempts_left();
			$state['error'] = pz_sv_opt( 'pz_sv_err_notfound' )
				. ' (' . pz_sv_fa_num( $left ) . ' تلاش باقی مانده)';
			return;
		}

		if ( pz_sv_already_voted( $mobile, $nid, $hotel ) ) {
			$state['step']   = 'done';
			$state['saved']  = true;
			$state['notice'] = pz_sv_opt( 'pz_sv_err_voted' );
			return;
		}

		pz_sv_clear_attempts();
		$state['mobile'] = $mobile;
		$state['nid']    = $nid;
		$state['member'] = $member;

		// ---- پیامک خاموش → مستقیم به فرم ----
		if ( ! $sms_on ) {
			$state['step'] = 'form';
			pz_sv_set_cookie( pz_sv_make_token( $mobile, $nid ) );
			return;
		}

		// ---- پیامک روشن → ارسال کد ----
		$res = pz_sv_issue_otp( $mobile, $nid );
		$state['step'] = 'otp';

		if ( ! $res['ok'] ) {
			$state['error'] = $res['msg'];
		} else {
			$state['notice']    = $res['msg'];
			$state['test_code'] = $res['code'] ?? '';
		}
		// شمارنده همیشه از دیتابیس — نه از حدس (باگ ۱۸)
		$state['resend_in'] = pz_sv_resend_wait( $mobile, $nid );
		return;
	}

	/* -----------------------------------------------------
	 * مرحلهٔ ۲ — تأیید کد  /  ارسال مجدد
	 * --------------------------------------------------- */
	if ( 'otp' === $action || 'resend' === $action ) {

		// دکمهٔ «ارسال دوباره» نام جدا دارد تا با فیلد مخفی تداخل نکند (باگ ۱۶)
		$is_resend = ( 'resend' === $action ) || ! empty( $_POST['pz_sv_resend'] );

		if ( ! isset( $_POST['pz_sv_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pz_sv_nonce'] ) ), 'pz_sv_otp' ) ) {
			$state['error'] = 'درخواست نامعتبر است. لطفاً دوباره وارد شوید.';
			return;
		}

		$pend = pz_sv_read_pending( isset( $_POST['pz_sv_pend'] ) ? wp_unslash( $_POST['pz_sv_pend'] ) : '' );
		if ( ! $pend ) {
			$state['error'] = 'زمان شما تمام شد. لطفاً دوباره از ابتدا وارد شوید.';
			return;
		}

		$mobile = $pend['mobile'];
		$nid    = $pend['nid'];
		$member = pz_sv_find_member( $mobile, $nid );

		if ( ! $member ) {
			$state['error'] = pz_sv_opt( 'pz_sv_err_notfound' );
			return;
		}

		$state['mobile'] = $mobile;
		$state['nid']    = $nid;
		$state['member'] = $member;
		$state['step']   = 'otp';

		// --- ارسال مجدد ---
		if ( $is_resend ) {
			$res = pz_sv_issue_otp( $mobile, $nid );
			if ( $res['ok'] ) {
				$state['notice']    = $res['msg'];
				$state['test_code'] = $res['code'] ?? '';
			} else {
				$state['error'] = $res['msg'];
			}
			$state['resend_in'] = pz_sv_resend_wait( $mobile, $nid );
			return;
		}

		// --- بررسی کد ---
		$check = pz_sv_verify_otp( $mobile, $nid, isset( $_POST['pz_sv_code'] ) ? wp_unslash( $_POST['pz_sv_code'] ) : '' );

		if ( true !== $check ) {
			$state['error']     = $check;
			$state['resend_in'] = pz_sv_resend_wait( $mobile, $nid );
			return;
		}

		if ( pz_sv_already_voted( $mobile, $nid, $hotel ) ) {
			$state['step']   = 'done';
			$state['saved']  = true;
			$state['notice'] = pz_sv_opt( 'pz_sv_err_voted' );
			return;
		}

		$state['step'] = 'form';
		pz_sv_set_cookie( pz_sv_make_token( $mobile, $nid ) );
		return;
	}

	/* -----------------------------------------------------
	 * مرحلهٔ ۳ — ثبت نظر
	 * --------------------------------------------------- */
	if ( 'vote' === $action ) {

		if ( ! isset( $_POST['pz_sv_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pz_sv_nonce'] ) ), 'pz_sv_vote' ) ) {
			$state['error'] = 'درخواست نامعتبر است. لطفاً دوباره وارد شوید.';
			return;
		}

		$sess = pz_sv_read_token( isset( $_POST['pz_sv_tok'] ) ? wp_unslash( $_POST['pz_sv_tok'] ) : '' );

		if ( ! $sess ) {
			$state['error'] = 'زمان نشست شما تمام شد. لطفاً دوباره وارد شوید.';
			return;
		}

		$mobile = $sess['mobile'];
		$nid    = $sess['nid'];
		$member = pz_sv_find_member( $mobile, $nid );

		if ( ! $member ) {
			$state['error'] = pz_sv_opt( 'pz_sv_err_notfound' );
			return;
		}

		if ( pz_sv_already_voted( $mobile, $nid, $hotel ) ) {
			$state['step']   = 'done';
			$state['saved']  = true;
			$state['notice'] = pz_sv_opt( 'pz_sv_err_voted' );
			return;
		}

		$questions = pz_sv_questions();
		$scores    = [];
		$missing   = false;

		foreach ( $questions as $i => $text ) {
			$v = isset( $_POST[ 'pz_sv_s' . $i ] ) ? (int) $_POST[ 'pz_sv_s' . $i ] : 0;
			if ( $v < 1 || $v > 5 ) { $missing = true; $v = 0; }
			$scores[ $i ] = $v;
		}

		if ( $missing ) {
			$state['step']   = 'form';
			$state['member'] = $member;
			$state['mobile'] = $mobile;
			$state['nid']    = $nid;
			$state['scores'] = $scores;
			$state['error']  = 'لطفاً به همهٔ سؤال‌ها امتیاز دهید.';
			return;
		}

		$avg = count( $scores ) ? round( array_sum( $scores ) / count( $scores ), 2 ) : 0;

		global $wpdb;
		$ok = $wpdb->insert( pz_sv_table_answers(), [
			'member_id'  => (int) $member->id,
			'mobile'     => $mobile,
			'nid'        => $nid,
			'full_name'  => $member->full_name,
			'hotel'      => $hotel,
			'scores'     => wp_json_encode( $scores, JSON_UNESCAPED_UNICODE ),
			'avg_score'  => $avg,
			'ip'         => pz_sv_ip(),
			'created_at' => current_time( 'mysql' ),
		], [ '%d','%s','%s','%s','%s','%s','%f','%s','%s' ] );

		if ( false === $ok ) {
			global $wpdb;
			$db_err = $wpdb->last_error ? $wpdb->last_error : 'دلیل نامشخص';

			// ثبت در گزارش تا مدیر ببیند
			pz_sv_log( 'خطای ثبت نظر — ' . $mobile . ' — ' . $db_err );

			$state['step']       = 'done';
			$state['saved']      = false;
			$state['member']     = $member;
			$state['mobile']     = $mobile;
			$state['nid']        = $nid;
			$state['scores']     = $scores;
			$state['err_detail'] = $db_err;
			$state['notice']     = 'متأسفانه نظر شما ثبت نشد.';
			return;
		}

		pz_sv_set_cookie( '', true );

		$state['step']   = 'done';
		$state['saved']  = true;
		$state['notice'] = pz_sv_opt( 'pz_sv_thanks' );
		return;
	}
}

/* =========================================================
 * کوکی
 * ======================================================= */
function pz_sv_set_cookie( $value, $clear = false ) {
	if ( headers_sent() ) return;
	setcookie(
		'pz_sv_tok',
		$clear ? '' : $value,
		$clear ? time() - 3600 : time() + 2 * HOUR_IN_SECONDS,
		COOKIEPATH ? COOKIEPATH : '/',
		COOKIE_DOMAIN,
		is_ssl(),
		true
	);
}

/**
 * بازیابی نشست از کوکی
 */
function pz_sv_restore_session() {
	if ( empty( $_COOKIE['pz_sv_tok'] ) ) return;

	$sess = pz_sv_read_token( wp_unslash( $_COOKIE['pz_sv_tok'] ) );
	if ( ! $sess ) return;

	$member = pz_sv_find_member( $sess['mobile'], $sess['nid'] );
	if ( ! $member ) return;

	$hotel = pz_sv_opt( 'pz_sv_hotel' );
	$state = &pz_sv_state();

	if ( pz_sv_already_voted( $sess['mobile'], $sess['nid'], $hotel ) ) {
		$state['step']   = 'done';
		$state['saved']  = true;
		$state['notice'] = pz_sv_opt( 'pz_sv_err_voted' );
		return;
	}

	$state['step']   = 'form';
	$state['member'] = $member;
	$state['mobile'] = $sess['mobile'];
	$state['nid']    = $sess['nid'];
}
