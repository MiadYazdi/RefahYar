<?php
/**
 * بخش ارزش‌های ما — صفحه «درباره ما»
 *
 * @package RefahYar
 * @since   1.5.1
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! pz_btn_on( 'pz_ab_val_on' ) ) return;

$cards = [];
for ( $i = 1; $i <= 4; $i++ ) {
	$ct = pz_get( "pz_ab_val{$i}_title" );
	$cx = pz_get( "pz_ab_val{$i}_text" );
	if ( ! $ct && ! $cx ) continue;

	$cards[] = [
		'icon'  => pz_get( "pz_ab_val{$i}_icon" ),
		'title' => $ct,
		'text'  => $cx,
	];
}

if ( ! $cards ) return;

$title = pz_get( 'pz_ab_val_title' );
$sub   = pz_get( 'pz_ab_val_sub' );
?>
<section class="section" id="values">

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

	<div class="srv-grid">
		<?php foreach ( $cards as $c ) : ?>
			<div class="price-card reveal">
				<?php if ( $c['icon'] ) : ?>
					<div class="pico"><?php echo esc_html( $c['icon'] ); ?></div>
				<?php endif; ?>
				<?php if ( $c['title'] ) : ?>
					<h3><?php echo esc_html( $c['title'] ); ?></h3>
				<?php endif; ?>
				<?php if ( $c['text'] ) : ?>
					<small><?php echo esc_html( $c['text'] ); ?></small>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>

</section>
