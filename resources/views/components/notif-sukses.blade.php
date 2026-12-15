{{-- Notifikasi sukses: toast SweetAlert yang hilang otomatis (tanpa klik OK) --}}
<script>
    window.notifSukses = function (pesan, judul) {
        if (typeof Swal === 'undefined') {
            return;
        }

        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: judul || 'Berhasil',
            text: (pesan === null || pesan === undefined) ? '' : String(pesan),
            showConfirmButton: false,
            timer: 2500,
            timerProgressBar: true,
            didOpen: function (el) {
                el.addEventListener('mouseenter', Swal.stopTimer);
                el.addEventListener('mouseleave', Swal.resumeTimer);
            }
        });
    };

    // Simpan profil / ganti kata sandi juga memberi notifikasi sukses
    document.addEventListener('profile-updated', function () {
        window.notifSukses('Profil berhasil diperbarui.');
    });

    document.addEventListener('password-updated', function () {
        window.notifSukses('Kata sandi berhasil diperbarui.');
    });
</script>
