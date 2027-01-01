/**
 * نظرسنجی هتل — تعامل ستاره‌ها
 * نسخه ۱.۷.۰
 *
 * ⚠️ فایل مستقل — main.js دست‌نخورده می‌ماند
 * همهٔ کارها با محافظ نوشته شده تا در صفحات دیگر خطا ندهد
 */
(function () {
	'use strict';

	var FA = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];

	function faNum(n) {
		return String(n).replace(/\d/g, function (d) { return FA[+d]; });
	}

	function ready(fn) {
		if (document.readyState !== 'loading') fn();
		else document.addEventListener('DOMContentLoaded', fn);
	}

	function init() {

		/* ---------- ۱) تبدیل ارقام فارسی در ورودی‌ها ---------- */
		var numInputs = document.querySelectorAll('#pz_sv_mobile, #pz_sv_nid');
		Array.prototype.forEach.call(numInputs, function (el) {
			el.addEventListener('input', function () {
				var v = el.value;
				// فارسی و عربی → لاتین
				v = v.replace(/[۰-۹]/g, function (c) { return String(c.charCodeAt(0) - 1776); });
				v = v.replace(/[٠-٩]/g, function (c) { return String(c.charCodeAt(0) - 1632); });
				v = v.replace(/\D/g, '');
				if (el.value !== v) el.value = v;
			});
		});

		/* ---------- ۲) شمارش معکوس ارسال دوبارهٔ کد ---------- */
		var resend = document.getElementById('pz-sv-resend');
		if (resend) {
			var left = parseInt(resend.getAttribute('data-wait'), 10);
			if (isNaN(left)) left = 0;
			var base = resend.textContent.trim();

			if (left > 0) {
				resend.disabled = true;
				var tick = function () {
					if (left <= 0) {
						resend.disabled = false;
						resend.textContent = base;
						clearInterval(timer);
						return;
					}
					resend.textContent = base + ' (' + faNum(left) + ' ثانیه)';
					left--;
				};
				tick();
				var timer = setInterval(tick, 1000);
			}
		}

		/* ---------- ۳) کادر کد تأیید ---------- */
		var codeBox = document.getElementById('pz_sv_code');
		if (codeBox) {
			codeBox.addEventListener('input', function () {
				var v = codeBox.value;
				v = v.replace(/[۰-۹]/g, function (c) { return String(c.charCodeAt(0) - 1776); });
				v = v.replace(/[٠-٩]/g, function (c) { return String(c.charCodeAt(0) - 1632); });
				v = v.replace(/\D/g, '');
				if (codeBox.value !== v) codeBox.value = v;

				// ارسال خودکار وقتی کد کامل شد
				var max = parseInt(codeBox.getAttribute('maxlength'), 10);
				if (max && v.length === max) {
					var f = codeBox.form;
					if (f) {
						var btn = f.querySelector('button[type="submit"]:not([name])');
						if (btn) setTimeout(function () { btn.click(); }, 220);
					}
				}
			});
		}

		/* ---------- ۴) محو خودکار پیام موفقیت بعد از ۴ ثانیه ---------- */
		var fadeMsgs = document.querySelectorAll('[data-autohide]');
		Array.prototype.forEach.call(fadeMsgs, function (el) {
			var ms = parseInt(el.getAttribute('data-autohide'), 10);
			if (isNaN(ms) || ms <= 0) return;
			setTimeout(function () {
				el.classList.add('is-fading');
				setTimeout(function () {
					if (el.parentNode) el.parentNode.removeChild(el);
				}, 500);
			}, ms);
		});

		/* ---------- ۵) شمارش معکوس بازگشت به صفحهٔ اصلی ---------- */
		var cd = document.getElementById('pz-sv-countdown');
		if (cd) {
			var left = parseInt(cd.getAttribute('data-sec'), 10);
			var url  = cd.getAttribute('data-url') || '/';
			var numEl = cd.querySelector('b');
			if (!isNaN(left) && left > 0 && numEl) {
				var cdTimer = setInterval(function () {
					left--;
					if (left <= 0) {
						clearInterval(cdTimer);
						try { window.location.href = url; } catch (e) {}
						return;
					}
					numEl.textContent = faNum(left);
				}, 1000);

				// اگر کاربر دکمه‌ای زد، شمارش متوقف شود
				var stopBtns = document.querySelectorAll('[data-stop-countdown]');
				Array.prototype.forEach.call(stopBtns, function (b) {
					b.addEventListener('click', function () {
						clearInterval(cdTimer);
						if (cd.parentNode) cd.parentNode.removeChild(cd);
					});
				});
			}
		}

		/* ---------- ۶) ستاره‌ها ---------- */
		var form = document.querySelector('.pz-sv-form');
		if (!form) return;                       // محافظ: صفحات دیگر

		var groups = form.querySelectorAll('.pz-sv-q');
		if (!groups.length) return;              // محافظ

		var doneEl = form.querySelector('.pz-sv-done');

		function updateProgress() {
			var n = 0;
			Array.prototype.forEach.call(groups, function (g) {
				if (g.querySelector('.pz-sv-radio:checked')) n++;
			});
			if (doneEl) doneEl.textContent = faNum(n);
		}

		Array.prototype.forEach.call(groups, function (group) {
			var box   = group.querySelector('.pz-sv-stars');
			var label = group.querySelector('.pz-sv-label');
			if (!box) return;                    // محافظ

			var radios = group.querySelectorAll('.pz-sv-radio');

			function showChecked() {
				if (!label) return;
				var hit = group.querySelector('.pz-sv-radio:checked');
				if (hit) {
					var lb = group.querySelector('label[for="' + hit.id + '"]');
					label.textContent = lb ? (lb.getAttribute('data-label') || '') : '';
					label.classList.add('is-on');
				} else {
					label.textContent = '';
					label.classList.remove('is-on');
				}
			}

			// شناور روی هر ستاره → نمایش برچسب آن
			var stars = group.querySelectorAll('.pz-sv-star');
			Array.prototype.forEach.call(stars, function (st) {
				st.addEventListener('mouseenter', function () {
					if (!label) return;
					label.textContent = st.getAttribute('data-label') || '';
					label.classList.add('is-on');
				});
			});

			box.addEventListener('mouseleave', showChecked);

			Array.prototype.forEach.call(radios, function (r) {
				r.addEventListener('change', function () {
					group.classList.remove('is-missing');
					showChecked();
					updateProgress();
				});
			});

			showChecked();
		});

		updateProgress();

		/* ---------- ۳) بررسی قبل از ارسال ---------- */
		form.addEventListener('submit', function (e) {
			var firstMissing = null;

			Array.prototype.forEach.call(groups, function (g) {
				if (!g.querySelector('.pz-sv-radio:checked')) {
					g.classList.add('is-missing');
					if (!firstMissing) firstMissing = g;
				} else {
					g.classList.remove('is-missing');
				}
			});

			if (firstMissing) {
				e.preventDefault();
				// محافظ: در مرورگرهای قدیمی یا محیط تست ممکن است نباشد
				try {
					if (typeof firstMissing.scrollIntoView === 'function') {
						firstMissing.scrollIntoView({ behavior: 'smooth', block: 'center' });
					}
				} catch (err) { /* بی‌اهمیت */ }
			}
		});
	}

	// اجرای اولیه
	ready(init);

	// برای پیش‌نمایش و بارگذاری پویا
	window.pzSurveyInit = init;
})();
