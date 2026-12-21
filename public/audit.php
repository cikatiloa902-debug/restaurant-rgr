<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/audit_list.php';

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

if ($currentUser['role'] !== 'admin') {
    require __DIR__ . '/../src/forbidden.php';
    exit;
}

function auditEscape($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

$roles = [
    'admin' => 'Адміністратор',
    'waiter' => 'Офіціант',
    'client' => 'Клієнт'
];

$actions = [
    'login' => 'Вхід',
    'logout' => 'Вихід',
    'create' => 'Додавання',
    'update' => 'Редагування',
    'delete' => 'Видалення',
    'export' => 'Експорт CSV',
    'denied' => 'Відмова в доступі'
];

$sections = [
    'clients' => 'Користувачі',
    'chefs' => 'Кухарі',
    'specialties' => 'Спеціалізації',
    'notifications' => 'Сповіщення',
    'payments' => 'Оплати',
    'auth' => 'Авторизація',
    'orders' => 'Замовлення',
    'order-items' => 'Позиції замовлень',
    'reservations' => 'Бронювання',
    'food' => 'Страви',
    'drinks' => 'Напої',
    'analytics' => 'Аналітика',
    'users' => 'Користувачі',
    'audit' => 'Журнал дій'
];

$filters = [];
$error = false;

foreach (['search', 'role', 'action', 'from', 'to'] as $key) {
    $value = $_GET[$key] ?? '';

    if (!is_string($value)) {
        $error = true;
        $value = '';
    }

    $filters[$key] = trim($value);
}

$page = filter_input(
    INPUT_GET,
    'page',
    FILTER_VALIDATE_INT
) ?: 1;

$data = [
    'rows' => [],
    'total' => 0,
    'page' => 1,
    'pages' => 1
];

try {
    if (
        $error ||
        ($filters['action'] !== '' &&
        !isset($actions[$filters['action']]))
    ) {
        throw new InvalidArgumentException();
    }

    $data = getAuditList(
        $filters['search'],
        $filters['role'],
        $filters['action'],
        $filters['from'],
        $filters['to'],
        $page
    );
} catch (InvalidArgumentException $e) {
    $error = true;
}

function auditPageUrl(array $filters, int $page): string
{
    $filters['page'] = $page;

    return '/audit.php?' . http_build_query($filters);
}
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Журнал дій | Ресторан</title>

    <link rel="stylesheet" href="/style.css?v=rgr1">

    <style>
        body {
            background: #faf9f7;
            color: #243d32;
            font-family: "Segoe UI", Arial, sans-serif;
            margin: 0;
        }

        .audit-wrap {
            max-width: 1160px;
            margin: 35px auto;
            padding: 0 22px;
        }

        .audit-wrap h1 {
            font-family: Georgia, serif;
            color: #214b39;
            font-size: 38px;
            margin: 14px 0 8px;
        }

        .audit-subtitle {
            color: #65736c;
            margin-bottom: 28px;
        }

        .audit-filters {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 14px;
            padding: 20px;
            background: white;
            border: 1px solid #dfe5df;
            border-radius: 15px;
            margin-bottom: 22px;
        }

        .audit-filters label {
            display: flex;
            flex-direction: column;
            gap: 7px;
            font-size: 14px;
            font-weight: 600;
        }

        .audit-filters input,
        .audit-filters select {
            box-sizing: border-box;
            min-height: 42px;
            padding: 9px 12px;
            border: 1px solid #aab7af;
            border-radius: 8px;
            background: white;
            font-size: 14px;
            color: #263c30;
        }

        .audit-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            min-height: 42px;
            padding: 10px 17px;
            background: #214b39;
            color: white;
            border: 1px solid #214b39;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
            cursor: pointer;
        }

        .audit-btn:hover {
            background: #163829;
            color: white;
        }

        .audit-secondary {
            background: white;
            color: #214b39;
        }

        .audit-card {
            background: white;
            border: 1px solid #dfe5df;
            border-radius: 15px;
            overflow: hidden;
        }

        .audit-count {
            padding: 18px 20px;
            font-weight: 700;
        }

        .audit-scroll {
            overflow-x: auto;
        }

        .audit-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .audit-table th {
            background: #eef2eb;
            color: #214b39;
        }

        .audit-table th,
        .audit-table td {
            text-align: left;
            padding: 15px 14px;
            border-bottom: 1px solid #e4e9e4;
            white-space: nowrap;
        }

        .audit-table tbody tr:hover {
            background: #f7faf7;
        }

        .audit-badge {
            display: inline-block;
            padding: 5px 11px;
            border-radius: 18px;
            font-size: 13px;
            font-weight: 600;
            background: #edf0f2;
            color: #46515c;
        }

        .event-login,
        .event-create {
            background: #dcf6e9;
            color: #146443;
        }

        .event-logout {
            background: #eef0f3;
            color: #53606b;
        }

        .event-update,
        .event-export {
            background: #e3efff;
            color: #1855a0;
        }

        .event-delete,
        .event-denied {
            background: #fde2e6;
            color: #a62438;
        }

        .audit-pagination {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 14px;
            padding: 16px 20px;
        }

        .audit-error {
            background: #fde8eb;
            color: #a62438;
            padding: 15px;
            margin-bottom: 18px;
            border-radius: 10px;
        }

        .audit-empty {
            text-align: center !important;
            padding: 35px !important;
            color: #65736c;
        }

        .audit-note {
            margin-top: 18px;
            font-size: 13px;
            color: #65736c;
        }

        @media (max-width: 650px) {
            .audit-wrap h1 {
                font-size: 30px;
            }

            .audit-filters label,
            .audit-filters input,
            .audit-filters select {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<main class="audit-wrap">

    <a href="/">&larr; На головну</a>

    <h1>Журнал дій</h1>

    <p class="audit-subtitle">
        Історія дій користувачів системи
    </p>

    <form method="get" class="audit-filters">

        <label>
            Користувач
            <input type="search"
                   name="search"
                   maxlength="150"
                   placeholder="Ім'я або прізвище"
                   value="<?= auditEscape($filters['search']) ?>">
        </label>

        <label>
            Роль
            <select name="role">
                <option value="">Усі ролі</option>

                <?php foreach ($roles as $key => $label): ?>
                    <option value="<?= auditEscape($key) ?>"
                        <?= $filters['role'] === $key
                            ? 'selected' : '' ?>>
                        <?= auditEscape($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Дія
            <select name="action">
                <option value="">Усі дії</option>

                <?php foreach ($actions as $key => $label): ?>
                    <option value="<?= auditEscape($key) ?>"
                        <?= $filters['action'] === $key
                            ? 'selected' : '' ?>>
                        <?= auditEscape($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Дата від
            <input type="date"
                   name="from"
                   value="<?= auditEscape($filters['from']) ?>">
        </label>

        <label>
            Дата до
            <input type="date"
                   name="to"
                   value="<?= auditEscape($filters['to']) ?>">
        </label>

        <button class="audit-btn" type="submit">
            Застосувати
        </button>

        <a class="audit-btn audit-secondary"
           href="/audit.php">
            Скинути
        </a>

    </form>

    <?php if ($error): ?>

        <div class="audit-error">
            Некоректні параметри фільтрації.
            Перевірте введені дані.
        </div>

    <?php else: ?>

        <section class="audit-card">

            <div class="audit-count">
                Знайдено записів: <?= (int)$data['total'] ?>
            </div>

            <div class="audit-scroll">

                <table class="audit-table">
                    <thead>
                        <tr>
                            <th>№</th>
                            <th>Дата та час</th>
                            <th>Користувач</th>
                            <th>Роль</th>
                            <th>Дія</th>
                            <th>Розділ</th>
                            <th>ID запису</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (!$data['rows']): ?>
                        <tr>
                            <td colspan="7" class="audit-empty">
                                Записів не знайдено.
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($data['rows'] as $row): ?>

                        <tr>
                            <td>
                                <strong>
                                    <?= (int)$row['audit_id'] ?>
                                </strong>
                            </td>

                            <td>
                                <?= auditEscape($row['local_time']) ?>
                            </td>

                            <td>
                                <?= auditEscape($row['user_name']) ?>
                            </td>

                            <td>
                                <?= auditEscape(
                                    $roles[$row['user_role']]
                                    ?? $row['user_role']
                                ) ?>
                            </td>

                            <td>
                                <span class="audit-badge event-<?= auditEscape($row['action']) ?>">
                                    <?= auditEscape(
                                        $actions[$row['action']]
                                        ?? $row['action']
                                    ) ?>
                                </span>
                            </td>

                            <td>
                                <?= auditEscape(
                                    $sections[$row['section']]
                                    ?? $row['section']
                                ) ?>
                            </td>

                            <td>
                                <?= $row['record_id'] === null
                                    ? '&mdash;'
                                    : (int)$row['record_id'] ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>
                </table>

            </div>

            <div class="audit-pagination">

                <?php if ($data['page'] > 1): ?>

                    <a class="audit-btn audit-secondary"
                       href="<?= auditEscape(
                           auditPageUrl($filters, $data['page'] - 1)
                       ) ?>">
                        &larr; Попередня
                    </a>

                <?php endif; ?>

                <span>
                    Сторінка <?= (int)$data['page'] ?>
                    з <?= (int)$data['pages'] ?>
                </span>

                <?php if ($data['page'] < $data['pages']): ?>

                    <a class="audit-btn audit-secondary"
                       href="<?= auditEscape(
                           auditPageUrl($filters, $data['page'] + 1)
                       ) ?>">
                        Наступна &rarr;
                    </a>

                <?php endif; ?>

            </div>

        </section>

    <?php endif; ?>

    <p class="audit-note">
        Час відображається за київським часовим поясом.
        Журнал доступний лише адміністратору.
    </p>

</main>

</body>
</html>