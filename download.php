<?php
// Unduh lampiran pemesanan. Hanya pemilik pemesanan dan petugas sarpras yang boleh mengakses.
require __DIR__ . '/inc/bootstrap.php';
$user = require_role('pemesan', 'verifikator');

$b = q('SELECT user_id, lampiran, lampiran_asli FROM bookings WHERE id = ?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$b || !$b['lampiran'] || ($user['role'] === 'pemesan' && (int)$b['user_id'] !== (int)$user['id'])) {
    http_response_code(404);
    exit('Lampiran tidak ditemukan.');
}

$path = UPLOAD_DIR . '/' . basename($b['lampiran']);
if (!is_file($path)) {
    http_response_code(404);
    exit('Berkas tidak ada di server.');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
$name = $b['lampiran_asli'] ?: basename($path);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="' . rawurlencode($name) . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);
