<?php

declare(strict_types=1);

namespace App\Handler;

use App\Base\Basico;
use App\Service\ServiceAutenticacao;
use App\Service\Classes\Retorno;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AutenticacaoHandler
{
    public function __invoke(Request $request, Response $response, array $args): Response
    {
        $basico                    = new Basico();
        $basico->noValidateToken   = true;
        $basico->getOff            = true;
        $resposta                  = $basico->iniciar();

        if (!$resposta->success) {
            return $this->json($response, $basico->formatarResposta($resposta));
        }

        $service  = new ServiceAutenticacao($basico->conexao->cursor);
        $method   = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        $resposta = match ($basico->service) {
            'login' => $service->login(
                           $method === 'POST'
                               ? ($basico->postData['conta'] ?? '')
                               : ($basico->parametros['conta'] ?? ''),
                           $method === 'POST'
                               ? ($basico->postData['usuario'] ?? '')
                               : ($basico->parametros['usuario'] ?? ''),
                           $method === 'POST'
                               ? ($basico->postData['senha'] ?? '')
                               : ($basico->parametros['senha'] ?? '')
                       ),
            default => $this->serviceNotFound(),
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
