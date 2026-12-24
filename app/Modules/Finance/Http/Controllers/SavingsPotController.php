<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Enums\Currency;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Finance\Actions\AdjustSavingsBalances;
use App\Modules\Finance\Enums\CategoryType;
use App\Modules\Finance\Enums\FinancialAccountType;
use App\Modules\Finance\Http\Requests\SavingsBalancesRequest;
use App\Modules\Finance\Http\Requests\SavingsPotRequest;
use App\Modules\Finance\Models\SavingsPot;
use App\Modules\Finance\Queries\AccountSummaryQuery;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SavingsPotController extends Controller
{
    public function index(Request $request, AccountSummaryQuery $query): Response
    {
        $today = $this->today($request->user())->toDateString();
        $accounts = $query->forUser($request->user(), $today)
            ->where('is_archived', false)
            ->where('currency', Currency::BRL->value)
            ->where('type', '!=', FinancialAccountType::CreditCard->value)
            ->keyBy('id');

        return Inertia::render('SavingsPots/Index', [
            'pots' => SavingsPot::query()
                ->whereBelongsTo($request->user())
                ->whereIn('account_id', $accounts->keys())
                ->get()
                ->map(fn (SavingsPot $pot): array => [
                    ...$pot->only(['id', 'account_id', 'category_id', 'cdi_percentage', 'tax_rate', 'is_automatic']),
                    'accrued_through' => $pot->accrued_through->toDateString(),
                    'name' => $accounts[$pot->account_id]['name'],
                    'balance' => $accounts[$pot->account_id]['balance'],
                ])
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values(),
            'accounts' => $accounts->map(fn (array $account): array => [
                'id' => $account['id'],
                'name' => $account['name'],
            ])->values(),
            'categories' => $request->user()->categories()
                ->where('type', CategoryType::Income->value)
                ->orderBy('name')
                ->get(['id', 'name']),
            'today' => $today,
        ]);
    }

    public function store(SavingsPotRequest $request): RedirectResponse
    {
        SavingsPot::query()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
            'accrued_through' => $this->today($request->user())->subDay()->toDateString(),
        ]);

        return back()->with('success', 'Caixinha configurada com sucesso.');
    }

    public function update(SavingsPotRequest $request, SavingsPot $savingsPot): RedirectResponse
    {
        $data = $request->validated();
        $restarts = ($request->boolean('is_automatic') && ! $savingsPot->is_automatic)
            || (int) $data['account_id'] !== $savingsPot->account_id;
        if ($restarts) {
            $data['accrued_through'] = $this->today($request->user())->subDay()->toDateString();
        }
        $savingsPot->update($data);

        return back()->with('success', 'Caixinha atualizada com sucesso.');
    }

    public function destroy(Request $request, SavingsPot $savingsPot): RedirectResponse
    {
        abort_unless($savingsPot->user_id === $request->user()->id, 403);
        $savingsPot->delete();

        return back()->with('success', 'Configuração da caixinha removida com sucesso.');
    }

    public function adjust(SavingsBalancesRequest $request, AdjustSavingsBalances $action): RedirectResponse
    {
        $created = $action->handle($request->user(), $request->validated('balances'), $this->today($request->user()));

        return back()->with('success', match ($created) {
            0 => 'Os saldos já estavam corretos.',
            1 => 'Saldo atualizado com 1 lançamento.',
            default => "Saldos atualizados com {$created} lançamentos.",
        });
    }

    private function today(User $user): CarbonImmutable
    {
        return CarbonImmutable::now($user->timezone ?? config('app.timezone'))->startOfDay();
    }
}
