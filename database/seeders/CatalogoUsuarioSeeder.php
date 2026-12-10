<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogoUsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = [
            ['usuario_infosap' => 'DAMA', 'usuario_ppto' => 'DAMA', 'usuario_global' => 'DAMA'],
            ['usuario_infosap' => 'DAMA TG', 'usuario_ppto' => 'DAMA TG', 'usuario_global' => 'DAMA'],
            ['usuario_infosap' => 'CABALLERO', 'usuario_ppto' => 'CABALLERO', 'usuario_global' => 'CABALLERO'],
            ['usuario_infosap' => 'NIÑO', 'usuario_ppto' => 'NIÑO', 'usuario_global' => 'NIÑOS'],
            ['usuario_infosap' => 'NIÑA', 'usuario_ppto' => 'NIÑA', 'usuario_global' => 'NIÑOS'],
            ['usuario_infosap' => 'BEBE', 'usuario_ppto' => 'BEBE', 'usuario_global' => 'NIÑOS'],
            ['usuario_infosap' => 'BEBA', 'usuario_ppto' => 'BEBE', 'usuario_global' => 'NIÑOS'],
            ['usuario_infosap' => 'BEBO', 'usuario_ppto' => 'BEBE', 'usuario_global' => 'NIÑOS'],
            ['usuario_infosap' => 'UNISEX INFANTIL', 'usuario_ppto' => 'NIÑO', 'usuario_global' => 'NIÑOS'],
            ['usuario_infosap' => 'UNISEX  ADULTO', 'usuario_ppto' => 'CABALLERO', 'usuario_global' => 'CABALLERO'],
            ['usuario_infosap' => 'UNISEX', 'usuario_ppto' => 'CABALLERO', 'usuario_global' => 'CABALLERO'],
            ['usuario_infosap' => 'VARIOS', 'usuario_ppto' => 'CABALLERO', 'usuario_global' => 'CABALLERO'],
            ['usuario_infosap' => 'ESCOLAR', 'usuario_ppto' => 'ESCOLAR', 'usuario_global' => 'NIÑOS'],
            // Complements from Query 1 CASE (not in the manual sheet)
            ['usuario_infosap' => 'AMERICAN CULTURE', 'usuario_ppto' => 'CABALLERO', 'usuario_global' => 'CABALLERO'],
            ['usuario_infosap' => 'JUNIOR', 'usuario_ppto' => 'CABALLERO', 'usuario_global' => 'CABALLERO'],
            ['usuario_infosap' => 'NIÐO', 'usuario_ppto' => 'NIÑO', 'usuario_global' => 'NIÑOS'],
            ['usuario_infosap' => 'NIÐA', 'usuario_ppto' => 'NIÑA', 'usuario_global' => 'NIÑOS'],
        ];

        foreach ($rows as $row) {
            DB::table('catalogo_usuario')->updateOrInsert(
                ['usuario_infosap' => $row['usuario_infosap']],
                [
                    'usuario_ppto' => $row['usuario_ppto'],
                    'usuario_global' => $row['usuario_global'],
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }
    }
}
