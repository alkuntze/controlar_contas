import type { ApexOptions } from 'apexcharts';
import { lazy, Suspense, useState } from 'react';
import { Skeleton } from '@/components/ui/skeleton';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { useAppearance } from '@/hooks/use-appearance';
import { formatarValor } from '@/lib/formatos';

// O ApexCharts é pesado: só carrega quando o Painel abre.
const Grafico = lazy(() => import('react-apexcharts'));

export type Mes = { mes: string; entradas: number; saidas: number };

/** Cores validadas (dataviz): verde/vermelho por modo, cada um contra o fundo do cartão. */
const CORES = {
    light: {
        entradas: '#059669',
        saidas: '#dc2626',
        texto: '#737373',
        grade: '#e5e5e5',
    },
    dark: {
        entradas: '#10b981',
        saidas: '#ef4444',
        texto: '#a3a3a3',
        grade: '#262626',
    },
};

const reais = (v: number) => `R$ ${formatarValor(v)}`;

/** Entradas × Saídas dos últimos 6 meses: gráfico de linhas ou tabela. */
export default function Tendencia({ meses }: { meses: Mes[] }) {
    const [modo, setModo] = useState<'grafico' | 'tabela'>('grafico');
    const { resolvedAppearance } = useAppearance();
    const cores = CORES[resolvedAppearance];

    const opcoes: ApexOptions = {
        chart: {
            type: 'line',
            toolbar: { show: false },
            zoom: { enabled: false },
            fontFamily: 'inherit',
            background: 'transparent',
            animations: { enabled: false },
        },
        theme: { mode: resolvedAppearance },
        colors: [cores.entradas, cores.saidas],
        // Saídas tracejadas: a cor não é a única diferença entre as linhas.
        stroke: { curve: 'smooth', width: 2, dashArray: [0, 5] },
        markers: {
            size: 4,
            strokeWidth: 2,
            strokeColors: 'var(--card)',
            hover: { size: 6 },
        },
        dataLabels: { enabled: false },
        legend: {
            position: 'top',
            horizontalAlign: 'left',
            labels: { colors: cores.texto },
        },
        grid: { borderColor: cores.grade, strokeDashArray: 3 },
        xaxis: {
            categories: meses.map((m) => m.mes),
            labels: { style: { colors: cores.texto } },
            axisBorder: { show: false },
            axisTicks: { show: false },
            crosshairs: { show: true },
        },
        yaxis: {
            labels: {
                style: { colors: cores.texto },
                formatter: (v) => `R$ ${Math.round(v).toLocaleString('pt-BR')}`,
            },
        },
        tooltip: { shared: true, intersect: false, y: { formatter: reais } },
    };

    return (
        <div className="grid gap-3">
            <ToggleGroup
                type="single"
                variant="outline"
                size="sm"
                value={modo}
                onValueChange={(v) => v && setModo(v as 'grafico' | 'tabela')}
                className="w-fit"
            >
                <ToggleGroupItem value="grafico" className="px-3">
                    Gráfico
                </ToggleGroupItem>
                <ToggleGroupItem value="tabela" className="px-3">
                    Tabela
                </ToggleGroupItem>
            </ToggleGroup>

            {modo === 'grafico' ? (
                <Suspense fallback={<Skeleton className="h-64 w-full" />}>
                    <Grafico
                        type="line"
                        height={260}
                        options={opcoes}
                        series={[
                            {
                                name: 'Entradas',
                                data: meses.map((m) => m.entradas),
                            },
                            {
                                name: 'Saídas',
                                data: meses.map((m) => m.saidas),
                            },
                        ]}
                    />
                </Suspense>
            ) : (
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Mês</TableHead>
                            <TableHead className="text-right">
                                Entradas
                            </TableHead>
                            <TableHead className="text-right">Saídas</TableHead>
                            <TableHead className="text-right">
                                Diferença
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {meses.map((m) => (
                            <TableRow key={m.mes}>
                                <TableCell>{m.mes}</TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {formatarValor(m.entradas)}
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    -{formatarValor(m.saidas)}
                                </TableCell>
                                <TableCell className="text-right font-medium tabular-nums">
                                    {formatarValor(m.entradas - m.saidas)}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
            <p className="text-xs text-muted-foreground">
                Saídas aqui contam tudo o que foi lançado no mês, pago ou não.
            </p>
        </div>
    );
}
