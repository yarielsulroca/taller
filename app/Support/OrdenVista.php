<?php

namespace App\Support;

use App\Domain\Dinero;
use App\Domain\Fiscal\Cuit;
use App\Domain\Ordenes\EstadoOT;
use App\Domain\Ordenes\MaquinaEstadosOT;
use App\Models\EvidenciaOT;
use App\Models\ItemOT;
use App\Models\OrdenTrabajo;
use App\Models\ParticipacionOT;
use App\Models\TransicionOT;
use App\Models\User;
use BackedEnum;

final class OrdenVista
{
    /**
     * @return array<string, mixed>
     */
    public static function listado(OrdenTrabajo $orden, bool $verImportes): array
    {
        $orden->loadMissing(['taller', 'vehiculo', 'cliente']);

        return [
            'id' => $orden->id,
            'numero' => $orden->numero,
            'estado' => $orden->estado->value,
            'estado_etiqueta' => $orden->estado->etiqueta(),
            'estado_tono' => $orden->estado->tono(),
            'motivo' => $orden->motivo,
            'patente' => $orden->vehiculo->patente,
            'cliente_nombre' => $orden->cliente->nombre,
            'cliente_telefono' => $orden->cliente->telefono,
            'taller_nombre' => $orden->taller->razon_social,
            'taller_logo_url' => $orden->taller->logoUrl(),
            'km_ingreso' => $orden->km_ingreso,
            'created_at' => $orden->created_at?->toDateString(),
            'total' => $verImportes ? Dinero::deCentavos($orden->total_centavos)->formato() : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function ficha(OrdenTrabajo $orden, User $usuario): array
    {
        $orden->loadMissing([
            'taller',
            'vehiculo',
            'cliente',
            'empresa',
            'mecanicoResponsable',
            'items.mecanico',
            'participaciones.trabajador',
            'evidencias',
            'transiciones.usuario',
        ]);
        $verImportes = $usuario->puedeVerImportes();
        $soloMecanico = $usuario->esSoloMecanico();
        $listado = self::listado($orden, $verImportes);

        if ($soloMecanico) {
            $listado['estado_etiqueta'] = self::etiquetaFlujo($orden->estado, true);
        }

        return [
            ...$listado,
            'taller_id' => $orden->taller_id,
            'taller_cuit' => Cuit::de($orden->taller->cuit)->formato(),
            'vehiculo_id' => $orden->vehiculo_id,
            'cliente_id' => $orden->cliente_id,
            'empresa_nombre' => $orden->empresa?->razon_social,
            'mecanico_responsable_id' => $orden->mecanico_responsable_id,
            'mecanico_responsable' => $orden->mecanicoResponsable?->nombre,
            'diagnostico' => $orden->diagnostico,
            'observaciones' => $orden->observaciones,
            'presupuesto_vigente_hasta' => $verImportes
                ? $orden->presupuesto_vigente_hasta?->toDateString()
                : null,
            'aprobacion_quien' => $verImportes ? $orden->aprobacion_quien : null,
            'aprobacion_canal' => $verImportes ? self::valor($orden->aprobacion_canal) : null,
            'aprobacion_en' => $verImportes ? $orden->aprobacion_en?->toDateTimeString() : null,
            'validado_en' => $orden->validado_en?->toDateTimeString(),
            'version' => $orden->version,
            'flujo' => self::flujo($orden, $verImportes, $usuario->esSoloMecanico()),
            'destinos' => self::destinosPara($orden, $usuario),
            'siguiente' => self::siguientePara($orden, $usuario),
            'aviso_cobro' => $verImportes && $orden->estado === EstadoOT::PendientePago
                ? 'El estado Cobrado se marca solo cuando un cobro salda la cuenta de esta orden.'
                : null,
            'items' => $orden->items->map(fn (ItemOT $item) => self::item($item, $verImportes))->values()->all(),
            'participaciones' => $orden->participaciones->map(fn (ParticipacionOT $fila) => [
                'id' => $fila->id,
                'trabajador' => $fila->trabajador->nombre,
                'desde' => $fila->desde?->toDateTimeString(),
                'hasta' => $fila->hasta?->toDateTimeString(),
                'horas' => $fila->horas,
                'notas' => $fila->notas,
            ])->values()->all(),
            'evidencias' => $orden->evidencias
                ->filter(fn (EvidenciaOT $evidencia) => ! $evidencia->estaArchivado())
                ->map(fn (EvidenciaOT $evidencia) => [
                    'id' => $evidencia->id,
                    'item_id' => $evidencia->item_id,
                    'momento' => $evidencia->momento->value,
                    'momento_etiqueta' => $evidencia->momento->etiqueta(),
                    'url' => $evidencia->url(),
                    'nombre_original' => $evidencia->nombre_original,
                    'content_type' => $evidencia->content_type,
                    'es_video' => str_starts_with($evidencia->content_type, 'video/'),
                    'nota' => $evidencia->nota,
                ])
                ->values()
                ->all(),
            'transiciones' => $orden->transiciones->map(fn (TransicionOT $fila) => [
                'id' => $fila->id,
                'desde' => $fila->desde->etiqueta(),
                'hacia' => $fila->hacia->etiqueta(),
                'usuario' => $fila->usuario?->name,
                'motivo' => $fila->motivo,
                'created_at' => $fila->created_at?->toDateTimeString(),
            ])->values()->all(),
            'puede_ver_importes' => $verImportes,
            'puede_validar' => $usuario->can('validarCierre', $orden),
            'puede_cancelar' => $usuario->can('cancelar', $orden),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function item(ItemOT $item, bool $verImportes): array
    {
        return [
            'id' => $item->id,
            'tipo' => $item->tipo->value,
            'tipo_etiqueta' => $item->tipo->etiqueta(),
            'descripcion' => $item->descripcion,
            'cantidad' => $item->cantidad,
            'origen_pieza' => self::valor($item->origen_pieza),
            'origen_etiqueta' => $item->origen_pieza?->etiqueta(),
            'estado' => $item->estado->value,
            'estado_etiqueta' => $item->estado->etiqueta(),
            'motivo_no_realizado' => $item->motivo_no_realizado,
            'mecanico_id' => $item->mecanico_id,
            'mecanico' => $item->mecanico?->nombre,
            'notas' => $item->notas,
            'precio_unitario' => $verImportes ? self::pesos($item->precio_unitario_centavos) : null,
            'descuento' => $verImportes ? self::pesos($item->descuento_centavos) : null,
            'subtotal' => $verImportes ? self::pesos($item->subtotal_centavos) : null,
            // Costo real del taller (RN-130): nunca llega a la vista del mecánico.
            'costo_unitario' => $verImportes ? self::pesos($item->costo_unitario_centavos) : null,
        ];
    }

    private static function valor(mixed $dato): ?string
    {
        if ($dato instanceof BackedEnum) {
            return (string) $dato->value;
        }

        return $dato === null ? null : (string) $dato;
    }

    private static function pesos(?int $centavos): ?string
    {
        if ($centavos === null) {
            return null;
        }

        return Dinero::deCentavos($centavos)->formato();
    }

    /**
     * @return list<array{value: string, label: string, tono: string, fase: string}>
     */
    private static function flujo(OrdenTrabajo $orden, bool $verImportes, bool $soloMecanico): array
    {
        $actual = $orden->estado;
        $principal = $soloMecanico
            ? self::flujoOperativo()
            : EstadoOT::flujoPrincipal();

        if ($actual->esRama() || ! in_array($actual, $principal, true)) {
            return [[
                'value' => $actual->value,
                'label' => self::etiquetaFlujo($actual, $soloMecanico),
                'tono' => $actual->tono(),
                'fase' => 'actual',
            ]];
        }

        $indiceActual = array_search($actual, $principal, true);

        return array_map(
            function (EstadoOT $estado) use ($indiceActual, $principal, $soloMecanico): array {
                $indice = array_search($estado, $principal, true);

                $fase = match (true) {
                    $indiceActual === false => 'omitido',
                    $indice === $indiceActual => 'actual',
                    is_int($indice) && is_int($indiceActual) && $indice < $indiceActual => 'hecho',
                    default => 'pendiente',
                };

                return [
                    'value' => $estado->value,
                    'label' => self::etiquetaFlujo($estado, $soloMecanico),
                    'tono' => $estado->tono(),
                    'fase' => $fase,
                ];
            },
            $principal,
        );
    }

    /**
     * Camino del piso del taller: sin presupuesto ni cobranza (RN-106).
     *
     * @return list<EstadoOT>
     */
    private static function flujoOperativo(): array
    {
        return [
            EstadoOT::Iniciado,
            EstadoOT::Revision,
            EstadoOT::EnTaller,
            EstadoOT::Entregado,
            EstadoOT::Cerrada,
        ];
    }

    private static function etiquetaFlujo(EstadoOT $estado, bool $soloMecanico): string
    {
        if (! $soloMecanico) {
            return $estado->etiqueta();
        }

        return match ($estado) {
            EstadoOT::Presupuestado => 'En espera',
            EstadoOT::Rechazado => 'No sigue',
            EstadoOT::PendientePago, EstadoOT::Cobrado => 'Trabajo listo',
            default => $estado->etiqueta(),
        };
    }

    /**
     * @return list<array{value: string, label: string, ayuda: string, campos: list<string>, primario: bool}>
     */
    private static function destinosPara(OrdenTrabajo $orden, User $usuario): array
    {
        $sugerido = self::siguientePara($orden, $usuario);

        $visibles = array_values(array_filter(
            MaquinaEstadosOT::destinos($orden->estado),
            fn (EstadoOT $estado): bool => self::destinoVisible($orden, $usuario, $estado),
        ));

        return array_map(
            function (EstadoOT $estado) use ($orden, $sugerido): array {
                return [
                    'value' => $estado->value,
                    'label' => $estado->etiqueta(),
                    'ayuda' => MaquinaEstadosOT::ayuda($orden->estado, $estado),
                    'campos' => MaquinaEstadosOT::camposPara($orden->estado, $estado),
                    'primario' => $sugerido !== null && $sugerido['value'] === $estado->value,
                ];
            },
            $visibles,
        );
    }

    /**
     * @return array{value: string, label: string, ayuda: string, campos: list<string>}|null
     */
    private static function siguientePara(OrdenTrabajo $orden, User $usuario): ?array
    {
        $sugerido = MaquinaEstadosOT::siguienteSugerido($orden->estado);

        if ($sugerido === null || ! self::destinoVisible($orden, $usuario, $sugerido)) {
            return null;
        }

        return [
            'value' => $sugerido->value,
            'label' => $sugerido->etiqueta(),
            'ayuda' => MaquinaEstadosOT::ayuda($orden->estado, $sugerido),
            'campos' => MaquinaEstadosOT::camposPara($orden->estado, $sugerido),
        ];
    }

    private static function destinoVisible(OrdenTrabajo $orden, User $usuario, EstadoOT $hacia): bool
    {
        if (! MaquinaEstadosOT::esManual($hacia)) {
            return false;
        }

        if ($hacia === EstadoOT::Cancelada && ! $usuario->can('cancelar', $orden)) {
            return false;
        }

        if ($orden->estado === EstadoOT::Cerrada && ! $usuario->can('reabrir', $orden)) {
            return false;
        }

        if (
            $hacia === EstadoOT::PendientePago
            && $orden->estado === EstadoOT::EnTaller
            && ! $usuario->can('validarCierre', $orden)
        ) {
            return false;
        }

        // RN-106: el mecánico puro no maneja presupuesto ni cobranza.
        if ($usuario->esSoloMecanico() && self::destinoDeOficina($hacia)) {
            return false;
        }

        return true;
    }

    private static function destinoDeOficina(EstadoOT $hacia): bool
    {
        return in_array($hacia, [
            EstadoOT::Presupuestado,
            EstadoOT::Rechazado,
            EstadoOT::PendientePago,
            EstadoOT::Cobrado,
            EstadoOT::Entregado,
            EstadoOT::Cerrada,
            EstadoOT::EnTaller, // aprobación de presupuesto / vuelta desde cobranza
        ], true);
    }
}
