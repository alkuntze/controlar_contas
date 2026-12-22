import { Head } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { Button } from '@/components/ui/button';

const mensagens: Record<number, { titulo: string; texto: string }> = {
    403: {
        titulo: 'Acesso negado',
        texto: 'Você não tem permissão para abrir esta página.',
    },
    404: {
        titulo: 'Página não encontrada',
        texto: 'O endereço não existe ou o registro foi excluído.',
    },
    500: {
        titulo: 'Algo deu errado',
        texto: 'Ocorreu um erro inesperado. Tente de novo em instantes.',
    },
    503: {
        titulo: 'Sistema em manutenção',
        texto: 'Voltamos em alguns minutos.',
    },
};

/** Página de erro dentro do SPA (403, 404, 500, 503), sem recarregar o sistema. */
export default function Erro({ status }: { status: number }) {
    const { titulo, texto } = mensagens[status] ?? mensagens[500];

    return (
        <div className="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 text-center">
            <Head title={titulo} />
            <p className="text-6xl font-semibold text-primary">{status}</p>
            <div className="space-y-2">
                <h1 className="text-xl font-medium">{titulo}</h1>
                <p className="text-sm text-muted-foreground">{texto}</p>
            </div>
            <Button variant="outline" asChild>
                {/* TRANSIÇÃO: o Painel ainda é Livewire; virar <Link> quando ele for migrado. */}
                <a href="/">
                    <ArrowLeft />
                    Voltar ao início
                </a>
            </Button>
        </div>
    );
}
