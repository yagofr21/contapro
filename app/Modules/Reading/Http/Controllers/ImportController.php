<?php

namespace App\Modules\Reading\Http\Controllers;

use App\Modules\Reading\Models\AmazonSession;
use App\Modules\Reading\Services\AmazonImporter;
use App\Modules\Reading\Services\ClippingsImporter;
use App\Modules\Reading\Services\ReadFlowImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class ImportController extends ReadingController
{
    /** Abaixo do limite de envio do PHP, para a mensagem de erro ser a do formulário. */
    private const int MAX_KILOBYTES = 18432;

    public function index(Request $request, AmazonImporter $amazon): Response
    {
        $user = $request->user();

        return Inertia::render('Reading/Imports', [
            'preview' => $amazon->pending($user),
            'batches' => AmazonSession::query()->where('user_id', $user->id)->toBase()
                ->selectRaw('batch, count(*) as amount, min(day) as first_day, max(day) as last_day, max(created_at) as imported_at')
                ->groupBy('batch')->orderByDesc('imported_at')->get()
                ->map(fn (object $row): array => [
                    'id' => $row->batch, 'amount' => (int) $row->amount, 'first_day' => substr($row->first_day, 0, 10), 'last_day' => substr($row->last_day, 0, 10),
                ]),
        ]);
    }

    public function clippings(Request $request, ClippingsImporter $importer): RedirectResponse
    {
        $path = $this->upload($request, 'clippings', 'txt');
        $added = $this->attempt('clippings', fn (): int => $importer->import($request->user(), (string) file_get_contents($path)));

        return back()->with('success', match ($added) {
            0 => 'Nenhuma marcação nova neste arquivo.',
            1 => '1 marcação nova importada.',
            default => "$added marcações novas importadas.",
        });
    }

    public function readflow(Request $request, ReadFlowImporter $importer): RedirectResponse
    {
        $path = $this->upload($request, 'readflow', 'zip');
        $added = $this->attempt('readflow', fn (): array => $importer->import($request->user(), $path));

        return back()->with('success', array_sum($added) === 0
            ? 'Tudo deste backup já estava no ContaPro.'
            : "Novidades do ReadFlow: {$added['books']} livros, {$added['highlights']} marcações, {$added['records']} registros de leitura e {$added['covers']} capas.");
    }

    public function amazon(Request $request, AmazonImporter $importer): RedirectResponse
    {
        $request->validate(['zone' => ['required', 'in:UTC,America/Sao_Paulo']], attributes: ['zone' => 'fuso']);
        $path = $this->upload($request, 'amazon', 'csv,zip');
        $this->attempt('amazon', function () use ($importer, $request, $path): bool {
            $importer->preview($request->user(), $path, $request->string('zone')->toString());

            return true;
        });

        return back();
    }

    public function confirmAmazon(Request $request, AmazonImporter $importer): RedirectResponse
    {
        $request->validate(['token' => ['required', 'string', 'max:60']]);
        $added = $importer->confirm($request->user(), $request->string('token')->toString());

        return $added === null
            ? back()->with('error', 'A prévia expirou. Envie o arquivo de novo.')
            : back()->with('success', $added === 1 ? '1 sessão importada.' : "$added sessões importadas.");
    }

    public function discardAmazon(Request $request, AmazonImporter $importer): RedirectResponse
    {
        $importer->discard($request->user());

        return back()->with('success', 'Prévia descartada.');
    }

    public function undoAmazon(Request $request, string $batch): RedirectResponse
    {
        $removed = AmazonSession::query()->where('user_id', $request->user()->id)->where('batch', $batch)->delete();
        abort_if($removed === 0, 404);

        return back()->with('success', $removed === 1 ? '1 sessão removida.' : "$removed sessões removidas.");
    }

    private function upload(Request $request, string $field, string $extensions): string
    {
        $request->validate(
            [$field => ['required', 'file', 'extensions:'.$extensions, 'max:'.self::MAX_KILOBYTES]],
            [$field.'.required' => 'Escolha o arquivo.', $field.'.extensions' => 'Envie um arquivo '.strtoupper(str_replace(',', ' ou ', $extensions)).'.', $field.'.*' => 'O envio falhou. O arquivo pode ter até 18 MB.'],
        );

        return $request->file($field)->getRealPath();
    }

    /**
     * @template T
     *
     * @param  callable(): T  $import
     * @return T
     */
    private function attempt(string $field, callable $import): mixed
    {
        try {
            return $import();
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([$field => $exception->getMessage()]);
        }
    }
}
