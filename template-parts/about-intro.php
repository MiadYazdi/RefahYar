<?php
/**
 * بخش معرفی صفحه «درباره ما»
 *
 * @package RefahYar
 * @since   1.5.3
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! pz_btn_on( 'pz_ab_intro_on' ) ) return;

$title = pz_get( 'pz_ab_intro_title' );
$p1    = pz_get( 'pz_ab_intro_p1' );
$p2    = pz_get( 'pz_ab_intro_p2' );

if ( ! $title && ! $p1 && ! $p2 ) return;
?>
<section class="section pz-ab-intro" id="intro">

	<?php if ( $title ) : ?>
		<div class="sec-head">
			<h2 class="reveal"><?php echo esc_html( $title ); ?></h2>
		</div>
	<?php endif; ?>

	<?php if ( $p1 || $p2 ) : ?>
		<div class="pz-ab-intro-box reveal">
			<?php if ( $p1 ) : ?>
				<p><?php echo wp_kses_post( $p1 ); ?></p>
			<?php endif; ?>
			<?php if ( $p2 ) : ?>
				<p><?php echo wp_kses_post( $p2 ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

</section>
