import PagoController from '@/actions/App/Http/Controllers/PagoController';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import EstadoBadge from '@/components/taller/estado-badge';
import Heading from '@/components/heading';
import Paginacion, { enlacesDePaginado } from '@/components/taller/paginacion';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/pagos';
import { Form, Head, Link } from '@inertiajs/react';
import type { OpcionesMaestros, Paginado } from '@/types';

type MovimientoListado = {
    id: number;
    fecha: string;
    taller_nombre: string;
    contraparte: string;
    naturaleza_etiqueta: string;
    medio_etiqueta: string;
    estado: string;
    estado_etiqueta: string;
    monto: string;
};

export default function PagosIndex({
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
    const buscar = PagoController.index.form();

    return (
        <>
            <Head title="Pagos" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Pagos"
                        description="Proveedor, gasto, adelanto o liquidación. El adelanto se descuenta en la liquidación."
                    />
                    {puedeCrear ? (
                        <Button asChild>
                            <Link href={PagoController.create.url()}>
                                Nuevo pago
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
                        placeholder="Proveedor, trabajador o nota"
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
                                <th className="px-3 py-2 font-medium">A quién</th>
                                <th className="px-3 py-2 font-medium">Tipo</th>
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
                                        No hay pagos
                                        {filtros.q ? ' para esa búsqueda' : ''}.
                                    </td>
                                </tr>
                            ) : (
                                listado.data.map((pago) => (
                                    <tr key={pago.id} className="border-t">
                                        <td className="px-3 py-2">{pago.fecha}</td>
                                        <td className="px-3 py-2">
                                            {pago.taller_nombre}
                                        </td>
                                        <td className="px-3 py-2 font-medium">
                                            {pago.contraparte}
                                        </td>
                                        <td className="px-3 py-2">
                                            {pago.naturaleza_etiqueta}
                                        </td>
                                        <td className="px-3 py-2">
                                            {pago.medio_etiqueta}
                                        </td>
                                        <td className="px-3 py-2">
                                            <EstadoBadge
                                                estado={pago.estado}
                                                etiqueta={pago.estado_etiqueta}
                                            />
                                        </td>
                                        <td className="px-3 py-2 text-right">
                                            {pago.monto}
                                        </td>
                                        {puedeAnular && pago.estado !== 'anulado' ? (
                                            <td className="px-3 py-2">
                                                <Form
                                                    {...PagoController.anular.form(
                                                        pago.id,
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

PagosIndex.layout = () => ({
    breadcrumbs: [{ title: 'Pagos', href: index() }],
});
