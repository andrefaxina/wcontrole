<?php

declare(strict_types=1);

namespace App\Service\DD;

use App\Service\Classes\Retorno;
use App\Service\DD\Model\ContaModel;
use PDO;
use PDOException;

class ContaDD
{
    public function __construct(protected readonly PDO $cursor) {}

    public function find(int $idconta): Retorno
    {
        $retorno = new Retorno();
        try {
            if (!$idconta) throw new PDOException("ID não informado");
            $model = new ContaModel($this->cursor);
            if (!$model->find($idconta)) throw new PDOException($model->error);
            $retorno->setRespostaPositiva($model->current_record());
        } catch (PDOException $ex) {
            $retorno->setRespostaNegativa("Falha ao buscar o registro", $ex->getMessage());
        }
        return $retorno;
    }

    public function validateSave(ContaModel $model, string $acao): Retorno
    {
        $retorno = new Retorno();
        $retorno->setRespostaPositiva();
        return $retorno;
    }

    protected function beforeInsert(ContaModel $model): void {}
    protected function beforeUpdate(ContaModel $model): void {}
    protected function beforeDelete(int $idconta): void {}

    public function save(array $campos): Retorno
    {
        $idconta = (int) ($campos['idconta'] ?? 0);
        $model   = new ContaModel($this->cursor);

        if ($idconta > 0 && $model->find($idconta)) {
            return $this->update($idconta, $campos);
        }
        return $this->insert($campos);
    }

    public function insert(array $campos): Retorno
    {
        $retorno = new Retorno();
        try {
            $model = new ContaModel($this->cursor);
            $model->clear();
            $model->fill($campos);

            $retornoValidate = $this->validateSave($model, 'I');
            if (!$retornoValidate->success) return $retornoValidate;

            $this->beforeInsert($model);
            if (!$model->insert()) throw new PDOException($model->error);

            $model->idconta = $model->lastInsertId;
            $retorno->setRespostaPositiva($model->current_record());
        } catch (PDOException $ex) {
            $retorno->setRespostaNegativa("Falha ao inserir registro", $ex->getMessage());
        }
        return $retorno;
    }

    public function update(int $idconta, array $campos): Retorno
    {
        $retorno = new Retorno();
        try {
            if (!$idconta) throw new PDOException("ID não informado");
            $model = new ContaModel($this->cursor);
            if (!$model->find($idconta)) throw new PDOException($model->error);

            $idcontaOriginal = $model->idconta;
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

    public function validateDelete(ContaModel $model): Retorno
    {
        $retorno = new Retorno();
        $retorno->setRespostaPositiva();
        return $retorno;
    }

    public function delete(int $idconta): Retorno
    {
        $retorno = new Retorno();
        try {
            if (!$idconta) throw new PDOException("ID não informado");
            $model = new ContaModel($this->cursor);
            if (!$model->find($idconta)) throw new PDOException($model->error);

            $retornoValidate = $this->validateDelete($model);
            if (!$retornoValidate->success) return $retornoValidate;

            $this->beforeDelete($model->idconta);
            if (!$model->delete($model->idconta)) throw new PDOException($model->error);

            $retorno->setRespostaPositiva();
        } catch (PDOException $ex) {
            $retorno->setRespostaNegativa("Falha ao excluir o registro", $ex->getMessage());
        }
        return $retorno;
    }
}
