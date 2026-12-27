/* কাগজ বানানোর পেজ: ফর্ম, পাতায় ভাগ, হাতে বদল, প্রিন্ট, Word ও জমা রাখা */
(() => {
  const K = DocKit, M = window.DOC_ME, $ = i => document.getElementById(i), d = K.DOCS.find(x => x.id === M.doc), stamp = d.cat === 'stamp';
  const el = (t, o = {}, ...c) => { const e = document.createElement(t); for (const k in o) k === 'text' ? e.textContent = o[k] : k in e ? e[k] = o[k] : e.setAttribute(k, o[k]); e.append(...c); return e; };
  const store = (s, k, v) => { try { return v === undefined ? JSON.parse(s.getItem(k)) : s.setItem(k, JSON.stringify(v)); } catch { return null; } };
  const S = { v: {}, edits: {}, font: 'Noto Serif Bengali', size: 0, paper: stamp ? 'legal' : 'a4', gap: 4.5, n: 3, id: 0, ...store(localStorage, 'doc-paper-' + (stamp ? 'stamp' : 'a4')) };
  S.v = {}; S.edits = {}; S.id = 0;
  const PERSON = ['name', 'father', 'mother', 'vill', 'post', 'upa', 'dist', 'mob', 'nid', 'dob', 'rel', 'job'], KEEP = ['inst', 'place', 'to', 'thana', 'tdist', 'branch', 'src'];
  let say = m => { $('msg').textContent = m; clearTimeout(say.t); say.t = setTimeout(() => $('msg').textContent = '', 6000); };

  // ---------- ফর্ম ----------
  const hist = store(localStorage, 'doc-hist') || {}; // প্রতিষ্ঠান ও ঠিকানার মতো বারবার লাগা ঘর; গ্রাহকের তথ্য এখানে থাকে না
  const box = $('fields'), inputs = {};
  function row(f) {
    const w = el('div', { className: 'f' + (['area', 'rows', 'img', 'opt'].includes(f.t) ? ' wide' : '') }), id = 'v_' + f.k, val = S.v[f.k] ?? f.def;
    const lab = el('label', { text: f.l }); lab.htmlFor = id;
    if (f.t === 'rows') {
      const t = el('div', { className: 'rows', role: 'group', 'aria-label': f.l }); lab.htmlFor = id + '_0_0';
      const data = Array.isArray(S.v[f.k]) ? S.v[f.k].map(r => [...r]) : []; const ex = f.ex.split(';').map(r => r.split(','));
      const add = i => { data[i] ??= f.list.map(() => ''); const r = el('div', { className: 'r' }); f.list.forEach((h, j) => { const x = el('input', { value: data[i][j] || '', placeholder: ex[i]?.[j] || h, 'aria-label': `${h}, ${K.bn(i + 1)} নম্বর সারি` }); x.id = `${id}_${i}_${j}`; x.oninput = () => { data[i][j] = x.value; S.v[f.k] = data; later(); }; r.append(x); }); t.append(r); };
      const n = Math.max(data.length, ex.length); for (let i = 0; i < n; i++) add(i);
      t.style.setProperty('--n', f.list.length); w.append(lab, t, el('button', { type: 'button', className: 'mini', text: d.en ? 'আরও একটি সারি (Row)' : 'আরও একটি সারি', onclick: () => add(t.children.length) })); return w;
    }
    if (f.t === 'img') {
      const inp = el('input', { type: 'file', accept: 'image/*' }); inp.id = id; const off = el('button', { type: 'button', className: 'mini', text: 'ছবি সরান', hidden: !val, onclick: () => { delete S.v[f.k]; off.hidden = true; draw(); } });
      inp.onchange = async () => { const file = inp.files[0]; if (!file) return; const u = URL.createObjectURL(file), im = new Image(); im.src = u; try { await im.decode(); const k = Math.min(1, 560 / Math.min(im.naturalWidth, im.naturalHeight)), c = el('canvas', { width: im.naturalWidth * k, height: im.naturalHeight * k }), g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.imageSmoothingQuality = 'high'; g.drawImage(im, 0, 0, c.width, c.height); S.v[f.k] = c.toDataURL('image/jpeg', .88); off.hidden = false; draw(); } catch { say('ছবিটি খোলা যায়নি। JPG বা PNG দিন।'); } URL.revokeObjectURL(u); inp.value = ''; };
      w.append(lab, inp, off); return w;
    }
    const x = f.t === 'area' || f.t === 'opt' ? el('textarea', { rows: f.t === 'area' ? 4 : 1 }) : el('input', { type: f.t === 'date' ? 'date' : 'text' });
    x.id = id; x.value = val; x.maxLength = 3000; if (f.ex && f.t !== 'date') x.placeholder = f.t === 'money' ? 'যেমন: ' + K.comma(+f.ex) : 'যেমন: ' + f.ex; if (['tel', 'id', 'money'].includes(f.t)) x.inputMode = 'numeric'; x.autocomplete = 'off';
    const words = f.t === 'money' ? el('small', { className: 'say' }) : null, tell = () => { if (words) words.textContent = K.amount?.(x.value) === null || !x.value ? '' : K.money(x.value); };
    x.oninput = () => { S.v[f.k] = x.value; tell(); chips?.sync(); later(); }; inputs[f.k] = { x, set: v => { x.value = v; S.v[f.k] = v; tell(); chips?.sync(); } };
    const opts = f.t === 'dist' ? K.DIST : KEEP.includes(f.k) ? [...new Set([...(hist[f.k] || [])])] : []; if (opts.length) { const dl = el('datalist', {}, ...opts.map(o => el('option', { value: o }))); dl.id = id + '_l'; x.setAttribute('list', dl.id); w.append(dl); }
    let chips; if (f.list.length) { chips = el('div', { className: 'picks', role: 'group', 'aria-label': f.l }); chips.append(...f.list.map(o => el('button', { type: 'button', text: o, onclick: () => { inputs[f.k].set(o); draw(); } }))); chips.sync = () => { for (const b of chips.children) b.setAttribute('aria-pressed', b.textContent === x.value); }; chips.sync(); }
    tell(); w.append(lab, x, ...(words ? [words] : []), ...(chips ? [chips] : [])); if (f.t === 'dist' || f.t === 'date' || ['tel', 'id'].includes(f.t)) w.classList.add('half'); if (PERSON.slice(1).some(p => f.k.slice(2) === p) && /^[ab]_/.test(f.k)) w.classList.add('half');
    return w;
  }
  function group(title, fs, p) {
    const s = el('section', {}, el('h2', { text: title }));
    if (p) {
      const tools = el('div', { className: 'ptools' });
      if (M.people.length) { const sel = el('select', { 'aria-label': 'আগের গ্রাহক' }, el('option', { value: '', text: 'আগের গ্রাহক বাছুন' }), ...M.people.map((o, i) => el('option', { value: i, text: `${o.name}${o.father ? ', পিতা: ' + o.father : ''}` }))); sel.onchange = () => { if (sel.value !== '') fill(p, M.people[sel.value], true); sel.value = ''; }; tools.append(sel); }
      const t = el('textarea', { rows: 3, 'aria-label': 'গ্রাহকের পাঠানো লেখা', placeholder: 'গ্রাহকের পাঠানো লেখা এখানে পেস্ট করুন। যেমন:\nনাম: আলী, পিতা: মালেক, গ্রাম: রসুলপুর...' });
      const det = el('details', { className: 'paste' }, el('summary', { text: 'লেখা পেস্ট করে ঘরগুলো ভরুন' }), t);
      const run = () => { const o = K.read(t.value), n = fill(p, o); if (n) { say(`${K.bn(n)}টি ঘর ভরা হয়েছে। একবার মিলিয়ে নিন।`); det.open = false; t.value = ''; } else if (t.value.trim()) say('নাম বা ঠিকানা আলাদা করা গেল না। "নাম: ..., পিতা: ..." এভাবে লিখুন।'); };
      t.onpaste = () => setTimeout(run); det.append(el('button', { type: 'button', className: 'mini', text: 'ঘরে বসান', onclick: run })); tools.append(det); s.append(tools);
    }
    const opt = fs.filter(f => f.t === 'opt'), main = fs.filter(f => f.t !== 'opt'), g = el('div', { className: 'fs' }, ...main.map(row)); s.append(g);
    if (opt.length) s.append(el('details', { className: 'more', open: opt.some(f => S.v[f.k]) }, el('summary', { text: 'আরও ঘর (না দিলেও চলে)' }), el('div', { className: 'fs' }, ...opt.map(row))));
    return s;
  }
  function fill(p, o, all) { let n = 0; for (const k of PERSON) if (o[k] && inputs[p + k] && (all || o[k])) { inputs[p + k].set(o[k]); n++; } if (n) draw(); return n; }
  function form() {
    box.replaceChildren(); const A = d.fields.filter(f => f.k.startsWith('a_')), B = d.fields.filter(f => f.k.startsWith('b_')), two = B.length > 4, one = A.length > 3 && d.id !== 'chakri-form' && d.id !== 'cv-english';
    const rest = d.fields.filter(f => !(one && A.includes(f)) && !(two && B.includes(f)));
    if (one) box.append(group(two ? 'প্রথম পক্ষ' : 'গ্রাহকের তথ্য', A, 'a_')); if (two) box.append(group('দ্বিতীয় পক্ষ', B, 'b_')); box.append(group(one ? 'কাগজের তথ্য' : 'তথ্য', rest, d.id === 'chakri-form' ? 'a_' : ''));
  }

  // ---------- পাতায় ভাগ ----------
  const lab = $('lab'), MM = 3.7795;
  const OKTAG = { B: 1, I: 1, U: 1, BR: 1, SPAN: 1, DIV: 1, P: 1, STRONG: 1, SMALL: 1, EM: 1, H2: 1, H3: 1, H4: 1, TABLE: 1, TBODY: 1, TR: 1, TD: 1, TH: 1, IMG: 1 };
  // হাতে বদলানো বা জমা রাখা লেখা থেকে শুধু নিরাপদ অংশ রাখে
  function clean(html, eg) {
    const doc = new DOMParser().parseFromString(html, 'text/html');
    for (const e of [...doc.body.querySelectorAll('*')]) {
      if (e.tagName === 'IMG' && !/^data:image\/(jpeg|png);base64,/.test(e.getAttribute('src') || '')) { e.remove(); continue; }
      if (!OKTAG[e.tagName]) { e.replaceWith(...(/^(SCRIPT|STYLE|IFRAME|OBJECT|SVG|MATH|TEMPLATE)$/i.test(e.tagName) ? [] : e.childNodes)); continue; }
      for (const a of [...e.attributes]) if (!(a.name === 'class' && /^[\w -]+$/.test(a.value)) && !(/^(col|row)span$/.test(a.name) && /^\d$/.test(a.value)) && !(e.tagName === 'IMG' && a.name === 'src' && /^data:image\/(jpeg|png);base64,/.test(a.value))) e.removeAttribute(a.name);
      if (eg && e.className === 'eg' && !eg.has(e.textContent)) e.replaceWith(...e.childNodes); // নমুনা বদলালে সেটি আসল লেখা
    }
    return doc.body.innerHTML;
  }
  let blocks = [], samples = new Set();
  function make() {
    const n = {}; blocks = K.build(d, S.v).map(([c, h]) => { const k = c.split(' ')[0]; n[k] = (n[k] ?? -1) + 1; return { k: k + n[k], c, h }; });
    const t = document.createElement('template'); t.innerHTML = blocks.map(b => b.h).join(''); samples = new Set([...t.content.querySelectorAll('.eg')].map(e => e.textContent)); return blocks;
  }
  function node(b) { const e = el('div', { className: 'blk b-' + b.c }); e.dataset.k = b.k; e.innerHTML = S.edits[b.k] !== undefined ? clean(S.edits[b.k]) : b.h; return e; }
  // লম্বা অনুচ্ছেদ পাতার শেষে শব্দের ফাঁকে ভাঙে
  function split(e, room) {
    const top = e.getBoundingClientRect().top, spots = [], w = document.createTreeWalker(e, 4); for (let t; t = w.nextNode();) for (const m of t.data.matchAll(/\s+/g)) spots.push([t, m.index]);
    const r = document.createRange(); r.setStart(e, 0); let lo = 0, hi = spots.length; while (lo < hi) { const m = (lo + hi) >> 1; r.setEnd(...spots[m]); r.getBoundingClientRect().bottom - top <= room ? lo = m + 1 : hi = m; }
    if (lo < 6) return null; r.setStart(...spots[lo - 1]); r.setEnd(e, e.childNodes.length); const c = e.cloneNode(false); c.append(r.extractContents()); c.classList.remove('gap'); e.classList.add('cut'); return c;
  }
  function flow(list, caps) {
    lab.replaceChildren(...list.map(node)); const pages = [[]]; let used = 0, q = [...lab.children];
    const H = e => { const s = getComputedStyle(e); return [e.getBoundingClientRect().height, parseFloat(s.marginTop), parseFloat(s.marginBottom)]; };
    while (q.length) {
      const e = q.shift(), [h, mt, mb] = H(e), cap = caps(pages.length - 1), t = used ? mt : 0, next = q[0];
      const need = h + (e.classList.contains('b-h') && next ? Math.min(H(next)[0], 60) : 0);
      if (used + t + need <= cap + .5) { pages.at(-1).push(e); used += t + h + mb; continue; }
      if (/\bb-(p|n)\b/.test(e.className) && cap - used > 90) { const rest = split(e, cap - used - t); if (rest) { e.after(rest); pages.at(-1).push(e); pages.push([]); used = 0; q.unshift(rest); continue; } }
      if (used) { pages.push([]); used = 0; q.unshift(e); continue; }
      pages.at(-1).push(e); used = cap; // এক পাতার চেয়ে বড় ছক
    }
    return pages;
  }
  function draw() {
    clearTimeout(draw.t); if (box.contains(document.activeElement) === false && $('pages').contains(document.activeElement)) return;
    const list = make(), legal = S.paper === 'legal', W = legal ? 816 : 794, HH = legal ? 1343 : 1122, onStamp = stamp && legal, side = d.plain ? 124 : 156, top = onStamp ? S.gap * 96 : d.plain ? 52 : 76, bot = stamp ? 76 : d.plain ? 44 : 68;
    const N = +S.n, cap = i => HH - bot - (onStamp && i >= N ? 76 : top); lab.className = 'sheet lab' + (d.plain ? ' cv' : ''); lab.style.width = W - side + 'px';
    const base = (d.id === 'chakri-form' ? 14.6 : d.plain ? 17 : 18.6) + S.size * 1.2, set = (f, l) => { for (const x of [lab, $('pages')]) { x.style.setProperty('--fs', f + 'px'); x.style.setProperty('--lh', l); x.style.setProperty('--ff', `"${S.font}"`); } };
    let pages;
    if (onStamp) { // যতটা ফাঁক দিলে লেখা ঠিক N পাতা ভরে
      for (let l = 2.2; l >= 1.45; l -= .15) { set(base, l.toFixed(2)); pages = flow(list, cap); if (pages.length <= N) break; }
      if (pages.length < N) { const tall = pages.map(p => p.reduce((a, e) => a + e.offsetHeight + 12, 0)).reduce((a, b) => a + b, 0); for (let c = tall / N; c < cap(0); c += 30) { const p = flow(list, i => Math.min(c, cap(i))); pages = p; if (p.length <= N) break; } }
    } else for (let f = base, l = d.plain ? 1.5 : 1.65; ; f -= .6, l = Math.max(1.4, l - .03)) { set(f, l.toFixed(2)); pages = flow(list, cap); if (pages.length < 2 || f - .6 < (d.id === 'chakri-form' ? 11.5 : d.plain ? 13.6 : 15) || S.size > 0) { if (pages.length > 1 && f < base && !(d.id === 'chakri-form')) { set(base, d.plain ? 1.5 : 1.65); pages = flow(list, cap); } break; } }
    const sheets = pages.map((p, i) => {
      const st = onStamp && i < N, s = el('div', { className: 'sheet' + (legal ? ' legal' : '') + (d.plain ? ' cv' : '') }), inn = el('div', { className: 'in' }, ...p); s.style.setProperty('--top', (onStamp && !st ? 76 : top) + 'px'); s.style.setProperty('--bot', bot + 'px'); if (d.plain) { inn.style.top = top + 'px'; }
      if (st) s.append(el('div', { className: 'stampgap', text: 'স্ট্যাম্পের ছাপা অংশ, এখানে কিছু ছাপা হবে না' }));
      s.append(inn); if (stamp && pages.length > 1) s.append(el('div', { className: 'pgfoot' }, el('span', { text: i < pages.length - 1 ? d.fields.some(f => f.k === 'b_name') ? 'স্বাক্ষর: প্রথম পক্ষ .................... দ্বিতীয় পক্ষ ....................' : 'স্বাক্ষর: ....................' : '' }), el('span', { text: `পাতা ${K.bn(i + 1)}/${K.bn(pages.length)}` })));
      for (const e of p) { e.contentEditable = 'true'; e.spellcheck = false; e.setAttribute('role', 'textbox'); e.setAttribute('aria-label', 'লেখা বদলান'); } return s;
    });
    $('pages').replaceChildren(...sheets); zoom(W); $('page-css').textContent = `@page{size:${legal ? '8.5in 14in' : '210mm 297mm'};margin:0}`;
    const left = $('pages').querySelectorAll('.eg').length; $('left').textContent = left ? `${K.bn(left)}টি ঘর খালি। সেখানে নমুনা দেখাচ্ছে, ছাপায় হাতে লেখার ফোঁটা দাগ আসবে।` : 'সব ঘর ভরা। এবার প্রিন্ট করুন।';
    $('undo').hidden = !Object.keys(S.edits).length; if (onStamp) $('nhint').textContent = pages.length > N ? `লেখা বেশি, তাই স্ট্যাম্পের পর আরও ${K.bn(pages.length - N)}টি সাদা পাতা লাগবে।` : '';
    keep();
  }
  function zoom(W = $('pages').firstChild?.classList.contains('legal') ? 816 : 794) { const k = Math.min(1, ($('view').clientWidth - 24) / W); $('pages').style.zoom = k; }
  const later = () => { clearTimeout(draw.t); draw.t = setTimeout(draw, 160); };
  // কাগজের ওপর লেখা বদলানো
  $('pages').addEventListener('focusout', e => {
    const b = e.target.closest('.blk'); if (!b) return; const k = b.dataset.k, org = blocks.find(x => x.k === k), h = clean([...$('pages').querySelectorAll(`.blk[data-k="${k}"]`)].map(x => x.innerHTML).join(''), samples);
    const flat = s => { const t = el('div'); t.innerHTML = s; return t.textContent.replace(/\s+/g, ''); }; if (flat(h) !== flat(S.edits[k] ?? org.h)) { if (flat(h) === flat(org.h)) delete S.edits[k]; else S.edits[k] = h; }
    setTimeout(() => $('pages').contains(document.activeElement) || draw());
  });
  $('pages').addEventListener('paste', e => { e.preventDefault(); document.execCommand('insertText', false, e.clipboardData.getData('text/plain')); });
  $('undo').onclick = () => { S.edits = {}; draw(); say('হাতে বদলানো লেখা সরিয়ে আগের লেখা ফেরানো হয়েছে'); };

  // ---------- মনে রাখা: গ্রাহকের তথ্য শুধু এই ট্যাব খোলা থাকা পর্যন্ত ----------
  const own = 'doc-' + d.id; let hot = false;
  function keep() { if (!hot) return; store(sessionStorage, own, { v: S.v, edits: S.edits, id: S.id }); const p = store(sessionStorage, 'doc-person') || {}; for (const k of PERSON) if (S.v['a_' + k] !== undefined) p[k] = S.v['a_' + k]; store(sessionStorage, 'doc-person', p); const { font, size, paper, gap, n } = S; store(localStorage, 'doc-paper-' + (stamp ? 'stamp' : 'a4'), { font, size, paper, gap, n }); }
  function remember() { for (const k of KEEP) { const s = String(S.v[k] || '').trim(); if (s && d.fields.some(f => f.k === k)) hist[k] = [s, ...(hist[k] || []).filter(x => x !== s)].slice(0, 12); } store(localStorage, 'doc-hist', hist); if (d.cat === 'shop') store(localStorage, 'doc-shop', { inst: S.v.inst || '', place: S.v.place || '' }); }
  $('fresh').onclick = () => { S.v = {}; S.edits = {}; S.id = 0; try { for (const k of Object.keys(sessionStorage)) if (k.startsWith('doc-')) sessionStorage.removeItem(k); } catch { /* বন্ধ */ } if (d.cat === 'shop') shop(); form(); draw(); scrollTo(0, 0); say('নতুন গ্রাহকের জন্য ঘরগুলো খালি করা হয়েছে'); };
  const shop = () => { const s = store(localStorage, 'doc-shop'); if (s) for (const k of ['inst', 'place']) if (s[k]) S.v[k] = s[k]; };

  // ---------- অনুমতি, প্রিন্ট, Word ----------
  const post = b => fetch('api.php', { method: 'POST', headers: { 'X-CSRF': M.csrf }, body: new URLSearchParams(b) }).then(r => r.json());
  function ask(t, s, links) { const g = $('gate'); g.children[0].textContent = t; g.children[1].textContent = s; g.children[2].replaceChildren(...links.map(([a, h], i) => el('a', { text: a, href: h, className: i ? '' : 'main' })), el('button', { type: 'button', text: 'পরে', onclick: () => g.close() })); g.showModal(); }
  const login = () => ask('লগইন করে নিন', 'লেখাগুলো এই ট্যাবে থেকে যাবে। লগইন করে ফিরে এলেই কাজ শেষ করতে পারবেন।', [...(M.signup ? [['ফ্রি অ্যাকাউন্ট খুলুন', 'register.php']] : []), ['লগইন', 'login.php']]);
  async function allowed() {
    let r; try { r = await post({ do: 'doc', id: d.id }); } catch { say('সংযোগ পাওয়া যাচ্ছে না। আবার চেষ্টা করুন।'); return false; }
    if (r.ok) { remember(); return true; } if (r.why === 'login') login(); else if (r.why === 'premium') ask('এটি প্রিমিয়াম সেবা', 'প্যাকেজ নিলে দোকানের সব কাজ যত খুশি করতে পারবেন।', [['প্যাকেজ দেখুন', 'account.php']]); else say(r.why === 'stale' ? 'পেজটি রিফ্রেশ করে আবার চেষ্টা করুন' : 'এই কাজটি এখন বন্ধ আছে'); return false;
  }
  $('print').onclick = async () => { document.activeElement.blur(); draw(); if (await allowed()) { await document.fonts.ready; print(); } };
  $('word').onclick = async () => {
    document.activeElement.blur(); draw(); if (!await allowed()) return;
    const t = el('div', {}, ...make().map(node)); for (const e of t.querySelectorAll('.eg')) e.replaceWith('.'.repeat(Math.max(10, e.textContent.length * 2)));
    for (const e of t.querySelectorAll('.cvtop,.formtop')) { const tr = el('tr', {}, ...[...e.children].map(c => el('td', {}, ...c.childNodes))); e.replaceWith(el('table', { className: 'top' }, tr)); } for (const i of t.querySelectorAll('img')) { i.width = 125; i.height = 157; }
    const legal = S.paper === 'legal', on = stamp && legal, css = `@page S{size:${legal ? '8.5in 14in' : '21cm 29.7cm'};margin:${on ? S.gap + 'in' : '2cm'} 2cm 2cm 2.1cm}div.S{page:S}body,td{font-family:"Nirmala UI","Vrinda",sans-serif;font-size:${d.plain ? 12 : 13}pt;line-height:150%}table{border-collapse:collapse;width:100%}td,th{vertical-align:top}.grid td,.grid th{border:1px solid #000;padding:2pt 5pt}.blk{margin-bottom:7pt}.b-c,.c{text-align:center}.big{font-size:17pt;font-weight:bold}.b-rt,.r{text-align:right}.b-p,.b-n{text-align:justify}.b-h{font-weight:bold;border-bottom:1px solid #000}h2{font-size:17pt;margin:0}.bx i{border:1px solid #000;font-style:normal;padding:0 3pt}`;
    const html = `\ufeff<html xmlns:w="urn:schemas-microsoft-com:office:word"><head><meta charset="utf-8"><title>${K.esc(d.name)}</title><!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View></w:WordDocument></xml><![endif]--><style>${css}</style></head><body><div class="S">${t.innerHTML}</div></body></html>`;
    const a = el('a', { href: URL.createObjectURL(new Blob([html], { type: 'application/msword' })), download: `${d.id}-${K.today}.doc` }); a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 30000); say('Word ফাইল নামানো হয়েছে');
  };
  $('save').onclick = async () => {
    document.activeElement.blur(); if (!M.user) return login(); const who = S.v.a_name || S.v.e_name || S.v.b_name || S.v.inst || ''; const data = JSON.stringify({ v: S.v, edits: S.edits });
    try { const r = await post({ do: 'doc_save', id: d.id, sid: S.id || 0, title: who, data }); if (r.ok) { S.id = r.sid; keep(); remember(); say('জমা রাখা হয়েছে। "দোকানের কাজ" পেজে "জমা রাখা কাগজ" অংশে পাবেন।'); } else say(r.why === 'big' ? 'ছবি বা লেখা বেশি বড়, জমা রাখা গেল না' : r.why === 'full' ? 'জমার সীমা শেষ। পুরোনো কিছু কাগজ মুছে দিন।' : 'জমা রাখা যায়নি। আবার চেষ্টা করুন।'); } catch { say('সংযোগ পাওয়া যাচ্ছে না'); }
  };

  // ---------- কাগজের মাপ ----------
  for (const [id, k, num] of [['font', 'font'], ['size', 'size', 1], ['paper', 'paper'], ['gap', 'gap', 1], ['sheets', 'n', 1]]) { const x = $(id); if (!x) continue; x.value = S[k]; x.oninput = () => { S[k] = num ? +x.value : x.value; if ($('gapv')) $('gapv').textContent = K.bn(S.gap) + ' ইঞ্চি'; sizes(); later(); }; }
  const sizes = () => { for (const e of document.querySelectorAll('.onstamp')) e.hidden = S.paper !== 'legal'; }; if (stamp) { $('gapv').textContent = K.bn(S.gap) + ' ইঞ্চি'; sizes(); }
  $('see').onclick = () => $('view').scrollIntoView();
  addEventListener('resize', () => zoom()); addEventListener('beforeprint', () => { $('pages').style.zoom = 1; }); addEventListener('afterprint', () => zoom());

  const s = M.saved || store(sessionStorage, own), p = store(sessionStorage, 'doc-person') || {}; if (d.cat === 'shop') shop();
  if (!M.saved) for (const k of PERSON) if (p[k] && d.fields.some(f => f.k === 'a_' + k)) S.v['a_' + k] = p[k];
  if (s && s.v && typeof s.v === 'object') { Object.assign(S.v, s.v); S.edits = s.edits && typeof s.edits === 'object' && !Array.isArray(s.edits) ? s.edits : {}; S.id = M.saved ? M.sid : s.id || 0; if (!M.saved) for (const k of PERSON) if (p[k] && ('a_' + k) in S.v) S.v['a_' + k] = p[k]; }
  form(); draw(); hot = true; document.fonts.load(`400 18px "${S.font}"`, 'অA').then(() => document.fonts.ready).then(draw); document.fonts.load(`700 18px "${S.font}"`, 'অA').then(draw);
})();
