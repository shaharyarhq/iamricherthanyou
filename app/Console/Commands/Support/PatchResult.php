<?php

declare(strict_types=1);

namespace App\Console\Commands\Support;

final class PatchResult
{
    private array $patched = [];   // fieldName => [modifiers added]

    private array $warnings = [];   // fieldName => [messages]

    private array $pending = [];   // ['action' => ..., 'field' => ..., 'definition' => ...]

    public function patched(string $field, array $modifiers): void
    {
        $this->patched[$field] = $modifiers;
    }

    public function warn(string $field, string $message): void
    {
        $this->warnings[$field][] = $message;
    }

    public function addPending(string $action, string $field, string $definition): void
    {
        $this->pending[] = compact('action', 'field', 'definition');
    }

    public function merge(self $other): void
    {
        $this->patched = array_merge($this->patched, $other->patched);
        $this->warnings = array_merge($this->warnings, $other->warnings);
        $this->pending = array_merge($this->pending, $other->pending);
    }

    public function hasPatches(): bool
    {
        return ! empty($this->patched);
    }

    public function getPatched(): array
    {
        return $this->patched;
    }

    public function getWarnings(): array
    {
        return $this->warnings;
    }

    public function getPending(): array
    {
        return $this->pending;
    }
}
