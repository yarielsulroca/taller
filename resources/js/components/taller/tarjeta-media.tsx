import BotonIcono from '@/components/taller/boton-icono';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    compartirMedia,
    descargarMedia,
    enviarPorWhatsApp,
} from '@/lib/compartir-media';
import { cn } from '@/lib/utils';
import { Download, Expand, MessageCircle, Share2 } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { toast } from 'sonner';

export type MediaItem = {
    id: number;
    url: string;
    nombre_original: string;
    content_type: string;
    es_video: boolean;
    etiqueta: string;
    nota?: string | null;
};

type Props = {
    item: MediaItem;
    telefonoWhatsApp?: string | null;
    textoWhatsApp?: string;
    className?: string;
    accionesExtra?: ReactNode;
};

export default function TarjetaMedia({
    item,
    telefonoWhatsApp,
    textoWhatsApp,
    className,
    accionesExtra,
}: Props) {
    const [abierto, setAbierto] = useState(false);
    const [ocupado, setOcupado] = useState(false);

    async function conCarga(accion: () => Promise<unknown>): Promise<void> {
        if (ocupado) {
            return;
        }

        setOcupado(true);

        try {
            await accion();
        } catch {
            toast.error('No se pudo preparar el archivo.');
        } finally {
            setOcupado(false);
        }
    }

    return (
        <>
            <article
                className={cn(
                    'overflow-hidden rounded-xl border border-border bg-card shadow-sm',
                    className,
                )}
            >
                <button
                    type="button"
                    className="group relative block w-full touch-manipulation bg-zinc-950"
                    onClick={() => setAbierto(true)}
                    aria-label={`Ver ${item.etiqueta}`}
                >
                    {item.es_video ? (
                        <video
                            src={item.url}
                            className="h-44 w-full object-cover"
                            muted
                            playsInline
                            preload="metadata"
                        />
                    ) : (
                        <img
                            src={item.url}
                            alt={item.nombre_original}
                            className="h-44 w-full object-cover"
                            loading="lazy"
                        />
                    )}
                    <span className="absolute inset-x-0 bottom-0 flex items-center justify-between gap-2 bg-gradient-to-t from-black/70 to-transparent px-3 py-2 text-left text-xs font-medium text-white">
                        <span className="truncate">{item.etiqueta}</span>
                        <Expand className="size-4 shrink-0 opacity-90" aria-hidden />
                    </span>
                </button>

                <div className="flex flex-wrap items-center gap-1.5 p-2">
                    <BotonIcono
                        icono={Download}
                        etiqueta="Bajar"
                        variant="outline"
                        disabled={ocupado}
                        onClick={() =>
                            void conCarga(() =>
                                descargarMedia(item.url, item.nombre_original),
                            )
                        }
                    />
                    <BotonIcono
                        icono={Share2}
                        etiqueta="Enviar"
                        variant="outline"
                        disabled={ocupado}
                        onClick={() =>
                            void conCarga(() =>
                                compartirMedia({
                                    url: item.url,
                                    nombre: item.nombre_original,
                                    contentType: item.content_type,
                                    titulo: item.etiqueta,
                                    texto: textoWhatsApp,
                                }),
                            )
                        }
                    />
                    <BotonIcono
                        icono={MessageCircle}
                        etiqueta="WhatsApp"
                        variant="default"
                        disabled={ocupado}
                        onClick={() =>
                            void conCarga(() =>
                                enviarPorWhatsApp({
                                    url: item.url,
                                    nombre: item.nombre_original,
                                    contentType: item.content_type,
                                    telefono: telefonoWhatsApp,
                                    texto: textoWhatsApp,
                                }),
                            )
                        }
                    />
                    {accionesExtra}
                </div>
            </article>

            <Dialog open={abierto} onOpenChange={setAbierto}>
                <DialogContent className="max-h-[92vh] w-[min(96vw,56rem)] max-w-none overflow-y-auto border-zinc-800 bg-zinc-950 p-3 text-white sm:max-w-none">
                    <DialogHeader className="pr-8 text-left">
                        <DialogTitle className="text-base text-white">
                            {item.etiqueta}
                        </DialogTitle>
                        <DialogDescription className="text-zinc-300">
                            {item.nombre_original}
                            {item.nota ? ` · ${item.nota}` : ''}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="overflow-hidden rounded-lg bg-black">
                        {item.es_video ? (
                            <video
                                src={item.url}
                                className="max-h-[70vh] w-full"
                                controls
                                playsInline
                                autoPlay
                            />
                        ) : (
                            <img
                                src={item.url}
                                alt={item.nombre_original}
                                className="max-h-[70vh] w-full object-contain"
                            />
                        )}
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <BotonIcono
                            icono={Download}
                            etiqueta="Descargar"
                            variant="secondary"
                            disabled={ocupado}
                            onClick={() =>
                                void conCarga(() =>
                                    descargarMedia(
                                        item.url,
                                        item.nombre_original,
                                    ),
                                )
                            }
                        />
                        <BotonIcono
                            icono={Share2}
                            etiqueta="Reenviar"
                            variant="secondary"
                            disabled={ocupado}
                            onClick={() =>
                                void conCarga(() =>
                                    compartirMedia({
                                        url: item.url,
                                        nombre: item.nombre_original,
                                        contentType: item.content_type,
                                        titulo: item.etiqueta,
                                        texto: textoWhatsApp,
                                    }),
                                )
                            }
                        />
                        <BotonIcono
                            icono={MessageCircle}
                            etiqueta="WhatsApp"
                            variant="default"
                            disabled={ocupado}
                            onClick={() =>
                                void conCarga(() =>
                                    enviarPorWhatsApp({
                                        url: item.url,
                                        nombre: item.nombre_original,
                                        contentType: item.content_type,
                                        telefono: telefonoWhatsApp,
                                        texto: textoWhatsApp,
                                    }),
                                )
                            }
                        />
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}
