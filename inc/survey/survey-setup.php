<?php
/**
 * راه‌اندازی خودکار — ساخت برگه و افزودن به منو
 *
 * با یک دکمه، برگهٔ «نظرسنجی هتل کربلا» ساخته می‌شود،
 * الگویش تنظیم و به منوی اصلی اضافه می‌شود.
 *
 * @package RefahYar
 * @since   1.8.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function () {
	add_submenu_page(
		'pz-survey', 'راه‌اندازی', 'راه‌اندازی',
		'manage_options', 'pz-survey-setup', 'pz_sv_page_setup'
	);
/* 🐛 باگ ۲۱ — priority باید بعد از survey-admin.php (۱۰) باشد.
   با priority=5 زیرمنو قبل از ساخت منوی والد «pz-survey» ثبت می‌شد
   و وردپرس آن را نادیده می‌گرفت → صفحه ۴۰۴ می‌داد. */
}, 12 );

/**
 * برگهٔ نظرسنجی موجود را پیدا کن
 */
function pz_sv_find_page() {
	$id = (int) get_option( 'pz_sv_page_id' );
	if ( $id && get_post_status( $id ) === 'publish' ) {
		return get_post( $id );
	}
	// جستجو بر اساس الگو
	$q = get_posts( [
		'post_type'   => 'page',
		'post_status' => 'publish',
		'meta_key'    => '_wp_page_template',
		'meta_value'  => 'page-survey.php',
		'numberposts' => 1,
	] );
	if ( $q ) {
		update_option( 'pz_sv_page_id', $q[0]->ID, false );
		return $q[0];
	}
	return null;
}

function pz_sv_page_setup() {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	$msg = '';

	/* ---------- ساخت برگه ---------- */
	if ( isset( $_POST['pz_sv_make_page'] ) && check_admin_referer( 'pz_sv_setup' ) ) {
		$title = sanitize_text_field( wp_unslash( $_POST['page_title'] ?? 'نظرسنجی هتل کربلا' ) );
		$slug  = sanitize_title( wp_unslash( $_POST['page_slug'] ?? 'feedback' ) );

		$exists = pz_sv_find_page();
		if ( $exists ) {
			$msg = '<div class="notice notice-warning"><p>برگه از قبل وجود دارد: <a href="'
				. esc_url( get_permalink( $exists->ID ) ) . '" target="_blank">'
				. esc_html( $exists->post_title ) . '</a></p></div>';
		} else {
			$pid = wp_insert_post( [
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_content' => '',
			] );
			if ( $pid && ! is_wp_error( $pid ) ) {
				update_post_meta( $pid, '_wp_page_template', 'page-survey.php' );
				update_option( 'pz_sv_page_id', $pid, false );
				$msg = '<div class="notice notice-success"><p>✅ برگه ساخته شد: <a href="'
					. esc_url( get_permalink( $pid ) ) . '" target="_blank">'
					. esc_html( $title ) . '</a></p></div>';
			} else {
				$msg = '<div class="notice notice-error"><p>❌ ساخت برگه ناموفق بود.</p></div>';
			}
		}
	}

	/* ---------- افزودن به منو ---------- */
	if ( isset( $_POST['pz_sv_add_menu'] ) && check_admin_referer( 'pz_sv_setup' ) ) {
		$page = pz_sv_find_page();
		$loc  = sanitize_key( wp_unslash( $_POST['menu_loc'] ?? 'primary' ) );

		if ( ! $page ) {
			$msg = '<div class="notice notice-error"><p>اول برگه را بسازید.</p></div>';
		} else {
			$locations = get_nav_menu_locations();
			$menu_id   = isset( $locations[ $loc ] ) ? (int) $locations[ $loc ] : 0;

			if ( ! $menu_id ) {
				$msg = '<div class="notice notice-error"><p>منویی به این جایگاه اختصاص داده نشده است. '
					. 'ابتدا از <a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '">نمایش ← فهرست‌ها</a> '
					. 'یک منو بسازید و به این جایگاه بدهید.</p></div>';
			} else {
				// آیا از قبل هست؟
				$items = wp_get_nav_menu_items( $menu_id );
				$dup   = false;
				if ( $items ) {
					foreach ( $items as $it ) {
						if ( (int) $it->object_id === (int) $page->ID && 'page' === $it->object ) {
							$dup = true; break;
						}
					}
				}
				if ( $dup ) {
					$msg = '<div class="notice notice-warning"><p>این برگه از قبل در منو هست.</p></div>';
				} else {
					$r = wp_update_nav_menu_item( $menu_id, 0, [
						'menu-item-title'     => $page->post_title,
						'menu-item-object'    => 'page',
						'menu-item-object-id' => $page->ID,
						'menu-item-type'      => 'post_type',
						'menu-item-status'    => 'publish',
					] );
					$msg = ( $r && ! is_wp_error( $r ) )
						? '<div class="notice notice-success"><p>✅ به منو اضافه شد.</p></div>'
						: '<div class="notice notice-error"><p>❌ افزودن به منو ناموفق بود.</p></div>';
				}
			}
		}
	}

	$page      = pz_sv_find_page();
	$locations = get_nav_menu_locations();
	$menus     = get_registered_nav_menus();
	$cfg       = pz_sv_sms_cfg();

	global $wpdb;
	$n_members = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . pz_sv_table_members() );
	$n_answers = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . pz_sv_table_answers() );

	/* وضعیت مراحل */
	$steps = [
		[ 'جدول‌های دیتابیس', true, 'خودکار ساخته شده‌اند' ],
		[ 'برگهٔ نظرسنجی', (bool) $page, $page ? $page->post_title : 'هنوز ساخته نشده' ],
		[ 'لینک در منو', pz_sv_in_menu(), pz_sv_in_menu() ? 'اضافه شده' : 'هنوز اضافه نشده' ],
		[ 'لیست مهمانان', $n_members > 0, pz_sv_fa_num( $n_members ) . ' نفر' ],
		[ 'تنظیمات پیامک', ! empty( $cfg['k_user'] ) && ! empty( $cfg['k_from'] ), ! empty( $cfg['k_user'] ) ? 'وارد شده' : 'خالی' ],
		[ 'آزمایش پیامک', (bool) get_option( 'pz_sv_sms_tested' ), get_option( 'pz_sv_sms_tested' ) ? 'انجام شده' : 'هنوز انجام نشده' ],
	];
	?>
	<div class="wrap">
		<h1>🚀 راه‌اندازی نظرسنجی</h1>
		<?php echo $msg; // phpcs:ignore ?>

		<h2>وضعیت کلی</h2>
		<table class="widefat striped" style="max-width:700px">
			<thead><tr><th style="width:60px">وضعیت</th><th>مرحله</th><th>توضیح</th></tr></thead>
			<tbody>
			<?php foreach ( $steps as $st ) : ?>
				<tr>
					<td style="text-align:center;font-size:18px">
						<?php echo $st[1] ? '✅' : '⬜'; ?>
					</td>
					<td><strong><?php echo esc_html( $st[0] ); ?></strong></td>
					<td style="color:#666"><?php echo esc_html( $st[2] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<form method="post" style="margin-top:30px">
			<?php wp_nonce_field( 'pz_sv_setup' ); ?>

			<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;
				padding:20px 24px;margin-bottom:20px;max-width:700px">
				<h2 style="margin-top:0">۱️⃣ ساخت برگهٔ نظرسنجی</h2>
				<?php if ( $page ) : ?>
					<p>✅ برگه موجود است:
						<a href="<?php echo esc_url( get_permalink( $page->ID ) ); ?>" target="_blank">
							<?php echo esc_html( $page->post_title ); ?></a>
						<a class="button button-small" style="margin-inline-start:8px"
							href="<?php echo esc_url( get_edit_post_link( $page->ID ) ); ?>">ویرایش</a>
					</p>
				<?php else : ?>
					<p>
						<label>عنوان برگه:
							<input type="text" name="page_title" value="نظرسنجی هتل کربلا"
								style="width:260px;margin-inline-start:8px"></label>
					</p>
					<p>
						<label>نامک (آدرس):
							<input type="text" name="page_slug" value="feedback" dir="ltr"
								style="width:180px;margin-inline-start:8px"></label>
						<span style="color:#666;font-size:12.5px">
							→ <?php echo esc_html( home_url( '/feedback/' ) ); ?></span>
					</p>
					<p><button class="button button-primary" name="pz_sv_make_page" value="1">
						ساخت خودکار برگه</button></p>
				<?php endif; ?>
			</div>

			<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;
				padding:20px 24px;margin-bottom:20px;max-width:700px">
				<h2 style="margin-top:0">۲️⃣ افزودن به منوی سایت</h2>
				<?php if ( ! $page ) : ?>
					<p style="color:#666">ابتدا برگه را بسازید.</p>
				<?php else : ?>
					<p>
						<label>جایگاه منو:
							<select name="menu_loc" style="margin-inline-start:8px">
								<?php foreach ( $menus as $k => $label ) :
									$has = ! empty( $locations[ $k ] ); ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php disabled( ! $has ); ?>>
										<?php echo esc_html( $label ); ?>
										<?php echo $has ? '' : ' (منو ندارد)'; ?>
									</option>
								<?php endforeach; ?>
							</select>
						</label>
						<button class="button button-primary" name="pz_sv_add_menu" value="1"
							style="margin-inline-start:10px">افزودن به منو</button>
					</p>
					<p style="color:#666;font-size:12.5px">
						عنوان لینک همان عنوان برگه خواهد بود:
						<strong><?php echo esc_html( $page->post_title ); ?></strong>
					</p>
				<?php endif; ?>
			</div>

		</form>

		<div style="background:#fff;border:1px solid #dcdcde;border-radius:10px;
			padding:20px 24px;max-width:700px">
			<h2 style="margin-top:0">۳️⃣ مراحل بعدی</h2>
			<ol style="line-height:2.1;margin:0 0 0 22px">
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-survey-members' ) ); ?>">
					👥 مهمانان مجاز</a> — لیست موبایل و کد ملی را وارد کنید</li>
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-survey-sms' ) ); ?>">
					📱 تنظیمات پیامک</a> — اطلاعات سامانه پیامک نمونه + آزمایش ارسال</li>
				<li><a href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>">
					⭐ سفارشی‌سازی</a> — ویرایش متن ۱۰ سؤال</li>
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-survey' ) ); ?>">
					📊 نتایج</a> — مشاهدهٔ نظرها</li>
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-survey-stats' ) ); ?>">
					📈 آمار تفصیلی</a> — تعداد هر امتیاز</li>
			</ol>
		</div>
	</div>
	<?php
}

/**
 * آیا برگهٔ نظرسنجی در منویی هست؟
 */
function pz_sv_in_menu() {
	$page = pz_sv_find_page();
	if ( ! $page ) return false;

	foreach ( get_nav_menu_locations() as $menu_id ) {
		if ( ! $menu_id ) continue;
		$items = wp_get_nav_menu_items( $menu_id );
		if ( ! $items ) continue;
		foreach ( $items as $it ) {
			if ( (int) $it->object_id === (int) $page->ID && 'page' === $it->object ) {
				return true;
			}
		}
	}
	return false;
}
