<?php
/**
 * بخش آمار صفحه «درباره ما»
 *
 * @package RefahYar
 * @since   1.5.1
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! pz_btn_on( 'pz_ab_stats_on' ) ) return;

/* فقط کارت‌هایی که عدد یا برچسب دارند */
$cards = [];
for ( $i = 1; $i <= 4; $i++ ) {
	$num   = pz_get( "pz_ab_stat{$i}_num" );
	$label = pz_get( "pz_ab_stat{$i}_label" );
	if ( ! $num && ! $label ) continue;

	$cards[] = [
		'icon'  => pz_get( "pz_ab_stat{$i}_icon" ),
		'num'   => $num,
		'label' => $label,
	];
}

if ( ! $cards ) return;

$title = pz_get( 'pz_ab_stats_title' );
$sub   = pz_get( 'pz_ab_stats_sub' );
?>
<section class="section stats-sec" id="numbers">

	<?php if ( $title || $sub ) : ?>
		<div class="sec-head">
			<?php if ( $title ) : ?>
				<h2 class="reveal"><?php echo esc_html( $title ); ?></h2>
			<?php endif; ?>
			<?php if ( $sub ) : ?>
				<p class="reveal"><?php echo esc_html( $sub ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="srv-grid pz-ab-stats-grid">
		<?php foreach ( $cards as $c ) : ?>
			<div class="price-card reveal">
				<?php if ( $c['icon'] ) : ?>
					<div class="pico"><?php echo esc_html( $c['icon'] ); ?></div>
				<?php endif; ?>
				<?php if ( $c['num'] ) : ?>
					<h3><?php echo esc_html( $c['num'] ); ?></h3>
				<?php endif; ?>
				<?php if ( $c['label'] ) : ?>
					<small><?php echo esc_html( $c['label'] ); ?></small>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>

</section>
