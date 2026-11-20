<?php

namespace App\Support;

use App\Domain\Dinero;
use App\Domain\Fiscal\Cuit;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\FotoVehiculo;
use App\Models\Proveedor;
use App\Models\PuntoVenta;
use App\Models\Rubro;
use App\Models\Taller;
use App\Models\TipoPago;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use BackedEnum;

final class MaestroVista
{
    /**
     * @return array<string, mixed>
     */
    public static function taller(Taller $taller): array
    {
        return [
            'id' => $taller->id,
            'razon_social' => $taller->razon_social,
            'cuit' => $taller->cuit,
            'cuit_formato' => Cuit::de($taller->cuit)->formato(),
            'cond_iva' => self::valor($taller->cond_iva),
            'cond_iva_etiqueta' => self::etiqueta($taller->cond_iva),
            'cond_iva_desde' => $taller->cond_iva_desde?->toDateString(),
            'domicilio' => $taller->domicilio,
            'inicio_actividades' => $taller->inicio_actividades?->toDateString(),
            'telefono' => $taller->telefono,
            'email' => $taller->email,
            'logo_url' => $taller->logoUrl(),
            'archivado' => $taller->estaArchivado(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function tallerFiscal(Taller $taller): array
    {
        $taller->loadMissing('puntosVenta');

        return [
            ...self::taller($taller),
            'arca_activa' => $taller->arca_activa,
            'arca_ambiente' => self::valor($taller->arca_ambiente),
            'arca_ambiente_etiqueta' => self::etiqueta($taller->arca_ambiente),
            'arca_cuit' => $taller->arca_cuit,
            'arca_vence_el' => $taller->arca_vence_el?->toDateString(),
            'arca_disponible' => $taller->arcaDisponible(),
            'tiene_certificado' => $taller->arca_crt_path !== null,
            'puntos_venta' => $taller->puntosVenta
                ->sortBy('numero')
                ->values()
                ->map(fn (PuntoVenta $punto): array => $punto->vista())
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function empresa(Empresa $empresa): array
    {
        return [
            'id' => $empresa->id,
            'razon_social' => $empresa->razon_social,
            'cuit' => $empresa->cuit,
            'cuit_formato' => Cuit::de($empresa->cuit)->formato(),
            'cond_iva' => self::valor($empresa->cond_iva),
            'cond_iva_etiqueta' => self::etiqueta($empresa->cond_iva),
            'tipo_persona' => self::valor($empresa->tipo_persona),
            'forma_juridica' => self::valor($empresa->forma_juridica),
            'forma_juridica_etiqueta' => self::etiqueta($empresa->forma_juridica),
            'telefono' => $empresa->telefono,
            'email' => $empresa->email,
            'direccion' => $empresa->direccion,
            'archivado' => $empresa->estaArchivado(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function cliente(Cliente $cliente): array
    {
        $cliente->loadMissing('empresa');

        return [
            'id' => $cliente->id,
            'nombre' => $cliente->nombre,
            'tipo_doc' => self::valor($cliente->tipo_doc),
            'nro_doc' => $cliente->nro_doc,
            'telefono' => $cliente->telefono,
            'email' => $cliente->email,
            'cond_iva' => self::valor($cliente->cond_iva),
            'cond_iva_etiqueta' => self::etiqueta($cliente->cond_iva),
            'tipo_persona' => self::valor($cliente->tipo_persona),
            'forma_juridica' => self::valor($cliente->forma_juridica),
            'empresa_id' => $cliente->empresa_id,
            'empresa_nombre' => $cliente->empresa?->razon_social,
            'archivado' => $cliente->estaArchivado(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function vehiculo(Vehiculo $vehiculo): array
    {
        $vehiculo->loadMissing(['cliente', 'portada']);

        return [
            'id' => $vehiculo->id,
            'patente' => $vehiculo->patente,
            'marca' => $vehiculo->marca,
            'modelo' => $vehiculo->modelo,
            'anio' => $vehiculo->anio,
            'vin' => $vehiculo->vin,
            'motor' => $vehiculo->motor,
            'color' => $vehiculo->color,
            'km_actual' => $vehiculo->km_actual,
            'cliente_id' => $vehiculo->cliente_id,
            'cliente_nombre' => $vehiculo->cliente->nombre,
            'portada_url' => $vehiculo->portada?->url(),
            'archivado' => $vehiculo->estaArchivado(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function foto(FotoVehiculo $foto): array
    {
        return [
            'id' => $foto->id,
            'vista' => self::valor($foto->vista),
            'vista_etiqueta' => self::etiqueta($foto->vista),
            'url' => $foto->url(),
            'nombre_original' => $foto->nombre_original,
            'content_type' => $foto->content_type,
            'es_video' => str_starts_with($foto->content_type, 'video/'),
            'nota' => $foto->nota,
            'es_portada' => self::valor($foto->vista) === 'delantera',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function proveedor(Proveedor $proveedor): array
    {
        return [
            'id' => $proveedor->id,
            'razon_social' => $proveedor->razon_social,
            'cuit' => $proveedor->cuit,
            'cuit_formato' => Cuit::de($proveedor->cuit)->formato(),
            'tipo_persona' => self::valor($proveedor->tipo_persona),
            'forma_juridica' => self::valor($proveedor->forma_juridica),
            'forma_juridica_etiqueta' => self::etiqueta($proveedor->forma_juridica),
            'telefono' => $proveedor->telefono,
            'email' => $proveedor->email,
            'cond_pago' => self::valor($proveedor->cond_pago),
            'cond_pago_etiqueta' => self::etiqueta($proveedor->cond_pago),
            'cond_iva' => self::valor($proveedor->cond_iva),
            'cond_iva_etiqueta' => self::etiqueta($proveedor->cond_iva),
            'archivado' => $proveedor->estaArchivado(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function trabajador(Trabajador $trabajador): array
    {
        $trabajador->loadMissing('usuario');
        $usuario = $trabajador->usuario;
        $puedeEntrar = $usuario instanceof User && $usuario->rolesDeTaller() !== [];

        return [
            'id' => $trabajador->id,
            'nombre' => $trabajador->nombre,
            'tipo_remuneracion' => self::valor($trabajador->tipo_remuneracion),
            'tipo_remuneracion_etiqueta' => self::etiqueta($trabajador->tipo_remuneracion),
            'monto_periodo' => self::pesos($trabajador->monto_periodo_centavos),
            'valor_hora' => self::pesos($trabajador->valor_hora_centavos),
            'porcentaje_comision' => $trabajador->porcentaje_comision,
            'periodicidad_pago' => self::valor($trabajador->periodicidad_pago),
            'puede_entrar' => $puedeEntrar,
            'email' => $usuario instanceof User ? $usuario->email : null,
            'roles' => $usuario instanceof User ? $usuario->roles : [],
            'archivado' => $trabajador->estaArchivado(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function rubro(Rubro $rubro): array
    {
        return [
            'id' => $rubro->id,
            'nombre' => $rubro->nombre,
            'tipo' => self::valor($rubro->tipo),
            'tipo_etiqueta' => self::etiqueta($rubro->tipo),
            'archivado' => $rubro->estaArchivado(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function tipoPago(TipoPago $tipoPago): array
    {
        return [
            'id' => $tipoPago->id,
            'nombre' => $tipoPago->nombre,
            'archivado' => $tipoPago->estaArchivado(),
        ];
    }

    private static function valor(mixed $dato): ?string
    {
        if ($dato instanceof BackedEnum) {
            return (string) $dato->value;
        }

        return $dato === null ? null : (string) $dato;
    }

    private static function etiqueta(mixed $dato): ?string
    {
        if (is_object($dato) && method_exists($dato, 'etiqueta')) {
            return $dato->etiqueta();
        }

        return self::valor($dato);
    }

    private static function pesos(?int $centavos): ?string
    {
        if ($centavos === null) {
            return null;
        }

        return Dinero::deCentavos($centavos)->formato();
    }
}
