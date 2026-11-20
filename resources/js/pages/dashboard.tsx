import DashboardController from '@/actions/App/Http/Controllers/DashboardController';
import FinanzasController from '@/actions/App/Http/Controllers/FinanzasController';
import KpiTarjeta from '@/components/taller/kpi-tarjeta';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as vencimientosIndex } from '@/routes/vencimientos';
import { Form, Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowDownRight,
    ArrowUpRight,
    Banknote,
    CheckCircle2,
    ClipboardList,
    Info,
    Receipt,
    Scale,
    TrendingUp,
    Wallet,
} from 'lucide-react';
import { useMemo } from 'react';

type Variacion = {
    actual: string;
    anterior: string;
    delta: string;
    delta_pct: number | null;
    sentido: 'sube' | 'baja' | 'igual';
};

type Props = {
    kpis: {
        totales: {
            ingresos: string | null;
            egresos: string | null;
            resultado: string | null;
            cuentas_por_cobrar: string | null;
            cuentas_por_pagar: string | null;
            ot_abiertas: number;
            movimientos_pendientes: number;
            vencimientos_pendientes: number;
        };
        desglose: {
            taller_id: number;
            taller_nombre: string;
            ingresos: string | null;
            egresos: string | null;
            resultado: string | null;
            cuentas_por_cobrar: string | null;
            cuentas_por_pagar: string | null;
        }[];
    };
    pendientes: {
        me_deben: string | null;
        debo: string | null;
        sin_comprobar: number;
        vencimientos_pendientes: number;
        vencimientos_monto: string | null;
    };
    medios: {
        medio_etiqueta: string;
        ingresos: string | null;
        egresos: string | null;
        saldo: string | null;
    }[];
    iva: {
        debito: string;
        credito: string;
        resultado: string;
    } | null;
    comparacion: {
        desde_anterior: string;
        hasta_anterior: string;
        ingresos: Variacion;
        egresos: Variacion;
        resultado: Variacion;
    } | null;
    serie: {
        mes: string;
        etiqueta: string;
        ingresos: string;
        egresos: string;
        resultado: string;
        ingresos_centavos: number;
        egresos_centavos: number;
        resultado_centavos: number;
    }[] | null;
    alertas: {
        clave: string;
        tono: 'ok' | 'aviso' | 'peligro' | 'info';
        titulo: string;
        detalle: string;
    }[];
    filtros: { taller: number | null; desde: string; hasta: string };
    puedeVerImportes: boolean;
};

function textoTendencia(v: Variacion): string {
    if (v.delta_pct === null) {
        return v.sentido === 'igual'
            ? 'Sin cambio vs período anterior'
            : `Δ ${v.delta} vs período anterior`;
    }

    const signo = v.delta_pct > 0 ? '+' : '';

    return `${signo}${v.delta_pct}% vs período anterior`;
}

function tonoAlerta(tono: string) {
    return {
        ok: 'border-emerald-200 dark:border-emerald-400/45 bg-emerald-50 dark:bg-emerald-400/15 text-emerald-900 dark:text-emerald-100',
        aviso: 'border-amber-200 dark:border-amber-400/45 bg-amber-50 dark:bg-amber-400/15 text-amber-950 dark:text-amber-100',
        peligro: 'border-rose-200 dark:border-rose-400/45 bg-rose-50 dark:bg-rose-400/15 text-rose-950 dark:text-rose-100',
        info: 'border-sky-200 dark:border-sky-400/45 bg-sky-50 dark:bg-sky-400/15 text-sky-950 dark:text-sky-100',
    }[tono] ?? 'border-border bg-muted/50 text-foreground';
}

function iconoAlerta(tono: string) {
    if (tono === 'ok') {
        return CheckCircle2;
    }

    if (tono === 'peligro' || tono === 'aviso') {
        return AlertTriangle;
    }

    return Info;
}

export default function Dashboard({
    kpis,
    pendientes,
    medios,
    iva,
    comparacion,
    serie,
    alertas,
    filtros,
    puedeVerImportes,
}: Props) {
    const buscar = DashboardController.form();
    const query = {
        ...(filtros.taller ? { taller: filtros.taller } : {}),
        desde: filtros.desde,
        hasta: filtros.hasta,
    };

    const maxSerie = useMemo(() => {
        if (!serie?.length) {
            return 1;
        }

        return Math.max(
            1,
            ...serie.flatMap((punto) => [
                Math.abs(punto.ingresos_centavos),
                Math.abs(punto.egresos_centavos),
            ]),
        );
    }, [serie]);

    const resultadoTono =
        !puedeVerImportes || kpis.totales.resultado == null
            ? 'neutro'
            : kpis.totales.resultado.startsWith('-')
              ? 'peligro'
              : 'ok';

    const ivaTono =
        iva == null
            ? 'neutro'
            : iva.resultado.startsWith('-')
              ? 'ok'
              : iva.resultado === '0.00'
                ? 'aviso'
                : 'peligro';

    const mediosConMovimiento = medios.filter(
        (m) =>
            (m.ingresos != null && m.ingresos !== '0.00') ||
            (m.egresos != null && m.egresos !== '0.00'),
    );

    return (
        <>
            <Head title="Panel" />
            <div className="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Panel contable"
                        description="Caja comprobada del período, posición fiscal y alertas. Los pendientes no suman."
                    />
                    {puedeVerImportes ? (
                        <div className="flex flex-wrap gap-2">
                            <Button variant="outline" asChild>
                                <Link
                                    href={FinanzasController.index.url({
                                        query,
                                    })}
                                >
                                    Finanzas
                                </Link>
                            </Button>
                            <Button variant="outline" asChild>
                                <Link
                                    href={FinanzasController.cuentasPorCobrar.url(
                                        { query },
                                    )}
                                >
                                    Por cobrar
                                </Link>
                            </Button>
                            <Button variant="outline" asChild>
                                <Link
                                    href={FinanzasController.cuentasPorPagar.url(
                                        { query },
                                    )}
                                >
                                    Por pagar
                                </Link>
                            </Button>
                            <Button variant="outline" asChild>
                                <Link
                                    href={FinanzasController.iva.url({ query })}
                                >
                                    IVA
                                </Link>
                            </Button>
                            <Button variant="outline" asChild>
                                <Link href={vencimientosIndex()}>
                                    Vencimientos
                                </Link>
                            </Button>
                        </div>
                    ) : null}
                </div>

                <Form
                    action={buscar.action}
                    method={buscar.method}
                    options={{ preserveState: true }}
                    className="flex flex-wrap items-end gap-3 rounded-2xl border border-blue-100 dark:border-primary/40 bg-gradient-to-br from-blue-50/80 dark:from-primary/15 to-white dark:to-card p-4 shadow-sm"
                >
                    <div className="grid gap-1">
                        <label
                            htmlFor="desde"
                            className="text-xs font-medium text-muted-foreground"
                        >
                            Desde
                        </label>
                        <Input
                            id="desde"
                            name="desde"
                            type="date"
                            defaultValue={filtros.desde}
                            className="h-12"
                        />
                    </div>
                    <div className="grid gap-1">
                        <label
                            htmlFor="hasta"
                            className="text-xs font-medium text-muted-foreground"
                        >
                            Hasta
                        </label>
                        <Input
                            id="hasta"
                            name="hasta"
                            type="date"
                            defaultValue={filtros.hasta}
                            className="h-12"
                        />
                    </div>
                    {filtros.taller ? (
                        <input
                            type="hidden"
                            name="taller"
                            value={filtros.taller}
                        />
                    ) : null}
                    <Button
                        type="submit"
                        className="h-12 touch-manipulation"
                    >
                        Aplicar período
                    </Button>
                </Form>

                {alertas.length > 0 ? (
                    <section className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                        {alertas.map((alerta) => {
                            const Icono = iconoAlerta(alerta.tono);

                            return (
                                <div
                                    key={alerta.clave}
                                    className={cn(
                                        'flex gap-3 rounded-xl border px-3 py-3 text-sm',
                                        tonoAlerta(alerta.tono),
                                    )}
                                >
                                    <Icono className="mt-0.5 size-4 shrink-0" />
                                    <div>
                                        <p className="font-medium">
                                            {alerta.titulo}
                                        </p>
                                        <p className="text-xs opacity-80">
                                            {alerta.detalle}
                                        </p>
                                    </div>
                                </div>
                            );
                        })}
                    </section>
                ) : null}

                <section className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <KpiTarjeta
                        titulo="Ingresos"
                        icono={ArrowUpRight}
                        tono="primary"
                        valor={
                            puedeVerImportes
                                ? (kpis.totales.ingresos ?? '—')
                                : '—'
                        }
                        tendencia={
                            comparacion
                                ? {
                                      sentido: comparacion.ingresos.sentido,
                                      texto: textoTendencia(
                                          comparacion.ingresos,
                                      ),
                                      buenoCuandoSube: true,
                                  }
                                : null
                        }
                    />
                    <KpiTarjeta
                        titulo="Egresos"
                        icono={ArrowDownRight}
                        tono="aviso"
                        valor={
                            puedeVerImportes
                                ? (kpis.totales.egresos ?? '—')
                                : '—'
                        }
                        tendencia={
                            comparacion
                                ? {
                                      sentido: comparacion.egresos.sentido,
                                      texto: textoTendencia(
                                          comparacion.egresos,
                                      ),
                                      buenoCuandoSube: false,
                                  }
                                : null
                        }
                    />
                    <KpiTarjeta
                        titulo="Resultado"
                        icono={TrendingUp}
                        tono={resultadoTono}
                        valor={
                            puedeVerImportes
                                ? (kpis.totales.resultado ?? '—')
                                : '—'
                        }
                        tendencia={
                            comparacion
                                ? {
                                      sentido: comparacion.resultado.sentido,
                                      texto: textoTendencia(
                                          comparacion.resultado,
                                      ),
                                      buenoCuandoSube: true,
                                  }
                                : null
                        }
                        detalle={
                            comparacion
                                ? `Período anterior: ${comparacion.desde_anterior} → ${comparacion.hasta_anterior}`
                                : 'Sólo movimientos comprobados'
                        }
                    />
                </section>

                <section className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <KpiTarjeta
                        titulo="Por cobrar"
                        icono={Wallet}
                        tono="info"
                        valor={
                            puedeVerImportes
                                ? (kpis.totales.cuentas_por_cobrar ?? '—')
                                : '—'
                        }
                        detalle="OT abiertas con saldo"
                        pie={
                            puedeVerImportes ? (
                                <Link
                                    href={FinanzasController.cuentasPorCobrar.url(
                                        { query },
                                    )}
                                    className="text-xs font-medium text-blue-700 dark:text-primary hover:underline"
                                >
                                    Ver cartera →
                                </Link>
                            ) : null
                        }
                    />
                    <KpiTarjeta
                        titulo="Por pagar"
                        icono={Banknote}
                        tono="aviso"
                        valor={
                            puedeVerImportes
                                ? (kpis.totales.cuentas_por_pagar ?? '—')
                                : '—'
                        }
                        detalle="Compras pendientes / parciales"
                        pie={
                            puedeVerImportes ? (
                                <Link
                                    href={FinanzasController.cuentasPorPagar.url(
                                        { query },
                                    )}
                                    className="text-xs font-medium text-blue-700 dark:text-primary hover:underline"
                                >
                                    Ver proveedores →
                                </Link>
                            ) : null
                        }
                    />
                    <KpiTarjeta
                        titulo="OT abiertas"
                        icono={ClipboardList}
                        tono="info"
                        valor={String(kpis.totales.ot_abiertas)}
                        detalle="Trabajo en curso (sin cerrar/cancelar)"
                    />
                    <KpiTarjeta
                        titulo="Vencimientos"
                        icono={Receipt}
                        tono={
                            pendientes.vencimientos_pendientes > 0
                                ? 'peligro'
                                : 'ok'
                        }
                        valor={String(pendientes.vencimientos_pendientes)}
                        detalle={
                            puedeVerImportes && pendientes.vencimientos_monto
                                ? `Estimado ${pendientes.vencimientos_monto}`
                                : 'Gastos fijos y sueldos'
                        }
                        pie={
                            <Link
                                href={vencimientosIndex()}
                                className="text-xs font-medium text-blue-700 dark:text-primary hover:underline"
                            >
                                Ir a vencimientos →
                            </Link>
                        }
                    />
                </section>

                {puedeVerImportes && iva ? (
                    <section className="grid gap-3 rounded-2xl border border-blue-100 dark:border-primary/40 bg-card p-4 shadow-sm lg:grid-cols-4">
                        <div className="lg:col-span-1">
                            <h2 className="flex items-center gap-2 text-base font-semibold text-foreground">
                                <Scale className="size-4 text-blue-700 dark:text-primary" />
                                Impuestos (IVA)
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Débito de ventas menos crédito de compras del
                                período.
                            </p>
                            <Link
                                href={FinanzasController.iva.url({ query })}
                                className="mt-3 inline-block text-sm font-medium text-blue-700 dark:text-primary hover:underline"
                            >
                                Detalle IVA →
                            </Link>
                        </div>
                        <KpiTarjeta
                            titulo="IVA débito"
                            valor={iva.debito}
                            detalle="Ventas / facturas del taller"
                            tono="primary"
                        />
                        <KpiTarjeta
                            titulo="IVA crédito"
                            valor={iva.credito}
                            detalle="Compras fiscales"
                            tono="info"
                        />
                        <KpiTarjeta
                            titulo="Posición IVA"
                            valor={iva.resultado}
                            detalle={
                                iva.resultado.startsWith('-')
                                    ? 'A favor (crédito > débito)'
                                    : iva.resultado === '0.00'
                                      ? 'Neutro'
                                      : 'A pagar (débito > crédito)'
                            }
                            tono={ivaTono}
                        />
                    </section>
                ) : null}

                {puedeVerImportes && serie && serie.length > 0 ? (
                    <section className="rounded-2xl border border-border bg-card p-4 shadow-sm">
                        <div className="mb-4 flex flex-wrap items-end justify-between gap-2">
                            <div>
                                <h2 className="text-base font-semibold text-foreground">
                                    Tendencia de caja
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    Últimos {serie.length} meses · ingresos vs
                                    egresos comprobados
                                </p>
                            </div>
                            <div className="flex gap-4 text-xs text-muted-foreground">
                                <span className="inline-flex items-center gap-1.5">
                                    <span className="size-2.5 rounded-sm bg-blue-600" />
                                    Ingresos
                                </span>
                                <span className="inline-flex items-center gap-1.5">
                                    <span className="size-2.5 rounded-sm bg-amber-500" />
                                    Egresos
                                </span>
                            </div>
                        </div>
                        <div className="grid grid-cols-3 gap-3 sm:grid-cols-6">
                            {serie.map((punto) => {
                                const hIng = Math.round(
                                    (Math.abs(punto.ingresos_centavos) /
                                        maxSerie) *
                                        100,
                                );
                                const hEgr = Math.round(
                                    (Math.abs(punto.egresos_centavos) /
                                        maxSerie) *
                                        100,
                                );

                                return (
                                    <div
                                        key={punto.mes}
                                        className="flex flex-col items-center gap-2"
                                        title={`Ingresos ${punto.ingresos} · Egresos ${punto.egresos} · Resultado ${punto.resultado}`}
                                    >
                                        <div className="flex h-36 w-full items-end justify-center gap-1 rounded-lg bg-muted/50 px-2 pb-1">
                                            <div
                                                className="w-3 rounded-t bg-blue-600 sm:w-4"
                                                style={{
                                                    height: `${Math.max(hIng, punto.ingresos_centavos === 0 ? 2 : 8)}%`,
                                                }}
                                            />
                                            <div
                                                className="w-3 rounded-t bg-amber-500 sm:w-4"
                                                style={{
                                                    height: `${Math.max(hEgr, punto.egresos_centavos === 0 ? 2 : 8)}%`,
                                                }}
                                            />
                                        </div>
                                        <p className="text-center text-xs font-medium capitalize text-muted-foreground">
                                            {punto.etiqueta}
                                        </p>
                                        <p
                                            className={cn(
                                                'text-[10px] tabular-nums',
                                                punto.resultado_centavos < 0
                                                    ? 'text-rose-600 dark:text-rose-300'
                                                    : 'text-emerald-700 dark:text-emerald-300',
                                            )}
                                        >
                                            {punto.resultado}
                                        </p>
                                    </div>
                                );
                            })}
                        </div>
                    </section>
                ) : null}

                <div className="grid gap-4 lg:grid-cols-2">
                    {mediosConMovimiento.length > 0 && puedeVerImportes ? (
                        <section className="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                            <div className="border-b border-border bg-muted/50 px-4 py-3">
                                <h2 className="text-sm font-semibold text-foreground">
                                    Medios de pago
                                </h2>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead className="bg-card text-left text-muted-foreground">
                                        <tr>
                                            <th className="px-4 py-2 font-medium">
                                                Medio
                                            </th>
                                            <th className="px-4 py-2 font-medium">
                                                Ingresos
                                            </th>
                                            <th className="px-4 py-2 font-medium">
                                                Egresos
                                            </th>
                                            <th className="px-4 py-2 font-medium">
                                                Saldo
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {mediosConMovimiento.map((medio) => (
                                            <tr
                                                key={medio.medio_etiqueta}
                                                className="border-t border-border"
                                            >
                                                <td className="px-4 py-2 font-medium">
                                                    {medio.medio_etiqueta}
                                                </td>
                                                <td className="px-4 py-2 tabular-nums text-emerald-700 dark:text-emerald-300">
                                                    {medio.ingresos ?? '—'}
                                                </td>
                                                <td className="px-4 py-2 tabular-nums text-amber-800 dark:text-amber-100">
                                                    {medio.egresos ?? '—'}
                                                </td>
                                                <td className="px-4 py-2 tabular-nums">
                                                    {medio.saldo ?? '—'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    ) : (
                        <section className="rounded-2xl border border-dashed border-border bg-muted/40 p-4 text-sm text-muted-foreground">
                            {puedeVerImportes
                                ? 'No hay movimientos comprobados por medio en este período.'
                                : 'Los importes por medio de pago requieren un rol con visibilidad de montos.'}
                        </section>
                    )}

                    <section className="rounded-2xl border border-border bg-card p-4 shadow-sm">
                        <h2 className="text-sm font-semibold text-foreground">
                            Pendientes operativos
                        </h2>
                        <ul className="mt-3 grid gap-2 text-sm">
                            <li className="flex items-center justify-between rounded-lg bg-muted/50 px-3 py-2">
                                <span>Sin comprobar</span>
                                <span className="font-semibold tabular-nums">
                                    {pendientes.sin_comprobar}
                                </span>
                            </li>
                            <li className="flex items-center justify-between rounded-lg bg-muted/50 px-3 py-2">
                                <span>Me deben</span>
                                <span className="font-semibold tabular-nums">
                                    {puedeVerImportes
                                        ? (pendientes.me_deben ?? '—')
                                        : '—'}
                                </span>
                            </li>
                            <li className="flex items-center justify-between rounded-lg bg-muted/50 px-3 py-2">
                                <span>Debo</span>
                                <span className="font-semibold tabular-nums">
                                    {puedeVerImportes
                                        ? (pendientes.debo ?? '—')
                                        : '—'}
                                </span>
                            </li>
                        </ul>
                    </section>
                </div>

                {kpis.desglose.length > 0 ? (
                    <section className="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                        <div className="border-b border-border bg-gradient-to-r from-blue-50 dark:from-primary/15 to-white dark:to-card px-4 py-3">
                            <h2 className="text-sm font-semibold text-foreground">
                                Desglose por taller
                            </h2>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-left text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-2 font-medium">
                                            Taller
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Ingresos
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Egresos
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Resultado
                                        </th>
                                        {puedeVerImportes ? (
                                            <>
                                                <th className="px-4 py-2 font-medium">
                                                    Por cobrar
                                                </th>
                                                <th className="px-4 py-2 font-medium">
                                                    Por pagar
                                                </th>
                                            </>
                                        ) : null}
                                    </tr>
                                </thead>
                                <tbody>
                                    {kpis.desglose.map((fila) => (
                                        <tr
                                            key={fila.taller_id}
                                            className="border-t border-border"
                                        >
                                            <td className="px-4 py-2.5 font-medium text-foreground">
                                                {fila.taller_nombre}
                                            </td>
                                            <td className="px-4 py-2.5 tabular-nums text-emerald-700 dark:text-emerald-300">
                                                {fila.ingresos ?? '—'}
                                            </td>
                                            <td className="px-4 py-2.5 tabular-nums text-amber-800 dark:text-amber-100">
                                                {fila.egresos ?? '—'}
                                            </td>
                                            <td
                                                className={cn(
                                                    'px-4 py-2.5 font-medium tabular-nums',
                                                    fila.resultado?.startsWith(
                                                        '-',
                                                    )
                                                        ? 'text-rose-700 dark:text-rose-300'
                                                        : 'text-emerald-700 dark:text-emerald-300',
                                                )}
                                            >
                                                {fila.resultado ?? '—'}
                                            </td>
                                            {puedeVerImportes ? (
                                                <>
                                                    <td className="px-4 py-2.5 tabular-nums">
                                                        {fila.cuentas_por_cobrar ??
                                                            '—'}
                                                    </td>
                                                    <td className="px-4 py-2.5 tabular-nums">
                                                        {fila.cuentas_por_pagar ??
                                                            '—'}
                                                    </td>
                                                </>
                                            ) : null}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                ) : null}
            </div>
        </>
    );
}

Dashboard.layout = () => ({
    breadcrumbs: [
        {
            title: 'Panel',
            href: dashboard(),
        },
    ],
});
