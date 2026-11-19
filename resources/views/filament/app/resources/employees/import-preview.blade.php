@if ($previewError)
    <div class="rounded-lg border border-danger-300 bg-danger-50 p-4 text-sm text-danger-700 dark:border-danger-700 dark:bg-danger-950 dark:text-danger-200">
        {{ $previewError }}
    </div>
@elseif ($preview !== [])
    @php
        $groups = [
            [
                'title' => 'Data sesuai',
                'description' => 'Baris ini lolos validasi dan siap diimpor.',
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
                <p class="text-sm text-gray-500 dark:text-gray-400">Nomor Official dibuat otomatis setelah import. Password akun mengikuti nilai pada file.</p>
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
                        {{ $group['count'] }} Official
                    </span>
                </div>

                @if ($group['rows']->isEmpty())
                    <p class="rounded-lg border border-dashed border-gray-300 p-4 text-sm text-gray-500 dark:border-white/20 dark:text-gray-400">
                        Tidak ada Official pada kelompok ini.
                    </p>
                @else
                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-white/10">
                        <table class="w-full min-w-[2600px] divide-y divide-gray-200 text-left text-sm dark:divide-white/10">
                            <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-600 dark:bg-white/5 dark:text-gray-300">
                                <tr>
                                    <th class="px-3 py-3">Baris</th>
                                    <th class="px-3 py-3">Nama</th>
                                    <th class="px-3 py-3">Role</th>
                                    <th class="px-3 py-3">Kode tim</th>
                                    <th class="px-3 py-3">NIK</th>
                                    <th class="px-3 py-3">No. KTP</th>
                                    <th class="px-3 py-3">No. KTA</th>
                                    <th class="px-3 py-3">Lisensi</th>
                                    <th class="px-3 py-3">Telepon</th>
                                    <th class="px-3 py-3">Alamat</th>
                                    <th class="px-3 py-3">Tanggal lahir</th>
                                    <th class="px-3 py-3">Tempat lahir</th>
                                    <th class="px-3 py-3">Jenis kelamin</th>
                                    <th class="px-3 py-3">Agama</th>
                                    <th class="px-3 py-3">Tanggal bergabung</th>
                                    <th class="px-3 py-3">Status</th>
                                    <th class="px-3 py-3">Email akun</th>
                                    <th class="px-3 py-3">Password akun</th>
                                    <th class="px-3 py-3">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white dark:divide-white/5 dark:bg-gray-900">
                                @foreach ($group['rows'] as $row)
                                    <tr @class(['bg-danger-50/60 dark:bg-danger-400/5' => ! $row['is_valid']])>
                                        <td class="whitespace-nowrap px-3 py-3 text-gray-500">{{ $row['row_number'] }}</td>
                                        <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $row['name'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $row['role'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $row['squad_code'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $row['nik'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $row['ktp_number'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $row['kta_number'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $row['license_number'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $row['phone'] ?: '—' }}</td>
                                        <td class="px-3 py-3">{{ $row['address'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $row['birth_date'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $row['birth_place'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $row['gender'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $row['religion'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $row['join_date'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $row['employment_status'] ?: '—' }}</td>
                                        <td class="px-3 py-3">{{ $row['email'] ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 font-mono font-semibold">{{ $row['password'] ?: '—' }}</td>
                                        <td class="max-w-sm px-3 py-3">
                                            @if ($row['is_valid'])
                                                <span class="font-medium text-success-700 dark:text-success-300">Siap diimpor</span>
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
        Unggah file Excel pada langkah Upload untuk melihat preview Official.
    </div>
@endif
