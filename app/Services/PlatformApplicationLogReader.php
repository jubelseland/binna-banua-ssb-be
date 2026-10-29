<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Throwable;

class PlatformApplicationLogReader
{
    private const CHUNK_BYTES = 65_536;

    private const ENTRIES_PER_PAGE = 50;

    private const MAX_ENTRY_BYTES = 65_536;

    /** @return array<string, string> */
    public function fileOptions(): array
    {
        $files = $this->availableFiles();
        $options = [];

        foreach ($files as $file) {
            $date = null;

            if (preg_match('/-(\d{4}-\d{2}-\d{2})\.log$/', $file, $matches) === 1) {
                try {
                    $parsedDate = CarbonImmutable::createFromFormat('Y-m-d', $matches[1]);
                    $date = $parsedDate instanceof CarbonImmutable ? $parsedDate : null;
                } catch (Throwable) {
                    $date = null;
                }
            }

            $options[$file] = $date?->format('d M Y') ?? 'Log aktif';
        }

        return $options;
    }

    /**
     * @return array{entries: array<int, array{key: string, timestamp: string, level: string, source: string, message: string, details: string}>, next_cursor: int|null, has_more: bool}
     */
    public function read(string $fileName, string $level, string $source, string $search, ?int $cursor = null): array
    {
        $path = in_array($fileName, $this->availableFiles(), true) ? $this->safeFilePath($fileName) : null;

        if ($path === null) {
            return ['entries' => [], 'next_cursor' => null, 'has_more' => false];
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return ['entries' => [], 'next_cursor' => null, 'has_more' => false];
        }

        try {
            $fileSize = filesize($path);

            if ($fileSize === false) {
                return ['entries' => [], 'next_cursor' => null, 'has_more' => false];
            }

            $position = $cursor === null ? $fileSize : min(max(0, $cursor), $fileSize);
            $currentLines = [];
            $currentBytes = 0;
            $currentWasTruncated = false;
            $matches = [];
            $hasMore = false;
            $carry = '';
            $search = mb_strtolower(trim($search));

            while ($position > 0) {
                $chunkStart = max(0, $position - self::CHUNK_BYTES);
                $chunkLength = $position - $chunkStart;

                if (fseek($handle, $chunkStart) !== 0) {
                    break;
                }

                $chunk = fread($handle, $chunkLength);

                if (! is_string($chunk) || $chunk === '') {
                    break;
                }

                $lines = explode("\n", $chunk . $carry);
                $partialOlderLine = $chunkStart > 0 ? (string) array_shift($lines) : null;
                $carry = $partialOlderLine ?? '';
                $lineOffset = $chunkStart;

                if ($partialOlderLine !== null) {
                    $lineOffset += strlen($partialOlderLine) + 1;
                }

                $lineOffsets = [];

                foreach ($lines as $line) {
                    $lineOffsets[] = $lineOffset;
                    $lineOffset += strlen($line) + 1;
                }

                if ($lines !== [] && end($lines) === '') {
                    array_pop($lines);
                    array_pop($lineOffsets);
                }

                for ($index = count($lines) - 1; $index >= 0; $index--) {
                    $line = rtrim($lines[$index], "\r");
                    $header = $this->parseHeader($line);

                    if ($header !== null) {
                        $headerOffset = $lineOffsets[$index];
                        $entryLines = [$line, ...array_reverse($currentLines)];
                        $entry = $this->makeEntry($fileName, $headerOffset, $entryLines, $currentWasTruncated);

                        if ($this->matches($entry, $level, $source, $search)) {
                            if (count($matches) === self::ENTRIES_PER_PAGE) {
                                $hasMore = true;

                                break;
                            }

                            $matches[] = ['entry' => $entry, 'offset' => $headerOffset];
                        }

                        $currentLines = [];
                        $currentBytes = 0;
                        $currentWasTruncated = false;

                        continue;
                    }

                    $remainingBytes = self::MAX_ENTRY_BYTES - $currentBytes;

                    if ($remainingBytes > 0) {
                        $currentLines[] = mb_substr($line, 0, $remainingBytes);
                        $currentBytes += strlen($line);
                    }

                    if (strlen($line) > $remainingBytes) {
                        $currentWasTruncated = true;
                    }
                }

                if ($hasMore) {
                    break;
                }

                $position = $chunkStart;
            }

            $nextCursor = $hasMore ? $matches[self::ENTRIES_PER_PAGE - 1]['offset'] : null;

            return [
                'entries' => array_column($matches, 'entry'),
                'next_cursor' => $nextCursor,
                'has_more' => $hasMore,
            ];
        } finally {
            fclose($handle);
        }
    }

    /** @return list<string> */
    private function availableFiles(): array
    {
        $dailyPath = config('logging.channels.daily.path');
        $logsDirectory = realpath(storage_path('logs'));

        if (! is_string($dailyPath) || $logsDirectory === false || realpath(dirname($dailyPath)) !== $logsDirectory) {
            return [];
        }

        $baseName = pathinfo($dailyPath, PATHINFO_FILENAME);
        $files = glob($logsDirectory . DIRECTORY_SEPARATOR . $baseName . '*.log') ?: [];
        $files = array_values(array_filter($files, function (string $path) use ($logsDirectory, $baseName): bool {
            $name = basename($path);

            return preg_match('/^' . preg_quote($baseName, '/') . '(?:-\d{4}-\d{2}-\d{2})?\.log$/', $name) === 1
                && $this->safeFilePath($name, $logsDirectory) !== null;
        }));

        usort($files, static fn (string $left, string $right): int => filemtime($right) <=> filemtime($left));

        return array_map('basename', $files);
    }

    private function safeFilePath(string $fileName, ?string $logsDirectory = null): ?string
    {
        $logsDirectory ??= realpath(storage_path('logs')) ?: null;
        $dailyPath = config('logging.channels.daily.path');

        if ($logsDirectory === null || ! is_string($dailyPath)) {
            return null;
        }

        $baseName = pathinfo($dailyPath, PATHINFO_FILENAME);

        if (preg_match('/^' . preg_quote($baseName, '/') . '(?:-\d{4}-\d{2}-\d{2})?\.log$/', $fileName) !== 1) {
            return null;
        }

        $candidate = $logsDirectory . DIRECTORY_SEPARATOR . $fileName;

        if (is_link($candidate) || ! is_file($candidate)) {
            return null;
        }

        $realPath = realpath($candidate);

        return $realPath !== false && dirname($realPath) === $logsDirectory ? $realPath : null;
    }

    /** @return array{timestamp: string, channel: string, level: string, message: string}|null */
    private function parseHeader(string $line): ?array
    {
        if (preg_match('/^\[(?<timestamp>[^\]]+)\]\s+(?<channel>[\w.-]+)\.(?<level>EMERGENCY|ALERT|CRITICAL|ERROR|WARNING|NOTICE|INFO|DEBUG):\s?(?<message>.*)$/i', $line, $matches) !== 1) {
            return null;
        }

        return [
            'timestamp' => $matches['timestamp'],
            'channel' => $matches['channel'],
            'level' => strtoupper($matches['level']),
            'message' => $matches['message'],
        ];
    }

    /**
     * @param  list<string>  $lines
     * @return array{key: string, timestamp: string, level: string, source: string, message: string, details: string}
     */
    private function makeEntry(string $fileName, int $offset, array $lines, bool $wasTruncated): array
    {
        $details = implode("\n", $lines);
        $header = $this->parseHeader($lines[0] ?? '');

        if ($header === null) {
            return [
                'key' => hash('sha256', $fileName . ':' . $offset),
                'timestamp' => '',
                'level' => 'DEBUG',
                'source' => 'System',
                'message' => 'Log entry',
                'details' => $this->redact($details),
            ];
        }

        if ($wasTruncated) {
            $details = "[Detail log dipotong agar aman ditampilkan.]\n" . $details;
        }

        return [
            'key' => hash('sha256', $fileName . ':' . $offset),
            'timestamp' => $header['timestamp'],
            'level' => $header['level'],
            'source' => $this->sourceFor($header['channel'] . ' ' . $details),
            'message' => mb_substr($this->redact($header['message']), 0, 400),
            'details' => $this->redact(mb_substr($details, 0, self::MAX_ENTRY_BYTES + 100)),
        ];
    }

    /**
     * @param  array{key: string, timestamp: string, level: string, source: string, message: string, details: string}  $entry
     */
    private function matches(array $entry, string $level, string $source, string $search): bool
    {
        if ($level !== '' && $entry['level'] !== $level) {
            return false;
        }

        if ($source !== '' && $entry['source'] !== $source) {
            return false;
        }

        return $search === '' || str_contains(mb_strtolower($entry['details']), $search);
    }

    private function sourceFor(string $text): string
    {
        $text = mb_strtolower($text);

        return match (true) {
            str_contains($text, 'superadmin'), str_contains($text, 'platform') => 'Platform / Superadmin',
            str_contains($text, 'firebase'), str_contains($text, 'fcm'), str_contains($text, 'messaging') => 'Firebase',
            str_contains($text, 'btn'), str_contains($text, 'payment'), str_contains($text, 'virtual account') => 'Payment / BTN',
            str_contains($text, 'queue'), str_contains($text, 'worker'), str_contains($text, 'job') => 'Queue',
            str_contains($text, 'scheduler'), str_contains($text, 'scheduled task'), str_contains($text, 'schedule:') => 'Scheduler',
            str_contains($text, 'pwa') => 'PWA',
            str_contains($text, 'api'), str_contains($text, 'http'), str_contains($text, 'request') => 'HTTP / API',
            str_contains($text, 'login'), str_contains($text, 'auth'), str_contains($text, 'password') => 'Authentication',
            str_contains($text, 'tenant'), str_contains($text, 'filament') => 'Tenant Dashboard',
            default => 'System',
        };
    }

    private function redact(string $value): string
    {
        $redacted = preg_replace('/(Bearer\s+)[A-Za-z0-9._~+\/-]+=*/i', '$1[REDACTED]', $value);
        $redacted = preg_replace('/(["\']?(?:password|passwd|access_token|refresh_token|client_secret|api_key|authorization|private_key|secret)["\']?\s*[:=]\s*["\']?)[^"\'\s,}\]]+/i', '$1[REDACTED]', $redacted ?? $value);

        return preg_replace('/([?&](?:token|key|signature)=)[^&#\s]+/i', '$1[REDACTED]', $redacted ?? $value) ?? $value;
    }
}
