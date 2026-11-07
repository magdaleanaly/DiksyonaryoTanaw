# My System: DiksyonaryoTanaw – Community Dialect Dictionary

**Developer:** Analy Magdale (BSIT-3C)

### The problem in my own words

Some words used by the older residents in the upland barangays of Bagong Tanaw are not recorded in common dictionaries. Because these words are not properly documented, younger generations may eventually forget their meanings and usage. DiksyonaryoTanaw will provide an online community dictionary where residents can contribute local dialect words, definitions, and example sentences so that these words can be preserved and shared.

### Roles

| Role | What they can do |
|---|---|
| Contributor | Log in, submit new dialect words, add definitions and example sentences, and edit only their own pending submissions. |
| Moderator | Log in, review submitted words, approve or reject submissions, and edit entries to maintain accurate information. |
| Public User | Search and browse approved dialect words without logging in. |

### Resources (My Database Tables)

| Resource | Fields |
|---|---|
| Words | word_id, dialect_word, submitted_by, status, created_at |
| Definitions | definition_id, word_id, part_of_speech, english_definition, filipino_definition |
| Example Sentences | example_id, word_id, sentence, translation |

### Key Feature

The main feature of DiksyonaryoTanaw is the moderator approval system. Newly submitted words will not appear in the public dictionary until a moderator approves them. The search feature will also allow users to find words using either the dialect word or its English and Filipino definitions.

PHP must validate the user's role and check the approval status on the server to prevent unauthorized users from approving entries or viewing unapproved submissions. This cannot rely only on React because frontend restrictions can be bypassed.

### Rules (Who Can Do What)

- Anyone can search and view approved words without logging in.
- Contributors must log in before submitting new words, definitions, and example sentences.
- Contributors can edit only their own pending submissions.
- Moderators can approve, edit, or reject submitted words.
- Only approved words can appear in the public dictionary and public search results.
- Every PHP API endpoint must check the user's login status and role before allowing restricted actions.