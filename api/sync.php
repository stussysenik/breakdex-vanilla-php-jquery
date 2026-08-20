<?php
/**
 * Breakdex — Sync API
 *
 * Local-first sync status. Full Appwrite sync is a future phase.
 *
 * @package Breakdex */

function handle_sync(string $action, string $method): void {
    $db = db();

    switch ($action) {
        case 'status':
            $stmt = $db->query('SELECT * FROM sync_state WHERE id = 1');
            $state = $stmt->fetch() ?? [
                'id' => 1, 'last_sync' => null, 'device_id' => null, 'status' => 'local',
            ];
            respond(true, $state);
            break;

        case 'enable':
            $body = get_body();
            $device_id = $body['device_id'] ?? uuid();
            $db->exec(
                "INSERT INTO sync_state (id, device_id, status) VALUES (1, '{$device_id}', 'synced')
                 ON CONFLICT(id) DO UPDATE SET device_id = '{$device_id}', status = 'synced'"
            );
            respond(true, ['status' => 'synced', 'device_id' => $device_id]);
            break;

        case 'disable':
            $db->exec("UPDATE sync_state SET status = 'local' WHERE id = 1");
            respond(true, ['status' => 'local']);
            break;

        default:
            respond_error('INVALID_ACTION', "Unknown action: {$action}", 400);
    }
}
