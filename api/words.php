<?php
declare(strict_types=1);

require_once __DIR__ . '/_rules.php';

switch ($_SERVER['REQUEST_METHOD']) {

    // ==========================================
    // GET: VIEW WORDS
    // ==========================================
    case 'GET':

        $user = current_user();
        $search = trim($_GET['search'] ?? '');

        $sql = "
            SELECT DISTINCT
                w.word_id,
                w.dialect_word,
                w.submitted_by,
                w.status,
                w.reviewed_by,
                w.reviewed_at,
                w.created_at
            FROM words w
            WHERE 1 = 1
        ";

        $params = [];

        // Public users can only see approved words.
        if (!$user) {

            $sql .= " AND w.status = 'approved'";

        } elseif ($user['role'] === 'contributor') {

            // Contributors can see approved words
            // and their own pending submissions.
            $sql .= "
                AND (
                    w.status = 'approved'
                    OR (
                        w.status = 'pending'
                        AND w.submitted_by = ?
                    )
                )
            ";

            $params[] = $user['user_id'];

        } elseif ($user['role'] !== 'moderator') {

            json_out([
                'error' => 'Forbidden. You do not have permission.'
            ], 403);
        }

        // Search dialect words and their definitions.
        if ($search !== '') {

            $sql .= "
                AND (
                    w.dialect_word LIKE ?
                    OR EXISTS (
                        SELECT 1
                        FROM definitions d
                        WHERE d.word_id = w.word_id
                        AND (
                            d.english_definition LIKE ?
                            OR d.filipino_definition LIKE ?
                        )
                    )
                )
            ";

            $keyword = '%' . $search . '%';

            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
        }

        $sql .= " ORDER BY w.dialect_word ASC";

        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        json_out([
            'message' => 'Words retrieved successfully.',
            'words' => $stmt->fetchAll()
        ]);

        break;


    // ==========================================
    // POST: SUBMIT NEW WORD
    // ==========================================
    case 'POST':

        // Only contributors can submit words.
        $user = require_contributor();

        $data = json_in();

        $dialect_word = trim(
            (string)($data['dialect_word'] ?? '')
        );

        // Validate required field.
        if ($dialect_word === '') {
            json_out([
                'error' => 'Dialect word is required.'
            ], 422);
        }

        // Validate maximum length.
        if (mb_strlen($dialect_word) > 100) {
            json_out([
                'error' => 'Dialect word must not exceed 100 characters.'
            ], 422);
        }

        // New words are always pending.
        // The contributor cannot approve their own submission.
        $stmt = db()->prepare(
            "INSERT INTO words
                (dialect_word, submitted_by, status)
             VALUES (?, ?, 'pending')"
        );

        $stmt->execute([
            $dialect_word,
            $user['user_id']
        ]);

        $word_id = (int)db()->lastInsertId();

        json_out([
            'message' => 'Word submitted successfully. Waiting for moderator approval.',
            'word_id' => $word_id,
            'dialect_word' => $dialect_word,
            'status' => 'pending'
        ], 201);

        break;


    // ==========================================
    // PUT: EDIT OR REVIEW WORD
    // ==========================================
    case 'PUT':

        $user = auth_required();

        $data = json_in();

        $word_id = (int)($data['word_id'] ?? 0);

        if ($word_id <= 0) {
            json_out([
                'error' => 'Valid word_id is required.'
            ], 422);
        }

        // Check ownership, status, and moderator access.
        $word = require_word_owner($word_id, $user);

        $dialect_word = null;
        $status = null;

        // Check if dialect_word was provided.
        if (array_key_exists('dialect_word', $data)) {

            $dialect_word = trim(
                (string)$data['dialect_word']
            );

            if ($dialect_word === '') {
                json_out([
                    'error' => 'Dialect word cannot be empty.'
                ], 422);
            }

            if (mb_strlen($dialect_word) > 100) {
                json_out([
                    'error' => 'Dialect word must not exceed 100 characters.'
                ], 422);
            }
        }

        // Only moderators can change approval status.
        if (array_key_exists('status', $data)) {

            if ($user['role'] !== 'moderator') {
                json_out([
                    'error' => 'Only moderators can change word status.'
                ], 403);
            }

            $status = $data['status'];

            if (!in_array($status, ['approved', 'rejected'], true)) {
                json_out([
                    'error' => 'Status must be approved or rejected.'
                ], 422);
            }
        }

        // Require at least one field to update.
        if ($dialect_word === null && $status === null) {
            json_out([
                'error' => 'Provide dialect_word or status to update.'
            ], 422);
        }

        $updates = [];
        $params = [];

        if ($dialect_word !== null) {
            $updates[] = "dialect_word = ?";
            $params[] = $dialect_word;
        }

        if ($status !== null) {
            $updates[] = "status = ?";
            $params[] = $status;

            $updates[] = "reviewed_by = ?";
            $params[] = $user['user_id'];

            $updates[] = "reviewed_at = CURRENT_TIMESTAMP";
        }

        $params[] = $word_id;

        $sql = "
            UPDATE words
            SET " . implode(', ', $updates) . "
            WHERE word_id = ?
        ";

        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        json_out([
            'message' => 'Word updated successfully.',
            'word_id' => $word_id
        ]);

        break;


    // ==========================================
    // UNSUPPORTED REQUEST METHOD
    // ==========================================
    default:

        json_out([
            'error' => 'Method not allowed. Use GET, POST, or PUT.'
        ], 405);
}
