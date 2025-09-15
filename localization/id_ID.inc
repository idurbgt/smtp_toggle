<?php

/**
 * Indonesian localization for SMTP Toggle Plugin
 */

$labels = array();
$messages = array();

// Section and labels
$labels['smtp_service'] = 'Layanan SMTP';
$labels['enable_smtp'] = 'Aktifkan SMTP keluar';

// Success messages
$messages['smtp_enabled_success'] = 'Layanan SMTP berhasil diaktifkan.';
$messages['smtp_disabled_success'] = 'Layanan SMTP berhasil dinonaktifkan.';

// Error messages
$messages['smtp_toggle_error'] = 'Gagal memperbarui layanan SMTP';
$messages['config_error'] = 'Kesalahan konfigurasi plugin';
$messages['ldap_connect_error'] = 'Tidak dapat terhubung ke server LDAP';
$messages['ldap_bind_error'] = 'Autentikasi LDAP gagal';
$messages['user_search_error'] = 'Gagal mencari pengguna di LDAP';
$messages['user_not_found'] = 'Pengguna tidak ditemukan di direktori LDAP';
$messages['ldap_modify_error'] = 'Gagal memodifikasi entri LDAP';

return array('labels' => $labels, 'messages' => $messages);