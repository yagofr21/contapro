<?php

namespace Tests\Feature\ImportExport;

use App\Models\User;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class TransactionCsvExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_excel_export_keeps_amounts_numeric_with_currency_formatting(): void
    {
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create(['currency' => 'BRL', 'name' => 'Minha conta']);
        Transaction::factory()->for($user)->for($account, 'account')->create([
            'type' => 'income', 'amount' => '1234.56', 'description' => '=SUM(1,2)', 'transaction_date' => '2026-12-01',
        ]);
        Transaction::factory()->create(['description' => 'Privado de outro usuário', 'transaction_date' => '2026-12-01']);

        $response = $this->actingAs($user)->get(route('reports.transactions.export', [
            'from' => '2026-12-01', 'to' => '2026-12-31', 'currency' => 'BRL', 'format' => 'xlsx',
        ]));

        $response->assertOk()->assertDownload('transacoes-2026-12-01-a-2026-12-31-BRL.xlsx');
        $this->assertInstanceOf(BinaryFileResponse::class, $response->baseResponse);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('<v>1234.5600</v>', $sheet);
        $this->assertStringContainsString('=SUM(1,2)', $sheet);
        $this->assertStringNotContainsString('<f>', $sheet);
        $this->assertStringNotContainsString('Privado de outro usuário', $sheet);
        $this->assertStringContainsString('R$', $zip->getFromName('xl/styles.xml'));
        $zip->close();
        unlink($response->baseResponse->getFile()->getPathname());
    }

    public function test_csv_export_is_filtered_ordered_and_safe_for_spreadsheets(): void
    {
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create(['name' => 'Conta principal', 'currency' => 'BRL']);
        Transaction::factory()->for($user)->for($account, 'account')->create([
            'type' => TransactionType::Income,
            'amount' => '100.5000',
            'description' => '=FORMULA()',
            'transaction_date' => '2026-01-01',
        ]);
        $transferId = fake()->uuid();
        $destination = FinancialAccount::factory()->for($user)->create(['name' => 'Reserva', 'currency' => 'BRL']);
        Transaction::factory()->for($user)->for($destination, 'account')->create([
            'type' => TransactionType::TransferIn,
            'transfer_id' => $transferId,
            'amount' => '50',
            'description' => 'Entrada duplicada',
            'transaction_date' => '2026-01-02',
        ]);
        Transaction::factory()->for($user)->for($account, 'account')->create([
            'type' => TransactionType::TransferOut,
            'transfer_id' => $transferId,
            'amount' => '50',
            'description' => 'Transferencia unica',
            'transaction_date' => '2026-01-02',
        ]);
        $other = User::factory()->create();
        Transaction::factory()->for($other)->create([
            'description' => 'Registro de terceiro',
            'transaction_date' => '2026-01-01',
        ]);

        $response = $this->actingAs($user)->get(route('reports.transactions.export', [
            'from' => '2026-01-01',
            'to' => '2026-01-31',
            'currency' => 'BRL',
        ]));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertDownload('transacoes-2026-01-01-a-2026-01-31-BRL.csv');
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFData;Tipo;Descrição;Conta;\"Conta destino\";Categoria;Valor;Moeda\r\n", $csv);
        $this->assertStringContainsString("2026-01-01;Receita;'=FORMULA();\"Conta principal\";;;\"R$ 100,50\";BRL", $csv);
        $this->assertStringContainsString('Transferencia unica', $csv);
        $this->assertStringContainsString('Reserva', $csv);
        $this->assertStringNotContainsString('Entrada duplicada', $csv);
        $this->assertStringNotContainsString('Registro de terceiro', $csv);
    }
}
