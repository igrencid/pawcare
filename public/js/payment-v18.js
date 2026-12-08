(() => {
  'use strict';
  const form = document.getElementById('pp-consent-form');
  if (!form) return;
  const consent = document.getElementById('pp-consent');
  const button = document.getElementById('pay-button');
  const text = button.querySelector('span');
  const feedback = document.getElementById('pp-feedback');
  const panel = document.getElementById('pp-deadline');
  const countdown = document.getElementById('pp-countdown');
  const deadline = panel.dataset.deadline
    ? Number(panel.dataset.deadline) : NaN;
  const serverNow = panel.dataset.now
    ? Number(panel.dataset.now) : NaN;
  const start = performance.now();
  let busy = false, elapsed = false;
  const sync = () => { button.disabled = !consent.checked || busy || elapsed; text.textContent = elapsed ? 'Batas waktu terlewati' : busy ? 'Memuat pembayaran…' : 'Bayar sekarang'; };
  const message = value => { feedback.textContent = value; feedback.hidden = !value; };
  const tick = () => {
    if (!Number.isFinite(deadline) ||
        !Number.isFinite(serverNow) ||
        deadline <= 0 || serverNow <= 0) return;
    const remaining = Math.max(0, Math.ceil(deadline - serverNow - (performance.now() - start)/1000));
    countdown.textContent = [Math.floor(remaining/3600),Math.floor(remaining%3600/60),remaining%60].map(n=>String(n).padStart(2,'0')).join(':');
    panel.dataset.urgent = String(remaining < 3600);
    if (!remaining) { elapsed = true; document.getElementById('pp-deadline-note').textContent = 'Batas waktu terlewati. Periksa status pembayaran sebelum melakukan tindakan lain.'; sync(); }
  };
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) tick();
  });
  consent.checked = false; consent.addEventListener('change',sync); tick(); sync();
  if (Number.isFinite(deadline) &&
      Number.isFinite(serverNow) &&
      deadline > 0 && serverNow > 0) {
      setInterval(tick, 1000);
  }
  window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
  form.addEventListener('submit', async event => {
    event.preventDefault(); tick();
    if (!consent.checked || busy || elapsed) return;
    if (!window.snap || typeof window.snap.pay !== 'function') { message('Midtrans belum dapat dimuat. Muat ulang halaman dan coba kembali.'); return; }
    busy = true; sync(); message('');
    try {
      const response = await fetch(form.action,{method:'POST',body:new FormData(form),credentials:'same-origin',headers:{Accept:'application/json'}});
      if (!response.ok) throw new Error(response.status===409 ? 'Pembayaran tidak tersedia atau batas waktu terlewati. Muat ulang dan periksa status.' : 'Konfirmasi pembayaran gagal. Coba kembali.');
      const data = await response.json();
      if (typeof data.token !== 'string' || !data.token) throw new Error('Pembayaran belum tersedia.');
      tick(); if (elapsed) throw new Error('Batas waktu terlewati. Periksa status.');
      const reload = () => window.location.reload();
      window.snap.pay(data.token,{onSuccess:reload,onPending:reload,onClose:reload,onError:reload});
    } catch (error) { busy=false;sync();message(error.message || 'Pembayaran belum dapat dimuat.'); }
  });
})();
