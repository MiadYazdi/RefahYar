<?php
/**
 * بخش مأموریت و چشم‌انداز صفحه «درباره ما»
 *
 * @package RefahYar
 * @since   1.5.1
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! pz_btn_on( 'pz_ab_mv_on' ) ) return;

$boxes = [];

$m_title = pz_get( 'pz_ab_m_title' );
$m_text  = pz_get( 'pz_ab_m_text' );
if ( $m_title || $m_text ) {
	$boxes[] = [
		'icon'  => pz_get( 'pz_ab_m_icon' ),
		'title' => $m_title,
		'text'  => $m_text,
	];
}

$v_title = pz_get( 'pz_ab_v_title' );
$v_text  = pz_get( 'pz_ab_v_text' );
if ( $v_title || $v_text ) {
	$boxes[] = [
		'icon'  => pz_get( 'pz_ab_v_icon' ),
		'title' => $v_title,
		'text'  => $v_text,
	];
}

if ( ! $boxes ) return;

$title = pz_get( 'pz_ab_mv_title' );
$sub   = pz_get( 'pz_ab_mv_sub' );
?>
<section class="section" id="mission">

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

	<div class="pz-ab-mv">
		<?php foreach ( $boxes as $b ) : ?>
			<div class="pz-ab-mv-card reveal">
				<?php if ( $b['icon'] ) : ?>
					<div class="pico"><?php echo esc_html( $b['icon'] ); ?></div>
				<?php endif; ?>
				<?php if ( $b['title'] ) : ?>
					<h3><?php echo esc_html( $b['title'] ); ?></h3>
				<?php endif; ?>
				<?php if ( $b['text'] ) : ?>
					<p><?php echo wp_kses_post( $b['text'] ); ?></p>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>

</section>
