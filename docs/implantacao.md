# Implantação e operação

O Controlar Contas roda nesta máquina, no docker-compose de `/var/www/html/004-urnau-php-community` (projeto `php-community`). **Não há ambiente de testes separado: o que está aqui é a produção.**

| Peça | Onde |
|---|---|
| Código | `applications/controlar_contas`, branch `main` |
| Container web | `php-community-web-1` (PHP 8.2-FPM + nginx + Node), com `applications/` montado em `/var/www` |
| Site | http://localhost:8089 (nginx: `docker/nginx/sites/controlar_contas.conf`) |
| Banco | PostgreSQL no container `php-community-postgres-1`, banco `controlar_contas` |
| Backups | `storage/backups/` (fora do git) |

O front é Inertia + React, compilado pelo Vite em `public/build`. Não há fila nem agendador: tudo roda na requisição.

> **Regra principal:** nada de `migrate:fresh`, `migrate:refresh`, `db:wipe`, `db:seed` sem escopo, nem `delete()`/`update()` amplos no banco `controlar_contas`. Veja o aviso no [CLAUDE.md](../CLAUDE.md).

---

## 1. Comandos dentro do container

O PHP da máquina não tem os drivers do banco. Todo comando `php artisan`, `composer` e `npm` roda no container, com o seu usuário (uid 1000), para os arquivos não ficarem com dono `root`:

```bash
docker exec -u 1000:1000 -e HOME=/tmp -w /var/www/controlar_contas php-community-web-1 <comando>
```

Exceção: os testes rodam **sem** `-u 1000:1000` (ver o [README](../README.md#testes)).

## 2. Backup

Só lê o banco: pode rodar a qualquer momento.

```bash
cd /var/www/html/004-urnau-php-community/applications/controlar_contas
docker exec php-community-postgres-1 pg_dump -U postgres -Fc controlar_contas \
  > storage/backups/controlar_contas-$(date +%Y%m%d-%H%M).dump
```

Confira se o arquivo está bom (deve listar as tabelas, com dezenas de linhas `TABLE DATA`):

```bash
docker exec -i php-community-postgres-1 pg_restore --list < storage/backups/<arquivo>.dump | grep -c "TABLE DATA"
```

Faça backup **antes** de toda atualização e de toda migration.

### Olhar um backup sem mexer na produção

Restaure num banco à parte, com outro nome:

```bash
docker exec php-community-postgres-1 createdb -U postgres controlar_contas_restaurado
docker exec -i php-community-postgres-1 pg_restore -U postgres --no-owner -d controlar_contas_restaurado < storage/backups/<arquivo>.dump
```

Para apagar esse banco depois: `docker exec php-community-postgres-1 dropdb -U postgres controlar_contas_restaurado`. **Confira o nome duas vezes:** é o `_restaurado`, nunca o `controlar_contas`.

Voltar a produção inteira para um backup apaga tudo o que foi lançado depois dele. Só faça isso como último recurso: primeiro restaure à parte, compare e decida.

## 3. Atualizar o sistema (deploy)

Roteiro usado na troca para a 2.0.0, em 2026-12-22.

1. **Backup** (passo 2) e as **contagens de referência**, só leitura:
   ```bash
   docker exec php-community-postgres-1 psql -U postgres -d controlar_contas -tAc "
     select 'lancamentos', count(*) from transactions where deleted_at is null
     union all select 'contas', count(*) from accounts where deleted_at is null
     union all select 'pessoas', count(*) from people
     union all select 'soma', round(sum(amount)::numeric, 2) from transactions where deleted_at is null"
   ```
2. **Confira a posse dos arquivos.** Se `vendor/`, `node_modules/` ou `public/build/` tiverem arquivos do `root`, o `composer install` falha no meio e o site sai do ar (aconteceu na 2.0.0, por 2 minutos):
   ```bash
   find vendor node_modules public/build ! -user $(id -un) | head
   ```
   Se aparecer algo, corrija antes de começar:
   ```bash
   docker exec php-community-web-1 chown -R 1000:1000 /var/www/controlar_contas/vendor /var/www/controlar_contas/node_modules /var/www/controlar_contas/public/build
   ```
3. **Código:** traga o novo código para o `main` (merge ou `git pull`).
4. **Dependências e build**, com o usuário 1000 (seção 1):
   ```bash
   composer install --no-interaction
   npm ci
   php artisan wayfinder:generate --with-form --skip-actions
   npm run build
   php artisan optimize:clear
   ```
   O Wayfinder gera as rotas usadas pelo React: rode-o **antes** do `npm run build`.
5. **Migrations**, se houver. Veja antes o que será feito:
   ```bash
   php artisan migrate --pretend
   php artisan migrate
   ```
   A seção **Deploy** de cada versão no [CHANGELOG](../CHANGELOG.md) diz se há migration.
6. **Testes** (sem `-u`): `php artisan test --compact`.
7. **Conferência:** repita as contagens do passo 1 (devem ser iguais) e abra http://localhost:8089/login.

Quem já estava com o sistema aberto recebe a versão nova na próxima troca de tela: o Inertia percebe que o build mudou e recarrega a página uma vez.

### Versão

O número fica no arquivo `VERSION` e aparece no rodapé. Quem decide o número e escreve o CHANGELOG é o agente `versionador` (`.claude/agents/versionador.md`). Cada versão publicada tem uma tag `vX.Y.Z` no git.

## 4. Voltar uma versão (rollback)

Se a versão nova der problema e o banco não mudou de estrutura:

```bash
git checkout vX.Y.Z      # a versão anterior, por exemplo v1.0.0
```

Depois repita o passo 4 da seção 3: dependências, Wayfinder, build e `optimize:clear`. Para voltar ao normal, `git checkout main` e o mesmo passo 4.

Se a versão nova teve migration, veja no CHANGELOG se ela pode ser desfeita (`php artisan migrate:rollback --step=1 --pretend` mostra o que seria feito). Na dúvida, não desfaça: corrija para a frente.

## 5. Acesso pelo celular

O site aceita conexões de outros aparelhos da mesma rede (a porta 8089 é publicada em `0.0.0.0`).

1. Ligue o computador na rede do celular (o celular pode ser o roteador, como ponto de acesso).
2. Descubra o endereço do computador nessa rede:
   ```bash
   ip -4 addr show wlp3s0
   ```
   É o número depois de `inet`, sem o `/24`.
3. No celular, abra `http://<endereço>:8089`.

- O endereço pode mudar quando o computador reconecta: se o atalho parar de abrir, repita o passo 2.
- Se o endereço estiver certo e não abrir, libere a porta no firewall: `sudo ufw allow 8089/tcp`.
- A conexão é `http`, sem criptografia: use só em rede sua.
- O celular só acessa enquanto o computador estiver ligado e na mesma rede.

## 6. Container e portas

- Mudar portas no `docker-compose.yml` exige recriar o container web:
  ```bash
  cd /var/www/html/004-urnau-php-community
  docker compose -p php-community up -d --no-deps web
  ```
  Isso derruba **todos os sites do container** por alguns segundos.
- Mudar só um arquivo do nginx não exige recriar: `docker exec php-community-web-1 sh -c 'nginx -t && nginx -s reload'`.
- O código e os backups ficam em `applications/`, e o banco em outro container. Recriar o container web não apaga nada disso.

## 7. E-mail

`MAIL_MAILER=log`: o sistema não envia e-mails. O "Esqueci minha senha" grava o link no `storage/logs/laravel.log` em vez de mandar. Para trocar a senha de alguém, um Administrador edita o usuário em **Usuários** e define uma senha nova.

## 8. Recriar um ambiente de desenvolvimento

Para mudanças grandes, testadas antes sem mexer na produção (roteiro usado na migração para React):

1. Um **git worktree** em outro diretório, por exemplo `applications/controlar_contas_spa`, num branch próprio. O diretório de produção nunca troca de branch.
2. Um **banco cópia**: backup (seção 2) restaurado num banco `controlar_contas_dev`, como em [Olhar um backup](#olhar-um-backup-sem-mexer-na-produção).
3. No `.env` do worktree:
   - `DB_DATABASE=controlar_contas_dev`;
   - outro `APP_URL` e outra porta;
   - `SESSION_COOKIE` próprio, para o login não brigar com o da produção.
4. Um arquivo do nginx para a porta nova (cópia do `controlar_contas.conf` apontando para o worktree) e a porta no `docker-compose.yml` (seção 6).
5. Acesse por `http://127.0.0.1:<porta>`, não `localhost`: o navegador divide os cookies de `localhost` entre as portas.

Ao terminar: remova o worktree, o branch, o banco `_dev`, o arquivo do nginx e a porta.
