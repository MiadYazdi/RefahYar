<?php
/**
 * 🗄️ بانک مرکزی استان و شهرستان — ۶.۱۸.۷.۱۳
 *
 * خواستهٔ کارفرما (۴ دسامبر، با اسکرین از خطای همگام‌سازی):
 * «کامل‌ترین منبع، دیتابیس ربات است؛ کل شهر و استان‌هایش را بگیر بگذار
 *  تو یک دیتابیس، هر جا خواستم همین را صدا بزند و دیگر تغییری نکند».
 *
 * منبع جدید در دو جدول جدا:
 *   wp_pz_geo_provinces(id, name, ...)
 *   wp_pz_geo_cities(id, name, province_id, ...)
 *   cities.province_id → provinces.id
 *
 * جدول قدیمی wp_pz_geo حفظ می‌شود و هنگام ورود منبع جدید حذف/بازنویسی نمی‌شود.
 * فهرست‌های پوسته از JOIN این دو جدول خوانده می‌شوند؛ تا پیش از ورود منبع جدید،
 * توابع به جدول قدیمی برمی‌گردند تا سازگاری حفظ شود.
 *
 * @package RefahYar
 * @since   6.18.7.13
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function pz_geo_table() {
	global $wpdb;
	return $wpdb->prefix . 'pz_geo';
}

/* 6.18.7.34 — دو جدول منبع، جدا و مرتبط با شناسهٔ province_id.
 * جدول قدیمی pz_geo عمداً حذف یا بازنویسی نمی‌شود. */
function pz_geo_relational_tables() {
	global $wpdb;
	return array(
		'provinces' => $wpdb->prefix . 'pz_geo_provinces',
		'cities'    => $wpdb->prefix . 'pz_geo_cities',
	);
}

function pz_geo_relational_exists() {
	global $wpdb;
	$t = pz_geo_relational_tables();
	foreach ( $t as $name ) {
		$pattern = method_exists( $wpdb, 'esc_like' ) ? $wpdb->esc_like( $name ) : addcslashes( $name, '_%\\' );
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $pattern ) );
		if ( $found !== $name ) return false;
	}
	return true;
}

function pz_geo_relational_create() {
	global $wpdb;
	$t = pz_geo_relational_tables();
	$charset = $wpdb->get_charset_collate();
	$wpdb->query( "CREATE TABLE IF NOT EXISTS `{$t['provinces']}` (
		id BIGINT UNSIGNED NOT NULL,
		name VARCHAR(255) NOT NULL,
		country_id BIGINT NULL,
		en_name VARCHAR(255) NULL,
		PRIMARY KEY (id), KEY name_idx (name(191))
	) ENGINE=InnoDB {$charset}" );
	$wpdb->query( "CREATE TABLE IF NOT EXISTS `{$t['cities']}` (
		id BIGINT UNSIGNED NOT NULL,
		name VARCHAR(255) NOT NULL,
		province_id BIGINT UNSIGNED NOT NULL,
		en_name VARCHAR(255) NULL,
		PRIMARY KEY (id), KEY province_id_idx (province_id), KEY city_name_idx (name(191))
	) ENGINE=InnoDB {$charset}" );
	return pz_geo_relational_exists();
}

function pz_geo_relational_counts() {
	global $wpdb;
	if ( ! pz_geo_relational_exists() ) return array( 'provinces' => 0, 'cities' => 0 );
	$t = pz_geo_relational_tables();
	return array(
		'provinces' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$t['provinces']}`" ),
		'cities'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$t['cities']}`" ),
	);
}

/** ساخت جدول قدیمی در نخستین استفاده؛ موجودیت واقعی چک می‌شود (نه کش کور) */
function pz_geo_ready() {
	global $wpdb;
	static $ok = false;
	$t = pz_geo_table();
	if ( $ok && $wpdb->get_var( "SHOW TABLES LIKE '{$t}'" ) ) {
		return true;
	}
	$ok = false;
	if ( ! $wpdb->get_var( "SHOW TABLES LIKE '{$t}'" ) ) {
		$wpdb->query(
			"CREATE TABLE {$t} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				kind VARCHAR(8) NOT NULL DEFAULT 'city',
				parent VARCHAR(80) NOT NULL DEFAULT '',
				name VARCHAR(120) NOT NULL,
				created_at DATETIME NULL,
				PRIMARY KEY (id),
				UNIQUE KEY uniq (kind, parent, name)
			) DEFAULT CHARSET=utf8mb4"
		);
	}
	$ok = (bool) $wpdb->get_var( "SHOW TABLES LIKE '{$t}'" );
	return $ok;
}

/** درج یک نام جدید — بی‌ضرر بر تکراری‌ها */
function pz_geo_add( $kind, $parent, $name ) {
	global $wpdb;
	$name   = trim( (string) $name );
	$parent = trim( (string) $parent );
	if ( '' === $name ) {
		return false;
	}
	if ( ! pz_geo_ready() ) {
		return false;
	}
	$t = pz_geo_table();
	/* 6.18.7.18 — تطبیق با کلیدِ هنجار، نه با رشتهٔ خام: «شهركرد» و «شهرکرد» یک شهرند
	   (قانون ثابت: هر املای تکراری به شکل رسمی یکسان می‌شود). */
	$name  = function_exists( 'pz_region_letters' ) ? pz_region_letters( $name ) : $name;
	$found = $wpdb->get_var(
		$wpdb->prepare( "SELECT id FROM {$t} WHERE kind = %s AND parent = %s AND name = %s LIMIT 1", $kind, $parent, $name )
	);
	if ( ! $found && function_exists( 'pz_region_key' ) ) {
		$nk = pz_region_key( $name );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, name FROM {$t} WHERE kind = %s AND parent = %s", $kind, $parent ), ARRAY_A ) as $ex ) {
			if ( pz_region_key( $ex['name'] ) === $nk ) {
				$found = $ex['id'];
				break;
			}
		}
	}
	if ( $found ) {
		return false;
	}
	$wpdb->insert(
		$t,
		array(
			'kind'       => $kind,
			'parent'     => $parent,
			'name'       => $name,
			'created_at' => current_time( 'mysql' ),
		)
	);
	return true;
}

/** فهرست استان‌ها (به‌ترتیب افزودن) */
function pz_geo_provinces() {
	global $wpdb;
	if ( pz_geo_relational_exists() ) {
		$t = pz_geo_relational_tables();
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$t['provinces']}`" ) > 0 ) {
			$rows = $wpdb->get_results( "SELECT name FROM `{$t['provinces']}` ORDER BY id", ARRAY_A );
			return array_values( array_map( 'strval', wp_list_pluck( (array) $rows, 'name' ) ) );
		}
	}
	if ( ! pz_geo_ready() ) return array();
	$t = pz_geo_table();
	$rows = $wpdb->get_results( "SELECT name FROM {$t} WHERE kind = 'province' ORDER BY id", ARRAY_A );
	return array_values( array_map( 'strval', wp_list_pluck( (array) $rows, 'name' ) ) );
}

/** نقشهٔ «استان → شهرستان‌ها»؛ ابتدا با ارتباط واقعیِ cities.province_id. */
function pz_geo_lists() {
	global $wpdb;
	if ( pz_geo_relational_exists() ) {
		$t = pz_geo_relational_tables();
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$t['cities']}`" ) > 0 ) {
			$rows = $wpdb->get_results(
				"SELECT p.name AS parent, c.name AS name
				 FROM `{$t['cities']}` c
				 INNER JOIN `{$t['provinces']}` p ON p.id = c.province_id
				 ORDER BY c.id",
				ARRAY_A
			);
			$out = array();
			foreach ( (array) $rows as $r ) $out[ (string) $r['parent'] ][] = (string) $r['name'];
			return $out;
		}
	}
	if ( ! pz_geo_ready() ) return array();
	$t = pz_geo_table();
	$rows = $wpdb->get_results( "SELECT parent, name FROM {$t} WHERE kind = 'city' ORDER BY id", ARRAY_A );
	$out = array();
	foreach ( (array) $rows as $r ) {
		if ( '' !== (string) $r['parent'] && '0' !== (string) $r['parent'] ) {
			$out[ (string) $r['parent'] ][] = (string) $r['name'];
		}
	}
	return $out;
}

/**
 * پالایش خط‌های «استان|شهرستان» پیش از افزودن به بانک — 6.18.7.16
 * هر خطی که «شهرستانش» نامِ یکی از استان‌ها باشد رد می‌شود؛ این دقیقاً امضای
 * دادهٔ کثیفِ قدیمی است (البرز|تهران، البرز|همدان). خط‌های بی‌قالب هم نادیده
 * می‌روند. @return array [ array( [prov, city], … ), $skipped ]
 */
function pz_geo_sanitize_pairs( $lines, $provinces = array() ) {
	$fold = function_exists( 'pz_region_key' ) ? 'pz_region_key' : null;
	$prov = array();
	foreach ( (array) $provinces as $p ) {
		$p = trim( (string) $p );
		if ( '' !== $p ) {
			$prov[ $fold ? $fold( $p ) : $p ] = 1;
		}
	}
	$out   = array();
	$skipped = 0;
	foreach ( (array) $lines as $line ) {
		$p = array_map( 'trim', explode( '|', (string) $line ) );
		if ( count( $p ) !== 2 || '' === $p[0] || '' === $p[1] ) {
			continue;
		}
		$ck = $fold ? $fold( $p[1] ) : $p[1];
		if ( $ck !== ( $fold ? $fold( $p[0] ) : $p[0] ) && isset( $prov[ $ck ] ) ) {
			++$skipped;
			continue;
		}
		$out[] = $p;
	}
	return array( $out, $skipped );
}

/** شمارش بانک مرکزی: [provinces, cities] */
function pz_geo_counts() {
	global $wpdb;
	if ( pz_geo_relational_exists() ) {
		$counts = pz_geo_relational_counts();
		if ( $counts['provinces'] > 0 || $counts['cities'] > 0 ) return $counts;
	}
	if ( ! pz_geo_ready() ) return array( 'provinces' => 0, 'cities' => 0 );
	$t = pz_geo_table();
	return array(
		'provinces' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE kind = 'province'" ),
		'cities'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE kind = 'city'" ),
	);
}

/**
 * ⬇️ خواندنِ کاملِ بانک از دیتابیس ربات (فقط SELECT) + افزودنِ صلیح‌جو.
 * @param array $provs ردیف‌های [id,name] استان از ربات
 * @param array $cities نقشهٔ province_id => [نام شهرها]
 * @return array [added_prov, added_city]
 */

/**
 * بازگرداندنِ ردیف‌های پاک‌شده (۶.۱۸.۷.۲۳)
 * @return int تعداد ردیف‌های بازگردانده‌شده
 */
/**
 * 6.18.7.18 — یکسان‌سازیِ املای تکراری در خودِ بانک
 * هر (نوع، والد) که چند ردیف با کلیدِ هنجارِ یکسان دارد، یک ردیف می‌ماند با شکلِ
 * «حرفِ فارسی»؛ بقیه حذف می‌شوند. فقط ردیف‌های هم‌معنی حذف می‌شوند، نه دادهٔ متفاوت.
 * @return int تعداد ردیف‌های حذف‌شده
 */
function pz_geo_dedupe() {
	global $wpdb;
	if ( ! pz_geo_ready() || ! function_exists( 'pz_region_key' ) ) {
		return 0;
	}
	$t    = pz_geo_table();
	$rows = $wpdb->get_results( "SELECT id, kind, parent, name FROM {$t} ORDER BY id", ARRAY_A );
	$seen = array();
	$del  = 0;
	foreach ( (array) $rows as $r ) {
		$name = function_exists( 'pz_region_letters' ) ? pz_region_letters( (string) $r['name'] ) : (string) $r['name'];
		$k    = $r['kind'] . '|' . pz_region_key( (string) $r['parent'] ) . '|' . pz_region_key( $name );
		if ( isset( $seen[ $k ] ) ) {
			$wpdb->delete( $t, array( 'id' => (int) $r['id'] ) );
			++$del;
			continue;
		}
		$seen[ $k ] = 1;
		if ( $name !== (string) $r['name'] ) {
			$wpdb->update( $t, array( 'name' => $name ), array( 'id' => (int) $r['id'] ) );
		}
	}
	return $del;
}

/**
 * ۶.۱۸.۷.۲۷ — ساخت/بازسازیِ بانک از **منبعِ رسمی** (فایلِ کارفرما).
 *
 * یک‌بار در هر نسخهٔ داده اجرا می‌شود و بانکِ `wp_pz_geo` را دقیقاً برابرِ منبع
 * می‌کند: ۳۱ استان و ۱۱۱۹ شهرستان. با این کار آن ۱۰۹۲/۹۱۸ ردیفِ بدجای نسخه‌های
 * قبلی و همهٔ حدس‌های نقشهٔ والد (۶.۱۸.۷.۲۱ تا ۷.۲۶) از بین می‌رود.
 *
 * @param bool $force بازسازیِ اجباری حتی اگر نسخهٔ داده یکی باشد.
 * @return array {ok,ver,diff,prov,city,deleted}
 */
/**
 * ۶.۱۸.۷.۲۸ — منبعِ همیشگی: اگر کارفرما دو فایل را از بخشِ «📍 استان و شهرستان»
 * وارد کرده باشد، همان‌ها داخل قالب‌اند و از این پس **همین** منبعِ حقیقت است.
 *
 * @return array|null {prov:array<int,string>, city:array<int,array<string>>} یا null.
 */
function pz_geo_disk_files() {
	$dir = PZ_DIR . '/inc/car/geo-official-files';
	$f1  = $dir . '/provinces.sql';
	$f2  = $dir . '/cities.sql';
	if ( ! file_exists( $f1 ) || ! file_exists( $f2 ) ) {
		return null;
	}
	$parsed = pz_geo_parse_two_files(
		(string) file_get_contents( $f1 ), // phpcs:ignore WordPress.WP.AlternativeFunctions
		(string) file_get_contents( $f2 )  // phpcs:ignore WordPress.WP.AlternativeFunctions
	);
	if ( empty( $parsed['ok'] ) || empty( $parsed['prov'] ) || empty( $parsed['city'] ) ) {
		return null;
	}
	return array( 'prov' => $parsed['prov'], 'city' => $parsed['city'] );
}

function pz_geo_seed_official( $force = false ) {
	global $wpdb;
	$out = array( 'ok' => false, 'ver' => '', 'diff' => false, 'prov' => 0, 'city' => 0, 'deleted' => 0, 'skipped' => 0, 'skipped_list' => array() );
	/* حفاظت از دادهٔ موجود: اصلاحات جدید نباید جدول قدیمی را پاک/بازسازی کنند. */
	if ( pz_geo_ready() ) {
		$legacy = pz_geo_table();
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$legacy}" ) > 0 ) {
			$out['ok'] = true;
			$out['preserved'] = true;
			return $out;
		}
	}
	if ( ! function_exists( 'pz_geo_official_provinces' ) ) {
		return $out;
	}
	$ver        = defined( 'PZ_GEO_DATA_VER' ) ? PZ_GEO_DATA_VER : '1';
	$out['ver'] = $ver;
	$out['diff'] = ( (string) get_option( 'pz_geo_data_ver', '' ) !== $ver );
	if ( ! $out['diff'] && ! $force ) {
		$out['ok'] = true;
		return $out;
	}
	if ( ! pz_geo_ready() ) {
		return $out;
	}
	$src    = pz_geo_disk_files();          /* اولویت: همان دو فایلِ واردشده */
	$provs  = $src ? $src['prov'] : pz_geo_official_provinces();
	$cities = $src ? $src['city'] : pz_geo_official_cities();
	$t      = pz_geo_table();

	/* بازسازیِ کامل: بانک یک کپی از منبعِ رسمی است، نه انبارِ تاریخچه.
	   ابتدا یک نسخهٔ پشتیبان در option می‌نشیند (قانون ۱۰). */
	$backup = $wpdb->get_results( "SELECT kind, parent, name FROM {$t}", ARRAY_A );
	update_option( 'pz_geo_seed_backup', array( 'at' => current_time( 'mysql' ), 'rows' => $backup ), false );
	$deleted = 0;
	foreach ( (array) $backup as $row ) {
		if ( $wpdb->delete( $t, array( 'kind' => $row['kind'], 'parent' => $row['parent'], 'name' => $row['name'] ) ) ) {
			++$deleted;
		}
	}
	$out['deleted'] = $deleted;

	foreach ( $provs as $name ) {
		pz_geo_add( 'province', '', (string) $name );
	}

	/* شناسهٔ رسمی ⇒ نامِ استان، بعد نوشتنِ شهرستان‌ها زیرِ همان نام */
	$id2name = array();
	foreach ( $provs as $pid => $pname ) {
		$id2name[ (string) $pid ] = (string) $pname;
	}
	/* 🔴 قانونِ ثابتِ کارفرما (۶.۱۸.۷.۳۰): «شهرستان همون شهرهای استان‌ها هست
	   اونارو بردار» — نامِ هیچ استانی نباید در کشوی شهرستان‌ها بیاید، **حتی
	   هم‌نامِ خودِ آن استان** (اردبیل → اردبیل · تهران → تهران · قم → قم …).
	   قبلاً هم‌نامِ خودِ استان نگه داشته می‌شد؛ کارفرما ديد و گفت بردار.
	   در فایلِ رسمی ۱۴ چنین ردیفی هست (۱۳ هم‌نام + «تهران → گلستان»). */
	$prov_set  = array_flip( array_values( $provs ) );
	$out['skipped'] = 0;
	foreach ( $cities as $pid => $list ) {
		$pname = $id2name[ (string) $pid ] ?? '';
		if ( '' === $pname ) {
			continue;
		}
		foreach ( (array) $list as $cname ) {
			$cname = trim( (string) $cname );
			if ( '' === $cname ) {
				continue;
			}
			if ( isset( $prov_set[ $cname ] ) ) {
				++$out['skipped'];
				$out['skipped_list'][] = $pname . ' → ' . $cname;
				continue;
			}
			pz_geo_add( 'city', $pname, $cname );
		}
	}
	pz_geo_dedupe();
	update_option( 'pz_geo_data_ver', $ver, false );
	/* نقشهٔ حدسیِ نسخه‌های قبل پاک می‌شود (قانون ۱۲) */
	delete_option( 'pz_geo_parent_map' );
	delete_option( 'pz_geo_orphan_backup' );

	$cnt          = pz_geo_counts();
	$out['prov']  = (int) $cnt['provinces'];
	$out['city']  = (int) $cnt['cities'];
	$out['ok']    = true;
	return $out;
}

/**
 * ۶.۱۸.۷.۲۸ — «دیتابیس ساخته شود و این دو فایل وارد شود، برای همیشه».
 *
 * یک دکمه، دو فایل. همین. اگر «برای همیشه» را بزنی، آن دو فایل **داخل قالب**
 * ذخیره می‌شوند (`inc/car/geo-official-files/*.sql`) و از آن پس سایت فقط از
 * همان‌ها می‌خواند — بدون هیچ دکمهٔ اضافه، بدون خواندنِ دیتابیسِ ربات.
 *
 * @param string $prov_sql متنِ فایلِ استان‌ها.
 * @param string $city_sql متنِ فایلِ شهرستان‌ها.
 * @param bool   $permanent فایل‌ها داخل قالب ذخیره شوند (منبعِ همیشگی).
 * @return array {ok,msg,prov,city,errors,error_lines,saved}
 */
/** Parse the source SQL files while preserving their primary and foreign keys. */
function pz_geo_parse_relational_files( $prov_sql, $city_sql ) {
	$prov_rows = pz_geo_parse_sql_values( (string) $prov_sql );
	$city_rows = pz_geo_parse_sql_values( (string) $city_sql );
	$out = array( 'ok' => false, 'provinces' => array(), 'cities' => array(), 'error_lines' => array() );

	foreach ( $prov_rows as $r ) {
		$id = (int) ( $r[0] ?? 0 );
		$name = trim( (string) ( $r[1] ?? '' ) );
		if ( $id < 1 || '' === $name ) {
			$out['error_lines'][] = 'ردیف نامعتبر در فایل استان‌ها؛ جدول‌ها تغییر نکردند.';
			continue;
		}
		if ( isset( $out['provinces'][ $id ] ) ) {
			$out['error_lines'][] = 'شناسهٔ تکراری در فایل استان‌ها: ' . $id;
			continue;
		}
		$country = strtoupper( trim( (string) ( $r[2] ?? '' ) ) );
		$english = trim( (string) ( $r[3] ?? '' ) );
		$out['provinces'][ $id ] = array(
			'id' => $id,
			'name' => $name,
			'country_id' => ( 'NULL' === $country || '' === $country ) ? null : (int) $country,
			'en_name' => ( 'NULL' === strtoupper( $english ) || '' === $english ) ? null : $english,
		);
	}
	if ( ! $out['provinces'] ) {
		$out['error_lines'][] = 'فایل استان‌ها باید ردیف‌های id و name داشته باشد.';
		return $out;
	}

	$seen_city_ids = array();
	foreach ( $city_rows as $r ) {
		$id = (int) ( $r[0] ?? 0 );
		$name = trim( (string) ( $r[1] ?? '' ) );
		$province_id = (int) ( $r[2] ?? 0 );
		if ( $id < 1 || '' === $name || ! isset( $out['provinces'][ $province_id ] ) ) {
			$out['error_lines'][] = 'فایل شهرستان‌ها باید ستون‌های id، name و province_id معتبر داشته باشد.';
			continue;
		}
		if ( isset( $seen_city_ids[ $id ] ) ) {
			$out['error_lines'][] = 'شناسهٔ تکراری در فایل شهرستان‌ها: ' . $id;
			continue;
		}
		$seen_city_ids[ $id ] = true;
		$english = trim( (string) ( $r[3] ?? '' ) );
		$out['cities'][ $id ] = array(
			'id' => $id,
			'name' => $name,
			'province_id' => $province_id,
			'en_name' => ( 'NULL' === strtoupper( $english ) || '' === $english ) ? null : $english,
		);
	}
	if ( ! $out['cities'] ) {
		$out['error_lines'][] = 'در فایل شهرستان‌ها هیچ ردیف معتبرِ مرتبط با استان پیدا نشد.';
		return $out;
	}
	$out['ok'] = empty( $out['error_lines'] );
	return $out;
}

/**
 * Import the two source files into two separate, ID-linked tables.
 * The legacy wp_pz_geo table is deliberately left untouched.
 */
function pz_geo_install_from_files( $prov_sql, $city_sql, $permanent = true ) {
	global $wpdb;
	$out = array( 'ok' => false, 'msg' => '', 'prov' => 0, 'city' => 0,
		'errors' => 0, 'error_lines' => array(), 'saved' => false );
	$parsed = pz_geo_parse_relational_files( $prov_sql, $city_sql );
	$out['error_lines'] = (array) $parsed['error_lines'];
	$out['errors'] = count( $out['error_lines'] );
	if ( empty( $parsed['ok'] ) ) {
		$out['msg'] = 'فایل‌ها معتبر نیستند؛ جدول‌های موجود تغییر نکردند.';
		return $out;
	}

	if ( $permanent ) {
		$dir = PZ_DIR . '/inc/car/geo-official-files';
		if ( ! is_dir( $dir ) ) wp_mkdir_p( $dir );
		if ( ! is_dir( $dir ) || ! is_writable( $dir ) ) {
			$out['msg'] = 'پوشهٔ inc/car/geo-official-files قابلِ نوشتن نیست؛ جدول‌ها تغییر نکردند.';
			return $out;
		}
		if ( false === file_put_contents( $dir . '/provinces.sql', $prov_sql )
			|| false === file_put_contents( $dir . '/cities.sql', $city_sql ) ) {
			$out['msg'] = 'ذخیرهٔ فایل‌های منبع ناموفق بود؛ جدول‌ها تغییر نکردند.';
			return $out;
		}
		$out['saved'] = true;
	}

	if ( ! pz_geo_relational_create() ) {
		$out['msg'] = 'ساخت دو جدول مجزای استان/شهرستان ناموفق بود؛ جدول قدیمی دست‌نخورده است.';
		return $out;
	}
	$t = pz_geo_relational_tables();
	$wpdb->query( 'START TRANSACTION' );
	$failed = false;
	foreach ( $parsed['provinces'] as $r ) {
		$country = null === $r['country_id'] ? 'NULL' : (string) (int) $r['country_id'];
		$english = null === $r['en_name'] ? 'NULL' : $wpdb->prepare( '%s', $r['en_name'] );
		$sql = $wpdb->prepare(
			"INSERT INTO `{$t['provinces']}` (id,name,country_id,en_name) VALUES (%d,%s,{$country},{$english})
			 ON DUPLICATE KEY UPDATE name=VALUES(name), country_id=VALUES(country_id), en_name=VALUES(en_name)",
			$r['id'], $r['name']
		);
		if ( false === $wpdb->query( $sql ) ) { $failed = true; break; }
	}
	if ( ! $failed ) {
		foreach ( $parsed['cities'] as $r ) {
			$english = null === $r['en_name'] ? 'NULL' : $wpdb->prepare( '%s', $r['en_name'] );
			$sql = $wpdb->prepare(
				"INSERT INTO `{$t['cities']}` (id,name,province_id,en_name) VALUES (%d,%s,%d,{$english})
				 ON DUPLICATE KEY UPDATE name=VALUES(name), province_id=VALUES(province_id), en_name=VALUES(en_name)",
				$r['id'], $r['name'], $r['province_id']
			);
			if ( false === $wpdb->query( $sql ) ) { $failed = true; break; }
		}
	}
	if ( $failed ) {
		$wpdb->query( 'ROLLBACK' );
		$out['msg'] = 'نوشتن دادهٔ مرتبط ناموفق شد؛ تغییرات این نوبت بازگردانده شدند و جدول قدیمی دست‌نخورده است.';
		return $out;
	}
	$wpdb->query( 'COMMIT' );
	update_option( 'pz_geo_relational_data_ver', 'files-' . gmdate( 'Y-m-d H:i' ), false );
	update_option( 'pz_geo_installed_at', current_time( 'mysql' ), false );

	$counts = pz_geo_relational_counts();
	$out['prov'] = (int) $counts['provinces'];
	$out['city'] = (int) $counts['cities'];
	$out['ok'] = ( $out['prov'] >= count( $parsed['provinces'] ) && $out['city'] >= count( $parsed['cities'] ) );
	$out['msg'] = $out['ok']
		? 'دو جدول مجزا و مرتبط ساخته/به‌روزرسانی شد: ' . $out['prov'] . ' استان و ' . $out['city'] . ' شهرستان؛ جدول wp_pz_geo حذف یا بازنویسی نشد.'
			. ( $out['saved'] ? ' فایل‌های منبع هم ذخیره شدند.' : '' )
		: 'تعداد رکوردهای نهایی با منبع تطبیق ندارد؛ جدول قدیمی دست‌نخورده است.';
	return $out;
}

function pz_geo_import( $provs, $cities ) {
	$ap = 0;
	$ac = 0;
	$id2name = array();
	foreach ( (array) $provs as $p ) {
		$name = trim( (string) ( $p['name'] ?? '' ) );
		if ( '' === $name ) {
			continue;
		}
		if ( pz_geo_add( 'province', '', $name ) ) {
			++$ap;
		}
		$id2name[ (string) $p['id'] ] = $name;
	}
	/* ۶.۱۸.۷.۲۷ — ساده و قطعی: `province_id` جدولِ شهر شناسهٔ رسمیِ استان است
	   (از همان فایلِ کارفرما)، پس والد = همان شناسه. هیچ حدس، هیچ نقشه، هیچ
	   جفت‌سازی. گاردِ قبلی می‌ماند: شهر فقط زیرِ نامِ یک استانِ واقعی نوشته می‌شود. */
	$valid_parents = array_flip( array_values( $id2name ) );
	foreach ( (array) $cities as $pid => $list ) {
		$prov = $id2name[ (string) $pid ] ?? '';
		if ( '' === $prov || ! isset( $valid_parents[ $prov ] ) ) {
			continue;
		}
		foreach ( (array) $list as $c ) {
			$c = trim( (string) $c );
			if ( '' !== $c && pz_geo_add( 'city', $prov, $c ) ) {
				++$ac;
			}
		}
	}
	pz_geo_dedupe();
	$zero = array();
	foreach ( $id2name as $pid => $nm ) {
		if ( empty( $cities[ (string) $pid ] ) ) {
			$zero[] = $nm;
		}
	}
	return array( $ap, $ac, $zero );
}
