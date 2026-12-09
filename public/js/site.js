/* SoleXpro website: theme switch, scroll reveals, counters, the hero's live demo and small touches. No libraries. */
(function () {
  'use strict';
  var root = document.documentElement;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  root.classList.add('js');

  /* ---- light / dark ---- */
  function setTheme(t) {
    root.setAttribute('data-theme', t);
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', t === 'light' ? '#FAFAFA' : '#08080A');
    document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
      b.setAttribute('aria-label', t === 'light' ? 'Switch to dark theme' : 'Switch to light theme');
      b.innerHTML = b.innerHTML; // restart the icon animation
    });
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-theme-toggle]');
    if (!btn) return;
    var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
    try { localStorage.setItem('sx-theme', next); } catch (err) {}
    if (!document.startViewTransition || reduce) { setTheme(next); return; }
    var r = btn.getBoundingClientRect(), x = r.left + r.width / 2, y = r.top + r.height / 2;
    var end = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
    var t = document.startViewTransition(function () { setTheme(next); });
    t.ready.then(function () {
      root.animate({ clipPath: ['circle(0 at ' + x + 'px ' + y + 'px)', 'circle(' + end + 'px at ' + x + 'px ' + y + 'px)'] },
        { duration: 650, easing: 'cubic-bezier(.2,.7,.2,1)', pseudoElement: '::view-transition-new(root)' });
    });
  });
  window.matchMedia('(prefers-color-scheme: light)').addEventListener('change', function (m) {
    var saved = null; try { saved = localStorage.getItem('sx-theme'); } catch (err) {}
    if (!saved) setTheme(m.matches ? 'light' : 'dark');
  });

  /* ---- top bar and mobile menu ---- */
  var bar = document.querySelector('.top-bar');
  function onScroll() { if (bar) bar.classList.toggle('scrolled', scrollY > 8); }
  addEventListener('scroll', onScroll, { passive: true }); onScroll();
  document.addEventListener('click', function (e) {
    var m = e.target.closest('.menu-toggle');
    if (m) { var top = document.getElementById('top'); top.classList.toggle('open'); m.setAttribute('aria-expanded', top.classList.contains('open')); }
  });

  /* ---- reveal on scroll, counters ---- */
  function countUp(el) {
    var to = parseInt(el.getAttribute('data-count'), 10);
    if (isNaN(to)) return;
    if (reduce || to === 0) { el.textContent = to.toLocaleString(); return; }
    var start = null, dur = 1400;
    function step(ts) {
      if (!start) start = ts;
      var p = Math.min(1, (ts - start) / dur), eased = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(to * eased).toLocaleString();
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  var watched = document.querySelectorAll('.reveal, .flow, .numbers, [data-count]');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        en.target.classList.add('in');
        if (en.target.hasAttribute('data-count')) countUp(en.target);
        io.unobserve(en.target);
      });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
    watched.forEach(function (el) { io.observe(el); });
  } else {
    watched.forEach(function (el) { el.classList.add('in'); if (el.hasAttribute('data-count')) countUp(el); });
  }

  /* ---- a soft light that follows the cursor (hero and feature cards) ---- */
  document.querySelectorAll('.feature').forEach(function (card) {
    card.addEventListener('pointermove', function (e) {
      var r = card.getBoundingClientRect();
      card.style.setProperty('--x', (e.clientX - r.left) + 'px');
      card.style.setProperty('--y', (e.clientY - r.top) + 'px');
    });
  });
  var hero = document.querySelector('.hero'), light = document.querySelector('.hero .bg-light');
  if (hero && light && !reduce) {
    hero.addEventListener('pointermove', function (e) {
      var r = hero.getBoundingClientRect();
      light.style.setProperty('--mx', ((e.clientX - r.left) / r.width * 100) + '%');
      light.style.setProperty('--my', ((e.clientY - r.top) / r.height * 100) + '%');
    });
  }

  /* ---- the headline's changing word ---- */
  document.querySelectorAll('.rotator').forEach(function (rot) {
    var items = rot.querySelectorAll('span'), i = 0;
    if (items.length < 2 || reduce) return;
    setInterval(function () {
      items[i].classList.remove('on'); items[i].classList.add('out');
      var prev = items[i]; setTimeout(function () { prev.classList.remove('out'); }, 600);
      i = (i + 1) % items.length; items[i].classList.add('on');
    }, 2600);
  });

  /* ---- the hero demo: SoleXpro hears the preacher, finds the verse, cues it, puts it live ---- */
  var demo = document.getElementById('demo');
  if (demo) {
    var said = demo.querySelector('.said'), screen = demo.querySelector('.demo-screen');
    var slides = demo.querySelectorAll('.slide'), chips = demo.querySelectorAll('.chip');
    var scenes = JSON.parse(demo.getAttribute('data-scenes') || '[]'), n = 0, timers = [];
    function later(fn, ms) { timers.push(setTimeout(fn, ms)); }
    function chip(k) { chips.forEach(function (c, j) { c.classList.toggle('on', j <= k && k >= 0); }); }
    function show(k) { slides.forEach(function (s, j) { s.classList.toggle('on', j === k); }); }
    function esc(s) { return s.replace(/[&<>]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]; }); }
    function play() {
      var sc = scenes[n % scenes.length]; n++;
      var text = sc.said, hit = sc.hit, i = 0;
      chip(-1); screen.classList.remove('live');
      if (reduce) { said.innerHTML = esc(text); show(sc.slide); chip(2); screen.classList.add('live'); return; }
      (function type() {
        i++;
        var shown = text.slice(0, i), at = shown.indexOf(hit);
        said.innerHTML = at >= 0 ? esc(shown.slice(0, at)) + '<mark>' + esc(hit) + '</mark>' + esc(shown.slice(at + hit.length)) : esc(shown);
        if (i < text.length) { later(type, 34); return; }
        later(function () { chip(0); }, 250);
        later(function () { chip(1); show(sc.slide); }, 1000);
        later(function () { chip(2); screen.classList.add('live'); }, 2000);
        later(play, 5200);
      })();
    }
    // Start when the demo is on screen.
    if ('IntersectionObserver' in window) {
      var started = false;
      new IntersectionObserver(function (en, obs) { if (en[0].isIntersecting && !started) { started = true; play(); obs.disconnect(); } }).observe(demo);
    } else { play(); }
  }

  /* ---- SOLEDAYO X teaser: a countdown that really counts ---- */
  document.querySelectorAll('[data-countdown]').forEach(function (el) {
    var total = parseInt(el.getAttribute('data-countdown'), 10) || 1500, left = total;
    var time = el.querySelector('.time'), barEl = el.querySelector('.bar');
    function draw() {
      var m = Math.floor(left / 60), s = left % 60;
      time.textContent = m + ':' + (s < 10 ? '0' : '') + s;
      if (barEl) barEl.style.setProperty('--p', (left / total * 100) + '%');
    }
    draw();
    if (!reduce) setInterval(function () { left = left > 0 ? left - 1 : total; draw(); }, 1000);
  });
})();
