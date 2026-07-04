---
name: gerar-tabela-mysql
description: Gera a camada PHP CRUD completa (Model + DD + Service + Handler + rota) de uma tabela que já existe no MySQL/MariaDB, espelhando a ESTRUTURA da tabela CTSECAO, mas lendo o schema direto do banco por introspecção — sem VDF, sem arquivo .dd, sem conversão de charset. Use quando o usuário pedir para criar/gerar a API de uma tabela comum do banco (ex.: "gera a tabela X lendo do MySQL", "cria o CRUD de X a partir do banco"). Se os arquivos da tabela já existirem, NÃO sobrescreve nada — apenas incrementa as colunas novas encontradas no banco (modo incremental).
---

# Gerar tabela (schema do MySQL/MariaDB → PHP)

Gera a camada PHP CRUD de uma tabela que **já existe no banco**, lendo tudo por
**introspecção do MySQL/MariaDB** — não há arquivo `.dd`, não há VDF, não há
conversão de charset. Cada tabela tem **4 arquivos PHP + 1 rota**. A tabela
**CTSECAO é o exemplo canônico da _estrutura_** (layout dos arquivos, nomes dos
métodos, fluxo do CRUD) — leia os arquivos dela como referência de forma, mas
**ignore o que for específico do VDF**: as chamadas `Charset::*` e os comentários
sobre `.dd`/DataFlex/CP850 **não entram** no código gerado por esta skill (as
versões limpas estão embutidas mais abaixo, na seção "Snippets de referência").

## Arquivos de referência (estrutura viva — copiar a FORMA, não o charset)

- `api/src/service/dd/model/CtsecaoModel.php` — Model
- `api/src/service/dd/CtsecaoDD.php` — base DD (CRUD genérico)
- `api/src/service/ServiceCtsecao.php` — regras de negócio (validações, defaults, list)
- `api/src/App/Handler/CtsecaoHandler.php` — Handler (dispatch por `service`)
- `api/src/index.php` — registro da rota

O que você produzir deve ser estruturalmente idêntico a esses arquivos, trocando o
que for específico da tabela nova **e removendo** toda menção a `Charset::*`,
`.dd`, VDF, DataFlex e CP850.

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

## Como identificar as chaves a partir do schema

O padrão do projeto (CTSECAO) usa duas chaves. Detecte-as no schema, não presuma:

- **recnum** = PK surrogate. Identifique pela coluna com `EXTRA` contendo
  `auto_increment` e `COLUMN_KEY = 'PRI'` (normalmente chamada `recnum`).
  Auto-incremento, **nunca** enviada pelo front, **nunca** entra no SET do UPDATE, imutável.
- **codigo** = chave de negócio (UNIQUE), usada pelo front e pelos relacionamentos.
  Identifique pela coluna UNIQUE de negócio (normalmente chamada `codigo`). Imutável no
  update. No insert, se vier 0, gera `MAX(codigo)+1` no `beforeInsert`.
- API pública busca **por codigo** (`findByCodigo`), não por recnum.

> **Se a tabela não tiver esse par (surrogate PK + chave de negócio única)**, o padrão
> não encaixa direto — o `save` (upsert por codigo), o `find`/`update`/`delete` por
> codigo e a imutabilidade do recnum dependem dele. Nesse caso, **pare e pergunte ao
> usuário** como mapear as chaves antes de gerar, em vez de improvisar.

## Convenções fixas do projeto

- Chamada unificada: front manda **POST com corpo JSON** `{ "service": "...", "campos": {...} }`.
  O Handler lê tudo de `$basico->parametros` (rota + query + corpo já vêm unificados
  pelo `Basico::iniciar()`).
- Toda gravação (`insert`/`update`/`delete`) registra auditoria via `Logger` (já está no
  Model). O Model sempre passa os registros **inteiros**; o `Logger` decide o que persistir
  por ação: insert → `gravarLog('I', tabela, id, [], current_record())`; update →
  `gravarLog('U', tabela, id, $dadosAntes, current_record())` (grava só os campos que
  mudaram); delete → `gravarLog('D', tabela, id, $dadosAntes)`. No insert, setar
  `$this->recnum = $this->lastInsertId` ANTES do log, para o registro sair completo.

## Charset / conexão — SEM conversão (leia a ressalva)

Esta skill **não** faz conversão de charset — não usa o helper `Charset` nem chama
`toApp`/`toDb`/`rowToApp`/`rowsToApp`. Texto é lido e gravado direto (bind cru no Model,
resultado cru no `list()`). Isso é intencional: é uma tabela comum do banco, não uma
tabela herdada do VDF em CP850.

> **Ressalva importante (não é VDF, é infraestrutura):** a conexão compartilhada em
> `service/db/Conexao.php` usa `SET NAMES latin1` (pass-through de bytes crus). Para o
> texto UTF-8 fazer round-trip byte-a-byte sem corromper acentos, as **colunas de texto
> da tabela nova devem ser `latin1`** (armazenamento byte-transparente). Se a tabela usar
> `utf8mb4`, o `SET NAMES latin1` transcodifica e corrompe multibyte — nesse caso, alinhe
> a conexão/tabela antes de usar a API. Não invente conversão por tabela: ou a coluna é
> byte-transparente com a conexão, ou o charset é resolvido na infraestrutura.

## Defaults e colunas NOT NULL (origem: o próprio banco)

O `clear()` zera tudo para `null`. Se a tabela tiver colunas `NOT NULL` e o front não
enviar valor, o INSERT estoura em strict mode — porque o INSERT **lista as colunas
explicitamente**, então um `null` do PHP sobrepõe o `DEFAULT` do banco. Por isso o
`beforeInsert` inicializa, com `??=`, **toda coluna NOT NULL** (menos `recnum`), na
seguinte ordem de origem do valor:

1. **`COLUMN_DEFAULT` do banco**, se a coluna tiver default (ex.: `'S'`, `'N'`, `0`).
2. Senão, **zero-value pelo tipo** (`DATA_TYPE`):
   - string (CHAR/VARCHAR/TEXT/...) → `''`
   - inteiro/numérico (INT/DECIMAL/FLOAT/DOUBLE/...) → `0`
   - `DATE` → `'0000-00-00'`; `DATETIME`/`TIMESTAMP` → `'0000-00-00 00:00:00'`

Colunas **NULLABLE** (IS_NULLABLE = 'YES') **sem** default podem permanecer `null` —
não precisam de linha no `beforeInsert` (mas se tiverem `COLUMN_DEFAULT`, aplique-o com
`??=` para respeitar a intenção do schema).

Sempre com `??=` (preenche só se veio nulo/omitido; valor do front prevalece).

```php
protected function beforeInsert(XxxModel $model): void
{
    // codigo sequencial: se não informado (0), gera MAX(codigo)+1.
    if ((int) $model->codigo === 0) {
        $stmt = $this->cursor->query("SELECT COALESCE(MAX(codigo), 0) + 1 AS proximo FROM xxx");
        $model->codigo = (int) $stmt->fetchColumn();
    }

    // Uma linha por coluna NOT NULL (menos recnum): DEFAULT do banco se houver,
    // senão zero-value do tipo. Colunas nullable sem default ficam de fora.
    $model->nome  ??= '';    // varchar NOT NULL, sem default -> zero-value
    $model->ativo ??= 'S';   // varchar NOT NULL DEFAULT 'S'  -> COLUMN_DEFAULT
    $model->ordem ??= 0;     // int NOT NULL, sem default     -> zero-value
    // ...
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

Sem `.dd`, não há uma fonte automática de validações. O `validateSave`/`validateDelete`
partem de um stub e recebem **apenas as regras que o usuário pedir explicitamente**,
mais as que são deriváveis do próprio schema:

- **UNIQUE** (do `SHOW CREATE TABLE`) → validação de duplicidade no `validateSave`
  (ex.: `codigo` único, como no CTSECAO).
- **FK / integridade** → só se o usuário descrever a regra; não invente relacionamentos.
- **Impedir exclusão em uso** → só se o usuário indicar a tabela dependente.

Não deduza regras de negócio que não estejam no schema nem foram informadas.

## Modo incremental — arquivos já existem (NUNCA sobrescrever)

**Antes de gerar qualquer coisa, verifique se os arquivos da tabela já existem** (Model,
DD, Service, Handler). Se existirem, o pedido NÃO é "gerar do zero" — é **incrementar**.
Regra absoluta: **nunca substitua, regrave ou reescreva o que já está lá.** Só adicione
as **colunas novas** que aparecem no banco e ainda não estão mapeadas no código.

Por que importa: esses arquivos costumam ter regras de negócio, validações e ajustes
manuais. Reescrever o arquivo apaga esse trabalho.

### Como detectar o modo

Verifique a existência de `api/src/service/dd/model/XxxModel.php`. Se existir, está em
modo incremental (os outros 4 arquivos também existem). A **fonte da verdade do que já
está mapeado** é a const `COLUNAS` do Model — não o banco.

### Passo a passo do incremento

1. **Schema atual**: introspeccione a tabela (mesma forma da seção "Insumos").
2. **Diff de colunas**: `colunas_novas = colunas_do_banco − COLUNAS_do_Model`. Se o
   conjunto for vazio, **não altere nada** — relate "nenhuma coluna nova; arquivos
   preservados".
3. **Só para cada coluna nova**, aplique cirurgicamente (Edit pontual, nunca Write do
   arquivo inteiro), **anexando ao final de cada lista** existente (o INSERT nomeia as
   colunas explicitamente, então a ordem física não importa para a correção):
   - **Model** (`XxxModel.php`):
     - nova propriedade `public ?tipo $coluna = null;` (tipo conforme o banco);
     - acrescentar `'coluna'` à const `COLUNAS`;
     - incluir no array de `current_record()`;
     - adicionar à lista de colunas e aos binds do `insert()` (**bind direto**, sem
       `Charset`);
     - adicionar ao SET e aos binds do `update()` (**só se a coluna for editável** — não
       inclua se for um campo de controle imutável);
     - `preencher()`: nova linha atribuindo `$row->coluna` (cast `(int)` se numérico).
   - **Service** (`ServiceXxx.php`):
     - no `beforeInsert`, se a coluna for NOT NULL, acrescentar a inicialização com `??=`
       (COLUMN_DEFAULT se houver, senão zero-value por tipo);
     - **não toque** em `validateSave`, `validateDelete` nem nos filtros do `list()` que
       já existem — só adicione filtro/validação nova se o usuário pedir.
   - **DD base, Handler, rota**: **não mexer** — não dependem das colunas.
4. **Preserve tudo o mais byte-a-byte**. Em dúvida se algo é "coluna nova" ou ajuste
   manual, **pergunte** antes de editar.
5. Ao final, **relate as colunas adicionadas** e em quais arquivos.

> Caso de borda: se só **alguns** dos 4 arquivos existirem, incremente os que existem e
> gere do zero **apenas** os que faltam — nunca sobrescreva um existente.

## Passo a passo (tabela nova)

> Se os arquivos já existirem, siga antes "Modo incremental" — tem prioridade.

1. Introspeccionar o schema real da tabela no banco. Identificar `recnum` (PK
   auto-incremento) e `codigo` (UNIQUE de negócio).
2. **Model** (`dd/model/XxxModel.php`): propriedades `?tipo` por coluna; const `COLUNAS`;
   `clear()`, `find(recnum)`, `findByCodigo(codigo)`, `buscar()`, `preencher()`, `fill()`,
   `current_record()`, `insert()`, `update()`, `delete()`. Espelhar CtsecaoModel na FORMA,
   **sem** `Charset` (bind direto na leitura e na gravação).
3. **DD base** (`dd/XxxDD.php`): espelhar CtsecaoDD (find, validateSave stub, hooks
   before*, save upsert por codigo, insert, update, validateDelete, delete). Em geral
   muda só o nome da classe/Model/tabela.
4. **Service** (`ServiceXxx.php`): `validateSave` (UNIQUE do schema + regras que o usuário
   pedir), `validateDelete` (só se o usuário indicar dependência), `beforeInsert`
   (codigo sequencial + init NOT NULL a partir do banco), `list()` (filtros conforme as
   colunas/índices; **sem** `Charset`).
5. **Handler** (`App/Handler/XxxHandler.php`): copiar CtsecaoHandler, trocar Service e o
   nome do parâmetro de rota (`codigo`/`id`). Dispatch lê de `$basico->parametros`.
6. **Rota** em `api/src/index.php`: `use App\Handler\XxxHandler;` + linha na seção de rotas
   protegidas, no padrão `/xxx[/{codigo:[0-9]+}]`.

## Snippets de referência (versão limpa, SEM charset)

Model — leitura e gravação com bind direto (compare com CtsecaoModel, que embrulha em
`Charset::*` por causa do VDF; aqui **não** embrulha):

```php
private function buscar(string $coluna, int $valor): bool
{
    try {
        $this->clear();
        $sql  = "SELECT " . self::COLUNAS . " FROM xxx WHERE $coluna = ?";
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

public function insert(): bool
{
    try {
        $sql  = "INSERT INTO xxx (codigo, nome, ativo, ordem) VALUES (?, ?, ?, ?)";
        $stmt = $this->conexao->prepare($sql);
        $stmt->bindValue(1, $this->codigo);
        $stmt->bindValue(2, $this->nome);    // bind direto, sem Charset::toDb
        $stmt->bindValue(3, $this->ativo);
        $stmt->bindValue(4, $this->ordem);
        $stmt->execute();

        $this->lastInsertId = (int) $this->conexao->lastInsertId();
        $this->recnum = $this->lastInsertId;   // antes do log, p/ o registro sair completo
        (new Logger($this->conexao))->gravarLog('I', 'xxx', $this->lastInsertId, [], $this->current_record());
    } catch (PDOException $ex) {
        $this->error = $ex->getMessage();
        return false;
    }
    return true;
}
```

Service — `list()` sem conversão de charset:

```php
$stmt->execute();
$resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);   // sem Charset::rowsToApp

// filtro de texto: bind direto, sem Charset::toDb
if (!empty($parametros['nome'])) {
    $sql .= " AND xxx.nome" . $filtros->sql('nome', $parametros['nome']);
    $bindings[':nome'] = [$filtros->parametro($parametros['nome']), PDO::PARAM_STR];
}
```

O restante da forma (assinaturas, `save` upsert por codigo, imutabilidade de
`codigo`/`recnum` no update, `match` do Handler, rota) é **idêntico** ao CTSECAO.

## Checklist final

- [ ] **Arquivos já existiam?** Então foi modo incremental: nada sobrescrito, só colunas
      novas adicionadas (Model + `beforeInsert`); DD/Handler/rota intocados; colunas
      reportadas. (Se não existiam, segue o checklist completo abaixo.)
- [ ] Colunas do Model batem 1:1 com o schema do banco (nome, tipo, ordem no INSERT).
- [ ] `recnum` (PK auto-incremento) e `codigo` (UNIQUE de negócio) identificados corretamente.
- [ ] TODAS as colunas NOT NULL (menos `recnum`) inicializadas no `beforeInsert`:
      `COLUMN_DEFAULT` do banco se houver, senão zero-value por tipo (`''`/`0`/`'0000-00-00'`).
      Colunas nullable sem default ficam de fora.
- [ ] Se o insert recusar `'0000-00-00'`, o `sql_mode` precisa permitir zero-date
      (sem `NO_ZERO_DATE`/`NO_ZERO_IN_DATE`, ou com `ALLOW_INVALID_DATES`).
- [ ] `codigo` e `recnum` preservados no update (imutáveis).
- [ ] **NENHUMA** menção a `Charset::*`, `.dd`, VDF, DataFlex ou CP850 no código gerado.
- [ ] Colunas de texto da tabela são `latin1` (ver ressalva de conexão) — ou o charset foi
      alinhado na infraestrutura.
- [ ] Só entraram no `validateSave`/`validateDelete` as regras derivadas do schema (UNIQUE)
      ou pedidas pelo usuário — nada inventado.
- [ ] Rota registrada no `index.php`.
- [ ] Não esquecer: o host roda PHP 7.4 (lint do IDE acusa falso positivo em `match`/
      property promotion); o código é PHP 8.5 (container). Ignorar esses falsos positivos.
