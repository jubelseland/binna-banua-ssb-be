<?php

namespace App\Filament\Platform\Pages;

use App\Models\PlatformUser;
use App\Services\PlatformApplicationLogReader;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ApplicationLogs extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string | UnitEnum | null $navigationGroup = 'Log & Monitoring';

    protected static ?string $navigationLabel = 'Log Aplikasi';

    protected static ?string $title = 'Log Aplikasi';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.platform.pages.application-logs';

    /** @var array<string, string> */
    public array $fileOptions = [];

    /** @var array<int, array{key: string, timestamp: string, level: string, source: string, message: string, details: string}> */
    public array $entries = [];

    public string $selectedFile = '';

    public string $selectedLevel = '';

    public string $selectedSource = '';

    public string $search = '';

    public ?int $currentCursor = null;

    public ?int $nextCursor = null;

    public bool $hasMore = false;

    public int $pageNumber = 1;

    /** @var list<int | string> */
    public array $cursorHistory = [];

    public const SOURCES = [
        'Platform / Superadmin',
        'HTTP / API',
        'Tenant Dashboard',
        'PWA',
        'Queue',
        'Scheduler',
        'Payment / BTN',
        'Firebase',
        'Authentication',
        'System',
    ];

    public const LEVELS = ['EMERGENCY', 'ALERT', 'CRITICAL', 'ERROR', 'WARNING', 'NOTICE', 'INFO', 'DEBUG'];

    public static function canAccess(): bool
    {
        $user = auth('platform')->user();

        return $user instanceof PlatformUser && $user->canManageDeployment();
    }

    public function mount(PlatformApplicationLogReader $reader): void
    {
        $this->fileOptions = $reader->fileOptions();
        $requestedFile = request()->query('file');
        $this->selectedFile = is_string($requestedFile) && array_key_exists($requestedFile, $this->fileOptions)
            ? $requestedFile
            : (string) array_key_first($this->fileOptions);

        $requestedLevel = request()->query('level');
        $level = strtoupper(is_string($requestedLevel) ? $requestedLevel : '');
        $this->selectedLevel = in_array($level, self::LEVELS, true) ? $level : '';

        $requestedSource = request()->query('source');
        $source = is_string($requestedSource) ? $requestedSource : '';
        $this->selectedSource = in_array($source, self::SOURCES, true) ? $source : '';
        $requestedSearch = request()->query('search');
        $this->search = mb_substr(trim(is_string($requestedSearch) ? $requestedSearch : ''), 0, 100);
        $cursorValue = request()->query('cursor');
        $this->currentCursor = is_string($cursorValue) && ctype_digit($cursorValue) ? (int) $cursorValue : null;
        $cursorHistory = $this->cursorHistoryFromQuery(request()->query('cursor_history', []));

        if ($cursorHistory === null || ($this->currentCursor === null && $cursorHistory !== [])) {
            $this->currentCursor = null;
            $cursorHistory = [];
        }

        $this->cursorHistory = $cursorHistory;
        $this->pageNumber = count($this->cursorHistory) + 1;

        $result = $reader->read(
            $this->selectedFile,
            $this->selectedLevel,
            $this->selectedSource,
            $this->search,
            $this->currentCursor,
        );

        $this->entries = $result['entries'];
        $this->nextCursor = $result['next_cursor'];
        $this->hasMore = $result['has_more'];
    }

    public function olderLogsUrl(): string
    {
        $history = $this->cursorHistory;
        $history[] = $this->currentCursor ?? 'first';

        return request()->url() . '?' . http_build_query([
            ...$this->filtersQuery(),
            'cursor' => $this->nextCursor,
            'cursor_history' => $history,
        ]);
    }

    public function previousLogsUrl(): string
    {
        $history = $this->cursorHistory;
        $previousCursor = array_pop($history);
        $query = $this->filtersQuery();

        if ($previousCursor !== 'first' && is_int($previousCursor)) {
            $query['cursor'] = $previousCursor;
        }

        if ($history !== []) {
            $query['cursor_history'] = $history;
        }

        return request()->url() . '?' . http_build_query($query);
    }

    public function hasPreviousPage(): bool
    {
        return $this->cursorHistory !== [];
    }

    /** @return array{file: string, level: string, source: string, search: string} */
    private function filtersQuery(): array
    {
        return [
            'file' => $this->selectedFile,
            'level' => $this->selectedLevel,
            'source' => $this->selectedSource,
            'search' => $this->search,
        ];
    }

    /** @return list<int | string> | null */
    private function cursorHistoryFromQuery(mixed $history): ?array
    {
        if (! is_array($history)) {
            return null;
        }

        $history = array_values($history);

        foreach ($history as $index => $cursor) {
            if ($index === 0 && $cursor === 'first') {
                continue;
            }

            if (! is_string($cursor) || ! ctype_digit($cursor)) {
                return null;
            }

            $history[$index] = (int) $cursor;
        }

        return $history;
    }
}
