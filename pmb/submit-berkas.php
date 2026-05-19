<?php
// submit-berkas.php
session_start();
require_once 'config/database.php';
requireLogin();

$db = Database::getInstance();
$db->execute(
    "UPDATE pendaftar SET status = 'submitted', tgl_submit = NOW() WHERE id = ? AND status = 'draft'",
    [$_SESSION['pendaftar_id']]
);
$db->insert(
    "INSERT INTO notifikasi (pendaftar_id, judul, pesan, tipe) VALUES (?,?,?,?)",
    [$_SESSION['pendaftar_id'], 'Berkas Terkirim', 'Berkas pendaftaran Anda telah dikirim dan sedang dalam proses seleksi oleh tim PMB.', 'info']
);
flash('success', 'Berkas pendaftaran berhasil dikirim! Tim kami akan segera melakukan seleksi dokumen.');
redirect(APP_URL . '/dashboard.php');
