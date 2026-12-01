@if ($previewError)
    <div class="rounded-lg border border-danger-300 bg-danger-50 p-4 text-sm text-danger-700 dark:border-danger-700 dark:bg-danger-950 dark:text-danger-200">
        {{ $previewError }}
    </div>
@elseif ($preview !== [])
    @php
        $groups = [
            [
                'title' => 'Data sesuai',
                'description' => 'Baris ini lolos validasi dan siap dimasukkan ke Tim.',
                'rows' => collect($preview['rows'])->where('is_valid', true)->values(),
                'count' => $preview['valid_count'],
                'valid' => true,
            ],
            [
                'title' => 'Data perlu diperbaiki',
                'description' => 'Perbaiki kesalahan pada baris ini di file Excel, lalu unggah ulang.',
                'rows' => collect($preview['rows'])->where('is_valid', false)->values(),
                'count' => $preview['invalid_count'],
                'valid' => false,
            ],
        ];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-white/10 dark:bg-white/5">
            <div>
                <h3 class="text-base font-semibold text-gray-950 dark:text-white">Ringkasan preview</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">Semua baris harus sesuai sebelum siswa dimasukkan ke Tim.</p>
            </div>
            <div class="flex flex-wrap gap-2 text-sm">
                <span class="rounded-full bg-success-50 px-3 py-1 font-medium text-success-700 dark:bg-success-400/10 dark:text-success-300">
                    {{ $preview['valid_count'] }} sesuai
                </span>
                <span class="rounded-full bg-danger-50 px-3 py-1 font-medium text-danger-700 dark:bg-danger-400/10 dark:text-danger-300">
                    {{ $preview['invalid_count'] }} perlu diperbaiki
                </span>
            </div>
        </div>

        @foreach ($preview['errors'] as $error)
            <div class="rounded-lg border border-danger-300 bg-danger-50 p-3 text-sm text-danger-700 dark:border-danger-700 dark:bg-danger-950 dark:text-danger-200">
                {{ $error }}
            </div>
        @endforeach

        @foreach ($groups as $group)
            <section class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="font-semibold {{ $group['valid'] ? 'text-success-700 dark:text-success-300' : 'text-danger-700 dark:text-danger-300' }}">
                            {{ $group['title'] }}
                        </h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $group['description'] }}</p>
                    </div>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-700 dark:bg-white/10 dark:text-gray-200">
                        {{ $group['count'] }} baris
                    </span>
                </div>

                @if ($group['rows']->isEmpty())
                    <p class="rounded-lg border border-dashed border-gray-300 p-4 text-sm text-gray-500 dark:border-white/20 dark:text-gray-400">
                        Tidak ada baris pada kelompok ini.
                    </p>
                @else
                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-white/10">
                        <table class="w-full min-w-[1050px] divide-y divide-gray-200 text-left text-sm dark:divide-white/10">
                            <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-600 dark:bg-white/5 dark:text-gray-300">
                                <tr>
                                    <th class="px-3 py-3">Baris</th>
                                    <th class="px-3 py-3">Kode Tim</th>
                                    <th class="px-3 py-3">Nama Tim</th>
                                    <th class="px-3 py-3">Kode siswa</th>
                                    <th class="px-3 py-3">Nama siswa</th>
                                    <th class="px-3 py-3">Tanggal mulai</th>
                                    <th class="px-3 py-3">Catatan</th>
                                    <th class="px-3 py-3">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white dark:divide-white/5 dark:bg-gray-900">
                                @foreach ($group['rows'] as $row)
                                    <tr @class(['bg-danger-50/60 dark:bg-danger-400/5' => ! $row['is_valid']])>
                                        <td class="whitespace-nowrap px-3 py-3 text-gray-500">{{ $row['row_number'] }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 font-mono">{{ $row['team_code'] ?: '—' }}</td>
                                        <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $row['team_name'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 font-mono">{{ $row['student_code'] ?: '—' }}</td>
                                        <td class="px-3 py-3">{{ $row['student_name'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $row['start_date'] ?: '—' }}</td>
                                        <td class="px-3 py-3">{{ $row['notes'] ?: '—' }}</td>
                                        <td class="max-w-sm px-3 py-3">
                                            @if ($row['is_valid'])
                                                <span class="font-medium text-success-700 dark:text-success-300">Siap ditambahkan</span>
                                            @else
                                                <ul class="list-inside list-disc space-y-1 text-danger-700 dark:text-danger-300">
                                                    @foreach ($row['errors'] as $rowError)
                                                        <li>{{ $rowError }}</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endforeach
    </div>
@else
    <div class="rounded-lg border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500 dark:border-white/20 dark:text-gray-400">
        Unggah file Excel pada langkah Upload untuk melihat preview siswa dan Tim tujuan.
    </div>
@endif
