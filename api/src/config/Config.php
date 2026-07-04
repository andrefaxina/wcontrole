<?php

declare(strict_types=1);

namespace App\Config;

use Dotenv\Dotenv;

class Config
{
    public static function load(string $envDir): void
    {
        // Load .env file if present (local dev outside Docker)
        if (file_exists($envDir . '/.env')) {
            $dotenv = Dotenv::createImmutable($envDir);
            $dotenv->safeLoad();
        }

        // Define constants consumed by legacy classes (Conexao, Publica)
        self::define('DB_HOST',    $_ENV['DB_HOST']     ?? getenv('DB_HOST')     ?: 'localhost');
        self::define('DB_PORT',    $_ENV['DB_PORT']     ?? getenv('DB_PORT')     ?: '3306');
        self::define('DB_BASE',    $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: '');
        self::define('DB_USER',    $_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: '');
        self::define('DB_PASS',    $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: '');
        self::define('API_KEY',    $_ENV['API_KEY']     ?? getenv('API_KEY')     ?: '');
    }

    private static function define(string $name, mixed $value): void
    {
        if (!defined($name)) {
            define($name, $value);
        }
    }

    /**
     * Segredo de assinatura do JWT. FAIL-HARD: recusa segredo ausente, o
     * placeholder padrão e o valor que já vazou no .env.example versionado —
     * assim um deploy nunca sobe assinando token com segredo conhecido (qualquer
     * um forjaria um token válido). Gere um único por ambiente, fora do git:
     *   openssl rand -hex 32   (ou: php -r "echo bin2hex(random_bytes(32));")
     */
    public static function jwtSecret(): string
    {
        $secret = $_ENV['JWT_SECRET'] ?? getenv('JWT_SECRET') ?: '';

        $inseguros = [
            '',
            'change-me-in-production',
            // segredo comprometido (estava no .env.example do repositório):
            'd34fd15cd6cdf7029cc3fda88c33b4846d7482e1c598f0a012264e13921ef6d6',
        ];
        if (in_array($secret, $inseguros, true) || strlen($secret) < 32) {
            throw new \RuntimeException(
                'JWT_SECRET ausente ou inseguro. Defina um segredo forte e único no .env '
                . '(ex.: openssl rand -hex 32). Nunca reutilize o valor do .env.example.'
            );
        }

        return $secret;
    }

    /** Detalhes técnicos de erro só aparecem na resposta quando APP_DEBUG=true (dev). */
    public static function debug(): bool
    {
        return filter_var($_ENV['APP_DEBUG'] ?? getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOL);
    }
}
