<?php
/**
 * Breakdex — Categories API
 *
 * @package Breakdex */

function handle_categories(string $action, string $method): void {
    $db = db();

    switch ($action) {
        case 'list':
            $stmt = $db->query('SELECT * FROM categories ORDER BY sort_order ASC');
            respond(true, ['categories' => $stmt->fetchAll()]);
            break;

        case 'create':
            $body = get_body();
            $name = trim($body['name'] ?? '');
            if ($name === '') respond_error('MISSING_NAME', 'Category name is required', 400);

            $id = uuid();
            $stmt = $db->prepare(
                'INSERT INTO categories (id, name, color, sort_order) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $id, $name, $body['color'] ?? null,
                (int) ($body['sort_order'] ?? 99),
            ]);
            respond(true, ['id' => $id, 'name' => $name], null, 201);
            break;

        case 'update':
            $body = get_body();
            $id   = $body['id'] ?? '';
            if (!$id) respond_error('MISSING_ID', 'Category ID is required', 400);

            $fields = [];
            $params = [];
            if (isset($body['name'])) { $fields[] = 'name = ?'; $params[] = trim($body['name']); }
            if (isset($body['color'])) { $fields[] = 'color = ?'; $params[] = $body['color']; }
            if (isset($body['sort_order'])) { $fields[] = 'sort_order = ?'; $params[] = (int) $body['sort_order']; }

            if (!empty($fields)) {
                $params[] = $id;
                $stmt = $db->prepare('UPDATE categories SET ' . implode(', ', $fields) . ' WHERE id = ?');
                $stmt->execute($params);
            }
            respond(true, ['id' => $id, 'updated' => true]);
            break;

        case 'delete':
            $id = $_GET['id'] ?? '';
            if (!$id) respond_error('MISSING_ID', 'Category ID is required', 400);
            $stmt = $db->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute([$id]);
            respond(true, ['id' => $id, 'deleted' => true]);
            break;

        default:
            respond_error('INVALID_ACTION', "Unknown action: {$action}", 400);
    }
}
