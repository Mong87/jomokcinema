// Halaman pilih kursi: hitung total, animasi pembaruan total, dan kunci kursi yang baru dipesan orang lain.
(() => {
  const form = document.getElementById('form-kursi');
  if (!form) return;

  const harga = parseFloat(form.dataset.harga);
  const kursi = form.querySelectorAll('input[name="kursi[]"]');
  const totalEl = document.getElementById('total');
  let pertama = true;

  const ringkas = () => {
    const dipilih = [...kursi].filter(k => k.checked);
    document.getElementById('dipilih').textContent = dipilih.length ? dipilih.map(k => k.dataset.l).join(', ') : '-';
    totalEl.textContent = 'Rp ' + (dipilih.length * harga).toLocaleString('id-ID');
    document.getElementById('btn').disabled = !dipilih.length;
    if (!pertama) {
      totalEl.classList.remove('is-bumping');
      void totalEl.offsetWidth;
      totalEl.classList.add('is-bumping');
    }
    pertama = false;
  };
  kursi.forEach(k => k.addEventListener('change', ringkas));
  ringkas();

  // Cek tiap 4 detik apakah ada kursi yang baru diambil orang lain.
  setInterval(async () => {
    try {
      const { terisi } = await (await fetch(form.dataset.apiKursi)).json();
      kursi.forEach(k => {
        if (terisi.includes(+k.value) && !k.disabled) {
          k.checked = false;
          k.disabled = true;
          k.title = 'Baru saja dipesan orang lain';
        }
      });
      ringkas();
    } catch (e) { /* abaikan, coba lagi di putaran berikut */ }
  }, 4000);
})();
