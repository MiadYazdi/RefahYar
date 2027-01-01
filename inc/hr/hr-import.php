<?php
/**
 * درون‌ریزی کارکنان از CSV
 *
 * 🐛 باگ ۲۰ پروژهٔ قبلی اینجا رفع شده:
 *    در سیستم نظرسنجی، str_getcsv فقط کاما را می‌شناخت و اگر
 *    کاربر مستقیم از اکسل کپی می‌کرد (که با Tab جدا می‌کند)،
 *    همهٔ ردیف‌ها «نامعتبر» می‌شدند.
 *    اینجا جداکننده خودکار تشخیص داده می‌شود.
 *
 * @package RefahYar
 * @since   2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * تشخیص خودکار جداکننده (رفع باگ ۲۰)
 *
 * روش: در چند خط اول می‌شماریم کدام نویسه بیشتر تکرار شده
 * و در همهٔ خط‌ها یکنواخت است.
 *
 * @return string یکی از , ; \t |
 */
/* نسخه ۳.۵.۱ — به hr-core.php منتقل شد (همیشه لود می‌شود).
   این نسخه برای سازگاری می‌ماند ولی اجرا نمی‌شود. */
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
 * نرمال‌سازی عنوان ستون
 *
 * فایل کارفرما «كد ملي» با ی و ک عربی دارد.
 * بدون نرمال‌سازی، ستون پیدا نمی‌شود.
 */
/* نسخه ۳.۵.۱ — به hr-core.php منتقل شد (همیشه لود می‌شود).
   این نسخه برای سازگاری می‌ماند ولی اجرا نمی‌شود. */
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
 * نقشهٔ نام ستون‌ها → کلید داخلی
 *
 * چند نام مختلف برای یک ستون پشتیبانی می‌شود تا کارفرما
 * مجبور نباشد فایلش را عوض کند.
 */
function pz_hr_column_map() {
	return [
		'emp_code' => [ 'کد پرسنلی', 'کد پرسنل', 'شماره پرسنلی', 'کدپرسنلی' ],
		'first'    => [ 'نام' ],
		'last'     => [ 'نام خانوادگی', 'فامیل', 'نام خانوادگي' ],
		'nid'      => [ 'کد ملی', 'کدملی', 'شماره ملی', 'کد ملي' ],
		'mobile'   => [ 'تلفن همراه', 'موبایل', 'همراه', 'شماره تماس', 'تلفن' ],
		'unit'     => [ 'محل خدمت', 'واحد', 'بخش', 'دپارتمان' ],
		'post'     => [ 'پست', 'سمت', 'عنوان شغلی', 'شغل' ],
		'manager'  => [ 'کد ملی سرپرست ۱', 'کد ملی سرپرست', 'سرپرست', 'کد ملی مدیر', 'مدیر مستقیم', 'سرپرست مستقیم' ],
		'manager2' => [ 'کد ملی سرپرست ۲', 'سرپرست دوم', 'کد ملی سرپرست 2' ],
		'role'     => [ 'نقش', 'سطح دسترسی', 'دسترسی' ],
	];
}

/**
 * تشخیص نقش از متن فارسی
 */
function pz_hr_parse_role( $s ) {
	$s = pz_hr_norm_head( $s );

	if ( $s === '' ) return '';

	/* 👑 مدیرعامل — نسخه ۲.۹.۰
	   قبل از بقیه چک می‌شود چون «مدیر ارشد» و «مدیرعامل» هر دو
	   کلمهٔ «مدیر» دارند و نباید با سرپرست یا ناظر اشتباه شوند. */
	if ( strpos( $s, 'مدیر عامل' ) !== false
	  || strpos( $s, 'مدیرعامل' ) !== false
	  || strpos( $s, 'ارشد' ) !== false
	  || strtolower( $s ) === 'ceo' ) {
		return 'ceo';
	}

	if ( strpos( $s, 'ناظر' ) !== false
	  || strpos( $s, 'منابع' ) !== false
	  || strtolower( $s ) === 'hr' ) {
		return 'hr';
	}

	if ( strpos( $s, 'سرپرست' ) !== false
	  || strpos( $s, 'مدیر' ) !== false
	  || strtolower( $s ) === 'manager' ) {
		return 'manager';
	}

	if ( strpos( $s, 'مامور' ) !== false
	  || strpos( $s, 'مأمور' ) !== false
	  || strtolower( $s ) === 'mamoor' ) {
		return 'mamoor';
	}

	return 'staff';
}

/**
 * درون‌ریزی
 *
 * @param string $text    محتوای CSV
 * @param bool   $dry_run فقط بررسی کن، چیزی ذخیره نکن
 * @return array گزارش
 */
function pz_hr_import( $text, $dry_run = false ) {
	global $wpdb;

	$report = [
		'delimiter' => '',
		'total'     => 0,
		'added'     => 0,
		'updated'   => 0,
		'skipped'   => 0,
		'errors'    => [],
		'missing'   => [],
		'rows'      => [],
	];

	$text = str_replace( "\xEF\xBB\xBF", '', (string) $text );
	$text = trim( $text );

	if ( $text === '' ) {
		$report['errors'][] = 'فایل خالی است.';
		return $report;
	}

	$delim = pz_hr_detect_delim( $text );
	$report['delimiter'] = ( $delim === "\t" ) ? 'Tab' : $delim;

	$lines = preg_split( '/\r\n|\r|\n/', $text );
	$lines = array_values( array_filter( $lines, function ( $l ) {
		return trim( $l ) !== '';
	} ) );

	if ( count( $lines ) < 2 ) {
		$report['errors'][] = 'فایل حداقل باید یک سطر عنوان و یک سطر داده داشته باشد.';
		return $report;
	}

	/* ---------- سرستون‌ها ---------- */
	$head = array_map( 'pz_hr_norm_head', str_getcsv( $lines[0], $delim ) );
	$map  = pz_hr_column_map();
	$idx  = [];

	foreach ( $map as $key => $names ) {
		foreach ( $names as $n ) {
			$pos = array_search( pz_hr_norm_head( $n ), $head, true );
			if ( $pos !== false ) {
				$idx[ $key ] = $pos;
				break;
			}
		}
	}

	/* ستون‌های اجباری */
	foreach ( [ 'nid' => 'کد ملی', 'first' => 'نام', 'last' => 'نام خانوادگی' ] as $k => $fa ) {
		if ( ! isset( $idx[ $k ] ) ) {
			$report['missing'][] = $fa;
		}
	}

	if ( $report['missing'] ) {
		$report['errors'][] = 'ستون‌های اجباری پیدا نشد: ' . implode( '، ', $report['missing'] )
			. ' — سرستون‌های فایل شما: ' . implode( ' | ', $head );
		return $report;
	}

	$get = function ( $cols, $key ) use ( $idx ) {
		if ( ! isset( $idx[ $key ] ) ) return '';
		return trim( $cols[ $idx[ $key ] ] ?? '' );
	};

	$table = pz_hr_table( 'staff' );
	$seen  = [];

	/* ---------- ردیف‌ها ---------- */
	for ( $i = 1; $i < count( $lines ); $i++ ) {

		$cols = str_getcsv( $lines[ $i ], $delim );
		$report['total']++;
		$line_no = $i + 1;

		$nid_raw = $get( $cols, 'nid' );
		$nid     = pz_hr_digits( $nid_raw );

		/* کد ملی خالی */
		if ( $nid === '' ) {
			$report['skipped']++;
			$report['errors'][] = "سطر {$line_no}: کد ملی خالی است.";
			continue;
		}

		$nid = str_pad( $nid, 10, '0', STR_PAD_LEFT );

		/* تکراری داخل خودِ فایل */
		if ( isset( $seen[ $nid ] ) ) {
			$report['skipped']++;
			$report['errors'][] = "سطر {$line_no}: کد ملی {$nid} در سطر {$seen[$nid]} تکرار شده.";
			continue;
		}
		$seen[ $nid ] = $line_no;

		$first = $get( $cols, 'first' );
		$last  = $get( $cols, 'last' );

		if ( $first === '' && $last === '' ) {
			$report['skipped']++;
			$report['errors'][] = "سطر {$line_no}: نام خالی است.";
			continue;
		}

		$mobile  = pz_hr_norm_mobile( $get( $cols, 'mobile' ) );
		$mgr_raw = pz_hr_digits( $get( $cols, 'manager' ) );
		$mgr     = $mgr_raw ? str_pad( $mgr_raw, 10, '0', STR_PAD_LEFT ) : '';

		$mgr2_raw = pz_hr_digits( $get( $cols, 'manager2' ) );
		$mgr2     = $mgr2_raw ? str_pad( $mgr2_raw, 10, '0', STR_PAD_LEFT ) : '';
		/* سرپرست دوم نباید همان اول یا خودِ شخص باشد */
		if ( $mgr2 === $mgr || $mgr2 === $nid ) $mgr2 = '';
		$role    = pz_hr_parse_role( $get( $cols, 'role' ) ) ?: 'staff';

		$post = $get( $cols, 'post' );

		$data = [
			'emp_code'    => substr( $get( $cols, 'emp_code' ), 0, 20 ),
			'nid'         => $nid,
			'first_name'  => substr( $first, 0, 60 ),
			'last_name'   => substr( $last, 0, 80 ),
			'mobile'      => $mobile,
			'unit'        => substr( $get( $cols, 'unit' ), 0, 120 ),
			'post'        => substr( $post, 0, 160 ),
			'manager_nid'  => $mgr,
			'manager2_nid' => $mgr2,
			'role'        => $role,
			'active'      => 1,
		];

		$report['rows'][] = $data;

		if ( $dry_run ) {
			$exists = $wpdb->get_var( $wpdb->prepare(
				"SELECT id FROM {$table} WHERE nid = %s", $nid
			) );
			$exists ? $report['updated']++ : $report['added']++;
			continue;
		}

		/* ---------- ذخیره ---------- */
		$exists = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM {$table} WHERE nid = %s", $nid
		) );

		if ( $exists ) {
			/* رمز و وضعیت ارزیابی‌پذیری دست‌نخورده می‌ماند */
			$wpdb->update( $table, $data, [ 'nid' => $nid ] );
			$report['updated']++;
		} else {
			/* فقط برای رکورد جدید: پیش‌فرض دو تیک ارزیابی
			   (رکورد موجود دست نمی‌خورد تا تنظیم دستی ناظر
			    با درون‌ریزی دوباره پاک نشود) */
			list( $se, $me_ ) = pz_hr_default_flags( $role, $post );
			$data['self_eval'] = $se;
			$data['mgr_eval']  = $me_;
			$data['created_at'] = current_time( 'mysql' );

			$wpdb->insert( $table, $data );
			$report['added']++;
		}
	}

	if ( ! $dry_run ) {
		pz_hr_log( 'import', 'staff', 0, sprintf(
			'افزوده: %d · به‌روز: %d · رد: %d',
			$report['added'], $report['updated'], $report['skipped']
		) );
	}

	return $report;
}

/**
 * بررسی سلامت داده بعد از درون‌ریزی
 *
 * مشکلاتی که سامانه را از کار می‌اندازند را پیدا می‌کند.
 *
 * @return array
 */
function pz_hr_health() {
	global $wpdb;
	$t = pz_hr_table( 'staff' );
	$out = [];

	/* ۱) بدون سرپرست */
	$no_mgr = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$t}
		 WHERE active = 1 AND mgr_eval = 1 AND manager_nid = ''"
	);
	if ( $no_mgr ) {
		$out[] = [
			'level' => 'error',
			'title' => "{$no_mgr} نفر سرپرست مستقیم ندارند",
			'hint'  => 'بدون سرپرست، هیچ‌کس نمی‌تواند این افراد را ارزیابی کند.',
		];
	}

	/* ۲) سرپرستِ ناموجود */
	$ghost = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$t} s
		 WHERE s.manager_nid <> ''
		   AND NOT EXISTS (SELECT 1 FROM {$t} m WHERE m.nid = s.manager_nid)"
	);
	if ( $ghost ) {
		$out[] = [
			'level' => 'error',
			'title' => "{$ghost} نفر سرپرستی دارند که در لیست نیست",
			'hint'  => 'کد ملی سرپرست اشتباه است یا آن شخص وارد نشده.',
		];
	}

	/* ۳) سرپرستِ خودش */
	$self = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$t} WHERE manager_nid = nid AND manager_nid <> ''"
	);
	if ( $self ) {
		$out[] = [
			'level' => 'error',
			'title' => "{$self} نفر سرپرست خودشان تعریف شده‌اند",
			'hint'  => 'این حلقهٔ بی‌نهایت می‌سازد.',
		];
	}

	/* ۴) سرپرست با نقش کارمند */
	$wrong = (int) $wpdb->get_var(
		"SELECT COUNT(DISTINCT m.nid) FROM {$t} m
		 WHERE m.role = 'staff'
		   AND EXISTS (SELECT 1 FROM {$t} s WHERE s.manager_nid = m.nid)"
	);
	if ( $wrong ) {
		$out[] = [
			'level' => 'warn',
			'title' => "{$wrong} نفر زیرمجموعه دارند ولی نقششان «کارمند» است",
			'hint'  => 'نقش آن‌ها باید «سرپرست» شود وگرنه نمی‌توانند ارزیابی کنند.',
		];
	}

	/* ۵) بدون ناظر */
	$hr = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE role = 'hr' AND active = 1" );
	if ( ! $hr ) {
		$out[] = [
			'level' => 'error',
			'title' => 'هیچ «ناظر / منابع انسانی» تعریف نشده',
			'hint'  => 'بدون ناظر، هیچ ارزیابی‌ای تأیید نمی‌شود.',
		];
	}

	/* ۶) بدون رمز */
	$no_pass = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$t} WHERE active = 1 AND pass_hash = ''"
	);
	if ( $no_pass ) {
		$out[] = [
			'level' => 'warn',
			'title' => "{$no_pass} نفر هنوز رمز عبور ندارند",
			'hint'  => 'تا رمز ساخته نشود نمی‌توانند وارد شوند.',
		];
	}

	/* ۷) سرپرست بدون مدیر بالادستی
	      تصمیم کارفرما: سرپرست‌ها هم ارزیابی می‌شوند، پس باید
	      خودشان مدیر داشته باشند وگرنه کسی نمره‌شان نمی‌دهد */
	$mgr_no_boss = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$t}
		 WHERE active = 1 AND mgr_eval = 1 AND manager_nid = ''
		   AND role IN ('manager','hr')"
	);
	if ( $mgr_no_boss ) {
		$out[] = [
			'level' => 'warn',
			'title' => "{$mgr_no_boss} سرپرست/ناظر مدیر بالادستی ندارند",
			'hint'  => 'قرار شد سرپرست‌ها توسط مدیرشان ارزیابی شوند. '
			         . 'یا مدیرشان را مشخص کنید یا تیک «ارزیابی سرپرست» را بردارید.',
		];
	}

	/* ۸) هیچ ارزیابی‌ای نمی‌گیرد */
	$zero = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$t}
		 WHERE active = 1 AND self_eval = 0 AND mgr_eval = 0"
	);
	if ( $zero ) {
		$out[] = [
			'level' => 'info',
			'title' => "{$zero} نفر هیچ ارزیابی‌ای نمی‌شوند",
			'hint'  => 'مثل مدیرعامل. اگر عمدی است مشکلی نیست.',
		];
	}

	/* ۹) موبایل ناقص */
	$bad_mob = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$t} WHERE active = 1 AND mobile = ''"
	);
	if ( $bad_mob ) {
		$out[] = [
			'level' => 'info',
			'title' => "{$bad_mob} نفر شمارهٔ موبایل معتبر ندارند",
			'hint'  => 'برای ورود لازم نیست، ولی برای اطلاع‌رسانی مفید است.',
		];
	}

	return $out;
}

/**
 * خلاصهٔ آماری چند نفر چند نمره می‌گیرند
 *
 * @return array
 */
function pz_hr_eval_summary() {
	global $wpdb;
	$t = pz_hr_table( 'staff' );

	$both = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$t}
		 WHERE active = 1 AND self_eval = 1 AND mgr_eval = 1 AND manager_nid <> ''" );

	$only_mgr = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$t}
		 WHERE active = 1 AND self_eval = 0 AND mgr_eval = 1 AND manager_nid <> ''" );

	$only_self = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$t}
		 WHERE active = 1 AND self_eval = 1 AND ( mgr_eval = 0 OR manager_nid = '' )" );

	$none = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$t}
		 WHERE active = 1 AND self_eval = 0 AND ( mgr_eval = 0 OR manager_nid = '' )" );

	return [
		'both'      => $both,
		'only_mgr'  => $only_mgr,
		'only_self' => $only_self,
		'none'      => $none,
		'total_evals' => ( $both * 2 ) + $only_mgr + $only_self,
	];
}

/**
 * فهرست افراد بدون سرپرست — برای نمایش در پیشخوان
 */
function pz_hr_orphans() {
	global $wpdb;
	return $wpdb->get_results(
		"SELECT nid, first_name, last_name, unit, post
		 FROM " . pz_hr_table( 'staff' ) . "
		 WHERE active = 1 AND mgr_eval = 1 AND manager_nid = ''
		 ORDER BY unit, last_name",
		ARRAY_A
	);
}


/* ═══════════════════════════════════════════════════════════
 *  📎 خواندن ورودی درون‌ریزی — فایل یا متن · نسخه ۳.۵۰.۰
 *
 *  متن کارفرما:
 *    «یه باگ بد، همین الان درستش کن. نمی‌تونم فایل داخل سامانه
 *     تو قسمت تنظیمات درون‌ریزی کنم، هیچی. اینو درست کن»
 *
 *  چه بود؟ صفحه‌های درون‌ریزی سامانهٔ ارزیابی (کارکنان و شاخص‌ها)
 *  **اصلاً کادر انتخاب فایل نداشتند**؛ فقط می‌شد محتوای CSV را
 *  کپی و داخل کادر متن چسباند. برای ۳۲۹ سطر عملاً غیرممکن بود —
 *  برای همین کارفرما می‌گفت «هیچی».
 *
 *  این تابع هر دو راه را می‌پذیرد و کار سخت را خودش می‌کند:
 *    · بررسی خطاهای آپلود (با پیام فارسی روشن)
 *    · فقط csv و txt
 *    · حذف BOM (وگرنه ستون اول خراب می‌شود)
 *    · تبدیل خودکار کدگذاری ویندوزی به UTF-8
 *      (اکسل فارسی معمولاً Windows-1256 ذخیره می‌کند)
 *    · یکسان‌سازی پایان خط
 *
 *  @return array [ text, from ('file'|'paste'|''), error ]
 * ═══════════════════════════════════════════════════════════ */

function pz_hr_read_import_source( $textarea_key = 'pz_hr_csv', $file_key = 'pz_hr_file' ) {

	$out = [ 'text' => '', 'from' => '', 'error' => '' ];

	$f = $_FILES[ $file_key ] ?? null;

	/* ── ۱) اگر فایلی انتخاب شده ── */
	if ( $f && ! empty( $f['name'] ) ) {

		$err = (int) ( $f['error'] ?? UPLOAD_ERR_NO_FILE );

		if ( $err !== UPLOAD_ERR_OK ) {
			$out['error'] = pz_hr_upload_error_text( $err );
			return $out;
		}

		$path = (string) ( $f['tmp_name'] ?? '' );

		/* ثابت زیر فقط در آزمون خودکار تعریف می‌شود؛ روی سایت هرگز */
		$trusted = defined( 'PZ_HR_IMPORT_TEST' ) ? true : is_uploaded_file( $path );

		if ( ! $path || ! $trusted ) {
			$out['error'] = 'فایل معتبر نیست. دوباره انتخاب کنید.';
			return $out;
		}

		$ext = strtolower( pathinfo( (string) $f['name'], PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, [ 'csv', 'txt' ], true ) ) {
			$out['error'] = 'فقط فایل CSV یا TXT پذیرفته می‌شود. '
				. 'در اکسل: «ذخیره به‌صورت» → CSV UTF-8.';
			return $out;
		}

		$max = 5 * 1024 * 1024;   /* ۵ مگابایت — برای متن خیلی زیاد است */
		if ( (int) ( $f['size'] ?? 0 ) > $max ) {
			$out['error'] = 'فایل بیش از ۵ مگابایت است.';
			return $out;
		}

		$raw = @file_get_contents( $path );
		if ( $raw === false || $raw === '' ) {
			$out['error'] = 'فایل خالی بود یا خوانده نشد.';
			return $out;
		}

		$out['text'] = pz_hr_normalize_csv_text( $raw );
		$out['from'] = 'file';

		if ( trim( $out['text'] ) === '' ) {
			$out['error'] = 'فایل خالی است.';
		}
		return $out;
	}

	/* ── ۲) وگرنه متن چسبانده‌شده ── */
	$paste = (string) wp_unslash( $_POST[ $textarea_key ] ?? '' );

	if ( trim( $paste ) !== '' ) {
		$out['text'] = pz_hr_normalize_csv_text( $paste );
		$out['from'] = 'paste';
		return $out;
	}

	$out['error'] = 'نه فایلی انتخاب شد و نه متنی چسبانده شد.';
	return $out;
}

/**
 * پاک‌سازی متن CSV — BOM · کدگذاری · پایان خط
 */
function pz_hr_normalize_csv_text( $raw ) {

	$raw = (string) $raw;

	/* BOM — اگر بماند، عنوان ستون اول خوانده نمی‌شود */
	if ( strncmp( $raw, "\xEF\xBB\xBF", 3 ) === 0 ) {
		$raw = substr( $raw, 3 );
	}

	/* کدگذاری: اگر UTF-8 نبود، از رایج‌ترین حالت‌های فارسی تبدیل کن
	 *
	 * 🔴 درس نسخه ۳.۵۰.۰ (با آزمون واقعی پیدا شد):
	 * روی PHP 8، اگر نام کدگذاری را mbstring نشناسد، تابع
	 * mb_convert_encoding() یک ValueError پرتاب می‌کند و صفحه
	 * **سفید** می‌شود. مثلاً «Windows-1256» در بعضی بیلدها اصلاً
	 * وجود ندارد. پس:
	 *   ۱ فقط نام‌هایی را می‌دهیم که خودِ سرور اعلام کرده دارد
	 *   ۲ همه‌چیز داخل try/catch است
	 *   ۳ اگر mbstring نتوانست، iconv را امتحان می‌کنیم
	 *     (iconv معمولاً CP1256 را دارد حتی وقتی mbstring ندارد)
	 *   ۴ اگر هیچ‌کدام نشد، متن خام برمی‌گردد — هرگز خطای مرگبار
	 */
	if ( function_exists( 'mb_check_encoding' ) && ! mb_check_encoding( $raw, 'UTF-8' ) ) {

		/* 🔴 دو درس نسخه ۳.۵۰.۰ — هر دو با آزمون واقعی پیدا شد:
		 *
		 * ۱ روی PHP 8، اگر نام کدگذاری را mbstring نشناسد،
		 *   mb_convert_encoding() یک ValueError پرتاب می‌کند و
		 *   صفحه **سفید** می‌شود. مثلاً «Windows-1256» در بعضی
		 *   بیلدها اصلاً وجود ندارد.
		 *
		 * ۲ ترتیب مهم است! اگر اول ISO-8859-6 یا Windows-1252 را
		 *   امتحان کنیم، «موفق» می‌شوند ولی متن را به آشغال تبدیل
		 *   می‌کنند (در آزمون: «سید حامد» شد «سد حاكد»).
		 *   پس اول CP1256 که خروجی واقعی اکسل فارسی ویندوزی است.
		 */
		$done = false;

		/* ── ۱) iconv با CP1256 — درست‌ترین حالت برای اکسل فارسی ── */
		if ( function_exists( 'iconv' ) ) {
			foreach ( [ 'CP1256', 'WINDOWS-1256' ] as $enc ) {
				$try = @iconv( $enc, 'UTF-8//IGNORE', $raw );
				if ( is_string( $try ) && $try !== '' && mb_check_encoding( $try, 'UTF-8' ) ) {
					$raw  = $try;
					$done = true;
					break;
				}
			}
		}

		/* ── ۲) mbstring، فقط با نام‌هایی که همین سرور دارد ── */
		if ( ! $done ) {
			$have = function_exists( 'mb_list_encodings' ) ? mb_list_encodings() : [];
			$have = array_map( 'strtolower', (array) $have );

			foreach ( [ 'Windows-1256', 'CP1256', 'ISO-8859-6' ] as $enc ) {

				if ( ! in_array( strtolower( $enc ), $have, true ) ) continue;

				try {
					$try = mb_convert_encoding( $raw, 'UTF-8', $enc );
				} catch ( \Throwable $e ) {
					continue;   /* هرگز خطای مرگبار */
				}

				if ( is_string( $try ) && $try !== '' && mb_check_encoding( $try, 'UTF-8' ) ) {
					$raw  = $try;
					$done = true;
					break;
				}
			}
		}

		/* ── ۳) آخرین تلاش: لاتین (برای فایل‌های بدون فارسی) ── */
		if ( ! $done && function_exists( 'iconv' ) ) {
			$try = @iconv( 'WINDOWS-1252', 'UTF-8//IGNORE', $raw );
			if ( is_string( $try ) && $try !== '' && mb_check_encoding( $try, 'UTF-8' ) ) {
				$raw = $try;
			}
		}
		/* اگر هیچ‌کدام نشد، متن خام برمی‌گردد — بدون خطای مرگبار */
	}

	/* پایان خط ویندوزی و مکینتاشی → یکسان */
	$raw = str_replace( [ "\r\n", "\r" ], "\n", $raw );

	return $raw;
}

/**
 * پیام فارسی برای خطاهای آپلود PHP
 */
function pz_hr_upload_error_text( $code ) {
	switch ( (int) $code ) {
		case UPLOAD_ERR_INI_SIZE:
		case UPLOAD_ERR_FORM_SIZE:
			return 'حجم فایل از حد مجاز هاست بیشتر است. فایل را کوچک‌تر کنید '
				. 'یا از تیم فناوری بخواهید upload_max_filesize را بالا ببرد.';
		case UPLOAD_ERR_PARTIAL:
			return 'فایل ناقص بارگذاری شد. دوباره تلاش کنید.';
		case UPLOAD_ERR_NO_FILE:
			return 'فایلی انتخاب نشد.';
		case UPLOAD_ERR_NO_TMP_DIR:
			return 'پوشهٔ موقت سرور در دسترس نیست. با تیم فناوری تماس بگیرید.';
		case UPLOAD_ERR_CANT_WRITE:
			return 'نوشتن فایل روی سرور ممکن نشد.';
		case UPLOAD_ERR_EXTENSION:
			return 'یک افزونهٔ سرور جلوی بارگذاری را گرفت.';
	}
	return 'بارگذاری فایل ناموفق بود.';
}
