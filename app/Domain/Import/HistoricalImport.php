<?php

namespace App\Domain\Import;

use App\Domain\Registration\FolioGenerator;
use App\Domain\Registration\RegistrationService;
use App\Enums\ConsentType;
use App\Enums\TicketSource;
use App\Models\ConsentLog;
use App\Models\Event;
use App\Models\Person;
use App\Models\Ticket;
use App\Support\Phone;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Importa el archivo de registros únicos de los tributos 2025.
 * No pasa por RegistrationService: conserva la fecha original y, en lugar de un aviso de privacidad
 * que la persona no aceptó en este sistema, deja constancia de que es un registro histórico.
 */
final class HistoricalImport
{
    private const HEADERS = ['ID', 'Nombre completo', 'Número de celular', 'Correo', 'Usuario de red social', 'Fecha de registro', 'Origen', 'Veces registrado'];

    /** Origen escrito como sea → valor canónico. El vacío se acepta: la persona entra sin boleto. */
    private const ORIGINS = ['csv' => 'CSV', 'excel' => 'Excel', 'ambos' => 'Ambos', '' => ''];

    private const DATE_FORMATS = [
        '!j/n/Y G:i:s', '!j/n/Y G:i', '!j/n/Y g:i:s A', '!j/n/Y g:i A',
        '!Y-m-d H:i:s', '!Y-m-d H:i', '!j/n/Y', '!Y-m-d',
    ];

    private const MAX_TEXT = 255;

    public function analyze(string $path): ImportReport
    {
        [$handle, $delimiter] = self::open($path);

        try {
            $headers = fgetcsv($handle, null, $delimiter, '"', '');
            $headers = array_map(fn ($h) => trim((string) $h), $headers === false ? [] : $headers);
            $missing = array_values(array_diff(self::HEADERS, $headers));

            if ($missing) {
                throw new InvalidArgumentException('Al archivo le faltan estas columnas: '.implode(', ', $missing).'. Guárdalo desde Excel como "CSV UTF-8 (delimitado por comas)".');
            }

            $report = new ImportReport;
            $n = 0;

            while (($cells = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
                $n++;

                if ($cells === [null]) {
                    continue; // Línea en blanco: cuenta para el número de fila, pero no se reporta.
                }

                $cells = array_pad(array_slice($cells, 0, count($headers)), count($headers), '');
                $row = array_combine($headers, array_map(fn ($c) => trim((string) $c), $cells));
                $this->analyzeRow($report, $n, $row);
            }
        } finally {
            fclose($handle);
        }

        $report->accepted = count($report->rows);

        return $report;
    }

    /** @param array<string, string> $row */
    private function analyzeRow(ImportReport $report, int $n, array $row): void
    {
        $reject = function (string $reason) use ($report, $n): void {
            $report->rejected[] = ['row' => $n, 'reason' => $reason];
        };

        $phone = Phone::normalize($row['Número de celular']);
        if ($phone === null) {
            $reject('Celular inválido');

            return;
        }

        $name = preg_replace('/\s+/u', ' ', $row['Nombre completo']);
        if ($name === '') {
            $reject('Nombre vacío');

            return;
        }
        if (mb_strlen($name) > self::MAX_TEXT) {
            $reject('Nombre demasiado largo');

            return;
        }

        $rawDate = $row['Fecha de registro'];
        $date = self::date($rawDate);
        if ($date === null) {
            $reject($rawDate === ''
                ? 'Fecha de registro vacía'
                : 'Fecha de registro no reconocida ("'.mb_substr($rawDate, 0, 30).'"). Usa dd/mm/aaaa hh:mm');

            return;
        }

        $rawOrigin = $row['Origen'];
        $origin = self::ORIGINS[mb_strtolower($rawOrigin)] ?? null;
        if ($origin === null) {
            $reject('Origen desconocido ("'.mb_substr($rawOrigin, 0, 30).'"). Debe ser CSV, Excel o Ambos');

            return;
        }

        $email = RegistrationService::normalizeEmail($row['Correo']);

        $report->origins[$origin]++;
        $report->rows[] = [
            'row' => $n,
            'phone' => $phone,
            'full_name' => $name,
            'email' => $email !== null && mb_strlen($email) <= self::MAX_TEXT ? $email : null,
            'social' => self::social($row['Usuario de red social']),
            'registered_at' => $date,
            'origin' => $origin,
        ];
    }

    public function commit(ImportReport $report, ?Event $evento1, ?Event $evento2): ImportReport
    {
        $report->created = $report->updated = $report->repeated = 0;

        DB::transaction(function () use ($report, $evento1, $evento2) {
            $events = array_values(array_filter([$evento1, $evento2]));
            $people = $this->preloadPeople(array_column($report->rows, 'phone'));
            $existing = $this->preloadImportedTickets($events);
            $seen = [];

            foreach ($report->rows as $r) {
                $person = $people[$r['phone']] ?? null;

                if (isset($seen[$r['phone']])) {
                    $report->repeated++;
                } elseif ($person) {
                    $report->updated++;
                } else {
                    $report->created++;
                }
                $seen[$r['phone']] = true;

                if ($person) {
                    $person->full_name ??= $r['full_name'];
                    $person->email ??= $r['email'];
                    $person->social_handle ??= $r['social'];
                    if ($person->isDirty()) {
                        $person->save();
                    }
                } else {
                    $person = $people[$r['phone']] = Person::create([
                        'phone' => $r['phone'], 'full_name' => $r['full_name'], 'email' => $r['email'],
                        'social_handle' => $r['social'], 'created_at' => $r['registered_at'],
                    ]);
                }

                $targets = match ($r['origin']) {
                    'CSV' => [$evento1],
                    'Excel' => [$evento2],
                    'Ambos' => [$evento1, $evento2],
                    default => [],
                };

                foreach (array_filter($targets) as $event) {
                    $key = $event->id.':'.$person->id;
                    if (! isset($existing[$key])) {
                        $this->attach($event, $person, $r);
                        $existing[$key] = true;
                    }
                }
            }
        });

        return $report;
    }

    /** @return array<string, Person> */
    private function preloadPeople(array $phones): array
    {
        $people = [];

        foreach (array_chunk(array_values(array_unique($phones)), 1000) as $chunk) {
            foreach (Person::whereIn('phone', $chunk)->get() as $p) {
                $people[$p->phone] = $p;
            }
        }

        return $people;
    }

    /** @param list<Event> $events @return array<string, true> "event_id:person_id" de boletos ya importados */
    private function preloadImportedTickets(array $events): array
    {
        if (! $events) {
            return [];
        }

        return Ticket::whereIn('event_id', array_map(fn ($e) => $e->id, $events))
            ->where('source', TicketSource::Import)
            ->get(['event_id', 'person_id'])
            ->mapWithKeys(fn ($t) => [$t->event_id.':'.$t->person_id => true])
            ->all();
    }

    private function attach(Event $event, Person $person, array $r): void
    {
        $saved = false;

        for ($i = 0; $i < 5 && ! $saved; $i++) {
            try {
                $ticket = new Ticket([
                    'event_id' => $event->id,
                    'person_id' => $person->id,
                    'folio' => FolioGenerator::generate($event->station->folio_prefix),
                    'full_name' => $r['full_name'],
                    'email' => $r['email'],
                    'answers' => $r['social'] ? ['red_social' => $r['social']] : [],
                    'source' => TicketSource::Import,
                    'dedupe_key' => null,
                ]);
                $ticket->created_at = $ticket->updated_at = $r['registered_at'];
                $ticket->save();
                $saved = true;
            } catch (UniqueConstraintViolationException) {
                // Choque de folio: se reintenta.
            }
        }

        if (! $saved) {
            throw new RuntimeException('No se pudo generar un folio único para la fila '.$r['row'].'.');
        }

        ConsentLog::create([
            'person_id' => $person->id, 'event_id' => $event->id, 'type' => ConsentType::Historical,
            'notice_version' => 'importado-2025', 'channel' => 'import',
        ]);
    }

    /**
     * Abre el CSV normalizado a UTF-8 sin BOM y detecta si va separado por coma o punto y coma.
     *
     * @return array{0: resource, 1: string}
     */
    private static function open(string $path): array
    {
        $bytes = (string) file_get_contents($path);

        if (str_starts_with($bytes, "PK\x03\x04") || str_starts_with($bytes, "\xD0\xCF\x11\xE0")) {
            throw new InvalidArgumentException('Subiste un libro de Excel. Ábrelo en Excel y usa "Guardar como" > "CSV UTF-8 (delimitado por comas)".');
        }

        $bytes = (string) preg_replace('/^\xEF\xBB\xBF/', '', $bytes);

        if (! mb_check_encoding($bytes, 'UTF-8')) {
            $bytes = mb_convert_encoding($bytes, 'UTF-8', 'Windows-1252');
        }

        $first = strtok($bytes, "\n") ?: '';
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $bytes);
        rewind($handle);

        return [$handle, $delimiter];
    }

    private static function social(string $value): ?string
    {
        $v = trim($value);

        if ($v === '') {
            return null;
        }

        if (preg_match('~^(www\.|m\.)?[a-z0-9-]+\.(com|net|me|mx)/~i', $v)) {
            $v = 'https://'.$v;
        }

        if (preg_match('~^https?://~i', $v)) {
            $path = trim((string) parse_url($v, PHP_URL_PATH), '/');
            parse_str((string) parse_url($v, PHP_URL_QUERY), $query);

            if ($path === '') {
                // Sin ruta: se deja la URL tal cual.
            } elseif (basename($path) === 'profile.php' && filled($query['id'] ?? null)) {
                $v = 'profile.php?id='.$query['id'];
            } else {
                $v = basename($path);
            }
        }

        $v = ltrim($v, '@');

        return $v === '' ? null : mb_substr($v, 0, self::MAX_TEXT);
    }

    /** Fecha local (America/Mazatlan) o null si está vacía, mal escrita o es imposible (31/02, 24:00). */
    private static function date(string $value): ?Carbon
    {
        $v = (string) preg_replace('/\s+/u', ' ', trim($value));

        if ($v === '') {
            return null;
        }

        // "p. m.", "a.m.", "pm" → "PM" / "AM"
        $v = (string) preg_replace_callback('/\s*([ap])\.?\s*m\.?$/iu', fn ($m) => ' '.strtoupper($m[1]).'M', $v);
        $tz = new DateTimeZone(config('app.timezone'));

        foreach (self::DATE_FORMATS as $format) {
            $d = DateTimeImmutable::createFromFormat($format, $v, $tz);

            if ($d !== false && DateTimeImmutable::getLastErrors() === false) {
                return Carbon::instance($d);
            }
        }

        return null;
    }
}
