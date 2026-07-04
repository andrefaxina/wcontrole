# Autenticação do módulo web

Este módulo fica **exposto na internet**, diferente do desktop (LAN confiável). Por
isso a autenticação não confere a senha direto na `gvmuser` como o desktop faz.

## Visão geral

- **Allowlist (padrão NEGA):** só entra quem tem linha em `gvmuser_web` com
  `ativo = 'S'`. Ser usuário do desktop **não basta**.
- **Senha web em bcrypt:** no **1º acesso**, a senha atual do desktop é validada
  pelo esquema legado (deslocamento +87) e **migrada** para um hash bcrypt em
  `gvmuser_web.senha_hash`. A partir daí o web valida **só** contra o bcrypt — não
  depende mais do armazenamento reversível do desktop.
- **Anti-brute-force:** 5 falhas consecutivas bloqueiam a conta por 15 min
  (`tentativas` / `bloqueado_ate`). Sucesso zera o contador.
- **Token por empresa:** as empresas vêm de `gvmuser.EMPRESAS` (CSV de
  `ftempres.CODIGO`; **em branco = todas as ativas**). É emitido **um JWT por
  empresa**, cada um com o `empresa` (CODIGO) no payload.
- **Senha vazia é recusada** (vários usuários legados têm senha em branco; isso
  não serve para um endpoint público).

Arquivos: [src/service/ServiceAutenticacao.php](src/service/ServiceAutenticacao.php),
[src/App/Handler/AutenticacaoHandler.php](src/App/Handler/AutenticacaoHandler.php),
[migrations/001_create_gvmuser_web.sql](migrations/001_create_gvmuser_web.sql).

## Contrato do endpoint

`POST /autenticacao` (somente POST — a senha nunca vai na URL/logs). Corpo JSON:

```json
{ "service": "login", "usuario": "GVM", "senha": "..." }
```

Resposta de sucesso (`success: true`):

```json
{
  "success": true,
  "details": "Ok",
  "Data": {
    "user": { "id": 7, "nome": "GVM", "nivel": "GVM" },
    "empresas": [
      { "codigo": 1, "fantasia": "PAULINHA BABY", "razao_social": "PAULINHA BABY", "sigla": "1", "logomarca": "baby.jpg" },
      { "codigo": 2, "fantasia": "BABY", "razao_social": "PEREIRA & BEZERRO ...", "sigla": "2", "logomarca": "" },
      { "codigo": 3, "fantasia": "MARIO FABRI", "razao_social": "MARIO FABRI ...", "sigla": "3", "logomarca": "baby.jpg" }
    ],
    "tokens": { "1": "<jwt>", "2": "<jwt>", "3": "<jwt>" }
  }
}
```

O front escolhe a empresa e usa o token correspondente em `Authorization: Bearer <jwt>`
nas rotas protegidas. Cada token expira em 8h e carrega `{ user, empresa, exp }`.
As rotas protegidas leem o contexto de empresa de `$basico->tokenData->empresa`
(substitui o antigo `C_Empresa_Atual`).

Mensagens de erro (`success: false`, sempre genéricas o suficiente p/ não vazar):
`Usuário ou senha inválido` · `Usuário sem acesso ao módulo web. Solicite a
liberação ao administrador.` · `Acesso temporariamente bloqueado por excesso de
tentativas...` · `Senha não informada`.

## Administração do acesso (gvmuser_web)

```sql
-- liberar um usuário (ativa no 1º acesso com a senha do desktop)
INSERT INTO gvmuser_web (gvmuser_recnum, ativo)
SELECT RECNUM, 'S' FROM gvmuser WHERE NOME = 'FULANO'
ON DUPLICATE KEY UPDATE ativo = 'S';

-- revogar acesso
UPDATE gvmuser_web SET ativo = 'N' WHERE gvmuser_recnum = <recnum>;

-- redefinir senha web (ex.: usuário trocou a senha no desktop):
-- zera o hash; o próximo login re-valida no desktop e re-grava o bcrypt
UPDATE gvmuser_web SET senha_hash = NULL WHERE gvmuser_recnum = <recnum>;

-- destravar manualmente um bloqueio
UPDATE gvmuser_web SET tentativas = 0, bloqueado_ate = NULL WHERE gvmuser_recnum = <recnum>;
```

Carga inicial já aplicada: **apenas usuários de nível `GVM`** estão liberados.

## Endurecimento já aplicado

- **JWT_SECRET rotacionado** no `.env`; o `.env.example` agora só tem placeholder.
  `Config::jwtSecret()` **falha na inicialização** se o segredo for vazio, o
  placeholder antigo ou < 32 chars (impede subir assinando com segredo conhecido).
- **APP_DEBUG=false** por padrão (detalhe de erro só no log do servidor).
- Login só por POST; senha nunca em querystring/log de acesso.

## Pendências de infraestrutura (fora do código)

1. **HTTPS/TLS obrigatório** + HSTS no proxy reverso (hoje o Apache serve HTTP puro).
2. **Usuário de banco com privilégio mínimo** (não `root`) — GRANT sugerido em
   [migrations/001_create_gvmuser_web.sql](migrations/001_create_gvmuser_web.sql).
3. **Rate-limit por IP** no proxy (o lockout atual é por usuário).

## Integração do frontend (FEITA)

- `frontend/.env` e `FRONT_BASE_URL` (no `.env` raiz) apontam o `BASE_URL` para a
  API (`http://localhost:8085/`).
- `frontend/app/pages/login/index.vue` foi reescrita: formulário **usuário+senha**
  → `POST /autenticacao`. Cada empresa de `Data.empresas` recebe o seu token
  (`Data.tokens[codigo]`) e é gravada em `empresas`; o interceptor de request
  (`plugins/02.api.client.js`) usa `empresaCorrente.token` como `Authorization`.
  1 empresa → vai direto p/ `/`; várias → `/empresas/selecao`.
- A rota `servicecontroleacesso` (alias de `ControleAcessoHandler`) devolve um
  payload mínimo válido (`menu/permissoes/notificacoes = []`) para o middleware
  de permissão liberar a home `/` no pós-login. O menu/permissões reais do
  wControle são da fase de negócio (pendente).

### Para testar no navegador (base de dev `baby`)

Os usuários da base `baby` estão com **senha vazia** (e senha vazia é recusada).
Defina uma senha web de teste para um usuário liberado (GVM) — assim o login web
passa a aceitar essa senha (bcrypt), sem mexer no desktop:

```sql
-- senha web de teste = "Teste@123" (bcrypt). Acesse com usuário GVM / Teste@123
UPDATE gvmuser_web
   SET senha_hash = '$2y$12$cN0p1Yx...'   -- gere com: php -r "echo password_hash('Teste@123', PASSWORD_BCRYPT);"
 WHERE gvmuser_recnum = 7;
```

Em produção (base real) os usuários têm senha — o 1º acesso valida a senha do
desktop e migra para bcrypt automaticamente, sem esse passo manual.
