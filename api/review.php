<?php
declare(strict_types=1);

require_once __DIR__ . '/_rules.php';

switch ($_SERVER['REQUEST_METHOD']) {

    // GET: View pending submissions
    case 'GET':

        $user = require_moderator();

        $stmt = db()->prepare(
            "SELECT
                w.word_id,
                w.dialect_word,
                w.submitted_by,
                u.full_name AS submitted_by_name,
                w.status,
                w.created_at
             FROM words w
             INNER JOIN users u
                ON u.user_id = w.submitted_by
             WHERE w.status = 'pending'
             ORDER BY w.created_at ASC"
        );

        $stmt->execute();

        json_out([
            'message' => 'Pending submissions retrieved successfully.',
            'words' => $stmt->fetchAll()
        ]);
        break;


    // PUT: Approve or reject a submission
    case 'PUT':

        $user = require_moderator();
        $data = json_in();

        $word_id = (int)($data['word_id'] ?? 0);
        $status = trim((string)($data['status'] ?? ''));

        if ($word_id <= 0) {
            json_out([
                'error' => 'Valid word_id is required.'
            ], 422);
        }

        if (!in_array($status, ['approved', 'rejected'], true)) {
            json_out([
                'error' => 'Status must be approved or rejected.'
            ], 422);
        }

        // Check if the word exists.
        $stmt = db()->prepare(
            "SELECT word_id, status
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

        // Only pending submissions can be reviewed.
        if ($word['status'] !== 'pending') {
            json_out([
                'error' => 'Only pending submissions can be reviewed.'
            ], 409);
        }

        // Update the word's review status.
        $stmt = db()->prepare(
            "UPDATE words
             SET status = ?,
                 reviewed_by = ?,
                 reviewed_at = CURRENT_TIMESTAMP
             WHERE word_id = ?"
        );

        $stmt->execute([
            $status,
            $user['user_id'],
            $word_id
        ]);

        json_out([
            'message' => 'Word ' . $status . ' successfully.',
            'word_id' => $word_id,
            'status' => $status,
            'reviewed_by' => (int)$user['user_id']
        ]);
        break;


    default:
        json_out([
            'error' => 'Method not allowed. Use GET or PUT.'
        ], 405);
}
