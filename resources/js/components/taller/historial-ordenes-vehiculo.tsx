import OrdenTrabajoController from '@/actions/App/Http/Controllers/OrdenTrabajoController';
import BotonIcono from '@/components/taller/boton-icono';
import EstadoOtBadge from '@/components/taller/estado-ot-badge';
import { FolderOpen, History, LoaderCircle, Plus } from 'lucide-react';
import { useEffect, useState } from 'react';

export type OrdenHistorialCorta = {
    id: number;
    numero: string;
    estado: string;
    estado_etiqueta: string;
    estado_tono: string;
    motivo: string;
    taller_nombre: string;
    created_at: string | null;
    total: string | null;
};

type Resumen = {
    ordenes: OrdenHistorialCorta[];
    total: number;
    puede_crear: boolean;
    puede_ver_importes: boolean;
};

export default function HistorialOrdenesVehiculo({
    vehiculoId,
    patente,
    puedeCrearOt,
    puedeVerImportes,
}: {
    vehiculoId: number;
    patente: string;
    puedeCrearOt: boolean;
    puedeVerImportes: boolean;
}) {
    const [cargando, setCargando] = useState(true);
    const [error, setError] = useState<string | null>(null);
    const [resumen, setResumen] = useState<Resumen | null>(null);

    useEffect(() => {
        let cancelado = false;
        const controlador = new AbortController();

        setCargando(true);
        setError(null);

        void fetch(
            OrdenTrabajoController.historialResumen.url(vehiculoId) +
                '?limite=20',
            {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                signal: controlador.signal,
            },
        )
            .then(async (respuesta) => {
                if (!respuesta.ok) {
                    throw new Error('No se pudo cargar el historial.');
                }

                return (await respuesta.json()) as Resumen;
            })
            .then((datos) => {
                if (!cancelado) {
                    setResumen(datos);
                }
            })
            .catch((err: unknown) => {
                if (cancelado || (err instanceof DOMException && err.name === 'AbortError')) {
                    return;
                }

                setError(
                    err instanceof Error
                        ? err.message
                        : 'No se pudo cargar el historial.',
                );
            })
            .finally(() => {
                if (!cancelado) {
                    setCargando(false);
                }
            });

        return () => {
            cancelado = true;
            controlador.abort();
        };
    }, [vehiculoId]);

    const verImportes = resumen?.puede_ver_importes ?? puedeVerImportes;
    const puedeCrear = resumen?.puede_crear ?? puedeCrearOt;

    return (
        <div className="grid gap-3 rounded-lg border border-blue-100 dark:border-primary/40 bg-blue-50/40 dark:bg-primary/15 p-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-sm font-medium text-foreground">
                    Historial de órdenes · {patente}
                </p>
                <div className="flex flex-wrap gap-1">
                    {puedeCrear ? (
                        <BotonIcono
                            icono={Plus}
                            etiqueta="Nueva OT"
                            variant="default"
                            href={OrdenTrabajoController.create.url({
                                query: { vehiculo: vehiculoId },
                            })}
                        />
                    ) : null}
                    <BotonIcono
                        icono={History}
                        etiqueta="Historial completo"
                        variant="outline"
                        href={OrdenTrabajoController.historial.url(vehiculoId)}
                    />
                </div>
            </div>

            {cargando ? (
                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                    <LoaderCircle className="size-4 animate-spin" aria-hidden />
                    Cargando órdenes…
                </p>
            ) : null}

            {error ? (
                <p className="text-sm text-red-700 dark:text-red-300" role="alert">
                    {error}
                </p>
            ) : null}

            {!cargando && !error && resumen ? (
                resumen.ordenes.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Este vehículo todavía no tiene órdenes.
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-md border border-border bg-card">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-3 py-2 font-medium">
                                        Número
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Fecha
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Estado
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Taller
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Motivo
                                    </th>
                                    {verImportes ? (
                                        <th className="px-3 py-2 font-medium">
                                            Total
                                        </th>
                                    ) : null}
                                    <th className="px-3 py-2 font-medium">
                                        Acciones
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {resumen.ordenes.map((orden) => (
                                    <tr
                                        key={orden.id}
                                        className="border-t border-border"
                                    >
                                        <td className="px-3 py-2 font-medium text-foreground">
                                            {orden.numero}
                                        </td>
                                        <td className="px-3 py-2 tabular-nums text-muted-foreground">
                                            {orden.created_at ?? '—'}
                                        </td>
                                        <td className="px-3 py-2">
                                            <EstadoOtBadge
                                                etiqueta={orden.estado_etiqueta}
                                                tono={orden.estado_tono}
                                            />
                                        </td>
                                        <td className="px-3 py-2 text-muted-foreground">
                                            {orden.taller_nombre}
                                        </td>
                                        <td className="max-w-[12rem] truncate px-3 py-2 text-foreground">
                                            {orden.motivo}
                                        </td>
                                        {verImportes ? (
                                            <td className="px-3 py-2 tabular-nums">
                                                {orden.total ?? '—'}
                                            </td>
                                        ) : null}
                                        <td className="px-3 py-2">
                                            <BotonIcono
                                                icono={FolderOpen}
                                                etiqueta="Abrir"
                                                variant="ghost"
                                                mostrarTexto={false}
                                                href={OrdenTrabajoController.show.url(
                                                    orden.id,
                                                )}
                                            />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {resumen.total > resumen.ordenes.length ? (
                            <p className="border-t border-border px-3 py-2 text-xs text-muted-foreground">
                                Mostrando {resumen.ordenes.length} de{' '}
                                {resumen.total}. Abrí el historial completo para
                                ver todas.
                            </p>
                        ) : null}
                    </div>
                )
            ) : null}
        </div>
    );
}
