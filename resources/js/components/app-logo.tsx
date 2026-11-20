import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    const { name, talleres, tallerElegido } = usePage().props;
    const taller =
        tallerElegido !== null
            ? talleres.find((item) => item.id === tallerElegido)
            : (talleres[0] ?? null);
    const logoUrl = taller?.logo_url ?? null;
    const etiqueta = taller?.razon_social ?? name;

    return (
        <>
            <div className="flex aspect-square size-8 items-center justify-center overflow-hidden rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
                {logoUrl ? (
                    <img
                        src={logoUrl}
                        alt={etiqueta}
                        className="size-full object-contain bg-white"
                    />
                ) : (
                    <AppLogoIcon className="size-5 fill-current text-white dark:text-black" />
                )}
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="mb-0.5 truncate leading-tight font-semibold">
                    {etiqueta}
                </span>
            </div>
        </>
    );
}
