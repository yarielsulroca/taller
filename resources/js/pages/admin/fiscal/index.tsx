import FiscalTallerController from '@/actions/App/Http/Controllers/Admin/FiscalTallerController';
import BotonArchivar from '@/components/taller/boton-archivar';
import BotonIcono from '@/components/taller/boton-icono';
import CampoSelect from '@/components/taller/campo-select';
import ErrorFlash from '@/components/taller/error-flash';
import ListadoMaestro from '@/components/taller/listado-maestro';
import { enlacesDePaginado } from '@/components/taller/paginacion';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { fiscal } from '@/routes/admin';
import { Form } from '@inertiajs/react';
import { FolderOpen } from 'lucide-react';
import type {
    OpcionesMaestros,
    Paginado,
    TallerFicha,
    TallerFiscalFicha,
} from '@/types';

export default function FiscalIndex({
    listado,
    filtros,
    taller,
    opciones,
    puedeEditar,
    puedeArca,
}: {
    listado: Paginado<TallerFicha>;
    filtros: { q: string; taller: number | null };
    taller: TallerFiscalFicha | null;
    opciones: OpcionesMaestros;
    puedeEditar: boolean;
    puedeArca: boolean;
}) {
    return (
        <ListadoMaestro
            titulo="Ficha fiscal"
            descripcion="Puntos de venta y ARCA del taller elegido. ARCA queda apagada hasta que un admin suba el certificado."
            q={filtros.q}
            buscar={FiscalTallerController.index.form()}
            enlaces={enlacesDePaginado(listado)}
        >
            <ErrorFlash />
            {!taller ? (
                <p className="text-muted-foreground text-sm">
                    Elegí un taller en el selector o abrí su ficha. Con Todos no
                    se configura la identidad fiscal.
                </p>
            ) : null}

            <div className="overflow-x-auto rounded-lg border">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-left">
                        <tr>
                            <th className="px-3 py-2 font-medium">
                                Razón social
                            </th>
                            <th className="px-3 py-2 font-medium">CUIT</th>
                            <th className="px-3 py-2 font-medium">IVA</th>
                            <th className="px-3 py-2 font-medium">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        {listado.data.length === 0 ? (
                            <tr>
                                <td
                                    className="text-muted-foreground px-3 py-6"
                                    colSpan={4}
                                >
                                    No hay talleres
                                    {filtros.q ? ' para esa búsqueda' : ''}.
                                </td>
                            </tr>
                        ) : (
                            listado.data.map((item) => (
                                <tr key={item.id} className="border-t">
                                    <td className="px-3 py-2">
                                        {item.razon_social}
                                    </td>
                                    <td className="px-3 py-2">
                                        {item.cuit_formato}
                                    </td>
                                    <td className="px-3 py-2">
                                        {item.cond_iva_etiqueta}
                                    </td>
                                    <td className="px-3 py-2">
                                        <BotonIcono
                                            icono={FolderOpen}
                                            etiqueta="Abrir ficha"
                                            variant="ghost"
                                            mostrarTexto={false}
                                            href={FiscalTallerController.index.url(
                                                {
                                                    query: {
                                                        taller: item.id,
                                                    },
                                                },
                                            )}
                                        />
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            {taller ? (
                <div className="grid gap-8 lg:grid-cols-2">
                    <section className="grid gap-4">
                        <h2 className="text-lg font-medium">
                            {taller.razon_social}
                        </h2>
                        <p className="text-muted-foreground text-sm">
                            CUIT {taller.cuit_formato} · {taller.cond_iva_etiqueta}
                        </p>
                        <h3 className="font-medium">Puntos de venta</h3>
                        {puedeEditar ? (
                            <Form
                                {...FiscalTallerController.guardarPunto.form()}
                                className="grid gap-3 rounded-lg border p-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <input
                                            type="hidden"
                                            name="taller_id"
                                            value={taller.id}
                                        />
                                        <div className="grid gap-2">
                                            <Label htmlFor="numero">
                                                Número
                                            </Label>
                                            <Input
                                                id="numero"
                                                name="numero"
                                                type="number"
                                                min={1}
                                                required
                                            />
                                            <InputError
                                                message={errors.numero}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="alias">Alias</Label>
                                            <Input
                                                id="alias"
                                                name="alias"
                                                placeholder="Casa central"
                                            />
                                        </div>
                                        <Button disabled={processing}>
                                            Agregar punto
                                        </Button>
                                    </>
                                )}
                            </Form>
                        ) : null}
                        <ul className="divide-y rounded-lg border">
                            {taller.puntos_venta.length === 0 ? (
                                <li className="text-muted-foreground px-3 py-2 text-sm">
                                    Sin lista: se admite cualquier punto de
                                    venta.
                                </li>
                            ) : (
                                taller.puntos_venta.map((punto) => (
                                    <li
                                        key={punto.id}
                                        className="flex items-center justify-between gap-2 px-3 py-2 text-sm"
                                    >
                                        <span>
                                            {String(punto.numero).padStart(
                                                4,
                                                '0',
                                            )}
                                            {punto.alias
                                                ? ` · ${punto.alias}`
                                                : ''}
                                            {punto.activo
                                                ? ''
                                                : ' (desactivado)'}
                                        </span>
                                        {puedeEditar && punto.activo ? (
                                            <BotonArchivar
                                                action={FiscalTallerController.desactivarPunto.url(
                                                    punto.id,
                                                )}
                                                etiqueta="Desactivar"
                                                elemento={`PV ${String(punto.numero).padStart(4, '0')}${punto.alias ? ` · ${punto.alias}` : ''}`}
                                            />
                                        ) : null}
                                    </li>
                                ))
                            )}
                        </ul>
                    </section>

                    <section className="grid gap-4">
                        <h3 className="font-medium">ARCA</h3>
                        <p className="text-sm">
                            {taller.arca_disponible
                                ? `Disponible · vence ${taller.arca_vence_el ?? '—'}`
                                : 'Apagada. Las sugerencias del padrón no se consultan.'}
                        </p>
                        {taller.tiene_certificado ? (
                            <p className="text-muted-foreground text-sm">
                                Hay un certificado cargado
                                {taller.arca_vence_el
                                    ? ` (vence ${taller.arca_vence_el})`
                                    : ''}
                                . La clave privada no se muestra.
                            </p>
                        ) : (
                            <p className="text-muted-foreground text-sm">
                                Todavía no hay certificado.
                            </p>
                        )}
                        {puedeArca ? (
                            <Form
                                {...FiscalTallerController.guardarArca.form()}
                                encType="multipart/form-data"
                                className="grid gap-3 rounded-lg border p-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <input
                                            type="hidden"
                                            name="taller_id"
                                            value={taller.id}
                                        />
                                        <CampoSelect
                                            name="activa"
                                            label="Activar sugerencias"
                                            opciones={[
                                                { value: '1', label: 'Sí' },
                                                { value: '0', label: 'No' },
                                            ]}
                                            defaultValue={
                                                taller.arca_activa ? '1' : '0'
                                            }
                                            required
                                        />
                                        <CampoSelect
                                            name="ambiente"
                                            label="Ambiente"
                                            opciones={
                                                opciones.ambiente_arca ?? []
                                            }
                                            defaultValue={taller.arca_ambiente}
                                            required
                                        />
                                        <div className="grid gap-2">
                                            <Label htmlFor="certificado">
                                                Certificado (.crt)
                                            </Label>
                                            <Input
                                                id="certificado"
                                                name="certificado"
                                                type="file"
                                                accept=".crt,.pem,.cer"
                                            />
                                            <InputError
                                                message={errors.certificado}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="clave">
                                                Clave privada (.key)
                                            </Label>
                                            <Input
                                                id="clave"
                                                name="clave"
                                                type="file"
                                                accept=".key,.pem"
                                            />
                                            <InputError
                                                message={errors.clave}
                                            />
                                        </div>
                                        <Button disabled={processing}>
                                            Guardar conexión ARCA
                                        </Button>
                                    </>
                                )}
                            </Form>
                        ) : (
                            <p className="text-muted-foreground text-sm">
                                Sólo un admin carga el certificado.
                            </p>
                        )}
                    </section>
                </div>
            ) : null}
        </ListadoMaestro>
    );
}

FiscalIndex.layout = () => ({
    breadcrumbs: [{ title: 'Ficha fiscal', href: fiscal() }],
});
