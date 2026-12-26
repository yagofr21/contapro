<?php

namespace App\Modules\Planning\Services;

use App\Models\User;
use App\Modules\Planning\Enums\InboxStatus;
use App\Modules\Planning\Models\InboxItem;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class InboxService
{
    /** Guarda uma ideia por linha. A mesma chave de envio não duplica a lista. */
    public function capture(User $user, string $text, string $clientKey): int
    {
        $lines = collect(preg_split('/\R/u', $text) ?: [])
            ->map(fn (string $line): string => trim(preg_replace('/^\s*(?:[-*•]|\d+[.)])\s+/u', '', $line) ?? $line))
            ->filter(fn (string $line): bool => $line !== '')
            ->values();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['text' => 'Escreva ao menos uma ideia.']);
        }

        if ($lines->count() > 100 || $lines->contains(fn (string $line): bool => Str::length($line) > 500)) {
            throw ValidationException::withMessages(['text' => 'Envie até 100 linhas, com no máximo 500 caracteres cada.']);
        }

        return InboxItem::query()->insertOrIgnore($lines->map(fn (string $line, int $index): array => [
            'user_id' => $user->id,
            'body' => $line,
            'status' => InboxStatus::Open->value,
            'client_key' => $clientKey.'-'.$index,
            'created_at' => now(),
            'updated_at' => now(),
        ])->all());
    }
}
