<?php

declare(strict_types=1);

namespace App\Service\DD\Base;

class Filtros
{
    private const PREFIXES = ['<PPFC>', '<PPFI>', '<PPFT>', '<PPFE>'];

    private function detectPrefix(string $valor): string
    {
        foreach (self::PREFIXES as $prefix) {
            if (str_contains($valor, $prefix)) return $prefix;
        }
        return '<PPFC>';
    }

    public function sql(string $nome, string $valor): string
    {
        $prefix = $this->detectPrefix($valor);

        return match ($prefix) {
            '<PPFE>' => " = :$nome",
            default  => " like :$nome",
        };
    }

    public function parametro(string $valor): string
    {
        $prefix = $this->detectPrefix($valor);
        $clean  = str_replace($prefix, '', $valor);

        return match ($prefix) {
            '<PPFI>' => "$clean%",
            '<PPFT>' => "%$clean",
            '<PPFE>' => $clean,
            default  => "%$clean%",
        };
    }
}
