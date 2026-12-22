import { usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

/** Nome da marca em texto vivo: "controlar • contas", com a conta ocre no meio. */
export function NomeMarca({ className }: { className?: string }) {
    return (
        <span
            role="img"
            aria-label="Controlar Contas"
            className={cn(
                'inline-flex items-center font-medium tracking-tight whitespace-nowrap',
                className,
            )}
        >
            <span aria-hidden="true">controlar</span>
            <span
                aria-hidden="true"
                className="mx-[0.3em] size-[0.26em] shrink-0 rounded-full bg-marca-ocre"
            />
            <span aria-hidden="true" className="text-primary">
                contas
            </span>
        </span>
    );
}

/** Logo do topo do menu: símbolo, nome e o papel da pessoa. */
export default function AppLogo() {
    const { papeis } = usePage().props.auth;

    return (
        <>
            <AppLogoIcon className="size-8 shrink-0" />
            <div className="ml-1 grid flex-1 text-left">
                <NomeMarca className="text-base leading-tight" />
                {papeis.length > 0 && (
                    <span className="truncate text-xs leading-tight text-muted-foreground">
                        {papeis.join(', ')}
                    </span>
                )}
            </div>
        </>
    );
}
