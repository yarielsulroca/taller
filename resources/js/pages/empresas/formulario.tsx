import EmpresaController from '@/actions/App/Http/Controllers/EmpresaController';
import BuscarArca from '@/components/taller/buscar-arca';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/empresas';
import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import type { EmpresaFicha, OpcionesMaestros } from '@/types';

export default function FormularioEmpresa({
    empresa,
    opciones,
}: {
    empresa: EmpresaFicha | null;
    opciones: OpcionesMaestros;
}) {
    const titulo = empresa ? 'Editar empresa' : 'Nueva empresa';
    const form = empresa
        ? EmpresaController.update.form(empresa.id)
        : EmpresaController.store.form();
    const [razon, setRazon] = useState(empresa?.razon_social ?? '');
    const [cuit, setCuit] = useState(empresa?.cuit ?? '');
    const [condIva, setCondIva] = useState(empresa?.cond_iva ?? '');
    const [direccion, setDireccion] = useState(empresa?.direccion ?? '');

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
                                    setDireccion(
                                        sugerencia.domicilio ?? direccion,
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
                            <CampoSelect
                                name="tipo_persona"
                                label="Tipo de persona"
                                opciones={opciones.tipo_persona}
                                defaultValue={empresa?.tipo_persona}
                                error={errors.tipo_persona}
                                required
                            />
                            <CampoSelect
                                name="forma_juridica"
                                label="Forma jurídica"
                                opciones={opciones.forma_juridica}
                                defaultValue={empresa?.forma_juridica}
                                error={errors.forma_juridica}
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="telefono">Teléfono</Label>
                                <Input
                                    id="telefono"
                                    name="telefono"
                                    defaultValue={empresa?.telefono ?? ''}
                                />
                                <InputError message={errors.telefono} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    defaultValue={empresa?.email ?? ''}
                                />
                                <InputError message={errors.email} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="direccion">Dirección</Label>
                                <Input
                                    id="direccion"
                                    name="direccion"
                                    value={direccion}
                                    onChange={(evento) =>
                                        setDireccion(evento.target.value)
                                    }
                                />
                                <InputError message={errors.direccion} />
                            </div>
                            <div className="flex gap-2">
                                <Button disabled={processing}>Guardar</Button>
                                <Button variant="outline" asChild>
                                    <Link href={EmpresaController.index()}>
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

FormularioEmpresa.layout = () => ({
    breadcrumbs: [
        { title: 'Empresas', href: index() },
        { title: 'Formulario', href: EmpresaController.create() },
    ],
});
