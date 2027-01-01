/* ═══════════════════════════════════════════════════════════
 *  🎨 کشویی سفارشی رفاه‌یار — پروندهٔ مشترک · نسخه ۳.۴۵.۰
 *
 *  خواستهٔ کارفرما:
 *    «تمام کشویی های سایت رو درست کن و مثل پنل خودرو بزن،
 *     از این به بعد هرچی بود و الان هرچی تو سایت هم هست»
 *
 *  تا ۳.۴۴.۰ این کد داخل سامانهٔ خودرو زندانی بود. حالا یک
 *  پروندهٔ مستقل است و در کارتابل مدیر هم بار می‌شود، پس
 *  نتایج نظرسنجی، دوره‌ها، گزارش‌ها و هر کشویی تازه‌ای
 *  خودکار همین ظاهر را می‌گیرد.
 *
 *  🔴 اصل طلایی: خودِ <select> پنهان می‌شود ولی حذف نمی‌شود و
 *  رویداد change **واقعی** شلیک می‌شود؛ برای همین فرم‌هایی که
 *  onchange="this.form.submit()" دارند بدون هیچ تغییری کار
 *  می‌کنند.
 *
 *  رفع‌های سوار بر این نسخه:
 *    · باگ ۶۱ (۳.۴۳.۰) — resize دیگر کشو را نمی‌بندد
 *    · فوکوس خودکار جستجو فقط روی کامپیوتر
 * ═══════════════════════════════════════════════════════════ */

(function () {

var $$ = function (s, r) {
	return Array.prototype.slice.call((r || document).querySelectorAll(s));
};
var $ = function (s, r) { return (r || document).querySelector(s); };



	var openOne  = null;   /* فقط یکی هم‌زمان باز باشد */
	var placeOne = null;   /* جاگذاری دوبارهٔ همان کشو — نسخه ۳.۴۳.۰ */

	function build(sel) {

		if (sel.dataset.pzcSel || sel.hidden) return;
		sel.dataset.pzcSel = '1';

		var box = document.createElement('div');
		box.className = 'pzc-sel';
		sel.parentNode.insertBefore(box, sel);
		box.appendChild(sel);

		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'pzc-sel-btn';
		btn.setAttribute('aria-haspopup', 'listbox');
		btn.setAttribute('aria-expanded', 'false');
		/* 🔒 بدون innerHTML — قانون امنیتی قالب.
		   همه‌چیز با createElement ساخته می‌شود. */
		var txSpan = document.createElement('span');
		txSpan.className = 'tx';
		btn.appendChild(txSpan);

		var NS  = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS(NS, 'svg');
		svg.setAttribute('class', 'ar');
		svg.setAttribute('width', '15');
		svg.setAttribute('height', '15');
		svg.setAttribute('viewBox', '0 0 24 24');
		svg.setAttribute('fill', 'none');
		svg.setAttribute('stroke', 'currentColor');
		svg.setAttribute('stroke-width', '2');
		svg.setAttribute('stroke-linecap', 'round');
		svg.setAttribute('stroke-linejoin', 'round');
		svg.setAttribute('aria-hidden', 'true');

		var path = document.createElementNS(NS, 'path');
		path.setAttribute('d', 'M6 9l6 6 6-6');
		svg.appendChild(path);
		btn.appendChild(svg);

		box.appendChild(btn);

		var menu = document.createElement('div');
		menu.className = 'pzc-sel-menu';
		menu.setAttribute('role', 'listbox');
		box.appendChild(menu);

		var searchWrap = null, searchInp = null;
		if (sel.options.length > 8) {
			searchWrap = document.createElement('div');
			searchWrap.className = 'pzc-sel-search';
			searchInp = document.createElement('input');
			searchInp.type = 'text';
			searchInp.placeholder = 'جستجو…';
			searchWrap.appendChild(searchInp);
			menu.appendChild(searchWrap);
		}

		/* 🐛 رفعِ بازشدنِ کشوی بومی با کلیک روی حاشیهٔ label.
		 *
		 * کشوی اصلی داخل <label> می‌ماند تا ساختار فرم عوض نشود. کلیک روی
		 * متن/فضای خودِ label، رفتار پیش‌فرضش را اجرا و select پنهان را
		 * فعال می‌کرد؛ کلیک روی دکمهٔ سفارشی نه. در نتیجه دو منوی متفاوت
		 * دیده می‌شد. کلیک‌های خارج از دکمه را اینجا می‌گیریم: کلیک روی
		 * منوی سفارشی فقط از فعال‌سازی label جلوگیری می‌کند؛ کلیک روی
		 * حاشیهٔ label دکمهٔ سفارشی را باز می‌کند. ورودی جستجو دست‌نخورده است.
		 */
		var ownerLabel = sel.closest('label');
		if (ownerLabel) {
			ownerLabel.addEventListener('click', function (e) {
				/* روی متنِ جستجو اجازهٔ فوکوس عادی بده؛ باقی کلیک‌های label
				 * نباید به select پنهان منتقل شوند، حتی وقتی روی خود دکمه‌اند. */
				if (searchInp && searchInp.contains(e.target)) return;
				e.preventDefault();
				if (btn.contains(e.target) || menu.contains(e.target)) return;
				e.stopPropagation();
				btn.click();
			}, true);
		}

		/* لایهٔ دومِ محافظت: مرورگر برای کلیک روی فضای label ممکن است یک
		 * click مصنوعی روی کنترلِ labelشده (همین select مخفی) بفرستد. اگر
		 * این رویداد برسد، نگذار رفتار پیش‌فرض select منوی بومی را باز کند؛
		 * به‌جایش همان دکمهٔ سفارشی را باز کن. */
		sel.addEventListener('click', function (e) {
			e.preventDefault();
			e.stopPropagation();
			if (!sel.disabled) btn.click();
		}, true);

		var list = document.createElement('div');
		list.className = 'pzc-sel-list';
		menu.appendChild(list);

		function label() {
			var o = sel.options[sel.selectedIndex];
			return o ? o.textContent.trim() : '';
		}

		function paint() {
			var t = label(), ph = (sel.selectedIndex <= 0 && (!sel.value));
			var tx = btn.querySelector('.tx');
			tx.textContent = t || '— انتخاب کنید —';
			tx.className = 'tx' + (ph ? ' ph' : '');
			box.classList.toggle('err', sel.classList.contains('err'));
			/* کشوی خالی/غیرفعال باید «خالی» دیده شود، نه «پر» */
			box.classList.toggle('is-off', !!sel.disabled);
		}

		function fill(q) {
			list.textContent = '';
			q = (q || '').trim();
			var n = 0;

			Array.prototype.forEach.call(sel.options, function (o, i) {
				var txt = o.textContent.trim();
				if (q && txt.indexOf(q) === -1) return;
				n++;

				var it = document.createElement('div');
				it.className = 'pzc-sel-opt' + (i === sel.selectedIndex ? ' sel' : '') +
					(o.value === '' ? ' ph' : '');
				it.setAttribute('role', 'option');
				it.dataset.i = i;
				it.textContent = txt;
				list.appendChild(it);
			});

			if (!n) {
				var e = document.createElement('div');
				e.className = 'pzc-sel-none';
				e.textContent = 'چیزی پیدا نشد';
				list.appendChild(e);
			}
		}

		function place() {
			/* 🐛 ۶.۲.۰ — کارفرما: «کادرش رفته بالا و خیلی هم بد شده».
			 *
			 * رفتار قبلی: هر وقت به اندازهٔ کامل کشو (تا ۳۲۰px) پایین جا نبود،
			 * کشو کامل می‌پرید بالای کادر و روی متن‌های فرم می‌افتاد.
			 *
			 * رفتار تازه: اول سعی می‌کنیم **پایین** باز شود و فقط ارتفاعش
			 * کوتاه (و قابل اسکرول) شود. بالا رفتن تنها وقتی است که پایین
			 * واقعاً کم باشد (<۱۷۰px) و بالا دست‌کم ۸۰px بیشتر جا داشته باشد.
			 * در هر دو حالت ارتفاع کشو به فضای واقعی محدود می‌شود تا از
			 * صفحه بیرون نزند. */
			var r      = box.getBoundingClientRect();
			var gap    = 14;
			var below  = window.innerHeight - r.bottom - gap;
			var above  = r.top - gap;
			var want   = Math.min(320, sel.options.length * 36 + (searchWrap ? 64 : 16));
			var up     = ( below < 170 && above > below + 80 );
			if (!searchWrap) up = false;

			box.classList.toggle('up', up);

			var room = Math.max(searchWrap ? 150 : want, Math.min(want, up ? above : below));
			var list = box.querySelector('.pzc-sel-list');
			if (list) {
				var head = box.querySelector('.pzc-sel-search');
				var hh   = head ? head.getBoundingClientRect().height : 0;
				list.style.maxHeight = Math.max(110, room - hh - (searchWrap ? 16 : 0)) + 'px';
			}
		}

		function open() {
			if (sel.disabled) return;
			if (openOne && openOne !== close) openOne();
			fill('');
			place();
			box.classList.add('open');
			btn.setAttribute('aria-expanded', 'true');
			openOne  = close;
			placeOne = place;   /* 🐛 باگ ۶۱ — برای جاگذاری دوباره هنگام resize */

			/* 🐛 باگ ۶۱ — نسخه ۳.۴۳.۰
			 *
			 * روی گوشی این یک خط، کشو را «باز می‌کرد و فوراً می‌بست»:
			 * focus روی کادر جستجو → صفحه‌کلید مجازی بالا می‌آید →
			 * مرورگر رویداد resize می‌فرستد → نگهبان resize کشو را
			 * می‌بست. کاربر فقط یک پرش می‌دید.
			 *
			 * حالا فقط جایی که صفحه‌کلید واقعی و اشاره‌گر دقیق هست
			 * (کامپیوتر) خودکار فوکوس می‌شود. روی گوشی کاربر خودش
			 * روی کادر جستجو می‌زند — و آن‌وقت دیگر کشو بسته نمی‌شود. */
			if (searchInp) {
				searchInp.value = '';
				if (finePointer()) setTimeout(function(){ searchInp.focus(); }, 60);
			}
			/* 🐛 ۶.۱۸.۷.۲۹ — کارفرما: «وقتی می‌زنم رو انتخاب کنید می‌ره کادر».
			 *
			 * دو منبعِ پرش اینجا بود:
			 *   ۱) scrollIntoView فقط داخلِ خودِ فهرست اسکرول می‌کند، ولی چون
			 *      در همان لحظه فهرست هنوز محدود نشده بود، اسکرول به صفحه
			 *      سرریز می‌کرد و کل صفحه می‌پرید.
			 *   ۲) window.scrollBy که صفحه را جابه‌جا می‌کرد.
			 *
			 * حالا: اول ارتفاع فهرست محدود می‌شود، بعد فقط خودِ فهرست
			 * اسکرول می‌شود. صفحه هرگز جابه‌جا نمی‌شود. */
			var on = list.querySelector('.pzc-sel-opt.sel');
			if (on) {
				var delta = on.offsetTop - list.scrollTop;
				if (delta > list.clientHeight - 36) {
					list.scrollTop = delta - list.clientHeight + 36;
				}
			}
		}

		function close() {
			box.classList.remove('open');
			btn.setAttribute('aria-expanded', 'false');
			if (openOne === close) { openOne = null; placeOne = null; }
		}

		function pick(i) {
			sel.selectedIndex = i;
			/* 🔴 رویداد واقعی — تا منطق وابستهٔ شهرستان کار کند */
			sel.dispatchEvent(new Event('change', { bubbles: true }));
			sel.classList.remove('err');
			paint();
			close();
			btn.focus();
		}

		btn.addEventListener('click', function (e) {
			e.preventDefault(); e.stopPropagation();
			box.classList.contains('open') ? close() : open();
		});

		menu.addEventListener('click', function (e) {
			e.stopPropagation();
		});

		list.addEventListener('click', function (e) {
			var it = e.target.closest('.pzc-sel-opt');
			if (it) {
				e.preventDefault(); e.stopPropagation();
				pick(+it.dataset.i);
			}
		});

		if (searchInp) {
			searchInp.addEventListener('input', function () { fill(searchInp.value); });
			searchInp.addEventListener('keydown', function (e) {
				if (e.key === 'Escape') { close(); btn.focus(); }
				if (e.key === 'Enter') {
					e.preventDefault();
					var first = list.querySelector('.pzc-sel-opt:not(.ph)');
					if (first) pick(+first.dataset.i);
				}
			});
		}

		btn.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
				e.preventDefault(); open();
			}
			if (e.key === 'Escape') close();
		});

		/* اگر کد دیگری مقدار را عوض کرد (مثل کشوی وابسته) */
		sel.addEventListener('change', paint);
		sel.addEventListener('pzc:refresh', function () { paint(); fill(''); });

		/* 🐛 ۶.۱۸.۷.۳۰ — کشوی وابسته وقتی خالی/غیرفعال می‌شود باید
		   همین‌جا هم درست دیده شود (نه فقط پس از انتخاب). */
		sel.addEventListener('pzc:paint', paint);

		paint();

		/* 🐛 ۶.۱۸.۷.۲۹ — کشوهایی که از بیرون (کشوی وابستهٔ شهرستان) خالی یا
		   غیرفعال می‌شوند باید فوراً هم‌شکل شوند، وگرنه متنِ کهنه می‌ماند. */
		sel.addEventListener('pzc:paint', paint);
		sel.__pzcPaint = paint;
	}

	/* 🌐 نسخه ۳.۴۵.۰ — کدام کشویی‌ها؟
	   پیش‌فرض: سامانهٔ خودرو (.pzc-wrap) و کارتابل مدیر (.pz-hr-wrap).

	   🐛 ۶.۱۸.۷.۳۰ — کارفرما با اسکرینِ «نظرسنجی اماکن»:
	   «این چیه چرا همجا میاد اینو درست کن» — کشوی **بومیِ مرورگر**
	   بود، چون صفحهٔ اماکن کلاسِ .pzc-wrap/.pz-hr-wrap ندارد و اسکن
	   هیچ‌وقت به آن نمی‌رسید. حالا هر کشویی که در این صفحه‌ها باشد
	   (و data-pz-skip نداشته باشد) خودکار پوشانده می‌شود.

	   استثناها: چندانتخابی، فهرست بازشده (size>1) و هر کشویی که
	   خودش data-pz-skip داشته باشد (مثلاً کشوی مخفی شهرستان). */
	var BASE = '.pzc-wrap select, .pz-hr-wrap select, .pzl-wrap select, .pzl-lm select';
	/* صفحه‌هایی که کشویی‌شان باید همین ظاهر را بگیرد */
	var PAGES = '.pzfac-form select, .pzfac-row select, .pzfac-card select, .pz-survey-form select';

	function scan() {
		var q = (window.PZSEL && window.PZSEL.sel) || (BASE + ', ' + PAGES);
		Array.prototype.forEach.call(document.querySelectorAll(q), function (sel) {
			if (sel.multiple) return;
			if (sel.size > 1) return;
			if (sel.hasAttribute('data-pz-skip')) return;
			build(sel);
		});
	}

	/* 🐛 ۶.۱۸.۷.۲۹ — رنگ‌آمیزیِ دستی از بیرون (بدون بازسازی کشو) */
	function paintSel(sel) {
		if (!sel) return;
		if (sel.__pzcPaint) { sel.__pzcPaint(); return; }
		sel.dispatchEvent(new Event('pzc:paint'));
	}

	/* آیا دستگاه صفحه‌کلید و موس واقعی دارد؟ (کامپیوتر بله، گوشی نه) */
	function finePointer() {
		return !!(window.matchMedia &&
			window.matchMedia('(hover: hover) and (pointer: fine)').matches);
	}

	document.addEventListener('click', function (e) {
		if (openOne && !e.target.closest('.pzc-sel')) openOne();
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && openOne) openOne();
	});

	/* 🐛 باگ ۶۱ — نسخه ۳.۴۳.۰
	 *
	 * قبلاً این بود:  window.addEventListener('resize', ... openOne() )
	 * یعنی «هر تغییر اندازهٔ پنجره = کشو را ببند».
	 *
	 * روی کامپیوتر بی‌ضرر بود، ولی روی گوشی فاجعه:
	 *   · بالا آمدن صفحه‌کلید مجازی  → resize
	 *   · جمع/باز شدن نوار نشانی مرورگر هنگام اسکرول → resize
	 *   · چرخاندن گوشی → resize
	 * پس کشو «باز می‌شد و بلافاصله ناپدید می‌شد».
	 *
	 * درست: بستن لازم نیست؛ فقط باید دوباره جاگذاری شود تا
	 * بالا/پایین درست بنشیند. فقط چرخش واقعی گوشی کشو را می‌بندد. */
	var rzT = null;
	window.addEventListener('resize', function () {
		if (!openOne) return;
		clearTimeout(rzT);
		rzT = setTimeout(function () { if (placeOne) placeOne(); }, 60);
	});

	if (window.matchMedia) {
		var mq = window.matchMedia('(orientation: portrait)');
		var onRot = function () { if (openOne) openOne(); };
		if (mq.addEventListener) mq.addEventListener('change', onRot);
		else if (mq.addListener) mq.addListener(onRot);
	}

	scan();
	/* کشوی شهرستان بعداً ساخته می‌شود — چند بار سر بزن */
	setTimeout(scan, 300);
	setTimeout(scan, 1200);

	/* اگر بخشی از صفحه بعداً با جاوااسکریپت ساخته شد (مثل کشوی
	   وابستهٔ شهرستان یا جدولی که با ایجکس تازه می‌شود) خودکار
	   پوشش داده شود. */
	if (window.MutationObserver) {
		var mo = new MutationObserver(function () {
			clearTimeout(window.__pzSelT);
			window.__pzSelT = setTimeout(scan, 120);
		});
		mo.observe(document.body, { childList: true, subtree: true });
	}

	/* برای صدا زدن دستی از بیرون */
	window.pzSelectScan = scan;
	window.pzSelectPaint = paintSel;

})();
