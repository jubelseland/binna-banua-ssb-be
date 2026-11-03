<x-filament-panels::page>
    <section class="platform-logs" aria-labelledby="platform-logs-title">
        <header class="platform-logs__intro">
            <div>
                <h2 id="platform-logs-title">Pantau aktivitas backend SSB</h2>
                <p>Log Laravel dari dashboard, PWA, API, queue, scheduler, dan integrasi backend.</p>
                <p>Label sumber dikenali dari pesan atau konteks log bila tersedia; selainnya ditandai System.</p>
            </div>
            <p class="platform-logs__retention">Berkas mengikuti retensi log aplikasi yang aktif.</p>
        </header>

        <form method="GET" action="{{ request()->url() }}" class="platform-logs__filters">
            <label>
                <span>Berkas log</span>
                <select name="file">
                    @foreach ($this->fileOptions as $file => $label)
                        <option value="{{ $file }}" @selected($this->selectedFile === $file)>{{ $label }} · {{ $file }}</option>
                    @endforeach
                </select>
            </label>

            <label>
                <span>Level</span>
                <select name="level">
                    <option value="">Semua level</option>
                    @foreach (\App\Filament\Platform\Pages\ApplicationLogs::LEVELS as $level)
                        <option value="{{ $level }}" @selected($this->selectedLevel === $level)>{{ $level }}</option>
                    @endforeach
                </select>
            </label>

            <label>
                <span>Sumber</span>
                <select name="source">
                    <option value="">Semua sumber</option>
                    @foreach (\App\Filament\Platform\Pages\ApplicationLogs::SOURCES as $source)
                        <option value="{{ $source }}" @selected($this->selectedSource === $source)>{{ $source }}</option>
                    @endforeach
                </select>
            </label>

            <label class="platform-logs__search">
                <span>Cari pesan</span>
                <input type="search" name="search" value="{{ $this->search }}" maxlength="100" placeholder="Cari pesan atau detail log">
            </label>

            <button type="submit" class="platform-logs__filter-button">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" class="h-4 w-4" />
                <span>Terapkan</span>
            </button>
        </form>

        <div class="platform-logs__summary" role="status">
            <span>{{ count($this->entries) }} entri pada halaman ini</span>
            <span>Detail sensitif umum disamarkan sebelum ditampilkan atau disalin.</span>
        </div>

        @if ($this->entries === [])
            <div class="platform-logs__empty">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedDocumentMagnifyingGlass" class="platform-logs__empty-icon" />
                <h3>Belum ada log yang cocok</h3>
                <p>Pilih berkas lain atau ubah filter pencarian.</p>
            </div>
        @else
            <div class="platform-logs__list" role="list">
                <div class="platform-logs__column-headings" aria-hidden="true">
                    <span>Waktu</span><span>Level</span><span>Sumber</span><span>Pesan</span><span></span>
                </div>
                @foreach ($this->entries as $entry)
                    <details class="platform-logs__entry" data-platform-log-entry role="listitem">
                        <summary class="platform-logs__row">
                            <time class="platform-logs__time">{{ $entry['timestamp'] }}</time>
                            <span class="platform-logs__level platform-logs__level--{{ strtolower($entry['level']) }}">{{ $entry['level'] }}</span>
                            <span class="platform-logs__source">{{ $entry['source'] }}</span>
                            <span class="platform-logs__message">{{ $entry['message'] }}</span>
                            <span class="platform-logs__detail-label">Detail</span>
                        </summary>
                        <div class="platform-logs__detail-content">
                            <div class="platform-logs__detail-heading">
                                <span>Detail log</span>
                                <button type="button" class="platform-logs__copy" data-platform-log-copy>
                                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedDocumentDuplicate" class="h-4 w-4" />
                                    <span>Salin log</span>
                                </button>
                            </div>
                            <pre data-platform-log-detail>{{ $entry['details'] }}</pre>
                        </div>
                    </details>
                @endforeach
            </div>

            @if ($this->entries !== [] || $this->hasPreviousPage() || $this->hasMore)
                <nav class="platform-logs__pagination" aria-label="Halaman log">
                    @if ($this->hasPreviousPage())
                        <a rel="prev" href="{{ $this->previousLogsUrl() }}">Sebelumnya</a>
                    @else
                        <span class="is-disabled" aria-disabled="true">Sebelumnya</span>
                    @endif

                    <span class="platform-logs__current-page" aria-current="page">Halaman {{ $this->pageNumber }}</span>

                    @if ($this->hasMore && $this->nextCursor !== null)
                        <a rel="next" href="{{ $this->olderLogsUrl() }}">Selanjutnya</a>
                    @else
                        <span class="is-disabled" aria-disabled="true">Selanjutnya</span>
                    @endif
                </nav>
            @endif
        @endif
    </section>

    <script>
        if (! window.platformLogCopyListenerRegistered) {
            window.platformLogCopyListenerRegistered = true

            document.addEventListener('click', async (event) => {
                const target = event.target instanceof Element ? event.target : event.target?.parentElement
                const button = target?.closest('[data-platform-log-copy]')

                if (! button) {
                    return
                }

                const details = button.closest('[data-platform-log-entry]')?.querySelector('[data-platform-log-detail]')
                const label = button.querySelector('span')

                try {
                    const text = details?.textContent ?? ''
                    let copied = false

                    if (window.isSecureContext && navigator.clipboard?.writeText) {
                        try {
                            await navigator.clipboard.writeText(text)
                            copied = true
                        } catch {
                            copied = false
                        }
                    }

                    if (! copied) {
                        const textarea = document.createElement('textarea')
                        const activeElement = document.activeElement

                        textarea.value = text
                        textarea.setAttribute('readonly', '')
                        textarea.setAttribute('aria-hidden', 'true')
                        textarea.style.position = 'fixed'
                        textarea.style.top = '0'
                        textarea.style.left = '-9999px'
                        textarea.style.opacity = '0'
                        document.body.append(textarea)
                        textarea.focus()
                        textarea.select()
                        textarea.setSelectionRange(0, textarea.value.length)

                        try {
                            copied = document.execCommand('copy')
                        } finally {
                            textarea.remove()

                            if (activeElement instanceof HTMLElement && document.contains(activeElement)) {
                                activeElement.focus({ preventScroll: true })
                            }
                        }
                    }

                    label.textContent = copied ? 'Tersalin' : 'Gagal menyalin'
                } catch {
                    label.textContent = 'Gagal menyalin'
                }

                window.setTimeout(() => {
                    label.textContent = 'Salin log'
                }, 1800)
            })
        }
    </script>
</x-filament-panels::page>
