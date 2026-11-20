import ProveedorController from '@/actions/App/Http/Controllers/ProveedorController';
import AccionesFila from '@/components/taller/acciones-fila';
import ListadoMaestro from '@/components/taller/listado-maestro';
import { index } from '@/routes/proveedores';
import { enlacesDePaginado } from '@/components/taller/paginacion';
import type { Paginado, ProveedorFicha } from '@/types';

export default function ProveedoresIndex({
    proveedores,
    filtros,
    puedeEditar,
}: {
    proveedores: Paginado<ProveedorFicha>;
    filtros: { q: string };
    puedeEditar: boolean;
}) {
    return (
        <ListadoMaestro
            titulo="Proveedores"
            descripcion="El CUIT identifica al proveedor y no se puede repetir."
            q={filtros.q}
            buscar={ProveedorController.index.form()}
            nuevoHref={
                puedeEditar ? ProveedorController.create.url() : undefined
            }
            nuevoTexto="Nuevo proveedor"
            enlaces={enlacesDePaginado(proveedores)}
        >
            <div className="overflow-x-auto rounded-lg border">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-left">
                        <tr>
                            <th className="px-3 py-2 font-medium">Razón social</th>
                            <th className="px-3 py-2 font-medium">CUIT</th>
                            <th className="px-3 py-2 font-medium">Pago</th>
                            {puedeEditar ? (
                                <th className="px-3 py-2 font-medium">Acciones</th>
                            ) : null}
                        </tr>
                    </thead>
                    <tbody>
                        {proveedores.data.length === 0 ? (
                            <tr>
                                <td
                                    className="text-muted-foreground px-3 py-6"
                                    colSpan={puedeEditar ? 4 : 3}
                                >
                                    No hay proveedores
                                    {filtros.q ? ' para esa búsqueda' : ''}.
                                </td>
                            </tr>
                        ) : (
                            proveedores.data.map((proveedor) => (
                                <tr key={proveedor.id} className="border-t">
                                    <td className="px-3 py-2">
                                        {proveedor.razon_social}
                                    </td>
                                    <td className="px-3 py-2">
                                        {proveedor.cuit_formato}
                                    </td>
                                    <td className="px-3 py-2">
                                        {proveedor.cond_pago_etiqueta}
                                    </td>
                                    {puedeEditar ? (
                                        <td className="px-3 py-2">
                                            <AccionesFila
                                                editarHref={ProveedorController.edit.url(
                                                    proveedor.id,
                                                )}
                                                archivarAction={ProveedorController.archivar.url(
                                                    proveedor.id,
                                                )}
                                                elemento={proveedor.razon_social}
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

ProveedoresIndex.layout = () => ({
    breadcrumbs: [{ title: 'Proveedores', href: index() }],
});
