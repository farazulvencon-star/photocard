/* অ্যাকাউন্ট, কার্ডের সীমা ও প্রিমিয়াম টেমপ্লেট। index.php থেকে window.CARD_ME এলে তবেই চালু হয়। */
window.CardGate = window.CARD_ME && (() => {
  const M = window.CARD_ME, rule = id => M.rules[id] || 'all', bn = Engine.bn;
  // বন্ধ রাখা টেমপ্লেট তালিকা থেকেই বাদ
  for (let i = TEMPLATES.length; i--;) if (rule(TEMPLATES[i].id) === 'off') TEMPLATES.splice(i, 1);
  const locked = id => M.limited && rule(id) === 'premium' && !M.premium;
  const mark = id => M.watermark && (!M.user || M.left === 0 || locked(id));

  const dlg = document.createElement('dialog');
  dlg.className = 'gate'; dlg.innerHTML = '<h2></h2><p></p><div class="row"></div>';
  document.body.append(dlg);
  function ask(title, text, links) {
    dlg.children[0].textContent = title; dlg.children[1].textContent = text;
    const row = dlg.children[2]; row.replaceChildren(...links.map(([t, href], i) => { const a = document.createElement('a'); a.textContent = t; a.href = href; if (!i) a.className = 'main'; return a; }));
    const b = document.createElement('button'); b.type = 'button'; b.textContent = 'পরে'; b.onclick = () => dlg.close(); row.append(b);
    dlg.showModal();
  }
  const signup = [...(M.signup ? [['ফ্রি অ্যাকাউন্ট খুলুন', 'register.php']] : []), ['লগইন', 'login.php']];
  const why = {
    login: () => ask('কার্ড নামাতে অ্যাকাউন্ট লাগবে', 'আপনার বানানো কার্ড এই ব্রাউজারে থেকে যাবে। লগইন করে ফিরে এলেই নামাতে পারবেন।', signup),
    limit: () => ask('আপনার কার্ড শেষ', { day: 'কাল আবার ফ্রি কার্ড পাবেন। এখনই লাগলে প্রিমিয়াম নিন।', month: 'আগামী মাসে আবার ফ্রি কার্ড পাবেন। এখনই লাগলে প্রিমিয়াম নিন।' }[M.period] || 'আরও কার্ড বানাতে প্রিমিয়াম নিন।', [['প্যাকেজ দেখুন', 'account.php']]),
    premium: () => ask('এটি প্রিমিয়াম টেমপ্লেট', 'অন্য টেমপ্লেট বাছুন, অথবা প্রিমিয়াম নিয়ে এটি ব্যবহার করুন।', [['প্যাকেজ দেখুন', 'account.php']])
  };
  function show() {
    const a = document.getElementById('mine'); if (!a) return;
    if (M.user) a.textContent = M.left === null ? M.user : `${bn(M.left)}টি কার্ড বাকি`;
  }
  /* কার্ড নামানোর অনুমতি। হলে true, না হলে কারণ দেখায় */
  async function spend(title, tpl, say, data) {
    if (!M.user) return why.login(), false;
    if (locked(tpl)) return why.premium(), false;
    let r;
    try { r = await (await fetch('api.php', { method: 'POST', headers: { 'X-CSRF': M.csrf }, body: new URLSearchParams({ title, tpl, data: JSON.stringify(data) }) })).json(); }
    catch { say('সংযোগ পাওয়া যাচ্ছে না। আবার চেষ্টা করুন।'); return false; }
    if (r.left !== undefined) { M.left = r.left; M.premium = r.premium; show(); }
    if (r.ok) return true;
    if (r.why === 'login') M.user = null;
    if (why[r.why]) why[r.why](); else say({ title: 'আগে শিরোনাম লিখুন', stale: 'পেজটি রিফ্রেশ করে আবার চেষ্টা করুন', tpl: 'এই টেমপ্লেট এখন বন্ধ। অন্যটি বাছুন।' }[r.why] || 'কার্ড নামানো যায়নি');
    return false;
  }
  /* প্রতিষ্ঠানের তথ্য অ্যাকাউন্টে সেভ; logo শুধু বদলালে যায় */
  let base = null, wait, next;
  const send = keep => { clearTimeout(wait); if (!next) return; const { data, logo, sent, say } = next; next = null;
    const body = new URLSearchParams({ do: 'brand', data }); if (sent) body.set('logo', logo);
    fetch('api.php', { method: 'POST', headers: { 'X-CSRF': M.csrf }, body, keepalive: !!keep && !sent }).then(r => r.json()).then(r => { if (!r.ok) throw 0; if (sent) say('লোগো অ্যাকাউন্টে সেভ হয়েছে'); }).catch(() => { base = null; if (sent) say('লোগো অ্যাকাউন্টে সেভ হয়নি। আরও ছোট লোগো দিন।'); }); };
  function brand(data, logo, say) {
    if (!M.user) return;
    const now = [JSON.stringify(data), logo]; if (!base) { base = now; return; }
    if (now[0] === base[0] && now[1] === base[1]) return;
    next = { data: now[0], logo, sent: next?.sent || logo !== base[1], say }; base = now;
    clearTimeout(wait); wait = setTimeout(send, 1200);
  }
  addEventListener('pagehide', () => send(true));
  show();
  return { locked, mark, spend, brand, site: M.site, uid: M.uid, saved: M.brand, open: M.open, want: M.tpl, seed: () => base = ['', ''] };
})();
