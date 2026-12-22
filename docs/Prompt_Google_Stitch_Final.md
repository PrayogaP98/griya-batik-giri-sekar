# Prompt Google Stitch Final — Griya Batik Giri Sekar Homestay

Salin blok prompt di bawah ini ke **Google Stitch** (mengikuti kerangka `ROLE + CONTEXT + TASK + ARAH VISUAL + CONSTRAINT + OUTPUT`).

---

```text
ROLE
Kamu adalah product designer berpengalaman yang terbiasa merancang antarmuka website untuk usaha penginapan lokal di Yogyakarta. Gaya desainmu modern, sederhana, membumi, jujur, dan mudah dipakai oleh segala kalangan usia (mulai dari wisatawan muda hingga pemilik penginapan dan petugas berusia lanjut).

CONTEXT
Rancang UI website resmi untuk "Griya Batik Giri Sekar Homestay" di Tegalpanggung, Yogyakarta, milik Bu Indri. Penginapan ini memiliki dua kategori kamar:
1. Kamar Harian Standar (11 kamar: Kamar 01 s.d. 11) dengan fasilitas dasar (kipas angin dan toilet), tanpa resepsionis 24 jam dan tanpa layanan kamar.
2. Kamar Keluarga / Tipe Lebih Bagus (kapasitas lebih besar, fasilitas tambahan).

Karena pernah ada tamu yang tertipu pihak lain dan tamu yang salah ekspektasi mengira fasilitasnya seperti hotel berbintang, website harus JUJUR, tenang, dan menonjolkan kanal pemesanan resmi.
Website memiliki AI Agent asisten tanya-jawab yang terhubung dengan data status kamar terkini (hasil sinkronisasi Google Form konfirmasi tamu dan jadwal check-out otomatis jam 12.00). Pemesanan dan pembayaran tidak dilakukan di website, melainkan diarahkan ke kanal resmi / tombol "Hubungi Bu Indri" lewat WhatsApp.

TASK
Buat desain mobile-first (390px) lalu versi desktop (1280px) dengan navigasi atas maksimal 4 menu sederhana ("Beranda & Kamar", "Kenali Penginapan", "Pesan & Check-in", "Bantuan Resmi") ditambah tautan kecil "Masuk Pengelola" di bagian footer:

1. Layar Beranda & Status Kamar:
   - Sapaan hangat dan singkat ("Monggo, silakan cek ketersediaan kamar hari ini"), satu ruang foto asli homestay (placeholder netral), dan kotak peringatan ringkas soal pemesanan hanya lewat kanal resmi.
   - Panel Status Kamar yang dipisah jelas menjadi dua kelompok: "Kamar Harian Standar (11 Kamar)" dan "Kamar Keluarga".
   - Tombol filter 1-ketukan: "Semua" dan "Tersedia Saja".
   - Setiap kartu kamar menampilkan nomor/nama kamar dengan angka besar dan jelas, label status menggunakan warna DAN teks ("Tersedia", "Terisi", atau "Sedang dirapikan"), perkiraan waktu kosong jika terisi (mis. "Diperkirakan kosong setelah Rabu, 9 Des, 12.00"), dan waktu pembaruan terakhir.
   - Di bawah/atas daftar kamar, tampilkan disclaimer tegas: "Status bersifat informasi. Konfirmasi ketersediaan ke Bu Indri sebelum datang."
   - Kotak Tanya Asisten AI langsung menyatu di halaman (bukan hanya ikon kecil di pojok), berisi 5 tombol pertanyaan cepat (starter prompts) dan kolom ketik pesan.

2. Layar Percakapan AI Agent:
   - Gelembung tanya-jawab yang kontras dan lega.
   - Panel/label kecil di bawah jawaban AI yang menunjukkan sumber data (mis. "Sumber: Data Status Kamar & Info Resmi Homestay").
   - Kartu ringkasan draf WhatsApp otomatis + tombol utama "Hubungi Bu Indri (WhatsApp)" saat ada permintaan khusus.
   - Sediakan tampilan status memuat, kosong, dan pesan cadangan saat offline.

3. Layar Kenali Penginapan:
   - Perbandingan jujur dalam dua kolom: "Yang Tersedia" (ikon centang hijau bumi) vs "Yang Tidak Tersedia" (tanpa resepsionis 24 jam, tanpa room service, tanpa sarapan hotel).
   - Penjelasan perbedaan Kamar Harian Standar vs Kamar Keluarga dan aturan menginap yang ringkas.

4. Layar Pesan & Check-in:
   - Alur 4 langkah memesan yang aman: (1) Cek status & tanya asisten, (2) Hubungi Bu Indri lewat kanal resmi & bayar di sana, (3) Isi Google Form konfirmasi yang dikirim Bu Indri agar kamar tercatat otomatis, (4) Check-in sesuai jadwal.
   - Informasi besar dan jelas: Check-in pukul 14.00, Check-out pukul 12.00.

5. Layar Bantuan & Kontak Resmi:
   - Kotak peringatan pemesanan tidak resmi yang mencolok.
   - Daftar kanal resmi dan tombol besar "Hubungi Bu Indri lewat WhatsApp" (gunakan placeholder nomor resmi).

6. Layar Mode Pengelola ber-PIN (untuk Bu Indri & Petugas Kebersihan):
   - Layar masuk PIN sederhana (4-6 digit) yang ramah jempol di HP.
   - Setelah masuk: daftar kamar yang perlu perhatian di bagian paling atas dengan tombol besar (minimal tinggi 48px) untuk ubah status 1-ketukan ("Tandai Tersedia", "Tandai Sedang Dirapikan", "Tandai Terisi").
   - Kolom chat perintah AI khusus pengelola (contoh placeholder: "Ketik perintah, misal: Kamar 04 sudah rapi") + tombol "Sinkronkan Google Sheets" dan "Reset Data Demo".

ARAH VISUAL (Modern Sederhana, Cokelat & Hijau Bumi)
- Suasana: modern bersih, teduh, sederhana, membumi seperti rumah singgah kampung kota yang terawat di Yogyakarta—bukan hotel korporat dan bukan templat AI futuristik.
- Palet Warna:
  * Latar utama: putih linen hangat #FAF7F2
  * Latar kartu/kotak sekunder: krem pasir lembut #F1EBE1 dengan garis tepi tipis #DDD3C4
  * Teks utama: cokelat kopi gelap #261C15 (kontras sangat tinggi)
  * Teks pendamping: cokelat tanah #5E5045
  * Aksen utama (tombol utama & aksi penting): hijau bumi tua #2F523A
  * Aksen kedua (penanda hangat/garis aktif): cokelat kayu soga #7C4D30
  * Warna semantik status kamar:
    - Tersedia: latar #E6F2EA, teks #235B37
    - Sedang dirapikan: latar #FDF3DC, teks #8A5A0E
    - Terisi: latar #EAE5DF, teks #574E47 (jangan pakai warna merah)
  * Peringatan penipuan: latar #FBECE9, teks merah bata #9E3B2B
- Tipografi (Jelas untuk seluruh kalangan):
  * Judul: Plus Jakarta Sans (SemiBold/Bold)
  * Isi & Angka Nomor Kamar/Jam: Atkinson Hyperlegible (atau Plus Jakarta Sans dengan angka tabular yang sangat jelas antara 0/O dan 1/I/l)
  * Ukuran isi minimal 16px, tinggi baris 1.5, nomor kamar dan jam dibuat besar dan tebal.
- Bentuk & Elemen: sudut membulat lembut (10px), permukaan datar tanpa bayangan mengambang yang berat, ruang kosong (whitespace) lega. Tidak perlu ornamen batik yang ramai; cukup foto asli dan garis tipis.
- Bahasa: Bahasa Indonesia yang ramah, lugas, jujur, dengan sentuhan sapaan Jawa seperlunya ("Monggo"). Gunakan konten nyata, bukan lorem ipsum.

CONSTRAINT (hindari ini)
- Gradasi ungu/biru neon, efek glassmorphism, efek glow, ikon sparkle/bintang AI, atau avatar robot.
- Hero tengah simetris dengan gambar penuh dan dua tombol identik.
- Deretan tiga kartu simetris dengan ikon generik di atasnya.
- Emoji berlebihan sebagai dekorasi.
- Font Inter atau Roboto.
- Tombol di bawah tinggi 44px (gunakan minimal 48px agar nyaman untuk jempol pengguna segala usia).
- Tetap beri keterangan sederhana di dekat kotak chat bahwa asisten menjawab secara otomatis dari data resmi homestay.

OUTPUT
Desain lengkap untuk Mobile (390px) dan Desktop (1280px) dengan sistem komponen yang konsisten (tombol, lencana status 3 kondisi, gelembung chat, kotak peringatan, kartu kamar, dan layar PIN pengelola).
```

---

### Tips Pemakaian di Google Stitch
1. Mulai dengan meminta **Layar Beranda & Status Kamar (Mobile 390px)** terlebih dahulu sampai gaya cokelat–hijau buminya pas, baru lanjutkan ke layar lainnya agar konsisten.
2. Jika Stitch masih menambahkan bayangan tebal atau hiasan berlebih, beri revisi singkat: *"Buat lebih datar dan sederhana, hapus bayangan kartu, gunakan garis tepi tipis #DDD3C4, dan perbesar ruang kosong."*
3. Setelah desain jadi, ekspor HTML/CSS atau screenshot untuk diselaraskan dengan prototipe di folder proyek.
