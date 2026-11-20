import ClienteController from '@/actions/App/Http/Controllers/ClienteController';
import AccionesFila from '@/components/taller/acciones-fila';
import ListadoMaestro from '@/components/taller/listado-maestro';
import { Button } from '@/components/ui/button';
import { index as empresas } from '@/routes/empresas';
import { index } from '@/routes/clientes';
import { Link } from '@inertiajs/react';
import { enlacesDePaginado } from '@/components/taller/paginacion';
import type { ClienteFicha, Paginado } from '@/types';

export default function ClientesIndex({
    clientes,
    filtros,
    puedeEditar,
}: {
    clientes: Paginado<ClienteFicha>;
    filtros: { q: string };
    puedeEditar: boolean;
}) {
    return (
        <ListadoMaestro
            titulo="Clientes"
            descripcion="Personas o empresas que traen vehículos al taller."
            q={filtros.q}
            buscar={ClienteController.index.form()}
            nuevoHref={puedeEditar ? ClienteController.create.url() : undefined}
            nuevoTexto="Nuevo cliente"
            extraAcciones={
                <Button variant="outline" asChild>
                    <Link href={empresas()}>Empresas</Link>
                </Button>
            }
            enlaces={enlacesDePaginado(clientes)}
        >
            <div className="overflow-x-auto rounded-lg border">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-left">
                        <tr>
                            <th className="px-3 py-2 font-medium">Nombre</th>
                            <th className="px-3 py-2 font-medium">Documento</th>
                            <th className="px-3 py-2 font-medium">Empresa</th>
                            <th className="px-3 py-2 font-medium">IVA</th>
                            {puedeEditar ? (
                                <th className="px-3 py-2 font-medium">Acciones</th>
                            ) : null}
                        </tr>
                    </thead>
                    <tbody>
                        {clientes.data.length === 0 ? (
                            <tr>
                                <td
                                    className="text-muted-foreground px-3 py-6"
                                    colSpan={puedeEditar ? 5 : 4}
                                >
                                    No hay clientes
                                    {filtros.q ? ' para esa búsqueda' : ''}.
                                </td>
                            </tr>
                        ) : (
                            clientes.data.map((cliente) => (
                                <tr key={cliente.id} className="border-t">
                                    <td className="px-3 py-2">
                                        {cliente.nombre}
                                    </td>
                                    <td className="px-3 py-2">
                                        {cliente.nro_doc}
                                    </td>
                                    <td className="px-3 py-2">
                                        {cliente.empresa_nombre ?? '—'}
                                    </td>
                                    <td className="px-3 py-2">
                                        {cliente.cond_iva_etiqueta}
                                    </td>
                                    {puedeEditar ? (
                                        <td className="px-3 py-2">
                                            <AccionesFila
                                                editarHref={ClienteController.edit.url(
                                                    cliente.id,
                                                )}
                                                archivarAction={ClienteController.archivar.url(
                                                    cliente.id,
                                                )}
                                                elemento={cliente.nombre}
                                            />
                                        </td>
                                    ) : null}
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>
        </ListadoMaestro>
    );
}

ClientesIndex.layout = () => ({
    breadcrumbs: [{ title: 'Clientes', href: index() }],
});
