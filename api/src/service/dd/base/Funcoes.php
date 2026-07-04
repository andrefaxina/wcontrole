<?php

declare(strict_types=1);

namespace App\Service\DD\Base;

use PDO;

class Funcoes
{
    public function gerarUUID(PDO $cursor): string
    {
        $stmt = $cursor->prepare("SELECT UUID() AS uuid");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_OBJ);
        return $row->uuid;
    }

    public function f_configValor(PDO $cursor, string $config): mixed
    {
        $sql  = "SELECT valor FROM config WHERE config = :config";
        $stmt = $cursor->prepare($sql);
        $stmt->bindValue(':config', $config, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_OBJ);
        return $row->valor ?? null;
    }

    public function curDateTime(): string
    {
        return (new \DateTime())->format('Y-m-d H:i:s');
    }
}
