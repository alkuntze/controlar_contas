# Guia: lançamentos

Os lançamentos são o coração do sistema: cada dinheiro que entra ou sai é um lançamento. Há três tipos:

- **Entrada:** salário, pagamento recebido, qualquer dinheiro que chega.
- **Saída:** contas, compras, dízimo, qualquer dinheiro que sai.
- **Movimentação de conta:** dinheiro que só muda de lugar, por exemplo do banco para a poupança. Não conta como entrada nem como saída.

**Quem pode usar:**

| | Administrador | Usuário |
|---|---|---|
| Ver, lançar, editar e excluir | Sim | Sim |
| Editar um lançamento já pago ou recebido | Sim | Não (só o Administrador corrige) |

---

## Datas de um lançamento

Cada lançamento tem até três datas. Entender a diferença evita a maior parte das dúvidas:

| Data | O que é | Exemplo: conta de luz de março |
|---|---|---|
| **Competência** | O mês a que o lançamento pertence. É ela que decide em que mês ele aparece nos totais e no Painel | 01/03 |
| **Vencimento** | Até quando precisa ser pago | 10/04 |
| **Pagamento** (ou **Recebimento**, na entrada) | Quando foi pago de fato. Vazio = ainda não foi pago | 08/04 |

## Status

O status é calculado sozinho, pelas datas:

| Status | Quando |
|---|---|
| **Pago** | Saída com data de pagamento |
| **Recebido** | Entrada com data de recebimento |
| **Atrasado** | Sem pagamento e o vencimento já passou |
| **Pendente** | Sem pagamento e ainda no prazo (ou sem vencimento) |
| **Concluída** | Movimentação de conta (já nasce feita) |

---

## Parte 1: lançar uma saída ou uma entrada

1. No menu, abra **Lançamentos** e toque em **Novo lançamento** (no celular, o botão **+** no canto da tela).
2. Escolha o **Tipo**: Entrada ou Saída.
3. Preencha:
   - **Descrição**: por exemplo, "Conta de luz";
   - **Valor**: no formato `1.234,56` (no celular, abre o teclado numérico);
   - **Conta**: de onde sai ou para onde entra o dinheiro;
   - **Pessoa** e **Categoria**;
   - **Competência**, **Vencimento** e, se já foi pago, **Pagamento**;
   - **Parcela atual** e **Total de parcelas**, se for uma compra parcelada;
   - **Observações**, se quiser.
4. Toque em **Salvar**.

> Para lançar uma conta que se repete todo mês (luz, internet, aluguel), use o botão **Lançar** em **Contas recorrentes** ou no **Painel**. Os campos já vêm preenchidos. Veja o [guia de contas recorrentes](guia-contas-recorrentes.md).

## Parte 2: dízimo e oferta automáticos

Ao lançar uma **Entrada nova**, aparece o quadro **Dízimo e oferta**. Ele cria, junto com a entrada, saídas separadas na mesma conta, pessoa e datas:

1. Marque **Dizimar** para gerar a saída "Dízimo referente a ...". A porcentagem aparece ao lado (normalmente 10%), com o valor já calculado.
2. Marque **Ofertar** para gerar a saída "Oferta referente a ...". Escolha:
   - **Porcentagem**: vem a porcentagem da pessoa (normalmente 2%), e dá para mudar;
   - **Valor fixo**: digite o valor da oferta. Ele não pode ser maior que o da entrada.
3. Toque em **Salvar**.

- As porcentagens são configuradas por pessoa. Não há tela para isso: para mudar, peça a quem mantém o sistema.
- O quadro só aparece ao **criar** uma entrada. Editar a entrada depois **não** muda o dízimo nem a oferta já gerados: corrija essas saídas uma a uma.
- Excluir a entrada **não** exclui o dízimo e a oferta gerados por ela. Exclua as saídas também, se for o caso.

## Parte 3: movimentação entre contas

Use quando o dinheiro só muda de lugar (do banco para a poupança, do banco para o vale, um saque):

1. Em **Novo lançamento**, escolha o tipo **Movimentação de conta**.
2. Preencha **Descrição**, **Valor**, **Conta de origem**, **Conta de destino** (precisa ser outra) e **Competência**.
3. Toque em **Salvar**.

A movimentação não tem pessoa, categoria nem vencimento, e já nasce **Concluída**. Ela não aumenta as entradas nem as saídas: só tira de uma conta e põe na outra, na tabela **Carteiras** do Painel.

## Parte 4: pagar uma conta

Para uma saída que ainda não foi paga:

1. Na linha do lançamento, toque em **Pagar**.
2. Confira o **Valor pago**, a **Conta** e a **Data de pagamento**. Os três podem ser diferentes do lançado (por exemplo, pagou com juros ou de outra conta).
3. Toque em **Salvar**. O status passa a **Pago**.

Para marcar uma **entrada** como recebida, edite o lançamento e preencha **Recebimento**.

## Parte 5: editar e excluir

- **Editar:** toque no lápis da linha (no celular, no menu **⋮**). Lançamentos pagos ou recebidos só o Administrador edita.
- **Excluir:** toque na lixeira e confirme. O lançamento some da lista e dos totais. Ele não é apagado do banco e fica registrado em **Auditoria**: se foi engano, peça a quem mantém o sistema para recuperar.

---

## Parte 6: filtrar, agrupar e ordenar

No topo da tela:

- **Mês:** use as setas para trocar o mês de competência. **Todos os meses** mostra tudo.
- **Filtros** (no celular, o botão **Filtros** abre um painel): Tipo, Status, Pessoa, Conta, Categoria e **Vencimento de ... até ...**.
- **Agrupar por categoria:** junta os lançamentos por categoria, com o total de cada uma.
- **Ordenar por:** o padrão mostra os atrasados primeiro. Também dá para ordenar por vencimento, pagamento, competência, valor ou descrição, ou tocando no título de uma coluna.
- **Limpar filtros:** volta ao padrão e mantém o mês escolhido.

Os filtros ficam no endereço da página: dá para salvar como favorito ou mandar o link para alguém da família.

Os quatro totais no topo seguem os filtros:

| Total | O que soma |
|---|---|
| **Entradas** | As entradas |
| **Saídas** | As saídas já pagas |
| **Previsão de saídas** | As saídas lançadas e ainda não pagas |
| **Saldo** | Entradas menos saídas |

## Parte 7: imprimir ou salvar em planilha

Com os filtros escolhidos, toque em **PDF** ou **Excel**. O arquivo baixa com os mesmos lançamentos e totais que estão na tela (agrupado por categoria, se o agrupamento estiver ligado).
