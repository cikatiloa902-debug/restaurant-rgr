<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function clientOrders(): array
{
    $user = currentUser();

    if (!$user || $user['role'] !== 'client') {
        throw new RuntimeException('Access denied');
    }

    $stmt = db()->prepare(
        "SELECT order_id, order_status
         FROM `order`
         WHERE user_id = :user_id
         ORDER BY order_id DESC"
    );

    $stmt->execute([
        'user_id' => $user['user_id']
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function clientReservations(): array
{
    $user = currentUser();

    if (!$user || $user['role'] !== 'client') {
        throw new RuntimeException('Access denied');
    }

    $stmt = db()->prepare(
        "SELECT reservation_id,
                reserved_date,
                table_number
         FROM reservation
         WHERE user_id = :user_id
         ORDER BY reserved_date DESC,
                  reservation_id DESC"
    );

    $stmt->execute([
        'user_id' => $user['user_id']
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}