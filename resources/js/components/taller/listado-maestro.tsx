import { Form, Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { EnlacePaginacion } from '@/types';
import Paginacion from '@/components/taller/paginacion';

export default function ListadoMaestro({
    titulo,
    descripcion,
    q,
    buscar,
    nuevoHref,
    nuevoTexto = 'Nuevo',
    extraAcciones,
    enlaces,
    children,
}: {
    titulo: string;
    descripcion?: string;
    q: string;
    buscar: { action: string; method: 'get' };
    nuevoHref?: string;
    nuevoTexto?: string;
    extraAcciones?: ReactNode;
    enlaces?: EnlacePaginacion[];
    children: ReactNode;
}) {
    return (
        <>
            <Head title={titulo} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading title={titulo} description={descripcion} />
                    <div className="flex flex-wrap gap-2">
                        {extraAcciones}
                        {nuevoHref ? (
                            <Button asChild>
                                <Link href={nuevoHref}>{nuevoTexto}</Link>
                            </Button>
                        ) : null}
                    </div>
                </div>

                <Form
                    action={buscar.action}
                    method={buscar.method}
                    options={{ preserveState: true }}
                    className="flex max-w-md gap-2"
                >
                    <Input
                        name="q"
                        defaultValue={q}
                        placeholder="Buscar por nombre"
                        aria-label="Buscar"
                    />
                    <Button type="submit" variant="outline">
                        Buscar
                    </Button>
                </Form>

                {children}

                {enlaces ? <Paginacion enlaces={enlaces} /> : null}
            </div>
        </>
    );
}
