<?php
/**
 * قالب برگه‌ها
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // 🔒 جلوگیری از اجرای مستقیم فایل — نسخه ۶.۸.۰
}


get_header();
?>

<main class="page">
	<?php while ( have_posts() ) : the_post(); ?>

		<div class="page-hero">
			<h1><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</div>

		<div class="container" style="padding-top:60px;padding-bottom:60px">
			<article class="entry-content reveal">
				<?php
				the_content();
				wp_link_pages( [
					'before' => '<div class="page-links">',
					'after'  => '</div>',
				] );
				?>
			</article>
		</div>

	<?php endwhile; ?>
</main>

<?php get_footer(); ?>
