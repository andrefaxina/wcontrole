<?php

declare(strict_types=1);

namespace App\Handler;

use App\Base\Basico;
use App\Service\ServiceCtsecao;
use App\Service\Classes\Retorno;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class CtsecaoHandler
{
    public function __invoke(Request $request, Response $response, array $args): Response
    {
        // Merge route {codigo} param into $_GET so Basico::iniciar() picks it up
        if (!empty($args['codigo']) && empty($_GET['codigo'])) {
            $_GET['codigo'] = $args['codigo'];
        }

        $basico   = new Basico();
        $resposta = $basico->iniciar();

        if (!$resposta->success) {
            $status = $basico->autenticado ? 200 : 401;
            return $this->json($response, $basico->formatarResposta($resposta), $status);
        }

        $service  = new ServiceCtsecao($basico->conexao->cursor);
        $resposta = match ($basico->service) {
            'find'   => $service->find((int) ($basico->parametros['codigo'] ?? 0)),
            'list'   => $service->list($basico->parametros),
            'save'   => $service->save($basico->parametros['campos'] ?? []),
            'insert' => $service->insert($basico->parametros['campos'] ?? []),
            'update' => $service->update(
                            (int) ($basico->parametros['codigo'] ?? $basico->parametros['campos']['codigo'] ?? 0),
                            $basico->parametros['campos'] ?? []
                        ),
            'delete' => $service->delete((int) ($basico->parametros['codigo'] ?? 0)),
            default  => $this->serviceNotFound(),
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
