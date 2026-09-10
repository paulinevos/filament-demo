<?php

namespace App\Support\DemoServe;

final readonly class GitignoreFile
{
    public function __construct(private string $path, private string $entry) {}

    public function ensureEntry(): void
    {
        if ($this->containsEntry()) {
            return;
        }

        file_put_contents($this->path, PHP_EOL.$this->entry.PHP_EOL, FILE_APPEND);
    }

    private function containsEntry(): bool
    {
        $lines = file($this->path, FILE_IGNORE_NEW_LINES);

        if ($lines === false) {
            return false;
        }

        return in_array($this->entry, $lines, true);
    }
}
