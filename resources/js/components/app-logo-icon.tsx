import type { SVGProps } from 'react';

const CONTAS_VERTICAIS: [number, number][] = [
    [8, 20],
    [8, 32],
    [8, 44],
];
const CONTAS_HORIZONTAIS: [number, number][] = [
    [20, 8],
    [32, 8],
    [44, 8],
    [20, 56],
    [32, 56],
    [44, 56],
];

/**
 * Símbolo do sistema: um C feito de contas enfiadas em hastes, com uma conta
 * ocre solta na abertura (o saldo). Usa os tokens: verde = `primary`,
 * ocre = `marca-ocre`; funciona no claro e no escuro.
 */
export default function AppLogoIcon(props: SVGProps<SVGSVGElement>) {
    return (
        <svg
            viewBox="0 0 64 64"
            fill="none"
            aria-hidden="true"
            focusable="false"
            {...props}
        >
            <g
                className="stroke-primary"
                strokeWidth="1.4"
                strokeLinecap="round"
                opacity=".38"
            >
                {[8, 20, 32, 44, 56].map((y) => (
                    <path key={y} d={`M3 ${y}H61`} />
                ))}
            </g>
            <g className="fill-primary">
                {[...CONTAS_HORIZONTAIS, ...CONTAS_VERTICAIS].map(([x, y]) => (
                    <circle key={`${x}-${y}`} cx={x} cy={y} r="5.6" />
                ))}
            </g>
            <circle cx="56" cy="32" r="5.6" className="fill-marca-ocre" />
        </svg>
    );
}
