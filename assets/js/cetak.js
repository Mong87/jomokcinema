// Tombol dengan atribut data-cetak membuka dialog cetak (bisa disimpan sebagai PDF).
document.querySelectorAll('[data-cetak]').forEach(t => t.addEventListener('click', () => window.print()));
