<?php

declare(strict_types=1);

namespace App\Service;

use App\Service\Classes\Charset;
use App\Service\Classes\JWT;
use App\Service\Classes\Retorno;
use PDO;
use PDOException;

class ServiceAutenticacao
{
    private const MAX_TENTATIVAS = 5;

    private const BLOQUEIO_MINUTOS = 15;

    private const TOKEN_TTL_SEGUNDOS = 8 * 3600;

    private const HASH_DUMMY = '$2y$10$usHv1Cw9Q1mQ0v8mGgkJ1u0E7sJWf0z0G8mJ8m5cP9oQ1n2r3s4u';
    #senha 123456 = $2y$10$iT1Ixa.yqkkP6CFfLd8ThuHhyNoldvIgJYpvpvlY3t7vBuuWqcFU2

    public function __construct(private readonly PDO $cursor) {}

    /** Equaliza tempo de resposta quando usuário/conta não existe (timing attack). */
    private function dummyVerify(string $senha): void
    {
        password_verify($senha, self::HASH_DUMMY);
    }

    /**
     * @param string $conta   Nome da conta
     * @param string $usuario Login do usuário
     * @param string $senha   Senha em texto plano
     */
    public function login(string $conta, string $usuario, string $senha): Retorno
    {
        $retorno = new Retorno();

        if ($conta === '') {
            $retorno->setRespostaNegativa("Conta não informada");
            return $retorno;
        }
        if ($usuario === '') {
            $retorno->setRespostaNegativa("Usuário não informado");
            return $retorno;
        }
        if ($senha === '') {
            $retorno->setRespostaNegativa("Senha não informada");
            return $retorno;
        }

        try {
            $sql = "SELECT 
                        usuario.idusuario, 
                        usuario.login, 
                        usuario.senha, 
                        usuario.nome as usuario_nome,
                        usuario.ativo as usuario_ativo,
                        conta.idconta, 
                        conta.nome as conta_nome,
                        conta.ativo as conta_ativo,
                        'admin' as nivel 
                    FROM usuario
                        INNER JOIN conta ON conta.idconta = usuario.fkconta
                    WHERE conta.nome = :conta
                        AND usuario.login = :usuario";

            $stmt = $this->cursor->prepare($sql);
            $stmt->bindValue(':conta', strtoupper($conta), PDO::PARAM_STR);
            $stmt->bindValue(':usuario', strtoupper($usuario), PDO::PARAM_STR);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_OBJ);

            if (!$row) {
                $this->dummyVerify($senha);
                $retorno->setRespostaNegativa("Dados de login inválido");
                return $retorno;
            }

            $idUsuario = (int) $row->idusuario;
            $idConta   = (int) $row->idconta;

            if ($row->conta_ativo !== 'S') {
                $this->dummyVerify($senha);
                $retorno->setRespostaNegativa("Conta inativa $row->conta_ativo");
                return $retorno;
            }

            if (!password_verify($senha, (string) $row->senha)) {
                $retorno->setRespostaNegativa("Usuário ou senha inválido");
                return $retorno;
            }

            if ($row->usuario_ativo !== 'S') {
                $retorno->setRespostaNegativa("Usuário inativo");
                return $retorno;
            }

            $novoHash = null;
            if (password_needs_rehash((string) $row->senha, PASSWORD_BCRYPT)) {
                $novoHash = password_hash($senha, PASSWORD_BCRYPT);
            }

            $user = [
                'idusuario' => $idUsuario,
                'idconta'   => $idConta,
                'nome'      => Charset::toApp($row->usuario_nome),
                'conta'     => Charset::toApp($row->conta_nome),
            ];
            $token = $this->gerarToken($user);

            $retorno->setRespostaPositiva([
                'user'  => $user,
                'token' => $token,
            ]);
        } catch (PDOException $ex) {
            $retorno->setRespostaNegativa("Falha ao efetuar login", $ex->getMessage());
        }
        return $retorno;
    }

    /**
     * Gera um JWT com idusuario e idconta no payload.
     *
     * @param array{idusuario:int,idconta:int,nome:string,conta:string} $user
     */
    private function gerarToken(array $user): string
    {
        $jwt     = new JWT();
        $now     = time();
        $payload = [
            'iat'       => $now,
            'exp'       => $now + self::TOKEN_TTL_SEGUNDOS,
            'dataexp'   => date('Y-m-d H:i:s', $now + self::TOKEN_TTL_SEGUNDOS),
            'idusuario' => $user['idusuario'],
            'idconta'   => $user['idconta'],
            'nome'      => $user['nome'],
            'conta'     => $user['conta'],
        ];

        return $jwt->encode($payload, $jwt->chave);
    }
}
