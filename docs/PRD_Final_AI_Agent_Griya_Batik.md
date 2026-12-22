# PRD Final — Website & AI Agent Otomatisasi Griya Batik Giri Sekar Homestay

**Versi:** 3.0 (Final Hasil Brainstorming — Arsitektur AI Agent Rp 0)  
**Lokus:** Griya Batik Giri Sekar Homestay, Jl. Tegal Panggung No. 52, Yogyakarta (Pemilik: Bu Indri)  
**Mata Kuliah Terkait:** E-Service • Manajemen Pengetahuan • Arsitektur & Taksonomi Informasi  
**Target:** Desain UI/UX (Google Stitch — P13) & Prototipe AI Agent + Uji Skenario (XAMPP — P14)

---

## 1. Ringkasan Produk & Asumsi Dasar
Griya Batik Giri Sekar adalah penginapan harian sederhana (non-hotel) milik Bu Indri yang tidak memiliki resepsionis 24 jam maupun layanan kamar (*room service*). Masalah utama di lapangan meliputi:
1. Pernah terjadi penipuan oleh pihak yang mengatasnamakan homestay.
2. Ekspektasi tamu sering meleset (mengira fasilitas hotel penuh).
3. Permintaan khusus (misalnya *early check-in*) tidak tersampaikan ke pemilik.
4. Ketersediaan kamar tidak dapat dipantau calon tamu secara cepat.
5. SOP dan aturan homestay masih tersimpan di kepala pemilik.

**Solusi:** Website informasi resmi yang jujur dan sederhana, dilengkapi **AI Agent beranggaran Rp 0** yang menjawab calon tamu dari Knowledge Base resmi, membaca status kamar secara *real-time* dari hasil **Google Form → Google Sheets**, otomatis mengalihkan status kamar pada jam check-out (`12.00`), meneruskan permintaan khusus lewat draf WhatsApp ke Bu Indri, serta menerima perintah pembaruan status berbahasa alami dari Bu Indri / petugas kebersihan (dengan PIN).

---

## 2. Posisi dalam Tiga Mata Kuliah
- **E-Service:** AI Agent dengan *Function Calling* (membaca status live, menyusun eskalasi WA, menerima perintah pengelola ber-PIN), otomatisasi sinkronisasi Google Form, dan *lazy auto-checkout* pukul 12.00 tanpa biaya server.
- **Manajemen Pengetahuan:** Pengetahuan Bu Indri didokumentasikan ke dalam 6 aset terstruktur (`KM-01` s.d. `KM-06`), status kamar diperlakukan sebagai pengetahuan dinamis dengan jejak pembaruan (*timestamp* & log), serta pemisahan hak akses (*Calon Tamu* vs *Pengelola ber-PIN*) tanpa menyimpan data sensitif (KTP/bukti bayar).
- **Arsitektur & Taksonomi Informasi:** Pengelompokan tegas **Kamar Harian Standar (11 kamar)** dan **Kamar Keluarga**, pelabelan 3 status yang jujur (*Tersedia*, *Terisi*, *Sedang dirapikan*), navigasi 4 menu sederhana, serta tipografi beraksesibilitas tinggi (`Plus Jakarta Sans` & `Atkinson Hyperlegible`).

---

## 3. Pengguna & Hak Akses
| Peran | Tujuan Utama | Hak Akses |
| :--- | :--- | :--- |
| **Calon Tamu Baru** | Melihat kamar yang tersedia, memahami fasilitas apa adanya, bertanya ke AI Agent, memesan lewat kanal resmi | Hanya membaca & bertanya (tanpa login, tanpa input data pribadi) |
| **Tamu Terkonfirmasi** | Mengisi Google Form konfirmasi menginap setelah pembayaran disepakati dengan Bu Indri | Mengisi Google Form (dengan Kode Konfirmasi) |
| **Bu Indri (Pemilik)** | Melihat ringkasan, mengoreksi status kamar, menerima eskalasi WA | Penuh (PIN Pengelola + akses Google Sheets) |
| **Petugas Kebersihan** | Mengubah status *Sedang dirapikan → Tersedia* lewat tombol cepat atau chat AI | Terbatas di Mode Pengelola (PIN Pengelola) |

---

## 4. Cakupan Fitur (MVP Rp 0 vs Pengembangan Lanjutan)

### A. MVP (Masuk Prototipe P13–P14, Anggaran Rp 0)
1. **Tanya Jawab & Rekomendasi Tipe Kamar (AI Agent + KB):** Membedakan kebutuhan *Kamar Harian Standar (11 unit)* vs *Kamar Keluarga*, menjelaskan fasilitas jujur tanpa mengarang.
2. **Status Kamar Real-Time (Google Form → Google Sheets → Website & AI):**
   - Tamu yang sudah sepakat & bayar ke Bu Indri mengisi Google Form ringan (Kode Konfirmasi, Tipe & Nomor Kamar, Tanggal Masuk, Jumlah Malam, Catatan Khusus).
   - Data masuk Google Sheets → ditarik oleh website PHP (XAMPP) → status kamar otomatis diperbarui dan dibaca oleh AI Agent.
3. **Otomatisasi Check-out Jam 12.00 (*Lazy Check*) & 3 Status Publik:**
   - **Tersedia:** siap ditempati.
   - **Terisi:** sedang dihuni (menampilkan perkiraan kosong setelah tanggal & jam check-out `12.00`).
   - **Sedang dirapikan:** otomatis berubah saat melewati pukul `12.00` di tanggal check-out.
4. **Eskalasi Cerdas ke WhatsApp (`wa.me`) & Mode Pengelola ber-PIN:**
   - AI menyusun draf pesan WA otomatis untuk permintaan khusus / pemesanan.
   - Petugas kebersihan / Bu Indri dapat masuk menggunakan PIN untuk mengetik perintah ke AI Agent (mis. *"Kamar 04 sudah rapi"*) atau memakai tombol cepat 1-ketukan.

### B. Ditunda ke v2 / Nanti (Alasan Biaya & Risiko)
- **Pemesanan & Pembayaran Langsung di Website / Verifikasi Bukti Transfer oleh AI:** Berisiko penipuan, bukti bayar mudah dipalsukan, dan bertabrakan dengan prinsip privasi LK12.
- **Pengiriman Notifikasi WhatsApp Otomatis oleh Sistem:** Membutuhkan WhatsApp Business API berbayar / server 24 jam.
- **Status "Dipesan" & Kalender Booking Multi-Bulan:** Menambah beban input manual pemilik di MVP (ditangani lewat pencatatan jadwal *upcoming* di Google Sheets dan konfirmasi langsung ke Bu Indri).

---

## 5. Arsitektur Teknis Rp 0
- **Otak AI:** Google Gemini API (Free Tier via Google AI Studio) dengan *Function Calling* + **Mode Fallback Lokal** (jika API offline/habis kuota, sistem tetap menjawab status live & KB dasar).
- **Form & Data Eksternal:** Google Form + Google Sheets + Google Apps Script (`doGet` JSON).
- **Backend & Penyimpanan Lokal:** PHP (XAMPP, ekstensi `curl` aktif, zona waktu `Asia/Jakarta`) + file state JSON (`rooms_state.json` & `activity_log.json`) + dokumen skema MySQL (`schema.sql`).
- **Arah Visual UI/UX:** Modern sederhana bernuansa cokelat & hijau bumi (`#FAF7F2`, `#2F523A`, `#7C4D30`), font `Plus Jakarta Sans` & `Atkinson Hyperlegible`, tombol minimal `48px`.

---

## 6. Open Questions (Untuk Dikonfirmasi ke Bu Indri)
1. **[Kamar Keluarga]:** Berapa jumlah unit pasti, nama/nomor kamar, kapasitas maksimal, dan fasilitasnya (apakah ber-AC/TV)?
2. **[Penomoran & Tarif]:** Penomoran resmi 11 kamar standar serta kisaran tarif harian yang boleh dipublikasikan.
3. **[Jam Check-in]:** Kepastian antara pukul `14.00` (keterangan lisan) dan `13.00` (yang tercantum di salah satu listing).
4. **[Kanal Resmi & WA]:** Daftar platform pemesanan resmi serta izin pencantuman nomor WhatsApp Bu Indri di website.
5. **[Operasional Petugas]:** Siapa petugas kebersihan yang bertugas mengubah status *Sedang dirapikan → Tersedia* dan estimasi waktu bersih-bersih.
