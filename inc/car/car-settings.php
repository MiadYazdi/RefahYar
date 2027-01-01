<?php
/**
 * 🚗 سامانه خودرو — افراد مجاز و تنظیمات
 *
 * خواستهٔ کارفرما:
 *   «فعلا از این استفاده کن برای تست تا اونو بگیرم
 *    خب قابل ویرایش باشه»
 *   «فقط قابل اضافه شدن و ویرایش بزار تو تنظیمات
 *    برای خودم دیگه همه تنظیمات رو»
 *
 * @package RefahYar
 * @since   3.13.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) افراد مجاز
 * ═══════════════════════════════════════════════════ */

function pz_car_admin_people() {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	global $wpdb;
	$msg = pz_car_people_handle();

	if ( ! pz_car_table_exists( 'person' ) ) {
		pz_car_install();
	}

	$tb = pz_car_table( 'person' );
	$q  = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) );

	if ( $q !== '' ) {
		$like = '%' . $wpdb->esc_like( $q ) . '%';
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$tb}
			 WHERE nid LIKE %s OR first_name LIKE %s OR last_name LIKE %s OR mobile LIKE %s
			 ORDER BY last_name ASC LIMIT 300",
			$like, $like, $like, $like
		) );
	} else {
		$rows = $wpdb->get_results( "SELECT * FROM {$tb} ORDER BY last_name ASC LIMIT 300" );
	}

	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tb}" );
	?>
	<div class="wrap pz-car-wrap" dir="rtl">
		<h1>👥 افراد مجاز ثبت‌نام</h1>

		<?php if ( $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
		<?php endif; ?>

		<div class="notice notice-info">
			<p><b>فعلاً برای تست</b> از فهرست ۱۳۶ نفرهٔ سامانهٔ ارزیابی استفاده می‌شود.
			هر وقت فهرست کامل کارکنان سازمان را داشتید، با دکمهٔ
			«درون‌ریزی CSV» جایگزین کنید. <b>همهٔ ردیف‌ها قابل ویرایش‌اند.</b></p>
		</div>

		<div class="pz-car-cards">
			<div class="pz-car-card"><b><?php echo esc_html( pz_car_fa_num( $total ) ); ?></b><span>نفر در فهرست</span></div>
		</div>

		<div class="pz-car-tools">
			<form method="post" style="display:inline">
				<?php wp_nonce_field( 'pz_car_people' ); ?>
				<input type="hidden" name="pz_car_act" value="seed">
				<button class="button">📥 پر کردن از سامانهٔ ارزیابی</button>
			</form>

			<?php /* 🛡 تأیید گرفتن قبل از تغییر کد ملی — نسخه ۳.۵۵.۰ */ ?>
			<script>
			(function () {
				var form = document.currentScript.previousElementSibling;
				while ( form && form.tagName !== 'FORM' ) form = form.previousElementSibling;
				if ( ! form ) return;
				form.addEventListener( 'submit', function ( e ) {
					var changed = [];
					form.querySelectorAll( 'input[data-pz-oldnid]' ).forEach( function ( el ) {
						var now = el.value.trim(), was = el.getAttribute( 'data-pz-oldnid' );
						if ( now !== was ) changed.push( was + ' ← ' + now );
					} );
					if ( ! changed.length ) return;
					if ( ! confirm( 'کد ملی این افراد عوض می‌شود:\n\n' + changed.join( '\n' )
						+ '\n\nپروندهٔ ثبت‌نام و مدارکشان هم با همین کد جدید منتقل می‌شود.\nمطمئنید؟' ) ) {
						e.preventDefault();
					}
				} );
			})();
			</script>

			<button type="button" class="button button-primary"
				onclick="document.getElementById('pzCarAdd').hidden=!document.getElementById('pzCarAdd').hidden">
				➕ افزودن دستی</button>

			<button type="button" class="button"
				onclick="document.getElementById('pzCarImp').hidden=!document.getElementById('pzCarImp').hidden">
				📤 درون‌ریزی CSV</button>

			<form method="get" style="display:inline;margin-inline-start:auto">
				<input type="hidden" name="page" value="pz-car-people">
				<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>"
				       placeholder="جستجوی نام یا کد ملی">
				<button class="button">🔍</button>
			</form>
		</div>

		<?php /* افزودن دستی */ ?>
		<div id="pzCarAdd" class="pz-car-panel" hidden>
			<form method="post">
				<?php wp_nonce_field( 'pz_car_people' ); ?>
				<input type="hidden" name="pz_car_act" value="add">
				<div class="pz-car-grid">
					<label><span>کد ملی <b>*</b></span><input type="text" name="nid" maxlength="10" required></label>
					<?php /* نسخه ۳.۱۶.۰ — خواستهٔ کارفرما: نام اجباری نباشد.
					        فقط کد ملی و موبایل لازم است — کاربر خودش
					        هنگام ثبت‌نام نامش را پر می‌کند. */ ?>
					<label><span>نام</span><input type="text" name="first_name" maxlength="60"></label>
					<label><span>نام خانوادگی</span><input type="text" name="last_name" maxlength="80"></label>
					<label><span>موبایل <b>*</b></span><input type="text" name="mobile" maxlength="11" dir="ltr" required></label>
					<label><span>کد پرسنلی</span><input type="text" name="emp_code" maxlength="20"></label>
					<label><span>محل خدمت</span><input type="text" name="unit" maxlength="160"></label>
					<label><span>شهرستان / منطقه</span><input type="text" name="region" maxlength="160"></label>
				</div>
				<button class="button button-primary">افزودن</button>
			</form>
		</div>

		<?php /* درون‌ریزی */ ?>
		<div id="pzCarImp" class="pz-car-panel" hidden>
			<form method="post" enctype="multipart/form-data">
				<?php wp_nonce_field( 'pz_car_people' ); ?>
				<input type="hidden" name="pz_car_act" value="import">
				<p><b>ستون‌های فایل:</b>
					<code>کد ملی , نام , نام خانوادگی , موبایل , کد پرسنلی , محل خدمت , شهرستان</code></p>
				<p class="description">🔴 فایل باید <b>CSV UTF-8</b> باشد وگرنه فارسی خراب می‌شود.</p>
				<input type="file" name="csv" accept=".csv,text/csv" required>
				<label style="display:block;margin:9px 0">
					<input type="checkbox" name="replace" value="1">
					پاک کردن فهرست فعلی و جایگزینی کامل
				</label>
				<button class="button button-primary">درون‌ریزی</button>
			</form>
		</div>

		<?php if ( ! $rows ) : ?>
			<div class="pz-car-empty"><p><b>فهرست خالی است.</b></p>
			<p class="description">دکمهٔ «پر کردن از سامانهٔ ارزیابی» را بزنید.</p></div>
		<?php else : ?>
			<?php /* 🐛 نسخه ۳.۵۴.۰ — باگ «ذخیره نمی‌شود»
			        قبلاً هر ردیف یک <form> داشت که مستقیم داخل <tr> بود.
			        این HTML نامعتبر است: مرورگر تگ فرم را از دل جدول
			        بیرون می‌اندازد (foster parenting) و بسته به مرورگر،
			        کادرها دیگر به آن فرم وصل نیستند → دکمهٔ 💾 چیزی
			        نمی‌فرستد و ویرایش ذخیره نمی‌شود.
			        حالا کل جدول داخل یک فرم معتبر است و نام کادرها
			        آرایه‌ای است: rows[ID][field]. */ ?>
			<form method="post">
			<?php wp_nonce_field( 'pz_car_people' ); ?>
			<input type="hidden" name="pz_car_act" value="edit">

			<table class="widefat striped" style="margin-top:12px">
				<thead><tr>
					<th>کد ملی</th><th>نام</th><th>نام خانوادگی</th><th>موبایل</th>
					<th>محل خدمت</th><th>شهرستان</th><th>فعال</th><th>عملیات</th>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $p ) :
					$rid = (int) $p->id;
					$nm  = 'rows[' . $rid . ']';
					?>
					<tr>
						<?php /* 🆔 نسخه ۳.۵۵.۰ — خواستهٔ کارفرما: «قابلیت اصلاح کد ملی هم بزار»
						        کد ملی کلید یکتاست، پس هنگام تغییر، پروندهٔ ثبت‌نام و
						        گزارش فعالیت هم خودکار منتقل می‌شوند. */ ?>
						<td><input type="text" name="<?php echo esc_attr( $nm ); ?>[nid]" dir="ltr"
							value="<?php echo esc_attr( $p->nid ); ?>" maxlength="10"
							inputmode="numeric" style="width:110px;font-family:monospace"
							data-pz-oldnid="<?php echo esc_attr( $p->nid ); ?>"
							title="کد ملی ۱۰ رقمی — با تغییر آن، پروندهٔ ثبت‌نام همین شخص هم منتقل می‌شود"></td>
						<td><input type="text" name="<?php echo esc_attr( $nm ); ?>[first_name]"
							value="<?php echo esc_attr( $p->first_name ); ?>" style="width:100%"></td>
						<td><input type="text" name="<?php echo esc_attr( $nm ); ?>[last_name]"
							value="<?php echo esc_attr( $p->last_name ); ?>" style="width:100%"></td>
						<td><input type="text" name="<?php echo esc_attr( $nm ); ?>[mobile]" dir="ltr"
							value="<?php echo esc_attr( $p->mobile ); ?>" style="width:110px"></td>
						<td><input type="text" name="<?php echo esc_attr( $nm ); ?>[unit]"
							value="<?php echo esc_attr( $p->unit ); ?>" style="width:100%"></td>
						<td><input type="text" name="<?php echo esc_attr( $nm ); ?>[region]"
							value="<?php echo esc_attr( $p->region ); ?>" style="width:100%"></td>
						<td style="text-align:center">
							<input type="hidden" name="<?php echo esc_attr( $nm ); ?>[seen]" value="1">
							<input type="checkbox" name="<?php echo esc_attr( $nm ); ?>[active]" value="1"
								<?php checked( (int) $p->active, 1 ); ?>></td>
						<td style="white-space:nowrap">
							<button type="submit" class="button button-small"
								name="pz_car_save_id" value="<?php echo (int) $rid; ?>"
								title="ذخیرهٔ همین ردیف">💾</button>
							<a class="button button-small" style="color:#b32d2e"
							   onclick="return confirm('حذف شود؟')"
							   href="<?php echo esc_url( wp_nonce_url( admin_url(
									'admin.php?page=pz-car-people&pz_del=' . $rid ),
									'pz_car_del_' . $rid ) ); ?>">🗑</a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<p style="margin-top:12px">
				<button type="submit" class="button button-primary"
					name="pz_car_save_all" value="1">💾 ذخیرهٔ همهٔ ردیف‌های این صفحه</button>
				<span class="description" style="margin-inline-start:8px">
					می‌توانید چند ردیف را با هم اصلاح کنید و یک‌بار ذخیره بزنید.</span>
			</p>
			</form>

			<?php if ( count( $rows ) >= 300 ) : ?>
				<p class="description">فقط ۳۰۰ ردیف نمایش داده می‌شود. برای یافتن بقیه جستجو کنید.</p>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php pz_car_admin_css(); ?>
	<style>
	/* ═══ ۴.۶.۰ — خواستهٔ کارفرما: «کادرها خیلی بده، گرادیان بزار،
	   بعد تو یه ردیف باشن» (صفحهٔ افراد مجاز ثبت‌نام) ═══ */

	.pz-car-panel{background:linear-gradient(135deg,#ffffff,#f1f7f6);
	  border:1px solid #dcdcde;border-radius:14px;
	  padding:18px 20px;margin:12px 0;
	  box-shadow:0 2px 12px rgba(16,42,67,.06)}

	/* ۷ کادر در یک ردیف؛ روی نمایشگر کوچک‌تر خودش می‌شکند */
	.pz-car-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));
	  gap:12px;align-items:end;margin-bottom:15px}
	@media (max-width:1500px){ .pz-car-grid{grid-template-columns:repeat(4,minmax(0,1fr))} }
	@media (max-width:1000px){ .pz-car-grid{grid-template-columns:repeat(2,minmax(0,1fr))} }
	@media (max-width:600px){  .pz-car-grid{grid-template-columns:1fr} }

	/* 🐛 ۴.۶.۰ — label یک ستون فلکس است؛ پس متن و نشانهٔ «*» دو آیتم
	   جدا می‌شدند و «*» می‌افتاد خط بعد → کادرهای «کد ملی» و «موبایل»
	   یک پله پایین‌تر از بقیه می‌نشستند. حالا هر دو داخل یک <span>اند. */
	.pz-car-grid label{display:flex;flex-direction:column;gap:6px;
	  font-size:12px;font-weight:600;color:#50575e;min-width:0}
	.pz-car-grid label > span{display:block;white-space:nowrap;
	  overflow:hidden;text-overflow:ellipsis}
	.pz-car-grid b{color:#b32d2e;font-weight:400}

	.pz-car-grid input{width:100%;height:36px;min-height:36px;
	  border:1px solid #cfd8dc;border-radius:9px;padding:0 11px;
	  background:linear-gradient(180deg,#ffffff,#eef5f4);
	  box-shadow:inset 0 1px 2px rgba(16,42,67,.05);
	  transition:border-color .2s,box-shadow .2s,background .2s}
	.pz-car-grid input:focus{outline:none;border-color:#2e9f8b;background:#fff;
	  box-shadow:0 0 0 3px rgba(46,159,139,.18)}

	/* کادرهای داخل جدول هم همان شکل را بگیرند */
	.pz-car-wrap table.widefat input[type="text"]{
	  height:32px;border:1px solid #cfd8dc;border-radius:8px;padding:0 9px;
	  background:linear-gradient(180deg,#ffffff,#f2f8f7)}
	.pz-car-wrap table.widefat input[type="text"]:focus{outline:none;
	  border-color:#2e9f8b;box-shadow:0 0 0 3px rgba(46,159,139,.16);background:#fff}

	/* دکمهٔ افزودن — هم‌رنگ برند */
	.pz-car-panel .button-primary{border-radius:9px;height:34px;
	  background:linear-gradient(135deg,#2e9f8b,#1f7f70);
	  border-color:#1f7f70;text-shadow:none;box-shadow:0 2px 8px rgba(46,159,139,.3)}
	.pz-car-panel .button-primary:hover{background:linear-gradient(135deg,#34b39b,#248c7b)}

	/* ───── حالت شب پیشخوان ─────
	   (کادرهای تیرهٔ یک‌دست #11161b در حالت شب مثل مستطیل سیاه دیده می‌شدند) */
	body.pz-dark-admin .pz-car-panel{
	  background:linear-gradient(135deg,#242d37,#1a2027) !important;
	  border-color:#333d49 !important}
	body.pz-dark-admin .pz-car-grid label{color:#9fb0c0}
	body.pz-dark-admin .pz-car-grid input,
	body.pz-dark-admin .pz-car-wrap table.widefat input[type="text"]{
	  background:linear-gradient(180deg,#273039,#171d24);
	  border-color:#3d4a58;color:#dfe6ee;
	  box-shadow:inset 0 1px 2px rgba(0,0,0,.35)}
	body.pz-dark-admin .pz-car-grid input:focus,
	body.pz-dark-admin .pz-car-wrap table.widefat input[type="text"]:focus{
	  border-color:#2e9f8b;background:linear-gradient(180deg,#2b353f,#1b222a);
	  box-shadow:0 0 0 3px rgba(46,159,139,.25);
	  /* 🐛 ۴.۶.۰ — حالت شب یک حلقهٔ آبی هم می‌گذاشت؛ دو حلقهٔ ناهماهنگ
	     می‌شد. حلقه را نگه می‌داریم (برای دسترس‌پذیری) ولی هم‌رنگ برند. */
	  outline-color:#2e9f8b}
	body.pz-dark-admin .pz-car-grid input::placeholder{color:#6f8091}
	</style>
	<?php
}

/**
 * پردازش اقدام‌های صفحهٔ افراد
 */
function pz_car_people_handle() {

	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();

	global $wpdb;

	/* حذف */
	if ( ! empty( $_GET['pz_del'] ) ) {
		$id = absint( $_GET['pz_del'] );
		if ( wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'pz_car_del_' . $id ) ) {
			$wpdb->delete( pz_car_table( 'person' ), [ 'id' => $id ], [ '%d' ] );
			return 'حذف شد.';
		}
		return '';
	}

	if ( empty( $_POST['pz_car_act'] ) ) return '';
	check_admin_referer( 'pz_car_people' );

	$act = sanitize_key( $_POST['pz_car_act'] );
	$tb  = pz_car_table( 'person' );

	/* پر کردن از سامانهٔ ارزیابی */
	if ( $act === 'seed' ) {
		$n = pz_car_seed_from_hr();
		return sprintf( '%s نفر افزوده شد.', pz_car_fa_num( $n ) );
	}

	/* افزودن دستی */
	if ( $act === 'add' ) {
		$nid = preg_replace( '/\D/', '', pz_car_fa_digits( wp_unslash( $_POST['nid'] ?? '' ) ) );
		if ( strlen( $nid ) !== 10 ) return 'کد ملی باید ۱۰ رقم باشد.';

		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tb} WHERE nid = %s", $nid ) );
		if ( $exists ) return 'این کد ملی از قبل در فهرست است.';

		$wpdb->insert( $tb, [
			'nid'        => $nid,
			'first_name' => sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) ),
			'last_name'  => sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) ),
			'mobile'     => pz_car_clean_mobile( wp_unslash( $_POST['mobile'] ?? '' ) ),
			'emp_code'   => sanitize_text_field( wp_unslash( $_POST['emp_code'] ?? '' ) ),
			'unit'       => sanitize_text_field( wp_unslash( $_POST['unit'] ?? '' ) ),
			'region'     => sanitize_text_field( wp_unslash( $_POST['region'] ?? '' ) ),
			'active'     => 1,
		], [ '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' ] );

		return 'افزوده شد.';
	}

	/* ویرایش — نسخه ۳.۵۴.۰ بازنویسی شد
	 *
	 * متن کارفرما: «اسم این فرد رو تغییر دادم و تصحیح کردم ولی در
	 * دیتابیس تغییر نمی‌کنه و اسم فرد هنوز مهدی هست».
	 *
	 * دو ریشه داشت:
	 *   ۱ فرم داخل <tr> نامعتبر بود (بالاتر توضیح داده شد)
	 *   ۲ نام در دو جدول جدا نگهداری می‌شود: افراد مجاز (person) و
	 *     پروندهٔ ثبت‌نام (reg). در گزارش‌ها و پنل، نامِ پروندهٔ ثبت‌نام
	 *     نشان داده می‌شود؛ پس اصلاحِ فهرست مجاز به‌تنهایی دیده نمی‌شد.
	 *     حالا هر دو با هم اصلاح می‌شوند.
	 */
	if ( $act === 'edit' ) {

		$rows_in = ( isset( $_POST['rows'] ) && is_array( $_POST['rows'] ) )
			? wp_unslash( $_POST['rows'] ) : [];

		/* کدام ردیف‌ها ذخیره شوند؟ یکی، یا همهٔ صفحه */
		$ids = [];
		if ( ! empty( $_POST['pz_car_save_all'] ) ) {
			$ids = array_map( 'absint', array_keys( $rows_in ) );
		} elseif ( ! empty( $_POST['pz_car_save_id'] ) ) {
			$ids = [ absint( $_POST['pz_car_save_id'] ) ];
		} elseif ( ! empty( $_POST['id'] ) ) {
			/* سازگاری با فرم قدیمی (تک‌ردیفی) */
			$id  = absint( $_POST['id'] );
			$ids = [ $id ];
			$rows_in[ $id ] = [
				'first_name' => $_POST['first_name'] ?? '',
				'last_name'  => $_POST['last_name']  ?? '',
				'mobile'     => $_POST['mobile']     ?? '',
				'unit'       => $_POST['unit']       ?? '',
				'region'     => $_POST['region']     ?? '',
				'active'     => empty( $_POST['active'] ) ? 0 : 1,
				'seen'       => 1,
			];
			$rows_in = wp_unslash( $rows_in );
		}

		$ids = array_values( array_filter( $ids ) );
		if ( ! $ids ) return 'چیزی برای ذخیره نبود.';

		$n_saved = 0;
		$n_reg   = 0;
		$notes   = [];

		foreach ( $ids as $id ) {

			$in = $rows_in[ $id ] ?? null;
			if ( ! is_array( $in ) ) continue;

			$before = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tb} WHERE id = %d", $id ) );
			if ( ! $before ) continue;

			/* 🆔 نسخه ۳.۵۵.۰ — اول کد ملی (چون کلید یکتاست) */
			if ( array_key_exists( 'nid', $in ) ) {
				$r_nid = pz_car_change_nid( $before, $in['nid'] );
				if ( $r_nid['note'] !== '' ) $notes[] = $r_nid['note'];
				if ( $r_nid['ok'] ) {
					$n_saved++;
					$before = $wpdb->get_row( $wpdb->prepare(
						"SELECT * FROM {$tb} WHERE id = %d", $id ) );
				}
			}

			$data = [
				'first_name' => sanitize_text_field( $in['first_name'] ?? '' ),
				'last_name'  => sanitize_text_field( $in['last_name'] ?? '' ),
				'mobile'     => pz_car_clean_mobile( $in['mobile'] ?? '' ),
				'unit'       => sanitize_text_field( $in['unit'] ?? '' ),
				'region'     => sanitize_text_field( $in['region'] ?? '' ),
				'active'     => empty( $in['active'] ) ? 0 : 1,
			];

			/* 🛡 موبایل نامعتبر نباید موبایل درست را پاک کند */
			if ( $data['mobile'] === '' && $before->mobile !== '' ) {
				$data['mobile'] = $before->mobile;
				$notes[] = 'شمارهٔ موبایل معتبر نبود و دست‌نخورده ماند.';
			}

			$wpdb->update( $tb, $data, [ 'id' => $id ],
				[ '%s', '%s', '%s', '%s', '%s', '%d' ], [ '%d' ] );

			/* ✅ خواندن دوباره از دیتابیس — ادعا نکنیم، مطمئن شویم */
			$after = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tb} WHERE id = %d", $id ) );
			if ( $after && (
				$after->first_name !== $before->first_name ||
				$after->last_name  !== $before->last_name  ||
				$after->mobile     !== $before->mobile     ||
				$after->unit       !== $before->unit       ||
				$after->region     !== $before->region     ||
				(int) $after->active !== (int) $before->active ) ) {
				$n_saved++;
			}

			/* 🔗 همگام‌سازی با پروندهٔ ثبت‌نام (همان کد ملی) */
			$n_reg += pz_car_sync_person_to_reg( $after ?: $before );

			/* ℹ️ اگر در سامانهٔ ارزیابی نام دیگری هست، فقط خبر بده */
			if ( count( $ids ) === 1 ) {
				$hint = pz_car_hr_name_hint( $after ?: $before );
				if ( $hint !== '' ) $notes[] = $hint;
			}
		}

		if ( ! $n_saved && ! $n_reg ) {
			/* اگر چیزی ذخیره نشد ولی دلیلی داشتیم، دلیل را بگوییم —
			   نه پیام مبهم «چیزی تغییر نکرده بود» */
			return $notes
				? '⚠️ ' . implode( ' ', array_unique( $notes ) ) . ' چیز دیگری هم تغییر نکرده بود.'
				: 'چیزی تغییر نکرده بود.';
		}

		$msg = sprintf( '%s ردیف ذخیره شد.', pz_car_fa_num( $n_saved ) );
		if ( $n_reg ) {
			$msg .= sprintf( ' پروندهٔ ثبت‌نام %s نفر هم اصلاح شد.', pz_car_fa_num( $n_reg ) );
		}
		if ( $notes ) $msg .= ' ⚠️ ' . implode( ' ', array_unique( $notes ) );

		return $msg;
	}

	/* درون‌ریزی CSV */
	if ( $act === 'import' ) {
		if ( empty( $_FILES['csv']['tmp_name'] ) ) return 'فایلی انتخاب نشد.';

		$path = $_FILES['csv']['tmp_name'];
		if ( ! is_uploaded_file( $path ) ) return 'فایل معتبر نیست.';

		if ( ! empty( $_POST['replace'] ) ) {
			$wpdb->query( "TRUNCATE TABLE {$tb}" );
		}

		$fh = fopen( $path, 'r' );
		if ( ! $fh ) return 'فایل باز نشد.';

		/* حذف BOM */
		$bom = fread( $fh, 3 );
		if ( $bom !== "\xEF\xBB\xBF" ) rewind( $fh );

		$head = fgetcsv( $fh );
		$n = 0;

		while ( ( $r = fgetcsv( $fh ) ) !== false ) {
			$nid = preg_replace( '/\D/', '', pz_car_fa_digits( $r[0] ?? '' ) );
			if ( strlen( $nid ) !== 10 ) continue;

			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tb} WHERE nid = %s", $nid ) );
			if ( $exists ) continue;

			$wpdb->insert( $tb, [
				'nid'        => $nid,
				'first_name' => sanitize_text_field( $r[1] ?? '' ),
				'last_name'  => sanitize_text_field( $r[2] ?? '' ),
				'mobile'     => pz_car_clean_mobile( $r[3] ?? '' ),
				'emp_code'   => sanitize_text_field( $r[4] ?? '' ),
				'unit'       => sanitize_text_field( $r[5] ?? '' ),
				'region'     => sanitize_text_field( $r[6] ?? '' ),
				'active'     => 1,
			], [ '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' ] );
			$n++;
		}

		fclose( $fh );
		return sprintf( '%s نفر درون‌ریزی شد.', pz_car_fa_num( $n ) );
	}

	return '';
}


/**
 * 💬 متن پیش‌فرض پیام «مجاز نیستید» — نسخه ۳.۵۷.۰
 *
 * 🔴 درس نسخه ۳.۵۲.۰:
 *   در آن نسخه برای آینهٔ سفارشی‌سازی یک متن پیش‌فرضِ **تازه** نوشتم
 *   («…فهرست افراد مجاز نیست. با واحد منابع انسانی…») بدون اینکه به
 *   کارفرما بگویم. بعد با اولین «انتشار» در سفارشی‌سازی، همان متن در
 *   دیتابیس نوشته شد و روی سایت ظاهر شد. کارفرما به‌درستی اعتراض کرد.
 *
 *   حالا متن پیش‌فرض **فقط یک جا** تعریف می‌شود و همان متن اصلیِ
 *   قالب است — نه چیز تازه‌ای که کسی نخواسته.
 *
 * @return string
 */
function pz_car_msg_not_allowed_default() {
	return 'کد ملی شما در فهرست مجاز این طرح نیست. در صورت اشتباه با پشتیبانی تماس بگیرید.';
}


/**
 * 🆔 تغییر کد ملی یک نفر — نسخه ۳.۵۵.۰
 *
 * خواستهٔ کارفرما: «قابلیت اصلاح کد ملی هم بزار».
 *
 * چرا ساده نیست؟ کد ملی کلید یکتای سامانه است و در سه جدول تکرار شده:
 *   · person → فهرست افراد مجاز
 *   · reg    → پروندهٔ ثبت‌نام (مدارک با reg_id به آن وصل‌اند)
 *   · log    → گزارش فعالیت
 * اگر فقط یکی عوض شود، پروندهٔ طرف «گم» می‌شود. پس هر سه با هم منتقل می‌شوند.
 *
 * قواعد ایمنی:
 *   ۱ باید دقیقاً ۱۰ رقم باشد (ارقام فارسی هم پذیرفته می‌شود)
 *   ۲ نباید کد ملی شخص دیگری باشد (نه در افراد مجاز، نه در ثبت‌نام‌ها)
 *   ۳ اگر رقم کنترلی درست نباشد، ذخیره می‌شود ولی هشدار داده می‌شود
 *
 * @param object $p      ردیف فعلی افراد مجاز
 * @param string $raw    مقدار تازه‌ای که مدیر تایپ کرده
 * @return array [ ok => bool, nid => string, note => string ]
 */
function pz_car_change_nid( $p, $raw ) {

	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_files_cache_clear' ) )  pz_car_files_cache_clear();
	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();

	global $wpdb;

	$old = (string) $p->nid;
	$new = preg_replace( '/\D/', '', pz_car_fa_digits( (string) $raw ) );

	/* چیزی عوض نشده */
	if ( $new === '' || $new === $old ) {
		return [ 'ok' => false, 'nid' => $old, 'note' => '' ];
	}

	/* ۱ طول */
	if ( strlen( $new ) !== 10 ) {
		return [ 'ok' => false, 'nid' => $old, 'note' => sprintf(
			'کد ملی باید دقیقاً ۱۰ رقم باشد؛ «%s» ذخیره نشد و کد قبلی (%s) سر جایش ماند.',
			$new, $old ) ];
	}

	/* ۲ تکراری نباشد — افراد مجاز */
	$tp   = pz_car_table( 'person' );
	$dupe = $wpdb->get_row( $wpdb->prepare(
		"SELECT id, first_name, last_name FROM {$tp} WHERE nid = %s AND id <> %d",
		$new, (int) $p->id ) );

	if ( $dupe ) {
		return [ 'ok' => false, 'nid' => $old, 'note' => sprintf(
			'کد ملی %s از قبل برای «%s» در فهرست هست؛ تغییر انجام نشد.',
			$new, trim( $dupe->first_name . ' ' . $dupe->last_name ) ?: 'یک نفر دیگر' ) ];
	}

	/* ۲-ب تکراری نباشد — پروندهٔ ثبت‌نام شخص دیگر */
	if ( pz_car_table_exists( 'reg' ) ) {
		$tr    = pz_car_table( 'reg' );
		$busy  = $wpdb->get_row( $wpdb->prepare(
			"SELECT id, first_name, last_name FROM {$tr} WHERE nid = %s", $new ) );
		$mine  = $wpdb->get_row( $wpdb->prepare(
			"SELECT id FROM {$tr} WHERE nid = %s", $old ) );

		if ( $busy && ( ! $mine || (int) $busy->id !== (int) $mine->id ) ) {
			return [ 'ok' => false, 'nid' => $old, 'note' => sprintf(
				'کد ملی %s پروندهٔ ثبت‌نام «%s» است؛ برای جلوگیری از قاطی شدن پرونده‌ها، تغییر انجام نشد.',
				$new, trim( $busy->first_name . ' ' . $busy->last_name ) ?: 'یک نفر دیگر' ) ];
		}
	}

	/* ۳ انتقال در هر سه جدول */
	$wpdb->update( $tp, [ 'nid' => $new ], [ 'id' => (int) $p->id ], [ '%s' ], [ '%d' ] );

	$moved = [];

	if ( pz_car_table_exists( 'reg' ) ) {
		$tr = pz_car_table( 'reg' );
		$n  = $wpdb->query( $wpdb->prepare(
			"UPDATE {$tr} SET nid = %s WHERE nid = %s", $new, $old ) );
		if ( $n ) $moved[] = 'پروندهٔ ثبت‌نام و مدارک';
	}

	if ( pz_car_table_exists( 'log' ) ) {
		$tl = pz_car_table( 'log' );
		$n  = $wpdb->query( $wpdb->prepare(
			"UPDATE {$tl} SET nid = %s WHERE nid = %s", $new, $old ) );
		if ( $n ) $moved[] = 'گزارش فعالیت';
	}

	$note = sprintf( 'کد ملی از %s به %s تغییر کرد', $old, $new );
	if ( $moved ) $note .= ' و ' . implode( ' و ', $moved ) . ' هم منتقل شد';
	$note .= '.';

	/* رقم کنترلی — جلوی ذخیره را نمی‌گیرد، فقط خبر می‌دهد */
	if ( ! pz_car_check_nid( $new ) ) {
		$note .= ' ⚠️ رقم کنترلی این کد ملی استاندارد نیست؛ اگر از درستی‌اش مطمئنید مشکلی ندارد.';
	}

	if ( function_exists( 'pz_car_log' ) ) {
		pz_car_log( 'nid_change', 'کد ملی از ' . $old . ' به ' . $new . ' تغییر کرد', $new );
	}

	return [ 'ok' => true, 'nid' => $new, 'note' => $note ];
}


/**
 * ℹ️ آیا در سامانهٔ ارزیابی همین شخص نام دیگری دارد؟ — نسخه ۳.۵۴.۰
 *
 * فقط **خواندن** است و چیزی را عوض نمی‌کند؛ چون جدول کارکنانِ
 * سامانهٔ ارزیابی مالِ سامانهٔ دیگری است و نباید خودسرانه دست بخورد.
 * فقط به مدیر خبر می‌دهد که آنجا هم باید اصلاح کند.
 *
 * @param object $p ردیف افراد مجاز
 * @return string  متن هشدار یا رشتهٔ خالی
 */
function pz_car_hr_name_hint( $p ) {

	global $wpdb;

	if ( ! $p || empty( $p->nid ) )           return '';
	if ( ! function_exists( 'pz_hr_table' ) ) return '';

	$t   = pz_hr_table( 'staff' );
	$has = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) );
	if ( ! $has ) return '';

	$s = $wpdb->get_row( $wpdb->prepare(
		"SELECT first_name, last_name FROM {$t} WHERE nid = %s LIMIT 1", $p->nid ) );
	if ( ! $s ) return '';

	$here  = trim( $p->first_name . ' ' . $p->last_name );
	$there = trim( $s->first_name . ' ' . $s->last_name );

	if ( $here === '' || $there === '' || $here === $there ) return '';

	return sprintf(
		'ℹ️ در سامانه خدمات کارکنان رفاه‌یار همین کد ملی با نام «%s» ثبت است؛ '
		. 'اگر آنجا هم باید اصلاح شود: سامانه خدمات کارکنان رفاه‌یار ← کارکنان.',
		$there
	);
}


/**
 * 🔗 هم‌سان‌سازی نام و مشخصات با پروندهٔ ثبت‌نام — نسخه ۳.۵۴.۰
 *
 * چرا لازم است؟ چون نام در دو جدول جداست:
 *   · person → فهرست افراد مجاز (همین صفحه)
 *   · reg    → پروندهٔ ثبت‌نام خودرو (گزارش‌ها، اکسل، کارتابل و پنل
 *              از این یکی می‌خوانند)
 * تا قبل از این، اصلاحِ فهرست مجاز روی پروندهٔ ثبت‌نام اثر نداشت و
 * کارفرما نام قدیمی را می‌دید.
 *
 * ⚠️ فقط نام، نام خانوادگی و موبایل هم‌سان می‌شوند.
 *    هیچ‌کدام از فیلدهای خرید خودرو (خودرو · رنگ · شبا · مبلغ ·
 *    آدرس · مدارک) دست نمی‌خورند.
 *
 * @param object $p ردیف جدول افراد مجاز
 * @return int  ۱ اگر پروندهٔ ثبت‌نام واقعاً عوض شد، وگرنه ۰
 */
function pz_car_sync_person_to_reg( $p ) {

	/* 🚀 ۳.۷۵.۰ — حافظهٔ موقت تازه شود تا دادهٔ کهنه دیده نشود */
	if ( function_exists( 'pz_car_people_cache_clear' ) ) pz_car_people_cache_clear();

	global $wpdb;

	if ( ! $p || empty( $p->nid ) )          return 0;
	if ( ! pz_car_table_exists( 'reg' ) )    return 0;

	$tr  = pz_car_table( 'reg' );
	$reg = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tr} WHERE nid = %s", $p->nid ) );

	if ( ! $reg ) return 0;   /* هنوز ثبت‌نام نکرده — چیزی برای اصلاح نیست */

	$data = [];

	if ( (string) $p->first_name !== '' && $reg->first_name !== $p->first_name ) {
		$data['first_name'] = $p->first_name;
	}
	if ( (string) $p->last_name !== '' && $reg->last_name !== $p->last_name ) {
		$data['last_name'] = $p->last_name;
	}
	if ( (string) $p->mobile !== '' && $reg->mobile !== $p->mobile ) {
		$data['mobile'] = $p->mobile;
	}

	if ( ! $data ) return 0;

	$wpdb->update( $tr, $data, [ 'id' => (int) $reg->id ],
		array_fill( 0, count( $data ), '%s' ), [ '%d' ] );

	if ( function_exists( 'pz_car_log' ) ) {
		pz_car_log( 'person_edit',
			'اصلاح نام/موبایل از فهرست افراد مجاز: ' . implode( ' · ', array_keys( $data ) ),
			$p->nid );
	}

	return 1;
}


/* ═══════════════════════════════════════════════════
 *  ۲) تنظیمات
 * ═══════════════════════════════════════════════════ */

function pz_car_admin_settings() {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	$msg = '';

	if ( ! empty( $_POST['pz_car_save'] ) ) {
		check_admin_referer( 'pz_car_settings' );

		/* 🚚 ۶.۰.۰ — 'slug' از این فهرست برداشته شد؛ حالا در
		   «کارکنان سازمان ← ⚙️ تنظیمات سامانه» ذخیره می‌شود.
		   اگر اینجا می‌ماند، ارسال این فرم مقدار آنجا را پاک می‌کرد. */
		$keys_text = [ 'sms_text', 'msg_not_allowed', 'title', 'intro',
		               'dest_sheba', 'dest_name' ];
		foreach ( $keys_text as $k ) {
			pz_car_set_opt( $k, sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) ) );
		}

		$keys_area = [ 'models', 'colors', 'banks', 'units', 'regions' ];
		foreach ( $keys_area as $k ) {
			pz_car_set_opt( $k, sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) );
		}

		pz_car_set_opt( 'amount', absint( pz_car_fa_digits( $_POST['amount'] ?? 0 ) ) );
		pz_car_set_opt( 'session_hours', max( 1, min( 72, absint( $_POST['session_hours'] ?? 4 ) ) ) );
		/* ⏳ نسخه ۳.۲۹.۰ — صفر یعنی خاموش، پس max(0,...) نه max(1,...) */
		pz_car_set_opt( 'session_idle', max( 0, min( 240, absint( $_POST['session_idle'] ?? 5 ) ) ) );
		/* 🖼 نسخه ۳.۴۴.۰ — تصویر */
		pz_car_set_opt( 'img_autorotate', empty( $_POST['img_autorotate'] ) ? 0 : 1 );
		pz_car_set_opt( 'img_max_px',  (int) ( $_POST['img_max_px'] ?? 2500 ) <= 0 ? 0
			: max( 800, min( 6000, absint( $_POST['img_max_px'] ) ) ) );
		pz_car_set_opt( 'img_quality', max( 60, min( 100, absint( $_POST['img_quality'] ?? 88 ) ) ) );

		/* 📄 نسخه ۳.۴۲.۰ — صفحه‌بندی فهرست */
		pz_car_set_opt( 'rows_per_page', max( 10, min( 500, absint( $_POST['rows_per_page'] ?? 50 ) ) ) );
		/* 🔢 نسخه ۳.۴۱.۰ — باگ ۵۷ و ۵۶ */
		pz_car_set_opt( 'code_len',    max( 4,  min( 8,   absint( $_POST['code_len']    ?? 5 ) ) ) );
		pz_car_set_opt( 'resend_wait', max( 30, min( 600, absint( $_POST['resend_wait'] ?? 120 ) ) ) );
		pz_car_set_opt( 'max_doc_kb', max( 200, min( 5120, absint( $_POST['max_doc_kb'] ?? 2048 ) ) ) );
		pz_car_set_opt( 'max_fi_kb',  max( 200, min( 5120, absint( $_POST['max_fi_kb']  ?? 1024 ) ) ) );
		/* 🚚 ۶.۰.۰ — «فعال بودن سامانه» به «کارکنان سازمان ← ⚙️ تنظیمات سامانه»
		   منتقل شد و دیگر از این فرم نوشته نمی‌شود (وگرنه هر ذخیرهٔ
		   تنظیمات خودرو، سامانه را خاموش می‌کرد). */

		/* 🚗 ۳.۸۱.۰ — بستن فقط ثبت‌نام خودرو (پنل و پروفایل باز می‌ماند) */
		pz_car_set_opt( 'reg_open', empty( $_POST['reg_open'] ) ? 0 : 1 );
		pz_car_set_opt( 'reg_closed_msg',
			sanitize_text_field( wp_unslash( $_POST['reg_closed_msg'] ?? '' ) ) );

		/* 🧪 ۵.۷.۰ — ذخیرهٔ «ورود بدون پیامک» به صفحهٔ کارکنان سازمان منتقل شد
		   (admin.php?page=pz-people&tab=login). اینجا دیگر نوشته نمی‌شود تا
		   ارسال فرمِ این صفحه، تنظیم آنجا را پاک نکند. */

		flush_rewrite_rules();
		$msg = 'تنظیمات ذخیره شد.';

		/* 🗄 6.18.7.16 — افزودن آگاهانه (فقط افزودن، بدون حذف و بدون بازنویسی):
		   فهرست‌های کشویی از این پس فقط از بانک مرکزی wp_pz_geo خوانده می‌شوند،
 پس هر چیز تازه‌ای که در این دو کادر بنویسی باید به بانک افزوده شود.
		   خط‌هایی که «شهرستان»شان نام یک استان باشد (البرز|تهران) رد می‌شوند. */
		if ( ! empty( $_POST['pz_geo_add_lists'] ) ) {
			if ( ! function_exists( 'pz_geo_ready' ) || ! pz_geo_ready() ) {
				$msg .= ' ⚠️ بانک استان/شهرستان آماده نیست؛ نخست در صفحهٔ «👥 کارکنان سازمان»،'
					. ' زبانهٔ «📍 استان و شهرستان»، دو فایل را وارد کن.';
			} else {
				$np = 0;
				$nc = 0;
				$dup = 0;
				$skip = 0;
				foreach ( pz_car_lines( 'units', [] ) as $line ) {
					$nm = trim( (string) $line );
					if ( '' === $nm ) {
						continue;
					}
					if ( pz_geo_add( 'province', '', $nm ) ) {
						++$np;
					} else {
						++$dup;
					}
				}
				$chk = pz_geo_sanitize_pairs( pz_car_lines( 'regions', [] ), pz_geo_provinces() );
				foreach ( $chk[0] as $pair ) {
					if ( pz_geo_add( 'province', '', $pair[0] ) ) {
						++$np;
					}
					if ( pz_geo_add( 'city', $pair[0], $pair[1] ) ) {
						++$nc;
					} else {
						++$dup;
					}
				}
				$skip = (int) $chk[1];
				$msg .= sprintf(
					' 🗄 بانک مرکزی: %s استان و %s شهرستان تازه افزوده شد، %s مورد تکراری ادغام شد',
					pz_car_fa_num( $np ),
					pz_car_fa_num( $nc ),
					pz_car_fa_num( $dup )
				);
				$msg .= $skip ? sprintf(
					' و %s خطِ «استان|نامِ استان» رد شد (این‌ها شهرستان نیستند).',
					pz_car_fa_num( $skip )
				) : '.';
			}
		}
	}
	?>
	<div class="wrap pz-car-wrap" dir="rtl">
		<h1>⚙️ تنظیمات سامانه خودرو</h1>

		<?php if ( $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'pz_car_settings' ); ?>
			<input type="hidden" name="pz_car_save" value="1">

			<h2 class="title">عمومی</h2>
			<table class="form-table">
				<?php /* 🚚 ۶.۱.۰ — «فعال بودن سامانه» کاملاً از اینجا پاک شد.
				        کارفرما: «دیگه نیازی نیست این اینجا باشه، به جاش منتقل شده».
				        جای تازه: کارکنان سازمان ← ⚙️ تنظیمات سامانه (tab=panel) */ ?>
				<?php /* 🚗 نسخه ۳.۸۱.۰ — خواستهٔ کارفرما:
				        «نمی‌خوام کل سامانه رو ببندم، فقط بخش کارت خودرو رو
				         غیرفعال کنم؛ پنل و پروفایل رو بتونه ببینه».
				        پس این تیک از تیک بالا جداست. */ ?>
				<tr><th>ثبت‌نام خودرو</th><td>
					<label><input type="checkbox" name="reg_open" value="1"
						<?php checked( (int) pz_car_opt( 'reg_open', 1 ), 1 ); ?>>
						ثبت‌نام خودرو باز باشد</label>
					<p class="description">
						اگر این یکی را خاموش کنید، کارکنان همچنان
						<strong>وارد می‌شوند و پروفایل خود را می‌بینند</strong>،
						ولی <strong>فقط بخش خرید خودرو</strong> بسته می‌شود:
						ثبت‌نام تازه، ویرایش، بارگذاری مدرک و ثبت نهایی انجام نمی‌شود.
						<br>پرونده‌های ثبت‌شده دست‌نخورده می‌مانند و خودشان می‌توانند ببینندشان.
					</p>
				</td></tr>

				<tr><th>پیام بستن ثبت‌نام</th><td>
					<input type="text" name="reg_closed_msg" style="width:100%;max-width:560px"
						value="<?php echo esc_attr( pz_car_opt( 'reg_closed_msg',
							'ثبت‌نام خرید خودرو در حال حاضر بسته است.' ) ); ?>">
					<p class="description">همین متن به کارکنان نشان داده می‌شود.</p>
				</td></tr>

				<?php /* 🧪 ۶.۱.۰ — «ورود بدون پیامک» کاملاً از اینجا پاک شد
				        (جای تازه: کارکنان سازمان ← 🧪 ورود بدون پیامک). */ ?>
				<?php /* 🔗 ۶.۱.۰ — «نشانی صفحه» کاملاً از اینجا پاک شد
				        (جای تازه: کارکنان سازمان ← ⚙️ تنظیمات سامانه). */ ?>
				<tr><th>عنوان صفحه</th><td>
					<input type="text" name="title" class="regular-text" value="<?php
						echo esc_attr( pz_car_opt( 'title', 'سامانه خدمات کارکنان' ) ); ?>">
				</td></tr>

				<tr><th>متن معرفی</th><td>
					<input type="text" name="intro" class="large-text" value="<?php
						echo esc_attr( pz_car_opt( 'intro',
							'ویژه کارکنان محترم سازمان — برای ورود کد ملی و شماره همراه خود را وارد کنید.' ) ); ?>">
				</td></tr>
			</table>

			<h2 class="title">مبلغ و پرداخت</h2>
			<table class="form-table">
				<tr><th>مبلغ پیش‌فرض (تومان)</th><td>
					<input type="text" name="amount" dir="ltr" value="<?php
						echo esc_attr( pz_car_amount() ); ?>" style="width:180px">
					<p class="description">الان: <b><?php echo esc_html( pz_car_money( pz_car_amount() ) ); ?></b> تومان.
					کاربر می‌تواند هنگام ثبت‌نام مبلغ دیگری وارد کند.</p>
				</td></tr>

				<tr><th>شماره شبای مقصد</th><td>
					<input type="text" name="dest_sheba" dir="ltr" class="regular-text" value="<?php
						echo esc_attr( pz_car_opt( 'dest_sheba', '' ) ); ?>" placeholder="IR…">
					<p class="description">حسابی که کاربر باید به آن واریز کند. با دکمهٔ کپی به کاربر نمایش داده می‌شود.</p>
				</td></tr>

				<tr><th>نام صاحب حساب</th><td>
					<input type="text" name="dest_name" class="regular-text" value="<?php
						echo esc_attr( pz_car_opt( 'dest_name', '' ) ); ?>">
				</td></tr>
			</table>

			<h2 class="title">فهرست‌های کشویی</h2>
			<p class="description">هر مورد در یک خط. برای حذف موقت، خط را پاک کنید.</p>
			<table class="form-table">
				<tr><th>🚗 خودروها</th><td>
					<textarea name="models" rows="7" class="large-text" dir="rtl"
						placeholder="هر خودرو در یک خط"><?php
						echo esc_textarea( pz_car_opt( 'models', '' ) ); ?></textarea>
					<p class="description">🔴 تا این پر نشود، کاربر نمی‌تواند خودرو انتخاب کند.</p>
				</td></tr>

				<tr><th>🎨 رنگ‌ها</th><td>
					<textarea name="colors" rows="6" class="large-text" dir="rtl"><?php
						echo esc_textarea( pz_car_opt( 'colors', implode( "\n", pz_car_colors() ) ) ); ?></textarea>
				</td></tr>

				<tr><th>🏦 بانک‌ها</th><td>
					<textarea name="banks" rows="8" class="large-text" dir="rtl"><?php
						echo esc_textarea( pz_car_opt( 'banks', implode( "\n", pz_car_banks() ) ) ); ?></textarea>
					<p class="description">۱۶ بانک رایج از قبل نوشته شده. اضافه یا کم کنید.</p>
				</td></tr>

				<tr><th>🏢 محل خدمت (استان/معاونت)</th><td>
					<textarea name="units" rows="8" class="large-text" dir="rtl"
						placeholder="هر استان یا معاونت در یک خط"><?php
						echo esc_textarea( pz_car_opt( 'units', '' ) ); ?></textarea>
				</td></tr>

				<tr><th>📍 شهرستان / منطقه</th><td>
					<textarea name="regions" rows="9" class="large-text" dir="rtl"
						placeholder="استان تهران|منطقه 1&#10;استان تهران|منطقه 2&#10;استان البرز|کرج"><?php
						echo esc_textarea( pz_car_opt( 'regions', '' ) ); ?></textarea>
					<p class="description">قالب: <code dir="ltr">نام استان|نام شهرستان</code> — با کلیدِ <b>|</b> جدا کنید.
					این‌طور وقتی کاربر استان را انتخاب کند، فقط شهرستان‌های همان استان نمایش داده می‌شود.</p>
					<p class="description">🗄 <b>۶.۱۸.۷.۱۶:</b> کشویی‌های سایت (فرم، پروفایل، وام/رفاه) <b>فقط از بانک مرکزی</b>
					خوانده می‌شوند؛ این کادرها و بانکِ ربات بیرون می‌آیند فقط وقتی بانک خالی باشد.
					برای اینکه نوشتهٔ همین‌جا در سایت دیده شود، دکمهٔ زیر را بزن (افزودن است، حذف نیست).</p>
					<p><button type="submit" class="button" name="pz_geo_add_lists" value="1">➕ افزودن این دو کادر به بانک مرکزی</button>
						<span class="description">خط‌های «البرز|تهران» (نام شهرستان = نام استان) افزوده نمی‌شوند.</span>
					</p>
					<?php
					$rt    = function_exists( 'pz_car_regions_stats' ) ? pz_car_regions_stats() : array();
					$lines = array();
					if ( ! empty( $rt ) ) {
						$lines[] = 'پوشش فعلی: ' . pz_car_fa_num( (int) ( $rt['geo'] ?? 0 ) ) . ' استان از بانک مرکزی'
							. ( empty( $rt['filled'] ) ? '' : '، ' . pz_car_fa_num( count( (array) $rt['filled'] ) )
								. ' استان از متن همین کادر (این‌ها در بانک مرکزی شهرستان ندارند: '
								. esc_html( implode( '، ', array_slice( array_keys( (array) $rt['filled'] ), 0, 8 ) ) ) . ')' );
					}
					if ( $lines ) : ?>
						<p class="description" style="margin-top:6px"><?php echo implode( '<br>', $lines ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					<?php endif; ?>
				</td></tr>
			</table>

			<h2 class="title">مدارک و امنیت</h2>
			<table class="form-table">
				<tr><th>حداکثر حجم مدارک</th><td>
					<input type="number" name="max_doc_kb" min="200" max="5120"
						value="<?php echo esc_attr( pz_car_opt( 'max_doc_kb', 2048 ) ); ?>" style="width:110px">
					کیلوبایت <span class="description">(۲۰۴۸ = ۲ مگابایت)</span>
				</td></tr>

				<tr><th>حداکثر حجم رسید</th><td>
					<input type="number" name="max_fi_kb" min="200" max="5120"
						value="<?php echo esc_attr( pz_car_opt( 'max_fi_kb', 1024 ) ); ?>" style="width:110px">
					کیلوبایت <span class="description">(۱۰۲۴ = ۱ مگابایت)</span>
				</td></tr>

				<tr><th>📄 تعداد نفر در هر صفحهٔ فهرست</th><td>
					<input type="number" name="rows_per_page" min="10" max="500" step="10"
						value="<?php echo esc_attr( pz_car_opt( 'rows_per_page', 50 ) ); ?>" style="width:90px">
					نفر
					<p class="description">فهرست «ثبت‌نام‌های خرید خودرو» در کارتابل مدیر
					به همین اندازه صفحه‌بندی می‌شود؛ دکمه‌های زیپ دسته‌ای هم با همین عدد
					هماهنگ می‌شوند. <b>پیش‌فرض ۵۰</b></p>
				</td></tr>

				<tr><th>مدت نشست کاربر</th><td>
					<input type="number" name="session_hours" min="1" max="72"
						value="<?php echo esc_attr( pz_car_opt( 'session_hours', 4 ) ); ?>" style="width:90px">
					ساعت
					<p class="description">سقف کل نشست از لحظهٔ ورود — حتی اگر کاربر مدام کار کند.</p>
				</td></tr>

				<tr><th>⏳ خروج خودکار پس از بی‌کاری</th><td>
					<input type="number" name="session_idle" min="0" max="240"
						value="<?php echo esc_attr( pz_car_opt( 'session_idle', 5 ) ); ?>" style="width:90px">
					دقیقه
					<p class="description">اگر کاربر این مدت هیچ کاری نکند (تایپ، کلیک، حرکت موس)
					خودکار خارج می‌شود و باید دوباره وارد شود. <b>۰ = خاموش</b></p>
				</td></tr>
			</table>

			<?php /* 🖼 نسخه ۳.۴۴.۰ — تصویر مدارک */
			$imgsup = function_exists( 'pz_car_img_support' ) ? pz_car_img_support() : [];
			$gd_ok  = ! empty( $imgsup['gd'] );
			?>
			<h2 class="title">🖼 تصویر مدارک</h2>
			<table class="form-table">
				<tr><th>توان این هاست</th><td>
					<p>
						<b>چرخاندن تصویر (GD):</b>
						<?php echo $gd_ok
							? '<span style="color:#0a7">✅ فعال ' . esc_html( $imgsup['gd_ver'] ?? '' ) . '</span>'
							: '<span style="color:#c00">❌ نصب نیست — دکمه‌های چرخش کار نمی‌کنند</span>'; ?>
						&nbsp;·&nbsp;
						<b>خواندن برچسب چرخش (EXIF):</b>
						<?php echo ! empty( $imgsup['exif'] )
							? '<span style="color:#0a7">✅ فعال</span>'
							: '<span style="color:#c60">⚠️ نصب نیست — چرخش خودکار انجام نمی‌شود، ولی دکمهٔ دستی کار می‌کند</span>'; ?>
						&nbsp;·&nbsp;
						<b>حافظهٔ PHP:</b> <?php echo esc_html( $imgsup['memory'] ?? '?' ); ?>
					</p>
					<?php if ( ! $gd_ok ) : ?>
						<p class="description">برای فعال شدن، از میزبان هاست بخواهید افزونهٔ
						<code>php-gd</code> را روشن کند. تا آن زمان فایل‌ها دست‌نخورده ذخیره می‌شوند
						و هیچ‌چیز خراب نمی‌شود.</p>
					<?php endif; ?>
				</td></tr>

				<tr><th>چرخش خودکار عکس‌های گوشی</th><td>
					<label><input type="checkbox" name="img_autorotate" value="1"
						<?php checked( 1, (int) pz_car_opt( 'img_autorotate', 1 ) ); ?>>
						هنگام بارگذاری، برچسب چرخش دوربین روی خودِ عکس اعمال شود</label>
					<p class="description">گوشی‌ها عکس را افقی ذخیره می‌کنند و فقط یک برچسب
					«۹۰ درجه بچرخان» می‌گذارند؛ بعضی برنامه‌ها آن را می‌خوانند و بعضی نه — برای همین
					عکس در سایت درست دیده می‌شد ولی داخل زیپ کج بود. با این تیک، عکس واقعاً چرخانده
					می‌شود و همه‌جا یکسان است. <b>پیش‌فرض: روشن</b></p>
				</td></tr>

				<tr><th>حداکثر اندازهٔ ضلع عکس</th><td>
					<input type="number" name="img_max_px" min="0" max="6000" step="100"
						value="<?php echo esc_attr( pz_car_opt( 'img_max_px', 2500 ) ); ?>" style="width:100px">
					پیکسل
					<p class="description">عکس‌های بزرگ‌تر کوچک می‌شوند (متن شناسنامه و کارت ملی
					در ۲۵۰۰ پیکسل کاملاً خواناست). حجم زیپ و فضای هاست را چند برابر کم می‌کند.
					<b>۰ = دست نزن</b> · پیش‌فرض ۲۵۰۰</p>
				</td></tr>

				<tr><th>کیفیت ذخیرهٔ تصویر</th><td>
					<input type="number" name="img_quality" min="60" max="100"
						value="<?php echo esc_attr( pz_car_opt( 'img_quality', 88 ) ); ?>" style="width:90px">
					درصد
					<p class="description">فقط وقتی عکس چرخانده یا کوچک شود استفاده می‌شود.
					<b>پیش‌فرض ۸۸</b> (تعادل خوانایی و حجم)</p>
				</td></tr>
			</table>

			<h2 class="title">پیامک</h2>
			<table class="form-table">
				<tr><th>🔢 تعداد رقم کد پیامکی</th><td>
					<input type="number" name="code_len" min="4" max="8"
						value="<?php echo esc_attr( pz_car_opt( 'code_len', 5 ) ); ?>" style="width:90px">
					رقم
					<p class="description">هم کدی که پیامک می‌شود و هم «ورود خودکار» مرورگر
					از همین عدد پیروی می‌کنند. <b>پیش‌فرض ۵</b></p>
				</td></tr>

				<tr><th>⏱ فاصله تا ارسال دوبارهٔ کد</th><td>
					<input type="number" name="resend_wait" min="30" max="600"
						value="<?php echo esc_attr( pz_car_opt( 'resend_wait', 120 ) ); ?>" style="width:90px">
					ثانیه
					<p class="description">تا این مدت پیامک تازه فرستاده نمی‌شود؛ کاربر همان کد قبلی
					را وارد می‌کند. <b>پیش‌فرض ۱۲۰ ثانیه</b></p>
				</td></tr>

				<tr><th>متن پیامک کد ورود</th><td>
					<input type="text" name="sms_text" class="large-text" value="<?php
						echo esc_attr( pz_car_opt( 'sms_text',
							'کد ورود شما به سامانه ثبت‌نام خودرو: {code}' ) ); ?>">
					<p class="description"><code>{code}</code> جای کد · <code>{name}</code> جای نام</p>
				</td></tr>

				<tr><th>پیام «مجاز نیستید»</th><td>
					<input type="text" name="msg_not_allowed" class="large-text" value="<?php
						echo esc_attr( pz_car_opt( 'msg_not_allowed',
							pz_car_msg_not_allowed_default() ) ); ?>">
				</td></tr>
			</table>

			<p><button class="button button-primary button-hero">💾 ذخیره تنظیمات</button></p>
		</form>
	</div>
	<?php pz_car_admin_css(); ?>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۳) همان تنظیمات در سفارشی‌ساز پوسته
 *
 *  خواستهٔ کارفرما: «تنظیماتش رو بزار که خودم هم از
 *  بخش پوسته بتونم درستش کنم»
 *
 *  ⚠️ نکتهٔ مهم: این‌ها آینهٔ همان option هستند —
 *  یعنی هر جا تغییر دهید، در دیگری هم دیده می‌شود.
 *  الگوی «پنل سفارشی‌ساز ارزیابی» نسخه ۲.۸.۰.
 * ═══════════════════════════════════════════════════ */

/**
 * فهرست تنظیماتی که در سفارشی‌ساز هم نمایش داده می‌شوند
 *
 * @return array کلید => [ برچسب, نوع, راهنما ]
 */
/**
 * 🗺 نقشهٔ آینهٔ تنظیمات در سفارشی‌سازی
 *
 * قالب هر ردیف: [ برچسب, نوع کنترل, توضیح, بخش ]
 *
 * ⚠️ نسخه ۳.۵۲.۰ — خواستهٔ کارفرما: «هرچی تو تنظیمات رفاه‌یار هست
 * تو قسمت سفارشی‌سازی هم باشه». ۹ تنظیمی که فقط در پیشخوان بودند
 * (پیام رد · نشست · تصویر مدارک · تعداد ردیف · کد پیامکی) اضافه شد
 * و همه در ۵ بخش دسته‌بندی شدند تا فهرست بلند و گیج‌کننده نباشد.
 */
function pz_car_customizer_map() {
	return [
		/* ───── عمومی ───── */
		'enabled'    => [ 'فعال بودن سامانهٔ خدمات کارکنان', 'checkbox',
		                  'اگر خاموش کنید، کسی نمی‌تواند وارد شود.', 'pz_svc_sec' ],
		'reg_open'   => [ 'ثبت‌نام خودرو باز باشد', 'checkbox',
		                  'خاموش = فقط بخش خرید خودرو بسته می‌شود؛ ورود و پروفایل باز می‌ماند.',
		                  'pz_car_sec' ],
		'reg_closed_msg' => [ 'پیام بستن ثبت‌نام خودرو', 'text',
		                  'وقتی ثبت‌نام خودرو بسته باشد همین متن نشان داده می‌شود.', 'pz_car_sec' ],
		/* 🧪 ۳.۸۵.۰ — کد ثابت ورود برای طراح */
		'dev_nid'    => [ 'کد ملی‌های بدون پیامک', 'textarea',
		                  'هر کد ملی در یک خط. شکل «کدملی:کد» هم مجاز است. خالی = خاموش.', 'pz_svc_sec' ],
		'dev_code'   => [ 'کد مشترک ورود بدون پیامک', 'text',
		                  'هم‌اندازهٔ کد پیامکی باشد.', 'pz_svc_sec' ],
		'title'      => [ 'عنوان صفحه', 'text', '', 'pz_car_sec' ],
		'intro'      => [ 'متن معرفی', 'textarea', '', 'pz_car_sec' ],
		'slug'       => [ 'نشانی صفحه', 'text',
		                  'پس از تغییر، تنظیمات ← پیوندهای یکتا را یک‌بار ذخیره کنید.', 'pz_svc_sec' ],
		'msg_not_allowed' => [ 'پیام «مجاز نیستید»', 'text',
		                  'وقتی کد ملی در فهرست افراد مجاز نباشد همین نشان داده می‌شود.', 'pz_car_sec' ],
		'amount'     => [ 'مبلغ پیش‌فرض (تومان)', 'number',
		                  'کاربر می‌تواند مبلغ دیگری وارد کند.', 'pz_car_sec' ],
		'dest_sheba' => [ 'شماره شبای مقصد', 'text', 'با IR شروع شود.', 'pz_car_sec' ],
		'dest_name'  => [ 'نام صاحب حساب', 'text', '', 'pz_car_sec' ],

		/* ───── فهرست‌های کشویی ───── */
		'models'     => [ '🚗 خودروها', 'textarea', 'هر خودرو در یک خط.', 'pz_car_sec_lists' ],
		'colors'     => [ '🎨 رنگ‌ها', 'textarea', 'هر رنگ در یک خط.', 'pz_car_sec_lists' ],
		'banks'      => [ '🏦 بانک‌ها', 'textarea', 'هر بانک در یک خط.', 'pz_car_sec_lists' ],
		'units'      => [ '🏢 محل خدمت', 'textarea', 'هر استان یا معاونت در یک خط.', 'pz_car_sec_lists' ],
		'regions'    => [ '📍 شهرستان‌ها', 'textarea',
		                  'قالب: نام استان|نام شهرستان — با کلید | جدا کنید.', 'pz_car_sec_lists' ],
		'rows_per_page' => [ 'تعداد ردیف در هر صفحهٔ فهرست', 'number',
		                  'بین ۱۰ تا ۵۰۰ — پیش‌فرض ۵۰.', 'pz_car_sec_lists' ],

		/* ───── پیامک و کد ورود ───── */
		'sms_text'   => [ 'متن پیامک کد ورود', 'text', '{code} جای کد قرار می‌گیرد.', 'pz_car_sec_sms' ],
		'code_len'   => [ 'تعداد رقم کد پیامکی', 'number',
		                  'بین ۴ تا ۸ — پیش‌فرض ۵.', 'pz_car_sec_sms' ],
		'resend_wait'=> [ 'فاصلهٔ ارسال دوبارهٔ کد (ثانیه)', 'number',
		                  'بین ۳۰ تا ۶۰۰ — پیش‌فرض ۱۲۰.', 'pz_car_sec_sms' ],

		/* ───── مدارک و تصویر ───── */
		'max_doc_kb' => [ 'حداکثر حجم مدارک (KB)', 'number', '۲۰۴۸ یعنی ۲ مگابایت.', 'pz_car_sec_img' ],
		'max_fi_kb'  => [ 'حداکثر حجم رسید (KB)', 'number', '۱۰۲۴ یعنی ۱ مگابایت.', 'pz_car_sec_img' ],
		'img_autorotate' => [ 'چرخاندن خودکار عکس برعکس', 'checkbox',
		                  'بر اساس اطلاعات EXIF دوربین.', 'pz_car_sec_img' ],
		'img_max_px' => [ 'حداکثر اندازهٔ عکس (پیکسل)', 'number',
		                  'بین ۸۰۰ تا ۶۰۰۰ — عدد ۰ یعنی کوچک نشود.', 'pz_car_sec_img' ],
		'img_quality'=> [ 'کیفیت فشرده‌سازی JPEG', 'number',
		                  'بین ۶۰ تا ۱۰۰ — پیش‌فرض ۸۸.', 'pz_car_sec_img' ],

		/* ───── نشست و امنیت ───── */
		'session_hours' => [ 'مدت اعتبار نشست (ساعت)', 'number',
		                  'بین ۱ تا ۷۲ — پیش‌فرض ۴.', 'pz_car_sec_adv' ],
		'session_idle'  => [ 'خروج خودکار پس از بی‌کاری (دقیقه)', 'number',
		                  'بین ۰ تا ۲۴۰ — عدد ۰ یعنی خاموش.', 'pz_car_sec_adv' ],
	];
}

/**
 * بخش‌های سفارشی‌سازی سامانهٔ خودرو — نسخه ۳.۵۲.۰
 */
function pz_car_customizer_sections() {
	return [
		'pz_car_sec'       => [ '🚗 سامانه خودرو — عمومی', 10,
			'همان تنظیمات پیشخوان ← 🚗 خودرو ← ⚙️ تنظیمات. هر جا تغییر دهید، در دیگری هم اعمال می‌شود.' ],
		'pz_car_sec_lists' => [ '📋 فهرست‌های کشویی', 20,
			'خودرو · رنگ · بانک · محل خدمت · شهرستان — هر مورد در یک خط.' ],
		'pz_car_sec_sms'   => [ '📨 پیامک و کد ورود', 30,
			'متن پیامک، طول کد و فاصلهٔ ارسال دوباره.' ],
		'pz_car_sec_img'   => [ '🖼 مدارک و تصویر', 40,
			'حجم مجاز، چرخش خودکار و کیفیت عکس مدارک.' ],
		'pz_car_sec_adv'   => [ '🔐 نشست کارکنان', 50,
			'مدت اعتبار ورود و خروج خودکار در صفحهٔ /panel.' ],
		/* 🚚 ۶.۱.۰ — تنظیم‌هایی که مالِ خودِ سامانهٔ خدمات کارکنان‌اند
		   (نه خرید خودرو) از بخش «خودرو — عمومی» به اینجا آمدند، تا در
		   سفارشی‌سازی هم سرِ جای درستشان باشند. */
		'pz_svc_sec'       => [ '🧰 سامانه خدمات کارکنان سازمان', 5,
			'فعال بودن سامانه · نشانی صفحه · ورود بدون پیامک — آینهٔ پیشخوان ← کارکنان سازمان.' ],
	];
}

/**
 * حد پایین و بالای تنظیم‌های عددی — دقیقاً مثل صفحهٔ پیشخوان
 *
 * چرا لازم شد؟ چون در سفارشی‌سازی فقط absint اجرا می‌شد و مثلاً
 * می‌شد «کیفیت ۵۰۰» یا «کد ۹۹ رقمی» ذخیره کرد که سامانه را خراب می‌کند.
 */
function pz_car_customizer_range( $key ) {
	$r = [
		'amount'        => [ 0, 100000000000 ],
		'max_doc_kb'    => [ 200, 5120 ],
		'max_fi_kb'     => [ 200, 5120 ],
		'rows_per_page' => [ 10, 500 ],
		'code_len'      => [ 4, 8 ],
		'resend_wait'   => [ 30, 600 ],
		'img_quality'   => [ 60, 100 ],
		'session_hours' => [ 1, 72 ],
		'session_idle'  => [ 0, 240 ],
	];
	return $r[ $key ] ?? null;
}

/**
 * پاک‌سازی مقدار سفارشی‌سازی — با همان قواعد پیشخوان
 */
function pz_car_customizer_sanitize( $value, $key, $type ) {

	if ( $type === 'checkbox' ) return empty( $value ) ? 0 : 1;

	if ( $type === 'number' ) {
		/* img_max_px یک استثناست: صفر یعنی خاموش، وگرنه ۸۰۰ تا ۶۰۰۰ */
		if ( $key === 'img_max_px' ) {
			$v = absint( $value );
			return $v <= 0 ? 0 : max( 800, min( 6000, $v ) );
		}
		$v = absint( $value );
		$r = pz_car_customizer_range( $key );
		return $r ? max( $r[0], min( $r[1], $v ) ) : $v;
	}

	if ( $type === 'textarea' ) return sanitize_textarea_field( $value );

	return sanitize_text_field( $value );
}

/**
 * پیش‌فرض هر کلید — یک جا تعریف شده تا تناقض پیش نیاید
 * (درس باگ ۳۷)
 */
function pz_car_default( $key ) {
	$d = [
		'enabled'    => 1,
		/* 🚗 ۳.۸۱.۰ — بستن فقط ثبت‌نام خودرو. پیش‌فرض **باز** است
		   تا نصب این نسخه هیچ‌چیز را عوض نکند. */
		'reg_open'   => 1,
		'reg_closed_msg' => 'ثبت‌نام خرید خودرو در حال حاضر بسته است.',
		/* 🧪 ۳.۸۵.۰ — کد ثابت ورود؛ پیش‌فرض خالی = خاموش */
		'dev_nid'    => '',
		'dev_code'   => '',
		'title'      => 'سامانه خدمات کارکنان سازمان',
		'intro'      => 'ویژه کارکنان محترم سازمان — برای ورود کد ملی و شماره همراه خود را وارد کنید.',
		'slug'       => 'panel',
		'amount'     => 50000000,
		'dest_sheba' => '',
		'dest_name'  => '',
		'models'     => '',
		'colors'     => '',
		'banks'      => '',
		'units'      => '',
		'regions'    => '',
		'max_doc_kb' => 2048,
		'max_fi_kb'  => 1024,
		'sms_text'   => 'کد ورود شما به سامانه ثبت‌نام خودرو: {code}',
		/* ۳.۵۲.۰ — نه تنظیمی که تا حالا فقط در پیشخوان بودند */
		/* ۳.۵۷.۰ — متن از یک منبع واحد می‌آید، نه یک متن تازه */
		'msg_not_allowed' => pz_car_msg_not_allowed_default(),
		'rows_per_page'   => 50,
		'code_len'        => 5,
		'resend_wait'     => 120,
		'img_autorotate'  => 1,
		'img_max_px'      => 2500,
		'img_quality'     => 88,
		'session_hours'   => 4,
		'session_idle'    => 5,
	];
	return $d[ $key ] ?? '';
}

add_action( 'customize_register', function ( $wp ) {

	/* ۵ بخش — نسخه ۳.۵۲.۰ (قبلاً همه در یک بخش شلوغ بودند) */
	foreach ( pz_car_customizer_sections() as $sid => $sec ) {
		$wp->add_section( $sid, [
			'title'       => $sec[0],
			'priority'    => 20 + $sec[1],
			'description' => $sec[2],
		] );
	}

	$prio = [];

	foreach ( pz_car_customizer_map() as $key => $m ) {

		$id      = 'pz_car_' . $key;
		$type    = $m[1];
		$section = $m[3] ?? 'pz_car_sec';

		$prio[ $section ] = ( $prio[ $section ] ?? 0 ) + 10;

		$wp->add_setting( $id, [
			'type'              => 'option',
			'default'           => pz_car_default( $key ),
			'sanitize_callback' => function ( $value ) use ( $key, $type ) {
				return pz_car_customizer_sanitize( $value, $key, $type );
			},
			'capability'        => 'manage_options',
		] );

		$args = [
			'label'       => $m[0],
			'description' => $m[2],
			'section'     => $section,
			'type'        => $type,
			'priority'    => $prio[ $section ],
		];

		/* حد مجاز عددها روی خود کادر هم نشان داده شود */
		if ( $type === 'number' ) {
			$r = pz_car_customizer_range( $key );
			if ( $r ) $args['input_attrs'] = [ 'min' => $r[0], 'max' => $r[1], 'step' => 1 ];
			if ( $key === 'img_max_px' ) $args['input_attrs'] = [ 'min' => 0, 'max' => 6000, 'step' => 100 ];
		}

		$wp->add_control( $id, $args );
	}
} );

/**
 * همگام‌سازی: وقتی در سفارشی‌ساز ذخیره شد، در option اصلی هم بنویس
 *
 * 🔴 بدون این، دو جای تنظیمات از هم جدا می‌شدند و کاربر
 * گیج می‌شد — دقیقاً مشکلی که در باگ ۳۴ داشتیم.
 */
add_action( 'customize_save_after', function ( $manager ) {

	/* 🛡 نسخه ۳.۵۷.۰ — مهم‌ترین اصلاح این نسخه
	 *
	 * قبلاً با هر بار زدن «انتشار» در سفارشی‌سازی، **همهٔ** تنظیم‌های
	 * خودرو دوباره در دیتابیس نوشته می‌شدند — حتی آنهایی که کاربر
	 * اصلاً لمسشان نکرده بود. برای آن کلیدها مقدار «پیش‌فرض کد»
	 * برگردانده می‌شد و روی مقدار واقعی سایت می‌نشست.
	 *
	 * همین باعث شد پیام «مجاز نیستید» با متنی که کارفرما ننوشته بود
	 * روی سایت ظاهر شود. خطر بزرگ‌ترش این بود که فهرست خودروها،
	 * رنگ‌ها یا بانک‌ها هم با مقدار خالی بازنویسی شود.
	 *
	 * حالا فقط کلیدهایی نوشته می‌شوند که **واقعاً در سفارشی‌سازی
	 * ذخیره شده‌اند** (یعنی option مخصوصشان در دیتابیس وجود دارد).
	 */
	$sentinel = '__pz_never_set__';

	foreach ( array_keys( pz_car_customizer_map() ) as $key ) {

		$id  = 'pz_car_' . $key;
		$set = $manager->get_setting( $id );
		if ( ! $set ) continue;

		/* اگر هرگز ذخیره نشده، دست نزن */
		if ( get_option( $id, $sentinel ) === $sentinel ) continue;

		pz_car_set_opt( $key, $set->value() );
	}

	flush_rewrite_rules();
} );


/**
 * 🧹 پاک‌سازی یک‌بارهٔ متنی که نسخه ۳.۵۲.۰ ناخواسته در دیتابیس نوشت
 *
 * فقط و فقط اگر مقدار ذخیره‌شده **دقیقاً** همان متن تزریق‌شده باشد،
 * آن کلید حذف می‌شود تا دوباره متن اصلی قالب برگردد.
 * اگر کارفرما خودش متنی نوشته باشد، دست نمی‌خورد.
 */
add_action( 'admin_init', function () {

	if ( get_option( 'pz_car_fix_msg_352', 0 ) ) return;

	$bad = 'کد ملی شما در فهرست افراد مجاز نیست. با واحد منابع انسانی تماس بگیرید.';
	$all = get_option( 'pz_car_settings', [] );

	if ( is_array( $all ) && isset( $all['msg_not_allowed'] )
		&& trim( $all['msg_not_allowed'] ) === $bad ) {

		unset( $all['msg_not_allowed'] );
		update_option( 'pz_car_settings', $all );
		delete_option( 'pz_car_msg_not_allowed' );
	}

	update_option( 'pz_car_fix_msg_352', 1 );
}, 5 );

/**
 * و برعکس: وقتی در پیشخوان ذخیره شد، سفارشی‌ساز هم به‌روز شود
 */
add_action( 'update_option_pz_car_settings', function ( $old, $new ) {

	if ( ! is_array( $new ) ) return;

	foreach ( array_keys( pz_car_customizer_map() ) as $key ) {
		if ( array_key_exists( $key, $new ) ) {
			update_option( 'pz_car_' . $key, $new[ $key ] );
		}
	}
}, 10, 2 );
