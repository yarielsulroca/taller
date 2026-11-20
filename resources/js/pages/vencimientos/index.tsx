import GastoFijoController from '@/actions/App/Http/Controllers/GastoFijoController';
import VencimientoController from '@/actions/App/Http/Controllers/VencimientoController';
import BotonArchivar from '@/components/taller/boton-archivar';
import BotonIcono from '@/components/taller/boton-icono';
import BusquedaAutocompletada from '@/components/taller/busqueda-autocompletada';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import EstadoBadge from '@/components/taller/estado-badge';
import Paginacion, { enlacesDePaginado } from '@/components/taller/paginacion';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { index } from '@/routes/vencimientos';
import { Form, Head, Link, usePage } from '@inertiajs/react';
import { Banknote, Pencil, SkipForward } from 'lucide-react';
import { useEffect, useState } from 'react';
import type {
    GastoFijoFicha,
    OpcionMaestro,
    OpcionesMaestros,
    Paginado,
    VencimientoFicha,
} from '@/types';

type Pestania = 'pendientes' | 'resueltos' | 'gastos';

type Props = {
    pendientes: VencimientoFicha[];
    resueltos: Paginado<VencimientoFicha>;
    gastosFijos: GastoFijoFicha[];
    filtros: {
        q: string;
        taller: number | null;
        pestania: Pestania;
        destacar: number | null;
    };
    opciones: OpcionesMaestros;
    rubros: OpcionMaestro[];
    puedeResolver: boolean;
};

export default function VencimientosIndex({
    pendientes,
    resueltos,
    gastosFijos,
    filtros,
    opciones,
    rubros,
    puedeResolver,
}: Props) {
    const buscar = VencimientoController.index.form();
    const query = filtros.taller ? { taller: filtros.taller } : {};

    const pestanias: { id: Pestania; titulo: string; cantidad: number }[] = [
        { id: 'pendientes', titulo: 'Por pagar', cantidad: pendientes.length },
        { id: 'resueltos', titulo: 'Resueltos', cantidad: resueltos.total ?? resueltos.data.length },
        { id: 'gastos', titulo: 'Gastos fijos', cantidad: gastosFijos.length },
    ];

    return (
        <>
            <Head title="Vencimientos" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Vencimientos"
                    description="Lo que hay que pagar: gastos fijos y sueldos del taller elegido. En «Todos» se consolidan."
                />
                <ErrorFlash />
                <nav className="flex flex-wrap gap-2" aria-label="Pestañas">
                    {pestanias.map((pestania) => (
                        <Button
                            key={pestania.id}
                            variant={filtros.pestania === pestania.id ? 'default' : 'outline'}
                            size="sm"
                            asChild
                        >
                            <Link
                                href={index.url({
                                    query: { ...query, pestania: pestania.id },
                                })}
                                preserveScroll
                            >
                                {pestania.titulo}
                                <Badge variant="secondary" className="ml-2">
                                    {pestania.cantidad}
                                </Badge>
                            </Link>
                        </Button>
                    ))}
                </nav>
                <Form
                    action={buscar.action}
                    method={buscar.method}
                    options={{ preserveState: true }}
                    className="flex flex-wrap items-end gap-3"
                >
                    <Input
                        name="q"
                        defaultValue={filtros.q}
                        placeholder={
                            filtros.pestania === 'gastos'
                                ? 'Concepto'
                                : 'Concepto o trabajador'
                        }
                        aria-label="Buscar"
                        className="max-w-xs"
                    />
                    <input type="hidden" name="pestania" value={filtros.pestania} />
                    {filtros.taller ? (
                        <input type="hidden" name="taller" value={filtros.taller} />
                    ) : null}
                    <Button type="submit" variant="outline">
                        Buscar
                    </Button>
                </Form>

                {filtros.pestania === 'pendientes' ? (
                    <ListaPendientes
                        pendientes={pendientes}
                        opciones={opciones}
                        rubros={rubros}
                        puedeResolver={puedeResolver}
                        taller={filtros.taller}
                        destacar={filtros.destacar}
                    />
                ) : null}
                {filtros.pestania === 'resueltos' ? (
                    <ListaResueltos resueltos={resueltos} />
                ) : null}
                {filtros.pestania === 'gastos' ? (
                    <GastosFijos
                        gastos={gastosFijos}
                        opciones={opciones}
                        rubros={rubros}
                        puedeResolver={puedeResolver}
                    />
                ) : null}
            </div>
        </>
    );
}

function ListaPendientes({
    pendientes,
    opciones,
    rubros,
    puedeResolver,
    taller,
    destacar,
}: {
    pendientes: VencimientoFicha[];
    opciones: OpcionesMaestros;
    rubros: OpcionMaestro[];
    puedeResolver: boolean;
    taller: number | null;
    destacar: number | null;
}) {
    const [abierto, setAbierto] = useState<{
        id: number;
        modo: 'pagar' | 'omitir';
    } | null>(() =>
        destacar !== null && puedeResolver
            ? { id: destacar, modo: 'pagar' }
            : null,
    );

    useEffect(() => {
        if (destacar === null) {
            return;
        }

        document
            .getElementById(`vencimiento-${destacar}`)
            ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, [destacar]);

    if (pendientes.length === 0) {
        return (
            <p className="text-muted-foreground rounded-lg border px-3 py-6 text-sm">
                No hay vencimientos pendientes.
            </p>
        );
    }

    return (
        <ul className="divide-y rounded-lg border">
            {pendientes.map((vencimiento) => {
                const esEste = abierto?.id === vencimiento.id;
                const destacado = destacar === vencimiento.id;

                return (
                    <li
                        key={vencimiento.id}
                        id={`vencimiento-${vencimiento.id}`}
                        className={cn(
                            'grid gap-3 px-3 py-3 text-sm',
                            destacado && 'bg-blue-50 dark:bg-primary/15 ring-2 ring-inset ring-blue-300 dark:ring-primary/40',
                        )}
                    >
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p className="font-medium">
                                    {vencimiento.concepto}
                                    <Badge
                                        variant={
                                            vencimiento.severidad === 'urgente'
                                                ? 'destructive'
                                                : 'secondary'
                                        }
                                        className="ml-2"
                                    >
                                        {vencimiento.severidad === 'urgente'
                                            ? 'Vencido'
                                            : 'Por vencer'}
                                    </Badge>
                                </p>
                                <p className="text-muted-foreground">
                                    {vencimiento.origen_etiqueta} · {vencimiento.taller_nombre}{' '}
                                    · vence {vencimiento.fecha_vencimiento}
                                    {vencimiento.periodo_desde
                                        ? ` · período ${vencimiento.periodo_desde} a ${vencimiento.periodo_hasta}`
                                        : ''}
                                </p>
                            </div>
                            <div className="flex items-center gap-2">
                                <span className="text-lg font-semibold">
                                    {vencimiento.monto}
                                </span>
                                {puedeResolver ? (
                                    <>
                                        <BotonIcono
                                            icono={Banknote}
                                            etiqueta={
                                                vencimiento.origen === 'sueldo'
                                                    ? 'Liquidar'
                                                    : 'Pagar'
                                            }
                                            variant={
                                                esEste && abierto?.modo === 'pagar'
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            onClick={() =>
                                                setAbierto(
                                                    esEste && abierto?.modo === 'pagar'
                                                        ? null
                                                        : { id: vencimiento.id, modo: 'pagar' },
                                                )
                                            }
                                        />
                                        <BotonIcono
                                            icono={SkipForward}
                                            etiqueta="Omitir"
                                            variant="ghost"
                                            mostrarTexto={false}
                                            onClick={() =>
                                                setAbierto(
                                                    esEste && abierto?.modo === 'omitir'
                                                        ? null
                                                        : { id: vencimiento.id, modo: 'omitir' },
                                                )
                                            }
                                        />
                                    </>
                                ) : null}
                            </div>
                        </div>
                        {esEste && abierto?.modo === 'pagar' ? (
                            <FormularioPagar
                                vencimiento={vencimiento}
                                opciones={opciones}
                                rubros={rubros}
                                taller={taller}
                                onListo={() => setAbierto(null)}
                            />
                        ) : null}
                        {esEste && abierto?.modo === 'omitir' ? (
                            <Form
                                {...VencimientoController.omitir.form(vencimiento.id)}
                                options={{ preserveScroll: true }}
                                onSuccess={() => setAbierto(null)}
                                className="grid max-w-xl gap-2 rounded-lg border p-3"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        {taller ? (
                                            <input type="hidden" name="taller" value={taller} />
                                        ) : null}
                                        <Label htmlFor={`motivo-${vencimiento.id}`}>
                                            Motivo para omitir
                                        </Label>
                                        <Input
                                            id={`motivo-${vencimiento.id}`}
                                            name="motivo"
                                            required
                                        />
                                        <InputError message={errors.motivo} />
                                        <Button
                                            size="sm"
                                            variant="secondary"
                                            disabled={processing}
                                            className="w-fit"
                                        >
                                            Confirmar omisión
                                        </Button>
                                    </>
                                )}
                            </Form>
                        ) : null}
                    </li>
                );
            })}
        </ul>
    );
}

function FormularioPagar({
    vencimiento,
    opciones,
    rubros,
    taller,
    onListo,
}: {
    vencimiento: VencimientoFicha;
    opciones: OpcionesMaestros;
    rubros: OpcionMaestro[];
    taller: number | null;
    onListo: () => void;
}) {
    const [medio, setMedio] = useState('efectivo');
    const esSueldo = vencimiento.origen === 'sueldo';

    return (
        <Form
            {...VencimientoController.pagar.form(vencimiento.id)}
            encType="multipart/form-data"
            options={{ preserveScroll: true }}
            onSuccess={onListo}
            className="grid max-w-2xl gap-3 rounded-lg border p-3 md:grid-cols-2"
        >
            {({ processing, errors }) => (
                <>
                    {taller ? <input type="hidden" name="taller" value={taller} /> : null}
                    <div className="grid gap-2">
                        <Label htmlFor={`monto-${vencimiento.id}`}>
                            {esSueldo ? 'Bruto a liquidar' : 'Monto real pagado'}
                        </Label>
                        <Input
                            id={`monto-${vencimiento.id}`}
                            name="monto"
                            defaultValue={vencimiento.monto}
                            inputMode="decimal"
                            required
                        />
                        <InputError message={errors.monto} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor={`fecha-${vencimiento.id}`}>Fecha</Label>
                        <Input
                            id={`fecha-${vencimiento.id}`}
                            name="fecha"
                            type="date"
                            defaultValue={new Date().toISOString().slice(0, 10)}
                        />
                    </div>
                    <CampoSelect
                        name="medio"
                        label="Medio"
                        opciones={opciones.medio_pago ?? []}
                        defaultValue="efectivo"
                        onChange={setMedio}
                        required
                    />
                    {medio !== 'efectivo' ? (
                        <div className="grid gap-2">
                            <Label htmlFor={`adjunto-${vencimiento.id}`}>Comprobante</Label>
                            <Input
                                id={`adjunto-${vencimiento.id}`}
                                name="adjunto"
                                type="file"
                                accept="image/*,application/pdf"
                                required
                            />
                        </div>
                    ) : null}
                    {!esSueldo ? (
                        <CampoSelect
                            name="rubro_id"
                            label="Rubro (opcional)"
                            opciones={rubros}
                            placeholder="Sin rubro"
                        />
                    ) : (
                        <p className="text-muted-foreground self-end text-xs">
                            Se descuentan los adelantos pendientes del trabajador.
                        </p>
                    )}
                    <div className="grid gap-2 md:col-span-2">
                        <Label htmlFor={`obs-${vencimiento.id}`}>Observaciones</Label>
                        <Input id={`obs-${vencimiento.id}`} name="observaciones" />
                    </div>
                    <Button disabled={processing} className="w-fit">
                        {esSueldo ? 'Registrar liquidación' : 'Registrar pago'}
                    </Button>
                </>
            )}
        </Form>
    );
}

function ListaResueltos({ resueltos }: { resueltos: Paginado<VencimientoFicha> }) {
    return (
        <>
            <div className="overflow-x-auto rounded-lg border">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-left">
                        <tr>
                            <th className="px-3 py-2 font-medium">Vencía</th>
                            <th className="px-3 py-2 font-medium">Concepto</th>
                            <th className="px-3 py-2 font-medium">Taller</th>
                            <th className="px-3 py-2 font-medium">Estimado</th>
                            <th className="px-3 py-2 font-medium">Pagado</th>
                            <th className="px-3 py-2 font-medium">Resultado</th>
                        </tr>
                    </thead>
                    <tbody>
                        {resueltos.data.length === 0 ? (
                            <tr>
                                <td className="text-muted-foreground px-3 py-6" colSpan={6}>
                                    Todavía no hay vencimientos resueltos.
                                </td>
                            </tr>
                        ) : (
                            resueltos.data.map((fila) => (
                                <tr key={fila.id} className="border-t">
                                    <td className="px-3 py-2">{fila.fecha_vencimiento}</td>
                                    <td className="px-3 py-2 font-medium">
                                        {fila.concepto}
                                        <span className="text-muted-foreground block text-xs">
                                            {fila.origen_etiqueta}
                                        </span>
                                    </td>
                                    <td className="px-3 py-2">{fila.taller_nombre}</td>
                                    <td className="px-3 py-2">{fila.monto}</td>
                                    <td className="px-3 py-2">{fila.pagado ?? '—'}</td>
                                    <td className="px-3 py-2">
                                        <EstadoBadge
                                            estado={fila.estado}
                                            etiqueta={fila.estado_etiqueta}
                                        />
                                        {fila.motivo_omision ? (
                                            <span className="text-muted-foreground block text-xs">
                                                {fila.motivo_omision}
                                            </span>
                                        ) : null}
                                        {fila.resuelto_en ? (
                                            <span className="text-muted-foreground block text-xs">
                                                {fila.resuelto_en}
                                            </span>
                                        ) : null}
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>
            <Paginacion enlaces={enlacesDePaginado(resueltos)} />
        </>
    );
}

function GastosFijos({
    gastos,
    opciones,
    rubros,
    puedeResolver,
}: {
    gastos: GastoFijoFicha[];
    opciones: OpcionesMaestros;
    rubros: OpcionMaestro[];
    puedeResolver: boolean;
}) {
    const { tallerElegido, talleres } = usePage().props;
    const taller = talleres.find((item) => item.id === tallerElegido);
    const [editando, setEditando] = useState<GastoFijoFicha | null>(null);
    const [periodicidad, setPeriodicidad] = useState(editando?.periodicidad ?? 'mensual');

    const formulario = editando
        ? GastoFijoController.update.form(editando.id)
        : GastoFijoController.store.form();

    return (
        <div className="grid gap-4 lg:grid-cols-[1fr_minmax(280px,380px)]">
            <ul className="divide-y rounded-lg border text-sm">
                {gastos.length === 0 ? (
                    <li className="text-muted-foreground px-3 py-6">
                        No hay gastos fijos cargados.
                    </li>
                ) : (
                    gastos.map((gasto) => (
                        <li
                            key={gasto.id}
                            className="flex flex-wrap items-center justify-between gap-3 px-3 py-3"
                        >
                            <div>
                                <p className="font-medium">{gasto.concepto}</p>
                                <p className="text-muted-foreground">
                                    {gasto.taller_nombre} · {gasto.periodicidad_etiqueta} · día{' '}
                                    {gasto.dia_vencimiento} · aviso {gasto.dias_aviso} días
                                    {gasto.rubro_nombre ? ` · ${gasto.rubro_nombre}` : ''}
                                </p>
                            </div>
                            <div className="flex items-center gap-2">
                                <span className="font-semibold">{gasto.monto_estimado}</span>
                                {puedeResolver ? (
                                    <>
                                        <BotonIcono
                                            icono={Pencil}
                                            etiqueta="Editar"
                                            variant="ghost"
                                            mostrarTexto={false}
                                            onClick={() => {
                                                setEditando(gasto);
                                                setPeriodicidad(gasto.periodicidad);
                                            }}
                                        />
                                        <BotonArchivar
                                            action={GastoFijoController.archivar.url(
                                                gasto.id,
                                            )}
                                            etiqueta="Dar de baja"
                                            elemento={gasto.concepto}
                                        />
                                    </>
                                ) : null}
                            </div>
                        </li>
                    ))
                )}
            </ul>
            {puedeResolver ? (
                <Form
                    key={editando?.id ?? 'nuevo'}
                    {...formulario}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setEditando(null)}
                    className="grid gap-3 rounded-lg border p-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <h2 className="font-medium">
                                {editando ? `Editar «${editando.concepto}»` : 'Nuevo gasto fijo'}
                            </h2>
                            <BusquedaAutocompletada
                                recurso="talleres"
                                name="taller_id"
                                label="Taller"
                                value={editando?.taller_id ?? tallerElegido}
                                etiquetaInicial={editando?.taller_nombre ?? taller?.razon_social}
                            />
                            <InputError message={errors.taller_id} />
                            <div className="grid gap-2">
                                <Label htmlFor="concepto">Concepto</Label>
                                <Input
                                    id="concepto"
                                    name="concepto"
                                    defaultValue={editando?.concepto ?? ''}
                                    placeholder="Alquiler, luz, agua, expensas…"
                                    required
                                />
                                <InputError message={errors.concepto} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="monto_estimado">Monto estimado</Label>
                                <Input
                                    id="monto_estimado"
                                    name="monto_estimado"
                                    defaultValue={editando?.monto_estimado ?? ''}
                                    inputMode="decimal"
                                    required
                                />
                                <InputError message={errors.monto_estimado} />
                            </div>
                            <CampoSelect
                                name="periodicidad"
                                label="Periodicidad"
                                opciones={opciones.periodicidad_gasto ?? []}
                                defaultValue={editando?.periodicidad ?? 'mensual'}
                                onChange={setPeriodicidad}
                                required
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="dia_vencimiento">
                                    {periodicidad === 'semanal'
                                        ? 'Día de la semana (1 lunes … 7 domingo)'
                                        : 'Día de vencimiento (1–31)'}
                                </Label>
                                <Input
                                    id="dia_vencimiento"
                                    name="dia_vencimiento"
                                    type="number"
                                    min={1}
                                    max={periodicidad === 'semanal' ? 7 : 31}
                                    defaultValue={editando?.dia_vencimiento ?? 10}
                                    required
                                />
                                <InputError message={errors.dia_vencimiento} />
                            </div>
                            <div className="grid gap-2 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="inicio">Desde</Label>
                                    <Input
                                        id="inicio"
                                        name="inicio"
                                        type="date"
                                        defaultValue={
                                            editando?.inicio ??
                                            new Date().toISOString().slice(0, 10)
                                        }
                                        required
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="fin">Hasta (opcional)</Label>
                                    <Input
                                        id="fin"
                                        name="fin"
                                        type="date"
                                        defaultValue={editando?.fin ?? ''}
                                    />
                                </div>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="dias_aviso">Días de aviso</Label>
                                <Input
                                    id="dias_aviso"
                                    name="dias_aviso"
                                    type="number"
                                    min={0}
                                    max={60}
                                    defaultValue={editando?.dias_aviso ?? 5}
                                />
                            </div>
                            <CampoSelect
                                name="rubro_id"
                                label="Rubro (opcional)"
                                opciones={rubros}
                                defaultValue={editando?.rubro_id ? String(editando.rubro_id) : ''}
                                placeholder="Sin rubro"
                            />
                            <div className="flex gap-2">
                                <Button disabled={processing}>
                                    {editando ? 'Guardar cambios' : 'Crear gasto fijo'}
                                </Button>
                                {editando ? (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => setEditando(null)}
                                    >
                                        Cancelar
                                    </Button>
                                ) : null}
                            </div>
                        </>
                    )}
                </Form>
            ) : null}
        </div>
    );
}

VencimientosIndex.layout = () => ({
    breadcrumbs: [{ title: 'Vencimientos', href: index() }],
});
