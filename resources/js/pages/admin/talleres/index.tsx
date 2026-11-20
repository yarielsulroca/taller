import TallerController from '@/actions/App/Http/Controllers/Admin/TallerController';
import AccionesFila from '@/components/taller/acciones-fila';
import ListadoMaestro from '@/components/taller/listado-maestro';
import { talleres } from '@/routes/admin';
import { enlacesDePaginado } from '@/components/taller/paginacion';
import type { Paginado, TallerFicha } from '@/types';

export default function TalleresIndex({
    listado,
    filtros,
    puedeEditar,
}: {
    listado: Paginado<TallerFicha>;
    filtros: { q: string };
    puedeEditar: boolean;
}) {
    return (
        <ListadoMaestro
            titulo="Talleres"
            descripcion="Cada taller tiene su razón social, CUIT y condición de IVA."
            q={filtros.q}
            buscar={TallerController.index.form()}
            nuevoHref={puedeEditar ? TallerController.create.url() : undefined}
            nuevoTexto="Nuevo taller"
            enlaces={enlacesDePaginado(listado)}
        >
            <div className="overflow-x-auto rounded-lg border">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-left">
                        <tr>
                            <th className="px-3 py-2 font-medium">Razón social</th>
                            <th className="px-3 py-2 font-medium">CUIT</th>
                            <th className="px-3 py-2 font-medium">IVA</th>
                            <th className="px-3 py-2 font-medium">Domicilio</th>
                            {puedeEditar ? (
                                <th className="px-3 py-2 font-medium">Acciones</th>
                            ) : null}
                        </tr>
                    </thead>
                    <tbody>
                        {listado.data.length === 0 ? (
                            <tr>
                                <td
                                    className="text-muted-foreground px-3 py-6"
                                    colSpan={puedeEditar ? 5 : 4}
                                >
                                    No hay talleres
                                    {filtros.q ? ' para esa búsqueda' : ''}.
                                </td>
                            </tr>
                        ) : (
                            listado.data.map((taller) => (
                                <tr key={taller.id} className="border-t">
                                    <td className="px-3 py-2">
                                        {taller.razon_social}
                                    </td>
                                    <td className="px-3 py-2">
                                        {taller.cuit_formato}
                                    </td>
                                    <td className="px-3 py-2">
                                        {taller.cond_iva_etiqueta}
                                    </td>
                                    <td className="px-3 py-2">
                                        {taller.domicilio ?? '—'}
                                    </td>
                                    {puedeEditar ? (
                                        <td className="px-3 py-2">
                                            <AccionesFila
                                                editarHref={TallerController.edit.url(
                                                    taller.id,
                                                )}
                                                archivarAction={TallerController.archivar.url(
                                                    taller.id,
                                                )}
                                                elemento={taller.razon_social}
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

TalleresIndex.layout = () => ({
    breadcrumbs: [{ title: 'Talleres', href: talleres() }],
});
