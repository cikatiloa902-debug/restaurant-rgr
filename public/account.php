<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/client.php';

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true
]);

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');

$currentUser = currentUser();

if (!$currentUser) {
    header('Location: /login.php', true, 303);
    exit;
}

if ($currentUser['role'] !== 'client') {
    http_response_code(403);
    exit('Доступ заборонено.');
}

$tab = $_GET['tab'] ?? 'orders';

if (!in_array($tab, ['orders', 'reservations'], true)) {
    http_response_code(404);
    exit('Сторінку не знайдено.');
}

$isOrders = $tab === 'orders';

$title = $isOrders
    ? 'Мої замовлення'
    : 'Мої бронювання';

$rows = $isOrders
    ? clientOrders()
    : clientReservations();

?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> | Ресторан</title>
    <link rel="stylesheet" href="/style.css?v=rgr1">

    <style>
        .account-top {
            max-width:1120px;
            margin:0 auto;
            padding:18px 0;
            display:flex;
            justify-content:space-between;
            align-items:center;
            flex-wrap:wrap;
            gap:15px;
        }

        .account-logo {
            font-family:Georgia,serif;
            font-size:30px;
            font-weight:bold;
            color:#244b3b;
            text-decoration:none;
        }

        .account-user {
            display:flex;
            align-items:center;
            flex-wrap:wrap;
            gap:14px;
        }

        .account-user form {
            margin:0;
        }

        .account-role {
            background:#e6f2e9;
            color:#244b3b;
            padding:6px 14px;
            border-radius:20px;
            font-size:14px;
        }

        .account-content {
            max-width:1120px;
            margin:32px auto;
        }

        .account-card {
            background:white;
            border:1px solid #e0e4df;
            border-radius:12px;
            overflow:auto;
            margin-top:20px;
        }

        .account-empty {
            padding:42px 20px;
            text-align:center;
            color:#59675f;
        }

        .account-count {
            padding:18px 20px;
            font-weight:bold;
        }

        .account-card table {
            width:100%;
            border-collapse:collapse;
        }

        .account-card th,
        .account-card td {
            padding:16px 20px;
            text-align:left;
            border-bottom:1px solid #e0e4df;
        }

        .account-card th {
            background:#eef1ec;
        }

        @media (max-width:1160px) {
            .account-top,
            .account-content {
                margin-left:16px;
                margin-right:16px;
            }
        }
    </style>
</head>

<body>

<header class="site-header">

    <div class="account-top">

        <a class="account-logo" href="/">
            Ресторан
        </a>

        <div class="account-user">

            <strong>
                <?= h($currentUser['first_name']
                    . ' ' . $currentUser['last_name']) ?>
            </strong>

            <span class="account-role">
                Клієнт
            </span>

            <form method="post" action="/logout.php">
                <input type="hidden" name="csrf"
                       value="<?= h(csrfToken()) ?>">

                <button class="button" type="submit">
                    Вийти
                </button>
            </form>

        </div>
    </div>

    <nav aria-label="Розділи">
        <a href="/?section=food">Страви</a>

        <a href="/?section=drinks">Напої</a>

        <a href="/account.php?tab=orders"
           class="<?= $isOrders ? 'active' : '' ?>">
            Мої замовлення
        </a>

        <a href="/account.php?tab=reservations"
           class="<?= !$isOrders ? 'active' : '' ?>">
            Мої бронювання
        </a>
    </nav>

</header>

<main class="account-content">

    <h1><?= h($title) ?></h1>

    <p>
        <?= $isOrders
            ? 'Історія ваших замовлень та їхні статуси.'
            : 'Інформація про ваші бронювання столиків.' ?>
    </p>

    <div class="account-card">

        <div class="account-count">
            Записів: <?= count($rows) ?>
        </div>

        <?php if (!$rows): ?>

            <div class="account-empty">
                <?= $isOrders
                    ? 'У вас поки немає замовлень.'
                    : 'У вас поки немає бронювань.' ?>
            </div>

        <?php else: ?>

            <table>
                <thead>
                    <tr>
                        <?php if ($isOrders): ?>
                            <th>№ замовлення</th>
                            <th>Статус</th>
                        <?php else: ?>
                            <th>№ бронювання</th>
                            <th>Дата</th>
                            <th>Номер столика</th>
                        <?php endif; ?>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <?php if ($isOrders): ?>

                                <td>
                                    <?= (int)$row['order_id'] ?>
                                </td>

                                <td>
                                    <?php
$status = $row['order_status'];
$statusLabels = [
    'new' => 'Нове',
    'preparing' => 'Готується',
    'completed' => 'Виконано',
    'cancelled' => 'Скасовано',
];
?>
<span class="badge" data-state="<?= h($status) ?>">
    <?= h($statusLabels[$status] ?? $status) ?>
</span>
                                </td>

                            <?php else: ?>

                                <td>
                                    <?= (int)$row['reservation_id'] ?>
                                </td>

                                <td>
                                    <?= h(date('d.m.Y',
                                        strtotime($row['reserved_date']))) ?>
                                </td>

                                <td>
                                    <?= (int)$row['table_number'] ?>
                                </td>

                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>

    </div>

</main>
</body>
</html>