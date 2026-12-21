<?php
declare(strict_types=1);

function getAnalytics(
    ?string $from = null,
    ?string $to = null
): array {
    $user = currentUser();

    if (!$user || $user['role'] !== 'admin') {
        throw new RuntimeException('Access denied');
    }

    foreach ([$from, $to] as $date) {
        if ($date !== null && $date !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

            if (!$parsed || $parsed->format('Y-m-d') !== $date) {
                throw new InvalidArgumentException('Invalid date');
            }
        }
    }

    if ($from && $to && $from > $to) {
        throw new InvalidArgumentException('Invalid date range');
    }

    $pdo = db();

    $orders = $pdo->query(
        "SELECT
            COUNT(*) AS total,
            COUNT(CASE WHEN order_status = 'new' THEN 1 END) AS new_count,
            COUNT(CASE WHEN order_status = 'preparing' THEN 1 END) AS preparing,
            COUNT(CASE WHEN order_status = 'completed' THEN 1 END) AS completed,
            COUNT(CASE WHEN order_status = 'cancelled' THEN 1 END) AS cancelled
         FROM `order`"
    )->fetch(PDO::FETCH_ASSOC);

    $conditions = [];
    $params = [];

    if ($from) {
        $conditions[] = 'transaction_date >= :date_from';
        $params['date_from'] = $from;
    }

    if ($to) {
        $conditions[] = 'transaction_date <= :date_to';
        $params['date_to'] = $to;
    }

    $where = $conditions
        ? ' WHERE ' . implode(' AND ', $conditions)
        : '';

    $stmt = $pdo->prepare(
        "SELECT
            COUNT(*) AS payment_count,
            COUNT(DISTINCT order_id) AS paid_orders,
            COALESCE(SUM(amount), 0) AS revenue,
            COALESCE(
                ROUND(SUM(amount) /
                NULLIF(COUNT(DISTINCT order_id), 0), 2), 0
            ) AS average_check,
            COALESCE(MIN(amount), 0) AS minimum_payment,
            COALESCE(MAX(amount), 0) AS maximum_payment
         FROM `transaction`" . $where
    );

    $stmt->execute($params);
    $payments = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare(
        "SELECT
            transaction_date,
            COUNT(*) AS payment_count,
            SUM(amount) AS revenue
         FROM `transaction`" . $where . "
         GROUP BY transaction_date
         ORDER BY transaction_date DESC"
    );

    $stmt->execute($params);
    $dailyRevenue = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $topFood = $pdo->query(
        "SELECT f.name, COUNT(*) AS total
         FROM order_item oi
         JOIN food f ON f.food_id = oi.food_id
         JOIN `order` o ON o.order_id = oi.order_id
         WHERE o.order_status = 'completed'
         GROUP BY f.food_id, f.name
         ORDER BY total DESC, f.name, f.food_id
         LIMIT 5"
    )->fetchAll(PDO::FETCH_ASSOC);

    $topDrinks = $pdo->query(
        "SELECT d.name, COUNT(*) AS total
         FROM order_item oi
         JOIN drink d ON d.drink_id = oi.drink_id
         JOIN `order` o ON o.order_id = oi.order_id
         WHERE o.order_status = 'completed'
         GROUP BY d.drink_id, d.name
         ORDER BY total DESC, d.name, d.drink_id
         LIMIT 5"
    )->fetchAll(PDO::FETCH_ASSOC);

    $tables = $pdo->query(
        "SELECT table_number, COUNT(*) AS total
         FROM reservation
         GROUP BY table_number
         ORDER BY total DESC, table_number"
    )->fetchAll(PDO::FETCH_ASSOC);

    $clients = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM `user`
         WHERE role = 'client'"
    )->fetchColumn();

    $reservations = (int) $pdo->query(
        "SELECT COUNT(*) FROM reservation"
    )->fetchColumn();

    return [
        'orders' => $orders,
        'payments' => $payments,
        'dailyRevenue' => $dailyRevenue,
        'topFood' => $topFood,
        'topDrinks' => $topDrinks,
        'tables' => $tables,
        'clients' => $clients,
        'reservations' => $reservations
    ];
}