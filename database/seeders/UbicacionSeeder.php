<?php

namespace Database\Seeders;

use App\Models\Ubicacion;
use Illuminate\Database\Seeder;

class UbicacionSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['id_ubicacion' => 1, 'cod_ubi' => 'B01', 'id_sede' => 6, 'lugar' => null],
            ['id_ubicacion' => 2, 'cod_ubi' => 'B02', 'id_sede' => 6, 'lugar' => null],
            ['id_ubicacion' => 3, 'cod_ubi' => 'B03', 'id_sede' => 6, 'lugar' => 'Chimbote'],
            ['id_ubicacion' => 4, 'cod_ubi' => 'B04', 'id_sede' => 6, 'lugar' => 'Tumbes'],
            ['id_ubicacion' => 5, 'cod_ubi' => 'B05', 'id_sede' => 6, 'lugar' => 'Sullana'],
            ['id_ubicacion' => 6, 'cod_ubi' => 'B06', 'id_sede' => 6, 'lugar' => 'Arequipa'],
            ['id_ubicacion' => 7, 'cod_ubi' => 'B07', 'id_sede' => 6, 'lugar' => 'Chiclayo'],
            ['id_ubicacion' => 8, 'cod_ubi' => 'B08', 'id_sede' => 6, 'lugar' => 'Cajamarca'],
            ['id_ubicacion' => 9, 'cod_ubi' => 'B09', 'id_sede' => 6, 'lugar' => 'Iquitos'],
            ['id_ubicacion' => 10, 'cod_ubi' => 'B10', 'id_sede' => 6, 'lugar' => 'Trujillo - Zela'],
            ['id_ubicacion' => 11, 'cod_ubi' => 'B11', 'id_sede' => 6, 'lugar' => 'Chincha'],
            ['id_ubicacion' => 12, 'cod_ubi' => 'B12', 'id_sede' => 6, 'lugar' => 'Piura'],
            ['id_ubicacion' => 13, 'cod_ubi' => 'B13', 'id_sede' => 6, 'lugar' => null],
            ['id_ubicacion' => 14, 'cod_ubi' => 'B14', 'id_sede' => 6, 'lugar' => null],
            ['id_ubicacion' => 15, 'cod_ubi' => 'B15', 'id_sede' => 6, 'lugar' => 'Trujillo - Gamarra'],
            ['id_ubicacion' => 16, 'cod_ubi' => 'B16', 'id_sede' => 6, 'lugar' => 'Tacna'],
            ['id_ubicacion' => 17, 'cod_ubi' => 'B17', 'id_sede' => 6, 'lugar' => null],
            ['id_ubicacion' => 18, 'cod_ubi' => 'B18', 'id_sede' => 6, 'lugar' => 'Trujillo - Liquidadora'],
            ['id_ubicacion' => 19, 'cod_ubi' => 'B19', 'id_sede' => 6, 'lugar' => 'Iquitos - Mall'],
        ];

        foreach ($rows as $row) {
            Ubicacion::updateOrCreate(
                ['id_ubicacion' => $row['id_ubicacion']],
                $row,
            );
        }
    }
}
