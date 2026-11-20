import ProveedorController from '@/actions/App/Http/Controllers/ProveedorController';
import BuscarArca from '@/components/taller/buscar-arca';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/proveedores';
import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import type { OpcionesMaestros, ProveedorFicha } from '@/types';

export default function FormularioProveedor({
    proveedor,
    opciones,
}: {
    proveedor: ProveedorFicha | null;
    opciones: OpcionesMaestros;
}) {
    const titulo = proveedor ? 'Editar proveedor' : 'Nuevo proveedor';
    const form = proveedor
        ? ProveedorController.update.form(proveedor.id)
        : ProveedorController.store.form();
    const [razon, setRazon] = useState(proveedor?.razon_social ?? '');
    const [cuit, setCuit] = useState(proveedor?.cuit ?? '');
    const [condIva, setCondIva] = useState(proveedor?.cond_iva ?? '');

    return (
        <>
            <Head title={titulo} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading title={titulo} />
                <ErrorFlash />
                <Form {...form} className="grid max-w-xl gap-4">
                    {({ processing, errors }) => (
                        <>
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
                                }}
                            />
                            <CampoSelect
                                name="tipo_persona"
                                label="Tipo de persona"
                                opciones={opciones.tipo_persona}
                                defaultValue={proveedor?.tipo_persona}
                                error={errors.tipo_persona}
                                required
                            />
                            <CampoSelect
                                name="forma_juridica"
                                label="Forma jurídica"
                                opciones={opciones.forma_juridica}
                                defaultValue={proveedor?.forma_juridica}
                                error={errors.forma_juridica}
                            />
                            <CampoSelect
                                name="cond_pago"
                                label="Condición de pago"
                                opciones={opciones.cond_pago}
                                defaultValue={proveedor?.cond_pago}
                                error={errors.cond_pago}
                                required
                            />
                            <CampoSelect
                                key={condIva ?? 'vacio'}
                                name="cond_iva"
                                label="Condición de IVA"
                                opciones={opciones.cond_iva}
                                defaultValue={condIva}
                                error={errors.cond_iva}
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="telefono">Teléfono</Label>
                                <Input
                                    id="telefono"
                                    name="telefono"
                                    defaultValue={proveedor?.telefono ?? ''}
                                />
                                <InputError message={errors.telefono} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    defaultValue={proveedor?.email ?? ''}
                                />
                                <InputError message={errors.email} />
                            </div>
                            <div className="flex gap-2">
                                <Button disabled={processing}>Guardar</Button>
                                <Button variant="outline" asChild>
                                    <Link href={ProveedorController.index()}>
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

FormularioProveedor.layout = () => ({
    breadcrumbs: [
        { title: 'Proveedores', href: index() },
        { title: 'Formulario', href: ProveedorController.create() },
    ],
});
