const antreanKasir = document.querySelector('#antrean-kasir');
const tombolSuara = document.querySelector('#suara-pesanan');
const notifikasiKasir = document.querySelector('#notifikasi-kasir');
const statusSuaraKasir = document.querySelector('#status-suara-kasir');
const tautanMasukUlang = document.querySelector('#masuk-ulang-kasir');

function daftarKodePesanan(bagianAntrean) {
    return Array.from(bagianAntrean.querySelectorAll('[data-kode-pesanan]'), (kartu) => kartu.dataset.kodePesanan);
}

const kodeDikenal = new Set(daftarKodePesanan(antreanKasir));
let suaraAktif = false;
let audio;
let timer;
let sedangMemuat = false;
let sesiAktif = true;
let koneksiTerputus = false;

tombolSuara.addEventListener('click', async () => {
    if (suaraAktif) {
        suaraAktif = false;
        tombolSuara.textContent = 'Aktifkan suara';
        statusSuaraKasir.textContent = '';
        return;
    }

    tombolSuara.disabled = true;
    try {
        const PemutarAudio = window.AudioContext ?? window.webkitAudioContext;
        if (!PemutarAudio) {
            throw new Error('Audio tidak didukung.');
        }

        audio ??= new PemutarAudio();
        await audio.resume();
        if (audio.state !== 'running') {
            throw new Error('Audio belum aktif.');
        }

        suaraAktif = true;
        putarNadaKasir();
        tombolSuara.textContent = 'Matikan suara';
        statusSuaraKasir.textContent = 'Suara aktif. Nada uji diputar.';
    } catch {
        suaraAktif = false;
        statusSuaraKasir.textContent = 'Suara belum bisa diaktifkan. Coba tekan tombol lagi.';
    } finally {
        tombolSuara.disabled = false;
    }
});

function putarNadaKasir() {
    const mulai = audio.currentTime;
    for (const [urutan, frekuensi] of [660, 880].entries()) {
        const awal = mulai + urutan * 0.24;
        const nada = audio.createOscillator();
        const volume = audio.createGain();
        nada.frequency.value = frekuensi;
        volume.gain.setValueAtTime(0.001, awal);
        volume.gain.linearRampToValueAtTime(0.28, awal + 0.015);
        volume.gain.exponentialRampToValueAtTime(0.001, awal + 0.22);
        nada.connect(volume);
        volume.connect(audio.destination);
        nada.start(awal);
        nada.stop(awal + 0.23);
    }
}

async function bunyikanPesananBaru() {
    if (!suaraAktif) {
        return;
    }

    try {
        if (audio.state !== 'running') {
            await audio.resume();
        }
        if (suaraAktif && audio.state === 'running') {
            putarNadaKasir();
        }
    } catch {
        suaraAktif = false;
        tombolSuara.textContent = 'Aktifkan suara';
        statusSuaraKasir.textContent = 'Suara terhenti. Aktifkan kembali untuk mendengar pesanan baru.';
    }
}

async function muatAntrean() {
    clearTimeout(timer);
    if (sedangMemuat || !sesiAktif || document.hidden) {
        return;
    }

    sedangMemuat = true;
    let jeda = 5000;
    const permintaan = new AbortController();
    const batasWaktu = setTimeout(() => permintaan.abort(), 8000);

    try {
        const respons = await fetch('?r=kasir/antrean', {
            cache: 'no-store',
            signal: permintaan.signal,
        });

        if (respons.status === 401) {
            sesiAktif = false;
            notifikasiKasir.textContent = 'Sesi kasir berakhir.';
            tautanMasukUlang.hidden = false;
            return;
        }

        if (!respons.ok) {
            throw new Error('Antrean belum dapat diperbarui.');
        }

        const snapshot = await respons.json();
        let jumlahBaru = 0;
        if (snapshot.versi !== antreanKasir.dataset.versi) {
            const isi = document.createElement('template');
            isi.innerHTML = snapshot.html;
            for (const kode of daftarKodePesanan(isi.content)) {
                if (!kodeDikenal.has(kode)) {
                    jumlahBaru++;
                    kodeDikenal.add(kode);
                }
            }

            const fokus = antreanKasir.contains(document.activeElement)
                ? document.activeElement.getAttribute('href')
                : null;
            antreanKasir.replaceChildren(isi.content);
            antreanKasir.dataset.versi = snapshot.versi;

            if (fokus) {
                const tautan = [...antreanKasir.querySelectorAll('a')].find((item) => item.getAttribute('href') === fokus);
                tautan?.focus({ preventScroll: true });
            }
        }

        if (jumlahBaru > 0) {
            notifikasiKasir.textContent = jumlahBaru + ' pesanan baru.';
            bunyikanPesananBaru();
        } else if (koneksiTerputus) {
            notifikasiKasir.textContent = 'Antrean sudah terhubung kembali.';
        }
        koneksiTerputus = false;
    } catch {
        koneksiTerputus = true;
        jeda = 15000;
        notifikasiKasir.textContent = 'Antrean belum dapat diperbarui. Sistem akan mencoba lagi.';
    } finally {
        clearTimeout(batasWaktu);
        sedangMemuat = false;

        if (sesiAktif && !document.hidden) {
            timer = setTimeout(muatAntrean, jeda);
        }
    }
}

document.addEventListener('visibilitychange', muatAntrean);
muatAntrean();
