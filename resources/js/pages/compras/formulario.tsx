import CompraController from '@/actions/App/Http/Controllers/CompraController';
import PadronController from '@/actions/App/Http/Controllers/PadronController';
import BusquedaAutocompletada from '@/components/taller/busqueda-autocompletada';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/compras';
import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { OpcionesMaestros } from '@/types';

export default function FormularioCompra({
    opciones,
}: {
    opciones: OpcionesMaestros;
}) {
    const { tallerElegido, talleres } = usePage().props;
    const taller = talleres.find((item) => item.id === tallerElegido);
    const [condPago, setCondPago] = useState('contado');
    const [tallerId, setTallerId] = useState<number | null>(tallerElegido);
    const [items, setItems] = useState([{ clave: 1 }]);
    const [proveedorIva, setProveedorIva] = useState<string | null>(null);
    const [esperado, setEsperado] = useState<string | null>(null);

    useEffect(() => {
        const emisor = proveedorIva;
        const receptor = taller?.cond_iva ?? null;

        if (!emisor || !receptor) {
            setEsperado(null);

            return;
        }

        let cancelado = false;

        void fetch(
            PadronController.tipoComprobante.url({
                query: { emisor, receptor },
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
    }, [proveedorIva, taller?.cond_iva]);

    return (
        <>
            <Head title="Nueva compra" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Nueva compra"
                    description="Los totales salen de los ítems. La orden, si hay, es de este taller."
                />
                <ErrorFlash />
                <Form
                    {...CompraController.store.form()}
                    className="grid max-w-3xl gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <BusquedaAutocompletada
                                recurso="talleres"
                                name="taller_id"
                                label="Taller"
                                value={tallerElegido}
                                etiquetaInicial={taller?.razon_social}
                                onChange={(id) => setTallerId(id)}
                            />
                            <InputError message={errors.taller_id} />
                            <BusquedaAutocompletada
                                recurso="proveedores"
                                name="proveedor_id"
                                label="Proveedor"
                                onChange={(_id, resultado) =>
                                    setProveedorIva(resultado?.cond_iva ?? null)
                                }
                            />
                            <InputError message={errors.proveedor_id} />
                            <BusquedaAutocompletada
                                recurso="ordenes"
                                name="orden_id"
                                label="Orden (opcional)"
                                tallerId={tallerId}
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="fecha">Fecha</Label>
                                <Input
                                    id="fecha"
                                    name="fecha"
                                    type="date"
                                    required
                                    defaultValue={new Date()
                                        .toISOString()
                                        .slice(0, 10)}
                                />
                                <InputError message={errors.fecha} />
                            </div>
                            <CampoSelect
                                name="cond_pago"
                                label="Condición de pago"
                                opciones={opciones.cond_pago}
                                defaultValue={condPago}
                                onChange={setCondPago}
                                required
                            />
                            {condPago === 'cta_cte' ? (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="fecha_vencimiento">
                                            Vencimiento
                                        </Label>
                                        <Input
                                            id="fecha_vencimiento"
                                            name="fecha_vencimiento"
                                            type="date"
                                            required
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="cantidad_cuotas">
                                            Cuotas
                                        </Label>
                                        <Input
                                            id="cantidad_cuotas"
                                            name="cantidad_cuotas"
                                            type="number"
                                            min={1}
                                            defaultValue={1}
                                        />
                                    </div>
                                    <CampoSelect
                                        name="periodicidad"
                                        label="Periodicidad"
                                        opciones={opciones.periodicidad_cuota ?? []}
                                        defaultValue="mensual"
                                    />
                                </>
                            ) : null}
                            <CampoSelect
                                name="tipo_comprobante"
                                label="Comprobante (opcional)"
                                opciones={opciones.tipo_comprobante ?? []}
                            />
                            {esperado ? (
                                <p className="text-muted-foreground text-sm">
                                    Según IVA del proveedor y del taller,
                                    corresponde {esperado}. Si elegís otro, se
                                    rechaza. No se cambia solo.
                                </p>
                            ) : null}
                            <div className="grid gap-2 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="pto_venta">Punto de venta</Label>
                                    <Input id="pto_venta" name="pto_venta" />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="numero">Número</Label>
                                    <Input id="numero" name="numero" />
                                </div>
                            </div>
                            <div className="grid gap-3">
                                <p className="text-sm font-medium">Ítems</p>
                                {items.map((item, indice) => (
                                    <div
                                        key={item.clave}
                                        className="grid gap-2 rounded-md border p-3 md:grid-cols-4"
                                    >
                                        <Input
                                            name={`items[${indice}][descripcion]`}
                                            placeholder="Descripción"
                                            required
                                        />
                                        <Input
                                            name={`items[${indice}][cantidad]`}
                                            placeholder="Cantidad"
                                            defaultValue="1.00"
                                            required
                                        />
                                        <Input
                                            name={`items[${indice}][precio]`}
                                            placeholder="Precio"
                                            required
                                        />
                                        <CampoSelect
                                            name={`items[${indice}][alicuota]`}
                                            label=""
                                            opciones={opciones.alicuota_iva ?? []}
                                            defaultValue="21"
                                            required
                                        />
                                    </div>
                                ))}
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() =>
                                        setItems((actual) => [
                                            ...actual,
                                            { clave: Date.now() },
                                        ])
                                    }
                                >
                                    Agregar ítem
                                </Button>
                            </div>
                            <div className="flex gap-2">
                                <Button disabled={processing}>Guardar compra</Button>
                                <Button variant="outline" asChild>
                                    <Link href={CompraController.index()}>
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

FormularioCompra.layout = () => ({
    breadcrumbs: [
        { title: 'Compras', href: index() },
        { title: 'Nueva', href: CompraController.create() },
    ],
});
