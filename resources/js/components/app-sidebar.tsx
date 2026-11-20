import { Link, usePage } from '@inertiajs/react';
import {
    CalendarClock,
    CalendarRange,
    Car,
    ClipboardList,
    FileText,
    LayoutGrid,
    Receipt,
    ScrollText,
    ShoppingCart,
    Stamp,
    Tags,
    Truck,
    UserCog,
    Users,
    Wallet,
    Warehouse,
} from 'lucide-react';
import { useMemo } from 'react';
import AppLogo from '@/components/app-logo';
import { NavUser } from '@/components/nav-user';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import {
    auditoria,
    fiscal,
    periodos,
    talleres,
    trabajadores,
} from '@/routes/admin';
import { index as clientes } from '@/routes/clientes';
import { index as cobros } from '@/routes/cobros';
import { index as compras } from '@/routes/compras';
import { index as facturacion } from '@/routes/facturacion';
import { index as finanzas } from '@/routes/finanzas';
import { index as ordenes } from '@/routes/ordenes';
import { index as pagos } from '@/routes/pagos';
import { index as proveedores } from '@/routes/proveedores';
import { index as vehiculos } from '@/routes/vehiculos';
import { index as vencimientos } from '@/routes/vencimientos';
import { dashboard } from '@/routes';
import { index as admin } from '@/routes/admin';
import type { NavItem } from '@/types';

type GrupoNav = {
    titulo: string;
    items: NavItem[];
};

export function AppSidebar() {
    const page = usePage();
    const { isCurrentUrl } = useCurrentUrl();
    const { esSoloMecanico, roles } = page.props;
    const puedeAdministrar =
        roles.includes('admin') || roles.includes('administracion');

    const grupos = useMemo((): GrupoNav[] => {
        const taller: GrupoNav = {
            titulo: 'Taller',
            items: [
                {
                    title: 'Órdenes',
                    href: ordenes(),
                    icon: ClipboardList,
                },
                {
                    title: 'Vehículos',
                    href: vehiculos(),
                    icon: Car,
                },
                {
                    title: 'Clientes',
                    href: clientes(),
                    icon: Users,
                },
            ],
        };

        if (esSoloMecanico) {
            return [
                {
                    ...taller,
                    items: taller.items.filter((item) =>
                        [ordenes.url(), vehiculos.url()].includes(
                            typeof item.href === 'string'
                                ? item.href
                                : item.href.url,
                        ),
                    ),
                },
            ];
        }

        const contabilidad: GrupoNav = {
            titulo: 'Contabilidad',
            items: [
                { title: 'Panel', href: dashboard(), icon: LayoutGrid },
                { title: 'Finanzas', href: finanzas(), icon: Wallet },
                { title: 'Facturación', href: facturacion(), icon: FileText },
                { title: 'Cobros', href: cobros(), icon: Receipt },
                { title: 'Pagos', href: pagos(), icon: Receipt },
                { title: 'Compras', href: compras(), icon: ShoppingCart },
                { title: 'Proveedores', href: proveedores(), icon: Truck },
                {
                    title: 'Vencimientos',
                    href: vencimientos(),
                    icon: CalendarClock,
                },
            ],
        };

        const administracion: GrupoNav = {
            titulo: 'Administración',
            items: [
                { title: 'Talleres', href: talleres(), icon: Warehouse },
                { title: 'Trabajadores', href: trabajadores(), icon: UserCog },
                { title: 'Ficha fiscal', href: fiscal(), icon: Stamp },
                { title: 'Rubros y tipos de pago', href: admin(), icon: Tags },
                { title: 'Cierre de período', href: periodos(), icon: CalendarRange },
                { title: 'Auditoría', href: auditoria(), icon: ScrollText },
            ],
        };

        return puedeAdministrar
            ? [taller, contabilidad, administracion]
            : [taller, contabilidad];
    }, [esSoloMecanico, puedeAdministrar]);

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link
                                href={
                                    esSoloMecanico ? ordenes() : dashboard()
                                }
                                prefetch
                            >
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {grupos.map((grupo) => {
                    const abierto = grupo.items.some((item) =>
                        isCurrentUrl(item.href),
                    );

                    return (
                        <Collapsible
                            key={grupo.titulo}
                            defaultOpen={abierto || grupo.items.length <= 3}
                            className="group/collapsible"
                        >
                            <SidebarGroup className="px-2 py-0">
                                <SidebarGroupLabel asChild>
                                    <CollapsibleTrigger className="flex w-full items-center justify-between">
                                        {grupo.titulo}
                                    </CollapsibleTrigger>
                                </SidebarGroupLabel>
                                <CollapsibleContent>
                                    <SidebarGroupContent>
                                        <SidebarMenu>
                                            {grupo.items.map((item) => (
                                                <SidebarMenuItem key={item.title}>
                                                    <SidebarMenuButton
                                                        asChild
                                                        isActive={isCurrentUrl(
                                                            item.href,
                                                        )}
                                                        tooltip={{
                                                            children: item.title,
                                                        }}
                                                    >
                                                        <Link
                                                            href={item.href}
                                                            prefetch
                                                        >
                                                            {item.icon && (
                                                                <item.icon />
                                                            )}
                                                            <span>
                                                                {item.title}
                                                            </span>
                                                        </Link>
                                                    </SidebarMenuButton>
                                                </SidebarMenuItem>
                                            ))}
                                        </SidebarMenu>
                                    </SidebarGroupContent>
                                </CollapsibleContent>
                            </SidebarGroup>
                        </Collapsible>
                    );
                })}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
