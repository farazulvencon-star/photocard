/* হোমপেজের কার্ডগুলো আসল টেমপ্লেট দিয়েই আঁকা হয়, তাই টেমপ্লেট বদলালে এখানেও বদলায় */
(async () => {
  const pic = n => ({ img: Samples[n](), z: 1, x: .5, y: .5 }), P = {}, photo = n => P[n] ??= pic(n);
  const now = new Date(), pad = n => String(n).padStart(2, '0');
  const base = { name: 'আপনার সংবাদ', sub: '', cta: 'বিস্তারিত কমেন্টে', date: `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`, showDate: true, url: '', qr: false, number: '৩ গুণ', person: 'আবদুল করিম', role: 'কৃষক, চরাঞ্চল', credit: '', font: 'Anek Bangla', scale: 1, logo: null, social: { web: 'apnarsite.com', facebook: 'apnarpage', youtube: 'apnarpage', instagram: '', x: '', tiktok: '' } };
  const NEWS = [
    { title: 'পদ্মার চরে সূর্যমুখী চাষ, *নতুন আয়ের পথ* দেখছেন কৃষকেরা', tag: 'সারাদেশ', p: 'field' },
    { title: 'আজও দিনভর বৃষ্টির আভাস, *বের হলে ছাতা রাখুন*', tag: 'আবহাওয়া', p: 'rain' },
    { title: 'শেষ ওভারের নাটকে *তিন উইকেটের জয়*', tag: 'খেলা', p: 'pitch' },
    { title: 'বর্ষা এলেই নদীতে ফেরে *রঙিন পালের নৌকা*', tag: 'ফিচার', p: 'river' }];
  const COL = [['#b80f27', '#ffd42e'], ['#0b4ea2', '#ffcf33'], ['#0a6b4b', '#ffe04a'], ['#00707f', '#ffd166'], ['#e2570b', '#fff0a6'], ['#5b1a78', '#ffc93c']];
  const QUOTE = 'সূর্যমুখী চাষে এবার *তিন গুণ লাভ* হয়েছে, আগামী বছর আরও জমিতে করব';
  let size = 1080;
  function draw(k, i) {
    const t = TEMPLATES.find(t => t.id === k.dataset.t); if (!t) return;
    const H = +k.dataset.h || size, w = Math.min(k.dataset.h || k.closest('.fan,.mapc') ? 600 : 420, Math.ceil(k.clientWidth * Math.min(2, devicePixelRatio)) || 420), n = NEWS[(+k.dataset.n || i) % 4], [primary, accent] = COL[(+k.dataset.c || i) % 6];
    k.width = w; k.height = Math.round(H * w / 1080); const c = k.getContext('2d'); c.scale(w / 1080, w / 1080);
    const own = t.person || t.number; t.draw(c, { ...base, ...n, primary, accent, title: t.person ? QUOTE : n.title, tag: t.number ? 'কৃষি' : n.tag, ...(own ? { title: t.person ? QUOTE : NEWS[0].title } : {}), photo: photo(own ? 'field' : n.p), photo2: photo('river') }, 1080, H);
  }
  await Promise.allSettled([600, 700].flatMap(w => ['Anek Bangla', 'Noto Serif Bengali'].map(f => document.fonts.load(`${w} 40px "${f}"`, 'অক্ষর Ab1'))));
  const all = [...document.querySelectorAll('canvas[data-t]')], io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { io.unobserve(e.target); draw(e.target, all.indexOf(e.target)); } }), { rootMargin: '300px' });
  all.forEach(k => io.observe(k));
  // টেমপ্লেট পেজে মাপ বদলানো
  // বিভাগ বাছাই
  const fl = [...document.querySelectorAll('[data-filter]')];
  fl.forEach(b => b.onclick = () => { fl.forEach(x => x.setAttribute('aria-pressed', x === b)); document.querySelectorAll('.gal [data-cat]').forEach(a => a.hidden = !!b.dataset.filter && a.dataset.cat !== b.dataset.filter); });
  const sw = [...document.querySelectorAll('[data-size]')];
  sw.forEach(b => b.onclick = () => { size = +b.dataset.size; sw.forEach(x => x.setAttribute('aria-pressed', x === b)); all.forEach(k => { k.style.aspectRatio = `1080/${size}`; io.unobserve(k); io.observe(k); }); });
})();
