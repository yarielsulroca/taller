import OrdenTrabajoController from '@/actions/App/Http/Controllers/OrdenTrabajoController';
import BotonIcono from '@/components/taller/boton-icono';
import BusquedaAutocompletada from '@/components/taller/busqueda-autocompletada';
import ErrorFlash from '@/components/taller/error-flash';
import TextoAsistido from '@/components/taller/texto-asistido';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/ordenes';
import { Form, Head } from '@inertiajs/react';
import { Plus, X } from 'lucide-react';
import { useState } from 'react';

export default function FormularioOrden({
    vehiculoInicial = null,
}: {
    vehiculoInicial?: {
        id: number;
        etiqueta: string;
        km: number;
    } | null;
}) {
    const [km, setKm] = useState(
        vehiculoInicial?.km != null ? String(vehiculoInicial.km) : '0',
    );

    return (
        <>
            <Head title="Nueva orden" />
            <div className="mx-auto flex w-full max-w-xl flex-1 flex-col gap-4 p-4 md:p-6">
                <Heading
                    title="Nueva orden"
                    description="Elegí taller y vehículo de la lista. El cliente sale del vehículo."
                />
                <ErrorFlash />
                <Form
                    {...OrdenTrabajoController.store.form()}
                    className="grid gap-4 rounded-xl border border-border bg-card p-4 shadow-sm"
                >
                    {({ processing, errors }) => (
                        <>
                            <BusquedaAutocompletada
                                recurso="talleres"
                                name="taller_id"
                                label="Taller"
                            />
                            <InputError message={errors.taller_id} />
                            <BusquedaAutocompletada
                                recurso="vehiculos"
                                name="vehiculo_id"
                                label="Vehículo"
                                value={vehiculoInicial?.id ?? null}
                                etiquetaInicial={vehiculoInicial?.etiqueta ?? null}
                                onChange={(_, resultado) => {
                                    if (resultado?.km != null) {
                                        setKm(String(resultado.km));
                                    }
                                }}
                            />
                            <InputError message={errors.vehiculo_id} />
                            <BusquedaAutocompletada
                                recurso="trabajadores"
                                name="mecanico_responsable_id"
                                label="Mecánico responsable"
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="km_ingreso">Km de ingreso</Label>
                                <Input
                                    id="km_ingreso"
                                    name="km_ingreso"
                                    type="number"
                                    min={0}
                                    inputMode="numeric"
                                    required
                                    value={km}
                                    onChange={(evento) =>
                                        setKm(evento.target.value)
                                    }
                                    className="h-12 text-base"
                                />
                                <InputError message={errors.km_ingreso} />
                            </div>
                            <TextoAsistido
                                name="motivo"
                                label="Motivo"
                                required
                            />
                            <InputError message={errors.motivo} />
                            <label className="flex min-h-12 items-center gap-3 rounded-lg border border-border px-3 text-sm touch-manipulation">
                                <input
                                    type="checkbox"
                                    name="forzar"
                                    value="1"
                                    className="size-5"
                                />
                                Forzar si el vehículo ya tiene una orden en curso
                            </label>
                            <div className="flex flex-wrap gap-2">
                                <BotonIcono
                                    icono={Plus}
                                    etiqueta="Abrir orden"
                                    type="submit"
                                    variant="default"
                                    disabled={processing}
                                />
                                <BotonIcono
                                    icono={X}
                                    etiqueta="Cancelar"
                                    href={OrdenTrabajoController.index.url()}
                                />
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

FormularioOrden.layout = () => ({
    breadcrumbs: [
        { title: 'Órdenes', href: index() },
        { title: 'Nueva', href: OrdenTrabajoController.create.url() },
    ],
});
