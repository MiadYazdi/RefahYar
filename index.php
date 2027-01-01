<?php
/**
 * قالب اصلی — آرشیو و بلاگ
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // 🔒 جلوگیری از اجرای مستقیم فایل — نسخه ۶.۸.۰
}


get_header();
?>

<main class="page">

	<div class="page-hero">
		<h1>
			<?php
			if ( is_home() && ! is_front_page() ) {
				single_post_title();
			} elseif ( is_archive() ) {
				the_archive_title();
			} elseif ( is_search() ) {
				printf( esc_html__( 'نتایج جستجو: %s', 'refahyar' ), '<span>' . get_search_query() . '</span>' );
			} else {
				esc_html_e( 'نوشته‌ها', 'refahyar' );
			}
			?>
		</h1>
	</div>

	<div class="container" style="padding-top:60px;padding-bottom:60px">

		<?php if ( have_posts() ) : ?>

			<div class="posts-grid">
				<?php while ( have_posts() ) : the_post(); ?>
					<article class="post-card reveal">
						<?php if ( has_post_thumbnail() ) : ?>
							<a href="<?php the_permalink(); ?>">
								<?php the_post_thumbnail( 'medium_large' ); ?>
							</a>
						<?php endif; ?>
						<div class="body">
							<div class="meta"><?php echo esc_html( get_the_date() ); ?></div>
							<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<p><?php echo esc_html( get_the_excerpt() ); ?></p>
						</div>
					</article>
				<?php endwhile; ?>
			</div>

			<?php
			the_posts_pagination( [
				'class'     => 'pagination',
				'prev_text' => '→',
				'next_text' => '←',
			] );
			?>

		<?php else : ?>

			<div class="entry-content" style="text-align:center">
				<p><?php esc_html_e( 'هنوز مطلبی منتشر نشده است.', 'refahyar' ); ?></p>
			</div>

		<?php endif; ?>

	</div>
</main>

<?php get_footer(); ?>
