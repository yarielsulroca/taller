import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { AlertTriangle } from 'lucide-react';
import type { ReactNode } from 'react';

type Props = {
    abierto: boolean;
    onOpenChange: (abierto: boolean) => void;
    titulo?: string;
    descripcion: ReactNode;
    confirmarEtiqueta?: string;
    cancelarEtiqueta?: string;
    peligrosa?: boolean;
    ocupado?: boolean;
    onConfirmar: () => void;
};

/**
 * Cartel de advertencia antes de archivar, quitar o modificar algo sensible.
 */
export default function ConfirmacionAccion({
    abierto,
    onOpenChange,
    titulo = '¿Confirmás el cambio?',
    descripcion,
    confirmarEtiqueta = 'Sí, continuar',
    cancelarEtiqueta = 'Cancelar',
    peligrosa = true,
    ocupado = false,
    onConfirmar,
}: Props) {
    return (
        <Dialog open={abierto} onOpenChange={onOpenChange}>
            <DialogContent className="max-w-md">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2 text-left">
                        <AlertTriangle
                            className={
                                peligrosa
                                    ? 'size-5 text-amber-600 dark:text-amber-300'
                                    : 'size-5 text-blue-600 dark:text-primary'
                            }
                            aria-hidden
                        />
                        {titulo}
                    </DialogTitle>
                    <DialogDescription className="text-left text-sm text-muted-foreground">
                        {descripcion}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter className="gap-2 sm:gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        disabled={ocupado}
                        onClick={() => onOpenChange(false)}
                    >
                        {cancelarEtiqueta}
                    </Button>
                    <Button
                        type="button"
                        variant={peligrosa ? 'destructive' : 'default'}
                        disabled={ocupado}
                        onClick={onConfirmar}
                    >
                        {confirmarEtiqueta}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
