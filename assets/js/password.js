// Semua kolom password otomatis diberi tombol mata SVG untuk menampilkan atau menyembunyikan isinya.
document.querySelectorAll('input[type="password"]').forEach(kolom => {
  const grup = document.createElement('div');
  grup.className = 'input-group' + (kolom.classList.contains('form-control-sm') ? ' input-group-sm' : '');

  // Pindahkan kelas margin (mb-3, mt-2, ...) dari kolom ke grup supaya tombol sejajar.
  [...kolom.classList].filter(k => /^m[tbsexy]?-\d$/.test(k)).forEach(k => { kolom.classList.remove(k); grup.classList.add(k); });

  const tombol = document.createElement('button');
  tombol.type = 'button';
  tombol.className = 'btn toggle-sandi';
  const atur = tampil => {
    kolom.type = tampil ? 'text' : 'password';
    tombol.innerHTML = '<svg class="ic ic-sm" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><use href="#ic-' + (tampil ? 'eye-off' : 'eye') + '"></use></svg>';
    tombol.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
  };
  atur(false);
  tombol.addEventListener('click', () => atur(kolom.type === 'password'));

  kolom.parentNode.insertBefore(grup, kolom);
  grup.append(kolom, tombol);
});
