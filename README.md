# Griya Batik Giri Sekar Homestay — Website & AI Agent (Budget Rp 0)

Website informasi resmi dan **Asisten AI otomatisasi homestay** untuk **Griya Batik Giri Sekar Homestay** (Jl. Tegal Panggung No. 52, Yogyakarta). Dirancang jujur, sederhana, ramah smartphone maupun desktop, tanpa menyimpan data pribadi sensitif tamu.

## Daftar Fitur Utama
1. **Panel Status Kamar Real-Time (13 Unit):**
   - Memisahkan **11 Kamar Harian Standar** (`01`–`11`, Rp 150.000/malam) dan **2 Kamar Keluarga AC** (`KEL-01` & `KEL-02`, Rp 450.000/malam).
   - Filter 1-ketukan (*Semua* vs *Tersedia Saja*) dan 3 status jelas (*Tersedia*, *Terisi*, *Sedang dirapikan*).
2. **Asisten Informasi Otomatis (AI Agent):**
   - Terintegrasi dengan **Google Gemini API (Function Calling)** dan **Mode Cadangan Lokal** jika offline/kuota habis.
   - Menjawab ketersediaan kamar, tarif, fasilitas apa adanya dari Knowledge Base resmi (`KM-01` s.d. `KM-06`), dan menyiapkan kartu draf WhatsApp untuk permintaan khusus.
3. **Sinkronisasi Google Form → Google Sheets:**
   - Menarik data konfirmasi tamu (tanpa KTP/foto bukti transfer) melalui Google Apps Script JSON (`/exec`) dan memperbarui status kamar secara otomatis.
4. **Otomatisasi Check-out Pukul 12.00 WIB (*Lazy Auto-Checkout*):**
   - Mengalihkan status kamar *Terisi* menjadi *Sedang dirapikan* saat melewati pukul `12.00 WIB` di tanggal kepulangan.
5. **Mode Pengelola ber-PIN:**
   - Tersembunyi di footer (*Masuk Pengelola*) untuk menyinkronkan Google Sheets, mengubah status kamar 1-ketukan, memberi perintah bahasa alami ke AI Agent (mis. `"Kamar 05 sudah rapi"`), melihat log aktivitas, dan reset data demo.

## Struktur Folder
- `index.php` — Antarmuka utama responsif (Beranda & Status Kamar, Kenali Penginapan, Pesan & Check-in, Bantuan Resmi, Mode Pengelola).
- `config.example.php` & `.env.example` — Templat konfigurasi berbasis Environment Variables (salin menjadi `config.php` / `.env` secara lokal).
- `includes/homestay_engine.php` — Mesin sinkronisasi Google Sheets, *lazy auto-checkout*, state lokal, dan log perubahan.
- `api/status.php`, `api/agent.php`, `api/manager.php` — Endpoint status kamar, AI Agent, dan kontrol pengelola ber-PIN.
- `knowledge_base/kb_griya_batik.json` — Aset pengetahuan resmi homestay (`KM-01` s.d. `KM-06`).
- `scripts/google_apps_script.gs` — Script jembatan Google Form / Sheets ke website.
- `database/schema.sql` & `database/seed.sql` — Skema dan data contoh demo MySQL.
- `docs/` — Dokumentasi PRD, prompt desain UI/UX, dan panduan Google Form + Apps Script.

## Cara Instalasi di XAMPP (Lokal)
1. Salin folder proyek ke `C:\xampp\htdocs\griya-batik-giri-sekar\`.
2. Buka **XAMPP Control Panel** → **Apache → Config → PHP (`php.ini`)**, aktifkan `extension=curl` (hapus tanda `;` di depannya), lalu klik **Start** pada **Apache**.
3. *(Opsional jika memakai MySQL)* Aktifkan **MySQL** di XAMPP, lalu impor `database/schema.sql` dan `database/seed.sql` lewat `http://localhost/phpmyadmin`. *(Secara bawaan MVP langsung berjalan memakai penyimpanan JSON di folder `data/`).*
4. Buka di browser: `http://localhost/griya-batik-giri-sekar/`.

## Cara Konfigurasi Rahasia (API Key, PIN, & Google Sheets)
1. Salin `config.example.php` menjadi `config.php` (atau salin `.env.example` menjadi `.env`). **Jangan pernah meng-commit `config.php` atau `.env` ke GitHub.**
2. Isi variabel berikut di `config.php` / `.env` (atau di menu **Variables** pada platform cloud):
   - `GEMINI_API_KEY` — API key gratis dari Google AI Studio (jika kosong, AI otomatis memakai Mode Cadangan Lokal).
   - `GOOGLE_SHEETS_JSON_URL` — Web App URL Apps Script berakhiran `/exec` (lihat `docs/Panduan_Google_Form_Apps_Script.md`).
   - `GOOGLE_FORM_URL` — Tautan publik Google Form (`/viewform`).
   - `FORM_CONFIRM_CODE` — Kode validasi isian Google Form (contoh placeholder: `CONTOH-KODE`, ganti dengan kode rahasia Anda).
   - `MANAGER_PIN` — PIN masuk Mode Pengelola (contoh placeholder: `CONTOH-PIN`, ganti dengan PIN pilihan Anda sendiri).
   - `WHATSAPP_NUMBER_DISPLAY` & `WHATSAPP_WA_ME` — Nomor WhatsApp resmi pengelola (format `628xxxxxxxxxx`).

## Contoh Pengujian Mode Pengelola
1. Klik **Masuk Pengelola** di footer lalu masukkan `MANAGER_PIN` yang sudah Anda atur di server/`.env`.
2. Ketik perintah di chat pengelola, misalnya `"Kamar 03 sudah rapi"` atau `"Kamar keluarga 1 sudah rapi"`, lalu cek perubahan status di Beranda dan **Log Perubahan Status**.
3. Klik **Reset Data Demo** untuk mengembalikan status contoh awal.
