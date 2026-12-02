/* AKTİF SPOR — responsive hamburger drawer (below 1024px) */
(function () {
	'use strict';

	var L = window.AS_RESP || {
		menu: 'Menü',
		account: 'Hesabım',
		open: 'Menüyü aç',
		close: 'Menüyü kapat'
	};

	var hamburger = null;
	var drawer = null;
	var backdrop = null;

	function build() {
		var header = document.querySelector( 'header.site-header' );
		if ( ! header || document.querySelector( '.as-mobile-drawer' ) ) { return; }

		hamburger = document.createElement( 'button' );
		hamburger.type = 'button';
		hamburger.className = 'as-hamburger';
		hamburger.setAttribute( 'aria-label', L.open );
		hamburger.setAttribute( 'aria-expanded', 'false' );
		hamburger.setAttribute( 'aria-controls', 'as-mobile-drawer' );
		hamburger.innerHTML = '<span aria-hidden="true">&#9776;</span>';
		header.appendChild( hamburger );

		drawer = document.createElement( 'div' );
		drawer.className = 'as-mobile-drawer';
		drawer.id = 'as-mobile-drawer';
		drawer.setAttribute( 'aria-hidden', 'true' );

		var head = document.createElement( 'div' );
		head.className = 'as-mobile-drawer-header';
		var title = document.createElement( 'span' );
		title.className = 'as-mobile-drawer-title';
		title.textContent = L.menu;
		var close = document.createElement( 'button' );
		close.type = 'button';
		close.className = 'as-mobile-drawer-close';
		close.setAttribute( 'aria-label', L.close );
		close.innerHTML = '&times;';
		head.appendChild( title );
		head.appendChild( close );
		drawer.appendChild( head );

		var source = document.querySelector( '.site-navigation' );
		var nav = document.createElement( 'ul' );
		nav.className = 'as-mobile-nav';

		if ( source ) {
			Array.prototype.forEach.call( source.children, function ( li ) {
				var hasChildren = li.classList.contains( 'menu-item-has-children' ) || li.classList.contains( 'has-dropdown' );
				var item = document.createElement( 'li' );
				item.className = 'as-mobile-item' + ( hasChildren ? ' has-children' : '' );

				var row = document.createElement( 'div' );
				row.className = 'as-mobile-row';

				var src = li.querySelector( ':scope > a' ) || li.querySelector( ':scope > .as-nav-trigger' );
				if ( src ) {
					var a = document.createElement( 'a' );
					a.href = src.tagName === 'A' ? src.getAttribute( 'href' ) : '#';
					a.textContent = ( src.textContent || '' ).trim();
					if ( li.classList.contains( 'current-menu-item' ) || li.classList.contains( 'current_page_item' ) ) {
						a.className = 'current-menu-item';
					}
					row.appendChild( a );
				}

				var sub = li.querySelector( ':scope > .sub-menu' ) || li.querySelector( ':scope > .as-nav-dropdown' );
				if ( sub ) {
					var btn = document.createElement( 'button' );
					btn.type = 'button';
					btn.className = 'as-mobile-subtoggle';
					btn.setAttribute( 'aria-expanded', 'false' );
					btn.innerHTML = '<span aria-hidden="true">&#9662;</span>';
					btn.addEventListener( 'click', function () {
						var isOpen = item.classList.toggle( 'is-open' );
						btn.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
					} );
					row.appendChild( btn );

					var subClone = sub.cloneNode( true );
					Array.prototype.forEach.call( subClone.querySelectorAll( '[id]' ), function ( el ) { el.removeAttribute( 'id' ); } );
					item.appendChild( subClone );
				}

				item.insertBefore( row, item.firstChild );
				nav.appendChild( item );
			} );
		}
		drawer.appendChild( nav );

		var bottom = document.createElement( 'div' );
		bottom.className = 'as-mobile-drawer-bottom';
		var langSource = document.querySelector( '.as-lang-switcher' );
		if ( langSource ) {
			// The drawer keeps three full language buttons (the desktop header
			// uses a compact dropdown, which must not be cloned verbatim).
			var langNav = document.createElement( 'nav' );
			langNav.className = 'as-lang-switcher';
			var langUl = document.createElement( 'ul' );
			Array.prototype.forEach.call( langSource.querySelectorAll( '.as-lang-menu a' ), function ( src ) {
				var li = document.createElement( 'li' );
				var a = document.createElement( 'a' );
				a.href = src.getAttribute( 'href' );
				a.textContent = ( src.querySelector( '.as-lang-item-name' ) || src ).textContent.trim();
				if ( src.getAttribute( 'aria-current' ) === 'true' ) { a.setAttribute( 'aria-current', 'true' ); }
				li.appendChild( a );
				langUl.appendChild( li );
			} );
			langNav.appendChild( langUl );
			bottom.appendChild( langNav );
		}

		var accSource = document.querySelector( '.as-header-actions .as-header-account' );
		var account = document.createElement( 'a' );
		account.className = 'as-mobile-account';
		account.href = accSource ? accSource.getAttribute( 'href' ) : '/wordpress/uyelik/';
		account.textContent = L.account;
		bottom.appendChild( account );
		drawer.appendChild( bottom );

		backdrop = document.createElement( 'div' );
		backdrop.className = 'as-mobile-backdrop';
		document.body.appendChild( backdrop );
		document.body.appendChild( drawer );

		function closeMenu() {
			drawer.classList.remove( 'is-open' );
			backdrop.classList.remove( 'is-open' );
			document.body.classList.remove( 'as-mobile-drawer-open' );
			drawer.setAttribute( 'aria-hidden', 'true' );
			hamburger.setAttribute( 'aria-expanded', 'false' );
			hamburger.setAttribute( 'aria-label', L.open );
			hamburger.innerHTML = '<span aria-hidden="true">&#9776;</span>';
		}

		function openMenu() {
			drawer.classList.add( 'is-open' );
			backdrop.classList.add( 'is-open' );
			document.body.classList.add( 'as-mobile-drawer-open' );
			drawer.setAttribute( 'aria-hidden', 'false' );
			hamburger.setAttribute( 'aria-expanded', 'true' );
			hamburger.setAttribute( 'aria-label', L.close );
			hamburger.innerHTML = '<span aria-hidden="true">&times;</span>';
		}

		hamburger.addEventListener( 'click', function () {
			if ( drawer.classList.contains( 'is-open' ) ) { closeMenu(); } else { openMenu(); }
		} );
		close.addEventListener( 'click', closeMenu );
		backdrop.addEventListener( 'click', closeMenu );
		document.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Escape' ) { closeMenu(); } } );
		drawer.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( 'a' ) && ! e.target.closest( '.as-mobile-subtoggle' ) ) { closeMenu(); }
		} );
		window.addEventListener( 'resize', function () {
			if ( window.innerWidth > 1024 ) { closeMenu(); }
		} );
	}

	/* Responsive tables: wrap every membership/booking table. */
	function wrapTables() {
		var tables = document.querySelectorAll( '.as-tablo, .as-takvim' );
		Array.prototype.forEach.call( tables, function ( table ) {
			if ( table.parentElement && table.parentElement.classList.contains( 'as-table-scroll' ) ) { return; }
			var wrap = document.createElement( 'div' );
			wrap.className = 'as-table-scroll';
			table.parentNode.insertBefore( wrap, table );
			wrap.appendChild( table );
		} );
	}

	/* Compact desktop language dropdown: hover + click with a 200ms grace. */
	function initLangDropdown() {
		var menus = document.querySelectorAll( '.as-lang-dropdown' );
		Array.prototype.forEach.call( menus, function ( menu ) {
			var trigger = menu.querySelector( '.as-lang-trigger' );
			var timer = null;

			function open() {
				if ( timer ) { clearTimeout( timer ); timer = null; }
				menu.classList.add( 'is-open' );
				if ( trigger ) { trigger.setAttribute( 'aria-expanded', 'true' ); }
			}
			function closeSoon() {
				if ( timer ) { clearTimeout( timer ); }
				timer = setTimeout( function () {
					menu.classList.remove( 'is-open' );
					if ( trigger ) { trigger.setAttribute( 'aria-expanded', 'false' ); }
					timer = null;
				}, 200 );
			}

			menu.addEventListener( 'mouseenter', open );
			menu.addEventListener( 'mouseleave', closeSoon );
			if ( trigger ) {
				trigger.addEventListener( 'click', function ( e ) {
					e.preventDefault();
					if ( menu.classList.contains( 'is-open' ) ) { closeSoon(); } else { open(); }
				} );
			}
			Array.prototype.forEach.call( menu.querySelectorAll( 'a' ), function ( a ) {
				a.addEventListener( 'click', function () {
					menu.classList.remove( 'is-open' );
					if ( trigger ) { trigger.setAttribute( 'aria-expanded', 'false' ); }
				} );
			} );
			document.addEventListener( 'click', function ( e ) {
				if ( ! menu.contains( e.target ) ) {
					menu.classList.remove( 'is-open' );
					if ( trigger ) { trigger.setAttribute( 'aria-expanded', 'false' ); }
				}
			} );
			document.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Escape' ) {
					menu.classList.remove( 'is-open' );
					if ( trigger ) { trigger.setAttribute( 'aria-expanded', 'false' ); }
				}
			} );
		} );
	}

	function init() {
		build();
		wrapTables();
		initLangDropdown();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}

	window.addEventListener( 'resize', function () {
		if ( window.innerWidth <= 1024 ) { build(); }
	} );
} )();
