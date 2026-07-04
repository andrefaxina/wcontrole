<?php

declare(strict_types=1);

namespace App\Handler;

use App\Base\Basico;
use App\Service\ServiceControleAcesso;
use App\Service\Classes\Retorno;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ControleAcessoHandler
{
    public function __invoke(Request $request, Response $response, array $args): Response
    {
        $basico                     = new Basico();
        $basico->noValidateService  = true;  // service pode vir no corpo (getDados); default tratado abaixo
        $basico->noConect           = true;  // controle de acesso é JSON fixo, não usa banco
        $resposta                   = $basico->iniciar();

        if (!$resposta->success) {
            $status = $basico->autenticado ? 200 : 401;
            return $this->json($response, $basico->formatarResposta($resposta), $status);
        }

        // Usuário vem do token (Basico decodifica e popula tokenData->user).
        $user    = $basico->tokenData->user ?? null;
        $service = new ServiceControleAcesso();

        $resposta = match ($basico->service) {
            'getDados', null => $service->getDados($user),
            default          => $this->serviceNotFound(),
        };

        return $this->json($response, $basico->formatarResposta($resposta));
    }

    private function serviceNotFound(): Retorno
    {
        $r = new Retorno();
        $r->setRespostaNegativa("Service não encontrado!");
        return $r;
    }

    private function json(Response $response, array $data, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($data));
        return $response->withStatus($status);
    }
}
