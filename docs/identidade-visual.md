# Identidade visual

Guia da marca e do visual do Controlar Contas. Quem mantém: o web designer (agente `web-designer`). Mudou a marca, mude este arquivo.

## 1. Conceito e história

Em português, "contas" são as contas da casa e também as contas do colar e do ábaco. O símbolo é um **C feito de contas enfiadas em hastes**, e uma **conta ocre solta na abertura do C**: o saldo do mês. No logotipo, uma conta ocre pequena separa "controlar" de "contas".

Tom: confiança, calma e clareza, com calor humano. Nada de cara de banco frio nem de planilha. O verde-esmeralda é a âncora; o ocre aparece só em um detalhe, como tinta de caneta em livro-caixa.

## 2. Cores

Use sempre os tokens de `resources/css/app.css` (`bg-primary`, `text-muted-foreground`...), nunca cores soltas.

| Papel | Claro | Escuro | Token |
|---|---|---|---|
| Destaque (verde-esmeralda) | emerald-700 `#047857` | emerald-500 `#10b981` | `--primary` |
| Anel de foco | emerald-500 | emerald-500 | `--ring` |
| Item ativo do menu | emerald-100 | emerald-900 | `--sidebar-accent` |
| **Acento da marca (ocre)** | `#b45309` | `#f59e0b` | `--marca-ocre`, classe `bg-marca-ocre` / `fill-marca-ocre` |

Cores de dinheiro (fixas, não são da marca):
- entrada = verde, saída = vermelho, movimentação entre contas = neutro;
- nos gráficos: claro `#059669` / `#dc2626`, escuro `#10b981` / `#ef4444`; a linha de saídas é tracejada;
- o valor nunca é identificado só pela cor: vem com sinal, rótulo ou ícone.

Status: Pago/Recebido verde; Atrasado vermelho; Pendente cinza; Concluída (movimentação) azul-claro (`sky`). Sempre com texto.

**O ocre é só da marca.** Não use para dinheiro, status, alerta nem botão. O ocre claro sobre branco tem cerca de 5:1 de contraste.

## 3. Tipografia

**Instrument Sans** (400/500/600), servida pelo próprio sistema (`@fontsource`). Não adicione fontes externas.

O nome da marca é escrito **em minúsculas**, "controlar • contas", em peso 500 (`font-medium`), espaçamento levemente fechado (`tracking-tight`). "controlar" na cor do texto, "contas" em `text-primary`, e o ponto em ocre. Nas telas é texto vivo (componente `NomeMarca`); nos arquivos de `design/marca/` o texto já está em curvas.

## 4. Logo

Peças:
- **Símbolo:** o C de contas com a conta ocre (64x64).
- **Logotipo:** símbolo + "controlar • contas".
- **Símbolo 16:** versão própria para 16 e 32px (favicon): sete contas grandes e sem hastes, em branco sobre o quadrado esmeralda, com a conta ocre (`#fbbf24` no quadrado, onde o ocre da marca perderia contraste sobre o verde).

Tamanhos mínimos:
- símbolo completo: 24px de altura (abaixo disso, use o símbolo 16);
- símbolo 16: de 16px a 40px;
- logotipo: 120px de largura (o nome fica legível; abaixo disso, só o símbolo).

Área de respiro: no mínimo a largura de uma conta (cerca de 1/6 da altura do símbolo) em volta, de todos os lados.

Fundos:
- claro: arquivos `simbolo.svg` e `logotipo.svg`;
- escuro: `simbolo-escuro.svg` e `logotipo-escuro.svg` (verde e ocre mais claros);
- uma cor (carimbo, impressão em preto e branco, bordado): `*-uma-cor.svg` e `*-uma-cor-branco.svg`.

O que não fazer:
- não trocar as cores do verde nem do ocre, nem pôr o ocre em mais de uma conta;
- não girar, esticar nem pôr sombra ou contorno;
- não redesenhar as letras nem trocar a fonte do logotipo;
- não usar o símbolo completo em 16px (vira pontos soltos): use o símbolo 16;
- não usar sobre fundo de cor viva ou foto sem contraste;
- não copiar nem imitar marcas de bancos ou de outros produtos.

## 5. Arquivos e onde cada um é usado

| Arquivo | Uso |
|---|---|
| `design/marca/simbolo.svg`, `simbolo-escuro.svg` | fonte do símbolo (claro e escuro) |
| `design/marca/simbolo-16.svg` | fonte do favicon |
| `design/marca/simbolo-uma-cor.svg`, `simbolo-uma-cor-branco.svg` | símbolo em uma cor |
| `design/marca/logotipo*.svg` | logotipo (claro, escuro, uma cor), texto em curvas |
| `public/favicon.svg` | favicon moderno (igual ao símbolo 16) |
| `public/favicon.ico` | favicon 16/32/48px, navegadores antigos |
| `public/apple-touch-icon.png` | atalho no iPhone (180px, fundo esmeralda, sem transparência) |
| `resources/views/app.blade.php` | liga os três arquivos acima |
| `resources/js/components/app-logo-icon.tsx` | símbolo em SVG inline, cores por token |
| `resources/js/components/app-logo.tsx` | topo do menu (símbolo + nome + papel) e `NomeMarca` |
| `resources/js/layouts/auth/auth-simple-layout.tsx` | login e telas de acesso |

O favicon é igual no tema claro e no escuro: o quadrado esmeralda já tem contraste nos dois.

Para refazer o favicon.ico: renderize `public/favicon.svg` em 16, 32 e 48px (Chrome sem janela, fundo transparente) e junte com o Pillow (`Image.save('favicon.ico', sizes=...)`).

## 6. Ideias para depois (não aplicadas)

- O ano como um fio de 12 contas (fechadas em verde, a do mês em ocre) no cabeçalho do PDF e no seletor de mês.
- O ocre como detalhe em estados vazios e no carimbo de "Pago".
