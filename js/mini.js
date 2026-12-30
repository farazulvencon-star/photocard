/* কাগজের ছোট নমুনা: আসল কাগজের লেখা দিয়েই আঁকা */
(() => {
  const io = new IntersectionObserver(es => { for (const { isIntersecting, target: m } of es) if (isIntersecting) { io.unobserve(m); one(m); } }, { rootMargin: '300px' });
  function one(m) {
    const d = DocKit.DOCS.find(x => x.id === m.dataset.doc); if (!d) return; const s = document.createElement('div'), n = document.createElement('div'); s.className = 'sheet' + (d.plain ? ' cv' : ''); n.className = 'in';
    if (d.cat === 'stamp') { s.style.setProperty('--top', '230px'); const g = document.createElement('div'); g.className = 'stampgap'; g.textContent = 'স্ট্যাম্প'; g.style.fontSize = '46px'; s.append(g); }
    if (d.id === 'chakri-form') s.style.setProperty('--fs', '14.6px'); else if (d.plain) s.style.setProperty('--fs', '17px');
    for (const [c, h] of DocKit.build(d, {})) { const b = document.createElement('div'); b.className = 'blk b-' + c; b.innerHTML = h; n.append(b); }
    for (const e of n.querySelectorAll('.eg')) e.className = ''; s.append(n); s.inert = true; m.replaceChildren(s); const fit = () => s.style.transform = `scale(${m.clientWidth / 794})`; fit(); new ResizeObserver(fit).observe(m);
  }
  document.querySelectorAll('[data-doc]').forEach(m => io.observe(m));
  // খোঁজা ও বিভাগ
  const q = document.getElementById('find'), list = [...document.querySelectorAll('.tasks [data-find]')], chips = [...document.querySelectorAll('[data-cat-f]')], none = document.getElementById('none'); if (!q) return; let cat = '';
  const norm = s => s.normalize('NFC').toLowerCase().replace(/[িী]/g, 'ি').replace(/[ুূ]/g, 'ু').replace(/[শষস]/g, 'স').replace(/ণ/g, 'ন').replace(/[জয](?!়)/g, 'জ').replace(/[\s\-ঁ্]/g, ''), keys = list.map(a => norm(a.dataset.find)), pop = q.dataset.pop !== undefined;
  const late = q.dataset.late !== undefined && document.getElementById('hits'), main = document.getElementById('suites');
  function show() { if (late) { late.hidden = !q.value.trim(); main.hidden = !late.hidden; if (late.hidden) { none.hidden = true; return; } } const w = q.value.trim().split(/\s+/).map(norm).filter(Boolean); let n = 0; list.forEach((a, i) => { const on = w.length ? w.every(x => keys[i].includes(x)) : pop ? a.dataset.pop !== undefined : true, ok = on && (!cat || a.dataset.cat === cat); a.hidden = !ok; n += ok; }); if (none) none.hidden = n > 0; document.querySelectorAll('.tasks section').forEach(s => s.hidden = !s.querySelector('[data-find]:not([hidden])')); }
  q.oninput = show; q.onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); if (q.value.trim()) { const a = list.find(a => !a.hidden); a && (a.querySelector('a') || a).click(); }; } };
  chips.forEach(b => b.onclick = () => { cat = b.dataset.catF; chips.forEach(x => x.setAttribute('aria-pressed', x === b)); show(); }); show();
})();
