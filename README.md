# Controlar Contas

Sistema web para a família lançar e acompanhar as finanças da casa: entradas, saídas, contas que se repetem todo mês, dízimo e oferta, movimentações entre contas e um painel com o resumo do mês.

- Escopo, stack, ambiente Docker e convenções: [CLAUDE.md](CLAUDE.md)
- Histórico de versões: [CHANGELOG.md](CHANGELOG.md) (versão atual no arquivo [VERSION](VERSION))

## Documentação

**Para quem usa o sistema:**

| Guia | O que explica |
|---|---|
| [Painel](docs/guia-painel.md) | Os números do mês, os vencimentos e os gráficos |
| [Lançamentos](docs/guia-lancamentos.md) | Entradas, saídas, pagamento, dízimo e oferta, movimentação entre contas, filtros e exportação |
| [Contas recorrentes](docs/guia-contas-recorrentes.md) | As contas fixas do mês e o "Lançar este mês" |
| [Cadastros](docs/guia-cadastros.md) | Pessoas, contas (carteiras) e categorias |
| [Acesso e auditoria](docs/guia-acesso.md) | Usuários, papéis, permissões e o registro do que foi feito |

**Para quem mantém o sistema:**

| Documento | O que explica |
|---|---|
| [Modelo de dados](docs/modelo-de-dados.md) | Tabelas, colunas e regras gravadas no banco |
| [Implantação e operação](docs/implantacao.md) | Como roda, como atualizar, backup, volta de versão e acesso pelo celular |
| [Identidade visual](docs/identidade-visual.md) | A marca, as cores, a tipografia, os usos do logo e onde ficam os arquivos |

## Primeiros passos (instalação nova)

> O banco `controlar_contas` desta máquina **é a produção**. Os comandos abaixo são para uma instalação nova, num banco vazio.
> Nunca rode `migrate:fresh`, `db:wipe` nem `db:seed` no banco de produção. Veja o aviso no [CLAUDE.md](CLAUDE.md).

Os comandos rodam dentro do container `php-community-web-1`, no diretório `/var/www/controlar_contas`:

```bash
docker exec -u 1000:1000 -e HOME=/tmp -w /var/www/controlar_contas php-community-web-1 sh -c '
  composer install &&
  npm ci &&
  php artisan migrate &&
  php artisan db:seed &&
  php artisan wayfinder:generate --with-form --skip-actions &&
  npm run build'
```

O `db:seed` cria:
- os papéis Administrador e Usuário;
- o usuário `admin@controlarcontas.test` com senha `password` (troque no primeiro acesso);
- a carga inicial de pessoas, contas, categorias, contas recorrentes e dízimo.

Acesse http://localhost:8089.

## Testes

Os testes usam SQLite em memória e nunca tocam o Postgres:

```bash
docker exec -w /var/www/controlar_contas php-community-web-1 php artisan test --compact
```

Rode **sem** `-u 1000:1000`: os testes de exportação para Excel gravam numa pasta do `www-data`.
