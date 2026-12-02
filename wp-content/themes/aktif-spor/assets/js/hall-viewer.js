/**
 * AKTİF SPOR — 3D Salon Turu (Three.js / WebGL).
 * Detailed indoor arena with four sport-specific set-ups, camera presets,
 * orbit/zoom/keyboard/touch controls and a localized sport switcher.
 */
( function () {
	'use strict';

	var reduced = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	var SPORTS = [ 'basketball', 'handball', 'volleyball', 'fitness' ];

	function el( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) { n.className = cls; }
		if ( text !== undefined ) { n.textContent = text; }
		return n;
	}

	function mat( color, opts ) {
		var o = opts || {};
		return new THREE.MeshStandardMaterial( {
			color: color,
			roughness: o.roughness !== undefined ? o.roughness : 0.75,
			metalness: o.metalness !== undefined ? o.metalness : 0.05,
			emissive: o.emissive || 0x000000,
			emissiveIntensity: o.emissiveIntensity || 0,
			transparent: !! o.transparent,
			opacity: o.opacity !== undefined ? o.opacity : 1,
			side: o.side || THREE.FrontSide
		} );
	}

	function box( w, h, d, material, x, y, z ) {
		var m = new THREE.Mesh( new THREE.BoxGeometry( w, h, d ), material );
		m.position.set( x, y, z );
		m.castShadow = true;
		m.receiveShadow = true;
		return m;
	}

	function line( x1, z1, x2, z2, color, width ) {
		var dx = x2 - x1, dz = z2 - z1;
		var len = Math.sqrt( dx * dx + dz * dz );
		var m = new THREE.Mesh(
			new THREE.BoxGeometry( len, 0.02, width || 0.07 ),
			new THREE.MeshBasicMaterial( { color: color || 0xffffff } )
		);
		m.position.set( ( x1 + x2 ) / 2, 0.025, ( z1 + z2 ) / 2 );
		m.rotation.y = -Math.atan2( dz, dx );
		return m;
	}

	function arc( cx, cz, radius, start, end, color ) {
		var g = new THREE.RingGeometry( radius - 0.045, radius + 0.045, 64, 1, start, end - start );
		var m = new THREE.Mesh( g, new THREE.MeshBasicMaterial( { color: color || 0xffffff, side: THREE.DoubleSide } ) );
		m.rotation.x = -Math.PI / 2;
		m.position.set( cx, 0.028, cz );
		return m;
	}

	function parquetTexture() {
		var c = document.createElement( 'canvas' );
		c.width = 512; c.height = 512;
		var x = c.getContext( '2d' );
		x.fillStyle = '#b8823f'; x.fillRect( 0, 0, 512, 512 );
		for ( var row = 0; row < 32; row++ ) {
			for ( var col = 0; col < 8; col++ ) {
				var shade = 176 + ( ( row * 7 + col * 13 ) % 26 );
				x.fillStyle = 'rgb(' + shade + ',' + Math.round( shade * 0.62 ) + ',' + Math.round( shade * 0.32 ) + ')';
				var pw = 64, ph = 16;
				var off = ( row % 2 ) * 32;
				x.fillRect( col * pw + off + 1, row * ph + 1, pw - 2, ph - 2 );
				x.strokeStyle = 'rgba(60,32,10,.32)';
				x.strokeRect( col * pw + off + 1, row * ph + 1, pw - 2, ph - 2 );
			}
		}
		var t = new THREE.CanvasTexture( c );
		t.wrapS = t.wrapT = THREE.RepeatWrapping;
		t.repeat.set( 4, 2 );
		return t;
	}

	function netGrid( w, h, cols, rows, color ) {
		var pts = [];
		for ( var i = 0; i <= cols; i++ ) {
			var xx = -w / 2 + ( w * i / cols );
			pts.push( xx, -h / 2, 0, xx, h / 2, 0 );
		}
		for ( var j = 0; j <= rows; j++ ) {
			var yy = -h / 2 + ( h * j / rows );
			pts.push( -w / 2, yy, 0, w / 2, yy, 0 );
		}
		var g = new THREE.BufferGeometry();
		g.setAttribute( 'position', new THREE.Float32BufferAttribute( pts, 3 ) );
		return new THREE.LineSegments( g, new THREE.LineBasicMaterial( { color: color || 0xffffff, transparent: true, opacity: 0.75 } ) );
	}

	function buildArena( scene ) {
		var arena = new THREE.Group();
		arena.name = 'arena';

		// Hardwood parquet floor + painted perimeter
		var floor = new THREE.Mesh(
			new THREE.PlaneGeometry( 30, 17 ),
			new THREE.MeshStandardMaterial( { map: parquetTexture(), roughness: 0.55 } )
		);
		floor.rotation.x = -Math.PI / 2;
		floor.receiveShadow = true;
		arena.add( floor );
		arena.add( line( -14.5, -8, 14.5, -8, 0xf8fafc, 0.14 ) );
		arena.add( line( -14.5, 8, 14.5, 8, 0xf8fafc, 0.14 ) );
		arena.add( line( -14.5, -8, -14.5, 8, 0xf8fafc, 0.14 ) );
		arena.add( line( 14.5, -8, 14.5, 8, 0xf8fafc, 0.14 ) );
		arena.add( line( 0, -8, 0, 8, 0xf8fafc, 0.09 ) );

		// Perimeter walls, acoustic panels, clerestory windows
		var wallMat = mat( 0x1e293b, { transparent: true, opacity: 0.42, side: THREE.DoubleSide } );
		var acousticMat = mat( 0x334155, { roughness: 0.95 } );
		var glassMat = mat( 0x7dd3fc, { emissive: 0x0ea5e9, emissiveIntensity: 0.55, transparent: true, opacity: 0.5 } );
		arena.add( box( 30, 9, 0.25, wallMat, 0, 4.5, -9 ) );
		arena.add( box( 0.25, 9, 17, wallMat, -15.2, 4.5, 0 ) );
		arena.add( box( 0.25, 9, 17, wallMat, 15.2, 4.5, 0 ) );
		for ( var i = -7; i <= 7; i++ ) {
			arena.add( box( 1.35, 2.4, 0.18, acousticMat, i * 1.9, 3.1, -8.85 ) );
			arena.add( box( 1.5, 0.9, 0.12, glassMat, i * 1.9, 7.2, -8.8 ) );
		}

		// Tiered spectator bleachers along both sides
		var seatMat = mat( 0x0ea5e9, { roughness: 0.6 } );
		var tierMat = mat( 0x334155, { roughness: 0.9 } );
		for ( var side = -1; side <= 1; side += 2 ) {
			for ( var t = 0; t < 4; t++ ) {
				var zz = side * ( 9.6 + t * 0.95 );
				arena.add( box( 26, 0.45 + t * 0.4, 0.9, tierMat, 0, 0.22 + t * 0.2, zz ) );
				for ( var s = -11; s <= 11; s += 1.4 ) {
					arena.add( box( 0.7, 0.45, 0.55, seatMat, s, 0.7 + t * 0.4, zz ) );
				}
			}
		}

		// Overhead trusses + spotlights with soft beams
		var steel = mat( 0x94a3b8, { metalness: 0.7, roughness: 0.35 } );
		for ( var tx = -9; tx <= 9; tx += 9 ) {
			arena.add( box( 0.14, 0.14, 18, steel, tx, 10.2, 0 ) );
			for ( var tz = -6; tz <= 6; tz += 6 ) {
				var housing = box( 0.7, 0.35, 0.7, mat( 0xf8fafc, { emissive: 0xfff3c4, emissiveIntensity: 0.9 } ), tx, 9.9, tz );
				arena.add( housing );
				var beam = new THREE.Mesh(
					new THREE.ConeGeometry( 2.1, 8, 24, 1, true ),
					new THREE.MeshBasicMaterial( { color: 0xfff1c9, transparent: true, opacity: 0.055, side: THREE.DoubleSide, depthWrite: false } )
				);
				beam.position.set( tx, 5.9, tz );
				arena.add( beam );
			}
		}

		scene.add( arena );
		return arena;
	}

	function buildLines( sport ) {
		var g = new THREE.Group();
		g.name = 'lines';
		var W = 0xffffff, O = 0xf97316;

		if ( sport === 'basketball' ) {
			g.add( line( -13.5, -6.5, 13.5, -6.5, W ) );
			g.add( line( -13.5, 6.5, 13.5, 6.5, W ) );
			g.add( line( -13.5, -6.5, -13.5, 6.5, W ) );
			g.add( line( 13.5, -6.5, 13.5, 6.5, W ) );
			g.add( line( -13.5, -2.5, -9.5, -2.5, W ) );
			g.add( line( -13.5, 2.5, -9.5, 2.5, W ) );
			g.add( line( -9.5, -2.5, -9.5, 2.5, W ) );
			g.add( arc( -9.5, 0, 1.8, -Math.PI / 2, Math.PI / 2, W ) );
			g.add( arc( -13.5, 0, 6.75, -Math.PI / 2.35, Math.PI / 2.35, O ) );
			g.add( line( 13.5, -2.5, 9.5, -2.5, W ) );
			g.add( line( 13.5, 2.5, 9.5, 2.5, W ) );
			g.add( line( 9.5, -2.5, 9.5, 2.5, W ) );
			g.add( arc( 9.5, 0, 1.8, Math.PI / 2, Math.PI * 1.5, W ) );
			g.add( arc( 13.5, 0, 6.75, Math.PI / 2.35, Math.PI * 1.5 - Math.PI / 2.35, O ) );
		} else if ( sport === 'handball' ) {
			g.add( line( -13.5, -7, 13.5, -7, W ) );
			g.add( line( -13.5, 7, 13.5, 7, W ) );
			g.add( line( -13.5, -7, -13.5, 7, W ) );
			g.add( line( 13.5, -7, 13.5, 7, W ) );
			g.add( arc( -13.5, 0, 6, -Math.PI / 2, Math.PI / 2, O ) );
			g.add( arc( 13.5, 0, 6, Math.PI / 2, Math.PI * 1.5, O ) );
			// dashed 9m free-throw line
			for ( var d = -6; d < 6; d += 1.1 ) {
				g.add( line( -4.5, d, -4.5, d + 0.55, W, 0.09 ) );
				g.add( line( 4.5, d, 4.5, d + 0.55, W, 0.09 ) );
			}
		} else if ( sport === 'volleyball' ) {
			g.add( line( -9, -4.5, 9, -4.5, W ) );
			g.add( line( -9, 4.5, 9, 4.5, W ) );
			g.add( line( -9, -4.5, -9, 4.5, W ) );
			g.add( line( 9, -4.5, 9, 4.5, W ) );
			g.add( line( -4.5, -4.5, -4.5, 4.5, W ) );
			g.add( line( 4.5, -4.5, 4.5, 4.5, W ) );
			g.add( line( -9, -2.25, -4.5, -2.25, O ) );
			g.add( line( 9, 2.25, 4.5, 2.25, O ) );
		} else {
			for ( var z = -6; z <= 6; z += 4 ) {
				g.add( line( -12, z - 1.6, -4, z - 1.6, 0x84cc16, 0.05 ) );
				g.add( line( 4, z - 1.6, 12, z - 1.6, 0x84cc16, 0.05 ) );
			}
		}
		return g;
	}

	function buildEquipment( sport ) {
		var g = new THREE.Group();
		g.name = 'equipment';
		var steel = mat( 0xcbd5e1, { metalness: 0.65, roughness: 0.3 } );
		var orange = mat( 0xf97316, { metalness: 0.3 } );
		var red = mat( 0xef4444 ), white = mat( 0xf8fafc );

		if ( sport === 'basketball' ) {
			[ -1, 1 ].forEach( function ( s ) {
				var x = s * 13.6;
				g.add( box( 0.18, 3.5, 0.18, steel, x, 1.75, 0 ) );
				g.add( box( 1.9, 1.1, 0.06, mat( 0xbae6fd, { transparent: true, opacity: 0.55, metalness: 0.2 } ), x - s * 0.9, 3.35, 0 ) );
				var rim = new THREE.Mesh( new THREE.TorusGeometry( 0.24, 0.025, 8, 28 ), orange );
				rim.rotation.x = Math.PI / 2;
				rim.position.set( x - s * 1.35, 3.0, 0 );
				g.add( rim );
				var net = netGrid( 0.42, 0.55, 8, 8, 0xffffff );
				net.position.set( x - s * 1.35, 2.72, 0 );
				g.add( net );
			} );
		} else if ( sport === 'handball' ) {
			[ -1, 1 ].forEach( function ( s ) {
				var x = s * 14;
				for ( var i = 0; i < 6; i++ ) {
					g.add( box( 0.08, 0.34, 0.08, i % 2 ? red : white, x, 0.17 + i * 0.34, -1.7 ) );
					g.add( box( 0.08, 0.34, 0.08, i % 2 ? red : white, x, 0.17 + i * 0.34, 1.7 ) );
				}
				g.add( box( 0.08, 0.08, 3.4, red, x, 2.05, 0 ) );
				var net = netGrid( 3.4, 2.05, 12, 8, 0xf8fafc );
				net.rotation.y = Math.PI / 2;
				net.position.set( x + s * 0.1, 1.05, 0 );
				g.add( net );
			} );
		} else if ( sport === 'volleyball' ) {
			[ -1, 1 ].forEach( function ( s ) {
				g.add( box( 0.12, 2.55, 0.12, steel, 0, 1.27, s * 5 ) );
				g.add( box( 0.06, 0.55, 0.06, mat( 0xf97316, { emissive: 0xf97316, emissiveIntensity: 0.4 } ), 0, 2.75, s * 5 ) );
			} );
			var mesh = netGrid( 10, 1, 24, 8, 0xf8fafc );
			mesh.rotation.y = Math.PI / 2;
			mesh.position.set( 0, 1.2, 0 );
			g.add( mesh );
			g.add( box( 0.1, 0.06, 10, white, 0, 2.43, 0 ) );
			g.add( box( 0.1, 0.06, 10, mat( 0xf97316 ), 0, 0.15, 0 ) );
		} else {
			for ( var x = -10; x <= 10; x += 5 ) {
				g.add( box( 0.12, 2.2, 0.12, steel, x, 1.1, -4 ) );
				g.add( box( 2.6, 0.1, 0.6, steel, x, 1.5, -4 ) );
				for ( var w = 0; w < 3; w++ ) {
					g.add( box( 0.16, 0.16, 0.5, mat( 0x334155 ), x - 0.8 + w * 0.8, 1.28, -4 ) );
				}
			}
			for ( var z = -2; z <= 6; z += 4 ) {
				g.add( box( 3.4, 0.06, 1.6, mat( 0x1e3a5f ), 0, 0.04, z ) );
				g.add( box( 0.45, 0.22, 0.22, mat( 0x94a3b8, { metalness: 0.6 } ), -5, 0.11, z ) );
				g.add( box( 0.45, 0.22, 0.22, mat( 0x94a3b8, { metalness: 0.6 } ), 5, 0.11, z ) );
			}
		}
		return g;
	}

	function buildViewer( root ) {
		if ( typeof THREE === 'undefined' ) { return; }
		var canvas = root.querySelector( 'canvas.as-hall-3d-canvas' );
		if ( ! canvas ) { return; }

		var i18n = {};
		var raw = root.getAttribute( 'data-i18n' );
		if ( raw ) { try { i18n = JSON.parse( raw ); } catch ( e ) {} }
		if ( ! raw ) {
			var jsonEl = root.querySelector( '.as-hall-3d-i18n' );
			if ( jsonEl ) { try { i18n = JSON.parse( jsonEl.textContent || '{}' ); } catch ( e ) {} }
		}

		var renderer = new THREE.WebGLRenderer( { canvas: canvas, antialias: true, alpha: true } );
		renderer.setPixelRatio( Math.min( window.devicePixelRatio || 1, 2 ) );
		renderer.shadowMap.enabled = true;
		renderer.shadowMap.type = THREE.PCFSoftShadowMap;

		var scene = new THREE.Scene();
		scene.background = new THREE.Color( 0x0b1220 );
		scene.fog = new THREE.Fog( 0x0b1220, 45, 95 );

		var camera = new THREE.PerspectiveCamera( 46, 1, 0.1, 300 );
		var target = new THREE.Vector3( 0, 0, 0 );
		var radius = 42, theta = 0.72, phi = 0.92;
		var preset = 'overview';

		scene.add( new THREE.AmbientLight( 0xffffff, 0.55 ) );
		var hemi = new THREE.HemisphereLight( 0xdbeafe, 0x0b1220, 0.7 );
		scene.add( hemi );
		var dir = new THREE.DirectionalLight( 0xfff1d0, 1.15 );
		dir.position.set( -12, 22, 14 );
		dir.castShadow = true;
		dir.shadow.mapSize.set( 1024, 1024 );
		dir.shadow.camera.left = -25; dir.shadow.camera.right = 25;
		dir.shadow.camera.top = 25; dir.shadow.camera.bottom = -25;
		scene.add( dir );
		var spot = new THREE.SpotLight( 0xffffff, 1.1, 60, Math.PI / 5, 0.5, 1 );
		spot.position.set( 0, 12, 0 );
		spot.target.position.set( 0, 0, 0 );
		scene.add( spot );
		scene.add( spot.target );

		buildArena( scene );

		var currentSport = 'basketball';
		var linesGroup = buildLines( currentSport );
		var equipGroup = buildEquipment( currentSport );
		scene.add( linesGroup ); scene.add( equipGroup );

		function resize() {
			var r = canvas.parentElement.getBoundingClientRect();
			var w = Math.max( 1, Math.floor( r.width ) );
			var h = Math.max( 1, Math.floor( r.height ) );
			renderer.setSize( w, h, false );
			camera.aspect = w / h;
			camera.updateProjectionMatrix();
		}

		function updateCamera() {
			phi = Math.max( 0.12, Math.min( 1.42, phi ) );
			radius = Math.max( 14, Math.min( 70, radius ) );
			camera.position.set(
				target.x + radius * Math.sin( phi ) * Math.sin( theta ),
				target.y + radius * Math.cos( phi ),
				target.z + radius * Math.sin( phi ) * Math.cos( theta )
			);
			camera.lookAt( target );
		}

		var auto = false, raf = null;
		function animate() {
			if ( auto ) { theta += reduced ? 0 : 0.004; updateCamera(); }
			renderer.render( scene, camera );
			raf = requestAnimationFrame( animate );
		}

		var autoBtn = root.querySelector( '[data-hall-auto]' );
		function setAuto( on ) {
			auto = !! on && ! reduced;
			root.classList.toggle( 'is-auto-rotating', auto );
			if ( autoBtn ) {
				autoBtn.setAttribute( 'aria-pressed', auto ? 'true' : 'false' );
				autoBtn.textContent = auto ? ( i18n.autoOn || 'Auto: On' ) : ( i18n.autoOff || 'Auto: Off' );
			}
		}

		var PRESETS = {
			overview: { theta: 0.72, phi: 0.92, radius: 42, target: [ 0, 0, 0 ] },
			court:    { theta: 0.1, phi: 1.24, radius: 24, target: [ 0, 1.5, 0 ] },
			top:      { theta: 0, phi: 0.14, radius: 38, target: [ 0, 0, 0 ] }
		};
		function setPreset( name ) {
			var p = PRESETS[ name ];
			if ( ! p ) { return; }
			preset = name;
			theta = p.theta; phi = p.phi; radius = p.radius;
			target.set( p.target[ 0 ], p.target[ 1 ], p.target[ 2 ] );
			updateCamera();
			Array.prototype.forEach.call( root.querySelectorAll( '[data-hall-preset]' ), function ( b ) {
				b.classList.toggle( 'is-active', b.getAttribute( 'data-hall-preset' ) === name );
				b.setAttribute( 'aria-pressed', b.getAttribute( 'data-hall-preset' ) === name ? 'true' : 'false' );
			} );
		}

		var drag = false, lastX = 0, lastY = 0;
		var stage = root.querySelector( '[data-hall-stage]' ) || canvas.parentElement;
		stage.addEventListener( 'pointerdown', function ( e ) {
			drag = true; lastX = e.clientX; lastY = e.clientY;
			if ( stage.setPointerCapture ) { try { stage.setPointerCapture( e.pointerId ); } catch ( x ) {} }
			e.preventDefault();
		} );
		stage.addEventListener( 'pointermove', function ( e ) {
			if ( ! drag ) { return; }
			theta -= ( e.clientX - lastX ) * 0.008;
			phi -= ( e.clientY - lastY ) * 0.006;
			lastX = e.clientX; lastY = e.clientY;
			updateCamera();
		} );
		[ 'pointerup', 'pointercancel', 'pointerleave' ].forEach( function ( ev ) {
			stage.addEventListener( ev, function () { drag = false; } );
		} );
		stage.addEventListener( 'wheel', function ( e ) {
			e.preventDefault();
			radius += e.deltaY * 0.035;
			updateCamera();
		}, { passive: false } );
		stage.addEventListener( 'dblclick', function () { setAuto( ! auto ); } );
		root.addEventListener( 'keydown', function ( e ) {
			var step = 0.12;
			if ( e.key === 'ArrowLeft' ) { theta -= step; }
			else if ( e.key === 'ArrowRight' ) { theta += step; }
			else if ( e.key === 'ArrowUp' ) { phi = Math.max( 0.12, phi - step ); }
			else if ( e.key === 'ArrowDown' ) { phi = Math.min( 1.42, phi + step ); }
			else { return; }
			e.preventDefault();
			updateCamera();
		} );

		Array.prototype.forEach.call( root.querySelectorAll( '[data-hall-dir]' ), function ( b ) {
			b.addEventListener( 'click', function () {
				theta += b.getAttribute( 'data-hall-dir' ) === 'left' ? -0.22 : 0.22;
				updateCamera();
			} );
		} );
		if ( autoBtn ) { autoBtn.addEventListener( 'click', function () { setAuto( ! auto ); } ); }
		var resetBtn = root.querySelector( '[data-hall-reset]' );
		if ( resetBtn ) { resetBtn.addEventListener( 'click', function () { setAuto( false ); setPreset( 'overview' ); } ); }

		/* Camera preset pills */
		var camBar = root.querySelector( '[data-hall-cameras]' );
		if ( camBar ) {
			var pc = [ [ 'overview', 'presetOverview' ], [ 'court', 'presetCourt' ], [ 'top', 'presetTop' ], [ 'auto', 'presetAuto' ] ];
			pc.forEach( function ( p ) {
				var b = el( 'button', 'as-hall-preset', i18n[ p[ 1 ] ] || p[ 0 ] );
				b.type = 'button';
				b.setAttribute( 'data-hall-preset', p[ 0 ] === 'auto' ? 'auto' : p[ 0 ] );
				b.addEventListener( 'click', function () {
					if ( p[ 0 ] === 'auto' ) { setAuto( ! auto ); b.classList.toggle( 'is-active', auto ); }
					else { setAuto( false ); setPreset( p[ 0 ] ); }
				} );
				camBar.appendChild( b );
			} );
		}

		/* Sport switcher + spec strip */
		var switcher = root.querySelector( '[data-hall-switcher]' );
		var specs = root.querySelector( '[data-hall-specs]' );
		function setSport( sport ) {
			if ( SPORTS.indexOf( sport ) < 0 ) { return; }
			currentSport = sport;
			scene.remove( linesGroup ); scene.remove( equipGroup );
			linesGroup = buildLines( sport );
			equipGroup = buildEquipment( sport );
			scene.add( linesGroup ); scene.add( equipGroup );
			if ( switcher ) {
				Array.prototype.forEach.call( switcher.querySelectorAll( '[data-hall-sport]' ), function ( b ) {
					var on = b.getAttribute( 'data-hall-sport' ) === sport;
					b.classList.toggle( 'is-active', on );
					b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
				} );
			}
			if ( specs ) {
				var s = ( i18n.specs && i18n.specs[ sport ] ) || {};
				specs.innerHTML = '';
				[ [ 'dimsLabel', s.dims ], [ 'floorLabel', s.floor ], [ 'capacityLabel', s.capacity ] ].forEach( function ( pair ) {
					var item = el( 'span', 'as-hall-spec' );
					item.appendChild( el( 'strong', '', ( i18n[ pair[ 0 ] ] || pair[ 0 ] ) + ': ' ) );
					item.appendChild( document.createTextNode( pair[ 1 ] || '' ) );
					specs.appendChild( item );
				} );
				var bookingUrl = specs.getAttribute( 'data-booking-url' ) || i18n.bookingUrl || '/wordpress/rezervasyon/';
				var cta = el( 'a', 'as-btn as-btn--primary as-hall-spec-cta', i18n.cta || 'Bu Spor İçin Rezervasyon Yap' );
				cta.href = bookingUrl;
				specs.appendChild( cta );
			}
		}

		if ( switcher ) {
			SPORTS.forEach( function ( sport ) {
				var b = el( 'button', 'as-hall-sport-tab', ( i18n.sports && i18n.sports[ sport ] ) || sport );
				b.type = 'button';
				b.setAttribute( 'data-hall-sport', sport );
				b.addEventListener( 'click', function () { setSport( sport ); } );
				switcher.appendChild( b );
			} );
		}

		/* Card filters (in the halls grid below the viewer) */
		var filters = document.querySelectorAll( '[data-hall-filter]' );
		var cards = document.querySelectorAll( '.as-halls-grid > li' );
		Array.prototype.forEach.call( filters, function ( f ) {
			f.addEventListener( 'click', function () {
				var cat = f.getAttribute( 'data-hall-filter' );
				Array.prototype.forEach.call( filters, function ( x ) { x.classList.toggle( 'is-active', x === f ); } );
				Array.prototype.forEach.call( cards, function ( c ) {
					c.hidden = ( cat !== 'all' && c.getAttribute( 'data-category' ) !== cat );
				} );
			} );
		} );

		var initialSport = root.getAttribute( 'data-hall-initial-sport' ) || 'basketball';
		setPreset( 'overview' );
		setSport( initialSport );
		setAuto( false );
		resize();
		if ( 'ResizeObserver' in window ) {
			new ResizeObserver( resize ).observe( canvas.parentElement );
		} else {
			window.addEventListener( 'resize', resize );
		}
		animate();
		root.classList.add( 'is-ready' );
	}

	function init() {
		var roots = document.querySelectorAll( '[data-hall-3d], .as-hall-3d' );
		Array.prototype.forEach.call( roots, function ( root ) {
			if ( root.querySelector( 'canvas.as-hall-3d-canvas' ) ) { buildViewer( root ); }
		} );
	}

	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', init ); }
	else { init(); }
} )();
