import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Head } from '@inertiajs/react';

type ItemImpresion = {
    id: number;
    descripcion: string;
    cantidad: string;
    tipo_etiqueta: string;
    precio_unitario: string | null;
    subtotal: string | null;
};

type OrdenImpresion = {
    numero: string;
    motivo: string;
    diagnostico: string | null;
    patente: string;
    cliente_nombre: string;
    taller_nombre: string;
    taller_cuit: string;
    taller_logo_url: string | null;
    km_ingreso: number;
    total: string | null;
    presupuesto_vigente_hasta: string | null;
    items: ItemImpresion[];
};

function pesos(valor: string | null): string {
    if (valor === null || valor === '') {
        return '—';
    }

    const numero = Number(valor);

    if (Number.isNaN(numero)) {
        return valor;
    }

    return new Intl.NumberFormat('es-AR', {
        style: 'currency',
        currency: 'ARS',
        minimumFractionDigits: 2,
    }).format(numero);
}

function cantidad(valor: string): string {
    const numero = Number(valor);

    if (Number.isNaN(numero)) {
        return valor;
    }

    return new Intl.NumberFormat('es-AR', {
        maximumFractionDigits: 2,
    }).format(numero);
}

export default function ImpresionOrden({
    orden,
    tipo,
}: {
    orden: OrdenImpresion;
    tipo: 'ot' | 'presupuesto';
}) {
    const titulo =
        tipo === 'presupuesto'
            ? `Presupuesto ${orden.numero}`
            : `Orden de trabajo ${orden.numero}`;

    return (
        <>
            <Head title={titulo} />
            <div
                data-documento
                className="mx-auto flex max-w-3xl flex-col gap-6 bg-white p-6 text-zinc-900 md:p-8 print:max-w-none print:p-0"
            >
                <div className="flex items-start justify-between gap-4">
                    <div className="flex items-start gap-3">
                        {orden.taller_logo_url ? (
                            <img
                                src={orden.taller_logo_url}
                                alt={orden.taller_nombre}
                                className="h-14 w-14 shrink-0 rounded-md border border-zinc-200 bg-white object-contain p-1"
                            />
                        ) : null}
                        <Heading
                            title={orden.taller_nombre}
                            description={`CUIT ${orden.taller_cuit}`}
                        />
                    </div>
                    <Button
                        className="print:hidden"
                        onClick={() => window.print()}
                    >
                        Imprimir
                    </Button>
                </div>

                <p className="text-lg font-semibold text-blue-900">{titulo}</p>

                <dl className="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-zinc-500">Vehículo</dt>
                        <dd className="font-medium">
                            {orden.patente} ·{' '}
                            {orden.km_ingreso.toLocaleString('es-AR')} km
                        </dd>
                    </div>
                    <div>
                        <dt className="text-zinc-500">Cliente</dt>
                        <dd className="font-medium">{orden.cliente_nombre}</dd>
                    </div>
                    <div className="sm:col-span-2">
                        <dt className="text-zinc-500">Motivo</dt>
                        <dd className="font-medium">{orden.motivo}</dd>
                    </div>
                    {orden.diagnostico ? (
                        <div className="sm:col-span-2">
                            <dt className="text-zinc-500">Diagnóstico</dt>
                            <dd className="font-medium">{orden.diagnostico}</dd>
                        </div>
                    ) : null}
                    {orden.presupuesto_vigente_hasta ? (
                        <div>
                            <dt className="text-zinc-500">Vigencia</dt>
                            <dd className="font-medium">
                                Hasta {orden.presupuesto_vigente_hasta}
                            </dd>
                        </div>
                    ) : null}
                </dl>

                <div className="overflow-x-auto rounded-lg border border-zinc-200">
                    <table className="w-full min-w-[36rem] border-collapse text-sm">
                        <thead>
                            <tr className="bg-blue-50 text-left text-zinc-700">
                                <th className="border-b border-zinc-200 px-3 py-2.5 font-semibold">
                                    Operación
                                </th>
                                <th className="border-b border-zinc-200 px-3 py-2.5 font-semibold">
                                    Tipo
                                </th>
                                <th className="border-b border-zinc-200 px-3 py-2.5 text-right font-semibold">
                                    Cant.
                                </th>
                                <th className="border-b border-zinc-200 px-3 py-2.5 text-right font-semibold">
                                    Precio
                                </th>
                                <th className="border-b border-zinc-200 px-3 py-2.5 text-right font-semibold">
                                    Subtotal
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {orden.items.map((item) => (
                                <tr
                                    key={item.id}
                                    className="border-b border-zinc-100 last:border-b-0"
                                >
                                    <td className="px-3 py-2.5 align-top">
                                        {item.descripcion}
                                    </td>
                                    <td className="px-3 py-2.5 align-top text-zinc-600">
                                        {item.tipo_etiqueta}
                                    </td>
                                    <td className="px-3 py-2.5 text-right align-top tabular-nums">
                                        {cantidad(item.cantidad)}
                                    </td>
                                    <td className="px-3 py-2.5 text-right align-top tabular-nums">
                                        {pesos(item.precio_unitario)}
                                    </td>
                                    <td className="px-3 py-2.5 text-right align-top font-medium tabular-nums">
                                        {pesos(item.subtotal)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {orden.total ? (
                    <p className="text-right text-lg font-semibold tabular-nums text-blue-950">
                        Total {pesos(orden.total)}
                    </p>
                ) : null}
            </div>
        </>
    );
}
