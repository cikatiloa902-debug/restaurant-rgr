<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function logAudit(
    PDO $pdo,
    array $user,
    string $action,
    string $section,
    ?int $recordId = null
): void {
    $name = trim(
        $user['first_name'] . ' ' .
        $user['last_name']
    );

    $stmt = $pdo->prepare(
        "INSERT INTO audit_log
        (
            user_id,
            user_name,
            user_role,
            `action`,
            section,
            record_id,
            created_at
        )
        VALUES
        (
            :user_id,
            :user_name,
            :user_role,
            :action,
            :section,
            :record_id,
            UTC_TIMESTAMP()
        )"
    );

    $stmt->execute([
        'user_id' => $user['user_id'],
        'user_name' => $name,
        'user_role' => $user['role'],
        'action' => $action,
        'section' => $section,
        'record_id' => $recordId
    ]);
}


function auditedQuery(
    string $sql,
    array $params,
    array $actor,
    string $action,
    string $section,
    ?int $recordId = null
): PDOStatement {
    $pdo = db();

    if (!in_array($action, ['create', 'update', 'delete'], true)) {
        throw new InvalidArgumentException('Invalid audit action.');
    }

    $ownsTransaction = !$pdo->inTransaction();

    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $statement = query($sql, $params);

        if ($statement->rowCount() > 0) {
            if ($action === 'create') {
                $newId = (int)$pdo->lastInsertId();

                $recordId = $newId > 0
                    ? $newId
                    : $recordId;
            }

            logAudit(
                $pdo,
                $actor,
                $action,
                $section,
                $recordId
            );
        }

        if ($ownsTransaction) {
            $pdo->commit();
        }

        return $statement;

    } catch (Throwable $exception) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}
