import { usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';

/** Logo com o nome do sistema e o papel da pessoa. */
export default function AppLogo() {
    const { papeis } = usePage().props.auth;

    return (
        <>
            <div className="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
                <AppLogoIcon className="size-5" />
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="truncate leading-tight font-semibold">
                    Controlar Contas
                </span>
                {papeis.length > 0 && (
                    <span className="truncate text-xs leading-tight text-muted-foreground">
                        {papeis.join(', ')}
                    </span>
                )}
            </div>
        </>
    );
}
