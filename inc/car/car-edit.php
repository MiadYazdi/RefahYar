<?php
/**
 * ✏️ ویرایش کامل پروندهٔ خرید خودرو توسط مدیر — نسخه ۳.۵۹.۰
 *
 * خواستهٔ کارفرما:
 *   «اینجوری بزار که من بتونم این صفحه رو ویرایش کنم، مثلاً تمام اطلاعات
 *    طرف رو بیاره مثل قسمت ثبت نهایی خودم، ببینم اطلاعاتش، هم بتونم
 *    درستش کنم … قسمت کشویی و اطلاعات، همه‌چی رو بتونم تغییر بدم چون
 *    خودم ادمین سایتم … این برای آقای یزدی مدیرعامل هست.»
 *
 * یک فرم، دو جا:
 *   ۱ کارتابل سایت:  /hr/?view=car&edit=ID      (برای آقای یزدی و منابع انسانی)
 *   ۲ پیشخوان:       admin.php?page=pz-car-edit&id=ID
 * هر دو از همین پرونده استفاده می‌کنند تا دو نسخهٔ جدا از یک منطق نداشته باشیم.
 *
 * 🔒 قفل‌های ایمنی:
 *   · فقط فیلدهای فهرست‌شده (whitelist) — هیچ ستون دیگری از دیتابیس
 *   · کد ملی اینجا قابل تغییر نیست (کلید یکتاست) → مسیرش: خودرو ← افراد مجاز
 *   · هر تغییر با مقدار قبلی و تازه در «گزارش فعالیت» ثبت می‌شود
 *   · مدارک (عکس‌ها) اینجا دست نمی‌خورند؛ همان صفحهٔ «مدارک» مسئولشان است
 *
 * @package RefahYar
 * @since   3.59.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) فهرست فیلدهای قابل ویرایش
 * ═══════════════════════════════════════════════════ */

/**
 * @return array key => [ label, type, group, extra ]
 *   type: text | tel | num | textarea | select | sheba | status
 */
function pz_car_edit_fields() {
	return [
		/* ── شخصی ── */
		'first_name'    => [ 'نام',                 'text', 'شخصی' ],
		'last_name'     => [ 'نام خانوادگی',        'text', 'شخصی' ],
		'mobile'        => [ 'شماره همراه',         'tel',  'شخصی' ],
		'shenas_no'     => [ 'شماره شناسنامه',      'text', 'شخصی' ],
		'shenas_serial' => [ 'سریال شناسنامه',      'text', 'شخصی' ],

		/* ── محل خدمت و نشانی ── */
		'unit'          => [ 'محل خدمت',            'select',   'نشانی', 'units' ],
		'region'        => [ 'شهرستان / منطقه',     'select',   'نشانی', 'regions' ],
		'address'       => [ 'نشانی کامل',          'textarea', 'نشانی' ],
		'postcode'      => [ 'کد پستی',             'text',     'نشانی' ],
		'tel_code'      => [ 'کد شهر',              'tel',      'نشانی' ],
		'tel_no'        => [ 'تلفن ثابت',           'tel',      'نشانی' ],

		/* ── خودرو ── */
		'car_model'     => [ 'خودرو',               'select', 'خودرو', 'models' ],
		'car_color'     => [ 'رنگ',                 'select', 'خودرو', 'colors' ],
		'agency_name'   => [ 'نام نمایندگی',        'text',   'خودرو' ],
		'agency_code'   => [ 'کد نمایندگی',         'text',   'خودرو' ],

		/* ── مالی ── */
		'bank_name'     => [ 'بانک',                'select', 'مالی', 'banks' ],
		'sheba'         => [ 'شماره شبا',           'sheba',  'مالی' ],
		'amount'        => [ 'مبلغ (تومان)',        'num',    'مالی' ],

		/* ── سایر ── */
		'note'          => [ 'توضیحات',             'textarea', 'سایر' ],
		'status'        => [ 'وضعیت پرونده',        'status',   'سایر' ],
	];
}

/** گزینه‌های هر کشویی */
function pz_car_edit_options( $which, $current = '' ) {

	$out = [];

	switch ( $which ) {
		case 'units':
			$out = (array) pz_car_units();
			break;
		case 'colors':
			$out = (array) pz_car_colors();
			break;
		case 'banks':
			$out = (array) pz_car_banks();
			break;
		case 'models':
			$out = (array) pz_car_models();
			break;
		case 'regions':
			foreach ( (array) pz_car_regions() as $prov => $cities ) {
				foreach ( (array) $cities as $c ) $out[] = $c;
			}
			$out = array_values( array_unique( $out ) );
			break;
	}

	/* 🛡 اگر مقدار فعلیِ این پرونده در فهرست نبود، گم نشود */
	$current = trim( (string) $current );
	if ( $current !== '' && ! in_array( $current, $out, true ) ) {
		array_unshift( $out, $current );
	}

	return $out;
}

/** وضعیت‌های مجاز */
function pz_car_edit_statuses() {
	return [
		'draft' => 'در حال تکمیل',
		'done'  => 'ثبت نهایی',
	];
}


/* ═══════════════════════════════════════════════════
 *  ۲) خواندن و ذخیره
 * ═══════════════════════════════════════════════════ */

function pz_car_edit_get( $id ) {
	global $wpdb;
	$id = (int) $id;
	if ( ! $id || ! pz_car_table_exists( 'reg' ) ) return null;
	$tr = pz_car_table( 'reg' );
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tr} WHERE id = %d", $id ) );
}

/**
 * ذخیرهٔ فرم ویرایش
 *
 * @param int   $id
 * @param array $in داده‌های خام فرم (بدون اسلش)
 * @return array [ ok(bool), msg(string), changes(array) ]
 */
function pz_car_edit_save( $id, $in ) {

	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();

	global $wpdb;

	$row = pz_car_edit_get( $id );
	if ( ! $row ) return [ false, 'پرونده پیدا نشد.', [] ];

	$fields = pz_car_edit_fields();
	$data   = [];
	$fmt    = [];
	$notes  = [];

	foreach ( $fields as $key => $f ) {

		if ( ! array_key_exists( $key, $in ) ) continue;

		$raw = is_string( $in[ $key ] ) ? $in[ $key ] : '';
		$old = (string) ( $row->$key ?? '' );

		switch ( $f[1] ) {

			case 'tel':
				if ( $key === 'mobile' ) {
					$v = pz_car_clean_mobile( $raw );
					if ( $v === '' && trim( $raw ) !== '' ) {
						$notes[] = 'شمارهٔ همراه معتبر نبود و تغییر نکرد.';
						continue 2;
					}
					if ( $v === '' ) continue 2;   /* خالی = دست نزن */
				} else {
					$v = preg_replace( '/\D/', '', pz_car_fa_digits( $raw ) );
				}
				break;

			case 'num':
				$v = (string) absint( pz_car_fa_digits( $raw ) );
				break;

			case 'sheba':
				$clean = pz_car_clean_sheba( $raw );
				if ( $clean !== '' && ! pz_car_check_sheba( $clean ) ) {
					$notes[] = 'شماره شبا معتبر نبود و تغییر نکرد.';
					continue 2;
				}
				$v = $clean;
				break;

			case 'status':
				$st = sanitize_key( $raw );
				$v  = array_key_exists( $st, pz_car_edit_statuses() ) ? $st : $old;
				break;

			case 'select':
				$v    = sanitize_text_field( $raw );
				$opts = pz_car_edit_options( $f[3] ?? '', $old );
				if ( $v !== '' && ! in_array( $v, $opts, true ) ) {
					$notes[] = sprintf( '«%s» در فهرست «%s» نبود و تغییر نکرد.', $v, $f[0] );
					continue 2;
				}
				break;

			case 'textarea':
				$v = sanitize_textarea_field( $raw );
				break;

			default:
				$v = sanitize_text_field( $raw );
		}

		if ( (string) $v === $old ) continue;

		$data[ $key ] = $v;
		$fmt[]        = ( $f[1] === 'num' ) ? '%d' : '%s';
		$changes[]    = [ 'label' => $f[0], 'old' => $old, 'new' => (string) $v ];
	}

	$changes = $changes ?? [];

	if ( ! $data ) {
		$msg = 'چیزی تغییر نکرده بود.';
		if ( $notes ) $msg = '⚠️ ' . implode( ' ', array_unique( $notes ) );
		return [ false, $msg, [] ];
	}

	$tr = pz_car_table( 'reg' );

	/* زمان به‌روزرسانی */
	$data['updated_at'] = current_time( 'mysql' );
	$fmt[]              = '%s';

	$wpdb->update( $tr, $data, [ 'id' => (int) $id ], $fmt, [ '%d' ] );

	/* ثبت در گزارش فعالیت — مو‌به‌مو */
	if ( function_exists( 'pz_car_log' ) ) {
		foreach ( $changes as $c ) {
			pz_car_log( 'admin_edit',
				sprintf( '%s: «%s» → «%s»', $c['label'],
					mb_substr( $c['old'], 0, 60 ), mb_substr( $c['new'], 0, 60 ) ),
				(string) $row->nid );
		}
	}

	/* اگر نام عوض شد، فهرست افراد مجاز هم هم‌سان شود */
	if ( isset( $data['first_name'] ) || isset( $data['last_name'] ) || isset( $data['mobile'] ) ) {
		if ( pz_car_table_exists( 'person' ) ) {
			$tp  = pz_car_table( 'person' );
			$upd = [];
			if ( isset( $data['first_name'] ) ) $upd['first_name'] = $data['first_name'];
			if ( isset( $data['last_name'] ) )  $upd['last_name']  = $data['last_name'];
			if ( isset( $data['mobile'] ) )     $upd['mobile']     = $data['mobile'];
			if ( $upd ) {
				$wpdb->update( $tp, $upd, [ 'nid' => (string) $row->nid ],
					array_fill( 0, count( $upd ), '%s' ), [ '%s' ] );
			}
		}
	}

	$msg = sprintf( '✅ %s مورد ذخیره شد.', pz_car_fa_num( count( $changes ) ) );
	if ( $notes ) $msg .= ' ⚠️ ' . implode( ' ', array_unique( $notes ) );

	return [ true, $msg, $changes ];
}


/* ═══════════════════════════════════════════════════
 *  ۳) فرم
 * ═══════════════════════════════════════════════════ */

/**
 * چاپ فرم ویرایش
 *
 * @param object $row
 * @param array  $args [ action_url, back_url, nonce, ctx ]
 */
function pz_car_edit_form( $row, $args = [] ) {

	$ctx    = $args['ctx'] ?? 'admin';           /* admin | site */
	$nonce  = $args['nonce'] ?? 'pz_car_edit_' . (int) $row->id;
	$back   = $args['back_url'] ?? '';
	$action = $args['action_url'] ?? '';

	$fields = pz_car_edit_fields();
	$groups = [];
	foreach ( $fields as $k => $f ) $groups[ $f[2] ][ $k ] = $f;

	$wrap = ( $ctx === 'site' ) ? 'pzc-edit site' : 'pzc-edit admin';
	?>
	<form method="post" class="<?php echo esc_attr( $wrap ); ?>"
	      <?php if ( $action ) : ?>action="<?php echo esc_url( $action ); ?>"<?php endif; ?>>

		<?php wp_nonce_field( $nonce ); ?>
		<input type="hidden" name="pz_car_edit_id" value="<?php echo (int) $row->id; ?>">

		<div class="pzc-edit-head">
			<div>
				<b><?php echo esc_html( trim( $row->first_name . ' ' . $row->last_name ) ?: '—' ); ?></b>
				<span dir="ltr"><?php echo esc_html( $row->nid ); ?></span>
			</div>
			<span class="pzc-edit-note">کد ملی از این صفحه تغییر نمی‌کند —
				مسیرش: خودرو ← افراد مجاز</span>
		</div>

		<?php foreach ( $groups as $gname => $gfields ) : ?>
			<fieldset class="pzc-edit-grp">
				<legend><?php echo esc_html( $gname ); ?></legend>
				<div class="pzc-edit-grid">
					<?php foreach ( $gfields as $key => $f ) :
						$val = (string) ( $row->$key ?? '' );
						?>
						<label class="pzc-edit-f<?php echo $f[1] === 'textarea' ? ' wide' : ''; ?>">
							<span><?php echo esc_html( $f[0] ); ?></span>

							<?php if ( $f[1] === 'select' ) : ?>
								<select name="<?php echo esc_attr( $key ); ?>">
									<option value="">— انتخاب کنید —</option>
									<?php foreach ( pz_car_edit_options( $f[3] ?? '', $val ) as $opt ) : ?>
										<option value="<?php echo esc_attr( $opt ); ?>"
											<?php selected( $val, $opt ); ?>><?php echo esc_html( $opt ); ?></option>
									<?php endforeach; ?>
								</select>

							<?php elseif ( $f[1] === 'status' ) : ?>
								<select name="status">
									<?php foreach ( pz_car_edit_statuses() as $k2 => $lbl ) : ?>
										<option value="<?php echo esc_attr( $k2 ); ?>"
											<?php selected( $row->status, $k2 ); ?>><?php echo esc_html( $lbl ); ?></option>
									<?php endforeach; ?>
								</select>

							<?php elseif ( $f[1] === 'textarea' ) : ?>
								<textarea name="<?php echo esc_attr( $key ); ?>" rows="3"><?php
									echo esc_textarea( $val ); ?></textarea>

							<?php else : ?>
								<input type="text" name="<?php echo esc_attr( $key ); ?>"
								       value="<?php echo esc_attr( $val ); ?>"
								       <?php echo in_array( $f[1], [ 'tel', 'num', 'sheba' ], true )
								       	? 'dir="ltr" inputmode="numeric"' : ''; ?>>
							<?php endif; ?>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		<?php endforeach; ?>

		<div class="pzc-edit-actions">
			<button type="submit" name="pz_car_edit_save" value="1"
			        class="<?php echo $ctx === 'site' ? 'pz-hr-btn' : 'button button-primary button-hero'; ?>">
				💾 ذخیرهٔ تغییرات</button>
			<?php if ( $back ) : ?>
				<a class="<?php echo $ctx === 'site' ? 'pz-hr-minibtn' : 'button'; ?>"
				   href="<?php echo esc_url( $back ); ?>">بازگشت بدون ذخیره</a>
			<?php endif; ?>
		</div>
	</form>

	<style>
	.pzc-edit-head{display:flex;justify-content:space-between;align-items:center;gap:12px;
	  flex-wrap:wrap;margin:10px 0 14px}
	.pzc-edit-head b{font-size:16px}
	.pzc-edit-head span[dir="ltr"]{font-family:monospace;opacity:.75;margin-inline-start:8px}
	.pzc-edit-note{font-size:12px;opacity:.75}
	.pzc-edit-grp{border:1px solid rgba(128,128,128,.28);border-radius:12px;
	  padding:12px 16px 16px;margin:0 0 14px}
	.pzc-edit-grp legend{padding:0 8px;font-weight:700;font-size:13.5px}
	.pzc-edit-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(215px,1fr));gap:12px}
	.pzc-edit-f{display:flex;flex-direction:column;gap:5px;font-size:12.5px}
	.pzc-edit-f.wide{grid-column:1/-1}
	.pzc-edit-f input,.pzc-edit-f select,.pzc-edit-f textarea{
	  width:100%;box-sizing:border-box;font:inherit;font-size:14px;padding:8px 11px;
	  border-radius:10px;border:1px solid rgba(128,128,128,.4);background:transparent;color:inherit}
	.pzc-edit-f textarea{min-height:70px}
	.pzc-edit-actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:6px}
	@media(max-width:640px){.pzc-edit-f input,.pzc-edit-f select,.pzc-edit-f textarea{font-size:16px}}
	</style>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۴) صفحهٔ پیشخوان
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_menu', function () {
	add_submenu_page( null, 'ویرایش پرونده', 'ویرایش پرونده',
		'manage_options', 'pz-car-edit', 'pz_car_edit_admin_page' );
}, 28 );

function pz_car_edit_admin_page() {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	$id  = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$msg = '';

	if ( ! empty( $_POST['pz_car_edit_save'] ) ) {
		$id = absint( $_POST['pz_car_edit_id'] ?? 0 );
		check_admin_referer( 'pz_car_edit_' . $id );
		list( , $msg ) = pz_car_edit_save( $id, wp_unslash( $_POST ) );
	}

	$row = pz_car_edit_get( $id );
	?>
	<div class="wrap pz-car-wrap" dir="rtl">
		<h1>✏️ ویرایش پروندهٔ خرید خودرو</h1>

		<?php if ( $msg ) : ?>
			<div class="notice notice-info is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
		<?php endif; ?>

		<?php if ( ! $row ) : ?>
			<div class="notice notice-error"><p>پرونده پیدا نشد.</p></div>
		<?php else : ?>
			<p>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=pz-car' ) ); ?>">فهرست ثبت‌نام‌ها</a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=pz-car-audit' ) ); ?>">بررسی خودروها</a>
			</p>
			<?php pz_car_edit_form( $row, [
				'ctx'      => 'admin',
				'nonce'    => 'pz_car_edit_' . (int) $row->id,
				'back_url' => admin_url( 'admin.php?page=pz-car-audit' ),
			] ); ?>
		<?php endif; ?>
	</div>
	<?php
}

/** نشانی ویرایش در پیشخوان */
function pz_car_edit_admin_url( $id ) {
	return admin_url( 'admin.php?page=pz-car-edit&id=' . (int) $id );
}
