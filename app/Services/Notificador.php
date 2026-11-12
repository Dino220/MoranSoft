<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\DispositivoPush;
use App\Models\Notificacion;
use App\Models\OrdenServicio;
use App\Models\PlantillaNotificacion;
use App\Models\Taller;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Crea avisos para clientes y para el personal, los deja en su bandeja y, si Firebase está configurado,
 * también los envía como notificación push. Un fallo al avisar nunca debe romper la operación que lo originó.
 */
class Notificador
{
    public const PLANTILLAS = [
        'estado_EN_DIAGNOSTICO' => ['Equipo en diagnóstico', 'Estamos revisando su equipo', 'Hola {cliente}, su {equipo} (orden {orden}) ya está en diagnóstico. Le avisaremos apenas tengamos novedades.', true],
        'estado_ESPERANDO_APROBACION' => ['Esperando su aprobación', 'Necesitamos su aprobación', 'Hola {cliente}, ya tenemos el diagnóstico de su {equipo} (orden {orden}). Necesitamos su aprobación para continuar con la reparación.', true],
        'estado_EN_REPARACION' => ['Equipo en reparación', 'Su equipo está en reparación', 'Hola {cliente}, su {equipo} (orden {orden}) ya está en reparación.', true],
        'estado_LISTO' => ['Equipo listo', '¡Su equipo está listo!', 'Hola {cliente}, su {equipo} (orden {orden}) está listo para retirar. Recuerde que tiene {limite} días para hacerlo.', true],
        'estado_ENTREGADO' => ['Equipo entregado', 'Gracias por confiar en nosotros', 'Hola {cliente}, registramos la entrega de su {equipo} (orden {orden}). ¡Gracias por elegir {taller}!', true],
        'estado_CANCELADO' => ['Orden cancelada', 'Su orden fue cancelada', 'Hola {cliente}, la orden {orden} de su {equipo} fue cancelada. Si tiene dudas, comuníquese con {taller}.', true],
        'cotizacion_lista' => ['Cotización lista', 'Tiene una cotización nueva', 'Hola {cliente}, su cotización {orden} ya está lista. Puede revisarla y aprobarla con {taller}.', true],
        'pago_recibido' => ['Pago recibido', 'Pago registrado', 'Hola {cliente}, registramos su pago de {monto} por la orden {orden}. ¡Gracias!', true],
        'retiro_por_vencer' => ['Retiro por vencer', 'Recuerde retirar su equipo', 'Hola {cliente}, su {equipo} (orden {orden}) lleva {dias} días listo. El plazo de retiro es de {limite} días; después se cobra bodegaje.', true],
        'retiro_vencido' => ['Retiro vencido', 'Su equipo pasó el plazo de retiro', 'Hola {cliente}, su {equipo} (orden {orden}) superó los {limite} días de plazo. Ya se cobra bodegaje: comuníquese con {taller} para coordinar el retiro.', true],
        'aviso_general' => ['Aviso general', 'Aviso de {taller}', 'Hola {cliente}, ', false],
        'promocion' => ['Promoción', 'Una oferta para usted', 'Hola {cliente}, en {taller} tenemos una promoción para usted: ', false],
        'solicitud_aprobacion' => ['Pedir aprobación', 'Esperamos su respuesta', 'Hola {cliente}, seguimos esperando su respuesta sobre la reparación de su {equipo} (orden {orden}).', false],
    ];

    public function __construct(private readonly FcmPush $push) {}

    /**
     * Crea las plantillas que falten para el taller (las que ya tiene no se tocan).
     */
    public function asegurarPlantillas(Taller $taller): void
    {
        $existentes = PlantillaNotificacion::withoutGlobalScopes()->where('taller_id', $taller->id)->pluck('codigo')->all();

        foreach (self::PLANTILLAS as $codigo => [$nombre, $titulo, $mensaje, $automatica]) {
            if (! in_array($codigo, $existentes, true)) {
                PlantillaNotificacion::withoutGlobalScopes()->create([
                    'taller_id' => $taller->id, 'codigo' => $codigo, 'nombre' => $nombre, 'titulo' => $titulo,
                    'mensaje' => $mensaje, 'automatica' => $automatica, 'activo' => true,
                ]);
            }
        }
    }

    /**
     * Variables que reemplazan a {cliente}, {orden}, {equipo}, {taller}, {dias}, {limite} y {monto}.
     *
     * @param  array<string, string|int|float>  $extras
     * @return array<string, string>
     */
    public function variables(Taller $taller, ?Cliente $cliente, ?OrdenServicio $orden, array $extras = []): array
    {
        $equipo = $orden?->equipo;
        $modelo = $equipo?->modelo;
        $nombreEquipo = trim(($modelo?->marca?->nombre ?? '').' '.($modelo?->nombre ?? '')) ?: 'equipo';

        return array_map('strval', $extras + [
            'cliente' => trim((string) $cliente?->nombres) ?: 'cliente',
            'orden' => (string) ($orden?->numero ?? ''),
            'equipo' => $nombreEquipo,
            'taller' => $taller->nombre,
            'limite' => (string) (new ParametrosTaller)->obtener($taller, 'dias_para_retirar'),
            'dias' => '0',
            'monto' => '',
        ]);
    }

    /**
     * Reemplaza las variables {así} de un texto.
     *
     * @param  array<string, string>  $variables
     */
    public function rellenar(string $texto, array $variables): string
    {
        $mapa = [];
        foreach ($variables as $clave => $valor) {
            $mapa['{'.$clave.'}'] = $valor;
        }

        return strtr($texto, $mapa);
    }

    /**
     * Aviso a un cliente a partir de una plantilla del taller. Si la plantilla está desactivada, no se envía nada.
     *
     * @param  array<string, string|int|float>  $extras
     */
    public function plantillaParaCliente(string $codigo, Cliente $cliente, ?OrdenServicio $orden = null, array $extras = [], ?string $claveUnica = null, ?Usuario $enviadaPor = null): ?Notificacion
    {
        try {
            $taller = Taller::withoutGlobalScopes()->findOrFail($cliente->taller_id);
            $this->asegurarPlantillas($taller);
            $plantilla = PlantillaNotificacion::withoutGlobalScopes()->where('taller_id', $taller->id)->where('codigo', $codigo)->first();

            if ($plantilla === null || ! $plantilla->activo) {
                return null;
            }

            $v = $this->variables($taller, $cliente, $orden, $extras);

            return $this->paraCliente($cliente, $codigo, $this->rellenar($plantilla->titulo, $v), $this->rellenar($plantilla->mensaje, $v), $orden, null, $enviadaPor, $claveUnica);
        } catch (Throwable $e) {
            Log::warning('No se pudo crear el aviso '.$codigo.': '.$e->getMessage());

            return null;
        }
    }

    public function paraCliente(Cliente $cliente, string $tipo, string $titulo, string $mensaje, ?OrdenServicio $orden = null, ?int $cotizacionId = null, ?Usuario $enviadaPor = null, ?string $claveUnica = null): ?Notificacion
    {
        $notificacion = $this->guardar([
            'taller_id' => $cliente->taller_id, 'cliente_id' => $cliente->id, 'tipo' => $tipo, 'titulo' => $titulo, 'mensaje' => $mensaje,
            'orden_servicio_id' => $orden?->id, 'cotizacion_id' => $cotizacionId, 'enviada_por_id' => $enviadaPor?->id, 'clave_unica' => $claveUnica,
        ]);

        if ($notificacion !== null) {
            $dispositivos = DispositivoPush::withoutGlobalScopes()->where('cliente_id', $cliente->id)->get();
            $this->empujar($notificacion, $dispositivos);
        }

        return $notificacion;
    }

    public function paraUsuario(Usuario $usuario, string $tipo, string $titulo, string $mensaje, ?OrdenServicio $orden = null, ?string $claveUnica = null): ?Notificacion
    {
        $notificacion = $this->guardar([
            'taller_id' => $usuario->taller_id, 'usuario_id' => $usuario->id, 'tipo' => $tipo, 'titulo' => $titulo, 'mensaje' => $mensaje,
            'orden_servicio_id' => $orden?->id, 'clave_unica' => $claveUnica,
        ]);

        if ($notificacion !== null) {
            $dispositivos = DispositivoPush::withoutGlobalScopes()->where('usuario_id', $usuario->id)->get();
            $this->empujar($notificacion, $dispositivos);
        }

        return $notificacion;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function guardar(array $datos): ?Notificacion
    {
        try {
            if (($datos['clave_unica'] ?? null) !== null
                && Notificacion::withoutGlobalScopes()->where('taller_id', $datos['taller_id'])->where('clave_unica', $datos['clave_unica'])->exists()) {
                return null;
            }

            return Notificacion::withoutGlobalScopes()->create($datos);
        } catch (QueryException $e) {
            Log::info('Aviso repetido, no se crea de nuevo: '.$e->getMessage());

            return null;
        }
    }

    /**
     * @param  iterable<int, DispositivoPush>  $dispositivos
     */
    private function empujar(Notificacion $notificacion, iterable $dispositivos): void
    {
        try {
            $enviados = $this->push->enviar($dispositivos, $notificacion->titulo, $notificacion->mensaje, array_filter([
                'notificacion_id' => (string) $notificacion->id,
                'tipo' => $notificacion->tipo,
                'orden_id' => $notificacion->orden_servicio_id ? (string) $notificacion->orden_servicio_id : null,
            ]));

            if ($enviados > 0) {
                $notificacion->forceFill(['push_enviado_at' => now()])->save();
            }
        } catch (Throwable $e) {
            Log::warning('No se pudo enviar la notificación push: '.$e->getMessage());
        }
    }
}
