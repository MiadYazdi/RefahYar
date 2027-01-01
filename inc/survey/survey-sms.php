<?php
/**
 * درایور پیامک
 *
 * دو حالت:
 *   ۱) سامانه پیامک نمونه (SOAP)  — سامانهٔ رسمی رفاه‌یار  ⭐ پیش‌فرض
 *   ۲) سفارشی (HTTP)   — GET / POST / JSON برای هر سامانهٔ دیگر
 *
 * مستندات سامانه پیامک نمونه: https://example.com/help
 * نقطهٔ پایانی    : https://sms.example.com/api/v2/soap.php
 *
 * @package RefahYar
 * @since   1.7.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'PZ_SV_EXAMPLESMS_URL', 'https://sms.example.com/api/v2/soap.php' );

/* =========================================================
 * ۱) جدول کدهای یکبارمصرف
 * ======================================================= */
function pz_sv_table_otp() {
	global $wpdb;
	return $wpdb->prefix . 'pz_sv_otp';
}

function pz_sv_install_otp_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = pz_sv_table_otp();
	$charset = $wpdb->get_charset_collate();

	dbDelta( "CREATE TABLE {$t} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		mobile VARCHAR(11) NOT NULL,
		nid VARCHAR(10) NOT NULL,
		code_hash VARCHAR(64) NOT NULL,
		tries TINYINT UNSIGNED NOT NULL DEFAULT 0,
		sent_at DATETIME NOT NULL,
		expires_at DATETIME NOT NULL,
		used TINYINT(1) NOT NULL DEFAULT 0,
		ip VARCHAR(45) DEFAULT '',
		PRIMARY KEY (id),
		KEY idx_person (mobile, nid),
		KEY idx_exp (expires_at)
	) {$charset};" );
}

/* =========================================================
 * ۲) تنظیمات
 * ======================================================= */
function pz_sv_sms_defaults() {
	return [
		'enabled'   => 0,
		'driver'    => 'examplesms',   // examplesms | custom
		// --- سامانه پیامک نمونه ---
		'k_url'     => PZ_SV_EXAMPLESMS_URL,
		'k_user'    => '',
		'k_pass'    => '',
		'k_from'    => '',
		'k_type'    => 1,            // نوع پیامک (طبق پنل)
		// --- سفارشی ---
		'method'    => 'GET',
		'url'       => '',
		'body'      => '',
		'headers'   => '',
		'from'      => '',
		'ok_match'  => '',
		// --- عمومی ---
		'template'  => 'کد ورود شما به نظرسنجی: {code}' . "\n" . 'رفاه‌یار',
		'code_len'  => 5,
		'ttl'       => 120,
		'max_try'   => 5,
		'resend'    => 90,
		'test_mode' => 0,
	];
}

function pz_sv_sms_cfg( $key = null ) {
	$saved = get_option( 'pz_sv_sms_cfg', [] );
	$cfg   = wp_parse_args( is_array( $saved ) ? $saved : [], pz_sv_sms_defaults() );
	return $key ? ( $cfg[ $key ] ?? '' ) : $cfg;
}

/* =========================================================
 * ۳) کد یکبارمصرف
 * ======================================================= */
function pz_sv_make_code() {
	$len = max( 4, min( 8, (int) pz_sv_sms_cfg( 'code_len' ) ) );
	$min = (int) str_pad( '1', $len, '0' );
	$max = (int) str_pad( '9', $len, '9' );
	return (string) wp_rand( $min, $max );
}

function pz_sv_hash_code( $code ) {
	return hash_hmac( 'sha256', (string) $code, wp_salt( 'auth' ) );
}

function pz_sv_sms_fill( $tpl, $vars ) {
	foreach ( $vars as $k => $v ) {
		$tpl = str_replace( '{' . $k . '}', $v, $tpl );
		$tpl = str_replace( '{' . $k . '|url}', rawurlencode( $v ), $tpl );
	}
	return $tpl;
}

/* =========================================================
 * ۴) کدهای وضعیت سامانه پیامک نمونه → متن فارسی
 * ======================================================= */
function pz_sv_examplesms_status( $code ) {
	$map = [
		0    => 'ارسال موفق',
		1    => 'کاربر یافت نشد (نام کاربری یا رمز اشتباه است)',
		2    => 'کاربر آزمایشی',
		3    => 'حساب کاربری قفل شده است',
		4    => 'حساب کاربری منقضی شده است',
		5    => 'حساب هنوز تأیید نشده است',
		6    => 'دسترسی به وب‌سرویس برای این کاربر تعریف نشده است',
		21   => 'تعداد گیرندگان بیش از حد مجاز است',
		22   => 'اعتبار پنل پیامک کافی نیست',
		23   => 'شمارهٔ فرستنده اشتباه است',
		24   => 'متن پیام خالی است',
		25   => 'هیچ گیرنده‌ای انتخاب نشده است',
		26   => 'زمان ارسال اشتباه تنظیم شده است',
		27   => 'خطای نامشخص در ارسال به اپراتور',
		28   => 'داده‌های ارسالی مغایرت دارد',
		29   => 'الگوی انتخاب‌شده فعال نیست',
		1000 => 'اشکال در پایگاه دادهٔ سامانهٔ پیامک',
		2000 => 'اشکال در سرور سامانهٔ پیامک',
	];
	$code = (int) $code;
	return $map[ $code ] ?? ( 'خطای ناشناخته (کد ' . $code . ')' );
}

/* =========================================================
 * ۵) ارسال با سامانه پیامک نمونه (SOAP)
 * ======================================================= */
function pz_sv_send_examplesms( $mobile, $text ) {

	$cfg = pz_sv_sms_cfg();

	if ( empty( $cfg['k_user'] ) || empty( $cfg['k_pass'] ) ) {
		return new WP_Error( 'k_nocred', 'نام کاربری یا رمز عبور سامانهٔ پیامک وارد نشده است.' );
	}
	if ( empty( $cfg['k_from'] ) ) {
		return new WP_Error( 'k_nofrom', 'شمارهٔ فرستنده وارد نشده است.' );
	}

	$url = ! empty( $cfg['k_url'] ) ? $cfg['k_url'] : PZ_SV_EXAMPLESMS_URL;

	// ساخت پاکت SOAP — همهٔ مقادیر با htmlspecialchars امن می‌شوند
	$e = function ( $v ) {
		return htmlspecialchars( (string) $v, ENT_QUOTES | ENT_XML1, 'UTF-8' );
	};

	$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
		. '<SOAP-ENV:Envelope'
		. ' SOAP-ENV:encodingStyle="http://schemas.xmlsoap.org/soap/encoding/"'
		. ' xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"'
		. ' xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"'
		. ' xmlns:xsd="http://www.w3.org/2001/XMLSchema"'
		. ' xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"'
		. ' xmlns:SOAP-ENC="http://schemas.xmlsoap.org/soap/encoding/"'
		. ' xmlns:tns="urn:Soap">' . "\n"
		. '  <SOAP-ENV:Body>' . "\n"
		. '    <api:SendSms soapenv:encodingStyle="http://schemas.xmlsoap.org/soap/encoding/" xmlns:api="API">' . "\n"
		. '      <username xsi:type="xsd:string">' . $e( $cfg['k_user'] ) . '</username>' . "\n"
		. '      <password xsi:type="xsd:string">' . $e( $cfg['k_pass'] ) . '</password>' . "\n"
		. '      <from xsi:type="xsd:string">' . $e( $cfg['k_from'] ) . '</from>' . "\n"
		. '      <recipients xsi:type="urn:stringArray" SOAP-ENC:arrayType="xsd:string[]" xmlns:urn="urn:Soap">' . "\n"
		. '        <value>' . $e( $mobile ) . '</value>' . "\n"
		. '      </recipients>' . "\n"
		. '      <message xsi:type="xsd:string">' . $e( $text ) . '</message>' . "\n"
		. '      <type xsi:type="xsd:integer">' . (int) $cfg['k_type'] . '</type>' . "\n"
		. '    </api:SendSms>' . "\n"
		. '  </SOAP-ENV:Body>' . "\n"
		. '</SOAP-ENV:Envelope>';

	$res = wp_remote_post( $url, [
		'timeout'     => 25,
		'redirection' => 3,
		'sslverify'   => true,
		'headers'     => [
			'Content-Type' => 'text/xml; charset=utf-8',
			'SOAPAction'   => 'SendSms',
		],
		'body'        => $xml,
		'user-agent'  => 'RefahYar/1.7.1',
	] );

	if ( is_wp_error( $res ) ) {
		pz_sv_log( 'سامانه پیامک نمونه — خطای شبکه: ' . $res->get_error_message() );
		return new WP_Error( 'k_net', 'ارتباط با سامانهٔ پیامک برقرار نشد.' );
	}

	$http = (int) wp_remote_retrieve_response_code( $res );
	$out  = (string) wp_remote_retrieve_body( $res );

	if ( $http < 200 || $http >= 300 ) {
		pz_sv_log( "سامانه پیامک نمونه — HTTP {$http}: " . mb_substr( $out, 0, 300 ) );
		return new WP_Error( 'k_http', 'سامانهٔ پیامک پاسخ نداد (کد ' . $http . ').' );
	}

	// خطای SOAP
	if ( false !== stripos( $out, '<SOAP-ENV:Fault' ) || false !== stripos( $out, '<soap:Fault' ) ) {
		$fault = '';
		if ( preg_match( '~<faultstring[^>]*>(.*?)</faultstring>~is', $out, $m ) ) {
			$fault = trim( strip_tags( $m[1] ) );
		}
		pz_sv_log( 'سامانه پیامک نمونه — Fault: ' . ( $fault ?: mb_substr( $out, 0, 300 ) ) );
		return new WP_Error( 'k_fault', 'خطای سامانهٔ پیامک' . ( $fault ? ': ' . $fault : '.' ) );
	}

	// استخراج status
	if ( ! preg_match( '~<status[^>]*>\s*(-?\d+)\s*</status>~is', $out, $m ) ) {
		pz_sv_log( 'سامانه پیامک نمونه — پاسخ نامفهوم: ' . mb_substr( $out, 0, 300 ) );
		return new WP_Error( 'k_parse', 'پاسخ سامانهٔ پیامک قابل خواندن نبود.' );
	}

	$status = (int) $m[1];

	if ( 0 !== $status ) {
		$why = pz_sv_examplesms_status( $status );
		pz_sv_log( "سامانه پیامک نمونه — status={$status} → {$why}" );
		return new WP_Error( 'k_status', $why );
	}

	$id = '';
	if ( preg_match( '~<id[^>]*>\s*(\d+)\s*</id>~is', $out, $mi ) ) {
		$id = $mi[1];
	}

	pz_sv_log( "سامانه پیامک نمونه — ارسال موفق به {$mobile}" . ( $id ? " (شناسه {$id})" : '' ) );
	return true;
}

/* =========================================================
 * ۶) ارسال با درایور سفارشی (HTTP)
 * ======================================================= */
function pz_sv_send_custom( $mobile, $code, $text ) {

	$cfg = pz_sv_sms_cfg();

	if ( empty( $cfg['url'] ) ) {
		return new WP_Error( 'sms_nourl', 'آدرس وب‌سرویس پیامک تنظیم نشده است.' );
	}

	$vars = [ 'to' => $mobile, 'code' => $code, 'text' => $text, 'from' => $cfg['from'] ];

	$url = pz_sv_sms_fill( $cfg['url'], [
		'to'   => rawurlencode( $mobile ),
		'code' => rawurlencode( $code ),
		'text' => rawurlencode( $text ),
		'from' => rawurlencode( $cfg['from'] ),
	] );

	$headers = [];
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $cfg['headers'] ) as $line ) {
		$line = trim( $line );
		if ( '' === $line || false === strpos( $line, ':' ) ) continue;
		list( $k, $v ) = explode( ':', $line, 2 );
		$headers[ trim( $k ) ] = trim( $v );
	}

	$args = [
		'timeout'     => 20,
		'redirection' => 3,
		'sslverify'   => true,
		'headers'     => $headers,
		'user-agent'  => 'RefahYar/1.7.1',
	];

	$method = strtoupper( $cfg['method'] );

	if ( 'GET' === $method ) {
		$res = wp_remote_get( $url, $args );
	} elseif ( 'JSON' === $method ) {
		$args['headers']['Content-Type'] = 'application/json; charset=utf-8';
		$args['body'] = pz_sv_sms_fill( (string) $cfg['body'], $vars );
		$res = wp_remote_post( $url, $args );
	} else {
		$body = pz_sv_sms_fill( (string) $cfg['body'], $vars );
		parse_str( $body, $fields );
		$args['body'] = $fields ?: $body;
		$res = wp_remote_post( $url, $args );
	}

	if ( is_wp_error( $res ) ) {
		pz_sv_log( 'سفارشی — خطای شبکه: ' . $res->get_error_message() );
		return new WP_Error( 'sms_net', 'ارتباط با سامانهٔ پیامک برقرار نشد.' );
	}

	$http = (int) wp_remote_retrieve_response_code( $res );
	$out  = (string) wp_remote_retrieve_body( $res );

	if ( $http < 200 || $http >= 300 ) {
		pz_sv_log( "سفارشی — HTTP {$http}: " . mb_substr( $out, 0, 300 ) );
		return new WP_Error( 'sms_http', 'سامانهٔ پیامک خطا داد (کد ' . $http . ').' );
	}

	$need = trim( (string) $cfg['ok_match'] );
	if ( '' !== $need && false === stripos( $out, $need ) ) {
		pz_sv_log( 'سفارشی — پاسخ نامنتظره: ' . mb_substr( $out, 0, 300 ) );
		return new WP_Error( 'sms_resp', 'پاسخ سامانهٔ پیامک نشان‌دهندهٔ موفقیت نبود.' );
	}

	pz_sv_log( "سفارشی — ارسال موفق به {$mobile}" );
	return true;
}

/* =========================================================
 * ۷) ارسال (انتخاب درایور)
 * ======================================================= */
function pz_sv_send_sms( $mobile, $code, $force = false ) {

	$cfg = pz_sv_sms_cfg();

	/* 🐛 باگ ۲۲ — دکمهٔ «ارسال پیامک آزمایشی» باید قبل از
	   فعال‌سازی هم کار کند، چون هدفش دقیقاً آزمایش پیش از
	   فعال کردن است. با $force = true این بررسی رد می‌شود. */
	if ( ! $force && empty( $cfg['enabled'] ) ) {
		return new WP_Error( 'sms_off', 'سرویس پیامک فعال نیست.' );
	}

	$text = pz_sv_sms_fill( $cfg['template'], [ 'code' => $code, 'to' => $mobile ] );

	if ( 'examplesms' === $cfg['driver'] ) {
		return pz_sv_send_examplesms( $mobile, $text );
	}
	return pz_sv_send_custom( $mobile, $code, $text );
}

/* =========================================================
 * ۸) دریافت اعتبار پنل (سامانه پیامک نمونه)
 * ======================================================= */
function pz_sv_examplesms_credit() {

	$cfg = pz_sv_sms_cfg();

	if ( empty( $cfg['k_user'] ) || empty( $cfg['k_pass'] ) ) {
		return new WP_Error( 'k_nocred', 'نام کاربری یا رمز عبور وارد نشده است.' );
	}

	$e = function ( $v ) {
		return htmlspecialchars( (string) $v, ENT_QUOTES | ENT_XML1, 'UTF-8' );
	};

	$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
		. '<SOAP-ENV:Envelope'
		. ' SOAP-ENV:encodingStyle="http://schemas.xmlsoap.org/soap/encoding/"'
		. ' xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"'
		. ' xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"'
		. ' xmlns:ideh="idehpayam-api"'
		. ' xmlns:xsd="http://www.w3.org/2001/XMLSchema"'
		. ' xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"'
		. ' xmlns:SOAP-ENC="http://schemas.xmlsoap.org/soap/encoding/"'
		. ' xmlns:tns="urn:Soap">' . "\n"
		. '  <SOAP-ENV:Body>' . "\n"
		. '    <ideh:GetUserCredit soapenv:encodingStyle="http://schemas.xmlsoap.org/soap/encoding/">' . "\n"
		. '      <username xsi:type="xsd:string">' . $e( $cfg['k_user'] ) . '</username>' . "\n"
		. '      <password xsi:type="xsd:string">' . $e( $cfg['k_pass'] ) . '</password>' . "\n"
		. '    </ideh:GetUserCredit>' . "\n"
		. '  </SOAP-ENV:Body>' . "\n"
		. '</SOAP-ENV:Envelope>';

	$res = wp_remote_post( ! empty( $cfg['k_url'] ) ? $cfg['k_url'] : PZ_SV_EXAMPLESMS_URL, [
		'timeout'   => 25,
		'sslverify' => true,
		'headers'   => [
			'Content-Type' => 'text/xml; charset=utf-8',
			'SOAPAction'   => 'GetUserCredit',
		],
		'body'      => $xml,
	] );

	if ( is_wp_error( $res ) ) {
		return new WP_Error( 'k_net', 'ارتباط برقرار نشد: ' . $res->get_error_message() );
	}

	$out = (string) wp_remote_retrieve_body( $res );

	if ( ! preg_match( '~<status[^>]*>\s*(-?\d+)\s*</status>~is', $out, $m ) ) {
		return new WP_Error( 'k_parse', 'پاسخ قابل خواندن نبود.' );
	}
	$status = (int) $m[1];
	if ( 0 !== $status ) {
		return new WP_Error( 'k_status', pz_sv_examplesms_status( $status ) );
	}

	$credit = '';
	if ( preg_match( '~<value[^>]*>\s*([\d.]+)\s*</value>~is', $out, $mv ) ) {
		$credit = $mv[1];
	}
	return $credit;
}

/* =========================================================
 * ۹) گزارش
 * ======================================================= */
function pz_sv_log( $msg ) {
	$log = get_option( 'pz_sv_sms_log', [] );
	if ( ! is_array( $log ) ) $log = [];
	array_unshift( $log, [ 't' => current_time( 'mysql' ), 'm' => (string) $msg ] );
	update_option( 'pz_sv_sms_log', array_slice( $log, 0, 30 ), false );
}

/* =========================================================
 * ۱۰) صدور کد + ارسال
 * ======================================================= */
function pz_sv_issue_otp( $mobile, $nid ) {
	global $wpdb;
	$t   = pz_sv_table_otp();
	$cfg = pz_sv_sms_cfg();

	$last = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$t} WHERE mobile=%s AND nid=%s ORDER BY id DESC LIMIT 1",
		$mobile, $nid
	) );

	if ( $last ) {
		$gap  = time() - strtotime( $last->sent_at );
		$wait = (int) $cfg['resend'] - $gap;
		if ( ! $last->used && $wait > 0 ) {
			return [
				'ok'   => false,
				'msg'  => 'کد قبلی هنوز معتبر است. ' . pz_sv_fa_num( $wait ) . ' ثانیه صبر کنید.',
				'wait' => $wait,
			];
		}
	}

	$code = pz_sv_make_code();

	$wpdb->insert( $t, [
		'mobile'     => $mobile,
		'nid'        => $nid,
		'code_hash'  => pz_sv_hash_code( $code ),
		'tries'      => 0,
		'sent_at'    => current_time( 'mysql' ),
		'expires_at' => date( 'Y-m-d H:i:s', current_time( 'timestamp' ) + (int) $cfg['ttl'] ),
		'used'       => 0,
		'ip'         => pz_sv_ip(),
	], [ '%s','%s','%s','%d','%s','%s','%d','%s' ] );

	$row_id = (int) $wpdb->insert_id;

	$sent = pz_sv_send_sms( $mobile, $code );

	if ( is_wp_error( $sent ) ) {

		// حالت تست: کد نمایش داده می‌شود، رکورد می‌ماند
		if ( ! empty( $cfg['test_mode'] ) ) {
			return [
				'ok'   => true,
				'msg'  => 'حالت تست — پیامک ارسال نشد (' . $sent->get_error_message() . ')',
				'code' => $code,
			];
		}

		/* 🐛 باگ ۱۷ — اگر پیامک نرفت، رکورد باید حذف شود.
		   وگرنه کاربر پشت محدودیت «۹۰ ثانیه صبر کنید» گیر می‌کند
		   در حالی که هیچ کدی دریافت نکرده است. */
		if ( $row_id ) {
			$wpdb->delete( $t, [ 'id' => $row_id ], [ '%d' ] );
		}

		return [ 'ok' => false, 'msg' => $sent->get_error_message(), 'wait' => 0 ];
	}

	return [
		'ok'   => true,
		'msg'  => 'کد تأیید به شمارهٔ شما ارسال شد.',
		'code' => ! empty( $cfg['test_mode'] ) ? $code : null,
	];
}

/* =========================================================
 * ۱۰ب) چند ثانیه تا امکان ارسال دوباره؟
 *
 * همیشه از دیتابیس خوانده می‌شود تا شمارندهٔ صفحه
 * با واقعیت سرور یکی باشد (باگ ۱۸).
 * ======================================================= */
function pz_sv_resend_wait( $mobile, $nid ) {
	global $wpdb;
	$t   = pz_sv_table_otp();
	$cfg = pz_sv_sms_cfg();

	$last = $wpdb->get_row( $wpdb->prepare(
		"SELECT sent_at, used FROM {$t} WHERE mobile=%s AND nid=%s ORDER BY id DESC LIMIT 1",
		$mobile, $nid
	) );

	if ( ! $last || $last->used ) {
		return 0;
	}

	$gap  = time() - strtotime( $last->sent_at );
	$wait = (int) $cfg['resend'] - $gap;
	return $wait > 0 ? $wait : 0;
}

/* =========================================================
 * ۱۱) بررسی کد
 * ======================================================= */
function pz_sv_verify_otp( $mobile, $nid, $input ) {
	global $wpdb;
	$t   = pz_sv_table_otp();
	$cfg = pz_sv_sms_cfg();

	$input = pz_sv_digits( $input );
	if ( '' === $input ) return 'کد تأیید را وارد کنید.';

	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$t} WHERE mobile=%s AND nid=%s AND used=0 ORDER BY id DESC LIMIT 1",
		$mobile, $nid
	) );

	if ( ! $row ) {
		return 'کد فعالی یافت نشد. لطفاً دوباره درخواست کد کنید.';
	}
	if ( strtotime( $row->expires_at ) < current_time( 'timestamp' ) ) {
		return 'کد منقضی شده است. لطفاً کد جدید بگیرید.';
	}
	if ( (int) $row->tries >= (int) $cfg['max_try'] ) {
		return 'تعداد تلاش‌های شما زیاد شد. لطفاً کد جدید بگیرید.';
	}
	if ( ! hash_equals( $row->code_hash, pz_sv_hash_code( $input ) ) ) {
		$wpdb->update( $t, [ 'tries' => (int) $row->tries + 1 ], [ 'id' => $row->id ], [ '%d' ], [ '%d' ] );
		$left = (int) $cfg['max_try'] - ( (int) $row->tries + 1 );
		return 'کد وارد شده درست نیست.' . ( $left > 0 ? ' (' . pz_sv_fa_num( $left ) . ' تلاش باقی مانده)' : '' );
	}

	$wpdb->update( $t, [ 'used' => 1 ], [ 'id' => $row->id ], [ '%d' ], [ '%d' ] );
	return true;
}

/* =========================================================
 * ۱۲) پاکسازی خودکار
 * ======================================================= */
add_action( 'pz_sv_cleanup', function () {
	global $wpdb;
	$t = pz_sv_table_otp();
	$wpdb->query( $wpdb->prepare(
		"DELETE FROM {$t} WHERE expires_at < %s",
		date( 'Y-m-d H:i:s', current_time( 'timestamp' ) - DAY_IN_SECONDS )
	) );
} );

add_action( 'after_setup_theme', function () {
	if ( ! wp_next_scheduled( 'pz_sv_cleanup' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'pz_sv_cleanup' );
	}
} );
