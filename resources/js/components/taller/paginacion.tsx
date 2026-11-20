import { Link } from '@inertiajs/react';
import type { EnlacePaginacion, Paginado } from '@/types';

export function enlacesDePaginado<T>(paginado: Paginado<T>): EnlacePaginacion[] {
    if (paginado.meta?.links) {
        return paginado.meta.links;
    }

    return Array.isArray(paginado.links) ? paginado.links : [];
}

export default function Paginacion({
    enlaces,
}: {
    enlaces: EnlacePaginacion[];
}) {
    if (enlaces.length <= 3) {
        return null;
    }

    return (
        <nav className="flex flex-wrap gap-1" aria-label="Paginación">
            {enlaces.map((enlace, indice) => {
                const etiqueta = enlace.label
                    .replace('&laquo;', '«')
                    .replace('&raquo;', '»');

                if (enlace.url === null) {
                    return (
                        <span
                            key={`${etiqueta}-${indice}`}
                            className="text-muted-foreground rounded-md px-3 py-1 text-sm"
                        >
                            {etiqueta}
                        </span>
                    );
                }

                return (
                    <Link
                        key={`${etiqueta}-${indice}`}
                        href={enlace.url}
                        preserveState
                        className={
                            enlace.active
                                ? 'bg-primary text-primary-foreground rounded-md px-3 py-1 text-sm'
                                : 'hover:bg-muted rounded-md px-3 py-1 text-sm'
                        }
                    >
                        {etiqueta}
                    </Link>
                );
            })}
        </nav>
    );
}
