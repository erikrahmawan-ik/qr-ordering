const kolomPencarian = document.querySelector('#cari-menu');

if (kolomPencarian) {
    const navigasiKategori = document.querySelector('.category-nav');
    const statusPencarian = document.querySelector('#status-pencarian');
    const kelompokMenu = Array.from(document.querySelectorAll('.catalog-category'), (bagian) => ({
        bagian,
        tautan: navigasiKategori.querySelector('a[href="#' + bagian.id + '"]').parentElement,
        menu: Array.from(bagian.querySelectorAll('.menu-card'), (kartu) => ({
            kartu,
            nama: kartu.querySelector('h3').textContent.toLowerCase(),
        })),
    }));

    function saringMenu() {
        const kataKunci = kolomPencarian.value.trim().toLowerCase();
        let adaHasil = false;

        for (const kelompok of kelompokMenu) {
            let kategoriCocok = false;

            for (const menu of kelompok.menu) {
                const cocok = menu.nama.includes(kataKunci);
                menu.kartu.hidden = !cocok;
                kategoriCocok = kategoriCocok || cocok;
            }

            kelompok.bagian.hidden = !kategoriCocok;
            kelompok.tautan.hidden = !kategoriCocok;
            adaHasil = adaHasil || kategoriCocok;
        }

        navigasiKategori.hidden = !adaHasil;
        statusPencarian.textContent = adaHasil ? '' : 'Menu tidak ditemukan.';
    }

    kolomPencarian.addEventListener('input', saringMenu);
    saringMenu();
}


const opsiMenu = document.querySelector('#opsi-menu');

if (opsiMenu) {
    const hargaDetailMenu = document.querySelector('#harga-detail-menu');
    const hargaDasar = Math.round(Number(opsiMenu.dataset.hargaDasar) * 100);
    const kelompokOpsi = opsiMenu.querySelectorAll('fieldset:not([disabled])');

    function perbaruiHargaMenu() {
        let harga = hargaDasar;

        for (const kelompok of kelompokOpsi) {
            const pilihanTunggal = kelompok.querySelector('option:checked, input[type="radio"]:checked');
            if (pilihanTunggal?.dataset.harga) {
                harga += Math.round(Number(pilihanTunggal.dataset.harga) * 100);
            }

            const pilihanCentang = [...kelompok.querySelectorAll('input[type="checkbox"]')];
            const pilihanTerpilih = pilihanCentang.filter((pilihan) => pilihan.checked);
            const batasTercapai = pilihanTerpilih.length >= Number(kelompok.dataset.maksimum);

            for (const pilihan of pilihanCentang) {
                pilihan.disabled = batasTercapai && !pilihan.checked;
                if (pilihan.checked) {
                    harga += Math.round(Number(pilihan.dataset.harga) * 100);
                }
            }
        }

        const desimal = harga % 100 === 0 ? 0 : 2;
        hargaDetailMenu.textContent = 'Rp' + (harga / 100).toLocaleString('id-ID', {
            minimumFractionDigits: desimal,
            maximumFractionDigits: desimal,
        });
    }

    opsiMenu.addEventListener('change', perbaruiHargaMenu);
    perbaruiHargaMenu();
}

const tombolPesan = document.querySelector('#pesan-sekarang');

if (tombolPesan) {
    tombolPesan.form.addEventListener('submit', (event) => {
        if (tombolPesan.disabled) {
            event.preventDefault();
            return;
        }

        tombolPesan.disabled = true;
        tombolPesan.textContent = 'Mengirim pesanan…';
    });

    window.addEventListener('pageshow', () => {
        tombolPesan.disabled = false;
        tombolPesan.textContent = 'Pesan Sekarang';
    });
}

const notifikasiKeranjang = document.querySelector('#notifikasi-keranjang');

if (notifikasiKeranjang) {
    window.setTimeout(() => {
        notifikasiKeranjang.hidden = true;
    }, 3000);
}


const judulKeranjang = document.querySelector('#judul-keranjang');

if (judulKeranjang) {
    const halamanKeranjang = judulKeranjang.closest('main');
    let sedangMemperbarui = false;

    halamanKeranjang.addEventListener('submit', async (event) => {
        const formulir = event.target;
        const aksi = event.submitter?.value;

        if (sedangMemperbarui) {
            event.preventDefault();
            return;
        }

        if (!formulir.matches('.kontrol-item') || !['tambah', 'kurangi'].includes(aksi)) {
            return;
        }

        event.preventDefault();
        sedangMemperbarui = true;
        const data = new FormData(formulir);
        data.set('aksi', aksi);
        const kartu = formulir.closest('.menu-card');
        const pesan = kartu.querySelector('.pesan-kontrol-keranjang');
        pesan.textContent = '';

        try {
            const respons = await fetch(formulir.action, { method: 'POST', body: data });
            const halamanBaru = new DOMParser().parseFromString(await respons.text(), 'text/html');
            if (!respons.ok) {
                throw new Error(halamanBaru.querySelector('#pesan-keranjang')?.textContent.trim() || 'Keranjang gagal diperbarui.');
            }

            const itemBaru = [...halamanBaru.querySelectorAll('.kontrol-item input[name="item"]')]
                .find((item) => item.value === data.get('item'));
            const totalBaru = halamanBaru.querySelector('#total-keranjang');
            if (!itemBaru || !totalBaru) {
                throw new Error('Isi keranjang berubah. Muat ulang halaman untuk melihat keranjang terbaru.');
            }

            const kartuBaru = itemBaru.closest('.menu-card');
            const fokusPadaTombol = document.activeElement === event.submitter;
            kartu.replaceWith(kartuBaru);
            halamanKeranjang.querySelector('#total-keranjang').textContent = totalBaru.textContent;
            if (fokusPadaTombol) {
                const tombol = kartuBaru.querySelector('button[value="' + aksi + '"]:enabled')
                    ?? kartuBaru.querySelector('.kontrol-item button:enabled');
                tombol?.focus({ preventScroll: true });
            }
        } catch (kesalahan) {
            pesan.textContent = kesalahan instanceof TypeError
                ? 'Koneksi terputus. Muat ulang halaman untuk memeriksa jumlah terbaru.'
                : kesalahan.message;
        } finally {
            sedangMemperbarui = false;
        }
    });

    const batal = halamanKeranjang.querySelector('[data-batal-kosongkan]');
    batal?.addEventListener('click', (event) => {
        event.preventDefault();
        const konfirmasi = batal.closest('details');
        konfirmasi.open = false;
        konfirmasi.querySelector('summary').focus({ preventScroll: true });
    });
}

const snapDiHalaman = document.querySelector('#snap-di-halaman');

if (snapDiHalaman) {
    const pesanSnap = document.querySelector('#pesan-snap-embed');
    const statusSiap = 'Pilih Cek status pembayaran setelah simulasi selesai.';
    const cobaLagi = document.querySelector('#coba-lagi-snap');

    function tampilkanKesalahanSnap() {
        pesanSnap.textContent = 'Pembayaran belum bisa dimuat. Silakan coba lagi.';
        cobaLagi.hidden = false;
    }

    if (!window.snap || document.documentElement.clientWidth < 320) {
        tampilkanKesalahanSnap();
    } else {
        try {
            snapDiHalaman.hidden = false;
            window.snap.embed(snapDiHalaman.dataset.token, {
                embedId: snapDiHalaman.id,
                language: 'id',
                onSuccess: () => { pesanSnap.textContent = statusSiap; },
                onPending: () => { pesanSnap.textContent = statusSiap; },
                onError: tampilkanKesalahanSnap,
            });
        } catch {
            snapDiHalaman.hidden = true;
            tampilkanKesalahanSnap();
        }
    }
}
