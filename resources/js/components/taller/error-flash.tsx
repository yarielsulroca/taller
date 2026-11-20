import { usePage } from '@inertiajs/react';

export default function ErrorFlash() {
    const { flash } = usePage().props;
    const mensaje =
        typeof flash.error === 'object' && flash.error !== null
            ? flash.error.message
            : null;

    if (!mensaje) {
        return null;
    }

    return (
        <p className="text-destructive text-sm" role="alert">
            {mensaje}
        </p>
    );
}
