/* UBMA Smart Rooms — LION motion engine. Purely visual: never replaces links, forms or app handlers. */
(() => {
  'use strict';
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fine = matchMedia('(hover:hover) and (pointer:fine)').matches;
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const ready = (fn) => document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn);

  ready(() => {
    if (reduce) return;

    /* Aurora + cursor light */
    const aur = document.createElement('div');
    aur.className = 'lion-aurora';
    aur.innerHTML = '<i></i><i></i><i></i>' + (fine ? '<div class="lion-glow"></div>' : '');
    document.body.prepend(aur);
    const glow = aur.querySelector('.lion-glow');
    let gx = innerWidth / 2, gy = innerHeight / 2, tx = gx, ty = gy, gOn = false;
    if (glow) {
      addEventListener('pointermove', (e) => { tx = e.clientX; ty = e.clientY; glow.style.opacity = 1; gOn = true; }, { passive: true });
      document.addEventListener('mouseleave', () => { glow.style.opacity = 0; });
      (function loop() {
        gx += (tx - gx) * .12; gy += (ty - gy) * .12;
        if (gOn) glow.style.transform = `translate3d(${gx}px,${gy}px,0)`;
        requestAnimationFrame(loop);
      })();
    }

    /* Scroll progress + back to top */
    const bar = document.createElement('div'); bar.className = 'lion-progress';
    const top = document.createElement('button'); top.className = 'lion-top'; top.type = 'button'; top.setAttribute('aria-label', 'Haut de page');
    top.innerHTML = '<svg viewBox="0 0 24 24"><path d="M12 19V5M5 12l7-7 7 7"/></svg>';
    document.body.append(bar, top);
    top.addEventListener('click', () => scrollTo({ top: 0, behavior: 'smooth' }));
    let tick = false;
    const onScroll = () => {
      if (tick) return; tick = true;
      requestAnimationFrame(() => {
        const h = document.documentElement.scrollHeight - innerHeight;
        bar.style.transform = `scaleX(${h > 0 ? Math.min(scrollY / h, 1) : 0})`;
        top.classList.toggle('show', scrollY > 520);
        tick = false;
      });
    };
    addEventListener('scroll', onScroll, { passive: true }); onScroll();

    /* Word-by-word hero titles (plain-text headings only) */
    $$('.hero h1,.room-hero h1,.login-side h1').forEach((h) => {
      if (h.children.length) return;
      const words = h.textContent.trim().split(/\s+/);
      const start = Math.max(words.length - 2, 0);
      h.classList.add('lion-split');
      h.setAttribute('aria-label', words.join(' '));
      h.innerHTML = words.map((w, i) => `<span class="lion-word${i >= start && words.length > 4 ? ' lion-grad' : ''}" style="--w:${i}" aria-hidden="true">${w.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]))}</span>`).join(' ');
    });

    /* Particle constellation inside hero zones */
    $$('.hero,.room-hero,.login-side').forEach((zone) => {
      const cv = document.createElement('canvas'); cv.className = 'lion-canvas'; cv.setAttribute('aria-hidden', 'true');
      zone.prepend(cv);
      const ctx = cv.getContext('2d');
      let W, H, pts = [], run = true, mx = -999, my = -999;
      const dpr = Math.min(devicePixelRatio || 1, 2);
      const size = () => {
        const r = zone.getBoundingClientRect(); W = r.width; H = r.height;
        cv.width = W * dpr; cv.height = H * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        const n = Math.min(Math.round(W * H / 14000), 90);
        pts = Array.from({ length: n }, () => ({ x: Math.random() * W, y: Math.random() * H, vx: (Math.random() - .5) * .35, vy: (Math.random() - .5) * .35, r: Math.random() * 1.6 + .6 }));
      };
      size(); addEventListener('resize', size);
      zone.addEventListener('pointermove', (e) => { const r = zone.getBoundingClientRect(); mx = e.clientX - r.left; my = e.clientY - r.top; }, { passive: true });
      zone.addEventListener('pointerleave', () => { mx = my = -999; });
      new IntersectionObserver((en) => { run = en[0].isIntersecting; if (run) frame(); }).observe(zone);
      const L = 120;
      function frame() {
        if (!run || document.hidden) { if (run) requestAnimationFrame(frame); return; }
        ctx.clearRect(0, 0, W, H);
        for (const p of pts) {
          const dx = p.x - mx, dy = p.y - my, d = Math.hypot(dx, dy);
          if (d < 130) { p.x += dx / d * 1.6; p.y += dy / d * 1.6; }
          p.x += p.vx; p.y += p.vy;
          if (p.x < 0 || p.x > W) p.vx *= -1; if (p.y < 0 || p.y > H) p.vy *= -1;
          ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, 6.283); ctx.fillStyle = 'rgba(165,243,252,.85)'; ctx.fill();
        }
        for (let i = 0; i < pts.length; i++) for (let j = i + 1; j < pts.length; j++) {
          const a = pts[i], b = pts[j], d = Math.hypot(a.x - b.x, a.y - b.y);
          if (d < L) { ctx.strokeStyle = `rgba(103,232,249,${(1 - d / L) * .35})`; ctx.lineWidth = .7; ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke(); }
        }
        requestAnimationFrame(frame);
      }
      frame();
    });

    /* Spotlight + 3D tilt on cards */
    const cardSel = '.feature,.stat-card,.data-tile,.detail-card,.panel-card';
    if (fine) {
      $$(cardSel).forEach((c) => { c.classList.add('lion-tilt'); if (c.parentElement) c.parentElement.style.perspective = '900px'; });
      let raf = 0;
      document.addEventListener('pointermove', (e) => {
        const c = e.target.closest && e.target.closest(cardSel);
        if (!c || raf) return;
        raf = requestAnimationFrame(() => {
          raf = 0;
          const r = c.getBoundingClientRect(), px = (e.clientX - r.left) / r.width, py = (e.clientY - r.top) / r.height;
          c.style.setProperty('--mx', px * 100 + '%'); c.style.setProperty('--my', py * 100 + '%');
          c.style.rotate = `${-(py - .5)} ${(px - .5)} 0 ${Math.hypot(px - .5, py - .5) * 9}deg`;
        });
      }, { passive: true });
      document.addEventListener('pointerout', (e) => { const c = e.target.closest && e.target.closest(cardSel); if (c && !c.contains(e.relatedTarget)) c.style.rotate = ''; });
    }

    /* Ripple + magnetic buttons */
    document.addEventListener('pointerdown', (e) => {
      const b = e.target.closest('.btn'); if (!b || b.disabled) return;
      const r = b.getBoundingClientRect(), s = Math.max(r.width, r.height) * 2, sp = document.createElement('span');
      sp.className = 'lion-ripple'; sp.style.cssText = `width:${s}px;height:${s}px;left:${e.clientX - r.left - s / 2}px;top:${e.clientY - r.top - s / 2}px`;
      b.appendChild(sp); setTimeout(() => sp.remove(), 700);
    }, { passive: true });
    if (fine) {
      $$('.btn-lg,.hero .btn,.login-box .btn,.btn-primary').forEach((b) => {
        b.addEventListener('pointermove', (e) => { const r = b.getBoundingClientRect(); b.style.translate = `${(e.clientX - r.left - r.width / 2) * .14}px ${(e.clientY - r.top - r.height / 2) * .22}px`; });
        b.addEventListener('pointerleave', () => { b.style.translate = ''; });
      });
    }

    /* Count-up numbers (only plain numerals; aborts if the app rewrites the value) */
    const counters = $$('.stat-value,.data-tile strong').filter((el) => /^\d[\d\s.,]*%?$/.test(el.textContent.trim()));
    if (counters.length && 'IntersectionObserver' in window) {
      const io = new IntersectionObserver((en) => en.forEach((x) => {
        if (!x.isIntersecting) return; io.unobserve(x.target);
        const el = x.target, raw = el.textContent.trim(), pct = raw.endsWith('%'), dec = /[.,]\d+%?$/.test(raw) ? (raw.split(/[.,]/).pop().replace('%', '').length) : 0;
        const end = parseFloat(raw.replace(/\s/g, '').replace(',', '.')); if (!(end > 0)) return;
        const t0 = performance.now(), dur = 1300; let last = '';
        (function step(t) {
          if (last && el.textContent !== last) return;
          const k = Math.min((t - t0) / dur, 1), v = end * (1 - Math.pow(1 - k, 4));
          last = (dec ? v.toFixed(dec) : Math.round(v).toLocaleString('fr-FR')) + (pct ? '%' : '');
          if (k >= 1) last = raw; el.textContent = last;
          if (k < 1) requestAnimationFrame(step);
        })(t0);
      }), { threshold: .4 });
      counters.forEach((c) => io.observe(c));
    }

    /* Staggered table rows */
    $$('.table tbody').forEach((tb) => Array.from(tb.rows).slice(0, 24).forEach((r, i) => r.style.setProperty('--i', i)));

    /* Page transition is intentionally reserved for logout only. */
    document.addEventListener('click', (e) => {
      if (e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const a = e.target.closest && e.target.closest('a[href]');
      if (!a || a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-bs-toggle')) return;
      const u = new URL(a.href, location.href);
      if (u.origin !== location.origin || !/^https?:$/.test(u.protocol)) return;
      if (!/(?:^|\/)logout\.php$/i.test(u.pathname)) return;
      e.preventDefault();
      document.body.classList.add('lion-leaving');
      setTimeout(() => { location.href = u.href; }, 280);
    });
    addEventListener('pageshow', () => document.body.classList.remove('lion-leaving'));
  });
})();
