<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom `telat` sebelumnya bertipe DATETIME, padahal aplikasi menyimpan
     * durasi keterlambatan dalam bentuk teks (contoh: "17 menit", "1 jam 5 menit")
     * dan halaman dashboard/laporan membacanya dengan pola /(\d+)\s*jam/ dan
     * /(\d+)\s*menit/. Karena itu tipe kolom diselaraskan menjadi string
     * (sama seperti kolom `pulang_awal`).
     */
    public function up(): void
    {
        Schema::table('absens', function (Blueprint $table) {
            $table->string('telat', 50)->nullable()->change();
        });

        $this->normalizeOldValues();
    }

    public function down(): void
    {
        // Nilai teks tidak bisa dikonversi kembali ke DATETIME, kosongkan dulu.
        DB::table('absens')->whereNotNull('telat')->update(['telat' => null]);

        Schema::table('absens', function (Blueprint $table) {
            $table->dateTime('telat')->nullable()->change();
        });
    }

    /**
     * Data lama yang masih berupa tanggal-waktu dikonversi menjadi teks durasi
     * berdasarkan `jam_masuk_shift`, sehingga laporan tetap menghitungnya benar.
     */
    private function normalizeOldValues(): void
    {
        DB::table('absens')
            ->whereNotNull('telat')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $text = trim((string) $row->telat);

                    if ($text === '' || str_contains($text, 'menit') || str_contains($text, 'jam')) {
                        continue; // sudah berupa teks durasi
                    }

                    $minutes = $this->minutesFromTimestamps($row->jam_masuk_shift ?? null, $text);

                    DB::table('absens')
                        ->where('id', $row->id)
                        ->update(['telat' => $this->formatMinutes($minutes)]);
                }
            });
    }

    private function minutesFromTimestamps(?string $shiftStart, string $value): int
    {
        try {
            $start = $shiftStart ? Carbon::parse($shiftStart)->getTimestamp() : null;
            $late = Carbon::parse($value)->getTimestamp();
        } catch (\Throwable $e) {
            return 0;
        }

        if ($start === null) {
            return 0;
        }

        return max(0, (int) round(($late - $start) / 60));
    }

    private function formatMinutes(int $minutes): ?string
    {
        if ($minutes <= 0) {
            return null;
        }

        $jam = intdiv($minutes, 60);
        $menit = $minutes % 60;

        if ($jam > 0 && $menit > 0) {
            return "{$jam} jam {$menit} menit";
        }

        if ($jam > 0) {
            return "{$jam} jam";
        }

        return "{$menit} menit";
    }
};
