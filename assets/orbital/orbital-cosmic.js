/**
 * Orbital Operations Center — Cosmic Nebula Backdrop & Live Starlight Engine
 * Mounts dual HD cosmic nebula layers (Dark & Light crossfade) with subtle
 * damped parallax + live twinkling micro-starlight Canvas 2D overlay.
 */
(function () {
  'use strict';

  var STORAGE_KEY = 'orb_cosmic';
  var layerEl = null;
  var bgDarkEl = null;
  var bgLightEl = null;
  var canvas = null;
  var ctx = null;
  var rafId = null;
  var width = 0;
  var height = 0;
  var dpr = 1;
  var stars = [];
  var isEnabled = true;
  var isReducedMotion = false;
  var mouseX = 0;
  var mouseY = 0;
  var smoothX = 0;
  var smoothY = 0;
  var startTime = performance.now();

  function getSavedEnabled() {
    try {
      return localStorage.getItem(STORAGE_KEY) !== 'off';
    } catch (e) {
      return true;
    }
  }

  function isLightTheme() {
    return document.documentElement.getAttribute('data-orb-theme') === 'light';
  }

  function buildStars(count) {
    var paletteDark = [
      [255, 255, 255],
      [196, 232, 255],
      [255, 214, 200],
      [226, 208, 255]
    ];
    var paletteLight = [
      [255, 255, 255],
      [130, 175, 235],
      [224, 115, 92],
      [158, 128, 215]
    ];
    stars = [];
    for (var i = 0; i < count; i++) {
      var depth = 0.3 + Math.random() * 0.7;
      var colorIdx = i % 7 === 0 ? 2 : (i % 4 === 0 ? 1 : (i % 5 === 0 ? 3 : 0));
      stars.push({
        x: Math.random(),
        y: Math.random(),
        r: (0.5 + Math.random() * 1.25) * depth,
        depth: depth,
        vx: (0.000006 + Math.random() * 0.000012) * depth,
        vy: (-0.000003 - Math.random() * 0.000007) * depth,
        phase: Math.random() * Math.PI * 2,
        speed: 0.6 + Math.random() * 1.2,
        baseAlpha: 0.22 + Math.random() * 0.52,
        darkRgb: paletteDark[colorIdx],
        lightRgb: paletteLight[colorIdx]
      });
    }
  }

  function resize() {
    if (!canvas) return;
    width = window.innerWidth || 1280;
    height = window.innerHeight || 800;
    dpr = Math.min(window.devicePixelRatio || 1, 1.5);
    canvas.width = Math.floor(width * dpr);
    canvas.height = Math.floor(height * dpr);
    canvas.style.width = width + 'px';
    canvas.style.height = height + 'px';
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    var targetCount = width < 768 ? 50 : 95;
    if (stars.length !== targetCount) {
      buildStars(targetCount);
    }
    if (isReducedMotion) {
      drawFrame(performance.now());
    }
  }

  function drawFrame(now) {
    if (!ctx || !isEnabled) return;
    var elapsed = now - startTime;
    var light = isLightTheme();

    smoothX += (mouseX - smoothX) * 0.045;
    smoothY += (mouseY - smoothY) * 0.045;

    /* Subtle parallax shift on HD cosmic artwork */
    if (!isReducedMotion) {
      var bgTransform = 'translate3d(' + (smoothX * 0.65).toFixed(2) + 'px,' + (smoothY * 0.65).toFixed(2) + 'px,0) scale(1.045)';
      if (bgDarkEl) bgDarkEl.style.transform = bgTransform;
      if (bgLightEl) bgLightEl.style.transform = bgTransform;
    }

    ctx.clearRect(0, 0, width, height);

    /* Twinkling micro-starlight & stardust overlay */
    for (var i = 0; i < stars.length; i++) {
      var s = stars[i];
      if (!isReducedMotion) {
        s.x += s.vx;
        s.y += s.vy;
        if (s.x > 1.02) s.x = -0.02;
        if (s.x < -0.02) s.x = 1.02;
        if (s.y > 1.02) s.y = -0.02;
        if (s.y < -0.02) s.y = 1.02;
      }

      var px = s.x * width + smoothX * 1.1 * s.depth;
      var py = s.y * height + smoothY * 1.1 * s.depth;
      var twinkle = 0.45 + 0.55 * Math.sin(elapsed * 0.0016 * s.speed + s.phase);
      var alpha = s.baseAlpha * twinkle * (light ? 0.52 : 0.90);
      var rgb = light ? s.lightRgb : s.darkRgb;

      ctx.fillStyle = 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',' + alpha.toFixed(3) + ')';
      ctx.beginPath();
      ctx.arc(px, py, s.r, 0, Math.PI * 2);
      ctx.fill();

      /* Soft micro-halo on brightest stars */
      if (s.r > 1.35 && twinkle > 0.78) {
        ctx.fillStyle = 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',' + (alpha * 0.22).toFixed(3) + ')';
        ctx.beginPath();
        ctx.arc(px, py, s.r * 3.2, 0, Math.PI * 2);
        ctx.fill();
      }
    }
  }

  function loop(now) {
    if (!isEnabled || isReducedMotion || document.hidden) {
      rafId = null;
      return;
    }
    drawFrame(now);
    rafId = window.requestAnimationFrame(loop);
  }

  function startLoop() {
    if (!isEnabled) return;
    if (isReducedMotion) {
      drawFrame(performance.now());
      return;
    }
    if (!rafId && !document.hidden) {
      rafId = window.requestAnimationFrame(loop);
    }
  }

  function stopLoop() {
    if (rafId) {
      window.cancelAnimationFrame(rafId);
      rafId = null;
    }
  }

  function applyEnabledState(enabled, persist) {
    isEnabled = !!enabled;
    document.documentElement.setAttribute('data-orb-cosmic', isEnabled ? 'on' : 'off');
    if (persist) {
      try { localStorage.setItem(STORAGE_KEY, isEnabled ? 'on' : 'off'); } catch (e) {}
    }
    if (layerEl) {
      layerEl.style.display = isEnabled ? '' : 'none';
    }
    if (isEnabled) {
      startLoop();
    } else {
      stopLoop();
    }
  }

  function mount() {
    if (document.getElementById('orb-cosmic-layer')) return;

    layerEl = document.createElement('div');
    layerEl.id = 'orb-cosmic-layer';
    layerEl.className = 'orb-cosmic-layer';
    layerEl.setAttribute('aria-hidden', 'true');

    bgDarkEl = document.createElement('div');
    bgDarkEl.className = 'orb-cosmic-bg orb-cosmic-bg--dark';

    bgLightEl = document.createElement('div');
    bgLightEl.className = 'orb-cosmic-bg orb-cosmic-bg--light';

    var scrim = document.createElement('div');
    scrim.className = 'orb-cosmic-scrim';

    canvas = document.createElement('canvas');
    canvas.id = 'orb-cosmic-canvas';
    canvas.className = 'orb-cosmic-canvas';

    layerEl.appendChild(bgDarkEl);
    layerEl.appendChild(bgLightEl);
    layerEl.appendChild(scrim);
    layerEl.appendChild(canvas);
    document.body.insertBefore(layerEl, document.body.firstChild);

    ctx = canvas.getContext('2d');
    isReducedMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    isEnabled = getSavedEnabled();

    resize();
    applyEnabledState(isEnabled, false);

    window.addEventListener('resize', resize, { passive: true });

    window.addEventListener('mousemove', function (e) {
      if (!isEnabled || isReducedMotion) return;
      var nx = (e.clientX / (width || 1) - 0.5) * 2;
      var ny = (e.clientY / (height || 1) - 0.5) * 2;
      mouseX = -nx * 11;
      mouseY = -ny * 8;
    }, { passive: true });

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) {
        stopLoop();
      } else if (isEnabled) {
        startLoop();
      }
    });

    window.addEventListener('orb:themechange', function () {
      if (isEnabled) {
        drawFrame(performance.now());
      }
    });
  }

  window.OrbitalCosmic = {
    isEnabled: function () { return isEnabled; },
    set: function (enabled) { applyEnabledState(enabled, true); },
    toggle: function () { applyEnabledState(!isEnabled, true); }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount);
  } else {
    mount();
  }
})();
