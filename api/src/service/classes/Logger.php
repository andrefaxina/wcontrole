<?php

declare(strict_types=1);

namespace App\Service\Classes;

use PDO;
use PDOException;

class Logger
{
    public function __construct(private readonly PDO $cursor) {}

    /**
     * Grava a trilha de auditoria. O Model sempre passa os registros INTEIROS
     * (antes/depois); a política de "o que persistir" mora aqui, por ação:
     *   'I' (insert) → só dados_depois (o registro novo inteiro)
     *   'D' (delete) → só dados_antes  (o registro removido inteiro)
     *   'U' (update) → só os campos que mudaram, com valor antes e depois
     */
    public function gravarLog(string $acao, string $tabela, int $id, array $dadosAntes = [], array $dadosDepois = []): void
    {
        try {
            if ($acao === 'U') {
                [$dadosAntes, $dadosDepois] = $this->diff($dadosAntes, $dadosDepois);
            }

            $sql  = "INSERT INTO logsistema (acao, tabela, fk_registro, dados_antes, dados_depois, created)
                     VALUES (:acao, :tabela, :id, :antes, :depois, NOW())";
            $stmt = $this->cursor->prepare($sql);
            $stmt->bindValue(':acao',   $acao,                             PDO::PARAM_STR);
            $stmt->bindValue(':tabela', $tabela,                           PDO::PARAM_STR);
            $stmt->bindValue(':id',     $id,                               PDO::PARAM_INT);
            $stmt->bindValue(':antes',  $dadosAntes  ? json_encode($dadosAntes)  : null, PDO::PARAM_STR);
            $stmt->bindValue(':depois', $dadosDepois ? json_encode($dadosDepois) : null, PDO::PARAM_STR);
            $stmt->execute();
        } catch (PDOException) {
            // Log failures are non-fatal
        }
    }

    /**
     * Reduz os dois registros inteiros ao subconjunto que realmente mudou,
     * mantendo as mesmas chaves nos dois lados para a auditoria comparar
     * "campo X: de A para B". Campos imutáveis (recnum, codigo) e os que não
     * mudaram ficam de fora. Retorna [antesMudou, depoisMudou].
     */
    private function diff(array $antes, array $depois): array
    {
        $mudancasAntes  = [];
        $mudancasDepois = [];
        foreach ($depois as $campo => $valorDepois) {
            $valorAntes = $antes[$campo] ?? null;
            if ($valorAntes !== $valorDepois) {
                $mudancasAntes[$campo]  = $valorAntes;
                $mudancasDepois[$campo] = $valorDepois;
            }
        }
        return [$mudancasAntes, $mudancasDepois];
    }
}
