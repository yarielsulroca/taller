import OrdenTrabajoController from '@/actions/App/Http/Controllers/OrdenTrabajoController';
import BotonIcono from '@/components/taller/boton-icono';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import EstadoOtBadge from '@/components/taller/estado-ot-badge';
import Heading from '@/components/heading';
import Paginacion, { enlacesDePaginado } from '@/components/taller/paginacion';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/ordenes';
import { Form, Head } from '@inertiajs/react';
import { CalendarDays, FolderOpen, Plus, Search } from 'lucide-react';
import type { OpcionesMaestros, Paginado } from '@/types';

type OrdenListado = {
    id: number;
    numero: string;
    estado_etiqueta: string;
    estado_tono: string;
    patente: string;
    cliente_nombre: string;
    taller_nombre: string;
    total: string | null;
};

export default function OrdenesIndex({
    listado,
    filtros,
    opciones,
    puedeCrear,
    puedeVerImportes,
}: {
    listado: Paginado<OrdenListado>;
    filtros: {
        q: string;
        estado: string;
        taller: number | null;
        desde: string | null;
        hasta: string | null;
    };
    opciones: OpcionesMaestros;
    puedeCrear: boolean;
    puedeVerImportes: boolean;
}) {
    const buscar = OrdenTrabajoController.index.form();

    return (
        <>
            <Head title="Órdenes" />
            <div className="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Órdenes"
                        description="Seguí el trabajo por estado. Cada orden pertenece a un taller y no cambia de taller."
                    />
                    <div className="flex flex-wrap gap-2">
                        <BotonIcono
                            icono={CalendarDays}
                            etiqueta="Agenda"
                            href={OrdenTrabajoController.agenda.url()}
                        />
                        {puedeCrear ? (
                            <BotonIcono
                                icono={Plus}
                                etiqueta="Nueva orden"
                                variant="default"
                                href={OrdenTrabajoController.create.url()}
                            />
                        ) : null}
                    </div>
                </div>
                <ErrorFlash />
                <Form
                    {...buscar}
                    options={{ preserveState: true }}
                    className="grid gap-3 rounded-xl border border-border bg-card p-3 shadow-sm md:grid-cols-5"
                >
                    <Input
                        name="q"
                        defaultValue={filtros.q}
                        placeholder="Número, patente o cliente"
                        aria-label="Buscar"
                        className="h-12 text-base"
                    />
                    <CampoSelect
                        name="estado"
                        label=""
                        opciones={opciones.estado_ot ?? []}
                        defaultValue={filtros.estado}
                        placeholder="Todos los estados"
                    />
                    <Input
                        name="desde"
                        type="date"
                        defaultValue={filtros.desde ?? ''}
                        aria-label="Desde"
                        className="h-12 text-base"
                    />
                    <Input
                        name="hasta"
                        type="date"
                        defaultValue={filtros.hasta ?? ''}
                        aria-label="Hasta"
                        className="h-12 text-base"
                    />
                    {filtros.taller ? (
                        <input type="hidden" name="taller" value={filtros.taller} />
                    ) : null}
                    <BotonIcono
                        icono={Search}
                        etiqueta="Filtrar"
                        type="submit"
                        variant="outline"
                        className="w-full"
                    />
                </Form>
                <div className="overflow-x-auto rounded-xl border border-border bg-card shadow-sm">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 font-medium">Número</th>
                                <th className="px-4 py-3 font-medium">Taller</th>
                                <th className="px-4 py-3 font-medium">Patente</th>
                                <th className="px-4 py-3 font-medium">Cliente</th>
                                <th className="px-4 py-3 font-medium">Estado</th>
                                {puedeVerImportes ? (
                                    <th className="px-4 py-3 font-medium">
                                        Total
                                    </th>
                                ) : null}
                                <th className="px-4 py-3 font-medium">
                                    Acciones
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {listado.data.length === 0 ? (
                                <tr>
                                    <td
                                        className="px-4 py-8 text-muted-foreground"
                                        colSpan={puedeVerImportes ? 7 : 6}
                                    >
                                        No hay órdenes
                                        {filtros.q ? ' para esa búsqueda' : ''}.
                                    </td>
                                </tr>
                            ) : (
                                listado.data.map((orden) => (
                                    <tr
                                        key={orden.id}
                                        className="border-t border-border hover:bg-muted/60"
                                    >
                                        <td className="px-4 py-3 font-medium whitespace-nowrap text-foreground">
                                            {orden.numero}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {orden.taller_nombre}
                                        </td>
                                        <td className="px-4 py-3 font-mono text-xs tracking-wide text-foreground">
                                            {orden.patente}
                                        </td>
                                        <td className="px-4 py-3">
                                            {orden.cliente_nombre}
                                        </td>
                                        <td className="px-4 py-3">
                                            <EstadoOtBadge
                                                etiqueta={orden.estado_etiqueta}
                                                tono={orden.estado_tono}
                                            />
                                        </td>
                                        {puedeVerImportes ? (
                                            <td className="px-4 py-3 tabular-nums">
                                                {orden.total ?? '—'}
                                            </td>
                                        ) : null}
                                        <td className="px-4 py-3">
                                            <BotonIcono
                                                icono={FolderOpen}
                                                etiqueta="Abrir"
                                                href={OrdenTrabajoController.show.url(
                                                    orden.id,
                                                )}
                                            />
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
                <Paginacion enlaces={enlacesDePaginado(listado)} />
            </div>
        </>
    );
}

OrdenesIndex.layout = () => ({
    breadcrumbs: [{ title: 'Órdenes', href: index() }],
});
