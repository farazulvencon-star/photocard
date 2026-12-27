/* নয় ধরনের বিন্যাস থেকে তৈরি টেমপ্লেট। নিচের SPECS তালিকায় একটি লাইন যোগ করলেই নতুন টেমপ্লেট হয়।
   f = বিন্যাস, bg = ঘরের রং, pat = নকশা, edge = ছবির কিনারা, deco = শিরোনামের সাজ, logo/tag = জায়গা, foot = নিচের অংশ */
const MORE_TEMPLATES = (() => {
  const E = Engine, P = 56, TAU = 7;
  const fh = S => E.footH(S), tallQ = (W, H) => H > W * 1.5;
  const tagOf = (S, o) => o.cat === 'breaking' && (!S.tag || S.sample) ? 'ব্রেকিং নিউজ' : S.tag;

  // ---------- রঙের ঘর ----------
  function tone(S, k) {
    const p = S.primary, a = S.accent, mk = (bg, hot, box) => ({ bg, ink: E.on(bg), hot: E.readable(hot, bg, 3.2), sub: E.on(bg) === '#ffffff' ? E.mix(bg, '#ffffff', .82) : '#444444', mark: E.contrast(a, bg) > 1.35 ? a : p, box: box || (E.contrast(p, bg) > 1.6 ? p : a) });
    return { solid: () => mk(p, a, a), deep: () => mk(E.mix(p, '#000000', .5), a), white: () => mk('#ffffff', p), paper: () => mk('#f4f1ea', p), tint: () => mk(E.mix(p, '#ffffff', .88), p), ink: () => mk('#14181c', a), accent: () => mk(a, p, p), soft: () => mk(E.mix(a, '#ffffff', .72), p), grey: () => mk('#e9ebec', p) }[k || 'solid']();
  }
  function fill(c, t, x, y, w, h, pat) {
    c.save(); c.beginPath(); c.rect(x, y, w, h); c.clip(); c.fillStyle = t.bg; c.fillRect(x, y, w, h);
    const k = E.mix(t.bg, t.ink, .09); c.fillStyle = c.strokeStyle = k; c.lineWidth = 3;
    if (pat === 'dots') for (let a = x + 18; a < x + w; a += 38) for (let b = y + 18; b < y + h; b += 38) { c.beginPath(); c.arc(a, b, 5, 0, TAU); c.fill(); }
    if (pat === 'lines') { c.lineWidth = 13; for (let a = x - h; a < x + w; a += 46) { c.beginPath(); c.moveTo(a, y + h); c.lineTo(a + h, y); c.stroke(); } }
    if (pat === 'grid') { for (let a = x; a < x + w; a += 54) c.fillRect(a, y, 2, h); for (let b = y; b < y + h; b += 54) c.fillRect(x, b, w, 2); }
    if (pat === 'rays') for (let i = 0; i < 24; i += 2) { const r = w + h, u = i / 24 * 6.2832, v = (i + 1) / 24 * 6.2832; c.beginPath(); c.moveTo(x + w / 2, y + h / 2); c.lineTo(x + w / 2 + Math.cos(u) * r, y + h / 2 + Math.sin(u) * r); c.lineTo(x + w / 2 + Math.cos(v) * r, y + h / 2 + Math.sin(v) * r); c.fill(); }
    if (pat === 'rings') { c.lineWidth = 16; for (let r = 90; r < 760; r += 64) { c.beginPath(); c.arc(x + w, y + h, r, 0, TAU); c.stroke(); } }
    if (pat === 'blobs') for (const [a, b, r] of [[.05, .1, .3], [.96, .5, .26], [.2, .98, .24]]) { c.beginPath(); c.ellipse(x + w * a, y + h * b, w * r, w * r * .72, -.5, 0, TAU); c.fill(); }
    if (pat === 'rule') for (let b = y + 60; b < y + h; b += 62) c.fillRect(x, b, w, 3);
    if (pat === 'tri') for (let b = 0, r = 0; b < h; b += 72, r++) for (let a = (r % 2) * 42; a < w; a += 84) { c.beginPath(); c.moveTo(x + a, y + b + 34); c.lineTo(x + a + 20, y + b); c.lineTo(x + a + 40, y + b + 34); c.fill(); }
    c.restore();
  }

  // ---------- লেখা ----------
  function meas(c, S, w, h, o = {}) {
    const d = o.deco, iw = d === 'bar' ? w - 34 : d === 'strip' ? w - 56 : d === 'box' ? w - 72 : w, ex = d === 'under' ? 34 : d === 'box' ? 56 : 0;
    const sub = S.sub && !o.nosub ? E.fit(c, S.sub, { fam: 'Anek Bangla', weight: 500, w: iw, h: Math.min(h * .3, 96), max: 33, min: 24, lh: 1.35 }) : null, g = sub ? 14 : 0;
    const t = E.fit(c, S.title, { fam: S.font, scale: S.scale, w: iw, h: h - ex - (sub ? sub.h + g : 0), max: o.max || 88, lh: d === 'strip' ? 1.55 : d === 'mark' ? 1.42 : 1.31 });
    return { t, sub, g, d, w, h: t.h + ex + (sub ? sub.h + g : 0), bad: !!(t.clipped || (sub && sub.clipped)) };
  }
  function put(c, B, x, y, p, align = 'center') {
    const { t, sub, d, w } = B; let ix = x, iy = y;
    if (d === 'bar') { c.fillStyle = p.box; c.fillRect(x, y + 10, 9, t.h - 18); ix = x + 34; align = 'left'; }
    if (d === 'box') { c.strokeStyle = p.box; c.lineWidth = 7; c.strokeRect(x + 4, y + 4, w - 8, t.h + 44); iy = y + 24; ix = x + 36; }
    const mid = d === 'box' ? w - 72 : d === 'bar' ? w - 34 : w, tx = align === 'center' ? ix + mid / 2 : align === 'right' ? ix + mid : ix;
    if (d === 'strip') {
      E.font(c, t.fam, t.size, t.weight);
      const ws = t.lines.map(l => c.measureText(l.map(k => k.t).join(' ')).width);
      t.lines.forEach((l, i) => { const bg = l.some(k => k.hot) ? p.mark : p.box, bw = ws[i] + 52, bx = align === 'center' ? x + (w - bw) / 2 : x; c.fillStyle = bg; c.fillRect(bx, iy + i * t.lh, bw, t.lh - 9); E.lines(c, { ...t, lines: [l] }, bx + 26, iy + i * t.lh - 5, { color: E.on(bg) }); });
    } else E.lines(c, t, tx, iy, { color: p.ink, hot: d === 'mark' ? E.on(p.mark) : p.hot, hotBg: d === 'mark' ? p.mark : undefined, align });
    let by = iy + t.h + (d === 'box' ? 32 : 0);
    if (d === 'under') { c.fillStyle = p.box; c.fillRect(align === 'center' ? x + w / 2 - 60 : x, by + 12, 120, 9); by += 34; }
    if (sub) E.lines(c, sub, tx, by + B.g, { color: p.sub, align });
    return B.bad;
  }
  // ঘরের মাঝখানে বসায়
  function area(c, S, x, y, w, h, p, o) { const B = meas(c, S, w, h, o); return put(c, B, x, y + Math.max(0, (h - B.h) * (o.at ?? .5)), p, o.align); }

  // ---------- ট্যাগ, লোগো, নিচের অংশ ----------
  function tag(c, s, k, x, y, S, side = 'left', p) {
    if (!s) return 0; const h = 56, bg = S.accent;
    if (k === 'plain') { E.one(c, s, x, y + h / 2, { size: 36, weight: 700, color: p ? p.hot : '#ffffff', align: side === 'center' ? 'center' : side, maxW: 460 }); return h; }
    if (k === 'rule') { E.font(c, 'Anek Bangla', 32, 700); const w = Math.min(420, c.measureText(s).width); E.one(c, s, x, y + h / 2, { size: 32, weight: 700, color: p.hot, align: 'center', maxW: 420 }); c.fillStyle = p.box; c.fillRect(x - w / 2 - 120, y + h / 2 - 2, 96, 4); c.fillRect(x + w / 2 + 24, y + h / 2 - 2, 96, 4); return h; }
    E.font(c, 'Anek Bangla', 31, 700); const w = Math.min(430, c.measureText(s).width) + 50, l = side === 'right' ? x - w : side === 'center' ? x - w / 2 : x; c.fillStyle = bg;
    if (k === 'pill') { E.round(c, l, y, w, h, h / 2); c.fill(); }
    else if (k === 'ribbon') { const r = side === 'right'; c.beginPath(); if (r) { c.moveTo(x + P, y); c.lineTo(l - 24, y); c.lineTo(l, y + h / 2); c.lineTo(l - 24, y + h); c.lineTo(x + P, y + h); } else { c.moveTo(x - P, y); c.lineTo(l + w + 24, y); c.lineTo(l + w, y + h / 2); c.lineTo(l + w + 24, y + h); c.lineTo(x - P, y + h); } c.fill(); }
    else if (k === 'skew') { c.beginPath(); c.moveTo(l + 16, y); c.lineTo(l + w + 12, y); c.lineTo(l + w - 8, y + h); c.lineTo(l - 4, y + h); c.fill(); }
    else c.fillRect(l, y, w, h);
    E.one(c, s, l + w / 2, y + h / 2, { size: 31, weight: 700, color: E.on(bg), align: 'center', maxW: 430 }); return h;
  }
  function foot(c, S, W, H, k, p) {
    const b = { same: p.bg, dark: '#14181c', deep: E.mix(S.primary, '#000000', .45), main: S.primary, accent: S.accent, white: '#ffffff', line: p.bg }[k || 'same'], col = E.on(b);
    if (k === 'mid' && !E.hasQR(S)) { const m = p.bg, i = E.on(m); E.socialRow(c, S, W / 2, H - 38, W - 460, 25, i, m, 'center'); return; }
    E.footer(c, S, W, H, { bg: k === 'mid' ? null : b, color: k === 'mid' ? p.ink : col, line: k === 'line' ? E.mix(p.bg, p.ink, .3) : null });
  }
  // ছবির ওপরের দুই কোণ: এক পাশে লোগো, অন্য পাশে ট্যাগ
  function corners(c, S, W, o, y = 36) {
    const s = tagOf(S, o), r = o.logo === 'tr';
    if (o.logo === 'tl' || r) E.logo(c, S, r ? W - 40 : 40, y, 88, { anchor: r ? 'right' : 'left', plate: true, maxW: 360 });
    if (!o.tag || ['chip', 'pill', 'ribbon', 'skew'].includes(o.tag)) { const left = r || o.logo === 'none' || !['tl', 'tr'].includes(o.logo) ; tag(c, s, o.tag || 'chip', left ? P : W - P, y + 16, S, left ? 'left' : 'right'); }
  }

  // ---------- কিনারা ----------
  // ডান থেকে বাঁয়ে রেখা টানে; a = ঢেউয়ের উচ্চতা, রেখা y থেকে y+a-র মধ্যে থাকে
  function edge(c, k, W, y, a) {
    const n = 200, f = { flat: () => 0, curve: t => Math.sin(t * Math.PI), bow: t => 1 - Math.sin(t * Math.PI), wave: t => .5 + .5 * Math.sin(t * 9.4), slant: t => 1 - t, slantr: t => t, notch: t => 1 - Math.min(1, Math.abs(t - .5) * 5), peak: t => Math.min(1, Math.abs(t - .5) * 2), step: t => t < .5 ? 1 : 0, zig: t => Math.abs((t * 14) % 1 - .5) * 2, scal: t => Math.sqrt(1 - ((t * 9 % 1) * 2 - 1) ** 2), tear: t => .5 + .28 * Math.sin(t * 31) + .22 * Math.sin(t * 77 + 1) }[k] || (() => 0);
    for (let i = n; i >= 0; i--) c.lineTo(W * i / n, y + a * f(i / n));
  }
  const AMP = { flat: 0, curve: 84, bow: 84, wave: 54, slant: 120, slantr: 120, notch: 62, peak: 90, step: 66, zig: 30, scal: 42, tear: 34 };

  // ---------- বিন্যাস ----------
  const F = {
    // ছবি ওপরে, লেখা নিচে
    top(c, S, W, H, o) {
      const h0 = fh(S), a = AMP[o.edge] || 0, y = Math.round(H * ((o.r || .55) + (tallQ(W, H) ? .07 : 0)) - a * .6 - (h0 - 84) * .6), p = tone(S, o.bg), s = tagOf(S, o);
      fill(c, p, 0, 0, W, H, o.pat);
      const path = d => { c.beginPath(); c.moveTo(0, -20); c.lineTo(W, -20); edge(c, o.edge, W, y + d, a); c.closePath(); };
      if (o.trim) { path(o.trim === 2 ? 34 : 16); c.fillStyle = o.trim === 2 ? E.mix(p.bg, p.box, .55) : p.box; c.fill(); if (o.trim === 2) { path(16); c.fillStyle = p.box; c.fill(); } }
      c.save(); path(0); c.clip(); E.photo(c, S.photo, 0, 0, W, y + a); if (o.fade) E.shade(c, 0, y + a - 260, W, 261, [[0, 'rgba(0,0,0,0)'], [1, 'rgba(0,0,0,.65)']]); c.restore();
      const inset = ['tl', 'tr'].includes(o.logo), seam = { sl: 'left', sc: 'center', sr: 'right' }[o.logo], base = y + a + (o.trim ? 18 * o.trim : 0);
      corners(c, S, W, o); E.credit(c, S, W - 28, y - 26);
      let top = base + 20;
      if (seam) { E.logo(c, S, seam === 'left' ? P : seam === 'right' ? W - P : W / 2, base - 42, 84, { anchor: seam, plate: true, maxW: 380 }); top = base + 58; }
      if (o.tag === 'rule' || o.tag === 'plain') { if (s) { tag(c, s, o.tag, o.align === 'left' && o.tag === 'plain' ? P : W / 2, top, S, o.align === 'left' && o.tag === 'plain' ? 'left' : 'center', p); top += 62; } }
      const bad = area(c, S, P, top, W - P * 2, H - h0 - top - 16, p, o); foot(c, S, W, H, o.foot, p); return bad;
    },
    // লেখা ওপরে, ছবি নিচে
    low(c, S, W, H, o) {
      const h0 = fh(S), a = AMP[o.edge] || 0, y = Math.round(H * (o.r || (tallQ(W, H) ? .4 : .46)) + (h0 - 84) * .1), p = tone(S, o.bg), b = H - (o.over ? 0 : h0), s = tagOf(S, o);
      fill(c, p, 0, 0, W, H, o.pat);
      const path = d => { c.beginPath(); c.moveTo(0, b); c.lineTo(W, b); edge(c, o.edge, W, y + d, a); c.closePath(); };
      if (o.trim) { path(-16); c.fillStyle = p.box; c.fill(); }
      c.save(); path(0); c.clip(); E.photo(c, S.photo, 0, y, W, b - y); if (o.over) E.shade(c, 0, H - h0 - 150, W, h0 + 150, [[0, 'rgba(0,0,0,0)'], [.6, 'rgba(0,0,0,.7)'], [1, 'rgba(0,0,0,.85)']]); c.restore();
      let top = 142; const mid = o.logo === 'c';
      E.logo(c, S, mid ? W / 2 : o.logo === 'tl' ? P : W - P, 34, 88, { anchor: mid ? 'center' : o.logo === 'tl' ? 'left' : 'right', plate: o.bg !== 'white', maxW: 400, bg: p.bg });
      if (!mid) tag(c, s, o.tag || 'chip', o.logo === 'tl' ? W - P : P, 50, S, o.logo === 'tl' ? 'right' : 'left', p); else if (s) { tag(c, s, 'rule', W / 2, 126, S, 'center', p); top = 186; }
      const bad = area(c, S, P, top, W - P * 2, y - top - 14 + (o.edge === 'curve' ? 0 : 0), p, o);
      E.credit(c, S, W - 28, H - h0 - 28); o.over ? E.footer(c, S, W, H, { color: '#ffffff' }) : foot(c, S, W, H, o.foot, p); return bad;
    },
    // পুরো ছবির ওপর লেখার ঘর
    full(c, S, W, H, o) {
      const h0 = fh(S), p = tone(S, o.bg), k = o.k, s = tagOf(S, o); E.photo(c, S.photo, 0, 0, W, H);
      const dark = () => E.footer(c, S, W, H, { bg: k === 'side' ? null : '#14181c', color: '#ffffff' });
      if (k === 'topfade') { E.shade(c, 0, 0, W, H * .66, [[0, 'rgba(0,0,0,.9)'], [.6, 'rgba(0,0,0,.6)'], [1, 'rgba(0,0,0,0)']]); E.logo(c, S, W - P, 40, 88, { anchor: 'right', plate: true }); tag(c, s, o.tag || 'skew', P, 56, S); const bad = area(c, S, P, 156, W - P * 2, H * .36, tone(S, 'ink'), { ...o, at: 0 }); dark(); E.credit(c, S, W - 28, H - h0 - 28); return bad; }
      if (k === 'side') { const sw = W * .6; c.save(); c.globalAlpha = .93; c.beginPath(); c.moveTo(0, 0); c.lineTo(sw + (o.sl ? 70 : 0), 0); c.lineTo(sw - (o.sl ? 90 : 0), H); c.lineTo(0, H); c.clip(); fill(c, p, 0, 0, W, H, o.pat); c.restore(); E.logo(c, S, P, 44, 88, { plate: true }); tag(c, s, 'plain', P, 156, S, 'left', p); const w = sw - P - (o.sl ? 88 : 40), bad = area(c, S, P, 232, w, H - 232 - (E.hasQR(S) ? 236 : 170), p, { ...o, align: 'left' }); if (E.hasQR(S)) E.qr(c, S.url, W - 40 - 140, H - 180, 140); if (S.showDate) E.one(c, E.bnDate(S.date), P, H - 104, { size: 27, color: p.ink }); E.socialRow(c, S, P, H - 56, w, 24, p.ink, p.bg); return bad; }
      if (k === 'line') { E.shade(c, 0, H * .3, W, H * .7, [[0, 'rgba(0,0,0,0)'], [.5, 'rgba(0,0,0,.66)'], [1, 'rgba(0,0,0,.92)']]); c.strokeStyle = S.accent; c.lineWidth = 6; c.strokeRect(28, 28, W - 56, H - 56); E.logo(c, S, W / 2, 50, 90, { anchor: 'center', plate: true }); const B = meas(c, S, W - 150, H * .36, o), y = H - h0 - 40 - B.h; tag(c, s, 'pill', W / 2, y - 76, S, 'center'); const bad = put(c, B, 75, y, tone(S, 'ink'), 'center'); E.footer(c, S, W, H - 22, { color: '#ffffff', pad: 64 }); return bad; }
      const m = { box: 48, band: 0, corner: 0, ticket: 56, tilt: 0, low: 0 }[k] ?? 48, iw = W - m * 2 - (k === 'corner' ? 150 : 0), pad = 44;
      const B = meas(c, S, iw - pad * 2, H * (tallQ(W, H) ? .32 : .37), o), bh = B.h + pad * 1.5 + (o.tag === 'plain' && s ? 58 : 0), y = k === 'band' ? Math.round(H * .54 - bh * .3) : H - h0 - bh - (k === 'corner' || k === 'low' ? 0 : 34);
      E.shade(c, 0, 0, W, 220, [[0, 'rgba(0,0,0,.4)'], [1, 'rgba(0,0,0,0)']]);
      c.save(); c.shadowColor = 'rgba(0,0,0,.35)'; c.shadowBlur = 26; c.fillStyle = p.bg; c.globalAlpha = o.alpha || 1; c.beginPath();
      if (k === 'corner') c.roundRect(0, y, iw, bh + 30, [0, 70, 0, 0]); else if (k === 'low') c.roundRect(0, y, W, bh + 60, [60, 60, 0, 0]);
      else if (k === 'tilt') { c.moveTo(0, y + 46); c.lineTo(W, y - 26); c.lineTo(W, y + bh - 20); c.lineTo(0, y + bh + 44); }
      else if (k === 'ticket') { const r = 26, x2 = W - m; c.moveTo(m, y); c.lineTo(x2, y); c.arc(x2, y + bh / 2, r, -Math.PI / 2, Math.PI / 2, true); c.lineTo(x2, y + bh); c.lineTo(m, y + bh); c.arc(m, y + bh / 2, r, Math.PI / 2, -Math.PI / 2, true); }
      else c.roundRect(m, y, iw, bh, k === 'band' ? 0 : o.rad ?? 14);
      c.fill(); c.restore();
      if (o.trim) { c.fillStyle = p.box; if (k === 'band') { c.fillRect(0, y - 12, W, 12); c.fillRect(0, y + bh, W, 12); } else if (k === 'corner') c.fillRect(0, y + 70, 14, bh - 70); else c.fillRect(m, y + (o.rad === 0 ? 0 : 18), 14, bh - (o.rad === 0 ? 0 : 36)); }
      let ty = y + pad * .75; if (o.tag === 'plain' && s) { tag(c, s, 'plain', o.align === 'left' ? m + pad : m + iw / 2, ty - 6, S, o.align === 'left' ? 'left' : 'center', p); ty += 56; }
      const bad = put(c, B, m + pad, ty, p, o.align); corners(c, S, W, { ...o, tag: o.tag === 'plain' ? 'none' : o.tag }); E.credit(c, S, W - 28, 156); dark(); return bad;
    },
    // এক পাশে ছবি, অন্য পাশে লেখা
    side(c, S, W, H, o) {
      const h0 = fh(S), p = tone(S, o.bg), R = o.at2 === 'right', pw = Math.round(W * (o.r || .46)), b = H - h0, s = tagOf(S, o), sl = o.edge === 'slant' ? 110 : 0;
      fill(c, p, 0, 0, W, H, o.pat); const X = v => R ? W - v : v;
      const path = d => { c.beginPath(); c.moveTo(X(0), 0); c.lineTo(X(pw + sl / 2 + d), 0); if (o.edge === 'curve') c.quadraticCurveTo(X(pw + 130 + d), b / 2, X(pw - 40 + d), b); else c.lineTo(X(pw - sl / 2 + d), b); c.lineTo(X(0), b); c.closePath(); };
      if (o.trim) { path(16); c.fillStyle = p.box; c.fill(); } c.save(); path(0); c.clip(); E.photo(c, S.photo, R ? W - pw - 80 : 0, 0, pw + 80, b); c.restore();
      const g = pw + (o.edge === 'curve' ? 92 : sl / 2) + 40, x = R ? 44 : g, w = W - g - 44; E.logo(c, S, x, 40, 84, { plate: o.bg !== 'white', maxW: w, bg: p.bg });
      let top = 146; if (s) { tag(c, s, o.tag || 'plain', x, top, S, 'left', p); top += 72; } const bad = area(c, S, x, top, w, b - top - 24, p, { max: 72, ...o, align: 'left' }); E.credit(c, S, X(24), b - 26, R ? 'right' : 'left', pw - 60); foot(c, S, W, H, o.foot || 'deep', p); return bad;
    },
    // ফ্রেমে বাঁধা ছবি
    frame(c, S, W, H, o) {
      const h0 = fh(S), p = tone(S, o.bg), s = tagOf(S, o), k = o.k, up = o.up; fill(c, p, 0, 0, W, H, o.pat);
      const row = 132, ih = Math.round((H - h0 - row) * (tallQ(W, H) ? .6 : E.hasQR(S) ? .5 : .57)), py = up ? row : H - h0 - ih - 14, ty = up ? row + ih + 20 : row, th = H - h0 - row - ih - 40;
      const mid = o.logo === 'c'; E.logo(c, S, mid ? W / 2 : o.logo === 'tr' ? W - P : P, 30, 84, { anchor: mid ? 'center' : o.logo === 'tr' ? 'right' : 'left', plate: !['white', 'paper', 'grey'].includes(o.bg), bg: p.bg, maxW: 420 }); if (!mid) tag(c, s, o.tag || 'chip', o.logo === 'tr' ? P : W - P, 44, S, o.logo === 'tr' ? 'left' : 'right', p);
      const w = k === 'circle' || k === 'hex' ? ih : k === 'arch' ? Math.min(W - 160, ih * 1.25) : W - (k === 'wide' ? 0 : 150), x = (W - w) / 2, sh = (d = 0) => { c.beginPath(); const X = x - d, Y = py - d, w2 = w + d * 2, h2 = ih + d * 2;
        if (k === 'circle') c.arc(W / 2, py + ih / 2, ih / 2 + d, 0, TAU); else if (k === 'hex') { for (let i = 0; i < 6; i++) { const u = i / 6 * 6.2832; c.lineTo(W / 2 + Math.cos(u) * (ih / 1.8 + d), py + ih / 2 + Math.sin(u) * (ih / 1.8 + d)); } c.closePath(); }
        else if (k === 'arch') { const r = w2 / 2; c.moveTo(X, Y + h2); c.lineTo(X, Y + Math.min(r, h2 * .6)); c.ellipse(X + r, Y + Math.min(r, h2 * .6), r, Math.min(r, h2 * .6), 0, Math.PI, 0); c.lineTo(X + w2, Y + h2); c.closePath(); }
        else if (k === 'leaf') c.roundRect(X, Y, w2, h2, [120, 0, 120, 0]); else if (k === 'para') { c.moveTo(X + 70, Y); c.lineTo(X + w2, Y); c.lineTo(X + w2 - 70, Y + h2); c.lineTo(X, Y + h2); c.closePath(); } else c.roundRect(X, Y, w2, h2, k === 'round' ? 44 : 0); };
      const ph = () => { const e = k === 'hex' ? ih / 1.8 : 0; E.photo(c, S.photo, e ? W / 2 - e : x, py, e ? e * 2 : w, ih); };
      if (k === 'polaroid') { c.save(); c.translate(W / 2, py + ih / 2); c.rotate(o.rot || -.035); c.translate(-W / 2, -py - ih / 2); c.shadowColor = 'rgba(0,0,0,.35)'; c.shadowBlur = 24; c.fillStyle = '#ffffff'; c.fillRect(x + 20, py + 12, w - 40, ih - 24); c.shadowBlur = 0; E.photo(c, S.photo, x + 42, py + 34, w - 84, ih - 96); c.restore(); }
      else if (k === 'film') { c.fillStyle = '#14181c'; c.fillRect(0, py, W, ih); c.fillStyle = '#f2f2f2'; for (let a = 18; a < W; a += 62) { c.fillRect(a, py + 12, 32, 22); c.fillRect(a, py + ih - 34, 32, 22); } E.photo(c, S.photo, 46, py + 48, W - 92, ih - 96); }
      else { if (o.back) { c.save(); c.translate(o.back, Math.abs(o.back) * .8); sh(); c.fillStyle = p.box; c.fill(); c.restore(); } if (o.ring) { sh(o.ring); c.fillStyle = o.ringc === 'w' ? '#ffffff' : p.box; c.fill(); } c.save(); sh(); c.clip(); ph(); c.restore(); }
      E.credit(c, S, W / 2, py + ih - 30, 'center', 400); const bad = area(c, S, P, ty, W - P * 2, th, p, { max: 80, ...o }); foot(c, S, W, H, o.foot, p); return bad;
    },
    // উক্তি
    say(c, S, W, H, o) {
      const h0 = fh(S), p = tone(S, o.bg), k = o.k, tall = tallQ(W, H), who = S.person || S.role; const b = H - h0;
      const marks = (x, y, z, col) => { c.save(); c.translate(x, y); c.scale(z, z); c.fillStyle = col; for (const d of [0, 62]) { c.beginPath(); c.moveTo(d, 82); c.lineTo(d, 44); c.quadraticCurveTo(d + 2, 8, d + 44, 4); c.lineTo(d + 44, 20); c.quadraticCurveTo(d + 26, 24, d + 25, 42); c.lineTo(d + 46, 42); c.lineTo(d + 46, 82); c.fill(); } c.restore(); };
      const name = (x, y, w, al, q = p) => { E.one(c, S.person, x, y + 24, { size: 40, weight: 800, color: q.hot, align: al, maxW: w }); E.one(c, S.role, x, y + 70, { size: 27, weight: 500, color: q.sub, align: al, maxW: w }); };
      const circ = (x, y, r) => { c.fillStyle = p.box; c.beginPath(); c.arc(x, y, r + 12, 0, TAU); c.fill(); c.save(); c.beginPath(); c.arc(x, y, r, 0, TAU); c.clip(); E.photo(c, S.photo, x - r, y - r, r * 2, r * 2); c.restore(); };
      const o2 = { ...o, nosub: true, max: (o.max || 72) * (tall ? 1.35 : 1) }; let bad;
      if (k === 'fullcard') { E.photo(c, S.photo, 0, 0, W, H); const B = meas(c, S, W - 200, H * .3, o2), bh = B.h + 90 + (who ? 118 : 0), y = b - bh - 30; c.fillStyle = p.bg; E.round(c, 48, y, W - 96, bh, 20); c.fill(); c.fillStyle = p.box; c.beginPath(); c.arc(128, y, 52, 0, TAU); c.fill(); marks(96, y - 27, .6, E.on(p.box)); bad = put(c, B, 100, y + 62, p, 'left'); if (who) name(100, y + 82 + B.h, W - 200, 'left'); E.logo(c, S, W - 40, 36, 86, { anchor: 'right', plate: true }); E.footer(c, S, W, H, { bg: '#14181c', color: '#ffffff' }); return bad; }
      fill(c, p, 0, 0, W, H, o.pat);
      if (k === 'top') { const r = tall ? 250 : E.hasQR(S) ? 130 : 160; circ(W / 2, 60 + r, r); E.logo(c, S, P, 40, 78, { plate: true, maxW: 270 }); const y = 60 + r * 2 + 40; marks(W / 2 - 46, y, .8, p.box); bad = area(c, S, P, y + 84, W - P * 2, b - y - 84 - (who ? 124 : 20), p, { ...o2, align: 'center' }); if (who) name(W / 2, b - 112, W - P * 2, 'center'); }
      if (k === 'left' || k === 'right') { const r = tall ? 230 : 185, L = k === 'left', cx = L ? r + 50 : W - r - 50, x = L ? r * 2 + 110 : 56, w = W - r * 2 - 166; circ(cx, b / 2 - 10, r); E.logo(c, S, L ? W - 48 : 48, 40, 82, { anchor: L ? 'right' : 'left', plate: true }); marks(x, 150, .8, p.box); bad = area(c, S, x, 236, w, b - 236 - (who ? 148 : 20), p, { ...o2, align: 'left', at: .2 }); if (who) name(x, b - 126, w, 'left'); }
      if (k === 'bubble') { const r = 118, y0 = 150, bh = b - y0 - r * 2 - 74, q = tone(S, o.bg === 'white' ? 'tint' : 'white'); c.fillStyle = q.bg; E.round(c, P, y0, W - P * 2, bh, 46); c.fill(); c.beginPath(); c.moveTo(170, y0 + bh - 4); c.lineTo(290, y0 + bh - 4); c.lineTo(190, y0 + bh + 58); c.fill(); E.logo(c, S, W - P, 40, 84, { anchor: 'right', plate: true }); marks(P, 48, .85, p.box); bad = area(c, S, P + 44, y0 + 26, W - P * 2 - 88, bh - 52, q, { ...o2, align: 'left' }); circ(P + r + 12, b - r - 16, r); if (who) name(P + r * 2 + 60, b - r - 58, W - r * 2 - 180, 'left'); }
      if (k === 'low') { const y = Math.round(H * (tall ? .42 : .5)); E.photo(c, S.photo, 0, y, W, b - y); E.shade(c, 0, y - 1, W, 210, [[0, p.bg], [1, p.bg + '00']]); marks(P, 48, .9, p.box); E.logo(c, S, W - P, 42, 84, { anchor: 'right', plate: true }); bad = area(c, S, P, 146, W - P * 2, y - 126, p, { ...o2, align: 'left', at: .1 }); if (who) { const bw = W * .62; c.fillStyle = p.box; c.fillRect(0, b - 134, bw, 114); const i = E.on(p.box); E.one(c, S.person, P, b - 98, { size: 40, weight: 800, color: i, maxW: bw - 90 }); E.one(c, S.role, P, b - 52, { size: 27, color: i, maxW: bw - 90 }); } }
      if (k === 'big') { marks(P - 20, 30, 5.6, E.mix(p.bg, p.ink, .1)); const r = 112; E.logo(c, S, W - P, 42, 84, { anchor: 'right', plate: true }); bad = area(c, S, P, 160, W - P * 2, b - 160 - r * 2 - 50, p, { ...o2, max: tall ? 116 : 86, align: 'left' }); circ(P + r + 12, b - r - 22, r); if (who) name(P + r * 2 + 56, b - r - 64, W - r * 2 - 180, 'left'); }
      if (k === 'half') { const pw = W * .42, L = o.at2 !== 'right', x = L ? pw + 50 : 50, w = W - pw - 98; E.photo(c, S.photo, L ? 0 : W - pw, 0, pw, b); c.fillStyle = p.box; c.fillRect(L ? pw - 6 : W - pw - 6, 0, 12, b); E.logo(c, S, x, 40, 82, { plate: true, maxW: w }); marks(x, 156, .75, p.box); bad = area(c, S, x, 240, w, b - 240 - (who ? 150 : 20), p, { ...o2, max: 66, align: 'left', at: .1 }); if (who) { c.fillStyle = p.box; c.fillRect(x, b - 138, 90, 7); name(x, b - 122, w, 'left'); } }
      foot(c, S, W, H, o.foot || 'deep', p); return bad;
    },
    // বড় সংখ্যা
    num(c, S, W, H, o) {
      const h0 = fh(S), b = H - h0, p = tone(S, o.bg), k = o.k, s = tagOf(S, o); fill(c, p, 0, 0, W, H, o.pat); let bad;
      const big = (x, y, w, h, col, al = 'left') => { if (!S.number) return; let z = h * 1.15; E.font(c, 'Anek Bangla', z, 800); while (z > 40 && c.measureText(S.number).width > w) E.font(c, 'Anek Bangla', z -= 3, 800); c.textAlign = al; c.textBaseline = 'alphabetic'; c.fillStyle = col; c.fillText(S.number, x, y + h / 2 + z * .33); c.textAlign = 'left'; };
      if (k === 'circle') { const y = H * .5, r = 176; E.photo(c, S.photo, 0, 0, W, y); c.fillStyle = p.bg; c.beginPath(); c.arc(W / 2, y, r + 16, 0, TAU); c.fill(); c.fillStyle = p.box; c.beginPath(); c.arc(W / 2, y, r, 0, TAU); c.fill(); big(W / 2, y - 80, r * 1.65, 160, E.on(p.box), 'center'); corners(c, S, W, { ...o, logo: 'tl' }); bad = area(c, S, P, y + r + 26, W - P * 2, b - y - r - 40, p, { max: 66, ...o }); }
      if (k === 'side') { const pw = W * .4; E.photo(c, S.photo, W - pw, 0, pw, b); c.fillStyle = p.box; c.fillRect(W - pw - 6, 0, 12, b); E.logo(c, S, 48, 40, 84, { plate: true, maxW: 480 }); const w = W - pw - 96; tag(c, s, 'plain', 48, 146, S, 'left', p); big(48, 214, w, 240, p.hot); bad = area(c, S, 48, 476, w, b - 500, p, { max: 64, ...o, align: 'left', at: 0 }); }
      if (k === 'over') { E.photo(c, S.photo, 0, 0, W, H); E.shade(c, 0, 0, W, H, [[0, 'rgba(0,0,0,.45)'], [1, 'rgba(0,0,0,.88)']]); const q = tone(S, 'ink'); E.logo(c, S, W / 2, 44, 88, { anchor: 'center', plate: true }); big(W / 2, H * .22, W - 120, H * .28, q.hot, 'center'); bad = area(c, S, P, H * .54, W - P * 2, b - H * .54 - 20, q, { max: 78, ...o }); E.footer(c, S, W, H, { color: '#ffffff', line: 'rgba(255,255,255,.3)' }); return bad; }
      if (k === 'card') { E.logo(c, S, P, 40, 84, { plate: true }); tag(c, s, o.tag || 'chip', W - P, 54, S, 'right'); const y = 160, h = (b - y) * .42; c.fillStyle = p.box; c.fillRect(P, y, W * .52, h); big(P + 30, y + h * .1, W * .52 - 60, h * .8, E.on(p.box)); E.photo(c, S.photo, P + W * .52, y, W - P * 2 - W * .52, h); bad = area(c, S, P, y + h + 24, W - P * 2, b - y - h - 40, p, { max: 76, ...o, align: 'left' }); }
      foot(c, S, W, H, o.foot || 'deep', p); return bad;
    },
    // দুই ছবি
    duo(c, S, W, H, o) {
      const h0 = fh(S), b = H - h0, p = tone(S, o.bg), k = o.k, s = tagOf(S, o); fill(c, p, 0, 0, W, H, o.pat); const y = Math.round(H * (tallQ(W, H) ? .6 : E.hasQR(S) ? .52 : .56)); let top = y + 20;
      if (k === 'flat') { E.photo(c, S.photo, 0, 0, W / 2 - 5, y, 'প্রথম ছবি'); E.photo(c, S.photo2, W / 2 + 5, 0, W / 2 - 5, y, 'দ্বিতীয় ছবি'); }
      if (k === 'stack') { E.photo(c, S.photo, 0, 0, W, y / 2 - 5, 'প্রথম ছবি'); E.photo(c, S.photo2, 0, y / 2 + 5, W, y / 2 - 5, 'দ্বিতীয় ছবি'); }
      if (k === 'inset') { E.photo(c, S.photo, 0, 0, W, y, 'প্রথম ছবি'); const r = 158, x = W - r - 60; c.fillStyle = p.box; c.beginPath(); c.arc(x, y - r * .72, r + 12, 0, TAU); c.fill(); c.save(); c.beginPath(); c.arc(x, y - r * .72, r, 0, TAU); c.clip(); E.photo(c, S.photo2, x - r, y - r * 1.72, r * 2, r * 2, 'দ্বিতীয় ছবি'); c.restore(); top = y + r * .3 + 22; }
      if (k === 'cards') { for (const [q, x, a, l] of [[S.photo, 60, -.03, 'প্রথম ছবি'], [S.photo2, W / 2 + 6, .03, 'দ্বিতীয় ছবি']]) { const w = W / 2 - 66, h = y - 170; c.save(); c.translate(x + w / 2, 146 + h / 2); c.rotate(a); c.fillStyle = '#ffffff'; c.shadowColor = 'rgba(0,0,0,.3)'; c.shadowBlur = 20; c.fillRect(-w / 2, -h / 2, w, h); c.shadowBlur = 0; E.photo(c, q, -w / 2 + 14, -h / 2 + 14, w - 28, h - 28, l); if (q) q.last && (q.last.x += 0); c.restore(); } }
      if (k === 'flat' || k === 'stack') { c.fillStyle = p.box; c.beginPath(); c.arc(W / 2, y / 2, 56, 0, TAU); c.fill(); c.strokeStyle = '#ffffff'; c.lineWidth = 8; c.stroke(); c.strokeStyle = E.on(p.box); c.lineWidth = 7; c.lineCap = 'round'; c.beginPath(); for (const d of [-1, 1]) { c.moveTo(W / 2 - 24 * d, y / 2 - 11 * d); c.lineTo(W / 2 + 24 * d, y / 2 - 11 * d); c.lineTo(W / 2 + 10 * d, y / 2 - 24 * d); } c.stroke(); }
      corners(c, S, W, { ...o, logo: o.logo || 'tl' }); E.credit(c, S, 28, y - 28, 'left'); const bad = area(c, S, P, top, W - P * 2, b - top - 14, p, { max: 80, ...o }); foot(c, S, W, H, o.foot || 'deep', p); return bad;
    },
    // শুধু লেখা
    text(c, S, W, H, o) {
      const h0 = fh(S), b = H - h0, p = tone(S, o.bg), k = o.k, s = tagOf(S, o); fill(c, p, 0, 0, W, H, o.pat); let q = p, x = P, y = 160, w = W - P * 2, h = b - 180;
      if (k === 'card') { q = tone(S, o.in || 'white'); c.fillStyle = 'rgba(0,0,0,.16)'; E.round(c, 62, 172, W - 108, b - 200, 30); c.fill(); c.fillStyle = q.bg; E.round(c, 48, 156, W - 96, b - 196, 30); c.fill(); x = 100; w = W - 200; y = 196; h = b - 276; }
      if (k === 'tape') { for (const [ty, a] of [[190, -.06], [b - 80, .05]]) { c.save(); c.translate(W / 2, ty); c.rotate(a); c.fillStyle = S.accent; c.fillRect(-W, -40, W * 2, 80); E.font(c, 'Anek Bangla', 42, 800); c.fillStyle = E.on(S.accent); c.textBaseline = 'alphabetic'; const l = (s || 'জরুরি') + '   •   '; const lw = c.measureText(l).width; for (let i = -W * .8; i < W; i += lw) c.fillText(l, i, 15); c.restore(); } y = 270; h = b - 420; }
      if (k === 'frame') { c.strokeStyle = p.box; c.lineWidth = 12; c.strokeRect(40, 40, W - 80, b - 60); c.lineWidth = 3; c.strokeRect(60, 60, W - 120, b - 100); x = 110; w = W - 220; y = 200; h = b - 260; }
      if (k === 'half') { const m = Math.round(b * .3); fill(c, tone(S, o.in || 'solid'), 0, 0, W, m, 'lines'); y = m + 24; h = b - m - 40; }
      if (k === 'note') { c.fillStyle = '#d9534a'; c.fillRect(118, 0, 4, b); x = 156; w = W - 210; y = 170; h = b - 190; }
      if (k === 'corner') { c.fillStyle = p.box; for (const [a, d, e, f] of [[0, 0, 1, 1], [W, b, -1, -1]]) { c.beginPath(); c.moveTo(a, d); c.lineTo(a + 300 * e, d); c.lineTo(a, d + 300 * f); c.fill(); } y = 190; h = b - 260; }
      const mid = k !== 'note'; E.logo(c, S, mid ? W / 2 : W - P, k === 'half' ? b * .15 - 50 : k === 'frame' ? 84 : k === 'card' ? 36 : 40, k === 'half' ? 100 : 88, { anchor: mid ? 'center' : 'right', plate: !['white', 'paper'].includes(o.bg) || k === 'half', bg: p.bg, maxW: 520 });
      if (k !== 'tape' && s) { if (k === 'note') tag(c, s, 'plain', x, 58, S, 'left', p); else { tag(c, s, o.tag || 'chip', W / 2, y, S, 'center', q); y += 78; h -= 78; } }
      const bad = area(c, S, x, y, w, h, q, { max: 100, ...o }); foot(c, S, W, H, o.foot || 'deep', p); return bad;
    }
  };

  const SPECS = [
    { id: 't-curve', name: 'বাঁকা ঢাল', cat: 'news', f: 'top', edge: 'curve', bg: 'solid', trim: 1, logo: 'tl', align: 'center', foot: 'deep' },
    { id: 't-wave', name: 'ঢেউ', cat: 'news', f: 'top', edge: 'wave', bg: 'white', trim: 2, logo: 'tr', tag: 'pill', align: 'center', foot: 'main' },
    { id: 't-slant', name: 'কোনাকুনি', cat: 'news', f: 'top', edge: 'slant', bg: 'ink', trim: 1, logo: 'tr', tag: 'skew', align: 'left', deco: 'bar', foot: 'main' },
    { id: 't-peak', name: 'ভি আকৃতি', cat: 'news', f: 'top', edge: 'notch', bg: 'solid', pat: 'dots', logo: 'tl', align: 'center', foot: 'deep' },
    { id: 't-zig', name: 'করাত কিনারা', cat: 'feature', f: 'top', edge: 'zig', bg: 'accent', logo: 'tl', tag: 'plain', align: 'center', foot: 'main' },
    { id: 't-tear', name: 'ছেঁড়া কাগজ', cat: 'feature', f: 'top', edge: 'tear', bg: 'paper', logo: 'tl', tag: 'rule', align: 'center', deco: 'mark', foot: 'line' },
    { id: 't-scal', name: 'ঝালর', cat: 'feature', f: 'top', edge: 'scal', bg: 'tint', trim: 1, logo: 'sc', tag: 'pill', align: 'center', foot: 'main' },
    { id: 't-step', name: 'সিঁড়ি', cat: 'news', f: 'top', edge: 'step', bg: 'deep', trim: 1, logo: 'tr', align: 'left', foot: 'main' },
    { id: 't-bow', name: 'ধনুক', cat: 'news', f: 'top', edge: 'bow', bg: 'white', trim: 1, logo: 'sc', tag: 'ribbon', align: 'center', foot: 'dark' },
    { id: 't-roof', name: 'চালা', cat: 'news', f: 'top', edge: 'peak', bg: 'solid', pat: 'rays', logo: 'tl', align: 'center', deco: 'under', foot: 'dark' },
    { id: 't-mark', name: 'হাইলাইটার', cat: 'news', f: 'top', edge: 'flat', bg: 'white', logo: 'tl', tag: 'plain', align: 'left', deco: 'mark', foot: 'line' },
    { id: 't-strip', name: 'সারি ফিতা', cat: 'news', f: 'top', edge: 'flat', bg: 'grey', logo: 'tr', align: 'left', deco: 'strip', foot: 'dark' },
    { id: 't-frame', name: 'ঘেরা শিরোনাম', cat: 'news', f: 'top', edge: 'flat', bg: 'tint', logo: 'sc', align: 'center', deco: 'box', foot: 'main', r: .5 },
    { id: 't-side', name: 'দাগ টানা', cat: 'news', f: 'top', edge: 'flat', bg: 'white', trim: 1, logo: 'sr', tag: 'ribbon', align: 'left', deco: 'bar', foot: 'dark' },
    { id: 't-grid', name: 'ছক কাটা', cat: 'news', f: 'top', edge: 'slantr', bg: 'deep', pat: 'grid', logo: 'tl', tag: 'skew', align: 'center', foot: 'accent' },
    { id: 't-line', name: 'মাঝে বিভাগ', cat: 'news', f: 'top', edge: 'flat', bg: 'solid', logo: 'tl', tag: 'rule', align: 'center', foot: 'dark', fade: 1 },
    { id: 't-soft', name: 'নরম আভা', cat: 'feature', f: 'top', edge: 'curve', bg: 'soft', pat: 'blobs', logo: 'tr', tag: 'pill', align: 'center', foot: 'same' },
    { id: 't-tri', name: 'ত্রিকোণ নকশা', cat: 'feature', f: 'top', edge: 'slant', bg: 'accent', pat: 'tri', logo: 'tr', tag: 'chip', align: 'left', foot: 'main' },
    { id: 't-ink', name: 'কালো বার', cat: 'news', f: 'top', edge: 'flat', bg: 'ink', trim: 1, logo: 'sl', tag: 'skew', align: 'left', deco: 'under', foot: 'accent' },
    { id: 't-ring', name: 'বলয়', cat: 'news', f: 'top', edge: 'bow', bg: 'solid', pat: 'rings', logo: 'tr', tag: 'pill', align: 'left', foot: 'deep' },
    { id: 'b-red', name: 'ব্রেকিং ফিতা', cat: 'breaking', f: 'top', edge: 'flat', bg: 'solid', trim: 1, logo: 'tr', tag: 'ribbon', align: 'left', foot: 'dark', r: .5 },
    { id: 'b-wave', name: 'ব্রেকিং করাত', cat: 'breaking', f: 'top', edge: 'zig', bg: 'ink', trim: 1, logo: 'tl', tag: 'rule', align: 'center', foot: 'main', r: .5 },
    { id: 'l-flat', name: 'ওপরে শিরোনাম', cat: 'news', f: 'low', edge: 'flat', bg: 'solid', trim: 1, logo: 'tr', align: 'left', foot: 'dark' },
    { id: 'l-curve', name: 'উল্টো বাঁক', cat: 'news', f: 'low', edge: 'bow', bg: 'white', trim: 1, logo: 'c', align: 'center', foot: 'main' },
    { id: 'l-wave', name: 'ওপরে ঢেউ', cat: 'feature', f: 'low', edge: 'wave', bg: 'tint', trim: 1, logo: 'tl', tag: 'pill', align: 'center', foot: 'main' },
    { id: 'l-slant', name: 'ওপরে কোনাকুনি', cat: 'news', f: 'low', edge: 'slant', bg: 'ink', trim: 1, logo: 'tr', tag: 'ribbon', align: 'left', foot: 'main' },
    { id: 'l-tear', name: 'ছেঁড়া শিরোনাম', cat: 'feature', f: 'low', edge: 'tear', bg: 'paper', logo: 'tl', align: 'left', deco: 'mark', over: 1 },
    { id: 'l-note', name: 'ওপরে নোট', cat: 'feature', f: 'low', edge: 'flat', bg: 'accent', pat: 'dots', logo: 'c', align: 'center', over: 1 },
    { id: 'l-bar', name: 'ওপরে দাগ', cat: 'news', f: 'low', edge: 'flat', bg: 'white', logo: 'tl', tag: 'skew', align: 'left', deco: 'bar', foot: 'dark' },
    { id: 'l-zig', name: 'ওপরে করাত', cat: 'feature', f: 'low', edge: 'zig', bg: 'soft', logo: 'tr', tag: 'pill', align: 'center', foot: 'main' },
    { id: 'l-deep', name: 'গভীর রং', cat: 'news', f: 'low', edge: 'notch', bg: 'deep', pat: 'lines', logo: 'c', align: 'center', over: 1 },
    { id: 'l-break', name: 'ব্রেকিং ওপরে', cat: 'breaking', f: 'low', edge: 'slantr', bg: 'solid', pat: 'lines', trim: 1, logo: 'tr', tag: 'ribbon', align: 'left', foot: 'dark' },
    { id: 'l-strip', name: 'ওপরে ফিতা', cat: 'news', f: 'low', edge: 'flat', bg: 'grey', logo: 'tr', align: 'left', deco: 'strip', foot: 'main' },
    { id: 'f-box', name: 'ভাসমান বাক্স', cat: 'news', f: 'full', k: 'box', bg: 'white', logo: 'tl', align: 'center' },
    { id: 'f-boxp', name: 'রঙিন বাক্স', cat: 'news', f: 'full', k: 'box', bg: 'solid', logo: 'tr', tag: 'pill', align: 'left', trim: 1, rad: 0 },
    { id: 'f-glass', name: 'কাচের পাত', cat: 'news', f: 'full', k: 'box', bg: 'ink', alpha: .8, logo: 'tl', tag: 'plain', align: 'center', rad: 30 },
    { id: 'f-band', name: 'মাঝের পাত', cat: 'news', f: 'full', k: 'band', bg: 'solid', trim: 1, logo: 'tl', align: 'center' },
    { id: 'f-bandw', name: 'সাদা পাত', cat: 'feature', f: 'full', k: 'band', bg: 'white', alpha: .93, logo: 'tr', tag: 'plain', align: 'center', deco: 'mark' },
    { id: 'f-corner', name: 'কোণের বাক্স', cat: 'news', f: 'full', k: 'corner', bg: 'solid', logo: 'tr', align: 'left' },
    { id: 'f-cornerw', name: 'কোণে সাদা', cat: 'news', f: 'full', k: 'corner', bg: 'white', trim: 1, logo: 'tl', tag: 'plain', align: 'left' },
    { id: 'f-ticket', name: 'টিকিট', cat: 'feature', f: 'full', k: 'ticket', bg: 'accent', logo: 'tl', align: 'center' },
    { id: 'f-tilt', name: 'হেলানো পাত', cat: 'breaking', f: 'full', k: 'tilt', bg: 'solid', logo: 'tr', tag: 'ribbon', align: 'center' },
    { id: 'f-low', name: 'উঠে আসা পাত', cat: 'news', f: 'full', k: 'low', bg: 'white', logo: 'tr', tag: 'plain', align: 'center' },
    { id: 'f-top', name: 'ওপর থেকে ছায়া', cat: 'news', f: 'full', k: 'topfade', align: 'left' },
    { id: 'f-topm', name: 'ছায়ায় হাইলাইট', cat: 'news', f: 'full', k: 'topfade', tag: 'pill', align: 'left', deco: 'mark' },
    { id: 'f-line', name: 'রেখার ফ্রেম', cat: 'feature', f: 'full', k: 'line', align: 'center' },
    { id: 'f-side', name: 'পাশের পর্দা', cat: 'news', f: 'full', k: 'side', bg: 'solid', sl: 1 },
    { id: 'f-sidew', name: 'সাদা পর্দা', cat: 'feature', f: 'full', k: 'side', bg: 'white', deco: 'under' },
    { id: 's-left', name: 'বাঁয়ে ছবি', cat: 'news', f: 'side', bg: 'white', trim: 1, deco: 'under' },
    { id: 's-right', name: 'ডানে ছবি', cat: 'news', f: 'side', at2: 'right', bg: 'solid', trim: 1, foot: 'dark' },
    { id: 's-slant', name: 'পাশে কোনাকুনি', cat: 'news', f: 'side', edge: 'slant', bg: 'ink', trim: 1, tag: 'chip', foot: 'main' },
    { id: 's-slantr', name: 'ডানে কোনাকুনি', cat: 'news', f: 'side', at2: 'right', edge: 'slant', bg: 'tint', trim: 1, tag: 'skew', foot: 'main' },
    { id: 's-curve', name: 'পাশে বাঁক', cat: 'feature', f: 'side', edge: 'curve', bg: 'solid', trim: 1, pat: 'dots', r: .4 },
    { id: 's-curver', name: 'ডানে বাঁক', cat: 'feature', f: 'side', at2: 'right', edge: 'curve', bg: 'paper', trim: 1, r: .4, deco: 'mark', foot: 'main' },
    { id: 's-accent', name: 'উজ্জ্বল পাশ', cat: 'feature', f: 'side', bg: 'accent', pat: 'tri', at2: 'right', foot: 'main' },
    { id: 's-break', name: 'ব্রেকিং পাশে', cat: 'breaking', f: 'side', edge: 'slant', bg: 'solid', pat: 'lines', tag: 'chip', trim: 1, foot: 'dark' },
    { id: 'p-round', name: 'গোলানো ফ্রেম', cat: 'feature', f: 'frame', k: 'round', bg: 'tint', pat: 'blobs', logo: 'tl', tag: 'pill', align: 'center', foot: 'same' },
    { id: 'p-roundu', name: 'ওপরে ফ্রেম', cat: 'news', f: 'frame', k: 'round', up: 1, bg: 'white', logo: 'tl', align: 'center', foot: 'main' },
    { id: 'p-ring', name: 'মোটা ফ্রেম', cat: 'news', f: 'frame', k: 'rect', up: 1, ring: 16, bg: 'deep', logo: 'tr', align: 'left', foot: 'dark' },
    { id: 'p-back', name: 'ছায়া ফ্রেম', cat: 'feature', f: 'frame', k: 'rect', back: 22, bg: 'paper', logo: 'tl', tag: 'skew', align: 'left', foot: 'main' },
    { id: 'p-pola', name: 'পোলারয়েড', cat: 'feature', f: 'frame', k: 'polaroid', up: 1, bg: 'solid', pat: 'dots', logo: 'tl', align: 'center', foot: 'deep' },
    { id: 'p-polb', name: 'হেলানো ছবি', cat: 'feature', f: 'frame', k: 'polaroid', rot: .035, bg: 'accent', logo: 'c', align: 'center', foot: 'main' },
    { id: 'p-circle', name: 'বৃত্তে ছবি', cat: 'feature', f: 'frame', k: 'circle', up: 1, ring: 14, bg: 'solid', pat: 'rays', logo: 'tl', align: 'center', foot: 'deep' },
    { id: 'p-circlew', name: 'সাদায় বৃত্ত', cat: 'feature', f: 'frame', k: 'circle', ring: 12, bg: 'white', logo: 'tr', tag: 'pill', align: 'center', foot: 'main' },
    { id: 'p-arch', name: 'খিলান', cat: 'feature', f: 'frame', k: 'arch', ring: 12, bg: 'tint', logo: 'tl', align: 'center', foot: 'main' },
    { id: 'p-archu', name: 'গাঢ় খিলান', cat: 'feature', f: 'frame', k: 'arch', up: 1, ring: 10, bg: 'deep', logo: 'tr', tag: 'pill', align: 'center', foot: 'dark' },
    { id: 'p-hex', name: 'ষড়ভুজ', cat: 'feature', f: 'frame', k: 'hex', up: 1, ring: 14, bg: 'ink', pat: 'grid', logo: 'tl', align: 'center', foot: 'main' },
    { id: 'p-leaf', name: 'পাতা ফ্রেম', cat: 'feature', f: 'frame', k: 'leaf', up: 1, back: -18, bg: 'white', logo: 'tr', align: 'left', deco: 'bar', foot: 'main' },
    { id: 'p-para', name: 'হেলানো ফ্রেম', cat: 'news', f: 'frame', k: 'para', ring: 14, bg: 'solid', pat: 'lines', logo: 'tl', tag: 'skew', align: 'center', foot: 'dark' },
    { id: 'p-film', name: 'ফিল্মের ফিতা', cat: 'feature', f: 'frame', k: 'film', up: 1, bg: 'accent', logo: 'tl', tag: 'plain', align: 'center', foot: 'dark' },
    { id: 'q-top', name: 'ওপরে মুখ', cat: 'quote', person: true, f: 'say', k: 'top', bg: 'solid', pat: 'rings' },
    { id: 'q-topw', name: 'সাদা উক্তি', cat: 'quote', person: true, f: 'say', k: 'top', bg: 'white', foot: 'main' },
    { id: 'q-left', name: 'বাঁয়ে মুখ', cat: 'quote', person: true, f: 'say', k: 'left', bg: 'tint', foot: 'main' },
    { id: 'q-right', name: 'ডানে মুখ', cat: 'quote', person: true, f: 'say', k: 'right', bg: 'deep', pat: 'dots', foot: 'dark' },
    { id: 'q-bub', name: 'কথার বুদ্‌বুদ', cat: 'quote', person: true, f: 'say', k: 'bubble', bg: 'solid', pat: 'dots' },
    { id: 'q-bubw', name: 'হালকা বুদ্‌বুদ', cat: 'quote', person: true, f: 'say', k: 'bubble', bg: 'white', foot: 'main' },
    { id: 'q-low', name: 'নিচে বক্তা', cat: 'quote', person: true, f: 'say', k: 'low', bg: 'paper', foot: 'dark' },
    { id: 'q-lowd', name: 'গাঢ় উক্তি', cat: 'quote', person: true, f: 'say', k: 'low', bg: 'ink', foot: 'main' },
    { id: 'q-big', name: 'বড় উদ্ধৃতি', cat: 'quote', person: true, f: 'say', k: 'big', bg: 'accent', foot: 'main' },
    { id: 'q-bigd', name: 'গভীর উদ্ধৃতি', cat: 'quote', person: true, f: 'say', k: 'big', bg: 'deep', deco: 'mark', foot: 'dark' },
    { id: 'q-card', name: 'ছবিতে উক্তি', cat: 'quote', person: true, f: 'say', k: 'fullcard', bg: 'white' },
    { id: 'q-half', name: 'আধাআধি উক্তি', cat: 'quote', person: true, f: 'say', k: 'half', at2: 'right', bg: 'white', foot: 'main' },
    { id: 'n-circle', name: 'বৃত্তে সংখ্যা', cat: 'number', number: true, f: 'num', k: 'circle', bg: 'white', align: 'center', foot: 'main' },
    { id: 'n-side', name: 'পাশে সংখ্যা', cat: 'number', number: true, f: 'num', k: 'side', bg: 'solid', pat: 'lines', foot: 'dark' },
    { id: 'n-over', name: 'ছবিতে সংখ্যা', cat: 'number', number: true, f: 'num', k: 'over', align: 'center' },
    { id: 'n-card', name: 'সংখ্যার ঘর', cat: 'number', number: true, f: 'num', k: 'card', bg: 'tint', foot: 'main' },
    { id: 'n-dark', name: 'গাঢ় সংখ্যা', cat: 'number', number: true, f: 'num', k: 'circle', bg: 'ink', align: 'center', foot: 'main' },
    { id: 'd-flat', name: 'মুখোমুখি', cat: 'duo', second: true, f: 'duo', k: 'flat', bg: 'solid', align: 'center', foot: 'dark' },
    { id: 'd-stack', name: 'ওপর-নিচ', cat: 'duo', second: true, f: 'duo', k: 'stack', bg: 'white', align: 'center', logo: 'tr', foot: 'main' },
    { id: 'd-inset', name: 'বৃত্তে দ্বিতীয় ছবি', cat: 'duo', second: true, f: 'duo', k: 'inset', bg: 'deep', align: 'left', foot: 'dark' },
    { id: 'd-cards', name: 'দুই পোলারয়েড', cat: 'duo', second: true, f: 'duo', k: 'cards', bg: 'tint', pat: 'dots', align: 'center', foot: 'main' },
    { id: 'x-card', name: 'ঘোষণা', cat: 'text', nophoto: true, f: 'text', k: 'card', bg: 'solid', pat: 'rays', align: 'center' },
    { id: 'x-tape', name: 'সতর্কতার ফিতা', cat: 'breaking', nophoto: true, f: 'text', k: 'tape', bg: 'ink', align: 'center', foot: 'main' },
    { id: 'x-frame', name: 'দুই দাগের ফ্রেম', cat: 'text', nophoto: true, f: 'text', k: 'frame', bg: 'white', tag: 'rule', align: 'center', foot: 'main' },
    { id: 'x-half', name: 'রঙিন মাথা', cat: 'text', nophoto: true, f: 'text', k: 'half', bg: 'white', tag: 'rule', align: 'center', foot: 'dark' },
    { id: 'x-note', name: 'খাতার পাতা', cat: 'text', nophoto: true, f: 'text', k: 'note', bg: 'paper', pat: 'rule', align: 'left', deco: 'mark', foot: 'line' },
    { id: 'x-corner', name: 'কোণে ত্রিভুজ', cat: 'text', nophoto: true, f: 'text', k: 'corner', bg: 'tint', align: 'center', foot: 'main' },
    { id: 'x-strip', name: 'ফিতায় ঘোষণা', cat: 'text', nophoto: true, f: 'text', k: 'plain', bg: 'deep', pat: 'dots', align: 'center', deco: 'strip', foot: 'dark' },
    { id: 'x-accent', name: 'উজ্জ্বল ঘোষণা', cat: 'text', nophoto: true, f: 'text', k: 'plain', bg: 'accent', pat: 'blobs', tag: 'plain', align: 'center', deco: 'box', foot: 'main' }
  ];
  return SPECS.map(o => ({ ...o, draw: (c, S, W, H) => F[o.f](c, S, W, H, o) }));
})();
TEMPLATES.push(...MORE_TEMPLATES);
/* বাছাইয়ের বিভাগ */
const TPL_CATS = { fb: 'ফেসবুক', news: 'খবর', breaking: 'ব্রেকিং', quote: 'উক্তি', feature: 'ফিচার', number: 'সংখ্যা', duo: 'দুই ছবি', text: 'শুধু লেখা' };
