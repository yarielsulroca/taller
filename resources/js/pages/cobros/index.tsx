import CobroController from '@/actions/App/Http/Controllers/CobroController';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import EstadoBadge from '@/components/taller/estado-badge';
import Heading from '@/components/heading';
import Paginacion, { enlacesDePaginado } from '@/components/taller/paginacion';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/cobros';
import { Form, Head, Link } from '@inertiajs/react';
import type { OpcionesMaestros, Paginado } from '@/types';

type MovimientoListado = {
    id: number;
    fecha: string;
    taller_nombre: string;
    contraparte: string;
    orden_numero: string | null;
    medio_etiqueta: string;
    estado: string;
    estado_etiqueta: string;
    monto: string;
    retenciones: string | null;
};

export default function CobrosIndex({
    listado,
    filtros,
    opciones,
    puedeCrear,
    puedeAnular,
}: {
    listado: Paginado<MovimientoListado>;
    filtros: {
        q: string;
        estado: string;
        taller: number | null;
        desde: string | null;
        hasta: string | null;
    };
    opciones: OpcionesMaestros;
    puedeCrear: boolean;
    puedeAnular: boolean;
}) {
    const buscar = CobroController.index.form();

    return (
        <>
            <Head title="Cobros" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Cobros"
                        description="El efectivo queda comprobado. Si no es efectivo, hay que adjuntar el comprobante."
                    />
                    {puedeCrear ? (
                        <Button asChild>
                            <Link href={CobroController.create.url()}>
                                Nuevo cobro
                            </Link>
                        </Button>
                    ) : null}
                </div>
                <ErrorFlash />
                <Form
                    action={buscar.action}
                    method={buscar.method}
                    options={{ preserveState: true }}
                    className="grid gap-3 md:grid-cols-5"
                >
                    <Input
                        name="q"
                        defaultValue={filtros.q}
                        placeholder="Cliente u orden"
                        aria-label="Buscar"
                    />
                    <CampoSelect
                        name="estado"
                        label=""
                        opciones={opciones.estado_movimiento ?? []}
                        defaultValue={filtros.estado}
                        placeholder="Todos los estados"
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
                    {filtros.taller ? (
                        <input type="hidden" name="taller" value={filtros.taller} />
                    ) : null}
                    <Button type="submit" variant="outline">
                        Filtrar
                    </Button>
                </Form>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-3 py-2 font-medium">Fecha</th>
                                <th className="px-3 py-2 font-medium">Taller</th>
                                <th className="px-3 py-2 font-medium">Cliente</th>
                                <th className="px-3 py-2 font-medium">Orden</th>
                                <th className="px-3 py-2 font-medium">Medio</th>
                                <th className="px-3 py-2 font-medium">Estado</th>
                                <th className="px-3 py-2 text-right font-medium">
                                    Monto
                                </th>
                                {puedeAnular ? (
                                    <th className="px-3 py-2 font-medium">
                                        Acciones
                                    </th>
                                ) : null}
                            </tr>
                        </thead>
                        <tbody>
                            {listado.data.length === 0 ? (
                                <tr>
                                    <td
                                        className="text-muted-foreground px-3 py-6"
                                        colSpan={puedeAnular ? 8 : 7}
                                    >
                                        No hay cobros
                                        {filtros.q ? ' para esa búsqueda' : ''}.
                                    </td>
                                </tr>
                            ) : (
                                listado.data.map((cobro) => (
                                    <tr key={cobro.id} className="border-t">
                                        <td className="px-3 py-2">{cobro.fecha}</td>
                                        <td className="px-3 py-2">
                                            {cobro.taller_nombre}
                                        </td>
                                        <td className="px-3 py-2 font-medium">
                                            {cobro.contraparte}
                                        </td>
                                        <td className="px-3 py-2">
                                            {cobro.orden_numero ?? '—'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {cobro.medio_etiqueta}
                                        </td>
                                        <td className="px-3 py-2">
                                            <EstadoBadge
                                                estado={cobro.estado}
                                                etiqueta={cobro.estado_etiqueta}
                                            />
                                        </td>
                                        <td className="px-3 py-2 text-right">
                                            {cobro.monto}
                                            {cobro.retenciones ? (
                                                <span className="text-muted-foreground block text-xs">
                                                    + ret. {cobro.retenciones}
                                                </span>
                                            ) : null}
                                        </td>
                                        {puedeAnular && cobro.estado !== 'anulado' ? (
                                            <td className="px-3 py-2">
                                                <Form
                                                    {...CobroController.anular.form(
                                                        cobro.id,
                                                    )}
                                                >
                                                    <Button
                                                        type="submit"
                                                        variant="ghost"
                                                        size="sm"
                                                    >
                                                        Anular
                                                    </Button>
                                                </Form>
                                            </td>
                                        ) : puedeAnular ? (
                                            <td className="px-3 py-2">—</td>
                                        ) : null}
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

CobrosIndex.layout = () => ({
    breadcrumbs: [{ title: 'Cobros', href: index() }],
});
