<?php
http_response_code(403);

try {
    require_once __DIR__ . '/audit.php';

    if (isset($currentUser) && is_array($currentUser)) {

        $auditScript = basename(
            $_SERVER['SCRIPT_FILENAME'] ?? ''
        );

        $auditSections = [
            'orders',
            'order-items',
            'reservations',
            'food',
            'drinks',
            'clients',
            'chefs',
            'specialties',
            'notifications',
            'payments'
        ];

        $deniedSection = match ($auditScript) {
            'analytics.php' => 'analytics',
            'audit.php' => 'audit',
            'index.php' => in_array(
                $section ?? '',
                $auditSections,
                true
            ) ? $section : 'unknown',
            default => 'unknown'
        };

        logAudit(
            db(),
            $currentUser,
            'denied',
            $deniedSection
        );
    }

} catch (Throwable $e) {
    error_log('Access denied audit failed.');
}

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 | Доступ заборонено</title>
    <link rel="stylesheet" href="/style.css?v=rgr1">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #f8f9f7;
            font-family: "Segoe UI", sans-serif;
        }
        .access-card {
            box-sizing: border-box;
            width: min(460px, 92vw);
            padding: 42px 30px;
            text-align: center;
            background: white;
            border: 1px solid #dfe5df;
            border-radius: 18px;
            box-shadow: 0 12px 35px #214b3910;
        }
        .access-code {
            font-size: 64px;
            font-weight: 700;
            color: #b83242;
            line-height: 1.2;
        }
        .access-card h1 {
            font-family: Georgia, serif;
            font-size: 30px;
            color: #214b39;
            margin: 18px 0 12px;
        }
        .access-card p {
            color: #606b64;
            margin-bottom: 28px;
            font-size: 16px;
        }
        .access-home {
            display: inline-block;
            background: #214b39;
            color: white;
            padding: 13px 26px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }
        .access-home:hover {
            background: #163829;
            color: white;
        }
    </style>
</head>
<body>
    <section class="access-card">
        <div class="access-code">403</div>
        <h1>Доступ заборонено</h1>
        <p>Недостатньо прав.</p>
        <a href="/" class="access-home">
            &larr; &#1053;&#1072; &#1075;&#1086;&#1083;&#1086;&#1074;&#1085;&#1091;
        </a>
    </section>
</body>
</html>