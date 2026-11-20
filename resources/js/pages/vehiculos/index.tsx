import VehiculoController from '@/actions/App/Http/Controllers/VehiculoController';
import AccionesFila from '@/components/taller/acciones-fila';
import BotonIcono from '@/components/taller/boton-icono';
import HistorialOrdenesVehiculo from '@/components/taller/historial-ordenes-vehiculo';
import ListadoMaestro from '@/components/taller/listado-maestro';
import { enlacesDePaginado } from '@/components/taller/paginacion';
import { index } from '@/routes/vehiculos';
import { ChevronDown, ChevronRight } from 'lucide-react';
import { Fragment, useState } from 'react';
import type { Paginado, VehiculoFicha } from '@/types';

export default function VehiculosIndex({
    vehiculos,
    filtros,
    puedeEditar,
    puedeCrearOt = false,
    puedeVerImportes = false,
}: {
    vehiculos: Paginado<VehiculoFicha>;
    filtros: { q: string };
    puedeEditar: boolean;
    puedeCrearOt?: boolean;
    puedeVerImportes?: boolean;
}) {
    const [expandido, setExpandido] = useState<number | null>(null);
    const columnas = 7;

    return (
        <ListadoMaestro
            titulo="Vehículos"
            descripcion="Tocá la flecha para ver el historial de órdenes de cada auto."
            q={filtros.q}
            buscar={VehiculoController.index.form()}
            nuevoHref={puedeEditar ? VehiculoController.create.url() : undefined}
            nuevoTexto="Nuevo vehículo"
            enlaces={enlacesDePaginado(vehiculos)}
        >
            <div className="overflow-x-auto rounded-lg border">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-left">
                        <tr>
                            <th className="w-12 px-2 py-2 font-medium">
                                <span className="sr-only">Historial</span>
                            </th>
                            <th className="px-3 py-2 font-medium">Portada</th>
                            <th className="px-3 py-2 font-medium">Patente</th>
                            <th className="px-3 py-2 font-medium">Vehículo</th>
                            <th className="px-3 py-2 font-medium">Dueño</th>
                            <th className="px-3 py-2 font-medium">Km</th>
                            <th className="px-3 py-2 font-medium">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        {vehiculos.data.length === 0 ? (
                            <tr>
                                <td
                                    className="text-muted-foreground px-3 py-6"
                                    colSpan={columnas}
                                >
                                    No hay vehículos
                                    {filtros.q ? ' para esa búsqueda' : ''}.
                                </td>
                            </tr>
                        ) : (
                            vehiculos.data.map((vehiculo) => {
                                const abierto = expandido === vehiculo.id;

                                return (
                                    <Fragment key={vehiculo.id}>
                                        <tr
                                            className={
                                                abierto
                                                    ? 'border-t bg-blue-50/30 dark:bg-primary/15'
                                                    : 'border-t'
                                            }
                                        >
                                            <td className="px-2 py-2">
                                                <BotonIcono
                                                    icono={
                                                        abierto
                                                            ? ChevronDown
                                                            : ChevronRight
                                                    }
                                                    etiqueta={
                                                        abierto
                                                            ? 'Ocultar órdenes'
                                                            : 'Ver órdenes'
                                                    }
                                                    variant="ghost"
                                                    mostrarTexto={false}
                                                    onClick={() =>
                                                        setExpandido(
                                                            abierto
                                                                ? null
                                                                : vehiculo.id,
                                                        )
                                                    }
                                                />
                                            </td>
                                            <td className="px-3 py-2">
                                                {vehiculo.portada_url ? (
                                                    <img
                                                        src={
                                                            vehiculo.portada_url
                                                        }
                                                        alt={`Portada ${vehiculo.patente}`}
                                                        className="h-12 w-16 rounded object-cover"
                                                    />
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-3 py-2 font-medium">
                                                <button
                                                    type="button"
                                                    className="touch-manipulation text-left font-medium text-blue-700 dark:text-primary underline-offset-2 hover:underline"
                                                    onClick={() =>
                                                        setExpandido(
                                                            abierto
                                                                ? null
                                                                : vehiculo.id,
                                                        )
                                                    }
                                                >
                                                    {vehiculo.patente}
                                                </button>
                                            </td>
                                            <td className="px-3 py-2">
                                                {vehiculo.marca}{' '}
                                                {vehiculo.modelo}
                                                {vehiculo.anio
                                                    ? ` (${vehiculo.anio})`
                                                    : ''}
                                            </td>
                                            <td className="px-3 py-2">
                                                {vehiculo.cliente_nombre ?? '—'}
                                            </td>
                                            <td className="px-3 py-2">
                                                {vehiculo.km_actual}
                                            </td>
                                            <td className="px-3 py-2">
                                                <AccionesFila
                                                    editarHref={VehiculoController.edit.url(
                                                        vehiculo.id,
                                                    )}
                                                    archivarAction={
                                                        puedeEditar
                                                            ? VehiculoController.archivar.url(
                                                                  vehiculo.id,
                                                              )
                                                            : undefined
                                                    }
                                                    elemento={`${vehiculo.patente} ${vehiculo.marca} ${vehiculo.modelo}`}
                                                    soloVer={!puedeEditar}
                                                />
                                            </td>
                                        </tr>
                                        {abierto ? (
                                            <tr className="border-t border-blue-100 dark:border-primary/40 bg-muted/60">
                                                <td
                                                    colSpan={columnas}
                                                    className="px-3 py-3"
                                                >
                                                    <HistorialOrdenesVehiculo
                                                        vehiculoId={
                                                            vehiculo.id
                                                        }
                                                        patente={
                                                            vehiculo.patente
                                                        }
                                                        puedeCrearOt={
                                                            puedeCrearOt
                                                        }
                                                        puedeVerImportes={
                                                            puedeVerImportes
                                                        }
                                                    />
                                                </td>
                                            </tr>
                                        ) : null}
                                    </Fragment>
                                );
                            })
                        )}
                    </tbody>
                </table>
            </div>
        </ListadoMaestro>
    );
}

VehiculosIndex.layout = () => ({
    breadcrumbs: [{ title: 'Vehículos', href: index() }],
});
