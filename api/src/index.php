<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Config\Config;
use App\Middleware\CorsMiddleware;
use App\Handler\AutenticacaoHandler;
use App\Handler\ControleAcessoHandler;
use App\Handler\ContaHandler;
use App\Handler\CtsecaoHandler;
use Slim\Factory\AppFactory;

// Load env vars and define DB/JWT constants
Config::load(__DIR__ . '/..');

date_default_timezone_set('America/Bahia');
error_reporting(E_ERROR | E_WARNING | E_PARSE);

$app = AppFactory::create();

$app->addRoutingMiddleware();
// displayErrorDetails só liga com APP_DEBUG=true (dev). Em produção fica false
// por padrão, para não vazar stack trace / detalhe de banco na resposta.
$app->addErrorMiddleware(Config::debug(), true, true);
$app->add(new CorsMiddleware());

// Preflight CORS: única rota que responde ao método OPTIONS (catch-all)
$app->options('/{routes:.*}', function ($request, $response) {
    return $response;
});

// Verbos aceitos pelas rotas reais (OPTIONS fica só na catch-all acima para
// não conflitar com o FastRoute). O dispatch real é feito por ?service=... .
$verbos = ['GET', 'POST', 'PUT', 'DELETE', 'PATCH'];

// ── Rotas públicas (sem JWT) ──────────────────────────────────────────────────
$app->map($verbos, '/autenticacao', AutenticacaoHandler::class);

// ── Rotas protegidas (JWT validado dentro de Basico::iniciar) ─────────────────
$app->map($verbos, '/empresa[/{idconta:[0-9]+}]', ContaHandler::class);
$app->map($verbos, '/ctsecao[/{codigo:[0-9]+}]', CtsecaoHandler::class);
$app->map($verbos, '/controleacesso',        ControleAcessoHandler::class);
// Alias consumido pelo middleware de permissão do frontend (getDados).
$app->map($verbos, '/servicecontroleacesso', ControleAcessoHandler::class);

$app->run();
