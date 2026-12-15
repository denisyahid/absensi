<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Absen extends Model
{
    /** Shift yang memang melewati tengah malam (absen pulang jatuh di hari berikutnya). */
    public const SHIFT_LINTAS_HARI = ['malam', 'malam-cs', 'malam-satpam', 'ambulance'];

    protected $guarded = ['id'];
    protected $table = 'absens';
    protected $casts = [
        'jam_masuk'  => 'datetime' ,
        'jam_pulang' => 'datetime',
    ];

    /** Apakah shift pada absen ini melewati tengah malam? */
    public function shiftLintasHari(): bool
    {
        return in_array($this->status_shift, self::SHIFT_LINTAS_HARI, true);
    }

    /**
     * Batas waktu (jam) absen pulang masih boleh dilakukan sejak jam masuk.
     * Shift biasa hanya hari yang sama (maks. 14 jam), shift malam/lintas hari lebih longgar.
     */
    public function batasJamPulang(): int
    {
        return $this->status_shift === 'ambulance' ? 26 : 14;
    }

    /**
     * Absen masuk ini masih boleh dipulangkan sekarang?
     *
     * Aturan: absen pulang hanya pada hari yang sama dengan jam masuk,
     * kecuali shift malam / shift lintas hari (masih dalam batas waktu wajar).
     */
    public function masihBisaDipulangkan(?CarbonInterface $sekarang = null): bool
    {
        $sekarang ??= now();

        if (! $this->jam_masuk instanceof CarbonInterface) {
            return false;
        }

        // Hari yang sama dengan jam masuk -> selalu boleh pulang
        if ($this->jam_masuk->toDateString() === $sekarang->toDateString()) {
            return true;
        }

        // Beda hari: hanya shift malam / lintas hari yang boleh
        if (! $this->shiftLintasHari()) {
            return false;
        }

        $selisihJam = ($sekarang->getTimestamp() - $this->jam_masuk->getTimestamp()) / 3600;

        return $selisihJam >= 0 && $selisihJam <= $this->batasJamPulang();
    }

    /** Keterangan tanggal masuk yang dipakai pada pesan kesalahan. */
    public function tanggalMasukTampil(): string
    {
        return $this->jam_masuk instanceof CarbonInterface
            ? $this->jam_masuk->translatedFormat('l, d F Y')
            : 'tanggal sebelumnya';
    }
}
