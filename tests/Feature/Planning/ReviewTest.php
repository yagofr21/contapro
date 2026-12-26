<?php

namespace Tests\Feature\Planning;

use App\Models\User;
use App\Modules\Planning\Enums\GoalStatus;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\Preference;
use App\Modules\Planning\Models\Review;
use App\Modules\Planning\Models\Track;
use App\Modules\Planning\Progress\Week;
use App\Modules\Planning\Services\GoalService;
use App\Modules\Planning\Services\RecordService;
use App\Modules\Planning\Services\ReviewService;
use App\Modules\Planning\Services\TrackService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReviewTest extends PlanningTestCase
{
    private User $user;

    private Track $track;

    private Goal $goal;

    private ReviewService $reviews;

    private RecordService $records;

    protected function setUp(): void
    {
        parent::setUp();

        $this->onDay('2027-01-13');
        $this->user = $this->planner();
        $this->track = $this->track($this->user);
        $this->goal = $this->flexibleGoal($this->track);
        $this->reviews = app(ReviewService::class);
        $this->records = app(RecordService::class);
    }

    public function test_salva_rascunho_mas_so_fecha_a_partir_de_domingo(): void
    {
        $this->expectException(ValidationException::class);

        $review = $this->reviews->saveDraft($this->user, $this->week(), ['worked' => 'Treinar cedo'], []);
        expect($review->answers['worked'])->toBe('Treinar cedo')->and($review->isClosed())->toBeFalse();

        $this->reviews->close($this->user, $this->week(), [], []);
    }

    public function test_preserva_a_revisao_fechada_e_sinaliza_correcao_posterior(): void
    {
        $this->records->complete($this->goal, $this->day('2027-01-11'));
        $this->onDay('2027-01-17', '20:00');
        $review = $this->reviews->close($this->user, $this->week(), [], []);
        $this->onDay('2027-01-18');
        expect($this->reviews->corrections($review, $this->user))->toBe([]);

        $this->records->complete($this->goal, $this->day('2027-01-12'));
        $corrections = $this->reviews->corrections($review, $this->user);

        expect($this->primaryValue($review))->toBe('1')
            ->and($corrections[$this->goal->primaryKpi()->id]['now']->value)->toBe('2');
    }

    public function test_a_passagem_do_domingo_nao_vira_correcao_em_meta_de_faixa(): void
    {
        $goal = $this->goal($this->track, 'Manutenção', ['range_min' => '20.0000', 'range_max' => '40.0000'], ['priority' => false]);
        $this->records->measure($goal->primaryKpi(), $this->day('2027-01-12'), '30', (string) Str::uuid());
        $this->onDay('2027-01-17', '20:00');
        $review = $this->reviews->close($this->user, $this->week(), [], []);
        $this->onDay('2027-01-19');

        expect($this->reviews->corrections($review, $this->user))->toBe([]);
    }

    public function test_aplica_o_ajuste_so_na_semana_seguinte_e_uma_unica_vez(): void
    {
        $this->onDay('2027-01-17', '20:00');
        $decisions = [$this->goal->id => ['decision' => 'adjust', 'times_per_week' => 3]];
        $this->reviews->close($this->user, $this->week(), [], $decisions);
        $this->reviews->close($this->user, $this->week(), [], [$this->goal->id => ['decision' => 'adjust', 'times_per_week' => 6]]);
        $this->onDay('2027-01-18');

        expect($this->measured($this->goal, '2027-01-11')->target)->toBe('4')->and($this->measured($this->goal)->target)->toBe('3');
    }

    public function test_pausa_e_troca_de_prioridade_preservam_o_historico(): void
    {
        $other = $this->goal($this->track, 'Frequência', data: ['title' => 'Nova', 'priority' => false]);
        $this->records->complete($this->goal, $this->day('2027-01-11'));
        $this->onDay('2027-01-17', '20:00');
        $this->reviews->close($this->user, $this->week(), [], [$this->goal->id => ['decision' => 'replace', 'replacement' => $other->id]]);
        $track = $this->track->fresh('priorities');

        expect($track->priorityGoalIdOn($this->day('2027-01-17')))->toBe($this->goal->id)
            ->and($track->priorityGoalIdOn($this->day('2027-01-18')))->toBe($other->id)
            ->and($this->measured($this->goal)->value)->toBe('1');
    }

    public function test_impede_reescrever_a_agenda_de_uma_semana_ja_revisada(): void
    {
        $this->expectException(ValidationException::class);

        $this->onDay('2027-01-17', '20:00');
        $this->reviews->close($this->user, $this->week(), [], []);

        app(GoalService::class)->setPaused($this->reload($this->goal), true, $this->day('2027-01-15'));
    }

    public function test_lembra_no_horario_escolhido_e_para_depois_do_fechamento(): void
    {
        $this->onDay('2027-01-17', '18:59');
        expect($this->reviews->due($this->user)?->start->toDateString())->not->toBe('2027-01-11');
        $this->onDay('2027-01-17', '19:00');
        expect($this->reviews->due($this->user)?->start->toDateString())->toBe('2027-01-11');

        Preference::for($this->user)->update(['review_day' => 'monday', 'review_time' => '08:00']);
        expect($this->reviews->due($this->user))->toBeNull();
        $this->onDay('2027-01-18', '08:00');
        expect($this->reviews->due($this->user)?->start->toDateString())->toBe('2027-01-11');

        $this->reviews->close($this->user, $this->week(), [], []);
        expect($this->reviews->due($this->user))->toBeNull();
    }

    public function test_na_virada_do_ano_a_semana_inclui_os_dois_ciclos_e_o_novo_aceita_tres_trilhas(): void
    {
        $this->onDay('2028-01-01');
        foreach (['A', 'B', 'C'] as $name) {
            $this->track($this->user, $name, 2028);
        }
        $new = $this->goal(Track::query()->whereBelongsTo($this->user)->where('name', 'A')->first(), 'Frequência', data: ['starts_on' => '2028-01-01', 'ends_on' => '2028-12-31']);
        $this->records->complete($this->goal, $this->day('2027-12-30'));
        $this->records->complete($new, $this->day('2028-01-01'));
        $summary = collect($this->reviews->summary($this->user, new Week($this->day('2028-01-01'), $this->user->today())))->keyBy('goal_id');

        expect($summary)->toHaveCount(2)
            ->and($summary[$this->goal->id]['kpis'][0]['result']['value'])->toBe('1')
            ->and($summary[$new->id]['kpis'][0]['result'])->toMatchArray(['value' => '1', 'target' => '2']);
    }

    public function test_leva_as_trilhas_do_ano_anterior_sem_tocar_no_historico(): void
    {
        $service = app(TrackService::class);
        expect($service->copyFromPreviousYear($this->user, 2028))->toBe(1)
            ->and($service->copyFromPreviousYear($this->user, 2028))->toBe(0)
            ->and($this->track->fresh()->isActive())->toBeTrue();
    }

    public function test_meta_em_manutencao_sai_da_prioridade_e_continua_gerando_acoes(): void
    {
        app(GoalService::class)->setStatus($this->goal, GoalStatus::Maintenance, $this->day('2027-01-13'));

        expect($this->track->fresh('priorities')->priorityGoalIdOn($this->day('2027-01-13')))->toBeNull()
            ->and($this->measured($this->goal)->target)->toBe('4');
    }

    private function week(): Week
    {
        return new Week($this->day('2027-01-11'), $this->user->today());
    }

    private function primaryValue(Review $review): string
    {
        return $review->refresh()->snapshot[0]['kpis'][0]['result']['value'];
    }
}
