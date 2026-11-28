<?php

declare(strict_types=1);

require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'Method not allowed. Use POST.'], 405);
}

$data = json_in();

$username = trim((string)($data['username'] ?? ''));
$password = (string)($data['password'] ?? '');

if ($username === '' || $password === '') {
    json_out(['error' => 'Username and password are required.'], 422);
}

$stmt = db()->prepare(
    "SELECT user_id, full_name, username, email, password_hash, role
     FROM users
     WHERE username = ? OR email = ?
     LIMIT 1"
);

$stmt->execute([$username, $username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    json_out(['error' => 'Invalid username or password.'], 401);
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['user_id'];

unset($user['password_hash']);

json_out([
    'message' => 'Login successful.',
    'user' => $user
]);
