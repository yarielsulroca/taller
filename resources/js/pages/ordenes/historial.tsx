import OrdenTrabajoController from '@/actions/App/Http/Controllers/OrdenTrabajoController';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/ordenes';
import { Form, Head, Link } from '@inertiajs/react';

type OrdenHistorial = {
    id: number;
    numero: string;
    estado_etiqueta: string;
    taller_nombre: string;
    created_at: string | null;
    km_ingreso: number;
    motivo: string;
    diagnostico: string | null;
    total: string | null;
    operaciones: string[];
};

export default function HistorialVehiculo({
    vehiculo,
    ordenes,
    filtros,
}: {
    vehiculo: {
        id: number;
        patente: string;
        marca: string;
        modelo: string;
    };
    ordenes: OrdenHistorial[];
    filtros: { q: string; desde: string | null; hasta: string | null };
}) {
    const buscar = OrdenTrabajoController.historial.form(vehiculo.id);

    return (
        <>
            <Head title={`Historial ${vehiculo.patente}`} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title={`${vehiculo.patente} · ${vehiculo.marca} ${vehiculo.modelo}`}
                    description="Historial de órdenes de este vehículo, con el taller de cada una."
                />
                <Form
                    action={buscar.action}
                    method={buscar.method}
                    className="flex flex-wrap gap-2"
                >
                    <Input
                        name="q"
                        defaultValue={filtros.q}
                        placeholder="Buscar en lo que se le hizo"
                    />
                    <Input
                        name="desde"
                        type="date"
                        defaultValue={filtros.desde ?? ''}
                    />
                    <Input
                        name="hasta"
                        type="date"
                        defaultValue={filtros.hasta ?? ''}
                    />
                    <Button type="submit" variant="outline">
                        Buscar
                    </Button>
                </Form>
                <ul className="grid gap-3">
                    {ordenes.length === 0 ? (
                        <li className="text-muted-foreground text-sm">
                            Este vehículo no tiene órdenes.
                        </li>
                    ) : (
                        ordenes.map((orden) => (
                            <li key={orden.id} className="rounded-lg border p-4">
                                <div className="flex items-start justify-between gap-3">
                                    <div>
                                        <p className="font-medium">
                                            {orden.numero} · {orden.taller_nombre}
                                        </p>
                                        <p className="text-muted-foreground text-sm">
                                            {orden.created_at} · {orden.estado_etiqueta}{' '}
                                            · {orden.km_ingreso} km
                                        </p>
                                        <p className="mt-2 text-sm">{orden.motivo}</p>
                                        {orden.diagnostico ? (
                                            <p className="text-sm">{orden.diagnostico}</p>
                                        ) : null}
                                        {orden.operaciones.length > 0 ? (
                                            <ul className="mt-2 list-inside list-disc text-sm">
                                                {orden.operaciones.map((op) => (
                                                    <li key={op}>{op}</li>
                                                ))}
                                            </ul>
                                        ) : null}
                                        {orden.total ? (
                                            <p className="mt-2 text-sm">
                                                Total {orden.total}
                                            </p>
                                        ) : null}
                                    </div>
                                    <Button variant="outline" size="sm" asChild>
                                        <Link
                                            href={OrdenTrabajoController.show.url(
                                                orden.id,
                                            )}
                                        >
                                            Abrir
                                        </Link>
                                    </Button>
                                </div>
                            </li>
                        ))
                    )}
                </ul>
            </div>
        </>
    );
}

HistorialVehiculo.layout = () => ({
    breadcrumbs: [{ title: 'Órdenes', href: index() }, { title: 'Historial' }],
});
