/* প্রথমবার খুললে যে আঁকা নমুনা ছবি দেখা যায় */
const Samples = (() => {
  const cv = f => { const k = document.createElement('canvas'); k.width = 1200; k.height = 1300; f(k.getContext('2d')); return k; };
  let seed = 7; const rnd = () => (seed = seed * 16807 % 2147483647) / 2147483647;
  const sky = (c, a, b) => { const g = c.createLinearGradient(0, 0, 0, 620); g.addColorStop(0, a); g.addColorStop(1, b); c.fillStyle = g; c.fillRect(0, 0, 1200, 1300); };
  const hills = (c, y, amp, col, k) => { c.fillStyle = col; c.beginPath(); c.moveTo(0, 1300); for (let x = 0; x <= 1200; x += 20) c.lineTo(x, y + Math.sin(x / k) * amp + Math.sin(x / k * 2.7) * amp * .4); c.lineTo(1200, 1300); c.fill(); };
  function flower(c, x, y, r) {
    c.strokeStyle = '#2f6b2b'; c.lineWidth = r * .16; c.beginPath(); c.moveTo(x, y); c.quadraticCurveTo(x + r * .2, y + r * 1.6, x, y + r * 3.4); c.stroke();
    c.fillStyle = '#3f8a35'; for (const d of [-1, 1]) { c.beginPath(); c.ellipse(x + d * r * .7, y + r * 1.9, r * .75, r * .3, d * -.5, 0, 7); c.fill(); }
    for (const [n, R, col] of [[18, 1, '#f2a100'], [16, .84, '#ffc928']]) { c.fillStyle = col; for (let i = 0; i < n; i++) { const a = i / n * 6.283 + R; c.beginPath(); c.ellipse(x + Math.cos(a) * r * R * .68, y + Math.sin(a) * r * R * .68, r * .36, r * .13, a, 0, 7); c.fill(); } }
    c.fillStyle = '#5b3212'; c.beginPath(); c.arc(x, y, r * .46, 0, 7); c.fill(); c.fillStyle = '#7d4a1d'; c.beginPath(); c.arc(x, y, r * .27, 0, 7); c.fill();
  }
  function farmer(c, x, y, s) {
    c.save(); c.translate(x, y); c.scale(s, s);
    c.fillStyle = '#23577a'; c.beginPath(); c.moveTo(-62, 300); c.quadraticCurveTo(-78, 40, -34, 18); c.lineTo(34, 18); c.quadraticCurveTo(78, 40, 62, 300); c.fill();
    c.fillStyle = '#8a5230'; c.fillRect(-15, -14, 30, 44); c.beginPath(); c.ellipse(0, -44, 36, 44, 0, 0, 7); c.fill();
    c.fillStyle = '#2b1609'; for (const d of [-13, 13]) { c.beginPath(); c.arc(d, -40, 3.4, 0, 7); c.fill(); }
    c.strokeStyle = '#2b1609'; c.lineWidth = 3.4; c.lineCap = 'round'; c.beginPath(); c.arc(0, -29, 11, .5, 2.64); c.stroke();
    c.fillStyle = '#d6a75a'; c.beginPath(); c.moveTo(-104, -56); c.quadraticCurveTo(0, -84, 104, -56); c.lineTo(0, -138); c.fill();
    c.fillStyle = '#b98740'; c.beginPath(); c.moveTo(-104, -56); c.quadraticCurveTo(0, -84, 104, -56); c.quadraticCurveTo(0, -60, -104, -56); c.fill();
    c.fillStyle = '#d23b2e'; c.beginPath(); c.moveTo(-40, 20); c.quadraticCurveTo(0, 56, 40, 20); c.lineTo(46, 44); c.quadraticCurveTo(0, 82, -46, 44); c.fill(); c.restore();
  }
  function boat(c, x, y, s) {
    c.save(); c.translate(x, y); c.scale(s, s);
    c.fillStyle = '#d8452f'; c.beginPath(); c.moveTo(10, -330); c.quadraticCurveTo(190, -240, 170, -60); c.quadraticCurveTo(80, -90, 10, -60); c.fill();
    c.fillStyle = '#4a2c17'; c.fillRect(0, -350, 10, 350);
    c.fillStyle = '#3a2213'; c.beginPath(); c.moveTo(-260, -50); c.quadraticCurveTo(-150, 20, 0, 18); c.quadraticCurveTo(160, 20, 280, -70); c.quadraticCurveTo(190, 78, 0, 78); c.quadraticCurveTo(-190, 78, -260, -50); c.fill();
    c.fillStyle = '#b98740'; c.beginPath(); c.moveTo(-150, 14); c.quadraticCurveTo(-140, -70, -70, -72); c.quadraticCurveTo(-10, -70, -8, 18); c.fill(); c.restore();
  }
  const field = () => cv(c => {
    sky(c, '#4aa3d8', '#dff0f2'); c.fillStyle = 'rgba(255,255,255,.75)'; for (const [x, y, r] of [[220, 170, 60], [290, 150, 80], [370, 180, 56], [900, 260, 50], [960, 240, 66], [1030, 268, 44]]) { c.beginPath(); c.arc(x, y, r, 0, 7); c.fill(); }
    hills(c, 520, 18, '#7fa58a', 130); c.fillStyle = '#8fc6dc'; c.fillRect(0, 560, 1200, 60); hills(c, 610, 10, '#5f9a3f', 90);
    for (let r = 0; r < 4; r++) { const z = 16 + r * 13; for (let x = rnd() * 40; x < 1200; x += z * 2.1) flower(c, x, 650 + r * 62 + rnd() * 20, z); }
    farmer(c, 640, 620, 1.5);
    for (let r = 0; r < 4; r++) { const z = 62 + r * 14; for (let x = -20 + rnd() * 90; x < 1240; x += z * 2.15) flower(c, x, 920 + r * 105 + rnd() * 40, z); }
  });
  const river = () => cv(c => {
    sky(c, '#e8743b', '#ffd98a'); c.fillStyle = '#fff3c4'; c.beginPath(); c.arc(820, 420, 90, 0, 7); c.fill(); hills(c, 560, 16, '#6d4a4f', 110);
    const g = c.createLinearGradient(0, 600, 0, 1300); g.addColorStop(0, '#e39a5a'); g.addColorStop(1, '#2d5570'); c.fillStyle = g; c.fillRect(0, 600, 1200, 700);
    c.fillStyle = 'rgba(255,240,200,.5)'; for (let i = 0; i < 60; i++) { const y = 620 + rnd() * 640, w = 30 + rnd() * 110; c.fillRect(rnd() * 1200, y, w, 4); }
    boat(c, 560, 860, 1.25); boat(c, 980, 660, .42);
  });
  return { field, river };
})();
