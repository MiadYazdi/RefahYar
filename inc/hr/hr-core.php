<?php
/**
 * هستهٔ سامانه ارزیابی عملکرد کارکنان
 *
 * نامهٔ ۵۰۰/۰۵/۱۷۶۹ — ستاره آبرونتن، مدیر اداری و منابع انسانی
 *
 * تصمیم‌های تأییدشدهٔ کارفرما:
 *   · دورهٔ ارزیابی      : هر ۶ ماه · داده‌ها حفظ و قابل ویرایش
 *   · نقش‌ها             : ۳ تا (کارمند · سرپرست · ناظر)
 *                          «ناظر» و «مدیر ارشد» یکی شدند
 *   · خودارزیابی         : کارمند به خودش نمره می‌دهد
 *   · دو نظر برای هر نفر : خودارزیابی + ارزیابی سرپرست
 *   · سوگیری لنگر        : سرپرست خودارزیابی را فقط «بعد» از
 *                          ثبت نمرهٔ خودش می‌بیند
 *   · مدیرعامل و منابع انسانی : اصلاً ارزیابی نمی‌شوند
 *   · سرپرست‌ها و ناظر    : خودارزیابی ندارند، ولی توسط مدیر
 *                          بالادستی خودشان ارزیابی می‌شوند
 *                          (دو تیک مستقل و قابل تغییر در پیشخوان)
 *   · ظاهر ستاره‌ها      : عیناً مثل نظرسنجی هتل کربلا
 *   · دو سرپرست          : هر دو نمره می‌دهند و هر دو نظرشان
 *                          ثبت می‌شود. ولی نظر یکدیگر را
 *                          نمی‌بینند (ارزیابی مستقل).
 *                          مدیر بالادستی هر دو را می‌بیند.
 *                          کارمند هم هر دو را با نام ارزیاب می‌بیند.
 *
 * @package RefahYar
 * @since   2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* نسخهٔ ساختار دیتابیس — با هر تغییر جدول یکی بالا می‌رود */
define( 'PZ_HR_DB_VERSION', '7' );

/**
 * نام جدول‌ها
 */
function pz_hr_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'pz_hr_' . $name;
}


/* ═══════════════════════════════════════════════════
 *  🐛 توابع پایه — نسخه ۳.۵.۱
 *
 *  این سه تابع قبلاً در فایل‌هایی بودند که فقط در پیشخوان
 *  لود می‌شوند (hr-periods.php و hr-import.php). وقتی داشبورد
 *  مدیریتی به صفحهٔ عمومی refahyar.example.ir/hr/ اضافه شد، خطای
 *  «Call to undefined function» داد.
 *
 *  حالا در هسته‌اند که همیشه و همه‌جا لود می‌شود.
 *  function_exists برای سازگاری با نسخه‌های قدیمی.
 * ═══════════════════════════════════════════════════ */

/**
 * آیا این جدول واقعاً در دیتابیس وجود دارد؟
 *
 * درس گرفته از باگ ۲۶ — جدول forms بی‌صدا ساخته نشده بود.
 *
 * @since 2.6.0  (انتقال به هسته در 3.5.1)
 * @param string $key کلید جدول
 * @return bool
 */
if ( ! function_exists( 'pz_hr_table_exists' ) ) {
	function pz_hr_table_exists( $key ) {
		global $wpdb;
		$tb = pz_hr_table( $key );
		return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tb ) ) === $tb;
	}
}

/**
 * یکسان‌سازی متن سرستون‌ها
 *
 * ی و ک عربی → فارسی · حذف BOM · یکسان‌سازی فاصله‌ها
 *
 * @since 2.0.0  (انتقال به هسته در 3.5.1)
 * @param string $s
 * @return string
 */
if ( ! function_exists( 'pz_hr_norm_head' ) ) {
	function pz_hr_norm_head( $s ) {
		$s = trim( (string) $s );
		$s = str_replace( "\xEF\xBB\xBF", '', $s );        // BOM
		$s = str_replace( [ 'ي', 'ی' ], 'ی', $s );          // ی عربی → فارسی
		$s = str_replace( [ 'ك', 'ک' ], 'ک', $s );          // ک عربی → فارسی
		$s = str_replace( [ 'ة' ], 'ه', $s );
		$s = preg_replace( '/[\s\x{200C}\x{200F}\x{200E}]+/u', ' ', $s );
		return trim( $s );
	}
}

/**
 * تشخیص خودکار جداکنندهٔ فایل CSV
 *
 * کاما · Tab · سمی‌کالن · لوله — هرکدام که در همهٔ خط‌ها
 * یکسان تکرار شده باشد برنده است.
 *
 * @since 2.0.0  (انتقال به هسته در 3.5.1)
 * @param string $text
 * @return string
 */
if ( ! function_exists( 'pz_hr_detect_delim' ) ) {
	function pz_hr_detect_delim( $text ) {
		$lines = preg_split( '/\r\n|\r|\n/', trim( $text ) );
		$lines = array_slice( array_filter( $lines ), 0, 5 );

		if ( ! $lines ) return ',';

		$best  = ',';
		$score = -1;

		foreach ( [ ',', "\t", ';', '|' ] as $d ) {
			$counts = [];
			foreach ( $lines as $l ) {
				$counts[] = substr_count( $l, $d );
			}

			$min = min( $counts );
			if ( $min < 1 ) continue;   // در همهٔ خط‌ها نیست

			/* یکنواختی مهم است: اگر همهٔ خط‌ها تعداد یکسان دارند بهتر است */
			$uniform = ( count( array_unique( $counts ) ) === 1 ) ? 100 : 0;
			$s = $min + $uniform;

			if ( $s > $score ) {
				$score = $s;
				$best  = $d;
			}
		}

		return $best;
	}
}


/**
 * ساخت جدول‌ها
 *
 * dbDelta خودش تشخیص می‌دهد جدول هست یا نه و فقط تفاوت‌ها را
 * اعمال می‌کند — پس اجرای چندباره خطرناک نیست و داده پاک نمی‌شود.
 */
function pz_hr_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$c = $wpdb->get_charset_collate();

	/* ───── ۱) کارکنان ───── */
	$staff = pz_hr_table( 'staff' );
	$sql[] = "CREATE TABLE {$staff} (
		id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		emp_code     VARCHAR(20)  NOT NULL DEFAULT '',
		nid          VARCHAR(10)  NOT NULL,
		first_name   VARCHAR(60)  NOT NULL DEFAULT '',
		last_name    VARCHAR(80)  NOT NULL DEFAULT '',
		mobile       VARCHAR(15)  NOT NULL DEFAULT '',
		unit         VARCHAR(120) NOT NULL DEFAULT '',
		post         VARCHAR(160) NOT NULL DEFAULT '',
		manager_nid  VARCHAR(10)  NOT NULL DEFAULT '',
		manager2_nid VARCHAR(10)  NOT NULL DEFAULT '',
		role         VARCHAR(20)  NOT NULL DEFAULT 'staff',
		self_eval    TINYINT(1)   NOT NULL DEFAULT 1,
		mgr_eval     TINYINT(1)   NOT NULL DEFAULT 1,
		active       TINYINT(1)   NOT NULL DEFAULT 1,
		pass_hash    VARCHAR(255) NOT NULL DEFAULT '',
		must_change  TINYINT(1)   NOT NULL DEFAULT 1,
		last_login   DATETIME     NULL,
		created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY uniq_nid (nid),
		KEY idx_emp  (emp_code),
		KEY idx_mgr  (manager_nid),
		KEY idx_mgr2 (manager2_nid),
		KEY idx_unit (unit(60)),
		KEY idx_role (role)
	) {$c};";

	/* ───── ۲) دوره‌های ارزیابی (هر ۶ ماه) ───── */
	$periods = pz_hr_table( 'periods' );
	$sql[] = "CREATE TABLE {$periods} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		title       VARCHAR(120) NOT NULL,
		year_fa     SMALLINT     NOT NULL DEFAULT 0,
		half        TINYINT      NOT NULL DEFAULT 1,
		starts_on   DATE         NULL,
		ends_on     DATE         NULL,
		status      VARCHAR(20)  NOT NULL DEFAULT 'draft',
		created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY uniq_period (year_fa, half),
		KEY idx_status (status)
	) {$c};";

	/* ───── ۳) فرم‌های ارزیابی (بند ۱ نامه) ───── */
	$forms = pz_hr_table( 'forms' );
	$sql[] = "CREATE TABLE {$forms} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		title       VARCHAR(160) NOT NULL,
		descr       TEXT         NULL,
		match_unit  VARCHAR(120) NOT NULL DEFAULT '',
		match_post  VARCHAR(160) NOT NULL DEFAULT '',
		is_default  TINYINT(1)   NOT NULL DEFAULT 0,
		active      TINYINT(1)   NOT NULL DEFAULT 1,
		sort_order  INT          NOT NULL DEFAULT 10,
		created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY idx_match (match_unit(60), match_post(60)),
		KEY idx_active (active)
	) {$c};";

	/* ───── ۴) شاخص‌های KPI (بند ۲ نامه) ───── */
	$kpi = pz_hr_table( 'kpi' );
	$sql[] = "CREATE TABLE {$kpi} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		form_id     BIGINT UNSIGNED NOT NULL DEFAULT 0,
		title       VARCHAR(200) NOT NULL,
		descr       TEXT         NULL,
		weight      DECIMAL(6,2) NOT NULL DEFAULT 1.00,
		max_stars   TINYINT      NOT NULL DEFAULT 5,
		labels      TEXT         NULL,
		sort_order  INT          NOT NULL DEFAULT 10,
		active      TINYINT(1)   NOT NULL DEFAULT 1,
		PRIMARY KEY (id),
		KEY idx_form (form_id),
		KEY idx_sort (form_id, sort_order)
	) {$c};";

	/* ───── ۵) ارزیابی‌ها ─────
	   kind = self (خودارزیابی) | manager (سرپرست)
	   هر نفر در هر دوره حداکثر یک self و یک manager دارد */
	$evals = pz_hr_table( 'evals' );
	$sql[] = "CREATE TABLE {$evals} (
		id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		period_id     BIGINT UNSIGNED NOT NULL,
		staff_nid     VARCHAR(10)  NOT NULL,
		rater_nid     VARCHAR(10)  NOT NULL,
		kind          VARCHAR(10)  NOT NULL DEFAULT 'self',
		form_id       BIGINT UNSIGNED NOT NULL DEFAULT 0,
		status        VARCHAR(20)  NOT NULL DEFAULT 'draft',
		total_score   DECIMAL(6,2) NOT NULL DEFAULT 0,
		max_score     DECIMAL(6,2) NOT NULL DEFAULT 0,
		percent       DECIMAL(5,2) NOT NULL DEFAULT 0,
		strengths     TEXT         NULL,
		improvements  TEXT         NULL,
		rater_note    TEXT         NULL,
		suggestion    TEXT         NULL,
		hr_note       TEXT         NULL,
		submitted_at  DATETIME     NULL,
		approved_at   DATETIME     NULL,
		approved_by   VARCHAR(10)  NOT NULL DEFAULT '',
		created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY uniq_eval (period_id, staff_nid, kind, rater_nid),
		KEY idx_staff  (staff_nid),
		KEY idx_rater  (rater_nid),
		KEY idx_status (status),
		KEY idx_period (period_id)
	) {$c};";

	/* ───── ۶) امتیاز هر شاخص ───── */
	$scores = pz_hr_table( 'scores' );
	$sql[] = "CREATE TABLE {$scores} (
		id       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		eval_id  BIGINT UNSIGNED NOT NULL,
		kpi_id   BIGINT UNSIGNED NOT NULL,
		stars    TINYINT      NOT NULL DEFAULT 0,
		note     TEXT         NULL,
		PRIMARY KEY (id),
		UNIQUE KEY uniq_score (eval_id, kpi_id),
		KEY idx_eval (eval_id)
	) {$c};";

	/* ───── ۷) گزارش تغییرات ───── */
	$log = pz_hr_table( 'log' );
	$sql[] = "CREATE TABLE {$log} (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		actor_nid   VARCHAR(10)  NOT NULL DEFAULT '',
		action      VARCHAR(40)  NOT NULL DEFAULT '',
		object_type VARCHAR(30)  NOT NULL DEFAULT '',
		object_id   BIGINT UNSIGNED NOT NULL DEFAULT 0,
		detail      TEXT         NULL,
		ip          VARCHAR(45)  NOT NULL DEFAULT '',
		created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY idx_actor (actor_nid),
		KEY idx_obj   (object_type, object_id),
		KEY idx_date  (created_at)
	) {$c};";

	/* 🐛 باگ ۲۶ — نسخه ۲.۵.۱
	   قبلاً اگر ساخت جدولی شکست می‌خورد، بی‌صدا رد می‌شد.
	   جدول forms به‌خاطر شاخص بلند (۱۱۲۰ بایت > سقف ۷۶۷)
	   ساخته نمی‌شد و کاربر خبر نداشت.
	   حالا هر جدول بعد از ساخت بررسی می‌شود. */
	$failed = [];

	foreach ( $sql as $q ) {
		dbDelta( $q );

		if ( preg_match( '/CREATE TABLE (\S+)/', $q, $m ) ) {
			$tbl = $m[1];
			$ok  = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tbl ) );
			if ( $ok !== $tbl ) {
				$failed[] = $tbl . ( $wpdb->last_error ? ' — ' . $wpdb->last_error : '' );
			}
		}
	}

	update_option( 'pz_hr_install_errors', $failed );

	pz_hr_migrate();

	update_option( 'pz_hr_db_version', PZ_HR_DB_VERSION );
}

/**
 * مهاجرت داده‌های نسخه‌های قبل
 *
 * نسخه ۱ → ۲ : ستون evaluable به self_eval و mgr_eval تقسیم شد
 *
 * dbDelta ستون‌های جدید را با پیش‌فرض ۱ می‌سازد ولی مقدار قدیمی
 * را منتقل نمی‌کند. اگر کسی قبلاً evaluable=0 داشت (مدیرعامل)،
 * باید هر دو ستون جدیدش صفر شود.
 *
 * ⚠️ این تابع باید چندبار قابل اجرا باشد بدون خراب کردن داده.
 */
function pz_hr_migrate() {
	global $wpdb;
	$t = pz_hr_table( 'staff' );

	$cols = $wpdb->get_col( "DESC {$t}", 0 );
	if ( ! $cols ) return;

	/* ستون قدیمی هنوز هست و ستون‌های جدید هم ساخته شده‌اند */
	if ( in_array( 'evaluable', $cols, true )
	  && in_array( 'self_eval', $cols, true ) ) {

		$wpdb->query(
			"UPDATE {$t} SET self_eval = evaluable, mgr_eval = evaluable
			 WHERE evaluable = 0"
		);

		/* ستون قدیمی دیگر لازم نیست */
		$wpdb->query( "ALTER TABLE {$t} DROP COLUMN evaluable" );

		pz_hr_log( 'migrate', 'staff', 0, 'evaluable → self_eval + mgr_eval' );
	}

	/* نسخه ۲ → ۳ : ستون سرپرست دوم اضافه شد
	   dbDelta خودش ستون را می‌سازد؛ کاری لازم نیست جز ثبت رویداد */
	if ( in_array( 'manager2_nid', $cols, true )
	  && get_option( 'pz_hr_db_version' ) === '2' ) {
		pz_hr_log( 'migrate', 'staff', 0, 'ستون manager2_nid اضافه شد' );
	}

	/* نسخه ۳ → ۴ : کلید یکتای ارزیابی‌ها عوض شد تا دو سرپرست
	   بتوانند جدا نمره بدهند.

	   ⚠️ dbDelta کلید یکتای موجود را خودش عوض نمی‌کند، پس
	      دستی حذف و دوباره ساخته می‌شود. */
	if ( get_option( 'pz_hr_db_version' ) === '3' ) {
		$ev  = pz_hr_table( 'evals' );
		$idx = $wpdb->get_results( "SHOW INDEX FROM {$ev} WHERE Key_name = 'uniq_eval'" );

		if ( $idx && count( $idx ) < 4 ) {
			$wpdb->query( "ALTER TABLE {$ev} DROP INDEX uniq_eval" );
			$wpdb->query( "ALTER TABLE {$ev}
				ADD UNIQUE KEY uniq_eval (period_id, staff_nid, kind, rater_nid)" );
			pz_hr_log( 'migrate', 'evals', 0, 'کلید یکتا → شامل rater_nid' );
		}
	}

	/* نسخه ۶ → ۷ : جدا شدن مدیرعامل از منابع انسانی — نسخه ۲.۹.۰
	 *
	 * قبلاً pz_hr_parse_role() هم «ناظر» و هم «مدیر ارشد» را به 'hr'
	 * تبدیل می‌کرد، پس مدیرعامل و مدیر منابع انسانی از هم قابل تشخیص
	 * نبودند. حالا نقش جداگانهٔ 'ceo' داریم.
	 *
	 * فقط کسانی که پست سازمانی‌شان «مدیر عامل» است تبدیل می‌شوند —
	 * با احتیاط، تا نقش خانم مدیر منابع انسانی دست نخورد.
	 */
	if ( (int) get_option( 'pz_hr_db_version' ) < 7 ) {
		$st = pz_hr_table( 'staff' );

		$found = $wpdb->get_results(
			"SELECT id, nid, first_name, last_name, post FROM {$st}
			 WHERE role = 'hr'
			   AND ( post LIKE '%مدیر عامل%' OR post LIKE '%مدیرعامل%' )",
			ARRAY_A
		);

		foreach ( (array) $found as $r ) {
			$wpdb->update( $st, [ 'role' => 'ceo' ], [ 'id' => (int) $r['id'] ] );
			pz_hr_log( 'migrate_ceo', 'staff', (int) $r['id'],
				trim( $r['first_name'] . ' ' . $r['last_name'] ) . ' → 👑 مدیرعامل' );
		}

		if ( $found ) {
			pz_hr_log( 'migrate', 'staff', 0,
				count( $found ) . ' نفر به نقش مدیرعامل منتقل شدند' );
		}
	}
}

/**
 * آیا این شخص سرپرستِ (اول یا دوم) آن شخص است؟
 *
 * @since 2.0.2
 */
function pz_hr_is_supervisor_of( $boss_nid, $staff ) {
	if ( ! is_array( $staff ) ) $staff = pz_hr_staff( $staff );
	if ( ! $staff || ! $boss_nid ) return false;

	return $staff['manager_nid'] === $boss_nid
	    || ( ( $staff['manager2_nid'] ?? '' ) === $boss_nid );
}

/**
 * فهرست ارزیابان این شخص — هر دو سرپرست
 *
 * خواستهٔ کارفرما (نسخه ۲.۰.۳):
 *   «بشه هردو نظر بدن و نظرشون ثبت بشه»
 *
 * هر دو سرپرست نمره می‌دهند و هر دو ثبت می‌شود، ولی
 * نظر یکدیگر را نمی‌بینند (ارزیابی مستقل).
 *
 * @return string[] کد ملی ارزیابان
 */
function pz_hr_raters( $staff ) {
	if ( ! is_array( $staff ) ) $staff = pz_hr_staff( $staff );
	if ( ! $staff ) return [];

	$out = [];
	if ( $staff['manager_nid'] !== '' )               $out[] = $staff['manager_nid'];
	if ( ( $staff['manager2_nid'] ?? '' ) !== ''
	  && $staff['manager2_nid'] !== $staff['manager_nid'] ) {
		$out[] = $staff['manager2_nid'];
	}
	return $out;
}

/**
 * آیا این شخص یکی از ارزیابان آن شخص است؟
 */
function pz_hr_is_rater_of( $rater_nid, $staff ) {
	return in_array( $rater_nid, pz_hr_raters( $staff ), true );
}

/* ═══════════════════════════════════════════════════
 *  چه کسی ارزیابی می‌شود؟ — تصمیم کارفرما
 *
 *  · کارمند  : خودارزیابی ✅ + ارزیابی سرپرست ✅  → ۲ نمره
 *  · سرپرست  : خودارزیابی ❌ + ارزیابی مدیرش  ✅  → ۱ نمره
 *  · ناظر    : خودارزیابی ❌ + ارزیابی مدیرش  ✅  → ۱ نمره
 *  · مدیرعامل: هیچ‌کدام ❌                        → ۰ نمره
 *
 *  هر دو تیک در پیشخوان برای هر نفر قابل تغییر است.
 * ═══════════════════════════════════════════════════ */

/**
 * پیش‌فرض دو تیک بر اساس نقش و سمت
 *
 * فقط هنگام درون‌ریزی اولیه استفاده می‌شود. بعد از آن
 * ناظر می‌تواند برای هر نفر جداگانه عوض کند.
 *
 * @param string $role نقش
 * @param string $post عنوان شغلی
 * @return array [ self_eval, mgr_eval ]
 */
function pz_hr_default_flags( $role, $post = '' ) {

	/* مدیرعامل — کاملاً بیرون از سامانه */
	if ( strpos( (string) $post, 'مدیر عامل' ) !== false
	  || strpos( (string) $post, 'مدیرعامل' ) !== false ) {
		return [ 0, 0 ];
	}

	/* سرپرست و ناظر — خودارزیابی ندارند، ولی مدیرشان نمره می‌دهد */
	if ( in_array( $role, [ 'manager', 'hr' ], true ) ) {
		return [ 0, 1 ];
	}

	/* کارمند — هر دو */
	return [ 1, 1 ];
}

/**
 * آیا این شخص خودارزیابی دارد؟
 */
function pz_hr_has_self( $staff ) {
	if ( ! is_array( $staff ) ) $staff = pz_hr_staff( $staff );
	if ( ! $staff ) return false;
	return (int) ( $staff['self_eval'] ?? 0 ) === 1
	    && (int) $staff['active'] === 1;
}

/**
 * آیا این شخص توسط سرپرست ارزیابی می‌شود؟
 *
 * علاوه بر تیک، باید سرپرست هم داشته باشد — وگرنه
 * ارزیابی‌ای که هیچ‌کس نمی‌تواند انجام دهد بی‌معنی است.
 */
function pz_hr_has_mgr( $staff ) {
	if ( ! is_array( $staff ) ) $staff = pz_hr_staff( $staff );
	if ( ! $staff ) return false;
	return (int) ( $staff['mgr_eval'] ?? 0 ) === 1
	    && (int) $staff['active'] === 1
	    && $staff['manager_nid'] !== '';
}

/**
 * تعداد نمره‌ای که این شخص در هر دوره می‌گیرد (۰ · ۱ · ۲)
 */
function pz_hr_eval_count( $staff ) {
	if ( ! is_array( $staff ) ) $staff = pz_hr_staff( $staff );
	if ( ! $staff ) return 0;

	$n = (int) pz_hr_has_self( $staff );

	/* هر سرپرست یک ارزیابی جدا */
	if ( pz_hr_has_mgr( $staff ) ) {
		$n += count( pz_hr_raters( $staff ) );
	}
	return $n;
}

/**
 * اجرای خودکار نصب هنگام نیاز
 */
function pz_hr_maybe_install() {
	if ( get_option( 'pz_hr_db_version' ) !== PZ_HR_DB_VERSION ) {
		pz_hr_install();
	}
}
add_action( 'admin_init', 'pz_hr_maybe_install' );


/* ═══════════════════════════════════════════════════
 *  نقش‌ها — سه نقش (تصمیم کارفرما)
 * ═══════════════════════════════════════════════════ */

/**
 * @return array کلید => برچسب فارسی
 */
function pz_hr_roles() {
	return [
		'staff'   => '👤 کارمند',
		'mamoor'  => 'مامور',
		'manager' => '👔 سرپرست',
		'hr'      => '🛡 ناظر / منابع انسانی',
		'ceo'     => '👑 مدیرعامل',
	];
}

/**
 * برچسب فارسی یک نقش
 */
function pz_hr_role_label( $role ) {
	$r = pz_hr_roles();
	return $r[ $role ] ?? $role;
}

/**
 * توضیح دسترسی هر نقش — برای نمایش در پیشخوان
 */
function pz_hr_role_caps() {
	return [
		'staff' => [
			'خودارزیابی خودش را ثبت می‌کند',
			'نتیجهٔ نهایی خودش را می‌بیند',
			'سوابق دوره‌های قبل خودش را می‌بیند',
		],
		'mamoor' => [
			'همهٔ کارهای کارمند (خودارزیابی، مشاهدهٔ نتیجه و سوابق)',
			'دسترسی به سامانه خدمات کارکنان سازمان و کارت تسهیلات رفاهی',
		],
		'manager' => [
			'همهٔ کارهای کارمند',
			'ارزیابی زیرمجموعهٔ مستقیم خودش را ثبت می‌کند',
			'خودارزیابی کارمند را فقط بعد از ثبت نمرهٔ خودش می‌بیند',
		],
		'hr' => [
			'همهٔ کارکنان را می‌بیند — 🔒 به‌جز مدیرعامل',
			'ارزیابی‌ها را تأیید یا برگشت می‌دهد',
			'فرم‌ها، شاخص‌ها و دوره‌ها را مدیریت می‌کند',
			'گزارش‌های مدیریتی و آماری می‌گیرد',
		],
		'ceo' => [
			'👑 بالاترین سطح — همهٔ کارکنان را بدون استثنا می‌بیند',
			'ارزیابی‌ها را تأیید یا برگشت می‌دهد',
			'فرم‌ها، شاخص‌ها و دوره‌ها را مدیریت می‌کند',
			'گزارش فعالیت و آمار کامل می‌بیند',
			'از دید منابع انسانی پنهان است',
		],
	];
}


/**
 * نقش‌هایی که «ناظر» محسوب می‌شوند (hr و ceo)
 *
 * هرجا قبلاً نوشته بودیم role === 'hr'، اگر منظور «اختیارات ناظر»
 * بوده باید این تابع استفاده شود تا مدیرعامل هم شامل شود.
 *
 * @since 2.9.0
 * @return string[]
 */
function pz_hr_super_roles() {
	return [ 'hr', 'ceo' ];
}


/**
 * آیا این نقش اختیارات ناظر دارد؟
 *
 * @since 2.9.0
 */
function pz_hr_role_is_super( $role ) {
	return in_array( (string) $role, pz_hr_super_roles(), true );
}


/* ═══════════════════════════════════════════════════
 *  وضعیت ارزیابی — گردش‌کار (بند ۴ نامه)
 * ═══════════════════════════════════════════════════ */

function pz_hr_statuses() {
	/* 🎨 کار ۱۱ — نسخه ۳.۳۱.۰
	 * ایموجی‌ها از برچسب برداشته شدند و به‌جایشان «نام آیکون»
	 * ثبت شد. چرا نام و نه خود SVG؟ چون این برچسب‌ها در چند
	 * جا داخل esc_html() چاپ می‌شوند و کد SVG آنجا به متن خام
	 * تبدیل می‌شد — همان باگ ۴۸. حالا هر جا که بخواهیم آیکون
	 * را با pz_hr_status_icon() جدا چاپ می‌کنیم.
	 */
	return [
		'draft'     => [ 'label' => 'پیش‌نویس',       'icon' => 'edit',  'color' => '#8a9aa4' ],
		'submitted' => [ 'label' => 'در انتظار تأیید', 'icon' => 'clock', 'color' => '#c9852b' ],
		'approved'  => [ 'label' => 'تأییدشده',        'icon' => 'check', 'color' => '#2e9f8b' ],
		'returned'  => [ 'label' => 'برگشت‌خورده',     'icon' => 'trend', 'color' => '#d14343' ],
	];
}

function pz_hr_status_label( $s ) {
	$all = pz_hr_statuses();
	return $all[ $s ]['label'] ?? $s;
}

/**
 * نام آیکون یک وضعیت — نسخه ۳.۳۱.۰
 *
 * خروجی: نام آیکون برای pz_icon()  ·  مثلاً 'check'
 * (نه خود SVG — تا هرگز داخل esc_html نیفتد)
 */
function pz_hr_status_icon( $s ) {
	$all = pz_hr_statuses();
	return $all[ $s ]['icon'] ?? 'info';
}

function pz_hr_status_color( $s ) {
	$all = pz_hr_statuses();
	return $all[ $s ]['color'] ?? '#8a9aa4';
}


/* ═══════════════════════════════════════════════════
 *  ابزارهای کمکی
 * ═══════════════════════════════════════════════════ */

/**
 * تبدیل ارقام فارسی و عربی به لاتین
 *
 * از سیستم نظرسنجی استفادهٔ مجدد شد (همان منطق آزموده‌شده)
 */
function pz_hr_digits( $s ) {
	$fa = [ '۰','۱','۲','۳','۴','۵','۶','۷','۸','۹' ];
	$ar = [ '٠','١','٢','٣','٤','٥','٦','٧','٨','٩' ];
	$en = [ '0','1','2','3','4','5','6','7','8','9' ];
	$s  = str_replace( $fa, $en, (string) $s );
	$s  = str_replace( $ar, $en, $s );
	return preg_replace( '/\D/', '', $s );
}

/**
 * اعتبارسنجی کد ملی ایرانی با رقم کنترل
 *
 * @return string|false کد ۱۰ رقمی یا false
 */
function pz_hr_valid_nid( $n ) {
	$n   = pz_hr_digits( $n );
	$len = strlen( $n );
	if ( $len < 8 || $len > 10 ) return false;
	$n = str_pad( $n, 10, '0', STR_PAD_LEFT );

	if ( preg_match( '/^(\d)\1{9}$/', $n ) ) return false;

	$sum = 0;
	for ( $i = 0; $i < 9; $i++ ) {
		$sum += (int) $n[ $i ] * ( 10 - $i );
	}
	$rem   = $sum % 11;
	$check = (int) $n[9];

	$ok = ( $rem < 2 ) ? ( $check === $rem ) : ( $check === 11 - $rem );
	return $ok ? $n : false;
}

/**
 * نرمال‌سازی موبایل — ۹۱۲۳۴۵۶۷۸۹ → ۰۹۱۲۳۴۵۶۷۸۹
 *
 * در فایل پرسنل ۳۶ شماره بدون صفر ابتدایی بود.
 */
function pz_hr_norm_mobile( $m ) {
	$m = pz_hr_digits( $m );

	if ( strlen( $m ) === 12 && substr( $m, 0, 2 ) === '98' ) {
		$m = '0' . substr( $m, 2 );
	}
	if ( strlen( $m ) === 10 && $m[0] === '9' ) {
		$m = '0' . $m;
	}
	return preg_match( '/^09\d{9}$/', $m ) ? $m : '';
}

/**
 * IP کاربر
 */
function pz_hr_ip() {
	$k = [ 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' ];
	foreach ( $k as $key ) {
		if ( ! empty( $_SERVER[ $key ] ) ) {
			$ip = explode( ',', $_SERVER[ $key ] )[0];
			$ip = trim( $ip );
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) return $ip;
		}
	}
	return '';
}

/**
 * ثبت رویداد در گزارش تغییرات
 */
function pz_hr_log( $action, $type = '', $id = 0, $detail = '' ) {
	global $wpdb;

	$actor = '';
	if ( function_exists( 'pz_hr_current' ) ) {
		$me = pz_hr_current();
		$actor = $me ? $me['nid'] : '';
	}

	$wpdb->insert( pz_hr_table( 'log' ), [
		'actor_nid'   => $actor,
		'action'      => substr( $action, 0, 40 ),
		'object_type' => substr( $type, 0, 30 ),
		'object_id'   => (int) $id,
		'detail'      => is_scalar( $detail ) ? (string) $detail : wp_json_encode( $detail ),
		'ip'          => pz_hr_ip(),
		'created_at'  => current_time( 'mysql' ),
	] );
}


/* ═══════════════════════════════════════════════════
 *  خواندن کارکنان
 * ═══════════════════════════════════════════════════ */

/**
 * یک کارمند بر اساس کد ملی
 *
 * 🚀 نسخه ۳.۷۳.۰ — حافظهٔ موقت یک‌درخواستی
 *
 * چرا؟ اندازه‌گیری روی وردپرس واقعی نشان داد کارتابل یک مدیر با
 * ۱۳۶ کارمند، **۲۹۵ پرس‌وجو** به دیتابیس می‌زند؛ ۱۳۵ تای آن دقیقاً
 * همین تابع بود که داخل حلقه، ردیف‌هایی را دوباره می‌خواند که
 * چند خط بالاتر یک‌جا خوانده شده بودند.
 * روی هاست اشتراکی همین باعث می‌شد صفحه روی گوشی هرگز باز نشود.
 *
 * حافظه فقط تا پایان همین درخواست زنده است (static) — نه کش دائمی،
 * نه فایل، نه دیتابیس. هر بار نوشتن روی جدول، با
 * pz_hr_staff_cache_clear() پاک می‌شود تا هیچ‌وقت دادهٔ کهنه نبینیم.
 *
 * @return array|null
 */
function pz_hr_staff( $nid ) {
	global $wpdb;
	$nid = pz_hr_digits( $nid );
	if ( ! $nid ) return null;

	$cache = pz_hr_staff_cache();
	if ( array_key_exists( $nid, $cache ) ) return $cache[ $nid ];

	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM " . pz_hr_table( 'staff' ) . " WHERE nid = %s LIMIT 1",
		$nid
	), ARRAY_A );

	$row = $row ?: null;
	pz_hr_staff_cache_put( $nid, $row );

	return $row;
}

/**
 * خودِ حافظه (به‌صورت ارجاع) — نسخه ۳.۷۳.۰
 */
function &pz_hr_staff_cache() {
	static $cache = [];
	return $cache;
}

/** گذاشتن یک ردیف در حافظه */
function pz_hr_staff_cache_put( $nid, $row ) {
	$nid = pz_hr_digits( $nid );
	if ( ! $nid ) return;
	$cache = &pz_hr_staff_cache();
	$cache[ $nid ] = $row;
}

/**
 * پاک کردن حافظه — بعد از هر تغییر در جدول کارکنان
 *
 * 🔴 مهم: اگر این فراموش شود، ممکن است در همان درخواست، اطلاعات
 * قدیمی خوانده شود. برای همین در همهٔ نقاط نوشتن صدا زده می‌شود.
 */
function pz_hr_staff_cache_clear( $nid = '' ) {
	$cache = &pz_hr_staff_cache();
	$nid   = pz_hr_digits( $nid );

	if ( $nid && isset( $cache[ $nid ] ) ) {
		unset( $cache[ $nid ] );
		return;
	}

	$cache = [];
}

/**
 * نام کامل
 */
function pz_hr_name( $staff ) {
	if ( ! is_array( $staff ) ) $staff = pz_hr_staff( $staff );
	if ( ! $staff ) return '—';
	return trim( $staff['first_name'] . ' ' . $staff['last_name'] );
}

/**
 * زیرمجموعهٔ مستقیم یک سرپرست
 *
 * فقط افرادی که mgr_eval=1 هستند.
 * شامل سرپرست‌های زیرمجموعه هم می‌شود (آن‌ها هم ارزیابی
 * می‌شوند، فقط خودارزیابی ندارند — تصمیم کارفرما)
 *
 * @return array
 */
function pz_hr_subordinates( $manager_nid ) {
	global $wpdb;
	$manager_nid = pz_hr_digits( $manager_nid );
	if ( ! $manager_nid ) return [];

	return $wpdb->get_results( $wpdb->prepare(
		"SELECT * FROM " . pz_hr_table( 'staff' ) . "
		 WHERE manager_nid = %s AND active = 1 AND mgr_eval = 1
		 ORDER BY last_name, first_name",
		$manager_nid
	), ARRAY_A );
}

/**
 * همهٔ افرادی که این شخص می‌بیند — سرپرست اول یا دوم
 *
 * @since 2.0.2
 */
function pz_hr_visible_staff( $boss_nid ) {
	global $wpdb;
	$boss_nid = pz_hr_digits( $boss_nid );
	if ( ! $boss_nid ) return [];

	return $wpdb->get_results( $wpdb->prepare(
		"SELECT * FROM " . pz_hr_table( 'staff' ) . "
		 WHERE ( manager_nid = %s OR manager2_nid = %s )
		   AND active = 1
		 ORDER BY last_name, first_name",
		$boss_nid, $boss_nid
	), ARRAY_A );
}

/**
 * فهرست واحدها (از خودِ داده)
 */
function pz_hr_units() {
	global $wpdb;
	return $wpdb->get_col(
		"SELECT DISTINCT unit FROM " . pz_hr_table( 'staff' ) . "
		 WHERE unit <> '' ORDER BY unit"
	);
}

/**
 * شمارش کارکنان بر اساس نقش
 */
function pz_hr_count_by_role() {
	global $wpdb;
	$rows = $wpdb->get_results(
		"SELECT role, COUNT(*) AS n FROM " . pz_hr_table( 'staff' ) . "
		 WHERE active = 1 GROUP BY role", ARRAY_A
	);
	$out = [];
	foreach ( (array) $rows as $r ) {
		$out[ $r['role'] ] = (int) $r['n'];
	}
	return $out;
}


/* ═══════════════════════════════════════════════════
 *  دوره‌ها — هر ۶ ماه (تصمیم کارفرما)
 * ═══════════════════════════════════════════════════ */

/**
 * جدول تفسیر امتیاز نهایی — طبق سند کارفرما
 *
 * ۹۰ تا ۱۰۰  عالی
 * ۸۰ تا ۸۹   خیلی خوب
 * ۷۰ تا ۷۹   خوب
 * ۶۰ تا ۶۹   قابل قبول
 * کمتر از ۶۰ نیازمند بهبود
 *
 * @since 2.4.0
 */
function pz_hr_grade( $percent ) {
	$p = (float) $percent;

	/* از نسخه ۲.۵.۰ مرزها و برچسب‌ها از تنظیمات می‌آیند
	   تا کارفرما بتواند خودش عوض کند */
	$has = function_exists( 'pz_hr_opt' );

	$g1 = $has ? (int) pz_hr_opt( 'grade_1' ) : 90;
	$g2 = $has ? (int) pz_hr_opt( 'grade_2' ) : 80;
	$g3 = $has ? (int) pz_hr_opt( 'grade_3' ) : 70;
	$g4 = $has ? (int) pz_hr_opt( 'grade_4' ) : 60;

	$l = function ( $key, $fallback ) use ( $has ) {
		if ( ! $has ) return $fallback;
		$v = pz_hr_opt( $key );
		return ( $v !== null && $v !== '' ) ? $v : $fallback;
	};

	if ( $p >= $g1 ) return [ 'label' => $l( 'grade_1_label', 'عالی' ),          'color' => '#2e9f8b' ];
	if ( $p >= $g2 ) return [ 'label' => $l( 'grade_2_label', 'خیلی خوب' ),      'color' => '#51d8c0' ];
	if ( $p >= $g3 ) return [ 'label' => $l( 'grade_3_label', 'خوب' ),           'color' => '#7fb069' ];
	if ( $p >= $g4 ) return [ 'label' => $l( 'grade_4_label', 'قابل قبول' ),     'color' => '#c9852b' ];
	return                  [ 'label' => $l( 'grade_5_label', 'نیازمند بهبود' ), 'color' => '#d14343' ];
}

/**
 * همهٔ سطوح تفسیر — برای نمایش راهنما
 */
function pz_hr_grades() {

	/* 🐛 رفع باگ — نسخه ۳.۴.۰
	   قبلاً برچسب‌ها و مرزها اینجا ثابت بودند ولی pz_hr_grade()
	   آن‌ها را از تنظیمات می‌خواند. اگر کارفرما برچسبی را عوض
	   می‌کرد، گزارش «توزیع سطوح» هیچ‌وقت مطابقت پیدا نمی‌کرد.
	   حالا هر دو از یک منبع می‌خوانند. */
	$has = function_exists( 'pz_hr_opt' );

	$n = function ( $key, $fallback ) use ( $has ) {
		if ( ! $has ) return $fallback;
		$v = (int) pz_hr_opt( $key );
		return $v > 0 ? $v : $fallback;
	};

	$l = function ( $key, $fallback ) use ( $has ) {
		if ( ! $has ) return $fallback;
		$v = pz_hr_opt( $key );
		return ( $v !== null && $v !== '' ) ? $v : $fallback;
	};

	$g1 = $n( 'grade_1', 90 );
	$g2 = $n( 'grade_2', 80 );
	$g3 = $n( 'grade_3', 70 );
	$g4 = $n( 'grade_4', 60 );

	return [
		[ 'from' => $g1, 'to' => 100,    'label' => $l( 'grade_1_label', 'عالی' ),          'color' => '#2e9f8b' ],
		[ 'from' => $g2, 'to' => $g1 - 1, 'label' => $l( 'grade_2_label', 'خیلی خوب' ),      'color' => '#51d8c0' ],
		[ 'from' => $g3, 'to' => $g2 - 1, 'label' => $l( 'grade_3_label', 'خوب' ),           'color' => '#7fb069' ],
		[ 'from' => $g4, 'to' => $g3 - 1, 'label' => $l( 'grade_4_label', 'قابل قبول' ),     'color' => '#c9852b' ],
		[ 'from' => 0,   'to' => $g4 - 1, 'label' => $l( 'grade_5_label', 'نیازمند بهبود' ), 'color' => '#d14343' ],
	];
}

/**
 * برچسب نیم‌سال
 */
function pz_hr_half_label( $half ) {
	return ( (int) $half === 1 )
		? 'نیم‌سال اول (فروردین تا شهریور)'
		: 'نیم‌سال دوم (مهر تا اسفند)';
}

/**
 * دورهٔ فعال
 *
 * @return array|null
 */
function pz_hr_active_period() {
	global $wpdb;
	return $wpdb->get_row(
		"SELECT * FROM " . pz_hr_table( 'periods' ) . "
		 WHERE status = 'open' ORDER BY year_fa DESC, half DESC LIMIT 1",
		ARRAY_A
	) ?: null;
}

/**
 * همهٔ دوره‌ها — تازه‌ترین اول
 */
function pz_hr_periods() {
	global $wpdb;
	return $wpdb->get_results(
		"SELECT * FROM " . pz_hr_table( 'periods' ) . "
		 ORDER BY year_fa DESC, half DESC", ARRAY_A
	);
}

/* ═══════════════════════════════════════════════════
 *  🔙 دکمهٔ بالای صفحه — نسخه ۳.۹۸.۰
 *
 *  قاعدهٔ کارفرما (۱۱ مهر ۱۴۰۵) — در همهٔ صفحه‌ها یکسان:
 *    بالای صفحه = «بازگشت به فهرست»   (همان فهرستی که از آن آمده‌ایم)
 *    پایین صفحه = «بازگشت به کارتابل»  (در page-hr.php)
 *
 *  چرا؟ «الان من نمیتونم دیگه به کارتابل برگردم» — هر دو دکمه
 *  به یک جا می‌رفتند و راه بازگشت به کارتابل گم شده بود.
 * ═══════════════════════════════════════════════════ */

/**
 * نوار باریک بازگشت در بالای صفحه
 *
 * @param string $url  مقصد (پیش‌فرض: همان فهرستی که از آن آمده‌ایم)
 * @param string $text متن (پیش‌فرض: «بازگشت به فهرست»)
 */
function pz_hr_top_crumb( $url = '', $text = '' ) {

	if ( $url === '' ) {
		$url = function_exists( 'pz_hr_back_url' ) ? pz_hr_back_url() : pz_hr_page_url();
	}

	/* اگر مقصد خودِ کارتابل است، متن را راست بگو */
	if ( $text === '' ) {
		$text = ( $url === pz_hr_page_url() ) ? 'بازگشت به کارتابل' : 'بازگشت به فهرست';
	}

	printf(
		'<a class="pz-hr-crumb" href="%1$s">%2$s %3$s</a>',
		esc_url( $url ),
		function_exists( 'pz_icon' ) ? pz_icon( 'list', 15 ) : '', // phpcs:ignore WordPress.Security.EscapeOutput
		esc_html( $text )
	);
}


/* ═══════════════════════════════════════════════════
 *  📄 نوار صفحه‌بندی شماره‌دار — نسخه ۶.۱.۰ (مشترک همهٔ فهرست‌ها)
 *
 *  خواستهٔ کارفرما:
 *    «شماره صفحه چرا نیست؟ الان می‌خوام برم صفحهٔ وسط یا آخر، کو؟
 *     مگه قرار نشد برای همهٔ جدول‌ها شماره صفحه بذاری؟
 *     سامانهٔ خودرو رو دقیق نگاه کن، من مثل اون می‌خوام.»
 *
 *  پس همان نوار سامانهٔ خودرو (pz_hr_car_pager) اینجا عمومی شد تا
 *  هر فهرستی با یک خط آن را بگیرد و همه یک‌شکل باشند:
 *    ‹ قبلی · ۱ … ۴ ۵ ۶ … ۱۴ · بعدی ›   + «نمایش ۱ تا ۲۵ از ۳۳۱»
 *
 *  @param array $a [
 *    'base'  => نشانی پایه (بدون pg)
 *    'keep'  => آرگومان‌هایی که باید حفظ شوند (فیلترها)
 *    'pg'    => صفحهٔ فعلی · 'pages' => شمار صفحه‌ها · 'total' => کل ردیف‌ها
 *    'per'   => تعداد در هر صفحه · 'unit' => واحد شمارش («کارمند» …)
 *    'key'   => نام پارامتر صفحه (پیش‌فرض pg)
 *  ]
 * ═══════════════════════════════════════════════════ */

function pz_hr_pager( $a ) {

	$pg    = max( 1, (int) ( $a['pg'] ?? 1 ) );
	$pages = max( 1, (int) ( $a['pages'] ?? 1 ) );
	$total = (int) ( $a['total'] ?? 0 );
	$per   = max( 1, (int) ( $a['per'] ?? 25 ) );
	$unit  = (string) ( $a['unit'] ?? 'ردیف' );
	$key   = (string) ( $a['key'] ?? 'pg' );
	$base  = (string) ( $a['base'] ?? '' );
	$keep  = (array) ( $a['keep'] ?? [] );

	$fa = function ( $n ) {
		return function_exists( 'pz_sv_fa_num' ) ? pz_sv_fa_num( $n ) : $n;
	};

	$from = $total ? ( ( $pg - 1 ) * $per ) + 1 : 0;
	$to   = min( $pg * $per, $total );

	$url = function ( $n ) use ( $base, $keep, $key ) {
		$q = $keep;
		if ( $n > 1 ) $q[ $key ] = $n;
		else          unset( $q[ $key ] );
		return $q ? add_query_arg( $q, $base ) : $base;
	};

	/* کدام شماره‌ها: ۱ · آخر · دو تا دورِ خودش (بقیه با «…») */
	$show = [ 1, $pages, $pg, $pg - 1, $pg + 1, $pg - 2, $pg + 2 ];
	$show = array_filter( array_unique( $show ), function ( $n ) use ( $pages ) {
		return $n >= 1 && $n <= $pages;
	} );
	sort( $show );
	?>
	<div class="pzh-pager">

		<span class="pzh-pager-info">نمایش
			<b><?php echo esc_html( $fa( $from ) ); ?></b> تا
			<b><?php echo esc_html( $fa( $to ) ); ?></b> از
			<b><?php echo esc_html( $fa( $total ) ); ?></b> <?php echo esc_html( $unit ); ?>
			<i>(صفحهٔ <?php echo esc_html( $fa( $pg ) ); ?> از
			<?php echo esc_html( $fa( $pages ) ); ?>)</i>
		</span>

		<?php if ( $pages > 1 ) : ?>
			<span class="pzh-pager-btns">

				<?php if ( $pg > 1 ) : ?>
					<a class="pzh-pg nav" href="<?php echo esc_url( $url( $pg - 1 ) ); ?>" rel="prev">‹ قبلی</a>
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
						<span class="pzh-pg on" aria-current="page"><?php echo esc_html( $fa( $n ) ); ?></span>
					<?php else : ?>
						<a class="pzh-pg" href="<?php echo esc_url( $url( $n ) ); ?>"><?php
							echo esc_html( $fa( $n ) ); ?></a>
					<?php endif;
				endforeach;
				?>

				<?php if ( $pg < $pages ) : ?>
					<a class="pzh-pg nav" href="<?php echo esc_url( $url( $pg + 1 ) ); ?>" rel="next">بعدی ›</a>
				<?php else : ?>
					<span class="pzh-pg nav off">بعدی ›</span>
				<?php endif; ?>

			</span>
		<?php endif; ?>
	</div>
	<?php
}
