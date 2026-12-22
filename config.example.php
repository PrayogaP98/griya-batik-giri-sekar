<?php
/**
 * Contoh Konfigurasi Website & AI Agent
 * Griya Batik Giri Sekar Homestay
 *
 * Salin file ini menjadi `config.php` untuk penggunaan lokal XAMPP,
 * atau atur seluruh nilai rahasia melalui Environment Variables (.env / Railway Variables).
 */

date_default_timezone_set('Asia/Jakarta');

if (!function_exists('gbgs_env')) {
    function gbgs_env($key, $default = '') {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
        return (isset($_ENV[$key]) && $_ENV[$key] !== '') ? $_ENV[$key] : $default;
    }
}

// 1. Provider AI Agent Free Tier (Gemini / GitHub Models / OpenRouter / Groq)
define('GEMINI_API_KEY', gbgs_env('GEMINI_API_KEY', ''));
define('GEMINI_MODEL', gbgs_env('GEMINI_MODEL', 'gemini-2.5-flash'));
define('GITHUB_TOKEN', gbgs_env('GITHUB_TOKEN', ''));
define('GITHUB_MODEL', gbgs_env('GITHUB_MODEL', 'openai/gpt-4o-mini'));
define('OPENROUTER_API_KEY', gbgs_env('OPENROUTER_API_KEY', ''));
define('OPENROUTER_MODEL', gbgs_env('OPENROUTER_MODEL', 'openrouter/free'));
define('GROQ_API_KEY', gbgs_env('GROQ_API_KEY', ''));
define('GROQ_MODEL', gbgs_env('GROQ_MODEL', 'llama-3.3-70b-versatile'));

// 2. Google Sheets / Apps Script Web App URL (akhiran /exec)
define('GOOGLE_SHEETS_JSON_URL', gbgs_env('GOOGLE_SHEETS_JSON_URL', ''));

// 3. Google Form URL (tautan publik /viewform)
define('GOOGLE_FORM_URL', gbgs_env('GOOGLE_FORM_URL', ''));

// 4. Kode Keamanan (WAJIB diisi lewat Environment Variable atau config.php lokal)
define('FORM_CONFIRM_CODE', gbgs_env('FORM_CONFIRM_CODE', ''));
define('MANAGER_PIN', gbgs_env('MANAGER_PIN', ''));

// 5. Pengaturan Operasional Homestay
define('CHECKIN_HOUR_NOTE', gbgs_env('CHECKIN_HOUR_NOTE', '14.00'));
define('CHECKOUT_HOUR', gbgs_env('CHECKOUT_HOUR', '12:00:00'));
define('WHATSAPP_NUMBER_DISPLAY', gbgs_env('WHATSAPP_NUMBER_DISPLAY', '[ISI_NO_WHATSAPP_RESMI]'));
define('WHATSAPP_WA_ME', gbgs_env('WHATSAPP_WA_ME', ''));

// 6. Koneksi Database MySQL Opsional (untuk pengembangan lanjutan)
define('DB_HOST', gbgs_env('MYSQLHOST', gbgs_env('DB_HOST', '')));
define('DB_PORT', gbgs_env('MYSQLPORT', gbgs_env('DB_PORT', '3306')));
define('DB_NAME', gbgs_env('MYSQLDATABASE', gbgs_env('DB_NAME', 'griya_batik_homestay')));
define('DB_USER', gbgs_env('MYSQLUSER', gbgs_env('DB_USER', 'root')));
define('DB_PASS', gbgs_env('MYSQLPASSWORD', gbgs_env('DB_PASS', '')));

// 7. Path Penyimpanan Data Lokal
define('DATA_DIR', __DIR__ . '/data');
define('ROOMS_STATE_FILE', DATA_DIR . '/rooms_state.json');
define('ACTIVITY_LOG_FILE', DATA_DIR . '/activity_log.json');
define('SYNC_CACHE_FILE', DATA_DIR . '/processed_form_rows.json');
define('KB_FILE', __DIR__ . '/knowledge_base/kb_griya_batik.json');
