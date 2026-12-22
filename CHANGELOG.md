# Histórico de versões

Todas as mudanças que chegam a quem usa o sistema ficam registradas aqui.
O formato segue o [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/) e as versões seguem o
[versionamento semântico](https://semver.org/lang/pt-BR/) (`MAIOR.MENOR.CORREÇÃO`), com as regras do
agente [versionador](.claude/agents/versionador.md).

A versão atual fica no arquivo [VERSION](VERSION) e aparece no rodapé do sistema.

## [Não lançado]

## [2.1.0] - 2026-12-22

Identidade visual nova: o sistema ganhou logo, ícone e uma cor de marca.

### Adicionado

- Logo novo "Contas": contas de ábaco formando a letra C, com o nome "controlar • contas". Aparece na tela de login e no topo do menu.
- Ícone do sistema na aba do navegador (antes ficava em branco) e ícone de atalho para a tela inicial do celular.
- Guia de identidade visual em `docs/identidade-visual.md` e arquivos originais da marca na pasta `design/`.

### Alterado

- O verde-esmeralda ganhou uma cor de acompanhamento, o ocre, usada só no logo (a conta solta e o ponto entre as palavras). As demais cores do sistema não mudaram.

## [2.0.1] - 2026-12-22

### Adicionado

- Documentação do sistema em `docs/`: guias de uso do Painel, Lançamentos, Contas recorrentes, Cadastros e Acesso, além do modelo de dados e do roteiro de implantação, backup e acesso pelo celular.

### Segurança

- A tela de login não oferece mais "Cadastre-se". Qualquer pessoa na mesma rede podia criar uma conta e ver todos os lançamentos. Agora só o Administrador cria usuários, em **Usuários**.

## [2.0.0] - 2026-12-22

Interface totalmente nova: o sistema agora funciona sem recarregar a página, com visual moderno e uso confortável no celular. Os dados e as regras de cálculo continuam os mesmos.

### Adicionado
- Sistema sem recarregar a página: trocar de tela, filtrar, paginar, salvar e excluir acontecem sem refresh.
- Visual novo, com modo claro e escuro.
- Uso no celular: o menu vira uma gaveta, as listas viram cartões, os filtros abrem num painel que sobe de baixo, os formulários ocupam a tela cheia, há um botão flutuante "Novo" e os campos de valor abrem o teclado numérico.
- Lançamentos: seletor de mês com setas e a opção "Todos os meses"; cartões de totais (Entradas, Saídas, Previsão de saídas e Saldo); botão "Exportar" com PDF e Excel, usando os mesmos filtros da tela; prévia do valor de dízimo e oferta enquanto você digita (o valor gravado continua sendo calculado pelo sistema).
- Painel: gráfico Entradas x Saídas com opção de ver em tabela; link "Ver em Lançamentos" nas contas atrasadas; botão "Lançar" nas contas recorrentes pendentes, que abre o lançamento já preenchido.
- Contas recorrentes: coluna "Este mês" (Lançado, Lançar ou Inativa), agrupamento por categoria com subtotal e janela "Lançar este mês" já preenchida.
- Papéis: permissões organizadas numa grade por assunto (Lançamentos, Contas, Pessoas...), com nomes em português (Listar, Ver, Criar, Editar, Excluir) e a opção "marcar todas".
- Permissões: o significado em português aparece ao lado do nome técnico.
- Usuários: mostra a pessoa vinculada e marca "(você)" no seu próprio usuário.
- Auditoria: filtros por texto, evento, usuário e data, e detalhes de cada alteração.
- Sessão expirada mostra um aviso dentro do sistema, sem a janela do navegador; erros 403 e 404 também aparecem dentro do sistema.

### Alterado
- Lançamentos: "Limpar filtros" agora mantém o mês escolhido; pessoa, categoria e parcela aparecem abaixo da descrição; os totais são arredondados em 2 casas.
- Painel: Despesas por categoria, Gastos por pessoa e Saldo por conta agora são barras ordenadas (antes eram roscas).

### Corrigido
- Usuário comum sem pessoa vinculada via no Painel os lançamentos que não tinham pessoa. Agora não vê nenhum, só o aviso para pedir o vínculo.
- Mudar apenas a ordem dos papéis de um usuário não registra mais "Papéis alterados" na auditoria.

### Deploy
- Nenhuma migration nova.
- Depois do merge, rodar no container: `composer install`, `npm ci`, `php artisan wayfinder:generate --with-form --skip-actions -q`, `npm run build` e `php artisan optimize:clear`.
- Para voltar atrás: `git checkout v1.0.0` e rodar o build novamente. Os dados não mudam de formato.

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

[Não lançado]: https://github.com/alkuntze/controlar_contas/compare/v2.1.0...HEAD
[2.1.0]: https://github.com/alkuntze/controlar_contas/compare/v2.0.1...v2.1.0
[2.0.1]: https://github.com/alkuntze/controlar_contas/compare/v2.0.0...v2.0.1
[2.0.0]: https://github.com/alkuntze/controlar_contas/compare/v1.0.0...v2.0.0
[1.0.0]: https://github.com/alkuntze/controlar_contas/releases/tag/v1.0.0
