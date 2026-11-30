<?php

namespace App\Models;

use App\Enums\CategoriaGasto;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Gasto extends Model
{
    use HasFactory;

    protected $table = 'gastos';

    protected $fillable = ['inmueble_id', 'categoria', 'importe', 'fecha', 'descripcion'];

    protected function casts(): array
    {
        return [
            'categoria' => CategoriaGasto::class,
            'importe' => 'decimal:2',
            'fecha' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Inmueble, $this>
     */
    public function inmueble(): BelongsTo
    {
        return $this->belongsTo(Inmueble::class);
    }
}