<?php
/**
 * 🔍 بررسی و یکدست‌سازی خودروها — نسخه ۳.۵۸.۰
 *
 * خواستهٔ کارفرما:
 *   «الان ۱۷۰ ثبت نهایی کردن … اونایی که انتخابشون غیر از این لیست هست
 *    رو در بیار، همشون رو بکن انتخاب‌های الان … مثلاً تارا دنده‌ای یا
 *    تارا دستی یا تارا VIP همش بشه تارا دستی V1P … ولی اگر معلوم نبود
 *    دست نزن، فقط اعلام کن … هم تو لیست و هم تو سایت مقایسه بشه …
 *    دقیق با دقت انجام بده چون تعداد زیاد هست و مردم شاکی میشن.»
 *
 * سه اصل این صفحه:
 *   ۱ هیچ چیزی خودکار عوض نمی‌شود — فقط ردیف‌هایی که **شما تیک بزنید**
 *   ۲ موارد مبهم اصلاً تیک‌خور ندارند؛ فقط گزارش می‌شوند
 *   ۳ قبل از هر اصلاح، مقدار قبلیِ همان ردیف‌ها در یک پشتیبان ذخیره
 *     می‌شود و دکمهٔ «برگرداندن» همه را به حالت اول برمی‌گرداند
 *
 * ⚠️ فقط ستون «خودرو» (car_model) لمس می‌شود. هیچ فیلد دیگری از فرم
 *    خرید خودرو — رنگ · شبا · مبلغ · آدرس · مدارک · وضعیت — دست نمی‌خورد.
 *
 * @package RefahYar
 * @since   3.58.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) منو
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_menu', function () {
	/* ⚠️ نسخه ۳.۳۲.۰ — خواستهٔ کارفرما: برچسب منوها بدون ایموجی */
	add_submenu_page( 'pz-car', 'بررسی خودروها', 'بررسی خودروها',
		'manage_options', 'pz-car-audit', 'pz_car_audit_page' );
}, 27 );


/* ═══════════════════════════════════════════════════
 *  ۲) موتور تطبیق
 * ═══════════════════════════════════════════════════ */

/**
 * یکسان‌سازی متن برای مقایسه
 * (ارقام فارسی · ي/ك عربی · نیم‌فاصله · فاصله‌های اضافه · بزرگ و کوچک)
 */
function pz_car_audit_norm( $s ) {
	$s = (string) $s;
	$s = strtr( $s, [
		'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
		'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
		'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
		'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
		'ي' => 'ی', 'ك' => 'ک', 'ۀ' => 'ه', 'ة' => 'ه',
		'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا',
	] );
	$s = str_replace( [ "\xE2\x80\x8C", '‌', '—', '–', '-', '_', '(', ')', '،', ',', '.', '·' ], ' ', $s );
	$s = preg_replace( '/\s+/u', ' ', $s );
	$s = trim( (string) $s );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $s, 'UTF-8' ) : strtolower( $s );
}

/**
 * پیدا کردن گزینهٔ متناظر در فهرست فعلی سایت
 *
 * @param string $needle_words واژه‌هایی که همه باید در گزینه باشند
 * @param array  $list         فهرست فعلی (خام)
 * @param array  $not          واژه‌هایی که نباید باشند
 * @return string  نام دقیق گزینه در فهرست، یا رشتهٔ خالی
 */
function pz_car_audit_find( $needle_words, $list, $not = [] ) {
	foreach ( (array) $list as $item ) {
		$n  = pz_car_audit_norm( $item );
		$ok = true;
		foreach ( (array) $needle_words as $w ) {
			if ( mb_strpos( $n, pz_car_audit_norm( $w ) ) === false ) { $ok = false; break; }
		}
		if ( $ok ) {
			foreach ( (array) $not as $w ) {
				if ( mb_strpos( $n, pz_car_audit_norm( $w ) ) !== false ) { $ok = false; break; }
			}
		}
		if ( $ok ) return (string) $item;
	}
	return '';
}

/**
 * وضعیت یک مقدار نسبت به فهرست فعلی
 *
 * خروجی: [ status, to, why ]
 *   status = ok | fix | ambiguous | empty | nolist
 */
function pz_car_audit_match( $value, $list ) {

	$raw = trim( (string) $value );
	$n   = pz_car_audit_norm( $raw );

	if ( $n === '' ) {
		return [ 'empty', '', 'هنوز خودرویی انتخاب نکرده' ];
	}

	/* ۱ اگر مو‌به‌مو همان گزینهٔ فهرست است → سالم */
	foreach ( (array) $list as $item ) {
		if ( (string) $item === $raw ) return [ 'ok', (string) $item, '' ];
	}

	/* ۱-ب اگر «معنایش» همان است ولی نگارشش فرق دارد → اصلاح نگارشی
	 *
	 * 🔴 چرا مهم است؟ «پژو 207 دنده ای TU5P فرمان برقی» با گزینهٔ فهرست
	 * «پژو 207 دنده ای TU5P — فرمان برقی» یکی است، ولی چون متنشان
	 * مو‌به‌مو یکی نیست، در گزارش و اکسل دو نام جدا دیده می‌شوند.
	 * پس پیشنهاد می‌دهیم متن دقیقاً همان گزینهٔ فهرست شود. */
	foreach ( (array) $list as $item ) {
		if ( pz_car_audit_norm( $item ) === $n ) {
			return [ 'fix', (string) $item, 'همان مدل است — فقط نگارش یکدست می‌شود' ];
		}
	}

	/* ۲ قاعده‌های خانوادگی — هر خانواده فقط یک مدل دارد */
	$fam = [
		/* تارا: تارا دنده / تارا دستی / تارا VIP → همان یک مدل */
		[ 'has' => [ 'تارا' ], 'find' => [ 'تارا' ], 'why' => 'همهٔ تاراها یک مدل‌اند' ],
		[ 'has' => [ 'سورن' ], 'find' => [ 'سورن' ], 'why' => 'سورن پلاس' ],
		[ 'has' => [ 'رانا' ], 'find' => [ 'رانا' ], 'why' => 'رانا پلاس TU5P' ],
		[ 'has' => [ 'دنا', 'توربو' ], 'find' => [ 'دنا', 'توربو' ], 'why' => 'دنا پلاس توربو' ],
	];
	foreach ( $fam as $f ) {
		$all = true;
		foreach ( $f['has'] as $w ) {
			if ( mb_strpos( $n, pz_car_audit_norm( $w ) ) === false ) { $all = false; break; }
		}
		if ( ! $all ) continue;
		$hit = pz_car_audit_find( $f['find'], $list );
		return $hit ? [ 'fix', $hit, $f['why'] ]
		            : [ 'nolist', '', 'در فهرست فعلی سایت گزینهٔ متناظر نیست' ];
	}

	/* ۳ دنا پلاس دنده‌ای EF7P — نوع رینگ تعیین‌کننده است */
	if ( mb_strpos( $n, 'دنا' ) !== false && mb_strpos( $n, 'ef7p' ) !== false ) {

		$alum = ( mb_strpos( $n, 'الومین' ) !== false || mb_strpos( $n, 'الومن' ) !== false );
		$stel = ( mb_strpos( $n, 'فولاد' ) !== false );

		if ( $alum && ! $stel ) {
			$hit = pz_car_audit_find( [ 'دنا', 'ef7p', 'الومین' ], $list );
			if ( ! $hit ) $hit = pz_car_audit_find( [ 'دنا', 'ef7p', 'الومن' ], $list );
			return $hit ? [ 'fix', $hit, 'رینگ آلومینیومی' ]
			            : [ 'nolist', '', 'گزینهٔ رینگ آلومینیومی در فهرست نیست' ];
		}
		if ( $stel && ! $alum ) {
			$hit = pz_car_audit_find( [ 'دنا', 'ef7p', 'فولاد' ], $list );
			return $hit ? [ 'fix', $hit, 'رینگ فولادی' ]
			            : [ 'nolist', '', 'گزینهٔ رینگ فولادی در فهرست نیست' ];
		}
		return [ 'ambiguous', '', '🔴 دنا EF7P است ولی نوع رینگ (آلومینیومی/فولادی) معلوم نیست' ];
	}

	/* ۴ پژو ۲۰۷ — نوع فرمان تعیین‌کننده است */
	if ( mb_strpos( $n, '207' ) !== false ) {

		$hyd = ( mb_strpos( $n, 'هیدرولیک' ) !== false );
		$ele = ( mb_strpos( $n, 'برقی' ) !== false );

		if ( $ele && ! $hyd ) {
			$hit = pz_car_audit_find( [ '207', 'برقی' ], $list );
			return $hit ? [ 'fix', $hit, 'فرمان برقی' ]
			            : [ 'nolist', '', 'گزینهٔ ۲۰۷ فرمان برقی در فهرست نیست' ];
		}
		if ( $hyd && ! $ele ) {
			$hit = pz_car_audit_find( [ '207', 'هیدرولیک' ], $list );
			return $hit ? [ 'fix', $hit, 'فرمان هیدرولیک' ]
			            : [ 'nolist', '', 'گزینهٔ ۲۰۷ فرمان هیدرولیک در فهرست نیست' ];
		}
		return [ 'ambiguous', '', '🔴 پژو ۲۰۷ است ولی نوع فرمان (هیدرولیک/برقی) معلوم نیست' ];
	}

	return [ 'ambiguous', '', '🔴 نام ناشناخته — با هیچ مدلی جور درنمی‌آید' ];
}


/* ═══════════════════════════════════════════════════
 *  ۳) خواندن دادهٔ سایت
 * ═══════════════════════════════════════════════════ */

/**
 * 🔎 تشخیص جداکنندهٔ فایل — نسخه ۳.۶۱.۰
 *
 * چرا لازم شد؟ کارفرما فایل «لیست اقدام بارگذاری» (نسخهٔ قدیمی) را فرستاد
 * که ستون‌هایش با نویسهٔ نامرئی ESC (0x1B) جدا شده بود، نه کاما.
 * چنین فایلی در هیچ برنامه‌ای درست باز نمی‌شود و ابزار هم همه‌چیز را
 * یک ستون می‌دید. حالا خودش جداکننده را پیدا می‌کند.
 *
 * @param string $line خط سرستون
 * @return string یک نویسه
 */
function pz_car_audit_detect_delim( $line ) {

	$cands = [ ',', ';', "\t", '|', "\x1b" ];
	$best  = ',';
	$max   = 0;

	foreach ( $cands as $d ) {
		$n = substr_count( $line, $d );
		if ( $n > $max ) { $max = $n; $best = $d; }
	}

	return $best;
}


/**
 * 🗂 ستون‌هایی که ابزار می‌تواند در فایل شما بشناسد — نسخه ۳.۶۰.۰
 *
 * خواستهٔ کارفرما: «این دوتا رو هم یه‌جوری درست کن من بتونم بذارم برای مقایسه»
 * (فایل‌های «آمادهٔ افراد مجاز» ستون خودرو ندارند؛ پس ابزار باید هر ستونی را
 *  که در فایل هست مقایسه کند، نه فقط خودرو.)
 *
 * @return array کلید داخلی => [ برچسب, نام‌های ممکن در سرستون فایل ]
 */
function pz_car_audit_file_cols() {
	return [
		'nid'        => [ 'کد ملی',        [ 'codm', 'nid', 'کد ملی', 'کدملی' ] ],
		'first_name' => [ 'نام',            [ 'name', 'first_name', 'نام' ] ],
		'last_name'  => [ 'نام خانوادگی',   [ 'lname', 'last_name', 'family', 'نام خانوادگی' ] ],
		'mobile'     => [ 'موبایل',         [ 'tell', 'mobile', 'موبایل', 'شماره همراه', 'همراه' ] ],
		'emp_code'   => [ 'کد پرسنلی',      [ 'emp_code', 'کد پرسنلی', 'پرسنلی' ] ],
		'unit'       => [ 'محل خدمت',       [ 'city', 'unit', 'محل خدمت', 'استان' ] ],
		'region'     => [ 'شهرستان',        [ 'scity', 'region', 'شهرستان', 'منطقه' ] ],
		'car_model'  => [ 'خودرو',          [ 'car', 'car_model', 'خودرو', 'نوع خودرو' ] ],
		'car_color'  => [ 'رنگ',            [ 'color', 'car_color', 'رنگ' ] ],
		'sheba'      => [ 'شبا',            [ 'shsh', 'sheba', 'شبا' ] ],
	];
}

/**
 * مقایسهٔ یک ردیف سایت با ردیف همان نفر در فایل
 *
 * @return array [ [ label, site, file ], ... ]  فقط موارد متفاوت
 */
function pz_car_audit_diff_fields( $reg, $frow ) {

	if ( ! is_array( $frow ) ) return [];

	$out  = [];
	$cols = pz_car_audit_file_cols();

	foreach ( $frow as $key => $fval ) {

		if ( $key === 'nid' || ! isset( $cols[ $key ] ) ) continue;

		$fval = trim( (string) $fval );
		if ( $fval === '' ) continue;              /* فایل خالی = چیزی نمی‌گوید */

		$sval = trim( (string) ( $reg->$key ?? '' ) );

		/* خودرو ستون جداگانهٔ خودش را دارد */
		if ( $key === 'car_model' ) continue;

		if ( pz_car_audit_norm( $sval ) === pz_car_audit_norm( $fval ) ) continue;

		$out[] = [
			'label' => $cols[ $key ][0],
			'site'  => $sval !== '' ? $sval : '—',
			'file'  => $fval,
		];
	}

	return $out;
}


/**
 * همهٔ ثبت‌نام‌ها با نام و وضعیت
 */
function pz_car_audit_rows() {

	global $wpdb;

	if ( ! pz_car_table_exists( 'reg' ) ) return [];

	$tr = pz_car_table( 'reg' );
	$tp = pz_car_table( 'person' );

	$rows = (array) $wpdb->get_results(
		"SELECT r.id, r.nid, r.first_name, r.last_name, r.mobile, r.unit, r.region,
		        r.car_model, r.car_color, r.sheba, r.status,
		        p.first_name AS p_first, p.last_name AS p_last, p.mobile AS p_mobile,
		        p.unit AS p_unit, p.region AS p_region, p.emp_code AS p_emp
		 FROM {$tr} r
		 LEFT JOIN {$tp} p ON p.nid = r.nid
		 ORDER BY r.id ASC"
	);

	/* اگر ردیف ثبت‌نام خالی است، مقدار فهرست افراد مجاز جایش می‌نشیند —
	   همان کاری که خود سایت هنگام نمایش می‌کند (۳.۶۰.۰) */
	foreach ( $rows as $r ) {
		if ( trim( (string) $r->first_name ) === '' ) $r->first_name = (string) $r->p_first;
		if ( trim( (string) $r->last_name )  === '' ) $r->last_name  = (string) $r->p_last;
		if ( trim( (string) $r->mobile )     === '' ) $r->mobile     = (string) $r->p_mobile;
		if ( trim( (string) $r->unit )       === '' ) $r->unit       = (string) $r->p_unit;
		if ( trim( (string) $r->region )     === '' ) $r->region     = (string) $r->p_region;
		$r->emp_code = (string) ( $r->p_emp ?? '' );

		$nm = trim( (string) $r->first_name . ' ' . (string) $r->last_name );
		$r->_name = $nm !== '' ? $nm : '—';
	}

	return $rows;
}

/**
 * خواندن فایل کارفرما (اختیاری) → [ کد ملی => خودرو ]
 *
 * ستون‌ها خودکار پیدا می‌شوند: کد ملی (codm/nid/کد ملی) و خودرو (car/خودرو)
 */
function pz_car_audit_read_file( $key = 'pz_car_audit_file' ) {

	$out = [ 'map' => [], 'cars' => [], 'cols' => [], 'has_car' => false,
	         'error' => '', 'rows' => 0 ];

	$f = $_FILES[ $key ] ?? null;
	if ( ! $f || empty( $f['name'] ) ) return $out;

	if ( (int) ( $f['error'] ?? 1 ) !== UPLOAD_ERR_OK ) {
		$out['error'] = 'فایل درست بارگذاری نشد. دوباره تلاش کنید.';
		return $out;
	}

	$path    = (string) ( $f['tmp_name'] ?? '' );
	$trusted = defined( 'PZ_CAR_AUDIT_TEST' ) ? true : is_uploaded_file( $path );
	if ( ! $path || ! $trusted ) {
		$out['error'] = 'فایل معتبر نیست.';
		return $out;
	}

	$raw = @file_get_contents( $path );
	if ( $raw === false || $raw === '' ) {
		$out['error'] = 'فایل خالی بود.';
		return $out;
	}

	if ( strncmp( $raw, "\xEF\xBB\xBF", 3 ) === 0 ) $raw = substr( $raw, 3 );
	if ( ! mb_check_encoding( $raw, 'UTF-8' ) ) {
		$conv = @iconv( 'windows-1256', 'UTF-8//IGNORE', $raw );
		if ( $conv !== false ) $raw = $conv;
	}
	$raw = str_replace( [ "\r\n", "\r" ], "\n", $raw );

	/* 🔎 ۳.۶۱.۰ — جداکننده را از خط اول پیدا کن (کاما · ; · تب · | · ESC) */
	$first = strtok( $raw, "\n" );
	$delim = pz_car_audit_detect_delim( (string) $first );

	$fh = fopen( 'php://temp', 'r+' );
	fwrite( $fh, $raw );
	rewind( $fh );

	$head = fgetcsv( $fh, 0, $delim );
	if ( ! $head ) { fclose( $fh ); $out['error'] = 'سرستون فایل خوانده نشد.'; return $out; }

	/* 🗂 نسخه ۳.۶۰.۰ — هر ستونی که بشناسیم برداشته می‌شود، نه فقط خودرو */
	$cols  = pz_car_audit_file_cols();
	$index = [];

	/* دو مرحله: اول برابری دقیق، بعد شامل‌بودن —
	   وگرنه سرستونِ به‌هم‌چسبیده همهٔ کلیدها را به ستون ۰ می‌بندد (۳.۶۱.۰) */
	foreach ( [ 'exact', 'loose' ] as $pass ) {
		foreach ( $head as $i => $h ) {
			$hn = pz_car_audit_norm( $h );
			if ( $hn === '' ) continue;
			if ( in_array( $i, $index, true ) ) continue;   /* هر ستون فقط یک بار */
			foreach ( $cols as $key => $cfg ) {
				if ( isset( $index[ $key ] ) ) continue;
				foreach ( $cfg[1] as $alias ) {
					$an  = pz_car_audit_norm( $alias );
					$hit = ( $pass === 'exact' ) ? ( $hn === $an ) : ( mb_strpos( $hn, $an ) !== false );
					if ( $hit ) { $index[ $key ] = $i; break 2; }
				}
			}
		}
	}

	/* 🛡 نگهبان: اگر همهٔ ستون‌ها روی یک خانه افتادند، یعنی فایل درست
	   ستون‌بندی نشده — بهتر است صادقانه بگوییم تا دادهٔ بی‌معنی نشان دهیم */
	if ( count( $index ) > 1 && count( array_unique( $index ) ) < count( $index ) ) {
		fclose( $fh );
		$out['error'] = 'ستون‌های این فایل درست از هم جدا نشده‌اند. '
			. 'آن را در اکسل باز کنید و با «ذخیره به‌صورت CSV UTF-8» دوباره ذخیره کنید.';
		return $out;
	}

	if ( ! isset( $index['nid'] ) ) {
		fclose( $fh );
		$out['error'] = 'در فایل، ستون «کد ملی» پیدا نشد. '
			. 'سرستون‌های پیداشده: ' . implode( ' · ', array_map( 'strval', $head ) );
		return $out;
	}

	$known = array_keys( $index );
	$known = array_values( array_diff( $known, [ 'nid' ] ) );

	if ( ! $known ) {
		fclose( $fh );
		$out['error'] = 'در فایل جز کد ملی، ستون قابل مقایسه‌ای پیدا نشد — '
			. 'احتمالاً ستون‌ها درست از هم جدا نشده‌اند. '
			. 'فایل را در اکسل باز کنید و با «ذخیره به‌صورت CSV UTF-8» دوباره ذخیره کنید.';
		return $out;
	}

	while ( ( $r = fgetcsv( $fh, 0, $delim ) ) !== false ) {

		$nid = preg_replace( '/\D/', '', pz_car_fa_digits( $r[ $index['nid'] ] ?? '' ) );
		if ( strlen( $nid ) < 8 ) continue;
		$nid = str_pad( $nid, 10, '0', STR_PAD_LEFT );

		$item = [];
		foreach ( $index as $key => $i ) {
			if ( $key === 'nid' ) continue;
			$item[ $key ] = trim( (string) ( $r[ $i ] ?? '' ) );
		}

		$out['map'][ $nid ]  = $item;
		$out['cars'][ $nid ] = $item['car_model'] ?? '';
		$out['rows']++;
	}

	$out['cols']    = $known;
	$out['has_car'] = in_array( 'car_model', $known, true );

	fclose( $fh );

	return $out;
}


/* ═══════════════════════════════════════════════════
 *  ۴) اعمال اصلاح‌ها + برگرداندن
 * ═══════════════════════════════════════════════════ */

define( 'PZ_CAR_AUDIT_BACKUP', 'pz_car_audit_backup' );

/**
 * اصلاح فقط ردیف‌های تیک‌خورده
 *
 * @param array $pairs [ reg_id => مقدار تازه ]
 * @return array [ done, skipped, msg ]
 */
function pz_car_audit_apply( $pairs ) {

	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();

	global $wpdb;

	if ( ! $pairs ) return [ 0, 0, 'هیچ ردیفی تیک نخورده بود.' ];

	$tr     = pz_car_table( 'reg' );
	$list   = pz_car_models();
	$done   = 0;
	$skip   = 0;
	$backup = [];

	foreach ( $pairs as $rid => $to ) {

		$rid = (int) $rid;
		$to  = trim( (string) $to );
		if ( ! $rid || $to === '' ) { $skip++; continue; }

		/* 🛡 مقدار تازه حتماً باید یکی از گزینه‌های فهرست فعلی باشد */
		$valid = false;
		foreach ( (array) $list as $item ) {
			if ( (string) $item === $to ) { $valid = true; break; }
		}
		if ( ! $valid ) { $skip++; continue; }

		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tr} WHERE id = %d", $rid ) );
		if ( ! $row ) { $skip++; continue; }
		if ( (string) $row->car_model === $to ) { $skip++; continue; }

		$backup[] = [
			'id'  => $rid,
			'nid' => (string) $row->nid,
			'old' => (string) $row->car_model,
			'new' => $to,
		];

		$wpdb->update( $tr, [ 'car_model' => $to ], [ 'id' => $rid ], [ '%s' ], [ '%d' ] );

		if ( function_exists( 'pz_car_log' ) ) {
			pz_car_log( 'car_fix',
				'یکدست‌سازی خودرو: «' . $row->car_model . '» → «' . $to . '»',
				(string) $row->nid );
		}

		$done++;
	}

	if ( $backup ) {
		update_option( PZ_CAR_AUDIT_BACKUP, [
			'time'  => current_time( 'mysql' ),
			'user'  => wp_get_current_user()->user_login ?? '',
			'items' => $backup,
		], false );
	}

	$msg = sprintf( '✅ %s ردیف اصلاح شد.', pz_car_fa_num( $done ) );
	if ( $skip ) $msg .= sprintf( ' (%s ردیف نیازی نداشت یا نامعتبر بود.)', pz_car_fa_num( $skip ) );
	if ( $done ) $msg .= ' برای بازگرداندن، دکمهٔ «برگرداندن آخرین اصلاح» را بزنید.';

	return [ $done, $skip, $msg ];
}

/**
 * برگرداندن آخرین اصلاح — مو‌به‌مو
 */
function pz_car_audit_undo() {

	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();

	global $wpdb;

	$bk = get_option( PZ_CAR_AUDIT_BACKUP, [] );
	if ( empty( $bk['items'] ) || ! is_array( $bk['items'] ) ) {
		return 'پشتیبانی برای بازگرداندن وجود ندارد.';
	}

	$tr = pz_car_table( 'reg' );
	$n  = 0;

	foreach ( $bk['items'] as $it ) {
		$rid = (int) ( $it['id'] ?? 0 );
		if ( ! $rid ) continue;
		$wpdb->update( $tr, [ 'car_model' => (string) ( $it['old'] ?? '' ) ],
			[ 'id' => $rid ], [ '%s' ], [ '%d' ] );
		if ( function_exists( 'pz_car_log' ) ) {
			pz_car_log( 'car_undo', 'بازگرداندن خودرو به «' . ( $it['old'] ?? '' ) . '»',
				(string) ( $it['nid'] ?? '' ) );
		}
		$n++;
	}

	delete_option( PZ_CAR_AUDIT_BACKUP );

	return sprintf( '↩️ %s ردیف به مقدار قبلی برگشت.', pz_car_fa_num( $n ) );
}


/* ═══════════════════════════════════════════════════
 *  ۵) صفحه
 * ═══════════════════════════════════════════════════ */

function pz_car_audit_page() {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	$msg  = '';
	$file = [ 'map' => [], 'error' => '', 'rows' => 0 ];

	/* ── اقدام‌ها ── */
	if ( ! empty( $_POST['pz_car_audit_act'] ) ) {

		check_admin_referer( 'pz_car_audit' );
		$act = sanitize_key( $_POST['pz_car_audit_act'] );

		if ( $act === 'apply' ) {
			$fix   = (array) ( $_POST['fix'] ?? [] );
			$pairs = [];
			foreach ( $fix as $rid => $to ) {
				$pairs[ (int) $rid ] = sanitize_text_field( wp_unslash( $to ) );
			}
			list( , , $msg ) = pz_car_audit_apply( $pairs );
		}

		if ( $act === 'undo' ) {
			$msg = pz_car_audit_undo();
		}

		if ( $act === 'compare' ) {
			$file = pz_car_audit_read_file();
			if ( $file['error'] ) {
				$msg = '⚠️ ' . $file['error'];
			} else {
				$msg = sprintf( '📄 فایل خوانده شد: %s ردیف.', pz_car_fa_num( $file['rows'] ) );
			}
		}
	}

	$list = pz_car_models();
	$rows = pz_car_audit_rows();

	/* ── تحلیل ── */
	$stat   = [ 'ok' => 0, 'fix' => 0, 'ambiguous' => 0, 'empty' => 0, 'nolist' => 0 ];
	$diff   = 0;   /* اختلاف خودرو */
	$diff_f = 0;   /* اختلاف بقیهٔ اطلاعات */
	$items = [];

	foreach ( $rows as $r ) {

		list( $st, $to, $why ) = pz_car_audit_match( $r->car_model, $list );
		$stat[ $st ] = ( $stat[ $st ] ?? 0 ) + 1;

		$frow    = $file['map'][ $r->nid ] ?? null;
		$fileval = is_array( $frow ) ? ( $frow['car_model'] ?? null ) : null;

		$mism = ( $fileval !== null && $fileval !== ''
			&& pz_car_audit_norm( $fileval ) !== pz_car_audit_norm( $r->car_model ) );
		if ( $mism ) $diff++;

		/* 🆚 نسخه ۳.۶۰.۰ — اختلاف بقیهٔ فیلدها (نام · موبایل · محل خدمت · …) */
		$fdiff = pz_car_audit_diff_fields( $r, $frow );
		if ( $fdiff ) $diff_f++;

		$items[] = [
			'r' => $r, 'st' => $st, 'to' => $to, 'why' => $why,
			'file' => $fileval, 'mism' => $mism, 'fdiff' => $fdiff,
		];
	}

	$back = get_option( PZ_CAR_AUDIT_BACKUP, [] );
	?>
	<div class="wrap pz-car-wrap" dir="rtl">
		<h1>🔍 بررسی و یکدست‌سازی خودروها</h1>

		<?php if ( $msg ) : ?>
			<div class="notice notice-info is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
		<?php endif; ?>

		<?php if ( ! $list ) : ?>
			<div class="notice notice-error"><p><b>فهرست خودروها خالی است.</b>
				اول در <a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-car-settings' ) ); ?>">خودرو ← تنظیمات</a>
				فهرست را وارد کنید.</p></div>
		<?php endif; ?>

		<div class="pz-car-cards">
			<div class="pz-car-card"><b><?php echo esc_html( pz_car_fa_num( count( $rows ) ) ); ?></b><span>کل ثبت‌نام‌ها</span></div>
			<div class="pz-car-card"><b style="color:#1a7f37"><?php echo esc_html( pz_car_fa_num( $stat['ok'] ) ); ?></b><span>دقیقاً مطابق فهرست</span></div>
			<div class="pz-car-card"><b style="color:#bf8700"><?php echo esc_html( pz_car_fa_num( $stat['fix'] ) ); ?></b><span>قابل اصلاح (مطمئن)</span></div>
			<div class="pz-car-card"><b style="color:#b32d2e"><?php echo esc_html( pz_car_fa_num( $stat['ambiguous'] + $stat['nolist'] ) ); ?></b><span>مبهم — دست نمی‌خورد</span></div>
			<div class="pz-car-card"><b style="color:#646970"><?php echo esc_html( pz_car_fa_num( $stat['empty'] ) ); ?></b><span>بدون خودرو</span></div>
		</div>

		<?php /* ───── مقایسه با فایل کارفرما ───── */ ?>
		<div class="pz-car-panel">
			<form method="post" enctype="multipart/form-data">
				<?php wp_nonce_field( 'pz_car_audit' ); ?>
				<input type="hidden" name="pz_car_audit_act" value="compare">
				<p><b>📄 مقایسه با فایل خودتان (اختیاری):</b>
					هر فایل CSV که ستون <b>کد ملی</b> داشته باشد کار می‌کند — ابزار خودش می‌فهمد چه ستون‌هایی دارید
					و همان‌ها را با سایت مقایسه می‌کند.</p>
				<p class="description">ستون‌های شناخته‌شده:
					کد ملی · نام · نام خانوادگی · موبایل · کد پرسنلی · محل خدمت · شهرستان · خودرو · رنگ · شبا.
					پس هم «لیست اقدام بارگذاری» و هم «آمادهٔ افراد مجاز» هر دو قابل استفاده‌اند.</p>
				<input type="file" name="pz_car_audit_file" accept=".csv,text/csv">
				<button class="button">مقایسه کن</button>
				<?php if ( $file['rows'] ) : ?>
					<p style="margin-top:10px">
						📄 ستون‌های خوانده‌شده از فایل شما:
						<b><?php
							$lbls = [];
							foreach ( (array) ( $file['cols'] ?? [] ) as $ck ) {
								$lbls[] = pz_car_audit_file_cols()[ $ck ][0] ?? $ck;
							}
							echo esc_html( implode( ' · ', $lbls ) );
						?></b><br>
						<?php if ( $file['has_car'] ) : ?>
							اختلاف <b>خودرو</b> با سایت:
							<b style="color:#b32d2e"><?php echo esc_html( pz_car_fa_num( $diff ) ); ?></b> نفر ·
						<?php endif; ?>
						اختلاف <b>بقیهٔ اطلاعات</b> با سایت:
						<b style="color:#b32d2e"><?php echo esc_html( pz_car_fa_num( $diff_f ) ); ?></b> نفر
					</p>
				<?php endif; ?>
			</form>
		</div>

		<?php /* ───── جدول نفر‌به‌نفر ───── */ ?>
		<form method="post" onsubmit="return confirm('فقط ردیف‌های تیک‌خورده اصلاح می‌شوند.\nپشتیبان گرفته می‌شود و قابل برگرداندن است.\n\nادامه؟')">
			<?php wp_nonce_field( 'pz_car_audit' ); ?>
			<input type="hidden" name="pz_car_audit_act" value="apply">

			<p>
				<button type="submit" class="button button-primary">💾 اصلاح ردیف‌های تیک‌خورده</button>
				<button type="button" class="button" onclick="pzAuditAll(true)">تیک همهٔ «قابل اصلاح»</button>
				<button type="button" class="button" onclick="pzAuditAll(false)">برداشتن همهٔ تیک‌ها</button>
				<label style="margin-inline-start:14px">
					<input type="checkbox" id="pzOnlyDiff" onchange="pzAuditFilter()">
					فقط موارد متفاوت را نشان بده
				</label>
			</p>

			<?php /* 🆚 نسخه ۳.۵۹.۰ — خواستهٔ کارفرما:
			        «اون قسمتی که متفاوته رو کنار هم بزار، برای هرکدوم هم
			         دکمهٔ ویرایش بزار و مشخص باشه کدوم برای سایته کدوم لیست» */ ?>
			<table class="widefat striped pz-audit-tbl">
				<thead><tr>
					<th style="width:34px">✔</th>
					<th>نام و کد ملی</th>
					<th>وضعیت</th>
					<th class="pz-col-site">🖥 در سایت<br><small>مقدار فعلی دیتابیس</small></th>
					<th class="pz-col-file">📄 در لیست شما<br><small>فایل CSV</small></th>
					<th class="pz-col-new">✅ پیشنهاد فهرست</th>
					<?php if ( $file['rows'] ) : ?>
						<th class="pz-col-diff">🆚 اختلاف بقیهٔ اطلاعات<br><small>سایت ≠ لیست شما</small></th>
					<?php endif; ?>
					<th>کارها</th>
				</tr></thead>
				<tbody>
				<?php foreach ( $items as $it ) :
					$r   = $it['r'];
					$can = ( $it['st'] === 'fix' );
					$cls = 'pz-st-' . $it['st'] . ( $it['mism'] ? ' pz-mism' : '' )
						. ( $it['fdiff'] ? ' pz-fdiff' : '' );
					?>
					<tr class="<?php echo esc_attr( $cls ); ?>">
						<td><?php if ( $can ) : ?>
							<input type="checkbox" class="pz-audit-cb"
							       name="fix[<?php echo (int) $r->id; ?>]"
							       value="<?php echo esc_attr( $it['to'] ); ?>">
						<?php endif; ?></td>

						<td class="pz-who">
							<b><?php echo esc_html( $r->_name ); ?></b>
							<span dir="ltr"><?php echo esc_html( $r->nid ); ?></span>
						</td>

						<td><?php echo esc_html( $r->status === 'done' ? 'ثبت نهایی' : 'در حال تکمیل' ); ?></td>

						<td class="pz-col-site"><?php
							echo esc_html( $r->car_model !== '' ? $r->car_model : '—' ); ?></td>

						<td class="pz-col-file"><?php
							if ( ! $file['rows'] ) {
								echo '<span class="pz-dim">فایلی نداده‌اید</span>';
							} elseif ( $it['file'] === null ) {
								echo '<span class="pz-dim">در فایل نیست</span>';
							} elseif ( $it['file'] === '' ) {
								echo '<span class="pz-dim">خالی</span>';
							} else {
								echo esc_html( $it['file'] );
								if ( $it['mism'] ) echo ' <b class="pz-bad">≠</b>';
							}
						?></td>

						<td class="pz-col-new"><?php
							echo $it['to'] !== '' ? esc_html( $it['to'] )
								: '<span class="pz-bad">' . esc_html( $it['why'] ) . '</span>'; ?></td>

						<?php if ( $file['rows'] ) : ?>
							<td class="pz-col-diff"><?php
								if ( ! $it['fdiff'] ) {
									echo '<span class="pz-dim">—</span>';
								} else {
									foreach ( $it['fdiff'] as $d ) {
										printf(
											'<div class="pz-fd"><b>%s</b> <span class="pz-s">%s</span> ≠ <span class="pz-f">%s</span></div>',
											esc_html( $d['label'] ), esc_html( $d['site'] ), esc_html( $d['file'] )
										);
									}
								}
							?></td>
						<?php endif; ?>

						<td style="white-space:nowrap">
							<?php $edit_url = function_exists( 'pz_car_edit_admin_url' )
								? pz_car_edit_admin_url( (int) $r->id )
								: admin_url( 'admin.php?page=pz-car-edit&id=' . (int) $r->id ); ?>
							<a class="button button-small"
							   href="<?php echo esc_url( $edit_url ); ?>">✏️ ویرایش</a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<style>
			.pz-audit-tbl th small{font-weight:400;opacity:.7}
			.pz-audit-tbl .pz-col-site{background:#eef6ff}
			.pz-audit-tbl .pz-col-file{background:#fff8e5}
			.pz-audit-tbl .pz-col-new{background:#eefaf0}
			.pz-audit-tbl tr.pz-st-ambiguous .pz-col-new,
			.pz-audit-tbl tr.pz-st-nolist .pz-col-new{background:#fdeaea}
			.pz-audit-tbl tr.pz-mism{outline:2px solid #f0b429;outline-offset:-2px}
			.pz-audit-tbl tr.pz-fdiff .pz-who b{color:#7c3aed}
			.pz-audit-tbl .pz-who span{display:block;font-family:monospace;font-size:11.5px;opacity:.7}
			.pz-audit-tbl .pz-dim{opacity:.55}
			.pz-audit-tbl .pz-bad{color:#b32d2e}
			.pz-audit-tbl .pz-col-diff{background:#faf5ff;text-align:right;font-size:12px}
			.pz-audit-tbl .pz-fd{margin:2px 0}
			.pz-audit-tbl .pz-fd .pz-s{color:#1d4ed8}
			.pz-audit-tbl .pz-fd .pz-f{color:#b45309;font-weight:700}
			</style>

			<p><button type="submit" class="button button-primary">💾 اصلاح ردیف‌های تیک‌خورده</button></p>
		</form>

		<?php /* ───── برگرداندن ───── */ ?>
		<?php if ( ! empty( $back['items'] ) ) : ?>
			<div class="pz-car-panel" style="border-color:#b32d2e">
				<form method="post" onsubmit="return confirm('همهٔ اصلاح‌های آخرین بار به مقدار قبلی برمی‌گردند. ادامه؟')">
					<?php wp_nonce_field( 'pz_car_audit' ); ?>
					<input type="hidden" name="pz_car_audit_act" value="undo">
					<p><b>↩️ آخرین اصلاح:</b>
						<?php echo esc_html( pz_car_fa_num( count( $back['items'] ) ) ); ?> ردیف ·
						<?php echo esc_html( $back['time'] ?? '' ); ?>
						<?php if ( ! empty( $back['user'] ) ) : ?>
							· توسط <?php echo esc_html( $back['user'] ); ?>
						<?php endif; ?>
					</p>
					<button class="button">برگرداندن آخرین اصلاح</button>
				</form>
			</div>
		<?php endif; ?>

		<div class="pz-car-panel">
			<p><b>فهرست فعلی سایت (<?php echo esc_html( pz_car_fa_num( count( $list ) ) ); ?> گزینه):</b></p>
			<ol style="margin:6px 22px">
				<?php foreach ( $list as $m ) : ?><li><?php echo esc_html( $m ); ?></li><?php endforeach; ?>
			</ol>
		</div>
	</div>

	<script>
	function pzAuditAll( on ) {
		document.querySelectorAll( '.pz-audit-cb' ).forEach( function ( c ) { c.checked = !! on; } );
	}
	/* فقط ردیف‌هایی که با فهرست یا با فایل فرق دارند */
	function pzAuditFilter() {
		var only = document.getElementById( 'pzOnlyDiff' ).checked;
		document.querySelectorAll( '.pz-audit-tbl tbody tr' ).forEach( function ( tr ) {
			var same = tr.classList.contains( 'pz-st-ok' )
				&& ! tr.classList.contains( 'pz-mism' )
				&& ! tr.classList.contains( 'pz-fdiff' );
			tr.style.display = ( only && same ) ? 'none' : '';
		} );
	}
	</script>

	<?php pz_car_admin_css(); ?>
	<style>
	.pz-car-panel{background:#fff;border:1px solid #dcdcde;border-radius:11px;padding:16px 18px;margin:12px 0}
	</style>
	<?php
}
