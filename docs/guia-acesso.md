# Guia: acesso e auditoria

Quem entra no sistema e o que cada um pode fazer. Estas telas ficam no grupo de administração do menu e, no padrão, só o **Administrador** as vê.

## Papéis padrão

| Papel | Pode |
|---|---|
| **Administrador** | Tudo: os cadastros, os lançamentos, editar lançamentos já pagos, ver o Painel completo, e as telas de Usuários, Papéis, Permissões e Auditoria |
| **Usuário** | Pessoas, Contas, Categorias, Contas recorrentes e Lançamentos (ver, criar, editar e excluir). No Painel, vê só a pessoa vinculada |

> **Não renomeie nem exclua o papel "Administrador".** O sistema usa esse nome para liberar a edição de lançamentos pagos e o Painel completo. Sem ele, ninguém mais tem essas funções.

---

## Usuários

Quem tem login no sistema. **Só o Administrador cria usuários**, nesta tela: não existe cadastro pela tela de login.

1. No menu, abra **Usuários** e toque em **Novo usuário**.
2. Preencha:
   - **Nome** e **E-mail** (o e-mail é o login);
   - **Senha**: obrigatória no cadastro. Ao editar, deixe em branco para manter a atual;
   - **Papéis**: marque Administrador ou Usuário;
   - **Pessoa**: a pessoa da família que é esse usuário. **Para quem não é Administrador, é ela que define o que aparece no Painel.** Sem pessoa vinculada, o Painel fica vazio.
3. Toque em **Salvar**.

- **Esqueceu a senha?** O sistema não envia e-mail. O Administrador edita o usuário e define uma senha nova.
- **Excluir** tira o acesso da pessoa. Os registros de auditoria dela continuam guardados. Ninguém consegue excluir o próprio usuário.

## Papéis

Um papel é um conjunto de permissões dado aos usuários. Para criar um papel novo (por exemplo, "Só consulta"):

1. Abra **Papéis** e toque em **Novo papel**.
2. Dê um **Nome** e marque as permissões, agrupadas por tela (Lançamentos, Contas, Pessoas...).
3. Toque em **Salvar** e dê o papel aos usuários em **Usuários**.

Cada tela tem cinco permissões: ver a lista, ver um item, criar, editar e excluir.

## Permissões

A lista de todas as permissões, com o **nome técnico** (por exemplo, `create_transactions`) e o significado em português. Ela é usada pelo próprio sistema: **não mude nem exclua as que já existem**. Uma permissão nova só tem efeito se o sistema for programado para usá-la.

## Auditoria

O registro de tudo o que foi feito no sistema: quem criou, alterou ou excluiu cada lançamento ou cadastro, e os logins, as tentativas de login que falharam e os logouts.

- Filtre por **Evento**, **Usuário** e **Data**.
- Nas alterações, a seta **⌄** da linha abre os detalhes: cada campo alterado, com o valor antigo (`old`) e o novo (`new`), nos nomes técnicos do banco. As senhas nunca aparecem.
- Ninguém edita nem apaga a auditoria pela tela.

Use a auditoria para descobrir quem mudou um valor ou para recuperar o que havia num lançamento excluído por engano.
