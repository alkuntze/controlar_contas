# Guia: painel

O Painel é a primeira tela depois do login. Ele resume um mês: quanto entrou, quanto saiu, o que ainda falta pagar e o que vence nos próximos dias.

**O que cada um vê:**

| | Administrador | Usuário |
|---|---|---|
| Números, vencimentos, gráficos de tendência e por categoria | De todos | Só da pessoa vinculada ao seu usuário |
| Saldo total em contas, Carteiras, Saldo por conta, Gastos por pessoa | Sim | Não |

> Um usuário sem pessoa vinculada vê o Painel vazio. Peça ao Administrador para vincular a pessoa em **Usuários** (ver o [guia de acesso](guia-acesso.md)).

Para ver outro mês, use as setas do seletor de mês no topo.

---

## Os números do mês

| Número | O que é |
|---|---|
| **Entradas do mês** | Todas as entradas com competência no mês |
| **Saídas do mês** | As saídas do mês **já pagas** |
| **Saldo do mês** | Entradas menos saídas pagas |
| **Previsão de saídas** | As saídas do mês lançadas e **ainda não pagas** |
| **Saldo previsto** | O saldo do mês depois de pagar o que falta |
| **Dízimo do mês** e **Oferta do mês** | As saídas das categorias Dízimo e Oferta |
| **Saldo total em contas** (Administrador) | O dinheiro em todas as contas ativas, somando todos os meses |

As movimentações entre contas não entram nesses números: elas só mudam o dinheiro de lugar.

> Contas recorrentes ainda não lançadas **não** entram na Previsão de saídas. Lance-as (lista abaixo) para a previsão ficar completa.

## Vencimentos

Saídas e entradas sem pagamento, de qualquer mês, em três listas:

- **Atrasadas:** o vencimento já passou;
- **Vencem hoje**;
- **Próximos 30 dias**.

**Ver em Lançamentos** abre a tela de lançamentos para pagar ou conferir.

## Contas recorrentes pendentes

As contas recorrentes ativas sem lançamento no mês escolhido. O botão **Lançar** abre o lançamento já preenchido (ver o [guia de contas recorrentes](guia-contas-recorrentes.md)).

## Gráficos

- **Entradas × Saídas:** os últimos 6 meses até o mês escolhido. Aqui as saídas incluem as ainda não pagas. Tem também uma visão em tabela.
- **Despesas por categoria:** as saídas do mês, pagas ou não, da maior para a menor.
- **Gastos por pessoa** (Administrador): o mesmo, por pessoa.
- **Saldo por conta** (Administrador): o saldo acumulado de cada conta ativa.

## Carteiras (Administrador)

Uma tabela com as entradas, saídas e o saldo do mês em cada conta. Aqui as movimentações entram: o que saiu de uma conta aparece nas saídas dela e nas entradas da outra.

Por isso a linha **Total** não é a soma das colunas. Ela repete os números do topo, sem as movimentações, para não contar o mesmo dinheiro duas vezes.
