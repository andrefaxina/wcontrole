<?php

declare(strict_types=1);

namespace App\Service\DD;

use App\Service\Classes\Retorno;
use App\Service\DD\Model\CtsecaoModel;
use PDO;
use PDOException;

class CtsecaoDD
{
    public function __construct(protected readonly PDO $cursor) {}

    /** Busca por codigo (chave de negócio). O front nunca usa recnum. */
    public function find(int $codigo): Retorno
    {
        $retorno = new Retorno();
        try {
            if (!$codigo) throw new PDOException("Código não informado");
            $model = new CtsecaoModel($this->cursor);
            if (!$model->findByCodigo($codigo)) throw new PDOException($model->error);
            $retorno->setRespostaPositiva($model->current_record());
        } catch (PDOException $ex) {
            $retorno->setRespostaNegativa("Falha ao buscar o registro", $ex->getMessage());
        }
        return $retorno;
    }

    public function validateSave(CtsecaoModel $model, string $acao): Retorno
    {
        $retorno = new Retorno();
        $retorno->setRespostaPositiva();
        return $retorno;
    }

    protected function beforeInsert(CtsecaoModel $model): void {}
    protected function beforeUpdate(CtsecaoModel $model): void {}
    protected function beforeDelete(int $id): void {}

    /**
     * Porta unificada de gravação (upsert por codigo):
     * existe linha com esse codigo → update; senão → insert.
     */
    public function save(array $campos): Retorno
    {
        $codigo = (int) ($campos['codigo'] ?? 0);
        $model  = new CtsecaoModel($this->cursor);

        if ($codigo > 0 && $model->findByCodigo($codigo)) {
            return $this->update($codigo, $campos);
        }
        return $this->insert($campos);
    }

    public function insert(array $campos): Retorno
    {
        $retorno = new Retorno();
        try {
            $model = new CtsecaoModel($this->cursor);
            $model->clear();
            $model->fill($campos);

            $retornoValidate = $this->validateSave($model, 'I');
            if (!$retornoValidate->success) return $retornoValidate;

            $this->beforeInsert($model);
            if (!$model->insert()) throw new PDOException($model->error);

            $model->recnum = $model->lastInsertId;
            $retorno->setRespostaPositiva($model->current_record());
        } catch (PDOException $ex) {
            $retorno->setRespostaNegativa("Falha ao inserir registro", $ex->getMessage());
        }
        return $retorno;
    }

    public function update(int $codigo, array $campos): Retorno
    {
        $retorno = new Retorno();
        try {
            if (!$codigo) throw new PDOException("Código não informado");
            $model = new CtsecaoModel($this->cursor);
            if (!$model->findByCodigo($codigo)) throw new PDOException($model->error);

            // codigo e recnum são imutáveis: preserva os valores originais após o fill
            $codigoOriginal = $model->codigo;
            $recnumOriginal = $model->recnum;
            $model->fill($campos);
            $model->codigo = $codigoOriginal;
            $model->recnum = $recnumOriginal;

            $retornoValidate = $this->validateSave($model, 'U');
            if (!$retornoValidate->success) return $retornoValidate;

            $this->beforeUpdate($model);
            if (!$model->update($recnumOriginal)) throw new PDOException($model->error);

            $retorno->setRespostaPositiva($model->current_record());
        } catch (PDOException $ex) {
            $retorno->setRespostaNegativa("Falha ao atualizar o registro", $ex->getMessage());
        }
        return $retorno;
    }

    public function validateDelete(CtsecaoModel $model): Retorno
    {
        $retorno = new Retorno();
        $retorno->setRespostaPositiva();
        return $retorno;
    }

    public function delete(int $codigo): Retorno
    {
        $retorno = new Retorno();
        try {
            if (!$codigo) throw new PDOException("Código não informado");
            $model = new CtsecaoModel($this->cursor);
            if (!$model->findByCodigo($codigo)) throw new PDOException($model->error);

            $retornoValidate = $this->validateDelete($model);
            if (!$retornoValidate->success) return $retornoValidate;

            $this->beforeDelete($model->recnum);
            if (!$model->delete($model->recnum)) throw new PDOException($model->error);

            $retorno->setRespostaPositiva();
        } catch (PDOException $ex) {
            $retorno->setRespostaNegativa("Falha ao excluir o registro", $ex->getMessage());
        }
        return $retorno;
    }
}
