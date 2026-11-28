<?php
declare(strict_types=1);

require_once __DIR__ . '/_rules.php';

switch ($_SERVER['REQUEST_METHOD']) {

    // GET: View definitions
    case 'GET':

        $word_id = (int)($_GET['word_id'] ?? 0);

        if ($word_id <= 0) {
            json_out(['error' => 'Valid word_id is required.'], 422);
        }

        $user = current_user();

        // Check whether the word exists.
        $stmt = db()->prepare(
            "SELECT word_id, submitted_by, status
             FROM words
             WHERE word_id = ?"
        );

        $stmt->execute([$word_id]);
        $word = $stmt->fetch();

        if (!$word) {
            json_out(['error' => 'Word not found.'], 404);
        }

        // Public users can only view approved words.
        if (!$user) {

            if ($word['status'] !== 'approved') {
                json_out([
                    'error' => 'Word not found or not approved.'
                ], 404);
            }

        // Contributors can view approved words
        // and their own pending words.
        } elseif ($user['role'] === 'contributor') {

            $is_own_pending =
                (int)$word['submitted_by'] === (int)$user['user_id']
                && $word['status'] === 'pending';

            if ($word['status'] !== 'approved' && !$is_own_pending) {
                json_out([
                    'error' => 'Word not found or not approved.'
                ], 404);
            }
        }

        // Moderators can view definitions for any existing word.
        $stmt = db()->prepare(
            "SELECT
                definition_id,
                word_id,
                part_of_speech,
                english_definition,
                filipino_definition,
                created_at
             FROM definitions
             WHERE word_id = ?
             ORDER BY definition_id ASC"
        );

        $stmt->execute([$word_id]);

        json_out([
            'message' => 'Definitions retrieved successfully.',
            'definitions' => $stmt->fetchAll()
        ]);
        break;


    // POST: Add a definition
    case 'POST':

        $user = require_contributor();
        $data = json_in();

        $word_id = (int)($data['word_id'] ?? 0);
        $part_of_speech = trim((string)($data['part_of_speech'] ?? ''));
        $english_definition = trim((string)($data['english_definition'] ?? ''));
        $filipino_definition = trim((string)($data['filipino_definition'] ?? ''));

        if ($word_id <= 0) {
            json_out(['error' => 'Valid word_id is required.'], 422);
        }

        if (
            $part_of_speech === '' ||
            $english_definition === '' ||
            $filipino_definition === ''
        ) {
            json_out([
                'error' => 'All definition fields are required.'
            ], 422);
        }

        // Contributors can add definitions only to their own pending words.
        $word = require_word_owner($word_id, $user);

        $stmt = db()->prepare(
            "INSERT INTO definitions
                (word_id, part_of_speech, english_definition, filipino_definition)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->execute([
            $word_id,
            $part_of_speech,
            $english_definition,
            $filipino_definition
        ]);

        json_out([
            'message' => 'Definition added successfully.',
            'definition_id' => (int)db()->lastInsertId(),
            'word_id' => $word_id
        ], 201);
        break;


    default:
        json_out([
            'error' => 'Method not allowed. Use GET or POST.'
        ], 405);
}
