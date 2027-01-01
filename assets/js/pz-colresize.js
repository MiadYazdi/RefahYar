/**
 * 📏 pz-colresize.js — کوچک و بزرگ کردن ستون‌های جدول با کشیدن
 * نسخه ۶.۰.۰
 *
 * خواستهٔ کارفرما:
 *   «قابلیت کوچیک و بزرگ کردن هر ستون برای تمام لیست‌ها:
 *    خرید خودرو، ارزیابی، نظرسنجی اماکن، هتل کربلا»
 *
 * چطور کار می‌کند؟
 *   هر جدولی که صفت data-rsz داشته باشد، کنار هر سرستون یک
 *   دستگیرهٔ باریک می‌گیرد:
 *     • کشیدن  → عرض همان ستون عوض می‌شود
 *     • دوبار کلیک → عرض‌های همان جدول به حالت اول برمی‌گردد
 *   عرض‌ها در localStorage همین مرورگر ذخیره می‌شوند، پس دفعهٔ
 *   بعد هم همان‌طور می‌ماند (روی سرور چیزی ذخیره نمی‌شود).
 *
 * 🔴 نکته‌ها
 *   ۱ جدول‌های ما راست‌چین‌اند؛ پس علامت حرکت ماوس برعکس است.
 *   ۲ برای اینکه عرض دقیق اعمال شود table-layout:fixed لازم است
 *     و باید min-width سی‌اس‌اس خنثی شود.
 *   ۳ کلیک روی دستگیره نباید پیوند مرتب‌سازی سرستون را بزند.
 */
( function () {
	'use strict';

	var MIN = 44;              // باریک‌ترین عرض مجاز (پیکسل)
	var KEY = 'pz-colw:';      // پیشوند کلید حافظهٔ مرورگر

	function store( key, val ) {
		try { window.localStorage.setItem( KEY + key, JSON.stringify( val ) ); } catch ( e ) {}
	}
	function load( key ) {
		try { return JSON.parse( window.localStorage.getItem( KEY + key ) || 'null' ); }
		catch ( e ) { return null; }
	}
	function drop( key ) {
		try { window.localStorage.removeItem( KEY + key ); } catch ( e ) {}
	}

	function sum( arr ) {
		var t = 0, i;
		for ( i = 0; i < arr.length; i++ ) { t += arr[ i ]; }
		return t;
	}

	function setup( table ) {

		if ( table.dataset.rszOn === '1' ) { return; }
		if ( ! table.tHead || ! table.tHead.rows.length ) { return; }

		/* Reset only named legacy keys when a table deliberately changes its sizing preset. */
		if ( table.dataset.rszReset ) {
			table.dataset.rszReset.split( ',' ).forEach( function ( oldKey ) {
				oldKey = oldKey.trim();
				if ( oldKey ) { drop( oldKey ); }
			} );
		}
		var key  = table.dataset.rsz || 'tbl';
		var ths  = Array.prototype.slice.call( table.tHead.rows[ 0 ].cells );
		if ( ths.length < 2 ) { return; }

		var rtl  = window.getComputedStyle( table ).direction === 'rtl';
		var base = ths.map( function ( th ) {
			return Math.round( th.getBoundingClientRect().width );
		} );

		/* اگر جدول هنوز دیده نشده (عرض صفر)، بعداً دوباره تلاش می‌کنیم */
		if ( ! sum( base ) ) { return; }

		table.dataset.rszOn = '1';
		table.classList.add( 'pz-rsz' );

		var saved  = load( key );
		var pinned = !! ( saved && saved.length === ths.length );
		var widths = pinned ? saved : base.slice();

		/* 🐛 ۶.۲.۰ — کارفرما: «ببین جدول چقدر آخرش خالیه؛ جدول رو کوچیک نکن».
		 * ریشه: این اسکریپت همان لحظهٔ اول عرض‌ها را اندازه می‌گرفت و جدول را
		 * روی همان عدد **میخ‌کوب** می‌کرد. اگر اندازه‌گیری پیش از نشستن فونت
		 * یا نوار اسکرول انجام می‌شد، جدول چند ده پیکسل باریک‌تر قفل می‌شد و
		 * کنارش سفید می‌ماند.
		 * حالا: تا وقتی کاربر خودش ستونی را نکشیده، به جدول دست نمی‌زنیم
		 * (همان عرض ۱۰۰٪ سی‌اس‌اس سرجایش می‌ماند). فقط بعد از اولین کشیدن،
		 * یا وقتی عرض ذخیره‌شده‌ای از قبل هست، عرض‌ها اعمال می‌شود. */
		function apply() {
			if ( ! pinned ) { return; }
			table.style.tableLayout = 'fixed';
			table.style.minWidth    = '0';
			table.style.width       = sum( widths ) + 'px';
			ths.forEach( function ( th, i ) {
				th.style.width = widths[ i ] + 'px';
			} );
		}

		/** عرض‌های کنونی را از خودِ مرورگر بخوان (پیش از اولین کشیدن) */
		function measure() {
			widths = ths.map( function ( th ) {
				return Math.round( th.getBoundingClientRect().width );
			} );
		}

		/**
		 * 🐛 ۶.۴.۰ — کارفرما: «باز که آخر کادر خالیه».
		 *
		 * اگر عرض‌های ذخیره‌شده (یا اندازه‌گیری‌شده) روی‌هم از پهنای کادر
		 * کمتر باشند، جدول کوچک‌تر از کادر می‌ماند و کنارش سفید می‌شود.
		 * اینجا همهٔ ستون‌ها به یک نسبت بزرگ می‌شوند تا جدول **همیشه**
		 * تمام کادر را پر کند. (اگر بزرگ‌تر باشند دست نمی‌زنیم؛ نوار
		 * اسکرول افقی کار خودش را می‌کند.)
		 */
		function fill() {
			var wrap = table.parentElement;
			if ( ! wrap ) return;
			var room = Math.floor( wrap.clientWidth ) - 2;
			var now  = sum( widths );
			if ( room < 120 || now >= room - 1 ) return;
			var k = room / now;
			widths = widths.map( function ( w ) { return Math.max( MIN, Math.round( w * k ) ); } );
			var diff = room - sum( widths );
			if ( diff !== 0 ) {
				var big = widths.indexOf( Math.max.apply( null, widths ) );
				widths[ big ] = Math.max( MIN, widths[ big ] + diff );
			}
		}

		/** جدول را آزاد کن تا دوباره تمام عرض را بگیرد */
		function unpin() {
			pinned = false;
			table.style.width = '';
			table.style.minWidth = '';
			table.style.tableLayout = '';
			ths.forEach( function ( th ) { th.style.width = ''; } );
			measure();
		}

		function reset() {
			drop( key );
			unpin();          /* جدول دوباره تمام عرض کادر را می‌گیرد */
		}

		if ( pinned ) { fill(); }
		apply();

		/* با تغییر اندازهٔ پنجره: اگر میخ نیست تازه بخوان، اگر هست دوباره پر کن */
		window.addEventListener( 'resize', function () {
			if ( ! pinned ) { measure(); return; }
			fill();
			apply();
		} );

		/* 🔁 ۶.۴.۰ — دکمهٔ دیدنیِ «اندازهٔ ستون‌ها مثل اول» — تا کاربر
		   مجبور نباشد دستگیرهٔ باریک را دوبار کلیک کند. فقط وقتی
		   عرض دست‌کاری‌شده ذخیره باشد نشان داده می‌شود. */
		function resetBtn() {
			var old = table.parentElement.parentElement
				? table.parentElement.parentElement.querySelector( '.pz-rsz-reset[data-k="' + key + '"]' )
				: null;
			if ( ! pinned ) { if ( old ) old.remove(); return; }
			if ( old ) return;
			var wrap = table.parentElement;
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'pz-hr-minibtn pz-rsz-reset';
			b.dataset.k = key;
			b.textContent = '↔ اندازهٔ ستون‌ها مثل اول';
			b.addEventListener( 'click', function () { reset(); resetBtn(); } );
			wrap.parentNode.insertBefore( b, wrap );
		}

		resetBtn();

		ths.forEach( function ( th, i ) {

			var h = document.createElement( 'span' );
			h.className = 'pz-rsz-h';
			h.title     = 'کشیدن: تغییر عرض ستون · دوبار کلیک: بازگشت به حالت اول';
			th.appendChild( h );
			th.classList.add( 'pz-rsz-th' );

			var startX = 0, startW = 0, live = false;

			function move( ev ) {
				if ( ! live ) { return; }
				var x  = ev.touches ? ev.touches[ 0 ].clientX : ev.clientX;
				var dx = ( x - startX ) * ( rtl ? -1 : 1 );
				widths[ i ] = Math.max( MIN, Math.round( startW + dx ) );
				apply();
				if ( ev.cancelable ) { ev.preventDefault(); }
			}

			function up() {
				if ( ! live ) { return; }
				live = false;
				document.body.classList.remove( 'pz-rsz-busy' );
				store( key, widths );
				resetBtn();
				document.removeEventListener( 'mousemove', move );
				document.removeEventListener( 'mouseup', up );
				document.removeEventListener( 'touchmove', move );
				document.removeEventListener( 'touchend', up );
			}

			function down( ev ) {
				live   = true;
				if ( ! pinned ) { measure(); pinned = true; }   /* از همین لحظه میخ می‌شود */
				startX = ev.touches ? ev.touches[ 0 ].clientX : ev.clientX;
				startW = widths[ i ];
				document.body.classList.add( 'pz-rsz-busy' );
				document.addEventListener( 'mousemove', move );
				document.addEventListener( 'mouseup', up );
				document.addEventListener( 'touchmove', move, { passive: false } );
				document.addEventListener( 'touchend', up );
				ev.preventDefault();
				ev.stopPropagation();   /* 🔴 نکتهٔ ۳ — مرتب‌سازی نخورد */
			}

			h.addEventListener( 'mousedown', down );
			h.addEventListener( 'touchstart', down, { passive: false } );
			h.addEventListener( 'click', function ( ev ) {
				ev.preventDefault(); ev.stopPropagation();
			} );
			h.addEventListener( 'dblclick', function ( ev ) {
				ev.preventDefault(); ev.stopPropagation();
				reset();
			} );
		} );
	}

	function scan() {
		var list = document.querySelectorAll( 'table[data-rsz]' );
		Array.prototype.forEach.call( list, setup );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', scan );
	} else {
		scan();
	}
	/* جدول‌هایی که دیرتر دیده می‌شوند (داخل بخش بازشو) */
	window.addEventListener( 'load', scan );
} )();
