import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useState } from 'react';

export type LecturaPago = {
    medio: string;
    monto: string;
    fecha: string;
    observaciones: string;
    contraparte: string | null;
    operacion: string | null;
    vacio: boolean;
};

type Props = {
    urlOcr: string;
    onLeido: (lectura: LecturaPago, archivo: File) => void;
    disabled?: boolean;
};

export default function LecturaComprobantePago({
    urlOcr,
    onLeido,
    disabled = false,
}: Props) {
    const [leyendo, setLeyendo] = useState(false);
    const [aviso, setAviso] = useState<string | null>(null);
    const [preview, setPreview] = useState<LecturaPago | null>(null);
    const [muestra, setMuestra] = useState<string | null>(null);

    const leer = async (archivo: File | undefined) => {
        if (!archivo) {
            return;
        }

        setLeyendo(true);
        setAviso('Leyendo comprobante…');
        setPreview(null);
        setMuestra(null);

        const cuerpo = new FormData();
        cuerpo.append('archivo', archivo);
        const token = decodeURIComponent(
            document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
        );

        try {
            const respuesta = await fetch(urlOcr, {
                method: 'POST',
                body: cuerpo,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': token,
                },
            });
            const datos = (await respuesta.json()) as Record<string, unknown>;

            if (!respuesta.ok) {
                setAviso(
                    typeof datos.message === 'string'
                        ? datos.message
                        : 'No se pudo leer el archivo.',
                );

                return;
            }

            const diagnostico =
                datos.diagnostico && typeof datos.diagnostico === 'object'
                    ? (datos.diagnostico as Record<string, unknown>)
                    : null;
            const mensaje =
                typeof diagnostico?.mensaje === 'string'
                    ? diagnostico.mensaje
                    : null;
            const textoMuestra =
                typeof diagnostico?.texto_muestra === 'string'
                    ? diagnostico.texto_muestra
                    : null;

            const lectura: LecturaPago = {
                medio: String(datos.medio ?? ''),
                monto: String(datos.monto ?? ''),
                fecha: String(
                    datos.fecha ?? new Date().toISOString().slice(0, 10),
                ),
                observaciones: String(datos.observaciones ?? ''),
                contraparte:
                    typeof datos.contraparte === 'string'
                        ? datos.contraparte
                        : null,
                operacion:
                    typeof datos.operacion === 'string' ? datos.operacion : null,
                vacio: Boolean(datos.vacio),
            };

            setPreview(lectura);
            setMuestra(textoMuestra);
            setAviso(
                mensaje ??
                    'Listo. La imagen/PDF real queda como respaldo al guardar.',
            );
            // Siempre devolvemos el archivo original para adjuntarlo al movimiento.
            onLeido(lectura, archivo);
        } catch {
            setAviso('No se pudo leer el archivo. Completá a mano.');
        } finally {
            setLeyendo(false);
        }
    };

    const hayDatos = Boolean(
        preview &&
            !preview.vacio &&
            (preview.monto || preview.fecha || preview.medio || preview.operacion),
    );

    return (
        <div className="grid gap-3 rounded-lg border border-dashed p-4">
            <div>
                <p className="text-sm font-medium">
                    Con comprobante (opcional)
                </p>
                <p className="text-muted-foreground text-xs">
                    Mercado Pago o banco: intenta rellenar monto/fecha/medio y{' '}
                    <span className="text-foreground font-medium">
                        siempre guarda el archivo como respaldo
                    </span>
                    . Efectivo: salteá esto y completá el formulario a mano.
                </p>
            </div>
            <Label htmlFor="ocr_pago_archivo">PDF o foto del comprobante</Label>
            <Input
                id="ocr_pago_archivo"
                type="file"
                accept=".pdf,image/jpeg,image/png,image/webp"
                disabled={disabled || leyendo}
                className="h-12 touch-manipulation"
                onChange={(evento) => void leer(evento.target.files?.[0])}
            />
            {aviso ? (
                <p
                    className={`text-sm ${
                        hayDatos
                            ? 'text-muted-foreground'
                            : 'text-amber-700 dark:text-amber-400'
                    }`}
                >
                    {aviso}
                </p>
            ) : null}
            {hayDatos && preview ? (
                <dl className="bg-muted/40 grid gap-1 rounded-md border p-3 text-sm sm:grid-cols-2">
                    <p className="sm:col-span-2 text-sm font-medium">
                        Datos cargados en el formulario
                    </p>
                    {preview.monto ? (
                        <div>
                            <dt className="text-muted-foreground text-xs">Monto</dt>
                            <dd>{preview.monto}</dd>
                        </div>
                    ) : null}
                    {preview.fecha ? (
                        <div>
                            <dt className="text-muted-foreground text-xs">Fecha</dt>
                            <dd>{preview.fecha}</dd>
                        </div>
                    ) : null}
                    {preview.medio ? (
                        <div>
                            <dt className="text-muted-foreground text-xs">Medio</dt>
                            <dd>{preview.medio}</dd>
                        </div>
                    ) : null}
                    {preview.contraparte ? (
                        <div>
                            <dt className="text-muted-foreground text-xs">
                                Contraparte leída
                            </dt>
                            <dd>{preview.contraparte}</dd>
                        </div>
                    ) : null}
                    {preview.operacion ? (
                        <div className="sm:col-span-2">
                            <dt className="text-muted-foreground text-xs">
                                Operación
                            </dt>
                            <dd>{preview.operacion}</dd>
                        </div>
                    ) : null}
                </dl>
            ) : null}
            {!hayDatos && muestra ? (
                <p className="text-muted-foreground rounded-md border p-3 text-xs">
                    Texto detectado (referencia): {muestra}
                </p>
            ) : null}
        </div>
    );
}
