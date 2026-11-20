import TrabajadorController from '@/actions/App/Http/Controllers/Admin/TrabajadorController';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { trabajadores } from '@/routes/admin';
import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import type { OpcionesMaestros, TrabajadorFicha } from '@/types';

export default function FormularioTrabajador({
    trabajador,
    opciones,
}: {
    trabajador: TrabajadorFicha | null;
    opciones: OpcionesMaestros;
}) {
    const titulo = trabajador ? 'Editar trabajador' : 'Nuevo trabajador';
    const form = trabajador
        ? TrabajadorController.update.form(trabajador.id)
        : TrabajadorController.store.form();
    const [entra, setEntra] = useState(trabajador?.puede_entrar ?? false);
    const [tipo, setTipo] = useState(
        trabajador?.tipo_remuneracion ?? 'sueldo',
    );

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
                                    defaultValue={trabajador?.nombre ?? ''}
                                />
                                <InputError message={errors.nombre} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="tipo_remuneracion">
                                    Tipo de remuneración
                                </Label>
                                <select
                                    id="tipo_remuneracion"
                                    name="tipo_remuneracion"
                                    required
                                    value={tipo}
                                    onChange={(evento) =>
                                        setTipo(evento.target.value)
                                    }
                                    className="border-input flex h-9 w-full rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs"
                                >
                                    {opciones.tipo_remuneracion.map(
                                        (opcion) => (
                                            <option
                                                key={opcion.value}
                                                value={opcion.value}
                                            >
                                                {opcion.label}
                                            </option>
                                        ),
                                    )}
                                </select>
                                <InputError message={errors.tipo_remuneracion} />
                            </div>
                            <CampoSelect
                                name="periodicidad_pago"
                                label="Periodicidad"
                                opciones={opciones.periodicidad_pago}
                                defaultValue={trabajador?.periodicidad_pago}
                                error={errors.periodicidad_pago}
                                required
                            />
                            {tipo === 'sueldo' ? (
                                <div className="grid gap-2">
                                    <Label htmlFor="monto_periodo">
                                        Monto del período
                                    </Label>
                                    <Input
                                        id="monto_periodo"
                                        name="monto_periodo"
                                        defaultValue={
                                            trabajador?.monto_periodo ?? ''
                                        }
                                    />
                                    <InputError message={errors.monto_periodo} />
                                </div>
                            ) : null}
                            {tipo === 'jornal' ? (
                                <div className="grid gap-2">
                                    <Label htmlFor="valor_hora">
                                        Valor hora
                                    </Label>
                                    <Input
                                        id="valor_hora"
                                        name="valor_hora"
                                        defaultValue={
                                            trabajador?.valor_hora ?? ''
                                        }
                                    />
                                    <InputError message={errors.valor_hora} />
                                </div>
                            ) : null}
                            {tipo === 'comision' ? (
                                <div className="grid gap-2">
                                    <Label htmlFor="porcentaje_comision">
                                        Comisión %
                                    </Label>
                                    <Input
                                        id="porcentaje_comision"
                                        name="porcentaje_comision"
                                        defaultValue={
                                            trabajador?.porcentaje_comision ??
                                            ''
                                        }
                                    />
                                    <InputError
                                        message={errors.porcentaje_comision}
                                    />
                                </div>
                            ) : null}

                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    name="puede_entrar"
                                    value="1"
                                    checked={entra}
                                    onChange={(evento) =>
                                        setEntra(evento.target.checked)
                                    }
                                />
                                Puede entrar al sistema
                            </label>

                            {entra ? (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="email">Email</Label>
                                        <Input
                                            id="email"
                                            name="email"
                                            type="email"
                                            required
                                            defaultValue={
                                                trabajador?.email ?? ''
                                            }
                                        />
                                        <InputError message={errors.email} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="password">
                                            Contraseña
                                            {trabajador
                                                ? ' (vacía para no cambiar)'
                                                : ''}
                                        </Label>
                                        <Input
                                            id="password"
                                            name="password"
                                            type="password"
                                        />
                                        <InputError message={errors.password} />
                                    </div>
                                    <fieldset className="grid gap-2">
                                        <legend className="text-sm font-medium">
                                            Roles
                                        </legend>
                                        {opciones.roles.map((rol) => (
                                            <label
                                                key={rol.value}
                                                className="flex items-center gap-2 text-sm"
                                            >
                                                <input
                                                    type="checkbox"
                                                    name="roles[]"
                                                    value={rol.value}
                                                    defaultChecked={trabajador?.roles.includes(
                                                        rol.value,
                                                    )}
                                                />
                                                {rol.label}
                                            </label>
                                        ))}
                                        <InputError message={errors.roles} />
                                    </fieldset>
                                </>
                            ) : null}

                            <div className="flex gap-2">
                                <Button disabled={processing}>Guardar</Button>
                                <Button variant="outline" asChild>
                                    <Link href={TrabajadorController.index()}>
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

FormularioTrabajador.layout = () => ({
    breadcrumbs: [
        { title: 'Trabajadores', href: trabajadores() },
        { title: 'Formulario', href: TrabajadorController.create() },
    ],
});
