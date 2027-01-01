/**
 * سامانه ارزیابی عملکرد — جاوااسکریپت
 *
 * ۱ نمایش برچسب کنار ستاره‌ها (مثل هتل کربلا)
 * ۲ شمارش پیشرفت
 * ۳ هشدار هنگام خروج با تغییرات ذخیره‌نشده
 *
 * ⚠️ همه‌چیز با محافظ null نوشته شده — اگر عنصری نبود،
 *    اسکریپت خطا نمی‌دهد و بقیهٔ صفحه سالم می‌ماند.
 *
 * @since 2.3.0
 */
( function () {
	'use strict';

	var form = document.getElementById( 'pzHrForm' );
	if ( ! form ) return;

	var FA = [ '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ];

	function faNum( n ) {
		return String( n ).replace( /\d/g, function ( d ) {
			return FA[ d ];
		} );
	}

	function $$( sel, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
	}

	/* کمک‌تابع کوچک — نسخه ۳.۹۰.۰ */
	function $$( sel, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
	}

	var kpis  = $$( '.pz-hr-kpi', form );
	var doneEl = document.querySelector( '.pz-hr-done' );
	var dirty  = false;

	/**
	 * برچسب یک شاخص را به‌روز کن
	 */
	function refresh( box ) {
		if ( ! box ) return false;

		var checked = box.querySelector( '.pz-sv-radio:checked' );
		var label   = box.querySelector( '.pz-sv-label' );

		if ( checked ) {
			var star = box.querySelector( 'label[for="' + checked.id + '"]' );
			if ( label && star ) {
				label.textContent = star.getAttribute( 'data-label' ) || '';
				/* ⭐ نسخه ۲.۶.۰ — بدون is-on برچسب opacity:0 است و دیده نمی‌شود */
				label.classList.add( 'is-on' );
			}
			box.classList.add( 'done' );
			return true;
		}

		if ( label ) {
			label.textContent = '';
			label.classList.remove( 'is-on' );
		}
		box.classList.remove( 'done' );
		return false;
	}

	/**
	 * ⭐ نسخه ۲.۶.۰ — نمایش برچسب هنگام عبور موس روی ستاره
	 *
	 * عیناً مثل نظرسنجی هتل کربلا (survey.js):
	 *  · موس روی ستاره  → برچسب همان ستاره
	 *  · موس که رفت     → برچسب ستارهٔ انتخاب‌شده (یا خالی)
	 */
	function bindHover() {
		for ( var i = 0; i < kpis.length; i++ ) {
			( function ( box ) {
				var group = box.querySelector( '.pz-sv-stars' );
				var label = box.querySelector( '.pz-sv-label' );
				if ( ! group || ! label ) return;

				var stars = group.querySelectorAll( '.pz-sv-star' );

				for ( var j = 0; j < stars.length; j++ ) {
					( function ( st ) {
						st.addEventListener( 'mouseenter', function () {
							label.textContent = st.getAttribute( 'data-label' ) || '';
							label.classList.add( 'is-on' );
						} );
						/* لمس روی موبایل هم برچسب را نشان دهد */
						st.addEventListener( 'touchstart', function () {
							label.textContent = st.getAttribute( 'data-label' ) || '';
							label.classList.add( 'is-on' );
						}, { passive: true } );
					} )( stars[ j ] );
				}

				group.addEventListener( 'mouseleave', function () {
					refresh( box );
				} );
			} )( kpis[ i ] );
		}
	}

	/**
	 * شمارش کل
	 */
	function count() {
		var n = 0;
		for ( var i = 0; i < kpis.length; i++ ) {
			if ( refresh( kpis[ i ] ) ) n++;
		}
		if ( doneEl ) doneEl.textContent = faNum( n );
		return n;
	}

	/* وضعیت اولیه — برای وقتی پیش‌نویس بارگذاری شده */
	count();

	/* برچسب شناور — نسخه ۲.۶.۰ */
	bindHover();

	/* تغییر ستاره */
	form.addEventListener( 'change', function ( e ) {
		if ( ! e.target || ! e.target.classList ) return;
		if ( ! e.target.classList.contains( 'pz-sv-radio' ) ) return;

		dirty = true;
		count();
	} );

	/* تایپ در یادداشت‌ها */
	form.addEventListener( 'input', function ( e ) {
		if ( e.target && e.target.tagName === 'TEXTAREA' ) dirty = true;
	} );

	/* بعد از ارسال، دیگر هشدار نده */
	form.addEventListener( 'submit', function () {
		dirty = false;
	} );

	/* 🔔 نسخه ۳.۹۰.۰ — خطا را جلوی چشم کاربر بیاور
	 *
	 * ریشهٔ گزارش کارفرما («دکمه را می‌زنم هیچ اتفاقی نمی‌افتد»):
	 * نوار خطا بالای صفحه ساخته می‌شد ولی کاربر وسط یک فرم بلند
	 * بود و مرورگر جای اسکرول را نگه می‌داشت، پس پیام را نمی‌دید.
	 *
	 * حالا: صفحه نرم می‌رود روی پیام، و شاخص‌های بی‌نمره قرمز
	 * می‌شوند تا معلوم باشد کدام جا مانده.
	 */
	( function showError() {
		var box = document.getElementById( 'pzHrFormErr' )
			|| document.querySelector( '.pz-hr-alert.err' );
		if ( ! box ) return;

		try {
			box.scrollIntoView( { behavior: 'smooth', block: 'center' } );
		} catch ( e ) {
			box.scrollIntoView();
		}

		/* کدام شاخص‌ها هنوز ستاره ندارند؟ */
		var empty = [];
		kpis.forEach( function ( b ) {
			if ( ! b.querySelector( '.pz-sv-radio:checked' ) ) {
				b.classList.add( 'pz-hr-kpi-miss' );
				empty.push( b );
			} else {
				b.classList.remove( 'pz-hr-kpi-miss' );
			}
		} );

		/* کادرهای متنیِ خالی هم اگر اجباری‌اند */
		$$( 'textarea[required]', form ).forEach( function ( t ) {
			if ( ! t.value.trim() ) {
				t.classList.add( 'pz-hr-miss' );
				empty.push( t );
			}
		} );

		if ( empty.length ) {
			setTimeout( function () {
				try {
					empty[ 0 ].scrollIntoView( { behavior: 'smooth', block: 'center' } );
				} catch ( e ) {}
			}, 700 );
		}
	} )();

	/* هشدار خروج */
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( ! dirty ) return;
		e.preventDefault();
		e.returnValue = '';
	} );

	/* پیمایش با کیبورد — دسترس‌پذیری */
	form.addEventListener( 'keydown', function ( e ) {
		if ( e.key !== 'ArrowRight' && e.key !== 'ArrowLeft' ) return;

		var el = document.activeElement;
		if ( ! el || ! el.classList || ! el.classList.contains( 'pz-sv-radio' ) ) return;

		var box = el.closest( '.pz-sv-stars' );
		if ( ! box ) return;

		var all = Array.prototype.slice.call( box.querySelectorAll( '.pz-sv-radio' ) );
		var i   = all.indexOf( el );
		if ( i < 0 ) return;

		var next = e.key === 'ArrowLeft' ? i + 1 : i - 1;
		if ( next < 0 || next >= all.length ) return;

		all[ next ].checked = true;
		all[ next ].focus();
		dirty = true;
		count();
		e.preventDefault();
	} );

} )();

/*
 * مرتب‌سازی سرستون برای فهرست‌های کوچکِ بدون صفحه‌بندی سمت‌سرور
 * (فقط جدول‌هایی که صریحاً data-pzh-local-sort دارند). فهرست‌های اصلی
 * صفحه‌بندی‌شده همچنان از مرتب‌سازی امن و کامل سمت‌سرور خودشان استفاده می‌کنند.
 */
( function () {
	'use strict';

	var digitMap = {
		'۰':'0','۱':'1','۲':'2','۳':'3','۴':'4','۵':'5','۶':'6','۷':'7','۸':'8','۹':'9',
		'٠':'0','١':'1','٢':'2','٣':'3','٤':'4','٥':'5','٦':'6','٧':'7','٨':'8','٩':'9'
	};
	var collator = ( window.Intl && Intl.Collator )
		? new Intl.Collator( 'fa', { numeric: true, sensitivity: 'base' } ) : null;

	function normalize( value ) {
		return String( value || '' )
			.replace( /[۰-۹٠-٩]/g, function ( ch ) { return digitMap[ ch ] || ch; } )
			.replace( /[\u00a0\u200c\u200f]/g, ' ' )
			.replace( /\s+/g, ' ' )
			.trim();
	}

	function persianNumber( value ) {
		return String( value ).replace( /[0-9]/g, function ( ch ) { return '۰۱۲۳۴۵۶۷۸۹'[ Number( ch ) ]; } );
	}

	function compareCells( left, right ) {
		var a = normalize( left.innerText || left.textContent );
		var b = normalize( right.innerText || right.textContent );
		var an = a.replace( /[,٬،\s]/g, '' ).replace( /[٪%]/g, '' );
		var bn = b.replace( /[,٬،\s]/g, '' ).replace( /[٪%]/g, '' );
		var numeric = /^-?\d+(?:\.\d+)?$/;
		if ( numeric.test( an ) && numeric.test( bn ) ) {
			return Number( an ) - Number( bn );
		}
		return collator ? collator.compare( a, b ) : a.localeCompare( b );
	}

	function initTable( table ) {
		var head = table.tHead && table.tHead.rows[ 0 ];
		var body = table.tBodies && table.tBodies[ 0 ];
		if ( ! head || ! body || table.dataset.pzhSortReady === '1' ) return;
		table.dataset.pzhSortReady = '1';
		var hasOrdinal = /^(#|ردیف)$/.test( normalize( head.cells[ 0 ].innerText || head.cells[ 0 ].textContent ) );

		Array.prototype.forEach.call( head.cells, function ( th, index ) {
			var label = normalize( th.innerText || th.textContent );
			if ( index === 0 || index === head.cells.length - 1 || /^(#|ردیف)$/.test( label ) || /عملیات|کارها/.test( label ) ) return;
			if ( th.querySelector( 'a,button,input,select' ) ) return;

			var mark = document.createElement( 'span' );
			mark.className = 'pzh-local-sort-mark';
			mark.setAttribute( 'aria-hidden', 'true' );
			mark.textContent = '↕';
			th.appendChild( mark );
			th.classList.add( 'pzh-local-sort' );
			th.tabIndex = 0;
			th.title = 'مرتب‌سازی بر اساس ' + label;

			function sortRows() {
				var rows = Array.prototype.slice.call( body.rows );
				/* این نشانگر فقط برای فهرست‌های ساده است؛ ردیف‌های colspanدار را جابه‌جا نکن. */
				if ( rows.some( function ( row ) { return !row.cells[ index ] || row.cells.length !== head.cells.length; } ) ) return;

				var descending = th.getAttribute( 'aria-sort' ) === 'ascending';
				head.querySelectorAll( '[aria-sort]' ).forEach( function ( cell ) {
					cell.removeAttribute( 'aria-sort' );
					var oldMark = cell.querySelector( '.pzh-local-sort-mark' );
					if ( oldMark ) oldMark.textContent = '↕';
				} );
				th.setAttribute( 'aria-sort', descending ? 'descending' : 'ascending' );
				mark.textContent = descending ? '▼' : '▲';

				rows = rows.map( function ( row, order ) { return { row: row, order: order }; } );
				rows.sort( function ( left, right ) {
					var result = compareCells( left.row.cells[ index ], right.row.cells[ index ] );
					if ( descending ) result *= -1;
					return result || left.order - right.order;
				} );
				rows.forEach( function ( item, position ) {
					body.appendChild( item.row );
					if ( hasOrdinal && item.row.cells[ 0 ] ) item.row.cells[ 0 ].textContent = persianNumber( position + 1 );
				} );
			}

			th.addEventListener( 'click', sortRows );
			th.addEventListener( 'keydown', function ( event ) {
				if ( event.key !== 'Enter' && event.key !== ' ' ) return;
				event.preventDefault();
				sortRows();
			} );
		} );
	}

	function scan() {
		document.querySelectorAll( 'table[data-pzh-local-sort]' ).forEach( initTable );
	}

	if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', scan );
	else scan();
} )();
