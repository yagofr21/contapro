<?php

namespace App\Modules\ImportExport\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dashboard\Http\Requests\ReportRequest;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class TransactionCsvExportController extends Controller
{
    public function __invoke(ReportRequest $request): StreamedResponse|BinaryFileResponse
    {
        $filters = $request->validated();
        $filename = sprintf('transacoes-%s-a-%s-%s.csv', $filters['from'], $filters['to'], $filters['currency']);
        $transactions = $request->user()->transactions()
            ->with([
                'account:id,name,currency',
                'category:id,name',
                'transferCounterpart.account:id,name,currency',
            ])
            ->whereHas('account', fn ($query) => $query->where('currency', $filters['currency']))
            ->whereDate('transaction_date', '>=', $filters['from'])
            ->whereDate('transaction_date', '<=', $filters['to'])
            ->where('type', '!=', TransactionType::TransferIn->value)
            ->orderBy('transaction_date')
            ->orderBy('id');

        if ($request->input('format') === 'xlsx') {
            return $this->excelDownload($transactions->getQuery(), str_replace('.csv', '.xlsx', $filename), $filters['currency']);
        }

        return response()->streamDownload(function () use ($transactions): void {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                return;
            }

            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Data', 'Tipo', 'Descrição', 'Conta', 'Conta destino', 'Categoria', 'Valor', 'Moeda'], ';', '"', '', "\r\n");

            foreach ($transactions->cursor() as $transaction) {
                fputcsv($stream, [
                    $transaction->transaction_date->format('Y-m-d'),
                    $this->typeLabel($transaction),
                    $this->safeCell($transaction->description ?? ''),
                    $this->safeCell($transaction->account->name),
                    $this->safeCell($transaction->transferCounterpart?->account->name ?? ''),
                    $this->safeCell($transaction->category_id !== null ? $transaction->category->name : ''),
                    ($transaction->account->currency->value === 'BRL' ? 'R$' : $transaction->account->currency->value).' '.number_format((float) $transaction->amount, 2, ',', '.'),
                    $transaction->account->currency->value,
                ], ';', '"', '', "\r\n");
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function typeLabel(Transaction $transaction): string
    {
        return match ($transaction->type) {
            TransactionType::Income => 'Receita',
            TransactionType::Expense => 'Despesa',
            TransactionType::TransferOut => 'Transferência',
            TransactionType::TransferIn => 'Transferência recebida',
        };
    }

    private function safeCell(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) === 1 ? "'{$value}" : $value;
    }

    /** @param Builder<Transaction> $transactions */
    private function excelDownload(Builder $transactions, string $filename, string $currency): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'finance-export-');
        if ($path === false) {
            throw new \RuntimeException('Não foi possível criar o relatório.');
        }

        try {
            $zip = new ZipArchive;
            if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Não foi possível abrir o relatório.');
            }
            $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
            $zip->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Lançamentos" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
            $symbol = $currency === 'BRL' ? 'R$' : $currency;
            $zip->addFromString('xl/styles.xml', '<?xml version="1.0"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="&quot;'.$symbol.'&quot; #,##0.00"/></numFmts><fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');

            $sheet = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" state="frozen"/></sheetView></sheetViews><cols><col min="1" max="1" width="14" customWidth="1"/><col min="2" max="6" width="26" customWidth="1"/><col min="7" max="8" width="20" customWidth="1"/></cols><sheetData>';
            $sheet .= $this->excelRow(['Data', 'Tipo', 'Descrição', 'Conta', 'Conta destino', 'Categoria', 'Valor', 'Moeda']);
            foreach ($transactions->cursor() as $transaction) {
                $sheet .= $this->excelRow([
                    $transaction->transaction_date->format('d/m/Y'), $this->typeLabel($transaction),
                    $transaction->description ?? '', $transaction->account->name,
                    $transaction->transferCounterpart?->account->name ?? '', $transaction->category_id !== null ? $transaction->category->name : '',
                    $transaction->amount, $transaction->account->currency->value,
                ], true);
            }
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheet.'</sheetData></worksheet>');
            if (! $zip->close()) {
                throw new \RuntimeException('Não foi possível salvar o relatório.');
            }

            return response()->download($path, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
        } catch (\Throwable $exception) {
            if (is_file($path)) {
                unlink($path);
            }
            throw $exception;
        }
    }

    /** @param list<string> $values */
    private function excelRow(array $values, bool $hasAmount = false): string
    {
        $row = '<row>';
        foreach ($values as $index => $value) {
            if ($hasAmount && $index === 6) {
                $row .= '<c s="1" t="n"><v>'.$value.'</v></c>';
            } else {
                $safe = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value);
                $row .= '<c t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars($safe, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
            }
        }

        return $row.'</row>';
    }
}
