<?php
/**
 * Breakdex — Combos API
 *
 * CRUD for combos (ordered sequences of moves).
 *
 * @package Breakdex */

/**
 * Handle combos route.
 */
function handle_combos(string $action, string $method): void {
    $db = db();

    switch ($action) {
        case 'list':
            list_combos($db);
            break;
        case 'get':
            get_combo($db);
            break;
        case 'create':
            create_combo($db);
            break;
        case 'update':
            update_combo($db);
            break;
        case 'delete':
            delete_combo($db);
            break;
        default:
            respond_error('INVALID_ACTION', "Unknown action: {$action}", 400);
    }
}

/**
 * List all combos.
 */
function list_combos(PDO $db): void {
    $stmt = $db->query(
        'SELECT c.*,
                (SELECT COUNT(*) FROM move_combos mc WHERE mc.combo_id = c.id) as move_count
         FROM combos c
         ORDER BY c.created_at DESC'
    );
    respond(true, ['combos' => $stmt->fetchAll()]);
}

/**
 * Get a single combo with its moves.
 */
function get_combo(PDO $db): void {
    $id = $_GET['id'] ?? '';
    if (!$id) {
        respond_error('MISSING_ID', 'Combo ID is required', 400);
    }

    $stmt = $db->prepare('SELECT * FROM combos WHERE id = ?');
    $stmt->execute([$id]);
    $combo = $stmt->fetch();

    if (!$combo) {
        respond_error('NOT_FOUND', "Combo not found: {$id}", 404);
    }

    // Load ordered moves
    $stmt = $db->prepare(
        'SELECT mc.position, mc.beats, m.*
         FROM move_combos mc
         JOIN moves m ON m.id = mc.move_id
         WHERE mc.combo_id = ?
         ORDER BY mc.position ASC'
    );
    $stmt->execute([$id]);
    $combo['moves'] = $stmt->fetchAll();

    respond(true, $combo);
}

/**
 * Create a combo with ordered moves.
 */
function create_combo(PDO $db): void {
    $body = get_body();
    $name = trim($body['name'] ?? '');
    $notes = trim($body['notes'] ?? '');
    $moves = $body['moves'] ?? []; // Array of {move_id, beats}

    if ($name === '') {
        respond_error('MISSING_NAME', 'Combo name is required', 400);
    }

    $id = uuid();

    $db->beginTransaction();
    try {
        // Insert combo
        $stmt = $db->prepare('INSERT INTO combos (id, name, notes) VALUES (?, ?, ?)');
        $stmt->execute([$id, $name, $notes]);

        // Insert move links
        if (!empty($moves)) {
            $stmt = $db->prepare(
                'INSERT INTO move_combos (id, combo_id, move_id, position, beats)
                 VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($moves as $i => $m) {
                $stmt->execute([
                    uuid(),
                    $id,
                    $m['move_id'],
                    $i,
                    $m['beats'] ?? 4,
                ]);
            }
        }

        $db->commit();
    } catch (PDOException $e) {
        $db->rollBack();
        respond_error('CREATE_FAILED', 'Could not create combo: ' . $e->getMessage(), 500);
    }

    // Return created combo
    get_combo($db);
}

/**
 * Update a combo.
 */
function update_combo(PDO $db): void {
    $body = get_body();
    $id   = $body['id'] ?? '';

    if (!$id) {
        respond_error('MISSING_ID', 'Combo ID is required', 400);
    }

    $fields = [];
    $params = [];

    if (isset($body['name'])) {
        $fields[] = 'name = ?';
        $params[] = trim($body['name']);
    }
    if (isset($body['notes'])) {
        $fields[] = 'notes = ?';
        $params[] = trim($body['notes']);
    }

    $db->beginTransaction();
    try {
        if (!empty($fields)) {
            $fields[] = "updated_at = datetime('now')";
            $params[] = $id;
            $sql = 'UPDATE combos SET ' . implode(', ', $fields) . ' WHERE id = ?';
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
        }

        // Reorder moves if provided
        if (!empty($body['moves'])) {
            // Remove existing
            $stmt = $db->prepare('DELETE FROM move_combos WHERE combo_id = ?');
            $stmt->execute([$id]);

            // Insert new order
            $stmt = $db->prepare(
                'INSERT INTO move_combos (id, combo_id, move_id, position, beats)
                 VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($body['moves'] as $i => $m) {
                $stmt->execute([
                    uuid(),
                    $id,
                    $m['move_id'],
                    $i,
                    $m['beats'] ?? 4,
                ]);
            }
        }

        $db->commit();
    } catch (PDOException $e) {
        $db->rollBack();
        respond_error('UPDATE_FAILED', 'Could not update combo: ' . $e->getMessage(), 500);
    }

    // Return updated
    $_GET['id'] = $id;
    get_combo($db);
}

/**
 * Delete a combo.
 */
function delete_combo(PDO $db): void {
    $id = $_GET['id'] ?? '';
    if (!$id) {
        respond_error('MISSING_ID', 'Combo ID is required', 400);
    }

    $stmt = $db->prepare('DELETE FROM combos WHERE id = ?');
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        respond_error('NOT_FOUND', "Combo not found: {$id}", 404);
    }

    respond(true, ['id' => $id, 'deleted' => true]);
}
