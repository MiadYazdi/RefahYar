<?php
/**
 * 🔒 قفل‌های ورود — نسخه ۳.۷۷.۰
 *
 * متن کارفرما:
 *   «می‌خوام تو یه بخش نشون بدی که کی قفل شده و نمی‌تونه وارد بشه.
 *    شاید بعضی‌ها رو باید یه کاری کنم سریع از لیست ۱۰ دقیقه انتظار
 *    خارج بشه. برای همین گفتم اینو دقیق، مرتب و تمیز تو بخش پیشخوان بیار.»
 *
 * چه چیزی نشان می‌دهد؟
 *   هر کسی که به‌خاطر تلاش‌های ناموفق، ورودش موقتاً بسته شده:
 *   نام و کد ملی (اگر کد ملی معتبری زده باشد) · نشانی شبکه (IP) ·
 *   تعداد تلاش · زمان آخرین تلاش · دقیقهٔ باقی‌مانده تا باز شدن.
 *
 * چه کاری می‌شود کرد؟
 *   «باز کردن» → قفل همان نفر فوراً برداشته می‌شود (بدون انتظار ۱۰ دقیقه).
 *   «باز کردن همه» → همهٔ قفل‌ها یک‌جا.
 *
 * 🔴 نکتهٔ مهم: قفل روی **نشانی شبکه (IP)** است، نه روی شخص. اگر چند
 * نفر از یک اینترنت مشترک (مثلاً شبکهٔ اداره) وارد شوند، همگی یک قفل
 * دارند. برای همین کد ملی‌های تلاش‌شده هم کنار هم نشان داده می‌شوند.
 *
 * @package RefahYar
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) خواندن قفل‌های فعال
 * ═══════════════════════════════════════════════════ */

/**
 * همهٔ قفل‌های فعلی
 *
 * از جدول تنظیمات وردپرس خوانده می‌شود، چون قفل‌ها به‌صورت
 * transient ذخیره می‌شوند و نام کلیدشان با md5 ساخته شده است.
 *
 * @return array فهرست قفل‌ها، تازه‌ترین اول
 */
function pz_hr_locks_all() {
	global $wpdb;

	$max = function_exists( 'pz_hr_opt' ) ? (int) pz_hr_opt( 'login_tries' ) : 5;
	$max = max( 3, $max );

	/* همهٔ شمارنده‌ها */
	$rows = (array) $wpdb->get_results(
		"SELECT option_name, option_value FROM {$wpdb->options}
		 WHERE option_name LIKE '\_transient\_pz\_hr\_try\_%'"
	);

	$out = [];

	foreach ( $rows as $r ) {

		$hash  = substr( $r->option_name, strlen( '_transient_pz_hr_try_' ) );
		$tries = (int) $r->option_value;

		/* زمان پایان قفل */
		$until = (int) get_option( '_transient_timeout_pz_hr_try_' . $hash, 0 );
		if ( $until && $until < time() ) continue;          /* منقضی — نشان نده */

		$info = get_transient( 'pz_hr_tryinfo_' . $hash );
		$info = is_array( $info ) ? $info : [];

		$nids = [];
		foreach ( (array) ( $info['nids'] ?? [] ) as $nid => $d ) {
			$nids[] = [
				'nid'   => (string) $nid,
				'name'  => (string) ( $d['name'] ?? '' ),
				'known' => ! empty( $d['known'] ),
				'n'     => (int) ( $d['n'] ?? 1 ),
			];
		}
		/* پرتلاش‌ترین اول */
		usort( $nids, fn( $a, $b ) => $b['n'] <=> $a['n'] );

		$out[] = [
			'hash'    => $hash,
			'tries'   => $tries,
			'max'     => $max,
			'locked'  => ( $tries >= $max ),
			'ip'      => (string) ( $info['ip'] ?? '' ),
			'first'   => (int) ( $info['first'] ?? 0 ),
			'last'    => (int) ( $info['last'] ?? 0 ),
			'until'   => $until,
			'minutes' => $until ? max( 0, (int) ceil( ( $until - time() ) / 60 ) ) : 0,
			'nids'    => $nids,
		];
	}

	usort( $out, fn( $a, $b ) => $b['last'] <=> $a['last'] );

	return $out;
}

/**
 * باز کردن یک قفل
 *
 * @param string $hash کلید md5 همان نشانی شبکه
 * @return bool
 */
function pz_hr_lock_release( $hash ) {
	$hash = preg_replace( '/[^a-f0-9]/', '', (string) $hash );
	if ( strlen( $hash ) !== 32 ) return false;

	delete_transient( 'pz_hr_try_' . $hash );
	delete_transient( 'pz_hr_tryinfo_' . $hash );
	return true;
}

/**
 * باز کردن همهٔ قفل‌ها
 *
 * @return int تعداد قفل‌هایی که باز شد
 */
function pz_hr_locks_release_all() {
	$n = 0;
	foreach ( pz_hr_locks_all() as $l ) {
		if ( pz_hr_lock_release( $l['hash'] ) ) $n++;
	}
	return $n;
}


/* ═══════════════════════════════════════════════════
 *  ۲) صفحهٔ پیشخوان
 * ═══════════════════════════════════════════════════ */

/* 🚚 ۶.۱.۰ — کارفرما: «قفل‌های ورود هم بزار جایی که فکر می‌کنی درسته خودت».
   این قفل روی **نشانی شبکه (IP)** است و ورودِ همهٔ سامانه‌ها را می‌بندد
   (پنل کارکنان · کارتابل · پیشخوان)، نه فقط ارزیابی عملکرد.
   پس از زیرمنوی «ارزیابی عملکرد» برداشته شد و زیر «امنیت سایت» نشست.
   🔴 اسلاگ (pz-hr-locks) عوض نشد تا پیوندهای قبلی نشکند. */
add_action( 'admin_menu', function () {
	add_submenu_page(
		'pz-security',
		'قفل‌های ورود',
		'قفل‌های ورود',
		'manage_options',
		'pz-hr-locks',
		'pz_hr_locks_page'
	);
}, 26 );

function pz_hr_locks_page() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	$msg = '';

	/* ── باز کردن ── */
	if ( ! empty( $_POST['pz_hr_lock_act'] ) ) {

		check_admin_referer( 'pz_hr_locks' );

		$act = sanitize_key( wp_unslash( $_POST['pz_hr_lock_act'] ) );

		if ( $act === 'one' ) {
			$h  = sanitize_text_field( wp_unslash( $_POST['pz_hr_lock_hash'] ?? '' ) );
			$ok = pz_hr_lock_release( $h );
			$msg = $ok
				? [ 'ok', 'قفل برداشته شد — همین حالا می‌تواند وارد شود.' ]
				: [ 'er', 'این قفل پیدا نشد (شاید خودش منقضی شده باشد).' ];
			if ( $ok && function_exists( 'pz_hr_log' ) ) {
				pz_hr_log( 'lock_release', 'staff', 0, '' );
			}
		} elseif ( $act === 'all' ) {
			$n   = pz_hr_locks_release_all();
			$msg = [ 'ok', sprintf( '%s قفل برداشته شد.', pz_sv_fa_num( $n ) ) ];
			if ( function_exists( 'pz_hr_log' ) ) {
				pz_hr_log( 'lock_release_all', 'staff', 0, '' );
			}
		}
	}

	$locks   = pz_hr_locks_all();
	$n_lock  = 0;
	foreach ( $locks as $l ) if ( $l['locked'] ) $n_lock++;

	$tries_max = function_exists( 'pz_hr_opt' ) ? (int) pz_hr_opt( 'login_tries' ) : 5;
	$lock_min  = function_exists( 'pz_hr_opt' ) ? (int) pz_hr_opt( 'lock_minutes' ) : 15;
	?>
	<div class="wrap pz-hr-locks">
		<h1>🔒 قفل‌های ورود</h1>

		<?php if ( $msg ) : ?>
			<div class="notice notice-<?php echo $msg[0] === 'ok' ? 'success' : 'error'; ?> is-dismissible">
				<p><?php echo esc_html( $msg[1] ); ?></p>
			</div>
		<?php endif; ?>

		<div class="card" style="max-width:900px;margin-bottom:16px">
			<p style="margin-top:0">
				وقتی کسی <b><?php echo esc_html( pz_sv_fa_num( max( 3, $tries_max ) ) ); ?></b> بار
				پشت‌سرهم اشتباه وارد شود، ورودش <b><?php echo esc_html( pz_sv_fa_num( $lock_min ) ); ?></b>
				دقیقه بسته می‌شود. در این صفحه می‌بینید چه کسی الان بسته است و می‌توانید
				<b>فوراً بازش کنید</b> — بدون اینکه منتظر بماند.
			</p>
			<p style="color:#666;font-size:13px;margin-bottom:0">
				این اعداد را در <a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-hr-settings' ) ); ?>">ارزیابی ← تنظیمات ← ورود کارکنان</a>
				تغییر می‌دهید.
			</p>
		</div>

		<?php /* ───── کارت‌های خلاصه ───── */ ?>
		<div class="pzl-cards">
			<div class="pzl-card <?php echo $n_lock ? 'bad' : 'ok'; ?>">
				<b><?php echo esc_html( pz_sv_fa_num( $n_lock ) ); ?></b>
				<span>قفل‌شده (نمی‌تواند وارد شود)</span>
			</div>
			<div class="pzl-card">
				<b><?php echo esc_html( pz_sv_fa_num( count( $locks ) - $n_lock ) ); ?></b>
				<span>در حال شمارش (هنوز قفل نشده)</span>
			</div>
			<div class="pzl-card">
				<b><?php echo esc_html( pz_sv_fa_num( count( $locks ) ) ); ?></b>
				<span>مجموع نشانی‌های شبکه</span>
			</div>
		</div>

		<?php if ( ! $locks ) : ?>
			<div class="card" style="max-width:900px">
				<p style="margin:0;font-size:15px">✅ هیچ‌کس قفل نیست — همه می‌توانند وارد شوند.</p>
			</div>
			<?php return; ?>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'pz_hr_locks' ); ?>

			<table class="widefat striped pzl-tbl">
				<thead><tr>
					<th style="width:56px">وضعیت</th>
					<th>چه کسی تلاش کرده</th>
					<th style="width:130px">نشانی شبکه</th>
					<th style="width:90px">تلاش</th>
					<th style="width:140px">آخرین تلاش</th>
					<th style="width:120px">باز می‌شود تا</th>
					<th style="width:132px">کار</th>
				</tr></thead>
				<tbody>
				<?php foreach ( $locks as $l ) : ?>
					<tr class="<?php echo $l['locked'] ? 'pzl-locked' : ''; ?>">
						<td>
							<?php if ( $l['locked'] ) : ?>
								<span class="pzl-pill bad">🔒 قفل</span>
							<?php else : ?>
								<span class="pzl-pill warn">⏳ شمارش</span>
							<?php endif; ?>
						</td>

						<td>
							<?php if ( ! $l['nids'] ) : ?>
								<span class="pzl-dim">کد ملی ثبت نشده (تلاش قبل از نسخهٔ ۳.۷۷.۰ یا کد ملی خالی)</span>
							<?php else : foreach ( $l['nids'] as $p ) : ?>
								<div class="pzl-who">
									<?php if ( $p['known'] ) : ?>
										<b><?php echo esc_html( $p['name'] ); ?></b>
									<?php else : ?>
										<b class="pzl-unknown">کد ملی در سامانه نیست</b>
									<?php endif; ?>
									<code dir="ltr"><?php echo esc_html( pz_sv_fa_num( $p['nid'] ) ); ?></code>
									<?php if ( $p['n'] > 1 ) : ?>
										<span class="pzl-dim">(<?php
											echo esc_html( pz_sv_fa_num( $p['n'] ) ); ?> بار)</span>
									<?php endif; ?>
								</div>
							<?php endforeach; endif; ?>
						</td>

						<td><code dir="ltr"><?php echo esc_html( $l['ip'] ?: '—' ); ?></code></td>

						<td>
							<b><?php echo esc_html( pz_sv_fa_num( $l['tries'] ) ); ?></b>
							<span class="pzl-dim">از <?php echo esc_html( pz_sv_fa_num( $l['max'] ) ); ?></span>
						</td>

						<td><?php echo esc_html( $l['last']
							? pz_hr_locks_ago( $l['last'] ) : '—' ); ?></td>

						<td>
							<?php if ( $l['minutes'] > 0 ) : ?>
								<?php echo esc_html( pz_sv_fa_num( $l['minutes'] ) ); ?> دقیقهٔ دیگر
							<?php else : ?>
								<span class="pzl-dim">همین حالا</span>
							<?php endif; ?>
						</td>

						<td>
							<button type="submit" name="pz_hr_lock_act" value="one"
								class="button button-primary"
								onclick="this.form.pz_hr_lock_hash.value='<?php echo esc_js( $l['hash'] ); ?>'">
								🔓 باز کن
							</button>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<input type="hidden" name="pz_hr_lock_hash" value="">

			<p style="margin-top:14px">
				<button type="submit" name="pz_hr_lock_act" value="all" class="button"
					onclick="return confirm('همهٔ قفل‌ها برداشته شوند؟');">
					🔓 باز کردن همهٔ قفل‌ها
				</button>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=pz-hr-locks' ) ); ?>">↻ تازه‌سازی</a>
			</p>
		</form>

		<style>
		.pz-hr-locks .pzl-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
			gap:12px;max-width:900px;margin:0 0 16px}
		.pz-hr-locks .pzl-card{background:#fff;border:1px solid #dcdcde;border-radius:10px;
			padding:14px 16px;text-align:center}
		.pz-hr-locks .pzl-card b{display:block;font-size:26px;line-height:1.3;color:#1d2327}
		.pz-hr-locks .pzl-card span{font-size:12.5px;color:#666}
		.pz-hr-locks .pzl-card.bad b{color:#d63638}
		.pz-hr-locks .pzl-card.ok b{color:#2e9f8b}
		.pz-hr-locks .pzl-tbl{max-width:1100px}
		.pz-hr-locks .pzl-tbl .button{white-space:nowrap}
		.pz-hr-locks .pzl-tbl td{vertical-align:middle;padding-top:10px;padding-bottom:10px}
		.pz-hr-locks .pzl-pill{display:inline-block;border-radius:999px;padding:2px 10px;
			font-size:12px;font-weight:700;white-space:nowrap}
		.pz-hr-locks .pzl-pill.bad{background:#fbeaea;color:#b32d2e}
		.pz-hr-locks .pzl-pill.warn{background:#fff3cd;color:#8a6116}
		.pz-hr-locks .pzl-who{margin:2px 0}
		.pz-hr-locks .pzl-who code{font-size:12px;background:#f0f0f1;padding:1px 6px;border-radius:5px}
		.pz-hr-locks .pzl-unknown{color:#b32d2e}
		.pz-hr-locks .pzl-dim{color:#787c82;font-size:12.5px}
		.pz-hr-locks tr.pzl-locked{background:#fff6f6}
		</style>
	</div>
	<?php
}

/**
 * «۳ دقیقه پیش» — متن فارسیِ فاصلهٔ زمانی
 */
function pz_hr_locks_ago( $ts ) {
	$d = time() - (int) $ts;

	if ( $d < 60 )    return 'همین الان';
	if ( $d < 3600 )  return sprintf( '%s دقیقه پیش', pz_sv_fa_num( (int) floor( $d / 60 ) ) );
	if ( $d < 86400 ) return sprintf( '%s ساعت پیش',  pz_sv_fa_num( (int) floor( $d / 3600 ) ) );

	return sprintf( '%s روز پیش', pz_sv_fa_num( (int) floor( $d / 86400 ) ) );
}
