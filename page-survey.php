<?php
/**
 * Template Name: نظرسنجی هتل
 *
 * صفحهٔ نظرسنجی چهار مرحله‌ای با احراز هویت پیامکی
 *   ۱) ورود      موبایل + کد ملی
 *   ۲) تأیید     کد یکبارمصرف پیامکی
 *   ۳) نظرسنجی   ۱۰ سؤال ستاره‌ای
 *   ۴) پایان     پیام تشکر
 *
 * هدر و فوتر دقیقاً همان صفحهٔ اصلی است.
 * انیمیشن ورود همان «طرح‌های ویژه» است (curtain + dropDown).
 *
 * @package RefahYar
 * @since   1.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // 🔒 جلوگیری از اجرای مستقیم فایل — نسخه ۶.۸.۰
}


pz_sv_handle_request();
$state = &pz_sv_state();

get_header();

$hotel     = pz_sv_opt( 'pz_sv_hotel' );
$questions = pz_sv_questions();
/* برچسب‌ها برای هر سؤال جداگانه گرفته می‌شوند (نسخه ۱.۹.۳) */
$step      = $state['step'];
$sms_on    = (bool) pz_sv_sms_cfg( 'enabled' );

/* شمارهٔ مرحلهٔ جاری برای نوار بالا */
$step_no = 1;
if ( 'otp'  === $step ) $step_no = 2;
if ( 'form' === $step ) $step_no = 3;
if ( 'done' === $step ) $step_no = 4;

/* اگر پیامک خاموش است، مرحلهٔ ۲ حذف می‌شود */
$steps = $sms_on
	? [ 1 => 'ورود', 2 => 'کد تأیید', 3 => 'نظرسنجی', 4 => 'پایان' ]
	: [ 1 => 'ورود', 3 => 'نظرسنجی', 4 => 'پایان' ];
?>

<main class="page pz-sv-page">

	<div class="page-hero">
		<h1><?php echo esc_html( pz_sv_opt( 'pz_sv_title' ) ); ?></h1>
		<p><?php echo esc_html( $hotel ); ?></p>
	</div>

	<div class="container pz-sv-wrap">

		<?php if ( ! pz_sv_opt( 'pz_sv_enable' ) ) : ?>

			<div class="pz-sv-card pz-sv-stage pz-sv-msg pz-sv-msg-info">
				<div class="pz-sv-msg-icon anim">🔒</div>
				<p class="anim">نظرسنجی در حال حاضر غیرفعال است.</p>
			</div>

		<?php else : ?>

			<?php /* ---------- نوار مرحله ---------- */ ?>
			<div class="pz-sv-steps" role="list" aria-label="<?php esc_attr_e( 'مراحل نظرسنجی', 'refahyar' ); ?>">
				<?php $n = 0; foreach ( $steps as $sn => $slabel ) : $n++;
					$cls = '';
					if ( $sn === $step_no )      $cls = 'on';
					elseif ( $sn <  $step_no )   $cls = 'done';
					?>
					<div class="pz-sv-step <?php echo esc_attr( $cls ); ?>" role="listitem"
						<?php echo $sn === $step_no ? 'aria-current="step"' : ''; ?>>
						<div class="pz-sv-dot">
							<?php echo ( $sn < $step_no ) ? '✓' : esc_html( pz_sv_fa_num( $n ) ); ?>
						</div>
						<div class="pz-sv-slabel"><?php echo esc_html( $slabel ); ?></div>
					</div>
				<?php endforeach; ?>
			</div>


			<?php /* ═══════════ مرحلهٔ ۴ — پایان ═══════════ */ ?>
			<?php if ( 'done' === $step ) :
				$ok       = ( false !== $state['saved'] );
				$back_sec = 8; ?>

				<div class="pz-sv-card pz-sv-stage pz-sv-msg">

					<div class="pz-sv-result-icon anim <?php echo $ok ? 'pz-sv-result-ok' : 'pz-sv-result-bad'; ?>">
						<?php echo $ok ? '✓' : '✕'; ?>
					</div>

					<h2 class="anim"><?php echo $ok ? 'سپاسگزاریم' : 'ثبت نشد'; ?></h2>
					<p class="anim"><?php echo esc_html( $state['notice'] ); ?></p>

					<?php if ( ! $ok ) : ?>

						<div class="pz-sv-errbox anim">
							لطفاً دوباره تلاش کنید. اگر باز هم ثبت نشد، با پشتیبانی تماس بگیرید.
						</div>

						<div class="pz-sv-result-actions anim">
							<form method="post" style="margin:0">
								<?php wp_nonce_field( 'pz_sv_login', 'pz_sv_nonce' ); ?>
								<input type="hidden" name="pz_sv_action" value="login">
								<input type="hidden" name="pz_sv_mobile" value="<?php echo esc_attr( $state['mobile'] ); ?>">
								<input type="hidden" name="pz_sv_nid" value="<?php echo esc_attr( $state['nid'] ); ?>">
								<button type="submit" class="pz-sv-btn pz-sv-btn-retry">🔄 دوباره نظر بدهید</button>
							</form>
							<a class="pz-sv-btn pz-sv-btn-ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>">
								بازگشت به صفحهٔ اصلی
							</a>
						</div>

					<?php else : ?>

						<div class="pz-sv-result-actions anim">
							<a class="pz-sv-btn pz-sv-btn-ghost" data-stop-countdown
								href="<?php echo esc_url( home_url( '/' ) ); ?>">
								بازگشت به صفحهٔ اصلی
							</a>
						</div>

						<div class="pz-sv-countdown anim" id="pz-sv-countdown"
							data-sec="<?php echo esc_attr( $back_sec ); ?>"
							data-url="<?php echo esc_url( home_url( '/' ) ); ?>">
							تا <b><?php echo esc_html( pz_sv_fa_num( $back_sec ) ); ?></b> ثانیهٔ دیگر
							به صفحهٔ اصلی برمی‌گردید…
						</div>

					<?php endif; ?>

				</div>


			<?php /* ═══════════ مرحلهٔ ۳ — نظرسنجی ═══════════ */ ?>
			<?php elseif ( 'form' === $step ) : ?>

				<?php
				$member = $state['member'];
				$name   = ( $member && $member->full_name ) ? $member->full_name : '';
				?>

				<form class="pz-sv-card pz-sv-stage pz-sv-form" method="post" novalidate>
					<?php wp_nonce_field( 'pz_sv_vote', 'pz_sv_nonce' ); ?>
					<input type="hidden" name="pz_sv_action" value="vote">
					<input type="hidden" name="pz_sv_tok"
						value="<?php echo esc_attr( pz_sv_make_token( $state['mobile'], $state['nid'] ) ); ?>">

					<div class="pz-sv-head anim">
						<div class="pz-sv-hotel">🏨 <?php echo esc_html( $hotel ); ?></div>
						<?php if ( $name ) : ?>
							<div class="pz-sv-user">خوش آمدید، <strong><?php echo esc_html( $name ); ?></strong></div>
						<?php endif; ?>
						<p class="pz-sv-desc"><?php echo esc_html( pz_sv_opt( 'pz_sv_form_desc' ) ); ?></p>
					</div>

					<?php if ( $state['error'] ) : ?>
						<div class="pz-sv-alert pz-sv-alert-err anim">⚠️ <?php echo esc_html( $state['error'] ); ?></div>
					<?php endif; ?>

					<ol class="pz-sv-qlist">
						<?php $qn = 0; foreach ( $questions as $i => $text ) : $qn++;
							$cur = isset( $state['scores'][ $i ] ) ? (int) $state['scores'][ $i ] : 0; ?>
							<li class="pz-sv-q" data-q="<?php echo esc_attr( $i ); ?>">
								<div class="pz-sv-qtext">
									<span class="pz-sv-qnum"><?php echo esc_html( pz_sv_fa_num( $qn ) ); ?></span>
									<?php echo esc_html( $text ); ?>
								</div>

								<div class="pz-sv-stars" role="radiogroup"
									aria-label="<?php echo esc_attr( $text ); ?>">
									<?php
									$labels = pz_sv_star_labels( $i );
									for ( $s = 5; $s >= 1; $s-- ) :
										$id = 'q' . $i . '_s' . $s; ?>
										<input class="pz-sv-radio" type="radio"
											id="<?php echo esc_attr( $id ); ?>"
											name="pz_sv_s<?php echo esc_attr( $i ); ?>"
											value="<?php echo esc_attr( $s ); ?>"
											<?php checked( $cur, $s ); ?>>
										<label class="pz-sv-star" for="<?php echo esc_attr( $id ); ?>"
											title="<?php echo esc_attr( $labels[ $s ] ); ?>"
											data-label="<?php echo esc_attr( $labels[ $s ] ); ?>">
											<svg viewBox="0 0 24 24" aria-hidden="true">
												<path d="M12 2.6l2.9 5.88 6.49.94-4.7 4.58 1.11 6.46L12 17.4l-5.8 3.06 1.1-6.46-4.69-4.58 6.49-.94L12 2.6z"/>
											</svg>
											<span class="screen-reader-text"><?php echo esc_html( $labels[ $s ] ); ?></span>
										</label>
									<?php endfor; ?>
									<span class="pz-sv-label" aria-live="polite"></span>
								</div>
							</li>
						<?php endforeach; ?>
					</ol>

					<div class="pz-sv-actions">
						<div class="pz-sv-progress">
							<span class="pz-sv-done">۰</span> از
							<span class="pz-sv-total"><?php echo esc_html( pz_sv_fa_num( count( $questions ) ) ); ?></span>
							سؤال پاسخ داده شد
						</div>
						<button type="submit" class="pz-sv-btn">ثبت نظر</button>
					</div>
				</form>


			<?php /* ═══════════ مرحلهٔ ۲ — کد تأیید ═══════════ */ ?>
			<?php elseif ( 'otp' === $step ) : ?>

				<form class="pz-sv-card pz-sv-stage pz-sv-otp" method="post" novalidate>
					<?php wp_nonce_field( 'pz_sv_otp', 'pz_sv_nonce' ); ?>
					<input type="hidden" name="pz_sv_action" value="otp">
					<input type="hidden" name="pz_sv_pend"
						value="<?php echo esc_attr( pz_sv_pending_token( $state['mobile'], $state['nid'] ) ); ?>">

					<div class="pz-sv-head anim">
						<div class="pz-sv-lock">📱</div>
						<h2>کد تأیید</h2>
						<p class="pz-sv-desc">
							کد ارسال‌شده به شمارهٔ
							<strong dir="ltr"><?php echo esc_html( pz_sv_fa_num( $state['mobile'] ) ); ?></strong>
							را وارد کنید.
						</p>
					</div>

					<?php if ( $state['error'] ) : ?>
						<div class="pz-sv-alert pz-sv-alert-err anim">⚠️ <?php echo esc_html( $state['error'] ); ?></div>
					<?php endif; ?>

					<?php if ( $state['notice'] ) : ?>
						<div class="pz-sv-alert pz-sv-alert-ok anim" data-autohide="4000">✅ <?php echo esc_html( $state['notice'] ); ?></div>
					<?php endif; ?>

					<?php if ( $state['test_code'] ) : ?>
						<div class="pz-sv-alert pz-sv-alert-test anim">
							🧪 حالت تست — کد شما:
							<strong dir="ltr"><?php echo esc_html( pz_sv_fa_num( $state['test_code'] ) ); ?></strong>
						</div>
					<?php endif; ?>

					<div class="pz-sv-field anim">
						<label for="pz_sv_code">کد تأیید</label>
						<input type="text" id="pz_sv_code" name="pz_sv_code"
							class="pz-sv-code" inputmode="numeric" autocomplete="one-time-code"
							maxlength="<?php echo esc_attr( (int) pz_sv_sms_cfg( 'code_len' ) ); ?>"
							dir="ltr" required autofocus>
					</div>

					<div class="anim">
						<button type="submit" class="pz-sv-btn">تأیید و ادامه</button>
					</div>

					<div class="pz-sv-resend anim">
						<button type="submit" name="pz_sv_resend" value="1"
							class="pz-sv-link" id="pz-sv-resend"
							data-wait="<?php echo esc_attr( (int) $state['resend_in'] ); ?>">
							ارسال دوبارهٔ کد
						</button>
					</div>

					<p class="pz-sv-hint anim">
						⏳ این کد تا <?php echo esc_html( pz_sv_fa_num( round( (int) pz_sv_sms_cfg( 'ttl' ) / 60, 1 ) ) ); ?>
						دقیقه معتبر است.
					</p>
				</form>


			<?php /* ═══════════ مرحلهٔ ۱ — ورود ═══════════ */ ?>
			<?php else : ?>

				<form class="pz-sv-card pz-sv-stage pz-sv-login" method="post" novalidate>
					<?php wp_nonce_field( 'pz_sv_login', 'pz_sv_nonce' ); ?>
					<input type="hidden" name="pz_sv_action" value="login">

					<div class="pz-sv-hp" aria-hidden="true">
						<label>وب‌سایت<input type="text" name="pz_sv_website" tabindex="-1" autocomplete="off"></label>
					</div>

					<div class="pz-sv-head anim">
						<div class="pz-sv-lock">🔐</div>
						<h2><?php echo esc_html( pz_sv_opt( 'pz_sv_login_title' ) ); ?></h2>
						<p class="pz-sv-desc"><?php echo esc_html( pz_sv_opt( 'pz_sv_login_desc' ) ); ?></p>
					</div>

					<?php if ( $state['error'] ) : ?>
						<div class="pz-sv-alert pz-sv-alert-err anim">⚠️ <?php echo esc_html( $state['error'] ); ?></div>
					<?php endif; ?>

					<div class="pz-sv-field anim">
						<label for="pz_sv_mobile">شمارهٔ موبایل</label>
						<input type="tel" id="pz_sv_mobile" name="pz_sv_mobile"
							inputmode="numeric" maxlength="13" autocomplete="tel"
							placeholder="09123456789" dir="ltr"
							value="<?php echo esc_attr( $state['mobile'] ); ?>" required>
					</div>

					<div class="pz-sv-field anim">
						<label for="pz_sv_nid">کد ملی</label>
						<input type="text" id="pz_sv_nid" name="pz_sv_nid"
							inputmode="numeric" maxlength="10" autocomplete="off"
							placeholder="0012345678" dir="ltr"
							value="<?php echo esc_attr( $state['nid'] ); ?>" required>
					</div>

					<div class="anim">
						<button type="submit" class="pz-sv-btn">
							<?php echo $sms_on ? 'دریافت کد تأیید' : 'ورود'; ?>
						</button>
					</div>

				</form>

			<?php endif; ?>

		<?php endif; ?>

	</div>
</main>

<?php get_footer(); ?>
