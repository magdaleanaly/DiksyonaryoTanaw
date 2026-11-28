<?php
require_once __DIR__ . '/_auth.php';

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_out(['error' => 'Method not allowed. Use GET.'], 405);
}

// Check if the user is logged in
$user = auth_required();

// Return the current user's information
json_out([
    'message' => 'User authenticated successfully.',
    'user' => $user
]);
