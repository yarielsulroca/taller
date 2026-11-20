import AuditoriaController from '@/actions/App/Http/Controllers/Admin/AuditoriaController';
import CampoSelect from '@/components/taller/campo-select';
import Heading from '@/components/heading';
import Paginacion, { enlacesDePaginado } from '@/components/taller/paginacion';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { auditoria } from '@/routes/admin';
import { Form, Head } from '@inertiajs/react';
import type { OpcionesMaestros, Paginado } from '@/types';

type Fila = {
    id: number;
    usuario: string | null;
    usuario_email: string | null;
    roles: string[];
    accion: string;
    accion_etiqueta: string;
    entidad: string;
    entidad_id: number | null;
    motivo: string | null;
    metodo: string | null;
    ruta: string | null;
    status_http: number | null;
    duracion_ms: number | null;
    created_at: string | null;
};

export default function AuditoriaIndex({
    listado,
    filtros,
    opciones,
}: {
    listado: Paginado<Fila>;
    filtros: {
        q: string;
        accion: string;
        entidad: string;
        desde: string | null;
        hasta: string | null;
    };
    opciones: OpcionesMaestros & {
        accion_auditoria: { value: string; label: string }[];
    };
}) {
    const buscar = AuditoriaController.index.form();

    return (
        <>
            <Head title="Auditoría" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Auditoría"
                    description="Libro append-only de escrituras y acciones sensibles. Sólo admin."
                />
                <Form
                    {...buscar}
                    options={{ preserveState: true }}
                    className="grid gap-3 md:grid-cols-6"
                >
                    <Input
                        name="q"
                        defaultValue={filtros.q}
                        placeholder="Usuario, entidad o ruta"
                        aria-label="Buscar"
                    />
                    <CampoSelect
                        name="accion"
                        label=""
                        opciones={opciones.accion_auditoria}
                        defaultValue={filtros.accion}
                        placeholder="Todas las acciones"
                    />
                    <Input
                        name="entidad"
                        defaultValue={filtros.entidad}
                        placeholder="Entidad"
                        aria-label="Entidad"
                    />
                    <Input
                        name="desde"
                        type="date"
                        defaultValue={filtros.desde ?? ''}
                        aria-label="Desde"
                    />
                    <Input
                        name="hasta"
                        type="date"
                        defaultValue={filtros.hasta ?? ''}
                        aria-label="Hasta"
                    />
                    <Button type="submit" variant="outline">
                        Filtrar
                    </Button>
                </Form>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-3 py-2 font-medium">Cuándo</th>
                                <th className="px-3 py-2 font-medium">Quién</th>
                                <th className="px-3 py-2 font-medium">Acción</th>
                                <th className="px-3 py-2 font-medium">Entidad</th>
                                <th className="px-3 py-2 font-medium">Ruta</th>
                                <th className="px-3 py-2 font-medium">Resultado</th>
                            </tr>
                        </thead>
                        <tbody>
                            {listado.data.length === 0 ? (
                                <tr>
                                    <td
                                        className="text-muted-foreground px-3 py-6"
                                        colSpan={6}
                                    >
                                        Todavía no hay registros de auditoría.
                                    </td>
                                </tr>
                            ) : (
                                listado.data.map((fila) => (
                                    <tr key={fila.id} className="border-t align-top">
                                        <td className="px-3 py-2 whitespace-nowrap">
                                            {fila.created_at ?? '—'}
                                            {fila.duracion_ms !== null ? (
                                                <span className="text-muted-foreground block text-xs">
                                                    {fila.duracion_ms} ms
                                                </span>
                                            ) : null}
                                        </td>
                                        <td className="px-3 py-2">
                                            <span className="font-medium">
                                                {fila.usuario ?? 'Sistema'}
                                            </span>
                                            {fila.usuario_email ? (
                                                <span className="text-muted-foreground block text-xs">
                                                    {fila.usuario_email}
                                                </span>
                                            ) : null}
                                        </td>
                                        <td className="px-3 py-2">
                                            {fila.accion_etiqueta}
                                            {fila.motivo ? (
                                                <span className="text-muted-foreground block text-xs">
                                                    {fila.motivo}
                                                </span>
                                            ) : null}
                                        </td>
                                        <td className="px-3 py-2">
                                            {fila.entidad}
                                            {fila.entidad_id !== null
                                                ? ` #${fila.entidad_id}`
                                                : ''}
                                        </td>
                                        <td className="px-3 py-2">
                                            {fila.metodo ? `${fila.metodo} ` : ''}
                                            {fila.ruta ?? '—'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {fila.status_http ?? '—'}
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

AuditoriaIndex.layout = () => ({
    breadcrumbs: [{ title: 'Auditoría', href: auditoria() }],
});
