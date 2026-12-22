// E-ticket: gambar QR dari kode tiket.
document.querySelectorAll('.qr').forEach(el => new QRCode(el, { text: el.dataset.code, width: 110, height: 110 }));
