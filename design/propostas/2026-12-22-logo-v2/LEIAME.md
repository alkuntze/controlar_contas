# Logo, segunda rodada (2026-12-22)

## O problema
A primeira rodada (casa, moeda C, broto) usou uma fórmula genérica: pictograma de banco de ícones num quadrado verde e o nome em texto simples. A "moeda C" ainda lembrava a Coinbase. Nesta rodada a pergunta foi outra: o que existe só neste sistema?

## Processo
1. `rascunhos.png`: 16 conceitos (monograma, símbolo abstrato, tipográfico, selo, sem moldura). Descartados por motivo: spinner (doze meses), `@` (rubrica), `©` ou check genérico (carimbo, visto), ícone de favoritos (marcador), ícone de agenda ou livro comum.
2. Três finalistas, com formas diferentes entre si: barras, arcos e círculos.
3. Cada um com símbolo, versão para 16px, logotipo desenhado (texto convertido em curvas), uma cor, claro e escuro, aplicações e teste de originalidade.

Cores: verde-esmeralda como âncora (`#047857` claro, `#10b981` escuro). O acento quente ocre (`#b45309` claro, `#f59e0b` escuro) representa o "saldo / o total": tinta de caneta e papel de livro-caixa. Ele não conflita com o vermelho das saídas (é bem mais amarelado) e só aparece em um detalhe por marca, nunca como cor de dinheiro. Contraste do ocre claro sobre branco: cerca de 5:1.

Tipografia do logotipo: IBM Plex (Sans e Serif), as únicas famílias instaladas nesta máquina que dá para converter em curvas. O texto do sistema continua em Instrument Sans. Se algum finalista for escolhido, vale redesenhar as letras com a Instrument Sans (ou outra fonte aprovada) antes de aplicar.

## Finalista 1: Pauta
Prancha: `finalista-1-pauta.png`. SVG em `svg/finalista-1-pauta/`.

**História.** O Controlar Contas nasceu como um livro-caixa. A letra C é escrita com as linhas pautadas da página, e as duas últimas, em ocre, são o traço duplo que se faz embaixo do total quando a conta fecha. No logotipo, as linhas continuam para a direita e o nome "senta" nelas, como numa folha pautada.

- **Prós:** a mais ligada à história e ao vocabulário do produto; o traço duplo dá um segundo sentido (total, fechamento); funciona como padrão gráfico (páginas, estados vazios, PDF); ótima em tamanho grande.
- **Contras:** em 16px as linhas viram textura (a versão simplificada usa 7 barras mais grossas, ainda fraca); o C é mais "desenhado" do que "lido" à primeira vista; usa duas cores no símbolo.
- **Originalidade:** letras feitas de listras existem (as barras da Cisco, logos de faixas em círculo), mas aqui são linhas de pauta horizontais com um total em ocre, ligadas a um conceito específico. Risco baixo a médio. Não fiz busca de marcas registradas: recomendo consulta no INPI antes de adotar qualquer finalista.

## Finalista 2: Ninho
Prancha: `finalista-2-ninho.png`. SVG em `svg/finalista-2-ninho/`.

**História.** Um C grande, firme, abriga um c pequeno e quente: o dinheiro da casa dentro do controle da família. São dois C, como as duas palavras do nome, e o ocre do pequeno é o único calor do conjunto. No carimbo de "Pago" e no PDF, o mesmo par vira a assinatura do sistema.

- **Prós:** a mais legível em 16px e 32px; funciona como atalho do celular e favicon; forma simples e memorável; combina com a serifa do logotipo, que dá um tom humano e de livro impresso; a marca vira o selo de Pago.
- **Contras:** a menos conceitual das três (a história é mais afetiva do que ligada ao produto); o c pequeno precisa de cuidado para não parecer um "e" em tamanhos médios; o logotipo usa serifa, diferente da tela (Instrument Sans).
- **Originalidade:** pode lembrar o Creative Commons (cc num círculo) e as moedas cripto com C em círculo (Coinbase). Aqui não há círculo fechado, nem moeda, nem letras iguais lado a lado: são dois tamanhos e duas cores, um dentro da abertura do outro. Risco baixo a médio, por ser a forma mais simples.

## Finalista 3: Contas
Prancha: `finalista-3-contas.png`. SVG em `svg/finalista-3-contas/`.

**História.** Em português, "contas" são as contas da casa e também as contas do colar e do ábaco. O C é feito de contas enfiadas em hastes, e uma conta ocre ficou solta na abertura: o saldo do mês. No logotipo, uma conta ocre separa "controlar" de "contas". No PDF, o ano vira um fio de 12 contas: as fechadas em verde, a do mês em ocre.

- **Prós:** o mais original e o único que usa um trocadilho próprio da língua; o fio de contas rende aplicações (seletor de mês, PDF, progresso do ano); o ocre tem função clara.
- **Contras:** o mais detalhado; em 16px vira pontos soltos (a versão simplificada tira as hastes, ainda fraca como favicon); o C aparece depois do ábaco; pede cuidado de contraste das hastes.
- **Originalidade:** ábacos aparecem em marcas de ensino e contabilidade, e grades de pontos lembram LED; o que é próprio é o C de contas em hastes com a conta solta e o trocadilho. Risco baixo.

## Recomendação
**Ninho (2)** para a marca principal, por ser a que funciona melhor onde o sistema mais aparece: aba do navegador, atalho do celular e topo do menu, no claro e no escuro. Usa pouco, tem calor humano e se encaixa no padrão atual (símbolo + nome).

Se a prioridade for contar a história do livro-caixa, a **Pauta (1)** é a mais ligada ao produto, e o padrão de linhas pode entrar como textura nas telas e no PDF mesmo que o símbolo seja outro. Uma combinação possível: Ninho como símbolo e o traço duplo em ocre como detalhe recorrente (cabeçalho do PDF, estado vazio).

Nada foi aplicado no sistema: tudo está só nesta pasta. Se a escolha for feita, a aplicação inclui `public/favicon.*`, `apple-touch-icon.png`, `app-logo-icon.tsx`, `app-logo.tsx`, o `app.blade.php`, o guia `docs/identidade-visual.md` e a redefinição das letras do logotipo.

## Arquivos
- `rascunhos.png`, `comparativa.png`, `finalista-N-nome.png` (e os `.html` de origem)
- `svg/finalista-N-nome/`: `simbolo.svg`, `simbolo-escuro.svg`, `simbolo-16.svg`, `simbolo-16-escuro.svg`, `logotipo.svg`, `logotipo-escuro.svg`, `logotipo-uma-cor.svg`, `logotipo-uma-cor-branco.svg`, `uma-cor.svg`, `uma-cor-branco.svg`
- `fonts/`: Instrument Sans local, usada só nos mockups
