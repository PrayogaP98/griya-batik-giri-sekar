<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/homestay_engine.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Metode harus POST']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$message = trim((string) ($input['message'] ?? ''));
$mode = ($input['mode'] ?? 'guest') === 'manager' ? 'manager' : 'guest';
$pin = trim((string) ($input['pin'] ?? ''));

if ($message === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Pesan tidak boleh kosong']);
    exit;
}

$isManagerVerified = ($mode === 'manager' && MANAGER_PIN !== '' && hash_equals(MANAGER_PIN, $pin));
if ($mode === 'manager' && !$isManagerVerified) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'PIN Pengelola tidak valid untuk menjalankan perintah ini.']);
    exit;
}

$state = get_synced_state(false);
$kb = load_kb();

// Eksekusi Tool Lokal (dipakai bersama oleh Gemini Function Calling & Mode Fallback)
function execute_agent_tool($toolName, $args, $isManagerVerified) {
    switch ($toolName) {
        case 'cek_status_kamar':
            $state = get_synced_state(false);
            $typeFilter = strtolower(trim((string) ($args['tipe'] ?? 'semua')));
            $onlyAvail = !empty($args['hanya_tersedia']);
            $items = [];
            foreach ($state['rooms'] as $r) {
                if ($typeFilter !== 'semua' && $typeFilter !== '' && $r['type'] !== $typeFilter) {
                    continue;
                }
                if ($onlyAvail && $r['status'] !== 'Tersedia') {
                    continue;
                }
                $items[] = [
                    'kode' => $r['code'],
                    'nama' => $r['name'],
                    'tipe' => $r['type_label'],
                    'status' => $r['status'],
                    'perkiraan_kosong' => $r['expected_checkout_at'] ? format_indo_datetime($r['expected_checkout_at']) : null,
                    'jadwal_mendatang' => $r['upcoming_booking'] ?? null,
                    'diperbarui' => format_indo_time_only($r['updated_at']),
                ];
            }
            return [
                'ok' => true,
                'waktu_sekarang' => date('d/m/Y H.i') . ' WIB',
                'total_tampil' => count($items),
                'kamar' => $items,
                'disclaimer' => 'Status bersifat informasi. Konfirmasi ketersediaan ke Bu Indri sebelum datang.',
            ];

        case 'buat_eskalasi_whatsapp':
            $kebutuhan = trim((string) ($args['ringkasan_kebutuhan'] ?? 'Konfirmasi ketersediaan kamar'));
            $waText = "Halo Bu Indri, saya calon tamu Griya Batik Giri Sekar Homestay. " . $kebutuhan;
            return [
                'ok' => true,
                'wa_card' => [
                    'title' => 'Teruskan ke Bu Indri (WhatsApp)',
                    'summary' => $kebutuhan,
                    'url' => build_whatsapp_link($waText),
                ],
            ];

        case 'ubah_status_oleh_pengelola':
            if (!$isManagerVerified) {
                return ['ok' => false, 'message' => 'Akses ditolak: hanya pengelola ber-PIN yang dapat mengubah status kamar.'];
            }
            return update_room_status(
                $args['kode_kamar'] ?? '',
                $args['status_baru'] ?? '',
                'pengelola_ai',
                trim((string) ($args['catatan'] ?? 'Perintah chat AI pengelola')),
                (int) ($args['jumlah_malam'] ?? 1)
            );

        case 'perpanjang_kamar_oleh_pengelola':
            if (!$isManagerVerified) {
                return ['ok' => false, 'message' => 'Akses ditolak: hanya pengelola ber-PIN yang dapat memperpanjang jadwal kamar.'];
            }
            return extend_room_stay(
                $args['kode_kamar'] ?? '',
                (int) ($args['tambahan_malam'] ?? 1),
                'pengelola_ai'
            );

        default:
            return ['ok' => false, 'message' => 'Tool tidak dikenal'];
    }
}

function build_agent_prompt_and_tools($kb, $isManagerVerified) {
    $roleNote = $isManagerVerified
        ? 'MODE PENGELOLA TERVERIFIKASI (Bu Indri / Petugas Kebersihan). Anda boleh memanggil ubah_status_oleh_pengelola atau perpanjang_kamar_oleh_pengelola bila diminta.'
        : 'MODE CALON TAMU PUBLIK. Anda DILARANG keras mengubah status kamar. Jika ada yang meminta mengubah status kamar, tolak dengan sopan.';

    $systemPrompt = "Anda adalah Asisten Informasi Resmi Griya Batik Giri Sekar Homestay (milik Bu Indri, Jl. Tegal Panggung No. 52, Yogyakarta). "
        . "Gunakan bahasa Indonesia yang hangat, jujur, sederhana, dan boleh memakai sapaan Jawa wajar seperti 'Monggo'. Jangan gunakan emoji berlebihan atau gaya robot.\n\n"
        . "PERAN SAAT INI: $roleNote\n\n"
        . "ATURAN WAJIB:\n"
        . "1. Jawab HANYA berdasarkan Knowledge Base resmi berikut dan hasil pemanggilan tool status kamar. Jangan pernah mengarang harga, fasilitas, atau menjamin kamar pasti tersedia.\n"
        . "2. Setiap kali ditanya ketersediaan atau status kamar, WAJIB panggil tool `cek_status_kamar` terlebih dahulu.\n"
        . "3. Selalu tekankan secara jujur bahwa 11 kamar harian standar (Rp 150.000/malam) hanya memakai kipas angin dan toilet (bukan AC, tanpa resepsionis 24 jam, tanpa layanan kamar), sedangkan tipe lebih bagus tersedia di 2 unit Kamar Keluarga AC (Rp 450.000/malam, maks. 4 orang, 3 tempat tidur, AC, TV, dapur, dan kamar mandi sharing).\n"
        . "4. Jika tamu meminta check-in lebih awal, nego harga, pesan tanggal jauh, atau menanyakan hal yang belum ada di Knowledge Base, panggil tool `buat_eskalasi_whatsapp` agar muncul tombol draf WhatsApp ke Bu Indri.\n"
        . "5. Setiap jawaban ketersediaan kamar harus menyertakan kalimat: 'Status bersifat informasi. Konfirmasi ketersediaan ke Bu Indri sebelum datang.'\n\n"
        . "KNOWLEDGE BASE RESMI:\n" . json_encode($kb, JSON_UNESCAPED_UNICODE);

    $declarations = [
        [
            'name' => 'cek_status_kamar',
            'description' => 'Membaca status ketersediaan terkini untuk 11 Kamar Harian Standar dan Kamar Keluarga beserta waktu pembaruan.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'tipe' => [
                        'type' => 'string',
                        'description' => "Filter tipe kamar: 'semua', 'standar', atau 'keluarga'.",
                    ],
                    'hanya_tersedia' => [
                        'type' => 'boolean',
                        'description' => 'True jika hanya ingin menampilkan kamar berstatus Tersedia.',
                    ],
                ],
            ],
        ],
        [
            'name' => 'buat_eskalasi_whatsapp',
            'description' => 'Membuat kartu draf pesan WhatsApp siap kirim ke Bu Indri untuk permintaan khusus, pemesanan, atau hal di luar Knowledge Base.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'ringkasan_kebutuhan' => [
                        'type' => 'string',
                        'description' => 'Ringkasan singkat dan jelas kebutuhan tamu dalam bahasa Indonesia.',
                    ],
                ],
                'required' => ['ringkasan_kebutuhan'],
            ],
        ],
    ];

    if ($isManagerVerified) {
        $declarations[] = [
            'name' => 'ubah_status_oleh_pengelola',
            'description' => 'Mengubah status kamar oleh Bu Indri atau petugas kebersihan (Tersedia, Terisi, atau Sedang dirapikan).',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'kode_kamar' => ['type' => 'string', 'description' => "Kode kamar, misal '01'..'11', 'KEL-01', atau 'KEL-02'."],
                    'status_baru' => ['type' => 'string', 'description' => "Harus salah satu: 'Tersedia', 'Terisi', atau 'Sedang dirapikan'."],
                    'jumlah_malam' => ['type' => 'integer', 'description' => 'Jumlah malam jika status baru Terisi (default 1).'],
                    'catatan' => ['type' => 'string', 'description' => 'Catatan singkat perubahan.'],
                ],
                'required' => ['kode_kamar', 'status_baru'],
            ],
        ];
        $declarations[] = [
            'name' => 'perpanjang_kamar_oleh_pengelola',
            'description' => 'Menambah jumlah malam untuk kamar yang sedang berstatus Terisi.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'kode_kamar' => ['type' => 'string', 'description' => "Kode kamar, misal '02', 'KEL-01', atau 'KEL-02'."],
                    'tambahan_malam' => ['type' => 'integer', 'description' => 'Jumlah tambahan malam (minimal 1).'],
                ],
                'required' => ['kode_kamar', 'tambahan_malam'],
            ],
        ];
    }

    return [$systemPrompt, $declarations];
}

/**
 * Gemini API (Free Tier) dengan Function Calling
 */
function call_gemini_agent($message, $state, $kb, $isManagerVerified) {
    if (!defined('GEMINI_API_KEY') || GEMINI_API_KEY === '' || !function_exists('curl_init')) {
        return null;
    }

    list($systemPrompt, $declarations) = build_agent_prompt_and_tools($kb, $isManagerVerified);
    $geminiDeclarations = array_map(function ($decl) {
        $decl['parameters']['type'] = strtoupper($decl['parameters']['type']);
        foreach ($decl['parameters']['properties'] as &$prop) {
            $prop['type'] = strtoupper($prop['type']);
        }
        unset($prop);
        return $decl;
    }, $declarations);

    $contents = [[
        'role' => 'user',
        'parts' => [['text' => $message]],
    ]];

    $waCard = null;
    $roomsUpdated = false;
    $usedTools = [];

    for ($step = 0; $step < 3; $step++) {
        $body = [
            'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => $contents,
            'tools' => [['functionDeclarations' => $geminiDeclarations]],
            'generationConfig' => ['temperature' => 0.2],
        ];

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode(GEMINI_MODEL) . ':generateContent?key=' . rawurlencode(GEMINI_API_KEY);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_TIMEOUT => 15,
        ]);
        $respRaw = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($respRaw === false || $httpCode >= 400) {
            return null;
        }

        $resp = json_decode($respRaw, true);
        $candidate = $resp['candidates'][0]['content'] ?? null;
        if (!$candidate || empty($candidate['parts'])) {
            return null;
        }

        $contents[] = $candidate;
        $functionCalls = [];
        $textParts = [];

        foreach ($candidate['parts'] as $part) {
            if (!empty($part['functionCall'])) {
                $functionCalls[] = $part['functionCall'];
            } elseif (isset($part['text'])) {
                $textParts[] = $part['text'];
            }
        }

        if (empty($functionCalls)) {
            return [
                'ok' => true,
                'reply' => trim(implode("\n", $textParts)),
                'engine' => 'gemini_function_calling',
                'tools_used' => $usedTools,
                'source_label' => 'Sumber: Knowledge Base Resmi & Status Kamar Live',
                'wa_card' => $waCard,
                'rooms_updated' => $roomsUpdated,
            ];
        }

        $toolResponses = [];
        foreach ($functionCalls as $fc) {
            $name = $fc['name'] ?? '';
            $args = $fc['args'] ?? [];
            $usedTools[] = $name;
            $result = execute_agent_tool($name, $args, $isManagerVerified);

            if (!empty($result['wa_card'])) {
                $waCard = $result['wa_card'];
            }
            if (in_array($name, ['ubah_status_oleh_pengelola', 'perpanjang_kamar_oleh_pengelola'], true) && !empty($result['ok'])) {
                $roomsUpdated = true;
            }

            $toolResponses[] = [
                'functionResponse' => [
                    'name' => $name,
                    'response' => ['result' => $result],
                ],
            ];
        }

        $contents[] = [
            'role' => 'user',
            'parts' => $toolResponses,
        ];
    }

    return null;
}

/**
 * Mode Cadangan Lokal (Rp 0, Offline-Safe)
 * Menjaga demo P14 tetap jalan penuh jika API Key belum diisi atau kuota habis.
 */
function run_local_fallback_agent($message, $state, $kb, $isManagerVerified) {
    $q = mb_strtolower($message, 'UTF-8');
    $waCard = null;
    $roomsUpdated = false;
    $toolsUsed = [];

    // 1. Jika Mode Pengelola terverifikasi: tangkap perintah status bahasa alami
    if ($isManagerVerified) {
        $targetRoom = null;
        if (preg_match('/keluarga|\bkel[-\s]?0?[12]\b/i', $q)) {
            $targetRoom = preg_match('/\b(?:keluarga|kel)[-\s]?0?2\b|\b0?2\b/i', $q) ? 'KEL-02' : 'KEL-01';
        } elseif (preg_match('/\bkamar\s*0?(\d{1,2})\b|\b0?(\d{1,2})\b/i', $q, $m)) {
            $num = !empty($m[1]) ? $m[1] : ($m[2] ?? '');
            if ($num !== '' && (int) $num >= 1 && (int) $num <= 11) {
                $targetRoom = str_pad($num, 2, '0', STR_PAD_LEFT);
            }
        }

        if ($targetRoom !== null) {
            if (preg_match('/perpanjang|tambah/i', $q)) {
                $extra = 1;
                if (preg_match('/(\d+)\s*malam/i', $q, $nm)) {
                    $extra = (int) $nm[1];
                }
                $res = execute_agent_tool('perpanjang_kamar_oleh_pengelola', [
                    'kode_kamar' => $targetRoom,
                    'tambahan_malam' => $extra,
                ], true);
                $toolsUsed[] = 'perpanjang_kamar_oleh_pengelola';
                if ($res['ok']) {
                    $roomsUpdated = true;
                    $co = format_indo_datetime($res['room']['expected_checkout_at']);
                    return [
                        'ok' => true,
                        'reply' => "Siap, jadwal {$res['room']['name']} berhasil diperpanjang $extra malam (perkiraan check-out baru: $co).",
                        'engine' => 'local_agent_fallback',
                        'tools_used' => $toolsUsed,
                        'source_label' => 'Sumber: Eksekusi Perintah Pengelola ber-PIN',
                        'rooms_updated' => true,
                    ];
                }
                return [
                    'ok' => true,
                    'reply' => $res['message'],
                    'engine' => 'local_agent_fallback',
                    'tools_used' => $toolsUsed,
                    'source_label' => 'Sumber: Sistem Status Kamar',
                    'rooms_updated' => false,
                ];
            }

            $targetStatus = null;
            if (preg_match('/rapi|bersih|tersedia|kosong|siap/i', $q)) {
                $targetStatus = 'Tersedia';
            } elseif (preg_match('/dirapikan|dibersihkan|check[\s-]?out|keluar/i', $q)) {
                $targetStatus = 'Sedang dirapikan';
            } elseif (preg_match('/terisi|masuk|isi/i', $q)) {
                $targetStatus = 'Terisi';
            }

            if ($targetStatus !== null) {
                $nights = 1;
                if (preg_match('/(\d+)\s*malam/i', $q, $nm)) {
                    $nights = (int) $nm[1];
                }
                $res = execute_agent_tool('ubah_status_oleh_pengelola', [
                    'kode_kamar' => $targetRoom,
                    'status_baru' => $targetStatus,
                    'jumlah_malam' => $nights,
                    'catatan' => "Perintah chat: $message",
                ], true);
                $toolsUsed[] = 'ubah_status_oleh_pengelola';
                if ($res['ok']) {
                    $roomsUpdated = true;
                    return [
                        'ok' => true,
                        'reply' => "Berhasil. {$res['room']['name']} sekarang berstatus **{$res['room']['status']}** dan langsung tampil di website.",
                        'engine' => 'local_agent_fallback',
                        'tools_used' => $toolsUsed,
                        'source_label' => 'Sumber: Eksekusi Perintah Pengelola ber-PIN',
                        'rooms_updated' => true,
                    ];
                }
            }
        }
    } else {
        // Cegah tamu publik memanipulasi status kamar
        if (preg_match('/tandai|ubah status|jadikan kosong|jadikan terisi|sudah rapi/i', $q)) {
            return [
                'ok' => true,
                'reply' => "Maaf, perubahan status kamar hanya dapat dilakukan melalui konfirmasi Google Form resmi atau oleh Bu Indri dan petugas di Mode Pengelola ber-PIN.",
                'engine' => 'local_agent_fallback',
                'tools_used' => [],
                'source_label' => 'Sumber: Aturan Tata Kelola Homestay',
                'rooms_updated' => false,
            ];
        }
    }

    // 2. Permintaan khusus / early check-in / nego harga -> eskalasi WA
    if (preg_match('/lebih awal|early|pagi|jam\s*(8|9|10|11)|nego|rombongan|diskon|minggu depan|bulan depan|titip kunci|larut malam/i', $q)) {
        $esc = execute_agent_tool('buat_eskalasi_whatsapp', [
            'ringkasan_kebutuhan' => "Saya ingin menanyakan permintaan khusus berikut: \"$message\"",
        ], $isManagerVerified);
        $toolsUsed[] = 'buat_eskalasi_whatsapp';
        return [
            'ok' => true,
            'reply' => "Permintaan khusus seperti waktu check-in di luar jam 14.00 atau pemesanan tanggal mendatang perlu disetujui langsung oleh Bu Indri. Saya sudah menyiapkan draf pesan WhatsApp agar Anda tinggal mengirimkannya.",
            'engine' => 'local_agent_fallback',
            'tools_used' => $toolsUsed,
            'source_label' => 'Sumber: Aturan Check-in & Eskalasi Resmi',
            'wa_card' => $esc['wa_card'],
            'rooms_updated' => false,
        ];
    }

    // 3. Ketersediaan kamar / kamar kosong / keluarga
    if (preg_match('/kosong|tersedia|kamar|penuh|terisi|kapan|keluarga|standar/i', $q)) {
        $wantsFamily = (bool) preg_match('/keluarga|rombongan|berempat|bertiga|lebih bagus|ac/i', $q);
        $data = execute_agent_tool('cek_status_kamar', [
            'tipe' => $wantsFamily ? 'keluarga' : 'semua',
            'hanya_tersedia' => false,
        ], $isManagerVerified);
        $toolsUsed[] = 'cek_status_kamar';

        $tersedia = array_filter($data['kamar'], fn($k) => $k['status'] === 'Tersedia');
        $dirapikan = array_filter($data['kamar'], fn($k) => $k['status'] === 'Sedang dirapikan');
        $terisi = array_filter($data['kamar'], fn($k) => $k['status'] === 'Terisi');

        $lines = ["Monggo, ini catatan status kamar terbaru (diperbarui {$data['waktu_sekarang']}):"];
        if (!empty($tersedia)) {
            $namaTersedia = implode(', ', array_map(fn($k) => $k['nama'], $tersedia));
            $lines[] = "• **Tersedia saat ini:** $namaTersedia.";
        } else {
            $lines[] = "• **Tersedia saat ini:** Belum ada kamar yang berstatus Tersedia.";
        }

        if (!empty($dirapikan)) {
            $namaRapi = implode(', ', array_map(fn($k) => $k['nama'], $dirapikan));
            $lines[] = "• **Sedang dirapikan (baru check-out):** $namaRapi.";
        }

        if (!empty($terisi)) {
            $infoTerisi = array_map(function ($k) {
                $ket = $k['perkiraan_kosong'] ? "diperkirakan kosong setelah {$k['perkiraan_kosong']}" : "sedang dihuni";
                return "{$k['nama']} ($ket)";
            }, array_slice($terisi, 0, 4));
            $lines[] = "• **Terisi:** " . implode('; ', $infoTerisi) . ".";
        }

        if ($wantsFamily) {
            $lines[] = "\nUntuk keluarga atau rombongan kecil, tersedia 2 unit **Kamar Keluarga (AC)** seharga **Rp 450.000/malam** (kapasitas 4 orang, 3 tempat tidur, AC, TV, dapur, dan kamar mandi sharing).";
        } elseif (preg_match('/fasilitas|kipas|ac|toilet|resepsionis/i', $q)) {
            $lines[] = "\nSebagai informasi jujur: 11 Kamar Harian Standar (Rp 150.000/malam) memakai kipas angin dan toilet, tanpa resepsionis 24 jam dan tanpa layanan kamar.";
        }

        $lines[] = "\nStatus bersifat informasi. Konfirmasi ketersediaan ke Bu Indri sebelum datang.";

        return [
            'ok' => true,
            'reply' => implode("\n", $lines),
            'engine' => 'local_agent_fallback',
            'tools_used' => $toolsUsed,
            'source_label' => 'Sumber: Status Kamar Live & Knowledge Base KM-02',
            'wa_card' => null,
            'rooms_updated' => false,
        ];
    }

    // 4. Fasilitas & ekspektasi jujur
    if (preg_match('/fasilitas|kipas|ac|wifi|sarapan|resepsionis|pelayan|hotel|aturan|dapur|tv|bed|kasur|sharing/i', $q)) {
        return [
            'ok' => true,
            'reply' => "Griya Batik Giri Sekar adalah penginapan harian sederhana, bukan hotel berbintang:\n"
                . "• **Kamar Harian Standar (11 kamar — Rp 150.000/malam):** kapasitas 1–2 orang, kipas angin, toilet, tempat tidur sederhana.\n"
                . "• **Kamar Keluarga AC (2 kamar — Rp 450.000/malam):** kapasitas 4 orang, 3 tempat tidur, AC, TV, dapur, dan kamar mandi sharing.\n"
                . "• **Tidak tersedia:** tidak ada resepsionis 24 jam, tidak ada pelayan kamar (*room service*), dan tidak ada sarapan hotel.\n"
                . "• **Aturan utama:** menjaga ketenangan lingkungan kampung (terutama malam hari) dan konfirmasi waktu kedatangan ke Bu Indri.",
            'engine' => 'local_agent_fallback',
            'tools_used' => [],
            'source_label' => 'Sumber: Knowledge Base KM-02 & KM-03',
            'rooms_updated' => false,
        ];
    }

    // 4b. Tarif / harga kamar
    if (preg_match('/harga|tarif|biaya|rate|sewa|berapa.*malam|per\s*malam/i', $q)) {
        return [
            'ok' => true,
            'reply' => "Tarif menginap di Griya Batik Giri Sekar Homestay:\n"
                . "• **Kamar Harian Standar (11 kamar):** **Rp 150.000 / malam** (1–2 orang, kipas angin, toilet, tempat tidur sederhana).\n"
                . "• **Kamar Keluarga AC (2 kamar):** **Rp 450.000 / malam** (kapasitas 4 orang, 3 tempat tidur, AC, TV, dapur, kamar mandi sharing).\n"
                . "Untuk konfirmasi tanggal menginap atau pembayaran resmi, silakan hubungi langsung Bu Indri lewat WhatsApp.",
            'engine' => 'local_agent_fallback',
            'tools_used' => [],
            'source_label' => 'Sumber: Knowledge Base KM-02 (Tarif Resmi)',
            'rooms_updated' => false,
        ];
    }

    // 5. Jam check-in / check-out
    if (preg_match('/jam|check[\s-]?in|check[\s-]?out|masuk|keluar/i', $q)) {
        return [
            'ok' => true,
            'reply' => "Jam **check-in** pukul **14.00 WIB** (catatan: di beberapa listing tertulis 13.00, silakan konfirmasi akhir ke Bu Indri) dan jam **check-out** pukul **12.00 WIB**.\n"
                . "Karena tidak ada resepsionis 24 jam, mohon beri tahu perkiraan jam kedatangan Anda kepada Bu Indri.",
            'engine' => 'local_agent_fallback',
            'tools_used' => [],
            'source_label' => 'Sumber: Knowledge Base KM-03',
            'rooms_updated' => false,
        ];
    }

    // 6. Cara pesan & anti penipuan
    if (preg_match('/pesan|booking|bayar|transfer|tipu|penipuan|aman|resmi|form|whatsapp|\bwa\b/i', $q)) {
        $esc = execute_agent_tool('buat_eskalasi_whatsapp', [
            'ringkasan_kebutuhan' => 'Saya ingin menanyakan cara pemesanan resmi dan ketersediaan kamar.',
        ], $isManagerVerified);
        return [
            'ok' => true,
            'reply' => "Waspada penipuan: pemesanan dan pembayaran yang sah hanya melalui Bu Indri atau kanal resmi yang terhubung dengan beliau.\n"
                . "Langkah aman:\n"
                . "1. Cek status kamar di website ini.\n"
                . "2. Hubungi Bu Indri lewat WhatsApp resmi untuk kesepakatan kamar dan pembayaran.\n"
                . "3. Setelah disepakati, isi Google Form konfirmasi menginap dari Bu Indri agar status kamar langsung tercatat.",
            'engine' => 'local_agent_fallback',
            'tools_used' => ['buat_eskalasi_whatsapp'],
            'source_label' => 'Sumber: Knowledge Base KM-04 (Kanal Resmi)',
            'wa_card' => $esc['wa_card'],
            'rooms_updated' => false,
        ];
    }

    // 7. Harga / pertanyaan di luar data -> jujur tidak mengarang + eskalasi WA
    $esc = execute_agent_tool('buat_eskalasi_whatsapp', [
        'ringkasan_kebutuhan' => "Pertanyaan tamu: \"$message\"",
    ], $isManagerVerified);

    return [
        'ok' => true,
        'reply' => "Informasi detail tersebut belum tercantum di data resmi website ini (misalnya permintaan khusus atau ketersediaan tanggal jauh). Agar tidak salah info, silakan konfirmasi langsung kepada Bu Indri lewat tombol WhatsApp di bawah.",
        'engine' => 'local_agent_fallback',
        'tools_used' => ['buat_eskalasi_whatsapp'],
        'source_label' => 'Sumber: Batasan Knowledge Base Resmi',
        'wa_card' => $esc['wa_card'],
        'rooms_updated' => false,
    ];
}

/**
 * Helper OpenAI-compatible Chat Completions dengan Function Calling
 * Mendukung GitHub Models, OpenRouter Free Tier, dan Groq secara seragam.
 */
function call_openai_compatible_agent($message, $kb, $isManagerVerified, $endpointUrl, $apiKey, $model, $engineName, $extraHeaders = [], &$diag = null) {
    $apiKey = trim((string) $apiKey);
    if ($apiKey === '' || !function_exists('curl_init')) {
        $diag = ['provider' => $engineName, 'status' => 'no_key'];
        return null;
    }

    list($systemPrompt, $declarations) = build_agent_prompt_and_tools($kb, $isManagerVerified);
    $tools = array_map(function ($decl) {
        return [
            'type' => 'function',
            'function' => $decl,
        ];
    }, $declarations);

    $messages = [
        ['role' => 'system', 'content' => $systemPrompt],
        ['role' => 'user', 'content' => $message],
    ];

    $waCard = null;
    $roomsUpdated = false;
    $usedTools = [];

    for ($step = 0; $step < 3; $step++) {
        $body = [
            'model' => $model,
            'messages' => $messages,
            'tools' => $tools,
            'tool_choice' => 'auto',
            'temperature' => 0.2,
        ];

        $headers = array_merge([
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
            'User-Agent: GriyaBatikHomestay/1.0',
        ], $extraHeaders);

        $ch = curl_init($endpointUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_TIMEOUT => 20,
        ]);
        $respRaw = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($respRaw === false || $httpCode >= 400) {
            $diag = ['provider' => $engineName, 'step' => $step, 'http' => $httpCode, 'curl_err' => $curlErr !== '' ? 'yes' : 'no'];
            @file_put_contents('php://stderr', "AI provider {$engineName} error: HTTP {$httpCode}\n");
            return null;
        }

        $resp = json_decode($respRaw, true);
        $msg = $resp['choices'][0]['message'] ?? null;
        if (!is_array($msg)) {
            $diag = [
                'provider' => $engineName,
                'step' => $step,
                'http' => $httpCode,
                'status' => 'invalid_json',
                'ct' => (string) $contentType,
                'len' => strlen((string) $respRaw),
                'json_err' => json_last_error_msg(),
                'keys' => is_array($resp) ? array_keys($resp) : substr(preg_replace('/\s+/', ' ', (string) $respRaw), 0, 80),
            ];
            return null;
        }

        $toolCalls = $msg['tool_calls'] ?? [];
        $assistantMsg = [
            'role' => 'assistant',
            'content' => array_key_exists('content', $msg) ? $msg['content'] : null,
        ];
        if (!empty($toolCalls)) {
            $assistantMsg['tool_calls'] = $toolCalls;
        }
        $messages[] = $assistantMsg;

        if (empty($toolCalls)) {
            $replyText = trim((string) ($msg['content'] ?? ''));
            if ($replyText === '') {
                $diag = ['provider' => $engineName, 'step' => $step, 'status' => 'empty_reply'];
                return null;
            }
            return [
                'ok' => true,
                'reply' => $replyText,
                'engine' => $engineName,
                'tools_used' => $usedTools,
                'source_label' => 'Sumber: Knowledge Base Resmi & Status Kamar Live',
                'wa_card' => $waCard,
                'rooms_updated' => $roomsUpdated,
            ];
        }

        foreach ($toolCalls as $tc) {
            $name = $tc['function']['name'] ?? '';
            $rawArgs = $tc['function']['arguments'] ?? '{}';
            $args = is_string($rawArgs) ? (json_decode($rawArgs, true) ?: []) : (is_array($rawArgs) ? $rawArgs : []);
            $usedTools[] = $name;
            $result = execute_agent_tool($name, $args, $isManagerVerified);

            if (!empty($result['wa_card'])) {
                $waCard = $result['wa_card'];
            }
            if (in_array($name, ['ubah_status_oleh_pengelola', 'perpanjang_kamar_oleh_pengelola'], true) && !empty($result['ok'])) {
                $roomsUpdated = true;
            }

            $messages[] = [
                'role' => 'tool',
                'tool_call_id' => $tc['id'] ?? $name,
                'content' => json_encode($result, JSON_UNESCAPED_UNICODE),
            ];
        }
    }

    return null;
}

function get_env_or_const($constName, $default = '') {
    if (defined($constName) && trim((string) constant($constName)) !== '') {
        return trim((string) constant($constName));
    }
    $val = getenv($constName);
    if ($val !== false && trim((string) $val) !== '') {
        return trim((string) $val);
    }
    if (isset($_ENV[$constName]) && trim((string) $_ENV[$constName]) !== '') {
        return trim((string) $_ENV[$constName]);
    }
    if (isset($_SERVER[$constName]) && trim((string) $_SERVER[$constName]) !== '') {
        return trim((string) $_SERVER[$constName]);
    }
    return $default;
}

// Jalankan AI eksternal (Gemini / GitHub Models / OpenRouter / Groq); jika gagal/kosong, pakai fallback lokal
$geminiResult = call_gemini_agent($message, $state, $kb, $isManagerVerified);
if ($geminiResult !== null && $geminiResult['reply'] !== '') {
    echo json_encode($geminiResult, JSON_UNESCAPED_UNICODE);
    exit;
}

$openAiProviders = [
    [
        'url' => 'https://models.github.ai/inference/chat/completions',
        'key' => get_env_or_const('GITHUB_TOKEN'),
        'model' => get_env_or_const('GITHUB_MODEL', 'openai/gpt-4o-mini'),
        'engine' => 'github_models_function_calling',
        'headers' => [
            'Accept: application/vnd.github+json',
            'X-GitHub-Api-Version: 2022-11-28',
        ],
    ],
    [
        'url' => 'https://openrouter.ai/api/v1/chat/completions',
        'key' => get_env_or_const('OPENROUTER_API_KEY'),
        'model' => get_env_or_const('OPENROUTER_MODEL', 'openrouter/free'),
        'engine' => 'openrouter_function_calling',
        'headers' => [],
    ],
    [
        'url' => 'https://api.groq.com/openai/v1/chat/completions',
        'key' => get_env_or_const('GROQ_API_KEY'),
        'model' => get_env_or_const('GROQ_MODEL', 'llama-3.3-70b-versatile'),
        'engine' => 'groq_function_calling',
        'headers' => [],
    ],
];

$aiDiagnostics = [];
foreach ($openAiProviders as $provider) {
    $diag = null;
    $aiResult = call_openai_compatible_agent(
        $message,
        $kb,
        $isManagerVerified,
        $provider['url'],
        $provider['key'],
        $provider['model'],
        $provider['engine'],
        $provider['headers'],
        $diag
    );
    if ($aiResult !== null && $aiResult['reply'] !== '') {
        echo json_encode($aiResult, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($diag !== null) {
        $aiDiagnostics[] = $diag;
    }
}

$fallbackResult = run_local_fallback_agent($message, $state, $kb, $isManagerVerified);
$fallbackResult['ai_diagnostics'] = $aiDiagnostics;
echo json_encode($fallbackResult, JSON_UNESCAPED_UNICODE);
