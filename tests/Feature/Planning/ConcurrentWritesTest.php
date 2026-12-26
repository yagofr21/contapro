<?php

namespace Tests\Feature\Planning;

use App\Models\User;
use App\Modules\Planning\Enums\GoalStatus;
use App\Modules\Planning\Models\Measurement;
use App\Modules\Planning\Models\Occurrence;
use App\Modules\Planning\Models\Track;
use App\Modules\Planning\Services\GoalService;
use App\Modules\Planning\Services\RecordService;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Exige PostgreSQL ou MySQL e processos reais; no SQLite em memória cada conexão veria um banco diferente.
 */
class ConcurrentWritesTest extends PlanningTestCase
{
    /**
     * Os outros processos só enxergam dados confirmados.
     *
     * @var list<string>
     */
    protected array $connectionsToTransact = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'sqlite' || ! function_exists('pcntl_fork')) {
            $this->markTestSkipped('Requer PostgreSQL ou MySQL e pcntl.');
        }

        $this->beforeApplicationDestroyed(fn () => User::query()->delete());
        $this->onDay('2027-01-13');
    }

    public function test_ativacoes_simultaneas_nunca_passam_de_tres_trilhas(): void
    {
        $user = $this->planner();
        $this->track($user, 'A');
        $this->track($user, 'B');

        $created = $this->race(4, fn (int $index) => $this->track($user, 'Nova '.$index));

        $this->assertSame(1, $created);
        $this->assertSame(3, Track::query()->whereNotNull('slot')->count());
    }

    public function test_envios_simultaneos_do_mesmo_registro_contam_uma_vez(): void
    {
        $track = $this->track($this->planner());
        $habit = $this->flexibleGoal($track);
        $savings = $this->goal($track, 'Acumulação', ['target' => '1000.0000'], ['priority' => false]);
        $key = (string) Str::uuid();

        $this->race(4, function () use ($habit, $savings, $key): void {
            app(RecordService::class)->complete($this->reload($habit), $this->day('2027-01-13'));
            app(RecordService::class)->measure($this->reload($savings)->primaryKpi()->load('goal.user'), $this->day('2027-01-13'), '100', $key);
        });

        $this->assertSame([1, 1], [Occurrence::query()->count(), Measurement::query()->count()]);
    }

    public function test_pessoas_diferentes_gravam_ao_mesmo_tempo_sem_erro(): void
    {
        $users = array_map(fn (): User => $this->planner(), range(1, 6));

        $finished = $this->race(6, function (int $index) use ($users): void {
            foreach (['Finanças', 'Saúde', 'Vida'] as $name) {
                $goal = $this->flexibleGoal($this->track($users[$index], $name));
                app(RecordService::class)->complete($this->reload($goal), $this->day('2027-01-13'));
                app(GoalService::class)->setStatus($this->reload($goal), GoalStatus::Maintenance, $this->day('2027-01-13'));
            }
        });

        $this->assertSame([6, 18, 18], [$finished, Track::query()->whereNotNull('slot')->count(), Occurrence::query()->count()]);
    }

    /**
     * Executa a mesma função em processos reais, cada um com a própria conexão.
     *
     * @return int quantidade de processos que terminaram sem erro de validação
     */
    private function race(int $workers, Closure $work): int
    {
        DB::disconnect();
        $startAt = microtime(true) + 0.3;
        $children = [];

        for ($index = 0; $index < $workers; $index++) {
            $pid = pcntl_fork();
            if ($pid === 0) {
                $code = 2;
                try {
                    DB::reconnect();
                    DB::select('select 1');
                    time_sleep_until($startAt);
                    $work($index);
                    $code = 10;
                } catch (ValidationException) {
                    $code = 11;
                } catch (Throwable $exception) {
                    fwrite(STDERR, $exception->getMessage().PHP_EOL);
                }
                // Sai sem disparar os encerramentos do PHPUnit herdados do processo pai.
                pcntl_exec('/bin/sh', ['-c', 'exit '.$code]);
            }
            $children[] = $pid;
        }

        $codes = array_map(function (int $pid): int {
            pcntl_waitpid($pid, $status);

            return (int) pcntl_wexitstatus($status);
        }, $children);
        DB::reconnect();
        $this->assertSame([], array_diff($codes, [10, 11]));

        return count(array_keys($codes, 10, true));
    }
}
