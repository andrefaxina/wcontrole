<?php

declare(strict_types=1);

namespace App\Service;

use App\Service\Classes\Retorno;

/**
 * Controle de acesso por JSON FIXO (service/data/menusistema.json), substituindo
 * as tabelas menusistema + rota do sistema modelo (poper). Simula a saída do
 * controleacesso do poper, no formato que o frontend espera:
 *
 *   menu        -> árvore { id, type('M'|'O'), icon, title, items[] | route, routeId }
 *   permissoes  -> lista plana { id: md5(rota), rota, descricao }
 *   notificacoes-> contador (0 por enquanto)
 *
 * O gate de rota do frontend compara md5(nomeDaRota) contra permissoes[].id
 * (PHP md5() == CryptoJS.MD5().toString()). Itens com "administrador": true só
 * entram para usuários cujo nível está em NIVEIS_ADMIN.
 */
class ServiceControleAcesso
{
    private const ARQUIVO = __DIR__ . '/data/menusistema.json';

    /** Níveis (gvmuser.nivel) tratados como administrador. */
    private const NIVEIS_ADMIN = ['ADMIN'];

    /** @param object|null $user payload do token (->id, ->nome, ->nivel) */
    public function getDados(?object $user): Retorno
    {
        $retorno = new Retorno();

        $def = $this->carregar();
        if ($def === null) {
            $retorno->setRespostaNegativa(
                "Falha ao carregar o controle de acesso",
                "JSON ausente ou inválido: " . self::ARQUIVO
            );
            return $retorno;
        }

        $admin      = $this->isAdmin($user);
        $permissoes = [];
        $menu       = $this->construirMenu($def['menu'] ?? [], $admin, $permissoes);

        // Rotas liberadas que não aparecem no menu (telas de detalhe, etc.)
        foreach (($def['rotas'] ?? []) as $r) {
            if (!empty($r['administrador']) && !$admin) continue;
            $this->addPermissao($permissoes, (string) ($r['rota'] ?? ''), (string) ($r['descricao'] ?? ($r['rota'] ?? '')));
        }

        $retorno->setRespostaPositiva([
            'menu'         => $menu,
            'permissoes'   => array_values($permissoes),
            'notificacoes' => 0,
        ]);
        return $retorno;
    }

    private function isAdmin(?object $user): bool
    {
        $nivel = strtoupper((string) ($user->nivel ?? ''));
        return in_array($nivel, self::NIVEIS_ADMIN, true);
    }

    private function carregar(): ?array
    {
        if (!is_file(self::ARQUIVO)) return null;
        $data = json_decode((string) file_get_contents(self::ARQUIVO), true);
        return is_array($data) ? $data : null;
    }

    /**
     * Monta o menu no formato do frontend e acumula as permissões (por referência).
     * Módulo ('M') sem nenhum filho liberado é omitido.
     *
     * @param array<int,array> $itens
     * @param array<string,array> $permissoes
     * @return array<int,array>
     */
    private function construirMenu(array $itens, bool $admin, array &$permissoes): array
    {
        usort($itens, fn(array $a, array $b): int => ((int) ($a['ordem'] ?? 0)) <=> ((int) ($b['ordem'] ?? 0)));

        $resultado = [];
        foreach ($itens as $item) {
            if (!empty($item['administrador']) && !$admin) continue;

            if (($item['tipo'] ?? 'O') === 'M') {
                $filhos = $this->construirMenu($item['itens'] ?? [], $admin, $permissoes);
                if (!$filhos) continue;
                $resultado[] = [
                    'id'    => (string) ($item['id'] ?? ''),
                    'type'  => 'M',
                    'icon'  => (string) ($item['icone'] ?? ''),
                    'title' => (string) ($item['descricao'] ?? ''),
                    'items' => $filhos,
                ];
                continue;
            }

            $rota = ltrim((string) ($item['rota'] ?? ''), '/');
            if ($rota === '') continue;
            $descricao = (string) ($item['descricao'] ?? $rota);
            $this->addPermissao($permissoes, $rota, $descricao);
            $resultado[] = [
                'id'      => (string) ($item['id'] ?? $rota),
                'type'    => 'O',
                'icon'    => (string) ($item['icone'] ?? ''),
                'title'   => $descricao,
                'route'   => '/' . $rota,
                'routeId' => md5($rota),
            ];
        }
        return $resultado;
    }

    /** @param array<string,array> $permissoes */
    private function addPermissao(array &$permissoes, string $rota, string $descricao): void
    {
        $rota = ltrim($rota, '/');
        if ($rota === '') return;
        $id = md5($rota);
        $permissoes[$id] = ['id' => $id, 'rota' => $rota, 'descricao' => $descricao];
    }
}
