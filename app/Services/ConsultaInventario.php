<?php

namespace App\Services;

use App\Models\InventarioSucursal;
use App\Models\Sucursal;
use Illuminate\Support\Collection;

/**
 * Consultas de existencias con el semáforo de stock ya calculado, listas para que la pantalla solo las muestre.
 */
class ConsultaInventario
{
    private const ORDEN_SEMAFORO = ['rojo' => 0, 'amarillo' => 1, 'verde' => 2];

    /**
     * Existencias de una sucursal, con lo más urgente primero (rojo, amarillo, verde).
     * Si se indica un semáforo, solo devuelve los productos en ese estado.
     *
     * @return Collection<int, array{producto_id: int, codigo: string, nombre: string, stock: float, stock_minimo: float, semaforo: string}>
     */
    public function porSucursal(Sucursal $sucursal, ?string $semaforo = null): Collection
    {
        $filas = InventarioSucursal::withoutGlobalScopes()
            ->where('sucursal_id', $sucursal->id)
            ->where('taller_id', $sucursal->taller_id)
            ->with(['producto' => fn ($consulta) => $consulta->withoutGlobalScopes()->withTrashed()])
            ->get()
            ->map(fn (InventarioSucursal $registro) => [
                'producto_id' => (int) $registro->producto_id,
                'codigo' => (string) $registro->producto->codigo,
                'nombre' => (string) $registro->producto->nombre,
                'stock' => (float) $registro->stock,
                'stock_minimo' => (float) $registro->stock_minimo,
                'semaforo' => $registro->semaforo(),
            ]);

        if ($semaforo !== null) {
            $filas = $filas->where('semaforo', $semaforo);
        }

        return $filas
            ->sortBy(fn (array $fila) => [self::ORDEN_SEMAFORO[$fila['semaforo']], $fila['nombre']])
            ->values();
    }

    /**
     * Cuántos productos hay en cada color del semáforo en una sucursal.
     *
     * @return array{rojo: int, amarillo: int, verde: int}
     */
    public function resumen(Sucursal $sucursal): array
    {
        $conteo = $this->porSucursal($sucursal)->countBy('semaforo');

        return [
            'rojo' => (int) ($conteo['rojo'] ?? 0),
            'amarillo' => (int) ($conteo['amarillo'] ?? 0),
            'verde' => (int) ($conteo['verde'] ?? 0),
        ];
    }
}
