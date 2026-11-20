import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/**
 * Barra de progreso visible en tablet/teléfono mientras Inertia navega o envía.
 */
export default function BarCarga() {
    const [activo, setActivo] = useState(false);
    const [progreso, setProgreso] = useState(0);

    useEffect(() => {
        let animacion = 0;
        let cierre = 0;

        const limpiar = () => {
            window.clearInterval(animacion);
            window.clearTimeout(cierre);
        };

        const iniciar = () => {
            limpiar();
            setActivo(true);
            setProgreso(14);
            animacion = window.setInterval(() => {
                setProgreso((actual) =>
                    actual >= 90 ? actual : actual + Math.max(0.8, (92 - actual) * 0.07),
                );
            }, 160);
        };

        const terminar = () => {
            window.clearInterval(animacion);
            setProgreso(100);
            cierre = window.setTimeout(() => {
                setActivo(false);
                setProgreso(0);
            }, 240);
        };

        const offStart = router.on('start', iniciar);
        const offFinish = router.on('finish', terminar);
        const offCancel = router.on('cancel', terminar);
        const offError = router.on('error', terminar);
        const offHttp = router.on('httpException', terminar);
        const offNetwork = router.on('networkError', terminar);

        return () => {
            limpiar();
            offStart();
            offFinish();
            offCancel();
            offError();
            offHttp();
            offNetwork();
        };
    }, []);

    if (!activo) {
        return null;
    }

    return (
        <div
            className="pointer-events-none fixed inset-x-0 top-0 z-[100] print:hidden"
            role="progressbar"
            aria-valuemin={0}
            aria-valuemax={100}
            aria-valuenow={Math.round(progreso)}
            aria-label="Cargando"
        >
            <div className="h-1.5 w-full bg-zinc-200/90">
                <div
                    className="h-full bg-primary shadow-[0_0_14px_var(--primary)] transition-[width] duration-150 ease-out"
                    style={{ width: `${progreso}%` }}
                />
            </div>
        </div>
    );
}
