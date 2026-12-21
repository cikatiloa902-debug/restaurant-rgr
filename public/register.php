<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/helpers.php';

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true
]);

$errors = [];
$firstName = '';
$lastName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = input($_POST, 'first_name');
    $lastName = input($_POST, 'last_name');
    $email = input($_POST, 'email');
    $password = input($_POST, 'password', false);
    $confirm = input($_POST, 'confirm', false);

    if (!validCsrf()) {
        $errors[] = 'Сесію завершено. Спробуйте ще раз.';
    }

    $pattern = "/^[\p{L}][\p{L}’' -]{0,49}$/u";

    if (!preg_match($pattern, $firstName)) {
        $errors[] = 'Введіть коректне ім’я.';
    }

    if (!preg_match($pattern, $lastName)) {
        $errors[] = 'Введіть коректне прізвище.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 100) {
        $errors[] = 'Некоректна електронна пошта.';
    }

    if (!preg_match('/^.{8,}$/us', $password)
        || strlen($password) > 72
        || str_contains($password, "\0")) {
        $errors[] = 'Пароль має містити щонайменше 8 символів і не перевищувати 72 байти.';
    }

    if ($password !== $confirm) {
        $errors[] = 'Паролі не збігаються.';
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare(
                "INSERT INTO `user`
                (first_name, last_name, email, password, `role`)
                VALUES (?, ?, ?, ?, 'client')"
            );

            $stmt->execute([
                $firstName,
                $lastName,
                $email,
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            $_SESSION['registration_success'] = true;
            header('Location: /login.php', true, 303);
            exit;

        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                $errors[] = 'Ця електронна пошта вже зареєстрована.';
            } else {
                $errors[] = 'Не вдалося створити обліковий запис.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>Реєстрація | Ресторан</title>
    <link rel="stylesheet" href="/style.css">
    <style>
        .register-page {
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #f7f8f5;
            padding: 24px;
        }
        .register-card {
            width: 100%;
            max-width: 460px;
            background: white;
            border: 1px solid #dce5df;
            border-radius: 18px;
            padding: 34px;
            box-shadow: 0 12px 40px #183c2910;
        }
        .register-card h1 {
            color: #214d36;
            text-align: center;
            margin: 0 0 8px;
        }
        .subtitle {
            text-align: center;
            color: #64736a;
            margin-bottom: 24px;
        }
        .register-card label {
            display: block;
            margin: 14px 0 6px;
            font-weight: 600;
        }
        .register-card input:not([type=hidden]) {
            width: 100%;
            padding: 11px;
        }
        .register-card button {
            width: 100%;
            margin-top: 24px;
            padding: 13px;
        }
        .register-footer {
            text-align: center;
            margin-top: 20px;
        }
    </style>
</head>
<body class="register-page">
<div class="register-card">

    <h1>Ресторан</h1>
    <p class="subtitle">Створення облікового запису</p>

    <?php foreach ($errors as $error): ?>
        <p class="notice error" role="alert">
            <?= h($error) ?>
        </p>
    <?php endforeach; ?>

    <form method="post">

        <input type="hidden" name="csrf"
               value="<?= h(csrfToken()) ?>">

        <label for="first_name">Ім’я</label>
        <input id="first_name" name="first_name"
               type="text" maxlength="50"
               placeholder="Введіть ім’я"
               autocomplete="given-name"
               value="<?= h($firstName) ?>" required>

        <label for="last_name">Прізвище</label>
        <input id="last_name" name="last_name"
               type="text" maxlength="50"
               placeholder="Введіть прізвище"
               autocomplete="family-name"
               value="<?= h($lastName) ?>" required>

        <label for="email">Електронна пошта</label>
        <input id="email" name="email"
               type="email" maxlength="100"
               placeholder="name@example.com"
               autocomplete="email"
               value="<?= h($email) ?>" required>

        <label for="password">Пароль</label>
        <input id="password" name="password"
               type="password" minlength="8"
               placeholder="Щонайменше 8 символів"
               autocomplete="new-password" required>

        <label for="confirm">Підтвердження пароля</label>
        <input id="confirm" name="confirm"
               type="password" minlength="8"
               placeholder="Повторіть пароль"
               autocomplete="new-password" required>

        <button class="button primary" type="submit">
            Зареєструватися
        </button>

    </form>

    <div class="register-footer">
        Уже маєте обліковий запис?
        <a href="/login.php">Увійти</a>
    </div>

</div>
</body>
</html>