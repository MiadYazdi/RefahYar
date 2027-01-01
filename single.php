<?php
/**
 * قالب تک‌نوشته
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
			<p><?php echo esc_html( get_the_date() ); ?></p>
		</div>

		<div class="container" style="padding-top:60px;padding-bottom:60px;max-width:860px">

			<?php if ( has_post_thumbnail() ) : ?>
				<div class="reveal" style="margin-bottom:30px">
					<?php the_post_thumbnail( 'large', [ 'style' => 'width:100%;border-radius:24px;display:block' ] ); ?>
				</div>
			<?php endif; ?>

			<article class="entry-content reveal">
				<?php
				the_content();
				wp_link_pages( [ 'before' => '<div class="page-links">', 'after' => '</div>' ] );
				?>
			</article>

			<?php if ( comments_open() || get_comments_number() ) : ?>
				<div style="margin-top:40px">
					<?php comments_template(); ?>
				</div>
			<?php endif; ?>

		</div>

	<?php endwhile; ?>
</main>

<?php get_footer(); ?>
