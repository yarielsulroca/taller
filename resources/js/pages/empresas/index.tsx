import EmpresaController from '@/actions/App/Http/Controllers/EmpresaController';
import AccionesFila from '@/components/taller/acciones-fila';
import ListadoMaestro from '@/components/taller/listado-maestro';
import { index } from '@/routes/empresas';
import { enlacesDePaginado } from '@/components/taller/paginacion';
import type { EmpresaFicha, Paginado } from '@/types';

export default function EmpresasIndex({
    empresas,
    filtros,
    puedeEditar,
}: {
    empresas: Paginado<EmpresaFicha>;
    filtros: { q: string };
    puedeEditar: boolean;
}) {
    return (
        <ListadoMaestro
            titulo="Empresas"
            descripcion="Empresas de los clientes. El CUIT es único."
            q={filtros.q}
            buscar={EmpresaController.index.form()}
            nuevoHref={puedeEditar ? EmpresaController.create.url() : undefined}
            nuevoTexto="Nueva empresa"
            enlaces={enlacesDePaginado(empresas)}
        >
            <div className="overflow-x-auto rounded-lg border">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-left">
                        <tr>
                            <th className="px-3 py-2 font-medium">Razón social</th>
                            <th className="px-3 py-2 font-medium">CUIT</th>
                            <th className="px-3 py-2 font-medium">IVA</th>
                            {puedeEditar ? (
                                <th className="px-3 py-2 font-medium">Acciones</th>
                            ) : null}
                        </tr>
                    </thead>
                    <tbody>
                        {empresas.data.length === 0 ? (
                            <tr>
                                <td
                                    className="text-muted-foreground px-3 py-6"
                                    colSpan={puedeEditar ? 4 : 3}
                                >
                                    No hay empresas
                                    {filtros.q ? ' para esa búsqueda' : ''}.
                                </td>
                            </tr>
                        ) : (
                            empresas.data.map((empresa) => (
                                <tr key={empresa.id} className="border-t">
                                    <td className="px-3 py-2">
                                        {empresa.razon_social}
                                    </td>
                                    <td className="px-3 py-2">
                                        {empresa.cuit_formato}
                                    </td>
                                    <td className="px-3 py-2">
                                        {empresa.cond_iva_etiqueta}
                                    </td>
                                    {puedeEditar ? (
                                        <td className="px-3 py-2">
                                            <AccionesFila
                                                editarHref={EmpresaController.edit.url(
                                                    empresa.id,
                                                )}
                                                archivarAction={EmpresaController.archivar.url(
                                                    empresa.id,
                                                )}
                                                elemento={empresa.razon_social}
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

EmpresasIndex.layout = () => ({
    breadcrumbs: [{ title: 'Empresas', href: index() }],
});
