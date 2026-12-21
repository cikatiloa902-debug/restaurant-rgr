<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/audit.php';

function loginUser(string $email, string $password): bool
{
    $stmt = db()->prepare(
        "SELECT user_id, first_name, last_name,
                email, password, `role`
         FROM `user`
         WHERE email = :email
         LIMIT 1"
    );

    $stmt->execute(['email' => trim($email)]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['user_id'] = (int) $user['user_id'];

    try {
        logAudit(db(), $user, 'login', 'auth');
    } catch (Throwable $e) {
        error_log('Audit login failed.');
    }

    return true;
}

function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare(
        "SELECT user_id, first_name, last_name, email, `role`
         FROM `user`
         WHERE user_id = :id"
    );

    $stmt->execute(['id' => $_SESSION['user_id']]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function hasRole(array $roles): bool
{
    $user = currentUser();

    return $user !== null
        && in_array($user['role'], $roles, true);
}

function logoutUser(): void
{

    try {
        $user = currentUser();

        if ($user !== null) {
            logAudit(db(), $user, 'logout', 'auth');
        }
    } catch (Throwable $e) {
        error_log('Audit logout failed.');
    }

    $_SESSION = [];
    session_destroy();
}
