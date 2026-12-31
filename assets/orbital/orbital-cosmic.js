/**
 * Orbital Operations Center — Cosmic Nebula Backdrop, Starlight & Lightweight Comets
 * Mounts dual HD cosmic nebula layers (Dark & Light crossfade) with subtle
 * damped parallax + live twinkling starlight + zero-GC pooled comets & dust sparks.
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
  var lastFrameTime = startTime;

  /* Adaptive perf guard: skips alternate frames on low-end GPUs */
  var slowFrameStreak = 0;
  var throttleHalf = false;
  var frameToggle = false;

  /* Fixed-size object pools (zero GC allocation during animation) */
  var MAX_COMETS = 3;
  var MAX_SPARKS = 36;
  var comets = [];
  var sparks = [];
  var sparkCursor = 0;
  var nextCometAt = 0;

  var COMET_TINTS_DARK = [
    [152, 226, 255], /* Ice Cyan */
    [255, 166, 130], /* Orbital Coral Gold */
    [214, 186, 255]  /* Nebula Violet */
  ];
  var COMET_TINTS_LIGHT = [
    [46, 118, 218],  /* Atmospheric Cobalt */
    [224, 92, 54],   /* Solar Coral */
    [124, 92, 224]   /* Prism Indigo */
  ];

  function initPools() {
    comets = [];
    for (var i = 0; i < MAX_COMETS; i++) {
      comets.push({
        active: false,
        x: 0,
        y: 0,
        vx: 0,
        vy: 0,
        len: 120,
        size: 1.8,
        age: 0,
        life: 1.4,
        tintIdx: 0,
        sparkTimer: 0
      });
    }
    sparks = [];
    for (var j = 0; j < MAX_SPARKS; j++) {
      sparks.push({
        active: false,
        x: 0,
        y: 0,
        vx: 0,
        vy: 0,
        r: 1,
        age: 0,
        life: 0.6,
        tintIdx: 0
      });
    }
  }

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

  function emitSpark(x, y, vx, vy, tintIdx) {
    var sp = sparks[sparkCursor];
    sparkCursor = (sparkCursor + 1) % MAX_SPARKS;
    sp.active = true;
    sp.x = x + (Math.random() - 0.5) * 3;
    sp.y = y + (Math.random() - 0.5) * 3;
    sp.vx = vx * 0.08 + (Math.random() - 0.5) * 18;
    sp.vy = vy * 0.08 + (Math.random() - 0.5) * 18;
    sp.r = 0.65 + Math.random() * 0.95;
    sp.age = 0;
    sp.life = 0.42 + Math.random() * 0.48;
    sp.tintIdx = tintIdx;
  }

  function spawnComet() {
    if (!width || !height || isReducedMotion) return false;
    var activeCount = 0;
    var slot = null;
    var cap = width < 768 ? 1 : 2;
    for (var i = 0; i < MAX_COMETS; i++) {
      if (comets[i].active) {
        activeCount++;
      } else if (!slot) {
        slot = comets[i];
      }
    }
    if (!slot || activeCount >= cap) return false;

    /* Diagonal sweep across sky: 70% top-left -> bottom-right, 30% top-right -> bottom-left */
    var leftToRight = Math.random() < 0.7;
    var angleDeg = leftToRight
      ? (18 + Math.random() * 18)
      : (144 + Math.random() * 18);
    var rad = angleDeg * Math.PI / 180;
    var speed = 420 + Math.random() * 280; /* px/sec */

    slot.active = true;
    slot.x = leftToRight
      ? (-40 + Math.random() * width * 0.62)
      : (width * 0.38 + Math.random() * (width * 0.66));
    slot.y = -20 + Math.random() * (height * 0.42);
    slot.vx = Math.cos(rad) * speed;
    slot.vy = Math.sin(rad) * speed;
    slot.len = 95 + Math.random() * 95;
    slot.size = 1.45 + Math.random() * 0.85;
    slot.age = 0;
    slot.life = 1.05 + Math.random() * 0.75;
    slot.tintIdx = Math.floor(Math.random() * 3);
    slot.sparkTimer = 0;
    return true;
  }

  function scheduleNextComet(now, initial) {
    var delay = initial
      ? (1100 + Math.random() * 900)
      : (2600 + Math.random() * 3600);
    nextCometAt = now + delay;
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
      drawFrame(performance.now(), 0);
    }
  }

  function drawCometsAndSparks(dt, now, light) {
    var tints = light ? COMET_TINTS_LIGHT : COMET_TINTS_DARK;
    var i, c, sp, rgb;

    if (!isReducedMotion && now >= nextCometAt) {
      spawnComet();
      scheduleNextComet(now, false);
    }

    /* Update & draw shedding comet dust sparks */
    for (i = 0; i < MAX_SPARKS; i++) {
      sp = sparks[i];
      if (!sp.active) continue;
      sp.age += dt;
      if (sp.age >= sp.life) {
        sp.active = false;
        continue;
      }
      sp.x += sp.vx * dt;
      sp.y += sp.vy * dt;
      var spProg = sp.age / sp.life;
      var spAlpha = (1 - spProg) * (1 - spProg) * (light ? 0.55 : 0.78);
      rgb = tints[sp.tintIdx];
      ctx.fillStyle = 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',' + spAlpha.toFixed(3) + ')';
      ctx.beginPath();
      ctx.arc(sp.x, sp.y, sp.r * (1 - spProg * 0.45), 0, Math.PI * 2);
      ctx.fill();
    }

    /* Update & draw active comets (zero shadowBlur, linear-gradient tails) */
    for (i = 0; i < MAX_COMETS; i++) {
      c = comets[i];
      if (!c.active) continue;

      c.age += dt;
      if (c.age >= c.life || c.x < -260 || c.x > width + 260 || c.y > height + 260) {
        c.active = false;
        continue;
      }

      c.x += c.vx * dt;
      c.y += c.vy * dt;

      /* Smooth fade-in (first 16%) and fade-out (last 35%) */
      var t = c.age / c.life;
      var envelope = t < 0.16
        ? (t / 0.16)
        : (t > 0.65 ? Math.max(0, (1 - t) / 0.35) : 1);

      /* Emit gentle micro-sparks along the wake */
      c.sparkTimer += dt;
      if (c.sparkTimer >= 0.042 && envelope > 0.25) {
        c.sparkTimer = 0;
        emitSpark(c.x, c.y, -c.vx, -c.vy, c.tintIdx);
      }

      var speedMag = Math.hypot(c.vx, c.vy) || 1;
      var ux = c.vx / speedMag;
      var uy = c.vy / speedMag;
      var tailLen = c.len * (0.45 + 0.55 * envelope);
      var tailX = c.x - ux * tailLen;
      var tailY = c.y - uy * tailLen;

      rgb = tints[c.tintIdx];
      var masterAlpha = envelope * (light ? 0.68 : 0.92);

      /* 1. Soft atmospheric outer trail (cheap glow substitute, zero shadowBlur) */
      var glowGrad = ctx.createLinearGradient(c.x, c.y, tailX, tailY);
      glowGrad.addColorStop(0, 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',' + (masterAlpha * 0.28).toFixed(3) + ')');
      glowGrad.addColorStop(0.45, 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',' + (masterAlpha * 0.09).toFixed(3) + ')');
      glowGrad.addColorStop(1, 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',0)');
      ctx.strokeStyle = glowGrad;
      ctx.lineWidth = c.size * 3.1;
      ctx.lineCap = 'round';
      ctx.beginPath();
      ctx.moveTo(c.x, c.y);
      ctx.lineTo(tailX, tailY);
      ctx.stroke();

      /* 2. Crisp core tail */
      var coreGrad = ctx.createLinearGradient(c.x, c.y, tailX, tailY);
      coreGrad.addColorStop(0, light
        ? 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',' + masterAlpha.toFixed(3) + ')'
        : 'rgba(255,255,255,' + masterAlpha.toFixed(3) + ')');
      coreGrad.addColorStop(0.28, 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',' + (masterAlpha * 0.68).toFixed(3) + ')');
      coreGrad.addColorStop(1, 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',0)');
      ctx.strokeStyle = coreGrad;
      ctx.lineWidth = c.size;
      ctx.beginPath();
      ctx.moveTo(c.x, c.y);
      ctx.lineTo(tailX, tailY);
      ctx.stroke();

      /* 3. Comet coma halo + bright nucleus */
      ctx.fillStyle = 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',' + (masterAlpha * 0.30).toFixed(3) + ')';
      ctx.beginPath();
      ctx.arc(c.x, c.y, c.size * 3.4, 0, Math.PI * 2);
      ctx.fill();

      ctx.fillStyle = light
        ? 'rgba(255,255,255,' + (masterAlpha * 0.95).toFixed(3) + ')'
        : 'rgba(255,255,255,' + masterAlpha.toFixed(3) + ')';
      ctx.beginPath();
      ctx.arc(c.x, c.y, c.size * 0.95, 0, Math.PI * 2);
      ctx.fill();
    }
  }

  function drawFrame(now, dt) {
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

    /* Lightweight pooled comets & tail dust sparks */
    if (!isReducedMotion && dt > 0) {
      drawCometsAndSparks(dt, now, light);
    }
  }

  function loop(now) {
    if (!isEnabled || isReducedMotion || document.hidden) {
      rafId = null;
      return;
    }

    if (throttleHalf) {
      frameToggle = !frameToggle;
      if (frameToggle) {
        rafId = window.requestAnimationFrame(loop);
        return;
      }
    }

    var rawDt = (now - lastFrameTime) / 1000;
    lastFrameTime = now;
    var dt = Math.min(Math.max(rawDt, 0.001), 0.05);

    var t0 = performance.now();
    drawFrame(now, dt);
    var frameCost = performance.now() - t0;

    if (frameCost > 12) {
      slowFrameStreak++;
      if (slowFrameStreak >= 10) throttleHalf = true;
    } else if (slowFrameStreak > 0) {
      slowFrameStreak--;
    }

    rafId = window.requestAnimationFrame(loop);
  }

  function startLoop() {
    if (!isEnabled) return;
    if (isReducedMotion) {
      drawFrame(performance.now(), 0);
      return;
    }
    if (!rafId && !document.hidden) {
      lastFrameTime = performance.now();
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

    initPools();
    scheduleNextComet(performance.now(), true);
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
        drawFrame(performance.now(), 0);
      }
    });
  }

  window.OrbitalCosmic = {
    isEnabled: function () { return isEnabled; },
    set: function (enabled) { applyEnabledState(enabled, true); },
    toggle: function () { applyEnabledState(!isEnabled, true); },
    spawnComet: function () { return spawnComet(); }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount);
  } else {
    mount();
  }
})();
