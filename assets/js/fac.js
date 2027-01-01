/**
 * 🏨 نظرسنجی اماکن — تقویم و ساعت شمسی + کشویی وابسته
 * نسخه ۴.۰.۰ — بدون هیچ کتابخانهٔ بیرونی
 */
(function () {
	'use strict';

	/* ═══════════ ۱) تبدیل تاریخ (همان الگوریتم سمت سرور) ═══════════ */

	function g2j(gy, gm, gd) {
		var gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
		var gy2 = (gm > 2) ? (gy + 1) : gy;
		var days = 355666 + (365 * gy) + Math.floor((gy2 + 3) / 4) -
			Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400) + gd + gdm[gm - 1];
		var jy = -1595 + (33 * Math.floor(days / 12053));
		days %= 12053;
		jy += 4 * Math.floor(days / 1461);
		days %= 1461;
		if (days > 365) { jy += Math.floor((days - 1) / 365); days = (days - 1) % 365; }
		var jm, jd;
		if (days < 186) { jm = 1 + Math.floor(days / 31); jd = 1 + (days % 31); }
		else { jm = 7 + Math.floor((days - 186) / 30); jd = 1 + ((days - 186) % 30); }
		return [jy, jm, jd];
	}

	function j2g(jy, jm, jd) {
		jy += 1595;
		var days = -355668 + (365 * jy) + (Math.floor(jy / 33) * 8) +
			Math.floor(((jy % 33) + 3) / 4) + jd +
			((jm < 7) ? ((jm - 1) * 31) : (((jm - 7) * 30) + 186));
		var gy = 400 * Math.floor(days / 146097);
		days %= 146097;
		if (days > 36524) {
			gy += 100 * Math.floor(--days / 36524);
			days %= 36524;
			if (days >= 365) days++;
		}
		gy += 4 * Math.floor(days / 1461);
		days %= 1461;
		if (days > 365) { gy += Math.floor((days - 1) / 365); days = (days - 1) % 365; }
		var gd = days + 1;
		var leap = ((gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0));
		var sal = [0, 31, leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
		var gm = 0;
		while (gm < 13 && gd > sal[gm]) { gd -= sal[gm]; gm++; }
		return [gy, gm, gd];
	}

	function jLeap(jy) {
		var b = j2g(jy, 12, 30), c = g2j(b[0], b[1], b[2]);
		return (c[0] === jy && c[1] === 12 && c[2] === 30);
	}

	function jDays(jy, jm) {
		if (jm <= 6) return 31;
		if (jm <= 11) return 30;
		return jLeap(jy) ? 30 : 29;
	}

	/** روز هفتهٔ اول ماه — ۰ شنبه */
	function jFirstW(jy, jm) {
		var g = j2g(jy, jm, 1);
		var w = new Date(g[0], g[1] - 1, g[2]).getDay();   /* ۰ یکشنبه */
		return (w + 1) % 7;
	}

	function pad(n) { return (n < 10 ? '0' : '') + n; }

	var MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
		'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
	var WDAYS = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];

	function todayJ() {
		var d = new Date();
		return g2j(d.getFullYear(), d.getMonth() + 1, d.getDate());
	}

	/* ═══════════ ۲) پنجرهٔ بازشو ═══════════ */

	var openPop = null;

	function closePop() {
		if (openPop) { openPop.remove(); openPop = null; }
	}

	document.addEventListener('click', function (e) {
		if (openPop && !openPop.contains(e.target) && !e.target.closest('[data-pzfac]')) closePop();
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') closePop();
	});

	function placePop(pop, input) {
		var r = input.getBoundingClientRect();
		pop.style.position = 'absolute';
		pop.style.top = (window.scrollY + r.bottom + 6) + 'px';
		pop.style.left = (window.scrollX + r.left) + 'px';
		document.body.appendChild(pop);
		/* اگر از پایین صفحه بیرون زد، بالای کادر باز شود */
		var pr = pop.getBoundingClientRect();
		if (pr.bottom > window.innerHeight) {
			pop.style.top = (window.scrollY + r.top - pr.height - 6) + 'px';
		}
	}

	/* ═══════════ ۳) تقویم ═══════════ */

	function openCal(input) {
		closePop();

		var cur = (input.value || '').replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); });
		var m = cur.match(/^(\d{4})\D(\d{1,2})\D(\d{1,2})$/);
		var t = todayJ();
		var vy = m ? +m[1] : t[0], vm = m ? +m[2] : t[1], vd = m ? +m[3] : 0;

		var pop = document.createElement('div');
		pop.className = 'pzfac-pop';
		openPop = pop;

		var mode = 'day';          /* day | pick (ماه) | years (سال) */
		var yPage = 0;             /* صفحهٔ ۱۲تایی سال‌ها */

		/* 📅 ۴.۳.۰ — خواستهٔ کارفرما: «روی سال که زد، سال‌های متفاوت بیاید» */
		function drawYears() {
			var base = vy - 5 + (yPage * 12);
			var html = '<div class="pzfac-pop-h">' +
				'<button type="button" class="pzfac-nav" data-yp="-1">‹</button>' +
				'<b>' + base + ' — ' + (base + 11) + '</b>' +
				'<button type="button" class="pzfac-nav" data-yp="1">›</button></div>' +
				'<div class="pzfac-months">';
			for (var i = 0; i < 12; i++) {
				var y = base + i;
				html += '<button type="button" class="pzfac-m' + (y === vy ? ' on' : '') +
					'" data-yy="' + y + '">' + y + '</button>';
			}
			html += '</div><div class="pzfac-pop-f">' +
				'<button type="button" class="pzfac-back">بازگشت به ماه‌ها</button></div>';
			pop.innerHTML = html;
		}

		function drawPick() {
			var html = '<div class="pzfac-pop-h">' +
				'<button type="button" class="pzfac-nav" data-y="-1">‹</button>' +
				'<button type="button" class="pzfac-title pzfac-ytitle">' + vy + ' <span>▾</span></button>' +
				'<button type="button" class="pzfac-nav" data-y="1">›</button></div>' +
				'<div class="pzfac-months">';
			for (var m = 1; m <= 12; m++) {
				html += '<button type="button" class="pzfac-m' + (m === vm ? ' on' : '') +
					'" data-m="' + m + '">' + MONTHS[m - 1] + '</button>';
			}
			html += '</div><div class="pzfac-pop-f">' +
				'<button type="button" class="pzfac-back">بازگشت به روزها</button></div>';
			pop.innerHTML = html;
		}

		function draw() {
			if (mode === 'years') { drawYears(); return; }
			if (mode === 'pick')  { drawPick();  return; }
			var html = '<div class="pzfac-pop-h">' +
				'<button type="button" class="pzfac-nav" data-go="-1">‹</button>' +
				'<button type="button" class="pzfac-title">' + MONTHS[vm - 1] + ' ' + vy +
				' <span>▾</span></button>' +
				'<button type="button" class="pzfac-nav" data-go="1">›</button></div>' +
				'<div class="pzfac-grid">';
			WDAYS.forEach(function (w) { html += '<span class="pzfac-w">' + w + '</span>'; });
			var first = jFirstW(vy, vm), n = jDays(vy, vm);
			for (var i = 0; i < first; i++) html += '<span></span>';
			for (var d = 1; d <= n; d++) {
				var on = (m && +m[1] === vy && +m[2] === vm && d === vd) ? ' on' : '';
				var td = (t[0] === vy && t[1] === vm && t[2] === d) ? ' today' : '';
				html += '<button type="button" class="pzfac-d' + on + td + '" data-d="' + d + '">' + d + '</button>';
			}
			html += '</div><div class="pzfac-pop-f">' +
				'<button type="button" class="pzfac-today">امروز</button>' +
				'<button type="button" class="pzfac-clear">پاک کردن</button></div>';
			pop.innerHTML = html;
		}

		draw();
		placePop(pop, input);

		pop.addEventListener('click', function (e) {
			/* 🐛 ۴.۲.۰ — گزارش کارفرما: «وقتی دکمهٔ رفتن را می‌زنم تقویم بسته می‌شود»
			   ریشه: با زدن فلش، محتوای پنجره دوباره ساخته می‌شد و عنصرِ کلیک‌شده
			   از صفحه حذف می‌شد؛ بعد شنوندهٔ «کلیک بیرون» آن را «بیرون» می‌دید
			   و پنجره را می‌بست. با نرساندن رویداد به document حل شد. */
			e.stopPropagation();

			/* 🐛 آزمون مرورگر: در حالت انتخاب ماه، دکمه‌های سال هم کلاس
			   pzfac-nav دارند؛ بدون [data-go] ماه NaN می‌شد و سال عوض نمی‌شد. */
			var nav = e.target.closest('.pzfac-nav[data-go]');
			if (nav) {
				vm += +nav.dataset.go;
				if (vm < 1) { vm = 12; vy--; }
				if (vm > 12) { vm = 1; vy++; }
				draw();
				return;
			}
			/* سال جلو/عقب در حالت انتخاب ماه */
			var ynav = e.target.closest('[data-y]');
			if (ynav) { vy += +ynav.dataset.y; draw(); return; }

			/* صفحهٔ بعد/قبلِ سال‌ها */
			var yp = e.target.closest('[data-yp]');
			if (yp) { yPage += +yp.dataset.yp; draw(); return; }

			/* کلیک روی خودِ سال → شبکهٔ سال‌ها */
			if (e.target.closest('.pzfac-ytitle')) { mode = 'years'; yPage = 0; draw(); return; }

			/* یک سال انتخاب شد */
			var ybtn = e.target.closest('[data-yy]');
			if (ybtn) { vy = +ybtn.dataset.yy; mode = 'pick'; draw(); return; }

			/* کلیک روی «مهر ۱۴۰۵» → انتخاب ماه و سال */
			if (e.target.closest('.pzfac-title')) { mode = 'pick'; draw(); return; }

			var mbtn = e.target.closest('.pzfac-m');
			if (mbtn) { vm = +mbtn.dataset.m; mode = 'day'; draw(); return; }

			if (e.target.closest('.pzfac-back')) {
				mode = (mode === 'years') ? 'pick' : 'day';
				draw();
				return;
			}

			var day = e.target.closest('.pzfac-d');
			if (day) {
				input.value = vy + '/' + pad(vm) + '/' + pad(+day.dataset.d);
				input.dispatchEvent(new Event('change', { bubbles: true }));
				closePop();
				return;
			}
			if (e.target.closest('.pzfac-today')) {
				var tt = todayJ();
				input.value = tt[0] + '/' + pad(tt[1]) + '/' + pad(tt[2]);
				input.dispatchEvent(new Event('change', { bubbles: true }));
				closePop();
				return;
			}
			if (e.target.closest('.pzfac-clear')) {
				input.value = '';
				closePop();
			}
		});
	}

	/* ═══════════ ۴) ساعت ═══════════ */

	function openTime(input) {
		closePop();

		var cur = (input.value || '').match(/^(\d{1,2}):(\d{1,2})$/);
		var hh = cur ? +cur[1] : new Date().getHours();
		var mm = cur ? +cur[2] : 0;

		var pop = document.createElement('div');
		pop.className = 'pzfac-pop pzfac-pop-t';
		openPop = pop;

		/* 🔄 ۴.۳.۰ — خواستهٔ کارفرما: «ساعت و دقیقه را برعکس کن»
		   حالا مثل خودِ نوشتن ساعت است: ۱۴:۳۰ → ساعت سمت چپ، دقیقه سمت راست
		   (با direction:ltr روی .pzfac-cols در fac.css). */
		var h = '<div class="pzfac-pop-h"><b>ساعت را انتخاب کنید</b></div><div class="pzfac-cols">';
		h += '<div class="pzfac-col" data-k="h">';
		for (var i = 0; i < 24; i++) h += '<button type="button" data-v="' + i + '"' +
			(i === hh ? ' class="on"' : '') + '>' + pad(i) + '</button>';
		h += '</div><div class="pzfac-col" data-k="m">';
		for (var j = 0; j < 60; j += 5) h += '<button type="button" data-v="' + j + '"' +
			(j === mm ? ' class="on"' : '') + '>' + pad(j) + '</button>';
		h += '</div></div><div class="pzfac-pop-f">' +
			'<button type="button" class="pzfac-ok">تأیید</button>' +
			'<button type="button" class="pzfac-clear">پاک کردن</button></div>';
		pop.innerHTML = h;
		placePop(pop, input);

		function paint() {
			pop.querySelectorAll('.pzfac-col[data-k="h"] button').forEach(function (b) {
				b.classList.toggle('on', +b.dataset.v === hh);
			});
			pop.querySelectorAll('.pzfac-col[data-k="m"] button').forEach(function (b) {
				b.classList.toggle('on', +b.dataset.v === mm);
			});
			input.value = pad(hh) + ':' + pad(mm);
		}

		pop.addEventListener('click', function (e) {
			e.stopPropagation();
			var b = e.target.closest('.pzfac-col button');
			if (b) {
				if (b.parentNode.dataset.k === 'h') hh = +b.dataset.v; else mm = +b.dataset.v;
				paint();
				return;
			}
			if (e.target.closest('.pzfac-ok')) { paint(); closePop(); }
			if (e.target.closest('.pzfac-clear')) { input.value = ''; closePop(); }
		});

		/* ستون‌ها روی مقدار فعلی اسکرول شوند */
		var onH = pop.querySelector('.pzfac-col[data-k="h"] .on');
		if (onH) onH.scrollIntoView({ block: 'center' });
		var onM = pop.querySelector('.pzfac-col[data-k="m"] .on');
		if (onM) onM.scrollIntoView({ block: 'center' });
	}

	/* ═══════════ ۵) وصل کردن به کادرها ═══════════ */

	document.addEventListener('click', function (e) {
		var el = e.target.closest('[data-pzfac]');
		if (!el) return;
		e.preventDefault();
		if (el.dataset.pzfac === 'date') openCal(el);
		if (el.dataset.pzfac === 'time') openTime(el);
	});

	/* ═══════════ ۶) کشویی وابسته: استان → امکان ═══════════ */

	function fillPlaces() {
		var prov = document.getElementById('pzfac-prov');
		var place = document.getElementById('pzfac-place');
		if (!prov || !place || !window.PZFAC) return;

		var list = (PZFAC.places && PZFAC.places[prov.value]) || [];
		var keep = place.dataset.sel || '';
		place.innerHTML = '<option value="">' +
			(prov.value ? (list.length ? '— انتخاب کنید —' : 'برای این استان امکانی ثبت نشده') : 'اول استان را انتخاب کنید') +
			'</option>';
		list.forEach(function (p) {
			var o = document.createElement('option');
			o.value = p[0];
			o.textContent = p[1];
			if (String(p[0]) === String(keep)) o.selected = true;
			place.appendChild(o);
		});
		place.disabled = !list.length;

		/* 🔗 کشویی سفارشی قالب (pz-select.js) خودش را از روی همین
		   <select> ساخته؛ باید بداند گزینه‌ها عوض شده‌اند. */
		place.dispatchEvent(new CustomEvent('pzc:refresh'));
	}

	document.addEventListener('change', function (e) {
		if (e.target && e.target.id === 'pzfac-prov') {
			var place = document.getElementById('pzfac-place');
			if (place) place.dataset.sel = '';
			fillPlaces();
		}
	});

	document.addEventListener('DOMContentLoaded', fillPlaces);
	if (document.readyState !== 'loading') fillPlaces();

	/* ═══════════ ۷) ستاره‌ها ═══════════
	   خودِ رنگ‌شدن ستاره‌ها با CSS انجام می‌شود (رادیو + ~).
	   این بخش فقط برچسب کنار ستاره‌ها را می‌نویسد — دقیقاً مثل
	   سامانهٔ ارزیابی عملکرد (hr.js) و نظرسنجی کربلا. */

	function facLabel(box) {
		var checked = box.querySelector('.pz-sv-radio:checked');
		var label   = box.querySelector('.pz-sv-label');
		if (!label) return;
		if (checked) {
			var star = box.querySelector('label[for="' + checked.id + '"]');
			label.textContent = star ? (star.getAttribute('data-label') || '') : '';
			label.classList.add('is-on');
			box.closest('.pz-hr-kpi').classList.add('done');
		} else {
			label.textContent = '';
			label.classList.remove('is-on');
		}
	}

	function facStarsInit() {
		var boxes = document.querySelectorAll('.pzfac-form .pz-sv-stars');
		Array.prototype.forEach.call(boxes, function (box) {
			var label = box.querySelector('.pz-sv-label');
			if (!label) return;

			/* عبور موس → برچسب همان ستاره */
			Array.prototype.forEach.call(box.querySelectorAll('.pz-sv-star'), function (st) {
				var show = function () {
					label.textContent = st.getAttribute('data-label') || '';
					label.classList.add('is-on');
				};
				st.addEventListener('mouseenter', show);
				st.addEventListener('touchstart', show, { passive: true });
			});

			/* موس که رفت → برچسب ستارهٔ انتخاب‌شده */
			box.addEventListener('mouseleave', function () { facLabel(box); });

			box.addEventListener('change', function () { facLabel(box); });
			facLabel(box);
		});
	}

	document.addEventListener('DOMContentLoaded', facStarsInit);
	if (document.readyState !== 'loading') facStarsInit();
})();
