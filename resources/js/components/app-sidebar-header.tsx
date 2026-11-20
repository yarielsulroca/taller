import { Breadcrumbs } from '@/components/breadcrumbs';
import CampanaAvisos from '@/components/taller/campana-avisos';
import SelectorDeTaller from '@/components/taller/selector-de-taller';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { dashboard } from '@/routes';
import { index as admin } from '@/routes/admin';
import { index as cobros } from '@/routes/cobros';
import { index as compras } from '@/routes/compras';
import { index as facturacion } from '@/routes/facturacion';
import { index as finanzas } from '@/routes/finanzas';
import { index as pagos } from '@/routes/pagos';
import { index as proveedores } from '@/routes/proveedores';
import { index as vencimientos } from '@/routes/vencimientos';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

const RUTAS_CON_TALLER = [
    dashboard(),
    finanzas(),
    facturacion(),
    cobros(),
    pagos(),
    compras(),
    proveedores(),
    vencimientos(),
    admin(),
];

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const muestraSelector = RUTAS_CON_TALLER.some((ruta) =>
        isCurrentOrParentUrl(ruta),
    );

    return (
        <header className="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/50 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4">
            <div className="flex min-w-0 items-center gap-2">
                <SidebarTrigger className="-ml-1" />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>
            <div className="flex items-center gap-2">
                <CampanaAvisos />
                {muestraSelector ? <SelectorDeTaller /> : null}
            </div>
        </header>
    );
}
