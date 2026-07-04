# Prompt padrão — gerar CRUD PHP de uma tabela do banco (skill `gerar-tabela-mysql`)

Modelo de pedido para gerar a camada PHP CRUD (Model + DD + Service + Handler + rota)
de uma tabela do projeto, lendo o schema **direto do MySQL/MariaDB** e espelhando a
estrutura do CTSECAO. **Sem VDF, sem `.dd`, sem conversão de charset.**

> A skill já assume o **modo incremental**: se os arquivos da tabela já existirem, ela
> **não sobrescreve nada** — apenas adiciona as colunas novas encontradas no banco.

## Modelo (copiar e preencher)

```
Use a skill gerar-tabela-mysql.

Tabela: <NOME_DA_TABELA>

Gere a camada PHP CRUD completa (Model + DD + Service + Handler + rota),
lendo o schema direto do banco e espelhando a estrutura do CTSECAO.
Não use charset (sem Charset::*) e não faça nenhuma referência a VDF/.dd.

Regras de negócio (se houver): <descreva validações/uniques/impedimentos de exclusão,
ou escreva "só as derivadas do schema (UNIQUE)">.

Se os arquivos dessa tabela já existirem, NÃO sobrescreva nada:
apenas incremente as colunas novas encontradas no banco e me reporte o que foi adicionado.
```

## Exemplo preenchido

```
Use a skill gerar-tabela-mysql.

Tabela: fxbanco

Gere a camada PHP CRUD completa (Model + DD + Service + Handler + rota),
lendo o schema direto do banco e espelhando a estrutura do CTSECAO.
Não use charset (sem Charset::*) e não faça nenhuma referência a VDF/.dd.

Regras de negócio: codigo é UNIQUE (validar duplicidade); não permitir excluir
banco que esteja em uso na tabela fxmovto.

Se os arquivos dessa tabela já existirem, NÃO sobrescreva nada:
apenas incremente as colunas novas encontradas no banco e me reporte o que foi adicionado.
```

## Versão curta (quando o banco está acessível)

```
/gerar-tabela-mysql tabela fxbanco
```

## Observações para quem for usar

- **Schema da tabela**: a skill busca as colunas direto no banco usando o `.env` do
  projeto (`information_schema.COLUMNS` + `SHOW CREATE TABLE`). Se a máquina **não
  conseguir conectar ao banco**, acrescente ao prompt o `SHOW CREATE TABLE` colado:

  ```
  Não consigo conectar ao banco daqui, segue o schema:
  <colar aqui o resultado do SHOW CREATE TABLE>
  ```

- **Chaves**: o padrão precisa de `recnum` (PK auto-incremento) + `codigo` (UNIQUE de
  negócio). Se a sua tabela não tiver esse par, diga como quer mapear as chaves — a skill
  vai perguntar em vez de improvisar.

- **Charset**: esta skill **não** converte charset. A conexão compartilhada usa
  `SET NAMES latin1`, então as colunas de texto da tabela devem ser `latin1`
  (byte-transparente) para o UTF-8 fazer round-trip. Se a tabela for `utf8mb4`, alinhe a
  conexão/tabela antes de usar a API.

- **Regras de negócio**: sem `.dd`, a skill só cria validações **derivadas do schema**
  (ex.: duplicidade em coluna UNIQUE) ou as que você descrever explicitamente. Ela não
  inventa FKs nem impedimentos de exclusão.

- **Modo incremental**: ao rodar numa tabela que já tem os arquivos gerados, a skill só
  adiciona colunas novas (no Model e no `beforeInsert`) e preserva todo o resto.

## Quando usar esta skill vs. `gerar-tabela-vdf`

- **`gerar-tabela-mysql`** (esta): tabela comum do banco, sem origem VDF. Lê o schema do
  MySQL/MariaDB, **sem** conversão de charset e **sem** `.dd`.
- **`gerar-tabela-vdf`**: tabela herdada do Visual DataFlex (dados em CP850, com arquivo
  `.dd`). Faz a conversão de charset CP850↔UTF-8 e traduz as regras do `.dd`.
