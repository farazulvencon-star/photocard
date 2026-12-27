/* ফটোকার্ড আঁকার মূল টুল: লেখা ভাঙা, ছবি ক্রপ, লোগো, ফুটার, QR */
const Engine = (() => {
  const BN = '০১২৩৪৫৬৭৮৯';
  const MONTHS = ['জানুয়ারি','ফেব্রুয়ারি','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টেম্বর','অক্টোবর','নভেম্বর','ডিসেম্বর'];
  const bn = s => String(s).replace(/[0-9]/g, d => BN[d]);
  const bnDate = iso => {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
    return m ? `${bn(+m[3])} ${MONTHS[m[2] - 1]} ${bn(m[1])}` : '';
  };

  // ---------- রং ----------
  const rgb = h => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16));
  const lum = h => {
    const [r, g, b] = rgb(h).map(v => (v /= 255) <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4);
    return .2126 * r + .7152 * g + .0722 * b;
  };
  const contrast = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + .05) / (Math.min(x, y) + .05); };
  const on = h => contrast(h, '#ffffff') >= 3.6 ? '#ffffff' : '#111111';
  const mix = (a, b, t) => { const x = rgb(a), y = rgb(b); return '#' + x.map((v, i) => Math.round(v + (y[i] - v) * t).toString(16).padStart(2, '0')).join(''); };
  // পছন্দের রং যদি পটভূমিতে পড়া না যায়, তবে নিরাপদ রং দেয়
  const readable = (want, bg, min = 3) => contrast(want, bg) >= min ? want : on(bg);

  // ---------- লেখা ----------
  const font = (c, fam, size, w = 700) => { c.font = `${w} ${size}px "${fam}", "Anek Bangla", sans-serif`; };

  // *তারকা* চিহ্নের ভেতরের শব্দ হাইলাইট হয়
  function tokens(text) {
    let hot = false;
    return String(text || '').trim().split(/\n/).map(line => line.split(/[ \t]+/).filter(Boolean).map(w => {
      let was = hot;
      for (const ch of w) if (ch === '*') { hot = !hot; was = was || hot; }
      return { t: w.replace(/\*/g, ''), hot: was };
    }).filter(k => k.t)).filter(l => l.length);
  }
  const lineText = l => l.map(k => k.t).join(' ');
  function wrap(c, paras, maxW) {
    const out = []; let over = false;
    for (const p of paras) {
      let cur = [];
      for (const k of p) {
        const next = [...cur, k];
        if (cur.length && c.measureText(lineText(next)).width > maxW) { out.push(cur); cur = [k]; } else cur = next;
        if (c.measureText(lineText(cur)).width > maxW) over = true;
      }
      out.push(cur);
    }
    return { lines: out, over };
  }
  // জায়গা অনুযায়ী সবচেয়ে বড় মাপ বের করে, তারপর লাইনগুলো সমান করে
  function fit(c, text, { fam, weight = 700, w, h, max, min = 26, lh = 1.3, scale = 1 }) {
    const paras = tokens(text);
    if (!paras.length) return { lines: [], size: min, lh: min * lh, h: 0, clipped: false };
    let size = Math.max(min, Math.round(max * scale)), r;
    for (; ; size -= 2) {
      font(c, fam, size, weight); r = wrap(c, paras, w);
      if ((!r.over && r.lines.length * size * lh <= h) || size <= min) break;
    }
    let clipped = false;
    const room = Math.max(1, Math.floor(h / (size * lh)));
    if (r.lines.length > room) { r.lines = r.lines.slice(0, room); clipped = true; }
    else if (r.lines.length > 1) {
      let lo = w * .55, hi = w;
      for (let i = 0; i < 9; i++) {
        const m = (lo + hi) / 2, t = wrap(c, paras, m);
        if (!t.over && t.lines.length <= r.lines.length) hi = m; else lo = m;
      }
      r = wrap(c, paras, hi);
    }
    return { lines: r.lines, size, lh: size * lh, h: r.lines.length * size * lh, clipped: clipped || r.over, fam, weight };
  }
  function lines(c, f, x, y, { color, hot = color, align = 'left', hotBg } = {}) {
    if (!f.lines.length) return;
    font(c, f.fam, f.size, f.weight); c.textBaseline = 'alphabetic'; c.textAlign = 'left';
    const sp = c.measureText(' ').width;
    f.lines.forEach((l, i) => {
      const lw = c.measureText(lineText(l)).width;
      let cx = align === 'center' ? x - lw / 2 : align === 'right' ? x - lw : x;
      const by = y + i * f.lh + f.lh * .5 + f.size * .3;
      // একই ধরনের পাশাপাশি শব্দ একসঙ্গে আঁকা হয়
      for (let a = 0; a < l.length;) {
        let b = a; while (b < l.length && l[b].hot === l[a].hot) b++;
        const s = lineText(l.slice(a, b)), sw = c.measureText(s).width;
        if (l[a].hot && hotBg) { c.fillStyle = hotBg; c.fillRect(cx - f.size * .12, by - f.size * .84, sw + f.size * .24, f.size * 1.16); }
        c.fillStyle = l[a].hot ? hot : color;
        c.fillText(s, cx, by); cx += sw + sp; a = b;
      }
    });
  }
  // এক লাইনের লেখা; জায়গায় না ধরলে ছোট হয়
  function one(c, s, x, y, { fam = 'Anek Bangla', size, weight = 600, color, align = 'left', maxW = 9e9, min = 16 }) {
    if (!s) return 0;
    let z = size; font(c, fam, z, weight);
    while (z > min && c.measureText(s).width > maxW) font(c, fam, --z, weight);
    if (c.measureText(s).width > maxW) { while (s.length > 1 && c.measureText(s + '…').width > maxW) s = s.slice(0, -1); s += '…'; }
    c.textAlign = align; c.textBaseline = 'alphabetic'; c.fillStyle = color; c.fillText(s, x, y + z * .3);
    const w = c.measureText(s).width; c.textAlign = 'left'; return w;
  }

  // ---------- ছবি ----------
  function photo(c, p, x, y, w, h, label = 'এখানে ছবি বসবে') {
    c.save(); c.beginPath(); c.rect(x, y, w, h); c.clip();
    if (p && p.img) {
      const iw = p.img.naturalWidth || p.img.width, ih = p.img.naturalHeight || p.img.height;
      const k = Math.max(w / iw, h / ih) * (p.z || 1), dw = iw * k, dh = ih * k;
      c.drawImage(p.img, x - (dw - w) * (p.x ?? .5), y - (dh - h) * (p.y ?? .5), dw, dh);
      p.last = { sx: dw - w, sy: dh - h, x, y, w, h };
    } else {
      c.fillStyle = '#c9cdd2'; c.fillRect(x, y, w, h);
      one(c, label, x + w / 2, y + h / 2, { size: 34, color: '#4d545c', align: 'center', maxW: w - 40 });
    }
    c.restore();
  }
  function shade(c, x, y, w, h, stops) {
    const g = c.createLinearGradient(0, y, 0, y + h);
    stops.forEach(([o, col]) => g.addColorStop(o, col)); c.fillStyle = g; c.fillRect(x, y, w, h);
  }
  function round(c, x, y, w, h, r) { c.beginPath(); c.roundRect(x, y, w, h, r); }

  // ---------- লোগো ----------
  // anchor: left | center | right; plate দিলে লোগোর পেছনে সাদা ঘর
  function logo(c, S, x, y, h, { anchor = 'left', maxW = 330, bg = '#ffffff', plate } = {}) {
    const im = S.logo && S.logo.img, pad = plate ? h * .16 : 0;
    let w, draw;
    if (im) {
      const iw = im.naturalWidth || im.width || 300, ih = im.naturalHeight || im.height || 100;
      const k = Math.min((h - pad * 2) / ih, (maxW - pad * 2) / iw), lw = iw * k, lh = ih * k;
      w = lw + pad * 2; draw = l => c.drawImage(im, l + pad, y + (h - lh) / 2, lw, lh);
    } else {
      const s = S.name || 'আপনার লোগো'; let z = h * .46; font(c, 'Anek Bangla', z, 800);
      while (z > 14 && c.measureText(s).width > maxW - h * .5) font(c, 'Anek Bangla', --z, 800);
      const tp = plate ? h * .25 : 0; w = c.measureText(s).width + tp * 2;
      draw = l => { font(c, 'Anek Bangla', z, 800); c.textBaseline = 'alphabetic'; c.textAlign = 'left'; c.fillStyle = plate ? readable(S.primary, '#ffffff', 3) : on(bg); c.fillText(s, l + tp, y + h / 2 + z * .3); };
    }
    const l = anchor === 'left' ? x : anchor === 'right' ? x - w : x - w / 2;
    if (plate) { c.fillStyle = '#ffffff'; round(c, l, y, w, h, 8); c.fill(); }
    draw(l); return w;
  }

  // ---------- সোশ্যাল আইকন (২৪×২৪ ঘরে) ----------
  const ICON = {
    web: c => { c.beginPath(); c.arc(12, 12, 9, 0, 7); c.moveTo(3, 12); c.lineTo(21, 12); c.stroke(); c.beginPath(); c.ellipse(12, 12, 4, 9, 0, 0, 7); c.stroke(); },
    facebook: (c, k) => { c.beginPath(); c.arc(12, 12, 10.5, 0, 7); c.fill(); c.strokeStyle = k; c.lineWidth = 3; c.lineCap = 'butt'; c.beginPath(); c.moveTo(16, 6.6); c.lineTo(14.8, 6.6); c.quadraticCurveTo(12.4, 6.6, 12.4, 9.2); c.lineTo(12.4, 22); c.moveTo(8.8, 12.8); c.lineTo(15.8, 12.8); c.stroke(); },
    youtube: (c, k) => { c.beginPath(); c.roundRect(1, 4.5, 22, 15, 4.5); c.fill(); c.fillStyle = k; c.beginPath(); c.moveTo(9.8, 8.4); c.lineTo(16, 12); c.lineTo(9.8, 15.6); c.fill(); },
    instagram: c => { c.beginPath(); c.roundRect(2.5, 2.5, 19, 19, 5.5); c.stroke(); c.beginPath(); c.arc(12, 12, 4.4, 0, 7); c.stroke(); c.beginPath(); c.arc(17.3, 6.7, 1.4, 0, 7); c.fill(); },
    x: c => { c.lineWidth = 3; c.beginPath(); c.moveTo(4, 3.5); c.lineTo(20, 20.5); c.stroke(); c.lineWidth = 1.9; c.beginPath(); c.moveTo(19.5, 3.5); c.lineTo(4.5, 20.5); c.stroke(); },
    tiktok: c => { c.lineWidth = 3; c.beginPath(); c.arc(9, 16.5, 4, 0, 7); c.moveTo(13, 16.5); c.lineTo(13, 2.5); c.quadraticCurveTo(13.8, 7.6, 19.5, 8); c.stroke(); }
  };
  function icon(c, n, x, y, s, col, knock) {
    c.save(); c.translate(x, y); c.scale(s / 24, s / 24); c.fillStyle = c.strokeStyle = col; c.lineWidth = 2; c.lineCap = 'round'; ICON[n](c, knock); c.restore();
  }
  // একই নামের পেজগুলোর আইকন পাশাপাশি, নাম একবার
  function socials(S) {
    const g = [];
    for (const n of ['web', 'facebook', 'youtube', 'instagram', 'x', 'tiktok']) {
      const v = (S.social[n] || '').trim(); if (!v) continue;
      const f = g.find(e => e.v.toLowerCase() === v.toLowerCase()); f ? f.n.push(n) : g.push({ n: [n], v });
    }
    return g;
  }
  function socialRow(c, S, x, cy, maxW, size, col, bg, align = 'left') {
    const g = socials(S); if (!g.length) return 0;
    let z = size, total;
    const calc = () => { font(c, 'Anek Bangla', z, 600); return g.reduce((t, e) => t + e.n.length * z * 1.32 + c.measureText(e.v).width, 0) + (g.length - 1) * z * 1.1; };
    while ((total = calc()) > maxW && z > 13) z--;
    let cx = align === 'center' ? x - total / 2 : align === 'right' ? x - total : x;
    for (const e of g) {
      for (const n of e.n) { icon(c, n, cx, cy - z * .52, z * 1.04, col, bg); cx += z * 1.32; }
      font(c, 'Anek Bangla', z, 600); c.fillStyle = col; c.textBaseline = 'alphabetic'; c.fillText(e.v, cx, cy + z * .3); cx += c.measureText(e.v).width + z * 1.1;
    }
    return total;
  }

  // ---------- QR ----------
  function qr(c, url, x, y, s) {
    try {
      const q = qrcode(0, 'M'); q.addData(unescape(encodeURIComponent(url)), 'Byte'); q.make();
      const n = q.getModuleCount(), k = s / (n + 6);
      c.fillStyle = '#ffffff'; c.fillRect(x, y, s, s); c.fillStyle = '#000000';
      for (let r = 0; r < n; r++) for (let a = 0; a < n; a++) if (q.isDark(r, a)) c.fillRect(x + (a + 3) * k, y + (r + 3) * k, k + .4, k + .4);
      return true;
    } catch { return false; }
  }
  const hasQR = S => S.qr && /^https?:\/\/\S+\.\S+/.test(S.url || '');
  const footH = S => hasQR(S) ? 168 : 84;
  // সব টেমপ্লেটের নিচের অংশ: সোশ্যাল, তারিখ, QR
  function footer(c, S, W, H, { bg, color, pad = 56, line, date = true }) {
    const h = footH(S), y = H - h, d = date && S.showDate ? bnDate(S.date) : '';
    if (bg) { c.fillStyle = bg; c.fillRect(0, y, W, h); }
    if (line) { c.fillStyle = line; c.fillRect(pad, y, W - pad * 2, 2); }
    const back = bg || '#111111';
    if (hasQR(S)) {
      const s = h - 28; qr(c, S.url, W - pad - s, y + 14, s);
      const mw = W - pad * 2 - s - 40;
      one(c, 'বিস্তারিত পড়তে QR স্ক্যান করুন', pad, y + (d ? 38 : 52), { size: 30, color, maxW: mw, weight: 700 });
      if (d) one(c, d, pad, y + 82, { size: 26, color, maxW: mw });
      socialRow(c, S, pad, y + (d ? 128 : 112), mw, 25, color, back);
    } else {
      const dw = d ? one(c, d, W - pad, y + h / 2, { size: 27, color, align: 'right', maxW: 330 }) + 44 : 0;
      socialRow(c, S, pad, y + h / 2, W - pad * 2 - dw, 27, color, back);
    }
    return h;
  }
  function chip(c, s, x, y, h, bg, { anchor = 'left', maxW = 460 } = {}) {
    if (!s) return 0;
    let z = h * .54; font(c, 'Anek Bangla', z, 700);
    while (z > 14 && c.measureText(s).width > maxW) font(c, 'Anek Bangla', --z, 700);
    const w = Math.min(maxW, c.measureText(s).width) + h * .8, l = anchor === 'right' ? x - w : anchor === 'center' ? x - w / 2 : x;
    c.fillStyle = bg; c.fillRect(l, y, w, h);
    one(c, s, l + w / 2, y + h / 2, { size: z, weight: 700, color: on(bg), align: 'center', maxW });
    return w;
  }
  function credit(c, S, x, y, align = 'right', maxW = 500) {
    if (!S.credit) return;
    c.save(); c.shadowColor = 'rgba(0,0,0,.85)'; c.shadowBlur = 8;
    one(c, 'ছবি: ' + S.credit, x, y, { size: 21, color: '#ffffff', align, maxW }); c.restore();
  }
  return { bn, bnDate, contrast, on, mix, readable, font, fit, lines, one, photo, shade, round, logo, socialRow, footer, footH, chip, credit, hasQR, qr };
})();
