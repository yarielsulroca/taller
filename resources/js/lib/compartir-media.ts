function urlAbsoluta(url: string): string {
    if (url.startsWith('http://') || url.startsWith('https://')) {
        return url;
    }

    if (typeof window === 'undefined') {
        return url;
    }

    return new URL(url, window.location.origin).href;
}

function telefonoWhatsApp(telefono: string | null | undefined): string | null {
    if (!telefono) {
        return null;
    }

    const digitos = telefono.replace(/\D+/g, '');

    if (digitos.length < 8) {
        return null;
    }

    if (digitos.startsWith('54')) {
        return digitos;
    }

    if (digitos.startsWith('0')) {
        return `54${digitos.slice(1)}`;
    }

    return `54${digitos}`;
}

async function archivoDesdeUrl(
    url: string,
    nombre: string,
    contentType: string | null,
): Promise<File> {
    const respuesta = await fetch(urlAbsoluta(url), {
        credentials: 'same-origin',
    });

    if (!respuesta.ok) {
        throw new Error('No se pudo leer el archivo.');
    }

    const blob = await respuesta.blob();
    const tipo = contentType || blob.type || 'application/octet-stream';

    return new File([blob], nombre, { type: tipo });
}

export async function descargarMedia(
    url: string,
    nombre: string,
): Promise<void> {
    const archivo = await archivoDesdeUrl(url, nombre, null);
    const objeto = URL.createObjectURL(archivo);
    const enlace = document.createElement('a');
    enlace.href = objeto;
    enlace.download = nombre;
    enlace.rel = 'noopener';
    document.body.append(enlace);
    enlace.click();
    enlace.remove();
    URL.revokeObjectURL(objeto);
}

type CompartirOpciones = {
    url: string;
    nombre: string;
    contentType: string | null;
    titulo?: string;
    texto?: string;
};

/**
 * Comparte el archivo real (foto/video) para que en el teléfono aparezca WhatsApp
 * y otros apps. Si el navegador no admite archivos, cae a texto + enlace.
 */
export async function compartirMedia({
    url,
    nombre,
    contentType,
    titulo = 'Evidencia del taller',
    texto,
}: CompartirOpciones): Promise<'archivo' | 'enlace' | 'cancelado'> {
    const absoluta = urlAbsoluta(url);
    const mensaje = texto?.trim() || `${titulo}: ${nombre}`;

    if (typeof navigator !== 'undefined' && typeof navigator.share === 'function') {
        try {
            const archivo = await archivoDesdeUrl(url, nombre, contentType);
            const payload: ShareData = {
                title: titulo,
                text: mensaje,
                files: [archivo],
            };

            if (
                typeof navigator.canShare !== 'function' ||
                navigator.canShare(payload)
            ) {
                await navigator.share(payload);

                return 'archivo';
            }
        } catch (error) {
            if (error instanceof DOMException && error.name === 'AbortError') {
                return 'cancelado';
            }
        }

        try {
            await navigator.share({
                title: titulo,
                text: `${mensaje}\n${absoluta}`,
                url: absoluta,
            });

            return 'enlace';
        } catch (error) {
            if (error instanceof DOMException && error.name === 'AbortError') {
                return 'cancelado';
            }
        }
    }

    await descargarMedia(url, nombre);
    window.open(absoluta, '_blank', 'noopener,noreferrer');

    return 'enlace';
}

/**
 * Abre WhatsApp. Si hay teléfono del cliente, va directo al chat; si no, al selector.
 * Intenta adjuntar el archivo con Web Share; si no se puede, manda el enlace.
 */
export async function enviarPorWhatsApp({
    url,
    nombre,
    contentType,
    telefono,
    texto,
}: CompartirOpciones & { telefono?: string | null }): Promise<void> {
    const absoluta = urlAbsoluta(url);
    const mensaje =
        texto?.trim() ||
        `Te mando la evidencia del taller: ${nombre}\n${absoluta}`;
    const destino = telefonoWhatsApp(telefono);

    if (typeof navigator !== 'undefined' && typeof navigator.share === 'function') {
        try {
            const archivo = await archivoDesdeUrl(url, nombre, contentType);
            const payload: ShareData = {
                title: 'Evidencia del taller',
                text: mensaje,
                files: [archivo],
            };

            if (
                typeof navigator.canShare !== 'function' ||
                navigator.canShare(payload)
            ) {
                await navigator.share(payload);

                return;
            }
        } catch (error) {
            if (error instanceof DOMException && error.name === 'AbortError') {
                return;
            }
        }
    }

    const query = new URLSearchParams({ text: mensaje });
    const wa = destino
        ? `https://wa.me/${destino}?${query.toString()}`
        : `https://wa.me/?${query.toString()}`;

    window.open(wa, '_blank', 'noopener,noreferrer');
}
