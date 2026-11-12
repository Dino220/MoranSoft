<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['taller_id', 'abandono_id', 'producto_id', 'cantidad', 'lote_id'])]
class AbandonoRepuesto extends Model
{
    use PerteneceAUnTaller;

    protected $table = 'abandono_repuestos';

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:2'];
    }

    /** @return BelongsTo<Producto, $this> */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class)->withoutGlobalScopes()->withTrashed();
    }
}
