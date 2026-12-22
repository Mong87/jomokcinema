// Beranda: filter film lewat dropdown genre, kalender tanggal, rating usia, dan rating bintang.
(() => {
  const bar = document.getElementById('filter-film');
  if (!bar) return;

  const pilihan = { genre: '', tanggal: '', rating: '', bintang: '' };
  const kartuFilm = [...document.querySelectorAll('.film-item')];
  const pesanKosong = document.getElementById('film-kosong');
  const penghitung = document.getElementById('jumlah-film');
  const pembatal = [];
  const gerakAktif = matchMedia('(prefers-reduced-motion: no-preference)').matches;

  // Tampilkan film yang cocok disertai animasi masuk berjenjang halus.
  const terapkan = (animasi = true) => {
    let tampil = 0;
    kartuFilm.forEach(kartu => {
      let adaJadwal = false;
      kartu.querySelectorAll('.tgl').forEach(blok => {
        const cocok = !pilihan.tanggal || blok.dataset.t === pilihan.tanggal;
        blok.style.display = cocok ? '' : 'none';
        adaJadwal = adaJadwal || cocok;
      });
      const cocok = adaJadwal
        && (!pilihan.genre || kartu.dataset.g === pilihan.genre)
        && (!pilihan.rating || kartu.dataset.r === pilihan.rating)
        && (!pilihan.bintang || parseFloat(kartu.dataset.b || 0) >= parseFloat(pilihan.bintang));
      kartu.style.display = cocok ? '' : 'none';
      if (cocok) {
        if (animasi && gerakAktif) {
          kartu.classList.remove('re-enter');
          kartu.style.setProperty('--filter-idx', tampil);
          void kartu.offsetWidth;
          kartu.classList.add('re-enter');
        }
        tampil++;
      }
    });
    penghitung.textContent = tampil;
    pesanKosong.classList.toggle('d-none', tampil > 0);
  };

  bar.querySelectorAll('[data-filter]').forEach(dropdown => {
    const kunci = dropdown.dataset.filter;
    const tombol = dropdown.querySelector('.filter-btn');
    const label = dropdown.querySelector('.filter-nilai');
    const teksSemua = label.textContent;

    const atur = (nilai, teks) => {
      pilihan[kunci] = nilai;
      label.textContent = nilai ? teks : teksSemua;
      tombol.classList.toggle('aktif', nilai !== '');
      terapkan(true);
    };

    if (dropdown.dataset.tersedia) {
      const kalender = buatKalender(dropdown.querySelector('[data-kalender]'), JSON.parse(dropdown.dataset.tersedia), (nilai, teks) => {
        atur(nilai, teks);
        if (window.bootstrap) bootstrap.Dropdown.getOrCreateInstance(tombol).hide();
      });
      pembatal.push(() => kalender.pilih(''));
    } else {
      dropdown.querySelectorAll('.dropdown-item').forEach(item => item.addEventListener('click', () => {
        dropdown.querySelectorAll('.dropdown-item').forEach(x => x.classList.toggle('active', x === item));
        atur(item.dataset.nilai, item.textContent);
      }));
      pembatal.push(() => dropdown.querySelector('.dropdown-item').click());
    }
  });

  document.getElementById('reset-filter').addEventListener('click', () => pembatal.forEach(reset => reset()));
})();
