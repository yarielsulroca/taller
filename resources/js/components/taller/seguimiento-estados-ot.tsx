import EstadoOtBadge from '@/components/taller/estado-ot-badge';

type Paso = {
    value: string;
    label: string;
    tono: string;
    fase: 'hecho' | 'actual' | 'pendiente' | 'omitido';
};

export default function SeguimientoEstadosOt({
    flujo,
    estadoEtiqueta,
    estadoTono,
    operativo = false,
}: {
    flujo: Paso[];
    estadoEtiqueta: string;
    estadoTono: string;
    /** Vista del piso: sin pasos de presupuesto/cobranza. */
    operativo?: boolean;
}) {
    const esRama = flujo.length <= 1;

    return (
        <section className="ot-seguimiento rounded-xl border border-blue-100 dark:border-primary/40 bg-[linear-gradient(180deg,#eff6ff_0%,#ffffff_55%)] dark:bg-card dark:bg-none p-4 shadow-sm">
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                        Seguimiento
                    </p>
                    <h2 className="text-base font-semibold text-foreground">
                        Dónde está la orden
                    </h2>
                </div>
                <EstadoOtBadge etiqueta={estadoEtiqueta} tono={estadoTono} />
            </div>

            {esRama ? (
                <p className="text-sm text-muted-foreground">
                    {operativo ? (
                        <>
                            Estado actual:{' '}
                            <strong>{flujo[0]?.label ?? estadoEtiqueta}</strong>.
                            Seguí con las operaciones, evidencias y notas.
                        </>
                    ) : (
                        <>
                            Esta orden está en un estado de rama:{' '}
                            <strong>{estadoEtiqueta}</strong>. Desde acá podés
                            retomar el presupuesto o cancelar, según corresponda.
                        </>
                    )}
                </p>
            ) : (
                <ol className="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
                    {flujo.map((paso, indice) => {
                        const hecho = paso.fase === 'hecho';
                        const actual = paso.fase === 'actual';

                        return (
                            <li
                                key={paso.value}
                                className={[
                                    'rounded-lg border px-2.5 py-2',
                                    actual
                                        ? 'border-blue-300 dark:border-primary/40 bg-blue-50 dark:bg-primary/15'
                                        : hecho
                                          ? 'border-emerald-200 dark:border-emerald-400/45 bg-emerald-50/60 dark:bg-emerald-400/15'
                                          : 'border-border bg-card',
                                ].join(' ')}
                            >
                                <div className="mb-1.5 flex items-center gap-2">
                                    <span
                                        className={[
                                            'flex size-6 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold',
                                            hecho
                                                ? 'bg-emerald-600 text-white'
                                                : actual
                                                  ? 'bg-foreground text-background'
                                                  : 'bg-muted text-muted-foreground',
                                        ].join(' ')}
                                        aria-current={actual ? 'step' : undefined}
                                    >
                                        {hecho ? '✓' : indice + 1}
                                    </span>
                                    <span className="text-[10px] tracking-wide text-muted-foreground uppercase">
                                        {hecho
                                            ? 'Hecho'
                                            : actual
                                              ? 'Ahora'
                                              : 'Sigue'}
                                    </span>
                                </div>
                                <p
                                    className={[
                                        'text-xs leading-snug',
                                        actual
                                            ? 'font-semibold text-foreground'
                                            : hecho
                                              ? 'font-medium text-foreground'
                                              : 'text-muted-foreground',
                                    ].join(' ')}
                                >
                                    {paso.label}
                                </p>
                            </li>
                        );
                    })}
                </ol>
            )}
        </section>
    );
}
