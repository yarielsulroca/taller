import { cn } from '@/lib/utils';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

const tonos = {
    neutro: 'border-border bg-card',
    ok: 'border-emerald-200 dark:border-emerald-400/45 bg-emerald-50/70 dark:bg-emerald-400/15',
    aviso: 'border-amber-200 dark:border-amber-400/45 bg-amber-50/70 dark:bg-amber-400/15',
    peligro: 'border-rose-200 dark:border-rose-400/45 bg-rose-50/70 dark:bg-rose-400/15',
    info: 'border-sky-200 dark:border-sky-400/45 bg-sky-50/70 dark:bg-sky-400/15',
    primary: 'border-blue-200 dark:border-primary/40 bg-blue-50/60 dark:bg-primary/15',
} as const;

export default function KpiTarjeta({
    titulo,
    valor,
    detalle,
    icono: Icono,
    tono = 'neutro',
    tendencia,
    pie,
    className,
}: {
    titulo: string;
    valor: ReactNode;
    detalle?: ReactNode;
    icono?: LucideIcon;
    tono?: keyof typeof tonos;
    tendencia?: {
        sentido: 'sube' | 'baja' | 'igual';
        texto: string;
        buenoCuandoSube?: boolean;
    } | null;
    pie?: ReactNode;
    className?: string;
}) {
    const bueno =
        tendencia == null
            ? null
            : tendencia.sentido === 'igual'
              ? null
              : tendencia.buenoCuandoSube === false
                ? tendencia.sentido === 'baja'
                : tendencia.sentido === 'sube';

    return (
        <div
            className={cn(
                'flex flex-col gap-2 rounded-2xl border p-4 shadow-sm',
                tonos[tono],
                className,
            )}
        >
            <div className="flex items-start justify-between gap-2">
                <p className="text-sm font-medium text-muted-foreground">{titulo}</p>
                {Icono ? (
                    <span className="rounded-lg bg-white/80 p-2 text-blue-700 dark:text-primary shadow-sm ring-1 ring-blue-100 dark:ring-primary/40 dark:bg-white/10 dark:text-primary dark:ring-border">
                        <Icono className="size-4" aria-hidden />
                    </span>
                ) : null}
            </div>
            <p className="text-2xl font-semibold tracking-tight text-foreground tabular-nums">
                {valor}
            </p>
            {detalle ? (
                <p className="text-xs text-muted-foreground">{detalle}</p>
            ) : null}
            {tendencia ? (
                <p
                    className={cn(
                        'text-xs font-medium',
                        bueno === true && 'text-emerald-700 dark:text-emerald-300',
                        bueno === false && 'text-rose-700 dark:text-rose-300',
                        bueno === null && 'text-muted-foreground',
                    )}
                >
                    {tendencia.sentido === 'sube'
                        ? '▲ '
                        : tendencia.sentido === 'baja'
                          ? '▼ '
                          : '● '}
                    {tendencia.texto}
                </p>
            ) : null}
            {pie ? <div className="mt-auto pt-1">{pie}</div> : null}
        </div>
    );
}
