/* ফেসবুকের নিউজ পেজে এখন যে ধরনের কার্ড বেশি চলে, সেই লেআউটগুলো।
   রং, লোগো ও নাম সব সময় ব্যবহারকারীর নিজের। */
const FB_TEMPLATES = (() => {
  const E = Engine, P = 56, GOLD = 'rgba(255,255,255,.55)';
  const alpha = (h, a) => `rgba(${[1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16)).join(',')},${a})`;
  const head = (c, S, o) => E.fit(c, S.title, { fam: S.font, scale: S.scale, ...o });
  // শিরোনাম (ও ছোট লেখা) নির্দিষ্ট ঘরের মাঝখানে বসায়
  function block(c, S, x, y, w, h, max, o) {
    const sub = S.sub ? E.fit(c, S.sub, { fam: 'Anek Bangla', weight: 600, w, h: Math.min(h * .32, 100), max: 32, min: 24, lh: 1.35 }) : null, gap = sub ? 10 : 0;
    const t = head(c, S, { w, h: h - (sub ? sub.h + gap : 0), max, lh: o.lh || 1.3 });
    const ty = y + (h - t.h - (sub ? sub.h + gap : 0)) / 2, tx = o.align === 'center' ? x + w / 2 : x;
    E.lines(c, t, tx, ty, o);
    if (sub) E.lines(c, sub, tx, ty + t.h + gap, { color: o.sub, align: o.align });
    return t.clipped || (sub && sub.clipped);
  }
  function pill(c, s, cx, cy, h, bg) {
    if (!s) return;
    E.font(c, 'Anek Bangla', h * .56, 700); const w = Math.min(520, c.measureText(s).width) + h * .9;
    c.fillStyle = bg; E.round(c, cx - w / 2, cy - h / 2, w, h, h * .24); c.fill();
    E.one(c, s, cx, cy, { size: h * .56, weight: 700, color: E.on(bg), align: 'center', maxW: 520 });
  }
  function bar(c, x, y, w, h, col) {
    const g = c.createLinearGradient(0, y, 0, y + h); g.addColorStop(0, col); g.addColorStop(1, E.mix(col, '#000000', .42)); c.fillStyle = g; c.fillRect(x, y, w, h);
  }
  // কোণায় QR, মাঝখানে সোশ্যাল
  function base(c, S, W, H, color, bg) {
    const q = E.hasQR(S); if (q) E.qr(c, S.url, W - 32 - 148, H - 32 - 148, 148);
    E.socialRow(c, S, W / 2, H - 38, W - (q ? 400 : P * 2), 24, color, bg, 'center');
  }
  function marks(c, x, y, k, col) {
    c.save(); c.translate(x, y); c.scale(k, k); c.fillStyle = col;
    for (const d of [0, 62]) { c.beginPath(); c.moveTo(d, 82); c.lineTo(d, 44); c.quadraticCurveTo(d + 2, 8, d + 44, 4); c.lineTo(d + 44, 20); c.quadraticCurveTo(d + 26, 24, d + 25, 42); c.lineTo(d + 46, 42); c.lineTo(d + 46, 82); c.fill(); }
    c.restore();
  }
  const day = S => S.showDate ? E.bnDate(S.date) : '';

  return [
    { id: 'fade', name: 'সাদায় মেশানো', cat: 'fb', cta: true, draw(c, S, W, H) {
      const paper = '#f1f1ee', ph = Math.round(H * .55), red = E.readable(S.primary, paper, 4);
      c.fillStyle = paper; c.fillRect(0, 0, W, H);
      E.photo(c, S.photo, 0, 0, W, ph);
      E.shade(c, 0, ph * .55, W, ph * .45 + 2, [[0, alpha(paper, 0)], [.8, alpha(paper, .93)], [1, paper]]);
      // হালকা ভাঁজ করা কাগজ
      for (const [a, b, d, e, k] of [[0, .62, .55, .5, .5], [.3, 1, 1, .7, .45], [.6, .55, 1, .95, .35], [0, .9, .4, 1, .4]]) { c.fillStyle = `rgba(255,255,255,${k})`; c.beginPath(); c.moveTo(W * a, H * b); c.lineTo(W * d, H * e); c.lineTo(W * (a + d) / 2, H); c.fill(); }
      if (S.tag) E.chip(c, S.tag, P, 40, 54, S.primary);
      E.credit(c, S, W - 28, 60);
      pill(c, S.cta, W / 2, ph - 32, 56, S.primary);
      const d = day(S), top = ph + (S.cta ? 8 : -40), low = H - (d ? 206 : 166);
      const bad = block(c, S, P, top, W - P * 2, low - top, 90, { color: '#141414', hot: red, sub: '#3d3d3d', align: 'center' });
      E.logo(c, S, W / 2, low + 6, 84, { anchor: 'center', maxW: 420, bg: paper });
      if (d) { c.fillStyle = red; c.fillRect(W / 2 - 150, H - 108, 300, 2); E.one(c, d, W / 2, H - 82, { size: 24, color: '#2b2b2b', align: 'center' }); }
      base(c, S, W, H, '#2b2b2b', paper);
      return bad;
    } },

    { id: 'dark', name: 'গাঢ়ে মেশানো', cat: 'fb', cta: true, draw(c, S, W, H) {
      const bg = E.mix(S.primary, '#060912', .84), ph = Math.round(H * .64), ly = Math.round(H * .585);
      c.fillStyle = bg; c.fillRect(0, 0, W, H);
      E.photo(c, S.photo, 0, 0, W, ph);
      E.shade(c, 0, ph * .5, W, ph * .5 + 2, [[0, alpha(bg, 0)], [.8, alpha(bg, .94)], [1, bg]]);
      const d = day(S);
      if (d) { E.font(c, 'Anek Bangla', 27, 600); const w = c.measureText(d).width; c.fillStyle = alpha(bg, .8); c.fillRect(0, 34, w + P + 26, 54); E.one(c, d, P, 61, { size: 27, color: '#ffffff' }); }
      if (S.tag) E.chip(c, S.tag, W - P, 34, 54, S.accent, { anchor: 'right' });
      E.logo(c, S, W / 2, ly - 42, 84, { anchor: 'center', plate: true, maxW: 420 });
      const low = H - (S.cta ? 122 : 74) - (E.hasQR(S) ? 66 : 0), top = ly + 58;
      const bad = block(c, S, P, top, W - P * 2, low - top, 84, { color: '#ffffff', hot: E.readable(S.accent, bg), sub: '#d5d8de', align: 'center' });
      if (S.cta) E.one(c, S.cta, W / 2, H - 92, { size: 27, weight: 700, color: E.readable(S.accent, bg), align: 'center', maxW: 600 });
      E.credit(c, S, W - 28, ly - 70);
      base(c, S, W, H, '#ffffff', bg);
      return bad;
    } },

    { id: 'tvbar', name: 'টিভি বার', cat: 'fb', draw(c, S, W, H) {
      const q = E.hasQR(S), fh = q ? 168 : 66, y = Math.round(H * (H > W * 1.5 ? .68 : q ? .56 : .64)), ink = E.on(S.primary);
      E.photo(c, S.photo, 0, 0, W, y); bar(c, 0, y, W, H - y, S.primary);
      if (S.tag) E.chip(c, S.tag, P, 40, 54, S.accent);
      E.credit(c, S, W - 28, y - 30);
      E.logo(c, S, P - 16, y - 46, 80, { plate: true, maxW: 380 });
      const d = day(S); if (d) E.one(c, d, W - P, y + 32, { size: 26, color: ink, align: 'right' });
      const top = y + 58, h = H - fh - top - 6;
      c.fillStyle = ink; c.fillRect(P, top + 10, 4, h - 20);
      const bad = block(c, S, P + 30, top, W - P * 2 - 30, h, 84, { color: ink, hot: E.readable(S.accent, S.primary), sub: E.readable(S.accent, S.primary) });
      if (q) E.footer(c, S, W, H, { bg: E.mix(S.primary, '#000000', .5), color: '#ffffff', date: false });
      else E.socialRow(c, S, P, H - 34, W - P * 2, 24, ink, E.mix(S.primary, '#000000', .4));
      return bad;
    } },

    { id: 'tvmid', name: 'টিভি মাঝখানে', cat: 'fb', cta: true, draw(c, S, W, H) {
      const q = E.hasQR(S), fh = q ? 168 : 64, y = Math.round(H * (H > W * 1.5 ? .68 : q ? .56 : .63)), ink = E.on(S.primary);
      E.photo(c, S.photo, 0, 0, W, y); bar(c, 0, y, W, H - y, S.primary);
      E.logo(c, S, 34, 30, 88, { plate: true });
      if (S.tag) E.chip(c, S.tag, W - 34, 47, 54, S.primary, { anchor: 'right' });
      E.credit(c, S, W - 28, y - 30);
      c.fillStyle = S.accent; c.fillRect(0, y, W, 8);
      const bad = block(c, S, P, y + 20, W - P * 2, H - fh - y - 24, 88, { color: ink, hot: E.readable(S.accent, S.primary), sub: ink, align: 'center' });
      if (q) E.footer(c, S, W, H, { bg: E.mix(S.primary, '#000000', .5), color: '#ffffff' });
      else {
        const cy = H - 34, o = { size: 25, color: ink };
        E.one(c, day(S), 34, cy, { ...o, maxW: 300 }); E.one(c, S.cta, W / 2, cy, { ...o, align: 'center', maxW: 320 });
        E.one(c, S.social.web || S.social.facebook, W - 34, cy, { ...o, align: 'right', maxW: 320 });
      }
      return bad;
    } },

    { id: 'seal', name: 'গোল লোগো', cat: 'fb', draw(c, S, W, H) {
      const bg = '#ededeb', q = E.hasQR(S), fh = E.footH(S), y = Math.round(H * (H > W * 1.5 ? .64 : q ? .54 : .6)), r = 66;
      E.photo(c, S.photo, 0, 0, W, y); E.shade(c, 0, y - 190, W, 190, [[0, 'rgba(0,0,0,0)'], [1, 'rgba(0,0,0,.6)']]);
      c.fillStyle = bg; c.fillRect(0, y, W, H - y);
      E.credit(c, S, P, y - 32, 'left');
      c.fillStyle = bg; c.beginPath(); c.arc(W / 2, y, r + 8, 0, 7); c.fill(); c.fillStyle = '#ffffff'; c.beginPath(); c.arc(W / 2, y, r, 0, 7); c.fill();
      if (S.logo) E.logo(c, S, W / 2, y - 42, 84, { anchor: 'center', maxW: 104 });
      else E.one(c, (Intl.Segmenter ? [...new Intl.Segmenter('bn').segment(S.name || 'ক')][0].segment : (S.name || 'ক')[0]), W / 2, y, { size: 74, weight: 800, color: E.readable(S.primary, '#ffffff', 3), align: 'center' });
      const col = E.readable(S.primary, bg, 4), k = S.tag ? 44 : 0, top = y + r + 12;
      if (k) E.one(c, S.tag, W / 2, top + 22, { size: 32, color: '#222222', align: 'center', maxW: W - P * 2 });
      const bad = block(c, S, P, top + k, W - P * 2, H - fh - top - k - 8, 80, { color: '#161616', hot: col, sub: '#3d3d3d', align: 'center' });
      E.footer(c, S, W, H, { bg, color: '#222222', line: '#c9c9c6' });
      return bad;
    } },

    { id: 'feature', name: 'ফিচার', cat: 'fb', draw(c, S, W, H) {
      const bg = E.mix(S.primary, '#ffffff', .89), fh = E.footH(S), col = E.readable(S.primary, bg, 4.5), m = 84;
      c.fillStyle = bg; c.fillRect(0, 0, W, H); c.fillStyle = E.mix(S.primary, '#ffffff', .82);
      c.beginPath(); c.ellipse(W * .12, H * .2, 330, 210, -.5, 0, 7); c.fill(); c.beginPath(); c.ellipse(W * .95, H * .66, 380, 260, .5, 0, 7); c.fill();
      E.logo(c, S, W - 48, 30, 78, { anchor: 'right', bg }); if (S.showDate) E.one(c, day(S), 48, 69, { size: 26, color: '#333333' });
      const k = S.tag ? 46 : 0; if (k) E.one(c, S.tag, W / 2, 146, { size: 34, weight: 700, color: '#333333', align: 'center', maxW: W - 200 });
      const top = 122 + k, h = Math.round((H - fh - top) * (H > W * 1.5 ? .34 : .35));
      const bad = block(c, S, 60, top, W - 120, h, 80, { color: col, hot: '#161616', sub: '#3d3d3d', align: 'center' });
      const py = top + h + 14, ph = H - fh - py - (S.credit ? 58 : 20);
      c.save(); E.round(c, m, py, W - m * 2, ph, 22); c.clip(); E.photo(c, S.photo, m, py, W - m * 2, ph); c.restore();
      if (S.credit) E.one(c, 'ছবি: ' + S.credit, W / 2, py + ph + 28, { size: 23, weight: 500, color: '#4a4a4a', align: 'center', maxW: W - m * 2 });
      E.footer(c, S, W, H, { bg, color: '#222222', date: false });
      return bad;
    } },

    { id: 'saycol', name: 'উক্তি পাশে', cat: 'quote', person: true, draw(c, S, W, H) {
      const q = E.hasQR(S), w = Math.round(W * .55), ink = E.on(S.primary), hot = E.readable(S.accent, S.primary), tw = w - 48 - 40;
      E.photo(c, S.photo, w, 0, W - w, H); bar(c, 0, 0, w, H, S.primary); c.fillStyle = S.accent; c.fillRect(w - 4, 0, 8, H);
      E.credit(c, S, W - 24, H - 32, 'right', W - w - 50);
      E.logo(c, S, 48, 40, 80, { plate: true, maxW: tw });
      marks(c, 48, 156, .8, GOLD);
      const low = H - (q ? 190 : 78), who = S.person || S.role ? 116 : 0, top = 244, t = head(c, S, { w: tw, h: low - who - top, max: 68, lh: 1.36 });
      E.lines(c, t, 48, top, { color: ink, hot });
      if (who) { const y = Math.min(low - who + 14, top + t.h + (H > W ? 60 : 40)); c.fillStyle = S.accent; c.fillRect(48, y, 6, 92); E.one(c, S.person, 72, y + 26, { size: 36, weight: 800, color: hot, maxW: tw - 24 }); E.one(c, S.role, 72, y + 70, { size: 26, weight: 500, color: ink, maxW: tw - 24 }); }
      if (q) { E.qr(c, S.url, 48, H - 178, 122); E.one(c, 'বিস্তারিত পড়তে', 188, H - 140, { size: 26, color: ink }); E.one(c, 'QR স্ক্যান করুন', 188, H - 102, { size: 26, color: ink }); }
      E.socialRow(c, S, 48, H - 34, tw, 22, ink, E.mix(S.primary, '#000000', .4));
      return t.clipped;
    } },

    { id: 'saybar', name: 'উক্তি নিচে', cat: 'quote', person: true, draw(c, S, W, H) {
      const paper = '#ffffff', q = E.hasQR(S), red = E.readable(S.primary, paper, 4);
      const who = S.person || S.role, bh = who ? 112 : 0, foot = q ? 168 : 72, x = P + 110, tw = W - x - P;
      const t = head(c, S, { w: tw, h: H * .3, max: 74, lh: 1.32 }), by = H - foot - bh, ty = by - t.h - 26, ph = Math.min(H, ty + 70);
      c.fillStyle = paper; c.fillRect(0, 0, W, H); E.photo(c, S.photo, 0, 0, W, ph);
      E.shade(c, 0, ph - 330, W, 331, [[0, 'rgba(255,255,255,0)'], [.72, 'rgba(255,255,255,.95)'], [1, '#ffffff']]);
      E.logo(c, S, W - 40, 36, 84, { anchor: 'right', plate: true }); E.credit(c, S, 40, 60, 'left');
      marks(c, P - 10, ty + 14, .78, red); c.fillStyle = red; c.fillRect(x - 22, ty + 10, 5, t.h - 16);
      E.lines(c, t, x + 4, ty, { color: '#141414', hot: red });
      if (who) { bar(c, P + 88, by, W - P - 88, bh - 10, S.primary); const ink = E.on(S.primary); E.one(c, S.person, x + 4, by + (S.role ? 32 : 50), { size: 38, weight: 800, color: ink, maxW: tw }); E.one(c, S.role, x + 4, by + 76, { size: 25, weight: 500, color: ink, maxW: tw }); }
      E.footer(c, S, W, H, { bg: paper, color: '#222222' });
      return t.clipped;
    } }
  ];
})();
FB_TEMPLATES.forEach(t => t.fb = true);
TEMPLATES.unshift(...FB_TEMPLATES);
