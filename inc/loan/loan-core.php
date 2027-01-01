<?php
/**
 * سامانهٔ تسهیلات و وام رفاهی کارکنان — هسته، جداول دیتابیس، سهمیهٔ استانی و قوانین (نسخه ۶.۱۷.۰)
 *
 * چهار جدول مستقل دیتابیس (طبق دستور مستقیم کارفرما):
 *   ۱) wp_pz_loan_users      (جدول «user» — بانک اطلاعات پایهٔ کارکنان کل کشور: ۱۰۰٪ فقط خواندنی)
 *   ۲) wp_pz_loan_users_edit (جدول «useredite» — اطلاعات ویرایش‌شدهٔ وام‌گیرنده و ضامن؛ همیشه آخرین ویرایش از این جدول خوانده می‌شود)
 *   ۳) wp_pz_loan_reps       (جدول کارشناسان / نمایندگان مجاز رفاه استان‌ها) + wp_pz_loan_quotas (سقف بودجهٔ ماهانهٔ هر استان)
 *   ۴) wp_pz_loan_reqs       (جدول پرونده‌های وام ثبت‌شده: وام‌گیرنده + ضامن + فرم تعهد و کسر از حقوق) + wp_pz_loan_trash (سطل بازیافت ۳۰ روزه)
 *
 * قوانین کلیدی سامانه:
 *   - شمارش خودکار ماهانهٔ نوبت وام: آذر ۱۴۰۵ = «وام ۴»، ۱ دی ۱۴۰۵ = «وام ۵»، ۱ بهمن ۱۴۰۵ = «وام ۶» و ...
 *   - سهمیهٔ ماهانهٔ هر استان («مقدار مجاز»): با ثبت هر وام (۱۰۰، ۲۰۰ یا ۳۰۰ میلیون تومان) از مقدار مجاز استان کسر می‌شود؛
 *     اگر مبلغ انتخابی بیشتر از باقی‌ماندهٔ استان باشد یا سهمیه صفر شده باشد، ثبت متوقف و خطا نمایش داده می‌شود.
 *   - قرنطینهٔ استانی: کارشناس رفاه هر استان فقط به کارکنان همان استان (هم برای وام‌گیرنده و هم برای ضامن) دسترسی دارد.
 *   - سقف وام‌گیرنده: هر کد ملی در کل این طرح وام حداکثر ۱ بار می‌تواند وام بگیرد.
 *   - سقف ضامن: هر کد ملی در کل این طرح وام حداکثر ۲ بار می‌تواند ضامن شود (چه در یک دوره و چه در دوره‌های مختلف) و باید هم‌استان باشد.
 *
 * @package RefahYar
 * @since   6.17.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ═══════════════════════════════════════════════════
 *  ۱) نام جدول‌ها و ساخت خودکار (dbDelta)
 * ═══════════════════════════════════════════════════ */

function pz_loan_users_table() {
	global $wpdb;
	return $wpdb->prefix . 'pz_loan_users';
}

function pz_loan_users_edit_table() {
	global $wpdb;
	return $wpdb->prefix . 'pz_loan_users_edit';
}

function pz_loan_reps_table() {
	global $wpdb;
	return $wpdb->prefix . 'pz_loan_reps';
}

function pz_loan_quotas_table() {
	global $wpdb;
	return $wpdb->prefix . 'pz_loan_quotas';
}

function pz_loan_reqs_table() {
	global $wpdb;
	return $wpdb->prefix . 'pz_loan_reqs';
}

function pz_loan_trash_table() {
	global $wpdb;
	return $wpdb->prefix . 'pz_loan_trash';
}

/**
 * فهرست رسمی استان‌ها / مناطق / معاونت‌های سازمان
 */
function pz_loan_provinces_list() {
	/* ۶.۱۸.۷.۲۷ — یک منبع، همه‌جا: ۳۱ استانِ رسمی از فایلِ کارفرما.
	   فهرستِ دستیِ قبلی حذف شد (قانون ۱۲) تا استان‌ها دو جا زندگی نکنند. */
	/* منبعِ رسمی + هر استانی که مدیر آگاهانه به بانک افزوده (۶.۱۸.۷.۱۵) —
	   هر دو از یک جا می‌آیند، پس دو نسخه از دادهٔ متناقض نداریم. */
	$list = function_exists( 'pz_geo_official_provinces' )
		? array_values( (array) pz_geo_official_provinces() )
		: [];
	if ( function_exists( 'pz_geo_provinces' ) && function_exists( 'pz_geo_ready' ) && pz_geo_ready() ) {
		foreach ( (array) pz_geo_provinces() as $extra ) {
			$extra = trim( (string) $extra );
			if ( '' !== $extra && ! in_array( $extra, $list, true ) ) {
				$list[] = $extra;
			}
		}
	}
	return $list;
}

/**
 * گزینه‌های رسمی «نوع قرارداد»
 */
function pz_loan_contract_types() {
	$raw = get_option( 'pz_loan_contract_types', '' );
	if ( is_string( $raw ) && trim( $raw ) !== '' ) {
		$lines = array_values( array_filter( array_map( 'trim', explode( "\n", $raw ) ) ) );
		if ( ! empty( $lines ) ) return $lines;
	}
	return [
		'رسمی',
		'قراردادی',
		'طاها (شرکتی)',
		'رفاه‌یار',
		'تبدیل وضعیت ایثارگران',
		'سامانه پیامک نمونه',
	];
}

/**
 * تبدیل هرگونه رقم فارسی/عربی به ارقام انگلیسی (طبق دستور مستقیم کارفرما: «اعداد رو همه اینگلیسی کن»)
 */
function pz_loan_en_num( $s ) {
	return strtr(
		(string) $s,
		[
			'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
			'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
			'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
			'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
		]
	);
}

/**
 * گزینه‌های رسمی «مبلغ وام» (به میلیون تومان — با ارقام انگلیسی)
 */
function pz_loan_amount_options() {
	return [
		100 => '100 میلیون تومان (100,000,000 تومان)',
		200 => '200 میلیون تومان (200,000,000 تومان)',
		300 => '300 میلیون تومان (300,000,000 تومان)',
	];
}

/**
 * گزینه‌های «بانک عامل»
 */
function pz_loan_bank_options() {
	$def = trim( (string) get_option( 'pz_loan_default_bank', 'وام بانک ملت' ) );
	if ( $def === '' ) $def = 'وام بانک ملت';
	return [ $def => $def ];
}

/**
 * نرمال‌سازی نام استان برای تطبیق دقیق بین فایل‌های اکسل و کارشناسان
 */
function pz_loan_norm_prov( $str ) {
	$s = trim( (string) $str );
	if ( $s === '' ) return '';
	$s = str_replace( [ 'ي', 'ك', 'ة', "\xE2\x80\x8C", '  ' ], [ 'ی', 'ک', 'ه', ' ', ' ' ], $s );
	$s = preg_replace( '/^(استان|منطقه سازمانی|منطقه|سازمان استان|سازمان منطقه)\s+/u', '', $s );
	return trim( $s );
}

/**
 * بررسی هم‌استانی بودن دو رشتهٔ استان
 */
function pz_loan_same_prov( $p1, $p2 ) {
	$n1 = pz_loan_norm_prov( $p1 );
	$n2 = pz_loan_norm_prov( $p2 );
	if ( $n1 === '' || $n2 === '' ) return false;
	if ( $n1 === $n2 ) return true;
	if ( mb_strpos( $n1, $n2 ) !== false || mb_strpos( $n2, $n1 ) !== false ) return true;
	return false;
}

/**
 * اطلاعات نوبت ماهانهٔ وام (آذر ۱۴۰۵ = وام ۴، هر ماه جلالی +۱)
 */
function pz_loan_current_info() {
	// انتخاب دورهٔ فعال صریح؛ شمارهٔ دوره دیگر با گذشت ماه خودکار عوض نمی‌شود.
	$active = (int) get_option('pz_lm_active_period', 0);
	if ($active > 0 && function_exists('pz_lm_table')) {
		global $wpdb;
		$p = $wpdb->get_row($wpdb->prepare('SELECT * FROM '.pz_lm_table('periods').' WHERE loan_num=%d',$active),ARRAY_A);
		if ($p) {
			$ym=explode('-',$p['period_code']);
			return ['num'=>$active,'num_fa'=>(string)$active,'label'=>$p['title'],'badge'=>$p['title'],'subtitle'=>'وام '.$active,'jy'=>(int)($ym[0]??1405),'jm'=>(int)($ym[1]??9),'jd'=>1,'month_name'=>'','period_code'=>$p['period_code']];
		}
	}
	$base_num  = (int) get_option( 'pz_loan_base_num', 4 );
	if ( $base_num < 1 ) $base_num = 4;
	$base_ym   = (string) get_option( 'pz_loan_base_ym', '1405-09' );
	$parts     = explode( '-', $base_ym );
	$by        = isset( $parts[0] ) ? (int) $parts[0] : 1405;
	$bm        = isset( $parts[1] ) ? (int) $parts[1] : 9;

	$jy = $by;
	$jm = $bm;
	$jd = 1;
	if ( function_exists( 'pz_fac_g2j' ) ) {
		list( $jy, $jm, $jd ) = pz_fac_g2j( (int) gmdate( 'Y' ), (int) gmdate( 'n' ), (int) gmdate( 'j' ) );
	}
	$diff_months = ( ( $jy - $by ) * 12 ) + ( $jm - $bm );
	if ( $diff_months < 0 ) $diff_months = 0;

	$loan_num    = $base_num + $diff_months;
	$mnames      = function_exists( 'pz_fac_month_names' ) ? pz_fac_month_names() : [];
	$cur_mname   = $mnames[ $jm ] ?? 'آذر';
	$period_code = sprintf( '%04d-%02d', $jy, $jm );
	$en_n        = (string) (int) $loan_num;
	$lbl         = 'وام ' . $en_n;

	return [
		'num'         => $loan_num,
		'num_fa'      => $en_n,
		'label'       => $lbl,
		'badge'       => $lbl,
		'subtitle'    => $lbl,
		'jy'          => $jy,
		'jm'          => $jm,
		'jd'          => $jd,
		'month_name'  => $cur_mname,
		'period_code' => $period_code,
	];
}

/**
 * ساخت خودکار ۴ جدول اصلی + سطل بازیافت
 */
function pz_loan_ensure_tables() {
	static $done = false;
	if ( $done ) return;
	$done = true;

	$ver_key = 'pz_loan_db_ver';
	$target  = '6.17.1';
	if ( get_option( $ver_key ) === $target ) return;

	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$ch = $wpdb->get_charset_collate();

	/* ۱) جدول پایهٔ کارکنان (user) — ۱۰۰٪ فقط خواندنی در سامانه */
	$t_users = pz_loan_users_table();
	dbDelta( "CREATE TABLE {$t_users} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		nid varchar(12) NOT NULL,
		first_name varchar(100) NOT NULL DEFAULT '',
		last_name varchar(120) NOT NULL DEFAULT '',
		father varchar(100) NOT NULL DEFAULT '',
		sh_num varchar(40) NOT NULL DEFAULT '',
		emp_code varchar(50) NOT NULL DEFAULT '',
		mobile varchar(20) NOT NULL DEFAULT '',
		contract_type varchar(80) NOT NULL DEFAULT '',
		province varchar(120) NOT NULL DEFAULT '',
		workplace varchar(160) NOT NULL DEFAULT '',
		imported_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		UNIQUE KEY nid (nid),
		KEY province (province),
		KEY last_name (last_name)
	) {$ch};" );

	/* ۲) جدول اطلاعات ویرایش‌شده (useredite) — ذخیرهٔ ویرایش‌های وام‌گیرنده و ضامن */
	$t_edit = pz_loan_users_edit_table();
	dbDelta( "CREATE TABLE {$t_edit} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		nid varchar(12) NOT NULL,
		first_name varchar(100) NOT NULL DEFAULT '',
		last_name varchar(120) NOT NULL DEFAULT '',
		father varchar(100) NOT NULL DEFAULT '',
		sh_num varchar(40) NOT NULL DEFAULT '',
		emp_code varchar(50) NOT NULL DEFAULT '',
		mobile varchar(20) NOT NULL DEFAULT '',
		contract_type varchar(80) NOT NULL DEFAULT '',
		province varchar(120) NOT NULL DEFAULT '',
		workplace varchar(160) NOT NULL DEFAULT '',
		edited_role varchar(30) NOT NULL DEFAULT 'borrower',
		edited_by_nid varchar(12) NOT NULL DEFAULT '',
		edit_count int(11) unsigned NOT NULL DEFAULT 1,
		updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		UNIQUE KEY nid (nid),
		KEY province (province)
	) {$ch};" );

	/* ۳-الف) جدول کارشناسان / نمایندگان مجاز رفاه استان‌ها */
	$t_reps = pz_loan_reps_table();
	dbDelta( "CREATE TABLE {$t_reps} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		nid varchar(12) NOT NULL,
		full_name varchar(160) NOT NULL DEFAULT '',
		mobile varchar(20) NOT NULL DEFAULT '',
		province varchar(120) NOT NULL DEFAULT '',
		is_super tinyint(1) unsigned NOT NULL DEFAULT 0,
		added_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		UNIQUE KEY nid (nid),
		KEY province (province)
	) {$ch};" );

	/* ۳-ب) جدول سهمیه و بودجهٔ ماهانهٔ هر استان (مقدار مجاز) */
	$t_quotas = pz_loan_quotas_table();
	dbDelta( "CREATE TABLE {$t_quotas} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		province varchar(120) NOT NULL,
		allowed_mln int(11) unsigned NOT NULL DEFAULT 1000,
		updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		UNIQUE KEY province (province)
	) {$ch};" );

	/* ۴-الف) جدول پرونده‌های وام ثبت‌شده (وام‌گیرنده + ضامن + فرم تعهد امضاشده) */
	$t_reqs = pz_loan_reqs_table();
	dbDelta( "CREATE TABLE {$t_reqs} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		loan_num int(11) unsigned NOT NULL DEFAULT 4,
		period_code varchar(16) NOT NULL DEFAULT '',
		province varchar(120) NOT NULL DEFAULT '',
		rep_nid varchar(12) NOT NULL DEFAULT '',
		b_nid varchar(12) NOT NULL,
		b_first_name varchar(100) NOT NULL DEFAULT '',
		b_last_name varchar(120) NOT NULL DEFAULT '',
		b_father varchar(100) NOT NULL DEFAULT '',
		b_sh_num varchar(40) NOT NULL DEFAULT '',
		b_emp_code varchar(50) NOT NULL DEFAULT '',
		b_mobile varchar(20) NOT NULL DEFAULT '',
		b_contract varchar(80) NOT NULL DEFAULT '',
		b_province varchar(120) NOT NULL DEFAULT '',
		amount_mln int(11) unsigned NOT NULL DEFAULT 100,
		bank_name varchar(80) NOT NULL DEFAULT 'وام بانک ملت',
		g_nid varchar(12) NOT NULL DEFAULT '',
		g_first_name varchar(100) NOT NULL DEFAULT '',
		g_last_name varchar(120) NOT NULL DEFAULT '',
		g_father varchar(100) NOT NULL DEFAULT '',
		g_sh_num varchar(40) NOT NULL DEFAULT '',
		g_emp_code varchar(50) NOT NULL DEFAULT '',
		g_mobile varchar(20) NOT NULL DEFAULT '',
		g_contract varchar(80) NOT NULL DEFAULT '',
		g_workplace varchar(160) NOT NULL DEFAULT '',
		status varchar(30) NOT NULL DEFAULT 'step2_guarantor',
		signed_form_path varchar(255) NOT NULL DEFAULT '',
		signed_form_name varchar(180) NOT NULL DEFAULT '',
		signed_form_at datetime DEFAULT NULL,
		created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY b_nid (b_nid),
		KEY g_nid (g_nid),
		KEY province (province),
		KEY loan_num (loan_num),
		KEY status (status)
	) {$ch};" );

	/* ۴-ب) سطل بازیافت ۳۰ روزهٔ پرونده‌های وام (قانون ۱۲) */
	$t_trash = pz_loan_trash_table();
	dbDelta( "CREATE TABLE {$t_trash} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		orig_id bigint(20) unsigned NOT NULL DEFAULT 0,
		b_nid varchar(12) NOT NULL DEFAULT '',
		b_name varchar(200) NOT NULL DEFAULT '',
		g_nid varchar(12) NOT NULL DEFAULT '',
		g_name varchar(200) NOT NULL DEFAULT '',
		province varchar(120) NOT NULL DEFAULT '',
		amount_mln int(11) unsigned NOT NULL DEFAULT 0,
		loan_num int(11) unsigned NOT NULL DEFAULT 4,
		payload longtext NOT NULL,
		deleted_by varchar(60) NOT NULL DEFAULT '',
		deleted_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY b_nid (b_nid),
		KEY deleted_at (deleted_at)
	) {$ch};" );

	/* مقداردهی اولیهٔ سهمیهٔ استان‌ها (پیش‌فرض ۱,۰۰۰ میلیون تومان = ۱ میلیارد تومان برای هر استان) */
	$def_quota = (int) get_option( 'pz_loan_default_prov_quota_mln', 1000 );
	if ( $def_quota <= 0 ) $def_quota = 1000;
	foreach ( pz_loan_provinces_list() as $pr ) {
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_quotas} WHERE province = %s", $pr ) );
		if ( ! $exists ) {
			$wpdb->insert(
				$t_quotas,
				[
					'province'    => $pr,
					'allowed_mln' => $def_quota,
					'updated_at'  => current_time( 'mysql' ),
				],
				[ '%s', '%d', '%s' ]
			);
		}
	}

	/* 6.18.0: هیچ پاک‌سازی یا حذف خودکار اطلاعات کارکنان انجام نمی‌شود. */

	/* ثبت دو کارشناس ارشد پیش‌فرض (آقای محمد میعاد یزدی و خانم نیلوفر حیدری) */
	$super_reps = [
		[
			'nid'       => '4480185471',
			'full_name' => 'محمد میعاد یزدی',
			'mobile'    => '09025789969',
			'province'  => 'تهران',
			'is_super'  => 1,
		],
		[
			'nid'       => '4609973545',
			'full_name' => 'نیلوفر حیدری',
			'mobile'    => '09012896473',
			'province'  => 'تهران',
			'is_super'  => 1,
		],
	];
	foreach ( $super_reps as $sr ) {
		$ex = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_reps} WHERE nid = %s", $sr['nid'] ) );
		if ( ! $ex ) {
			$wpdb->insert(
				$t_reps,
				[
					'nid'       => $sr['nid'],
					'full_name' => $sr['full_name'],
					'mobile'    => $sr['mobile'],
					'province'  => $sr['province'],
					'is_super'  => $sr['is_super'],
					'added_at'  => current_time( 'mysql' ),
				],
				[ '%s', '%s', '%s', '%s', '%d', '%s' ]
			);
		}
	}

	update_option( $ver_key, $target, false );
}
add_action( 'init', 'pz_loan_ensure_tables', 5 );


/* ═══════════════════════════════════════════════════
 *  ۲) خواندن اطلاعات کارمند (اولویت با جدول useredite، سپس جدول خواندنی user)
 * ═══════════════════════════════════════════════════ */

/**
 * خواندن اطلاعات یک کارمند با کد ملی:
 *   ۱. ابتدا جدول `wp_pz_loan_users_edit` (`useredite`) بررسی می‌شود تا همیشه آخرین اطلاعات ویرایش‌شده خوانده شود.
 *   ۲. اگر در `useredite` نبود، از جدول پایه و فقط خواندنی `wp_pz_loan_users` (`user`) خوانده می‌شود.
 *   ۳. اگر در هیچ‌کدام نبود ولی در `wp_pz_people` بود، به صورت خواندنی بازگردانده می‌شود.
 *
 * @param string $nid
 * @return array|null
 */
function pz_loan_get_person( $nid ) {
	pz_loan_ensure_tables();
	global $wpdb;

	$nid = function_exists( 'pz_clean_nid' ) ? pz_clean_nid( $nid ) : preg_replace( '/\D+/', '', (string) $nid );
	if ( strlen( $nid ) !== 10 ) return null;

	$t_edit  = pz_loan_users_edit_table();
	$t_users = pz_loan_users_table();

	$edit_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_edit} WHERE nid = %s LIMIT 1", $nid ), ARRAY_A );
	$base_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_users} WHERE nid = %s LIMIT 1", $nid ), ARRAY_A );

	if ( $edit_row ) {
		/* ادغام هوشمند: هر فیلدی که در useredite پر است اولویت دارد؛ اگر خالی بود از user تکمیل می‌شود */
		$merged = [
			'nid'           => $nid,
			'first_name'    => $edit_row['first_name'] !== '' ? $edit_row['first_name'] : ( $base_row['first_name'] ?? '' ),
			'last_name'     => $edit_row['last_name'] !== '' ? $edit_row['last_name'] : ( $base_row['last_name'] ?? '' ),
			'father'        => $edit_row['father'] !== '' ? $edit_row['father'] : ( $base_row['father'] ?? '' ),
			'sh_num'        => $edit_row['sh_num'] !== '' ? $edit_row['sh_num'] : ( $base_row['sh_num'] ?? '' ),
			'emp_code'      => $edit_row['emp_code'] !== '' ? $edit_row['emp_code'] : ( $base_row['emp_code'] ?? '' ),
			'mobile'        => $edit_row['mobile'] !== '' ? $edit_row['mobile'] : ( $base_row['mobile'] ?? '' ),
			'contract_type' => $edit_row['contract_type'] !== '' ? $edit_row['contract_type'] : ( $base_row['contract_type'] ?? 'رسمی' ),
			'province'      => $edit_row['province'] !== '' ? $edit_row['province'] : ( $base_row['province'] ?? '' ),
			'workplace'     => $edit_row['workplace'] !== '' ? $edit_row['workplace'] : ( $base_row['workplace'] ?? '' ),
			'source'        => 'useredite',
			'updated_at'    => $edit_row['updated_at'] ?? '',
			'edit_count'    => (int) ( $edit_row['edit_count'] ?? 1 ),
		];
		if ( $merged['workplace'] === '' && $merged['province'] !== '' ) {
			$merged['workplace'] = $merged['province'];
		}
		return $merged;
	}

	if ( $base_row ) {
		return [
			'nid'           => $nid,
			'first_name'    => (string) $base_row['first_name'],
			'last_name'     => (string) $base_row['last_name'],
			'father'        => (string) $base_row['father'],
			'sh_num'        => (string) $base_row['sh_num'],
			'emp_code'      => (string) $base_row['emp_code'],
			'mobile'        => (string) $base_row['mobile'],
			'contract_type' => $base_row['contract_type'] !== '' ? (string) $base_row['contract_type'] : 'رسمی',
			'province'      => (string) $base_row['province'],
			'workplace'     => $base_row['workplace'] !== '' ? (string) $base_row['workplace'] : (string) $base_row['province'],
			'source'        => 'user',
			'updated_at'    => $base_row['imported_at'] ?? '',
			'edit_count'    => 0,
		];
	}

	/* پشتیبان خواندنی از جدول جامع کارکنان اگر هنوز در wp_pz_loan_users نبود */
	if ( function_exists( 'pz_people_get' ) ) {
		$p = pz_people_get( $nid );
		if ( $p ) {
			$p = (array) $p;
			$prov = trim( (string) ( $p['region'] ?? '' ) );
			if ( $prov === '' ) $prov = 'اصفهان';
			return [
				'nid'           => $nid,
				'first_name'    => (string) ( $p['first_name'] ?? '' ),
				'last_name'     => (string) ( $p['last_name'] ?? '' ),
				'father'        => '',
				'sh_num'        => '',
				'emp_code'      => (string) ( $p['emp_code'] ?? '' ),
				'mobile'        => (string) ( $p['mobile'] ?? '' ),
				'contract_type' => 'رسمی',
				'province'      => $prov,
				'workplace'     => (string) ( $p['unit'] ?? $prov ),
				'source'        => 'people_fallback',
				'updated_at'    => '',
				'edit_count'    => 0,
			];
		}
	}

	return null;
}

/**
 * ذخیرهٔ اطلاعات ویرایش‌شده (وام‌گیرنده یا ضامن) منحصراً در جدول `useredite` (`wp_pz_loan_users_edit`)
 * بدون هیچ‌گونه دست‌کاری در جدول خواندنی `user` (`wp_pz_loan_users`)!
 *
 * @param string $nid
 * @param array  $data
 * @param string $role         'borrower' | 'guarantor'
 * @param string $editor_nid
 * @return bool
 */
function pz_loan_save_user_edit( $nid, $data, $role = 'borrower', $editor_nid = '' ) {
	pz_loan_ensure_tables();
	global $wpdb;

	$nid = function_exists( 'pz_clean_nid' ) ? pz_clean_nid( $nid ) : preg_replace( '/\D+/', '', (string) $nid );
	if ( strlen( $nid ) !== 10 ) return false;

	$cur  = pz_loan_get_person( $nid );
	$t_ed = pz_loan_users_edit_table();
	$ex   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_ed} WHERE nid = %s LIMIT 1", $nid ), ARRAY_A );

	$first_name    = isset( $data['first_name'] ) ? sanitize_text_field( $data['first_name'] ) : ( $cur['first_name'] ?? '' );
	$last_name     = isset( $data['last_name'] ) ? sanitize_text_field( $data['last_name'] ) : ( $cur['last_name'] ?? '' );
	$father        = isset( $data['father'] ) ? sanitize_text_field( $data['father'] ) : ( $cur['father'] ?? '' );
	$sh_num        = isset( $data['sh_num'] ) ? sanitize_text_field( $data['sh_num'] ) : ( $cur['sh_num'] ?? '' );
	$emp_code      = isset( $data['emp_code'] ) ? sanitize_text_field( $data['emp_code'] ) : ( $cur['emp_code'] ?? '' );
	$mobile        = isset( $data['mobile'] ) ? sanitize_text_field( $data['mobile'] ) : ( $cur['mobile'] ?? '' );
	$contract_type = isset( $data['contract_type'] ) ? sanitize_text_field( $data['contract_type'] ) : ( $cur['contract_type'] ?? 'رسمی' );
	$province      = isset( $data['province'] ) ? sanitize_text_field( $data['province'] ) : ( $cur['province'] ?? '' );
	$workplace     = isset( $data['workplace'] ) ? sanitize_text_field( $data['workplace'] ) : ( $cur['workplace'] ?? $province );

	if ( $ex ) {
		$saved = $wpdb->update(
			$t_ed,
			[
				'first_name'    => $first_name,
				'last_name'     => $last_name,
				'father'        => $father,
				'sh_num'        => $sh_num,
				'emp_code'      => $emp_code,
				'mobile'        => $mobile,
				'contract_type' => $contract_type,
				'province'      => $province,
				'workplace'     => $workplace,
				'edited_role'   => sanitize_key( $role ),
				'edited_by_nid' => sanitize_text_field( $editor_nid ),
				'edit_count'    => ( (int) $ex['edit_count'] ) + 1,
				'updated_at'    => current_time( 'mysql' ),
			],
			[ 'nid' => $nid ],
			[ '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' ],
			[ '%s' ]
		);
		return $saved !== false;
	}

	$saved = $wpdb->insert(
		$t_ed,
		[
			'nid'           => $nid,
			'first_name'    => $first_name,
			'last_name'     => $last_name,
			'father'        => $father,
			'sh_num'        => $sh_num,
			'emp_code'      => $emp_code,
			'mobile'        => $mobile,
			'contract_type' => $contract_type,
			'province'      => $province,
			'workplace'     => $workplace,
			'edited_role'   => sanitize_key( $role ),
			'edited_by_nid' => sanitize_text_field( $editor_nid ),
			'edit_count'    => 1,
			'updated_at'    => current_time( 'mysql' ),
		],
		[ '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' ]
	);
	return $saved !== false;
}


/* ═══════════════════════════════════════════════════
 *  ۳) تشخیص استان کارشناس رفاه و سهمیهٔ ماهانهٔ استان («مقدار مجاز»)
 * ═══════════════════════════════════════════════════ */

/**
 * دریافت اطلاعات کارشناس رفاه واردشده (استان و سطح دسترسی)
 *
 * @param string $rep_nid
 * @param bool   $is_wp_admin
 * @return array [ 'nid' => ..., 'province' => ..., 'is_super' => bool, 'full_name' => ... ]
 */
function pz_loan_get_rep_context( $rep_nid, $is_wp_admin = false ) {
	pz_loan_ensure_tables();
	global $wpdb;

	$nid    = function_exists( 'pz_clean_nid' ) ? pz_clean_nid( $rep_nid ) : preg_replace( '/\D+/', '', (string) $rep_nid );
	$t_reps = pz_loan_reps_table();
	$row    = $nid !== '' ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_reps} WHERE nid = %s LIMIT 1", $nid ), ARRAY_A ) : null;

	$super_nids = [ '4480185471', '4609973545', str_repeat( '1', 10 ) ];
	$is_super   = $is_wp_admin || in_array( $nid, $super_nids, true ) || ( $row && ! empty( $row['is_super'] ) );

	$prov = '';
	$name = '';
	if ( $nid !== '' ) {
		$p = pz_loan_get_person( $nid );
		if ( $p && $p['province'] !== '' ) {
			$prov = trim( (string) $p['province'] );
			$name = trim( $p['first_name'] . ' ' . $p['last_name'] );
		}
	}
	if ( $row ) {
		$prov = trim( (string) $row['province'] );
		if ( $name === '' ) $name = trim( (string) $row['full_name'] );
	}
	if ( $prov === '' ) $prov = 'تهران';

	return [
		'nid'       => $nid,
		'full_name' => $name !== '' ? $name : 'کارشناس رفاه',
		'province'  => $prov,
		'is_super'  => $is_super,
	];
}

/**
 * محاسبهٔ دقیق «مقدار مجاز» (سهمیهٔ ماهانهٔ استان)، مصرف‌شده و باقی‌مانده
 *
 * @param string   $province
 * @param int|null $loan_num   نوبت وام (اگر خالی باشد، نوبت ماه جاری)
 * @param int      $exclude_id شناسهٔ پرونده برای استثنا هنگام ویرایش
 * @return array [ 'province' => ..., 'allowed_mln' => int, 'used_mln' => int, 'remaining_mln' => int, 'allowed_toman' => int, 'remaining_toman' => int ]
 */
function pz_loan_prov_quota_info( $province, $loan_num = null, $exclude_id = 0 ) {
	pz_loan_ensure_tables();
	global $wpdb;

	if ( $loan_num === null ) {
		$info     = pz_loan_current_info();
		$loan_num = (int) $info['num'];
	}

	$prov     = trim( (string) $province );
	$t_quotas = pz_loan_quotas_table();
	$t_reqs   = pz_loan_reqs_table();

	$allowed_mln = $wpdb->get_var( $wpdb->prepare( "SELECT allowed_mln FROM {$t_quotas} WHERE province = %s LIMIT 1", $prov ) );
	if ( $allowed_mln === null ) {
		/* جستجوی فازی با نرمال‌سازی نام استان */
		$all_q = $wpdb->get_results( "SELECT province, allowed_mln FROM {$t_quotas}", ARRAY_A );
		foreach ( (array) $all_q as $qr ) {
			if ( pz_loan_same_prov( $qr['province'], $prov ) ) {
				$allowed_mln = (int) $qr['allowed_mln'];
				break;
			}
		}
	}
	if ( $allowed_mln === null ) {
		$allowed_mln = (int) get_option( 'pz_loan_default_prov_quota_mln', 1000 );
	}
	if (get_option('pz_lm_schema') === '6.18.0') {
		$per = $wpdb->get_var($wpdb->prepare('SELECT allowed_mln FROM '.pz_lm_table('period_quotas').' WHERE loan_num=%d AND province=%s',(int)$loan_num,$prov));
		$allowed_mln = $per === null ? 0 : (int)$per;
	}
	$allowed_mln = max( 0, (int) $allowed_mln );

	/* محاسبهٔ مجموع وام‌های ثبت‌شده در این استان و این نوبت وام */
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, province, amount_mln FROM {$t_reqs} WHERE loan_num = %d AND id != %d AND id NOT IN (SELECT req_id FROM {$wpdb->prefix}pz_loan_recycle) AND id NOT IN (SELECT req_id FROM {$wpdb->prefix}pz_loan_cancellations WHERE state='approved')",
			(int) $loan_num,
			(int) $exclude_id
		),
		ARRAY_A
	);
	$used_mln = 0;
	foreach ( (array) $rows as $r ) {
		if ( pz_loan_same_prov( $r['province'], $prov ) ) {
			$used_mln += (int) $r['amount_mln'];
		}
	}

	$remaining_mln = max( 0, $allowed_mln - $used_mln );

	return [
		'province'        => $prov,
		'loan_num'        => (int) $loan_num,
		'allowed_mln'     => $allowed_mln,
		'used_mln'        => $used_mln,
		'remaining_mln'   => $remaining_mln,
		'allowed_toman'   => $allowed_mln * 1000000,
		'used_toman'      => $used_mln * 1000000,
		'remaining_toman' => $remaining_mln * 1000000,
	];
}


/* ═══════════════════════════════════════════════════
 *  ۴) قوانین اعتبارسنجی وام‌گیرنده (حداکثر ۱ بار در کل طرح) و ضامن (حداکثر ۲ بار + هم‌استان)
 * ═══════════════════════════════════════════════════ */

/**
 * بررسی صلاحیت کد ملی وام‌گیرنده:
 *   ۱. وجود در بانک اطلاعات (useredite / user)
 *   ۲. هم‌استان بودن با کارشناس رفاه استان
 *   ۳. سقف کل طرح: حداکثر ۱ بار وام‌گیرنده در کل این طرح وام (در تمام دوره‌ها)
 *
 * @param string $b_nid
 * @param string $officer_prov
 * @param bool   $is_super
 * @param int    $exclude_req_id
 * @return array [ 'ok' => bool, 'msg' => string, 'person' => array|null, 'prev_reqs' => array ]
 */
function pz_loan_check_borrower( $b_nid, $officer_prov, $is_super = false, $exclude_req_id = 0 ) {
	pz_loan_ensure_tables();
	global $wpdb;

	$nid = function_exists( 'pz_clean_nid' ) ? pz_clean_nid( $b_nid ) : preg_replace( '/\D+/', '', (string) $b_nid );
	if ( strlen( $nid ) !== 10 ) {
		return [ 'ok' => false, 'msg' => 'کد ملی وام‌گیرنده باید دقیقاً 10 رقم باشد.', 'person' => null ];
	}

	$person = pz_loan_get_person( $nid );
	if ( ! $person ) {
		return [
			'ok'     => false,
			'msg'    => 'کد ملی واردشده در بانک اطلاعات کارکنان یافت نشد.',
			'person' => null,
		];
	}

	if(!$exclude_req_id && get_option('pz_lm_period_paused',0))return ['ok'=>false,'msg'=>'دوره غیرفعال است؛ ثبت وام جدید متوقف شده است.','person'=>null];
	$period=pz_loan_current_info();
	if (!$exclude_req_id && function_exists('pz_lm_member') && !pz_lm_member($nid,$period['num'])) {
		return ['ok'=>false,'msg'=>'این فرد در فهرست افراد مجاز دورهٔ فعال نیست.','person'=>null];
	}
	/* بررسی قرنطینهٔ استانی: کارشناس هر استان فقط به کارکنان استان خودش دسترسی دارد */
	if ( $person['province'] !== '' && $officer_prov !== '' && ! pz_loan_same_prov( $person['province'], $officer_prov ) ) {
		return [
			'ok'     => false,
			'msg'    => 'این کاربر در لیست نیست',
			'person' => null,
		];
	}

	/* بررسی سقف مجاز دریافت وام در کل این طرح (حداکثر ۱ بار) */
	$max_b  = max( 1, (int) get_option( 'pz_loan_max_borrow_times', 1 ) );
	$t_reqs = pz_loan_reqs_table();
	$prev   = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, loan_num, amount_mln, province, created_at FROM {$t_reqs} WHERE b_nid = %s AND id != %d AND id NOT IN (SELECT req_id FROM {$wpdb->prefix}pz_loan_recycle) AND id NOT IN (SELECT req_id FROM {$wpdb->prefix}pz_loan_cancellations WHERE state='approved') ORDER BY id DESC",
			$nid,
			(int) $exclude_req_id
		),
		ARRAY_A
	);

	if ( count( $prev ) >= $max_b ) {
		$last = $prev[0];
		$lnum = (int) $last['loan_num'];
		$aml  = (int) $last['amount_mln'];
		return [
			'ok'        => false,
			'msg'       => sprintf(
				'خطای سقف مجاز وام: کد ملی %s قبلاً در «وام %d» به مبلغ %d میلیون تومان تسهیلات دریافت کرده است. طبق مقررات، هر کارمند در کل این طرح وام فقط %d بار مجاز به دریافت وام است.',
				pz_loan_en_num( $nid ),
				$lnum,
				$aml,
				$max_b
			),
			'person'    => $person,
			'prev_reqs' => $prev,
		];
	}

	return [
		'ok'        => true,
		'msg'       => '',
		'person'    => $person,
		'prev_reqs' => $prev,
	];
}

/**
 * بررسی صلاحیت کد ملی ضامن:
 *   ۱. وجود در بانک اطلاعات (useredite / user)
 *   ۲. یکسان نبودن کد ملی ضامن و وام‌گیرنده
 *   ۳. هم‌استان بودن با وام‌گیرنده / استان کارشناس
 *   ۴. سقف ضمانت در کل این طرح: حداکثر ۲ بار (چه در یک دوره و چه در دوره‌های مختلف)
 *
 * @param string $g_nid
 * @param string $b_nid
 * @param string $target_prov
 * @param int    $exclude_req_id
 * @return array [ 'ok' => bool, 'msg' => string, 'person' => array|null, 'used_count' => int ]
 */
function pz_loan_check_guarantor( $g_nid, $b_nid, $target_prov, $exclude_req_id = 0 ) {
	pz_loan_ensure_tables();
	global $wpdb;

	$gnid = function_exists( 'pz_clean_nid' ) ? pz_clean_nid( $g_nid ) : preg_replace( '/\D+/', '', (string) $g_nid );
	$bnid = function_exists( 'pz_clean_nid' ) ? pz_clean_nid( $b_nid ) : preg_replace( '/\D+/', '', (string) $b_nid );

	if ( strlen( $gnid ) !== 10 ) {
		return [ 'ok' => false, 'msg' => 'کد ملی ضامن باید دقیقاً 10 رقم باشد.', 'person' => null, 'used_count' => 0 ];
	}

	if ( $gnid === $bnid && $bnid !== '' ) {
		return [ 'ok' => false, 'msg' => 'خطا: وام‌گیرنده نمی‌تواند ضامنِ خودش باشد. لطفاً کد ملی شخص دیگری از همان استان را وارد کنید.', 'person' => null, 'used_count' => 0 ];
	}

	$person = pz_loan_get_person( $gnid );
	if ( ! $person ) {
		return [
			'ok'         => false,
			'msg'        => 'کد ملی ضامن در بانک اطلاعات کارکنان یافت نشد.',
			'person'     => null,
			'used_count' => 0,
		];
	}

	/* شرط اجباری هم‌استان بودن ضامن */
	if ( $person['province'] !== '' && $target_prov !== '' && ! pz_loan_same_prov( $person['province'], $target_prov ) ) {
		return [
			'ok'         => false,
			'msg'        => sprintf(
				'خطای محدودیت استانی ضامن: کد ملی واردشده متعلق به استان «%s» است. ضامن الزاما باید از کارکنان همان استان «%s» باشد.',
				$person['province'],
				$target_prov
			),
			'person'     => null,
			'used_count' => 0,
		];
	}

	/* بررسی سقف ضمانت در کل این طرح (حداکثر ۲ بار — چه در یک دوره چه در دوره‌های مختلف) */
	$max_g  = max( 1, (int) get_option( 'pz_loan_max_guarantee_times', 2 ) );
	$t_reqs = pz_loan_reqs_table();
	$prev   = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, loan_num, b_nid, b_first_name, b_last_name FROM {$t_reqs} WHERE g_nid = %s AND id != %d AND id NOT IN (SELECT req_id FROM {$wpdb->prefix}pz_loan_recycle) AND id NOT IN (SELECT req_id FROM {$wpdb->prefix}pz_loan_cancellations WHERE state='approved') ORDER BY id DESC",
			$gnid,
			(int) $exclude_req_id
		),
		ARRAY_A
	);
	$used_cnt = count( $prev );

	if ( $used_cnt >= $max_g ) {
		return [
			'ok'         => false,
			'msg'        => sprintf(
				'خطای سقف مجاز ضمانت: کد ملی %s (%s %s) قبلاً %d بار در این طرح وام ضمانت کرده است. طبق مقررات، هر کارمند در کل این طرح حداکثر %d بار می‌تواند ضامن شود.',
				pz_loan_en_num( $gnid ),
				$person['first_name'],
				$person['last_name'],
				$used_cnt,
				$max_g
			),
			'person'     => $person,
			'used_count' => $used_cnt,
		];
	}

	return [
		'ok'         => true,
		'msg'        => '',
		'person'     => $person,
		'used_count' => $used_cnt,
	];
}


/* ═══════════════════════════════════════════════════
 *  ۵) بارگذاری امن فرم تعهد و کسر از حقوق امضاشده
 * ═══════════════════════════════════════════════════ */

/**
 * ذخیرهٔ فایل اسکن/تصویر فرم تعهد امضاشده برای یک پروندهٔ وام
 *
 * @param int   $req_id
 * @param array $file   $_FILES['signed_form']
 * @return array [ 'ok' => bool, 'msg' => string ]
 */
function pz_loan_upload_signed_form( $req_id, $file ) {
	pz_loan_ensure_tables();
	global $wpdb;

	$req_id = (int) $req_id;
	if ( $req_id <= 0 ) return [ 'ok' => false, 'msg' => 'شناسهٔ پروندهٔ وام معتبر نیست.' ];

	if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return [ 'ok' => false, 'msg' => 'لطفاً فایل فرم تعهد امضاشده (PDF یا تصویر) را انتخاب کنید.' ];
	}

	$orig_name = sanitize_file_name( (string) ( $file['name'] ?? 'commitment-form.pdf' ) );
	$ext       = strtolower( pathinfo( $orig_name, PATHINFO_EXTENSION ) );
	$allowed   = [ 'pdf', 'jpg', 'jpeg', 'png', 'webp' ];
	if ( ! in_array( $ext, $allowed, true ) ) {
		return [ 'ok' => false, 'msg' => 'فرمت فایل مجاز نیست. فقط فایل‌های PDF، JPG، PNG یا WEBP مجاز هستند.' ];
	}

	if ( (int) ( $file['size'] ?? 0 ) > 15 * 1024 * 1024 ) {
		return [ 'ok' => false, 'msg' => 'حجم فایل نباید بیشتر از ۱۵ مگابایت باشد.' ];
	}

	$up_dir   = wp_upload_dir();
	$sub_dir  = '/pz-loan-forms/' . gmdate( 'Y-m' );
	$dest_dir = $up_dir['basedir'] . $sub_dir;
	if ( ! file_exists( $dest_dir ) ) {
		wp_mkdir_p( $dest_dir );
	}
	/* محافظت از پوشه با index.php */
	if ( ! file_exists( $dest_dir . '/index.php' ) ) {
		@file_put_contents( $dest_dir . '/index.php', "<?php // Silence is golden.\n" );
	}

	$safe_name = 'loan-' . $req_id . '-' . wp_generate_password( 10, false ) . '.' . $ext;
	$dest_path = $dest_dir . '/' . $safe_name;
	$rel_url   = $up_dir['baseurl'] . $sub_dir . '/' . $safe_name;

	if ( ! @move_uploaded_file( $file['tmp_name'], $dest_path ) ) {
		return [ 'ok' => false, 'msg' => 'ذخیرهٔ فایل روی سرور انجام نشد. دسترسی پوشهٔ آپلود را بررسی کنید.' ];
	}

	$t_reqs = pz_loan_reqs_table();
	$wpdb->update(
		$t_reqs,
		[
			'signed_form_path' => $rel_url,
			'signed_form_name' => $orig_name,
			'signed_form_at'   => current_time( 'mysql' ),
			'status'           => 'completed',
			'updated_at'       => current_time( 'mysql' ),
		],
		[ 'id' => $req_id ],
		[ '%s', '%s', '%s', '%s', '%s' ],
		[ '%d' ]
	);

	return [ 'ok' => true, 'msg' => 'فرم تعهد و کسر از حقوق امضاشده با موفقیت بارگذاری و پرونده تکمیل شد.' ];
}


/* ═══════════════════════════════════════════════════
 *  ۶) درون‌ریزی اکسل (.xlsx / .csv) برای بانک پایه (user)، کارشناسان و سهمیه استان‌ها
 * ═══════════════════════════════════════════════════ */

/**
 * خواندن آرایهٔ ردیف‌های خام از فایل اکسل (.xlsx) یا CSV (.csv / .txt)
 *
 * @param array $file $_FILES[...]
 * @return array [ 'ok' => bool, 'msg' => string, 'rows' => array ]
 */
function pz_loan_read_raw_spreadsheet( $file ) {
	if ( empty( $file['tmp_name'] ) || ( ! is_uploaded_file( $file['tmp_name'] ) && ! file_exists( $file['tmp_name'] ) ) ) {
		return [ 'ok' => false, 'msg' => 'فایلی انتخاب نشده است.', 'rows' => [] ];
	}

	$name = strtolower( (string) ( $file['name'] ?? '' ) );
	$path = $file['tmp_name'];

	if ( substr( $name, -5 ) === '.xlsx' && function_exists( 'pz_acc_zip_read' ) ) {
		$shared = [];
		$ss     = pz_acc_zip_read( $path, 'xl/sharedStrings.xml' );
		if ( $ss && preg_match_all( '/<si>(.*?)<\/si>/s', $ss, $m ) ) {
			foreach ( $m[1] as $si ) {
				$txt = '';
				if ( preg_match_all( '/<t[^>]*>(.*?)<\/t>/s', $si, $tm ) ) {
					$txt = implode( '', $tm[1] );
				}
				$shared[] = html_entity_decode( $txt, ENT_QUOTES, 'UTF-8' );
			}
		}
		$sheet = pz_acc_zip_read( $path, 'xl/worksheets/sheet1.xml' );
		if ( ! $sheet ) {
			return [ 'ok' => false, 'msg' => 'قرائت فایل xlsx ممکن نشد. لطفاً با فرمت CSV UTF-8 ذخیره کنید.', 'rows' => [] ];
		}
		$raw_rows = [];
		if ( preg_match_all( '/<row\b[^>]*>(.*?)<\/row>/s', $sheet, $rm ) ) {
			foreach ( $rm[1] as $rxml ) {
				$cells = [];
				$seq   = 0;
				if ( preg_match_all( '/<c\b([^>]*)>(.*?)<\/c>/s', $rxml, $cm, PREG_SET_ORDER ) ) {
					foreach ( $cm as $c ) {
						$attr = $c[1] ?? '';
						$body = $c[2] ?? '';
						$type = preg_match( '/\bt="([^"]+)"/', $attr, $tm ) ? $tm[1] : '';
						$ref  = preg_match( '/\br="([^"]+)"/', $attr, $rf ) ? $rf[1] : '';
						$val  = '';
						if ( preg_match( '/<v>(.*?)<\/v>/s', $body, $vm ) ) $val = $vm[1];
						if ( $type === 's' ) $val = $shared[ (int) $val ] ?? '';
						if ( ( $type === 'inlineStr' || $type === 'str' ) && preg_match( '/<t[^>]*>(.*?)<\/t>/s', $body, $im ) ) $val = $im[1];
						$val  = html_entity_decode( (string) $val, ENT_QUOTES, 'UTF-8' );
						$cidx = function_exists( 'pz_acc_xlsx_col_idx' ) ? pz_acc_xlsx_col_idx( $ref ) : -1;
						if ( $cidx < 0 ) $cidx = $seq;
						$cells[ $cidx ] = trim( $val );
						$seq = $cidx + 1;
					}
				}
				if ( ! empty( $cells ) ) $raw_rows[] = $cells;
			}
		}
		return [ 'ok' => true, 'msg' => '', 'rows' => $raw_rows ];
	}

	/* خواندن CSV / TXT */
	$raw = (string) @file_get_contents( $path );
	$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
	$lines = preg_split( '/\r\n|\r|\n/', $raw );
	$rows  = [];
	foreach ( $lines as $ln ) {
		if ( trim( $ln ) === '' ) continue;
		$delim = ( substr_count( $ln, ';' ) > substr_count( $ln, ',' ) ) ? ';' : ( ( substr_count( $ln, "\t" ) > substr_count( $ln, ',' ) ) ? "\t" : ',' );
		$cells = array_map( 'trim', str_getcsv( $ln, $delim ) );
		if ( ! empty( $cells ) ) $rows[] = $cells;
	}
	return [ 'ok' => true, 'msg' => '', 'rows' => $rows ];
}

/**
 * درون‌ریزی فایل اکسل/CSV به جدول پایه و فقط خواندنی `wp_pz_loan_users` (`user`)
 *
 * @param array $file
 * @param bool  $replace_all پاک‌سازی قبلی؟
 * @return array [ 'ok' => bool, 'msg' => string, 'added' => int, 'updated' => int ]
 */
function pz_loan_import_base_users( $file, $replace_all = false ) {
	pz_loan_ensure_tables();
	global $wpdb;

	$parsed = pz_loan_read_raw_spreadsheet( $file );
	if ( ! $parsed['ok'] || empty( $parsed['rows'] ) ) {
		return [ 'ok' => false, 'msg' => $parsed['msg'] ?: 'فایل خالی است.', 'added' => 0, 'updated' => 0 ];
	}

	$rows    = $parsed['rows'];
	$t_users = pz_loan_users_table();

	if ( $replace_all ) {
		$wpdb->query( "TRUNCATE TABLE {$t_users}" );
	}

	/* تشخیص سطر عنوان */
	$head = $rows[0];
	$map  = [];
	foreach ( $head as $idx => $h ) {
		$h_clean = str_replace( [ 'ي', 'ك', "\xE2\x80\x8C" ], [ 'ی', 'ک', ' ' ], trim( (string) $h ) );
		if ( preg_match( '/(کد\s*ملی|شماره\s*ملی|nid|national)/iu', $h_clean ) ) $map['nid'] = $idx;
		elseif ( preg_match( '/^(نام|first)/iu', $h_clean ) && ! preg_match( '/(خانوادگی|پدر)/u', $h_clean ) ) $map['first_name'] = $idx;
		elseif ( preg_match( '/(نام\s*خانوادگی|فامیل|شهرت|last)/iu', $h_clean ) ) $map['last_name'] = $idx;
		elseif ( preg_match( '/(پدر|father)/iu', $h_clean ) ) $map['father'] = $idx;
		elseif ( preg_match( '/(شناسنامه|ش\s*ش)/iu', $h_clean ) ) $map['sh_num'] = $idx;
		elseif ( preg_match( '/(پرسنلی|کارمندی|شماره\s*کارمند|emp)/iu', $h_clean ) ) $map['emp_code'] = $idx;
		elseif ( preg_match( '/(همراه|موبایل|تلفن|تماس|mobile|phone)/iu', $h_clean ) ) $map['mobile'] = $idx;
		elseif ( preg_match( '/(قرارداد|استخدام|وضعیت|contract)/iu', $h_clean ) ) $map['contract_type'] = $idx;
		elseif ( preg_match( '/(استان|منطقه|معاونت|province|region)/iu', $h_clean ) ) $map['province'] = $idx;
		elseif ( preg_match( '/(محل\s*خدمت|واحد|اداره|workplace|unit)/iu', $h_clean ) ) $map['workplace'] = $idx;
	}

	if ( isset( $map['nid'] ) ) {
		array_shift( $rows );
	} else {
		/* ترتیب پیش‌فرض ستون‌ها اگر سطر اول عنوان نداشت:
		   0:کدملی, 1:نام, 2:نام خانوادگی, 3:نام پدر, 4:شماره شناسنامه, 5:کد پرسنلی, 6:شماره همراه, 7:نوع قرارداد, 8:استان, 9:محل خدمت */
		$map = [
			'nid'           => 0,
			'first_name'    => 1,
			'last_name'     => 2,
			'father'        => 3,
			'sh_num'        => 4,
			'emp_code'      => 5,
			'mobile'        => 6,
			'contract_type' => 7,
			'province'      => 8,
			'workplace'     => 9,
		];
	}

	$added = 0;
	foreach ( $rows as $r ) {
		$raw_nid = (string) ( $r[ $map['nid'] ] ?? '' );
		$nid     = function_exists( 'pz_clean_nid' ) ? pz_clean_nid( $raw_nid ) : preg_replace( '/\D+/', '', $raw_nid );
		if ( strlen( $nid ) >= 8 && strlen( $nid ) < 10 ) {
			$nid = str_pad( $nid, 10, '0', STR_PAD_LEFT );
		}
		if ( strlen( $nid ) !== 10 ) continue;

		$fn   = isset( $map['first_name'] ) ? sanitize_text_field( (string) ( $r[ $map['first_name'] ] ?? '' ) ) : '';
		$ln   = isset( $map['last_name'] ) ? sanitize_text_field( (string) ( $r[ $map['last_name'] ] ?? '' ) ) : '';
		$fa   = isset( $map['father'] ) ? sanitize_text_field( (string) ( $r[ $map['father'] ] ?? '' ) ) : '';
		$sh   = isset( $map['sh_num'] ) ? sanitize_text_field( (string) ( $r[ $map['sh_num'] ] ?? '' ) ) : '';
		$emp  = isset( $map['emp_code'] ) ? sanitize_text_field( (string) ( $r[ $map['emp_code'] ] ?? '' ) ) : '';
		$mob  = isset( $map['mobile'] ) ? sanitize_text_field( (string) ( $r[ $map['mobile'] ] ?? '' ) ) : '';
		$cnt  = isset( $map['contract_type'] ) ? sanitize_text_field( (string) ( $r[ $map['contract_type'] ] ?? '' ) ) : 'رسمی';
		$prov = isset( $map['province'] ) ? sanitize_text_field( (string) ( $r[ $map['province'] ] ?? '' ) ) : 'اصفهان';
		$wk   = isset( $map['workplace'] ) ? sanitize_text_field( (string) ( $r[ $map['workplace'] ] ?? '' ) ) : $prov;

		if ( $cnt === '' ) $cnt = 'رسمی';
		if ( $prov === '' ) $prov = 'اصفهان';
		if ( $wk === '' ) $wk = $prov;

		$wpdb->replace(
			$t_users,
			[
				'nid'           => $nid,
				'first_name'    => $fn,
				'last_name'     => $ln,
				'father'        => $fa,
				'sh_num'        => $sh,
				'emp_code'      => $emp,
				'mobile'        => $mob,
				'contract_type' => $cnt,
				'province'      => $prov,
				'workplace'     => $wk,
				'imported_at'   => current_time( 'mysql' ),
			],
			[ '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
		);
		$added++;
	}

	return [
		'ok'    => true,
		'msg'   => sprintf( 'بانک اطلاعات پایهٔ کارکنان (user — فقط خواندنی) با موفقیت به‌روزرسانی شد (%d رکورد ثبت شد).', $added ),
		'added' => $added,
	];
}

/**
 * درون‌ریزی فایل اکسل/CSV کارشناسان مجاز رفاه استان‌ها (`wp_pz_loan_reps` + هم‌گام با `wp_pz_loan_person`)
 */
function pz_loan_import_reps_file( $file, $replace_all = false ) {
	pz_loan_ensure_tables();
	global $wpdb;

	$parsed = pz_loan_read_raw_spreadsheet( $file );
	if ( ! $parsed['ok'] || empty( $parsed['rows'] ) ) {
		return [ 'ok' => false, 'msg' => $parsed['msg'] ?: 'فایل خالی است.', 'added' => 0 ];
	}

	$rows   = $parsed['rows'];
	$t_reps = pz_loan_reps_table();
	if ( $replace_all ) {
		$wpdb->query( "DELETE FROM {$t_reps} WHERE is_super = 0" );
	}

	$head = $rows[0];
	$map  = [];
	foreach ( $head as $idx => $h ) {
		$hc = str_replace( [ 'ي', 'ك' ], [ 'ی', 'ک' ], trim( (string) $h ) );
		if ( preg_match( '/(کد\s*ملی|شماره\s*ملی|nid)/iu', $hc ) ) $map['nid'] = $idx;
		elseif ( preg_match( '/(نام|کارشناس|نماینده|name)/iu', $hc ) ) $map['name'] = $idx;
		elseif ( preg_match( '/(همراه|موبایل|تلفن|mobile)/iu', $hc ) ) $map['mobile'] = $idx;
		elseif ( preg_match( '/(استان|منطقه|معاونت|province)/iu', $hc ) ) $map['province'] = $idx;
	}
	if ( isset( $map['nid'] ) ) {
		array_shift( $rows );
	} else {
		$map = [ 'nid' => 0, 'name' => 1, 'province' => 2, 'mobile' => 3 ];
	}

	$added = 0;
	foreach ( $rows as $r ) {
		$raw_nid = (string) ( $r[ $map['nid'] ] ?? '' );
		$nid     = function_exists( 'pz_clean_nid' ) ? pz_clean_nid( $raw_nid ) : preg_replace( '/\D+/', '', $raw_nid );
		if ( strlen( $nid ) >= 8 && strlen( $nid ) < 10 ) $nid = str_pad( $nid, 10, '0', STR_PAD_LEFT );
		if ( strlen( $nid ) !== 10 ) continue;

		$name = isset( $map['name'] ) ? sanitize_text_field( (string) ( $r[ $map['name'] ] ?? '' ) ) : '';
		$prov = isset( $map['province'] ) ? sanitize_text_field( (string) ( $r[ $map['province'] ] ?? '' ) ) : '';
		$mob  = isset( $map['mobile'] ) ? sanitize_text_field( (string) ( $r[ $map['mobile'] ] ?? '' ) ) : '';

		if ( $name === '' || $prov === '' ) {
			$p = pz_loan_get_person( $nid );
			if ( $p ) {
				if ( $name === '' ) $name = trim( $p['first_name'] . ' ' . $p['last_name'] );
				if ( $prov === '' ) $prov = $p['province'];
				if ( $mob === '' )  $mob  = $p['mobile'];
			}
		}
		if ( $prov === '' ) $prov = 'اصفهان';

		$wpdb->replace(
			$t_reps,
			[
				'nid'       => $nid,
				'full_name' => $name,
				'mobile'    => $mob,
				'province'  => $prov,
				'is_super'  => in_array( $nid, [ '4480185471', '4609973545' ], true ) ? 1 : 0,
				'added_at'  => current_time( 'mysql' ),
			],
			[ '%s', '%s', '%s', '%s', '%d', '%s' ]
		);

		/* هم‌گام‌سازی خودکار با فهرست مجاز کارت وام رفاهی (wp_pz_loan_person) */
		if ( function_exists( 'pz_acc_add' ) ) {
			pz_acc_add( 'loan', $nid );
		}
		$added++;
	}

	return [
		'ok'    => true,
		'msg'   => sprintf( 'فهرست کارشناسان مجاز رفاه استان‌ها با موفقیت بارگذاری شد (%d نفر).', $added ),
		'added' => $added,
	];
}

/**
 * انتقال پروندهٔ وام به سطل بازیافت ۳۰ روزه (قانون ۱۲)
 */
function pz_loan_trash_req( $req_id, $by = '' ) {
	pz_loan_ensure_tables();
	global $wpdb;

	$t_reqs  = pz_loan_reqs_table();
	$t_trash = pz_loan_trash_table();
	$row     = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_reqs} WHERE id = %d LIMIT 1", (int) $req_id ), ARRAY_A );
	if ( ! $row ) return false;

	$wpdb->insert(
		$t_trash,
		[
			'orig_id'    => (int) $row['id'],
			'b_nid'      => (string) $row['b_nid'],
			'b_name'     => trim( $row['b_first_name'] . ' ' . $row['b_last_name'] ),
			'g_nid'      => (string) $row['g_nid'],
			'g_name'     => trim( $row['g_first_name'] . ' ' . $row['g_last_name'] ),
			'province'   => (string) $row['province'],
			'amount_mln' => (int) $row['amount_mln'],
			'loan_num'   => (int) $row['loan_num'],
			'payload'    => wp_json_encode( $row, JSON_UNESCAPED_UNICODE ),
			'deleted_by' => sanitize_text_field( $by ),
			'deleted_at' => current_time( 'mysql' ),
		],
		[ '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s' ]
	);

	$wpdb->delete( $t_reqs, [ 'id' => (int) $req_id ], [ '%d' ] );
	return true;
}

/**
 * بازیابی پروندهٔ وام از سطل بازیافت
 */
function pz_loan_restore_req( $trash_id ) {
	pz_loan_ensure_tables();
	global $wpdb;

	$t_reqs  = pz_loan_reqs_table();
	$t_trash = pz_loan_trash_table();
	$tr      = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_trash} WHERE id = %d LIMIT 1", (int) $trash_id ), ARRAY_A );
	if ( ! $tr ) return false;

	$data = json_decode( (string) $tr['payload'], true );
	if ( ! is_array( $data ) || empty( $data['b_nid'] ) ) return false;

	unset( $data['id'] );
	$wpdb->insert( $t_reqs, $data );
	$wpdb->delete( $t_trash, [ 'id' => (int) $trash_id ], [ '%d' ] );
	return true;
}
