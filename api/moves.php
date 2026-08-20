<?php
/**
 * Breakdex — Moves API
 *
 * CRUD for moves + video upload + search/filter.
 *
 * @package Breakdex */

/** Maximum upload size in bytes (100 MB). */
define('MAX_UPLOAD_BYTES', 100 * 1024 * 1024);

/** Allowed video MIME types. */
define('ALLOWED_TYPES', [
    'video/mp4', 'video/quicktime', 'video/webm',
    'video/x-msvideo', 'video/avi', 'video/3gpp',
]);

/**
 * Handle moves route.
 *
 * @param string $action Action name.
 * @param string $method HTTP method. */
function handle_moves(string $action, string $method): void {
    $db = db();

    switch ($action) {
        case 'list':
            list_moves($db);
            break;
        case 'get':
            get_move($db);
            break;
        case 'create':
            create_move($db, $method);
            break;
        case 'update':
            update_move($db);
            break;
        case 'delete':
            delete_move($db);
            break;
        default:
            respond_error('INVALID_ACTION', "Unknown action: {$action}", 400);
    }
}

/**
 * List moves with optional search and category filter.
 *
 * @param PDO $db Connection. */
function list_moves(PDO $db): void {
    $where  = [];
    $params = [];

    // Search by name
    $search = $_GET['search'] ?? '';
    if ($search !== '') {
        $where[] = 'name LIKE :search';
        $params[':search'] = '%' . $search . '%';
    }

    // Filter by category
    $category = $_GET['category'] ?? '';
    if ($category !== '') {
        $where[] = 'category = :category';
        $params[':category'] = $category;
    }

    $sql = 'SELECT m.*,
                   f.stability, f.difficulty, f.scheduled_days, f.elapsed_days, f.state
            FROM moves m
            LEFT JOIN fsrs_state f ON f.move_id = m.id';

    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY m.created_at DESC';

    // Pagination
    $limit  = min((int) ($_GET['limit'] ?? 50), 200);
    $offset = (int) ($_GET['offset'] ?? 0);
    $sql   .= " LIMIT {$limit} OFFSET {$offset}";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $moves = $stmt->fetchAll();

    // Decode thumbnail JSON if present
    foreach ($moves as &$move) {
        if (!empty($move['thumbnail'])) {
            $move['thumbnail'] = json_decode($move['thumbnail'], true);
        }
    }

    respond(true, ['moves' => $moves, 'count' => count($moves)]);
}

/**
 * Get a single move by ID.
 *
 * @param PDO $db Connection. */
function get_move(PDO $db): void {
    $id = $_GET['id'] ?? '';
    if (!$id) {
        respond_error('MISSING_ID', 'Move ID is required', 400);
    }

    $stmt = $db->prepare(
        'SELECT m.*,
                f.stability, f.difficulty, f.scheduled_days, f.elapsed_days, f.state, f.last_review
         FROM moves m
         LEFT JOIN fsrs_state f ON f.move_id = m.id
         WHERE m.id = ?'
    );
    $stmt->execute([$id]);
    $move = $stmt->fetch();

    if (!$move) {
        respond_error('NOT_FOUND', "Move not found: {$id}", 404);
    }

    // Load transitions
    $stmt = $db->prepare(
        'SELECT t.to_move, m.name as to_name
         FROM transitions t
         JOIN moves m ON m.id = t.to_move
         WHERE t.from_move = ?'
    );
    $stmt->execute([$id]);
    $move['transitions'] = $stmt->fetchAll();

    if (!empty($move['thumbnail'])) {
        $move['thumbnail'] = json_decode($move['thumbnail'], true);
    }

    respond(true, $move);
}

/**
 * Create a new move.
 *
 * Accepts multipart/form-data with optional video upload.
 *
 * @param PDO    $db     Connection.
 * @param string $method HTTP method. */
function create_move(PDO $db, string $method): void {
    if ($method !== 'POST') {
        respond_error('METHOD_NOT_ALLOWED', 'Use POST to create a move', 405);
    }

    $name     = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $notes    = trim($_POST['notes'] ?? '');

    if ($name === '') {
        respond_error('MISSING_NAME', 'Move name is required', 400);
    }

    $id      = uuid();
    $video_path = null;
    $file_size  = null;
    $width   = null;
    $height  = null;
    $fps     = null;
    $codec   = null;
    $duration = null;
    $hash    = null;

    // Handle video upload
    if (isset($_FILES['video']) && $_FILES['video']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['video'];

        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            respond_error('UPLOAD_FAILED', 'Video upload failed with error code: ' . $file['error'], 400);
        }

        // Validate size
        if ($file['size'] > MAX_UPLOAD_BYTES) {
            respond_error('FILE_TOO_LARGE', 'Video must be under 100MB', 413);
        }

        // Validate type
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        $allowed = false;
        foreach (ALLOWED_TYPES as $type) {
            if (strpos($mime, 'video/') === 0) {
                $allowed = true;
                break;
            }
        }
        if (!$allowed && !in_array($mime, ALLOWED_TYPES)) {
            respond_error('INVALID_TYPE', "File type not allowed: {$mime}", 400);
        }

        // Content hash for dedup
        $hash = hash_file('sha256', $file['tmp_name']);

        // Check for duplicate
        $stmt = $db->prepare('SELECT id, name FROM moves WHERE content_hash = ?');
        $stmt->execute([$hash]);
        if ($existing = $stmt->fetch()) {
            respond_error('DUPLICATE', "This video already exists as \"{$existing['name']}\"", 409);
        }

        // Save file
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'mp4';
        $dir = __DIR__ . '/../public/videos';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = $hash . '.' . $ext;
        $dest     = $dir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            respond_error('SAVE_FAILED', 'Could not save video file', 500);
        }

        $video_path = '/videos/' . $filename;
        $file_size  = $file['size'];

        // Probe video metadata (best-effort)
        $meta = probe_video($dest);
        if ($meta) {
            $width   = $meta['width'] ?? null;
            $height  = $meta['height'] ?? null;
            $fps     = $meta['fps'] ?? null;
            $codec   = $meta['codec'] ?? null;
            $duration = $meta['duration'] ?? null;
        }
    }

    // Insert move
    $stmt = $db->prepare(
        'INSERT INTO moves (id, name, category, video_path, video_width, video_height,
                            video_fps, video_codec, video_duration, video_file_size,
                            content_hash, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $id, $name, $category, $video_path, $width, $height,
        $fps, $codec, $duration, $file_size, $hash, $notes,
    ]);

    // Initialize FSRS state
    $stmt = $db->prepare(
        'INSERT INTO fsrs_state (move_id, stability, difficulty, state)
         VALUES (?, 0, 0, 0)'
    );
    $stmt->execute([$id]);

    // Fetch and return the created move
    $stmt = $db->prepare('SELECT * FROM moves WHERE id = ?');
    $stmt->execute([$id]);
    $move = $stmt->fetch();

    respond(true, $move, null, 201);
}

/**
 * Update a move.
 *
 * @param PDO $db Connection. */
function update_move(PDO $db): void {
    $body = get_body();
    $id   = $body['id'] ?? '';

    if (!$id) {
        respond_error('MISSING_ID', 'Move ID is required', 400);
    }

    // Check existence
    $stmt = $db->prepare('SELECT id FROM moves WHERE id = ?');
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        respond_error('NOT_FOUND', "Move not found: {$id}", 404);
    }

    // Build update fields dynamically
    $fields = [];
    $params = [];

    if (isset($body['name'])) {
        $fields[] = 'name = ?';
        $params[] = trim($body['name']);
    }
    if (isset($body['category'])) {
        $fields[] = 'category = ?';
        $params[] = trim($body['category']);
    }
    if (isset($body['notes'])) {
        $fields[] = 'notes = ?';
        $params[] = trim($body['notes']);
    }

    if (empty($fields)) {
        respond_error('NO_FIELDS', 'No fields to update', 400);
    }

    $fields[] = "updated_at = datetime('now')";
    $params[] = $id;

    $sql = 'UPDATE moves SET ' . implode(', ', $fields) . ' WHERE id = ?';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    // Return updated move
    $stmt = $db->prepare('SELECT * FROM moves WHERE id = ?');
    $stmt->execute([$id]);
    respond(true, $stmt->fetch());
}

/**
 * Delete a move (and cascade to combos, fsrs_state, transitions).
 *
 * @param PDO $db Connection. */
function delete_move(PDO $db): void {
    $id = $_GET['id'] ?? '';
    if (!$id) {
        respond_error('MISSING_ID', 'Move ID is required', 400);
    }

    // Get video path before deleting
    $stmt = $db->prepare('SELECT video_path FROM moves WHERE id = ?');
    $stmt->execute([$id]);
    $move = $stmt->fetch();

    if (!$move) {
        respond_error('NOT_FOUND', "Move not found: {$id}", 404);
    }

    // Delete from database (cascades handle related rows)
    $stmt = $db->prepare('DELETE FROM moves WHERE id = ?');
    $stmt->execute([$id]);

    // Delete video file if present
    if ($move['video_path']) {
        $path = __DIR__ . '/../public' . $move['video_path'];
        if (file_exists($path)) {
            unlink($path);
        }
    }

    respond(true, ['id' => $id, 'deleted' => true]);
}

/**
 * Probe video metadata using ffprobe if available.
 *
 * @param string $path File path.
 * @return array|null Metadata or null if probe fails. */
function probe_video(string $path): ?array {
    // Try ffprobe
    $ffprobe = trim(shell_exec('which ffprobe 2>/dev/null') ?: '');
    if (!$ffprobe) {
        return null;
    }

    $cmd = sprintf(
        '%s -v quiet -print_format json -show_streams -show_format %s 2>&1',
        escapeshellarg($ffprobe),
        escapeshellarg($path)
    );

    $output = shell_exec($cmd);
    if (!$output) {
        return null;
    }

    $data = json_decode($output, true);
    if (!$data || empty($data['streams'])) {
        return null;
    }

    $video_stream = null;
    foreach ($data['streams'] as $stream) {
        if (($stream['codec_type'] ?? '') === 'video') {
            $video_stream = $stream;
            break;
        }
    }

    if (!$video_stream) {
        return null;
    }

    $width  = $video_stream['width'] ?? null;
    $height = $video_stream['height'] ?? null;
    $codec  = $video_stream['codec_name'] ?? null;
    $duration = $data['format']['duration'] ?? $video_stream['duration'] ?? null;

    // Parse frame rate (e.g., "30000/1001")
    $fps = null;
    if (isset($video_stream['r_frame_rate'])) {
        $parts = explode('/', $video_stream['r_frame_rate']);
        if (count($parts) === 2 && (int) $parts[1] !== 0) {
            $fps = round((float) $parts[0] / (float) $parts[1], 2);
        }
    }

    return [
        'width'    => $width,
        'height'   => $height,
        'fps'      => $fps,
        'codec'    => $codec,
        'duration'  => $duration ? (float) $duration : null,
    ];
}
