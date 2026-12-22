# Histórico de versões

Todas as mudanças que chegam a quem usa o sistema ficam registradas aqui.
O formato segue o [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/) e as versões seguem o
[versionamento semântico](https://semver.org/lang/pt-BR/) (`MAIOR.MENOR.CORREÇÃO`), com as regras do
agente [versionador](.claude/agents/versionador.md).

A versão atual fica no arquivo [VERSION](VERSION) e aparece no rodapé do sistema.

## [Não lançado]

## [1.0.0] - 2026-12-22

Primeira versão numerada. Reúne tudo o que o sistema já fazia até aqui.

### Adicionado
- Lançamentos de entradas e saídas com competência, vencimento, pagamento, parcelas e observações. Status Pendente, Atrasado, Pago e Recebido.
- Filtros por competência, tipo, status, pessoa, conta, categoria e período de vencimento, com opção de agrupar por categoria e totais de Entradas, Saídas, Previsão de saídas e Saldo.
- Botão "Pagar" direto na lista, com a opção de trocar a conta no momento do pagamento.
- Movimentação de conta: transferência de valores entre carteiras, sem contar como entrada ou saída.
- Dízimo e oferta gerados automaticamente ao lançar uma entrada, conforme a configuração de dízimo.
- Contas recorrentes, com o botão "Lançar este mês" e a opção de agrupar por categoria.
- Cadastros de pessoas, contas (carteiras) e categorias.
- Painel com indicadores, gráficos, seletor de competência, tabela de Carteiras com linha de total e listas de pendências.
- Exportação dos lançamentos em PDF e Excel.
- Usuários, papéis e permissões, e tela de Auditoria com o histórico de alterações.
- Rodapé com a versão do sistema.

### Alterado
- Uma mesma conta recorrente pode ter mais de um lançamento na mesma competência (ex.: a conta atrasada e a do mês). Antes o sistema não deixava salvar.

### Deploy
- Tem migration: `php artisan migrate`. Ela só troca a regra de unicidade (conta recorrente + competência) por um índice simples e não altera os dados existentes.

[Não lançado]: https://github.com/alkuntze/controlar_contas/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/alkuntze/controlar_contas/releases/tag/v1.0.0
