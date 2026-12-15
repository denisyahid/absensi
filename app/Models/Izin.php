<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Izin extends Model
{
    protected $guarded = ['id'];

    protected $table = 'izins';

    protected $casts = [
        'tanggal' => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Tanggal selesai efektif (kalau kosong = izin 1 hari).
     */
    public function tanggalSelesaiEfektif(): \Carbon\Carbon
    {
        return $this->tanggal_selesai
            ? \Carbon\Carbon::parse($this->tanggal_selesai)
            : \Carbon\Carbon::parse($this->tanggal);
    }

    /**
     * Apakah izin ini mencakup tanggal tertentu.
     */
    public function mencakupTanggal($tanggal): bool
    {
        $cek = \Carbon\Carbon::parse($tanggal)->startOfDay();
        $mulai = \Carbon\Carbon::parse($this->tanggal)->startOfDay();

        return $cek->betweenIncluded($mulai, $this->tanggalSelesaiEfektif()->startOfDay());
    }

    /**
     * Peta kode jenis -> label (dipakai dropdown filter & form).
     *
     * @return array<string, string>
     */
    public static function labelJenisSemua(): array
    {
        return [
            'sakit' => 'Sakit',
            'izin' => 'Izin',
            'cuti' => 'Cuti',
            'dinas' => 'Dinas Luar',
            'keperluan' => 'Keperluan Pribadi',
            'lainnya' => 'Lainnya',
        ];
    }

    /**
     * Label jenis izin yang ramah dibaca.
     */
    public function labelJenis(): string
    {
        return static::labelJenisSemua()[$this->jenis] ?? 'Lainnya';
    }
}
