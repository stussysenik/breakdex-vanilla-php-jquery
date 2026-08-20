# Spec: vanilla-backend

## ADDED Requirements

### Requirement: Front Endpoint
The system SHALL provide a single entry point (`index.php`) that dispatches all HTTP
requests to the appropriate handler based on the `route` query parameter.

#### Scenario: Valid route dispatches correctly
- **WHEN** a GET request arrives at `index.php?route=moves`
- **THEN** the moves handler executes
- **AND** returns a JSON response with `{ok: true, data: [...]}`

#### Scenario: Missing route returns 404
- **WHEN** a GET request arrives at `index.php` with no `route` parameter
- **AND** no `action` parameter
- **THEN** the system returns HTTP 404 with `{ok: false, error: {code: "NOT_FOUND"}}`

#### Scenario: Invalid route returns 404
- **WHEN** a GET request arrives at `index.php?route=nonexistent
- **THEN** the system returns HTTP 404 with `{ok: false, error: {code: "NOT_FOUND"}}`

#### Scenario: All responses are JSON
- **WHEN** any handler executes
- **THEN** the `Content-Type` header is `application/json; charset=utf-8`
- **AND** the body is valid JSON

---

### Requirement: SQLite Connection
The system SHALL connect to a SQLite database using PDO and auto-run pending
migrations on first request.

#### Scenario: Database file created on first run
- **WHEN** `lib/db.php` is loaded and `data/breakdex.db` does not exist
- **THEN** the file is created automatically
- **AND** the initial schema is applied

#### Scenario: Migrations run in order
- **WHEN** the `schema_version` table shows version 0
- **AND** migration files `001_initial.sql` and `002_seed.sql` exist
- **THEN** both run in numeric order
- **AND** `schema_version` is updated to 2

#### Scenario: No re-run of applied migrations
- **WHEN** `schema_version` is already at the latest version
- **THEN** no migration files execute
- **AND** the connection returns immediately

---

### Requirement: Moves CRUD
The system SHALL support full CRUD operations for moves via the `moves` route.

#### Scenario: Create a move
- **WHEN** a POST to `index.php?route=moves&action=create` with `name`, `category`, `video_path`
- **THEN** a new move row is inserted with a UUID primary key
- **AND** the response includes the created move with `created_at` timestamp

#### Scenario: List moves
- **WHEN** a GET to `index.php?route=moves&action=list`
- **THEN** all moves are returned as an array
- **AND** each move includes `id`, `name`, `category`, `video_path`, `created_at`

#### Scenario: Get single move
- **WHEN** a GET to `index.php?route=moves&action=get&id={uuid}`
- **THEN** the matching move is returned
- **AND** if not found, returns 404

#### Scenario: Update a move
- **WHEN** a POST to `index.php?route=moves&action=update&id={uuid}` with `name`
- **THEN** the move's `name` and `updated_at` are updated
- **AND** the response includes the updated move

#### Scenario: Delete a move
- **WHEN** a POST to `index.php?route=moves&action=delete&id={uuid}`
- **THEN** the move row is deleted
- **AND** any associated `move_combos` and `fsrs_state` rows are also deleted
- **AND** the response confirms deletion

#### Scenario: Search moves
- **WHEN** a GET to `index.php?route=moves&action=list&search=windmill`
- **THEN** only moves whose `name` contains "windmill" (case-insensitive) are returned

#### Scenario: Filter by category
- **WHEN** a GET to `index.php?route=moves&action=list&category=Power`
- **THEN** only moves in the "Power" category are returned

---

### Requirement: Video Upload
The system SHALL accept video file uploads and store them with content-addressed paths.

#### Scenario: Valid video upload
- **WHEN** a POST with `multipart/form_data` containing a video file (< 100MB)
- **THEN** the file is saved to `public/videos/{content_hash}.mp4`
- **AND** the move record stores the relative path

#### Scenario: Oversized upload rejected
- **WHEN** a POST with a video file > 100MB
- **THEN** the system returns 413 with `{ok: false, error: {code: "FILE_TOO_LARGE"}}`

#### Scenario: Non-video upload rejected
- **WHEN** a POST with a non-video file (e.g., `.exe`)
- **THEN** the system returns 400 with `{ok: false, error: {code: "INVALID_TYPE"}}`

#### Scenario: Duplicate hash detection
- **WHEN** a video with a content hash matching an existing move is uploaded
- **THEN** the system returns 409 with `{ok: false, error: {code: "DUPLICATE"}}`
- **AND** the existing move ID is included in the error data

---

### Requirement: Review Endpoints
The system SHALL support FSRS review session management.

#### Scenario: Get due moves
- **WHEN** a GET to `index.php?route=review&action=due`
- **THEN** all moves with `fsrs_state.scheduled_days <= elapsed_days` are returned
- **AND** new moves (state=0) are included
- **AND** the list is ordered by priority (overdue first, then new)

#### Scenario: Submit a grade
- **WHEN** a POST to `index.php?route=review&action=grade` with `move_id` and `grade` (1-4)
- **THEN** the FSRS state is updated with new stability, difficulty, interval
- **AND** a `review_log` row is inserted
- **AND** the updated state is returned

#### Scenario: Invalid grade rejected
- **WHEN** a POST with `grade=5` or `grade=0`
- **THEN** the system returns 400 with `{ok: false, error: {code: "INVALID_GRADE"}}`
