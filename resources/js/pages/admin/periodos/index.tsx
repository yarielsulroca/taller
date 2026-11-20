import PeriodoController from '@/actions/App/Http/Controllers/Admin/PeriodoController';
import BusquedaAutocompletada from '@/components/taller/busqueda-autocompletada';
import ErrorFlash from '@/components/taller/error-flash';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import Paginacion, { enlacesDePaginado } from '@/components/taller/paginacion';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { periodos } from '@/routes/admin';
import { Form, Head, Link, usePage } from '@inertiajs/react';
import type { Paginado } from '@/types';

type PeriodoFila = {
    id: number;
    taller_id: number;
    taller_nombre: string;
    desde: string;
    hasta: string;
    cerrado_por: string;
    cerrado_en: string;
    motivo: string | null;
    vigente: boolean;
    reabierto_por: string | null;
    reabierto_en: string | null;
};

export default function PeriodosIndex({
    listado,
    filtros,
}: {
    listado: Paginado<PeriodoFila>;
    filtros: { taller: number | null; todos: boolean };
}) {
    const { tallerElegido, talleres, flash } = usePage().props;
    const taller = talleres.find((item) => item.id === (filtros.taller ?? tallerElegido));
    const buscar = PeriodoController.index.form();
    const success =
        typeof flash === 'object' &&
        flash !== null &&
        'success' in flash &&
        typeof flash.success === 'string'
            ? flash.success
            : null;

    return (
        <>
            <Head title="Cierre de período" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Cierre de período"
                    description="Bloquea la escritura de movimientos de un taller en un rango de fechas. Un taller cerrado no afecta a los demás."
                />
                <ErrorFlash />
                {success ? (
                    <p className="rounded-lg border border-emerald-200 dark:border-emerald-400/45 bg-emerald-50 dark:bg-emerald-400/15 px-3 py-2 text-sm text-emerald-900 dark:text-emerald-100">
                        {success}
                    </p>
                ) : null}

                <Form
                    {...PeriodoController.store.form()}
                    className="grid max-w-2xl gap-3 rounded-lg border p-4 md:grid-cols-2"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="md:col-span-2">
                                <h2 className="font-medium">Cerrar un período</h2>
                            </div>
                            <BusquedaAutocompletada
                                recurso="talleres"
                                name="taller_id"
                                label="Taller"
                                value={filtros.taller ?? tallerElegido}
                                etiquetaInicial={taller?.razon_social}
                            />
                            <InputError message={errors.taller_id} />
                            <div className="grid gap-2">
                                <Label htmlFor="desde">Desde</Label>
                                <Input
                                    id="desde"
                                    name="desde"
                                    type="date"
                                    required
                                    defaultValue={new Date(
                                        new Date().getFullYear(),
                                        new Date().getMonth(),
                                        1,
                                    )
                                        .toISOString()
                                        .slice(0, 10)}
                                />
                                <InputError message={errors.desde} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="hasta">Hasta</Label>
                                <Input
                                    id="hasta"
                                    name="hasta"
                                    type="date"
                                    required
                                    defaultValue={new Date()
                                        .toISOString()
                                        .slice(0, 10)}
                                />
                                <InputError message={errors.hasta} />
                            </div>
                            <div className="grid gap-2 md:col-span-2">
                                <Label htmlFor="motivo">Motivo (opcional)</Label>
                                <Input id="motivo" name="motivo" />
                            </div>
                            <Button disabled={processing} className="w-fit">
                                Cerrar período
                            </Button>
                        </>
                    )}
                </Form>

                <Form
                    {...buscar}
                    options={{ preserveState: true }}
                    className="flex flex-wrap items-end gap-3"
                >
                    {filtros.taller ? (
                        <input type="hidden" name="taller" value={filtros.taller} />
                    ) : null}
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            name="todos"
                            value="1"
                            defaultChecked={filtros.todos}
                        />
                        Incluir reabiertos
                    </label>
                    <Button type="submit" variant="outline">
                        Aplicar
                    </Button>
                </Form>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-3 py-2 font-medium">Taller</th>
                                <th className="px-3 py-2 font-medium">Desde</th>
                                <th className="px-3 py-2 font-medium">Hasta</th>
                                <th className="px-3 py-2 font-medium">Cerrado por</th>
                                <th className="px-3 py-2 font-medium">Estado</th>
                                <th className="px-3 py-2 font-medium">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            {listado.data.length === 0 ? (
                                <tr>
                                    <td
                                        className="text-muted-foreground px-3 py-6"
                                        colSpan={6}
                                    >
                                        No hay períodos cerrados
                                        {filtros.taller ? ' para ese taller' : ''}.
                                    </td>
                                </tr>
                            ) : (
                                listado.data.map((fila) => (
                                    <tr key={fila.id} className="border-t">
                                        <td className="px-3 py-2 font-medium">
                                            {fila.taller_nombre}
                                        </td>
                                        <td className="px-3 py-2">{fila.desde}</td>
                                        <td className="px-3 py-2">{fila.hasta}</td>
                                        <td className="px-3 py-2">
                                            {fila.cerrado_por}
                                            <span className="text-muted-foreground block text-xs">
                                                {fila.cerrado_en}
                                            </span>
                                        </td>
                                        <td className="px-3 py-2">
                                            {fila.vigente ? (
                                                'Vigente'
                                            ) : (
                                                <>
                                                    Reabierto
                                                    <span className="text-muted-foreground block text-xs">
                                                        {fila.reabierto_por} ·{' '}
                                                        {fila.reabierto_en}
                                                    </span>
                                                </>
                                            )}
                                            {fila.motivo ? (
                                                <span className="text-muted-foreground block text-xs">
                                                    {fila.motivo}
                                                </span>
                                            ) : null}
                                        </td>
                                        <td className="px-3 py-2">
                                            {fila.vigente ? (
                                                <Form
                                                    {...PeriodoController.reabrir.form(
                                                        fila.id,
                                                    )}
                                                    className="flex flex-wrap items-center gap-2"
                                                >
                                                    <Input
                                                        name="motivo"
                                                        placeholder="Motivo"
                                                        className="h-8 w-40"
                                                    />
                                                    <Button
                                                        type="submit"
                                                        size="sm"
                                                        variant="outline"
                                                    >
                                                        Reabrir
                                                    </Button>
                                                </Form>
                                            ) : (
                                                '—'
                                            )}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
                <Paginacion enlaces={enlacesDePaginado(listado)} />
                {!filtros.taller && tallerElegido ? (
                    <p className="text-muted-foreground text-sm">
                        Tip:{' '}
                        <Link
                            href={periodos({ query: { taller: tallerElegido } })}
                            className="underline"
                        >
                            filtrar por el taller elegido
                        </Link>
                        .
                    </p>
                ) : null}
            </div>
        </>
    );
}

PeriodosIndex.layout = () => ({
    breadcrumbs: [{ title: 'Cierre de período', href: periodos() }],
});
