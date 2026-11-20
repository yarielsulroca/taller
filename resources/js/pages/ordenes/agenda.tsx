import OrdenTrabajoController from '@/actions/App/Http/Controllers/OrdenTrabajoController';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/ordenes';
import { Head, Link } from '@inertiajs/react';

type OrdenAgenda = {
    id: number;
    numero: string;
    estado_etiqueta: string;
    patente: string;
    cliente_nombre: string;
    taller_nombre: string;
    motivo: string;
};

export default function AgendaOrdenes({ ordenes }: { ordenes: OrdenAgenda[] }) {
    return (
        <>
            <Head title="Agenda del día" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Agenda del día"
                    description="Órdenes de hoy en diagnóstico o en taller."
                />
                <ul className="divide-y rounded-lg border">
                    {ordenes.length === 0 ? (
                        <li className="text-muted-foreground px-3 py-6 text-sm">
                            No hay órdenes para hoy.
                        </li>
                    ) : (
                        ordenes.map((orden) => (
                            <li
                                key={orden.id}
                                className="flex items-center justify-between gap-3 px-3 py-3"
                            >
                                <div>
                                    <p className="font-medium">
                                        {orden.numero} · {orden.patente}
                                    </p>
                                    <p className="text-muted-foreground text-sm">
                                        {orden.cliente_nombre} · {orden.taller_nombre}{' '}
                                        · {orden.estado_etiqueta}
                                    </p>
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
                            </li>
                        ))
                    )}
                </ul>
            </div>
        </>
    );
}

AgendaOrdenes.layout = () => ({
    breadcrumbs: [
        { title: 'Órdenes', href: index() },
        { title: 'Agenda', href: OrdenTrabajoController.agenda() },
    ],
});
