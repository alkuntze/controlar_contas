import { Badge } from '@/components/ui/badge';

/** Selo "Ativa"/"Inativa" dos cadastros. */
export default function SituacaoBadge({ ativa }: { ativa: boolean }) {
    return ativa ? (
        <Badge className="border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
            Ativa
        </Badge>
    ) : (
        <Badge variant="secondary">Inativa</Badge>
    );
}
