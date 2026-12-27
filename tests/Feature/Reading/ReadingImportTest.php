<?php

namespace Tests\Feature\Reading;

use App\Models\User;
use App\Modules\Reading\Enums\HighlightKind;
use App\Modules\Reading\Models\AmazonSession;
use App\Modules\Reading\Models\Book;
use App\Modules\Reading\Models\Finish;
use App\Modules\Reading\Models\Goal;
use App\Modules\Reading\Models\Highlight;
use App\Modules\Reading\Models\HighlightReview;
use App\Modules\Reading\Models\KindleState;
use App\Modules\Reading\Models\Session;
use App\Modules\Reading\Reports\ReadingReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PDO;
use Tests\TestCase;
use ZipArchive;

class ReadingImportTest extends TestCase
{
    use RefreshDatabase;

    private const string CLIPPINGS = "\u{FEFF}Dom Casmurro (Machado de Assis)\r\n- Seu destaque na página 12 | Adicionado: terça-feira, 12 de janeiro de 2027 21:10:00\r\n\r\nOlhos de ressaca\r\n==========\r\nDom Casmurro (Machado de Assis)\r\n- Your Note on page 13 | Added on Tuesday, January 12, 2027 9:15:00 PM\r\n\r\nReler\r\n==========\r\nDom Casmurro (Machado de Assis)\r\n- Seu marcador na página 14 | Adicionado: terça-feira, 12 de janeiro de 2027\r\n\r\n\r\n==========\r\n";

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake();
        $this->travelTo(CarbonImmutable::parse('2027-01-13 12:00', 'America/Sao_Paulo'));
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_importa_marcacoes_em_portugues_e_ingles_sem_duplicar(): void
    {
        $book = Book::factory()->for($this->user)->create(['title' => 'Dom Casmurro']);
        $this->post(route('reading.imports.clippings'), ['clippings' => $this->file('My Clippings.txt', 'nada aqui')])->assertSessionHasErrors('clippings');
        $this->post(route('reading.imports.clippings'), ['clippings' => $this->file('foto.png', self::CLIPPINGS)])->assertSessionHasErrors('clippings');
        $this->post(route('reading.imports.clippings'), ['clippings' => $this->file('My Clippings.txt', self::CLIPPINGS)])->assertSessionHas('success', '2 marcações novas importadas.');
        $this->post(route('reading.imports.clippings'), ['clippings' => $this->file('My Clippings.txt', self::CLIPPINGS)])->assertSessionHas('success', 'Nenhuma marcação nova neste arquivo.');

        $this->assertSame('Dom Casmurro (Machado de Assis)', $book->refresh()->title);
        $this->assertSame([HighlightKind::Highlight, HighlightKind::Note], Highlight::query()->orderBy('id')->pluck('kind')->all());
        $this->assertSame(['2027-01-12'], Highlight::query()->distinct()->pluck('marked_on')->all());
    }

    public function test_traz_o_backup_do_readflow_e_repetir_nao_duplica_nem_desfaz_edicoes(): void
    {
        $this->post(route('reading.imports.readflow'), ['readflow' => $this->backup()])->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Novidades do ReadFlow: 2 livros, 1 marcações, 4 registros de leitura e 1 capas.');

        $book = Book::query()->where('title', 'Duna (Frank Herbert)')->sole();
        $this->assertSame([80, 600], [$book->page, $book->total_pages]);
        $this->assertNotNull($book->cover_path);
        $this->assertSame('O medo mata a mente', Highlight::query()->sole()->body);
        $this->assertSame('2027-01-20', HighlightReview::query()->sole()->due_on);
        $this->assertSame([25, 12], [Goal::query()->sole()->minutes, Goal::query()->sole()->books]);
        // 01:30 em UTC ainda é o dia anterior em São Paulo.
        $this->assertSame('2027-01-11 22:30', Session::query()->sole()->read_at->setTimezone('America/Sao_Paulo')->format('Y-m-d H:i'));
        $this->assertTrue(Finish::query()->sole()->estimated);

        $this->delete(route('reading.finishes.destroy', Finish::query()->sole()->id));
        $this->put(route('reading.goals.update'), ['year' => 2027, 'minutes' => 40, 'books' => 20]);
        $this->post(route('reading.imports.readflow'), ['readflow' => $this->backup()])->assertSessionHas('success', 'Tudo deste backup já estava no ContaPro.');

        $this->assertSame([2, 1, 1, 2, 1, 0], [Book::query()->count(), Highlight::query()->count(), Session::query()->count(), KindleState::query()->count(), AmazonSession::query()->count(), Finish::query()->count()]);
        $this->assertSame(40, Goal::query()->sole()->minutes);
    }

    public function test_recusa_backup_invalido_sem_gravar_nada(): void
    {
        $this->post(route('reading.imports.readflow'), ['readflow' => $this->file('ReadFlow-atual.zip', 'PK quebrado')])->assertSessionHasErrors('readflow');
        $this->post(route('reading.imports.readflow'), ['readflow' => $this->zip(['outro.txt' => 'oi'])])->assertSessionHasErrors('readflow');
        $this->post(route('reading.imports.readflow'), ['readflow' => $this->zip(['database/database.sqlite' => 'não é um banco'])])->assertSessionHasErrors('readflow');
        $this->post(route('reading.imports.readflow'), ['readflow' => $this->backup(minutes: 99999)])->assertSessionHasErrors('readflow');

        $this->assertSame(0, Book::query()->count());
    }

    public function test_previa_da_amazon_so_grava_depois_de_confirmar_e_pode_ser_desfeita(): void
    {
        $csv = "contentID,startTime,totalReadingMillis\nB000000001,2027-01-12T01:30:00Z,1800000\nB000000001,2027-01-12T01:30:00Z,1800000\nB000000001,ontem,1000\n";
        $this->post(route('reading.imports.amazon'), ['amazon' => $this->file('x.csv', "a,b\n1,2\n"), 'zone' => 'UTC'])->assertSessionHasErrors('amazon');
        $this->post(route('reading.imports.amazon'), ['amazon' => $this->zip(['Devices.Kindle.ReadingSessions.csv' => $csv]), 'zone' => 'UTC'])->assertSessionHasNoErrors();
        $this->assertSame(0, AmazonSession::query()->count());

        $preview = [];
        $this->get(route('reading.imports'))->assertInertia(function (Assert $page) use (&$preview): void {
            $page->where('preview.count', 1)->where('preview.duplicates', 1)->where('preview.invalid', 1)->where('preview.first', '2027-01-11');
            $preview = $page->toArray()['props']['preview'];
        });
        $this->post(route('reading.imports.amazon.confirm'), ['token' => 'outro'])->assertSessionHas('error');
        $this->post(route('reading.imports.amazon.confirm'), ['token' => $preview['token']])->assertSessionHas('success', '1 sessão importada.');

        $batch = AmazonSession::query()->sole()->batch;
        $this->delete(route('reading.imports.amazon.undo', $batch))->assertSessionHas('success', '1 sessão removida.');
        $this->assertSame(0, AmazonSession::query()->count());
    }

    public function test_nao_soma_duas_fontes_da_mesma_leitura(): void
    {
        $book = Book::factory()->for($this->user)->create();
        $minute = 60000;
        $state = fn (string $at, int $minutes): KindleState => KindleState::query()->create([
            'user_id' => $this->user->id, 'book_id' => $book->id, 'kindle_id' => 'B000000001', 'position' => 1,
            'duration_ms' => $minutes * $minute, 'captured_at' => CarbonImmutable::parse($at, 'America/Sao_Paulo'),
        ]);
        $state('2027-01-05 08:00', 10);
        $state('2027-01-05 22:00', 30);
        $state('2027-01-07 22:00', 45);
        Session::query()->create(['user_id' => $this->user->id, 'book_id' => $book->id, 'minutes' => 15, 'page' => 5, 'read_at' => CarbonImmutable::parse('2027-01-05 21:00', 'America/Sao_Paulo'), 'client_key' => 'a']);

        $report = fn () => app(ReadingReport::class)->forPeriod($this->user, '2027-01-04', '2027-01-10');
        $this->assertSame([20 * $minute, 15 * $minute], [$report()->totalMs(), $report()->undatedMs]);

        // Com sessões da Amazon na semana, o contador do aparelho deixa de contar para o livro.
        AmazonSession::query()->create(['user_id' => $this->user->id, 'fingerprint' => str_repeat('a', 64), 'content_id' => 'B000000001', 'start_ms' => 1, 'day' => '2027-01-06', 'duration_ms' => 50 * $minute, 'batch' => fake()->uuid(), 'created_at' => now()]);
        $this->assertSame([65 * $minute, 0], [$report()->totalMs(), $report()->undatedMs]);
        $this->assertSame(50 * $minute, $report()->dayMs('2027-01-06'));
    }

    private function file(string $name, string $contents): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $contents);
    }

    /** @param array<string, string> $files */
    private function zip(array $files): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'teste');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        foreach ($files as $name => $contents) {
            $zip->addFromString($name, $contents);
        }
        $zip->close();
        $contents = (string) file_get_contents($path);
        unlink($path);

        return $this->file('ReadFlow-atual.zip', $contents);
    }

    /** Backup com o mesmo esquema gerado pelo ReadFlow. */
    private function backup(int $minutes = 40): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'teste');
        $database = new PDO('sqlite:'.$path);
        $fingerprint = str_repeat('b', 64);
        $database->exec("
            create table books (id integer primary key, title text, page integer, total integer);
            create table clips (id integer primary key, book_id integer, fingerprint text, kind text, metadata text, body text);
            create table readings (id integer primary key, book_id integer, minutes integer, page integer, created_at text);
            create table kindle_states (id integer primary key, book_id integer, kindle_id text, position integer, furthest integer, last_ms integer, duration_ms integer, words integer, screen integer, screens integer, captured_at text);
            create table amazon_sessions (id integer primary key, fingerprint text, content_id text, start_ms integer, day text, duration_ms integer, batch text, created_at text);
            create table reading_goals (year integer primary key, minutes integer, books integer);
            create table finished_books (id integer primary key, book_id integer, year integer, finished_on text, estimated integer);
            create table clip_reviews (clip_id integer primary key, reviewed text, due text, interval_days integer, question text, reflection text);
            insert into books values (7, 'Duna (Frank Herbert)', 80, 600), (8, 'Outro livro', 0, null);
            insert into clips values (3, 7, '$fingerprint', 'Destaque', '- Seu destaque | Adicionado: 5 de janeiro de 2027', 'O medo mata a mente');
            insert into readings values (1, 7, $minutes, 80, '2027-01-12 01:30:00');
            insert into kindle_states values (1, 7, 'B000000001', 10, 10, 1800000000000, 60000, 100, 2, 50, '2027-01-10 10:00:00'), (2, 7, 'B000000001', 20, 20, 1800000100000, 120000, 200, 50, 50, '2027-01-11 10:00:00');
            insert into amazon_sessions values (1, 'x', 'B000000001', 1799990000000, '2027-01-10', 60000, '1b4e28ba-2fa1-11d2-883f-0016d3cca427', '2027-01-11 10:00:00');
            insert into reading_goals values (2027, 25, 12);
            insert into finished_books values (1, 7, 2027, '2027-01-11', 1);
            insert into clip_reviews values (3, '2027-01-13', '2027-01-20', 7, 'Por quê?', null);
        ");
        unset($database);
        $contents = (string) file_get_contents($path);
        unlink($path);

        return $this->zip([
            'database/database.sqlite' => $contents,
            'storage/app/private/covers/B000000001.jpg' => (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='),
        ]);
    }
}
