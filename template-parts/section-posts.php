<?php
/**
 * بخش آخرین اخبار
 * @package RefahYar
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$q = new WP_Query( [
	'post_type'           => 'post',
	'posts_per_page'      => (int) pz_get( 'pz_posts_count', 3 ),
	'ignore_sticky_posts' => true,
] );
if ( ! $q->have_posts() ) return;
?>
<section class="section" id="news">
	<div class="sec-head">
		<?php if ( $v = pz_get( 'pz_posts_title' ) ) : ?>
			<h2 class="reveal"><?php echo esc_html( $v ); ?></h2>
		<?php endif; ?>
		<?php if ( $v = pz_get( 'pz_posts_sub' ) ) : ?>
			<p class="reveal"><?php echo esc_html( $v ); ?></p>
		<?php endif; ?>
	</div>

	<div class="posts-grid">
		<?php while ( $q->have_posts() ) : $q->the_post(); ?>
			<article class="post-card reveal">
				<?php if ( has_post_thumbnail() ) : ?>
					<a href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'medium_large' ); ?></a>
				<?php endif; ?>
				<div class="body">
					<div class="meta"><?php echo esc_html( get_the_date() ); ?></div>
					<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
					<p><?php echo esc_html( get_the_excerpt() ); ?></p>
				</div>
			</article>
		<?php endwhile; wp_reset_postdata(); ?>
	</div>
</section>
