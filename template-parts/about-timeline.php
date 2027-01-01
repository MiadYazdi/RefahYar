<?php
/**
 * بخش خط زمانی صفحه «درباره ما»
 *
 * کارت سال با اسکرول همراه می‌شود (position:sticky) و در مرز
 * مرحله بعدی متوقف می‌گردد — بدون نیاز به جاوااسکریپت.
 *
 * @package RefahYar
 * @since   1.5.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! pz_btn_on( 'pz_ab_tl_on' ) ) return;

$count = (int) pz_get( 'pz_ab_tl_count', 4 );
$count = max( 1, min( 8, $count ) );

/* جمع‌آوری مراحلی که واقعاً محتوا دارند */
$steps = [];
for ( $t = 1; $t <= $count; $t++ ) {
	$year  = pz_get( "pz_ab_tl{$t}_year" );
	$title = pz_get( "pz_ab_tl{$t}_title" );

	$lines = [];
	for ( $l = 1; $l <= 6; $l++ ) {
		if ( $v = pz_get( "pz_ab_tl{$t}_l{$l}" ) ) {
			$lines[] = $v;
		}
	}

	/* مرحله بدون سال و بدون متن نمایش داده نمی‌شود */
	if ( ! $year && ! $title && ! $lines ) continue;

	$steps[] = [
		'year'  => $year,
		'title' => $title,
		'lines' => $lines,
	];
}

if ( ! $steps ) return;

$head_title = pz_get( 'pz_ab_tl_title' );
$head_sub   = pz_get( 'pz_ab_tl_sub' );
?>
<section class="section pz-tl-sec" id="story">

	<?php if ( $head_title || $head_sub ) : ?>
		<div class="sec-head">
			<?php if ( $head_title ) : ?>
				<h2 class="reveal"><?php echo esc_html( $head_title ); ?></h2>
			<?php endif; ?>
			<?php if ( $head_sub ) : ?>
				<p class="reveal"><?php echo esc_html( $head_sub ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="pz-tl">
		<?php foreach ( $steps as $i => $s ) :
			$side = ( $i % 2 === 0 ) ? 'right' : 'left'; ?>

			<div class="pz-tl-item <?php echo esc_attr( $side ); ?> pz-tl-reveal">

				<?php if ( $s['year'] || $s['title'] ) : ?>
					<div class="pz-tl-badge">
						<?php if ( $s['year'] ) : ?>
							<div class="yr"><?php echo esc_html( $s['year'] ); ?></div>
						<?php endif; ?>
						<?php if ( $s['title'] ) : ?>
							<div class="ttl"><?php echo esc_html( $s['title'] ); ?></div>
						<?php endif; ?>
					</div>
				<?php else : ?>
					<div class="pz-tl-badge pz-tl-badge-empty"></div>
				<?php endif; ?>

				<div class="pz-tl-dot" aria-hidden="true"></div>

				<?php if ( $s['lines'] ) : ?>
					<div class="pz-tl-body">
						<ul>
							<?php foreach ( $s['lines'] as $line ) : ?>
								<li><?php echo wp_kses_post( $line ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php else : ?>
					<div class="pz-tl-body pz-tl-empty"></div>
				<?php endif; ?>

			</div>

		<?php endforeach; ?>
	</div>

</section>
