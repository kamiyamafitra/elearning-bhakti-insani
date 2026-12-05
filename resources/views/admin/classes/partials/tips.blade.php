@include('forms._tips', ['title' => 'Tips Kelas', 'tips' => [
    'Isi Tingkat dengan X, XI, atau XII (atau 10, 11, 12). Kenaikan Kelas memakai tingkat ini untuk menaikkan siswa, dan siswa tingkat XII diluluskan.',
    'Awali nama kelas dengan tingkatnya, misalnya "X TKJ 1", agar Kenaikan Kelas bisa menebak nama kelas berikutnya ("XI TKJ 1").',
    'Kode kelas tidak boleh sama dengan kelas lain, termasuk di tahun ajaran lain. Kode ini juga bisa dipakai di kolom kelas saat impor siswa.',
    'Kelas yang sudah punya siswa, guru pengajar, tugas, materi, kuis, atau diskusi tidak dapat dihapus.',
]])
