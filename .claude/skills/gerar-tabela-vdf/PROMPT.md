# Prompt padrão — gerar CRUD PHP de uma tabela (skill `gerar-tabela-vdf`)

Modelo de pedido para gerar a camada PHP CRUD (Model + DD + Service + Handler + rota)
de uma tabela do projeto, espelhando o padrão do CTSECAO e traduzindo o `.dd` do VDF.

> A skill já assume o **modo incremental**: se os arquivos da tabela já existirem, ela
> **não sobrescreve nada** — apenas adiciona as colunas novas encontradas no banco.

## Modelo (copiar e preencher)

```
Use a skill gerar-tabela-vdf.

Tabela: <NOME_DA_TABELA>
Arquivo .dd: <CAMINHO_COMPLETO_DO_.dd>

Gere a camada PHP CRUD completa (Model + DD + Service + Handler + rota),
espelhando o padrão do CTSECAO e traduzindo as regras do .dd.

Se os arquivos dessa tabela já existirem, NÃO sobrescreva nada:
apenas incremente as colunas novas encontradas no banco e me reporte o que foi adicionado.
```

## Exemplo preenchido

```
Use a skill gerar-tabela-vdf.

Tabela: fxbanco
Arquivo .dd: c:\temp\fxbanco.dd

Gere a camada PHP CRUD completa (Model + DD + Service + Handler + rota),
espelhando o padrão do CTSECAO e traduzindo as regras do .dd.

Se os arquivos dessa tabela já existirem, NÃO sobrescreva nada:
apenas incremente as colunas novas encontradas no banco e me reporte o que foi adicionado.
```

## Versão curta (quando o banco está acessível)

```
/gerar-tabela-vdf tabela fxbanco, .dd em c:\temp\fxbanco.dd
```

## Observações para quem for usar

- **Caminho do `.dd`**: muda de máquina para máquina — sempre informe o caminho real
  onde o arquivo está naquela máquina. Não use o caminho de outra pessoa.
- **Schema da tabela**: a skill busca as colunas direto no banco usando o `.env` do
  projeto. Se a máquina **não conseguir conectar ao banco**, acrescente ao prompt o
  resultado de `SHOW CREATE TABLE <tabela>;` colado:

  ```
  Não consigo conectar ao banco daqui, segue o schema:
  <colar aqui o resultado do SHOW CREATE TABLE>
  ```

- **Modo incremental**: ao rodar numa tabela que já tem os arquivos gerados, a skill
  só adiciona colunas novas (no Model e no `beforeInsert`) e preserva todo o resto —
  regras de negócio, validações e ajustes manuais ficam intactos.
