<?php

declare(strict_types=1);

namespace App\Service\DD\Base;

use PDO;

class Paginacao
{
    private function paging(int $limite, int $total, int $pagina): array
    {
        return [
            'totalData' => $total,
            'page'      => $pagina,
            'maxLimit'  => $limite,
            'offset'    => $this->offset($limite, $pagina),
            'totalPage' => (int) ceil($total / max(1, $limite)),
        ];
    }

    public function offset(int $limit, int $pagina): int
    {
        $pagina = max(0, $pagina - 1);
        return $pagina * $limit;
    }

    public function limite(int $limite, int $pagina): string
    {
        return " LIMIT " . $this->offset($limite, $pagina) . "," . $limite;
    }

    /**
     * Extrai a contagem total de uma coluna __total_count injetada via window function.
     * Substitui SQL_CALC_FOUND_ROWS + FOUND_ROWS() (depreciado no MySQL 8.0.17, removido no 8.4).
     *
     * Na query principal adicione: COUNT(*) OVER() AS __total_count
     * e remova SQL_CALC_FOUND_ROWS.
     */
    public function dadosWindowFunction(array &$resultado, int $limite, int $pagina): array
    {
        $total = 0;
        if (!empty($resultado)) {
            $total = (int) ($resultado[0]['__total_count'] ?? 0);
            foreach ($resultado as &$row) {
                unset($row['__total_count']);
            }
        }
        return $this->paging($limite, $total, $pagina);
    }

    /** @deprecated Use dadosWindowFunction() — FOUND_ROWS() foi removido no MySQL 8.4 */
    public function dados(PDO $cursor, int $limite, int $pagina): array
    {
        $stmt = $cursor->prepare("SELECT FOUND_ROWS()");
        $stmt->execute();
        $total = (int) $stmt->fetchColumn();
        return $this->paging($limite, $total, $pagina);
    }

    public function dadosPaginaUnica(int $rows): array
    {
        return $this->paging($rows, $rows, 1);
    }
}
