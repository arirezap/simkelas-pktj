<?php
// Endpoint JSON: daftar ruang pada satu kampus beserta ketersediaannya untuk slot waktu tertentu.
require __DIR__ . '/inc/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!current_user()) {
    http_response_code(401);
    echo json_encode(['error' => 'Belum masuk']);
    exit;
}

$campus  = (int)($_GET['campus_id'] ?? 0);
$tanggal = (string)($_GET['tanggal'] ?? '');
$mulai   = (string)($_GET['mulai'] ?? '');
$selesai = (string)($_GET['selesai'] ?? '');
$group   = (int)($_GET['group_id'] ?? 0);

if ($campus <= 0 || !valid_date($tanggal) || !valid_time($mulai) || !valid_time($selesai) || $mulai >= $selesai) {
    http_response_code(422);
    echo json_encode(['error' => 'Parameter tidak valid']);
    exit;
}

$groupConflict = null;
if ($group > 0) {
    $gc = q("SELECT b.jam_mulai, b.jam_selesai, b.jam_selesai_aktual, r.kode AS room_kode, b.status
             FROM bookings b JOIN rooms r ON r.id = b.room_id
             WHERE b.group_id = ? AND b.tanggal = ? AND b.status IN ('menunggu','disetujui','selesai')
               AND b.jam_mulai < ? AND COALESCE(b.jam_selesai_aktual, b.jam_selesai) > ?
             ORDER BY b.jam_mulai LIMIT 1", [$group, $tanggal, norm_time($selesai), norm_time($mulai)])->fetch();
    if ($gc) {
        $end = jam($gc['jam_selesai_aktual'] ?? $gc['jam_selesai']);
        $groupConflict = 'Kelompok ini sudah terjadwal'
            . ($gc['status'] === 'menunggu' ? ' (menunggu verifikasi)' : '')
            . ' di ' . $gc['room_kode'] . ' (' . jam($gc['jam_mulai']) . '–' . $end . ').';
    }
}

echo json_encode(
    [
        'rooms' => room_availability($campus, $tanggal, $mulai, $selesai, $group > 0 ? $group : null),
        'group_conflict' => $groupConflict,
    ],
    JSON_UNESCAPED_UNICODE
);
