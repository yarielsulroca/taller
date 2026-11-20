import FinanzasController from '@/actions/App/Http/Controllers/FinanzasController';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/finanzas';
import { Form, Head, Link } from '@inertiajs/react';

export default function FinanzasIva({
    iva,
    filtros,
}: {
    iva: {
        debito: string;
        credito: string;
        resultado: string;
        desglose: {
            taller_id: number;
            taller_nombre: string;
            debito: string;
            credito: string;
            resultado: string;
        }[];
    };
    filtros: { taller: number | null; desde: string; hasta: string };
}) {
    const buscar = FinanzasController.iva.form();

    return (
        <>
            <Head title="IVA del período" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="IVA del período"
                    description="Débito fiscal de ventas menos crédito fiscal de compras. Sólo fiscales no anulados."
                />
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
                    <Button variant="ghost" asChild>
                        <Link href={FinanzasController.index.url()}>Volver</Link>
                    </Button>
                </Form>
                <div className="grid gap-3 sm:grid-cols-3">
                    <div className="rounded-xl border p-4">
                        <p className="text-muted-foreground text-sm">Débito</p>
                        <p className="text-2xl font-semibold">{iva.debito}</p>
                    </div>
                    <div className="rounded-xl border p-4">
                        <p className="text-muted-foreground text-sm">Crédito</p>
                        <p className="text-2xl font-semibold">{iva.credito}</p>
                    </div>
                    <div className="rounded-xl border p-4">
                        <p className="text-muted-foreground text-sm">Resultado</p>
                        <p className="text-2xl font-semibold">{iva.resultado}</p>
                    </div>
                </div>
                {iva.desglose.length > 0 ? (
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left">
                                <tr>
                                    <th className="px-3 py-2 font-medium">Taller</th>
                                    <th className="px-3 py-2 font-medium">Débito</th>
                                    <th className="px-3 py-2 font-medium">
                                        Crédito
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Resultado
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {iva.desglose.map((fila) => (
                                    <tr key={fila.taller_id} className="border-t">
                                        <td className="px-3 py-2 font-medium">
                                            {fila.taller_nombre}
                                        </td>
                                        <td className="px-3 py-2">{fila.debito}</td>
                                        <td className="px-3 py-2">{fila.credito}</td>
                                        <td className="px-3 py-2">
                                            {fila.resultado}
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

FinanzasIva.layout = () => ({
    breadcrumbs: [
        { title: 'Finanzas', href: index() },
        { title: 'IVA', href: FinanzasController.iva() },
    ],
});
