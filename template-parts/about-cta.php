<?php
/**
 * بخش دعوت به اقدام — صفحه «درباره ما»
 *
 * از همان کلاس .cta-box صفحه اصلی استفاده می‌کند تا ظاهر یکسان بماند.
 *
 * @package RefahYar
 * @since   1.5.1
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! pz_btn_on( 'pz_ab_cta_on' ) ) return;

$title = pz_get( 'pz_ab_cta_title' );
$text  = pz_get( 'pz_ab_cta_text' );
$btn   = pz_get( 'pz_ab_cta_btn' );

if ( ! $title && ! $text && ! $btn ) return;
?>
<section class="section" id="ab-cta">
	<div class="cta-box reveal">
		<?php if ( $title ) : ?>
			<h2><?php echo esc_html( $title ); ?></h2>
		<?php endif; ?>
		<?php if ( $text ) : ?>
			<p><?php echo esc_html( $text ); ?></p>
		<?php endif; ?>
		<?php if ( $btn ) : ?>
			<?php pz_button( $btn, pz_get( 'pz_ab_cta_url' ), 'cta', pz_btn_icon( 'pz_ab_cta_btn', '↗' ) ); ?>
		<?php endif; ?>
	</div>
</section>
