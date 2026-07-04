<?php

declare(strict_types=1);

namespace App\Service\Classes;

class ServiceMenu
{
    private Menu $menu;

    public function __construct()
    {
        $this->menu = new Menu();
    }

    public function addMenuPrincipal(string $id, string $icon, string $title): void
    {
        $this->menu->addMenuItem($id, 'M', $icon, $title);
    }

    public function addOpcaoMenu(string $parentId, string $id, string $title, string $route): void
    {
        $this->menu->addSubItem($parentId, $id, 'O', '', $title, $id, $route);
    }

    public function addSubMenu(string $parentId, string $id, string $title, array $items): void
    {
        $subMenu = ['id' => $id, 'type' => 'M', 'icon' => '', 'title' => $title, 'items' => []];
        foreach ($items as $item) {
            $subMenu['items'][] = [
                'id'      => $item[0] ?? '',
                'type'    => 'O',
                'icon'    => '',
                'title'   => $item[0] ?? '',
                'routeId' => $item[0] ?? '',
                'route'   => $item[1] ?? '',
            ];
        }
        $this->menu->addSubMenu($parentId, $subMenu);
    }

    public function getMenu(): array
    {
        return $this->menu->menu;
    }

    public function getPermissoes(array $menu): array
    {
        $permissoes = [];
        foreach ($menu as $item) {
            if (isset($item['route']))  $permissoes[] = $item['route'];
            if (!empty($item['items'])) {
                foreach ($item['items'] as $sub) {
                    if (isset($sub['route'])) $permissoes[] = $sub['route'];
                    if (!empty($sub['items'])) {
                        foreach ($sub['items'] as $leaf) {
                            if (isset($leaf['route'])) $permissoes[] = $leaf['route'];
                        }
                    }
                }
            }
        }
        return array_values(array_unique($permissoes));
    }
}
