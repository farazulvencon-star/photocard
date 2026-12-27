/* ফর্ম, প্রিভিউ, সংরক্ষণ ও ডাউনলোড */
{
const gate = window.CardGate;
const $ = i => document.getElementById(i);
const KEY = 'photocard-v1' + (gate?.uid ? '-u' + gate.uid : '');
const SIZES = [['1:1 পোস্ট', 1080, 1080], ['4:5 পোর্ট্রেট', 1080, 1350], ['9:16 স্টোরি', 1080, 1920]];
const FONTS = [['Anek Bangla', 'আনেক'], ['Hind Siliguri', 'হিন্দ শিলিগুড়ি'], ['Noto Serif Bengali', 'নোটো সেরিফ'], ['Baloo Da 2', 'বালু দা']];
const PAL = [['#b80f27', '#ffd42e'], ['#0b4ea2', '#ffcf33'], ['#0a6b4b', '#ffe04a'], ['#141414', '#ff3b3b'], ['#5b1a78', '#ffc93c'], ['#e2570b', '#fff0a6'], ['#00707f', '#ffd166'], ['#7a1130', '#8fe3ff']];
const FIELDS = ['title', 'sub', 'tag', 'date', 'url', 'number', 'person', 'role', 'credit', 'name', 'cta'];
const SOCIAL = ['web', 'facebook', 'youtube', 'instagram', 'x', 'tiktok'];
const pad = n => String(n).padStart(2, '0'), now = new Date();
const today = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;

const S = {
  tpl: 'fade', cta: 'বিস্তারিত কমেন্টে', size: 0,
  title: '', sub: '', tag: '', date: today, showDate: true, url: '', qr: true,
  number: '', person: '', role: '', credit: '', name: 'আপনার সংবাদ',
  social: { web: 'apnarsite.com', facebook: 'apnarpage', youtube: 'apnarpage', instagram: '', x: '', tiktok: '' },
  primary: PAL[0][0], accent: PAL[0][1], font: 'Anek Bangla', scale: 1,
  photo: null, photo2: null, logo: null
};
// নমুনা শুধু প্রিভিউতে: যে অংশ এখনো দেওয়া হয়নি সেখানে বসে। S-এ বা নামানো কার্ডে কখনো যায় না
const DEMO = { title: 'পদ্মার চরে সূর্যমুখী চাষ, *নতুন আয়ের পথ* দেখছেন কৃষকেরা', quote: 'সূর্যমুখী চাষে এবার *তিন গুণ লাভ* হয়েছে, আগামী বছর আরও জমিতে করব', tag: 'সারাদেশ', number: '৩ গুণ', person: 'আবদুল করিম', role: 'কৃষক, চরাঞ্চল', photo: { img: Samples.field(), z: 1, x: .5, y: .5 }, photo2: { img: Samples.river(), z: 1, x: .5, y: .5 } };
const blank = k => !String(S[k] || '').replace(/\*/g, '').trim();
function view(t) {
  const v = { ...S, photo: S.photo || DEMO.photo, photo2: S.photo2 || DEMO.photo2 };
  if (blank('number')) v.number = DEMO.number;
  if (blank('title')) { v.title = t.person ? DEMO.quote : DEMO.title; v.sample = blank('tag'); if (v.sample) v.tag = DEMO.tag; if (blank('person') && blank('role')) { v.person = DEMO.person; v.role = DEMO.role; } }
  return v;
}
// কার্ড নামাতে আর কী লাগবে: [ফর্মের ভাগ, কার্সরের ঘর, বার্তা]
function missing(t) {
  if (blank('title')) return ['news', 'title', t.person ? 'আগে উক্তি লিখুন' : 'আগে শিরোনাম লিখুন'];
  if (t.number && blank('number')) return ['news', 'number', 'আগে বড় সংখ্যাটি লিখুন'];
  if (!t.nophoto && !S.photo) return ['photo', 'photo1', 'আগে নিজের ছবি দিন। কার্ডের ছবিটি নমুনা।'];
  if (t.second && !S.photo2) return ['photo', 'photo2', 'আগে দ্বিতীয় ছবিটি দিন। কার্ডেরটি নমুনা।'];
}
const src = { photo: '', photo2: '', logo: '' }; // সংরক্ষণের জন্য ছবির data URL
const card = $('card'), ctx = card.getContext('2d');
const tpl = () => TEMPLATES.find(t => t.id === S.tpl) || TEMPLATES[0];

// ---------- আঁকা ----------
// অনুমতি না থাকলে প্রিভিউতে জলছাপ; নামানো ফাইলে কখনো থাকে না
function stamp(W, H) {
  ctx.save(); ctx.translate(W / 2, H / 2); ctx.rotate(-.45); Engine.font(ctx, 'Anek Bangla', 54, 800); ctx.textAlign = 'center'; ctx.lineWidth = 3;
  ctx.fillStyle = 'rgba(255,255,255,.42)'; ctx.strokeStyle = 'rgba(0,0,0,.3)';
  for (let y = -H; y < H; y += 210) for (let x = -W; x <= W; x += 620) { ctx.strokeText(gate.site, x + (y / 210 % 2) * 300, y); ctx.fillText(gate.site, x + (y / 210 % 2) * 300, y); }
  ctx.restore();
}
function paint(clean) {
  const [, W, H] = SIZES[S.size];
  if (card.width !== W || card.height !== H) { card.width = W; card.height = H; }
  ctx.setTransform(1, 0, 0, 1, 0, 0); ctx.clearRect(0, 0, W, H);
  $('warn').hidden = !tpl().draw(ctx, view(tpl()), W, H);
  if (!clean && gate?.mark(S.tpl)) stamp(W, H);
  card.setAttribute('aria-label', 'ফটোকার্ড: ' + view(tpl()).title.replace(/\*/g, ''));
}
let thumbT, frame, drawing;
// শতাধিক টেমপ্লেট, তাই শুধু চোখে পড়া ছোট ছবিগুলোই আঁকা হয়, তাও অল্প অল্প করে
const seen = new Set(), stale = new Set();
function drawThumb(b) {
  const [, W, H] = SIZES[S.size], k = b.firstChild, t = TEMPLATES.find(e => e.id === b.dataset.id), r = 220 / W;
  k.width = 220; k.height = Math.round(H * r); const c = k.getContext('2d'); c.scale(r, r);
  const v = view(t); t.draw(c, { ...v, photo: { ...v.photo }, photo2: { ...v.photo2 } }, W, H);
}
function drain() {
  if (drawing) return;
  drawing = requestAnimationFrame(() => { drawing = 0; const t0 = performance.now(); for (const b of seen) if (stale.delete(b)) { drawThumb(b); if (performance.now() - t0 > 12) return drain(); } });
}
const eye = new IntersectionObserver(es => { for (const e of es) e.isIntersecting ? seen.add(e.target) : seen.delete(e.target); drain(); }, { rootMargin: '150px' });
function thumbs() { for (const b of $('tpls').children) stale.add(b); drain(); }
function render(later = true) {
  if (!frame) frame = requestAnimationFrame(() => { frame = 0; paint(); });
  clearTimeout(thumbT); thumbT = setTimeout(() => { thumbs(); if (later) save(); }, 260);
}

// ---------- সংরক্ষণ ----------
const brandData = () => ({ name: S.name, ...S.social, primary: S.primary, accent: S.accent, font: S.font, cta: S.cta });
const cardData = () => { const o = {}; for (const k of ['title', 'sub', 'tag', 'date', 'url', 'number', 'person', 'role', 'credit', 'cta', 'primary', 'accent', 'font', 'tpl', 'size', 'scale', 'showDate', 'qr']) o[k] = S[k]; return o; };
// অ্যাকাউন্টে জমা থাকা তথ্য বসায়
async function fromAccount() {
  const b = gate.saved;
  if (b) {
    for (const k of ['name', 'primary', 'accent', 'cta']) if (k in b.data) S[k] = b.data[k];
    if (FONTS.some(f => f[0] === b.data.font)) S.font = b.data.font;
    for (const k of SOCIAL) S.social[k] = b.data[k] || '';
    S.logo = null; src.logo = ''; if (b.logo) try { S.logo = { img: await load(b.logo) }; src.logo = b.logo; } catch { /* লোগো নষ্ট */ }
  } else if (gate.uid) gate.seed(); // প্রথমবার: ব্রাউজারে যা আছে তা-ই অ্যাকাউন্টে যাবে
  const c = gate.open;
  if (c) {
    for (const k of ['title', 'sub', 'tag', 'date', 'url', 'number', 'person', 'role', 'credit', 'cta', 'primary', 'accent']) if (k in c) S[k] = c[k];
    if (FONTS.some(f => f[0] === c.font)) S.font = c.font;
    S.tpl = c.tpl || S.tpl; S.size = SIZES[+c.size] ? +c.size : 0; S.scale = Math.min(1.4, Math.max(.6, +c.scale || 1)); S.showDate = !!c.showDate; S.qr = !!c.qr;
    S.photo = S.photo2 = null; src.photo = src.photo2 = '';
    history.replaceState(null, '', location.pathname); say('কার্ডের লেখা ও নকশা ফিরেছে। খবরের ছবিটি আবার দিন।');
  }
}
function plain() {
  const view = p => p && { z: p.z, x: p.x, y: p.y };
  return { ...S, photo: view(S.photo), photo2: view(S.photo2), logo: null, src: { ...src } };
}
function save() {
  if (gate) gate.brand(brandData(), src.logo, say);
  const d = plain();
  try { localStorage.setItem(KEY, JSON.stringify(d)); }
  catch { try { d.src = { photo: '', photo2: '', logo: src.logo }; localStorage.setItem(KEY, JSON.stringify(d)); } catch { /* জায়গা নেই বা বন্ধ */ } }
}
const load = u => new Promise((ok, no) => { const i = new Image(); i.onload = () => ok(i); i.onerror = no; i.src = u; });
async function restore(d) {
  if (!d || !d.social) return;
  const { src: s = {}, photo, photo2, logo, sample, ...rest } = d;
  if (sample) for (const k of ['title', 'tag', 'number', 'person', 'role', 'date']) delete rest[k]; // আগের ভার্সনের জমা নমুনা
  Object.assign(S, rest, { social: { ...S.social, ...rest.social } }); if (blank('title') && !S.photo && !s.photo) S.date = today;
  if (!SIZES[S.size]) S.size = 0;
  for (const [k, v] of [['photo', photo], ['photo2', photo2]]) {
    if (s[k]) { try { S[k] = { ...v, img: await load(s[k]) }; src[k] = s[k]; continue; } catch { /* নিচে খালি হবে */ } }
    S[k] = null;
  }
  if (s.logo) try { S.logo = { img: await load(s.logo) }; src.logo = s.logo; } catch { S.logo = null; }
}

// ---------- ফর্ম ----------
function sync() {
  for (const f of FIELDS) $(f).value = S[f];
  for (const f of SOCIAL) $(f).value = S.social[f];
  for (const f of ['primary', 'accent', 'scale']) $(f).value = S[f];
  $('showDate').checked = S.showDate; $('qr').checked = S.qr;
  $('zoom1').value = S.photo ? S.photo.z : 1; $('zoom2').value = S.photo2 ? S.photo2.z : 1;
  marks();
}
function marks() {
  const t = tpl(), press = (box, fn) => [...$(box).children].forEach((b, i) => b.setAttribute('aria-pressed', !!fn(b, i)));
  press('tpls', b => b.dataset.id === S.tpl);
  press('sizes', (b, i) => i === S.size);
  press('pal', (b, i) => PAL[i][0] === S.primary && PAL[i][1] === S.accent); press('fonts', (b, i) => FONTS[i][0] === S.font);
  document.querySelectorAll('[data-need]').forEach(e => e.hidden = !t[e.dataset.need]);
  document.querySelectorAll('.hideq').forEach(e => e.hidden = !!t.person);
  document.querySelector('label[for=title]').textContent = t.person ? 'উক্তি' : 'শিরোনাম';
  $('nologo').hidden = !S.logo;
  const noText = blank('title'), noPic = !t.nophoto && (!S.photo || t.second && !S.photo2);
  $('hint').textContent = noText && noPic ? 'লেখা ও ছবি নমুনা। নিচে নিজের খবর ও ছবি দিন।' : noText ? 'লেখাটি নমুনা। নিচে নিজের শিরোনাম লিখুন।' : noPic ? 'ছবিটি নমুনা। "ছবি" অংশে নিজেরটি দিন।' : t.nophoto ? 'এই টেমপ্লেটে ছবি লাগে না' : 'ছবির জায়গা ঠিক করতে কার্ডের ওপর টানুন';
  $('title').placeholder = 'যেমন: ' + (t.person ? DEMO.quote : DEMO.title);
  for (const k of ['tag', 'number', 'person', 'role']) $(k).placeholder = 'যেমন: ' + DEMO[k];
  if (matchMedia('(min-width:960px)').matches) $('hint').textContent = $('hint').textContent.replace('নিচে', 'ডান পাশে');
  panel();
}
// ফর্মের চার ভাগ, একবারে একটি দেখায়
let part = 'news';
function panel() {
  for (const f of document.querySelectorAll('[data-p]')) f.hidden = f.dataset.p !== part || (part === 'photo' && !!tpl().nophoto);
  for (const b of document.querySelectorAll('.ftabs button')) b.setAttribute('aria-selected', b.dataset.t === part);
  document.querySelector('.nophoto').hidden = part !== 'photo' || !tpl().nophoto;
}
for (const b of document.querySelectorAll('.ftabs button')) b.onclick = () => { part = b.dataset.t; panel(); };
const btn = (label, on) => { const b = document.createElement('button'); b.type = 'button'; b.textContent = label; b.onclick = on; return b; };
const pickd = fn => () => { fn(); marks(); render(); };
SIZES.forEach(([n], i) => $('sizes').append(btn(n, pickd(() => S.size = i))));
TEMPLATES.forEach(t => { const b = btn(t.name, pickd(() => S.tpl = t.id)); b.dataset.id = t.id; b.prepend(document.createElement('canvas')); if (gate?.locked(t.id)) b.insertAdjacentHTML('beforeend', '<em>প্রিমিয়াম</em>'); b.dataset.cat = t.cat; $('tpls').append(b); eye.observe(b); });
// বিভাগ বাছাই
for (const [k, n] of [['', 'সব'], ...Object.entries(TPL_CATS).filter(([k]) => TEMPLATES.some(t => t.cat === k))]) { const b = btn(n, () => { for (const x of $('cats').children) x.setAttribute('aria-pressed', x === b); for (const x of $('tpls').children) x.hidden = !!k && x.dataset.cat !== k; $('tpls').scrollLeft = 0; }); b.setAttribute('aria-pressed', !k); $('cats').append(b); }
PAL.forEach(([a, h], i) => { const b = btn('', () => { S.primary = a; S.accent = h; sync(); render(); }); b.style.background = `linear-gradient(120deg,${a} 58%,${h} 58%)`; b.ariaLabel = 'রঙের জোড়া ' + Engine.bn(i + 1); $('pal').append(b); });
FONTS.forEach(([f, n]) => { const b = btn(n, pickd(() => S.font = f)); b.style.fontFamily = `"${f}"`; $('fonts').append(b); });

// ঘর থেকে বেরোনোর একটু পরে প্রিভিউ বড় হয়, নইলে চাপ দেওয়ার মাঝেই বোতাম সরে যায়
let typeT;
$('form').addEventListener('focusin', e => { if (e.target.matches('textarea,input:not([type=range],[type=checkbox],[type=file],[type=color])')) { clearTimeout(typeT); document.body.classList.add('typing'); } });
$('form').addEventListener('focusout', () => { typeT = setTimeout(() => document.body.classList.remove('typing'), 300); });
$('form').addEventListener('submit', e => e.preventDefault());
$('form').addEventListener('input', e => {
  const { id, value, checked, type } = e.target;
  if (type === 'file') return;
  if (FIELDS.includes(id)) S[id] = value; else if (SOCIAL.includes(id)) S.social[id] = value;
  else if (id === 'scale') S.scale = +value; else if (id === 'primary' || id === 'accent') S[id] = value;
  else if (id === 'showDate' || id === 'qr') S[id] = checked;
  else if (id === 'zoom1' && S.photo) S.photo.z = +value; else if (id === 'zoom2' && S.photo2) S.photo2.z = +value;
  marks(); render();
});
$('mark').onclick = () => {
  const t = $('title'), a = t.selectionStart, b = t.selectionEnd, w = t.value.slice(a, b).trim();
  if (!w) { say('আগে শিরোনামের একটি শব্দ বাছাই করুন'); t.focus(); return; }
  const raw = t.value.slice(a, b), i = raw.indexOf(w);
  t.value = t.value.slice(0, a + i) + (w.includes('*') ? w.replace(/\*/g, '') : `*${w}*`) + t.value.slice(a + i + w.length);
  S.title = t.value; marks(); t.focus(); render();
};
$('nologo').onclick = () => { S.logo = null; src.logo = ''; marks(); render(); };
$('reset').onclick = () => {
  Object.assign(S, { title: '', sub: '', tag: '', url: '', number: '', person: '', role: '', credit: '', photo: null, photo2: null, date: today });
  src.photo = src.photo2 = ''; part = 'news'; sync(); render(); $('title').focus();
};

// ---------- ছবি নেওয়া ----------
let sayT;
function say(s) { $('msg').textContent = s; clearTimeout(sayT); sayT = setTimeout(() => $('msg').textContent = '', 5000); }
async function take(file, slot) {
  if (!file) return;
  const url = URL.createObjectURL(file);
  try {
    const im = await load(url), isLogo = slot === 'logo', svg = file.type === 'image/svg+xml';
    const w = im.naturalWidth || 600, h = im.naturalHeight || 300, k = Math.min(svg ? 800 / Math.max(w, h) : 1, (isLogo ? 640 : 2200) / Math.max(w, h));
    const cv = document.createElement('canvas'); cv.width = Math.max(1, Math.round(w * k)); cv.height = Math.max(1, Math.round(h * k));
    const c = cv.getContext('2d'); c.imageSmoothingQuality = 'high';
    if (!isLogo) { c.fillStyle = '#ffffff'; c.fillRect(0, 0, cv.width, cv.height); }
    c.drawImage(im, 0, 0, cv.width, cv.height);
    src[slot] = isLogo ? cv.toDataURL('image/png') : cv.toDataURL('image/jpeg', .9);
    S[slot] = isLogo ? { img: cv } : { img: cv, z: 1, x: .5, y: .5 };
    if (!isLogo && Math.min(w, h) < 700) say('ছবিটি ছোট, কার্ডে ঝাপসা লাগতে পারে');
    sync(); render();
  } catch { say('ছবিটি খোলা যায়নি। JPG বা PNG দিয়ে চেষ্টা করুন।'); }
  finally { URL.revokeObjectURL(url); }
}
for (const [box, inp, slot] of [['drop1', 'photo1', 'photo'], ['drop2', 'photo2', 'photo2'], ['dropl', 'logo', 'logo']]) {
  $(inp).onchange = e => { take(e.target.files[0], slot); e.target.value = ''; };
  const d = $(box);
  d.ondragover = e => { e.preventDefault(); d.classList.add('over'); };
  d.ondragleave = () => d.classList.remove('over');
  d.ondrop = e => { e.preventDefault(); d.classList.remove('over'); take(e.dataTransfer.files[0], slot); };
}
addEventListener('paste', e => { const f = [...(e.clipboardData?.files || [])].find(f => f.type.startsWith('image/')); if (f) { e.preventDefault(); take(f, 'photo'); } });

// কার্ডের ওপর টেনে ছবি সরানো
let drag;
card.onpointerdown = e => {
  const r = card.getBoundingClientRect(), k = card.width / r.width, t = tpl();
  if (t.nophoto) return;
  const p = t.second && (e.clientX - r.left) * k > card.width / 2 ? S.photo2 : S.photo;
  if (!p || !p.last) return;
  drag = { p, k, x: e.clientX, y: e.clientY, px: p.x, py: p.y }; card.setPointerCapture(e.pointerId);
};
card.onpointermove = e => {
  if (!drag) return;
  const { p, k } = drag, cl = v => Math.min(1, Math.max(0, v));
  if (p.last.sx > 1) p.x = cl(drag.px - (e.clientX - drag.x) * k / p.last.sx);
  if (p.last.sy > 1) p.y = cl(drag.py - (e.clientY - drag.y) * k / p.last.sy);
  render();
};
card.onpointerup = card.onpointercancel = () => drag = null;

// ---------- ডাউনলোড ----------
const blob = type => new Promise(r => { paint(true); card.toBlob(b => { render(false); r(b); }, type, .93); });
let busy = false;
async function allowed() {
  if (!gate) return true;
  if (busy) return false;
  const need = gate.uid && !gate.locked(S.tpl) && missing(tpl());
  if (need) { part = need[0]; panel(); say(need[2]); $(need[1]).focus(); return false; }
  busy = true;
  try { return await gate.spend(S.title, S.tpl, say, cardData()); } finally { busy = false; render(false); }
}
const fname = ext => `photocard-${S.date || today}-${S.tpl}-${card.width}x${card.height}.${ext}`;
const hosted = !!window.claude?.use;
async function download(type, ext) {
  if (!await allowed()) return;
  const data = await blob(type), filename = fname(ext);
  if (hosted) {
    const d = await window.claude.use('downloads');
    if (!d) return say('এই ভিউতে ডাউনলোড বন্ধ। নিজের হোস্টিংয়ে চলবে।');
    try { await d.save({ filename, data }); say('কার্ড ডাউনলোড হয়েছে'); } catch { say('ডাউনলোড হয়নি। আবার চাপ দিন।'); }
    return;
  }
  const a = document.createElement('a'); a.href = URL.createObjectURL(data); a.download = filename; a.click();
  setTimeout(() => URL.revokeObjectURL(a.href), 30000); say('কার্ড ডাউনলোড হয়েছে');
}
$('png').onclick = () => download('image/png', 'png');
$('jpg').onclick = () => download('image/jpeg', 'jpg');
if (!hosted && navigator.canShare) {
  try { $('share').hidden = !navigator.canShare({ files: [new File([''], 'a.png', { type: 'image/png' })] }); } catch { /* শেয়ার নেই */ }
  $('share').onclick = async () => { if (!await allowed()) return; const f = new File([await blob('image/png')], fname('png'), { type: 'image/png' }); try { await navigator.share({ files: [f] }); } catch { /* বাতিল */ } };
}

// ---------- শুরু ----------
async function start(d) {
  if (!d || !d.social) try { d = JSON.parse(localStorage.getItem(KEY) || localStorage.getItem('photocard-v1')); } catch { d = null; }
  try { await restore(d); } catch { /* নষ্ট ড্রাফট হলে নতুন করে শুরু */ }
  if (gate?.want && TEMPLATES.some(t => t.id === gate.want)) S.tpl = gate.want;
  if (gate) { await fromAccount(); if (gate.saved) gate.brand(brandData(), src.logo, say); }
  sync(); render(!!gate); if (gate?.want) document.querySelector('#tpls [aria-pressed=true]')?.scrollIntoView({ block: 'nearest', inline: 'center' });
  // ক্যানভাসে আঁকার আগে অক্ষর নামানো দরকার
  await Promise.allSettled(FONTS.flatMap(([f]) => [600, 700].map(w => document.fonts.load(`${w} 40px "${f}"`, 'অক্ষর Ab1'))));
  render(false);
}
const hot = window.claude?.hot;
hot?.snapshot?.(plain);
hot?.ready ? hot.ready(start) : start(hot?.data);
}
