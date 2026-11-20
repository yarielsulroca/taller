import OrdenTrabajoController from '@/actions/App/Http/Controllers/OrdenTrabajoController';
import BotonIcono from '@/components/taller/boton-icono';
import CampoSelect from '@/components/taller/campo-select';
import ConfirmacionAccion from '@/components/taller/confirmacion-accion';
import TextoAsistido from '@/components/taller/texto-asistido';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Form } from '@inertiajs/react';
import {
    ArrowRight,
    Ban,
    CircleHelp,
    Undo2,
} from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import type { OpcionesMaestros } from '@/types';

function esDestinoSensible(value: string): boolean {
    return value === 'cancelada' || value === 'rechazado';
}

type Destino = {
    value: string;
    label: string;
    ayuda: string;
    campos: string[];
    primario: boolean;
};

function iconoDe(value: string) {
    if (value === 'cancelada' || value === 'rechazado') {
        return Ban;
    }

    if (
        value === 'en_taller' ||
        value === 'presupuestado' ||
        value === 'pendiente_pago'
    ) {
        return Undo2;
    }

    return ArrowRight;
}

export default function CambiarEstadoOt({
    ordenId,
    version,
    destinos,
    siguiente,
    avisoCobro,
    diagnostico,
    opciones,
}: {
    ordenId: number;
    version: number;
    destinos: Destino[];
    siguiente: Omit<Destino, 'primario'> | null;
    avisoCobro: string | null;
    diagnostico: string | null;
    opciones: OpcionesMaestros;
}) {
    const inicial =
        siguiente?.value ??
        destinos.find((d) => d.primario)?.value ??
        destinos[0]?.value ??
        '';
    const [hacia, setHacia] = useState(inicial);
    const [confirmarAbierto, setConfirmarAbierto] = useState(false);
    const confirmadoRef = useRef(false);
    const submitBtnRef = useRef<HTMLButtonElement>(null);

    const elegido = useMemo(
        () => destinos.find((destino) => destino.value === hacia) ?? null,
        [destinos, hacia],
    );

    if (destinos.length === 0) {
        return (
            <section className="rounded-xl border border-border bg-muted/50 p-4 text-sm text-muted-foreground">
                No hay cambios de estado disponibles desde acá.
                {avisoCobro ? (
                    <p className="mt-2 text-amber-900 dark:text-amber-100">{avisoCobro}</p>
                ) : null}
            </section>
        );
    }

    const pide = (campo: string) => elegido?.campos.includes(campo) ?? false;
    const secundarios = destinos.filter((d) => !d.primario);

    return (
        <section className="rounded-xl border border-border bg-card p-4 shadow-sm">
            <div className="mb-3">
                <h2 className="text-base font-semibold text-foreground">
                    Avanzar o cambiar estado
                </h2>
                <p className="text-sm text-muted-foreground">
                    Tocá el siguiente paso. Sólo pedimos lo de ese cambio.
                </p>
            </div>

            {avisoCobro ? (
                <p className="mb-3 rounded-lg border border-amber-200 dark:border-amber-400/45 bg-amber-50 dark:bg-amber-400/15 px-3 py-2 text-sm text-amber-950 dark:text-amber-100">
                    {avisoCobro}
                </p>
            ) : null}

            <div className="mb-4 flex flex-wrap gap-2">
                {destinos.map((destino) => {
                    const Icono = destino.primario
                        ? ArrowRight
                        : iconoDe(destino.value);
                    const activo = hacia === destino.value;

                    return (
                        <BotonIcono
                            key={destino.value}
                            icono={Icono}
                            etiqueta={destino.label}
                            variant={
                                activo
                                    ? 'default'
                                    : destino.primario
                                      ? 'default'
                                      : 'outline'
                            }
                            className={
                                activo
                                    ? 'ring-2 ring-blue-500 ring-offset-2'
                                    : ''
                            }
                            onClick={() => setHacia(destino.value)}
                        />
                    );
                })}
            </div>

            {elegido ? (
                <p className="mb-3 flex items-start gap-2 text-sm text-muted-foreground">
                    <CircleHelp className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                    {elegido.ayuda}
                </p>
            ) : null}

            <Form
                {...OrdenTrabajoController.transicionar.form(ordenId)}
                className="grid max-w-xl gap-3"
                onBefore={() => {
                    if (
                        elegido &&
                        esDestinoSensible(elegido.value) &&
                        !confirmadoRef.current
                    ) {
                        setConfirmarAbierto(true);

                        return false;
                    }

                    confirmadoRef.current = false;
                }}
            >
                {({ processing, errors }) => (
                    <>
                        <input type="hidden" name="version" value={version} />
                        <input type="hidden" name="hacia" value={hacia} />

                        {pide('diagnostico') ? (
                            <TextoAsistido
                                name="diagnostico"
                                label="Diagnóstico"
                                defaultValue={diagnostico ?? ''}
                                required
                            />
                        ) : null}

                        {pide('vigencia_dias') ? (
                            <div className="grid gap-2">
                                <Label htmlFor="vigencia_dias">
                                    Vigencia del presupuesto (días)
                                </Label>
                                <Input
                                    id="vigencia_dias"
                                    name="vigencia_dias"
                                    type="number"
                                    min={1}
                                    defaultValue={15}
                                    className="h-12 text-base"
                                />
                            </div>
                        ) : null}

                        {pide('aprobacion_quien') ? (
                            <div className="grid gap-2">
                                <Label htmlFor="aprobacion_quien">
                                    Quién aprueba
                                </Label>
                                <Input
                                    id="aprobacion_quien"
                                    name="aprobacion_quien"
                                    required
                                    placeholder="Nombre del cliente o contacto"
                                    className="h-12 text-base"
                                    list="aprobadores-frecuentes"
                                />
                                <datalist id="aprobadores-frecuentes">
                                    <option value="Dueño del vehículo" />
                                    <option value="Conductor" />
                                    <option value="Empresa / flota" />
                                    <option value="Por WhatsApp" />
                                    <option value="Por teléfono" />
                                </datalist>
                                <InputError message={errors.aprobacion_quien} />
                            </div>
                        ) : null}

                        {pide('aprobacion_canal') ? (
                            <CampoSelect
                                name="aprobacion_canal"
                                label="Canal de aprobación"
                                opciones={opciones.canal_aprobacion ?? []}
                                required
                            />
                        ) : null}

                        {pide('motivo') ? (
                            <TextoAsistido
                                name="motivo"
                                label="Motivo"
                                required
                            />
                        ) : null}

                        <InputError message={errors.hacia} />

                        <Button
                            ref={submitBtnRef}
                            disabled={processing || !elegido}
                            className="h-12 w-full touch-manipulation text-base sm:w-fit"
                        >
                            {elegido?.primario
                                ? `Pasar a ${elegido.label}`
                                : `Aplicar: ${elegido?.label ?? ''}`}
                        </Button>

                        {secundarios.length > 0 ? (
                            <p className="text-xs text-muted-foreground">
                                Los otros botones de arriba cambian el destino
                                (cancelar, volver, etc.).
                            </p>
                        ) : null}

                        <ConfirmacionAccion
                            abierto={confirmarAbierto}
                            onOpenChange={setConfirmarAbierto}
                            titulo={`¿Pasar a ${elegido?.label ?? 'este estado'}?`}
                            descripcion={
                                <>
                                    Vas a cambiar el estado de la orden a{' '}
                                    <strong>{elegido?.label}</strong>.
                                    Confirmá sólo si corresponde.
                                </>
                            }
                            confirmarEtiqueta="Sí, cambiar estado"
                            ocupado={processing}
                            onConfirmar={() => {
                                confirmadoRef.current = true;
                                setConfirmarAbierto(false);
                                queueMicrotask(() => {
                                    submitBtnRef.current
                                        ?.closest('form')
                                        ?.requestSubmit();
                                });
                            }}
                        />
                    </>
                )}
            </Form>
        </section>
    );
}
