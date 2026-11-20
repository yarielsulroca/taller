import NotificacionController from '@/actions/App/Http/Controllers/NotificacionController';
import BotonIcono from '@/components/taller/boton-icono';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/notificaciones';
import { Form, Head, Link } from '@inertiajs/react';
import { ArrowRight, Check } from 'lucide-react';

type Aviso = {
    id: number;
    tipo: string;
    titulo: string;
    mensaje: string;
    severidad: string;
    url: string | null;
    leida: boolean;
    created_at: string | null;
};

export default function NotificacionesIndex({
    listado,
    filtros,
}: {
    listado: Aviso[];
    filtros: { no_leidas: boolean; q: string };
}) {
    return (
        <>
            <Head title="Notificaciones" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Notificaciones"
                    description="Los avisos se guardan y llegan en vivo. Tocá Ir para abrir el caso."
                />
                <div className="flex flex-wrap gap-2">
                    <Button
                        variant={filtros.no_leidas ? 'outline' : 'default'}
                        asChild
                    >
                        <Link
                            href={index.url({
                                query: { q: filtros.q || undefined },
                            })}
                        >
                            Todas
                        </Link>
                    </Button>
                    <Button
                        variant={filtros.no_leidas ? 'default' : 'outline'}
                        asChild
                    >
                        <Link
                            href={index.url({
                                query: {
                                    no_leidas: 1,
                                    q: filtros.q || undefined,
                                },
                            })}
                        >
                            Sin leer
                        </Link>
                    </Button>
                    <Form
                        {...NotificacionController.index.form()}
                        options={{ preserveState: true }}
                        className="flex flex-1 gap-2"
                    >
                        {filtros.no_leidas ? (
                            <input type="hidden" name="no_leidas" value="1" />
                        ) : null}
                        <Input
                            name="q"
                            defaultValue={filtros.q}
                            placeholder="Buscar por nombre o texto"
                            aria-label="Buscar avisos"
                        />
                        <Button type="submit" variant="outline">
                            Buscar
                        </Button>
                    </Form>
                </div>
                <ul className="divide-y rounded-lg border">
                    {listado.length === 0 ? (
                        <li className="text-muted-foreground p-4 text-sm">
                            No hay avisos
                            {filtros.no_leidas ? ' sin leer' : ''}.
                        </li>
                    ) : (
                        listado.map((aviso) => (
                            <li
                                key={aviso.id}
                                className="flex flex-wrap items-start justify-between gap-3 p-4"
                            >
                                <div className="min-w-0 flex-1 space-y-1">
                                    <p className="font-medium text-foreground">
                                        {aviso.titulo}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {aviso.mensaje}
                                    </p>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    {aviso.url ? (
                                        <BotonIcono
                                            icono={ArrowRight}
                                            etiqueta="Ir"
                                            href={aviso.url}
                                            variant="default"
                                        />
                                    ) : null}
                                    {aviso.leida ? (
                                        <span className="text-xs text-muted-foreground">
                                            Leída
                                        </span>
                                    ) : (
                                        <Form
                                            {...NotificacionController.leer.form(
                                                aviso.id,
                                            )}
                                            options={{ preserveScroll: true }}
                                        >
                                            <BotonIcono
                                                icono={Check}
                                                etiqueta="Leída"
                                                type="submit"
                                                variant="outline"
                                            />
                                        </Form>
                                    )}
                                </div>
                            </li>
                        ))
                    )}
                </ul>
            </div>
        </>
    );
}

NotificacionesIndex.layout = () => ({
    breadcrumbs: [{ title: 'Notificaciones', href: index() }],
});
