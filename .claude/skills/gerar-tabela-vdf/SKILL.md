---
name: gerar-tabela-vdf
description: Gera a camada PHP CRUD completa (Model + DD + Service + Handler + rota) de uma tabela que já existe no banco, espelhando o padrão da tabela CTSECAO e traduzindo as regras do DataDictionary (.dd) do VDF. Use quando o usuário pedir para criar, migrar ou gerar a API de uma nova tabela do projeto (ex.: "gera a tabela X", "cria o CRUD de X", "migra a X do VDF"). Se os arquivos da tabela já existirem, NÃO sobrescreve nada — apenas incrementa as colunas novas encontradas no banco (modo incremental).
---

# Gerar tabela (padrão VDF → PHP)

Esta API é uma migração de DataDictionaries do Visual DataFlex para PHP 8.5. Cada
tabela tem 4 arquivos PHP + 1 rota. **A tabela CTSECAO é o exemplo canônico** —
sempre leia os arquivos dela como template em vez de inventar do zero.

## Arquivos de referência (template vivo)

Leia estes antes de gerar. O que você produzir deve ser estruturalmente idêntico,
trocando só o que for específico da tabela nova:

- `api/src/service/dd/model/CtsecaoModel.php` — Model
- `api/src/service/dd/CtsecaoDD.php` — base DD (CRUD genérico)
- `api/src/service/ServiceCtsecao.php` — regras de negócio (validações, defaults, list)
- `api/src/App/Handler/CtsecaoHandler.php` — Handler (dispatch por `service`)
- `api/src/index.php` — registro da rota

## Insumos necessários

1. **Nome da tabela** — informado pelo usuário.
2. **Caminho do arquivo `.dd` do VDF** — informado pelo usuário a cada tabela. A pasta
   muda de máquina para máquina (ex.: `C:\Projetos\VDF182\...\DDSrc\<tabela>.dd`), então
   **NÃO hardcode** esse caminho: leia o arquivo no caminho que o usuário informar.
3. **Schema real da tabela** (colunas, tipos, NULL/NOT NULL, PK, UNIQUE) — sempre obtido
   por introspecção do banco, usando as credenciais do `.env` na raiz do projeto:
   - `DB_HOST`, `DB_PORT`, `DB_DATABASE` (nome do schema/banco), `DB_USERNAME`, `DB_PASSWORD`.
   - Rode `SHOW CREATE TABLE <DB_DATABASE>.<tabela>` ou consulte
     `information_schema.COLUMNS WHERE TABLE_SCHEMA = '<DB_DATABASE>' AND TABLE_NAME = '<tabela>'`
     (essa última também dá `DATA_TYPE` e `IS_NULLABLE`, úteis para os defaults por tipo).
   - Se não conseguir conectar ao banco a partir do ambiente, peça ao usuário para colar
     o `SHOW CREATE TABLE`. Nunca adivinhe colunas — o Model bate 1:1 com o banco.

## Convenções fixas do projeto

- **recnum** = PK surrogate / controle interno do VDF. Auto-incremento, **nunca**
  enviado pelo front, **nunca** entra no SET do UPDATE, é imutável.
- **codigo** = chave de negócio (UNIQUE), usada pelo front e pelos relacionamentos.
  Imutável no update. No insert, se vier 0, gera `MAX(codigo)+1` no `beforeInsert`.
- API pública busca **por codigo** (`findByCodigo`), não por recnum.
- Chamada unificada: front manda **POST com corpo JSON** `{ "service": "...", "campos": {...} }`.
  O Handler lê tudo de `$basico->parametros` (rota + query + corpo já vêm unificados
  pelo `Basico::iniciar()`).
- Toda gravação (`insert`/`update`/`delete`) registra auditoria via `Logger` (já está no
  Model). O Model sempre passa os registros **inteiros**; o `Logger` decide o que persistir
  por ação: insert → `gravarLog('I', tabela, id, [], current_record())`; update →
  `gravarLog('U', tabela, id, $dadosAntes, current_record())` (o `Logger` grava só os
  campos que mudaram); delete → `gravarLog('D', tabela, id, $dadosAntes)`. No insert,
  setar `$this->recnum = $this->lastInsertId` ANTES do log, para o registro sair completo.

## Charset / codepage (CP850) — OBRIGATÓRIO em toda tabela

O banco vem do Visual DataFlex: as colunas estão **declaradas `latin1`**, mas o desktop
VDF grava o texto em **CP850** (codepage OEM do DOS). Ex.: "Ç" = byte `0x80` em CP850, mas
`0xC7` em CP1252/"latin1". O desktop continua lendo/gravando essas tabelas, então a API
**precisa falar CP850 byte-a-byte** — senão um corrompe o acento do outro.

A infraestrutura já resolve isso; ao gerar uma tabela, **espelhe os mesmos pontos do CTSECAO**:

- **Conexão** (`service/db/Conexao.php`, já feito): usa `SET NAMES latin1` (pass-through dos
  bytes crus, sem o MySQL transcodificar). **Nunca** trocar por utf8mb4.
- **Helper** `App\Service\Classes\Charset` (já existe) faz a tradução no PHP:
  `toApp()` = CP850→UTF-8 (leitura), `toDb()` = UTF-8→CP850 (gravação),
  `rowToApp()`/`rowsToApp()` convertem todos os campos texto de uma linha/lista.
- **No Model** (`XxxModel.php`):
  - `use App\Service\Classes\Charset;`
  - `buscar()`: popular o model com `$this->preencher(Charset::rowToApp($row));`.
  - `insert()`/`update()`: envolver **cada bind de campo texto** com `Charset::toDb(...)`
    (`CHAR`/`VARCHAR`/`TEXT`). Binds numéricos passam direto.
- **No Service** (`ServiceXxx.php`, método `list()`):
  - `use App\Service\Classes\Charset;`
  - após o `fetchAll`: `$resultado = Charset::rowsToApp($resultado);`
  - filtros de texto (LIKE): converter o termo com `Charset::toDb(...)` no valor do bind,
    para casar com os bytes da coluna.
- **Logger**: não mexer. `json_encode` escapa não-ASCII como `\uXXXX` (saída ASCII), então
  a trilha de auditoria é charset-agnóstica.

## Mapeamento `.dd` → PHP

| No `.dd` (VDF) | Vai para (PHP) |
|---|---|
| `Procedure Field_Defaults` (`Set Field_Changed_Value Field X To "v"`) | `beforeInsert()` do Service, com `$model->x ??= 'v';` |
| `Procedure Construct_Object` — checkbox values `"S"`/`"N"`, campos obrigatórios | `validateSave()` (obrigatórios) e tipos no Model |
| `validate_delete` do desktop | `validateDelete()` do Service |
| "Procedure Creating" / sequencial do código | geração de `codigo = MAX(codigo)+1` no `beforeInsert()` |
| Validações de integridade (FK, conta contábil, etc.) | `validateSave()` |

### Regra crítica: beforeInsert inicializa TODAS as colunas

No DataFlex um registro novo nasce com numérico = `0` e texto = `""`. No PHP o `clear()`
zera tudo para `null`, e como as tabelas vêm do VDF com (quase) todas as colunas NOT NULL,
qualquer campo nulo faz o insert estourar em strict mode. Por isso o `beforeInsert`
**inicializa TODAS as colunas da tabela** (menos `recnum`, que é auto-incremento):

- Coluna que o `.dd` define em `Field_Defaults` → usa o valor específico dele.
- Qualquer outra coluna → **zero-value pelo tipo da coluna no banco**:
  - string (CHAR/VARCHAR/TEXT/...) → `''`
  - inteiro/numérico (INT/DECIMAL/FLOAT/DOUBLE/...) → `0`
  - data `DATE` → `'0000-00-00'`   (e `DATETIME`/`TIMESTAMP` → `'0000-00-00 00:00:00'`)

Sempre com `??=` (preenche só se veio nulo/omitido; valor do front prevalece).

Ordem: **primeiro os padrões por tipo, depois os Field_Defaults do `.dd`**. Os campos
com default no `.dd` ficam **fora** do bloco de zero-value de propósito — como o `??=`
só atua em nulo, listá-los nos dois lugares fixaria o `''`/`0` e o default do `.dd`
viraria no-op.

```php
protected function beforeInsert(XxxModel $model): void
{
    // codigo sequencial (Procedure Creating do VDF)
    if ((int) $model->codigo === 0) {
        $stmt = $this->cursor->query("SELECT COALESCE(MAX(codigo),0)+1 AS proximo FROM xxx");
        $model->codigo = (int) $stmt->fetchColumn();
    }

    // 1) padrões por tipo (zero-value) das colunas SEM default específico no .dd:
    $model->nome            ??= '';
    $model->servicos        ??= '';
    $model->credito         ??= 0;
    $model->recnum_superior ??= 0;
    $model->data_cadastro   ??= '0000-00-00';
    // ...uma linha por coluna restante da tabela

    // 2) Field_Defaults do .dd (valores específicos):
    $model->ativo        ??= 'S';
    $model->aplic_direta ??= 'S';
    // ...demais campos listados no Field_Defaults
}
```

> Campos genuinamente obrigatórios do usuário (ex.: `nome`) recebem `''` aqui só como
> rede de segurança do NOT NULL — mas **valide-os também no `validateSave`** (que roda
> ANTES do beforeInsert), para devolver um alerta limpo em vez de gravar vazio silenciosamente:
> ```php
> if ($acao === 'I' && trim((string) $model->nome) === '') {
>     $retorno->setRespostaAlerta("Nome é obrigatório.");
>     return $retorno;
> }
> ```

## Modo incremental — arquivos já existem (NUNCA sobrescrever)

**Antes de gerar qualquer coisa, verifique se os arquivos da tabela já existem** (Model,
DD, Service, Handler). Se existirem, o pedido NÃO é "gerar do zero" — é **incrementar**.
Nesse modo a regra é absoluta: **nunca substitua, regrave ou reescreva o que já está lá.**
Só adicione as **colunas novas** que aparecem no banco e ainda não estão mapeadas no código.

Por que isso importa: esses arquivos costumam ter regras de negócio, validações e ajustes
manuais que foram além do que o `.dd` descreve. Reescrever o arquivo apaga esse trabalho.

### Como detectar o modo

Verifique a existência de `api/src/service/dd/model/XxxModel.php`. Se ele existir, está
em modo incremental (os outros 4 arquivos também existem). A **fonte da verdade do que já
está mapeado** é a const `COLUNAS` do Model — não o banco, não o `.dd`.

### Passo a passo do incremento

1. **Schema atual**: introspeccione a tabela no banco (mesma forma da seção "Insumos").
2. **Diff de colunas**: `colunas_novas = colunas_do_banco − COLUNAS_do_Model`. Se o conjunto
   for vazio, **não altere nada** — relate "nenhuma coluna nova; arquivos preservados".
3. **Só para cada coluna nova**, aplique cirurgicamente (Edit pontual, nunca Write do arquivo
   inteiro), **anexando ao final de cada lista** existente para minimizar o diff (o INSERT
   nomeia as colunas explicitamente, então a ordem física não importa para a correção):
   - **Model** (`XxxModel.php`):
     - nova propriedade `public ?tipo $coluna = null;` (tipo conforme o banco);
     - acrescentar `'coluna'` à const `COLUNAS`;
     - incluir no array de `current_record()`;
     - adicionar à lista de colunas e aos binds do `insert()` (envolver em `Charset::toDb(...)`
       se for texto — CHAR/VARCHAR/TEXT; ver seção "Charset / codepage");
     - adicionar ao SET e aos binds do `update()` (mesma regra de `Charset::toDb` para texto;
       e **só se a coluna for editável** — não inclua se for um campo de controle imutável);
     - `buscar()`/`preencher()`/`fill()` em geral percorrem `COLUNAS` automaticamente; confirme.
   - **Service** (`ServiceXxx.php`):
     - no `beforeInsert`, acrescentar a inicialização da coluna nova com `??=`: valor do
       `Field_Defaults` do `.dd` se houver, senão zero-value por tipo (`''`/`0`/`'0000-00-00'`);
     - **não toque** em `validateSave`, `validateDelete` nem nos filtros do `list()` que já
       existem — só adicione filtro/validação nova se o usuário pedir explicitamente.
   - **DD base, Handler, rota**: **não mexer** — não dependem das colunas.
4. **Preserve tudo o mais byte-a-byte**: regras de negócio, comentários, validações manuais,
   formatação. Se em dúvida se algo é "coluna nova" ou ajuste manual, **pergunte** antes de editar.
5. Ao final, **relate as colunas adicionadas** e em quais arquivos, para o usuário revisar o diff.

> Caso de borda: se só **alguns** dos 4 arquivos existirem (geração interrompida no passado),
> incremente os que existem e gere do zero **apenas** os que faltam — nunca sobrescreva um existente.

## Passo a passo

> Este fluxo é para tabela **nova** (arquivos não existem). Se os arquivos já existirem, siga
> antes a seção "Modo incremental" acima — ela tem prioridade.

1. Ler o `.dd` da tabela e o schema real do banco.
2. **Model** (`dd/model/XxxModel.php`): propriedades `?tipo` por coluna; const `COLUNAS`;
   `clear()`, `find(recnum)`, `findByCodigo(codigo)`, `buscar()`, `preencher()`, `fill()`,
   `current_record()`, `insert()`, `update()`, `delete()`. Espelhar CtsecaoModel —
   incluindo a conversão de charset: `Charset::rowToApp($row)` na leitura e `Charset::toDb(...)`
   nos binds de campo texto (ver seção "Charset / codepage").
3. **DD base** (`dd/XxxDD.php`): espelhar CtsecaoDD (find, validateSave stub, hooks
   before*, save upsert por codigo, insert, update, validateDelete, delete). Em geral
   muda só o nome da classe/Model/tabela.
4. **Service** (`ServiceXxx.php`): `validateSave` (obrigatórios + integridade do .dd),
   `validateDelete` (do validate_delete), `beforeInsert` (Field_Defaults + init NOT NULL),
   `list()` (filtros conforme os campos/índices da tabela; `Charset::rowsToApp` no resultado
   e `Charset::toDb` nos filtros de texto).
5. **Handler** (`App/Handler/XxxHandler.php`): copiar CtsecaoHandler, trocar Service e
   o nome do parâmetro de rota (`codigo`/`id`). Dispatch lê de `$basico->parametros`.
6. **Rota** em `api/src/index.php`: `use App\Handler\XxxHandler;` + linha na seção de
   rotas protegidas, no padrão `/xxx[/{codigo:[0-9]+}]`.

## Checklist final

- [ ] **Arquivos já existiam?** Então foi modo incremental: nada sobrescrito, só colunas
      novas adicionadas (Model + `beforeInsert`); DD/Handler/rota intocados; colunas
      reportadas ao usuário. (Se não existiam, segue o checklist completo abaixo.)
- [ ] Colunas do Model batem 1:1 com `SHOW CREATE TABLE` (nome, tipo, ordem no INSERT).
- [ ] TODAS as colunas (menos `recnum`) inicializadas no `beforeInsert`: Field_Defaults
      do `.dd` + zero-value por tipo (`''` string, `0` número, `'0000-00-00'` data).
- [ ] Se o insert recusar `'0000-00-00'`, o `sql_mode` do MySQL precisa permitir zero-date
      (sem `NO_ZERO_DATE`/`NO_ZERO_IN_DATE`, ou com `ALLOW_INVALID_DATES`).
- [ ] `codigo` e `recnum` preservados no update (imutáveis).
- [ ] Defaults do `Field_Defaults` do `.dd` aplicados com `??=`.
- [ ] Validações do `Construct_Object`/`validate_delete` traduzidas.
- [ ] **Charset**: `Charset::rowToApp` na leitura do Model; `Charset::toDb` em todo bind de
      campo texto (insert/update); `Charset::rowsToApp` no `list()` + `Charset::toDb` nos
      filtros de texto. (Banco é CP850, não latin1 — ver seção "Charset / codepage".)
- [ ] Rota registrada no `index.php`.
- [ ] Não esquecer: o host roda PHP 7.4 (lint do IDE acusa falso positivo em `match`/
      property promotion); o código é PHP 8.5 (container). Ignorar esses falsos positivos.
