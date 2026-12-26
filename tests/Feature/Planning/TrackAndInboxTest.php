<?php

namespace Tests\Feature\Planning;

use App\Models\User;
use App\Modules\Planning\Enums\InboxStatus;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\InboxItem;
use App\Modules\Planning\Models\Track;
use App\Modules\Planning\Services\InboxService;
use App\Modules\Planning\Services\TrackService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TrackAndInboxTest extends PlanningTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->onDay('2027-01-13');
        $this->user = $this->planner();
    }

    public function test_cola_cinco_ideias_converte_uma_e_mantem_quatro(): void
    {
        $key = (string) Str::uuid();
        $text = "- Treinar\n2. Ler mais\n\nGuardar dinheiro\r\n• Aprender violão\n  Viajar  ";
        app(InboxService::class)->capture($this->user, $text, $key);
        app(InboxService::class)->capture($this->user, $text, $key);
        $items = InboxItem::query()->orderBy('id')->get();
        expect($items->pluck('body')->all())->toBe(['Treinar', 'Ler mais', 'Guardar dinheiro', 'Aprender violão', 'Viajar']);

        $goal = $this->goal($this->track($this->user), 'Frequência', data: ['inbox_item_id' => $items[0]->id]);
        expect($items[0]->refresh()->status)->toBe(InboxStatus::Converted)->and($items[0]->goal_id)->toBe($goal->id)
            ->and(InboxItem::query()->where('status', InboxStatus::Open)->count())->toBe(4);
    }

    public function test_impede_a_quarta_trilha_ativa_e_libera_espaco_ao_arquivar(): void
    {
        $service = app(TrackService::class);
        $first = $this->track($this->user, 'A');
        $this->track($this->user, 'B');
        $this->track($this->user, 'C');
        expect(fn () => $this->track($this->user, 'D'))->toThrow(ValidationException::class);

        $service->archive($first);
        $this->track($this->user, 'D');
        expect(fn () => $service->activate($first->refresh()))->toThrow(ValidationException::class);
    }

    public function test_reordena_trilhas_vizinhas(): void
    {
        $first = $this->track($this->user, 'A');
        $this->track($this->user, 'B');
        app(TrackService::class)->move($first, 1);

        expect(Track::query()->whereBelongsTo($this->user)->orderBy('slot')->pluck('name')->all())->toBe(['B', 'A']);
    }

    public function test_reenviar_o_cadastro_nao_cria_outra_meta(): void
    {
        $track = $this->track($this->user);
        $key = (string) Str::uuid();
        $this->goal($track, 'Frequência', data: ['client_key' => $key]);
        $this->goal($track, 'Frequência', data: ['client_key' => $key]);

        expect(Goal::query()->count())->toBe(1);
    }

    public function test_recusa_meta_fora_do_ano_do_ciclo(): void
    {
        $this->expectException(ValidationException::class);

        $this->goal($this->track($this->user), 'Frequência', data: ['ends_on' => '2028-01-10']);
    }

    public function test_nao_vincula_ideia_nem_prioridade_de_outra_pessoa(): void
    {
        $other = $this->planner();
        app(InboxService::class)->capture($other, 'Privado', (string) Str::uuid());
        $foreign = $this->goal($this->track($other), 'Frequência');
        $track = $this->track($this->user);
        $this->goal($track, 'Frequência', data: ['inbox_item_id' => InboxItem::query()->value('id')]);

        expect(InboxItem::query()->first()->status)->toBe(InboxStatus::Open)
            ->and(fn () => app(TrackService::class)->setPriority($track, $foreign->id, $this->day('2027-01-13')))->toThrow(ValidationException::class);
    }
}
