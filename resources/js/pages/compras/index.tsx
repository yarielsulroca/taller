import CompraController from '@/actions/App/Http/Controllers/CompraController';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import Heading from '@/components/heading';
import Paginacion, { enlacesDePaginado } from '@/components/taller/paginacion';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/compras';
import { Form, Head, Link } from '@inertiajs/react';
import type { OpcionesMaestros, Paginado } from '@/types';

type CompraListado = {
    id: number;
    fecha: string;
    taller_nombre: string;
    proveedor_nombre: string;
    orden_numero: string | null;
    estado_pago_etiqueta: string;
    total: string;
    pagado: string;
};

export default function ComprasIndex({
    listado,
    filtros,
    opciones,
    puedeCrear,
}: {
    listado: Paginado<CompraListado>;
    filtros: {
        q: string;
        estado: string;
        taller: number | null;
        desde: string | null;
        hasta: string | null;
    };
    opciones: OpcionesMaestros;
    puedeCrear: boolean;
}) {
    const buscar = CompraController.index.form();

    return (
        <>
            <Head title="Compras" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Compras"
                        description="Cada compra queda en un taller. Si hay orden, tiene que ser de ese taller."
                    />
                    {puedeCrear ? (
                        <Button asChild>
                            <Link href={CompraController.create.url()}>
                                Nueva compra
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
                        placeholder="Proveedor o CUIT"
                        aria-label="Buscar"
                    />
                    <CampoSelect
                        name="estado"
                        label=""
                        opciones={opciones.estado_pago ?? []}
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
                                <th className="px-3 py-2 font-medium">Proveedor</th>
                                <th className="px-3 py-2 font-medium">Orden</th>
                                <th className="px-3 py-2 font-medium">Estado</th>
                                <th className="px-3 py-2 font-medium">Total</th>
                                <th className="px-3 py-2 font-medium">Pagado</th>
                            </tr>
                        </thead>
                        <tbody>
                            {listado.data.length === 0 ? (
                                <tr>
                                    <td
                                        className="text-muted-foreground px-3 py-6"
                                        colSpan={7}
                                    >
                                        No hay compras
                                        {filtros.q ? ' para esa búsqueda' : ''}.
                                    </td>
                                </tr>
                            ) : (
                                listado.data.map((compra) => (
                                    <tr key={compra.id} className="border-t">
                                        <td className="px-3 py-2">{compra.fecha}</td>
                                        <td className="px-3 py-2">
                                            {compra.taller_nombre}
                                        </td>
                                        <td className="px-3 py-2 font-medium">
                                            {compra.proveedor_nombre}
                                        </td>
                                        <td className="px-3 py-2">
                                            {compra.orden_numero ?? '—'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {compra.estado_pago_etiqueta}
                                        </td>
                                        <td className="px-3 py-2">{compra.total}</td>
                                        <td className="px-3 py-2">{compra.pagado}</td>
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

ComprasIndex.layout = () => ({
    breadcrumbs: [{ title: 'Compras', href: index() }],
});
