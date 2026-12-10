<?php

namespace App\Core\Services;

use App\Models\Ubicacion;
use Illuminate\Support\Facades\Schema;

class StoreConfigService
{
    /**
     * @return array{
     *     base_code: string,
     *     cod_ubi: string,
     *     store_name: string,
     *     lugar: string|null,
     *     auto_refresh_minutes: int,
     *     central_cache_ttl_seconds: int,
     *     enable_magnolia_rule: bool
     * }
     */
    public function getConfig(): array
    {
        $baseCode = (string) config('store.base_code', 'Base 03');
        $codUbi = $this->resolveCodUbi($baseCode);
        $lugar = $this->findLugar($codUbi);

        $storeName = $lugar !== null
            ? "Sede {$lugar}"
            : (string) config('store.store_name', "Sede {$codUbi}");

        return [
            'base_code' => $baseCode,
            'cod_ubi' => $codUbi,
            'store_name' => $storeName,
            'lugar' => $lugar,
            'auto_refresh_minutes' => (int) config('store.auto_refresh_minutes', 5),
            'central_cache_ttl_seconds' => (int) config('store.central_cache_ttl_seconds', 900),
            'enable_magnolia_rule' => (bool) config('store.enable_magnolia_rule', false),
        ];
    }

    /**
     * Código Local de PPTOXBASE_2019 (ej. "BASE 06").
     */
    public function resolveLocalCode(?string $baseCode = null): string
    {
        $normalized = strtoupper(trim($baseCode ?? (string) config('store.base_code', 'Base 03')));

        if (preg_match('/(\d{1,2})/', $normalized, $matches) === 1) {
            return 'BASE '.str_pad($matches[1], 2, '0', STR_PAD_LEFT);
        }

        return $normalized;
    }

    private function resolveCodUbi(string $baseCode): string
    {
        $normalized = strtoupper(trim($baseCode));

        if (preg_match('/^B(\d{1,2})$/', $normalized, $matches) === 1) {
            return 'B'.str_pad($matches[1], 2, '0', STR_PAD_LEFT);
        }

        if (preg_match('/(\d{1,2})/', $normalized, $matches) === 1) {
            return 'B'.str_pad($matches[1], 2, '0', STR_PAD_LEFT);
        }

        return $normalized;
    }

    private function findLugar(string $codUbi): ?string
    {
        if (! Schema::hasTable('ubicacion')) {
            return null;
        }

        $ubicacion = Ubicacion::query()
            ->where('cod_ubi', $codUbi)
            ->first();

        return $ubicacion?->lugar;
    }
}
