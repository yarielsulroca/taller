import TallerController from '@/actions/App/Http/Controllers/Admin/TallerController';
import BuscarArca from '@/components/taller/buscar-arca';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { talleres } from '@/routes/admin';
import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import type { OpcionesMaestros, TallerFicha } from '@/types';

export default function FormularioTaller({
    taller,
    opciones,
}: {
    taller: TallerFicha | null;
    opciones: OpcionesMaestros;
}) {
    const titulo = taller ? 'Editar taller' : 'Nuevo taller';
    const form = taller
        ? TallerController.update.form(taller.id)
        : TallerController.store.form();
    const [razon, setRazon] = useState(taller?.razon_social ?? '');
    const [cuit, setCuit] = useState(taller?.cuit ?? '');
    const [condIva, setCondIva] = useState(taller?.cond_iva ?? '');
    const [domicilio, setDomicilio] = useState(taller?.domicilio ?? '');

    return (
        <>
            <Head title={titulo} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title={titulo}
                    description="La identidad fiscal de este taller se usa después en facturas e IVA."
                />
                <ErrorFlash />
                <Form
                    {...form}
                    encType="multipart/form-data"
                    className="grid max-w-xl gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="logo">Logo del taller</Label>
                                {taller?.logo_url ? (
                                    <img
                                        src={taller.logo_url}
                                        alt={`Logo de ${taller.razon_social}`}
                                        className="h-16 w-16 rounded-md border border-border bg-card object-contain p-1"
                                    />
                                ) : null}
                                <Input
                                    id="logo"
                                    name="logo"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                />
                                <p className="text-xs text-muted-foreground">
                                    JPG, PNG o WebP hasta 2 MB. Se muestra en el
                                    menú y en el presupuesto.
                                </p>
                                <InputError message={errors.logo} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="razon_social">
                                    Razón social
                                </Label>
                                <Input
                                    id="razon_social"
                                    name="razon_social"
                                    required
                                    value={razon}
                                    onChange={(evento) =>
                                        setRazon(evento.target.value)
                                    }
                                />
                                <InputError message={errors.razon_social} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="cuit">CUIT</Label>
                                <Input
                                    id="cuit"
                                    name="cuit"
                                    required
                                    value={cuit}
                                    onChange={(evento) =>
                                        setCuit(evento.target.value)
                                    }
                                />
                                <InputError message={errors.cuit} />
                            </div>
                            <BuscarArca
                                cuit={cuit}
                                onSugerir={(sugerencia) => {
                                    setRazon(sugerencia.razon_social);
                                    setCondIva(sugerencia.cond_iva ?? condIva);
                                    setDomicilio(
                                        sugerencia.domicilio ?? domicilio,
                                    );
                                }}
                            />
                            <CampoSelect
                                key={condIva}
                                name="cond_iva"
                                label="Condición de IVA"
                                opciones={opciones.cond_iva}
                                defaultValue={condIva}
                                error={errors.cond_iva}
                                required
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="cond_iva_desde">
                                    IVA vigente desde
                                </Label>
                                <Input
                                    id="cond_iva_desde"
                                    name="cond_iva_desde"
                                    type="date"
                                    defaultValue={taller?.cond_iva_desde ?? ''}
                                />
                                <InputError message={errors.cond_iva_desde} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="domicilio">Domicilio</Label>
                                <Input
                                    id="domicilio"
                                    name="domicilio"
                                    value={domicilio}
                                    onChange={(evento) =>
                                        setDomicilio(evento.target.value)
                                    }
                                />
                                <InputError message={errors.domicilio} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="inicio_actividades">
                                    Inicio de actividades
                                </Label>
                                <Input
                                    id="inicio_actividades"
                                    name="inicio_actividades"
                                    type="date"
                                    defaultValue={
                                        taller?.inicio_actividades ?? ''
                                    }
                                />
                                <InputError
                                    message={errors.inicio_actividades}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="telefono">Teléfono</Label>
                                <Input
                                    id="telefono"
                                    name="telefono"
                                    defaultValue={taller?.telefono ?? ''}
                                />
                                <InputError message={errors.telefono} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    defaultValue={taller?.email ?? ''}
                                />
                                <InputError message={errors.email} />
                            </div>
                            <div className="flex gap-2">
                                <Button disabled={processing}>Guardar</Button>
                                <Button variant="outline" asChild>
                                    <Link href={TallerController.index()}>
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

FormularioTaller.layout = () => ({
    breadcrumbs: [
        { title: 'Talleres', href: talleres() },
        { title: 'Formulario', href: TallerController.create() },
    ],
});
