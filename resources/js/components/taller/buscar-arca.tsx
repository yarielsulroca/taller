import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import PadronController from '@/actions/App/Http/Controllers/PadronController';
import { Button } from '@/components/ui/button';
import type { SugerenciaPadron } from '@/types';

export default function BuscarArca({
    cuit,
    onSugerir,
}: {
    cuit: string;
    onSugerir: (sugerencia: SugerenciaPadron) => void;
}) {
    const { tallerElegido } = usePage().props;
    const [disponible, setDisponible] = useState(false);
    const [aviso, setAviso] = useState<string | null>(null);
    const [buscando, setBuscando] = useState(false);

    useEffect(() => {
        if (!tallerElegido) {
            setDisponible(false);

            return;
        }

        let cancelado = false;

        void fetch(
            PadronController.estado.url({
                query: { taller: tallerElegido },
            }),
            {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            },
        )
            .then((respuesta) => respuesta.json())
            .then((datos: { disponible?: boolean }) => {
                if (!cancelado) {
                    setDisponible(Boolean(datos.disponible));
                }
            })
            .catch(() => {
                if (!cancelado) {
                    setDisponible(false);
                }
            });

        return () => {
            cancelado = true;
        };
    }, [tallerElegido]);

    if (!disponible) {
        return null;
    }

    const buscar = async () => {
        const limpio = cuit.replace(/\D/g, '');

        if (limpio.length !== 11) {
            setAviso('El CUIT tiene que tener 11 dígitos.');

            return;
        }

        setBuscando(true);
        setAviso('Consultando padrón…');

        try {
            const respuesta = await fetch(
                PadronController.sugerir.url(limpio, {
                    query: { taller: tallerElegido },
                }),
                {
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                },
            );
            const datos = (await respuesta.json()) as {
                sugerencia?: SugerenciaPadron | null;
            };

            if (!datos.sugerencia) {
                setAviso('ARCA no devolvió datos. Completá a mano.');

                return;
            }

            onSugerir(datos.sugerencia);
            setAviso('Revisá lo sugerido. No se guardó nada todavía.');
        } catch {
            setAviso('No se pudo consultar ARCA. Completá a mano.');
        } finally {
            setBuscando(false);
        }
    };

    return (
        <div className="grid gap-1">
            <Button
                type="button"
                variant="outline"
                disabled={buscando}
                onClick={() => void buscar()}
            >
                Buscar en ARCA
            </Button>
            {aviso ? (
                <p className="text-muted-foreground text-sm">{aviso}</p>
            ) : null}
        </div>
    );
}
