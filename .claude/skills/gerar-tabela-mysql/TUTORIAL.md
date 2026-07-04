# Tutorial — para que serve cada arquivo do CRUD (Model, DD, Service, Handler)

Cada tabela gerada por esta skill produz **4 arquivos PHP + 1 rota**. Eles formam camadas
empilhadas: a requisição entra pela rota, desce até o banco e volta. Este documento explica
o papel de cada camada. O padrão é o mesmo do CTSECAO, mas aqui a chave é **`id` + nome da tabela** (ex.: tabela `conta` → PK `idconta`), o banco
é **UTF-8** (sem conversão de charset) e não há nada de VDF/`.dd`.

## Visão geral — o caminho de uma requisição

```
   Front-end (POST JSON)
        │   { "service": "save", "campos": { ... } }
        ▼
    index.php (rota)            →  /xxx[/{idxxx}]   define a URL e protege com auth (ex.: /conta[/{idconta}])
        ▼
   XxxHandler                  →  porta HTTP: autentica e despacha por "service"
        ▼
   ServiceXxx                  →  REGRAS DE NEGÓCIO desta tabela (validações, defaults, timestamps)
        ▼  (extends)
   XxxDD                       →  CRUD genérico: orquestra o fluxo (save/insert/update/delete)
        ▼
   XxxModel                    →  ACESSO AO BANCO: SQL puro, 1 classe = 1 tabela
        ▼
   MySQL/MariaDB (tabela xxx)
```

Resumo de uma frase por camada:

| Arquivo | Pergunta que ele responde |
|---|---|
| **Model** | "Como leio/gravo **uma linha** desta tabela no banco?" |
| **DD** | "Qual a **sequência de passos** de um insert/update/delete?" |
| **Service** | "Quais **regras desta tabela** valem antes de gravar/excluir?" |
| **Handler** | "Que **ação HTTP** o front pediu e quem pode executá-la?" |
| **rota** | "Qual **URL** chama este Handler?" |

---

## 1. Model (`dd/model/XxxModel.php`) — a camada de dados

**O que é:** o espelho da tabela em PHP. Uma instância do Model = uma linha da tabela. É a
**única camada que escreve SQL** e toca no banco.

**Responsabilidades:**

- **Mapear as colunas 1:1.** Cada coluna vira uma propriedade tipada
  (`public ?int $idconta`, `public ?string $nome`, …) e a const `COLUNAS` lista todas. Essa const
  é a **fonte da verdade** do que está mapeado (importante no modo incremental).
- **Ler:** `find(idconta)` chama o `buscar()` privado, que faz o `SELECT`, popula as propriedades
  via `preencher()` e devolve `true`/`false`.
- **Gravar:** `insert()`, `update()` e `delete()` montam o SQL e executam.
- **Conversões de apoio:** `fill($campos)` (array do front → propriedades),
  `current_record()` (registro atual como array, usado na resposta e no log), `clear()`
  (zera tudo para `null`).
- **Sem charset:** o banco é UTF-8, então o bind é **direto** — nada de `Charset::*`.
- **Auditoria:** toda gravação chama `Logger->gravarLog(...)` com o registro inteiro; o
  Logger decide o que persistir (I = inseriu, U = só os campos que mudaram, D = excluiu).

**Convenções que o Model materializa:**

- A PK (`id` + nome da tabela, ex.: `idconta`) é auto-incremento. **Não** entra na lista de
  colunas do `INSERT` (o banco gera); depois do insert, `$this->idconta = $this->lastInsertId`.
  No `update()`, a PK é imutável: só no `WHERE idconta = ?`, nunca no SET.
- `created` (se existir) é **set-once**: fica **fora** do SET do UPDATE. `updated` (se
  existir) entra no SET do UPDATE.

> Em uma frase: o Model sabe **falar com o banco** e nada além disso.

---

## 2. DD base (`dd/XxxDD.php`) — o orquestrador genérico do CRUD

**O que é:** a classe que define a **coreografia** de cada operação, sem regra específica da
tabela. O Service herda dela (`ServiceXxx extends XxxDD`).

**Responsabilidades:**

- **`save($campos)` — porta única de gravação (upsert pela PK):** se veio `idconta > 0` e
  existe linha com ele, chama `update()`; senão, `insert()`. É o que o front normalmente usa.
- **`insert($campos)`** segue sempre a mesma ordem:
  1. `clear()` + `fill()` no Model;
  2. `validateSave($model, 'I')` — se falhar, para aqui;
  3. `beforeInsert($model)` — aplica defaults e `created`;
  4. `model->insert()` — grava de fato;
  5. devolve `current_record()` dentro de um `Retorno`.
- **`update($idconta, $campos)`** faz o mesmo, mas **preserva a PK** (imutável) após o
  `fill`, valida com ação `'U'`, roda `beforeUpdate()` (aplica `updated`) e grava.
- **`delete($idconta)`** localiza pela PK, roda `validateDelete()`, `beforeDelete()` e exclui.
- **`find($idconta)`** busca um registro e devolve no `Retorno`.
- **Hooks vazios:** `validateSave`, `validateDelete`, `beforeInsert`, `beforeUpdate`,
  `beforeDelete` existem aqui como **stubs**. São os pontos de extensão que o Service sobrescreve.

> Em uma frase: o DD garante que **todo insert/update/delete siga sempre os mesmos passos na
> mesma ordem** — validar → preparar → gravar → responder — deixando "buracos" (hooks) para a
> tabela preencher com suas regras.

---

## 3. Service (`ServiceXxx.php`) — as regras de negócio da tabela

**O que é:** a subclasse do DD onde moram as regras **específicas desta tabela**. É o arquivo
que mais muda de uma tabela para outra.

**Responsabilidades (sobrescreve os hooks do DD):**

- **`validateSave($model, $acao)`** — validações antes de gravar. Parte de um stub; recebe as
  regras **derivadas do schema** (ex.: coluna UNIQUE não pode duplicar) e as que o usuário
  pedir. A PK é auto-incremento, então **não** precisa de validação de duplicidade.
- **`validateDelete($model)`** — impede exclusão quando o usuário indicar uma dependência
  (ex.: registro em uso em outra tabela). Sem isso, é só um stub.
- **`beforeInsert($model)`** — prepara o registro novo:
  - preenche `created` (se a coluna existir) com o timestamp do servidor;
  - **inicializa TODAS as colunas NOT NULL** (menos a PK) com `??=`: `COLUMN_DEFAULT` do banco
    se houver, senão zero-value por tipo (`''` texto, `0` número, `'0000-00-00'` data). Isso
    evita o insert estourar em strict mode.
- **`beforeUpdate($model)`** — preenche `updated` (se a coluna existir) com o timestamp do
  servidor.
- **`list($parametros)`** — a listagem paginada/filtrada (exclusiva do Service). Monta o
  `SELECT` com filtros opcionais, `JOIN`s, ordenação e paginação. Como o banco é UTF-8, o
  resultado e os filtros de texto vão **direto**, sem conversão.
  **Se a tabela tem `fkconta`:** o `WHERE` base inclui obrigatoriamente
  `WHERE xxx.fkconta = :idconta`, usando `$this->idConta` (do token JWT, repassado pelo
  Handler). Nenhum filtro do front pode remover ou sobrepor essa cláusula — o `idConta`
  nunca vem do usuário.
- **`beforeInsert($model)`** — além dos defaults NOT NULL e timestamps, se a tabela tem
  `fkconta`: `$model->fkconta = $this->idConta` (server-assigned, nunca confia no front).
- **`validateSave($model, $acao)`** — se a tabela tem `fkconta`: na ação `'U'`, verifica
  se o registro pertence à conta (`$model->fkconta !== $this->idConta` → rejeita). Ao
  final, sempre força `$model->fkconta = $this->idConta` (defesa em profundidade).

> Em uma frase: o Service é onde você responde **"o que torna ESTA tabela diferente"** — as
> validações, os defaults, os timestamps e a busca.

**Por que Service e DD são separados?** O DD é o esqueleto reutilizável (igual para toda
tabela); o Service é a carne específica. Isso mantém o fluxo padronizado e isola o que você
realmente precisa pensar por tabela.

---

## 4. Handler (`App/Handler/XxxHandler.php`) — a porta HTTP

**O que é:** o ponto onde a requisição HTTP entra. É fino de propósito: **não tem regra de
negócio**, só traduz "requisição web" em "chamada de Service".

**Responsabilidades:**

- **Unifica os parâmetros:** injeta o `{idxxx}` da URL em `$_GET` (ex.: `$args['idconta']` →
  `$_GET['idconta']`) e chama `Basico::iniciar()`,
  que junta rota + query string + corpo JSON em `$basico->parametros`.
- **Autentica:** se `Basico` não validou a sessão/token, devolve 401 e nem chega no Service.
- **Extrai `idConta` do token:** se a tabela tem `fkconta`, o Handler extrai
  `$idConta = (int) ($basico->tokenData->idconta ?? 0)` e repassa ao Service no construtor
  (`new ServiceXxx($cursor, $idConta)`). Para tabelas sem `fkconta`, o construtor usa o
  default `$idConta = 0`.
- **Despacha por `service`:** um `match` mapeia o campo `"service"` do corpo para o método do
  Service (`find`/`list`/`save`/`insert`/`update`/`delete`), tudo chaveado pela PK da tabela.
- **Serializa a resposta:** transforma o `Retorno` do Service em JSON.

> Em uma frase: o Handler é o **recepcionista** — confere a credencial, entende qual serviço o
> cliente quer e encaminha. Quem trabalha é o Service.

---

## 5. Rota (`api/src/index.php`) — o endereço

Uma linha registra a URL e aponta para o Handler, no bloco de rotas **protegidas**. Segue o
padrão `/<tabela>[/{idxxx:[0-9]+}]` (ex.: `/conta[/{idconta:[0-9]+}]`), com um `use App\Handler\XxxHandler;` no topo.

---

## Juntando tudo — exemplo de um `save`

1. Front faz `POST /conta` com `{ "service": "save", "campos": { "nome": "Matriz" } }` (sem
   `idconta` → registro novo).
2. A **rota** casa a URL e chama o **ContaHandler**.
3. O **Handler** autentica via `Basico`, lê `service = "save"` e chama
   `ServiceConta->save($campos)`.
4. `save()` (herdado do **DD**) vê que não veio `idconta` → é insert → chama `insert($campos)`.
5. `insert()` (no **DD**): `clear()`+`fill()` no **Model** → `validateSave('I')` (regras do
   **Service**) → `beforeInsert()` (preenche `created` + defaults NOT NULL) →
   `model->insert()`.
6. O **Model** monta o `INSERT` (sem a PK, que é auto-incremento), grava, guarda o `idconta`
   novo em `$this->idconta` e registra a auditoria (`Logger`).
7. O `Retorno` sobe de volta: Model → DD → Service → Handler, que devolve JSON ao front (com o
   `idconta` gerado).

A mesma espinha vale para `update` (preserva a PK, preenche `updated`) e `delete` (pela PK).

---

## Mapa rápido "preciso mexer em…"

- **Adicionar/ajustar uma coluna** → Model (propriedade, `COLUNAS`, `insert`/`update`/
  `current_record`/`preencher`) e `beforeInsert` do Service. (Ver modo incremental no `SKILL.md`.)
- **Nova validação de gravação** → `validateSave` do Service.
- **Regra que impede exclusão** → `validateDelete` do Service.
- **Default de campo novo** → `beforeInsert` do Service.
- **Timestamps** → `created` no `beforeInsert`; `updated` no `beforeUpdate`.
- **Novo filtro de busca / coluna no grid** → `list()` do Service.
- **Nova ação HTTP** → `match` do Handler (e o método no Service/DD).
- **Mudar a URL** → `index.php`.
