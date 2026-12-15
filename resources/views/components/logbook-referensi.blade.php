@props(['referensi' => []])

{{--
    Panel "referensi logbook sebelumnya".

    Dipakai di halaman Isi Logbook & Lihat/Edit Logbook:
    - Klik ikon jam di kanan kolom judul, atau mulai mengetik -> daftar judul
      logbook sebelumnya muncul.
    - Klik salah satu judul -> judul + uraian terisi (foto TIDAK diubah).
    - Filter & sorotan kata dijalankan di browser (tanpa request per ketikan).
--}}

<div class="lb-ref-panel" data-lb-panel role="listbox" aria-label="Referensi judul logbook sebelumnya" hidden>
    <div class="lb-ref-panel-kepala">
        <span class="lb-ref-panel-judul">Referensi logbook sebelumnya</span>
        <span class="lb-ref-panel-info">Tap untuk pakai</span>
    </div>

    <div class="lb-ref-daftar" data-lb-daftar>
        @foreach ($referensi as $ref)
            <button type="button" class="lb-ref-item" role="option" aria-selected="false" data-lb-item
                data-lb-id="{{ $ref['id'] }}" data-lb-nama="{{ $ref['name'] }}"
                data-lb-isi="{{ $ref['keterangan'] }}">
                <span class="lb-ref-ikon-kotak" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <polyline points="14 2 14 8 20 8" />
                        <line x1="8" y1="13" x2="16" y2="13" />
                        <line x1="8" y1="17" x2="13" y2="17" />
                    </svg>
                </span>

                <span class="lb-ref-teks">
                    <span class="lb-ref-judul" data-lb-judul>{{ $ref['name'] }}</span>
                    <span class="lb-ref-cuplikan">{{ $ref['tanggal'] }} ·
                        {{ \Illuminate\Support\Str::limit($ref['keterangan'], 80) }}</span>
                </span>
            </button>
        @endforeach
    </div>

    <p class="lb-ref-kosong" data-lb-kosong hidden>
        Belum ada logbook sebelumnya. Setelah kamu menyimpan logbook, judul &amp; uraiannya muncul di sini.
    </p>
    <p class="lb-ref-tidakcocok" data-lb-tidakcocok hidden>Tidak ada judul yang cocok.</p>
</div>

@once
    <style>
        .lb-ref-wrap {
            position: relative;
        }

        .lb-ref-kepala {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
        }

        .lb-ref-label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .lb-ref-petunjuk {
            font-size: 10.5px;
            color: #a8b6c2;
            white-space: nowrap;
        }

        .lb-ref-relatif {
            position: relative;
        }

        .lb-ref-kotak {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0 6px 0 10px;
            border: 1px solid #dbe3ea;
            border-radius: 10px;
            background: #fff;
            transition: border-color .15s, box-shadow .15s;
        }

        .lb-ref-kotak:focus-within {
            border-color: #60a5fa;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, .14);
        }

        .lb-ref-kotak-salah {
            border-color: #fca5a5 !important;
        }

        .lb-ref-ikon {
            flex: 0 0 auto;
            color: #9aa8b5;
        }

        .lb-ref-input {
            flex: 1 1 auto;
            min-width: 0;
            padding: 12px 0;
            border: 0;
            outline: none;
            background: transparent;
            font-family: inherit;
            font-size: 15px;
            line-height: 1.3;
            color: #0f172a;
        }

        .lb-ref-input::placeholder {
            color: #a8b6c2;
        }

        .lb-ref-tombol {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border: 0;
            border-radius: 8px;
            background: #eff6ff;
            color: #2563eb;
            cursor: pointer;
            transition: background .15s, color .15s;
        }

        .lb-ref-tombol:hover {
            background: #dbeafe;
        }

        .lb-ref-tombol[aria-expanded="true"] {
            background: #2563eb;
            color: #fff;
        }

        /* ---------- Panel ---------- */
        .lb-ref-panel {
            position: absolute;
            z-index: 40;
            top: calc(100% + 6px);
            left: 0;
            right: 0;
            max-height: 320px;
            overflow-y: auto;
            padding: 6px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 18px 40px -14px rgba(15, 23, 42, .3), 0 2px 6px rgba(15, 23, 42, .06);
            overscroll-behavior: contain;
        }

        .lb-ref-panel-kepala {
            position: sticky;
            top: -6px;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin: -6px -6px 4px;
            padding: 9px 12px;
            background: #f8fafc;
            border-bottom: 1px solid #eef2f6;
        }

        .lb-ref-panel-judul {
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: .05em;
            text-transform: uppercase;
            color: #64748b;
        }

        .lb-ref-panel-info {
            font-size: 10px;
            color: #9aa8b5;
        }

        .lb-ref-item {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            width: 100%;
            box-sizing: border-box;
            padding: 9px 10px;
            border: 0;
            border-radius: 9px;
            background: transparent;
            text-align: left;
            font-family: inherit;
            cursor: pointer;
        }

        .lb-ref-item:hover,
        .lb-ref-item[aria-selected="true"] {
            background: #eff6ff;
        }

        .lb-ref-item[aria-selected="true"] {
            box-shadow: inset 0 0 0 1px #bfdbfe;
        }

        .lb-ref-ikon-kotak {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            margin-top: 1px;
            border-radius: 8px;
            background: #eff6ff;
            color: #2563eb;
        }

        .lb-ref-teks {
            flex: 1 1 auto;
            min-width: 0;
        }

        .lb-ref-judul {
            display: -webkit-box;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.35;
            color: #0f172a;
            overflow: hidden;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .lb-ref-mark {
            background: #fef08a;
            color: inherit;
            border-radius: 3px;
            padding: 0 1px;
        }

        .lb-ref-cuplikan {
            display: block;
            margin-top: 2px;
            font-size: 11px;
            line-height: 1.4;
            color: #7b8b99;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .lb-ref-kosong,
        .lb-ref-tidakcocok {
            margin: 4px 6px 8px;
            font-size: 11.5px;
            line-height: 1.5;
            text-align: center;
            color: #94a3b8;
        }

        /* ---------- Catatan setelah memakai referensi ---------- */
        .lb-ref-catatan {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-top: 8px;
            padding: 8px 10px;
            border: 1px solid #cfe8d9;
            border-radius: 10px;
            background: #f1f9f4;
            font-size: 11.5px;
            line-height: 1.45;
            color: #14663f;
        }

        .lb-ref-catatan svg {
            flex: 0 0 auto;
        }

        .lb-ref-catatan-teks {
            flex: 1 1 auto;
            min-width: 0;
        }

        .lb-ref-batal {
            flex: 0 0 auto;
            padding: 3px 8px;
            border: 1px solid #bfe0cd;
            border-radius: 7px;
            background: #fff;
            color: #14663f;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
        }

        .lb-ref-batal:hover {
            background: #e7f4ec;
        }

        @media (max-width: 400px) {
            .lb-ref-panel {
                max-height: 260px;
            }

            .lb-ref-petunjuk {
                display: none;
            }
        }
    </style>

    <script>
        (function () {
            if (window.__lbReferensiSiap) {
                return;
            }

            window.__lbReferensiSiap = true;

            var MAKS_TAMPIL = 8;

            function panel(wrap) {
                return wrap.querySelector('[data-lb-panel]');
            }

            function inputJudul(wrap) {
                return wrap.querySelector('[data-lb-input]');
            }

            function inputIsi(wrap) {
                return wrap.querySelector('[data-lb-isi]');
            }

            function semuaItem(wrap) {
                return Array.prototype.slice.call(wrap.querySelectorAll('[data-lb-item]'));
            }

            function normal(teks) {
                return String(teks || '').toLowerCase().replace(/\s+/g, ' ').trim();
            }

            function sorot(el, teks, kueri) {
                var asli = String(teks || '');

                el.textContent = '';

                if (!kueri) {
                    el.textContent = asli;

                    return;
                }

                var pos = asli.toLowerCase().indexOf(kueri);

                if (pos === -1) {
                    el.textContent = asli;

                    return;
                }

                el.appendChild(document.createTextNode(asli.slice(0, pos)));

                var mark = document.createElement('mark');
                mark.className = 'lb-ref-mark';
                mark.textContent = asli.slice(pos, pos + kueri.length);
                el.appendChild(mark);

                el.appendChild(document.createTextNode(asli.slice(pos + kueri.length)));
            }

            function saring(wrap) {
                var kueri = normal(inputJudul(wrap) ? inputJudul(wrap).value : '');
                var item = semuaItem(wrap);
                var tampil = 0;

                item.forEach(function (el) {
                    var cocok = kueri === ''
                        || normal(el.getAttribute('data-lb-nama')).indexOf(kueri) !== -1
                        || normal(el.getAttribute('data-lb-isi')).indexOf(kueri) !== -1;

                    var muat = cocok && tampil < MAKS_TAMPIL;

                    el.hidden = !muat;
                    el.setAttribute('aria-selected', 'false');

                    if (muat) {
                        tampil++;
                        sorot(el.querySelector('[data-lb-judul]'), el.getAttribute('data-lb-nama'), kueri);
                    }
                });

                var daftar = wrap.querySelector('[data-lb-daftar]');
                var kosong = wrap.querySelector('[data-lb-kosong]');
                var tidakCocok = wrap.querySelector('[data-lb-tidakcocok]');

                if (daftar) {
                    daftar.hidden = tampil === 0;
                }

                if (kosong) {
                    kosong.hidden = item.length !== 0;
                }

                if (tidakCocok) {
                    tidakCocok.hidden = !(item.length > 0 && tampil === 0);
                }

                wrap.__lbAktif = -1;
            }

            function itemTampil(wrap) {
                return semuaItem(wrap).filter(function (el) {
                    return !el.hidden;
                });
            }

            function pilihAktif(wrap, indeks) {
                var item = itemTampil(wrap);

                item.forEach(function (el) {
                    el.setAttribute('aria-selected', 'false');
                });

                if (indeks < 0 || indeks >= item.length) {
                    wrap.__lbAktif = -1;

                    return;
                }

                wrap.__lbAktif = indeks;
                item[indeks].setAttribute('aria-selected', 'true');

                if (item[indeks].scrollIntoView) {
                    item[indeks].scrollIntoView({ block: 'nearest' });
                }
            }

            function buka(wrap) {
                var p = panel(wrap);

                if (!p) {
                    return;
                }

                saring(wrap);
                p.hidden = false;

                var tombol = wrap.querySelector('[data-lb-buka]');

                if (tombol) {
                    tombol.setAttribute('aria-expanded', 'true');
                }
            }

            function tutup(wrap) {
                var p = panel(wrap);

                if (p) {
                    p.hidden = true;
                }

                var tombol = wrap.querySelector('[data-lb-buka]');

                if (tombol) {
                    tombol.setAttribute('aria-expanded', 'false');
                }
            }

            function tutupSemua(kecuali) {
                Array.prototype.forEach.call(document.querySelectorAll('[data-lb-ref]'), function (wrap) {
                    if (wrap !== kecuali) {
                        tutup(wrap);
                    }
                });
            }

            function komponenLivewire(el) {
                var root = el.closest('[wire\\:id]') || document.querySelector('[wire\\:id]');

                return root && window.Livewire ? window.Livewire.find(root.getAttribute('wire:id')) : null;
            }

            // Isi kolom langsung di browser (dipakai kalau komponen Livewire
            // tidak ditemukan, mis. saat pratinjau statis).
            function isiLangsung(wrap, nama, isiTeks) {
                var judul = inputJudul(wrap);
                var uraian = inputIsi(wrap);

                if (judul) {
                    judul.value = nama;
                    judul.dispatchEvent(new Event('input', { bubbles: true }));
                    judul.dispatchEvent(new Event('change', { bubbles: true }));
                }

                if (uraian) {
                    uraian.value = isiTeks;
                    uraian.dispatchEvent(new Event('input', { bubbles: true }));
                    uraian.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }

            function terapkan(wrap, item) {
                var id = parseInt(item.getAttribute('data-lb-id'), 10);
                var komponen = komponenLivewire(wrap);

                tutup(wrap);

                if (komponen && id) {
                    komponen.call('pakaiReferensi', id);

                    return;
                }

                isiLangsung(
                    wrap,
                    item.getAttribute('data-lb-nama') || '',
                    item.getAttribute('data-lb-isi') || ''
                );
            }

            document.addEventListener('focusin', function (event) {
                var wrap = event.target.closest ? event.target.closest('[data-lb-ref]') : null;

                if (wrap && event.target.matches('[data-lb-input]')) {
                    tutupSemua(wrap);
                    buka(wrap);
                }
            });

            document.addEventListener('input', function (event) {
                var wrap = event.target.closest ? event.target.closest('[data-lb-ref]') : null;

                if (!wrap || !event.target.matches('[data-lb-input]')) {
                    return;
                }

                buka(wrap);
            });

            document.addEventListener('keydown', function (event) {
                var wrap = event.target.closest ? event.target.closest('[data-lb-ref]') : null;

                if (!wrap || !event.target.matches('[data-lb-input]')) {
                    return;
                }

                var p = panel(wrap);

                if (!p || p.hidden) {
                    if (event.key === 'ArrowDown') {
                        event.preventDefault();
                        buka(wrap);
                    }

                    return;
                }

                var jumlah = itemTampil(wrap).length;
                var aktif = typeof wrap.__lbAktif === 'number' ? wrap.__lbAktif : -1;

                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    pilihAktif(wrap, aktif + 1 >= jumlah ? 0 : aktif + 1);
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    pilihAktif(wrap, aktif - 1 < 0 ? jumlah - 1 : aktif - 1);
                } else if (event.key === 'Enter') {
                    if (aktif >= 0 && aktif < jumlah) {
                        event.preventDefault();
                        terapkan(wrap, itemTampil(wrap)[aktif]);
                    }
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    tutup(wrap);
                }
            });

            document.addEventListener('click', function (event) {
                var tombol = event.target.closest ? event.target.closest('[data-lb-buka]') : null;

                if (tombol) {
                    event.preventDefault();

                    var wrapTombol = tombol.closest('[data-lb-ref]');

                    if (!wrapTombol) {
                        return;
                    }

                    var p = panel(wrapTombol);

                    if (p && !p.hidden) {
                        tutup(wrapTombol);
                    } else {
                        tutupSemua(wrapTombol);
                        buka(wrapTombol);

                        if (inputJudul(wrapTombol)) {
                            inputJudul(wrapTombol).focus();
                        }
                    }

                    return;
                }

                var item = event.target.closest ? event.target.closest('[data-lb-item]') : null;

                if (item) {
                    event.preventDefault();

                    var wrapItem = item.closest('[data-lb-ref]');

                    if (wrapItem) {
                        terapkan(wrapItem, item);
                    }

                    return;
                }

                if (!event.target.closest || !event.target.closest('[data-lb-ref]')) {
                    tutupSemua(null);
                }
            });

            // Klik di luar + fokus berpindah ke kolom lain -> panel ditutup
            document.addEventListener('focusout', function (event) {
                var wrap = event.target.closest ? event.target.closest('[data-lb-ref]') : null;

                if (!wrap) {
                    return;
                }

                setTimeout(function () {
                    if (!wrap.contains(document.activeElement)) {
                        tutup(wrap);
                    }
                }, 120);
            });
        })();
    </script>
@endonce
