# Prompt padrão — gerar CRUD PHP de uma tabela do banco (skill `gerar-tabela-mysql`)

Modelo de pedido para gerar a camada PHP CRUD (Model + DD + Service + Handler + rota) de
uma tabela do projeto, lendo o schema **direto do MySQL/MariaDB** e espelhando a estrutura
do CTSECAO. Banco **UTF-8** (sem conversão de charset), PK **`id`**, sem VDF/`.dd`.

> A skill já assume o **modo incremental**: se os arquivos da tabela já existirem, ela
> **não sobrescreve nada** — apenas adiciona as colunas novas encontradas no banco.

## Modelo (copiar e preencher)

```
Use a skill gerar-tabela-mysql.

Tabela: <NOME_DA_TABELA>

Gere a camada PHP CRUD completa (Model + DD + Service + Handler + rota),
lendo o schema direto do banco e espelhando a estrutura do CTSECAO.
- Banco é UTF-8: sem Charset::*, bind direto.
- PK é `id` (auto-incremento); o front acessa por id.
- Sem qualquer referência a VDF/.dd/recnum/codigo.

Regras de negócio (se houver): <validações/uniques/impedimentos de exclusão,
ou "só as derivadas do schema (UNIQUE)">.

Se os arquivos dessa tabela já existirem, NÃO sobrescreva nada:
apenas incremente as colunas novas encontradas no banco e me reporte o que foi adicionado.
```

## Exemplo preenchido

```
Use a skill gerar-tabela-mysql.

Tabela: setor

Gere a camada PHP CRUD completa (Model + DD + Service + Handler + rota),
lendo o schema direto do banco e espelhando a estrutura do CTSECAO.
- Banco é UTF-8: sem Charset::*, bind direto.
- PK é `id` (auto-incremento); o front acessa por id.
- Sem qualquer referência a VDF/.dd/recnum/codigo.

Regras de negócio: nome é obrigatório. Não permitir excluir setor em uso na tabela banca.

Se os arquivos dessa tabela já existirem, NÃO sobrescreva nada:
apenas incremente as colunas novas encontradas no banco e me reporte o que foi adicionado.
```

## Versão curta (quando o banco está acessível)

```
/gerar-tabela-mysql tabela setor
```

## Observações para quem for usar

- **Schema da tabela**: a skill busca as colunas direto no banco usando o `.env` do projeto
  (`information_schema.COLUMNS` + `SHOW CREATE TABLE`). Se a máquina **não conseguir conectar
  ao banco**, acrescente ao prompt o `SHOW CREATE TABLE` colado:

  ```
  Não consigo conectar ao banco daqui, segue o schema:
  <colar aqui o resultado do SHOW CREATE TABLE>
  ```

- **Chave**: o padrão usa `id` como PK auto-incremento, que também é a chave usada pelo front
  (find/save/update/delete e a rota `/tabela/{id}`). Se a sua tabela não tiver PK
  auto-incremento, diga como quer mapear a chave — a skill pergunta em vez de improvisar.

- **Timestamps**: se a tabela tiver `created`, a skill preenche no insert; se tiver `updated`,
  preenche no update (valores do servidor, `date('Y-m-d H:i:s')` no fuso America/Bahia).

- **Charset**: banco é **UTF-8** — a skill **não** converte charset (bind direto). Garanta
  que a conexão fala `utf8mb4` e não é a conexão `latin1` do legado VDF.

- **Regras de negócio**: sem `.dd`, a skill só cria validações **derivadas do schema** (ex.:
  duplicidade em coluna UNIQUE, exceto a PK) ou as que você descrever. Ela não inventa FKs
  nem impedimentos de exclusão.

- **Modo incremental**: ao rodar numa tabela que já tem os arquivos gerados, a skill só
  adiciona colunas novas (no Model e no `beforeInsert`) e preserva todo o resto.

## Quando usar esta skill vs. `gerar-tabela-vdf`

- **`gerar-tabela-mysql`** (esta): tabela comum de um banco **UTF-8**, PK `id`. Lê o schema
  do MySQL/MariaDB, **sem** conversão de charset e **sem** `.dd`.
- **`gerar-tabela-vdf`**: tabela herdada do Visual DataFlex (dados em CP850, com arquivo
  `.dd`, chaves `recnum`/`codigo`). Faz a conversão de charset CP850↔UTF-8 e traduz o `.dd`.
