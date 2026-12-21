<?php

declare(strict_types=1);

function canAccess(string $role, string $section, string $action): bool
{
    if ($role === 'admin') {
        return true;
    }

    $permissions = [
        'waiter' => [
            'orders' => ['list', 'create', 'edit', 'confirm', 'delete'],
            'order-items' => ['list', 'create', 'edit', 'confirm', 'delete'],
            'reservations' => ['list', 'create', 'edit', 'confirm', 'delete'],
            'food' => ['list'],
            'drinks' => ['list']
        ],

        'client' => [
            'food' => ['list'],
            'drinks' => ['list']
        ]
    ];

    return isset($permissions[$role][$section])
        && in_array($action, $permissions[$role][$section], true);
}