import ClienteController from '@/actions/App/Http/Controllers/ClienteController';
import BuscarArca from '@/components/taller/buscar-arca';
import BusquedaAutocompletada from '@/components/taller/busqueda-autocompletada';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/clientes';
import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import type { ClienteFicha, OpcionesMaestros } from '@/types';

export default function FormularioCliente({
    cliente,
    opciones,
}: {
    cliente: ClienteFicha | null;
    opciones: OpcionesMaestros;
}) {
    const titulo = cliente ? 'Editar cliente' : 'Nuevo cliente';
    const form = cliente
        ? ClienteController.update.form(cliente.id)
        : ClienteController.store.form();
    const [nombre, setNombre] = useState(cliente?.nombre ?? '');
    const [nroDoc, setNroDoc] = useState(cliente?.nro_doc ?? '');
    const [condIva, setCondIva] = useState(cliente?.cond_iva ?? '');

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
                                <Label htmlFor="nombre">Nombre</Label>
                                <Input
                                    id="nombre"
                                    name="nombre"
                                    required
                                    value={nombre}
                                    onChange={(evento) =>
                                        setNombre(evento.target.value)
                                    }
                                />
                                <InputError message={errors.nombre} />
                            </div>
                            <CampoSelect
                                name="tipo_doc"
                                label="Tipo de documento"
                                opciones={opciones.tipo_doc}
                                defaultValue={cliente?.tipo_doc}
                                error={errors.tipo_doc}
                                required
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="nro_doc">Número</Label>
                                <Input
                                    id="nro_doc"
                                    name="nro_doc"
                                    required
                                    value={nroDoc}
                                    onChange={(evento) =>
                                        setNroDoc(evento.target.value)
                                    }
                                />
                                <InputError message={errors.nro_doc} />
                            </div>
                            <BuscarArca
                                cuit={nroDoc}
                                onSugerir={(sugerencia) => {
                                    setNombre(sugerencia.razon_social);
                                    setCondIva(sugerencia.cond_iva ?? condIva);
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
                                defaultValue={cliente?.tipo_persona}
                                error={errors.tipo_persona}
                                required
                            />
                            <CampoSelect
                                name="forma_juridica"
                                label="Forma jurídica"
                                opciones={opciones.forma_juridica}
                                defaultValue={cliente?.forma_juridica}
                                error={errors.forma_juridica}
                            />
                            <BusquedaAutocompletada
                                recurso="empresas"
                                name="empresa_id"
                                label="Empresa (opcional)"
                                value={cliente?.empresa_id}
                                etiquetaInicial={cliente?.empresa_nombre}
                            />
                            <InputError message={errors.empresa_id} />
                            <div className="grid gap-2">
                                <Label htmlFor="telefono">Teléfono</Label>
                                <Input
                                    id="telefono"
                                    name="telefono"
                                    defaultValue={cliente?.telefono ?? ''}
                                />
                                <InputError message={errors.telefono} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    defaultValue={cliente?.email ?? ''}
                                />
                                <InputError message={errors.email} />
                            </div>
                            <div className="flex gap-2">
                                <Button disabled={processing}>Guardar</Button>
                                <Button variant="outline" asChild>
                                    <Link href={ClienteController.index()}>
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

FormularioCliente.layout = () => ({
    breadcrumbs: [
        { title: 'Clientes', href: index() },
        { title: 'Formulario', href: ClienteController.create() },
    ],
});
