<?php

declare(strict_types=1);

namespace App\Base;

use App\Config\Config;
use App\Service\Classes\FileLogger;
use App\Service\Classes\JWT;
use App\Service\Classes\Retorno;
use App\Service\DB\Conexao;

class Basico
{
    public bool    $getOff           = false;
    public bool    $postOff          = false;
    public bool    $noValidateToken  = false;
    public bool    $noValidateService = false;
    public bool    $noConect         = false;
    public mixed   $tokenData        = null;
    public ?array  $postData         = null;
    public array   $parametros       = [];
    public Conexao $conexao;
    public ?string $service          = null;
    public bool    $autenticado      = true;

    public function __construct()
    {
        $this->conexao = new Conexao();
    }

    public function formatarResposta(Retorno $retorno): array
    {
        $data = json_decode(json_encode($retorno), true);

        // Ponto único: todos os handlers passam por aqui antes de responder.
        // Toda exception em Errors é gravada no arquivo de log diário (fora do
        // webroot), SEMPRE — em dev e em produção, para o histórico nunca faltar.
        // O detalhe técnico (SQL/estrutura do banco) só vai para o cliente em dev;
        // em produção é removido da resposta (já está no arquivo).
        if (!empty($data['Errors'])) {
            $metodo  = $_SERVER['REQUEST_METHOD'] ?? 'CLI';
            $uri     = $_SERVER['REQUEST_URI']    ?? '';
            $service = $this->service ? " service={$this->service}" : '';
            $logger  = new FileLogger();
            foreach ($data['Errors'] as $erro) {
                $logger->gravar("{$metodo} {$uri}{$service} :: {$data['details']} :: " . ($erro['Msg'] ?? ''));
            }

            if (!Config::debug()) {
                $data['Errors'] = [];
            }
        }

        if (empty($data['Paging']))   unset($data['Paging']);
        if (empty($data['Errors']))   unset($data['Errors']);
        if (empty($data['Messages'])) unset($data['Messages']);
        return $data;
    }

    public function iniciar(): Retorno
    {
        $retorno = new Retorno();

        // Token validation
        if (!$this->noValidateToken) {
            $headers = getallheaders() ?: [];
            // Header names are case-insensitive; getallheaders() may vary by server
            $token = $headers['Authorization']
                  ?? $headers['authorization']
                  ?? $_SERVER['HTTP_AUTHORIZATION']
                  ?? '';

            if ($token === '') {
                $this->autenticado = false;
                $retorno->setRespostaNegativa("Token não informado!");
                return $retorno;
            }

            if (str_starts_with($token, 'Bearer ')) {
                $token = substr($token, 7);
            }

            $jwt = new JWT();
            try {
                $this->tokenData = $jwt->decode($token, $jwt->chave, ['HS256']);
            } catch (\Exception $ex) {
                $this->autenticado = false;
                $retorno->setRespostaNegativa("Falha ao decodificar token", $ex->getMessage());
                return $retorno;
            }
        }

        // Parse request data
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if ($method === 'GET') {
            if ($this->getOff) {
                $retorno->setRespostaNegativa("GET não habilitado nesta rota!");
                return $retorno;
            }
        } elseif ($method === 'POST') {
            if ($this->postOff) {
                $retorno->setRespostaNegativa("POST não habilitado nesta rota!");
                return $retorno;
            }
            $this->postData = json_decode(file_get_contents('php://input'), true);
            if ($this->postData === null) {
                $retorno->setRespostaNegativa("Falha ao decodificar os dados enviados!");
                return $retorno;
            }
        } else {
            $retorno->setRespostaNegativa("Verbo não permitido!");
            return $retorno;
        }

        // Saco único de parâmetros: rota + query string ($_GET), sobrescritos pelo
        // corpo JSON (postData). Assim qualquer service lê de um só lugar,
        // independente do verbo ou de onde o cliente enviou o dado.
        $body             = is_array($this->postData) ? $this->postData : [];
        $this->parametros = array_merge($_GET, $body);

        if (!empty($this->parametros['service'])) {
            $this->service = $this->parametros['service'];
        }

        if (!$this->service && !$this->noValidateService) {
            $retorno->setRespostaNegativa("Service não informado!");
            return $retorno;
        }

        // DB connection
        if (!$this->noConect) {
            $retorno = $this->conexao->iniciar();
            if (!$retorno->success) return $retorno;
        }

        $retorno->setRespostaPositiva();
        return $retorno;
    }
}
