// Isi keranjang disimpan di browser pembeli, bukan di server
const KUNCI = 'balibeli_keranjang';

const baca = () => {
    try {
        const mentah = JSON.parse(localStorage.getItem(KUNCI));
        if (!mentah || typeof mentah !== 'object' || Array.isArray(mentah)) {
            return {};
        }

        const bersih = {};
        for (const [id, qty] of Object.entries(mentah)) {
            if (!/^\d+$/.test(id)) continue;
            const n = Math.floor(Number(qty));
            if (Number.isFinite(n) && n >= 1) {
                bersih[id] = Math.min(999, n);
            }
        }
        return bersih;
    } catch {
        return {};
    }
};

const lencana = () => {
    const total = Object.values(baca()).reduce((a, b) => a + b, 0);
    document.querySelectorAll('[data-lencana-keranjang]').forEach((el) => {
        el.textContent = String(total);
        el.hidden = total === 0;
    });
};

const simpan = (isi) => {
    try {
        localStorage.setItem(KUNCI, JSON.stringify(isi));
    } catch {
        /* penyimpanan browser dimatikan */
    }
    lencana();
};

const tombolTimers = new WeakMap();

// Tombol Tambah ke Keranjang
document.addEventListener('click', (e) => {
    const tombol = e.target.closest('[data-tambah-keranjang]');
    if (!tombol) return;

    const id = String(tombol.dataset.tambahKeranjang || '');
    if (!/^\d+$/.test(id)) return;

    const isi = baca();
    isi[id] = Math.min(999, (isi[id] ?? 0) + 1);
    simpan(isi);

    tombol.dataset.teks ??= tombol.textContent.trim();
    tombol.textContent = tombol.dataset.berhasil || tombol.dataset.teks;

    const prevTimer = tombolTimers.get(tombol);
    if (prevTimer) clearTimeout(prevTimer);
    tombolTimers.set(
        tombol,
        setTimeout(() => {
            tombol.textContent = tombol.dataset.teks;
        }, 1800)
    );
});

window.addEventListener('storage', (e) => {
    if (e.key === KUNCI || e.key === null) {
        lencana();
    }
});

// Halaman Keranjang
const halaman = document.querySelector('[data-keranjang]');
if (halaman) {
    const cari = (s, el = halaman) => el.querySelector(s);
    const rupiah = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    let data = { produk: [], min: 10, diskon: 0 };

    const gambar = () => {
        const isi = baca();
        const ada = data.produk.filter((p) => isi[String(p.id)]);
        cari('[data-kosong]').hidden = ada.length > 0;
        cari('[data-berisi]').hidden = ada.length === 0;

        cari('[data-daftar]').replaceChildren(
            ...ada.map((p) => {
                const key = String(p.id);
                const baris = cari('template').content.cloneNode(true);
                const fotoEl = cari('[data-foto]', baris);
                fotoEl.src = p.foto;
                fotoEl.alt = p.nama;
                const namaEl = cari('[data-nama]', baris);
                namaEl.textContent = p.nama;
                namaEl.href = p.url;
                cari('[data-harga]', baris).textContent = rupiah(p.harga);

                // Stok habis: tetap di keranjang, tetapi tidak dihitung dan tidak dipesan
                const habis = p.stok <= 0;
                cari('[data-habis]', baris).hidden = !habis;
                cari('[data-tanya]', baris).href = p.tanya;
                cari('[data-stok]', baris).hidden = habis || isi[key] <= p.stok;
                cari('[data-sisa]', baris).textContent = String(p.stok);

                const jumlah = cari('[data-jumlah]', baris);
                jumlah.name = `items[${p.id}]`;
                jumlah.dataset.id = key;
                jumlah.value = String(isi[key]);
                jumlah.disabled = habis;

                const ubah = (n) => {
                    n = Math.min(999, Math.max(1, Math.floor(Number(n)) || 1));
                    simpan({ ...baca(), [key]: n });
                    gambar();
                };
                jumlah.addEventListener('change', () => ubah(jumlah.value));

                // Tombol - dan +
                for (const [arah, langkah] of [
                    ['kurang', -1],
                    ['tambah', 1],
                ]) {
                    const tombol = cari(`[data-${arah}]`, baris);
                    tombol.dataset.id = key;
                    tombol.disabled = habis || isi[key] === (langkah < 0 ? 1 : 999);
                    tombol.addEventListener('click', () => {
                        ubah(isi[key] + langkah);
                        cari(`[data-${arah}][data-id="${key}"]`)?.focus();
                    });
                }

                cari('[data-hapus]', baris).addEventListener('click', () => {
                    const sisa = baca();
                    delete sisa[key];
                    simpan(sisa);
                    gambar();
                });

                return baris;
            })
        );

        const siap = ada.filter((p) => p.stok > 0);
        cari('[type=submit]').disabled = siap.length === 0;
        const unit = siap.reduce((a, p) => a + isi[String(p.id)], 0);
        const subtotal = siap.reduce((a, p) => a + p.harga * isi[String(p.id)], 0);
        const isWholesale = unit >= data.min && data.diskon > 0;
        const total = siap.reduce((a, p) => {
            const sub = p.harga * isi[String(p.id)];
            return a + (isWholesale ? Math.round(sub * (1 - data.diskon / 100)) : sub);
        }, 0);
        const potongan = subtotal - total;

        cari('[data-unit]').textContent = String(unit);
        cari('[data-subtotal]').textContent = rupiah(subtotal);
        cari('[data-potongan]').textContent = '- ' + rupiah(potongan);
        cari('[data-total]').textContent = rupiah(total);
    };

    const muatData = async () => {
        const ids = Object.keys(baca());
        if (!ids.length) {
            data = { produk: [], min: data.min, diskon: data.diskon };
            gambar();
            return;
        }

        const response = await fetch(
            `${halaman.dataset.url}?ids=${encodeURIComponent(ids.join(','))}`,
            { headers: { Accept: 'application/json' } }
        );
        if (!response.ok) {
            throw new Error(String(response.status));
        }

        const hasil = await response.json();
        data = hasil;
        // Buang produk yang sudah tidak ada di katalog
        const ada = hasil.produk.map((p) => String(p.id));
        simpan(Object.fromEntries(Object.entries(baca()).filter(([id]) => ada.includes(id))));
        gambar();
    };

    cari('[data-kosongkan]').addEventListener('click', () => {
        simpan({});
        gambar();
    });

    const form = cari('[data-berisi]');
    let sedangKirim = false;
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (sedangKirim) return;

        // Selaraskan input jumlah yang baru diketik (misal tekan Enter sebelum blur)
        const isiTerbaru = baca();
        let berubah = false;
        form.querySelectorAll('[data-jumlah]:not(:disabled)').forEach((input) => {
            const key = input.dataset.id;
            if (!key) return;
            const n = Math.min(999, Math.max(1, Math.floor(Number(input.value)) || 1));
            input.value = String(n);
            if (isiTerbaru[key] !== n) {
                isiTerbaru[key] = n;
                berubah = true;
            }
        });
        if (berubah) {
            simpan(isiTerbaru);
        }

        const submitBtn = cari('[type=submit]', form);
        if (submitBtn.disabled) return;

        // Buka tab baru secara sinkron agar tidak diblokir popup blocker & tidak mengarahkan ulang tab keranjang
        const popup = window.open('', '_blank');
        if (popup) {
            popup.opener = null;
        }

        sedangKirim = true;
        submitBtn.disabled = true;
        cari('[data-gagal]').hidden = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
            });

            if (response.status === 422) {
                popup?.close();
                await muatData();
                return;
            }

            if (!response.ok) {
                throw new Error(String(response.status));
            }

            const payload = await response.json();
            if (payload?.url) {
                if (popup) {
                    popup.location.replace(payload.url);
                } else {
                    window.location.href = payload.url;
                }
            } else {
                popup?.close();
            }
        } catch {
            popup?.close();
            cari('[data-gagal]').hidden = false;
        } finally {
            sedangKirim = false;
            gambar();
        }
    });

    muatData().catch(() => {
        cari('[data-gagal]').hidden = false;
    });
}

lencana();
