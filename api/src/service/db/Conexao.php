<?php

declare(strict_types=1);

namespace App\Service\DB;

use App\Service\Classes\Retorno;
use PDO;
use PDOException;

class Conexao
{
    public ?PDO $cursor = null;
    public ?PDO $cursorInterno = null;
    public ?PDO $cursorNumerador = null;

    private function conectar(): Retorno
    {
        $retorno = new Retorno();
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_BASE,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_PERSISTENT => false,
                    PDO::ATTR_ERRMODE    => PDO::ERRMODE_EXCEPTION,
                ]
            );
            // O banco vem do Visual DataFlex: colunas DECLARADAS latin1, mas o
            // desktop grava os bytes em CP850 (OEM/DOS). `SET NAMES latin1` faz o
            // MySQL entregar/aceitar os bytes crus, SEM transcodificar — a tradução
            // CP850 <-> UTF-8 é feita no PHP (App\Service\Classes\Charset). Não trocar
            // por utf8mb4: o MySQL transcodificaria como CP1252 e corromperia os acentos
            // gravados pelo desktop (e vice-versa). Ver Charset.php.
            $pdo->exec("SET NAMES latin1");
            $retorno->setRespostaPositiva($pdo);
        } catch (PDOException $ex) {
            $retorno->setRespostaNegativa("Falha ao conectar no banco de dados!", $ex->getMessage());
        }
        return $retorno;
    }

    public function iniciar(): Retorno
    {
        $retorno = $this->conectar();
        if (!$retorno->success) return $retorno;
        $this->cursor = $retorno->Data;

        $retorno = $this->conectar();
        if (!$retorno->success) return $retorno;
        $this->cursorInterno = $retorno->Data;

        $retorno = $this->conectar();
        if (!$retorno->success) return $retorno;
        $this->cursorNumerador = $retorno->Data;

        $retorno->setRespostaPositiva();
        return $retorno;
    }
}
