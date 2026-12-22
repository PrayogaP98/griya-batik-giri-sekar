<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/homestay_engine.php';

$forceSync = isset($_GET['sync']) && $_GET['sync'] === '1';
$state = get_synced_state($forceSync);

$summary = [
    'Tersedia' => 0,
    'Terisi' => 0,
    'Sedang dirapikan' => 0,
];
foreach ($state['rooms'] as $r) {
    if (isset($summary[$r['status']])) {
        $summary[$r['status']]++;
    }
}

echo json_encode([
    'ok' => true,
    'server_time' => date('c'),
    'last_sync_at' => $state['last_sync_at'] ?? null,
    'last_sync_source' => $state['last_sync_source'] ?? 'Lokal',
    'summary' => $summary,
    'rooms' => $state['rooms'],
], JSON_UNESCAPED_UNICODE);
