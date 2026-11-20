import FinanzasController from '@/actions/App/Http/Controllers/FinanzasController';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/finanzas';
import { index as vencimientos } from '@/routes/vencimientos';
import { Form, Head, Link } from '@inertiajs/react';

type Props = {
    kpis: {
        totales: {
            ingresos: string | null;
            egresos: string | null;
            resultado: string | null;
        };
        desglose: {
            taller_id: number;
            taller_nombre: string;
            ingresos: string | null;
            egresos: string | null;
            resultado: string | null;
            cuentas_por_cobrar: string | null;
            cuentas_por_pagar: string | null;
        }[];
    };
    pendientes: {
        me_deben: string | null;
        debo: string | null;
        sin_comprobar: number;
        vencimientos_pendientes: number;
        vencimientos_monto: string | null;
    };
    medios: {
        medio_etiqueta: string;
        ingresos: string | null;
        egresos: string | null;
        saldo: string | null;
    }[];
    filtros: { taller: number | null; desde: string; hasta: string };
    puedeVerImportes: boolean;
};

export default function FinanzasIndex({
    kpis,
    pendientes,
    medios,
    filtros,
    puedeVerImportes,
}: Props) {
    const buscar = FinanzasController.index.form();
    const query = {
        ...(filtros.taller ? { taller: filtros.taller } : {}),
        desde: filtros.desde,
        hasta: filtros.hasta,
    };

    return (
        <>
            <Head title="Finanzas" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Finanzas"
                        description="Caja del período (sólo comprobados) y lo que todavía está pendiente."
                    />
                    {puedeVerImportes ? (
                        <div className="flex flex-wrap gap-2">
                            <Button variant="outline" asChild>
                                <Link
                                    href={FinanzasController.cuentasPorCobrar.url({
                                        query,
                                    })}
                                >
                                    Por cobrar
                                </Link>
                            </Button>
                            <Button variant="outline" asChild>
                                <Link
                                    href={FinanzasController.cuentasPorPagar.url({
                                        query,
                                    })}
                                >
                                    Por pagar
                                </Link>
                            </Button>
                            <Button variant="outline" asChild>
                                <Link href={FinanzasController.iva.url({ query })}>
                                    IVA
                                </Link>
                            </Button>
                            <Button variant="outline" asChild>
                                <a href={FinanzasController.exportar.url({ query })}>
                                    Exportar CSV
                                </a>
                            </Button>
                        </div>
                    ) : null}
                </div>
                <Form
                    action={buscar.action}
                    method={buscar.method}
                    options={{ preserveState: true }}
                    className="flex flex-wrap items-end gap-3"
                >
                    <Input
                        name="desde"
                        type="date"
                        defaultValue={filtros.desde}
                        aria-label="Desde"
                    />
                    <Input
                        name="hasta"
                        type="date"
                        defaultValue={filtros.hasta}
                        aria-label="Hasta"
                    />
                    {filtros.taller ? (
                        <input type="hidden" name="taller" value={filtros.taller} />
                    ) : null}
                    <Button type="submit" variant="outline">
                        Aplicar período
                    </Button>
                </Form>
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <Recuadro titulo="Me deben" valor={pendientes.me_deben} />
                    <Recuadro titulo="Debo a proveedores" valor={pendientes.debo} />
                    <Recuadro
                        titulo="Sin comprobar"
                        valor={String(pendientes.sin_comprobar)}
                    />
                    <Link href={vencimientos({ query })} className="block">
                        <Recuadro
                            titulo={`Vencimientos pendientes (${pendientes.vencimientos_pendientes})`}
                            valor={pendientes.vencimientos_monto}
                        />
                    </Link>
                </div>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-3 py-2 font-medium">Medio</th>
                                <th className="px-3 py-2 font-medium">Ingresos</th>
                                <th className="px-3 py-2 font-medium">Egresos</th>
                                <th className="px-3 py-2 font-medium">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            {medios.map((medio) => (
                                <tr key={medio.medio_etiqueta} className="border-t">
                                    <td className="px-3 py-2 font-medium">
                                        {medio.medio_etiqueta}
                                    </td>
                                    <td className="px-3 py-2">
                                        {medio.ingresos ?? '—'}
                                    </td>
                                    <td className="px-3 py-2">
                                        {medio.egresos ?? '—'}
                                    </td>
                                    <td className="px-3 py-2">{medio.saldo ?? '—'}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                {kpis.desglose.length > 0 ? (
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left">
                                <tr>
                                    <th className="px-3 py-2 font-medium">Taller</th>
                                    <th className="px-3 py-2 font-medium">
                                        Ingresos
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Egresos
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Resultado
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Por cobrar
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Por pagar
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {kpis.desglose.map((fila) => (
                                    <tr key={fila.taller_id} className="border-t">
                                        <td className="px-3 py-2 font-medium">
                                            {fila.taller_nombre}
                                        </td>
                                        <td className="px-3 py-2">
                                            {fila.ingresos ?? '—'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {fila.egresos ?? '—'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {fila.resultado ?? '—'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {fila.cuentas_por_cobrar ?? '—'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {fila.cuentas_por_pagar ?? '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ) : null}
            </div>
        </>
    );
}

function Recuadro({ titulo, valor }: { titulo: string; valor: string | null }) {
    return (
        <div className="rounded-xl border p-4">
            <p className="text-muted-foreground text-sm">{titulo}</p>
            <p className="text-2xl font-semibold">{valor ?? '—'}</p>
        </div>
    );
}

FinanzasIndex.layout = () => ({
    breadcrumbs: [{ title: 'Finanzas', href: index() }],
});
