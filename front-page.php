<?php
/**
 * صفحه اصلی — بخش‌ها بر اساس تنظیمات کاربر چیده می‌شوند
 *
 * ترتیب و نمایش هر بخش از:
 * نمایش ← سفارشی‌سازی ← تنظیمات رفاه‌یار ← چیدمان بخش‌ها
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // 🔒 جلوگیری از اجرای مستقیم فایل — نسخه ۶.۸.۰
}


get_header();
?>

<main class="page">
	<div class="container">
		<?php
		foreach ( pz_active_sections() as $section ) {
			get_template_part( 'template-parts/section', $section );
		}
		?>
	</div>
</main>

<?php get_footer(); ?>
