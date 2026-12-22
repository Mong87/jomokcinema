// Slider film di beranda: swipe, drag mouse, panah, dot, jeda aksesibel, dan koreografi slide aktif.
(() => {
  const sl = document.getElementById('slider');
  const wrap = document.getElementById('slider-wrap');
  if (!sl || !wrap) return;

  const slides = [...sl.querySelectorAll('.slide')];
  const dots = [...document.querySelectorAll('#dots button')];
  const btnPause = document.getElementById('slider-pause');
  const jumlah = slides.length;
  const lebar = () => sl.clientWidth || 1;

  let aktif = 0;
  let dijedaUser = matchMedia('(prefers-reduced-motion: reduce)').matches;
  let hover = false;
  let tekan = false, geser = false, x0 = 0, s0 = 0;

  const perbaruiJeda = () => {
    wrap.classList.toggle('is-paused', dijedaUser || hover);
    if (!btnPause) return;
    btnPause.setAttribute('aria-label', dijedaUser ? 'Lanjutkan putar otomatis' : 'Jeda putar otomatis');
    btnPause.innerHTML = '<svg class="ic ic-sm" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><use href="#ic-' + (dijedaUser ? 'play' : 'pause') + '"></use></svg>';
  };

  const tandai = () => {
    const i = Math.max(0, Math.min(jumlah - 1, Math.round(sl.scrollLeft / lebar())));
    if (i !== aktif) {
      aktif = i;
      slides.forEach((s, j) => s.classList.toggle('is-active', j === i));
    }
    dots.forEach((d, j) => {
      const on = j === i;
      d.classList.toggle('on', on);
      d.setAttribute('aria-current', on ? 'true' : 'false');
    });
  };

  const ke = idx => {
    const target = ((idx % jumlah) + jumlah) % jumlah;
    sl.scrollTo({ left: target * lebar(), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  };
  const pindah = d => ke(Math.round(sl.scrollLeft / lebar()) + d);

  const prev = document.getElementById('prev');
  const next = document.getElementById('next');
  if (prev) prev.onclick = () => pindah(-1);
  if (next) next.onclick = () => pindah(1);
  dots.forEach((d, idx) => d.addEventListener('click', () => ke(idx)));

  if (btnPause) {
    btnPause.addEventListener('click', () => {
      dijedaUser = !dijedaUser;
      perbaruiJeda();
    });
  }

  sl.addEventListener('scroll', tandai, { passive: true });
  tandai();
  perbaruiJeda();

  sl.addEventListener('mousedown', e => { tekan = true; geser = false; x0 = e.pageX; s0 = sl.scrollLeft; sl.classList.add('drag'); });
  window.addEventListener('mousemove', e => { if (!tekan) return; const dx = e.pageX - x0; if (Math.abs(dx) > 5) geser = true; sl.scrollLeft = s0 - dx; });
  window.addEventListener('mouseup', () => { if (!tekan) return; tekan = false; sl.classList.remove('drag'); });
  sl.addEventListener('click', e => { if (geser) { e.preventDefault(); e.stopPropagation(); } }, true);

  wrap.addEventListener('mouseenter', () => { hover = true; perbaruiJeda(); });
  wrap.addEventListener('mouseleave', () => { hover = false; perbaruiJeda(); });
  wrap.addEventListener('focusin', () => { hover = true; perbaruiJeda(); });
  wrap.addEventListener('focusout', () => { hover = false; perbaruiJeda(); });

  setInterval(() => {
    if (!dijedaUser && !hover && !tekan && jumlah > 1) pindah(1);
  }, 6000);
})();
