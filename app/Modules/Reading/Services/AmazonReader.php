<?php

namespace App\Modules\Reading\Services;

use App\Modules\Reading\Models\AmazonSession;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Illuminate\Support\Str;
use InvalidArgumentException;
use ZipArchive;

/**
 * Lê as sessões de leitura do pacote de dados da Amazon, em CSV ou ZIP.
 *
 * @phpstan-type AmazonRow array{content_id: string, start_ms: int, day: string, duration_ms: int}
 */
class AmazonReader
{
    private const int MAX_EXPANDED_BYTES = 268435456;

    private const int MAX_SESSIONS = 60000;

    private const array ID_COLUMNS = ['contentid', 'asin', 'bookasin', 'contentasin', 'bookid', 'contentidentifier', 'identificadordeconteudo'];

    private const array START_COLUMNS = ['sessionstarttime', 'sessionstarttimestamp', 'starttime', 'starttimestamp', 'starttimeutc', 'starttimemillis', 'starttimestampms', 'starttimems', 'sessionstart', 'sessionstarttimeutc', 'readingstarttime', 'readingsessionstarttime', 'startdatetime', 'sessionstartdatetime', 'sessionstarttimemillis', 'starttimemilliseconds', 'starttimestampmillis', 'starttimeinmillis', 'startdateutc', 'startdatetimeutc', 'starttimestamputc', 'startdate', 'startedat', 'inicio', 'datadeinicio', 'horadeinicio'];

    private const array MILLISECOND_COLUMNS = ['totalreadingmillis', 'totalreadingtimeinmillis', 'totalreadingtimeinmilliseconds', 'totalreadingms', 'readingmillis', 'totalreadingmilliseconds', 'readingdurationms', 'readingdurationmillis', 'readingtimeinmilliseconds', 'readingdurationinmilliseconds', 'durationms', 'durationmillis', 'durationinmilliseconds', 'durationmilliseconds', 'readingtimeinmillis', 'duracaoemmilissegundos'];

    private const array SECOND_COLUMNS = ['readingseconds', 'totalreadingseconds', 'durationseconds', 'durationinseconds', 'readingdurationseconds'];

    private int $budget = self::MAX_EXPANDED_BYTES;

    private int $entries = 0;

    /** @var array<string, AmazonRow> */
    private array $rows = [];

    /** @var list<string> */
    private array $headers = [];

    private int $invalid = 0;

    private int $duplicates = 0;

    private int $files = 0;

    /**
     * @param  string  $sourceZone  fuso das datas que não informam um
     * @param  string  $localZone  fuso em que o dia da leitura é contado
     * @return array{rows: array<string, AmazonRow>, invalid: int, duplicates: int, files: int}
     */
    public function parse(string $path, string $sourceZone, string $localZone): array
    {
        [$this->budget, $this->entries, $this->rows, $this->headers] = [self::MAX_EXPANDED_BYTES, 0, [], []];
        $this->invalid = $this->duplicates = $this->files = 0;
        $this->visit($path, $sourceZone, $localZone, 0);

        if ($this->files === 0) {
            throw new InvalidArgumentException('Nenhuma tabela de sessões compatível. Procure Devices.Kindle.ReadingSessions.zip, com ASIN, início e duração.'
                .($this->headers === [] ? '' : ' Colunas encontradas: '.implode(', ', array_slice($this->headers, 0, 16)).'.'));
        }

        return ['rows' => $this->rows, 'invalid' => $this->invalid, 'duplicates' => $this->duplicates, 'files' => $this->files];
    }

    private function visit(string $path, string $sourceZone, string $localZone, int $depth): void
    {
        if (file_get_contents($path, false, null, 0, 2) !== 'PK') {
            $stream = fopen($path, 'rb');
            if ($stream === false) {
                throw new InvalidArgumentException('Não foi possível abrir o arquivo.');
            }
            $this->csv($stream, $sourceZone, $localZone);

            return;
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new InvalidArgumentException('Arquivo ZIP inválido ou incompleto.');
        }
        try {
            if (($this->entries += $zip->numFiles) > 10000) {
                throw new InvalidArgumentException('Muitos arquivos no pacote. Envie apenas o ZIP de ReadingSessions.');
            }
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $stat = $zip->statIndex($index);
                if ($stat === false) {
                    continue;
                }
                $nested = preg_match('/\.zip$/i', $stat['name']) === 1;
                $relevant = $nested
                    ? $depth < 2 && preg_match('/kindle|reading.?sessions/i', $stat['name']) === 1
                    : preg_match('/\.csv$/i', $stat['name']) === 1;
                if (! $relevant || preg_match('/__MACOSX|ReadingActions/i', $stat['name']) === 1) {
                    continue;
                }
                if (($this->budget -= $stat['size']) < 0) {
                    throw new InvalidArgumentException('O pacote expandido passa de 256 MB. Envie apenas o ZIP de ReadingSessions.');
                }
                $stream = $zip->getStreamIndex($index);
                if ($stream === false) {
                    throw new InvalidArgumentException('Não foi possível abrir um item do ZIP. Envie o CSV de sessões.');
                }
                $nested ? $this->nested($stream, $stat['size'], $sourceZone, $localZone, $depth) : $this->csv($stream, $sourceZone, $localZone);
            }
        } finally {
            $zip->close();
        }
    }

    /** @param resource $stream */
    private function nested($stream, int $size, string $sourceZone, string $localZone, int $depth): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'reading');
        try {
            if (file_put_contents($path, $stream) !== $size) {
                throw new InvalidArgumentException('ZIP interno incompleto.');
            }
            $this->visit($path, $sourceZone, $localZone, $depth + 1);
        } finally {
            fclose($stream);
            @unlink($path);
        }
    }

    /** @param resource $stream */
    private function csv($stream, string $sourceZone, string $localZone): void
    {
        try {
            $line = fgets($stream, 65536);
            if ($line === false) {
                return;
            }
            $line = trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $line));
            $separator = ',';
            foreach (["\t", ';', '|'] as $candidate) {
                if (substr_count($line, $candidate) > substr_count($line, $separator)) {
                    $separator = $candidate;
                }
            }
            $keys = array_map(fn (?string $key): string => (string) preg_replace('/[^a-z0-9]/', '', strtolower(Str::ascii((string) $key))), str_getcsv($line, $separator, '"', ''));
            $id = $this->column($keys, self::ID_COLUMNS);
            $start = $this->column($keys, self::START_COLUMNS);
            $milliseconds = $this->column($keys, self::MILLISECOND_COLUMNS);
            $duration = $milliseconds ?? $this->column($keys, self::SECOND_COLUMNS);
            if ($id === null || $start === null || $duration === null) {
                if ($this->headers === [] || $id !== null) {
                    $this->headers = array_values(array_map(fn (string $key): string => substr($key, 0, 60), $keys));
                }

                return;
            }

            $this->files++;
            $zone = str_ends_with($keys[$start], 'utc') ? 'UTC' : $sourceZone;
            while (($fields = fgetcsv($stream, 1048576, $separator, '"', '')) !== false) {
                if ($fields !== [null]) {
                    $this->row((string) ($fields[$id] ?? ''), (string) ($fields[$start] ?? ''), (string) ($fields[$duration] ?? ''), $milliseconds === null ? 1000 : 1, $zone, $localZone);
                }
            }
        } finally {
            fclose($stream);
        }
    }

    private function row(string $content, string $start, string $duration, int $factor, string $zone, string $localZone): void
    {
        $content = strtoupper(trim($content));
        $duration = trim($duration);
        $moment = $this->moment(trim($start), $zone);
        $amount = preg_match('/^\d{1,10}(\.\d{1,6})?$/D', $duration) === 1 ? (int) round((float) $duration * $factor) : 0;
        if (preg_match('/^[A-Z0-9._:\/+-]{1,160}$/D', $content) !== 1 || $amount < 1 || $amount > 86400000
            || $moment === null || $moment->year < 2007 || $moment->isFuture()) {
            $this->invalid++;

            return;
        }

        $startMs = (int) $moment->getTimestampMs();
        $fingerprint = AmazonSession::fingerprint($content, $startMs, $amount);
        if (isset($this->rows[$fingerprint])) {
            $this->duplicates++;

            return;
        }
        if (count($this->rows) >= self::MAX_SESSIONS) {
            throw new InvalidArgumentException('Limite de 60 mil sessões por arquivo. Divida o CSV.');
        }
        $this->rows[$fingerprint] = ['content_id' => $content, 'start_ms' => $startMs, 'day' => $moment->setTimezone($localZone)->toDateString(), 'duration_ms' => $amount];
    }

    /**
     * @param  array<int, string>  $keys
     * @param  list<string>  $names
     */
    private function column(array $keys, array $names): ?int
    {
        foreach ($names as $name) {
            $index = array_search($name, $keys, true);
            if ($index !== false) {
                return $index;
            }
        }

        return null;
    }

    private function moment(string $text, string $zone): ?CarbonImmutable
    {
        if (preg_match('/^\d{10}(\d{3})?$/D', $text) === 1) {
            return CarbonImmutable::createFromTimestampMs((int) $text * (strlen($text) === 10 ? 1000 : 1), 'UTC');
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2}(\.\d{1,9})?)?( ?(Z|UTC|[+-]\d{2}:?\d{2}))?$/iD', $text) !== 1) {
            return null;
        }
        try {
            $parsed = new DateTimeImmutable($text, new DateTimeZone($zone));

            return DateTimeImmutable::getLastErrors() === false ? CarbonImmutable::instance($parsed) : null;
        } catch (Exception) {
            return null;
        }
    }
}
