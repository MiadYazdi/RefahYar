<?php
/**
 * Template Name: درباره ما
 *
 * قالب صفحه «درباره ما»
 *
 * ترتیب و نمایش بخش‌ها از:
 *   نمایش ← سفارشی‌سازی ← 🧩 چیدمان صفحه درباره ما
 *
 * محتوای هر بخش از:
 *   نمایش ← سفارشی‌سازی ← 📖 صفحه درباره ما
 *
 * هدر و فوتر دقیقاً همان صفحه اصلی است.
 *
 * @package RefahYar
 * @since   1.5.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // 🔒 جلوگیری از اجرای مستقیم فایل — نسخه ۶.۸.۰
}


get_header();

$pz_ab_sections = pz_about_active_sections();
$pz_ab_first    = reset( $pz_ab_sections );
?>

<main class="page">

	<?php
	/* اسلایدشو اگر اول باشد، بیرون از container می‌آید (تمام‌عرض) */
	if ( $pz_ab_first === 'slider' ) {
		get_template_part( 'template-parts/about', 'slider' );
	}
	?>

	<div class="container pz-about-wrap">
		<?php
		foreach ( $pz_ab_sections as $pz_sec ) {

			/* اسلایدشو اگر اول بوده، دوباره رندر نشود */
			if ( $pz_sec === 'slider' && $pz_ab_first === 'slider' ) continue;

			get_template_part( 'template-parts/about', $pz_sec );
		}

		/* ---------- محتوای دلخواه برگه ---------- */
		while ( have_posts() ) : the_post();
			$pz_content = trim( get_the_content() );
			if ( $pz_content !== '' ) : ?>
				<section class="section">
					<article class="entry-content reveal">
						<?php
						the_content();
						wp_link_pages( [
							'before' => '<div class="page-links">',
							'after'  => '</div>',
						] );
						?>
					</article>
				</section>
			<?php endif;
		endwhile;
		?>

		<?php pz_render_buttons( 'about' ); ?>
	</div>

</main>

<?php get_footer(); ?>
