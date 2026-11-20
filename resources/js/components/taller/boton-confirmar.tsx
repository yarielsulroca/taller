import BotonIcono from '@/components/taller/boton-icono';
import ConfirmacionAccion from '@/components/taller/confirmacion-accion';
import { router } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';

export default function BotonConfirmar({
    action,
    method = 'post',
    icono,
    etiqueta,
    elemento,
    titulo,
    descripcion,
    confirmarEtiqueta,
    variant = 'ghost',
    mostrarTexto = false,
    datos = {},
}: {
    action: string;
    method?: 'post' | 'put' | 'patch' | 'delete';
    icono: LucideIcon;
    etiqueta: string;
    elemento?: string;
    titulo?: string;
    descripcion?: string;
    confirmarEtiqueta?: string;
    variant?: 'default' | 'destructive' | 'outline' | 'secondary' | 'ghost' | 'link';
    mostrarTexto?: boolean;
    datos?: Record<string, string>;
}) {
    const [abierto, setAbierto] = useState(false);
    const [ocupado, setOcupado] = useState(false);

    return (
        <>
            <BotonIcono
                icono={icono}
                etiqueta={etiqueta}
                variant={variant}
                mostrarTexto={mostrarTexto}
                disabled={ocupado}
                onClick={() => setAbierto(true)}
            />
            <ConfirmacionAccion
                abierto={abierto}
                onOpenChange={setAbierto}
                titulo={titulo ?? `¿${etiqueta}?`}
                descripcion={
                    descripcion ??
                    (elemento ? (
                        <>
                            Vas a {etiqueta.toLowerCase()}{' '}
                            <strong>{elemento}</strong>. Esta acción conviene
                            confirmarla antes de seguir.
                        </>
                    ) : (
                        <>
                            ¿Seguro que querés {etiqueta.toLowerCase()} este
                            elemento?
                        </>
                    ))
                }
                confirmarEtiqueta={
                    confirmarEtiqueta ?? `Sí, ${etiqueta.toLowerCase()}`
                }
                ocupado={ocupado}
                onConfirmar={() => {
                    setOcupado(true);
                    const opciones = {
                        preserveScroll: true,
                        onFinish: () => {
                            setOcupado(false);
                            setAbierto(false);
                        },
                    };

                    if (method === 'put') {
                        router.put(action, datos, opciones);
                    } else if (method === 'patch') {
                        router.patch(action, datos, opciones);
                    } else if (method === 'delete') {
                        router.delete(action, opciones);
                    } else {
                        router.post(action, datos, opciones);
                    }
                }}
            />
        </>
    );
}
