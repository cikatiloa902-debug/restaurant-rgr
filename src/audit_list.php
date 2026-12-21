<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function getAuditList(
    string $search = '',
    string $role = '',
    string $action = '',
    string $from = '',
    string $to = '',
    int $page = 1
): array {
    $pdo = db();
    $where = [];
    $params = [];
    $perPage = 10;

    $search = trim($search);

    if ($search !== '') {
        $where[] = 'LOCATE(:search, user_name) > 0';
        $params['search'] = $search;
    }

    if ($role !== '') {
        if (!in_array($role, ['admin', 'waiter', 'client'], true)) {
            throw new InvalidArgumentException();
        }

        $where[] = 'user_role = :role';
        $params['role'] = $role;
    }

    if ($action !== '') {
        $where[] = '`action` = :action';
        $params['action'] = $action;
    }

    $kyiv = new DateTimeZone('Europe/Kyiv');
    $utc = new DateTimeZone('UTC');

    foreach (['from' => $from, 'to' => $to] as $key => $value) {
        if ($value === '') {
            continue;
        }

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $value,
            $kyiv
        );

        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException();
        }

        if ($key === 'from') {
            $where[] = 'created_at >= :date_from';
            $params['date_from'] = $date
                ->setTimezone($utc)
                ->format('Y-m-d H:i:s');
        } else {
            $where[] = 'created_at < :date_to';
            $params['date_to'] = $date
                ->modify('+1 day')
                ->setTimezone($utc)
                ->format('Y-m-d H:i:s');
        }
    }

    if ($from !== '' && $to !== '' && $from > $to) {
        throw new InvalidArgumentException();
    }

    $condition = $where
        ? ' WHERE ' . implode(' AND ', $where)
        : '';

    $countStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM audit_log' . $condition
    );

    $countStmt->execute($params);

    $total = (int) $countStmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $perPage;

    $sql = "SELECT audit_id, user_id, user_name,
                   user_role, `action`, section,
                   record_id, created_at
            FROM audit_log"
            . $condition
            . " ORDER BY audit_id DESC
                LIMIT $perPage OFFSET $offset";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$row) {
        $date = new DateTimeImmutable(
            $row['created_at'],
            $utc
        );

        $row['local_time'] = $date
            ->setTimezone($kyiv)
            ->format('d.m.Y H:i:s');
    }

    unset($row);

    return [
        'rows' => $rows,
        'total' => $total,
        'page' => $page,
        'pages' => $pages,
        'perPage' => $perPage
    ];
}