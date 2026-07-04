<?php

declare(strict_types=1);

namespace App\Service\DD\Model;

use App\Service\Classes\Logger;
use PDO;
use PDOException;

class ContaModel
{
    public ?int    $idconta      = null;
    public ?string $nome         = null;
    public ?string $razao_social = null;
    public ?string $fantasia     = null;
    public ?string $endereco     = null;
    public ?string $end_numero   = null;
    public ?string $complemento  = null;
    public ?string $bairro       = null;
    public ?string $cep          = null;
    public ?string $cidade       = null;
    public ?string $cnpj         = null;
    public ?string $ie           = null;
    public ?string $im           = null;
    public ?string $email        = null;
    public ?string $site         = null;
    public ?string $fone1        = null;
    public ?string $fone2        = null;
    public ?string $whatsapp     = null;
    public ?string $creci        = null;
    public ?string $ativo        = null;
    public ?string $created      = null;
    public ?string $updated      = null;

    public ?string $error        = null;
    public ?int    $lastInsertId = null;

    public function __construct(private readonly PDO $conexao) {}

    public function clear(): void
    {
        $this->idconta = $this->nome = $this->razao_social = $this->fantasia = null;
        $this->endereco = $this->end_numero = $this->complemento = $this->bairro = null;
        $this->cep = $this->cidade = $this->cnpj = $this->ie = null;
        $this->im = $this->email = $this->site = $this->fone1 = null;
        $this->fone2 = $this->whatsapp = $this->creci = $this->ativo = null;
        $this->created = $this->updated = null;
        $this->error = null;
        $this->lastInsertId = null;
    }

    private const COLUNAS = "idconta, nome, razao_social, fantasia, endereco, end_numero,
                             complemento, bairro, cep, cidade, cnpj, ie, im, email, site,
                             fone1, fone2, whatsapp, creci, ativo, created, updated";

    public function find(int $idconta): bool
    {
        return $this->buscar("idconta", $idconta);
    }

    private function buscar(string $coluna, int $valor): bool
    {
        try {
            $this->clear();
            $sql  = "SELECT " . self::COLUNAS . " FROM conta WHERE $coluna = ?";
            $stmt = $this->conexao->prepare($sql);
            $stmt->bindValue(1, $valor, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_OBJ);

            if (!$row) {
                $this->error = "Registro não encontrado";
                return false;
            }
            $this->preencher($row);
            return true;
        } catch (PDOException $ex) {
            $this->error = $ex->getMessage();
            return false;
        }
    }

    private function preencher(object $row): void
    {
        $this->idconta      = (int) $row->idconta;
        $this->nome         = $row->nome;
        $this->razao_social = $row->razao_social;
        $this->fantasia     = $row->fantasia;
        $this->endereco     = $row->endereco;
        $this->end_numero   = $row->end_numero;
        $this->complemento  = $row->complemento;
        $this->bairro       = $row->bairro;
        $this->cep          = $row->cep;
        $this->cidade       = $row->cidade;
        $this->cnpj         = $row->cnpj;
        $this->ie           = $row->ie;
        $this->im           = $row->im;
        $this->email        = $row->email;
        $this->site         = $row->site;
        $this->fone1        = $row->fone1;
        $this->fone2        = $row->fone2;
        $this->whatsapp     = $row->whatsapp;
        $this->creci        = $row->creci;
        $this->ativo        = $row->ativo;
        $this->created      = $row->created;
        $this->updated      = $row->updated;
    }

    public function fill(array $campos): void
    {
        foreach ($campos as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function current_record(): array
    {
        return [
            'idconta'      => $this->idconta,
            'nome'         => $this->nome,
            'razao_social' => $this->razao_social,
            'fantasia'     => $this->fantasia,
            'endereco'     => $this->endereco,
            'end_numero'   => $this->end_numero,
            'complemento'  => $this->complemento,
            'bairro'       => $this->bairro,
            'cep'          => $this->cep,
            'cidade'       => $this->cidade,
            'cnpj'         => $this->cnpj,
            'ie'           => $this->ie,
            'im'           => $this->im,
            'email'        => $this->email,
            'site'         => $this->site,
            'fone1'        => $this->fone1,
            'fone2'        => $this->fone2,
            'whatsapp'     => $this->whatsapp,
            'creci'        => $this->creci,
            'ativo'        => $this->ativo,
            'created'      => $this->created,
            'updated'      => $this->updated,
        ];
    }

    public function insert(): bool
    {
        try {
            $sql  = "INSERT INTO conta (
                        nome, razao_social, fantasia, endereco, end_numero,
                        complemento, bairro, cep, cidade, cnpj, ie, im, email, site,
                        fone1, fone2, whatsapp, creci, ativo, created, updated
                     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conexao->prepare($sql);
            $stmt->bindValue(1,  $this->nome);
            $stmt->bindValue(2,  $this->razao_social);
            $stmt->bindValue(3,  $this->fantasia);
            $stmt->bindValue(4,  $this->endereco);
            $stmt->bindValue(5,  $this->end_numero);
            $stmt->bindValue(6,  $this->complemento);
            $stmt->bindValue(7,  $this->bairro);
            $stmt->bindValue(8,  $this->cep);
            $stmt->bindValue(9,  $this->cidade);
            $stmt->bindValue(10, $this->cnpj);
            $stmt->bindValue(11, $this->ie);
            $stmt->bindValue(12, $this->im);
            $stmt->bindValue(13, $this->email);
            $stmt->bindValue(14, $this->site);
            $stmt->bindValue(15, $this->fone1);
            $stmt->bindValue(16, $this->fone2);
            $stmt->bindValue(17, $this->whatsapp);
            $stmt->bindValue(18, $this->creci);
            $stmt->bindValue(19, $this->ativo);
            $stmt->bindValue(20, $this->created);
            $stmt->bindValue(21, $this->updated);
            $stmt->execute();

            $this->lastInsertId = (int) $this->conexao->lastInsertId();
            $this->idconta = $this->lastInsertId;
            (new Logger($this->conexao))->gravarLog('I', 'conta', $this->lastInsertId, [], $this->current_record());
        } catch (PDOException $ex) {
            $this->error = $ex->getMessage();
            return false;
        }
        return true;
    }

    public function update(?int $idconta = null): bool
    {
        $idconta = $idconta ?? $this->idconta;
        try {
            $before = new ContaModel($this->conexao);
            $before->find($idconta);
            $dadosAntes = $before->current_record();

            $sql  = "UPDATE conta SET
                        nome=?, razao_social=?, fantasia=?, endereco=?, end_numero=?,
                        complemento=?, bairro=?, cep=?, cidade=?, cnpj=?, ie=?, im=?,
                        email=?, site=?, fone1=?, fone2=?, whatsapp=?, creci=?, ativo=?,
                        updated=?
                     WHERE idconta=?";
            $stmt = $this->conexao->prepare($sql);
            $stmt->bindValue(1,  $this->nome);
            $stmt->bindValue(2,  $this->razao_social);
            $stmt->bindValue(3,  $this->fantasia);
            $stmt->bindValue(4,  $this->endereco);
            $stmt->bindValue(5,  $this->end_numero);
            $stmt->bindValue(6,  $this->complemento);
            $stmt->bindValue(7,  $this->bairro);
            $stmt->bindValue(8,  $this->cep);
            $stmt->bindValue(9,  $this->cidade);
            $stmt->bindValue(10, $this->cnpj);
            $stmt->bindValue(11, $this->ie);
            $stmt->bindValue(12, $this->im);
            $stmt->bindValue(13, $this->email);
            $stmt->bindValue(14, $this->site);
            $stmt->bindValue(15, $this->fone1);
            $stmt->bindValue(16, $this->fone2);
            $stmt->bindValue(17, $this->whatsapp);
            $stmt->bindValue(18, $this->creci);
            $stmt->bindValue(19, $this->ativo);
            $stmt->bindValue(20, $this->updated);
            $stmt->bindValue(21, $idconta, PDO::PARAM_INT);
            $stmt->execute();

            $this->find($idconta);
            (new Logger($this->conexao))->gravarLog('U', 'conta', $idconta, $dadosAntes, $this->current_record());
        } catch (PDOException $ex) {
            $this->error = $ex->getMessage();
            return false;
        }
        return true;
    }

    public function delete(int $idconta): bool
    {
        try {
            $this->find($idconta);
            $dadosAntes = $this->current_record();

            $stmt = $this->conexao->prepare("DELETE FROM conta WHERE idconta=?");
            $stmt->bindValue(1, $idconta, PDO::PARAM_INT);
            $stmt->execute();

            (new Logger($this->conexao))->gravarLog('D', 'conta', $idconta, $dadosAntes);
        } catch (PDOException $ex) {
            $this->error = $ex->getMessage();
            return false;
        }
        return true;
    }
}
