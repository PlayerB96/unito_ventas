<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id_ubicacion
 * @property string $cod_ubi
 * @property int $id_sede
 * @property string|null $lugar
 */
class Ubicacion extends Model
{
    protected $table = 'ubicacion';

    protected $primaryKey = 'id_ubicacion';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_ubicacion',
        'cod_ubi',
        'id_sede',
        'lugar',
    ];
}
