/* ═══════════════════════════════════════════════════════════
 *  🖨 «یک صفحه، نه یک صفحه و نیم» — نسخه ۳.۴۶.۰
 *
 *  خواستهٔ کارفرما:
 *    «پرینتش رو یک صفحه — الان فقط یه متن کوچیک رفته صفحه دوم
 *     الکی شده، اینم درست کن»
 *
 *  CSS تا جای ممکن فضای هدررفته را حذف کرد (پروندهٔ
 *  pz-print.css). ولی یک حالت می‌ماند: وقتی محتوا فقط
 *  «کمی» از یک صفحه بیشتر است و چند خط به صفحهٔ بعد می‌رود.
 *
 *  این اسکریپت درست پیش از چاپ، ارتفاع واقعی را اندازه
 *  می‌گیرد و اگر با یک کوچک‌سازی کم (حداکثر ۲۰٪) یک صفحهٔ
 *  کامل صرفه‌جویی می‌شود، همان‌قدر کوچک می‌کند — نه بیشتر.
 *
 *  قاعده‌ها:
 *    · هرگز زیر ۸۰٪ کوچک نمی‌کند (خوانایی حفظ شود)
 *    · فقط وقتی واقعاً یک صفحه کم می‌شود
 *    · بعد از چاپ همه‌چیز به حالت اول برمی‌گردد
 *    · اگر مرورگر zoom را نفهمد، هیچ اتفاقی نمی‌افتد (بی‌خطر)
 * ═══════════════════════════════════════════════════════════ */

(function () {
	'use strict';

	/* اندازهٔ کاغذ A4 در واحد پیکسل چاپ:
	   ۱ اینچ = ۹۶ پیکسل · A4 = 8.27 × 11.69 اینچ
	   حاشیهٔ @page در pz-print.css برابر ۱۰ میلی‌متر است. */
	var MM   = 96 / 25.4;
	var PAGE_H = (297 - 20) * MM;          /* ≈ 1047 پیکسل فضای مفید */
	var MIN_SCALE = 0.8;                   /* کمتر از این، ریز و ناخواناست */

	function roots() {
		var r = [];
		var sheet = document.querySelector('.pzc-print');   /* برگهٔ چاپ کارمند */
		if (sheet) { r.push(sheet); return r; }             /* اگر هست، فقط همان */

		var wrap = document.querySelector('.pz-hr-wrap');   /* کارتابل مدیر */
		if (wrap) r.push(wrap);
		return r;
	}

	function fit(el) {
		if (!el) return;

		/* 🔒 فقط وقتی چیدمان «چاپ» واقعاً فعال است اندازه می‌گیریم.
		   اگر با چیدمان صفحهٔ معمولی اندازه بگیریم، عدد بزرگ‌تر است و
		   بی‌خود کوچک می‌کند. اگر مرورگر matchMedia نداشت، هیچ کاری
		   نمی‌کنیم (بی‌خطر). */
		if (!window.matchMedia || !window.matchMedia('print').matches) return;

		el.classList.add('pz-fit');
		el.style.setProperty('--pz-fit', '1');

		var h = el.scrollHeight;
		if (!h) return;

		var pages = Math.ceil(h / PAGE_H);
		if (pages < 2) return;                    /* همین حالا یک صفحه است */

		/* چقدر از صفحهٔ آخر پر شده؟ */
		var lastFill = (h - (pages - 1) * PAGE_H) / PAGE_H;

		/* فقط «سرریزِ کم» را جمع می‌کنیم:
		     · صفحهٔ آخر حداکثر یک‌سوم پر باشد
		     · و گزارش خیلی طولانی نباشد
		   وگرنه کوچک کردن یعنی ریز شدن متن بدون صرفه‌جویی. */
		if (lastFill > 0.3 || pages > 4) return;

		var target = (pages - 1) * PAGE_H;        /* می‌خواهیم در همین تعداد جا شود */
		var scale  = target / h;

		if (scale < MIN_SCALE) return;            /* بیش از حد ریز می‌شد */

		/* کمی احتیاط تا سطر آخر نچسبد به لبهٔ کاغذ */
		scale = Math.max(MIN_SCALE, Math.floor(scale * 100) / 100 - 0.01);

		el.style.setProperty('--pz-fit', String(scale));
		el.dataset.pzFit = String(scale);

		/* بازبینی: اگر با این کوچک‌سازی واقعاً صفحه‌ای صرفه‌جویی
		   نشد (مثلاً متن دوباره چیده شد و بلندتر ماند)، برگرد.
		   ارتفاع ظاهری بعد از zoom را می‌سنجیم. */
		var real = el.getBoundingClientRect().height;
		if (real > target + 6) {
			el.style.setProperty('--pz-fit', '1');
			delete el.dataset.pzFit;
		}
	}

	function reset(el) {
		if (!el) return;
		el.classList.remove('pz-fit');
		el.style.removeProperty('--pz-fit');
		delete el.dataset.pzFit;
	}

	function before() { roots().forEach(fit); }
	function after()  { roots().forEach(reset); }

	window.addEventListener('beforeprint', before);
	window.addEventListener('afterprint', after);

	/* سافاری و بعضی مرورگرهای قدیمی beforeprint ندارند */
	if (window.matchMedia) {
		var mq = window.matchMedia('print');
		var onMq = function (e) { (e.matches ? before : after)(); };
		if (mq.addEventListener) mq.addEventListener('change', onMq);
		else if (mq.addListener) mq.addListener(onMq);
	}

	/* برای صدا زدن دستی از جاهای دیگر (مثل دکمهٔ چاپ کارمند) */
	window.pzPrintFit   = before;
	window.pzPrintReset = after;
})();
