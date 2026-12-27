<?php

namespace Tests\Feature\Reading;

use App\Models\User;
use App\Modules\Reading\Models\AmazonSession;
use App\Modules\Reading\Models\Book;
use App\Modules\Reading\Models\Finish;
use App\Modules\Reading\Models\Goal;
use App\Modules\Reading\Models\Highlight;
use App\Modules\Reading\Models\HighlightReview;
use App\Modules\Reading\Models\Session;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReadingScreensTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake();
        $this->travelTo(CarbonImmutable::parse('2027-01-13 12:00', 'America/Sao_Paulo'));
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_exige_login_e_abre_vazio_em_todas_as_telas(): void
    {
        $paths = ['', '/livros', '/historico', '/historico?periodo=semana', '/historico?periodo=ano', '/historico?data=2027-99-99', '/revisao', '/metas', '/importar'];
        foreach ($paths as $path) {
            $this->get('/leitura'.$path)->assertOk();
        }

        auth()->logout();
        foreach ($paths as $path) {
            $this->get('/leitura'.$path)->assertRedirect('/login');
        }
    }

    public function test_separa_a_biblioteca_e_busca_no_titulo_e_nas_marcacoes(): void
    {
        $read = Book::factory()->for($this->user)->create(['title' => 'Memórias Póstumas (Machado de Assis)', 'page' => 50, 'total_pages' => 200]);
        Book::factory()->for($this->user)->create(['title' => 'Ainda fechado']);
        $done = Book::factory()->for($this->user)->create(['title' => 'Terminado']);
        Highlight::factory()->for($done)->create(['user_id' => $this->user->id, 'body' => 'A paciência é uma virtude']);
        $this->post(route('reading.finishes.store', $done->id), ['finished_on' => '2027-01-10'])->assertSessionHasNoErrors();

        $this->get(route('reading.books.index'))->assertInertia(fn (Assert $page) => $page
            ->where('total', 3)->where('shelves.0.count', 1)->where('shelves.1.count', 1)->where('shelves.2.count', 1));
        $this->get(route('reading.books.index', ['estante' => 'em-leitura']))->assertInertia(fn (Assert $page) => $page
            ->has('books', 1)->where('books.0.id', $read->id)->where('books.0.percent', 25));
        $this->get(route('reading.books.index', ['busca' => 'memorias']))->assertInertia(fn (Assert $page) => $page->has('books', 1)->where('books.0.id', $read->id));
        $this->get(route('reading.books.index', ['busca' => 'paciencia']))->assertInertia(fn (Assert $page) => $page->has('books', 1)->where('books.0.id', $done->id));
    }

    public function test_registra_leitura_uma_vez_e_ela_aparece_no_painel_e_na_meta(): void
    {
        $book = Book::factory()->for($this->user)->create(['total_pages' => 300]);
        Goal::query()->create(['user_id' => $this->user->id, 'year' => 2027, 'minutes' => 30, 'books' => 12]);
        $data = ['date' => '2027-01-13', 'minutes' => 45, 'page' => 90, 'client_key' => (string) Str::uuid()];

        $this->post(route('reading.sessions.store', $book->id), ['page' => 301] + $data)->assertSessionHasErrors('page');
        $this->post(route('reading.sessions.store', $book->id), ['date' => '2027-01-14'] + $data)->assertSessionHasErrors('date');
        $this->post(route('reading.sessions.store', $book->id), $data)->assertSessionHasNoErrors();
        $this->post(route('reading.sessions.store', $book->id), $data);
        $this->post(route('reading.sessions.store', $book->id), ['date' => '2027-01-12', 'page' => 40, 'client_key' => (string) Str::uuid()] + $data);

        $this->assertSame(2, Session::query()->count());
        $this->assertSame(90, $book->refresh()->page);
        $this->get(route('reading.today'))->assertInertia(fn (Assert $page) => $page
            ->where('streak', 2)->where('days.6.ms', 45 * 60000)->where('goal.minutes', 30)->where('current.0.percent', 30));
        $this->get(route('reading.goals'))->assertInertia(fn (Assert $page) => $page->where('goal.hits', 2)->where('goal.measured', 2));
        $this->get(route('reading.books.show', $book->id))->assertInertia(fn (Assert $page) => $page->has('sessions', 2)->where('book.ms', 90 * 60000));
    }

    public function test_uma_conclusao_vale_uma_vez_por_ano_e_pode_ser_desfeita(): void
    {
        $book = Book::factory()->for($this->user)->create();
        $this->post(route('reading.finishes.store', $book->id), [])->assertSessionHasErrors('finished_on');
        $this->post(route('reading.finishes.store', $book->id), ['year' => 2026]);
        $this->post(route('reading.finishes.store', $book->id), ['finished_on' => '2026-03-05']);
        $finish = Finish::query()->sole();
        $this->assertSame('2026-03-05', $finish->finished_on);

        $this->put(route('reading.goals.update'), ['year' => 2026, 'minutes' => 20, 'books' => 10])->assertSessionHasNoErrors();
        $this->get(route('reading.goals', ['ano' => 2026]))->assertInertia(fn (Assert $page) => $page->where('goal.finished', 1)->where('goal.books', 10)->has('finishes', 1));
        $this->delete(route('reading.finishes.destroy', $finish->id));
        $this->assertSame(0, Finish::query()->count());
    }

    public function test_revisao_mostra_tres_destaques_por_dia_e_aumenta_os_intervalos(): void
    {
        $book = Book::factory()->for($this->user)->create();
        $cards = Highlight::factory()->count(4)->for($book)->create(['user_id' => $this->user->id]);

        $this->get(route('reading.review'))->assertInertia(fn (Assert $page) => $page->where('card.id', $cards[0]->id)->where('total', 3));
        $this->post(route('reading.review.store', $cards[1]->id), ['rating' => 'good'])->assertSessionHas('error');
        foreach ([0, 1, 2] as $index) {
            $this->post(route('reading.review.store', $cards[$index]->id), ['rating' => 'good', 'reflection' => 'Lembrar'])->assertSessionHas('success');
        }
        $this->get(route('reading.review'))->assertInertia(fn (Assert $page) => $page->where('card', null)->where('done', 3)->where('nextDue', '2027-01-16'));

        $this->travelTo(CarbonImmutable::parse('2027-01-16 09:00', 'America/Sao_Paulo'));
        $this->get(route('reading.review'))->assertInertia(fn (Assert $page) => $page->where('card.id', $cards[0]->id)->where('card.reflection', 'Lembrar'));
        $this->post(route('reading.review.store', $cards[0]->id), ['rating' => 'good']);
        $this->assertSame('2027-01-22', HighlightReview::query()->where('highlight_id', $cards[0]->id)->value('due_on'));
    }

    public function test_guarda_a_capa_em_disco_privado_e_apaga_com_a_conta(): void
    {
        $book = Book::factory()->for($this->user)->create();
        $this->post(route('reading.covers.store', $book->id), ['cover' => UploadedFile::fake()->create('capa.jpg', 10, 'text/plain')])->assertSessionHasErrors('cover');
        $this->post(route('reading.covers.store', $book->id), ['cover' => UploadedFile::fake()->createWithContent('capa.png', (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='))])->assertSessionHasNoErrors();
        $this->get(route('reading.covers.show', $book->id))->assertOk()->assertHeader('Content-Type', 'image/png');
        $path = (string) $book->refresh()->cover_path;
        Storage::assertExists($path);

        $this->delete('/profile', ['password' => 'password'])->assertSessionHasNoErrors();
        Storage::assertMissing($path);
        $this->assertSame(0, Book::query()->count());
    }

    public function test_nao_expoe_nem_altera_a_leitura_de_outra_pessoa(): void
    {
        $other = Book::factory()->create(['title' => 'Livro privado', 'cover_path' => 'reading/covers/9/a.jpg']);
        $highlight = Highlight::factory()->for($other)->create(['user_id' => $other->user_id, 'body' => 'Trecho privado']);
        $session = Session::query()->create(['user_id' => $other->user_id, 'book_id' => $other->id, 'minutes' => 10, 'page' => 5, 'read_at' => now(), 'client_key' => 'a']);
        $finish = Finish::query()->create(['user_id' => $other->user_id, 'book_id' => $other->id, 'year' => 2027]);
        $batch = (string) Str::uuid();
        AmazonSession::query()->create(['user_id' => $other->user_id, 'fingerprint' => str_repeat('a', 64), 'content_id' => 'B0PRIVADO0', 'start_ms' => 1, 'day' => '2027-01-13', 'duration_ms' => 60000, 'batch' => $batch, 'created_at' => now()]);

        foreach (['', '/livros', '/livros?busca=privado', '/historico', '/revisao', '/metas', '/importar'] as $path) {
            $this->get('/leitura'.$path)->assertOk()->assertDontSee('Livro privado')->assertDontSee('Trecho privado')->assertDontSee('B0PRIVADO0')->assertDontSee($batch);
        }
        $requests = [
            ['get', route('reading.books.show', $other->id), []],
            ['patch', route('reading.books.update', $other->id), ['title' => 'X']],
            ['delete', route('reading.books.destroy', $other->id), []],
            ['get', route('reading.covers.show', $other->id), []],
            ['post', route('reading.covers.store', $other->id), []],
            ['post', route('reading.sessions.store', $other->id), []],
            ['delete', route('reading.sessions.destroy', $session->id), []],
            ['post', route('reading.finishes.store', $other->id), ['year' => 2027]],
            ['delete', route('reading.finishes.destroy', $finish->id), []],
            ['delete', route('reading.imports.amazon.undo', $batch), []],
        ];
        foreach ($requests as [$method, $url, $data]) {
            $this->call($method, $url, $data)->assertNotFound();
        }
        $this->post(route('reading.review.store', $highlight->id), ['rating' => 'good'])->assertSessionHas('error');
        $this->assertSame('Livro privado', $other->refresh()->title);
        $this->assertSame([1, 1, 1, 0], [Session::query()->count(), Finish::query()->count(), AmazonSession::query()->count(), HighlightReview::query()->count()]);
    }
}
