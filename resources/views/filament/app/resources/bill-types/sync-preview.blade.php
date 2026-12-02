<div
    x-data="{
        students: @js($students),
        excludedStudentIds: $wire.entangle('mountedActions.{{ (int) $actionIndex }}.data.excluded_student_ids').live,
        includedSearch: '',
        excludedSearch: '',
        matchesSearch(student, search) {
            const query = search.trim().toLocaleLowerCase();

            return query === '' || `${student.name} ${student.class}`.toLocaleLowerCase().includes(query);
        },
        matchingStudents(search) {
            return this.students.filter(student => this.matchesSearch(student, search));
        },
        includedStudents() {
            return this.matchingStudents(this.includedSearch).filter(student => ! this.excludedStudentIds.includes(String(student.id)));
        },
        excludedStudents() {
            return this.matchingStudents(this.excludedSearch).filter(student => this.excludedStudentIds.includes(String(student.id)));
        },
        includedEmptyMessage() {
            if (this.students.length === 0) {
                return 'Tidak ada siswa yang memenuhi kriteria tagihan.';
            }

            const matchingStudents = this.matchingStudents(this.includedSearch);

            if (this.includedSearch.trim() !== '' && matchingStudents.length === 0) {
                return 'Tidak ada siswa yang cocok dengan pencarian.';
            }

            if (this.includedSearch.trim() !== '') {
                return 'Semua siswa yang cocok sudah dikeluarkan dari sinkronisasi ini.';
            }

            return 'Semua siswa sudah dikeluarkan dari sinkronisasi ini.';
        },
        excludedEmptyMessage() {
            if (this.excludedStudentIds.length === 0) {
                return 'Belum ada siswa yang dikeluarkan.';
            }

            return 'Tidak ada siswa yang cocok dengan pencarian.';
        },
        excludeStudent(studentId) {
            const id = String(studentId);

            if (! this.excludedStudentIds.includes(id)) {
                this.excludedStudentIds = [...this.excludedStudentIds, id];
            }
        },
        restoreStudent(studentId) {
            const id = String(studentId);
            this.excludedStudentIds = this.excludedStudentIds.filter(excludedId => String(excludedId) !== id);
        },
    }"
    class="space-y-4"
>
    <p class="text-sm text-gray-600 dark:text-gray-300">
        Siswa yang dikeluarkan hanya dilewati pada sinkronisasi ini. Sinkronisasi berikutnya akan menghitung ulang siswa yang cocok.
    </p>

    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
            <header class="flex items-center justify-between gap-3 border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Siswa yang akan ditambahkan</h3>
                <span class="shrink-0 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    <span x-text="students.filter(student => ! excludedStudentIds.includes(String(student.id))).length"></span> siswa
                </span>
            </header>

            <div class="border-b border-gray-200 p-3 dark:border-gray-700">
                <label class="sr-only" for="sync-included-search-{{ (int) $actionIndex }}">Cari siswa yang akan ditambahkan</label>
                <div class="relative">
                    <svg aria-hidden="true" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" d="m16 16 4 4" />
                    </svg>
                    <input
                        id="sync-included-search-{{ (int) $actionIndex }}"
                        type="search"
                        x-model.debounce.200ms="includedSearch"
                        placeholder="Cari nama atau kelas"
                        class="w-full rounded-lg border-gray-300 py-2 pl-9 pr-3 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                    >
                </div>
            </div>

            <div class="max-h-72 overflow-auto">
                <table class="w-full table-fixed divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <colgroup>
                        <col style="width: 36%">
                        <col style="width: 17%">
                        <col style="width: 33%">
                        <col style="width: 14%">
                    </colgroup>
                    <thead class="sticky top-0 bg-gray-50 text-left text-xs font-medium text-gray-500 dark:bg-gray-800 dark:text-gray-300">
                        <tr>
                            <th scope="col" class="px-3 py-2.5">Nama siswa</th>
                            <th scope="col" class="px-2 py-2.5">Kelas</th>
                            <th scope="col" class="px-2 py-2.5">Status tagihan</th>
                            <th scope="col" class="px-2 py-2.5"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <template x-for="student in includedStudents()" :key="student.id">
                            <tr class="text-gray-700 dark:text-gray-200">
                                <td class="truncate px-3 py-3 font-medium text-gray-900 dark:text-white" x-bind:title="student.name" x-text="student.name"></td>
                                <td class="truncate px-2 py-3 text-gray-600 dark:text-gray-300" x-bind:title="student.class || '—'" x-text="student.class || '—'"></td>
                                <td class="px-2 py-3">
                                    <span class="inline-flex max-w-full truncate rounded-md bg-amber-50 px-2 py-1 text-xs font-medium text-amber-700 dark:bg-amber-400/10 dark:text-amber-300" x-text="student.status"></span>
                                </td>
                                <td class="px-2 py-2 text-center">
                                    <button
                                        type="button"
                                        x-on:click="excludeStudent(student.id)"
                                        x-bind:aria-label="`Jangan tambahkan ${student.name}`"
                                        title="Jangan tambahkan siswa ini"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-md text-red-600 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500 dark:text-red-400 dark:hover:bg-red-400/10"
                                    >
                                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <circle cx="12" cy="12" r="9" />
                                            <path stroke-linecap="round" d="m9 9 6 6m0-6-6 6" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="includedStudents().length === 0">
                            <td colspan="4" class="px-4 py-5 text-center text-sm text-gray-500 dark:text-gray-400" x-text="includedEmptyMessage()"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
            <header class="flex items-center justify-between gap-3 border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Siswa tidak ditambahkan</h3>
                <span class="shrink-0 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    <span x-text="excludedStudentIds.length"></span> siswa
                </span>
            </header>

            <div class="border-b border-gray-200 p-3 dark:border-gray-700">
                <label class="sr-only" for="sync-excluded-search-{{ (int) $actionIndex }}">Cari siswa yang tidak ditambahkan</label>
                <div class="relative">
                    <svg aria-hidden="true" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" d="m16 16 4 4" />
                    </svg>
                    <input
                        id="sync-excluded-search-{{ (int) $actionIndex }}"
                        type="search"
                        x-model.debounce.200ms="excludedSearch"
                        placeholder="Cari nama atau kelas"
                        class="w-full rounded-lg border-gray-300 py-2 pl-9 pr-3 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                    >
                </div>
            </div>

            <div class="max-h-72 overflow-auto">
                <table class="w-full table-fixed divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <colgroup>
                        <col style="width: 38%">
                        <col style="width: 18%">
                        <col style="width: 29%">
                        <col style="width: 15%">
                    </colgroup>
                    <thead class="sticky top-0 bg-gray-50 text-left text-xs font-medium text-gray-500 dark:bg-gray-800 dark:text-gray-300">
                        <tr>
                            <th scope="col" class="px-3 py-2.5">Nama siswa</th>
                            <th scope="col" class="px-2 py-2.5">Kelas</th>
                            <th scope="col" class="px-2 py-2.5">Status</th>
                            <th scope="col" class="px-2 py-2.5"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <template x-for="student in excludedStudents()" :key="student.id">
                            <tr class="text-gray-700 dark:text-gray-200">
                                <td class="truncate px-3 py-3 font-medium text-gray-900 dark:text-white" x-bind:title="student.name" x-text="student.name"></td>
                                <td class="truncate px-2 py-3 text-gray-600 dark:text-gray-300" x-bind:title="student.class || '—'" x-text="student.class || '—'"></td>
                                <td class="px-2 py-3">
                                    <span class="inline-flex max-w-full truncate rounded-md bg-gray-100 px-2 py-1 text-xs font-medium text-gray-700 dark:bg-gray-700 dark:text-gray-200">Tidak ditambahkan</span>
                                </td>
                                <td class="px-2 py-2 text-center">
                                    <button
                                        type="button"
                                        x-on:click="restoreStudent(student.id)"
                                        x-bind:aria-label="`Tambahkan kembali ${student.name}`"
                                        title="Tambahkan kembali siswa ini"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-md text-primary-700 transition hover:bg-primary-50 focus:outline-none focus:ring-2 focus:ring-primary-500 dark:text-primary-300 dark:hover:bg-primary-400/10"
                                    >
                                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 0 1 15.36-6.36L21 8m0-5v5h-5" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 0 1-15.36 6.36L3 16m0 5v-5h5" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="excludedStudents().length === 0">
                            <td colspan="4" class="px-4 py-5 text-center text-sm text-gray-500 dark:text-gray-400" x-text="excludedEmptyMessage()"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
