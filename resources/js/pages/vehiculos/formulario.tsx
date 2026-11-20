import OrdenTrabajoController from '@/actions/App/Http/Controllers/OrdenTrabajoController';
import VehiculoController from '@/actions/App/Http/Controllers/VehiculoController';
import BotonArchivar from '@/components/taller/boton-archivar';
import BotonIcono from '@/components/taller/boton-icono';
import BusquedaAutocompletada from '@/components/taller/busqueda-autocompletada';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import TarjetaMedia from '@/components/taller/tarjeta-media';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/vehiculos';
import { Form, Head, Link } from '@inertiajs/react';
import { ImagePlus, Star } from 'lucide-react';
import type {
    FotoVehiculoFicha,
    OpcionesMaestros,
    VehiculoFicha,
} from '@/types';

export default function FormularioVehiculo({
    vehiculo,
    fotos,
    opciones,
    puedeEditar,
}: {
    vehiculo: VehiculoFicha | null;
    fotos: FotoVehiculoFicha[];
    opciones: OpcionesMaestros;
    puedeEditar: boolean;
}) {
    const titulo = vehiculo ? `Vehículo ${vehiculo.patente}` : 'Nuevo vehículo';
    const form = vehiculo
        ? VehiculoController.update.form(vehiculo.id)
        : VehiculoController.store.form();

    return (
        <>
            <Head title={titulo} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading title={titulo} />
                <ErrorFlash />
                <Form {...form} className="grid max-w-xl gap-4">
                    {({ processing, errors }) => (
                        <>
                            <fieldset
                                disabled={!puedeEditar}
                                className="grid gap-4"
                            >
                                <div className="grid gap-2">
                                    <Label htmlFor="patente">Patente</Label>
                                    <Input
                                        id="patente"
                                        name="patente"
                                        required
                                        defaultValue={vehiculo?.patente ?? ''}
                                    />
                                    <InputError message={errors.patente} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="marca">Marca</Label>
                                    <Input
                                        id="marca"
                                        name="marca"
                                        required
                                        defaultValue={vehiculo?.marca ?? ''}
                                    />
                                    <InputError message={errors.marca} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="modelo">Modelo</Label>
                                    <Input
                                        id="modelo"
                                        name="modelo"
                                        required
                                        defaultValue={vehiculo?.modelo ?? ''}
                                    />
                                    <InputError message={errors.modelo} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="anio">Año</Label>
                                    <Input
                                        id="anio"
                                        name="anio"
                                        type="number"
                                        defaultValue={vehiculo?.anio ?? ''}
                                    />
                                    <InputError message={errors.anio} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="km_actual">Km actual</Label>
                                    <Input
                                        id="km_actual"
                                        name="km_actual"
                                        type="number"
                                        min={0}
                                        required
                                        defaultValue={vehiculo?.km_actual ?? 0}
                                    />
                                    <InputError message={errors.km_actual} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="color">Color</Label>
                                    <Input
                                        id="color"
                                        name="color"
                                        defaultValue={vehiculo?.color ?? ''}
                                    />
                                    <InputError message={errors.color} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="vin">VIN / chasis</Label>
                                    <Input
                                        id="vin"
                                        name="vin"
                                        defaultValue={vehiculo?.vin ?? ''}
                                    />
                                    <InputError message={errors.vin} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="motor">Motor</Label>
                                    <Input
                                        id="motor"
                                        name="motor"
                                        defaultValue={vehiculo?.motor ?? ''}
                                    />
                                    <InputError message={errors.motor} />
                                </div>
                                <BusquedaAutocompletada
                                    recurso="clientes"
                                    name="cliente_id"
                                    label="Dueño"
                                    value={vehiculo?.cliente_id}
                                    etiquetaInicial={vehiculo?.cliente_nombre}
                                />
                                <InputError message={errors.cliente_id} />
                            </fieldset>
                            <div className="flex gap-2">
                                {puedeEditar ? (
                                    <Button disabled={processing}>
                                        Guardar
                                    </Button>
                                ) : null}
                                <Button variant="outline" asChild>
                                    <Link href={VehiculoController.index()}>
                                        Volver
                                    </Link>
                                </Button>
                                {vehiculo ? (
                                    <Button variant="outline" asChild>
                                        <Link
                                            href={OrdenTrabajoController.historial.url(
                                                vehiculo.id,
                                            )}
                                        >
                                            Historial
                                        </Link>
                                    </Button>
                                ) : null}
                            </div>
                        </>
                    )}
                </Form>

                {vehiculo && puedeEditar ? (
                    <section className="grid max-w-2xl gap-4">
                        <h2 className="text-lg font-medium">Fotos</h2>
                        <Form
                            {...VehiculoController.guardarFotos.form(
                                vehiculo.id,
                            )}
                            encType="multipart/form-data"
                            className="grid gap-3 rounded-lg border p-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <CampoSelect
                                        name="vista"
                                        label="Vista"
                                        opciones={opciones.vista_foto}
                                        defaultValue="otra"
                                        required
                                    />
                                    <div className="grid gap-2">
                                        <Label htmlFor="fotos">
                                            Archivos (JPG, PNG o WebP, hasta 10)
                                        </Label>
                                        <Input
                                            id="fotos"
                                            name="fotos[]"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            multiple
                                        />
                                        <InputError message={errors.fotos} />
                                    </div>
                                    <BotonIcono
                                        icono={ImagePlus}
                                        etiqueta="Subir fotos"
                                        type="submit"
                                        variant="default"
                                        disabled={processing}
                                    />
                                </>
                            )}
                        </Form>
                        <div className="grid gap-3 sm:grid-cols-2">
                            {fotos.map((foto) => (
                                <TarjetaMedia
                                    key={foto.id}
                                    item={{
                                        id: foto.id,
                                        url: foto.url,
                                        nombre_original: foto.nombre_original,
                                        content_type: foto.content_type,
                                        es_video: foto.es_video,
                                        etiqueta: foto.es_portada
                                            ? `${foto.vista_etiqueta} · portada`
                                            : foto.vista_etiqueta,
                                        nota: foto.nota,
                                    }}
                                    textoWhatsApp={`Foto del vehículo ${vehiculo.patente} · ${foto.vista_etiqueta}`}
                                    accionesExtra={
                                        <>
                                            {foto.es_portada ? null : (
                                                <Form
                                                    {...VehiculoController.portada.form(
                                                        {
                                                            vehiculo:
                                                                vehiculo.id,
                                                            foto_vehiculo:
                                                                foto.id,
                                                        },
                                                    )}
                                                >
                                                    <BotonIcono
                                                        icono={Star}
                                                        etiqueta="Portada"
                                                        type="submit"
                                                        variant="ghost"
                                                    />
                                                </Form>
                                            )}
                                            <BotonArchivar
                                                action={VehiculoController.archivarFoto.url(
                                                    {
                                                        vehiculo: vehiculo.id,
                                                        foto_vehiculo: foto.id,
                                                    },
                                                )}
                                                etiqueta="Quitar"
                                            />
                                        </>
                                    }
                                />
                            ))}
                        </div>
                    </section>
                ) : null}
            </div>
        </>
    );
}

FormularioVehiculo.layout = () => ({
    breadcrumbs: [
        { title: 'Vehículos', href: index() },
        { title: 'Ficha', href: VehiculoController.create() },
    ],
});
