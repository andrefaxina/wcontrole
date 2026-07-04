<?php

declare(strict_types=1);

namespace App\Service\DD\Model;

use App\Service\Classes\Charset;
use App\Service\Classes\Logger;
use PDO;
use PDOException;

class CtsecaoModel
{
    public ?int    $recnum           = null;
    public ?int    $codigo           = null;
    public ?string $nome             = null;
    public ?string $ativo            = null;
    public ?string $aplic_direta     = null;
    public ?string $corte            = null;
    public ?string $estoque_mp       = null;
    public ?string $nao_baixar_ficha = null;
    public ?string $servicos         = null;
    public ?int    $credito          = null;
    public ?int    $recnum_superior  = null;
    public ?int    $ordem            = null;
    public ?int    $credito_setor    = null;
    public ?string $preco_medio      = null;

    public ?string $error            = null;
    public ?int    $lastInsertId     = null;

    public function __construct(private readonly PDO $conexao) {}

    public function clear(): void
    {
        $this->recnum = $this->codigo = $this->nome = $this->ativo = null;
        $this->aplic_direta = $this->corte = $this->estoque_mp = null;
        $this->nao_baixar_ficha = $this->servicos = $this->credito = null;
        $this->recnum_superior = $this->ordem = $this->credito_setor = null;
        $this->preco_medio = null;
        $this->error = null;
        $this->lastInsertId = null;
    }

    private const COLUNAS = "recnum, codigo, nome, ativo, aplic_direta, corte,
                             estoque_mp, nao_baixar_ficha, servicos, credito,
                             recnum_superior, ordem, credito_setor, preco_medio";

    /** Busca pelo recnum (PK / controle interno do VDF). Uso interno. */
    public function find(int $id): bool
    {
        return $this->buscar("recnum", $id);
    }

    /** Busca pelo codigo (chave de negócio usada pelo front e pelos relacionamentos). */
    public function findByCodigo(int $codigo): bool
    {
        return $this->buscar("codigo", $codigo);
    }

    private function buscar(string $coluna, int $valor): bool
    {
        try {
            $this->clear();
            $sql  = "SELECT " . self::COLUNAS . " FROM ctsecao WHERE $coluna = ?";
            $stmt = $this->conexao->prepare($sql);
            $stmt->bindValue(1, $valor, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_OBJ);

            if (!$row) {
                $this->error = "Registro não encontrado";
                return false;
            }
            // Bytes CP850 do banco -> UTF-8 antes de popular o model (ver Charset).
            $this->preencher(Charset::rowToApp($row));
            return true;
        } catch (PDOException $ex) {
            $this->error = $ex->getMessage();
            return false;
        }
    }

    private function preencher(object $row): void
    {
        $this->recnum           = (int) $row->recnum;
        $this->codigo           = (int) $row->codigo;
        $this->nome             = $row->nome;
        $this->ativo            = $row->ativo;
        $this->aplic_direta     = $row->aplic_direta;
        $this->corte            = $row->corte;
        $this->estoque_mp       = $row->estoque_mp;
        $this->nao_baixar_ficha = $row->nao_baixar_ficha;
        $this->servicos         = $row->servicos;
        $this->credito          = (int) $row->credito;
        $this->recnum_superior  = (int) $row->recnum_superior;
        $this->ordem            = (int) $row->ordem;
        $this->credito_setor    = (int) $row->credito_setor;
        $this->preco_medio      = $row->preco_medio;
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
            'recnum'           => $this->recnum,
            'codigo'           => $this->codigo,
            'nome'             => $this->nome,
            'ativo'            => $this->ativo,
            'aplic_direta'     => $this->aplic_direta,
            'corte'            => $this->corte,
            'estoque_mp'       => $this->estoque_mp,
            'nao_baixar_ficha' => $this->nao_baixar_ficha,
            'servicos'         => $this->servicos,
            'credito'          => $this->credito,
            'recnum_superior'  => $this->recnum_superior,
            'ordem'            => $this->ordem,
            'credito_setor'    => $this->credito_setor,
            'preco_medio'      => $this->preco_medio,
        ];
    }

    public function insert(): bool
    {
        try {
            $sql  = "INSERT INTO ctsecao (
                        codigo, nome, ativo, aplic_direta, corte, estoque_mp,
                        nao_baixar_ficha, servicos, credito, recnum_superior,
                        ordem, credito_setor, preco_medio
                     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            // Campos texto: UTF-8 -> CP850 antes de gravar (ver Charset). Numéricos passam direto.
            $stmt = $this->conexao->prepare($sql);
            $stmt->bindValue(1,  $this->codigo);
            $stmt->bindValue(2,  Charset::toDb($this->nome));
            $stmt->bindValue(3,  Charset::toDb($this->ativo));
            $stmt->bindValue(4,  Charset::toDb($this->aplic_direta));
            $stmt->bindValue(5,  Charset::toDb($this->corte));
            $stmt->bindValue(6,  Charset::toDb($this->estoque_mp));
            $stmt->bindValue(7,  Charset::toDb($this->nao_baixar_ficha));
            $stmt->bindValue(8,  Charset::toDb($this->servicos));
            $stmt->bindValue(9,  $this->credito);
            $stmt->bindValue(10, $this->recnum_superior);
            $stmt->bindValue(11, $this->ordem);
            $stmt->bindValue(12, $this->credito_setor);
            $stmt->bindValue(13, Charset::toDb($this->preco_medio));
            $stmt->execute();

            $this->lastInsertId = (int) $this->conexao->lastInsertId();
            // Reflete a identidade gravada para o log sair com o registro completo.
            $this->recnum = $this->lastInsertId;
            (new Logger($this->conexao))->gravarLog('I', 'ctsecao', $this->lastInsertId, [], $this->current_record());
        } catch (PDOException $ex) {
            $this->error = $ex->getMessage();
            return false;
        }
        return true;
    }

    public function update(?int $id = null): bool
    {
        $id = $id ?? $this->recnum;
        try {
            $before = new CtsecaoModel($this->conexao);
            $before->find($id);
            $dadosAntes = $before->current_record();

            // codigo e recnum não entram no SET: codigo é imutável; recnum é controle do VDF
            $sql  = "UPDATE ctsecao SET
                        nome=?, ativo=?, aplic_direta=?, corte=?, estoque_mp=?,
                        nao_baixar_ficha=?, servicos=?, credito=?, recnum_superior=?,
                        ordem=?, credito_setor=?, preco_medio=?
                     WHERE recnum=?";
            // Campos texto: UTF-8 -> CP850 antes de gravar (ver Charset). Numéricos passam direto.
            $stmt = $this->conexao->prepare($sql);
            $stmt->bindValue(1,  Charset::toDb($this->nome));
            $stmt->bindValue(2,  Charset::toDb($this->ativo));
            $stmt->bindValue(3,  Charset::toDb($this->aplic_direta));
            $stmt->bindValue(4,  Charset::toDb($this->corte));
            $stmt->bindValue(5,  Charset::toDb($this->estoque_mp));
            $stmt->bindValue(6,  Charset::toDb($this->nao_baixar_ficha));
            $stmt->bindValue(7,  Charset::toDb($this->servicos));
            $stmt->bindValue(8,  $this->credito);
            $stmt->bindValue(9,  $this->recnum_superior);
            $stmt->bindValue(10, $this->ordem);
            $stmt->bindValue(11, $this->credito_setor);
            $stmt->bindValue(12, Charset::toDb($this->preco_medio));
            $stmt->bindValue(13, $id, PDO::PARAM_INT);
            $stmt->execute();

            $this->find($id);
            (new Logger($this->conexao))->gravarLog('U', 'ctsecao', $id, $dadosAntes, $this->current_record());
        } catch (PDOException $ex) {
            $this->error = $ex->getMessage();
            return false;
        }
        return true;
    }

    public function delete(int $id): bool
    {
        try {
            $this->find($id);
            $dadosAntes = $this->current_record();

            $stmt = $this->conexao->prepare("DELETE FROM ctsecao WHERE recnum=?");
            $stmt->bindValue(1, $id, PDO::PARAM_INT);
            $stmt->execute();

            (new Logger($this->conexao))->gravarLog('D', 'ctsecao', $id, $dadosAntes);
        } catch (PDOException $ex) {
            $this->error = $ex->getMessage();
            return false;
        }
        return true;
    }
}
