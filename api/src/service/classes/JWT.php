<?php

declare(strict_types=1);

namespace App\Service\Classes;

use App\Config\Config;

class BeforeValidException extends \UnexpectedValueException {}
class ExpiredException extends \UnexpectedValueException {}
class SignatureInvalidException extends \UnexpectedValueException {}

class JWT
{
    public string $chave;

    const ASN1_INTEGER    = 0x02;
    const ASN1_SEQUENCE   = 0x10;
    const ASN1_BIT_STRING = 0x03;

    public static float $leeway = 0;
    public static ?int $timestamp = null;

    public static array $supported_algs = [
        'ES256' => ['openssl',   'SHA256'],
        'HS256' => ['hash_hmac', 'SHA256'],
        'HS384' => ['hash_hmac', 'SHA384'],
        'HS512' => ['hash_hmac', 'SHA512'],
        'RS256' => ['openssl',   'SHA256'],
        'RS384' => ['openssl',   'SHA384'],
        'RS512' => ['openssl',   'SHA512'],
    ];

    public function __construct()
    {
        $this->chave = Config::jwtSecret();
    }

    public static function decode(string $jwt, string $key, array $allowed_algs = []): object
    {
        $timestamp = static::$timestamp ?? time();

        if (empty($key)) throw new \InvalidArgumentException('Chave não informada');

        $tks = explode('.', $jwt);
        if (count($tks) !== 3) throw new \UnexpectedValueException('Número errado de segmentos');

        [$headb64, $bodyb64, $cryptob64] = $tks;

        $header  = static::jsonDecode(static::urlsafeB64Decode($headb64));
        $payload = static::jsonDecode(static::urlsafeB64Decode($bodyb64));
        $sig     = static::urlsafeB64Decode($cryptob64);

        if ($header === null)  throw new \UnexpectedValueException('Codificação de cabeçalho inválida');
        if ($payload === null) throw new \UnexpectedValueException('Codificação de dados inválida');
        if ($sig === false)    throw new \UnexpectedValueException('Codificação de assinatura inválida');

        if (empty($header->alg))                           throw new \UnexpectedValueException('Algoritmo não informado');
        if (empty(static::$supported_algs[$header->alg]))  throw new \UnexpectedValueException('Algoritmo não suportado');
        if (!in_array($header->alg, $allowed_algs, true))  throw new \UnexpectedValueException('Algoritmo não permitido');

        if ($header->alg === 'ES256') $sig = self::signatureToDER($sig);

        if (is_array($key) || $key instanceof \ArrayAccess) {
            if (!isset($header->kid))        throw new \UnexpectedValueException('Id da chave vazio');
            if (!isset($key[$header->kid]))  throw new \UnexpectedValueException('Id da chave inválido');
            $key = $key[$header->kid];
        }

        if (!static::verify("$headb64.$bodyb64", $sig, $key, $header->alg)) {
            throw new SignatureInvalidException('Falha na verificação da assinatura');
        }

        if (isset($payload->nbf) && $payload->nbf > ($timestamp + static::$leeway)) {
            throw new BeforeValidException('Token ainda não é válido');
        }
        if (isset($payload->iat) && $payload->iat > ($timestamp + static::$leeway)) {
            throw new BeforeValidException('Token emitido no futuro');
        }
        if (isset($payload->exp) && ($timestamp - static::$leeway) >= $payload->exp) {
            throw new ExpiredException('Token expirado');
        }

        return $payload;
    }

    public static function encode(array $payload, string $key, string $alg = 'HS256', ?string $keyId = null, ?array $head = null): string
    {
        $header = ['typ' => 'JWT', 'alg' => $alg];
        if ($keyId !== null) $header['kid'] = $keyId;
        if ($head !== null)  $header = array_merge($head, $header);

        $segments   = [];
        $segments[] = static::urlsafeB64Encode(static::jsonEncode($header));
        $segments[] = static::urlsafeB64Encode(static::jsonEncode($payload));

        $signing_input = implode('.', $segments);
        $segments[]    = static::urlsafeB64Encode(static::sign($signing_input, $key, $alg));

        return implode('.', $segments);
    }

    public static function sign(string $msg, string $key, string $alg = 'HS256'): string
    {
        if (empty(static::$supported_algs[$alg])) {
            throw new \DomainException('Algoritmo não suportado');
        }
        [$function, $algorithm] = static::$supported_algs[$alg];

        if ($function === 'hash_hmac') {
            return hash_hmac($algorithm, $msg, $key, true);
        }

        $signature = '';
        if (!openssl_sign($msg, $signature, $key, $algorithm)) {
            throw new \DomainException('OpenSSL não conseguiu assinar');
        }
        return $alg === 'ES256' ? self::signatureFromDER($signature, 256) : $signature;
    }

    private static function verify(string $msg, string $signature, string $key, string $alg): bool
    {
        if (empty(static::$supported_algs[$alg])) {
            throw new \DomainException('Algoritmo não suportado');
        }
        [$function, $algorithm] = static::$supported_algs[$alg];

        if ($function === 'openssl') {
            $success = openssl_verify($msg, $signature, $key, $algorithm);
            if ($success === 1)  return true;
            if ($success === 0)  return false;
            throw new \DomainException('OpenSSL error: ' . openssl_error_string());
        }

        return hash_equals(hash_hmac($algorithm, $msg, $key, true), $signature);
    }

    public static function jsonDecode(string $input): ?object
    {
        $obj = json_decode($input, false, 512, JSON_BIGINT_AS_STRING);
        if ($errno = json_last_error()) static::handleJsonError($errno);
        return $obj;
    }

    public static function jsonEncode(mixed $input): string
    {
        $json = json_encode($input);
        if ($errno = json_last_error()) static::handleJsonError($errno);
        return $json;
    }

    public static function urlsafeB64Decode(string $input): string
    {
        $remainder = strlen($input) % 4;
        if ($remainder) $input .= str_repeat('=', 4 - $remainder);
        return base64_decode(strtr($input, '-_', '+/'));
    }

    public static function urlsafeB64Encode(string $input): string
    {
        return str_replace('=', '', strtr(base64_encode($input), '+/', '-_'));
    }

    private static function handleJsonError(int $errno): void
    {
        $messages = [
            JSON_ERROR_DEPTH          => 'Maximum stack depth exceeded',
            JSON_ERROR_STATE_MISMATCH => 'Invalid or malformed JSON',
            JSON_ERROR_CTRL_CHAR      => 'Unexpected control character found',
            JSON_ERROR_SYNTAX         => 'Syntax error, malformed JSON',
            JSON_ERROR_UTF8           => 'Malformed UTF-8 characters',
        ];
        throw new \DomainException($messages[$errno] ?? 'Unknown JSON error: ' . $errno);
    }

    private static function signatureToDER(string $sig): string
    {
        [$r, $s] = str_split($sig, (int)(strlen($sig) / 2));
        $r = ltrim($r, "\x00");
        $s = ltrim($s, "\x00");
        if (ord($r[0]) > 0x7f) $r = "\x00" . $r;
        if (ord($s[0]) > 0x7f) $s = "\x00" . $s;
        return self::encodeDER(
            self::ASN1_SEQUENCE,
            self::encodeDER(self::ASN1_INTEGER, $r) .
            self::encodeDER(self::ASN1_INTEGER, $s)
        );
    }

    private static function encodeDER(int $type, string $value): string
    {
        $tag_header = ($type === self::ASN1_SEQUENCE) ? 0x20 : 0;
        return chr($tag_header | $type) . chr(strlen($value)) . $value;
    }

    private static function signatureFromDER(string $der, int $keySize): string
    {
        // Step past outer SEQUENCE container
        [$offset]      = self::readDER($der, 0);
        // Read r INTEGER, advance offset
        [$offset, $r]  = self::readDER($der, $offset);
        // Read s INTEGER
        [, $s]         = self::readDER($der, $offset);

        $r = ltrim($r, "\x00");
        $s = ltrim($s, "\x00");

        return str_pad($r, $keySize / 8, "\x00", STR_PAD_LEFT)
             . str_pad($s, $keySize / 8, "\x00", STR_PAD_LEFT);
    }

    private static function readDER(string $der, int $offset = 0): array
    {
        $pos         = $offset;
        $size        = strlen($der);
        $constructed = (ord($der[$pos]) >> 5) & 0x01;
        $type        = ord($der[$pos++]) & 0x1f;
        $len         = ord($der[$pos++]);

        if ($len & 0x80) {
            $n   = $len & 0x1f;
            $len = 0;
            while ($n-- && $pos < $size) {
                $len = ($len << 8) | ord($der[$pos++]);
            }
        }

        if ($type === self::ASN1_BIT_STRING) {
            $pos++;
            $data = substr($der, $pos, $len - 1);
            $pos += $len - 1;
        } elseif (!$constructed) {
            $data = substr($der, $pos, $len);
            $pos += $len;
        } else {
            $data = null;
        }

        return [$pos, $data];
    }
}
