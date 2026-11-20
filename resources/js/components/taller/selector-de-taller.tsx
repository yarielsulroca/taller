import { router, usePage } from '@inertiajs/react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export default function SelectorDeTaller() {
    const { talleres: talleresProp, tallerElegido, esSoloMecanico } =
        usePage().props;
    const talleres = Array.isArray(talleresProp) ? talleresProp : [];

    if (esSoloMecanico) {
        return null;
    }

    const valor = tallerElegido === null ? 'todos' : String(tallerElegido);

    function cambiar(siguiente: string): void {
        const query =
            siguiente === 'todos'
                ? { taller: undefined }
                : { taller: Number(siguiente) };

        router.get(
            window.location.pathname,
            query,
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    return (
        <div className="flex items-center gap-2">
            <span className="text-muted-foreground hidden text-sm sm:inline">
                Taller
            </span>
            <Select value={valor} onValueChange={cambiar}>
                <SelectTrigger
                    size="sm"
                    className="w-48"
                    aria-label="Elegir taller"
                >
                    <SelectValue placeholder="Todos los talleres" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="todos">Todos los talleres</SelectItem>
                    {talleres.map((taller) => (
                        <SelectItem key={taller.id} value={String(taller.id)}>
                            {taller.razon_social}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}
