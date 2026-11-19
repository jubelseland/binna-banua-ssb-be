<div>
    <!-- It is quality rather than quantity that matters. - Lucius Annaeus Seneca -->
</div>
<div class="space-y-4 rounded-lg border border-gray-200 bg-white p-5 dark:border-white/10 dark:bg-gray-900">
    <div>
        <h3 class="text-base font-semibold text-gray-950 dark:text-white">Konfirmasi import siswa</h3>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            Periksa ringkasan berikut. Import akan membuat akun siswa untuk setiap baris yang lolos validasi.
        </p>
    </div>

    <dl class="grid gap-3 sm:grid-cols-2">
        <div class="rounded-lg bg-success-50 p-4 dark:bg-success-400/10">
            <dt class="text-sm font-medium text-success-700 dark:text-success-300">Data sesuai</dt>
            <dd class="mt-1 text-2xl font-semibold text-success-800 dark:text-success-200">{{ $preview['valid_count'] ?? 0 }} siswa</dd>
        </div>
        <div class="rounded-lg bg-danger-50 p-4 dark:bg-danger-400/10">
            <dt class="text-sm font-medium text-danger-700 dark:text-danger-300">Data perlu diperbaiki</dt>
            <dd class="mt-1 text-2xl font-semibold text-danger-800 dark:text-danger-200">{{ $preview['invalid_count'] ?? 0 }} siswa</dd>
        </div>
    </dl>

    @if (($preview['is_valid'] ?? false) === true)
        <p class="rounded-lg border border-success-200 bg-success-50 p-3 text-sm text-success-800 dark:border-success-800 dark:bg-success-400/10 dark:text-success-200">
            Semua data valid. Pilih <strong>Import Siswa</strong> untuk menyimpan data dan membuat akun.
        </p>
    @else
        <p class="rounded-lg border border-danger-200 bg-danger-50 p-3 text-sm text-danger-800 dark:border-danger-800 dark:bg-danger-400/10 dark:text-danger-200">
            Import belum bisa dijalankan. Kembali ke langkah Preview, perbaiki baris yang bermasalah pada file Excel, lalu unggah ulang.
        </p>
    @endif
</div>
