# Guia: contas recorrentes

Uma conta recorrente é uma despesa que se repete todo mês: luz, água, internet, aluguel, a parcela do carro. Você cadastra a conta uma vez, e a cada mês o sistema lembra que ela precisa ser lançada.

O sistema **não lança sozinho**. Todo mês, alguém toca em **Lançar** e confere o valor: o valor da conta de luz, por exemplo, muda de um mês para outro.

**Quem pode usar:** quem tem as permissões de contas recorrentes (Administrador e Usuário, no padrão). O botão **Lançar** também exige a permissão de criar lançamentos.

---

## Parte 1: cadastrar uma conta recorrente

1. No menu, abra **Contas recorrentes** e toque em **Nova conta recorrente**.
2. Preencha:
   - **Descrição**: por exemplo, "Internet";
   - **Categoria** (obrigatória);
   - **Valor padrão**: o valor de costume. Ele vem sugerido a cada mês e pode ser trocado na hora de lançar;
   - **Conta de pagamento** e **Pessoa**;
   - **Dia de venc.**: o dia do mês em que vence. Se o mês não tiver esse dia (31 em fevereiro, por exemplo), o vencimento vai para o último dia do mês;
   - **Parcela inicial** e **Total de parcelas**, se for uma conta parcelada;
   - **Início** e, se ela tiver fim, **Fim**;
   - **Ativa (pode ser lançada todo mês)**: deixe marcado.
3. Toque em **Salvar**.

## Parte 2: lançar o mês

A coluna **Este mês** mostra a situação de cada conta no mês atual:

| Aparece | Significa |
|---|---|
| **Lançado** | Já existe um lançamento dessa conta neste mês |
| Botão **Lançar** | Ainda não foi lançada neste mês |
| **Inativa** | A conta está desligada e não é cobrada |

Para lançar:

1. Toque em **Lançar** na linha da conta.
2. A janela **Lançar este mês** abre com tudo preenchido: descrição, valor padrão, conta, categoria, pessoa, a competência do mês e o vencimento.
3. Confira e ajuste o **Valor** (por exemplo, o valor da conta de luz que chegou). Se já pagou, preencha **Pagamento**.
4. Toque em **Salvar**. A saída aparece em **Lançamentos**, e a conta passa a mostrar **Lançado**.

O **Painel** também lista as contas recorrentes que ainda não foram lançadas no mês, com um botão **Lançar** que abre o mesmo formulário em Lançamentos.

> Precisa lançar a mesma conta duas vezes no mesmo mês (uma cobrança extra, por exemplo)? Depois do primeiro lançamento o botão some. Lance a segunda em **Lançamentos → Novo lançamento**.

## Parte 3: encontrar uma conta

- **Busca** pela descrição.
- **Filtros:** categoria, conta, pessoa e situação (ativas ou inativas).
- **Agrupar por categoria:** mostra todas as contas por categoria, com o total dos valores padrão de cada uma.
- **Ordenar por:** descrição, dia de vencimento ou valor.

## Parte 4: parar de cobrar uma conta

- **Desativar** (recomendado): edite a conta e desmarque **Ativa**. Ela deixa de aparecer como pendente, e o histórico fica como está. Dá para ligar de novo depois.
- **Excluir:** a conta some da lista. Os lançamentos já feitos a partir dela continuam registrados em Lançamentos.
