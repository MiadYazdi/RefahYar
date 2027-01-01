<?php
/**
 * بخش فراخوان
 * @package RefahYar
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$title = pz_get( 'pz_cta_title' );
$desc  = pz_get( 'pz_cta_desc' );

/* دکمه فقط وقتی تیک «نمایش دکمه» زده باشد — نسخه ۱.۴.۱ */
$btn = pz_btn_on( 'pz_cta_btn_on' ) ? pz_get( 'pz_cta_btn' ) : '';

/* اگر هر سه خالی باشند بخش رندر نمی‌شود.
   برای خاموش کردن کامل: سفارشی‌سازی ← چیدمان بخش‌ها */
if ( ! $title && ! $desc && ! $btn ) return;
?>
<section class="section" id="register">
	<div class="cta-box reveal">
		<?php if ( $title ) : ?>
			<h2><?php echo esc_html( $title ); ?></h2>
		<?php endif; ?>
		<?php if ( $desc ) : ?>
			<p><?php echo esc_html( $desc ); ?></p>
		<?php endif; ?>
		<?php if ( $btn ) : ?>
			<?php pz_button( $btn, pz_get( 'pz_cta_url' ), 'cta', pz_btn_icon( 'pz_cta_btn', '↗' ) ); ?>
		<?php endif; ?>
		<?php pz_render_buttons( 'cta' ); ?>
	</div>
</section>
