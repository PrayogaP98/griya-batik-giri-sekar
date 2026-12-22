<?php
/**
 * Mesin Operasional & Sinkronisasi Status Kamar
 * Griya Batik Giri Sekar Homestay (Budget Rp 0)
 */

function load_env_file($path) {
    if (!file_exists($path) || !is_readable($path)) {
        return;
    }
    $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || $trimmed[0] === '#' || strpos($trimmed, '=') === false) {
            continue;
        }
        list($name, $value) = explode('=', $trimmed, 2);
        $name = trim($name);
        $value = trim($value);
        if (strlen($value) >= 2 && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))) {
            $value = substr($value, 1, -1);
        }
        if ($name !== '' && getenv($name) === false) {
            @putenv("$name=$value");
            $_ENV[$name] = $value;
        }
    }
}

load_env_file(__DIR__ . '/../.env');

if (file_exists(__DIR__ . '/../config.php')) {
    require_once __DIR__ . '/../config.php';
} else {
    require_once __DIR__ . '/../config.example.php';
}

function load_json_file($path, $default = []) {
    if (!file_exists($path)) {
        return $default;
    }
    $raw = @file_get_contents($path);
    if ($raw === false || trim($raw) === '') {
        return $default;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $default;
}

function save_json_file($path, $data) {
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return @file_put_contents($path, $json, LOCK_EX) !== false;
}

function load_kb() {
    $kb = load_json_file(KB_FILE, []);
    $waDisplay = (defined('WHATSAPP_NUMBER_DISPLAY') && WHATSAPP_NUMBER_DISPLAY !== '')
        ? WHATSAPP_NUMBER_DISPLAY
        : 'Hubungi lewat tombol WhatsApp resmi di website';
    array_walk_recursive($kb, function (&$val) use ($waDisplay) {
        if (is_string($val)) {
            $val = str_replace('{{WHATSAPP_DISPLAY}}', $waDisplay, $val);
        }
    });
    return $kb;
}

function append_activity_log($roomCode, $oldStatus, $newStatus, $source, $note = '') {
    $logs = load_json_file(ACTIVITY_LOG_FILE, []);
    array_unshift($logs, [
        'time' => date('c'),
        'room_code' => $roomCode,
        'old_status' => $oldStatus,
        'new_status' => $newStatus,
        'source' => $source,
        'note' => $note,
    ]);
    $logs = array_slice($logs, 0, 80);
    save_json_file(ACTIVITY_LOG_FILE, $logs);
}

function normalize_room_code($rawCode) {
    $clean = strtoupper(trim((string) $rawCode));
    if (preg_match('/^\d{1,2}$/', $clean)) {
        return str_pad($clean, 2, '0', STR_PAD_LEFT);
    }
    if (preg_match('/^KAMAR\s*(\d{1,2})$/i', $clean, $m)) {
        return str_pad($m[1], 2, '0', STR_PAD_LEFT);
    }
    if (strpos($clean, 'KEL') !== false || strpos($clean, 'KELUARGA') !== false) {
        if (preg_match('/(?:^|[^0-9])0?2\b/', $clean)) {
            return 'KEL-02';
        }
        return 'KEL-01';
    }
    return $clean;
}

function format_indo_datetime($isoString) {
    if (!$isoString) {
        return '';
    }
    $ts = strtotime($isoString);
    if ($ts === false) {
        return $isoString;
    }
    $hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $h = $hari[(int) date('w', $ts)];
    $d = date('j', $ts);
    $b = $bulan[(int) date('n', $ts)];
    $jam = date('H.i', $ts);
    return "$h, $d $b, pukul $jam";
}

function format_indo_time_only($isoString) {
    if (!$isoString) {
        return '-';
    }
    $ts = strtotime($isoString);
    if ($ts === false) {
        return $isoString;
    }
    return date('d/m H.i', $ts) . ' WIB';
}

function build_whatsapp_link($message) {
    if (!defined('WHATSAPP_WA_ME') || WHATSAPP_WA_ME === '') {
        return '#bantuan';
    }
    return 'https://wa.me/' . WHATSAPP_WA_ME . '?text=' . rawurlencode($message);
}

/**
 * Lazy Auto-Checkout (Budget Rp 0 tanpa server cron 24 jam):
 * Setiap halaman atau AI Agent diakses, cek apakah ada kamar "Terisi"
 * yang sudah melewati tanggal & jam check-out (12.00 WIB).
 */
function apply_lazy_auto_checkout(&$state) {
    $changed = false;
    $now = time();
    $today = date('Y-m-d', $now);

    foreach ($state['rooms'] as &$room) {
        if ($room['status'] === 'Terisi' && !empty($room['expected_checkout_at'])) {
            $checkoutTs = strtotime($room['expected_checkout_at']);
            if ($checkoutTs !== false && $now >= $checkoutTs) {
                $old = $room['status'];
                $room['status'] = 'Sedang dirapikan';
                $room['check_in_date'] = null;
                $room['nights'] = null;
                $room['expected_checkout_at'] = null;
                $room['updated_by'] = 'auto_checkout_12';
                $room['updated_at'] = date('c', $now);
                append_activity_log(
                    $room['code'],
                    $old,
                    'Sedang dirapikan',
                    'auto_checkout_12',
                    'Otomatis melewati jam check-out 12.00 WIB'
                );
                $changed = true;
            }
        }

        // Jika ada jadwal mendatang yang tanggal masuknya sudah tiba hari ini
        if ($room['status'] === 'Tersedia' && !empty($room['upcoming_booking']['check_in_date'])) {
            $up = $room['upcoming_booking'];
            if ($up['check_in_date'] <= $today) {
                $checkoutTs = strtotime($up['expected_checkout_at']);
                if ($checkoutTs !== false && $now < $checkoutTs) {
                    $room['status'] = 'Terisi';
                    $room['check_in_date'] = $up['check_in_date'];
                    $room['nights'] = $up['nights'];
                    $room['expected_checkout_at'] = $up['expected_checkout_at'];
                    $room['special_note'] = $up['special_note'] ?? null;
                    $room['upcoming_booking'] = null;
                    $room['updated_by'] = 'google_form_jadwal';
                    $room['updated_at'] = date('c', $now);
                    append_activity_log(
                        $room['code'],
                        'Tersedia',
                        'Terisi',
                        'google_form_jadwal',
                        'Jadwal menginap hari ini dimulai'
                    );
                    $changed = true;
                }
            }
        }
    }
    unset($room);

    return $changed;
}

function apply_form_entry(&$state, $entry, $sourceLabel = 'google_form') {
    $confirmCode = trim((string) ($entry['confirm_code'] ?? ''));
    if (FORM_CONFIRM_CODE === '' || strcasecmp($confirmCode, FORM_CONFIRM_CODE) !== 0) {
        return ['ok' => false, 'reason' => 'Kode konfirmasi tidak cocok'];
    }

    $roomCode = normalize_room_code($entry['room_code'] ?? '');
    $checkInDate = substr(trim((string) ($entry['check_in_date'] ?? date('Y-m-d'))), 0, 10);
    $nights = max(1, min(30, (int) ($entry['nights'] ?? 1)));
    $specialNote = trim((string) ($entry['special_note'] ?? ''));

    $checkInTs = strtotime($checkInDate . ' 14:00:00');
    if ($checkInTs === false) {
        return ['ok' => false, 'reason' => 'Tanggal check-in tidak valid'];
    }

    $checkoutDate = date('Y-m-d', strtotime($checkInDate . " +{$nights} days"));
    $expectedCheckoutIso = $checkoutDate . 'T' . CHECKOUT_HOUR . '+07:00';
    $now = time();
    $today = date('Y-m-d', $now);

    foreach ($state['rooms'] as &$room) {
        if ($room['code'] !== $roomCode) {
            continue;
        }
        if ($checkInDate <= $today && strtotime($expectedCheckoutIso) > $now) {
            $oldStatus = $room['status'];
            $room['status'] = 'Terisi';
            $room['check_in_date'] = $checkInDate;
            $room['nights'] = $nights;
            $room['expected_checkout_at'] = $expectedCheckoutIso;
            $room['special_note'] = $specialNote !== '' ? $specialNote : null;
            $room['upcoming_booking'] = null;
            $room['updated_by'] = $sourceLabel;
            $room['updated_at'] = date('c', $now);

            $noteMsg = "Konfirmasi Form ($nights malam, check-out $checkoutDate 12.00)";
            if ($specialNote !== '') {
                $noteMsg .= " • Catatan: $specialNote";
            }
            append_activity_log($room['code'], $oldStatus, 'Terisi', $sourceLabel, $noteMsg);
            return ['ok' => true, 'mode' => 'active', 'room_code' => $room['code']];
        } elseif ($checkInDate > $today) {
            $room['upcoming_booking'] = [
                'check_in_date' => $checkInDate,
                'nights' => $nights,
                'expected_checkout_at' => $expectedCheckoutIso,
                'special_note' => $specialNote !== '' ? $specialNote : null,
            ];
            $room['updated_at'] = date('c', $now);
            append_activity_log(
                $room['code'],
                $room['status'],
                $room['status'],
                $sourceLabel . '_upcoming',
                "Jadwal mendatang: masuk $checkInDate ($nights malam)"
            );
            return ['ok' => true, 'mode' => 'upcoming', 'room_code' => $room['code']];
        }
        return ['ok' => false, 'reason' => 'Jadwal check-out sudah lewat'];
    }
    unset($room);

    return ['ok' => false, 'reason' => "Kamar $roomCode tidak ditemukan"];
}

function sync_google_sheets(&$state, $force = false) {
    if (GOOGLE_SHEETS_JSON_URL === '') {
        return ['synced' => false, 'message' => 'URL Google Sheets belum diisi (pakai data lokal)'];
    }

    // Cache singkat 30 detik agar tidak memanggil Google Sheets di setiap klik kecuali dipaksa
    if (!$force && !empty($state['last_sync_at'])) {
        $age = time() - strtotime($state['last_sync_at']);
        if ($age < 30) {
            return ['synced' => false, 'message' => 'Menggunakan cache sinkronisasi terbaru'];
        }
    }

    if (!function_exists('curl_init')) {
        return ['synced' => false, 'message' => 'Ekstensi php_curl belum aktif di XAMPP'];
    }

    $ch = curl_init(GOOGLE_SHEETS_JSON_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 6,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode >= 400) {
        return ['synced' => false, 'message' => 'Gagal menghubungi Google Sheets'];
    }

    $payload = json_decode($response, true);
    if (!is_array($payload) || !isset($payload['entries'])) {
        $isLoginHtml = stripos((string) $response, 'accounts.google.com') !== false;
        $errMsg = $isLoginHtml
            ? 'Apps Script meminta login Google (ubah Who has access menjadi Anyone)'
            : 'Respon Apps Script bukan JSON valid';
        $state['last_sync_at'] = date('c');
        $state['last_sync_source'] = $errMsg;
        return ['synced' => true, 'applied' => 0, 'message' => $errMsg];
    }

    if (empty($payload['entries'])) {
        $state['last_sync_at'] = date('c');
        $state['last_sync_source'] = 'Google Sheets (belum ada entri baru)';
        return ['synced' => true, 'applied' => 0, 'message' => 'Google Sheets terhubung, 0 entri baru'];
    }

    $processedKeys = load_json_file(SYNC_CACHE_FILE, []);
    $applied = 0;

    foreach ($payload['entries'] as $entry) {
        $key = ($entry['row_index'] ?? '') . '|' . ($entry['room_code'] ?? '') . '|' . ($entry['check_in_date'] ?? '');
        if (in_array($key, $processedKeys, true)) {
            continue;
        }
        $res = apply_form_entry($state, $entry, 'google_sheets');
        if ($res['ok']) {
            $applied++;
        }
        $processedKeys[] = $key;
    }

    save_json_file(SYNC_CACHE_FILE, array_slice($processedKeys, -300));
    $state['last_sync_at'] = date('c');
    $state['last_sync_source'] = 'Google Sheets Live';

    return ['synced' => true, 'applied' => $applied, 'message' => "Sinkronisasi selesai ($applied pembaruan baru)"];
}

function get_synced_state($syncRemote = false) {
    $state = load_json_file(ROOMS_STATE_FILE, ['rooms' => []]);
    $dirty = false;

    if (empty($state['rooms'])) {
        $state = reset_demo_state();
    }

    if ($syncRemote) {
        $syncRes = sync_google_sheets($state, true);
        if (!empty($syncRes['synced'])) {
            $dirty = true;
        }
    }

    if (apply_lazy_auto_checkout($state)) {
        $dirty = true;
    }

    if ($dirty) {
        save_json_file(ROOMS_STATE_FILE, $state);
    }

    return $state;
}

function update_room_status($rawRoomCode, $newStatus, $source, $note = '', $nights = 1) {
    $allowed = ['Tersedia', 'Terisi', 'Sedang dirapikan'];
    if (!in_array($newStatus, $allowed, true)) {
        return ['ok' => false, 'message' => 'Status tidak dikenali'];
    }

    $roomCode = normalize_room_code($rawRoomCode);
    $state = get_synced_state(false);
    $now = time();

    foreach ($state['rooms'] as &$room) {
        if ($room['code'] !== $roomCode) {
            continue;
        }
        $old = $room['status'];
        $room['status'] = $newStatus;
        $room['updated_by'] = $source;
        $room['updated_at'] = date('c', $now);

        if ($newStatus === 'Terisi') {
            $nightsInt = max(1, min(30, (int) $nights));
            $today = date('Y-m-d', $now);
            $checkoutDate = date('Y-m-d', strtotime("$today +{$nightsInt} days"));
            $room['check_in_date'] = $today;
            $room['nights'] = $nightsInt;
            $room['expected_checkout_at'] = $checkoutDate . 'T' . CHECKOUT_HOUR . '+07:00';
        } else {
            $room['check_in_date'] = null;
            $room['nights'] = null;
            $room['expected_checkout_at'] = null;
            $room['special_note'] = null;
        }

        save_json_file(ROOMS_STATE_FILE, $state);
        append_activity_log($room['code'], $old, $newStatus, $source, $note !== '' ? $note : "Diubah menjadi $newStatus");
        return ['ok' => true, 'room' => $room];
    }
    unset($room);

    return ['ok' => false, 'message' => "Kamar $roomCode tidak ditemukan"];
}

function extend_room_stay($rawRoomCode, $extraNights, $source) {
    $roomCode = normalize_room_code($rawRoomCode);
    $extra = max(1, min(14, (int) $extraNights));
    $state = get_synced_state(false);

    foreach ($state['rooms'] as &$room) {
        if ($room['code'] !== $roomCode) {
            continue;
        }
        if ($room['status'] !== 'Terisi' || empty($room['expected_checkout_at'])) {
            return ['ok' => false, 'message' => "Kamar $roomCode saat ini tidak berstatus Terisi"];
        }
        $baseDate = substr($room['expected_checkout_at'], 0, 10);
        $newCheckoutDate = date('Y-m-d', strtotime("$baseDate +{$extra} days"));
        $room['nights'] = (int) ($room['nights'] ?? 1) + $extra;
        $room['expected_checkout_at'] = $newCheckoutDate . 'T' . CHECKOUT_HOUR . '+07:00';
        $room['updated_by'] = $source;
        $room['updated_at'] = date('c');

        save_json_file(ROOMS_STATE_FILE, $state);
        append_activity_log(
            $room['code'],
            'Terisi',
            'Terisi',
            $source,
            "Perpanjang $extra malam (check-out baru: $newCheckoutDate 12.00)"
        );
        return ['ok' => true, 'room' => $room];
    }
    unset($room);

    return ['ok' => false, 'message' => "Kamar $roomCode tidak ditemukan"];
}

function reset_demo_state() {
    $today = date('Y-m-d');
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $nowIso = date('c');

    $rooms = [];
    for ($i = 1; $i <= 11; $i++) {
        $code = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
        $status = 'Tersedia';
        $checkIn = null;
        $nights = null;
        $checkoutIso = null;
        $specialNote = null;
        $updatedBy = 'sistem';

        if ($code === '02') {
            $status = 'Terisi';
            $checkIn = $yesterday;
            $nights = 2;
            $checkoutIso = $tomorrow . 'T' . CHECKOUT_HOUR . '+07:00';
            $specialNote = 'Tamu tiba malam pukul 20.00';
            $updatedBy = 'google_form';
        } elseif ($code === '03') {
            $status = 'Sedang dirapikan';
            $updatedBy = 'auto_checkout_12';
        } elseif ($code === '05') {
            $status = 'Terisi';
            $checkIn = $today;
            $nights = 1;
            $checkoutIso = $tomorrow . 'T' . CHECKOUT_HOUR . '+07:00';
            $updatedBy = 'google_form';
        }

        $rooms[] = [
            'code' => $code,
            'name' => "Kamar $code",
            'type' => 'standar',
            'type_label' => 'Kamar Harian Standar',
            'capacity' => '1–2 orang',
            'facilities' => 'Kipas angin, toilet, tempat tidur sederhana',
            'status' => $status,
            'check_in_date' => $checkIn,
            'nights' => $nights,
            'expected_checkout_at' => $checkoutIso,
            'upcoming_booking' => null,
            'special_note' => $specialNote,
            'updated_by' => $updatedBy,
            'updated_at' => $nowIso,
        ];
    }

    $rooms[] = [
        'code' => 'KEL-01',
        'name' => 'Kamar Keluarga 01',
        'type' => 'keluarga',
        'type_label' => 'Kamar Keluarga (AC)',
        'capacity' => '4 orang',
        'facilities' => '3 tempat tidur, AC, TV, dapur, kamar mandi sharing',
        'status' => 'Tersedia',
        'check_in_date' => null,
        'nights' => null,
        'expected_checkout_at' => null,
        'upcoming_booking' => null,
        'special_note' => null,
        'updated_by' => 'sistem',
        'updated_at' => $nowIso,
    ];

    $rooms[] = [
        'code' => 'KEL-02',
        'name' => 'Kamar Keluarga 02',
        'type' => 'keluarga',
        'type_label' => 'Kamar Keluarga (AC)',
        'capacity' => '4 orang',
        'facilities' => '3 tempat tidur, AC, TV, dapur, kamar mandi sharing',
        'status' => 'Tersedia',
        'check_in_date' => null,
        'nights' => null,
        'expected_checkout_at' => null,
        'upcoming_booking' => null,
        'special_note' => null,
        'updated_by' => 'sistem',
        'updated_at' => $nowIso,
    ];

    $state = [
        'last_sync_at' => $nowIso,
        'last_sync_source' => 'Reset Data Demo',
        'rooms' => $rooms,
    ];

    save_json_file(ROOMS_STATE_FILE, $state);
    save_json_file(SYNC_CACHE_FILE, []);
    save_json_file(ACTIVITY_LOG_FILE, [[
        'time' => $nowIso,
        'room_code' => 'SEMUA',
        'old_status' => '-',
        'new_status' => 'Reset',
        'source' => 'reset_demo',
        'note' => 'Data demo dikembalikan ke kondisi awal',
    ]]);

    return $state;
}
