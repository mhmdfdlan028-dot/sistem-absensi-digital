// Sidebar mobile
(function () {
  const sb = document.getElementById('sidebar');
  const ov = document.getElementById('overlay');
  const bg = document.getElementById('burger');
  function toggle(open) {
    if (!sb) return;
    sb.classList.toggle('open', open);
    ov && ov.classList.toggle('open', open);
  }
  bg && bg.addEventListener('click', () => toggle(!sb.classList.contains('open')));
  ov && ov.addEventListener('click', () => toggle(false));

  // Modal konfirmasi keluar
  const modal = document.getElementById('modalKeluar');
  document.querySelectorAll('[data-keluar]').forEach(b => b.addEventListener('click', e => {
    e.preventDefault();
    modal && modal.classList.add('open');
  }));
  document.querySelectorAll('[data-tutup-modal]').forEach(b => b.addEventListener('click', () => modal && modal.classList.remove('open')));
  modal && modal.addEventListener('click', e => { if (e.target === modal) modal.classList.remove('open'); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && modal) modal.classList.remove('open'); });

  // Tampilkan / sembunyikan PIN
  document.querySelectorAll('[data-toggle-pin]').forEach(btn => btn.addEventListener('click', () => {
    const inp = document.getElementById(btn.dataset.togglePin);
    if (!inp) return;
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    btn.querySelector('.on').style.display = show ? 'none' : '';
    btn.querySelector('.off').style.display = show ? '' : 'none';
  }));

  // Alert otomatis hilang
  document.querySelectorAll('.alert-ok[data-auto]').forEach(a => setTimeout(() => { a.style.transition = '.4s'; a.style.opacity = 0; setTimeout(() => a.remove(), 400); }, 5000));
})();
