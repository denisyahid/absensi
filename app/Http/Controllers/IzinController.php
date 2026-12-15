<?php

namespace App\Http\Controllers;

use App\Models\Izin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class IzinController extends Controller
{
    /**
     * Simpan izin / sakit / cuti beserta bukti foto (wajib).
     */
    public function store(Request $request)
    {
        $request->validate(
            [
                'user_id' => 'required|exists:users,id',
                'tanggal' => 'required|date',
                'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal',
                'jenis' => 'required|in:sakit,izin,cuti,dinas,keperluan,lainnya',
                'keterangan' => 'nullable|string|max:500',
                'foto' => 'required|image|max:5120',
            ],
            [
                'user_id.required' => 'Pilih karyawan terlebih dahulu.',
                'tanggal.required' => 'Tanggal mulai wajib diisi.',
                'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
                'jenis.required' => 'Jenis izin wajib dipilih.',
                'foto.required' => 'Foto bukti wajib diunggah (surat sakit / foto keperluan).',
                'foto.image' => 'Bukti harus berupa gambar (JPG/PNG).',
                'foto.max' => 'Ukuran foto maksimal 5 MB.',
            ],
        );

        $user = auth()->user();

        // Manajemen boleh menambah untuk siapa saja, user lain hanya untuk dirinya.
        if ($user->jabatan != 'manajemen' && (int) $request->input('user_id') !== $user->id) {
            abort(403);
        }

        Izin::create([
            'user_id' => $request->input('user_id'),
            'tanggal' => $request->input('tanggal'),
            'tanggal_selesai' => $request->input('tanggal_selesai') ?: null,
            'jenis' => $request->input('jenis'),
            'keterangan' => $request->input('keterangan') ?: null,
            'foto' => $request->file('foto')->store('izin', 'public'),
        ]);

        return back()->with('success', 'Izin berhasil disimpan.');
    }

    /**
     * Hapus izin (beserta file buktinya).
     */
    public function destroy(Request $request, Izin $izin)
    {
        $user = auth()->user();

        if ($user->jabatan != 'manajemen' && (int) $izin->user_id !== (int) $user->id) {
            abort(403);
        }

        // Konfirmasi kata sandi (diminta lewat SweetAlert di halaman izin).
        $request->validate(
            [
                'password' => ['required', 'string', 'current_password'],
            ],
            [
                'password.required' => 'Kata sandi wajib diisi untuk menghapus data izin.',
                'password.current_password' => 'Kata sandi tidak sesuai. Data izin tidak dihapus.',
            ],
        );

        Storage::disk('public')->delete($izin->foto);
        $izin->delete();

        return back()->with('success', 'Izin berhasil dihapus.');
    }
}
