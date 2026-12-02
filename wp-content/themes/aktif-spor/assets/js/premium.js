/* ===================================================
   AKTİF SPOR — Premium UI v2 JavaScript
   UTF-8. Tüm etkileşimler prefers-reduced-motion'a saygı duyar.
   =================================================== */
(function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var reduceTransparency = window.matchMedia && window.matchMedia('(prefers-reduced-transparency: reduce)').matches;

	/* RTL (Arabic) sliders use physical left/right controls: the left button
	   always moves slides left (next in RTL reading order), the right button
	   always moves them right (previous). */
	function isRTL(el) {
		var node = el || document.documentElement;
		return (node.dir || '').toLowerCase() === 'rtl' ||
			(window.getComputedStyle && window.getComputedStyle(node).direction === 'rtl');
	}

	function ready(fn) {
		if (document.readyState !== 'loading') { fn(); }
		else { document.addEventListener('DOMContentLoaded', fn); }
	}

	/* ---------- Scroll reveal ---------- */
	function initReveal() {
		var els = document.querySelectorAll('.as-reveal');
		if (!els.length) { return; }
		if (reduceMotion || !('IntersectionObserver' in window)) {
			els.forEach(function (el) { el.classList.add('is-visible'); });
			return;
		}
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) {
				if (e.isIntersecting) {
					e.target.classList.add('is-visible');
					io.unobserve(e.target);
				}
			});
		}, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
		els.forEach(function (el) { io.observe(el); });
	}

	/* ---------- 3D tilt ---------- */
	function initTilt() {
		if (reduceMotion) { return; }
		document.querySelectorAll('.as-tilt').forEach(function (card) {
			var glare = card.querySelector('.as-tilt-glare');
			if (!glare) {
				glare = document.createElement('span');
				glare.className = 'as-tilt-glare';
				glare.setAttribute('aria-hidden', 'true');
				card.appendChild(glare);
			}
			card.addEventListener('mousemove', function (e) {
				var r = card.getBoundingClientRect();
				var x = (e.clientX - r.left) / r.width - 0.5;
				var y = (e.clientY - r.top) / r.height - 0.5;
				card.style.transform = 'perspective(900px) rotateY(' + (x * 10) + 'deg) rotateX(' + (-y * 10) + 'deg) translateZ(0)';
				glare.style.setProperty('--as-glare-x', ((x + 0.5) * 100) + '%');
				glare.style.setProperty('--as-glare-y', ((y + 0.5) * 100) + '%');
			});
			card.addEventListener('mouseleave', function () {
				card.style.transform = 'perspective(900px) rotateY(0deg) rotateX(0deg)';
			});
		});
	}

	/* ---------- Ana menü: mobil aç/kapa + açılır gruplar ---------- */
	function initNav() {
		var nav = document.querySelector('.as-nav');
		if (!nav) { return; }

		var toggle = nav.querySelector('.as-nav-toggle');
		var triggers = Array.prototype.slice.call(nav.querySelectorAll('.as-nav-trigger'));

		function closeMenus(except) {
			triggers.forEach(function (trigger) {
				if (trigger === except) { return; }
				trigger.setAttribute('aria-expanded', 'false');
				var item = trigger.closest('.as-nav-item');
				if (item) { item.classList.remove('is-open'); }
			});
		}

		if (toggle) {
			toggle.addEventListener('click', function () {
				var open = nav.classList.toggle('is-open');
				toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
				if (!open) { closeMenus(null); }
			});
		}

		triggers.forEach(function (trigger) {
			trigger.addEventListener('click', function (e) {
				e.preventDefault();
				var item = trigger.closest('.as-nav-item');
				var open = trigger.getAttribute('aria-expanded') === 'true';
				closeMenus(trigger);
				trigger.setAttribute('aria-expanded', open ? 'false' : 'true');
				if (item) { item.classList.toggle('is-open', !open); }
			});

			trigger.addEventListener('keydown', function (e) {
				if (e.key === 'Escape') {
					trigger.setAttribute('aria-expanded', 'false');
					var item = trigger.closest('.as-nav-item');
					if (item) { item.classList.remove('is-open'); }
					trigger.focus();
				}
			});
		});

		document.addEventListener('click', function (e) {
			if (nav.contains(e.target)) { return; }
			closeMenus(null);
			if (toggle) {
				nav.classList.remove('is-open');
				toggle.setAttribute('aria-expanded', 'false');
			}
		});

		document.addEventListener('keydown', function (e) {
			if (e.key !== 'Escape') { return; }
			closeMenus(null);
			closeNativeMenus(null);
			if (toggle) {
				nav.classList.remove('is-open');
				toggle.setAttribute('aria-expanded', 'false');
			}
		});

		/* Native WP dropdowns: hover bridge with a 200ms grace period so
		   moving diagonally toward a submenu link never closes the panel. */
		var nativeParents = Array.prototype.slice.call(
			document.querySelectorAll('header.site-header .menu-item-has-children')
		);

		function closeNativeMenus(except) {
			nativeParents.forEach(function (item) {
				if (item === except) { return; }
				if (item._asHoverTimer) { clearTimeout(item._asHoverTimer); item._asHoverTimer = null; }
				item.classList.remove('is-open');
			});
		}

		nativeParents.forEach(function (item) {
			function openNow() {
				if (item._asHoverTimer) { clearTimeout(item._asHoverTimer); item._asHoverTimer = null; }
				closeNativeMenus(item);
				item.classList.add('is-open');
			}
			function closeSoon() {
				if (item._asHoverTimer) { clearTimeout(item._asHoverTimer); }
				item._asHoverTimer = setTimeout(function () {
					item.classList.remove('is-open');
					item._asHoverTimer = null;
				}, 200);
			}
			item.addEventListener('mouseenter', openNow);
			item.addEventListener('mouseleave', closeSoon);

			var sub = item.querySelector(':scope > .sub-menu');
			if (sub) {
				sub.addEventListener('mouseenter', openNow);
				sub.addEventListener('mouseleave', closeSoon);
			}

			var link = item.querySelector(':scope > a');
			if (link) {
				var href = (link.getAttribute('href') || '').trim();
				// Placeholder parents must never add '#' to the URL or jump the page.
				if (href === '#' || href === '') {
					link.addEventListener('click', function (e) {
						e.preventDefault();
						item.classList.toggle('is-open');
					});
				}
			}
		});

		// Placeholder parent links (including those cloned into the mobile
		// drawer later) must never append '#' to the URL or jump the page.
		document.addEventListener('click', function (e) {
			if (!e.target || !e.target.closest) { return; }
			var a = e.target.closest('a[href="#"], a:not([href])');
			if (a && a.closest('.menu-item-has-children')) { e.preventDefault(); }
		});
	}

	/* ---------- Alt bilgi erişilebilirlik kısayolu ---------- */
	function initA11yBridge() {
		document.querySelectorAll('[data-as-a11y-open]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var toggle = document.getElementById('a11y-toggle');
				if (toggle) { toggle.click(); }
			});
		});
	}

	/* ---------- Magnetic buttons ---------- */
	function initMagnetic() {
		if (reduceMotion) { return; }
		document.querySelectorAll('.as-magnetic').forEach(function (btn) {
			btn.addEventListener('mousemove', function (e) {
				var r = btn.getBoundingClientRect();
				var x = e.clientX - r.left - r.width / 2;
				var y = e.clientY - r.top - r.height / 2;
				btn.style.transform = 'translate(' + (x * 0.25) + 'px, ' + (y * 0.25) + 'px)';
			});
			btn.addEventListener('mouseleave', function () {
				btn.style.transform = 'translate(0,0)';
			});
		});
	}

	/* ---------- Ripple ---------- */
	function initRipple() {
		document.querySelectorAll('.as-ripple').forEach(function (el) {
			el.addEventListener('click', function (e) {
				var r = el.getBoundingClientRect();
				var size = Math.max(r.width, r.height);
				var wave = document.createElement('span');
				wave.className = 'as-ripple-wave';
				wave.style.width = wave.style.height = size + 'px';
				wave.style.left = (e.clientX - r.left - size / 2) + 'px';
				wave.style.top = (e.clientY - r.top - size / 2) + 'px';
				el.appendChild(wave);
				setTimeout(function () { wave.remove(); }, 650);
			});
		});
	}

	/* ---------- Parallax ---------- */
	function initParallax() {
		if (reduceMotion) { return; }
		var els = document.querySelectorAll('.as-parallax');
		if (!els.length) { return; }
		var ticking = false;
		function update() {
			var sy = window.scrollY || window.pageYOffset;
			els.forEach(function (el) {
				var speed = parseFloat(el.getAttribute('data-parallax-speed') || '0.3');
				el.style.transform = 'translate3d(0, ' + (sy * speed * -1) + 'px, 0)';
			});
			ticking = false;
		}
		window.addEventListener('scroll', function () {
			if (!ticking) { requestAnimationFrame(update); ticking = true; }
		}, { passive: true });
		update();
	}

	/* ---------- Animated counters ---------- */
	function animateCounter(el) {
		var target = parseFloat(el.getAttribute('data-counter-target') || '0');
		var suffix = el.getAttribute('data-counter-suffix') || '';
		var duration = 1400;
		var start = performance.now();
		function step(now) {
			var p = Math.min((now - start) / duration, 1);
			var eased = 1 - Math.pow(1 - p, 3);
			var val = Math.round(target * eased);
			el.textContent = val + suffix;
			if (p < 1) { requestAnimationFrame(step); }
		}
		requestAnimationFrame(step);
	}

	function initCounters() {
		if (reduceMotion) {
			document.querySelectorAll('.as-counter').forEach(function (el) {
				el.textContent = (el.getAttribute('data-counter-target') || '0') + (el.getAttribute('data-counter-suffix') || '');
			});
			return;
		}
		var els = document.querySelectorAll('.as-counter');
		if (!els.length || !('IntersectionObserver' in window)) { return; }
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) {
				if (e.isIntersecting) {
					animateCounter(e.target);
					io.unobserve(e.target);
				}
			});
		}, { threshold: 0.4 });
		els.forEach(function (el) { io.observe(el); });
	}

	/* ---------- Canvas "video" ---------- */
	function initCanvasVideo() {
		var containers = document.querySelectorAll('.as-video');
		if (!containers.length) { return; }
		containers.forEach(function (container, idx) {
			// Gerçek video kullanılıyorsa canvas animasyonunu atla.
			if (container.classList.contains('as-video--real') || container.querySelector('.as-video-player')) { return; }
			var canvas = container.querySelector('.as-video-canvas');
			if (!canvas) { return; }
			var ctx = canvas.getContext('2d');
			if (!ctx) { return; }
			var playing = true;
			var btn = container.querySelector('.as-video-btn--play');
			var bar = container.querySelector('.as-video-progress-bar');
			var timeEl = container.querySelector('.as-video-time');

			function resize() {
				var r = canvas.getBoundingClientRect();
				var dpr = window.devicePixelRatio || 1;
				canvas.width = Math.max(320, Math.floor(r.width * dpr));
				canvas.height = Math.max(160, Math.floor(r.height * dpr));
				ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			}
			resize();
			window.addEventListener('resize', resize);

			var particles = [];
			var W = function () { return canvas.width / (window.devicePixelRatio || 1); };
			var H = function () { return canvas.height / (window.devicePixelRatio || 1); };
			var count = 50 + (idx % 3) * 10;
			for (var i = 0; i < count; i++) {
				particles.push({
					x: Math.random() * 1000,
					y: Math.random() * 500,
					vx: (Math.random() - 0.5) * 0.5,
					vy: (Math.random() - 0.5) * 0.5,
					r: 1 + Math.random() * 2.2,
					hue: Math.random() < 0.55 ? 24 : 210
				});
			}

			var t = 0;
			var start = performance.now() + idx * 3000;
			var duration = 30000;
			var visible = true;

			if ('IntersectionObserver' in window) {
				var vio = new IntersectionObserver(function (entries) {
					entries.forEach(function (e) { visible = e.isIntersecting; });
				}, { threshold: 0.05 });
				vio.observe(container);
			}

			function draw(ts) {
				requestAnimationFrame(draw);
				if (!playing || !visible) { return; }
				t = (ts - start) % duration;
				var w = W(), h = H();
				if (w <= 0 || h <= 0) { return; }
				var g = ctx.createLinearGradient(0, 0, w, h);
				g.addColorStop(0, '#0E1B2C');
				g.addColorStop(0.45, '#14315C');
				g.addColorStop(1, '#0E1B2C');
				ctx.fillStyle = g;
				ctx.fillRect(0, 0, w, h);

				for (var o = 0; o < 4; o++) {
					var ox = w * (0.2 + 0.2 * o) + Math.sin(t / 1200 + o + idx) * 50;
					var oy = h * 0.5 + Math.cos(t / 1500 + o * 1.3) * 60;
					var rg = ctx.createRadialGradient(ox, oy, 0, ox, oy, Math.max(120, w * 0.25));
					rg.addColorStop(0, o % 2 === 0 ? 'rgba(255,122,24,0.32)' : 'rgba(127,168,224,0.22)');
					rg.addColorStop(1, 'transparent');
					ctx.fillStyle = rg;
					ctx.fillRect(0, 0, w, h);
				}

				particles.forEach(function (p) {
					p.x += p.vx; p.y += p.vy;
					if (p.x < 0) { p.x = w; } else if (p.x > w) { p.x = 0; }
					if (p.y < 0) { p.y = h; } else if (p.y > h) { p.y = 0; }
					ctx.beginPath();
					ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
					ctx.fillStyle = p.hue === 24 ? 'rgba(255,122,24,0.8)' : 'rgba(232,236,242,0.65)';
					ctx.fill();
				});

				ctx.fillStyle = 'rgba(14, 27, 44, 0.45)';
				for (var s = 0; s < 3; s++) {
					var sx = (t / 45 + s * 260 + idx * 80) % (w + 120) - 60;
					var sy = h * 0.72;
					ctx.beginPath();
					ctx.arc(sx, sy - 34, 12, 0, Math.PI * 2);
					ctx.fill();
					ctx.fillRect(sx - 9, sy - 22, 18, 38);
					ctx.fillRect(sx - 20, sy - 16, 12, 5);
					ctx.fillRect(sx + 8, sy - 16, 12, 5);
				}

				var progress = (t / duration) * 100;
				if (bar) { bar.style.width = progress + '%'; }
				if (timeEl) {
					var sec = Math.floor(t / 1000);
					var m = Math.floor(sec / 60);
					var ss = sec % 60;
					timeEl.textContent = m + ':' + (ss < 10 ? '0' : '') + ss;
				}
			}
			requestAnimationFrame(draw);

			if (btn) {
				btn.addEventListener('click', function () {
					playing = !playing;
					btn.textContent = playing ? '⏸' : '▶';
					if (playing) { start = performance.now() - t; }
				});
			}
		});
	}

	/* ---------- 3D Carousel ---------- */
	function initCarousel() {
		var carousel = document.querySelector('.as-carousel-3d');
		if (!carousel) { return; }
		var items = Array.prototype.slice.call(carousel.querySelectorAll('.as-carousel-3d-item'));
		var current = 0;
		var n = items.length;
		var rtl = isRTL(carousel);
		if (!n) { return; }

		function layout() {
			items.forEach(function (item, i) {
				var offset = i - current;
				// wrap
				if (offset > n / 2) { offset -= n; }
				if (offset < -n / 2) { offset += n; }
				var abs = Math.abs(offset);
				var translateX = offset * 180;
				var translateZ = -abs * 120;
				var rotateY = offset * -35;
				var scale = 1 - abs * 0.15;
				var opacity = abs > 2 ? 0 : 1 - abs * 0.25;
				item.style.transform = 'translateX(' + translateX + 'px) translateZ(' + translateZ + 'px) rotateY(' + rotateY + 'deg) scale(' + scale + ')';
				item.style.opacity = opacity;
				item.style.zIndex = String(10 - abs);
			});
		}
		layout();

		var prev = carousel.querySelector('.as-carousel-3d-nav--prev');
		var next = carousel.querySelector('.as-carousel-3d-nav--next');
		// LTR: left button = previous, right button = next.
		// RTL: left button (‹) = next (slides move left), right button (›) = previous (slides move right).
		if (prev) { prev.addEventListener('click', function () { current = (current + (rtl ? 1 : -1) + n) % n; layout(); }); }
		if (next) { next.addEventListener('click', function () { current = (current + (rtl ? -1 : 1) + n) % n; layout(); }); }

		if (!reduceMotion) {
			setInterval(function () { current = (current + 1) % n; layout(); }, 4000);
		}
	}

	/* ---------- Media rotator (auto + manual) ---------- */
	function initRotators() {
		var rotators = document.querySelectorAll('[data-rotator]');
		if (!rotators.length) { return; }
		rotators.forEach(function (root) {
			var slides = Array.prototype.slice.call(root.querySelectorAll('.as-rotator-slide'));
			var dots = Array.prototype.slice.call(root.querySelectorAll('.as-rotator-dot'));
			var prev = root.querySelector('.as-rotator-nav--prev');
			var next = root.querySelector('.as-rotator-nav--next');
			var idx = 0;
			var timer = null;
			var hovered = false;
			var focused = false;
			var n = slides.length;
			var rtl = isRTL(root);
			if (!n) { return; }

			/* dir: +1 = slides move left (next), -1 = slides move right (previous).
			   The incoming slide enters from the opposite edge, so the motion
			   always matches the chevron that was clicked. */
			function show(i, dir) {
				idx = ((i % n) + n) % n;
				slides.forEach(function (s, j) {
					s.classList.toggle('is-active', j === idx);
					if (j === idx && dir && !reduceMotion) {
						s.style.transform = 'translateX(' + (dir * 36) + 'px) scale(1.06)';
						window.requestAnimationFrame(function () {
							window.requestAnimationFrame(function () {
								if (s.classList.contains('is-active')) { s.style.transform = ''; }
							});
						});
					}
				});
				dots.forEach(function (d, j) {
					d.classList.toggle('is-active', j === idx);
					d.setAttribute('aria-selected', j === idx ? 'true' : 'false');
				});
			}
			function step(dir) { show(idx + dir, dir); }
			function startAuto() {
				if (reduceMotion) { return; }
				if (timer) { clearInterval(timer); }
				var delay = parseInt(root.getAttribute('data-rotator-delay') || '6000', 10);
				timer = setInterval(function () { if (!hovered && !focused) { step(1); } }, delay);
			}

			dots.forEach(function (dot, i) {
				dot.addEventListener('click', function () { show(i, i > idx ? 1 : -1); startAuto(); });
			});
			// Physical left chevron moves slides left (next in RTL), right chevron moves them right.
			if (prev) { prev.addEventListener('click', function () { step(rtl ? 1 : -1); startAuto(); }); }
			if (next) { next.addEventListener('click', function () { step(rtl ? -1 : 1); startAuto(); }); }
			root.addEventListener('mouseenter', function () { hovered = true; });
			root.addEventListener('mouseleave', function () { hovered = false; });
			root.addEventListener('focusin', function () { focused = true; });
			root.addEventListener('focusout', function () { focused = false; });

			show(0);
			startAuto();
		});
	}

	/* ---------- Gerçek video: ilerleme çubuğu ve oynat düğmesi ---------- */
	function initRealVideoControls() {
		var containers = document.querySelectorAll('.as-video.as-video--real');
		containers.forEach(function (container) {
			var video = container.querySelector('.as-video-player') || container.querySelector('video');
			var btn = container.querySelector('.as-video-btn--play');
			var bar = container.querySelector('.as-video-progress-bar');
			var timeEl = container.querySelector('.as-video-time');
			if (!video) { return; }
			var playing = false;

			function formatTime(sec) {
				if (!isFinite(sec) || sec < 0) { sec = 0; }
				var m = Math.floor(sec / 60);
				var s = Math.floor(sec % 60);
				return m + ':' + (s < 10 ? '0' : '') + s;
			}

			function sync() {
				playing = !video.paused;
				if (btn) {
					btn.textContent = playing ? '❚❚' : '▶';
					btn.setAttribute('aria-label', playing ? 'Tanıtım videosunu durdur' : 'Tanıtım videosunu oynat');
					btn.setAttribute('aria-pressed', playing ? 'true' : 'false');
				}
			}

			function syncProgress() {
				var duration = video.duration;
				if (bar && isFinite(duration) && duration > 0) {
					bar.style.width = ((video.currentTime / duration) * 100) + '%';
				}
				if (timeEl) {
					timeEl.textContent = formatTime(video.currentTime) + ' / ' + formatTime(duration);
				}
			}

			if (btn) {
				btn.addEventListener('click', function (e) {
					e.preventDefault();
					if (video.paused) {
						var p = video.play();
						if (p && p.then) { p.then(sync).catch(function () {}); }
					} else {
						video.pause();
					}
					sync();
				});
			}

			video.addEventListener('play', sync);
			video.addEventListener('pause', sync);
			video.addEventListener('timeupdate', syncProgress);
			video.addEventListener('loadedmetadata', syncProgress);
			video.addEventListener('ended', function () { playing = false; sync(); syncProgress(); });

			if (video.readyState >= 1) { sync(); syncProgress(); }
		});
	}

	/* ---------- Init ---------- */
	ready(function () {
		initReveal();
		initTilt();
		initNav();
		initA11yBridge();
		initMagnetic();
		initRipple();
		initParallax();
		initCounters();
		initCanvasVideo();
		initRealVideoControls();
		initCarousel();
		initRotators();

		// parallax mouse on 3D hero
		if (!reduceMotion) {
			var scene = document.querySelector('.as-scene-3d');
			if (scene) {
				scene.addEventListener('mousemove', function (e) {
					var r = scene.getBoundingClientRect();
					var x = (e.clientX - r.left) / r.width - 0.5;
					var y = (e.clientY - r.top) / r.height - 0.5;
					var cube = scene.querySelector('.as-cube');
					if (cube) {
						cube.style.transform = 'rotateX(' + (-12 + y * -8) + 'deg) rotateY(' + (x * 20) + 'deg)';
					}
				});
				scene.addEventListener('mouseleave', function () {
					var cube = scene.querySelector('.as-cube');
					if (cube) { cube.style.transform = 'rotateX(-12deg) rotateY(0deg)'; }
				});
			}
		}
	});
})();
