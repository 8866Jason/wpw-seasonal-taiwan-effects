/**
 * WPW Seasonal 台灣 Effects — Lightweight HTML5 Canvas Engine
 * Zero dependencies, delta-time normalized, mobile-throttled, prefers-reduced-motion aware.
 *
 * Effects:
 * - christmas      : Falling snow (飄雪動畫)
 * - lunar_new_year : Red envelopes & plum blossoms (紅包、梅花飄落)
 * - new_year       : Festive ribbons & confetti (元旦彩帶動畫)
 * - mid_autumn     : Osmanthus blossoms (中秋桂花飄落)
 *
 * License: GPL v2 or later | Author: WPW Design (https://wpw.design/)
 */
(function (global) {
	'use strict';

	if (typeof window === 'undefined' || typeof document === 'undefined') {
		return;
	}

	var VALID_EFFECTS = ['christmas', 'lunar_new_year', 'new_year', 'mid_autumn'];
	var CANVAS_ID = 'seasonal-taiwan-effects-canvas';

	var CONFETTI_COLORS = [
		'#F59E0B', // Warm Gold
		'#FB7185', // Coral Rose
		'#38BDF8', // Sky Blue
		'#34D399', // Mint Emerald
		'#A78BFA', // Soft Violet
		'#FBBF24'  // Amber Gold
	];

	var PLUM_COLORS = [
		'#FB7185', // Plum Rose
		'#F472B6', // Soft Pink
		'#FDA4AF', // Blush Petal
		'#FFE4E6'  // Pale Blossom
	];

	var OSMANTHUS_COLORS = [
		'#F59E0B', // Deep Amber
		'#FBBF24', // Golden Osmanthus
		'#FCD34D', // Warm Honey
		'#FDE68A'  // Soft Pale Gold
	];

	function clamp(val, min, max) {
		return Math.max(min, Math.min(max, val));
	}

	function rand(min, max) {
		return min + Math.random() * (max - min);
	}

	function pick(arr) {
		return arr[Math.floor(Math.random() * arr.length)];
	}

	function isReducedMotion() {
		return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	}

	function getLocalDateYMD() {
		var now = new Date();
		var y = now.getFullYear();
		var m = String(now.getMonth() + 1).padStart(2, '0');
		var d = String(now.getDate()).padStart(2, '0');
		return y + '-' + m + '-' + d;
	}

	function isWithinDateWindow(cfg) {
		if (cfg.forceActive) {
			return true;
		}
		if (!cfg.startDate || !cfg.endDate) {
			return true;
		}
		var today = getLocalDateYMD();
		return today >= cfg.startDate && today <= cfg.endDate;
	}

	function createEngine() {
		var state = {
			running: false,
			effect: 'christmas',
			canvas: null,
			ctx: null,
			width: 0,
			height: 0,
			particles: [],
			rafId: null,
			lastTime: 0,
			fps: 0,
			fpsFrames: 0,
			fpsLastSample: 0,
			targetWind: 0,
			currentWind: 0,
			resizeTimer: null,
			listenersBound: false,
			config: {
				effect: 'christmas',
				startDate: '',
				endDate: '',
				forceActive: false,
				desktopCount: 60,
				mobileCount: 24,
				speedScale: 1.0,
				followMouse: true,
				zIndex: 9999,
				forceMobileDensity: false,
				ignoreReducedMotion: false
			}
		};

		function getTargetCount() {
			var isMobile = state.config.forceMobileDensity || state.width < 768;
			var base = isMobile ? state.config.mobileCount : state.config.desktopCount;
			// Slightly adjust particle count by visual footprint of each festival
			if (state.effect === 'lunar_new_year') {
				return Math.max(10, Math.round(base * 0.65));
			}
			if (state.effect === 'mid_autumn') {
				return Math.max(12, Math.round(base * 0.85));
			}
			if (state.effect === 'new_year') {
				return Math.max(14, Math.round(base * 0.9));
			}
			return Math.max(10, base);
		}

		function createParticle(randomY) {
			var w = state.width || window.innerWidth || 1200;
			var h = state.height || window.innerHeight || 800;
			var s = clamp(Number(state.config.speedScale) || 1, 0.25, 2.5);
			var effect = state.effect;

			if (effect === 'christmas') {
				var size = rand(1.6, 4.1);
				return {
					kind: size > 3.35 && Math.random() < 0.35 ? 'snow_star' : 'snow_dot',
					x: rand(0, w),
					y: randomY ? rand(0, h) : rand(-36, -10),
					r: size,
					speedY: (0.28 + (size / 4.2) * 0.36 + rand(0, 0.16)) * s,
					drift: rand(-0.08, 0.08) * s,
					swayAmp: rand(0.14, 0.34),
					swaySpeed: rand(0.006, 0.014) * s,
					phase: rand(0, Math.PI * 2),
					rot: rand(0, Math.PI * 2),
					rotSpeed: rand(-0.008, 0.008) * s,
					alpha: rand(0.5, 0.92)
				};
			}

			if (effect === 'lunar_new_year') {
				var isEnvelope = Math.random() < 0.36;
				if (isEnvelope) {
					var envW = rand(13, 19);
					return {
						kind: 'red_envelope',
						x: rand(0, w),
						y: randomY ? rand(0, h) : rand(-48, -18),
						w: envW,
						h: envW * 1.34,
						r: envW * 0.5,
						speedY: rand(0.42, 0.82) * s,
						drift: rand(-0.1, 0.1) * s,
						swayAmp: rand(0.18, 0.42),
						swaySpeed: rand(0.008, 0.016) * s,
						phase: rand(0, Math.PI * 2),
						rot: rand(-0.35, 0.35),
						rotSpeed: rand(-0.01, 0.01) * s,
						flipPhase: rand(0, Math.PI * 2),
						flipSpeed: rand(0.014, 0.028) * s,
						alpha: rand(0.86, 0.98)
					};
				}
				var plumR = rand(5.2, 8.6);
				return {
					kind: 'plum_blossom',
					x: rand(0, w),
					y: randomY ? rand(0, h) : rand(-32, -12),
					r: plumR,
					color: pick(PLUM_COLORS),
					speedY: rand(0.32, 0.68) * s,
					drift: rand(-0.12, 0.12) * s,
					swayAmp: rand(0.22, 0.48),
					swaySpeed: rand(0.01, 0.02) * s,
					phase: rand(0, Math.PI * 2),
					rot: rand(0, Math.PI * 2),
					rotSpeed: rand(-0.016, 0.016) * s,
					flipPhase: rand(0, Math.PI * 2),
					flipSpeed: rand(0.012, 0.026) * s,
					alpha: rand(0.74, 0.95)
				};
			}

			if (effect === 'new_year') {
				var isRibbon = Math.random() < 0.48;
				return {
					kind: isRibbon ? 'ribbon' : 'confetti',
					x: rand(0, w),
					y: randomY ? rand(0, h) : rand(-40, -14),
					w: isRibbon ? rand(4.5, 7) : rand(6, 10),
					h: isRibbon ? rand(16, 26) : rand(4, 7),
					r: 4,
					color: pick(CONFETTI_COLORS),
					speedY: rand(0.48, 0.96) * s,
					drift: rand(-0.14, 0.14) * s,
					swayAmp: rand(0.24, 0.56),
					swaySpeed: rand(0.012, 0.024) * s,
					phase: rand(0, Math.PI * 2),
					rot: rand(0, Math.PI * 2),
					rotSpeed: rand(-0.032, 0.032) * s,
					flipPhase: rand(0, Math.PI * 2),
					flipSpeed: rand(0.03, 0.065) * s,
					alpha: rand(0.78, 0.96)
				};
			}

			// mid_autumn: Osmanthus blossoms (桂花)
			var osmR = rand(4.0, 7.2);
			return {
				kind: 'osmanthus',
				x: rand(0, w),
				y: randomY ? rand(0, h) : rand(-30, -10),
				r: osmR,
				color: pick(OSMANTHUS_COLORS),
				speedY: rand(0.26, 0.58) * s,
				drift: rand(-0.11, 0.11) * s,
				swayAmp: rand(0.2, 0.46),
				swaySpeed: rand(0.008, 0.018) * s,
				phase: rand(0, Math.PI * 2),
				rot: rand(0, Math.PI * 2),
				rotSpeed: rand(-0.014, 0.014) * s,
				flipPhase: rand(0, Math.PI * 2),
				flipSpeed: rand(0.01, 0.022) * s,
				alpha: rand(0.68, 0.95)
			};
		}

		function drawSnowDot(ctx, p) {
			ctx.beginPath();
			ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
			ctx.fillStyle = 'rgba(255, 255, 255, ' + p.alpha.toFixed(3) + ')';
			ctx.fill();
		}

		function drawSnowStar(ctx, p) {
			ctx.save();
			ctx.translate(p.x, p.y);
			ctx.rotate(p.rot);
			ctx.strokeStyle = 'rgba(255, 255, 255, ' + p.alpha.toFixed(3) + ')';
			ctx.lineWidth = 1.1;
			ctx.lineCap = 'round';
			for (var k = 0; k < 3; k++) {
				var angle = (k * Math.PI) / 3;
				var dx = Math.cos(angle) * p.r;
				var dy = Math.sin(angle) * p.r;
				ctx.beginPath();
				ctx.moveTo(-dx, -dy);
				ctx.lineTo(dx, dy);
				ctx.stroke();
			}
			ctx.restore();
		}

		function drawRedEnvelope(ctx, p) {
			var scaleX = 0.35 + Math.abs(Math.cos(p.flipPhase)) * 0.65;
			ctx.save();
			ctx.translate(p.x, p.y);
			ctx.rotate(p.rot);
			ctx.scale(scaleX, 1);
			ctx.globalAlpha = p.alpha;

			var hw = p.w / 2;
			var hh = p.h / 2;
			var rad = 2.4;

			// Crimson envelope body
			ctx.beginPath();
			ctx.moveTo(-hw + rad, -hh);
			ctx.lineTo(hw - rad, -hh);
			ctx.quadraticCurveTo(hw, -hh, hw, -hh + rad);
			ctx.lineTo(hw, hh - rad);
			ctx.quadraticCurveTo(hw, hh, hw - rad, hh);
			ctx.lineTo(-hw + rad, hh);
			ctx.quadraticCurveTo(-hw, hh, -hw, hh - rad);
			ctx.lineTo(-hw, -hh + rad);
			ctx.quadraticCurveTo(-hw, -hh, -hw + rad, -hh);
			ctx.closePath();
			ctx.fillStyle = '#DC2626';
			ctx.fill();

			// Subtle darker top flap
			ctx.beginPath();
			ctx.moveTo(-hw, -hh + 1);
			ctx.quadraticCurveTo(0, -hh + p.h * 0.34, hw, -hh + 1);
			ctx.strokeStyle = '#F5C451';
			ctx.lineWidth = 1.1;
			ctx.stroke();

			// Golden seal emblem
			ctx.beginPath();
			ctx.arc(0, -hh + p.h * 0.32, Math.max(2.1, p.w * 0.16), 0, Math.PI * 2);
			ctx.fillStyle = '#FCD34D';
			ctx.fill();

			ctx.restore();
		}

		function drawPlumBlossom(ctx, p) {
			var scaleY = 0.55 + Math.abs(Math.cos(p.flipPhase)) * 0.45;
			ctx.save();
			ctx.translate(p.x, p.y);
			ctx.rotate(p.rot);
			ctx.scale(1, scaleY);
			ctx.globalAlpha = p.alpha;
			ctx.fillStyle = p.color;

			var petalDist = p.r * 0.52;
			var petalR = p.r * 0.44;
			for (var i = 0; i < 5; i++) {
				var a = (i * Math.PI * 2) / 5;
				ctx.beginPath();
				ctx.arc(Math.cos(a) * petalDist, Math.sin(a) * petalDist, petalR, 0, Math.PI * 2);
				ctx.fill();
			}

			// Golden pistil center
			ctx.beginPath();
			ctx.arc(0, 0, p.r * 0.24, 0, Math.PI * 2);
			ctx.fillStyle = '#FBBF24';
			ctx.fill();

			ctx.restore();
		}

		function drawConfetti(ctx, p) {
			var scaleX = Math.cos(p.flipPhase);
			ctx.save();
			ctx.translate(p.x, p.y);
			ctx.rotate(p.rot);
			ctx.scale(scaleX === 0 ? 0.05 : scaleX, 1);
			ctx.globalAlpha = p.alpha;
			ctx.fillStyle = p.color;

			if (p.kind === 'ribbon') {
				// Graceful curved festive streamer ribbon
				ctx.beginPath();
				ctx.moveTo(-p.w * 0.5, -p.h * 0.5);
				ctx.bezierCurveTo(p.w * 0.9, -p.h * 0.15, -p.w * 0.9, p.h * 0.15, p.w * 0.5, p.h * 0.5);
				ctx.lineTo(-p.w * 0.2, p.h * 0.5);
				ctx.bezierCurveTo(-p.w * 1.1, p.h * 0.15, p.w * 0.6, -p.h * 0.15, -p.w * 0.85, -p.h * 0.5);
				ctx.closePath();
				ctx.fill();
			} else {
				ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
			}

			ctx.restore();
		}

		function drawOsmanthus(ctx, p) {
			var scaleY = 0.6 + Math.abs(Math.cos(p.flipPhase)) * 0.4;
			ctx.save();
			ctx.translate(p.x, p.y);
			ctx.rotate(p.rot);
			ctx.scale(1, scaleY);
			ctx.globalAlpha = p.alpha;
			ctx.fillStyle = p.color;

			// Iconic 4-petal cross-shaped Osmanthus flower
			var rx = p.r * 0.44;
			var ry = p.r * 0.28;
			var offset = p.r * 0.46;
			for (var i = 0; i < 4; i++) {
				ctx.save();
				ctx.rotate((i * Math.PI) / 2);
				ctx.beginPath();
				ctx.ellipse(offset, 0, rx, ry, 0, 0, Math.PI * 2);
				ctx.fill();
				ctx.restore();
			}

			// Warm amber center dot
			ctx.beginPath();
			ctx.arc(0, 0, p.r * 0.18, 0, Math.PI * 2);
			ctx.fillStyle = '#D97706';
			ctx.fill();

			ctx.restore();
		}

		function ensureCanvas() {
			if (state.canvas && document.body.contains(state.canvas)) {
				state.canvas.style.zIndex = String(state.config.zIndex || 9999);
				return true;
			}
			if (!document.body) {
				return false;
			}
			var existing = document.getElementById(CANVAS_ID);
			if (existing && existing.parentNode) {
				existing.parentNode.removeChild(existing);
			}
			var canvas = document.createElement('canvas');
			canvas.id = CANVAS_ID;
			canvas.setAttribute('aria-hidden', 'true');
			canvas.style.position = 'fixed';
			canvas.style.top = '0';
			canvas.style.left = '0';
			canvas.style.width = '100%';
			canvas.style.height = '100%';
			canvas.style.pointerEvents = 'none';
			canvas.style.zIndex = String(state.config.zIndex || 9999);
			document.body.appendChild(canvas);

			var ctx = canvas.getContext('2d');
			if (!ctx) {
				canvas.parentNode.removeChild(canvas);
				return false;
			}
			state.canvas = canvas;
			state.ctx = ctx;
			return true;
		}

		function syncParticleCount(resetAll) {
			var target = getTargetCount();
			if (resetAll || state.particles.length === 0) {
				state.particles = [];
				for (var i = 0; i < target; i++) {
					state.particles.push(createParticle(true));
				}
			} else if (state.particles.length > target) {
				state.particles.length = target;
			} else {
				while (state.particles.length < target) {
					state.particles.push(createParticle(true));
				}
			}
		}

		function resize() {
			if (!state.canvas || !state.ctx) {
				return;
			}
			var dpr = Math.min(window.devicePixelRatio || 1, 2);
			state.width = window.innerWidth || document.documentElement.clientWidth || 1200;
			state.height = window.innerHeight || document.documentElement.clientHeight || 800;
			state.canvas.width = Math.floor(state.width * dpr);
			state.canvas.height = Math.floor(state.height * dpr);
			state.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			syncParticleCount(false);
		}

		function tick(timestamp) {
			if (!state.running || !state.ctx) {
				return;
			}

			var dt = 1;
			if (state.lastTime > 0 && timestamp > state.lastTime) {
				dt = Math.min((timestamp - state.lastTime) / 16.6667, 2.5);
			}
			state.lastTime = timestamp || 0;

			// Sample FPS every 500ms for live telemetry
			state.fpsFrames++;
			if (!state.fpsLastSample) {
				state.fpsLastSample = timestamp || 0;
			} else if (timestamp - state.fpsLastSample >= 500) {
				state.fps = Math.round((state.fpsFrames * 1000) / (timestamp - state.fpsLastSample));
				state.fpsFrames = 0;
				state.fpsLastSample = timestamp;
			}

			var ctx = state.ctx;
			var width = state.width;
			var height = state.height;
			var speedScale = clamp(Number(state.config.speedScale) || 1, 0.25, 2.5);

			ctx.clearRect(0, 0, width, height);
			state.currentWind += (state.targetWind - state.currentWind) * Math.min(0.04 * dt, 1);

			for (var i = 0; i < state.particles.length; i++) {
				var p = state.particles[i];
				p.phase += p.swaySpeed * dt;
				p.y += p.speedY * dt;
				p.x += (Math.sin(p.phase) * p.swayAmp + p.drift + state.currentWind * speedScale * 0.85) * dt;

				if (p.rotSpeed) {
					p.rot += p.rotSpeed * dt;
				}
				if (p.flipSpeed) {
					p.flipPhase += p.flipSpeed * dt;
				}

				if (p.y > height + 36) {
					state.particles[i] = createParticle(false);
					continue;
				}
				if (p.x > width + 36) {
					p.x = -24;
				} else if (p.x < -36) {
					p.x = width + 24;
				}

				if (p.kind === 'snow_dot') {
					drawSnowDot(ctx, p);
				} else if (p.kind === 'snow_star') {
					drawSnowStar(ctx, p);
				} else if (p.kind === 'red_envelope') {
					drawRedEnvelope(ctx, p);
				} else if (p.kind === 'plum_blossom') {
					drawPlumBlossom(ctx, p);
				} else if (p.kind === 'osmanthus') {
					drawOsmanthus(ctx, p);
				} else {
					drawConfetti(ctx, p);
				}
			}

			state.rafId = window.requestAnimationFrame(tick);
		}

		function onMouseMove(e) {
			if (!state.config.followMouse || !state.width) {
				state.targetWind = 0;
				return;
			}
			var ratio = (e.clientX / state.width) * 2 - 1;
			state.targetWind = clamp(ratio * 0.72, -0.72, 0.72);
		}

		function onMouseLeave() {
			state.targetWind = 0;
		}

		function onResize() {
			clearTimeout(state.resizeTimer);
			state.resizeTimer = setTimeout(resize, 140);
		}

		function onVisibilityChange() {
			if (!state.running) {
				return;
			}
			if (document.hidden) {
				if (state.rafId !== null) {
					window.cancelAnimationFrame(state.rafId);
					state.rafId = null;
					state.lastTime = 0;
				}
			} else if (state.rafId === null) {
				state.lastTime = 0;
				state.rafId = window.requestAnimationFrame(tick);
			}
		}

		function bindListeners() {
			if (state.listenersBound) {
				return;
			}
			window.addEventListener('mousemove', onMouseMove, { passive: true });
			window.addEventListener('mouseleave', onMouseLeave, { passive: true });
			window.addEventListener('resize', onResize, { passive: true });
			document.addEventListener('visibilitychange', onVisibilityChange);
			state.listenersBound = true;
		}

		function unbindListeners() {
			if (!state.listenersBound) {
				return;
			}
			window.removeEventListener('mousemove', onMouseMove);
			window.removeEventListener('mouseleave', onMouseLeave);
			window.removeEventListener('resize', onResize);
			document.removeEventListener('visibilitychange', onVisibilityChange);
			state.listenersBound = false;
		}

		function mergeConfig(nextCfg) {
			if (!nextCfg || typeof nextCfg !== 'object') {
				return;
			}
			for (var key in nextCfg) {
				if (Object.prototype.hasOwnProperty.call(nextCfg, key)) {
					state.config[key] = nextCfg[key];
				}
			}
			if (VALID_EFFECTS.indexOf(state.config.effect) !== -1) {
				state.effect = state.config.effect;
			}
		}

		function stop() {
			state.running = false;
			if (state.rafId !== null) {
				window.cancelAnimationFrame(state.rafId);
				state.rafId = null;
			}
			state.lastTime = 0;
			state.fps = 0;
			state.particles = [];
			unbindListeners();
			if (state.canvas && state.canvas.parentNode) {
				state.canvas.parentNode.removeChild(state.canvas);
			}
			state.canvas = null;
			state.ctx = null;
		}

		function start(customCfg) {
			mergeConfig(customCfg);

			if (!state.config.ignoreReducedMotion && isReducedMotion()) {
				stop();
				return false;
			}

			if (!isWithinDateWindow(state.config)) {
				stop();
				return false;
			}

			if (VALID_EFFECTS.indexOf(state.effect) === -1) {
				stop();
				return false;
			}

			if (!ensureCanvas()) {
				return false;
			}

			bindListeners();
			state.running = true;
			state.lastTime = 0;
			state.fpsFrames = 0;
			state.fpsLastSample = 0;
			resize();
			syncParticleCount(true);

			if (state.rafId === null) {
				state.rafId = window.requestAnimationFrame(tick);
			}
			return true;
		}

		function setEffect(effectName) {
			if (!effectName || effectName === 'off' || effectName === 'none') {
				stop();
				return false;
			}
			if (VALID_EFFECTS.indexOf(effectName) === -1) {
				return false;
			}
			state.config.effect = effectName;
			state.effect = effectName;
			if (!state.running) {
				return start(state.config);
			}
			syncParticleCount(true);
			return true;
		}

		function updateConfig(partial) {
			var prevSpeed = state.config.speedScale;
			var prevMobile = state.config.forceMobileDensity;
			mergeConfig(partial);
			if (state.canvas && state.config.zIndex) {
				state.canvas.style.zIndex = String(state.config.zIndex);
			}
			if (!state.config.followMouse) {
				state.targetWind = 0;
			}
			if (state.running) {
				var needReset = prevSpeed !== state.config.speedScale;
				if (needReset || prevMobile !== state.config.forceMobileDensity) {
					syncParticleCount(needReset);
				} else {
					syncParticleCount(false);
				}
			}
		}

		function getStats() {
			return {
				running: state.running,
				effect: state.running ? state.effect : 'off',
				particleCount: state.particles.length,
				fps: state.fps,
				isMobileDensity: state.config.forceMobileDensity || (state.width > 0 && state.width < 768),
				reducedMotion: isReducedMotion(),
				speedScale: state.config.speedScale,
				followMouse: !!state.config.followMouse
			};
		}

		return {
			start: start,
			stop: stop,
			setEffect: setEffect,
			updateConfig: updateConfig,
			getStats: getStats,
			VALID_EFFECTS: VALID_EFFECTS.slice()
		};
	}

	var engine = createEngine();
	global.SeasonalTaiwanEffects = engine;
	global.WPWSeasonalEffects = engine;

	// Auto-initialize when loaded by WordPress plugin config
	function autoBoot() {
		var cfg = global.seasonalTaiwanEffectsConfig || global.wpwSeasonalEffectsConfig;
		if (cfg && cfg.autoStart !== false) {
			engine.start(cfg);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', autoBoot);
	} else {
		autoBoot();
	}
})(window);
