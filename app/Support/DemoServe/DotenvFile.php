<?php

namespace App\Support\DemoServe;

use RuntimeException;

final class DotenvFile
{
    public function __construct(private readonly string $path) {}

    public function path(): string
    {
        return $this->path;
    }

    public function exists(): bool
    {
        return file_exists($this->path);
    }

    public function copyFrom(string $sourcePath): void
    {
        copy($sourcePath, $this->path);
    }

    public function valueFor(string $key): ?string
    {
        foreach ($this->lines() as $line) {
            if (! str_starts_with($line, $key.'=')) {
                continue;
            }

            return trim(mb_substr($line, strlen($key) + 1), "\"'");
        }

        return null;
    }

    public function set(string $key, string $value): void
    {
        $lines = $this->lines();
        $line = $key.'='.$value;

        foreach ($lines as $index => $existing) {
            if (str_starts_with($existing, $key.'=')) {
                $this->writeLines($this->replaceAt($lines, $index, $line));

                return;
            }
        }

        $this->writeLines([...$lines, $line]);
    }

    /**
     * @return list<string>
     */
    private function lines(): array
    {
        if (! $this->exists()) {
            return [];
        }

        $lines = file($this->path, FILE_IGNORE_NEW_LINES);

        if ($lines === false) {
            throw new RuntimeException(sprintf('Cannot read %s.', $this->path));
        }

        return $lines;
    }

    /**
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function replaceAt(array $lines, int $index, string $line): array
    {
        $lines[$index] = $line;

        return array_values($lines);
    }

    /**
     * @param  list<string>  $lines
     */
    private function writeLines(array $lines): void
    {
        file_put_contents($this->path, implode("\n", $lines)."\n");
    }
}
