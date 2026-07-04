<?php

declare(strict_types=1);

namespace App\Service\Classes;

/**
 * Tradução de charset entre o banco e a aplicação.
 *
 * As tabelas vêm do Visual DataFlex (modo caractere) e gravam texto em CP850
 * (codepage OEM do DOS), embora as colunas estejam DECLARADAS como `latin1` no
 * MySQL. O desktop VDF continua lendo/gravando esses bytes em CP850, então a API
 * precisa falar a MESMA codepage byte-a-byte — senão um corrompe o acento do
 * outro (ex.: "Ç" = 0x80 em CP850, mas 0xC7 em CP1252/"latin1").
 *
 * Por isso a conexão usa `SET NAMES latin1` (pass-through dos bytes crus, sem o
 * MySQL transcodificar) e a tradução CP850 <-> UTF-8 é feita aqui, no PHP:
 *   - leitura  (banco  -> app/front): toApp() = CP850 -> UTF-8
 *   - gravação (front  -> banco)    : toDb()  = UTF-8  -> CP850 (//TRANSLIT)
 *
 * `//TRANSLIT` rebaixa graciosamente o que não existe em CP850 (ex.: "—" -> "-"):
 * limitação inerente a conviver com o desktop CP850.
 */
final class Charset
{
    /** Codepage real gravada pelo desktop VDF nas colunas (apesar do "latin1"). */
    private const DB_ENCODING = 'CP850';

    /** Banco -> aplicação: bytes CP850 viram string UTF-8. */
    public static function toApp(?string $valor): ?string
    {
        if ($valor === null || $valor === '') return $valor;
        $convertido = iconv(self::DB_ENCODING, 'UTF-8', $valor);
        return $convertido === false ? $valor : $convertido;
    }

    /** Aplicação -> banco: string UTF-8 vira bytes CP850 (transliterando o que faltar). */
    public static function toDb(?string $valor): ?string
    {
        if ($valor === null || $valor === '') return $valor;
        $convertido = iconv('UTF-8', self::DB_ENCODING . '//TRANSLIT', $valor);
        return $convertido === false ? $valor : $convertido;
    }

    /**
     * Converte (CP850 -> UTF-8) todos os valores string de uma linha vinda do banco.
     * Numéricos/null passam intactos (dígitos ASCII são idênticos nas duas codepages).
     * Aceita tanto FETCH_OBJ (object) quanto FETCH_ASSOC (array).
     */
    public static function rowToApp(object|array $row): object|array
    {
        if (is_object($row)) {
            foreach (get_object_vars($row) as $k => $v) {
                if (is_string($v)) $row->$k = self::toApp($v);
            }
            return $row;
        }
        foreach ($row as $k => $v) {
            if (is_string($v)) $row[$k] = self::toApp($v);
        }
        return $row;
    }

    /** Aplica rowToApp() em uma lista de linhas (resultado de fetchAll). */
    public static function rowsToApp(array $linhas): array
    {
        foreach ($linhas as $i => $linha) {
            $linhas[$i] = self::rowToApp($linha);
        }
        return $linhas;
    }
}
