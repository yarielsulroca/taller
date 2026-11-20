import TrabajadorController from '@/actions/App/Http/Controllers/Admin/TrabajadorController';
import AccionesFila from '@/components/taller/acciones-fila';
import ListadoMaestro from '@/components/taller/listado-maestro';
import { trabajadores } from '@/routes/admin';
import { enlacesDePaginado } from '@/components/taller/paginacion';
import type { Paginado, TrabajadorFicha } from '@/types';

export default function TrabajadoresIndex({
    trabajadores: listado,
    filtros,
    puedeEditar,
}: {
    trabajadores: Paginado<TrabajadorFicha>;
    filtros: { q: string };
    puedeEditar: boolean;
}) {
    return (
        <ListadoMaestro
            titulo="Trabajadores"
            descripcion="Remuneración y, si corresponde, acceso al sistema."
            q={filtros.q}
            buscar={TrabajadorController.index.form()}
            nuevoHref={
                puedeEditar ? TrabajadorController.create.url() : undefined
            }
            nuevoTexto="Nuevo trabajador"
            enlaces={enlacesDePaginado(listado)}
        >
            <div className="overflow-x-auto rounded-lg border">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-left">
                        <tr>
                            <th className="px-3 py-2 font-medium">Nombre</th>
                            <th className="px-3 py-2 font-medium">
                                Remuneración
                            </th>
                            <th className="px-3 py-2 font-medium">Acceso</th>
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
                                    colSpan={puedeEditar ? 4 : 3}
                                >
                                    No hay trabajadores
                                    {filtros.q ? ' para esa búsqueda' : ''}.
                                </td>
                            </tr>
                        ) : (
                            listado.data.map((trabajador) => (
                                <tr key={trabajador.id} className="border-t">
                                    <td className="px-3 py-2">
                                        {trabajador.nombre}
                                    </td>
                                    <td className="px-3 py-2">
                                        {trabajador.tipo_remuneracion_etiqueta}
                                    </td>
                                    <td className="px-3 py-2">
                                        {trabajador.puede_entrar
                                            ? trabajador.email
                                            : 'No entra'}
                                    </td>
                                    {puedeEditar ? (
                                        <td className="px-3 py-2">
                                            <AccionesFila
                                                editarHref={TrabajadorController.edit.url(
                                                    trabajador.id,
                                                )}
                                                archivarAction={TrabajadorController.archivar.url(
                                                    trabajador.id,
                                                )}
                                                elemento={trabajador.nombre}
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

TrabajadoresIndex.layout = () => ({
    breadcrumbs: [{ title: 'Trabajadores', href: trabajadores() }],
});
