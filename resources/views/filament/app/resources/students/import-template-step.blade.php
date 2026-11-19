<div>
    <!-- Because you are alive, everything is possible. - Thich Nhat Hanh -->
</div>
<div class="space-y-3">
    <div>
        <h3 class="font-semibold text-gray-950 dark:text-white">Unduh template Excel</h3>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Isi sheet Data Siswa. Sheet Contoh Data berisi contoh pengisian dan tidak ikut diproses.
            Kolom bertanda * wajib diisi.
        </p>
    </div>

    <x-filament::button
        tag="a"
        :href="route('students.import-template')"
        icon="heroicon-o-arrow-down-tray"
        color="gray"
        outlined
    >
        Unduh Template Excel
    </x-filament::button>
</div>
