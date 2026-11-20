import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';

type Variante = ComponentProps<typeof Button>['variant'];

type Base = {
    icono: LucideIcon;
    etiqueta: string;
    variant?: Variante;
    className?: string;
    /** En tablas: solo icono; el nombre sale al pasar el mouse. */
    mostrarTexto?: boolean;
    disabled?: boolean;
    type?: 'button' | 'submit' | 'reset';
};

type ComoBoton = Base & {
    href?: never;
    onClick?: ComponentProps<'button'>['onClick'];
};

type ComoEnlace = Base & {
    href: string;
    onClick?: never;
};

/**
 * Acción táctil del taller: icono (+ etiqueta opcional) y tooltip con el nombre.
 */
export default function BotonIcono({
    icono: Icono,
    etiqueta,
    variant = 'outline',
    className,
    mostrarTexto = true,
    disabled,
    type = 'button',
    href,
    onClick,
}: ComoBoton | ComoEnlace) {
    const soloIcono = !mostrarTexto;
    const clases = cn(
        'h-12 min-w-12 touch-manipulation gap-1.5 px-3 text-sm sm:h-11',
        soloIcono && 'size-11 min-w-11 px-0 sm:size-10 sm:min-w-10',
        className,
    );

    const contenido: ReactNode = (
        <>
            <Icono className="size-5 shrink-0" aria-hidden />
            {mostrarTexto ? (
                <span className="max-w-[8rem] truncate text-xs font-medium sm:text-sm">
                    {etiqueta}
                </span>
            ) : (
                <span className="sr-only">{etiqueta}</span>
            )}
        </>
    );

    const boton = href ? (
        <Button
            variant={variant}
            className={clases}
            asChild
            disabled={disabled}
        >
            <Link href={href} aria-label={etiqueta} prefetch>
                {contenido}
            </Link>
        </Button>
    ) : (
        <Button
            type={type}
            variant={variant}
            className={clases}
            disabled={disabled}
            aria-label={etiqueta}
            onClick={onClick}
        >
            {contenido}
        </Button>
    );

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <span className="inline-flex">{boton}</span>
            </TooltipTrigger>
            <TooltipContent side="top">{etiqueta}</TooltipContent>
        </Tooltip>
    );
}
