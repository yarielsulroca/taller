import CampoSelect from '@/components/taller/campo-select';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { OpcionMaestro } from '@/types';
import { useState } from 'react';

/**
 * Certificados de retención que acompañan a un cobro o a un pago a proveedor (RN-129).
 * El monto del movimiento es el efectivo real; lo imputado es efectivo + retenciones.
 */
export default function RetencionesCampo({
    tipos,
}: {
    tipos: OpcionMaestro[];
}) {
    const [filas, setFilas] = useState<number[]>([]);
    const [siguiente, setSiguiente] = useState(1);

    const agregar = () => {
        setFilas((actuales) => [...actuales, siguiente]);
        setSiguiente((n) => n + 1);
    };

    const quitar = (id: number) =>
        setFilas((actuales) => actuales.filter((fila) => fila !== id));

    return (
        <fieldset className="grid gap-3 rounded-lg border p-3">
            <legend className="px-1 text-sm font-medium">
                Retenciones (IIBB, IVA, Ganancias, SUSS)
            </legend>
            <p className="text-muted-foreground text-xs">
                El monto de arriba es el efectivo real. Lo retenido se imputa igual
                contra la deuda, pero no entra en caja.
            </p>
            {filas.map((id, indice) => (
                <div
                    key={id}
                    className="grid items-end gap-2 md:grid-cols-[1fr_1fr_1fr_auto]"
                >
                    <CampoSelect
                        name={`retenciones[${indice}][tipo]`}
                        label="Tipo"
                        opciones={tipos}
                        required
                    />
                    <div className="grid gap-2">
                        <Label htmlFor={`retencion-numero-${id}`}>
                            N° certificado
                        </Label>
                        <Input
                            id={`retencion-numero-${id}`}
                            name={`retenciones[${indice}][numero]`}
                            required
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor={`retencion-monto-${id}`}>Monto</Label>
                        <Input
                            id={`retencion-monto-${id}`}
                            name={`retenciones[${indice}][monto]`}
                            inputMode="decimal"
                            required
                        />
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => quitar(id)}
                    >
                        Quitar
                    </Button>
                </div>
            ))}
            <div className="flex flex-wrap items-end gap-3">
                <Button type="button" variant="outline" size="sm" onClick={agregar}>
                    Agregar retención
                </Button>
                {filas.length > 0 ? (
                    <div className="grid gap-2">
                        <Label htmlFor="certificados">
                            Certificados (imagen o PDF)
                        </Label>
                        <Input
                            id="certificados"
                            name="certificados[]"
                            type="file"
                            multiple
                            accept="image/*,application/pdf"
                        />
                    </div>
                ) : null}
            </div>
        </fieldset>
    );
}
