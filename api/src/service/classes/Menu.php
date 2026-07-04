<?php

declare(strict_types=1);

namespace App\Service\Classes;

class Menu
{
    public array $menu = [];

    public function addMenuItem(string $id, string $type, string $icon, string $title, ?string $routeId = null, ?string $route = null): void
    {
        $item = ['id' => $id, 'type' => $type, 'icon' => $icon, 'title' => $title];

        if ($type === 'O' && $routeId && $route) {
            $item['routeId'] = $routeId;
            $item['route']   = $route;
        } elseif ($type === 'M') {
            $item['items'] = [];
        }

        $this->menu[] = $item;
    }

    public function addSubItem(string $parentId, string $id, string $type, string $icon, string $title, ?string $routeId = null, ?string $route = null): void
    {
        $subItem = ['id' => $id, 'type' => $type, 'icon' => $icon, 'title' => $title];

        if ($type === 'O' && $routeId && $route) {
            $subItem['routeId'] = $routeId;
            $subItem['route']   = $route;
        } elseif ($type === 'M') {
            $subItem['items'] = [];
        }

        foreach ($this->menu as &$item) {
            if ($item['id'] === $parentId && isset($item['items'])) {
                $item['items'][] = $subItem;
                return;
            }
        }
    }

    public function addSubMenu(string $parentId, array $subItem): void
    {
        foreach ($this->menu as &$item) {
            if ($item['id'] === $parentId && isset($item['items'])) {
                $item['items'][] = $subItem;
                return;
            }
        }
    }
}
