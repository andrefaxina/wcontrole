---
name: gerar-tabela-mysql
description: Gera a camada PHP CRUD completa (Model + DD + Service + Handler + rota) de uma tabela que já existe no MySQL/MariaDB, espelhando a ESTRUTURA da tabela CTSECAO, mas lendo o schema direto do banco por introspecção. O banco é UTF-8 (sem conversão de charset), a PK é `id` + nome da tabela em minúsculo (ex.: `idconta`, `idusuario`, `idctsecao`) e o front acessa por essa coluna. Sem VDF, sem arquivo .dd. Use quando o usuário pedir para criar/gerar a API de uma tabela comum do banco (ex.: "gera a tabela X lendo do MySQL", "cria o CRUD de X a partir do banco"). Se os arquivos da tabela já existirem, NÃO sobrescreve nada — apenas incrementa as colunas novas encontradas no banco (modo incremental).
---

# Gerar tabela (schema do MySQL/MariaDB → PHP)

Gera a camada PHP CRUD de uma tabela que **já existe no banco**, lendo tudo por
**introspecção do MySQL/MariaDB**. O banco é **UTF-8** — não há conversão de charset,
não há arquivo `.dd`, não há VDF. Cada tabela tem **4 arquivos PHP + 1 rota**. A tabela
**CTSECAO é o exemplo canônico da _estrutura_** (layout dos arquivos, nomes dos métodos,
fluxo do CRUD) — leia os arquivos dela como referência de **forma**, mas **ignore o que
for específico do legado**: as chamadas `Charset::*`, os comentários sobre
`.dd`/DataFlex/CP850, e o par de chaves `recnum`/`codigo`. Aqui a chave é **`id` + nome da tabela** (ex.: tabela `conta` → PK `idconta`, tabela `usuario` → PK `idusuario`) e o
código gerado é limpo (as versões corretas estão embutidas mais abaixo, na seção
"Snippets de referência").

## Diferenças em relação ao CTSECAO (o que muda)

| CTSECAO (legado VDF) | Esta skill |
|---|---|
| PK interna `recnum` + chave de negócio `codigo` | **Só `id{nometabela}`** (PK auto-incremento, ex.: `idconta`), usada também pelo front |
| Front busca por `codigo` (`findByCodigo`) | Front busca por **`id{nometabela}`** (`find`) |
| `save` faz upsert por `codigo`; gera `MAX(codigo)+1` | `save` faz upsert por **`id{nometabela}`**; sem geração sequencial (o auto-increment cuida) |
| Rota `/ctsecao[/{codigo}]` | Rota `/xxx[/{idxxx:[0-9]+}]` (ex.: `/conta[/{idconta:[0-9]+}]`) |
| Texto convertido com `Charset::toDb/rowToApp` (CP850) | **Bind direto** — banco é UTF-8, sem conversão |
| Defaults vêm do `Field_Defaults` do `.dd` | Defaults vêm do **`COLUMN_DEFAULT` do banco** + zero-value por tipo |

## Arquivos de referência (estrutura viva — copiar a FORMA, não o charset)

- `api/src/service/dd/model/CtsecaoModel.php` — Model
- `api/src/service/dd/CtsecaoDD.php` — base DD (CRUD genérico)
- `api/src/service/ServiceCtsecao.php` — regras de negócio (validações, defaults, list)
- `api/src/App/Handler/CtsecaoHandler.php` — Handler (dispatch por `service`)
- `api/src/index.php` — registro da rota

O que você produzir deve ser estruturalmente idêntico a esses arquivos, trocando o que
for específico da tabela nova **e removendo** toda menção a `Charset::*`, `.dd`, VDF,
DataFlex, CP850, `recnum` e `codigo`.

## Insumos necessários

1. **Nome da tabela** — informado pelo usuário. É o único insumo obrigatório.
2. **Schema real da tabela** — sempre obtido por **introspecção do banco**, usando as
   credenciais do `.env` na raiz do projeto:
   - `DB_HOST`, `DB_PORT`, `DB_DATABASE` (nome do schema/banco), `DB_USERNAME`, `DB_PASSWORD`.
   - Query recomendada (dá tipo, nulabilidade, default e chaves de uma vez):
     ```sql
     SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY, EXTRA
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = '<DB_DATABASE>' AND TABLE_NAME = '<tabela>'
     ORDER BY ORDINAL_POSITION;
     ```
     `SHOW CREATE TABLE <DB_DATABASE>.<tabela>` complementa (índices UNIQUE, tipos completos).
   - Se não conseguir conectar ao banco a partir do ambiente, peça ao usuário para colar
     o `SHOW CREATE TABLE`. **Nunca adivinhe colunas** — o Model bate 1:1 com o banco.

## Chave primária: `id` + nome da tabela

- A PK é nomeada **`id` + nome da tabela em minúsculo** (ex.: tabela `conta` → `idconta`, tabela `usuario` → `idusuario`, tabela `ctsecao` → `idctsecao`).
- É detectada no schema por `EXTRA` contendo `auto_increment` e `COLUMN_KEY = 'PRI'`.
- É a chave que **o front usa** e que **aparece no front**: `find`, `update`, `delete` e o
  upsert do `save` são todos por essa PK. A rota é `/xxx[/{idxxx:[0-9]+}]` (ex.: `/conta[/{idconta:[0-9]+}]`).
- No **insert**, a PK **não entra** na lista de colunas (o banco gera via auto-increment);
  depois do insert, `$this->idxxx = $this->lastInsertId` (ex.: `$this->idconta = $this->lastInsertId`).
- No **update**, a PK é **imutável**: nunca entra no SET, só no `WHERE idxxx = ?`.

> Se a PK da tabela não for auto-incremento (ex.: chave composta ou natural), o padrão não
> encaixa direto — **pare e pergunte ao usuário** como mapear a chave antes de gerar.

## Timestamps: `created` e `updated`

Verifique no schema se a tabela tem essas colunas e, **se existirem**, preencha-as pelo
servidor (nunca confie no valor do front):

- **`created`** — preenchida **apenas no insert** (`beforeInsert`), com atribuição direta
  (não `??=`, para sobrepor qualquer valor do front). É **set-once**: **fica de fora do
  SET do UPDATE** (como a PK), para não ser sobrescrita depois.
- **`updated`** — preenchida **a cada update** (`beforeUpdate`), com atribuição direta.
  Entra no SET do UPDATE. Se `updated` for `NOT NULL`, também precisa de valor no insert:
  inicialize-a no `beforeInsert` (pode usar o mesmo timestamp do `created`).

Formato conforme o tipo da coluna: `DATETIME`/`TIMESTAMP` → `date('Y-m-d H:i:s')`;
`DATE` → `date('Y-m-d')`. O timezone já está definido em `index.php`
(`date_default_timezone_set('America/Bahia')`), então `date()` sai no fuso correto.

## Convenções fixas do projeto

- Chamada unificada: front manda **POST com corpo JSON** `{ "service": "...", "campos": {...} }`.
  O Handler lê tudo de `$basico->parametros` (rota + query + corpo já vêm unificados
  pelo `Basico::iniciar()`).
- Toda gravação (`insert`/`update`/`delete`) registra auditoria via `Logger` (já está no
  Model). O Model sempre passa os registros **inteiros**; o `Logger` decide o que persistir
  por ação: insert → `gravarLog('I', tabela, idxxx, [], current_record())`; update →
  `gravarLog('U', tabela, idxxx, $dadosAntes, current_record())` (grava só os campos que
  mudaram); delete → `gravarLog('D', tabela, idxxx, $dadosAntes)`. No insert, setar
  `$this->idxxx = $this->lastInsertId` ANTES do log, para o registro sair completo.

## Multitenancy: `fkconta`

Se a tabela tiver a coluna `fkconta` (FK para `conta.idconta`), TODOS os métodos de
listagem e gravação DEVEM respeitar o escopo da conta logada. O front **nunca** envia
`fkconta` — ele é obtido do token JWT e forçado pelo backend.

### De onde vem o `idConta`

O token JWT contém `idconta` (ver `ServiceAutenticacao::gerarToken()`). O Handler extrai
esse valor e repassa ao Service no construtor:

```php
// ── No Handler __invoke ──
$idConta = (int) ($basico->tokenData->idconta ?? 0);
$service = new ServiceXxx($basico->conexao->cursor, $idConta);
```

### Construtor do DD base e Service

O DD base recebe `$idConta` como segundo parâmetro (default `0` para tabelas sem `fkconta`):

```php
class XxxDD
{
    public function __construct(
        protected readonly PDO $cursor,
        protected readonly int $idConta = 0
    ) {}
}
```

O Service sobrescreve o construtor para repassar ao pai (obrigatório se a tabela tem `fkconta`):

```php
class ServiceXxx extends XxxDD
{
    public function __construct(PDO $cursor, int $idConta = 0)
    {
        parent::__construct($cursor, $idConta);
    }

    // ...
}
```

### Regras obrigatórias para tabelas com `fkconta`

| Método | Regra |
|---|---|
| **`list()`** | Filtro **obrigatório** `WHERE xxx.fkconta = :idconta`. Não pode ser removido ou sobreposto por filtro do front. Usa `$this->idConta`. |
| **`beforeInsert()`** | `$model->fkconta = $this->idConta` (atribuição direta, nunca `??=`). O `idConta` é server-assigned. |
| **`validateSave()`** | Na ação `'U'` (update): verifica se `$model->fkconta !== $this->idConta` → rejeita. Ao final de qualquer ação, força `$model->fkconta = $this->idConta` (defesa em profundidade). |
| **`save()`** | O `fkconta` **nunca** vem de `$campos` do front — se vier, é ignorado (sobrescrito pelo `validateSave`). |
| **`insert()` / `update()` (Model)** | Tratam `fkconta` como coluna normal (bind direto, sem tratamento especial). A proteção está no Service. |

### Exemplo completo de Service com `fkconta`

```php
class ServiceXxx extends XxxDD
{
    public function __construct(PDO $cursor, int $idConta = 0)
    {
        parent::__construct($cursor, $idConta);
    }

    public function validateSave(XxxModel $model, string $acao): Retorno
    {
        $retorno = new Retorno();
        $id = ($model->idxxx > 0) ? $model->idxxx : 0;

        if ($acao === 'U' && (int) $model->fkconta !== $this->idConta) {
            $retorno->setRespostaNegativa("Registro nao pertence a esta conta");
            return $retorno;
        }

        // Forca fkconta do token (ignora qualquer valor vindo do front)
        $model->fkconta = $this->idConta;

        // ... validacoes de UNIQUE etc.
    }

    protected function beforeInsert(XxxModel $model): void
    {
        $model->created = date('Y-m-d H:i:s');
        $model->updated = date('Y-m-d H:i:s');
        $model->fkconta = $this->idConta;   // server-assigned
        // ... outros defaults NOT NULL
    }

    protected function beforeUpdate(XxxModel $model): void
    {
        $model->updated = date('Y-m-d H:i:s');
        // fkconta NAO se altera no update (ja validado em validateSave)
    }

    public function list(array $parametros): Retorno
    {
        // ...
        $sql = "SELECT COUNT(*) OVER() AS __total_count, xxx.*
                FROM xxx
                WHERE xxx.fkconta = :idconta";    // <-- OBRIGATORIO

        $bindings = [];
        $bindings[':idconta'] = [$this->idConta, PDO::PARAM_INT];

        // ... demais filtros opcionais
    }
}
```

> Tabelas **sem** a coluna `fkconta** continuam com o construtor antigo (só `$cursor`). A
> skill detecta a presença de `fkconta` via introspecção e aplica as regras acima **apenas**
> quando a coluna existir no schema.

O banco é **UTF-8**: não use o helper `Charset` nem chame `toApp`/`toDb`/`rowToApp`/
`rowsToApp`. Texto é lido e gravado direto (bind cru no Model, resultado cru no `list()`).
A conexão precisa falar UTF-8 (`SET NAMES utf8mb4`); confira que ela **não** é a conexão
`latin1` do legado VDF. Nenhuma linha de conversão de charset deve aparecer no código gerado.

## Defaults e colunas NOT NULL (origem: o próprio banco)

O `clear()` zera tudo para `null`. Se a tabela tiver colunas `NOT NULL` e o front não
enviar valor, o INSERT estoura em strict mode — porque o INSERT **lista as colunas
explicitamente**, então um `null` do PHP sobrepõe o `DEFAULT` do banco. Por isso o
`beforeInsert` inicializa, com `??=`, **toda coluna NOT NULL** (menos a PK, que é
auto-incremento e fica fora do INSERT), na seguinte ordem de origem do valor:

1. **`COLUMN_DEFAULT` do banco**, se a coluna tiver default (ex.: `'S'`, `'N'`, `0`).
2. Senão, **zero-value pelo tipo** (`DATA_TYPE`):
   - string (CHAR/VARCHAR/TEXT/...) → `''`
   - inteiro/numérico (INT/DECIMAL/FLOAT/DOUBLE/...) → `0`
   - `DATE` → `'0000-00-00'`; `DATETIME`/`TIMESTAMP` → `'0000-00-00 00:00:00'`

Colunas **NULLABLE** (IS_NULLABLE = 'YES') **sem** default podem permanecer `null` — não
precisam de linha no `beforeInsert` (mas se tiverem `COLUMN_DEFAULT`, aplique-o com `??=`).

`created`/`updated` são exceções: use **atribuição direta** (ver seção "Timestamps"), não `??=`.

```php
protected function beforeInsert(XxxModel $model): void
{
    // created: preenchido só no insert (server-side, sobrepõe o front). Ajuste o
    // formato ao tipo da coluna (DATETIME -> 'Y-m-d H:i:s'; DATE -> 'Y-m-d').
    $model->created = date('Y-m-d H:i:s');
    // se updated for NOT NULL, garanta um valor já no insert:
    $model->updated = date('Y-m-d H:i:s');

    // Uma linha por coluna NOT NULL (menos PK/created/updated): DEFAULT do banco
    // se houver, senão zero-value do tipo. Nullable sem default fica de fora.
    $model->nome  ??= '';    // varchar NOT NULL, sem default -> zero-value
    $model->ativo ??= 'S';   // varchar NOT NULL DEFAULT 'S'  -> COLUMN_DEFAULT
    // ...
}

protected function beforeUpdate(XxxModel $model): void
{
    // updated: preenchido a cada update (server-side).
    $model->updated = date('Y-m-d H:i:s');
}
```

> Campos genuinamente obrigatórios do usuário (ex.: `nome`) recebem `''` aqui só como
> rede de segurança do NOT NULL — mas **valide-os também no `validateSave`** (que roda
> ANTES do beforeInsert), para devolver um alerta limpo em vez de gravar vazio:
> ```php
> if ($acao === 'I' && trim((string) $model->nome) === '') {
>     $retorno->setRespostaAlerta("Nome é obrigatório.");
>     return $retorno;
> }
> ```

## Validações e regras de negócio (origem: o usuário)

Sem `.dd`, não há fonte automática de validações. O `validateSave`/`validateDelete` partem
de um stub e recebem **apenas as regras que o usuário pedir explicitamente**, mais as
deriváveis do próprio schema:

- **UNIQUE** (do `SHOW CREATE TABLE`, além da PK) → validação de duplicidade no `validateSave`.
- **FK / integridade** → só se o usuário descrever a regra; não invente relacionamentos.
- **Impedir exclusão em uso** → só se o usuário indicar a tabela dependente.

Não deduza regras de negócio que não estejam no schema nem foram informadas. A PK é
auto-incremento e inerentemente única — **não** precisa de validação de duplicidade.

## Modo incremental — arquivos já existem (NUNCA sobrescrever)

**Antes de gerar qualquer coisa, verifique se os arquivos da tabela já existem** (Model,
DD, Service, Handler). Se existirem, o pedido NÃO é "gerar do zero" — é **incrementar**.
Regra absoluta: **nunca substitua, regrave ou reescreva o que já está lá.** Só adicione as
**colunas novas** que aparecem no banco e ainda não estão mapeadas no código.

Por que importa: esses arquivos costumam ter regras de negócio, validações e ajustes
manuais. Reescrever o arquivo apaga esse trabalho.

### Como detectar o modo

Verifique a existência de `api/src/service/dd/model/XxxModel.php`. Se existir, está em modo
incremental (os outros 4 arquivos também existem). A **fonte da verdade do que já está
mapeado** é a const `COLUNAS` do Model — não o banco.

### Passo a passo do incremento

1. **Schema atual**: introspeccione a tabela (mesma forma da seção "Insumos").
2. **Diff de colunas**: `colunas_novas = colunas_do_banco − COLUNAS_do_Model`. Se o
   conjunto for vazio, **não altere nada** — relate "nenhuma coluna nova; arquivos preservados".
3. **Só para cada coluna nova**, aplique cirurgicamente (Edit pontual, nunca Write do
   arquivo inteiro), **anexando ao final de cada lista** existente:
   - **Model** (`XxxModel.php`):
     - nova propriedade `public ?tipo $coluna = null;` (tipo conforme o banco);
     - acrescentar `'coluna'` à const `COLUNAS`;
     - incluir no array de `current_record()`;
      - adicionar à lista de colunas e aos binds do `insert()` (**bind direto**, sem `Charset`);
      - adicionar ao SET e aos binds do `update()` (**só se a coluna for editável** — não
        inclua a PK nem `created`);
      - `preencher()`: nova linha atribuindo `$row->coluna` (cast `(int)` se numérico).
   - **Service** (`ServiceXxx.php`):
     - no `beforeInsert`, se a coluna for NOT NULL, acrescentar a inicialização com `??=`
       (COLUMN_DEFAULT se houver, senão zero-value por tipo);
     - **não toque** em `validateSave`, `validateDelete` nem nos filtros do `list()` que já
       existem — só adicione filtro/validação nova se o usuário pedir.
   - **DD base, Handler, rota**: **não mexer** — não dependem das colunas.
4. **Preserve tudo o mais byte-a-byte**. Em dúvida se algo é "coluna nova" ou ajuste
   manual, **pergunte** antes de editar.
5. Ao final, **relate as colunas adicionadas** e em quais arquivos.

> Caso de borda: se só **alguns** dos 4 arquivos existirem, incremente os que existem e gere
> do zero **apenas** os que faltam — nunca sobrescreva um existente.

## Passo a passo (tabela nova)

> Se os arquivos já existirem, siga antes "Modo incremental" — tem prioridade.

1. Introspeccionar o schema real da tabela no banco. Identificar a PK (auto-incremento,
   nome `id` + nome da tabela), verificar se há `created`/`updated` e se há `fkconta`.
2. **Model** (`dd/model/XxxModel.php`): propriedades `?tipo` por coluna; const `COLUNAS`;
   `clear()`, `find(id)`, `buscar()`, `preencher()`, `fill()`, `current_record()`,
   `insert()`, `update()`, `delete()`. Espelhar CtsecaoModel na FORMA, **sem** `Charset`
   (bind direto), **sem** `findByCodigo`, chaveando tudo pela PK (`idxxx`).
   Se houver `fkconta`, incluir como coluna normal (bind direto).
3. **DD base** (`dd/XxxDD.php`): espelhar CtsecaoDD (find pela PK, validateSave stub, hooks
    before*, save upsert pela PK, insert, update com PK imutável, validateDelete, delete).
    O construtor recebe `(PDO $cursor, int $idConta = 0)`. Se a tabela **não** tiver
    `fkconta`, o `$idConta` default `0` mantém compatibilidade.
4. **Service** (`ServiceXxx.php`): `validateSave` (UNIQUEs do schema + regras que o usuário
    pedir), `validateDelete` (só se o usuário indicar dependência), `beforeInsert`
    (`created` + init NOT NULL a partir do banco), `beforeUpdate` (`updated`), `list()`
    (filtros conforme as colunas/índices; **sem** `Charset`).
    **Se a tabela tem `fkconta`:** seguir todas as regras da seção "Multitenancy: `fkconta`"
    (`beforeInsert` server-assign, `validateSave` verifica/força, `list()` filtra por
    `WHERE fkconta = :idconta`). O construtor sobrescreve `(PDO $cursor, int $idConta = 0)`
    e repassa ao pai.
5. **Handler** (`App/Handler/XxxHandler.php`): copiar CtsecaoHandler, trocar Service e o
    parâmetro de rota para `idxxx` (ex.: `idconta`). Dispatch lê de `$basico->parametros`.
    **Se a tabela tem `fkconta`:** extrair `$idConta = (int) ($basico->tokenData->idconta ?? 0)`
    e repassar ao construtor do Service.
6. **Rota** em `api/src/index.php`: `use App\Handler\XxxHandler;` + linha na seção de rotas
    protegidas, no padrão `/xxx[/{idxxx:[0-9]+}]` (ex.: `/conta[/{idconta:[0-9]+}]`).

## Snippets de referência (versão limpa: `id`, UTF-8, timestamps)

Model — leitura/gravação com bind direto, chaveando pela PK `idxxx`; PK fora do INSERT
(auto-increment); PK e `created` fora do SET do UPDATE (exemplo: tabela `conta`, PK `idconta`):

```php
private function buscar(string $coluna, int $valor): bool
{
    try {
        $this->clear();
        $sql  = "SELECT " . self::COLUNAS . " FROM conta WHERE $coluna = ?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->bindValue(1, $valor, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_OBJ);

        if (!$row) {
            $this->error = "Registro não encontrado";
            return false;
        }
        $this->preencher($row);   // sem Charset::rowToApp
        return true;
    } catch (PDOException $ex) {
        $this->error = $ex->getMessage();
        return false;
    }
}

public function find(int $idconta): bool
{
    return $this->buscar("idconta", $idconta);
}

public function insert(): bool
{
    try {
        // idconta é auto-incremento: fora da lista de colunas do INSERT.
        $sql  = "INSERT INTO conta (nome, ativo, created, updated) VALUES (?, ?, ?, ?)";
        $stmt = $this->conexao->prepare($sql);
        $stmt->bindValue(1, $this->nome);      // bind direto, sem Charset::toDb
        $stmt->bindValue(2, $this->ativo);
        $stmt->bindValue(3, $this->created);
        $stmt->bindValue(4, $this->updated);
        $stmt->execute();

        $this->lastInsertId = (int) $this->conexao->lastInsertId();
        $this->idconta = $this->lastInsertId;   // antes do log, p/ o registro sair completo
        (new Logger($this->conexao))->gravarLog('I', 'conta', $this->lastInsertId, [], $this->current_record());
    } catch (PDOException $ex) {
        $this->error = $ex->getMessage();
        return false;
    }
    return true;
}

public function update(?int $idconta = null): bool
{
    $idconta = $idconta ?? $this->idconta;
    try {
        $before = new ContaModel($this->conexao);
        $before->find($idconta);
        $dadosAntes = $before->current_record();

        // idconta (PK) e created (set-once) ficam FORA do SET; updated entra.
        $sql  = "UPDATE conta SET nome=?, ativo=?, updated=? WHERE idconta=?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->bindValue(1, $this->nome);
        $stmt->bindValue(2, $this->ativo);
        $stmt->bindValue(3, $this->updated);
        $stmt->bindValue(4, $idconta, PDO::PARAM_INT);
        $stmt->execute();

        $this->find($idconta);
        (new Logger($this->conexao))->gravarLog('U', 'conta', $idconta, $dadosAntes, $this->current_record());
    } catch (PDOException $ex) {
        $this->error = $ex->getMessage();
        return false;
    }
    return true;
}
```

DD — upsert e imutabilidade pela PK (exemplo: tabela `conta`, PK `idconta`):

```php
public function find(int $idconta): Retorno
{
    $retorno = new Retorno();
    try {
        if (!$idconta) throw new PDOException("Id não informado");
        $model = new ContaModel($this->cursor);
        if (!$model->find($idconta)) throw new PDOException($model->error);
        $retorno->setRespostaPositiva($model->current_record());
    } catch (PDOException $ex) {
        $retorno->setRespostaNegativa("Falha ao buscar o registro", $ex->getMessage());
    }
    return $retorno;
}

public function save(array $campos): Retorno
{
    // A PK no array de campos vem nomeada conforme a tabela: 'idconta', 'idusuario', etc.
    $idconta = (int) ($campos['idconta'] ?? 0);
    $model   = new ContaModel($this->cursor);

    if ($idconta > 0 && $model->find($idconta)) {
        return $this->update($idconta, $campos);
    }
    return $this->insert($campos);
}

public function update(int $idconta, array $campos): Retorno
{
    $retorno = new Retorno();
    try {
        if (!$idconta) throw new PDOException("Id não informado");
        $model = new ContaModel($this->cursor);
        if (!$model->find($idconta)) throw new PDOException($model->error);

        $idcontaOriginal = $model->idconta;   // PK é imutável
        $model->fill($campos);
        $model->idconta = $idcontaOriginal;

        $retornoValidate = $this->validateSave($model, 'U');
        if (!$retornoValidate->success) return $retornoValidate;

        $this->beforeUpdate($model);
        if (!$model->update($idcontaOriginal)) throw new PDOException($model->error);

        $retorno->setRespostaPositiva($model->current_record());
    } catch (PDOException $ex) {
        $retorno->setRespostaNegativa("Falha ao atualizar o registro", $ex->getMessage());
    }
    return $retorno;
}
```

Handler — dispatch pela PK `idxxx`, repassando `$idConta` se a tabela tiver `fkconta`:

```php
$idConta = (int) ($basico->tokenData->idconta ?? 0);
$service  = new ServiceConta($basico->conexao->cursor, $idConta);
$resposta = match ($basico->service) {
    'find'   => $service->find((int) ($basico->parametros['idconta'] ?? 0)),
    'list'   => $service->list($basico->parametros),
    'save'   => $service->save($basico->parametros['campos'] ?? []),
    'insert' => $service->insert($basico->parametros['campos'] ?? []),
    'update' => $service->update(
                    (int) ($basico->parametros['idconta'] ?? $basico->parametros['campos']['idconta'] ?? 0),
                    $basico->parametros['campos'] ?? []
                ),
    'delete' => $service->delete((int) ($basico->parametros['idconta'] ?? 0)),
    default  => $this->serviceNotFound(),
};
```

Rota — o Handler precisa injetar `{idxxx}` em `$_GET` (como o CtsecaoHandler faz com `codigo`):

```php
// no topo do Handler __invoke (exemplo: tabela conta → PK idconta):
if (!empty($args['idconta']) && empty($_GET['idconta'])) {
    $_GET['idconta'] = $args['idconta'];
}

// em index.php:
$app->map($verbos, '/conta[/{idconta:[0-9]+}]', ContaHandler::class);
```

Service — `list()` sem conversão de charset, com filtro obrigatório de `fkconta` se existir:

```php
$stmt->execute();
$resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);   // sem Charset::rowsToApp

// Se a tabela tiver fkconta, o WHERE base já inclui o filtro obrigatório:
//   $sql = "SELECT ... FROM xxx WHERE xxx.fkconta = :idconta";
//   $bindings[':idconta'] = [$this->idConta, PDO::PARAM_INT];

// filtro de texto: bind direto, sem Charset::toDb
if (!empty($parametros['nome'])) {
    $sql .= " AND xxx.nome" . $filtros->sql('nome', $parametros['nome']);
    $bindings[':nome'] = [$filtros->parametro($parametros['nome']), PDO::PARAM_STR];
}
```

## Checklist final

- [ ] **Arquivos já existiam?** Então foi modo incremental: nada sobrescrito, só colunas
      novas adicionadas (Model + `beforeInsert`); DD/Handler/rota intocados; colunas reportadas.
      (Se não existiam, segue o checklist completo abaixo.)
- [ ] Colunas do Model batem 1:1 com o schema do banco (nome, tipo, ordem no INSERT).
- [ ] PK auto-incremento (`id` + nome da tabela) identificada corretamente: fora do INSERT,
      imutável no UPDATE (só no `WHERE`), e é a chave usada por find/save/update/delete e
      pela rota.
- [ ] `created` (se existir): preenchida no `beforeInsert`, **fora** do SET do UPDATE.
      `updated` (se existir): preenchida no `beforeUpdate` e no SET do UPDATE.
- [ ] TODAS as colunas NOT NULL (menos a PK) inicializadas no `beforeInsert`: `COLUMN_DEFAULT`
      do banco se houver, senão zero-value por tipo (`''`/`0`/`'0000-00-00'`). Nullable sem
      default fica de fora.
- [ ] Se o insert recusar `'0000-00-00'`, o `sql_mode` precisa permitir zero-date
      (sem `NO_ZERO_DATE`/`NO_ZERO_IN_DATE`, ou com `ALLOW_INVALID_DATES`).
- [ ] **NENHUMA** menção a `Charset::*`, `.dd`, VDF, DataFlex, CP850, `recnum` ou `codigo`
      no código gerado. Banco é UTF-8, bind direto.
- [ ] Só entraram no `validateSave`/`validateDelete` as regras derivadas do schema (UNIQUE,
      exceto a PK) ou pedidas pelo usuário — nada inventado.
- [ ] **Se a tabela tem `fkconta`:** Handler extrai `$idConta` do token e passa ao Service;
      construtor do DD/Service recebe `(PDO $cursor, int $idConta = 0)`; `beforeInsert` faz
      `$model->fkconta = $this->idConta`; `validateSave` verifica `fkconta` no update e força
      `$model->fkconta = $this->idConta`; `list()` filtra por `WHERE fkconta = :idconta`.
      (Se a tabela **não** tem `fkconta`, construtor antigo com só `$cursor` ainda funciona
      via default `$idConta = 0`.)
- [ ] Rota registrada no `index.php` e o `{idxxx}` injetado em `$_GET` no Handler
      (ex.: `$args['idconta']` → `$_GET['idconta']`).
- [ ] Não esquecer: o host roda PHP 7.4 (lint do IDE acusa falso positivo em `match`/
      property promotion); o código é PHP 8.5 (container). Ignorar esses falsos positivos.
