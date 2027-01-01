<?php
/**
 * 🔐 «دسترسی‌ها» — یک جا برای همهٔ فهرست‌های مجاز — نسخه ۶.۱.۰
 *
 * خواستهٔ کارفرما:
 *   «همهٔ تنظیمات دسترسی‌ها رو بزار یک‌جا و مشخص؛ مثلاً بنویس دسترسی‌ها،
 *    بعد باز بشه: دسترسی ارزیابی، دسترسی اماکن … این‌جوری تو پیشخوان باشه.»
 *
 * یک منوی مادر با زیرمنو برای هر دسترسی + یک صفحهٔ فهرست کارت‌دار.
 * 🔴 هیچ صفحه‌ای دوباره‌نویسی نشد؛ همان صفحه‌های موجود اینجا هم در
 *    دسترس‌اند (اسلاگ‌ها دست‌نخورده، پس هیچ پیوندی نمی‌شکند).
 *
 * افزودن کارت تازه فقط با فیلتر pz_access_map.
 *
 * @package RefahYar
 * @since   6.1.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) نقشهٔ دسترسی‌ها — تنها منبع حقیقت
 * ═══════════════════════════════════════════════════ */

function pz_access_map() {

	$map = [

		'login' => [
			'title' => 'دسترسی ورود کارکنان',
			'icon'  => '🚪',
			'desc'  => 'چه کسی می‌تواند وارد سامانهٔ خدمات کارکنان شود (فهرست کارکنان سازمان)',
			'page'  => 'admin.php?page=pz-people',
			'count' => 'pz_access_count_people',
		],

		'fac' => [
			'title' => 'دسترسی نظرسنجی اماکن',
			'icon'  => '🏨',
			'desc'  => 'چه کسی کارت نظرسنجی اماکن را می‌بیند · کلید «برای همه باز باشد»',
			'page'  => 'admin.php?page=pz-people&tab=fac',
			'count' => 'pz_access_count_fac',
		],

		'car' => [
			'title' => 'دسترسی خرید خودرو',
			'icon'  => '🚗',
			'desc'  => 'فهرست افراد مجاز ثبت‌نام خودرو',
			'page'  => 'admin.php?page=pz-car-people',
			'count' => 'pz_access_count_car',
		],

		'hr' => [
			'title' => 'دسترسی سامانه خدمات کارکنان رفاه‌یار',
			'icon'  => '📊',
			'desc'  => 'کارکنان و مدیران سامانه خدمات کارکنان رفاه‌یار (ارزیابی عملکرد)',
			'page'  => 'admin.php?page=pz-hr-staff',
			'count' => 'pz_access_count_hr',
		],

		'survey' => [
			'title' => 'دسترسی نظرسنجی هتل کربلا',
			'icon'  => '⭐',
			'desc'  => 'مهمانان مجاز برای پر کردن نظرسنجی هتل',
			'page'  => 'admin.php?page=pz-survey-members',
			'count' => 'pz_access_count_survey',
		],

		'devcode' => [
			'title' => 'ورود بدون پیامک',
			'icon'  => '🧪',
			'desc'  => 'کد ملی‌هایی که با کد ثابت وارد می‌شوند (بدون مصرف پیامک)',
			'page'  => 'admin.php?page=pz-people&tab=login',
			'count' => 'pz_access_count_devcode',
		],

		'locks' => [
			'title' => 'قفل‌های ورود',
			'icon'  => '🔒',
			'desc'  => 'نشانی‌هایی که به‌خاطر تلاش ناموفق قفل شده‌اند — باز کردن دستی',
			'page'  => 'admin.php?page=pz-hr-locks',
			'count' => 'pz_access_count_locks',
		],
	];

	return apply_filters( 'pz_access_map', $map );
}


/* ═══════════════════════════════════════════════════
 *  ۲) شمارنده‌ها — هر کدام با محافظ، تا اگر سامانه‌ای نبود صفحه نشکند
 * ═══════════════════════════════════════════════════ */

function pz_access_count_people() {
	if ( ! function_exists( 'pz_people_counts' ) ) return null;
	$c = pz_people_counts();
	return (int) ( $c['active'] ?? 0 );
}

function pz_access_count_fac() {
	if ( function_exists( 'pz_acc_open_all' ) && pz_acc_open_all( 'fac' ) ) return 'همه';
	return function_exists( 'pz_acc_count' ) ? (int) pz_acc_count( 'fac' ) : null;
}

function pz_access_count_car() {
	if ( ! function_exists( 'pz_car_people_counts' ) ) return null;
	$c = pz_car_people_counts();
	return (int) ( $c['all'] ?? $c['total'] ?? 0 );
}

function pz_access_count_hr() {
	global $wpdb;
	if ( ! function_exists( 'pz_hr_table' ) ) return null;
	$t = pz_hr_table( 'staff' );
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" );   // phpcs:ignore WordPress.DB
}

function pz_access_count_survey() {
	global $wpdb;
	/* 🔴 درس ۱۰۸ — نام تابع/جدول را حدس نزن: اینجا pz_sv_table_members() است */
	if ( ! function_exists( 'pz_sv_table_members' ) ) return null;
	$t = pz_sv_table_members();
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" );   // phpcs:ignore WordPress.DB
}

function pz_access_count_devcode() {
	return function_exists( 'pz_car_dev_count' ) ? (int) pz_car_dev_count() : null;
}

function pz_access_count_locks() {
	return function_exists( 'pz_hr_locks_all' ) ? count( (array) pz_hr_locks_all() ) : null;
}


/* ═══════════════════════════════════════════════════
 *  ۳) منو
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_menu', function () {

	add_menu_page(
		'دسترسی‌ها',
		'دسترسی‌ها',
		'manage_options',
		'pz-access',
		'pz_access_hub_page',
		'dashicons-privacy',
		28
	);

	/* زیرمنوی اول = خود صفحهٔ فهرست */
	add_submenu_page( 'pz-access', 'همهٔ دسترسی‌ها', 'همهٔ دسترسی‌ها',
		'manage_options', 'pz-access', 'pz_access_hub_page' );

}, 9 );

/* زیرمنوها بعد از همهٔ منوهای دیگر، چون به صفحه‌های آن‌ها اشاره می‌کنند */
add_action( 'admin_menu', function () {

	global $submenu;

	foreach ( pz_access_map() as $key => $m ) {
		$submenu['pz-access'][] = [
			$m['title'],
			'manage_options',
			admin_url( $m['page'] ),
		];
	}
}, 95 );


/* ═══════════════════════════════════════════════════
 *  ۴) صفحه
 * ═══════════════════════════════════════════════════ */

function pz_access_hub_page() {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	$fa = function ( $v ) {
		if ( $v === null ) return '—';
		if ( ! is_numeric( $v ) ) return (string) $v;
		return function_exists( 'pz_sv_fa_num' ) ? pz_sv_fa_num( $v ) : (string) $v;
	};
	?>
	<div class="wrap pz-car-wrap pz-acch" dir="rtl">
		<h1>🔐 دسترسی‌ها</h1>
		<p class="description" style="font-size:14px;margin:6px 0 18px">
			همهٔ فهرست‌های «چه کسی اجازه دارد» یک‌جا. روی هر کارت بزنید تا همان فهرست باز شود.
		</p>

		<div class="pz-acch-grid">
			<?php foreach ( pz_access_map() as $key => $m ) :
				$n = is_callable( $m['count'] ?? '' ) ? call_user_func( $m['count'] ) : null;
				?>
				<a class="pz-acch-card" href="<?php echo esc_url( admin_url( $m['page'] ) ); ?>">
					<span class="ic"><?php echo esc_html( $m['icon'] ); ?></span>
					<span class="tx">
						<b><?php echo esc_html( $m['title'] ); ?></b>
						<em><?php echo esc_html( $m['desc'] ); ?></em>
					</span>
					<span class="n"><?php echo esc_html( $fa( $n ) ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>

	<style>
	.pz-acch-grid{display:grid;gap:14px;max-width:1100px;
		grid-template-columns:repeat(auto-fit,minmax(330px,1fr))}
	.pz-acch-card{display:flex;align-items:center;gap:14px;text-decoration:none;
		background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:16px 18px;
		color:#1d2327;transition:.18s;box-shadow:0 1px 2px rgba(0,0,0,.04)}
	.pz-acch-card:hover{border-color:#2e9f8b;box-shadow:0 4px 14px rgba(46,159,139,.16);
		transform:translateY(-2px);color:#1d2327}
	.pz-acch-card .ic{font-size:26px;flex:0 0 auto}
	.pz-acch-card .tx{flex:1 1 auto;min-width:0}
	.pz-acch-card .tx b{display:block;font-size:15px;margin-bottom:3px}
	.pz-acch-card .tx em{display:block;font-style:normal;font-size:12.5px;color:#646970;line-height:1.8}
	.pz-acch-card .n{flex:0 0 auto;min-width:46px;text-align:center;font-weight:700;
		background:rgba(46,159,139,.12);color:#1d6e5f;border-radius:999px;padding:4px 12px;font-size:13px}
	body.pz-dark-admin .pz-acch-card{background:#1e2a30;border-color:#2c3b44;color:#e6f0f3}
	body.pz-dark-admin .pz-acch-card .tx em{color:#9fb5bf}
	body.pz-dark-admin .pz-acch-card .n{background:rgba(46,159,139,.2);color:#6fdcc4}
	</style>
	<?php
}
