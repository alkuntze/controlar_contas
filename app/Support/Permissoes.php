<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Nomes em português das permissões "ação_recurso" (ex.: create_accounts → Contas · Criar),
 * usados nas telas de Papéis e Permissões. Permissões fora do padrão aparecem como "Outras".
 */
class Permissoes
{
    public const ACOES = [
        'view_any' => 'Listar',
        'view' => 'Ver',
        'create' => 'Criar',
        'update' => 'Editar',
        'delete' => 'Excluir',
    ];

    public const RECURSOS = [
        'transactions' => 'Lançamentos',
        'recurring_bills' => 'Contas recorrentes',
        'people' => 'Pessoas',
        'accounts' => 'Contas',
        'categories' => 'Categorias',
        'users' => 'Usuários',
        'roles' => 'Papéis',
        'permissions' => 'Permissões',
        'audit_logs' => 'Auditoria',
    ];

    /** @return array{acao: string, recurso: string}|null */
    public static function separar(string $nome): ?array
    {
        // view_any antes de view, para "view_any_users" não virar view + "any_users".
        foreach (array_keys(self::ACOES) as $acao) {
            if (str_starts_with($nome, $acao.'_')) {
                $recurso = substr($nome, strlen($acao) + 1);

                if (array_key_exists($recurso, self::RECURSOS)) {
                    return ['acao' => $acao, 'recurso' => $recurso];
                }
            }
        }

        return null;
    }

    /** Ex.: "Contas · Criar"; null quando a permissão não segue o padrão. */
    public static function rotulo(string $nome): ?string
    {
        $partes = self::separar($nome);

        return $partes ? self::RECURSOS[$partes['recurso']].' · '.self::ACOES[$partes['acao']] : null;
    }

    /**
     * Permissões agrupadas por recurso, na ordem de RECURSOS, para a grade do formulário de papel.
     *
     * @param  Collection<int, string>  $nomes
     * @return list<array{recurso: string, rotulo: string, permissoes: list<array{name: string, acao: string}>}>
     */
    public static function agrupar(Collection $nomes): array
    {
        $grupos = [];
        $outras = [];

        foreach ($nomes as $nome) {
            $partes = self::separar($nome);

            if ($partes) {
                $grupos[$partes['recurso']][] = ['name' => $nome, 'acao' => self::ACOES[$partes['acao']]];
            } else {
                $outras[] = ['name' => $nome, 'acao' => $nome];
            }
        }

        $ordemAcoes = array_values(self::ACOES);
        $resultado = [];

        foreach (self::RECURSOS as $recurso => $rotulo) {
            if (isset($grupos[$recurso])) {
                usort($grupos[$recurso], fn ($a, $b) => array_search($a['acao'], $ordemAcoes) <=> array_search($b['acao'], $ordemAcoes));
                $resultado[] = ['recurso' => $recurso, 'rotulo' => $rotulo, 'permissoes' => $grupos[$recurso]];
            }
        }

        if ($outras) {
            $resultado[] = ['recurso' => '', 'rotulo' => 'Outras', 'permissoes' => $outras];
        }

        return $resultado;
    }
}
