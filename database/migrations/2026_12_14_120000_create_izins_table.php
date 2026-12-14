<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Izin / sakit / cuti / dinas luar dengan bukti foto (surat sakit dsb).
     */
    public function up(): void
    {
        Schema::create('izins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->date('tanggal');
            $table->date('tanggal_selesai')->nullable();
            $table->string('jenis', 30); // sakit, izin, cuti, dinas, keperluan, lainnya
            $table->text('keterangan')->nullable();
            $table->string('foto'); // bukti wajib (surat sakit / foto keperluan)
            $table->timestamps();

            $table->index(['user_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('izins');
    }
};
