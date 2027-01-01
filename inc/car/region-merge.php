<?php
/**
 * 🧭 یکپارچه‌سازی نوع‌نویسی استان و شهرستان — ۶.۱۸.۷.۱۱
 *
 * نسخهٔ ۷.۸/۷.۹ فقط شکل‌های شناخته‌شده را می‌گرفت؛ کارفرما (۴ دسامبر):
 * «هرچی دوتایی بود درست کن — چه شهر، چه استان، چه جای دیگه؛ گزارشش را هم بده».
 *
 * الگوی تازه (سه‌لایه + پویش):
 *  ۱) نمایش: pz_car_regions()/pz_car_units() گزینه‌های هم‌کلید را ادغام می‌کنند.
 *  ۲) ذخیره: هر region/unit از pz_region_canon() عبور می‌کند
 *     (نقشهٔ استاتیک + نقشهٔ پویای کشف‌شده).
 *  ۳) پویش یک‌باره (و قابل‌دستی‌اجرا): مقادیر DISTINCT جدول افراد و
 *     پرونده‌های خودرو + خطوط تنظیمات برداشت، برچسبِ هر گروه تکراری
 *     برگزیده می‌شود، همه بازنویسی می‌شوند و گزارش در پیشخوان چاپ می‌شود.
 *
 * هیچ داده‌ای حذف نمی‌شود؛ فقط رشته‌ها بازنویسی می‌شوند.
 * برگزیدن شکل صحیح: اول نام رسمی استان (فهرست ۳۱‌تایی) → کمترین فاصلهٔ
 * میانی (قاعدهٔ زبان فارسی: «شهرکرد») → بیشترین فراوانی در داده‌ها → اولیت لیست.
 * اگر برگزیده را نپسندیدی، یک خط به فیلتر 'pz_region_aliases' اضافه کن.
 *
 * بازبررسی دستی: wp-admin/index.php?pz_region_audit=1&_wpnonce=… (فقط مدیر).
 *
 * @package RefahYar
 * @since   6.18.7.8
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** نام‌های رسمی ۳۱ استان — برای برگزیدن شکل صحیح در بندها */
function pz_region_official_provinces() {
	/* ۶.۱۸.۷.۲۷ — یک منبع، همه‌جا: همان ۳۱ استانِ فایلِ رسمیِ کارفرما
	   (geo-official-data.php). فهرستِ دستیِ قبلی حذف شد تا دو نسخه از یک داده نداشته باشیم. */
	if ( function_exists( 'pz_geo_official_provinces' ) ) {
		return array_values( (array) pz_geo_official_provinces() );
	}
	return array();
}

/** شکل صحیح هر استان + نامعادل‌های شناخته‌شدهٔ آن */
function pz_region_alias_map() {
	$map = array(
		'چهارمحال و بختیاری'   => 'چهارمحال و بختیاری',
		'جهارمحل بختیاری'      => 'چهارمحال و بختیاری',
		'چهارمحل بختیاری'      => 'چهارمحال و بختیاری',
		'چهارمحال بختیاری'     => 'چهارمحال و بختیاری',
		'جهارمحال بختیاری'     => 'چهارمحال و بختیاری',
		'چهارمحال'             => 'چهارمحال و بختیاری',
		'کهگیلویه و بویر احمد'  => 'کهگیلویه و بویراحمد',
		'کهگیلویه و بویراحمد'   => 'کهگیلویه و بویراحمد',
		'خراسانرضوی'            => 'خراسان رضوی',
		'اصفهان'                => 'اصفهان',
		'یزد'                   => 'یزد',
		'استان یزد'             => 'یزد',
	);
	/**
	 * فیلتر توسعه: نامعادل تازه (alias => canonical).
	 * @param array $map
	 */
	return apply_filters( 'pz_region_aliases', $map );
}

/** نقشهٔ پویا که پویش کشف کرده: key => برچسب برگزیده */
function pz_region_dyn_map() {
	$map = get_option( 'pz_region_map', array() );
	return is_array( $map ) ? $map : array();
}

/** کلید مقایسه: بدون ZWNJ/NBSP، بدون فاصله، ی/ك عربی → فارسی، « و » حذف */
function pz_region_key( $s ) {
	$s = str_replace( array( "\xC2\xA0", "\xE2\x80\x8C" ), ' ', (string) $s );
	$s = preg_replace( '/\s+/u', ' ', $s );
	/* 6.18.7.18 — باگِ دیرینه: نگاشتِ دو بایتِ اول، نه خودِ حرف. ي(ي)→ی و ك(ك)→ک.
	   با مقادیر قبلی «شهركرد»→«شهرةرد»، «يزد»→«رزد» می‌شد و تطبیقِ نام‌ها خاموش می‌شکست. */
	$s = str_replace( array( "\xD9\x8A", "\xD9\x83" ), array( "\xDB\x8C", "\xDA\xA9" ), $s );
	$s = trim( (string) $s );
	$s = str_replace( ' و ', ' ', $s );
	return str_replace( ' ', '', $s );
}

/**
 * یکسان‌سازی یک مقدار: نقشهٔ استاتیک → نقشهٔ پویای پویش → فقط فشرده‌سازی فاصله.
 */
/**
 * 6.18.7.18 — یک شکلِ واحد برای همه‌جا (قانون ثابت کاربر: «هر املای تکراری به شکل
 * رسمی یکسان می‌شود»). حرفِ عربی ي/ك در برچسبِ نمایش همیشه به ی/ک فارسی می‌رسد؛
 * وگرنه «شهركرد» و «شهرکرد» تا ابد دو چیز می‌مانند.
 */
function pz_region_letters( $s ) {
	return str_replace( array( "\xD9\x8A", "\xD9\x83" ), array( "\xDB\x8C", "\xDA\xA9" ), (string) $s );
}

function pz_region_canon( $raw ) {
	$raw  = (string) $raw;
	$trim = trim( preg_replace( '/\s+/u', ' ', str_replace( array( "\xC2\xA0", "\xE2\x80\x8C" ), ' ', $raw ) ) );
	if ( '' === $trim ) {
		return '';
	}
	$key = pz_region_key( $trim );
	foreach ( pz_region_alias_map() as $alias => $canon ) {
		if ( pz_region_key( $alias ) === $key ) {
			return $canon;
		}
	}
	$dyn = pz_region_dyn_map();
	if ( isset( $dyn[ $key ] ) ) {
		return pz_region_letters( $dyn[ $key ] );
	}
	return pz_region_letters( $trim );
}

/** ادغام فهرست «استان → شهرستان‌ها»؛ شهرستان‌های هم‌کلید هم یکی می‌شوند */
function pz_regions_merge( $map ) {
	$groups = array();
	foreach ( (array) $map as $prov => $cities ) {
		$canon = pz_region_canon( $prov );
		if ( ! isset( $groups[ $canon ] ) ) {
			$groups[ $canon ] = array();
		}
		foreach ( (array) $cities as $c ) {
			$cc = pz_region_canon( $c );
			if ( '' !== $cc ) {
				$groups[ $canon ][] = $cc;
			}
		}
	}
	foreach ( $groups as $k => $v ) {
		$groups[ $k ] = array_values( array_unique( $v ) );
	}
	return $groups;
}

/** فشرده‌سازی فهرست ساده (محل خدمت): یکسان‌سازی + حذف تکرار، ترتیب حفظ */
function pz_lines_merge( $lines ) {
	$out  = array();
	$seen = array();
	foreach ( (array) $lines as $ln ) {
		$v = pz_region_canon( $ln );
		if ( '' === $v || isset( $seen[ $v ] ) ) {
			continue;
		}
		$seen[ $v ] = 1;
		$out[]      = $v;
	}
	return $out;
}

/** شمارش فراوانی یک ستون (برای بندهای مساوی) */
function pz_region_freq_col( $tbl, $col ) {
	global $wpdb;
	$freq = array();
	$has  = $wpdb->get_results( "SHOW COLUMNS FROM {$tbl} LIKE '{$col}'" );
	if ( empty( $has ) ) {
		return $freq;
	}
	$rows = $wpdb->get_results( "SELECT {$col} AS v, COUNT(*) AS c FROM {$tbl} WHERE {$col} IS NOT NULL AND {$col} <> '' GROUP BY {$col}", ARRAY_A );
	foreach ( (array) $rows as $r ) {
		$freq[ (string) $r['v'] ] = (int) $r['c'];
	}
	return $freq;
}

/**
 * پویش کامل + ادغام. برگزیدن برچسب هر گروه:
 * نام رسمی استان ← کمترین فاصلهٔ میانی ← بیشترین فراوانی ← اولیت رویت.
 * @return array گزارش: هر خط ««غلط» ← «درست» (n سطر بازنویسی‌شده)»
 */
function pz_region_audit_run() {
	global $wpdb;
	$report = array();

	/* ۱) برداشت همهٔ مقادیر + فراوانی */
	$freq = array();
	$tables = array();
	if ( function_exists( 'pz_people_table' ) ) {
		$tables[] = pz_people_table( 'people' );
	}
	if ( function_exists( 'pz_car_table' ) ) {
		$tables[] = pz_car_table( 'person' );
	}
	foreach ( $tables as $tbl ) {
		if ( ! $tbl || ! is_string( $tbl ) ) {
			continue;
		}
		foreach ( array( 'region', 'unit' ) as $col ) {
			foreach ( pz_region_freq_col( $tbl, $col ) as $v => $c ) {
				$freq[ $v ] = ( $freq[ $v ] ?? 0 ) + $c;
			}
		}
	}

	$st    = get_option( 'pz_car_settings', array() );
	$dirty = array();
	if ( is_array( $st ) ) {
		foreach ( array( 'units', 'regions' ) as $area ) {
			if ( empty( $st[ $area ] ) || ! is_string( $st[ $area ] ) ) {
				continue;
			}
			foreach ( preg_split( '/\R/u', $st[ $area ] ) as $ln ) {
				$t = trim( $ln );
				if ( '' === $t ) {
					continue;
				}
				$p = array_map( 'trim', explode( '|', $t ) );
				$parts = ( 2 === count( $p ) && '' !== $p[0] && '' !== $p[1] ) ? $p : array( $t );
				foreach ( $parts as $part ) {
					$freq[ $part ] = ( $freq[ $part ] ?? 0 ) + 1;
				}
			}
		}
	}

	/* ۲) گروه‌بندی بر پایهٔ canonِ استاتیک */
	$groups = array(); // canonkey => [ label => [نمودار اعضا] ]
	foreach ( $freq as $v => $c ) {
		$lead   = pz_region_letters( pz_region_canon( $v ) );
		$key    = pz_region_key( $lead );
		$groups[ $key ][ $lead ] = true;
		$groups[ $key ]['#f:' . $lead] = ( $groups[ $key ]['#f:' . $lead] ?? 0 ) + (int) $c;
	}

	/* ۳) برگزیدن برچسب برای گروه‌های چندعضو */
	$official = array_flip( pz_region_official_provinces() );
	/* 6.18.7.15 — نام‌های بانک مرکزی (ربات) بالاترین ترجیح‌اند */
	$geopref = array();
	if ( function_exists( 'pz_geo_provinces' ) ) {
		foreach ( (array) pz_geo_provinces() as $g ) {
			$geopref[ $g ] = 1;
		}
		foreach ( (array) pz_geo_lists() as $clist ) {
			foreach ( (array) $clist as $c ) {
				$geopref[ $c ] = 1;
			}
		}
	}
	$map      = pz_region_dyn_map();
	$final    = array();
	foreach ( $groups as $key => $g ) {
		$labels = array();
		foreach ( $g as $k => $_ ) {
			if ( 0 === strpos( $k, '#f:' ) ) {
				continue;
			}
			$labels[] = $k;
		}
		if ( count( $labels ) < 2 ) {
			continue; // گروه تک‌عضو؛ ادغامی لازم نیست
		}
		/* امتیاز سه‌معیاره: نام رسمی ← کمترین فاصله ← فراوانی داده */
		$best = null;
		$bs   = null;
		foreach ( $labels as $l ) {
			/* 6.18.7.18 — «شکلِ متعارف» اول از همه: باگِ نگاشتِ حروف که درست شد،
			   «شهركرد» و «شهرکرد» در یک گروه افتادند و در تساوی، شکلِ عربی‌حرف
			   برنده می‌شد. حرفِ عربی (ي/ك) هرگز نباید بر شکلِ فارسی چیره شود. */
			$arabic = preg_match( '/[\x{064A}\x{0643}]/u', $l ) ? 1 : 0;
			$score  = array(
				-$arabic,
				isset( $geopref[ $l ] ) ? 1 : 0,
				isset( $official[ $l ] ) ? 1 : 0,
				- substr_count( $l, ' ' ),
				(int) ( $g[ '#f:' . $l ] ?? 0 ),
			);
			if ( null === $bs || $score > $bs ) {
				$best = $l;
				$bs   = $score;
			}
		}
		$pick = $best;
		$map[ $key ] = $pick;
		foreach ( $labels as $l ) {
			if ( $l !== $pick ) {
				$final[ $l ] = $pick;
			}
		}
	}

	if ( $final ) {
		update_option( 'pz_region_map', $map, false );
	}

	/* ۴) fold: هر مقدار ذخیره‌شده (حتی گروه تک‌عضو) از نقشه عبور می‌کند */
	foreach ( $tables as $tbl ) {
			if ( ! $tbl || ! is_string( $tbl ) ) {
				continue;
			}
			foreach ( array( 'region', 'unit' ) as $col ) {
				$has = $wpdb->get_results( "SHOW COLUMNS FROM {$tbl} LIKE '{$col}'" );
				if ( empty( $has ) ) {
					continue;
				}
				$rows = $wpdb->get_results( "SELECT DISTINCT {$col} AS v FROM {$tbl} WHERE {$col} IS NOT NULL AND {$col} <> ''", ARRAY_A );
				foreach ( (array) $rows as $r ) {
					$v = (string) $r['v'];
					$t = pz_region_canon( $v );
					if ( '' !== $t && $t !== $v ) {
						$n = (int) $wpdb->query( $wpdb->prepare( "UPDATE {$tbl} SET {$col} = %s WHERE {$col} = %s", $t, $v ) );
						if ( $n > 0 ) {
							$report[] = "{$col}: «{$v}» ← «{$t}» — {$n} سطر";
						}
					}
				}
			}
		}

	/* ۵) بازنویسی خطوط تنظیمات (استان و شهرستان، هر دو) + حذف تکرار */
	if ( is_array( $st ) ) {
			$changed_any = false;
			foreach ( array( 'units', 'regions' ) as $area ) {
				if ( empty( $st[ $area ] ) || ! is_string( $st[ $area ] ) ) {
					continue;
				}
				$seen  = array();
				$lines = array();
				foreach ( preg_split( '/\R/u', $st[ $area ] ) as $ln ) {
					$t = trim( $ln );
					if ( '' === $t ) {
						continue;
					}
					$p  = array_map( 'trim', explode( '|', $t ) );
					if ( 2 === count( $p ) && '' !== $p[0] && '' !== $p[1] ) {
						$p[0] = pz_region_canon( $p[0] );
						$p[1] = pz_region_canon( $p[1] );
						$nl   = $p[0] . '|' . $p[1];
						if ( isset( $seen[ $nl ] ) ) {
							continue;
						}
						$seen[ $nl ] = 1;
						$lines[]     = $nl;
					} else {
						$v = pz_region_canon( $t );
						if ( '' === $v || isset( $seen[ $v ] ) ) {
							continue;
						}
						$seen[ $v ] = 1;
						$lines[]    = $v;
					}
				}
				$new = implode( "\n", $lines );
				if ( $new !== $st[ $area ] ) {
					$st[ $area ]     = $new;
					$changed_any     = true;
					$report[]        = "تنظیمات «{$area}» پاک‌سازی و یکدست شد";
				}
			}
			if ( $changed_any ) {
				update_option( 'pz_car_settings', $st );
			}
	}

	if ( $report ) {
		update_option( 'pz_region_audit_report', array( 'at' => current_time( 'mysql' ), 'lines' => $report ), false );
	}
	return $report;
}

/** سازگاری نسخه‌های قبلی: همان مهاجرت، حالا از طریق پویش کلی */
function pz_region_merge_run() {
	$r = pz_region_audit_run();
	return count( $r );
}

/* اجرای خودکار یک‌باره + اعلان گزارش + بازبررسی دستی */
add_action(
	'admin_init',
	function () {
		if ( 'yes' !== get_option( 'pz_region_audit_v1', 'no' ) ) {
			pz_region_audit_run();
			update_option( 'pz_region_audit_v1', 'yes', false );
		}
		if ( current_user_can( 'manage_options' ) && isset( $_GET['pz_region_audit'] )
			&& check_admin_referer( 'pz_region_audit' ) ) {
			$rep = pz_region_audit_run();
			update_option( 'pz_region_audit_report', array( 'at' => current_time( 'mysql' ), 'lines' => $rep ), false );
			wp_safe_redirect( admin_url( 'index.php?pz_region_done=1' ) );
			exit;
		}
	},
	25
);

add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$rep = get_option( 'pz_region_audit_report', array() );
		if ( empty( $rep['lines'] ) ) {
			if ( isset( $_GET['pz_region_done'] ) ) {
				echo '<div class="notice notice-success is-dismissible"><p>🧭 بازبررسی تکراری‌ها انجام شد؛ تکراری پیدا نشد.</p></div>';
			}
			return;
		}
		echo '<div class="notice notice-info is-dismissible"><p><strong>🧭 یکپارچه‌سازی نوع‌نویسی استان/شهرستان — ' . esc_html( $rep['at'] ?? '' ) . '</strong></p><ul style="margin:0">';
		foreach ( (array) $rep['lines'] as $ln ) {
			echo '<li>' . esc_html( $ln ) . '</li>';
		}
		echo '</ul><p><a href="' . esc_url( wp_nonce_url( admin_url( 'index.php?pz_region_audit=1' ), 'pz_region_audit' ) ) . '">بازبررسی دوباره</a></p></div>';
	}
);
