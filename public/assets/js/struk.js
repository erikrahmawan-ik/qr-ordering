const tombolCetak = document.querySelector('#cetak-struk, #cetak-qr-meja');

if (tombolCetak) {
    tombolCetak.addEventListener('click', () => window.print());
}
