<?php
/**
 * بخش هیرو
 *
 * از نسخه ۱.۹.۶ ترتیب اجزا از سفارشی‌ساز خوانده می‌شود
 * (سفارشی‌سازی ← 🏠 بخش هیرو ← 🔀 ترتیب نمایش اجزا)
 *
 * @package RefahYar
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ترتیب انتخابی کاربر — اگر فایل چیدمان نبود، ترتیب قدیمی */
$pz_order = function_exists( 'pz_hero_order' )
	? pz_hero_order()
	: [ 'eyebrow', 'title', 'tagline', 'desc', 'btn' ];
?>
<section class="hero" id="home">
	<div>
		<?php foreach ( $pz_order as $pz_part ) : ?>
			<?php switch ( $pz_part ) :

				case 'eyebrow': ?>
					<?php if ( $v = pz_get( 'pz_hero_eyebrow' ) ) : ?>
						<p class="eyebrow reveal"><?php echo esc_html( $v ); ?></p>
					<?php endif; ?>
					<?php break;

				case 'title': ?>
					<?php if ( $v = pz_get( 'pz_hero_title' ) ) : ?>
						<h1 class="reveal"><?php echo wp_kses_post( $v ); ?></h1>
					<?php endif; ?>
					<?php break;

				case 'tagline': ?>
					<?php if ( $v = pz_get( 'pz_hero_tagline' ) ) : ?>
						<p class="tagline reveal"><?php echo esc_html( $v ); ?></p>
					<?php endif; ?>
					<?php break;

				case 'desc': ?>
					<?php if ( $v = pz_get( 'pz_hero_desc' ) ) : ?>
						<p class="desc reveal"><?php echo wp_kses_post( $v ); ?></p>
					<?php endif; ?>
					<?php break;

				case 'btn': ?>
					<?php /* دکمه فقط وقتی تیک «نمایش دکمه» زده باشد و متن داشته باشد */ ?>
					<?php if ( pz_btn_on( 'pz_hero_btn_on' ) && ( $v = pz_get( 'pz_hero_btn' ) ) ) : ?>
						<div class="hero-btn reveal">
							<?php pz_button( $v, pz_get( 'pz_hero_btn_url' ), 'filled', pz_btn_icon( 'pz_hero_btn', '◎' ) ); ?>
						</div>
					<?php endif; ?>
					<?php break;

			endswitch; ?>
		<?php endforeach; ?>
	</div>

	<div class="hero-art reveal">
		<?php pz_logo( 'full', 300 ); ?>
	</div>
	<?php pz_render_buttons( "hero" ); ?>
</section>
