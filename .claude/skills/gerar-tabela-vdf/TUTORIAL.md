# Tutorial — para que serve cada arquivo do CRUD (Model, DD, Service, Handler)

Cada tabela migrada do VDF gera **4 arquivos PHP + 1 rota**. Eles formam camadas
empilhadas: a requisição entra pela rota, desce até o banco e volta. Este documento
explica o papel de cada camada usando a tabela **CTSECAO** como exemplo (o template
canônico da skill).

## Visão geral — o caminho de uma requisição

```
   Front-end (POST JSON)
        │   { "service": "save", "campos": { ... } }
        ▼
   index.php (rota)            →  /ctsecao[/{codigo}]   define a URL e protege com auth
        ▼
   CtsecaoHandler              →  porta HTTP: autentica e despacha por "service"
        ▼
   ServiceCtsecao              →  REGRAS DE NEGÓCIO desta tabela (validações, defaults)
        ▼  (extends)
   CtsecaoDD                   →  CRUD genérico: orquestra o fluxo (save/insert/update/delete)
        ▼
   CtsecaoModel                →  ACESSO AO BANCO: SQL puro, 1 classe = 1 tabela
        ▼
   MySQL (tabela ctsecao)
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

## 1. Model (`dd/model/CtsecaoModel.php`) — a camada de dados

**O que é:** o espelho da tabela em PHP. Uma instância do Model = uma linha da tabela.
É a **única camada que escreve SQL** e toca no banco. Ninguém acima dela monta query.

**Responsabilidades:**

- **Mapear as colunas 1:1.** Cada coluna vira uma propriedade tipada
  (`public ?int $recnum`, `public ?string $nome`, …) e a const `COLUNAS` lista todas.
  Essa const é a **fonte da verdade** do que está mapeado (importante no modo incremental).
- **Ler:** `find(recnum)` e `findByCodigo(codigo)` chamam o `buscar()` privado, que faz
  o `SELECT`, popula as propriedades via `preencher()` e devolve `true`/`false`.
- **Gravar:** `insert()`, `update()` e `delete()` montam o SQL e executam.
- **Conversões de apoio:**
  - `fill($campos)` — joga um array (vindo do front) nas propriedades.
  - `current_record()` — devolve o registro atual como array (usado na resposta e no log).
  - `clear()` — zera todas as propriedades para `null`.
- **Charset (CP850):** na leitura, `Charset::rowToApp($row)` converte CP850→UTF-8; na
  gravação, cada bind de campo texto é envolvido em `Charset::toDb(...)` (UTF-8→CP850).
  Campos numéricos passam direto. Sem isso, os acentos corrompem (ver `SKILL.md`).
- **Auditoria:** toda gravação chama o `Logger->gravarLog(...)` com o registro inteiro;
  o Logger decide o que persistir (I = inseriu, U = só os campos que mudaram, D = excluiu).

**Convenções fixas que o Model materializa:**

- `recnum` = PK interna do VDF (auto-incremento). **Nunca** entra no SET do `update()`.
- `codigo` = chave de negócio (UNIQUE). Imutável no update; o front busca por ela.

> Em uma frase: o Model sabe **falar com o banco** e nada além disso. Ele não decide
> regra de negócio nem fluxo — só executa o SQL que pediram.

---

## 2. DD base (`dd/CtsecaoDD.php`) — o orquestrador genérico do CRUD

**O que é:** a classe que define a **coreografia** de cada operação, sem regra específica
da tabela. "DD" vem de *DataDictionary* (o conceito do VDF). O Service herda dela
(`ServiceCtsecao extends CtsecaoDD`).

**Responsabilidades:**

- **`save($campos)` — porta única de gravação (upsert por `codigo`):** se já existe linha
  com aquele `codigo`, chama `update()`; senão, `insert()`. É o que o front normalmente usa.
- **`insert($campos)`** segue sempre a mesma ordem:
  1. `clear()` + `fill()` no Model;
  2. `validateSave($model, 'I')` — se falhar, para aqui;
  3. `beforeInsert($model)` — aplica defaults/sequenciais;
  4. `model->insert()` — grava de fato;
  5. devolve `current_record()` dentro de um `Retorno`.
- **`update($codigo, $campos)`** faz o mesmo, mas **preserva `codigo` e `recnum`** (imutáveis)
  após o `fill`, valida com ação `'U'`, roda `beforeUpdate()` e grava.
- **`delete($codigo)`** localiza por código, roda `validateDelete()`, `beforeDelete()` e exclui.
- **`find($codigo)`** busca um registro e devolve no `Retorno`.
- **Hooks e validações como "ganchos vazios":** `validateSave`, `validateDelete`,
  `beforeInsert`, `beforeUpdate`, `beforeDelete` existem aqui como **stubs** (não fazem nada
  ou retornam "ok"). São os pontos de extensão que o Service sobrescreve.

> Em uma frase: o DD garante que **todo insert/update/delete siga sempre os mesmos passos
> na mesma ordem** — validar → preparar → gravar → responder — deixando "buracos" (hooks)
> para a tabela preencher com suas regras.

---

## 3. Service (`ServiceCtsecao.php`) — as regras de negócio da tabela

**O que é:** a subclasse do DD onde moram as regras **específicas desta tabela** —
justamente o que foi traduzido do `.dd` do VDF e do comportamento do desktop. É o arquivo
que mais muda de uma tabela para outra.

**Responsabilidades (sobrescreve os hooks do DD):**

- **`validateSave($model, $acao)`** — validações antes de gravar. No CTSECAO, por exemplo:
  - `codigo` não pode duplicar (é UNIQUE);
  - se `credito_setor` foi informado, a conta contábil precisa existir, estar ativa e ser
    analítica. Falha → `setRespostaAlerta(...)` (devolve aviso limpo ao usuário, sem gravar).
- **`validateDelete($model)`** — espelha o `validate_delete` do desktop. No CTSECAO, impede
  excluir uma seção que está em uso em `cpbanca`.
- **`beforeInsert($model)`** — prepara o registro novo:
  - gera o `codigo` sequencial (`MAX(codigo)+1`) quando veio 0 (Procedure Creating do VDF);
  - **inicializa TODAS as colunas NOT NULL** com `??=`: primeiro os zero-values por tipo
    (`''` texto, `0` número, `'0000-00-00'` data), depois os `Field_Defaults` do `.dd`
    (ex.: `ativo ??= 'S'`). Isso evita o insert estourar em strict mode.
- **`list($parametros)`** — a listagem paginada/filtrada (não existe no DD; é exclusiva do
  Service). Monta o `SELECT` com filtros opcionais, `JOIN`s, ordenação e paginação, e
  converte o resultado com `Charset::rowsToApp(...)`. Filtros de texto usam `Charset::toDb`.

> Em uma frase: o Service é onde você responde **"o que torna ESTA tabela diferente"** —
> as validações, os defaults e a busca. É aqui que o `.dd` do VDF vira código.

**Por que Service e DD são separados?** O DD é o esqueleto reutilizável (igual para toda
tabela); o Service é a carne específica. Manter o genérico e o específico em arquivos
diferentes deixa o fluxo padronizado e isola o que você realmente precisa pensar por tabela.

---

## 4. Handler (`App/Handler/CtsecaoHandler.php`) — a porta HTTP

**O que é:** o ponto onde a requisição HTTP entra. É fino de propósito: **não tem regra de
negócio**, só traduz "requisição web" em "chamada de Service".

**Responsabilidades:**

- **Unifica os parâmetros:** injeta o `{codigo}` da URL no fluxo e chama `Basico::iniciar()`,
  que junta rota + query string + corpo JSON em `$basico->parametros`.
- **Autentica:** se `Basico` não validou a sessão/token, devolve 401 e nem chega no Service.
- **Despacha por `service`:** um `match` mapeia o campo `"service"` do corpo para o método
  do Service:

  ```php
  match ($basico->service) {
      'find'   => $service->find(...),
      'list'   => $service->list($basico->parametros),
      'save'   => $service->save($basico->parametros['campos'] ?? []),
      'insert' => $service->insert(...),
      'update' => $service->update(...),
      'delete' => $service->delete(...),
      default  => serviceNotFound(),
  };
  ```

- **Serializa a resposta:** transforma o `Retorno` do Service em JSON (`$this->json(...)`).

> Em uma frase: o Handler é o **recepcionista** — confere a credencial, entende qual serviço
> o cliente quer e encaminha. Quem trabalha é o Service.

---

## 5. Rota (`api/src/index.php`) — o endereço

Uma linha registra a URL e aponta para o Handler, dentro do bloco de rotas **protegidas**
(autenticadas). Segue o padrão `/<tabela>[/{codigo:[0-9]+}]`, e um `use App\Handler\XxxHandler;`
no topo. É só o "endereço" que liga uma URL ao recepcionista (Handler) certo.

---

## Juntando tudo — exemplo de um `save`

1. Front faz `POST /ctsecao` com `{ "service": "save", "campos": { "codigo": 0, "nome": "Corte" } }`.
2. A **rota** casa a URL e chama o **CtsecaoHandler**.
3. O **Handler** autentica via `Basico`, lê `service = "save"` e chama `ServiceCtsecao->save($campos)`.
4. `save()` (herdado do **DD**) vê `codigo = 0` → é insert → chama `insert($campos)`.
5. `insert()` (no **DD**): `clear()`+`fill()` no **Model** → `validateSave('I')` (regras do
   **Service**: código único etc.) → `beforeInsert()` (gera `codigo` sequencial + defaults) →
   `model->insert()`.
6. O **Model** monta o `INSERT`, converte texto para CP850 (`Charset::toDb`), grava, guarda o
   `recnum` novo e registra a auditoria (`Logger`).
7. O `Retorno` sobe de volta: Model → DD → Service → Handler, que devolve JSON ao front.

A mesma espinha vale para `update` e `delete` — muda só qual hook do Service entra em ação.

---

## Mapa rápido "preciso mexer em…"

- **Adicionar/ajustar uma coluna** → Model (propriedade, `COLUNAS`, `insert`/`update`/`current_record`)
  e `beforeInsert` do Service. (Ver modo incremental no `SKILL.md`.)
- **Nova validação de gravação** → `validateSave` do Service.
- **Regra que impede exclusão** → `validateDelete` do Service.
- **Default/sequencial de campo novo** → `beforeInsert` do Service.
- **Novo filtro de busca / coluna no grid** → `list()` do Service.
- **Nova ação HTTP** → `match` do Handler (e o método correspondente no Service/DD).
- **Mudar a URL** → `index.php`.
- **Charset/acentuação** → sempre no Model (binds) e no `list()` do Service. Nunca no Logger.
