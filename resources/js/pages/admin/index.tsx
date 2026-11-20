import CatalogoController from '@/actions/App/Http/Controllers/Admin/CatalogoController';
import BotonArchivar from '@/components/taller/boton-archivar';
import CampoSelect from '@/components/taller/campo-select';
import ListadoMaestro from '@/components/taller/listado-maestro';
import ErrorFlash from '@/components/taller/error-flash';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin';
import { Form } from '@inertiajs/react';
import type { OpcionesMaestros, RubroFicha, TipoPagoFicha } from '@/types';

export default function AdminIndex({
    rubros,
    tiposPago,
    filtros,
    opciones,
    puedeEditar,
}: {
    rubros: RubroFicha[];
    tiposPago: TipoPagoFicha[];
    filtros: { q: string };
    opciones: OpcionesMaestros;
    puedeEditar: boolean;
}) {
    return (
        <ListadoMaestro
            titulo="Rubros y tipos de pago"
            descripcion="Catálogos compartidos por todos los talleres."
            q={filtros.q}
            buscar={CatalogoController.index.form()}
        >
            <ErrorFlash />
            <div className="grid gap-8 lg:grid-cols-2">
                <section className="grid gap-4">
                    <h2 className="text-lg font-medium">Rubros</h2>
                    {puedeEditar ? (
                        <Form
                            {...CatalogoController.storeRubro.form()}
                            className="grid gap-3 rounded-lg border p-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="nombre">Nombre</Label>
                                        <Input
                                            id="nombre"
                                            name="nombre"
                                            required
                                        />
                                        <InputError message={errors.nombre} />
                                    </div>
                                    <CampoSelect
                                        name="tipo"
                                        label="Tipo"
                                        opciones={opciones.tipo_rubro}
                                        required
                                    />
                                    <Button disabled={processing}>
                                        Agregar rubro
                                    </Button>
                                </>
                            )}
                        </Form>
                    ) : null}
                    <ul className="divide-y rounded-lg border">
                        {rubros.map((rubro) => (
                            <li
                                key={rubro.id}
                                className="flex items-center justify-between gap-2 px-3 py-2 text-sm"
                            >
                                <span>
                                    {rubro.nombre}{' '}
                                    <span className="text-muted-foreground">
                                        ({rubro.tipo_etiqueta})
                                    </span>
                                </span>
                                {puedeEditar ? (
                                    <BotonArchivar
                                        action={CatalogoController.archivarRubro.url(
                                            rubro.id,
                                        )}
                                        elemento={rubro.nombre}
                                    />
                                ) : null}
                            </li>
                        ))}
                    </ul>
                </section>

                <section className="grid gap-4">
                    <h2 className="text-lg font-medium">Tipos de pago</h2>
                    {puedeEditar ? (
                        <Form
                            {...CatalogoController.storeTipoPago.form()}
                            className="grid gap-3 rounded-lg border p-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="nombre_tipo">
                                            Nombre
                                        </Label>
                                        <Input
                                            id="nombre_tipo"
                                            name="nombre"
                                            required
                                        />
                                        <InputError message={errors.nombre} />
                                    </div>
                                    <Button disabled={processing}>
                                        Agregar tipo
                                    </Button>
                                </>
                            )}
                        </Form>
                    ) : null}
                    <ul className="divide-y rounded-lg border">
                        {tiposPago.map((tipo) => (
                            <li
                                key={tipo.id}
                                className="flex items-center justify-between gap-2 px-3 py-2 text-sm"
                            >
                                <span>{tipo.nombre}</span>
                                {puedeEditar ? (
                                    <BotonArchivar
                                        action={CatalogoController.archivarTipoPago.url(
                                            tipo.id,
                                        )}
                                        elemento={tipo.nombre}
                                    />
                                ) : null}
                            </li>
                        ))}
                    </ul>
                </section>
            </div>
        </ListadoMaestro>
    );
}

AdminIndex.layout = () => ({
    breadcrumbs: [{ title: 'Administración', href: index() }],
});
