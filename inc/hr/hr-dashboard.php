<?php
/**
 * سامانه ارزیابی عملکرد — داشبورد مدیریتی در پنل کارکنان
 *
 * خواستهٔ کارفرما (نسخه ۳.۵.۰):
 *   «فقط برای خانم آبرونتن و مدیرعامل آقای یزدی در پنلشان
 *    نمایش داده شود، به صورت حرفه‌ای و خیلی تمیز و زیبا»
 *
 * جای نمایش: refahyar.example.ir/hr/?view=reports
 *
 * 🔐 دسترسی — فقط دو نقش:
 *   · 🛡 hr  (منابع انسانی) → کل سازمان به‌جز مدیرعامل
 *   · 👑 ceo (مدیرعامل)     → کل سازمان بدون استثنا
 *   بقیه حتی اگر نشانی را بدانند صفحهٔ «دسترسی ندارید» می‌بینند.
 *
 * ⚠️ فقط خواندن — توابع داده در hr-report-data.php هستند.
 *
 * @package RefahYar
 * @since   3.5.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/**
 * آیا کاربر فعلی داشبورد مدیریتی را می‌بیند؟
 *
 * @since 3.5.0
 */
function pz_hr_can_see_dashboard() {
	$me = pz_hr_current();
	if ( ! $me ) return false;
	return in_array( $me['role'] ?? '', [ 'hr', 'ceo' ], true );
}


/**
 * چهار دستهٔ تصمیم منابع انسانی — بند ۷ نامه
 *
 * از رابط کاربری جدا نگه داشته شده تا هم پیشخوان و هم
 * داشبورد از یک منطق استفاده کنند.
 *
 * @since 3.5.0
 * @param array $rows
 * @return array
 */
function pz_hr_hr_decisions( $rows ) {

	$g1 = function_exists( 'pz_hr_opt' ) ? (int) pz_hr_opt( 'grade_1' ) : 90;
	$g4 = function_exists( 'pz_hr_opt' ) ? (int) pz_hr_opt( 'grade_4' ) : 60;

	$cat = [
		'promo' => [
			'icon'  => 'trophy',
			'title' => 'نامزد ارتقا و تشویق',
			'desc'  => 'نمرهٔ ' . pz_sv_fa_num( $g1 ) . ' و بالاتر',
			'color' => '#2e9f8b',
			'list'  => [],
		],
		'succ' => [
			'icon'  => 'target',
			'title' => 'نامزد جانشین‌پروری',
			'desc'  => 'نمرهٔ بالا و پست سرپرستی یا کارشناسی',
			'color' => '#4a9fe0',
			'list'  => [],
		],
		'train' => [
			'icon'  => 'grad',
			'title' => 'نیازمند آموزش',
			'desc'  => 'نمرهٔ کمتر از ' . pz_sv_fa_num( $g4 ),
			'color' => '#e0685a',
			'list'  => [],
		],
		'gap' => [
			'icon'  => 'warn',
			'title' => 'اختلاف زیاد در خودارزیابی',
			'desc'  => 'بیش از ۲۰ نمره فاصله — نیازمند گفت‌وگو',
			'color' => '#d9a441',
			'list'  => [],
		],
	];

	/* ۳.۹۳.۰ — کلید هر دسته داخل خودش، برای ساختن پیوند «جزئیات» */
	foreach ( $cat as $k => $v ) $cat[ $k ]['key'] = $k;

	foreach ( $rows as $r ) {
		if ( $r['main'] === null ) continue;

		if ( $r['main'] >= $g1 ) {
			$cat['promo']['list'][] = $r;
			if ( $r['role'] === 'manager'
			  || mb_strpos( (string) $r['post'], 'کارشناس' ) !== false ) {
				$cat['succ']['list'][] = $r;
			}
		}

		if ( $r['main'] < $g4 ) {
			$cat['train']['list'][] = $r;
		}

		if ( $r['gap'] !== null && abs( $r['gap'] ) > 20 ) {
			$cat['gap']['list'][] = $r;
		}
	}

	return $cat;
}


/**
 * رسم داشبورد — در page-hr.php صدا زده می‌شود
 *
 * @since 3.5.0
 */
function pz_hr_render_dashboard() {

	if ( ! pz_hr_can_see_dashboard() ) {
		?>
		<div class="pz-hr-card reveal">
			<div class="pz-hr-icon"><?php echo pz_icon( 'denied' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<h2>دسترسی ندارید</h2>
			<p class="pz-hr-sub">
				گزارش‌های مدیریتی فقط برای واحد منابع انسانی و مدیرعامل است.
			</p>
			<a class="pz-hr-btn" href="<?php echo esc_url( pz_hr_page_url() ); ?>">
				بازگشت به کارتابل
			</a>
		</div>
		<?php
		return;
	}

	$me     = pz_hr_current();
	$period = pz_hr_active_period();

	if ( ! $period ) {
		/* 🐛 باگ ۴۵ — نسخه ۳.۲۰.۲ · مسدودکنندهٔ دوم
		 *
		 * قبلاً اینجا بی‌قید و شرط return می‌شد. یعنی اگر دوره‌ای
		 * باز نبود، فهرست «همهٔ کارکنان» هم دیده نمی‌شد — با اینکه
		 * آن فهرست هیچ ربطی به دوره ندارد.
		 *
		 * حالا اگر کاربر همان زبانه را خواسته باشد، نشانش می‌دهیم. */
		$want_all = ( isset( $_GET['t'] ) && sanitize_key( wp_unslash( $_GET['t'] ) ) === 'all' );

		if ( $want_all && function_exists( 'pz_hr_view_all_staff' ) ) {
			pz_hr_view_all_staff();
			return;
		}
		?>
		<div class="pz-hr-card reveal">
			<div class="pz-hr-icon"><?php echo pz_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<h2>دورهٔ ارزیابی باز نیست</h2>
			<p class="pz-hr-sub">وقتی دوره‌ای باز شود، گزارش‌ها اینجا ظاهر می‌شوند.</p>

			<?php /* راه میان‌بر — تا کاربر در بن‌بست نماند */ ?>
			<?php if ( function_exists( 'pz_hr_view_all_staff' )
			        && function_exists( 'pz_hr_opt' ) && pz_hr_opt( 'hr_show_all' ) ) : ?>
				<a class="pz-hr-btn" href="<?php echo esc_url( add_query_arg(
					[ 'view' => 'reports', 't' => 'all' ], pz_hr_page_url() ) ); ?>">
					<?php echo pz_icon( 'folder', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> دیدن فهرست همهٔ کارکنان</a>
			<?php endif; ?>
		</div>
		<?php
		return;
	}

	$pid   = (int) $period['id'];
	$tab   = isset( $_GET['t'] ) ? sanitize_key( wp_unslash( $_GET['t'] ) ) : 'sum';
	$unit  = isset( $_GET['u'] ) ? sanitize_text_field( wp_unslash( $_GET['u'] ) ) : '';
	$grade = isset( $_GET['g'] ) ? sanitize_text_field( wp_unslash( $_GET['g'] ) ) : '';

	$rows = pz_hr_report_rows( $pid, [ 'unit' => $unit, 'grade' => $grade ] );
	$sum  = pz_hr_report_summary( $rows );
	$base = pz_hr_page_url();

	$tabs = [
		/* 🔴 باگ ۴۸ — فقط نام آیکون، نه کد SVG */
		'sum'   => [ 'chart', 'خلاصه' ],
		'units' => [ 'building', 'واحدها' ],
		'staff' => [ 'users', 'افراد' ],
		'notes' => [ 'bulb', 'تحلیل' ],
	];

	/* 🔄 زبانهٔ پنجم — نسخه ۳.۲۰.۱
	   بخش «همهٔ کارکنان» از صفحهٔ اول به اینجا آمد.
	   خواستهٔ کارفرما: «صفحه اول شلوغ نشه»

	   فقط وقتی نشان داده می‌شود که تنظیم hr_show_all روشن
	   باشد — همان شرطی که در صفحهٔ اول هم بود. */
	if ( function_exists( 'pz_hr_view_all_staff' )
	     && function_exists( 'pz_hr_opt' ) && pz_hr_opt( 'hr_show_all' ) ) {
		$tabs['all'] = [ 'folder', 'همهٔ کارکنان' ];
	}
	?>

	<div class="pz-hr-card reveal pz-dash">

		<?php /* ───── سربرگ ───── */ ?>
		<div class="pz-dash-head">
			<div>
				<h2><?php echo pz_icon( 'chart', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> گزارش‌های مدیریتی</h2>
				<p class="pz-hr-sub">
					<?php echo esc_html( $period['title'] ); ?>
					<?php if ( ( $me['role'] ?? '' ) === 'ceo' ) : ?>
						<span class="pz-dash-role ceo"><?php echo pz_icon( 'crown', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> مدیرعامل</span>
					<?php else : ?>
						<span class="pz-dash-role hr"><?php echo pz_icon( 'shield', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> منابع انسانی</span>
					<?php endif; ?>
				</p>
			</div>
			<?php if ( function_exists( 'pz_print_btn_on' ) && pz_print_btn_on( 'hr_dash' ) ) : /* 🖨 ۳.۵۳.۰ */ ?>
				<a class="pz-hr-btn ghost pz-dash-print"
					href="#" onclick="window.print();return false"><?php echo pz_icon( 'print', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> پرینت</a>
			<?php endif; ?>
		</div>

		<?php /* ───── زبانه‌ها ───── */ ?>
		<div class="pz-dash-tabs">
			<?php foreach ( $tabs as $tk => $tv ) :
				$u   = add_query_arg( [ 'view' => 'reports', 't' => $tk ], $base );
				$cls = 'pz-dash-tab' . ( $tab === $tk ? ' on' : '' ); ?>
				<a href="<?php echo esc_url( $u ); ?>"
					class="<?php echo esc_attr( $cls ); ?>">
					<?php /* 🔴 باگ ۴۸ — آیکون از روی نام ساخته می‌شود */ ?>
					<span><?php echo pz_icon( $tv[0], 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php echo esc_html( $tv[1] ); ?>
				</a>
			<?php endforeach; ?>
		</div>

		<?php
		/* 🐛 باگ ۴۵ — نسخه ۳.۲۰.۲
		 *
		 * چه بود؟ شرط « ! $sum['rated'] » کل محتوای همهٔ زبانه‌ها را
		 * با پیام «هنوز ارزیابی‌ای ثبت نشده» جایگزین می‌کرد. پس
		 * زبانهٔ «🗂 همهٔ کارکنان» هرگز رسم نمی‌شد.
		 *
		 * چرا غلط بود؟ فهرست کارکنان هیچ ربطی به ارزیابی ندارد —
		 * ۱۳۵ نفر در جدول هستند چه نمره داده باشند چه نداده باشند.
		 * پیام خالی فقط برای زبانه‌های آماری معنی دارد.
		 *
		 * حالا: زبانهٔ «همهٔ کارکنان» همیشه رسم می‌شود؛ پیام خالی
		 * فقط برای چهار زبانهٔ آماری (خلاصه · واحدها · افراد · تحلیل).
		 */
		$is_staff_list = ( $tab === 'all' && function_exists( 'pz_hr_view_all_staff' ) );
		?>

		<?php if ( $is_staff_list ) : ?>

			<?php /* فهرست کارکنان — مستقل از وضعیت ارزیابی */ ?>
			<?php pz_hr_view_all_staff(); ?>

		<?php elseif ( ! $sum['rated'] ) : ?>
			<div class="pz-dash-empty">
				<div class="pz-dash-empty-icon"><?php echo pz_icon( 'inbox', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<b>هنوز ارزیابی‌ای ثبت نشده</b>
				<span>به‌محض اینکه کارکنان و سرپرست‌ها نمره بدهند،
				      گزارش‌ها اینجا ظاهر می‌شوند.</span>

				<?php /* راه میان‌بر — نسخه ۳.۲۰.۲
				        وقتی آمار خالی است، کاربر نباید بن‌بست ببیند. */ ?>
				<?php if ( function_exists( 'pz_hr_view_all_staff' )
				        && function_exists( 'pz_hr_opt' ) && pz_hr_opt( 'hr_show_all' ) ) : ?>
					<?php /* ⚠️ view=reports لازم است، وگرنه به کارتابل برمی‌گردد */ ?>
					<a class="pz-dash-empty-go" href="<?php echo esc_url( add_query_arg(
						[ 'view' => 'reports', 't' => 'all' ], $base ) ); ?>">
						<?php echo pz_icon( 'folder', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> دیدن فهرست همهٔ کارکنان</a>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<?php
			if ( $tab === 'units' )     pz_hr_dash_units( $rows, $sum );
			elseif ( $tab === 'staff' ) pz_hr_dash_staff( $rows, $unit, $grade, $base );
			elseif ( $tab === 'notes' ) pz_hr_dash_notes( $pid );
			/* 🎓 ۳.۹۳.۰ — فهرست کامل یک دستهٔ تصمیم منابع انسانی */
			elseif ( $tab === 'dec' )   pz_hr_dash_decision( $rows );
			else                        pz_hr_dash_sum( $rows, $sum );
			?>
		<?php endif; ?>

	</div>
	<?php
}


/* ───────── زبانه ۱ — خلاصه ───────── */
function pz_hr_dash_sum( $rows, $sum ) {

	$grades = pz_hr_grades();
	$pct    = function ( $n, $t ) { return $t > 0 ? round( $n / $t * 100 ) : 0; };

	/* حلقهٔ درصد — محیط دایره ۳۲۶ است (شعاع ۵۲) */
	$done_pct = $pct( $sum['rated'], $sum['total'] );
	$dash     = round( 326 * $done_pct / 100 );
	$g_avg    = pz_hr_grade( $sum['avg'] );
	?>

	<?php /* ── کارت‌های آمار ── */ ?>
	<div class="pz-dash-kpi">

		<div class="pz-dash-ring">
			<svg viewBox="0 0 120 120" aria-hidden="true">
				<circle cx="60" cy="60" r="52" class="ring-bg"/>
				<circle cx="60" cy="60" r="52" class="ring-fg"
					stroke-dasharray="<?php echo esc_attr( $dash ); ?> 326"/>
			</svg>
			<div class="pz-dash-ring-txt">
				<b><?php echo esc_html( pz_sv_fa_num( $done_pct ) ); ?><i>٪</i></b>
				<span>پیشرفت</span>
			</div>
		</div>

		<div class="pz-dash-stats">
			<div class="pz-dash-stat">
				<b><?php echo esc_html( pz_sv_fa_num( $sum['total'] ) ); ?></b>
				<span>کل کارکنان</span>
			</div>
			<div class="pz-dash-stat">
				<b class="ok"><?php echo esc_html( pz_sv_fa_num( $sum['rated'] ) ); ?></b>
				<span>ارزیابی‌شده</span>
			</div>
			<div class="pz-dash-stat">
				<b style="color:<?php echo esc_attr( $g_avg['color'] ); ?>">
					<?php echo esc_html( pz_sv_fa_num( $sum['avg'] ) ); ?></b>
				<span>میانگین سازمان</span>
			</div>
			<div class="pz-dash-stat">
				<b class="hi"><?php echo esc_html(
					$sum['max'] !== null ? pz_sv_fa_num( $sum['max'] ) : '—' ); ?></b>
				<span>بالاترین</span>
			</div>
			<div class="pz-dash-stat">
				<b class="lo"><?php echo esc_html(
					$sum['min'] !== null ? pz_sv_fa_num( $sum['min'] ) : '—' ); ?></b>
				<span>پایین‌ترین</span>
			</div>
			<div class="pz-dash-stat">
				<b class="wait"><?php echo esc_html( pz_sv_fa_num( $sum['pending'] ) ); ?></b>
				<span>منتظر تأیید</span>
			</div>
		</div>
	</div>

	<?php /* ── توزیع سطوح ── */ ?>
	<div class="pz-dash-sec">
		<h3><?php echo pz_icon( 'target', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> توزیع سطوح عملکرد</h3>
		<div class="pz-dash-dist">
			<?php foreach ( $grades as $g ) :
				$n = $sum['grades'][ $g['label'] ] ?? 0;
				$p = $pct( $n, $sum['rated'] ); ?>
				<div class="pz-dash-drow">
					<div class="pz-dash-dlbl">
						<i style="background:<?php echo esc_attr( $g['color'] ); ?>"></i>
						<?php echo esc_html( $g['label'] ); ?>
					</div>
					<div class="pz-dash-dbar">
						<span style="width:<?php echo esc_attr( $p ); ?>%;
							background:<?php echo esc_attr( $g['color'] ); ?>"></span>
					</div>
					<div class="pz-dash-dnum">
						<b><?php echo esc_html( pz_sv_fa_num( $n ) ); ?></b>
						<em><?php echo esc_html( pz_sv_fa_num( $p ) ); ?>٪</em>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>

	<?php /* ── بند ۷ — تصمیم‌های منابع انسانی ── */ ?>
	<div class="pz-dash-sec">
		<h3><?php echo pz_icon( 'grad', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> پیشنهاد برای تصمیم‌های منابع انسانی</h3>
		<p class="pz-dash-note">
			بر اساس نمرهٔ ارزیابی سرپرست — فقط پیشنهاد است، تصمیم نهایی با مدیریت
		</p>

		<div class="pz-dash-cards">
			<?php foreach ( pz_hr_hr_decisions( $rows ) as $c ) : ?>
				<div class="pz-dash-dcard" style="--c:<?php echo esc_attr( $c['color'] ); ?>">
					<div class="pz-dash-dcard-h">
						<?php /* 🔴 باگ ۴۸ — آیکون از روی *نام* ساخته می‌شود */ ?>
						<span class="ic"><?php echo pz_icon( $c['icon'], 22 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<div>
							<b><?php echo esc_html( $c['title'] ); ?></b>
							<em><?php echo esc_html( $c['desc'] ); ?></em>
						</div>
						<u><?php echo esc_html( pz_sv_fa_num( count( $c['list'] ) ) ); ?></u>
					</div>

					<?php /* 🔄 ۳.۹۳.۰ — خواستهٔ کارفرما:
					        «الان ۱۰۰ نفر قابل ارتقا باشن، اینجا نمایش بده خیلی بد
					         میشه؛ باید همه رو ببریم تو جزئیات که خراب نشه.
					         اینجا نمایش نده، فقط تعداد نشون بده.»
					        پس نام‌ها از کارت برداشته شد و جایش یک دکمه آمد. */ ?>
					<?php if ( $c['list'] ) : ?>
						<div class="pz-dash-dfoot">
							<span class="pz-dash-dsum"><?php
								echo esc_html( pz_sv_fa_num( count( $c['list'] ) ) ); ?> نفر</span>
							<a class="pz-hr-minibtn sm" href="<?php echo esc_url( add_query_arg( [
								'view' => 'reports', 't' => 'dec', 'c' => $c['key'],
							], pz_hr_page_url() ) ); ?>">جزئیات</a>
						</div>
					<?php else : ?>
						<div class="pz-dash-none">کسی در این دسته نیست</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}


/* ───────── 🎓 نسخه ۳.۹۳.۰ — جزئیات یک دستهٔ تصمیم ─────────
 *
 * خواستهٔ کارفرما: «همه رو ببریم تو جزئیات که خراب نشه».
 *
 * کارت‌های خلاصه فقط عدد نشان می‌دهند؛ فهرست کاملِ هر دسته
 * اینجا می‌آید، با نمره و دکمهٔ «مشاهده» برای هر نفر.
 */
function pz_hr_dash_decision( $rows ) {

	// phpcs:ignore WordPress.Security.NonceVerification
	$key = isset( $_GET['c'] ) ? sanitize_key( wp_unslash( $_GET['c'] ) ) : 'promo';
	$all = pz_hr_hr_decisions( $rows );

	if ( ! isset( $all[ $key ] ) ) $key = 'promo';
	$c    = $all[ $key ];
	$base = pz_hr_page_url();
	?>

	<div class="pz-dash-sec">

		<?php /* نوار انتخاب دسته — جابه‌جایی بدون برگشت */ ?>
		<div class="pz-dash-decbar">
			<?php foreach ( $all as $k => $x ) : ?>
				<?php $pz_cls = 'pz-hr-minibtn sm' . ( $k === $key ? ' on' : '' ); ?>
				<a class="<?php echo esc_attr( $pz_cls ); ?>"
				   href="<?php echo esc_url( add_query_arg(
					[ 'view' => 'reports', 't' => 'dec', 'c' => $k ], $base ) ); ?>">
					<?php echo esc_html( $x['title'] ); ?>
					<b>(<?php echo esc_html( pz_sv_fa_num( count( $x['list'] ) ) ); ?>)</b>
				</a>
			<?php endforeach; ?>
		</div>

		<h3 style="--c:<?php echo esc_attr( $c['color'] ); ?>">
			<?php echo pz_icon( $c['icon'], 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( $c['title'] ); ?>
			<span class="pz-dash-cnt"><?php
				echo esc_html( pz_sv_fa_num( count( $c['list'] ) ) ); ?></span>
		</h3>
		<p class="pz-dash-note"><?php echo esc_html( $c['desc'] ); ?></p>

		<?php if ( ! $c['list'] ) : ?>
			<div class="pz-dash-none">کسی در این دسته نیست.</div>
		<?php else : ?>
			<div class="pz-hr-rv-tw">
			<table class="pz-hr-rv-table">
				<thead><tr>
					<th style="width:40px">#</th>
					<th>نام و نام خانوادگی</th>
					<th>پست سازمانی</th>
					<th>واحد</th>
					<th style="width:80px">نمره</th>
					<th style="width:90px">کارها</th>
				</tr></thead>
				<tbody>
				<?php $i = 0; foreach ( $c['list'] as $p ) : $i++; ?>
					<tr>
						<td><?php echo esc_html( pz_sv_fa_num( $i ) ); ?></td>
						<td><b><?php echo esc_html( $p['name'] ); ?></b></td>
						<td><?php echo esc_html( $p['post'] ?? '' ); ?></td>
						<td><?php echo esc_html( $p['unit'] ?? '' ); ?></td>
						<td><b style="color:<?php echo esc_attr( $c['color'] ); ?>"><?php
							echo esc_html( pz_sv_fa_num( $p['main'] ) ); ?>٪</b></td>
						<td><?php if ( function_exists( 'pz_hr_can_see_result' )
							&& ! empty( $p['nid'] ) && pz_hr_can_see_result( $p['nid'] ) ) : ?>
							<a class="pz-hr-minibtn sm" href="<?php echo esc_url( add_query_arg(
								[ 'result' => $p['nid'],
								  'back'   => function_exists( 'pz_hr_here_query' )
								              ? rawurlencode( pz_hr_here_query() ) : '' ], $base ) ); ?>">مشاهده</a>
						<?php else : ?><span class="pz-hr-dim">—</span><?php endif; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
		<?php endif; ?>
	</div>
	<?php
}


/* ───────── زبانه ۲ — واحدها ───────── */
function pz_hr_dash_units( $rows, $sum ) {

	$units = pz_hr_report_units( $rows );
	$rank  = 0;
	?>
	<div class="pz-dash-sec">
		<h3><?php echo pz_icon( 'building', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> رتبه‌بندی واحدها</h3>
		<p class="pz-dash-note">
			میانگین نمرهٔ هر واحد · میانگین کل سازمان:
			<b><?php echo esc_html( pz_sv_fa_num( $sum['avg'] ) ); ?></b>
		</p>

		<div class="pz-dash-units">
			<?php foreach ( $units as $u ) :
				if ( ! $u['rated'] ) continue;
				$rank++;
				$g     = pz_hr_grade( $u['avg'] );
				$above = $sum['avg'] && $u['avg'] >= $sum['avg'];
				?>
				<div class="pz-dash-unit">
					<?php /* سه رتبهٔ اول مدال طلا، نقره، برنز می‌گیرند */
					$rank_cls = 'pz-dash-rank';
					if ( $rank === 1 )      $rank_cls .= ' top1';
					elseif ( $rank === 2 )  $rank_cls .= ' top2';
					elseif ( $rank === 3 )  $rank_cls .= ' top3';
					?>
					<div class="<?php echo esc_attr( $rank_cls ); ?>">
						<?php echo esc_html( pz_sv_fa_num( $rank ) ); ?>
					</div>

					<div class="pz-dash-uinfo">
						<b><?php echo esc_html( $u['unit'] ); ?></b>
						<em><?php echo esc_html( pz_sv_fa_num( $u['rated'] ) ); ?> از
						    <?php echo esc_html( pz_sv_fa_num( $u['total'] ) ); ?> نفر</em>
					</div>

					<div class="pz-dash-ubar">
						<span style="width:<?php echo esc_attr( min( 100, $u['avg'] ) ); ?>%;
							background:<?php echo esc_attr( $g['color'] ); ?>"></span>
					</div>

					<div class="pz-dash-uscore" style="color:<?php
						echo esc_attr( $g['color'] ); ?>">
						<b><?php echo esc_html( pz_sv_fa_num( $u['avg'] ) ); ?></b>
						<em><?php echo esc_html( $g['label'] ); ?>
							<?php echo $above ? '▲' : '▼'; ?></em>
					</div>
				</div>

				<div class="pz-dash-udetail">
					<span class="up">⬆ <?php echo esc_html( $u['top'] ); ?>
						(<?php echo esc_html( pz_sv_fa_num( $u['max'] ) ); ?>)</span>
					<span class="dn">⬇ <?php echo esc_html( $u['low'] ); ?>
						(<?php echo esc_html( pz_sv_fa_num( $u['min'] ) ); ?>)</span>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}


/* ───────── زبانه ۳ — افراد ───────── */
function pz_hr_dash_staff( $rows, $unit, $grade, $base ) {

	$units  = pz_hr_visible_units();
	$grades = pz_hr_grades();
	?>
	<div class="pz-dash-sec">
		<h3><?php echo pz_icon( 'users', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> فهرست افراد
			<span class="pz-dash-cnt"><?php
				echo esc_html( pz_sv_fa_num( count( $rows ) ) ); ?> نفر</span>
		</h3>

		<form method="get" class="pz-dash-filter">
			<input type="hidden" name="page_id"
				value="<?php echo esc_attr( get_queried_object_id() ); ?>">
			<input type="hidden" name="view" value="reports">
			<input type="hidden" name="t"    value="staff">

			<select name="u">
				<option value="">— همهٔ واحدها —</option>
				<?php foreach ( $units as $x ) : ?>
					<option value="<?php echo esc_attr( $x ); ?>"
						<?php selected( $unit, $x ); ?>><?php echo esc_html( $x ); ?></option>
				<?php endforeach; ?>
			</select>

			<select name="g">
				<option value="">— همهٔ سطوح —</option>
				<?php foreach ( $grades as $x ) : ?>
					<option value="<?php echo esc_attr( $x['label'] ); ?>"
						<?php selected( $grade, $x['label'] ); ?>>
						<?php echo esc_html( $x['label'] ); ?></option>
				<?php endforeach; ?>
			</select>

			<button class="pz-hr-btn ghost">اعمال</button>
			<?php if ( $unit || $grade ) : ?>
				<a class="pz-hr-btn ghost" href="<?php
					echo esc_url( add_query_arg(
						[ 'view' => 'reports', 't' => 'staff' ], $base ) );
				?>">پاک کردن</a>
			<?php endif; ?>
		</form>

		<div class="pz-dash-people">
			<?php if ( ! $rows ) : ?>
				<div class="pz-dash-none">کسی با این فیلتر پیدا نشد.</div>
			<?php endif; ?>

			<?php foreach ( $rows as $r ) : ?>
				<div class="pz-dash-person">
					<div class="pz-dash-pinfo">
						<b><?php echo esc_html( $r['name'] ); ?></b>
						<em><?php echo esc_html( $r['post'] ); ?>
							<?php if ( $r['unit'] ) : ?>
								· <?php echo esc_html( $r['unit'] ); ?>
							<?php endif; ?>
						</em>
					</div>

					<div class="pz-dash-pscores">
						<div class="pz-dash-ps">
							<em>سرپرست</em>
							<b><?php echo esc_html( $r['mgr_pct'] !== null
								? pz_sv_fa_num( $r['mgr_pct'] ) : '—' ); ?></b>
						</div>
						<div class="pz-dash-ps">
							<em>خودارزیابی</em>
							<b class="dim"><?php echo esc_html( $r['self_pct'] !== null
								? pz_sv_fa_num( $r['self_pct'] ) : '—' ); ?></b>
						</div>
						<?php if ( $r['gap'] !== null ) : ?>
							<div class="pz-dash-ps">
								<em>اختلاف</em>
								<b class="<?php echo abs( $r['gap'] ) > 20 ? 'warn' : 'dim'; ?>">
									<?php echo esc_html( ( $r['gap'] > 0 ? '+' : '' )
										. pz_sv_fa_num( $r['gap'] ) ); ?>
								</b>
							</div>
						<?php endif; ?>
					</div>

					<?php if ( $r['grade'] ) : ?>
						<span class="pz-dash-badge" style="--c:<?php
							echo esc_attr( $r['grade']['color'] ); ?>">
							<?php echo esc_html( $r['grade']['label'] ); ?>
						</span>
					<?php else : ?>
						<span class="pz-dash-badge dim">ثبت نشده</span>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<p class="pz-dash-note">
			<b>اختلاف</b> = خودارزیابی منهای نمرهٔ سرپرست.
			عدد مثبت بزرگ یعنی کارمند خودش را بالاتر دیده.
		</p>
	</div>
	<?php
}


/* ───────── زبانه ۴ — تحلیل متنی ───────── */
function pz_hr_dash_notes( $pid ) {

	/* 🔄 نسخه ۳.۹۲.۰ — یک کارت برای هر نفر، نه چهار فهرست جدا
	 *
	 * خواستهٔ کارفرما:
	 *   «اینو برای هر نفر بیار؛ مثلاً کارت برای هر کارکنان بزار،
	 *    بعد بقلش دکمه مشاهده داشته باشه. اینجوری بهتره و شلوغ نمیشه.»
	 *
	 * پیش از این، چهار بلوک جدا بود و نام یک نفر تا چهار بار تکرار
	 * می‌شد. حالا همان چهار پرس‌وجو گرفته می‌شود ولی نتیجه بر اساس
	 * کد ملی در هم ادغام می‌شود → هر کارمند یک کارت.
	 *
	 * 🔒 دسترسی و فیلترها دست‌نخورده‌اند، چون دقیقاً از همان
	 * pz_hr_report_notes() استفاده می‌شود (scope + پنهان‌سازی مدیرعامل).
	 */
	$blocks = [
		/* field · kind · icon · برچسب کوتاه · رنگ */
		[ 'strengths',    'manager', 'strong', 'نقاط قوت (سرپرست)',    '#2e9f8b' ],
		[ 'improvements', 'manager', 'trend',  'زمینهٔ بهبود (سرپرست)', '#d9a441' ],
		[ 'strengths',    'self',    'hand',   'نقاط قوت (خودش)',      '#4a9fe0' ],
		[ 'suggestion',   'self',    'bulb',   'پیشنهاد (خودش)',       '#9b7ede' ],
	];

	$people = [];
	$total  = 0;

	foreach ( $blocks as $b ) {
		list( $key, $kind, $icon, $label, $color ) = $b;

		foreach ( pz_hr_report_notes( $pid, $key, $kind ) as $n ) {

			$nid = (string) $n['nid'];

			if ( ! isset( $people[ $nid ] ) ) {
				$people[ $nid ] = [
					'nid'   => $nid,
					'name'  => $n['name'],
					'unit'  => $n['unit'],
					'post'  => $n['post'],
					'pct'   => (float) $n['pct'],
					'items' => [],
				];
			}

			/* درصدِ ملاک = ارزیابی سرپرست، اگر بود */
			if ( $kind === 'manager' ) $people[ $nid ]['pct'] = (float) $n['pct'];

			$people[ $nid ]['items'][] = [
				'icon'  => $icon,
				'label' => $label,
				'color' => $color,
				'txt'   => $n['txt'],
			];
			$total++;
		}
	}

	/* پرنوشته‌ترین‌ها اول */
	uasort( $people, function ( $a, $b ) {
		$c = count( $b['items'] ) <=> count( $a['items'] );
		return $c !== 0 ? $c : ( $b['pct'] <=> $a['pct'] );
	} );
	?>

	<?php /* 🔴 باگ ۴۸ — آیکون از روی نام ساخته می‌شود، عنوان esc_html
	        (همان الگوی امنیتی بقیهٔ بخش‌ها؛ آزمون‌های ۳.۲۶.۰ و ۳.۲۷.۰
	        دقیقاً همین الگو را می‌پایند). */ ?>
	<?php $icon = 'doc'; $title = 'آنچه نوشته شده — به تفکیک هر نفر'; ?>
	<div class="pz-dash-sec pz-dash-notes">
		<h3><?php echo pz_icon( $icon, 17 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( $title ); ?>
			<span class="pz-dash-cnt"><?php
				echo esc_html( pz_sv_fa_num( count( $people ) ) ); ?></span>
		</h3>

		<?php if ( ! $people ) : ?>
			<div class="pz-dash-none">هنوز چیزی نوشته نشده.</div>
		<?php else : ?>

			<div class="pz-dash-pcards">
				<?php foreach ( array_slice( $people, 0, 60, true ) as $p ) : ?>
					<div class="pz-dash-pcard">

						<div class="pz-dash-pc-head">
							<div class="pz-dash-pc-who">
								<b><?php echo esc_html( $p['name'] ); ?></b>
								<small><?php
									echo esc_html( trim( $p['post']
										. ( $p['unit'] ? ' · ' . $p['unit'] : '' ), ' ·' ) );
								?></small>
							</div>

							<div class="pz-dash-pc-act">
								<span class="pz-dash-pc-pct"><?php
									echo esc_html( pz_sv_fa_num( round( $p['pct'] ) ) ); ?>٪</span>

								<?php /* 👁 دکمهٔ مشاهدهٔ کارنامهٔ کامل */ ?>
								<?php if ( function_exists( 'pz_hr_can_see_result' )
									&& pz_hr_can_see_result( $p['nid'] ) ) : ?>
									<a class="pz-hr-minibtn sm" href="<?php echo esc_url( add_query_arg(
										[ 'result' => $p['nid'],
										  'back'   => function_exists( 'pz_hr_here_query' )
										              ? rawurlencode( pz_hr_here_query() ) : '' ],
										pz_hr_page_url() ) ); ?>">مشاهده</a>
								<?php endif; ?>
							</div>
						</div>

						<div class="pz-dash-pc-body">
							<?php foreach ( $p['items'] as $it ) : ?>
								<div class="pz-dash-pc-item" style="--c:<?php
									echo esc_attr( $it['color'] ); ?>">
									<span><?php echo pz_icon( $it['icon'], 13 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
										<?php echo esc_html( $it['label'] ); ?></span>
									<p><?php echo esc_html( $it['txt'] ); ?></p>
								</div>
							<?php endforeach; ?>
						</div>

					</div>
				<?php endforeach; ?>
			</div>

			<?php if ( count( $people ) > 60 ) : ?>
				<p class="pz-dash-note">
					۶۰ نفر اول نمایش داده شد — بقیه در خروجی اکسل پیشخوان.
				</p>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  📞 کارت پشتیبانی — نسخه ۳.۷.۰
 *
 *  خواستهٔ کارفرما:
 *    «در صفحهٔ ورود جایی که معلوم باشد ولی بد نباشد،
 *     جای قشنگ و ظاهر زیبا داشته باشد — رسمی و قشنگ»
 *
 *  در سه جا دیده می‌شود: ورود · کارتابل · فرم ارزیابی
 *  همهٔ متن‌ها از تنظیمات می‌آیند و قابل تغییرند.
 * ═══════════════════════════════════════════════════ */

/**
 * تبدیل رقم فارسی به انگلیسی — برای لینک tel:
 *
 * @since 3.7.0
 * @param string $s
 * @return string
 */
function pz_hr_en_digits( $s ) {
	$fa = [ '۰','۱','۲','۳','۴','۵','۶','۷','۸','۹' ];
	$ar = [ '٠','١','٢','٣','٤','٥','٦','٧','٨','٩' ];
	$en = [ '0','1','2','3','4','5','6','7','8','9' ];

	$s = str_replace( $fa, $en, (string) $s );
	$s = str_replace( $ar, $en, $s );

	return preg_replace( '/[^0-9+]/', '', $s );
}


/**
 * رسم کارت پشتیبانی
 *
 * @since 3.7.0
 */
function pz_hr_support_card() {

	if ( ! function_exists( 'pz_hr_opt' ) ) return;
	if ( ! pz_hr_opt( 'support_show' ) )     return;

	$unit  = trim( (string) pz_hr_opt( 'support_unit' ) );
	$phone = trim( (string) pz_hr_opt( 'support_phone' ) );
	$ext   = trim( (string) pz_hr_opt( 'support_ext' ) );
	$hours = trim( (string) pz_hr_opt( 'support_hours' ) );

	/* اگر شماره‌ای نیست، کارت بی‌معنی است */
	if ( $phone === '' && $ext === '' ) return;

	/* لینک tel: — رقم انگلیسی لازم است */
	$tel = pz_hr_en_digits( $phone );
	if ( $ext !== '' ) {
		$tel .= ',' . pz_hr_en_digits( $ext );   /* کاما = مکث در شماره‌گیری */
	}
	?>
	<div class="pz-hr-support reveal">
		<div class="pz-hr-sup-ic" aria-hidden="true">
			<svg viewBox="0 0 24 24" width="22" height="22">
				<path fill="currentColor" d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2
					1.2.4 2.4.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1-9.4 0-17-7.6-17-17
					0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.4 0 .8-.2 1l-2.3 2.2z"/>
			</svg>
		</div>

		<div class="pz-hr-sup-tx">
			<b>پشتیبانی سامانه</b>
			<?php if ( $unit !== '' ) : ?>
				<em><?php echo esc_html( $unit ); ?></em>
			<?php endif; ?>
			<?php if ( $hours !== '' ) : ?>
				<span class="pz-hr-sup-hr"><?php echo pz_icon( 'clock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( $hours ); ?></span>
			<?php endif; ?>
		</div>

		<a class="pz-hr-sup-num" href="tel:<?php echo esc_attr( $tel ); ?>">
			<?php if ( $ext !== '' ) : ?>
				<u>داخلی</u>
				<b><?php echo esc_html( $ext ); ?></b>
			<?php endif; ?>
			<?php if ( $phone !== '' ) : ?>
				<i dir="ltr"><?php echo esc_html( $phone ); ?></i>
			<?php endif; ?>
		</a>
	</div>
	<?php
}
