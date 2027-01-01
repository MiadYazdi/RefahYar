<?php
/**
 * صفحه ۴۰۴
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // 🔒 جلوگیری از اجرای مستقیم فایل — نسخه ۶.۸.۰
}


get_header();
?>

<main class="page">
	<div class="container" style="padding:100px 24px;text-align:center">
		<div style="font-size:100px;font-weight:800;color:var(--brand);line-height:1">۴۰۴</div>
		<h1 style="margin:20px 0 14px"><?php esc_html_e( 'صفحه پیدا نشد', 'refahyar' ); ?></h1>
		<p style="color:var(--muted);margin-bottom:30px">
			<?php esc_html_e( 'صفحه‌ای که دنبالش هستید وجود ندارد یا منتقل شده است.', 'refahyar' ); ?>
		</p>
		<?php pz_button( 'بازگشت به صفحه اصلی', home_url( '/' ), 'filled', pz_btn_icon( 'pz_404_btn', '←' ) ); ?>
	</div>
</main>

<?php get_footer(); ?>
