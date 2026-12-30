/* হোমপেজের নড়াচড়া: স্ক্রলে অংশগুলো আসা আর সংখ্যা গোনা। এই ফাইল না চললেও পেজ পুরোটাই দেখা যায়। */
(() => {
  if (matchMedia('(prefers-reduced-motion:reduce)').matches || !('IntersectionObserver' in window) || !Element.prototype.animate) return;
  const $$ = s => [...document.querySelectorAll(s)], OUT = 'cubic-bezier(.2,.75,.25,1)', BN = '০১২৩৪৫৬৭৮৯';
  const sp = document.querySelector('.splash'), wait = sp && getComputedStyle(sp).display !== 'none' ? Math.max(0, 1450 - performance.now()) : 0, t0 = performance.now();

  // ---------- কোন অংশ কীভাবে আসবে ----------
  const up = [{ opacity: 0, transform: 'translateY(34px)' }, {}], left = [{ opacity: 0, transform: 'translateX(-46px)' }, {}], right = [{ opacity: 0, transform: 'translateX(46px)' }, {}];
  const deal = i => [{ opacity: 0, transform: `translateY(70px) rotate(${i % 2 ? 5 : -5}deg) scale(.93)` }, {}];
  const plan = new Map(), set = (els, key, gap = 0, ms = 700) => els.forEach((e, i) => plan.set(e, { k: typeof key === 'function' ? key(i) : key, d: gap * i, ms }));
  const cols = innerWidth > 860 ? 4 : 2;
  set($$('.hero h1, .hero p, .hero .cta'), up, 110);
  $$('.fan > *').forEach((e, i) => plan.set(e, { k: deal(i), d: 200 + i * 160, ms: 900 }));
  set($$('.sec > h2, .sec > .sub, .last .cta'), up, 0);
  $$('.nums > div').forEach((e, i) => plan.set(e, { k: up, d: i * 110, ms: 600 }));
  $$('.steps li').forEach((e, i) => plan.set(e, { k: up, d: innerWidth > 860 ? i * 170 : 0, ms: 700 }));
  $$('.gal a').forEach((e, i) => plan.set(e, { k: deal(i), d: (i % cols) * 100, ms: 800 }));
  $$('.pop a').forEach((e, i) => plan.set(e, { k: up, d: (i % cols) * 70, ms: 600 }));
  set($$('.launch > h1, .launch > .lead, .launch > .findbar'), up, 90);
  $$('.launch .suite').forEach((e, i) => plan.set(e, { k: up, d: 120 + (i % 3) * 90, ms: 650 }));
  $$('.papers a').forEach((e, i) => plan.set(e, { k: deal(i), d: (i % 5) * 90, ms: 800 }));
  $$('.duo > *').forEach((e, i) => plan.set(e, { k: cols === 4 && i ? right : left, d: 0, ms: 700 }));
  set($$('.feat > div'), i => cols === 4 && i % 2 ? right : left);
  $$('.prices article').forEach((e, i) => plan.set(e, { k: up, d: i * 120, ms: 700 }));
  $$('.faq details').forEach((e, i) => plan.set(e, { k: left, d: i * 80, ms: 600 }));

  for (const e of plan.keys()) if (e.hidden) plan.delete(e);
  // ---------- সংখ্যা গোনা ----------
  const read = s => +[...s].filter(c => c !== ',').map(c => BN.indexOf(c)).join('');
  const show = (n, comma) => { let s = String(n); if (comma && s.length > 3) s = s.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + s.slice(-3); return s.replace(/\d/g, d => BN[d]); };
  const nums = new Map();
  for (const box of $$('.nums b, .prices .amt, .prices li, .more a')) for (const t of [...box.childNodes]) {
    const m = t.nodeType === 3 && t.data.match(/[০-৯][০-৯,]*/); if (!m || read(m[0]) < 2) continue;
    const rest = t.splitText(m.index), s = document.createElement('span'); rest.splitText(m[0].length); s.className = 'cnt'; s.textContent = m[0]; rest.replaceWith(s);
    nums.set(s, { end: read(m[0]), text: m[0], comma: m[0].includes(',') });
  }
  function count(s, delay) {
    const n = nums.get(s); nums.delete(s); if (!s.closest('li')) s.style.minWidth = s.offsetWidth + 'px'; s.textContent = '০'; // মাপ আগে থেকে ধরা, পাশের লেখা নড়ে না
    const ms = Math.min(1700, 700 + n.end * 9), from = performance.now() + delay;
    requestAnimationFrame(function step(now) {
      const p = Math.min(1, Math.max(0, (now - from) / ms)); s.textContent = p === 1 ? n.text : show(Math.round(n.end * (1 - (1 - p) ** 3)), n.comma);
      p < 1 ? requestAnimationFrame(step) : s.style.minWidth = '';
    });
  }

  // ---------- চোখে পড়লে শুরু, একবারই ----------
  const lead = () => Math.max(0, wait - (performance.now() - t0)); // স্প্ল্যাশ সরা পর্যন্ত অপেক্ষা
  const io = new IntersectionObserver(es => { for (const { isIntersecting, boundingClientRect: r, target: e } of es) {
    if (!isIntersecting) continue; io.unobserve(e); const seen = r.bottom > 0; // লাফিয়ে পেরিয়ে যাওয়া অংশ অ্যানিমেশন ছাড়াই দেখা যায়
    if (plan.has(e)) { const { k, d, ms } = plan.get(e); e.classList.remove('wait'); if (seen) e.animate(k, { duration: ms, delay: d + lead(), easing: OUT, fill: 'backwards' }); }
    if (nums.has(e) && seen) { const box = [...plan.keys()].find(x => x.contains(e)); count(e, lead() + (box ? plan.get(box).d + 150 : 0)); }
  } }, { rootMargin: '100000px 0px -7% 0px' });
  for (const e of plan.keys()) { e.classList.add('wait'); io.observe(e); }
  for (const e of nums.keys()) io.observe(e);

  // ---------- স্ক্রলের সঙ্গে চলা: নমুনা কার্ড আর ধাপের রেখা ----------
  const fan = $$('.fan > *'), steps = $$('.steps li'); let busy;
  function move() {
    busy = 0; const h = innerHeight, y = scrollY;
    if (y < h * 1.3) fan.forEach((e, i) => e.style.translate = `0 ${(Math.min(1, y / (h * .8)) * [-10, 6, 12][i]).toFixed(1)}px`);
    const wide = innerWidth > 860;
    steps.forEach((e, i) => { const t = e.getBoundingClientRect().top, p = wide ? (h * .82 - t) / (h * .42) * 2 - i : (h * .7 - t) / e.offsetHeight; e.style.setProperty('--p', Math.min(1, Math.max(0, p)).toFixed(3)); });
  }
  const ask = () => busy ||= requestAnimationFrame(move);
  addEventListener('scroll', ask, { passive: true }); addEventListener('resize', ask); move();
})();
