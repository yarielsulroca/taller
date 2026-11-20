import ComprobanteController from '@/actions/App/Http/Controllers/ComprobanteController';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import EstadoBadge from '@/components/taller/estado-badge';
import Heading from '@/components/heading';
import Paginacion, { enlacesDePaginado } from '@/components/taller/paginacion';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/facturacion';
import { Form, Head, Link } from '@inertiajs/react';
import type { OpcionesMaestros, Paginado } from '@/types';

type ComprobanteListado = {
    id: number;
    fecha: string;
    taller_nombre: string;
    tipo_etiqueta: string;
    emisor: string;
    numero: number | null;
    estado: string;
    estado_etiqueta: string;
    total: string;
};

export default function FacturacionIndex({
    listado,
    filtros,
    opciones,
    puedeCrear,
}: {
    listado: Paginado<ComprobanteListado>;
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
    const buscar = ComprobanteController.index.form();

    return (
        <>
            <Head title="Facturación" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Facturación"
                        description="Comprobantes del taller. La factura fiscal no se duplica."
                    />
                    {puedeCrear ? (
                        <Button asChild>
                            <Link href={ComprobanteController.create.url()}>
                                Nuevo comprobante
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
                        placeholder="Emisor, CUIT o número"
                        aria-label="Buscar"
                    />
                    <CampoSelect
                        name="estado"
                        label=""
                        opciones={opciones.estado_comprobante ?? []}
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
                                <th className="px-3 py-2 font-medium">Tipo</th>
                                <th className="px-3 py-2 font-medium">Emisor</th>
                                <th className="px-3 py-2 font-medium">Número</th>
                                <th className="px-3 py-2 font-medium">Estado</th>
                                <th className="px-3 py-2 text-right font-medium">
                                    Total
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {listado.data.length === 0 ? (
                                <tr>
                                    <td
                                        className="text-muted-foreground px-3 py-6"
                                        colSpan={7}
                                    >
                                        No hay comprobantes
                                        {filtros.q ? ' para esa búsqueda' : ''}.
                                    </td>
                                </tr>
                            ) : (
                                listado.data.map((comprobante) => (
                                    <tr key={comprobante.id} className="border-t">
                                        <td className="px-3 py-2">
                                            {comprobante.fecha}
                                        </td>
                                        <td className="px-3 py-2">
                                            {comprobante.taller_nombre}
                                        </td>
                                        <td className="px-3 py-2">
                                            {comprobante.tipo_etiqueta}
                                        </td>
                                        <td className="px-3 py-2 font-medium">
                                            {comprobante.emisor}
                                        </td>
                                        <td className="px-3 py-2">
                                            {comprobante.numero ?? '—'}
                                        </td>
                                        <td className="px-3 py-2">
                                            <EstadoBadge
                                                estado={comprobante.estado}
                                                etiqueta={
                                                    comprobante.estado_etiqueta
                                                }
                                            />
                                        </td>
                                        <td className="px-3 py-2 text-right">
                                            {comprobante.total}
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

FacturacionIndex.layout = () => ({
    breadcrumbs: [{ title: 'Facturación', href: index() }],
});
