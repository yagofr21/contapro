<?php

namespace App\Modules\Planning\Services;

use App\Models\User;
use App\Modules\Planning\Enums\GoalStatus;
use App\Modules\Planning\Models\Cycle;
use App\Modules\Planning\Models\Track;
use App\Modules\Planning\Models\TrackPriority;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class TrackService
{
    public const int LIMIT = 3;

    public const array COLORS = ['mata' => 'Verde-mata', 'rio' => 'Azul-rio', 'ipe' => 'Amarelo-ipê', 'amora' => 'Amora', 'barro' => 'Barro'];

    public const array SUGGESTIONS = ['Finanças e trabalho' => 'mata', 'Saúde' => 'rio', 'Vida pessoal' => 'ipe'];

    public function cycle(User $user, int $year): Cycle
    {
        return Cycle::query()->createOrFirst(['user_id' => $user->id, 'year' => $year]);
    }

    public function create(User $user, int $year, string $name, string $color): Track
    {
        $cycle = $this->cycle($user, $year);

        return DB::transaction(fn (): Track => Track::query()->create([
            'user_id' => $user->id,
            'cycle_id' => $cycle->id,
            'name' => $name,
            'color' => $color,
            'slot' => $this->freeSlot($cycle),
        ]), 3);
    }

    public function activate(Track $track): void
    {
        $cycle = $track->cycle;

        DB::transaction(function () use ($track, $cycle): void {
            $slot = $this->freeSlot($cycle);
            $locked = Track::query()->lockForUpdate()->findOrFail($track->id);

            if (! $locked->isActive()) {
                $locked->update(['slot' => $slot, 'archived_at' => null]);
            }
        }, 3);
    }

    public function archive(Track $track): void
    {
        Track::query()->whereKey($track->id)->whereNotNull('slot')->update(['slot' => null, 'archived_at' => now()]);
    }

    /** Troca a posição com a trilha vizinha. */
    public function move(Track $track, int $direction): void
    {
        DB::transaction(function () use ($track, $direction): void {
            Cycle::query()->lockForUpdate()->findOrFail($track->cycle_id);
            $active = Track::query()->where('cycle_id', $track->cycle_id)->whereNotNull('slot')->orderBy('slot')->get();
            $index = $active->search(fn (Track $item): bool => $item->id === $track->id);
            $current = $index === false ? null : $active->get($index);
            $neighbor = $index === false ? null : $active->get($index + $direction);

            if ($current === null || $neighbor === null) {
                return;
            }

            // Um único UPDATE: a unicidade é conferida ao fim do comando.
            Track::query()->whereKey([$current->id, $neighbor->id])->update([
                'slot' => DB::raw('CASE WHEN id = '.$current->id.' THEN '.(int) $neighbor->slot.' ELSE '.(int) $current->slot.' END'),
            ]);
        }, 3);
    }

    /** Define a prioridade a partir de uma data, sem apagar a anterior. */
    public function setPriority(Track $track, ?int $goalId, CarbonImmutable $from): void
    {
        if ($goalId !== null && ! $track->goals()->whereKey($goalId)->where('status', GoalStatus::Active)->exists()) {
            throw ValidationException::withMessages(['priority' => 'Escolha uma meta em foco desta trilha.']);
        }

        DB::transaction(function () use ($track, $goalId, $from): void {
            // Apaga por chave: no MySQL, um filtro sem resultado bloquearia o intervalo inteiro.
            $future = TrackPriority::query()->where('track_id', $track->id)->where('effective_from', '>', $from)->pluck('id');
            if ($future->isNotEmpty()) {
                TrackPriority::query()->whereKey($future)->delete();
            }
            TrackPriority::query()->upsert(
                [['track_id' => $track->id, 'goal_id' => $goalId, 'effective_from' => $from->toDateString()]],
                ['track_id', 'effective_from'],
                ['goal_id'],
            );
        }, 3);
    }

    /** Leva os nomes das trilhas ativas do ano anterior. Metas e histórico ficam no ciclo de origem. */
    public function copyFromPreviousYear(User $user, int $year): int
    {
        $names = Track::query()->whereBelongsTo($user)->whereNotNull('slot')
            ->whereHas('cycle', fn ($query) => $query->where('year', $year - 1))->orderBy('slot')->get();
        $existing = Track::query()->whereBelongsTo($user)
            ->whereHas('cycle', fn ($query) => $query->where('year', $year))->pluck('name');
        $new = $names->reject(fn (Track $track): bool => $existing->contains($track->name));

        $cycle = $this->cycle($user, $year);

        DB::transaction(function () use ($user, $year, $new, $cycle): void {
            // O bloqueio vem antes de qualquer leitura, para enxergar o que outra requisição acabou de gravar.
            Cycle::query()->lockForUpdate()->findOrFail($cycle->id);
            $new->each(fn (Track $track) => $this->create($user, $year, $track->name, $track->color));
        }, 3);

        return $new->count();
    }

    /** Deve ser a primeira leitura da transação: o bloqueio do ciclo serializa ativações simultâneas. */
    private function freeSlot(Cycle $cycle): int
    {
        Cycle::query()->lockForUpdate()->findOrFail($cycle->id);
        $used = Track::query()->where('cycle_id', $cycle->id)->whereNotNull('slot')->pluck('slot')->all();
        $free = array_values(array_diff(range(1, self::LIMIT), $used));

        if ($free === []) {
            throw ValidationException::withMessages(['track' => 'Você já tem três trilhas ativas em '.$cycle->year.'. Arquive uma para abrir espaço.']);
        }

        return $free[0];
    }
}
