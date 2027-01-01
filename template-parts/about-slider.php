<?php
/**
 * اسلایدشو سربرگ صفحه «درباره ما»
 *
 * پشتیبانی از: تصویر · ویدیو · حالت تمام‌صفحه · رنگ اختصاصی هر اسلاید
 *
 * @package RefahYar
 * @since   1.5.3
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! pz_btn_on( 'pz_ab_sl_on' ) ) return;

/* جمع‌آوری اسلایدهایی که محتوا دارند */
$slides = [];
for ( $i = 1; $i <= 5; $i++ ) {
	$t   = pz_get( "pz_ab_sl{$i}_title" );
	$s   = pz_get( "pz_ab_sl{$i}_sub" );
	$img = pz_get( "pz_ab_sl{$i}_img" );
	$vid = pz_get( "pz_ab_sl{$i}_video" );

	if ( ! $t && ! $s && ! $img && ! $vid ) continue;

	$slides[] = [
		'title' => $t,
		'sub'   => $s,
		'btn'   => pz_get( "pz_ab_sl{$i}_btn" ),
		'url'   => pz_get( "pz_ab_sl{$i}_url" ),
		'icon'  => pz_btn_icon( "pz_ab_sl{$i}_btn", '←' ),
		'img'   => $img,
		'video' => $vid,
		'c1'    => pz_get( "pz_ab_sl{$i}_c1" ),
		'c2'    => pz_get( "pz_ab_sl{$i}_c2" ),
		'ink'   => pz_get( "pz_ab_sl{$i}_ink" ),
		'align' => pz_get( "pz_ab_sl{$i}_align" ),
	];
}

if ( ! $slides ) return;

$delay  = max( 2, min( 20, (int) pz_get( 'pz_ab_sl_delay', 5 ) ) );
$height = max( 180, min( 900, (int) pz_get( 'pz_ab_sl_height', 340 ) ) );
$veil   = max( 0, min( 100, (int) pz_get( 'pz_ab_sl_veil', 68 ) ) );

$full       = pz_btn_on( 'pz_ab_sl_full' );
$show_dots  = pz_btn_on( 'pz_ab_sl_dots' );
$show_arrow = pz_btn_on( 'pz_ab_sl_arrows' );
$show_hint  = pz_btn_on( 'pz_ab_sl_hint' );
$single     = count( $slides ) === 1;

$style  = '--pz-sl-h:' . absint( $height ) . 'px';
$style .= ';--pz-sl-veil:' . absint( $veil ) . '%';
if ( $ts = pz_get( 'pz_ab_sl_title_size' ) ) {
	$style .= ';--pz-sl-title:' . absint( $ts ) . 'px';
}
if ( $ss = pz_get( 'pz_ab_sl_sub_size' ) ) {
	$style .= ';--pz-sl-sub:' . absint( $ss ) . 'px';
}

$classes  = 'pz-slider';
$classes .= $single ? ' is-single' : '';
$classes .= $full ? ' is-full' : '';
?>
<div class="<?php echo esc_attr( $classes ); ?>"
     id="pzAboutSlider"
     data-delay="<?php echo esc_attr( $delay * 1000 ); ?>"
     style="<?php echo esc_attr( $style ); ?>">

	<div class="pz-slides">
		<?php foreach ( $slides as $n => $s ) :

			/* رنگ اختصاصی هر اسلاید */
			$sl_style = '';
			if ( $s['ink'] ) $sl_style .= '--pz-sl-ink:' . $s['ink'] . ';';

			$has_media = $s['video'] || $s['img'];

			if ( ! $has_media ) {
				$c1 = $s['c1'] ?: 'var(--brand)';
				$c2 = $s['c2'] ?: 'var(--brand-3)';
				$sl_style .= 'background:linear-gradient(135deg,' . $c1 . ',' . $c2 . ');';
			} elseif ( $s['img'] && ! $s['video'] ) {
				$sl_style .= "background-image:url('" . esc_url( $s['img'] ) . "');";
			}

			$align = in_array( $s['align'], [ 'right', 'left' ], true ) ? $s['align'] : 'center';
			?>
			<div class="pz-slide<?php echo $n === 0 ? ' active' : ''; ?> al-<?php echo esc_attr( $align ); ?>"
			     style="<?php echo esc_attr( $sl_style ); ?>">

				<?php if ( $s['video'] ) : ?>
					<video class="pz-slide-video" autoplay muted loop playsinline preload="metadata"
						<?php if ( $s['img'] ) : ?>poster="<?php echo esc_url( $s['img'] ); ?>"<?php endif; ?>>
						<source src="<?php echo esc_url( $s['video'] ); ?>">
					</video>
				<?php endif; ?>

				<?php if ( $has_media ) : ?>
					<div class="pz-slide-veil"
						<?php if ( $s['c1'] || $s['c2'] ) : ?>
							style="background:linear-gradient(135deg,<?php
								echo esc_attr( $s['c1'] ?: 'var(--brand)' ); ?>,<?php
								echo esc_attr( $s['c2'] ?: 'var(--brand-3)' ); ?>);opacity:<?php
								echo esc_attr( $veil / 100 ); ?>"
						<?php endif; ?>></div>
				<?php endif; ?>

				<div class="pz-slide-in">
					<?php if ( $s['title'] ) : ?>
						<h1><?php echo esc_html( $s['title'] ); ?></h1>
					<?php endif; ?>
					<?php if ( $s['sub'] ) : ?>
						<p><?php echo esc_html( $s['sub'] ); ?></p>
					<?php endif; ?>
					<?php if ( $s['btn'] ) : ?>
						<div class="pz-slide-btn">
							<?php pz_button( $s['btn'], $s['url'], 'outline', $s['icon'] ); ?>
						</div>
					<?php endif; ?>
				</div>

			</div>
		<?php endforeach; ?>
	</div>

	<?php if ( ! $single && $show_arrow ) : ?>
		<button class="pz-sl-nav prev" type="button"
		        aria-label="<?php esc_attr_e( 'اسلاید قبلی', 'refahyar' ); ?>">‹</button>
		<button class="pz-sl-nav next" type="button"
		        aria-label="<?php esc_attr_e( 'اسلاید بعدی', 'refahyar' ); ?>">›</button>
	<?php endif; ?>

	<?php if ( ! $single && $show_dots ) : ?>
		<div class="pz-sl-dots">
			<?php foreach ( $slides as $n => $s ) : ?>
				<button type="button" class="<?php echo $n === 0 ? 'active' : ''; ?>"
				        data-i="<?php echo absint( $n ); ?>"
				        aria-label="<?php echo esc_attr( sprintf( 'اسلاید %d', $n + 1 ) ); ?>"></button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( $full && $show_hint ) : ?>
		<div class="pz-sl-scroll" aria-hidden="true">⌄</div>
	<?php endif; ?>

</div>
