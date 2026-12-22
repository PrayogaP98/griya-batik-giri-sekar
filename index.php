<?php
require_once __DIR__ . '/includes/homestay_engine.php';

$state = get_synced_state(false);
$kb = load_kb();
$waPlaceholderUrl = build_whatsapp_link('Halo Bu Indri, saya ingin menanyakan ketersediaan kamar di Griya Batik Giri Sekar Homestay.');

$heroPhotoPath = null;
foreach (['teras-homestay1', 'teras-homestay'] as $baseName) {
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $candidate = __DIR__ . '/assets/img/' . $baseName . '.' . $ext;
        if (file_exists($candidate)) {
            $heroPhotoPath = 'assets/img/' . $baseName . '.' . $ext;
            break 2;
        }
    }
}

$standarCount = 0;
$keluargaCount = 0;
foreach ($state['rooms'] as $r) {
    if (($r['type'] ?? '') === 'keluarga') {
        $keluargaCount++;
    } else {
        $standarCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Griya Batik Giri Sekar Homestay — Informasi Resmi &amp; Status Kamar</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="site-header">
  <div class="container header-inner">
    <div class="brand-row">
      <a href="#beranda" class="brand-link" id="brand-home-link">
        <span class="brand-title">Griya Batik Giri Sekar</span>
        <span class="brand-subtitle">Homestay · Jl. Tegal Panggung No. 52, Yogyakarta</span>
      </a>
      <button id="nav-toggle" type="button" class="nav-toggle-btn" aria-expanded="false" aria-controls="main-nav-menu" aria-label="Buka menu navigasi">
        <span class="material-symbols-outlined" aria-hidden="true">menu</span>
      </button>
    </div>

    <nav id="main-nav-menu" class="nav-bar" aria-label="Menu Utama">
      <button class="nav-btn is-active" data-target="sec-beranda" type="button">
        <span>Beranda &amp; Kamar</span>
        <span class="material-symbols-outlined nav-chevron" aria-hidden="true">chevron_right</span>
      </button>
      <button class="nav-btn" data-target="sec-kenali" type="button">
        <span>Kenali Penginapan</span>
        <span class="material-symbols-outlined nav-chevron" aria-hidden="true">chevron_right</span>
      </button>
      <button class="nav-btn" data-target="sec-pesan" type="button">
        <span>Pesan &amp; Check-in</span>
        <span class="material-symbols-outlined nav-chevron" aria-hidden="true">chevron_right</span>
      </button>
      <button class="nav-btn" data-target="sec-bantuan" type="button">
        <span>Bantuan Resmi</span>
        <span class="material-symbols-outlined nav-chevron" aria-hidden="true">chevron_right</span>
      </button>
    </nav>
  </div>
</header>

<main class="main-content container">

  <!-- 1. BERANDA & STATUS KAMAR + AI AGENT -->
  <section id="sec-beranda" class="page-section is-active">

    <!-- Hero Foto Penuh (Desain Stitch) -->
    <div class="hero-banner">
      <?php if ($heroPhotoPath !== null): ?>
        <img src="<?= htmlspecialchars($heroPhotoPath) ?>" alt="Teras depan Griya Batik Giri Sekar Homestay di Tegalpanggung, Yogyakarta" class="hero-banner-img">
      <?php endif; ?>

      <div class="hero-banner-overlay">
        <h1 class="hero-banner-title">Griya Batik Giri Sekar</h1>
        <p class="hero-banner-quote">
          “Rumah singgah sederhana di Tegalpanggung, Yogyakarta — bersih, tenang, dan apa adanya. Monggo, silakan cek ketersediaan kamar hari ini.”
        </p>
        <div class="hero-banner-actions">
          <a href="#asisten-ai" class="btn btn-primary" id="btn-hero-ai">
            <span class="material-symbols-outlined" aria-hidden="true">forum</span>
            <span>Tanya Asisten Otomatis</span>
          </a>
          <a href="<?= htmlspecialchars($waPlaceholderUrl) ?>" target="_blank" rel="noopener" class="btn btn-surface">
            <span class="material-symbols-outlined" aria-hidden="true">chat</span>
            <span>Hubungi Bu Indri (WA)</span>
          </a>
        </div>
        <?php if ($heroPhotoPath === null): ?>
          <div class="hero-photo-note">
            Ruang Foto Asli Homestay — simpan foto teras asli di <code>assets/img/teras-homestay1.jpg</code> agar tampil otomatis di latar ini.
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Peringatan Pemesanan Resmi -->
    <div class="alert-warn" role="alert">
      <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
      <div>
        <strong>Pemesanan Hanya Lewat Kanal Resmi</strong>
        Pemesanan dan pembayaran hanya sah melalui Bu Indri atau kanal resmi yang terhubung dengan beliau. Jangan mentransfer ke pihak lain di luar kontak resmi.
      </div>
    </div>

    <!-- Panel Status Kamar -->
    <div class="status-panel">
      <div class="toolbar-row">
        <div>
          <h2 class="section-heading">Status Kamar Hari Ini</h2>
          <div class="room-meta tabular">
            Check-in pukul <?= htmlspecialchars(CHECKIN_HOUR_NOTE) ?> · Check-out otomatis pukul 12.00 WIB
          </div>
          <div class="room-meta-sm tabular" id="sync-meta">
            Terakhir diperbarui: <?= htmlspecialchars(format_indo_time_only($state['last_sync_at'] ?? date('c'))) ?>
            (<?= htmlspecialchars($state['last_sync_source'] ?? 'Lokal') ?>)
          </div>
        </div>
        <div class="filter-group" role="group" aria-label="Filter status kamar">
          <button type="button" class="pill-btn is-active" data-filter="semua" aria-pressed="true">Semua (<?= count($state['rooms']) ?>)</button>
          <button type="button" class="pill-btn" data-filter="Tersedia" aria-pressed="false">Tersedia Saja</button>
          <button type="button" class="btn btn-secondary btn-small" id="btn-refresh-status">
            <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
            <span>Muat Ulang</span>
          </button>
        </div>
      </div>

      <div class="disclaimer-box" role="status">
        <span class="material-symbols-outlined" aria-hidden="true">info</span>
        <span><strong>Status bersifat informasi.</strong> Konfirmasi ketersediaan ke Bu Indri sebelum datang.</span>
      </div>

      <div class="summary-strip" id="status-summary"></div>

      <!-- Kelompok 1: Kamar Harian Standar -->
      <div class="room-group-header">
        <div>
          <h3 class="room-group-title">Kamar Harian Standar</h3>
          <p class="room-group-desc">Rp 150.000/malam · 1–2 orang · Kipas angin, toilet, tempat tidur sederhana · Tanpa resepsionis 24 jam &amp; tanpa layanan kamar.</p>
        </div>
        <span class="badge-numeric tabular" id="badge-count-standar"><?= $standarCount ?> Kamar</span>
      </div>
      <div class="rooms-grid" id="grid-standar"></div>

      <!-- Kelompok 2: Kamar Keluarga -->
      <div class="room-group-header" style="margin-top: 8px;">
        <div>
          <h3 class="room-group-title">Kamar Keluarga (AC)</h3>
          <p class="room-group-desc">Rp 450.000/malam · Kapasitas 4 orang · 3 tempat tidur, AC, TV, dapur, kamar mandi sharing.</p>
        </div>
        <span class="badge-numeric tabular" id="badge-count-keluarga"><?= $keluargaCount ?> Kamar</span>
      </div>
      <div class="rooms-grid family-grid" id="grid-keluarga"></div>
    </div>

    <!-- AI Agent Langsung di Beranda -->
    <div id="asisten-ai" class="ai-panel">
      <span class="kicker">Asisten Informasi Otomatis (AI Agent)</span>
      <h2 class="section-heading">Ada yang ingin ditanyakan tentang homestay?</h2>
      <p class="ai-note">
        Asisten otomatis ini menjawab hanya dari informasi resmi homestay dan data status kamar terkini.
      </p>

      <div class="starter-list" aria-label="Pertanyaan Cepat">
        <button type="button" class="starter-btn" data-prompt="Kamar apa saja yang tersedia hari ini?">Kamar apa saja yang tersedia hari ini?</button>
        <button type="button" class="starter-btn" data-prompt="Kami sekeluarga mau menginap, apakah ada Kamar Keluarga yang kosong?">Apakah ada Kamar Keluarga yang kosong?</button>
        <button type="button" class="starter-btn" data-prompt="Fasilitas kamar standarnya apa saja? Apakah ada AC dan resepsionis?">Fasilitas kamar standar apa saja?</button>
        <button type="button" class="starter-btn" data-prompt="Jam berapa check-in dan check-out di sini?">Jam berapa check-in dan check-out?</button>
        <button type="button" class="starter-btn" data-prompt="Boleh saya minta check-in lebih awal pukul 10.00 pagi?">Boleh minta check-in pukul 10.00 pagi?</button>
      </div>

      <div class="chat-log" id="guest-chat-log" aria-live="polite">
        <div class="chat-empty">Pilih salah satu pertanyaan cepat di atas atau ketik pertanyaan Anda di bawah.</div>
      </div>

      <form class="chat-form" id="guest-chat-form">
        <input type="text" id="guest-chat-input" class="input-field" placeholder="Tulis pertanyaan Anda, misal: Kamar 03 kosong jam berapa?" autocomplete="off" required>
        <button type="submit" class="btn btn-brown" id="guest-chat-submit">
          <span class="material-symbols-outlined" aria-hidden="true">send</span>
          <span>Kirim</span>
        </button>
      </form>
    </div>
  </section>

  <!-- 2. KENALI PENGINAPAN -->
  <section id="sec-kenali" class="page-section">
    <div class="card">
      <span class="kicker">Informasi Jujur Penginapan</span>
      <h1 class="section-heading" style="margin-bottom: 8px;">Kenali Griya Batik Giri Sekar Apa Adanya</h1>
      <p>
        Supaya tidak salah ekspektasi sebelum datang, berikut penjelasan jujur mengenai apa yang tersedia dan tidak tersedia di penginapan kami.
      </p>

      <div class="compare-grid">
        <div class="card-soft">
          <h3>Yang Tersedia</h3>
          <ul class="clean-list">
            <li><strong>11 Kamar Harian Standar (01–11) — Rp 150.000/malam:</strong> kapasitas 1–2 orang, kipas angin, toilet, tempat tidur sederhana.</li>
            <li><strong>2 Kamar Keluarga AC (KEL-01 &amp; KEL-02) — Rp 450.000/malam:</strong> kapasitas 4 orang, 3 tempat tidur, AC, TV, dapur, kamar mandi sharing.</li>
            <li>Suasana kampung kota yang tenang di Jl. Tegal Panggung No. 52.</li>
            <li>Komunikasi langsung dengan pemilik (Bu Indri) melalui WhatsApp resmi.</li>
          </ul>
        </div>
        <div class="card-soft">
          <h3>Yang Tidak Tersedia</h3>
          <ul class="clean-list">
            <li><strong>Tanpa resepsionis 24 jam:</strong> mohon kabari perkiraan jam kedatangan Anda.</li>
            <li><strong>Tanpa pelayan kamar (room service):</strong> penginapan dikelola sederhana oleh pemilik dan petugas kebersihan.</li>
            <li><strong>Kamar standar bukan ber-AC:</strong> seluruh 11 kamar harian standar menggunakan kipas angin (AC hanya di Kamar Keluarga).</li>
            <li><strong>Kamar mandi Kamar Keluarga bersifat sharing:</strong> tidak memakai kamar mandi dalam pribadi.</li>
            <li><strong>Tanpa sarapan hotel.</strong></li>
          </ul>
        </div>
      </div>

      <h3>Aturan Menginap</h3>
      <ul class="clean-list">
        <?php foreach ($kb['km_03_waktu_dan_aturan']['aturan_menginap'] as $rule): ?>
          <li><?= htmlspecialchars($rule) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>

  <!-- 3. PESAN & CHECK-IN -->
  <section id="sec-pesan" class="page-section">
    <div class="card">
      <span class="kicker">Alur Pemesanan Aman</span>
      <h1 class="section-heading">Cara Pesan &amp; Jam Check-in / Check-out</h1>

      <div class="compare-grid" style="margin-top:14px;">
        <div class="card-soft">
          <div class="kicker">Check-in</div>
          <div class="room-number tabular">Pukul <?= htmlspecialchars(CHECKIN_HOUR_NOTE) ?> WIB</div>
          <p class="room-meta" style="margin-top:6px;">Catatan: di beberapa listing tertulis pukul 13.00. Konfirmasikan waktu tiba ke Bu Indri.</p>
        </div>
        <div class="card-soft">
          <div class="kicker">Check-out</div>
          <div class="room-number tabular">Pukul 12.00 WIB</div>
          <p class="room-meta" style="margin-top:6px;">Setelah pukul 12.00 di hari kepulangan, status kamar otomatis beralih menjadi <em>Sedang dirapikan</em>.</p>
        </div>
      </div>

      <div class="steps-list">
        <div class="step-item">
          <div class="step-num">1</div>
          <div>
            <strong>Cek status kamar di website atau tanya Asisten AI</strong>
            <p>Lihat kamar harian atau kamar keluarga yang masih berstatus <em>Tersedia</em>.</p>
          </div>
        </div>
        <div class="step-item">
          <div class="step-num">2</div>
          <div>
            <strong>Hubungi Bu Indri lewat WhatsApp / kanal resmi</strong>
            <p>Pastikan ketersediaan kamar untuk tanggal Anda dan selesaikan pembayaran hanya melalui kanal resmi Bu Indri.</p>
          </div>
        </div>
        <div class="step-item">
          <div class="step-num">3</div>
          <div>
            <strong>Isi Google Form Konfirmasi Menginap</strong>
            <p>Setelah disepakati, Bu Indri mengirim tautan Google Form sederhana (tanpa KTP/foto bukti transfer). Begitu diisi, status kamar di website dan AI Agent otomatis terbarui menjadi <em>Terisi</em>.</p>
          </div>
        </div>
        <div class="step-item">
          <div class="step-num">4</div>
          <div>
            <strong>Datang dan konfirmasi waktu tiba</strong>
            <p>Jika butuh check-in lebih awal atau tiba larut malam, sampaikan lewat Asisten AI atau langsung WhatsApp Bu Indri.</p>
          </div>
        </div>
      </div>

      <a href="<?= htmlspecialchars($waPlaceholderUrl) ?>" target="_blank" rel="noopener" class="btn btn-primary">
        <span class="material-symbols-outlined" aria-hidden="true">chat</span>
        <span>Hubungi Bu Indri untuk Memesan</span>
      </a>
    </div>
  </section>

  <!-- 4. BANTUAN & KONTAK RESMI -->
  <section id="sec-bantuan" class="page-section">
    <div class="alert-warn" role="alert">
      <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
      <div>
        <strong>Waspada Pihak Mengatasnamakan Homestay</strong>
        Pernah terjadi kasus calon tamu mentransfer ke nomor rekening/pihak tidak resmi. Pastikan Anda hanya bertransaksi lewat kontak resmi Bu Indri di bawah ini.
      </div>
    </div>

    <div class="card">
      <span class="kicker">Kontak &amp; Kanal Resmi</span>
      <h1 class="section-heading" style="margin-bottom: 10px;">Bantuan &amp; Hubungi Bu Indri</h1>
      <p>
        <strong>Alamat:</strong> Jl. Tegal Panggung No. 52, Tegalpanggung, Danurejan, Yogyakarta<br>
        <strong>WhatsApp Resmi:</strong> <span class="tabular"><?= htmlspecialchars(WHATSAPP_NUMBER_DISPLAY) ?></span><br>
        <strong>Platform Listing Resmi:</strong> [ISI_NAMA_PLATFORM_RESMI]
      </p>
      <p class="room-meta">
        Catatan privasi: Website dan asisten otomatis tidak pernah meminta foto KTP, NIK, atau unggahan bukti transfer.
      </p>
      <a href="<?= htmlspecialchars($waPlaceholderUrl) ?>" target="_blank" rel="noopener" class="btn btn-primary">
        <span class="material-symbols-outlined" aria-hidden="true">chat</span>
        <span>Hubungi Bu Indri lewat WhatsApp</span>
      </a>
    </div>
  </section>

  <!-- 5. MODE PENGELOLA BER-PIN (Tersembunyi dari menu utama, diakses dari footer) -->
  <section id="sec-pengelola" class="page-section">
    <div class="card" id="manager-auth-box">
      <span class="kicker">Akses Terbatas</span>
      <h1 class="section-heading" style="margin-bottom: 8px;">Masuk Pengelola (Bu Indri &amp; Petugas Kebersihan)</h1>
      <p>Masukkan PIN Pengelola untuk memperbarui status kamar, menyinkronkan Google Sheets, atau menjalankan perintah AI pengelola.</p>
      <form id="manager-pin-form" class="chat-form" style="max-width:420px;">
        <input type="password" id="manager-pin-input" class="input-field tabular" placeholder="Masukkan PIN Pengelola" required>
        <button type="submit" class="btn btn-primary">Masuk</button>
      </form>
      <p class="room-meta" id="manager-pin-error" style="color:var(--warn-text); margin-top:8px;"></p>
    </div>

    <div id="manager-dashboard" class="manager-grid hidden">
      <div class="card">
        <div class="toolbar-row" style="border-bottom:none; padding-bottom:0;">
          <div>
            <span class="kicker">Mode Pengelola Aktif</span>
            <h2 class="section-heading">Kontrol Cepat &amp; Sinkronisasi (Rp 0)</h2>
          </div>
          <div class="filter-group">
            <button type="button" class="btn btn-primary btn-small" id="btn-sync-sheets">Sinkronkan Google Sheets</button>
            <button type="button" class="btn btn-surface btn-small" id="btn-reset-demo">Reset Data Demo</button>
          </div>
        </div>
        <p class="room-meta" id="manager-feedback" style="margin-top:8px;"></p>

        <!-- Chat Perintah AI Pengelola -->
        <div class="card-soft" style="margin-top:12px;">
          <h3>Perintah Bahasa Alami ke AI Agent</h3>
          <p class="room-meta" style="margin-top:4px;">Contoh: <em>"Kamar 03 sudah rapi"</em>, <em>"Kamar keluarga tersedia"</em>, <em>"Kamar 02 perpanjang 1 malam"</em>.</p>
          <div class="chat-log" id="manager-chat-log" style="min-height:110px; max-height:220px;">
            <div class="chat-empty">Ketik perintah status kamar di bawah ini.</div>
          </div>
          <form id="manager-chat-form" class="chat-form">
            <input type="text" id="manager-chat-input" class="input-field" placeholder="Ketik perintah, misal: Kamar 03 sudah rapi" required>
            <button type="submit" class="btn btn-brown">Jalankan Perintah AI</button>
          </form>
        </div>
      </div>

      <!-- Tombol 1-Ketukan Ramah Jempol -->
      <div class="card">
        <h3>Ubah Status Kamar (1 Ketukan)</h3>
        <p class="room-meta" style="margin-top:4px;">Gunakan tombol ini sebagai jalur cepat atau cadangan saat koneksi internet lambat.</p>
        <div id="manager-rooms-list" style="display:flex; flex-direction:column; gap:10px; margin-top:12px;"></div>
      </div>

      <!-- Log Aktivitas -->
      <div class="card">
        <h3>Log Perubahan Status</h3>
        <div class="log-list" id="manager-log-list" style="margin-top:10px;"></div>
      </div>
    </div>
  </section>

</main>

<!-- Footer (Stitch Surface Container Low + Masuk Pengelola) -->
<footer class="site-footer">
  <div class="container footer-inner">
    <div>
      <strong>Griya Batik Giri Sekar Homestay</strong><br>
      <span>Tegalpanggung, Danurejan, Yogyakarta · Dikelola langsung oleh Bu Indri</span>
    </div>
    <div style="display:flex; align-items:center; gap:12px;">
      <span>Kanal resmi homestay</span>
      <button type="button" class="footer-link" id="btn-open-manager">Masuk Pengelola</button>
    </div>
  </div>
</footer>

<!-- 3 Tombol Mengambang Kanan Bawah (Asisten, WhatsApp Resmi, Google Maps) -->
<div class="fab-stack">
  <button id="fab-assistant" type="button" class="fab-btn fab-assistant" aria-label="Tanya Asisten Homestay" title="Tanya Asisten Homestay">
    <span class="material-symbols-outlined" aria-hidden="true">forum</span>
  </button>
  <button id="fab-whatsapp" type="button" class="fab-btn fab-whatsapp" aria-haspopup="dialog" aria-controls="popup-whatsapp" aria-label="Hubungi Bu Indri lewat WhatsApp" title="Hubungi Bu Indri (WhatsApp)">
    <span class="material-symbols-outlined" aria-hidden="true">chat</span>
  </button>
  <a href="https://maps.google.com/?q=Griya+Batik+Giri+Sekar+Homestay+Tegalpanggung+Yogyakarta" target="_blank" rel="noopener noreferrer" class="fab-btn fab-maps" aria-label="Buka alamat resmi di Google Maps" title="Lokasi Resmi di Google Maps">
    <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
  </a>
</div>

<!-- Pop-up Hubungi Bu Indri (WhatsApp Resmi) -->
<div id="popup-whatsapp" role="dialog" aria-modal="true" aria-labelledby="popup-whatsapp-title" class="modal-backdrop hidden">
  <div class="modal-card">
    <div class="modal-header">
      <h2 id="popup-whatsapp-title" style="font-size:1.25rem;">Hubungi Bu Indri (Resmi)</h2>
      <button id="close-whatsapp-modal" type="button" class="modal-close-btn" aria-label="Tutup Pop-up WhatsApp">
        <span class="material-symbols-outlined" aria-hidden="true">close</span>
      </button>
    </div>
    <p class="room-meta">
      Pemesanan, konfirmasi ketersediaan kamar, dan pembayaran hanya dilakukan langsung dengan Bu Indri melalui nomor WhatsApp resmi homestay.
    </p>
    <div class="card">
      <div class="room-meta-sm">Nomor WhatsApp Resmi Bu Indri</div>
      <strong class="tabular" style="font-size:1.2rem; display:block; margin-top:4px;"><?= htmlspecialchars(WHATSAPP_NUMBER_DISPLAY) ?></strong>
    </div>
    <a href="<?= htmlspecialchars($waPlaceholderUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary" style="width:100%;">
      <span class="material-symbols-outlined" aria-hidden="true">chat</span>
      <span>Lanjut ke WhatsApp Bu Indri</span>
    </a>
  </div>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>
