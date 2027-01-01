<?php
/**
 * فرم‌های ارزیابی و شاخص‌های KPI  (بند ۱ و ۲ نامه)
 *
 * کارفرما گفت لیست شاخص‌ها «خیلی بزرگ و طولانی» است و بعداً
 * می‌دهد. پس ساختار طوری نوشته شده که:
 *
 *   · هیچ سقفی برای تعداد شاخص ندارد
 *   · شاخص‌ها گروه‌بندی می‌شوند (وگرنه فرم ۵۰ سؤالی طاقت‌فرسا است)
 *   · وزن هر شاخص جداگانه تنظیم می‌شود
 *   · برچسب هر ستاره برای هر شاخص قابل تغییر است
 *     (مثل نظرسنجی هتل کربلا)
 *   · درون‌ریزی گروهی از اکسل — تا لازم نباشد ۵۰ شاخص
 *     را دستی وارد کنند
 *
 * @package RefahYar
 * @since   2.1.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * برچسب پیش‌فرض ستاره‌ها
 *
 * عیناً از نظرسنجی هتل کربلا — خواستهٔ کارفرما:
 * «مثل هتل کربلا ستاره‌دار و بغلش بنویسه»
 *
 * @return array 5 => بهترین ... 1 => بدترین
 */
function pz_hr_default_labels() {
	return [
		5 => 'عالی',
		4 => 'خوب',
		3 => 'متوسط',
		2 => 'ضعیف',
		1 => 'خیلی ضعیف',
	];
}

/**
 * مجموعه برچسب‌های آماده
 *
 * هر شاخص می‌تواند برچسب متفاوتی داشته باشد. مثلاً برای
 * «رعایت مقررات» بهتر است «همیشه / اغلب / گاهی» باشد
 * نه «عالی / خوب».
 */
function pz_hr_label_presets() {
	return [
		'quality'   => [ 'عنوان' => 'کیفیت',
			'labels' => [ 5=>'عالی', 4=>'خوب', 3=>'متوسط', 2=>'ضعیف', 1=>'خیلی ضعیف' ] ],
		'frequency' => [ 'عنوان' => 'تکرار',
			'labels' => [ 5=>'همیشه', 4=>'اغلب', 3=>'گاهی', 2=>'به‌ندرت', 1=>'هرگز' ] ],
		'amount'    => [ 'عنوان' => 'میزان',
			'labels' => [ 5=>'خیلی زیاد', 4=>'زیاد', 3=>'متوسط', 2=>'کم', 1=>'خیلی کم' ] ],
		'agree'     => [ 'عنوان' => 'موافقت',
			'labels' => [ 5=>'کاملاً موافقم', 4=>'موافقم', 3=>'نظری ندارم',
			              2=>'مخالفم', 1=>'کاملاً مخالفم' ] ],
		'satisfy'   => [ 'عنوان' => 'رضایت',
			'labels' => [ 5=>'کاملاً راضی', 4=>'راضی', 3=>'متوسط',
			              2=>'ناراضی', 1=>'کاملاً ناراضی' ] ],
	];
}

/**
 * خواندن برچسب‌های یک شاخص
 *
 * در دیتابیس به‌صورت JSON ذخیره می‌شود. اگر خالی یا خراب
 * باشد، برچسب پیش‌فرض برمی‌گردد — نه خطا.
 *
 * @param array|string $kpi ردیف شاخص یا رشتهٔ JSON
 * @return array
 */
function pz_hr_kpi_labels( $kpi ) {
	$raw = is_array( $kpi ) ? ( $kpi['labels'] ?? '' ) : $kpi;

	if ( ! $raw ) return pz_hr_default_labels();

	$d = json_decode( $raw, true );
	if ( ! is_array( $d ) || ! $d ) return pz_hr_default_labels();

	/* کلیدها باید عدد ۱ تا ۵ باشند */
	$out = [];
	foreach ( pz_hr_default_labels() as $n => $def ) {
		$out[ $n ] = isset( $d[ $n ] ) && $d[ $n ] !== ''
			? (string) $d[ $n ]
			: $def;
	}
	return $out;
}

/**
 * ذخیرهٔ برچسب‌ها به JSON
 */
function pz_hr_encode_labels( $labels ) {
	$clean = [];
	foreach ( [ 5, 4, 3, 2, 1 ] as $n ) {
		$v = trim( (string) ( $labels[ $n ] ?? '' ) );
		if ( $v !== '' ) $clean[ $n ] = mb_substr( $v, 0, 60 );
	}
	return $clean ? wp_json_encode( $clean, JSON_UNESCAPED_UNICODE ) : '';
}


/* ═══════════════════════════════════════════════════
 *  فرم‌ها  (بند ۱ نامه)
 * ═══════════════════════════════════════════════════ */

/**
 * همهٔ فرم‌ها
 */
function pz_hr_forms( $only_active = true ) {
	global $wpdb;
	$where = $only_active ? 'WHERE active = 1' : '';
	return $wpdb->get_results(
		"SELECT * FROM " . pz_hr_table( 'forms' ) . " {$where}
		 ORDER BY sort_order, id", ARRAY_A
	);
}

/**
 * یک فرم
 */
function pz_hr_form( $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM " . pz_hr_table( 'forms' ) . " WHERE id = %d", (int) $id
	), ARRAY_A ) ?: null;
}

/**
 * انتخاب فرم مناسب یک کارمند  (بند ۱ نامه)
 *
 * «ایجاد فرم‌های ارزیابی متناسب با مشاغل و واحدهای سازمانی مختلف»
 *
 * اولویت تطبیق — از خاص به عام:
 *   ۱ واحد + پست هر دو بخورد   (دقیق‌ترین)
 *   ۲ فقط پست بخورد
 *   ۳ فقط واحد بخورد
 *   ۴ فرم پیش‌فرض
 *
 * @param array|string $staff
 * @return array|null
 */
function pz_hr_form_for( $staff ) {
	if ( ! is_array( $staff ) ) $staff = pz_hr_staff( $staff );
	if ( ! $staff ) return null;

	$unit = $staff['unit'] ?? '';
	$post = $staff['post'] ?? '';

	$best  = null;
	$score = -1;

	foreach ( pz_hr_forms() as $f ) {
		$mu = trim( $f['match_unit'] );
		$mp = trim( $f['match_post'] );

		$s = -1;

		if ( $mu !== '' && $mp !== '' ) {
			if ( $mu === $unit && $mp === $post ) $s = 40;
		} elseif ( $mp !== '' ) {
			if ( $mp === $post ) $s = 30;
		} elseif ( $mu !== '' ) {
			if ( $mu === $unit ) $s = 20;
		} elseif ( (int) $f['is_default'] === 1 ) {
			$s = 10;
		}

		if ( $s > $score ) {
			$score = $s;
			$best  = $f;
		}
	}

	/* اگر هیچ فرمی نخورد، اولین فرم پیش‌فرض */
	if ( ! $best ) {
		foreach ( pz_hr_forms() as $f ) {
			if ( (int) $f['is_default'] === 1 ) return $f;
		}
	}

	return $best;
}


/* ═══════════════════════════════════════════════════
 *  شاخص‌ها  (بند ۲ نامه)
 * ═══════════════════════════════════════════════════ */

/**
 * شاخص‌های یک فرم
 *
 * @param int  $form_id
 * @param bool $only_active
 * @return array
 */
function pz_hr_kpis( $form_id, $only_active = true ) {
	global $wpdb;

	$sql = "SELECT * FROM " . pz_hr_table( 'kpi' ) . " WHERE form_id = %d";
	if ( $only_active ) $sql .= " AND active = 1";
	$sql .= " ORDER BY sort_order, id";

	return $wpdb->get_results( $wpdb->prepare( $sql, (int) $form_id ), ARRAY_A );
}

/**
 * شاخص‌ها گروه‌بندی‌شده
 *
 * چون کارفرما گفت لیست «خیلی بزرگ و طولانی» است، شاخص‌ها
 * در دسته‌ها نمایش داده می‌شوند تا فرم قابل تحمل باشد.
 *
 * نام دسته در ابتدای عنوان با «:» جدا می‌شود.
 * مثال:  «کیفیت کار: دقت در انجام وظایف»
 *
 * @return array [ 'نام دسته' => [ شاخص‌ها ] ]
 */
function pz_hr_kpis_grouped( $form_id ) {
	$out = [];

	foreach ( pz_hr_kpis( $form_id ) as $k ) {
		$title = $k['title'];
		$group = '';

		if ( strpos( $title, ':' ) !== false ) {
			list( $group, $rest ) = array_map( 'trim', explode( ':', $title, 2 ) );
			$k['short_title'] = $rest;
		} else {
			$k['short_title'] = $title;
		}

		$group = $group !== '' ? $group : 'عمومی';
		$out[ $group ][] = $k;
	}

	return $out;
}

/**
 * جمع وزن‌های یک فرم
 *
 * برای محاسبهٔ درصد لازم است.
 */
function pz_hr_total_weight( $form_id ) {
	global $wpdb;
	return (float) $wpdb->get_var( $wpdb->prepare(
		"SELECT COALESCE( SUM(weight), 0 ) FROM " . pz_hr_table( 'kpi' ) . "
		 WHERE form_id = %d AND active = 1",
		(int) $form_id
	) );
}

/**
 * حداکثر امتیاز ممکن یک فرم
 *
 * مجموع (وزن × حداکثر ستاره)
 */
function pz_hr_max_score( $form_id ) {
	global $wpdb;
	return (float) $wpdb->get_var( $wpdb->prepare(
		"SELECT COALESCE( SUM( weight * max_stars ), 0 ) FROM " . pz_hr_table( 'kpi' ) . "
		 WHERE form_id = %d AND active = 1",
		(int) $form_id
	) );
}

/**
 * محاسبهٔ امتیاز از روی ستاره‌ها
 *
 * @param array $scores  [ kpi_id => stars ]
 * @param int   $form_id
 * @return array [ total, max, percent ]
 */
function pz_hr_calc_score( $scores, $form_id ) {
	$kpis  = pz_hr_kpis( $form_id );
	$total = 0.0;
	$max   = 0.0;

	foreach ( $kpis as $k ) {
		$w  = (float) $k['weight'];
		$ms = (int) $k['max_stars'] ?: 5;
		$st = (int) ( $scores[ $k['id'] ] ?? 0 );

		/* ستارهٔ خارج از بازه نادیده گرفته می‌شود */
		if ( $st < 1 || $st > $ms ) continue;

		$total += $w * $st;
		$max   += $w * $ms;
	}

	$percent = $max > 0 ? round( ( $total / $max ) * 100, 2 ) : 0.0;

	return [
		'total'   => round( $total, 2 ),
		'max'     => round( $max, 2 ),
		'percent' => $percent,
	];
}


/* ═══════════════════════════════════════════════════
 *  درون‌ریزی گروهی شاخص‌ها
 *
 *  کارفرما: «خیلی بزرگه و طولانی»
 *  پس باید بشود کل لیست را از اکسل چسباند.
 * ═══════════════════════════════════════════════════ */

/**
 * نقشهٔ ستون‌های فایل شاخص‌ها
 */
function pz_hr_kpi_columns() {
	return [
		'group'  => [ 'دسته', 'گروه', 'محور', 'بخش' ],
		'title'  => [ 'شاخص', 'عنوان', 'عنوان شاخص', 'معیار', 'سوال', 'سؤال' ],
		'descr'  => [ 'توضیح', 'توضیحات', 'شرح' ],
		'weight' => [ 'وزن', 'ضریب', 'امتیاز' ],
		'l5'     => [ 'برچسب ۵', 'برچسب 5', '۵ ستاره', '5' ],
		'l4'     => [ 'برچسب ۴', 'برچسب 4', '۴ ستاره', '4' ],
		'l3'     => [ 'برچسب ۳', 'برچسب 3', '۳ ستاره', '3' ],
		'l2'     => [ 'برچسب ۲', 'برچسب 2', '۲ ستاره', '2' ],
		'l1'     => [ 'برچسب ۱', 'برچسب 1', '۱ ستاره', '1' ],
	];
}

/**
 * درون‌ریزی شاخص‌ها از متن CSV
 *
 * از همان تشخیص خودکار جداکننده استفاده می‌کند (رفع باگ ۲۰)
 *
 * @param string $text
 * @param int    $form_id
 * @param bool   $replace  شاخص‌های قبلی پاک شوند؟
 * @param bool   $dry_run
 * @return array گزارش
 */
function pz_hr_import_kpi( $text, $form_id, $replace = false, $dry_run = false ) {
	global $wpdb;

	$rep = [
		'delimiter' => '',
		'total'     => 0,
		'added'     => 0,
		'skipped'   => 0,
		'errors'    => [],
		'groups'    => [],
		'rows'      => [],
	];

	$form_id = (int) $form_id;
	if ( ! $form_id || ! pz_hr_form( $form_id ) ) {
		$rep['errors'][] = 'فرم انتخاب‌شده وجود ندارد.';
		return $rep;
	}

	$text = trim( str_replace( "\xEF\xBB\xBF", '', (string) $text ) );
	if ( $text === '' ) {
		$rep['errors'][] = 'متن خالی است.';
		return $rep;
	}

	/* ⚠️ این دو تابع در hr-import.php هستند که فقط در پیشخوان
	   بارگذاری می‌شود. درون‌ریزی هم فقط از پیشخوان انجام
	   می‌شود، ولی محافظ می‌گذاریم تا اگر روزی از جای دیگری
	   صدا زده شد، خطای مرگبار ندهد. */
	if ( ! function_exists( 'pz_hr_detect_delim' )
	  || ! function_exists( 'pz_hr_norm_head' ) ) {
		$rep['errors'][] = 'ابزار درون‌ریزی در دسترس نیست. '
			. 'این کار فقط از پیشخوان وردپرس ممکن است.';
		return $rep;
	}

	$delim = pz_hr_detect_delim( $text );
	$rep['delimiter'] = ( $delim === "\t" ) ? 'Tab' : $delim;

	$lines = array_values( array_filter(
		preg_split( '/\r\n|\r|\n/', $text ),
		function ( $l ) { return trim( $l ) !== ''; }
	) );

	if ( count( $lines ) < 2 ) {
		$rep['errors'][] = 'حداقل یک سطر عنوان و یک سطر داده لازم است.';
		return $rep;
	}

	$head = array_map( 'pz_hr_norm_head', str_getcsv( $lines[0], $delim ) );
	$map  = pz_hr_kpi_columns();
	$idx  = [];

	foreach ( $map as $key => $names ) {
		foreach ( $names as $n ) {
			$p = array_search( pz_hr_norm_head( $n ), $head, true );
			if ( $p !== false ) { $idx[ $key ] = $p; break; }
		}
	}

	if ( ! isset( $idx['title'] ) ) {
		$rep['errors'][] = 'ستون «شاخص» یا «عنوان» پیدا نشد. '
			. 'سرستون‌های فایل: ' . implode( ' | ', $head );
		return $rep;
	}

	$get = function ( $c, $k ) use ( $idx ) {
		return isset( $idx[ $k ] ) ? trim( $c[ $idx[ $k ] ] ?? '' ) : '';
	};

	$table = pz_hr_table( 'kpi' );

	if ( $replace && ! $dry_run ) {
		$wpdb->delete( $table, [ 'form_id' => $form_id ] );
	}

	$order = 10;

	for ( $i = 1; $i < count( $lines ); $i++ ) {

		$c = str_getcsv( $lines[ $i ], $delim );
		$rep['total']++;
		$ln = $i + 1;

		$title = $get( $c, 'title' );
		if ( $title === '' ) {
			$rep['skipped']++;
			continue;   /* سطر خالی — بی‌صدا رد */
		}

		$group = $get( $c, 'group' );
		if ( $group !== '' ) {
			$title = $group . ': ' . $title;
			if ( ! in_array( $group, $rep['groups'], true ) ) {
				$rep['groups'][] = $group;
			}
		}

		/* وزن — پیش‌فرض ۱ */
		$w_raw = pz_hr_digits( $get( $c, 'weight' ) );
		$w     = $w_raw !== '' ? (float) $w_raw : 1.0;
		if ( $w <= 0 )   $w = 1.0;
		if ( $w > 100 )  $w = 100.0;

		$labels = [];
		foreach ( [ 5, 4, 3, 2, 1 ] as $n ) {
			$v = $get( $c, 'l' . $n );
			if ( $v !== '' ) $labels[ $n ] = $v;
		}

		$row = [
			'form_id'    => $form_id,
			'title'      => mb_substr( $title, 0, 200 ),
			'descr'      => mb_substr( $get( $c, 'descr' ), 0, 500 ),
			'weight'     => $w,
			'max_stars'  => 5,
			'labels'     => $labels ? pz_hr_encode_labels( $labels ) : '',
			'sort_order' => $order,
			'active'     => 1,
		];

		$rep['rows'][] = $row;
		$order += 10;

		if ( $dry_run ) { $rep['added']++; continue; }

		$wpdb->insert( $table, $row );
		$rep['added']++;
	}

	if ( ! $dry_run ) {
		pz_hr_log( 'import_kpi', 'forms', $form_id, sprintf(
			'%d شاخص در %d دسته', $rep['added'], count( $rep['groups'] )
		) );
	}

	return $rep;
}

/**
 * ساخت یک فرم خالی
 *
 * ⚠️ نسخه ۲.۲.۰ — تصمیم کارفرما:
 *    «kpi رو کامل خودش می‌دهد، چیزی رو خودت تعیین نکن»
 *
 *    تابع قبلی ۵ شاخص از روی متن نامه می‌ساخت. حذف شد.
 *    حالا فقط یک فرم خالی ساخته می‌شود و همهٔ شاخص‌ها
 *    از فایل خانم آبرونتن درون‌ریزی می‌شوند.
 *
 * @param string $title
 * @param bool   $is_default
 * @return int شناسهٔ فرم · ۰ اگر ناموفق
 */
function pz_hr_create_form( $title = '', $is_default = true ) {
	global $wpdb;

	$forms = pz_hr_table( 'forms' );
	$title = trim( (string) $title );

	if ( $title === '' ) {
		$title = 'فرم ارزیابی عملکرد';
	}

	/* فرم پیش‌فرض تکراری نسازیم */
	if ( $is_default ) {
		$exists = $wpdb->get_var(
			"SELECT id FROM {$forms} WHERE is_default = 1 LIMIT 1"
		);
		if ( $exists ) return (int) $exists;
	}

	$wpdb->insert( $forms, [
		'title'      => mb_substr( $title, 0, 160 ),
		'descr'      => '',
		'is_default' => $is_default ? 1 : 0,
		'active'     => 1,
		'sort_order' => 10,
		'created_at' => current_time( 'mysql' ),
	] );

	$id = (int) $wpdb->insert_id;
	if ( $id ) {
		pz_hr_log( 'create_form', 'forms', $id, $title );
	}

	return $id;
}

/**
 * آیا فرمی شاخص دارد؟
 *
 * تا وقتی خانم آبرونتن لیست را نداده، فرم‌ها خالی‌اند و
 * سامانه باید این را واضح بگوید نه اینکه فرم خالی نشان دهد.
 */
function pz_hr_form_ready( $form_id ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM " . pz_hr_table( 'kpi' ) . "
		 WHERE form_id = %d AND active = 1",
		(int) $form_id
	) ) > 0;
}

/**
 * آیا سامانه آمادهٔ شروع ارزیابی است؟
 *
 * @return array [ ready, reason ]
 */
function pz_hr_system_ready() {
	$forms = pz_hr_forms();

	if ( ! $forms ) {
		return [ false, 'هنوز هیچ فرم ارزیابی ساخته نشده است.' ];
	}

	foreach ( $forms as $f ) {
		if ( pz_hr_form_ready( $f['id'] ) ) {
			return [ true, '' ];
		}
	}

	return [ false, 'فرم‌ها ساخته شده‌اند ولی هیچ شاخصی وارد نشده. '
	              . 'لیست شاخص‌ها را از بخش «شاخص‌های ارزیابی» درون‌ریزی کنید.' ];
}

/**
 * درون‌ریزی هوشمند بر اساس شغل  (نسخه ۲.۵.۰)
 *
 * فایل کارفرما ستون «شغل» و «نوع فرم» دارد. این تابع خودش
 * برای هر ترکیب (شغل × نوع) یک فرم می‌سازد و شاخص‌ها را
 * زیرش می‌چیند.
 *
 * ۳۵ شغل × ۲ نوع = ۷۰ فرم — بدون اینکه کاربر دستی بسازد.
 *
 * @param string $text    محتوای CSV
 * @param bool   $replace شاخص‌های قبلی پاک شوند؟
 * @return array گزارش
 */
function pz_hr_import_jobs( $text, $replace = false ) {
	global $wpdb;

	$rep = [
		'delimiter' => '', 'forms' => 0, 'kpis' => 0,
		'skipped'   => 0,  'errors' => [],
	];

	if ( ! function_exists( 'pz_hr_detect_delim' ) ) {
		$rep['errors'][] = 'ابزار درون‌ریزی در دسترس نیست.';
		return $rep;
	}

	$text = trim( str_replace( "\xEF\xBB\xBF", '', (string) $text ) );
	if ( $text === '' ) {
		$rep['errors'][] = 'متن خالی است.';
		return $rep;
	}

	/* 🐛 باگ ۲۶ — نسخه ۲.۵.۱
	   قبل از هر کاری مطمئن شویم جدول‌ها واقعاً وجود دارند.
	   قبلاً اگر جدول forms نبود، همهٔ insertها بی‌صدا شکست
	   می‌خوردند ولی گزارش می‌گفت «۷۸ فرم ساخته شد». */
	foreach ( [ 'forms', 'kpi' ] as $need ) {
		$tbl = pz_hr_table( $need );
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tbl ) ) !== $tbl ) {
			$rep['errors'][] = sprintf(
				'🔴 جدول %s در دیتابیس وجود ندارد. '
				. 'به صفحهٔ «راه‌اندازی» بروید و «ساخت جدول‌ها» را بزنید.',
				$tbl
			);
			return $rep;
		}
	}

	$delim = pz_hr_detect_delim( $text );
	$rep['delimiter'] = ( $delim === "\t" ) ? 'Tab' : $delim;

	$lines = array_values( array_filter(
		preg_split( '/\r\n|\r|\n/', $text ),
		function ( $l ) { return trim( $l ) !== ''; }
	) );

	if ( count( $lines ) < 2 ) {
		$rep['errors'][] = 'حداقل یک سطر عنوان و یک سطر داده لازم است.';
		return $rep;
	}

	$head = array_map( 'pz_hr_norm_head', str_getcsv( $lines[0], $delim ) );

	$cols = [
		'job'   => [ 'شغل', 'پست', 'سمت', 'عنوان شغلی' ],
		'kind'  => [ 'نوع فرم', 'نوع', 'فرم' ],
		'group' => [ 'دسته', 'گروه', 'محور' ],
		'title' => [ 'شاخص', 'عنوان', 'معیار', 'سوال', 'سؤال' ],
		'descr' => [ 'توضیح', 'نحوه سنجش', 'نحوهٔ سنجش', 'شرح' ],
		'w'     => [ 'وزن', 'ضریب' ],
		'max'   => [ 'حداکثر ستاره', 'ستاره', 'سقف' ],
		'l5'    => [ 'برچسب ۵', 'برچسب 5' ],
		'l4'    => [ 'برچسب ۴', 'برچسب 4' ],
		'l3'    => [ 'برچسب ۳', 'برچسب 3' ],
		'l2'    => [ 'برچسب ۲', 'برچسب 2' ],
		'l1'    => [ 'برچسب ۱', 'برچسب 1' ],
	];

	$idx = [];
	foreach ( $cols as $k => $names ) {
		foreach ( $names as $nm ) {
			$p = array_search( pz_hr_norm_head( $nm ), $head, true );
			if ( $p !== false ) { $idx[ $k ] = $p; break; }
		}
	}

	foreach ( [ 'job' => 'شغل', 'title' => 'شاخص' ] as $k => $fa ) {
		if ( ! isset( $idx[ $k ] ) ) {
			$rep['errors'][] = "ستون «{$fa}» پیدا نشد. سرستون‌ها: " . implode( ' | ', $head );
			return $rep;
		}
	}

	$get = function ( $c, $k ) use ( $idx ) {
		return isset( $idx[ $k ] ) ? trim( $c[ $idx[ $k ] ] ?? '' ) : '';
	};

	$forms_t = pz_hr_table( 'forms' );
	$kpi_t   = pz_hr_table( 'kpi' );

	$cache = [];   // "شغل|نوع" => form_id
	$order = [];   // form_id  => شمارندهٔ ترتیب

	for ( $i = 1; $i < count( $lines ); $i++ ) {

		$c     = str_getcsv( $lines[ $i ], $delim );
		$job   = $get( $c, 'job' );
		$title = $get( $c, 'title' );

		if ( $job === '' || $title === '' ) { $rep['skipped']++; continue; }

		$kind_raw = $get( $c, 'kind' );
		$is_self  = ( mb_strpos( $kind_raw, 'خود' ) !== false );
		$kind     = $is_self ? 'self' : 'mgr';

		$ck = $job . '|' . $kind;

		/* ---------- فرم ---------- */
		if ( ! isset( $cache[ $ck ] ) ) {

			$ftitle = $is_self
				? 'خودارزیابی — ' . $job
				: 'ارزیابی سرپرست — ' . $job;

			$found = $wpdb->get_var( $wpdb->prepare(
				"SELECT id FROM {$forms_t} WHERE title = %s LIMIT 1", $ftitle
			) );

			if ( $found ) {
				$fid = (int) $found;
				if ( $replace ) {
					$wpdb->delete( $kpi_t, [ 'form_id' => $fid ] );
				}
			} else {
				$wpdb->insert( $forms_t, [
					'title'      => mb_substr( $ftitle, 0, 160 ),
					'descr'      => $is_self ? 'فرم خودارزیابی' : 'فرم ارزیابی توسط سرپرست',
					'match_post' => mb_substr( $job, 0, 160 ),
					'is_default' => 0,
					'active'     => 1,
					'sort_order' => $is_self ? 20 : 10,
					'created_at' => current_time( 'mysql' ),
				] );
				$fid = (int) $wpdb->insert_id;

				/* 🐛 باگ ۲۶ — فقط وقتی واقعاً ذخیره شد بشمار */
				if ( ! $fid ) {
					$rep['errors'][] = sprintf(
						'ساخت فرم «%s» ناموفق: %s',
						$ftitle,
						$wpdb->last_error ?: 'خطای نامشخص دیتابیس'
					);
					$rep['skipped']++;
					continue;
				}

				$rep['forms']++;
			}

			$cache[ $ck ] = $fid;
			$order[ $fid ] = 10;
		}

		$fid = $cache[ $ck ];

		/* ---------- شاخص ---------- */
		$g = $get( $c, 'group' );
		$t = ( $g !== '' ) ? $g . ': ' . $title : $title;

		$w_raw = pz_hr_digits( $get( $c, 'w' ) );
		$w     = $w_raw !== '' ? (float) $w_raw : 1.0;
		if ( $w <= 0 )  $w = 1.0;
		if ( $w > 100 ) $w = 100.0;

		/* اگر ستون «حداکثر ستاره» نبود، از تنظیمات می‌گیریم */
		$def_m = function_exists( 'pz_hr_opt' ) ? (int) pz_hr_opt( 'max_stars' ) : 5;
		$m_raw = pz_hr_digits( $get( $c, 'max' ) );
		$m     = $m_raw !== '' ? (int) $m_raw : $def_m;
		if ( $m < 2 )  $m = 5;
		if ( $m > 10 ) $m = 10;

		$labels = [];
		foreach ( [ 5, 4, 3, 2, 1 ] as $n ) {
			$v = $get( $c, 'l' . $n );
			if ( $v !== '' ) $labels[ $n ] = $v;
		}

		/* شاخص بدون فرم بی‌معنی است */
		if ( ! $fid ) { $rep['skipped']++; continue; }

		$done = $wpdb->insert( $kpi_t, [
			'form_id'    => $fid,
			'title'      => mb_substr( $t, 0, 200 ),
			'descr'      => mb_substr( $get( $c, 'descr' ), 0, 500 ),
			'weight'     => $w,
			'max_stars'  => $m,
			'labels'     => $labels ? pz_hr_encode_labels( $labels ) : '',
			'sort_order' => $order[ $fid ],
			'active'     => 1,
		] );

		if ( $done === false ) {
			if ( count( $rep['errors'] ) < 5 ) {
				$rep['errors'][] = sprintf( 'سطر %d ذخیره نشد: %s',
					$i + 1, $wpdb->last_error ?: 'خطای نامشخص' );
			}
			$rep['skipped']++;
			continue;
		}

		$order[ $fid ] += 10;
		$rep['kpis']++;
	}

	pz_hr_log( 'import_jobs', 'forms', 0, sprintf(
		'%d فرم · %d شاخص', $rep['forms'], $rep['kpis'] ) );

	return $rep;
}

/**
 * انتخاب فرم مناسب بر اساس شغل و نوع  (نسخه ۲.۵.۰)
 *
 * جایگزین pz_hr_form_for برای وقتی که دو نوع فرم داریم.
 *
 * @param array|string $staff
 * @param string       $kind  self | manager
 * @return array|null
 */
function pz_hr_form_for_kind( $staff, $kind = 'manager' ) {
	if ( ! is_array( $staff ) ) $staff = pz_hr_staff( $staff );
	if ( ! $staff ) return null;

	global $wpdb;

	$prefix = ( $kind === 'self' )
		? 'خودارزیابی — '
		: 'ارزیابی سرپرست — ';

	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM " . pz_hr_table( 'forms' ) . "
		 WHERE active = 1 AND title = %s LIMIT 1",
		$prefix . $staff['post']
	), ARRAY_A );

	if ( $row ) return $row;

	/* تطبیق با match_post */
	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM " . pz_hr_table( 'forms' ) . "
		 WHERE active = 1 AND match_post = %s AND title LIKE %s LIMIT 1",
		$staff['post'], $wpdb->esc_like( $prefix ) . '%'
	), ARRAY_A );

	if ( $row ) return $row;

	/* آخرین راه: فرم پیش‌فرض */
	return pz_hr_form_for( $staff );
}
