// Halaman pembayaran: QR, hitung mundur, dan cek status otomatis.
(() => {
  const root = document.getElementById('pembayaran');
  if (!root) return;
  const { sisa, statusUrl, tiketUrl, qr, aktif } = root.dataset;

  const kotakQr = document.getElementById('qr');
  if (kotakQr && qr) new QRCode(kotakQr, { text: qr, width: 180, height: 180 });

  // Hitung mundur sampai batas bayar.
  let detik = parseInt(sisa, 10) || 0;
  const label = document.getElementById('timer');
  const tampilkan = () => {
    label.textContent = String(Math.floor(detik / 60)).padStart(2, '0') + ':' + String(detik % 60).padStart(2, '0');
  };
  const hitung = setInterval(() => {
    if (detik <= 0) { clearInterval(hitung); setTimeout(() => location.reload(), 1500); return; }
    detik--;
    tampilkan();
  }, 1000);
  tampilkan();

  // Cek status tiap 3 detik, pindah ke e-ticket begitu lunas.
  if (aktif !== '1') return;
  let selesai = false;
  setInterval(async () => {
    if (selesai) return;
    try {
      const { status } = await (await fetch(statusUrl)).json();
      if (status === 'lunas') {
        selesai = true;
        document.getElementById('box').innerHTML =
          '<div class="text-center p-4 pay-ok"><div class="mb-2"><svg class="ic ic-xl" width="56" height="56" viewBox="0 0 24 24" aria-hidden="true"><use href="#ic-check-circle"></use></svg></div>' +
          '<h4 class="text-light fw-bold">Pembayaran diterima</h4><p class="text-muted mb-0">Membuka e-ticket...</p></div>';
        setTimeout(() => { location.href = tiketUrl; }, 1500);
      } else if (status === 'batal') {
        location.reload();
      }
    } catch (e) { /* abaikan, coba lagi 3 detik lagi */ }
  }, 3000);
})();
