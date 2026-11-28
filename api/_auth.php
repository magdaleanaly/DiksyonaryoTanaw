<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user(): ?array {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare(
        "SELECT user_id, full_name, username, email, role
         FROM users
         WHERE user_id = ?"
    );

    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function auth_required(): array {
    $user = current_user();

    if (!$user) {
        json_out(['error' => 'Unauthorized. Please log in.'], 401);
    }

    return $user;
}

function require_role(array $allowed_roles): array {
    $user = auth_required();

    if (!in_array($user['role'], $allowed_roles, true)) {
        json_out([
            'error' => 'Forbidden. You do not have permission.'
        ], 403);
    }

    return $user;
}
