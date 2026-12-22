// Efek interaktif: navbar scroll, tilt 3D + sheen kartu film, stagger fallback, scroll-reveal fallback, dan tombol salin.
(() => {
  const gerakAktif = matchMedia('(prefers-reduced-motion: no-preference)').matches;

  // 1. Navbar menyusut halus dan menambah elevasi saat digulir.
  const nav = document.getElementById('site-nav');
  if (nav) {
    const cekNav = () => nav.classList.toggle('is-scrolled', window.scrollY > 18);
    window.addEventListener('scroll', cekNav, { passive: true });
    cekNav();
  }

  // 2. Fallback --sibling-index untuk browser yang belum mendukung CSS sibling-index().
  if (!CSS.supports('animation-delay: calc(sibling-index() * 0.1s)')) {
    document.querySelectorAll('.stagger-grid').forEach(grid => {
      [...grid.children].forEach((el, idx) => el.style.setProperty('--sibling-index', idx + 1));
    });
  }

  // 3. Fallback IntersectionObserver untuk elemen reveal-on-scroll bila animation-timeline: view() belum didukung.
  if (gerakAktif && !CSS.supports('(animation-timeline: view()) and (animation-range: entry)')) {
    const target = document.querySelectorAll('.reveal-on-scroll');
    if (target.length && 'IntersectionObserver' in window) {
      const io = new IntersectionObserver(entries => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            io.unobserve(entry.target);
          }
        });
      }, { threshold: 0.12 });
      target.forEach(el => {
        el.classList.add('reveal-io-ready');
        io.observe(el);
      });
    }
  }

  // 4. Tilt 3D halus + pantulan cahaya pointer pada kartu film (tanpa gerak berlebih).
  if (gerakAktif && matchMedia('(pointer: fine)').matches) {
    document.querySelectorAll('.film-card').forEach(kartu => {
      let frame = 0;
      kartu.addEventListener('mousemove', e => {
        if (frame) cancelAnimationFrame(frame);
        frame = requestAnimationFrame(() => {
          const r = kartu.getBoundingClientRect();
          const px = (e.clientX - r.left) / r.width;
          const py = (e.clientY - r.top) / r.height;
          kartu.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
          kartu.style.setProperty('--my', (py * 100).toFixed(1) + '%');
          kartu.style.transform = `perspective(800px) rotateY(${((px - 0.5) * 6).toFixed(2)}deg) rotateX(${((0.5 - py) * 6).toFixed(2)}deg) translateY(-6px)`;
        });
      });
      kartu.addEventListener('mouseleave', () => {
        if (frame) cancelAnimationFrame(frame);
        kartu.style.transform = '';
      });
    });
  }

  // 5. Tombol salin (VA) dengan peralihan ikon berbasis state CSS (.is-copied).
  document.querySelectorAll('[data-copy-target]').forEach(btn => {
    const labelAwal = btn.textContent;
    let tmr = 0;
    btn.addEventListener('click', async () => {
      const sumber = document.querySelector(btn.dataset.copyTarget);
      if (!sumber) return;
      try {
        await navigator.clipboard.writeText(sumber.textContent.trim());
        btn.classList.add('is-copied');
        btn.textContent = 'Tersalin';
        clearTimeout(tmr);
        tmr = setTimeout(() => {
          btn.classList.remove('is-copied');
          btn.textContent = labelAwal;
        }, 2000);
      } catch (e) { /* abaikan bila clipboard diblokir browser */ }
    });
  });
})();
