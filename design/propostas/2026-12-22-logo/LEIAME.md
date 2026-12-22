# Proposta de logo e favicon (2026-12-22)

Problema: o sistema não tem logo próprio (o menu usa o ícone `WalletCards` do lucide) e o `public/favicon.ico` está vazio:
sem ícone na aba nem no atalho do celular. Todas as direções usam o verde-esmeralda (`#047857`, emerald-700), a fonte
Instrument Sans 600 e um quadrado de cantos arredondados (o formato que o celular já aplica ao atalho).
Nada foi aplicado no sistema: é só proposta.

Cada pasta (`a-lar/`, `b-moeda/`, `c-broto/`) tem `simbolo.svg`, `simbolo-1cor.svg`, `logotipo.svg` e `logotipo-1cor.svg`
(a fonte vai embutida no SVG). A versão de uma cor é só o glifo em esmeralda, sem o quadrado.

Prancha comparativa: `prancha-comparativa.png`

## A. Lar
Conceito: uma casa com uma moeda na porta, porque o sistema é das finanças da família.
- Prós: o significado é imediato e acolhedor; formato único entre os apps de finanças (calor humano, não banco).
- Contras: o mais detalhado; em 16px a moeda vira um pontinho e a casa lembra "início"/home; pode ser confundida com o ícone de página inicial.
- Capturas: `prancha-a-lar.png`

## B. Moeda C
Conceito: a letra C de Controlar/Contas desenhada como uma moeda aberta, com o ponto da moeda no centro.
- Prós: o mais legível em 16px e 32px; forma simples, bem própria e que funciona em uma cor; combina com o logotipo em duas linhas (compacto no menu).
- Contras: menos "família" e mais "marca"; precisa do nome ao lado para contar a história.
- Capturas: `prancha-b-moeda.png`

## C. Broto
Conceito: um broto nascendo sobre uma base firme: o dinheiro da casa crescendo com calma. Logotipo em minúsculas, tom leve.
- Prós: simpático, combina com o verde, diferente de tudo que é financeiro; silhueta clara de longe.
- Contras: em 16px lembra uma letra "Y" ou uma plantinha de app de jardinagem; a ligação com dinheiro é só pela cor e pela ideia.
- Capturas: `prancha-c-broto.png`

## Recomendação
**B, Moeda C.** O favicon de 16px é o uso mais frequente e o mais difícil, e o C lê claro ali, no atalho de 180px, no
menu recolhido (32px) e em uma cor. Fica simples de manter e nunca é confundido com outro ícone. Se a família preferir um
logo mais afetivo, a **A** é a segunda opção, desde que o favicon use uma versão simplificada (casa sem a moeda).

Observações para quando aplicar: no escuro, o texto "Contas" usa emerald-400 (`#34d399`) para manter o contraste;
o quadrado continua emerald-700 nos dois modos. Falta gerar `favicon.ico` (16/32/48), `favicon.svg` e `apple-touch-icon.png` (180px).
