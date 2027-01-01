<?php
/**
 * 🚗 سامانه خودرو — صفحهٔ کاربر
 *
 * نسخه ۳.۱۵.۰ — بازنویسی کامل با قالب سایت
 *
 * خواستهٔ کارفرما:
 *   «تمش و محیطش مثل قبل نیست · هدر و فوتر سایت هم ثابت
 *    باشه و بشه دید · کادر پروفایل مثل hr داشته باشه ·
 *    فونت این هم خیلی بهتره»
 *
 * پس به‌جای HTML مستقل، از get_header و get_footer قالب
 * استفاده می‌کنیم — دقیقاً مثل page-hr.php.
 *
 * @package RefahYar
 * @since   3.14.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ═══════════════════════════════════════════════════
 *  ۱) ثبت نشانی صفحه
 * ═══════════════════════════════════════════════════ */

add_action( 'init', function () {
	$slug = trim( (string) pz_car_opt( 'slug', 'panel' ), '/' );
	if ( $slug === '' ) $slug = 'panel';

	add_rewrite_rule( '^' . $slug . '/?$', 'index.php?pz_car=1', 'top' );
} );

add_filter( 'query_vars', function ( $v ) {
	$v[] = 'pz_car';
	return $v;
} );

add_action( 'after_switch_theme', function () {
	flush_rewrite_rules();
} );

/**
 * صفحهٔ ما را با قالب خودمان نشان بده
 *
 * ⚠️ به‌جای exit کردن، از template_include استفاده می‌کنیم
 * تا هدر و فوتر و استایل سایت کامل لود شوند.
 */
add_filter( 'template_include', function ( $tpl ) {

	if ( ! get_query_var( 'pz_car' ) ) return $tpl;
	if ( ! empty( $_GET['pz_car_file'] ) ) return $tpl;   /* نمایش فایل جداست */

	$file = PZ_DIR . '/page-car.php';
	return file_exists( $file ) ? $file : $tpl;
}, 99 );

/* عنوان و noindex */
add_filter( 'document_title_parts', function ( $p ) {
	if ( get_query_var( 'pz_car' ) ) {
		$p['title'] = pz_car_opt( 'title', 'سامانه خدمات کارکنان سازمان' );
	}
	return $p;
} );

add_action( 'wp_head', function () {
	if ( get_query_var( 'pz_car' ) ) {
		echo '<meta name="robots" content="noindex, nofollow">' . "\n";

		/* 🔖 نسخه ۳.۴۰.۰ — نشانگر نسخه
		   وقتی کارفرما می‌گوید «هنوز درست نشده»، اولین سؤال این است:
		   «کدام نسخه روی سایت اجرا می‌شود؟» این خط جواب را در خودِ
		   صفحه می‌گذارد. با Ctrl+U (نمایش کد صفحه) دیده می‌شود و
		   برای بازدیدکننده نامرئی است. */
		/* 🚫 ۳.۹۹.۰ — فقط برای مدیر وردپرس (خواستهٔ کارفرما) */
		if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) {
			echo '<meta name="pz-theme-version" content="' . esc_attr( PZ_VERSION ) . '">' . "\n";
		}
	}
}, 1 );

/* استایل و داده فقط در همین صفحه */
add_action( 'wp_enqueue_scripts', function () {

	if ( ! get_query_var( 'pz_car' ) ) return;

	wp_add_inline_style( 'pz-main', pz_car_css() );

	/* نسخه ۳.۴۴.۰ — نام و کد ملی برای سربرگ برگهٔ چاپ
	   (اطلاعات خودِ همان کاربر است و فقط برای خودش چاپ می‌شود) */
	$me = ( function_exists( 'pz_car_is_logged_in' ) && pz_car_is_logged_in() )
		? pz_car_reg() : null;

	wp_register_script( 'pz-car', '', [], PZ_VERSION, true );
	wp_enqueue_script( 'pz-car' );

	wp_add_inline_script( 'pz-car', 'window.PZC=' . wp_json_encode( [
		'ajax'    => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'pz_car' ),
		/* 🔒 ۳.۸۶.۰ — حالت فقط‌مشاهده (ثبت‌نام خودرو بسته است) */
		'ro'      => ( function_exists( 'pz_car_reg_open' ) && ! pz_car_reg_open() ) ? 1 : 0,
		'home'    => pz_car_page_url(),
		'regions' => pz_car_regions(),
		/* نسخه ۳.۴۱.۰ — باگ ۵۷: مرورگر باید بداند کد چند رقم است */
		'codelen' => function_exists( 'pz_car_code_len' ) ? pz_car_code_len() : 5,
		/* نسخه ۳.۴۴.۰ — سربرگ برگهٔ چاپ */
		'site'    => get_bloginfo( 'name' ),
		'title'   => pz_car_opt( 'title', 'سامانه خدمات کارکنان سازمان' ),
		/* 🗂 ۶.۱۸.۷.۳۲ — نشانیِ خواندنِ شهرستان‌های یک استان، برای وقتی که
		   نقشهٔ بالا نرسیده یا ناقص است. فهرست همیشه از سرور می‌آید. */
		'countiesUrl' => esc_url_raw( add_query_arg( 'pz_counties', '__PZU__', pz_car_page_url() ) ),
		'who'     => $me ? trim( $me->first_name . ' ' . $me->last_name ) : '',
		'nid'     => $me ? pz_car_fa_num( $me->nid ) : '',
		'wait'    => function_exists( 'pz_car_resend_wait' ) ? pz_car_resend_wait() : 120,
	] ) . ';', 'before' );

	/* 6.18.7.21 — ابزارِ اندازه‌گیری برای مدیر (خواستهٔ کارفرما: «همهٔ کادرها یک اندازه»).
	   نصبِ دستی چیزی لازم نیست: با حسابِ مدیر، پارامتر ?pzruler=1 را به نشانی صفحه اضافه کن؛
	   یک جدولِ کوچک بالا/پایینِ صفحه اعدادِ واقعیِ هر کادر و فاصله‌ها را نشان می‌دهد. */
	wp_add_inline_script(
		'pz-car',
		"(function(){try{if(!/[?&]pzruler=1/.test(location.search))return;"
		. "var A=function(s,r){return Array.prototype.slice.call((r||document).querySelectorAll(s));};"
		. "var ctl='.pzc-sel-btn,input:not([type=hidden]):not([type=checkbox]):not([type=radio]),select:not([hidden]),textarea:not([hidden])';"
		. "var rows=[],bad=0,seen={};"
		. "A('.pzc-wrap '+ctl+',.pz-hr-wrap '+ctl).forEach(function(f){"
		. "if(seen[(f.id||'')+f.className+f.tagName])return;seen[(f.id||'')+f.className+f.tagName]=1;"
		. "var r=f.getBoundingClientRect();if(r.height<5)return;"
		. "var cs=getComputedStyle(f);var lab=f.closest('label'),t=(lab?lab.textContent:(f.id||'')).trim().replace(/\\s+/g,' ').slice(0,22);"
		. "rows.push({y:Math.round(r.top),t:t,v:[Math.round(r.left),Math.round(r.width),Math.round(r.height),cs.fontSize,cs.borderTopWidth].join(' | '),w:Math.round(r.width),h:Math.round(r.height),f:cs.fontSize,b:cs.borderTopWidth});});"
		. "var by={};rows.forEach(function(x){var k=Math.round(x.y/6);(by[k]=by[k]||[]).push(x);});"
		. "var out=['# | label | left | width | height | font | border','---'];var i=0,n=0;"
		. "Object.keys(by).forEach(function(k){var g=by[k];if(g.length<2)return;"
		. "var hw=g.map(function(x){return x.w;}),hh=g.map(function(x){return x.h;}),hf=g.map(function(x){return x.f;}),hb=g.map(function(x){return x.b;});"
		. "var same=function(a){return Math.max.apply(0,a)-Math.min.apply(0,a)<=1;};"
		. "var ok=same(hw)&&same(hh)&&same(hf)&&same(hb);if(!ok)bad++;"
		. "out.push((ok?'✅ ':'❌ ')+'ردیف '+(++i)+(ok?' (یک‌اندازه)':' (ناهم‌اندازه)'));"
		. "g.forEach(function(x){out.push('  '+String(++n)+'  '+x.t+' | '+x.v);});});"

		. "out.push('---');"
		. "out.push(bad?('❌ '+bad+' ردیف ناهم‌اندازه — همین عدد را برای پشتیبانی بفرست'):'✅ همهٔ ردیف‌ها یک‌اندازه‌اند (اختلاف ≤ ۱ پیکسل)');"
		. "var p=document.createElement('pre');p.style.cssText='position:relative;z-index:99999;direction:ltr;text-align:left;background:#111;color:#0f0;font:12px monospace;padding:10px;white-space:pre-wrap';"
		. "p.textContent=out.join('\\n');document.body.insertBefore(p,document.body.firstChild);}catch(e){}})();",
		'after'
	);

	wp_add_inline_script( 'pz-car', pz_car_js() );
}, 25 );


/* ═══════════════════════════════════════════════════
 *  ۲) کارت پروفایل — مثل سامانهٔ ارزیابی
 * ═══════════════════════════════════════════════════ */

function pz_car_header_box( $reg ) {
	if ( ! $reg ) return;

	$name  = trim( $reg->first_name . ' ' . $reg->last_name );
	$first = $reg->first_name !== '' ? $reg->first_name : 'ک';
	?>
	<div class="pz-hr-user pzc-user">
		<div class="pz-hr-avatar"><?php
			echo esc_html( mb_substr( $first, 0, 1, 'UTF-8' ) );
		?></div>
		<div class="pz-hr-uinfo">
			<b><?php echo esc_html( $name !== '' ? $name : 'کاربر' ); ?></b>
			<span dir="ltr"><?php echo esc_html( pz_car_fa_num( $reg->nid ) ); ?></span>
		</div>
		<?php /* 🔴 نسخه ۳.۱۷.۰ — دکمهٔ پروفایل کنار خروج
		        خواستهٔ کارفرما: «یه صفحه برای بخش پروفایل طرف
		        هم کنار خروج بزار» */ ?>
		<a class="pz-hr-logout pzc-profile-btn" href="<?php
			echo esc_url( add_query_arg( 'profile', '1', pz_car_page_url() ) ); ?>">
			<?php echo pz_icon( 'user', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> پروفایل</a>
		<button type="button" class="pz-hr-logout" id="pzcOut">خروج</button>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۳) نمای ورود — دو گام
 *
 *  خواستهٔ کارفرما: «اگر طرف فقط کدملی و شماره موبایل
 *  داشته باشه … میتونه وارد بشه؟ بعد بیاد نام و نام
 *  خانوادگی رو پر کنه»
 *  ← بله. نام از فهرست نیامده باشد، در مرحله ۱ می‌گیریم.
 * ═══════════════════════════════════════════════════ */

function pz_car_view_login() {
	?>
	<div class="pz-hr-card pzc-login reveal">
		<?php /* 🎨 نسخه ۳.۲۲.۰ — لوگوی شرکت به‌جای ایموجی 🚗
		        خواستهٔ کارفرما: «این آیکون نباید باشه چون الان
		        پنله نه سامانه خرید خودرو · این قشنگ نیست برای
		        یه سایت رسمی»

		        این پنل چند خدمت دارد (خودرو · آیندهٔ خدمات دیگر)،
		        پس آیکون خودرو گمراه‌کننده بود. لوگوی شرکت
		        خنثی و رسمی است. */ ?>
		<?php pz_brand_head( 96 ); ?>
		<h2><?php echo esc_html( pz_car_opt( 'title', 'سامانه خدمات کارکنان سازمان' ) ); ?></h2>

		<?php /* ⏳ نسخه ۳.۲۹.۰ — نشست به دلیل بی‌کاری بسته شد */ ?>
		<?php if ( function_exists( 'pz_idle_was_expired' ) && pz_idle_was_expired() ) : ?>
			<div class="pzc-warn">
				<?php echo pz_icon( 'clock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php echo esc_html( pz_idle_expired_text(
					(int) pz_car_opt( 'session_idle', 5 ) ) ); ?>
			</div>
		<?php endif; ?>
		<p class="pzc-dim"><?php echo esc_html( pz_car_opt( 'intro',
			'ویژه کارکنان محترم سازمان — برای ورود کد ملی و شماره همراه خود را وارد کنید.' ) ); ?></p>

		<div id="pzcS1">
			<label for="pzcNid">کد ملی</label>
			<input type="text" id="pzcNid" inputmode="numeric" maxlength="10" dir="ltr"
			       autocomplete="off" placeholder="10 رقم">

			<label for="pzcMob">شماره همراه</label>
			<input type="tel" id="pzcMob" inputmode="tel" maxlength="11" dir="ltr"
			       autocomplete="tel" placeholder="09123456789">

			<button type="button" class="pzc-btn" id="pzcSend">دریافت کد تأیید</button>

			<?php /* 🐛 باگ ۵۶ — نسخه ۳.۴۱.۰
			        اگر کاربر رفته باشد پیامک را بخواند و صفحه دوباره
			        بارگذاری شده باشد (روی گوشی خیلی رایج است)، کد را
			        دارد ولی کادرش را ندارد. این دکمه او را مستقیم
			        می‌برد به کادر کد، بدون درخواست پیامک تازه. */ ?>
			<button type="button" class="pzc-link" id="pzcHave">کد را قبلاً گرفته‌ام</button>
		</div>

		<div id="pzcS2" hidden>
			<p class="pzc-sent">کد تأیید به شمارهٔ <b id="pzcMasked" dir="ltr"></b> پیامک شد.</p>

			<label for="pzcCode">کد تأیید</label>
			<?php /* 🐛 باگ ۵۷ — نسخه ۳.۴۱.۰
			        maxlength دیگر عدد سخت‌نوشتهٔ ۶ نیست؛ از همان
			        تنظیمی می‌آید که سرور با آن کد می‌سازد. */ ?>
			<input type="text" id="pzcCode" inputmode="numeric" dir="ltr"
			       <?php /* 🧪 ۳.۸۵.۰ — اگر کد ثابت بلندتر بود، کادر جا بدهد */ ?>
			       maxlength="<?php echo esc_attr( max(
			       	function_exists( 'pz_car_code_len' ) ? pz_car_code_len() : 5,
			       	strlen( (string) pz_car_opt( 'dev_code', '' ) ) ) ); ?>"
			       autocomplete="one-time-code" class="pzc-code">

			<button type="button" class="pzc-btn" id="pzcVerify">ورود به سامانه</button>
			<button type="button" class="pzc-link" id="pzcBack"><?php echo pz_car_arrow( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>اصلاح شماره</button>
			<button type="button" class="pzc-link" id="pzcResend" hidden>ارسال دوبارهٔ کد</button>
			<span class="pzc-timer" id="pzcTimer"></span>
		</div>

		<p class="pzc-note" id="pzcNote" role="status" aria-live="polite"></p>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۴) نمای پروفایل
 * ═══════════════════════════════════════════════════ */

function pz_car_view_profile( $reg, $prog ) {

	$done  = ( $reg->status === 'done' );
	$name  = trim( $reg->first_name . ' ' . $reg->last_name );
	$first = trim( $reg->first_name );
	$letter = $first !== '' ? mb_substr( $first, 0, 1, 'UTF-8' ) : 'ک';

	/* نسخه ۳.۲۴.۰ — وضعیت پروفایل، جدا از وضعیت خودرو */
	$pp = pz_car_profile_progress( $reg );
	?>

	<?php /* هشدار کوتاه — نسخه ۳.۲۰.۰
	        خواستهٔ کارفرما: «فقط صفحه اصلی باشه».
	        پس فقط اینجا صدا زده می‌شود، نه در فرم و نه در
	        صفحهٔ اطلاعات شخصی. */ ?>
	<?php pz_car_alert_box( $reg ); ?>

	<?php /* ══════════ کارت بزرگ پروفایل — نسخه ۳.۱۶.۰ ══════════
	        خواستهٔ کارفرما: «برای پروفایل یه کادر بساز مثل hr ·
	        بزرگتر باشه که یه صفحه پروفایل هم داشته باشه» */ ?>
	<div class="pz-hr-card pzc-profile reveal">

		<div class="pzc-pf-head">
			<div class="pzc-pf-av"><?php echo esc_html( $letter ); ?></div>

			<div class="pzc-pf-id">
				<h2><?php echo esc_html( $name !== '' ? $name : 'همکار گرامی' ); ?></h2>
				<?php /* نسخه ۳.۲۴.۰ — نشان دربارهٔ *پروفایل* است نه خودرو */ ?>
				<span class="pzc-pf-badge <?php echo $pp['done'] ? 'ok' : 'wait'; ?>">
					<?php echo $pp['done']
						? pz_icon( 'check', 15 ) . ' پروفایل کامل'
						: pz_icon( 'clock', 15 ) . ' پروفایل ناقص'; ?>
				</span>
			</div>

			<div class="pzc-pf-ring" style="--p:<?php echo (int) $pp['percent']; ?>">
				<b><?php echo esc_html( pz_car_fa_num( $pp['percent'] ) ); ?>٪</b>
				<span>پروفایل</span>
			</div>
		</div>

		<?php /* اطلاعات پایه */ ?>
		<div class="pzc-pf-grid">
			<div class="pzc-pf-item">
				<span>کد ملی</span>
				<b dir="ltr"><?php echo esc_html( pz_car_fa_num( $reg->nid ) ); ?></b>
			</div>
			<div class="pzc-pf-item">
				<span>شماره همراه</span>
				<b dir="ltr"><?php echo esc_html( pz_car_fa_num( $reg->mobile ) ); ?></b>
			</div>
			<div class="pzc-pf-item">
				<span>محل خدمت</span>
				<b><?php echo esc_html( $reg->unit ?: '—' ); ?></b>
			</div>
			<div class="pzc-pf-item">
				<span>شهرستان / منطقه</span>
				<b><?php echo esc_html( $reg->region ?: '—' ); ?></b>
			</div>
		</div>

		<?php /* 🔴 وضعیت پروفایل — نسخه ۳.۲۴.۰
		        قبلاً اینجا وضعیت *خودرو* نشان داده می‌شد. غلط بود:
		        کاربری که پروفایلش کامل بود ولی خودرو ثبت نکرده،
		        پیام «اطلاعات شما کامل نیست» می‌گرفت.

		        خواستهٔ کارفرما: «قسمت خرید کاملاً جداست»
		        → اینجا فقط پروفایل · وضعیت خودرو در «خدمات من» پایین */ ?>
		<?php if ( ! $pp['done'] ) : ?>
			<div class="pzc-pf-todo">
				<div class="pzc-pf-todo-h">
					<b><?php echo pz_icon( 'warn', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> پروفایل شما کامل نیست</b>
					<span><?php echo esc_html( pz_car_fa_num(
						count( $pp['missing'] ) ) ); ?> مورد باقی مانده</span>
				</div>

				<div class="pzc-bar"><i style="width:<?php
					echo (int) $pp['percent']; ?>%"></i></div>

				<span class="pzc-pf-pc"><?php
					echo esc_html( pz_car_fa_num( $pp['percent'] ) ); ?>٪ تکمیل شده
					<?php if ( $pp['missing'] ) : ?>
						— <?php echo esc_html( implode( ' · ', $pp['missing'] ) ); ?>
					<?php endif; ?>
				</span>

				<?php /* ← به پروفایل می‌رود، نه فرم خودرو */ ?>
				<a class="pzc-btn sm" href="<?php echo esc_url( add_query_arg( 'profile', '1',
					pz_car_page_url() ) ); ?>">تکمیل پروفایل <?php echo pz_car_arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</div>
		<?php endif; ?>
		<?php /* 🔴 نسخه ۳.۲۵.۰ — کادر سبز «پروفایل شما کامل است» حذف شد.
		        خواستهٔ کارفرما: «الرت‌های مثل اطلاعات شما کامل است ·
		        پروفایل شما کامل است نمیخواد».
		        نشان «✔ پروفایل کامل» کنار نام و دایرهٔ ۱۰۰٪ — با تأیید
		        کارفرما — عمداً باقی ماندند. */ ?>
	</div>

	<?php /* ══════════ فهرست خدمات ══════════ */ ?>
	<h3 class="pzc-sec-title">خدمات من</h3>

	<?php /* 🚗 ۳.۸۱.۰ — اگر ثبت‌نام خودرو بسته باشد، کارت «قفل» می‌شود
	        ولی پرونده همچنان قابل مشاهده است. */ ?>
	<?php $pz_reg_open = ! function_exists( 'pz_car_reg_open' ) || pz_car_reg_open(); ?>

	<?php /* 👥 ۵.۰.۰ — کارت خودرو فقط برای کسانی که در فهرست جدای
	        «مجاز خودرو» هستند. خواستهٔ کارفرما: سه فهرست کاملاً جدا. */ ?>
	<?php $pz_can_car = ! function_exists( 'pz_people_can_car' ) || pz_people_can_car( $reg->nid ); ?>

	<?php /* 🔐 ۶.۱۰.۰ — قفل تا تکمیل پروفایل (خواستهٔ کارفرما: کارت دیده شود، ولی قفل) */ ?>
	<?php $pz_gate_ok = ! function_exists( 'pz_gate_ok' ) || pz_gate_ok( $reg ); ?>

	<?php if ( $pz_can_car ) : ?>
	<div class="pzc-serv <?php echo $done ? 'is-done' : ''; ?><?php
		echo ( $pz_reg_open && $pz_gate_ok ) ? '' : ' is-closed'; ?> reveal">
		<span class="pzc-serv-ico"><?php echo pz_icon( ( $pz_reg_open && $pz_gate_ok ) ? 'car' : 'lock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>

		<div class="pzc-serv-txt">
			<?php /* 📝 نسخه ۳.۸۵.۰ — عنوان کارت با واقعیت بخواند
			        خواستهٔ کارفرما: «وقتی تکمیل شده دیگه ننویسه تکمیل
			        اطلاعات خودرو، بنویسه مشاهده اطلاعات خودرو».
			        وقتی ثبت‌نام بسته است هم «تکمیل» بی‌معنی است. */ ?>
			<?php /* 🔄 ۳.۸۶.۰ — خواستهٔ کارفرما: «دوباره مشاهده نوشتی قشنگ
			        نیست؛ نوشتهٔ اصلی ماشین رو بکن ثبت نام خودرو».
			        پیش از این هم عنوان و هم دکمه «مشاهده» داشتند. */ ?>
			<?php
			/* 🏷 نسخه ۳.۸۷.۰ — نشان وضعیت کنار نام خدمت
			 *
			 * خواستهٔ کارفرما: «جلو هر کارت … یه نوشته باشه داخل کادر
			 * بیضی با رنگ متمایز خودش؛ اگر شروع نشده قرمز، اگر شروع
			 * شده سبز و تموم شده خاکستری».
			 *
			 * 🔴 رنگ‌ها عمداً همان‌طور که کارفرما خواست چیده شده‌اند
			 * (نه قرارداد رایجِ «سبز = تمام‌شده»). */
			if ( $done ) {
				$pz_st = [ 'done', 'ثبت نهایی' ];
			} elseif ( (int) $prog['percent'] > 0 ) {
				$pz_st = [ 'doing', 'در حال تکمیل' ];
			} else {
				$pz_st = [ 'none', 'شروع نشده' ];
			}
			?>
			<b><?php echo esc_html( ( $done || ! $pz_reg_open )
				? 'ثبت‌نام خودرو'
				: 'تکمیل اطلاعات خرید خودرو' ); ?><span
				class="pzc-state <?php echo esc_attr( $pz_st[0] ); ?>"><?php
				echo esc_html( $pz_st[1] ); ?></span></b>
			<?php if ( $done ) : ?>
				<span class="pzc-ok"><?php echo pz_icon( 'check', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> ثبت نهایی شده در
					<?php echo esc_html( pz_car_fa_num(
						date_i18n( 'Y/m/d', strtotime( $reg->submitted_at ) ) ) ); ?></span>
			<?php else : ?>
				<span><?php echo esc_html( pz_car_fa_num( $prog['percent'] ) ); ?>٪ تکمیل شده
					<?php if ( $prog['missing'] ) : ?>
						— <?php echo esc_html( pz_car_fa_num( count( $prog['missing'] ) ) ); ?> مورد باقی مانده
					<?php endif; ?>
				</span>
				<div class="pzc-bar sm"><i style="width:<?php
					echo (int) $prog['percent']; ?>%"></i></div>
			<?php endif; ?>
		</div>

		<?php if ( ! $pz_gate_ok ) : ?>
			<?php /* 🔒 ۶.۱۰.۰ — پروفایل ناقص: به‌جای دکمهٔ ورود، راه تکمیل پروفایل */ ?>
			<?php echo pz_gate_lock_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php elseif ( $pz_reg_open ) : ?>
			<a class="pzc-btn sm" href="<?php echo esc_url( add_query_arg( 'reg', '1',
				pz_car_page_url() ) ); ?>">
				<?php echo $done ? 'مشاهده' : ( $prog['percent'] > 0 ? 'ادامه' : 'شروع' ); ?>
			</a>
		<?php else : ?>
			<?php /* 🔒 نسخه ۳.۸۵.۰ — ثبت‌نام بسته است
			        خواستهٔ کارفرما: «وقتی غیرفعال هست همیشه بنویس
			        «مشاهده اطلاعاتِ ثبت‌شده».
			        پیش از این، کسی که هنوز چیزی پر نکرده بود فقط
			        نشان «بسته» می‌دید و راهی به پرونده‌اش نداشت. */ ?>
			<?php /* 🔤 ۳.۸۸.۰ — خواستهٔ کارفرما: برچسب قبلی خیلی بلند بود
			        («…خیلی طولانیه، خودت یچی درست و رسمی بزار»). */ ?>
			<a class="pzc-btn sm ghost" href="<?php echo esc_url( add_query_arg( 'reg', '1',
				pz_car_page_url() ) ); ?>">مشاهده اطلاعات</a>
		<?php endif; ?>
	</div>

	<?php endif; /* $pz_can_car */ ?>

	<?php /* 🔕 نسخه ۳.۸۹.۰ — خواستهٔ کارفرما: «اون پایین خطای
	        ثبت‌نام خرید خودرو در حال حاضر بسته است، بردار نیاز نیست».
	        خودِ کارت با آیکون قفل و نشان وضعیت، پیام را رسانده است.
	        (این متن داخل صفحهٔ پرونده — reg=1 — سر جایش هست.) */ ?>

	<?php
	/* ───── جای خدمات آینده ─────
	   هر خدمت جدید فقط یک بلوک مثل بالا زیر همین
	   اضافه می‌شود — ساختار آماده است. */

	/* 🏨 ۴.۰.۰ — کارت «نظرسنجی اماکن» */
	if ( function_exists( 'pz_fac_panel_card' )
	     && ( ! function_exists( 'pz_people_can_fac' ) || pz_people_can_fac( $reg->nid ) ) ) {
		pz_fac_panel_card( $reg );
	}

	/* 🏆 ۶.۱۶.۰ — کارت «نظرسنجی برگزاری دومین المپیاد بانوان» */
	if ( function_exists( 'pz_oly_panel_card' )
	     && function_exists( 'pz_people_can_oly' ) && pz_people_can_oly( $reg->nid ) ) {
		pz_oly_panel_card( $reg );
	}

	/* 🏆 نظرسنجی مستقل سومین دوره المپیاد فوتسال آقایان؛ مدیرعامل و حساب آزمایشی محمد میعاد یزدی */
	if ( function_exists( 'pz_futsal_panel_card' )
	     && function_exists( 'pz_people_can_futsal' ) && pz_people_can_futsal( $reg->nid ) ) {
		pz_futsal_panel_card( $reg );
	}

	/* 🛡️ ۶.۱۹.۱۶ — نظرسنجی همایش بیمه، فقط فهرست اختصاصی و استثنای مدیرعامل */
	if ( function_exists( 'pz_insconf_panel_card' ) ) {
		pz_insconf_panel_card( $reg );
	}

	/* 💳 ۶.۱۶.۷ — کارت «تسهیلات و وام رفاهی کارکنان» (فقط مدیر، آقای یزدی و خانم حیدری) */
	if ( function_exists( 'pz_loan_panel_card' )
	     && function_exists( 'pz_loan_can_see' ) && pz_loan_can_see( $reg->nid ) ) {
		pz_loan_panel_card( $reg );
	}
	?>

	<?php /* 🗑 ۴.۲.۰ — خواستهٔ کارفرما: «این هم از سایت حذف کن دیگه»
	        کادر «خدمات جدید در آینده به همین فهرست اضافه خواهند شد» برداشته شد؛
	        حالا دو خدمت واقعی هست و این جمله دیگر معنایی ندارد. */ ?>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۵) نمای فرم پنج‌مرحله‌ای
 * ═══════════════════════════════════════════════════ */

function pz_car_view_form( $reg, $prog ) {

	/* 🔴 ۶.۱۸.۷.۳۲ — نقشهٔ «استان → شهرستان» همین‌جا از بانک ساخته می‌شود و
	   گزینه‌های کشو در HTML نوشته می‌شوند. تا دیروز فهرست فقط با جاوااسکریپت
	   ساخته می‌شد و اگر اسکریپت نمی‌رسید، کشو خالی/ناقص می‌ماند. */
	$pz_f_regions = function_exists( 'pz_car_regions' ) ? (array) pz_car_regions() : array();

	$files  = pz_car_files( $reg->id );
	$slots  = pz_car_slots();
	$models = pz_car_models();
	$colors = pz_car_colors();
	$banks  = pz_car_banks();
	$units  = pz_car_units();
	$done   = ( $reg->status === 'done' );

	/* 🔒 نسخه ۳.۸۵.۰ — حالت «فقط مشاهده»
	 *
	 * خواستهٔ کارفرما:
	 *   «دکمه ویرایش رو وقتی غیرفعال کردم دیگه نباشه … و پایین
	 *    وقتی غیرفعال هست، به‌جای ذخیره و ادامه بنویسه بعدی فقط»
	 *
	 * 🔴 این فقط ظاهر است. سدِ واقعی همچنان pz_car_guard() در
	 * سمت سرور است که هر درخواست ذخیره را ۴۰۳ می‌کند.
	 */
	$ro = function_exists( 'pz_car_reg_open' ) && ! pz_car_reg_open();

	/* اگر نام در فهرست مجاز نبود، اینجا می‌گیریم */
	$need_name = ( trim( $reg->first_name ) === '' || trim( $reg->last_name ) === '' );

	$steps = [
		1 => 'اطلاعات شخصی',
		2 => 'خودرو درخواستی',
		3 => 'بارگذاری مدارک',
		4 => 'پرداخت',
		5 => 'بازبینی نهایی',
	];
	?>
	<a class="pzc-crumb" href="<?php echo esc_url( pz_car_page_url() ); ?>"><?php
		echo pz_car_arrow( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput
	?>بازگشت به پروفایل</a>

	<?php /* 🔄 ۳.۸۶.۰ — خواستهٔ کارفرما: «اون بالا دوتا کادر نمی‌خواد
	        باشه؛ فقط کادر خاکستری و یکم فاصله داشته باشه، بیاد جای
	        کادر سبز و کادر سبز حذف بشه».
	        پس وقتی ثبت‌نام بسته است، فقط یک کادر می‌ماند. */ ?>
	<?php if ( $done && ! $ro ) : ?>
		<div class="pzc-locked reveal">
			<b><?php echo pz_icon( 'check', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> ثبت‌نام شما نهایی شده است</b>
			<span>برای تغییر اطلاعات، دکمهٔ روبه‌رو را بزنید.</span>
			<button type="button" class="pzc-btn sm ghost" id="pzcReopen"><?php echo pz_icon( 'edit', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> ویرایش</button>
		</div>
	<?php endif; ?>

	<?php if ( $ro ) : ?>
		<div class="pzc-hint warn reveal pzc-ro-note">
			<span><?php echo pz_icon( 'lock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<p><?php echo esc_html( pz_car_reg_closed_msg() ); ?>
				اطلاعات زیر فقط قابل مشاهده است.</p>
		</div>
	<?php endif; ?>

	<?php /* نوار مرحله‌ها — دقیقاً سبک نظرسنجی کربلا
	        خواستهٔ کارفرما: «مثل کربلا بود که یه نقطه بود
	        اگر نرسیده بود خالی و وقتی میرسه سبز رنگ میشد
	        و با خط چین وصل شده بود بهم» · نسخه ۳.۱۸.۰ */ ?>
	<?php
	/* 🔒 باگ ۴۲ — نسخه ۳.۱۹.۰
	   خواستهٔ کارفرما: «من وقتی کلیک میکنم میره مرحله بعد
	   قرار شد تا تکمیل نکرده مرحله بعد نره»

	   تا پیش از این، هر نقطه بی‌قید و شرط قابل کلیک بود.
	   حالا سرور تعیین می‌کند تا کدام مرحله باز است:

	     $reg->step  = بالاترین مرحله‌ای که سرور تأیید کرده
	                   (در save1 → ۲ · save2 → ۳ · save4 → ۵)

	   مرحله‌های بعد از آن «قفل» می‌شوند — نه کلیک می‌خورند
	   نه با دستکاری DOM باز می‌شوند، چون سرور هم در
	   pz_car_save_step* دوباره اعتبارسنجی می‌کند.

	   ⚠️ چرا مستقیم از $reg->step استفاده نمی‌کنیم؟
	   چون مرحله ۳ (مدارک) هیچ‌وقت step را جلو نمی‌برد.
	   pz_car_unlocked_step واقعیت جدول را می‌سنجد تا
	   کاربری که کارش را کرده و برگشته، قفل نشود. */
	$unlocked = pz_car_unlocked_step( $reg );

	/* 🔒 ۳.۸۵.۰ — در حالت «فقط مشاهده» هر پنج مرحله باز است،
	   چون دیگر چیزی ذخیره نمی‌شود و کاربر فقط می‌خواهد ببیند.
	   بدون این، دکمهٔ «بعدی» به مرحلهٔ قفل‌شده می‌خورد. */
	if ( $ro ) $unlocked = 5;
	?>
	<?php /* 🔒 ۳.۸۶.۰ — پوستهٔ حالت فقط‌مشاهده (برای CSS و جاوااسکریپت) */ ?>
	<?php if ( $ro ) : ?><div class="pzc-roform" data-ro="1"><?php endif; ?>

	<div class="pzc-stepsbox">
	<div class="pzc-steps" id="pzcSteps" data-unlocked="<?php echo (int) $unlocked; ?>">
		<?php foreach ( $steps as $n => $label ) :
			$is_locked = ( $n > $unlocked );
			?>
			<button type="button"
			        class="pzc-step-i<?php echo $is_locked ? ' locked' : ''; ?>"
			        data-go="<?php echo (int) $n; ?>"
			        <?php echo $is_locked ? 'aria-disabled="true"' : ''; ?>
			        title="<?php echo esc_attr( $is_locked
			        	? 'ابتدا مرحله‌های قبل را تکمیل کنید'
			        	: $label ); ?>">
				<span class="pzc-dot"><?php echo esc_html( pz_car_fa_num( $n ) ); ?></span>
				<span class="pzc-slabel"><?php echo esc_html( $label ); ?></span>
			</button>
		<?php endforeach; ?>
	</div>
	</div>

	<?php /* ───────── مرحله ۱ ───────── */ ?>
	<section class="pz-hr-card pzc-step" data-step="1">
		<h3>1 · اطلاعات شخصی</h3>

		<?php /* 🔴 نسخه ۳.۱۷.۰ — اطلاعات هویتی از این فرم جدا شد.
		        خواستهٔ کارفرما: «دوتاش رو جدا کن»
		        فقط نمایش داده می‌شوند — هیچ input ای وجود ندارد
		        که بشود دستکاری کرد. */ ?>
		<div class="pzc-idcard">
			<div class="pzc-idcard-h">
				<b><?php echo pz_icon( 'user', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> مشخصات شما</b>
				<?php /* 🔒 ۳.۸۶.۰ — در حالت فقط‌مشاهده هیچ دری به ویرایش
				        باز نمی‌ماند. (صفحهٔ پروفایل همچنان از دکمهٔ
				        «بازگشت به پروفایل» در دسترس است.) */ ?>
				<?php if ( ! $ro ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'profile', '1',
						pz_car_page_url() ) ); ?>">ویرایش در پروفایل <?php echo pz_car_arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<?php endif; ?>
			</div>
			<div class="pzc-idcard-g">
				<div><span>نام</span><b><?php
					echo esc_html( $reg->first_name ?: '—' ); ?></b></div>
				<div><span>نام خانوادگی</span><b><?php
					echo esc_html( $reg->last_name ?: '—' ); ?></b></div>
				<div><span>کد ملی</span><b dir="ltr"><?php
					echo esc_html( pz_car_fa_num( $reg->nid ) ); ?></b></div>
				<div><span>شماره همراه</span><b dir="ltr"><?php
					echo esc_html( pz_car_fa_num( $reg->mobile ) ); ?></b></div>
			</div>
			<?php if ( $need_name ) : ?>
				<p class="pzc-idcard-warn"><?php echo pz_icon( 'warn', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> نام شما ثبت نشده است.
					<a href="<?php echo esc_url( add_query_arg( 'profile', '1',
						pz_car_page_url() ) ); ?>">همین حالا تکمیل کنید</a>
				</p>
			<?php endif; ?>
		</div>

		<div class="pzc-grid">
			<label>شماره شناسنامه <b>*</b>
				<input type="text" id="f_shenas_no" dir="ltr" maxlength="20"
				       value="<?php echo esc_attr( $reg->shenas_no ); ?>">
			</label>

			<label>سریال شناسنامه <b>*</b>
				<input type="text" id="f_shenas_serial" maxlength="30"
				       value="<?php echo esc_attr( $reg->shenas_serial ); ?>">
			</label>

			<label>محل خدمت (استان / معاونت) <b>*</b>
				<?php $units = pz_car_units(); ?>
				<?php if ( $units ) : ?>
					<select id="f_unit">
						<option value="">— انتخاب کنید —</option>
						<?php foreach ( $units as $u ) : ?>
							<option value="<?php echo esc_attr( $u ); ?>"
								<?php selected( $reg->unit, $u ); ?>><?php echo esc_html( $u ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<input type="text" id="f_unit" maxlength="160"
					       value="<?php echo esc_attr( $reg->unit ); ?>">
				<?php endif; ?>
			</label>

			<?php /* 6.18.7.20 — ریشهٔ «کشویی ۱۱۰px کوتاه‌تر از کادرِ بالا»: هر سلول
			        دو کنترل داشت (select مخفی + input متنی) و جای هیچ‌کدام یک اندازهٔ
			        ثابت نبود. حالا فقط «یک» کنترل است و همان هم با JS پرش می‌شود؛
			        اگر استانی هیچ شهرستانی نداشت، همین select پنهان می‌شود و کادر
			        متنی — با همان عرض دقیق — جایش می‌آید. */ ?>
			<label>شهرستان / منطقهٔ سازمانی <b>*</b>
				<?php /* 🔴 ۶.۱۸.۷.۳۲ — «لیست شهرستان‌ها نیامده».
				        تا دیروز این کشو **خالی** در HTML می‌آمد و فقط با جاوااسکریپت
				        از window.PZC.regions پر می‌شد؛ اگر آن اسکریپت یک‌بار نرسد یا
				        دیر برسد، کاربر فهرستی نمی‌بیند. حالا خودِ سرور گزینه‌ها را
				        می‌نویسد — همان ۳۱ استان و شهرستان‌هایشان از بانک. */ ?>
				<select id="f_region_sel" data-unit="<?php echo esc_attr( $reg->unit ); ?>"<?php echo $pz_f_regions ? '' : ' hidden'; ?>>
					<option value="">— انتخاب کنید —</option>
					<?php foreach ( (array) ( $pz_f_regions[ $reg->unit ] ?? array() ) as $pz_c ) : ?>
						<option value="<?php echo esc_attr( $pz_c ); ?>"<?php selected( $reg->region, $pz_c ); ?>><?php
							echo esc_html( $pz_c ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="text" id="f_region" maxlength="160" <?php echo $pz_f_regions ? 'hidden' : ''; ?>

				       value="<?php echo esc_attr( $reg->region ); ?>">
			</label>

			<label class="pzc-full">آدرس <b>*</b>
				<textarea id="f_address" rows="3" maxlength="600"><?php
					echo esc_textarea( (string) $reg->address ); ?></textarea>
			</label>

			<label>کد پستی <b>*</b>
				<input type="text" id="f_postcode" dir="ltr" inputmode="numeric" maxlength="10"
				       value="<?php echo esc_attr( $reg->postcode ); ?>" placeholder="10 رقم">
			</label>

			<label>نام نمایندگی پیشنهادی
				<input type="text" id="f_agency_name" maxlength="160"
				       value="<?php echo esc_attr( $reg->agency_name ); ?>">
			</label>

			<label>کد نمایندگی
				<input type="text" id="f_agency_code" dir="ltr" maxlength="40"
				       value="<?php echo esc_attr( $reg->agency_code ); ?>">
			</label>
		</div>

		<div class="pzc-actions">
			<?php /* 🔒 ۳.۸۵.۰ — ثبت‌نام بسته → فقط جابه‌جایی، بدون ذخیره */ ?>
			<?php if ( $ro ) : ?>
				<button type="button" class="pzc-btn" data-next="2">بعدی <?php
				echo pz_car_arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?></button>
			<?php else : ?>
				<button type="button" class="pzc-btn" data-save="1">ذخیره و ادامه <?php
				echo pz_car_arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?></button>
			<?php endif; ?>
		</div>
		<p class="pzc-note" data-note="1" role="status" aria-live="polite"></p>
	</section>

	<?php /* ───────── مرحله ۲ ───────── */ ?>
	<section class="pz-hr-card pzc-step" data-step="2" hidden>
		<h3>2 · خودرو درخواستی</h3>

		<?php if ( ! $models ) : ?>
			<div class="pzc-warn"><?php echo pz_icon( 'warn', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> فهرست خودروها هنوز توسط مدیر تنظیم نشده است.</div>
		<?php endif; ?>

		<div class="pzc-grid">
			<label>خودرو درخواستی <b>*</b>
				<?php if ( $models ) : ?>
					<select id="f_car_model">
						<option value="">— انتخاب کنید —</option>
						<?php foreach ( $models as $m ) : ?>
							<option value="<?php echo esc_attr( $m ); ?>"
								<?php selected( $reg->car_model, $m ); ?>><?php echo esc_html( $m ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<input type="text" id="f_car_model" maxlength="120"
					       value="<?php echo esc_attr( $reg->car_model ); ?>">
				<?php endif; ?>
			</label>

			<label>رنگ <b>*</b>
				<select id="f_car_color">
					<option value="">— انتخاب کنید —</option>
					<?php foreach ( $colors as $c ) : ?>
						<option value="<?php echo esc_attr( $c ); ?>"
							<?php selected( $reg->car_color, $c ); ?>><?php echo esc_html( $c ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<?php /* نسخه ۳.۱۵.۰ — جای کد استان و شماره عوض شد
			        خواستهٔ کارفرما: «کد استان و شماره تلفن منزل
			        جاشون رو عوض کن» */ ?>
			<label class="pzc-tel">تلفن منزل <b>*</b>
				<span class="pzc-telrow">
					<input type="text" id="f_tel_no" dir="ltr" inputmode="numeric" maxlength="11"
					       placeholder="12345678" value="<?php echo esc_attr( $reg->tel_no ); ?>">
					<input type="text" id="f_tel_code" dir="ltr" inputmode="numeric" maxlength="5"
					       placeholder="021" value="<?php echo esc_attr( $reg->tel_code ); ?>">
				</span>
				<i>شمارهٔ تلفن — سپس کد استان</i>
			</label>

			<label>بانک واریزی <b>*</b>
				<select id="f_bank_name">
					<option value="">— انتخاب کنید —</option>
					<?php foreach ( $banks as $b ) : ?>
						<option value="<?php echo esc_attr( $b ); ?>"
							<?php selected( $reg->bank_name, $b ); ?>><?php echo esc_html( $b ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label class="pzc-full">شماره شبا <b>*</b>
				<input type="text" id="f_sheba" dir="ltr" maxlength="26" class="pzc-sheba"
				       value="<?php echo esc_attr( $reg->sheba ); ?>" placeholder="IR">
				<i>با IR شروع شود — مجموعاً 26 نویسه</i>
			</label>

			<label class="pzc-full">توضیحات
				<textarea id="f_note" rows="3" maxlength="1000"><?php
					echo esc_textarea( (string) $reg->note ); ?></textarea>
			</label>
		</div>

		<div class="pzc-actions">
			<button type="button" class="pzc-btn ghost" data-back="1"><?php
				echo pz_car_arrow( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>مرحله قبل</button>
			<?php if ( $ro ) : ?>
				<button type="button" class="pzc-btn" data-next="3">بعدی <?php
				echo pz_car_arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?></button>
			<?php else : ?>
				<button type="button" class="pzc-btn" data-save="2">ذخیره و ادامه <?php
				echo pz_car_arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?></button>
			<?php endif; ?>
		</div>
		<p class="pzc-note" data-note="2" role="status" aria-live="polite"></p>
	</section>

	<?php /* ───────── مرحله ۳ ───────── */ ?>
	<section class="pz-hr-card pzc-step" data-step="3" hidden>
		<h3>3 · بارگذاری مدارک</h3>
		<p class="pzc-dim">حداکثر حجم هر فایل
			<b><?php echo esc_html( pz_car_fa_num(
				round( (int) pz_car_opt( 'max_doc_kb', 2048 ) / 1024, 1 ) ) ); ?> مگابایت</b>
			· فرمت JPG · PNG · WEBP · PDF</p>

		<div class="pzc-docs">
			<?php foreach ( $slots as $slot => $label ) :
				if ( $slot === 'FI' ) continue;
				pz_car_doc_box( $reg, $slot, $label, $files, false, $ro );
			endforeach; ?>
		</div>

		<div class="pzc-actions">
			<button type="button" class="pzc-btn ghost" data-back="2"><?php
				echo pz_car_arrow( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>مرحله قبل</button>
			<?php /* در حالت مشاهده، بررسی «۴ مدرک بارگذاری شده؟» معنی ندارد */ ?>
			<?php if ( $ro ) : ?>
				<button type="button" class="pzc-btn" data-next="4">بعدی <?php
				echo pz_car_arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?></button>
			<?php else : ?>
				<button type="button" class="pzc-btn" data-save="3">ادامه <?php
				echo pz_car_arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?></button>
			<?php endif; ?>
		</div>
		<p class="pzc-note" data-note="3" role="status" aria-live="polite"></p>
	</section>

	<?php /* ───────── مرحله ۴ ───────── */ ?>
	<section class="pz-hr-card pzc-step" data-step="4" hidden>
		<h3>4 · پرداخت</h3>

		<?php /* 🔴 نسخه ۳.۱۶.۰ — دو کادر هم‌اندازه کنار هم
		        خواستهٔ کارفرما: «یکم زشته کادر یکی بزرگ یکی
		        کوچیک فوقش دوتاش رو کوچیک کن بزار کنار هم» */ ?>
		<div class="pzc-pay2">

			<?php /* ستون راست — مبلغ و حساب */ ?>
			<div class="pzc-paybox">
				<div class="pzc-paybox-h"><?php echo pz_icon( 'money', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> مبلغ و حساب مقصد</div>

				<label for="f_amount">مبلغ قابل پرداخت <b>*</b></label>
				<div class="pzc-amount">
					<input type="text" id="f_amount" dir="ltr" inputmode="numeric"
					       value="<?php echo esc_attr( $reg->amount ?: pz_car_amount() ); ?>">
					<b>تومان</b>
				</div>
				<span class="pzc-amt-txt" id="pzcAmountTxt"></span>

				<?php if ( $ds = pz_car_opt( 'dest_sheba' ) ) : ?>
					<div class="pzc-dest">
						<span>شماره شبای مقصد</span>
						<div class="pzc-copyrow">
							<code id="pzcDest" dir="ltr"><?php echo esc_html( $ds ); ?></code>
							<button type="button" class="pzc-btn xs" id="pzcCopy">کپی</button>
						</div>
						<?php if ( $dn = pz_car_opt( 'dest_name' ) ) : ?>
							<span class="pzc-dim">به نام: <?php echo esc_html( $dn ); ?></span>
						<?php endif; ?>
					</div>
				<?php else : ?>
					<div class="pzc-warn sm"><?php echo pz_icon( 'warn', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> شماره حساب مقصد هنوز ثبت نشده است.</div>
				<?php endif; ?>
			</div>

			<?php /* ستون چپ — رسید */ ?>
			<div class="pzc-paybox">
				<div class="pzc-paybox-h"><?php echo pz_icon( 'receipt', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> رسید واریزی</div>
				<?php pz_car_doc_box( $reg, 'FI', 'تصویر رسید', $files, true, $ro ); ?>
			</div>

		</div>

		<div class="pzc-actions">
			<button type="button" class="pzc-btn ghost" data-back="3"><?php
				echo pz_car_arrow( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>مرحله قبل</button>
			<?php if ( $ro ) : ?>
				<button type="button" class="pzc-btn" data-next="5">بعدی <?php
				echo pz_car_arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?></button>
			<?php else : ?>
				<button type="button" class="pzc-btn" data-save="4">ذخیره و ادامه <?php
				echo pz_car_arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?></button>
			<?php endif; ?>
		</div>
		<p class="pzc-note" data-note="4" role="status" aria-live="polite"></p>
	</section>

	<?php /* ───────── مرحله ۵ ───────── */ ?>
	<section class="pz-hr-card pzc-step" data-step="5" hidden>
		<h3>5 · بازبینی نهایی</h3>
		<p class="pzc-dim">اطلاعات را بررسی کنید. برای اصلاح هر بخش، روی <?php echo pz_icon( 'edit', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> بزنید.</p>

		<div id="pzcReview"></div>

		<div class="pzc-actions">
			<button type="button" class="pzc-btn ghost" data-back="4"><?php
				echo pz_car_arrow( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>مرحله قبل</button>

			<?php /* 🖨 نسخه ۳.۴۴.۰ — خواستهٔ کارفرما:
			        «کارمند صفحه اخر که میتونه تمام اطلاعات رو ببینه
			         میتونی یدونه دکمه چاپ هم براش بزاری»
			        یک برگهٔ تمیز چاپ می‌شود (بدون منو و دکمه‌ها) که
			        روی گوشی هم می‌شود «ذخیره به‌صورت PDF» کرد. */ ?>
			<?php if ( function_exists( 'pz_print_btn_on' ) && pz_print_btn_on( 'panel' ) ) : /* 🖨 ۳.۵۳.۰ — کلید جداگانهٔ همین دکمه */ ?>
				<button type="button" class="pzc-btn ghost" id="pzcPrint">🖨 چاپ / ذخیرهٔ PDF</button>
			<?php endif; ?>

			<?php /* 🔒 ۳.۸۵.۰ — ثبت‌نام بسته → دکمهٔ «ثبت نهایی» چاپ نمی‌شود
			        🏠 ۳.۸۶.۰ — جایش دکمهٔ رسمیِ بازگشت می‌نشیند؛ خواستهٔ
			        کارفرما: «اینجا دکمه برگشت به خانه یا چیزی که خودت
			        فکر می‌کنی رسمی و قشنگه». */ ?>
			<?php if ( $ro ) : ?>
				<a class="pzc-btn big" href="<?php echo esc_url( pz_car_page_url() ); ?>"><?php
					echo pz_car_arrow( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput
				?>بازگشت به صفحهٔ اصلی</a>
			<?php else : ?>
				<button type="button" class="pzc-btn big" id="pzcSubmit"><?php echo pz_icon( 'check', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> ثبت نهایی</button>
			<?php endif; ?>
		</div>
		<p class="pzc-note" data-note="5" role="status" aria-live="polite"></p>
	</section>

	<?php if ( $ro ) : ?></div><?php endif; ?>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۶) کادر یک مدرک — با دکمهٔ دوربین جدا
 *
 *  خواستهٔ کارفرما: «تو قسمت بارگذاری مدارک گفتم قابلیت
 *  استفاده از دوربین هم داشته باشه طرف خواست همونجا
 *  عکس بگیره با دوربین»
 *
 *  دو ورودی جدا می‌سازیم:
 *    ۱ بدون capture → گالری یا فایل سیستم
 *    ۲ با capture   → مستقیم دوربین
 * ═══════════════════════════════════════════════════ */

function pz_car_doc_box( $reg, $slot, $label, $files, $req = false, $ro = false ) {

	$has = ! empty( $files[ $slot ] );
	?>
	<div class="pzc-doc <?php echo $has ? 'has' : ''; ?>" data-slot="<?php
		echo esc_attr( $slot ); ?>">

		<div class="pzc-doc-top">
			<b><?php echo esc_html( $label ); ?><?php
				if ( $req ) echo ' <span class="pzc-req">*</span>'; ?></b>
			<code><?php echo esc_html( $slot ); ?></code>
		</div>

		<div class="pzc-doc-box">
			<?php if ( $has ) : ?>
				<img src="<?php echo esc_url( pz_car_user_file_url( $reg->id, $slot ) ); ?>"
				     alt="" class="pzc-thumb">
			<?php else : ?>
				<span class="pzc-doc-ph"><?php echo pz_icon( 'image', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><br>هنوز بارگذاری نشده</span>
			<?php endif; ?>
		</div>

		<?php /* 🔒 ۳.۸۶.۰ — خواستهٔ کارفرما: «وقتی بسته هست دیگه قابلیت
		        ویرایش هیچ اطلاعاتی نباشه، نه عکس نه متن».
		        پس در حالت فقط‌مشاهده نه ورودی فایل چاپ می‌شود، نه هیچ دکمه‌ای. */ ?>
		<?php if ( $ro ) : ?>
			<span class="pzc-doc-msg"><?php echo esc_html( $has ? 'بارگذاری شده' : 'بارگذاری نشده' ); ?></span>
	</div>
	<?php return; endif; ?>

		<?php /* ورودی گالری — بدون capture */ ?>
		<input type="file" class="pzc-file" accept="image/*,application/pdf" hidden>

		<?php /* ورودی دوربین — با capture */ ?>
		<input type="file" class="pzc-cam" accept="image/*" capture="environment" hidden>

		<div class="pzc-doc-act">
			<button type="button" class="pzc-btn xs cam">📷 دوربین</button>
			<button type="button" class="pzc-btn xs ghost pick">
				<?php echo $has ? '🔄 تعویض' : pz_icon( 'folder', 15 ) . ' انتخاب فایل'; ?></button>

			<?php /* 🔄 نسخه ۳.۴۴.۰ — چرخاندن عکس کج
			        خواستهٔ کارفرما: دکمهٔ چرخش «هر دو جا» باشد.
			        عکس واقعاً می‌چرخد، پس در زیپ مدیر هم درست است.
			        همیشه در صفحه هست ولی تا وقتی تصویری نباشد پنهان
			        می‌ماند — جاوااسکریپت بعد از بارگذاری نشانش می‌دهد. */ ?>
			<?php
			$rotatable = $has && function_exists( 'pz_car_img_is_rotatable' )
				&& pz_car_img_is_rotatable( $files[ $slot ] );
			?>
			<button type="button" class="pzc-btn xs ghost rot" data-dir="l"
			        title="چرخش به چپ" <?php echo $rotatable ? '' : 'hidden'; ?>>↺</button>
			<button type="button" class="pzc-btn xs ghost rot" data-dir="r"
			        title="چرخش به راست" <?php echo $rotatable ? '' : 'hidden'; ?>>↻</button>

			<?php if ( $has ) : ?>
				<button type="button" class="pzc-btn xs danger del">🗑</button>
			<?php endif; ?>
		</div>

		<span class="pzc-doc-msg"><?php
			if ( $slot === 'FI' ) {
				echo 'حداکثر ' . esc_html( pz_car_fa_num(
					round( (int) pz_car_opt( 'max_fi_kb', 1024 ) / 1024, 1 ) ) ) . ' مگابایت';
			}
		?></span>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  ۷) نوار هشدار اطلاعات ناقص
 *
 *  🔴 اصلاح نسخه ۳.۱۵.۰ — خواستهٔ کارفرما:
 *  «اینارو تکمیل اطلاعات که هشدار میده وقتی میزنی بره
 *   سمت پروفایل طرف نه بخش تکمیل اطلاعات خودرو»
 * ═══════════════════════════════════════════════════ */

/**
 * هشدار کوتاه — نسخه ۳.۲۰.۰
 *
 * 🔴 بازنویسی کامل. نسخهٔ قبلی این تابع تعریف شده بود ولی
 * هیچ‌جا صدا زده نمی‌شد — کد مرده. یعنی هیچ هشداری نمایش
 * داده نمی‌شد.
 *
 * خواستهٔ کارفرما: «فقط یک هشدار چند ثانیه باشه و فقط
 * صفحه اصلی باشه که فقط نوشته باشه اطلاعات شما کامل
 * نمی باشد برای تکمیل زیرش دکمه تکمیل اطلاعات باشه»
 *
 * پس: بدون درصد · بدون نوار · بدون فهرست · فقط یک جمله
 * و یک دکمه. بعد از ۸ ثانیه خودش محو می‌شود.
 *
 * فقط در صفحهٔ نخست پنل (پروفایل) صدا زده می‌شود —
 * نه در فرم، نه در صفحهٔ اطلاعات شخصی.
 */
function pz_car_alert_box( $reg = null ) {

	/* 🔴 نسخه ۳.۲۴.۰ — دو اصلاح مهم
	 *
	 * ۱) معیار عوض شد: قبلاً $prog (کامل بودن *خودرو*) را می‌سنجید.
	 *    نتیجه: کاربری که پروفایلش کامل بود ولی خودرو ثبت نکرده،
	 *    بی‌دلیل پیام خطا می‌گرفت — همان چیزی که گزارش دادید.
	 *    حالا فقط پروفایل شخصی سنجیده می‌شود.
	 *
	 * ۲) مقصد دکمه عوض شد: قبلاً به فرم خودرو می‌رفت.
	 *    خواستهٔ کارفرما: «وقتی تکمیل اطلاعات میزنه بره قسمت
	 *    پروفایل نه خرید خودرو — این مربوط به خودرو نیست»
	 */
	/* 🐛 ۵.۳.۱ — باگ گزارش‌شدهٔ کارفرما:
	   کاربری که فقط اجازهٔ *ورود* دارد (در طرح خودرو نیست) ردیف ثبت‌نام
	   ندارد و پروفایلش «مجازی» است. این تابع آرگومان را نادیده می‌گرفت و
	   خودش pz_car_reg() را صدا می‌زد → null → «اطلاعات شما کامل نمی‌باشد»
	   درست کنار کارت «پروفایل کامل ۱۰۰٪» ظاهر می‌شد.
	   حالا همان پرونده‌ای سنجیده می‌شود که خودِ صفحه نشان می‌دهد. */
	$pp = pz_car_profile_progress( $reg );

	if ( ! empty( $pp['done'] ) ) return;

	/* اگر اصلاً پرونده‌ای نیست، هشدار دروغ نده (درس ۸۳) */
	if ( ! $reg ) return;
	?>
	<div class="pzc-alert" id="pzcAlert" role="status"
	     data-life="<?php echo (int) apply_filters( 'pz_car_alert_seconds', 8 ); ?>">
		<button type="button" class="pzc-alert-x" id="pzcAlertX" aria-label="بستن">×</button>
		<b>اطلاعات شما کامل نمی‌باشد</b>
		<?php /* ← به صفحهٔ پروفایل، نه فرم خودرو */ ?>
		<a class="pzc-alert-go" href="<?php echo esc_url( add_query_arg( 'profile', '1',
			pz_car_page_url() ) ); ?>">تکمیل اطلاعات</a>
	</div>
	<?php
}


/* ═══════════════════════════════════════════════════
 *  نمای صفحهٔ اطلاعات شخصی — نسخه ۳.۱۷.۰
 *
 *  جدا از اطلاعات خودرو. فقط نام و نام خانوادگی.
 * ═══════════════════════════════════════════════════ */

function pz_car_view_myinfo( $reg ) {

	/* 🔴 ۶.۱۸.۷.۳۲ — نقشهٔ «استان → شهرستان» از بانک، و نوشتنِ گزینه‌ها در
	   خودِ HTML. تا امروز این کشو خالی می‌آمد و فقط جاوااسکریپت پرش می‌کرد؛
	   اگر آن اسکریپت نرسد کاربر «فهرست نیامده» می‌بیند. */
	$pz_p_regions = function_exists( 'pz_car_regions' ) ? (array) pz_car_regions() : array();

	$need_fn = ( trim( (string) $reg->first_name ) === '' );
	$need_ln = ( trim( (string) $reg->last_name ) === '' );
	$need    = ( $need_fn || $need_ln );

	/* 🔴 نسخه ۳.۲۵.۰ — پیام موفقیت ۵ ثانیه‌ای
	 *
	 * خواستهٔ کارفرما: «بعد از یک‌بار تکمیل کردن فیلدهای اجباری
	 * فقط صفحهٔ پروفایل بیاد برای ۵ ثانیه، دیگه بعدش نمیخواد
	 * باشه یا بیاد.»
	 *
	 * پس این پیام فقط در همان بازگشتِ بعد از ذخیره دیده می‌شود:
	 * جاوااسکریپت بعد از ذخیرهٔ موفق، صفحه را با pzok=1 بازخوانی
	 * می‌کند. هیچ‌جای دیگر و هیچ بازدید بعدی این پیام نمی‌آید.
	 * (بدون نیاز به ستون جدید یا ذخیره در دیتابیس)
	 */
	$pp       = pz_car_profile_progress( $reg );
	$just_ok  = ( ! empty( $_GET['pzok'] ) && ! empty( $pp['done'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<a class="pzc-crumb" href="<?php echo esc_url( pz_car_page_url() ); ?>"><?php
		echo pz_car_arrow( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput
	?>بازگشت به پروفایل</a>

	<section class="pz-hr-card">
		<h3><?php echo pz_icon( 'user', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> اطلاعات شخصی</h3>

		<?php /* 🔐 ۶.۱۰.۰ — اگر از یک کارت قفل به اینجا آمده، بگو چرا */ ?>
		<?php if ( function_exists( 'pz_gate_redirect_notice' ) ) pz_gate_redirect_notice(); // phpcs:ignore WordPress.Security.EscapeOutput ?>

		<?php /* 👥 ۶.۱۶.۴ — در نسخهٔ ۵.۳.۱ برای pz_people_is_virtual( $reg ) کادر
		        «اطلاعات شما از فهرست کارکنان سازمان می‌آید و از اینجا قابل ویرایش نیست»
		        چاپ می‌شد؛ به دستور کارفرما حذف شد تا کاربر بتواند پروفایلش را تکمیل کند. */ ?>

		<?php if ( $need ) : ?>
			<div class="pzc-warn">
				<?php echo pz_icon( 'warn', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> نام شما در سامانه ثبت نشده است. لطفاً تکمیل کنید.
				<br><b>توجه:</b> پس از ثبت، نام قابل تغییر نخواهد بود.
			</div>
		<?php endif; ?>

		<?php /* 🔴 نسخه ۳.۲۵.۰ — کادر همیشگی «اطلاعات شخصی شما کامل است»
		        حذف شد. جایش فقط یک پیام گذرای ۵ ثانیه‌ای، آن هم تنها
		        بلافاصله بعد از ذخیره. */ ?>
		<?php if ( $just_ok ) : ?>
			<div class="pzc-okbox pzc-flash" id="pzcFlashOk" data-life="5" role="status">
				<?php echo pz_icon( 'check', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> اطلاعات شما تکمیل شد.
			</div>
		<?php endif; ?>

		<div class="pzc-grid">

			<label<?php echo $need_fn ? '' : ' class="pzc-lock"'; ?>>
				نام <?php echo $need_fn ? '<b>*</b>' : ''; ?>
				<?php if ( $need_fn ) : ?>
					<input type="text" id="p_first_name" maxlength="60" value="">
					<i>فقط حروف فارسی — پس از ثبت قابل تغییر نیست</i>
				<?php else : ?>
					<input type="text" value="<?php
						echo esc_attr( $reg->first_name ); ?>" disabled>
					<i><?php echo pz_icon( 'lock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> ثبت شده — غیرقابل تغییر</i>
				<?php endif; ?>
			</label>

			<label<?php echo $need_ln ? '' : ' class="pzc-lock"'; ?>>
				نام خانوادگی <?php echo $need_ln ? '<b>*</b>' : ''; ?>
				<?php if ( $need_ln ) : ?>
					<input type="text" id="p_last_name" maxlength="80" value="">
					<i>فقط حروف فارسی — پس از ثبت قابل تغییر نیست</i>
				<?php else : ?>
					<input type="text" value="<?php
						echo esc_attr( $reg->last_name ); ?>" disabled>
					<i><?php echo pz_icon( 'lock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> ثبت شده — غیرقابل تغییر</i>
				<?php endif; ?>
			</label>

			<label class="pzc-lock">کد ملی
				<input type="text" dir="ltr" value="<?php
					echo esc_attr( pz_car_fa_num( $reg->nid ) ); ?>" disabled>
				<i><?php echo pz_icon( 'lock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> از فهرست مجاز — غیرقابل تغییر</i>
			</label>

			<label class="pzc-lock">شماره همراه
				<input type="text" dir="ltr" value="<?php
					echo esc_attr( pz_car_fa_num( $reg->mobile ) ); ?>" disabled>
				<i><?php echo pz_icon( 'lock', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> شمارهٔ ورود — غیرقابل تغییر</i>
			</label>

			<?php /* 🔴 نسخه ۳.۲۵.۰ — «محل خدمت» و «شهرستان/منطقه» از زیر
			        تیتر جداگانهٔ «اطلاعات ضروری» به همین‌جا منتقل شدند.
			        خواستهٔ کارفرما: «تو پروفایل اون فیلدها رو بزار تو
			        قسمت اطلاعات شخصی و اطلاعات ضروری رو حذف کن».
			        ستارهٔ قرمز اجباری — با تأیید کارفرما — باقی ماند. */ ?>
			<label>محل خدمت (استان / معاونت) <b class="pzc-req">*</b>
				<?php $units = pz_car_units(); ?>
				<?php if ( $units ) : ?>
					<select id="p_unit">
						<option value="">— انتخاب کنید —</option>
						<?php foreach ( $units as $u ) : ?>
							<option value="<?php echo esc_attr( $u ); ?>"
								<?php selected( $reg->unit, $u ); ?>><?php
								echo esc_html( $u ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<input type="text" id="p_unit" maxlength="160"
					       value="<?php echo esc_attr( $reg->unit ); ?>">
				<?php endif; ?>
			</label>

			<?php /* 6.18.7.20 — همان دلیلِ بلوکِ فرم: یک کنترل، یک عرض. */ ?>
			<label>شهرستان / منطقهٔ سازمانی <b class="pzc-req">*</b>
				<?php /* 🔴 ۶.۱۸.۷.۳۲ — شکلِ تازه: کشو، با گزینه‌های خودِ سرور */ ?>
				<select id="p_region_sel" data-unit="<?php echo esc_attr( $reg->unit ); ?>"<?php echo $pz_p_regions ? '' : ' hidden'; ?>>
					<option value="">— انتخاب کنید —</option>
					<?php foreach ( (array) ( $pz_p_regions[ $reg->unit ] ?? array() ) as $pz_c ) : ?>
						<option value="<?php echo esc_attr( $pz_c ); ?>"<?php selected( $reg->region, $pz_c ); ?>><?php
							echo esc_html( $pz_c ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="text" id="p_region" maxlength="160" <?php echo $pz_p_regions ? 'hidden' : ''; ?>

				       value="<?php echo esc_attr( $reg->region ); ?>">
			</label>
		</div>

		<?php /* ── اطلاعات تکمیلی — نسخه ۳.۱۸.۰ ──
		        خواستهٔ کارفرما: این ۵ مورد هم در پروفایل باشد.
		        این‌ها همیشه قابل ویرایش‌اند. */ ?>
		<?php /* 🔴 نسخه ۳.۲۵.۰ — تیتر «اطلاعات ضروری» و بلوک آن حذف شد؛
		        دو فیلدش به جدول «اطلاعات شخصی» بالا منتقل شدند. */ ?>
		<h4 class="pzc-subtitle">اطلاعات تکمیلی <span class="pzc-opt">(اختیاری)</span></h4>

		<div class="pzc-grid">
			<label>شماره شناسنامه
				<input type="text" id="p_shenas_no" dir="ltr" inputmode="numeric" maxlength="20"
				       value="<?php echo esc_attr( $reg->shenas_no ); ?>">
			</label>

			<label>سریال شناسنامه
				<input type="text" id="p_shenas_serial" maxlength="30"
				       value="<?php echo esc_attr( $reg->shenas_serial ); ?>">
			</label>

			<label>کد پستی
				<input type="text" id="p_postcode" dir="ltr" inputmode="numeric" maxlength="10"
				       value="<?php echo esc_attr( $reg->postcode ); ?>" placeholder="10 رقم">
			</label>

			<label class="pzc-full">آدرس
				<textarea id="p_address" rows="3" maxlength="600"><?php
					echo esc_textarea( (string) $reg->address ); ?></textarea>
			</label>
		</div>

		<div class="pzc-actions">
			<button type="button" class="pzc-btn" id="pzcSaveProfile">ذخیره اطلاعات</button>
		</div>

		<p class="pzc-note" id="pzcProfileNote" role="status" aria-live="polite"></p>

		<?php /* نسخه ۳.۲۰.۰ — کادر «چرا این اطلاعات قابل تغییر نیستند؟»
		        به خواستهٔ کارفرما برداشته شد: «نمیخواد همچین چیزی».
		        قفل 🔒 روی خود فیلدها و برچسب «غیرقابل تغییر» می‌مانند،
		        پس کاربر همچنان می‌فهمد کدام‌ها قفل‌اند. */ ?>
	</section>
	<?php
}
