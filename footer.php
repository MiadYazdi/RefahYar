<?php
/**
 * پابرگ قالب رفاه‌یار
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // 🔒 جلوگیری از اجرای مستقیم فایل — نسخه ۶.۸.۰
}

?>

<?php pz_render_buttons( 'footer' ); ?>
<?php
/* لنگر فوتر: id="contact" — نسخه ۱.۵.۱
   قبلاً id="about" بود که با صفحه «درباره ما» اشتباه گرفته می‌شد.
   این بخش در واقع اطلاعات تماس و راه‌های ارتباطی است. */
?>
<footer class="site-footer" id="contact">
	<div class="container">

		<div class="footer-box reveal">
			<?php pz_logo( 'horizontal', 78 ); ?>

			<?php if ( $ft = pz_get( 'pz_foot_title' ) ) : ?>
				<!-- 🔤 نسخه ۶.۸.۱ — W3C: «h4 بعد از h2، یک پله جا افتاده».
				     سرتیتر فوتر باید h2 باشد تا سلسله‌مراتب h1→h2→h3 درست بماند.
				     اندازه و رنگ با CSS دقیقاً همان قبل است (۱۷px). -->
				<h2><?php echo esc_html( $ft ); ?></h2>
			<?php endif; ?>

			<?php if ( $fd = pz_get( 'pz_foot_desc' ) ) : ?>
				<p><?php echo wp_kses_post( $fd ); ?></p>
			<?php endif; ?>

			<?php
			$socials = [
				'aparat'    => pz_hf_icon( 'so_aparat' ),
				'linkedin'  => pz_hf_icon( 'so_linkedin' ),
				'telegram'  => pz_hf_icon( 'so_telegram' ),
				'instagram' => pz_hf_icon( 'so_instagram' ),
			];
			$has_social = false;
			foreach ( $socials as $k => $icon ) {
				if ( pz_get( "pz_social_$k" ) ) { $has_social = true; break; }
			}
			if ( $has_social ) : ?>
				<div class="socials">
					<?php foreach ( $socials as $key => $icon ) :
						$url = pz_get( "pz_social_$key" );
						if ( ! $url ) continue; ?>
						<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"
						   title="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $icon ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="footer-cols">
			<div>
				<h3><?php esc_html_e( 'راه‌های ارتباطی', 'refahyar' ); ?></h3>
				<?php if ( $p = pz_get( 'pz_foot_phone' ) ) : ?>
					<div class="contact-row"><span class="ci"><?php echo pz_phone_icon_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><span><?php echo esc_html( $p ); ?></span></div>
				<?php endif; ?>
				<?php if ( $e = pz_get( 'pz_foot_email' ) ) : ?>
					<div class="contact-row"><span class="ci"><?php echo esc_html( pz_hf_icon( 'ft_email' ) ); ?></span><span><?php echo esc_html( $e ); ?></span></div>
				<?php endif; ?>
				<?php if ( $a = pz_get( 'pz_foot_address' ) ) : ?>
					<div class="contact-row"><span class="ci"><?php echo esc_html( pz_hf_icon( 'ft_address' ) ); ?></span><span><?php echo esc_html( $a ); ?></span></div>
				<?php endif; ?>
				<?php if ( $h = pz_get( 'pz_foot_hours' ) ) : ?>
					<div class="contact-row"><span class="ci"><?php echo esc_html( pz_hf_icon( 'ft_hours' ) ); ?></span><span><?php echo esc_html( $h ); ?></span></div>
				<?php endif; ?>
			</div>

			<div>
				<h3><?php echo esc_html( pz_get( 'pz_foot_col2' ) ); ?></h3>
				<?php pz_nav( 'footer_1' ); ?>
			</div>

			<div>
				<h3><?php echo esc_html( pz_get( 'pz_foot_col3' ) ); ?></h3>
				<?php pz_nav( 'footer_2' ); ?>
			</div>

			<div>
				<h3><?php echo esc_html( pz_get( 'pz_foot_col4' ) ); ?></h3>
				<?php pz_nav( 'footer_3' ); ?>
			</div>
		</div>

		<p class="copyright"><?php echo wp_kses_post( pz_get( 'pz_copyright' ) ); ?></p>

	</div>
</footer>

<button class="to-top" id="toTop" aria-label="<?php esc_attr_e( 'بازگشت به بالا', 'refahyar' ); ?>"><?php echo esc_html( pz_hf_icon( 'totop' ) ); ?></button>

<?php wp_footer(); ?>
</body>
</html>
