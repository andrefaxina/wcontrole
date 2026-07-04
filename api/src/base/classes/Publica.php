<?php

declare(strict_types=1);

namespace App\Base;

use App\Service\Classes\Retorno;
use App\Service\DB\Conexao;

/**
 * Base para endpoints públicos autenticados por API_KEY (sem JWT).
 * Use em rotas que precisam apenas de uma chave fixa de aplicação.
 */
class Publica
{
    public bool    $getOff            = false;
    public bool    $postOff           = false;
    public bool    $noValidateService = false;
    public bool    $noConect          = false;
    public mixed   $tokenData         = null;
    public ?array  $postData          = null;
    public array   $parametros        = [];
    public Conexao $conexao;
    public ?string $service           = null;

    public function __construct()
    {
        $this->conexao = new Conexao();
    }

    public function formatarResposta(Retorno $retorno): array
    {
        $data = json_decode(json_encode($retorno), true);
        if (empty($data['Paging']))   unset($data['Paging']);
        if (empty($data['Errors']))   unset($data['Errors']);
        if (empty($data['Messages'])) unset($data['Messages']);
        return $data;
    }

    public function iniciar(): Retorno
    {
        $retorno = new Retorno();

        $headers = getallheaders() ?: [];
        $token = $headers['Authorization']
              ?? $headers['authorization']
              ?? $_SERVER['HTTP_AUTHORIZATION']
              ?? '';

        if ($token === '') {
            $retorno->setRespostaNegativa("Token não informado!");
            return $retorno;
        }

        if (str_starts_with($token, 'Bearer ')) {
            $token = substr($token, 7);
        }

        if ($token !== API_KEY) {
            $retorno->setRespostaNegativa("Token inválido");
            return $retorno;
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method !== 'GET' && $this->getOff) {
            $retorno->setRespostaNegativa("Verbo não permitido!");
            return $retorno;
        }

        $this->parametros = $_GET;
        if (!empty($this->parametros['service'])) {
            $this->service = $this->parametros['service'];
        }

        if (!$this->service && !$this->noValidateService) {
            $retorno->setRespostaNegativa("Service não informado!");
            return $retorno;
        }

        if (!$this->noConect) {
            $retorno = $this->conexao->iniciar();
            if (!$retorno->success) return $retorno;
        }

        $retorno->setRespostaPositiva();
        return $retorno;
    }
}
