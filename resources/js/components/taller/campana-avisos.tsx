import { Link, router, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { useEffect, useState } from 'react';
import { index, stream } from '@/routes/notificaciones';

export default function CampanaAvisos() {
    const { notificacionesNoLeidas } = usePage().props;
    const [cantidad, setCantidad] = useState(
        typeof notificacionesNoLeidas === 'number' ? notificacionesNoLeidas : 0,
    );

    useEffect(() => {
        setCantidad(
            typeof notificacionesNoLeidas === 'number'
                ? notificacionesNoLeidas
                : 0,
        );
    }, [notificacionesNoLeidas]);

    useEffect(() => {
        let ultimoId = 0;
        let fuente: EventSource | null = null;
        let temporizador = 0;
        let vivo = true;

        const conectar = () => {
            if (!vivo) {
                return;
            }

            fuente?.close();
            fuente = new EventSource(
                stream.url({ query: { desde: ultimoId } }),
            );

            fuente.addEventListener('notificacion', () => {
                setCantidad((actual) => actual + 1);
                router.reload({ only: ['notificacionesNoLeidas'] });
            });

            fuente.addEventListener('ping', ((evento: MessageEvent) => {
                try {
                    const datos = JSON.parse(String(evento.data)) as {
                        ultimo_id?: number;
                    };
                    if (typeof datos.ultimo_id === 'number') {
                        ultimoId = datos.ultimo_id;
                    }
                } catch {
                    // ping sin payload
                }
            }) as EventListener);

            fuente.onerror = () => {
                fuente?.close();
                window.clearTimeout(temporizador);
                // Reintento breve para no saturar `artisan serve`.
                temporizador = window.setTimeout(conectar, 1500);
            };
        };

        conectar();

        return () => {
            vivo = false;
            window.clearTimeout(temporizador);
            fuente?.close();
        };
    }, []);

    return (
        <Link
            href={index()}
            className="relative inline-flex h-9 w-9 items-center justify-center rounded-md hover:bg-muted"
            aria-label={
                cantidad > 0
                    ? `Notificaciones, ${cantidad} sin leer`
                    : 'Notificaciones'
            }
        >
            <Bell className="h-4 w-4" />
            {cantidad > 0 ? (
                <span className="bg-destructive text-destructive-foreground absolute -top-0.5 -right-0.5 min-w-4 rounded-full px-1 text-center text-[10px] leading-4">
                    {cantidad > 99 ? '99+' : cantidad}
                </span>
            ) : null}
        </Link>
    );
}
