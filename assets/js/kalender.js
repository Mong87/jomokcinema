// Kalender kecil untuk filter tanggal. Hanya hari yang punya jadwal yang bisa dipilih.
const NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const NAMA_HARI = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

/**
 * wadah   : elemen tempat kalender digambar.
 * tersedia: { '2026-12-10': 'Kam, 10 Des', ... } hanya tanggal ini yang bisa dipilih.
 * onPilih : fungsi (iso, label) dipanggil saat tanggal dipilih; iso '' berarti pilihan dibatalkan.
 * Mengembalikan { pilih(iso) } untuk mengatur pilihan dari luar (mis. tombol reset).
 */
function buatKalender(wadah, tersedia, onPilih) {
  const daftar = Object.keys(tersedia).sort();
  if (!daftar.length) return { pilih() {} };

  const dua = n => String(n).padStart(2, '0');
  const iso = d => d.getFullYear() + '-' + dua(d.getMonth() + 1) + '-' + dua(d.getDate());
  const indeks = (tahun, bulan) => tahun * 12 + bulan;
  const hariIni = iso(new Date());
  const awal = daftar[0].split('-').map(Number);
  const akhir = daftar[daftar.length - 1].split('-').map(Number);
  const batasAwal = indeks(awal[0], awal[1] - 1), batasAkhir = indeks(akhir[0], akhir[1] - 1);

  const svgPanah = arah => '<svg class="ic ic-sm" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><use href="#ic-chevron-' + arah + '"></use></svg>';

  let tahun = awal[0], bulan = awal[1] - 1, dipilih = '';

  const gambar = () => {
    const kosongAwal = (new Date(tahun, bulan, 1).getDay() + 6) % 7; // pekan dimulai Senin
    const jumlahHari = new Date(tahun, bulan + 1, 0).getDate();
    const sekarang = indeks(tahun, bulan);

    let html = '<div class="kal-kepala">'
      + '<button type="button" class="kal-nav" data-arah="-1" aria-label="Bulan sebelumnya"' + (sekarang <= batasAwal ? ' disabled' : '') + '>' + svgPanah('left') + '</button>'
      + '<strong>' + NAMA_BULAN[bulan] + ' ' + tahun + '</strong>'
      + '<button type="button" class="kal-nav" data-arah="1" aria-label="Bulan berikutnya"' + (sekarang >= batasAkhir ? ' disabled' : '') + '>' + svgPanah('right') + '</button>'
      + '</div><div class="kal-grid">';
    NAMA_HARI.forEach(h => { html += '<div class="kal-nama">' + h + '</div>'; });
    for (let i = 0; i < kosongAwal; i++) html += '<span></span>';
    for (let h = 1; h <= jumlahHari; h++) {
      const tgl = tahun + '-' + dua(bulan + 1) + '-' + dua(h);
      const ada = tgl in tersedia;
      html += '<button type="button" class="kal-hari' + (ada ? ' ada' : '') + (tgl === dipilih ? ' dipilih' : '') + (tgl === hariIni ? ' hari-ini' : '') + '"'
        + (ada ? ' data-tgl="' + tgl + '"' : ' disabled') + '>' + h + '</button>';
    }
    wadah.innerHTML = html + '</div><div class="kal-bawah"><button type="button" class="btn btn-link btn-sm text-decoration-none" data-semua>Semua tanggal</button></div>';
  };

  const pilih = nilai => {
    dipilih = nilai;
    gambar();
    onPilih(nilai, nilai ? tersedia[nilai] : '');
  };

  wadah.addEventListener('click', e => {
    const nav = e.target.closest('[data-arah]'), hari = e.target.closest('[data-tgl]'), semua = e.target.closest('[data-semua]');
    if (nav) {
      bulan += Number(nav.dataset.arah);
      if (bulan < 0) { bulan = 11; tahun--; }
      if (bulan > 11) { bulan = 0; tahun++; }
      gambar();
    } else if (hari) {
      pilih(dipilih === hari.dataset.tgl ? '' : hari.dataset.tgl);
    } else if (semua) {
      pilih('');
    }
  });

  gambar();
  return { pilih };
}
