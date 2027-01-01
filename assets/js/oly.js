/* ═══════════════════════════════════════════════════════════
 *  🏆 نظرسنجی برگزاری دومین المپیاد بانوان — اسکریپت · نسخه ۶.۱۶.۰
 *
 *  ۱) کشویی وابستهٔ مرحلهٔ ۱: رشتهٔ ورزشی → گروه ۱ تا ۶ آمادگی جسمانی
 *     همراه با ارسال رویداد pzc:refresh برای کشویی گرادیان قالب (pz-select.js)
 *  ۲) سؤال ۱۰ (گردشگری): نمایش/پنهان کردن ستاره‌ها بر اساس «شرکت کردم / شرکت نکردم»
 *  ۳) برچسب زندهٔ ستاره‌ها و تیک سبز ردیف‌های پاسخ‌داده‌شده
 * ═══════════════════════════════════════════════════════════ */

(function () {
	'use strict';

	/* ── ۱) کشویی وابستهٔ رشتهٔ ورزشی → گروه آمادگی جسمانی ── */
	function syncOlyGroup() {
		var sport = document.getElementById('pzoly-sport');
		var wrap  = document.getElementById('pzoly-group-wrap');
		var grp   = document.getElementById('pzoly-group');
		if (!sport || !grp) return;

		var isFit = (sport.value === 'fitness');
		if (wrap) {
			wrap.style.display = isFit ? '' : 'none';
		}
		grp.disabled = !isFit;
		grp.required = isFit;
		if (!isFit) {
			grp.selectedIndex = 0;
		}
		/* اطلاع به کشویی سفارشی قالب (pz-select.js — قانون ۱۹) */
		grp.dispatchEvent(new CustomEvent('pzc:refresh'));
	}

	document.addEventListener('change', function (e) {
		if (!e.target) return;
		if (e.target.id === 'pzoly-sport') {
			syncOlyGroup();
		}
		/* سؤال ۱ یا سؤال ۱۰ (بله/خیر) → روشن کردن کادر .done */
		if (e.target.name === 'q1') {
			var kpi1 = e.target.closest('.pz-hr-kpi');
			if (kpi1) kpi1.classList.add('done');
		}
		if (e.target.name === 'q10_att') {
			syncOlyQ10();
		}
		if (e.target.name === 'q11[]') {
			var kpi11 = e.target.closest('.pz-hr-kpi');
			if (kpi11) {
				var any = kpi11.querySelector('input[name="q11[]"]:checked');
				kpi11.classList.toggle('done', !!any);
			}
		}
	});

	/* ── ۲) سؤال ۱۰: شرکت کردم ← نمایش ستاره‌ها / شرکت نکردم ← پنهان کردن ستاره‌ها ── */
	function syncOlyQ10() {
		var sub = document.getElementById('pzoly-q10-sub');
		if (!sub) return;
		var sel = document.querySelector('input[name="q10_att"]:checked');
		var val = sel ? sel.value : '';
		var yes = (val === 'شرکت کردم');
		sub.style.display = yes ? 'flex' : 'none';

		var kpi = sub.closest('.pz-hr-kpi');
		if (!yes) {
			/* اگر شرکت نکرده، ستاره‌های قبلی پاک شوند تا به اشتباه ارسال نشوند */
			Array.prototype.forEach.call(sub.querySelectorAll('.pz-sv-radio'), function (r) {
				r.checked = false;
			});
			var lbl = sub.querySelector('.pz-sv-label');
			if (lbl) { lbl.textContent = ''; lbl.classList.remove('is-on'); }
			if (kpi) kpi.classList.toggle('done', val !== '');
		} else {
			var hasStar = sub.querySelector('.pz-sv-radio:checked');
			if (kpi) kpi.classList.toggle('done', !!hasStar);
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		syncOlyGroup();
		syncOlyQ10();
	});
	if (document.readyState !== 'loading') {
		syncOlyGroup();
		syncOlyQ10();
	}
})();
