<?php
/**
 * 🧰 سامانه خدمات کارکنان — نمای کارتابل — نسخه ۵.۶.۰
 *
 * خواستهٔ کارفرما (۱۲ مهر ۱۴۰۵):
 *   «داخل hr برای هرکسی که کارت خودرو فعال هست یک کارت بنویس سامانه خدمات
 *    کارکنان، بعد داخلش برای یزدی هم خودرو هست هم نظرسنجی اماکن؛ و یک کارت
 *    دیگر هم بساز که لیست افراد مجاز را نمایش دهد با تمام قابلیت‌های لازم:
 *    حذف کاربر · اضافه کردن کاربر · ترتیب · مرتب‌سازی · استان · جستجو ·
 *    سطل بازیافت · خروجی اکسل»
 *
 * مسیرها:
 *   /hr/?view=svc              صفحهٔ مادر (کارت‌های زیرمجموعه)
 *   /hr/?view=svc&t=people     مدیریت کارکنان مجاز
 *   /hr/?view=svc&t=trash      سطل بازیافت کارکنان
 *   /hr/?pzsvc=xls             خروجی اکسل فهرست
 *
 * @package RefahYar
 * @since   5.6.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) دسترسی
 * ═══════════════════════════════════════════════════ */

/**
 * 🔑 تصمیم کارفرما: «هر کسی که الان دسترسی کارت خودرو دارد».
 */
function pz_hr_can_see_svc() {
	if ( function_exists( 'pz_hr_current' ) ) {
		$me = pz_hr_current();
		if ( $me ) {
			$role = (string) ( $me['role'] ?? '' );
			$nid  = (string) ( $me['nid'] ?? '' );
			if ( $role === 'mamoor' || in_array( $nid, [ '4480185471', '4609973545' ], true ) ) {
				return true;
			}
		}
	}
	if ( function_exists( 'pz_hr_can_see_car' ) ) return (bool) pz_hr_can_see_car();
	return false;
}


/** Access to the general employee directory is separate from loan management. */
function pz_hr_can_manage_svc_people() {
 $me=function_exists('pz_hr_current')?pz_hr_current():null;
 $nid=preg_replace('/\D/','',function_exists('pz_loan_en_num')?pz_loan_en_num((string)($me['nid']??'')):(string)($me['nid']??''));
 // خانم فلاح: مدیریت کارکنان برای ایشان مجاز نیست؛ قبل از هر مجوز دیگر رد شود.
 if($nid==='0077587782')return false;
 return pz_hr_can_see_svc();
}

/**
 * ثبت کارت «وام رفاهی کارکنان» در فهرست سرویس‌های پنل (inc/people/access-core.php)
 * تا در «کارکنان و دسترسی‌ها» و «مدیریت کارکنان مجاز» خودکار اضافه شود.
 */
add_filter( 'pz_access_services', function ( $svc ) {
	$svc['loan'] = [
		'label'       => 'وام رفاهی کارکنان',
		'table'       => 'pz_loan_person',
		'all_option'  => 'pz_loan_access_all',
		'all_default' => 0,
		'desc'        => 'کارت تسهیلات و وام رفاهی کارکنان در سامانه خدمات کارکنان سازمان',
	];
	return $svc;
} );

add_filter( 'pz_access_map', function ( $map ) {
	$out = [];
	foreach ( $map as $k => $v ) {
		$out[ $k ] = $v;
		if ( $k === 'oly' || ( $k === 'car' && ! isset( $map['oly'] ) ) ) {
			$out['loan'] = [
				'title' => 'دسترسی وام رفاهی کارکنان',
				'icon'  => '📋',
				'desc'  => 'چه کسی کارت تسهیلات و وام رفاهی کارکنان را می‌بیند',
				'page'  => 'admin.php?page=pz-people&tab=loan',
				'count' => function () {
					if ( function_exists( 'pz_acc_open_all' ) && pz_acc_open_all( 'loan' ) ) return 'همه';
					return function_exists( 'pz_acc_count' ) ? (int) pz_acc_count( 'loan' ) : null;
				},
			];
		}
	}
	return $out;
}, 12 );

add_action( 'init', function () {
	if ( get_option( 'pz_loan_seed_v1' ) === '1' ) return;
	if ( ! function_exists( 'pz_acc_ready' ) || ! function_exists( 'pz_acc_add' ) ) return;
	pz_acc_ready();
	foreach ( [ '4480185471', '4609973545' ] as $seed_nid ) {
		pz_acc_add( 'loan', $seed_nid );
	}
	update_option( 'pz_loan_seed_v1', '1', false );
}, 25 );

/**
 * ۶.۱۶.۷ / ۶.۱۷.۰ — محاسبهٔ شمارهٔ وام ماهانه بر اساس تقویم شمسی
 * (در صورتی که ماژول loan-core.php بارگذاری شده باشد از همان تابع استفاده می‌شود)
 */
if ( ! function_exists( 'pz_loan_current_info' ) ) :
function pz_loan_current_info() {
	$ts = function_exists( 'current_time' ) ? current_time( 'timestamp' ) : time();
	$gy = (int) gmdate( 'Y', $ts );
	$gm = (int) gmdate( 'n', $ts );
	$gd = (int) gmdate( 'j', $ts );

	if ( function_exists( 'pz_fac_g2j' ) ) {
		list( $jy, $jm, $jd ) = pz_fac_g2j( $gy, $gm, $gd );
	} else {
		$jy = 1405; $jm = 9; $jd = 2;
	}

	$months = [
		1  => 'فروردین', 2  => 'اردیبهشت', 3  => 'خرداد',
		4  => 'تیر',     5  => 'مرداد',    6  => 'شهریور',
		7  => 'مهر',     8  => 'آبان',     9  => 'آذر',
		10 => 'دی',      11 => 'بهمن',     12 => 'اسفند',
	];

	/* پایه: آذر ۱۴۰۵ (1405/09) = وام 4 · از ۱ دی ۱۴۰۵ (1405/10) = وام 5 و الی آخر */
	$diff  = ( (int) $jy - 1405 ) * 12 + ( (int) $jm - 9 );
	$num   = max( 4, 4 + $diff );
	$mname = $diff < 0 ? 'آذر' : ( $months[ (int) $jm ] ?? 'آذر' );
	$en_n  = (string) $num;

	return [
		'num'         => $num,
		'num_fa'      => $en_n,
		'label'       => 'وام ' . $en_n,
		'jy'          => (int) $jy,
		'jm'          => (int) $jm,
		'jd'          => (int) $jd,
		'month_name'  => $mname,
		'badge'       => 'وام ' . $en_n,
		'subtitle'    => 'وام ' . $en_n,
		'period_code' => sprintf( '%04d-%02d', (int) $jy, (int) $jm ),
	];
}
endif;

/**
 * ۶.۱۶.۷ / ۶.۱۷.۰ — بررسی دسترسی کارت وام رفاهی کارکنان
 */
function pz_loan_can_see( $nid = '' ) {
 if(function_exists('pz_lr_live') && pz_lr_live())return pz_lr_allowed($nid?:pz_lr_current_nid());
	if ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() && current_user_can( 'manage_options' ) ) {
		return true;
	}
	$clean = preg_replace( '/\D/', '', (string) $nid );
	$disabled=get_option('pz_lm_disabled_reps',[]);
	if (!empty($disabled[$clean])) return false;
	if ( in_array( $clean, [ '4480185471', '4609973545' ], true ) ) {
		return true;
	}
	if ( $clean !== '' && function_exists( 'pz_acc_can' ) && pz_acc_can( 'loan', $clean ) ) {
		return true;
	}
	if ( $clean !== '' && function_exists( 'pz_loan_reps_table' ) ) {
		global $wpdb;
		$t_reps = pz_loan_reps_table();
		$in_rep = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_reps} WHERE nid = %s", $clean ) );
		if ( $in_rep > 0 ) return true;
	}
	if ( function_exists( 'pz_hr_current' ) ) {
		$me = pz_hr_current();
		if ( $me ) {
			$hr_nid  = preg_replace( '/\D/', '', (string) ( $me['nid'] ?? '' ) );
			$hr_role = (string) ( $me['role'] ?? '' );
			if ( in_array( $hr_nid, [ '4480185471', '4609973545' ], true ) || in_array( $hr_role, [ 'ceo', 'mamoor' ], true ) ) {
				return true;
			}
			if ( $hr_nid !== '' && function_exists( 'pz_acc_can' ) && pz_acc_can( 'loan', $hr_nid ) ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * کارت وام در پنل کارکنان سازمان (/panel/)
 */
function pz_loan_panel_card( $reg ) {
	if ( ! $reg || ! pz_loan_can_see( $reg->nid ) ) return;
	$info     = pz_loan_current_info();
	$gate_ok  = ! function_exists( 'pz_gate_ok' ) || pz_gate_ok( $reg );
	$page_url = function_exists( 'pz_car_page_url' ) ? pz_car_page_url() : home_url( '/panel/' );
	?>
	<div class="pzc-serv <?php echo $gate_ok ? '' : 'is-closed'; ?> reveal">
		<span class="pzc-serv-ico"><?php echo pz_icon( $gate_ok ? 'doc' : 'lock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<div class="pzc-serv-txt">
			<b>تسهیلات و وام رفاهی کارکنان</b>
			<span><?php echo esc_html( $info['subtitle'] ); ?></span>
		</div>
		<?php if ( ! $gate_ok && function_exists( 'pz_gate_lock_html' ) ) : ?>
			<?php echo pz_gate_lock_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php else : ?>
			<a class="pzc-btn sm" href="<?php echo esc_url( add_query_arg( 'loan', '1', $page_url ) ); ?>">مشاهده</a>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * نمای داخلی کارت وام در پنل کارکنان (/panel/?loan=1)
 */
function pz_loan_panel_view( $reg ) {
	if ( ! $reg || ! pz_loan_can_see( $reg->nid ) ) return;
	$page_url = function_exists( 'pz_car_page_url' ) ? pz_car_page_url() : home_url( '/panel/' );
	$loan_url = add_query_arg( 'loan', '1', $page_url );
	?>
	<a class="pzc-crumb no-print" href="<?php echo esc_url( $page_url ); ?>">
		<?php echo function_exists( 'pz_car_arrow' ) ? pz_car_arrow( 'back' ) : '→'; // phpcs:ignore WordPress.Security.EscapeOutput ?> بازگشت به خدمات من</a>
	<?php
	if ( function_exists( 'pz_loan_render_portal' ) ) {
		pz_loan_render_portal( [
			'nid'      => (string) $reg->nid,
			'back_url' => $page_url,
			'base_url' => $loan_url,
			'is_hr'    => false,
		] );
	}
}

/**
 * کارت وام در کارتابل سامانه خدمات کارکنان سازمان (/hr/?view=svc)
 */
function pz_hr_loan_card() {
 if(function_exists('pz_lr_live') && pz_lr_live() && !pz_lr_allowed(pz_lr_current_nid()))return;
	if ( ! pz_lm_can_manage() ) return;
	$info = pz_loan_current_info();
	$base = add_query_arg( [ 'view' => 'svc', 't' => 'loan' ], pz_hr_page_url() );
	?>
	<a class="pz-hr-repbanner reveal" href="<?php echo esc_url( $base ); ?>">
		<span class="ic"><?php echo pz_icon( 'doc', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<span class="tx">
			<b>تسهیلات و وام رفاهی کارکنان</b>
			<em><?php echo esc_html( $info['subtitle'] ); ?></em>
		</span>
		<span class="go">مشاهده</span>
	</a>
	<?php
}

/**
 * نمای داخلی کارت وام در کارتابل (/hr/?view=svc&t=loan)
 */
function pz_hr_svc_loan() {
 if(function_exists('pz_lr_live') && pz_lr_live() && !pz_lr_allowed(pz_lr_current_nid())){echo '<p>مجوز ورود به بخش وام ندارید.</p>';return;}
 if (!pz_lm_can_manage()) { echo '<p>مدیریت وام فقط برای مدیران مرکزی مجاز است؛ مسئول استان از پنل خدمات خود استفاده کند.</p>'; return; }
 $url=pz_hr_page_url();
 $base=add_query_arg(['view'=>'svc','t'=>'loan'],$url);
 echo '<div class="no-print">'.pz_back_link(add_query_arg('view','svc',$url),'بازگشت به خدمات').'</div>';
 if (($_GET['lm']??'')==='edit') {
  global $wpdb;
  $id=absint($_GET['req_id']??0);
  $r=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.pz_loan_reqs_table().' WHERE id=%d',$id),ARRAY_A);
  if (!$r) { echo '<p>پرونده یافت نشد.</p>'; return; }
  $a=pz_lm_actor();
  if (!pz_lm_owner() && (pz_lm_protected($r['b_nid']) || pz_lm_protected($r['g_nid']))) { echo '<p>ویرایش پروندهٔ حساب‌های بالادستی مجاز نیست.</p>'; return; }
  echo '<a href="'.esc_url(add_query_arg(['lm'=>'requests','period'=>$r['loan_num']],$base)).'">بازگشت به پرونده‌ها</a>';
  pz_loan_render_portal(['nid'=>$a['nid'],'base_url'=>add_query_arg(['lm'=>'edit','period'=>$r['loan_num']],$base),'is_hr'=>true,'province'=>$r['province']]);
 } else pz_lm_dashboard($base);
}


/**
 * 🔙 ۵.۹.۰ — دکمهٔ بالای صفحه برای کارت‌هایی که داخل
 *            «سامانه خدمات کارکنان سازمان» هستند (خودرو · نظرسنجی اماکن).
 *
 * کارفرما: «تو کارت‌های سامانهٔ خدمات کارکنان می‌خوام دکمه برگرده به
 *            خدمات کارکنان … مثل داخل مدیریت کارکنان مجاز».
 *
 * @return string HTML دکمه
 */
function pz_hr_svc_back_link() {

	if ( ! function_exists( 'pz_back_link' ) || ! function_exists( 'pz_hr_page_url' ) ) return '';

	return pz_back_link(
		add_query_arg( 'view', 'svc', pz_hr_page_url() ),
		'بازگشت به سامانه خدمات کارکنان سازمان'
	);
}


/* ═══════════════════════════════════════════════════
 *  ۲) کارت در کارتابل
 * ═══════════════════════════════════════════════════ */

function pz_hr_svc_card() {

	if ( ! pz_hr_can_see_svc() ) return;

	$c    = function_exists( 'pz_people_counts' ) ? pz_people_counts() : [ 'active' => 0, 'all' => 0 ];
	$car  = function_exists( 'pz_hr_can_see_car' ) && pz_hr_can_see_car();
	$fac  = function_exists( 'pz_hr_can_see_fac' ) && pz_hr_can_see_fac();
	$oly  = function_exists( 'pz_hr_can_see_oly' ) && pz_hr_can_see_oly();
	$futsal = function_exists( 'pz_hr_can_see_futsal' ) && pz_hr_can_see_futsal();
	$loan = function_exists('pz_lm_can_manage') && pz_lm_can_manage();
	$manage_people = function_exists( 'pz_hr_can_manage_svc_people' ) && pz_hr_can_manage_svc_people();
	$summary = [];
	if ( $manage_people ) $summary[] = pz_sv_fa_num( $c['active'] ) . ' کارمند مجاز';
	if ( $car ) $summary[] = 'خرید خودرو';
	if ( $fac ) $summary[] = 'نظرسنجی اماکن';
	if ( $oly ) $summary[] = 'المپیاد بانوان';
	if ( $futsal ) $summary[] = 'المپیاد فوتسال آقایان';
	if ( $loan ) $summary[] = 'تسهیلات وام';
	if ( $manage_people ) $summary[] = 'مدیریت دسترسی‌ها';
	if ( ! $summary ) $summary[] = 'خدمات رفاهی';
	?>
	<a class="pz-hr-repbanner svc reveal" href="<?php
		echo esc_url( add_query_arg( 'view', 'svc', pz_hr_page_url() ) ); ?>">
		<span class="ic"><?php echo pz_icon( 'inbox', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<span class="tx">
			<b>سامانه خدمات کارکنان سازمان</b>
			<em><?php echo esc_html( implode( ' · ', $summary ) ); ?></em>
		</span>
		<span class="go">مشاهده</span>
	</a>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۳) صفحهٔ مادر
 * ═══════════════════════════════════════════════════ */

function pz_hr_view_svc() {

	if ( ! pz_hr_can_see_svc() ) {
		?>
		<div class="pz-hr-card reveal">
			<div class="pz-hr-icon"><?php echo pz_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<h2>دسترسی ندارید</h2>
			<p class="pz-hr-sub">این بخش فقط برای مدیران سامانهٔ خدمات کارکنان سازمان است.</p>
		</div>
		<?php
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification
	$tab = isset( $_GET['t'] ) ? sanitize_key( wp_unslash( $_GET['t'] ) ) : '';

	if (in_array($tab,['people','trash'],true) && !pz_hr_can_manage_svc_people()){echo '<p>دسترسی به مدیریت عمومی کارکنان برای شما فعال نیست.</p>';return;}
	if ( $tab === 'people' ) { pz_hr_svc_people(); return; }
	if ( $tab === 'trash' )  { pz_hr_svc_trash();  return; }
	if ( $tab === 'loan' )   { pz_hr_svc_loan();   return; }

	$url  = pz_hr_page_url();
	$base = add_query_arg( 'view', 'svc', $url );
	$c    = function_exists( 'pz_people_counts' ) ? pz_people_counts() : [ 'active' => 0, 'all' => 0 ];
	$car  = function_exists( 'pz_car_people_counts' ) ? pz_car_people_counts() : [];
	$fac  = function_exists( 'pz_hr_can_see_fac' ) && pz_hr_can_see_fac();
	$fst  = $fac && function_exists( 'pz_hr_fac_stats' ) ? pz_hr_fac_stats() : [ 'n' => 0 ];
	?>

	<?php echo pz_back_link( $url, 'بازگشت به کارتابل' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="pz-hr-card reveal">
		<h2><?php echo pz_icon( 'inbox', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> سامانه خدمات کارکنان سازمان</h2>
		<p class="pz-hr-sub"><?php echo pz_hr_can_manage_svc_people() ? 'خدمات رفاهی کارکنان و مدیریت دسترسی آن‌ها، همگی در یک جا.' : 'خدمات رفاهی قابل دسترس برای شما، همگی در یک جا.'; ?></p>

		<?php pz_hr_svc_msg(); ?>

		<?php /* 🚗🏨🏆💳 ۵.۸.۰ / ۶.۱۶.۰ / ۶.۱۶.۷ — کارت‌های خدمات کارکنان سازمان */ ?>
		<?php if ( function_exists( 'pz_hr_car_card' ) ) pz_hr_car_card(); ?>
		<?php if ( function_exists( 'pz_hr_fac_card' ) ) pz_hr_fac_card(); ?>
		<?php if ( function_exists( 'pz_hr_oly_card' ) ) pz_hr_oly_card(); ?>
		<?php if ( function_exists( 'pz_hr_futsal_card' ) ) pz_hr_futsal_card(); ?>
		<?php /* نظرسنجی همایش بیمه در فهرست خدمات، بلافاصله بعد از نظرسنجی اماکن و المپیاد. */ ?>
		<?php if ( function_exists( 'pz_hr_insconf_card' ) ) pz_hr_insconf_card(); ?>
		<?php if ( function_exists( 'pz_hr_loan_card' ) ) pz_hr_loan_card(); ?>

		<?php /* ───── مدیریت کارکنان مجاز ───── */ ?>
        <?php if(pz_hr_can_manage_svc_people()) : ?>
		<a class="pz-hr-repbanner people reveal" href="<?php
			echo esc_url( add_query_arg( 't', 'people', $base ) ); ?>">
			<span class="ic"><?php echo pz_icon( 'users', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="tx">
				<b>مدیریت کارکنان مجاز</b>
				<em><?php printf(
					'%s کارمند فعال · افزودن · ویرایش · حذف · دسترسی کارت‌ها · خروجی اکسل',
					esc_html( pz_sv_fa_num( $c['active'] ) ) ); ?></em>
			</span>
			<span class="go">مشاهده</span>
		</a>
        <?php endif; ?>
		</div>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۴) پیام‌ها
 * ═══════════════════════════════════════════════════ */

function pz_hr_svc_msg() {
	if ( empty( $GLOBALS['pz_svc_msg'] ) ) return;
	list( $kind, $text ) = $GLOBALS['pz_svc_msg'];
	printf( '<div class="pz-hr-flash %1$s">%2$s</div>',
		esc_attr( $kind === 'bad' ? 'bad' : 'ok' ), esc_html( $text ) );
}


/* ═══════════════════════════════════════════════════
 *  ۵) کارهای فهرست (افزودن · حذف · برگرداندن)
 * ═══════════════════════════════════════════════════ */

add_action( 'template_redirect', function () {

	if ( ! function_exists( 'pz_hr_page_url' ) ) return;
	if ( empty( $_POST['pz_svc_act'] ) && empty( $_GET['pz_svc_del'] )
	     && empty( $_GET['pz_svc_res'] ) ) return;
	if ( ! pz_hr_can_manage_svc_people() ) return;

	$me   = function_exists( 'pz_hr_current' ) ? pz_hr_current() : null;
	$by   = $me ? ( $me['full_name'] ?? $me['nid'] ?? '' ) : '';
	$back = add_query_arg( 'view', 'svc', pz_hr_page_url() );

	/* ── حذف (به سطل بازیافت) — فقط وقتی فرم POST ارسال نشده ── */
	if ( empty( $_POST['pz_svc_act'] ) && ! empty( $_GET['pz_svc_del'] ) ) {
		$id = absint( $_GET['pz_svc_del'] );
		if ( wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'pz_svc_del_' . $id ) ) {
			$ok = pz_people_trash( $id, $by );
			$GLOBALS['pz_svc_msg'] = $ok
				? [ 'ok', 'کارمند به سطل بازیافت رفت — تا ۳۰ روز قابل برگرداندن است.' ]
				: [ 'bad', 'ردیف پیدا نشد.' ];
		}
		return;
	}

	/* ── برگرداندن — فقط وقتی فرم POST ارسال نشده ── */
	if ( empty( $_POST['pz_svc_act'] ) && ! empty( $_GET['pz_svc_res'] ) ) {
		$id = absint( $_GET['pz_svc_res'] );
		if ( wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'pz_svc_res_' . $id ) ) {
			$r = pz_people_restore( $id );
			$GLOBALS['pz_svc_msg'] = [ $r['ok'] ? 'ok' : 'bad', $r['msg'] ];
		}
		return;
	}

	/* ── افزودن / درون‌ریزی دسته‌جمعی ── */
	$act = sanitize_key( wp_unslash( $_POST['pz_svc_act'] ) );

	if ( $act === 'add' ) {

		if ( ! wp_verify_nonce( $_POST['pz_svc_nonce'] ?? '', 'pz_svc_add' ) ) {
			$GLOBALS['pz_svc_msg'] = [ 'bad', 'نشست شما منقضی شده. صفحه را تازه کنید.' ];
			return;
		}

		$g = wp_unslash( $_POST );
		$r = pz_people_add( [
			'nid'        => $g['pz_nid']    ?? '',
			'first_name' => $g['pz_first']  ?? '',
			'last_name'  => $g['pz_last']   ?? '',
			'mobile'     => $g['pz_mobile'] ?? '',
			'emp_code'   => $g['pz_emp']    ?? '',
			'unit'       => $g['pz_unit']   ?? '',
			'region'     => $g['pz_region'] ?? '',
		] );

		$GLOBALS['pz_svc_msg'] = [ $r['ok'] ? 'ok' : 'bad', $r['msg'] ];
	}

	if ( $act === 'edit' && function_exists( 'pz_people_update' ) ) {

		$id = absint( $_POST['pz_id'] ?? 0 );
		if ( ! $id || ! wp_verify_nonce( $_POST['pz_svc_nonce'] ?? '', 'pz_svc_edit_' . $id ) ) {
			$GLOBALS['pz_svc_msg'] = [ 'bad', 'نشست شما منقضی شده. صفحه را تازه کنید.' ];
			return;
		}

		$g  = wp_unslash( $_POST );
		$ok = pz_people_update( $id, [
			'nid'        => $g['pz_nid']    ?? '',
			'first_name' => $g['pz_first']  ?? '',
			'last_name'  => $g['pz_last']   ?? '',
			'mobile'     => $g['pz_mobile'] ?? '',
			'emp_code'   => $g['pz_emp']    ?? '',
			'unit'       => $g['pz_unit']   ?? '',
			'region'     => $g['pz_region'] ?? '',
			'active'     => isset( $g['pz_active'] ) ? (int) $g['pz_active'] : 1,
		] );

		$GLOBALS['pz_svc_msg'] = $ok
			? [ 'ok', 'اطلاعات کارمند با موفقیت ویرایش و همگام‌سازی شد.' ]
			: [ 'bad', 'تغییری ثبت نشد یا شماره موبایل/کد ملی نامعتبر بود.' ];
	}

	if ( $act === 'import' && function_exists( 'pz_people_import_file' ) ) {

		if ( ! wp_verify_nonce( $_POST['pz_svc_nonce'] ?? '', 'pz_svc_import' ) ) {
			$GLOBALS['pz_svc_msg'] = [ 'bad', 'نشست شما منقضی شده. صفحه را تازه کنید.' ];
			return;
		}

		$g    = wp_unslash( $_POST );
		$also = ! empty( $g['pz_also_svc'] ) && is_array( $g['pz_also_svc'] ) ? $g['pz_also_svc'] : [];
		$res  = pz_people_import_file( $_FILES['pz_file'] ?? [], false, $also );

		if ( ! $res['ok'] ) {
			$GLOBALS['pz_svc_msg'] = [ 'bad', $res['msg'] ];
			return;
		}

		$r   = $res['report'];
		$msg = sprintf(
			'درون‌ریزی دسته‌جمعی: %s ردیف خوانده شد · %s نفر تازه به کارکنان اضافه شدند · %s از قبل بودند · %s نامعتبر.',
			pz_sv_fa_num( $r['total'] ),
			pz_sv_fa_num( $r['added'] ),
			pz_sv_fa_num( $r['dup'] ),
			pz_sv_fa_num( $r['invalid'] )
		);
		if ( ! empty( $r['svc_added'] ) && function_exists( 'pz_acc_service' ) ) {
			foreach ( $r['svc_added'] as $sk => $cnt ) {
				$sobj = pz_acc_service( $sk );
				$msg .= sprintf( ' · %s نفر به «%s» دسترسی گرفتند.', pz_sv_fa_num( $cnt ), $sobj['label'] ?? $sk );
			}
		}
		$GLOBALS['pz_svc_msg'] = [ 'ok', $msg ];
	}
}, 9 );


/* ═══════════════════════════════════════════════════
 *  ۶) خروجی اکسل
 * ═══════════════════════════════════════════════════ */

add_action( 'template_redirect', function () {

	// phpcs:ignore WordPress.Security.NonceVerification
	if ( empty( $_GET['pzsvc'] ) || $_GET['pzsvc'] !== 'xls' ) return;
	if ( ! pz_hr_can_manage_svc_people() ) return;

	// phpcs:ignore WordPress.Security.NonceVerification
	$g   = wp_unslash( $_GET );
	$res = pz_people_rows( [
		'q'      => sanitize_text_field( $g['q'] ?? '' ),
		'region' => sanitize_text_field( $g['region'] ?? '' ),
		'sort'   => sanitize_key( $g['sort'] ?? 'name' ),
		'per'    => 500,
		'pg'     => 1,
	] );

	nocache_headers();
	header( 'Content-Type: application/vnd.ms-excel; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="karkonan-' . gmdate( 'Ymd-Hi' ) . '.xls"' );

	echo "\xEF\xBB\xBF";
	echo '<table border="1"><tr>';
	foreach ( [ 'ردیف', 'کد ملی', 'نام', 'نام خانوادگی', 'موبایل',
	            'کد پرسنلی', 'محل خدمت', 'استان / منطقه', 'فعال', 'تاریخ افزودن' ] as $h ) {
		echo '<th>' . esc_html( $h ) . '</th>';
	}
	echo '</tr>';

	$i = 0;
	foreach ( $res['rows'] as $r ) {
		$i++;
		echo '<tr>';
		echo '<td>' . esc_html( (string) $i ) . '</td>';
		echo '<td>' . esc_html( $r->nid ) . '</td>';
		echo '<td>' . esc_html( $r->first_name ) . '</td>';
		echo '<td>' . esc_html( $r->last_name ) . '</td>';
		echo '<td>' . esc_html( $r->mobile ) . '</td>';
		echo '<td>' . esc_html( $r->emp_code ) . '</td>';
		echo '<td>' . esc_html( $r->unit ) . '</td>';
		echo '<td>' . esc_html( $r->region ) . '</td>';
		echo '<td>' . esc_html( (int) $r->active ? 'بله' : 'خیر' ) . '</td>';
		echo '<td>' . esc_html( $r->created_at ) . '</td>';
		echo '</tr>';
	}
	echo '</table>';
	exit;
}, 8 );


/* ═══════════════════════════════════════════════════
 *  ۷) فهرست کارکنان مجاز
 * ═══════════════════════════════════════════════════ */

/**
 * 🔼 ۶.۴.۰ — سرستونِ کلیک‌شدنی برای مرتب‌سازی
 *
 * کارفرما: «الان روی اسم و استان اینا نمیشه کلیک کرد، درست کن».
 * دقیقاً مثل سامانهٔ خودرو: یک کلیک = مرتب‌سازی، کلیک دوباره = برعکس.
 *
 * @param string $label برچسب ستون
 * @param array  $pair  [کلید صعودی, کلید نزولی] از pz_people_sorts()
 * @param array  $keep  فیلترهای فعلی که باید حفظ شوند
 * @param string $cur   مرتب‌سازی فعلی
 * @param string $url   نشانی پایه
 * @param string $w     عرض ستون
 */
function pz_hr_svc_th( $label, $pair, $keep, $cur, $url, $w = '' ) {

	$asc  = $pair[0];
	$desc = $pair[1] ?? $pair[0];

	$on   = in_array( $cur, [ $asc, $desc ], true );
	$next = ( $cur === $asc ) ? $desc : $asc;
	$ar   = $on ? ( $cur === $asc ? ' ▲' : ' ▼' ) : '';

	$q = array_merge( $keep, [ 'sort' => $next ] );
	unset( $q['pg'] );

	printf(
		'<th class="pzh-th-sort%s"%s><a href="%s" title="%s">%s%s</a></th>',
		$on ? ' on' : '',
		$w ? ' style="width:' . esc_attr( $w ) . '"' : '',
		esc_url( add_query_arg( $q, $url ) ),
		esc_attr( 'مرتب‌سازی بر اساس ' . $label ),
		esc_html( $label ),
		esc_html( $ar )
	);
}

function pz_hr_svc_people() {
 if(!pz_hr_can_manage_svc_people()){echo '<p>دسترسی ندارید.</p>';return;}

	// phpcs:ignore WordPress.Security.NonceVerification
	$g = wp_unslash( $_GET );

	$a = [
		'q'      => sanitize_text_field( $g['q'] ?? '' ),
		'region' => sanitize_text_field( $g['region'] ?? '' ),
		'sort'   => sanitize_key( $g['sort'] ?? 'name' ),
		'per'    => absint( $g['per'] ?? 25 ),
		'pg'     => absint( $g['pg'] ?? 1 ),
	];

	$res     = pz_people_rows( $a );
	$rows    = $res['rows'];
	$counts  = pz_people_counts();
	$regions = pz_people_regions();
	$sorts   = pz_people_sorts();
	$n_tr    = pz_people_trash_count();

	$url  = pz_hr_page_url();
	$base = add_query_arg( [ 'view' => 'svc', 't' => 'people' ], $url );

	$keep = array_filter( [
		'view' => 'svc', 't' => 'people',
		'q'    => $a['q'],
		'region' => $a['region'],
		'sort' => $a['sort'] !== 'name' ? $a['sort'] : '',
		'per'  => $a['per'] !== 25 ? $a['per'] : '',
	] );
	?>

	<?php echo pz_back_link( add_query_arg( 'view', 'svc', $url ),
		'بازگشت به سامانه خدمات کارکنان سازمان' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="pz-hr-card reveal pz-hr-wide">
		<h2><?php echo pz_icon( 'users', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> مدیریت کارکنان مجاز</h2>
		<p class="pz-hr-sub">کسانی که می‌توانند وارد سامانهٔ خدمات کارکنان سازمان شوند.</p>

		<?php pz_hr_svc_msg(); ?>

		<?php /* ── زبانه‌ها ── */ ?>
		<div class="pzh-car-tabs">
			<a class="pzh-car-tab on" href="<?php echo esc_url( $base ); ?>">کارکنان
				<i><?php echo esc_html( pz_sv_fa_num( $counts['all'] ) ); ?></i></a>
			<a class="pzh-car-tab" href="<?php
				echo esc_url( add_query_arg( [ 'view' => 'svc', 't' => 'trash' ], $url ) ); ?>">♻️ سطل بازیافت
				<i><?php echo esc_html( pz_sv_fa_num( $n_tr ) ); ?></i></a>
		</div>

		<?php /* ── آمار ── */ ?>
		<div class="pzh-car-cards">
			<div class="pzh-car-card"><b><?php echo esc_html( pz_sv_fa_num( $counts['all'] ) ); ?></b>
				<span>کل کارکنان</span></div>
			<div class="pzh-car-card ok"><b><?php echo esc_html( pz_sv_fa_num( $counts['active'] ) ); ?></b>
				<span>فعال</span></div>
			<div class="pzh-car-card wait"><b><?php
				echo esc_html( pz_sv_fa_num( count( $regions ) ) ); ?></b>
				<span>استان / منطقه</span></div>
			<div class="pzh-car-card none"><b><?php echo esc_html( pz_sv_fa_num( $res['total'] ) ); ?></b>
				<span>نتیجهٔ این جستجو</span></div>
		</div>

		<?php /* ── جستجو و فیلتر ── */ ?>
		<form class="pzh-sv-sort pzh-car-find" method="get" action="<?php echo esc_url( $url ); ?>">
			<input type="hidden" name="view" value="svc">
			<input type="hidden" name="t" value="people">

			<label class="pzh-sv-search">جستجو
				<input type="search" name="q" value="<?php echo esc_attr( $a['q'] ); ?>"
				       placeholder="نام · کد ملی · موبایل · محل خدمت" autocomplete="off">
			</label>

			<label>استان / منطقه
				<select name="region" onchange="this.form.submit()">
					<option value="">همهٔ استان‌ها</option>
					<?php foreach ( $regions as $rg ) : ?>
						<option value="<?php echo esc_attr( $rg['region'] ); ?>"
							<?php selected( $a['region'], $rg['region'] ); ?>><?php
							echo esc_html( $rg['region'] . ' (' . pz_sv_fa_num( $rg['n'] ) . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>مرتب‌سازی
				<select name="sort" onchange="this.form.submit()">
					<?php foreach ( $sorts as $k => $v ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"
							<?php selected( $res['sort'], $k ); ?>><?php echo esc_html( $v[0] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label>تعداد در صفحه
				<select name="per" onchange="this.form.submit()">
					<?php foreach ( [ 10, 25, 50, 100, 200, 500 ] as $opt ) : ?>
						<option value="<?php echo (int) $opt; ?>"
							<?php selected( $res['per'], $opt ); ?>><?php
							echo esc_html( pz_sv_fa_num( $opt ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<button type="submit" class="pz-hr-minibtn"><?php
				echo pz_icon( 'search', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> جستجو</button>

			<?php if ( $a['q'] !== '' || $a['region'] !== '' ) : ?>
				<a class="pz-hr-minibtn" href="<?php echo esc_url( $base ); ?>">پاک کردن</a>
			<?php endif; ?>
		</form>

		<?php /* ── ابزارها ── */ ?>
		<div class="pzh-car-tools">
			<a class="pz-hr-minibtn" href="<?php echo esc_url( add_query_arg(
				array_merge( $keep, [ 'pzsvc' => 'xls' ] ), $url ) ); ?>"><?php
				echo pz_icon( 'chart', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> خروجی اکسل</a>

			<button type="button" class="pz-hr-minibtn" onclick="
				var b=document.getElementById('pzSvcAdd');
				b.hidden=!b.hidden; if(!b.hidden) b.scrollIntoView({behavior:'smooth'});">
				➕ افزودن کارمند</button>

			<button type="button" class="pz-hr-minibtn" onclick="
				var b=document.getElementById('pzSvcImport');
				b.hidden=!b.hidden; if(!b.hidden) b.scrollIntoView({behavior:'smooth'});">
				📥 درون‌ریزی دسته‌جمعی (اکسل / CSV)</button>
		</div>

		<?php /* ── فرم افزودن ── */ ?>
		<div id="pzSvcAdd" class="pzh-svc-add" hidden>
			<form method="post" action="<?php echo esc_url( $base ); ?>">
				<?php wp_nonce_field( 'pz_svc_add', 'pz_svc_nonce' ); ?>
				<input type="hidden" name="pz_svc_act" value="add">
				<div class="pzh-svc-addgrid">
					<label><span>کد ملی *</span><input type="text" name="pz_nid" maxlength="10" dir="ltr" required></label>
					<label><span>نام</span><input type="text" name="pz_first" maxlength="60"></label>
					<label><span>نام خانوادگی</span><input type="text" name="pz_last" maxlength="80"></label>
					<label><span>موبایل *</span><input type="text" name="pz_mobile" maxlength="11" dir="ltr" required></label>
					<label><span>کد پرسنلی</span><input type="text" name="pz_emp" maxlength="20"></label>
					<label><span>محل خدمت</span><input type="text" name="pz_unit" maxlength="160"></label>
					<label><span>استان / منطقه</span><input type="text" name="pz_region" maxlength="160"></label>
				</div>
				<button type="submit" class="pz-hr-minibtn">افزودن به فهرست</button>
				<span class="pz-hr-sub">این فرد فقط اجازهٔ ورود می‌گیرد؛ به طرح خودرو اضافه نمی‌شود.</span>
			</form>
		</div>

		<?php /* ── فرم درون‌ریزی دسته‌جمعی — ۶.۱۶.۲ ── */ ?>
		<div id="pzSvcImport" class="pzh-svc-add" hidden>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( $base ); ?>">
				<?php wp_nonce_field( 'pz_svc_import', 'pz_svc_nonce' ); ?>
				<input type="hidden" name="pz_svc_act" value="import">
				<p class="pz-hr-sub" style="margin-top:0">
					فایل <b>xlsx</b> یا <b>CSV UTF-8</b> شامل ستون‌های <b>کد ملی</b>، <b>نام</b>، <b>نام خانوادگی</b> و <b>شماره تماس / موبایل</b>
					(و در صورت وجود: <b>محل خدمت</b>، <b>استان / منطقه</b>، <b>کد پرسنلی</b>).
				</p>
				<div style="margin:10px 0">
					<input type="file" name="pz_file" accept=".csv,.txt,.xlsx,text/csv" required>
				</div>
				<?php $all_svcs = function_exists( 'pz_acc_services' ) ? pz_acc_services() : [];
				if ( $all_svcs ) : ?>
					<div style="margin:10px 0">
						<b style="display:block;margin-bottom:6px;font-size:13px">همزمان به کدام کارت‌ها هم دسترسی داده شود؟ (اختیاری):</b>
						<?php foreach ( $all_svcs as $sk => $sv ) : ?>
							<label style="display:inline-flex;align-items:center;gap:6px;margin-inline-end:16px;font-size:13px">
								<input type="checkbox" name="pz_also_svc[]" value="<?php echo esc_attr( $sk ); ?>">
								<span><?php echo esc_html( $sv['label'] ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<button type="submit" class="pz-hr-minibtn">📥 درون‌ریزی کارکنان</button>
			</form>
		</div>

		<?php if ( ! $rows ) : ?>
			<div class="pz-hr-rv-empty"><?php echo esc_html( $a['q'] !== '' || $a['region'] !== ''
				? 'با این جستجو چیزی پیدا نشد.' : 'فهرست خالی است.' ); ?></div>
		<?php else : ?>

			<?php /* 📄 ۶.۲.۰ — نوار صفحه‌بندی بالا و پایین جدول (مثل سامانهٔ خودرو) */ ?>
			<?php $pz_pg = [
				'base'  => $url,
				'keep'  => $keep,
				'pg'    => $res['pg'], 'pages' => $res['pages'],
				'total' => $res['total'], 'per' => $res['per'], 'unit' => 'کارمند',
			]; ?>
			<?php pz_hr_pager( $pz_pg ); ?>

			<div class="pzh-car-wrap">
				<table class="pzh-car-table pzh-fac-tbl pzh-svc-tbl" data-rsz="svc-people-fit-v3" data-rsz-reset="svc-people-fit-v2,svc-people-fit,svc-people">
					<?php /* 🔑 ۵.۸.۰ — خواستهٔ کارفرما: «برای هر نفر یک چک‌باکس
					        فعال‌بودن کارت خودرو و ارزیابی — و هر کارتی که اضافه شد».
					        ستون‌ها از همان فهرست سرویس‌ها ساخته می‌شوند، پس کارت
					        تازه خودکار ستون می‌گیرد. */ ?>
					<?php $svcs = function_exists( 'pz_acc_services' ) ? pz_acc_services() : []; ?>
					<thead><tr>
						<th style="width:44px">#</th>
						<?php /* 🔼 ۶.۴.۰ — سرستون‌های کلیک‌شدنی، مثل سامانهٔ خودرو */
						$kp = $keep; unset( $kp['sort'], $kp['pg'] );
						pz_hr_svc_th( 'کد ملی',          [ 'nid', 'nidz' ],      $kp, $res['sort'], $url, '108px' );
						pz_hr_svc_th( 'نام و نام خانوادگی', [ 'name', 'namez' ], $kp, $res['sort'], $url, '168px' );
						pz_hr_svc_th( 'موبایل',          [ 'mobile', 'mobilez' ], $kp, $res['sort'], $url, '112px' );
						pz_hr_svc_th( 'کد پرسنلی',       [ 'emp', 'empz' ],       $kp, $res['sort'], $url, '92px' );
						pz_hr_svc_th( 'محل خدمت',        [ 'unit', 'unitz' ],     $kp, $res['sort'], $url, '120px' );
							pz_hr_svc_th( 'استان / منطقه',   [ 'reg', 'regz' ],       $kp, $res['sort'], $url, '120px' );
							?>
							<?php foreach ( $svcs as $sk => $sv ) : ?>
							<th style="width:92px"><?php echo esc_html( $sv['label'] ); ?></th>
						<?php endforeach; ?>
						<?php pz_hr_svc_th( 'وضعیت', [ 'active', 'inactive' ], $kp, $res['sort'], $url, '84px' ); ?>
						<th style="width:96px">کارها</th>
					</tr></thead>
					<tbody>
					<?php $i = ( $res['pg'] - 1 ) * $res['per'];
					foreach ( $rows as $r ) : $i++; ?>
						<tr>
							<td><?php echo esc_html( pz_sv_fa_num( $i ) ); ?></td>
							<td dir="ltr"><?php echo esc_html( $r->nid ); ?></td>
							<td><b><?php echo esc_html( trim( $r->first_name . ' ' . $r->last_name ) ?: '—' ); ?></b></td>
							<td dir="ltr"><?php echo esc_html( $r->mobile ?: '—' ); ?></td>
							<td><?php echo esc_html( $r->emp_code ?: '—' ); ?></td>
							<td><?php echo esc_html( $r->unit ?: '—' ); ?></td>
							<td><?php echo esc_html( $r->region ?: '—' ); ?></td>
							<?php foreach ( $svcs as $sk => $sv ) :
								$has  = function_exists( 'pz_acc_can' ) && pz_acc_can( $sk, $r->nid );
								$open = function_exists( 'pz_acc_open_all' ) && pz_acc_open_all( $sk );
								?>
								<td class="pzh-svc-chk">
									<?php if ( $open ) : ?>
										<span class="pzh-st done" title="این کارت برای همه باز است">همه</span>
									<?php else : ?>
										<label class="pzh-sw" title="<?php echo esc_attr( $sv['label'] ); ?>">
											<input type="checkbox" class="pzh-acc-box"
												data-svc="<?php echo esc_attr( $sk ); ?>"
												data-nid="<?php echo esc_attr( $r->nid ); ?>"
												data-nonce="<?php echo esc_attr( wp_create_nonce(
													'pz_acc_' . $sk . '_' . $r->nid ) ); ?>"
												<?php checked( $has ); ?>>
											<i></i>
										</label>
									<?php endif; ?>
								</td>
							<?php endforeach; ?>
							<td><?php echo (int) $r->active
								? '<span class="pzh-st done">فعال</span>'
								: '<span class="pzh-st none">غیرفعال</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
							<td class="pzh-car-acts">
								<button type="button" class="pz-hr-minibtn sm"
									onclick="var er=document.getElementById('pzSvcEdit-<?php echo (int) $r->id; ?>');if(er){er.hidden=!er.hidden;}">ویرایش</button>
								<a class="pz-hr-minibtn danger" href="<?php
									echo esc_url( wp_nonce_url(
										add_query_arg( array_merge( $keep, [ 'pz_svc_del' => $r->id ] ), $url ),
										'pz_svc_del_' . $r->id ) ); ?>"
									onclick="return confirm('این کارمند به سطل بازیافت برود؟ تا ۳۰ روز قابل برگرداندن است.')">حذف</a>
							</td>
						</tr>
						<tr id="pzSvcEdit-<?php echo (int) $r->id; ?>" class="pzh-svc-editrow" hidden>
							<td colspan="<?php echo (int) ( 9 + count( $svcs ) ); ?>">
								<form method="post" action="<?php echo esc_url( add_query_arg( array_merge( $keep, [ 'pg' => $res['pg'] ] ), $url ) ); ?>" class="pzh-svc-add" style="margin:4px 0">
									<?php wp_nonce_field( 'pz_svc_edit_' . $r->id, 'pz_svc_nonce' ); ?>
									<input type="hidden" name="pz_svc_act" value="edit">
									<input type="hidden" name="pz_id" value="<?php echo (int) $r->id; ?>">
									<div class="pzh-svc-addgrid">
										<label><span>کد ملی *</span><input type="text" name="pz_nid" value="<?php echo esc_attr( $r->nid ); ?>" maxlength="10" dir="ltr" required></label>
										<label><span>نام</span><input type="text" name="pz_first" value="<?php echo esc_attr( $r->first_name ); ?>" maxlength="60"></label>
										<label><span>نام خانوادگی</span><input type="text" name="pz_last" value="<?php echo esc_attr( $r->last_name ); ?>" maxlength="80"></label>
										<label><span>موبایل *</span><input type="text" name="pz_mobile" value="<?php echo esc_attr( $r->mobile ); ?>" maxlength="11" dir="ltr" required></label>
										<label><span>کد پرسنلی</span><input type="text" name="pz_emp" value="<?php echo esc_attr( $r->emp_code ); ?>" maxlength="20"></label>
										<label><span>محل خدمت</span><input type="text" name="pz_unit" value="<?php echo esc_attr( $r->unit ); ?>" maxlength="160"></label>
										<label><span>استان / منطقه</span><input type="text" name="pz_region" value="<?php echo esc_attr( $r->region ); ?>" maxlength="160"></label>
										<label><span>وضعیت</span>
											<select name="pz_active">
												<option value="1" <?php selected( (int) $r->active, 1 ); ?>>فعال</option>
												<option value="0" <?php selected( (int) $r->active, 0 ); ?>>غیرفعال</option>
											</select>
										</label>
									</div>
									<div style="display:flex;gap:8px;align-items:center">
										<button type="submit" class="pz-hr-minibtn">ذخیره تغییرات</button>
										<button type="button" class="pz-hr-minibtn danger"
											onclick="document.getElementById('pzSvcEdit-<?php echo (int) $r->id; ?>').hidden=true;">انصراف</button>
									</div>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<?php /* 🔑 ۵.۸.۰ — ذخیرهٔ آنی چک‌باکس‌ها بدون بارگذاری دوباره */ ?>
			<script>
			(function(){
				var url = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
				document.querySelectorAll('.pzh-acc-box').forEach(function(b){
					b.addEventListener('change', function(){
						var box = this; box.disabled = true;
						var d = new FormData();
						d.append('action','pz_acc_toggle');
						d.append('svc', box.dataset.svc);
						d.append('nid', box.dataset.nid);
						d.append('on',  box.checked ? '1' : '0');
						d.append('nonce', box.dataset.nonce);
						fetch(url,{method:'POST',body:d,credentials:'same-origin'})
							.then(function(r){ return r.json(); })
							.then(function(j){
								box.disabled = false;
								var cell = box.closest('td');
								cell.classList.remove('ok','bad');
								if (j && j.success) { cell.classList.add('ok'); }
								else {
									cell.classList.add('bad');
									box.checked = !box.checked;
									if (j && j.data && j.data.msg) alert(j.data.msg);
								}
								setTimeout(function(){ cell.classList.remove('ok','bad'); }, 1200);
							})
							.catch(function(){ box.disabled = false; box.checked = !box.checked;
								alert('ذخیره نشد. اینترنت یا نشست را بررسی کنید.'); });
					});
				});
			})();
			</script>

			<?php /* ── صفحه‌بندی ── */ ?>
			<?php pz_hr_pager( $pz_pg ); ?>

		<?php endif; ?>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۸) سطل بازیافت
 * ═══════════════════════════════════════════════════ */

function pz_hr_svc_trash() {
 if(!pz_hr_can_manage_svc_people()){echo '<p>دسترسی ندارید.</p>';return;}

	pz_people_trash_purge();

	$rows = pz_people_trash_rows();
	$url  = pz_hr_page_url();
	$base = add_query_arg( [ 'view' => 'svc', 't' => 'people' ], $url );
	?>

	<?php echo pz_back_link( $base, 'بازگشت به فهرست کارکنان' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="pz-hr-card reveal">
		<h2>♻️ سطل بازیافت کارکنان</h2>
		<p class="pz-hr-sub">هر حذف تا <?php echo esc_html( pz_sv_fa_num( PZ_PEOPLE_TRASH_DAYS ) ); ?>
			روز اینجا می‌ماند و بعد خودکار پاک می‌شود.</p>

		<?php pz_hr_svc_msg(); ?>
		<?php pz_hr_svc_tabs_trash(); ?>

		<?php if ( ! $rows ) : ?>
			<div class="pz-hr-rv-empty">سطل بازیافت خالی است.</div>
		<?php else : ?>
			<div class="pzh-car-wrap">
				<table class="pzh-car-table pzh-fac-tbl pzh-svc-trash" data-rsz="svc-trash" data-pzh-local-sort>
					<thead><tr>
						<th>#</th><th>کد ملی</th><th>نام</th><th>حذف‌کننده</th>
						<th>تاریخ حذف</th><th>روز باقی‌مانده</th><th>کارها</th>
					</tr></thead>
					<tbody>
					<?php $i = 0; foreach ( $rows as $r ) : $i++;
						$left = pz_people_trash_days_left( $r->deleted_at ); ?>
						<tr>
							<td><?php echo esc_html( pz_sv_fa_num( $i ) ); ?></td>
							<td dir="ltr"><?php echo esc_html( $r->nid ); ?></td>
							<td><b><?php echo esc_html( $r->full_name ?: '—' ); ?></b></td>
							<td><?php echo esc_html( $r->deleted_by ?: '—' ); ?></td>
							<td><?php echo esc_html( function_exists( 'pz_fac_to_jalali' )
								? pz_fac_to_jalali( substr( (string) $r->deleted_at, 0, 10 ) )
								: $r->deleted_at ); ?></td>
							<td><?php echo esc_html( pz_sv_fa_num( $left ) ); ?> روز</td>
							<td class="pzh-car-acts">
								<a class="pz-hr-minibtn" href="<?php
									echo esc_url( wp_nonce_url(
										add_query_arg( [ 'view' => 'svc', 't' => 'trash',
											'pz_svc_res' => $r->id ], $url ),
										'pz_svc_res_' . $r->id ) ); ?>">♻️ برگرداندن</a>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/** زبانه‌ها در نمای سطل بازیافت */
function pz_hr_svc_tabs_trash() {
	$url = pz_hr_page_url();
	?>
	<div class="pzh-car-tabs">
		<a class="pzh-car-tab" href="<?php
			echo esc_url( add_query_arg( [ 'view' => 'svc', 't' => 'people' ], $url ) ); ?>">کارکنان
			<i><?php echo esc_html( pz_sv_fa_num( pz_people_counts()['all'] ) ); ?></i></a>
		<a class="pzh-car-tab on" href="<?php
			echo esc_url( add_query_arg( [ 'view' => 'svc', 't' => 'trash' ], $url ) ); ?>">♻️ سطل بازیافت
			<i><?php echo esc_html( pz_sv_fa_num( pz_people_trash_count() ) ); ?></i></a>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۹) 🔑 روشن/خاموش کردن دسترسی هر کارت — نسخه ۵.۸.۰
 * ═══════════════════════════════════════════════════ */

/* 🐛 ۵.۸.۰ — کاربر کارتابل یک کاربر وردپرس نیست؛ پس بدون nopriv
   درخواست ایجکس اصلاً به تابع نمی‌رسید و کلید ذخیره نمی‌شد.
   (همان الگوی سامانهٔ خودرو — امنیت با نشانه + بررسی نشستِ خودمان است.) */
add_action( 'wp_ajax_pz_acc_toggle',        'pz_hr_svc_toggle' );
add_action( 'wp_ajax_nopriv_pz_acc_toggle', 'pz_hr_svc_toggle' );

function pz_hr_svc_toggle() {

	$svc = isset( $_POST['svc'] ) ? sanitize_key( wp_unslash( $_POST['svc'] ) ) : '';
	$nid = isset( $_POST['nid'] ) ? preg_replace( '/\D/', '', wp_unslash( $_POST['nid'] ) ) : '';
	$on  = ! empty( $_POST['on'] );

	if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'pz_acc_' . $svc . '_' . $nid ) ) {
		wp_send_json_error( [ 'msg' => 'نشست شما منقضی شده. صفحه را تازه کنید.' ], 403 );
	}

	/* 🔒 همان دسترسی صفحه — نه بیشتر */
	if ( ! pz_hr_can_manage_svc_people() ) {
		wp_send_json_error( [ 'msg' => 'دسترسی ندارید.' ], 403 );
	}

	if ( ! function_exists( 'pz_acc_service' ) || ! pz_acc_service( $svc ) ) {
		wp_send_json_error( [ 'msg' => 'این کارت شناخته نشد.' ], 400 );
	}

	global $wpdb;
	if($svc==='loan' && function_exists('pz_lr_live') && function_exists('pz_lm_owner') && function_exists('pz_lr_exception') && pz_lr_live() && (!pz_lm_owner() || (!$on && pz_lr_exception($nid))))wp_send_json_error(['msg'=>'مجوز وام تغییر نکرد؛ فقط مدیر اصلی و بدون حذف سه استثنا مجاز است.'],403);

	if ( $on ) {
		$r = pz_acc_add( $svc, $nid );
		if ( ! $r['ok'] && $r['code'] !== 'dup' ) {
			wp_send_json_error( [ 'msg' => $r['msg'] ], 400 );
		}
		wp_send_json_success( [ 'state' => 1 ] );
	}

	$tb  = pz_acc_table( $svc );
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$tb} WHERE nid = %s", $nid ) );

	if ($row) { $removed=pz_acc_remove($svc,(int)$row->id);if($svc==='loan' && !$removed)wp_send_json_error(['msg'=>'ذخیرهٔ مجوز انجام نشد.'],400); }

	wp_send_json_success( [ 'state' => 0 ] );
}
