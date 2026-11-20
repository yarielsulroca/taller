import type { Auth } from '@/types/auth';
import type { ErrorDeDominio, TallerOpcion } from '@/types/taller';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            roles: string[];
            puedeVerImportes: boolean;
            esSoloMecanico: boolean;
            talleres: TallerOpcion[];
            tallerElegido: number | null;
            notificacionesNoLeidas: number;
            flash: {
                error: ErrorDeDominio | null;
                success?: string | null;
            };
            [key: string]: unknown;
        };
    }
}
