<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Actions\CreateTransaction;
use App\Modules\Finance\Http\Requests\QuickTransactionRequest;
use App\Modules\Finance\Http\Requests\TransactionTemplateRequest;
use App\Modules\Finance\Models\TransactionTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TransactionTemplateController extends Controller
{
    public function store(TransactionTemplateRequest $request): RedirectResponse
    {
        TransactionTemplate::query()->create([...$request->validated(), 'user_id' => $request->user()->id]);

        return back()->with('success', 'Atalho cadastrado com sucesso.');
    }

    public function update(TransactionTemplateRequest $request, TransactionTemplate $template): RedirectResponse
    {
        $template->update($request->validated());

        return back()->with('success', 'Atalho atualizado com sucesso.');
    }

    public function destroy(Request $request, TransactionTemplate $template): RedirectResponse
    {
        abort_unless($template->user_id === $request->user()->id, 403);
        $template->delete();

        return back()->with('success', 'Atalho removido com sucesso.');
    }

    public function launch(QuickTransactionRequest $request, TransactionTemplate $template, CreateTransaction $action): RedirectResponse
    {
        $action->handle($request->user(), $request->validated());

        return back()->with('success', 'Lançamento registrado com sucesso.');
    }
}
