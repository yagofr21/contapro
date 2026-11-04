<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\ImportExport\Models\ImportBatch;
use App\Modules\Investment\Models\Asset;
use App\Modules\Investment\Models\Broker;
use App\Modules\Investment\Models\Portfolio;
use App\Modules\MarketData\Jobs\SyncQuote;
use App\Modules\MarketData\Jobs\SyncQuoteHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class FinancialOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_retired_entries_are_unavailable_by_default(): void
    {
        $this->assertFalse(config('investment.operations_enabled', true));
        $user = User::factory()->create();
        Portfolio::factory()->for($user)->create();
        Asset::factory()->create();
        Broker::factory()->for($user)->create();
        $this->actingAs($user);
        foreach (['/portfolios', '/assets', '/brokers', '/portfolios/1/operations.csv', '/portfolios/1/operations/create', '/investment-transactions/1/edit'] as $url) {
            $this->get($url)->assertNotFound();
        }
        foreach (['/assets/1/refresh', '/portfolios/1/operations', '/portfolios', '/assets', '/brokers'] as $url) {
            $this->post($url)->assertNotFound();
        }
        $this->patch('/assets/1/auto-update')->assertNotFound();
        foreach (['/portfolios/1', '/brokers/1', '/investment-transactions/1'] as $url) {
            $this->patch($url)->assertNotFound();
        }
        $this->delete('/portfolios/1')->assertNotFound();
        $this->delete('/investment-transactions/1')->assertNotFound();
        $this->assertDatabaseCount('portfolios', 1);
        $this->assertDatabaseCount('assets', 1);
        $this->assertDatabaseCount('brokers', 1);
        $this->get('/imports/template/investment')->assertNotFound();
        $this->post('/imports', ['kind' => 'investment'])->assertSessionHasErrors('kind');
        $this->artisan('market-data:sync')->assertFailed();
    }

    public function test_old_jobs_finish_without_external_calls(): void
    {
        Http::preventStrayRequests();
        foreach ([new SyncQuote(123), new SyncQuoteHistory(123)] as $job) {
            $this->assertSame([], $job->middleware());
            app()->call([$job, 'handle']);
        }
        Http::assertNothingSent();
    }

    public function test_investment_import_history_is_preserved_but_not_operational(): void
    {
        $user = User::factory()->create();
        $batch = ImportBatch::query()->create([
            'public_id' => (string) Str::uuid(), 'user_id' => $user->id,
            'kind' => 'investment', 'status' => 'previewed', 'original_filename' => 'old.csv',
            'file_sha256' => str_repeat('a', 64), 'summary' => [],
        ]);
        $this->actingAs($user)->get(route('imports.show', $batch))->assertForbidden();
        $this->post(route('imports.confirm', $batch), ['skip_invalid' => true])->assertForbidden();
        $this->delete(route('imports.destroy', $batch))->assertForbidden();
        $this->assertDatabaseHas('import_batches', ['id' => $batch->id, 'status' => 'previewed']);
        $this->get('/imports')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->has('history', 0)->missing('portfolios'));
    }
}
