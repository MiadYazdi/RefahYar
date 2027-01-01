<?php
/**
 * ⚙️ تنظیمات رفاه‌یار — صفحهٔ مادر — نسخه ۵.۷.۰
 *
 * خواستهٔ کارفرما (۱۲ مهر ۱۴۰۵):
 *   «توی پیشخوان تنظیمات را درست کن. هرچه مربوط به خودش باشد داخل خودش؛
 *    تنظیمات امنیت داخل امنیت. مثلاً کد ملی کسی که می‌خواهد با رمز ثابت وارد شود
 *    چه ربطی به خودرو دارد؟ بگذار داخل سامانه خدمات کارکنان.
 *    و تمام تنظیمات داخل یک جا هم باشد.»
 *
 * دو کار:
 *   ۱ هر تنظیم زیر سامانهٔ خودش (جابه‌جایی «ورود بدون پیامک» از خودرو
 *     به سامانهٔ خدمات کارکنان)
 *   ۲ این صفحه: فهرست کامل همهٔ تنظیمات سامانه در یک جا، با لینک مستقیم
 *     به هر بخش — تا کارفرما دیگر دنبال منو نگردد.
 *
 * @package RefahYar
 * @since   5.7.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) منو
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_menu', function () {

	add_menu_page(
		'تنظیمات رفاه‌یار',
		'تنظیمات رفاه‌یار',
		'manage_options',
		'pz-settings',
		'pz_settings_hub_page',
		'dashicons-admin-generic',
		26
	);
}, 8 );


/* ═══════════════════════════════════════════════════
 *  ۲) نقشهٔ تنظیمات — تنها منبع حقیقت
 * ═══════════════════════════════════════════════════ */

/**
 * هر سامانه، تنظیم‌هایش و نشانی صفحه‌اش.
 *
 * برای سامانهٔ تازه فقط یک ردیف اینجا اضافه می‌شود.
 */
function pz_settings_map() {

	$map = [

		'svc' => [
			'title' => '🧰 سامانه خدمات کارکنان سازمان',
			'desc'  => 'فعال بودن سامانه · نشانی صفحه · پیامک · دسترسی کارت‌ها · ورود بدون پیامک',
			'items' => [
				[ 'فهرست کارکنان سازمان (چه کسی وارد شود)', 'admin.php?page=pz-people' ],
				[ '⚙️ فعال بودن سامانه و نشانی صفحه',        'admin.php?page=pz-people&tab=panel' ],
				[ 'دسترسی کارت‌ها (خودرو · نظرسنجی اماکن)',  'admin.php?page=pz-people&tab=fac' ],
				[ '📩 تنظیمات پیامک (ورود · کد · درگاه)',    'admin.php?page=pz-survey-sms' ],
				[ '🧪 ورود بدون پیامک (کد ثابت)',            'admin.php?page=pz-people&tab=login' ],
			],
		],

		'car' => [
			'title' => '🚗 خرید خودرو',
			'desc'  => 'باز/بسته بودن ثبت‌نام خودرو · مبلغ · مدارک · افراد مجاز · خودروها',
			'items' => [
				[ 'تنظیمات سامانهٔ خودرو', 'admin.php?page=pz-car-settings' ],
				[ 'افراد مجاز ثبت‌نام',    'admin.php?page=pz-car-people' ],
				[ 'گزارش خرید خودرو',      'admin.php?page=pz-car' ],
			],
		],

		'hr' => [
			'title' => '📊 سامانه خدمات کارکنان رفاه‌یار',
			'desc'  => 'متن‌ها · پرسش‌های تشریحی · قواعد · نمره‌دهی · دوره‌ها · روشن/خاموش وضعیت سامانه و نبض بیرونی',
			'items' => [
				[ 'تنظیمات سامانه خدمات کارکنان رفاه‌یار (و روشن/خاموش وضعیت سامانه)', 'admin.php?page=pz-hr-settings' ],
				[ 'شاخص‌ها و فرم‌ها',                       'admin.php?page=pz-hr-kpi' ],
				[ 'دوره‌های ارزیابی',                       'admin.php?page=pz-hr-periods' ],
			],
		],

		'fac' => [
			'title' => '🏨 نظرسنجی اماکن',
			'desc'  => 'روشن/خاموش · منبعِ استان/شهرستان (دو فایل) · فهرست مجاز',
			'items' => [
				[ '📍 استان و شهرستان (وارد کردنِ دو فایل)', 'admin.php?page=pz-people&tab=geo' ],
				[ 'تنظیمات نظرسنجی اماکن', 'admin.php?page=pz-fac' ],
				[ 'فهرست مجاز این کارت',   'admin.php?page=pz-people&tab=fac' ],
			],
		],

		'survey' => [
			'title' => '⭐ نظرسنجی هتل کربلا',
			'desc'  => 'پرسش‌ها · مهمانان مجاز',
			'items' => [
				[ 'تنظیمات نظرسنجی', 'admin.php?page=pz-survey-setup' ],
				[ 'مهمانان مجاز',    'admin.php?page=pz-survey-members' ],
			],
		],

		'backup' => [
			'title' => '💾 پشتیبان دیتابیس',
			'desc'  => 'پشتیبان هفتگی خودکار از کل دیتابیس · دانلود · نگه‌داری ۸ نسخهٔ آخر',
			'items' => [
				[ 'پشتیبان دیتابیس (خودکار و دستی)', 'admin.php?page=pz-backup' ],
			],
		],

		'security' => [
			'title' => '🛡 امنیت سایت',
			'desc'  => 'ورود پیشخوان · XML-RPC · هدرهای امنیتی · نشانی مخفی ورود',
			'items' => [
				[ 'تنظیمات امنیت', 'admin.php?page=pz-security-settings' ],
				[ 'وضعیت امنیت',   'admin.php?page=pz-security' ],
			],
		],

		'site' => [
			'title' => '🎨 ظاهر و محتوای سایت',
			'desc'  => 'رنگ‌ها · فونت · بخش‌های صفحهٔ اصلی · ویجت تماس',
			'items' => [
				[ 'سفارشی‌سازی پوسته', 'customize.php' ],
				[ 'پیام‌های تماس',     'admin.php?page=pz-msg' ],
			],
		],
	];

	return apply_filters( 'pz_settings_map', $map );
}


/* ═══════════════════════════════════════════════════
 *  ۳) صفحه
 * ═══════════════════════════════════════════════════ */

function pz_settings_hub_page() {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );
	?>
	<div class="wrap pz-set-wrap" dir="rtl">
		<h1>⚙️ تنظیمات رفاه‌یار</h1>

		<p class="description" style="font-size:14px;max-width:860px">
			همهٔ تنظیمات سامانه از همین‌جا در دسترس است. هر تنظیم زیر سامانهٔ خودش
			قرار دارد؛ این صفحه فقط نقشهٔ راه است تا دنبال منو نگردید.
		</p>

		<div class="pz-set-grid">
			<?php foreach ( pz_settings_map() as $g ) : ?>
				<div class="pz-set-card">
					<h2><?php echo esc_html( $g['title'] ); ?></h2>
					<p class="pz-set-desc"><?php echo esc_html( $g['desc'] ); ?></p>
					<ul>
						<?php foreach ( $g['items'] as $it ) : ?>
							<li><a href="<?php echo esc_url( admin_url( $it[1] ) ); ?>">
								<?php echo esc_html( $it[0] ); ?> ↩</a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="pz-set-note">
			<b>چه چیزی کجا رفت؟</b>
			<ul>
				<li>🧪 «ورود بدون پیامک (کد ثابت)» از <i>خودرو ← تنظیمات</i> به
					<i>کارکنان سازمان ← ورود بدون پیامک</i> منتقل شد — چون به ورود
					به پنل مربوط است، نه به خرید خودرو.</li>
				<li>🛡 تنظیمات امنیت وردپرس از <i>سامانه خدمات کارکنان رفاه‌یار</i> به
					<i>امنیت سایت ← تنظیمات</i> منتقل شده بود.</li>
			</ul>
		</div>
	</div>

	<style>
	.pz-set-grid{display:grid;gap:14px;margin-top:18px;
	  grid-template-columns:repeat(auto-fit,minmax(290px,1fr))}
	.pz-set-card{background:linear-gradient(135deg,#ffffff,#f1f7f6);
	  border:1px solid #dcdcde;border-radius:14px;padding:16px 18px;
	  box-shadow:0 2px 12px rgba(16,42,67,.06)}
	.pz-set-card h2{margin:0 0 4px;font-size:16px}
	.pz-set-desc{margin:0 0 10px;color:#50575e;font-size:12.5px}
	.pz-set-card ul{margin:0;padding:0;list-style:none}
	.pz-set-card li{padding:5px 0;border-top:1px dashed #e3e9f0}
	.pz-set-card li a{text-decoration:none;font-size:13px;font-weight:600}
	.pz-set-note{margin-top:20px;max-width:900px;background:#fff8e5;
	  border:1px solid #f0dcae;border-radius:13px;padding:14px 18px;font-size:13px}
	.pz-set-note ul{margin:8px 0 0;padding-inline-start:18px}
	.pz-set-note li{margin:4px 0}
	body.pz-dark-admin .pz-set-card{background:linear-gradient(135deg,#242d37,#1a2027);
	  border-color:#333d49;color:#dfe6ee}
	body.pz-dark-admin .pz-set-desc{color:#9fb0c0}
	body.pz-dark-admin .pz-set-card li{border-color:#333d49}
	body.pz-dark-admin .pz-set-note{background:#2a2518;border-color:#4a3f22;color:#f0dcae}
	</style>
	<?php
}
