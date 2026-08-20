<?php
/**
 * Breakdex — Sets API
 *
 * CRUD for sets (collections of combos).
 *
 * @package Breakdex */

function handle_sets(string $action, string $method): void {
    $db = db();

    switch ($action) {
        case 'list':
            $stmt = $db->query(
                'SELECT s.*,
                        (SELECT COUNT(*) FROM set_members sm WHERE sm.set_id = s.id) as combo_count
                 FROM sets s
                 ORDER BY s.created_at DESC'
            );
            respond(true, ['sets' => $stmt->fetchAll()]);
            break;

        case 'get':
            $id = $_GET['id'] ?? '';
            if (!$id) respond_error('MISSING_ID', 'Set ID is required', 400);

            $stmt = $db->prepare('SELECT * FROM sets WHERE id = ?');
            $stmt->execute([$id]);
            $set = $stmt->fetch();
            if (!$set) respond_error('NOT_FOUND', "Set not found: {$id}", 404);

            // Load combos in order
            $stmt = $db->prepare(
                'SELECT sm.position, c.*
                 FROM set_members sm
                 JOIN combos c ON c.id = sm.combo_id
                 WHERE sm.set_id = ?
                 ORDER BY sm.position ASC'
            );
            $stmt->execute([$id]);
            $set['combos'] = $stmt->fetchAll();

            respond(true, $set);
            break;

        case 'create':
            $body = get_body();
            $name = trim($body['name'] ?? '');
            if ($name === '') respond_error('MISSING_NAME', 'Set name is required', 400);

            $id = uuid();
            $stmt = $db->prepare('INSERT INTO sets (id, name, notes) VALUES (?, ?, ?)');
            $stmt->execute([$id, $name, trim($body['notes'] ?? '')]);

            // Add combos if provided
            if (!empty($body['combos'])) {
                $stmt = $db->prepare(
                    'INSERT INTO set_members (set_id, combo_id, position) VALUES (?, ?, ?)'
                );
                foreach ($body['combos'] as $i => $combo_id) {
                    $stmt->execute([$id, $combo_id, $i]);
                }
            }

            respond(true, ['id' => $id, 'name' => $name], null, 201);
            break;

        case 'update':
            $body = get_body();
            $id   = $body['id'] ?? '';
            if (!$id) respond_error('MISSING_ID', 'Set ID is required', 400);

            $fields = [];
            $params = [];
            if (isset($body['name'])) { $fields[] = 'name = ?'; $params[] = trim($body['name']); }
            if (isset($body['notes'])) { $fields[] = 'notes = ?'; $params[] = trim($body['notes']); }

            if (!empty($fields)) {
                $fields[] = "updated_at = datetime('now')";
                $params[] = $id;
                $stmt = $db->prepare('UPDATE sets SET ' . implode(', ', $fields) . ' WHERE id = ?');
                $stmt->execute($params);
            }

            respond(true, ['id' => $id, 'updated' => true]);
            break;

        case 'delete':
            $id = $_GET['id'] ?? '';
            if (!$id) respond_error('MISSING_ID', 'Set ID is required', 400);
            $stmt = $db->prepare('DELETE FROM sets WHERE id = ?');
            $stmt->execute([$id]);
            respond(true, ['id' => $id, 'deleted' => true]);
            break;

        default:
            respond_error('INVALID_ACTION', "Unknown action: {$action}", 400);
    }
}
