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
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Spatie\SimpleExcel\SimpleExcelReader;

/**
 * Importa el archivo de registros únicos de los tributos 2025.
 * No pasa por RegistrationService: conserva la fecha original y no registra un aviso de privacidad nuevo.
 */
final class HistoricalImport
{
    private const HEADERS = ['ID', 'Nombre completo', 'Número de celular', 'Correo', 'Usuario de red social', 'Fecha de registro', 'Origen', 'Veces registrado'];

    public function analyze(string $path): ImportReport
    {
        $reader = SimpleExcelReader::create($path, 'csv');
        $headers = array_map(fn ($h) => trim(preg_replace('/^\x{FEFF}/u', '', $h)), $reader->getHeaders());

        if (array_diff(self::HEADERS, $headers)) {
            throw new InvalidArgumentException('El archivo no tiene las columnas esperadas: '.implode(', ', self::HEADERS));
        }

        $report = new ImportReport;
        $n = 0;

        foreach ($reader->getRows() as $raw) {
            $n++;
            $row = array_combine($headers, array_values($raw));
            $phone = Phone::normalize((string) $row['Número de celular']);
            $name = trim((string) $row['Nombre completo']);

            if ($phone === null) {
                $report->rejected[] = ['row' => $n, 'reason' => 'Celular inválido'];

                continue;
            }

            if ($name === '') {
                $report->rejected[] = ['row' => $n, 'reason' => 'Nombre vacío'];

                continue;
            }

            $report->rows[] = [
                'row' => $n,
                'phone' => $phone,
                'full_name' => preg_replace('/\s+/u', ' ', $name),
                'email' => RegistrationService::normalizeEmail((string) $row['Correo']),
                'social' => self::social((string) $row['Usuario de red social']),
                'registered_at' => self::date((string) $row['Fecha de registro']),
                'origin' => trim((string) $row['Origen']),
            ];
        }

        $report->accepted = count($report->rows);

        return $report;
    }

    public function commit(ImportReport $report, ?Event $evento1, ?Event $evento2): ImportReport
    {
        $report->created = $report->updated = 0;

        DB::transaction(function () use ($report, $evento1, $evento2) {
            foreach ($report->rows as $r) {
                $person = Person::where('phone', $r['phone'])->first();

                if ($person) {
                    $person->full_name ??= $r['full_name'];
                    $person->email ??= $r['email'];
                    $person->social_handle ??= $r['social'];
                    $person->save();
                    $report->updated++;
                } else {
                    $person = Person::create([
                        'phone' => $r['phone'], 'full_name' => $r['full_name'], 'email' => $r['email'],
                        'social_handle' => $r['social'], 'created_at' => $r['registered_at'],
                    ]);
                    $report->created++;
                }

                $targets = match ($r['origin']) {
                    'CSV' => [$evento1],
                    'Excel' => [$evento2],
                    'Ambos' => [$evento1, $evento2],
                    default => [],
                };

                foreach (array_filter($targets) as $event) {
                    $this->attach($event, $person, $r);
                }
            }
        });

        return $report;
    }

    private function attach(Event $event, Person $person, array $r): void
    {
        if (Ticket::where('event_id', $event->id)->where('person_id', $person->id)->where('source', TicketSource::Import)->exists()) {
            return;
        }

        for ($i = 0; $i < 5; $i++) {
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
                break;
            } catch (UniqueConstraintViolationException) {
                // Choque de folio: se reintenta.
            }
        }

        ConsentLog::create([
            'person_id' => $person->id, 'event_id' => $event->id, 'type' => ConsentType::Privacy,
            'notice_version' => 'importado-2025', 'channel' => 'import',
        ]);
    }

    private static function social(string $value): ?string
    {
        $v = trim($value);

        if ($v === '') {
            return null;
        }

        if (preg_match('~^https?://~i', $v)) {
            $path = trim((string) parse_url($v, PHP_URL_PATH), '/');
            $v = $path === '' ? $v : basename($path);
        }

        return ltrim($v, '@');
    }

    private static function date(string $value): Carbon
    {
        $v = trim($value);

        if (preg_match('~^\d{1,2}/\d{1,2}/\d{4}~', $v)) {
            return Carbon::createFromFormat('j/n/Y G:i:s', $v) ?: Carbon::createFromFormat('j/n/Y G:i', $v);
        }

        return Carbon::parse($v);
    }
}
