<?php

declare(strict_types=1);

namespace App\Service;

use App\Service\Classes\Retorno;
use App\Service\DD\ContaDD;
use App\Service\DD\Model\ContaModel;
use App\Service\DD\Base\Filtros;
use App\Service\DD\Base\Paginacao;
use PDO;
use PDOException;

class ServiceConta extends ContaDD
{
    public function validateSave(ContaModel $model, string $acao): Retorno
    {
        $retorno = new Retorno();
        $id = ($model->idconta > 0) ? $model->idconta : 0;

        $stmt = $this->cursor->prepare(
            "SELECT COUNT(*) qtde FROM conta WHERE idconta <> :id AND nome = :nome"
        );
        $stmt->bindValue(':id',   $id,          PDO::PARAM_INT);
        $stmt->bindValue(':nome', $model->nome, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_OBJ);
        if ($row && $row->qtde) {
            $retorno->setRespostaAlerta("Já existe uma conta cadastrada com este nome.");
            return $retorno;
        }

        $retorno->setRespostaPositiva();
        return $retorno;
    }

    public function validateDelete(ContaModel $model): Retorno
    {
        $retorno = new Retorno();
        $retorno->setRespostaPositiva();
        return $retorno;
    }

    protected function beforeInsert(ContaModel $model): void
    {
        $model->created = date('Y-m-d H:i:s');
        $model->updated = date('Y-m-d H:i:s');
        $model->ativo  ??= 'S';
    }

    protected function beforeUpdate(ContaModel $model): void
    {
        $model->updated = date('Y-m-d H:i:s');
    }

    public function list(array $parametros): Retorno
    {
        $retorno   = new Retorno();
        $paginacao = new Paginacao();
        $filtros   = new Filtros();

        $page      = max(1, (int) ($parametros['page']  ?? 1));
        $limite    = max(1, (int) ($parametros['limit'] ?? C_Limite_Registros));
        $sortField = $parametros['sortField'] ?? 'idconta';
        $sortOrder = strtolower($parametros['sortOrder'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';

        try {
            $sql = "SELECT COUNT(*) OVER() AS __total_count,
                           conta.idconta, conta.nome, conta.razao_social, conta.fantasia,
                           conta.endereco, conta.end_numero, conta.complemento, conta.bairro,
                           conta.cep, conta.cidade, conta.cnpj, conta.ie, conta.im,
                           conta.email, conta.site, conta.fone1, conta.fone2,
                           conta.whatsapp, conta.creci, conta.ativo,
                           conta.created, conta.updated
                    FROM conta
                    WHERE 1=1";

            $bindings = [];

            if (!empty($parametros['idconta'])) {
                $sql .= " AND conta.idconta = :idconta";
                $bindings[':idconta'] = [$parametros['idconta'], PDO::PARAM_STR];
            }
            if (!empty($parametros['nome'])) {
                $sql .= " AND conta.nome" . $filtros->sql('nome', $parametros['nome']);
                $bindings[':nome'] = [$filtros->parametro($parametros['nome']), PDO::PARAM_STR];
            }
            if (!empty($parametros['ativo'])) {
                $sql .= " AND conta.ativo = :ativo";
                $bindings[':ativo'] = [$parametros['ativo'], PDO::PARAM_STR];
            }
            if (!empty($parametros['cnpj'])) {
                $sql .= " AND conta.cnpj" . $filtros->sql('cnpj', $parametros['cnpj']);
                $bindings[':cnpj'] = [$filtros->parametro($parametros['cnpj']), PDO::PARAM_STR];
            }
            if (!empty($parametros['cidade'])) {
                $sql .= " AND conta.cidade" . $filtros->sql('cidade', $parametros['cidade']);
                $bindings[':cidade'] = [$filtros->parametro($parametros['cidade']), PDO::PARAM_STR];
            }

            $sql .= " ORDER BY $sortField $sortOrder";
            $sql .= $paginacao->limite($limite, $page);

            $stmt = $this->cursor->prepare($sql);
            foreach ($bindings as $key => [$value, $type]) {
                $stmt->bindValue($key, $value, $type);
            }
            $stmt->execute();
            $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $paginacaoData = $paginacao->dadosWindowFunction($resultado, $limite, $page);

            if (!empty($parametros['idconta'])) $resultado = $resultado[0] ?? null;

            $retorno->setRespostaPositiva($resultado, $paginacaoData);
        } catch (PDOException $ex) {
            $retorno->setRespostaNegativa("Falha ao listar registros", $ex->getMessage());
        }
        return $retorno;
    }
}
