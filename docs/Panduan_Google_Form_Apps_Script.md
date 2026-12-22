# Panduan Google Form, Google Sheets & Apps Script (Budget Rp 0)

Panduan ini menghubungkan **Google Form konfirmasi tamu** ke **website XAMPP + AI Agent** secara gratis tanpa VPS dan tanpa melanggar privasi data tamu (tanpa KTP dan tanpa foto bukti transfer).

---

## Langkah 1: Buat Google Form Konfirmasi Menginap
Buat Google Form baru dengan judul: **`Konfirmasi Menginap — Griya Batik Giri Sekar Homestay`**.

Tambahkan **5 pertanyaan** berikut (urutannya jangan ditukar jika memakai Apps Script bawaan di bawah):

1. **Kode Konfirmasi dari Bu Indri** *(Short answer, Wajib diisi)*
   - Contoh pengisian untuk demo/uji: `CONTOH-KODE` (kode ini harus sama dengan nilai `FORM_CONFIRM_CODE` yang Anda atur di `.env` atau `config.php`).
   - *Fungsi:* Mencegah orang iseng yang menemukan link form mengubah status kamar.
2. **Nomor / Kode Kamar** *(Dropdown, Wajib diisi)*
   - Isi pilihan persis dengan kode kamar sistem agar terbaca otomatis:
     - `01` - Kamar Harian 01
     - `02` - Kamar Harian 02
     - ... s.d. `11` - Kamar Harian 11
     - `KEL-01` - Kamar Keluarga 01
     - `KEL-02` - Kamar Keluarga 02
   - *Tips:* Bu Indri dapat mengirim **pre-filled link** dari Google Form agar nomor kamar sudah terisi otomatis sesuai kesepakatan di WhatsApp.
3. **Tanggal Mulai Menginap** *(Date, Wajib diisi)*
4. **Jumlah Malam** *(Multiple choice / Dropdown, Wajib diisi)*
   - Pilihan: `1`, `2`, `3`, `4`, `5` *(atau angka jumlah malam)*
5. **Catatan / Permintaan Khusus** *(Paragraph, Opsional)*
   - Contoh: *"Datang malam sekitar pukul 21.30"* atau *"Minta bantal tambahan"*.
   - *Catatan privasi:* Jangan meminta NIK/KTP, nomor HP, atau upload bukti transfer.

---

## Langkah 2: Hubungkan ke Google Sheets & Pasang Apps Script
1. Di tab **Responses** Google Form, klik ikon **Link to Sheets** → buat Spreadsheet baru.
2. Di Google Sheets tersebut, buka menu **Extensions → Apps Script**.
3. Hapus kode awal, lalu salin seluruh isi file `scripts/google_apps_script.gs` ke editor Apps Script.
4. Klik **Deploy → New deployment**:
   - Select type: **Web app**
   - Execute as: **Me**
   - Who has access: **Anyone** *(agar PHP di XAMPP lokal dapat menarik JSON secara gratis tanpa OAuth rumit; data yang keluar hanya nomor kamar, tanggal, dan catatan non-pribadi)*.
5. Salin **Web app URL** yang muncul (akhiran `/exec`), lalu tempelkan ke `GOOGLE_SHEETS_JSON_URL` di file `config.php`.

---

## Cara Kerja Sinkronisasi di Website (Aman di Localhost XAMPP)
- Website PHP menarik JSON dari Apps Script (jalur *pull*), sehingga **tetap berjalan di `localhost` XAMPP** tanpa perlu ngrok atau hosting berbayar.
- Setiap baris form dengan **Kode Konfirmasi valid** otomatis diproses:
  - Jika `Tanggal Mulai Menginap <= hari ini` dan `Tanggal Check-out > sekarang`, status kamar menjadi **`Terisi`** sampai `Tanggal Check-out pukul 12.00`.
  - Jika `Tanggal Mulai Menginap > hari ini`, status hari ini tetap **`Tersedia`**, namun jadwal mendatang tersimpan sehingga **AI Agent** dapat memberi tahu calon tamu bahwa kamar sudah terjadwal pada tanggal tersebut.
  - Kolom **Catatan Khusus** diteruskan ke ringkasan untuk Bu Indri dan dapat dibaca AI Agent.
