/* প্রতিটি টেমপ্লেট: draw(c, S, W, H) — c ক্যানভাস, S কার্ডের তথ্য।
   নতুন টেমপ্লেট যোগ করতে এই তালিকায় আরেকটি {id, name, draw} বসালেই হবে।
   draw মিথ্যা নয় এমন কিছু ফেরত দিলে বোঝায় লেখা জায়গায় ধরেনি। */
const TEMPLATES = (() => {
  const E = Engine, P = 56;
  const head = (c, S, o) => E.fit(c, S.title, { fam: S.font, scale: S.scale, ...o });
  // শিরোনাম + ছোট লেখা একসঙ্গে মাপে
  function block(c, S, w, h, max, o = {}) {
    const sub = S.sub ? E.fit(c, S.sub, { fam: 'Anek Bangla', weight: 500, w, h: Math.min(h * .34, 130), max: 34, min: 24, lh: 1.35 }) : null;
    const gap = sub ? 14 : 0, t = head(c, S, { w, h: h - (sub ? sub.h + gap : 0), max, ...o });
    return { t, sub, gap, h: t.h + (sub ? sub.h + gap : 0), bad: t.clipped || (sub && sub.clipped) };
  }
  function put(c, b, x, y, o) {
    E.lines(c, b.t, x, y, o);
    if (b.sub) E.lines(c, b.sub, x, y + b.t.h + b.gap, { color: o.sub || o.color, hot: o.sub || o.color, align: o.align });
    return b.bad;
  }

  return [
    { id: 'panel', name: 'রঙিন প্যানেল', cat: 'news', draw(c, S, W, H) {
      const fh = E.footH(S), ph = Math.round(H * (H > W * 1.5 ? .6 : .55)), bg = S.primary, ink = E.on(bg);
      E.photo(c, S.photo, 0, 0, W, ph);
      c.fillStyle = bg; c.fillRect(0, ph, W, H - ph);
      E.logo(c, S, P, 40, 92, { plate: true });
      E.credit(c, S, W - 28, ph - 30);
      E.chip(c, S.tag, P, ph - 29, 58, S.accent);
      const top = ph + (S.tag ? 44 : 26), room = H - fh - top - 18, b = block(c, S, W - P * 2, room, 92);
      const bad = put(c, b, P, top + (room - b.h) / 2, { color: ink, hot: E.readable(S.accent, bg) });
      E.footer(c, S, W, H, { bg: E.mix(bg, '#000000', .32), color: E.on(E.mix(bg, '#000000', .32)) });
      return bad;
    } },

    { id: 'full', name: 'পুরো ছবি', cat: 'news', draw(c, S, W, H) {
      E.photo(c, S.photo, 0, 0, W, H);
      E.shade(c, 0, 0, W, 240, [[0, 'rgba(0,0,0,.5)'], [1, 'rgba(0,0,0,0)']]);
      const fh = E.footH(S), b = block(c, S, W - P * 2, H * .4, 96), y = H - fh - 26 - b.h, tag = S.tag ? 82 : 0;
      const g0 = Math.max(0, y - tag - 210);
      E.shade(c, 0, g0, W, H - g0, [[0, 'rgba(0,0,0,0)'], [.36, 'rgba(0,0,0,.55)'], [1, 'rgba(0,0,0,.86)']]);
      E.logo(c, S, W - P, 40, 92, { anchor: 'right', plate: true });
      E.credit(c, S, P, 62, 'left');
      E.chip(c, S.tag, P, y - 76, 58, S.primary);
      const bad = put(c, b, P, y, { color: '#ffffff', hot: E.readable(S.accent, '#111111'), sub: '#e4e4e4' });
      E.footer(c, S, W, H, { color: '#ffffff', line: 'rgba(255,255,255,.35)' });
      return bad;
    } },

    { id: 'breaking', name: 'ব্রেকিং', cat: 'breaking', draw(c, S, W, H) {
      const bg = S.primary, ink = E.on(bg), fh = E.footH(S), cut = Math.round(H * .53), sl = 90;
      c.fillStyle = bg; c.fillRect(0, 0, W, H);
      E.photo(c, S.photo, 0, cut - sl, W, H - fh - cut + sl);
      c.fillStyle = bg; c.beginPath(); c.moveTo(0, cut - sl - 1); c.lineTo(W, cut - sl - 1); c.lineTo(W, cut - sl); c.lineTo(0, cut); c.fill();
      c.fillStyle = S.accent; c.beginPath(); c.moveTo(0, cut); c.lineTo(W, cut - sl); c.lineTo(W, cut - sl + 16); c.lineTo(0, cut + 16); c.fill();
      const s = !S.sample && S.tag || 'ব্রেকিং নিউজ'; E.font(c, 'Anek Bangla', 58, 800);
      const w = Math.min(560, c.measureText(s).width) + 70;
      c.fillStyle = S.accent; c.beginPath(); c.moveTo(0, 48); c.lineTo(P + w, 48); c.lineTo(P + w - 34, 148); c.lineTo(0, 148); c.fill();
      E.one(c, s, P, 98, { size: 58, weight: 800, color: E.on(S.accent), maxW: 560 });
      E.logo(c, S, W - P, 52, 92, { anchor: 'right', plate: true, maxW: 300 });
      const top = 172, room = cut - sl - top - 4, b = block(c, S, W - P * 2, room, 104);
      const bad = put(c, b, P, top + (room - b.h) / 2, { color: ink, hot: E.readable(S.accent, bg) });
      E.credit(c, S, W - 28, H - fh - 30);
      E.footer(c, S, W, H, { bg: '#141414', color: '#ffffff' });
      return bad;
    } },

    { id: 'quote', name: 'উক্তি', cat: 'quote', person: true, draw(c, S, W, H) {
      const fh = E.footH(S), tall = H > W * 1.5, bg = E.mix(S.primary, '#ffffff', .91), ink = '#171717';
      const mark = E.readable(S.primary, bg);
      c.fillStyle = bg; c.fillRect(0, 0, W, H);
      let x, y, w, h;
      if (tall) { E.photo(c, S.photo, 0, 0, W, H * .46); x = P; y = H * .46 + 40; w = W - P * 2; h = H - fh - y - 24; c.fillStyle = S.accent; c.fillRect(0, H * .46, W, 14); }
      else { const pw = Math.round(W * .4); E.photo(c, S.photo, 0, 0, pw, H - fh); c.fillStyle = S.accent; c.fillRect(pw, 0, 14, H - fh); x = pw + 60; y = 44; w = W - x - 48; h = H - fh - y - 34; }
      const lh = 88; E.logo(c, S, x + w, y, lh, { anchor: 'right', plate: true, maxW: 260 });
      c.fillStyle = mark; // উদ্ধৃতি চিহ্ন
      for (const d of [0, 62]) { c.beginPath(); c.moveTo(x + d, y + 82); c.lineTo(x + d, y + 44); c.quadraticCurveTo(x + d + 2, y + 8, x + d + 44, y + 4); c.lineTo(x + d + 44, y + 20); c.quadraticCurveTo(x + d + 26, y + 24, x + d + 25, y + 42); c.lineTo(x + d + 46, y + 42); c.lineTo(x + d + 46, y + 82); c.fill(); }
      const who = S.person || S.role ? 132 : 0, top = y + lh + 24, room = h - lh - 24 - who, t = head(c, S, { w, h: room, max: 76, lh: 1.34 });
      const ty = top + Math.max(0, (room - t.h) * .4);
      E.lines(c, t, x, ty, { color: ink, hot: mark });
      if (who) {
        const wy = ty + t.h + 26; c.fillStyle = S.accent; c.fillRect(x, wy, 84, 8);
        E.one(c, S.person, x, wy + 44, { size: 40, weight: 800, color: mark, maxW: w });
        E.one(c, S.role, x, wy + 90, { size: 28, weight: 500, color: '#3d3d3d', maxW: w });
      }
      E.footer(c, S, W, H, { bg: S.primary, color: E.on(S.primary) });
      return t.clipped;
    } },

    { id: 'paper', name: 'পত্রিকার পাতা', cat: 'feature', draw(c, S, W, H) {
      const ink = '#161616', fh = E.footH(S); c.fillStyle = '#ffffff'; c.fillRect(0, 0, W, H);
      E.logo(c, S, W / 2, 34, 104, { anchor: 'center', maxW: 620 });
      c.fillStyle = ink; c.fillRect(P, 154, W - P * 2, 5); c.fillRect(P, 212, W - P * 2, 2);
      E.one(c, S.tag, P, 186, { size: 28, weight: 700, color: E.readable(S.primary, '#ffffff', 4), maxW: 460 });
      if (S.showDate) E.one(c, E.bnDate(S.date), W - P, 186, { size: 28, color: ink, align: 'right' });
      const ph = Math.round((H - 236 - fh) * (H > W * 1.5 ? .62 : .56));
      E.photo(c, S.photo, P, 236, W - P * 2, ph); E.credit(c, S, W - P - 20, 236 + ph - 26);
      const top = 236 + ph + 16, room = H - fh - top - 12, b = block(c, { ...S, font: S.font === 'Anek Bangla' ? 'Noto Serif Bengali' : S.font }, W - P * 2, room, 84, { lh: 1.36 });
      const bad = put(c, b, W / 2, top + (room - b.h) / 2, { color: ink, hot: E.readable(S.primary, '#ffffff', 4), sub: '#3d3d3d', align: 'center' });
      E.footer(c, S, W, H, { color: ink, line: ink, date: false, bg: '#ffffff' });
      return bad;
    } },

    { id: 'duo', name: 'দুই ছবি', cat: 'duo', second: true, draw(c, S, W, H) {
      const fh = E.footH(S), ph = Math.round(H * .56), sl = 46, m = W / 2;
      c.save(); c.beginPath(); c.moveTo(0, 0); c.lineTo(m + sl, 0); c.lineTo(m - sl, ph); c.lineTo(0, ph); c.clip(); E.photo(c, S.photo, 0, 0, m + sl, ph, 'প্রথম ছবি'); c.restore();
      c.save(); c.beginPath(); c.moveTo(m + sl, 0); c.lineTo(W, 0); c.lineTo(W, ph); c.lineTo(m - sl, ph); c.clip(); E.photo(c, S.photo2, m - sl, 0, W - m + sl, ph, 'দ্বিতীয় ছবি'); c.restore();
      c.strokeStyle = '#ffffff'; c.lineWidth = 12; c.beginPath(); c.moveTo(m + sl, 0); c.lineTo(m - sl, ph); c.stroke();
      c.fillStyle = '#ffffff'; c.fillRect(0, ph, W, H - ph); c.fillStyle = S.primary; c.fillRect(0, ph, W, 14);
      E.credit(c, S, W - 28, ph - 30);
      E.logo(c, S, W / 2, ph - 46, 104, { anchor: 'center', plate: true, maxW: 400 });
      const tag = S.tag ? 50 : 0;
      if (tag) E.one(c, S.tag, W / 2, ph + 92, { size: 34, weight: 700, color: E.readable(S.primary, '#ffffff', 4), align: 'center', maxW: W - P * 2 });
      const top = ph + 66 + tag, room = H - fh - top - 14, b = block(c, S, W - P * 2, room, 86);
      const bad = put(c, b, W / 2, top + (room - b.h) / 2, { color: '#161616', hot: E.readable(S.primary, '#ffffff', 4), sub: '#3d3d3d', align: 'center' });
      E.footer(c, S, W, H, { bg: S.primary, color: E.on(S.primary) });
      return bad;
    } },

    { id: 'number', name: 'বড় সংখ্যা', cat: 'number', number: true, draw(c, S, W, H) {
      const bg = E.mix(S.primary, '#000000', .2), ink = E.on(bg), fh = E.footH(S), ph = Math.round(H * .36), hot = E.readable(S.accent, bg);
      c.fillStyle = bg; c.fillRect(0, 0, W, H);
      E.logo(c, S, W - P, 44, 92, { anchor: 'right', plate: true });
      E.one(c, S.tag, P, 90, { size: 38, weight: 700, color: ink, maxW: 520 });
      const py = H - fh - ph; E.photo(c, S.photo, 0, py, W, ph); E.credit(c, S, W - 28, H - fh - 30);
      const nh = S.number ? Math.round((py - 150) * .5) : 0;
      if (nh) { let z = nh * 1.15; E.font(c, 'Anek Bangla', z, 800); while (z > 60 && c.measureText(S.number).width > W - P * 2) E.font(c, 'Anek Bangla', z -= 4, 800);
        c.textAlign = 'left'; c.textBaseline = 'alphabetic'; c.fillStyle = hot; c.fillText(S.number, P - 4, 150 + nh / 2 + z * .33); }
      const top = 156 + nh, room = py - top - 22, b = block(c, S, W - P * 2, room, 70);
      const bad = put(c, b, P, top + (room - b.h) / 2, { color: ink, hot });
      E.footer(c, S, W, H, { bg: '#ffffff', color: '#161616' });
      return bad;
    } },

    { id: 'strips', name: 'ফিতা শিরোনাম', cat: 'news', draw(c, S, W, H) {
      E.photo(c, S.photo, 0, 0, W, H);
      const fh = E.footH(S), t = head(c, S, { w: W - P * 2 - 80, h: H * .42, max: 80, lh: 1.56 }), n = t.lines.length;
      const sub = S.sub ? E.fit(c, S.sub, { fam: 'Anek Bangla', weight: 600, w: W - P * 2 - 80, h: 110, max: 34, min: 24, lh: 1.4 }) : null;
      let y = H - fh - 44 - t.h - (sub ? sub.h + 26 : 0);
      E.shade(c, 0, H * .4, W, H * .6, [[0, 'rgba(0,0,0,0)'], [1, 'rgba(0,0,0,.6)']]);
      E.logo(c, S, P, 40, 92, { plate: true });
      if (S.tag) E.chip(c, S.tag, W - P, 57, 58, S.accent, { anchor: 'right' });
      E.font(c, t.fam, t.size, t.weight);
      const ws = t.lines.map(l => c.measureText(l.map(k => k.t).join(' ')).width);
      for (let i = 0; i < n; i++) {
        const hot = t.lines[i].some(k => k.hot), bg = hot ? S.accent : S.primary;
        c.fillStyle = bg; c.fillRect(P, y + i * t.lh, ws[i] + 52, t.lh - 8);
        E.lines(c, { ...t, lines: [t.lines[i]] }, P + 26, y + i * t.lh - 4, { color: E.on(bg) });
      }
      if (sub) { y += t.h + 8; E.font(c, sub.fam, sub.size, sub.weight); const sw = Math.max(...sub.lines.map(l => c.measureText(l.map(k => k.t).join(' ')).width)); c.fillStyle = '#ffffff'; c.fillRect(P, y, sw + 52, sub.h + 16); E.lines(c, sub, P + 26, y + 8, { color: '#161616' }); }
      E.credit(c, S, W - 28, H - fh - 26);
      E.footer(c, S, W, H, { bg: '#141414', color: '#ffffff' });
      return t.clipped || (sub && sub.clipped);
    } },

    { id: 'text', name: 'শুধু লেখা', cat: 'text', nophoto: true, draw(c, S, W, H) {
      const bg = S.primary, ink = E.on(bg), fh = E.footH(S), m = 34;
      c.fillStyle = bg; c.fillRect(0, 0, W, H); c.fillStyle = '#ffffff'; c.fillRect(m, 118, W - m * 2, H - fh - 118 - 14);
      c.fillStyle = E.mix(bg, '#ffffff', .93); for (let i = 0; i < 9; i++) c.fillRect(m, 118 + (H - fh - 132) * (i * 2 + 1) / 19, W - m * 2, (H - fh - 132) / 19);
      E.logo(c, S, W / 2, 48, 140, { anchor: 'center', plate: true, maxW: 560 });
      const tag = S.tag ? 84 : 0; if (tag) E.chip(c, S.tag, W / 2, 224, 60, S.accent, { anchor: 'center' });
      const top = 216 + tag, room = H - fh - top - 44, b = block(c, S, W - m * 2 - 100, room, 108);
      const bad = put(c, b, W / 2, top + (room - b.h) / 2, { color: '#161616', hot: E.readable(bg, '#ffffff', 4), sub: '#3d3d3d', align: 'center' });
      E.footer(c, S, W, H, { color: ink, bg });
      return bad;
    } }
  ];
})();
