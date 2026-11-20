import OrdenTrabajoController from '@/actions/App/Http/Controllers/OrdenTrabajoController';
import BotonConfirmar from '@/components/taller/boton-confirmar';
import BotonIcono from '@/components/taller/boton-icono';
import BusquedaAutocompletada from '@/components/taller/busqueda-autocompletada';
import CambiarEstadoOt from '@/components/taller/cambiar-estado-ot';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import EstadoOtBadge from '@/components/taller/estado-ot-badge';
import SeguimientoEstadosOt from '@/components/taller/seguimiento-estados-ot';
import TarjetaMedia from '@/components/taller/tarjeta-media';
import TextoAsistido from '@/components/taller/texto-asistido';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/ordenes';
import { Form, Head } from '@inertiajs/react';
import { Check, Plus, Printer, ScrollText, Trash2, Upload, UserPlus } from 'lucide-react';
import type { OpcionesMaestros } from '@/types';

type Destino = {
    value: string;
    label: string;
    ayuda: string;
    campos: string[];
    primario: boolean;
};

type ItemFicha = {
    id: number;
    tipo_etiqueta: string;
    descripcion: string;
    cantidad: string;
    estado: string;
    estado_etiqueta: string;
    origen_etiqueta: string | null;
    mecanico: string | null;
    notas: string | null;
    precio_unitario: string | null;
    subtotal: string | null;
    costo_unitario: string | null;
};

type OrdenFicha = {
    id: number;
    numero: string;
    estado: string;
    estado_etiqueta: string;
    estado_tono: string;
    motivo: string;
    diagnostico: string | null;
    patente: string;
    cliente_nombre: string;
    cliente_telefono: string | null;
    taller_nombre: string;
    taller_cuit: string;
    km_ingreso: number;
    total: string | null;
    version: number;
    presupuesto_vigente_hasta: string | null;
    flujo: {
        value: string;
        label: string;
        tono: string;
        fase: 'hecho' | 'actual' | 'pendiente' | 'omitido';
    }[];
    destinos: Destino[];
    siguiente: Omit<Destino, 'primario'> | null;
    aviso_cobro: string | null;
    items: ItemFicha[];
    participaciones: {
        id: number;
        trabajador: string;
        horas: string | null;
        notas: string | null;
    }[];
    evidencias: {
        id: number;
        momento_etiqueta: string;
        url: string;
        nombre_original: string;
        content_type: string;
        es_video: boolean;
        nota: string | null;
    }[];
    transiciones: {
        id: number;
        desde: string;
        hacia: string;
        usuario: string | null;
        motivo: string | null;
        created_at: string | null;
    }[];
    puede_ver_importes: boolean;
};

export default function OrdenShow({
    orden,
    opciones,
    rentabilidad,
}: {
    orden: OrdenFicha;
    opciones: OpcionesMaestros;
    rentabilidad: {
        ingresos: string;
        egresos: string;
        costo_operaciones: string;
        resultado: string;
    } | null;
}) {
    return (
        <>
            <Head title={orden.numero} />
            <div className="ot-ficha mx-auto flex w-full max-w-6xl flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-2">
                        <div className="flex flex-wrap items-center gap-3">
                            <Heading
                                title={orden.numero}
                                description={`${orden.patente} · ${orden.cliente_nombre}`}
                            />
                            <EstadoOtBadge
                                etiqueta={orden.estado_etiqueta}
                                tono={orden.estado_tono}
                            />
                        </div>
                        <p className="text-sm text-muted-foreground">
                            {orden.taller_nombre}
                            {orden.taller_cuit ? ` · CUIT ${orden.taller_cuit}` : ''}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {orden.puede_ver_importes ? (
                            <>
                                <BotonIcono
                                    icono={ScrollText}
                                    etiqueta="Presupuesto"
                                    href={OrdenTrabajoController.presupuesto.url(
                                        orden.id,
                                    )}
                                />
                                <BotonIcono
                                    icono={Printer}
                                    etiqueta="Imprimir"
                                    href={OrdenTrabajoController.impresion.url(
                                        orden.id,
                                    )}
                                />
                            </>
                        ) : null}
                    </div>
                </div>

                <ErrorFlash />

                <SeguimientoEstadosOt
                    flujo={orden.flujo}
                    estadoEtiqueta={orden.estado_etiqueta}
                    estadoTono={orden.estado_tono}
                    operativo={orden.flujo.every(
                        (paso) =>
                            !['presupuestado', 'pendiente_pago', 'cobrado'].includes(
                                paso.value,
                            ),
                    )}
                />

                {orden.destinos.length > 0 ? (
                    <CambiarEstadoOt
                        ordenId={orden.id}
                        version={orden.version}
                        destinos={orden.destinos}
                        siguiente={orden.siguiente}
                        avisoCobro={orden.aviso_cobro}
                        diagnostico={orden.diagnostico}
                        opciones={opciones}
                    />
                ) : null}

                <section className="grid gap-4 rounded-xl border border-border bg-card p-4 shadow-sm md:grid-cols-2">
                    <div className="space-y-2 text-sm">
                        <h2 className="text-base font-semibold text-foreground">
                            Resumen
                        </h2>
                        <p>
                            <span className="text-muted-foreground">Motivo:</span>{' '}
                            {orden.motivo}
                        </p>
                        {orden.diagnostico ? (
                            <p>
                                <span className="text-muted-foreground">Diagnóstico:</span>{' '}
                                {orden.diagnostico}
                            </p>
                        ) : null}
                        <p>
                            <span className="text-muted-foreground">Km ingreso:</span>{' '}
                            {orden.km_ingreso.toLocaleString('es-AR')}
                        </p>
                        {orden.puede_ver_importes &&
                        orden.presupuesto_vigente_hasta ? (
                            <p>
                                <span className="text-muted-foreground">
                                    Presupuesto vigente hasta:
                                </span>{' '}
                                {orden.presupuesto_vigente_hasta}
                            </p>
                        ) : null}
                        {orden.puede_ver_importes && orden.total ? (
                            <p className="text-base font-semibold text-foreground">
                                Total: {orden.total}
                            </p>
                        ) : null}
                    </div>
                    {orden.puede_ver_importes && rentabilidad ? (
                        <div className="space-y-2 rounded-lg bg-muted/50 p-3 text-sm">
                            <h2 className="font-semibold text-foreground">
                                Rentabilidad
                            </h2>
                            <p>Ingresos: {rentabilidad.ingresos}</p>
                            <p>Egresos: {rentabilidad.egresos}</p>
                            {rentabilidad.costo_operaciones !== '0.00' ? (
                                <p>
                                    Costo operaciones:{' '}
                                    {rentabilidad.costo_operaciones}
                                </p>
                            ) : null}
                            <p className="font-semibold">
                                Resultado: {rentabilidad.resultado}
                            </p>
                        </div>
                    ) : null}
                </section>

                <section className="grid gap-4">
                    <div className="flex items-end justify-between gap-3">
                        <div>
                            <h2 className="text-lg font-semibold text-foreground">
                                Operaciones
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Completá o marcá no realizadas antes de validar el
                                cierre.
                            </p>
                        </div>
                    </div>
                    <Form
                        {...OrdenTrabajoController.guardarItem.form(orden.id)}
                        className="grid gap-3 rounded-xl border border-border bg-card p-4 shadow-sm md:grid-cols-2"
                    >
                        {({ processing, errors }) => (
                            <>
                                <CampoSelect
                                    name="tipo"
                                    label="Tipo"
                                    opciones={opciones.tipo_item ?? []}
                                    required
                                />
                                <TextoAsistido
                                    name="descripcion"
                                    label="Descripción"
                                    required
                                />
                                <InputError message={errors.descripcion} />
                                <div className="grid gap-2">
                                    <Label htmlFor="cantidad">Cantidad</Label>
                                    <Input
                                        id="cantidad"
                                        name="cantidad"
                                        defaultValue="1"
                                        required
                                    />
                                </div>
                                {orden.puede_ver_importes ? (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="precio_unitario">
                                                Precio
                                            </Label>
                                            <Input
                                                id="precio_unitario"
                                                name="precio_unitario"
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="costo_unitario">
                                                Costo real (lo que pagó el taller)
                                            </Label>
                                            <Input
                                                id="costo_unitario"
                                                name="costo_unitario"
                                                placeholder="Opcional"
                                            />
                                            <InputError
                                                message={errors.costo_unitario}
                                            />
                                        </div>
                                    </>
                                ) : null}
                                <CampoSelect
                                    name="origen_pieza"
                                    label="Origen (repuesto)"
                                    opciones={opciones.origen_pieza ?? []}
                                />
                                <TextoAsistido name="notas" label="Notas" />
                                <div className="md:col-span-2">
                                    <BotonIcono
                                        icono={Plus}
                                        etiqueta="Agregar operación"
                                        type="submit"
                                        variant="default"
                                        disabled={processing}
                                        className="w-full sm:w-auto"
                                    />
                                </div>
                            </>
                        )}
                    </Form>
                    <ul className="divide-y overflow-hidden rounded-xl border border-border bg-card shadow-sm">
                        {orden.items.length === 0 ? (
                            <li className="px-4 py-5 text-sm text-muted-foreground">
                                Todavía no hay operaciones.
                            </li>
                        ) : (
                            orden.items.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm"
                                >
                                    <div className="space-y-1">
                                        <p className="font-medium text-foreground">
                                            {item.descripcion}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {item.tipo_etiqueta} · {item.cantidad}
                                            {item.origen_etiqueta
                                                ? ` · ${item.origen_etiqueta}`
                                                : ''}
                                            {item.subtotal
                                                ? ` · ${item.subtotal}`
                                                : ''}
                                            {item.costo_unitario
                                                ? ` · costo ${item.costo_unitario}`
                                                : ''}
                                        </p>
                                        <EstadoOtBadge
                                            etiqueta={item.estado_etiqueta}
                                            tono={
                                                item.estado === 'completado'
                                                    ? 'ok'
                                                    : item.estado ===
                                                        'no_realizado'
                                                      ? 'peligro'
                                                      : 'aviso'
                                            }
                                        />
                                    </div>
                                    <div className="flex gap-2">
                                        {item.estado !== 'completado' ? (
                                            <Form
                                                {...OrdenTrabajoController.marcarItem.form(
                                                    {
                                                        orden: orden.id,
                                                        item: item.id,
                                                    },
                                                )}
                                            >
                                                <input
                                                    type="hidden"
                                                    name="estado"
                                                    value="completado"
                                                />
                                                <BotonIcono
                                                    icono={Check}
                                                    etiqueta="Completar"
                                                    type="submit"
                                                    variant="outline"
                                                />
                                            </Form>
                                        ) : null}
                                        <BotonConfirmar
                                            action={OrdenTrabajoController.quitarItem.url(
                                                {
                                                    orden: orden.id,
                                                    item: item.id,
                                                },
                                            )}
                                            icono={Trash2}
                                            etiqueta="Quitar"
                                            elemento={item.descripcion}
                                            titulo="¿Quitar este ítem?"
                                            confirmarEtiqueta="Sí, quitar"
                                        />
                                    </div>
                                </li>
                            ))
                        )}
                    </ul>
                </section>

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className="grid gap-3">
                        <h2 className="text-lg font-semibold text-foreground">
                            Evidencia
                        </h2>
                        <Form
                            {...OrdenTrabajoController.evidencia.form(orden.id)}
                            encType="multipart/form-data"
                            className="grid gap-3 rounded-xl border border-border bg-card p-4 shadow-sm"
                        >
                            {({ processing }) => (
                                <>
                                    <CampoSelect
                                        name="momento"
                                        label="Momento"
                                        opciones={
                                            opciones.momento_evidencia ?? []
                                        }
                                        required
                                    />
                                    <Input
                                        name="archivos[]"
                                        type="file"
                                        multiple
                                        accept="image/*,video/*"
                                    />
                                    <BotonIcono
                                        icono={Upload}
                                        etiqueta="Subir evidencia"
                                        type="submit"
                                        variant="default"
                                        disabled={processing}
                                    />
                                </>
                            )}
                        </Form>
                        {orden.evidencias.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Todavía no hay fotos ni videos en esta orden.
                            </p>
                        ) : (
                            <ul className="grid gap-3 sm:grid-cols-2">
                                {orden.evidencias.map((evidencia) => (
                                    <li key={evidencia.id}>
                                        <TarjetaMedia
                                            item={{
                                                id: evidencia.id,
                                                url: evidencia.url,
                                                nombre_original:
                                                    evidencia.nombre_original,
                                                content_type:
                                                    evidencia.content_type,
                                                es_video: evidencia.es_video,
                                                etiqueta:
                                                    evidencia.momento_etiqueta,
                                                nota: evidencia.nota,
                                            }}
                                            telefonoWhatsApp={
                                                orden.cliente_telefono
                                            }
                                            textoWhatsApp={`Evidencia ${evidencia.momento_etiqueta} · OT ${orden.numero} · ${orden.patente} · ${orden.cliente_nombre}`}
                                            accionesExtra={
                                                <BotonConfirmar
                                                    action={OrdenTrabajoController.archivarEvidencia.url(
                                                        {
                                                            orden: orden.id,
                                                            evidencia:
                                                                evidencia.id,
                                                        },
                                                    )}
                                                    icono={Trash2}
                                                    etiqueta="Quitar"
                                                    elemento={
                                                        evidencia.nombre_original
                                                    }
                                                    titulo="¿Quitar esta evidencia?"
                                                    confirmarEtiqueta="Sí, quitar"
                                                />
                                            }
                                        />
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <section className="grid gap-3">
                        <h2 className="text-lg font-semibold text-foreground">
                            Quién trabajó
                        </h2>
                        <Form
                            {...OrdenTrabajoController.participacion.form(
                                orden.id,
                            )}
                            className="grid gap-3 rounded-xl border border-border bg-card p-4 shadow-sm"
                        >
                            {({ processing }) => (
                                <>
                                    <BusquedaAutocompletada
                                        recurso="trabajadores"
                                        name="trabajador_id"
                                        label="Trabajador"
                                    />
                                    <div className="grid gap-2">
                                        <Label htmlFor="horas">Horas</Label>
                                        <Input id="horas" name="horas" />
                                    </div>
                                    <BotonIcono
                                        icono={UserPlus}
                                        etiqueta="Registrar"
                                        type="submit"
                                        variant="default"
                                        disabled={processing}
                                    />
                                </>
                            )}
                        </Form>
                        <ul className="divide-y overflow-hidden rounded-xl border border-border bg-card text-sm shadow-sm">
                            {orden.participaciones.length === 0 ? (
                                <li className="px-4 py-3 text-muted-foreground">
                                    Sin participaciones.
                                </li>
                            ) : (
                                orden.participaciones.map((fila) => (
                                    <li key={fila.id} className="px-4 py-2">
                                        {fila.trabajador}
                                        {fila.horas ? ` · ${fila.horas} h` : ''}
                                    </li>
                                ))
                            )}
                        </ul>
                    </section>
                </div>

                <section className="grid gap-3">
                    <h2 className="text-lg font-semibold text-foreground">
                        Historial de estados
                    </h2>
                    {orden.transiciones.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Todavía no hubo cambios de estado.
                        </p>
                    ) : (
                        <ol className="relative space-y-0 border-l border-border pl-5">
                            {orden.transiciones.map((fila) => (
                                <li key={fila.id} className="relative pb-4">
                                    <span className="absolute top-1.5 -left-[1.4rem] size-2.5 rounded-full bg-zinc-400 ring-4 ring-white" />
                                    <p className="text-sm font-medium text-foreground">
                                        {fila.desde} → {fila.hacia}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {fila.created_at}
                                        {fila.usuario ? ` · ${fila.usuario}` : ''}
                                    </p>
                                    {fila.motivo ? (
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {fila.motivo}
                                        </p>
                                    ) : null}
                                </li>
                            ))}
                        </ol>
                    )}
                </section>
            </div>
        </>
    );
}

OrdenShow.layout = () => ({
    breadcrumbs: [{ title: 'Órdenes', href: index() }, { title: 'Detalle' }],
});
