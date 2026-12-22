<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/homestay_engine.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Metode harus POST']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Payload JSON tidak valid']);
    exit;
}

$pin = trim((string) ($input['pin'] ?? ''));
if (MANAGER_PIN === '' || !hash_equals(MANAGER_PIN, $pin)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'PIN Pengelola salah atau belum dikonfigurasi']);
    exit;
}

$action = $input['action'] ?? '';

switch ($action) {
    case 'verify_pin':
        echo json_encode([
            'ok' => true,
            'logs' => load_json_file(ACTIVITY_LOG_FILE, []),
            'state' => get_synced_state(false),
        ], JSON_UNESCAPED_UNICODE);
        break;

    case 'update_status':
        $res = update_room_status(
            $input['room_code'] ?? '',
            $input['status'] ?? '',
            'pengelola_tombol',
            trim((string) ($input['note'] ?? '')),
            (int) ($input['nights'] ?? 1)
        );
        $res['logs'] = load_json_file(ACTIVITY_LOG_FILE, []);
        $res['state'] = get_synced_state(false);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        break;

    case 'sync_sheets':
        $state = load_json_file(ROOMS_STATE_FILE, ['rooms' => []]);
        $syncRes = sync_google_sheets($state, true);
        apply_lazy_auto_checkout($state);
        save_json_file(ROOMS_STATE_FILE, $state);
        echo json_encode([
            'ok' => true,
            'sync' => $syncRes,
            'state' => $state,
            'logs' => load_json_file(ACTIVITY_LOG_FILE, []),
        ], JSON_UNESCAPED_UNICODE);
        break;

    case 'simulate_form':
        $state = get_synced_state(false);
        $entry = [
            'confirm_code' => $input['confirm_code'] ?? FORM_CONFIRM_CODE,
            'room_code' => $input['room_code'] ?? '01',
            'check_in_date' => $input['check_in_date'] ?? date('Y-m-d'),
            'nights' => (int) ($input['nights'] ?? 1),
            'special_note' => trim((string) ($input['special_note'] ?? '')),
        ];
        $res = apply_form_entry($state, $entry, 'simulasi_google_form');
        if ($res['ok']) {
            $state['last_sync_at'] = date('c');
            $state['last_sync_source'] = 'Simulasi Google Form';
            save_json_file(ROOMS_STATE_FILE, $state);
        }
        echo json_encode([
            'ok' => $res['ok'],
            'result' => $res,
            'state' => $state,
            'logs' => load_json_file(ACTIVITY_LOG_FILE, []),
        ], JSON_UNESCAPED_UNICODE);
        break;

    case 'simulate_checkout_passed':
        // Khusus demo P14: membuat kamar Terisi seolah sudah melewati pukul 12.00 hari ini
        $roomCode = normalize_room_code($input['room_code'] ?? '05');
        $state = load_json_file(ROOMS_STATE_FILE, ['rooms' => []]);
        $found = false;
        foreach ($state['rooms'] as &$room) {
            if ($room['code'] === $roomCode) {
                $room['status'] = 'Terisi';
                $room['expected_checkout_at'] = date('Y-m-d\TH:i:s+07:00', time() - 60);
                $found = true;
                break;
            }
        }
        unset($room);
        if (!$found) {
            echo json_encode(['ok' => false, 'message' => "Kamar $roomCode tidak ditemukan"]);
            break;
        }
        apply_lazy_auto_checkout($state);
        save_json_file(ROOMS_STATE_FILE, $state);
        echo json_encode([
            'ok' => true,
            'message' => "Simulasi lewat pukul 12.00 diterapkan pada Kamar $roomCode",
            'state' => $state,
            'logs' => load_json_file(ACTIVITY_LOG_FILE, []),
        ], JSON_UNESCAPED_UNICODE);
        break;

    case 'reset_demo':
        $state = reset_demo_state();
        echo json_encode([
            'ok' => true,
            'message' => 'Data demo berhasil direset',
            'state' => $state,
            'logs' => load_json_file(ACTIVITY_LOG_FILE, []),
        ], JSON_UNESCAPED_UNICODE);
        break;

    default:
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Aksi tidak dikenal']);
}
