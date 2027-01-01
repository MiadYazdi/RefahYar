<?php
/**
 * اخبار تصویری رفاه‌یار — جدول اختصاصی، مسیرهای عمومی و منوی اصلی.
 * @package RefahYar
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! defined( 'PZ_NEWS_DB_VERSION' ) ) define( 'PZ_NEWS_DB_VERSION', '5' );

function pz_news_table() {
	global $wpdb;
	return $wpdb->prefix . 'pz_news_items';
}

/** ایجاد/ارتقای فقط جدول اختصاصی اخبار؛ نسخه فقط پس از تأیید ساخت ثبت می‌شود. */
function pz_news_install() {
	global $wpdb;
	if ( ! function_exists( 'dbDelta' ) ) {
		$upgrade = ABSPATH . 'wp-admin/includes/upgrade.php';
		if ( file_exists( $upgrade ) ) require_once $upgrade;
	}
	if ( ! function_exists( 'dbDelta' ) ) {
		update_option( 'pz_news_db_error', 'فایل ارتقای دیتابیس WordPress در دسترس نیست.', false );
		return false;
	}

	$table   = pz_news_table();
	$charset = $wpdb->get_charset_collate();
	$sql = "CREATE TABLE {$table} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		title VARCHAR(2000) NOT NULL,
		lead_text TEXT NOT NULL,
		source_text VARCHAR(2000) NOT NULL DEFAULT '',
		content LONGTEXT NOT NULL,
		category VARCHAR(40) NOT NULL DEFAULT 'image',
		image_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		video_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		featured_media VARCHAR(10) NOT NULL DEFAULT 'image',
		published_at DATETIME NOT NULL,
		created_at DATETIME NOT NULL,
		updated_at DATETIME NOT NULL,
		PRIMARY KEY  (id),
		KEY published_at (published_at),
		KEY category (category)
	) {$charset};";

	$wpdb->last_error = '';
	dbDelta( $sql );
	if ( ! pz_news_table_ready() ) {
		/* اگر dbDelta در این هاست جدول را نساخت، یک بار SQL استاندارد هم اجرا می‌شود. */
		$fallback = preg_replace( '/^CREATE TABLE /', 'CREATE TABLE IF NOT EXISTS ', $sql );
		$wpdb->query( $fallback );
	}
	if ( ! pz_news_table_ready() ) {
		$error = trim( (string) $wpdb->last_error );
		update_option( 'pz_news_db_error', $error !== '' ? $error : 'ساخت/ارتقای جدول انجام نشد؛ مجوز CREATE/ALTER دیتابیس را بررسی کنید.', false );
		return false;
	}

	/* ارتقا از طرح قدیمی احتمالی؛ دادهٔ لید قبلی در ستون امن lead_text نگه داشته می‌شود. */
	$columns = (array) $wpdb->get_col( "SHOW COLUMNS FROM `{$table}`", 0 ); // phpcs:ignore WordPress.DB.PreparedSQL
	if ( in_array( 'lead', $columns, true ) && in_array( 'lead_text', $columns, true ) ) {
		$wpdb->query( "UPDATE `{$table}` SET lead_text = `lead` WHERE lead_text = '' AND `lead` <> ''" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
	update_option( 'pz_news_db_version', PZ_NEWS_DB_VERSION, false );
	delete_option( 'pz_news_db_error' );
	return true;
}

function pz_news_maybe_install() {
	if ( get_option( 'pz_news_db_version' ) !== PZ_NEWS_DB_VERSION || ! pz_news_table_exists() ) pz_news_install();
}

function pz_news_table_exists() {
	global $wpdb;
	$table = pz_news_table();
	$like  = method_exists( $wpdb, 'esc_like' ) ? $wpdb->esc_like( $table ) : $table;
	return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $like ) ) === $table;
}

function pz_news_table_ready() {
	if ( ! pz_news_table_exists() ) return false;
	global $wpdb;
	$columns = (array) $wpdb->get_col( 'SHOW COLUMNS FROM `' . pz_news_table() . '`', 0 ); // phpcs:ignore WordPress.DB.PreparedSQL
	return count( array_intersect( [ 'id', 'title', 'lead_text', 'source_text', 'content', 'category', 'image_id', 'video_id', 'featured_media', 'published_at' ], $columns ) ) === 10;
}
add_action( 'after_switch_theme', 'pz_news_install' );
add_action( 'init', 'pz_news_maybe_install', 2 );

/** پاک‌سازی HTML متن خبر با حفظ ویژگی‌های style فقط از طریق فیلتر CSS امن KSES. */
function pz_news_kses_rich( $html ) {
	$allowed = wp_kses_allowed_html( 'post' );
	foreach ( [ 'span', 'p', 'div', 'h1', 'h2', 'h3', 'h4', 'blockquote', 'li' ] as $tag ) {
		if ( isset( $allowed[ $tag ] ) && is_array( $allowed[ $tag ] ) ) $allowed[ $tag ]['style'] = true;
	}
	return wp_kses( (string) $html, $allowed );
}

/** یک فهرست واحد برای برچسب‌ها، آرشیو، منوی هدر و فرم مدیریت. */
function pz_news_default_categories() {
	return [ 'image' => 'اخبار تصویری', 'event' => 'همایش‌ها و نمایشگاه‌ها' ];
}

function pz_news_categories() {
	$categories = pz_news_default_categories();
	$stored = get_option( 'pz_news_categories', [] );
	if ( ! is_array( $stored ) ) return $categories;
	foreach ( $stored as $slug => $label ) {
		$slug = sanitize_key( (string) $slug );
		$label = sanitize_text_field( (string) $label );
		if ( preg_match( '/^[a-z][a-z0-9-]{0,39}$/', $slug ) && $label !== '' ) $categories[ $slug ] = $label;
	}
	return $categories;
}

function pz_news_category_label( $slug ) {
	$categories = pz_news_categories();
	return $categories[ $slug ] ?? $categories['image'];
}

function pz_news_category_path_slug( $category ) {
	if ( $category === 'image' ) return '';
	if ( $category === 'event' ) return 'events'; // حفظ مسیر عمومی قدیمی
	return $category;
}

function pz_news_register_rewrites() {
	add_rewrite_rule( '^news/?$', 'index.php?pz_news=1&pz_news_category=image', 'top' );
	foreach ( pz_news_categories() as $category => $label ) {
		$path = pz_news_category_path_slug( $category );
		if ( $path === '' ) continue;
		add_rewrite_rule( '^news/' . preg_quote( $path, '#' ) . '/?$', 'index.php?pz_news=1&pz_news_category=' . $category, 'top' );
	}
	add_rewrite_rule( '^news/([0-9]+)/?$', 'index.php?pz_news_id=$matches[1]', 'top' );
	if ( get_option( 'pz_news_rewrite_version' ) !== '3' ) {
		flush_rewrite_rules( false );
		update_option( 'pz_news_rewrite_version', '3', false );
	}
}
add_action( 'init', 'pz_news_register_rewrites', 1 );

function pz_news_query_vars( $vars ) {
	$vars[] = 'pz_news';
	$vars[] = 'pz_news_id';
	$vars[] = 'pz_news_category';
	return $vars;
}
add_filter( 'query_vars', 'pz_news_query_vars' );

function pz_news_archive_url( $category = 'image' ) {
	$categories = pz_news_categories();
	if ( ! isset( $categories[ $category ] ) ) $category = 'image';
	if ( get_option( 'permalink_structure' ) ) {
		$path = pz_news_category_path_slug( $category );
		return home_url( '/news/' . ( $path !== '' ? $path . '/' : '' ) );
	}
	return add_query_arg( [ 'pz_news' => '1', 'pz_news_category' => $category ], home_url( '/' ) );
}

function pz_news_item_url( $id ) {
	$id = absint( $id );
	if ( get_option( 'permalink_structure' ) ) return home_url( '/news/' . $id . '/' );
	return add_query_arg( 'pz_news_id', $id, home_url( '/' ) );
}

function pz_news_template( $template ) {
	$id = absint( get_query_var( 'pz_news_id' ) );
	if ( $id ) {
		$item = pz_news_get( $id );
		if ( ! $item ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			return get_404_template() ?: $template;
		}
		$GLOBALS['pz_news_current_item'] = $item;
		return PZ_DIR . '/inc/news/single.php';
	}
	if ( get_query_var( 'pz_news' ) ) return PZ_DIR . '/inc/news/archive.php';
	return $template;
}
add_filter( 'template_include', 'pz_news_template', 80 );

function pz_news_document_title( $title ) {
	$id = absint( get_query_var( 'pz_news_id' ) );
	if ( $id && ! empty( $GLOBALS['pz_news_current_item']->title ) ) {
		return sanitize_text_field( $GLOBALS['pz_news_current_item']->title ) . ' | ' . get_bloginfo( 'name' );
	}
	if ( get_query_var( 'pz_news' ) ) {
		$section_title = pz_news_category_label( sanitize_key( get_query_var( 'pz_news_category' ) ) );
		return $section_title . ' | ' . get_bloginfo( 'name' );
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'pz_news_document_title' );

function pz_news_body_class( $classes ) {
	if ( get_query_var( 'pz_news_id' ) ) $classes[] = 'pz-news-single';
	elseif ( get_query_var( 'pz_news' ) ) {
		$classes[] = 'pz-news-archive';
		$category = sanitize_key( get_query_var( 'pz_news_category' ) );
		if ( isset( pz_news_categories()[ $category ] ) ) $classes[] = 'pz-news-' . sanitize_html_class( $category );
	}
	return $classes;
}
add_filter( 'body_class', 'pz_news_body_class' );

function pz_news_enqueue_assets() {
	if ( ! get_query_var( 'pz_news' ) && ! get_query_var( 'pz_news_id' ) ) return;
	$path = PZ_DIR . '/assets/css/news.css';
	wp_enqueue_style( 'pz-news', PZ_URI . '/assets/css/news.css', [ 'pz-main' ], file_exists( $path ) ? filemtime( $path ) : PZ_VERSION );
}
add_action( 'wp_enqueue_scripts', 'pz_news_enqueue_assets', 30 );

function pz_news_get( $id ) {
	if ( ! pz_news_table_ready() ) return null;
	global $wpdb;
	$table = pz_news_table();
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", absint( $id ) ) );
}

/** خواندن فهرست یک بخش و جست‌وجوی مستقل در تیتر، لید و متن کامل. */
function pz_news_archive_items( $filters = [], $page = 1, $per_page = 12, $category = 'image' ) {
	if ( ! pz_news_table_ready() ) return [ 'items' => [], 'total' => 0, 'page' => 1, 'pages' => 0 ];
	global $wpdb;
	$table = pz_news_table();
	$categories = pz_news_categories();
	if ( ! isset( $categories[ $category ] ) ) $category = 'image';
	$where = [ 'category = %s' ];
	$args  = [ $category ];
	foreach ( [ 'title' => 'title', 'lead' => 'lead_text', 'body' => 'content' ] as $key => $column ) {
		$value = sanitize_text_field( (string) ( $filters[ $key ] ?? '' ) );
		if ( $value === '' ) continue;
		$where[] = "{$column} LIKE %s";
		$args[]  = '%' . $wpdb->esc_like( $value ) . '%';
	}
	$where_sql = $where ? ' WHERE ' . implode( ' AND ', $where ) : '';
	$count_sql = "SELECT COUNT(*) FROM {$table}{$where_sql}";
	$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( $count_sql, $args ) ) : $wpdb->get_var( $count_sql ) );

	$page     = max( 1, absint( $page ) );
	$per_page = min( 48, max( 1, absint( $per_page ) ) );
	$offset   = ( $page - 1 ) * $per_page;
	$list_sql = "SELECT * FROM {$table}{$where_sql} ORDER BY published_at DESC, id DESC LIMIT %d OFFSET %d";
	$list_args = array_merge( $args, [ $per_page, $offset ] );
	$items = $wpdb->get_results( $wpdb->prepare( $list_sql, $list_args ) );
	return [
		'items' => is_array( $items ) ? $items : [],
		'total' => $total,
		'page'  => $page,
		'pages' => (int) ceil( $total / $per_page ),
	];
}

function pz_news_format_date( $datetime ) {
	$ymd = substr( (string) $datetime, 0, 10 );
	if ( ! preg_match( '/^\\d{4}-\\d{2}-\\d{2}$/', $ymd ) ) return '';
	$jalali = function_exists( 'pz_fac_to_jalali' ) ? pz_fac_to_jalali( $ymd ) : $ymd;
	return strtr( $jalali, [
		'0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹',
	] );
}

function pz_news_normalize_menu_title( $title ) {
	$title = wp_strip_all_tags( (string) $title );
	$title = str_replace( [ 'ي', 'ك', 'ۀ', 'ة', 'ـ' ], [ 'ی', 'ک', 'ه', 'ه', '' ], $title );
	$title = preg_replace( '/[\s\x{200c}\-–—_]+/u', '', $title );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $title, 'UTF-8' ) : strtolower( $title );
}

function pz_news_menu_target_key( $title ) {
	$normal = pz_news_normalize_menu_title( $title );
	foreach ( pz_news_categories() as $key => $label ) {
		if ( pz_news_normalize_menu_title( $label ) === $normal ) return $key;
	}
	$event_aliases = [ 'همایش و نمایشگاه', 'همایشها و نمایشگاهها' ];
	foreach ( $event_aliases as $label ) {
		if ( pz_news_normalize_menu_title( $label ) === $normal ) return 'event';
	}
	return '';
}

function pz_news_menu_node( $id, $parent, $title, $url, $order, $classes = [] ) {
	return (object) [
		'ID' => $id, 'db_id' => $id, 'menu_item_parent' => $parent,
		'object_id' => absint( $id ), 'object' => 'custom', 'type' => 'custom',
		'type_label' => 'لینک سفارشی', 'title' => $title, 'url' => $url,
		'target' => '', 'attr_title' => '', 'description' => '', 'classes' => $classes,
		'xfn' => '', 'current' => false, 'current_item_parent' => false,
		'current_item_ancestor' => false, 'menu_order' => $order,
	];
}

/**
 * ساخت زیرمنوی همهٔ بخش‌ها از فهرست مشترک؛ تغییر منوی وردپرس در دیتابیس ذخیره/بازنویسی نمی‌شود.
 */
function pz_news_primary_menu( $items, $args ) {
	if ( empty( $args->theme_location ) || $args->theme_location !== 'primary' ) return $items;

	/* The news archive uses custom rewrite vars, so WordPress cannot infer the active menu item. */
	$is_news_view = (bool) ( get_query_var( 'pz_news' ) || absint( get_query_var( 'pz_news_id' ) ) );
	if ( $is_news_view ) {
		$stale_current_classes = [ 'current-menu-item', 'current_page_item', 'current-menu-parent', 'current-menu-ancestor', 'current_page_parent', 'current_page_ancestor' ];
		foreach ( $items as $item ) {
			$item->classes = array_values( array_diff( (array) ( $item->classes ?? [] ), $stale_current_classes ) );
			$item->current = false;
			$item->current_item_parent = false;
			$item->current_item_ancestor = false;
		}
	}

	$labels = pz_news_categories();

	$parent = null;
	$used = [];
	foreach ( $items as $item ) {
		$normal = pz_news_normalize_menu_title( $item->title ?? '' );
		if ( $normal === pz_news_normalize_menu_title( 'اخبار' ) && ! $parent ) $parent = $item;
		$key = pz_news_menu_target_key( $item->title ?? '' );
		if ( $key ) $used[ $key ] = $item;
	}

	$parent_id = $parent ? (int) $parent->ID : -91234001;
	if ( $parent ) {
		$parent->title = 'اخبار';
		$parent->url = pz_news_archive_url( 'image' );
		$parent->menu_item_parent = 0;
		$parent->menu_order = 999999;
		$parent->classes = array_values( array_unique( array_merge( (array) $parent->classes, [ 'pz-news-nav-parent', 'menu-item-has-children' ] ) ) );
	} else {
		$parent = pz_news_menu_node( $parent_id, 0, 'اخبار', pz_news_archive_url( 'image' ), 999999, [ 'pz-news-nav-parent', 'menu-item-has-children' ] );
	}
	if ( $is_news_view ) {
		$parent->current = true;
		$parent->classes = array_values( array_unique( array_merge( (array) ( $parent->classes ?? [] ), [ 'pz-news-nav-active', 'current-menu-item' ] ) ) );
	}

	$children = [];
	$order = 1;
	foreach ( $labels as $key => $label ) {
		$child = $used[ $key ] ?? null;
		$url = pz_news_archive_url( $key );
		if ( $child && isset( $child->ID, $child->menu_item_parent ) ) {
			$child->title = $labels[ $key ];
			$child->url = $url;
			$child->menu_item_parent = $parent_id;
			$child->menu_order = $order;
			$child->classes = array_values( array_unique( array_merge( (array) ( $child->classes ?? [] ), [ 'pz-news-nav-child' ] ) ) );
			$children[] = $child;
		} else {
			$children[] = pz_news_menu_node( -91234001 - $order, $parent_id, $labels[ $key ], $url, $order, [ 'pz-news-nav-child' ] );
		}
		$order++;
	}

	/* گزینهٔ مناقصه/مزایده زیرمنوی اخبار نیست؛ اگر قبلاً زیر اخبار بوده، مستقل می‌ماند. */
	$tender_titles = [ 'مناقصه‌ها و مزایده‌ها', 'مناقصات و مزایدات', 'مناقصه و مزایده', 'مناقصات و مزایده‌ها' ];
	$tender_norm = array_map( 'pz_news_normalize_menu_title', $tender_titles );
	$child_ids = [];
	foreach ( $children as $child ) $child_ids[ (int) $child->ID ] = true;
	$old_news_parent_ids = $parent ? [ (int) $parent->ID ] : [];
	foreach ( $used as $child ) $old_news_parent_ids[] = (int) $child->ID;
	foreach ( $items as $item ) {
		$normal = pz_news_normalize_menu_title( $item->title ?? '' );
		if ( in_array( $normal, $tender_norm, true ) && (int) ( $item->menu_item_parent ?? 0 ) === $parent_id ) {
			$item->menu_item_parent = 0;
		}
		/* زیرگزینه‌های ناشناختهٔ قدیمی در ریشه حفظ می‌شوند، نه زیرمنوی دسته‌های اخبار. */
		if ( in_array( (int) ( $item->menu_item_parent ?? 0 ), $old_news_parent_ids, true ) && empty( $child_ids[ (int) $item->ID ] ) ) {
			$item->menu_item_parent = 0;
		}
	}

	$out = [];
	foreach ( $items as $item ) {
		if ( (int) $item->ID === $parent_id ) continue;
		$key = pz_news_menu_target_key( $item->title ?? '' );
		if ( $key && isset( $used[ $key ] ) && (int) $item->ID === (int) $used[ $key ]->ID ) continue;
		$out[] = $item;
	}
	/* در نوار RTL، عضو آخر در سمت انتهاییِ بعد از «تماس با ما» قرار می‌گیرد. */
	$out[] = $parent;
	foreach ( $children as $child ) $out[] = $child;
	return $out;
}
add_filter( 'wp_nav_menu_objects', 'pz_news_primary_menu', 30, 2 );
