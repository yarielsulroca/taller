import BotonArchivar from '@/components/taller/boton-archivar';
import BotonIcono from '@/components/taller/boton-icono';
import { Eye, Pencil } from 'lucide-react';

/**
 * Acciones de tabla: Editar (lápiz) y Archivar (cesto), solo icono + tooltip.
 */
export default function AccionesFila({
    editarHref,
    archivarAction,
    elemento,
    soloVer = false,
}: {
    editarHref: string;
    archivarAction?: string;
    elemento: string;
    soloVer?: boolean;
}) {
    return (
        <div className="flex items-center gap-1">
            <BotonIcono
                icono={soloVer ? Eye : Pencil}
                etiqueta={soloVer ? 'Ver' : 'Editar'}
                href={editarHref}
                variant="ghost"
                mostrarTexto={false}
            />
            {archivarAction && !soloVer ? (
                <BotonArchivar
                    action={archivarAction}
                    elemento={elemento}
                />
            ) : null}
        </div>
    );
}
