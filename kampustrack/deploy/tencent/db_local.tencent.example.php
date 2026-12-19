<?php
// Template konfigurasi KampusTrack untuk Tencent Cloud.
// Salin file ini ke: kampustrack/config/db_local.php (jangan di-commit ke Git).

// Mode A — SSH Tunnel dari lokal ke MySQL Tencent (port lokal 3307):
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3307);

// Mode B — Deploy langsung di VPS Tencent Cloud (gunakan port 3306):
// define('DB_HOST', '127.0.0.1');
// define('DB_PORT', 3306);

define('DB_NAME', 'kampustrack');
define('DB_USER', 'GANTI_DB_USER_TENCENT');
define('DB_PASS', 'GANTI_DB_PASS_TENCENT');
