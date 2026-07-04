<?php

declare(strict_types=1);

namespace App\Service;

use App\Service\Classes\Charset;
use App\Service\Classes\Retorno;
use App\Service\DD\CtsecaoDD;
use App\Service\DD\Model\CtsecaoModel;
use App\Service\DD\Base\Filtros;
use App\Service\DD\Base\Paginacao;
use PDO;
use PDOException;

class ServiceCtsecao extends CtsecaoDD
{
    public function validateSave(CtsecaoModel $model, string $acao): Retorno
    {
        $retorno = new Retorno();
        $id = ($model->recnum > 0) ? $model->recnum : 0;

        // codigo é UNIQUE na tabela
        $stmt = $this->cursor->prepare(
            "SELECT COUNT(*) qtde FROM ctsecao WHERE recnum <> :id AND codigo = :codigo"
        );
        $stmt->bindValue(':id',     $id,            PDO::PARAM_INT);
        $stmt->bindValue(':codigo', $model->codigo, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_OBJ);
        if ($row && $row->qtde) {
            $retorno->setRespostaAlerta("Já existe uma seção cadastrada com este código.");
            return $retorno;
        }

        // contábil válida em ctplacon (PK sequen+empresa), ativa e analítica.
        // Só valida quando uma conta foi informada (credito_setor > 0).
        if ((int) $model->credito_setor > 0) {
            $stmt = $this->cursor->prepare(
                "SELECT ativo, tipo FROM ctplacon WHERE sequen = :sequen AND empresa = :empresa"
            );
            $stmt->bindValue(':sequen',  (int) $model->credito_setor, PDO::PARAM_INT);
            $stmt->bindValue(':empresa', C_Empresa_Atual,             PDO::PARAM_INT);
            $stmt->execute();
            $conta = $stmt->fetch(PDO::FETCH_OBJ);

            if (!$conta) {
                $retorno->setRespostaAlerta("Conta Contábil inválida!");
                return $retorno;
            }
            if ($conta->ativo !== 'S') {
                $retorno->setRespostaAlerta("Conta Contábil inativa!");
                return $retorno;
            }
            if ($conta->tipo !== 'A') {
                $retorno->setRespostaAlerta("Conta Contábil não é analítica!");
                return $retorno;
            }
        }

        $retorno->setRespostaPositiva();
        return $retorno;
    }

    public function validateDelete(CtsecaoModel $model): Retorno
    {
        $retorno = new Retorno();

        // Espelha validate_delete do desktop: seção em uso em cpbanca não pode ser excluída
        $stmt = $this->cursor->prepare(
            "SELECT COUNT(*) qtde FROM cpbanca WHERE cod_secao = :codigo"
        );
        $stmt->bindValue(':codigo', $model->codigo, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_OBJ);
        if ($row && $row->qtde) {
            $retorno->setRespostaAlerta("A seção está sendo utilizada, não pode ser excluída!");
            return $retorno;
        }

        $retorno->setRespostaPositiva();
        return $retorno;
    }

    protected function beforeInsert(CtsecaoModel $model): void
    {
        // Espelha o Procedure Creating do desktop: se o codigo não foi informado (0),
        // gera o próximo sequencial = MAX(codigo) + 1.
        if ((int) $model->codigo === 0) {
            $stmt = $this->cursor->query("SELECT COALESCE(MAX(codigo), 0) + 1 AS proximo FROM ctsecao");
            $model->codigo = (int) $stmt->fetchColumn();
        }

        // 1) Padrões por tipo (zero-value) das colunas NOT NULL — espelha a
        //    inicialização implícita do DataFlex (numérico=0, texto=''). A ctsecao
        //    não tem colunas de data; se tivesse, o padrão seria '0000-00-00'.
        $model->nome            ??= '';
        $model->servicos        ??= '';
        $model->credito         ??= 0;
        $model->recnum_superior ??= 0;
        $model->ordem           ??= 0;
        $model->credito_setor   ??= 0;

        // 2) Field_Defaults do ctsecao.dd (VDF) — valores específicos para esses
        //    campos. Ficam fora do bloco acima de propósito: como o ??= só atua em
        //    valor nulo, listá-los lá os fixaria em '' e este default viraria no-op.
        $model->ativo            ??= 'S';
        $model->aplic_direta     ??= 'S';
        $model->corte            ??= 'N';
        $model->estoque_mp       ??= 'N';
        $model->nao_baixar_ficha ??= 'N';
        $model->preco_medio      ??= 'N';
    }

    protected function beforeUpdate(CtsecaoModel $model): void
    {
    }

    public function list(array $parametros): Retorno
    {
        $retorno   = new Retorno();
        $paginacao = new Paginacao();
        $filtros   = new Filtros();

        $page      = max(1, (int) ($parametros['page']  ?? 1));
        $limite    = max(1, (int) ($parametros['limit'] ?? C_Limite_Registros));
        $sortField = $parametros['sortField'] ?? 'recnum';
        $sortOrder = strtolower($parametros['sortOrder'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';

        try {
            $sql = "SELECT COUNT(*) OVER() AS __total_count,
                           ctsecao.recnum, ctsecao.codigo, ctsecao.nome, ctsecao.ativo,
                           ctsecao.aplic_direta, ctsecao.corte, ctsecao.estoque_mp,
                           ctsecao.nao_baixar_ficha, ctsecao.servicos, ctsecao.credito,
                           ctsecao.recnum_superior, ctsecao.ordem, ctsecao.credito_setor,
                           ctsecao.preco_medio,
                           superior.nome AS superiorNome
                    FROM ctsecao
                    LEFT JOIN ctsecao AS superior
                           ON superior.recnum = ctsecao.recnum_superior
                    WHERE 1=1";

            $bindings = [];

            if (!empty($parametros['id'])) {
                $sql .= " AND ctsecao.recnum = :id";
                $bindings[':id'] = [$parametros['id'], PDO::PARAM_STR];
            }
            if (!empty($parametros['recnum'])) {
                $sql .= " AND ctsecao.recnum = :recnum";
                $bindings[':recnum'] = [$parametros['recnum'], PDO::PARAM_STR];
            }
            if (!empty($parametros['codigo'])) {
                $sql .= " AND ctsecao.codigo = :codigo";
                $bindings[':codigo'] = [$parametros['codigo'], PDO::PARAM_STR];
            }
            if (!empty($parametros['ativo'])) {
                $sql .= " AND ctsecao.ativo = :ativo";
                $bindings[':ativo'] = [$parametros['ativo'], PDO::PARAM_STR];
            }
            if (!empty($parametros['recnum_superior'])) {
                $sql .= " AND ctsecao.recnum_superior = :recnum_superior";
                $bindings[':recnum_superior'] = [$parametros['recnum_superior'], PDO::PARAM_STR];
            }
            if (!empty($parametros['nome'])) {
                // Termo de busca: UTF-8 -> CP850 para casar byte-a-byte com a coluna (ver Charset).
                $sql .= " AND ctsecao.nome" . $filtros->sql('nome', $parametros['nome']);
                $bindings[':nome'] = [Charset::toDb($filtros->parametro($parametros['nome'])), PDO::PARAM_STR];
            }

            $sql .= " ORDER BY $sortField $sortOrder";
            $sql .= $paginacao->limite($limite, $page);

            $stmt = $this->cursor->prepare($sql);
            foreach ($bindings as $key => [$value, $type]) {
                $stmt->bindValue($key, $value, $type);
            }
            $stmt->execute();
            $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
            // Bytes CP850 do banco -> UTF-8 em todos os campos texto das linhas (ver Charset).
            $resultado = Charset::rowsToApp($resultado);

            $paginacaoData = $paginacao->dadosWindowFunction($resultado, $limite, $page);

            if (!empty($parametros['id'])) $resultado = $resultado[0] ?? null;

            $retorno->setRespostaPositiva($resultado, $paginacaoData);
        } catch (PDOException $ex) {
            $retorno->setRespostaNegativa("Falha ao listar registros", $ex->getMessage());
        }
        return $retorno;
    }
}
