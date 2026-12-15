{{--
    Akun tersimpan di perangkat (Android / iPhone).

    Cara kerja singkat:
    - Saat login / daftar berhasil, kredensial disimpan di localStorage HP ini
      (kata sandi disamarkan dengan kunci acak per perangkat).
    - Di halaman login, akun tampil sebagai daftar. Tap nama = langsung masuk.
    - "Hapus" per akun, atau "Hapus semua" untuk membersihkan.
    - Kalau kata sandi diganti dari halaman profil, akun tersimpan dihapus
      supaya tidak dipakai lagi (harus masuk manual sekali).

    Tidak butuh CDN, tidak butuh WebCrypto (LAN http tetap jalan).
--}}
<script>
    (function () {
        if (window.AkunTersimpan) {
            // Halaman berganti lewat navigasi SPA: cukup jalankan ulang init().
            window.AkunTersimpan.init();

            return;
        }

        var LS_AKUN = 'presensi.akun.v1';
        var LS_KUNCI = 'presensi.kunci.v1';
        var LS_PENDING = 'presensi.pending.v1';
        var LS_PREF = 'presensi.simpanAkun.v1';
        var MAKS_AKUN = 8;

        // ------------------------------------------------------------------
        // Penyimpanan
        // ------------------------------------------------------------------
        function bacaJson(kunci, cadangan) {
            try {
                var teks = localStorage.getItem(kunci);

                if (!teks) {
                    return cadangan;
                }

                return JSON.parse(teks);
            } catch (e) {
                return cadangan;
            }
        }

        function tulisJson(kunci, nilai) {
            try {
                localStorage.setItem(kunci, JSON.stringify(nilai));

                return true;
            } catch (e) {
                return false;
            }
        }

        function hapusKunci(kunci) {
            try {
                localStorage.removeItem(kunci);
            } catch (e) {}
        }

        function kunciPerangkat() {
            var kunci = '';

            try {
                kunci = localStorage.getItem(LS_KUNCI) || '';
            } catch (e) {}

            if (!kunci) {
                var bytes = new Uint8Array(24);
                var acak = window.crypto || window.msCrypto;

                if (acak && acak.getRandomValues) {
                    acak.getRandomValues(bytes);
                } else {
                    for (var i = 0; i < bytes.length; i++) {
                        bytes[i] = Math.floor(Math.random() * 256);
                    }
                }

                kunci = Array.prototype.map.call(bytes, function (b) {
                    return ('0' + b.toString(16)).slice(-2);
                }).join('');

                try {
                    localStorage.setItem(LS_KUNCI, kunci);
                } catch (e) {}
            }

            return kunci;
        }

        // Teks <-> byte (UTF-8), fallback kalau TextEncoder tidak ada.
        function keByte(teks) {
            if (window.TextEncoder) {
                return new TextEncoder().encode(teks);
            }

            var hasil = [];

            for (var i = 0; i < teks.length; i++) {
                var kode = teks.charCodeAt(i);
                hasil.push(kode & 0xff);
            }

            return hasil;
        }

        function dariByte(byte) {
            if (window.TextDecoder) {
                return new TextDecoder().decode(new Uint8Array(byte));
            }

            var teks = '';

            for (var i = 0; i < byte.length; i++) {
                teks += String.fromCharCode(byte[i]);
            }

            return teks;
        }

        // Samarkan kata sandi dengan kunci perangkat (bukan enkripsi penuh).
        function samarkan(teks) {
            var kunci = kunciPerangkat();
            var byte = keByte(teks);
            var hasil = [];

            for (var i = 0; i < byte.length; i++) {
                hasil.push(byte[i] ^ kunci.charCodeAt(i % kunci.length));
            }

            try {
                return 'v1:' + btoa(String.fromCharCode.apply(null, hasil));
            } catch (e) {
                return '';
            }
        }

        function bukaSamaran(samar) {
            if (!samar || samar.indexOf('v1:') !== 0) {
                return '';
            }

            try {
                var mentah = atob(samar.slice(3));
                var kunci = kunciPerangkat();
                var hasil = [];

                for (var i = 0; i < mentah.length; i++) {
                    hasil.push(mentah.charCodeAt(i) ^ kunci.charCodeAt(i % kunci.length));
                }

                return dariByte(hasil);
            } catch (e) {
                return '';
            }
        }

        // ------------------------------------------------------------------
        // Preferensi "simpan akun di perangkat ini"
        // ------------------------------------------------------------------
        function aktif() {
            try {
                return localStorage.getItem(LS_PREF) !== '0';
            } catch (e) {
                return true;
            }
        }

        function setAktif(nilai) {
            try {
                localStorage.setItem(LS_PREF, nilai ? '1' : '0');
            } catch (e) {}
        }

        // ------------------------------------------------------------------
        // Data akun
        // ------------------------------------------------------------------
        function semuaAkun() {
            var data = bacaJson(LS_AKUN, []);

            if (!Array.isArray(data)) {
                return [];
            }

            return data.filter(function (a) {
                return a && a.email && a.samar;
            });
        }

        function simpanSemuaAkun(data) {
            tulisJson(LS_AKUN, data.slice(0, MAKS_AKUN));
        }

        function tambahAkun(akun) {
            var email = String(akun.email || '').trim().toLowerCase();

            if (!email || !akun.sandi) {
                return;
            }

            var data = semuaAkun().filter(function (a) {
                return String(a.email).toLowerCase() !== email;
            });

            data.unshift({
                email: email,
                samar: samarkan(akun.sandi),
                nama: akun.nama || email,
                jabatan: akun.jabatan || '',
                waktu: Date.now()
            });

            simpanSemuaAkun(data);
        }

        function hapusAkun(email) {
            email = String(email || '').trim().toLowerCase();
            simpanSemuaAkun(semuaAkun().filter(function (a) {
                return String(a.email).toLowerCase() !== email;
            }));
        }

        // ------------------------------------------------------------------
        // Simpan kredensial setelah login/daftar berhasil
        // ------------------------------------------------------------------
        function simpanSementara(form) {
            if (!aktif()) {
                return;
            }

            var email = form.querySelector('input[name="email"]');
            var sandi = form.querySelector('input[name="password"]');
            var nama = form.querySelector('input[name="name"]');
            var jabatan = form.querySelector('select[name="jabatan"]');

            if (!email || !sandi || !email.value || !sandi.value) {
                return;
            }

            var labelJabatan = '';

            if (jabatan && jabatan.selectedIndex > -1) {
                labelJabatan = jabatan.options[jabatan.selectedIndex].text || '';
            }

            tulisJson(LS_PENDING, {
                email: email.value.trim().toLowerCase(),
                sandi: sandi.value,
                nama: nama ? nama.value.trim() : '',
                jabatan: labelJabatan.trim(),
                waktu: Date.now()
            });
        }

        // Dipanggil pada halaman yang sudah login: simpan kalau email cocok.
        function selesaikanPending() {
            var pending = bacaJson(LS_PENDING, null);

            if (!pending || !pending.email || !pending.sandi) {
                return;
            }

            var metaEmail = document.querySelector('meta[name="app-user"]');

            if (!metaEmail) {
                return; // masih di halaman tamu
            }

            if (String(metaEmail.getAttribute('content') || '').trim().toLowerCase() !== String(pending.email).toLowerCase()) {
                return;
            }

            var metaNama = document.querySelector('meta[name="app-user-nama"]');
            var metaJabatan = document.querySelector('meta[name="app-user-jabatan"]');

            tambahAkun({
                email: pending.email,
                sandi: pending.sandi,
                nama: (metaNama && metaNama.getAttribute('content')) || pending.nama || pending.email,
                jabatan: (metaJabatan && metaJabatan.getAttribute('content')) || pending.jabatan || ''
            });

            hapusKunci(LS_PENDING);
        }

        // ------------------------------------------------------------------
        // Tampilan daftar akun di halaman login
        // ------------------------------------------------------------------
        function inisial(nama) {
            var bagian = String(nama || '').trim().split(/\s+/).filter(Boolean);

            if (!bagian.length) {
                return '?';
            }

            if (bagian.length === 1) {
                return bagian[0].slice(0, 2).toUpperCase();
            }

            return (bagian[0][0] + bagian[bagian.length - 1][0]).toUpperCase();
        }

        function buatBaris(akun) {
            var baris = document.createElement('div');
            baris.style.position = 'relative';
            baris.style.display = 'flex';
            baris.style.alignItems = 'center';
            baris.style.gap = '6px';

            var tombol = document.createElement('button');
            tombol.type = 'button';
            tombol.className = 'auth-akun-item';
            tombol.setAttribute('data-akun-masuk', akun.email);

            var avatar = document.createElement('span');
            avatar.className = 'auth-akun-avatar';
            avatar.textContent = inisial(akun.nama);

            var info = document.createElement('span');
            info.className = 'auth-akun-info';

            var nama = document.createElement('span');
            nama.className = 'auth-akun-nama';
            nama.textContent = akun.nama || akun.email;

            var sub = document.createElement('span');
            sub.className = 'auth-akun-sub';
            sub.textContent = [akun.jabatan, akun.email].filter(Boolean).join(' · ');

            var masuk = document.createElement('span');
            masuk.className = 'auth-akun-masuk';
            masuk.textContent = 'Masuk';

            info.appendChild(nama);
            info.appendChild(sub);
            tombol.appendChild(avatar);
            tombol.appendChild(info);
            tombol.appendChild(masuk);

            var hapus = document.createElement('button');
            hapus.type = 'button';
            hapus.className = 'auth-akun-hapus';
            hapus.title = 'Hapus akun tersimpan';
            hapus.setAttribute('aria-label', 'Hapus akun tersimpan ' + (akun.nama || akun.email));
            hapus.setAttribute('data-akun-hapus', akun.email);
            hapus.textContent = '✕';

            baris.appendChild(tombol);
            baris.appendChild(hapus);

            return baris;
        }

        function render() {
            var daftar = document.getElementById('akunTersimpanDaftar');
            var wadah = document.getElementById('akunTersimpan');
            var pemisah = document.getElementById('akunPemisah');
            var jumlah = document.getElementById('akunTersimpanJumlah');

            if (!daftar) {
                return;
            }

            var data = semuaAkun();

            daftar.innerHTML = '';

            data.forEach(function (akun) {
                daftar.appendChild(buatBaris(akun));
            });

            if (wadah) {
                wadah.hidden = data.length === 0;
            }

            if (pemisah) {
                pemisah.hidden = data.length === 0;
            }

            if (jumlah) {
                jumlah.textContent = data.length ? data.length + ' akun' : '';
            }
        }

        // ------------------------------------------------------------------
        // Tap akun -> langsung masuk
        // ------------------------------------------------------------------
        function masuk(email) {
            var akun = semuaAkun().filter(function (a) {
                return String(a.email).toLowerCase() === String(email).toLowerCase();
            })[0];

            if (!akun) {
                return;
            }

            var sandi = bukaSamaran(akun.samar);

            if (!sandi) {
                return;
            }

            var form = document.querySelector('form[data-simpan-akun]');
            var inputEmail = document.getElementById('email');
            var inputSandi = document.getElementById('password');

            if (!form || !inputEmail || !inputSandi) {
                return;
            }

            var baris = document.querySelector('[data-akun-masuk="' + akun.email.replace(/"/g, '\\"') + '"]');

            if (baris) {
                baris.classList.add('memproses');
                var label = baris.querySelector('.auth-akun-masuk');

                if (label) {
                    label.textContent = 'Memproses…';
                }
            }

            function isi(el, nilai) {
                el.value = nilai;
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            }

            isi(inputEmail, akun.email);
            isi(inputSandi, sandi);

            // Kalau login gagal (mis. sandi tersimpan sudah kedaluwarsa),
            // kembalikan label tombol supaya bisa dicoba lagi.
            setTimeout(render, 6000);

            // Serahkan ke Livewire (wire:submit) seperti menekan tombol Masuk.
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
            }
        }

        // ------------------------------------------------------------------
        // Event & inisialisasi
        // ------------------------------------------------------------------
        function pasangForm() {
            var form = document.querySelector('form[data-simpan-akun]');

            if (!form || form.dataset.simpanTerpasang === '1') {
                return;
            }

            form.dataset.simpanTerpasang = '1';

            form.addEventListener('submit', function () {
                simpanSementara(form);
            }, true);
        }

        function pasangPreferensi() {
            var kotak = document.getElementById('simpanAkun');

            if (!kotak) {
                return;
            }

            kotak.checked = aktif();

            if (kotak.dataset.terpasang === '1') {
                return;
            }

            kotak.dataset.terpasang = '1';
            kotak.addEventListener('change', function () {
                setAktif(kotak.checked);
            });
        }

        function init() {
            selesaikanPending();
            pasangForm();
            pasangPreferensi();
            render();
        }

        // Delegasi klik (aman untuk navigasi SPA / elemen yang dibuat ulang)
        document.addEventListener('click', function (event) {
            var tombolMasuk = event.target.closest ? event.target.closest('[data-akun-masuk]') : null;

            if (tombolMasuk) {
                event.preventDefault();
                masuk(tombolMasuk.getAttribute('data-akun-masuk'));

                return;
            }

            var tombolHapus = event.target.closest ? event.target.closest('[data-akun-hapus]') : null;

            if (tombolHapus) {
                event.preventDefault();
                hapusAkun(tombolHapus.getAttribute('data-akun-hapus'));
                render();

                return;
            }

            var hapusSemua = event.target.closest ? event.target.closest('[data-akun-hapus-semua]') : null;

            if (hapusSemua) {
                event.preventDefault();

                if (window.Swal) {
                    window.Swal.fire({
                        title: 'Hapus semua akun tersimpan?',
                        text: 'Akun di perangkat ini akan dihapus. Kamu perlu masuk manual lagi.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Hapus',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#dc2626'
                    }).then(function (hasil) {
                        if (hasil.isConfirmed) {
                            simpanSemuaAkun([]);
                            render();
                        }
                    });
                } else {
                    simpanSemuaAkun([]);
                    render();
                }

                return;
            }

            // Tampilkan / sembunyikan kata sandi
            var toggle = event.target.closest ? event.target.closest('[data-toggle-password]') : null;

            if (toggle) {
                event.preventDefault();

                var input = document.getElementById(toggle.getAttribute('data-toggle-password'));

                if (!input) {
                    return;
                }

                var terlihat = input.type === 'text';
                input.type = terlihat ? 'password' : 'text';
                toggle.textContent = terlihat ? 'Lihat' : 'Tutup';
                toggle.setAttribute('aria-label', terlihat ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
            }
        });

        // Kata sandi diganti dari halaman profil -> akun tersimpan jadi kedaluwarsa
        document.addEventListener('password-updated', function () {
            var metaEmail = document.querySelector('meta[name="app-user"]');

            if (metaEmail) {
                hapusAkun(metaEmail.getAttribute('content'));
            }
        });

        document.addEventListener('livewire:navigated', init);
        window.addEventListener('pageshow', init);

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }

        window.AkunTersimpan = {
            init: init,
            render: render,
            masuk: masuk,
            hapus: function (email) {
                hapusAkun(email);
                render();
            },
            daftar: semuaAkun,
            tambah: function (akun) {
                tambahAkun(akun);
                render();
            },
            aktif: aktif,
            setAktif: setAktif
        };
    })();
</script>
