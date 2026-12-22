/**
 * Google Apps Script — Jembatan Google Form / Sheets ke Website Griya Batik Giri Sekar
 * Jalankan sebagai Web App (Execute as: Me, Who has access: Anyone).
 * Mengembalikan data konfirmasi menginap dalam format JSON (tanpa data pribadi sensitif).
 */

function doGet(e) {
  var sheet = SpreadsheetApp.getActiveSpreadsheet().getSheets()[0];
  var rows = sheet.getDataRange().getValues();
  var results = [];

  // Baris 0 adalah header Google Form:
  // [0] Timestamp
  // [1] Kode Konfirmasi dari Bu Indri
  // [2] Nomor / Kode Kamar (mis. "04 - Kamar Harian 04" atau "04")
  // [3] Tanggal Mulai Menginap
  // [4] Jumlah Malam
  // [5] Catatan / Permintaan Khusus

  for (var i = 1; i < rows.length; i++) {
    var row = rows[i];
    if (!row[0] || !row[2]) continue;

    var rawRoom = String(row[2]).trim();
    var roomCode = rawRoom.split(" ")[0].trim();

    var checkInDate = formatDateYMD(row[3]);
    var nights = parseInt(row[4], 10);
    if (isNaN(nights) || nights < 1) nights = 1;

    results.push({
      row_index: i + 1,
      submitted_at: formatDateTimeISO(row[0]),
      confirm_code: String(row[1] || "").trim(),
      room_code: roomCode,
      check_in_date: checkInDate,
      nights: nights,
      special_note: String(row[5] || "").trim()
    });
  }

  return ContentService
    .createTextOutput(JSON.stringify({
      ok: true,
      total: results.length,
      generated_at: new Date().toISOString(),
      entries: results
    }))
    .setMimeType(ContentService.MimeType.JSON);
}

function formatDateYMD(val) {
  if (val instanceof Date) {
    return Utilities.formatDate(val, "Asia/Jakarta", "yyyy-MM-dd");
  }
  var parsed = new Date(val);
  if (!isNaN(parsed.getTime())) {
    return Utilities.formatDate(parsed, "Asia/Jakarta", "yyyy-MM-dd");
  }
  return String(val).slice(0, 10);
}

function formatDateTimeISO(val) {
  if (val instanceof Date) {
    return Utilities.formatDate(val, "Asia/Jakarta", "yyyy-MM-dd'T'HH:mm:ss'+07:00'");
  }
  return String(val);
}
