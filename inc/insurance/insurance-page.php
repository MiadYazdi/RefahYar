<?php
/**
 * کارت و فرم شرکت‌کنندهٔ نظرسنجی همایش بیمه.
 * دسترسی پیش از رسیدن به این نما در پنل کارمند و دوباره در خود این فایل کنترل می‌شود.
 *
 * @package RefahYar
 * @since   6.19.16
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'wp_enqueue_scripts', function () {
	if ( ! get_query_var( 'pz_car' ) || empty( $_GET['insconf'] ) ) return;

	/* همان فایل پایه و اسکریپت ستاره‌های نظرسنجی اماکن/المپیاد؛ چیدمان و tooltip دقیقاً مشترک است. */
	if ( ! wp_style_is( 'pz-fac', 'enqueued' ) ) {
		list( $fcu, $fcv ) = pz_asset( 'css/fac.css' );
		wp_enqueue_style( 'pz-fac', $fcu, [ 'pz-main' ], $fcv );
	}
	if ( ! wp_script_is( 'pz-fac', 'enqueued' ) ) {
		list( $fju, $fjv ) = pz_asset( 'js/fac.js' );
		wp_enqueue_script( 'pz-fac', $fju, [], $fjv, true );
	}

	$path = PZ_DIR . '/assets/css/insurance-survey.css';
	wp_enqueue_style( 'pz-insconf', PZ_URI . '/assets/css/insurance-survey.css', [ 'pz-main', 'pz-fac' ],
		file_exists( $path ) ? filemtime( $path ) : PZ_VERSION );
}, 29 );

/** کارت فقط برای افراد مجاز و دارای حساب HR از قبل فعال‌شده چاپ می‌شود. */
function pz_insconf_panel_card( $reg ) {
	$nid = is_object( $reg ) ? (string) ( $reg->nid ?? '' ) : '';
	if ( $nid === '' || ! pz_insconf_can_participate( $nid ) ) return;
	$done = pz_insconf_has_answered( $nid );
	$url = add_query_arg( 'insconf', '1', pz_car_page_url() );
	?>
	<div class="pzc-serv <?php echo $done ? 'is-done' : ''; ?> reveal">
		<span class="pzc-serv-ico"><?php echo pz_icon( $done ? 'check' : 'star', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<div class="pzc-serv-txt">
			<b>نظرسنجی همایش بیمه<span class="pzc-state <?php echo esc_attr( $done ? 'done' : 'none' ); ?>"><?php echo esc_html( $done ? 'ثبت نهایی' : 'ثبت نشده' ); ?></span></b>
			<span><?php echo esc_html( $done ? 'از مشارکت شما سپاسگزاریم.' : 'ارزیابی کیفیت برگزاری همایش بیمه' ); ?></span>
		</div>
		<a class="pzc-btn sm<?php echo $done ? ' ghost' : ''; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $done ? 'مشاهده وضعیت' : 'شروع' ); ?></a>
	</div>
	<?php
}

/** نمای اختصاصی فرم یا پیام تشکر؛ هیچ پاسخ دیگری به شرکت‌کننده نشان داده نمی‌شود. */
function pz_insconf_view( $reg ) {
	if ( ! pz_insconf_current_can_participate() ) return;
	$nid = pz_insconf_clean_nid( pz_car_current_nid() );
	$done = pz_insconf_has_answered( $nid );
	$identity = pz_insconf_identity( $nid );
	$saved = $done ? pz_insconf_saved_answer( $nid ) : [];
	$old = isset( $GLOBALS['pz_insconf_old'] ) && is_array( $GLOBALS['pz_insconf_old'] ) ? $GLOBALS['pz_insconf_old'] : [];
	$questions = pz_insconf_questions();
	$labels = pz_insconf_star_labels();
	$rating_sum = 0; $rating_count = 0;
	if ( $done ) {
		for ( $score_q = 1; $score_q <= 17; $score_q++ ) {
			$score_value = (int) ( $saved[ 'v2_q' . $score_q ] ?? 0 );
			if ( $score_value >= 1 && $score_value <= 5 ) { $rating_sum += $score_value; $rating_count++; }
		}
	}
	$rating_average = $rating_count ? round( $rating_sum / $rating_count, 2 ) : 0;
	$created_at = (string) ( $saved['created_at'] ?? '' );
	$created_date = $created_at !== '' ? ( function_exists( 'pz_oly_jalali' ) ? pz_oly_jalali( $created_at ) : substr( $created_at, 0, 10 ) ) : '';
	$created_label = $created_date !== '' ? pz_car_fa_num( $created_date . ( strlen( $created_at ) >= 16 ? ' — ' . substr( $created_at, 11, 5 ) : '' ) ) : '—';
	$display_order = [];
	for ( $display_q = 1; $display_q <= 17; $display_q++ ) $display_order[] = [ $display_q, $display_q ];
	$display_order[] = [ 20, 18 ]; $display_order[] = [ 18, 19 ]; $display_order[] = [ 19, 20 ]; $display_order[] = [ 21, 21 ];
	?>
	<a class="pzc-crumb" href="<?php echo esc_url( pz_car_page_url() ); ?>"><?php echo pz_car_arrow( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به خدمات من</a>

	<?php if ( $done ) : ?>
		<?php if ( ! empty( $_GET['done'] ) ) : ?>
			<div class="pz-hr-alert ok anim"><?php echo pz_icon( 'check', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> پاسخ شما در نظرسنجی همایش بیمه با موفقیت ثبت نهایی شد.</div>
		<?php endif; ?>
		<section class="pz-hr-card pzi-card reveal">
			<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
				<h2 style="margin:0"><?php echo pz_icon( 'star', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> پاسخ ثبت‌شدهٔ شما — همایش بیمه</h2>
			</div>
			<div class="pzfac-sum">
				<span>شرکت‌کننده: <b><?php echo esc_html( trim( (string) ( $saved['full_name'] ?? $identity['full_name'] ?? '' ) ) ?: '—' ); ?></b></span>
				<span>استان: <b><?php echo esc_html( trim( (string) ( $saved['province'] ?? $identity['province'] ?? '' ) ) ?: '—' ); ?></b></span>
				<span>سمت: <b><?php echo esc_html( trim( (string) ( $saved['position'] ?? $identity['position'] ?? '' ) ) ?: '—' ); ?></b></span>
				<span>میانگین امتیاز: <b><?php echo esc_html( $rating_count ? pz_car_fa_num( number_format( $rating_average, 2 ) ) . ' از ۵' : '—' ); ?></b></span>
				<span>زمان ثبت: <b><?php echo esc_html( $created_label ); ?></b></span>
			</div>
			<div class="pz-hr-rv-tw">
				<table class="pz-hr-rv-table">
					<thead><tr><th style="width:48px">#</th><th>پرسش</th><th style="width:220px">پاسخ ثبت‌شده</th></tr></thead>
					<tbody>
					<?php foreach ( $display_order as $display_item ) : $question_id = $display_item[0]; $display_number = $display_item[1]; $question = $questions[ $question_id ]; $answer = $saved[ 'v2_q' . $question_id ] ?? ''; ?>
						<tr>
							<td><?php echo esc_html( pz_car_fa_num( $display_number ) ); ?></td>
							<td><?php echo esc_html( $question['text'] ); ?></td>
							<td>
								<?php if ( $question['type'] === 'rating' ) : $score = (int) $answer; ?>
									<?php if ( $score >= 1 && $score <= 5 ) : ?><b><?php echo esc_html( pz_car_fa_num( $score ) . ' ★' ); ?></b> <span class="pz-hr-dim">(<?php echo esc_html( $labels[ $score ] ); ?>)</span><?php else : ?>—<?php endif; ?>
								<?php elseif ( $question['type'] === 'yesno' ) : ?>
									<b><?php echo esc_html( [ 1 => 'بلی', 2 => 'خیر', 3 => 'تاحدودی' ][ (int) $answer ] ?? '—' ); ?></b>
								<?php else : ?>
									<?php echo trim( (string) $answer ) !== '' ? nl2br( esc_html( (string) $answer ) ) : '—'; ?>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>
	<?php else : ?>
		<section class="pz-hr-card pzi-card reveal">
			<h2><?php echo pz_icon( 'star', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> نظرسنجی همایش بیمه</h2>
			<p class="pz-hr-sub">لطفاً دیدگاه خود را دربارهٔ بخش‌های مختلف همایش ثبت کنید. هر فرد فقط یک پاسخ نهایی می‌تواند ثبت کند.</p>

			<div class="pzfac-sum" aria-label="مشخصات شرکت‌کننده">
				<span>نام و نام خانوادگی: <b><?php echo esc_html( $identity['full_name'] ?: '—' ); ?></b></span>
				<span>استان: <b><?php echo esc_html( $identity['province'] ?: '—' ); ?></b></span>
				<span>سمت: <b><?php echo esc_html( $identity['position'] ?: '—' ); ?></b></span>
			</div>

			<?php if ( ! empty( $GLOBALS['pz_insconf_error'] ) ) : ?>
				<div class="pzi-error" role="alert"><?php echo esc_html( $GLOBALS['pz_insconf_error'] ); ?></div>
			<?php endif; ?>

			<form class="pzfac-form pzi-form" method="post" action="<?php echo esc_url( add_query_arg( 'insconf', '1', pz_car_page_url() ) ); ?>">
			<?php for ( $i = 1; $i <= 17; $i++ ) : $q = $questions[ $i ]; $val = (int) ( $old[ 'v2_q' . $i ] ?? 0 ); ?>
				<div class="pz-hr-kpi<?php echo $val >= 1 ? ' done' : ''; ?>" data-q="v2_q<?php echo esc_attr( $i ); ?>">
					<div class="pz-hr-kbody"><div class="pz-hr-ktext"><i><?php echo esc_html( pz_car_fa_num( $i ) ); ?>.</i><?php echo esc_html( $q['text'] ); ?><em>*</em></div></div>
					<div class="pz-sv-stars" role="radiogroup" aria-label="<?php echo esc_attr( $q['text'] ); ?>">
						<?php for ( $score = 5; $score >= 1; $score-- ) : $input_id = 'pzi-q' . $i . '-' . $score; ?>
							<input class="pz-sv-radio" type="radio" id="<?php echo esc_attr( $input_id ); ?>" name="v2_q<?php echo esc_attr( $i ); ?>" value="<?php echo (int) $score; ?>" <?php checked( $val, $score ); ?> <?php echo $score === 5 ? 'required' : ''; ?>>
							<label class="pz-sv-star" for="<?php echo esc_attr( $input_id ); ?>" data-val="<?php echo (int) $score; ?>" data-label="<?php echo esc_attr( $labels[ $score ] ); ?>" title="<?php echo esc_attr( $labels[ $score ] ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.6l2.9 5.88 6.49.94-4.7 4.58 1.11 6.46L12 17.4l-5.8 3.06 1.1-6.46-4.69-4.58 6.49-.94L12 2.6z"/></svg></label>
						<?php endfor; ?>
						<span class="pz-sv-label<?php echo $val ? ' is-on' : ''; ?>" aria-live="polite"><?php echo $val ? esc_html( $labels[ $val ] ?? '' ) : ''; ?></span>
					</div>
				</div>
			<?php endfor; ?>

			<?php $yesno_value = (int) ( $old['q20'] ?? 0 ); $q = $questions[20]; ?>
			<div class="pz-hr-kpi<?php echo $yesno_value ? ' done' : ''; ?>" data-q="v2_q20"><div class="pz-hr-kbody"><div class="pz-hr-ktext"><i>۱۸.</i><?php echo esc_html( $q['text'] ); ?><em>*</em></div></div><div class="pzfac-yesno"><label><input type="radio" name="v2_q20" value="1" <?php checked( $yesno_value, 1 ); ?> required> بلی</label><label><input type="radio" name="v2_q20" value="2" <?php checked( $yesno_value, 2 ); ?>> خیر</label><label><input type="radio" name="v2_q20" value="3" <?php checked( $yesno_value, 3 ); ?>> تاحدودی</label></div></div>

			<?php foreach ( [ 18 => 19, 19 => 20, 21 => 21 ] as $i => $display_number ) : $q = $questions[ $i ]; $field = 'v2_q' . $i; $text_value = (string) ( $old[ $field ] ?? '' ); ?>
				<div class="pz-hr-kpi<?php echo trim( $text_value ) !== '' ? ' done' : ''; ?> pzi-text-question" data-q="<?php echo esc_attr( $field ); ?>">
					<div class="pz-hr-kbody">
						<div class="pz-hr-ktext"><i><?php echo esc_html( pz_sv_fa_num( $display_number ) ); ?>.</i><?php echo esc_html( $q['text'] ); ?> <span class="pzi-optional">(اختیاری)</span></div>
						<textarea class="pzoly-open-answer" id="pzi-v2-q<?php echo esc_attr( $i ); ?>" name="<?php echo esc_attr( $field ); ?>" rows="3" maxlength="2000" placeholder="پاسخ شما (اختیاری)"><?php echo esc_textarea( $text_value ); ?></textarea>
					</div>
				</div>
			<?php endforeach; ?>

			<?php wp_nonce_field( 'pz_insconf_save', 'pz_insconf_nonce' ); ?>
			<input type="hidden" name="survey_version" value="2">
			<input type="hidden" name="pz_insconf_save" value="1">
			<div class="pzi-submit-row"><button class="pzc-btn" type="submit">ثبت نهایی پاسخ‌ها</button><span>پس از ثبت نهایی، امکان ویرایش وجود ندارد.</span></div>
			</form>
		</section>
	<?php endif; ?>
	<?php
}
