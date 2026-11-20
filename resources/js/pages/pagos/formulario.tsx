import PagoController from '@/actions/App/Http/Controllers/PagoController';
import BusquedaAutocompletada from '@/components/taller/busqueda-autocompletada';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import LecturaComprobantePago from '@/components/taller/lectura-comprobante-pago';
import RetencionesCampo from '@/components/taller/retenciones-campo';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, ocr as ocrPago } from '@/routes/pagos';
import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { OpcionesMaestros } from '@/types';

function asignarArchivo(
    input: HTMLInputElement | null,
    archivo: File | null,
): void {
    if (!input || !archivo) {
        return;
    }

    const transferencia = new DataTransfer();
    transferencia.items.add(archivo);
    input.files = transferencia.files;
}

export default function FormularioPago({
    opciones,
}: {
    opciones: OpcionesMaestros;
}) {
    const { tallerElegido, talleres } = usePage().props;
    const taller = talleres.find((item) => item.id === tallerElegido);
    const [tipo, setTipo] = useState('proveedor');
    const [medio, setMedio] = useState('efectivo');
    const [clave, setClave] = useState(0);
    const [fecha, setFecha] = useState(new Date().toISOString().slice(0, 10));
    const [monto, setMonto] = useState('');
    const [observaciones, setObservaciones] = useState('');
    const [archivoRespaldo, setArchivoRespaldo] = useState<File | null>(null);
    const adjuntoRef = useRef<HTMLInputElement>(null);

    const pideAdjunto = medio !== 'efectivo';

    useEffect(() => {
        if (!pideAdjunto) {
            return;
        }

        asignarArchivo(adjuntoRef.current, archivoRespaldo);
    }, [archivoRespaldo, clave, pideAdjunto]);

    return (
        <>
            <Head title="Nuevo pago" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Nuevo pago"
                    description="Efectivo: a mano, sin archivo. Con transferencia/MP/tarjeta/cheque: el comprobante queda como respaldo. La liquidación descuenta adelantos."
                />
                <ErrorFlash />
                <div className="max-w-xl">
                    <LecturaComprobantePago
                        urlOcr={ocrPago.url()}
                        onLeido={(lectura, archivo) => {
                            setArchivoRespaldo(archivo);
                            if (lectura.medio) {
                                setMedio(lectura.medio);
                            } else {
                                setMedio('transferencia');
                            }
                            if (!lectura.vacio && lectura.fecha) {
                                setFecha(lectura.fecha);
                            }
                            if (!lectura.vacio && lectura.monto) {
                                setMonto(lectura.monto);
                            }
                            if (!lectura.vacio && lectura.observaciones) {
                                setObservaciones(lectura.observaciones);
                            }
                            setClave((actual) => actual + 1);
                        }}
                    />
                </div>
                <Form
                    key={clave}
                    {...PagoController.store.form()}
                    encType="multipart/form-data"
                    className="grid max-w-xl gap-4 rounded-lg border p-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div>
                                <p className="text-sm font-medium">
                                    Datos del pago
                                </p>
                                <p className="text-muted-foreground text-xs">
                                    En efectivo podés llenar todo acá sin subir
                                    nada.
                                </p>
                            </div>
                            <BusquedaAutocompletada
                                recurso="talleres"
                                name="taller_id"
                                label="Taller"
                                value={tallerElegido}
                                etiquetaInicial={taller?.razon_social}
                            />
                            <InputError message={errors.taller_id} />
                            <CampoSelect
                                name="tipo"
                                label="Tipo"
                                opciones={opciones.tipo_pago_movimiento ?? []}
                                defaultValue="proveedor"
                                onChange={setTipo}
                                required
                            />
                            {tipo === 'proveedor' ? (
                                <BusquedaAutocompletada
                                    recurso="proveedores"
                                    name="proveedor_id"
                                    label="Proveedor"
                                />
                            ) : null}
                            {tipo === 'adelanto' || tipo === 'liquidacion' ? (
                                <BusquedaAutocompletada
                                    recurso="trabajadores"
                                    name="trabajador_id"
                                    label="Trabajador"
                                />
                            ) : null}
                            <div className="grid gap-2">
                                <Label htmlFor="fecha">Fecha</Label>
                                <Input
                                    id="fecha"
                                    name="fecha"
                                    type="date"
                                    required
                                    defaultValue={fecha}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="monto">
                                    {tipo === 'liquidacion' ? 'Bruto' : 'Monto'}
                                </Label>
                                <Input
                                    id="monto"
                                    name="monto"
                                    required
                                    defaultValue={monto}
                                />
                                <InputError message={errors.monto} />
                            </div>
                            <CampoSelect
                                name="medio"
                                label="Medio"
                                opciones={opciones.medio_pago ?? []}
                                defaultValue={medio}
                                onChange={(valor) => {
                                    setMedio(valor);
                                    if (valor === 'efectivo') {
                                        setArchivoRespaldo(null);
                                    }
                                }}
                                required
                            />
                            {pideAdjunto ? (
                                <div className="grid gap-2">
                                    <Label htmlFor="adjunto">
                                        Comprobante (respaldo)
                                    </Label>
                                    <input
                                        id="adjunto"
                                        name="adjunto"
                                        type="file"
                                        accept="image/*,application/pdf"
                                        required
                                        ref={adjuntoRef}
                                        className="border-input bg-transparent h-12 w-full rounded-md border px-3 text-sm touch-manipulation file:mr-3 file:border-0 file:bg-transparent file:text-sm file:font-medium"
                                        onChange={(evento) => {
                                            const archivo =
                                                evento.target.files?.[0] ?? null;
                                            setArchivoRespaldo(archivo);
                                        }}
                                    />
                                    {archivoRespaldo ? (
                                        <p className="text-muted-foreground text-xs">
                                            Respaldo listo: {archivoRespaldo.name}
                                        </p>
                                    ) : (
                                        <p className="text-amber-700 dark:text-amber-300 text-xs dark:text-amber-400">
                                            Obligatorio si no es efectivo.
                                        </p>
                                    )}
                                    <InputError message={errors.adjunto} />
                                </div>
                            ) : null}
                            {tipo === 'proveedor' ? (
                                <>
                                    <RetencionesCampo
                                        tipos={opciones.tipo_retencion ?? []}
                                    />
                                    <InputError message={errors.retenciones} />
                                </>
                            ) : null}
                            <div className="grid gap-2">
                                <Label htmlFor="observaciones">Observaciones</Label>
                                <Input
                                    id="observaciones"
                                    name="observaciones"
                                    defaultValue={observaciones}
                                />
                            </div>
                            <div className="flex gap-2">
                                <Button
                                    className="h-12 touch-manipulation"
                                    disabled={processing}
                                >
                                    Registrar pago
                                </Button>
                                <Button
                                    variant="outline"
                                    className="h-12 touch-manipulation"
                                    asChild
                                >
                                    <Link href={PagoController.index()}>
                                        Cancelar
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

FormularioPago.layout = () => ({
    breadcrumbs: [
        { title: 'Pagos', href: index() },
        { title: 'Nuevo', href: PagoController.create() },
    ],
});
