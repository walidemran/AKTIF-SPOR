/**
 * AKTİF SPOR — Erişilebilirlik araç çubuğu.
 *
 * Özellikler:
 *  - Gece/Gündüz modu (<html> öğesine "a11y-dark" sınıfı eklenir/kaldırılır)
 *  - Yazı boyutu küçült/büyült (%80–%150 arası, %12.5 adımlarla)
 *  - Seçili metni Türkçe sesli oku (Web Speech API, tr-TR)
 *  - Tercihler localStorage'da saklanır; sayfa yenilense de kalır
 *  - Klavye: Escape — paneli kapar / okumayı durdurur; tüm kontroller Tab ile erişilir
 *
 * Not: Bu dosya klasik bir betik olarak (defer olmadan, sayfanın sonunda) yüklenir.
 */
(function () {
	'use strict';

	var STORAGE_MODE = 'aktifspor_a11y_mode';
	var STORAGE_FONT = 'aktifspor_a11y_font';
	var STORAGE_HC = 'aktifspor_a11y_hc';
	var STORAGE_MONO = 'aktifspor_a11y_mono';
	var STORAGE_CURSOR = 'aktifspor_a11y_cursor';
	var STORAGE_HOVER = 'aktifspor_a11y_hover';
	var STORAGE_MAG = 'aktifspor_a11y_mag';
	var FONT_MIN = 80;
	var FONT_MAX = 150;
	var FONT_STEP = 12.5;

	var state = {
		panelOpen: false,
		fontPct: 100,
		mode: 'light',
		hc: false,
		mono: false,
		bigCursor: false,
		hoverSpeak: false,
		magnifier: false,
		speaking: false
	};

	/* ---------- yardımcılar ---------- */

	function getRoot() {
		return document.documentElement;
	}

	function getPanel() {
		return document.getElementById( 'a11y-panel' );
	}

	function getToggle() {
		return document.getElementById( 'a11y-toggle' );
	}

	function getStatus() {
		return document.getElementById( 'a11y-status' );
	}

	function setStatus( message ) {
		var el = getStatus();
		if ( el ) {
			el.textContent = message || '';
		}
	}

	function loadPrefs() {
		try {
			state.mode = localStorage.getItem( STORAGE_MODE ) || 'light';
			var f = parseFloat( localStorage.getItem( STORAGE_FONT ) );
			state.fontPct = isFinite( f ) ? Math.min( FONT_MAX, Math.max( FONT_MIN, f ) ) : 100;
			state.hc = localStorage.getItem( STORAGE_HC ) === '1';
			state.mono = localStorage.getItem( STORAGE_MONO ) === '1';
			state.bigCursor = localStorage.getItem( STORAGE_CURSOR ) === '1';
			state.hoverSpeak = localStorage.getItem( STORAGE_HOVER ) === '1';
			state.magnifier = localStorage.getItem( STORAGE_MAG ) === '1';
		} catch ( e ) {
			state.mode = 'light';
			state.fontPct = 100;
		}
	}

	function savePrefs() {
		try {
			localStorage.setItem( STORAGE_MODE, state.mode );
			localStorage.setItem( STORAGE_FONT, String( state.fontPct ) );
			localStorage.setItem( STORAGE_HC, state.hc ? '1' : '0' );
			localStorage.setItem( STORAGE_MONO, state.mono ? '1' : '0' );
			localStorage.setItem( STORAGE_CURSOR, state.bigCursor ? '1' : '0' );
			localStorage.setItem( STORAGE_HOVER, state.hoverSpeak ? '1' : '0' );
			localStorage.setItem( STORAGE_MAG, state.magnifier ? '1' : '0' );
		} catch ( e ) {
			/* Göz ardı edilebilir: gizli mod vb. */
		}
		updateActiveBadge();
	}

	function clampFont( v ) {
		return Math.min( FONT_MAX, Math.max( FONT_MIN, v ) );
	}

	/* ---------- cam panel: küçült / genişlet ---------- */

	function activeFeatureCount() {
		return ( 'dark' === state.mode ? 1 : 0 )
			+ ( state.fontPct !== 100 ? 1 : 0 )
			+ ( state.hc ? 1 : 0 )
			+ ( state.mono ? 1 : 0 )
			+ ( state.bigCursor ? 1 : 0 )
			+ ( state.hoverSpeak ? 1 : 0 )
			+ ( state.magnifier ? 1 : 0 );
	}

	function updateActiveBadge() {
		var badge = document.getElementById( 'a11y-active-badge' );
		if ( badge ) { badge.textContent = String( activeFeatureCount() ); }
	}

	function setMinimized( minimized ) {
		var panel = getPanel();
		var btn = document.getElementById( 'a11y-minimize' );
		if ( panel ) { panel.classList.toggle( 'is-minimized', !! minimized ); }
		if ( btn ) {
			btn.setAttribute( 'aria-expanded', minimized ? 'false' : 'true' );
			var label = minimized ? btn.getAttribute( 'data-label-expand' ) : btn.getAttribute( 'data-label-minimize' );
			if ( label ) { btn.setAttribute( 'aria-label', label ); }
		}
		if ( ! minimized && panel ) {
			var body = document.getElementById( 'a11y-panel-body' );
			if ( body ) { body.scrollTop = 0; }
		}
	}

	function applyFont() {
		getRoot().style.fontSize = state.fontPct + '%';
		var readout = document.getElementById( 'a11y-font-value' );
		if ( readout ) {
			readout.textContent = state.fontPct + '%';
		}
	}

	function applyMode() {
		if ( 'dark' === state.mode ) {
			getRoot().classList.add( 'a11y-dark' );
		} else {
			getRoot().classList.remove( 'a11y-dark' );
		}
		var toggle = document.getElementById( 'a11y-night-toggle' );
		if ( toggle ) {
			toggle.setAttribute( 'aria-checked', 'dark' === state.mode ? 'true' : 'false' );
			toggle.textContent = 'dark' === state.mode ? 'Gündüz Moduna Geç' : 'Gece Moduna Geç';
		}
	}

	function applyHC() {
		if ( state.hc ) { getRoot().classList.add( 'a11y-high-contrast' ); }
		else { getRoot().classList.remove( 'a11y-high-contrast' ); }
		var b = document.getElementById( 'a11y-hc-toggle' );
		if ( b ) { b.setAttribute( 'aria-checked', state.hc ? 'true' : 'false' ); b.textContent = state.hc ? 'Kapat' : 'Aç'; }
	}

	function applyMono() {
		if ( state.mono ) { getRoot().classList.add( 'a11y-monochrome' ); }
		else { getRoot().classList.remove( 'a11y-monochrome' ); }
		var b = document.getElementById( 'a11y-mono-toggle' );
		if ( b ) { b.setAttribute( 'aria-checked', state.mono ? 'true' : 'false' ); b.textContent = state.mono ? 'Kapat' : 'Aç'; }
	}

	function applyCursor() {
		if ( state.bigCursor ) { getRoot().classList.add( 'a11y-big-cursor' ); }
		else { getRoot().classList.remove( 'a11y-big-cursor' ); }
		var b = document.getElementById( 'a11y-cursor-toggle' );
		if ( b ) { b.setAttribute( 'aria-checked', state.bigCursor ? 'true' : 'false' ); b.textContent = state.bigCursor ? 'Kapat' : 'Aç'; }
	}

	function applyHover() {
		if ( state.hoverSpeak ) { getRoot().classList.add( 'a11y-hover-speak-active' ); enableHoverSpeak(); }
		else { getRoot().classList.remove( 'a11y-hover-speak-active' ); disableHoverSpeak(); }
		var b = document.getElementById( 'a11y-hover-toggle' );
		if ( b ) { b.setAttribute( 'aria-checked', state.hoverSpeak ? 'true' : 'false' ); b.textContent = state.hoverSpeak ? 'Kapat' : 'Aç'; }
	}

	function applyMag() {
		var lens = document.getElementById( 'a11y-magnifier-lens' );
		if ( state.magnifier ) {
			if ( lens ) { lens.classList.add( 'is-active' ); }
			enableMagnifier();
		} else {
			if ( lens ) { lens.classList.remove( 'is-active' ); }
			disableMagnifier();
		}
		var b = document.getElementById( 'a11y-mag-toggle' );
		if ( b ) { b.setAttribute( 'aria-checked', state.magnifier ? 'true' : 'false' ); b.textContent = state.magnifier ? 'Kapat' : 'Aç'; }
	}

	/* ---------- panel ---------- */

	function setPanelOpen( open ) {
		state.panelOpen = open;
		var panel = getPanel();
		var toggle = getToggle();
		document.body.classList.toggle( 'as-a11y-open', !! open );
		if ( panel ) {
			panel.hidden = ! open;
		}
		if ( toggle ) {
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
		if ( open && panel ) {
			var first = panel.querySelector( 'button, [href], input, select, textarea' );
			if ( first ) {
				first.focus();
			}
		}
	}

	/* ---------- gece modu ---------- */

	function toggleMode() {
		state.mode = ( 'dark' === state.mode ) ? 'light' : 'dark';
		applyMode();
		savePrefs();
		setStatus( 'dark' === state.mode ? 'Gece modu açıldı.' : 'Gündüz modu açıldı.' );
	}

	/* ---------- yazı boyutu ---------- */

	function adjustFont( delta ) {
		state.fontPct = clampFont( state.fontPct + delta );
		applyFont();
		savePrefs();
		setStatus( 'Yazı boyutu %' + state.fontPct + ' oldu.' );
	}

	/* ---------- sesli okuma (Web Speech + Google TTS fallback) ---------- */
	var AS = window.AS_TTS || { ajaxUrl: '', nonce: '', lang: 'tr', labels: {} };
	var LBL = {
		done:        AS.labels.done || 'Okuma sona ulaştı.',
		error:       AS.labels.error || 'Sesli okuma sırasında bir sorun oluştu.',
		selectFirst: AS.labels.selectFirst || 'Lütfen önce okunacak metni işaretleyin.',
		reading:     AS.labels.reading || 'Seçili metin okunuyor…',
		unsupported: AS.labels.unsupported || 'Tarayıcınız sesli okumayı desteklemiyor.'
	};
	var cachedVoices = [];
	var ttsAudio = null;

	function refreshVoices() {
		if ( 'speechSynthesis' in window ) {
			cachedVoices = window.speechSynthesis.getVoices() || [];
		}
	}

	function isArabic( text ) {
		return /[\u0600-\u06FF]/.test( String( text || '' ) ) || 'ar' === AS.lang;
	}

	function pickVoice( prefix ) {
		refreshVoices();
		if ( ! cachedVoices.length ) { return null; }
		return cachedVoices.filter( function ( v ) {
			return v.lang && v.lang.toLowerCase().indexOf( prefix ) === 0;
		} )[ 0 ] || null;
	}

	function getSelectedText() {
		var sel = window.getSelection ? window.getSelection() : null;
		if ( ! sel || sel.isCollapsed ) { return ''; }
		return String( sel.toString() ).trim();
	}

	function stopSpeaking() {
		if ( 'speechSynthesis' in window ) {
			try { window.speechSynthesis.cancel(); } catch ( e ) {}
		}
		if ( ttsAudio ) {
			try { ttsAudio.pause(); ttsAudio.currentTime = 0; } catch ( e ) {}
		}
		state.speaking = false;
		updateTtsButtons();
	}

	function updateTtsButtons() {
		var readBtn = document.getElementById( 'a11y-tts-read' );
		var stopBtn = document.getElementById( 'a11y-tts-stop' );
		if ( readBtn ) {
			readBtn.disabled = state.speaking;
			readBtn.setAttribute( 'aria-pressed', state.speaking ? 'true' : 'false' );
		}
		if ( stopBtn ) { stopBtn.disabled = ! state.speaking; }
	}

	/* Google TTS proxy — used when there is no local Arabic voice. */
	function googleSpeak( text, done ) {
		if ( ! AS.ajaxUrl ) { done( LBL.error ); return; }
		var fd = new FormData();
		fd.append( 'action', 'aktif_spor_tts' );
		fd.append( 'nonce', AS.nonce );
		fd.append( 'text', text );
		fetch( AS.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( res ) {
				if ( ! res.success || ! res.data || ! res.data.audio ) { done( LBL.error ); return; }
				if ( ttsAudio ) { try { ttsAudio.pause(); } catch ( e ) {} }
				ttsAudio = new Audio( res.data.audio );
				ttsAudio.onended = function () { done( LBL.done ); };
				ttsAudio.onerror = function () { done( LBL.error ); };
				var p = ttsAudio.play();
				if ( p && p.catch ) { p.catch( function () { done( LBL.error ); } ); }
			} )
			.catch( function () { done( LBL.error ); } );
	}

	/* Single entry point for selection + hover reading. */
	function speakText( text, onEnd ) {
		stopSpeaking();
		text = String( text || '' ).trim().slice( 0, 200 );
		if ( ! text ) { return; }

		var arabic = isArabic( text );
		var done = function ( msg ) {
			state.speaking = false;
			updateTtsButtons();
			if ( msg ) { setStatus( msg ); }
			if ( onEnd ) { onEnd(); }
		};

		state.speaking = true;
		updateTtsButtons();

		if ( arabic ) {
			var av = pickVoice( 'ar' );
			if ( av && 'speechSynthesis' in window ) {
				try {
					var ua = new SpeechSynthesisUtterance( text );
					ua.lang = 'ar-SA';
					ua.voice = av;
					ua.rate = 1;
					ua.onend = function () { done( LBL.done ); };
					ua.onerror = function () { googleSpeak( text, done ); };
					window.speechSynthesis.speak( ua );
					return;
				} catch ( e ) {
					googleSpeak( text, done );
					return;
				}
			}
			googleSpeak( text, done );
			return;
		}

		if ( ! ( 'speechSynthesis' in window ) ) { done( LBL.unsupported ); return; }
		var u = new SpeechSynthesisUtterance( text );
		u.lang = 'en' === AS.lang ? 'en-US' : 'tr-TR';
		var v = pickVoice( u.lang.slice( 0, 2 ).toLowerCase() ) || cachedVoices[ 0 ];
		if ( v ) { u.voice = v; }
		u.rate = 1;
		u.onend = function () { done( LBL.done ); };
		u.onerror = function () { done( LBL.error ); };
		window.speechSynthesis.speak( u );
	}

	function speakSelection() {
		var text = getSelectedText();
		if ( ! text ) { setStatus( LBL.selectFirst ); return; }
		setStatus( LBL.reading );
		speakText( text );
	}

	/* ---------- hover-to-speech ---------- */
	var hoverTargets = [];
	var hoverSpeakHandler = null;

	function enableHoverSpeak() {
		if ( hoverTargets.length ) { return; }
		var nodes = document.querySelectorAll( 'p,h1,h2,h3,h4,h5,h6,li,a,td,th,label,blockquote' );
		Array.prototype.forEach.call( nodes, function ( el ) {
			if ( ! el.textContent || ! el.textContent.trim() ) { return; }
			el.setAttribute( 'data-a11y-speak', '1' );
			hoverTargets.push( el );
			el.addEventListener( 'mouseenter', onHoverSpeak );
		} );
	}

	function disableHoverSpeak() {
		hoverTargets.forEach( function ( el ) {
			el.removeEventListener( 'mouseenter', onHoverSpeak );
		} );
		hoverTargets = [];
	}

	function onHoverSpeak( e ) {
		if ( ! state.hoverSpeak ) { return; }
		var text = String( ( e.currentTarget.textContent || '' ) ).trim();
		if ( ! text || text.length < 3 ) { return; }
		speakText( text );
	}

	/* ---------- büyüteç: tüm sayfa yüksekliğinde, tam imleç hizasında ---------- */
	var magMoveHandler = null;
	var magScrollHandler = null;
	var magLens = null;
	var magCloneWrapper = null;
	var magResizeObserver = null;
	var magRafPending = false;
	var magCloneHeight = 0;
	var magLastClientX = 0;
	var magLastClientY = 0;
	const ZOOM = 1.8;
	const LENS_HALF = 110;

	function magIsDrawerTarget( target ) {
		return !!( target && target.closest && target.closest( '.a11y-toolbar, .a11y-toolbar-panel, .as-a11y-widget, .as-a11y-panel, #a11y-magnifier-lens' ) );
	}

	/* Klondaki tüm içeriği görünür kılar ve gizli chrome'u temizler. */
	function magSanitizeClone( root, originalBody ) {
		const unwanted = root.querySelectorAll(
			'#wpadminbar, .as-a11y-widget, .as-a11y-panel, .a11y-toolbar, .a11y-monochrome-overlay, #a11y-magnifier-lens, script, iframe'
		);
		for ( let i = 0; i < unwanted.length; i++ ) {
			if ( unwanted[ i ].parentNode ) { unwanted[ i ].parentNode.removeChild( unwanted[ i ] ); }
		}

		/* Scroll-reveal / animasyonlu öğeler klonda her zaman görünür. */
		const reveals = root.querySelectorAll( '.as-reveal, [data-reveal], .is-reveal, [data-aos]' );
		for ( let i = 0; i < reveals.length; i++ ) {
			const s = reveals[ i ].style;
			s.setProperty( 'opacity', '1', 'important' );
			s.setProperty( 'visibility', 'visible', 'important' );
			s.setProperty( 'transform', 'none', 'important' );
			s.setProperty( 'animation', 'none', 'important' );
			s.setProperty( 'transition', 'none', 'important' );
		}

		/* Tembel yüklenen görseller klonda hemen görünsün. */
		const images = root.querySelectorAll( 'img' );
		for ( let i = 0; i < images.length; i++ ) {
			const img = images[ i ];
			img.removeAttribute( 'loading' );
			if ( img.getAttribute( 'data-src' ) ) { img.setAttribute( 'src', img.getAttribute( 'data-src' ) ); }
			img.style.setProperty( 'opacity', '1', 'important' );
			img.style.setProperty( 'visibility', 'visible', 'important' );
		}

		/* Canvas 3D sahnelerinin anlık görüntüsünü, video posterini klona kopyala. */
		const origCanvas = originalBody ? originalBody.querySelectorAll( 'canvas' ) : [];
		const cloneCanvas = root.querySelectorAll( 'canvas' );
		for ( let i = 0; i < cloneCanvas.length; i++ ) {
			let dataUrl = '';
			try { if ( origCanvas[ i ] ) { dataUrl = origCanvas[ i ].toDataURL( 'image/png' ); } } catch ( e ) {}
			if ( ! dataUrl ) { continue; }
			const snapshot = document.createElement( 'img' );
			snapshot.src = dataUrl;
			snapshot.className = cloneCanvas[ i ].className;
			snapshot.setAttribute( 'aria-hidden', 'true' );
			snapshot.style.width = '100%';
			snapshot.style.height = 'auto';
			if ( cloneCanvas[ i ].parentNode ) { cloneCanvas[ i ].parentNode.replaceChild( snapshot, cloneCanvas[ i ] ); }
		}

		const origVideos = originalBody ? originalBody.querySelectorAll( 'video' ) : [];
		const cloneVideos = root.querySelectorAll( 'video' );
		for ( let i = 0; i < cloneVideos.length; i++ ) {
			const v = cloneVideos[ i ];
			let poster = v.getAttribute( 'poster' );
			if ( ! poster && origVideos[ i ] ) { poster = origVideos[ i ].getAttribute( 'poster' ); }
			if ( ! poster ) { continue; }
			const still = document.createElement( 'img' );
			still.src = poster;
			still.className = v.className;
			still.setAttribute( 'aria-hidden', 'true' );
			still.style.width = '100%';
			still.style.height = 'auto';
			if ( v.parentNode ) { v.parentNode.replaceChild( still, v ); }
		}

		const subMenus = root.querySelectorAll( '.sub-menu' );
		for ( let i = 0; i < subMenus.length; i++ ) {
			subMenus[ i ].style.setProperty( 'display', 'none', 'important' );
		}

		const all = root.querySelectorAll( '*' );
		for ( let i = 0; i < all.length; i++ ) {
			const el = all[ i ];
			if ( window.getComputedStyle( el ).position !== 'fixed' ) { continue; }
			el.style.setProperty( 'position', 'absolute', 'important' );
			el.style.setProperty( 'top', window.scrollY + 'px', 'important' );
			el.style.setProperty( 'left', '0', 'important' );
		}

		const ids = root.querySelectorAll( '[id]' );
		for ( let i = 0; i < ids.length; i++ ) { ids[ i ].removeAttribute( 'id' ); }
	}

	function magBuildClone() {
		if ( magCloneWrapper || ! magLens ) { return; }
		magCloneWrapper = document.createElement( 'div' );
		magCloneWrapper.className = 'as-mag-page';
		magCloneWrapper.setAttribute( 'aria-hidden', 'true' );
		magCloneWrapper.style.position = 'absolute';
		magCloneWrapper.style.top = '0';
		magCloneWrapper.style.left = '0';
		magCloneWrapper.style.width = document.documentElement.scrollWidth + 'px';
		magCloneWrapper.style.height = document.documentElement.scrollHeight + 'px';
		magCloneWrapper.style.transformOrigin = '0 0';
		magCloneWrapper.style.setProperty( 'overflow', 'visible', 'important' );

		/* Klonlanan body davranışı: yükseklik sınırı yok, taşma görünür. */
		const bodyClone = document.createElement( 'div' );
		bodyClone.className = 'as-mag-body';
		bodyClone.style.setProperty( 'height', 'auto', 'important' );
		bodyClone.style.setProperty( 'min-height', '100%', 'important' );
		bodyClone.style.setProperty( 'overflow', 'visible', 'important' );

		for ( const child of document.body.children ) {
			if ( child.tagName === 'SCRIPT' || child.id === 'wpadminbar' ) { continue; }
			bodyClone.appendChild( child.cloneNode( true ) );
		}
		magCloneWrapper.appendChild( bodyClone );
		magSanitizeClone( magCloneWrapper, document.body );
		magCloneHeight = document.documentElement.scrollHeight;
		magLens.appendChild( magCloneWrapper );
	}

	function magRebuildClone() {
		if ( ! state.magnifier || ! magLens ) { return; }
		if ( magCloneWrapper && magCloneWrapper.parentNode ) { magCloneWrapper.parentNode.removeChild( magCloneWrapper ); }
		magCloneWrapper = null;
		magBuildClone();
		magScheduleUpdate();
	}

	function magSetPosition( clientX, clientY, pageX, pageY ) {
		if ( ! magLens || ! magCloneWrapper ) { return; }
		magLens.style.left = ( clientX - LENS_HALF ) + 'px';
		magLens.style.top  = ( clientY - LENS_HALF ) + 'px';
		const offsetX = LENS_HALF - ( pageX * ZOOM );
		const offsetY = LENS_HALF - ( pageY * ZOOM );
		magCloneWrapper.style.transform = `translate3d(${offsetX}px, ${offsetY}px, 0) scale(${ZOOM})`;
	}

	function magUpdateNow() {
		if ( ! state.magnifier || ! magLens || ! magCloneWrapper ) { return; }
		const pageX = magLastClientX + window.scrollX;
		const pageY = magLastClientY + window.scrollY;
		magSetPosition( magLastClientX, magLastClientY, pageX, pageY );
	}

	function magScheduleUpdate() {
		if ( ! state.magnifier ) { return; }
		/* Anında uygula; rAF ile de kaydırma/animasyon karelerinde yenile. */
		magUpdateNow();
		if ( magRafPending ) { return; }
		magRafPending = true;
		requestAnimationFrame( function () {
			magRafPending = false;
			magUpdateNow();
		} );
	}

	function enableMagnifier() {
		if ( magMoveHandler ) { return; }
		magLens = document.getElementById( 'a11y-magnifier-lens' );
		if ( ! magLens ) { return; }

		magLens.classList.remove( 'no-capture' );
		magLens.classList.add( 'is-active' );
		magLens.style.opacity = '1';
		magBuildClone();

		magMoveHandler = function ( e ) {
			if ( ! state.magnifier || ! magLens ) { return; }
			if ( magIsDrawerTarget( e.target ) ) { magLens.style.opacity = '0'; return; }
			magLens.style.opacity = '1';
			magLastClientX = e.clientX;
			magLastClientY = e.clientY;
			magScheduleUpdate();
		};
		magScrollHandler = function () { magScheduleUpdate(); };
		document.addEventListener( 'mousemove', magMoveHandler, true );
		document.addEventListener( 'scroll', magScrollHandler, true );

		/* Modal / sekme / accordion açılışlarında klonu yenile. */
		document.addEventListener( 'click', magRebuildClone, true );

		if ( 'ResizeObserver' in window ) {
			magResizeObserver = new ResizeObserver( function () {
				if ( Math.abs( document.documentElement.scrollHeight - magCloneHeight ) > 80 ) { magRebuildClone(); }
			} );
			magResizeObserver.observe( document.body );
		}

		magLastClientX = window.innerWidth / 2;
		magLastClientY = window.innerHeight / 2;
		magScheduleUpdate();
	}

	function disableMagnifier() {
		if ( magMoveHandler ) { document.removeEventListener( 'mousemove', magMoveHandler, true ); magMoveHandler = null; }
		if ( magScrollHandler ) { document.removeEventListener( 'scroll', magScrollHandler, true ); magScrollHandler = null; }
		document.removeEventListener( 'click', magRebuildClone, true );
		if ( magResizeObserver ) { try { magResizeObserver.disconnect(); } catch ( e ) {} magResizeObserver = null; }
		const lens = document.getElementById( 'a11y-magnifier-lens' );
		if ( lens ) {
			lens.classList.remove( 'is-active', 'is-hidden-over-panel', 'clone-lens', 'no-capture' );
			lens.style.left = '';
			lens.style.top = '';
			lens.style.opacity = '';
		}
		if ( magCloneWrapper ) {
			if ( magCloneWrapper.parentNode ) { magCloneWrapper.parentNode.removeChild( magCloneWrapper ); }
			magCloneWrapper = null;
		}
	}

	/* recursion guard: if nomag param present, disable magnifier feature entirely */
	(function () {
		try {
			if ( /[?&]a11y_nomag=1/.test( window.location.search ) ) {
				state.magnifier = false;
				// prevent init from enabling
				window.__A11Y_NO_MAG__ = true;
			}
		} catch ( e ) {}
	})();

	/* ---------- sıfırla ---------- */

	function resetAll() {
		state.mode = 'light';
		state.fontPct = 100;
		state.hc = false;
		state.mono = false;
		state.bigCursor = false;
		state.hoverSpeak = false;
		state.magnifier = false;
		stopSpeaking();
		try {
			localStorage.removeItem( STORAGE_MODE );
			localStorage.removeItem( STORAGE_FONT );
			localStorage.removeItem( STORAGE_HC );
			localStorage.removeItem( STORAGE_MONO );
			localStorage.removeItem( STORAGE_CURSOR );
			localStorage.removeItem( STORAGE_HOVER );
			localStorage.removeItem( STORAGE_MAG );
		} catch ( e ) { /* yoksay */ }
		applyMode();
		applyFont();
		applyHC();
		applyMono();
		applyCursor();
		applyHover();
		applyMag();
		updateActiveBadge();
		setStatus( 'Erişilebilirlik ayarları sıfırlandı.' );
	}

	/* ---------- klavye ---------- */

	function onKeydown( event ) {
		if ( 'Escape' === event.key ) {
			stopSpeaking();
			if ( state.panelOpen ) {
				setPanelOpen( false );
				var t = getToggle();
				if ( t ) {
					t.focus();
				}
			}
		}
	}

	/* ---------- bağla ---------- */

	function init() {
		if ( window.__A11Y_NO_MAG__ ) { state.magnifier = false; }
		loadPrefs();
		if ( window.__A11Y_NO_MAG__ ) { state.magnifier = false; }
		applyMode();
		applyFont();
		applyHC();
		applyMono();
		applyCursor();
		applyHover();
		applyMag();
		updateActiveBadge();

		var toggle = getToggle();
		if ( toggle ) {
			toggle.addEventListener( 'click', function () {
				setPanelOpen( ! state.panelOpen );
			} );
		}

		var minimizeBtn = document.getElementById( 'a11y-minimize' );
		if ( minimizeBtn ) {
			minimizeBtn.addEventListener( 'click', function () {
				var panel = getPanel();
				setMinimized( ! ( panel && panel.classList.contains( 'is-minimized' ) ) );
			} );
		}

		// Clicking the compact glass header bar expands it again (not its buttons).
		var panelHeader = document.querySelector( '#a11y-panel .a11y-toolbar-header' );
		if ( panelHeader ) {
			panelHeader.addEventListener( 'click', function ( e ) {
				var panel = getPanel();
				if ( ! panel || ! panel.classList.contains( 'is-minimized' ) ) { return; }
				if ( e.target && e.target.closest( 'button' ) ) { return; }
				setMinimized( false );
				if ( minimizeBtn ) { minimizeBtn.focus(); }
			} );
		}

		var closeBtn = document.getElementById( 'a11y-close' );
		if ( closeBtn ) {
			closeBtn.addEventListener( 'click', function () {
				setPanelOpen( false );
				var t = getToggle();
				if ( t ) {
					t.focus();
				}
			} );
		}

		var nightBtn = document.getElementById( 'a11y-night-toggle' );
		if ( nightBtn ) {
			nightBtn.addEventListener( 'click', toggleMode );
		}

		var decBtn = document.getElementById( 'a11y-font-dec' );
		if ( decBtn ) {
			decBtn.addEventListener( 'click', function () { adjustFont( -FONT_STEP ); } );
		}
		var incBtn = document.getElementById( 'a11y-font-inc' );
		if ( incBtn ) {
			incBtn.addEventListener( 'click', function () { adjustFont( FONT_STEP ); } );
		}

		var readBtn = document.getElementById( 'a11y-tts-read' );
		if ( readBtn ) {
			readBtn.addEventListener( 'click', speakSelection );
		}
		var stopBtn = document.getElementById( 'a11y-tts-stop' );
		if ( stopBtn ) {
			stopBtn.addEventListener( 'click', stopSpeaking );
		}

		function wireSwitch( id, getter ) {
			var b = document.getElementById( id );
			if ( ! b ) { return; }
			b.addEventListener( 'click', getter );
		}

		var hcBtn = document.getElementById( 'a11y-hc-toggle' );
		if ( hcBtn ) { hcBtn.addEventListener( 'click', function () { state.hc = ! state.hc; applyHC(); savePrefs(); setStatus( state.hc ? 'Yüksek kontrast açıldı.' : 'Yüksek kontrast kapatıldı.' ); } ); }

		var monoBtn = document.getElementById( 'a11y-mono-toggle' );
		if ( monoBtn ) { monoBtn.addEventListener( 'click', function () { state.mono = ! state.mono; applyMono(); savePrefs(); setStatus( state.mono ? 'Monokrom açıldı.' : 'Monokrom kapatıldı.' ); } ); }

		var curBtn = document.getElementById( 'a11y-cursor-toggle' );
		if ( curBtn ) { curBtn.addEventListener( 'click', function () { state.bigCursor = ! state.bigCursor; applyCursor(); savePrefs(); setStatus( state.bigCursor ? 'Büyük imleç açıldı.' : 'Büyük imleç kapatıldı.' ); } ); }

		var hoverBtn = document.getElementById( 'a11y-hover-toggle' );
		if ( hoverBtn ) { hoverBtn.addEventListener( 'click', function () { state.hoverSpeak = ! state.hoverSpeak; applyHover(); savePrefs(); setStatus( state.hoverSpeak ? 'Üzerine gelince okuma açıldı.' : 'Üzerine gelince okuma kapatıldı.' ); } ); }

		var magBtn = document.getElementById( 'a11y-mag-toggle' );
		if ( magBtn ) { magBtn.addEventListener( 'click', function () { state.magnifier = ! state.magnifier; applyMag(); savePrefs(); setStatus( state.magnifier ? 'Büyüteç açıldı.' : 'Büyüteç kapatıldı.' ); } ); }

		var resetBtn = document.getElementById( 'a11y-reset' );
		if ( resetBtn ) {
			resetBtn.addEventListener( 'click', resetAll );
		}

		document.addEventListener( 'keydown', onKeydown );

		// Bazı tarayıcılarda sesler geç yüklenir; listeyi önbelleğe al.
		if ( 'speechSynthesis' in window ) {
			refreshVoices();
			window.speechSynthesis.onvoiceschanged = refreshVoices;
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
})();
