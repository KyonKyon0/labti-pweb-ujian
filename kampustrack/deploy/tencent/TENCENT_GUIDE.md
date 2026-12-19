# Panduan Deployment KampusTrack — Versi Cloud Tencent

Paket ini menyediakan 2 mode untuk **Tencent Cloud** tanpa menyimpan kredensial asli di Git.

---

## Mode 1: Aplikasi PHP Lokal + MySQL Tencent via SSH Tunnel

1. **Buka SSH Tunnel (port lokal `3307` -> remote `3306`):**
   ```powershell
   .\kampustrack\deploy\tencent\tunnel.ps1 -HostName "<IP_TENCENT>" -User "<SSH_USER>" -KeyPath "<PATH_KEY_PEM>"
   ```

2. **Import database ke MySQL Tencent:**
   ```powershell
   mysql -h 127.0.0.1 -P 3307 -u <DB_USER_TENCENT> -p kampustrack < kampustrack/sql/kampustrack.sql
   ```

3. **Salin template konfigurasi DB:**
   ```powershell
   Copy-Item kampustrack\deploy\tencent\db_local.tencent.example.php kampustrack\config\db_local.php
   ```
   Isi `DB_USER` dan `DB_PASS` sesuai user MySQL Tencent (`DB_PORT = 3307`).

---

## Mode 2: Deploy Penuh di VPS Tencent Cloud (Nginx + PHP-FPM + MySQL)

1. **Upload folder `kampustrack/` ke VPS Tencent:**
   ```powershell
   scp -r kampustrack <SSH_USER>@<IP_TENCENT>:/tmp/kampustrack
   ```

2. **Jalankan skrip deploy di VPS Tencent:**
   ```bash
   sudo mv /tmp/kampustrack /var/www/kampustrack
   sudo DOMAIN="<DOMAIN_ATAU_IP_TENCENT>" bash /var/www/kampustrack/deploy/tencent/deploy_tencent.sh
   ```

3. **Akun Login Default:**
   - Username: `OSHAN`
   - Password: `OSHANTest0811`
