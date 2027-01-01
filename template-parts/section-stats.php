<?php
/**
 * بخش آمار
 * @package RefahYar
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$items = [];
for ( $i = 1; $i <= 6; $i++ ) {
	if ( $n = pz_get( "pz_stat{$i}_num" ) ) {
		$items[] = [ 'i' => pz_get( "pz_stat{$i}_icon" ), 'n' => $n, 'l' => pz_get( "pz_stat{$i}_label" ) ];
	}
}
if ( ! $items ) return;
?>
<section class="section stats-sec" id="stats">
	<?php if ( $v = pz_get( 'pz_stats_title' ) ) : ?>
		<div class="sec-head"><h2 class="reveal"><?php echo esc_html( $v ); ?></h2></div>
	<?php endif; ?>

	<div class="pricing">
		<?php foreach ( $items as $s ) : ?>
			<div class="price-card reveal">
				<div class="pico"><?php echo esc_html( $s['i'] ); ?></div>
				<h3><?php echo esc_html( $s['n'] ); ?></h3>
				<p class="amt" style="font-size:15px;font-weight:600"><?php echo esc_html( $s['l'] ); ?></p>
			</div>
		<?php endforeach; ?>
	</div>
	<?php pz_render_buttons( "stats" ); ?>
</section>
