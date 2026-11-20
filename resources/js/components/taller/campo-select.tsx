import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { OpcionMaestro } from '@/types';

export default function CampoSelect({
    name,
    label,
    opciones,
    defaultValue,
    value,
    error,
    required = false,
    placeholder = 'Elegí una opción',
    onChange,
}: {
    name: string;
    label: string;
    opciones: OpcionMaestro[];
    defaultValue?: string | null;
    value?: string | null;
    error?: string;
    required?: boolean;
    placeholder?: string;
    onChange?: (valor: string) => void;
}) {
    const controlado = value !== undefined;

    return (
        <div className="grid gap-2">
            {label ? (
                <Label htmlFor={name} className="text-sm font-medium">
                    {label}
                </Label>
            ) : null}
            <select
                id={name}
                name={name}
                required={required}
                {...(controlado
                    ? { value: value ?? '' }
                    : { defaultValue: defaultValue ?? '' })}
                onChange={(evento) => onChange?.(evento.target.value)}
                className={cn(
                    'border-input flex h-12 w-full touch-manipulation rounded-md border bg-transparent px-3 py-2 text-base shadow-xs outline-none',
                    'focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]',
                )}
            >
                <option value="">{placeholder}</option>
                {opciones.map((opcion) => (
                    <option key={opcion.value} value={opcion.value}>
                        {opcion.label}
                    </option>
                ))}
            </select>
            <InputError message={error} />
        </div>
    );
}
