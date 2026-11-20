/**
 * Tonos legibles en claro, oscuro y "Taller" (poca luz): en oscuro se usa
 * fondo translúcido + texto claro del mismo color para que no se confundan.
 */
const tonos: Record<string, string> = {
    neutral:
        'bg-zinc-100 text-zinc-800 ring-zinc-300 dark:bg-zinc-400/15 dark:text-zinc-100 dark:ring-zinc-400/40',
    info: 'bg-sky-100 text-sky-900 ring-sky-300 dark:bg-sky-400/15 dark:text-sky-100 dark:ring-sky-400/45',
    aviso: 'bg-amber-100 text-amber-950 ring-amber-300 dark:bg-amber-400/15 dark:text-amber-100 dark:ring-amber-400/50',
    trabajo:
        'bg-orange-100 text-orange-950 ring-orange-300 dark:bg-orange-400/15 dark:text-orange-100 dark:ring-orange-400/50',
    ok: 'bg-emerald-100 text-emerald-950 ring-emerald-300 dark:bg-emerald-400/15 dark:text-emerald-100 dark:ring-emerald-400/45',
    peligro:
        'bg-rose-100 text-rose-950 ring-rose-300 dark:bg-rose-400/15 dark:text-rose-100 dark:ring-rose-400/50',
    cerrado:
        'bg-stone-200 text-stone-800 ring-stone-300 dark:bg-stone-400/15 dark:text-stone-200 dark:ring-stone-400/40',
};

const puntos: Record<string, string> = {
    neutral: 'bg-zinc-500 dark:bg-zinc-300',
    info: 'bg-sky-500 dark:bg-sky-300',
    aviso: 'bg-amber-500 dark:bg-amber-300',
    trabajo: 'bg-orange-500 dark:bg-orange-300',
    ok: 'bg-emerald-500 dark:bg-emerald-300',
    peligro: 'bg-rose-500 dark:bg-rose-300',
    cerrado: 'bg-stone-500 dark:bg-stone-300',
};

export default function EstadoOtBadge({
    etiqueta,
    tono = 'neutral',
    className = '',
}: {
    etiqueta: string;
    tono?: string;
    className?: string;
}) {
    const clave = tono in tonos ? tono : 'neutral';

    return (
        <span
            className={`inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-semibold whitespace-nowrap ring-1 ring-inset ${tonos[clave]} ${className}`}
        >
            <span
                aria-hidden="true"
                className={`size-2 shrink-0 rounded-full ${puntos[clave]}`}
            />
            {etiqueta}
        </span>
    );
}
