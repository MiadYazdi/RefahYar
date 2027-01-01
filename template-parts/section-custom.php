<?php
/**
 * بخش دلخواه
 * @package RefahYar
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$html = pz_get( 'pz_custom_html' );
if ( ! $html ) return;
?>
<section class="section" id="custom">
	<?php if ( pz_get( 'pz_custom_title' ) || pz_get( 'pz_custom_sub' ) ) : ?>
		<div class="sec-head">
			<?php if ( $v = pz_get( 'pz_custom_title' ) ) : ?>
				<h2 class="reveal"><?php echo esc_html( $v ); ?></h2>
			<?php endif; ?>
			<?php if ( $v = pz_get( 'pz_custom_sub' ) ) : ?>
				<p class="reveal"><?php echo esc_html( $v ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="custom-sec reveal"><?php echo do_shortcode( wp_kses_post( $html ) ); ?></div>
</section>
