import EstadoOtBadge from '@/components/taller/estado-ot-badge';

/** Tono por valor de estado (comprobantes, cobros, pagos, vencimientos). */
const tonoPorEstado: Record<string, string> = {
    pendiente: 'aviso',
    parcial: 'info',
    comprobado: 'ok',
    pagada: 'ok',
    pagado: 'ok',
    cobrado: 'ok',
    cumplido: 'ok',
    vencido: 'peligro',
    anulado: 'cerrado',
    anulada: 'cerrado',
    omitido: 'cerrado',
};

export default function EstadoBadge({
    estado,
    etiqueta,
    className,
}: {
    estado: string;
    etiqueta: string;
    className?: string;
}) {
    return (
        <EstadoOtBadge
            etiqueta={etiqueta}
            tono={tonoPorEstado[estado] ?? 'neutral'}
            className={className}
        />
    );
}
