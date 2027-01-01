<?php
/**
 * 👥 پیشخوان — «کارکنان و دسترسی‌ها» — نسخه ۵.۰.۰
 *
 * دو زبانه:
 *   ۱ فهرست ورود کارکنان سازمان  (چه کسی می‌تواند وارد /panel/ شود)
 *   ۲ مجاز نظرسنجی اماکن          (چه کسی کارت اقامتگاه را می‌بیند)
 *
 * فهرست «مجاز خودرو» همان صفحهٔ قدیمی است (خودرو → افراد مجاز) و
 * عمداً دست‌نخورده ماند تا هیچ‌چیز سامانهٔ خودرو نشکند.
 *
 * @package RefahYar
 * @since   5.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** خروجی امن CSV فهرست مجازِ سرویس انتخاب‌شده؛ فقط نام، نام خانوادگی و موبایل. */
function pz_people_export_access_csv() {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	$svc = isset( $_POST['pz_svc'] ) ? sanitize_key( wp_unslash( $_POST['pz_svc'] ) ) : '';
	if ( $svc === '' || ! pz_acc_service( $svc ) ) wp_die( 'سرویس نامعتبر است.' );
	check_admin_referer( 'pz_people_export_' . $svc );

	global $wpdb;
	$rows = [];

	/* اگر کل کارت برای همه باز است، خروجی نیز بر اساس فهرست فعال کارکنان باشد. */
	if ( $svc === 'loan' && function_exists( 'pz_lr_live' ) && pz_lr_live() ) {
		$rows = function_exists( 'pz_lr_effective_rows' ) ? pz_lr_effective_rows( '', 50000 ) : [];
	} elseif ( pz_acc_open_all( $svc ) ) {
		$people_table = pz_people_table( 'people' );
		$rows = $wpdb->get_results(
			"SELECT first_name, last_name, mobile FROM {$people_table} WHERE active = 1 AND mobile <> '' ORDER BY last_name, first_name",
			ARRAY_A
		);
	} else {
		pz_acc_ready();
		if ( ! pz_acc_table_exists( $svc ) ) wp_die( 'جدول فهرست مجاز در دسترس نیست.' );
		$access_table = pz_acc_table( $svc );
		$people_table = pz_people_table( 'people' );
		$rows = $wpdb->get_results(
			"SELECT COALESCE(NULLIF(a.first_name, ''), p.first_name, '') AS first_name,
			        COALESCE(NULLIF(a.last_name, ''), p.last_name, '') AS last_name,
			        COALESCE(NULLIF(a.mobile, ''), p.mobile, '') AS mobile
			   FROM {$access_table} a
			   LEFT JOIN {$people_table} p ON p.nid = a.nid
			  WHERE a.active = 1
			  ORDER BY last_name, first_name",
			ARRAY_A
		);
	}

	if ( ! is_array( $rows ) ) $rows = [];
	$slug  = sanitize_file_name( remove_accents( $svc ) );
	if ( $slug === '' ) $slug = 'service';

	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="sms-' . $slug . '-' . gmdate( 'Y-m-d' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	if ( ! $out ) wp_die( 'ساخت فایل خروجی ممکن نشد.' );
	fwrite( $out, "\xEF\xBB\xBF" ); // سازگاری با Excel و متن فارسی
	fputcsv( $out, [ 'نام', 'نام خانوادگی', 'شماره موبایل' ] );
	$digit_map = [ '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
		'٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9' ];
	foreach ( $rows as $row ) {
		$row = (array) $row;
		$mobile = strtr( trim( (string) ( $row['mobile'] ?? '' ) ), $digit_map );
		$mobile = preg_replace( '/(?!^\\+)[^0-9]/', '', $mobile );
		if ( ! preg_match( '/^\\+?\\d{7,15}$/', $mobile ) ) continue; // شمارهٔ خالی/نامعتبر برای پیامک صادر نمی‌شود
		$first = trim( (string) ( $row['first_name'] ?? '' ) );
		$last  = trim( (string) ( $row['last_name'] ?? '' ) );
		/* خنثی‌کردن سلول‌های متنیِ بالقوهٔ فرمول در Excel؛ شماره تلفن را تغییر نمی‌دهیم. */
		if ( preg_match( '/^[=+\\-@\\t\\r]/u', $first ) ) $first = "'" . $first;
		if ( preg_match( '/^[=+\\-@\\t\\r]/u', $last ) )  $last  = "'" . $last;
		fputcsv( $out, [ $first, $last, $mobile ] );
	}
	fclose( $out );
	exit;
}
add_action( 'admin_post_pz_people_export_access', 'pz_people_export_access_csv' );


/* ═══════════════════════════════════════════════════
 *  ۱) منو
 * ═══════════════════════════════════════════════════ */

add_action( 'admin_menu', function () {

	add_menu_page(
		'کارکنان و دسترسی‌ها',
		'کارکنان سازمان',
		'manage_options',
		'pz-people',
		'pz_people_admin_page',
		'dashicons-groups',
		27
	);
}, 9 );


/* ═══════════════════════════════════════════════════
 *  ۲) پردازش فرم‌ها
 * ═══════════════════════════════════════════════════ */

function pz_people_admin_handle() {

	if ( ! current_user_can( 'manage_options' ) ) return '';

	/* 🐛 ۶.۱۶.۲ — اگر فرم POST ارسال شده، پارامترهای باقی‌ماندهٔ حذف در نوار آدرس
	   (pz_pdel / pz_pick / pz_sdel) نباید جلوی پردازش فرم یا درون‌ریزی فایل را بگیرند. */
	if ( empty( $_POST['pz_people_act'] ) ) {

		/* حذف از فهرست ورود */
		if ( ! empty( $_GET['pz_pdel'] ) ) {
			$id = absint( $_GET['pz_pdel'] );
			if ( wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'pz_people_del_' . $id ) ) {
				pz_people_delete( $id );
				return 'از فهرست ورود حذف شد.';
			}
			return '';
		}

		/* ➕ ۵.۲.۰ — افزودن یک نفر از فهرست کارکنان با یک کلیک */
		if ( ! empty( $_GET['pz_pick'] ) ) {
			$nid = preg_replace( '/\D/', '', (string) wp_unslash( $_GET['pz_pick'] ) );
			$svc = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
			if ( $svc && pz_acc_service( $svc )
			     && wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'pz_people_pick_' . $svc . '_' . $nid ) ) {
				$r = pz_acc_add( $svc, $nid );
				return $r['msg'];
			}
			return '';
		}

		/* برداشتن دسترسی یک نفر از یک کارت — ۵.۱.۰ */
		if ( ! empty( $_GET['pz_sdel'] ) ) {
			$id  = absint( $_GET['pz_sdel'] );
			$svc = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
			if ( $svc && pz_acc_service( $svc )
			     && wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'pz_people_sdel_' . $svc . '_' . $id ) ) {
				$removed=pz_acc_remove( $svc, $id );
				if($svc==='loan' && !$removed)return 'مجوز تغییر نکرد؛ حساب استثنا محافظت شده است یا ذخیره انجام نشد.';
				return 'دسترسی برداشته شد.';
			}
			return '';
		}

		return '';
	}

	check_admin_referer( 'pz_people' );

	$act = sanitize_key( wp_unslash( $_POST['pz_people_act'] ) );
	$g   = wp_unslash( $_POST );

	/* افزودن به فهرست ورود */
	if ( $act === 'add' ) {
		$r = pz_people_add( [
			'nid'        => $g['pz_nid']    ?? '',
			'first_name' => $g['pz_first']  ?? '',
			'last_name'  => $g['pz_last']   ?? '',
			'mobile'     => $g['pz_mobile'] ?? '',
			'emp_code'   => $g['pz_emp']    ?? '',
			'unit'       => function_exists( 'pz_region_canon' ) ? pz_region_canon( $g['pz_unit'] ?? '' ) : ( $g['pz_unit'] ?? '' ),
			'region'     => $g['pz_region'] ?? '',
		] );
		return $r['msg'];
	}

	/* 📥 ۶.۱۶.۲ — درون‌ریزی دسته‌جمعی کارکنان از اکسل / CSV در زبانهٔ «فهرست کارکنان» */
	if ( $act === 'pimport' && function_exists( 'pz_people_import_file' ) ) {
		$also = ! empty( $g['pz_also_svc'] ) && is_array( $g['pz_also_svc'] ) ? $g['pz_also_svc'] : [];
		$res  = pz_people_import_file( $_FILES['pz_file'] ?? [], false, $also );
		if ( ! $res['ok'] ) return $res['msg'];

		$GLOBALS['pz_people_report'] = $res['report'];
		$r = $res['report'];

		$msg = sprintf(
			'درون‌ریزی کارکنان: %d ردیف خوانده شد · %d نفر تازه به فهرست کارکنان اضافه شدند · %d از قبل بودند · %d نامعتبر.',
			$r['total'], $r['added'], $r['dup'], $r['invalid']
		);
		if ( ! empty( $r['svc_added'] ) ) {
			foreach ( $r['svc_added'] as $sk => $cnt ) {
				$sobj = pz_acc_service( $sk );
				$msg .= sprintf( ' · %d نفر به «%s» دسترسی گرفتند.', (int) $cnt, $sobj['label'] ?? $sk );
			}
		}
		return $msg;
	}

	/* ویرایش ردیف‌ها */
	if ( $act === 'edit' && ! empty( $g['rows'] ) && is_array( $g['rows'] ) ) {
		$n = 0;
		foreach ( $g['rows'] as $id => $d ) {
			if ( pz_people_update( (int) $id, (array) $d ) ) $n++;
		}
		return sprintf( '%d ردیف ذخیره شد.', $n );
	}

	/* 🧪 ۵.۷.۰ — ورود بدون پیامک (کد ثابت) — منتقل‌شده از تنظیمات خودرو */
	if ( $act === 'devcode' && function_exists( 'pz_car_set_opt' ) ) {

		$fa = function_exists( 'pz_car_fa_digits' )
			? pz_car_fa_digits( $g['pz_dev_nid'] ?? '' ) : ( $g['pz_dev_nid'] ?? '' );

		pz_car_set_opt( 'dev_nid', trim( preg_replace( '/[^0-9:\r\n,]/u', '', $fa ) ) );

		$fc = function_exists( 'pz_car_fa_digits' )
			? pz_car_fa_digits( $g['pz_dev_code'] ?? '' ) : ( $g['pz_dev_code'] ?? '' );

		pz_car_set_opt( 'dev_code', preg_replace( '/\D/', '', $fc ) );

		return 'تنظیم «ورود بدون پیامک» ذخیره شد.';
	}

	/* ⚙️ ۶.۰.۰ — تنظیمات خودِ سامانهٔ خدمات کارکنان
	   (فعال بودن · نشانی صفحه) — منتقل‌شده از «خودرو ← تنظیمات».
	   🔴 درس ۱۱۷ — چک‌باکس خاموش POST نمی‌شود، پس input hidden پیش از آن گذاشته شد. */
	if ( $act === 'panelset' && function_exists( 'pz_car_set_opt' ) ) {

		pz_car_set_opt( 'enabled', empty( $g['pz_panel_enabled'] ) ? 0 : 1 );

		$slug = sanitize_title( wp_unslash( $g['pz_panel_slug'] ?? '' ) );
		if ( $slug !== '' ) {
			$old = (string) pz_car_opt( 'slug', 'panel' );
			pz_car_set_opt( 'slug', $slug );
			if ( $slug !== $old ) flush_rewrite_rules();
		}

		return 'تنظیمات سامانهٔ خدمات کارکنان ذخیره شد.';
	}

	/* ═══ ۵.۱.۰ — ماژول عمومی «افراد مجاز هر کارت» ═══ */

	$svc = sanitize_key( $g['pz_svc'] ?? '' );
	$one = $svc ? pz_acc_service( $svc ) : null;
	/* وام: ورود اولیهٔ ۲۹ نفر فقط وقتی لازم است که هنوز انجام نشده؛
	   روی سایت فعلی (ready) این مسیر هیچ‌وقت اجرا نمی‌شود. */
	if($svc==='loan' && $act==='lr_import' && function_exists('pz_lr_policy') && function_exists('pz_lr_apply')){
		$lrp=pz_lr_policy();
		if(($lrp['state']??'')==='ready')return 'فهرست وام قبلاً اعمال شده؛ دوباره بازنویسی نشد.';
		$r=pz_lr_apply($g['pz_lr_ceo']??'');
		return $r['msg'];
	}
	/* وام: درون‌ریزی افراد مجاز دریافت وام (دوره) — فقط مدیران اصلی. */
	if($svc==='loan' && $act==='lr_members_import' && function_exists('pz_lm_can_manage')){
		if(!pz_lm_can_manage())return 'مدیریت وام برای شما فعال نیست؛ فقط مدیران اصلی مجاز هستند.';
		$num=absint($g['pz_lr_period']??0);
		if(!$num)return 'دورهٔ وام را انتخاب کنید.';
		$file=$_FILES['pz_members_file']??[];
		if(empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name']) || ($file['size']??0)>2097152 || !preg_match('/\.(csv|xlsx)$/i',$file['name']??''))return 'فایل CSV یا XLSX حداکثر دو مگابایت انتخاب کنید.';
		$parsed=pz_loan_read_raw_spreadsheet($file);
		if(!$parsed['ok'] || count($parsed['rows'])<2)return 'فایل قابل خواندن نیست یا خالی است.';
		$rows=$parsed['rows'];$headers=array_shift($rows);
		$keys=['nid','first_name','last_name','father','sh_num','emp_code','mobile','contract_type','province','workplace'];
		if(array_values($headers)!==$keys || count($rows)>5000)return 'عنوان ستون‌ها مطابق راهنما باشد؛ حداکثر ۵۰۰۰ ردیف.';
		$added=0;$invalid=0;
		foreach($rows as $idx=>$cells){
			$data=[];foreach($keys as $j=>$key)$data[$key]=sanitize_text_field($cells[$j]??'');
			$id=preg_replace('/\D/','',pz_loan_en_num($data['nid']));
			if(strlen($id)!==10 || !$data['first_name'] || !$data['last_name']){$invalid++;continue;}
			$r=pz_lm_import_member_row($id,$data,$num,pz_lm_actor()['nid']);
			if($r['ok'])$added++;else$invalid++;
		}
		return sprintf('درون‌ریزی افراد مجاز دریافت وام (دوره %d): %d نفر اضافه شد · %d نامعتبر (استان یا اطلاعات ناقص).',$num,$added,$invalid);
	}
	if($svc==='loan' && in_array($act,['svcmode','svcall'],true))return 'وام فقط فهرست مشخص دارد؛ فعال‌کردن برای همه مجاز نیست.';
	if($svc==='loan' && $act==='svcimport' && !empty($g['pz_replace']))return 'جایگزینی کلی وام برای حفظ سه استثنا و سوابق غیرفعال است.';

	/* کلید «همه مجازند» */
	if ( $act === 'svcmode' && $one && ! empty( $one['all_option'] ) ) {
		update_option( $one['all_option'], empty( $g['pz_all'] ) ? 0 : 1 );
		return 'تنظیم دسترسی «' . $one['label'] . '» ذخیره شد.';
	}

	/* افزودن دستی */
	if ( $act === 'svcadd' && $one ) {
		$r = pz_acc_add( $svc, $g['pz_nid_one'] ?? '' );
		return $r['msg'];
	}

	/* 👥 ۵.۳.۰ — افزودن همهٔ کارکنان سازمان به این کارت با یک دکمه */
	if ( $act === 'svcall' && $one ) {

		$nids = pz_acc_all_staff_nids();

		if ( ! $nids ) return 'فهرست کارکنان سازمان خالی است.';

		$r = pz_acc_import_nids( $svc, $nids, false );
		$GLOBALS['pz_acc_report'] = $r;

		return sprintf(
			'افزودن همهٔ کارکنان به «%s»: %d نفر بررسی شدند · %d نفر تازه دسترسی گرفتند · %d از قبل بودند.',
			$one['label'], $r['total'], $r['added'], $r['dup'] );
	}

	/* ➕ ۵.۲.۰ — افزودن چند کد ملی با هم (چسباندن متن) */
	if ( $act === 'svcbulk' && $one ) {

		$txt  = (string) ( $g['pz_bulk'] ?? '' );
		$nids = preg_split( '/[\s,،؛;]+/u', $txt, -1, PREG_SPLIT_NO_EMPTY );

		if ( ! $nids ) return 'چیزی در کادر نوشته نشده بود.';

		$r = pz_acc_import_nids( $svc, $nids, false );
		$GLOBALS['pz_acc_report'] = $r;

		return sprintf(
			'افزودن دستی به «%s»: %d کد خوانده شد · %d نفر دسترسی گرفتند · %d از قبل بودند · %d در فهرست کارکنان نبودند · %d نامعتبر.',
			$one['label'], $r['total'], $r['added'], $r['dup'], $r['notfound'], $r['invalid'] );
	}

	/* درون‌ریزی اکسل / CSV */
	if ( $act === 'svcimport' && $one ) {

		/* 🛡️ همایش بیمه: CSV مرجع نهایی مجوز است؛ اگر ورود عادی کارکنان ندارند فقط همان حساب عمومی ساخته می‌شود، نه حساب HR و نه دسترسی سرویس دیگری. */
		$auto_people = ( $svc === 'insconf' ) ? true : ! empty( $g['pz_autopeople'] );
		$res = pz_acc_import_file( $svc, $_FILES['pz_file'] ?? [],
			! empty( $g['pz_replace'] ), $auto_people );

		if ( ! $res['ok'] ) return $res['msg'];

		$GLOBALS['pz_acc_report'] = $res['report'];
		$r = $res['report'];

		$msg = sprintf(
			'درون‌ریزی «%s»: %d ردیف خوانده شد · %d نفر دسترسی گرفتند · %d از قبل بودند · %d در فهرست کارکنان نبودند · %d نامعتبر.',
			$one['label'], $r['total'], $r['added'], $r['dup'], $r['notfound'], $r['invalid'] );
		if ( ! empty( $r['people_added'] ) ) {
			$msg .= sprintf( ' · %d نفر هم خودکار به فهرست کارکنان سازمان اضافه شدند.', (int) $r['people_added'] );
		}
		if ( ! empty( $r['people_mobile_updated'] ) ) {
			$msg .= sprintf( ' · شمارهٔ همراه %d نفر در فهرست کارکنان به‌روز شد.', (int) $r['people_mobile_updated'] );
		}
		return $msg;
	}

	return '';
}


/* ═══════════════════════════════════════════════════
 *  ۳) صفحه
 * ═══════════════════════════════════════════════════ */

function pz_people_admin_page() {

	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'دسترسی ندارید.' );

	pz_people_ready();

	$msg = pz_people_admin_handle();
	/* 🐛 ۶.۰.۰ — پیش‌فرض «login» بود، پس با باز کردن صفحه زبانهٔ
	   «فهرست کارکنان» روشن می‌شد ولی محتوای «ورود بدون پیامک» می‌آمد. */
	$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'people';
	$url = admin_url( 'admin.php?page=pz-people' );
	?>
	<div class="wrap pz-car-wrap" dir="rtl">
		<h1>👥 کارکنان و دسترسی‌ها</h1>

		<?php if ( $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
		<?php endif; ?>

		<?php
		$pz_svcs_top  = pz_acc_services();
		$pz_total_lst = 1 + count( $pz_svcs_top );
		$pz_fa_words  = [ 1 => 'یک', 2 => 'دو', 3 => 'سه', 4 => 'چهار', 5 => 'پنج', 6 => 'شش', 7 => 'هفت', 8 => 'هشت', 9 => 'نه', 10 => 'ده' ];
		$pz_word_txt  = $pz_fa_words[ $pz_total_lst ] ?? pz_people_fa( $pz_total_lst );
		?>
		<div class="notice notice-info">
			<p><b><?php echo esc_html( $pz_word_txt ); ?> فهرست کاملاً جدا:</b>
			<span class="pzp-chip">۱ ورود به پنل</span>
			<?php
			$pz_chip_i = 2;
			foreach ( $pz_svcs_top as $pz_sk => $pz_sobj ) : ?>
				<span class="pzp-chip"><?php echo esc_html( pz_people_fa( $pz_chip_i ) . ' مجاز ' . ( $pz_sobj['label'] ?? $pz_sk ) ); ?></span>
				<?php $pz_chip_i++;
			endforeach; ?><br>
			افزودن کسی به فهرست ورود، او را به طرح خودرو یا سایر کارت‌ها اضافه <b>نمی‌کند</b>.</p>
		</div>

		<h2 class="nav-tab-wrapper">
			<a class="nav-tab <?php echo $tab === 'people' ? 'nav-tab-active' : ''; ?>"
			   href="<?php echo esc_url( $url ); ?>">👥 فهرست کارکنان</a>
			<?php /* 🔐 ۵.۱.۰ — یک زبانه برای هر کارت، خودکار از فهرست سرویس‌ها */ ?>
			<?php foreach ( pz_acc_services() as $key => $s ) : ?>
				<a class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>"
				   href="<?php echo esc_url( add_query_arg( 'tab', $key, $url ) ); ?>">
					<?php echo esc_html( $s['label'] ); ?></a>
			<?php endforeach; ?>
			<?php /* ⚙️ ۶.۰.۰ — «فعال بودن سامانه» و «نشانی صفحه» از
			        «خودرو ← تنظیمات» به اینجا منتقل شدند. خواستهٔ کارفرما:
			        «فعال بودن سامانه خدمات کارکنان چه ربطی به تنظیمات خودرو دارد؟» */ ?>
			<a class="nav-tab <?php echo $tab === 'panel' ? 'nav-tab-active' : ''; ?>"
			   href="<?php echo esc_url( add_query_arg( 'tab', 'panel', $url ) ); ?>">⚙️ تنظیمات سامانه</a>
			<?php /* 🧪 ۵.۷.۰ — از «خودرو ← تنظیمات» به اینجا منتقل شد */ ?>
			<a class="nav-tab <?php echo $tab === 'login' ? 'nav-tab-active' : ''; ?>"
			   href="<?php echo esc_url( add_query_arg( 'tab', 'login', $url ) ); ?>">🧪 ورود بدون پیامک</a>
			<?php /* 📍 ۶.۱۸.۷.۲۹ — از «نظرسنجی اماکن» جدا شد و آمد اینجا (خواستهٔ کارفرما) */ ?>
			<a class="nav-tab <?php echo $tab === 'geo' ? 'nav-tab-active' : ''; ?>"
			   href="<?php echo esc_url( add_query_arg( 'tab', 'geo', $url ) ); ?>">📍 استان و شهرستان</a>
		</h2>

		<?php
		$svcs = pz_acc_services();
		if ( $tab === 'geo' )              { pz_geo_admin_panel(); }
		elseif ( $tab === 'login' )        { pz_people_admin_tab_devcode( $url ); }
		elseif ( $tab === 'panel' )        { pz_people_admin_tab_panel( $url ); }
		elseif ( isset( $svcs[ $tab ] ) )  { pz_people_admin_tab_svc( $tab, $url ); }
		else                               { pz_people_admin_tab_login( $url ); }
		?>
	</div>
	<?php pz_people_admin_css();
}


/* ═══════════════════════════════════════════════════
 *  ۴) زبانهٔ ورود کارکنان
 * ═══════════════════════════════════════════════════ */

/** ارقام فارسی برای جدول‌های پیشخوان کارکنان — ۶.۱.۰ */
function pz_people_fa( $n ) {
	return function_exists( 'pz_sv_fa_num' ) ? pz_sv_fa_num( $n ) : (string) $n;
}

function pz_people_admin_tab_login( $url ) {

	$q    = isset( $_GET['q'] )  ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$pg   = isset( $_GET['pg'] ) ? max( 1, absint( $_GET['pg'] ) ) : 1;
	$res  = pz_people_rows( [ 'q' => $q, 'per' => 50, 'pg' => $pg ] );
	$c    = pz_people_counts();
	$prep = $GLOBALS['pz_people_report'] ?? null;
	?>

	<div class="pzp-cards">
		<div class="pzp-card"><b><?php echo esc_html( (string) $c['all'] ); ?></b><em>کل فهرست ورود</em></div>
		<div class="pzp-card"><b><?php echo esc_html( (string) $c['active'] ); ?></b><em>فعال</em></div>
		<?php if ( function_exists( 'pz_car_people_counts' ) ) :
			$cc = pz_car_people_counts(); ?>
			<div class="pzp-card"><b><?php
				echo esc_html( (string) ( (int) ( $cc['done'] ?? 0 ) + (int) ( $cc['draft'] ?? 0 ) ) );
			?></b><em>پروندهٔ خودرو</em></div>
		<?php endif; ?>
	</div>

	<?php if ( $prep ) : ?>
		<div class="pz-car-panel">
			<h3 style="margin-top:0">نتیجهٔ درون‌ریزی دسته‌جمعی کارکنان</h3>
			<div class="pzp-cards">
				<div class="pzp-card"><b><?php echo esc_html( (string) $prep['total'] ); ?></b><em>خوانده‌شده</em></div>
				<div class="pzp-card"><b><?php echo esc_html( (string) $prep['added'] ); ?></b><em>افزوده‌شده به کارکنان</em></div>
				<div class="pzp-card"><b><?php echo esc_html( (string) $prep['dup'] ); ?></b><em>از قبل بودند</em></div>
				<div class="pzp-card"><b><?php echo esc_html( (string) ( $prep['file_dup'] ?? 0 ) ); ?></b><em>تکراری در فایل</em></div>
				<div class="pzp-card"><b><?php echo esc_html( (string) $prep['invalid'] ); ?></b><em>کد ملی نامعتبر</em></div>
			</div>
			<?php if ( ! empty( $prep['dup_list'] ) ) : ?>
				<p><b>کد ملی‌های تکراری داخل خود فایل</b> (فقط یک‌بار ثبت شدند):</p>
				<p class="pzp-bad" dir="ltr"><?php echo esc_html( implode( ' · ', $prep['dup_list'] ) ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $prep['warn_nid'] ) ) : ?>
				<p><b>⚠️ کد ملی‌هایی که رقم کنترلی استاندارد نداشتند</b> (به فهرست اضافه شدند؛ در صورت نیاز بررسی کنید):</p>
				<p class="pzp-bad" dir="ltr"><?php echo esc_html( implode( ' · ', $prep['warn_nid'] ) ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<p>
		<button type="button" class="button button-primary"
			onclick="document.getElementById('pzpAdd').hidden=!document.getElementById('pzpAdd').hidden">
			➕ افزودن کارمند</button>

		<button type="button" class="button button-primary" style="margin-inline-start:6px"
			onclick="document.getElementById('pzpImport').hidden=!document.getElementById('pzpImport').hidden">
			📥 درون‌ریزی دسته‌جمعی (اکسل / CSV)</button>

		<form method="get" style="display:inline-block;margin-inline-start:10px">
			<input type="hidden" name="page" value="pz-people">
			<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>"
			       placeholder="جستجوی نام · کد ملی · موبایل">
			<button class="button">🔍</button>
		</form>
	</p>

	<div id="pzpAdd" class="pz-car-panel" hidden>
		<form method="post" action="<?php echo esc_url( $url ); ?>">
			<?php wp_nonce_field( 'pz_people' ); ?>
			<input type="hidden" name="pz_people_act" value="add">
			<div class="pz-car-grid">
				<label><span>کد ملی <b>*</b></span><input type="text" name="pz_nid" maxlength="10" required></label>
				<label><span>نام</span><input type="text" name="pz_first" maxlength="60"></label>
				<label><span>نام خانوادگی</span><input type="text" name="pz_last" maxlength="80"></label>
				<label><span>موبایل <b>*</b></span><input type="text" name="pz_mobile" maxlength="11" dir="ltr" required></label>
				<label><span>کد پرسنلی</span><input type="text" name="pz_emp" maxlength="20"></label>
				<label><span>محل خدمت</span><input type="text" name="pz_unit" maxlength="160"></label>
				<label><span>شهرستان / منطقه</span><input type="text" name="pz_region" maxlength="160"></label>
			</div>
			<button class="button button-primary">افزودن به فهرست ورود</button>
			<span class="description">این فرد فقط می‌تواند وارد پنل شود — به طرح خودرو اضافه نمی‌شود.</span>
		</form>
	</div>

	<div id="pzpImport" class="pz-car-panel" hidden>
		<h3 style="margin-top:0">📥 درون‌ریزی دسته‌جمعی کارکنان از اکسل / CSV</h3>
		<p class="description">
			فایل <b>xlsx</b> یا <b>CSV UTF-8</b> شامل ستون‌های <b>کد ملی</b>، <b>نام</b>، <b>نام خانوادگی</b> و <b>شماره تماس / موبایل</b>
			(و در صورت وجود: <b>محل خدمت</b>، <b>استان / منطقه</b>، <b>کد پرسنلی</b>).
			افراد جدید یک‌جا به فهرست کارکنان سازمان اضافه می‌شوند و تکراری‌ها دوباره درج نمی‌شوند.
		</p>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( $url ); ?>">
			<?php wp_nonce_field( 'pz_people' ); ?>
			<input type="hidden" name="pz_people_act" value="pimport">
			<input type="file" name="pz_file" accept=".csv,.txt,.xlsx,text/csv" required>
			<?php $all_svcs = function_exists( 'pz_acc_services' ) ? pz_acc_services() : [];
			if ( $all_svcs ) : ?>
				<div style="margin:12px 0">
					<b style="display:block;margin-bottom:6px">همزمان به کدام کارت‌ها هم دسترسی داده شود؟ (اختیاری):</b>
					<?php foreach ( $all_svcs as $sk => $sv ) : ?>
						<label style="display:inline-block;margin-inline-end:16px">
							<input type="checkbox" name="pz_also_svc[]" value="<?php echo esc_attr( $sk ); ?>">
							<?php echo esc_html( $sv['label'] ); ?>
						</label>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<button class="button button-primary">درون‌ریزی کارکنان</button>
		</form>
	</div>

	<?php if ( ! $res['rows'] ) : ?>
		<div class="pz-car-panel"><p><b>چیزی پیدا نشد.</b></p></div>
	<?php else : ?>
		<form method="post">
		<?php wp_nonce_field( 'pz_people' ); ?>
		<input type="hidden" name="pz_people_act" value="edit">

		<p class="description">نمایش <?php echo esc_html( (string) count( $res['rows'] ) ); ?>
			از <?php echo esc_html( (string) $res['total'] ); ?> نفر ·
			صفحهٔ <?php echo esc_html( (string) $res['pg'] ); ?> از
			<?php echo esc_html( (string) $res['pages'] ); ?></p>

		<table class="widefat striped pzp-tbl">
			<thead><tr>
				<th class="c-n">#</th>
				<th class="c-nid">کد ملی</th><th class="c-fn">نام</th>
				<th class="c-ln">نام خانوادگی</th><th class="c-mob">موبایل</th>
				<th class="c-unit">محل خدمت</th><th class="c-car">خودرو</th>
				<th class="c-on">فعال</th><th class="c-act">عملیات</th>
			</tr></thead>
			<tbody>
			<?php $i = ( (int) $res['pg'] - 1 ) * (int) ( $res['per'] ?? 50 );
			foreach ( $res['rows'] as $p ) : $i++;
				$car = function_exists( 'pz_people_can_car' ) && pz_people_can_car( $p->nid ); ?>
				<tr>
					<td class="c-n"><?php echo esc_html( pz_people_fa( $i ) ); ?></td>
					<td class="c-nid" dir="ltr"><?php echo esc_html( $p->nid ); ?></td>
					<td><input type="text" name="rows[<?php echo (int) $p->id; ?>][first_name]"
						value="<?php echo esc_attr( $p->first_name ); ?>"></td>
					<td><input type="text" name="rows[<?php echo (int) $p->id; ?>][last_name]"
						value="<?php echo esc_attr( $p->last_name ); ?>"></td>
					<td><input type="text" dir="ltr" name="rows[<?php echo (int) $p->id; ?>][mobile]"
						value="<?php echo esc_attr( $p->mobile ); ?>"></td>
					<td><input type="text" name="rows[<?php echo (int) $p->id; ?>][unit]"
						value="<?php echo esc_attr( $p->unit ); ?>"></td>
					<td><?php echo $car
						? '<span class="pzp-yes">✔ مجاز</span>'
						: '<span class="pzp-no">—</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td>
						<?php /* 🐛 ۵.۰.۰ — چک‌باکسِ خاموش اصلاً فرستاده نمی‌شود؛
						        بدون این فیلد پنهان، «غیرفعال کردن» هیچ‌وقت ذخیره نمی‌شد. */ ?>
						<input type="hidden" name="rows[<?php echo (int) $p->id; ?>][active]" value="0">
						<input type="checkbox" name="rows[<?php echo (int) $p->id; ?>][active]"
							value="1" <?php checked( (int) $p->active, 1 ); ?>>
					</td>
					<td class="c-act">
						<?php /* 🎛 ۶.۱.۰ — همهٔ دکمه‌های حذف یک‌شکل و یک‌متن (قانون تازهٔ کارفرما) */ ?>
						<a class="button button-small pzp-del"
						   href="<?php echo esc_url( wp_nonce_url(
							add_query_arg( 'pz_pdel', $p->id, $url ), 'pz_people_del_' . $p->id ) ); ?>"
						   onclick="return confirm('حذف از فهرست ورود؟ این کار پروندهٔ خودروی او را پاک نمی‌کند.')">🗑 حذف</a>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<p><button class="button button-primary">💾 ذخیرهٔ تغییرها</button></p>
		</form>

		<?php /* 📄 ۶.۱.۰ — شماره‌ها فارسی؛ اگر صفحه‌ها زیاد شد، دورها با «…» جمع می‌شوند
		        (پیش از این ممکن بود ۱۴ دکمه پشت‌سرهم چاپ شود). */ ?>
		<?php if ( $res['pages'] > 1 ) :
			$pg_now = (int) $res['pg'];
			$pg_all = (int) $res['pages'];
			$show   = [ 1, $pg_all, $pg_now, $pg_now - 1, $pg_now + 1, $pg_now - 2, $pg_now + 2 ];
			$show   = array_filter( array_unique( $show ), function ( $n ) use ( $pg_all ) {
				return $n >= 1 && $n <= $pg_all; } );
			sort( $show ); $last_n = 0; ?>
			<p class="pzp-pages">
				<?php foreach ( $show as $i ) :
					if ( $last_n && $i > $last_n + 1 ) echo '<span class="pzp-gap">…</span>';
					$last_n = $i; ?>
					<a class="button button-small <?php echo $i === $pg_now ? 'button-primary' : ''; ?>"
					   href="<?php echo esc_url( add_query_arg( [ 'pg' => $i, 'q' => $q ], $url ) ); ?>">
						<?php echo esc_html( pz_people_fa( $i ) ); ?></a>
				<?php endforeach; ?>
			</p>
		<?php endif; ?>
	<?php endif;
}


/* ═══════════════════════════════════════════════════
 *  ۵) زبانهٔ نظرسنجی اماکن
 * ═══════════════════════════════════════════════════ */

function pz_people_admin_tab_svc( $svc, $url ) {

	$s       = pz_acc_service( $svc );
	if($svc==='loan')$s['all_option']='';
	$all     = pz_acc_open_all( $svc );
	$q       = isset( $_GET['q'] )  ? sanitize_text_field( wp_unslash( $_GET['q'] ) )  : '';
	$pq      = isset( $_GET['pq'] ) ? sanitize_text_field( wp_unslash( $_GET['pq'] ) ) : '';
	$rows    = pz_acc_rows( $svc, $q );
	$cnt     = pz_acc_count( $svc );
	$pc      = function_exists( 'pz_people_counts' ) ? pz_people_counts() : [ 'active' => 0 ];
	$rep     = $GLOBALS['pz_acc_report'] ?? null;
	$tab_url = add_query_arg( 'tab', $svc, $url );
	?>

	<div class="pzp-cards">
		<div class="pzp-card"><b><?php echo esc_html( (string) $cnt ); ?></b>
			<em>مجاز این کارت</em></div>
		<div class="pzp-card"><b><?php echo esc_html( (string) $pc['active'] ); ?></b>
			<em>کل کارکنان سازمان</em></div>
	</div>

	<p class="description"><?php echo esc_html( $s['desc'] ?? '' ); ?></p>
	<div class="pz-car-panel" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
		<div><b>📱 خروجی فهرست برای ارسال پیامک</b>
			<p class="description" style="margin:4px 0 0">فقط افراد فعال این کارت که شمارهٔ موبایل ثبت‌شده دارند؛ فایل فقط شامل نام، نام خانوادگی و موبایل است و کد ملی ندارد.</p></div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="pz_people_export_access">
			<input type="hidden" name="pz_svc" value="<?php echo esc_attr( $svc ); ?>">
			<?php wp_nonce_field( 'pz_people_export_' . $svc ); ?>
			<button type="submit" class="button button-primary">⬇ دریافت CSV پیامک</button>
		</form>
	</div>
	<?php if($svc==='loan'): ?><p class="description">این فهرست، مسئولان مجاز دیدن کارت و ثبت وام است؛ با وام‌گیرندگان هر دوره فرق دارد. ۲۹ نفر قبلی و سه استثنا حفظ شده‌اند و درون‌ریزی دوباره لازم نیست. برای فرد جدید، نام، موبایل و استان/منطقه باید در فهرست کارکنان کامل باشد. سه استثنا از حذف مجوز محافظت می‌شوند. اگر کسی به‌علت نقص استان یا موبایل اضافه نشد، در گزارش درون‌ریزی زیر «نامعتبر» می‌آید؛ فهرست کارکنان را اصلاح و دوباره اضافه کنید.</p><?php endif; ?>

	<?php /* وام: ورود اولیه فقط روی نصب تازه / ادامهٔ ورود ناتمام دیده می‌شود؛ روی سایت فعلی (ready) نمایش داده نمی‌شود. */ ?>
	<?php if($svc==='loan' && function_exists('pz_lr_policy')): $lrp=pz_lr_policy(); if(($lrp['state']??'')!=='ready'): ?>
	<div class="pz-car-panel">
		<h3 style="margin-top:0">ورود اولیهٔ فهرست وام</h3>
		<p class="description">این بخش فقط برای نصب تازه است. روی سایت فعلی که ۲۹ نفر قبلاً وارد شده‌اند، این پنل دیده نمی‌شود و کاری لازم نیست.</p>
		<form method="post" class="pzp-row" action="<?php echo esc_url( $tab_url ); ?>">
			<?php wp_nonce_field( 'pz_people' ); ?>
			<input type="hidden" name="pz_people_act" value="lr_import">
			<input type="hidden" name="pz_svc" value="loan">
			<label class="pzp-lbl">کد ملی مدیر اصلی (محمد یزدی)</label>
			<input type="text" name="pz_lr_ceo" maxlength="10" dir="ltr" placeholder="مثلاً 0013542419" required>
			<button class="button button-primary">ورود فهرست ۲۹ نفره</button>
		</form>
	</div>
	<?php endif; endif; ?>

	<?php /* ═══ گزارش آخرین درون‌ریزی ═══ */ ?>
	<?php if ( $rep ) : ?>
		<div class="pz-car-panel">
			<h3 style="margin-top:0">نتیجهٔ درون‌ریزی</h3>
			<div class="pzp-cards">
				<div class="pzp-card"><b><?php echo esc_html( (string) $rep['total'] ); ?></b><em>خوانده‌شده</em></div>
				<div class="pzp-card"><b><?php echo esc_html( (string) $rep['added'] ); ?></b><em>دسترسی گرفتند</em></div>
				<?php if ( ! empty( $rep['people_added'] ) ) : ?>
					<div class="pzp-card"><b><?php echo esc_html( (string) $rep['people_added'] ); ?></b><em>افزوده‌شده به کارکنان</em></div>
				<?php endif; ?>
				<?php if ( ! empty( $rep['people_mobile_updated'] ) ) : ?>
					<div class="pzp-card"><b><?php echo esc_html( (string) $rep['people_mobile_updated'] ); ?></b><em>شمارهٔ همراه به‌روزشده</em></div>
				<?php endif; ?>
				<?php if ( ! empty( $rep['service_profile_updated'] ) ) : ?>
					<div class="pzp-card"><b><?php echo esc_html( (string) $rep['service_profile_updated'] ); ?></b><em>مشخصات فهرست این کارت به‌روزرسانی شد</em></div>
				<?php endif; ?>
				<div class="pzp-card"><b><?php echo esc_html( (string) $rep['dup'] ); ?></b><em>از قبل بودند</em></div>
				<div class="pzp-card"><b><?php echo esc_html( (string) $rep['notfound'] ); ?></b><em>در فهرست کارکنان نبودند</em></div>
				<div class="pzp-card"><b><?php echo esc_html( (string) $rep['invalid'] ); ?></b><em>کد ملی نامعتبر</em></div>
			</div>
			<?php if ( ! empty( $rep['bad_list'] ) ) : ?>
				<p><b>کد ملی‌هایی که در فهرست کارکنان سازمان نبودند</b>
					(اول آن‌ها را در زبانهٔ «ورود کارکنان» اضافه کنید):</p>
				<p class="pzp-bad" dir="ltr"><?php
					echo esc_html( implode( ' · ', $rep['bad_list'] ) ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $rep['dup_list'] ) ) : ?>
				<p><b>کد ملی‌های تکراری داخل خود فایل</b> (فقط یک‌بار ثبت شدند):</p>
				<p class="pzp-bad" dir="ltr"><?php
					echo esc_html( implode( ' · ', $rep['dup_list'] ) ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $rep['warn_nid'] ) ) : ?>
				<p><b>⚠️ کد ملی‌هایی که رقم کنترلی استاندارد نداشتند</b> (به فهرست اضافه شدند؛ در صورت نیاز بررسی کنید):</p>
				<p class="pzp-bad" dir="ltr"><?php
					echo esc_html( implode( ' · ', $rep['warn_nid'] ) ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php /* ═══ کلید «همه مجازند» ═══ */ ?>
	<?php if ( ! empty( $s['all_option'] ) ) : ?>
		<div class="pz-car-panel">
			<form method="post" action="<?php echo esc_url( $tab_url ); ?>">
				<?php wp_nonce_field( 'pz_people' ); ?>
				<input type="hidden" name="pz_people_act" value="svcmode">
				<input type="hidden" name="pz_svc" value="<?php echo esc_attr( $svc ); ?>">
				<label>
					<input type="checkbox" name="pz_all" value="1" <?php checked( $all ); ?>>
					<b>این کارت برای همهٔ کسانی که وارد پنل می‌شوند باز باشد</b>
				</label>
				<p class="description">اگر تیک برداشته شود، فقط فهرست پایین این کارت را می‌بینند.</p>
				<button class="button button-primary">ذخیره</button>
			</form>
		</div>
	<?php else : ?>
		<div class="notice notice-info inline"><p>
			این کارت همیشه فهرست مجاز دارد و «برای همه» نمی‌شود.
		</p></div>
	<?php endif; ?>

	<?php /* ═══ درون‌ریزی افراد مجاز دریافت وام (دوره) ═══ */ ?>
	<?php if($svc==='loan' && function_exists('pz_lm_can_manage')): ?>
	<?php $lm_periods=[]; global $wpdb; if(function_exists('pz_lm_table')){$lm_periods=$wpdb->get_results("SELECT loan_num,title FROM ".pz_lm_table('periods')." ORDER BY loan_num DESC",ARRAY_A);} $cur_period=(int)get_option('pz_lm_active_period'); if(!$cur_period && !empty($lm_periods)){$cur_period=(int)$lm_periods[0]['loan_num'];} ?>
	<div class="pz-car-panel">
		<h3 style="margin-top:0">📥 درون‌ریزی افراد مجاز دریافت وام</h3>
		<p class="description">
			این بخش لیست افراد مجاز دریافت وام در دورهٔ انتخاب‌شده را وارد می‌کند.
			هر فرد اگر حساب ورود سایت نداشته باشد ساخته می‌شود و <b>هیچ دسترسی</b> نمی‌گیرد؛ فقط در این لیست قرار می‌گیرد.
			استان از ستون «استان» فایل و در صورت ناقص بودن از فهرست کارکنان تشخیص داده می‌شود.
			مدیریت این بخش فقط برای مدیران اصلی مجاز است.
		</p>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( $tab_url ); ?>">
			<?php wp_nonce_field( 'pz_people' ); ?>
			<input type="hidden" name="pz_people_act" value="lr_members_import">
			<input type="hidden" name="pz_svc" value="loan">
			<label class="pzp-lbl">دورهٔ وام</label>
			<select name="pz_lr_period">
				<?php foreach($lm_periods as $pp): ?><option value="<?php echo esc_attr((int)$pp['loan_num']); ?>" <?php selected((int)$pp['loan_num'],$cur_period); ?>><?php echo esc_html($pp['title']); ?></option><?php endforeach; ?>
			</select>
			<label class="pzp-lbl">فایل CSV یا XLSX</label>
			<input type="file" name="pz_members_file" accept=".csv,.xlsx" required>
			<p class="description">ستون‌ها به این ترتیب: <code>nid, first_name, last_name, father, sh_num, emp_code, mobile, contract_type, province, workplace</code></p>
			<button class="button button-primary">درون‌ریزی افراد مجاز</button>
		</form>
	</div>
	<?php endif; ?>

	<?php /* ═══ درون‌ریزی اکسل ═══ */ ?>
	<div class="pz-car-panel">
		<h3 style="margin-top:0">📥 درون‌ریزی از اکسل</h3>
		<?php if ( $svc === 'insconf' ) : ?>
			<p class="description">
				در همایش بیمه، این CSV فقط مجوزهای افراد داخل فایل را اضافه می‌کند؛ <b>مجوزهای قبلیِ غایب از فایل حذف نمی‌شوند</b> و دسترسی به سرویس‌های دیگر ملاک نیست.
				افراد تازه به فهرست ورود عمومی کارکنان اضافه می‌شوند؛ <b>حساب یا نقش HR ساخته نمی‌شود</b> و برای سرویس دیگری هم مجوز صادر نمی‌شود.
				ستون‌های «کد ملی»، «نام»، «نام خانوادگی»، «نام استان»، «سمت» و «شماره همراه» خوانده می‌شوند. موبایل معتبر افراد موجود در فهرست کارکنان و فهرست مجاز همایش به‌روز می‌شود؛ ردیف بی‌شماره یا شمارهٔ نامعتبر، موبایل فعلی را تغییر نمی‌دهد.
			</p>
		<?php else : ?>
			<p class="description">
				فایل <b>xlsx</b> یا <b>CSV UTF-8</b> با ستونی به نام <b>کد ملی</b>
				(و در صورت وجود: <b>نام</b>، <b>نام خانوادگی</b>، <b>شماره تماس / موبایل</b>).
				هر کد ملی با فهرست <b>کارکنان سازمان</b> سنجیده می‌شود؛
				هر که آنجا نباشد اگر تیک اول روشن باشد خودکار به فهرست کارکنان هم اضافه می‌گردد، وگرنه <b>دسترسی نمی‌گیرد</b> و در گزارش فهرست می‌شود.
			</p>
		<?php endif; ?>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( $tab_url ); ?>">
			<?php wp_nonce_field( 'pz_people' ); ?>
			<input type="hidden" name="pz_people_act" value="svcimport">
			<input type="hidden" name="pz_svc" value="<?php echo esc_attr( $svc ); ?>">
			<input type="file" name="pz_file" accept=".csv,.txt,.xlsx,text/csv" required>
			<?php if ( $svc === 'insconf' ) : ?>
				<input type="hidden" name="pz_autopeople" value="1">
				<p class="description">این رفتار فقط برای فهرست همایش بیمه است؛ افراد CSV به کارت همین همایش مجاز می‌شوند و هیچ دسترسی دیگری به آن‌ها داده نمی‌شود.</p>
			<?php else : ?>
			<label style="display:block;margin:10px 0">
				<input type="hidden" name="pz_autopeople" value="0">
				<input type="checkbox" name="pz_autopeople" value="1" checked>
				<b>افرادی که هنوز در «فهرست کارکنان سازمان» نیستند، خودکار (با نام و موبایلِ داخل همین فایل) به فهرست کارکنان هم اضافه شوند</b>
			</label>
			<?php endif; ?>
			<p class="description">جایگزینی کامل فهرست برای حفظ سوابق و حساب‌های اصلی ممنوع است؛ از افزودن یا برداشتن فردی استفاده کنید.</p>
			<button class="button button-primary">درون‌ریزی</button>
		</form>
	</div>

	<?php /* ⚠️ ۵.۳.۰ — کارفرما تیک «برای همه» را زد، ذخیره کرد و انتظار داشت
	        فهرست پر شود. نرم‌افزار باید رک بگوید این دو چیزِ جدا هستند. */ ?>
	<?php if ( ! empty( $s['all_option'] ) && $all ) : ?>
		<div class="notice notice-warning inline"><p>
			<b>الان این کارت برای همه باز است</b>، پس فهرست پایین هیچ اثری ندارد و خالی می‌ماند.<br>
			اگر می‌خواهید فقط افراد مشخصی ببینند: تیک بالا را <b>بردارید</b> و بعد
			با یکی از راه‌های پایین افراد را اضافه کنید.
		</p></div>
	<?php elseif ( ! empty( $s['all_option'] ) && ! $all && ! $cnt ) : ?>
		<div class="notice notice-error inline"><p>
			🔴 تیک «برای همه» برداشته شده و فهرست هم <b>خالی</b> است —
			یعنی در این لحظه <b>هیچ‌کس</b> این کارت را نمی‌بیند.
		</p></div>
	<?php endif; ?>

	<?php /* ═══ افزودن همهٔ کارکنان با یک دکمه — ۵.۳.۰ ═══ */ ?>
	<?php if($svc!=='loan'): ?>
	<div class="pz-car-panel">
		<h3 style="margin-top:0">👥 افزودن همهٔ کارکنان سازمان</h3>
		<p class="description">
			هر <?php echo esc_html( (string) $pc['active'] ); ?> نفرِ فهرست کارکنان
			یک‌جا به این کارت اضافه می‌شوند. چیزی پاک نمی‌شود و تکراری‌ها دوباره اضافه نمی‌شوند.
		</p>
		<form method="post" action="<?php echo esc_url( $tab_url ); ?>">
			<?php wp_nonce_field( 'pz_people' ); ?>
			<input type="hidden" name="pz_people_act" value="svcall">
			<input type="hidden" name="pz_svc" value="<?php echo esc_attr( $svc ); ?>">
			<button class="button button-primary"
				onclick="return confirm('همهٔ <?php echo esc_js( (string) $pc['active'] ); ?> کارمند به این کارت اضافه شوند؟')">
				➕ افزودن همهٔ <?php echo esc_html( (string) $pc['active'] ); ?> کارمند</button>
		</form>
	</div>

	<?php endif; ?>
	<?php /* ═══ افزودن دستی — سه راه (۵.۲.۰) ═══ */ ?>
	<div class="pz-car-panel">
		<h3 style="margin-top:0">➕ افزودن دستی</h3>

		<?php /* راه ۱ — یک کد ملی */ ?>
		<form method="post" class="pzp-row" action="<?php echo esc_url( $tab_url ); ?>">
			<?php wp_nonce_field( 'pz_people' ); ?>
			<input type="hidden" name="pz_people_act" value="svcadd">
			<input type="hidden" name="pz_svc" value="<?php echo esc_attr( $svc ); ?>">
			<label class="pzp-lbl">یک کد ملی</label>
			<input type="text" name="pz_nid_one" maxlength="10" dir="ltr"
			       placeholder="مثلاً 0013542419" required>
			<button class="button button-primary">افزودن</button>
		</form>

		<?php /* راه ۲ — چند کد ملی با هم */ ?>
		<form method="post" style="margin-top:16px" action="<?php echo esc_url( $tab_url ); ?>">
			<?php wp_nonce_field( 'pz_people' ); ?>
			<input type="hidden" name="pz_people_act" value="svcbulk">
			<input type="hidden" name="pz_svc" value="<?php echo esc_attr( $svc ); ?>">
			<label class="pzp-lbl" style="display:block;margin-bottom:6px">
				چند کد ملی با هم — هر کدام در یک خط (یا با کاما جدا کنید)</label>
			<textarea name="pz_bulk" rows="4" class="pzp-ta" dir="ltr"
			          placeholder="0013542419&#10;3000000004&#10;..."></textarea>
			<button class="button button-primary" style="margin-top:8px">افزودن همه</button>
			<span class="description">ارقام فارسی هم قبول است؛ هر که در فهرست کارکنان نباشد رد می‌شود.</span>
		</form>

		<?php /* راه ۳ — انتخاب از فهرست کارکنان با جستجوی نام */ ?>
		<div style="margin-top:18px">
			<label class="pzp-lbl" style="display:block;margin-bottom:6px">
				یا از فهرست کارکنان سازمان انتخاب کنید</label>

			<form method="get" class="pzp-row">
				<input type="hidden" name="page" value="pz-people">
				<input type="hidden" name="tab" value="<?php echo esc_attr( $svc ); ?>">
				<input type="search" name="pq" value="<?php echo esc_attr( $pq ); ?>"
				       placeholder="جستجوی نام · کد ملی · موبایل در فهرست کارکنان">
				<button class="button">🔍 جستجو</button>
			</form>

			<?php if ( $pq !== '' ) : ?>
				<?php $found = pz_people_rows( [ 'q' => $pq, 'per' => 20, 'pg' => 1 ] ); ?>
				<?php if ( ! $found['rows'] ) : ?>
					<p class="description">کسی با این مشخصات در فهرست کارکنان پیدا نشد.</p>
				<?php else : ?>
					<table class="widefat striped" style="margin-top:10px">
						<thead><tr><th>کد ملی</th><th>نام</th><th>نام خانوادگی</th>
							<th>موبایل</th><th>وضعیت این کارت</th></tr></thead>
						<tbody>
						<?php foreach ( $found['rows'] as $f ) :
							$has = pz_acc_can( $svc, $f->nid ) && ! pz_acc_open_all( $svc ); ?>
							<tr>
								<td dir="ltr"><?php echo esc_html( $f->nid ); ?></td>
								<td><?php echo esc_html( $f->first_name ); ?></td>
								<td><?php echo esc_html( $f->last_name ); ?></td>
								<td dir="ltr"><?php echo esc_html( $f->mobile ); ?></td>
								<td>
									<?php if ( $has ) : ?>
										<span class="pzp-yes">✔ از قبل مجاز است</span>
									<?php else : ?>
										<a class="button button-small button-primary"
										   href="<?php echo esc_url( wp_nonce_url(
											add_query_arg( [ 'tab' => $svc, 'pz_pick' => $f->nid, 'pq' => $pq ], $url ),
											'pz_people_pick_' . $svc . '_' . $f->nid ) ); ?>">➕ افزودن</a>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<p class="description">حداکثر ۲۰ نتیجه نشان داده می‌شود.</p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>

	<?php /* ═══ فهرست ═══ */ ?>
	<form method="get" style="margin:10px 0">
		<input type="hidden" name="page" value="pz-people">
		<input type="hidden" name="tab" value="<?php echo esc_attr( $svc ); ?>">
		<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>"
		       placeholder="جستجو در مجازهای این کارت">
		<button class="button">🔍</button>
	</form>

	<?php if ( ! $rows ) : ?>
		<div class="pz-car-panel"><p><b>فهرست خالی است.</b></p></div>
	<?php else : ?>
		<?php /* 📐 ۶.۱.۰ — کارفرما: «ردیف و ستون‌های اینجا رو هم درست کن، نامرتب هست».
		        شمارهٔ ردیف · عرض ثابت هر ستون · ارقام لاتین راست‌چین زیر سرستون خودشان
		        (درس ۱۲۸) · دکمهٔ حذف هم‌شکل بقیهٔ جدول‌ها. */ ?>
		<table class="widefat striped pzp-tbl">
			<thead><tr>
				<th class="c-n">#</th>
				<th class="c-nid">کد ملی</th>
				<th class="c-fn">نام</th>
				<th class="c-ln">نام خانوادگی</th>
				<th class="c-mob">موبایل</th>
				<th class="c-unit">محل خدمت</th>
				<th class="c-act">عملیات</th>
			</tr></thead>
			<tbody>
			<?php $i = 0; foreach ( $rows as $r ) : $i++; ?>
				<tr>
					<td class="c-n"><?php echo esc_html( pz_people_fa( $i ) ); ?></td>
					<td class="c-nid" dir="ltr"><?php echo esc_html( $r->nid ); ?></td>
					<td class="c-fn"><?php echo esc_html( $r->first_name ?: '—' ); ?></td>
					<td class="c-ln"><b><?php echo esc_html( $r->last_name ?: '—' ); ?></b></td>
					<td class="c-mob" dir="ltr"><?php echo esc_html( $r->mobile ?: '—' ); ?></td>
					<td class="c-unit"><?php echo esc_html( $r->unit ?: '—' ); ?></td>
					<td class="c-act"><?php if($svc==='loan' && !empty($r->pz_lr_exception)): ?>استثنای محافظت‌شده<?php else: ?><a class="button button-small pzp-del"
						href="<?php echo esc_url( wp_nonce_url(
							add_query_arg( [ 'tab' => $svc, 'pz_sdel' => $r->id ], $url ),
							'pz_people_sdel_' . $svc . '_' . $r->id ) ); ?>"
						onclick="return confirm('دسترسی این فرد به این کارت برداشته شود؟')">🗑 حذف</a><?php endif; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description">نمایش حداکثر ۳۰۰ ردیف — برای یافتن بقیه جستجو کنید.</p>
	<?php endif;
}


/* ═══════════════════════════════════════════════════
 *  ۶) استایل (هم‌شکل صفحهٔ افراد مجاز — نسخه ۴.۶.۰)
 * ═══════════════════════════════════════════════════ */

function pz_people_admin_css() {
	?>
	<style>
	/* 📐 ۶.۱.۰ — سطربندی و عرض ستون‌های جدول‌های این صفحه
	   کارفرما: «ردیف و ستون‌های اینجا رو هم درست کن، نامرتب هست». */
	.pzp-tbl{table-layout:fixed}
	.pzp-tbl th,.pzp-tbl td{vertical-align:middle;padding:8px 10px;
	  overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
	.pzp-tbl td:has(input){text-overflow:clip;overflow:visible}
	.pzp-tbl th{font-weight:700}
	.pzp-tbl .c-n{width:52px;text-align:center}
	.pzp-tbl .c-nid{width:120px;text-align:right}     /* 🔴 درس ۱۲۸ */
	.pzp-tbl .c-fn{width:130px}
	.pzp-tbl .c-ln{width:190px}
	.pzp-tbl .c-mob{width:125px;text-align:right}
	.pzp-tbl .c-unit{width:auto}
	.pzp-tbl .c-car{width:92px;text-align:center}
	.pzp-tbl .c-on{width:62px;text-align:center}
	.pzp-tbl .c-act{width:110px;text-align:center}
	.pzp-tbl tbody tr:hover{background:#f2f8f7}
	.pzp-tbl td input[type="text"]{width:100%}
	.pzp-del{color:#b32d2e !important;border-color:#e2a9a9 !important}
	.pzp-del:hover{background:#fdeaea !important;border-color:#b32d2e !important}
	body.pz-dark-admin .pzp-tbl tbody tr:hover{background:#243238}
	.pzp-chip{display:inline-block;background:#e7f4f1;color:#1f7f70;border-radius:20px;
	  padding:1px 11px;margin:0 3px;font-size:12px;font-weight:700}
	.pzp-cards{display:flex;gap:12px;flex-wrap:wrap;margin:14px 0}
	.pzp-card{min-width:150px;border:1px solid #dcdcde;border-radius:13px;padding:12px 16px;
	  background:linear-gradient(135deg,#ffffff,#f1f7f6);text-align:center}
	.pzp-card b{display:block;font-size:21px;color:#1f7f70;line-height:1.7}
	.pzp-card em{display:block;font-style:normal;font-size:12px;color:#50575e}
	.pzp-yes{color:#1f7f70;font-weight:700}
	.pzp-no{color:#9aa5b1}
	.pzp-pages{display:flex;gap:5px;flex-wrap:wrap;margin-top:10px;align-items:center}
	.pzp-gap{color:#8c8f94;padding:0 2px}
	.pzp-row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
	.pzp-row input[type="text"],.pzp-row input[type="search"]{height:34px;border-radius:9px;
	  border:1px solid #cfd8dc;padding:0 11px;min-width:240px;
	  background:linear-gradient(180deg,#ffffff,#eef5f4)}
	.pzp-lbl{font-size:12.5px;font-weight:700;color:#50575e}
	.pzp-ta{width:100%;max-width:520px;border-radius:10px;border:1px solid #cfd8dc;
	  padding:9px 11px;font-family:monospace;font-size:13px;
	  background:linear-gradient(180deg,#ffffff,#eef5f4)}
	body.pz-dark-admin .pzp-lbl{color:#9fb0c0}
	body.pz-dark-admin .pzp-row input,
	body.pz-dark-admin .pzp-ta{background:linear-gradient(180deg,#273039,#171d24);
	  border-color:#3d4a58;color:#dfe6ee}
	.pzp-bad{font-family:monospace;font-size:12.5px;background:#fff4f4;border:1px solid #f3c9c9;
	  border-radius:10px;padding:10px 12px;line-height:2.2;word-break:break-all}
	body.pz-dark-admin .pzp-bad{background:#2a1c1c;border-color:#5a3434;color:#ffb4ae}

	.pz-car-panel{background:linear-gradient(135deg,#ffffff,#f1f7f6);border:1px solid #dcdcde;
	  border-radius:14px;padding:18px 20px;margin:12px 0;box-shadow:0 2px 12px rgba(16,42,67,.06)}
	.pz-car-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:12px;
	  align-items:end;margin-bottom:15px}
	@media (max-width:1500px){ .pz-car-grid{grid-template-columns:repeat(4,minmax(0,1fr))} }
	@media (max-width:1000px){ .pz-car-grid{grid-template-columns:repeat(2,minmax(0,1fr))} }
	@media (max-width:600px){  .pz-car-grid{grid-template-columns:1fr} }
	.pz-car-grid label{display:flex;flex-direction:column;gap:6px;font-size:12px;
	  font-weight:600;color:#50575e;min-width:0}
	.pz-car-grid label > span{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
	.pz-car-grid b{color:#b32d2e;font-weight:400}
	.pz-car-grid input{width:100%;height:36px;border:1px solid #cfd8dc;border-radius:9px;
	  padding:0 11px;background:linear-gradient(180deg,#ffffff,#eef5f4);
	  box-shadow:inset 0 1px 2px rgba(16,42,67,.05)}
	.pz-car-grid input:focus{outline:none;border-color:#2e9f8b;background:#fff;
	  box-shadow:0 0 0 3px rgba(46,159,139,.18)}
	.pz-car-wrap table.widefat input[type="text"]{height:32px;border:1px solid #cfd8dc;
	  border-radius:8px;padding:0 9px;background:linear-gradient(180deg,#ffffff,#f2f8f7)}
	.pz-car-wrap table.widefat input[type="text"]:focus{outline:none;border-color:#2e9f8b;
	  box-shadow:0 0 0 3px rgba(46,159,139,.16);background:#fff}
	.pz-car-panel .button-primary{border-radius:9px;height:34px;
	  background:linear-gradient(135deg,#2e9f8b,#1f7f70);border-color:#1f7f70;text-shadow:none}

	body.pz-dark-admin .pz-car-panel,
	body.pz-dark-admin .pzp-card{background:linear-gradient(135deg,#242d37,#1a2027) !important;
	  border-color:#333d49 !important;color:#dfe6ee}
	body.pz-dark-admin .pzp-card em,
	body.pz-dark-admin .pz-car-grid label{color:#9fb0c0}
	body.pz-dark-admin .pzp-chip{background:#1d3b36;color:#6fd6c0}
	body.pz-dark-admin .pz-car-grid input,
	body.pz-dark-admin .pz-car-wrap table.widefat input[type="text"]{
	  background:linear-gradient(180deg,#273039,#171d24);border-color:#3d4a58;color:#dfe6ee}
	body.pz-dark-admin .pz-car-grid input:focus,
	body.pz-dark-admin .pz-car-wrap table.widefat input[type="text"]:focus{
	  border-color:#2e9f8b;outline-color:#2e9f8b;box-shadow:0 0 0 3px rgba(46,159,139,.25)}
	</style>
	<?php
}

/* ═══════════════════════════════════════════════════
 *  ۷) 🧪 زبانهٔ «ورود بدون پیامک» — نسخه ۵.۷.۰
 *
 *  خواستهٔ کارفرما: «کد ملی کسی که می‌خواهد با رمز ثابت وارد شود
 *  چه ربطی به خودرو دارد؟ بگذار داخل سامانه خدمات کارکنان.»
 *
 *  🔴 کلیدهای تنظیم عوض نشدند (dev_nid · dev_code) تا هیچ‌چیزِ
 *     موجود نشکند — فقط جای فرم عوض شد.
 * ═══════════════════════════════════════════════════ */

function pz_people_admin_tab_devcode( $url ) {

	$nids = function_exists( 'pz_car_opt' ) ? (string) pz_car_opt( 'dev_nid', '' ) : '';
	$code = function_exists( 'pz_car_opt' ) ? (string) pz_car_opt( 'dev_code', '' ) : '';
	$n    = function_exists( 'pz_car_dev_count' ) ? pz_car_dev_count() : 0;
	$len  = function_exists( 'pz_car_code_len' ) ? pz_car_code_len() : 5;
	?>
	<div class="pz-car-panel">
		<h3 style="margin-top:0">🧪 ورود بدون پیامک (کد ثابت)</h3>
		<p class="description">
			هر کس کد ملی‌اش در این فهرست باشد، <b>به‌جای پیامک</b> با کد ثابت وارد
			<b>سامانهٔ خدمات کارکنان</b> می‌شود — نه اعتبار پیامک مصرف می‌کند،
			نه فاصلهٔ دو دقیقه‌ای دارد.
		</p>

		<form method="post">
			<?php wp_nonce_field( 'pz_people' ); ?>
			<input type="hidden" name="pz_people_act" value="devcode">

			<p><b>کد ملی‌ها</b> — هر کدام در یک خط:</p>
			<textarea name="pz_dev_nid" dir="ltr" rows="5" class="pzp-ta"
				placeholder="4480185471&#10;0061255890:24680"><?php
				echo esc_textarea( $nids ); ?></textarea>

			<p style="margin-top:12px"><label><b>کد مشترک:</b>
				<input type="text" name="pz_dev_code" dir="ltr" maxlength="8"
					style="width:120px" value="<?php echo esc_attr( $code ); ?>">
			</label></p>

			<p class="description">
				دو شکل نوشتن مجاز است:<br>
				<code dir="ltr">4480185471</code> → از «کد مشترک» بالا استفاده می‌کند<br>
				<code dir="ltr">0061255890:24680</code> → کد اختصاصی خودش<br>
				بهتر است کدها <b><?php echo esc_html( (string) $len ); ?> رقم</b> باشند
				(هم‌اندازهٔ کد پیامکی).<br>
				🔴 کادر را خالی بگذارید تا این قابلیت کاملاً خاموش شود.
				هر ورود با این روش در «گزارش فعالیت» با برچسب <code>dev_code</code> ثبت می‌شود.
			</p>

			<p><b><?php echo $n
				? '🟢 هم‌اکنون ' . esc_html( (string) $n ) . ' نفر بدون پیامک وارد می‌شوند.'
				: '⚪ هم‌اکنون خاموش است.'; // phpcs:ignore WordPress.Security.EscapeOutput
			?></b></p>

			<button class="button button-primary">ذخیره</button>
		</form>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ⚙️ ۶.۰.۰ — زبانهٔ «تنظیمات سامانه»
 *
 *  خواستهٔ کارفرما (بازخورد دوم):
 *    «فعال بودن سامانهٔ خدمات کارکنان چه ربطی به تنظیمات خودرو دارد؟
 *     خیلی توهمه، باید همش سرجای خودش باشه.»
 *
 *  پس دو تنظیمِ خودِ سامانه از «خودرو ← تنظیمات» به اینجا آمد:
 *    ۱ فعال بودن سامانه (ورود کارکنان)
 *    ۲ نشانی صفحه (/panel/)
 *  کلید ذخیره عوض نشد (pz_car_opt) تا هیچ‌چیز نشکند.
 * ═══════════════════════════════════════════════════ */

function pz_people_admin_tab_panel( $url ) {

	$on   = function_exists( 'pz_car_opt' ) ? (int) pz_car_opt( 'enabled', 1 ) : 1;
	$slug = function_exists( 'pz_car_opt' ) ? (string) pz_car_opt( 'slug', 'panel' ) : 'panel';
	?>
	<div class="pz-car-panel">
		<h3 style="margin-top:0">⚙️ تنظیمات سامانهٔ خدمات کارکنان</h3>
		<p class="description">
			این دو تنظیم مالِ خودِ سامانهٔ خدمات کارکنان است
			(نه خرید خودرو) و از «خودرو ← تنظیمات» به اینجا منتقل شد.
		</p>

		<form method="post">
			<?php wp_nonce_field( 'pz_people' ); ?>
			<input type="hidden" name="pz_people_act" value="panelset">

			<table class="form-table">
				<tr><th>فعال بودن سامانه</th><td>
					<?php /* 🔴 درس ۱۱۷ — خاموش هم باید POST شود */ ?>
					<input type="hidden" name="pz_panel_enabled" value="0">
					<label><input type="checkbox" name="pz_panel_enabled" value="1"
						<?php checked( $on, 1 ); ?>> ورود کارکنان باز باشد</label>
					<p class="description">
						اگر خاموش کنید، هیچ‌کس نمی‌تواند وارد
						<b>سامانهٔ خدمات کارکنان</b> شود (نه خودرو، نه نظرسنجی اماکن).
						<br>🔴 فقط بستن ثبت‌نام خودرو کارِ تنظیم دیگری است:
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-car-settings' ) ); ?>">
							خودرو ← تنظیمات ← ثبت‌نام خودرو</a>
					</p>
				</td></tr>

				<tr><th>نشانی صفحه</th><td>
					<code dir="ltr"><?php echo esc_html( home_url( '/' ) ); ?></code>
					<input type="text" name="pz_panel_slug" dir="ltr" style="width:150px"
						value="<?php echo esc_attr( $slug ); ?>">
					<p class="description">
						نشانی ورود کارکنان. پس از تغییر، یک‌بار
						<a href="<?php echo esc_url( admin_url( 'options-permalink.php' ) ); ?>">
							تنظیمات ← پیوندهای یکتا</a> را باز و ذخیره کنید.
					</p>
				</td></tr>

				<tr><th>📩 پیامک ورود</th><td>
					<p class="description" style="margin:0">
						پیامک کد ورود همین سامانه از اینجا تنظیم می‌شود:
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=pz-survey-sms' ) ); ?>">
							<b>کارکنان سازمان ← 📩 تنظیمات پیامک</b></a>
					</p>
				</td></tr>
			</table>

			<button class="button button-primary">ذخیره</button>
		</form>
	</div>
	<?php
}
