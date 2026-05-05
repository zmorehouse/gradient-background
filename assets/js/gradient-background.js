/**
 * Simple Pixels Gradient Background — one viewport-fixed WebGL layer on body.
 * Replaces per-section canvases so the gradient is continuous site-wide.
 * Config: window.spgbGradient (wp_localize_script).
 */
import * as THREE from 'https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js';

function prefersReducedMotion() {
	return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function makeClipTriangle() {
	var g = new THREE.BufferGeometry();
	g.setAttribute('position', new THREE.BufferAttribute(new Float32Array([-1, -1, 3, -1, -1, 3]), 2));
	return g;
}

/** Read numeric option (WP localize used to stringify numbers; filters may too). */
function readNum(v, fallback) {
	var n = typeof v === 'number' ? v : parseFloat(v);
	return Number.isFinite(n) ? n : fallback;
}

function getViewportSize() {
	if (window.visualViewport) {
		return {
			w: Math.max(1, Math.floor(window.visualViewport.width)),
			h: Math.max(1, Math.floor(window.visualViewport.height)),
		};
	}
	return {
		w: Math.max(1, Math.floor(window.innerWidth)),
		h: Math.max(1, Math.floor(window.innerHeight)),
	};
}

function createGpu(canvas, cfg) {
	if (!cfg || !cfg.vert || !cfg.frag) {
		return null;
	}

	var timeMul = readNum(cfg.timeMultiplier, 0.2);
	var scale = readNum(cfg.scale, 1);
	var distIters = readNum(cfg.distortionIterations, 5);
	var distInt = readNum(cfg.distortionIntensity, 0.3);
	var palette = cfg.palette && cfg.palette.length === 4 ? cfg.palette : null;
	if (!palette) {
		return null;
	}

	var reduced = prefersReducedMotion();
	if (reduced) {
		timeMul *= 0.35;
		distInt *= 0.6;
	}

	var geo = makeClipTriangle();
	var uniforms = {
		uTime: { value: 0 },
		uColor0: { value: new THREE.Vector3().fromArray(palette[0]) },
		uColor1: { value: new THREE.Vector3().fromArray(palette[1]) },
		uColor2: { value: new THREE.Vector3().fromArray(palette[2]) },
		uColor3: { value: new THREE.Vector3().fromArray(palette[3]) },
		uUvScale: { value: scale },
		uUvDistortionIterations: { value: distIters },
		uUvDistortionIntensity: { value: distInt },
	};

	var mat = new THREE.RawShaderMaterial({
		uniforms: uniforms,
		vertexShader: cfg.vert,
		fragmentShader: cfg.frag,
		depthTest: false,
		depthWrite: false,
	});

	var mesh = new THREE.Mesh(geo, mat);
	mesh.frustumCulled = false;
	var scene = new THREE.Scene();
	scene.add(mesh);

	var camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0.1, 10);
	camera.position.z = 1;

	var renderer = new THREE.WebGLRenderer({
		canvas: canvas,
		alpha: false,
		antialias: false,
		powerPreference: 'high-performance',
	});
	renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));

	var clock = new THREE.Clock();
	clock.start();
	var raf = 0;
	var running = true;

	function resize() {
		var s = getViewportSize();
		renderer.setSize(s.w, s.h, false);
	}

	function onWinResize() {
		resize();
	}

	window.addEventListener('resize', onWinResize);
	window.addEventListener('orientationchange', onWinResize);
	if (window.visualViewport) {
		window.visualViewport.addEventListener('resize', onWinResize);
	}

	function tick() {
		if (!running) {
			return;
		}
		raf = requestAnimationFrame(tick);
		uniforms.uTime.value = clock.getElapsedTime() * timeMul;
		renderer.render(scene, camera);
	}

	resize();
	tick();

	return {
		destroy: function () {
			running = false;
			window.removeEventListener('resize', onWinResize);
			window.removeEventListener('orientationchange', onWinResize);
			if (window.visualViewport) {
				window.visualViewport.removeEventListener('resize', onWinResize);
			}
			cancelAnimationFrame(raf);
			geo.dispose();
			mat.dispose();
			renderer.dispose();
		},
	};
}

function paintStatic(canvas) {
	var s = getViewportSize();
	var ctx = canvas.getContext('2d');
	if (!ctx) {
		return;
	}
	canvas.width = s.w;
	canvas.height = s.h;
	ctx.fillStyle = '#1a1a1a';
	ctx.fillRect(0, 0, s.w, s.h);
}

function createStaticRunner(canvas) {
	function onWinResize() {
		paintStatic(canvas);
	}
	paintStatic(canvas);
	window.addEventListener('resize', onWinResize);
	window.addEventListener('orientationchange', onWinResize);
	if (window.visualViewport) {
		window.visualViewport.addEventListener('resize', onWinResize);
	}
	return {
		destroy: function () {
			window.removeEventListener('resize', onWinResize);
			window.removeEventListener('orientationchange', onWinResize);
			if (window.visualViewport) {
				window.visualViewport.removeEventListener('resize', onWinResize);
			}
		},
	};
}

function createRunner(canvas) {
	var cfg = typeof window.spgbGradient !== 'undefined' ? window.spgbGradient : null;
	var gpu = createGpu(canvas, cfg);
	if (gpu) {
		return gpu;
	}
	return createStaticRunner(canvas);
}

function tryAttachAll() {
	if (!document.body) {
		return;
	}
	if (document.body.querySelector('.spgb-canvas--viewport')) {
		return;
	}
	var canvas = document.createElement('canvas');
	canvas.className = 'spgb-canvas spgb-canvas--viewport';
	canvas.setAttribute('aria-hidden', 'true');
	document.body.insertBefore(canvas, document.body.firstChild);
	createRunner(canvas);
}

var bootScheduled = false;
function scheduleBoot() {
	if (bootScheduled) {
		return;
	}
	bootScheduled = true;
	requestAnimationFrame(function () {
		bootScheduled = false;
		tryAttachAll();
	});
}

function startDomWatch() {
	if (typeof MutationObserver === 'undefined') {
		return;
	}
	var t = 0;
	var obs = new MutationObserver(function () {
		if (document.body && !document.body.querySelector('.spgb-canvas--viewport')) {
			clearTimeout(t);
			t = setTimeout(scheduleBoot, 120);
		}
	});
	obs.observe(document.documentElement, { childList: true, subtree: true });
}

function boot() {
	tryAttachAll();
	scheduleBoot();
	startDomWatch();
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', boot);
} else {
	boot();
}
window.addEventListener('load', scheduleBoot);
