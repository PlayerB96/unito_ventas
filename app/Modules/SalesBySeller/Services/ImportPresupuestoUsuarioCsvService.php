<?php

namespace App\Modules\SalesBySeller\Services;

use App\Core\Services\StoreConfigService;
use App\Modules\SalesBySeller\Repositories\LocalSnapshotRepository;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ImportPresupuestoUsuarioCsvService
{
    public const MAX_ROWS = 20000;

    public const REQUIRED_HEADERS = ['local_code', 'usuario_ppto', 'fecha', 'monto'];

    public function __construct(
        private readonly StoreConfigService $storeConfig,
        private readonly LocalSnapshotRepository $localSnapshotRepository,
    ) {}

    /**
     * @return array{rows: int, from: string, to: string, local_code: string}
     */
    public function import(UploadedFile $file, ?Carbon $now = null): array
    {
        $now = ($now ?? now('America/Lima'))->copy();
        $localCode = $this->storeConfig->resolveLocalCode();
        $from = $now->copy()->startOfMonth();
        $to = $now->copy()->addMonthNoOverflow()->endOfMonth();

        $rows = $this->parseAndValidate($file, $localCode, $from, $to);

        $count = $this->localSnapshotRepository->replacePresupuestoUsuario(
            $localCode,
            $from,
            $to,
            $rows,
            $now,
        );

        $this->localSnapshotRepository->markSyncSuccess(
            ReportsSyncService::META_PRESUPUESTO_USUARIO,
            $count,
            $now,
        );

        return [
            'rows' => $count,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'local_code' => $localCode,
        ];
    }

    public function templateContents(string $localCode): string
    {
        $today = now('America/Lima')->toDateString();

        return implode("\n", [
            'local_code,usuario_ppto,fecha,monto',
            "{$localCode},CABALLERO,{$today},1500.00",
            "{$localCode},DAMA,{$today},1800.00",
            "{$localCode},NIÑOS,{$today},900.00",
            '',
        ]);
    }

    /**
     * @return Collection<int, object{usuario_ppto: string, fecha: string, monto: float}>
     */
    private function parseAndValidate(
        UploadedFile $file,
        string $expectedLocalCode,
        Carbon $from,
        Carbon $to,
    ): Collection {
        $handle = fopen($file->getRealPath() ?: '', 'rb');

        if ($handle === false) {
            throw new RuntimeException('No se pudo leer el archivo CSV.');
        }

        try {
            $header = fgetcsv($handle);

            if ($header === false || $header === [null] || $header === []) {
                throw ValidationException::withMessages([
                    'file' => 'El CSV está vacío o no tiene cabecera.',
                ]);
            }

            $header = array_map(fn ($col): string => strtolower(trim((string) $col)), $header);

            if ($header !== self::REQUIRED_HEADERS) {
                throw ValidationException::withMessages([
                    'file' => 'Cabecera inválida. Use exactamente: '.implode(',', self::REQUIRED_HEADERS),
                ]);
            }

            $parsed = [];
            $errors = [];
            $line = 1;

            while (($data = fgetcsv($handle)) !== false) {
                $line++;

                if ($this->rowIsEmpty($data)) {
                    continue;
                }

                if (count($parsed) >= self::MAX_ROWS) {
                    throw ValidationException::withMessages([
                        'file' => 'El CSV supera el máximo de '.self::MAX_ROWS.' filas de datos.',
                    ]);
                }

                if (count($data) < 4) {
                    $errors[] = "Fila {$line}: columnas incompletas.";
                    if (count($errors) >= 10) {
                        break;
                    }

                    continue;
                }

                $rowLocal = strtoupper(trim((string) $data[0]));
                $usuario = trim((string) $data[1]);
                $fechaRaw = trim((string) $data[2]);
                $montoRaw = trim((string) $data[3]);

                $rowErrors = [];

                if ($rowLocal !== strtoupper($expectedLocalCode)) {
                    $rowErrors[] = "local_code debe ser {$expectedLocalCode}";
                }

                if ($usuario === '') {
                    $rowErrors[] = 'usuario_ppto vacío';
                }

                $fecha = $this->parseDate($fechaRaw);
                if ($fecha === null) {
                    $rowErrors[] = 'fecha inválida (use YYYY-MM-DD)';
                } elseif ($fecha->lt($from->copy()->startOfDay()) || $fecha->gt($to->copy()->startOfDay())) {
                    $rowErrors[] = "fecha fuera de rango {$from->toDateString()}…{$to->toDateString()}";
                }

                if (! is_numeric(str_replace(',', '.', $montoRaw))) {
                    $rowErrors[] = 'monto no numérico';
                } else {
                    $monto = (float) str_replace(',', '.', $montoRaw);
                    if ($monto < 0) {
                        $rowErrors[] = 'monto negativo';
                    }
                }

                if ($rowErrors !== []) {
                    $errors[] = "Fila {$line}: ".implode('; ', $rowErrors);
                    if (count($errors) >= 10) {
                        break;
                    }

                    continue;
                }

                $parsed[] = (object) [
                    'usuario_ppto' => $usuario,
                    'fecha' => $fecha->toDateString(),
                    'monto' => (float) str_replace(',', '.', $montoRaw),
                ];
            }
        } finally {
            fclose($handle);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'file' => $errors,
            ]);
        }

        if ($parsed === []) {
            throw ValidationException::withMessages([
                'file' => 'El CSV no tiene filas de datos.',
            ]);
        }

        return collect($parsed);
    }

    /**
     * @param  list<string|null>|false  $data
     */
    private function rowIsEmpty(array $data): bool
    {
        foreach ($data as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function parseDate(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value, 'America/Lima')->startOfDay();
        } catch (\Throwable) {
            try {
                return Carbon::parse($value, 'America/Lima')->startOfDay();
            } catch (\Throwable) {
                return null;
            }
        }
    }
}
