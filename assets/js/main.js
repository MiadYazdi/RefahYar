/* فعال‌سازی انیمیشن‌ها — فقط اگر JS اجرا شود */
document.documentElement.classList.add('pz-js');

var root = document.documentElement;
var saved = null;
try { saved = localStorage.getItem('pz-theme'); } catch (e) {}
if (saved) root.setAttribute('data-theme', saved);
var themeBtn = document.getElementById('themeBtn');
if (themeBtn) {
  themeBtn.addEventListener('click', function () {
    var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    try { localStorage.setItem('pz-theme', next); } catch (e) {}
  });
}

/* هدر: نوار بالا ثابت، نوار پایین متحرک */
(function () {
  var hdr = document.getElementById('hdr'), last = 0, ticking = false;
  if (!hdr) return;                      /* محافظ — نسخه ۱.۵.۲ */
  function onScroll() {
    var y = window.scrollY || 0;
    hdr.classList.toggle('is-stuck', y > 20);
    if (Math.abs(y - last) > 8) {
      if (y > last && y > 110) hdr.classList.add('sub-hidden');
      else hdr.classList.remove('sub-hidden');
      last = y;
    }
    var tt = document.getElementById('toTop');
    if (tt) tt.classList.toggle('show', y > 500);
    ticking = false;
  }
  window.addEventListener('scroll', function () {
    if (!ticking) { requestAnimationFrame(onScroll); ticking = true; }
  }, { passive: true });
})();

/* تب‌ها: ارتفاع ظرف نرم تغییر می‌کند تا محتوا «به پایین باز شود» */
(function () {
  var wrap = document.getElementById('panels');

  /* نسخه ۱.۵.۲ — محافظ:
     عنصر #panels فقط در بخش تب‌های صفحه اصلی وجود دارد.
     در صفحات داخلی (درباره ما و…) نیست و بدون این بررسی،
     خطای «wrap is null» کل فایل JS را متوقف می‌کرد؛
     نتیجه: کلاس .reveal هرگز .in نمی‌گرفت و محتوا نامرئی می‌ماند. */
  if (!wrap) return;

  function setHeight(el) {
    if (!el) return;
    wrap.style.height = el.offsetHeight + 'px';
  }
  // ارتفاع اولیه
  window.addEventListener('load', function () {
    setHeight(wrap.querySelector('.panel.active'));
  });
  window.addEventListener('resize', function () {
    var a = wrap.querySelector('.panel.active');
    if (a) { wrap.style.height = 'auto'; setHeight(a); }
  });

  document.querySelectorAll('.tabs-nav button').forEach(function (b) {
    b.addEventListener('click', function () {
      var cur = wrap.querySelector('.panel.active');
      var next = document.getElementById(b.dataset.t);
      if (!next || next === cur) return;

      document.querySelectorAll('.tabs-nav button').forEach(function (x) { x.classList.remove('active'); });
      b.classList.add('active');

      // ارتفاع فعلی را قفل کن
      wrap.style.height = cur.offsetHeight + 'px';
      cur.classList.remove('active', 'pz-play');
      next.classList.add('active');
      void next.offsetWidth;
      playPanel(next);            // ▶ انیمیشن سُر خوردن — نسخه ۳.۳۱.۰

      // به ارتفاع جدید انیمیت کن
      requestAnimationFrame(function () {
        wrap.style.height = next.offsetHeight + 'px';
      });
    });
  });

  // بعد از پایان انیمیشن، ارتفاع را آزاد کن (برای واکنش‌گرایی)
  wrap.addEventListener('transitionend', function (e) {
    if (e.propertyName === 'height') {
      var a = wrap.querySelector('.panel.active');
      if (a) wrap.style.height = a.offsetHeight + 'px';
    }
  });

  /* ▶ پخش انیمیشن — نسخه ۳.۳۱.۰
   *
   * چرا کلاس جدا؟ چون در طراحی قبلی، انیمیشن همیشه روی
   * .panel.active بود و حالت پیش‌فرض «نامرئی». اگر انیمیشن
   * اجرا نمی‌شد، محتوا برای همیشه ناپدید می‌ماند (باگ ۵۱).
   * حالا برعکس: محتوا همیشه دیده می‌شود و این تابع فقط
   * موقتاً انیمیشن را می‌گذارد و بعد از پایانش برمی‌دارد.
   */
  /* 🎬 نسخه ۳.۳۲.۰
   * اگر کارفرما در سفارشی‌ساز تیک «انیمیشن‌ها همیشه اجرا شوند»
   * را زده باشد (data-anim="force" روی تگ html)، تنظیم سیستمیِ
   * «کاهش حرکت» نادیده گرفته می‌شود. */
  var FORCED  = document.documentElement.getAttribute('data-anim') === 'force';
  var REDUCED = !FORCED && window.matchMedia &&
                matchMedia('(prefers-reduced-motion: reduce)').matches;

  function playPanel(panel) {
    if (!panel || REDUCED) return;

    var items = panel.querySelectorAll('.anim');

    /* 🎬 راه اول — موتور انیمیشن جاوااسکریپت (Web Animations API)
     *
     * 🔴 چرا؟ چون قانون سراسری زیر در CSS وجود دارد:
     *      @media (prefers-reduced-motion:reduce){ *{animation:none!important} }
     *    و هیچ انیمیشن CSS نمی‌تواند از دستش فرار کند. اگر کاربر در
     *    ویندوز/لینوکس «کاهش حرکت» را روشن کرده باشد، انیمیشن تب‌ها
     *    هرگز اجرا نمی‌شود — دقیقاً همان چیزی که کارفرما گزارش داد.
     *
     *    موتور جاوااسکریپت اصلاً به آن قانون CSS کاری ندارد، پس
     *    انیمیشن همیشه اجرا می‌شود. (اگر کارفرما نخواهد، تیک
     *    «انیمیشن‌ها همیشه اجرا شوند» را برمی‌دارد و REDUCED
     *    بالاتر جلویش را می‌گیرد.)
     */
    if (typeof panel.animate === 'function') {
      try {
        panel.animate(
          [ { clipPath: 'inset(0 0 100% 0)', opacity: 0.25 },
            { clipPath: 'inset(0 0 0 0)',    opacity: 1 } ],
          { duration: 500, easing: 'cubic-bezier(.22,.61,.36,1)' }
        );

        Array.prototype.forEach.call(items, function (el, i) {
          el.animate(
            [ { opacity: 0, transform: 'translateY(-34px)' },
              { opacity: 1, transform: 'translateY(0)' } ],
            { duration: 600,
              delay: 60 + i * 80,
              easing: 'cubic-bezier(.22,.61,.36,1)',
              fill: 'backwards' }   /* در فاصلهٔ تأخیر پنهان، بعد از پایان آزاد */
          );
        });
        return;
      } catch (e) { /* اگر پشتیبانی نشد، می‌رویم سراغ راه دوم */ }
    }

    /* راه دوم — کلاس CSS (مرورگرهای قدیمی) */
    panel.classList.remove('pz-play');
    void panel.offsetWidth;              // ری‌استارت انیمیشن
    panel.classList.add('pz-play');

    clearTimeout(panel._pzT);
    panel._pzT = setTimeout(function () {
      panel.classList.remove('pz-play'); // پاک‌سازی — حالت پایدار = دیده‌شدن
    }, 1400);
  }

  /* پخش اولیه: وقتی کاربر به بخش «طرح‌های ویژه» می‌رسد،
     نه موقع بارگذاری صفحه که هنوز آن پایین را ندیده. */
  (function firstPlay() {
    var first = wrap.querySelector('.panel.active');
    if (!first || REDUCED) return;

    if (!('IntersectionObserver' in window)) { playPanel(first); return; }

    var seen = false;
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (!seen && e.isIntersecting) {
          seen = true;
          playPanel(wrap.querySelector('.panel.active'));
          io.disconnect();
        }
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });

    io.observe(wrap);

    /* 🛟 اگر تا ۶ ثانیه ناظر کار نکرد، خودت پخش کن */
    setTimeout(function () {
      if (!seen) { seen = true; io.disconnect(); playPanel(wrap.querySelector('.panel.active')); }
    }, 6000);
  })();

  /* 🐛 باگ ۵۱ — تور نجات محتوای تب‌ها — نسخه ۳.۳۰.۰
   *
   * چه بود؟ محتوای داخل تب‌ها با opacity:0 شروع می‌شود و فقط
   * انیمیشن dropDown آن را نمایان می‌کند. اگر انیمیشن اجرا نشود
   * (کاهش حرکت در سیستم‌عامل · تنظیم مرورگر · حالت ذخیرهٔ باتری)
   * محتوا برای همیشه نامرئی می‌ماند ولی ارتفاعش را می‌گیرد؛
   * کاربر یک کادر سبزِ بلندِ خالی می‌بیند.
   *
   * چاره: بعد از ۱٫۲ ثانیه بررسی می‌کنیم واقعاً دیده می‌شود یا نه.
   * اگر نه، کلاس pz-anim-done محتوا را به‌زور نمایان می‌کند.
   */
  function animSafetyNet() {
    var panel = wrap.querySelector('.panel.active');
    var first = panel && panel.querySelector('.anim');
    if (!first) return;

    /* وسط پخش قضاوت نکن — نسخه ۳.۳۱.۰ */
    if (panel.classList.contains('pz-play')) return;

    var o = parseFloat(getComputedStyle(first).opacity || '1');
    if (o < 0.9) wrap.classList.add('pz-anim-done');
  }

  /* یک‌بار بعد از بارگذاری، و هر بار بعد از عوض کردن تب */
  window.addEventListener('load', function () { setTimeout(animSafetyNet, 1200); });
  document.querySelectorAll('.tabs-nav button').forEach(function (b) {
    b.addEventListener('click', function () { setTimeout(animSafetyNet, 1200); });
  });

  /* با «کاهش حرکت»، انیمیشن اصلاً پخش نمی‌شود و CSS هم
     محتوا را نمایان نگه می‌دارد — کاری لازم نیست. */
})();

/* 🐛 باگ ۴۷ — نسخه ۳.۲۳.۱
 *
 * چه بود؟ آستانهٔ ثابت ۱۲٪ برای عنصرهای خیلی بلند غیرممکن می‌شد.
 * نمونهٔ واقعی: کارت «نتایج نظرسنجی» با ۱۲۵ ردیف ≈ ۶۲۰۰ پیکسل.
 * ۱۲٪ آن = ۷۴۷ پیکسل — از ارتفاع مفید صفحهٔ یک لپ‌تاپ (≈۶۵۰px)
 * بیشتر است. پس شرط هرگز برقرار نمی‌شد، کلاس .in اضافه نمی‌شد،
 * و کارت با opacity:0 نامرئی می‌ماند → «هیچی نمیاد».
 *
 * چرا فقط روی لپ‌تاپ؟ روی نمایشگر بلندتر (۸۰۰px به بالا) شرط
 * برقرار می‌شد و درست کار می‌کرد.
 *
 * راه‌حل — سه لایه:
 *   ۱ آستانهٔ هوشمند: «۱۲٪ یا ۱۲۰ پیکسل، هرکدام کمتر»
 *     برای عنصر بلند، ۱۲۰px خیلی زودتر از ۱۲٪ برآورده می‌شود.
 *   ۲ عنصری که از همان ابتدا در دید است، بی‌درنگ نشان داده شود.
 *   ۳ تور نجات: پس از ۱٫۵ ثانیه هر چیزی که هنوز .in نگرفته،
 *     به‌زور نمایش داده می‌شود. هیچ محتوایی نباید گم شود.
 */
(function () {
  var els = Array.prototype.slice.call(document.querySelectorAll('.reveal'));
  if (!els.length) return;

  function show(el, delay) {
    setTimeout(function () { el.classList.add('in'); }, delay || 0);
  }

  /* مرورگر قدیمی یا بدون پشتیبانی → همه را نشان بده */
  if (!('IntersectionObserver' in window)) {
    els.forEach(function (e) { e.classList.add('in'); });
    return;
  }

  var io = new IntersectionObserver(function (ents) {
    ents.forEach(function (e, i) {
      if (!e.isIntersecting) return;
      show(e.target, i * 70);
      io.unobserve(e.target);
    });
  }, {
    /* چند آستانه می‌دهیم؛ هرکدام زودتر برسد کافی است */
    threshold: [ 0, 0.01, 0.05, 0.12 ],
    rootMargin: '0px 0px -50px 0px'
  });

  els.forEach(function (e) {
    /* لایه ۲ — اگر بخشی از عنصر همین حالا در دید است */
    var r = e.getBoundingClientRect();
    var vh = window.innerHeight || document.documentElement.clientHeight;
    var visible = Math.min(r.bottom, vh) - Math.max(r.top, 0);
    if (visible > 0 && (visible >= 120 || visible >= r.height * 0.12)) {
      e.classList.add('in');
      return;
    }
    io.observe(e);
  });

  /* لایه ۳ — تور نجات */
  setTimeout(function () {
    els.forEach(function (e) {
      if (!e.classList.contains('in')) {
        e.classList.add('in');
        io.unobserve(e);
      }
    });
  }, 1500);
})();

/* ---------- خط زمانی صفحه «درباره ما» — نسخه ۱.۵.۰ ----------
   جدا از .reveal نگه داشته شده چون جهت انیمیشن برعکس است
   (از بالا به پایین) و تأخیر بین کارت‌ها بیشتر است. */
(function () {
  var els = document.querySelectorAll('.pz-tl-reveal');
  if (!els.length) return;
  if (!('IntersectionObserver' in window)) {
    els.forEach(function (e) { e.classList.add('in'); });
    return;
  }
  var io = new IntersectionObserver(function (ents) {
    ents.forEach(function (e, i) {
      if (e.isIntersecting) {
        setTimeout(function () { e.target.classList.add('in'); }, i * 110);
        io.unobserve(e.target);
      }
    });
  }, { threshold: .1, rootMargin: '0px 0px -70px 0px' });
  els.forEach(function (e) { io.observe(e); });
})();

var toTopBtn = document.getElementById('toTop');
if (toTopBtn) {
  toTopBtn.addEventListener('click', function () {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
}
/* ---------- منوی موبایل: کشوی کناری — نسخه ۱.۴.۴ ---------- */
(function () {
  var nav = document.querySelector('.hdr-nav');
  if (!nav) return;

  var top = document.querySelector('.hdr-top');
  if (!top) return;

  /* ─── مهم (نسخه ۱.۴.۵) ───
     .hdr-top صفت backdrop-filter دارد. طبق مشخصات CSS، این صفت
     یک containing block جدید می‌سازد؛ یعنی هر فرزندِ position:fixed
     نسبت به همان div محاسبه می‌شود و z-index اش داخل لایه‌ی والد
     حبس می‌ماند. نتیجه: کشو زیر پرده می‌رفت و بلورِ والد از داخلش
     نشت می‌کرد.
     راه‌حل: منو را از هدر بیرون می‌کشیم و مستقیم فرزند <body> می‌کنیم. */
  var navHome   = nav.parentNode;      // جای اصلی (برای بازگشت در دسکتاپ)
  if (!navHome) return;                /* محافظ — نسخه ۱.۵.۲ */
  var navAnchor = document.createComment('pz-nav');
  navHome.insertBefore(navAnchor, nav);
  var isDetached = false;

  function detachNav() {
    if (isDetached) return;
    document.body.appendChild(nav);
    isDetached = true;
  }
  function attachNav() {
    if (!isDetached) return;
    navAnchor.parentNode.insertBefore(nav, navAnchor);
    isDetached = false;
  }
  function syncPlacement() {
    if (window.innerWidth <= 1000) detachNav();
    else attachNav();
  }
  syncPlacement();

  /* دکمه همبرگری */
  var btn = document.createElement('button');
  btn.className = 'nav-toggle';
  btn.setAttribute('aria-label', 'منو');
  btn.setAttribute('aria-expanded', 'false');
  btn.innerHTML = '<span></span><span></span><span></span>';
  top.insertBefore(btn, top.firstChild);

  /* پرده تیره پشت کشو */
  var scrim = document.createElement('button');
  scrim.className = 'pz-scrim';
  scrim.setAttribute('aria-label', 'بستن منو');
  scrim.setAttribute('tabindex', '-1');
  document.body.appendChild(scrim);

  /* نکته نسخه ۱.۴.۵:
     دکمه ✕ داخل کشو حذف شد. دلیل: خودِ دکمه ☰ با کلاس is-open
     به ✕ تبدیل می‌شود (CSS خطوط ۴۲۱-۴۲۳) و دو تا ✕ روی صفحه
     گیج‌کننده بود. بستن از راه‌های دیگر ممکن است. */

  var isOpen = false;

  function openNav() {
    if (isOpen) return;
    isOpen = true;
    nav.classList.add('is-open');
    btn.classList.add('is-open');
    scrim.classList.add('is-open');
    document.body.classList.add('pz-nav-open');
    btn.setAttribute('aria-expanded', 'true');
  }

  function closeNav() {
    if (!isOpen) return;
    isOpen = false;
    nav.classList.remove('is-open');
    btn.classList.remove('is-open');
    scrim.classList.remove('is-open');
    document.body.classList.remove('pz-nav-open');
    btn.setAttribute('aria-expanded', 'false');
  }

  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    isOpen ? closeNav() : openNav();
  });

  scrim.addEventListener('click', closeNav);

  /* کلیک روی هر لینک داخل منو → بستن
   *
   * 🐛 باگ ۶۲ — نسخه ۳.۴۳.۰
   * اگر آیتم منو «سرشاخه» باشد و نشانی‌اش # یا خالی باشد
   * (یعنی جایی نمی‌رود و فقط عنوان زیرمنوهاست)، بستن کشو
   * غلط است: کاربر منو را باز می‌کرد، روی عنوان می‌زد و منو
   * بی‌هیچ اتفاقی ناپدید می‌شد. حالا فقط لینک‌هایی که واقعاً
   * مقصد دارند کشو را می‌بندند. */
  nav.addEventListener('click', function (e) {
    var a = e.target.closest('a');
    if (!a) return;

    var href = (a.getAttribute('href') || '').trim();
    var dead = (href === '' || href === '#' || href.toLowerCase() === 'javascript:void(0)');

    /* نشانی ندارد → فقط عنوان است؛ کشو باید باز بماند تا کاربر
       بتواند زیرمنوهایش را که همین‌جا زیرش باز است انتخاب کند. */
    if (dead) { e.preventDefault(); return; }

    closeNav();
  });

  /* کلید Escape */
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && isOpen) closeNav();
  });

  /* تغییر اندازه: کشو بسته شود و منو به جای درست برگردد */
  var rzTimer = null;
  window.addEventListener('resize', function () {
    if (window.innerWidth > 1000 && isOpen) closeNav();
    clearTimeout(rzTimer);
    rzTimer = setTimeout(syncPlacement, 150);
  });

  /* در دسترس قرار دادن برای بخش اسکرول نرم */
  window.pzCloseNav = closeNav;
})();

/* ---------- اسکرول نرم به بخش‌های داخل صفحه ---------- */
(function () {
  function headerOffset() {
    var h = document.getElementById('hdr');
    return h ? h.getBoundingClientRect().height + 16 : 90;
  }

  function scrollToTarget(hash) {
    if (!hash || hash === '#') return false;
    var el;
    try { el = document.querySelector(hash); } catch (e) { return false; }
    if (!el) return false;

    var y = el.getBoundingClientRect().top + window.pageYOffset - headerOffset();
    window.scrollTo({ top: y, behavior: 'smooth' });
    return true;
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a) return;

    var href = a.getAttribute('href') || '';
    var hash = '';

    if (href.charAt(0) === '#') {
      hash = href;
    } else if (href.indexOf('#') > -1) {
      // لینک کامل مثل https://refahyar.example.ir/#services
      try {
        var u = new URL(a.href, window.location.href);
        if (u.origin === window.location.origin && u.pathname === window.location.pathname && u.search === window.location.search && u.hash) hash = u.hash;
      } catch (err) { return; }
    }

    if (hash && scrollToTarget(hash)) {
      e.preventDefault();
      if (history.pushState) history.pushState(null, '', hash);
      /* بستن کشوی موبایل با تابع رسمی (پرده و قفل اسکرول هم پاک شود) */
      if (typeof window.pzCloseNav === 'function') window.pzCloseNav();
    }
  });

  // اگر صفحه با هش باز شد
  window.addEventListener('load', function () {
    if (window.location.hash) {
      setTimeout(function () { scrollToTarget(window.location.hash); }, 200);
    }
  });
})();

/* ---------- اسلایدشو صفحه «درباره ما» — نسخه ۱.۵.۳ ---------- */
(function () {
  var root = document.getElementById('pzAboutSlider');
  if (!root) return;

  var slides = root.querySelectorAll('.pz-slide');
  if (slides.length < 2) return;          /* یک اسلاید = بدون چرخش */

  var dots  = root.querySelectorAll('.pz-sl-dots button');
  var prev  = root.querySelector('.pz-sl-nav.prev');
  var next  = root.querySelector('.pz-sl-nav.next');
  var delay = parseInt(root.dataset.delay, 10) || 5000;

  var i = 0;
  var timer = null;

  function show(n) {
    n = (n + slides.length) % slides.length;
    slides[i].classList.remove('active');
    if (dots[i]) dots[i].classList.remove('active');
    i = n;
    slides[i].classList.add('active');
    if (dots[i]) dots[i].classList.add('active');
  }

  function start() {
    stop();
    timer = setInterval(function () { show(i + 1); }, delay);
  }
  function stop() {
    if (timer) { clearInterval(timer); timer = null; }
  }

  /* توقف روی موس و لمس */
  root.addEventListener('mouseenter', stop);
  root.addEventListener('mouseleave', start);
  root.addEventListener('touchstart', stop, { passive: true });

  /* توقف وقتی تب مرورگر پنهان است — صرفه‌جویی در باتری */
  document.addEventListener('visibilitychange', function () {
    document.hidden ? stop() : start();
  });

  if (prev) prev.addEventListener('click', function () { show(i - 1); start(); });
  if (next) next.addEventListener('click', function () { show(i + 1); start(); });

  Array.prototype.forEach.call(dots, function (d) {
    d.addEventListener('click', function () {
      show(parseInt(d.dataset.i, 10) || 0);
      start();
    });
  });

  /* کشیدن انگشت روی موبایل */
  var x0 = null;
  root.addEventListener('touchstart', function (e) {
    x0 = e.touches[0].clientX;
  }, { passive: true });
  root.addEventListener('touchend', function (e) {
    if (x0 === null) return;
    var dx = e.changedTouches[0].clientX - x0;
    if (Math.abs(dx) > 45) { show(dx > 0 ? i - 1 : i + 1); }
    x0 = null;
    start();
  }, { passive: true });

  start();
})();
