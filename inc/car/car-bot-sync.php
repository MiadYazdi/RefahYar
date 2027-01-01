<?php
/**
 * 🏛️ استان‌ها و شهرستان‌ها از دیتابیس ربات — ۶.۱۸.۷.۱۲
 *
 * خواستهٔ کارفرما (۴ دسامبر، با اسکرین از صفحهٔ نظرسنجی اماکن):
 * «اینجا فقط استان از ربات گرفته می‌شود؛ برای استان و شهرِ سامانه هم همین کار را بکن».
 *
 * این فایل همان الگوی fac-core را برای فهرست‌های ماژول پرونده (units و regions)
 * پیاده می‌کند:
 *   · جدول استان: تنظیمات fac (pz_fac_src_prov) وگرنه پیش‌فرض PZ_FAC_SRC_PROV
 *   · جدول شهر: از تنظیماتِ اختیاری pz_car_src_cities؛ اگر خالی بود، در همان
 *     schema به‌صورت خودکار پیدا می‌شود: جدولی با ستون‌های name + province_id
 *     که city_id ندارد (پس hotels — که city_id دارد — هرگز انتخاب نمی‌شود)
 *   · 🔴 از دیتابیس ربات فقط SELECT — هیچ نوشتنی در آن انجام نمی‌شود
 *   · نتیجه با فهرست فعلی ادمین یکی (union) و یکپارچه می‌شود؛ چیزی از
 *     کارفرما حذف نمی‌شود؛ سپس پویشِ ادغام تکراری‌ها اجرا می‌شود تا داده‌های
 *     ذخیره‌شده هم به شکلِ رسمی ربات درآیند.
 *
 * دکمهٔ اجرا در همان صفحهٔ «نظرسنجی اماکن» است (زیر دکمهٔ خودِ fac).
 *
 * @package RefahYar
 * @since   6.18.7.12
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** نام جدول استانِ ربات، با همان قاعدهٔ ایمنی fac */
function pz_car_bot_prov_src() {
	$name = trim( (string) get_option( 'pz_fac_src_prov', defined( 'PZ_FAC_SRC_PROV' ) ? PZ_FAC_SRC_PROV : 'refahyar_demo.provinces' ) );
	if ( ! preg_match( '/^[A-Za-z0-9_]+(\.[A-Za-z0-9_]+)?$/', $name ) ) {
		return '';
	}
	$parts = explode( '.', $name );
	return '`' . implode( '`.`', $parts ) . '`';
}

/**
 * کشف جدول شهرها — 6.18.7.16: منعطف و امتیازی
 *   · نام دستی: pz_fac_src_cities (همان فرم تنظیمات fac، با همان اعتبارسنجی)
 *   · ستون نام: name|title|fa_name|city_name   · ستون استان: province_id|state_id|ostan_id|province
 *   · hotels با جریمهٔ نام/ستون حذف می‌شود؛ اگر جدول شهرِ استاندارد نبود،
 *     هر جدول دیگری با این ستون‌ها پذیرفته می‌شود (ربات‌های مختلف، نام‌های مختلف)
 * @return array|false  [src, name, fk]
 */
function pz_car_bot_cities_all( $force = false ) {
	global $wpdb;
	/* 6.18.7.18 — بدون کشِ استاتیک: کش باعث شد بعد از ساختن/عوض‌کردن جدول،
	   نتیجهٔ قدیمی برگردد (همان دام درس ۲۶ «ready با کش چک‌نشده»). */

	/* 6.18.7.18 — نامِ ستون‌ها را «فقط چهار مورد» فرض نکن (درس ۳۱).
	   جدولِ شهرِ ربات‌ها می‌تواند city / shahr / shahrestan / nam هم باشد. */
	$name_set = array( 'name', 'title', 'fa_name', 'city_name', 'city', 'shahr',
		'shahrestan', 'shahrestan_name', 'city_title', 'city_fa', 'nam', 'fa_title' );
	$fk_set   = array( 'province_id', 'state_id', 'ostan_id', 'province', 'prov_id',
		'ostan', 'prov_id_fk', 'stateid', 'provinceid' );
	$skip_tbl = array( 'provinces', 'province', 'ostan', 'ostanha' );
	$out      = array( 'cands' => array(), 'rejected' => array(), 'err' => '', 'db' => '' );

	$cols_of = function ( $q ) use ( $wpdb ) {
		$rows = $wpdb->get_results( "SHOW COLUMNS FROM {$q}", ARRAY_A );
		$o    = array();
		foreach ( (array) $rows as $c ) {
			$o[] = (string) $c['Field'];
		}
		return $o;
	};
	$pick = function ( $names, $set ) {
		foreach ( $set as $want ) {
			foreach ( $names as $n ) {
				if ( strtolower( $n ) === strtolower( $want ) ) {
					return $n;
				}
			}
		}
		return '';
	};
	$has = function ( $names, $needles ) {
		$low = array_map( 'strtolower', $names );
		foreach ( $needles as $n ) {
			if ( in_array( $n, $low, true ) ) {
				return true;
			}
		}
		return false;
	};

	/* ۱) انتخاب دستی — ارجحیت مطلق، همان اعتبارسنجیِ قبلی */
	$manual = trim( (string) get_option( 'pz_fac_src_cities', '' ) );
	if ( '' !== $manual ) {
		if ( ! preg_match( '/^[A-Za-z0-9_]+(\.[A-Za-z0-9_]+)?$/', $manual ) ) {
			$out['err'] = 'نام جدول شهرستان‌ها در تنظیمات معتبر نیست (فقط حروف/رقم/زیرخط و یک نقطه).';
			return $out;
		}
		$parts = explode( '.', $manual );
		$q     = '`' . implode( '`.`', $parts ) . '`';
		$names = $cols_of( $q );
		$nc    = $pick( $names, $name_set );
		$fc    = $pick( $names, $fk_set );
		if ( '' === $nc || '' === $fc ) {
			$out['err'] = 'جدول دستی «' . $manual . '» ستونِ نامِ شهر (' . implode( '/', array_slice( $name_set, 0, 6 ) )
				. '…) یا ستونِ استان (' . implode( '/', array_slice( $fk_set, 0, 5 ) ) . '…) ندارد.';
			return $out;
		}
		$cnt = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$q}" ); // phpcs:ignore WordPress.DB.PreparedSQL
		$out['cands'][] = array(
			'src' => $q, 'name' => $nc, 'fk' => $fc, 'tbl' => $manual,
			'rows' => $cnt, 'score' => 100, 'why' => 'انتخاب دستی',
		);
		$out['db'] = $parts[0];
		return $out;
	}

	/* ۲) اسکنِ همهٔ جدول‌های دیتابیس ربات با شاهدِ محتوایی */
	$prov = pz_car_bot_prov_src();
	if ( ! preg_match( '/`([^`]+)`\./', $prov, $m ) ) {
		$out['err'] = 'دیتابیس ربات در تنظیمات مشخص نیست.';
		return $out;
	}
	$db        = $m[1];
	$out['db'] = $db;

	$pnames = array();
	foreach ( (array) $wpdb->get_results( "SELECT name FROM {$prov}", ARRAY_A ) as $pr ) { // phpcs:ignore WordPress.DB.PreparedSQL
		$nm = trim( (string) ( $pr['name'] ?? '' ) );
		if ( '' !== $nm ) {
			$pnames[] = $nm;
		}
	}

	$tbls = $wpdb->get_results(
		$wpdb->prepare( 'SELECT TABLE_NAME AS tn FROM information_schema.tables WHERE table_schema = %s ORDER BY TABLE_NAME', $db ),
		ARRAY_A
	);
	$cands = array();
	foreach ( (array) $tbls as $r ) {
		$t = (string) ( $r['tn'] ?? '' );
		if ( '' === $t || ! preg_match( '/^[A-Za-z0-9_]+$/', $t ) || in_array( strtolower( $t ), $skip_tbl, true ) ) {
			continue;
		}
		$full  = $db . '.' . $t;
		$names = $cols_of( "`{$db}`.`{$t}`" );
		$nc    = $pick( $names, $name_set );
		$fc    = $pick( $names, $fk_set );
		if ( '' === $nc || '' === $fc ) {
			$out['rejected'][] = array( 'tbl' => $full, 'why' => 'ستونِ نامِ شهر یا ستونِ استان ندارد' );
			continue;
		}
		$low = array_map( 'strtolower', $names );
		/* 6.18.7.20 — gårdهای خودم دو باگ ساختند: «en_name» را نشانهٔ هتل گرفتم،
		   ولی جدولِ شهرستان هم معمولاً fa+en دارد؛ و شاهدِ «نامِ شهر = نامِ استان»
		   را شرط ورود کردم، در حالی که شهرستان با نامِ استان یکی نیست.
		   حالا en_name هرگز به‌تنهایی دلیلِ رد نیست و شاهدِ محتوایی امتیاز است، نه شرط. */
		$q    = "`{$db}`.`{$t}`";
		$rows = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$q}" ); // phpcs:ignore WordPress.DB.PreparedSQL
		if ( $rows < 1 ) {
			$out['rejected'][] = array( 'tbl' => $full, 'why' => 'خالی است' );
			continue;
		}
		/* شاهدِ محتوایی: یک ردیف که همان نامش در جدولِ استان‌ها هم هست */
		$hit = '';
		foreach ( array_slice( $pnames, 0, 12 ) as $pn ) {
			$n = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$q} WHERE {$nc} = %s", $pn ) ); // phpcs:ignore WordPress.DB.PreparedSQL
			if ( (int) $n > 0 ) {
				$hit = $pn;
				break;
			}
		}
		/* نمونهٔ ردیف: تصمیمِ نهایی با چشمِ کارفرما هم سنجیده شود، نه فقط با امتیاز */
		$sample = $wpdb->get_row( "SELECT {$nc} AS nm, {$fc} AS pid FROM {$q} LIMIT 1", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
		$sample_txt = is_array( $sample ) ? ( (string) $sample['nm'] . ' → والد ' . (string) $sample['pid'] ) : '';
		$score = 20;
		if ( preg_match( '/cit|shahr|town/i', $t ) ) {
			$score += 30;
		}
		if ( '' !== $hit ) {
			$score += 25;
		}
		if ( preg_match( '/hotel|markaz|esamat|facilit|amaken|comment|review|order|factor/i', $t ) ) {
			$score -= 60;
		}
		if ( $score <= 0 ) {
			$out['rejected'][] = array( 'tbl' => $full, 'why' => 'نامِ جدول نشانهٔ جدولِ اماکن/هتل است و شاهدِ محتوایی هم ندارد' );
			continue;
		}
		$cands[] = array(
			'src' => $q, 'name' => $nc, 'fk' => $fc, 'tbl' => $full,
			'rows' => $rows, 'score' => $score, 'sample' => $sample_txt,
			'why' => ( '' !== $hit ? 'شاهدِ محتوایی: «' . $hit . '» در ستون ' . $nc : 'بدون شاهدِ محتوایی' )
				. ( '' !== $sample_txt ? ' · نمونه: ' . $sample_txt : '' ),
			/* ستون‌هایی که ممکن است کسی را بترساند، ولی به‌تنهایی دلیلِ رد نیستند */
			'notes' => array_values( array_intersect( $low, array( 'en_name', 'city_id' ) ) ),
		);
	}
	usort(
		$cands,
		function ( $a, $b ) {
			return $b['score'] <=> $a['score'];
		}
	);
	$out['cands'] = $cands;
	if ( ! $cands ) {
		$out['err'] = 'در دیتابیس ربات هیچ جدولی با ستونِ نامِ شهر و ستونِ استان پیدا نشد.';
	}
	return $out;
}

/**
 * جدولِ اصلی (سازگاری با نسخه‌های پیشین) — اولین کاندیدِ امن
 * @return array|false [src,name,fk]
 */
function pz_car_bot_cities_src( $force = false ) {
	$a = pz_car_bot_cities_all( $force );
	if ( empty( $a['cands'] ) ) {
		return false;
	}
	return $a['cands'][0];
}

/**
 * گزارشِ خوانا برای همان صفحه‌ای که هم‌گام‌سازی زده می‌شود (درس ۳۱)
 * «چرا فقط یک شهر آمد» باید از خودِ محصول جواب بگیرد، نه از حدسِ من.
 */
function pz_car_cities_diag( $force = false ) {
	$a   = pz_car_bot_cities_all( $force );
	$log = array();
	if ( '' !== (string) $a['err'] ) {
		$log[] = '⚠️ ' . $a['err'];
	}
	foreach ( (array) $a['cands'] as $i => $c ) {
		$log[] = ( 0 === $i ? '✅ منبعِ شهرها: ' : '➕ منبعِ دوم: ' ) . $c['tbl']
			. ' — ستون نام: ' . $c['name'] . ' · ستون استان: ' . $c['fk']
			. ' · ' . (int) $c['rows'] . ' ردیف · ' . $c['why']
			. ( ! empty( $c['notes'] ) ? ' (ستون‌های ' . implode( '/', (array) $c['notes'] ) . ' فقط اطلاعاتی‌اند)' : '' );
	}
	$rej = array_slice( (array) $a['rejected'], 0, 8 );
	foreach ( $rej as $r ) {
		$log[] = '⛔ رد شد: ' . $r['tbl'] . ' — ' . $r['why'];
	}
	return $log;
}

/**
 * اجرای هم‌گام‌سازی.
 * @return array ok|msg|prov|cities|log
 */
function pz_car_bot_sync() {
	global $wpdb;
	$out = array( 'ok' => false, 'msg' => '', 'prov' => 0, 'cities' => 0, 'log' => array() );

	$src_p = pz_car_bot_prov_src();
	if ( ! $src_p ) {
		$out['msg'] = 'نام جدول استان‌های ربات در تنظیمات معتبر نیست.';
		return $out;
	}

	$provs = $wpdb->get_results( "SELECT id, name FROM {$src_p}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
	if ( ! is_array( $provs ) || empty( $provs ) ) {
		$out['msg'] = 'دیتابیس ربات خوانده نشد (جدول استان‌ها خالی یا دسترس‌ناپذیر است) — '
			. 'در سی‌پنل بخش MySQL Databases، کاربرِ دیتابیس وردپرس را به دیتابیس ربات هم اضافه کنید (دسترسی خواندن کافی است).';
		return $out;
	}

	/* ۶.۱۸.۷.۲۸ — منبعِ حقیقت حالا دو فایلِ خودِ کارفرما است (بخشِ «📍 استان و شهرستان»).
	   پس این تابع دیگر برای ساختنِ بانک به دیتابیسِ ربات دست نمی‌زند؛ فقط همان دو فایل
	   (یا دادهٔ داخلِ قالب) را می‌خواند. خواندنِ ربات فقط از دکمهٔ «به‌روزرسانی اماکن»
	   می‌آید که صریحاً خواسته شده است. */
	$scan    = array( 'cands' => array() );
	$cities  = array();
	$cs      = empty( $scan['cands'] ) ? false : $scan['cands'][0];
	$src_log = array();
	foreach ( (array) $scan['cands'] as $cand ) {
		$rows = $wpdb->get_results( "SELECT {$cand['name']} AS nm, {$cand['fk']} AS pid FROM {$cand['src']}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
		$nn   = 0;
		foreach ( (array) $rows as $r ) {
			$pid = (string) $r['pid'];
			$nm  = trim( (string) $r['nm'] );
			if ( '' !== $nm ) {
				$cities[ $pid ][] = $nm;
				++$nn;
			}
		}
		$src_log[] = $cand['tbl'] . ' (' . $cand['name'] . ' + ' . $cand['fk'] . '): ' . $nn . ' ردیف';
	}

	/* ۶.۱۸.۷.۲۷ — منبعِ رسمی: اگر نسخهٔ دادهٔ قالب با بانک یکی نیست، بانک از
	   فایلِ خودِ کارفرما بازسازی می‌شود (۳۱ استان · ۱۱۱۹ شهرستان). */
	if ( function_exists( 'pz_geo_seed_official' ) ) {
		$seed = pz_geo_seed_official();
		if ( ! empty( $seed['diff'] ) ) {
			$GLOBALS['pz_geo_parent_notes'][] = '♻️ بانک از منبعِ رسمی بازسازی شد (نسخهٔ داده '
				. $seed['ver'] . '): ' . (int) $seed['prov'] . ' استان و ' . (int) $seed['city']
				. ' شهرستان — ' . (int) $seed['deleted'] . ' ردیفِ قبلی در بایگانی است.';
		}
	}

	/* ۱) بانک مرکزی: افزودنی، بدون حذف هیچ ردیفی */
	$added = pz_geo_import( $provs, $cities );

	/* ۶.۱۸.۷.۲۳ — ردیف‌هایی که در اجراهای پیشین زیرِ والدِ نامعتبر («0») نشستند،
	   کنار می‌روند (با بایگانی و دکمهٔ بازگردانی) تا هم شمارشِ پوشش درست شود و
	   هم شهرستان‌های درست، جای خودشان را بگیرند. */
	/* ۲) نقشهٔ پویا: هر نامِ بانکِ مرکزی شکل رسمی شناخته می‌شود */
	$map = pz_region_dyn_map();
	foreach ( pz_geo_provinces() as $label ) {
		$map[ pz_region_key( $label ) ] = $label;
	}
	foreach ( (array) pz_geo_lists() as $pname => $clist ) {
		foreach ( (array) $clist as $label ) {
			$map[ pz_region_key( $label ) ] = $label;
		}
	}
	update_option( 'pz_region_map', $map, false );

	/* ۳) fold: داده‌های ذخیره‌شده و خطوط تنظیمات به شکل رسمی تا می‌خورند */
	$fold = pz_region_audit_run();
	$cnt  = pz_geo_counts();

	$out['prov']   = count( (array) $provs );
	$out['ver']    = defined( 'PZ_VERSION' ) ? PZ_VERSION : '—';
	$out['at']     = current_time( 'mysql' );

	$out['cities'] = (int) array_sum( array_map( 'count', (array) $cities ) );
	$out['ok']     = true;
	$out['msg']    = '🗄️ بانک مرکزی استان و شهرستان: ' . $cnt['provinces'] . ' استان و ' . $cnt['cities'] . ' شهرستان — '
		. 'در این اجرا ' . (int) $added[0] . ' استان و ' . (int) $added[1] . ' شهرستان تازه افزوده شد'
		. ( $fold ? ' و ' . count( $fold ) . ' تکراری در داده‌ها ادغام گردید.' : '.' );
	pz_car_regions(); /* آمار پوشش، پس از افزودن‌های همین اجرا */
	$rt = function_exists( 'pz_car_regions_stats' ) ? pz_car_regions_stats() : array();
	if ( ! empty( $rt['filled'] ) ) {
		$out['msg'] .= ' — ' . count( $rt['filled'] ) . ' استان هنوز از متن تنظیمات پر می‌شود '
			. '(در بانک مرکزی شهرستان ندارد): '
			. implode( '، ', array_slice( array_keys( $rt['filled'] ), 0, 6 ) );
	}
	if ( ! $cities ) {
		$out['msg'] .= ' (جدول شهر در دیتابیس ربات پیدا نشد — فقط استان‌ها هم‌گام شدند؛ نامِ جدول را در فیلد «جدول شهرستان‌ها» بنویس یا به پشتیبانی بگو)';
	} else {
		$out['msg'] .= ' — منبع شهرها: ' . implode( '، ', $src_log );
	}
	/* 📊 پراکندگیِ نتیجه — تنها معیارِ واقعیِ موفقیت (درس ۳۶): چند استان شهر گرفتند
	   و هر کدام چند تا. اگر همه زیر یک استان نشستند، وصل‌شدن غلط است. */
	/* ۶.۱۸.۷.۲۵ — گزارشِ صادق: کلِ استان‌های بانک، نه فقط آن‌هایی که شهر دارند.
	   خطای قبلی این بود که «۳۱ استان و ۰ شهرستان» می‌نوشت در حالی که تازه ۱۱۱۹
	   شهرستان افزوده شده بود؛ خواننده فکر می‌کرد چیزی نشده. حالا سه عدد جدا:
	   استان در بانک / استان با شهرستان / ردیفِ بدجا. */
	$all_provs = array_map( 'strval', (array) pz_geo_provinces() );
	$dist      = array();
	$attached  = 0;
	foreach ( (array) pz_geo_lists() as $dp => $dl ) {
		$dist[ $dp ] = count( (array) $dl );
		$attached   += count( (array) $dl );
	}
	arsort( $dist );
	$cnt_now  = function_exists( 'pz_geo_counts' ) ? pz_geo_counts() : array( 'provinces' => 0, 'cities' => 0 );
	$out['log'][] = '📦 بانک مرکزی (منبعِ رسمی): '
		. count( $all_provs ) . ' استان · ' . (int) $cnt_now['cities'] . ' شهرستان'
		. ' — ' . count( $dist ) . ' استان شهرستان وصل‌شده دارند (' . (int) $attached . ' شهرستانِ وصل)';
	if ( $dist ) {
		$top = array();
		foreach ( array_slice( $dist, 0, 6, true ) as $dp => $dn ) {
			$top[] = $dp . ' (' . $dn . ')';
		}
		$out['log'][] = '📊 پراکندگی (۶ استانِ پرجمعیت‌تر): ' . implode( '، ', $top );
	}
	/* کدام استان‌ها شهرستان نگرفتند — همان ۲۹ + کله‌قند */
	$no_city = array_values( array_diff( $all_provs, array_keys( $dist ) ) );
	if ( $no_city ) {
		$out['log'][] = '⭕ ' . count( $no_city ) . ' استان در بانک هست ولی هنوز شهرستانی وصل ندارد: '
			. implode( '، ', array_slice( $no_city, 0, 10 ) ) . ( count( $no_city ) > 10 ? ' و …' : '' );
	}
	if ( ! empty( $GLOBALS['pz_geo_parent_notes'] ) ) {
		foreach ( (array) $GLOBALS['pz_geo_parent_notes'] as $pn_note ) {
			$out['log'][] = '🔗 ' . $pn_note;
		}
	}
	if ( ! empty( $added[2] ) ) {
		$out['log'][] = '📭 این استان‌ها در جدول شهرِ ربات هیچ ردیفی ندارند (شهرهایشان فقط از متن تنظیمات می‌آید): '
			. implode( '، ', array_slice( array_map( 'strval', (array) $added[2] ), 0, 8 ) )
			. ( count( (array) $added[2] ) > 8 ? ' و …' : '' );
	}
	/* گزارشِ تشخیص روی همان صفحه — تا «چرا فقط یک شهر آمد» دوباره از حدس در نیاید */
	$out['log'] = array_merge( (array) $out['log'], pz_car_cities_diag() );
	return $out;
}

/* handler همان‌صفحه‌ای، مثل الگوی fac-admin */
add_action(
	'admin_init',
	function () {
		if ( ! isset( $_POST['pz_car_bot_sync'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'pz_car_bot_sync' );
		update_option( 'pz_car_bot_report', pz_car_bot_sync(), false );
	}
);

add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$r = get_option( 'pz_car_bot_report' );
		if ( ! is_array( $r ) ) {
			return;
		}
		delete_option( 'pz_car_bot_report' );
		$class = empty( $r['ok'] ) ? 'error' : 'success';
		/* 6.18.7.22 — «این گزارش از کدام نسخه و کدام لحظه است؟» تا دیگر معلوم شود
		   نصب انجام شد یا نه و هم‌گام‌سازی بعد از نصب اجرا شد یا نه. */
		$meta = ' <small style="opacity:.7">('
			. ( isset( $r['ver'] ) ? 'نسخهٔ ' . esc_html( (string) $r['ver'] ) : 'نسخه نامعلوم' )
			. ( ! empty( $r['at'] ) ? ' — ' . esc_html( (string) $r['at'] ) : '' )
			. ' — نسخهٔ فعلی قالب: ' . esc_html( defined( 'PZ_VERSION' ) ? PZ_VERSION : '—' ) . ')</small>';
		echo '<div class="notice notice-' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( (string) ( $r['msg'] ?? '' ) ) . $meta . '</p>';
		if ( ! empty( $r['log'] ) ) {
			echo '<ul style="margin:0">';
			foreach ( (array) $r['log'] as $ln ) {
				echo '<li>' . esc_html( (string) $ln ) . '</li>';
			}
			echo '</ul>';
		}
		echo '</div>';
	}
);

/**
 * 6.18.7.18 — پرکردنِ خودکارِ بانک مرکزی از دیتابیس ربات
 *
 * خواستهٔ کارفرما: «چرا کل دیتابیس رو مرجع نمی‌کنی که هرچی همه‌جا هست از اون بخونن».
 * این تابع بدون هیچ دکمه‌ای، حداکثر یک‌بار در ساعت، استان/شهرستان‌های تازهٔ ربات را
 * به بانک مرکزی **اضافه** می‌کند (فقط افزودنی؛ هیچ ردیفی حذف نمی‌شود و در دیتابیس
 * ربات هیچ نوشتنی انجام نمی‌شود).
 *
 * @param  bool $force اجرای فوری، بی‌توجه به گاردِ زمانی
 * @return array [ok, added_p, added_c, msg]
 */
function pz_car_geo_autofill( $force = false ) {
	global $wpdb;
	$out = array( 'ok' => false, 'added_p' => 0, 'added_c' => 0, 'msg' => '' );

	if ( ! $force && get_transient( 'pz_car_geo_autofill' ) ) {
		$out['msg'] = 'گاردِ زمانی: در این ساعت یک‌بار اجرا شده است.';
		return $out;
	}
	set_transient( 'pz_car_geo_autofill', 1, HOUR_IN_SECONDS );

	$src_p = pz_car_bot_prov_src();
	if ( '' === $src_p ) {
		$out['msg'] = 'نام جدول استان‌های ربات معتبر نیست.';
		return $out;
	}
	$provs = $wpdb->get_results( "SELECT id, name FROM {$src_p}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
	if ( ! is_array( $provs ) || ! $provs ) {
		$out['msg'] = 'دیتابیس ربات خوانده نشد.';
		return $out;
	}
	$cities = array();
	$scan   = pz_car_bot_cities_all( true );
	foreach ( (array) $scan['cands'] as $cand ) {
		$rows = $wpdb->get_results( "SELECT {$cand['name']} AS nm, {$cand['fk']} AS pid FROM {$cand['src']}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
		foreach ( (array) $rows as $r ) {
			$nm = trim( (string) $r['nm'] );
			if ( '' !== $nm ) {
				$cities[ (string) $r['pid'] ][] = $nm;
			}
		}
	}
	$added = pz_geo_import( $provs, $cities );
	$out['ok']      = true;
	$out['added_p'] = (int) $added[0];
	$out['added_c'] = (int) $added[1];
	$out['msg']     = 'پرکردنِ خودکار: ' . (int) $added[0] . ' استان و ' . (int) $added[1] . ' شهرستان تازه.';
	if ( $out['added_p'] || $out['added_c'] ) {
		update_option( 'pz_car_geo_autofill_last', array( 'at' => current_time( 'mysql' ), 'msg' => $out['msg'] ), false );
	}
	return $out;
}

/* اجرای خودکار: پنل و پیشخوان، حداکثر یک‌بار در ساعت */
add_action(
	'init',
	function () {
		if ( function_exists( 'pz_car_geo_autofill' ) && pz_geo_ready() ) {
			pz_car_geo_autofill();
		}
	},
	20
);
