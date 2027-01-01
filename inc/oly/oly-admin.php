<?php
/**
 * 🏆 نظرسنجی برگزاری دومین المپیاد بانوان — صفحهٔ پیشخوان وردپرس — نسخه ۶.۱۶.۵
 *
 * مسیر پیشخوان:
 *   /wp-admin/admin.php?page=pz-oly
 *
 * طبق قانون ۱۱ (حداکثر تنظیمات) و قانون ۱۴ (هر تنظیم فقط یک جا):
 *   - تمام ۵۵ تنظیم (عمومی، عنوان‌ها و دکمه‌ها، نقش‌ها و رشته‌ها و گروه‌ها،
 *     ۱۱ پرسش بازیکن/مربی/عوامل اجرایی و ۱۱ پرسش سرپرست) از نقشهٔ واحد
 *     pz_oly_settings_map() خوانده و در همان option های سفارشی‌ساز ذخیره می‌شوند.
 *
 * @package RefahYar
 * @since   6.16.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function () {
	add_menu_page(
		'المپیاد بانوان',
		'المپیاد بانوان',
		'manage_options',
		'pz-oly',
		'pz_oly_admin_page',
		'dashicons-awards',
		59
	);
} );

add_action( 'admin_init', function () {

	if ( empty( $_POST['pz_oly_adm_action'] ) ) return;
	if ( ! current_user_can( 'manage_options' ) ) return;

	if ( ! wp_verify_nonce( $_POST['pz_oly_adm_nonce'] ?? '', 'pz_oly_adm' ) ) {
		wp_die( 'نشانهٔ امنیتی معتبر نیست.' );
	}

	$act = sanitize_key( wp_unslash( $_POST['pz_oly_adm_action'] ) );

	if ( $act === 'save_cfg' ) {
		pz_oly_ready();

		if ( function_exists( 'pz_oly_settings_map' ) ) {
			foreach ( pz_oly_settings_map() as $opt_key => $cfg ) {
				$type = $cfg[1];
				if ( $type === 'checkbox' ) {
					$val = ! empty( $_POST[ $opt_key ] ) ? 1 : 0;
				} else {
					if ( ! isset( $_POST[ $opt_key ] ) ) continue;
					$val = pz_oly_sanitize_setting( wp_unslash( $_POST[ $opt_key ] ), $type );
				}
				update_option( $opt_key, $val, false );
			}
		}

		/* سازگاری با فیلدهای قدیمی فرم */
		if ( isset( $_POST['oly_title'] ) && ! isset( $_POST['pz_oly_title'] ) ) {
			$t = sanitize_text_field( wp_unslash( $_POST['oly_title'] ) );
			if ( $t !== '' ) update_option( 'pz_oly_title', $t, false );
		}
		if ( isset( $_POST['oly_beta_nids'] ) && ! isset( $_POST['pz_oly_beta_nids'] ) ) {
			update_option( 'pz_oly_beta', ! empty( $_POST['oly_beta'] ) ? 1 : 0, false );
			update_option( 'pz_oly_beta_nids', sanitize_textarea_field( wp_unslash( $_POST['oly_beta_nids'] ) ), false );
		}

		wp_safe_redirect( add_query_arg( [ 'page' => 'pz-oly', 'msg' => 'saved' ], admin_url( 'admin.php' ) ) );
		exit;
	}
} );

function pz_oly_admin_page() {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	pz_oly_ready();

	$st       = function_exists( 'pz_hr_oly_stats' ) ? pz_hr_oly_stats() : [ 'n' => 0, 'sports' => 0, 'provs' => 0, 'avg' => 0 ];
	$p_cnt    = function_exists( 'pz_acc_count' ) ? pz_acc_count( 'oly' ) : 0;
	$all_on   = function_exists( 'pz_acc_open_all' ) && pz_acc_open_all( 'oly' );
	$beta     = pz_oly_beta_on();
	$title    = pz_oly_title();
	$panel    = function_exists( 'pz_car_page_url' ) ? pz_car_page_url() : home_url( '/panel/' );
	$hr_url   = function_exists( 'pz_hr_page_url' ) ? pz_hr_page_url() : home_url( '/hr/' );
	$cust_url = admin_url( 'customize.php?autofocus[panel]=pz_p_oly' );
	$sections = function_exists( 'pz_oly_customizer_sections' ) ? pz_oly_customizer_sections() : [];
	$map      = function_exists( 'pz_oly_settings_map' ) ? pz_oly_settings_map() : [];
	// phpcs:ignore WordPress.Security.NonceVerification
	$msg      = sanitize_key( $_GET['msg'] ?? '' );
	?>
	<div class="wrap" dir="rtl" style="max-width:980px;font-family:Tahoma,sans-serif">
		<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
			<h1 style="margin:0">🏆 <?php echo esc_html( $title ); ?></h1>
			<a class="button button-primary" href="<?php echo esc_url( $cust_url ); ?>">🎨 باز کردن در «نمایش ← سفارشی‌سازی»</a>
		</div>

		<?php if ( $msg === 'saved' ) : ?>
			<div class="notice notice-success is-dismissible" style="margin-top:12px"><p>تنظیمات نظرسنجی المپیاد بانوان با موفقیت ذخیره شد (در سفارشی‌سازی هم هم‌گام شد).</p></div>
		<?php endif; ?>

		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin:18px 0">
			<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:14px">
				<div style="color:#646970;font-size:12px">ارزیابی‌های ثبت‌شده</div>
				<div style="font-size:24px;font-weight:700;margin-top:4px"><?php echo (int) $st['n']; ?></div>
			</div>
			<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:14px">
				<div style="color:#646970;font-size:12px">میانگین کل (از ۵)</div>
				<div style="font-size:24px;font-weight:700;margin-top:4px;color:#0e7a57"><?php
					echo $st['n'] ? esc_html( number_format( (float) $st['avg'], 2 ) ) : '—'; ?></div>
			</div>
			<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:14px">
				<div style="color:#646970;font-size:12px">کارکنان مجاز</div>
				<div style="font-size:20px;font-weight:700;margin-top:4px"><?php
					echo $all_on ? 'همهٔ کارکنان' : ( (int) $p_cnt . ' نفر' ); ?></div>
			</div>
			<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:14px">
				<div style="color:#646970;font-size:12px">حالت دسترسی فعلی</div>
				<div style="font-size:16px;font-weight:700;margin-top:6px;color:<?php echo $beta ? '#b45309' : '#0e7a57'; ?>"><?php
					echo $beta ? '🔒 آزمایشی (فقط استثناها)' : '✅ طبق فهرست دسترسی'; ?></div>
			</div>
		</div>

		<?php /* پیوند به مدیریت کارکنان و گزارش کارتابل */ ?>
		<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:18px;margin-bottom:16px">
			<h2 style="margin-top:0">👥 دسترسی کارکنان و گزارش‌ها</h2>
			<p>تیک دسترسی هر یک از کارکنان به «نظرسنجی برگزاری دومین المپیاد بانوان» در جدول یکپارچهٔ کارکنان قرار دارد. همچنین تکمیل پروفایل (گیت پروفایل) پیش از ورود به نظرسنجی الزامی است.</p>
			<p style="display:flex;gap:8px;flex-wrap:wrap;margin:0">
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=pz-people' ) ); ?>">👥 کارکنان و دسترسی‌ها (ستون المپیاد بانوان)</a>
				<a class="button" href="<?php echo esc_url( add_query_arg( [ 'view' => 'svc', 't' => 'people' ], $hr_url ) ); ?>">🔐 مدیریت کارکنان مجاز در کارتابل</a>
				<a class="button" href="<?php echo esc_url( add_query_arg( 'view', 'oly', $hr_url ) ); ?>">📊 مشاهدهٔ نتایج و آمار تفصیلی (کارتابل مدیرعامل)</a>
				<a class="button" href="<?php echo esc_url( add_query_arg( 'oly', '1', $panel ) ); ?>" target="_blank">🔗 فرم نظرسنجی در سامانهٔ خدمات کارکنان</a>
				<?php if ( function_exists( 'pz_hr_oly_dl_url' ) ) : ?>
					<a class="button" href="<?php echo esc_url( pz_hr_oly_dl_url( 'xls' ) ); ?>">📥 خروجی اکسل ارزیابی‌ها</a>
				<?php endif; ?>
			</p>
		</div>

		<?php /* فرم کامل ۵ بخش تنظیمات (هم‌گام با نمایش ← سفارشی‌سازی) */ ?>
		<form method="post">
			<?php wp_nonce_field( 'pz_oly_adm', 'pz_oly_adm_nonce' ); ?>
			<input type="hidden" name="pz_oly_adm_action" value="save_cfg">

			<?php foreach ( $sections as $sec_id => $sec_info ) :
				list( $sec_title, , $sec_desc ) = $sec_info;
				?>
				<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:18px;margin-bottom:16px">
					<h2 style="margin-top:0;margin-bottom:4px"><?php echo esc_html( $sec_title ); ?></h2>
					<?php if ( $sec_desc ) : ?>
						<p class="description" style="margin-top:0;margin-bottom:12px"><?php echo esc_html( $sec_desc ); ?></p>
					<?php endif; ?>

					<table class="form-table" role="presentation" style="margin-top:0">
						<?php foreach ( $map as $opt_key => $cfg ) :
							list( $label, $type, $def, $desc, $s ) = $cfg;
							if ( $s !== $sec_id ) continue;
							$val = pz_oly_opt( $opt_key, $def );
							?>
							<tr>
								<th scope="row" style="width:260px">
									<label for="f-<?php echo esc_attr( $opt_key ); ?>"><?php echo esc_html( $label ); ?></label>
								</th>
								<td>
									<?php if ( $type === 'checkbox' ) : ?>
										<label>
											<input type="checkbox" id="f-<?php echo esc_attr( $opt_key ); ?>"
											       name="<?php echo esc_attr( $opt_key ); ?>" value="1"
											       <?php checked( (int) $val, 1 ); ?>>
											<?php echo esc_html( $desc ); ?>
										</label>
									<?php elseif ( $type === 'number' ) : ?>
										<input type="number" id="f-<?php echo esc_attr( $opt_key ); ?>"
										       name="<?php echo esc_attr( $opt_key ); ?>"
										       value="<?php echo (int) $val; ?>" min="1" max="20" step="1"
										       class="small-text">
										<?php if ( $desc ) : ?>
											<p class="description"><?php echo esc_html( $desc ); ?></p>
										<?php endif; ?>
									<?php elseif ( $type === 'textarea' ) : ?>
										<textarea id="f-<?php echo esc_attr( $opt_key ); ?>"
										          name="<?php echo esc_attr( $opt_key ); ?>"
										          rows="2" class="large-text"
										          style="max-width:620px"><?php echo esc_textarea( (string) $val ); ?></textarea>
										<?php if ( $desc ) : ?>
											<p class="description"><?php echo esc_html( $desc ); ?></p>
										<?php endif; ?>
									<?php else : ?>
										<input type="text" id="f-<?php echo esc_attr( $opt_key ); ?>"
										       name="<?php echo esc_attr( $opt_key ); ?>"
										       value="<?php echo esc_attr( (string) $val ); ?>"
										       class="regular-text" style="width:100%;max-width:520px">
										<?php if ( $desc ) : ?>
											<p class="description"><?php echo esc_html( $desc ); ?></p>
										<?php endif; ?>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>

					<p class="submit" style="margin:0;padding-top:8px">
						<button type="submit" class="button button-primary">ذخیرهٔ همهٔ تنظیمات المپیاد</button>
					</p>
				</div>
			<?php endforeach; ?>
		</form>
	</div>
	<?php
}
