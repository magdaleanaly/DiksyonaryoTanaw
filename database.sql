
-- ============================================
-- DIKSYONARYOTANAW
-- Community Dialect Dictionary
-- Developer: Analy Magdale (BSIT-3C)
-- ============================================

-- Drop old tables so this script can be
-- imported again without duplicate records.

DROP TABLE IF EXISTS example_sentences;
DROP TABLE IF EXISTS definitions;
DROP TABLE IF EXISTS words;
DROP TABLE IF EXISTS users;


-- ============================================
-- TABLE 1: USERS
-- ============================================

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('contributor', 'moderator')
        NOT NULL DEFAULT 'contributor',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ============================================
-- TABLE 2: WORDS
-- ============================================

CREATE TABLE words (
    word_id INT AUTO_INCREMENT PRIMARY KEY,
    dialect_word VARCHAR(100) NOT NULL,
    submitted_by INT NOT NULL,

    status ENUM('pending', 'approved', 'rejected')
        NOT NULL DEFAULT 'pending',

    reviewed_by INT NULL,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_word_contributor
        FOREIGN KEY (submitted_by)
        REFERENCES users(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_word_moderator
        FOREIGN KEY (reviewed_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ============================================
-- TABLE 3: DEFINITIONS
-- ============================================

CREATE TABLE definitions (
    definition_id INT AUTO_INCREMENT PRIMARY KEY,
    word_id INT NOT NULL,
    part_of_speech VARCHAR(50) NOT NULL,
    english_definition TEXT NOT NULL,
    filipino_definition TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_definition_word
        FOREIGN KEY (word_id)
        REFERENCES words(word_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ============================================
-- TABLE 4: EXAMPLE SENTENCES
-- ============================================

CREATE TABLE example_sentences (
    example_id INT AUTO_INCREMENT PRIMARY KEY,
    word_id INT NOT NULL,
    sentence TEXT NOT NULL,
    translation TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_example_word
        FOREIGN KEY (word_id)
        REFERENCES words(word_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ============================================
-- SAMPLE DATA: USERS
-- ============================================

-- Sample password for both accounts: password
-- Hash is for demonstration only.

INSERT INTO users
(full_name, username, email, password_hash, role)
VALUES
(
    'Sample Contributor',
    'contributor',
    'contributor@example.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'contributor'
),
(
    'Sample Moderator',
    'moderator1',
    'moderator@example.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'moderator'
);


-- ============================================
-- SAMPLE DATA: WORDS
-- ============================================

INSERT INTO words
(dialect_word, submitted_by, status, reviewed_by, reviewed_at)
VALUES
(
    'SampleWordA',
    1,
    'approved',
    2,
    CURRENT_TIMESTAMP
),
(
    'SampleWordB',
    1,
    'pending',
    NULL,
    NULL
),
(
    'SampleWordC',
    1,
    'rejected',
    2,
    CURRENT_TIMESTAMP
);


-- ============================================
-- SAMPLE DATA: DEFINITIONS
-- ============================================

INSERT INTO definitions
(word_id, part_of_speech, english_definition, filipino_definition)
VALUES
(
    1,
    'Noun',
    'A sample English meaning.',
    'Isang halimbawa ng kahulugan sa Filipino.'
),
(
    2,
    'Verb',
    'A sample pending definition.',
    'Isang halimbawa ng kahulugan na naghihintay ng pagsusuri.'
),
(
    3,
    'Adjective',
    'A sample rejected definition.',
    'Isang halimbawa ng tinanggihang kahulugan.'
);


-- ============================================
-- SAMPLE DATA: EXAMPLE SENTENCES
-- ============================================

INSERT INTO example_sentences
(word_id, sentence, translation)
VALUES
(
    1,
    'SampleWordA is used in this example sentence.',
    'Ginamit ang SampleWordA sa halimbawang pangungusap na ito.'
),
(
    2,
    'SampleWordB is waiting for moderator approval.',
    'Naghihintay ang SampleWordB ng pag-apruba ng moderator.'
),
(
    3,
    'SampleWordC is a rejected sample entry.',
    'Ang SampleWordC ay isang tinanggihang halimbawa.'
);
