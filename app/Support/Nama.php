<?php

namespace App\Support;

/**
 * Helper tampilan nama.
 *
 * Data lama sering tersimpan dengan huruf besar semua ("DENI") atau huruf
 * kecil semua ("deni"). Untuk ditampilkan, nama dirapikan menjadi bentuk
 * kapital di awal kata ("Deni"), tanpa merusak gelar seperti "S.Kep." atau
 * "MSi".
 */
class Nama
{
    /**
     * Rapikan nama untuk ditampilkan.
     */
    public static function tampil(?string $nama): string
    {
        $nama = trim(preg_replace('/\s+/u', ' ', (string) $nama) ?? '');

        if ($nama === '') {
            return '';
        }

        $kata = preg_split('/\s+/u', $nama) ?: [];

        $hasil = array_map(static function (string $kata): string {
            // Gelar bertitik seperti "S.Kep.," / "M." dirapikan per bagian,
            // tanpa membuang titiknya.
            if (str_contains($kata, '.')) {
                return implode('.', array_map(static function (string $bagian): string {
                    if ($bagian === '') {
                        return $bagian;
                    }

                    return mb_strtoupper(mb_substr($bagian, 0, 1)) . mb_strtolower(mb_substr($bagian, 1));
                }, explode('.', $kata)));
            }

            $adaBesar = (bool) preg_match('/\p{Lu}/u', $kata);
            $adaKecil = (bool) preg_match('/\p{Ll}/u', $kata);

            // Kata campuran seperti "MSi" atau "McDonald" jangan diubah.
            if ($adaBesar && $adaKecil && preg_match('/\p{Lu}/u', mb_substr($kata, 1))) {
                return $kata;
            }

            return mb_strtoupper(mb_substr($kata, 0, 1)) . mb_strtolower(mb_substr($kata, 1));
        }, $kata);

        return implode(' ', $hasil);
    }

    /**
     * Inisial untuk avatar, mis. "Deni Saputra" -> "DS", "Deni" -> "D".
     */
    public static function inisial(?string $nama, int $maksimal = 2): string
    {
        $nama = self::tampil($nama);

        if ($nama === '') {
            return '?';
        }

        $kata = preg_split('/\s+/u', $nama) ?: [];
        $huruf = [];

        foreach ($kata as $satu) {
            $bersih = preg_replace('/[^\p{L}\p{N}]/u', '', $satu) ?? '';

            if ($bersih === '') {
                continue;
            }

            $huruf[] = mb_strtoupper(mb_substr($bersih, 0, 1));

            if (count($huruf) >= $maksimal) {
                break;
            }
        }

        return $huruf === [] ? '?' : implode('', $huruf);
    }
}
