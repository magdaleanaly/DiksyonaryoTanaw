<?php
declare(strict_types=1);

require_once __DIR__ . '/_rules.php';

switch ($_SERVER['REQUEST_METHOD']) {

    // GET: View example sentences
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

        // Moderators can view examples for any existing word.
        $stmt = db()->prepare(
            "SELECT
                example_id,
                word_id,
                sentence,
                translation,
                created_at
             FROM example_sentences
             WHERE word_id = ?
             ORDER BY example_id ASC"
        );

        $stmt->execute([$word_id]);

        json_out([
            'message' => 'Example sentences retrieved successfully.',
            'examples' => $stmt->fetchAll()
        ]);
        break;


    // POST: Add an example sentence
    case 'POST':

        $user = require_contributor();
        $data = json_in();

        $word_id = (int)($data['word_id'] ?? 0);
        $sentence = trim((string)($data['sentence'] ?? ''));
        $translation = trim((string)($data['translation'] ?? ''));

        if ($word_id <= 0) {
            json_out(['error' => 'Valid word_id is required.'], 422);
        }

        if ($sentence === '' || $translation === '') {
            json_out([
                'error' => 'Sentence and translation are required.'
            ], 422);
        }

        // Contributors can add examples only to their own pending words.
        $word = require_word_owner($word_id, $user);

        $stmt = db()->prepare(
            "INSERT INTO example_sentences
                (word_id, sentence, translation)
             VALUES (?, ?, ?)"
        );

        $stmt->execute([
            $word_id,
            $sentence,
            $translation
        ]);

        json_out([
            'message' => 'Example sentence added successfully.',
            'example_id' => (int)db()->lastInsertId(),
            'word_id' => $word_id
        ], 201);
        break;


    default:
        json_out([
            'error' => 'Method not allowed. Use GET or POST.'
        ], 405);
}
