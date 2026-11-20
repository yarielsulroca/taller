import ComprobanteController from '@/actions/App/Http/Controllers/ComprobanteController';
import PadronController from '@/actions/App/Http/Controllers/PadronController';
import BusquedaAutocompletada from '@/components/taller/busqueda-autocompletada';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/facturacion';
import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { OpcionesMaestros, PuntoVentaFicha } from '@/types';

type Preview = {
    cuit_emisor: string;
    emisor_razon: string;
    receptor_razon: string;
    tipo: string;
    pto_venta: string;
    numero: string;
    fecha: string;
    neto: string;
    iva: string;
    no_gravado: string;
    percepciones: string;
    total: string;
    cae: string;
    proveedor_nombre: string | null;
    vacio: boolean;
};

type Emisor = {
    id: number;
    razon_social: string;
    cuit: string;
    cond_iva: string;
    puntos_venta: PuntoVentaFicha[];
};

const ORIGENES = [
    {
        value: 'taller',
        label: 'Venta (factura que emitimos nosotros)',
        ayuda: 'El emisor es el taller. Completá el cliente/receptor.',
    },
    {
        value: 'proveedor',
        label: 'Compra / gasto (factura de proveedor o monotributista)',
        ayuda: 'Incluye facturas C de contratados/monotributo que el taller paga. Subí el PDF de AFIP.',
    },
    {
        value: 'cliente',
        label: 'Otro (cliente / ticket / recibo)',
        ayuda: 'Casos especiales. Completá a mano si el OCR no alcanza.',
    },
];

const vacio = (): Preview => ({
    cuit_emisor: '',
    emisor_razon: '',
    receptor_razon: '',
    tipo: 'factura_c',
    pto_venta: '',
    numero: '',
    fecha: new Date().toISOString().slice(0, 10),
    neto: '',
    iva: '',
    no_gravado: '0',
    percepciones: '0',
    total: '',
    cae: '',
    proveedor_nombre: null,
    vacio: false,
});

function textoOpcion(opciones: { value: string; label: string }[] | undefined, value: string): string {
    return opciones?.find((item) => item.value === value)?.label ?? value;
}

export default function FormularioComprobante({
    opciones,
    emisor,
}: {
    opciones: OpcionesMaestros;
    emisor: Emisor | null;
}) {
    const { tallerElegido, talleres } = usePage().props;
    const taller = talleres.find((item) => item.id === tallerElegido);
    const [tallerId, setTallerId] = useState<number | null>(tallerElegido);
    const [preview, setPreview] = useState<Preview>(vacio());
    const [clave, setClave] = useState(0);
    const [leyendo, setLeyendo] = useState(false);
    const [avisoOcr, setAvisoOcr] = useState<string | null>(null);
    const [origen, setOrigen] = useState('taller');
    const [receptorIva, setReceptorIva] = useState('cf');
    const [esperado, setEsperado] = useState<string | null>(null);
    const [huboLectura, setHuboLectura] = useState(false);

    const esVenta = origen === 'taller';
    const esCompra = origen === 'proveedor';
    const emisorIva = esVenta
        ? (emisor?.cond_iva ?? taller?.cond_iva ?? '')
        : '';
    const origenAyuda =
        ORIGENES.find((item) => item.value === origen)?.ayuda ?? '';

    useEffect(() => {
        const emisorValor = esVenta ? emisorIva : '';

        if (emisorValor === '' || receptorIva === '') {
            setEsperado(null);

            return;
        }

        let cancelado = false;

        void fetch(
            PadronController.tipoComprobante.url({
                query: { emisor: emisorValor, receptor: receptorIva },
            }),
            {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            },
        )
            .then((respuesta) => respuesta.json())
            .then((datos: { etiqueta?: string }) => {
                if (!cancelado) {
                    setEsperado(datos.etiqueta ?? null);
                }
            })
            .catch(() => {
                if (!cancelado) {
                    setEsperado(null);
                }
            });

        return () => {
            cancelado = true;
        };
    }, [esVenta, emisorIva, receptorIva]);

    const aplicarLectura = (datos: Record<string, unknown>) => {
        const diagnostico =
            datos.diagnostico && typeof datos.diagnostico === 'object'
                ? (datos.diagnostico as Record<string, unknown>)
                : null;
        const mensajeDiagnostico =
            typeof diagnostico?.mensaje === 'string' ? diagnostico.mensaje : null;
        const origenSugerido =
            typeof datos.origen_sugerido === 'string' ? datos.origen_sugerido : null;

        if (origenSugerido === 'proveedor' || origenSugerido === 'taller' || origenSugerido === 'cliente') {
            setOrigen(origenSugerido);
        }

        const siguiente: Preview = {
            cuit_emisor: String(datos.cuit_emisor ?? ''),
            emisor_razon: String(datos.emisor_razon ?? ''),
            receptor_razon: String(datos.receptor_razon ?? ''),
            tipo: String(datos.tipo ?? 'factura_c'),
            pto_venta: datos.pto_venta != null ? String(datos.pto_venta) : '',
            numero: datos.numero != null ? String(datos.numero) : '',
            fecha: String(datos.fecha ?? vacio().fecha),
            neto: String(datos.neto ?? ''),
            iva: String(datos.iva ?? ''),
            no_gravado: String(datos.no_gravado ?? '0'),
            percepciones: String(datos.percepciones ?? '0'),
            total: String(datos.total ?? ''),
            cae: String(datos.cae ?? ''),
            proveedor_nombre:
                typeof datos.proveedor_nombre === 'string'
                    ? datos.proveedor_nombre
                    : null,
            vacio: Boolean(datos.vacio),
        };
        setPreview(siguiente);
        setHuboLectura(true);
        setClave((actual) => actual + 1);
        setAvisoOcr(
            mensajeDiagnostico ??
                (siguiente.vacio
                    ? 'No se leyeron datos. Completá a mano.'
                    : 'Revisá lo leído. No se guardó nada todavía.'),
        );
    };

    const leerArchivo = async (archivo: File | undefined) => {
        if (!archivo) {
            return;
        }

        setLeyendo(true);
        setAvisoOcr('Leyendo el comprobante…');
        setHuboLectura(false);
        const cuerpo = new FormData();
        cuerpo.append('archivo', archivo);

        if (tallerId) {
            cuerpo.append('taller_id', String(tallerId));
        }

        const token = decodeURIComponent(
            document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
        );

        try {
            const respuesta = await fetch(ComprobanteController.ocr.url(), {
                method: 'POST',
                body: cuerpo,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': token,
                },
            });
            const datos = (await respuesta.json()) as Record<string, unknown>;

            if (!respuesta.ok) {
                const mensaje =
                    typeof datos.message === 'string'
                        ? datos.message
                        : 'No se pudo leer el archivo. Completá a mano.';
                setAvisoOcr(mensaje);
                setHuboLectura(false);

                return;
            }

            aplicarLectura(datos);
        } catch {
            setAvisoOcr('No se pudo leer el archivo. Completá a mano.');
            setHuboLectura(false);
        } finally {
            setLeyendo(false);
        }
    };

    const puntos = emisor?.puntos_venta ?? [];
    const tieneDatosLeidos =
        huboLectura &&
        !preview.vacio &&
        Boolean(
            preview.cuit_emisor ||
                preview.emisor_razon ||
                preview.total ||
                preview.neto ||
                preview.numero,
        );

    return (
        <>
            <Head title="Nuevo comprobante" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Nuevo comprobante"
                    description="Primero elegí si es venta o compra. Después podés subir el PDF/foto para rellenar, o cargar a mano."
                />
                <ErrorFlash />

                <section className="grid max-w-3xl gap-3 rounded-lg border p-4">
                    <div>
                        <h2 className="text-base font-medium">1. ¿Qué estás cargando?</h2>
                        <p className="text-muted-foreground text-sm">
                            Si subís una factura de proveedor, elegí Compra (o dejá que el OCR lo detecte).
                        </p>
                    </div>
                    <div className="grid gap-2">
                        {ORIGENES.map((item) => (
                            <label
                                key={item.value}
                                className={`flex cursor-pointer items-start gap-3 rounded-md border p-3 touch-manipulation ${
                                    origen === item.value
                                        ? 'border-primary bg-primary/5'
                                        : 'border-border'
                                }`}
                            >
                                <input
                                    type="radio"
                                    name="origen_ui"
                                    className="mt-1"
                                    checked={origen === item.value}
                                    onChange={() => {
                                        setOrigen(item.value);
                                        setClave((actual) => actual + 1);
                                    }}
                                />
                                <span>
                                    <span className="block text-sm font-medium">{item.label}</span>
                                    <span className="text-muted-foreground block text-xs">
                                        {item.ayuda}
                                    </span>
                                </span>
                            </label>
                        ))}
                    </div>
                </section>

                <section className="grid max-w-3xl gap-3 rounded-lg border border-dashed p-4">
                    <div>
                        <h2 className="text-base font-medium">2. Leer desde PDF o foto (opcional)</h2>
                        <p className="text-muted-foreground text-sm">
                            Solo rellena el formulario. No guarda nada hasta que pulses Guardar.
                            Funciona mejor con foto nítida (JPG/PNG) o PDF con texto.
                        </p>
                    </div>
                    <Label htmlFor="ocr_archivo">Archivo del comprobante</Label>
                    <Input
                        id="ocr_archivo"
                        type="file"
                        accept=".pdf,image/jpeg,image/png,image/webp"
                        disabled={leyendo}
                        className="h-12 touch-manipulation"
                        onChange={(evento) =>
                            void leerArchivo(evento.target.files?.[0])
                        }
                    />
                    {avisoOcr ? (
                        <p
                            className={`text-sm ${
                                preview.vacio && huboLectura
                                    ? 'text-amber-700 dark:text-amber-400'
                                    : 'text-muted-foreground'
                            }`}
                        >
                            {avisoOcr}
                        </p>
                    ) : null}
                    {tieneDatosLeidos ? (
                        <div className="bg-muted/40 grid gap-2 rounded-md border p-3 text-sm">
                            <p className="font-medium">Datos leídos (revisá y corregí abajo)</p>
                            <dl className="grid gap-1 sm:grid-cols-2">
                                {preview.emisor_razon || preview.cuit_emisor ? (
                                    <div>
                                        <dt className="text-muted-foreground text-xs">Emisor</dt>
                                        <dd>
                                            {preview.emisor_razon || '—'}
                                            {preview.cuit_emisor
                                                ? ` · ${preview.cuit_emisor}`
                                                : ''}
                                        </dd>
                                    </div>
                                ) : null}
                                <div>
                                    <dt className="text-muted-foreground text-xs">Tipo</dt>
                                    <dd>
                                        {textoOpcion(opciones.tipo_comprobante, preview.tipo)}
                                    </dd>
                                </div>
                                {(preview.pto_venta || preview.numero) && (
                                    <div>
                                        <dt className="text-muted-foreground text-xs">
                                            Punto / Número
                                        </dt>
                                        <dd>
                                            {preview.pto_venta || '—'} / {preview.numero || '—'}
                                        </dd>
                                    </div>
                                )}
                                {preview.fecha ? (
                                    <div>
                                        <dt className="text-muted-foreground text-xs">Fecha</dt>
                                        <dd>{preview.fecha}</dd>
                                    </div>
                                ) : null}
                                {preview.neto || preview.iva || preview.total ? (
                                    <div className="sm:col-span-2">
                                        <dt className="text-muted-foreground text-xs">
                                            Neto / IVA / Total
                                        </dt>
                                        <dd>
                                            {preview.neto || '—'} / {preview.iva || '—'} /{' '}
                                            {preview.total || '—'}
                                        </dd>
                                    </div>
                                ) : null}
                            </dl>
                            {preview.proveedor_nombre ? (
                                <p>
                                    Proveedor conocido:{' '}
                                    <span className="font-medium">{preview.proveedor_nombre}</span>
                                </p>
                            ) : null}
                            {esCompra ? (
                                <p className="text-muted-foreground text-xs">
                                    Se cambió a Compra porque el CUIT del emisor no es el del taller.
                                </p>
                            ) : null}
                        </div>
                    ) : null}
                </section>

                <Form
                    key={clave}
                    {...ComprobanteController.store.form()}
                    className="grid max-w-3xl gap-4 rounded-lg border p-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div>
                                <h2 className="text-base font-medium">3. Revisar y guardar</h2>
                                <p className="text-muted-foreground text-sm">{origenAyuda}</p>
                            </div>
                            <input type="hidden" name="origen" value={origen} />
                            {tallerElegido ? (
                                <>
                                    <input
                                        type="hidden"
                                        name="taller_id"
                                        value={tallerElegido}
                                    />
                                    <p className="text-sm">
                                        Taller: {taller?.razon_social}
                                    </p>
                                </>
                            ) : (
                                <BusquedaAutocompletada
                                    recurso="talleres"
                                    name="taller_id"
                                    label="Taller"
                                    value={tallerElegido}
                                    etiquetaInicial={taller?.razon_social}
                                    onChange={(id) => setTallerId(id)}
                                />
                            )}
                            <InputError message={errors.taller_id} />
                            <InputError message={errors.origen} />

                            {esVenta ? (
                                <>
                                    <input
                                        type="hidden"
                                        name="emisor_razon"
                                        value={emisor?.razon_social ?? taller?.razon_social ?? ''}
                                    />
                                    <input
                                        type="hidden"
                                        name="cuit_emisor"
                                        value={emisor?.cuit ?? taller?.cuit ?? ''}
                                    />
                                    <p className="rounded-md border bg-muted/30 p-3 text-sm">
                                        Emisor (taller):{' '}
                                        <span className="font-medium">
                                            {emisor?.razon_social ?? taller?.razon_social}
                                        </span>{' '}
                                        {emisor?.cuit ?? taller?.cuit}
                                    </p>
                                </>
                            ) : (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="emisor_razon">Emisor (quien facturó)</Label>
                                        <Input
                                            id="emisor_razon"
                                            name="emisor_razon"
                                            required
                                            defaultValue={preview.emisor_razon}
                                        />
                                        <InputError message={errors.emisor_razon} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="cuit_emisor">CUIT emisor</Label>
                                        <Input
                                            id="cuit_emisor"
                                            name="cuit_emisor"
                                            required
                                            defaultValue={preview.cuit_emisor}
                                        />
                                        <InputError message={errors.cuit_emisor} />
                                    </div>
                                    <CampoSelect
                                        name="emisor_cond_iva"
                                        label="IVA del emisor"
                                        opciones={opciones.cond_iva}
                                    />
                                </>
                            )}
                            <CampoSelect
                                name="tipo"
                                label="Tipo de comprobante"
                                opciones={opciones.tipo_comprobante ?? []}
                                defaultValue={preview.tipo}
                                required
                            />
                            {esperado ? (
                                <p className="text-muted-foreground text-sm">
                                    Según IVA, corresponde {esperado}. Si elegís otro, se
                                    rechaza. No se cambia solo.
                                </p>
                            ) : null}
                            <div className="grid gap-2">
                                <Label htmlFor="receptor_razon">
                                    {esVenta ? 'Cliente / receptor' : 'Receptor (nosotros u otro)'}
                                </Label>
                                <Input
                                    id="receptor_razon"
                                    name="receptor_razon"
                                    defaultValue={preview.receptor_razon}
                                />
                            </div>
                            {esVenta ? (
                                <CampoSelect
                                    name="receptor_cond_iva"
                                    label="IVA del receptor"
                                    opciones={opciones.cond_iva}
                                    defaultValue={receptorIva}
                                    onChange={setReceptorIva}
                                    required
                                />
                            ) : null}
                            <div className="grid gap-2 md:grid-cols-2">
                                <div className="grid gap-2">
                                    {puntos.length > 0 && esVenta ? (
                                        <CampoSelect
                                            name="pto_venta"
                                            label="Punto de venta"
                                            opciones={puntos.map((punto) => ({
                                                value: String(punto.numero),
                                                label: `${String(punto.numero).padStart(4, '0')}${punto.alias ? ` · ${punto.alias}` : ''}`,
                                            }))}
                                            defaultValue={preview.pto_venta}
                                        />
                                    ) : (
                                        <>
                                            <Label htmlFor="pto_venta">Punto de venta</Label>
                                            <Input
                                                id="pto_venta"
                                                name="pto_venta"
                                                defaultValue={preview.pto_venta}
                                            />
                                        </>
                                    )}
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="numero">Número</Label>
                                    <Input
                                        id="numero"
                                        name="numero"
                                        defaultValue={preview.numero}
                                        placeholder={
                                            esVenta ? 'Vacío = siguiente' : undefined
                                        }
                                    />
                                </div>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="cae">CAE</Label>
                                <Input
                                    id="cae"
                                    name="cae"
                                    defaultValue={preview.cae}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="fecha">Fecha</Label>
                                <Input
                                    id="fecha"
                                    name="fecha"
                                    type="date"
                                    required
                                    defaultValue={preview.fecha}
                                />
                            </div>
                            <BusquedaAutocompletada
                                recurso="ordenes"
                                name="orden_ids[]"
                                label="Orden (opcional)"
                                tallerId={tallerId ?? tallerElegido}
                            />
                            <div className="grid gap-2 md:grid-cols-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="neto">Neto</Label>
                                    <Input
                                        id="neto"
                                        name="neto"
                                        required
                                        defaultValue={preview.neto}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="iva">IVA</Label>
                                    <Input
                                        id="iva"
                                        name="iva"
                                        required
                                        defaultValue={preview.iva}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="total">Total</Label>
                                    <Input
                                        id="total"
                                        name="total"
                                        required
                                        defaultValue={preview.total}
                                    />
                                </div>
                            </div>
                            <input
                                type="hidden"
                                name="no_gravado"
                                value={preview.no_gravado || '0'}
                            />
                            <input
                                type="hidden"
                                name="percepciones"
                                value={preview.percepciones || '0'}
                            />
                            <p className="text-sm font-medium">Desglose de IVA</p>
                            <CampoSelect
                                name="ivas[0][alicuota]"
                                label="Alícuota"
                                opciones={opciones.alicuota_iva ?? []}
                                defaultValue="21"
                                required
                            />
                            <div className="grid gap-2 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="ivas_neto">Neto de la alícuota</Label>
                                    <Input
                                        id="ivas_neto"
                                        name="ivas[0][neto]"
                                        required
                                        defaultValue={preview.neto}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="ivas_iva">IVA de la alícuota</Label>
                                    <Input
                                        id="ivas_iva"
                                        name="ivas[0][iva]"
                                        required
                                        defaultValue={preview.iva}
                                    />
                                </div>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    className="h-12 touch-manipulation"
                                    disabled={processing || leyendo}
                                >
                                    Guardar comprobante
                                </Button>
                                <Button variant="outline" className="h-12 touch-manipulation" asChild>
                                    <Link href={ComprobanteController.index()}>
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

FormularioComprobante.layout = () => ({
    breadcrumbs: [
        { title: 'Facturación', href: index() },
        { title: 'Nuevo', href: ComprobanteController.create() },
    ],
});
