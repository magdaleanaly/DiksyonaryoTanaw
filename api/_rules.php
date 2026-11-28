<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';

// Only contributors can submit new words
function require_contributor(): array {

    return require_role(['contributor']);
}

// Only moderators can review submissions
function require_moderator(): array {

    return require_role(['moderator']);
}

// Contributors can edit only their own pending words

function require_word_owner(int $word_id, array $user): array {

    $stmt = db()->prepare(
        "SELECT word_id, submitted_by, status
         FROM words
         WHERE word_id = ?"
    );

    $stmt->execute([$word_id]);
    $word = $stmt->fetch();

    if (!$word) {
        json_out([
            'error' => 'Word not found.'
        ], 404);
    }

    // Moderators can edit any existing word.
    if ($user['role'] === 'moderator') {
        return $word;
    }

    // Only contributors can use this editing permission.
    if ($user['role'] !== 'contributor') {
        json_out([
            'error' => 'Forbidden. You do not have permission.'
        ], 403);
    }

    // Check ownership.
    if ((int)$word['submitted_by'] !== (int)$user['user_id']) {
        json_out([
            'error' => 'You can only edit your own submissions.'
        ], 403);
    }

    // Check pending status.
    if ($word['status'] !== 'pending') {
        json_out([
            'error' => 'Only pending words can be edited.'
        ], 409);
    }

    return $word;
}


// Check whether a word is approved
function require_approved_word(int $word_id): array {

    $stmt = db()->prepare(
        "SELECT word_id, dialect_word, status
         FROM words
         WHERE word_id = ? AND status = 'approved'"
    );

    $stmt->execute([$word_id]);

    $word = $stmt->fetch();

    if (!$word) {
        json_out([
            'error' => 'Word not found or not approved.'
        ], 404);
    }

    return $word;
}
