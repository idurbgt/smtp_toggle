# SMTP Toggle Plugin untuk Roundcube

Plugin Roundcube untuk mengaktifkan/menonaktifkan layanan SMTP pengguna yang terhubung dengan backend OpenLDAP (iRedMail).

**Dikembangkan oleh:** PT. Sentra Data
**Versi:** 1.0
**Kompatible dengan:** Roundcube 1.6.11
**Backend:** OpenLDAP (iRedMail)

## Fitur

- ✅ Interface sederhana dengan checkbox di menu Preferences
- ✅ Integrasi langsung dengan OpenLDAP iRedMail
- ✅ Modifikasi atribut `enabledService` secara otomatis
- ✅ Logging aktivitas untuk audit
- ✅ Error handling yang komprehensif
- ✅ Support bahasa Indonesia dan Inggris

## Instalasi

### 1. Persiapan

Pastikan PHP LDAP extension sudah terinstall:

```bash
# Ubuntu/Debian
sudo apt install php-ldap

# CentOS/RHEL
sudo yum install php-ldap

# Restart web server
sudo systemctl restart apache2   # atau nginx/httpd
```

### 2. Install Plugin

```bash
# Copy plugin ke direktori Roundcube
cp -r smtp_toggle /path/to/roundcube/plugins/

# Set permission yang benar
chown -R www-data:www-data /path/to/roundcube/plugins/smtp_toggle
chmod 640 /path/to/roundcube/plugins/smtp_toggle/config.inc.php
```

### 3. Konfigurasi

#### A. Edit config plugin

Edit file `smtp_toggle/config.inc.php`:

```php
$config['smtp_toggle'] = array(
    'ldap_server' => '127.0.0.1',                    // IP server LDAP
    'ldap_port'   => 389,                            // Port LDAP
    'bind_dn'     => 'cn=vmailadmin,dc=example,dc=com',  // Admin DN
    'bind_pass'   => 'password_admin',               // Password admin
    'base_dn'     => 'o=domains,dc=example,dc=com',      // Base DN pencarian
    'user_filter' => '(mail=%u)',                    // Filter pencarian user
    'debug'       => false                           // Debug mode
);
```

#### B. Cari DN Structure yang benar

```bash
# Test koneksi dan cari struktur DN
ldapsearch -x -D "cn=vmailadmin,dc=example,dc=com" -W \
  -b "o=domains,dc=example,dc=com" \
  "(mail=user@example.com)" dn enabledService
```

#### C. Aktifkan plugin di Roundcube

Edit file `config/config.inc.php` Roundcube:

```php
$config['plugins'] = array(
    'archive',
    'zipdownload',
    'smtp_toggle',  // Tambahkan ini
    // plugin lain...
);
```

### 4. Restart Services

```bash
sudo systemctl restart apache2
# atau
sudo systemctl restart nginx
sudo systemctl restart php7.4-fpm  # sesuaikan versi PHP
```

## Penggunaan

1. Login ke Roundcube webmail
2. Buka menu **Settings** → **Preferences**
3. Klik section **SMTP Service**
4. Centang/uncheck **"Enable outgoing SMTP"**
5. Klik **Save**

## Konfigurasi iRedMail

### Struktur DN yang Umum

**Multi-domain setup:**
```
base_dn = 'o=domains,dc=example,dc=com'
user_filter = '(mail=%u)'
```

**Single domain setup:**
```
base_dn = 'ou=Users,domainName=example.com,o=domains,dc=example,dc=com'
user_filter = '(mail=%u)'
```

### Atribut LDAP yang Dimodifikasi

Plugin akan menambah/menghapus atribut berikut:
- `enabledService=smtp`
- `enabledService=smtpsecured`
- `enabledService=smtptls`

## Testing & Verifikasi

### 1. Test Manual via LDAP

```bash
# Cek status SMTP user
ldapsearch -x -D "cn=vmailadmin,dc=example,dc=com" -W \
  -b "o=domains,dc=example,dc=com" \
  "(mail=user@example.com)" enabledService

# Disable SMTP secara manual
ldapmodify -x -D "cn=vmailadmin,dc=example,dc=com" -W << EOF
dn: mail=user@example.com,ou=Users,domainName=example.com,o=domains,dc=example,dc=com
changetype: modify
delete: enabledService
enabledService: smtp
enabledService: smtpsecured
enabledService: smtptls
EOF
```

### 2. Test Pengiriman Email

Setelah disable SMTP, coba kirim email dari user tersebut. Seharusnya akan ditolak oleh iRedMail.

### 3. Check Log

```bash
# Log Roundcube
tail -f /var/log/roundcube/errors.log

# Log plugin
grep "smtp_toggle" /var/log/roundcube/console.log
```

## Troubleshooting

### Error: "Plugin configuration error"
- Pastikan semua parameter di `config.inc.php` sudah diisi
- Check DN structure dengan ldapsearch

### Error: "Cannot connect to LDAP server"
- Pastikan LDAP server running
- Check firewall/network connectivity
- Verify server IP dan port

### Error: "LDAP authentication failed"
- Pastikan bind_dn dan bind_pass benar
- Check permission admin account

### Error: "User not found in LDAP directory"
- Verify base_dn dan user_filter
- Check apakah user exist di LDAP

### Error: "Failed to modify LDAP entry"
- Check permission admin account untuk modify
- Pastikan atribut enabledService allowed di schema

## Keamanan

1. **File permission:**
   ```bash
   chmod 640 config.inc.php
   chown root:www-data config.inc.php
   ```

2. **LDAP account:** Gunakan account dengan minimal permission (hanya untuk modify enabledService)

3. **Backup:** Selalu backup LDAP sebelum deploy:
   ```bash
   slapcat > backup-$(date +%Y%m%d).ldif
   ```

## Log Format

Plugin mencatat aktivitas dengan format:
```
[timestamp] smtp_toggle: SMTP enabled/disabled for user user@example.com
```

## Support & Kontribusi

**Dikembangkan oleh:** PT. Sentra Data
**Lisensi:** GPL-3.0+

Untuk bug report atau feature request, silakan hubungi tim development PT. Sentra Data.