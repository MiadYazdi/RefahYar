<?php
/**
 * بخش تب‌ها
 * @package RefahYar
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$tabs = [];
for ( $t = 1; $t <= 6; $t++ ) {
	if ( pz_get( "pz_tab{$t}_name" ) ) $tabs[] = $t;
}
if ( ! $tabs ) return;
?>
<section class="section" id="plans">
	<?php if ( pz_get( 'pz_tabs_title' ) || pz_get( 'pz_tabs_sub' ) ) : ?>
		<div class="sec-head">
			<?php if ( $v = pz_get( 'pz_tabs_title' ) ) : ?>
				<h2 class="reveal"><?php echo esc_html( $v ); ?></h2>
			<?php endif; ?>
			<?php if ( $v = pz_get( 'pz_tabs_sub' ) ) : ?>
				<p class="reveal"><?php echo esc_html( $v ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="tabs-nav">
		<?php foreach ( $tabs as $k => $t ) : ?>
			<button class="<?php echo $k === 0 ? 'active' : ''; ?>" data-t="p<?php echo $t; ?>">
				<?php echo esc_html( pz_get( "pz_tab{$t}_name" ) ); ?>
			</button>
		<?php endforeach; ?>
	</div>

	<div class="panels" id="panels">
		<?php foreach ( $tabs as $k => $t ) : ?>
			<div class="panel <?php echo $k === 0 ? 'active' : ''; ?>" id="p<?php echo $t; ?>">
				<div>
					<?php for ( $c = 1; $c <= 4; $c++ ) :
						$ct = pz_get( "pz_tab{$t}_c{$c}_title" );
						if ( ! $ct ) continue; ?>
						<div class="card anim">
							<div class="ico"><?php echo esc_html( pz_get( "pz_tab{$t}_c{$c}_icon" ) ); ?></div>
							<div>
								<h3><?php echo esc_html( $ct ); ?></h3>
								<p><?php echo esc_html( pz_get( "pz_tab{$t}_c{$c}_desc" ) ); ?></p>
							</div>
						</div>
					<?php endfor; ?>
				</div>

				<div class="lead">
					<?php if ( $v = pz_get( "pz_tab{$t}_title" ) ) : ?>
						<h2 class="anim"><?php echo esc_html( $v ); ?></h2>
					<?php endif; ?>
					<?php if ( $v = pz_get( "pz_tab{$t}_desc" ) ) : ?>
						<p class="anim"><?php echo wp_kses_post( $v ); ?></p>
					<?php endif; ?>

					<?php
					$steps = [];
					for ( $s = 1; $s <= 4; $s++ ) {
						if ( $st = pz_get( "pz_tab{$t}_s{$s}_title" ) ) {
							$steps[] = [ 't' => $st, 'd' => pz_get( "pz_tab{$t}_s{$s}_desc" ) ];
						}
					}
					if ( $steps ) : ?>
						<ol class="steps anim">
							<?php foreach ( $steps as $s ) : ?>
								<li><b><?php echo esc_html( $s['t'] ); ?></b><?php echo esc_html( $s['d'] ); ?></li>
							<?php endforeach; ?>
						</ol>
					<?php endif; ?>

						<?php /* دکمه فقط وقتی تیک «نمایش دکمه» زده باشد — نسخه ۱.۴.۱ */ ?>
						<?php if ( pz_btn_on( "pz_tab{$t}_btn_on" ) && ( $bt = pz_get( "pz_tab{$t}_btn" ) ) ) : ?>
							<div class="anim">
								<?php pz_button( $bt, pz_get( "pz_tab{$t}_btn_url" ), 'outline', pz_btn_icon( "pz_tab{$t}_btn", '←' ) ); ?>
							</div>
						<?php endif; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
	<?php pz_render_buttons( "tabs" ); ?>
</section>
