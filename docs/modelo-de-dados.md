# Modelo de dados

Este documento descreve as tabelas do Controlar Contas, em PostgreSQL. As migrations estão em `database/migrations`.

## Decisões

- **Tabelas e colunas em inglês.** Os models, o código e os textos da tela estão em português. A tradução dos valores (por exemplo, `expense` → "Saída") fica nos models (`Transaction::TYPE_LABELS`, `Account::TYPES`).
- **Exclusão reversível (soft delete)** em `transactions`, `accounts`, `categories` e `recurring_bills`. Excluir só preenche `deleted_at`: o registro some da tela, mas continua no banco.
  - `people` e `users` **não** têm soft delete. Excluir uma pessoa apaga o registro, e os lançamentos dela ficam sem pessoa (`person_id` vira nulo).
  - Uma consulta `Model::query()->delete()` "esvazia" a tela sem apagar nada de fato. Isso já causou um incidente; veja o aviso no [CLAUDE.md](../CLAUDE.md).
- **Categoria não tem tipo.** Entrada ou saída é definido só no lançamento (`transactions.type`). A coluna `categories.type` foi removida em 2026-09-09.
- **Movimentação entre contas é um lançamento** (`type = 'transfer'`), com conta de origem (`account_id`) e de destino (`destination_account_id`). Ela não entra nos totais de entradas e saídas, porque só muda o dinheiro de lugar.
- **Status não é gravado.** Ele é calculado a partir das datas (ver [Status do lançamento](#status-do-lançamento)).
- **Conta recorrente não gera lançamentos sozinha.** O lançamento do mês é feito por uma pessoa, no botão "Lançar". A automação foi adiada a pedido do usuário.
- **A mesma conta recorrente pode ser lançada mais de uma vez na mesma competência** (decidido em 2026-12-22). O índice único `(recurring_bill_id, competency_date)` virou um índice comum.
- **Valores em `decimal(12, 2)`.** Na tela, o formato é brasileiro (`1.234,56`), convertido por `App\Support\Money`.
- **Enum do Laravel vira CHECK no Postgres.** Para acrescentar um valor novo a `accounts.type` ou `transactions.type`, é preciso uma migration que recria a constraint (como `2026_10_07_000001_add_transfer_to_transactions_type_check`).

## Diagrama

```mermaid
erDiagram
    people ||--o{ transactions : ""
    people ||--o{ recurring_bills : ""
    people ||--o{ tithe_settings : ""
    people |o--o{ users : "vinculada a"
    accounts ||--o{ transactions : "conta / origem"
    accounts |o--o{ transactions : "destino (movimentação)"
    accounts |o--o{ recurring_bills : ""
    categories ||--o{ transactions : ""
    categories ||--o{ recurring_bills : ""
    categories |o--o{ categories : "categoria pai"
    recurring_bills |o--o{ transactions : "lançada como"
    transactions |o--o{ transactions : "dízimo/oferta gerados"
    users ||--o{ audit_logs : ""
```

## Tabelas

### `people`: pessoas

Quem aparece nos lançamentos (o dono da renda ou da despesa).

| Coluna | Tipo | Observação |
|---|---|---|
| `name` | string | |
| `active` | boolean | Inativa não aparece nos cadastros de lançamento |

### `accounts`: contas (carteiras)

De onde o dinheiro sai e para onde entra.

| Coluna | Tipo | Observação |
|---|---|---|
| `name` | string | Ex.: "BB Corrente" |
| `type` | enum | `checking` (Conta corrente), `savings` (Poupança), `cash` (Dinheiro), `meal_voucher` (Vale-alimentação), `credit_card` (Cartão de crédito) |
| `institution` | string, nulo | Ex.: "Banco do Brasil" |
| `active` | boolean | |
| `deleted_at` | timestamp | Soft delete |

### `categories`: categorias

| Coluna | Tipo | Observação |
|---|---|---|
| `parent_id` | FK `categories`, nulo | Categoria pai (um nível) |
| `name` | string | **"Dízimo" e "Oferta" são usados pelo código pelo nome**: não renomeie essas duas |
| `active` | boolean | |
| `deleted_at` | timestamp | Soft delete |

### `recurring_bills`: contas recorrentes

Modelo de uma despesa que se repete todo mês (luz, internet, aluguel, parcelas).

| Coluna | Tipo | Observação |
|---|---|---|
| `category_id` | FK `categories` | Obrigatória; impede excluir a categoria de vez |
| `account_id` | FK `accounts`, nulo | Conta de pagamento sugerida |
| `person_id` | FK `people`, nulo | |
| `description` | string | |
| `default_amount` | decimal, nulo | Valor sugerido ao lançar |
| `due_day` | tinyint | Dia do vencimento. Em meses mais curtos, vira o último dia (31 em fevereiro → 28/29) |
| `installment_total`, `installment_start` | int, nulo | Para contas parceladas |
| `start_date`, `end_date` | date | Vigência |
| `active` | boolean | Só as ativas aparecem como pendentes no Painel |
| `deleted_at` | timestamp | Soft delete |

### `transactions`: lançamentos

| Coluna | Tipo | Observação |
|---|---|---|
| `type` | enum | `income` (Entrada), `expense` (Saída), `transfer` (Movimentação de conta) |
| `person_id` | FK `people`, nulo | Vazio na movimentação |
| `account_id` | FK `accounts` | Conta do lançamento; na movimentação, a conta de origem |
| `destination_account_id` | FK `accounts`, nulo | Só na movimentação; diferente da origem |
| `category_id` | FK `categories`, nulo | Vazio na movimentação |
| `recurring_bill_id` | FK `recurring_bills`, nulo | Preenchido quando o lançamento nasce de uma conta recorrente |
| `source_transaction_id` | FK `transactions`, nulo | Nas saídas de dízimo e oferta, aponta para a entrada que as gerou |
| `description` | string | |
| `competency_date` | date | Mês a que o lançamento pertence: só o mês e o ano contam nos filtros e no Painel. Por costume, usa-se o dia 1 |
| `due_date` | date, nulo | Vencimento |
| `paid_at` | date, nulo | Data do pagamento (saída) ou do recebimento (entrada). Na movimentação, é igual à competência |
| `installment_number`, `installment_total` | int, nulo | Parcela atual e total |
| `amount` | decimal(12,2) | Sempre positivo; o tipo define o sinal |
| `notes` | text, nulo | |
| `deleted_at` | timestamp | Soft delete |

Índices: `(account_id, competency_date)`, `category_id`, `due_date`, `(recurring_bill_id, competency_date)`.

#### Status do lançamento

Calculado em `Transaction::status()`, nesta ordem:

| Condição | Status |
|---|---|
| `type = transfer` | Concluída |
| `paid_at` preenchido, entrada | Recebido |
| `paid_at` preenchido, saída | Pago |
| `due_date` antes de hoje | Atrasado |
| Demais casos | Pendente |

### `tithe_settings`: porcentagens de dízimo e oferta

| Coluna | Tipo | Observação |
|---|---|---|
| `person_id` | FK `people`, nulo | Vazio = configuração geral, para quem não tem uma própria |
| `tithe_percent` | decimal(5,2) | Padrão 10 |
| `offering_percent` | decimal(5,2) | Padrão 2 |
| `active` | boolean | |
| `effective_from` | date, nulo | Entre várias ativas, vale a mais recente |

A regra está em `App\Support\Dizimo::percentuais()`: primeiro a configuração ativa da pessoa, depois a geral; sem nenhuma, 10% e 2%.
**Não há tela para esta tabela.** As porcentagens vêm do `TitheSettingsSeeder` e só mudam direto no banco.

### `users`: usuários

Tabela padrão do Laravel/Fortify, mais `person_id` (FK `people`, nulo): a pessoa vinculada ao usuário. Um usuário que não é Administrador vê no Painel só os lançamentos da pessoa vinculada.

### Controle de acesso (spatie/laravel-permission)

Tabelas `roles`, `permissions`, `model_has_roles`, `model_has_permissions` e `role_has_permissions`.

- As permissões seguem o formato `{ação}_{recurso}`:
  - ações: `view_any`, `view`, `create`, `update`, `delete`;
  - recursos financeiros: `people`, `accounts`, `categories`, `recurring_bills`, `transactions`;
  - recursos de administração: `users`, `roles`, `permissions`, `audit_logs`.
- Papéis criados pelo `RolesAndPermissionsSeeder`:
  - **Administrador**: todas as permissões;
  - **Usuário**: só as dos recursos financeiros.
- As rotas exigem a permissão (`middleware('can:...')`). Editar um lançamento já pago e ver Saldo por conta, Carteiras e Gastos por pessoa no Painel são do papel **Administrador** (pelo nome do papel, não por permissão).

### `audit_logs`: auditoria

| Coluna | Tipo | Observação |
|---|---|---|
| `user_id` | FK `users`, nulo | Quem fez |
| `event` | string | `created`, `updated`, `deleted`, `login`, `login_failed`, `logout` |
| `auditable_type`, `auditable_id` | | O registro afetado |
| `description` | string | Texto para a tela |
| `changes` | json, nulo | Valores antes e depois |
| `ip_address`, `user_agent` | string, nulo | |
| `created_at` | timestamp | Só criação: a auditoria não é editada |

Toda ação de cadastro grava aqui pelo helper `App\Support\Audit`, obrigatório em telas novas.

### Tabelas de infraestrutura

`sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens` e `migrations`: padrão do Laravel. As sessões ficam no banco (`SESSION_DRIVER=database`).
