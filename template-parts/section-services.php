<?php
/**
 * بخش کارت‌های خدمات
 * @package RefahYar
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$count = (int) pz_get( 'pz_srv_count', 6 );
$cards = [];
for ( $i = 1; $i <= $count; $i++ ) {
	if ( $t = pz_get( "pz_srv{$i}_title" ) ) {
		$cards[] = [ 'i' => pz_get( "pz_srv{$i}_icon" ), 't' => $t, 'd' => pz_get( "pz_srv{$i}_desc" ) ];
	}
}
if ( ! $cards ) return;
?>
<section class="section" id="services">
	<?php if ( pz_get( 'pz_srv_title' ) || pz_get( 'pz_srv_sub' ) ) : ?>
		<div class="sec-head">
			<?php if ( $v = pz_get( 'pz_srv_title' ) ) : ?>
				<h2 class="reveal"><?php echo esc_html( $v ); ?></h2>
			<?php endif; ?>
			<?php if ( $v = pz_get( 'pz_srv_sub' ) ) : ?>
				<p class="reveal"><?php echo esc_html( $v ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="srv-grid">
		<?php foreach ( $cards as $c ) : ?>
			<div class="srv-card reveal">
				<div class="ico"><?php echo esc_html( $c['i'] ); ?></div>
				<h3><?php echo esc_html( $c['t'] ); ?></h3>
				<p><?php echo esc_html( $c['d'] ); ?></p>
			</div>
		<?php endforeach; ?>
	</div>
	<?php pz_render_buttons( "services" ); ?>
</section>
