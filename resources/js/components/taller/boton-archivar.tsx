import BotonIcono from '@/components/taller/boton-icono';
import ConfirmacionAccion from '@/components/taller/confirmacion-accion';
import { router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useState } from 'react';

export default function BotonArchivar({
    action,
    etiqueta = 'Archivar',
    elemento,
}: {
    action: string;
    etiqueta?: string;
    /** Nombre del registro, para el cartel de aviso. */
    elemento?: string;
}) {
    const [abierto, setAbierto] = useState(false);
    const [ocupado, setOcupado] = useState(false);

    return (
        <>
            <BotonIcono
                icono={Trash2}
                etiqueta={etiqueta}
                variant="ghost"
                mostrarTexto={false}
                disabled={ocupado}
                onClick={() => setAbierto(true)}
            />
            <ConfirmacionAccion
                abierto={abierto}
                onOpenChange={setAbierto}
                titulo={`¿${etiqueta}?`}
                descripcion={
                    <>
                        {elemento ? (
                            <>
                                Vas a {etiqueta.toLowerCase()}{' '}
                                <strong>{elemento}</strong>.
                            </>
                        ) : (
                            <>Vas a {etiqueta.toLowerCase()} este elemento.</>
                        )}{' '}
                        No se borra: queda fuera de las listas activas y se
                        puede recuperar después.
                    </>
                }
                confirmarEtiqueta={`Sí, ${etiqueta.toLowerCase()}`}
                ocupado={ocupado}
                onConfirmar={() => {
                    setOcupado(true);
                    router.post(
                        action,
                        {},
                        {
                            preserveScroll: true,
                            onFinish: () => {
                                setOcupado(false);
                                setAbierto(false);
                            },
                        },
                    );
                }}
            />
        </>
    );
}
