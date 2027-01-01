<?php
/**
 * 🚗 سامانه خودرو — استایل و اسکریپت صفحهٔ کاربر
 *
 * @package RefahYar
 * @since   3.14.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;


function pz_car_css() {
	return '
	/* ═══ سامانه خودرو — نسخه ۳.۱۵.۰ ═══
	   استایل پایه از قالب سایت می‌آید (فونت · رنگ · هدر · فوتر).
	   اینجا فقط چیزهای مخصوص این صفحه تعریف می‌شود. */

	.pzc-wrap [hidden]{display:none!important}
	.pzc-dim{color:var(--muted);font-size:13.5px;line-height:2}

	/* کارت کاربر — همان کلاس سامانهٔ ارزیابی + دکمهٔ خروج */
	.pzc-user .pz-hr-logout{background:transparent;border:1px solid var(--line);
	  color:var(--muted);border-radius:9px;padding:6px 14px;cursor:pointer;
	  font:inherit;font-size:12.5px;transition:.2s}
	.pzc-user .pz-hr-logout:hover{color:#e0564f;border-color:#e0564f}

	/* فرم */
	.pzc-wrap .pz-hr-card h3{font-size:17px;margin:0 0 18px;padding-bottom:13px;
	  border-bottom:1px solid var(--line)}
	.pzc-wrap label{display:block;font-size:12.5px;color:var(--muted);
	  margin-top:15px;margin-bottom:6px}
	.pzc-wrap label b{color:#e0564f;font-weight:400}
	.pzc-wrap label i{display:block;font-style:normal;font-size:11.5px;
	  color:var(--muted);margin-top:5px;opacity:.85}
	.pzc-wrap input,.pzc-wrap select,.pzc-wrap textarea{width:100%;padding:11px 14px;
	  font:inherit;font-size:14.5px;border:1px solid var(--line);border-radius:12px;
	  background:var(--bg);color:var(--ink);resize:vertical;transition:border-color .2s}
	/* 6.18.7.14 — کارفرما: «کادر شهرستان عریض‌تر از بقیه است». علت: width:100% +
	   padding بدون border-box → ~۳۰پیکسل سرریز از لیبل. فقط گرید پروفایل/فرم
	   اصلاح می‌شود تا دایره‌های رادیوی fac (که با !important تنظیم شده) دست‌نخورده بمانند. */
	.pzc-grid input,.pzc-grid select,.pzc-grid textarea{box-sizing:border-box}
	.pzc-wrap input:focus,.pzc-wrap select:focus,.pzc-wrap textarea:focus{
	  outline:2px solid var(--brand);outline-offset:1px;border-color:transparent}
	.pzc-wrap input.err,.pzc-wrap select.err,.pzc-wrap textarea.err{border-color:#e0564f}
	.pzc-wrap input:disabled{opacity:.6;cursor:not-allowed;
	  background:color-mix(in srgb,var(--ink) 8%,transparent)}
	.pzc-wrap ::placeholder{color:var(--muted);opacity:.6}

	/* 🎨 کشویی سفارشی حالا مشترک است — assets/css/pz-select.css (نسخه ۳.۴۵.۰) */
	/* 🐛 باگ ۵۹ — نسخه ۳.۴۱.۰
	   قبلاً «.pzc-code» بود و قاعدهٔ قوی‌ترِ «.pzc-wrap input»
	   (وزن ۰-۱-۱ در برابر ۰-۱-۰) آن را به ۱۴٫۵ پیکسل برمی‌گرداند؛
	   یعنی کادر کد هیچ‌وقت درشت دیده نمی‌شد، فقط فاصلهٔ ۱۰ پیکسلی
	   بی‌قواره می‌ماند. با افزودن .pzc-wrap وزن برابر و ترتیب
	   متأخر برنده می‌شود. */
	.pzc-wrap input.pzc-code{text-align:center;letter-spacing:8px;
	  font-size:22px;font-weight:700;padding-inline-start:22px}
	.pzc-sheba{letter-spacing:1.2px;font-weight:600}

	/* 🐛 باگ ۵۸ — نسخه ۳.۴۱.۰ — زوم ناگهانی آیفون
	   سافاری هر کادری را که فونتش کمتر از ۱۶ پیکسل باشد هنگام
	   لمس، زوم می‌کند و صفحه به‌هم‌ریخته می‌ماند. روی گوشی
	   دقیقاً ۱۶ می‌گذاریم؛ ظاهر کامپیوتر دست‌نخورده می‌ماند. */
	@media(max-width:820px){
	  .pzc-wrap input,.pzc-wrap select,.pzc-wrap textarea{font-size:16px}
	  .pzc-wrap input.pzc-code{font-size:22px}
	  .pzc-sel-search input{font-size:16px}
	  /* ۶.۱۸.۷.۲۳ — روی گوشی هم باید یک‌اندازه بمانند: قاعدهٔ گرید (۱۴٫۵px) قاعدهٔ
	     ضدزومِ بالا را خنثی می‌کرد و فقط کادرهای متنی ۱۶ می‌شدند. حالا هر دو
	     ۱۶ و ۴۶ — هم بدون زومِ آیفون، هم هم‌اندازه. */
	  html body .pzc-wrap{--pzc-ctl-h:46px}
	  html body .pzc-grid input,html body .pzc-grid select,html body .pzc-grid textarea,
	  /* قاعدهٔ بدونِ‌مدیای گرید هم ۱۴٫۵ را با !important نوشته؛ پس اینجا یک وزن
	     بالاتر لازم است (۰-۴-۰)، وگرنه روی گوشی کشو ۱۴٫۵ و ورودی ۱۶ می‌ماند. */
	  html body .pzc-wrap .pzc-grid .pzc-sel-btn,
	  html body .pz-hr-wrap .pzc-grid .pzc-sel-btn{font-size:16px !important}
	  html body .pzc-wrap .pzc-grid .pzc-sel-btn .tx,
	  html body .pz-hr-wrap .pzc-grid .pzc-sel-btn .tx{font-size:16px !important}
	}

	/* 6.18.7.20 — «همهٔ کادرها یک اندازه باشن». اندازه‌گیری نشان داد کادرها
	   هم‌عرض‌اند ولی هم‌اندازه نه: کشوی سفارشی از pz-select.css فونتِ ۱۴px و
	   min-height:42px و قابِ ۱٫۵px می‌گرفت، در حالی که کادرهای متنی ۱۴٫۵px با
	   قابِ ۱px و ارتفاعِ ۴۴px بودند. حالا همهٔ کنترل‌ها داخل گرید یک عدد دارند.
	   انتخابگرِ سه‌بخشی عمداً از `.pz-hr-wrap .pzc-sel-btn` در pz-select.css
	   قوی‌تر است تا ترتیبِ بارگذاری فایل‌ها نتیجه را عوض نکند. */
	/* 🐛 6.18.7.20 — تلهٔ گرید: ستونِ `1fr` در حقیقت `minmax(auto,1fr)` است و
	   می‌تواند از سهمِ مساوی پهن‌تر شود اگر محتوایش min-content بزرگ‌تری داشته
	   باشد. این همان چیزی است که یک کنترلِ یک سلول را کوتاه‌تر از بقیه نشان
	   می‌دهد. با min-width:0 هر سلول دقیقاً سهمِ مساوی می‌گیرد. */
	.pzc-grid > *{min-width:0}
	/* 6.18.7.23 — «همهٔ کادرها یک اندازه» فقط برای کادرهای متنی است؛ کشوها
	   قاعدهٔ خودشان را در بلوکِ زیرِ گرید می‌گیرند. یک متغیر برای ارتفاع، تا
	   هیچ‌کس دوباره دو عددِ متفاوت (۴۴ و ۴۶) ننویسد. */
	.pzc-wrap{--pzc-ctl-h:44px}
	/* چرا height و نه فقط min-height: اندازه‌گیری با مرورگر نشان داد ورودیِ متنی
	   ۴۵٫۸ و کشو ۴۴ می‌شد، چون ارتفاعِ محتوای input از (line-height + padding) می‌آمد
	   و از min-height بیشتر می‌زد. با یک `height` ثابت + padding عمودیِ صفر، هر دو
	   دقیقاً ۴۴ می‌شوند و متن عمودی وسط می‌نشیند. */
	.pzc-grid input,.pzc-grid select,.pzc-grid textarea{
	  width:100%;max-width:100%;box-sizing:border-box;
	  height:var(--pzc-ctl-h);min-height:var(--pzc-ctl-h);padding:0 14px;
	  font:inherit;font-size:14.5px;line-height:1.4;border:1px solid var(--line);border-radius:12px}
	.pzc-grid textarea{height:auto;min-height:78px;padding:10px 14px;line-height:1.7}
	/* چرا specificity بالا: `.pz-hr-wrap .pzc-sel-btn` در pz-select.css وزن ۰-۲-۰
	   دارد (min-height:46px · font-size:16px). اگر اینجا فقط `.pzc-grid .pzc-sel-btn`
	   بنویسیم، برندهٔ نهایی به ترتیبِ بارگذاریِ فایل‌ها بستگی پیدا می‌کند — همان
	   چیزی که در سایت یک‌بار ۴۴ و یک‌بار ۴۶ نشان داد. حالا ۰-۴-۰ و بی‌رقیب. */
	html body .pzc-grid .pzc-sel,
	html body .pzc-grid .pzc-sel-btn,
	html body .pz-hr-wrap .pzc-grid .pzc-sel,
	html body .pz-hr-wrap .pzc-grid .pzc-sel-btn{
	  width:100%;min-width:0;box-sizing:border-box}
	html body .pzc-grid .pzc-sel-btn,
	html body .pz-hr-wrap .pzc-grid .pzc-sel-btn{
	  min-height:var(--pzc-ctl-h) !important;height:auto !important;
	  padding:0 14px !important;
	  font-size:14.5px !important;line-height:1.5 !important;
	  border-width:1px !important;border-radius:12px !important}
	/* آیکنِ فلش هم‌اندازهٔ کنترل — وگرنه ارتفاعِ محتوا از ۴۴ بیشتر می‌شود */
	.pzc-grid .pzc-sel-btn svg{width:15px;height:15px;flex:0 0 15px}
	.pzc-grid textarea{min-height:0;resize:vertical}

	/* 6.18.7.19 — کارفرما: «عرضش زیاده… کل فرم». سه‌ستونه شد تا هر کادر
	   حدود یک‌سومِ کارت باشد، نه نصفِ صفحه. minmax(0,1fr) هم جلوی سرریزِ
	   ستون را می‌گیرد (۱fr خالی می‌تواند از محتوای بلند پهن‌تر شود). */
	.pzc-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0 18px}
	.pzc-grid .pzc-full{grid-column:1/-1}
	@media(max-width:1000px){.pzc-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
	@media(max-width:640px){.pzc-grid{grid-template-columns:1fr}}
	.pzc-lock input{opacity:.55}
	.pzc-telrow{display:flex;gap:9px}
	.pzc-telrow input:first-child{flex:1}
	.pzc-telrow input:last-child{flex:0 0 88px;text-align:center}

	/* دکمه — هماهنگ با دکمه‌های سایت */
	.pzc-btn{margin-top:20px;padding:13px 24px;border:0;border-radius:13px;cursor:pointer;
	  font:inherit;font-weight:700;font-size:14.5px;color:#eafff9;width:100%;
	  background:linear-gradient(135deg,var(--brand),var(--brand-3));
	  box-shadow:0 6px 18px color-mix(in srgb,var(--brand) 32%,transparent);
	  transition:filter .2s,transform .2s,box-shadow .2s}
	.pzc-btn:hover{filter:brightness(1.09);transform:translateY(-1px);
	  box-shadow:0 9px 24px color-mix(in srgb,var(--brand) 40%,transparent)}
	.pzc-btn:active{transform:translateY(0)}
	.pzc-btn:disabled{opacity:.55;cursor:default;transform:none;box-shadow:none}
	.pzc-btn.sm{width:auto;margin:0;padding:10px 20px;font-size:13.5px;
	  text-decoration:none;display:inline-block;text-align:center}
	.pzc-btn.xs{width:auto;margin:0;padding:7px 14px;font-size:12.5px;box-shadow:none}
	.pzc-btn.big{font-size:15.5px;padding:15px}
	.pzc-btn.ghost{background:transparent;border:1px solid var(--line);
	  color:var(--ink);box-shadow:none}
	.pzc-btn.ghost:hover{background:color-mix(in srgb,var(--brand) 13%,transparent);
	  border-color:var(--brand)}
	.pzc-btn.danger{background:transparent;border:1px solid rgba(224,86,79,.6);
	  color:#e0564f;box-shadow:none}
	html[data-theme="dark"] .pzc-btn.danger{color:#ff8f8f}
	.pzc-btn.danger:hover{background:rgba(224,86,79,.12)}
	/* ── نسخه ۳.۱۹.۰ — این دکمه هم کادر گرفت ──
	   خواستهٔ کارفرما: «دکمه … برگشت کادر ندارن» */
	.pzc-link{display:inline-flex;align-items:center;justify-content:center;gap:7px;
	  width:auto;margin:13px auto 0;padding:9px 18px;border-radius:12px;
	  background:transparent;border:1px solid var(--line);cursor:pointer;
	  font:inherit;font-size:13px;font-weight:600;color:var(--ink);
	  transition:border-color .2s,background .2s}
	.pzc-link:hover{border-color:var(--brand);
	  background:color-mix(in srgb,var(--brand) 9%,transparent)}
	.pzc-linkrow{display:flex;justify-content:center;gap:10px;flex-wrap:wrap}

	/* ── آیکون فلش SVG — جای ← و → متنی ──
	   خواستهٔ کارفرما: «svg هم خیلی بده درست ترش کن» */
	.pzc-ar{width:15px;height:15px;flex:0 0 auto;vertical-align:-2px;
	  stroke:currentColor;stroke-width:2.2;fill:none;
	  stroke-linecap:round;stroke-linejoin:round;
	  transition:transform .2s}
	.pzc-btn:hover .pzc-ar{transform:translateX(-3px)}
	.pzc-btn.ghost:hover .pzc-ar,
	.pzc-link:hover .pzc-ar{transform:translateX(3px)}
	.pzc-actions{display:flex;gap:11px;margin-top:26px}
	/* 🔧 ۳.۸۷.۰ — خواستهٔ کارفرما: «اون آخرش … و اینکه توهم هست»
	   فلشِ SVG و متن به هم چسبیده بودند (مثل «→مرحله قبل»).
	   با inline-flex و gap، فاصله در همهٔ دکمه‌های این نوار درست می‌شود
	   و متن هم دقیقاً وسط می‌ایستد — چه <button> باشد چه <a>. */
	.pzc-actions .pzc-btn{margin-top:0;display:inline-flex;
	  align-items:center;justify-content:center;gap:9px;
	  text-decoration:none;line-height:1.7}
	.pzc-actions .ghost{flex:0 0 auto;width:auto;padding:13px 20px}
	.pzc-actions .pzc-btn:not(.ghost){flex:1}

	.pzc-opt{font-size:11.5px;font-weight:400;color:var(--muted)}
	.pzc-note{margin:14px 0 0;font-size:13px;line-height:2;min-height:1px}
	.pzc-note.ok{color:#16ad76}
	.pzc-note.bad{color:#e0564f}
	html[data-theme="dark"] .pzc-note.bad{color:#ff8f8f}
	.pzc-sent{font-size:13.5px;color:var(--muted);margin:0 0 6px}
	.pzc-timer{display:block;margin-top:10px;font-size:12.5px;color:var(--muted)}
	.pzc-warn{background:rgba(245,166,35,.12);border:1px solid rgba(245,166,35,.42);
	  border-radius:12px;padding:12px 16px;font-size:13.5px;color:#c98a1f;margin:14px 0}
	html[data-theme="dark"] .pzc-warn{color:#f5bf63}

	/* ورود و بسته */
	.pzc-login,.pzc-closed{max-width:440px;margin-inline:auto;text-align:center}
	.pzc-login label,.pzc-closed label{text-align:right}

	/* خدمت در پروفایل */
	.pzc-serv{display:flex;align-items:center;gap:16px;padding:20px 22px;
	  background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);
	  margin-bottom:14px;box-shadow:var(--shadow);transition:border-color .22s,transform .22s}
	.pzc-serv:hover{border-color:color-mix(in srgb,var(--brand) 48%,transparent);
	  transform:translateY(-2px)}
	.pzc-serv.is-done{border-color:rgba(22,173,118,.5)}
	.pzc-serv-ico{width:52px;height:52px;border-radius:16px;flex:0 0 auto;display:grid;
	  place-items:center;font-size:25px;
	  background:color-mix(in srgb,var(--brand) 16%,transparent)}
	.pzc-serv-txt{flex:1;min-width:0}
	.pzc-serv-txt b{display:block;font-size:15.5px;margin-bottom:3px}
	.pzc-serv-txt span{display:block;font-size:12.5px;color:var(--muted)}
	.pzc-serv-txt .pzc-ok{color:#16ad76}

	/* 🏷 ۳.۸۷.۰ — نشان بیضیِ وضعیت کنار نام خدمت
	   🔴 گزینندهٔ «.pzc-serv-txt b .pzc-state» (۰-۲-۱) عمداً از
	   «.pzc-serv-txt span» (۰-۱-۱) قوی‌تر است، وگرنه display:block
	   آن را به خط بعد می‌انداخت. (درس ۳۶) */
	.pzc-serv-txt b .pzc-state{display:inline-block;margin-inline-start:9px;
	  padding:2px 11px;border-radius:999px;border:1px solid currentColor;
	  font-size:11.5px;font-weight:700;line-height:1.9;vertical-align:1px;
	  white-space:nowrap}
	.pzc-serv-txt b .pzc-state.none{color:#e0564f;
	  background:color-mix(in srgb,#e0564f 11%,transparent)}
	.pzc-serv-txt b .pzc-state.doing{color:#16ad76;
	  background:color-mix(in srgb,#16ad76 12%,transparent)}
	.pzc-serv-txt b .pzc-state.done{color:var(--muted);
	  background:color-mix(in srgb,var(--muted) 12%,transparent)}
	html[data-theme="dark"] .pzc-serv-txt b .pzc-state.none{color:#ff8f8f}
	html[data-theme="dark"] .pzc-serv-txt b .pzc-state.doing{color:#41d18f}
	html[data-theme="dark"] .pzc-serv-txt .pzc-ok{color:#41d18f}
	@media(max-width:560px){
	  .pzc-serv{flex-wrap:wrap}
	  .pzc-serv-txt{flex:1 1 100%;order:2}
	  .pzc-serv .pzc-btn.sm{order:3;width:100%}
	}
	.pzc-hint{display:flex;gap:11px;align-items:flex-start;margin-top:20px;
	  padding:14px 18px;border-radius:14px;
	  background:color-mix(in srgb,var(--ink) 5%,transparent)}
	.pzc-hint p{margin:0;font-size:13px;color:var(--muted)}

	/* نوار پیشرفت */
	.pzc-bar{height:7px;border-radius:5px;overflow:hidden;margin:9px 0 4px;
	  background:color-mix(in srgb,var(--ink) 12%,transparent)}
	.pzc-bar.sm{height:5px;max-width:250px}
	.pzc-bar i{display:block;height:100%;border-radius:5px;transition:width .45s ease;
	  background:linear-gradient(90deg,var(--brand),var(--brand-2))}

	/* ═══ نوار مرحله‌ها — سبک کربلا · نسخه ۳.۱۸.۰ ═══ */

	/* ── نسخه ۳.۱۹.۰ — «بازگشت به پروفایل» حالا دکمهٔ کادردار است ──
	   خواستهٔ کارفرما: «دکمه ویرایش پروفایل یا برگشت کادر ندارن» */
	.pzc-crumb{display:inline-flex;align-items:center;gap:7px;margin-bottom:18px;
	  padding:9px 16px;border-radius:12px;font-size:13.5px;font-weight:600;
	  text-decoration:none;color:var(--ink);background:var(--surface);
	  border:1.5px solid var(--line);
	  transition:border-color .2s,background .2s,transform .2s}
	html[data-theme="light"] .pzc-crumb,
	html[data-theme="light"] .pzc-link,
	html[data-theme="light"] .pzc-btn.ghost,
	html[data-theme="light"] .pzc-edit,
	html[data-theme="light"] .pzc-user .pz-hr-logout{
	  border:1.5px solid rgba(19,92,125,.42);
	  background:#f4fafb;
	}
	html[data-theme="light"] .pzc-wrap input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]),
	html[data-theme="light"] .pzc-wrap textarea,
	html[data-theme="light"] .pzc-wrap select:not([data-pzc-sel]){
	  border:1.5px solid rgba(19,92,125,.42);
	  background-color:#f6fbfc;
	}
	html[data-theme="light"] .pzc-serv,
	html[data-theme="light"] .pzc-stepsbox,
	html[data-theme="light"] .pzc-doc,
	html[data-theme="light"] .pzc-doc-box,
	html[data-theme="light"] .pzc-rev,
	html[data-theme="light"] .pzc-copyrow code{
	  border-color:rgba(19,92,125,.34);
	}
	.pzc-crumb:hover{border-color:var(--brand);transform:translateX(3px);
	  background:color-mix(in srgb,var(--brand) 8%,transparent)}
	.pzc-crumb svg{width:15px;height:15px;flex:0 0 auto;stroke:currentColor;
	  stroke-width:2.2;fill:none;stroke-linecap:round;stroke-linejoin:round}

	/* ── کادر دور نوار مرحله‌ها ── */
	.pzc-stepsbox{border:1px solid var(--line);border-radius:18px;
	  background:var(--surface);padding:22px 14px 16px;margin-bottom:26px}

	.pzc-steps{display:flex;align-items:flex-start;justify-content:center;
	  margin:0 auto;max-width:660px;padding:0 6px}
	.pzc-step-i{flex:1 1 0;text-align:center;position:relative;min-width:0;
	  background:transparent;border:0;cursor:pointer;font:inherit;padding:0}

	/* خط‌چین رابط — خالی تا وقتی نرسیده */
	.pzc-step-i::before{content:"";position:absolute;top:19px;right:50%;width:100%;
	  height:0;border-top:3px dashed var(--line);border-radius:3px;transition:border-color .4s}
	.pzc-step-i:last-child::before{display:none}
	/* وقتی رسید — خط پیوسته و سبز */
	.pzc-step-i.done::before{border-top-style:solid;border-top-color:var(--brand)}

	.pzc-dot{position:relative;z-index:1;width:38px;height:38px;margin:0 auto 9px;
	  border-radius:50%;display:grid;place-items:center;background:var(--surface);
	  border:2.5px solid var(--line);color:var(--muted);font-size:14.5px;font-weight:700;
	  transition:background .35s,border-color .35s,color .35s,transform .35s}

	.pzc-step-i.on .pzc-dot{background:linear-gradient(135deg,var(--brand),var(--brand-3));
	  border-color:var(--brand);color:#fff;transform:scale(1.14);
	  box-shadow:0 6px 18px rgba(46,159,139,.34)}
	.pzc-step-i.done .pzc-dot{background:var(--brand);border-color:var(--brand);color:#fff}

	.pzc-slabel{display:block;font-size:12.5px;color:var(--muted);line-height:1.7;
	  transition:color .35s;padding:0 3px}
	.pzc-step-i.on .pzc-slabel{color:var(--brand);font-weight:700}
	html[data-theme="dark"] .pzc-step-i.on .pzc-slabel{color:var(--brand-2)}
	.pzc-step-i.done .pzc-slabel{color:var(--ink)}

	/* 🔒 باگ ۴۲ — نسخه ۳.۱۹.۰ · مرحلهٔ قفل
	   کاربر باید ببیند که هنوز باز نشده، نه اینکه کلیک
	   کند و هیچ اتفاقی نیفتد. */
	.pzc-step-i.locked{cursor:not-allowed}
	.pzc-step-i.locked .pzc-dot{opacity:.42;border-style:dashed}
	.pzc-step-i.locked .pzc-slabel{opacity:.42}
	.pzc-step-i.locked:hover .pzc-dot{border-color:#e0564f;opacity:.62}

	@media(max-width:560px){
	  .pzc-slabel{font-size:10.5px}
	  .pzc-dot{width:32px;height:32px;font-size:13px}
	  .pzc-step-i::before{top:16px}
	}

	.pzc-locked{display:flex;align-items:center;gap:13px;flex-wrap:wrap;padding:16px 20px;
	  border-radius:15px;margin-bottom:18px;background:rgba(22,173,118,.11);
	  border:1px solid rgba(22,173,118,.42)}
	.pzc-locked b{font-size:14.5px;color:#16ad76}
	html[data-theme="dark"] .pzc-locked b{color:#41d18f}
	.pzc-locked span{flex:1;font-size:13px;color:var(--muted)}

	/* مدارک */
	.pzc-docs{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:8px}
	.pzc-docs.one{grid-template-columns:1fr;max-width:360px}
	@media(max-width:640px){.pzc-docs{grid-template-columns:1fr}}
	.pzc-doc{border:2px dashed var(--line);border-radius:16px;padding:15px;
	  transition:border-color .22s,background .22s}
	.pzc-doc:hover{border-color:color-mix(in srgb,var(--brand) 40%,transparent)}
	.pzc-doc.has{border-style:solid;border-color:rgba(22,173,118,.55);
	  background:color-mix(in srgb,#16ad76 5%,transparent)}
	.pzc-doc-top{display:flex;align-items:center;justify-content:space-between;gap:9px;
	  margin-bottom:11px}
	.pzc-doc-top b{font-size:13.5px}
	.pzc-doc-top code{font-size:11px;padding:3px 9px;border-radius:7px;
	  background:color-mix(in srgb,var(--ink) 10%,transparent);
	  color:var(--muted);direction:ltr;font-family:Consolas,monospace}
	.pzc-req{color:#e0564f}
	.pzc-doc-box{height:150px;border-radius:12px;display:grid;place-items:center;
	  overflow:hidden;background:var(--bg);border:1px solid var(--line)}
	.pzc-doc-ph{text-align:center;font-size:12.5px;color:var(--muted);line-height:2.3}
	.pzc-thumb{max-width:100%;max-height:150px;object-fit:contain;display:block}
	.pzc-doc-act{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap}
	.pzc-doc-act .pzc-btn{flex:1;min-width:0}
	.pzc-doc-act .danger{flex:0 0 auto}
	.pzc-doc-msg{display:block;margin-top:9px;font-size:11.5px;color:var(--muted)}
	.pzc-doc-msg.ok{color:#16ad76}
	.pzc-doc-msg.bad{color:#e0564f}
	html[data-theme="dark"] .pzc-doc-msg.bad{color:#ff8f8f}

	/* پرداخت */
	.pzc-pay{padding:20px 22px;border-radius:16px;margin-bottom:20px;
	  background:color-mix(in srgb,var(--brand) 9%,transparent);
	  border:1px solid color-mix(in srgb,var(--brand) 32%,transparent)}
	.pzc-pay-row{display:flex;align-items:center;justify-content:space-between;gap:14px;
	  flex-wrap:wrap}
	.pzc-pay-row>span{font-size:13.5px;color:var(--muted)}
	.pzc-amount{display:flex;align-items:center;gap:9px}
	.pzc-amount input{width:210px;font-size:18px;font-weight:700;text-align:center;
	  padding:10px 12px;margin:0}
	.pzc-amount b{font-size:13.5px;color:var(--muted)}
	.pzc-dest{margin-top:17px;padding-top:16px;border-top:1px solid var(--line)}
	.pzc-dest>span{display:block;font-size:13px;color:var(--muted);margin-bottom:8px}
	.pzc-copyrow{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
	.pzc-copyrow code{flex:1;min-width:200px;padding:11px 14px;border-radius:11px;
	  font-size:14px;letter-spacing:1.2px;direction:ltr;font-family:Consolas,monospace;
	  background:var(--bg);border:1px solid var(--line)}

	/* بازبینی */
	.pzc-rev{border:1px solid var(--line);border-radius:15px;padding:16px 18px;
	  margin-bottom:14px;background:color-mix(in srgb,var(--ink) 3%,transparent)}
	.pzc-rev-h{display:flex;align-items:center;justify-content:space-between;gap:11px;
	  margin-bottom:12px;padding-bottom:11px;border-bottom:1px solid var(--line)}
	.pzc-rev-h b{font-size:14px}
	.pzc-edit{background:transparent;border:1px solid var(--line);border-radius:10px;
	  cursor:pointer;font:inherit;font-size:12.5px;padding:6px 14px;
	  color:var(--brand);transition:.2s}
	html[data-theme="dark"] .pzc-edit{color:var(--brand-2)}
	.pzc-edit:hover{border-color:var(--brand);
	  background:color-mix(in srgb,var(--brand) 12%,transparent)}
	.pzc-kv{display:grid;grid-template-columns:auto 1fr;gap:7px 16px;font-size:13px;margin:0}
	.pzc-kv dt{color:var(--muted);white-space:nowrap}
	.pzc-kv dd{margin:0;overflow-wrap:anywhere}
	.pzc-kv dd.empty{color:#e0564f}
	html[data-theme="dark"] .pzc-kv dd.empty{color:#ff8f8f}
	.pzc-revdocs{display:grid;grid-template-columns:repeat(auto-fit,minmax(118px,1fr));gap:12px}
	.pzc-revdoc{text-align:center;font-size:11.5px;color:var(--muted)}
	.pzc-revdoc img{width:100%;height:88px;object-fit:cover;border-radius:11px;
	  display:block;margin-bottom:6px;border:1px solid var(--line)}
	.pzc-revdoc .no{height:88px;border-radius:11px;display:grid;place-items:center;
	  margin-bottom:6px;color:#e0564f;font-size:21px;border:2px dashed rgba(224,86,79,.45)}
	html[data-theme="dark"] .pzc-revdoc .no{color:#ff8f8f}

	/* ═══ هشدار کوتاه — نسخه ۳.۲۰.۰ ═══
	   خواستهٔ کارفرما: «فقط یک هشدار چند ثانیه … فقط نوشته
	   باشه اطلاعات شما کامل نمی باشد زیرش دکمه تکمیل اطلاعات»
	   → بدون درصد · بدون نوار · بدون فهرست */
	/* 🔴 نسخه ۳.۲۴.۰ — کوچک‌تر شد
	   خواستهٔ کارفرما: «همونجا جاش درسته فقط کوچیکتر بشه
	   چون روی پیام هست»
	   عرض ۲۷۰ → ۲۱۰ · فاصلهٔ داخلی کمتر · کمی پایین‌تر */
	.pzc-alert{position:fixed;top:calc(var(--hdr-top-h,70px) + var(--hdr-sub-h,46px) + 52px);
	  right:16px;left:auto;width:min(210px,calc(100vw - 28px));z-index:55;
	  padding:11px 13px;border-radius:13px;background:var(--surface);
	  border:1px solid rgba(245,166,35,.45);box-shadow:var(--shadow-lg);
	  animation:pzcIn .4s ease both;transition:opacity .5s,transform .5s}
	@keyframes pzcIn{from{opacity:0;transform:translateX(22px)}to{opacity:1;transform:none}}
	/* محو شدن نرم پس از پایان زمان */
	.pzc-alert.fade{opacity:0;transform:translateX(22px);pointer-events:none}
	.pzc-alert b{display:block;font-size:12.5px;color:#c98a1f;
	  margin:0 0 9px;padding-inline-end:18px;line-height:1.7}
	html[data-theme="dark"] .pzc-alert b{color:#f5bf63}
	.pzc-alert-x{position:absolute;top:5px;left:6px;background:transparent;border:0;
	  cursor:pointer;font-size:17px;line-height:1;color:var(--muted);padding:2px 6px}
	.pzc-alert-x:hover{color:#e0564f}
	.pzc-alert-go{display:block;padding:7px;border-radius:9px;
	  text-align:center;font-size:12px;font-weight:700;color:#eafff9;
	  text-decoration:none;
	  background:linear-gradient(135deg,var(--brand),var(--brand-3));
	  transition:filter .2s}
	.pzc-alert-go:hover{filter:brightness(1.09)}
	@media(max-width:820px){
	  .pzc-alert{top:auto;bottom:calc(var(--cw-size,54px) + 40px);right:14px;left:14px;width:auto}
	}
	/* کاربرانی که حرکت کمتر می‌خواهند */
	@media(prefers-reduced-motion:reduce){
	  .pzc-alert{animation:none;transition:none}
	}


	/* ═══ کارت بزرگ پروفایل — نسخه ۳.۱۶.۰ ═══ */
	/* 🎨 نسخه ۳.۸۹.۰ — کادر سبز پروفایل با کارت «یکی» شد
	 *
	 * خواستهٔ کارفرما: «کادر سبز پروفایل رو هم گرادیان بزار یکی بشه».
	 *
	 * 🔴 باگِ پیدا شده: `.pzc-profile{padding:0}` هیچ‌وقت اثر نداشت،
	 * چون `.pz-hr-card{padding:34px 32px}` در فایل hr.css با همان
	 * وزنِ گزیننده (۰-۱-۰) ولی **بعد از** این شیوه‌نامه بارگذاری
	 * می‌شد و برنده بود. اندازه‌گیری در مرورگر: عرض کارت ۸۶۰ ولی
	 * عرض سربرگ ۷۹۴ → ۶۶ پیکسل تورفتگی، که کادر سبز را مثل یک
	 * تکهٔ جدا وسط کارت نشان می‌داد.
	 *
	 * درمان: گزینندهٔ `.pz-hr-card.pzc-profile` (۰-۲-۰) که قوی‌تر است.
	 * (همان درس ۳۶ دربارهٔ وزن گزیننده)
	 */
	.pzc-profile{overflow:hidden}
	.pz-hr-card.pzc-profile{padding:0}
	.pzc-pf-head{display:flex;align-items:center;gap:18px;padding:30px 32px 32px;
	  background:linear-gradient(145deg,
	    color-mix(in srgb,var(--brand) 30%,transparent) 0%,
	    color-mix(in srgb,var(--brand-3) 17%,transparent) 48%,
	    transparent 100%);
	  border-bottom:0;flex-wrap:wrap}
	.pzc-pf-av{width:68px;height:68px;border-radius:50%;flex:0 0 auto;display:grid;
	  place-items:center;font-size:29px;font-weight:800;color:#eafff9;
	  background:linear-gradient(135deg,var(--brand),var(--brand-3));
	  box-shadow:0 8px 22px color-mix(in srgb,var(--brand) 40%,transparent)}
	.pzc-pf-id{flex:1;min-width:150px}
	.pzc-pf-id h2{margin:0 0 7px;font-size:21px}
	.pzc-pf-badge{display:inline-block;font-size:12px;padding:4px 13px;border-radius:20px}
	.pzc-pf-badge.ok{background:rgba(22,173,118,.18);color:#16ad76}
	.pzc-pf-badge.wait{background:rgba(245,166,35,.18);color:#c98a1f}
	html[data-theme="dark"] .pzc-pf-badge.ok{color:#41d18f}
	html[data-theme="dark"] .pzc-pf-badge.wait{color:#f5bf63}

	/* حلقهٔ درصد */
	/* 🎯 نسخه ۳.۸۸.۰ — وسط‌چین کردن درست عدد و برچسب
	 *
	 * خواستهٔ کارفرما: «این دایره‌اش رو درست کن خیلی بده،
	 * ۱۰۰ خیلی بالا تو کادره».
	 *
	 * 🔴 علت باگ: display:grid با place-items:center دو فرزند را در
	 * **دو ردیف** می‌چیند و هر کدام را وسطِ ردیف خودش می‌گذارد — پس
	 * عدد می‌رفت نیمهٔ بالا و برچسب نیمهٔ پایین و از هم دور می‌افتادند.
	 * با flex ستونی، هر دو با هم وسط دایره می‌نشینند.
	 */
	.pzc-pf-ring{width:84px;height:84px;border-radius:50%;flex:0 0 auto;
	  display:flex;flex-direction:column;align-items:center;justify-content:center;
	  gap:0;line-height:1;text-align:center;position:relative;
	  background:conic-gradient(var(--brand) calc(var(--p)*1%),
	    color-mix(in srgb,var(--ink) 12%,transparent) 0)}
	.pzc-pf-ring::before{content:"";position:absolute;inset:7px;border-radius:50%;
	  background:var(--surface)}
	.pzc-pf-ring b{position:relative;font-size:16.5px;line-height:1.05;
	  letter-spacing:-.3px;color:var(--brand)}
	html[data-theme="dark"] .pzc-pf-ring b{color:var(--brand-2)}
	.pzc-pf-ring span{position:relative;display:block;margin-top:2px;
	  font-size:9.5px;line-height:1.1;color:var(--muted)}

	.pzc-pf-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));
	  gap:1px;background:var(--line)}
	.pzc-pf-item{padding:15px 20px;background:var(--surface)}
	.pzc-pf-item span{display:block;font-size:11.5px;color:var(--muted);margin-bottom:4px}
	.pzc-pf-item b{font-size:14px;overflow-wrap:anywhere}

	/* فهرست موارد ناقص */
	.pzc-pf-todo{padding:20px 24px;border-top:1px solid var(--line);
	  background:color-mix(in srgb,#f5a623 7%,transparent)}
	.pzc-pf-todo-h{display:flex;align-items:center;justify-content:space-between;
	  gap:11px;flex-wrap:wrap;margin-bottom:11px}
	.pzc-pf-todo-h b{font-size:14.5px;color:#c98a1f}
	html[data-theme="dark"] .pzc-pf-todo-h b{color:#f5bf63}
	.pzc-pf-todo-h span{font-size:12.5px;color:var(--muted)}
	/* نسخه ۳.۲۰.۰ — درصد کوتاه جای فهرست بلند */
	.pzc-pf-pc{display:block;margin:9px 0 15px;font-size:12.5px;color:var(--muted)}
	.pzc-pf-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));
	  gap:6px 16px;margin:14px 0 18px;padding:0;list-style:none}
	.pzc-pf-list li{position:relative;padding-right:19px;font-size:12.5px;color:var(--muted)}
	.pzc-pf-list li::before{content:"○";position:absolute;right:0;top:0;
	  color:#c98a1f;font-size:11px}
	html[data-theme="dark"] .pzc-pf-list li::before{color:#f5bf63}

	.pzc-pf-ok{display:flex;align-items:center;gap:14px;padding:20px 24px;
	  border-top:1px solid var(--line);background:color-mix(in srgb,#16ad76 8%,transparent)}
	.pzc-pf-ok>span{font-size:27px}
	.pzc-pf-ok b{display:block;font-size:14.5px;color:#16ad76}
	html[data-theme="dark"] .pzc-pf-ok b{color:#41d18f}
	.pzc-pf-ok div span{display:block;font-size:12px;color:var(--muted);margin-top:3px}

	.pzc-sec-title{font-size:16px;margin:26px 0 13px;color:var(--ink)}

	@media(max-width:560px){
	  .pzc-pf-head{padding:20px;gap:14px}
	  .pzc-pf-av{width:56px;height:56px;font-size:24px}
	  .pzc-pf-ring{width:68px;height:68px}
	  .pzc-pf-id h2{font-size:18px}
	}

	/* ═══ مرحله ۴ — دو کادر هم‌اندازه — نسخه ۳.۱۶.۰ ═══ */
	.pzc-pay2{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:8px}
	@media(max-width:760px){.pzc-pay2{grid-template-columns:1fr}}
	.pzc-paybox{border:1px solid var(--line);border-radius:16px;padding:18px 20px;
	  background:color-mix(in srgb,var(--ink) 3%,transparent);display:flex;
	  flex-direction:column}
	.pzc-paybox-h{font-size:14px;font-weight:700;margin-bottom:14px;padding-bottom:11px;
	  border-bottom:1px solid var(--line)}
	.pzc-paybox .pzc-amount{display:flex;align-items:center;gap:9px;margin-top:2px}
	.pzc-paybox .pzc-amount input{flex:1;font-size:17px;font-weight:700;text-align:center;
	  padding:11px}
	.pzc-paybox .pzc-amount b{font-size:13px;color:var(--muted);flex:0 0 auto}
	.pzc-amt-txt{display:block;margin-top:8px;font-size:12.5px;color:var(--muted)}
	.pzc-paybox .pzc-dest{margin-top:auto;padding-top:16px}
	.pzc-paybox .pzc-doc{border:0;padding:0}
	.pzc-paybox .pzc-doc-top{margin-bottom:10px}
	.pzc-warn.sm{padding:10px 13px;font-size:12.5px;margin:14px 0 0}


	/* ═══ کارت مشخصات در مرحله ۱ — نسخه ۳.۱۷.۰ ═══ */
	.pzc-idcard{border:1px solid var(--line);border-radius:15px;overflow:hidden;
	  margin-bottom:22px;background:color-mix(in srgb,var(--ink) 4%,transparent)}
	.pzc-idcard-h{display:flex;align-items:center;justify-content:space-between;
	  gap:11px;flex-wrap:wrap;padding:13px 18px;border-bottom:1px solid var(--line);
	  background:color-mix(in srgb,var(--brand) 8%,transparent)}
	.pzc-idcard-h b{font-size:13.5px}
	/* نسخه ۳.۱۹.۰ — «ویرایش در پروفایل» کادر گرفت */
	.pzc-idcard-h a{display:inline-flex;align-items:center;gap:6px;
	  font-size:12.5px;font-weight:600;text-decoration:none;color:var(--ink);
	  padding:6px 13px;border-radius:10px;border:1px solid var(--line);
	  background:var(--surface);transition:border-color .2s,background .2s}
	.pzc-idcard-h a:hover{border-color:var(--brand);
	  background:color-mix(in srgb,var(--brand) 9%,transparent)}
	html[data-theme="dark"] .pzc-idcard-h a{color:var(--ink)}
	.pzc-idcard-g{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));
	  gap:1px;background:var(--line)}
	.pzc-idcard-g>div{padding:12px 16px;background:var(--surface)}
	.pzc-idcard-g span{display:block;font-size:11px;color:var(--muted);margin-bottom:3px}
	.pzc-idcard-g b{font-size:13.5px;overflow-wrap:anywhere}
	.pzc-idcard-warn{margin:0;padding:11px 18px;font-size:12.5px;
	  background:rgba(245,166,35,.12);color:#c98a1f;
	  border-top:1px solid rgba(245,166,35,.3)}
	html[data-theme="dark"] .pzc-idcard-warn{color:#f5bf63}
	.pzc-idcard-warn a{color:inherit;text-decoration:underline}

	/* دکمهٔ پروفایل کنار خروج */
	.pzc-profile-btn{display:inline-block;text-decoration:none;white-space:nowrap}
	.pzc-profile-btn:hover{color:var(--brand)!important;border-color:var(--brand)!important}
	html[data-theme="dark"] .pzc-profile-btn:hover{color:var(--brand-2)!important}

	/* صفحهٔ اطلاعات شخصی */
	.pzc-okbox{background:rgba(22,173,118,.12);border:1px solid rgba(22,173,118,.4);
	  border-radius:12px;padding:12px 16px;font-size:13.5px;color:#16ad76;margin:14px 0}
	html[data-theme="dark"] .pzc-okbox{color:#41d18f}
	/* پیام گذرای ۵ ثانیه‌ای — نسخه ۳.۲۵.۰ */
	.pzc-flash{transition:opacity .45s ease,transform .45s ease}
	.pzc-flash.fade{opacity:0;transform:translateY(-6px);pointer-events:none}
	@media (prefers-reduced-motion:reduce){.pzc-flash{transition:none}}
	.pzc-subtitle{font-size:14.5px;margin:26px 0 4px;padding-top:18px;
	  border-top:1px solid var(--line);color:var(--ink)}
	.pzc-help{margin-top:24px;padding:16px 19px;border-radius:13px;
	  background:color-mix(in srgb,var(--ink) 5%,transparent)}
	.pzc-help b{display:block;font-size:13.5px;margin-bottom:7px}
	.pzc-help p{margin:0 0 7px;font-size:12.5px;color:var(--muted);line-height:2}
	.pzc-help p:last-child{margin-bottom:0}

	@media print{.pzc-alert,.pzc-actions,.pzc-steps,.pzc-user{display:none!important}}

	/* ═══ 🔄 دکمه‌های چرخش تصویر — نسخه ۳.۴۴.۰ ═══ */
	.pzc-doc-act .rot{flex:0 0 auto;min-width:40px;font-size:16px;line-height:1}
	.pzc-doc-act .rot[hidden]{display:none}
	.pzc-doc-act .rot:disabled{opacity:.5}

	/* ═══ 🖨 برگهٔ چاپ خلاصه — نسخه ۳.۴۴.۰ ═══
	   خواستهٔ کارفرما: «یدونه دکمه چاپ هم براش بزاری».
	   روی صفحه پنهان است؛ فقط هنگام چاپ دیده می‌شود و
	   بقیهٔ صفحه (منو، هدر، ویجت تماس، دکمه‌ها) کنار می‌رود. */
	.pzc-print{display:none}

	@media print{
	  body.pzc-printing > *{display:none !important}
	  body.pzc-printing > .pzc-print{display:block !important}
	  body.pzc-printing .pzc-print{
	    color:#000;background:#fff;font-size:12pt;line-height:1.9;padding:0;margin:0}
	  .pzc-print-head{border-bottom:2px solid #000;padding-bottom:10px;margin-bottom:16px}
	  .pzc-print-head b{display:block;font-size:16pt}
	  .pzc-print-head span{display:block;font-size:10.5pt;margin-top:4px}
	  .pzc-print-body .pzc-rev{border:1px solid #999;border-radius:6px;
	    padding:10px 12px;margin-bottom:12px;break-inside:avoid;page-break-inside:avoid}
	  .pzc-print-body .pzc-rev-h{font-size:12.5pt;font-weight:700;
	    border-bottom:1px solid #bbb;padding-bottom:5px;margin-bottom:8px}
	  .pzc-print-body .pzc-kv{display:grid;grid-template-columns:auto 1fr;
	    gap:4px 14px;margin:0}
	  .pzc-print-body .pzc-kv dt{font-weight:700;color:#000}
	  .pzc-print-body .pzc-kv dd{margin:0;color:#222}
	  .pzc-print-body .pzc-kv dd.empty{color:#777}
	  .pzc-print-body img{max-height:150px;filter:none}
	  .pzc-print-foot{margin-top:18px;border-top:1px dashed #999;
	    padding-top:8px;font-size:9.5pt;color:#444}
	  @page{margin:14mm}
	}
	';
}


function pz_car_js() {
	return <<<'JS'
(function(){
'use strict';
var C = window.PZC || {};
var $ = function(s,r){ return (r||document).querySelector(s); };
var $$ = function(s,r){ return Array.prototype.slice.call((r||document).querySelectorAll(s)); };

/* نسخه ۳.۱۹.۰ — اعداد لاتین می‌مانند.
   نام fa() نگه داشته شد چون ۳ جا صدا زده می‌شود و
   تغییر نام ریسک خطای تایپی داشت. */
function fa(n){ return String(n); }
function en(s){ return String(s||'').replace(/[۰-۹]/g,function(d){ return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); })
                                    .replace(/[٠-٩]/g,function(d){ return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }); }

function post(action, data, done, fail){
	var fd = new FormData();
	fd.append('action', action);
	fd.append('nonce', C.nonce);
	if (data instanceof FormData) {
		data.forEach(function(v,k){ fd.append(k,v); });
	} else {
		Object.keys(data||{}).forEach(function(k){ fd.append(k, data[k]); });
	}
	return fetch(C.ajax, {method:'POST', body:fd, credentials:'same-origin'})
		.then(function(r){ return r.json(); })
		.then(function(res){
			var d = res.data || {};
			if (res.success) { done(d); }
			else {
				if (d.login) { location.href = C.home; return; }
				fail(d);
			}
		})
		.catch(function(){ fail({msg:'ارتباط با سرور برقرار نشد.'}); });
}

function note(el, msg, kind){
	if (!el) return;
	el.className = 'pzc-note' + (kind ? ' ' + kind : '');
	el.textContent = msg || '';
}

/* ═══ خروج ═══ */
var out = $('#pzcOut');
if (out) out.addEventListener('click', function(){
	if (!confirm('از سامانه خارج می‌شوید؟')) return;
	post('pz_car_logout', {}, function(d){ location.href = d.redirect || C.home; },
		function(){ location.href = C.home; });
});

/* ═══════════ ورود ═══════════ */
var s1 = $('#pzcS1'), s2 = $('#pzcS2');
if (s1) {
	var nid = $('#pzcNid'), mob = $('#pzcMob'), nt = $('#pzcNote'),
	    send = $('#pzcSend'), code = $('#pzcCode'), ver = $('#pzcVerify'),
	    back = $('#pzcBack'), resend = $('#pzcResend'), timer = $('#pzcTimer'),
	    have = $('#pzcHave');

	/* 🔢 نسخه ۳.۴۱.۰ — باگ ۵۷
	   طول کد از سرور می‌آید، دیگر عدد ۶ سخت‌نوشته نیست. */
	var CODELEN = Math.max(4, Math.min(8, parseInt(C.codelen, 10) || 5));
	var WAITSEC = Math.max(30, Math.min(600, parseInt(C.wait, 10) || 120));

	/* 💾 نسخه ۳.۴۱.۰ — باگ ۵۶ (حافظهٔ مرحلهٔ ورود)
	   روی گوشی کاربر می‌رود پیامک را بخواند و برمی‌گردد؛ چون
	   صفحه no-store است دوباره بارگذاری می‌شود و مرحلهٔ کد از
	   بین می‌رفت. حالا فقط تا بسته شدن همان زبانه (sessionStorage)
	   نگه داشته می‌شود و بلافاصله بعد از ورود پاک می‌شود. */
	var SKEY = 'pzcLogin';
	function stSave(masked, until){
		try { sessionStorage.setItem(SKEY, JSON.stringify({
			n: nid.value, m: mob.value, k: masked || '', u: until || 0
		})); } catch(e){}
	}
	function stClear(){ try { sessionStorage.removeItem(SKEY); } catch(e){} }
	function stLoad(){
		try { return JSON.parse(sessionStorage.getItem(SKEY) || 'null'); }
		catch(e){ return null; }
	}

	[nid, mob, code].forEach(function(f){
		if (!f) return;
		f.addEventListener('input', function(){
			f.value = en(f.value).replace(/\D/g,'');
			f.classList.remove('err');
		});
		f.addEventListener('keydown', function(e){
			if (e.key === 'Enter') {
				e.preventDefault();
				(f === code ? ver : send).click();
			}
		});
	});

	/* 🔴 نسخه ۳.۴۰.۰ — هشدار «نشست به اتمام رسید» فقط مرحلهٔ اول
	   خواستهٔ کارفرما: «فقط برای همون صفحه اول باشه».
	   ضمناً نشانهٔ expired از نوار نشانی پاک می‌شود تا با F5 نیاید. */
	function hideExpired(){
		var w = document.querySelector('.pzc-login .pzc-warn');
		if (w) w.style.display = 'none';
		if (window.history && history.replaceState &&
		    location.search.indexOf('expired=') !== -1) {
			history.replaceState(null, '',
				location.href.replace(/([?&])expired=1&?/, '$1').replace(/[?&]$/, ''));
		}
	}

	var tick = null;
	function countdown(sec){
		clearInterval(tick);
		/* نسخه ۳.۴۱.۰ — اگر زمانی باقی نمانده، همان لحظه دکمهٔ
		   «ارسال دوباره» باز باشد (قبلاً یک ثانیه طول می‌کشید). */
		if (sec <= 0) {
			if (timer) timer.textContent = '';
			if (resend) resend.hidden = false;
			return;
		}
		if (resend) resend.hidden = true;
		tick = setInterval(function(){
			sec--;
			if (sec <= 0) {
				clearInterval(tick);
				if (timer) timer.textContent = '';
				if (resend) resend.hidden = false;
			} else if (timer) {
				timer.textContent = 'ارسال دوباره تا ' + fa(sec) + ' ثانیه';
			}
		}, 1000);
	}

	/* 🐛 باگ ۵۶ — نسخه ۳.۴۱.۰
	   یک در ورودیِ واحد به «مرحلهٔ کد». هرجا لازم شد — چه پیامک
	   تازه رفته باشد، چه سرور گفته باشد «کد قبلی هنوز معتبر است»،
	   چه کاربر خودش دکمهٔ «کد را قبلاً گرفته‌ام» را زده باشد —
	   از همین‌جا رد می‌شود، پس دیگر هیچ مسیری به بن‌بست نمی‌رسد. */
	function goStep2(masked, left, focusIt){
		s1.hidden = true; s2.hidden = false;
		hideExpired();   /* ۳.۴۰.۰ */
		var m = $('#pzcMasked');
		if (m && masked) m.textContent = masked;
		countdown(left > 0 ? left : 0);
		stSave(masked || (m ? m.textContent : ''), left > 0 ? (Date.now() + left * 1000) : 0);
		if (focusIt !== false) setTimeout(function(){ code.focus(); }, 80);
	}

	function doSend(){
		note(nt, '');
		if (nid.value.length !== 10) { nid.classList.add('err'); note(nt,'کد ملی باید 10 رقم باشد.','bad'); return; }
		if (mob.value.length < 10)   { mob.classList.add('err'); note(nt,'شماره همراه را درست وارد کنید.','bad'); return; }

		send.disabled = true; send.textContent = 'در حال ارسال…';
		post('pz_car_send_code', {nid:nid.value, mobile:mob.value}, function(d){
			send.disabled = false; send.textContent = 'دریافت کد تأیید';
			note(nt, d.msg, 'ok');
			goStep2(d.masked, parseInt(d.left, 10) || WAITSEC);
		}, function(d){
			send.disabled = false; send.textContent = 'دریافت کد تأیید';
			note(nt, d.msg, 'bad');

			/* 🔴 قلب رفع باگ ۵۶:
			   سرور می‌گوید «کد قبلی هنوز معتبر است» — یعنی کاربر
			   کد را روی گوشی دارد. پس به‌جای رها کردنش در مرحلهٔ
			   اول (که بی‌نهایت همین پیام را می‌گرفت)، می‌بریمش
			   سر کادر کد. */
			if (d.wait) {
				note(nt, d.msg, 'ok');
				goStep2(d.masked, parseInt(d.left, 10) || 0);
				return;
			}

			if (d.field === 'nid') nid.classList.add('err');
			if (d.field === 'mobile') mob.classList.add('err');
		});
	}

	/* دکمهٔ «کد را قبلاً گرفته‌ام» — بدون درخواست پیامک تازه */
	if (have) have.addEventListener('click', function(){
		note(nt, '');
		if (nid.value.length !== 10) { nid.classList.add('err'); note(nt,'اول کد ملی را کامل وارد کنید.','bad'); return; }
		if (mob.value.length < 10)   { mob.classList.add('err'); note(nt,'اول شماره همراه را وارد کنید.','bad'); return; }
		goStep2('', 0);
		note(nt, 'کدی را که قبلاً پیامک شده وارد کنید.', 'ok');
	});
	if (send) send.addEventListener('click', doSend);
	if (resend) resend.addEventListener('click', function(){ s2.hidden = true; s1.hidden = false; doSend(); });

	/* ═══ نسخه ۳.۲۴.۰ — ورود بدون زدن دکمه ═══
	   خواستهٔ کارفرما: «یجور باشه طرف کدو میزنه بدون زدن
	   اینتر بره داخل یا خطا بگیره»

	   دو راه:
	     ۱ کد ۶ رقمی که کامل شد → خودکار بررسی می‌شود
	     ۲ کلید Enter در هر سه فیلد هم کار می‌کند */

	/* اینتر در کد ملی و موبایل → ارسال کد */
	[nid, mob].forEach(function(el){
		if (!el) return;
		el.addEventListener('keydown', function(e){
			if (e.key === 'Enter') { e.preventDefault(); doSend(); }
		});
	});

	var verifying = false;   /* جلوگیری از ارسال دوتایی */

	function doVerify(){
		if (verifying) return;
		note(nt, '');
		if (!code.value) {
			code.classList.add('err');
			note(nt, 'کد تأیید را وارد کنید.', 'bad');
			return;
		}
		verifying = true;
		ver.disabled = true; ver.textContent = 'در حال بررسی…';
		/* 🔴 ۳.۴۰.۰ — بازخورد روی صفحه هم بماند تا کاربر مطمئن شود
		   سامانه کد را گرفته است (به‌جای سکوت کامل). */
		note(nt, 'در حال بررسی کد…', 'ok');
		post('pz_car_verify', {nid:nid.value, mobile:mob.value, code:code.value}, function(d){
			note(nt, d.msg, 'ok');
			stClear();   /* ۳.۴۱.۰ — حافظهٔ موقت ورود پاک شود */
			location.href = d.redirect || C.home;
		}, function(d){
			verifying = false;
			ver.disabled = false; ver.textContent = 'ورود به سامانه';
			note(nt, d.msg, 'bad');
			code.classList.add('err');
			if (d.expired) { s2.hidden = true; s1.hidden = false; clearInterval(tick); stClear(); }
		});
	}

	/* دکمهٔ «ورود به سامانه» */
	if (ver) ver.addEventListener('click', doVerify);

	if (code) {

		/* 🔴 نسخه ۳.۳۴.۰ — ورود خودکار، ضدضربه
		 *
		 * قبلاً فقط رویداد input بررسی می‌شد. ولی کد ممکن است
		 * بدون این رویداد وارد شود:
		 *   · تکمیل خودکار پیامک در گوشی و کروم
		 *   · مدیر رمز عبور
		 *   · چسباندن با منوی راست‌کلیک
		 *   · صفحه‌کلید فارسی/عربی که رقم را جور دیگری می‌فرستد
		 * حالا چند مسیر موازی داریم و یک نگهبان دوره‌ای هم
		 * هر ۳۰۰ میلی‌ثانیه خودش نگاه می‌کند.
		 */
		/* 🔴 باگ ۵۴ — نسخه ۳.۴۰.۰
		 *
		 * نسخهٔ قبلی این بود:
		 *     fired = true; setTimeout(function(){ fired = false; doVerify(); }, 100);
		 *
		 * یعنی بلافاصله پرچم آزاد می‌شد. نگهبان دوره‌ای (هر ۲۰۰ms)
		 * می‌دید فیلد هنوز ۶ رقم دارد و **دوباره** می‌فرستاد…
		 * نتیجه: ارسال پشت‌سرهم و بی‌پایانِ همان کد.
		 *
		 * روی سایت واقعی این یعنی: اگر اولین تلاش به هر دلیلی
		 * شکست بخورد (کد هنوز ثبت نشده، تأخیر شبکه، کد اشتباه)،
		 * سامانه ده‌ها بار پشت سر هم تلاش می‌کند، قفل ضدحملهٔ
		 * سرور فعال می‌شود و کاربر می‌بیند «کار نمی‌کند».
		 * با آزمایش در مرورگر واقعی پیدا شد — ۴ ارسال پیاپی.
		 *
		 * درست: هر کدِ ۶ رقمی فقط **یک بار** امتحان شود. اگر
		 * کاربر رقمی را عوض کرد، کدِ تازه دوباره امتحان می‌شود.
		 */
		var lastTried = '';

		function clean(){
			/* ۳.۴۱.۰ — طول از تنظیمات می‌آید (باگ ۵۷) */
			var v = en(code.value).replace(/\D/g, '').slice(0, CODELEN);
			if (v !== code.value) code.value = v;
			return v;
		}

		function maybeGo(){
			if (verifying) return;

			var v = clean();
			if (v.length !== CODELEN) return;
			if (v === lastTried) return;   /* همین کد قبلاً امتحان شد */

			lastTried = v;
			note(nt, 'کد کامل شد — در حال ورود…', 'ok');
			setTimeout(doVerify, 100);
		}

		['input', 'keyup', 'change', 'paste', 'beforeinput'].forEach(function(ev){
			code.addEventListener(ev, function(){
				code.classList.remove('err');
				setTimeout(maybeGo, ev === 'paste' ? 60 : 0);
			});
		});

		/* نگهبان دوره‌ای — برای حالت‌هایی که هیچ رویدادی نمی‌آید */
		var watch = setInterval(function(){
			if (!document.body.contains(code)) { clearInterval(watch); return; }
			if (s2 && s2.hidden) return;        /* هنوز مرحلهٔ کد نیست */
			maybeGo();
		}, 200);

		/* اینتر هم کار کند */
		code.addEventListener('keydown', function(e){
			if (e.key === 'Enter') { e.preventDefault(); doVerify(); }
		});
	}

	if (back) back.addEventListener('click', function(){
		s2.hidden = true; s1.hidden = false; clearInterval(tick);
		if (timer) timer.textContent = '';
		note(nt, '');
		stClear();   /* ۳.۴۱.۰ */
	});

	/* ♻️ نسخه ۳.۴۱.۰ — باگ ۵۶ (بازگرداندن مرحله بعد از بارگذاری دوباره)
	   روی گوشی، رفتن به برنامهٔ پیامک و برگشتن معمولاً یعنی
	   بارگذاری دوبارهٔ صفحه. اگر قبلاً به مرحلهٔ کد رسیده بودیم،
	   کاربر را دقیقاً همان‌جا برمی‌گردانیم — نه اول صف. */
	(function restore(){
		var st = stLoad();
		if (!st || !st.n) return;
		nid.value = st.n;
		mob.value = st.m || '';
		var left = st.u ? Math.round((st.u - Date.now()) / 1000) : 0;
		goStep2(st.k || '', left > 0 ? left : 0, false);
		note(nt, 'کدی که برایتان پیامک شد را وارد کنید.', 'ok');
	})();
}

/* ═══ هشدار کوتاه — نسخه ۳.۲۰.۰ ═══
   خواستهٔ کارفرما: «فقط یک هشدار چند ثانیه باشه»
   → پس از N ثانیه خودش نرم محو می‌شود.
   اگر کاربر موس را رویش ببرد، شمارش می‌ایستد تا
   وسط خواندن ناپدید نشود. */
(function(){
	var a = $('#pzcAlert');
	if (!a) return;

	var ax = $('#pzcAlertX');

	function close(){
		a.classList.add('fade');
		/* پس از پایان انیمیشن از جریان صفحه خارج شود */
		setTimeout(function(){ a.hidden = true; }, 550);
	}

	if (ax) ax.addEventListener('click', close);

	var secs = parseInt(a.dataset.life || '8', 10);
	if (!(secs > 0)) return;

	var timer = setTimeout(close, secs * 1000);

	/* مکث هنگام خواندن */
	a.addEventListener('mouseenter', function(){ clearTimeout(timer); });
	a.addEventListener('mouseleave', function(){
		timer = setTimeout(close, 2500);
	});
	/* صفحه‌لمسی — تماس هم یعنی دارد می‌خواند */
	a.addEventListener('touchstart', function(){ clearTimeout(timer); },
		{passive:true});
})();

/* ═══ پیام موفقیت ۵ ثانیه‌ای — نسخه ۳.۲۵.۰ ═══
   خواستهٔ کارفرما: «بعد از یک‌بار تکمیل کردن فیلدهای اجباری فقط
   صفحهٔ پروفایل بیاد برای ۵ ثانیه، دیگه بعدش نمیخواد باشه یا بیاد»
   → سرور این کادر را فقط وقتی چاپ می‌کند که pzok=1 در نشانی باشد
     (یعنی همین الان ذخیره شد) و پروفایل کامل باشد.
   → اینجا هم بعد از ۵ ثانیه محو و از جریان صفحه خارج می‌شود.
   → نشانهٔ pzok از نشانی پاک می‌شود تا با F5 دوباره نیاید. */
(function(){
	var f = $('#pzcFlashOk');
	if (!f) return;

	/* پاک کردن pzok از نوار نشانی — بدون بازخوانی صفحه */
	if (window.history && history.replaceState) {
		var u = location.href
			.replace(/([?&])pzok=1&?/, '$1')
			.replace(/[?&]$/, '');
		history.replaceState(null, '', u);
	}

	var secs = parseInt(f.dataset.life || '5', 10);
	if (!(secs > 0)) return;

	setTimeout(function(){
		f.classList.add('fade');
		setTimeout(function(){ f.hidden = true; }, 550);
	}, secs * 1000);
})();

/* ═══ ذخیرهٔ اطلاعات شخصی — نسخه ۳.۱۷.۰ ═══ */
var saveP = $('#pzcSaveProfile');
if (saveP) {
	var pNote = $('#pzcProfileNote'),
	    pFn   = $('#p_first_name'),
	    pLn   = $('#p_last_name');

	[pFn, pLn].forEach(function(f){
		if (f) f.addEventListener('input', function(){ f.classList.remove('err'); });
	});

	['p_shenas_no','p_postcode'].forEach(function(id){
		var el = document.getElementById(id);
		if (!el) return;
		el.addEventListener('input', function(){
			el.value = en(el.value).replace(/\D/g,'');
			el.classList.remove('err');
		});
	});
	['p_shenas_serial','p_unit','p_region','p_address'].forEach(function(id){
		var el = document.getElementById(id);
		if (el) el.addEventListener('input', function(){ el.classList.remove('err'); });
	});

	/* 6.18.7.13 — یک تابع مشترک برای فرم خودرو و پروفایل (درس ۲۶: دو کپی = واگرایی)
	   · باکس pzc-sel و select با هم پنهان/نمایان — کادر یتیم ناممکن
	   · تغییر استان → شهرستان صفر می‌شود تا دوباره انتخاب شود
	   · در بارگذاری اول، مقدار ذخیره‌ای که در فهرست استان نیست پاک نمی‌شود؛
	     فیلد به کادر آزاد می‌رود تا دادهٔ قدیمی گم نشود */
	/* 6.18.7.20 — جایگزینِ pzcLinkCounty (درس ۲۳ + ۳۰): عرضِ نابرابر از «دو کنترل
	   در یک سلول» می‌آمد. حالا یک select واقعی داریم و فقط گزینه‌هایش پرش می‌شود؛
	   همان select را pz-select.js می‌پوشاند، پس باکس و کادرهای بالا یک عرض‌اند.
	   · استانِ بدون شهرستان → خودِ select پنهان و کادر متنی (با همان عرض) نمایان
	   · تغییر استان → شهرستان خالی می‌شود (قانون ۵ دسامبر: مقدار کهنه نماند) */
	function pzcCounty(){ return C.regions || {}; }
	/* 🗂 ۶.۱۸.۷.۳۲ — فهرستِ آمادهٔ سرور. سرور خودش گزینه‌های شهرستانِ استانِ
	   انتخاب‌شده را در HTML نوشته؛ اگر همان استان است، همان را نگه می‌داریم و
	   فقط با دادهٔ کامل‌ترِ مرورگر تکمیل می‌کنیم. هیچ‌وقت فهرست را خالی نمی‌کنیم
	   مگر دادهٔ جایگزین واقعاً موجود باشد. */
	function pzcFromDom(sel){
		if (!sel || !sel.dataset || sel.dataset.unit === undefined) return null;
		var arr = [];
		Array.prototype.forEach.call(sel.options, function(o){
			if (o.value) arr.push(o.value);
		});
		return arr.length ? arr : null;
	}
	function pzcFillCounty(sel, u){
		if (!sel) return false;
		var list = pzcCounty()[u] || [];
		if (!u) return false;
		/* اگر مرورگر داده ندارد ولی سرور فهرست را نوشته بود، همان می‌ماند */
		if (!list.length) {
			var dom = pzcFromDom(sel);
			if (dom && sel.dataset.unit === u) return true;
		}
		/* 🗂 ۶.۱۸.۷.۳۲ — آخرین خطِ دفاع: فهرست را مستقیم از سرور بگیر.
		   دیگر «فهرست نیامده» معنا ندارد؛ اگر شیءِ اولیه نرسیده باشد،
		   همین یک درخواست کافی است. */
		if (!list.length) {
			pzcCountyFetch(u, sel);
			return false;
		}
		/* 🐛 ۶.۱۸.۷.۲۹ — اول خالی کن، بعد تصمیم بگیر؛ وگرنه شهرستان‌های
		   استانِ قبلی وقتی استان خالی می‌شود در فهرست می‌مانند. */
		sel.textContent = '';
		var o0 = document.createElement('option');
		o0.value = ''; o0.textContent = '— انتخاب کنید —';
		sel.appendChild(o0);
		if (!list.length) return false;
		list.forEach(function(x){
			var o = document.createElement('option');
			o.value = x; o.textContent = x;
			sel.appendChild(o);
		});
		return true;
	}
	/* 🗂 ۶.۱۸.۷.۳۲ — گرفتنِ فهرست از سرور (فقط وقتی دادهٔ محلی نیست) */
	var pzcFetching = {};
	function pzcCountyFetch(u, sel){
		if (!u || pzcFetching[u]) return;
		var tpl = (window.PZC && PZC.countiesUrl) || '';
		if (!tpl) return;
		pzcFetching[u] = 1;
		var url = tpl.split('__PZU__').join(encodeURIComponent(u));
		fetch(url, { credentials: 'same-origin' })
			.then(function(r){ return r.json(); })
			.then(function(j){
				delete pzcFetching[u];
				var arr = (j && j.success && j.data && j.data.counties) || [];
				if (!arr.length) return;
				C.regions = C.regions || {};
				C.regions[u] = arr;                 /* برای بارهای بعد */
				if (sel && sel.dataset) sel.dataset.unit = '';
				var unit = document.getElementById(sel && sel.id === 'p_region_sel' ? 'p_unit' : 'f_unit');
				var txt  = document.getElementById(sel && sel.id === 'p_region_sel' ? 'p_region' : 'f_region');
				if (unit && txt && sel) pzcSyncCounty(unit, sel, txt, true);
			})
			.catch(function(){ delete pzcFetching[u]; });
	}
	function pzcSyncCounty(unitEl, selEl, txtEl, keep){
		/* keep=true فقط در بارگذاری اول: مقدارِ ذخیره‌شده حفظ می‌شود */
		var u = unitEl ? unitEl.value : '';
		var old = keep ? (selEl.value || txtEl.value || '') : '';
		var has = pzcFillCounty(selEl, u);
		var inList = has && old && Array.prototype.some.call(selEl.options, function(o){ return o.value === old; });

		/* 🐛 ۶.۱۸.۷.۲۹ — کارفرما: «وقتی می‌زنم رو انتخاب کنید می‌ره کادر».
		 *
		 * علت: با انتخابِ «— انتخاب کنید —» استان خالی می‌شد، list.length
		 * صفر می‌شد و pzcFillCounty مقدار false برمی‌گرداند؛ آن‌وقت این تابع
		 * کشوی شهرستان را پنهان و کادرِ متنی را نمایان می‌کرد. یعنی فقط با
		 * خالی‌کردنِ استان، خودِ کنترل عوض می‌شد و صفحه می‌پرید.
		 *
		 * درست: «استان خالی» یعنی «شهرستان خالی»، نه «کنترلِ دیگر». کشو
		 * سرِ جایش می‌ماند (قانونِ «هرگز کنترل را برندار»)، خالی و غیرفعال
		 * می‌شود. تبدیل به کادرِ متنی فقط برای استانی است که واقعاً در بانکِ
		 * رسمی شهرستان ندارد. */
		if (!has && u !== '') {
			/* استانِ بدون شهرستان در بانک — تنها حالتی که کادرِ متنی می‌آید */
			selEl.hidden = true;
			txtEl.hidden = false;
			txtEl.value = old;      /* دادهٔ قدیمی گم نمی‌شود */
		} else {
			selEl.value = has && inList ? old : '';
			selEl.hidden = false;
			selEl.disabled = !has;          /* استان خالی → کشو خالی و غیرفعال */
			selEl.dataset.unit = u;         /* 🗂 ۶.۱۸.۷.۳۲ — مالکِ فهرست */
			txtEl.hidden = true;
			txtEl.value = has && inList ? old : '';
		}
		if (window.pzSelectScan) window.pzSelectScan();
		if (window.pzSelectPaint) window.pzSelectPaint(selEl);
		/* 🐛 ۶.۱۸.۷.۳۱ — نگهبان: اگر استان مقدار دارد ولی فهرستِ شهرستان
		   خالی ماند (داده دیر رسیده، یا حالتِ مرورگر)، یک‌بار دیگر پر می‌شود. */
		if (u && selEl.options.length <= 1) {
			setTimeout(function(){
				if (unitEl && unitEl.value === u && selEl.options.length <= 1) {
					pzcSyncCounty(unitEl, selEl, txtEl, true);
				}
			}, 400);
		}
	}
	/* مقدارِ کشویی باید در همان کادر متنی هم بنشیند، چون ذخیره‌خوان‌ها
	   (grab/saveP) از #f_region و #p_region می‌خوانند. */
	function pzcMirror(selEl, txtEl){
		var sync = function(){ txtEl.value = selEl.value || ''; txtEl.classList.remove('err'); };
		selEl.addEventListener('change', sync);
		selEl.addEventListener('input', sync);
	}
	function pzcLinkCounty(unitEl, selEl, txtEl){
		if (!unitEl || !selEl || !txtEl) return;
		pzcMirror(selEl, txtEl);
		pzcSyncCounty(unitEl, selEl, txtEl, true);
		unitEl.addEventListener('change', function(){
			pzcSyncCounty(unitEl, selEl, txtEl, false);   /* مقدار کهنه پاک می‌شود */
		});
		/* 🐛 ۶.۱۸.۷.۳۱ — کارفرما: «یدونه شهر کرد بیشتر نیومد بقیه شهرها نیست».
		 * هر تغییری که از راهی جز change بیاید (کشوی سفارشی، پر شدن با کد،
		 * برگشت از حافظهٔ مرورگر) هم باید فهرست را پر کند. */
		['input', 'keyup'].forEach(function(ev){
			unitEl.addEventListener(ev, function(){ pzcSyncCounty(unitEl, selEl, txtEl, false); });
		});
		window.addEventListener('pageshow', function(){
			pzcSyncCounty(unitEl, selEl, txtEl, true);
		});
		if (window.MutationObserver) {
			var mo = new MutationObserver(function(){
				if (selEl.hidden && selEl.parentNode && selEl.parentNode.classList
					&& selEl.parentNode.classList.contains('pzc-sel')) {
					selEl.parentNode.hidden = true;
				}
			});
			mo.observe(selEl, { attributes: true, attributeFilter: ['hidden'] });
		}
	}
	pzcLinkCounty($('#p_unit'), $('#p_region_sel'), $('#p_region'));
	pzcLinkCounty($('#f_unit'), $('#f_region_sel'), $('#f_region'));

	saveP.addEventListener('click', function(){
		note(pNote, '');
		$$('.err').forEach(function(e){ e.classList.remove('err'); });

		var d = {};
		if (pFn) d.first_name = pFn.value;
		if (pLn) d.last_name  = pLn.value;

		/* نسخه ۳.۲۴.۰ — unit هم اضافه شد (فیلد ضروری پروفایل) */
		['shenas_no','shenas_serial','unit','region','postcode','address'].forEach(function(k){
			var el = document.getElementById('p_' + k);
			if (el) d[k] = el.value;
		});

		/* هشدار فقط وقتی نام برای اولین بار ثبت می‌شود */
		if ((pFn || pLn) &&
		    !window.confirm('پس از ثبت، نام قابل تغییر نخواهد بود. ادامه می‌دهید؟')) return;

		saveP.disabled = true;
		saveP.textContent = 'در حال ثبت…';

		post('pz_car_save_profile', d, function(res){
			note(pNote, res.msg, 'ok');
			/* 🔴 نسخه ۳.۲۵.۰ — بعد از ذخیرهٔ موفق، صفحه با نشانهٔ pzok=1
			   بازخوانی می‌شود تا فقط همان یک بار پیام سبز ۵ ثانیه‌ای
			   دیده شود. بازدیدهای بعدی این نشانه را ندارند، پس
			   هیچ پیامی نمی‌آید. */
			if (res.reload) setTimeout(function(){
				var u = location.href.split('#')[0];
				if (u.indexOf('pzok=') === -1) {
					u += (u.indexOf('?') === -1 ? '?' : '&') + 'pzok=1';
				}
				location.href = u;
			}, 900);
			else { saveP.disabled = false; saveP.textContent = 'ذخیره اطلاعات'; }
		}, function(res){
			saveP.disabled = false;
			saveP.textContent = 'ذخیره اطلاعات';
			note(pNote, res.msg, 'bad');
			if (res.field) {
				var el = document.getElementById('p_' + res.field);
				if (el) { el.classList.add('err'); el.focus(); }
			}
		});
	});
}

/* 🎨 کشویی سفارشی حالا مشترک است — assets/js/pz-select.js (نسخه ۳.۴۵.۰) */


/* ═══════════ فرم ═══════════ */
var steps = $$('.pzc-step');
if (steps.length) {

	var stepBtns = $$('.pzc-step-i');
	var stepsWrap = $('#pzcSteps');
	var cur = 1;

	/* 🔒 باگ ۴۲ — نسخه ۳.۱۹.۰
	   بالاترین مرحلهٔ باز. مقدار اولیه را سرور می‌دهد.
	   با هر ذخیرهٔ موفق یکی جلو می‌رود. هرگز عقب نمی‌رود. */
	var unlocked = stepsWrap ? (+stepsWrap.dataset.unlocked || 1) : 5;

	function refreshLocks(){
		stepBtns.forEach(function(b){
			var g = +b.dataset.go;
			var lock = (g > unlocked);
			b.classList.toggle('locked', lock);
			if (lock) { b.setAttribute('aria-disabled','true');
			            b.title = 'ابتدا مرحله‌های قبل را تکمیل کنید'; }
			else      { b.removeAttribute('aria-disabled');
			            b.title = ''; }
		});
	}

	function show(n){
		/* 🔒 دروازهٔ اصلی — هیچ راهی برای پرش به جلو نیست */
		if (n > unlocked) {
			var nt = $('[data-note="' + cur + '"]');
			note(nt, 'ابتدا این مرحله را تکمیل و ذخیره کنید.', 'bad');
			return;
		}
		cur = n;
		steps.forEach(function(s){ s.hidden = (+s.dataset.step !== n); });
		/* نسخه ۳.۱۸.۰ — مرحله‌های گذشته سبز می‌مانند */
		stepBtns.forEach(function(b){
			var g = +b.dataset.go;
			b.classList.toggle('on', g === n);
			b.classList.toggle('done', g < n);
		});
		refreshLocks();
		if (n === 5) buildReview();
		window.scrollTo({top:0, behavior:'smooth'});
	}

	/* باز کردن مرحلهٔ بعد پس از ذخیرهٔ موفق سرور */
	function unlockUpTo(n){
		if (n > unlocked) { unlocked = Math.min(5, n); refreshLocks(); }
	}

	/* 🔒 باگ ۴۲ — مرحله ۳ کلید ندارد که سرور بزند،
	   چون هر مدرک جدا ذخیره می‌شود. پس همین‌جا می‌سنجیم:
	   هر ۴ مدرک هویتی که آمد، مرحله ۴ باز می‌شود. */
	function syncDocLock(){
		var boxes = $$('.pzc-step[data-step="3"] .pzc-doc');
		if (!boxes.length) return;
		var all = boxes.every(function(b){ return b.classList.contains('has'); });
		if (all) { unlockUpTo(4); }
	}
	window.syncDocLock = syncDocLock;

	stepBtns.forEach(function(b){
		b.addEventListener('click', function(){ show(+b.dataset.go); });
	});
	/* بازگشت به عقب همیشه آزاد است — مرحله‌های قبل باز بوده‌اند */
	$$('[data-back]').forEach(function(b){
		b.addEventListener('click', function(){ show(+b.dataset.back); });
	});

	refreshLocks();
	syncDocLock();

	/* اعداد فارسی */
	['f_postcode','f_tel_code','f_tel_no','f_shenas_no','f_amount'].forEach(function(id){
		var el = document.getElementById(id);
		if (!el) return;
		el.addEventListener('input', function(){
			el.value = en(el.value).replace(/\D/g,'');
			el.classList.remove('err');
		});
	});

	var sheba = $('#f_sheba');
	if (sheba) sheba.addEventListener('input', function(){
		sheba.value = en(sheba.value).toUpperCase().replace(/[^A-Z0-9]/g,'');
		sheba.classList.remove('err');
	});

	/* مبلغ به حروف */
	var amt = $('#f_amount'), amtTxt = $('#pzcAmountTxt');
	function showAmt(){
		if (!amt || !amtTxt) return;
		var v = parseInt(amt.value || '0', 10);
		amtTxt.textContent = v > 0 ? (fa(v.toLocaleString('en-US')) + ' تومان') : '';
	}
	if (amt) { amt.addEventListener('input', showAmt); showAmt(); }

	/* کپی شبا */
	var cp = $('#pzcCopy');
	if (cp) cp.addEventListener('click', function(){
		var t = ($('#pzcDest')||{}).textContent || '';
		if (!t) return;
		function ok(){ var o = cp.textContent; cp.textContent = 'کپی شد ✓';
			setTimeout(function(){ cp.textContent = o; }, 1700); }
		if (navigator.clipboard) { navigator.clipboard.writeText(t).then(ok).catch(function(){}); }
		else {
			var ta = document.createElement('textarea');
			ta.value = t; ta.style.position='fixed'; ta.style.opacity='0';
			document.body.appendChild(ta); ta.select();
			try { document.execCommand('copy'); ok(); } catch(e){}
			document.body.removeChild(ta);
		}
	});

	/* ذخیرهٔ مرحله‌ها */
	function grab(ids){
		var o = {};
		ids.forEach(function(id){
			var el = document.getElementById('f_' + id);
			if (el) o[id] = el.value;
		});
		return o;
	}

	/* 🔒 نسخه ۳.۸۶.۰ — قفل کامل کادرها در حالت فقط‌مشاهده
	 *
	 * خواستهٔ کارفرما: «تو اطلاعات وقتی بسته هست دیگه قابلیت ویرایش
	 * هیچ اطلاعاتی نباشه، نه عکس نه متن، همش فقط قابل دیدن باشه».
	 *
	 * 🔴 این لایهٔ سوم است، نه تنها لایه:
	 *   ۱ سرور هر درخواست ذخیره را ۴۰۳ می‌کند (pz_car_guard)
	 *   ۲ خودِ PHP دکمه‌ها و ورودی فایل‌ها را چاپ نمی‌کند
	 *   ۳ این هم کادرهای متنی و کشویی را قفل می‌کند
	 */
	if (C.ro) {
		var roBox = $('.pzc-roform');
		if (roBox) {
			$$('input, textarea', roBox).forEach(function(el){
				if (el.type === 'file' || el.type === 'checkbox' || el.type === 'radio') {
					el.disabled = true;
				} else {
					el.readOnly = true;
				}
				el.setAttribute('aria-readonly', 'true');
			});
			$$('select', roBox).forEach(function(el){ el.disabled = true; });
			$$('.pzc-doc-act, .pzc-edit', roBox).forEach(function(el){ el.remove(); });
		}
	}

	/* 🔒 نسخه ۳.۸۵.۰ — دکمهٔ «بعدی» در حالت فقط‌مشاهده
	   وقتی ثبت‌نام خودرو بسته است، سرور هیچ ذخیره‌ای را نمی‌پذیرد،
	   پس دکمه‌ها فقط کاربر را بین مرحله‌ها جابه‌جا می‌کنند. */
	$$('[data-next]').forEach(function(btn){
		btn.addEventListener('click', function(){
			var n = +btn.dataset.next;
			if (!n) return;
			unlockUpTo(n);
			show(n);
		});
	});

	$$('[data-save]').forEach(function(btn){
		btn.addEventListener('click', function(){
			var n  = +btn.dataset.save;
			var nt = $('[data-note="'+n+'"]');
			note(nt, '');
			$$('.err').forEach(function(e){ e.classList.remove('err'); });

			/* 🔒 باگ ۴۲ — مرحله ۳ (مدارک)
			   قبلاً بی‌قید و شرط رد می‌شد. حالا هر ۴ مدرک
			   هویتی (SH1 · SH2 · KMR · KMP) باید بارگذاری
			   شده باشند. رسید واریزی (FI) در مرحله ۴ است. */
			if (n === 3) {
				var boxes   = $$('.pzc-step[data-step="3"] .pzc-doc');
				var missing = boxes.filter(function(b){
					return !b.classList.contains('has');
				});
				if (missing.length) {
					note(nt, 'هنوز ' + missing.length +
					     ' مدرک بارگذاری نشده است. همه را کامل کنید.', 'bad');
					missing[0].scrollIntoView({behavior:'smooth', block:'center'});
					return;
				}
				unlockUpTo(4);
				show(4);
				return;
			}

			var action, data;
			if (n === 1) {
				action = 'pz_car_save1';
				/* 🔴 نسخه ۳.۱۷.۰ — نام اینجا فرستاده نمی‌شود.
				   جایش صفحهٔ پروفایل است. */
				data = grab(['shenas_no','shenas_serial','unit','region',
				             'address','postcode','agency_name','agency_code']);
			} else if (n === 2) {
				action = 'pz_car_save2';
				data = grab(['car_model','car_color','tel_code','tel_no','bank_name','sheba','note']);
			} else {
				action = 'pz_car_save4';
				data = grab(['amount']);
			}

			btn.disabled = true;
			var old = btn.textContent;
			btn.textContent = 'در حال ذخیره…';

			post(action, data, function(d){
				btn.disabled = false; btn.textContent = old;
				note(nt, d.msg, 'ok');
				var b = stepBtns.filter(function(x){ return +x.dataset.go === n; })[0];
				if (b) b.classList.add('ok');
				/* 🔒 باگ ۴۲ — تنها جایی که قفل باز می‌شود:
				   پس از تأیید سرور. نه قبلش. */
				var nxt = d.next || n + 1;
				unlockUpTo(nxt);
				setTimeout(function(){ show(nxt); }, 350);
			}, function(d){
				btn.disabled = false; btn.textContent = old;
				note(nt, d.msg, 'bad');
				if (d.field) {
					var el = document.getElementById('f_' + d.field);
					if (el) { el.classList.add('err'); el.focus(); }
				}
			});
		});
	});

	/* ═══ بارگذاری مدارک ═══ */
	$$('.pzc-doc').forEach(function(box){
		var slot = box.dataset.slot,
		    inp  = $('.pzc-file', box),
		    cam  = $('.pzc-cam', box),
		    pick = $('.pick', box),
		    camB = $('.cam', box),
		    msg  = $('.pzc-doc-msg', box);

		/* انتخاب از گالری یا فایل */
		if (pick) pick.addEventListener('click', function(){ inp.click(); });

		/* نسخه ۳.۱۵.۰ — دکمهٔ دوربین جدا
		   خواستهٔ کارفرما: «طرف خواست همونجا عکس بگیره با دوربین» */
		if (camB && cam) camB.addEventListener('click', function(){ cam.click(); });

		function onPick(){
			var src = this;
			if (!src.files || !src.files[0]) return;
			var f = src.files[0];

			msg.className = 'pzc-doc-msg';
			msg.textContent = 'در حال بارگذاری…';
			if (pick) pick.disabled = true;
			if (camB) camB.disabled = true;

			var fd = new FormData();
			fd.append('slot', slot);
			fd.append('file', f);

			post('pz_car_upload', fd, function(d){
				if (pick) { pick.disabled = false; pick.textContent = '🔄 تعویض'; }
				if (camB) camB.disabled = false;
				msg.className = 'pzc-doc-msg ok';
				msg.textContent = '✔ ' + d.size;
				box.classList.add('has');
				var bx = $('.pzc-doc-box', box);
				if (bx && d.thumb) {
					bx.textContent = '';
					var im = document.createElement('img');
					im.src = d.thumb; im.className = 'pzc-thumb'; im.alt = '';
					bx.appendChild(im);
				}
				if (!$('.del', box)) {
					var db = document.createElement('button');
					db.type = 'button';
					db.className = 'pzc-btn xs danger del';
					db.textContent = '🗑';
					db.addEventListener('click', doDel);
					$('.pzc-doc-act', box).appendChild(db);
				}
				/* 🔄 نسخه ۳.۴۴.۰ — دکمه‌های چرخش فقط برای تصویر */
				showRot(d.thumb && !/\.pdf(\?|$)/i.test(f.name) &&
				        /^image\//.test(f.type || ''));

				/* 🔒 باگ ۴۲ — تازه‌سازی قفل پس از بارگذاری */
				if (typeof syncDocLock === 'function') syncDocLock();
			}, function(d){
				if (pick) pick.disabled = false;
				if (camB) camB.disabled = false;
				msg.className = 'pzc-doc-msg bad';
				msg.textContent = d.msg;
			});

			src.value = '';
		}

		if (inp) inp.addEventListener('change', onPick);
		if (cam) cam.addEventListener('change', onPick);

		function doDel(){
			if (!confirm('این مدرک حذف شود؟')) return;
			post('pz_car_del_file', {slot:slot}, function(){
				box.classList.remove('has');
				var bx = $('.pzc-doc-box', box);
				if (bx) {
					bx.textContent = '';
					var ph = document.createElement('span');
					ph.className = 'pzc-doc-ph';
					ph.textContent = '🖼 هنوز بارگذاری نشده';
					bx.appendChild(ph);
				}
				if (pick) pick.textContent = '📁 انتخاب فایل';
				var d = $('.del', box); if (d) d.remove();
				msg.className = 'pzc-doc-msg';
				msg.textContent = '';
				/* 🔒 باگ ۴۲ — مدرک پاک شد، قفل دوباره سنجیده شود */
				if (typeof syncDocLock === 'function') syncDocLock();
			}, function(d){
				msg.className = 'pzc-doc-msg bad';
				msg.textContent = d.msg;
			});
		}
		var delBtn = $('.del', box);
		if (delBtn) delBtn.addEventListener('click', doDel);

		/* ═══ 🔄 چرخاندن تصویر — نسخه ۳.۴۴.۰ ═══
		   خواستهٔ کارفرما: «اگر برعکس بود عکس … درست نشون بده».
		   فایل روی سرور واقعاً می‌چرخد، پس زیپ و خروجی مدیر هم
		   همین تصویر درست را می‌بینند — نه فقط ظاهرِ سایت. */
		var rotBtns = $$('.rot', box);

		function showRot(on){
			rotBtns.forEach(function(b){ b.hidden = !on; });
		}

		rotBtns.forEach(function(b){
			b.addEventListener('click', function(){
				if (!box.classList.contains('has')) return;

				rotBtns.forEach(function(x){ x.disabled = true; });
				msg.className = 'pzc-doc-msg';
				msg.textContent = 'در حال چرخاندن…';

				post('pz_car_rotate', {slot: slot, dir: b.dataset.dir}, function(d){
					rotBtns.forEach(function(x){ x.disabled = false; });
					msg.className = 'pzc-doc-msg ok';
					msg.textContent = '✔ ' + d.msg;

					/* تصویر تازه — با مهر زمانی تا از کش نیاید */
					var im = $('.pzc-thumb', box);
					if (im && d.url) {
						im.src = d.url + (d.url.indexOf('?') > -1 ? '&' : '?') + 'v=' + Date.now();
					}
				}, function(d){
					rotBtns.forEach(function(x){ x.disabled = false; });
					msg.className = 'pzc-doc-msg bad';
					msg.textContent = d.msg;
				});
			});
		});

		/* اگر مدرک پاک شد، دکمه‌های چرخش هم بروند */
		if (delBtn) delBtn.addEventListener('click', function(){
			setTimeout(function(){
				if (!box.classList.contains('has')) showRot(false);
			}, 400);
		});
	});

	/* ═══ بازبینی ═══ */
	function val(id){
		var el = document.getElementById('f_' + id);
		if (!el) return '';
		if (el.tagName === 'SELECT') {
			return el.options[el.selectedIndex] ? el.options[el.selectedIndex].text : '';
		}
		return el.value || '';
	}

	function buildReview(){
		var wrap = $('#pzcReview');
		if (!wrap) return;
		wrap.textContent = '';

		var parts = [
			{ title:'اطلاعات شخصی', go:1, rows:[
				['شماره شناسنامه', val('shenas_no')],
				['سریال شناسنامه', val('shenas_serial')],
				['محل خدمت', val('unit')],
				['شهرستان / منطقه', val('region')],
				['آدرس', val('address')],
				['کد پستی', val('postcode')],
				['نام نمایندگی', val('agency_name')],
				['کد نمایندگی', val('agency_code')]
			]},
			{ title:'خودرو درخواستی', go:2, rows:[
				['خودرو', val('car_model')],
				['رنگ', val('car_color')],
				['تلفن منزل', (val('tel_code') && val('tel_no'))
					? (val('tel_code') + '-' + val('tel_no')) : ''],
				['بانک', val('bank_name')],
				['شماره شبا', val('sheba')],
				['توضیحات', val('note')]
			]},
			{ title:'پرداخت', go:4, rows:[
				['مبلغ', val('amount') ? (fa(parseInt(val('amount'),10).toLocaleString('en-US')) + ' تومان') : '']
			]}
		];

		parts.forEach(function(p){
			var sec = document.createElement('div');
			sec.className = 'pzc-rev';

			var h = document.createElement('div');
			h.className = 'pzc-rev-h';
			var b = document.createElement('b');
			b.textContent = p.title;
			h.appendChild(b);
			/* 🔒 ۳.۸۶.۰ — در حالت فقط‌مشاهده هیچ دکمهٔ ویرایشی ساخته نمی‌شود */
			if (!C.ro) {
				var e = document.createElement('button');
				e.type = 'button'; e.className = 'pzc-edit';
				e.textContent = '✏️ ویرایش';
				e.addEventListener('click', function(){ show(p.go); });
				h.appendChild(e);
			}
			sec.appendChild(h);

			var dl = document.createElement('dl');
			dl.className = 'pzc-kv';
			p.rows.forEach(function(r){
				var dt = document.createElement('dt'); dt.textContent = r[0];
				var dd = document.createElement('dd');
				if (r[1]) { dd.textContent = r[1]; }
				else { dd.textContent = '— وارد نشده —'; dd.className = 'empty'; }
				dl.appendChild(dt); dl.appendChild(dd);
			});
			sec.appendChild(dl);
			wrap.appendChild(sec);
		});

		/* مدارک */
		var sec = document.createElement('div');
		sec.className = 'pzc-rev';
		var h = document.createElement('div');
		h.className = 'pzc-rev-h';
		var b = document.createElement('b'); b.textContent = 'مدارک';
		h.appendChild(b);
		if (!C.ro) {
			var e = document.createElement('button');
			e.type = 'button'; e.className = 'pzc-edit'; e.textContent = '✏️ ویرایش';
			e.addEventListener('click', function(){ show(3); });
			h.appendChild(e);
		}
		sec.appendChild(h);

		var g = document.createElement('div');
		g.className = 'pzc-revdocs';
		$$('.pzc-doc').forEach(function(box){
			var d = document.createElement('div');
			d.className = 'pzc-revdoc';
			var img = $('.pzc-thumb', box);
			if (img) {
				var i2 = document.createElement('img');
				i2.src = img.src; i2.alt = '';
				d.appendChild(i2);
			} else {
				var no = document.createElement('div');
				no.className = 'no'; no.textContent = '✘';
				d.appendChild(no);
			}
			var t = document.createElement('span');
			var lb = $('.pzc-doc-top b', box);
			t.textContent = lb ? lb.textContent.replace('*','').trim() : box.dataset.slot;
			d.appendChild(t);
			g.appendChild(d);
		});
		sec.appendChild(g);
		wrap.appendChild(sec);
	}

	/* ═══ 🖨 چاپ برگهٔ خلاصه — نسخه ۳.۴۴.۰ ═══
	 *
	 * خواستهٔ کارفرما: «کارمند صفحه اخر که میتونه تمام اطلاعات رو
	 * ببینه … یدونه دکمه چاپ هم براش بزاری که خودش هم بتونه ببینه».
	 *
	 * روش: یک برگهٔ تمیز (سربرگ + جدول اطلاعات) ساخته و مستقیم
	 * فرزند <body> می‌شود. در حالت چاپ، CSS همهٔ فرزندان دیگر body
	 * را پنهان می‌کند — این مطمئن‌ترین راه است، چون منو و هدر و
	 * ویجت تماس هرکدام جای دیگری از صفحه‌اند.
	 * دکمه‌های «✏️ ویرایش» داخل کپی حذف می‌شوند.
	 * روی گوشی همین پنجره گزینهٔ «ذخیره به‌صورت PDF» دارد.
	 */
	var prn = $('#pzcPrint');
	if (prn) prn.addEventListener('click', function(){

		var src = $('#pzcReview');
		if (!src || !src.children.length) { buildReview(); src = $('#pzcReview'); }
		if (!src) return;

		/* اگر از دفعهٔ قبل مانده بود */
		var oldSheet = $('.pzc-print');
		if (oldSheet) oldSheet.remove();

		var sheet = document.createElement('div');
		sheet.className = 'pzc-print';

		/* ── سربرگ ── */
		var head = document.createElement('div');
		head.className = 'pzc-print-head';

		var t1 = document.createElement('b');
		t1.textContent = (C.title || 'سامانه خدمات کارکنان');
		head.appendChild(t1);

		var t2 = document.createElement('span');
		t2.textContent = (C.site || '') + ' — خلاصهٔ ثبت‌نام خرید خودرو';
		head.appendChild(t2);

		var who = [];
		if (C.who) who.push(C.who);
		if (C.nid) who.push('کد ملی ' + C.nid);
		try { who.push('تاریخ چاپ: ' + new Date().toLocaleDateString('fa-IR')); }
		catch (e) { who.push('تاریخ چاپ: ' + new Date().toLocaleDateString()); }

		var t3 = document.createElement('span');
		t3.textContent = who.join('  ·  ');
		head.appendChild(t3);

		sheet.appendChild(head);

		/* ── بدنه: کپی تمیز از بازبینی ── */
		var body = src.cloneNode(true);
		body.removeAttribute('id');
		body.className = 'pzc-print-body';
		$$('.pzc-edit', body).forEach(function(b){ b.remove(); });
		sheet.appendChild(body);

		/* ── پانویس ── */
		var foot = document.createElement('div');
		foot.className = 'pzc-print-foot';
		foot.textContent = 'این برگه فقط برای اطلاع شماست و سند رسمی نیست.';
		sheet.appendChild(foot);

		document.body.appendChild(sheet);
		document.body.classList.add('pzc-printing');

		function cleanup(){
			document.body.classList.remove('pzc-printing');
			var sh = $('.pzc-print');
			if (sh) sh.remove();
			window.removeEventListener('afterprint', cleanup);
		}
		window.addEventListener('afterprint', cleanup);

		setTimeout(function(){
			window.print();
			/* سافاری گاهی afterprint نمی‌فرستد */
			setTimeout(function(){ if (document.body.classList.contains('pzc-printing')) cleanup(); }, 3000);
		}, 60);
	});

	/* ═══ ثبت نهایی ═══ */
	var sub = $('#pzcSubmit');
	if (sub) sub.addEventListener('click', function(){
		var nt = $('[data-note="5"]');
		note(nt, '');
		if (!confirm('اطلاعات نهایی ثبت شود؟')) return;

		sub.disabled = true;
		sub.textContent = 'در حال ثبت…';

		post('pz_car_submit', {}, function(d){
			sub.textContent = '✅ ثبت شد';
			note(nt, d.msg, 'ok');
			setTimeout(function(){ location.href = C.home; }, 1600);
		}, function(d){
			sub.disabled = false;
			sub.textContent = '✅ ثبت نهایی';
			var t = d.msg;
			if (d.missing && d.missing.length) {
				t += ' موارد ناقص: ' + d.missing.join('، ');
			}
			note(nt, t, 'bad');
		});
	});

	/* ═══ بازگشت به ویرایش ═══ */
	var ro = $('#pzcReopen');
	if (ro) ro.addEventListener('click', function(){
		post('pz_car_reopen', {}, function(){ location.reload(); },
			function(d){ alert(d.msg); });
	});

	/* مرحلهٔ شروع */
	var start = 1;
	try {
		var q = new URLSearchParams(location.search);
		if (q.get('s')) start = Math.max(1, Math.min(5, parseInt(q.get('s'),10)||1));
	} catch(e){}
	/* 🔒 باگ ۴۲ — نشانی ?s=5 نباید قفل را دور بزند.
	   به‌جای رد کردن، تا جایی که مجاز است می‌بریم —
	   وگرنه نوار مرحله هیچ نقطه‌ای را روشن نمی‌کرد. */
	show(Math.min(start, unlocked));
}
})();
JS;
}
