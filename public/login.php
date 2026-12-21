<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/helpers.php';

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true
]);

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = input($_POST, 'email');
    $password = input($_POST, 'password', false);

    if (!validCsrf()) {
        $error = 'Сесію завершено. Спробуйте ще раз.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || $password === '') {
        $error = 'Введіть електронну пошту та пароль.';
    } elseif (loginUser($email, $password)) {
        header('Location: /', true, 303);
        exit;
    } else {
        $error = 'Неправильна електронна пошта або пароль.';
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>Вхід | Ресторан</title>
    <link rel="stylesheet" href="/style.css">
    <style>
        .login-page {
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #f7f8f5;
            padding: 24px;
        }
        .login-card {
            width: 100%;
            max-width: 430px;
            background: white;
            border: 1px solid #dce5df;
            border-radius: 18px;
            padding: 38px;
            box-shadow: 0 12px 40px #183c2910;
        }
        .login-card h1 {
            color: #214d36;
            text-align: center;
            margin: 0 0 8px;
        }
        .login-subtitle {
            text-align: center;
            color: #64736a;
            margin-bottom: 28px;
        }
        .login-card label {
            display: block;
            margin: 18px 0 7px;
            font-weight: 600;
        }
        .login-card input:not([type=hidden]) {
            width: 100%;
            padding: 12px;
        }
        .login-card button {
            width: 100%;
            margin-top: 24px;
            padding: 13px;
        }
        .login-footer {
            text-align: center;
            margin-top: 22px;
        }
    </style>
</head>
<body class="login-page">
    <div class="login-card">
        <h1>Ресторан</h1>
        <p class="login-subtitle">
            Вхід до системи
        </p>

        <?php if (!empty($_SESSION['registration_success'])): ?>
    <?php unset($_SESSION['registration_success']); ?>
    <div role="status" style="
        background:#e6f4ea;
        color:#175c37;
        border:1px solid #b9dfc5;
        border-radius:8px;
        padding:14px;
        margin-bottom:20px;
        font-size:15px;
        line-height:1.5;
        text-align:center;
    ">
        <strong>
        &#1056;&#1077;&#1108;&#1089;&#1090;&#1088;&#1072;&#1094;&#1110;&#1103;
        &#1087;&#1088;&#1086;&#1081;&#1096;&#1083;&#1072;
        &#1091;&#1089;&#1087;&#1110;&#1096;&#1085;&#1086;.
        </strong>
        <br>
        &#1058;&#1077;&#1087;&#1077;&#1088;
        &#1074;&#1080;
        &#1084;&#1086;&#1078;&#1077;&#1090;&#1077;
        &#1091;&#1074;&#1110;&#1081;&#1090;&#1080;
        &#1076;&#1086;
        &#1089;&#1080;&#1089;&#1090;&#1077;&#1084;&#1080;.
    </div>
<?php endif; ?>

<?php if ($error !== ''): ?>
            <p class="notice error" role="alert">
                <?= h($error) ?>
            </p>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf"
                   value="<?= h(csrfToken()) ?>">

            <label for="email">Електронна пошта</label>
            <input type="email" id="email" name="email"
                   placeholder="name@example.com"
                   value="<?= h($email) ?>"
                   autocomplete="username" required>

            <label for="password">Пароль</label>
            <input type="password" id="password"
                   name="password"
                   placeholder="Введіть пароль"
                   autocomplete="current-password"
                   required>

            <button class="button primary" type="submit">
                Увійти
            </button>
        </form>

        <div class="login-footer">
            Немає облікового запису?
            <a href="/register.php">Зареєструватися</a>
        </div>
    </div>
</body>
</html>