import FinanzasController from '@/actions/App/Http/Controllers/FinanzasController';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/finanzas';
import { Form, Head, Link } from '@inertiajs/react';

type Cuenta = {
    id: number;
    nombre: string;
    taller_nombre: string;
    saldo: string;
    documentos: number;
};

export default function FinanzasCuentas({
    titulo,
    descripcion,
    tipo,
    listado,
    filtros,
}: {
    titulo: string;
    descripcion: string;
    tipo: 'cobrar' | 'pagar';
    listado: Cuenta[];
    filtros: { q: string; taller: number | null };
}) {
    const buscar =
        tipo === 'cobrar'
            ? FinanzasController.cuentasPorCobrar.form()
            : FinanzasController.cuentasPorPagar.form();

    return (
        <>
            <Head title={titulo} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading title={titulo} description={descripcion} />
                <Form
                    action={buscar.action}
                    method={buscar.method}
                    options={{ preserveState: true }}
                    className="flex flex-wrap gap-3"
                >
                    <Input
                        name="q"
                        defaultValue={filtros.q}
                        placeholder="Nombre"
                        aria-label="Buscar"
                    />
                    {filtros.taller ? (
                        <input type="hidden" name="taller" value={filtros.taller} />
                    ) : null}
                    <Button type="submit" variant="outline">
                        Buscar
                    </Button>
                    <Button variant="ghost" asChild>
                        <Link href={FinanzasController.index.url()}>Volver</Link>
                    </Button>
                </Form>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-3 py-2 font-medium">Nombre</th>
                                <th className="px-3 py-2 font-medium">Taller</th>
                                <th className="px-3 py-2 font-medium">
                                    Documentos
                                </th>
                                <th className="px-3 py-2 font-medium">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            {listado.length === 0 ? (
                                <tr>
                                    <td
                                        className="text-muted-foreground px-3 py-6"
                                        colSpan={4}
                                    >
                                        No hay cuentas
                                        {filtros.q ? ' para esa búsqueda' : ''}.
                                    </td>
                                </tr>
                            ) : (
                                listado.map((cuenta) => (
                                    <tr
                                        key={`${cuenta.taller_nombre}-${cuenta.id}`}
                                        className="border-t"
                                    >
                                        <td className="px-3 py-2 font-medium">
                                            {cuenta.nombre}
                                        </td>
                                        <td className="px-3 py-2">
                                            {cuenta.taller_nombre}
                                        </td>
                                        <td className="px-3 py-2">
                                            {cuenta.documentos}
                                        </td>
                                        <td className="px-3 py-2">{cuenta.saldo}</td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

FinanzasCuentas.layout = () => ({
    breadcrumbs: [
        { title: 'Finanzas', href: index() },
        { title: 'Cuentas', href: index() },
    ],
});
